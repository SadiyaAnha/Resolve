<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * A datetime-local input sends wall-clock time with no offset. Read it in the app timezone
     * (the same one now() uses), so "now" in the form is never shifted.
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = Carbon::parse($data[$field], config('app.timezone'));
        }

        return $key === null ? $data : data_get($data, $key, $default);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'body' => ['required', 'string', 'min:5', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'location_scope' => ['nullable', 'string', 'max:150'],
            'department_scope' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'starts_at' => 'start date',
            'ends_at' => 'end date',
            'location_scope' => 'location',
            'department_scope' => 'department',
        ];
    }

    public function messages(): array
    {
        return ['ends_at.after_or_equal' => 'The end date must be the same as or later than the start date.'];
    }
}
