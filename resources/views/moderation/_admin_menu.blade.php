{{-- Feature 19: the admin's three-dots menu. Delete opens the overlay in moderation._delete_dialog.
     Needs $deleteUrl, $what ('post' or 'comment') and $key. --}}
<details class="menu">
    <summary aria-label="Options for this {{ $what }}" title="Options">⋮</summary>
    <div class="menu-items">
        <button type="button" class="menu-item" data-overlay="delete-dialog"
                data-action="{{ $deleteUrl }}" data-what="{{ $what }}" data-key="{{ $key }}">Delete</button>
    </div>
</details>
