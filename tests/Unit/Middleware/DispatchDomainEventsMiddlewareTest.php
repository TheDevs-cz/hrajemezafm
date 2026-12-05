<?php

declare(strict_types=1);

namespace App\Tests\Unit\Middleware;

use App\Event\DomainEventsSubscriber;
use App\Middleware\DispatchDomainEventsMiddleware;
use App\Service\Upload\LogoUploader;
use App\Service\Upload\UploadTarget;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Middleware\StackMiddleware;

final class DispatchDomainEventsMiddlewareTest extends TestCase
{
    private string $workDir;
    private LogoUploader $uploader;

    protected function setUp(): void
    {
        $this->workDir = sys_get_temp_dir().'/domain-events-middleware-'.bin2hex(random_bytes(6));
        $this->uploader = new LogoUploader($this->workDir.'/uploads');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->workDir);
    }

    public function testLogoStoredByAFailedCommandIsDeleted(): void
    {
        $stored = null;
        $handler = $this->handler(function () use (&$stored): never {
            $stored = $this->uploader->store($this->png(), UploadTarget::Teams);
            self::assertFileExists($this->absolute($stored));

            throw new \RuntimeException('Commit failed.');
        });

        try {
            $this->dispatch($handler);
            self::fail('The command failure is rethrown.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Commit failed.', $exception->getMessage());
        }

        self::assertIsString($stored);
        self::assertFileDoesNotExist($this->absolute($stored));
    }

    public function testLogoOfASuccessfulCommandStaysWhenALaterCommandFails(): void
    {
        $kept = null;
        $this->dispatch($this->handler(function () use (&$kept): void {
            $kept = $this->uploader->store($this->png(), UploadTarget::Partners);
        }));

        try {
            $this->dispatch($this->handler(static fn (): never => throw new \RuntimeException('Refused.')));
        } catch (\RuntimeException) {
        }

        self::assertIsString($kept);
        self::assertFileExists($this->absolute($kept));
    }

    private function dispatch(MiddlewareInterface $handler): void
    {
        $middleware = new DispatchDomainEventsMiddleware(
            new DomainEventsSubscriber(),
            $this->createStub(MessageBusInterface::class),
            new NullLogger(),
            $this->createStub(EntityManagerInterface::class),
            $this->uploader,
        );
        $middleware->handle(new Envelope(new \stdClass()), new StackMiddleware($handler));
    }

    /**
     * @param \Closure(): void $run
     */
    private function handler(\Closure $run): MiddlewareInterface
    {
        return new readonly class ($run) implements MiddlewareInterface {
            /**
             * @param \Closure(): void $run
             */
            public function __construct(private \Closure $run)
            {
            }

            public function handle(Envelope $envelope, StackInterface $stack): Envelope
            {
                ($this->run)();

                return $envelope;
            }
        };
    }

    private function png(): \SplFileInfo
    {
        $image = imagecreatetruecolor(16, 16);
        $path = $this->workDir.'/in-'.bin2hex(random_bytes(4)).'.png';
        new Filesystem()->mkdir($this->workDir);
        imagepng($image, $path);

        return new \SplFileInfo($path);
    }

    private function absolute(string $publicPath): string
    {
        return $this->workDir.'/'.$publicPath;
    }
}
