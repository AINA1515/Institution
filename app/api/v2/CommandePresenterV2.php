<?php

declare(strict_types=1);

namespace app\api\v2;

/** Présente les réservations dans le format de l'API v2. */
class CommandePresenterV2
{
    /**
     * Accepte une ligne de allForManager() ou le résultat détaillé de
     * ReservationModel::findWithLines().
     *
     * @param array<string,mixed> $commande
     * @return array<string,mixed>
     */
    public static function presenter(array $commande): array
    {
        $isDetail = isset($commande['reservation']) && is_array($commande['reservation']);
        $reservation = $isDetail ? $commande['reservation'] : $commande;

        $personne = [
            'id' => (int) ($reservation['id_personne'] ?? $commande['id_personne'] ?? 0),
        ];
        foreach (['nom', 'prenom', 'email'] as $field) {
            if (array_key_exists($field, $commande)) {
                $personne[$field] = $commande[$field];
            }
        }

        $result = [
            'id' => (int) ($reservation['id_reservation'] ?? $commande['id_reservation'] ?? 0),
            'personne' => $personne,
            'total' => [
                'valeur' => (float) ($reservation['total'] ?? $commande['total'] ?? 0),
                'devise' => 'MGA',
            ],
            'statut' => (string) ($reservation['statut'] ?? $commande['statut'] ?? ''),
            'date_commande' => (string) ($reservation['date_reservation'] ?? $commande['date_reservation'] ?? ''),
            'date_limite_retrait' => $reservation['date_limite_retrait'] ?? $commande['date_limite_retrait'] ?? null,
            'date_retrait' => $reservation['date_retrait'] ?? $commande['date_retrait'] ?? null,
            'motif_annulation' => $reservation['motif_annulation'] ?? $commande['motif_annulation'] ?? null,
        ];

        if (array_key_exists('nb_lignes', $commande)) {
            $result['nb_lignes'] = (int) $commande['nb_lignes'];
        }

        if ($isDetail) {
            $result['lignes'] = array_map(static function (array $ligne): array {
                return [
                    'id_produit' => (int) ($ligne['id_produit'] ?? 0),
                    'titre' => (string) ($ligne['titre'] ?? ''),
                    'auteur' => (string) ($ligne['auteur'] ?? ''),
                    'quantite' => (int) ($ligne['quantite'] ?? 0),
                    'prix_unitaire' => [
                        'valeur' => (float) ($ligne['prix_unitaire'] ?? 0),
                        'devise' => 'MGA',
                    ],
                ];
            }, (array) ($commande['lines'] ?? []));
        }

        return $result;
    }
}
