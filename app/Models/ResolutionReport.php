<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResolutionReport extends Model
{
    protected $fillable = ['staff_id', 'problem', 'cause', 'action_taken', 'evidence_path'];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
