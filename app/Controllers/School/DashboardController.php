<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Models\School\MatiereModel;
use app\Models\School\NoteModel;
use app\Models\School\PersonneModel;
use app\Models\School\ProduitModel;
use app\Models\School\ReservationModel;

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
        $lowStockBooks = [];
        $overdueReservations = [];
        $lowStockThreshold = 5;
        $config = (array) $this->app->get('config');
        if (isset($config['app']['low_stock_threshold'])) {
            $lowStockThreshold = max(0, (int) $config['app']['low_stock_threshold']);
        }
        $query = $this->app->request()->query->getData();
        if (isset($query['stock_threshold']) && is_scalar($query['stock_threshold'])) {
            $lowStockThreshold = max(0, min(999999, (int) $query['stock_threshold']));
        }

        if ($auth->isAdmin($user)) {
            $lowStockBooks = (new ProduitModel($this->app->db()))->lowStock($lowStockThreshold);
            $overdueReservations = (new ReservationModel($this->app->db()))->overdue();
            $stats = [
                'Utilisateurs' => $personnes->countAll(),
                'Élèves'       => $personnes->countWithRole('eleve'),
                'Classes'      => $classes->countAll(),
                'Matières'     => $matieres->countAll(),
            ];
        } elseif ($auth->isProf($user)) {
            $stats = [
                'Élèves'        => $personnes->countWithRole('eleve'),
                'Mes matières'  => $matieres->countForPersonne($personneId),
                'Mes cours'     => $emploi->countForProf($personneId),
            ];
        } else {
            $mesClasses = $classes->forPersonne($personneId);
            $classeIds = array_map(
                static fn (array $classe): int => (int) $classe['id_classe'],
                $mesClasses
            );

            $stats = [
                'Mes notes'   => $notes->countForPersonne($personneId),
                'Mes classes' => $classes->countForPersonne($personneId),
                'Mes cours'   => $emploi->countForClasses($classeIds),
            ];
        }

        $this->render('dashboard', [
            'user'       => $user,
            'accessRole' => $auth->accessRole($user),
            'stats'      => $stats,
            'lowStockBooks' => $lowStockBooks,
            'lowStockThreshold' => $lowStockThreshold,
            'overdueReservations' => $overdueReservations,
        ]);
    }
}
