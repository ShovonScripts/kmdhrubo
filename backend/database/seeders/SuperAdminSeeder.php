<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@kmdhrubo.com');
        $name = (string) env('ADMIN_NAME', 'KM Dhrubo');

        $existing = User::where('email', $email)->first();

        if (! $existing) {
            $password = app()->environment('local')
                ? 'password'
                : Str::random(24);

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'is_active' => true,
                'timezone' => 'Asia/Dhaka',
                'email_verified_at' => now(),
            ]);

            $user->assignRole('Super Admin');

            Profile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'display_name' => $name,
                    'headline' => 'Journalist, Researcher & Author',
                    'designations' => ['Journalist', 'Researcher', 'Author', 'Talk Show Host', 'Photographer'],
                    'short_bio' => '[PLACEHOLDER] Editorial bio for KM Dhrubo.',
                    'location' => 'Dhaka, Bangladesh',
                    'public_email' => $email,
                ]
            );

            if ($this->command && app()->environment('local')) {
                $this->command->info("Local Super Admin seeded: {$email} / {$password}");
            } elseif ($this->command) {
                $this->command->warn("Super Admin seeded: {$email} (one-time password generated; reset via CLI).");
            }
        }
    }
}
