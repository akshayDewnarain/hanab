<?php

namespace Domain\Auth\Support;

/**
 * Short platform and browser labels derived from a stored user agent.
 */
class SessionClientLabel
{
    public static function platform(string $agent): ?string
    {
        return match (true) {
            $agent === '' => null,
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Mac OS'), str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Linux') => 'Linux',
            default => null,
        };
    }

    public static function browser(string $agent): ?string
    {
        return match (true) {
            $agent === '' => null,
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => null,
        };
    }
}
