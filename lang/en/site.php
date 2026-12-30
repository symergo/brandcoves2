<?php

declare(strict_types=1);

/**
 * Site copy, per language.
 *
 * Keyed by LANGUAGE (nl, fr, en, es), not by market, be-nl and nl-nl are two
 * markets sharing one language, so they share this file. What differs between
 * them is the catalogue, currency formatting and merchants, not the words.
 */
return [
    'nav' => [
        'search' => 'Search',
        'search_placeholder' => 'Search for your gift here',
        'submenu' => 'What is in :section',
        'gift' => 'Find a gift',
        'daily' => 'Daily Cove',
        'guides' => 'Guides',
        'surprise' => 'Surprise Cove',
        'lists' => 'My Coves',
        'notifications' => 'Notifications',
        'sign_in' => 'Sign in',
        'sign_out' => 'Sign out',
        'admin' => 'Admin',
        'main' => 'Main',
        'account' => 'Account',
        'skip' => 'Skip to content',
        'info' => 'More about this',
        'share' => 'Share',
        'close' => 'Close',
        'cancel' => 'Cancel',
        'confirm' => 'Continue',
        'choose_market' => 'Choose your market',

        /*
         * The countries in the country-and-language button's list. Europe is
         * not a country and is not pretending to be one — it is where the
         * English market lives, because that market exists for a language
         * rather than for a place.
         */
        'countries' => [
            'be' => 'Belgium',
            'nl' => 'Netherlands',
            'int' => 'Europe',
            'es' => 'Spain',
        ],
        /*
         * The Cove types, as the Discover menu lists them.
         *
         * Three shapes of the same thing: an edition that changes every
         * morning, a shelf built around a person, and a long read built around
         * a subject. `coves` — "Idea Cove" — used to be the only one of these
         * in the header and stood for the article archive alone, which made
         * "Cove" mean one of its three meanings in the one place a visitor
         * learns the word.
         *
         * The qualifier translates and the noun does not, per the rule in
         * localisation.md: Gift Coves / Cadeau Coves / Coves Cadeau.
         *
         * `gift_ideas` was `gift_coves` ("Gift Coves") until 2026-09-26. The
         * owner's Discover menu names /gift-ideas as its page does ("Gift
         * ideas, by person", `gift_ideas.title`), so the page has one name.
         */
        'gift_ideas' => 'Gift ideas by person',
        'brand_coves' => 'Brand Coves',

        /*
         * Deliberately NOT one of the row above, and deliberately without
         * "Cove" in its name.
         *
         * The other shelves are a shape — a gift, a brand, a shop — and
         * "Cove" is our word for what we make of one. This shelf is not a
         * shape but a promise: it is where you learn to buy better.
         * "Inspiration Coves" said neither, and somebody looking for buying
         * advice does not click on inspiration.
         *
         * So it translates in full, unlike the Cove names: Shop Smarter /
         * Slim kopen / Acheter malin / Comprar mejor. The key is `smart`
         * because that is the one word all four keep.
         */
        'smart' => 'Shop Smarter',

        /*
         * One line under each entry in the Discover menu.
         *
         * Cove entries whose names differ by one word (Daily, Surprise, Gift
         * ideas, Community) cannot be told apart by their labels alone the
         * first time somebody opens the menu. Deliberately short: this is a
         * dropdown, not the hub page, and the hub is one click away for the
         * argument.
         */
        'hint_ask' => 'Let other people suggest something',

        /*
         * The header since 2026-09-26 (docs/features/navigation.md): Find a
         * gift | Discover ▾ | My Coves, one country-and-language button, the
         * account. Discover holds two groups, "Every day" and "Coves", then
         * "All Coves". "My people" (/people) is in the account menu, where
         * Friends was; "Help" is /help's entry there, the owner's word for it
         * in a menu of your own things.
         */
        'every_day' => 'Every day',
        'brands_shops' => 'Brands & shops',
        'all_coves' => 'All Coves',
        'people' => 'My people',
        'help' => 'Help',
        'market_button' => 'Country and language: :current',

        'santa' => 'Secret Friend',

        // Names, not words: a Cove is called the same thing in every language,
        // exactly like GiftCoves itself. A translated name is a second name.
        'discover' => 'Discover',
        'coves' => 'Coves',
        'how_it_works' => 'How it works',
    ],

    // The bar above the header on a first visit, or on another country's
    // page (Components/MarketBar). :country is a name from the switcher.
    // One list opened from the link in a mail, without signing in (2026-11-15).
    'list_from_mail' => [
        'note' => 'You are looking at this list from an email. Sign in to change it or to see everything on it.',
        'sign_in' => 'Sign in',
        'other_account' => 'You are looking at this list from an email. It belongs to another account than the one you are signed in with, so you can view it here but not change it.',
        'empty' => 'Nothing on this list yet.',
        'sold_out' => 'Sold out',
    ],

    'market_bar' => [
        'label' => 'Your country',
        'showing' => 'Shops and prices for :country.',
        'keep' => 'Keep :country',
        'hide' => 'Hide',
        // The visitor is in, or chose, another country than this page's (2026-11-15):
        // the bar then says so and offers that country as its one clear button.
        'elsewhere' => 'Looking for :country? This page shows shops and prices for :current.',
        'go' => 'Go to :country',
        // On a phone the banner is one line (2026-11-15): the question alone and a
        // short button that ends in the flag: "Ga naar [flag]".
        'elsewhere_short' => 'Looking for :country?',
        'go_short' => 'Go to',
    ],

    'home' => [
        'mine_label' => 'For you',
        'mine_all' => 'See all',
        /*
         * `seo_title` and `seo_description` are what a search engine and a
         * social card show; `title` is the browser tab and, on most pages, the
         * H1 as well. They are separate keys because they are read in different
         * places: a listing has to say what the site is to someone who has never
         * heard of it, and an H1 sitting above the page it describes does not.
         *
         * The home page is the exception: its `title` is not an H1 anywhere —
         * the hero uses `headline_1`/`headline_2` — so one key serves the tab,
         * the listing and the social card. It carries the brand itself, and the
         * title template in app.tsx skips its own suffix when the name is
         * already there.
         */
        'seo_description' => 'Make wish lists from anything you find, choose gifts together, draw names and find ideas for every person. A community of givers inspiring each other.',
        'title' => 'GiftCoves: wish lists, gift ideas and a giving community',
        /*
         * The homepage since 2026-09-26, in the owner's structure and words
         * (docs/strategy.md, section 6). Two places deliberately say less
         * than the owner's draft until the thing exists: `entry_browse_body`
         * and `coves_heading` do not promise other people's Coves, because
         * there are none to show until public lists ship (roadmap step 6).
         */
        'hero_kicker' => 'The social gift network',
        'hero_title' => 'Give and get the right gift. The social way.',
        'hero_subtitle' => 'Keep your own wish list, share it, choose and give together what will make someone happy. Less guessing, more “how did you know?”',
        'open_link' => 'Found something on your favourite website? Paste the link.',
        'open_scan' => 'See something in a shop? Scan it.',
        'open_search' => 'Know the product? Search it.',
        'open_photo' => 'Offline? Take a photo and add it.',
        // Generic on purpose: never other companies' names (owner, 2026-09-26).
        'trust_sources' => 'Products come from retailers, brands, independent sellers and the people who use GiftCoves.',
        'trust_commission' => "Some links earn GiftCoves a commission. That doesn't change what you pay.",
        'trust_link' => 'How GiftCoves works',
        'sponsored' => 'Sponsored link',
        // The Amazon sales event under the hero (config giftcoves.amazon_events).
        'prime_days_2026' => [
            'title' => 'Prime Big Deal Days on Amazon',
            'body' => 'Until 7 October: two days of deals for Prime members. A good moment to get ahead on holiday gifts.',
            'cta' => 'See the deals on Amazon',
        ],
        // Names the second way in, not a third example. The examples this
        // used to carry ("Headphones, a coffee grinder, a brand name…") taught
        // the syntax of a field nobody struggles with; the camera beside it is
        // the affordance people miss, because a scan button is not something a
        // search box normally has. Only the two fields that actually sit next
        // to a `ScanButton` — this one and `search.placeholder` — may promise
        // it; the same line in a modal with no camera is a broken promise.
        'recently_viewed' => 'You looked at',
        'today_badge' => "Today's Cove",
        'today_cta' => "See today's finds",
        /*
         * The persona band, worded as the shelf at /gift-ideas words
         * itself. Two headings for one thing that read differently is
         * how a visitor ends up unsure whether they are the same page.
         */

        'coves_heading' => 'Coves worth exploring',
        'coves_intro' => 'Long reads around a theme, with every brand and product linked straight into a live search.',
        'latest_heading' => 'Latest Coves',
        'coves_all' => 'All Coves',
        // The shape a Cove takes, named on the front page's Coves band.
        'cove_kind_daily' => 'Daily Cove',
        'cove_kind_persona' => 'Gift idea',
        'cove_kind_occasion' => 'Occasion',
        'cove_kind_guide' => 'Buying guide',
        'cove_kind_seasonal' => 'Seasonal guide',
        'cove_kind_advice' => 'Advice',
        'cove_kind_brand' => 'Brand',
        'cove_kind_shop' => 'Shop',
        'cove_kind_community' => 'Community Cove',
        'coves_volume' => ':count searches a month',

        // Play, send, come back (2026-12-29, docs/features/homepage.md).
        'birthday_title' => ':name\'s birthday is :when.',
        'birthday_cta' => 'Find something for :name',
        'pairs_question' => 'Which would you rather get?',
        'pairs_or' => 'or',
        'pairs_done' => 'That says something already.',
        'pairs_yours' => 'Your choices',
        'pairs_done_none' => 'Nothing for you yet.',
        'pairs_done_none_body' => 'We have plenty more. Keep going and we find out what you do like.',
        'pairs_done_body' => 'Keep going and you know what you like to get. Handy to pass on.',
        'pairs_go_on' => 'Keep choosing',
        'pairs_share' => 'Let a friend choose',
        'pairs_share_text' => 'I picked: :things. Which would you rather get?',
        'who_title' => 'Who are you looking for?',
        'who_other' => 'Somebody else →',
        'send_title' => 'Send them something.',
        'send_lead' => 'Four things you do together. Whoever gets your link needs no account to open it.',
        'send_tip' => 'Tell a friend',
        'send_tip_text' => 'On GiftCoves you make wish lists, draw names and choose a gift together:',
        'send_voucher_title' => 'Promise them something',
        'send_voucher_body' => 'An evening of babysitting, a lasagne. They tear the ticket open.',
        'send_voucher_cta' => 'Make a voucher',
        'send_santa_title' => 'Draw names',
        'send_santa_body' => 'One link for the whole group. Everyone only sees who they buy for.',
        'send_santa_cta' => 'Start a group',
        'send_santa_slip' => 'You buy for …',
        'send_list_title' => 'Share your wish list',
        'send_list_body' => 'The others see what is taken care of. You don\'t.',
        'send_list_cta' => 'Make my list',
        'send_list_paper' => 'What I want',
        'send_list_1' => 'A good pan',
        'send_list_2' => 'Raincoat',
        'send_list_3' => 'That one book',
        'send_list_stamp' => 'Sorted',
        'send_group_title' => 'Give one gift together',
        'send_group_body' => 'Put ideas on a list. Everyone votes and chips in.',
        'send_group_cta' => 'Start together',
        'send_group_1' => 'Bike',
        'send_group_2' => 'Weekend away',
        'send_group_3' => 'Headphones',
        'dates_leaf' => 'birthday',
        'dates_title' => 'Whose birthday is next?',
        'dates_body' => 'Save the date. You get an email in time, with ideas.',
        'dates_cta' => 'Add somebody',
        'open_title' => 'Add anything, from anywhere.',
    ],

    // Under a friend's list and after the quiz: make your own (YourTurn).
    'your_turn' => [
        'list_title' => 'And what do you want?',
        'list_body' => 'Make your own list and send the link back.',
        'quiz_title' => 'How well do they know you?',
        'quiz_body' => 'Make your own list and let your friends guess.',
        'cta' => 'Make my list',
    ],

    'search' => [
        'view' => 'View',
        'filters_and_sort' => 'Filters and sorting',
        'watch' => 'Tell me about new finds',
        'watch_hint' => 'We look once a day and tell you when something new matches this search.',
        'watch_price_label' => 'Only under (optional)',
        'watch_confirm' => 'Watch this search',
        'watching' => 'Watching this search',
        'watching_under' => 'Watching this search, under :price',
        'stop_watching' => 'Stop',
        'watch_sign_in' => 'Sign in to watch a search',
        'watch_created' => 'We will tell you about new finds for this search.',
        'watch_removed' => 'No longer watching this search.',
        'watch_needs_term' => 'Type something to watch first.',
        'show_results' => 'Show results',
        'remove_term' => 'Remove :term',
        'title' => 'Search',
        'placeholder' => 'Search for a gift or scan a barcode',
        'pasted_searched' => 'That is an Amazon link. We read the product as :terms and looked for it at the shops we cover.',
        'pasted_unreadable' => 'That is an Amazon link, but it carries no product name we can read, only its Amazon code. Copy the longer link with the product title in it, or search for the product by name.',
        'pasted_shortlink' => 'That is a shortened Amazon link, and we do not open links to find out where they go. Open it yourself and paste the full address, or search for the product by name.',
        'submit' => 'Search',
        'searching' => 'Searching…',
        'live_looking' => 'Also looking at :shops…',
        'live_added' => '1 product from :shops added|:count products from :shops added',
        'wait_searching' => 'Searching…',
        'wait_line_1' => 'Having a quick look around :shop…',
        'wait_line_2' => 'Searching the shelves at :shop…',
        'wait_line_3' => ':shop is checking the back of the warehouse…',
        'wait_line_4' => 'Gnomes running from :shop to :other…',
        'wait_line_5' => 'Comparing prices at :shop and :other…',
        'wait_line_6' => 'Opening boxes at :shop. Careful, fragile…',
        'wait_line_7' => 'Just asking the assistant at :shop…',
        'wait_line_8' => 'One more shelf at :shop, then :other…',
        'wait_line_9' => 'Reading the labels at :shop…',
        'wait_line_10' => 'Almost! Just catching up with :other…',
        'results_for' => 'Results for ":term"',
        // A gift search, read back (roadmap step 4, 2026-09-26).
        'intent_label' => 'We read this as',
        'intent_s_start' => 'Here are gift ideas',
        'intent_s_words' => ' with :words',
        'intent_s_who' => ' for your :who',
        'intent_s_who_named' => ' for :who',
        'intent_s_everything_who' => ', who has everything',
        'intent_s_everything' => ' for someone who has everything',
        'intent_s_loves_who' => ', who loves :interests',
        'intent_s_loves' => ' for someone who loves :interests',
        'intent_s_and' => ' and ',
        'intent_s_occasion' => ' (:occasion)',
        'intent_s_under' => ', under :max',
        'intent_s_between' => ', between :min and :max',
        'intent_s_from' => ', from :min',
        'intent_remove' => 'Leave out :label',
        // Who, interest and occasion filters on a search (?for=, ?interest=, ?occasion=).
        'tag_filters_label' => 'Only gifts',
        'tag_for' => 'for :who',
        'intent_budget' => 'the budget',
        'intent_under' => 'under :price',
        'intent_as_words' => 'Search the words as typed instead',
        'landing_recent' => 'Recent searches',
        'landing_brands' => 'Brands from your lists',
        'landing_tools' => 'Other ways to find something',
        'landing_suggest_title' => 'Let others add ideas',
        'landing_suggest_body' => 'Make a shared wish list: anybody with the link suggests things and you choose.',
        'landing_giftlist_title' => 'A gift list for somebody',
        'landing_giftlist_body' => 'Collect ideas for one person and split the shopping with the other givers.',

        /*
         * The browser tab and the search listing, which is NOT `results_for`.
         *
         * `results_for` stays where it belongs: a live region announcing a new
         * result set to a screen reader. It is a poor listing title — the first
         * twelve characters, the ones weighted hardest, spend themselves on
         * "Results for", and the quotation marks read as an exact-match
         * citation rather than as a page about the thing.
         *
         * The term leads instead, capitalised, followed by the phrase this
         * market actually shops in.
         *
         * ## This one is allowed past 60 characters, and that is the trade
         *
         * The phrase alone is 39-48 characters, so it cannot share the ~60 a
         * listing shows with a real search term — there is no wording of "at
         * the best price - offers and discounts" that leaves room for
         * "koptelefoon". Chosen deliberately on 2026-09-05: the words that earn
         * the click are all in front, and what a search engine drops off the
         * end is " · GiftCoves" and possibly the last word of the phrase.
         *
         * Every other interpolated title on the site still measures itself and
         * degrades. This one only guards the term: past 30 characters the query
         * is a sentence, already carries its own intent, and stands alone.
         */
        'seo_title_term' => ':term at the best price - offers and discounts',
        'empty' => 'Nothing matched ":term".',
        'empty_filters' => 'No products match these filters.',
        'clear_filters' => 'Clear all filters',
        'sort' => 'Sort',
        'sort_relevance' => 'Most relevant',
        'sort_price_asc' => 'Cheapest first',
        'sort_price_desc' => 'Most expensive first',
        'sort_discount' => 'Biggest discount',
        'sort_newest' => 'Newest',
        'view_grid' => 'Grid',
        'view_store' => 'By shop',
        'filters' => 'Filters',
        'brand' => 'Brand',
        'shop' => 'Shop',
        // The chip row above the by-store lanes: the reset, and the label a
        // screen reader hears on a chip that is currently narrowing the view.
        'all_shops' => 'All shops',
        'hide_shop' => 'Stop showing :shop',
        'hidden_shops_one' => '1 shop hidden',
        'links_to' => 'Links to :shop',
        'lanes_previous' => 'Previous shops',
        'lanes_next' => 'Next shops',
        'lanes_slider' => 'Slide through the shops',
        'hidden_shops' => ':count shops hidden',
        'show_all_shops' => 'Show all shops',
        'shops_shown' => 'Shops shown',
        'in_stock_only' => 'In stock only',
        'discounted_only' => 'Discounted only',
        // The search page since 2026-09-26 (docs/features/search.md): the Coves a
        // term matches, what other people keep, and the filter chips.
        'coves_heading' => 'Coves about this',
        'card_kept' => 'On :count person\'s list|On :count people\'s lists',
        'card_in_coves' => 'In :count Cove|In :count Coves',
        // Above the results, with Amazon's logo (2026-10-05).
        'amazon_compare' => 'Compare :term prices on Amazon',
        'amazon_compare_short' => 'Compare prices on Amazon',
        'amazon_compare_with' => 'Compare with Amazon',
        // The banner above the search results, and Amazon's mark at its right, to the storefront (2026-11-22).
        'amazon_banner' => 'See :term on Amazon too',
        'amazon_home' => 'Go to :host',
        'chip_with_out_of_stock' => 'Out of stock too',
        'chip_min' => 'From :price',
        'chip_max' => 'Up to :price',
        'chip_comparable' => 'At several shops',
        /*
         * The hand-off to Amazon, in the sidebar.
         *
         * `:term` is the visitor's own words, unquoted — the quotation marks
         * were removed on request; they made a one-word search look like a
         * citation. The component prints the storefront's host under the label
         * rather than leaving "Amazon" to mean whichever country they expect —
         * a Belgian visitor landing on amazon.com.be should have been told so
         * before the click, not after it. It is the bare domain and carries no
         * key: it had a verb in front of it ("Opens amazon.nl") on a control
         * that is already visibly a link.
         */
        'amazon_search' => 'Search :term on Amazon too',
        // Shown where there is no term to quote: the search page before
        // anything is typed. Not the same sentence with an empty gap in it.
        'previous' => 'Previous',
        'next' => 'Next',
        'page' => 'Page :current',
        'seo_term' => 'Find :term at bol, Amazon and hundreds of shops. One card per product, with the lowest price and any discount marked.',

        /*
         * The vocabulary of the results, above the grid.
         *
         * What replaced four paragraphs of statistics — counts, price ranges,
         * how many were reduced. Those numbers were true and nobody read them:
         * a shopper can see the grid, and a sentence counting what is already on
         * screen is not a reason to stop scrolling. The words are the half that
         * was doing work, and as links they are also navigation.
         */
        'terms_heading' => 'Narrow your search with',
        'seo_default' => 'Discover products and brands across bol, Amazon and hundreds of shops at once, with a link to every shop that sells them.',
    ],

    /*
     * Brand pages — the chrome. Headings, breadcrumbs, empty states.
     *
     * The templated paragraphs that used to live here — the opening line and its
     * three alternatives, the shop counts, the price ranges, the discount claims
     * — were the `brand_intro` copy surface, and they were removed with it when
     * the brand page stopped opening with statistics. The prose a brand page
     * still carries is `brand_narrative`, further down this file.
     *
     * `and` stays: `PageNarrative` joins its category lists with it.
     */
    'brand' => [
        'title' => ':brand offers and discounts',
        'heading' => ':brand',
        'seo_description' => 'Every :brand product with the price at each shop that sells it. Compare the offers and see where :brand costs least right now.',
        'crumb' => 'Brands',
        'index_title' => 'Brands',
        'index_seo_title' => 'Every brand, A to Z',
        'index_seo_description' => 'Every brand in the catalogue, with live prices from bol, Amazon and hundreds of shops that stock them.',
        'index_intro' => 'Every brand in the catalogue, with live prices from the shops that stock it.',
        'index_empty' => 'No brands in this market yet.',
        'products_heading' => ':brand products',
        // The search field on a brand page, which searches within the brand (2026-11-24).
        'search_placeholder' => 'Search :brand',
        'coves_heading' => 'Coves that mention :brand',
        'related_heading' => 'Other brands people look at',
        'empty' => 'Nothing from :brand is in stock right now.',
        'and' => 'and',
        /*
         * Offers from a source we may show but not store. The note says why they
         * sit apart from the grid instead of leaving a reader to wonder — they
         * are single listings rather than full product pages, and saying so is
         * more honest than a heading that implies otherwise.
         */
        'live_heading' => 'More :brand, fetched just now',
        'live_note' => 'Listed live from a shop whose prices we are not allowed to keep, so these are single offers rather than a full product page.',
    ],
    /*
     * Long-form copy below a results grid.
     *
     * Every line is either a fact read off the page (counts, ranges, brands) or a
     * true explanation of how the site works. Neither can be padded with the
     * keyword, which is the point, see App\Services\Seo\PageNarrative.
     *
     * Placeholders available everywhere: :term :count :shown :shops :comparable
     * :reduced :percent :low :high
     */

    /*
     * The same idea on a brand page. Different framing: this reader has already
     * chosen the brand and is choosing between its products and its shops.
     *
     * Placeholders: :brand :shop :category :count :shown :shops :comparable
     * :reduced :percent :low :high
     */

    'product' => [
        // Before the gift landing pages a product belongs on (2026-11-24).
        'good_gift_for' => 'Also a good present for:',
        'gift_tags' => 'A gift for someone into',
        'from' => 'from',
        'one_offer' => '1 offer',
        'offers' => ':count offers',
        'across_shops' => 'across :count shops',
        'one_shop' => 'at 1 shop',
        'sold_out_at' => 'Sold out at :shop',
        'sold_out_everywhere' => 'Sold out at every shop we track',
        'checked_on' => 'Price checked on :date',
        'similar_in_stock' => 'Similar, and in stock',
        'off' => ':percent% off',
        'out_of_stock' => 'Out of stock',
        'in_stock' => 'In stock',
        // The product page as a meeting point (roadmap step 3, 2026-09-26).
        'from_shops' => 'available from :count shops',
        'view_shops' => 'View shops',
        'saved_by' => 'Saved by :count people',
        'found_in' => 'Found in :count Coves',
        'found_in_one' => 'Found in 1 Cove',
        'also_on' => 'Often on the same lists',
        'related' => 'Related',
        'more_from' => 'More from :brand',
        'under' => 'Gifts under :price',
        'all_offers' => 'All offers',
        'go_to_shop' => 'Go to shop',
        'check_on_amazon' => 'Check on Amazon',
        'amazon_no_price' => 'Price and stock on Amazon',
        'buy_at' => 'Buy at :shop',
        'all_offers_count' => 'See all offers (:count)',
        'view_product' => 'See the product',
        'typical_price' => 'Previously :price',
        'barcode' => 'Barcode',
        /*
         * The Amazon hand-off, product-page wording.
         *
         * "this product" rather than the barcode itself: a shopper does not
         * recognise their product in a thirteen-digit number, so the number
         * goes in the detail line as evidence of *what* will be searched
         * instead of standing in for the product's name.
         */
        /*
         * The shop's own description, below the offers.
         *
         * ":shop" is not decoration. The text is a merchant's marketing copy
         * quoted verbatim, and unattributed it reads as this site's editorial
         * voice — a claim we cannot stand behind and did not write.
         */
        'description_heading' => 'About this product',
        'description_source' => 'Description supplied by :shop.',
        'amazon_search' => 'Search for this product on Amazon too',
        'amazon_search_barcode' => 'By barcode :ean',
        'price_as_of' => 'Price and availability as of the time shown and may change.',
        'disclosure' => 'We may earn a commission if you buy through this link. The price you pay is unchanged.',
        'unavailable' => 'This product is not currently available from any shop we track.',
        'seo_compare' => 'From :price at :count shops. Compare every seller of :title and see where it is cheapest right now.',
        'seo_single' => 'From :price, with the price history before you buy. :title',
        // Nothing is priced yet, so neither of the two above will do:
        // both open with a price and would print an empty gap where it goes.
        'seo_unpriced' => ':title — the shops that stock it, with the price as soon as one lists it.',

        /*
         * The shop count goes in the title; the price stays in the description.
         *
         * Both are ours to claim and only one of them is safe up there. A
         * cached snippet quoting a price we no longer offer is a trust problem,
         * and the price is the number most likely to have moved since the last
         * crawl. A merchant count barely moves. The JSON-LD AggregateOffer
         * remains the honest machine-readable copy of both.
         */
        'seo_title_multi' => ':title — at :count shops',

        // The shop's description, folded (site review, 2026-11-12).
        'read_more' => 'Read more',
        'read_less' => 'Show less',
        'at_shop' => 'at :shop',
    ],

    /*
     * Cove subscriptions.
     *
     * Every response to the signup form is identical whatever actually happened,
     * so the form cannot be used to discover whether an address reads this site.
     */
    'discover_cove' => [
        'seo_title' => 'Gift ideas and product finds, new every day',
        'seo_description' => 'Three ways to find something you were not looking for: a new edition every day, a surprise chosen for how rare it is, and long reads around one theme.',
        'title' => 'Discover',
        // Counts no longer. The hub described "three" while the cards were
        // four, and the persona card made it five — a number in the copy is a
        // promise the card row has to keep, and this one has been broken twice.
        'surprise_what' => 'Something you did not know existed, chosen for how rare it is rather than how well it sells.',
        'persona_all' => 'All gift ideas',
        'guides_all' => 'All guides',
        // The list of editions before today's, under today's band.
        'dailies_heading' => 'Earlier editions',
        'dailies_all' => 'All editions',
        'jump_label' => 'On this page',
        'taste_body' => 'Not sure what somebody likes? Choose between two things a dozen times, and we work out their taste, a budget and ideas that fit.',
        'taste_cta' => 'Start choosing',
        'finder_link' => 'Or answer a few questions',
        'or' => 'or',
        'for_whom' => 'Or by person',
    ],

    /*
     * All Coves: the overview page at /coves.
     *
     * The one page that shows the whole shape of the thing the site is named
     * after. Section copy says what each kind *is*, because "Shop Smarter" and
     * "Gift Coves" say little to a reader meeting them for the first
     * time has nothing else to go on.
     */
    'shops' => [
        'seo_title' => 'The online shops we link to',
        'seo_description' => 'Every shop whose offers appear here, with the ones that arrived most recently called out. No totals, just the list.',
        'title' => 'Shop Coves',
        'intro' => 'Every offer on this site names the shop it came from. These are those shops — the ones serving this market.',
        'empty' => 'No shops wired up for this market yet.',
        'coves_heading' => 'Written about these shops',
        'coves_what' => 'What a shop is like to buy from — the half of the decision a price cannot answer.',
        'new_heading' => 'New here',
        'new_what' => 'Wired up in the last month. They appear in the list below as well — this is a spotlight, not a filter.',
        'new_badge' => 'New',
        'all_heading' => 'Every shop',
    ],

    'coves' => [
        'seo_title' => 'Gift ideas, guides and reading',
        'seo_description' => 'The full shelf. A new edition every morning, gift ideas built around a person, and long reads around one subject with live prices inside them.',
        'title' => 'All Coves',
        'intro' => 'Everything we have written here, by the shape it takes. One arrives every morning, one is built around a person, and one is built around a subject.',
        'empty' => 'Nothing published in this market yet. The first Coves are on their way.',
        'daily_heading' => 'Daily Cove',
        'daily_what' => 'One edition every morning: a theme and a handful of finds. Every past edition keeps its own page.',
        'daily_all' => 'Every Cove of the day',
        'gift_heading' => 'Gift Coves',
        'gift_what' => 'Built around a person: who they are, like your mum or a colleague, or what they love, like the home cook or the walker.',
        'gift_all' => 'All Gift Coves',
        'occasion_heading' => 'Gifts by occasion',
        'occasion_what' => 'Built around a day or a moment: Mother\'s Day, a birth, a housewarming, a retirement.',
        'occasion_all' => 'All occasions',
        'smart_heading' => 'Shop Smarter',
        'smart_what' => 'Buying advice and guides: what to look at, what makes the difference and what it should cost — long reads around one subject.',
        'smart_all' => 'All buying advice',
        'brand_heading' => 'Brand Coves',
        'brand_what' => 'One page per maker: everything of theirs we carry here, with every shop’s price on each product.',
        'brand_all' => 'All Brand Coves',
        'shop_heading' => 'Shop Coves',
        'shop_what' => 'The online shops serving this market, newest first.',
        'shop_all' => 'All Shop Coves',
        'community_heading' => 'Community Coves',
        'community_what' => 'Lists other visitors chose to publish, for a kind of person or an occasion. Save one, or make it your own list.',
        'community_all' => 'All Community Coves',
        'rail_products' => 'More in these categories',
        'lead_cta' => 'See the finds',
        'earlier' => 'Earlier Daily Coves',
    ],

    'cove' => [
        'subscribe_heading' => 'The Cove, every morning',
        'subscribe_intro' => 'One short email a day: the theme, a few of the finds, and why they are worth a look. No product spam, and one click to leave.',
        'subscribe_placeholder' => 'you@example.com',
        'subscribe_button' => 'Send it to me',
        // Signed in: one press, the account's address (2026-11-12).
        'subscribe_one_click' => 'Sign me up',
        'subscribe_to_address' => 'Every morning to :email. Unsubscribe with one click.',
        'subscribed_as' => 'You are subscribed: the Daily Cove comes to :email.',
        'subscribe_thanks' => 'Check your inbox, if that address is new to us, a confirmation link is on its way.',
        'subscribe_privacy' => 'We use your address for this email and nothing else.',
        'confirm_done' => "You're on the list. The next Cove arrives tomorrow morning.",
        'confirm_invalid' => 'That link has expired or has already been used. Sign up again to get a new one.',
        'unsubscribed' => 'You\'re unsubscribed.',
        // Rendered as a link after `unsubscribed`, to the signup form on the
        // page the unsubscribe lands on.
        'resubscribe' => 'Subscribe again',
    ],
    'suggestions' => [
        'added' => 'Added to the list.',
        'add_invite' => 'Add something to this list',
        'add_invite_hint' => 'Anything you add goes straight on, so everyone can see it and claim it.',
        'add_action' => 'Add to the list',
        'heading' => 'Suggestions',
        'from' => 'From :name',
        'from_anonymous' => 'From someone with your link',
        'waiting' => ':count waiting',
        'one_waiting' => '1 waiting',
        'note_label' => 'Add a note',
        'accept' => 'Add',
        'dismiss' => 'No thanks',
        'sent' => 'Sent. They decide whether it goes on the list.',
        'accepted' => 'Added to your list.',
        'dismissed' => 'Dismissed.',
        'suggest' => 'Suggest something',
        'suggested' => 'Suggested',
        'added_short' => 'Added',
        'invite' => 'Know something they would like?',
        'invite_hint' => 'Suggest it!',
        'search_placeholder' => 'Search for something they would like',
        'none_found' => 'Nothing matched that. Try another word.',
        'already_on_list' => 'That one is already on the list.',
        'manual_hint' => 'Not in the shops we cover?',
    ],

    'registry' => [
        'hint' => 'Say what this list is for, and when. Everybody you share the link with sees it.',
        'occasion' => 'Occasion',
        'none' => 'No occasion',
        'date' => 'Date',
        'address' => 'Delivery address',
        'address_hint' => 'Stored encrypted, and shown only to someone who has claimed something.',
        'send_to' => 'Where to send it',
        'address_locked' => 'Claim something and the delivery address appears here.',
        'occasion_on' => ':occasion on :date',
        'types' => [
            'birthday' => 'Birthday',
            'christmas' => 'Christmas',
            'wedding' => 'Wedding',
            'anniversary' => 'Anniversary',
            'baby' => 'New baby',
            'housewarming' => 'New home',
            'graduation' => 'Graduation',
            'retirement' => 'Retirement',
            'farewell' => 'Leaving do',
            'valentines' => 'Valentine’s Day',
            'mothers_day' => 'Mother’s Day',
            'fathers_day' => 'Father’s Day',
            'thank_you' => 'Thank you',
            'other' => 'Something else',
        ],
        'badge' => 'Special occasion',
    ],

    'handover' => [
        'hint' => 'Give the list to someone. The recipient becomes its owner and can share it with others.',
        'action' => 'Hand it over',
        'confirm' => 'Give this list to :name? You will no longer own it.',
        'done' => 'Handed over to :name.',
        'already' => 'This list has already been handed over.',
        'only_gift_lists' => 'Only a list for someone else can be handed over.',
        'no_account' => 'Nobody with that email has an account here yet. Send them the "ask them what they want" link first.',
        'badge' => 'Hand over',
    ],

    'votes' => [
        'vote' => 'Vote for this',
        'voted' => 'Voted',
        'none' => 'No votes yet',
        'count' => ':count votes',
    ],

    /*
     * The discussion beside a shared list.
     *
     * `hint` states who is reading, because that is the one thing somebody
     * typing here needs to know and cannot see: the people with the link, and
     * — on a wish list — not the person it is for. See
     * App\Services\Wishlist\Board.
     */
    'board' => [
        'title' => 'Talk it over',
        'hint' => 'Everyone with the link can read this. The person the list is for cannot.',
        'empty' => 'Nothing said yet. Start it off.',
        'placeholder' => 'Shall we go halves on the coat?',
        'your_name' => 'Your name',
        'post' => 'Post',
        'remove' => 'Delete',
        'posted' => 'Posted.',
        'removed' => 'Deleted.',
    ],

    'pledges' => [
        'hint' => 'Say what you are putting in. One person buys it and the rest settle up between you.',
        'amount' => 'Your share',
        'your_name' => 'Your name',
        'added' => 'You are in.',
        'removed' => 'Taken back out.',
        'pledged' => ':total pledged of :price',
        'join' => 'I am in',
        'leave' => 'Actually, no',

        // How many are in, never who or for how much. "Four people are in" is
        // coordination; a ladder of names and amounts is pressure on whoever
        // put in least, so only the organiser of a group list is shown that.
        'count' => ':count people are in',
        'one_in' => 'One person is in',
        'standard_share' => 'You are in for :amount.',
        'none' => 'Nobody has put anything in yet.',
        'your_share_is' => 'You put in :amount',
        'organiser_note' => 'You can see who put in what. Everyone else sees the total and their own share.',
    ],

    'cove_mail' => [
        'confirm_subject' => 'Confirm your Daily Cove subscription',
        'confirm_heading' => 'One click and you are in',
        'confirm_body' => 'Tap below to confirm you want the Daily Cove. Until you do, we will not send you anything else.',
        'confirm_button' => 'Confirm my subscription',
        'confirm_expiry' => 'The link works for 48 hours.',
        'confirm_requested_from' => 'Requested from :ip',
        'confirm_ignore' => 'If this was not you, ignore this email, nothing happens without the click, and we will not write again.',

        'digest_subject' => "Today's Cove: :theme",
        'digest_button' => "Open today's Cove",
        'across_shops' => 'at :count shops',
        'more_on_page' => 'There are :count more finds on the page, including some we can only show there.',
        'why_receiving' => 'You are receiving this because you confirmed a subscription to the Daily Cove.',
        'unsubscribe' => 'Unsubscribe',
    ],
    'legal' => [
        'about' => 'About GiftCoves',
        'privacy' => 'Privacy',
        'terms' => 'Terms',
        'cookies' => 'Cookies',
        'updated' => 'Last updated :date',
        'untranslated' => 'This page has not been translated yet, so you are reading the English version. The English text is the one that applies.',
    ],

    /*
     * The cookie banner. One question, asked once.
     *
     * The body says what the cookie is for and does not pretend the site needs
     * it — it does not, and a visitor who declines loses nothing. Naming
     * Google is deliberate: "we use cookies to improve your experience" tells
     * somebody nothing they could base a decision on.
     */
    'cookies' => [
        'title' => 'Cookies',
        'body' => 'This site uses cookies.',
        'accept' => 'Allow',
        'decline' => 'No thanks',
        'more' => 'Read more',
    ],

    // The search page's copy below the results (`:save_search_link`).
    'search_copy' => [
        'save_search' => 'Save :term to your gift list',
        // The list item a saved search becomes; links to the results.
        'saved_title' => ':term offers',
    ],

    'footer' => [
        'other_languages' => 'Also in',
        'affiliate' => 'We may earn a commission on purchases made through our links, it never changes what you pay.',
        // Amazon's own wording, which the programme requires verbatim. Shown
        // only in markets that carry Amazon links; see amazon-compliance.md.
        'amazon' => 'As an Amazon Associate we earn from qualifying purchases.',
        'copyright' => '© :year GiftCoves.',
        'explore' => 'Explore',
    ],

    'auth' => [
        'title' => 'Sign in',
        'email_easy' => 'No password needed, just your email address.',
        // Above both ways in, and the form's own answers (EmailSignIn, 2026-11-12).
        'why_title' => 'Why sign in?',
        'why_body' => 'Keep everything, share, and see the lists of your contacts.',
        'failed' => 'That did not work. Please try again in a moment.',
        'sending' => 'Sending...',
        'email' => 'Email address',
        'send' => 'Send me a link',
        // A new address is signed in at once, unconfirmed (2026-11-12).
        'signed_in_unconfirmed' => 'You are signed in. Press the link in the email we just sent to confirm your address and get our notifications.',
        // The bar on every page until the address is confirmed (ConfirmEmailNotice).
        'confirm_notice' => 'Confirm your email address with the link in your inbox to get notifications.',
        'confirm_resend' => 'Send the link again',
        'confirm_dismiss' => 'Hide',
        'confirm_resent' => 'Sent.',
        'link_sent' => 'We sent a sign-in link to that address. Open it within 15 minutes.',
        'link_invalid' => 'That link has expired or has already been used. Request a new one.',
        'confirm_title' => 'Sign in to GiftCoves',
        'confirm_body' => 'Press the button to sign in: that way we know you are a person.',
        'confirm_button' => 'Sign in',
        'confirm_new_link' => 'Request a new link',
        'too_many' => 'Too many requests. Try again in :seconds seconds.',
        'or' => 'or',
        'google' => 'Sign in with Google',
        'mail_subject' => 'Your GiftCoves sign-in link',
        'mail_heading' => 'Sign in to GiftCoves',
        'mail_body' => 'Tap the button below to sign in. The link works once and only from this email.',
        'mail_button' => 'Sign in',
        'mail_expiry' => 'The link expires in 15 minutes.',
        'mail_requested_from' => 'Requested from :ip',
        'mail_ignore' => 'If you did not request this, you can safely ignore this email, nobody can sign in without the link.',
        'mail_fallback' => 'If the button does not work, paste this into your browser:',
        'name' => 'Your name (optional)',
        'mail_failed' => 'We could not send the email just now. Try again in a moment.',
    ],

    // Saving a Cove into My Coves; see docs/features/saved-coves.md.
    'saved_coves' => [
        'copy' => 'Make it my list',
        'unsave' => 'Remove from My Coves',
        'unsave_confirm' => 'Remove :title from My Coves?',
        'copied' => ':list is now one of your lists. Change it as you like.',
        'saved_flash' => ':list is saved in My Coves.',
        'sign_in_hint' => 'Sign in to keep this Cove in My Coves.',
        'subtitle' => 'Coves you saved. They keep changing as we update them.',
        'empty' => 'You have not saved a Cove yet. Press Save on any Cove to find it here again.',
    ],

    // The one Save button, on products and Coves; see docs/features/save-button.md.
    'save_button' => [
        'save' => 'Save',
        'saved' => 'Saved',
        'saved_label' => 'Saved. Choose lists',
        'quick_hint' => 'One press on Save puts it in :list. Tick more lists here.',
        'pick_hint' => 'Tick the lists it goes on.',
        'saved_hint' => 'It is on the ticked lists. Untick one to take it off.',
        'cove_title' => 'Save this Cove',
        'cove_keep' => 'Keep it in My Coves',
        'cove_keep_hint' => 'You find it there again, and it changes when its maker updates it.',
        'cove_saved_in' => 'Saved in My Coves',
        'open_my_coves' => 'Open My Coves',
        'cove_remove' => 'Remove from My Coves',
        'cove_copy_hint' => 'Puts its products in a new list of your own, to change as you like.',
    ],

    /*
     * Community Coves: lists their owners chose to publish
     * (docs/features/community-coves.md). `for.*` says who a list is for as a
     * kind of person, never a name; `saved_by` and `ideas` are plurals and are
     * worded on the server.
     */
    'community' => [
        'index_heading' => 'Community Coves',
        'index_title' => 'Community Coves: gift lists people shared',
        'index_description' => 'Wish lists and gift lists people chose to publish: for a dad, a friend, a birthday. Save one, or make it your own list.',
        'index_intro' => 'Lists other visitors chose to publish. Save one to find it again, or make it your own list and change it as you like.',
        'empty' => 'Nobody has published a list in this market yet.',
        'sort_label' => 'Order',
        'sort_new' => 'Newest',
        'sort_saved' => 'Most saved',
        'previous' => 'Previous',
        'next' => 'Next',
        'ideas' => ':count idea|:count ideas',
        'saved_by' => 'Saved by :count person|Saved by :count people',
        'for_self' => 'A wish list',
        'a_list' => 'a gift list',
        'for' => [
            'partner' => 'for a partner',
            'mother' => 'for a mum',
            'father' => 'for a dad',
            'grandparent' => 'for a grandparent',
            'child' => 'for a son or daughter',
            'friend' => 'for a friend',
            'colleague' => 'for a colleague',
            'sibling' => 'for a brother or sister',
            'teacher' => 'for a teacher',
            'host' => 'for a host',
        ],
        'made_by' => 'Made by :name',
        'made_by_someone' => 'Made by someone on GiftCoves',
        'written_item' => 'Described by hand, not from a shop',
        'report_hint' => 'Something here that should not be?',
        'report' => 'Tell us',
        'meta_description' => 'A list somebody made on GiftCoves: :about, :count ideas with prices compared across shops.',
        'default_title' => 'Gift ideas',
        'default_title_for' => 'Gift ideas :for',
        'finder_heading' => 'Coves others made for someone like this',
        'publish_heading' => 'Publish as a Community Cove',
        'publish_on' => 'Published as a Community Cove',
        'publish_hint' => 'Anyone can then find this list under Community Coves, save it, or copy it into a list of their own. They see the public title, the products, and what you described by hand with its name and price. They never see names, notes, what has been claimed, messages or your share link. You can take it down at any time.',
        'publish_shows' => 'The public page will say: :about.',
        'public_title' => 'Public title',
        'show_first_name' => 'Show my first name (:name)',
        'anonymous_no_name' => 'It will show as made by someone on GiftCoves.',
        'publish' => 'Publish',
        'update' => 'Save changes',
        'view_public' => 'View the public page',
        'unpublish' => 'Take it down',
        'unpublish_confirm' => 'Take this list off the site? People who saved it will no longer see it.',
        'hidden_by_admin' => 'We took this list off the site. Tell us through the help page if you think that was a mistake.',
        'published' => 'Your list is published as a Community Cove.',
        'updated' => 'Saved.',
        'unpublished' => 'Your list is no longer published.',
        'problem_hidden' => 'This list was taken off the site and cannot be published again.',
        'problem_title' => 'Give it a title of at most 80 characters.',
        'problem_screen' => 'A public title cannot hold a link, an email address or a phone number, or be written in capitals.',
        'problem_name' => 'Leave the name of the person it is for out of the public title.',
    ],

    'lists' => [

        // Public, and it explains itself to a visitor with no account,
        // so it is indexable. It shipped with no title and no description
        // at all until 2026-09-05.
        'seo_title' => 'Wish lists you can share',
        'seo_description' => 'Keep a wish list, share it with the people buying for you, and let them claim a gift without you seeing who claimed what.',
        'title' => 'My Coves',
        'shared_subtitle' => 'Your gift lists, and the lists others shared with you. This is how you shop for them.',
        'shared_empty' => 'No list for somebody else yet. Make one, or open a link somebody sent you.',
        // The four sections of My Coves, one page since 2026-09-26. group_empty
        // is said when a link asks for Give together and there is none.
        'section_mine' => 'Wish lists',
        'section_shared' => 'For others',
        'section_group' => 'Give together',
        'section_saved' => 'Saved',
        'group_empty' => 'No list to give together yet. Make one, or open a link somebody sent you.',
        'shop_for' => 'Claim something for :name',
        'shared_with_me' => 'Shared with me',
        'owned_by' => 'From :name',
        'group_subtitle' => 'One gift, chosen together. Everyone votes, and what each of you puts in stays between you and the organiser.',
        'default_title' => 'My wish list',
        'like_this_title' => 'In the same spirit',
        'like_this_hint' => 'Ideas that fit what is on this list, for a second present or when everything is taken.',
        'default_badge' => 'Default',
        'shared_short' => 'Shared',
        'private_short' => 'Private',
        'published_short' => 'In the community',
        'tool_on' => 'on',
        'find_things' => 'Find things to add',
        'manual_add' => 'Add something yourself',
        'manual_title' => 'What is it?',
        'edit_item' => 'Edit',
        'item_name' => 'Name on your list',
        'item_name_reset' => "Use the shop's name again",
        'on_the_list' => 'On the list',
        'remove_item' => 'Remove from this list',
        'save_changes' => 'Save',
        'manual_url' => 'Link (optional)',
        'manual_price' => 'Price (optional)',
        'manual_save' => 'Add',
        'manual_url_invalid' => 'A link has to start with https://',
        'added_to' => 'Saved to :list',
        'view_list' => 'View list',
        'undo' => 'Undo',
        // The picker fetch failed, which is not the same as owning no lists —
        // and offering "+ New list" to someone whose connection dropped is how
        // a duplicate of a list they already have gets made.
        'save_failed' => 'That did not save. Try again?',
        // Filling one named list, rather than saving one product.
        'adding_to' => 'Adding to :list',
        'added_count' => ':count added',
        'done_adding' => 'Done',
        // One control for the whole of putting a thing on a list: search the
        // catalogue and the live sources, adjust the wording, or write in
        // something we do not sell — without searching first.
        'add_product' => 'Add a product',
        'add_swipe' => 'Or swipe through gifts',
        'ask_others' => 'Ask others',
        'add_search_placeholder' => 'Search, or paste a link...',
        'search_failed' => 'The search did not work. Try again?',
        'add_nothing_found' => 'Nothing found for ":term".',
        'add_own_cta' => 'Add an offline item',
        'add_link_also' => 'Or add the link as it is',
        'link_refused' => 'Only secure links (https://) can be added.',
        'reading_link' => 'Looking up the shop\'s page...',
        'gtin_kept' => 'We keep barcode :gtin. As soon as a shop we cover sells it, the product appears here by itself.',
        'photo_label' => 'Your own photo',
        'photo_add' => 'Add a photo',
        'photo_replace' => 'Change the photo',
        'photo_remove' => 'Remove the photo',
        'photo_unreadable' => 'That file is not a picture we can read. Try a JPG, PNG or WebP.',
        'add_description' => 'Description',
        'add_note_placeholder' => 'size M, in blue',
        'add_live_title_note' => 'The title and price come straight from :shop, so they cannot be edited here.',
        'back' => 'Back',
        'new_list' => 'Make a Cove',
        // The front page's version of the same button. Longer on
        // purpose: on /lists it sits under a heading that already says
        // "lists", and on the home page it has to say what it makes.
        'make_new' => 'Make a Cove',
        'list_name' => 'List name',
        'create' => 'Make a Cove',
        'for_whom' => 'Who is it for?',
        'empty' => 'Nothing saved yet.',
        'empty_hint' => 'Search for a product and press Save.',
        'empty_list' => 'This list is empty.',
        'empty_mine_step1' => 'Add things you would like. The bookmark on any product puts it here.',
        'empty_mine_step2' => 'When you are ready, press Share. Not before — this is yours until you say otherwise.',
        'empty_mine_step3' => 'People claim what they are getting, or you send the list as a quiz.',
        'empty_for_someone_step1' => 'Add ideas as you come across them. Nobody else sees this yet.',
        'empty_for_someone_step2' => 'If others are helping, press Share and add them by email.',
        'empty_for_someone_step3' => 'Whoever buys something claims it, so nobody buys the same thing twice.',
        'empty_group_step1' => 'Add a few candidates. You will all choose one of them.',
        'empty_group_step2' => 'Press Share and invite the others.',
        'empty_group_step3' => 'They vote for the one to get and say what they can put in.',
        'items' => ':count items',
        'one_item' => '1 item',
        'removed' => 'Removed.',
        'removed_from' => 'Removed from :list.',
        'remove_failed' => 'That did not work. It is back on the list.',
        'remove' => 'Remove',
        'save' => 'Save',
        'saved' => 'Saved',
        'save_to_list' => 'Save to a list',
        'save_to' => 'Save to :list',
        'remove_from' => 'Remove from :list',
        'delete' => 'Delete',
        'settings' => 'Settings',
        'title_label' => 'Name of the list',
        'recipient_label' => 'For whom',
        'description_label' => 'Description',
        'budget_label' => 'Budget',
        'settings_about' => 'About the list',
        'settings_prices' => 'Price alerts',
        'delete_confirm' => 'Delete this list and everything in it?',
        'share' => 'Share',
        'sharing_off' => 'Only you can see this list.',
        'sharing_on' => 'Anyone with the link can see this list.',
        'share_hint' => 'This list is private. Share it and anyone with the link can see it.',
        'disable_sharing' => 'Stop sharing',
        'share_more' => 'Share with friends by name, make public or hand over',
        'disable_sharing_confirm' => 'Stop sharing? Every link you have sent stops working, and sharing again makes a new one.',
        'anyone_can_add' => 'Anyone can add gifts',
        'anyone_can_add_hint' => 'Suggesting gifts is always possible.',
        'pledgers_visible' => 'Everyone sees who is chipping in',
        'pledgers_visible_hint' => 'Names only. What each person put in stays yours alone.',
        'voting_enabled' => 'Everyone can vote on the presents',
        'voting_enabled_hint' => 'The shortlist sorts itself by the tally. Turn it off if the present is already decided.',
        'follow' => 'Follow',
        'follow_on' => 'You get a message when a price drops by :percent%.',
        'follow_off' => 'You no longer follow the prices on this list.',
        'price_watch' => 'Watch the prices on this list',
        'price_watch_hint' => 'One mail a morning when something on the list gets cheaper or is back in stock.',
        'price_watch_threshold' => 'Tell me about drops of at least',
        'pledge_mode' => 'How everyone chips in',
        'pledge_mode_each' => 'Everyone says what they are putting in',
        'pledge_mode_fixed' => 'Everyone puts in the same',
        'pledge_mode_each_person' => 'each',
        'copy_link' => 'Copy link',
        'copied' => 'Link copied',
        'claim' => 'I\'ll get this',
        'claim_for' => 'I\'ll get this for :name',
        'claimed' => 'I am getting this',
        'claimed_by_someone' => 'Someone is getting this',
        'unclaim' => 'Actually, I am not',
        'already_claimed' => 'Someone else just claimed that one.',
        'cannot_unclaim' => 'You can only undo your own claim.',
        'recipient_added' => 'Person added.',
        'recipient_removed' => 'Person removed.',
        'add_person' => 'Add a person',
        'person_name' => 'Their name',
        'copy_to' => 'Copy to another list',
        'copy_to_which' => 'Which list?',
        'copied_to' => 'Copied to :list.',
        'add_to_my_list' => 'Add',
        'birthday_day' => 'Day',
        'birthday_month' => 'Month',
        'price_now' => 'Now :price',
        'sign_in_to_keep' => 'Sign in to keep these lists safe',
        'sign_in_hint' => 'Sign in and everything you save is kept to your account, on every device you use.',
        'cannot_mark_sent' => 'You can only do that for something you claimed.',
        'mark_sent' => 'I have bought it',
        'sent' => 'Bought',
        'asked_none' => ':name has not shown you a wish list yet. On GiftCoves, a wish list can be made visible to their people.',
        'ask_tab' => 'Ask :name for suggestions',
        'ask_chip' => 'Ask',
        // The list page's menus (2026-09-26): the secondary tools behind one
        // button, and the actions on an item of your own list.
        'more_tools' => 'More',
        'more_tools_label' => 'More for this list',
        'item_menu' => 'Options for :title',
        'collaborator_removed' => 'Removed.',
        'share_link' => 'The link to this list',
        'copy_message' => 'Copy message and link',
        'copy_manual' => 'Your browser would not let us copy. The link is selected — press Ctrl+C.',
        'invited_before' => 'Invited before sharing became a link',
        'role_viewer' => 'Can look',
        'role_editor' => 'Can add items',
        'adding_allowed' => 'Adding allowed',
        'share_email' => 'Email',
        /*
         * What kind of list this is, and what that means you can do with it.
         *
         * The badge names the kind and never changes. The sentence reads the
         * kind AND whether anybody else is on the list: most lists are private,
         * and a private list offers none of the mechanisms — so it says what
         * the list is now, then what sharing would do. That second half is the
         * only place these features are ever taught.
         *
         * See resources/js/Components/ListKindBadge.tsx.
         */
        'claimed_by' => ':name is getting this',
        'claim_named_note' => 'Your name will be shown to the others on this list, so they know who is getting what.',
        'claim_sign_in_hint' => 'Sign in and this stays yours: you can see what you are getting from any device, and hand it back if your plans change.',
        'claimed_item' => 'You are getting :item.',
        'kind_mine' => 'Wish list',
        'kind_for_someone' => 'Gift list',
        'kind_group' => 'Give together',
        'about_mine_private' => 'Things you are keeping. Only you can see this — share it and people can claim them, and you will never see which.',
        'about_mine_shared' => 'People can claim things off this list. You will never see which.',
        'about_for_someone_private' => 'A list about them, and only you can see it. Share it if several of you are buying.',
        'about_for_someone_shared' => 'Several of you are buying different things. Claim one so nobody doubles up.',
        'about_group_private' => 'Nobody can join yet. Press Share to invite them.',
        'about_group_shared' => 'You are buying one present together. Vote for it, then say what you can put in.',
        'quiz_unlocks' => 'Share it and you can send it as a quiz: four products, one really yours. See who knows you best.',

        'for_me' => 'For me',
        'for_someone_else' => 'For someone else',
        // The third kind. Named by what you do rather than by what it is
        // called internally: "group list" describes our schema, "together, for
        // someone" describes the afternoon you are about to have.
        'for_group' => 'Together, for someone',
        'group_gift' => 'Give together',
        'start_group_gift' => 'Start giving together',
        'for_person' => 'For :name',
        'cancel' => 'Cancel',
        'share_text' => 'Here is my list: :title',
        'share_with_friends' => 'Share with friends',
        'share_with_friends_hint' => 'Tap a name and they get the link by email.',
        'visible_to_people' => 'Visible to my people',
        'visible_to_people_tip' => 'Your friends on GiftCoves see this wish list. They can let each other know what they are giving (you never see what). Switch it off and only people with a link see the list (until you stop sharing).',
        'visible_to_people_who' => 'Now: :names',
        'visible_to_people_nobody' => 'You have no friends on GiftCoves yet. Invite them from My people.',
        'sharing_off_people' => 'Only you and your people can see this list.',
        'their_wishes' => 'From :name\'s wish list',
        'their_wishes_tip' => 'What :name put on a wish list they show you. Put something on this list in one tap, or say you will buy it: :name never sees that.',
        'their_wishes_open' => 'Open the list',
        'on_your_list' => 'On this list',
        'share_with' => 'Share with :name',
        'enable_sharing' => 'Turn sharing on',
        'send_via' => 'Send via…',
        'unshare_from' => 'Stop sharing with :name',
        'unshare_confirm' => 'Stop sharing this list with :name? Their link, if they have one, still works.',
        'shared_with_nobody' => 'Nobody new to send it to.',
        'someones_wishlist' => ":name's wish list",
        'for_line' => 'For :name',
        'owner_role' => 'Owner of this list',
        'note_placeholder' => 'Anything the people opening this should know.',
        'share_instagram' => 'Instagram cannot take links from a browser — copy it and paste it there.',
        'owner_view_note' => 'This is your own list, so claims are hidden from you, that is the point.',

        // Site review, 2026-11-12.
        'guest_mine_body' => 'Keep what you want yourself, from any shop, and share the list with whoever you choose.',
        'guest_other_body' => 'Keep gift ideas for your partner, your mum or a colleague. They do not see them.',
        'guest_title' => 'Put it on a list.',
        'guest_lead' => 'For yourself, for someone else or together. You share it with one link.',
    ],

    /*
    |--------------------------------------------------------------------------
    | The other end of a recipient
    |--------------------------------------------------------------------------
    |
    | Read by the person being bought for. Every string here has to be written
    | as if they will read it, because they will - nothing may hint at what has
    | been picked for them.
    */
    'recipients' => [
        'step_birthday' => 'When is your birthday?',
        'birthday_why' => 'Day and month only, so they can be reminded in time. We never ask for the year.',
        'self_title' => 'Tell them what you would actually like',
        'taste_link' => 'Or show us by choosing',
        'taste_link_hint' => 'A dozen quick choices between two things, and we work out what you like.',
        'self_intro' => 'Someone is shopping for you, :name. Answer as much or as little as you like, and add anything you actually want.',
        'saved' => 'Saved. They will see it next time they look.',
        'linked' => 'This is you now.',
        'claim_this_is_me' => 'This is me',
        'claim_is_you' => 'This is the link you send them. You made this list, so it cannot be your own — they say "this is me" at their end.',
        'claim_sign_in' => 'Sign in to say this is you. Then this becomes your own list, and you can share it with anyone.',
        'claim_hint' => 'Link this to your account and your own lists show up when they shop for you.',
        'my_list' => 'What :name would like',
        'about_you' => 'About you',
        'step_interests' => 'What are you into?',
        'your_list' => 'Things you would like',
        'add_sign_in' => 'Sign in to put things on your list. Then the list is yours, on every device.',
        'suggest' => 'Show me ideas',
        'nothing_yet' => 'Nothing here yet. Add the first thing.',
        'ask_them' => 'Ask them what they want',
        'ask_them_hint' => 'The recipient can suggest gifts, but never sees what you put on the list.',
    ],
    /*
    |--------------------------------------------------------------------------
    | Secret Friend
    |--------------------------------------------------------------------------
    |
    | An assignment layer over ordinary lists: the draw decides who you are
    | shopping for, and the rest is the gift page you already know.
    */
    'santa' => [

        // Public, and it explains itself to a visitor with no account,
        // so it is indexable. It shipped with no title and no description
        // at all until 2026-09-05.
        'seo_title' => 'Secret Friend (Secret Santa): draw names online',
        'seo_description' => 'Run a Secret Friend or Secret Santa: make a group, draw names online, and everyone sees only who they buy for. No hat, no spreadsheet, no spoilers.',
        'title' => 'Secret Friend',
        'subtitle' => 'One group, one draw, nobody knows who has who.',
        'create' => 'Start a group',
        'group_name' => 'What is this group called?',
        'budget' => 'Budget',
        'budget_hint' => 'Roughly what everyone should spend.',
        'exchange_date' => 'When are you exchanging?',
        'theme' => 'Theme (optional)',
        'invite' => 'Invite link',
        'invite_hint' => 'Send this link to the group so participants can sign themselves up.',
        'join' => 'Join this group',
        'your_name' => 'Your name',
        'your_email' => 'Your email',
        'exclusions' => 'Anyone you should not draw?',
        'exclusions_hint' => 'Tap who you may not draw: your partner, or who you had last year.',
        'joined' => 'You are in. We will email you when the draw happens.',
        'members' => 'Who is in',
        'draw' => 'Do the draw',
        'draw_confirm' => 'Do the draw for :count people? Everyone gets an email with a name, and that cannot be unsent.',
        'draw_needs_two' => 'The draw needs at least two people.',
        'members_count' => ':count people',
        'drawn' => 'Drawn. Everyone has been emailed.',
        'redraw' => 'Redraw this person',
        'remove_member' => 'Remove',
        'member_removed' => 'Removed. Their giver has been told who they are buying for now.',
        'remove_confirm' => 'Remove :name from this group?',
        'remove_confirm_drawn' => 'Remove :name? The draw has happened, so one other person will be emailed a new name. That cannot be undone.',
        'redraw_confirm' => 'Redraw for :name? Two people will be emailed a new name, and that cannot be undone.',
        'email_changed_subject' => 'Your draw has changed: a new name is waiting',
        'email_changed_intro' => 'Something changed in the group, so this replaces the name we sent you before.',
        'redrawn' => 'Redrawn. Both people have been emailed.',
        'you_have' => 'You are buying for :name',
        'their_list' => 'What :name asked for',
        'no_list' => ':name has not made a list. You are on your own, but we can help.',
        'build_yours' => 'Make your own list first',
        'build_yours_hint' => 'Whoever drew you has nothing to go on until you do.',
        'mark_done' => 'I have bought mine',
        'marked_done' => 'Nice. That is you finished.',
        'done_count' => ':done of :total have finished shopping',
        'too_few' => 'You need at least two people to draw.',
        'impossible' => 'Nobody can be matched with those exclusions.',
        'already_drawn' => 'This group has already been drawn.',
        'not_drawn' => 'The draw has not happened yet.',
        'organiser_only' => 'Only the organiser can do that.',
        'email_subject' => 'The names are drawn: find out who you have',
        'email_intro' => 'Your group has been drawn. Your name is waiting: turn the card and find out who you are buying for.',
        'email_budget' => 'The budget is around :budget.',
        'email_date' => 'You are exchanging on :date.',
        'email_list' => 'They have made a list. Have a look:',
        'email_no_list' => 'They have not made a list yet, so you are going in blind. We can help with that:',
        'attach_hint' => 'Point a group at this list so whoever drew you has something to go on.',
        'attach_list' => 'Use this list',
        'list_attached' => 'That group now sees your list :list.',
        'list_attached_short' => 'In use',
        'invite_text' => 'Join our Secret Friend: :title',
        'delete' => 'Delete this group',
        'delete_confirm' => 'Delete :title? Everyone who joined will lose it.',
        'delete_confirm_drawn' => 'Delete :title? It has already been drawn, so everyone loses who they were buying for — and nobody will be told. Tell them yourself first.',
        'deleted' => 'Group deleted.',
        'email_hint' => 'So the person who draws you can be told who they have. It is not shown to anyone else.',
        'your_list' => 'Your wish list',
        'your_list_hint' => 'Whoever draws you sees this list, without you seeing who it is. You can change it later on the group page.',
        'no_list_option' => 'No list yet',
        'list_detached' => 'That group no longer sees a list of yours.',
        'how_it_works' => 'How does Secret Friend work?',

        // The game around the draw (2026-11-12): docs/features/secret-santa.md.
        'email_reveal_cta' => 'Find out who I have',
        'email_list_yes' => 'Good news: a wish list or some hints are waiting for you.',
        'sign_in_first' => 'This address already has an account. Sign in first, then start your group.',
        'organiser_name' => 'Your name',
        'organiser_email' => 'Your email address',
        'organiser_hint' => 'No account needed. We email you a link to find your group again.',
        'late_impossible' => 'The draw is done and everybody has already bought, so there is no place left. Ask the organiser.',
        'late_note' => 'The draw has already happened. No problem: you are slotted in and get a name straight away.',
        'joined_late' => 'You are in. Your name is waiting: turn the card.',
        'joined_drawn' => 'You are in, and the group is complete: the draw has just happened.',
        'hints_saved' => 'Saved. Whoever draws you will see this.',
        'ask_limit' => 'You have asked a lot already. Leave something to guess.',
        'asked' => 'Your question was sent to :name anonymously.',
        'answered' => 'Your answer was sent.',
        'thanks_sent' => 'Your thank-you was sent.',
        'muted' => 'No more extra emails from this group. The draw itself is still emailed.',
        'unmuted' => 'You get emails from this group again.',
        'settings_saved' => 'Saved.',
        'save' => 'Save',
        'again' => 'Same group, new year',
        'again_hint' => 'Start again with the same people. Nobody gets who they had last year.',
        'again_started' => 'Your new group is ready. Everybody got an email to join again.',
        'invite_preview' => 'Join, give your name and find out who you are buying for.',
        'mail_mute' => 'No more extra emails from this group',
        'progress_done' => ':done of :total have bought their gift.',
        'progress_ready' => ':ready of :total have a list or hints.',
        'exchange_today' => 'Today is the day!',
        'exchange_in_one' => '1 day until the gifts.',
        'exchange_in_days' => ':days days until the gifts.',
        'draw_in_one' => 'The draw is tomorrow.',
        'draw_in_days' => 'The draw is in :days days.',
        'draw_today' => 'The draw is today.',
        'draw_auto' => 'Draw automatically',
        'draw_auto_hint' => 'Let the draw happen by itself: at a moment you choose, or as soon as everybody is in.',
        'draw_at_label' => 'Draw at this moment',
        'draw_when_label' => 'Or as soon as this many are in',
        'draw_at_set' => 'The draw happens by itself on :when.',
        'draw_when_set' => 'The draw happens by itself once :count people are in.',
        'couples_title' => 'Who may not draw each other?',
        'couples_hint' => 'Tap a name, then who they may not draw, partners for example. Tap again to undo.',
        'couples_pick' => 'Pick a name first',
        'couples_for' => ':name may not draw:',
        'invited' => 'not confirmed yet',
        'interests_title' => 'What do you like?',
        'interests_hint' => 'Tap what fits you. Whoever draws you then has something to go on, even without a wish list.',
        'hints_label' => 'Hints for your Secret Friend',
        'hints_placeholder' => 'Size M, loves chocolate, no candles please...',
        'my_tips_title' => 'Your hints for whoever draws you',
        'reveal_title' => 'Your name is waiting',
        'reveal_tap' => 'Tap the card to see who you are buying for',
        'reveal_front' => 'Who do you have?',
        'their_tips' => 'What :name says about themselves',
        'ideas_title' => 'Ideas within budget',
        'ideas_hint' => 'Search straight away for what suits :name.',
        'ask_title' => 'Ask :name a question anonymously',
        'ask_hint' => 'They see the question, not who asks.',
        'ask_placeholder' => 'What size are you? Coffee or tea?',
        'ask_send' => 'Send anonymously',
        'waiting_answer' => 'No answer yet',
        'inbox_title' => 'Your Secret Friend asks',
        'inbox_hint' => 'Feel free to answer: you give nothing away, and your gift gets better.',
        'answer_placeholder' => 'Your answer',
        'answer_send' => 'Answer',
        'list_views_one' => 'Your Secret Friend has looked at your list once.',
        'list_views_many' => 'Your Secret Friend has looked at your list :count times.',
        'list_views_nudge' => 'There is not much on it yet. Add something and choosing gets easier.',
        'guess_title' => 'Guess who your Secret Friend was',
        'guess_hint' => 'You get one guess. Then you see who it was.',
        'guess_right' => 'Right! :name had you.',
        'guess_wrong' => 'Not quite. It was :name.',
        'guesses_stat' => ':right of :made guessed who had them.',
        'thanks_label' => 'Send a thank-you',
        'thanks_placeholder' => 'Thank you, exactly what I wanted!',
        'thanks_send' => 'Say thanks',
        'mute_link' => 'No more extra emails from this group',
        'unmute_link' => 'You turned the extra emails off. Turn them back on',
        'invite_others' => 'Forgot somebody? Share the link',
        // The start page and the group page, rebuilt 2026-11-12 (owner: "very unclear").
        'hub' => [
            'lead' => 'Also known as Secret Santa. Draw names with family, friends or colleagues: everybody finds out who they are buying for, and nobody sees the rest.',
            'how_title' => 'How it works',
            'step1_title' => 'Start a group',
            'step1_body' => 'Give your group a name. Add a budget and a date now or later.',
            'step2_title' => 'Invite everybody',
            'step2_body' => 'Share one link, or type in names and email addresses yourself. Joining needs no account.',
            'step3_title' => 'Draw the names',
            'step3_body' => 'One click, or automatically at a moment you choose. Everybody turns their card and sees one name.',
            'perks' => 'Free. No account needed. Not even the organiser sees who has whom.',
            'your_groups' => 'Your groups',
            'status_open' => 'Not drawn yet',
            'status_drawn' => 'Drawn',
            'start_another' => 'Start another group',
            // The heading above the form that starts a group (owner, 2026-11-14)
            'new_group' => 'New group',
            'form_title' => 'Start your group',
            'form_hint' => 'Only a name is needed. The rest can wait.',
            'name_placeholder' => 'The Smith family, Christmas 2026',
            'more_options' => 'More options: budget, date, theme, automatic draw',
            'budget_label' => 'Budget per gift (:currency)',
            'draw_at_hint' => 'Leave empty to draw yourself with the button.',
            'next_hint' => 'Next you get the link to invite everybody.',
            'try_title' => 'Try drawing a name',
            'try_done' => 'You see one name. The rest stays shut.',
            'try_slip' => 'Open slip :number',
        ],
        'group' => [
            'list_tips' => 'Your wish list / hints',
            'redraw_short' => 'Redraw',
            'for_you' => 'For you',
            'mine_before' => 'Give hints or attach a wish list, so whoever draws you has something to go on.',
            'step_invite' => 'Invite people',
            'step_members' => 'Who is in (:count)',
            'step_draw' => 'Draw the names',
            'draw_hint' => 'Everybody gets an email and turns their card. You do not see the pairs. Latecomers can still join.',
            'has_tips' => 'hints ready',
            'no_tips' => 'no hints yet',
            'bought' => 'bought',
            'add_title' => 'Or add somebody yourself',
            'add_hint' => 'For people who will not open the link. They are in at once and get an email with their own page.',
            'add_name' => 'Name',
            'add_email' => 'Email address',
            'add_button' => 'Add',
            'added' => ':name is in and got an email.',
            'add_twice' => 'This address is already in this group.',
        ],
        'interest' => [
            'books' => 'Books',
            'cooking' => 'Cooking',
            'coffee' => 'Coffee and tea',
            'drinks' => 'Wine and beer',
            'sweets' => 'Sweets',
            'games' => 'Games',
            'sport' => 'Sport',
            'outdoor' => 'Outdoors',
            'music' => 'Music',
            'film' => 'Films and series',
            'tech' => 'Gadgets',
            'home' => 'Home',
            'garden' => 'Garden',
            'beauty' => 'Beauty',
            'fashion' => 'Fashion',
            'diy' => 'DIY and crafts',
            'pets' => 'Pets',
            'travel' => 'Travel',
        ],
        'mail' => [
            'added_subject' => ':name added you to :title',
            'added_body' => 'You are in :title. Open your page and tap what you like, it takes half a minute, so whoever draws you has something to go on. We email you as soon as the names are drawn.',
            'draw_failed_subject' => 'The draw for :title did not work',
            'draw_failed_body' => 'The automatic draw could not happen. Check the exclusions and draw with the button yourself.',
            'open_group' => 'Open the group',
            'open_mine' => 'Open my page',
            'todo_answer' => 'Your Secret Friend is still waiting for an answer from you.',
            'todo_list' => 'Whoever draws you has nothing to go on yet. Tap what you like, it takes half a minute.',
            'todo_reveal' => 'You have not looked at who you drew yet.',
            'todo_buy' => 'Got your gift? Tick it off once you have it.',
            'progress_subject' => 'How far along is :title?',
            'yearly_subject' => ':title: again this year?',
            'yearly_body' => 'It is almost that time again. Restart your group with the same :count people: one click, and nobody gets who they had last year.',
            'again_subject' => ':title: are you in again?',
            'again_body' => ':name is starting :title again. You are already on the list: one click and you are in.',
            'again_cta' => 'I am in',
            'viewed_subject' => 'Your Secret Friend looked at your list',
            'viewed_body' => 'Somebody is shopping for you. Anything to add or change? Now is the moment.',
            'viewed_body_empty' => 'Somebody is shopping for you, but you have no list or hints yet. Give a few in half a minute.',
            'question_subject' => 'Your Secret Friend has a question',
            'question_body' => 'Whoever drew you asks:',
            'question_cta' => 'Answer anonymously',
            'answer_subject' => ':name answered your question',
            'thanks_subject' => 'A thank-you from :name',
        ],
    ],
    'quiz' => [
        'title' => 'How well do you know them?',
        'intro' => 'Four things. One of them is really on :name list. Pick it.',
        'create' => 'Make a quiz from this list',
        'created' => 'Quiz ready. Send it to anyone.',
        'too_short' => 'You need at least :count things on the list before a quiz is worth playing.',
        'share_first' => 'Share the list first. A quiz shows what is on it.',
        'round' => 'Round :current of :total',
        'submit' => 'See how you did',
        'answered_of' => ':answered of :total answered',
        'score' => 'You got :score out of :total',
        'share' => 'Share your score',
        'played' => ':count people have played',
        'average' => 'Average score :score',
        'owner_note' => 'This is your own list, so you cannot play. That would be cheating.',
        'play_again' => 'You have already played. One go each, otherwise the score means nothing.',
        'intro_own' => 'Share this list as a quiz: four things, one of them really on your list.',
        'share_text' => 'How well do you know me?',
        'own_title' => 'Find out how well your friends know you!',
        'open' => 'Open the quiz',
        'intro_anon' => 'Four things. One of them is really on their list. Pick it.',
        'badge' => 'Quiz',
        'played_one' => '1 person has played',
        'send' => 'Send the quiz',
        'verdict_all' => 'All correct. Well done!',
        'verdict_most' => 'You know them well',
        'verdict_some' => 'There is more to discover',
        'verdict_none' => 'That list is full of surprises',
        'share_hint' => 'Your friends see your score, not what you picked. The link lets them play too.',
        'list_title' => 'Still need a present?',
        'list_body' => 'The list has what they really want.',
    ],
    'preview' => [
        'badge' => 'Preview',
        'note' => 'This has not been published. Nobody else can see it, and search engines are told to ignore it.',
    ],

    /*
    |--------------------------------------------------------------------------
    | The Gift Cove
    |--------------------------------------------------------------------------
    |
    | Each tool gets a sentence saying what it is *for*. "Secret Friend" explains
    | itself; "a list you build for somebody and then hand over" does not, and a
    | tool nobody understands is a tool nobody opens.
    |
    | `_body` answers "what is this"; `_step1..3` answers "how do I do it", and
    | the two are written for different readers — one scanning nine cards, one
    | who has already chosen and needs the button's name. So a step quotes the
    | label that is really on the screen ("press Share", "press People"). Rename
    | a control and the step that names it is now wrong.
    |
    | Three steps, and no fourth line. Caveats were written and removed: this is
    | how to start, not the full behaviour of the tool, and every rule it drops
    | is enforced by the tool itself regardless.
    */
    'gift_cove' => [
        'seo_title' => 'Wish lists, gift lists and Secret Friend',
        'seo_description' => 'Wish lists, lists for somebody else, giving together, Secret Santa, price alerts and gift ideas in one place. Nobody sees who bought what.',
        'title' => 'The Gift Cove',
        'rail_hint' => 'Everything here for buying for somebody else, in one place.',
        'rail_cta' => 'Open the Gift Cove',
        'intro' => 'Everything for buying for other people, and for saying what you would like yourself.',
        'tools' => 'What you can do here',
        'band_together' => 'With other people',
        'band_inspire' => 'Get inspired',
        'search_title' => 'Search and compare',
        'search_body' => 'Find a product across the shops of your country and see who sells it cheapest. On your phone, scan the barcode.',
        'ask_title' => 'Ask other people',
        'ask_body' => 'Describe who you are buying for and let the community suggest something. Every answer comes with real products and a price.',
        'alerts_title' => 'Notifications',
        'alerts_body' => 'Somebody shares a list with you, suggests something, a friend has a birthday coming, a price drops: you hear it here and by mail.',
        'friends_title' => 'My people',
        'friends_body' => 'Everybody you buy for, with their birthdays, so a reminder arrives two weeks before the day.',
        'daily_title' => 'The daily Cove',
        'daily_body' => 'A small hand-picked selection, new every morning. Good for when you are not looking for anything in particular.',
        'guides_title' => 'Buying guides',
        'guides_body' => 'What matters when you choose, by subject, with the products that fit. Read before you buy, not after.',
        'ideas_title' => 'Gift ideas',
        'ideas_body' => 'Ideas by person, occasion and budget, each one ready to save straight onto a list.',
        'surprise_title' => 'Surprise Cove',
        'surprise_body' => 'Something rare rather than something popular, for the person who already has everything.',
        'another_list' => 'Another wish list',

        'manual' => 'How each one works',
        'manual_link' => 'How each one works',
        'manual_intro' => 'Nine tools and the steps for each. Every button named below is a button on the page it sends you to.',
        'manual_back' => 'Back to the Gift Cove',

        'wishlist_title' => 'Share your own wish list',
        'wishlist_body' => 'Save what you would like and share the link. Whoever opens it claims what they are getting, so nothing is bought twice. You never see any of that.',
        'wishlist_step1' => 'Find something you want and press the bookmark on it. The picker asks which list; choose your own.',
        'wishlist_step2' => 'Open the list and press Share. That turns the link on and shows it, ready to send to whoever is asking what you want.',
        'wishlist_step3' => 'They open the link and mark what they are getting. You are never shown that anything has been marked.',

        'giftlist_title' => 'A list for someone else',
        'giftlist_body' => 'Gather ideas for one person. Keep it to yourself, or share it: then you build the list together and everybody claims what they buy, so nothing is bought twice.',
        'giftlist_step1' => 'Press Make a Cove, choose "For someone else" and name the person. This card opens that form already on that setting.',
        'giftlist_step2' => 'Save things to it as you come across them, exactly as you would to any other list.',
        'giftlist_step3' => 'Keep it to yourself, or press Share: then the others can see it and mark what they are getting, so nobody buys the same thing twice.',

        'collab_title' => 'Give together',
        'collab_body' => 'Invite other people onto a gift list so several of you can choose together, or pledge towards one bigger present and let one person buy it.',
        'collab_step1' => 'Press Make a Cove, choose "Together, for someone", and name the person it is for.',
        'collab_step2' => 'Press Share and send the link to each co-giver. Anyone holding it can look and claim; you decide whether they can add things too.',
        'collab_step3' => 'Choose together, and mark what you are getting so two of you never buy the same thing. Under Share you also decide whether names are shown.',

        'handover_title' => 'Hand a list over',
        'handover_body' => 'Started a list for someone before they were here? Give it to them once they join, and it becomes their own wish list.',
        'handover_step1' => 'Open the list and send them the "Ask them what they want" link, so there is an account the list can go to.',
        'handover_step2' => 'Once they have used it, open Share, press Hand over and type the email they signed up with.',
        'handover_step3' => 'Confirm, and the list is theirs: they can share it, and other people can claim from it.',

        'santa_title' => 'Secret Friend',
        'santa_body' => 'One group, one draw, nobody knows who has who. Everyone can attach their own wish list so whoever draws them is not guessing.',
        'santa_step1' => 'Press Start a group and give it a name, roughly what everyone should spend, and the date you are exchanging.',
        'santa_step2' => 'Send the invite link to everyone. They join with a name and an email, no account needed, and can name anyone they should not draw.',
        'santa_step3' => 'Once everybody is in, press Do the draw. Each person gets one email naming one person: theirs.',

        'registry_title' => 'A registry',
        'registry_body' => 'A wish list with an occasion and a date on it, for a wedding, a baby or a new home. Add a delivery address and only people who have claimed something can see it.',
        'registry_step1' => 'Open one of your wish lists, press More and then Settings.',
        'registry_step2' => 'Pick the occasion and the date, and add a delivery address if people should be posting things to you.',
        'registry_step3' => 'Share it as you would any list. It behaves like one: people claim, and you are never told what.',

        'quiz_title' => 'How well do they know you?',
        'quiz_body' => 'Turn your wish list into a quiz: four things, one of them really on it. Share the score, not the answers.',
        'quiz_step1' => 'Open your list and press Share.',
        'quiz_step2' => 'Press More, then Quiz, then "Make a quiz from this list".',
        'quiz_step3' => 'Send the quiz link. Five rounds of four things, one go each.',

        'suggestions_title' => 'Suggestions',
        'suggestions_body' => 'People who know you can put things forward for your list. Nothing appears on it until you say yes.',
        'suggestions_step1' => 'Share your wish list. A suggestion can only come from somebody holding the link.',
        'suggestions_step2' => 'When one arrives it waits at the top of the list, with the name of whoever sent it.',
        'suggestions_step3' => 'Press "Add" and it joins the list, or "No thanks" and it goes. Nothing lands on the list before you decide.',

        'whisperer_title' => 'Find a gift',
        'whisperer_body' => 'Describe a person and get eight ideas, each showing what it has in common with your description. For when you know who it is for and not what to buy.',
        'whisperer_step1' => 'Answer a few short questions about them: who they are, what they are into, what you want to spend, anything to avoid.',
        'whisperer_step2' => 'Eight ideas come back, each showing what it has in common with your description. Ask for something else and what you rejected is never offered again.',
        'whisperer_step3' => 'Save the good ones straight onto a list for that person.',
        'band_own' => 'Your own list',
        'band_someone' => 'A list for somebody',
        'wishlist_cta' => 'Open my wish list',
        'registry_cta' => 'Add an occasion',
        'suggestions_cta' => 'See suggestions',
        'giftlist_cta' => 'Start a list for somebody',
        'split_title' => 'Buy separately for one person',
        'split_body' => 'Share a list about somebody with the other givers. Whoever buys something claims it, so nobody buys the same thing twice.',
        'split_cta' => 'Start coordinating',
        'handover_cta' => 'Hand a list over',
        'build_title' => 'Build a list together',
        'build_body' => 'Turn on "anyone can add" and everybody with the link puts things on it. Adding only: nobody but you can take anything off.',
        'build_cta' => 'Open a list to share',
        'collab_cta' => 'Start giving together',
        'board_title' => 'Talk about a list',
        'board_body' => 'Every shared list has a board beside it, for the givers only. The person the list is for never sees it.',
        'board_cta' => 'Open a shared list',
        'santa_cta' => 'Start a group',
        'quiz_cta' => 'Make a quiz',
        'friends_cta' => 'Open My people',
        'whisperer_cta' => 'Describe somebody',
        'search_cta' => 'Search',
        'ask_cta' => 'Ask',
        'alerts_cta' => 'See my notifications',
        'daily_cta' => 'See today',
        'guides_cta' => 'Read the guides',
        'ideas_cta' => 'Browse ideas',
        'surprise_cta' => 'Surprise me',
    ],

    'wizard' => [
        'optional' => 'optional',
        'kind_hint' => 'This decides what the list can do. It cannot be changed later.',
        'kind_mine_body' => 'What you would like. Share it and people claim what they are getting. You never see what or who.',
        'kind_for_someone_body' => 'Share the list, build it together and see which presents are already being bought.',
        'kind_group_body' => 'One present, bought together. Everybody votes and chips in.',
        'title_placeholder_mine' => 'My birthday, Things I would like…',
        'title_placeholder_for_someone' => 'Ideas for Dad, Anna turns 30…',
        'title_placeholder_group' => 'A present for Sam from all of us…',
        'title_placeholder_santa' => 'Office 2026, Family Christmas…',
        'title_santa' => 'A Secret Friend group',
        'santa_sharing_hint' => 'Once the group exists you get an invite link. Whoever opens it joins with a name and an email, no account needed. When everyone is in, you draw, and each person is emailed one name.',
        'sign_in_and_create_santa' => 'Sign in and start the group',
        // "Ask for ideas", on a list for somebody else (2026-09-26).
        'ask_card_title' => 'Now ask for ideas',
        'ask_card_recipient' => 'Send :name this link. They can say what they like, without seeing this list.',
        'ask_card_send' => 'Send to :name',
        'ask_message_recipient' => 'What would you like? Tell me here:',
        'ask_card_others' => 'Send this list to people who can help. What they suggest waits for you to accept it.',
        'ask_card_share' => 'Share the list',
        'ask_message_others' => 'Any ideas for ":title"? Add them here:',
        'sign_in_hint' => 'Sign in to keep the list. Your answers stay.',
        'sign_in_and_create' => 'Sign in and make the list',
        // The one-step list (2026-09-26): see docs/features/one-step-list.md.
        'one_step_hint' => 'Occasion, sharing and asking for ideas come after, on the list itself.',
        'default_mine' => 'Wish list',
        'default_for_someone' => 'Gifts for :name',
        'default_group' => 'Together for :name',
        'person_placeholder' => 'e.g. Sara',
        'or_santa' => 'Or draw names in a group',
        'not_santa' => 'A list after all',
        'next_title' => 'Your list is ready. Add something below, or set these now:',
        'next_occasion' => 'Pick an occasion',
        'next_share' => 'Share',
        'next_share_others' => 'Share or ask others for ideas',
        'next_ask' => 'Ask :name for ideas',
        'next_dismiss' => 'Later',

        // A Cove without an account: the address is asked in the form itself (2026-11-12).
        'guest_email' => 'Your email address',
        'guest_hint' => 'No account needed. We email you a link to find your Cove again on any device.',
        'guest_create' => 'Make my Cove',
        'guest_link_sent' => 'This address already has an account. We sent you a link: open it and your Cove is finished.',
        'guest_have_account' => 'Already have an account?',
        'email_needed' => 'Enter a valid email address.',
        'name_needed' => 'Enter a name first.',
        'paper_idea_1' => 'Warm socks',
        'paper_idea_2' => 'Cookbook',
        'paper_idea_3' => 'Concert tickets',
    ],

    'reminders' => [
        'birthday_title' => ':name\'s birthday is coming up',
        'birthday_today_title' => 'Today is :name\'s birthday',
        'birthday_today' => 'Today is the day. If something is on the way, now is the moment to send a message too.',
        'exchange_title' => ':title is coming up',
        'list_title' => ':name\'s :occasion is coming up',
        'list_title_mine' => 'Your :occasion is coming up',
        'lead' => ':days days to go. Enough time to sort something out for :name.',
        'list_lead_mine' => ':days days to go. A good moment to check your list is saying what you want it to.',
        'mail_button' => 'Open it',
        'mail_why' => 'You are getting this because you saved this date. You can turn reminders off in your account.',
        'mail_stop' => 'Stop reminder emails',
        'stopped' => 'Reminder emails are off. Reminders still appear in your notifications.',
        'ideas_heading' => 'Three ideas for :name',
        'idea_from' => 'From :price',
        'idea_add' => 'Save for :name',
        'ideas_finder' => 'More ideas in Find a gift',
        'ideas_why' => 'Picked from what you saved about them and their budget, leaving out what you already gave them.',
        'email_toggle' => 'Email me reminders',
        'email_toggle_hint' => 'Birthdays and occasions you saved, a few weeks and a few days before. About two weeks out, with three gift ideas. Off keeps them in your notifications only.',
    ],

    // A saved person's page: gift history and the next step (docs/features/gift-history.md).
    'gift_history' => [
        'next_title' => 'Inspired by their lists',
        'next_hint' => 'Ideas inspired by things people keep on their lists, things that go with them, and more from the same brand or category.',
        'reason_often_together' => 'Often on lists with :after',
        'reason_goes_with' => 'Goes with :after',
        'reason_same_brand' => 'Same brand as :after',
        'reason_same_category' => 'Same kind as :after',
        'from_email' => 'The idea from your reminder',
        'link' => 'All about :name',
    ],

    'alerts' => [
        'watch_restock' => 'Tell me when it is back',
        'watching_price' => 'Watching the price',
        'watching_restock' => 'Waiting for it to come back',
        'stop' => 'Stop watching',
        'created' => 'We will let you know.',
        'removed' => 'No longer watching.',
        'not_available' => 'We cannot watch this one.',
        'mail_subject_drop' => ':title is cheaper',
        'mail_subject_restock' => ':title is back in stock',
        'mail_body_drop' => 'Now :price, down from :was.',
        'mail_body_restock' => 'It is back in stock.',
        'mail_button' => 'See the offers',
        'mail_why' => 'You asked us to watch this product. Stop watching from its page.',
    ],

    'list_watch' => [
        'mail_subject' => 'Price changes on your list',
        'mail_heading' => 'What changed on your list',
        'mail_intro' => 'You asked us to watch the prices on your list. This is what changed since we last looked.',
        'back_heading' => 'Available again',
        'mail_button' => 'Open your list',
        'mail_button_lists' => 'Open your lists',
        'mail_why' => 'This list watches its prices; new lists do unless you switch it off. Switch it off with the Follow button at the top of the list.',
    ],

    'notifications' => [
        'list_item_added_item' => 'Someone added to “:list”: “:item”',
        'list_suggestion_item' => 'Someone suggested for “:list”: “:item”',
        'list_shared' => ':name shared “:list” with you',
        'list_suggestion' => 'A new suggestion for “:list”',
        'list_item_added' => 'Someone added something to “:list”',
        'list_message' => 'A new message on “:list”',
        'list_pledge' => 'Someone chipped in for “:list”',
        'list_claimed' => 'Something on “:list” has been spoken for',
        'list_claimed_item' => 'Spoken for on “:list”: “:item”',
        'title' => 'Notifications',
        'recent' => 'Recent',
        'empty' => 'Nothing yet. We will tell you when something you watch changes.',
        'dropped_to' => 'Now :price, down from :was',
        'list_price_digest' => 'Price changes on this list: :count',
        'search_match_title' => 'New finds for “:term”',
        'search_match' => ':count new products match your search',
        'back_in_stock' => 'Back in stock',
        'watching' => 'What you are watching',
        'watching_empty' => 'You are not watching anything yet.',
        'await_restock' => 'Waiting for stock',
        'until' => 'Under :price',
        'any_drop' => 'Any drop',
        'now' => 'now :price',
    ],

    'my_taste' => [
        'title' => 'My taste',
        'intro' => 'What you like to get. Friends on GiftCoves who look for a gift for you start from this.',
        'privacy' => 'Only your friends on GiftCoves use this, when they look for you. What they spend is up to them.',
        'interests' => 'What are you into?',
        'interests_other' => 'Anything else?',
        'preferences' => 'Which way does your taste go? (up to 3)',
        'age' => 'Your age',
        'avoid' => 'Rather not',
        'avoid_placeholder' => 'e.g. perfume, wool',
        'add' => 'Add',
        'remove' => 'Remove :word',
        'save' => 'Save',
        'saved' => 'Your taste is saved.',
        'saving' => 'Saving…',
        'learn_title' => 'Rather choose than fill in?',
        'keep' => 'Keep in My taste',
        'kept' => 'Kept in My taste.',
        'view' => 'See My taste',
        'keep_failed' => 'That did not work. Try again.',
        'clear' => 'Clear everything',
        'cleared' => 'Your taste is cleared.',
        'swipe_hint' => 'One product at a time: right for what you want, left for what you don\'t. Your taste fills in by itself.',
        'taste_hint' => 'Choose between two things a dozen times. What it shows lands here by itself.',
    ],

    'gift' => [
        'title' => 'Find a gift',
        'seo_description' => 'Describe the person you are buying for and get eight gift ideas, each showing what it has in common with your description.',

        'step_interests' => 'What are they into?',
        'step_interests_me' => 'What are you into?',
        'step_age' => 'How old are they?',
        'step_age_me' => 'How old are you?',
        'step_vibe' => 'Which way does their taste go?',
        'step_vibe_me' => 'Which way does your taste go?',
        'step_budget' => 'What are you spending?',
        'step_avoid' => 'Anything to avoid?',

        'interests' => [
            'cooking' => 'Cooking', 'coffee' => 'Coffee and tea', 'photography' => 'Photography',
            'music' => 'Music', 'gaming' => 'Gaming', 'reading' => 'Reading',
            'fitness' => 'Fitness and the gym', 'outdoors' => 'The outdoors', 'travel' => 'Travel',
            'gardening' => 'Gardening', 'diy' => 'DIY', 'beauty' => 'Beauty',
            'fashion' => 'Fashion and jewellery', 'tech' => 'Tech', 'home' => 'Their home',
            'craft' => 'Making things', 'needlework' => 'Knitting, crochet and sewing', 'film' => 'Film and TV', 'pets' => 'Their pet',
            'wellness' => 'Winding down', 'kids' => 'Toys',
            'art' => 'Drawing and painting', 'cycling' => 'Cycling', 'boardgames' => 'Board games', 'puzzles' => 'Puzzles', 'delicacies' => 'Good food', 'motorcycles' => 'Motorbikes',
            'drinks' => 'Wine and spirits', 'baking' => 'Baking', 'running' => 'Running',
            'yoga' => 'Yoga and meditation', 'cars' => 'Cars', 'science' => 'Science and space',
            'water' => 'Swimming and water sports', 'wintersports' => 'Winter sports', 'football' => 'Football',
            'collecting' => 'Collecting', 'nature' => 'Nature and birds', 'fishing' => 'Fishing',
            'horses' => 'Horses', 'hunting' => 'Hunting', 'gadgets' => 'Gadgets', 'it' => 'Computers and IT',
            'sweets' => 'Sweets and chocolate', 'stationery' => 'Pens and paper', 'pubgames' => 'Darts and card games', 'adult' => 'Erotica', 'perfume' => 'Perfume and fragrance', 'golf' => 'Golf', 'racket' => 'Padel and tennis',
        ],

        'vibes' => [
            'practical' => 'Useful',
            'playful' => 'Fun',
            'beautiful' => 'Beautiful',
        ],

        'preferences' => [
            'practical' => 'Practical',
            'design' => 'Design',
            'modern' => 'Modern',
            'vintage' => 'Vintage',
            'minimal' => 'Understated',
            'colourful' => 'Colourful',
            'natural' => 'Natural',
            'technical' => 'Technical',
            'manual' => 'Manual',
            'powered' => 'Powered',
            'everyday' => 'Everyday',
            'luxurious' => 'Luxurious',
            'classic' => 'Classic',
            'quirky' => 'Quirky',
        ],

        'values' => [
            'sustainable' => 'Sustainable',
            'local' => 'Made nearby',
            'handmade' => 'Handmade',
        ],

        'find' => 'Find gifts',
        'more_questions' => 'Answer more questions',
        'swap' => 'Something else',
        'thumb_up' => 'More like this',
        'thumb_down' => 'Not this, something else',
        'thumb_down_hide' => 'Not this',
        'thumbs_hint' => 'Thumbs up: more like this, and the idea stays. Thumbs down: not this, and another idea takes its place. For one of your people it is remembered for them only: what you turned down never comes back for them, and what you liked brings more of its kind. Everybody’s thumbs together count only once enough different people agree, and nobody ever sees whose they are.',
        'start_over' => 'Start over',
        'open_as_page' => 'Open as a page',
        'personas_hint' => 'Recognise the person? Start from a ready-made Cove.',
        'offline_ideas' => [
            'title' => 'Ideas without a shop',
            'hint' => 'Things other people put on their own lists by hand, like a workshop or a day out. We do not sell them: you buy them yourself, where you like. We read each one before it appears here.',
            'add' => 'Save',
            'added' => 'Saved',
        ],
        'results_title' => 'Eight ideas',
        'no_results' => 'Nothing fit that brief. Try a wider budget or another interest.',
        'chosen_by_others' => 'Chosen by others for someone like them',
        'chosen_by_others_me' => 'Chosen by others with the same interests',
        'budget_any' => 'No limit',
        'budget_up_to' => 'Up to',
        'avoid_placeholder' => 'e.g. alcohol, wool',
        'avoid_hint' => 'We will not show anything matching these words.',
        'add' => 'Add',
        'step' => 'Step :current of :total',
        'back' => 'Back',
        'next' => 'Next',

        // The interests step accepts words of your own as well as the chips.
        'interests_other' => 'Anything else?',
        // Headings over the interests in the wizard (Interest::GROUPS, 2026-11-26).
        'interest_groups' => [
            'food' => 'Food and drink',
            'home' => 'Home',
            'tech' => 'Tech',
            'sport' => 'Sport',
            'outdoors' => 'Outdoors and on the road',
            'culture' => 'Games and culture',
            'creative' => 'Creative',
            'care' => 'Looks and unwinding',
        ],
        'interests_other_placeholder' => 'e.g. cycling, sourdough',
        'interests_max' => 'Up to 8',

        // The fixed age groups, shown as chips; the band is a range of years or 65+.
        'age_band' => ':band years',

        // The results view: what you said, an Adjust button, and the next board.
        'more' => 'Eight more',
        'adjust' => 'Adjust',
        'back_to_ideas' => 'Back to the ideas',
        'summary_for' => 'For :name',
        'summary_budget' => 'Up to :amount',
        'summary_avoid' => 'Not :word',

        'saving_to' => 'Saving a pick puts it on :list.',
        // "Find a gift": one flow. Who first, then three ways, then one page
        // of ideas (docs/features/find-a-gift.md).
        'who_title' => 'Who are you looking for a gift for?',
        'who_people' => 'Your people',
        'who_type' => 'Or say who they are',
        'who_skip' => 'Skip',
        'who_me' => 'For myself',
        'who_me_label' => 'yourself',
        'way_questions_hint_me' => 'What you like doing, your age, your style and your budget. You can skip any of them.',
        'way_taste_hint_me' => 'Not sure what you want? Choose between two products a dozen times, and we work out your taste.',
        'relationships' => [
            'partner' => 'Partner',
            'mother' => 'Mum',
            'father' => 'Dad',
            'grandparent' => 'Grandparent',
            'child' => 'Son or daughter',
            'friend' => 'Friend',
            'colleague' => 'Colleague',
            'sibling' => 'Brother or sister',
            'teacher' => 'Teacher',
            'host' => 'Host',
        ],
        'for_someone' => 'For someone',
        'for_label' => 'For :who',
        'gender_label' => 'Man or woman?',
        'gender_label_me' => 'Are you a man or a woman?',
        'genders' => [
            'male' => 'Man',
            'female' => 'Woman',
            'unsaid' => 'Rather not say',
        ],
        'change' => 'Change',
        'ways_title' => 'How would you like to look?',
        'way_questions' => 'Answer a few questions',
        'way_questions_hint' => 'What they like doing, their age, their style and your budget. You can skip any of them.',
        'way_questions_cta' => 'To the questions',
        'way_taste' => 'Choose between two things',
        'way_taste_hint' => 'Not sure what they like? Choose between two products a dozen times, and we work out their taste.',
        'way_taste_cta' => 'Play This or that',
        'way_swipe' => 'Swipe through gifts',
        'way_swipe_hint' => 'One product at a time. Right puts it on the list, left passes. The longer you swipe, the better it fits. Stop whenever you like.',
        'way_swipe_hint_me' => 'One product at a time. Right puts it on your list, left passes. The longer you swipe, the better it fits. Stop whenever you like.',
        'way_swipe_cta' => 'Start swiping',
        'way_types' => 'Start from a type',
        'way_ask' => 'Ask others',
        'way_ask_hint' => 'Describe who it is for and let other people suggest something. We fill in what we already know; you check it before you ask.',
        'way_ask_cta' => 'Ask your question',
        'ways_ask_title' => 'Or ask somebody',
        'way_search' => 'Already know what you are looking for?',
        'way_search_hint' => 'Search for a product and put it straight on the list for :name. Not in the shops we follow? Then add it yourself.',
        'way_search_failed' => 'The list could not be opened. Please try again.',
        'way_search_hint_none' => 'Search for a product. Save puts it on a list.',
        'way_search_all' => 'All results',
        'way_ask_list' => 'Share the list for :name and let others suggest things',
        'way_ask_list_none' => 'Make a list, share it and let others suggest things',
        'types_pick' => 'Choose a type…',
        'ask_them_title' => 'Ask :name themselves',
        'ask_them_hint' => 'Send :name a link. There they play This or that, suggest gifts themselves, or share their own wish list with "This is me".',
        'ask_them_linked_title' => ':name is on GiftCoves',
        'ask_them_linked_hint' => 'Their own wish lists and what they said themselves are on their page.',
        'ask_them_linked_cta' => 'To :name',
        'ask_them_none_title' => 'Ask the person themselves',
        'ask_them_none_hint' => 'Save who it is for in My people first. They then get their own link to play This or that, suggest gifts themselves or share a wish list.',
        'ask_them_none_cta' => 'To My people',
        'ask_prompt' => 'Nothing that fits?',
        'ask_link' => 'Ask other people',
        'refine' => 'Refine with the questions',

        // This or that: taste discovery by choosing (TasteController). A giver
        // guesses what "they" would pick; the person themselves is "you".
        'swipe' => [
            'title' => 'Swipe through gifts',
            'subtitle' => 'Right puts it on the list, left passes. The longer you swipe, the better it fits.',
            'seo_description' => 'Swipe through gifts one at a time: right onto your list, left to pass. What you choose steers what comes next.',
            'yes' => 'On the list',
            'no' => 'No',
            'yes_button' => 'On the list',
            'no_button' => 'No',
            'stop' => 'Stop',
            'keys_hint' => 'Keys: right arrow puts it on the list, left arrow passes.',
            'swipe_hint' => 'Swipe right to put it on the list, left to pass.',
            'saved_count' => ':count on :list',
            'liked_count' => ':count chosen',
            'loading' => 'Looking',
            'empty' => 'That is all we have for now. New things arrive every day.',
            'sign_in_to_save' => 'Sign in to save them',
            'back' => 'Back to Find a gift',
            'to_list' => 'Go to the list',
            'save_failed' => 'That could not go on the list. Try again.',
            'card_label' => ':title. Right puts it on the list, left passes.',
            'to_my_taste' => 'also to My taste',
            'done_count' => 'You chose :count presents',
            'done_one' => 'You chose 1 present',
            'done_lead' => 'Sign in and they go on your list. You can share it with others after that.',
            'empty_title' => 'You have seen them all',
            'tip_text' => 'Swipe through gifts here:',
        ],
        'taste' => [
            'title' => 'This or that',
            'subtitle' => 'Choose between two things, a dozen times, and we work out what they like and what to spend.',
            'self_subtitle' => 'Choose between two things, a dozen times, and we work out what you like.',
            'seo_description' => 'Not sure what somebody likes? Choose between two gifts a dozen times and get their taste, a budget and ideas that fit.',
            'who_title' => 'Who are you choosing for?',
            'for_someone' => 'Someone else',
            'for_someone_hint' => 'Pick what they would rather get.',
            'for_me' => 'Me',
            'for_me_hint' => 'Pick what you would rather have.',
            'ask_pair_someone' => 'Which would they rather get?',
            'ask_pair_me' => 'Which would you rather have?',
            'pick_label' => 'Choose :title',
            'neither' => 'Neither',
            'skip' => 'No idea',
            'to_go' => ':count more to go',
            'to_go_one' => '1 more to go',
            'done' => 'Show the result',
            'round' => 'Round :current of :total',
            'keys_hint' => 'Keys: left and right arrow to choose, down arrow for neither.',
            'tap_hint' => 'Tap the one you prefer.',
            'stop' => 'Stop',
            'loading' => 'Finding the next ones',
            'empty' => 'There is not enough to choose from in this market yet. Try Find a gift instead.',
            'result_title' => 'What we found',
            'loves' => 'Into :list',
            'loves_me' => 'You are into :list',
            'budget' => 'around :min to :max',
            'not_into' => 'Not really: :list',
            'style' => 'Taste: :list',
            'style_me' => 'Your taste: :list',
            'and' => 'and',
            'thin' => 'That is not much to go on yet. A few more rounds would sharpen it.',
            'nothing' => 'No clear favourite yet. Try again and choose a few more.',
            'ideas_title' => 'Ideas that fit',
            'no_ideas' => 'Nothing fits that yet. Try again, or open Find a gift.',
            'again' => 'Start again',
            'open_finder' => 'Go to Find a gift',
            'save_title' => 'Keep this on a person',
            'save_hint' => 'Next time you pick them in Find a gift, it starts from this. It adds to what you already told us, and if they described their own taste, their answers stay.',
            'save_for' => 'Save for :name',
            'save_new' => 'Someone new',
            'save_new_placeholder' => 'Their name',
            'save' => 'Save',
            'save_sign_in' => 'Sign in to keep this',
            'saved' => 'Saved for :name. Find a gift starts from it next time.',
            'saved_theirs' => 'Saved for :name. They described their own taste, so their answers stay; the budget is updated.',
            'save_failed' => 'That did not save. Please try again.',
            'nothing_to_save' => 'There is nothing to keep yet: choose a few more first.',
            'me_hint' => 'Save the ones you like to your wish list.',
            'self_save' => 'Keep this as what I like',
            'self_saved' => 'Thanks. That is now part of what you like.',
            'self_back' => 'Back to your page',
            'from_finder' => 'Not sure what they are into? Find out by choosing',
            'from_finder_me' => 'Not sure what you are into? Find out by choosing',
            'result_me' => 'This is your taste',
            'result_none' => 'No clear taste yet',
            'your_turn_title' => 'And what would you pick?',
            'your_turn_body' => 'Play it for yourself and pass on your gift profile.',
            'your_turn_cta' => 'Play for myself',
            'let_them_title' => 'Or let them choose themselves',
            'let_them_body' => 'Send them This or that. After playing they can send you their gift profile.',
            'let_them_text' => 'What would you pick? Play This or that and send me your gift profile:',
            'let_them_cta' => 'Send the game',
        ],
        // This or that together (TasteTogetherController): several people play
        // about one person, and the giver sees the combined result, never who
        // chose what. docs/features/taste-together.md
        'together' => [
            'title' => 'What would :name like?',
            'subtitle' => 'Help find out what :name likes: choose between two things a dozen times, picking what :name would rather get.',
            'privacy' => 'No account needed. Your choices are added to everybody else\'s, and the person who sent you this link sees only what you found together, never your name or your own answers.',
            'full' => 'Enough people have already played for :name. Thanks for wanting to help.',
            'recorded' => 'Thanks. Your choices are added to the others, and whoever sent the link sees what you found together.',
            'not_recorded' => 'Thanks for playing. Enough people have already played for :name, so your choices were not added.',
            'opened' => 'The link for :name is ready to send.',
            'stopped' => 'The link is stopped. What was chosen through it stays here.',
            'panel_title' => 'Find out together what :name likes',
            'panel_hint' => 'Send a link to the others. Each of them plays This or that about :name, no account needed. You see how many played and what they found together, never who chose what.',
            'make' => 'Make a link',
            'make_new' => 'Make a new link',
            'stop' => 'Stop the link',
            'share_text' => 'Help me find out what :name would like: choose between two presents a dozen times.',
            'players_none' => 'Nobody has played yet.',
            'players_one' => 'One person played.',
            'players_many' => ':count people played.',
            'full_note' => 'The link takes :max people. It is full now.',
            'stopped_note' => 'The link is stopped. The answers already given are still here.',
            'result' => 'What they found together',
            'nothing' => 'No clear favourite yet.',
            'apply' => 'Add this to :name',
            'apply_hint' => 'It adds to what you already know about :name. If :name described their own taste, their answers stay.',
            'applied' => 'Added to :name. Adding again brings in newer answers.',
        ],

        // "My gift profile" (GiftProfileCardController): a card about yourself
        // with a link that opens Find a gift filled in.
        // docs/features/gift-profile-card.md
        'card' => [
            'title_anonymous' => 'A gift profile',
            'title_named' => ':name\'s gift profile',
            'prefilled' => 'The questions below are filled in from this card. See ideas straight away, or change an answer first.',
            'see_ideas' => 'See ideas',
            'make_own' => 'Make your own card',
            'remove' => 'Remove this card',
            'make_title' => 'Share your gift profile',
            'make_hint' => 'Make a card with a link for whoever buys for you. It opens Find a gift with your taste filled in. It shows no name unless you type one, and you can remove it any time.',
            'name_label' => 'Your name on the card (optional)',
            'name_placeholder' => 'Your first name (optional)',
            'make' => 'Make my card',
            'made' => 'Your card: :summary. Send the link to whoever buys for you.',
            'share_text' => 'My gift profile: :summary.',
            'make_lead' => 'Make a card with a link for whoever is looking for a present for you. They see what suits you straight away.',
            'made_title' => 'Your card is ready',
        ],
    ],

    /*
     * The search box explains itself somewhere it can be linked to.
     *
     * Every line here is a claim about behaviour that exists in the code — the
     * "not found is normal" line in particular is the designed limitation from
     * docs/features/barcode-scanner.md, and softening it would turn a working
     * feature into one that looks broken.
     */
    /*
     * Ask others.
     *
     * The copy has one hard job: to be honest that a post is read before it
     * appears, without making that sound like suspicion of the person who wrote
     * it. "We read every post before it goes up" is a promise about the board
     * being worth reading, not an accusation — and saying nothing at all is
     * worse, because then the feature simply looks broken for ten minutes.
     */
    'ask' => [
        'seo_title' => 'Ask others what to buy',
        'seo_description' => 'Stuck for a gift? Describe who it is for and let other people suggest something. Every answer comes with real products and a price.',
        'seo_question' => 'Gift ideas for: :title. Real suggestions from other people, with the products and prices to go with them.',

        'title' => 'Ask others',
        'intro' => 'Need inspiration? Describe who you are buying for and let the GiftCoves community suggest something. Answers come with actual products, not just advice.',

        // Filled in from Find a gift or a list page (AskPrefill), and sent to
        // your people once published (QuestionToPeople).
        'invite' => 'Stuck on a present? Describe who it is for and let other people suggest something.',
        'prefill_title' => 'Gift ideas for :who?',
        'prefill_who' => [
            'partner' => 'my partner',
            'mother' => 'my mum',
            'father' => 'my dad',
            'grandparent' => 'my grandparent',
            'child' => 'my son or daughter',
            'friend' => 'a friend',
            'colleague' => 'a colleague',
            'sibling' => 'my brother or sister',
            'teacher' => 'a teacher',
            'host' => 'my hosts',
        ],
        'from_list' => 'For your list “:list”',
        'from_list_hint' => 'Only you see which list this is. Ideas in the answers get a button that saves them straight onto it.',
        'save_into' => 'Ideas you save from the answers go on “:list”.',
        'back_to_list' => 'Back to the list',
        'people' => [
            'notice' => ':name asks: “:question”',
            'notice_body' => 'Have an idea? Your answer helps.',
            'mail_heading' => ':name is looking for a gift idea',
            'mail_body' => ':name asked this on GiftCoves. You know :name, so your idea may be the best one.',
            'mail_button' => 'See the question',
            'mail_why' => 'You get this because :name is one of your people on GiftCoves.',
            'mail_stop' => 'Stop these emails',
            'stopped' => 'Emails about your people’s questions are off. They still appear in your notifications.',
            'setting_ask' => 'Send my questions to my people',
            'setting_ask_hint' => 'When a question you asked in Ask others is on the board, your friends on GiftCoves get a notification, and an email if they want one. Never more than one a day from you. Off: your questions are only on the board.',
            'setting_receive' => 'Show me my people’s questions',
            'setting_receive_hint' => 'When one of your friends on GiftCoves asks what to buy someone, you see it here. At most one a day per friend.',
            'setting_email' => 'Also by email',
            'form_note' => 'Also sent to your people',
            'form_note_hint' => 'Once it is on the board, your friends on GiftCoves get a notification. You can switch this off in',
        ],
        // Who you ask (2026-09-27): the board, or only your people.
        // See docs/features/ask-others.md, "Ask the community or ask your people".
        'audience' => [
            'legend' => 'Who are you asking?',
            'public' => 'The GiftCoves community',
            'public_hint' => 'Everyone, on the public board. We read your question first.',
            'people' => 'Your people on GiftCoves',
            'people_hint' => 'Only your friends on GiftCoves, and whoever you send the link to.',
            'people_info' => 'Your friends on GiftCoves get a notification straight away. After asking you get the link to send to anyone you like. The question is not on the board and not in search engines.',
            'no_friends' => 'You have no friends on GiftCoves yet. After asking you get a link to send to anyone you like.',
        ],
        'people_only' => [
            'badge' => 'Only for your people',
            'badge_hint' => 'This question is not on the public board and not in search engines. The friends of whoever asked it, and anyone with the link, can read and answer it.',
            'asked' => 'Your question is ready. Your friends on GiftCoves get a notification; send the link to anyone else you want to ask.',
            'description' => 'A question asking for gift ideas, only for the people of whoever asked it.',
            'share_hint' => 'Anyone with this link can read your question, and answer it after signing in.',
            'from_friends' => 'From your people',
            'from_friends_hint' => 'Questions your friends asked only their people. They are not on the board.',
        ],
        'share' => 'Share',
        'share_heading' => 'Send your question',
        'share_text' => 'Can you help me choose? “:question”',
        'all' => 'All questions',
        'more_about_them' => 'Say a bit more about them (optional)',
        'more_hint' => 'None of this is required. It just tends to get better answers.',
        'occasion_label' => 'Occasion',
        'occasion_placeholder' => 'Birthday, retirement…',
        'age_label' => 'Roughly how old',
        'age_placeholder' => '30s',
        'ask_cta' => 'Ask a question',
        'question_label' => 'Your question',
        'question_placeholder' => 'My sister is turning 30 and already owns everything',
        'detail_label' => 'Anything else that helps',
        'detail_placeholder' => 'What they are into, what you have already ruled out, how well you know them.',
        'budget_label' => 'Up to',
        'budget_hint' => 'Optional. Answers tend to be better with a number to aim at.',
        'submit' => 'Ask',
        'cancel' => 'Cancel',

        'sign_in_to_ask' => 'Sign in to ask a question or answer one.',

        // Said at the moment of posting, so nobody watches for a question that
        // is not going to appear yet.
        'submitted' => 'Thanks — we read every question before it goes up. Yours will appear shortly.',
        'answer_submitted' => 'Thanks — we read every answer before it goes up.',

        'mine_heading' => 'Your questions',
        'pending_notice' => 'We are reading this one. It is not on the board yet.',
        'rejected_notice' => 'We could not put this one on the board.',

        'empty' => 'Nobody has asked anything yet.',
        'empty_hint' => 'Be the first. Somebody usually knows.',

        'answers' => ':count answers',
        'one_answer' => '1 answer',
        'no_answers' => 'No answers yet',
        'asked_by' => 'Asked by :name',
        'budget_up_to' => 'Up to :amount',

        'answer_heading' => 'Answer this',
        'answer_placeholder' => 'What would you get them, and why?',
        'answer_submit' => 'Post my answer',
        'answers_heading' => 'Answers',
        'be_first' => 'No answers yet. Yours would be the first.',

        // The picker inside the answer form. Products come from our own
        // catalogue rather than a pasted link — see docs/features/ask-others.md.
        'picks_heading' => 'Suggest something specific',
        'picks_hint' => 'Add up to :count things from the shops we cover. An answer with a product in it is worth ten without one.',
        'picks_search' => 'Search for a product',
        'picks_add' => 'Add',
        'picks_added' => 'Added',
        'picks_full' => 'That is as many as one answer can carry.',
        'picks_none_found' => 'Nothing matched that.',

        'status' => [
            'pending' => 'Being read',
            'published' => 'On the board',
            'rejected' => 'Not published',
        ],
    ],

    'invitations' => [
        'mail_subject' => ':name would like your help choosing a gift',
        'mail_heading' => 'Help choose a present',
        'mail_intro' => ':name has asked you to help choose something, on a list called ":list".',
        'mail_intro_for' => ':name has asked you to help choose something for :person.',
        // Says what happens next, because "you have been invited" on its own
        // does not tell somebody whether they need an account.
        'mail_what' => 'Open the link below and sign in with this address. You will be able to see the list and add ideas to it.',
        'mail_button' => 'See the list',
        'mail_expiry' => 'The link works for two weeks.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feedback
    |--------------------------------------------------------------------------
    |
    | Every quality problem this catalogue has is visible to a visitor long
    | before it is visible to us. These are the words on the only page where
    | they can say so.
    |
    | The address hint is written next to the field rather than left to the
    | privacy policy, because "what will you do with this" is the question being
    | asked at the moment the cursor is in the box.
    |
    */
    'feedback' => [
        'message_label' => 'Your message',
        'message_placeholder' => 'What is going wrong, what is missing, what would you do differently? Or just tell us what you like about GiftCoves :D',
        'email_label' => 'Your email (optional)',
        'email_placeholder' => 'you@example.com',
        'email_hint' => 'Only so we can reply to this. Nothing else is ever sent to it.',
        'submit' => 'Send',
        'sending' => 'Sending…',
        'thanks' => 'Thank you — this has arrived and somebody will read it.',
    ],

    /*
     * What this market searches for, as a page.
     *
     * Replaced the related-search chips under every result set, which were
     * removed for cost on 2026-09-05. Linked from the footer of every page.
     */
    'popular_searches' => [
        'title' => 'What people search for',
        'empty' => 'Nothing to show yet — this market has not been searched enough for a pattern to be worth printing.',
        'empty_link' => 'Try a search',
        'seo_title' => 'What people search for',
        'seo_description' => 'The most-run searches on this site over the last three months, each linking to its results.',
        'popular_heading' => 'Most searched',
        'trending_heading' => 'Rising fastest',
        'trending_intro' => 'Searched more this week than their own recent average, not simply searched most.',
        'latest_heading' => 'Searched recently',
        'latest_intro' => 'Established searches that came round again in the last few days.',
        'movement_up' => 'Higher than the period before',
        'movement_down' => 'Lower than the period before',
        'movement_new' => 'New in this period',
        'movement_same' => 'Unchanged',
        'period_empty' => 'Nothing yet.',
    ],

    'search_help' => [
        'seo_title' => 'How to search: words, barcodes and Amazon links',
        'seo_description' => 'What the search box understands — product names, brands, barcodes and pasted Amazon links — and how to narrow results down to the offer you want.',
        'title' => 'Searching and scanning',
        'intro' => 'What the search box understands, how to narrow a set of results, and what happens when you point a camera at a barcode.',
        'link' => 'What can I search for?',
        /*
         * The footer's own label. `link` is a question — it works beside a
         * search box that has just disappointed somebody, and reads oddly in a
         * row of nouns at the bottom of every page.
         */
        'footer_link' => 'Search tips',

        'searching_heading' => 'What you can search for',
        'searching_intro' => 'One box, four kinds of input. It looks like an ordinary search field and it accepts rather more than one.',
        'what_words_term' => 'Words',
        'what_words' => 'Product names, brands, categories, and words from a shop’s own description. A word in the title counts for more than the same word in a description, so the closest names come first.',
        'what_typos_term' => 'Typos',
        'what_typos' => 'Spelling is forgiven. "blutooth koptelefon" finds Bluetooth headphones — the match is made word by word, so one wrong letter does not cost you the rest of the query.',
        'what_accents_term' => 'Accents',
        'what_accents' => 'Optional in both directions. "creme" finds "crème" and the other way round, in every language we carry.',
        'what_language_term' => 'Language',
        'what_language' => 'Each market searches in its own language, plurals and word endings included. Searching in the language of the shops you are looking at gives the best results.',
        'what_barcode_term' => 'A barcode',
        'what_barcode' => 'Type or paste the digits under the bars — 8 to 14 of them — and you land on the product itself rather than on a list. It is the same lookup the camera does.',
        'what_amazon_term' => 'An Amazon link',
        'what_amazon' => 'Paste the address of an Amazon product page and we read the product name out of the link itself to search for it here. We never open the link, and a shortened amzn.to address has nothing in it to read — paste the full one.',

        'narrowing_heading' => 'Narrowing a set of results',
        'narrowing_intro' => 'The filters sit above the results. Everything you set stays in the address, so a filtered search is a link you can send or bookmark.',
        'narrow_price_term' => 'Price',
        'narrow_price' => 'A floor, a ceiling, or both. Prices are always the ones that apply in your market.',
        'narrow_brand_term' => 'Brand and shop',
        'narrow_brand' => 'Pick one or several of either. Brands are matched by identity rather than by spelling, so "Audio-Technica" and "Audio Technica" are one brand and not two.',
        'narrow_stock_term' => 'In stock',
        'narrow_stock' => 'On by default. Turn it off to include things no shop can send you today.',
        'narrow_sort_term' => 'Sorting',
        'narrow_sort' => 'Best match, price up or down, biggest discount, or newest. There is also a by-shop view, which groups the same results under the shops selling them.',
        'narrow_terms_term' => 'The words above the results',
        'narrow_terms' => 'Words read off the products in front of you. Each one adds itself to what you typed rather than replacing it, so the search narrows and cannot dead-end.',

        'scanning_heading' => 'Scanning a barcode',
        'scanning_intro' => 'Point your phone at the barcode on a box in a shop and find out whether it is cheaper somewhere else, while you are still standing there.',
        'scan_where_term' => 'Where to start',
        'scan_where' => 'The camera button in the search field, on the search page. There is a page of its own as well, if you would rather keep a shortcut to it.',
        'scan_privacy_term' => 'The camera image never leaves your phone',
        'scan_privacy' => 'The barcode is read on the device itself and only the digits are sent to us. No picture is uploaded, stored or logged. The camera needs a secure connection and your permission, and it stays off until you press the button.',
        'scan_devices_term' => 'Which phones can do it',
        'scan_devices' => 'Chrome on Android reads barcodes itself. On iPhone, and in Safari and Firefox, a reader is downloaded when you open the scanner — the first scan takes a moment longer and the ones after it do not.',
        'scan_misses_term' => 'Finding nothing is normal',
        'scan_misses' => 'Only products identified by their barcode can be matched, and not every shop publishes one. We check our own catalogue first and then ask bol directly. Nothing found means we do not carry that item yet — not that it does not exist.',
        'scan_misread_term' => 'Misreads',
        'scan_misread' => 'Every barcode carries a check digit, and a code that fails it is thrown away rather than looked up: one wrong digit is a different real product, not a near miss. If nothing happens, keep the camera on it.',
        'scan_manual_term' => 'When the camera will not read it',
        'scan_manual' => 'Curved, creased and shrink-wrapped barcodes are genuinely hard, and shop lighting does not help. Type the digits in instead — that always works.',

        'go_search' => 'Go to search',
        'go_scan' => 'Open the scanner',
    ],

    'scan' => [
        'title' => 'Scan a barcode',
        'subtitle' => 'Standing in a shop? Scan it and see what it costs everywhere else.',
        'seo_description' => 'Scan a product barcode and see what every shop that stocks it is asking.',
        'start' => 'Open the camera',
        'stop' => 'Stop',
        'manual_placeholder' => 'Or type the barcode',
        'look_up' => 'Look up',
        'close' => 'Close',
        'shops' => 'at :count shops',
        'preparing' => 'Getting ready…',
        'unsupported' => 'The scanner could not start. Type the number below instead, it is on the label under the bars.',
        'no_camera' => 'No camera available, or permission was declined. Type the number below instead.',
        'invalid' => 'That is not a valid barcode. Check the digits under the bars.',
        'not_found' => 'We do not have that one yet.',
        'search_instead' => 'Search for it anyway',
    ],

    'surprise' => [
        'title' => 'Things you did not know existed',
        'subtitle' => 'Rare, in stock, and sold by almost nobody.',
        'seo_description' => 'Unusual products you will not find on a bestseller list, scored for how rare they are and checked for whether they are worth seeing.',
        'reroll' => 'Show me more',
        'empty' => 'Nothing scored yet. Come back after the next catalogue run.',

        // Shown only when no offer carries a description worth printing. The
        // maker's name is the least we can say about an object, and it is more
        // than an empty gap under the title.
        'by_brand' => 'By :brand',
    ],

    /*
     * Gift personas: the Coves that are about a person rather than a day.
     *
     * Same machinery as the Daily Cove, different question. The daily column is
     * a stream you catch up with; these are a shelf you browse, and "who am I
     * shopping for" is the question most visitors actually arrive with.
     */
    'gift_ideas' => [
        // The directory of gift landing pages per person (2026-11-24): /gift-ideas/for.
        'for_whom_title' => 'Gift ideas by person',
        'for_whom_description' => 'For mum, dad, your partner, a colleague or the host: ideas per person, then per interest, from cooking to gaming.',
        'for_whom_intro' => 'Pick who it is for, then what they like doing. Each page shows what suits that pair, with prices from the shops we compare.',
        'for_whom_link' => 'By person and interest',

        /*
         * A persona's listing title, which its theme_title cannot be.
         *
         * "The one who reads" is a good heading and an unsearchable
         * listing: it holds no word anybody types. The query is "gift for
         * someone who reads" and this page is exactly that answer, so the
         * H1 keeps the editorial title and the listing gets this one.
         * GiftIdeasController falls back to the bare theme_title when the
         * two together would run past what a listing shows.
         */
        'persona_seo_title' => 'Gift ideas for :persona',

        /*
         * The placeholder title a drafted persona wears.
         *
         * `PlanDrafter` writes one per interest the gift wizard knows about,
         * so a market's persona shelf can be filled with shortlists to react
         * to rather than a blank table. It is deliberately dull: the interest
         * leads so that a label like "DIY" or "The outdoors" keeps its own
         * capitalisation, and no adjective has to agree with a noun in four
         * languages. A person renames it before approving.
         */
        'draft_title' => ':interest — gift ideas',

        'title' => 'Gift ideas, by person',
        'description' => 'Presents chosen around a person rather than a date — the herbalist, the dad who has everything, the friend who reads.',
        'empty' => 'Nothing here yet. These are written one at a time, and the first is on its way.',
        'finds_title' => 'What to get them',
        'find_count' => ':count ideas',

        // Budget tabs on a persona page, and the has-everything persona
        // (docs/features/persona-budgets.md, has-everything.md). The two
        // has_everything titles are placeholders a drafted persona wears
        // until a person renames it.
        // The two rows of the gift-ideas shelf (2026-09-28).
        'personas_heading' => 'By kind of person',
        'occasions_heading' => 'By occasion',
        'budgets_title' => 'By budget',
        'budgets_hint' => 'More ideas for this person, chosen by the site around each amount. The products above were picked by hand; these are not, and they change as the shops do.',
        'top_title' => 'This week\'s top 10',
        'top_hint' => 'What is most bought and wanted in this theme right now: the shops\' bestseller charts and how many wish lists on this site hold it. Worked out again every Monday, not picked by hand.',
        'top_updated' => 'Updated :date',
        'budget_around' => 'Around :price',
        'has_everything_chip' => 'Has everything',
        'has_everything_title' => 'Someone who has everything',
        'has_everything_title_for' => ':Recipient, who has everything',
        'more_people' => 'For someone else',
        'more_occasions' => 'For another occasion',
    ],

    /*
     * Gift landing pages: /gift-ideas/for/{recipient}/{interest}.
     *
     * Built from the brief in the URL, never written by a model. A heading
     * is `heading` with the pieces below filled in, so each recipient says
     * what comes between it and the interest (`who`), which is how Dutch and
     * French get their agreement right. GiftLandingCopy measures the listing
     * title after it is filled in and falls back to `title_short`, then to
     * `title_bare`, so a long pair still fits the 48 characters a listing
     * shows. `slug` is the URL word; change one and the old address stops
     * resolving, so treat them as permanent. See
     * docs/features/gift-landing-pages.md.
     */
    'gift_landing' => [
        // The row of person pages on /gift-ideas (back since 2026-11-24).
        'by_recipient' => 'Ideas by who it is for',
        'heading' => 'Gift ideas for :recipient :who :interest',
        'title_short' => 'Gifts for :recipient :who :interest',
        'title_bare' => ':Recipient :who :interest',
        'heading_recipient' => 'Gift ideas for :recipient',
        'intro' => 'Ideas for :recipient :who :interest, picked from the shops we compare. What our editors and people\'s own lists say suits them comes first, and every price is checked daily.',
        'intro_recipient' => 'Ideas for :recipient, grouped by what they love and picked from the shops we compare. Every price is checked daily.',
        'seo_description' => 'Gift ideas for :recipient :who :interest: :count products from the shops we compare, with every price checked daily.',
        'seo_description_recipient' => 'Gift ideas for :recipient, by what they love: :count products from the shops we compare, with every price checked daily.',
        'search_all' => 'Search everything tagged for them',
        'more_for' => 'More for :recipient',
        'same_interest' => 'Also for someone who loves :interest',
        'budget' => 'Budget',
        'budget_any' => 'Any',
        'budget_under' => 'Under :max',
        'budget_between' => ':min to :max',
        'budget_over' => 'Over :min',
        'finder_title' => 'Know more about them?',
        'finder_body' => 'Find a gift asks a few more questions: their age, their style, what to avoid.',
        'finder_link' => 'Open Find a gift',
        'recipients' => [
            'partner' => ['slug' => 'partner', 'name' => 'your partner', 'who' => 'who loves'],
            'mother' => ['slug' => 'mum', 'name' => 'mum', 'who' => 'who loves'],
            'father' => ['slug' => 'dad', 'name' => 'dad', 'who' => 'who loves'],
            'grandparent' => ['slug' => 'grandparent', 'name' => 'a grandparent', 'who' => 'who loves'],
            'child' => ['slug' => 'son-or-daughter', 'name' => 'your child', 'who' => 'who loves'],
            'friend' => ['slug' => 'friend', 'name' => 'a friend', 'who' => 'who loves'],
            'colleague' => ['slug' => 'colleague', 'name' => 'a colleague', 'who' => 'who loves'],
            'sibling' => ['slug' => 'brother-or-sister', 'name' => 'your brother or sister', 'who' => 'who loves'],
            'teacher' => ['slug' => 'teacher', 'name' => 'a teacher', 'who' => 'who loves'],
            'host' => ['slug' => 'host', 'name' => 'your host', 'who' => 'who loves'],
        ],
        'interests' => [
            'cooking' => ['slug' => 'cooking', 'name' => 'cooking'],
            'coffee' => ['slug' => 'coffee', 'name' => 'coffee'],
            'photography' => ['slug' => 'photography', 'name' => 'photography'],
            'music' => ['slug' => 'music', 'name' => 'music'],
            'gaming' => ['slug' => 'gaming', 'name' => 'gaming'],
            'reading' => ['slug' => 'reading', 'name' => 'reading'],
            'fitness' => ['slug' => 'fitness', 'name' => 'fitness'],
            'outdoors' => ['slug' => 'outdoors', 'name' => 'the outdoors'],
            'travel' => ['slug' => 'travel', 'name' => 'travel'],
            'gardening' => ['slug' => 'gardening', 'name' => 'gardening'],
            'diy' => ['slug' => 'diy', 'name' => 'DIY'],
            'beauty' => ['slug' => 'beauty', 'name' => 'beauty'],
            'fashion' => ['slug' => 'fashion', 'name' => 'fashion'],
            'tech' => ['slug' => 'tech', 'name' => 'tech'],
            'home' => ['slug' => 'interiors', 'name' => 'interiors'],
            'craft' => ['slug' => 'crafts', 'name' => 'crafts'],
            'film' => ['slug' => 'films', 'name' => 'films'],
            'pets' => ['slug' => 'pets', 'name' => 'pets'],
            'wellness' => ['slug' => 'relaxing', 'name' => 'relaxing'],
            'kids' => ['slug' => 'kids', 'name' => 'kids'],
            'art' => ['slug' => 'art', 'name' => 'art'],
            'cycling' => ['slug' => 'cycling', 'name' => 'cycling'],
            'boardgames' => ['slug' => 'board-games', 'name' => 'board games'],
            'puzzles' => ['slug' => 'puzzles', 'name' => 'puzzles'],
            'delicacies' => ['slug' => 'good-food', 'name' => 'good food'],
            'motorcycles' => ['slug' => 'motorbikes', 'name' => 'motorbikes'],
            'needlework' => ['slug' => 'knitting-and-sewing', 'name' => 'knitting and sewing'],
            'drinks' => ['slug' => 'wine', 'name' => 'wine'],
            'baking' => ['slug' => 'baking', 'name' => 'baking'],
            'running' => ['slug' => 'running', 'name' => 'running'],
            'yoga' => ['slug' => 'yoga', 'name' => 'yoga'],
            'cars' => ['slug' => 'cars', 'name' => 'cars'],
            'science' => ['slug' => 'science', 'name' => 'science'],
            'water' => ['slug' => 'water-sports', 'name' => 'water sports'],
            'wintersports' => ['slug' => 'winter-sports', 'name' => 'winter sports'],
            'football' => ['slug' => 'football', 'name' => 'football'],
            'collecting' => ['slug' => 'collecting', 'name' => 'collecting'],
            'nature' => ['slug' => 'nature', 'name' => 'nature'],
            'fishing' => ['slug' => 'fishing', 'name' => 'fishing'],
            'horses' => ['slug' => 'horses', 'name' => 'horses'],
            'hunting' => ['slug' => 'hunting', 'name' => 'hunting'],
            'gadgets' => ['slug' => 'gadgets', 'name' => 'gadgets'],
            'it' => ['slug' => 'computers', 'name' => 'computers'],
            'sweets' => ['slug' => 'chocolate', 'name' => 'chocolate'],
            'stationery' => ['slug' => 'stationery', 'name' => 'pens and paper'],
            'pubgames' => ['slug' => 'darts-and-cards', 'name' => 'darts and cards'],
            'adult' => ['slug' => 'erotica', 'name' => 'erotica'],
            'perfume' => ['slug' => 'perfume', 'name' => 'perfume'],
            'golf' => ['slug' => 'golf', 'name' => 'golf'],
            'racket' => ['slug' => 'padel-and-tennis', 'name' => 'padel and tennis'],
        ],
    ],

    'daily_archive' => [
        'title' => 'Every Cove of the day',
        'seo_title' => 'Every Cove of the day, the archive',
        'seo_description' => 'The Cove of the day archive: a theme every day with gift ideas and prices from several shops, newest first.',
        'empty' => 'No Cove of the day has been published yet.',
        'newer' => 'Newer',
        'older' => 'Older',
        'pages' => 'Pages',
    ],

    'daily' => [
        // The two reaction buttons, drawn as thumbs: their names for a screen reader and a tooltip.
        'react_up' => 'I like this',
        'react_down' => 'Not for me',
        'title' => 'The Daily Cove',
        'seo_title' => ':theme — gift tips',
        // With the edition's search phrase in front, when it has one (2026-11-24): "Fietsaccessoires als cadeau: Sur deux roues".
        'seo_title_keyphrase' => ':keyphrase: :theme',
        'seo_description' => 'A handful of things you did not know existed, and a buying guide built from what people actually searched for.',
        // Amazon's products on a day our catalogue could not fill (2026-11-25).
        'amazon_title' => 'Also on Amazon',
        'guide_title' => "Today's guide",
        'guide_why' => 'Written because :count searches here asked for it.',

        // The no-AI theme rotation, indexed by day of year modulo 7. Dated
        // rather than random so a rebuild of the same day is identical.
        // Days worth building an edition around. A blurb is optional; a missing
        // one renders as no blurb rather than as a dotted key.
        'observances' => [
            // January.
            'new_year' => ['title' => 'New Year’s Day', 'blurb' => 'The first day of the year, and the objects people buy when they mean it.'],
            'sleep' => ['title' => 'Festival of Sleep Day', 'blurb' => 'A real day, invented for exactly this time of January.'],
            'three_kings' => ['title' => 'Día de Reyes', 'blurb' => 'The night the presents actually arrive.'],
            'houseplants' => ['title' => 'Houseplant Appreciation Day', 'blurb' => 'The tree is out; something has to fill the corner.'],
            'pet_style' => ['title' => 'Dress Up Your Pet Day', 'blurb' => 'They will forgive you. Probably.'],
            'hats' => ['title' => 'National Hat Day', 'blurb' => 'Mid-January, which is the only argument this day needs.'],
            'hot_tea' => ['title' => 'Hot Tea Day', 'blurb' => 'Everything between the kettle and the cup.'],
            'popcorn' => ['title' => 'Popcorn Day', 'blurb' => 'And the rest of the apparatus of staying in.'],
            'cheese' => ['title' => 'Cheese Lovers Day', 'blurb' => 'The boards, the knives, the slightly excessive fondue set.'],
            'hugs' => ['title' => 'Throws, scented candles and soft toys', 'blurb' => 'It is International Hug Day, so today is about things you want to touch.'],
            'pie' => ['title' => 'National Pie Day', 'blurb' => 'Tins, dishes and the one gadget that actually helps.'],
            'burns_night' => ['title' => 'Burns Night', 'blurb' => 'Glassware, mostly.'],
            'lego_day' => ['title' => 'International LEGO Day', 'blurb' => 'The patent was filed today in 1958. Everything since is decoration.'],
            'puzzles' => ['title' => 'National Puzzle Day', 'blurb' => 'The right week of the year for a thousand pieces.'],
            'blue_monday' => ['title' => 'Blue Monday', 'blurb' => 'Supposedly the bleakest day of the year. The science is nonsense; the lamps still work.'],

            // February.
            'pizza' => ['title' => 'National Pizza Day', 'blurb' => 'World Pizza Day. The kit is more interesting than you would think.'],
            'science' => ['title' => 'Women and Girls in Science Day', 'blurb' => 'Things that let you look closer.'],
            'radio' => ['title' => 'World Radio Day', 'blurb' => 'Everything that plays sound at you without being asked.'],
            'valentines' => ['title' => "Valentine's Day", 'blurb' => 'Held to a higher standard than a garage bouquet.'],
            'kindness' => ['title' => 'Random Acts of Kindness Day', 'blurb' => 'Small things, sent to someone who is not expecting them.'],
            'wine' => ['title' => 'Drink Wine Day', 'blurb' => 'The glassware and the gadgets, not the bottle.'],
            'love_your_pet' => ['title' => 'Love Your Pet Day', 'blurb' => 'They will accept the tribute.'],
            'cocktails' => ['title' => 'National Margarita Day', 'blurb' => 'The equipment holds up all year.'],
            'pokemon' => ['title' => 'Pokémon Day', 'blurb' => 'Thirty years and still going.'],

            // March.
            'wildlife' => ['title' => 'World Wildlife Day', 'blurb' => 'World Wildlife Day, things for looking closely at animals that have not agreed to it.'],
            'womens_day' => ['title' => "International Women's Day", 'blurb' => 'Tools, not trinkets.'],
            'mario_day' => ['title' => 'MAR10 Day', 'blurb' => 'Written down, the date says his name.'],
            'pi_day' => ['title' => 'Pi Day', 'blurb' => '3.14, so: round things you bake in.'],
            'happiness' => ['title' => 'International Day of Happiness', 'blurb' => 'International Day of Happiness, taken literally.'],
            'poetry' => ['title' => 'World Poetry Day', 'blurb' => 'Pens, paper and somewhere to put the results.'],
            'water' => ['title' => 'World Water Day', 'blurb' => 'Bottles, filters and one large barrel.'],
            'tolkien' => ['title' => 'Tolkien Reading Day', 'blurb' => 'The day the Ring went into the fire.'],
            'pencils' => ['title' => 'National Pencil Day', 'blurb' => 'The patent is from today in 1858.'],
            'backup' => ['title' => 'World Backup Day', 'blurb' => 'The day before April Fools, which is not an accident.'],

            // April.
            'april_fools' => ['title' => "April Fools' Day", 'blurb' => 'Genuinely useful things that look like a joke.'],
            'childrens_books' => ['title' => "International Children's Book Day", 'blurb' => "Andersen's birthday, and the lamp to read them by."],
            'health' => ['title' => 'World Health Day', 'blurb' => 'World Health Day, without the lecture.'],
            'pets' => ['title' => 'National Pet Day', 'blurb' => 'National Pet Day. They did not ask, but here we are.'],
            'space' => ['title' => 'Yuri’s Night', 'blurb' => 'The first human in orbit, sixty-odd years ago today.'],
            'earth' => ['title' => 'Earth Day', 'blurb' => 'Earth Day, objects built to be owned twice.'],
            'books' => ['title' => 'World Book Day', 'blurb' => 'World Book Day, and everything around the reading rather than the books.'],
            'kingsday' => ['title' => 'Koningsdag', 'blurb' => 'Orange optional. A cool box is not.'],
            'record_store_day' => ['title' => 'Record Store Day', 'blurb' => 'What to play it on, since you are buying it anyway.'],
            'dance' => ['title' => 'International Dance Day', 'blurb' => 'Things that make a room loud.'],
            'jazz' => ['title' => 'International Jazz Day', 'blurb' => 'Analogue, mostly.'],

            // May.
            'makers' => ['title' => 'Toolboxes, workbenches and cordless drills', 'blurb' => 'Labour Day, read as an excuse to buy a better drill.'],
            'star_wars' => ['title' => 'May the Fourth', 'blurb' => 'The pun is the entire justification and it has held for decades.'],
            'eat_what_you_want' => ['title' => 'Eat What You Want Day', 'blurb' => 'The appliances behind the decision.'],
            'family' => ['title' => 'International Day of Families', 'blurb' => 'Things that require more than one person.'],
            'bees' => ['title' => 'World Bee Day', 'blurb' => 'Small architecture for very small tenants.'],
            'tea' => ['title' => 'International Tea Day', 'blurb' => 'The ceremony, at whatever scale you like.'],
            'geek_pride' => ['title' => 'Geek Pride Day', 'blurb' => 'Also Towel Day, and the anniversary of the first Star Wars release. A busy 25 May.'],
            'mountains' => ['title' => 'Everest Day', 'blurb' => 'Summited today in 1953. This is the gentler end of the same idea.'],
            'mothers_day' => ['title' => 'Mother’s Day', 'blurb' => 'Not a mug.'],

            // June.
            'bicycle' => ['title' => 'World Bicycle Day', 'blurb' => 'World Bicycle Day. Some of this is genuinely clever.'],
            'environment' => ['title' => 'World Environment Day', 'blurb' => 'World Environment Day, things that replace something disposable.'],
            'oceans' => ['title' => 'World Oceans Day', 'blurb' => 'For getting into it, or at least near it.'],
            'sushi' => ['title' => 'International Sushi Day', 'blurb' => 'It is mostly about the rice and the knife.'],
            'music' => ['title' => 'World Music Day', 'blurb' => 'World Music Day, instruments included.'],
            'skateboarding' => ['title' => 'Go Skateboarding Day', 'blurb' => 'Including the parts that stop you breaking.'],
            'fathers_day' => ['title' => 'Father’s Day', 'blurb' => 'Not socks.'],

            // July.
            'chocolate' => ['title' => 'World Chocolate Day', 'blurb' => 'The moulds, the thermometers, the fountain nobody needs.'],
            'emoji' => ['title' => 'World Emoji Day', 'blurb' => 'The date on the calendar emoji is 17 July. That is the whole reason.'],
            'moon' => ['title' => 'Moon Landing Day', 'blurb' => 'Apollo 11 landed today in 1969.'],
            'belgian_national' => ['title' => 'Belgian National Day', 'blurb' => 'Chips and a barbecue, essentially.'],
            'friendship' => ['title' => 'International Day of Friendship', 'blurb' => 'Things that are better sent than kept.'],
            'wizarding' => ['title' => 'Wands, fantasy books and building sets', 'blurb' => '31 July, if you know you know.'],

            // August.
            'cats' => ['title' => 'International Cat Day', 'blurb' => 'International Cat Day. They are aware.'],
            'book_lovers' => ['title' => 'Book Lovers Day', 'blurb' => 'Everything except the books.'],
            'lefthanders' => ['title' => 'International Lefthanders Day', 'blurb' => 'Objects designed by people who were paying attention.'],
            'photography' => ['title' => 'World Photography Day', 'blurb' => 'World Photography Day, the accessories nobody tells you about.'],
            'dogs' => ['title' => 'International Dog Day', 'blurb' => 'They are already at the door.'],
            'back_to_school' => ['title' => 'Back to school', 'blurb' => 'Everything you meant to buy in July.'],

            // September.
            'coffee' => ['title' => 'Espresso machines, coffee grinders and AeroPress'],
            'literacy' => ['title' => 'International Literacy Day', 'blurb' => 'Things that make reading easier.'],
            'programmers' => ['title' => "Programmers' Day", 'blurb' => 'The 256th day of the year, which is the joke.'],
            'pirates' => ['title' => 'Talk Like a Pirate Day', 'blurb' => 'Yes, it is a real day. No, we do not know why either.'],
            'peace_quiet' => ['title' => 'Earplugs, noise cancelling and white noise', 'blurb' => 'International Day of Peace, interpreted as loudly as possible: things that make it stop.'],
            'travel' => ['title' => 'World Tourism Day', 'blurb' => 'The kit that survives the airport.'],

            // October.
            'coffee_intl' => ['title' => 'International Coffee Day', 'blurb' => 'The gear, from the sensible to the excessive.'],
            'animals' => ['title' => 'World Animal Day', 'blurb' => 'For the ones who live with you.'],
            'teachers' => ['title' => "World Teachers' Day", 'blurb' => 'Things that survive a school bag.'],
            'food' => ['title' => 'World Food Day', 'blurb' => 'The tools, not the ingredients.'],
            'chefs' => ['title' => 'International Chefs Day', 'blurb' => 'One knife, properly chosen.'],
            'internet' => ['title' => 'World Internet Day', 'blurb' => 'The unglamorous boxes that make the rest work.'],
            'halloween' => ['title' => 'Halloween', 'blurb' => 'Tonight, so this is your last chance.'],

            // November.
            'singles_day' => ['title' => "Singles' Day", 'blurb' => 'The largest shopping day on earth, and almost nobody here has heard of it.'],
            'world_kindness' => ['title' => 'World Kindness Day', 'blurb' => 'For posting rather than keeping.'],
            'mens_health' => ['title' => 'International Men’s Day'],
            'television' => ['title' => 'World Television Day', 'blurb' => 'Mostly the things attached to it.'],
            'digital_tidy' => ['title' => 'Computer Security Day', 'blurb' => 'The physical half of it: drives, sticks, shredders.'],
            'black_friday' => ['title' => 'Black Friday', 'blurb' => 'Measured against our own price history, not a sticker.'],

            // December.
            'wildlife_conservation' => ['title' => 'Binoculars and trail cameras'],
            'sinterklaas' => ['title' => 'Pakjesavond', 'blurb' => 'Small things worth wrapping.'],
            'saint_nicolas' => ['title' => 'Saint-Nicolas', 'blurb' => 'Small things worth wrapping.'],
            'solstice' => ['title' => 'Winter solstice', 'blurb' => 'Light and blankets, in that order.'],
            'christmas_eve' => ['title' => 'Christmas Eve', 'blurb' => 'The wrapping, at this point, more than the presents.'],
            'christmas_day' => ['title' => 'Christmas Day', 'blurb' => 'For whoever is looking anyway: batteries, and a game that needs a fourth player.'],
            'boxing_day' => ['title' => 'Boxing Day', 'blurb' => 'The long afternoon.'],
            'new_years_eve' => ['title' => "New Year's Eve", 'blurb' => 'Glasses, mostly.'],
        ],

        /*
         * Evergreen themes for every day the named calendar does not cover.
         *
         * The copy rule that matters: **never imply the date has a name.** These
         * appear on ordinary Tuesdays, and "today we celebrate the desk reset"
         * invents a holiday. A title and, at most, a line of framing.
         */
        'day_themes' => [
            'desk_reset' => ['title' => 'Desk lamps, monitor arms and cable trays', 'blurb' => 'The point where the cables stop being a problem you look at every day.'],
            'coffee_ritual' => ['title' => 'Coffee grinders, French presses and milk frothers', 'blurb' => 'Ten minutes you either enjoy or endure.'],
            'tea_corner' => ['title' => 'Teapots, tea caddies and teacups'],
            'one_good_knife' => ['title' => 'Chef’s knives, whetstones and chopping boards', 'blurb' => 'The single upgrade that changes cooking most.'],
            'slow_cooking' => ['title' => 'Slow cookers, casseroles and cast iron pans', 'blurb' => 'Cast iron and patience.'],
            'baking' => ['title' => 'Stand mixers, baking tins and kitchen scales'],
            'sound' => ['title' => 'Headphones, Bluetooth speakers and amplifiers', 'blurb' => 'Where the money actually goes further than the marketing suggests.'],
            'vinyl' => ['title' => 'Record players, vinyl and record storage'],
            'gaming_night' => ['title' => 'Game controllers, gaming headsets and gaming mice', 'blurb' => 'The parts you touch, which is where the difference is.'],
            'board_games' => ['title' => 'Board games, card games and puzzles', 'blurb' => 'For evenings without a screen in them.'],
            'reading_nook' => ['title' => 'Reading lamps, e-readers and bookends', 'blurb' => 'A chair is optional; the light is not.'],
            'better_sleep' => ['title' => 'Sleep masks, mattress toppers and weighted blankets', 'blurb' => 'A third of your life, furnished carelessly.'],
            'bathroom' => ['title' => 'Bathrobes, towels and bathroom shelves'],
            'skincare' => ['title' => 'Face cleansers, serums and facial brushes'],
            'hair' => ['title' => 'Hair dryers, straighteners and hairbrushes'],
            'shaving' => ['title' => 'Shavers, beard trimmers and shaving brushes'],
            'running' => ['title' => 'Running shoes, sports watches and running jackets', 'blurb' => 'Shoes first, then everything else.'],
            'yoga' => ['title' => 'Yoga mats, foam rollers and resistance bands', 'blurb' => 'Almost nothing, and the almost matters.'],
            'home_gym' => ['title' => 'Dumbbells, weight sets and exercise bikes', 'blurb' => 'For when the subscription lapsed.'],
            'cycling' => ['title' => 'Bike bags, bike locks and cycling computers'],
            'travel_kit' => ['title' => 'Suitcases, travel adapters and packing cubes', 'blurb' => 'The kit that survives the airport.'],
            'small_flying_things' => ['title' => 'Drones, action cameras and gimbals'],
            'smart_home' => ['title' => 'Smart bulbs, plugs and thermostats', 'blurb' => 'Start with a lamp, end up with a hobby.'],
            'clean_house' => ['title' => 'Robot vacuums, stick vacuums and steam cleaners'],
            'laundry' => ['title' => 'Laundry baskets, irons and drying racks', 'blurb' => 'Nobody has solved it. Some of this helps.'],
            'storage' => ['title' => 'Storage boxes, garment bags and vacuum bags'],
            'plants' => ['title' => 'Plant pots, grow lights and plant misters', 'blurb' => 'The honest answer is light and water on a schedule.'],
            'tools' => ['title' => 'Cordless drills, toolboxes and multitools'],
            'car_care' => ['title' => 'Car vacuums, phone holders and jump leads', 'blurb' => 'The half nobody thinks about until January.'],
            'the_dog' => ['title' => 'Dog leads, dog crates and dog beds'],
            'the_cat' => ['title' => 'Litter trays, scratching posts and cat toys', 'blurb' => 'Purchased for them, judged by them.'],
            'kids_making' => ['title' => 'Craft kits, colouring pencils and modelling clay', 'blurb' => 'For a rainy afternoon with children in it.'],
            'bricks' => ['title' => 'LEGO, building sets and model kits'],
            'writing' => ['title' => 'Fountain pens, notebooks and bullet journals', 'blurb' => 'Still the fastest interface ever designed.'],
            'drawing' => ['title' => 'Sketchbooks, watercolours and drawing tablets'],
            'sewing' => ['title' => 'Sewing machines, knitting needles and yarn'],
            'photography_kit' => ['title' => 'Tripods, camera bags and lenses', 'blurb' => 'Where the actual improvements hide.'],
            'the_hallway' => ['title' => 'Coat racks, shoe racks and doormats', 'blurb' => 'The part of the house everyone sees and nobody furnishes.'],
            'phone_life' => ['title' => 'Power banks, phone cases and wireless chargers'],
            'first_flat' => ['title' => 'Pans and cutlery for a first flat', 'blurb' => 'Everything you only discover you need on the second evening.'],

            'grilling' => ['title' => 'Barbecues, charcoal and meat thermometers'],
            'picnic' => ['title' => 'Picnic baskets, cool boxes and picnic blankets', 'blurb' => 'A blanket, a box, and better weather than expected.'],
            'beach' => ['title' => 'Beach towels, snorkel sets and parasols'],
            'keeping_cool' => ['title' => 'Fans, air conditioners and blackout curtains', 'blurb' => 'Bought in a panic every year. Buy it now instead.'],
            'camping' => ['title' => 'Tents, sleeping bags and camping chairs'],
            'garden' => ['title' => 'Garden hoses, secateurs and planters'],
            'hiking' => ['title' => 'Hiking boots, backpacks and walking poles'],
            'cosy' => ['title' => 'Throws, scented candles and electric blankets', 'blurb' => 'The season for it has arrived whether you agreed or not.'],
            'hot_drinks' => ['title' => 'Travel mugs, kettles and hot chocolate'],
            'rain' => ['title' => 'Raincoats, umbrellas and wellies', 'blurb' => 'The coat you should have bought in September.'],
            'indoor_air' => ['title' => 'Air purifiers, humidifiers and dehumidifiers', 'blurb' => 'Closed windows, five months, one small machine.'],
            'winter_sports' => ['title' => 'Ski goggles, thermals and ski gloves'],
            'dark_evenings' => ['title' => 'String lights, daylight lamps and table lamps', 'blurb' => 'Lamps, mostly, and one that pretends to be the sun.'],
            'spring_clean' => ['title' => 'Window squeegees, cleaning kits and storage systems'],

            'early_summer' => ['title' => 'Paddling pools, garden furniture and gazebos', 'blurb' => 'It arrives without notice and everything sells out in a fortnight.'],
            'pool_side' => ['title' => 'Inflatable pools, pool pumps and airbeds'],
            'grilling_season' => ['title' => 'Gas barbecues, kamados and smokers', 'blurb' => 'Bought now, or bought in a queue in July.'],
            'holiday_packing' => ['title' => 'Suitcases, travel bags and beach bags', 'blurb' => 'The list you write on the drive to the airport.'],
            'school_run_up' => ['title' => 'School bags, lunch boxes and school planners', 'blurb' => 'Cheaper now than in the last week of August.'],
            'pre_halloween' => ['title' => 'Halloween costumes, decorations and pumpkins', 'blurb' => 'Costumes decided this week are better than costumes decided on the day.'],
            'autumn_indoors' => ['title' => 'Fireplaces, wool blankets and slippers'],
            'sinterklaas_run_up' => ['title' => 'Toys, building sets and sweets for Sinterklaas', 'blurb' => 'The shortlist, while there is still stock.'],
            'gift_season' => ['title' => 'Christmas gifts, gift sets and wrapping paper', 'blurb' => 'Ideas for the people who are hard to buy for.'],
            'new_year_reset' => ['title' => 'Exercise bikes, storage and planners for January', 'blurb' => 'Everyone means it in week one. Some of this survives to March.'],
        ],

        'themes' => [
            'Unusual products of the day',
            'Useful products of the day',
            'Finds from the catalogue',
        ],
        'deals_title' => 'Biggest drops right now',
        'deals_hint' => 'Against the price the offer had before, not a shop’s crossed-out price.',
        'finds_here' => 'In this Cove',
        'finds_more' => 'Also in this Cove',
        'ending' => 'Share, and tomorrow',
        'share_title' => 'Who would like this?',
        'share_body' => 'Send them the link. No account needed to open it.',
        'tomorrow' => 'Tomorrow',
        'tomorrow_title' => 'There is a new one tomorrow.',
        'newer_title' => 'There is a newer one.',
        'previous' => 'Previous: :title',
        'more_editions' => 'More Daily Coves',
    ],

    'guides' => [
        /*
         * The heading is the section's name; the `seo_*` pair is deliberately
         * not.
         *
         * "Shop Smarter" is what this section is called on this site and is
         * what the header, the footer and the front page say — but nobody
         * searches for it, because it is our phrase. The <title> and the meta
         * description still lead with "buying guides", which is what a person
         * actually types. Our own name in an H1 and the reader's vocabulary in
         * the <title> is the normal split, not an inconsistency.
         *
         * It replaced "Inspiration Coves" on 2026-09-01, which named a mood
         * where this shelf gives advice — see navigation.md.
         */
        'seo_title' => 'Buying guides with a live price on every product',
        'title' => 'Shop Smarter',
        'subtitle' => 'Buying advice and guides.',
        'seo_description' => 'Buying guides built from real search demand, with live prices from every shop that stocks each product.',
        'empty' => 'No buying advice yet. It is written as topics build up enough demand.',
        'how_to_choose' => 'How to choose',
        'faq' => 'Questions',
        'updated' => 'Checked :date',
        'why' => 'written because :count searches here asked for it',
        'shops' => ':count shops',
        'unavailable' => 'Out of stock',
        'slug_prefix' => 'best',
        'template_title' => 'The best :topic',
        'template_intro' => ':count options for :topic, with every shop’s price side by side.',
        // A season published as a series. See docs/features/seasonal-series.md.
        'series_title' => ':topic, part :part',
        'series_slug_part' => 'part',
        'series_heading' => 'In this series',
    ],

    /*
     * Social cards. Rendered into a 1200x630 PNG by OgImage, so these are read
     * by people scrolling a timeline rather than by a crawler: label, headline,
     * one line of substance.
     */
    // The search card: on the home page where "Recently searched" was, and
    // at the top of Find a gift. The field's placeholder is home.search_placeholder.
    'search_card' => [
        // The field's placeholder and the card's name; no heading above it (owner, 2026-10-05).
        'placeholder' => 'What are you looking for?',
    ],

    // Captions for GiftCoves' Instagram posts (bc:post-instagram). :url is the
    // page, written out because a caption does not link.
    'instagram' => [
        'more_guide' => 'Read the full guide at :url (link in bio).',
        'more_daily' => "Today's Daily Cove: :url (link in bio).",
        'hashtags' => '#giftcoves #gifts #giftideas #giftguide #giftinspiration',
    ],
    'og' => [
        'daily' => 'The Daily Cove',
        // The homepage's share title (2026-10-04, owner's wording). The
        // default card draws the same words as logo, name and tagline.
        'default_title' => 'GiftCoves - the social gift network',
        'default_footnote' => 'giftcoves.com',
        'product' => 'Product',
        'guide' => 'Buying guide',
        'guide_footnote' => ':count products, chosen and written up',
        'brand' => 'Brand',
        'brand_footnote' => ':products products at :shops shops',
        'shops' => '{1} 1 shop|[2,*] :count shops',
        'from_price' => 'from :price',

        // A shared list's card and description. The card draws the title
        // and the count, never an item: it goes wherever the link goes.
        'list' => 'Wish list',
        'list_for' => 'Gift list',
        'list_footnote' => '{1} 1 idea|[2,*] :count ideas',
        'list_description' => '{0} A list shared with you on GiftCoves.|{1} A list shared with you: one gift idea, with a link to the shop.|[2,*] A list shared with you: :count gift ideas, each with a link to the shop.',
    ],

    /*
     * The product rails under a piece about a shop or a brand.
     *
     * Each caption is the claim its rail makes, and they are different
     * claims: a discount is measured against our own median, a chart is
     * somebody else's, and a wishlist count is our own visitors'. The
     * blurbs say which, because a shelf that does not say where its
     * order came from is a shelf a reader cannot weigh.
     */
    'entity_rails' => [
        'discounts' => [
            'title' => 'Down in price now',
            'blurb' => 'Measured against the price the offer had before its last change, not against a struck-through list price.',
        ],
        'popular' => [
            'title' => 'Frequently bought',
            'blurb' => 'From the bestseller charts of the shops we compare.',
        ],
        'wishlisted' => [
            'title' => 'Often on wish lists',
            'blurb' => 'What visitors here put on a list. Shown only where several lists agree.',
        ],
        'sidebar_heading' => 'Products from this brand or shop',
        'see_all' => 'See all :entity offers',
    ],

    /*
     * The page behind every address that does not exist.
     *
     * Written as directions rather than as an apology: everyone reading it
     * wanted something specific and did not get it, and the useful response is
     * the next move, not an explanation of the status code.
     */
    'not_found' => [
        'seo_title' => 'Page not found',
        'seo_description' => 'That address does not exist. Search for what you were after, or carry on somewhere else on GiftCoves.',
        'title' => 'That page is not here',
        'intro' => 'The address may have changed, or the page may have been retired. Search for what you were looking for, or pick up somewhere else.',
        'search_placeholder' => 'Search for a gift or scan a barcode',
        'search_button' => 'Search',
        'elsewhere' => 'Or start somewhere else',
        'gift' => 'Find a gift',
        'gift_blurb' => 'Answer a few questions, get ideas that suit the person.',
        'daily' => 'Daily Cove',
        'daily_blurb' => 'A fresh set of picks, every day.',
        'guides' => 'Buying guides',
        'guides_blurb' => 'What to look for, and what is worth paying for.',
        'surprise' => 'Surprise Cove',
        'surprise_blurb' => 'Something you did not know existed.',
        'brands' => 'Brands',
        'brands_blurb' => 'Every brand we carry, and what it is good at.',
        'lists' => 'Wish lists',
        'lists_blurb' => 'Keep what you want, share it with whoever is buying.',
        'home' => 'Home',
        'popular' => 'Popular searches',
        'shops' => 'Shops',
    ],

    /*
     * How lists work. Ordered the way somebody meets it — find, save, look —
     * rather than the way it is built, because nobody creates an empty list and
     * then goes shopping for it.
     */
    'lists_help' => [
        // Only the link stays here; the pages' own words are in help_lists.php,
        // read on the server, so they do not ride along with every page.
        'link' => 'How do lists work?',
    ],

    /*
     * How the site works, and where to say it does not. Guides first because
     * most people arriving are stuck rather than reporting a fault.
     */
    'help' => [
        /*
         * Since 2026-09-26 this page is the site's "How it works" (the header
         * and the homepage link here) as well as its help and contact page.
         */
        'seo_title' => 'How GiftCoves works, and help',
        'seo_description' => 'What a Cove is, how to find and add anything, how sharing and giving together work, and where to tell us something is wrong.',
        'title' => 'How GiftCoves works',
        'intro' => 'Everything you can do here, in a few minutes of reading. Something not working? The form is at the bottom.',
        'coves_title' => 'What is a Cove?',
        'coves_body1' => 'A Cove is a collection of things around one idea: things you want, presents for Emma\'s birthday, your new home, Christmas this year.',
        'coves_body2' => 'You make your own Coves. Some you keep for yourself, some you make for somebody else, and some you fill together with other people. GiftCoves makes Coves too: something new every day, gift ideas for a kind of person, and buying guides.',
        'coves_body3' => 'Anything can go in a Cove, from any shop, and every Cove can be shared.',
        'coves_make' => 'To make one, press Make a Cove and say who it is for: you, somebody else, or several of you together. It is made at once, with a name you can change, and opens ready for the first thing: paste a link or search. The occasion, sharing and asking for ideas are on the Cove itself.',
        'coves_body4' => 'Press Save on a Cove and choose. Keep it in My Coves to find it again under My Coves, in Saved; it keeps up with the Cove as we change it. Make it my list copies its products into a list of your own, which is yours to change. It is the same Save button as on a product.',
        'find_title' => 'Finding things',
        'find_search' => 'Search by name, brand or kind of thing, or say who it is for: "gift for my sister who loves gardening, €30-€50". We look across many shops at once and compare their prices. You see what we already know at once; when we find little, we then also look at the shops themselves, and their products are added at the bottom.',
        'find_search_results' => 'On the results page, Coves about what you searched come first. Filters and sorting sit behind the Filters button, and every filter that is on shows as a chip you can remove. Under a product you can see how many people keep it on a list and how many Coves hold it: a count only, never who. At the bottom, Save … to your gift list saves the search itself to a list, so whoever opens the list sees the same comparison.',
        'find_scan' => 'Scan a barcode with your phone\'s camera to see the product and what it costs elsewhere.',
        'find_country' => 'Prices and shops depend on your country. On a first visit a bar at the top says which country we picked, with the others one tap away; close it to keep it. The country and language button at the top (in the menu on a phone) changes it any time. We remember what you choose, and opening somebody\'s link to another country does not change it.',
        'find_gift' => 'In Find a gift you first say who it is for: one of your people, who they are, like your partner or a colleague, or yourself. Then choose how to look: swipe through gifts and put what you want straight on the list, answer a few questions, choose between two things in This or that, or start from a type of person. Or ask somebody: other people, or the person themselves, on their own link where they play This or that, suggest gifts or share a wish list. Every way but those last two ends on the same page of ideas, with ideas without a shop, Coves other people made, and at the bottom Ask others. If you already know who and what for, Gift ideas by person has a page for each pair, such as a dad who loves cooking.',
        'find_ask' => 'Ask others: describe who you are buying for and other people suggest something. Choose who you ask: the GiftCoves community, on the public board (we read your question first), or only your people: your friends on GiftCoves get a notification straight away, and you get a link to send to anyone you like. That question is not on the board. Under Your questions you find the link to each of your questions again.From Find a gift or from a list about somebody, the question is filled in with what we know (never their name), and ideas from the answers save straight onto that list. Once your question is on the board, your friends on GiftCoves hear about it; switch that off, or stop hearing about theirs, on your notifications page.',
        'find_history' => 'What you marked "I\'ll get this" on lists for someone stays out of new ideas for them. What anybody else marked does not count. On their page (open it from a list for them or from Find a gift) we suggest the next step, like coffee beans after a moka pot.',
        'find_reminders' => 'Save a birthday or an occasion for someone and we remind you by email. About two weeks before, the reminder brings three ideas that fit them, their budget and what you gave before, with one click to see them in Find a gift or add them to their list. Stop the emails from the link in any reminder.',
        'find_relationship' => 'When you make a list for somebody else, you can say straight away who they are to you, such as your mum or a colleague. You do not have to, and you change it later on their page, under More: Name, relationship and birthday.',
        'find_home_mine' => 'When you are signed in, the top of the home page shows the Coves you changed last and your people, whoever has the next birthday first. See all opens My Coves or My people.',
        'find_item_names' => "Give a product on your list a name of your own: open the menu with the three dots by the product and choose Edit, where you can also add a note. That name shows wherever the list does. Use the shop's name again puts the original back.",
        'find_taste' => 'Not sure what somebody likes? In This or that you choose between two products a dozen times. It works out their taste and a budget, shows ideas, and can keep the result on a person.',
        'find_taste_together' => 'Not sure what somebody likes, and nor is anyone else? On the list for them, make a This or that link and send it round. Everybody plays about that person without an account, and you see how many played and what they found together, never who chose what. Add it to the person with one press.',
        'find_taste_card' => 'Played This or that for yourself? Make a gift profile card, like "coffee, walking, around €30 to €60", and send its link to whoever buys for you. It opens Find a gift with your taste filled in. No name unless you type one, and you can remove it any time.',
        'find_my_taste' => 'Under My taste in your account menu you keep what you like to get: interests, which way your taste goes, what to avoid and your age. Fill it in, play This or that for yourself and keep the result, or swipe through gifts for yourself: what you choose is added by itself. Friends on GiftCoves who look for a gift for you start from it, and so does For myself in Find a gift. There is no budget in it: what somebody spends is their choice.',
        'find_offline_ideas' => 'Under Find a gift\'s and This or that\'s ideas you may see Ideas without a shop: things many different people wrote onto their own lists by hand, like a workshop or a day out. We only show one after reading it ourselves, never who wrote it, and Save puts it on your list as an offline item.',
        'find_personas' => 'A gift idea about a kind of person (the home cook, someone who has everything) also has tabs around 15, 40 and 100 euros under its chosen products. For someone who has everything we look for things that get used up or done, like a tasting box, a workshop or a refill; type "who has everything" in the search box and we search that way too. At the bottom is a top 10 of the week: what is most bought and wanted in that theme, worked out again every Monday. Beside the types are pages per occasion, such as Mother\'s Day, a housewarming or a retirement, built the same way.',
        'find_browse' => 'Browse the Coves: a new one every day, gift ideas by person, and buying guides.',
        'find_daily_archive' => 'Every Cove of the day, at the top of each Cove of the day and under today\'s on the home page and on Discover, opens the archive: every Cove of the day so far, by month, newest first.',
        'find_filters' => 'From a gift ideas page, search everything tagged for that person and interest. The filters show above the results, and each comes off with one tap.',
        'find_pages' => 'Gift ideas by who and what they love, like "gift ideas for dad who loves cooking", each a page of its own. Find a gift links to the one closest to your answers with "Open as a page".',
        'find_product' => 'A product\'s page shows every shop\'s price, how many people keep it on a list, and the Coves it is in.',
        'find_amazon' => 'When Amazon sells the same product, Check on Amazon appears among the shops and under the product in search results. Under the results, Also on Amazon shows what Amazon itself finds for your search. These links open the product on Amazon, without a price: you see that on Amazon itself. When a Cove of the day finds too little in our shops, we fill it up with products from Amazon, the same way.',
        'find_crowd' => 'An idea marked "Chosen by others for someone like them" is on the lists of at least five different people shopping for the same kind of person, such as a dad who likes cooking. We count people, never show whose list it is, and show nothing below five.',
        'find_thumbs' => 'Thumbs up or down on an idea teaches the suggestions. Thumbs up keeps it and brings more like it; thumbs down swaps it for another. For one of your people we remember it for them only, and what you turned down never comes back for them. Everybody’s thumbs together move an idea only once at least five different people voted on it, and we never show who.',
        'add_title' => 'Adding anything',
        'add_link' => 'Paste a link from any shop. We fill in the name, picture and price, from our own catalogue when we know the shop and from the shop\'s page when we do not.',
        'add_barcode' => 'Scan a barcode nobody sells yet. We keep it, and the product appears on its own once a shop starts selling it.',
        'add_photo' => 'Add a photo of your own to something you wrote down yourself.',
        'add_write' => 'Or just write it down: a voucher, a book in one particular edition, a day out.',
        'add_overview' => 'You can also add straight from My Coves: press the + on a list, without opening it first. Something you cannot buy online? Add an offline item, with a photo if you like.',
        'add_undo' => 'Took something off your list by mistake? Press Undo in the message at the bottom of the screen, and it is back as it was.',
        'share_title' => 'Sharing and giving',
        'share_link' => 'Share a Cove with a link. People can say they will buy something, and you do not see what has been claimed, so it stays a surprise.',
        'share_together' => 'Give together: several people suggest, vote and chip in for one present.',
        'share_santa' => 'Draw names for a Secret Friend, and each person sees only their own match.',
        'share_publish' => 'Publish a list as a Community Cove, under Share, so anyone can find it, save it or make it their own list. It shows who it is for in general words, like "for a dad", and never names, notes or what has been claimed. Find a gift also shows Coves others made for someone like the person you are buying for.',
        'share_people' => 'Make a wish list visible to your people, under Share: your friends on GiftCoves see it and can pick from it when they make a list for you. New wish lists have it on. What they buy stays a surprise.',
        'share_invite' => 'Invite somebody to GiftCoves from My people, with their email address. We email them your invitation. No account yet? One press on the button in that email creates it, without a second email, and you are connected. Anyone who did not want that email stops all invitations with one click on the link in it.',
        'share_ask' => 'Ask for ideas: send the person it is for a page where they say what they like, or let the people you share the list with suggest things. You decide what goes on it.',
        'share_like_this' => 'On somebody\'s wish list you also see ideas in the same spirit, for a second present or when everything is taken.',
        'honest_title' => 'Where products come from',
        'honest_body' => 'Products come from shops and brands we work with, from independent sellers, and from what people add themselves. Some links earn GiftCoves a commission. That never changes what you pay, and never decides whether something can appear here.',
        'honest_lists' => 'Lists teach the site, anonymously: a product often kept on lists for a dad who cooks is suggested more for dads who cook, and products that sit on the same lists are shown together. Only as numbers, and only once enough different people agree.',
        'guides_heading' => 'The details',
        'manual_title' => 'The list tools, step by step',
        'manual_blurb' => 'Nine tools for lists and giving, three steps each.',
        'contribute_line' => 'An idea for GiftCoves, or want to vote on what we build?',
        'contact_title' => 'Something wrong, or a question?',
        'search_title' => 'Searching',
        'search_blurb' => 'What the box accepts, how the scanner works, and why a typo still finds things.',
        'lists_title' => 'Lists',
        'lists_blurb' => 'Saving, sharing, giving together, Secret Santa, friends and reminders. Nine short pages.',
    ],

    /*
     * The people you share lists with.
     *
     * Made by following somebody's share link and having an account at the end
     * of it, or by adding an address here. See App\Services\Social\Friends.
     */
    'friends' => [
        'your_note' => 'your note',
        'they_share' => ':name\'s lists',
        'they_see' => 'Your lists, which :name can see',
        'day' => 'Day',
        'month' => 'Month',
        'their_birthday' => 'Their birthday',
        'their_birthday_optional' => 'Their birthday (optional)',
        'add_birthday' => 'Add a birthday',
        'edit_birthday' => 'Edit birthday',
        'remove' => 'Remove',
        'remove_confirm' => 'Remove :name? You will each disappear from the other\'s friends.',
        'unfriend' => 'Remove as friend',
        'save' => 'Save',
        'email' => 'Their email',
        'added' => 'Invitation sent. They will show up here once they are signed in.',
        'settings_title' => 'What your friends see',
        'settings_saved' => 'Saved.',
        'my_birthday' => 'My birthday',
        'see_birthday' => 'Let friends see my birthday',
        'see_birthday_hint' => 'The day and the month. Never the year.',
    ],

    /*
     * "My people": saved people and friends on one list, at /people
     * (docs/features/my-people.md). The friend details on this page reuse
     * the `friends` strings above.
     */
    'people' => [
        'title' => 'My people',
        'intro' => 'Everybody you buy for.',
        'intro_tip' => 'Some people are saved for you alone: what you know about them, ideas for them. Others are on GiftCoves themselves: you see the lists they share with you and the birthday they show. Nobody else sees what you saved.',
        'guest' => 'Sign in to keep everybody you buy for in one place: their birthdays and ideas for them.',
        'on_giftcoves' => 'on GiftCoves',
        'birthday' => 'Birthday',
        'today' => 'today',
        'tomorrow' => 'tomorrow',
        'in_days' => 'in :count days',
        'more' => 'More',
        'more_label' => 'More for :name',
        'lists_for_them_one' => '1 list for them',
        'lists_for_them' => ':count lists for them',
        'budget_to' => 'up to :amount',
        'budget_from' => 'from :amount',
        'budget_between' => ':min to :max',
        'about' => 'About :name',
        'edit' => 'Edit',
        'nothing_known' => 'You know nothing about :name yet. What do they like, what is your budget?',
        'fill_in_yourself' => 'Fill it in yourself',
        'let_them_fill_in' => 'Let :name fill it in',
        'ask_to_update' => 'Ask :name to update it',
        'not_on_giftcoves' => 'Not on GiftCoves',
        'invite_short' => 'Invite',
        'add_signed_out' => 'Sign in to add somebody',
        'source_you' => 'Filled in by you',
        'source_self' => 'Filled in by :name',
        'source_self_tip' => ':name filled in their taste themselves, through their profile link. Their age is yours, and you change it here.',
        'source_account_tip' => ':name keeps their own taste in My taste on GiftCoves. It counts above what you noted, and Find a gift uses it too.',
        'taste_is_theirs' => ':name filled in their taste themselves, so you do not change it here: their answer counts above a guess. Their age stays yours.',
        'field_birthday' => 'Birthday',
        'field_interests' => 'Interests',
        'field_vibe' => 'Taste',
        'field_age' => 'Age',
        'field_gender' => 'Gender',
        'field_budget' => 'Budget',
        'field_avoid' => 'Rather not',
        'budget_min' => 'From (€)',
        'budget_max' => 'Up to (€)',
        'add_word' => 'Add',
        'remove_word' => 'Remove :word',
        'avoid_placeholder' => 'For example: perfume',
        'their_wishlists' => ':name\'s wish lists',
        'their_wishlists_tip' => 'The wish lists :name shares with you or shows to all their people.',
        'lists_for' => 'Lists for :name',
        'lists_for_tip' => 'Lists you are making with gift ideas for :name, a group gift included. :name does not see them.',
        'lists_for_none' => 'No list for :name yet. Start one to collect ideas or to give together.',
        'new_list' => 'Make a Cove',
        'list_actions' => 'Actions for :name',
        'edit_details' => 'Name, relationship and birthday',
        'send_profile_link' => 'Send their profile link',
        'send_profile_link_tip' => 'Through this link :name says what they like themselves. They do not see what you pick for them.',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'delete' => 'Delete',
        'delete_yes' => 'Yes, delete',
        'delete_confirm' => 'Delete :name? The lists you made for :name stay, but no longer say who they are for. Their This or that links go. This cannot be undone.',
        'delete_has_group' => 'You cannot delete :name while there is a group gift for :name: a group gift has to say who it is for. Delete the group gift first.',
        'together_title' => 'Together with :name',
        'together_tip' => 'Lists :name is making for somebody else and shared with you, group gifts you both take part in, and Secret Friends you are both in. A list about you is never here. Who drew whom in a Secret Friend is not shown, and whether :name chips in on a group gift only when its organiser shows names.',
        'for_whom' => 'for :name',
        'role_organiser' => ':name organises',
        'role_contributes' => ':name chips in',
        'made_by' => 'list by :name',
        'santa_both' => 'You are both in',
        'in_common' => 'together: :count',
        'santa_mark_tip' => 'You are both in :title',
        'find_gift' => 'Find a gift',
        'taste' => 'This or that',
        'ask' => 'Ask',
        'together' => 'This or that together',
        'details' => 'Details',
        'save_known' => 'Save what you know about :name',
        'save_known_tip' => 'Their interests and budget, and gift ideas for them. Only you see it.',
        'add_person' => 'Add someone',
        'add_person_tip' => 'Only you see this person. No account needed. With their email address you can invite them to GiftCoves at once.',
        'name' => 'Name',
        'relationship' => 'Who are they to you?',
        'relationship_none' => 'Choose (optional)',
        'birthday_optional' => 'Birthday (optional)',
        'add' => 'Add',
        'add_and_invite' => 'Add and invite',
        'email_optional' => 'Email address (optional)',
        'email_optional_tip' => 'Only to invite them to GiftCoves. Fill it in and press “Add and invite”.',
        'added_and_invited' => 'Added, and the invitation is on its way. They are connected to you as soon as they sign in.',
        'invite' => 'Invite on GiftCoves',
        'invite_tip' => 'Their email address. We send them an email with your invitation. If they have an account, or make one, you are connected: you see the lists they share with you, and they see the ones you share.',
        'invite_button' => 'Invite',
        'invite_again' => 'You invited this address in the last :days days already, so we are not emailing it again.',
        'invite_limit' => 'You have invited :count people today. Try again tomorrow.',
        'invite_self' => 'That is your own email address.',
        'invite_person_tip' => 'We email :name your invitation. If :name has an account, or makes one, this person becomes that account: what you know about :name and your lists for them stay together. What you saved stays yours.',
        'help' => 'My people lists everybody you buy for: people you saved and friends on GiftCoves. Add someone only you see, or invite someone by email. Under each name is what you know about them (interests, lists for them), and the lists they share with you show right there. Press the name for their page: what you know about them (edit it there), their wish lists and your lists for them. For a friend on GiftCoves also Together with: their lists for somebody else, group gifts and Secret Friends you are both in. A Secret Friend you share also shows as a small mark by their name. Who drew whom is never shown. Find a gift is on every row; This or that and Ask (ask other people for ideas for them) are under More. Someone you saved who is not on GiftCoves yet can be invited from More; once they join, they stay one person.',

        // Site review, 2026-11-12: the empty state's title.
        'start_title' => 'We remember the birthdays',
        'start_lead' => 'Save a name and a day. You get an email 30, 15 and 2 days ahead, the second one with gift ideas.',
        'start_tip' => 'We email once your address is confirmed. For friends who are on GiftCoves themselves, the email comes 14 and 5 days ahead and on the day itself. You can turn the emails off in your notifications.',
        'start_private' => 'Only you see who you add.',
        'start_sample' => 'Mum',
        'start_example' => 'Example',
    ],

    /*
     * The email an invitation from My people sends, and the page behind "Not
     * asked for? This is spam" in it (docs/features/friend-invite-mail.md). The
     * reader may never have heard of GiftCoves.
     */
    'invite_mail' => [
        'subject' => ':name invites you to GiftCoves',
        'what' => 'GiftCoves is a place for wish lists and gift ideas. If you accept, you and :name are connected: you see the lists :name shares with you, and :name sees the ones you share.',
        'button' => 'Accept the invitation',
        'nothing_to_do' => 'Not interested? Then there is nothing to do.',
        'why' => 'You are getting this email because :name entered your address on GiftCoves.',
        'not_wanted' => 'Don\'t want to receive invitations any more?',
        'page_title' => 'Invitations through GiftCoves',
        'ask' => 'Stop receiving invitations through GiftCoves? Then nobody can invite you by email any more.',
        'stop' => 'Send me no more invitations',
        'stopped' => 'You will not get any more invitations through GiftCoves.',
        'stopped_more' => 'The person who invited you is not told. Pressed it by mistake? You can undo it here.',
        'undo' => 'Undo',
        'undone' => 'Undone. You can receive invitations again.',
        'spam_ask' => 'Don\'t know the sender, or did this come unasked? Report it as spam and we will look into it.',
        'spam' => 'Report as spam',
        'reported' => 'Reported as spam. Thank you, we will look into it.',
    ],

    // The page the button in an invitation email opens (2026-09-27).
    'invite_accept' => [
        'title' => ':name invites you to GiftCoves',
        'title_plain' => 'An invitation to GiftCoves',
        'what' => 'If you accept, we create your account straight away and you and :name are connected. You do not need a password.',
        'button' => 'Accept the invitation',
        'signed_in_as' => 'You are signed in as :email. To accept this invitation with a different email address, sign out first and open the link again.',
        'sign_in_instead' => 'Sign in with your email address to continue. We will send you a link.',
        'welcome' => 'Welcome to GiftCoves.',
    ],

    /*
     * The contribute page and the bar under the header that leads to it
     * (2026-09-27, docs/features/contribute.md).
     */
    'contribute' => [
        'bar_label' => 'Help shape GiftCoves',
        'bar_text' => 'GiftCoves grows with you: give feedback, suggest something or vote on what we build.',
        'bar_text_short' => 'Your ideas count.',
        'bar_link' => 'Contribute',
        'bar_close' => 'Close this bar',
        'title' => 'Contribute',
        'seo_title' => 'Contribute: feedback, ideas and votes',
        'seo_description' => 'Tell us what could be better on GiftCoves, vote on the features we are thinking about, or suggest one yourself.',
        'intro' => 'GiftCoves gets better through what you tell us. Say what could be better, vote on what we might build, or suggest something yourself.',
        'feedback_line' => 'Something not working, or a question?',
        'feedback_link' => 'Tell us on the help page',
        'board_title' => 'What we are thinking about',
        'board_info' => 'Vote for what you would most like to see: each vote counts once, and pressing again takes it back. Others see only the number, never who voted. We give no dates: we build what helps most, as fast as we can.',
        'board_empty' => 'There are no ideas on the board yet. Will you suggest the first?',
        'vote' => 'Vote',
        'voted' => 'Voted',
        'vote_on' => 'Vote for: :title',
        'votes_none' => 'No votes yet',
        'votes_one' => '1 vote',
        'votes_many' => ':count votes',
        'sign_in_to_vote' => 'Sign in to vote or suggest something yourself.',
        'sign_in' => 'Sign in',
        'done_title' => 'Already built (:count)',
        'suggest_title' => 'Suggest something',
        'suggest_info' => 'A suggestion does not go on the board straight away: one of us reads it first. Until then only you see it. Write in your own language; we fill in the others.',
        'suggest_title_label' => 'What would you like?',
        'suggest_title_placeholder' => 'For example: share a list on WhatsApp',
        'suggest_body_label' => 'Tell us a bit more (optional)',
        'suggest_submit' => 'Send suggestion',
        'suggest_sending' => 'Sending…',
        'suggest_thanks' => 'Thank you! We will read your suggestion and put it on the board if it fits.',
        'suggest_limit' => 'You have already suggested :count things today. You can again tomorrow.',
        'waiting_title' => 'Your suggestions, which we are still reading',
        'status' => [
            'considering' => 'Considering',
            'planned' => 'Planned',
            'building' => 'Building',
            'done' => 'Done',
        ],
    ],

    // Vouchers (docs/features/vouchers.md).
    'vouchers' => [
        'nav' => 'Vouchers',
        'nav_mine' => 'My vouchers',
        'lang_label' => 'Language',
        'claim' => [
            'title' => 'Keep your voucher',
            'lead_giver' => 'Press the button to add your voucher for :name to My vouchers. It also signs you in on this device.',
            'lead_receiver' => 'Press the button to add your voucher from :name to My vouchers, so you can use it right away. It also signs you in on this device.',
            'title_receiver' => 'Use this voucher',
            'button_receiver' => 'Use this voucher',
            'button' => 'Add to My vouchers',
            'used' => 'This button has already been used or has expired.',
            'used_lead' => 'Sign in with the same email address to see your vouchers.',
            'sign_in' => 'Sign in',
            'done' => 'The voucher is in My vouchers.',
        ],
        'mine' => [
            'title' => 'My vouchers',
            'given' => 'Given',
            'received' => 'Received',
            'empty_given' => 'Nothing given yet.',
            'empty_received' => 'Nothing received yet.',
            'from' => 'From :name',
            'sealed' => 'Still wrapped',
            'signin_title' => 'Your vouchers on every device',
            'signin_lead' => 'Sign in with your GiftCoves account to see them all here: vouchers you made or opened on this device, and the ones you saved with the button in a voucher email.',
            'signin_button' => 'Sign in',
            'signed_in' => 'Signed in as :email',
            'make' => 'Make a voucher',
            'how' => 'How does it work?',
        ],
        'activity' => [
            'opened' => ':name opened your voucher',
            'unwrapped' => ':name unwrapped your gift',
            'asked' => ':name wants to use your voucher',
            'asked_date' => ':name wants to use your voucher on :date',
            'agreed' => ':name picked a day: :date',
            'done' => ':name says it happened',
            'following' => 'Your voucher from :name',
            'following_line' => 'You can always find it here. We will email you when :name picks a day or says it happened.',
            'button' => 'See the voucher',
            'why' => 'You\'re getting this email because you added your email address to this voucher.',
            'stop' => 'No more emails about this voucher',
            'stopped' => 'You will not get any more emails about this voucher.',
            'following_flash' => 'Done. We will email you when something happens.',
            'following_signed_in' => 'Done. We will email you when something happens, and the voucher is in My vouchers.',
            'following_existing' => 'Done. This address already has an account, so use the button in the email to add the voucher to My vouchers.',
            'full' => 'This voucher can\'t take any more email addresses.',
        ],
        'meta_title' => 'Vouchers: a promise they can hold you to',
        'meta_description' => 'Write a promise on a ticket, send the link, and they tear it open. Free, no account, no app.',
        'index' => [
            'title' => 'Promise them something.',
            'lead' => 'One home-made lasagne. A night of babysitting. Breakfast in bed, no questions asked. Put it on a ticket, send the link, and they get to tear it open.',
            'cta' => 'Make a voucher',
            'how_1' => 'Write what you promise, and until when.',
            'how_2' => 'Send the link by WhatsApp, text, or however you usually keep in touch.',
            'how_3' => 'They tear off the stub and ask for it whenever they like. Once it\'s happened, you tick it off together.',
            'free' => 'Free. No account, no app.',
            'mine_title' => 'Your vouchers',
            'mine_link' => 'My vouchers (:count)',
            'wrap_title' => 'Or wrap a link.',
            'wrap_lead' => 'Concert tickets, a song, a booked weekend. Paste the link, and they have to tear the paper off first. No more gifts that are just a boring PDF.',
            'wrap_cta' => 'Wrap a link',
        ],
        'ticket' => [
            'for' => 'For :name',
            'from' => 'from :name',
            'until' => 'until :date',
            'no_end' => 'no end date',
            'disclaimer' => 'A promise between friends. Can\'t be used as payment.',
            'tear_here' => 'Tear here',
            'happened' => 'It happened',
            'wrapped' => 'Wrapped',
            'scratch_here' => 'Scratch here',
            'scratch_with' => 'with your finger',
        ],
        'status' => [
            'made' => 'Not opened yet',
            'opened' => 'Opened',
            'redemption_requested' => 'Asked for',
            'date_agreed' => 'Date set',
            'fulfilled' => 'Done',
            'expired' => 'Expired',
            'withdrawn' => 'Taken back',
        ],
        'make' => [
            'title' => 'Make a voucher',
            'to_label' => 'Who is it for?',
            'to_placeholder' => 'Sam',
            'promise_label' => 'What do you promise?',
            'promise_placeholder' => 'One home-made lasagne, delivered warm',
            'note_label' => 'A line to go with it',
            'note_placeholder' => 'Because you deserve it (optional)',
            'from_label' => 'Your name',
            'until_label' => 'Until when?',
            'until_none' => 'No end date',
            'until_month' => 'A month',
            'until_three' => '3 months',
            'until_year' => 'A year',
            'until_pick' => 'Pick a day',
            'submit' => 'Make the voucher',
            'no_links' => 'No web addresses on a voucher, please. Just the promise.',
            'until_past' => 'That day has already passed.',
            'until_far' => 'Two years is the longest a voucher can run.',
            'too_many' => 'That is a lot of promises for one day. Try again tomorrow.',
            'kind_label' => 'What are you giving?',
            'kind_promise' => 'A promise',
            'kind_link' => 'Wrap a link',
            'link_lead' => 'Tickets, a song, a booking: paste the link. They only see it once they tear the ticket open.',
            'link_label' => 'Paste the link',
            'link_what_label' => 'What\'s inside?',
            'link_what_placeholder' => 'Two tickets for Saturday (optional)',
            'link_invalid' => 'We can\'t wrap that link. Paste a full address that starts with https://.',
            'link_unsafe' => 'Google lists this link as unsafe. We won\'t wrap it.',
            'design_label' => 'How do you want to wrap it?',
            'design_ticket' => 'Ticket',
            'design_scratch' => 'Scratch card',
            'design_envelope' => 'Envelope',
            'design_tag' => 'Gift tag',
            'design_preview' => 'What :name sees',
            'step_who' => 'Who is it for?',
            'step_what' => 'What are you giving?',
            'kind_promise_hint' => 'Something you do yourself: cooking, babysitting, a day out',
            'kind_link_hint' => 'Tickets, a song, a booking: anything with a link',
            'step_you' => 'From you',
            'email_label' => 'Your email (optional)',
            'email_hint' => 'We email you the links, and a short note when :name opens it or asks for it. Only about this voucher, and you can unsubscribe in any email.',
            'notify_account' => 'Email me when :name opens it or asks for it (to :email)',
            'account_line' => 'Updates about this voucher go to :email.',
            'someone' => 'the recipient',
            'submit_hint' => 'You get the link to share straight away. Free, no account needed.',
        ],
        'receiver' => [
            'meta_title' => ':name has a voucher for you',
            'meta_description' => 'Tear the paper off and see what\'s inside. A promise between friends, free and no account needed.',
            'hold' => 'Hold to tear it open',
            'hold_keys' => 'or hold down Enter',
            'hold_envelope' => 'Hold to break the seal',
            'hold_tag' => 'Hold to cut it loose',
            'scratch_lead' => 'Scratch the silver off with your finger.',
            'scratch_fallback' => 'Can\'t scratch? Hold here',
            'follow_title' => 'Keep me posted',
            'follow_lead' => 'We\'ll email you when :name picks a day or says it happened, and you can always find your voucher again. Only about this voucher, and you can unsubscribe in any email.',
            'keep_title' => 'Keep this voucher',
            'keep_lead' => 'Enter your email and you can always find it again, on another phone too. And we\'ll email you when :name picks a day.',
            'answer_title' => 'Get their answer',
            'answer_lead' => 'Enter your email and we will tell you when :name picks a day. And you can always find the voucher again.',
            'keep_button' => 'Keep the voucher',
            'keep_google' => 'Continue with Google',
            'keep_or' => 'or with your email',
            'redeem_title' => 'Want it?',
            'redeem_lead' => 'Let :name know. Got a day in mind? Add it.',
            'redeem_date' => 'A day that suits you',
            'redeem_button' => 'I want it',
            'redeemed' => 'Done. Let :name know too.',
            'tell' => 'Message :name',
            'tell_text' => 'I\'d like to use my voucher: :promise',
            'waiting' => 'You asked for it. Now :name picks a day.',
            'waiting_date' => 'You suggested :date. Now :name needs to confirm.',
            'agreed' => 'Agreed: :date.',
            'done_button' => 'It happened',
            'done_confirm' => 'Did it happen? Then the ticket gets its hole punched.',
            'fulfilled' => 'Happened on :date.',
            'expired' => 'This voucher expired on :date.',
            'withdrawn' => ':name took this voucher back.',
            'return_title' => 'Return the favour',
            'return_lead' => 'Promise :name something back.',
            'return_button' => 'Make one for :name',
            'report' => 'Something wrong with this voucher? Report it',
            'report_confirm' => 'Report this voucher? Someone from GiftCoves will look at it.',
            'reported' => 'Thanks. Someone will look at it.',
            'link_goes_to' => 'This link goes to',
            'link_open' => 'Open the link',
            'link_trust' => 'Wrapped by :name. Not sure? Ask them first.',
            'link_blocked' => 'This link is known to be unsafe, so we are not showing it. Ask :name for a new one.',
        ],
        'giver' => [
            'meta_title' => 'Your voucher for :name',
            'made' => 'Your voucher is ready. Now send it.',
            'send_title' => 'Send it to :name',
            'send_lead' => 'Only someone with this link can open it.',
            'whatsapp' => 'Send on WhatsApp',
            'copy' => 'Copy link',
            'copied' => 'Copied',
            'share_text' => 'I have something for you. Open it here: :url',
            'this_page' => 'This page is just for you. Keep it: this is where you follow the voucher.',
            'mail_title' => 'Keep me posted',
            'mail_lead' => 'We email you the links, and a short note when :name opens it or asks for it. Only about this voucher, and you can unsubscribe in any email.',
            'mail_placeholder' => 'you@example.com',
            'mail_button' => 'Email me',
            'mailed' => 'Sent. Have a look in your inbox.',
            'made_following' => 'Your voucher is ready, and the links are in your inbox. Now send it.',
            'made_signed_in' => 'Your voucher is ready and in My vouchers. Now send it.',
            'made_existing' => 'Your voucher is ready. This address already has an account: the button in the email puts it in My vouchers. Now send it.',
            'following' => 'You\'ll get emails about this voucher.',
            'use_account' => 'Use :email',
            'not_opened' => ':name has not opened it yet.',
            'opened' => ':name opened it.',
            'asked' => ':name wants it!',
            'asked_date' => ':name wants it and suggests :date.',
            'agree_label' => 'Pick the day',
            'agree_button' => 'Set the day',
            'agreed' => 'You agreed on :date.',
            'done_button' => 'It happened',
            'withdraw_button' => 'Take it back',
            'withdraw_confirm' => 'Take this voucher back? :name will see that it\'s gone.',
            'withdrawn' => 'Taken back.',
            'another' => 'Make another',
            'all' => 'All your vouchers',
            'unwrapped' => ':name tore the paper off.',
            'wrapped_link' => 'Wrapped:',
        ],
        'refused' => [
            'made' => 'Open it first.',
            'opened' => 'You can\'t do that right now. Have a look at the ticket.',
            'redemption_requested' => 'They\'ve already asked for it, so it can\'t be taken back now.',
            'date_agreed' => 'The day is already set.',
            'fulfilled' => 'This one has already happened.',
            'expired' => 'This voucher has expired.',
            'withdrawn' => 'This voucher has been taken back.',
        ],
        'mail' => [
            'subject' => 'Your voucher for :name',
            'heading' => 'Your voucher for :name',
            'giver_line' => 'This link is just for you. Use it to see whether your voucher has been opened and to set the day.',
            'giver_button' => 'My voucher',
            'receiver_line' => 'And this is the link for :name. Only send it to them:',
            'not_you' => 'Didn\'t ask for this? Just ignore this email.',
            'claim_line' => 'This button adds the voucher to My vouchers, on any phone or computer. It works for 7 days.',
            'claim_button' => 'Add to My vouchers',
            'claim_line_receiver' => 'This button lets you use the voucher and adds it to My vouchers, on any phone or computer. It works for 7 days.',
            'claim_button_receiver' => 'Use this voucher',
        ],
    ],

    'shared' => [
        'pick_for' => 'Choose what you will give :name.',
        'pick' => 'Choose what you will give.',
        'hidden_from' => ':name does not see what you choose. The others do see what is already taken.',
        'hidden_anon' => 'Whoever made the list does not see what you choose. The others do see what is already taken.',
        'others_see' => 'The others see what is already taken, so nobody buys the same thing.',
        'group_for' => 'You are giving :name one gift together.',
        'group' => 'You are giving one gift together.',
        'group_vote' => 'Vote for the one to get.',
        'group_pot' => 'Say what you want to chip in.',
        'no_account' => 'You can look without an account. When you choose something, we ask for your email address, so you can still undo it later.',
        'free_all' => 'All still free',
        'free_some' => ':free of :total still free',
        'free_none' => 'Everything is taken',
    ],
];
