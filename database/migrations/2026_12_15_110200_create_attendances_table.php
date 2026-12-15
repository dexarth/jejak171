<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who attended which program, at which counter. A person attends a program once. Each row is for
     * exactly one subject: a voter on the roll, or a temporary participant.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->foreignId('counter_id')->constrained()->restrictOnDelete();
            $table->foreignId('voter_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('temporary_participant_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('privacy_notice_confirmed_at'); // required: no attendance without the notice
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('recorded_at');
            $table->timestamps();

            // NULLs do not collide, so each unique index only applies to its own kind of subject.
            $table->unique(['program_id', 'voter_id']);
            $table->unique(['program_id', 'temporary_participant_id']);
            $table->index(['workspace_id', 'program_id']);
        });

        // Exactly one of voter_id and temporary_participant_id. SQLite (tests) cannot add a constraint to an
        // existing table, so there the Attendance model enforces it on its own.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement('ALTER TABLE attendances ADD CONSTRAINT attendances_exactly_one_subject CHECK ((voter_id IS NULL) <> (temporary_participant_id IS NULL))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
