<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Services\Auth\AuthorizationService;

/**
 * Emploi du temps : tout pour l'admin, les cours du prof, ou les cours des
 * classes de l'élève connecté.
 */
final class EmploiDuTempsController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $auth = $this->authorization();
        if ($auth->can($user, AuthorizationService::VIEW_SCHEDULE) === false) {
            $this->forbidden('Cette page est réservée aux membres de l’établissement.');

            return;
        }

        $personneId = (int) ($user['id_personne'] ?? 0);
        $emploi = new EmploiDuTempsModel($this->app->db());

        if ($auth->isAdmin($user)) {
            $rows = $emploi->allWithDetails();
            $scope = 'Emploi du temps de toutes les classes.';
        } elseif ($auth->isProf($user)) {
            $rows = $emploi->forProf($personneId);
            $scope = 'Vos cours uniquement.';
        } else {
            $classes = new ClasseModel($this->app->db());
            $mesClasses = $classes->forPersonne($personneId);
            $rows = $emploi->forClasses(array_map(
                static fn (array $classe): int => (int) $classe['id_classe'],
                $mesClasses
            ));
            $scope = $mesClasses === []
                ? 'Vous n’êtes inscrit dans aucune classe.'
                : 'Emploi du temps de votre classe.';
        }

        $this->render('emploi_du_temps', [
            'schedule'   => $rows,
            'accessRole' => $auth->accessRole($user),
            'scope'      => $scope,
        ]);
    }
}
