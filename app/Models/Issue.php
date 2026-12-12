<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Issue extends Model
{
    use HasFactory;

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

    // student_id and status are left out on purpose, so form input can never set them.
    protected $fillable = ['title', 'description', 'category_text', 'location_details', 'severity'];

    protected $attributes = ['status' => self::STATUS_SUBMITTED];

    protected function casts(): array
    {
        return ['student_id' => 'integer', 'severity' => 'integer'];
    }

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
        if ($this->isResolved()) {
            return false;
        }

        return $user->isStudent() || ($user->isStaff() && $this->isAssignedTo($user));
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

    /** Students may upvote other students' issues, never their own. */
    public function canBeUpvotedBy(User $user): bool
    {
        return $user->isStudent() && $this->student_id !== $user->id && ! $this->isResolved();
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

    public function isAssignedTo(User $user): bool
    {
        return $this->currentAssignment?->staff_id === $user->id;
    }

    public function canBeAssigned(): bool
    {
        return ! in_array($this->status, [self::STATUS_VERIFICATION, self::STATUS_RESOLVED], true);
    }

    /** Only the assigned staff member can send the proof of work, and only while In Progress. */
    public function canReceiveReportFrom(User $user): bool
    {
        return $user->isStaff()
            && $this->status === self::STATUS_IN_PROGRESS
            && $this->isAssignedTo($user);
    }

    /** Only an admin can verify the staff report and resolve the issue. */
    public function canBeVerifiedBy(User $user): bool
    {
        return $user->isAdmin() && $this->status === self::STATUS_VERIFICATION;
    }

    /** Only an admin can delete, and only issues that are fully resolved. */
    public function canBeDeletedBy(User $user): bool
    {
        return $user->isAdmin() && $this->status === self::STATUS_RESOLVED;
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

        if ($user->isStaff()) {
            return $query->whereHas('currentAssignment', function (Builder $assignment) use ($user) {
                $assignment->where('staff_assignments.staff_id', $user->id);
            });
        }

        return $query->where('student_id', $user->id);
    }
}
