<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /** Local demo accounts only. Every account uses the password "password". */
    public function run(): void
    {
        $accounts = [
            ['Sadia Rahman', 'student@campus.test', Role::STUDENT],
            ['Tanvir Hasan', 'student2@campus.test', Role::STUDENT],
            ['Karim Uddin', 'staff@campus.test', Role::STAFF],
            ['Nusrat Jahan', 'staff2@campus.test', Role::STAFF],
        ];

        foreach ($accounts as [$name, $email, $roleName]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role_id' => Role::where('role_name', $roleName)->value('id'),
            ]);
        }
    }
}
