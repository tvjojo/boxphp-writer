<?php

namespace BoxPHP\Writer\Tests\Unit;

use BoxPHP\Writer\Middleware\AuthMiddleware;
use BoxPHP\Writer\Models\User;
use PHPUnit\Framework\TestCase;

final class FakeWriterUser extends User
{
    public function __construct(private array $record)
    {
    }

    public function findById(int $id): ?array
    {
        return $id === (int)($this->record['id'] ?? 0) ? $this->record : null;
    }
}

final class AuthMiddlewareTest extends TestCase
{
    private string $secret;

    protected function setUp(): void
    {
        $this->secret = bin2hex(random_bytes(32));
    }

    public function testValidAccessTokenInjectsActiveUser(): void
    {
        $middleware = new AuthMiddleware($this->secret, new FakeWriterUser([
            'id' => 7,
            'username' => 'alice',
            'status' => 'active',
            'password' => 'private-hash',
        ]));

        $response = $middleware->handle($this->request($this->token(['sub' => 7])), static fn(array $request) => $request);

        self::assertIsArray($response);
        self::assertSame(7, $response['user_id']);
        self::assertSame('alice', $response['user']['username']);
    }

    public function testBannedUserAndMalformedSubjectAreRejected(): void
    {
        $middleware = new AuthMiddleware($this->secret, new FakeWriterUser([
            'id' => 7,
            'username' => 'alice',
            'status' => 'banned',
        ]));

        foreach (['7', '1x', '7.5', 'true'] as $subject) {
            $response = $middleware->handle($this->request($this->token(['sub' => $subject])), static fn(array $request) => $request);
            self::assertSame(401, $response->status);
        }
    }

    public function testWrongTokenClaimsAndLegacyBackdoorAreRejected(): void
    {
        $middleware = new AuthMiddleware($this->secret, new FakeWriterUser([
            'id' => 7,
            'username' => 'alice',
            'status' => 'active',
        ]));

        $tokens = [
            $this->token(['sub' => 7, 'typ' => 'refresh']),
            $this->token(['sub' => 7, 'iss' => 'other-issuer']),
            $this->token(['sub' => 7, 'aud' => 'other-clients']),
            'test_' . 'token_123',
        ];
        foreach ($tokens as $token) {
            $response = $middleware->handle($this->request($token), static fn(array $request) => $request);
            self::assertSame(401, $response->status);
        }
    }

    public function testPublicRouteDoesNotRequireToken(): void
    {
        $middleware = new AuthMiddleware($this->secret, new FakeWriterUser([]));
        $response = $middleware->handle([
            'path' => '/posts/42',
            'headers' => [],
        ], static fn(array $request) => $request);

        self::assertSame('/posts/42', $response['path']);
    }

    public function testWeakSecretIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new AuthMiddleware('short', new FakeWriterUser([]));
    }

    private function request(string $token): array
    {
        return [
            'path' => '/posts',
            'headers' => ['authorization' => 'Bearer ' . $token],
        ];
    }

    private function token(array $claims): string
    {
        $payload = array_merge([
            'sub' => 7,
            'typ' => 'access',
            'iss' => 'boxphp-usercenter',
            'aud' => 'usercenter-clients',
            'exp' => time() + 300,
        ], $claims);
        $encode = static fn(string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $header = $encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $body = $encode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = $encode(hash_hmac('sha256', $header . '.' . $body, $this->secret, true));
        return $header . '.' . $body . '.' . $signature;
    }
}
