<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Services\Auth\AuthorizationService;

/**
 * Liste et détail des classes, réservés aux professeurs et administrateurs.
 */
final class ClasseController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_CLASSES) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $classes = new ClasseModel($this->app->db());

        $this->render('classes', ['classes' => $classes->allWithDetails()]);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_CLASSES) === false) {
            $this->forbidden('Cette page est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $classeId = (int) $id;
        $classes = new ClasseModel($this->app->db());
        $classe = $classes->findWithDetails($classeId);
        if ($classe === null) {
            $this->notFound('Cette classe n’existe pas.');

            return;
        }

        $emploi = new EmploiDuTempsModel($this->app->db());

        $this->render('classe', [
            'classe'   => $classe,
            'students' => $classes->students($classeId),
            'subjects' => $classes->subjects($classeId),
            'schedule' => $emploi->forClasses([$classeId]),
        ]);
    }
}
