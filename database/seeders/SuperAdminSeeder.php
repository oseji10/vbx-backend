<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Creates (or updates) the default super admin from .env:
 *
 *   SUPER_ADMIN_EMAIL=admin@thevbx.com.ng
 *   SUPER_ADMIN_PASSWORD=a-strong-password
 *
 * Run:  php artisan db:seed --class=SuperAdminSeeder --force
 *
 * Re-running it resets that account's password to SUPER_ADMIN_PASSWORD,
 * so it doubles as a "forgot the admin password" recovery.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('admin.super_admin');

        if (empty($cfg['email']) || empty($cfg['password'])) {
            throw new RuntimeException('Set SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD in .env (then run php artisan config:clear).');
        }

        if (strlen($cfg['password']) < 8) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD must be at least 8 characters.');
        }

        $now = now();

        // Role
        $roleId = DB::table('roles')->where('roleName', $cfg['role'])->value('roleId');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'roleName' => $cfg['role'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Facility
        $facilityId = DB::table('facilities')->where('facilityCode', $cfg['facility_code'])->value('facilityId');
        if (! $facilityId) {
            $facilityId = DB::table('facilities')->insertGetId([
                'facilityName' => $cfg['facility_name'],
                'facilityCode' => $cfg['facility_code'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // User
        $user = User::query()->firstOrNew(['email' => strtolower(trim($cfg['email']))]);
        $isNew = ! $user->exists;

        $user->forceFill([
            'firstName' => $user->firstName ?: $cfg['first_name'],
            'lastName' => $user->lastName ?: $cfg['last_name'],
            'phoneNumber' => $user->phoneNumber ?: $cfg['phone'],
            'password' => Hash::make($cfg['password']),
            'role' => $roleId,
            'facilityId' => $user->facilityId ?: $facilityId,
            'status' => 'active',
            'email_verified_at' => $user->email_verified_at ?: $now,
        ])->save();

        $this->command?->info(($isNew ? 'Created' : 'Updated').' super admin: '.$user->email);
    }
}
