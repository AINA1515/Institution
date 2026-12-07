<?php

declare(strict_types=1);

namespace app\Models\Auth;

use PDO;

/**
 * Liste de révocation des JWT (déconnexion côté API).
 */
class RevokedTokenModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function revoke(string $jti, ?int $personId, string $expiresAt): void
    {
        $stmt = $this->db->prepare(
            'INSERT OR REPLACE INTO revoked_tokens (jti, id_personne, expires_at, revoked_at)
             VALUES (:jti, :id_personne, :expires_at, :revoked_at)'
        );
        $stmt->execute([
            ':jti'        => $jti,
            ':id_personne' => $personId,
            ':expires_at' => $expiresAt,
            ':revoked_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function isRevoked(string $jti): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM revoked_tokens WHERE jti = :jti AND expires_at > :now LIMIT 1'
        );
        $stmt->execute([':jti' => $jti, ':now' => gmdate('Y-m-d H:i:s')]);

        return $stmt->fetchColumn() !== false;
    }

    public function pruneExpired(): void
    {
        $stmt = $this->db->prepare('DELETE FROM revoked_tokens WHERE expires_at <= :now');
        $stmt->execute([':now' => gmdate('Y-m-d H:i:s')]);
    }
}
