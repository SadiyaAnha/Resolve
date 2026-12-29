<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class Floor extends Model { protected $fillable=['building_id','name']; public function building(): BelongsTo { return $this->belongsTo(Building::class); } public function rooms(): HasMany { return $this->hasMany(Room::class); } }
