<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRolePersonneTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE role_personne (
                id_personne      INTEGER NOT NULL,
                id_role          INTEGER NOT NULL,
                date_attribution TEXT NOT NULL DEFAULT CURRENT_DATE,
                PRIMARY KEY (id_personne, id_role),
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                FOREIGN KEY (id_role) REFERENCES role(id_role)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_role_personne_role ON role_personne(id_role)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS role_personne');
    }
}
