<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveReopenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('reopenRequest'));
    }

    public function rules(): array
    {
        return [
            'review_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}