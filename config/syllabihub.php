<?php

return [

    /*
    |--------------------------------------------------------------------------
    | FRRS handoff transaction
    |--------------------------------------------------------------------------
    |
    | Lifetimes follow the approved contract values (D-03/D-04): a 60-second
    | authorization code and a 10-minute pending transaction. The state value is
    | generated from this many random bytes and only its hash is stored.
    |
    */

    'handoff' => [
        'transaction_lifetime' => (int) env('SYLLABIHUB_HANDOFF_TRANSACTION_LIFETIME', 600),
        'state_bytes' => 32,
        'entry_a' => 'entry_a',
        'entry_b' => 'entry_b',
    ],

    /*
    |--------------------------------------------------------------------------
    | Session persistence verification (D-49)
    |--------------------------------------------------------------------------
    |
    | Approach B requires an authoritative read-after-write verification of the
    | persisted SyllabiHub session before a pending context may become active.
    | Cookie presence or a successful StartSession return is never sufficient.
    | The `database` driver reads the actual session row through the write
    | connection. Any other driver must fail closed until an authoritative read
    | path is implemented and tested.
    |
    */

    'session' => [
        'verification' => [
            'enabled' => (bool) env('SYLLABIHUB_SESSION_VERIFY', true),
            'driver' => env('SYLLABIHUB_SESSION_VERIFY_DRIVER', 'database'),
        ],
    ],

];
