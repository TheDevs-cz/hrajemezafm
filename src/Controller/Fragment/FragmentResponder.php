<?php

declare(strict_types=1);

namespace App\Controller\Fragment;

use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Renders a live <turbo-frame> on its own for the auto-refresh (Stimulus `auto-refresh`). Never cached: a stale
 * copy would show old results.
 */
final readonly class FragmentResponder
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function render(string $template, array $context): Response
    {
        return new Response($this->twig->render($template, $context), Response::HTTP_OK, [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
