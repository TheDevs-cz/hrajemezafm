<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\EntityWithEvents;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Collects the events that entities recorded and buffers them on flush.
 * DispatchDomainEventsMiddleware dispatches the buffer after the transaction commits.
 */
#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
final class DomainEventsSubscriber implements ResetInterface
{
    /** @var list<object> */
    private array $collected = [];

    /** @var list<object> */
    private array $buffered = [];

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $this->collect($args->getObject());
    }

    /**
     * Entities whose only change is a recorded event (no column changed) get no postUpdate, so they are swept here.
     */
    public function postFlush(PostFlushEventArgs $args): void
    {
        foreach ($args->getObjectManager()->getUnitOfWork()->getIdentityMap() as $entities) {
            foreach ($entities as $entity) {
                $this->collect($entity);
            }
        }

        array_push($this->buffered, ...$this->collected);
        $this->collected = [];
    }

    /**
     * @return list<object>
     */
    public function popBufferedEvents(): array
    {
        $events = $this->buffered;
        $this->buffered = [];

        return $events;
    }

    public function reset(): void
    {
        $this->collected = [];
        $this->buffered = [];
    }

    private function collect(object $entity): void
    {
        if ($entity instanceof EntityWithEvents) {
            array_push($this->collected, ...$entity->popEvents());
        }
    }
}
