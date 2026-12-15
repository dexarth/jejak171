<?php

use App\Enums\ProgramStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Programs belong to one workspace. The workspace is the organiser (Penganjur), so there is no
     * organiser column. The polling district is optional and only feeds the DUN and PDM filters.
     */
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->date('held_on');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('location');
            $table->foreignId('polling_district_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('activity_type'); // App\Enums\ActivityType
            $table->string('status')->default(ProgramStatus::Draft->value); // App\Enums\ProgramStatus
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'held_on']);
            $table->index(['workspace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
