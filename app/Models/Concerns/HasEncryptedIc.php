<?php

namespace App\Models\Concerns;

use App\Support\IcNumber;

/**
 * For every model that stores an IC number: Voter and TemporaryParticipant. One place for the rules, so
 * the two cannot drift apart.
 *
 * The IC is never stored in plain text. Assign it with `ic` (any format, dashes allowed), which fills
 * ic_encrypted (encrypted cast, set on the model) and ic_hash (keyed HMAC). Both columns must be hidden
 * from arrays and JSON on the model. Look people up with findByIc() and show them with maskedIc().
 *
 * @property string $ic_encrypted
 * @property string $ic_hash
 */
trait HasEncryptedIc
{
    /**
     * Virtual attribute. Normalises the IC and fills both stored columns, so no code path can store
     * one without the other or store a plain IC.
     */
    public function setIcAttribute(string|IcNumber $ic): void
    {
        $ic = $ic instanceof IcNumber ? $ic : IcNumber::from($ic);

        $this->ic_encrypted = $ic->value();
        $this->ic_hash = $ic->hash();
    }

    /**
     * The decrypted IC. Use it to show a masked number or compute age. Never log, flash or send it on.
     */
    public function icNumber(): IcNumber
    {
        return IcNumber::from($this->ic_encrypted);
    }

    /**
     * The only form of the IC fit for display: ******-**-0042.
     */
    public function maskedIc(): string
    {
        return $this->icNumber()->masked();
    }

    /**
     * Age in whole years from the IC's birth date. Computed, never stored.
     */
    public function age(): ?int
    {
        return $this->icNumber()->age();
    }

    /**
     * Find by IC number in any format. Matches on the keyed hash, never on the IC itself.
     * Returns null for input that is not a 12-digit IC.
     */
    public static function findByIc(string $raw): ?static
    {
        $ic = IcNumber::tryFrom($raw);

        return $ic === null ? null : static::findByIcNumber($ic);
    }

    /**
     * Same lookup for an IC that has already been validated, so the digits are not passed around again.
     */
    public static function findByIcNumber(IcNumber $ic): ?static
    {
        return static::query()->where('ic_hash', $ic->hash())->first();
    }
}
