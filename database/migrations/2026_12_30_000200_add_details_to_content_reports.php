<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Feature 19: what the reporter wrote in the overlay. Reports filed before it have neither.
        Schema::table('content_reports', function (Blueprint $table) {
            $table->string('title', 120)->nullable();
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('content_reports', function (Blueprint $table) {
            $table->dropColumn(['title', 'description']);
        });
    }
};
