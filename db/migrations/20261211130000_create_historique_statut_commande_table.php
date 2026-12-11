<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateHistoriqueStatutCommandeTable extends AbstractMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
            CREATE TABLE historique_statut_commande (
                id_historique       INTEGER PRIMARY KEY AUTOINCREMENT,
                id_reservation      INTEGER NOT NULL,
                ancien_statut       TEXT,
                nouveau_statut      TEXT NOT NULL CHECK (
                    nouveau_statut IN ('brouillon', 'confirmee', 'retiree', 'annulee')
                ),
                id_utilisateur      INTEGER,
                date_changement     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (id_utilisateur) REFERENCES personne(id_personne)
                    ON DELETE SET NULL ON UPDATE CASCADE
            )
        SQL);

        // Keep the order identifier as a snapshot so its history survives a hard deletion.
        $this->execute('CREATE INDEX idx_historique_commande_date ON historique_statut_commande(id_reservation, date_changement)');
        $this->execute('CREATE INDEX idx_historique_utilisateur_date ON historique_statut_commande(id_utilisateur, date_changement)');
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS historique_statut_commande');
    }
}
