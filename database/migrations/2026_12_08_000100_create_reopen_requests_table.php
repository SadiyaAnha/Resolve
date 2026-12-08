<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Feature 12: a reporter's request to reopen a Resolved issue, and the admin's decision.
        Schema::create('reopen_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained('issues')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('reason', 500);
            $table->string('status', 20)->default('Pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->string('review_note', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reopen_requests');
    }
};