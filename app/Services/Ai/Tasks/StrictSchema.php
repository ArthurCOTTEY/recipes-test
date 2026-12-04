<?php

namespace App\Services\Ai\Tasks;

/**
 * Helpers for Structured Outputs strict mode: every property is required and
 * no additional property is allowed.
 */
final class StrictSchema
{
    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    public static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
