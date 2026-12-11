<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PreferenceModel;
use app\Utils\Flash;
use app\Utils\FormSubmission;

final class PreferenceController extends Controller
{
    public function edit(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $preferences = (new PreferenceModel($this->app->db()))->forPersonne((int) $user['id_personne']);
        $this->render('preferences', ['preferences' => $preferences]);
    }

    public function update(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $data = $this->app->request()->data->getData();
        if (FormSubmission::validate($data) === false) {
            Flash::set('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect('/preferences');
            return;
        }

        $langue = (string) ($data['langue'] ?? '');
        if (!in_array($langue, ['fr', 'en'], true)) {
            Flash::set('error', 'La langue choisie est invalide.');
            $this->app->redirect('/preferences');
            return;
        }

        (new PreferenceModel($this->app->db()))->save(
            (int) $user['id_personne'],
            $langue,
            isset($data['notifications_active']) && (string) $data['notifications_active'] === '1'
        );

        Flash::set('success', 'Préférences enregistrées.');
        $this->app->redirect('/preferences');
    }
}
