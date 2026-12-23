<?php

// Settings specific to the Vaishali Book Centre site.
return [
    // Where new enquiries are emailed. Leave empty to only store them.
    'enquiry_notify_email' => env('ENQUIRY_NOTIFY_EMAIL'),

    // Shown on the contact page and in the footer.
    'phone' => '074001 34035',
    'address' => 'Shop No. 5, Bullion House, 115/121, Mumbadevi Road, next to Sharda Restaurant, Mumbadevi Area, Pydhonie, Bhuleshwar, Mumbai, Maharashtra 400003',

    // Catalogue covers, in display order. Files in theme/media/catalogue-downloads.
    'catalogue_covers' => [
        'img_3871-closeup.webp', 'img_3872-closeup.webp', 'img_3873-closeup.webp',
        'img_3874-closeup.webp', 'img_3875-closeup.webp', 'img_3876-closeup.webp',
        'img_3877-closeup.webp', 'img_3878-closeup.webp', 'img_3879-closeup.webp',
    ],

    // Sample inside pages shown for every catalogue until the final artwork arrives.
    'catalogue_sample_pages' => ['01', '03', '05', '06', '07', '08', '10', '11', '12', '13', '15', '17'],
];
