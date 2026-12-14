<?php

/*
|--------------------------------------------------------------------------
| Emergency resources
|--------------------------------------------------------------------------
|
| The numbers a person can call when something goes wrong, and the
| services that can help.
|
| **These are configured locally, not fetched.** There is no live
| lookup of an emergency number, because a number that cannot be
| verified at the moment it is needed is worse than one that was
| checked by a person and dated.
|
| Every entry carries the date it was last checked and where it came
| from, and the page shows both. An entry older than a year is
| flagged as needing a review rather than being quietly presented as
| current.
|
| To add a country, copy a block and change the values. Keep
| `reviewed_at` honest: it is the date somebody last confirmed the
| numbers are right.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | The default country
    |--------------------------------------------------------------------------
    |
    | The country whose resources are shown when a trip does not name
    | one. The trip's destination decides the rest.
    |
    */

    'default_country' => 'BD',

    /*
    |--------------------------------------------------------------------------
    | How long a number is considered current
    |--------------------------------------------------------------------------
    |
    | After this many days an entry is shown with a "needs a review"
    | mark. It is not hidden — an old number is still more useful than
    | no number, as long as the reader knows how old it is.
    |
    */

    'review_after_days' => 365,

    /*
    |--------------------------------------------------------------------------
    | The countries
    |--------------------------------------------------------------------------
    |
    | `emergency` — the numbers to call in an emergency.
    | `resources` — the places that can help, and what they are.
    |
    */

    'countries' => [

        'BD' => [
            'name' => 'Bangladesh',
            'reviewed_at' => '2026-06-01',
            'source' => 'National Emergency Service Directory, Bangladesh (999 is the common emergency number; 109 and 333 are the general and women-and-children helplines).',

            'emergency' => [
                [
                    'label' => 'National emergency',
                    'number' => '999',
                    'note' => 'Police, fire service and ambulance, all on one number.',
                ],
                [
                    'label' => 'Police',
                    'number' => '999',
                    'note' => 'The same number reaches the police.',
                ],
                [
                    'label' => 'Fire and rescue',
                    'number' => '999',
                    'note' => 'The same number reaches the fire service.',
                ],
                [
                    'label' => 'Ambulance',
                    'number' => '999',
                    'note' => 'The same number reaches the ambulance service.',
                ],
                [
                    'label' => 'Women and children helpline',
                    'number' => '109',
                    'note' => 'A national helpline, free, in every district.',
                ],
                [
                    'label' => 'General helpline',
                    'number' => '333',
                    'note' => 'Government information and complaints.',
                ],
            ],

            'resources' => [
                [
                    'label' => 'Tourist police',
                    'number' => '01555555155',
                    'note' => 'A separate unit for travellers. Coverage varies by district — ask locally.',
                    'kind' => 'police',
                ],
                [
                    'label' => 'Bangladesh Red Crescent Society',
                    'number' => '02-8351514',
                    'note' => 'The national humanitarian organisation, with first aid and ambulance support.',
                    'kind' => 'medical',
                ],
                [
                    'label' => 'Coast Guard',
                    'number' => '999',
                    'note' => 'For emergencies at sea and on the coast.',
                    'kind' => 'rescue',
                ],
                [
                    'label' => 'Mountain rescue',
                    'number' => null,
                    'note' => 'There is no single national mountain rescue number. In the Hill Tracts ask the local resort or tour operator for the nearest rescue team before you go.',
                    'kind' => 'rescue',
                ],
            ],
        ],

        'NP' => [
            'name' => 'Nepal',
            'reviewed_at' => '2026-06-01',
            'source' => 'Nepal Police emergency numbers (100 is the police emergency line, 102 is ambulance, 103 is fire).',

            'emergency' => [
                [
                    'label' => 'Police',
                    'number' => '100',
                    'note' => 'The police emergency number, from any phone.',
                ],
                [
                    'label' => 'Ambulance',
                    'number' => '102',
                    'note' => 'Free ambulance service.',
                ],
                [
                    'label' => 'Fire',
                    'number' => '103',
                    'note' => 'The fire service.',
                ],
                [
                    'label' => 'Tourist police',
                    'number' => '1144',
                    'note' => 'A dedicated line for visitors, in English, Japanese and Chinese.',
                ],
            ],

            'resources' => [
                [
                    'label' => 'Nepal Tourism Board',
                    'number' => null,
                    'note' => 'Can put you in touch with a licensed trekking guide and local rescue services.',
                    'kind' => 'tourism',
                ],
            ],
        ],

        'IN' => [
            'name' => 'India',
            'reviewed_at' => '2026-06-01',
            'source' => 'Indian emergency numbers (112 is the single emergency number, 108 for ambulance).',

            'emergency' => [
                [
                    'label' => 'National emergency',
                    'number' => '112',
                    'note' => 'Police, fire and ambulance, all on one number.',
                ],
                [
                    'label' => 'Ambulance',
                    'number' => '108',
                    'note' => 'The emergency medical service.',
                ],
                [
                    'label' => 'Tourist helpline',
                    'number' => '1363',
                    'note' => 'A multilingual tourist helpline run by the state tourism departments.',
                ],
            ],

            'resources' => [
                [
                    'label' => 'State tourist helplines',
                    'number' => '1363',
                    'note' => 'Each state runs its own; 1363 reaches the tourist helpline for many states.',
                    'kind' => 'tourism',
                ],
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | The place names we recognise
    |--------------------------------------------------------------------------
    |
    | A trip's destination is free text, so it is matched against the
    | places we know to work out which country a trip is in. A place
    | we do not recognise falls back to the default country, and the
    | page says which one it used.
    |
    */

    'places' => [
        'BD' => [
            'dhaka', 'chattogram', 'chittagong', 'cox\'s bazar', 'coxs bazar',
            'sylhet', 'sreemangal', 'moulvibazar', 'khulna', 'rangpur',
            'rajshahi', 'barishal', 'bandarban', 'sajek', 'saint martin',
            "saint martin's", 'teknaf', 'sundarbans', 'jaflong', 'tangail',
            'kuakata', 'patenga', 'nilgiri', 'madaripur', 'sreemangal',
        ],
        'NP' => [
            'kathmandu', 'pokhara', 'chitwan', 'bhaktapur', 'lumbini',
            'namche bazaar', 'annapurna', 'mustang', 'manaslu', 'everest',
        ],
        'IN' => [
            'delhi', 'mumbai', 'kolkata', 'chennai', 'bengaluru', 'bangalore',
            'jaipur', 'udaipur', 'agra', 'leh', 'ladakh', 'goa', 'kerala',
            'rishikesh', 'manali', 'shimla', 'darjeeling', 'andaman',
        ],
    ],

];
