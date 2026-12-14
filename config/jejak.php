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

];
