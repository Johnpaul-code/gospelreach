<?php

namespace App\Services;

/** The allowlist is provisioned outside the application by a privileged host administrator. */
class CommunityOperatorAuthorization
{
    public function identity(): string
    {
        if (! function_exists('posix_geteuid') || ! function_exists('posix_getpwuid')) throw new \RuntimeException('POSIX operator identity is unavailable.');
        $uid = posix_geteuid();
        if ($uid === 0) throw new \RuntimeException('Use an individually authorized non-root operator account.');
        $path = '/etc/gospelreach/community-operators.json';
        foreach (['/etc', '/etc/gospelreach', $path] as $item) {
            $stat = @lstat($item);
            if (! $stat || is_link($item) || $stat['uid'] !== 0 || ($stat['mode'] & 0022) !== 0) throw new \RuntimeException('Operator allowlist is missing or insecure.');
        }
        $account = posix_getpwuid($uid);
        $allowed = json_decode((string) @file_get_contents($path), true);
        if (! is_array($allowed) || ! $account || ! isset($allowed[(string) $uid]) || ! is_string($allowed[(string) $uid]) || $allowed[(string) $uid] !== $account['name']) {
            throw new \RuntimeException('This operating-system account is not an authorized community operator.');
        }
        return $uid.':'.$account['name'];
    }
}
