<?php

/*
|--------------------------------------------------------------------------
| The plans
|--------------------------------------------------------------------------
|
| What a person may do on TourMate, and what it costs.
|
| **The plans live in a config file, not in the database.** A plan is
| not something a traveller creates, edits or deletes — it is part of
| the shape of the product, the way the emergency numbers are. Keeping
| it here means the entitlements are the same on every environment and
| that a limit can never be quietly edited out of the database by
| somebody with a stray SQL statement.
|
| The *subscription* — who has paid, until when, whether it was
| cancelled — is the part that changes, so that lives in the database.
| The plan it points at lives here.
|
| Every limit is an integer count. `null` means **no limit**. A limit
| of `0` means the feature is not on that plan at all — which is a
| different thing from "unlimited", and is why the two are not the
| same value.
|
| Amounts are in **minor units** — paisa for the taka — because money
| is never a float anywhere else in this project. `990` taka is
| `99000`.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Whether subscriptions are switched on
    |--------------------------------------------------------------------------
    |
    | Off for now: every person gets the Premium plan, the pricing and
    | subscription pages are not registered, and the menu hides the
    | Subscription link. The billing code, tables and webhook are kept,
    | so switching this back on brings the paid plans back unchanged.
    |
    */

    'enabled' => (bool) env('SUBSCRIPTIONS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | The currency the plans are priced in
    |--------------------------------------------------------------------------
    |
    | The taka, because that is where the trips are. A plan priced in
    | a currency the person does not recognise is a plan nobody buys.
    |
    */

    'currency' => 'BDT',

    /*
    |--------------------------------------------------------------------------
    | The trial
    |--------------------------------------------------------------------------
    |
    | How long somebody may try the paid plan without paying.
    |
    | A trial is **one** — one row on the subscription, with no card on
    | file and no money taken. It cannot be renewed by starting a
    | second one: the subscription is looked up by person and plan, so
    | a person whose trial has ended and been cancelled cannot simply
    | start another by asking again.
    |
    | Set `days` to `0` to turn the trial off entirely.
    |
    */

    'trial_days' => 14,

    /*
    |--------------------------------------------------------------------------
    | The grace period
    |--------------------------------------------------------------------------
    |
    | How long a person keeps their paid features after a payment
    | fails, before the account drops back to the free plan.
    |
    | The person has already paid for the period they are in, so the
    | features do not vanish the moment a card expires. A card that
    | fails is usually a card that can be fixed; the person is told,
    | and the app stays as it is for a fortnight.
    |
    | During the grace period the subscription reads as **grace**, not
    | as **active** — the difference matters when somebody asks for a
    | refund, because the app has to be able to say which of the two
    | it was in.
    |
    */

    'grace_days' => 14,

    /*
    |--------------------------------------------------------------------------
    | The plans
    |--------------------------------------------------------------------------
    |
    | `key` — the machine name, stored on the subscription.
    | `name` — what the pricing page calls it.
    | `blurb` — the one line under the name.
    | `price` — the price in minor units. `0` is the free plan.
    | `interval` — `month` or `year`.
    | `limits` — what the plan allows. `null` is unlimited.
    | `features` — the bullet list on the pricing page. This is the
    |               marketing copy, and it is allowed to be generous;
    |               the `limits` above are what is actually enforced.
    |
    | **The features list is not the limit.** The page may promise
    | "unlimited trips" and the limit may say `null`, and the page may
    | promise "ten trips" and the limit may say `10` — but the limit
    | is what the server checks. The two are kept in step by a test.
    |
    */

    'plans' => [

        'free' => [
            'name' => 'Free',
            'blurb' => 'Everything you need to plan a trip with friends.',
            'price' => 0,
            'interval' => 'month',
            'sort' => 1,
            'limits' => [
                // How many trips a person may post.
                'trips' => 3,
                // How many people may be on one of their trips.
                'travellers_per_trip' => 8,
                // How many photos one trip may hold.
                'photos_per_trip' => 9,
                // How many documents may sit in one trip's vault.
                'documents_per_trip' => 5,
                // How many trips a person may be listed on as a guide.
                'guide_profiles' => 1,
                // How many properties a person may list.
                'accommodation_listings' => 2,
                // Whether the AI features are on. `false` is a switch,
                // not a count.
                'ai_features' => false,
                // Whether the expense report may be exported.
                'expense_export' => true,
                // Whether the offline bundle may be built.
                'offline_access' => true,
            ],
            'features' => [
                'Post up to 3 trips',
                'Invite up to 8 travellers per trip',
                'Group chat, polls and shared expenses',
                'Itinerary, checklists and task board',
                'Trip document vault',
                'Offline access for your trip',
                'AI itinerary drafts — try the features below',
            ],
        ],

        'premium' => [
            'name' => 'Premium',
            'blurb' => 'For the traveller who plans often and travels further.',
            'price' => 99000,
            'interval' => 'month',
            'sort' => 2,
            'limits' => [
                'trips' => null,
                'travellers_per_trip' => 30,
                'photos_per_trip' => 30,
                'documents_per_trip' => 50,
                'guide_profiles' => 3,
                'accommodation_listings' => 20,
                'ai_features' => true,
                'expense_export' => true,
                'offline_access' => true,
            ],
            'features' => [
                'Unlimited trips',
                'Invite up to 30 travellers per trip',
                'Unlimited AI itinerary drafts',
                'AI-ranked bus services with explanations',
                'Live bus and service checks',
                '30 photos and 50 documents per trip',
                'Export the full expense report',
                'Priority support',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | The order the plans are shown in
    |--------------------------------------------------------------------------
    |
    | The pricing page reads this rather than sorting the plans
    | itself, so the order is decided in one place.
    |
    */

    'order' => ['free', 'premium'],

];
