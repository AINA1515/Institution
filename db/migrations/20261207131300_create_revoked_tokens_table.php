<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRevokedTokensTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE revoked_tokens (
                jti          TEXT PRIMARY KEY,
                id_personne  INTEGER,
                expires_at   TEXT NOT NULL,
                revoked_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_revoked_tokens_expires ON revoked_tokens(expires_at)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS revoked_tokens');
    }
}
