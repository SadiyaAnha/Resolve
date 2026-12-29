<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo};
class SlaEscalation extends Model { protected $fillable=['issue_id','deadline_type','level','recipient_id','recipient_info','notified_at']; protected function casts(): array { return ['notified_at'=>'datetime']; } public function issue(): BelongsTo { return $this->belongsTo(Issue::class); } public function recipient(): BelongsTo { return $this->belongsTo(User::class,'recipient_id'); } }
