<?php

declare(strict_types=1);

namespace App\EventHandler;

use App\Event\LogoReleased;
use App\Service\Upload\LogoUploader;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(bus: 'event.bus')]
final readonly class DeleteReleasedLogo
{
    public function __construct(
        private LogoUploader $uploader,
    ) {
    }

    public function __invoke(LogoReleased $event): void
    {
        $this->uploader->remove($event->path);
    }
}
