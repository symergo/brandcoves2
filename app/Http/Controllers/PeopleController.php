<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecipientType;
use App\Services\Seo\PageMeta;
use App\Services\Social\MyPeople;
use App\Support\CurrentMarket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My people": everybody you buy for, saved people and friends on one list.
 *
 * Open to guests, who get what the page is for and a way to sign in, the way
 * the lists page and Secret Friend do: a link to this page in a menu or an
 * email should never land somebody on a bare login form. Nothing about anybody
 * is sent to a guest. Never indexed: it is a page about one account's people.
 *
 * The merge itself is in {@see MyPeople}; see docs/features/my-people.md for
 * why there is one page rather than two.
 */
class PeopleController extends Controller
{
    public function index(Request $request, CurrentMarket $current, MyPeople $people): Response
    {
        app(PageMeta::class)->set(title: __('site.people.title'), robots: 'noindex, nofollow');

        $user = $request->user();

        // Both sign-ins end in intended(): somebody who logs in to add a person
        // comes back here, not on Mijn Coves (2026-12-29).
        if ($user === null) {
            $request->session()->put('url.intended', $current->url('people'));
        }

        return Inertia::render('People/Index', [
            'isSignedIn' => $user !== null,
            'people' => $user === null ? [] : $people->for($user, $current),
            'settings' => $user === null ? null : $people->settings($user),
            /*
             * The closed vocabulary for "who is it to you", the same one Find
             * a gift offers. Stored as its value ("mother") so Find a gift and
             * the gift landing pages read it without guessing; a relationship
             * typed elsewhere as free text still shows as typed.
             */
            'relationships' => RecipientType::options(),
        ]);
    }
}
