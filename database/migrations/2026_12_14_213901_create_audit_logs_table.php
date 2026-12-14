<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->nullable()->constrained()->restrictOnDelete();
            // Users are deactivated, never deleted, so audit references stay valid.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action'); // App\Enums\AuditAction
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('changes')->nullable(); // field names and values, never a plain IC
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent(); // append-only, no updated_at

            $table->index(['workspace_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
