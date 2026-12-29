@extends('layouts.app')

@section('title', 'Messages')

@section('content')
    <h1>Messages</h1>

    @if (auth()->user()->isStudent())
        <section class="block">
            <h2>Write to someone</h2>
            <form method="GET" action="{{ route('messages.index') }}" class="people-search" role="search">
                <label class="visually-hidden" for="search">Name of a student or staff member</label>
                <input id="search" name="search" type="search" maxlength="100" value="{{ $search }}" placeholder="Name of a student or staff member">
                <button type="submit" class="button">Search</button>
            </form>

            @if ($people->isNotEmpty())
                <ul class="people">
                    @foreach ($people as $person)
                        <li>
                            <span>{{ $person->name }} <span class="tag">{{ ucfirst($person->role->role_name) }}</span></span>
                            <a class="button button-quiet button-small" href="{{ route('messages.show', $person) }}">Message</a>
                        </li>
                    @endforeach
                </ul>
            @elseif ($search !== '')
                <p class="muted">Nobody found with that name.</p>
            @endif
        </section>
    @endif

    @if ($conversations->isEmpty())
        <p class="empty">{{ auth()->user()->isStudent() ? 'No conversations yet. Search for someone above to start one.' : 'No conversations yet. Students can write to you, and you can reply here.' }}</p>
    @else
        <ul class="notifications conversations">
            @foreach ($conversations as $latest)
                @php($other = $latest->otherPerson(auth()->user()))
                @php($waiting = $unread[$other->id] ?? 0)
                <li @class(['unread' => $waiting > 0])>
                    <div>
                        <a href="{{ route('messages.show', $other) }}">{{ $other->name }}</a>
                        <span class="tag">{{ ucfirst($other->role->role_name) }}</span>
                        @if ($waiting > 0)
                            <span class="count">{{ $waiting }}<span class="visually-hidden"> unread</span></span>
                        @endif
                        <div class="muted">{{ $latest->isFrom(auth()->user()) ? 'You: ' : '' }}{{ \Illuminate\Support\Str::limit($latest->body, 90) }}</div>
                    </div>
                    <span class="muted">{{ $latest->created_at->diffForHumans() }}</span>
                </li>
            @endforeach
        </ul>

        {{ $conversations->links('pagination::simple-default') }}
    @endif
@endsection
