<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The drawing on a Cove.
 *
 * A shelf of Coves is a shelf of writing, and writing has no photograph of its
 * own. Both shelves this covers used to prove that in their own way:
 * `/gift-ideas` took the first buyable product's picture, so a page about a
 * *person* wore a picture of a *thing* and changed its face whenever stock did;
 * `/guides` took nothing at all, so eight articles about how to shop arrived as
 * eight identical rectangles of text.
 *
 * So a Cove names a scene, and the scene is drawn rather than photographed.
 * `SceneIllustration` renders it in the site's one drawing language (that of
 * the retired `CoveIllustration` and `ListIllustration`): one `160x116` viewBox, one stroke
 * weight, `currentColor` for every line, the accent only as a translucent wash.
 * That is what lets a card change colour on hover and take the drawing with it,
 * and it is why these survive a palette change without being redrawn.
 *
 * ## One enum, two vocabularies
 *
 * `cove_plans.scene` and `daily_pick_sets.scene` are one column each, so what
 * they hold has to be one type — a second enum on the same column would mean a
 * cast that throws the first time an advice Cove met the persona cast.
 *
 * But the two vocabularies genuinely do not overlap. A persona is *a kind of
 * person* and an advice article is *a subject*, and offering "coffee" to
 * somebody writing about customs duty is offering a wrong answer. So the cases
 * are grouped and {@see self::forKind()} decides which a kind may use: one
 * column, one cast, one component, and a curation screen that only ever shows
 * the choices that mean something.
 *
 * ## Why a field and not a map from the slug
 *
 * Slugs are per market. `de-koffiefanaat`, `le-fanatique-de-cafe` and whatever
 * the Spanish one is eventually called are one persona wearing three addresses,
 * and a lookup table keyed on the slug would need every one of them — so the
 * drawing would be correct in the markets somebody remembered and blank in the
 * rest, with nothing to say which was which.
 *
 * A field also puts the choice where the writing happens. The person who
 * decides this Cove is about someone who cooks is the person best placed to say
 * so, and they are already in the curation screen.
 *
 * ## Why so few, and why two of them are defaults
 *
 * A drawing per Cove makes artwork a gate on the writing. These are *kinds* of
 * person and *kinds* of subject, so a new Cove almost always finds one that
 * fits — and the ones that do not get {@see self::Someone} or
 * {@see self::Article}, which are portraits rather than apologies.
 *
 * Null is allowed and resolves to whichever default the kind uses. The column
 * is nullable because every Cove written before this existed has no scene, and
 * a missing drawing must never be a missing page.
 */
enum CoveScene: string
{
    /*
    |--------------------------------------------------------------------------
    | Personas — kinds of person
    |--------------------------------------------------------------------------
    */

    /** Cup, steam, two beans. The one hobby that colonises a kitchen counter. */
    case Coffee = 'coffee';

    /** Pan, spoon, heat. Someone who cooks for other people. */
    case Cooking = 'cooking';

    /** Wheel and a chequered flag. The rig that never finishes being built. */
    case Racing = 'racing';

    /**
     * A parcel on a doorstep, already opened.
     *
     * The person who has everything is defined by *speed* — they own it before
     * you thought of it — so the drawing is the delivery rather than the thing
     * delivered.
     */
    case HasEverything = 'has_everything';

    /** A dog and a bowl. The gift is for them; the animal uses it. */
    case Dog = 'dog';

    /** Camera body and a lens beside it. */
    case Photography = 'photography';

    /** Drill and a spirit level. Someone who does it themselves. */
    case Diy = 'diy';

    /** Boot, pack and a peak. Outdoors under their own power. */
    case Outdoors = 'outdoors';

    /**
     * Watering can and a trowel in the ground.
     *
     * Distinct from {@see self::Plants}: this one is a season and a plot, and
     * the gift is a tool that has to survive a winter in a shed.
     */
    case Gardening = 'gardening';

    /**
     * A potted plant on a sill.
     *
     * The indoor half, and a different shopper entirely — pots, misters and
     * grow lights rather than spades. Drawn as one plant rather than a row,
     * because a row reads as a garden centre.
     */
    case Plants = 'plants';

    /** Headphones over a record. Someone who listens on purpose. */
    case Music = 'music';

    /**
     * A stack of books and a reading lamp.
     *
     * Not an open book on a shelf — `CoveIllustration`'s `idea` scene was
     * that, and it meant "the archive of writing" on the homepage. Two
     * drawings meaning different things must not be the same drawing.
     */
    case Reading = 'reading';

    /**
     * A controller.
     *
     * Separate from {@see self::Racing}, which is a wheel and a flag: a sim rig
     * and a console are different shelves and different money, and a reader
     * recognises which one is theirs from the mark alone.
     */
    case Gaming = 'gaming';

    /** A dumbbell on a rolled mat. Training that happens at home. */
    case Fitness = 'fitness';

    /** A case with a luggage tag. Someone who is about to go somewhere. */
    case Travel = 'travel';

    /** Whisk, bowl and a rolling pin. The precise end of cooking. */
    case Baking = 'baking';

    /**
     * A figure, and nothing that says what they are into.
     *
     * The honest default for a persona. A missing drawing on a shelf of
     * drawings reads as a page that failed to load, so this is a portrait
     * rather than an empty box.
     */
    case Someone = 'someone';

    /*
    |--------------------------------------------------------------------------
    | Articles — kinds of subject
    |--------------------------------------------------------------------------
    |
    | One per shipped Advice Cove, because those are a fixed set that ships in
    | `resources/content/advice-coves.php` rather than a vocabulary anybody
    | picks from freely. Each draws the article's own subject: the thing the
    | reader is being warned about or told how to use, not a generic document
    | with a tick on it.
    */

    /** A receipt under a pair of scales. What the law gives you. */
    case Rights = 'rights';

    /** A price tag, and the line behind it saying what it used to cost. */
    case PriceHistory = 'price_history';

    /** A box with two labels on it. The shop you clicked, and who packed it. */
    case Seller = 'seller';

    /** A row of stars with a lens over it. */
    case Reviews = 'reviews';

    /** A device inside a box that has already been opened once. */
    case Refurbished = 'refurbished';

    /** A shopfront under a magnifier. Is this a business or a page? */
    case ShopCheck = 'shop_check';

    /** A phone showing a message, and the hook in it. */
    case Phishing = 'phishing';

    /** A parcel at a barrier, with a form attached. */
    case Customs = 'customs';

    /** A wrapped parcel and a receipt beside it. Whose purchase is this? */
    case GiftReturn = 'gift_return';

    /** A doorstep with nothing on it. */
    case MissingParcel = 'missing_parcel';

    /** An envelope with a banknote showing, under a bow. Money, given well. */
    case MoneyGift = 'money_gift';

    /** A jar with a ribbon and a handwritten label. Made, not bought. */
    case Handmade = 'handmade';

    /*
    |--------------------------------------------------------------------------
    | Figures — pictures inside an article
    |--------------------------------------------------------------------------
    |
    | Added 2026-09-12, when two advice articles asked for pictures between
    | their paragraphs. An article body renders bold and link tokens and
    | nothing else, so a picture inside one is a `[[figure:KEY]]` token on a
    | paragraph of its own, which `ProseCards` turns into a block the page
    | draws with `SceneIllustration`. Same component, same viewBox, same
    | stroke as the cover drawing, so a figure and the cover are one hand.
    |
    | Any scene may be a figure; these were drawn for the paragraphs that
    | needed them and are listed with the articles so a cover can use them
    | too. Named for what they show, not for the article that first used
    | them: a jar of coins will illustrate more than one piece.
    */

    /** A small tree with banknotes clipped to its branches. */
    case MoneyTree = 'money_tree';

    /** A banknote folded into a shirt with a collar. */
    case FoldedNote = 'folded_note';

    /** A jar filling up with coins, a label on the front. */
    case CoinJar = 'coin_jar';

    /** A map with a dotted route and a cross at the end of it. */
    case TreasureMap = 'treasure_map';

    /** A booklet of vouchers, one torn along its perforation. */
    case CouponBook = 'coupon_book';

    /** A letter, folded, beside its envelope. */
    case Letter = 'letter';

    /** A cutting in a glass of water, roots showing. */
    case PlantCutting = 'plant_cutting';

    /** A month on the wall with one day ringed. */
    case CalendarDay = 'calendar_day';

    /*
    |--------------------------------------------------------------------------
    | Added 2026-11-08 — people and occasions
    |--------------------------------------------------------------------------
    |
    | Drawn with the colour (see `SceneIllustration`). Every persona that was
    | not an interest — the relation personas, new parents, the cat person,
    | the home worker — fell back to `someone`, so a third of `/gift-ideas`
    | was the same featureless figure.
    */

    case Cat = 'cat';
    case Partner = 'partner';
    case Mum = 'mum';
    case Dad = 'dad';
    case Child = 'child';
    case Baby = 'baby';
    case Grandparents = 'grandparents';
    case Siblings = 'siblings';
    case Friend = 'friend';
    case Colleague = 'colleague';
    case Host = 'host';
    case Teacher = 'teacher';
    case HomeOffice = 'home_office';
    case BuildingBlocks = 'building_blocks';
    case Crafts = 'crafts';
    case Student = 'student';
    case Graduation = 'graduation';
    case SmartHome = 'smart_home';

    /*
    |--------------------------------------------------------------------------
    | Added 2026-11-08 — subjects
    |--------------------------------------------------------------------------
    |
    | The seasonal guides and the advice articles written after the first
    | twelve, which all showed the generic `article` sheet.
    */

    case Sinterklaas = 'sinterklaas';
    case GiftCard = 'gift_card';
    case Halloween = 'halloween';
    case Costume = 'costume';
    case ChristmasMarket = 'christmas_market';
    case WishList = 'wish_list';
    case Repair = 'repair';
    case PrivateSale = 'private_sale';
    case Subscription = 'subscription';
    case LateDelivery = 'late_delivery';
    case Payment = 'payment';
    case TrustMark = 'trust_mark';

    /*
    | Added 2026-11-23 for the Amazon Prime and Black Friday articles, which
    | showed the generic `article` sheet. Neither draws Amazon's own marks: the
    | Prime logo is a trademark, and the article shows the real one as a picture.
    */

    /** A parcel with speed lines and a lightning badge. Fast delivery for members. */
    case FastDelivery = 'fast_delivery';

    /** A dark shopping bag and a sale tag with a percent sign. Black Friday. */
    case BlackFriday = 'black_friday';

    /*
    | Added 2026-12-29 (owner: "Not all drawings match the topic", the board gamer
    | carried a game controller). Every live Cove was put next to its drawing; these
    | are the topics that had borrowed a neighbour's or fell back to the default.
    */

    /** A board, a die and pawns. */
    case BoardGames = 'board_games';

    /** Someone on a bicycle. */
    case Cycling = 'cycling';

    /** A festival. */
    case Festival = 'festival';

    /** A first home of their own, housewarming. */
    case NewHome = 'new_home';

    /** A runner. */
    case Running = 'running';

    /** Just retired. */
    case Retirement = 'retirement';

    /** Shaker and glass. */
    case Cocktails = 'cocktails';

    /** A teenager. */
    case Teen = 'teen';

    /** Someone who needs rest. */
    case Relax = 'relax';

    /** Someone who is always cold. */
    case Cosy = 'cosy';

    /** A beard trimmer. */
    case Shaving = 'shaving';

    /** A chef's knife. */
    case KitchenKnife = 'kitchen_knife';

    /** A phone being charged. */
    case Powerbank = 'powerbank';

    /** One product, several prices. */
    case PriceCompare = 'price_compare';

    /** The toys of the year. */
    case Toys = 'toys';

    /** A cake with candles. */
    case Birthday = 'birthday';

    /** A couple getting married. */
    case Wedding = 'wedding';

    /** Years together. */
    case Anniversary = 'anniversary';

    /** Someone leaving. */
    case Farewell = 'farewell';

    /** A bouquet handed over. */
    case ThankYou = 'thank_you';

    /** A tree with presents. */
    case Christmas = 'christmas';

    /** A Christmas present for him. */
    case ChristmasHim = 'christmas_him';

    /** A Christmas present for her. */
    case ChristmasHer = 'christmas_her';

    /** A filled basket. */
    case ChristmasHamper = 'christmas_hamper';

    /** A name drawn from a hat. */
    case SecretSanta = 'secret_santa';

    /** A filled stocking. */
    case ChristmasStocking = 'christmas_stocking';

    /** Running with a present. */
    case LastMinute = 'last_minute';

    /** What to spend on a present. */
    case GiftBudget = 'gift_budget';

    /** A present that misses. */
    case UnwantedGift = 'unwanted_gift';

    /** Finding out what someone likes. */
    case FindOut = 'find_out';

    /**
     * Pages of an article, and nothing saying which one.
     *
     * The default for an article kind. Guides and seasonal guides carry no
     * scene today — their substance is a shortlist of products — and the
     * `/guides` shelf they share with the advice articles must not be half
     * illustrated and half blank.
     */
    case Article = 'article';

    /** The label a curator picks from. */
    public function label(): string
    {
        return match ($this) {
            self::Coffee => 'Coffee',
            self::Cooking => 'Cooking',
            self::Racing => 'Sim racing',
            self::HasEverything => 'Has everything',
            self::Dog => 'Dogs and pets',
            self::Photography => 'Photography',
            self::Diy => 'DIY and tools',
            self::Outdoors => 'Outdoors',
            self::Gardening => 'Gardening',
            self::Plants => 'House plants',
            self::Music => 'Music and listening',
            self::Reading => 'Reading',
            self::Gaming => 'Gaming',
            self::Fitness => 'Fitness at home',
            self::Travel => 'Travel',
            self::Baking => 'Baking',
            self::Someone => 'No particular interest',

            self::Rights => 'Consumer rights',
            self::PriceHistory => 'Prices and discounts',
            self::Seller => 'Who is selling',
            self::Reviews => 'Reviews',
            self::Refurbished => 'Refurbished and second-hand',
            self::ShopCheck => 'Judging a shop',
            self::Phishing => 'Scam messages',
            self::Customs => 'Customs and importing',
            self::GiftReturn => 'Returning a gift',
            self::MissingParcel => 'Delivery gone wrong',
            self::MoneyGift => 'Giving money',
            self::Handmade => 'Made, not bought',
            self::MoneyTree => 'Money tree',
            self::FoldedNote => 'Folded banknote',
            self::CoinJar => 'Jar of coins',
            self::TreasureMap => 'Treasure map',
            self::CouponBook => 'Voucher booklet',
            self::Letter => 'A letter',
            self::PlantCutting => 'Plant cutting',
            self::CalendarDay => 'A day set aside',
            self::Cat => 'Cats',
            self::Partner => 'A partner',
            self::Mum => 'Mum',
            self::Dad => 'Dad',
            self::Child => 'A child',
            self::Baby => 'A baby, new parents',
            self::Grandparents => 'Grandparents',
            self::Siblings => 'Brother or sister',
            self::Friend => 'A friend',
            self::Colleague => 'A colleague',
            self::Host => 'A host',
            self::Teacher => 'A teacher',
            self::HomeOffice => 'Working from home',
            self::BuildingBlocks => 'Building bricks',
            self::Crafts => 'Crafts and making',
            self::Student => 'A student',
            self::Graduation => 'Graduation',
            self::SmartHome => 'Smart home',
            self::Sinterklaas => 'Sinterklaas',
            self::GiftCard => 'Gift cards',
            self::Halloween => 'Halloween',
            self::Costume => 'Dressing up',
            self::ChristmasMarket => 'Christmas markets',
            self::WishList => 'Wish lists',
            self::Repair => 'Repair',
            self::PrivateSale => 'Buying from a private seller',
            self::Subscription => 'Subscriptions and trials',
            self::LateDelivery => 'Late delivery',
            self::Payment => 'Paying safely',
            self::TrustMark => 'Trust marks',
            self::FastDelivery => 'Fast delivery and memberships',
            self::BlackFriday => 'Black Friday and sales',
            self::BoardGames => 'Board games',
            self::Cycling => 'Cycling',
            self::Festival => 'Festivals',
            self::NewHome => 'A new home',
            self::Running => 'Running',
            self::Retirement => 'Retirement',
            self::Cocktails => 'Cocktails at home',
            self::Teen => 'A teenager',
            self::Relax => 'Rest and relaxation',
            self::Cosy => 'Warm and cosy',
            self::Shaving => 'Shaving and beards',
            self::KitchenKnife => 'Kitchen knives',
            self::Powerbank => 'Power banks',
            self::PriceCompare => 'Where it is cheapest',
            self::Toys => 'Toys',
            self::Birthday => 'Birthday',
            self::Wedding => 'Wedding',
            self::Anniversary => 'Anniversary',
            self::Farewell => 'Farewell',
            self::ThankYou => 'Thank you',
            self::Christmas => 'Christmas',
            self::ChristmasHim => 'Christmas, for him',
            self::ChristmasHer => 'Christmas, for her',
            self::ChristmasHamper => 'Christmas hamper',
            self::SecretSanta => 'Secret Santa',
            self::ChristmasStocking => 'Stocking fillers',
            self::LastMinute => 'Last minute',
            self::GiftBudget => 'How much to spend',
            self::UnwantedGift => 'An unwanted present',
            self::FindOut => 'Finding out what they like',
            self::Article => 'No particular subject',
        };
    }

    /**
     * The scene a Cove of this kind falls back to when it names none.
     *
     * Two defaults rather than one, because the two shelves are drawings of
     * different things: an unlabelled persona is still a person, and an
     * unlabelled article is still an article. Sharing one default would put a
     * portrait at the top of a piece about customs duty.
     */
    public static function defaultFor(CoveKind $kind): self
    {
        return match ($kind) {
            CoveKind::Persona => self::Someone,
            // An occasion is a day, not a person.
            CoveKind::Occasion => self::CalendarDay,
            default => self::Article,
        };
    }

    /**
     * The scenes a Cove of this kind may name.
     *
     * Asked rather than listed at each call site: the curation screen, the API
     * validation and the seeder all need the same answer, and three copies of
     * one list is a list that will be two places out of date.
     *
     * A kind with no vocabulary of its own gets an empty list, which is how the
     * planner knows not to offer the field at all. Three kinds are in that
     * state. A Daily is addressed by its date and carries the day's products;
     * the two entity kinds are about a named shop or a named brand, and the name
     * is what the page prints instead of a drawing.
     *
     * @return list<self>
     */
    public static function forKind(CoveKind $kind): array
    {
        return match ($kind) {
            CoveKind::Persona => [
                self::Coffee, self::Cooking, self::Racing, self::HasEverything,
                self::Dog, self::Photography, self::Diy, self::Outdoors,
                self::Gardening, self::Plants, self::Music, self::Reading,
                self::Gaming, self::Fitness, self::Travel, self::Baking,
                self::Cat, self::Partner, self::Mum, self::Dad, self::Child,
                self::Baby, self::Grandparents, self::Siblings, self::Friend,
                self::Colleague, self::Host, self::Teacher, self::HomeOffice,
                self::BuildingBlocks, self::Crafts, self::Student, self::SmartHome,
                self::BoardGames, self::Cycling, self::Festival, self::NewHome, self::Running,
                self::Retirement, self::Cocktails, self::Teen, self::Relax, self::Cosy,
                self::Someone,
            ],
            // The drawings that suit a day or a gesture, rather than a person.
            CoveKind::Occasion => [
                self::CalendarDay, self::Letter, self::Someone, self::MoneyGift,
                self::Handmade, self::PlantCutting, self::Gardening, self::Cooking,
                self::Baking, self::Travel,
                self::Mum, self::Dad, self::Baby, self::Partner, self::Graduation,
                self::Host, self::Colleague, self::Friend, self::Teacher,
                self::Sinterklaas, self::ChristmasMarket, self::Halloween, self::GiftCard,
                self::Birthday, self::Wedding, self::Anniversary, self::Farewell, self::ThankYou,
                self::Christmas, self::NewHome, self::Retirement,
            ],
            CoveKind::Guide, CoveKind::Seasonal, CoveKind::Advice => [
                self::Rights, self::PriceHistory, self::Seller, self::Reviews,
                self::Refurbished, self::ShopCheck, self::Phishing,
                self::Customs, self::GiftReturn, self::MissingParcel,
                self::MoneyGift, self::Handmade,
                self::MoneyTree, self::FoldedNote, self::CoinJar, self::TreasureMap,
                self::CouponBook, self::Letter, self::PlantCutting, self::CalendarDay,
                self::Sinterklaas, self::GiftCard, self::Halloween, self::Costume,
                self::ChristmasMarket, self::WishList, self::Repair, self::PrivateSale,
                self::Subscription, self::LateDelivery, self::Payment, self::TrustMark,
                self::FastDelivery, self::BlackFriday,
                self::LastMinute, self::GiftBudget, self::UnwantedGift, self::FindOut, self::PriceCompare,
                self::Toys, self::Shaving, self::KitchenKnife, self::Powerbank, self::Christmas,
                self::ChristmasHim, self::ChristmasHer, self::ChristmasHamper, self::SecretSanta, self::ChristmasStocking,
                self::Birthday,
                // A guide is about what somebody is into as often as an article is about a rule.
                self::Coffee, self::Cycling, self::Running, self::Cosy, self::HasEverything,
                self::Colleague, self::Teen,
                self::Article,
            ],
            CoveKind::Daily, CoveKind::Shop, CoveKind::Brand => [],
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }

    /**
     * value => label, for a select.
     *
     * Scoped to a kind when one is given, which is what the planner passes —
     * see {@see self::forKind()}.
     *
     * @return array<string, string>
     */
    public static function options(?CoveKind $kind = null): array
    {
        $cases = $kind === null ? self::cases() : self::forKind($kind);

        $out = [];

        foreach ($cases as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
