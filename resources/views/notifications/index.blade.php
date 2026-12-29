@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="page-head">
        <h1>Notifications</h1>
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="button button-quiet">Mark all as read</button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <p class="empty">Updates about your issues will appear here.</p>
    @else
        <ul class="notifications">
            @foreach ($notifications as $notification)
                <li @class(['unread' => ! $notification->is_read])>
                    <div>
                        {{ $notification->message }}
                        <div class="muted">
                            {{ $notification->created_at->diffForHumans() }}
                            @unless ($notification->is_read) (unread) @endunless
                        </div>
                    </div>
                    @if ($notification->destinationFor(auth()->user()))
                        <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                            @csrf
                            <button type="submit" class="button button-quiet">Open</button>
                        </form>
                    @elseif ($notification->issue_id)
                        <span class="muted">No longer available</span>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $notifications->links('pagination::simple-default') }}
    @endif
@endsection
