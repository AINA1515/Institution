<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateReservationTotalTriggers extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TRIGGER trg_reservation_ligne_after_insert
            AFTER INSERT ON reservation_ligne
            BEGIN
                UPDATE reservation
                SET total = COALESCE(
                    (SELECT SUM(quantite * prix_unitaire)
                     FROM reservation_ligne
                     WHERE id_reservation = NEW.id_reservation),
                    0
                ), updated_at = CURRENT_TIMESTAMP
                WHERE id_reservation = NEW.id_reservation;
            END
        SQL);

        $this->execute(<<<'SQL'
            CREATE TRIGGER trg_reservation_ligne_after_update
            AFTER UPDATE ON reservation_ligne
            BEGIN
                UPDATE reservation
                SET total = COALESCE(
                    (SELECT SUM(quantite * prix_unitaire)
                     FROM reservation_ligne
                     WHERE reservation_ligne.id_reservation = reservation.id_reservation),
                    0
                ), updated_at = CURRENT_TIMESTAMP
                WHERE id_reservation IN (OLD.id_reservation, NEW.id_reservation);
            END
        SQL);

        $this->execute(<<<'SQL'
            CREATE TRIGGER trg_reservation_ligne_after_delete
            AFTER DELETE ON reservation_ligne
            BEGIN
                UPDATE reservation
                SET total = COALESCE(
                    (SELECT SUM(quantite * prix_unitaire)
                     FROM reservation_ligne
                     WHERE id_reservation = OLD.id_reservation),
                    0
                ), updated_at = CURRENT_TIMESTAMP
                WHERE id_reservation = OLD.id_reservation;
            END
        SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS trg_reservation_ligne_after_delete');
        $this->execute('DROP TRIGGER IF EXISTS trg_reservation_ligne_after_update');
        $this->execute('DROP TRIGGER IF EXISTS trg_reservation_ligne_after_insert');
    }
}
