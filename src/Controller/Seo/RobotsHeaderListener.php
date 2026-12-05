<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use App\Controller\Public\HomepageController;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * `X-Robots-Tag` for everything that must stay out of search results, also for redirects and non-HTML responses
 * where a <meta name="robots"> cannot help: the organisers' admin and login, the Turbo-frame fragments, the
 * registration endpoint, the printable consent form and every URL carrying a registration confirmation
 * (`?potvrzeni=…`, personal and short-lived). A header already set by the controller wins.
 */
#[AsEventListener(KernelEvents::RESPONSE)]
final readonly class RobotsHeaderListener
{
    private const string HEADER = 'X-Robots-Tag';

    /** Path prefix → directive. */
    private const array RULES = [
        '/admin' => 'noindex, nofollow',
        '/prihlaseni' => 'noindex, nofollow',
        '/odhlaseni' => 'noindex, nofollow',
        '/prihlaska' => 'noindex, nofollow',
        '/_fragment/' => 'noindex',
        '/souhlas-zakonneho-zastupce' => 'noindex, follow',
        '/-/' => 'noindex, nofollow',
    ];

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;
        if ($headers->has(self::HEADER)) {
            return;
        }

        if ($request->query->has(HomepageController::SUCCESS_PARAMETER)) {
            $headers->set(self::HEADER, 'noindex, nofollow');

            return;
        }

        $path = $request->getPathInfo();
        foreach (self::RULES as $prefix => $directive) {
            if ($path === rtrim($prefix, '/') || str_starts_with($path, $prefix)) {
                $headers->set(self::HEADER, $directive);

                return;
            }
        }
    }
}
