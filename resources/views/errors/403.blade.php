@extends('layouts.app')

@section('title', 'Access denied')

@section('content')
    <h1>You do not have access to this page</h1>
    <p class="lede">Your account's role does not allow this action.</p>
    <a class="button" href="{{ url('/') }}">Go to issues</a>
@endsection
