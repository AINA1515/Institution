<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRoleTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE role (
                id_role INTEGER PRIMARY KEY AUTOINCREMENT,
                code    TEXT NOT NULL COLLATE NOCASE UNIQUE,
                libelle TEXT NOT NULL
            )
        SQL);

        // Roles de base : toujours presents, meme sans executer les seeds.
        $this->execute(<<<'SQL'
            INSERT INTO role (code, libelle) VALUES
                ('admin',  'Administrateur'),
                ('prof',   'Professeur'),
                ('eleve',  'Élève')
        SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS role');
    }
}
