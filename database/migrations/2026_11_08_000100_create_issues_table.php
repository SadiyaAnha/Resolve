<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users');
            $table->string('title', 120);
            $table->text('description');

            // Feature 2 will add the categories table and a foreign key here.
            $table->unsignedBigInteger('category_id')->nullable();

            // Phase 1 stand-ins for Feature 2 (category) and Feature 10 (location).
            $table->string('category_text', 60)->nullable();
            $table->string('location_details', 150);

            $table->string('status', 20)->default('Submitted')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
