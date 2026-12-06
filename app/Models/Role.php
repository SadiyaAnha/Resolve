<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const STUDENT = 'student';
    public const STAFF = 'staff';
    public const ADMIN = 'admin';

    public $timestamps = false;

    protected $fillable = ['role_name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
