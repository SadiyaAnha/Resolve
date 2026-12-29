<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campuses', function (Blueprint $table) { $table->id(); $table->string('name')->unique(); $table->timestamps(); });
        Schema::create('buildings', function (Blueprint $table) { $table->id(); $table->foreignId('campus_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->timestamps(); $table->unique(['campus_id', 'name']); });
        Schema::create('floors', function (Blueprint $table) { $table->id(); $table->foreignId('building_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->timestamps(); $table->unique(['building_id', 'name']); });
        Schema::create('rooms', function (Blueprint $table) { $table->id(); $table->foreignId('floor_id')->constrained()->cascadeOnDelete(); $table->string('name'); $table->timestamps(); $table->unique(['floor_id', 'name']); });
        Schema::table('issues', function (Blueprint $table) {
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('building_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('floor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
        });
    }
    public function down(): void {
        Schema::table('issues', function (Blueprint $table) { $table->dropConstrainedForeignId('room_id'); $table->dropConstrainedForeignId('floor_id'); $table->dropConstrainedForeignId('building_id'); $table->dropConstrainedForeignId('campus_id'); });
        Schema::dropIfExists('rooms'); Schema::dropIfExists('floors'); Schema::dropIfExists('buildings'); Schema::dropIfExists('campuses');
    }
};
