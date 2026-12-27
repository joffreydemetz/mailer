<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Mailer;

/**
 * An email address and its display name, CR, LF and their %0A / %0D forms removed.
 */
class Address
{
    public string $email;
    public string $name;

    /** Both values are cleaned (see clean()). */
    public function __construct(string $email, string $name = '')
    {
        $this->email = $this->clean($email);
        $this->name = $this->clean($name);
    }

    /** "Name <email>", or the email alone. */
    public function __toString(): string
    {
        if ($this->name) {
            return $this->name . ' <' . $this->email . '>';
        }

        return $this->email;
    }

    /**
     * Remove CR, LF, %0A and %0D, and trim (the form feed too, on every PHP version).
     */
    protected function clean(string $str): string
    {
        return trim((string) preg_replace('/(%0A|%0D|\n+|\r+)/i', '', $str), " \n\r\t\v\0\f");
    }
}
