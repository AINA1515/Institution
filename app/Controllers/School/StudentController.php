<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PersonneModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use PDOException;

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

        $pagination = $this->paginate($personnes->allPublicProfiles(AuthorizationService::ROLE_STUDENT));
        $this->render('students', ['students' => $pagination['items'], 'pagination' => $pagination]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function edit(string $id): void
    {
        $user = $this->requireAdmin(); if ($user === null) return;
        $student = (new PersonneModel($this->app->db()))->findPublicProfile((int) $id);
        if ($student === null || !in_array(AuthorizationService::ROLE_STUDENT, (array) $student['roles'], true)) { $this->notFound('Cet élève n’existe pas.'); return; }
        $this->form($student);
    }

    public function update(string $id): void
    {
        $this->save((int) $id);
    }

    public function delete(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) return;
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/eleves');
            return;
        }

        $people = new PersonneModel($this->app->db());
        $personId = (int) $id;
        $student = $people->findById($personId);
        $deleted = $people->deleteStudent($personId);
        if ($deleted) {
            $this->auditEvent($admin, 'delete.definitive', 'eleve', $personId, [
                'deletion_type' => 'definitive',
                'email' => (string) ($student['email'] ?? ''),
                'nom' => trim((string) ($student['prenom'] ?? '') . ' ' . (string) ($student['nom'] ?? '')),
            ]);
        }
        Flash::set($deleted ? 'success' : 'error', $deleted ? 'Élève supprimé ainsi que ses données liées.' : 'Cet élève n’existe pas.');
        $this->app->redirect('/eleves');
    }

    private function form(?array $student): void
    {
        if ($this->requireAdmin() === null) return;
        $this->render('student_form', ['student' => $student ?? [], 'edit' => $student !== null, 'errors' => []]);
    }

    private function save(?int $id): void
    {
        if ($this->requireAdmin() === null) return;
        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) { Flash::set('error', 'Formulaire invalide ou expiré.'); $this->app->redirect($id ? '/eleves/' . $id . '/modifier' : '/eleves/ajouter'); return; }
        $fields = [];
        foreach (['email', 'nom', 'prenom', 'matricule', 'date_naissance', 'sexe', 'telephone', 'adresse'] as $field) {
            $fields[$field] = isset($data[$field]) && is_scalar($data[$field]) ? trim((string) $data[$field]) : '';
        }
        $fields['password'] = (string) ($data['password'] ?? '');
        $errors = [];
        foreach (['email' => 'e-mail', 'nom' => 'nom', 'prenom' => 'prénom'] as $field => $label) {
            if ($fields[$field] === '') $errors[$field] = 'Le champ ' . $label . ' est obligatoire.';
        }
        if ($fields['email'] !== '' && filter_var($fields['email'], FILTER_VALIDATE_EMAIL) === false) $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        if ($id === null && strlen($fields['password']) < 8) $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        if ($errors !== []) { $fields['id_personne'] = $id ?? 0; $this->render('student_form', ['student' => $fields, 'edit' => $id !== null, 'errors' => $errors]); return; }

        $emailChangeRequested = false;
        $model = new PersonneModel($this->app->db());
        if ($id !== null) {
            $existing = $model->findById($id);
            if ($existing === null) { $this->notFound('Cet élève n’existe pas.'); return; }

            if (strcasecmp($fields['email'], (string) $existing['email']) !== 0) {
                $emailChange = $this->app->auth()->requestEmailChange(
                    $id,
                    $fields['email'],
                    (string) ($this->app->request()->ip ?? ''),
                    (string) ($this->app->request()->user_agent ?? '') ?: null
                );
                if (!$emailChange['success']) {
                    $fields['id_personne'] = $id;
                    $this->render('student_form', ['student' => $fields, 'edit' => true, 'errors' => $emailChange['errors'] ?? ['email' => $emailChange['message']]]);
                    return;
                }

                $data['email'] = (string) $existing['email'];
                $emailChangeRequested = true;
            }
        }

        try {
            if ($id === null) $model->createStudent($data); else $model->updateStudent($id, $data);
            $message = $id === null ? 'Élève ajouté.' : 'Élève modifié.';
            if ($emailChangeRequested) $message .= ' Un lien de confirmation a été envoyé à la nouvelle adresse ; l’ancienne reste active jusque-là.';
            Flash::set('success', $message); $this->app->redirect('/eleves');
        } catch (PDOException $e) { $fields['id_personne'] = $id ?? 0; $this->render('student_form', ['student' => $fields, 'edit' => $id !== null, 'errors' => ['email' => 'Cet e-mail est déjà utilisé.', 'matricule' => 'Ce matricule est déjà utilisé.']]); }
    }

    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !$this->authorization()->isAdmin($user)) { $this->forbidden('Cette action est réservée aux administrateurs.'); return null; }
        return $user;
    }
}
