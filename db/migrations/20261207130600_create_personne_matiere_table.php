<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePersonneMatiereTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE personne_matiere (
                id_personne INTEGER NOT NULL,
                id_matiere  INTEGER NOT NULL,
                PRIMARY KEY (id_personne, id_matiere),
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_personne_matiere_matiere ON personne_matiere(id_matiere)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS personne_matiere');
    }
}
