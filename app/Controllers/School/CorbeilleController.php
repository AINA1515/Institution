<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\CorbeilleModel;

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
}
