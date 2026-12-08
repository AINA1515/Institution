<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\MatiereModel;
use app\Models\School\NoteModel;
use app\Services\Auth\AuthorizationService;

/**
 * Notes : toutes pour l'admin, celles des matières du prof, ou uniquement
 * celles de l'élève connecté.
 */
final class NoteController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $auth = $this->authorization();
        if ($auth->can($user, AuthorizationService::VIEW_NOTES) === false) {
            $this->forbidden('Cette page est réservée aux membres de l’établissement.');

            return;
        }

        $personneId = (int) ($user['id_personne'] ?? 0);
        $notes = new NoteModel($this->app->db());
        $matieres = new MatiereModel($this->app->db());

        if ($auth->isAdmin($user)) {
            $rows = $notes->allWithDetails();
            $scope = 'Toutes les notes de l’établissement.';
            $canOpenProfiles = true;
        } elseif ($auth->isProf($user)) {
            $mesMatieres = $matieres->forPersonne($personneId);
            $matiereIds = array_map(
                static fn (array $matiere): int => (int) $matiere['id_matiere'],
                $mesMatieres
            );
            $rows = $notes->forSubjects($matiereIds);
            $scope = $mesMatieres === []
                ? 'Vous n’avez aucune matière affectée.'
                : 'Notes des matières que vous enseignez : ' . implode(', ', array_map(
                    static fn (array $matiere): string => (string) $matiere['nom'],
                    $mesMatieres
                )) . '.';
            $canOpenProfiles = true;
        } else {
            $rows = $notes->forPersonne($personneId);
            $scope = 'Vos notes uniquement.';
            $canOpenProfiles = false;
        }

        $average = null;
        if ($auth->isStudent($user) && $rows !== []) {
            $total = 0.0;
            foreach ($rows as $row) {
                $total += (float) $row['valeur'];
            }
            $average = $total / count($rows);
        }

        $this->render('notes', [
            'notes'           => $rows,
            'accessRole'      => $auth->accessRole($user),
            'scope'           => $scope,
            'average'         => $average,
            'canOpenProfiles' => $canOpenProfiles,
        ]);
    }
}
