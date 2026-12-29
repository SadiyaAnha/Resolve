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
            'location_details' => ['nullable', 'string', 'max:150', 'required_without:campus_id'],
            'campus_id' => ['nullable', 'integer', 'exists:campuses,id', 'required_with:building_id,floor_id,room_id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id', 'required_with:campus_id,floor_id,room_id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id', 'required_with:campus_id,building_id,room_id'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id', 'required_with:campus_id,building_id,floor_id'],
        ];
    }

    protected function passedValidation(): void
    {
        $v=$this->validated();
        if (!empty($v['campus_id']) && !empty($v['building_id']) && !empty($v['floor_id']) && !empty($v['room_id'])) {
            $valid=\App\Models\Building::where('id',$v['building_id'])->where('campus_id',$v['campus_id'])->exists()
                && \App\Models\Floor::where('id',$v['floor_id'])->where('building_id',$v['building_id'])->exists()
                && \App\Models\Room::where('id',$v['room_id'])->where('floor_id',$v['floor_id'])->exists();
            if (!$valid) throw \Illuminate\Validation\ValidationException::withMessages(['room_id'=>'The selected campus, building, floor and room do not belong together.']);
        } elseif (!empty($v['campus_id']) || !empty($v['building_id']) || !empty($v['floor_id']) || !empty($v['room_id'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['room_id'=>'Select a complete campus, building, floor and room path.']);
        }
    }

    public function messages(): array
    {
        return [
            'campus_id.required_with' => 'Please select a campus.',
            'building_id.required_with' => 'Please select a building.',
            'floor_id.required_with' => 'Please select a floor.',
            'room_id.required_with' => 'Please select a room.',
            'location_details.required_without' => 'Please select a complete campus location or enter a location.',
        ];
    }

    public function attributes(): array
    {
        return [
            'campus_id' => 'campus',
            'building_id' => 'building',
            'floor_id' => 'floor',
            'room_id' => 'room',
            'category_text' => 'category',
            'location_details' => 'location',
        ];
    }
}
