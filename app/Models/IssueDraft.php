<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A report a student saved to finish later. Only its author can see it. */
class IssueDraft extends Model
{
    // student_id is left out on purpose, so form input can never set it.
    protected $fillable = ['title', 'description', 'category_text', 'location_details', 'campus_id', 'building_id', 'floor_id', 'room_id'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /** The title, or a stand-in: "Empty" when nothing was written, "Untitled" when only the title is missing. */
    public function heading(): string
    {
        if (filled($this->title)) {
            return $this->title;
        }

        $hasContent = filled($this->description) || filled($this->category_text) || filled($this->location_details) || filled($this->campus_id);

        return $hasContent ? 'Untitled' : 'Empty';
    }
}
