<?php

declare(strict_types=1);

namespace app\Models\School;

use DateTimeImmutable;
use DomainException;
use PDO;
use Throwable;

/** Création des réservations de livres et consultation du récapitulatif. */
final class ReservationModel
{
    /** @var array<string,list<string>> Transitions actuellement prises en charge. */
    private const ALLOWED_STATUS_TRANSITIONS = [
        'brouillon' => ['annulee'],
        'confirmee' => ['annulee', 'retiree'],
        'retiree' => [],
        'annulee' => [],
    ];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
    }

    /** @return array<string,string> */
    public static function valider(array $data, ?PDO $db = null): array
    {
        $db ??= \Flight::db();
        $errors = [];
        $personId = filter_var($data['personId'] ?? null, FILTER_VALIDATE_INT);

        if ($personId === false || $personId === null || $personId <= 0) {
            $errors['personne'] = 'identifiant entier positif obligatoire';
        } else {
            $person = $db->prepare(
                'SELECT 1 FROM personne WHERE id_personne = :id AND deleted_at IS NULL'
            );
            $person->execute([':id' => $personId]);
            if ($person->fetchColumn() === false) {
                $errors['personne'] = 'introuvable';
            }
        }

        $total = $data['total'] ?? null;
        if (!is_numeric($total) || !is_finite((float) $total) || (float) $total < 0) {
            $errors['total'] = 'montant positif ou nul attendu';
        }

        return $errors;
    }

    public function createApi($data): int
    {
        if (!is_array($data)) {
            throw new DomainException('corps : objet JSON attendu');
        }
        $personId = filter_var($data['personId'] ?? null, FILTER_VALIDATE_INT);
        if ($personId === false || $personId === null || $personId <= 0) {
            throw new DomainException('personne : identifiant entier positif obligatoire');
        }
        if (!isset($data['quantities']) || !is_array($data['quantities'])) {
            throw new DomainException('quantities : liste de livres obligatoire');
        }

        return $this->create((int) $personId, $data['quantities']);
    }
    /**
     * Crée et confirme une réservation dans une transaction, après avoir
     * vérifié puis décrémenté le stock. Le prix vient toujours de la base.
     *
     * @param array<int,int> $quantities indexed by product id
     */
    
    public function create(int $personId, array $quantities): int
    {
        if ($quantities === []) {
            throw new DomainException('Choisissez au moins un livre.');
        }
        
        ksort($quantities, SORT_NUMERIC);
        $this->db->beginTransaction();
        
        try {
            $products = [];
            $select = $this->db->prepare(
                'SELECT id_produit, titre, prix, stock FROM produit WHERE id_produit = :id AND deleted_at IS NULL'
                );
                $reduceStock = $this->db->prepare(
                    'UPDATE produit SET stock = stock - :quantity, updated_at = CURRENT_TIMESTAMP
                 WHERE id_produit = :id AND deleted_at IS NULL AND stock >= :available_quantity'
            );
            foreach ($quantities as $productId => $quantity) {
                if ($productId <= 0 || $quantity <= 0) {
                    throw new DomainException('La quantité demandée est invalide.');
                }
                
                // La première écriture réserve le verrou SQLite avant la
                // lecture des prix et évite les réservations concurrentes du
                // dernier exemplaire.
                $reduceStock->execute([
                    ':quantity' => $quantity,
                    ':id' => $productId,
                    ':available_quantity' => $quantity,
                    ]);
                    if ($reduceStock->rowCount() !== 1) {
                        $select->execute([':id' => $productId]);
                        $unavailable = $select->fetch(PDO::FETCH_ASSOC);
                        if ($unavailable === false) {
                            throw new DomainException('Un livre sélectionné n’existe plus. Actualisez la page et réessayez.');
                            }
                            throw new DomainException(
                                'Stock insuffisant pour « ' . $unavailable['titre'] . ' » : '
                                . (int) $unavailable['stock'] . ' exemplaire(s) disponible(s).'
                                );
                                }
                                
                                $select->execute([':id' => $productId]);
                                $product = $select->fetch(PDO::FETCH_ASSOC);
                                if ($product === false) {
                                    throw new DomainException('Un livre sélectionné n’existe plus. Actualisez la page et réessayez.');
                                    }
                                    
                $products[$productId] = [
                    'titre' => (string) $product['titre'],
                    'prix' => (float) $product['prix'],
                    'quantity' => $quantity,
                    ];
                    }

            $total = array_sum(array_map(
                static fn(array $product): float => $product['prix'] * $product['quantity'],
                $products
            ));
            $validationErrors = self::valider(
                ['personId' => $personId, 'total' => $total],
                $this->db
            );
            if ($validationErrors !== []) {
                throw new DomainException(self::formaterErreurs($validationErrors));
            }
                    
                    $dateLimite = (new DateTimeImmutable('today'))->modify('+7 days')->format('Y-m-d');
                    $reservation = $this->db->prepare(
                        "INSERT INTO reservation (id_personne, statut, total, date_limite_retrait)
                 VALUES (:personne, 'confirmee', 0, :date_limite)"
            );
            $reservation->execute([':personne' => $personId, ':date_limite' => $dateLimite]);
            $reservationId = (int) $this->db->lastInsertId();
            
            $this->recordStatusChange($reservationId, null, 'confirmee', $personId);
            
            $insertLine = $this->db->prepare(
                'INSERT INTO reservation_ligne (id_reservation, id_produit, quantite, prix_unitaire)
                 VALUES (:reservation, :product, :quantity, :unit_price)'
            );
            
            foreach ($products as $productId => $product) {
                $insertLine->execute([
                    ':reservation' => $reservationId,
                    ':product' => $productId,
                    ':quantity' => $product['quantity'],
                    ':unit_price' => $product['prix'],
                    ]);
            }
            
            // Les déclencheurs recalculent aussi le total après chaque
            // insertion, modification ou suppression d'une ligne.
            $this->db->commit();
            
            return $reservationId;
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                    }
                    throw $e;
                    }
                    }
                    
    /** @return list<array<string,mixed>> */
    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $sql = 'SELECT r.id_reservation, r.id_personne, r.statut, r.total,
                       r.date_reservation, r.date_limite_retrait, r.date_retrait, r.motif_annulation,
                       p.nom, p.prenom, p.email,
                       (SELECT COUNT(*) FROM reservation_ligne rl
                        WHERE rl.id_reservation = r.id_reservation) AS nb_lignes
                FROM reservation r
                INNER JOIN personne p ON p.id_personne = r.id_personne';

        $statut = $statut !== null ? trim($statut) : null;
        if ($statut !== null && $statut !== '') {
            $sql .= ' WHERE r.statut = :statut';
        }
        $sql .= ' ORDER BY r.date_reservation DESC, r.id_reservation DESC';

        if ($limite !== null) {
            if ($limite < 1) {
                throw new DomainException('La limite doit être supérieure à zéro.');
            }
            $sql .= ' LIMIT :limite OFFSET :decalage';
        } elseif ($decalage > 0) {
            $sql .= ' LIMIT -1 OFFSET :decalage';
        }

        $stmt = $this->db->prepare($sql);
        if ($statut !== null && $statut !== '') {
            $stmt->bindValue(':statut', $statut, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue(':decalage', max(0, $decalage), PDO::PARAM_INT);
        } elseif ($decalage > 0) {
            $stmt->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }
        $stmt->execute();

        return array_map(static function (array $row): array {
            foreach (['id_reservation', 'id_personne', 'nb_lignes'] as $field) {
                $row[$field] = (int) $row[$field];
            }
            $row['total'] = (float) $row['total'];
            return $row;
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function compter(?string $statut = null): int
    {
        $statut = $statut !== null ? trim($statut) : null;
        if ($statut === null || $statut === '') {
            return (int) $this->db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM reservation WHERE statut = :statut');
        $stmt->execute([':statut' => $statut]);
        return (int) $stmt->fetchColumn();
    }

    /** Maintient les appels existants de l'interface et de l'API v1. */
    public function allForManager(): array
    {
        return $this->lister();
    }
                
                /** Annule une réservation active et rend le stock si elle était confirmée. */
                public function cancelByManager(int $id, int $managerId): void
                {
                    $this->db->beginTransaction();
                    
                    try {
                        $stmt = $this->db->prepare('SELECT statut FROM reservation WHERE id_reservation = :id');
            $stmt->execute([':id' => $id]);
            $status = $stmt->fetchColumn();
            $this->assertStatusTransitionAllowed($status, 'annulee');

            $stmt = $this->db->prepare(
                "UPDATE reservation
                 SET statut = 'annulee', motif_annulation = 'admin', updated_at = CURRENT_TIMESTAMP
                 WHERE id_reservation = :id AND statut = :status"
            );
            $stmt->execute([':id' => $id, ':status' => $status]);
            if ($stmt->rowCount() !== 1) {
                throw new DomainException('Le statut de la réservation a changé. Actualisez la page.');
            }

            if ($status === 'confirmee') {
                $this->restoreStock($id);
            }

            $this->recordStatusChange($id, (string) $status, 'annulee', $managerId);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteApi(int $id): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT statut FROM reservation WHERE id_reservation = :id'
            );
            $stmt->execute([':id' => $id]);
            $status = $stmt->fetchColumn();

            if ($status === false) {
                $this->db->commit();
                return;
            }

            if ($status === 'retiree') {
                throw new DomainException('Une réservation déjà livrée ne peut pas être supprimée.');
            }

            // Une commande confirmée a immobilisé ces exemplaires. Les rendre
            // au stock avant la suppression des lignes en cascade.
            if ($status === 'confirmee') {
                $this->restoreStock($id);
            }

            // reservation_ligne est supprimée par ON DELETE CASCADE.
            // L'historique de statut est conservé comme trace de la commande.
            $delete = $this->db->prepare(
                'DELETE FROM reservation WHERE id_reservation = :id'
            );
            $delete->execute([':id' => $id]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    public function cancelByPersonne(int $id, int $personId): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT statut FROM reservation WHERE id_reservation = :id AND id_personne = :personne');
            $stmt->execute([':id' => $id, ':personne' => $personId]);
            $status = $stmt->fetchColumn();
            $this->assertStatusTransitionAllowed($status, 'annulee');
            $stmt = $this->db->prepare("UPDATE reservation SET statut = 'annulee', motif_annulation = 'client', updated_at = CURRENT_TIMESTAMP WHERE id_reservation = :id AND id_personne = :personne AND statut IN ('brouillon', 'confirmee')");
            $stmt->execute([':id' => $id, ':personne' => $personId]);
            if ($stmt->rowCount() !== 1) throw new DomainException('Cette réservation ne peut plus être supprimée.');
            if ($status === 'confirmee') $this->restoreStock($id);
            $this->recordStatusChange($id, (string) $status, 'annulee', $personId);
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function updateApi(int $id, $data): void
    {
        if (!is_array($data)) {
            throw new DomainException('corps : objet JSON attendu');
        }
        $personId = filter_var($data['personId'] ?? null, FILTER_VALIDATE_INT);
        if ($personId === false || $personId === null || $personId <= 0) {
            throw new DomainException('personne : identifiant entier positif obligatoire');
        }
        if (!isset($data['quantities']) || !is_array($data['quantities'])) {
            throw new DomainException('quantities : liste de livres obligatoire');
        }

        $this->updateForPersonne($id, (int) $personId, $data['quantities']);
    }
    /** @param array<int,int> $quantities */
    public function updateForPersonne(int $id, int $personId, array $quantities): void
    {
        if ($quantities === []) throw new DomainException('Choisissez au moins un livre.');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT statut FROM reservation WHERE id_reservation = :id AND id_personne = :personne");
            $stmt->execute([':id' => $id, ':personne' => $personId]);
            if ($stmt->fetchColumn() !== 'confirmee') throw new DomainException('Cette réservation ne peut plus être modifiée.');
            $this->restoreStock($id);
            $this->db->prepare('DELETE FROM reservation_ligne WHERE id_reservation = :id')->execute([':id' => $id]);
            $select = $this->db->prepare('SELECT titre, prix, stock FROM produit WHERE id_produit = :id AND deleted_at IS NULL');
            $reduce = $this->db->prepare('UPDATE produit SET stock = stock - :q, updated_at = CURRENT_TIMESTAMP WHERE id_produit = :id AND deleted_at IS NULL AND stock >= :q');
            $insert = $this->db->prepare('INSERT INTO reservation_ligne (id_reservation, id_produit, quantite, prix_unitaire) VALUES (:r, :p, :q, :prix)');
            $newTotal = 0.0;
            foreach ($quantities as $productId => $quantity) {
                if ($productId <= 0 || $quantity <= 0) continue;
                $select->execute([':id' => $productId]); $product = $select->fetch(PDO::FETCH_ASSOC);
                if ($product === false) throw new DomainException('Un livre sélectionné est invalide.');
                $reduce->execute([':q' => $quantity, ':id' => $productId]);
                if ($reduce->rowCount() !== 1) throw new DomainException('Stock insuffisant pour « ' . $product['titre'] . ' ».');
                $insert->execute([':r' => $id, ':p' => $productId, ':q' => $quantity, ':prix' => $product['prix']]);
                $newTotal += (float) $product['prix'] * $quantity;
            }
            $validationErrors = self::valider(
                ['personId' => $personId, 'total' => $newTotal],
                $this->db
            );
            if ($validationErrors !== []) throw new DomainException(self::formaterErreurs($validationErrors));
            $this->db->prepare('UPDATE reservation SET updated_at = CURRENT_TIMESTAMP WHERE id_reservation = :id')->execute([':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    /** @param array<string,string> $errors */
    private static function formaterErreurs(array $errors): string
    {
        $messages = [];
        foreach ($errors as $field => $message) {
            $messages[] = $field . ' : ' . $message;
        }
        return implode('; ', $messages);
    }

    public function markAsRetired(int $id, int $managerId, ?string $dateRetrait = null): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT statut FROM reservation WHERE id_reservation = :id');
            $stmt->execute([':id' => $id]);
            $status = $stmt->fetchColumn();
            $this->assertStatusTransitionAllowed($status, 'retiree');
            $stmt = $this->db->prepare("UPDATE reservation SET statut = 'retiree', date_retrait = :date_retrait, updated_at = CURRENT_TIMESTAMP WHERE id_reservation = :id AND statut = 'confirmee'");
            $stmt->execute([':id' => $id, ':date_retrait' => $dateRetrait ?: gmdate('Y-m-d H:i:s')]);
            if ($stmt->rowCount() !== 1) throw new DomainException('Le statut de la réservation a changé. Actualisez la page.');
            $this->recordStatusChange($id, 'confirmee', 'retiree', $managerId);
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    private function assertStatusTransitionAllowed(mixed $oldStatus, string $newStatus): void
    {
        if ($oldStatus === false
            || !in_array($newStatus, self::ALLOWED_STATUS_TRANSITIONS[(string) $oldStatus] ?? [], true)) {
            throw new DomainException('Cette transition de statut n’est pas autorisée.');
        }
    }

    private function recordStatusChange(int $reservationId, ?string $oldStatus, string $newStatus, int $actorId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO historique_statut_commande
                (id_reservation, ancien_statut, nouveau_statut, id_utilisateur)
             VALUES (:reservation, :old_status, :new_status, :actor)'
        );
        $stmt->execute([
            ':reservation' => $reservationId,
            ':old_status' => $oldStatus,
            ':new_status' => $newStatus,
            ':actor' => $actorId,
        ]);
    }

    /** @return list<array<string,mixed>> */
    public function statusHistory(int $reservationId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.ancien_statut, h.nouveau_statut, h.date_changement,
                    p.email AS utilisateur_email,
                    p.prenom AS utilisateur_prenom, p.nom AS utilisateur_nom
             FROM historique_statut_commande h
             LEFT JOIN personne p ON p.id_personne = h.id_utilisateur
             WHERE h.id_reservation = :reservation
             ORDER BY h.date_changement ASC, h.id_historique ASC'
        );
        $stmt->execute([':reservation' => $reservationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function restoreStock(int $reservationId): void
    {
        $stmt = $this->db->prepare(
            'SELECT id_produit, quantite FROM reservation_ligne WHERE id_reservation = :id'
        );
        $stmt->execute([':id' => $reservationId]);
        $lines = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $restore = $this->db->prepare(
            'UPDATE produit SET stock = stock + :quantity, updated_at = CURRENT_TIMESTAMP
             WHERE id_produit = :id'
        );
        foreach ($lines as $line) {
            $restore->execute([
                ':quantity' => (int) $line['quantite'],
                ':id' => (int) $line['id_produit'],
            ]);
        }
    }

    /** @return array{reservation:array<string,mixed>,lines:list<array<string,mixed>>}|null */
    public function findWithLines(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id_reservation, r.id_personne, r.statut, r.total,
                    r.date_reservation, r.date_limite_retrait, r.date_retrait, r.motif_annulation,
                    p.titre, p.auteur, rl.id_produit, rl.quantite, rl.prix_unitaire
             FROM reservation r
             LEFT JOIN reservation_ligne rl ON rl.id_reservation = r.id_reservation
             LEFT JOIN produit p ON p.id_produit = rl.id_produit
             WHERE r.id_reservation = :id
             ORDER BY p.titre'
        );
        $stmt->execute([':id' => $id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows === []) {
            return null;
        }

        $reservation = [
            'id_reservation' => (int) $rows[0]['id_reservation'],
            'id_personne' => (int) $rows[0]['id_personne'],
            'statut' => (string) $rows[0]['statut'],
            'total' => (float) $rows[0]['total'],
            'date_reservation' => (string) $rows[0]['date_reservation'],
            'date_limite_retrait' => (string) $rows[0]['date_limite_retrait'],
            'date_retrait' => $rows[0]['date_retrait'],
            'motif_annulation' => $rows[0]['motif_annulation'],
        ];
        $lines = [];
        foreach ($rows as $row) {
            if ($row['id_produit'] === null) {
                continue;
            }
            $lines[] = [
                'id_produit' => (int) $row['id_produit'],
                'titre' => (string) $row['titre'],
                'auteur' => (string) $row['auteur'],
                'quantite' => (int) $row['quantite'],
                'prix_unitaire' => (float) $row['prix_unitaire'],
            ];
        }

        return ['reservation' => $reservation, 'lines' => $lines];
    }

    /** @return list<array<string,mixed>> */
    public function forPersonne(int $personId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id_reservation, r.statut, r.total, r.date_reservation, r.date_limite_retrait, r.date_retrait,
                    COUNT(rl.id_reservation_ligne) AS nb_lignes
             FROM reservation r
             LEFT JOIN reservation_ligne rl ON rl.id_reservation = r.id_reservation
             WHERE r.id_personne = :personne
             GROUP BY r.id_reservation
             ORDER BY r.date_reservation DESC'
        );
        $stmt->execute([':personne' => $personId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string,mixed>> */
    public function overdue(): array
    {
        $stmt = $this->db->query("SELECT r.id_reservation, r.id_personne, r.date_limite_retrait, r.statut, p.nom, p.prenom, p.email FROM reservation r INNER JOIN personne p ON p.id_personne = r.id_personne WHERE r.statut = 'confirmee' AND r.date_limite_retrait < CURRENT_DATE ORDER BY r.date_limite_retrait ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
