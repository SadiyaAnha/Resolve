<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreResolutionReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submitReport', $this->route('issue'));
    }

    public function rules(): array
    {
        return [
            'problem' => ['required', 'string', 'max:1000'],
            'cause' => ['required', 'string', 'max:1000'],
            'action_taken' => ['required', 'string', 'max:1000'],
            'confirm_resolved' => ['accepted'],
            'confirm_tested' => ['accepted'],
            'confirm_evidence' => ['accepted'],
            'confirm_no_further_action' => ['accepted'],
            'evidence' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'accepted' => 'Please tick this box to confirm.',
            'evidence.required' => 'Attach a picture as evidence.',
            'evidence.image' => 'The evidence must be a picture (JPG, PNG or WEBP).',
            'evidence.max' => 'The picture must be 5 MB or smaller.',
        ];
    }
}
