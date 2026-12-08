<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;
use RuntimeException;

/**
 * Catalogue des rôles et affectation aux personnes.
 */
class RoleModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    /**
     * @return list<array{id_role:int,code:string,libelle:string}>
     */
    public function all(): array
    {
        $stmt = $this->db->query('SELECT id_role, code, libelle FROM role ORDER BY id_role');
        $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $role): array {
            return [
                'id_role' => (int) $role['id_role'],
                'code'    => (string) $role['code'],
                'libelle' => (string) $role['libelle'],
            ];
        }, $roles);
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare('SELECT id_role, code, libelle FROM role WHERE code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($role === false) {
            return null;
        }

        return [
            'id_role' => (int) $role['id_role'],
            'code'    => (string) $role['code'],
            'libelle' => (string) $role['libelle'],
        ];
    }

    public function idByCode(string $code): ?int
    {
        $role = $this->findByCode($code);

        return $role === null ? null : $role['id_role'];
    }

    public function assign(int $personId, string $code): void
    {
        $role = $this->findByCode($code);
        if ($role === null) {
            throw new RuntimeException('Rôle inconnu : ' . $code);
        }

        $stmt = $this->db->prepare(
            'INSERT OR IGNORE INTO role_personne (id_personne, id_role)
             VALUES (:id_personne, :id_role)'
        );
        $stmt->execute([
            ':id_personne' => $personId,
            ':id_role'     => $role['id_role'],
        ]);
    }

    /**
     * @return list<array{id_role:int,code:string,libelle:string}>
     */
    public function forPersonne(int $personId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id_role, r.code, r.libelle
             FROM role r
             INNER JOIN role_personne rp ON rp.id_role = r.id_role
             WHERE rp.id_personne = :id_personne
             ORDER BY r.id_role'
        );
        $stmt->execute([':id_personne' => $personId]);
        $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $role): array {
            return [
                'id_role' => (int) $role['id_role'],
                'code'    => (string) $role['code'],
                'libelle' => (string) $role['libelle'],
            ];
        }, $roles);
    }

    /**
     * @return list<string>
     */
    public function codesForPersonne(int $personId): array
    {
        return array_map(
            static fn (array $role): string => $role['code'],
            $this->forPersonne($personId)
        );
    }
}
