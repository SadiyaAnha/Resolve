<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Feature 19: the reason an admin writes in the delete overlay. Used for both posts and comments. */
class DeleteContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('directDelete', $this->route('comment') ?? $this->route('issue'));
    }

    public function rules(): array
    {
        // 180 characters, so the whole reason fits in the author's notification (255 at most).
        return [
            'reason' => ['required', 'string', 'min:5', 'max:180'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Write a reason. The author will see it.',
            'reason.min' => 'Please give a little more detail (at least 5 characters).',
        ];
    }
}
