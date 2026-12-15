<?php

declare(strict_types=1);

namespace app\api\v2;

use app\Models\School\ReservationModel;
use DomainException;
use Flight;
use Throwable;

/** Contrôleur des réservations au format de l'API v2. */
final class CommandeControllerV2
{
    private const STATUTS = ['brouillon', 'confirmee', 'retiree', 'annulee'];

    public static function lister(): void
    {
        $query = Flight::request()->query->getData();
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $limit = filter_var($query['limite'] ?? 10, FILTER_VALIDATE_INT);
        $status = isset($query['statut']) ? trim((string) $query['statut']) : null;
        $fields = [];

        if ($page === false || $page < 1) {
            $fields['page'] = 'doit être un entier supérieur à zéro';
        }
        if ($limit === false || $limit < 1 || $limit > 100) {
            $fields['limite'] = 'doit être un entier entre 1 et 100';
        }
        if ($status === '') {
            $status = null;
        } elseif ($status !== null && !in_array($status, self::STATUTS, true)) {
            $fields['statut'] = 'statut inconnu';
        }
        if ($fields !== []) {
            self::error('VALIDATION', 'Paramètres de liste invalides.', $fields, 400);
            return;
        }

        if ($page - 1 > intdiv(PHP_INT_MAX, $limit)) {
            self::error('VALIDATION', 'La page demandée est trop élevée.', ['page' => 'hors limites'], 400);
            return;
        }

        try {
            $model = new ReservationModel();
            $total = $model->compter($status);
            $reservations = $model->lister($status, $limit, ($page - 1) * $limit);
            $data = array_map([CommandePresenterV2::class, 'presenter'], $reservations);

            Flight::json([
                'data' => $data,
                'meta' => [
                    'page' => $page,
                    'limite' => $limit,
                    'total' => $total,
                ],
            ]);
        } catch (Throwable $e) {
            self::error('INTERNAL', 'Impossible de récupérer les commandes.', (object) [], 500);
        }
    }

    public static function lire(int $id): void
    {
        try {
            $commande = (new ReservationModel())->findWithLines($id);
            if ($commande === null) {
                self::error('NOT_FOUND', 'Commande introuvable.', (object) [], 404);
                return;
            }

            Flight::json([
                'data' => CommandePresenterV2::presenter($commande),
            ]);
        } catch (Throwable $e) {
            self::error('INTERNAL', 'Impossible de récupérer la commande.', (object) [], 500);
        }
    }

    public static function creer(): void
    {
        $body = self::requestJson();
        if ($body === null) {
            return;
        }

        try {
            $model = new ReservationModel();
            $id = $model->createApi($body);
            $commande = $model->findWithLines($id);
            Flight::response()->header('Location', '/api/v2/commandes/' . $id);
            Flight::json(['data' => CommandePresenterV2::presenter($commande)], 201);
        } catch (DomainException $e) {
            self::domainError($e);
        } catch (Throwable $e) {
            self::error('INTERNAL', 'Impossible de créer la commande.', (object) [], 500);
        }
    }

    public static function modifier(int $id): void
    {
        $body = self::requestJson();
        if ($body === null) {
            return;
        }

        $model = new ReservationModel();
        if ($model->findWithLines($id) === null) {
            self::error('NOT_FOUND', 'Commande introuvable.', (object) [], 404);
            return;
        }

        try {
            $model->updateApi($id, $body);
            Flight::json(['data' => CommandePresenterV2::presenter($model->findWithLines($id))]);
        } catch (DomainException $e) {
            self::domainError($e);
        } catch (Throwable $e) {
            self::error('INTERNAL', 'Impossible de modifier la commande.', (object) [], 500);
        }
    }

    public static function supprimer(int $id): void
    {
        $model = new ReservationModel();
        if ($model->findWithLines($id) === null) {
            self::error('NOT_FOUND', 'Commande introuvable.', (object) [], 404);
            return;
        }

        try {
            $model->deleteApi($id);
            Flight::response()->status(204);
        } catch (DomainException $e) {
            self::domainError($e);
        } catch (Throwable $e) {
            self::error('INTERNAL', 'Impossible de supprimer la commande.', (object) [], 500);
        }
    }

    /** @return array<string,mixed>|null */
    private static function requestJson(): ?array
    {
        $data = json_decode((string) Flight::request()->getBody(), true);
        if (!is_array($data) || $data === []) {
            self::error('VALIDATION', 'Corps JSON invalide.', ['corps' => 'objet JSON non vide attendu'], 400);
            return null;
        }
        return $data;
    }

    private static function domainError(DomainException $exception): void
    {
        $message = $exception->getMessage();
        $fields = [];
        foreach (explode(';', $message) as $part) {
            $part = trim($part);
            if (preg_match('/^(personne|total|quantities|corps)\s*:\s*(.+)$/u', $part, $matches) === 1) {
                $fields[$matches[1]] = trim($matches[2]);
                continue;
            }
            $fields['commande'] = $part;
        }
        self::error('VALIDATION', 'Les données de la commande sont invalides.', $fields, 400);
    }

    /** @param array<string,string>|object $fields */
    private static function error(string $code, string $message, array|object $fields, int $status): void
    {
        Flight::json([
            'erreur' => [
                'code' => $code,
                'message' => $message,
                'champs' => (object) $fields,
            ],
        ], $status);
    }
}
