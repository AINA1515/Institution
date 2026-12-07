<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class ClasseSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PersonneSeeder'];
    }

    public function run(): void
    {
        $this->table('classe')->insert([
            [
                'nom_classe' => '2nde A', 'niveau' => '2nde', 'annee_scolaire' => '2026-2027',
                'id_direction' => 5, 'id_prof_principal' => 6,
            ],
            [
                'nom_classe' => '2nde B', 'niveau' => '2nde', 'annee_scolaire' => '2026-2027',
                'id_direction' => 5, 'id_prof_principal' => 7,
            ],
        ])->saveData();
    }
}
