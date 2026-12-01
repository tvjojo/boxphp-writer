<?php

namespace BoxPHP\Support;

final class Environment
{
    public static function load(string $basePath): void
    {
        $file = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . '.env';
        if (!is_readable($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new \RuntimeException('Unable to read environment configuration');
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
                continue;
            }

            $name = $matches[1];
            if (getenv($name) !== false) {
                continue;
            }

            $value = trim($matches[2]);
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                } else {
                    $value = preg_replace('/\s+#.*$/', '', $value);
                }
            } else {
                $value = preg_replace('/\s+#.*$/', '', $value);
            }

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }

    public static function required(string $name): string
    {
        $value = self::present($name);
        if (trim($value) === '') {
            throw new \RuntimeException("Missing required environment variable: {$name}");
        }
        return $value;
    }

    public static function present(string $name): string
    {
        $value = getenv($name);
        if ($value === false) {
            throw new \RuntimeException("Missing required environment variable: {$name}");
        }
        return $value;
    }
}
