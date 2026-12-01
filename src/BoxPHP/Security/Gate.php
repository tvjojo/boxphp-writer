<?php
/**
 * BoxPHP Writer - 授权网关
 *
 * @package BoxPHP\Security
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Security;

final class Gate
{
    /** @var array<string, callable> */
    private array $abilities = [];

    /** @var callable[] */
    private array $before = [];

    /** @var callable[] */
    private array $after = [];

    public function define(string $ability, callable $callback): void
    {
        $this->abilities[$ability] = $callback;
    }

    public function before(callable $callback): void
    {
        $this->before[] = $callback;
    }

    public function after(callable $callback): void
    {
        $this->after[] = $callback;
    }

    public function allows(mixed $actor, string $ability, array $arguments = []): bool
    {
        foreach ($this->before as $callback) {
            $result = $callback($actor, $ability, $arguments);
            if ($result !== null) {
                return $this->applyAfter($actor, $ability, $arguments, (bool)$result);
            }
        }

        $result = false;
        if (isset($this->abilities[$ability])) {
            $result = (bool)($this->abilities[$ability])($actor, ...$arguments);
        }

        return $this->applyAfter($actor, $ability, $arguments, $result);
    }

    public function authorize(mixed $actor, string $ability, array $arguments = []): void
    {
        if (!$this->allows($actor, $ability, $arguments)) {
            throw new \RuntimeException('权限不足');
        }
    }

    private function applyAfter(mixed $actor, string $ability, array $arguments, bool $result): bool
    {
        foreach ($this->after as $callback) {
            $override = $callback($actor, $ability, $arguments, $result);
            if ($override !== null) {
                $result = (bool)$override;
            }
        }

        return $result;
    }
}
