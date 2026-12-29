<?php

// Settings specific to the Vaishali Book Centre site.
return [
    // Where new enquiries are emailed. Leave empty to only store them.
    'enquiry_notify_email' => env('ENQUIRY_NOTIFY_EMAIL'),

    // Dates are stored in UTC and shown in this time zone (->local() on any date).
    'timezone' => 'Asia/Kolkata',

    // Shown on the contact page and in the footer.
    'phone' => '074001 34035',
    'address' => 'Shop No. 5, Bullion House, 115/121, Mumbadevi Road, next to Sharda Restaurant, Mumbadevi Area, Pydhonie, Bhuleshwar, Mumbai, Maharashtra 400003',
];
