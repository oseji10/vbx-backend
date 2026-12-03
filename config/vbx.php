<?php

// VBX 2027 — The Vision Board Experience.
// Single source of truth for event details, capacity and the registration deadline.
// Registration controllers, emails, tickets and the dashboard all read from here.

return [
    'name' => 'The Vision Board Experience',
    'short_name' => 'VBX 2027',
    'tagline' => 'See it. Create it. Together.',

    'date_label' => env('VBX_DATE_LABEL', 'Saturday, 5th December 2026'),
    'time_label' => env('VBX_TIME_LABEL', '9:00 a.m. – 1:00 p.m.'),
    'venue' => env('VBX_VENUE', 'Pioneers Park, Gwarinpa, Abuja'),
    'enquiries_phone' => env('VBX_ENQUIRIES_PHONE', '0806 048 5575'),
    'enquiries_name' => env('VBX_ENQUIRIES_NAME', 'Adeleke Testimony'),
    'enquiries_email' => env('VBX_ENQUIRIES_EMAIL', 'visionboardxperience@gmail.com'),
    'organiser' => env('VBX_ORGANISER', "Elohim's Arrow Ministries"),

    // Seats available. Registration auto-closes once this number is reached.
    'capacity' => (int) env('VBX_CAPACITY', 40),

    // Registration closes at the END of Thursday 3 December 2026 (Lagos time).
    'registration_closes_at' => env('VBX_REGISTRATION_CLOSES_AT', '2026-12-03 23:59:59'),
    'timezone' => env('VBX_TIMEZONE', 'Africa/Lagos'),

    // Public site, used for the "My VBX" link in ticket emails.
    'frontend_url' => env('VBX_FRONTEND_URL', 'https://thevbx.com.ng'),
];
