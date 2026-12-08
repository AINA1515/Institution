<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PersonneModel;
use app\Services\Auth\AuthorizationService;

/**
 * Liste des élèves, accessible aux professeurs et aux administrateurs.
 */
final class StudentController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_STUDENTS) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $personnes = new PersonneModel($this->app->db());

        $this->render('students', [
            'students' => $personnes->allPublicProfiles(AuthorizationService::ROLE_STUDENT),
        ]);
    }
}
