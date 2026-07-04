<?php

namespace BoxPHP\Images;

class ImageService
{
    public function upload(string $tmpPath, string $name, array $options = []): array
    {
        return ['url' => '/uploads/' . $name, 'path' => $tmpPath];
    }

    public function delete(string $storedName): bool
    {
        return true;
    }

    public function getInfo(string $storedName): ?array
    {
        return ['name' => $storedName, 'size' => 0];
    }
}
