<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo accounts — every password is "password". Change them before any real use. */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Store Manager', 'email' => 'admin@crc.test', 'employee_id' => '10001', 'role' => Role::Admin],
            ['name' => 'C. Reyes', 'email' => 'reyes@crc.test', 'employee_id' => '88412', 'role' => Role::Cashier],
            ['name' => 'M. Santos', 'email' => 'santos@crc.test', 'employee_id' => '88413', 'role' => Role::Cashier],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(['email' => $account['email']], $account + ['password' => 'password', 'is_active' => true]);
        }
    }
}
