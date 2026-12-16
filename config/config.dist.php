<?php

return  [
    'debug' => true,

    'calendar' => [
        'url' => '...',  // REQUIRED, string
        // An event relevant for evcc MUST start its summary whith this
        // Add. settings in event description must also start with this, see README.md
        'summary-start' => '::'        // string
        // 'summary-start' => 'Auto:'  // string
    ],

    // Start planning evcc charging only if the next event is more than 'planning' hours in the future.
    // evcc holds "late charge" since v0.321.0 regardless of whether there is enough PV available.
    // This example setting of 2 days means
    // - If the next event is more than 2 days in the future disable evcc planning at all
    // - send the next plan to evcc only inside the 2 days window
    'planning-start' => 2 * 24,  // hours; default 0 means the next plan is send always

    // Uncomment and maintain for frontend basic auth
    // 'frontend' => [
    //     'user' => '...',  // string
    //     // php -r 'echo md5("password");'
    //     'hash' => '...'   // string
    // ],

    // Default
    // 'evcc' => [
    //     'host' => 'localhost',  // string
    //     'port' => 7070,         // int
    // ],

    // Only needed if you want to make sure the phases will be set automatic
    // 'loadpoint' => [
    //     // Which charging point should be controlled
    //     'number' => '...',  // REQUIRED, int
    //     // Max. phases, 0 - automatic switching
    //     'phases' => 0  // int, default 0
    // ],

    'vehicle' => [
        // Somethig like "db:2", find it in your evcc UI: Configuration > Vehicles > Edit > (?)
        'db'          => '...', // REQUIRED, string
        'capacity'    => 28.9,  // kWh, float
        'consumption' => 16.6,  // kWh / 100 km, float
        // If an event is configured with a range in km, this SOC should be left after the km driven
        'min-soc' => 20  // percent, int
    ],

    'precondition' => [
        // FALSE is recommended for dynamic traiffs, but it doesn’t matter with fixed-price tariffs either
        'continuous' => false,  // bool

        // Switch from charging "late all" to charging "late" if next plan is less "switch" hours from now
        // (run all day with "late all" e.g. for PV charging and switch below 12 h to "late 15 min.")
        // Charge late all > 12 h for max. PV usage
        'switch' => 12,  // Hours, float

        // Late charging: 15 mins
        'late' => 0.25,  // Hours, float
    ],

];
