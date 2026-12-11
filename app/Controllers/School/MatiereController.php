<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\MatiereModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use PDOException;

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

        $pagination = $this->paginate($matieres->allWithDetails());
        $this->render('matieres', ['matieres' => $pagination['items'], 'pagination' => $pagination]);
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

    public function create(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }
        $this->renderForm([], false);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(string $id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $matiere = (new MatiereModel($this->app->db()))->find((int) $id);
        if ($matiere === null) {
            $this->notFound('Cette matière n’existe pas.');
            return;
        }
        $this->renderForm($matiere, true);
    }

    public function update(string $id): void
    {
        $this->save((int) $id);
    }

    public function delete(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $matiereId = (int) $id;
        $model = new MatiereModel($this->app->db());
        if ($model->find($matiereId) === null) {
            $this->notFound('Cette matière n’existe pas.');
            return;
        }
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/matieres');
            return;
        }

        try {
            if ($model->delete($matiereId)) {
                $this->auditEvent($admin, 'delete.definitive', 'matiere', $matiereId, [
                    'deletion_type' => 'definitive',
                    'code' => (string) ($matiere['code'] ?? ''),
                    'nom' => (string) ($matiere['nom'] ?? ''),
                    'cascade' => 'notes, affectations et cours liés',
                ]);
                Flash::set('success', 'Matière supprimée ainsi que ses notes, affectations et cours liés.');
            } else {
                Flash::set('error', 'La suppression de la matière a échoué.');
            }
        } catch (PDOException $e) {
            Flash::set('error', 'La matière n’a pas pu être supprimée.');
        }
        $this->app->redirect('/matieres');
    }

    private function save(?int $id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $back = $id === null ? '/matieres/ajouter' : '/matieres/' . $id . '/modifier';
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect($back);
            return;
        }

        $input = [
            'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
            'nom' => trim((string) ($data['nom'] ?? '')),
            'coefficient' => trim((string) ($data['coefficient'] ?? '')),
            'volume_horaire' => trim((string) ($data['volume_horaire'] ?? '')),
        ];
        $errors = [];
        if ($input['code'] === '' || mb_strlen($input['code']) > 50) {
            $errors['code'] = 'Le code est obligatoire et doit contenir au plus 50 caractères.';
        }
        if ($input['nom'] === '' || mb_strlen($input['nom']) > 255) {
            $errors['nom'] = 'Le nom est obligatoire et doit contenir au plus 255 caractères.';
        }
        $coefficient = filter_var($input['coefficient'], FILTER_VALIDATE_FLOAT);
        if ($coefficient === false || !is_finite((float) $coefficient) || $coefficient <= 0) {
            $errors['coefficient'] = 'Le coefficient doit être un nombre supérieur à zéro.';
        }
        $volume = filter_var($input['volume_horaire'], FILTER_VALIDATE_INT);
        if ($volume === false || $volume < 0) {
            $errors['volume_horaire'] = 'Le volume horaire doit être un nombre entier positif ou nul.';
        }

        if ($errors !== []) {
            $this->renderForm($input, $id !== null, $errors, $id);
            return;
        }

        $fields = [
            'code' => $input['code'], 'nom' => $input['nom'],
            'coefficient' => (float) $coefficient, 'volume_horaire' => (int) $volume,
        ];
        try {
            $model = new MatiereModel($this->app->db());
            if ($id === null) {
                $model->create($fields);
            } elseif (!$model->update($id, $fields)) {
                $this->notFound('Cette matière n’existe pas.');
                return;
            }
            Flash::set('success', $id === null ? 'Matière ajoutée.' : 'Matière modifiée.');
            $this->app->redirect('/matieres');
        } catch (PDOException $e) {
            $this->renderForm($input, $id !== null, ['code' => 'Ce code de matière est déjà utilisé.'], $id);
        }
    }

    private function renderForm(array $matiere, bool $edit, array $errors = [], ?int $id = null): void
    {
        if ($id !== null) {
            $matiere['id_matiere'] = $id;
        }
        $this->render('matiere_form', ['matiere' => $matiere, 'edit' => $edit, 'errors' => $errors]);
    }

    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !$this->authorization()->isAdmin($user)) {
            $this->forbidden('Cette action est réservée aux administrateurs.');
            return null;
        }
        return $user;
    }
}
