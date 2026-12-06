<section class="auth">
    <div class="auth-intro">
        <div class="auth-brand">@include('partials.logo')</div>
        <h1>{{ $heading }}</h1>
        <p class="lede">{{ $lede }}</p>
    </div>

    <div class="auth-card">
        <nav class="auth-tabs" aria-label="Account">
            <a href="{{ route('login') }}" @class(['active' => $active === 'login']) @if($active === 'login') aria-current="page" @endif>Sign in</a>
            <a href="{{ route('register') }}" @class(['active' => $active === 'register']) @if($active === 'register') aria-current="page" @endif>Sign up</a>
        </nav>
        {{ $slot }}
    </div>
</section>
