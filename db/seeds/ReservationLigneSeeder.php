<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class ReservationLigneSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['ReservationSeeder', 'ProduitSeeder'];
    }

    public function run(): void
    {
        $personIds = [];
        foreach ($this->fetchAll('SELECT id_personne, email FROM personne') as $person) {
            $personIds[(string) $person['email']] = (int) $person['id_personne'];
        }

        $reservations = [];
        foreach ($this->fetchAll('SELECT id_reservation, id_personne, date_reservation, statut FROM reservation') as $reservation) {
            $reservations[(int) $reservation['id_personne'] . '|' . (string) $reservation['date_reservation']]
                = [
                    'id_reservation' => (int) $reservation['id_reservation'],
                    'statut' => (string) $reservation['statut'],
                ];
        }

        $products = [];
        foreach ($this->fetchAll('SELECT id_produit, titre FROM produit') as $product) {
            $products[(string) $product['titre']] = (int) $product['id_produit'];
        }

        $items = [
            [
                'email' => 'aina.r@mail.mg', 'date_reservation' => '2026-12-07 09:00:00',
                'titre' => 'L’Étranger', 'quantite' => 1, 'prix_unitaire' => 25000,
            ],
            [
                'email' => 'aina.r@mail.mg', 'date_reservation' => '2026-12-07 09:00:00',
                'titre' => 'Le Petit Prince', 'quantite' => 1, 'prix_unitaire' => 30000,
            ],
            [
                'email' => 'mamy.r@mail.mg', 'date_reservation' => '2026-11-20 14:30:00',
                'titre' => 'L’Étranger', 'quantite' => 1, 'prix_unitaire' => 25000,
            ],
            [
                'email' => 'mamy.r@mail.mg', 'date_reservation' => '2026-11-20 14:30:00',
                'titre' => 'Histoire de Madagascar', 'quantite' => 1, 'prix_unitaire' => 35000,
            ],
        ];

        $existing = [];
        foreach ($this->fetchAll('SELECT id_reservation, id_produit FROM reservation_ligne') as $line) {
            $existing[(int) $line['id_reservation'] . '|' . (int) $line['id_produit']] = true;
        }

        $rows = [];
        $stockReductions = [];
        foreach ($items as $item) {
            if (!isset($personIds[$item['email']])) {
                throw new RuntimeException('Personne de démonstration introuvable : ' . $item['email']);
            }
            if (!isset($products[$item['titre']])) {
                throw new RuntimeException('Livre de démonstration introuvable : ' . $item['titre']);
            }

            $reservationKey = $personIds[$item['email']] . '|' . $item['date_reservation'];
            if (!isset($reservations[$reservationKey])) {
                throw new RuntimeException('Réservation de démonstration introuvable pour ' . $item['email']);
            }

            $reservation = $reservations[$reservationKey];
            $reservationId = $reservation['id_reservation'];
            $productId = $products[$item['titre']];
            if (isset($existing[$reservationId . '|' . $productId])) {
                continue;
            }

            $rows[] = [
                'id_reservation' => $reservationId,
                'id_produit' => $productId,
                'quantite' => $item['quantite'],
                'prix_unitaire' => $item['prix_unitaire'],
            ];

            if (in_array($reservation['statut'], ['confirmee', 'retiree'], true)) {
                $stockReductions[$productId] = ($stockReductions[$productId] ?? 0) + $item['quantite'];
            }
        }

        if ($rows !== []) {
            $this->table('reservation_ligne')->insert($rows)->saveData();
        }

        foreach ($stockReductions as $productId => $quantity) {
            $this->execute(
                'UPDATE produit SET stock = MAX(0, stock - ?) WHERE id_produit = ?',
                [(int) $quantity, (int) $productId]
            );
        }
    }
}
