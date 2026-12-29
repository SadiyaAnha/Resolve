@extends('layouts.app')
@section('title','Hidden '.ucfirst($type))
@section('content')
@include('moderation._subnav', ['pendingCount'=>\App\Models\ContentReport::pending()->count()])
<h1>Hidden {{ ucfirst($type) }}</h1>
<section class="block is-hidden-content">
@if($type==='post')<h2>#{{ $item->id }} {{ $item->title }}</h2><p>{{ $item->description }}</p><p>Author: {{ $item->student->name }}</p><p><a href="{{ route('issues.discussion',$item) }}">Open discussion</a></p>
@else<h2>Comment</h2><p>{{ $item->body }}</p><p>Author: {{ $item->author->name }}</p><p><a href="{{ route('issues.discussion',$item->issue) }}">Open discussion</a></p>@endif
<p>Hidden by {{ $item->hiddenBy?->name ?? 'Unknown' }} at {{ $item->hidden_at?->format('j M Y, g:i a') }}</p><p><strong>Reason:</strong> {{ $item->hidden_reason }}</p>
<form method="POST" action="{{ $type==='post'?route('moderation.hidden.posts.delete',$item):route('moderation.hidden.comments.delete',$item) }}" onsubmit="return confirm('Permanently delete this hidden {{ $type==='post'?'post':'comment and its replies' }}?')">@csrf @method('DELETE')<button class="button button-danger">Delete permanently</button></form>
</section>
@if ($reports->isNotEmpty())
    <section class="block">
        <h2>Reports about this {{ $type }}</h2>
        <ul class="history">
            @foreach ($reports as $report)
                <li>
                    @include('moderation._report_details', ['report' => $report])
                    <span class="muted">Reported by {{ $report->reporter->name }} ({{ $report->reporter->role->role_name }}), {{ $report->created_at->format('j M Y, g:i a') }}</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
@endsection
