@extends('layouts.app')

@section('title', 'Issues')

@section('content')
    <div class="page-head">
        <h1>
            @if (auth()->user()->isStudent())
                My issues
            @elseif (auth()->user()->isStaff())
                Issues assigned to me
            @else
                Manage issues
            @endif
        </h1>

        @can('create', \App\Models\Issue::class)
            <a class="button" href="{{ route('issues.create') }}">Report an issue</a>
        @endcan
    </div>

    @if (auth()->user()->isAdmin())
        <form method="GET" class="form" style="margin-bottom:1rem">
            <label for="campus_id">Campus</label><select name="campus_id" id="campus_id"><option value="">All campuses</option>@foreach(\App\Models\Campus::orderBy('name')->get() as $v)<option value="{{ $v->id }}" @selected(request('campus_id')==$v->id)>{{ $v->name }}</option>@endforeach</select>
            <label for="building_id">Building</label><select name="building_id" id="building_id"><option value="">All buildings</option>@foreach(\App\Models\Building::with('campus')->orderBy('name')->get() as $v)<option value="{{ $v->id }}" @selected(request('building_id')==$v->id)>{{ $v->campus->name }} › {{ $v->name }}</option>@endforeach</select>
            <label for="floor_id">Floor</label><select name="floor_id" id="floor_id"><option value="">All floors</option>@foreach(\App\Models\Floor::with('building.campus')->orderBy('name')->get() as $v)<option value="{{ $v->id }}" @selected(request('floor_id')==$v->id)>{{ $v->building->campus->name }} › {{ $v->building->name }} › {{ $v->name }}</option>@endforeach</select>
            <label for="room_id">Room</label><select name="room_id" id="room_id"><option value="">All rooms</option>@foreach(\App\Models\Room::with('floor.building.campus')->orderBy('name')->get() as $v)<option value="{{ $v->id }}" @selected(request('room_id')==$v->id)>{{ $v->floor->building->campus->name }} › {{ $v->floor->building->name }} › {{ $v->floor->name }} › {{ $v->name }}</option>@endforeach</select>
            <label for="group_by">Group by</label><select name="group_by" id="group_by"><option value="">No grouping</option>@foreach(['campus'=>'Campus','building'=>'Building','floor'=>'Floor','room'=>'Room'] as $key=>$label)<option value="{{ $key }}" @selected(($groupBy??null)===$key)>{{ $label }}</option>@endforeach</select>
            <button class="button">Apply</button>
        </form>
    @endif
    @if ($issues->isEmpty())
        <p class="empty">
            @if (auth()->user()->isStudent())
                You have not reported any issues. Use "Report an issue" to add your first one.
            @elseif (auth()->user()->isStaff())
                No issues are assigned to you right now.
            @else
                No issues have been reported yet.
            @endif
        </p>
    @else
        <table class="issues">
            <thead>
                <tr>
                    @if ($ranked)
                        <th scope="col" class="rank-col">Rank</th>
                    @endif
                    <th scope="col">Issue</th>
                    <th scope="col">Status</th>
                    <th scope="col">Votes</th>
                    <th scope="col" class="hide-small">Reported by</th>
                    <th scope="col" class="hide-small">Assigned to</th>
                    @if (auth()->user()->isAdmin())
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php($lastGroup = null)
                @foreach ($issues as $issue)
                    @php($currentGroup = ($groupBy ?? null) ? ($issue->{$groupBy}?->name ?? 'Unspecified') : null)
                    @if(($groupBy ?? null) && $currentGroup !== $lastGroup) <tr><th colspan="7">{{ $currentGroup }}</th></tr> @php($lastGroup = $currentGroup) @endif
                    <tr @class(['is-hidden-content' => $issue->isHidden()])>
                        @if ($ranked)
                            <td class="rank-col"><span class="rank">{{ $issues->firstItem() + $loop->index }}</span></td>
                        @endif
                        <td>
                            <a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a>
                            <div class="muted">{{ $issue->locationBreadcrumb() }}</div>
                            @if(!$issue->isHidden() && $issue->status !== \App\Models\Issue::STATUS_RESOLVED && $issue->response_due_at)<small class="muted">Response SLA: {{ $issue->response_due_at->isPast() && !$issue->first_responded_at ? 'Overdue' : $issue->response_due_at->diffForHumans() }}</small>@endif
                        </td>
                        <td>@if($issue->isHidden())<span class="tag tag-hidden">Hidden</span>@else @include('approval._badge', ['issue' => $issue]) @endif</td>
                        <td>
                            @if ($issue->isApproved())
                                <span class="vote-pill">▲ {{ $issue->votes_count }}</span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td class="hide-small">@include('profile._link', ['person' => $issue->student])</td>
                        <td class="hide-small">@if ($issue->currentAssignment) @include('profile._link', ['person' => $issue->currentAssignment->staff]) @else Not assigned @endif</td>
                        @if (auth()->user()->isAdmin())
                            <td class="row-actions">
                                @can('delete', $issue)
                                    <form method="POST" action="{{ route('issues.destroy', $issue) }}"
                                          onsubmit="return confirm('Delete issue #{{ $issue->id }} permanently? It will be removed for the admin, staff and student, and cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger button-small">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $issues->links('pagination::simple-default') }}
    @endif

    @if ($resolved->isNotEmpty())
        <section class="board-section">
            <h2>Resolved · feedback</h2>
            <p class="muted">Rate how well each of your resolved issues was fixed and leave a comment. You can do this once per issue.</p>
            <ul class="board">
                @foreach ($resolved as $issue)
                    <li class="board-item board-resolved">
                        <div class="board-body">
                            <div class="board-title"><a href="{{ route('issues.show', $issue) }}">#{{ $issue->id }} {{ $issue->title }}</a></div>
                            <div class="board-meta">
                                @include('partials.status', ['status' => $issue->status])
                                <span class="muted">{{ $issue->location_details }} · resolved {{ $issue->updated_at->diffForHumans() }}</span>
                            </div>
                            @include('issues._feedback', ['formKey' => 'mine'])
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
