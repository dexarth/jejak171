<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The workspace the user is currently working in. Changed only by an explicit, audited switch.
            $table->foreignId('active_workspace_id')->nullable()->after('remember_token')
                ->constrained('workspaces')->nullOnDelete();
            // Accounts are deactivated, never deleted, so audit references stay valid.
            $table->timestamp('deactivated_at')->nullable()->after('active_workspace_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_workspace_id');
            $table->dropColumn('deactivated_at');
        });
    }
};
