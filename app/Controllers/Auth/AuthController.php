<?php

declare(strict_types=1);

namespace app\Controllers\Auth;

use app\Services\Auth\AuthService;
use app\Utils\FormSubmission;
use app\Utils\Flash;
use app\Utils\View;
use flight\Engine;

/**
 * Parcours web : inscription, connexion, déconnexion, vérification d'e-mail,
 * mot de passe oublié et réinitialisation.
 */
class AuthController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function showRegister(): void
    {
        if ($this->auth()->user() !== null) {
            $this->app->redirect('/tableau-de-bord');

            return;
        }

        View::render($this->app, 'Views/Auth/register', ['old' => []]);
    }

    public function register(): void
    {
        $data = $this->requestData();

        if ($this->validateCsrf($data, '/inscription') === false) {
            return;
        }

        $result = $this->auth()->register(
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            isset($data['nom']) ? (string) $data['nom'] : null,
            $this->clientIp(),
            $this->userAgent()
        );

        if ($result['success']) {
            Flash::set('success', $result['message']);
            $this->app->redirect('/connexion');

            return;
        }

        if (strpos($result['message'], 'Trop de') === 0) {
            $this->app->response()->status(429);
        }

        View::render($this->app, 'Views/Auth/register', [
            'error'  => $result['message'],
            'errors' => $result['errors'] ?? [],
            'old'    => [
                'email' => (string) ($data['email'] ?? ''),
                'nom'   => (string) ($data['nom'] ?? ''),
            ],
        ]);
    }

    public function showLogin(): void
    {
        if ($this->auth()->user() !== null) {
            $this->app->redirect('/tableau-de-bord');

            return;
        }

        View::render($this->app, 'Views/Auth/login', ['old' => []]);
    }

    public function login(): void
    {
        $data = $this->requestData();

        if ($this->validateCsrf($data, '/connexion') === false) {
            return;
        }

        $result = $this->auth()->login(
            (string) ($data['email'] ?? ''),
            (string) ($data['password'] ?? ''),
            $this->clientIp(),
            $this->userAgent()
        );

        if ($result['success']) {
            Flash::set('success', 'Connexion réussie.');
            $this->app->redirect('/tableau-de-bord');

            return;
        }

        if (empty($result['rate_limited']) === false) {
            $this->app->response()->status(429);
        }

        View::render($this->app, 'Views/Auth/login', [
            'error'      => $result['message'],
            'unverified' => empty($result['unverified']) === false,
            'old'        => ['email' => (string) ($data['email'] ?? '')],
        ]);
    }

    public function logout(): void
    {
        $data = $this->requestData();

        if ($this->validateCsrf($data, '/tableau-de-bord') === false) {
            return;
        }

        $this->auth()->logout();
        Flash::set('success', 'Vous êtes maintenant déconnecté.');
        $this->app->redirect('/connexion');
    }

    public function showForgotPassword(): void
    {
        View::render($this->app, 'Views/Auth/forgot_password', ['old' => []]);
    }

    public function sendPasswordReset(): void
    {
        $data = $this->requestData();

        if ($this->validateCsrf($data, '/mot-de-passe-oublie') === false) {
            return;
        }

        $result = $this->auth()->requestPasswordReset(
            (string) ($data['email'] ?? ''),
            $this->clientIp(),
            $this->userAgent()
        );

        // Réponse volontairement générique : on ne révèle pas si l'adresse existe.
        $message = $result['message'];
        $config = (array) $this->app->get('config');
        if (($config['mail']['transport'] ?? 'log') === 'log') {
            $message .= ' En développement, consultez le fichier app/log/mail.log pour voir le lien envoyé.';
        }
        Flash::set('success', $message);
        $this->app->redirect('/mot-de-passe-oublie');
    }

    public function showResetPassword(): void
    {
        $query = $this->app->request()->query->getData();
        $token = (string) ($query['token'] ?? '');

        if ($this->auth()->isPasswordResetTokenValid($token) === false) {
            View::render($this->app, 'Views/Auth/reset_password', [
                'error' => 'Ce lien de réinitialisation est invalide ou a expiré.',
                'token' => '',
            ]);

            return;
        }

        $this->app->response()->header('Referrer-Policy', 'no-referrer');
        View::render($this->app, 'Views/Auth/reset_password', ['token' => $token]);
    }

    public function resetPassword(): void
    {
        $data = $this->requestData();
        $token = (string) ($data['token'] ?? '');

        if ($this->validateCsrf($data, '/reinitialiser-mot-de-passe?token=' . urlencode($token)) === false) {
            return;
        }

        $result = $this->auth()->resetPassword(
            $token,
            (string) ($data['password'] ?? ''),
            (string) ($data['password_confirm'] ?? '')
        );

        if ($result['success']) {
            Flash::set('success', $result['message']);
            $this->app->redirect('/connexion');

            return;
        }

        $tokenForView = strpos($result['message'], 'invalide') !== false ? '' : $token;

        View::render($this->app, 'Views/Auth/reset_password', [
            'error'  => $result['message'],
            'errors' => $result['errors'] ?? [],
            'token'  => $tokenForView,
        ]);
    }

    public function verifyEmail(): void
    {
        $query = $this->app->request()->query->getData();
        $token = (string) ($query['token'] ?? '');

        $this->app->response()->header('Referrer-Policy', 'no-referrer');
        $result = $this->auth()->verifyEmail($token);

        View::render($this->app, 'Views/Auth/verify_email', [
            'success' => $result['success'],
            'message' => $result['message'],
        ]);
    }

    public function resendVerification(): void
    {
        $data = $this->requestData();

        if ($this->validateCsrf($data, '/connexion') === false) {
            return;
        }

        $result = $this->auth()->resendVerification(
            (string) ($data['email'] ?? ''),
            $this->clientIp(),
            $this->userAgent()
        );

        Flash::set('success', $result['message']);
        $this->app->redirect('/connexion');
    }

    public function dashboard(): void
    {
        $user = $this->auth()->user();

        if ($user === null) {
            Flash::set('error', 'Veuillez vous connecter pour accéder à cette page.');
            $this->app->redirect('/connexion');

            return;
        }

        View::render($this->app, 'Views/Auth/dashboard', ['user' => $user]);
    }

    private function auth(): AuthService
    {
        return $this->app->auth();
    }

    private function requestData(): array
    {
        return $this->app->request()->data->getData();
    }

    private function clientIp(): string
    {
        return (string) ($this->app->request()->ip ?? '');
    }

    private function userAgent(): ?string
    {
        $userAgent = (string) ($this->app->request()->user_agent ?? '');

        return $userAgent === '' ? null : $userAgent;
    }

    private function validateCsrf(array $data, string $redirect): bool
    {
        if (FormSubmission::validate($data)) {
            return true;
        }

        Flash::set('error', 'Votre session a expiré. Merci de réessayer.');
        $this->app->redirect($redirect);

        return false;
    }
}
