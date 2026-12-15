<?php

use App\Enums\Bangsa;
use App\Enums\ReviewStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * People who attended a program but are not on the P.171 roll. Per workspace. They can attend and
     * receive aid like anyone else, and an Officer reviews them after the event. The IC is stored the
     * same way as on the roll: encrypted, plus a keyed hash for lookups, unique within the workspace.
     */
    public function up(): void
    {
        Schema::create('temporary_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->text('ic_encrypted'); // Laravel encrypted cast, tied to APP_KEY
            $table->char('ic_hash', 64); // HMAC-SHA256 with IC_HASH_KEY. Every lookup goes through this
            $table->string('name');
            $table->string('bangsa')->default(Bangsa::NotStated->value); // voluntary, never inferred
            $table->string('review_status')->default(ReviewStatus::Pending->value);
            $table->foreignId('linked_voter_id')->nullable()->constrained('voters')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'ic_hash']);
            $table->index(['workspace_id', 'review_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temporary_participants');
    }
};
