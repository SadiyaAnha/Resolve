<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Severity: 1 Low, 2 Medium, 3 High, 4 Critical. Existing issues become Medium.
        Schema::table('issues', function (Blueprint $table) {
            $table->unsignedTinyInteger('severity')->default(2)->after('location_details');
        });

        // "Me too" upvotes: one per student per issue.
        Schema::create('issue_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained('issues')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['issue_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_votes');
        Schema::table('issues', fn (Blueprint $table) => $table->dropColumn('severity'));
    }
};
