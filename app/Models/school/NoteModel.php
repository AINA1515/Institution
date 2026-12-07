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
            $this->baseQuery() . ' WHERE n.id_personne = :id ORDER BY n.date_eval DESC, m.nom'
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
            $this->baseQuery() . ' WHERE n.id_matiere IN (' . $placeholders . ')
             ORDER BY n.date_eval DESC, p.nom, p.prenom'
        );
        $stmt->execute(array_values($matiereIds));

        return array_map([$this, 'mapNote'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    private function baseQuery(): string
    {
        return 'SELECT n.id_note, n.id_personne, n.id_matiere, n.valeur, n.type_eval, n.date_eval,
                       p.email, p.nom AS personne_nom, p.prenom AS personne_prenom,
                       m.code AS matiere_code, m.nom AS matiere_nom
                FROM note n
                INNER JOIN personne p ON p.id_personne = n.id_personne
                INNER JOIN matiere m ON m.id_matiere = n.id_matiere';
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
