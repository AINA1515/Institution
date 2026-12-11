<?php
declare(strict_types=1);
use Phinx\Migration\AbstractMigration;
final class CreateNotificationTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE notification (
                id_notification INTEGER PRIMARY KEY AUTOINCREMENT,
                id_personne INTEGER NOT NULL,
                message TEXT NOT NULL,
                lien TEXT,
                lu INTEGER NOT NULL DEFAULT 0 CHECK (lu IN (0, 1)),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_personne) REFERENCES personne(id_personne) ON DELETE CASCADE ON UPDATE CASCADE
            )
        SQL);
        $this->execute('CREATE INDEX idx_notification_personne_lu ON notification(id_personne, lu, created_at)');
    }
    public function down(): void { $this->execute('DROP TABLE IF EXISTS notification'); }
}
