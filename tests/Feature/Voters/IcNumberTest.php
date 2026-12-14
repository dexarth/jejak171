<?php

use App\Support\IcNumber;
use Illuminate\Support\Carbon;

// These are made-up numbers (place-of-birth digits 00 never occur on a real MyKad), never real ICs.

it('strips dashes and spaces', function () {
    expect(IcNumber::from('900101-00-1234')->value())->toBe('900101001234')
        ->and(IcNumber::from(' 900101 00 1234 ')->value())->toBe('900101001234')
        ->and(IcNumber::from('900101001234')->value())->toBe('900101001234');
});

it('rejects anything that is not 12 digits', function (string $raw) {
    expect(IcNumber::tryFrom($raw))->toBeNull();
})->with(['', '12345', '90010100123', '9001010012345', '90010100123a', 'abcdefghijkl', '900101--00--12 34x']);

it('throws a clear error from from() on bad input', function () {
    IcNumber::from('12345');
})->throws(InvalidArgumentException::class, 'Nombor IC tidak sah');

it('masks all but the last four digits', function () {
    expect(IcNumber::from('900101-00-0042')->masked())->toBe('******-**-0042');
});

it('hashes the same IC the same way whatever its format', function () {
    $hash = IcNumber::from('900101001234')->hash();

    expect($hash)->toMatch('/^[0-9a-f]{64}$/')
        ->and(IcNumber::from('900101-00-1234')->hash())->toBe($hash)
        ->and(IcNumber::from('900101 00 1234')->hash())->toBe($hash)
        ->and(IcNumber::from('900101-00-1235')->hash())->not->toBe($hash);
});

it('uses a keyed hash, not a plain or APP_KEY based one', function () {
    $ic = IcNumber::from('900101001234');

    expect($ic->hash())->not->toBe(hash('sha256', '900101001234'))
        ->and($ic->hash())->not->toBe(hash_hmac('sha256', '900101001234', config('app.key')))
        ->and($ic->hash())->toBe(hash_hmac('sha256', '900101001234', config('jejak.ic_hash_key')));
});

it('gives a different hash under a different key', function () {
    $ic = IcNumber::from('900101001234');
    $before = $ic->hash();

    config(['jejak.ic_hash_key' => 'another-secret-key-that-is-long-enough-123']);

    expect($ic->hash())->not->toBe($before);
});

it('refuses to hash without a proper key', function (mixed $key) {
    config(['jejak.ic_hash_key' => $key]);

    IcNumber::from('900101001234')->hash();
})->with([null, '', 'too-short'])->throws(RuntimeException::class, 'IC_HASH_KEY');

it('works out the birth date and age from YYMMDD', function () {
    $today = Carbon::parse('2026-12-14');

    expect(IcNumber::from('900101001234')->birthDate($today)->toDateString())->toBe('1990-01-01')
        ->and(IcNumber::from('900101001234')->age($today))->toBe(36)
        ->and(IcNumber::from('001214001234')->birthDate($today)->toDateString())->toBe('2000-12-14')
        ->and(IcNumber::from('001214001234')->age($today))->toBe(26)
        ->and(IcNumber::from('001214001234')->age(Carbon::parse('2026-12-13')))->toBe(25);
});

it('picks the century that does not put the birth in the future', function () {
    $today = Carbon::parse('2026-12-14');

    expect(IcNumber::from('261214001234')->birthDate($today)->toDateString())->toBe('2026-12-14')
        ->and(IcNumber::from('261215001234')->birthDate($today)->toDateString())->toBe('1926-12-15');
});

it('returns no birth date or age when the first six digits are not a real date', function () {
    expect(IcNumber::from('901301001234')->birthDate())->toBeNull()
        ->and(IcNumber::from('900230001234')->age())->toBeNull();
});

it('accepts 29 February only in a leap year', function () {
    $today = Carbon::parse('2026-12-14');

    expect(IcNumber::from('000229001234')->birthDate($today)->toDateString())->toBe('2000-02-29')
        ->and(IcNumber::from('030229001234')->birthDate($today))->toBeNull();
});

it('keeps the digits out of dumps and JSON, and cannot be cast to a string', function () {
    $ic = IcNumber::from('900101001234');

    expect(print_r($ic, true))->not->toContain('900101001234')->toContain('******-**-1234')
        ->and(json_encode($ic))->toBe('"******-**-1234"')
        ->and(json_encode(['ic' => $ic]))->not->toContain('900101001234')
        ->and(method_exists($ic, '__toString'))->toBeFalse();
});
