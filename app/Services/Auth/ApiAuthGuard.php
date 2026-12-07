<?php

declare(strict_types=1);

namespace app\Services\Auth;

use Throwable;

/**
 * Authentification des routes API par JWT.
 *
 * Le rôle n'est jamais lu dans le corps de la requête : il est rechargé depuis
 * la base par AuthService après validation de la signature du jeton.
 */
final class ApiAuthGuard
{
    private JwtService $jwt;
    private AuthService $auth;

    public function __construct(JwtService $jwt, AuthService $auth)
    {
        $this->jwt = $jwt;
        $this->auth = $auth;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function userFromAuthorizationHeader(?string $authorization): ?array
    {
        if (is_string($authorization) === false) {
            return null;
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches) !== 1) {
            return null;
        }

        try {
            $payload = $this->jwt->decode($matches[1]);
        } catch (Throwable $e) {
            return null;
        }

        if ($this->auth->isTokenRevoked((string) ($payload['jti'] ?? ''))) {
            return null;
        }

        return $this->auth->userFromJwtPayload($payload);
    }
}
