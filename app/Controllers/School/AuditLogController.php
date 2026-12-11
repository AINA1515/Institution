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
        $filters = [
            'action' => mb_substr(trim((string) ($query['action'] ?? '')), 0, 100),
            'user' => mb_substr(trim((string) ($query['user'] ?? '')), 0, 100),
            'date_from' => trim((string) ($query['date_from'] ?? '')),
            'date_to' => trim((string) ($query['date_to'] ?? '')),
        ];
        $errors = [];

        foreach (['date_from' => 'date de début', 'date_to' => 'date de fin'] as $field => $label) {
            if ($filters[$field] !== '' && !$this->isValidDate($filters[$field])) {
                $errors[] = 'La ' . $label . ' est invalide.';
                $filters[$field] = '';
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $errors[] = 'La date de début doit précéder la date de fin.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $model = new AuditLogModel($this->app->db());
        $this->render('audit_log', [
            'pagination' => $model->paginate($page, 50, $filters),
            'filters' => $filters,
            'actions' => $model->actions(),
            'filterErrors' => $errors,
        ]);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
