<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer\Config;

use JDZ\Mailer\Exception\ConfigException;

/**
 * A part of the mailer config: its keys are its public properties.
 */
abstract class Config
{
    /** Set by check() when the config can be used. */
    public bool $valid = false;

    /**
     * set() each key.
     *
     * @param array<mixed>  $properties
     * @throws ConfigException  An unknown key or a value of the wrong type.
     */
    public function setProperties(array $properties = []): static
    {
        foreach ($properties as $key => $value) {
            // a list has no key names: set() says so
            $this->set((string) $key, $value);
        }
        return $this;
    }

    /**
     * @throws ConfigException  An unknown key or a value of the wrong type (a TypeError before 2.1.0).
     */
    public function set(string $key, mixed $value): static
    {
        if (property_exists($this, $key) === false) {
            throw new ConfigException('Property ' . $key . ' does not exist in ' . get_class($this));
        }

        try {
            $this->{$key} = Cast::like($this->{$key} ?? null, $value);
        } catch (\TypeError $e) {
            throw new ConfigException('Invalid value for "' . $key . '" in ' . get_class($this) . ': ' . get_debug_type($value) . ' given', 0, $e);
        }
        return $this;
    }

    /**
     * A key's value, null when unknown.
     */
    public function get(string $key): mixed
    {
        return $this->{$key} ?? null;
    }

    /**
     * Check that the config can be used and set $valid; a config that is not used passes.
     *
     * @throws  ConfigException
     */
    abstract public function check(): void;
}
