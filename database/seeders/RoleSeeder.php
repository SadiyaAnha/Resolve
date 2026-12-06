<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([Role::STUDENT, Role::STAFF, Role::ADMIN] as $roleName) {
            Role::firstOrCreate(['role_name' => $roleName]);
        }
    }
}
