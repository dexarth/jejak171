<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use JsonSerializable;
use RuntimeException;

/**
 * A Malaysian IC (MyKad) number.
 *
 * The only way to handle an IC in code. It normalises the input (dashes and spaces are stripped),
 * produces the keyed hash used for every lookup, and masks the number for display. It deliberately
 * does not implement Stringable and hides its digits from dump(), var_dump() and json_encode(), so
 * a plaintext IC cannot end up in a log, a page prop or a flash message by accident. Only value()
 * returns the digits, and its one legitimate caller is the encrypted column on the model.
 */
final readonly class IcNumber implements JsonSerializable
{
    private function __construct(private string $digits) {}

    /**
     * Normalise raw input. Returns null unless it is exactly 12 digits once dashes and spaces are removed.
     */
    public static function tryFrom(string $raw): ?self
    {
        $digits = preg_replace('/[\s-]+/', '', $raw);

        return $digits !== null && preg_match('/^\d{12}$/', $digits) === 1 ? new self($digits) : null;
    }

    /**
     * @throws InvalidArgumentException when the input is not a 12-digit IC number
     */
    public static function from(string $raw): self
    {
        return self::tryFrom($raw) ?? throw new InvalidArgumentException('Nombor IC tidak sah. Ia mesti 12 digit.');
    }

    /**
     * The normalised digits. Only for the encrypted column. Never log, flash or send to the browser.
     */
    public function value(): string
    {
        return $this->digits;
    }

    /**
     * HMAC-SHA256 of the normalised digits, keyed with IC_HASH_KEY (not APP_KEY). Used for every lookup.
     *
     * @throws RuntimeException when the key is missing or too short
     */
    public function hash(): string
    {
        $key = config('jejak.ic_hash_key');

        if (! is_string($key) || strlen($key) < 32) {
            throw new RuntimeException('IC_HASH_KEY mesti ditetapkan dalam .env (sekurang-kurangnya 32 aksara) dan berbeza daripada APP_KEY.');
        }

        return hash_hmac('sha256', $this->digits, $key);
    }

    /**
     * For display: only the last four digits, for example ******-**-0042.
     */
    public function masked(): string
    {
        return '******-**-'.substr($this->digits, -4);
    }

    /**
     * The birth date encoded in the first six digits (YYMMDD), or null when they are not a real date.
     * The century is the one that does not put the birth in the future.
     */
    public function birthDate(?CarbonInterface $today = null): ?CarbonImmutable
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        $yy = (int) substr($this->digits, 0, 2);
        $month = (int) substr($this->digits, 2, 2);
        $day = (int) substr($this->digits, 4, 2);

        foreach ([2000 + $yy, 1900 + $yy] as $year) {
            if (! checkdate($month, $day, $year)) {
                continue;
            }

            $birth = CarbonImmutable::create($year, $month, $day)->startOfDay();

            if ($birth->lessThanOrEqualTo($today)) {
                return $birth;
            }
        }

        return null;
    }

    /**
     * Age in whole years, computed from the IC and never stored.
     */
    public function age(?CarbonInterface $today = null): ?int
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();

        return $this->birthDate($today)?->diff($today)->y;
    }

    /**
     * @return array{masked: string}
     */
    public function __debugInfo(): array
    {
        return ['masked' => $this->masked()];
    }

    public function jsonSerialize(): string
    {
        return $this->masked();
    }
}
