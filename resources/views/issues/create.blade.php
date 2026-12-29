@extends('layouts.app')

@section('title', 'Report an issue')

@section('content')
    <h1>Report an issue</h1>

    <div class="report-layout">
        <form method="POST" action="{{ route('issues.store') }}" class="form form-wide" novalidate>
            @csrf
            @if ($draft)
                <input type="hidden" name="draft_id" value="{{ $draft->id }}">
            @endif

            <label for="title">Title</label>
            <input id="title" name="title" type="text" maxlength="120" value="{{ old('title', $draft?->title) }}">
            @error('title') <p class="field-error">{{ $message }}</p> @enderror

            <label for="location_details">Location</label>
            <input id="location_details" name="location_details" type="text" maxlength="150"
                   placeholder="Building, floor and room" value="{{ old('location_details', $draft?->location_details) }}">
            @error('location_details') <p class="field-error">{{ $message }}</p> @enderror

            <label for="category_text">Category (optional)</label>
            <input id="category_text" name="category_text" type="text" maxlength="60"
                   placeholder="For example: IT, electrical, cleanliness" value="{{ old('category_text', $draft?->category_text) }}">
            @error('category_text') <p class="field-error">{{ $message }}</p> @enderror

            <label for="description">What is wrong?</label>
            <textarea id="description" name="description" rows="6" maxlength="2000">{{ old('description', $draft?->description) }}</textarea>
            @error('description') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-actions">
                <button type="submit" class="button">Submit issue</button>
                <button type="submit" class="button button-quiet" formaction="{{ route('issues.drafts.store') }}">Save as draft</button>
            </div>
        </form>

        @include('issues._drafts')
    </div>
@endsection
