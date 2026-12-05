<?php

declare(strict_types=1);

namespace App\Exception;

final class GroupsAlreadyClosed extends DomainError
{
    public static function forEditing(): self
    {
        return new self('Skupiny jsou uzavřené. Pro opravu je nejdřív znovu otevři.');
    }

    public static function forDeleting(): self
    {
        return new self('Skupiny jsou uzavřené.');
    }

    public static function forClosing(): self
    {
        return new self('Skupiny jsou už uzavřené.');
    }
}
