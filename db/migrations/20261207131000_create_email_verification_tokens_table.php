<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateEmailVerificationTokensTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE email_verification_tokens (
                id          INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne INTEGER NOT NULL,
                token_hash  TEXT NOT NULL UNIQUE,
                expires_at  TEXT NOT NULL,
                used_at     TEXT,
                created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_email_verification_personne ON email_verification_tokens(id_personne)');
        $this->execute('CREATE INDEX idx_email_verification_expires ON email_verification_tokens(expires_at)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS email_verification_tokens');
    }
}
