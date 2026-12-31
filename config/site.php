<?php

return [

    /*
    |--------------------------------------------------------------------------
    | How to reach Pothik
    |--------------------------------------------------------------------------
    |
    | Shown on the contact page and in the footer. Anything left empty is
    | left off the page rather than shown as "not available".
    |
    */

    'contact' => [
        'email' => env('SITE_EMAIL'),
        'phone' => env('SITE_PHONE'),
        'address' => env('SITE_ADDRESS'),
        'facebook' => env('SITE_FACEBOOK'),
        'youtube' => env('SITE_YOUTUBE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Topping up a wallet
    |--------------------------------------------------------------------------
    |
    | The numbers people send money to. A moderator checks each payment by
    | hand before it is added. Without a number the method is not offered,
    | and with none at all the top-up form is switched off.
    |
    */

    'wallet' => [
        'methods' => [
            'bkash' => ['label' => 'bKash', 'number' => env('WALLET_BKASH_NUMBER')],
            'nagad' => ['label' => 'Nagad', 'number' => env('WALLET_NAGAD_NUMBER')],
            'rocket' => ['label' => 'Rocket', 'number' => env('WALLET_ROCKET_NUMBER')],
        ],

        // In taka.
        'min_topup' => 50,
        'max_topup' => 50000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ads
    |--------------------------------------------------------------------------
    |
    | What one day of an ad costs, in paisa, and the lengths on offer.
    |
    */

    'ads' => [
        'price_per_day' => (int) env('AD_PRICE_PER_DAY', 5000),
        'days' => [3, 7, 15, 30],
    ],

];
