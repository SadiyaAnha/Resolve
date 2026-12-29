@extends('layouts.app')

@section('title', "Messages with {$person->name}")

@section('content')
    <p class="back"><a href="{{ route('messages.index') }}">← Messages</a></p>

    <div class="page-head">
        <h1>@include('profile._link', ['person' => $person]) <span class="tag">{{ ucfirst($person->role->role_name) }}</span></h1>
    </div>

    <section class="block">
        @if ($messages->hasMorePages())
            <p class="muted"><a href="{{ $messages->nextPageUrl() }}">Older messages</a></p>
        @endif

        <ol class="chat" aria-label="Conversation with {{ $person->name }}">
            @forelse ($messages as $message)
                <li @class(['chat-message', 'mine' => $message->isFrom(auth()->user())])>
                    <span class="visually-hidden">{{ $message->isFrom(auth()->user()) ? 'You' : $person->name }}:</span>
                    <p>{{ $message->body }}</p>
                    <time class="muted" datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('j M Y, g:i a') }}</time>
                </li>
            @empty
                <li class="muted">No messages yet. Say hello.</li>
            @endforelse
        </ol>

        @if (! $messages->onFirstPage())
            <p class="muted"><a href="{{ $messages->previousPageUrl() }}">Newer messages</a></p>
        @endif

        <form method="POST" action="{{ route('messages.store', $person) }}" class="form comment-form" id="newest">
            @csrf
            <label for="body">Your message</label>
            <textarea id="body" name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea>
            @error('body') <p class="field-error">{{ $message }}</p> @enderror
            <button type="submit" class="button">Send</button>
        </form>
    </section>
@endsection
