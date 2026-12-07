<?php

declare(strict_types=1);

namespace app\Utils;

/**
 * Protection CSRF pour les formulaires web.
 *
 * Le jeton est stocké en session et comparé avec hash_equals().
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf';

    public static function token(): string
    {
        Session::start();

        if (empty($_SESSION[self::SESSION_KEY]) || is_string($_SESSION[self::SESSION_KEY]) === false) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function validate(?string $token): bool
    {
        if (is_string($token) === false || $token === '') {
            return false;
        }

        Session::start();
        $expected = $_SESSION[self::SESSION_KEY] ?? null;

        return is_string($expected) && hash_equals($expected, $token);
    }

    public static function rotate(): void
    {
        Session::start();
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }
}
