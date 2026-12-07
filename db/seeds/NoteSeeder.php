<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class NoteSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PersonneSeeder', 'MatiereSeeder'];
    }

    public function run(): void
    {
        $this->table('note')->insert([
            ['id_personne' => 9,  'id_matiere' => 1, 'valeur' => 15.5, 'type_eval' => 'Devoir', 'date_eval' => '2026-10-15'],
            ['id_personne' => 10, 'id_matiere' => 1, 'valeur' => 12.0, 'type_eval' => 'Devoir', 'date_eval' => '2026-10-15'],
            ['id_personne' => 11, 'id_matiere' => 3, 'valeur' => 17.0, 'type_eval' => 'Examen', 'date_eval' => '2026-11-20'],
        ])->saveData();
    }
}
