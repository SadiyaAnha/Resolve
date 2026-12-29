@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
    <div class="page-head">
        <h1>Approvals</h1>
    </div>
    <p class="lede">New issues wait here until an admin approves them.</p>

    <nav class="tabs" aria-label="Approval lists">
        <a href="{{ route('approvals.index') }}" @class(['tab', 'active' => $tab === 'pending'])
           @if ($tab === 'pending') aria-current="page" @endif>
            Waiting <span class="tab-count">{{ $pendingCount }}</span>
        </a>
        <a href="{{ route('approvals.index', ['tab' => 'rejected']) }}" @class(['tab', 'active' => $tab === 'rejected'])
           @if ($tab === 'rejected') aria-current="page" @endif>
            Rejected <span class="tab-count">{{ $rejectedCount }}</span>
        </a>
    </nav>

    @if ($issues->isEmpty())
        <p class="empty">{{ $tab === 'rejected' ? 'No rejected issues.' : 'Nothing is waiting for approval.' }}</p>
    @else
        <table class="issues">
            <thead>
                <tr>
                    <th scope="col">Issue</th>
                    <th scope="col" class="hide-small">Reported by</th>
                    <th scope="col">{{ $tab === 'rejected' ? 'Reason' : 'Posted' }}</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($issues as $issue)
                    <tr>
                        <td>
                            <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
                            <div class="muted">{{ $issue->location_details }}</div>
                        </td>
                        <td class="hide-small">@include('profile._link', ['person' => $issue->student])</td>
                        <td>
                            @if ($tab === 'rejected')
                                {{ $issue->review_note }}
                            @else
                                {{ $issue->created_at->diffForHumans() }}
                            @endif
                        </td>
                        <td class="row-actions">
                            @if ($tab === 'pending')
                                <a class="button button-review button-small" href="{{ route('issues.show', $issue) }}">Review</a>
                            @else
                                @can('delete', $issue)
                                    <form method="POST" action="{{ route('issues.destroy', $issue) }}"
                                          onsubmit="return confirm('Delete rejected issue #{{ $issue->id }} permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger button-small">Delete</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $issues->links('pagination::simple-default') }}
    @endif
@endsection