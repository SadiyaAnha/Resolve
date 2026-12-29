<?php

namespace App\Models;

use App\Models\Concerns\Hideable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Issue extends Model
{
    use HasFactory;
    use Hideable;

    public const STATUS_SUBMITTED = 'Submitted';
    public const STATUS_UNDER_REVIEW = 'Under Review';
    public const STATUS_IN_PROGRESS = 'In Progress';
    public const STATUS_VERIFICATION = 'Verification';
    public const STATUS_RESOLVED = 'Resolved';

    /** Every status, in lifecycle order. */
    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_VERIFICATION,
        self::STATUS_RESOLVED,
    ];

    /** The status an issue may move to from each status. */
    public const NEXT_STATUS = [
        self::STATUS_SUBMITTED => self::STATUS_UNDER_REVIEW,
        self::STATUS_UNDER_REVIEW => self::STATUS_IN_PROGRESS,
        self::STATUS_IN_PROGRESS => self::STATUS_VERIFICATION,
        self::STATUS_VERIFICATION => self::STATUS_RESOLVED,
    ];

    /** Severity levels a student can pick when reporting. */
    public const SEVERITIES = [1 => 'Low', 2 => 'Medium', 3 => 'High', 4 => 'Critical'];

    /**
     * Priority = votes x 10 + severity. Votes always decide the order (the most upvoted
     * issue is on top); severity only breaks ties between issues with the same votes.
     */
    public const VOTE_WEIGHT = 10;

    /** Feature 3: the admin's approval decision, separate from the lifecycle status. */
    public const APPROVAL_PENDING = 'Pending';
    public const APPROVAL_APPROVED = 'Approved';
    public const APPROVAL_REJECTED = 'Rejected';

    // student_id and status are left out on purpose, so form input can never set them.
    protected $fillable = ['title', 'description', 'category_text', 'location_details', 'severity', 'campus_id', 'building_id', 'floor_id', 'room_id'];

    protected $attributes = [
        'status' => self::STATUS_SUBMITTED,
        'approval_status' => self::APPROVAL_PENDING,
    ];

    protected function casts(): array
    {
        return ['student_id' => 'integer', 'severity' => 'integer', 'reviewed_at' => 'datetime', 'hidden_at' => 'datetime', 'response_due_at' => 'datetime', 'resolution_due_at' => 'datetime', 'first_responded_at' => 'datetime', 'response_overdue_at' => 'datetime', 'resolution_overdue_at' => 'datetime'];
    }

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function building(): BelongsTo { return $this->belongsTo(Building::class); }
    public function floor(): BelongsTo { return $this->belongsTo(Floor::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function slaEscalations(): HasMany { return $this->hasMany(SlaEscalation::class)->orderBy('notified_at'); }

    public function locationBreadcrumb(): string { return collect([$this->campus?->name, $this->building?->name, $this->floor?->name, $this->room?->name])->filter()->implode(' › ') ?: $this->location_details; }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class);
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(StaffAssignment::class)->latestOfMany();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(IssueStatusHistory::class)->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(IssueVote::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(IssueFeedback::class);
    }

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    /** Any student may rate a resolved issue once. */
    public function canBeRatedBy(User $user): bool
    {
        return $user->isStudent()
            && $this->isResolved()
            && ! $this->isHidden()
            && ! $this->feedback()->where('user_id', $user->id)->exists();
    }

    /**
     * Average rating per department (the issue's category), over resolved issues.
     * Computed live, so it updates as soon as a rating is saved.
     */
    public static function departmentRatings(): \Illuminate\Support\Collection
    {
        return IssueFeedback::query()
            ->join('issues', 'issues.id', '=', 'issue_feedback.issue_id')
            ->whereNull('issues.hidden_at')
            ->selectRaw("COALESCE(NULLIF(TRIM(issues.category_text), ''), 'Uncategorized') as department")
            ->selectRaw('AVG(issue_feedback.rating) as average, COUNT(*) as ratings')
            ->groupBy('department')
            ->orderByDesc('average')
            ->get();
    }

    /**
     * Who may post, reply and like in this issue's discussion: every student, plus the
     * staff member currently assigned to this issue. Other staff and admins can only read.
     */
    public function canBeDiscussedBy(User $user): bool
    {
        return $this->isApproved()
            && ! $this->isHidden()
            && ! $this->isResolved()
            && ($user->isStudent() || ($user->isStaff() && $this->isAssignedTo($user)));
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? 'Medium';
    }

    /** Needs votes_count loaded (withCount('votes') or the byPriority scope). */
    public function priorityScore(): int
    {
        return (int) $this->votes_count * self::VOTE_WEIGHT + (int) $this->severity;
    }

    public function hasVoteFrom(User $user): bool
    {
        return $this->votes()->where('user_id', $user->id)->exists();
    }

    /** Students may upvote other students' approved issues, never their own. */
    public function canBeUpvotedBy(User $user): bool
    {
        return $this->isApproved() && ! $this->isHidden() && ! $this->isResolved()
            && $user->isStudent() && $this->student_id !== $user->id;
    }

    /** Highest priority first; when priorities tie, the earlier-submitted issue ranks higher. */
    public function scopeByPriority(Builder $query): Builder
    {
        return $query->withCount('votes')
            ->orderByRaw('(votes_count * '.self::VOTE_WEIGHT.' + severity) desc')
            ->orderBy('id');
    }

    public function resolutionReport(): HasOne
    {
        return $this->hasOne(ResolutionReport::class);
    }

    //Feature 3
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === self::APPROVAL_PENDING;
    }

    public function isRejected(): bool
    {
        return $this->approval_status === self::APPROVAL_REJECTED;
    }

    /** Issues an admin has approved: the only ones on the board, in rankings and in suggestions. */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_APPROVED);
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_PENDING);
    }

    public function scopeRejectedByAdmin(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_REJECTED);
    }

    /** Approved and not hidden: the issues that appear on the board, in rankings and in suggestions. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('approval_status', self::APPROVAL_APPROVED)->whereNull('hidden_at');
    }

    /** Feature 17: students and staff can report a visible post, but not their own. */
    public function canBeReportedBy(User $user): bool
    {
        return ($user->isStudent() || $user->isStaff())
            && $this->isApproved()
            && ! $this->isHidden()
            && $this->student_id !== $user->id;
    }

    // Feature 3

    public function reopenRequests(): HasMany
    {
        return $this->hasMany(ReopenRequest::class)->latest('id');
    }

    public function pendingReopenRequest(): HasOne
    {
        return $this->hasOne(ReopenRequest::class)->where('status', ReopenRequest::STATUS_PENDING);
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->currentAssignment?->staff_id === $user->id;
    }

     public function canBeAssigned(): bool
    {
        return $this->isApproved()
            && ! $this->isHidden()
            && ! in_array($this->status, [self::STATUS_VERIFICATION, self::STATUS_RESOLVED], true);
    }

    /** Only the assigned staff member can send the proof of work, and only while In Progress. */
    public function canReceiveReportFrom(User $user): bool
    {
        return $user->isStaff()
            && ! $this->isHidden()
            && $this->status === self::STATUS_IN_PROGRESS
            && $this->isAssignedTo($user);
    }

    /** Only an admin can verify the staff report and resolve the issue. */
    public function canBeVerifiedBy(User $user): bool
    {
        return $user->isAdmin() && ! $this->isHidden() && $this->status === self::STATUS_VERIFICATION;
    }

        /** Only the student who reported it, only once it is Resolved, and only one request at a time. */
    public function canRequestReopenBy(User $user): bool
    {
        return $user->isStudent()
            && $this->student_id === $user->id
            && $this->status === self::STATUS_RESOLVED
            && ! $this->isHidden()
            && ! $this->pendingReopenRequest()->exists();
    }

    /** Admins may delete hidden issues immediately, or resolved/rejected issues without a pending reopen request. */
    public function canBeDeletedBy(User $user): bool
    {
        $finished = $this->status === self::STATUS_RESOLVED || $this->isRejected() || $this->isHidden();

        return $user->isAdmin() && ($this->isHidden() || ($finished && ! $this->pendingReopenRequest()->exists()));
    }

    /**
     * The statuses this user may move the issue to right now
     * through the simple status form. Verification needs the staff report and Resolved
     * needs the admin's verify button, so neither is offered here.
     */
    public function nextStatusesFor(User $user): array
    {
        $next = self::NEXT_STATUS[$this->status] ?? null;

        if ($next === null || $this->currentAssignment === null) {
            return [];
        }

        if (in_array($next, [self::STATUS_VERIFICATION, self::STATUS_RESOLVED], true)) {
            return [];
        }

        return [$next];
    }

    /** Limits a query to the issues this user is allowed to see. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        // Hidden posts remain visible only to their author (and admins).
        $query->where(function (Builder $visible) use ($user) { $visible->whereNull('hidden_at')->orWhere('student_id', $user->id); });

        if ($user->isStaff()) {
            return $query->whereHas('currentAssignment', function (Builder $assignment) use ($user) {
                $assignment->where('staff_assignments.staff_id', $user->id);
            });
        }

        return $query->where('student_id', $user->id);
    }
}
