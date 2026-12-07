<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateEmploidutempsTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE emploidutemps (
                id_emploi      INTEGER PRIMARY KEY AUTOINCREMENT,
                id_classe      INTEGER NOT NULL,
                id_matiere     INTEGER NOT NULL,
                id_prof        INTEGER NOT NULL,
                jour           TEXT NOT NULL
                    CHECK (jour IN ('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi')),
                heure_debut    TEXT NOT NULL,
                heure_fin      TEXT NOT NULL,
                salle          TEXT,
                annee_scolaire TEXT NOT NULL,
                CHECK (heure_fin > heure_debut),
                UNIQUE (id_classe, jour, heure_debut, annee_scolaire),
                UNIQUE (id_prof, jour, heure_debut, annee_scolaire),
                FOREIGN KEY (id_classe) REFERENCES classe(id_classe)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_matiere) REFERENCES matiere(id_matiere)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_prof) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_emploidutemps_prof ON emploidutemps(id_prof)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS emploidutemps');
    }
}
