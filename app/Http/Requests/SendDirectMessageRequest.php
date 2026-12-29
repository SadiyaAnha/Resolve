<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendDirectMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('message', $this->route('user'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['body.required' => 'Write a message first.'];
    }
}
