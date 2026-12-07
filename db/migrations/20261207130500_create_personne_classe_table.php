<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePersonneClasseTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE personne_classe (
                id_personne      INTEGER NOT NULL,
                id_classe        INTEGER NOT NULL,
                date_inscription TEXT NOT NULL DEFAULT CURRENT_DATE,
                PRIMARY KEY (id_personne, id_classe),
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_classe) REFERENCES classe(id_classe)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_personne_classe_classe ON personne_classe(id_classe)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS personne_classe');
    }
}
