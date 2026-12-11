<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PersonneModel;
use app\Models\School\RoleModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use app\Utils\Validator;
use PDOException;

/** Gestion des comptes, réservée aux administrateurs. */
final class UserController extends Controller
{
    public function index(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $pagination = $this->paginate($this->personnes()->allPublicProfiles());
        $this->render('users', ['profiles' => $pagination['items'], 'pagination' => $pagination]);
    }

    public function create(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $this->render('user_form', ['mode' => 'create', 'roles' => $this->roles()->all(), 'profile' => []]);
    }

    public function store(): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!$this->validCsrf($data)) {
            $this->app->redirect('/utilisateurs/ajouter');
            return;
        }

        [$fields, $role, $password, $errors] = $this->validatedFields($data, true);
        if ($errors !== []) {
            $this->renderForm('create', $fields, $role, $errors);
            return;
        }

        try {
            $personId = $this->personnes()->create(
                $fields['email'], password_hash($password, PASSWORD_DEFAULT),
                $fields['nom'], $fields['prenom'], $role
            );
            $this->personnes()->updateProfile($personId, [
                'telephone' => $fields['telephone'], 'adresse' => $fields['adresse'],
            ]);
            $this->personnes()->markEmailVerified($personId);
        } catch (PDOException $e) {
            $this->renderForm('create', $fields, $role, ['email' => 'Cette adresse e-mail est déjà utilisée.']);
            return;
        }

        Flash::set('success', 'Utilisateur créé.');
        $this->app->redirect('/utilisateurs');
    }

    public function edit(string $id): void
    {
        if ($this->requireAdmin() === null) {
            return;
        }

        $profile = $this->personnes()->findPublicProfile((int) $id);
        if ($profile === null) {
            $this->notFound('Cet utilisateur n’existe pas.');
            return;
        }

        $this->render('user_form', ['mode' => 'edit', 'roles' => $this->roles()->all(), 'profile' => $profile]);
    }

    public function update(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $personId = (int) $id;
        $people = $this->personnes();
        $profile = $people->findPublicProfile($personId);
        if ($profile === null) {
            $this->notFound('Cet utilisateur n’existe pas.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!$this->validCsrf($data)) {
            $this->app->redirect('/utilisateurs/' . $personId . '/modifier');
            return;
        }

        [$fields, $role, $password, $errors] = $this->validatedFields($data, false);
        if ($errors !== [] || ($role !== 'admin' && in_array('admin', $profile['roles'], true)
                && $people->countWithRole('admin') <= 1)) {
            if ($errors === []) {
                $errors['role'] = 'Le dernier administrateur doit conserver son rôle.';
            }
            $fields['id_personne'] = $personId;
            $fields['roles'] = $profile['roles'];
            $this->renderForm('edit', $fields, $role, $errors);
            return;
        }

        $emailChangeRequested = false;
        if (strcasecmp((string) $fields['email'], (string) $profile['email']) !== 0) {
            $emailChange = $this->app->auth()->requestEmailChange(
                $personId,
                (string) $fields['email'],
                (string) ($this->app->request()->ip ?? ''),
                (string) ($this->app->request()->user_agent ?? '') ?: null
            );
            if (!$emailChange['success']) {
                $fields['id_personne'] = $personId;
                $fields['roles'] = $profile['roles'];
                $this->renderForm('edit', $fields, $role, $emailChange['errors'] ?? ['email' => $emailChange['message']]);
                return;
            }

            // The account keeps its current address until the user confirms the new one.
            $fields['email'] = (string) $profile['email'];
            $emailChangeRequested = true;
        }

        try {
            $updated = $people->updateAccount(
                $personId, $fields, $role,
                $password === '' ? null : password_hash($password, PASSWORD_DEFAULT)
            );
        } catch (PDOException $e) {
            $fields['id_personne'] = $personId;
            $this->renderForm('edit', $fields, $role, ['email' => 'Cette adresse e-mail est déjà utilisée.']);
            return;
        }

        if (!$updated) {
            $this->notFound('Cet utilisateur n’existe pas.');
            return;
        }

        $previousRoles = array_values(array_unique(array_map('strtolower', (array) ($profile['roles'] ?? []))));
        $newRoles = [strtolower($role)];
        sort($previousRoles);
        sort($newRoles);
        if ($previousRoles !== $newRoles) {
            $this->auditEvent($admin, 'role.changed', 'personne', $personId, [
                'roles_before' => (array) ($profile['roles'] ?? []),
                'roles_after' => [$role],
            ]);
        }

        Flash::set('success', $emailChangeRequested
            ? 'Utilisateur mis à jour. Un lien de confirmation a été envoyé à la nouvelle adresse ; l’ancienne reste active jusque-là.'
            : 'Utilisateur mis à jour.');
        $this->app->redirect('/utilisateurs');
    }

    public function delete(string $id): void
    {
        $admin = $this->requireAdmin();
        if ($admin === null) {
            return;
        }

        $personId = (int) $id;
        $people = $this->personnes();
        $profile = $people->findPublicProfile($personId);
        if ($profile === null) {
            $this->notFound('Cet utilisateur n’existe pas.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!$this->validCsrf($data)) {
            $this->app->redirect('/utilisateurs');
            return;
        }

        if ($personId === (int) ($admin['id_personne'] ?? 0)) {
            Flash::set('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif (in_array('admin', $profile['roles'], true) && $people->countWithRole('admin') <= 1) {
            Flash::set('error', 'Impossible de supprimer le dernier administrateur.');
        } elseif ($people->delete($personId)) {
            $this->auditEvent($admin, 'delete.logical', 'utilisateur', $personId, [
                'deletion_type' => 'logique',
                'email' => (string) ($profile['email'] ?? ''),
                'nom' => trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? '')),
                'roles' => (array) ($profile['roles'] ?? []),
            ]);
            Flash::set('success', 'Utilisateur déplacé dans la corbeille.');
        } else {
            Flash::set('error', 'La suppression a échoué.');
        }

        $this->app->redirect('/utilisateurs');
    }

    private function requireAdmin(): ?array
    {
        $user = $this->requireUser();
        if ($user === null) {
            return null;
        }

        if (!$this->authorization()->can($user, AuthorizationService::LIST_USERS)) {
            $this->forbidden('Cette action est réservée aux administrateurs.');
            return null;
        }

        return $user;
    }

    private function validCsrf(array $data): bool
    {
        if (FormSubmission::validate($data)) {
            return true;
        }
        Flash::set('error', 'Votre session a expiré. Merci de réessayer.');
        return false;
    }

    /** @return array{array<string,mixed>,string,string,list<string>} */
    private function validatedFields(array $data, bool $passwordRequired): array
    {
        $fields = [];
        foreach (['email', 'nom', 'prenom', 'telephone', 'adresse'] as $field) {
            $fields[$field] = isset($data[$field]) && is_scalar($data[$field]) ? trim((string) $data[$field]) : '';
        }
        $fields['email'] = Validator::normalizeEmail($fields['email']);
        $role = isset($data['role']) && is_scalar($data['role']) ? trim((string) $data['role']) : '';
        $password = isset($data['password']) && is_scalar($data['password']) ? (string) $data['password'] : '';
        $errors = [];

        if (!Validator::isValidEmail($fields['email'])) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }
        foreach (['nom' => 'nom', 'prenom' => 'prénom'] as $field => $label) {
            if ($fields[$field] === '' || mb_strlen($fields[$field]) > 255) {
                $errors[$field] = 'Le ' . $label . ' est obligatoire et doit contenir au plus 255 caractères.';
            }
        }
        foreach (['telephone', 'adresse'] as $field) {
            if (mb_strlen($fields[$field]) > 255) {
                $errors[$field] = 'Ce champ ne doit pas dépasser 255 caractères.';
            }
            $fields[$field] = $fields[$field] === '' ? null : $fields[$field];
        }
        if ($this->roles()->findByCode($role) === null) {
            $errors['role'] = 'Veuillez choisir un rôle valide.';
        }
        if ($passwordRequired || $password !== '') {
            foreach (Validator::passwordErrors($password) as $message) {
                $errors['password'] = isset($errors['password']) ? $errors['password'] . ' ' . $message : $message;
            }
        }

        return [$fields, $role, $password, $errors];
    }

    private function renderForm(string $mode, array $profile, string $selectedRole, array $errors): void
    {
        $this->render('user_form', [
            'mode' => $mode, 'profile' => $profile, 'roles' => $this->roles()->all(),
            'selectedRole' => $selectedRole, 'errors' => $errors,
        ]);
    }

    private function personnes(): PersonneModel
    {
        return new PersonneModel($this->app->db());
    }

    private function roles(): RoleModel
    {
        return new RoleModel($this->app->db());
    }
}
