<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitReopenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('requestReopen', $this->route('issue'));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:400'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tell us why the issue is still unresolved.',
            'reason.min' => 'Please give a little more detail (at least 10 characters).',
        ];
    }
}