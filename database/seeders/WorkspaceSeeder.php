<?php

namespace Database\Seeders;

use App\Models\Workspace;
use Illuminate\Database\Seeder;

class WorkspaceSeeder extends Seeder
{
    /**
     * The two isolated workspaces. Safe to run again.
     */
    public function run(): void
    {
        foreach ([
            'pejabat_yb' => 'Pejabat YB',
            'parti' => 'Parti',
        ] as $key => $name) {
            Workspace::updateOrCreate(['key' => $key], ['name' => $name]);
        }
    }
}
