<?php

declare(strict_types=1);

namespace app\Services\Auth;

use InvalidArgumentException;
use RuntimeException;

/**
 * JWT HS256 minimaliste, sans dépendance externe.
 *
 * Points de sécurité :
 * - secret lu dans la configuration / l'environnement, jamais écrit en dur ici ;
 * - algorithme imposé (HS256) pour éviter la confusion d'algorithmes ;
 * - vérification stricte de exp / nbf / iat / iss ;
 * - signatures comparées avec hash_equals().
 */
final class JwtService
{
    private string $secret;
    private string $issuer;
    private int $ttl;
    private int $leeway;

    public function __construct(array $config = [])
    {
        $this->secret = (string) ($config['secret'] ?? '');
        $this->issuer = (string) ($config['issuer'] ?? 'ecole-flight');
        $this->ttl = (int) ($config['ttl'] ?? 900);
        $this->leeway = (int) ($config['leeway'] ?? 30);

        if (strlen($this->secret) < 32) {
            throw new RuntimeException(
                'JWT secret manquant ou trop court (32 caractères minimum). '
                . 'Définissez JWT_SECRET ou config["jwt"]["secret"].'
            );
        }

        if ($this->ttl < 60 || $this->ttl > 86400) {
            throw new RuntimeException('La durée de vie du JWT doit être comprise entre 60 et 86400 secondes.');
        }
    }

    /**
     * @return array{token:string, token_type:string, expires_in:int, expires_at:string, jti:string}
     */
    public function issue(array $user): array
    {
        $now = time();
        $jti = bin2hex(random_bytes(16));

        $payload = [
            'iss'   => $this->issuer,
            'sub'   => (string) ($user['id_personne'] ?? $user['id'] ?? ''),
            'iat'   => $now,
            'nbf'   => $now,
            'exp'   => $now + $this->ttl,
            'jti'   => $jti,
            'email' => (string) ($user['email'] ?? ''),
            'role'  => (string) ($user['role'] ?? ''),
            'roles' => array_values($user['roles'] ?? []),
            'sv'    => (int) ($user['session_version'] ?? 0),
        ];

        return [
            'token'      => $this->encode($payload),
            'token_type' => 'Bearer',
            'expires_in' => $this->ttl,
            'expires_at' => gmdate('Y-m-d H:i:s', $payload['exp']),
            'jti'        => $jti,
        ];
    }

    /**
     * @return array<string,mixed> Charge utile validée
     * @throws InvalidArgumentException si le jeton est invalide ou expiré
     */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Jeton mal formé.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $headerJson = $this->base64UrlDecode($encodedHeader);
        $payloadJson = $this->base64UrlDecode($encodedPayload);
        $signature = $this->base64UrlDecode($encodedSignature);

        if ($headerJson === false || $payloadJson === false || $signature === false) {
            throw new InvalidArgumentException('Encodage du jeton invalide.');
        }

        $header = json_decode($headerJson, true);
        if (is_array($header) === false || ($header['alg'] ?? null) !== 'HS256') {
            throw new InvalidArgumentException('Algorithme de jeton non autorisé.');
        }

        if (isset($header['typ']) && $header['typ'] !== 'JWT') {
            throw new InvalidArgumentException('Type de jeton invalide.');
        }

        $expected = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $this->secret, true);
        if (hash_equals($expected, $signature) === false) {
            throw new InvalidArgumentException('Signature du jeton invalide.');
        }

        $payload = json_decode($payloadJson, true);
        if (is_array($payload) === false) {
            throw new InvalidArgumentException('Charge utile du jeton invalide.');
        }

        $now = time();

        if (($payload['iss'] ?? null) !== $this->issuer) {
            throw new InvalidArgumentException('Émetteur du jeton invalide.');
        }

        foreach (['sub', 'jti', 'exp', 'iat', 'nbf'] as $claim) {
            if (isset($payload[$claim]) === false) {
                throw new InvalidArgumentException('Jeton incomplet.');
            }
        }

        if ((int) $payload['exp'] < ($now - $this->leeway)) {
            throw new InvalidArgumentException('Jeton expiré.');
        }

        if ((int) $payload['nbf'] > ($now + $this->leeway)) {
            throw new InvalidArgumentException('Jeton pas encore valide.');
        }

        if ((int) $payload['iat'] > ($now + $this->leeway)) {
            throw new InvalidArgumentException('Date d\'émission du jeton invalide.');
        }

        return $payload;
    }

    private function encode(array $payload): string
    {
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $this->secret, true);

        return $encodedHeader . '.' . $encodedPayload . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @return string|false
     */
    private function base64UrlDecode(string $data)
    {
        $remainder = strlen($data) % 4;
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true);
    }
}
