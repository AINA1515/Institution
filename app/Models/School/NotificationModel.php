<?php
declare(strict_types=1);
namespace app\Models\School;
use PDO;
final class NotificationModel
{
    public function __construct(private PDO $db) {}
    public function notify(int $personneId, string $message, ?string $lien = null): void
    {
        $stmt = $this->db->prepare('INSERT INTO notification (id_personne, message, lien) VALUES (:personne, :message, :lien)');
        $stmt->execute([':personne' => $personneId, ':message' => $message, ':lien' => $lien]);
    }

    /** @return list<int> */
    public function adminIds(): array
    {
        $stmt = $this->db->query("SELECT rp.id_personne FROM role_personne rp JOIN role r ON r.id_role = rp.id_role WHERE LOWER(r.code) = 'admin'");
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    /** @return list<array<string,mixed>> */
    public function unreadFor(int $personneId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM notification WHERE id_personne = :id AND lu = 0 ORDER BY created_at DESC LIMIT 10');
        $stmt->execute([':id' => $personneId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markRead(int $personneId, int $notificationId): void
    {
        $stmt = $this->db->prepare('UPDATE notification SET lu = 1 WHERE id_notification = :notification AND id_personne = :personne');
        $stmt->execute([':notification' => $notificationId, ':personne' => $personneId]);
    }

    public function delete(int $personneId, int $notificationId): void
    {
        $stmt = $this->db->prepare('DELETE FROM notification WHERE id_notification = :notification AND id_personne = :personne');
        $stmt->execute([':notification' => $notificationId, ':personne' => $personneId]);
    }

    public function deleteAll(int $personneId): void
    {
        $stmt = $this->db->prepare('DELETE FROM notification WHERE id_personne = :personne');
        $stmt->execute([':personne' => $personneId]);
    }
}
