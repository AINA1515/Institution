<?php

declare(strict_types=1);

namespace app\Utils;

/** Jetons à usage unique pour empêcher le traitement répété d'un formulaire. */
final class FormSubmission
{
    private const SESSION_KEY = '_form_submissions';
    private const TOKEN_FIELD = '_submission';
    private const TTL = 7200;
    private const MAX_TOKENS = 100;

    public static function field(): string
    {
        Session::start();
        $tokens = self::activeTokens();
        $token = bin2hex(random_bytes(32));
        $tokens[$token] = time();
        if (count($tokens) > self::MAX_TOKENS) {
            asort($tokens, SORT_NUMERIC);
            $tokens = array_slice($tokens, -self::MAX_TOKENS, null, true);
        }
        $_SESSION[self::SESSION_KEY] = $tokens;

        return '<input type="hidden" name="' . self::TOKEN_FIELD . '" value="'
            . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /** Vérifie le CSRF et consomme le jeton de soumission, une seule fois. */
    public static function validate(array $data): bool
    {
        if (!Csrf::validate(isset($data['_csrf']) && is_scalar($data['_csrf']) ? (string) $data['_csrf'] : null)) {
            return false;
        }

        $token = $data[self::TOKEN_FIELD] ?? null;
        if (!is_string($token) || preg_match('/\A[a-f0-9]{64}\z/D', $token) !== 1) {
            return false;
        }

        Session::start();
        $tokens = self::activeTokens();
        if (!isset($tokens[$token])) {
            return false;
        }

        unset($tokens[$token]);
        $_SESSION[self::SESSION_KEY] = $tokens;
        return true;
    }

    /** @return array<string,int> */
    private static function activeTokens(): array
    {
        $stored = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($stored)) {
            return [];
        }

        $cutoff = time() - self::TTL;
        foreach ($stored as $token => $createdAt) {
            if (!is_string($token) || !is_int($createdAt) || $createdAt < $cutoff) {
                unset($stored[$token]);
            }
        }

        return $stored;
    }
}
