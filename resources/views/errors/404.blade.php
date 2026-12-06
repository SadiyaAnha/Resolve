@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <h1>That page does not exist</h1>
    <p class="lede">Check the link, or go back to the issue list.</p>
    <a class="button" href="{{ url('/') }}">Go to issues</a>
@endsection
