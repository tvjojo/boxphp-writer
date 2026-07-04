<?php

namespace BoxPHP\Writer\Tests\Functional;

use BoxPHP\Writer\Services\UploadService;
use BoxPHP\Writer\Tests\TestCase;

class UploadTest extends TestCase
{
    public function testValidateImage(): void
    {
        $uploadService = $this->createUploadService();

        // Create a temporary valid JPEG file
        $tmpFile = tempnam(sys_get_temp_dir(), 'test_img_');
        $imageContent = file_get_contents(__DIR__ . '/../../src/BoxPHP/Writer/Responses/JsonResponse.php');
        // Use a small valid JPEG-like content for testing
        $validJpeg = "\xFF\xD8\xFF\xE0" . str_repeat("\x00", 100);
        file_put_contents($tmpFile, $validJpeg);

        $file = [
            'name' => 'test.jpg',
            'tmp_name' => $tmpFile,
            'size' => filesize($tmpFile),
            'error' => UPLOAD_ERR_OK,
        ];

        $result = $uploadService->validate($file);
        $this->assertTrue($result['success']);

        unlink($tmpFile);
    }

    public function testValidateInvalidExtension(): void
    {
        $uploadService = $this->createUploadService();

        $file = [
            'name' => 'test.exe',
            'tmp_name' => 'fake.exe',
            'size' => 100,
            'error' => UPLOAD_ERR_OK,
        ];

        $result = $uploadService->validate($file);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('不支持的文件类型', $result['message']);
    }

    public function testValidateOversizeFile(): void
    {
        $uploadService = $this->createUploadService();

        $file = [
            'name' => 'test.jpg',
            'tmp_name' => 'fake.jpg',
            'size' => 20 * 1024 * 1024, // 20MB > 10MB limit
            'error' => UPLOAD_ERR_OK,
        ];

        $result = $uploadService->validate($file);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('文件大小不能超过', $result['message']);
    }

    public function testValidateEmptyFile(): void
    {
        $uploadService = $this->createUploadService();

        $tmpFile = tempnam(sys_get_temp_dir(), 'test_empty_');
        file_put_contents($tmpFile, 'not an image');

        $file = [
            'name' => 'test.png',
            'tmp_name' => $tmpFile,
            'size' => filesize($tmpFile),
            'error' => UPLOAD_ERR_OK,
        ];

        $result = $uploadService->validate($file);
        $this->assertFalse($result['success']);

        unlink($tmpFile);
    }

    private function createUploadService(): UploadService
    {
        $imagesService = $this->createMock(\BoxPHP\Images\ImageService::class);
        return new UploadService($imagesService);
    }
}
