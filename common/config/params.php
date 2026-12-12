<?php

declare(strict_types=1);

return [
    'appName' => 'Delivery Management System',
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Delivery Management System',
    'displayTimeZone' => 'Asia/Phnom_Penh',
    'backendUrl' => '/delivery-system/backend/web/',
    'driverPortalUrl' => '/delivery-system/frontend/web/',
    'proofStoragePath' => '@storageProofs',
    'proofMaxSize' => 5 * 1024 * 1024,
    'proofAllowedExtensions' => ['jpg', 'jpeg', 'png', 'webp', 'pdf'],
    'proofAllowedMimeTypes' => [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ],
];
