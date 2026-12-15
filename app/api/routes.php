<?php
use flight\Engine;
use flight\net\Router;
use app\api\v1\CommandeControllerV1;
/**
 * @var Router $router
 * @var Engine $app
 */


Flight::group('/api/v1', function () {
    Flight::route('GET /commandes',      [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id',  [CommandeControllerV1::class, 'lire']);
});
