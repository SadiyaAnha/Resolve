@extends('layouts.app')

@section('title', $person->name)

@section('content')
    <div class="page-head">
        <h1>{{ $person->name }}</h1>
        @can('message', $person)
            <a class="button" href="{{ route('messages.show', $person) }}">Message</a>
        @endcan
    </div>
    <p class="lede">
        {{ ucfirst($person->role->role_name) }} · Joined {{ $person->created_at?->format('j M Y') ?? 'unknown' }}
    </p>

    @if ($stats !== [])
        <dl class="facts">
            @foreach ($stats as $label => $count)
                <dt>{{ $label }}</dt>
                <dd>{{ $count }}</dd>
            @endforeach
        </dl>
    @endif
@endsection