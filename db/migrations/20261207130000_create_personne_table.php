<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePersonneTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE personne (
                id_personne           INTEGER PRIMARY KEY AUTOINCREMENT,
                email                 TEXT NOT NULL COLLATE NOCASE UNIQUE,
                password_hash         TEXT NOT NULL,
                nom                   TEXT,
                prenom                TEXT,
                telephone             TEXT,
                date_naissance        TEXT,
                sexe                  TEXT CHECK (sexe IS NULL OR sexe IN ('M', 'F')),
                adresse               TEXT,
                matricule             TEXT UNIQUE,
                poste                 TEXT,
                specialite            TEXT,
                date_embauche         TEXT,
                date_inscription      TEXT,
                email_verified_at     TEXT,
                failed_login_attempts INTEGER NOT NULL DEFAULT 0,
                locked_until          TEXT,
                session_version       INTEGER NOT NULL DEFAULT 0,
                last_login_at         TEXT,
                created_at            TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at            TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);

        $this->execute('CREATE INDEX idx_personne_email ON personne(email)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS personne');
    }
}
