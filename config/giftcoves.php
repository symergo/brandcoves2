<?php

declare(strict_types=1);

/**
 * Application configuration.
 *
 * Anything a human might want to change without a code change belongs here or
 * in the admin panel. Anything that changes behaviour subtly belongs here with
 * a comment explaining why the default is what it is.
 */
return [

    /*
     * Asking bol and eBay again about offers we already hold (docs/features/offer-freshness.md).
     *
     * bol allows 10 requests a second on its product endpoint and our bucket for it runs at 8.
     * The page checks and the nightly run each take 2, which leaves room for both at once and
     * for the watched products (RefreshWishlistedProducts). Search has a bucket of its own.
     */
    'recheck' => [
        // The check a browser asks for after a product page is shown.
        'on_page' => (bool) env('OFFER_RECHECK_ON_PAGE', true),
        'page_after_hours' => 6,
        'page_per_second' => 2.0,

        'nightly_per_second' => 2.0,

        // After this many days without a check we show the date instead of "in stock", and no
        // longer tell search engines it is available.
        'promise_days' => 7,
    ],

    /*
     * Which commit is serving. Null when there is no deployment behind this
     * process, which is the normal answer on a laptop.
     *
     * Two names, in this order, because the value arrives by two different
     * routes and only one of them has ever worked:
     *
     * - GIT_COMMIT_SHA is baked into the image by the Dockerfile from a build
     *   arg. Kept first so an explicitly built image still wins.
     * - SOURCE_COMMIT is what Coolify injects into the container at runtime,
     *   and measured on 2026-09-02 it is the only one that actually carries the
     *   real SHA. The compose file used to declare SOURCE_COMMIT as a build arg
     *   to feed the first route; that declaration made Coolify materialise a
     *   *stored* variable, which then shadowed the injected one, so every image
     *   baked the literal string "unknown" for three weeks.
     *
     * Read from the running container rather than baked into the image, which
     * works because the Dockerfile deliberately does not run `config:cache` at
     * build: `docker/start.sh` runs it when the container starts, after Coolify
     * has injected SOURCE_COMMIT. Both carry an empty default on purpose:
     * ConfigContractTest requires any env() without one to be passed through the
     * compose app environment, and passing SOURCE_COMMIT through compose is
     * precisely the bug above.
     */
    'commit_sha' => env('GIT_COMMIT_SHA', '') ?: env('SOURCE_COMMIT', '') ?: null,

    /*
     * Which branch this deployment tracks, as Coolify injects it into the
     * container. 'local' on a laptop. Here rather than an env() call in
     * HealthController and the admin Migration page, because once config is
     * cached at container start (docker/start.sh) env() outside config/ is the
     * wrong place to ask: Laravel's rule is that only config files read the
     * environment.
     */
    'branch' => env('COOLIFY_BRANCH', 'local'),

    // Staging must never be indexed. Production sets ROBOTS_ALLOW=true.
    'robots_allow' => (bool) env('ROBOTS_ALLOW', false),

    /*
     * Whether a product page sold by one shop, and in no published Cove, is
     * offered to search engines (App\Services\Seo\Indexing). False since
     * 2026-11-24 (owner): such a page shows the shop's own feed text, which Google
     * already has from the shop, and there are about 2.4 million of them per
     * market. A page with two or more shops to compare, or that a Cove writes
     * about, has something of its own and stays indexed. Set
     * SEO_INDEX_SINGLE_SHOP_PRODUCTS=true to return to "every page indexable":
     * the pages are only marked, never removed, so the switch undoes it at once
     * (Google takes weeks to re-index them either way).
     */
    'index_single_shop_products' => (bool) env('SEO_INDEX_SINGLE_SHOP_PRODUCTS', false),

    /*
     * The whole-page cache for signed-out visitors (App\Http\Middleware\
     * CacheAnonymousPage; docs/features/speed.md, "Anonymous page cache").
     *
     * `enabled` is the kill switch, and it switches off everything the cache
     * brings: a guest's GET on a public page then starts a session and gets its
     * cookies exactly as before. The test suite sets it false (phpunit.xml) so
     * a test that opens one page twice around a change sees the change; the
     * cache's own tests switch it on.
     *
     * Ten minutes fresh (owner, 2026-09-27: "5 min can be 10 min") because that
     * is how late a signed-out visitor may see a new Cove, a price or a removed
     * product (the owner's rule: everybody who changes something is signed in
     * and never gets a cached page). An hour
     * stale because a stale page served at once, while one request rebuilds,
     * beats every visitor after a quiet spell waiting for the rebuild.
     */
    'page_cache' => [
        'enabled' => (bool) env('PAGE_CACHE_ENABLED', true),
        'fresh_seconds' => 600,
        'stale_seconds' => 3600,
        // The sitemap's search pages, for search engines only (2026-11-24): a day
        // fresh, two kept. See CacheAnonymousPage and bc:warm-sitemap-searches.
        'crawler_fresh_seconds' => 86400,
        'crawler_stale_seconds' => 172800,
    ],

    /*
    |--------------------------------------------------------------------------
    | Google Analytics
    |--------------------------------------------------------------------------
    |
    | A GA4 measurement ID is public — it ships in the page source of every site
    | that uses one — so it lives here with a default rather than being a secret
    | an environment has to supply. Setting GA_MEASUREMENT_ID to an empty string
    | is how an environment opts out.
    |
    | The tag is rendered only where `robots_allow` is true, which is the flag
    | this repo already uses to mean "this is the real public site". Staging is a
    | full duplicate of production on its own hosts, and its traffic — crawlers,
    | deploy smoke checks, our own clicking about — would land in the same
    | property as real visitors with no way to tell the two apart afterwards.
    | One property, one site.
    */
    'google_analytics_id' => env('GA_MEASUREMENT_ID', 'G-1D0Z7W35SG'),

    /*
    |--------------------------------------------------------------------------
    | Google Ads: the outbound-click conversion
    |--------------------------------------------------------------------------
    |
    | "Uitgaande klik", created in Google Ads by the owner on 2026-09-18. Held as
    | the whole `send_to` string — account and label together, exactly as the Ads
    | snippet prints it — because the two halves are one identifier and keeping
    | them in separate keys is how they drift apart. The account id is derived
    | from it for the `config` call: a tag configured for one account and
    | reporting to another sends the conversion nowhere and says nothing.
    |
    | Public, like the measurement id, so it has a default rather than being a
    | secret an environment must supply; empty switches it off. Gated on
    | `robots_allow` with everything else, because a click on staging must never
    | be counted as a conversion on the real account.
    |
    | What this measures is a click through to a shop, which is the only revenue
    | signal this site has. See docs/features/analytics.md.
    */
    'google_ads_conversion' => env('GOOGLE_ADS_CONVERSION', 'AW-1014334487/EHXlCIrMuPwcEJeI1uMD'),

    /*
    |--------------------------------------------------------------------------
    | The domain, and the one it replaced
    |--------------------------------------------------------------------------
    |
    | The site was called Brandcoves and lived at brandcoves.com until the rename
    | to GiftCoves. Both domains point at this same instance, so `RedirectLegacyHost`
    | 301s anything arriving on an old host to the same path on the canonical one.
    |
    | Both are empty by default. Local development and any environment that has
    | not been cut over must not redirect, and a half-configured pair is the one
    | state that could send a visitor somewhere that does not answer.
    |
    | `canonical_host` is a bare host — no scheme, no trailing slash — because the
    | scheme is taken from the incoming request, which is what keeps a local HTTP
    | test from being bounced to HTTPS.
    */
    'canonical_host' => env('CANONICAL_HOST', ''),

    /** Comma-separated. Every host that should 301 to `canonical_host`. */
    'legacy_hosts' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('LEGACY_HOSTS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    */
    'search' => [
        // Twenty results a page (owner, 2026-11-07; 24 before). Fills whole
        // rows at 2, 4 and 5 columns. fuzzy_below and inline_live_below mean
        // "one page" and follow it.
        'per_page' => 20,

        // Per-merchant cap in the "by store" view. Without it, one recently
        // ingested merchant with a huge feed monopolises every result slot and
        // the store lanes show a single shop.
        'store_lane_cap' => 8,

        // Query the trigram index with the word_similarity operator `<%`, not
        // `%`. Measured on a real title, "blutooth koptelefon" vs "Draadloze
        // Bluetooth Koptelefoon met ruisonderdrukking" scores 0.298 on
        // similarity() — below the 0.3 default, so the typo finds nothing —
        // and 0.696 on word_similarity().
        //
        // 0.45 is a starting point: below Postgres' 0.6 default so single
        // misspelled words still match, but not so low that unrelated products
        // leak in. Still the starting value — it was chosen with two rows in
        // the table and has not been re-tuned against the real catalogue.
        //
        // THIS VALUE IS APPLIED AS A SESSION SETTING, not as a WHERE clause.
        // `pg_trgm.word_similarity_threshold` is what the `<%` operator compares
        // against, and only the operator can use the trigram index — spelling the
        // same threshold as `word_similarity(?, title) >= 0.45` is an ordinary
        // function call, which no index can answer and which therefore forced a
        // sequential scan of product_groups on every search. AppServiceProvider
        // pushes this to Postgres on connect, so config stays the one place it is
        // set and a fresh clone cannot silently run on Postgres' 0.6 default.
        'trigram_threshold' => 0.45,

        // The longest one database statement may run inside a web request, in
        // milliseconds; 0 turns it off. Queue jobs, the scheduler and artisan are
        // not limited. PHP's own time limit counts only PHP's CPU time, not time
        // spent waiting on Postgres, so nothing stopped a stuck query: on
        // 2026-11-23 three search counts ran over five minutes each, long after
        // their visitors had a page, and held the server at a load of 11. A
        // search statement takes well under two seconds; ten times that is stuck.
        'web_statement_timeout_ms' => (int) env('DB_WEB_STATEMENT_TIMEOUT_MS', 20000),

        // How many search pages loaded straight from outside the site may be
        // worked on at once, and how long a request waits for a free one before
        // it gets a 503 (LimitSearchPageLoads, owner 2026-12-19). One: a scraper
        // ran about 4,000 such pages an hour at about 2 s of database time each,
        // which held the database at 240% CPU; one slot caps that path at about
        // one core. Searches typed inside the site, Google, Bing and visitors
        // with the site's own cookie are not counted.
        'page_load_slots' => (int) env('SEARCH_PAGE_LOAD_SLOTS', 1),
        'page_load_wait_ms' => (int) env('SEARCH_PAGE_LOAD_WAIT_MS', 2000),

        // The fuzzy title match runs only when the word match finds fewer
        // products than this: one page. Measured on production 2026-10-25,
        // 1.6M be-nl groups: the word match 8-110ms, the fuzzy one 1.7-3.3s,
        // because the trigram index hands back ~27,000 candidates for a
        // two-word term and every one is re-checked. A typo finds (almost)
        // nothing by words, so it still gets the fuzzy match; a correctly
        // spelled term already has a page and gains only a weak tail that
        // ranks last anyway. See SearchService::applyTextMatch().
        'fuzzy_below' => 20,

        // What `<%` meant before the threshold above became global: Postgres'
        // own default.
        //
        // Unread. Discover's anchor lookup and `RelatedSearchQuery::for()`
        // (removed 2026-09-05) were written against 0.6 and re-checked against
        // this explicitly, because both answer "what is near this?", where a
        // loose match is a wrong neighbour rather than a forgiving typo. Both
        // readers are gone, and nothing re-checks against this key any more.
        // Left in place rather than dropped, in case a future "what is near
        // this?" feature needs it back.
        'trigram_threshold_strict' => 0.6,

        // Live connector results are cached this long, and the live shops are
        // asked at most once per term in it (the marker in pullLiveResults()).
        // Six hours since 2026-10-25 (owner; it was 15 minutes): a term's bol
        // and eBay prices are then refreshed at most four times a day, 24 times
        // fewer API calls and queued jobs. The trade, accepted knowingly: a
        // price on a card can be up to six hours behind the shop's, while the
        // click lands on the shop's current one. Feed shops are unaffected
        // (their prices come with the hourly feeds).
        'live_cache_ttl' => 21600,

        /*
         * When a search is due a live fetch and its stored results are fewer
         * than this, the request asks the shops itself instead of queueing it
         * (SearchService::askNow()). One page: below it the shops are most of
         * the answer, and the owner's rule (2026-09-27) is that a term only
         * bol knows shows bol's products on the first view. At or above it
         * the page is already full and the fetch stays in the background.
         */
        'inline_live_below' => 20,

        /*
         * Seconds each shop gets on that inline path, all asked at once, no
         * retry. The ordinary connector path is 8 s with two retries, up to
         * ~25 s a shop; a visitor waiting on a page gets 3. A shop that does
         * not answer in time still gets the queued fetch for the next view.
         */
        'inline_live_timeout' => 3,

        /*
         * The ordered result ids of one search, cached this long
         * (SearchService::page(), SearchQuery::resultsCacheKey()).
         *
         * Twelve hours (owner's decision, 2026-09-27; it was ten minutes for a
         * day). Long is safe because the TTL is no longer what keeps results
         * current: the key carries generation numbers (SearchGenerations) that
         * are bumped at the only moments the stored catalogue changes under a
         * search — grouping finished for the market (the twice-daily update),
         * a source withdrawn, an editor's merge or split, and a queued live
         * fetch finished for the term. A bump retires every affected entry at
         * once, so the list is stale by seconds, not by the TTL. Ids only:
         * prices, stock and offer counts are read fresh on every view.
         *
         * The TTL is only a bound on memory, and twelve hours matches the gap
         * between the two catalogue updates, after which a market's entries
         * are retired anyway.
         */
        'results_cache_ttl' => 43200,

        /*
         * At most this many products per shop in one search's list (owner's
         * decision, 2026-09-27), counted by the shop behind each product's
         * best offer. Keeps one shop with a huge feed from filling every page,
         * the same problem `store_lane_cap` solves for the by-store view.
         */
        'results_per_shop' => 25,

        /*
         * How many ranked matches the list is capped from. Far above what 25
         * per shop lets through for any realistic number of shops; its only
         * job is to stop a one-letter search reading the whole catalogue.
         */
        'results_scan_limit' => 3000,

        /*
         * How many matching offers in the market a search reads, at most
         * (2026-12-07). A common word ("pop", "usb") matched so many offers in
         * every market that reading them all passed the 20 s web ceiling. Such
         * a word is ranked from the first this-many offers the index returns.
         * See SearchService::wordMatch().
         */
        'offer_scan_limit' => (int) env('SEARCH_OFFER_SCAN_LIMIT', 3000),

        /*
         * The public "what people search for" page.
         *
         * It replaced the related-search chips, removed for cost on 2026-09-05 —
         * one cached aggregate on one page instead of a trigram scan under every
         * result set. See App\Services\Search\PopularSearches.
         */
        'popular' => [
            // Ninety days: long enough that a market with modest traffic has a
            // page at all, short enough that last winter's terms are not still
            // presented as what people are looking for.
            'window_days' => 90,

            /*
             * A term must have been searched this many times, in at least
             * `min_hours` different hours, to be listed.
             *
             * A privacy floor, not a tuning knob. The log carries no identity,
             * which is what makes it non-personal, but one unusual query on a
             * public page can still be about one identifiable person, and
             * somebody who typed a name into a gift site did not publish it.
             * So one search is never published.
             *
             * It was 5 searches until 2026-10-25, which left the page nearly
             * empty (be-nl listed 5 terms over 90 days, en none). The owner
             * chose two searches in two different hours instead: the log is
             * kept per hour, so two separate hours means two separate visits,
             * not one person pressing Enter twice. It is still not proof of two
             * people (one visitor can come back the next day), which is why the
             * other rules stay: results, length, stop terms. Never lower either
             * number to where a listed term could be a single search.
             */
            'min_volume' => 2,
            'min_hours' => 2,

            /*
             * At most three words in a published term (2026-11-24).
             *
             * A scraper searches the first four words of product titles, from
             * many addresses and on several days, so it passes the floor above:
             * the sitemap submitted "co2 revolver speelgoedgeweer schots", "life
             * like trains train" and "explain pain supercharged your" to Google
             * as pages people look for. On production's log that day, almost
             * every junk term had exactly four words and almost every real one
             * one to three ("stoomreiniger", "airpods pro", "kerastase curl
             * manifesto"). A real four-word search still works and is still
             * logged; it is only not published or submitted.
             */
            'max_words' => 3,

            /*
             * Twenty per column.
             *
             * It was 100 in one list for a day. A hundred rows is a keyword dump
             * — which is what a search engine would call it too — and nobody
             * reads past the first screen of a ranked list.
             */
            'limit' => 20,

            // Three periods side by side, newest on the left.
            'columns' => 3,

            /*
             * 'week' or 'month'.
             *
             * Months were the first shape and weeks won on the data: the log
             * held 26 days when this shipped, which fills three weekly columns
             * and leaves the third monthly one empty. An empty column teaches a
             * reader that the page is broken. Switch to 'month' once the log
             * reaches back four of them — the third column needs a fourth period
             * behind it for its arrows.
             */
            'period' => 'week',

            // The trending and latest lists. Short on purpose: they are read as
            // a glance beside the long popular list, and a second hundred-row
            // table underneath it would be read as nothing at all.
            'short_list' => 20,

            /*
             * The recent slice trending measures against the rest of the window.
             *
             * Seven days: long enough to survive a quiet Tuesday, short enough
             * that a term which started moving this week still reads as news
             * rather than being averaged into the quarter behind it.
             */
            'trending_days' => 7,

            /*
             * A day.
             *
             * Every list here is an aggregate over three months, and the
             * up/down/new arrows compare one three-month window against the one
             * before it. None of that changes meaningfully between one hour and
             * the next, and refreshing hourly only means more visitors paying
             * for the rebuild. A day also gives the arrows a stable meaning: the
             * page a reader sees in the morning says the same thing at night.
             */

            /*
             * Terms that may never be published, however often they are logged.
             *
             * ## Why this is needed at all
             *
             * `search_log` is not a record of what people searched for. Until
             * 2026-09-05 the term chips under every result set were crawlable
             * links that narrowed cumulatively, and `SearchLog::record()` wrote
             * every term a crawler minted. The chips are gone; three months of
             * what they generated is not. Production held 907,067 searches in
             * the `en` market across 790,536 distinct terms, a ratio no human
             * traffic produces, and the nl-nl top ten read: pro, bluetooth,
             * geschikt, liter, camera, draadloze, ps5, ssd, usb-c, smart.
             *
             * Those are adjectives and spec fragments harvested out of product
             * titles, and `/popular-searches` was publishing them under the
             * heading "what people search for", each one a followed link to an
             * indexable search URL.
             *
             * ## Why a list and not a rule
             *
             * `min_volume` is a privacy floor and cannot do this job — "pro" was
             * logged 158 times. Length cannot either: "ps5" and "ssd" are three
             * characters and real. What separates the two sets is part of
             * speech, which is not something to infer in SQL, so the modifiers
             * are named. It is maintained by hand on purpose; a term that gets
             * through is a line to add, not a heuristic to tune.
             *
             * Keyed by language rather than by market — be-nl and nl-nl share
             * their vocabulary, as they share their translation file.
             */
            'stop_terms' => [
                'nl' => [
                    'pro', 'geschikt', 'liter', 'draadloze', 'draadloos', 'smart',
                    'slimme', 'rvs', 'full', 'zilver', 'grijs', 'blauw', 'roze',
                    'zwart', 'wit', 'rood', 'groen', 'geel', 'bruin', 'paars',
                    'oranje', 'goud', 'mini', 'maxi', 'ultra', 'plus', 'max',
                    'accu', 'jaar', 'core', 'universeel', 'compatible',
                    'alternatief', 'extra', 'groot', 'klein', 'nieuw', 'set',
                    'stuks', 'stuk', 'pack', 'met', 'voor', 'van', 'zonder',
                    'incl', 'inclusief', 'serie', 'series', 'model', 'type',
                    'kleur', 'maat', 'verstelbare', 'opvouwbare', 'oplaadbare',
                    'vaatwasserbestendige', 'kinderen', 'dames', 'heren',
                ],
                'fr' => [
                    'pro', 'sans', 'avec', 'pour', 'bleu', 'noir', 'blanc',
                    'rouge', 'vert', 'rose', 'gris', 'jaune', 'marron', 'violet',
                    'orange', 'mini', 'maxi', 'ultra', 'plus', 'max', 'grand',
                    'petit', 'nouveau', 'neuf', 'serie', 'série', 'series',
                    'modele', 'modèle', 'type', 'couleur', 'taille', 'extra',
                    'lot', 'pieces', 'pièces', 'piece', 'pièce', 'compatible',
                    'universel', 'reglable', 'réglable', 'pliable',
                    'rechargeable', 'intelligent', 'enfant', 'enfants',
                    'femme', 'homme',
                ],
                'en' => [
                    'pro', 'with', 'for', 'without', 'blue', 'black', 'white',
                    'red', 'green', 'pink', 'grey', 'gray', 'yellow', 'brown',
                    'purple', 'orange', 'gold', 'silver', 'mini', 'maxi',
                    'ultra', 'plus', 'max', 'large', 'small', 'new', 'series',
                    'model', 'type', 'colour', 'color', 'size', 'extra', 'pack',
                    'pcs', 'piece', 'pieces', 'set', 'compatible', 'universal',
                    'adjustable', 'foldable', 'rechargeable', 'wireless',
                    'smart', 'full', 'core', 'year', 'kids', 'women', 'men',
                ],
                'es' => [
                    'pro', 'con', 'para', 'sin', 'azul', 'negro', 'blanco',
                    'rojo', 'verde', 'rosa', 'gris', 'amarillo', 'marron',
                    'marrón', 'morado', 'naranja', 'dorado', 'plateado', 'mini',
                    'ultra', 'plus', 'max', 'grande', 'pequeno', 'pequeño',
                    'nuevo', 'serie', 'modelo', 'tipo', 'color', 'talla',
                    'extra', 'pack', 'piezas', 'pieza', 'juego', 'compatible',
                    'universal', 'ajustable', 'plegable', 'recargable',
                    'inalambrico', 'inalámbrico', 'inteligente', 'ninos',
                    'niños', 'mujer', 'hombre',
                ],
            ],

            /*
             * A term that is only a measurement, whatever the units.
             *
             * "256gb", "18v", "1.5l", "40mm", "2000" — every one of them logged,
             * none of them a thing anybody shops for. Named as a pattern rather
             * than listed because the list would be infinite, and matched in
             * Postgres so the filter stays inside the query the page already
             * runs. Case-insensitive; the optional unit is what makes a bare
             * number match too.
             */
            'spec_pattern' => '^[0-9]+([.,][0-9]+)? ?(gb|tb|mb|kb|ml|cl|dl|l|v|w|kw|mm|cm|m|km|inch|in|k|hz|khz|mhz|ghz|mah|ah|pk|st|x)?$',

            /*
             * Two characters is never a search, in any of these languages.
             *
             * Three is: "ps5", "ssd", "tv". The floor sits under the stop list
             * rather than replacing it — length alone cannot tell "ps5" from
             * "rvs".
             */
            'min_length' => 3,
            'cache_ttl' => 86400,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | The Amazon search hand-off
    |--------------------------------------------------------------------------
    |
    | One link, in the search sidebar: run this same term on Amazon.
    |
    | Deliberately NOT under `connectors.amazon`, and deliberately not gated on
    | `AMAZON_ENABLED`. That flag governs the PA-API connector, which is still
    | Phase 8 and needs credentials. This is an outbound anchor — no API call,
    | no catalogue row, nothing stored — so it works on every environment the
    | moment the tag is known, and tying it to the connector's flag would leave
    | a shipped feature switched off waiting on an unrelated one.
    |
    | It is also the one place Amazon may legitimately appear without the
    | mirroring problem invariant 6 exists for: a search URL stores no title, no
    | price and no image, because we never read the response.
    |
    | A market with no tag gets no link. Sending traffic to a storefront under
    | somebody else's tag, or under none, is unattributed either way — and an
    | untagged Amazon link is the failure that looks exactly like a working one.
    |
    */
    /*
     * Posting to GiftCoves' Instagram account (owner, 2026-11-10: "a routine to
     * post to instagram"). `bc:post-instagram` posts the day's Daily Cove and,
     * once each, newly published guides, using their social card as the
     * picture. See docs/features/instagram.md.
     *
     * Off unless INSTAGRAM_ENABLED is true *and* the token and account id are
     * filled: a half-configured account is reported by `bc:check-config`, not
     * discovered as a 400 at 09:20. The token is a Graph API user or system
     * user token with `instagram_content_publish`; it is sent as a bearer
     * header, never in a URL, so it cannot end up in a log line.
     *
     * One account, so one market: the captions are in that market's language
     * and the links point at its edition.
     */
    'instagram' => [
        'enabled' => (bool) env('INSTAGRAM_ENABLED', false),
        'access_token' => env('INSTAGRAM_ACCESS_TOKEN'),
        'user_id' => env('INSTAGRAM_USER_ID'),
        'market' => env('INSTAGRAM_MARKET', 'be-nl'),
        // graph.facebook.com for an account connected through a Facebook Page
        // (Facebook Login); graph.instagram.com for Instagram Login tokens.
        'graph_host' => env('INSTAGRAM_GRAPH_HOST', 'graph.facebook.com'),
        'graph_version' => 'v23.0',
        // Guides published longer ago than this are never posted: switching
        // the feature on must not empty the whole archive into the feed.
        'guide_window_days' => 7,
        // Guides per run. Two guide runs a day (see routes/console.php), so
        // at most two guides and one Daily Cove a day.
        'guides_per_run' => 1,
        // A post that failed this often is left alone and shows in the admin
        // log rather than being retried every day.
        'max_attempts' => 3,
    ],

    /*
     * Amazon sales events shown under the home page's hero while they run
     * (App\Services\Search\AmazonEvent). Window in Belgian time; per market
     * the event page's path (never /deals: Amazon's forward from there drops
     * the tag) and Amazon's own banner. A market not listed, or without a tag
     * in amazon_search below, shows nothing. Texts: site.home.{key}.*.
     *
     * Prime Big Deal Days 2026 (owner, 2026-10-06): NL and BE, French
     * included. Amazon publishes an NL and an FR banner and no BE one; both
     * carry no date or web address, so they serve Belgium too.
     */
    'amazon_events' => [
        'prime_days_2026' => [
            'from' => '2026-10-06 00:00:00',
            'until' => '2026-10-07 23:59:59',
            'markets' => [
                'nl-nl' => ['path' => '/primebigdealdays', 'image' => 'https://m.media-amazon.com/images/G/02/Creators/Outbound/PBDD26/NL_Live.gif'],
                'be-nl' => ['path' => '/joursprime?language=nl_BE', 'image' => 'https://m.media-amazon.com/images/G/02/Creators/Outbound/PBDD26/NL_Live.gif'],
                'be-fr' => ['path' => '/joursprime?language=fr_BE', 'image' => 'https://m.media-amazon.com/images/G/02/Creators/Outbound/PBDD26/FR_Live.gif'],
            ],
        ],
    ],

    /*
     * Amazon's European storefronts, each listed as a shop of its own on every market's
     * shops page (owner, 2026-11-25: "Amazon is not 1 shop, every locale has one").
     * Tagged where amazon_search below holds a tag for the host; untagged otherwise.
     * ShopsController::withAmazon().
     */
    'amazon_shops' => ['amazon.com.be', 'amazon.nl', 'amazon.de', 'amazon.fr', 'amazon.es', 'amazon.it', 'amazon.pl', 'amazon.se', 'amazon.co.uk'],

    'amazon_search' => [
        /*
         * market => [storefront host, Associates tag].
         *
         * Belgium goes to `amazon.com.be` and the Netherlands to `amazon.nl`,
         * which is NOT what `AmazonLocale::primaryFor()` says — that prefers
         * `amazon.nl` for Belgian visitors because it is the deeper catalogue.
         * The tag is why they differ: an Associates tag is issued per
         * marketplace, so a `.be` tag on a `.nl` URL tracks nothing. Attribution
         * decides the host here; catalogue depth decides it there.
         *
         * `be-fr` uses the same `.com.be` storefront as `be-nl` — Amazon serves
         * that marketplace in both languages off one host, and there is no
         * separate French-Belgian tag to route to.
         *
         * `en` and `es` are absent, not empty: no tag has been issued for
         * `amazon.co.uk` or `amazon.es` under this account, so those markets
         * show no link at all rather than an untracked one.
         */
        'markets' => [
            /*
             * nl-nl: no tag since 2026-11-30 (owner: "Remove amazon tag for amazon.nl"; it was
             * giftcoves-21). The links stay and go out untagged, so they earn nothing, and the
             * Amazon event banner on nl-nl shows nothing (AmazonEvent needs a tag). A tag can come
             * back through AMAZON_TAG_NL or the admin's Affiliate settings without a deploy.
             */
            'nl-nl' => ['host' => 'www.amazon.nl', 'tag' => env('AMAZON_TAG_NL', '')],
            /*
             * be-nl and be-fr: no tag since 2026-11-30 as well (owner: "Also remove belgian
             * associate tag"; it was giftcoves05-21). Same effect as nl-nl above, so since then
             * no market carries an Amazon tag: every Amazon link goes out untagged, the footer's
             * Associates line shows nowhere and no Amazon event banner shows. AMAZON_TAG_BE or the
             * admin's Affiliate settings bring it back without a deploy.
             */
            'be-nl' => ['host' => 'www.amazon.com.be', 'tag' => env('AMAZON_TAG_BE', '')],
            'be-fr' => ['host' => 'www.amazon.com.be', 'tag' => env('AMAZON_TAG_BE', '')],
            /*
             * en on amazon.de in English (owner, 2026-11-25: "use for en also the en
             * version of amazon.de and amazon.fr", then "Use without tag. I'll add them
             * later"). `language` puts every link and search in English. Until a tag is
             * set (AMAZON_TAG_DE, or the admin's Affiliate settings) the links earn
             * nothing: the owner's choice, against the old rule of no link rather than
             * an untracked one. amazon.fr in English is listed among the shops (`also`);
             * searches, product links and a thin Daily use amazon.de, the larger catalogue.
             */
            'en' => [
                'host' => 'www.amazon.de',
                'tag' => env('AMAZON_TAG_DE', ''),
                'language' => 'en_GB',
                'also' => [['host' => 'www.amazon.fr', 'tag' => env('AMAZON_TAG_FR', ''), 'language' => 'en_GB']],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Product identity and grouping
    |--------------------------------------------------------------------------
    */
    'identity' => [
        // Rows with a shorter title are left ungrouped. A wrong merge shows two
        // different products as one offer set, which is worse than not merging.
        'min_title_length' => 10,

        // Fall back to brand + normalised title when a row has no EAN. Without
        // this the large share of feed rows that carry no EAN could never be
        // compared across merchants at all.
        'allow_title_fallback' => true,

        /*
         * Proposing products that may be one (FindMatchCandidates). Nothing
         * here merges: every pair goes to a person at /admin, Catalogue >
         * Match review. See docs/features/match-review.md.
         */
        'matching' => [
            // Trigram similarity two titles of one brand need to be proposed.
            // 0.6 is where the plan started: low enough to catch "LEGO Technic
            // Ferrari 488" beside "LEGO Ferrari 488 Technic", high enough that
            // two sets of one theme rarely meet. The review page shows each
            // rule's precision, which is how this number gets tuned.
            'title_similarity' => 0.6,
            // Most similar-title partners proposed per product, so one generic
            // title cannot flood the queue with its whole brand.
            'title_partners' => 3,
            // A model number shared by more than this many products of one
            // brand names a series or a platform, not a product; its pairs are
            // skipped. Also caps the pairs one token can produce (n² / 2).
            'model_bucket_max' => 6,
            // The nightly run compares only products first seen this many days
            // ago or later; `bc:find-matches --full` compares everything.
            'recent_days' => 3,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | The product page's signals
    |--------------------------------------------------------------------------
    */
    'product_signals' => [
        // "Saved by N people" shows only from this many. Below it a count can
        // point at one person somebody knows keeps a list (see ProductSignals).
        // Follows GIFT_MIN_OWNERS with the list signals, so search and the
        // product page never disagree about the same count (owner's temporary
        // lowering, 2026-09-26; see docs/features/crowd-picks.md).
        'saved_threshold' => (int) env('GIFT_MIN_OWNERS', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | What lists teach the catalogue
    |--------------------------------------------------------------------------
    |
    | CountListSignals (nightly): crowd tags on products, and products linked by
    | the lists they share. See docs/features/list-signals.md.
    */
    /*
     * Interest tags inferred from a product's category, for products nobody
     * judged (App\Services\Gift\AutoTagger, docs/features/gift-tags.md).
     */
    'auto_tags' => [
        // Judged products a category needs before it can say anything.
        // Twenty: with fewer, three odd products are a "majority".
        'min_products' => 20,

        // The share of them that must carry the interest. 0.6 is a clear
        // majority; a mixed category ("Cadeaus", "Overige") stays under it
        // and tags nothing.
        'min_share' => 0.6,

        // How strong an inferred interest counts beside an editor's (1.0)
        // and the crowd's (list_signals.weight, 0.75).
        'weight' => 0.6,

        /*
         * Categories that never get a rule, whatever the judged products in
         * them say. From the spot check after the first run (2026-11-16);
         * each one tagged products the interest's page should not show.
         *
         * - Masturbator: the judged ones were filed under wellness, so 862
         *   adult products became candidates for "wellness" gift pages.
         * - Mobiele telefoon & smartphone & GPS & e-book: 99,000 products,
         *   mostly phone cases, inferred "tech" from the phones among them.
         * - Verkleedkleding: judged as children's costumes; the unjudged
         *   ones were printed T-shirts for adults.
         * - Informatique (be-fr): a feed files gift vouchers there.
         * - Vibrator, Dildo, Erotische geschenkset, Erotische lingerieset, Lingerie
         *   (2026-11-25, tagging review): Vibrator alone gave 1,602 products
         *   "wellness"; Masturbator had been skipped, its neighbours not.
         * - Zakmes, Messenset, Motorhelm: "outdoors", "cooking" and "cars" are
         *   true, but these are not what the interest's pages are for, and the
         *   rule reaches pages where judging is thin (be-fr, nl-nl).
         *
         * Compared in lower case, in every market.
         */
        'skip_categories' => [
            'Masturbator',
            'Mobiele telefoon & smartphone & GPS & e-book',
            'Verkleedkleding',
            'Informatique',
            'Vibrator',
            'Dildo',
            'Erotische geschenkset',
            'Erotische lingerieset',
            'Lingerie',
            'Zakmes',
            'Messenset',
            'Motorhelm',
        ],
    ],

    'list_signals' => [
        // Different people who must agree before a tag, a link or a crowd
        // pick counts. One person, or a few friends, cannot move what
        // everybody else sees. It is also the privacy guarantee of "chosen
        // by others for someone like them" (docs/features/crowd-picks.md):
        // below five, a product on a list for "a father who likes cooking"
        // could point at one person's list. Never lower it to fill a page.
        //
        // TEMPORARILY 1 wherever GIFT_MIN_OWNERS=1 is set (owner's call,
        // 2026-09-26, while production has too few lists for anything to
        // reach five). Remove the variable to restore five, and restore the
        // privacy page's wording with it (docs/features/crowd-picks.md).
        'min_owners' => (int) env('GIFT_MIN_OWNERS', 5),

        // How much a crowd tag weighs against an editor's tag of the same
        // kind (1.0) in the suggestion engine. Less: an editor looked at the
        // product, the crowd only kept it on lists.
        'weight' => 0.75,
    ],

    /*
    |--------------------------------------------------------------------------
    | Offline ideas
    |--------------------------------------------------------------------------
    |
    | Items people typed onto their lists by hand, proposed as gift ideas for
    | others. See docs/features/offline-ideas.md.
    */
    'offline_ideas' => [
        // THE PRIVACY GUARANTEE. Different people (list owners) who must have
        // typed something that folds to the same idea before it is even shown
        // to a reviewer. A title can name a person or say something private;
        // five strangers writing the same words cannot. The same bar as the
        // list signals above, for the same reason. Lowering it weakens the
        // promise on the privacy page, so it is the owner's decision, not a
        // tuning knob. Temporarily lowered by GIFT_MIN_OWNERS, as above; a
        // person still reads and rewrites every idea before it is shown.
        'min_owners' => (int) env('GIFT_MIN_OWNERS', 5),

        // Ideas shown under Find a gift's and This or that's results. A
        // few: they are a side note to the products, not a second board.
        'shown' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Gift landing pages
    |--------------------------------------------------------------------------
    |
    | /gift-ideas/for/{recipient}/{interest}, recorded nightly by
    | PlanGiftLandingPages. See docs/features/gift-landing-pages.md.
    */
    'gift_landings' => [
        // Distinct products a page needs before it exists. Eight is the
        // owner's minimum for a Cove, and the same reasoning holds: fewer is
        // a thin page, and a search engine that finds hundreds of thin pages
        // starts trusting none of them.
        'min_products' => 8,

        // Of those, how many must carry the recipient's tag (an editor's or
        // the crowd's). Zero to start (2026-09-26): recipient tags are still
        // rare, and the interest is what decides whether a page is useful.
        // The cost is that "dad who loves cooking" and "mum who loves cooking"
        // share most of their products, reordered by who they suit. Raise
        // this once tags are common and the pages will differ more.
        'min_recipient_matches' => 0,

        // Products on one page, and what the planner asks the engine for.
        'page_size' => 24,

        // The price ceiling of a page that names no budget, in euros, per recipient
        // (2026-11-25, tagging review). Without it the ceiling is gift.max_price
        // (€500) and the scoring's sweet spot sits near it, so a child's page led
        // with a €425 television. Roughly what people spend on each: a teacher's
        // end-of-year present is not a colleague's farewell. `?budget=` still
        // chooses another band; this is only the page without one.
        'default_budget' => [
            'child' => 75,
            'teacher' => 30,
            'colleague' => 40,
            'host' => 40,
            'grandparent' => 100,
            'partner' => 150,
            'mother' => 150,
            'father' => 150,
            'friend' => 150,
            'sibling' => 150,
        ],

        // A recipient's own page (/for/papa) is built from their best
        // interests: the ones with the most products, this many of them.
        'hub_interests' => 3,

        // Interests that are not a hobby of the person the page is for.
        // "Kids" is who a present is for, not something dad loves.
        'excluded_interests' => ['kids'],

        // Pairs that must not have a page at all, whatever the catalogue holds.
        // "A child who loves drinks" is a page selling alcohol to a child, and
        // coffee and hunting are not a child's hobby either. Every recipient had
        // all 38 interests until 2026-09-27.
        //
        // `adult` for everyone but a partner (2026-11-24): the tagging review found 15 live
        // erotica pages for a teacher, a grandparent, a colleague, a host and a mum, in three
        // markets, the teacher's opening on a dildo. Nobody searches "erotisch cadeau voor
        // mijn zus" either.
        'excluded_pairs' => [
            'child' => ['drinks', 'coffee', 'hunting', 'adult'],
            'mother' => ['adult'],
            'father' => ['adult'],
            'grandparent' => ['adult'],
            'friend' => ['adult'],
            'colleague' => ['adult'],
            'sibling' => ['adult'],
            'teacher' => ['adult'],
            'host' => ['adult'],
        ],

        /*
         * Which interests a recipient's own page (/for/papa) is built from, in
         * order of preference: the first `hub_interests` of these that have a
         * page of their own.
         *
         * Why a list rather than "most products": the engine retrieves by
         * interest and the recipient only reorders, so the count per interest
         * is the same for every recipient, and it stops at the page size (24).
         * Every interest tied, the tie fell to the enum order, and all ten
         * recipient pages were cooking, coffee and photography: the same 24
         * products for mum, a colleague and a child (found 2026-09-27). Until
         * recipient tags are common enough to tell the recipients apart, this
         * editorial guess is what makes the pages differ. A recipient missing
         * here falls back to the count.
         */
        'hub_interests_by_recipient' => [
            'partner' => ['wellness', 'travel', 'music', 'beauty', 'film', 'cooking'],
            'mother' => ['gardening', 'wellness', 'home', 'reading', 'beauty', 'baking'],
            'father' => ['diy', 'drinks', 'gadgets', 'cycling', 'outdoors', 'cars'],
            'grandparent' => ['gardening', 'reading', 'boardgames', 'nature', 'home', 'wellness'],
            'child' => ['science', 'boardgames', 'craft', 'art', 'football', 'gaming'],
            'friend' => ['boardgames', 'drinks', 'music', 'film', 'travel', 'gadgets'],
            'colleague' => ['coffee', 'home', 'reading', 'tech', 'wellness', 'drinks'],
            'sibling' => ['gaming', 'music', 'fashion', 'fitness', 'film', 'travel'],
            'teacher' => ['reading', 'gardening', 'coffee', 'home', 'craft', 'wellness'],
            'host' => ['drinks', 'home', 'cooking', 'baking', 'gardening', 'coffee'],
        ],

        // Seconds a rendered page's product list is cached. A day: the
        // planner reruns nightly and the key carries its timestamp, so a
        // fresh plan never waits for this to run out.
        'cache_ttl' => 86400,
    ],

    /*
    |--------------------------------------------------------------------------
    | Gift personas drafted from what people search for
    |--------------------------------------------------------------------------
    |
    | Nightly, per market: gift searches read as briefs ("sister + yoga") that
    | were searched often enough, and that no persona or landing page answers
    | yet, become DRAFT persona plans for a person to approve. Nothing here
    | publishes. See docs/features/persona-demand.md.
    */
    'persona_demand' => [
        // How far back the searches are counted. A quarter: long enough for a
        // small market to reach the bar, short enough that last year's
        // Christmas rush does not draft personas in June.
        'window_days' => 90,

        // A reading needs this many searches in the window... Five is the bar
        // the list signals and offline ideas use for "several different
        // people", and a search count is weaker evidence than five owners,
        // which is why the next rule is there too.
        'min_searches' => 5,

        // ...spread over at least this many different days. One person, or
        // one crawler, searching the same thing five times in an afternoon is
        // not demand; three separate days is somebody coming back, or several
        // somebodies.
        'min_days' => 3,

        // Distinct products that must answer the brief before a draft is
        // written: the owner's minimum of eight for a persona. A draft the
        // catalogue cannot fill would sit in the planner unbuildable.
        'min_products' => 8,

        // Drafts per market per night, the most searched first. A cap so a
        // burst of demand gives an editor a short list to read, not a
        // planner full of placeholders; the rest wait for the next night.
        'max_drafts' => 3,

        // Most searched queries read back from search_log per run. A reading
        // searched once cannot reach the bar, and the long tail is where
        // crawler-minted strings live.
        'log_rows' => 2000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Budget bands on a persona page
    |--------------------------------------------------------------------------
    |
    | Under the curated products, a persona offers three tabs: around 15,
    | around 40 and around 100 (in the market's currency, which is the euro
    | everywhere today). Each is the suggestion engine's answer to the
    | persona's brief at that budget, so the page helps whatever somebody
    | means to spend. See docs/features/persona-budgets.md.
    */
    'persona_budgets' => [
        /*
         * The three price points, in cents, each with the band it searches.
         *
         * 15, 40 and 100 because they are the three amounts people name
         * when they talk about a present: a small something (a colleague,
         * a host), a proper present (a friend, a sibling) and a big one (a
         * partner, a parent, a round birthday). The bands meet with no gap
         * between them, so no price falls through, and each reaches a bit
         * above its point: "around 40" that stops at 40 is "up to 40", and
         * nobody means that. Floors keep the bands apart, so the 100 tab is
         * not the 40 tab again with a few dearer things mixed in.
         *
         * The help page names the three amounts (`help.find_personas` in
         * four languages): change them there too.
         */
        'bands' => [
            ['around' => 1500, 'min' => 500, 'max' => 2500],
            ['around' => 4000, 'min' => 2500, 'max' => 6000],
            ['around' => 10000, 'min' => 6000, 'max' => 15000],
        ],

        // Products per tab: two rows of three, the persona grid's width.
        'per_band' => 6,

        // A tab with fewer is left out rather than shown half empty; a page
        // where no tab reaches it shows no tabs at all.
        'min_per_band' => 3,

        // Seconds the bands of one persona are cached. A day: the catalogue
        // changes overnight, and the key carries the edition's last build,
        // so a rebuilt persona never waits for this.
        'cache_ttl' => 86400,
    ],

    /*
    |--------------------------------------------------------------------------
    | Reading a pasted link
    |--------------------------------------------------------------------------
    |
    | A link somebody pastes into a list is looked up in our catalogue or
    | through a connector first; only a shop we know nothing about is fetched.
    | These bound that fetch. It runs in a queued job, so the limits protect the
    | shops and our worker, not a visitor waiting on a page. See
    | docs/features/pasted-links.md.
    */
    'page_reading' => [
        // Seconds for the whole request, and for the connection alone. A shop
        // page that has not answered in five seconds will not be read by a
        // person either; the item stays as typed and nothing is lost.
        'timeout' => 5,
        'connect_timeout' => 3,

        // A product page's HTML is typically 100-600 KB. Two megabytes is room
        // for a heavy one and a ceiling on a link to something that is not a
        // page at all.
        'max_html_bytes' => 2 * 1024 * 1024,

        // Before re-encoding. A phone photo is 2-6 MB.
        'max_image_bytes' => 8 * 1024 * 1024,

        // Requests per shop per minute, across every visitor. A person pasting
        // twenty links from one shop is fine; a loop hammering one host is not
        // something we should be the source of.
        'per_host_per_minute' => 20,

        // One read serves everyone who pastes the same link for a week. A
        // price older than that is shown only as "what the page said".
        'cache_days' => 7,

        // Iframely, asked when a shop refuses our reader (owner's call,
        // 2026-09-26; see IframelyReader). This is Iframely's hashed `key`,
        // the form their dashboard gives for use outside a server, not the
        // raw `api_key`. Blank turns it off.
        'iframely_key' => env('IFRAMELY_KEY'),

        // Calls per day, reads and pictures together. A paid plan is billed
        // per call; a loop of refused links must not run up the bill. Each
        // link costs at most two calls, and its answer is cached for all.
        'iframely_per_day' => (int) env('IFRAMELY_PER_DAY', 200),
    ],

    /*
    |--------------------------------------------------------------------------
    | Image proxy (docs/features/image-proxy.md)
    |--------------------------------------------------------------------------
    |
    | Product pictures resized to WebP on our own address instead of hot-linked
    | from the shop. IMAGE_PROXY_ENABLED=false switches it off: the pages go
    | back to the original URLs at once (they carry both), and nothing else
    | changes. Stored copies stay on the media volume until pruned.
    */
    'image_proxy' => [
        'enabled' => (bool) env('IMAGE_PROXY_ENABLED', true),

        // The widths a page may ask for. 160 and 320 are a phone's search card
        // at 1x and 2x; 480 and 640 a desktop card and the product picture at
        // 1x; 960 the product picture on a 2x screen. A width not listed is a
        // 404, so the disk holds at most five copies of any picture.
        'widths' => [160, 320, 480, 640, 960],

        /*
         * The image servers a picture may come from: a host, or any subdomain
         * of it. A picture on another host keeps its original URL. These are
         * the servers in our feeds (bol, eBay, Tradedoubler, Awin's
         * productserve, Coolblue's Bynder); `php artisan bc:image-hosts` lists
         * the hosts the catalogue actually holds and which are covered.
         * IMAGE_PROXY_HOSTS adds more, comma-separated, without a deploy.
         *
         * Amazon is refused in code whatever is listed here (invariant 6).
         */
        'hosts' => array_values(array_filter(array_merge(
            [
                'media.s-bol.com',
                'i.ebayimg.com',
                'img.tradedoubler.com',
                'images.awin.com',
                'productserve.com',
                'bynder.com',
                // Shop banners in authored articles (owner, 2026-11-10: the
                // Black Friday guide): partners' own campaign images.
                'image.vandenborre.be',
                'image.coolblue.be',
                'image.coolblue.nl',
            ],
            array_map('trim', explode(',', (string) env('IMAGE_PROXY_HOSTS', ''))),
        ))),

        // WebP quality. 80 is where product shots on white stop showing
        // ringing around edges; each step above adds size for no visible gain.
        'quality' => 80,

        // A browser is waiting for this, so less than the page reader's 5 s.
        // A shop that has not answered in four seconds is sent to the original.
        'timeout' => 4,

        // Before decoding. A product shot is 50-800 KB; five megabytes is room
        // for a heavy PNG and a ceiling on anything that is not a picture.
        'max_bytes' => 5 * 1024 * 1024,

        // New copies made per minute, per visitor and site-wide. A search page
        // is 24 cards; 120 is five fresh pages a minute from one browser.
        // Serving a stored copy never counts.
        'fetches_per_minute' => 120,
        'fetches_per_minute_total' => 1200,

        // Copies older than this are deleted by bc:prune-image-cache (nightly)
        // and made again on the next view: how a picture a shop replaced behind
        // the same URL eventually shows, and a ceiling on the disk.
        'keep_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Gift Whisperer
    |--------------------------------------------------------------------------
    */
    'gift' => [
        // Cents. Outside this window an item is not a gift: below it reads as an
        // afterthought, above it as an obligation.
        'min_price' => 500,
        'max_price' => 50000,

        /*
         * Eight, from four (owner's call, 2026-09-14).
         *
         * Four is a board you take in at a glance and also a board where one
         * wrong guess is a quarter of the answer. Eight is enough for the
         * spread across interests to be visible — with two interests asked,
         * four each — and still one screen.
         */
        'results' => 8,

        /*
         * Tags first (owner, 2026-11-15). When an interest has at least this
         * many tagged products, giftable and in stock, the engine takes its
         * candidates from the tags alone and skips the text search over every
         * offer, which took up to 55 seconds for interests whose words are
         * common ("music", "gaming"). 300 is the candidate pool: enough tagged
         * products to fill it. Zero switches this off.
         */
        'tags_first_minimum' => 300,

        // Maximal Marginal Relevance. Without diversification the top four are
        // near-duplicates, because whatever scores well scores well for the same
        // reasons. 0.65 favours relevance while still breaking up clusters.
        'mmr_lambda' => 0.65,

        // Score weights, summing to 100. The fallback when a profile names none;
        // `demand` is absent here so an unweighted profile leaves the bestseller
        // signal switched off rather than silently on.
        'weights' => [
            // 50 and a preference weight since 2026-09-29: the vibe (10) went
            // to the pairs of opposites, which now carry the feel, and the
            // values' 10 to interest fit (both questions removed site-wide).
            'interest_fit' => 50,
            'budget_fit' => 20,
            'surprise' => 20,
            'preference' => 10,
        ],

        // Budget fit peaks below the stated maximum rather than at the cheapest
        // option: a €12 gift against a €100 budget reads as thoughtless, not
        // thrifty.
        'budget_sweet_spot' => 0.85,

        /*
         * Thumbs up and down on the ideas (docs/features/find-a-gift.md).
         *
         * `min_voters`: different people (one vote each per product) who must
         * have voted before everybody's thumbs move a product for anybody
         * else. It is the privacy guarantee of the crowd signal: below it, one
         * person's taste, or what they think of their mum's, would show in a
         * stranger's results. Deliberately NOT tied to GIFT_MIN_OWNERS, which
         * production has lowered to 1 for the list signals: a thumb costs one
         * click, so one person must never be enough. Never lower it to fill a
         * page; GiftFeedback::minVoters() refuses anything under two.
         *
         * A crowd vote is deleted a year after it was last changed
         * (PrunePersonalDataCommand::RETENTION['gift_votes'], quoted on the
         * privacy page). Tastes move; a year of votes is what "people liked
         * this" should mean.
         */
        'feedback' => [
            'min_voters' => (int) env('GIFT_FEEDBACK_MIN_VOTERS', 5),
        ],

        /*
        |----------------------------------------------------------------------
        | Suggestion profiles
        |----------------------------------------------------------------------
        |
        | The same engine answers two questions — "what should I buy them?" and
        | "what do I want?" — and they are not the same question, even though
        | the retrieval, the diversification and the explanation all are.
        |
        | `budget_shape` is the one that would silently go wrong if this were a
        | single profile. The sweet-spot curve exists because a cheap *gift*
        | reads as thoughtless, which is a fact about how a present is received
        | by another person. Nobody thinks their own €12 wish is thoughtless, so
        | applying that curve to your own list would quietly push every
        | affordable thing to the bottom — and look exactly like a working
        | feature while doing it.
        |
        | Keys mirror the shape the discovery modes' profiles had. The discovery
        | modes themselves were removed on 2026-09-07 (see discovery-modes.md),
        | so there is no dial left to fold these into; the shape just stayed.
        */
        'profiles' => [
            'for_someone' => [
                'weights' => [
                    'interest_fit' => 40,
                    'budget_fit' => 20,
                    // 10, from 20, to pay for recipient_fit and occasion
                    // below (2026-09-14). Surprise still stops the best-
                    // stocked product winning every tie; it never needed
                    // twenty points to do that.
                    'surprise' => 10,
                    // Which way their taste goes: modern or vintage, natural
                    // or technical, and the rest of the seven axes. 15 since
                    // 2026-09-29: 5 of its own and the 10 the vibe had, now
                    // that the pairs carry the feel (vibe and values removed
                    // site-wide; the values' 10 is not handed on).
                    'preference' => 15,
                    // An editor's `recipient:mother` tag meeting "mother" in
                    // the brief. Small: it decides between two good answers.
                    'recipient_fit' => 5,
                    // An editor's `occasion:christmas` tag meeting the
                    // brief's occasion, or the word in the title. Zero until
                    // tags existed: title words alone were too thin to trust.
                    'occasion' => 5,
                    /*
                     * Zero, deliberately, and the zero is the decision.
                     *
                     * A bestseller chart is a demand signal we now hold, and
                     * this is the one place it must not be spent. `surprise`
                     * exists to stop the best-stocked product winning every
                     * tie; paying for demand alongside it would cancel that out
                     * and turn the Whisperer into a chart, while looking like a
                     * working feature. Chart products still reach the candidate
                     * pool — see SuggestionEngine::withDemandCoverage() — they
                     * just earn their place on the same terms as everything
                     * else. Raising this is a product decision, not a tuning
                     * one.
                     */
                    'demand' => 0,
                    /*
                     * Enough different people shopping for someone like
                     * this kept it on a list (docs/features/crowd-picks.md).
                     * Ten, as much as vibe: a present five givers chose for
                     * the same kind of person is better evidence than a
                     * title word, and still not enough to beat a product
                     * that answers the interests on its own.
                     */
                    'crowd' => 10,
                    /*
                     * Thumbs (docs/features/find-a-gift.md, "Thumbs up,
                     * thumbs down"). `feedback` is the owner's own thumbs
                     * for this saved person: a candidate sharing a liked
                     * idea's interest, category and brand gains up to 12,
                     * a little over vibe, because the owner told us about
                     * this very person; well under interest fit, because
                     * one click must not outweigh the whole brief. Weights
                     * inside the signal: App\Services\Gift\PersonFeedback.
                     *
                     * `crowd_votes` is everybody's thumbs, once enough
                     * different people voted (giftcoves.gift.feedback). Six,
                     * a little over half of `crowd`: a thumb costs a second,
                     * keeping something on a list is a stronger act.
                     */
                    'feedback' => 12,
                    'crowd_votes' => 6,
                ],
                'mmr_lambda' => 0.65,
                'budget_shape' => 'sweet_spot',
            ],

            'for_myself' => [
                'weights' => [
                    'interest_fit' => 40,
                    // Any affordable price is equally fine, so the signal
                    // carries less and discriminates less.
                    'budget_fit' => 10,
                    // Still present, and lower. You already know your own
                    // taste, so the job is fewer blind spots rather than
                    // novelty for its own sake — but at zero the list collapses
                    // into whatever is best stocked.
                    'surprise' => 15,
                    // Your own taste, worth more here than when buying for
                    // someone else: on your own list the finish is half the
                    // point of wanting the thing. 25 since 2026-09-29: 10 of
                    // its own and the vibe's 15 (vibe and values removed
                    // site-wide; the values' 15 is not handed on).
                    'preference' => 25,
                    // Small, and the opposite sign to the gift case. Nobody
                    // wants a surprising kettle on their own list; they want the
                    // one that turns out to be good, and "lots of people bought
                    // it" is the cheapest available evidence of that. Kept low
                    // so it breaks ties rather than choosing.
                    'demand' => 5,
                    // No other person to be for.
                    'recipient_fit' => 0,
                    // Half the gift case: people with your interests kept
                    // it, which breaks ties on your own list rather than
                    // choosing for you.
                    'crowd' => 5,
                    // No saved person on your own list, so no `feedback`;
                    // everybody's thumbs at half the gift case, as `crowd`.
                    'feedback' => 0,
                    'crowd_votes' => 3,
                ],
                // Slightly stronger diversification: a wishlist of four
                // variations on one thing is less useful than a gift page of
                // them, because you will actually be given all four.
                'mmr_lambda' => 0.6,
                'budget_shape' => 'in_range',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Daily Picks
    |--------------------------------------------------------------------------
    */
    /*
     * The "biggest drops" column beside the Daily Cove.
     *
     * A percentage on a cheap thing is noise: a phone case whose median is
     * €25 and which is now €4.70 is an 81% drop and not a find. Left on
     * percentage alone the column filled with silicone covers, which is
     * accurate, useless, and makes the whole page look like a bargain bin.
     */
    'deals' => [
        // Seen recently enough that we would stand behind the price.
        'window_days' => 14,

        // Below this a percentage swing says more about the price point than
        // about the offer.
        'min_price' => 2000,

        // And the saving has to be worth crossing the room for, in money and
        // not only in percent.
        'min_saving' => 1000,

        // One product per brand: six covers from one maker is one fact
        // repeated, the same reason feed discovery takes one feed per
        // advertiser.
        'per_brand' => 1,

        'limit' => 6,
    ],

    'picks' => [
        /*
         * Six, because the page shows them three across in two full rows.
         *
         * Seven left a single card alone on a third row, which reads as a
         * product that failed to load rather than the end of the list. The
         * number is a layout fact before it is an editorial one — an edition is
         * as long as its grid is wide, and the grid is three wide because it
         * shares the container with the rail.
         */
        'per_day' => 6,

        /*
         * Below this, the edition does not publish at all.
         *
         * A three-item page is worse than no page: it teaches a returning
         * reader that the column is not worth opening, and that lesson outlasts
         * the bad catalogue day that caused it. Lifted out of EditionBuilder so
         * the curation screen can warn about a locked plan that is under it
         * *before* 06:00 rather than after.
         */
        'minimum' => 3,

        /*
         * Top a thin day up from Amazon (owner, 2026-11-25: "Use amazon as well to find
         * gifts for the coves for thin db"): when the catalogue has fewer than `per_day`
         * finds on the theme, ASIN Data API's search on the day's words fills the rest,
         * shown as Amazon cards without a price. Markets with a storefront only, and
         * only beside a find of our own. EditionBuilder::amazonFinds().
         */
        'amazon_top_up' => (bool) env('DAILY_AMAZON_TOP_UP', true),

        /*
         * A Daily with no editorial is held, not published.
         *
         * On 27 Sep 2026 be-nl's edition published as a title over six
         * products: the writer was asked, nothing came back, and the page went
         * out bare with nobody told. Held, the column keeps showing the last
         * edition, and the plan for the day carries the reason in /admin. An
         * authored plan is never held: its prose is on the plan, not waiting on
         * a model. Off only where the model is deliberately off and a bare
         * page is wanted anyway, a local machine for instance. See
         * docs/features/daily-cove.md.
         */
        'require_editorial' => (bool) env('DAILY_REQUIRE_EDITORIAL', true),

        // Fixed drop time makes it an appointment, like a daily puzzle.
        'drop_time' => '09:00',

        // Never repeat a product within this window.
        'memory_days' => 90,

        // Themes are avoided for this long, so the editorial voice does not loop.
        'theme_memory_days' => 60,

        // Surprise scoring: deliberately ranks for the OPPOSITE of what
        // retailers rank for. Embedding distance from the category centroid is
        // the strongest known signal and is deferred to Phase 8 — the scorer
        // takes an open extras map so it folds in without reshaping anything.
        'surprise_weights' => [
            'category_rarity' => 0.35,
            'brand_rarity' => 0.25,
            'price_oddity' => 0.15,
            'freshness' => 0.15,
            'merchant_exclusivity' => 0.10,
        ],

        // The high-discount lane. Measured against our own 30-day median, not a
        // merchant-supplied "was" price, which is frequently fiction.
        'discount' => [
            'min_percent' => 25,
            // Cents. 40% off a €5 cable is not a deal worth a slot.
            'min_absolute_saving' => 1500,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Buying guides
    |--------------------------------------------------------------------------
    */
    /*
     * `items_per_guide` and `min_products` had no readers until the fold: the
     * builder used class constants of 7 and 5, the topic model tested viability
     * against 6, and the miner used a third 5 of its own. Three numbers for two
     * questions, and the one an editor could see in config was the one nothing
     * obeyed.
     *
     * They now say what has actually produced every guide on the site. Seven
     * entries is long enough to be a real comparison and short enough that each
     * one earns its place; below five it is a list with gaps and reads as one,
     * which is also the threshold the miner already refused to offer a topic
     * under. See App\Enums\CoveKind::targetItems() and minimumItems().
     */
    'guides' => [
        'items_per_guide' => 7,
        'min_products' => 5,
        'topic_window_days' => 30,
        'freshness_check_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Seasonal series
    |--------------------------------------------------------------------------
    |
    | A season is months long and holds several distinct subjects, so it is
    | published as a series of parts rather than as one page written once. See
    | docs/features/seasonal-series.md.
    |
    */
    'seasons' => [
        /*
         * The most parts one season may be split into.
         *
         * Four, because that is what the calendar can actually supply: a
         * seasonal entry in config/cove_seasons.php carries three or four
         * product nouns, and a part is one noun. Raising this does not invent a
         * fifth subject, it only lets a mined query that happened to merge into
         * the topic become a page — and those are phrases people typed, not
         * subjects somebody chose.
         *
         * It is also roughly the most a reader will follow. "Part 7 of 9" is a
         * table of contents, and the window is not long enough to space nine
         * pages far enough apart to be worth indexing separately.
         */
        'max_parts' => 4,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages an article may link to
    |--------------------------------------------------------------------------
    |
    | The destinations behind `[[page:key]]`. A curated map rather than a free
    | path, for the same reason every other link token is checked: a writer
    | asked for a link to "the gift finder" will invent `/gifts`, `/gift-finder`
    | and `/tools/gifts` with equal confidence, and each one is a 404 in the
    | middle of an article.
    |
    | Unlike products and brands this list is ours rather than a feed's, so it
    | needs no per-article allowlist — every key here is valid in every market.
    | The value is the path after `/{market}/`; an empty string is the market
    | home page.
    |
    | Adding a page here is the only step needed to make it linkable. Renaming a
    | route without updating this is caught by EditorialLinkTest, which resolves
    | every entry against the router.
    */
    'linkable_pages' => [
        'home' => '',
        'search' => 'search',
        'daily' => 'daily',
        'guides' => 'guides',
        'brands' => 'brands',
        'gift-whisperer' => 'gift',
        'gift-cove' => 'gift-cove',
        'wishlists' => 'lists',
        'scanner' => 'scan',
        'secret-santa' => 'santa',
        'surprise' => 'surprise',
    ],

    /*
     * Where an article may link out with `[[source:URL|label]]` (2026-11-07):
     * the bodies that publish the rules an advice article explains. A host
     * matches its domain or any subdomain of it, https only
     * (CoveMarkup::source()). Anything else renders as its label.
     *
     * Governments, regulators, ombudsmen, the European consumer centres and
     * the consumer organisations, per market served. Not shops, not brands and
     * not other publishers: a link here is an "official source" in the prose,
     * and a shop's returns page is not one. Add a domain when an article needs
     * it; the list is the whole of the trust.
     */
    'editorial_sources' => [
        // European Union
        'europa.eu',
        // Belgium
        'belgium.be',
        'economie.fgov.be',
        'consumentenombudsdienst.be',
        'mediationconsommateur.be',
        'eccbelgie.be',
        'cecbelgique.be',
        'gegevensbeschermingsautoriteit.be',
        'autoriteprotectiondonnees.be',
        'test-aankoop.be',
        'test-achats.be',
        'bpost.be',
        // The Netherlands
        'rijksoverheid.nl',
        'overheid.nl',
        'acm.nl',
        'consuwijzer.nl',
        'eccnederland.nl',
        'autoriteitpersoonsgegevens.nl',
        'degeschillencommissie.nl',
        'consumentenbond.nl',
        'thuiswinkel.org',
        'postnl.nl',
        // United Kingdom (en) and Spain (es)
        'gov.uk',
        'citizensadvice.org.uk',
        'consumo.gob.es',
        'ocu.org',
        // Added 2026-11-07 for the gift-card guides: the Belgian Chamber (bills),
        // FOD WASO (werk.belgie.be), the RSZ (socialsecurity.be) and the National
        // Labour Council (cnt-nar.be), which set the ecocheque rules; the Dutch
        // courts' rulings (rechtspraak.nl). All government bodies.
        'dekamer.be',
        'lachambre.be',
        'belgie.be',
        'belgique.be',
        'socialsecurity.be',
        'cnt-nar.be',
        'rechtspraak.nl',
        // The Dutch Government Gazette (laws as published) and the House of
        // Representatives (answers to parliamentary questions).
        'officielebekendmakingen.nl',
        'tweedekamer.nl',
    ],

    /*
    |--------------------------------------------------------------------------
    | Editorial API
    |--------------------------------------------------------------------------
    |
    | Machine access to the writing surfaces. See docs/features/editorial-api.md.
    |
    */
    'editorial_api' => [
        // Matches EditionBuilder::EDITORIAL_LIMIT, so a Cove reads the same
        // length whoever wrote it — and so an author is told at the door rather
        // than having their last paragraph silently truncated on the way into
        // the edition. Raised from 4000 with the rule that every product gets
        // its own paragraph: at 4000 an author covering seven finds had 570
        // characters each, and the truncation took the last product's link
        // token with it, so it lost its card as well as its writing.
        'max_editorial_chars' => 8000,

        // Reads are generous on purpose: researching a Cove means looking at a
        // lot of products, and an author who finds lookup expensive starts
        // guessing product ids instead, which is the failure the lookup exists
        // to prevent.
        'reads_per_minute' => 120,

        // Writes are tighter. Each one rewrites rows, and a writer stuck in a
        // retry loop is the realistic way this gets hammered.
        'writes_per_minute' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Wishlists
    |--------------------------------------------------------------------------
    */
    'wishlist' => [
        // Dedicated secret rather than APP_KEY, so rotating APP_KEY does not
        // orphan every existing claim.
        'claim_hash_secret' => env('CLAIM_HASH_SECRET', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Invitations by email ("Nodig uit op GiftCoves")
    |--------------------------------------------------------------------------
    |
    | Since 2026-09-26 inviting somebody by their address sends them an email.
    | That makes the form a way to mail a stranger on a member's behalf, so each
    | number below is a limit on that, not a tuning knob. See
    | docs/features/friend-invite-mail.md and App\Services\Social\InviteMailer.
    */
    'invites' => [
        /*
         * Addresses one member may invite in 24 hours.
         *
         * Twenty is a birthday party or a family, typed by hand. Nobody invites
         * more real people than that in a day through a one-address form; a
         * member who hits it is pasting a list, which is the use this exists
         * to stop. Counted per address tried, mailed or not, so the cap never
         * behaves differently for an address that asked not to be mailed.
         */
        'daily_limit' => 20,

        /*
         * One email per member per address in this many days.
         *
         * Pressing Invite twice is the commonest way to send somebody the same
         * email twice, and a reminder a week later is a nag from a site they
         * never signed up to. Thirty days lets a genuine "did you see my
         * invitation?" through a month later.
         */
        'repeat_days' => 30,

        /*
         * "This is spam" complaints after which a member's invitations stop
         * being emailed. The invitations still work: they are recorded and
         * turn into a connection when the person signs in, exactly as before
         * emails existed. One complaint can be a misunderstanding (a friend
         * who forgot they gave their address); three different people saying
         * so is a pattern. Complaints are kept a year (bc:prune-personal-data),
         * so the stop lifts itself once they age out.
         */
        'complaint_limit' => 3,

        /*
         * Days the "Uitnodiging aannemen" button in the email keeps working.
         *
         * The button signs a new invitee straight in (the email already proves
         * they own the address), so it is a credential, and it expires. Not a
         * magic link's fifteen minutes: an invitation is read when the person
         * gets round to it, often days later, and a button that is dead by
         * then would send most invitees back to a second email. Two weeks
         * covers "I'll look at it this weekend" twice. After that, or once
         * used, the button leads to the sign-in page with the address filled
         * in, which still works. Stated in the privacy policy; tokens are
         * deleted by bc:prune-personal-data once used or expired.
         */
        'accept_days' => 14,
    ],

    /*
    |--------------------------------------------------------------------------
    | Occasion reminders
    |--------------------------------------------------------------------------
    |
    | "Your mother's birthday is in two weeks." Fired by SendOccasionReminders
    | once a day, for three things that carry a date: a recipient's birthday, a
    | Secret Santa exchange, and the occasion on a list.
    |
    | No env() on either of these on purpose. They are edited in the admin
    | panel — Operations → Reminders — and stored in `connector_settings`, so
    | putting them in the environment as well would be two places to change one
    | thing, with the deploy needed to make the second one stick. What is here
    | is the default a fresh install runs on.
    */
    'reminders' => [
        /*
         * Days before the date, and the whole shape of the feature.
         *
         * A single lead time has to be either too early to be useful or too
         * late to be actionable: thirty days is "there is time to find
         * something good", fifteen is "decide", two is "it is now". More than
         * three windows and the reminder becomes the noise it exists to cut
         * through — and a muted channel is silent at the moment that matters.
         *
         * Sorted descending when applied, and de-duplicated: two identical
         * leads would write the same notification twice, and the dedupe key
         * includes the lead.
         */
        'lead_days' => [30, 15, 2],

        /*
         * Also by email, not only in the inbox.
         *
         * The in-app inbox is read by somebody who came back to the site, and
         * the entire point of a reminder is that they have not. Off makes the
         * reminder in-app only; the notification row is written either way, so
         * turning email off never loses the record.
         */
        'email' => true,

        /*
         * Three gift ideas in the reminder about somebody else's birthday or
         * occasion, on the window nearest `ideas_lead_days` (with the windows
         * above, the fifteen-day one). Not a window of its own: the ideas join
         * a reminder that is going out anyway, so nobody gets a fourth email.
         * Two weeks because that is the owner's ask (2026-09-26): time to
         * choose and still have it delivered. See docs/features/gift-history.md.
         */
        'ideas' => true,
        'ideas_lead_days' => 14,
    ],

    /*
    |--------------------------------------------------------------------------
    | AI
    |--------------------------------------------------------------------------
    |
    | HARD INVARIANT: AI is only ever called from a queued job, never from a
    | request handler. A visitor request must never be able to cause AI spend.
    | With ai.enabled = false the site still works — curated daily-pick themes
    | and template guide copy.
    */
    'ai' => [
        'enabled' => (bool) env('AI_ENABLED', false),
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5'),

        'default_daily_cap' => 20,

        // Every AI caller must register a key here, otherwise its spend is
        // invisible in the admin usage table.
        /*
         * Calls per feature per day. Measured against what the callers actually
         * do, not guessed — a cap set from a stale comment is a cap nobody can
         * reason about.
         *
         *   daily_picks  EditionBuilder, once per market per day: one call for
         *                the theme, one for the editorial. 5 markets × 2 = 10,
         *                doubled by the job's single retry. 30 is 3× headroom.
         *                (Was 60, from a comment claiming "1 theme + 7 blurbs" —
         *                there is no per-pick blurb call and there never was.)
         *
         *   guide_copy   GuideBuilder, one call per Cove. An edition builds at
         *                most one per market per day, and only when a topic is
         *                ripe: 0–5.
         *
         *   gift_angles  WidenGiftAngles, one call per market per night: 5. Also
         *                carries the credential test from the settings page.
         *
         *   community_triage
         *                TriageCommunityPost, one call per question or answer
         *                posted, doubled by the job's single retry. This is the
         *                only cap driven by *visitor* volume rather than by a
         *                schedule, so it is both the largest and the one that
         *                matters most: reaching it does not break anything, it
         *                just means the rest of the day's posts wait for a human
         *                instead of publishing themselves. 400 is roughly 200
         *                posts a day across five markets, which is far more
         *                community than this site has and cheap enough to be
         *                wrong about.
         */
        'caps' => [
            'daily_picks' => 30,
            'guide_copy' => 30,
            'gift_angles' => 20,
            'community_triage' => 400,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Who operates this site
    |--------------------------------------------------------------------------
    |
    | The legal identity behind GiftCoves, in one place because it appears in
    | three documents in four languages and a company number that disagrees with
    | itself across twelve files is a real problem rather than a typo.
    |
    | The legal pages interpolate these. Anything left empty is rendered as a
    | visible gap rather than silently omitted — an address that quietly vanishes
    | from an imprint is worse than one that says it is missing, because Belgian
    | law requires it to be there and only the visible version gets fixed.
    |
    | `company_number` is the Belgian enterprise number, which doubles as the VAT
    | number prefixed with BE.
    */
    'company' => [
        /*
         * Symergo CommV is the operating entity; GiftCoves is the site it runs.
         *
         * The legal form belongs in the name rather than being implied: a
         * Belgian imprint has to identify the company as it is registered, and
         * "Symergo" alone does not say who is liable for what. CommV is a
         * commanditaire vennootschap.
         */
        'name' => env('COMPANY_NAME', 'Symergo CommV'),
        'number' => env('COMPANY_NUMBER', 'BE0566975391'),
        'address' => env('COMPANY_ADDRESS', 'Schoonzichtlaan 13A, 3012 Leuven, Belgium'),

        /*
         * These mailboxes do not exist yet.
         *
         * Both are published in the legal pages and `email` is also
         * MAIL_FROM_ADDRESS, so until they are created a reply to any mail the
         * site sends bounces, and the GDPR contact point the privacy policy
         * commits to answering within a month is unreachable. That second one is
         * itself a compliance problem, not a to-do.
         *
         * Overridable by env so a working address can be swapped in without a
         * deploy.
         */
        'email' => env('COMPANY_EMAIL', 'hello@giftcoves.com'),
        'privacy_email' => env('PRIVACY_EMAIL', 'privacy@giftcoves.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Registrations
    |--------------------------------------------------------------------------
    |
    | Who hears about a new account. Asked for 2026-09-12: the site is small
    | enough that every registration is news. Null or empty means nobody is
    | mailed, which is the default so a fresh environment never mails an
    | owner it does not have. Sent from App\Services\Auth\Registration, queued.
    */
    'registrations' => [
        'notify' => env('REGISTRATION_NOTIFY_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Feedback
    |--------------------------------------------------------------------------
    |
    | Who is mailed each report from the form on /help (App\Mail\FeedbackMail,
    | queued). Falls back to the registrations address, because the person who
    | wants to hear about new accounts is the person reading the reports, and
    | an environment that already names one should not go silent for want of
    | a second variable. Null or empty on both means nobody is mailed. The
    | fallback is applied in FeedbackController, not with env()'s default:
    | a present-but-empty `FEEDBACK_NOTIFY_EMAIL=` returns '' and would skip it.
    */
    'feedback' => [
        'notify' => env('FEEDBACK_NOTIFY_EMAIL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Editable page copy
    |--------------------------------------------------------------------------
    |
    | The templated prose on search and brand pages is editable in admin, with
    | several variants per slot. This decides how often a given page swaps to a
    | different one.
    |
    | Not per request, deliberately. A page whose wording changes on every load
    | cannot be cached, flickers for anyone who hits back, and shows a crawler a
    | different document each fetch — which reads as an unstable page rather than
    | a fresh one. The draw is deterministic given the page and the period, and
    | the period is what moves.
    |
    |   weekly   default. Stable through any crawl window, visibly different a
    |            month later. ISO weeks, so the boundary is a Monday.
    |   daily    faster churn. Fine, and it costs edge-cache hit rate.
    |   monthly  slower.
    |   static   one variant per page, forever — the setting for comparing two
    |            rewrites rather than churning through them.
    |
    | Variety ACROSS pages is always on and is not affected by this: the page's
    | own identity is in the seed, so two brands never share a draw by default.
    */
    'copy' => [
        'rotation' => env('COPY_ROTATION', 'weekly'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Connectors
    |--------------------------------------------------------------------------
    */
    'connectors' => [
        /*
         * ASIN Data API (Traject Data), for one thing only: which ASIN a barcode is on
         * amazon.com.be and amazon.nl, so a product can link to the same product on
         * Amazon without a price (docs/features/amazon-links.md, owner 2026-11-23).
         * One credit per barcode asked. Asked in a queued job, never in a request,
         * only for products a person (not a crawler) saw, and at most
         * `lookups_per_day` a day across both storefronts. "Not on Amazon" is asked
         * again after `recheck_days`, a found ASIN after the same.
         */
        'asindata' => [
            'key' => env('ASINDATA_API_KEY'),
            'lookups_per_day' => (int) env('ASINDATA_LOOKUPS_PER_DAY', 1000),
            'recheck_days' => (int) env('ASINDATA_RECHECK_DAYS', 60),
            // Amazon's own search, for the "Op Amazon" section under search results
            // (AmazonSearch): new terms asked per day, and how long a term's answer is kept.
            'searches_per_day' => (int) env('ASINDATA_SEARCHES_PER_DAY', 100),
            'search_cache_days' => (int) env('ASINDATA_SEARCH_CACHE_DAYS', 7),
            // Amazon's order of results: `bestseller_rankings` (owner's decision,
            // 2026-11-23). The manual's listed values are most_recent,
            // price_low_to_high, price_high_to_low, featured, average_review;
            // bestseller_rankings is not among them, so the API may treat it as
            // Amazon's own order. Empty also gives Amazon's own relevance order.
            'search_sort' => (string) env('ASINDATA_SEARCH_SORT', 'bestseller_rankings'),
            // Seconds. A lookup the API has not cached can take a while on its side.
            'timeout' => 30,
        ],

        'awin' => [
            'enabled' => true,
            'chunk_size' => 1000,

            /*
             * Awin publisher accounts.
             *
             * More than one, because an advertiser is only reachable through the
             * account actually joined to them. Vanden Borre sits under a
             * separate account from Coolblue and Krefel, and its feeds are
             * completely absent from the primary account's feed list — not
             * "Not Joined", simply not there.
             *
             * Each feed records which account it came from, so the connector
             * downloads it with the right key. Accounts with no token are
             * skipped, which is what lets this ship before the second set of
             * credentials exists.
             *
             * Skipping them *silently* was a mistake, and it cost a publisher's
             * worth of catalogue. `AWIN_VDB_*` was set in `.env` and never
             * passed through `docker-compose.coolify.yml`, so a laptop ingested
             * from two accounts and every deployed environment ingested from
             * one — with no error, because "no token" and "token that cannot
             * reach me" look identical from here.
             *
             * `declared` is the fix: the filter still decides what runs, but
             * the full list survives so a diagnostic can say *which* account is
             * absent and *which* variable to go and set. See `bc:check-config`
             * and the top of `bc:awin-feeds`.
             */
            'accounts' => array_filter([
                'default' => [
                    'label' => 'GiftCoves',
                    'api_token' => env('AWIN_API_TOKEN'),
                    'publisher_id' => env('AWIN_PUBLISHER_ID'),
                ],
                'vandenborre' => [
                    'label' => 'Vanden Borre',
                    'api_token' => env('AWIN_VDB_API_TOKEN'),
                    'publisher_id' => env('AWIN_VDB_PUBLISHER_ID'),
                ],
            ], fn (array $account) => filled($account['api_token'])),

            /** Every account this build knows about, and the variable each needs. */
            'declared_accounts' => [
                'default' => ['label' => 'GiftCoves', 'env' => 'AWIN_API_TOKEN'],
                'vandenborre' => ['label' => 'Vanden Borre', 'env' => 'AWIN_VDB_API_TOKEN'],
            ],

            // Kept for anything still reading the single-token form.
            'api_token' => env('AWIN_API_TOKEN'),
            'publisher_id' => env('AWIN_PUBLISHER_ID'),

            /*
             * Advertisers we actually want, matched loosely on name.
             *
             * An allowlist rather than "the biggest feeds", because feed size is
             * a terrible proxy for usefulness here. FNAC's Belgian catalogue is
             * 550,000 rows of marketplace listings; Krefel and Coolblue are a
             * tenth the size but sell overlapping mainstream products with real
             * EANs — which is what makes two offers comparable at all.
             *
             * Comparison needs the SAME product at DIFFERENT shops. Three
             * overlapping electronics retailers produce far more comparable
             * products than one enormous marketplace.
             *
             * Two entries here are NOT on comparison grounds, and that is
             * deliberate — the site has to answer "what should I buy for this
             * person", not only "who is cheapest", and electronics alone is a
             * narrow answer to the first question:
             *
             * - dreamland: 31k toys in be-nl, 23k in be-fr. Toys are the most
             *   gift-shaped category on the network and nothing else here sells
             *   them. FNAC's toy catalogue (CatalogJouetsAll, 23k NL / 69k FR)
             *   would be its natural comparison partner and stays excluded — the
             *   rest of FNAC is 1.2M rows of music, books and DVDs, and the
             *   allowlist matches on advertiser, so there is no way to take the
             *   toys without the marketplace.
             * - action: only 188 rows, be-nl only. Kept because it is the sole
             *   low-price general retailer available, which is the price band
             *   gift discovery is otherwise blind to. Small enough that the
             *   download costs nothing; drop it if the rows prove to be junk.
             *
             * Empty array means "no filter", which is how you explore what else
             * is available: bc:awin-feeds --all --dry-run
             */
            'advertisers' => ['krefel', 'coolblue', 'vandenborre', 'dreamland', 'action'],
        ],

        'bol' => [
            'enabled' => true,
            'client_id' => env('BOL_CLIENT_ID'),
            'client_secret' => env('BOL_CLIENT_SECRET'),

            /*
             * Partner site ids, per country.
             *
             * bol attributes a sale through the partner.bol.com click tracker,
             * NOT through a parameter on the product URL — a tracked link is a
             * redirect through their domain carrying a site id. Getting this
             * wrong costs nothing visible: the click works, the visitor buys,
             * and the commission goes to nobody.
             *
             * One id per country, because the setting was built for the two
             * the first site (bstore) earns on: 25421 for Belgium, 1005548 for
             * the Netherlands. GiftCoves has a website code of its own,
             * 1543348, for both (owner, 2026-11-14), so a sale here is no
             * longer booked under bstore. Not a secret: it is in every
             * outbound link. A link stored with an older id is sent out with
             * today's, see MerchantLinks::withCurrentBolSite().
             */
            'partner_site_id' => [
                'BE' => env('BOL_PARTNER_SITE_ID_BE', '1543348'),
                'NL' => env('BOL_PARTNER_SITE_ID_NL', '1543348'),
            ],

            // bol documents 10 requests/second. A token bucket can emit
            // capacity + rate inside a single second — the full bucket plus
            // everything that refills while it drains — so rate 8 / burst 2
            // makes "never more than 10 in any rolling second" actually true.
            // The cost is ~20% throughput, which is the right trade against a 429.
            'rate' => 8.0,
            'burst' => 2,

            // On a 429, drain the bucket and stop trying for this long. Degrade
            // to the remaining sources rather than retrying into the wall.
            'cooldown_seconds' => 60,

            /*
             * Bestseller charts — an internal demand signal, never a page.
             *
             * bol's /products/lists/popular is a browse endpoint: no search
             * term, so what comes back is what bol actually sells the most of.
             * It feeds product suggestions and market-trend identification. Its
             * ranking is never republished as visible content — see
             * docs/features/popularity-charts.md.
             */
            'popular' => [
                'enabled' => true,

                // bol caps page-size at 50.
                'page_size' => 50,

                // 100 entries per chart. Past the first hundred a bestseller
                // list stops being a bestseller list — the tail is ordinary
                // catalogue, and it costs a request per page to collect.
                'pages' => 2,

                /*
                 * Categories pulled per run, and the crawl's depth.
                 *
                 * bol publishes no category-id list, so categories are
                 * discovered from the charts themselves. Bounded per run
                 * because the alternative is an unbounded breadth-first crawl
                 * against a rate-limited API on the first night. Coverage
                 * widens over days instead; what a run defers is logged.
                 */
                'max_categories' => 40,
                'max_depth' => 2,

                /*
                 * NOT the connector's 8.0.
                 *
                 * RateLimiter buckets are per endpoint and share no budget, so
                 * each additional bucket raises what this connector can emit in
                 * one second. `bol:search` and `bol:product` are 8/2 each
                 * already, against a documented 10/s. This runs in a worker
                 * while visitors are searching, and background work has to lose
                 * that race by construction rather than by luck.
                 */
                'rate' => 2.0,
                'burst' => 1,

                // Rank history retention. Long enough for one year-over-year
                // comparison — "was this rising last August too?" is the
                // question a seasonal catalogue needs answered.
                'history_days' => 400,
            ],
        ],

        /*
         * eBay, live like bol and for a different reason.
         *
         * bol is queried live because it has no feed we can take. eBay is
         * queried live because its inventory is *listings* — a listing ends,
         * sells out or changes price on a timescale a nightly feed cannot
         * follow, and a comparison page quoting a price for something that
         * stopped existing yesterday is worse than one that omits eBay.
         *
         * Inert without credentials: EbayConnector::supports() requires both
         * halves of the OAuth pair, so `enabled => true` here costs nothing on
         * an environment that has not been given keys. That is deliberate —
         * the alternative is an EBAY_ENABLED flag that is false everywhere and
         * gets forgotten alongside the credentials it guards.
         */
        'ebay' => [
            'enabled' => (bool) env('EBAY_ENABLED', true),

            // The application keys from an eBay developer account's PRODUCTION
            // keyset. The sandbox keyset authenticates against a different host
            // and returns a catalogue of test data, which reads as "eBay works
            // but sells nothing anyone wants".
            'client_id' => env('EBAY_CLIENT_ID'),
            'client_secret' => env('EBAY_CLIENT_SECRET'),

            /*
             * Market to eBay marketplace.
             *
             * Config rather than a match arm in the enum because the mapping is
             * the part of this integration most likely to be wrong and most
             * expensive to be wrong about — a marketplace the Browse API does
             * not serve returns an empty list, which is indistinguishable from
             * a market where eBay has nothing to sell. Keeping it here means
             * `bc:check-ebay` proves it and an env var fixes it.
             *
             * The reasoning behind each default is in Market::ebayMarketplace().
             * Blank means "never ask eBay for this market".
             */
            'marketplace' => [
                'be-nl' => env('EBAY_MARKETPLACE_BE_NL', 'EBAY_NL'),
                'be-fr' => env('EBAY_MARKETPLACE_BE_FR', 'EBAY_FR'),
                'nl-nl' => env('EBAY_MARKETPLACE_NL_NL', 'EBAY_NL'),
                'en' => env('EBAY_MARKETPLACE_EN', 'EBAY_NL'),
                // The one market Awin and bol both leave empty, and the one
                // eBay actually serves natively. Unpublished markets still
                // route, so this is supply waiting for the switcher to open.
                'es' => env('EBAY_MARKETPLACE_ES', 'EBAY_ES'),
            ],

            /*
             * eBay Partner Network campaign ids, per marketplace.
             *
             * Sent as `affiliateCampaignId` in the X-EBAY-C-ENDUSERCTX header,
             * which is what makes eBay return `itemAffiliateWebUrl` at all.
             * Not secrets — they travel in every outbound link — but there is
             * no sane default: an id belongs to an account, and someone else's
             * id credits someone else.
             */
            'campaign_id' => [
                'EBAY_NL' => env('EBAY_CAMPAIGN_ID_NL'),
                'EBAY_FR' => env('EBAY_CAMPAIGN_ID_FR'),
                'EBAY_ES' => env('EBAY_CAMPAIGN_ID_ES'),
            ],

            /*
             * What counts as a giftable listing.
             *
             * eBay is two catalogues wearing one name. The half this site wants
             * is fixed-price, new, from a shop that will ship it this week; the
             * other half is auctions, used goods and collectables, where the
             * price on screen is a bid rather than a price and "cheapest offer"
             * becomes a lie the moment somebody outbids it.
             *
             * So both filters are on by default. They cost recall — genuinely
             * good used gifts exist — and buy the one property the whole
             * comparison rests on: the number shown is the number paid.
             *
             * `filter` is eBay's own syntax and is passed through verbatim;
             * emptying it in env is how you go and look at the other half.
             */
            'filter' => env('EBAY_FILTER', 'conditions:{NEW},buyingOptions:{FIXED_PRICE}'),

            /*
             * eBay's application-token rate limits are per call, generous
             * (5,000/day on Browse for a new keyset) and expressed per DAY, not
             * per second — so there is no documented per-second number to size
             * against the way bol's 10/s was sized.
             *
             * 5/s with a burst of 1 is therefore chosen against the daily
             * budget rather than a rate ceiling: it is fast enough that a
             * search never waits on it, and slow enough that a runaway loop
             * burns a day's quota in twenty minutes rather than two.
             */
            'rate' => 5.0,
            'burst' => 1,

            /*
             * Item details fetched per day for listings whose search result had neither a brand
             * nor a barcode (FetchEbayItemDetails, 2026-11-22). One request each, out of the same
             * 5,000 a day as search, so this leaves search the larger share. 0 switches it off.
             */
            'details_per_day' => (int) env('EBAY_DETAILS_PER_DAY', 2000),

            /*
             * Half an hour before eBay resets its count (23:30 Pacific), `bc:ebay-details
             * --leftover` spends the calls eBay says are still left on listings never asked,
             * past details_per_day: unused, they are gone at midnight anyway (owner,
             * 2026-11-23). This many are kept back for the live searches of that last half
             * hour; a busy evening hour asked eBay a few hundred times.
             */
            'leftover_reserve' => (int) env('EBAY_LEFTOVER_RESERVE', 300),

            /*
             * Marketplace Account Deletion — eBay's compliance webhook.
             *
             * NOT optional, and not really about us. eBay requires every
             * production application to expose an endpoint it can notify when
             * one of ITS users asks for their personal data to be erased, and
             * an application that has not configured one is marked
             * "non compliant" in the developer portal. That is not a warning: a
             * non-compliant keyset does not mint production tokens, which is
             * precisely the `invalid_client` this integration was stuck on.
             *
             * So this block is what turns the eBay credentials on. See
             * docs/features/ebay-account-deletion.md.
             */
            'deletion' => [
                /*
                 * A secret WE invent, paste into eBay's portal, and echo back
                 * hashed. eBay imposes the shape: 32–80 characters, letters,
                 * digits, underscore and hyphen only.
                 *
                 * It is not a credential eBay issues, and it authenticates
                 * nothing on its own — its only job is to prove, during the
                 * one-off challenge, that the endpoint eBay just called is run
                 * by whoever configured the application.
                 */
                'verification_token' => env('EBAY_DELETION_VERIFICATION_TOKEN'),

                /*
                 * The endpoint URL, and it must be EXACTLY the string typed
                 * into eBay's portal.
                 *
                 * This is the part that goes wrong. The challenge response is
                 * `sha256(challengeCode + verificationToken + endpoint)`, so
                 * the URL is an input to the hash rather than merely where the
                 * request arrived — and `https://giftcoves.com/...` and
                 * `https://www.giftcoves.com/...` produce completely different
                 * hashes for the same request. eBay then reports a validation
                 * failure that says nothing about which of the three inputs was
                 * wrong.
                 *
                 * Explicit config rather than route() for that reason:
                 * production serves three hostnames and does not yet redirect
                 * between them (see CLAUDE.md on canonical_host), so the URL
                 * this app would generate for itself is a guess. The fallback
                 * exists so local and staging work without ceremony; production
                 * should set it.
                 */
                'endpoint' => env('EBAY_DELETION_ENDPOINT'),
            ],

            // Longer than bol's 60s. eBay's limit is a daily quota, so a 429
            // usually means the day is spent rather than that we crowded a
            // per-second window — retrying in a minute would just spend the
            // next request too.
            'cooldown_seconds' => 300,
        ],

        /*
         * Tradedoubler, live — and unlike bol and eBay, it is a NETWORK.
         *
         * That is the whole character of this connector. bol and eBay are one
         * shop each; Tradedoubler is thousands of advertisers behind one
         * endpoint, and its product API returns a product with a LIST of offers
         * on it, one per advertiser. So a single response can produce several
         * of our `products` rows carrying several different merchant names, and
         * that is the first source in this codebase that hands us a real price
         * comparison in one request rather than assembling one over time.
         *
         * It is queried live rather than ingested because its feeds are
         * per-advertiser: taking them means joining programmes one at a time and
         * running an ingestion job per programme, which is Awin's shape and
         * Awin already occupies it. The API is the whole network at once.
         */
        'tradedoubler' => [
            'enabled' => (bool) env('TRADEDOUBLER_ENABLED', true),

            /*
             * The Open Product API token, from the publisher interface.
             *
             * ONE credential, not a pair — it is passed as a query parameter,
             * not a header, and there is no token exchange to do. It also
             * carries the affiliate id: the `productUrl` that comes back is
             * already a tracked `clk.tradedoubler.com` link, which is why there
             * is no campaign-id equivalent to eBay's here.
             *
             * Which also means the token is what earns the commission. It is a
             * secret in the ordinary sense and additionally in an unusual one:
             * anybody holding it can attribute their own traffic to this
             * account.
             */
            'token' => env('TRADEDOUBLER_TOKEN'),

            /*
             * How a search is scoped to one market.
             *
             * The reasoning is in Market::tradedoublerQuery(), and it is the
             * riskiest part of this integration: Tradedoubler spans every
             * European market at once and IGNORES a filter parameter it does
             * not recognise, so getting this wrong shows Belgian visitors
             * German offers rather than raising an error.
             *
             * An array per market, passed through verbatim, so replacing
             * `language` with the program-id scoping this eventually wants is a
             * config change rather than a code change. Empty or absent means
             * the market is skipped outright.
             *
             * Verify with: php artisan bc:check-tradedoubler --market=be-nl --raw
             */
            'query' => [
                'be-nl' => ['language' => env('TRADEDOUBLER_LANGUAGE_BE_NL', 'nl')],
                'be-fr' => ['language' => env('TRADEDOUBLER_LANGUAGE_BE_FR', 'fr')],
                'nl-nl' => ['language' => env('TRADEDOUBLER_LANGUAGE_NL_NL', 'nl')],
                // English has no euro-market language of its own here, so it
                // reads Dutch — the same call bol and eBay make, for the same
                // reason: Dutch product names beat no results at all.
                'en' => ['language' => env('TRADEDOUBLER_LANGUAGE_EN', 'nl')],
                'es' => ['language' => env('TRADEDOUBLER_LANGUAGE_ES', 'es')],
            ],

            /*
             * Tradedoubler publishes no per-second rate limit at all, which is
             * not permission — it means there is no documented number to size
             * against and no way to know we have crossed it until requests
             * start failing.
             *
             * 5/s with a burst of 1 is therefore the same conservative default
             * eBay gets: fast enough that a search never waits on it, slow
             * enough that a runaway loop is visible before it is expensive.
             */
            'rate' => 5.0,
            'burst' => 1,

            // No documented limit means no way to know how long a 429 lasts.
            // 300s rather than bol's 60s: guessing long costs a few minutes of
            // one source, guessing short risks being blocked outright.
            'cooldown_seconds' => 300,
        ],

        // Deferred to Phase 8. No connector class exists yet (grep AmazonConnector
        // returns nothing) — enabling this needs the connector built and
        // registered, not just credentials. See docs/features/market-supply.md.
        'amazon' => [
            'enabled' => (bool) env('AMAZON_ENABLED', false),
            'access_key' => env('AMAZON_ACCESS_KEY'),
            'secret_key' => env('AMAZON_SECRET_KEY'),
            'partner_tags' => env('AMAZON_PARTNER_TAGS', ''),

            /*
             * Storefronts to hide, per market.
             *
             * Empty means every locale is offered everywhere, which is the
             * default and the right one: a shopper can judge a foreign price
             * for themselves better than we can decide it is irrelevant to
             * them.
             *
             * Populate a market's list when a storefront ships badly to it, or
             * when the Associates account is not approved there. The market's
             * primary locale is never hidden — see AmazonLocale::selectableFor.
             */
            'hidden_locales' => [
                'be-nl' => [],
                'be-fr' => [],
                'nl-nl' => [],
                'en' => [],
                'es' => [],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Vouchers (docs/features/vouchers.md)
    |--------------------------------------------------------------------------
    |
    | A voucher's end date means the end of that day where the people live, so
    | each market names its clock; everything is stored in UTC. The English
    | market is international, so it follows Brussels like the rest: a voucher
    | ending "on the 31st" lasts until midnight there, which is late enough for
    | anyone in Europe.
    |
    | `price_cents` is 0: the launch is free (owner's brief). The column for a
    | price comes when a price does.
    */
    'vouchers' => [
        // Markets with voucher pages (a route constraint: other markets 404).
        // Phase 1 was Dutch and English; French and Spanish since 2026-12-26
        // (owner: "Also french and spanish").
        'markets' => ['be-nl', 'nl-nl', 'en', 'be-fr', 'es'],
        'timezones' => [
            'be-nl' => 'Europe/Brussels',
            'be-fr' => 'Europe/Brussels',
            'nl-nl' => 'Europe/Amsterdam',
            'en' => 'Europe/Brussels',
            'es' => 'Europe/Madrid',
        ],
        'price_cents' => 0,
        // Ten a day per browser is more than a generous person makes, and few
        // enough that the form cannot be used to mass-produce links.
        'per_owner_per_day' => 10,
        // The longest a voucher may run: past two years a promise is a memory.
        'max_days' => 730,
        // A finished voucher (fulfilled, expired, withdrawn) is deleted this
        // many days after it finished: names and the promise are personal
        // data, and 90 days is long enough to look back at it (owner's brief).
        'prune_after_days' => 90,
        // An opened wrapped link is kept a year (VoucherBook::prune).
        'link_prune_after_days' => 365,
    ],

    /*
    |--------------------------------------------------------------------------
    | Credentials at rest
    |--------------------------------------------------------------------------
    */
    'credentials_key' => env('CREDENTIALS_ENCRYPTION_KEY', ''),
];
