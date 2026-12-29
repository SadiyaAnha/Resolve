{{-- Feature 17: the Moderation section's sub-menu. Feature 18 adds "Hidden" here. --}}
<nav class="tabs" aria-label="Moderation sections">
    <a href="{{ route('moderation.reports.index') }}" @class(['tab', 'active' => request()->routeIs('moderation.reports.*')])>
        Reports <span class="tab-count">{{ $pendingCount }}</span>
    </a>
    <a href="{{ route('moderation.hidden.index') }}" @class(['tab', 'active' => request()->routeIs('moderation.hidden.*')])>Hidden</a>
</nav>