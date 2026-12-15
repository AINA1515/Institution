<?php

namespace app\api\v1;


use app\Models\School\ReservationModel;
use Flight;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = (new ReservationModel())->allForManager();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
        $commande = (new ReservationModel())->findWithLines($id);
        if ($commande !== null) {
            Flight::json($commande, 200);
        } else {
            Flight::json([
                "message" => "Commande introuvable"
            ], 404);
        }
    }
}
