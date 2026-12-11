<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

final class PreferenceModel
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{langue:string,notifications_active:int} */
    public function forPersonne(int $personneId): array
    {
        $stmt = $this->db->prepare(
            'SELECT langue, notifications_active FROM preference WHERE id_personne = :id LIMIT 1'
        );
        $stmt->execute([':id' => $personneId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false
            ? ['langue' => 'fr', 'notifications_active' => 1]
            : ['langue' => (string) $row['langue'], 'notifications_active' => (int) $row['notifications_active']];
    }

    public function save(int $personneId, string $langue, bool $notificationsActive): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO preference (id_personne, langue, notifications_active)
             VALUES (:id, :langue, :notifications)
             ON CONFLICT(id_personne) DO UPDATE SET
                langue = excluded.langue,
                notifications_active = excluded.notifications_active,
                updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':id' => $personneId,
            ':langue' => $langue,
            ':notifications' => $notificationsActive ? 1 : 0,
        ]);
    }
}
