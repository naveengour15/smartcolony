<?php

namespace Database\Seeders;

use App\Models\SuperAdmin\SuperAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('superadmin.email');
        $password = config('superadmin.password');

        if (! $email && ! $password) {
            $this->command?->warn('Super-admin not created. Configure SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD, then run the SuperAdminSeeder.');

            return;
        }

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $password || strlen((string) $password) < 12) {
            throw new InvalidArgumentException('Set SUPER_ADMIN_EMAIL to a valid email and SUPER_ADMIN_PASSWORD to at least 12 characters.');
        }

        SuperAdmin::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('superadmin.name'),
                'password' => Hash::make($password),
                'is_active' => true,
            ]
        );

        $this->command?->info('Super-admin account is ready.');
    }
}
