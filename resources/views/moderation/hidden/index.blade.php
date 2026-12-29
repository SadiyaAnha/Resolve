@extends('layouts.app')
@section('title','Hidden content')
@section('content')
@include('moderation._subnav', ['pendingCount'=>\App\Models\ContentReport::pending()->count()])
<h1>Hidden content</h1>
<nav class="tabs"><a class="tab {{ $type==='posts'?'active':'' }}" href="{{ route('moderation.hidden.index',['type'=>'posts']) }}">Posts</a><a class="tab {{ $type==='comments'?'active':'' }}" href="{{ route('moderation.hidden.index',['type'=>'comments']) }}">Comments</a></nav>
@if($items->isEmpty())<p class="empty">No hidden {{ $type }}.</p>@else
<ul class="history">@foreach($items as $item)<li><a href="{{ $type==='posts'?route('moderation.hidden.posts.show',$item):route('moderation.hidden.comments.show',$item) }}">{{ $type==='posts'?'#'.$item->id.' '.$item->title:\Illuminate\Support\Str::limit($item->body,100) }}</a><span class="muted"> — {{ $type==='posts'?$item->student->name:$item->author->name }} · {{ $item->hidden_at?->format('j M Y, g:i a') }}</span></li>@endforeach</ul>{{ $items->links() }}@endif
@endsection
