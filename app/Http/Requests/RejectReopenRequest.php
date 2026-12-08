<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectReopenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('reopenRequest'));
    }

    public function rules(): array
    {
        return [
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'review_note.required' => 'Give a reason for rejecting, so the reporter understands.',
            'review_note.min' => 'Please give a little more detail (at least 5 characters).',
        ];
    }
}