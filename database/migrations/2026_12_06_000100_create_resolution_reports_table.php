<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The proof of work a staff member submits to move an issue to Verification.
        Schema::create('resolution_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->unique()->constrained('issues')->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('users');
            $table->text('problem');
            $table->text('cause');
            $table->text('action_taken');
            $table->string('evidence_path');
            $table->timestamps();
        });

        // New lifecycle: ... In Progress -> Verification -> Resolved (replaces Resolved -> Closed).
        // Old "Resolved" issues have no proof yet, so they go back to In Progress for the staff report.
        DB::table('issues')->where('status', 'Resolved')->update(['status' => 'In Progress']);
        DB::table('issues')->where('status', 'Closed')->update(['status' => 'Resolved']);
    }

    public function down(): void
    {
        DB::table('issues')->where('status', 'Resolved')->update(['status' => 'Closed']);
        DB::table('issues')->where('status', 'Verification')->update(['status' => 'Resolved']);
        Schema::dropIfExists('resolution_reports');
    }
};
