<?php

declare(strict_types=1);

namespace App\Service\Upload;

use App\Exception\InvalidLogo;
use enshrined\svgSanitize\Sanitizer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Stores uploaded logos under public/uploads/{partners,teams}. The file type is sniffed from the content,
 * raster images are re-encoded to PNG (which drops any payload hidden in the original) and SVGs are sanitised.
 *
 * Files stored during a command are remembered until DispatchDomainEventsMiddleware reports the result: a failed
 * command deletes them (removeStored), so no file is left without a database row pointing at it.
 */
final class LogoUploader implements ResetInterface
{
    /** @var list<string> public paths stored since the last forgetStored()/removeStored() */
    private array $stored = [];

    public const int MAX_BYTES = 2 * 1024 * 1024;
    public const int MAX_DIMENSION = 480;
    /**
     * Longest side of the original raster image (so at most 16 Mpx), checked before GD decodes it: a small
     * compressed file can unpack to gigabytes.
     */
    public const int MAX_SOURCE_SIDE = 4000;

    private const string PUBLIC_PREFIX = 'uploads/';
    private const array RASTER_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
    private const array SVG_TYPES = ['image/svg+xml', 'image/svg'];
    private const array XML_TYPES = ['text/xml', 'application/xml', 'text/plain'];

    public function __construct(
        #[Autowire('%app.upload_dir%')]
        private readonly string $uploadDir,
    ) {
    }

    /**
     * @return string path relative to public/, e.g. "uploads/partners/3fa1….png"
     */
    public function store(\SplFileInfo $file, UploadTarget $target): string
    {
        $path = $file->getPathname();
        if (!is_file($path) || !is_readable($path)) {
            throw InvalidLogo::unreadable();
        }

        if (filesize($path) > self::MAX_BYTES) {
            throw InvalidLogo::tooLarge();
        }

        $content = file_get_contents($path);
        if (false === $content || '' === $content) {
            throw InvalidLogo::unreadable();
        }

        $mimeType = (new \finfo(\FILEINFO_MIME_TYPE))->buffer($content);

        if (in_array($mimeType, self::RASTER_TYPES, true)) {
            return $this->write($target, 'png', $this->reencodeRaster($content));
        }

        if ($this->isSvg($mimeType, $content)) {
            return $this->write($target, 'svg', $this->sanitizeSvg($content));
        }

        throw InvalidLogo::unsupportedType();
    }

    /**
     * The command succeeded: the stored files are referenced now.
     */
    public function forgetStored(): void
    {
        $this->stored = [];
    }

    /**
     * The command failed: its rows were rolled back, so its files go too.
     */
    public function removeStored(): void
    {
        foreach ($this->stored as $publicPath) {
            $this->remove($publicPath);
        }
        $this->stored = [];
    }

    public function reset(): void
    {
        $this->stored = [];
    }

    public function remove(?string $publicPath): void
    {
        if (null === $publicPath) {
            return;
        }

        // Only names this class generates are accepted, so no other file can be reached.
        if (1 !== preg_match('~^uploads/(partners|teams)/[0-9a-f]{32}\.(png|svg)$~', $publicPath)) {
            return;
        }

        $absolutePath = $this->uploadDir.'/'.substr($publicPath, strlen(self::PUBLIC_PREFIX));
        if (is_file($absolutePath)) {
            unlink($absolutePath);
        }
    }

    private function isSvg(string|false $mimeType, string $content): bool
    {
        if (in_array($mimeType, self::SVG_TYPES, true)) {
            return true;
        }

        // finfo reports an SVG without a leading <svg> (e.g. after a long comment) as generic XML or text.
        return in_array($mimeType, self::XML_TYPES, true) && 1 === preg_match('~<svg[\s>]~i', $content);
    }

    private function reencodeRaster(string $content): string
    {
        $size = @getimagesizefromstring($content);
        if (false === $size) {
            throw InvalidLogo::unreadable();
        }
        [$width, $height] = $size;
        if ($width > self::MAX_SOURCE_SIDE || $height > self::MAX_SOURCE_SIDE) {
            throw InvalidLogo::tooManyPixels();
        }

        $source = @imagecreatefromstring($content);
        if (false === $source) {
            throw InvalidLogo::unreadable();
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        if (false !== $transparent) {
            imagefill($canvas, 0, 0, $transparent);
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $encoded = imagepng($canvas, null, 9);
        $png = (string) ob_get_clean();

        if (!$encoded || '' === $png) {
            throw InvalidLogo::unreadable();
        }

        return $png;
    }

    private function sanitizeSvg(string $content): string
    {
        $sanitizer = new Sanitizer();
        $sanitizer->removeRemoteReferences(true);
        $clean = $sanitizer->sanitize($content);

        if (!is_string($clean) || 1 !== preg_match('~<svg[\s>]~i', $clean)) {
            throw InvalidLogo::unreadable();
        }

        return $clean;
    }

    private function write(UploadTarget $target, string $extension, string $content): string
    {
        $directory = $this->uploadDir.'/'.$target->value;
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Upload directory "%s" cannot be created.', $directory));
        }

        $fileName = bin2hex(random_bytes(16)).'.'.$extension;
        if (false === file_put_contents($directory.'/'.$fileName, $content)) {
            throw new \RuntimeException(sprintf('Logo cannot be written to "%s".', $directory));
        }

        return $this->stored[] = self::PUBLIC_PREFIX.$target->value.'/'.$fileName;
    }
}
