<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', $this->route('issue'));
    }

    public function rules(): array
    {
        $currentStaffId = $this->route('issue')->currentAssignment?->staff_id;

        return [
            'staff_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function (Builder $query) {
                    $query->whereIn('role_id', Role::where('role_name', Role::STAFF)->select('id'));
                }),
                Rule::notIn([$currentStaffId ?? 0]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'staff_id.required' => 'Choose a staff member.',
            'staff_id.exists' => 'Choose a valid staff member.',
            'staff_id.not_in' => 'This staff member already has the issue.',
        ];
    }
}
