<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Upload;

use App\Exception\InvalidLogo;
use App\Service\Upload\LogoUploader;
use App\Service\Upload\UploadTarget;
use PHPUnit\Framework\TestCase;

final class LogoUploaderTest extends TestCase
{
    private string $workDir;
    private string $uploadDir;
    private LogoUploader $uploader;

    protected function setUp(): void
    {
        $this->workDir = sys_get_temp_dir().'/logo-uploader-'.bin2hex(random_bytes(6));
        $this->uploadDir = $this->workDir.'/public/uploads';
        mkdir($this->workDir.'/in', 0o777, true);
        $this->uploader = new LogoUploader($this->uploadDir);
    }

    protected function tearDown(): void
    {
        $this->removeTree($this->workDir);
    }

    public function testPngKeepsAlphaAndSmallSize(): void
    {
        $image = imagecreatetruecolor(100, 50);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 255, 0, 0, 127));
        $source = $this->workDir.'/in/logo.png';
        imagepng($image, $source);

        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);

        self::assertMatchesRegularExpression('~^uploads/partners/[0-9a-f]{32}\.png$~', $path);
        $stored = $this->storedImage($path);
        self::assertSame(100, imagesx($stored));
        self::assertSame(50, imagesy($stored));
        $alpha = (imagecolorat($stored, 10, 10) >> 24) & 0x7F;
        self::assertSame(127, $alpha);
    }

    public function testLargeJpegIsDownscaledToPng(): void
    {
        $image = imagecreatetruecolor(2000, 1000);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 0, 120, 200));
        $source = $this->workDir.'/in/photo.jpg';
        imagejpeg($image, $source);

        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Teams);

        self::assertMatchesRegularExpression('~^uploads/teams/[0-9a-f]{32}\.png$~', $path);
        self::assertSame('image/png', mime_content_type($this->absolute($path)));
        $stored = $this->storedImage($path);
        self::assertSame(480, imagesx($stored));
        self::assertSame(240, imagesy($stored));
    }

    public function testWebpIsReencodedToPng(): void
    {
        $image = imagecreatetruecolor(300, 600);
        $source = $this->workDir.'/in/logo.webp';
        imagewebp($image, $source);

        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);

        self::assertStringEndsWith('.png', $path);
        $stored = $this->storedImage($path);
        self::assertSame(240, imagesx($stored));
        self::assertSame(480, imagesy($stored));
    }

    public function testSvgIsSanitised(): void
    {
        $source = $this->workDir.'/in/logo.svg';
        file_put_contents($source, <<<'SVG'
            <?xml version="1.0" encoding="UTF-8"?>
            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="10" height="10" onload="alert(1)">
              <script>alert(document.cookie)</script>
              <image xlink:href="https://evil.example/track.png" width="1" height="1"/>
              <rect width="10" height="10" fill="#29b2ec"/>
            </svg>
            SVG);

        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);

        self::assertMatchesRegularExpression('~^uploads/partners/[0-9a-f]{32}\.svg$~', $path);
        $svg = (string) file_get_contents($this->absolute($path));
        self::assertStringContainsString('<rect', $svg);
        self::assertStringNotContainsStringIgnoringCase('<script', $svg);
        self::assertStringNotContainsStringIgnoringCase('onload', $svg);
        self::assertStringNotContainsString('evil.example', $svg);
    }

    public function testPhpFileWithImageExtensionIsRejected(): void
    {
        $source = $this->workDir.'/in/shell.png';
        file_put_contents($source, "<?php echo 'pwned';\n");

        $this->expectExceptionObject(InvalidLogo::unsupportedType());

        $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);
    }

    public function testFileOverTwoMegabytesIsRejected(): void
    {
        $source = $this->workDir.'/in/huge.png';
        file_put_contents($source, str_repeat('A', LogoUploader::MAX_BYTES + 1));

        $this->expectExceptionObject(InvalidLogo::tooLarge());

        $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);
    }

    public function testCorruptRasterIsRejected(): void
    {
        $source = $this->workDir.'/in/broken.png';
        imagepng(imagecreatetruecolor(50, 50), $source);
        $png = (string) file_get_contents($source);
        file_put_contents($source, substr($png, 0, 40));

        $this->expectExceptionObject(InvalidLogo::unreadable());

        $this->uploader->store(new \SplFileInfo($source), UploadTarget::Partners);
    }

    public function testRasterOverTheSideLimitIsRejectedBeforeDecoding(): void
    {
        $source = $this->workDir.'/in/wide.png';
        imagepng(imagecreatetruecolor(LogoUploader::MAX_SOURCE_SIDE + 1, 1), $source);

        $this->expectExceptionObject(InvalidLogo::tooManyPixels());
        $this->expectExceptionMessage('Logo je moc velké, může mít nejvýš 4000 × 4000 px.');

        $this->uploader->store(new \SplFileInfo($source), UploadTarget::Teams);
    }

    public function testRasterAtTheSideLimitIsAccepted(): void
    {
        $source = $this->workDir.'/in/tall.png';
        imagepng(imagecreatetruecolor(1, LogoUploader::MAX_SOURCE_SIDE), $source);

        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Teams);

        self::assertSame(LogoUploader::MAX_DIMENSION, imagesy($this->storedImage($path)));
    }

    public function testMissingFileIsRejected(): void
    {
        $this->expectExceptionObject(InvalidLogo::unreadable());

        $this->uploader->store(new \SplFileInfo($this->workDir.'/in/missing.png'), UploadTarget::Partners);
    }

    public function testRemoveDeletesStoredFile(): void
    {
        $source = $this->workDir.'/in/logo.png';
        imagepng(imagecreatetruecolor(10, 10), $source);
        $path = $this->uploader->store(new \SplFileInfo($source), UploadTarget::Teams);

        $this->uploader->remove($path);

        self::assertFileDoesNotExist($this->absolute($path));
    }

    public function testRemoveIgnoresNullAndPathsOutsideUploads(): void
    {
        $victim = $this->uploadDir.'/victim.txt';
        mkdir($this->uploadDir.'/partners', 0o777, true);
        file_put_contents($victim, 'keep');
        $outside = $this->workDir.'/secret.png';
        file_put_contents($outside, 'keep');

        $this->uploader->remove(null);
        $this->uploader->remove('uploads/victim.txt');
        $this->uploader->remove('uploads/partners/../victim.txt');
        $this->uploader->remove('uploads/partners/../../../secret.png');
        $this->uploader->remove('/etc/passwd');

        self::assertFileExists($victim);
        self::assertFileExists($outside);
    }

    private function absolute(string $publicPath): string
    {
        return $this->workDir.'/public/'.$publicPath;
    }

    private function storedImage(string $publicPath): \GdImage
    {
        $image = imagecreatefrompng($this->absolute($publicPath));
        self::assertInstanceOf(\GdImage::class, $image);

        return $image;
    }

    private function removeTree(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            \assert($item instanceof \SplFileInfo);
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
