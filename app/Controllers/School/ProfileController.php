<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\ClasseModel;
use app\Models\School\PersonneModel;
use app\Models\School\ReservationModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use app\Utils\Validator;

/**
 * Consultation et modification des profils.
 *
 * Un élève ne peut voir que son profil ; un professeur peut consulter la fiche
 * d'un élève ; un administrateur peut consulter et modifier tous les profils.
 */
final class ProfileController extends Controller
{
    public function showOwn(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $this->app->redirect('/profil/' . (int) $user['id_personne']);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $profile = $this->personnes()->findPublicProfile((int) $id);
        if ($profile === null) {
            $this->notFound('Ce profil n’existe pas.');

            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::VIEW_PROFILE, $profile) === false) {
            $this->forbidden('Vous ne pouvez consulter que votre propre profil (ou un élève si vous êtes professeur).');

            return;
        }

        $classes = new ClasseModel($this->app->db());

        $this->render('profile', [
            'user'       => $user,
            'profile'    => $profile,
            'accessRole' => $this->authorization()->accessRole($user),
            'canEdit'    => $this->authorization()->can($user, AuthorizationService::UPDATE_PROFILE, $profile),
            'classes'    => $classes->forPersonne((int) $profile['id_personne']),
            'reservations' => (new ReservationModel($this->app->db()))->forPersonne((int) $profile['id_personne']),
        ]);
    }

    public function edit(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $profile = $this->personnes()->findPublicProfile((int) $id);
        if ($profile === null) {
            $this->notFound('Ce profil n’existe pas.');

            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::UPDATE_PROFILE, $profile) === false) {
            $this->forbidden('Vous ne pouvez modifier que votre propre profil.');

            return;
        }

        $this->render('edit_profile', [
            'profile' => $profile,
            'pendingEmail' => (int) ($user['id_personne'] ?? 0) === (int) $id
                ? $this->personnes()->pendingEmailFor((int) $id)
                : null,
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $personneId = (int) $id;
        $profile = $this->personnes()->findPublicProfile($personneId);
        if ($profile === null) {
            $this->notFound('Ce profil n’existe pas.');

            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::UPDATE_PROFILE, $profile) === false) {
            $this->forbidden('Vous ne pouvez modifier que votre propre profil.');

            return;
        }

        $data = $this->app->request()->data->getData();
        if (FormSubmission::validate($data) === false) {
            Flash::set('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect('/profil/' . $personneId . '/modifier');

            return;
        }

        // Seuls ces champs sont lus : un rôle, un e-mail ou un mot de passe
        // envoyé par le client est ignoré.
        $this->personnes()->updateProfile($personneId, $this->profileFields($data));

        Flash::set('success', 'Profil mis à jour.');
        $this->app->redirect('/profil/' . $personneId);
    }

    public function requestEmailChange(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $personneId = (int) $id;
        if ($personneId !== (int) ($user['id_personne'] ?? 0)) {
            $this->forbidden('Vous ne pouvez demander un changement d’adresse que pour votre propre compte.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (FormSubmission::validate($data) === false) {
            Flash::set('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect('/profil/' . $personneId . '/modifier');
            return;
        }

        $request = $this->app->auth()->requestEmailChange(
            $personneId,
            (string) ($data['email'] ?? ''),
            (string) ($this->app->request()->ip ?? ''),
            (string) ($this->app->request()->user_agent ?? '') ?: null
        );

        Flash::set($request['success'] ? 'success' : 'error', $request['message']);
        $this->app->redirect('/profil/' . $personneId . '/modifier');
    }

    public function password(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) return;
        $profile = $this->personnes()->findPublicProfile((int) $id);
        if ($profile === null || !$this->authorization()->can($user, AuthorizationService::UPDATE_PROFILE, $profile)) {
            $this->forbidden('Vous ne pouvez modifier que votre propre mot de passe.');
            return;
        }
        $this->render('change_password', ['personId' => (int) $id]);
    }

    public function updatePassword(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) return;
        $personId = (int) $id;
        $profile = $this->personnes()->findPublicProfile($personId);
        if ($profile === null || !$this->authorization()->can($user, AuthorizationService::UPDATE_PROFILE, $profile)) {
            $this->forbidden('Vous ne pouvez modifier que votre propre mot de passe.');
            return;
        }
        $data = $this->app->request()->data->getData();
        if (FormSubmission::validate($data) === false) {
            Flash::set('error', 'Votre session a expiré.');
            $this->app->redirect('/profil/' . $personId . '/mot-de-passe');
            return;
        }
        $new = (string) ($data['new_password'] ?? '');
        $confirm = (string) ($data['new_password_confirm'] ?? '');
        $errors = Validator::passwordErrors($new);
        if ($new !== $confirm) $errors[] = 'Les nouveaux mots de passe ne correspondent pas.';
        if ($errors !== []) {
            $this->render('change_password', ['personId' => $personId, 'errors' => $errors]);
            return;
        }
        if (!$this->personnes()->changePassword($personId, (string) ($data['current_password'] ?? ''), $new)) {
            $this->render('change_password', ['personId' => $personId, 'errors' => ['L’ancien mot de passe est incorrect.']]);
            return;
        }
        Flash::set('success', 'Mot de passe modifié avec succès.');
        $this->app->redirect('/profil/' . $personId);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,string|null>
     */
    private function profileFields(array $data): array
    {
        $fields = [];

        foreach (['nom', 'prenom', 'telephone', 'adresse'] as $field) {
            $value = isset($data[$field]) && is_scalar($data[$field])
                ? trim((string) $data[$field])
                : '';

            $fields[$field] = $value === '' ? null : substr($value, 0, 255);
        }

        return $fields;
    }

    private function personnes(): PersonneModel
    {
        return new PersonneModel($this->app->db());
    }
}
