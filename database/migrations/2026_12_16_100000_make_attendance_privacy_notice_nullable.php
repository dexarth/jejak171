<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The privacy notice confirmation is switched off for now (PRIVACY_NOTICE_REQUIRED), so an attendance may be
     * recorded without one. Rows recorded while it was on keep their timestamp.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->timestamp('privacy_notice_confirmed_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Nothing to undo: putting NOT NULL back would fail for attendances recorded without a confirmation.
    }
};
