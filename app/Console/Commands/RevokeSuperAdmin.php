<?php

namespace App\Console\Commands;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;

class RevokeSuperAdmin extends Command
{
    protected $signature = 'user:revoke-superadmin {email : The email of a super admin}';

    protected $description = 'Take the super admin role away from an account';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null || ! $user->is_super_admin) {
            $this->error('Tiada super admin dengan emel itu.');

            return self::FAILURE;
        }

        $user->forceFill(['is_super_admin' => false])->save();

        AuditLog::recordSystem(AuditAction::SuperAdminRevoked, $user, ['by' => 'console']);

        $this->info("{$user->email} bukan lagi super admin.");

        return self::SUCCESS;
    }
}
