<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;

/**
 * Accès aux classes, à leurs élèves, matières et emploi du temps.
 */
class ClasseModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM classe WHERE deleted_at IS NULL')->fetchColumn();
    }

    public function countForPersonne(int $personneId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM personne_classe pc
             INNER JOIN classe c ON c.id_classe = pc.id_classe
             WHERE pc.id_personne = :id AND c.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $personneId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Toutes les classes avec le directeur, le professeur principal et le
     * nombre d'élèves.
     *
     * @return list<array<string,mixed>>
     */
    public function allWithDetails(): array
    {
        $stmt = $this->db->query(
            'SELECT c.id_classe, c.nom_classe, c.niveau, c.annee_scolaire,
                    c.id_direction, c.id_prof_principal,
                    d.prenom AS direction_prenom, d.nom AS direction_nom,
                    pp.prenom AS prof_prenom, pp.nom AS prof_nom,
                    (SELECT COUNT(*) FROM personne_classe pc
                     INNER JOIN personne p ON p.id_personne = pc.id_personne
                     WHERE pc.id_classe = c.id_classe AND p.deleted_at IS NULL) AS nb_eleves
             FROM classe c
             LEFT JOIN personne d ON d.id_personne = c.id_direction AND d.deleted_at IS NULL
             LEFT JOIN personne pp ON pp.id_personne = c.id_prof_principal AND pp.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             ORDER BY c.id_classe'
        );

        return array_map([$this, 'mapClasse'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return array<string,mixed>|null
     */
    public function findWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_classe, c.nom_classe, c.niveau, c.annee_scolaire,
                    c.id_direction, c.id_prof_principal,
                    d.prenom AS direction_prenom, d.nom AS direction_nom,
                    pp.prenom AS prof_prenom, pp.nom AS prof_nom,
                    (SELECT COUNT(*) FROM personne_classe pc
                     INNER JOIN personne p ON p.id_personne = pc.id_personne
                     WHERE pc.id_classe = c.id_classe AND p.deleted_at IS NULL) AS nb_eleves
             FROM classe c
             LEFT JOIN personne d ON d.id_personne = c.id_direction AND d.deleted_at IS NULL
             LEFT JOIN personne pp ON pp.id_personne = c.id_prof_principal AND pp.deleted_at IS NULL
             WHERE c.id_classe = :id AND c.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->mapClasse($row);
    }

    /**
     * Élèves inscrits dans une classe.
     *
     * @return list<array<string,mixed>>
     */
    public function students(int $classeId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_personne, p.email, p.nom, p.prenom, p.matricule
             FROM personne p
             INNER JOIN personne_classe pc ON pc.id_personne = p.id_personne
             WHERE pc.id_classe = :id AND p.email_verified_at IS NOT NULL AND p.deleted_at IS NULL
             ORDER BY p.nom, p.prenom'
        );
        $stmt->execute([':id' => $classeId]);

        return array_map(static function (array $row): array {
            $row['id_personne'] = (int) $row['id_personne'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Matières enseignées dans une classe.
     *
     * @return list<array<string,mixed>>
     */
    public function subjects(int $classeId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id_matiere, m.code, m.nom, m.coefficient, m.volume_horaire,
                    cm.heures_semaine
             FROM matiere m
             INNER JOIN classe_matiere cm ON cm.id_matiere = m.id_matiere
             WHERE cm.id_classe = :id AND m.deleted_at IS NULL
             ORDER BY m.nom'
        );
        $stmt->execute([':id' => $classeId]);

        return array_map(static function (array $row): array {
            $row['id_matiere'] = (int) $row['id_matiere'];
            $row['heures_semaine'] = (int) $row['heures_semaine'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Classes d'un élève.
     *
     * @return list<array<string,mixed>>
     */
    public function forPersonne(int $personneId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_classe, c.nom_classe, c.niveau, c.annee_scolaire
             FROM classe c
             INNER JOIN personne_classe pc ON pc.id_classe = c.id_classe
             INNER JOIN personne p ON p.id_personne = pc.id_personne
             WHERE pc.id_personne = :id AND p.email_verified_at IS NOT NULL
               AND p.deleted_at IS NULL AND c.deleted_at IS NULL
             ORDER BY c.nom_classe'
        );
        $stmt->execute([':id' => $personneId]);

        return array_map(static function (array $row): array {
            $row['id_classe'] = (int) $row['id_classe'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function create(array $fields): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO classe (nom_classe, niveau, annee_scolaire, id_direction, id_prof_principal)
             VALUES (:nom, :niveau, :annee, :direction, :prof)'
        );
        $stmt->execute($this->classeParams($fields));

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $fields): bool
    {
        $params = $this->classeParams($fields);
        $params[':id'] = $id;
        $stmt = $this->db->prepare(
            'UPDATE classe SET nom_classe = :nom, niveau = :niveau, annee_scolaire = :annee,
             id_direction = :direction, id_prof_principal = :prof WHERE id_classe = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);

        return true;
    }

    /** Place une classe dans la corbeille sans supprimer ses données liées. */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE classe SET deleted_at = CURRENT_TIMESTAMP WHERE id_classe = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function classeParams(array $fields): array
    {
        return [
            ':nom' => trim((string) $fields['nom_classe']), ':niveau' => trim((string) $fields['niveau']),
            ':annee' => trim((string) $fields['annee_scolaire']),
            ':direction' => !empty($fields['id_direction']) ? (int) $fields['id_direction'] : null,
            ':prof' => !empty($fields['id_prof_principal']) ? (int) $fields['id_prof_principal'] : null,
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapClasse(array $row): array
    {
        $row['id_classe'] = (int) $row['id_classe'];
        $row['id_direction'] = $row['id_direction'] !== null ? (int) $row['id_direction'] : null;
        $row['id_prof_principal'] = $row['id_prof_principal'] !== null ? (int) $row['id_prof_principal'] : null;
        $row['nb_eleves'] = (int) $row['nb_eleves'];

        return $row;
    }
}
