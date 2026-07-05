<?php

return [
    'booking' => [
        'slot_capacity' => env('WORKSHOP_BOOKING_SLOT_CAPACITY', 1),
    ],
    'demo' => [
        'operational_months' => env('WORKSHOP_DEMO_OPERATIONAL_MONTHS', 24),
        'service_target' => env('WORKSHOP_DEMO_SERVICE_TARGET', 700),
        'customer_target' => env('WORKSHOP_DEMO_CUSTOMER_TARGET', 280),
        'login_customer_target' => env('WORKSHOP_DEMO_LOGIN_CUSTOMER_TARGET', 24),
    ],
];
