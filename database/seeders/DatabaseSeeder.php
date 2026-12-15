<?php

namespace Database\Seeders;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Voter;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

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

        if (app()->isLocal() || config('jejak.demo')) {
            $this->seedDemoUsers($this->demoPassword());
            $this->call(FakeVoterSeeder::class);
        }
    }

    /**
     * Locally the demo password is "password". On a hosted demo (JEJAK_DEMO) it must be set in DEMO_PASSWORD,
     * and the seeder refuses to touch a database that holds anything but fake voters.
     */
    private function demoPassword(): string
    {
        if (app()->isLocal() && ! config('jejak.demo')) {
            return 'password';
        }

        $password = (string) config('jejak.demo_password');

        if (strlen($password) < 12) {
            throw new RuntimeException('Mod demo memerlukan DEMO_PASSWORD sekurang-kurangnya 12 aksara.');
        }

        if (Voter::where('name', 'not like', 'Pengundi Contoh %')->exists()) {
            throw new RuntimeException('Mod demo ditolak: pangkalan data ini mengandungi pengundi yang bukan data contoh.');
        }

        return $password;
    }

    /**
     * One demo user per role, for local development and hosted demos only.
     */
    private function seedDemoUsers(string $password): void
    {
        $hashed = Hash::make($password);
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
                ->create(['name' => $name, 'email' => "$handle@jejak171.test", 'password' => $hashed]);
        }

        // A super admin, above the workspaces: the SPR roll import only. It must set up two-factor on first login.
        if (! User::where('email', 'superadmin@jejak171.test')->exists()) {
            User::factory()->create(['name' => 'Super Admin Contoh', 'email' => 'superadmin@jejak171.test', 'password' => $hashed])
                ->forceFill(['is_super_admin' => true])->save();
        }

        // One user who belongs to both workspaces, to try the workspace switch.
        if (! User::where('email', 'dua-ruang@jejak171.test')->exists()) {
            User::factory()
                ->inWorkspace($pejabat, WorkspaceRole::Admin)
                ->inWorkspace($parti, WorkspaceRole::Officer, active: false)
                ->create(['name' => 'Pengguna Dua Ruang Contoh', 'email' => 'dua-ruang@jejak171.test', 'password' => $hashed]);
        }
    }
}
