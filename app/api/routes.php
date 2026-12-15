<?php

use flight\Engine;
use flight\net\Router;
use app\api\v1\CommandeControllerV1;
use app\api\v2\CommandeControllerV2;
use app\api\DeprecationMiddleware;
use app\api\Reponse;

/**
 * @var Router $router
 * @var Engine $app
 */


Flight::group('/api/v1', function () {
    Flight::map('notFound', function () {
        if (str_starts_with(Flight::request()->url, '/api')) {
            Reponse::erreur('Route introuvable', 404);
        } else {
            // page 404 HTML existante
        }
    });
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV2::class, 'supprimer']);
});
