<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCategorieTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE categorie (
                id_categorie INTEGER PRIMARY KEY AUTOINCREMENT,
                nom          TEXT NOT NULL COLLATE NOCASE UNIQUE,
                description  TEXT,
                created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS categorie');
    }
}
