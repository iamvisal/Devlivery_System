<?php

declare(strict_types=1);

namespace common\exceptions;

use yii\base\UserException;

/**
 * A business-rule violation whose message is safe to show to end users.
 */
class ServiceException extends UserException
{
}
