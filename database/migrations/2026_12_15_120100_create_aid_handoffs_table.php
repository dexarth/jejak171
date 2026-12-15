<?php

use App\Enums\AidStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aid handed to a person. It starts Pending and only counts once a Pegawai or Pentadbir confirms the
     * physical handoff. Each row is for exactly one subject: a voter on the roll or a temporary participant.
     * Being on the roll never decides aid, so both kinds are accepted. A handoff recorded later, with no
     * attendance behind it, has no attendance and may have no program.
     */
    public function up(): void
    {
        Schema::create('aid_handoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('voter_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('temporary_participant_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('aid_type_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status')->default(AidStatus::Pending->value); // App\Enums\AidStatus
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            // One handoff of each aid type per person per program. NULLs never collide, so a handoff with
            // no program (recorded later) and the other kind of subject are not affected.
            $table->unique(['program_id', 'voter_id', 'aid_type_id'], 'aid_handoffs_program_voter_type_unique');
            $table->unique(['program_id', 'temporary_participant_id', 'aid_type_id'], 'aid_handoffs_program_participant_type_unique');
            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'program_id']);
        });

        // Exactly one subject, and a confirmation always names who and when. SQLite (tests) cannot add a
        // constraint to an existing table, so there the AidHandoff model enforces both on its own.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE aid_handoffs ADD CONSTRAINT aid_handoffs_exactly_one_subject CHECK ((voter_id IS NULL) <> (temporary_participant_id IS NULL))');
            DB::statement("ALTER TABLE aid_handoffs ADD CONSTRAINT aid_handoffs_confirmation_is_complete CHECK ((status = 'confirmed') = (confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aid_handoffs');
    }
};
