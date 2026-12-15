<?php

namespace App\Enums;

/**
 * Where a temporary participant is in the Officer's after-event review. Pending until reviewed.
 * Linked means a roll import (or an Officer) matched them to a voter on the roll.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case ConfirmedNonVoter = 'confirmed_non_voter';
    case Linked = 'linked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu semakan',
            self::ConfirmedNonVoter => 'Disahkan bukan pengundi P.171',
            self::Linked => 'Dipautkan kepada pengundi',
        };
    }
}
