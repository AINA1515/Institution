<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\Auth\AuditLogModel;

final class AuditLogController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if (!$this->authorization()->isAdmin($user)) {
            $this->forbidden('Le journal est réservé aux administrateurs.');
            return;
        }

        $query = $this->app->request()->query->getData();
        $page = max(1, (int) ($query['page'] ?? 1));

        $this->render('audit_log', [
            'pagination' => (new AuditLogModel($this->app->db()))->paginate($page),
        ]);
    }
}
