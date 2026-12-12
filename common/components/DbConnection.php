<?php

declare(strict_types=1);

namespace common\components;

use yii\db\Connection;

/**
 * Yii2 Connection with support for session initialization SQL statements.
 *
 * Used to guarantee UTC timestamps and strict SQL mode regardless of the
 * server-wide defaults configured in XAMPP.
 */
class DbConnection extends Connection
{
    /**
     * @var string[] SQL statements executed immediately after connecting.
     */
    public array $initSQLs = [];

    protected function initConnection(): void
    {
        parent::initConnection();

        foreach ($this->initSQLs as $sql) {
            $this->pdo->exec($sql);
        }
    }
}
