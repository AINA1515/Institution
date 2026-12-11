<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

/**
 * Accès aux créneaux de l'emploi du temps.
 */
class EmploiDuTempsModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function countAll(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM emploidutemps e
             INNER JOIN classe c ON c.id_classe = e.id_classe
             INNER JOIN matiere m ON m.id_matiere = e.id_matiere
             INNER JOIN personne p ON p.id_personne = e.id_prof
             WHERE e.deleted_at IS NULL AND c.deleted_at IS NULL
               AND m.deleted_at IS NULL AND p.deleted_at IS NULL'
        )->fetchColumn();
    }

    public function countForProf(int $profId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM emploidutemps e
             INNER JOIN classe c ON c.id_classe = e.id_classe
             INNER JOIN matiere m ON m.id_matiere = e.id_matiere
             INNER JOIN personne p ON p.id_personne = e.id_prof
             WHERE e.id_prof = :id AND e.deleted_at IS NULL AND c.deleted_at IS NULL
               AND m.deleted_at IS NULL AND p.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $profId]);

        return (int) $stmt->fetchColumn();
    }

    /** @param list<int> $classeIds */
    public function countForClasses(array $classeIds): int
    {
        if ($classeIds === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($classeIds), '?'));
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM emploidutemps e
             INNER JOIN classe c ON c.id_classe = e.id_classe
             INNER JOIN matiere m ON m.id_matiere = e.id_matiere
             INNER JOIN personne p ON p.id_personne = e.id_prof
             WHERE e.id_classe IN (' . $placeholders . ') AND e.deleted_at IS NULL
               AND c.deleted_at IS NULL AND m.deleted_at IS NULL AND p.deleted_at IS NULL'
        );
        $stmt->execute(array_values($classeIds));

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function allWithDetails(): array
    {
        $stmt = $this->db->query($this->baseQuery() . ' ' . $this->orderBy());

        return array_map([$this, 'mapCreneau'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Créneaux d'un professeur.
     *
     * @return list<array<string,mixed>>
     */
    public function forProf(int $profId): array
    {
        $stmt = $this->db->prepare(
            $this->baseQuery() . ' AND e.id_prof = :id ' . $this->orderBy()
        );
        $stmt->execute([':id' => $profId]);

        return array_map([$this, 'mapCreneau'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Créneaux de plusieurs classes (utilisé pour un élève).
     *
     * @param list<int> $classeIds
     * @return list<array<string,mixed>>
     */
    public function forClasses(array $classeIds): array
    {
        if ($classeIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($classeIds), '?'));
        $stmt = $this->db->prepare(
            $this->baseQuery() . ' AND e.id_classe IN (' . $placeholders . ') ' . $this->orderBy()
        );
        $stmt->execute(array_values($classeIds));

        return array_map([$this, 'mapCreneau'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseQuery() . ' AND e.id_emploi = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->mapCreneau($row);
    }

    public function create(array $fields): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO emploidutemps (id_classe, id_matiere, id_prof, jour, heure_debut, heure_fin, salle, annee_scolaire)
             VALUES (:classe, :matiere, :prof, :jour, :debut, :fin, :salle, :annee)'
        );
        $stmt->execute($this->params($fields));

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $fields): bool
    {
        $params = $this->params($fields);
        $params[':id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE emploidutemps SET id_classe = :classe, id_matiere = :matiere, id_prof = :prof,
             jour = :jour, heure_debut = :debut, heure_fin = :fin, salle = :salle, annee_scolaire = :annee
             WHERE id_emploi = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);

        return true;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM emploidutemps WHERE id_emploi = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function params(array $fields): array
    {
        return [
            ':classe' => (int) $fields['id_classe'], ':matiere' => (int) $fields['id_matiere'],
            ':prof' => (int) $fields['id_prof'], ':jour' => trim((string) $fields['jour']),
            ':debut' => trim((string) $fields['heure_debut']), ':fin' => trim((string) $fields['heure_fin']),
            ':salle' => trim((string) ($fields['salle'] ?? '')) ?: null,
            ':annee' => trim((string) $fields['annee_scolaire']),
        ];
    }

    private function baseQuery(): string
    {
        return 'SELECT e.id_emploi, e.id_classe, e.id_matiere, e.id_prof, e.jour,
                       e.heure_debut, e.heure_fin, e.salle, e.annee_scolaire,
                       c.nom_classe, m.code AS matiere_code, m.nom AS matiere_nom,
                       p.nom AS prof_nom, p.prenom AS prof_prenom
                FROM emploidutemps e
                INNER JOIN classe c ON c.id_classe = e.id_classe
                INNER JOIN matiere m ON m.id_matiere = e.id_matiere
                INNER JOIN personne p ON p.id_personne = e.id_prof
                WHERE e.deleted_at IS NULL AND c.deleted_at IS NULL
                  AND m.deleted_at IS NULL AND p.deleted_at IS NULL';
    }

    private function orderBy(): string
    {
        return "ORDER BY CASE e.jour
                    WHEN 'Lundi' THEN 1
                    WHEN 'Mardi' THEN 2
                    WHEN 'Mercredi' THEN 3
                    WHEN 'Jeudi' THEN 4
                    WHEN 'Vendredi' THEN 5
                    WHEN 'Samedi' THEN 6
                    ELSE 7
                END, e.heure_debut";
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapCreneau(array $row): array
    {
        $row['id_emploi'] = (int) $row['id_emploi'];
        $row['id_classe'] = (int) $row['id_classe'];
        $row['id_matiere'] = (int) $row['id_matiere'];
        $row['id_prof'] = (int) $row['id_prof'];

        return $row;
    }
}
