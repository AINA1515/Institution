<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;
use Throwable;

/**
 * Accès aux matières, aux professeurs qui les enseignent et aux classes
 * concernées.
 */
class MatiereModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM matiere')->fetchColumn();
    }

    public function countForPersonne(int $personneId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM personne_matiere WHERE id_personne = :id');
        $stmt->execute([':id' => $personneId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function allWithDetails(): array
    {
        $stmt = $this->db->query(
            'SELECT m.id_matiere, m.code, m.nom, m.coefficient, m.volume_horaire,
                    (SELECT COUNT(*) FROM personne_matiere pm WHERE pm.id_matiere = m.id_matiere) AS nb_profs,
                    (SELECT COUNT(*) FROM classe_matiere cm WHERE cm.id_matiere = m.id_matiere) AS nb_classes
             FROM matiere m
             ORDER BY m.nom'
        );

        return array_map([$this, 'mapMatiere'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * @return array<string,mixed>|null
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id_matiere, m.code, m.nom, m.coefficient, m.volume_horaire,
                    (SELECT COUNT(*) FROM personne_matiere pm WHERE pm.id_matiere = m.id_matiere) AS nb_profs,
                    (SELECT COUNT(*) FROM classe_matiere cm WHERE cm.id_matiere = m.id_matiere) AS nb_classes
             FROM matiere m
             WHERE m.id_matiere = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->mapMatiere($row);
    }

    /**
     * Professeurs qui enseignent une matière.
     *
     * @return list<array<string,mixed>>
     */
    public function teachers(int $matiereId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_personne, p.email, p.nom, p.prenom
             FROM personne p
             INNER JOIN personne_matiere pm ON pm.id_personne = p.id_personne
             WHERE pm.id_matiere = :id
             ORDER BY p.nom, p.prenom'
        );
        $stmt->execute([':id' => $matiereId]);

        return array_map(static function (array $row): array {
            $row['id_personne'] = (int) $row['id_personne'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Classes où la matière est enseignée.
     *
     * @return list<array<string,mixed>>
     */
    public function classes(int $matiereId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_classe, c.nom_classe, c.niveau, c.annee_scolaire, cm.heures_semaine
             FROM classe c
             INNER JOIN classe_matiere cm ON cm.id_classe = c.id_classe
             WHERE cm.id_matiere = :id
             ORDER BY c.nom_classe'
        );
        $stmt->execute([':id' => $matiereId]);

        return array_map(static function (array $row): array {
            $row['id_classe'] = (int) $row['id_classe'];
            $row['heures_semaine'] = (int) $row['heures_semaine'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Matières enseignées par une personne.
     *
     * @return list<array<string,mixed>>
     */
    public function forPersonne(int $personneId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id_matiere, m.code, m.nom, m.coefficient, m.volume_horaire
             FROM matiere m
             INNER JOIN personne_matiere pm ON pm.id_matiere = m.id_matiere
             WHERE pm.id_personne = :id
             ORDER BY m.nom'
        );
        $stmt->execute([':id' => $personneId]);

        return array_map(static function (array $row): array {
            $row['id_matiere'] = (int) $row['id_matiere'];

            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** @param array{code:string,nom:string,coefficient:float,volume_horaire:int} $data */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO matiere (code, nom, coefficient, volume_horaire)
             VALUES (:code, :nom, :coefficient, :volume_horaire)'
        );
        $stmt->execute([
            ':code' => $data['code'], ':nom' => $data['nom'],
            ':coefficient' => $data['coefficient'], ':volume_horaire' => $data['volume_horaire'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** @param array{code:string,nom:string,coefficient:float,volume_horaire:int} $data */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE matiere SET code = :code, nom = :nom, coefficient = :coefficient,
                                volume_horaire = :volume_horaire
             WHERE id_matiere = :id'
        );
        $stmt->execute([
            ':code' => $data['code'], ':nom' => $data['nom'],
            ':coefficient' => $data['coefficient'], ':volume_horaire' => $data['volume_horaire'],
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0 || $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        $this->db->beginTransaction();

        try {
            // Nettoie d'abord les données liées afin que la suppression reste
            // valide même si la base utilise encore un schéma sans cascade.
            foreach (['note', 'classe_matiere', 'personne_matiere', 'emploidutemps'] as $table) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE id_matiere = :id');
                $stmt->execute([':id' => $id]);
            }

            $stmt = $this->db->prepare('DELETE FROM matiere WHERE id_matiere = :id');
            $stmt->execute([':id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->db->commit();

            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function mapMatiere(array $row): array
    {
        $row['id_matiere'] = (int) $row['id_matiere'];
        $row['nb_profs'] = (int) $row['nb_profs'];
        $row['nb_classes'] = (int) $row['nb_classes'];

        return $row;
    }
}
