<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * An entity that records domain events. DomainEventsSubscriber collects them on flush and
 * DispatchDomainEventsMiddleware dispatches them after the command transaction commits.
 */
interface EntityWithEvents
{
    public function recordThat(object $event): void;

    /**
     * @return list<object>
     */
    public function popEvents(): array;
}
