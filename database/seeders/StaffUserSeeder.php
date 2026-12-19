<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Login accounts come from .env. There is no public sign-up.
class StaffUserSeeder extends Seeder
{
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

        foreach ($staff as $row) {
            if (empty($row['email']) || empty($row['password'])) {
                continue;
            }

            User::updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'role' => $row['role'],
                    'password' => $row['password'],
                ]
            );
        }
    }
}
