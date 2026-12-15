<?php

namespace App\Enums;

/**
 * Bangsa is a voluntary declaration by the person. It defaults to NotStated and is never inferred
 * from the name, the IC or anything else.
 *
 * The list is a placeholder until the client confirms the categories they want. It is stored as a
 * string, so changing the list later needs no migration.
 */
enum Bangsa: string
{
    case NotStated = 'tidak_dinyatakan';
    case Malay = 'melayu';
    case Chinese = 'cina';
    case Indian = 'india';
    case KadazanDusun = 'kadazan_dusun';
    case Bajau = 'bajau';
    case Murut = 'murut';
    case OtherSabahBumiputera = 'bumiputera_sabah_lain';
    case Other = 'lain_lain';

    public function label(): string
    {
        return match ($this) {
            self::NotStated => 'Tidak dinyatakan',
            self::Malay => 'Melayu',
            self::Chinese => 'Cina',
            self::Indian => 'India',
            self::KadazanDusun => 'Kadazan-Dusun',
            self::Bajau => 'Bajau',
            self::Murut => 'Murut',
            self::OtherSabahBumiputera => 'Bumiputera Sabah lain',
            self::Other => 'Lain-lain',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $bangsa) => ['value' => $bangsa->value, 'label' => $bangsa->label()],
            self::cases(),
        );
    }
}
