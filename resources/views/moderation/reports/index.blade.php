@extends('layouts.app')

@section('title', 'Moderation · Reports')

@section('content')
    <div class="page-head">
        <h1>Moderation</h1>
    </div>

    @include('moderation._subnav')

    <nav class="tabs tabs-small" aria-label="Report lists">
        <a href="{{ route('moderation.reports.index') }}" @class(['tab', 'active' => $tab === 'pending'])>
            Waiting <span class="tab-count">{{ $pendingCount }}</span>
        </a>
        <a href="{{ route('moderation.reports.index', ['tab' => 'reviewed']) }}" @class(['tab', 'active' => $tab === 'reviewed'])>
            Reviewed <span class="tab-count">{{ $reviewedCount }}</span>
        </a>
    </nav>

    @if ($reports->isEmpty())
        <p class="empty">{{ $tab === 'reviewed' ? 'No reports have been reviewed yet.' : 'No reports are waiting.' }}</p>
    @else
        <table class="issues">
            <thead>
                <tr>
                    <th scope="col">Reported</th>
                    <th scope="col" class="hide-small">Reported by</th>
                    <th scope="col">{{ $tab === 'reviewed' ? 'Decision' : 'When' }}</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reports as $report)
                    <tr>
                        <td>
                            @if ($report->isAboutComment())
                                <span class="tag">Comment</span>
                                {{ \Illuminate\Support\Str::limit($report->comment->body, 80) }}
                                <div class="muted">on issue #{{ $report->issue_id }}</div>
                            @else
                                <span class="tag">Post</span>
                                #{{ $report->issue->id }} {{ $report->issue->title }}
                            @endif
                            @if ($report->title)
                                <div class="muted">Problem: {{ $report->title }}</div>
                            @endif
                        </td>
                        <td class="hide-small">
                            @include('profile._link', ['person' => $report->reporter])
                            <div class="muted">{{ ucfirst($report->reporter->role->role_name) }}</div>
                        </td>
                        <td>
                            @if ($tab === 'reviewed')
                                {{ $report->status }}
                                <div class="muted">{{ $report->reviewed_at?->diffForHumans() }}</div>
                            @else
                                {{ $report->created_at->diffForHumans() }}
                            @endif
                        </td>
                        <td class="row-actions">
                            <a class="button button-review button-small" href="{{ route('moderation.reports.show', $report) }}">
                                {{ $tab === 'reviewed' ? 'View' : 'Review' }}
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $reports->links('pagination::simple-default') }}
    @endif
@endsection