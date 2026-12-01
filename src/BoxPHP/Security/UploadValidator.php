<?php
/**
 * BoxPHP Writer - 上传安全校验
 *
 * @package BoxPHP\Security
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Security;

final class UploadValidator
{
    private const IMAGE_MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
    ];

    public static function validateUploadedFile(mixed $file, int $maxBytes, array $allowedMimeTypes = []): array
    {
        if (!is_array($file)) {
            return ['valid' => false, 'error' => '缺少上传文件'];
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => '文件上传失败'];
        }
        if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'error' => '上传文件来源不可信'];
        }

        $size = filesize($file['tmp_name']);
        if ($size === false || $size <= 0 || $size > $maxBytes || (int)($file['size'] ?? 0) > $maxBytes) {
            return ['valid' => false, 'error' => '文件过大或为空'];
        }

        $imageInfo = getimagesize($file['tmp_name']);
        $mime = is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '';
        if ($mime === '') {
            return ['valid' => false, 'error' => '无法识别文件类型'];
        }
        if ($allowedMimeTypes !== [] && !in_array($mime, $allowedMimeTypes, true)) {
            return ['valid' => false, 'error' => '不支持的文件格式'];
        }

        $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ((self::IMAGE_MIME_TYPES[$extension] ?? null) !== $mime) {
            return ['valid' => false, 'error' => '文件内容与扩展名不匹配'];
        }

        return ['valid' => true, 'path' => $file['tmp_name'], 'size' => $size, 'mime' => $mime, 'extension' => $extension];
    }

    public static function imageMimeTypes(): array
    {
        return array_values(array_unique(self::IMAGE_MIME_TYPES));
    }
}
