<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Models\School\MatiereModel;
use app\Models\School\NoteModel;
use app\Models\School\PersonneModel;

/**
 * Tableau de bord : point d'entrée de l'application, avec des liens adaptés
 * au rôle de l'utilisateur.
 */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $auth = $this->authorization();
        $personneId = (int) ($user['id_personne'] ?? 0);
        $personnes = new PersonneModel($this->app->db());
        $classes = new ClasseModel($this->app->db());
        $matieres = new MatiereModel($this->app->db());
        $notes = new NoteModel($this->app->db());
        $emploi = new EmploiDuTempsModel($this->app->db());

        if ($auth->isAdmin($user)) {
            $stats = [
                'Utilisateurs' => count($personnes->allPublicProfiles()),
                'Élèves'       => count($personnes->allPublicProfiles('eleve')),
                'Classes'      => count($classes->allWithDetails()),
                'Matières'     => count($matieres->allWithDetails()),
            ];
        } elseif ($auth->isProf($user)) {
            $stats = [
                'Élèves'        => count($personnes->allPublicProfiles('eleve')),
                'Mes matières'  => count($matieres->forPersonne($personneId)),
                'Mes cours'     => count($emploi->forProf($personneId)),
            ];
        } else {
            $mesClasses = $classes->forPersonne($personneId);
            $mesNotes = $notes->forPersonne($personneId);
            $mesCours = $emploi->forClasses(array_map(
                static fn (array $classe): int => (int) $classe['id_classe'],
                $mesClasses
            ));

            $stats = [
                'Mes notes'   => count($mesNotes),
                'Mes classes' => count($mesClasses),
                'Mes cours'   => count($mesCours),
            ];
        }

        $this->render('dashboard', [
            'user'       => $user,
            'accessRole' => $auth->accessRole($user),
            'stats'      => $stats,
        ]);
    }
}
