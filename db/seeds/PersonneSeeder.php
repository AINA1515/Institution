<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/**
 * Comptes et personnes de démonstration.
 *
 * Les mots de passe en clair ci-dessous ne servent qu'au développement ; la
 * table personne ne contient que des hashes Argon2id.
 */
class PersonneSeeder extends AbstractSeed
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        $hash = static function (string $password) use ($algorithm): string {
            $hashed = password_hash($password, $algorithm);
            if ($hashed === false) {
                throw new RuntimeException('Impossible de hasher un mot de passe de démonstration.');
            }

            return $hashed;
        };

        $adminHash = $hash('Admin123!');
        $studentHash = $hash('Etudiant123!');
        $profHash = $hash('Prof123!');

        $this->table('personne')->insert([
            // Comptes d'authentification de démonstration.
            [
                'email' => 'admin@ecole.mg', 'password_hash' => $adminHash,
                'nom' => 'Administrateur', 'prenom' => null,
                'email_verified_at' => $now,
            ],
            [
                'email' => 'etudiant@ecole.mg', 'password_hash' => $studentHash,
                'nom' => 'Etudiant', 'prenom' => 'Test',
                'email_verified_at' => $now,
            ],
            [
                'email' => 'nonverifie@ecole.mg', 'password_hash' => $studentHash,
                'nom' => 'Compte', 'prenom' => 'Non Vérifié',
                'email_verified_at' => null,
            ],

            // Direction : ces comptes sont administrateurs.
            [
                'email' => 'jean.rakoto@ecole.mg', 'password_hash' => $adminHash,
                'nom' => 'Rakoto', 'prenom' => 'Jean',
                'poste' => 'Directeur', 'telephone' => '0340000001',
                'date_embauche' => '2015-09-01', 'email_verified_at' => $now,
            ],
            [
                'email' => 'marie.rabe@ecole.mg', 'password_hash' => $adminHash,
                'nom' => 'Rabe', 'prenom' => 'Marie',
                'poste' => 'Directrice des études', 'telephone' => '0340000002',
                'date_embauche' => '2018-09-01', 'email_verified_at' => $now,
            ],

            // Professeurs.
            [
                'email' => 'paul.randria@ecole.mg', 'password_hash' => $profHash,
                'nom' => 'Randria', 'prenom' => 'Paul',
                'telephone' => '0330000001', 'specialite' => 'Mathématiques',
                'date_embauche' => '2016-09-01', 'email_verified_at' => $now,
            ],
            [
                'email' => 'hanta.rasoa@ecole.mg', 'password_hash' => $profHash,
                'nom' => 'Rasoa', 'prenom' => 'Hanta',
                'telephone' => '0330000002', 'specialite' => 'Français',
                'date_embauche' => '2017-09-01', 'email_verified_at' => $now,
            ],
            [
                'email' => 'tojo.andry@ecole.mg', 'password_hash' => $profHash,
                'nom' => 'Andry', 'prenom' => 'Tojo',
                'telephone' => '0330000003', 'specialite' => 'Informatique',
                'date_embauche' => '2020-09-01', 'email_verified_at' => $now,
            ],

            // Élèves.
            [
                'email' => 'aina.r@mail.mg', 'password_hash' => $studentHash,
                'nom' => 'Rakotoarisoa', 'prenom' => 'Aina', 'matricule' => 'E2026001',
                'date_naissance' => '2010-03-12', 'sexe' => 'F', 'adresse' => 'Antananarivo',
                'telephone' => '0320000001', 'date_inscription' => '2026-09-01',
                'email_verified_at' => $now,
            ],
            [
                'email' => 'mamy.r@mail.mg', 'password_hash' => $studentHash,
                'nom' => 'Razafy', 'prenom' => 'Mamy', 'matricule' => 'E2026002',
                'date_naissance' => '2010-07-25', 'sexe' => 'M', 'adresse' => 'Antananarivo',
                'telephone' => '0320000002', 'date_inscription' => '2026-09-01',
                'email_verified_at' => $now,
            ],
            [
                'email' => 'lalaina.r@mail.mg', 'password_hash' => $studentHash,
                'nom' => 'Ravelo', 'prenom' => 'Lalaina', 'matricule' => 'E2026003',
                'date_naissance' => '2009-11-02', 'sexe' => 'F', 'adresse' => 'Antsirabe',
                'telephone' => '0320000003', 'date_inscription' => '2026-09-01',
                'email_verified_at' => $now,
            ],
        ])->saveData();

        $roles = [];
        foreach ($this->fetchAll('SELECT id_role, code FROM role') as $role) {
            $roles[(string) $role['code']] = (int) $role['id_role'];
        }

        $people = [];
        foreach ($this->fetchAll('SELECT id_personne, email FROM personne') as $personne) {
            $people[(string) $personne['email']] = (int) $personne['id_personne'];
        }

        $assignments = [
            ['email' => 'admin@ecole.mg', 'role' => 'admin'],
            ['email' => 'etudiant@ecole.mg', 'role' => 'eleve'],
            ['email' => 'nonverifie@ecole.mg', 'role' => 'eleve'],
            ['email' => 'jean.rakoto@ecole.mg', 'role' => 'admin'],
            ['email' => 'marie.rabe@ecole.mg', 'role' => 'admin'],
            ['email' => 'paul.randria@ecole.mg', 'role' => 'prof'],
            ['email' => 'hanta.rasoa@ecole.mg', 'role' => 'prof'],
            ['email' => 'tojo.andry@ecole.mg', 'role' => 'prof'],
            ['email' => 'aina.r@mail.mg', 'role' => 'eleve'],
            ['email' => 'mamy.r@mail.mg', 'role' => 'eleve'],
            ['email' => 'lalaina.r@mail.mg', 'role' => 'eleve'],
        ];

        $rows = [];
        foreach ($assignments as $assignment) {
            $email = $assignment['email'];
            $role = $assignment['role'];

            if (isset($people[$email]) === false || isset($roles[$role]) === false) {
                throw new RuntimeException('Données de seed incohérentes pour ' . $email . '.');
            }

            $rows[] = [
                'id_personne' => $people[$email],
                'id_role'     => $roles[$role],
            ];
        }

        $this->table('role_personne')->insert($rows)->saveData();
    }
}
