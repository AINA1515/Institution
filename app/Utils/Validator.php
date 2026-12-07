<?php

declare(strict_types=1);

namespace app\Utils;

/**
 * Validation et normalisation des entrées d'authentification.
 */
final class Validator
{
    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public static function isValidEmail(string $email): bool
    {
        return $email !== ''
            && mb_strlen($email) <= 254
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * @return list<string> Liste des erreurs (vide si le mot de passe est valide).
     */
    public static function passwordErrors(string $password): array
    {
        $errors = [];

        if (mb_strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if (mb_strlen($password) > 128) {
            $errors[] = 'Le mot de passe ne peut pas dépasser 128 caractères.';
        }

        if (preg_match('/[A-Za-z]/', $password) !== 1) {
            $errors[] = 'Le mot de passe doit contenir au moins une lettre.';
        }

        if (preg_match('/[0-9]/', $password) !== 1) {
            $errors[] = 'Le mot de passe doit contenir au moins un chiffre.';
        }

        return $errors;
    }
}
