<?php

declare(strict_types=1);

namespace common\enums;

final class ProofType
{
    public const PHOTO = 'photo';
    public const SIGNATURE = 'signature';
    public const RECIPIENT_CONFIRMATION = 'recipient_confirmation';

    public static function labels(): array
    {
        return [
            self::PHOTO => 'Photo',
            self::SIGNATURE => 'Signature',
            self::RECIPIENT_CONFIRMATION => 'Recipient confirmation',
        ];
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }
}
