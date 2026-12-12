<?php

declare(strict_types=1);

namespace common\exceptions;

use yii\base\Model;

/**
 * Raised when one or more ActiveRecord/Form models fail validation.
 */
class ValidationException extends ServiceException
{
    /** @var array<string, string[]> */
    public array $errors = [];

    public static function fromModel(Model $model): self
    {
        $exception = new self('Please correct the highlighted errors.');
        $exception->errors = $model->getErrors();
        return $exception;
    }

    public static function fromErrors(array $errors): self
    {
        $exception = new self('Please correct the highlighted errors.');
        $exception->errors = $errors;
        return $exception;
    }

    public function getFirstError(): string
    {
        foreach ($this->errors as $messages) {
            if (!empty($messages)) {
                return (string) reset($messages);
            }
        }
        return $this->getMessage();
    }
}
