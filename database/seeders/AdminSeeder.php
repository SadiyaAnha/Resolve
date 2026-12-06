<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /** The single fixed admin account. Admins cannot be created through sign-up. */
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@gmail.com'], [
            'name' => 'Admin',
            'password' => '1234',
            'role_id' => Role::where('role_name', Role::ADMIN)->value('id'),
        ]);
    }
}
