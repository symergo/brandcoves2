# One image, three roles: `app`, `queue` and `scheduler` all run from this.
#
# FrankenPHP rather than nginx + php-fpm: a single process serving HTTP, so
# there is one container to reason about instead of two that have to agree on a
# socket. It also gives us Octane later without changing the deployment shape.

# ---------------------------------------------------- base images, pinned ----
# Each base image is named by its digest as well as its tag (2026-11-12).
#
# The tags float: upstream republishes `php8.4-alpine` and `24-alpine` every
# few days. A deploy that met a new one threw away every cached layer above
# it, downloaded the images again and recompiled the PHP extensions from
# source: 259 of the 417 seconds of the slow deploy that day, against 84
# seconds for the next one on the same code. Pinned, a deploy only ever
# rebuilds what the commit changed.
#
# The price is that base-image security updates no longer arrive by
# themselves. Bump the three digests on purpose, about once a month or when an
# advisory says so: `docker buildx imagetools inspect <image:tag>` prints the
# current digest; expect that one deploy to take the long road.
# See docs/deploy-speed.md.

# ------------------------------------------------------------ frontend ------
# Vite runs in its own stage so Node never reaches the runtime image.
FROM node:24-alpine@sha256:116b800c3754b440ee0aa3ed2f20f5bf3d99a554bfd9adeea09ea8017f6e85f5 AS frontend
WORKDIR /build

COPY package.json package-lock.json ./
# The cache mount is what makes a dependency bump cheap. The layer cache already
# covers the case where package-lock.json is unchanged — which is precisely the
# build that was never slow. On the build where the lock file *did* change, the
# layer is a miss and npm re-downloads the whole tree from the registry; the
# mount keeps its tarball cache across builds so that becomes a re-link instead.
RUN --mount=type=cache,target=/root/.npm \
        npm ci --prefer-offline --no-audit --no-fund

COPY vite.config.js ./
# tsconfig.json is not optional here: `npm run build` typechecks before it
# bundles, and tsc without a config finds no inputs and fails the stage. Left
# out, the image simply never builds — which is how it was found.
COPY tsconfig.json ./
COPY resources ./resources
# The admin theme scans `app/Filament` as well as the Blade views, because a
# panel page is a class AND a view: `extraAttributes(['class' => 'grid gap-4'])`
# in a Filament resource is a utility class like any other. Without this the
# `@source` in resources/css/filament/admin/theme.css points at a directory that
# does not exist here, and every such class works locally and is silently absent
# from the built stylesheet — which is the exact failure that theme file exists
# to prevent.
COPY app/Filament ./app/Filament
# VITE_* is inlined into the client bundle HERE. If it is missing at this point
# it is missing in the browser forever — which is why these are Build Variables
# in Coolify, not runtime environment variables.
ARG VITE_APP_NAME=GiftCoves
ENV VITE_APP_NAME=$VITE_APP_NAME
# Builds both bundles: the client one into public/build, and the SSR one into
# bootstrap/ssr for the `ssr` stage below.
RUN npm run build

# ------------------------------------------------------------- vendor -------
FROM composer:2@sha256:ca11f643d7791ebdd90a34fc20caf11380d434007ae539a9ea75cd9212e13dca AS vendor
WORKDIR /build
COPY composer.json composer.lock ./
# --no-scripts: artisan is not present yet and package discovery needs the full
# application. It runs in the final stage instead.
#
# Same reasoning as the npm cache mount above: this layer is a miss exactly when
# composer.lock moved, and that is the build where a warm package cache is worth
# having. COMPOSER_CACHE_DIR has to be set explicitly — the mount is at a path
# composer would not otherwise use.
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --ignore-platform-reqs

# ---------------------------------------------------------------- ssr -------
# Server-side rendering runs as its own tiny Node container.
#
# Kept separate rather than adding Node to the PHP image: the app image stays
# lean, and if SSR dies Laravel silently falls back to client rendering — the
# site stays up and only loses pre-rendered HTML.
#
# Runs the bundle directly rather than via `artisan inertia:start-ssr`, which is
# a thin wrapper that adds a PHP process and a failure mode for no benefit.
FROM node:24-alpine@sha256:116b800c3754b440ee0aa3ed2f20f5bf3d99a554bfd9adeea09ea8017f6e85f5 AS ssr
# tini as PID 1 (2026-11-11). Node running as PID 1 ignores SIGTERM, so every
# deploy waited Coolify's full 30-second stop timeout for this container before
# killing it, and the site was down for that wait (old containers go before the
# new ones start). tini forwards the signal and Node exits at once.
RUN apk add --no-cache tini
WORKDIR /app
COPY --from=frontend /build/bootstrap/ssr ./bootstrap/ssr
EXPOSE 13714
ENTRYPOINT ["/sbin/tini", "--"]
CMD ["node", "bootstrap/ssr/ssr.js"]

# ------------------------------------------------------------ runtime -------
FROM dunglas/frankenphp:php8.4-alpine@sha256:0b9e020d7c3c17157d8fb051f67ce329b816fcbba456a19c45613fe0ef9fcb78 AS runtime

# pcntl and posix are what Horizon needs to supervise its workers — they have no
# Windows build, which is why dev uses `queue:work` and production uses Horizon.
# redis is pinned: on 2026-12-26 the next phpredis release failed to configure
# here ("Cannot find php_phpser_api.h") and broke every build. 6.3.0 is what the
# 2026-12-19 images run. Raise it on purpose, after a staging build passes.
RUN install-php-extensions \
        pdo_pgsql \
        pgsql \
        intl \
        zip \
        gd \
        opcache \
        pcntl \
        posix \
        redis-6.3.0

WORKDIR /app

# The composer binary itself, not just its output: dump-autoload has to run
# after the application source is present, which is here rather than in the
# vendor stage. frankenphp ships no composer.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY --from=vendor /build/vendor ./vendor
COPY . .

# Now that the full app is present, finish the autoloader and run discovery.
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm -f /usr/local/bin/composer

# Compiled once at build time rather than on first request. Deliberately NOT
# config:cache — that would bake build-time env values into the image, and the
# same image is deployed to staging and production with different config. The
# config and route caches are built when each container starts instead, by
# docker/entrypoint.sh, where the environment is the one it will serve with.
RUN php artisan event:cache \
    && php artisan view:cache

# The built client assets land AFTER the four commands above, and the ordering is
# the point rather than tidiness. None of dump-autoload, package:discover,
# event:cache or view:cache reads the Vite manifest — `@vite()` compiles to a
# call that resolves the manifest at REQUEST time, not at view:cache time — so
# nothing here needs public/build to exist yet. Copied in before them, as it was,
# an asset-only change invalidated all four and re-ran the entire PHP tail to
# ship some new JavaScript. Copied in after, it invalidates this one cheap layer.
COPY --from=frontend /build/public/build ./public/build

# The deployed commit. Coolify injects SOURCE_COMMIT into the running
# CONTAINER, not into the build — measured 2026-09-02, and the opposite of what
# this file previously claimed. So this ARG is normally empty, and the value
# that reaches the app comes from config/giftcoves.php reading SOURCE_COMMIT at
# runtime instead.
#
# The ARG stays because it costs nothing and lets an explicit
# `docker build --build-arg SOURCE_COMMIT=...` stamp an image outside Coolify;
# config prefers GIT_COMMIT_SHA when it is non-empty for exactly that case.
#
# Do NOT "help" it by declaring SOURCE_COMMIT in the compose file's args block.
# That was tried on 2026-08-31 and is what broke it: Coolify materialises a
# stored environment variable for every interpolated name it parses out of the
# compose,
# and a stored variable shadows the value it would otherwise inject per
# deployment. The result was GIT_COMMIT_SHA=unknown baked into every image for
# three weeks — /health could not say which code was serving, and the social
# card cache key, which is keyed on the commit so a bad card cannot outlive a
# deploy, never moved. See the args block in docker-compose.coolify.yml for the
# longer version.
#
# DECLARED HERE, NOT AT THE TOP. An ARG invalidates every layer below the point
# it is declared, and this value changes on every single commit. Above the
# vendor and asset copies it would rebuild the whole image each time; down here
# it costs the three trivial layers that follow.
ARG SOURCE_COMMIT=
ENV GIT_COMMIT_SHA=$SOURCE_COMMIT

# The build timestamp is a proxy for "which image is this", and a lossy one: the
# command is a constant string, so on a redeploy of an UNCHANGED commit Docker
# caches this layer and the stamp reports the previous build's time. Observed on
# staging on 2026-08-31 — an API-triggered redeploy at 19:46 served a stamp of
# 19:41. That is not a bug to fix here, because an unchanged commit genuinely
# produces the same image; it is a reason not to ask this field the question.
#
# It sits below the ENV above so that it does refresh whenever the commit moves,
# which is the case where a changed stamp means something. For "did my deploy
# actually restart the container?", /health reports `started`, which is read
# from the runtime and cannot be cached at all.
RUN date -u +%Y-%m-%dT%H:%M:%SZ > /app/BUILD_STAMP

ENV APP_ENV=production \
    APP_DEBUG=false \
    OCTANE_SERVER=frankenphp

# JIT off, opcache on: this is request-response PHP, where the JIT warm-up cost
# is rarely repaid but opcache always is.
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=192'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.jit=disable'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Writable state. The image is otherwise read-only.
#
# storage/app/media is where the `media_data` volume mounts (pictures on list
# items, see config/filesystems.php). Created here so a fresh volume starts with
# this directory's ownership rather than root's.
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/media/items bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

# Coolify's Traefik terminates TLS, so FrankenPHP serves plain HTTP internally.
#
# Port 80, not 8080: the frankenphp base image already exposes 80, 443 and 2019.
# Adding a fourth left Traefik with several candidates and no
# `loadbalancer.server.port` label to disambiguate, so it picked 80 — where
# nothing was listening — and every request 502'd. Serving on the port Traefik
# already assumes removes the ambiguity rather than papering over it.
#
# The listener, the document root and the access log live in docker/Caddyfile
# (copied in with the rest of the source by `COPY . .`). It replaced
# `frankenphp php-server --listen :80 --root /app/public -v` on 2026-09-27:
# php-server could not put Cache-Control on the hashed Vite bundles, and `-v`
# was Caddy's debug logging rather than an access log. The file says more.
#
# Worker mode (Octane) is prepared and off: the same CMD serves either way, and
# docker/entrypoint.sh picks classic or worker from OCTANE_WORKERS, which the
# Caddyfile reads through the snippets in docker/caddy/. See
# docs/features/speed.md, "Worker mode".
#
# The entrypoint builds config:cache and route:cache when the container starts,
# for every service that runs from this image (app, queue, scheduler, migrate),
# then hands over to the base image's own entrypoint. Why at start and not in a
# RUN above: see the event:cache/view:cache comment, and the script itself.
# Run through `sh` so a lost executable bit on a Windows checkout cannot stop
# the container from starting.
ENTRYPOINT ["sh", "/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/app/docker/Caddyfile", "--adapter", "caddyfile"]
