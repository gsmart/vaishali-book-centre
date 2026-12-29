<?php

return [
    /*
    | Kill switch. Features named here are off whatever Admin > Features says,
    | e.g. FEATURES_OFF=reviews,email. Names are the values of App\Enums\Feature.
    */
    'off' => array_values(array_filter(array_map('trim', explode(',', (string) env('FEATURES_OFF', ''))))),
];
