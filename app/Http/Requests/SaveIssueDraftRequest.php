<?php

namespace App\Http\Requests;

use App\Models\Issue;
use Illuminate\Foundation\Http\FormRequest;

/** Same length limits as StoreIssueRequest, but nothing is required. */
class SaveIssueDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Issue::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_text' => ['nullable', 'string', 'max:60'],
            'location_details' => ['nullable', 'string', 'max:150'],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ];
    }

    public function attributes(): array
    {
        return ['category_text' => 'category', 'location_details' => 'location'];
    }
}
