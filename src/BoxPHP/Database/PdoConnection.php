<?php

namespace BoxPHP\Database;

class PdoConnection
{
    private \PDO $pdo;

    public function __construct(string $dsn, string $username = '', string $password = '', array $options = [])
    {
        $defaultOptions = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $this->pdo = new \PDO($dsn, $username, $password, array_merge($defaultOptions, $options));
    }

    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        return $stmt->execute();
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    public function getPdo(): \PDO
    {
        return $this->pdo;
    }

    private function bindParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            $param = is_int($key) ? $key + 1 : $key;
            $type = $this->getPdoType($value);
            $stmt->bindValue($param, $value, $type);
        }
    }

    private function getPdoType(mixed $value): int
    {
        if (is_int($value)) {
            return \PDO::PARAM_INT;
        }
        if (is_bool($value)) {
            return \PDO::PARAM_BOOL;
        }
        if (is_null($value)) {
            return \PDO::PARAM_NULL;
        }
        return \PDO::PARAM_STR;
    }

    public static function fromEnv(string $prefix = 'DB'): self
    {
        if (preg_match('/^[A-Z][A-Z0-9_]*$/D', $prefix) !== 1) {
            throw new \InvalidArgumentException('Invalid database environment prefix');
        }

        $host = getenv($prefix . '_HOST') ?: '127.0.0.1';
        $port = getenv($prefix . '_PORT') ?: '3306';
        $database = \BoxPHP\Support\Environment::required($prefix . '_DATABASE');
        $username = \BoxPHP\Support\Environment::required($prefix . '_USERNAME');
        $password = \BoxPHP\Support\Environment::present($prefix . '_PASSWORD');

        if (filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
            throw new \InvalidArgumentException('Invalid database port');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
        return new self($dsn, $username, $password);
    }
}
