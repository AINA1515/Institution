<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\NotificationModel;
use app\Utils\FormSubmission;

final class NotificationController extends Controller
{
    public function read(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) return;
        if (!FormSubmission::validate($this->app->request()->data->getData())) {
            $this->app->redirect('/tableau-de-bord');
            return;
        }
        (new NotificationModel($this->app->db()))->markRead((int) $user['id_personne'], (int) $id);
        $redirect = (string) ($this->app->request()->data->getData()['redirect'] ?? '/tableau-de-bord');
        $this->app->redirect(str_starts_with($redirect, '/') ? $redirect : '/tableau-de-bord');
    }

    public function delete(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) return;
        if (FormSubmission::validate($this->app->request()->data->getData())) {
            (new NotificationModel($this->app->db()))->delete((int) $user['id_personne'], (int) $id);
        }
        $this->app->redirect('/tableau-de-bord');
    }

    public function deleteAll(): void
    {
        $user = $this->requireUser();
        if ($user === null) return;
        if (FormSubmission::validate($this->app->request()->data->getData())) {
            (new NotificationModel($this->app->db()))->deleteAll((int) $user['id_personne']);
        }
        $this->app->redirect('/tableau-de-bord');
    }
}
