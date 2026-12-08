<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PersonneModel;
use app\Services\Auth\AuthorizationService;

/**
 * Annuaire des utilisateurs, réservé aux administrateurs.
 */
final class UserController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_USERS) === false) {
            $this->forbidden('Cette page est réservée aux administrateurs.');

            return;
        }

        $personnes = new PersonneModel($this->app->db());

        $this->render('users', [
            'profiles' => $personnes->allPublicProfiles(),
        ]);
    }
}
