<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

/**
 * Accès aux notes, avec le nom de la personne et de la matière.
 *
 * Les contrôleurs décident quelles notes sont visibles : toutes pour un
 * administrateur, celles des matières du professeur, ou uniquement les notes
 * de l'élève connecté.
 */
class NoteModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function countAll(): int
    {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM note n
             INNER JOIN personne p ON p.id_personne = n.id_personne
             INNER JOIN matiere m ON m.id_matiere = n.id_matiere
             WHERE n.deleted_at IS NULL AND p.deleted_at IS NULL AND m.deleted_at IS NULL'
        )->fetchColumn();
    }

    public function countForPersonne(int $personneId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM note n
             INNER JOIN personne p ON p.id_personne = n.id_personne
             INNER JOIN matiere m ON m.id_matiere = n.id_matiere
             WHERE n.id_personne = :id AND n.deleted_at IS NULL
               AND p.deleted_at IS NULL AND m.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $personneId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function allWithDetails(): array
    {
        $stmt = $this->db->query($this->baseQuery() . ' ORDER BY n.date_eval DESC, p.nom, p.prenom');

        return array_map([$this, 'mapNote'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function forPersonne(int $personneId): array
    {
        $stmt = $this->db->prepare(
            $this->baseQuery() . ' AND n.id_personne = :id ORDER BY n.date_eval DESC, m.nom'
        );
        $stmt->execute([':id' => $personneId]);

        return array_map([$this, 'mapNote'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Notes appartenant à un ensemble de matières (utilisé pour un professeur).
     *
     * @param list<int> $matiereIds
     * @return list<array<string,mixed>>
     */
    public function forSubjects(array $matiereIds): array
    {
        if ($matiereIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($matiereIds), '?'));
        $stmt = $this->db->prepare(
            $this->baseQuery() . ' AND n.id_matiere IN (' . $placeholders . ')
             ORDER BY n.date_eval DESC, p.nom, p.prenom'
        );
        $stmt->execute(array_values($matiereIds));

        return array_map([$this, 'mapNote'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare($this->baseQuery() . ' AND n.id_note = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->mapNote($row);
    }

    /** @param array{id_personne:int,id_matiere:int,valeur:float,type_eval:string,date_eval:string} $data */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO note (id_personne, id_matiere, valeur, type_eval, date_eval)
             VALUES (:id_personne, :id_matiere, :valeur, :type_eval, :date_eval)'
        );
        $stmt->execute([
            ':id_personne' => $data['id_personne'], ':id_matiere' => $data['id_matiere'],
            ':valeur' => $data['valeur'], ':type_eval' => $data['type_eval'], ':date_eval' => $data['date_eval'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** @param array{id_personne:int,id_matiere:int,valeur:float,type_eval:string,date_eval:string} $data */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE note SET id_personne = :id_personne, id_matiere = :id_matiere,
                             valeur = :valeur, type_eval = :type_eval, date_eval = :date_eval
             WHERE id_note = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':id_personne' => $data['id_personne'], ':id_matiere' => $data['id_matiere'],
            ':valeur' => $data['valeur'], ':type_eval' => $data['type_eval'],
            ':date_eval' => $data['date_eval'], ':id' => $id,
        ]);

        return $stmt->rowCount() > 0 || $this->find($id) !== null;
    }

    /** Place une note dans la corbeille sans supprimer ses références. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE note SET deleted_at = CURRENT_TIMESTAMP WHERE id_note = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() === 1;
    }

    private function baseQuery(): string
    {
        return 'SELECT n.id_note, n.id_personne, n.id_matiere, n.valeur, n.type_eval, n.date_eval,
                       p.email, p.nom AS personne_nom, p.prenom AS personne_prenom,
                       m.code AS matiere_code, m.nom AS matiere_nom
                FROM note n
                INNER JOIN personne p ON p.id_personne = n.id_personne
                INNER JOIN matiere m ON m.id_matiere = n.id_matiere
                WHERE n.deleted_at IS NULL AND p.deleted_at IS NULL AND m.deleted_at IS NULL';
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapNote(array $row): array
    {
        $row['id_note'] = (int) $row['id_note'];
        $row['id_personne'] = (int) $row['id_personne'];
        $row['id_matiere'] = (int) $row['id_matiere'];
        $row['valeur'] = (float) $row['valeur'];

        return $row;
    }
}
