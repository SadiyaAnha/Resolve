@extends('layouts.app')

@section('title', 'Announcements')

@php($isAdmin = auth()->user()->isAdmin())

@section('content')
    <div class="page-head">
        <h1>Announcements</h1>
    </div>

    @if ($isAdmin)
        <p class="lede">
            Post a notice for a date range. It appears as a banner only while it is active, and disappears by itself
            after the end date. Leave a scope empty to make it campus-wide.
        </p>

        <form method="POST" action="{{ route('announcements.store') }}" class="form form-wide" novalidate>
            @csrf

            <label for="title">Title</label>
            <input id="title" name="title" type="text" maxlength="150" value="{{ old('title') }}">
            @error('title') <p class="field-error">{{ $message }}</p> @enderror

            <label for="body">Message</label>
            <textarea id="body" name="body" rows="4" maxlength="2000">{{ old('body') }}</textarea>
            @error('body') <p class="field-error">{{ $message }}</p> @enderror

            <label for="starts_at">Starts</label>
            <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}">
            @error('starts_at') <p class="field-error">{{ $message }}</p> @enderror

            <label for="ends_at">Ends</label>
            <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}">
            @error('ends_at') <p class="field-error">{{ $message }}</p> @enderror

            <label for="location_scope">Location scope (optional)</label>
            <input id="location_scope" name="location_scope" type="text" maxlength="150"
                   placeholder="For example: Building 4" value="{{ old('location_scope') }}">
            @error('location_scope') <p class="field-error">{{ $message }}</p> @enderror

            <label for="department_scope">Department scope (optional)</label>
            <input id="department_scope" name="department_scope" type="text" maxlength="100"
                   placeholder="For example: IT" value="{{ old('department_scope') }}">
            @error('department_scope') <p class="field-error">{{ $message }}</p> @enderror

            <button type="submit" class="button">Post announcement</button>
        </form>

        <h2 class="section-title">All announcements</h2>

        @if ($announcements->isEmpty())
            <p class="empty">No announcements yet.</p>
        @else
            <table class="issues">
                <thead>
                    <tr>
                        <th scope="col">Announcement</th>
                        <th scope="col">Scope</th>
                        <th scope="col">Window</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($announcements as $announcement)
                        <tr>
                            <td>
                                <strong>{{ $announcement->title }}</strong>
                                <div class="muted">{{ \Illuminate\Support\Str::limit($announcement->body, 120) }}</div>
                            </td>
                            <td>{{ $announcement->scopeLabel() }}</td>
                            <td>{{ $announcement->starts_at->format('M j, Y g:i A') }} to {{ $announcement->ends_at->format('M j, Y g:i A') }}</td>
                            <td><span class="tag announcement-{{ strtolower($announcement->status()) }}">{{ $announcement->status() }}</span></td>
                            <td>
                                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}"
                                      onsubmit="return confirm('Delete this announcement?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button button-danger button-small">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @else
        <p class="lede">Current notices from campus administration.</p>

        @forelse ($announcements as $announcement)
            <article class="announcement">
                <strong>{{ $announcement->title }}</strong>
                @unless ($announcement->isCampusWide())
                    <span class="tag tag-reporter">{{ $announcement->scopeLabel() }}</span>
                @endunless
                <p>{{ $announcement->body }}</p>
                <p class="muted">Published: {{ $announcement->starts_at->format('M j, Y g:i A') }}</p>
            </article>
        @empty
            <p class="empty">There are no active announcements right now.</p>
        @endforelse
    @endif
@endsection
