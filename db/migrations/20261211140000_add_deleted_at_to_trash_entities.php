<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddDeletedAtToTrashEntities extends AbstractMigration
{
    /** Add the timestamp field used by the trash screen to restorable records. */
    public function up(): void
    {
        foreach (['personne', 'classe', 'matiere', 'note', 'emploidutemps', 'categorie', 'produit'] as $table) {
            $this->execute('ALTER TABLE ' . $table . ' ADD COLUMN deleted_at TEXT DEFAULT NULL');
        }

        foreach (['personne', 'classe', 'matiere', 'note', 'emploidutemps', 'categorie', 'produit'] as $table) {
            $this->execute('CREATE INDEX idx_' . $table . '_deleted_at ON ' . $table . '(deleted_at)');
        }
    }

    public function down(): void
    {
        foreach (['personne', 'classe', 'matiere', 'note', 'emploidutemps', 'categorie', 'produit'] as $table) {
            $this->execute('DROP INDEX IF EXISTS idx_' . $table . '_deleted_at');
            $this->execute('ALTER TABLE ' . $table . ' DROP COLUMN deleted_at');
        }
    }
}
