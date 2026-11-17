<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make('password'),
                'role' => 'admin',
                'created_by' => 1,
                'updated_by' => 1,
                'posted_by' => 1,
            ],
        );

        $admin->update([
            'role' => 'admin',
            'created_by' => $admin->id_user,
            'updated_by' => $admin->id_user,
            'posted_by' => $admin->id_user,
        ]);

        foreach ([
            ['username' => 'accounting', 'role' => 'accounting'],
            ['username' => 'it_support', 'role' => 'it_support'],
        ] as $account) {
            $user = User::query()->firstOrCreate(
                ['username' => $account['username']],
                [
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'created_by' => $admin->id_user,
                    'updated_by' => $admin->id_user,
                    'posted_by' => $admin->id_user,
                ],
            );

            $user->update([
                'role' => $account['role'],
                'created_by' => $admin->id_user,
                'updated_by' => $admin->id_user,
                'posted_by' => $admin->id_user,
            ]);
        }
    }
}
