<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Feature 3: every new issue waits for an admin. reviewed_by has no foreign key
        // constraint because SQLite cannot add one to an existing table.
        Schema::table('issues', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('Pending')->index();
            $table->foreignId('reviewed_by')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        // Issues that existed before this feature were already live.
        DB::table('issues')->update(['approval_status' => 'Approved']);
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status', 'reviewed_by', 'review_note', 'reviewed_at']);
        });
    }
};