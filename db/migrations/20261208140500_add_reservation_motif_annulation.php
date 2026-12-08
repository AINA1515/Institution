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
        $this->execute('ALTER TABLE reservation DROP COLUMN motif_annulation');
    }
}
