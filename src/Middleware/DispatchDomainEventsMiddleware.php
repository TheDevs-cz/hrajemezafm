<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Event\DomainEventsSubscriber;
use App\Service\Upload\LogoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Dispatches the domain events recorded during a command AFTER its transaction commits.
 * It sits before doctrine_transaction, so a failing event handler (e.g. a mail template error)
 * is logged and never rolls back the command.
 *
 * When the command fails, its transaction is rolled back and the entity manager is cleared, so the rest
 * of the request (e.g. re-rendering the form with the error) reads the database state, not half-applied changes.
 * Logo files the command stored are deleted then, because no row points at them.
 */
final readonly class DispatchDomainEventsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private DomainEventsSubscriber $domainEvents,
        #[Autowire(service: 'event.bus')]
        private MessageBusInterface $eventBus,
        private LoggerInterface $logger,
        private EntityManagerInterface $entityManager,
        private LogoUploader $uploader,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        try {
            $envelope = $stack->next()->handle($envelope, $stack);
        } catch (\Throwable $exception) {
            $this->domainEvents->reset();
            $this->entityManager->clear();
            $this->uploader->removeStored();

            throw $exception;
        }
        $this->uploader->forgetStored();

        // Event handlers can record further events, so keep going until the buffer is empty.
        while ([] !== $events = $this->domainEvents->popBufferedEvents()) {
            foreach ($events as $event) {
                try {
                    $this->eventBus->dispatch($event);
                } catch (\Throwable $exception) {
                    $this->logger->error('Domain event handler failed.', ['event' => $event::class, 'exception' => $exception]);
                }
            }
        }

        return $envelope;
    }
}
