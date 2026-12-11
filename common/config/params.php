<?php

declare(strict_types=1);

return [
    'adminEmail' => 'admin@satya.local',
    'company' => [
        'name' => 'visal Delivery',
        'supportEmail' => 'support@satya.local',
    ],
    // Supported currencies; KHR amounts are also denominated in USD-converted KHR.
    'currencies' => ['USD', 'KHR'],
    // Official-style USD->KHR rate used by MoneyDisplayWidget and the admin KPI
    // helpers. Kept in one place so all tiers format KHR identically.
    'khrRate' => 4100,
    'user.passwordResetTokenExpire' => 3600,
    // Step 5: live GPS tracking. The lightweight WebSocket server (websocket/server)
    // ingests events via a plain HTTP POST (Yii -> ws-server) and pushes them to
    // connected dispatcher maps and public tracking views (ws-server -> browsers).
    'tracking' => [
        'wsIngestUrl' => 'http://127.0.0.1:8090/ingest',
        'wsClientUrl' => 'ws://localhost:8090',
        'wsSecret' => '',
        // A driver counts as "online" on the map if a fix arrived within this
        // window (covers the 60s idle ping plus one missed tick).
        'onlineWindowSeconds' => 120,
    ],
];
