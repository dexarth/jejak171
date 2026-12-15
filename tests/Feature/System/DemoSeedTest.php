<?php

use App\Models\User;
use App\Models\Voter;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FakeVoterSeeder;
use Illuminate\Support\Facades\Hash;

/** Runs a seeder directly: `db:seed` would stop and ask for confirmation in production. */
function seedWith(string $seeder): void
{
    app($seeder)->setContainer(app())->__invoke();
}

function demoOn(?string $password = 'demo-password-123'): void
{
    app()->detectEnvironment(fn () => 'production');
    config()->set('jejak.demo', true);
    config()->set('jejak.demo_password', $password);
    config()->set('jejak.fake_voter_count', 30);
}

test('a production deployment seeds no demo users and no fake voters', function () {
    app()->detectEnvironment(fn () => 'production');
    config()->set('jejak.demo', false);

    seedWith(DatabaseSeeder::class);

    expect(User::count())->toBe(0)
        ->and(Voter::count())->toBe(0);
});

test('the fake voter seeder still refuses production when demo mode is off', function () {
    app()->detectEnvironment(fn () => 'production');
    config()->set('jejak.demo', false);

    expect(fn () => seedWith(FakeVoterSeeder::class))->toThrow(RuntimeException::class);
});

test('demo mode seeds the demo users and fake voters with the configured password', function () {
    demoOn();

    seedWith(DatabaseSeeder::class);

    expect(User::count())->toBe(6)
        ->and(Voter::count())->toBe(30)
        ->and(Hash::check('demo-password-123', User::where('email', 'admin@jejak171.test')->firstOrFail()->password))->toBeTrue()
        ->and(Hash::check('password', User::where('email', 'admin@jejak171.test')->firstOrFail()->password))->toBeFalse();
});

test('demo mode can be seeded again without duplicating anything', function () {
    demoOn();

    seedWith(DatabaseSeeder::class);
    seedWith(DatabaseSeeder::class);

    expect(User::count())->toBe(6)
        ->and(Voter::count())->toBe(30);
});

test('demo mode has no default password', function (?string $password) {
    demoOn($password);

    expect(fn () => seedWith(DatabaseSeeder::class))->toThrow(RuntimeException::class);
    expect(User::count())->toBe(0);
})->with([null, '', 'short']);

test('demo mode refuses a database that holds a voter that is not a fake one', function () {
    demoOn();

    Voter::factory()->create(['name' => 'Seseorang Lain']);

    expect(fn () => seedWith(DatabaseSeeder::class))->toThrow(RuntimeException::class);
    expect(User::count())->toBe(0);
});
