<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The SPR roll, shared by both workspaces and read-only to everyone. Only the import command writes
     * here. There is no workspace_id: profile edits live in the per-workspace overlay, not on these rows.
     * Sized for ~130k rows. The columns follow the spec until the dump's real structure arrives.
     */
    public function up(): void
    {
        Schema::create('voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('polling_district_id')->constrained()->restrictOnDelete();
            $table->text('ic_encrypted'); // Laravel encrypted cast, tied to APP_KEY
            $table->char('ic_hash', 64)->unique(); // HMAC-SHA256 with IC_HASH_KEY. Every lookup goes through this
            $table->string('name')->index();
            $table->string('gender', 1)->nullable(); // App\Enums\Gender
            $table->string('address', 500)->nullable(); // as SPR supplied it
            $table->string('spr_race')->nullable(); // placeholder: only filled if race is imported (undecided)
            $table->foreignId('last_import_id')->nullable()->constrained('roll_imports')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voters');
    }
};
