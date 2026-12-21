<?php

namespace Tests\Feature;

use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_png_and_jpeg_uploads_are_converted_to_webp_and_resized(): void
    {
        if (!function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        Storage::fake('public');
        $service = new ImageUploadService();

        // Create a real oversized PNG (2000x1000) with transparency
        $pngTmp = tempnam(sys_get_temp_dir(), 'test_png_') . '.png';
        $img = imagecreatetruecolor(2000, 1000);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $bg = imagecolorallocatealpha($img, 37, 99, 235, 64);
        imagefilledrectangle($img, 0, 0, 2000, 1000, $bg);
        imagepng($img, $pngTmp);
        imagedestroy($img);

        $uploadedPng = new UploadedFile($pngTmp, 'banner.png', 'image/png', null, true);
        $storedPath = $service->storeAsWebp($uploadedPng, 'banners', 'public', 1200, 80);

        $this->assertStringStartsWith('banners/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $info = getimagesize(Storage::disk('public')->path($storedPath));
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(1200, $info[0]);
        $this->assertSame(600, $info[1]);

        @unlink($pngTmp);
    }

    public function test_svg_upload_is_preserved_without_conversion(): void
    {
        Storage::fake('public');
        $service = new ImageUploadService();

        $svgTmp = tempnam(sys_get_temp_dir(), 'test_svg_') . '.svg';
        file_put_contents($svgTmp, '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>');

        $uploadedSvg = new UploadedFile($svgTmp, 'logo.svg', 'image/svg+xml', null, true);
        $storedPath = $service->storeAsWebp($uploadedSvg, 'companies/logos', 'public', 600, 85);

        $this->assertStringEndsWith('.svg', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        @unlink($svgTmp);
    }

    public function test_convert_existing_file_creates_webp_next_to_original(): void
    {
        if (!function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is not available.');
        }

        $jpgTmp = tempnam(sys_get_temp_dir(), 'test_jpg_') . '.jpg';
        $img = imagecreatetruecolor(800, 400);
        $color = imagecolorallocate($img, 16, 185, 129);
        imagefilledrectangle($img, 0, 0, 800, 400, $color);
        imagejpeg($img, $jpgTmp, 90);
        imagedestroy($img);

        $service = new ImageUploadService();
        $webpPath = $service->convertExistingFileToWebp($jpgTmp, 400, 80, true);

        $this->assertNotNull($webpPath);
        $this->assertStringEndsWith('.webp', $webpPath);
        $this->assertFileExists($webpPath);
        $this->assertFileDoesNotExist($jpgTmp);

        $info = getimagesize($webpPath);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertSame(400, $info[0]);
        $this->assertSame(200, $info[1]);

        @unlink($webpPath);
    }
}
