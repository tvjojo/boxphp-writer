<?php
/**
 * BoxPHP Writer - @提及解析
 *
 * @package BoxPHP\Writer\Services
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Services;

final class MentionParser
{
    public const MAX_MENTIONS = 20;

    private const PATTERN = '/(?<![A-Za-z0-9_@])@([A-Za-z][A-Za-z0-9_-]{1,49})/u';

    /**
     * @return string[] 按出现顺序去重的用户名
     */
    public static function extractUsernames(string $content, string $authorUsername = ''): array
    {
        if ($authorUsername !== '' && !preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,49}$/D', $authorUsername)) {
            $authorUsername = '';
        }

        if (!preg_match_all(self::PATTERN, $content, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $usernames = [];
        foreach ($matches as $match) {
            $username = $match[1];
            if ($authorUsername !== '' && strcasecmp($username, $authorUsername) === 0) {
                continue;
            }
            if (!isset($usernames[$username])) {
                $usernames[$username] = true;
                if (count($usernames) >= self::MAX_MENTIONS) {
                    break;
                }
            }
        }

        return array_keys($usernames);
    }
}
