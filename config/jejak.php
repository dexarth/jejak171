<?php

return [

    /*
    |--------------------------------------------------------------------------
    | IC lookup key
    |--------------------------------------------------------------------------
    |
    | HMAC-SHA256 secret behind voters.ic_hash. It is kept outside the database
    | and is deliberately not APP_KEY, so rotating or leaking one does not
    | break or expose the other. A plain or salted SHA-256 of an IC number can
    | be brute-forced because the MyKad keyspace is small, which is why this
    | is a keyed hash. If the key is lost, every IC lookup fails.
    |
    */

    'ic_hash_key' => env('IC_HASH_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Fake voters
    |--------------------------------------------------------------------------
    |
    | How many fake voters FakeVoterSeeder creates. Local and test use only.
    | Real voters come from the SPR roll import, never from a seeder.
    |
    */

    'fake_voter_count' => (int) env('FAKE_VOTER_COUNT', 100),

    /*
    |--------------------------------------------------------------------------
    | Passkeys
    |--------------------------------------------------------------------------
    |
    | Login with a passkey (WebAuthn), and registering passkeys in the security
    | settings. Off by default. When off, the passkey routes answer 404 (see
    | BlockPasskeysWhenDisabled) and the screens hide every passkey option.
    | Passkeys already registered are kept, and work again if this is turned on.
    |
    */

    'passkeys_enabled' => (bool) env('PASSKEYS_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Mandatory two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Off by default, for testing and demos. Off means two-factor is not in use at
    | all: nobody is forced to set it up (User::mustUseTwoFactor), nobody is asked
    | for the code at login, even an account that set it up earlier
    | (RedirectIfTwoFactorRequired), and the security settings hide the setup.
    | On means Pentadbir, Pegawai and the super admin cannot use the app until they
    | have confirmed two-factor, and then they are asked for the code at login.
    | Turn it on before the system holds real voter data.
    |
    */

    'two_factor_required' => (bool) env('TWO_FACTOR_REQUIRED', false),

    /*
    |--------------------------------------------------------------------------
    | Privacy notice at the counter
    |--------------------------------------------------------------------------
    |
    | Off by default, for now. Off means the counter screens do not ask staff to
    | tick that the privacy notice was given, and an attendance can be recorded
    | without it (the confirmation time stays empty). On means the tick is
    | required everywhere an attendance is recorded, including entries typed
    | offline, and the model refuses an attendance without it. Turn it on once the
    | client supplies the approved notice, and certainly before real voter data.
    |
    */

    'privacy_notice_required' => (bool) env('PRIVACY_NOTICE_REQUIRED', false),

    /*
    |--------------------------------------------------------------------------
    | Aid confirmation
    |--------------------------------------------------------------------------
    |
    | Off (the default): aid counts as soon as it is recorded, and a Pegawai or
    | Pentadbir can remove a record made by mistake. On: a handoff starts as
    | "Menunggu pengesahan" and counts only after a Pegawai or Pentadbir confirms
    | the physical handoff, and a confirmed one is final. Handoffs recorded while
    | it was off stay as they are when it is switched on.
    |
    */

    'aid_requires_confirmation' => (bool) env('AID_REQUIRES_CONFIRMATION', false),

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | For a hosted demo that holds fake data only. It lets `db:seed` create the
    | demo users and fake voters outside the local environment, with the password
    | in DEMO_PASSWORD (there is no default, so a demo never has a known password).
    | The seeder refuses to run if the database holds any voter that is not a fake
    | one. Never switch this on for a deployment that holds the real SPR roll.
    |
    */

    'demo' => (bool) env('JEJAK_DEMO', false),

    'demo_password' => env('DEMO_PASSWORD'),

];
