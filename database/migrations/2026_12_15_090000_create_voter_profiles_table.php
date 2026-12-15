<?php

use App\Enums\Bangsa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A workspace's own notes on a voter, kept apart from the shared roll row. One row per workspace and
     * voter. A roll import never touches this table, and the foreign key to voters restricts deletes so
     * that a removed roll row cannot silently take a workspace's notes with it.
     */
    public function up(): void
    {
        Schema::create('voter_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('voter_id')->constrained()->restrictOnDelete();
            $table->string('verified_address', 500)->nullable(); // overrides the roll address when set
            $table->text('remarks')->nullable(); // Catatan
            $table->string('bangsa')->default(Bangsa::NotStated->value); // voluntary, never inferred
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'voter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voter_profiles');
    }
};
