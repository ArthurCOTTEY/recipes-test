<?php

namespace App\Services\Ai\Tasks;

/**
 * Cleans untrusted AI text: strips tags and control characters, collapses
 * spaces. Output is rendered as plain text anyway.
 */
final class TextSanitizer
{
    public static function clean(string $value): string
    {
        $value = strip_tags($value);
        $value = (string) preg_replace('/[^\P{C}\n]+/u', '', $value);
        $value = (string) preg_replace('/[ \t]+/u', ' ', $value);
        $value = (string) preg_replace('/\n{3,}/u', "\n\n", $value);

        return trim($value);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function deep(array $data): array
    {
        array_walk_recursive($data, function (mixed &$value): void {
            if (is_string($value)) {
                $value = self::clean($value);
            }
        });

        return $data;
    }
}
