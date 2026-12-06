<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;

class StoreIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Issue::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'category_text' => ['nullable', 'string', 'max:60'],
            'location_details' => ['required', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return ['category_text' => 'category', 'location_details' => 'location'];
    }
}
