<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AnnouncementFactory extends Factory
{
    /** Active by default: started an hour ago, ends in a day. */
    public function definition(): array
    {
        return [
            'title' => 'Water shutdown',
            'body' => 'Water will be off in the main campus for maintenance.',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
            'location_scope' => null,
            'department_scope' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subDays(3), 'ends_at' => now()->subDay()]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => ['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(3)]);
    }
}
