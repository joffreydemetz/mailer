<?php

declare(strict_types=1);

namespace JDZ\Mailer\Config;

/**
 * A config value as the type of the property it goes to. Configs come from an .env or a
 * YAML file, where a port or a switch may well be a string.
 *
 * @internal
 */
final class Cast
{
    /**
     * @param mixed $current The value the property holds: its type is the one wanted.
     * @return mixed $value converted, or as given when it cannot be: the property then refuses it.
     */
    public static function like(mixed $current, mixed $value): mixed
    {
        return match (true) {
            is_int($current) && is_string($value) => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $value,
            // "false", "off" and "no" are false
            is_bool($current) && (is_string($value) || is_int($value)) => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $value,
            is_string($current) && (is_scalar($value) || $value instanceof \Stringable) => (string) $value,
            default => $value,
        };
    }
}
