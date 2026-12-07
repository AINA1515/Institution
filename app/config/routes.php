<?php

use flight\Engine;
use flight\net\Router;
use app\Utils\View;

/**
 * @var Router $router
 * @var Engine $app
 */


$router->get('/', function () use ($app) {
    View::render($app, 'Views/hello');
});
