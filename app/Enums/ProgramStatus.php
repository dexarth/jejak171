<?php

namespace App\Enums;

/**
 * Where a program is in its life: Draf → Pendaftaran dibuka → Selesai. It can be cancelled from any
 * earlier stage. Selesai and Dibatalkan are final. Check-in is allowed only while registration is open.
 */
enum ProgramStatus: string
{
    case Draft = 'draft';
    case RegistrationOpen = 'registration_open';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::RegistrationOpen => 'Pendaftaran dibuka',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * The stages this one may move to.
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Draft => [self::RegistrationOpen, self::Cancelled],
            self::RegistrationOpen => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    /**
     * A finished or cancelled program is a record of what happened and is never edited.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::RegistrationOpen;
    }

    /**
     * Counter staff can record attendance only while registration is open.
     */
    public function acceptsCheckIn(): bool
    {
        return $this === self::RegistrationOpen;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status) => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
