<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class LiaisonSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PersonneSeeder', 'ClasseSeeder', 'MatiereSeeder'];
    }

    public function run(): void
    {
        $this->table('personne_classe')->insert([
            ['id_personne' => 9,  'id_classe' => 1],
            ['id_personne' => 10, 'id_classe' => 1],
            ['id_personne' => 11, 'id_classe' => 2],
        ])->saveData();

        $this->table('personne_matiere')->insert([
            ['id_personne' => 6, 'id_matiere' => 1],
            ['id_personne' => 7, 'id_matiere' => 2],
            ['id_personne' => 8, 'id_matiere' => 3],
        ])->saveData();

        $this->table('classe_matiere')->insert([
            ['id_classe' => 1, 'id_matiere' => 1, 'heures_semaine' => 4],
            ['id_classe' => 1, 'id_matiere' => 2, 'heures_semaine' => 3],
            ['id_classe' => 1, 'id_matiere' => 3, 'heures_semaine' => 2],
            ['id_classe' => 2, 'id_matiere' => 1, 'heures_semaine' => 4],
            ['id_classe' => 2, 'id_matiere' => 2, 'heures_semaine' => 3],
            ['id_classe' => 2, 'id_matiere' => 3, 'heures_semaine' => 2],
        ])->saveData();
    }
}
