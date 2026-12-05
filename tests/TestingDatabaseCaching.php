<?php

declare(strict_types=1);

namespace App\Tests;

use Symfony\Component\Finder\Finder;

final class TestingDatabaseCaching
{
    public static function hashDirectory(string $directory): string
    {
        $hashes = [];
        foreach ((new Finder())->in($directory)->name('*.php')->files()->sortByName() as $file) {
            $hashes[] = md5_file($file->getPathname());
        }

        return md5(implode('', $hashes));
    }

    public static function isUpToDate(string $cacheFile, string $hash): bool
    {
        return is_file($cacheFile) && file_get_contents($cacheFile) === $hash;
    }
}
