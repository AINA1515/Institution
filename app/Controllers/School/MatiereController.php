<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\MatiereModel;
use app\Services\Auth\AuthorizationService;

/**
 * Liste et détail des matières, réservés aux professeurs et administrateurs.
 */
final class MatiereController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_SUBJECTS) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $matieres = new MatiereModel($this->app->db());

        $this->render('matieres', ['matieres' => $matieres->allWithDetails()]);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_SUBJECTS) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $matiereId = (int) $id;
        $matieres = new MatiereModel($this->app->db());
        $matiere = $matieres->find($matiereId);
        if ($matiere === null) {
            $this->notFound('Cette matière n’existe pas.');

            return;
        }

        $this->render('matiere', [
            'matiere'  => $matiere,
            'teachers' => $matieres->teachers($matiereId),
            'classes'  => $matieres->classes($matiereId),
        ]);
    }
}
