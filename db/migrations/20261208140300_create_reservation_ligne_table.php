<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateReservationLigneTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE reservation_ligne (
                id_reservation_ligne INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation       INTEGER NOT NULL,
                id_produit           INTEGER NOT NULL,
                quantite             INTEGER NOT NULL CHECK (quantite > 0),
                prix_unitaire        REAL NOT NULL CHECK (prix_unitaire >= 0),
                UNIQUE (id_reservation, id_produit),
                FOREIGN KEY (id_reservation) REFERENCES reservation(id_reservation)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_produit) REFERENCES produit(id_produit)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_reservation_ligne_produit ON reservation_ligne(id_produit)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS reservation_ligne');
    }
}
