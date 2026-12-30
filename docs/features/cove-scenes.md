---
name: Cove scenes
area: Content / Frontend
status: Active — 100 scenes, redrawn 2026-12-29; personas, articles, and figures inside articles
date_added: 2026-09-05
---

> **2026-12-29, later: thirty more, and every Cove its own (owner: "Not all drawings match the topic",
> "Eg bordspeler en game controller").** The board gamer carried a game controller, the occasions shared
> one letter and one calendar, and seventy pages showed the default, because their drawing did not exist
> when they were written. Every live Cove was put next to its drawing; topics without one got one.
>
> - `resources/content/cove-drawings.php` says which drawing belongs to which address, and
>   `bc:match-drawings` (a dry run unless `--write`) puts it on the plan and the page without a rebuild.
>   Run it **after** a deploy that adds scenes, never in a migration: migrations run while the previous
>   release still answers, and that release cannot cast a scene it does not know.
> - A guide may now carry some of the interest drawings (`coffee`, `cycling`, `running` ...): a guide is
>   about what somebody is into as often as an article is about a rule.
> - **Before writing a Cove, choose its scene by the subject.** If the nearest one is a neighbour's (a
>   board game is not a video game), the drawing is missing: add it, do not borrow.

> **2026-12-29: all 70 redrawn (owner).** The outlined icons of 2026-11-08 were "not nice enough".
> Three rich styles (cut paper, screen print, painted) were refused as "too classical, detailed,
> sophisticated"; out of four simple ones the owner chose modern business: "G but make them more
> clear and meaningful", and "No background". What holds since then, instead of what the older
> sections say about line, stroke and wash:
>
> - **The subject, not an object near it.** A drawing says in one second what the page is about: a
>   return is a present going back to a shop, a late parcel is on a snail's back. The table under
>   "What each drawing says" is the test: show it to somebody without the title and ask.
> - **One large subject, at most two helpers.** A tick or a progress bar only where it helps.
>   Clear beats clever. Related subjects must differ in their biggest shape.
> - **Flat shapes, no outlines, nothing behind them.** No tile, circle, shadow or gradient. A drawing
>   stands on a white card and on the cream page alike, so white is always enclosed by a colour and
>   peach never carries the outer shape alone.
> - **Only the `--color-ill-*` tokens** and white. Teal means good, done or safe, or a plant.
>   People have a face; `seller` has a question mark for one, because that is what the article asks.
> - `viewBox="0 0 640 464"` (the old proportions, four times finer). A shape cut out of another
>   needs an id from `useId()`, see `Racing` and `Partner`.
> - The present on the home page, Find a gift and Secret Friend (`HeroGift`, `GiftArt`) is one of the
>   set and lost its circles.
> - No key was added or renamed, so no migration.

> **2026-11-08: colour, and thirty more.** At the owner's request the drawings went from ink lines
> with a 10% accent wash to flat colour fills (`--color-ill-*` in `app.css`: the site's red, orange,
> gold, apricot and cream plus a blue, a mint, a green, a brown and kraft paper), with one fixed ink
> outline (`stroke-ill-ink`). A preview compared fills on a tinted tile per theme against fills on
> the plain card; the owner chose the plain card. Consequences:
>
> - The outline no longer follows the card's text colour, so the old `text-ink-soft
>   group-hover:text-accent` on the drawings does nothing now; the card's own hover carries it.
> - Each shape is drawn once with its fill, instead of a wash and then the same outline.
> - Thirty scenes were added for the Coves that fell back to `someone` or `article`: people
>   (`cat`, `partner`, `mum`, `dad`, `child`, `baby`, `grandparents`, `siblings`, `friend`,
>   `colleague`, `host`, `teacher`, `home_office`, `building_blocks`, `crafts`, `student`,
>   `graduation`, `smart_home`) and subjects (`sinterklaas`, `gift_card`, `halloween`, `costume`,
>   `christmas_market`, `wish_list`, `repair`, `private_sale`, `subscription`, `late_delivery`,
>   `payment`, `trust_mark`). `2026_11_08_000400_thirty_more_drawings_in_colour` widens the CHECK
>   and froze the 38.
> - The guide card on a Daily and on a persona page (`EditionPresenter::guide()`) now carries the
>   guide's drawing too.
>
> Rendered at card size and at 64px before shipping, per the process below; the pumpkin's ribs
> were moved off its face.

> **2026-11-23:** `fast_delivery` (a parcel with speed lines and a lightning badge) and
> `black_friday` (a dark shopping bag with a red sale tag) for the Amazon Prime and Black Friday
> on Amazon articles, which showed the `article` sheet. Neither draws Amazon's own marks: the
> Prime logo is a trademark, and the article body shows the real one as a picture.
> `2026_11_23_000100_two_drawings_for_the_amazon_articles` widens the CHECK and froze the 68.

# Cove scenes

**A Cove names a drawing, and the drawing is drawn rather than photographed.**
`App\Enums\CoveScene` + `resources/js/Components/SceneIllustration.tsx`.

Was `PersonaScene` + `PersonaIllustration`, nine values, personas only. It now
covers the two shelves that are shelves of *writing*, because both had the same
problem from opposite ends.

## The problem, from two directions

`/gift-ideas` used the first buyable product's photograph as each persona's
cover. Wrong picture twice over: a page about a *person* wearing a picture of a
*thing*, and a cover that moved whenever stock did — the same persona wearing a
different face from one week to the next, for a reason no reader could see and
no editor chose. That is what the original nine fixed, on 2026-08-31.

`/guides` used nothing at all. In `be-nl`, `nl-nl` and `en` that page is
**entirely Advice Coves** — measured on production, 8 of 8 in each — so it
rendered as eight identical rectangles of text about consumer rights, customs,
reviews and scam messages. A reader who half-remembered one had to read eight
titles to find it.

A shelf of writing has no photograph, so it gets a drawing. Same reasoning,
same visual language, and now the same enum and the same component.

## One enum, two vocabularies

`cove_plans.scene` and `daily_pick_sets.scene` are one column each, so what they
hold has to be one type — a second enum on the same column means a cast that
throws the first time an advice Cove meets the persona cast.

But the vocabularies genuinely do not overlap. A persona names a **kind of
person** (coffee, dogs, sim racing); an article names a **subject** (customs,
reviews, phishing). Offering "coffee" to somebody writing about customs duty is
offering a wrong answer, and a wrong drawing is silent — nothing downstream
reports it and no test can know it is wrong.

So the cases are grouped and `CoveScene::forKind()` decides which half a kind
may name. Three places ask it and none of them keeps its own list:

| Asks | What it does with the answer |
|---|---|
| `CovePlanResource` | Which options the Drawing select offers, and whether it appears at all |
| `CovePlanController::store()`, `patch()` | **422** on a scene the kind cannot mean |
| `AdviceCoveSeeder` | Reports a `scene` key in the content file that is not an article scene |

A Daily, a Shop Cove and a Brand Cove get an **empty** list, which is how the
planner knows not to offer the field. None of them draws one: a Daily is
addressed by its date and carries the day's products, and an entity Cove is
about a named shop or a named brand, whose name is what the page prints.

**Brand was the case that was missing.** It reached `CoveKind` on 2026-09-05 and
`forKind()` was never given an arm for it, so all three callers above threw
`UnhandledMatchError` on a brand plan: a 500 from the API's scene validation,
and a planner form that could not render at all, because the Drawing select
decides whether to appear by asking this first. Given the Shop arm and a test
that walks the enum on 2026-09-18, so the next kind added fails in
`tests/Unit/Cove/CoveSceneTest.php` rather than on a screen somebody opens.

**The API refuses rather than storing.** It used to store any scene on any kind
on the argument that a scene on a Daily is harmless. That was true while there
was one vocabulary. With two, the same permissiveness puts a parcel at a border
on top of a page about somebody who likes coffee, and the author gets a 200.

## Two defaults, not one

`CoveScene::defaultFor()` — `Someone` for a persona, `Article` for everything
else. Null in the column means "not chosen", and the *controller* resolves it,
so the React component receives a real scene and never a hole.

Two rather than one because the shelves draw different things: an unlabelled
persona is still a person, an unlabelled article is still an article. Sharing
one default would put a portrait at the top of a piece about customs duty.

This is also what lets `/guides` mix kinds safely. A buying guide names no
scene — its substance is a shortlist of photographed products — and it still
gets a card that looks like its neighbours, because half a grid of drawings and
half a grid of blanks reads as images that failed to load.

## The drawings

Flat shapes in the `--color-ill-*` colours, on nothing: the rules are in the note of 2026-12-29 at
the top. Decorative: `aria-hidden`, because the title and the sentence sit beside every one.

`SceneKey` is a union of string literals, not `string`, so a scene the server
can send and the component does not draw is a **compile error** rather than a
blank card.

**An article scene draws its subject, not a document.** A page about customs
illustrated with a generic sheet of paper is the same picture as a page about
reviews, which is no picture at all — the whole point of a mark is that a
returning reader recognises it before reading the title. So the parcel carries a
declaration and a stamp, the stars sit under a lens, and the doorstep is empty.

### What each drawing says

| Scene | A stranger should say |
|---|---|
| `coffee` | Gifts for someone who loves coffee: a full cup with a coffee bean on it and a heart rising instead of steam. |
| `cooking` | Gifts for someone who loves to cook: a happy cook in a chef's hat holding a steaming pot. |
| `racing` | Gifts for a sim racer: hands on a racing wheel in front of a screen showing the track and the chequered finish. |
| `has_everything` | What do you give someone who already has everything: an unimpressed king eyeing a present with a question mark. |
| `dog` | Gifts for a dog or a dog lover: a dog holding a big bone with a bow on it. |
| `photography` | Gifts for someone who loves taking photos: a camera with a printed portrait it has just made. |
| `diy` | Gifts for someone who makes things themselves: a cordless drill at work on a home-made birdhouse. |
| `outdoors` | Gifts for a hiker: someone with a big backpack and a walking stick climbing towards the flag on the summit. |
| `gardening` | Gifts for someone who grows things in the garden: a watering can watering carrots in the soil. |
| `plants` | Gifts for someone who loves houseplants: a big leafy plant in a pot with a plant sprayer beside it. |
| `music` | Gifts for a music lover: someone enjoying music with eyes closed under big headphones. |
| `reading` | Gifts for a bookworm: someone with glasses absorbed in a large open book. |
| `gaming` | Gifts for a gamer: two hands playing on a game controller. |
| `fitness` | Gifts for someone who works out: a smiling person lifting a barbell overhead. |
| `travel` | Gifts for a traveller: a packed suitcase with a luggage tag and a plane taking off. |
| `baking` | Gifts for someone who loves baking: a bowl of batter with a whisk, and the finished cupcake next to it. |
| `someone` | A present for a person, nobody in particular: a smiling person holds a wrapped gift. |
| `rights` | The law keeps the buyer and the money in balance: your legal rights when you buy something. |
| `price_history` | A price over time: a chart that climbs and falls, with a price tag. |
| `seller` | Who is really selling this? A shop counter with a question mark for a seller. |
| `reviews` | Someone looks closely at star reviews before believing them. |
| `refurbished` | A broken phone made good again: a cracked one, an arrow, and one with a tick. |
| `shop_check` | Is this webshop real and safe? Check it before you buy. |
| `phishing` | A message about your parcel on your phone is bait on a hook: a scam. |
| `customs` | A customs officer stops a parcel at the border and there is something to pay. |
| `gift_return` | A gift goes back to the shop. |
| `missing_parcel` | The parcel should be at the front door, but it is not there. |
| `money_gift` | Giving money as a present: a banknote in a red envelope tied with a bow. |
| `handmade` | A home-made present: a jar of jam with a cloth lid, a bow, a handwritten heart label and a wooden spoon. |
| `money_tree` | Giving money as a little tree with banknotes on its branches. |
| `folded_note` | Folding a banknote into a little shirt to give as a present. |
| `coin_jar` | Friends put coins in a jar together for one present. |
| `treasure_map` | A treasure hunt: follow the route on the map to a hidden present. |
| `coupon_book` | A booklet of vouchers for treats, with one torn out to use. |
| `letter` | Sending someone a personal handwritten letter. |
| `plant_cutting` | Giving a plant cutting that is growing roots in a glass of water, with a gift tag. |
| `calendar_day` | One day on the calendar kept free for someone you love. |
| `cat` | Gifts for a cat or a cat lover: a black cat sitting in the opened gift box. |
| `partner` | Gifts for your partner: a couple inside a big heart, holding a present together. |
| `mum` | Gifts for mum: a mother with her arm around her child, who holds out a tulip. |
| `dad` | Gifts for dad: a bearded father carries his cheering child on his shoulders. |
| `child` | Gifts for a child: a little girl with hair buns hugs her teddy bear. |
| `baby` | Gifts for a newborn and the new parents: a baby with a dummy sits up in a pram. |
| `grandparents` | Gifts for grandparents: a white-haired couple on a big red sofa hold a present together. |
| `siblings` | Gifts for a brother or sister: a girl with her arm around her little brother, in matching striped jumpers. |
| `friend` | Gifts for a friend: two friends give each other a high five. |
| `colleague` | A gift for a colleague: at a desk with a laptop, a woman with a work badge gives a coworker a present. |
| `host` | What to bring your host: a guest arrives with a bottle with a bow while the host waves in the open doorway. |
| `teacher` | Gifts for a teacher: a teacher in front of the blackboard holds up an apple. |
| `home_office` | Gifts for someone who works from home: a person at a laptop with a mug, inside a house. |
| `building_blocks` | Gifts for someone who loves building with bricks: a person behind a brick wall holds up the next brick. |
| `crafts` | Gifts for someone who makes things: a ball of wool becoming a knitted hat. |
| `student` | Gifts for a student: a young person with a big backpack carries a stack of books. |
| `graduation` | A gift for someone who has just graduated: a person in cap and gown holds up a diploma. |
| `smart_home` | Smart home gifts: a house with a wireless signal, and a phone that switches on the light. |
| `sinterklaas` | Sinterklaas, with his mitre, white beard and staff. |
| `gift_card` | A gift card with money on it, given with a ribbon and bow. |
| `halloween` | Halloween: a carved pumpkin and sweets. |
| `costume` | Dressing up: a child in a lion costume. |
| `christmas_market` | A Christmas market stall with a hot drink and gingerbread, next to a Christmas tree. |
| `wish_list` | A wish list on which one wish is ticked off and has become a present. |
| `repair` | A broken toaster is being mended instead of replaced. |
| `private_sale` | One person sells a second-hand lamp directly to another person for money. |
| `subscription` | A payment that comes back automatically on the calendar: a subscription. |
| `late_delivery` | Your parcel is travelling at a snail's pace and is late. |
| `payment` | Paying safely by bank card. |
| `trust_mark` | This webshop has an official quality seal. |
| `fast_delivery` | A delivery van races along: very fast delivery. |
| `black_friday` | Black Friday: a black shopping bag with a big discount tag. |
| `board_games` | Board games: a hand moves a pawn over a chequered board on a table, with a big die and a second pawn on it. |
| `cycling` | Cycling: a smiling rider with a teal helmet on a red racing bike. |
| `festival` | Festival: a singer on stage between two speakers, raised hands with wristbands in front and a tent beside it. |
| `new_home` | New home: a smiling person with a moving box holds up a big key next to a house. |
| `running` | Running: a runner with a race bib breaks the finish ribbon beside a chequered flag. |
| `retirement` | Retirement: an older man with a white moustache and straw hat leans back in a deck chair, feet up on his closed briefcase with the tie hanging out. |
| `cocktails` | Cocktails: a big shaker next to a cocktail glass with cherries and a slice of orange. |
| `teen` | Teenager: a boy with a beanie and hoodie looks up from his phone and holds a skateboard with visible wheels. |
| `relax` | Rest: a person with a towel on the head and cucumber slices on the eyes lies in a bubble bath, feet up and a hand over the rim. |
| `cosy` | Always cold: a person wrapped up to the head in a big checked blanket with fringes, with a steaming mug and thick socks. |
| `farewell` | Goodbye present: a man walks off with his suitcase and a wrapped present on top, looking back and waving to a woman who stays behind and waves too. |
| `birthday` | Birthday: a two-layer birthday cake with icing and three burning candles. |
| `price_compare` | Where to buy it cheapest: one kettle with three price tags of three, two and one euro signs, the lowest one in teal with a tick. |
| `shaving` | Beard trimmer: a bearded man trims his cheek with a red trimmer with a wide toothed blade, the beard already shorter on that side and hairs falling on his shirt. |
| `anniversary` | Anniversary: two champagne glasses clink inside a bold laurel wreath with a red heart at the bottom. |
| `toys` | Toys of the year: a teddy bear, a big red rocket and an orange toy car together as one group. |
| `thank_you` | Thank-you present: a smiling woman holds out a big bouquet with a white heart on the wrapping. |
| `powerbank` | Power bank: a red power bank with a lightning bolt and charge dots charges a phone by cable, the battery on the phone screen filling up. |
| `wedding` | Wedding: a bride with veil and bouquet and a groom with bow tie under an arch of flowers. |
| `kitchen_knife` | Chef knife as a gift: a big chef knife with a red bow on its handle at a tomato on a cutting board, with two slices already cut. |
| `last_minute` | Last-minute present: a person running with a present past a big clock showing almost twelve. |
| `christmas_her` | Christmas present for her: a smiling woman with long hair and a Santa hat holding up a teal present. |
| `find_out` | Find out in secret what someone likes: a snooper with a hat and magnifying glass next to a person who is dreaming of a present. |
| `christmas_stocking` | Stocking fillers: a red Christmas stocking with two small presents and a candy cane sticking out. |
| `gift_budget` | How much to spend on a present: a big present with a price tag showing a euro sign and a question mark, next to a euro coin and a stack of coins. |
| `christmas` | Christmas: a decorated tree with a star and three presents under it. |
| `unwanted_gift` | A present you do not like: a man with a pained grin and a sweat drop holding an ugly reindeer jumper at arm's length out of an open gift box. |
| `secret_santa` | Secret Santa: a woman in a Santa hat behind a big bowl of name slips, holding up the slip she drew with a question mark on it. |
| `christmas_him` | Christmas present for him: a bearded man with a Santa hat holding out a red present. |
| `christmas_hamper` | Christmas hamper: a wicker basket with a red bow, filled with a bottle wearing a Santa hat, cheese, a jar and a small Christmas tree. |
| `article` | An article: a folded newspaper page with a picture of a present. |

### Eight were redrawn before they shipped, and that is the process

Rendered at card size and looked at, which is the only way this class of mistake
is ever found — an SVG that is geometrically fine and semantically wrong throws
no error and passes every test. The same thing happened to three of the original
nine.

| Scene | Read as | Fix |
|---|---|---|
| `baking` | A plant in a bowl — i.e. `plants` | The whisk was one closed teardrop, which is a leaf. Three wires meeting at a point |
| `gardening` | Something being thrown out of a bucket | The spout was a single line, which is an arrow. Closed tapering shape with a flared rose |
| `gardening` | A wine glass, for the trowel | Rounded scoop on a stem. Pointed blade and a wider grip |
| `fitness` | Two dumbbells, or a rolling pin | A rolled mat at this size is a pill with a circle in it. Replaced with a kettlebell |
| `reading` | A stack of boxes under a light | Three rectangles are only books because the caption says so. Reading glasses on top |
| `rights` | Two tents, or mountains | The scale pans were `V` shapes. Shallow bowls hanging from the beam |
| `price_history` | Scribble | The dashed history line crossed the tag's own strike-through. Moved above it |
| `customs` | Goods on a shelf | A banded bar spanning the full width at a constant height is a shelf, not a barrier. Replaced with a declaration and a stamp |
| `missing_parcel` | Motion lines | Three accent strokes meant as an absence. A dashed outline in the shape of the missing parcel |

`reading` also had to avoid `CoveIllustration`'s `idea` scene, which is an open
book against a shelf and means "the archive of writing" on the homepage. Two
drawings meaning different things must not be the same drawing.

## Where they render

| Surface | Scene of |
|---|---|
| `/gift-ideas` | Each persona card |
| `/gift-ideas/{slug}` | The persona itself |
| `/` and `/discover` | The persona band |
| `/discover-cove` | The Slim kopen band too (owner, 2026-12-30): the cards were text only under a band of drawn ones |
| `/guides` | Each article card |
| `/guides/{slug}` | The article — **advice only** |

The article page shows it only on an advice Cove. Not a rule about page shape
but about what else is on the page: a buying guide opens onto a shortlist of
photographed products a screen further down, and a generic mark above its title
is decoration competing with them. An advice piece has no product and no picture
at all, and it is the one that arrives cold from search.

## The migrations, and a correction

`2026_09_05_000300_the_articles_get_a_picture_too` widens the CHECK on both
tables to the union. Widening only — every value that was legal is still legal,
so no row is rewritten and it is safe under expand and contract.

It also **froze its predecessor**. `2026_08_31_000200` generated its CHECK from
`PersonaScene::values()`, which meant its meaning changed every time somebody
added a case: a fresh `migrate` would build a constraint the deployed databases
had never had, so the schema a test ran against and the schema production held
would silently disagree — invisible until a row that passed locally was refused
on deploy. A migration is a record of what was done on a day. Its nine values
are now written out.

The widening migration generates its list, because it *is* the current
vocabulary. **Adding a scene means freezing that list and writing another
migration**, exactly as this one froze the last.

## The deploy gate this creates

The API validates against the deployed enum, and the database against the
deployed CHECK. So **a new scene cannot be written to production until the code
is on production** — measured on 2026-09-05, when 13 of 30 persona writes came
back `422 The selected scene is invalid` against a host still running the nine.

That is the correct failure and worth keeping in mind rather than working
around: content that names a value the server does not have is content the
server is right to refuse. Deploy, then write.

## Figures inside an article

Added 2026-09-12, when two advice articles asked for pictures between their paragraphs. An article
body renders bold and link tokens and nothing else, on purpose (`CoveMarkup` says why it is not a
Markdown parser), so a picture inside one is a token like everything else the writer may place:

    [[figure:coin_jar]]

**On a paragraph of its own.** `ProseCards::blocks()` turns that paragraph into a block with no
html, no products and `figure: "coin_jar"`, and `Guides/Show.tsx` draws it with the same
`SceneIllustration` as the cover, wider because it sits in the reading column. Same viewBox, same
colours: a figure and the cover are one hand, which is the whole reason this reuses
the scene vocabulary instead of introducing image files. There is nothing to host, nothing to
resize, and a palette change redraws the figures with the rest of the site.

Three things that are deliberate:

- **Whole-paragraph only.** A drawing sized for a card has no place mid-sentence. A figure token
  inside a sentence is removed and the sentence closes up; it is never drawn inline.
- **An unknown key is a missing picture, never the wrong one.** The key is checked against
  `CoveScene`, as every token is checked against an allowlist. A typo drops the paragraph and is
  reported in `rejected` as `figure:key`. It does not fall back to the default drawing, because a
  generic sheet of paper in the middle of an article about money reads as a rendering fault.
- **Surfaces that render strings only skip it.** `CoveMarkup::paragraphs()` (FAQ answers, brand and
  shop Cove bodies, the digest email) leaves a figure paragraph out rather than printing a token.

Any scene may be a figure. Ten were added with the feature, two covers (`money_gift`, `handmade`)
and eight figures (`money_tree`, `folded_note`, `coin_jar`, `treasure_map`, `coupon_book`,
`letter`, `plant_cutting`, `calendar_day`), named for what they show rather than for the article
that first used them. All ten are in the advice vocabulary of `forKind()`, so a cover can use a
figure too. `2026_09_12_000300_pictures_inside_an_article` widens the CHECK and froze the 28 of its
predecessor, per the rule above.

The builder is not told about figures. `promptContract()` still says bold is the only markup, so
model-written prose never carries one; figures are placed by a person, in an authored article.

## Files

- `app/Enums/CoveScene.php`
- `resources/js/Components/SceneIllustration.tsx`
- `database/migrations/2026_09_12_000300_pictures_inside_an_article.php`
- `database/migrations/2026_09_05_000300_the_articles_get_a_picture_too.php` — frozen
- `app/Services/Guides/CoveMarkup.php`, `app/Services/Editorial/ProseCards.php` — the figure token
- `database/migrations/2026_08_31_000200_a_persona_names_its_own_drawing.php` — frozen
- `app/Http/Controllers/GuideController.php`, `GiftIdeasController.php`
- `app/Filament/Resources/CovePlans/CovePlanResource.php`
- `app/Http/Controllers/Api/CovePlanController.php`
- `app/Services/Content/AdviceCoveSeeder.php`
- `resources/js/Pages/Guides/Index.tsx`, `Guides/Show.tsx`, `GiftIdeas/Index.tsx`,
  `GiftIdeas/Persona.tsx`, `Home.tsx`, `DiscoverCove.tsx`

## See also

- [gift-personas.md](gift-personas.md) — the shelf the first nine were drawn for
- [advice-coves.md](advice-coves.md) — the ten subjects the article scenes name
- [editorial-api.md](editorial-api.md) — `scene` on `POST /coves`
