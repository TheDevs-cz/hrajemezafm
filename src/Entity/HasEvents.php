<?php

declare(strict_types=1);

namespace App\Entity;

trait HasEvents
{
    /**
     * @var list<object>
     */
    private array $domainEvents = [];

    public function recordThat(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    /**
     * @return list<object>
     */
    public function popEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
