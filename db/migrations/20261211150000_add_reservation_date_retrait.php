<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddReservationDateRetrait extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('ALTER TABLE reservation ADD COLUMN date_retrait TEXT');
    }
    public function down(): void
    {
        $this->execute('ALTER TABLE reservation DROP COLUMN date_retrait');
    }
}
