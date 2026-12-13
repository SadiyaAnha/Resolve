<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class IssueFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => User::factory()->student(),
            'title' => 'Projector not working',
            'description' => 'The projector in the classroom will not turn on.',
            'category_text' => 'IT',
            'location_details' => 'Building 4, Room 301',
            'severity' => 2,
            'status' => Issue::STATUS_SUBMITTED,
            'approval_status' => Issue::APPROVAL_APPROVED,
        ];
    }

    public function pendingApproval(): static
    {
        return $this->state(['approval_status' => Issue::APPROVAL_PENDING]);
    }
}
