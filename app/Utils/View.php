<?php

declare(strict_types=1);

namespace app\Utils;

use flight\Engine;

/**
 * Petit helper de rendu : injecte les messages flash, le jeton CSRF et
 * l'utilisateur connecté dans toutes les vues.
 */
final class View
{
    public static function render(Engine $app, string $view, array $data = []): void
    {
        $data['flash'] = Flash::pullAll();
        $data['csrfField'] = Csrf::field();
        $data['currentUser'] = null;
        $data['uiLanguage'] = 'fr';
        $data['notifications'] = [];
        $data['cspNonce'] = (string) $app->get('csp_nonce');

        try {
            $auth = $app->auth();
            if (is_object($auth) && method_exists($auth, 'user')) {
                $data['currentUser'] = $auth->user();
                if ($data['currentUser'] !== null) {
                    $data['uiLanguage'] = (new \app\Models\School\PreferenceModel($app->db()))
                        ->forPersonne((int) $data['currentUser']['id_personne'])['langue'];
                    $data['notifications'] = (new \app\Models\School\NotificationModel($app->db()))
                        ->unreadFor((int) $data['currentUser']['id_personne']);
                }
            }
        } catch (\Throwable $e) {
            // Si l'authentification échoue, on affiche simplement la page en anonyme.
        }

        $app->render($view, $data);
    }
}
