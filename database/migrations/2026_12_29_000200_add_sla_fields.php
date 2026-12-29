<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sla_policies', function (Blueprint $table) { $table->id(); $table->string('category_text', 60)->nullable(); $table->unsignedTinyInteger('priority_tier'); $table->unsignedInteger('response_minutes'); $table->unsignedInteger('resolution_minutes'); $table->boolean('is_default')->default(false); $table->timestamps(); $table->unique(['category_text', 'priority_tier']); });
        Schema::table('issues', function (Blueprint $table) { $table->timestamp('response_due_at')->nullable(); $table->timestamp('resolution_due_at')->nullable(); $table->timestamp('first_responded_at')->nullable(); $table->timestamp('response_overdue_at')->nullable(); $table->timestamp('resolution_overdue_at')->nullable(); });
        Schema::create('sla_escalations', function (Blueprint $table) { $table->id(); $table->foreignId('issue_id')->constrained()->cascadeOnDelete(); $table->string('deadline_type', 20); $table->unsignedTinyInteger('level'); $table->foreignId('recipient_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('recipient_info', 255)->nullable(); $table->timestamp('notified_at'); $table->timestamps(); $table->unique(['issue_id', 'deadline_type', 'level']); });
    }
    public function down(): void { Schema::dropIfExists('sla_escalations'); Schema::table('issues', function (Blueprint $table) { $table->dropColumn(['response_due_at','resolution_due_at','first_responded_at','response_overdue_at','resolution_overdue_at']); }); Schema::dropIfExists('sla_policies'); }
};
