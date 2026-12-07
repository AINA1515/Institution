<?php

declare(strict_types=1);

namespace app\Models\Auth;

use PDO;
use InvalidArgumentException;

/**
 * Journal des tentatives (connexion, demande de réinitialisation, renvoi d'e-mail).
 * Sert de base à la limitation de débit et permet de détecter le bourrage d'identifiants.
 */
class AuthAttemptModel
{
    private const ALLOWED_ACTIONS = ['login', 'register', 'password_reset', 'email_verification_resend'];
    private const ALLOWED_COLUMNS = ['email', 'ip_address'];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function record(string $action, string $email, ?string $ip, ?string $userAgent, bool $success): void
    {
        $this->assertAction($action);

        $stmt = $this->db->prepare(
            'INSERT INTO auth_attempts (action, email, ip_address, user_agent, success)
             VALUES (:action, :email, :ip, :user_agent, :success)'
        );
        $stmt->execute([
            ':action'     => $action,
            ':email'      => $email,
            ':ip'         => $ip,
            ':user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
            ':success'    => $success ? 1 : 0,
        ]);
    }

    public function countSince(string $action, string $column, string $value, string $since): int
    {
        $this->assertAction($action);
        $this->assertColumn($column);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM auth_attempts
             WHERE action = :action AND {$column} = :value AND attempted_at >= :since"
        );
        $stmt->execute([
            ':action' => $action,
            ':value'  => $value,
            ':since'  => $since,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function countFailedSince(string $action, string $column, string $value, string $since): int
    {
        $this->assertAction($action);
        $this->assertColumn($column);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM auth_attempts
             WHERE action = :action AND {$column} = :value AND attempted_at >= :since AND success = 0"
        );
        $stmt->execute([
            ':action' => $action,
            ':value'  => $value,
            ':since'  => $since,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Après une connexion réussie, les échecs précédents de cette adresse ne doivent
     * plus compter dans la fenêtre de limitation (mais ils restent dans le journal
     * si l'on souhaite les auditer : ici on les supprime pour rester simple).
     */
    public function clearFailuresForEmail(string $action, string $email): void
    {
        $this->assertAction($action);

        $stmt = $this->db->prepare(
            'DELETE FROM auth_attempts WHERE action = :action AND email = :email AND success = 0'
        );
        $stmt->execute([':action' => $action, ':email' => $email]);
    }

    public function pruneOlderThan(int $days = 30): void
    {
        $stmt = $this->db->prepare('DELETE FROM auth_attempts WHERE attempted_at < :limit');
        $stmt->execute([':limit' => gmdate('Y-m-d H:i:s', time() - ($days * 86400))]);
    }

    private function assertAction(string $action): void
    {
        if (in_array($action, self::ALLOWED_ACTIONS, true) === false) {
            throw new InvalidArgumentException('Action de tentative inconnue.');
        }
    }

    private function assertColumn(string $column): void
    {
        if (in_array($column, self::ALLOWED_COLUMNS, true) === false) {
            throw new InvalidArgumentException('Colonne de tentative inconnue.');
        }
    }
}
