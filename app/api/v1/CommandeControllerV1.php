<?php
use app\models\ReservationModel;

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = ReservationModel::allForManager();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
        $commande = ReservationModel::findWithLines($id);
        if ($commande !== null) {
            http_response_code(200);
            echo json_encode($commande);
        }else {
            http_response_code(404);
            echo json_encode([
                "message" => "Commande introuvable"
            ]);
        }   
    }
}