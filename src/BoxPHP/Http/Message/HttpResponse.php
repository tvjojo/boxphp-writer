<?php

namespace BoxPHP\Http\Message;

class HttpResponse
{
    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        return new self($data, $status, $headers);
    }

    public static function error(int $code, string $message = 'Error'): self
    {
        return new self(['error' => $message], $code);
    }

    public function __construct(
        public mixed $data = null,
        public int $status = 200,
        public array $headers = []
    ) {}
}
