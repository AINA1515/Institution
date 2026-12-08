<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class ProduitSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['CategorieSeeder'];
    }

    public function run(): void
    {
        $categoryIds = [];
        foreach ($this->fetchAll('SELECT id_categorie, nom FROM categorie') as $category) {
            $categoryIds[mb_strtolower((string) $category['nom'], 'UTF-8')] = (int) $category['id_categorie'];
        }

        $books = [
            [
                'id_categorie' => $categoryIds[mb_strtolower('Roman', 'UTF-8')], 'titre' => 'L’Étranger',
                'auteur' => 'Albert Camus', 'isbn' => '9782070360024', 'editeur' => 'Gallimard',
                'annee_publication' => 1942, 'description' => 'Roman d’Albert Camus.',
                'prix' => 25000, 'stock' => 12,
            ],
            [
                'id_categorie' => $categoryIds[mb_strtolower('Littérature jeunesse', 'UTF-8')], 'titre' => 'Le Petit Prince',
                'auteur' => 'Antoine de Saint-Exupéry', 'isbn' => '9782070408504', 'editeur' => 'Gallimard',
                'annee_publication' => 1943, 'description' => 'Conte poétique et philosophique.',
                'prix' => 30000, 'stock' => 8,
            ],
            [
                'id_categorie' => $categoryIds[mb_strtolower('Scolaire', 'UTF-8')], 'titre' => 'Mathématiques : manuel de référence',
                'auteur' => 'Collectif', 'isbn' => null, 'editeur' => 'Éditions scolaires',
                'annee_publication' => 2025, 'description' => 'Manuel de mathématiques pour les élèves.',
                'prix' => 40000, 'stock' => 20,
            ],
            [
                'id_categorie' => $categoryIds[mb_strtolower('Histoire', 'UTF-8')], 'titre' => 'Histoire de Madagascar',
                'auteur' => 'Collectif', 'isbn' => null, 'editeur' => 'Éditions du Sud',
                'annee_publication' => 2024, 'description' => 'Repères historiques sur Madagascar.',
                'prix' => 35000, 'stock' => 6,
            ],
        ];

        $existing = [];
        foreach ($this->fetchAll('SELECT titre, auteur FROM produit') as $book) {
            $existing[(string) $book['titre'] . "\0" . (string) $book['auteur']] = true;
        }

        $rows = array_values(array_filter(
            $books,
            static fn (array $book): bool => !isset($existing[$book['titre'] . "\0" . $book['auteur']])
        ));

        if ($rows !== []) {
            $this->table('produit')->insert($rows)->saveData();
        }
    }
}
