<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Where uploaded images are kept
    |--------------------------------------------------------------------------
    |
    | "local" writes to the public disk, the way this app always has.
    | "imgbb" uploads to ImgBB instead and stores the returned URL.
    |
    | This only ever applies to **public** images — avatars, trip covers,
    | trip photos, post photos, chat pictures. An ImgBB URL is readable
    | by anybody who has it, so the private vault (expense receipts and
    | trip documents) is never sent there, whatever this is set to. Those
    | stay on the private disk and keep going out through the authorized
    | download routes.
    |
    */

    'driver' => env('IMAGE_DRIVER', 'local'),

    'imgbb' => [

        // From https://api.imgbb.com/ — the account's own key. Without
        // one the driver falls back to the local disk rather than
        // failing every upload in the app.
        'key' => env('IMGBB_API_KEY'),

        'endpoint' => env('IMGBB_ENDPOINT', 'https://api.imgbb.com/1/upload'),

        // An upload is in the middle of somebody saving a form, so it
        // cannot hang there. If ImgBB is slow the image goes to the
        // local disk instead and the save still works.
        'timeout' => (int) env('IMGBB_TIMEOUT', 15),

        // How long ImgBB keeps the image, in seconds. Null means
        // forever, which is what a trip's photos need — an album that
        // deletes itself after a month is not an album.
        'expiration' => env('IMGBB_EXPIRATION') ? (int) env('IMGBB_EXPIRATION') : null,

    ],

];
