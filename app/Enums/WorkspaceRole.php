<?php

namespace App\Enums;

/**
 * A user's role inside one workspace (assigned per membership, not per user).
 */
enum WorkspaceRole: string
{
    case Admin = 'admin';
    case Officer = 'officer';
    case CounterStaff = 'counter_staff';
    case Viewer = 'viewer';

    /**
     * The Bahasa Melayu label shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Pentadbir',
            self::Officer => 'Pegawai',
            self::CounterStaff => 'Petugas Kaunter',
            self::Viewer => 'Pemerhati',
        };
    }
}
