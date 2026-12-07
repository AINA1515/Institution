<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNoteTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE note (
                id_note     INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne INTEGER NOT NULL,
                id_matiere  INTEGER NOT NULL,
                valeur      REAL NOT NULL CHECK (valeur BETWEEN 0 AND 20),
                type_eval   TEXT NOT NULL DEFAULT 'Devoir'
                    CHECK (type_eval IN ('Devoir','Examen','Controle','Projet')),
                date_eval   TEXT NOT NULL,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_note_personne ON note(id_personne)');
        $this->execute('CREATE INDEX idx_note_matiere ON note(id_matiere)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS note');
    }
}
