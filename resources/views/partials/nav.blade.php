@php($currentUser = auth()->user())
<header class="topbar">
    <a class="brand" href="{{ route('issues.board') }}" aria-label="Resolve home">@include('partials.logo')</a>

    <nav class="topnav" aria-label="Main">
        <a href="{{ route('issues.board') }}" @class(['active' => request()->routeIs('issues.board')])>All issues</a>
        @if ($currentUser->isStudent())
            <a href="{{ route('issues.index') }}" @class(['active' => request()->routeIs('issues.index')])>My issues</a>
            <a href="{{ route('issues.create') }}" @class(['active' => request()->routeIs('issues.create')])>Report an issue</a>
        @elseif ($currentUser->isStaff())
            <a href="{{ route('issues.index') }}" @class(['active' => request()->routeIs('issues.index')])>Assigned to me</a>
        @else
            <a href="{{ route('issues.index') }}" @class(['active' => request()->routeIs('issues.index')])>Manage issues</a>
            <a href="{{ route('workload.index') }}" @class(['active' => request()->routeIs('workload.index')])>Workload</a> 
            <a href="{{ route('approvals.index') }}" @class(['active' => request()->routeIs('approvals.index')])>
                Approvals
                @if ($pendingApprovalCount > 0)
                    <span class="count">{{ $pendingApprovalCount }}<span class="visually-hidden"> waiting</span></span>
                @endif
            </a>
            <a href="{{ route('moderation.reports.index') }}" @class(['active' => request()->routeIs('moderation.*')])>
                Moderation
                @if ($pendingReportCount > 0)
                    <span class="count">{{ $pendingReportCount }}<span class="visually-hidden"> waiting</span></span>
                @endif
            </a>
        @endif

        <a href="{{ route('announcements.index') }}" @class(['active' => request()->routeIs('announcements.index')])>Announcements</a>

        @unless ($currentUser->isAdmin())
            <a href="{{ route('messages.index') }}" @class(['active' => request()->routeIs('messages.*')])>
                Messages
                @if ($unreadMessageCount > 0)
                    <span class="count">{{ $unreadMessageCount }}<span class="visually-hidden"> unread</span></span>
                @endif
            </a>
        @endunless

        <a href="{{ route('notifications.index') }}">
            Notifications
            @if ($unreadCount > 0)
                <span class="count">{{ $unreadCount }}<span class="visually-hidden"> unread</span></span>
            @endif
        </a>
    </nav>

    <div class="account">
        <span>@include('profile._link', ['person' => $currentUser]) ({{ $currentUser->role->role_name }})</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="link-button">Log out</button>
        </form>
    </div>
</header>
