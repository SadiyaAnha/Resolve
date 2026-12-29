<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Feature 19: the report overlay. Used for both posts and comments. */
class StoreContentReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('report', $this->route('comment') ?? $this->route('issue'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Give the problem a short title.',
            'description.required' => 'Describe the problem, so the admins can judge it.',
            'description.min' => 'Please give a little more detail (at least 10 characters).',
        ];
    }
}
