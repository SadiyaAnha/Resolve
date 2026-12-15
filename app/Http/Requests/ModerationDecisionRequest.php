<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** The reason box on a report. Hiding and ignoring both need one. */
class ModerationDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('report'));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Write a reason for your decision.',
            'reason.min' => 'Please give a little more detail (at least 5 characters).',
        ];
    }
}