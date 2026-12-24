<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

// Login accounts come from .env. There is no public sign-up.
class StaffUserSeeder extends Seeder
{
    // Sample passwords that are fine on a developer machine but never on the live server.
    private const SAMPLE_PASSWORDS = [
        'savannah-owner',
        'savannah-reception',
        'owner-password',
        'reception-password',
        'password',
        'changeme',
    ];

    public function run(): void
    {
        $staff = [
            [
                'role' => 'owner',
                'name' => 'Owner',
                'email' => env('OWNER_EMAIL'),
                'password' => env('OWNER_PASSWORD'),
            ],
            [
                'role' => 'receptionist',
                'name' => 'Receptionist',
                'email' => env('RECEPTION_EMAIL'),
                'password' => env('RECEPTION_PASSWORD'),
            ],
        ];

        if (app()->environment('production')) {
            foreach ($staff as $row) {
                if (! empty($row['password']) && in_array($row['password'], self::SAMPLE_PASSWORDS, true)) {
                    // Do not put the password value in the message or the log.
                    throw new RuntimeException('StaffUserSeeder refused to run in production with a sample password. Set strong OWNER_PASSWORD and RECEPTION_PASSWORD values in .env.');
                }
            }
        }

        foreach ($staff as $row) {
            if (empty($row['email']) || empty($row['password'])) {
                continue;
            }

            User::updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'role' => $row['role'],
                    'restaurant_id' => Restaurant::defaultId(),
                    'password' => $row['password'],
                ]
            );
        }
    }
}
