<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAuditLogTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE audit_log (
                id_audit_log INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne  INTEGER,
                action       TEXT NOT NULL,
                entity_type  TEXT,
                entity_id    TEXT,
                details      TEXT,
                ip_address   TEXT,
                user_agent   TEXT,
                created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )
        SQL);

        $this->execute('CREATE INDEX idx_audit_log_personne_created ON audit_log(id_personne, created_at)');
        $this->execute('CREATE INDEX idx_audit_log_entity ON audit_log(entity_type, entity_id, created_at)');
        $this->execute('CREATE INDEX idx_audit_log_action_created ON audit_log(action, created_at)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS audit_log');
    }
}
