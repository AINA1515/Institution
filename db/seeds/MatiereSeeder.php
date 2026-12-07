<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class MatiereSeeder extends AbstractSeed
{
    public function run(): void
    {
        $this->table('matiere')->insert([
            ['code' => 'MATH', 'nom' => 'Mathématiques', 'coefficient' => 4, 'volume_horaire' => 120],
            ['code' => 'FRA',  'nom' => 'Français',      'coefficient' => 3, 'volume_horaire' => 100],
            ['code' => 'INFO', 'nom' => 'Informatique',  'coefficient' => 2, 'volume_horaire' => 80],
        ])->saveData();
    }
}
