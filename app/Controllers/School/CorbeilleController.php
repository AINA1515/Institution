<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\CorbeilleModel;
use app\Utils\Flash;
use app\Utils\FormSubmission;
use DomainException;
use PDOException;
use Throwable;

final class CorbeilleController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if (!$this->authorization()->isAdmin($user)) {
            $this->forbidden('La corbeille est réservée aux administrateurs.');
            return;
        }

        $this->render('corbeille', [
            'pagination' => $this->paginate((new CorbeilleModel($this->app->db()))->all()),
        ]);
    }

    public function restore(string $type, string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if (!$this->authorization()->isAdmin($user)) {
            $this->forbidden('La restauration depuis la corbeille est réservée aux administrateurs.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        try {
            $restored = (new CorbeilleModel($this->app->db()))->restore($type, (int) $id);
            Flash::set($restored ? 'success' : 'error', $restored
                ? 'Élément restauré.'
                : 'Cet élément n’est plus dans la corbeille.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        } catch (Throwable $e) {
            Flash::set('error', 'Impossible de restaurer cet élément.');
        }

        $this->app->redirect('/admin/corbeille');
    }

    public function deletePermanently(string $type, string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if (!$this->authorization()->isAdmin($user)) {
            $this->forbidden('La suppression définitive depuis la corbeille est réservée aux administrateurs.');
            return;
        }

        $data = $this->app->request()->data->getData();
        if (!FormSubmission::validate($data)) {
            Flash::set('error', 'Formulaire invalide ou expiré.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        try {
            $deleted = (new CorbeilleModel($this->app->db()))->deletePermanently($type, (int) $id);
            Flash::set($deleted ? 'success' : 'error', $deleted
                ? 'Élément supprimé définitivement.'
                : 'Cet élément n’est plus dans la corbeille.');
        } catch (DomainException $e) {
            Flash::set('error', $e->getMessage());
        } catch (PDOException $e) {
            Flash::set('error', 'Impossible de supprimer définitivement cet élément : des données liées le référencent encore.');
        } catch (Throwable $e) {
            Flash::set('error', 'Impossible de supprimer définitivement cet élément.');
        }

        $this->app->redirect('/admin/corbeille');
    }
}
