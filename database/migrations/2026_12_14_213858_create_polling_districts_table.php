<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polling_districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dun_id')->constrained()->restrictOnDelete();
            $table->string('code')->unique(); // 171/17/03
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polling_districts');
    }
};
