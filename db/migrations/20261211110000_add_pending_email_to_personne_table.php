<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddPendingEmailToPersonneTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute('ALTER TABLE personne ADD COLUMN pending_email TEXT COLLATE NOCASE');
        $this->execute('CREATE UNIQUE INDEX idx_personne_pending_email ON personne(pending_email) WHERE pending_email IS NOT NULL');

        // An address awaiting confirmation is reserved across both email columns.
        $this->execute(<<<'SQL'
            CREATE TRIGGER prevent_email_matching_pending_insert
            BEFORE INSERT ON personne
            WHEN EXISTS (
                SELECT 1 FROM personne p
                WHERE p.pending_email = NEW.email COLLATE NOCASE
            )
            BEGIN
                SELECT RAISE(ABORT, 'email_reserved_for_confirmation');
            END
        SQL);

        $this->execute(<<<'SQL'
            CREATE TRIGGER prevent_email_matching_pending_update
            BEFORE UPDATE OF email ON personne
            WHEN EXISTS (
                SELECT 1 FROM personne p
                WHERE p.pending_email = NEW.email COLLATE NOCASE
                  AND p.id_personne <> NEW.id_personne
            )
            BEGIN
                SELECT RAISE(ABORT, 'email_reserved_for_confirmation');
            END
        SQL);

        $this->execute(<<<'SQL'
            CREATE TRIGGER validate_pending_email
            BEFORE UPDATE OF pending_email ON personne
            WHEN NEW.pending_email IS NOT NULL AND (
                NEW.pending_email = NEW.email COLLATE NOCASE
                OR EXISTS (
                    SELECT 1 FROM personne p
                    WHERE p.email = NEW.pending_email COLLATE NOCASE
                      AND p.id_personne <> NEW.id_personne
                )
                OR EXISTS (
                    SELECT 1 FROM personne p
                    WHERE p.pending_email = NEW.pending_email COLLATE NOCASE
                      AND p.id_personne <> NEW.id_personne
                )
            )
            BEGIN
                SELECT RAISE(ABORT, 'email_unavailable');
            END
        SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS validate_pending_email');
        $this->execute('DROP TRIGGER IF EXISTS prevent_email_matching_pending_update');
        $this->execute('DROP TRIGGER IF EXISTS prevent_email_matching_pending_insert');
        $this->execute('DROP INDEX IF EXISTS idx_personne_pending_email');
        $this->execute('ALTER TABLE personne DROP COLUMN pending_email');
    }
}
