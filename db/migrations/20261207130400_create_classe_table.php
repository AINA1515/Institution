<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateClasseTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE classe (
                id_classe         INTEGER PRIMARY KEY AUTOINCREMENT,
                nom_classe        TEXT NOT NULL,
                niveau            TEXT NOT NULL,
                annee_scolaire    TEXT NOT NULL,
                id_direction      INTEGER,
                id_prof_principal INTEGER,
                UNIQUE (nom_classe, annee_scolaire),
                FOREIGN KEY (id_direction) REFERENCES personne(id_personne)
                    ON DELETE SET NULL ON UPDATE CASCADE,
                FOREIGN KEY (id_prof_principal) REFERENCES personne(id_personne)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_classe_direction ON classe(id_direction)');
        $this->execute('CREATE INDEX idx_classe_prof_principal ON classe(id_prof_principal)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS classe');
    }
}
