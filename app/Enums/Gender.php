<?php

namespace App\Enums;

/**
 * Jantina as stored on the roll row.
 */
enum Gender: string
{
    case Male = 'L';
    case Female = 'P';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Lelaki',
            self::Female => 'Perempuan',
        };
    }
}
