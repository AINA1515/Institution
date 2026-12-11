<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

final class ProduitModel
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
            'SELECT p.*, c.nom AS categorie_nom
             FROM produit p
             INNER JOIN categorie c ON c.id_categorie = p.id_categorie
             WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
             ORDER BY p.titre'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function lowStock(int $threshold): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_produit, titre, auteur, stock
             FROM produit
             WHERE stock <= :threshold AND deleted_at IS NULL
             ORDER BY stock ASC, titre ASC'
        );
        $stmt->execute([':threshold' => $threshold]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produit WHERE id_produit = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    /** @param array<string,mixed> $data */
    public function save(array $data, ?int $id = null): int
    {
        $params = [
            ':category' => (int) $data['id_categorie'],
            ':title' => trim((string) $data['titre']),
            ':author' => trim((string) $data['auteur']),
            ':isbn' => trim((string) ($data['isbn'] ?? '')) ?: null,
            ':publisher' => trim((string) ($data['editeur'] ?? '')) ?: null,
            ':year' => ($data['annee_publication'] ?? '') !== '' ? (int) $data['annee_publication'] : null,
            ':description' => trim((string) ($data['description'] ?? '')) ?: null,
            ':price' => (float) $data['prix'],
            ':stock' => (int) $data['stock'],
        ];

        if ($id === null) {
            $stmt = $this->db->prepare(
                'INSERT INTO produit (id_categorie, titre, auteur, isbn, editeur, annee_publication, description, prix, stock)
                 VALUES (:category, :title, :author, :isbn, :publisher, :year, :description, :price, :stock)'
            );
            $stmt->execute($params);

            return (int) $this->db->lastInsertId();
        }

        $params[':id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE produit
             SET id_categorie = :category, titre = :title, auteur = :author, isbn = :isbn,
                 editeur = :publisher, annee_publication = :year, description = :description,
                 prix = :price, stock = :stock, updated_at = CURRENT_TIMESTAMP
             WHERE id_produit = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);

        return $id;
    }

    /** Place le livre en corbeille sans effacer sa ligne référencée par les réservations. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE produit SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id_produit = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() === 1;
    }
}
