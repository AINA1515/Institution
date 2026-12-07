<?php

declare(strict_types=1);

namespace app\Utils;

/**
 * Génération et empreinte des jetons à usage unique.
 *
 * Le jeton brut (256 bits) part dans l'e-mail / l'URL. La base ne reçoit que
 * son empreinte SHA-256, inutilisable si la base est compromise.
 */
final class Token
{
    public static function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function hasValidFormat(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }
}
