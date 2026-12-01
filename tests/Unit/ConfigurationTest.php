<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Database\PdoConnection;
use BoxPHP\Support\Environment;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir() . '/boxphp-writer-config-' . bin2hex(random_bytes(8));
        mkdir($this->temporaryDirectory, 0700, true);
    }

    protected function tearDown(): void
    {
        $files = array_diff(scandir($this->temporaryDirectory) ?: [], ['.', '..']);
        foreach ($files as $file) {
            unlink($this->temporaryDirectory . '/' . $file);
        }
        rmdir($this->temporaryDirectory);
    }

    public function testEnvironmentLoadsValuesWithoutOverwritingProcessEnvironment(): void
    {
        $name = 'BOXPHP_WRITER_TEST_' . strtoupper(bin2hex(random_bytes(4)));
        $otherName = 'BOXPHP_WRITER_OTHER_' . strtoupper(bin2hex(random_bytes(4)));
        $original = getenv($name);
        $otherOriginal = getenv($otherName);
        putenv($name . '=process-value');
        putenv($otherName);
        file_put_contents($this->temporaryDirectory . '/.env', $name . "=file-value\n{$otherName}='quoted value'\n");

        try {
            Environment::load($this->temporaryDirectory);
            self::assertSame('process-value', getenv($name));
            self::assertSame('quoted value', getenv($otherName));
        } finally {
            putenv($name);
            putenv($otherName);
            if ($original !== false) {
                putenv($name . '=' . $original);
            }
            if ($otherOriginal !== false) {
                putenv($otherName . '=' . $otherOriginal);
            }
        }
    }

    public function testMissingDatabaseUsernameDoesNotFallBackToDefaultAccount(): void
    {
        $prefix = 'BOXPHP_MISSING_' . strtoupper(bin2hex(random_bytes(4)));
        $variables = [
            $prefix . '_DATABASE' => 'writer_test',
            $prefix . '_USERNAME' => null,
            $prefix . '_PASSWORD' => null,
        ];
        foreach ($variables as $name => $value) {
            putenv($name);
            if ($value !== null) {
                putenv($name . '=' . $value);
            }
        }

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage($prefix . '_USERNAME');
            PdoConnection::fromEnv($prefix);
        } finally {
            foreach (array_keys($variables) as $name) {
                putenv($name);
            }
        }
    }
}
