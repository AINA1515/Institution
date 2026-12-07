<?php

declare(strict_types=1);

namespace app\Controllers\Auth;

use app\Services\Auth\AuthService;
use flight\Engine;
use flight\net\Request;
use Throwable;

/**
 * API JWT :
 *   POST /api/auth/login
 *   GET  /api/auth/me
 *   POST /api/auth/logout
 *
 * Le JWT est volontairement de courte durée (15 min par défaut) et peut être
 * révoqué lors de la déconnexion.
 */
class ApiAuthController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function login(): void
    {
        $data = $this->app->request()->data->getData();

        $result = $this->auth()->login(
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            (string) ($this->app->request()->ip ?? ''),
            (string) ($this->app->request()->user_agent ?? ''),
            false
        );

        if ($result['success'] === false) {
            if (empty($result['rate_limited']) === false) {
                $this->app->json([
                    'error'   => 'too_many_attempts',
                    'message' => 'Trop de tentatives. Réessayez plus tard.',
                ], 429);

                return;
            }

            if (empty($result['unverified']) === false) {
                $this->app->json([
                    'error'   => 'email_not_verified',
                    'message' => $result['message'],
                ], 401);

                return;
            }

            $this->app->json([
                'error'   => 'invalid_credentials',
                'message' => 'Identifiants invalides.',
            ], 401);

            return;
        }

        try {
            $issued = $this->app->jwt()->issue($result['user']);
        } catch (Throwable $e) {
            $this->app->json([
                'error'   => 'server_error',
                'message' => 'Service temporairement indisponible.',
            ], 500);

            return;
        }

        $user = $result['user'];
        unset($user['session_version']);

        $this->app->json([
            'access_token' => $issued['token'],
            'token_type'   => $issued['token_type'],
            'expires_in'   => $issued['expires_in'],
            'expires_at'   => $issued['expires_at'],
            'user'         => $user,
        ]);
    }

    public function me(): void
    {
        $payload = $this->requireToken();
        if ($payload === null) {
            return;
        }

        $user = $this->auth()->userFromJwtPayload($payload);
        if ($user === null) {
            $this->unauthorized();

            return;
        }

        unset($user['session_version']);
        $this->app->json(['user' => $user]);
    }

    public function logout(): void
    {
        $payload = $this->requireToken();
        if ($payload === null) {
            return;
        }

        $expiresAt = gmdate('Y-m-d H:i:s', (int) $payload['exp']);
        $this->auth()->revokeToken(
            (string) $payload['jti'],
            (int) $payload['sub'],
            $expiresAt
        );

        $this->app->json(['message' => 'Déconnecté.']);
    }

    private function requireToken(): ?array
    {
        $authorization = Request::getHeader('Authorization', '');

        if (preg_match('/^Bearer\s+(\S+)$/i', trim($authorization), $matches) !== 1) {
            $this->unauthorized();

            return null;
        }

        try {
            $payload = $this->app->jwt()->decode($matches[1]);
        } catch (Throwable $e) {
            $this->unauthorized();

            return null;
        }

        if ($this->auth()->isTokenRevoked((string) $payload['jti'])) {
            $this->unauthorized();

            return null;
        }

        return $payload;
    }

    private function unauthorized(): void
    {
        $this->app->response()->header('WWW-Authenticate', 'Bearer');
        $this->app->json([
            'error'   => 'unauthorized',
            'message' => 'Jeton absent, invalide ou expiré.',
        ], 401);
    }

    private function auth(): AuthService
    {
        return $this->app->auth();
    }
}
