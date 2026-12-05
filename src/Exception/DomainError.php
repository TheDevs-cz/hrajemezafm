<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * A broken domain rule. The message is the exact Czech text shown to the user (docs/design-brief.md).
 */
abstract class DomainError extends \DomainException
{
}
