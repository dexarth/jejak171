<?php

namespace App\Enums;

/**
 * Jenis aktiviti: what happens at a program. Whether aid is handed out decides whether the program
 * appears in aid handoff screens later. It never limits who may attend or receive aid.
 */
enum ActivityType: string
{
    case ProgramAndAid = 'program_and_aid';
    case ProgramOnly = 'program_only';
    case AidOnly = 'aid_only';

    public function label(): string
    {
        return match ($this) {
            self::ProgramAndAid => 'Program dan agihan bantuan',
            self::ProgramOnly => 'Program sahaja',
            self::AidOnly => 'Agihan bantuan sahaja',
        };
    }

    /**
     * Aid can be handed out at this kind of program. Aid is recorded only at programs that include it.
     */
    public function includesAid(): bool
    {
        return match ($this) {
            self::ProgramAndAid, self::AidOnly => true,
            self::ProgramOnly => false,
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type) => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
