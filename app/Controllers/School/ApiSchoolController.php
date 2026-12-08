<?php

declare(strict_types=1);

namespace app\Controllers\School;

use app\Models\School\PersonneModel;
use app\Services\Auth\ApiAuthGuard;
use app\Services\Auth\AuthorizationService;
use flight\Engine;
use flight\net\Request;

/**
 * API JSON protégée par JWT.
 *
 * Le rôle n'est jamais lu dans le corps de la requête : il est rechargé depuis
 * la base après validation du jeton.
 */
final class ApiSchoolController
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function users(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_USERS) === false) {
            $this->forbidden('Cette route est réservée aux administrateurs.');

            return;
        }

        $this->app->json([
            'users' => $this->personnes()->allPublicProfiles(),
        ]);
    }

    public function students(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        if ($this->authorization()->can($user, AuthorizationService::LIST_STUDENTS) === false) {
            $this->forbidden('Cette route est réservée aux professeurs et aux administrateurs.');

            return;
        }

        $this->app->json([
            'students' => $this->personnes()->allPublicProfiles(AuthorizationService::ROLE_STUDENT),
        ]);
    }

    public function showProfile(string $id): void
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

        $this->app->json(['profile' => $profile]);
    }

    public function updateProfile(string $id): void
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

        $data = $this->requestData();
        $fields = $this->profileFields($data);

        if ($fields !== []) {
            $this->personnes()->updateProfile($personneId, $fields);
        }

        $this->app->json([
            'message' => 'Profil mis à jour.',
            'profile' => $this->personnes()->findPublicProfile($personneId),
        ]);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function requireUser(): ?array
    {
        $guard = new ApiAuthGuard($this->app->jwt(), $this->app->auth());
        $user = $guard->userFromAuthorizationHeader(Request::getHeader('Authorization', ''));

        if ($user === null) {
            $this->app->response()->header('WWW-Authenticate', 'Bearer');
            $this->app->json([
                'error'   => 'unauthorized',
                'message' => 'Jeton absent, invalide ou expiré.',
            ], 401);

            return null;
        }

        return $user;
    }

    private function forbidden(string $message): void
    {
        $this->app->json([
            'error'   => 'forbidden',
            'message' => $message,
        ], 403);
    }

    private function notFound(string $message): void
    {
        $this->app->json([
            'error'   => 'not_found',
            'message' => $message,
        ], 404);
    }

    /**
     * @return array<string,mixed>
     */
    private function requestData(): array
    {
        $data = $this->app->request()->data->getData();
        if (is_array($data) && $data !== []) {
            return $data;
        }

        $raw = file_get_contents('php://input');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,string|null>
     */
    private function profileFields(array $data): array
    {
        $fields = [];

        foreach (['nom', 'prenom', 'telephone', 'adresse'] as $field) {
            if (array_key_exists($field, $data) === false) {
                continue;
            }

            $value = is_scalar($data[$field]) ? trim((string) $data[$field]) : '';
            $fields[$field] = $value === '' ? null : substr($value, 0, 255);
        }

        return $fields;
    }

    private function personnes(): PersonneModel
    {
        return new PersonneModel($this->app->db());
    }

    private function authorization(): AuthorizationService
    {
        return $this->app->authorization();
    }
}
