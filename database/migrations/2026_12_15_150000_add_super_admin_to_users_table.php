<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A super admin sits above the workspaces: it runs the shared SPR roll import, and nothing else. It sees
     * no workspace data unless the person is also a member of that workspace. The flag is set only from the
     * console (user:grant-superadmin), never from a form.
     *
     * Audit rows may now have no user: actions run from the console have nobody signed in.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('deactivated_at');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_super_admin');
        });
    }
};
