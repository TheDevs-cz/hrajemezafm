<?php

declare(strict_types=1);

namespace App\Exception;

final class EditionNotFound extends DomainError
{
    public function __construct()
    {
        parent::__construct('Edice turnaje nebyla nalezena.');
    }
}
