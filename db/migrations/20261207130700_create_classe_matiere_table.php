<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateClasseMatiereTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE classe_matiere (
                id_classe      INTEGER NOT NULL,
                id_matiere     INTEGER NOT NULL,
                heures_semaine INTEGER NOT NULL DEFAULT 1,
                PRIMARY KEY (id_classe, id_matiere),
                FOREIGN KEY (id_classe) REFERENCES classe(id_classe)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_classe_matiere_matiere ON classe_matiere(id_matiere)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS classe_matiere');
    }
}
