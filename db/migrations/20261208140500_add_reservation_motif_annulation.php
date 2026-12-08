<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddReservationMotifAnnulation extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            ALTER TABLE reservation ADD COLUMN motif_annulation TEXT
                CHECK (motif_annulation IS NULL OR motif_annulation IN ('client', 'admin', 'expiration'))
        SQL);
    }

    public function down(): void
    {
        // SQLite ne permet pas de supprimer simplement une colonne sur toutes
        // les versions prises en charge ; garder la colonne au rollback est
        // préférable à une reconstruction risquant les données.
    }
}
