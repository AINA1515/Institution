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
                SELECT 'personne' AS entity_type, id_personne AS entity_id,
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
        $stmt = $this->db->prepare(
            'UPDATE ' . $table . ' SET deleted_at = NULL WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $entityId]);

        return $stmt->rowCount() === 1;
    }

    /** @return array{entity_type:string,entity_id:int,label:string,deleted_at:string}|null */
    public function findInTrash(string $entityType, int $entityId): ?array
    {
        if ($entityId <= 0 || !isset(self::ENTITIES[$entityType])) {
            throw new DomainException('Cet élément ne peut pas être traité depuis la corbeille.');
        }

        [$table, $idColumn] = self::ENTITIES[$entityType];
        $labelExpression = match ($entityType) {
            'personne' => "COALESCE(NULLIF(TRIM(COALESCE(prenom, '') || ' ' || COALESCE(nom, '')), ''), email)",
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
        $stmt = $this->db->prepare(
            'DELETE FROM ' . $table . ' WHERE ' . $idColumn . ' = :id AND deleted_at IS NOT NULL'
        );
        $stmt->execute([':id' => $entityId]);

        return $stmt->rowCount() === 1;
    }
}
