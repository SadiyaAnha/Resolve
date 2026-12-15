<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Feature 17: a post or comment hidden by an admin. hidden_at being filled in means "hidden".
        foreach (['issues', 'comments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->timestamp('hidden_at')->nullable()->index();
                $table->foreignId('hidden_by')->nullable();
                $table->string('hidden_reason', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['issues', 'comments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['hidden_at']);
                $table->dropColumn(['hidden_at', 'hidden_by', 'hidden_reason']);
            });
        }
    }
};