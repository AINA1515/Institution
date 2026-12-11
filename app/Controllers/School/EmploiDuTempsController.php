<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\EmploiDuTempsModel;
use app\Services\Auth\AuthorizationService;
use app\Models\School\MatiereModel;
use app\Models\School\PersonneModel;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use PDOException;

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
        $classes = [];
        $selectedClassId = 0;

        if ($auth->isAdmin($user)) {
            $classeModel = new ClasseModel($this->app->db());
            $classes = $classeModel->allWithDetails();
            $query = $this->app->request()->query->getData();
            $selectedClassId = (int) ($query['classe'] ?? 0);
            if ($selectedClassId <= 0 && $classes !== []) {
                $selectedClassId = (int) $classes[0]['id_classe'];
            }
            $rows = $selectedClassId > 0 ? $emploi->forClasses([$selectedClassId]) : [];
            $selectedClass = $classeModel->findWithDetails($selectedClassId);
            $scope = $selectedClass === null
                ? 'Aucune classe disponible.'
                : 'Emploi du temps de la classe ' . $selectedClass['nom_classe'] . ' (' . $selectedClass['annee_scolaire'] . ').';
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

        $pagination = $this->paginate($rows);
        $this->render('emploi_du_temps', [
            'schedule'   => $pagination['items'], 'pagination' => $pagination,
            'accessRole' => $auth->accessRole($user),
            'scope'      => $scope,
            'isAdmin'    => $auth->isAdmin($user),
            'classes'    => $classes,
            'selectedClassId' => $selectedClassId,
        ]);
    }

    public function create(): void
    {
        $query = $this->app->request()->query->getData();
        $lesson = [];
        $classId = (int) ($query['classe'] ?? 0);
        if ($classId > 0) {
            $class = (new ClasseModel($this->app->db()))->findWithDetails($classId);
            if ($class !== null) {
                $lesson = ['id_classe' => $classId, 'annee_scolaire' => $class['annee_scolaire']];
            }
        }
        $this->form($lesson, false);
    }
    public function store(): void { $this->save(null); }
    public function edit(string $id): void
    {
        if ($this->requireAdmin() === null) return;
        $lesson = (new EmploiDuTempsModel($this->app->db()))->find((int) $id);
        if ($lesson === null) { $this->notFound('Ce créneau n’existe pas.'); return; }
        $this->form($lesson, true);
    }
    public function update(string $id): void { $this->save((int) $id); }
    public function delete(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) return;
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) { Flash::set('error', 'Formulaire invalide ou expiré.'); $this->app->redirect('/emploi-du-temps'); return; }
        $model = new EmploiDuTempsModel($this->app->db());
        $lessonId = (int) $id;
        $lesson = $model->find($lessonId);
        $deleted = $model->delete($lessonId);
        if ($deleted) {
            $this->auditEvent($admin, 'delete.definitive', 'emploi_du_temps', $lessonId, [
                'deletion_type' => 'definitive',
                'id_classe' => (int) ($lesson['id_classe'] ?? 0),
                'id_matiere' => (int) ($lesson['id_matiere'] ?? 0),
                'id_prof' => (int) ($lesson['id_prof'] ?? 0),
                'jour' => (string) ($lesson['jour'] ?? ''),
                'heure_debut' => (string) ($lesson['heure_debut'] ?? ''),
            ]);
        }
        Flash::set($deleted ? 'success' : 'error', $deleted ? 'Créneau supprimé.' : 'Ce créneau n’existe pas.');
        $this->app->redirect('/emploi-du-temps');
    }
    private function form(?array $lesson, bool $edit, array $errors = []): void
    {
        if ($this->requireAdmin() === null) return;
        $db = $this->app->db();
        $this->render('emploi_du_temps_form', [
            'lesson' => $lesson ?? [], 'edit' => $edit,
            'errors' => $errors,
            'classes' => (new ClasseModel($db))->allWithDetails(),
            'subjects' => (new MatiereModel($db))->allWithDetails(),
            'teachers' => (new PersonneModel($db))->allPublicProfiles(AuthorizationService::ROLE_PROF),
        ]);
    }
    private function save(?int $id): void
    {
        if ($this->requireAdmin() === null) return;
        $data = $this->app->request()->data->getData();
        $back = $id ? '/emploi-du-temps/' . $id . '/modifier' : '/emploi-du-temps/ajouter';
        if (!FormSubmission::validate($data)) { Flash::set('error', 'Formulaire invalide ou expiré.'); $this->app->redirect($back); return; }
        $errors = [];
        foreach (['id_classe','id_matiere','id_prof','jour','heure_debut','heure_fin'] as $field) if (trim((string) ($data[$field] ?? '')) === '') $errors[$field] = 'Ce champ est obligatoire.';
        if (empty($data['annee_scolaire'])) {
            $class = (new ClasseModel($this->app->db()))->findWithDetails((int) ($data['id_classe'] ?? 0));
            $data['annee_scolaire'] = $class['annee_scolaire'] ?? '';
        }
        if ($data['annee_scolaire'] === '') $errors['id_classe'] = 'La classe sélectionnée est invalide.';
        if ((string) ($data['heure_fin'] ?? '') <= (string) ($data['heure_debut'] ?? '')) $errors['heure_fin'] = 'L’heure de fin doit être postérieure à l’heure de début.';
        if ($errors !== []) { $data['id_emploi'] = $id ?? 0; $this->form($data, $id !== null, $errors); return; }
        try { $model = new EmploiDuTempsModel($this->app->db()); if ($id === null) $model->create($data); else $model->update($id, $data); Flash::set('success', $id === null ? 'Créneau ajouté.' : 'Créneau modifié.'); $this->app->redirect('/emploi-du-temps'); }
        catch (PDOException $e) { $data['id_emploi'] = $id ?? 0; $this->form($data, $id !== null, ['heure_debut' => 'Ce créneau est en conflit avec un autre cours de la classe ou du professeur.']); }
    }
    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !$this->authorization()->isAdmin($user)) { $this->forbidden('Cette action est réservée aux administrateurs.'); return null; }
        return $user;
    }
}
