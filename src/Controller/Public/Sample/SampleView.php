<?php

declare(strict_types=1);

namespace App\Controller\Public\Sample;

use Symfony\Component\HttpFoundation\Request;

/**
 * TEMPORARY: picks the sample state from the query string outside production (`?ukazka=`, `?prihlaska=`).
 * Remove together with SampleData.
 */
final class SampleView
{
    public static function data(Request $request, string $environment): SampleData
    {
        return SampleData::fromQuery('prod' === $environment ? null : $request->query->getString('ukazka'));
    }

    public static function registrationVariant(Request $request, string $environment, string $variant): bool
    {
        return 'prod' !== $environment && $variant === $request->query->getString('prihlaska');
    }
}
