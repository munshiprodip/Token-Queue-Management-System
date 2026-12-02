<?php

return [
    'hospital_name' => env('TQMS_HOSPITAL_NAME', 'Khwaja Yunus Ali Medical College & Hospital'),
    'hospital_short_name' => env('TQMS_HOSPITAL_SHORT_NAME', 'KYAMCH'),
    'business_timezone' => env('TQMS_BUSINESS_TIMEZONE', 'Asia/Dhaka'),
    'display_freshness_seconds' => (int) env('TQMS_DISPLAY_FRESHNESS_SECONDS', 60),
    'display_poll_ms' => (int) env('TQMS_DISPLAY_POLL_MS', 2500),
];
