<?php

declare(strict_types=1);

namespace app\tests\Services;

use Codeception\Test\Unit;
use common\models\AuditLog;
use common\services\AuditLogService;
use common\services\UserService;

final class AuditLogServiceTest extends Unit
{
    public function testWritesAndDecodesAuditLogEntries(): void
    {
        $suffix = bin2hex(random_bytes(3));
        $actor = (new UserService())->create([
            'username' => 'aud_actor_' . $suffix,
            'email' => 'aud_' . $suffix . '@example.com',
            'full_name' => 'Audit User',
        ], 'admin', 'Secret@123');

        $svc = new AuditLogService();
        $entry = $svc->log(
            'test.action',
            'order',
            42,
            ['status' => 'pending'],
            ['status' => 'confirmed'],
            (int) $actor->id,
        );

        self::assertNotNull($entry->id);

        $reloaded = AuditLog::findOne((int) $entry->id);
        self::assertNotNull($reloaded);
        self::assertSame('test.action', $reloaded->action);
        self::assertSame('order', $reloaded->entity_type);
        self::assertSame(42, (int) $reloaded->entity_id);
        self::assertSame(['status' => 'pending'], $reloaded->old_values);
        self::assertSame(['status' => 'confirmed'], $reloaded->new_values);
        self::assertSame((int) $actor->id, (int) $reloaded->user_id);
    }
}
