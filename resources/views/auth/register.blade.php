@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
    @component('auth._card', ['active' => 'register', 'heading' => 'Create your account', 'lede' => 'Sign up as a student to report campus problems, or as staff to fix them.'])
        <form method="POST" action="{{ route('register') }}" class="form" novalidate>
            @csrf

            <label for="name">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" placeholder="Jane Doe" autofocus>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@campus.test">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror

            <label for="role">I am a</label>
            <select id="role" name="role">
                <option value="" disabled @selected(! old('role'))>Choose your role</option>
                <option value="student" @selected(old('role') === 'student')>Student</option>
                <option value="staff" @selected(old('role') === 'staff')>Staff</option>
            </select>
            @error('role') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 4 characters">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Type it again">

            <button type="submit" class="button button-block">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    @endcomponent
@endsection
