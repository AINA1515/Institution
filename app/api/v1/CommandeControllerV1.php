<?php

namespace app\api\v1;


use app\Models\School\ReservationModel;
use DomainException;
use Flight;
use Throwable;
use app\api\Reponse;
use app\api\v1\CommandePresenterV1;
class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = (new ReservationModel())->allForManager();
        $presented = array_map([CommandePresenterV1::class, 'presenter'], $liste);
        Flight::json($presented);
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
    public static function getData(): array
    {
       $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data) || $data === []) {
            Reponse::erreur('corps : objet JSON non vide attendu', 400);
            return[];
        }
        return $data;
    }
    public static function creer(): void
    {
        $data = self::getData();
        if ($data === []) {
            return;
        }
        try {
            $commande = (new ReservationModel())->createApi($data);
            Flight::json($commande, 201);
            $id = $commande;
            Flight::response()->header('Location', "/api/v1/commandes/$id");

        } catch (DomainException $e) {
            Flight::json(['erreur' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            Flight::json(['erreur' => 'Erreur serveur'], 500);
        }
    }

    public static function modifier(int $id): void
    {
        $data = self::getData();
        if ($data === []) {
            return;
        }
        try {
        $commande = (new ReservationModel())->updateApi($id, $data);
            Flight::json($commande, 200);
        } catch (DomainException $e) {
            Flight::json(['erreur' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            Flight::json(['erreur' => 'Erreur serveur'], 500);
        }
    }

    public static function supprimer(int $id): void
    {
        try {
            (new ReservationModel())->deleteApi($id);
            Flight::json(['message' => 'Commande supprimée'], 200);
        } catch (DomainException $e) {
            Flight::json(['erreur' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            Flight::json(['erreur' => 'Erreur serveur'], 500);
        }
    }
}
