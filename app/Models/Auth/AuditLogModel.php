<?php

declare(strict_types=1);

namespace app\Models\Auth;

use PDO;

/** Writes security and application events to the general audit log. */
final class AuditLogModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    /**
     * @param array<string,mixed>|null $details
     */
    public function record(
        string $action,
        ?int $personId,
        ?string $entityType,
        ?string $entityId,
        ?array $details,
        ?string $ipAddress,
        ?string $userAgent
    ): void {
        $detailsJson = $details === null
            ? null
            : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        $stmt = $this->db->prepare(
            'INSERT INTO audit_log (id_personne, action, entity_type, entity_id, details, ip_address, user_agent)
             VALUES (:personne, :action, :entity_type, :entity_id, :details, :ip, :user_agent)'
        );
        $stmt->execute([
            ':personne' => $personId,
            ':action' => mb_substr($action, 0, 100),
            ':entity_type' => $entityType !== null ? mb_substr($entityType, 0, 100) : null,
            ':entity_id' => $entityId !== null ? mb_substr($entityId, 0, 100) : null,
            ':details' => $detailsJson === false ? null : $detailsJson,
            ':ip' => $ipAddress !== null ? mb_substr($ipAddress, 0, 45) : null,
            ':user_agent' => $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
        ]);
    }

    /** @return array{items:list<array<string,mixed>>,page:int,pages:int,total:int} */
    public function paginate(int $page = 1, int $perPage = 50): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->query(
            'SELECT al.id_audit_log, al.id_personne, al.action, al.entity_type, al.entity_id,
                    al.details, al.ip_address, al.user_agent, al.created_at,
                    p.email AS actor_email, p.prenom AS actor_prenom, p.nom AS actor_nom
             FROM audit_log al
             LEFT JOIN personne p ON p.id_personne = al.id_personne
             ORDER BY al.id_audit_log DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
        );

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }
}
