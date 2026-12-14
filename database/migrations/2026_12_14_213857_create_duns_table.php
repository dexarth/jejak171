<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duns', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // N.16, N.17, N.18
            $table->string('name');
            $table->string('map_color', 7); // hex colour on the dashboard map
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duns');
    }
};
