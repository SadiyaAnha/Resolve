<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SlaPolicy extends Model { protected $fillable=['category_text','priority_tier','response_minutes','resolution_minutes','is_default']; protected function casts(): array { return ['is_default'=>'boolean']; } }
