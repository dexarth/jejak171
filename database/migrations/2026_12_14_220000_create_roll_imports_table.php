<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roll_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name'); // the name only, never the path or the contents
            $table->char('file_sha256', 64);
            $table->foreignId('imported_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status'); // running, done, failed
            $table->unsignedInteger('rows_added')->default(0); // counts only, never voter data
            $table->unsignedInteger('rows_updated')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roll_imports');
    }
};
