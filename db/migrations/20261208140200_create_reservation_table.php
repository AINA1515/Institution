<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateReservationTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE reservation (
                id_reservation      INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne         INTEGER NOT NULL,
                statut              TEXT NOT NULL DEFAULT 'brouillon'
                    CHECK (statut IN ('brouillon', 'confirmee', 'retiree', 'annulee')),
                total               REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
                date_reservation    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                date_limite_retrait TEXT NOT NULL,
                created_at          TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at          TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_reservation_personne ON reservation(id_personne)');
        $this->execute('CREATE INDEX idx_reservation_statut ON reservation(statut)');
        $this->execute('CREATE INDEX idx_reservation_date ON reservation(date_reservation)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS reservation');
    }
}
