<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIssueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('issue'));
    }

    public function rules(): array
    {
        $allowed = $this->route('issue')->nextStatusesFor($this->user());

        return [
            'status' => ['required', 'string', Rule::in($allowed)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['status.in' => 'The issue cannot move to that status from where it is now.'];
    }
}
