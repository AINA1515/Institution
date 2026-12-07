<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateMatiereTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE matiere (
                id_matiere     INTEGER PRIMARY KEY AUTOINCREMENT,
                code           TEXT NOT NULL UNIQUE,
                nom            TEXT NOT NULL,
                coefficient    REAL NOT NULL DEFAULT 1,
                volume_horaire INTEGER NOT NULL DEFAULT 0
            )
        SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS matiere');
    }
}
