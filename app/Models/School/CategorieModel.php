<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

final class CategorieModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->db->query(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM produit p
                     WHERE p.id_categorie = c.id_categorie AND p.deleted_at IS NULL) AS nb_produits
             FROM categorie c
             WHERE c.deleted_at IS NULL
             ORDER BY c.nom'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM categorie WHERE id_categorie = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => $id]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        return $category === false ? null : $category;
    }

    /** @param array<string,mixed> $data */
    public function save(array $data, ?int $id = null): int
    {
        $params = [
            ':name' => trim((string) $data['nom']),
            ':description' => trim((string) ($data['description'] ?? '')) ?: null,
        ];
        if ($id === null) {
            $stmt = $this->db->prepare('INSERT INTO categorie (nom, description) VALUES (:name, :description)');
            $stmt->execute($params);

            return (int) $this->db->lastInsertId();
        }

        $params[':id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE categorie SET nom = :name, description = :description, updated_at = CURRENT_TIMESTAMP
             WHERE id_categorie = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);

        return $id;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE categorie SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id_categorie = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
