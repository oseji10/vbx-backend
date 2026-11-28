<?php

// Default super admin, created/updated by: php artisan db:seed --class=SuperAdminSeeder
// Values come from .env so no credentials live in the code or the repo.

return [
    'super_admin' => [
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
        'first_name' => env('SUPER_ADMIN_FIRST_NAME', 'Super'),
        'last_name' => env('SUPER_ADMIN_LAST_NAME', 'Admin'),
        'phone' => env('SUPER_ADMIN_PHONE'),
        'role' => 'super_admin',
        'facility_name' => env('SUPER_ADMIN_FACILITY_NAME', 'VBX 2027'),
        'facility_code' => env('SUPER_ADMIN_FACILITY_CODE', 'VBX-HQ'),
    ],
];
