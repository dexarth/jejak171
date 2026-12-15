<?php

namespace App\Enums;

/**
 * Only Confirmed handoffs count as aid received. With `jejak.aid_requires_confirmation` on, a handoff is Pending
 * until a Pegawai or Pentadbir confirms that the aid was physically handed over, and Confirmed is final. With it
 * off (the default), a handoff is recorded as Confirmed straight away, and the label says "Direkodkan".
 */
enum AidStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pengesahan',
            self::Confirmed => self::confirmationRequired() ? 'Disahkan' : 'Direkodkan',
        };
    }

    public static function confirmationRequired(): bool
    {
        return (bool) config('jejak.aid_requires_confirmation');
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
