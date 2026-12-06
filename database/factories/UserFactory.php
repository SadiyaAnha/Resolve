<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'role_id' => fn () => $this->roleId(Role::STUDENT),
        ];
    }

    public function student(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::STUDENT)]);
    }

    public function staff(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::STAFF)]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role_id' => $this->roleId(Role::ADMIN)]);
    }

    private function roleId(string $roleName): int
    {
        return Role::firstOrCreate(['role_name' => $roleName])->id;
    }
}
