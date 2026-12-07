<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAuthAttemptsTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE auth_attempts (
                id           INTEGER PRIMARY KEY AUTOINCREMENT,
                action       TEXT NOT NULL
                    CHECK (action IN ('login', 'register', 'password_reset', 'email_verification_resend')),
                email        TEXT NOT NULL COLLATE NOCASE,
                ip_address   TEXT,
                user_agent   TEXT,
                success      INTEGER NOT NULL DEFAULT 0,
                attempted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);

        $this->execute('CREATE INDEX idx_auth_attempts_email ON auth_attempts(action, email, attempted_at)');
        $this->execute('CREATE INDEX idx_auth_attempts_ip ON auth_attempts(action, ip_address, attempted_at)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS auth_attempts');
    }
}
