<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Check-in counters ("Kaunter 01") of a program. A new program gets Kaunter 01 automatically, so
     * programs that already exist get it here.
     */
    public function up(): void
    {
        Schema::create('counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->timestamps();

            $table->unique(['program_id', 'name']);
        });

        DB::table('programs')->orderBy('id')->each(fn ($program) => DB::table('counters')->insert([
            'workspace_id' => $program->workspace_id,
            'program_id' => $program->id,
            'name' => 'Kaunter 01',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('counters');
    }
};
