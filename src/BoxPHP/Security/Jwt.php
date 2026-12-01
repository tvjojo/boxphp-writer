<?php
/**
 * BoxPHP Writer - 共享 JWT 校验
 *
 * @package BoxPHP\Security
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Security;

final class Jwt
{
    private const MAX_TOKEN_LENGTH = 8192;
    private const MIN_SECRET_LENGTH = 32;

    public static function verify(
        string $token,
        string $secret,
        string $issuer,
        string $audience,
        string $type = 'access'
    ): ?array {
        if ($secret === '' || strlen($secret) < self::MIN_SECRET_LENGTH) {
            return null;
        }
        if ($token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $signature] = $parts;
        foreach ($parts as $part) {
            if (preg_match('/^[A-Za-z0-9_-]+$/D', $part) !== 1) {
                return null;
            }
        }

        $expected = self::base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $headerData = self::decodeJson($header);
        if ($headerData === null || ($headerData['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $claims = self::decodeJson($payload);
        if ($claims === null
            || ($claims['typ'] ?? null) !== $type
            || !self::matchesString($claims['iss'] ?? null, $issuer)
            || !self::matchesAudience($claims['aud'] ?? null, $audience)
            || !isset($claims['exp'])
            || !is_int($claims['exp'])
            || $claims['exp'] <= time()) {
            return null;
        }

        if (array_key_exists('nbf', $claims) && (!is_int($claims['nbf']) || $claims['nbf'] > time())) {
            return null;
        }
        if (array_key_exists('iat', $claims) && !is_int($claims['iat'])) {
            return null;
        }

        return $claims;
    }

    private static function decodeJson(string $part): ?array
    {
        $decoded = self::base64UrlDecode($part);
        if ($decoded === false) {
            return null;
        }

        try {
            $data = json_decode($decoded, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private static function matchesString(mixed $value, string $expected): bool
    {
        return is_string($value) && $expected !== '' && hash_equals($expected, $value);
    }

    private static function matchesAudience(mixed $value, string $expected): bool
    {
        if (is_string($value)) {
            return self::matchesString($value, $expected);
        }
        if (!is_array($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (self::matchesString($item, $expected)) {
                return true;
            }
        }
        return false;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string|false
    {
        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
