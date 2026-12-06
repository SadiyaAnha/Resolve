@if (session('success'))
    <p class="notice notice-success" role="status">{{ session('success') }}</p>
@endif

@if (session('warning'))
    <p class="notice notice-warning" role="status">{{ session('warning') }}</p>
@endif
