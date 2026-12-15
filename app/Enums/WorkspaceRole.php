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

    /**
     * Who may look voters up by IC and read or edit their profiles. Counter staff only check people in
     * at a program, and Viewers see dashboard totals, never individuals.
     */
    public function canManageVoterProfiles(): bool
    {
        return match ($this) {
            self::Admin, self::Officer => true,
            self::CounterStaff, self::Viewer => false,
        };
    }

    /**
     * Who may create programs, edit them and move them through their stages.
     */
    public function canManagePrograms(): bool
    {
        return match ($this) {
            self::Admin, self::Officer => true,
            self::CounterStaff, self::Viewer => false,
        };
    }

    /**
     * Who may record attendance at the counter. Viewers only see dashboard totals.
     */
    public function canCheckIn(): bool
    {
        return match ($this) {
            self::Admin, self::Officer, self::CounterStaff => true,
            self::Viewer => false,
        };
    }

    /**
     * Admin and Officer can see voter profiles and confirm aid, so they must use two-factor authentication.
     */
    public function requiresTwoFactor(): bool
    {
        return match ($this) {
            self::Admin, self::Officer => true,
            self::CounterStaff, self::Viewer => false,
        };
    }
}
