<?php

declare(strict_types=1);

return [
    'adminEmail' => 'admin@satya.local',
    'company' => [
        'name' => 'Satya Delivery',
        'supportEmail' => 'support@satya.local',
    ],
    // Supported currencies; KHR amounts are also denominated in USD-converted KHR.
    'currencies' => ['USD', 'KHR'],
    'user.passwordResetTokenExpire' => 3600,
];
