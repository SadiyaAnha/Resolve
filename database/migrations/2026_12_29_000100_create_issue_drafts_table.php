<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Unfinished reports, private to their author. Every field may be empty.
        Schema::create('issue_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('category_text', 60)->nullable();
            $table->string('location_details', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_drafts');
    }
};
