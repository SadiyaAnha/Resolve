@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    @component('auth._card', ['active' => 'login', 'heading' => 'Welcome back', 'lede' => 'Sign in to report campus problems and follow them until they are fixed.'])
        <form method="POST" action="{{ url('/login') }}" class="form" novalidate>
            @csrf

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" placeholder="you@campus.test" autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror

            <button type="submit" class="button button-block">Sign in</button>
        </form>

        <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
    @endcomponent
@endsection
