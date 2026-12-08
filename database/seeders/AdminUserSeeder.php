<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $local = app()->environment('local', 'testing');
        $email = config('app.admin_email') ?: ($local ? 'admin@example.com' : null);
        $password = config('app.admin_password') ?: ($local ? 'password' : null);

        if (! $email || ! $password) {
            $this->command->warn('No administrator created: set ADMIN_EMAIL and ADMIN_PASSWORD.');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Admin User',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $adminRole = Role::where('name', 'admin')->first();

        if ($adminRole) {
            $admin->assignRole($adminRole);
        }

        $this->command->info("Administrator ready: {$email}");
    }
}
