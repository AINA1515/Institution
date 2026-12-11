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

    /** @return list<string> */
    public function actions(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT action FROM audit_log ORDER BY action');

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @param array{action?:string,user?:string,date_from?:string,date_to?:string} $filters
     *  @return array{items:list<array<string,mixed>>,page:int,pages:int,total:int}
     */
    public function paginate(int $page = 1, int $perPage = 50, array $filters = []): array
    {
        $where = [];
        $params = [];

        if (($filters['action'] ?? '') !== '') {
            $where[] = 'al.action = :action';
            $params[':action'] = $filters['action'];
        }
        if (($filters['user'] ?? '') !== '') {
            $where[] = '(CAST(al.id_personne AS TEXT) = :actor_id OR
                         LOWER(COALESCE(p.email, \'\') || \' \' || COALESCE(p.prenom, \'\') || \' \' || COALESCE(p.nom, \'\')) LIKE :actor_search)';
            $params[':actor_id'] = $filters['user'];
            $params[':actor_search'] = '%' . mb_strtolower($filters['user']) . '%';
        }
        if (($filters['date_from'] ?? '') !== '') {
            $where[] = 'al.created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (($filters['date_to'] ?? '') !== '') {
            $where[] = 'al.created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM audit_log al
             LEFT JOIN personne p ON p.id_personne = al.id_personne' . $whereSql
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $perPage = max(1, min($perPage, 100));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            'SELECT al.id_audit_log, al.id_personne, al.action, al.entity_type, al.entity_id,
                    al.details, al.ip_address, al.user_agent, al.created_at,
                    p.email AS actor_email, p.prenom AS actor_prenom, p.nom AS actor_nom
             FROM audit_log al
             LEFT JOIN personne p ON p.id_personne = al.id_personne
             ' . $whereSql . '
             ORDER BY al.id_audit_log DESC
             LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }
}
