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
            $this->baseQuery() . ' WHERE e.id_prof = :id ' . $this->orderBy()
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
            $this->baseQuery() . ' WHERE e.id_classe IN (' . $placeholders . ') ' . $this->orderBy()
        );
        $stmt->execute(array_values($classeIds));

        return array_map([$this, 'mapCreneau'], $stmt->fetchAll(PDO::FETCH_ASSOC));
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
                INNER JOIN personne p ON p.id_personne = e.id_prof';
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
