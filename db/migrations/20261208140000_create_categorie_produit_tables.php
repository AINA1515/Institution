<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCategorieProduitTables extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE categorie (
                id_categorie INTEGER PRIMARY KEY AUTOINCREMENT,
                nom          TEXT NOT NULL COLLATE NOCASE UNIQUE,
                description  TEXT,
                created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);

        $this->execute(<<<'SQL'
            CREATE TABLE produit (
                id_produit        INTEGER PRIMARY KEY AUTOINCREMENT,
                id_categorie      INTEGER NOT NULL,
                titre             TEXT NOT NULL,
                auteur            TEXT NOT NULL,
                isbn              TEXT UNIQUE,
                editeur           TEXT,
                annee_publication INTEGER,
                description       TEXT,
                prix              REAL NOT NULL CHECK (prix >= 0),
                stock             INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
                created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_categorie) REFERENCES categorie(id_categorie)
                    ON DELETE RESTRICT ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_produit_categorie ON produit(id_categorie)');
        $this->execute('CREATE INDEX idx_produit_titre ON produit(titre)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS produit');
        $this->execute('DROP TABLE IF EXISTS categorie');
    }
}
