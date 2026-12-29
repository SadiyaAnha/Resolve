@extends('layouts.app')

@section('title', 'Report an issue')

@section('content')
    <h1>Report an issue</h1>
    <p class="lede">An admin approves every new issue before it appears on the board.</p>

    @include('similar._suggestions', ['similar' => $similar, 'myVotes' => $myVotes])

    <div class="report-layout">
        <form method="POST" action="{{ route('issues.store') }}" class="form form-wide" novalidate>
            @csrf
            @if ($draft)
                <input type="hidden" name="draft_id" value="{{ $draft->id }}">
            @endif

        {{-- Feature 3: once the student has seen the suggestions, posting again skips the check. --}}
        @if ($similar->isNotEmpty())
            <input type="hidden" name="not_a_duplicate" value="1">
        @endif

        <label for="title">Title</label>
        <input id="title" name="title" type="text" maxlength="120" value="{{ old('title', $draft?->title) }}">
        @error('title') <p class="field-error">{{ $message }}</p> @enderror

        <fieldset class="form-group"><legend>Location</legend>
            <label for="campus_id">Campus</label><select id="campus_id" name="campus_id" required><option value="">Choose campus</option>@foreach(\App\Models\Campus::orderBy('name')->get() as $campus)<option value="{{ $campus->id }}" @selected(old('campus_id', $draft?->campus_id)==$campus->id)>{{ $campus->name }}</option>@endforeach</select>
            <label for="building_id">Building</label><select id="building_id" name="building_id" required disabled><option value="">Choose building</option></select>
            <label for="floor_id">Floor</label><select id="floor_id" name="floor_id" required disabled><option value="">Choose floor</option></select>
            <label for="room_id">Room</label><select id="room_id" name="room_id" required disabled><option value="">Choose room</option></select>
            @foreach(['campus_id','building_id','floor_id','room_id'] as $field) @error($field)<p class="field-error">{{ $message }}</p>@enderror @endforeach
        </fieldset>
        <input type="hidden" name="location_details" value="{{ old('location_details', $draft?->location_details) }}">

            <label for="category_text">Category (optional)</label>
            <input id="category_text" name="category_text" type="text" maxlength="60"
                   placeholder="For example: IT, electrical, cleanliness" value="{{ old('category_text', $draft?->category_text) }}">
            @error('category_text') <p class="field-error">{{ $message }}</p> @enderror

            <label for="description">What is wrong?</label>
            <textarea id="description" name="description" rows="6" maxlength="2000">{{ old('description', $draft?->description) }}</textarea>
            @error('description') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-actions">
                <button type="submit" class="button">{{ $similar->isNotEmpty() ? 'Submit anyway, mine is different' : 'Submit issue' }}</button>
                <button type="submit" class="button button-quiet" formaction="{{ route('issues.drafts.store') }}">Save as draft</button>
            </div>
        </form>

        @include('issues._drafts')
    </div>
    <script>
    (() => {
        const fields = {
            campus_id: ['building_id', 'buildings'],
            building_id: ['floor_id', 'floors'],
            floor_id: ['room_id', 'rooms'],
        };
        const order = ['campus_id', 'building_id', 'floor_id', 'room_id'];
        const placeholders = {
            building_id: 'Choose building',
            floor_id: 'Choose floor',
            room_id: 'Choose room',
        };

        function resetSelect(id) {
            const select = document.getElementById(id);
            select.innerHTML = `<option value="">${placeholders[id]}</option>`;
            select.disabled = true;
        }

        async function load(parent) {
            const [child, level] = fields[parent];
            const parentIndex = order.indexOf(parent);
            order.slice(parentIndex + 1).forEach(resetSelect);

            const parentSelect = document.getElementById(parent);
            const select = document.getElementById(child);
            if (!parentSelect.value) return;

            const url = '{{ route('locations.children') }}'
                + '?level=' + encodeURIComponent(level)
                + '&parent_id=' + encodeURIComponent(parentSelect.value);
            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!response.ok) return;

                const items = await response.json();
                if (!Array.isArray(items) || items.length === 0) return;

                for (const item of items) {
                    select.add(new Option(item.name, item.id));
                }
                select.disabled = false;
            } catch (error) {
                // Keep the child disabled when the location endpoint is unavailable.
            }
        }

        for (const parent of Object.keys(fields)) {
            document.getElementById(parent).addEventListener('change', () => load(parent));
        }

        const oldCampus = @json(old('campus_id', $draft?->campus_id));
        const oldBuilding = @json(old('building_id', $draft?->building_id));
        const oldFloor = @json(old('floor_id', $draft?->floor_id));
        const oldRoom = @json(old('room_id', $draft?->room_id));

        async function restore() {
            if (!oldCampus) return;

            await load('campus_id');
            const building = document.getElementById('building_id');
            building.value = oldBuilding || '';
            if (!building.value) return;

            await load('building_id');
            const floor = document.getElementById('floor_id');
            floor.value = oldFloor || '';
            if (!floor.value) return;

            await load('floor_id');
            document.getElementById('room_id').value = oldRoom || '';
        }

        restore();
    })();
    </script>
@endsection
