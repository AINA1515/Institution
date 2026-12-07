<?php

declare(strict_types=1);

namespace app\Utils;

/**
 * Messages flash (survivent à une redirection, affichés une seule fois).
 */
final class Flash
{
    private const SESSION_KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        Session::start();
        $_SESSION[self::SESSION_KEY][$type][] = $message;
    }

    public static function pullAll(): array
    {
        Session::start();
        $messages = $_SESSION[self::SESSION_KEY] ?? [];
        unset($_SESSION[self::SESSION_KEY]);

        return is_array($messages) ? $messages : [];
    }
}
