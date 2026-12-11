<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\Auth\AuditLogModel;
use app\Services\Auth\AuthorizationService;
use app\Utils\Flash;
use app\Utils\View;
use flight\Engine;

/**
 * Base commune aux pages web de l'application scolaire.
 *
 * Chaque page commence par requireUser(), puis vérifie explicitement le droit
 * nécessaire côté serveur. Les liens masqués dans la navigation ne suffisent
 * jamais à protéger une page.
 */
abstract class Controller
{
    protected function paginate(array $items): array
    {
        $page = max(1, (int) (($this->app->request()->query->getData()['page'] ?? 1)));
        $perPage = 7;
        $total = count($items);
        return [
            'items' => array_slice($items, ($page - 1) * $perPage, $perPage),
            'page' => $page, 'pages' => max(1, (int) ceil($total / $perPage)), 'total' => $total,
        ];
    }
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function requireUser(): ?array
    {
        $user = $this->app->auth()->user();

        if ($user === null) {
            Flash::set('error', 'Veuillez vous connecter pour accéder à cette page.');
            $this->app->redirect('/connexion');

            return null;
        }

        return $user;
    }

    protected function authorization(): AuthorizationService
    {
        return $this->app->authorization();
    }

    protected function render(string $view, array $data = []): void
    {
        View::render($this->app, 'Views/School/' . $view, $data);
    }

    /** @param array<string,mixed> $actor @param array<string,mixed>|null $details */
    protected function auditEvent(
        array $actor,
        string $action,
        string $entityType,
        int|string $entityId,
        ?array $details = null
    ): void {
        $request = $this->app->request();
        (new AuditLogModel($this->app->db()))->record(
            $action,
            isset($actor['id_personne']) ? (int) $actor['id_personne'] : null,
            $entityType,
            (string) $entityId,
            $details,
            (string) ($request->ip ?? '') ?: null,
            (string) ($request->user_agent ?? '') ?: null
        );
    }

    protected function renderError(int $status, string $message): void
    {
        $this->app->response()->status($status);
        $this->render('erreur', [
            'status'  => $status,
            'message' => $message,
        ]);
    }

    protected function forbidden(string $message): void
    {
        $this->renderError(403, $message);
    }

    protected function notFound(string $message): void
    {
        $this->renderError(404, $message);
    }
}
