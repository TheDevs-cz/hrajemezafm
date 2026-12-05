<?php

declare(strict_types=1);

namespace App\Controller\Admin\Testing;

use App\Exception\DomainError;

/**
 * A demo helper cannot run in the current state; the message is the prototype's wording for the „Testování“ tab.
 */
final class DemoStepRefused extends DomainError
{
}
