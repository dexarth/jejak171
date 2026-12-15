<?php

namespace Database\Seeders;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Fake data only, never real voter data.
     */
    public function run(): void
    {
        $this->call([
            WorkspaceSeeder::class,
            GeographySeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->seedDemoUsers();
            $this->call(FakeVoterSeeder::class);
        }
    }

    /**
     * One demo user per role, for local development only. The password is "password".
     */
    private function seedDemoUsers(): void
    {
        $pejabat = Workspace::where('key', 'pejabat_yb')->firstOrFail();
        $parti = Workspace::where('key', 'parti')->firstOrFail();

        $demo = [
            'admin' => ['Pentadbir Contoh', WorkspaceRole::Admin],
            'pegawai' => ['Pegawai Contoh', WorkspaceRole::Officer],
            'kaunter' => ['Petugas Kaunter Contoh', WorkspaceRole::CounterStaff],
            'pemerhati' => ['Pemerhati Contoh', WorkspaceRole::Viewer],
        ];

        foreach ($demo as $handle => [$name, $role]) {
            if (User::where('email', "$handle@jejak171.test")->exists()) {
                continue;
            }

            User::factory()
                ->inWorkspace($pejabat, $role)
                ->create(['name' => $name, 'email' => "$handle@jejak171.test"]);
        }

        // A super admin, above the workspaces: the SPR roll import only. It must set up two-factor on first login.
        if (! User::where('email', 'superadmin@jejak171.test')->exists()) {
            User::factory()->create(['name' => 'Super Admin Contoh', 'email' => 'superadmin@jejak171.test'])
                ->forceFill(['is_super_admin' => true])->save();
        }

        // One user who belongs to both workspaces, to try the workspace switch.
        if (! User::where('email', 'dua-ruang@jejak171.test')->exists()) {
            User::factory()
                ->inWorkspace($pejabat, WorkspaceRole::Admin)
                ->inWorkspace($parti, WorkspaceRole::Officer, active: false)
                ->create(['name' => 'Pengguna Dua Ruang Contoh', 'email' => 'dua-ruang@jejak171.test']);
        }
    }
}
