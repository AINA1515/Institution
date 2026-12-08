<?php

use flight\Engine;
use flight\net\Router;
use app\Utils\View;


use app\Controllers\School\ProfileController;
use app\Controllers\School\StudentController;
use app\Controllers\School\UserController;
use app\Controllers\Auth\AuthController;
use app\Controllers\School\DashboardController;

/**
 * @var Router $router
 * @var Engine $app
 */


// $router->get('/', function () use ($app) {
//     View::render($app, 'Views/hello');
// });

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function (Router $router) use ($app) {

    $router->get('/', function () use ($app) {
        $user = $app->auth()->user();
        $app->redirect($user === null ? '/connexion' : '/tableau-de-bord');
    });


    // ---------------------------------------------------------------
    // Authentification web
    // ---------------------------------------------------------------
    $router->get('/inscription', function () use ($app) {
        (new AuthController($app))->showRegister();
    });
    $router->post('/inscription', function () use ($app) {
        (new AuthController($app))->register();
    });

    $router->get('/connexion', function () use ($app) {
        (new AuthController($app))->showLogin();
    });
    $router->post('/connexion', function () use ($app) {
        (new AuthController($app))->login();
    });

    $router->post('/deconnexion', function () use ($app) {
        (new AuthController($app))->logout();
    });

    $router->get('/tableau-de-bord', function () use ($app) {
        (new DashboardController($app))->index();
    });


    // ---------------------------------------------------------------
    // Pages scolaires (personne, rôle, classes, matières...)
    // ---------------------------------------------------------------
    $router->get('/profil/@id', function ($id) use ($app) {
        (new ProfileController($app))->show($id);
    });

    $router->get('/profil/@id/modifier', function ($id) use ($app) {
        (new ProfileController($app))->edit($id);
    });
    $router->post('/profil/@id/modifier', function ($id) use ($app) {
        (new ProfileController($app))->update($id);
    });

    $router->get('/profil', function () use ($app) {
        (new ProfileController($app))->showOwn();
    });

    $router->get('/utilisateurs', function () use ($app) {
        (new UserController($app))->index();
    });

    $router->get('/eleves', function () use ($app) {
        (new StudentController($app))->index();
    });
});
