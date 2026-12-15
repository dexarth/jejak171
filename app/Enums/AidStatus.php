<?php

namespace App\Enums;

/**
 * An aid handoff is Pending until a Pegawai or Pentadbir confirms that the aid was physically handed over.
 * Only Confirmed handoffs count as aid received. Confirmed is final.
 */
enum AidStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pengesahan',
            self::Confirmed => 'Disahkan',
        };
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
