<?php

return [
    // Solvix Hub address that issues and renews licences. Empty = this install is not sold on a
    // subscription (no trial, no lock), e.g. Solvix's own or older installs.
    'server' => env('LICENCE_SERVER'),

    // Turns this install into the Solvix Hub (Solvix's own install only).
    'hub' => (bool) env('SOLVIX_HUB', false),

    'trial_days' => (int) env('LICENCE_TRIAL_DAYS', 30),
    'trial_users' => 10,
    'warn_days' => 10,   // "renew soon" from this many days before the end
    'grace_days' => 7,   // after the end: still open, with a warning, for this many days

    'version' => '1.9.0',
];
