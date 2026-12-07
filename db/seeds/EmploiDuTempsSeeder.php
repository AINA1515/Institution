<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class EmploiDuTempsSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PersonneSeeder', 'ClasseSeeder', 'MatiereSeeder'];
    }

    public function run(): void
    {
        $this->table('emploidutemps')->insert([
            [
                'id_classe' => 1, 'id_matiere' => 1, 'id_prof' => 6, 'jour' => 'Lundi',
                'heure_debut' => '08:00', 'heure_fin' => '10:00', 'salle' => 'Salle 101',
                'annee_scolaire' => '2026-2027',
            ],
            [
                'id_classe' => 1, 'id_matiere' => 2, 'id_prof' => 7, 'jour' => 'Lundi',
                'heure_debut' => '10:15', 'heure_fin' => '12:15', 'salle' => 'Salle 101',
                'annee_scolaire' => '2026-2027',
            ],
            [
                'id_classe' => 2, 'id_matiere' => 3, 'id_prof' => 8, 'jour' => 'Mardi',
                'heure_debut' => '08:00', 'heure_fin' => '10:00', 'salle' => 'Labo info',
                'annee_scolaire' => '2026-2027',
            ],
        ])->saveData();
    }
}
