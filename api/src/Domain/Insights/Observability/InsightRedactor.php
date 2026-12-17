<?php

namespace Domain\Insights\Observability;

/**
 * Removes credentials and contact details from text that is stored for diagnostics.
 */
final class InsightRedactor
{
    public static function text(?string $value, int $limit = 20000): string
    {
        $value = self::secrets((string) $value, true);
        if (mb_strlen($value) <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function payload(mixed $value, int $limit = 48000): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        if (! is_string($encoded)) {
            return null;
        }
        if (strlen($encoded) > $limit) {
            return ['_omitted' => 'payload_too_large'];
        }

        $redacted = self::secrets($encoded, false);
        $decoded = json_decode($redacted, true);

        return is_array($decoded) ? $decoded : ['_omitted' => 'payload_too_large'];
    }

    private static function secrets(string $value, bool $numbers): string
    {
        $value = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $value) ?? $value;
        $value = preg_replace('/sk-[A-Za-z0-9_\-]{10,}/', '[secret]', $value) ?? $value;
        $value = preg_replace('/Bearer\s+[A-Za-z0-9\-._~+\/=]{8,}/', '[secret]', $value) ?? $value;
        if ($numbers) {
            $value = preg_replace('/\b(?:\+?\d[\d\s\-()]{7,}\d)\b/', '[number]', $value) ?? $value;
        }

        return $value;
    }
}
