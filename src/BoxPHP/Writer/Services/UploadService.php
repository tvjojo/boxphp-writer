<?php
/**
 * BoxPHP Writer - 上传服务
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

use BoxPHP\Images\ImageService as ImagesService;

class UploadService extends BaseService
{
    /**
     * @var \BoxPHP\Images\ImageService 图像服务
     */
    protected ImagesService $imagesService;

    /**
     * UploadService 构造函数
     */
    public function __construct(ImagesService $imagesService)
    {
        $this->imagesService = $imagesService;
    }

    /**
     * 上传图片
     *
     * @param array $file 文件数组
     * @param string $path 存储路径
     * @param array $options 处理选项
     * @return array 上传结果
     */
    public function upload(array $file, string $path = '', array $options = []): array
    {
        try {
            $result = $this->imagesService->upload($file['tmp_name'], $file['name'], $options);
            return [
                'success' => true,
                'data' => $result,
                'message' => '图片上传成功'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'data' => null,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * 删除图片
     *
     * @param string $storedName 存储的文件名
     * @return array 删除结果
     */
    public function delete(string $storedName): array
    {
        $success = $this->imagesService->delete($storedName);
        return [
            'success' => $success,
            'message' => $success ? '图片删除成功' : '图片删除失败'
        ];
    }

    /**
     * 获取图片信息
     *
     * @param string $storedName 存储的文件名
     * @return array 获取结果
     */
    public function getInfo(string $storedName): array
    {
        $info = $this->imagesService->getInfo($storedName);
        if ($info) {
            return [
                'success' => true,
                'data' => $info,
                'message' => '获取图片信息成功'
            ];
        } else {
            return [
                'success' => false,
                'data' => null,
                'message' => '图片不存在'
            ];
        }
    }

    /**
     * 验证文件
     *
     * @param array $file 文件数组
     * @return array 验证结果
     */
    public function validate(array $file): array
    {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $maxSize = 10 * 1024 * 1024; // 10MB

        // 验证文件类型
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions)) {
            return [
                'success' => false,
                'message' => "不支持的文件类型: {$extension}"
            ];
        }

        // 验证文件大小
        if ($file['size'] > $maxSize) {
            return [
                'success' => false,
                'message' => '文件大小不能超过10MB'
            ];
        }

        // 验证文件是否损坏
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($mimeType, $allowedMimeTypes)) {
            return [
                'success' => false,
                'message' => "无效的文件类型: {$mimeType}"
            ];
        }

        return [
            'success' => true,
            'message' => '验证通过'
        ];
    }
}