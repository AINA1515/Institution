<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/** Données fictives pour prévisualiser les filtres et l'affichage du journal. */
class AuditLogSeeder extends AbstractSeed
{
    public function run(): void
    {
        $admin = $this->fetchRow("SELECT id_personne FROM personne WHERE email = 'admin@ecole.mg' LIMIT 1");
        if ($admin === false) {
            throw new RuntimeException('Compte de démonstration admin@ecole.mg introuvable. Exécutez PersonneSeeder avant AuditLogSeeder.');
        }

        $adminId = (int) $admin['id_personne'];
        $student = $this->fetchRow("SELECT id_personne FROM personne WHERE email = 'etudiant@ecole.mg' LIMIT 1");
        $studentId = $student !== false ? (int) $student['id_personne'] : null;

        $events = [
            [
                'demo_seed_id' => 'audit-demo-01', 'action' => 'auth.login.failed',
                'id_personne' => null, 'entity_type' => 'personne', 'entity_id' => null,
                'details' => ['email' => 'compte-inconnu.demo@ecole.mg', 'reason' => 'invalid_credentials', 'demo' => true],
                'ip_address' => '192.0.2.10', 'user_agent' => 'Demo Browser', 'days_ago' => 0,
            ],
            [
                'demo_seed_id' => 'audit-demo-02', 'action' => 'auth.login.failed',
                'id_personne' => $studentId, 'entity_type' => 'personne',
                'entity_id' => $studentId !== null ? (string) $studentId : null,
                'details' => ['email' => 'etudiant@ecole.mg', 'reason' => 'invalid_credentials', 'demo' => true],
                'ip_address' => '192.0.2.11', 'user_agent' => 'Demo Browser', 'days_ago' => 1,
            ],
            [
                'demo_seed_id' => 'audit-demo-03', 'action' => 'role.changed',
                'id_personne' => $adminId, 'entity_type' => 'personne',
                'entity_id' => $studentId !== null ? (string) $studentId : 'DEMO-ETUDIANT',
                'details' => ['roles_before' => ['eleve'], 'roles_after' => ['prof'], 'demo' => true],
                'ip_address' => '192.0.2.12', 'user_agent' => 'Demo Browser', 'days_ago' => 2,
            ],
            [
                'demo_seed_id' => 'audit-demo-04', 'action' => 'delete.logical',
                'id_personne' => $adminId, 'entity_type' => 'reservation', 'entity_id' => 'DEMO-RESERVATION-01',
                'details' => ['deletion_type' => 'logique', 'status_before' => 'confirmee', 'status_after' => 'annulee', 'demo' => true],
                'ip_address' => '192.0.2.12', 'user_agent' => 'Demo Browser', 'days_ago' => 3,
            ],
            [
                'demo_seed_id' => 'audit-demo-05', 'action' => 'delete.definitive',
                'id_personne' => $adminId, 'entity_type' => 'eleve', 'entity_id' => 'DEMO-ELEVE-01',
                'details' => ['deletion_type' => 'definitive', 'nom' => 'Élève de démonstration', 'demo' => true],
                'ip_address' => '192.0.2.12', 'user_agent' => 'Demo Browser', 'days_ago' => 4,
            ],
            [
                'demo_seed_id' => 'audit-demo-06', 'action' => 'delete.definitive',
                'id_personne' => $adminId, 'entity_type' => 'produit', 'entity_id' => 'DEMO-LIVRE-01',
                'details' => ['deletion_type' => 'definitive', 'titre' => 'Livre de démonstration', 'demo' => true],
                'ip_address' => '192.0.2.12', 'user_agent' => 'Demo Browser', 'days_ago' => 5,
            ],
        ];

        $existing = [];
        foreach ($this->fetchAll("SELECT details FROM audit_log WHERE details LIKE '%\"demo\":true%'") as $row) {
            $details = json_decode((string) ($row['details'] ?? ''), true);
            if (is_array($details) && isset($details['demo_seed_id'])) {
                $existing[(string) $details['demo_seed_id']] = true;
            }
        }

        $rows = [];
        foreach ($events as $event) {
            if (isset($existing[$event['demo_seed_id']])) {
                continue;
            }

            $daysAgo = (int) $event['days_ago'];
            unset($event['days_ago']);
            $event['details']['demo_seed_id'] = $event['demo_seed_id'];
            $details = $event['details'];
            unset($event['demo_seed_id']);
            $event['details'] = json_encode($details, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $event['created_at'] = gmdate('Y-m-d H:i:s', time() - ($daysAgo * 86400));
            $rows[] = $event;
        }

        if ($rows !== []) {
            $this->table('audit_log')->insert($rows)->saveData();
        }
    }
}
