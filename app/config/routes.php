<?php

use app\Controllers\Auth\ApiAuthController;
use app\Controllers\Auth\AuthController;
use app\Controllers\School\ApiSchoolController;
use app\Controllers\School\ClasseController;
use app\Controllers\School\AuditLogController;
use app\Controllers\School\CorbeilleController;
use app\Controllers\School\DashboardController;
use app\Controllers\School\EmploiDuTempsController;
use app\Controllers\School\MatiereController;
use app\Controllers\School\NoteController;
use app\Controllers\School\ProfileController;
use app\Controllers\School\PreferenceController;
use app\Controllers\School\NotificationController;
use app\Controllers\School\StudentController;
use app\Controllers\School\UserController;
use app\Controllers\School\CategorieController;
use app\Controllers\School\ProduitController;
use app\Controllers\School\ReservationController;
use app\Middleware\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

require __DIR__ . '/../api/routes.php';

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

    $router->get('/mot-de-passe-oublie', function () use ($app) {
        (new AuthController($app))->showForgotPassword();
    });
    $router->post('/mot-de-passe-oublie', function () use ($app) {
        (new AuthController($app))->sendPasswordReset();
    });

    $router->get('/reinitialiser-mot-de-passe', function () use ($app) {
        (new AuthController($app))->showResetPassword();
    });
    $router->post('/reinitialiser-mot-de-passe', function () use ($app) {
        (new AuthController($app))->resetPassword();
    });

    $router->get('/verifier-email', function () use ($app) {
        (new AuthController($app))->verifyEmail();
    });
    $router->post('/verifier-email/renvoyer', function () use ($app) {
        (new AuthController($app))->resendVerification();
    });

    $router->get('/tableau-de-bord', function () use ($app) {
        (new DashboardController($app))->index();
    });

    $router->get('/admin/journal', function () use ($app) {
        (new AuditLogController($app))->index();
    });
    $router->get('/admin/corbeille', function () use ($app) {
        (new CorbeilleController($app))->index();
    });
    $router->post('/admin/corbeille/@type/@id/restaurer', function ($type, $id) use ($app) {
        (new CorbeilleController($app))->restore($type, $id);
    });
    $router->post('/admin/corbeille/@type/@id/supprimer-definitivement', function ($type, $id) use ($app) {
        (new CorbeilleController($app))->deletePermanently($type, $id);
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
    $router->post('/profil/@id/changer-email', function ($id) use ($app) {
        (new ProfileController($app))->requestEmailChange($id);
    });
    $router->get('/profil/@id/mot-de-passe', function ($id) use ($app) {
        (new ProfileController($app))->password($id);
    });
    $router->post('/profil/@id/mot-de-passe', function ($id) use ($app) {
        (new ProfileController($app))->updatePassword($id);
    });

    $router->get('/profil', function () use ($app) {
        (new ProfileController($app))->showOwn();
    });

    $router->get('/preferences', function () use ($app) {
        (new PreferenceController($app))->edit();
    });
    $router->post('/preferences', function () use ($app) {
        (new PreferenceController($app))->update();
    });
    $router->post('/notifications/@id/lire', function ($id) use ($app) {
        (new NotificationController($app))->read($id);
    });
    $router->post('/notifications/@id/supprimer', function ($id) use ($app) {
        (new NotificationController($app))->delete($id);
    });
    $router->post('/notifications/supprimer-tout', function () use ($app) {
        (new NotificationController($app))->deleteAll();
    });

    $router->get('/utilisateurs', function () use ($app) {
        (new UserController($app))->index();
    });
    $router->get('/utilisateurs/ajouter', function () use ($app) {
        (new UserController($app))->create();
    });
    $router->post('/utilisateurs/ajouter', function () use ($app) {
        (new UserController($app))->store();
    });
    $router->get('/utilisateurs/@id/modifier', function ($id) use ($app) {
        (new UserController($app))->edit($id);
    });
    $router->post('/utilisateurs/@id/modifier', function ($id) use ($app) {
        (new UserController($app))->update($id);
    });
    $router->post('/utilisateurs/@id/supprimer', function ($id) use ($app) {
        (new UserController($app))->delete($id);
    });

    $router->get('/eleves', function () use ($app) {
        (new StudentController($app))->index();
    });
    $router->get('/eleves/ajouter', function () use ($app) {
        (new StudentController($app))->create();
    });
    $router->post('/eleves/ajouter', function () use ($app) {
        (new StudentController($app))->store();
    });
    $router->get('/eleves/@id/modifier', function ($id) use ($app) {
        (new StudentController($app))->edit($id);
    });
    $router->post('/eleves/@id/modifier', function ($id) use ($app) {
        (new StudentController($app))->update($id);
    });
    $router->post('/eleves/@id/supprimer', function ($id) use ($app) {
        (new StudentController($app))->delete($id);
    });

    $router->get('/classes', function () use ($app) {
        (new ClasseController($app))->index();
    });
    $router->get('/classes/ajouter', function () use ($app) {
        (new ClasseController($app))->create();
    });
    $router->post('/classes/ajouter', function () use ($app) {
        (new ClasseController($app))->store();
    });
    $router->get('/classes/@id', function ($id) use ($app) {
        (new ClasseController($app))->show($id);
    });
    $router->get('/classes/@id/modifier', function ($id) use ($app) {
        (new ClasseController($app))->edit($id);
    });
    $router->post('/classes/@id/modifier', function ($id) use ($app) {
        (new ClasseController($app))->update($id);
    });
    $router->post('/classes/@id/supprimer', function ($id) use ($app) {
        (new ClasseController($app))->delete($id);
    });

    $router->get('/matieres', function () use ($app) {
        (new MatiereController($app))->index();
    });
    $router->get('/matieres/ajouter', function () use ($app) {
        (new MatiereController($app))->create();
    });
    $router->post('/matieres/ajouter', function () use ($app) {
        (new MatiereController($app))->store();
    });
    $router->get('/matieres/@id/modifier', function ($id) use ($app) {
        (new MatiereController($app))->edit($id);
    });
    $router->post('/matieres/@id/modifier', function ($id) use ($app) {
        (new MatiereController($app))->update($id);
    });
    $router->post('/matieres/@id/supprimer', function ($id) use ($app) {
        (new MatiereController($app))->delete($id);
    });
    $router->get('/matieres/@id', function ($id) use ($app) {
        (new MatiereController($app))->show($id);
    });

    $router->get('/notes/ajouter', function () use ($app) {
        (new NoteController($app))->create();
    });
    $router->post('/notes/ajouter', function () use ($app) {
        (new NoteController($app))->store();
    });
    $router->get('/notes/@id/modifier', function ($id) use ($app) {
        (new NoteController($app))->edit($id);
    });
    $router->post('/notes/@id/modifier', function ($id) use ($app) {
        (new NoteController($app))->update($id);
    });
    $router->post('/notes/@id/supprimer', function ($id) use ($app) {
        (new NoteController($app))->delete($id);
    });
    $router->get('/notes', function () use ($app) {
        (new NoteController($app))->index();
    });

    $router->get('/emploi-du-temps', function () use ($app) {
        (new EmploiDuTempsController($app))->index();
    });
    $router->get('/categories', function () use ($app) {
        (new CategorieController($app))->index();
    });
    $router->get('/categories/ajouter', function () use ($app) {
        (new CategorieController($app))->create();
    });
    $router->post('/categories/ajouter', function () use ($app) {
        (new CategorieController($app))->save();
    });
    $router->get('/categories/@id/modifier', function ($id) use ($app) {
        (new CategorieController($app))->edit($id);
    });
    $router->post('/categories/@id/modifier', function ($id) use ($app) {
        (new CategorieController($app))->save((int)$id);
    });
    $router->post('/categories/@id/supprimer', function ($id) use ($app) {
        (new CategorieController($app))->delete($id);
    });
    $router->get('/livres', function () use ($app) {
        (new ProduitController($app))->index();
    });
    $router->get('/livres/ajouter', function () use ($app) {
        (new ProduitController($app))->create();
    });
    $router->post('/livres/ajouter', function () use ($app) {
        (new ProduitController($app))->save();
    });
    $router->get('/livres/@id/modifier', function ($id) use ($app) {
        (new ProduitController($app))->edit($id);
    });
    $router->post('/livres/@id/modifier', function ($id) use ($app) {
        (new ProduitController($app))->save((int)$id);
    });
    $router->post('/livres/@id/supprimer', function ($id) use ($app) {
        (new ProduitController($app))->delete($id);
    });
    $router->get('/reservations/ajouter', function () use ($app) {
        (new ReservationController($app))->create();
    });
    $router->post('/reservations/ajouter', function () use ($app) {
        (new ReservationController($app))->store();
    });
    $router->get('/reservations/@id/confirmation', function ($id) use ($app) {
        (new ReservationController($app))->confirmation($id);
    });
    $router->get('/reservations/@id/modifier', function ($id) use ($app) {
        (new ReservationController($app))->edit($id);
    });
    $router->post('/reservations/@id/modifier', function ($id) use ($app) {
        (new ReservationController($app))->update($id);
    });
    $router->post('/reservations/@id/supprimer', function ($id) use ($app) {
        (new ReservationController($app))->delete($id);
    });
    $router->get('/gestion/reservations', function () use ($app) {
        (new ReservationController($app))->managerIndex();
    });
    $router->post('/gestion/reservations/@id/annuler', function ($id) use ($app) {
        (new ReservationController($app))->cancelByManager($id);
    });
    $router->post('/gestion/reservations/@id/retirer', function ($id) use ($app) {
        (new ReservationController($app))->markAsRetired($id);
    });
    $router->get('/emploi-du-temps/ajouter', function () use ($app) {
        (new EmploiDuTempsController($app))->create();
    });
    $router->post('/emploi-du-temps/ajouter', function () use ($app) {
        (new EmploiDuTempsController($app))->store();
    });
    $router->get('/emploi-du-temps/@id/modifier', function ($id) use ($app) {
        (new EmploiDuTempsController($app))->edit($id);
    });
    $router->post('/emploi-du-temps/@id/modifier', function ($id) use ($app) {
        (new EmploiDuTempsController($app))->update($id);
    });
    $router->post('/emploi-du-temps/@id/supprimer', function ($id) use ($app) {
        (new EmploiDuTempsController($app))->delete($id);
    });

    // ---------------------------------------------------------------
    // API JWT protégée
    // ---------------------------------------------------------------
    $router->post('/api/auth/login', function () use ($app) {
        (new ApiAuthController($app))->login();
    });
    $router->get('/api/auth/me', function () use ($app) {
        (new ApiAuthController($app))->me();
    });
    $router->post('/api/auth/logout', function () use ($app) {
        (new ApiAuthController($app))->logout();
    });

    // API de gestion scolaire (JWT requis)
    $router->get('/api/users', function () use ($app) {
        (new ApiSchoolController($app))->users();
    });
    $router->get('/api/students', function () use ($app) {
        (new ApiSchoolController($app))->students();
    });
    $router->get('/api/profils/@id', function ($id) use ($app) {
        (new ApiSchoolController($app))->showProfile($id);
    });
    $router->patch('/api/profils/@id', function ($id) use ($app) {
        (new ApiSchoolController($app))->updateProfile($id);
    });

    $router->get('/hello-world/@name', function ($name) {
        echo '<h1>Hello world! Oh hey ' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '!</h1>';
    });
}, [SecurityHeadersMiddleware::class]);

// Page affichée lorsqu'aucune route ne correspond à l'URL demandée.
$app->map('notFound', function () use ($app): void {
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (strpos($path, '/api/') === 0) {
        \app\api\Reponse::erreur('Route introuvable', 404);
        return;
    }
    (new SecurityHeadersMiddleware($app))->before([]);
    $app->response()->status(404);
    \app\Utils\View::render($app, 'Views/School/erreur', [
        'status' => 404,
        'message' => 'La page demandée est introuvable. Elle a peut-être été déplacée ou supprimée.',
    ]);
});
