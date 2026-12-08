<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class ReservationSeeder extends AbstractSeed
{
    public function getDependencies(): array
    {
        return ['PersonneSeeder'];
    }

    public function run(): void
    {
        $people = [];
        foreach ($this->fetchAll('SELECT id_personne, email FROM personne') as $person) {
            $people[(string) $person['email']] = (int) $person['id_personne'];
        }

        $reservations = [
            [
                'email' => 'aina.r@mail.mg', 'statut' => 'confirmee', 'total' => 55000,
                'date_reservation' => '2026-12-07 09:00:00', 'date_limite_retrait' => '2026-12-14',
            ],
            [
                'email' => 'mamy.r@mail.mg', 'statut' => 'retiree', 'total' => 60000,
                'date_reservation' => '2026-11-20 14:30:00', 'date_limite_retrait' => '2026-11-27',
            ],
        ];

        $existing = [];
        foreach ($this->fetchAll('SELECT id_personne, date_reservation FROM reservation') as $row) {
            $existing[(int) $row['id_personne'] . '|' . (string) $row['date_reservation']] = true;
        }

        $rows = [];
        foreach ($reservations as $reservation) {
            $email = $reservation['email'];
            if (!isset($people[$email])) {
                throw new RuntimeException('Personne de démonstration introuvable : ' . $email);
            }

            $personId = $people[$email];
            $key = $personId . '|' . $reservation['date_reservation'];
            if (isset($existing[$key])) {
                continue;
            }

            $rows[] = [
                'id_personne' => $personId,
                'statut' => $reservation['statut'],
                'total' => $reservation['total'],
                'date_reservation' => $reservation['date_reservation'],
                'date_limite_retrait' => $reservation['date_limite_retrait'],
            ];
        }

        if ($rows !== []) {
            $this->table('reservation')->insert($rows)->saveData();
        }
    }
}
