<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueFeedback extends Model
{
    protected $table = 'issue_feedback';

    protected $fillable = ['user_id', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'rating' => 'integer'];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
