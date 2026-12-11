<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;
use DomainException;

/** Lecture des éléments marqués pour suppression logique. */
final class CorbeilleModel
{
    /** @var array<string,array{string,string}> */
    private const ENTITIES = [
        'personne' => ['personne', 'id_personne'],
        'eleve' => ['personne', 'id_personne'],
        'professeur' => ['personne', 'id_personne'],
        'utilisateur' => ['personne', 'id_personne'],
        'classe' => ['classe', 'id_classe'],
        'matiere' => ['matiere', 'id_matiere'],
        'note' => ['note', 'id_note'],
        'emploi_du_temps' => ['emploidutemps', 'id_emploi'],
        'categorie' => ['categorie', 'id_categorie'],
        'produit' => ['produit', 'id_produit'],
    ];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    /** @return list<array{entity_type:string,entity_id:int,label:string,deleted_at:string}> */
    public function all(): array
    {
        $sql = <<<'SQL'
            SELECT entity_type, entity_id, label, deleted_at
            FROM (
                SELECT CASE WHEN EXISTS (
                       SELECT 1 FROM role_personne rp
                           INNER JOIN role r ON r.id_role = rp.id_role
                           WHERE rp.id_personne = personne.id_personne AND r.code = 'eleve'
                       ) THEN 'eleve'
                       WHEN EXISTS (
                           SELECT 1 FROM role_personne rp
                           INNER JOIN role r ON r.id_role = rp.id_role
                           WHERE rp.id_personne = personne.id_personne AND r.code = 'prof'
                       ) THEN 'professeur'
                       ELSE 'utilisateur' END AS entity_type,
                       id_personne AS entity_id,
                       COALESCE(NULLIF(TRIM(COALESCE(prenom, '') || ' ' || COALESCE(nom, '')), ''), email) AS label,
                       deleted_at
                FROM personne WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'classe', id_classe, nom_classe || ' (' || annee_scolaire || ')', deleted_at
                FROM classe WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'matiere', id_matiere, code || ' — ' || nom, deleted_at
                FROM matiere WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'note', id_note, type_eval || ' — ' || CAST(valeur AS TEXT) || '/20', deleted_at
                FROM note WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'emploi_du_temps', id_emploi, jour || ' ' || heure_debut || '–' || heure_fin, deleted_at
                FROM emploidutemps WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'categorie', id_categorie, nom, deleted_at
                FROM categorie WHERE deleted_at IS NOT NULL
                UNION ALL
                SELECT 'produit', id_produit, titre || ' — ' || auteur, deleted_at
                FROM produit WHERE deleted_at IS NOT NULL
            )
            ORDER BY deleted_at DESC, entity_type ASC, entity_id DESC
        SQL;

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restore(string $entityType, int $entityId): bool
    {
        if ($entityId <= 0 || !isset(self::ENTITIES[$entityType])) {
            throw new DomainException('Cet élément ne peut pas être restauré.');
        }

        [$table, $idColumn] = self::ENTITIES[$entityType];
        $exists = $this->db->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $exists->execute([':id' => $entityId]);
        if ($exists->fetchColumn() === false) {
            return false;
        }

        $this->assertRestoreDependencies($entityType, $entityId);
        $stmt = $this->db->prepare(
            'UPDATE ' . $table . ' SET deleted_at = NULL WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $entityId]);

        return $stmt->rowCount() === 1;
    }

    /** Les éléments liés restent dans leur état; les parents doivent d'abord être actifs. */
    private function assertRestoreDependencies(string $entityType, int $entityId): void
    {
        $dependencyQuery = match ($entityType) {
            'classe' => [
                'SELECT 1 FROM classe c
                 LEFT JOIN personne d ON d.id_personne = c.id_direction
                 LEFT JOIN personne p ON p.id_personne = c.id_prof_principal
                 WHERE c.id_classe = :id AND (
                    (c.id_direction IS NOT NULL AND (d.id_personne IS NULL OR d.deleted_at IS NOT NULL))
                    OR (c.id_prof_principal IS NOT NULL AND (p.id_personne IS NULL OR p.deleted_at IS NOT NULL))
                 ) LIMIT 1',
                'Restaurez d’abord les personnes associées à cette classe.',
            ],
            'note' => [
                'SELECT 1 FROM note n
                 LEFT JOIN personne p ON p.id_personne = n.id_personne
                 LEFT JOIN matiere m ON m.id_matiere = n.id_matiere
                 WHERE n.id_note = :id AND (
                    p.id_personne IS NULL OR p.deleted_at IS NOT NULL
                    OR m.id_matiere IS NULL OR m.deleted_at IS NOT NULL
                 ) LIMIT 1',
                'Restaurez d’abord l’élève et la matière liés à cette note.',
            ],
            'emploi_du_temps' => [
                'SELECT 1 FROM emploidutemps e
                 LEFT JOIN classe c ON c.id_classe = e.id_classe
                 LEFT JOIN matiere m ON m.id_matiere = e.id_matiere
                 LEFT JOIN personne p ON p.id_personne = e.id_prof
                 WHERE e.id_emploi = :id AND (
                    c.id_classe IS NULL OR c.deleted_at IS NOT NULL
                    OR m.id_matiere IS NULL OR m.deleted_at IS NOT NULL
                    OR p.id_personne IS NULL OR p.deleted_at IS NOT NULL
                 ) LIMIT 1',
                'Restaurez d’abord la classe, la matière et le professeur liés à cet emploi du temps.',
            ],
            'produit' => [
                'SELECT 1 FROM produit p
                 LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
                 WHERE p.id_produit = :id
                   AND (c.id_categorie IS NULL OR c.deleted_at IS NOT NULL)
                 LIMIT 1',
                'Restaurez d’abord la catégorie liée à ce livre.',
            ],
            default => null,
        };

        if ($dependencyQuery === null) {
            return;
        }

        [$sql, $message] = $dependencyQuery;
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $entityId]);
        if ($stmt->fetchColumn() !== false) {
            throw new DomainException($message);
        }
    }

    /** @return array{entity_type:string,entity_id:int,label:string,deleted_at:string}|null */
    public function findInTrash(string $entityType, int $entityId): ?array
    {
        if ($entityId <= 0 || !isset(self::ENTITIES[$entityType])) {
            throw new DomainException('Cet élément ne peut pas être traité depuis la corbeille.');
        }

        [$table, $idColumn] = self::ENTITIES[$entityType];
        $labelExpression = match ($entityType) {
            'personne', 'eleve', 'professeur', 'utilisateur' => "COALESCE(NULLIF(TRIM(COALESCE(prenom, '') || ' ' || COALESCE(nom, '')), ''), email)",
            'classe' => "nom_classe || ' (' || annee_scolaire || ')'",
            'matiere' => "code || ' — ' || nom",
            'note' => "type_eval || ' — ' || CAST(valeur AS TEXT) || '/20'",
            'emploi_du_temps' => "jour || ' ' || heure_debut || '–' || heure_fin",
            'categorie' => 'nom',
            'produit' => "titre || ' — ' || auteur",
        };
        $stmt = $this->db->prepare(
            'SELECT :type AS entity_type, ' . $idColumn . ' AS entity_id, '
            . $labelExpression . ' AS label, deleted_at FROM ' . $table
            . ' WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':type' => $entityType, ':id' => $entityId]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        return $item !== false ? $item : null;
    }

    public function deletePermanently(string $entityType, int $entityId): bool
    {
        if ($entityId <= 0 || !isset(self::ENTITIES[$entityType])) {
            throw new DomainException('Cet élément ne peut pas être supprimé définitivement.');
        }

        [$table, $idColumn] = self::ENTITIES[$entityType];
        $exists = $this->db->prepare(
            'SELECT 1 FROM ' . $table . ' WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $exists->execute([':id' => $entityId]);
        if ($exists->fetchColumn() === false) {
            return false;
        }

        $this->deleteLinkedRows($entityType, $entityId);
        $stmt = $this->db->prepare(
            'DELETE FROM ' . $table . ' WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $entityId]);

        return $stmt->rowCount() === 1;
    }

    private function deleteLinkedRows(string $entityType, int $entityId): void
    {
        if ($entityType === 'produit') {
            $stmt = $this->db->prepare('DELETE FROM reservation_ligne WHERE id_produit = :id');
            $stmt->execute([':id' => $entityId]);
            return;
        }

        if ($entityType === 'categorie') {
            $stmt = $this->db->prepare(
                'DELETE FROM reservation_ligne
                 WHERE id_produit IN (SELECT id_produit FROM produit WHERE id_categorie = :id)'
            );
            $stmt->execute([':id' => $entityId]);
            $stmt = $this->db->prepare('DELETE FROM produit WHERE id_categorie = :id');
            $stmt->execute([':id' => $entityId]);
            return;
        }

        if ($entityType === 'matiere') {
            foreach (['note', 'classe_matiere', 'personne_matiere', 'emploidutemps'] as $table) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE id_matiere = :id');
                $stmt->execute([':id' => $entityId]);
            }
            return;
        }

        if ($entityType === 'classe') {
            foreach (['emploidutemps', 'classe_matiere', 'personne_classe'] as $table) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE id_classe = :id');
                $stmt->execute([':id' => $entityId]);
            }
            return;
        }

        if (in_array($entityType, ['personne', 'eleve', 'professeur', 'utilisateur'], true)) {
            $stmt = $this->db->prepare(
                'DELETE FROM reservation_ligne
                 WHERE id_reservation IN (SELECT id_reservation FROM reservation WHERE id_personne = :id)'
            );
            $stmt->execute([':id' => $entityId]);
            $stmt = $this->db->prepare('DELETE FROM reservation WHERE id_personne = :id');
            $stmt->execute([':id' => $entityId]);

            foreach ([
                'note' => 'id_personne',
                'personne_classe' => 'id_personne',
                'personne_matiere' => 'id_personne',
                'emploidutemps' => 'id_prof',
                'role_personne' => 'id_personne',
                'email_verification_tokens' => 'id_personne',
                'password_reset_tokens' => 'id_personne',
            ] as $table => $column) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE ' . $column . ' = :id');
                $stmt->execute([':id' => $entityId]);
            }

            $stmt = $this->db->prepare('UPDATE revoked_tokens SET id_personne = NULL WHERE id_personne = :id');
            $stmt->execute([':id' => $entityId]);
            $stmt = $this->db->prepare('UPDATE classe SET id_direction = NULL WHERE id_direction = :id');
            $stmt->execute([':id' => $entityId]);
            $stmt = $this->db->prepare('UPDATE classe SET id_prof_principal = NULL WHERE id_prof_principal = :id');
            $stmt->execute([':id' => $entityId]);
        }
    }
}
