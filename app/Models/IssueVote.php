<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssueVote extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id'];
}
