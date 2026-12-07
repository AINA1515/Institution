<?php

declare(strict_types=1);

namespace app\Models\Auth;

use PDO;
use InvalidArgumentException;

/**
 * Jetons à usage unique (vérification d'e-mail, réinitialisation de mot de passe).
 *
 * Le jeton brut n'est jamais stocké : seule son empreinte SHA-256 est en base.
 */
class AuthTokenModel
{
    private const ALLOWED_TABLES = [
        'email_verification_tokens',
        'password_reset_tokens',
    ];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function create(string $table, int $personId, string $tokenHash, string $expiresAt): void
    {
        $table = $this->assertTable($table);

        $stmt = $this->db->prepare(
            "INSERT INTO {$table} (id_personne, token_hash, expires_at) VALUES (:id_personne, :token_hash, :expires_at)"
        );
        $stmt->execute([
            ':id_personne' => $personId,
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiresAt,
        ]);
    }

    public function findValid(string $table, string $tokenHash): ?array
    {
        $table = $this->assertTable($table);

        $stmt = $this->db->prepare(
            "SELECT * FROM {$table}
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > :now
             LIMIT 1"
        );
        $stmt->execute([
            ':token_hash' => $tokenHash,
            ':now'        => gmdate('Y-m-d H:i:s'),
        ]);
        $token = $stmt->fetch(PDO::FETCH_ASSOC);

        return $token === false ? null : $token;
    }

    public function markUsed(string $table, int $id): void
    {
        $table = $this->assertTable($table);

        $stmt = $this->db->prepare("UPDATE {$table} SET used_at = :now WHERE id = :id AND used_at IS NULL");
        $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':id' => $id]);
    }

    public function invalidateAllForPersonne(string $table, int $personId): void
    {
        $table = $this->assertTable($table);

        $stmt = $this->db->prepare("UPDATE {$table} SET used_at = :now WHERE id_personne = :id_personne AND used_at IS NULL");
        $stmt->execute([':now' => gmdate('Y-m-d H:i:s'), ':id_personne' => $personId]);
    }

    public function deleteExpired(string $table): void
    {
        $table = $this->assertTable($table);

        $stmt = $this->db->prepare("DELETE FROM {$table} WHERE expires_at <= :now OR used_at IS NOT NULL");
        $stmt->execute([':now' => gmdate('Y-m-d H:i:s')]);
    }

    private function assertTable(string $table): string
    {
        if (in_array($table, self::ALLOWED_TABLES, true) === false) {
            throw new InvalidArgumentException('Table de jetons inconnue.');
        }

        return $table;
    }
}
