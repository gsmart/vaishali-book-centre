<?php

// Settings specific to the Vaishali Book Centre site.
return [
    // Where new enquiries are emailed. Leave empty to only store them.
    'enquiry_notify_email' => env('ENQUIRY_NOTIFY_EMAIL'),

    // Password of the accounts made by TestUsersSeeder. Empty = none are made (except on a local machine).
    'test_users_password' => env('TEST_USERS_PASSWORD'),

    // Dates are stored in UTC and shown in this time zone (->local() on any date).
    'timezone' => 'Asia/Kolkata',

    // Choices on designer profiles and filters of the Design Showcase. Keep the short names once in use.
    'designer_skills' => ['sketching' => 'Hand sketching', 'cad' => 'CAD', 'rendering' => 'Rendering'],
    'design_styles' => [
        'bridal' => 'Bridal', 'traditional' => 'Traditional', 'temple' => 'Temple', 'polki' => 'Kundan and Polki',
        'contemporary' => 'Contemporary', 'minimal' => 'Minimal', 'antique' => 'Antique',
    ],

    // First values of Admin > Quote defaults. Each quote can still be changed.
    'quote' => ['advance_percent' => 50, 'commission_percent' => 10, 'days' => 10, 'revisions' => 2, 'valid_days' => 7, 'terms' => null],

    // Reading digital catalogues. Limits are per account, or per address for visitors.
    'reader' => ['pages_per_minute' => 90, 'pages_per_day' => 1500, 'max_pages' => 400, 'poppler' => env('POPPLER_PATH')],

    // Shown on the contact page and in the footer.
    'phone' => '074001 34035',
    'address' => 'Shop No. 5, Bullion House, 115/121, Mumbadevi Road, next to Sharda Restaurant, Mumbadevi Area, Pydhonie, Bhuleshwar, Mumbai, Maharashtra 400003',
];
