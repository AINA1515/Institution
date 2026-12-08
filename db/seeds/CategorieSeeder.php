<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class CategorieSeeder extends AbstractSeed
{
    public function run(): void
    {
        $categories = [
            ['nom' => 'Roman', 'description' => 'Romans et œuvres de fiction.'],
            ['nom' => 'Littérature jeunesse', 'description' => 'Livres destinés aux enfants et aux adolescents.'],
            ['nom' => 'Scolaire', 'description' => 'Manuels et ouvrages pédagogiques.'],
            ['nom' => 'Histoire', 'description' => 'Ouvrages historiques et biographies.'],
        ];

        $existing = [];
        foreach ($this->fetchAll('SELECT nom FROM categorie') as $row) {
            $existing[mb_strtolower((string) $row['nom'], 'UTF-8')] = true;
        }

        $rows = array_values(array_filter(
            $categories,
            static fn (array $category): bool => !isset($existing[mb_strtolower($category['nom'], 'UTF-8')])
        ));

        if ($rows !== []) {
            $this->table('categorie')->insert($rows)->saveData();
        }
    }
}
