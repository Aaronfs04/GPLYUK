<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalize Indonesian phone numbers (08..., +62..., 8...) to international 628... format.
     * Non-string inputs return null so array-payload injection safely fails validation with 422.
     */
    public static function normalize(mixed $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $cleaned = preg_replace('/[^0-9]/', '', $raw) ?? '';

        if (str_starts_with($cleaned, '08')) {
            return '628' . substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '628')) {
            return $cleaned;
        }

        if (str_starts_with($cleaned, '8')) {
            return '628' . substr($cleaned, 1);
        }

        return $cleaned;
    }
}
