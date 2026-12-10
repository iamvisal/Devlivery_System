<?php

declare(strict_types=1);

/**
 * Machine-specific values. Secrets (payment gateway credentials, mail passwords)
 * belong here and are git-ignored; NEVER put them in params.php.
 */
return [
    // ABA PayWay / Bakong KHQR credentials are seeded empty in `system_settings`
    // during Step 2 and overridden here for local development.
    'abaPayway' => [
        'clientId' => '',
        'clientSecret' => '',
        'endpoint' => 'https://merchant.aba-dkh.kh/api',
        'khqr' => '',
    ],
];
