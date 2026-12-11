<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePreferenceTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE preference (
                id_preference         INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne           INTEGER NOT NULL UNIQUE,
                langue                TEXT NOT NULL DEFAULT 'fr'
                    CHECK (langue IN ('fr', 'en')),
                notifications_active  INTEGER NOT NULL DEFAULT 1
                    CHECK (notifications_active IN (0, 1)),
                created_at            TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at            TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_preference_personne ON preference(id_personne)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS preference');
    }
}
