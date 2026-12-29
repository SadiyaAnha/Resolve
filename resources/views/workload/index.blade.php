@extends('layouts.app')

@section('title', 'Staff workload')

@section('content')
    <div class="page-head">
        <h1>Staff workload</h1>
    </div>
    <p class="lede">
        Open issues per staff member. An issue stays open until it is Resolved.
        The person with the fewest open issues is marked as suggested.
    </p>

    @if ($staff->isEmpty())
        <p class="empty">There are no staff members yet.</p>
    @else
        <table class="issues">
            <thead>
                <tr>
                    <th scope="col">Staff member</th>
                    <th scope="col">Open issues</th>
                    <th scope="col">Issues they are handling</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($staff as $member)
                    <tr>
                        <td>
                            @include('profile._link', ['person' => $member])
                            @if ($member->is_suggested)
                                <span class="tag tag-staff">Suggested</span>
                            @endif
                        </td>
                        <td><span class="vote-pill">{{ $member->open_issues_count }}</span></td>
                        <td>
                            @forelse ($member->openIssues as $issue)
                                <div>
                                    <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
                                    @include('partials.status', ['status' => $issue->status])
                                </div>
                            @empty
                                <span class="muted">Nothing assigned.</span>
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection