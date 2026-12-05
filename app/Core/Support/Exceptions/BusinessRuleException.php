<?php

namespace App\Core\Support\Exceptions;

use RuntimeException;

/**
 * A business rule refused the action (e.g. "you cannot deactivate the last admin").
 * The message is already translated and safe to show to the user.
 */
class BusinessRuleException extends RuntimeException
{
    public static function because(string $translationKey, array $replace = []): self
    {
        return new self(__($translationKey, $replace));
    }
}
