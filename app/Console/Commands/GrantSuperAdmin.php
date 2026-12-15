<?php

namespace App\Console\Commands;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Makes an existing account a super admin. This is the only way to do it: there is no form for it, so no
 * one can promote themselves from inside the app. The account must already exist (invite it first), and
 * must set up two-factor authentication before it can use the app.
 */
class GrantSuperAdmin extends Command
{
    protected $signature = 'user:grant-superadmin {email : The email of an existing, active account}';

    protected $description = 'Give an account the super admin role (SPR roll import)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Tiada akaun dengan emel itu. Jemput pengguna dahulu dari halaman Pengguna.');

            return self::FAILURE;
        }

        if ($user->deactivated_at !== null) {
            $this->error('Akaun ini telah dinyahaktifkan.');

            return self::FAILURE;
        }

        if ($user->is_super_admin) {
            $this->info('Akaun ini sudah menjadi super admin.');

            return self::SUCCESS;
        }

        $user->forceFill(['is_super_admin' => true])->save();

        AuditLog::recordSystem(AuditAction::SuperAdminGranted, $user, ['by' => 'console']);

        $this->info("{$user->email} kini super admin. Pengguna mesti mengaktifkan pengesahan dua faktor sebelum menggunakan sistem.");

        return self::SUCCESS;
    }
}
