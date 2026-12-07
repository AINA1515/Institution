<?php

declare(strict_types=1);

namespace app\Services\Auth;

/**
 * Autorisation centralisée basée sur les rôles de la table `role`.
 *
 * Trois rôles seulement, pour rester simple à maintenir :
 * - admin : accès complet ;
 * - prof  : lecture des élèves et de son propre profil ;
 * - eleve : accès à son propre profil uniquement.
 *
 * Les droits sont calculés côté serveur à partir des rôles rechargés depuis la
 * session ou depuis le JWT validé. Un rôle envoyé par le client n'est jamais
 * utilisé. Le profil ciblé ($target) est lui aussi lu en base : il permet de
 * vérifier la propriété de la donnée et le rôle de la personne consultée.
 */
final class AuthorizationService
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_PROF = 'prof';
    public const ROLE_STUDENT = 'eleve';

    public const VIEW_ADMIN = 'view_admin';
    public const LIST_USERS = 'list_users';
    public const LIST_STUDENTS = 'list_students';
    public const LIST_CLASSES = 'list_classes';
    public const LIST_SUBJECTS = 'list_subjects';
    public const VIEW_NOTES = 'view_notes';
    public const VIEW_SCHEDULE = 'view_schedule';
    public const VIEW_PROFILE = 'view_profile';
    public const UPDATE_PROFILE = 'update_profile';

    /**
     * Rôles normalisés de l'utilisateur connecté.
     *
     * @param array<string,mixed> $user
     * @return list<string>
     */
    public function roles(array $user): array
    {
        return $this->normalizeRoles((array) ($user['roles'] ?? []));
    }

    /**
     * @param array<string,mixed> $user
     */
    public function hasRole(array $user, string $role): bool
    {
        return in_array(strtolower($role), $this->roles($user), true);
    }

    /**
     * @param array<string,mixed> $user
     */
    public function isAdmin(array $user): bool
    {
        return $this->hasRole($user, self::ROLE_ADMIN);
    }

    /**
     * @param array<string,mixed> $user
     */
    public function isProf(array $user): bool
    {
        return $this->hasRole($user, self::ROLE_PROF);
    }

    /**
     * @param array<string,mixed> $user
     */
    public function isStudent(array $user): bool
    {
        return $this->hasRole($user, self::ROLE_STUDENT);
    }

    /**
     * Rôle principal affiché dans l'interface (le plus élevé).
     *
     * @param array<string,mixed> $user
     */
    public function accessRole(array $user): string
    {
        if ($this->isAdmin($user)) {
            return self::ROLE_ADMIN;
        }

        if ($this->isProf($user)) {
            return self::ROLE_PROF;
        }

        if ($this->isStudent($user)) {
            return self::ROLE_STUDENT;
        }

        return 'aucun';
    }

    /**
     * Droit pour une action donnée.
     *
     * $target est le profil visé, tel qu'il a été lu en base :
     *   ['id_personne' => 9, 'roles' => ['eleve']]
     * Il n'est jamais construit à partir des données envoyées par le client.
     *
     * @param array<string,mixed> $user
     * @param array<string,mixed>|null $target
     */
    public function can(array $user, string $action, ?array $target = null): bool
    {
        $personId = (int) ($user['id_personne'] ?? 0);
        if ($personId <= 0) {
            return false;
        }

        $isAdmin = $this->isAdmin($user);
        $isProf = $this->isProf($user);

        $targetId = $target !== null ? (int) ($target['id_personne'] ?? 0) : 0;
        $isOwner = $targetId > 0 && $personId === $targetId;
        $targetRoles = $target !== null
            ? $this->normalizeRoles((array) ($target['roles'] ?? []))
            : [];
        $targetIsStudent = in_array(self::ROLE_STUDENT, $targetRoles, true);

        switch ($action) {
            case self::VIEW_ADMIN:
            case self::LIST_USERS:
                return $isAdmin;

            case self::LIST_STUDENTS:
            case self::LIST_CLASSES:
            case self::LIST_SUBJECTS:
                return $isAdmin || $isProf;

            case self::VIEW_NOTES:
            case self::VIEW_SCHEDULE:
                // Le contenu est ensuite filtré côté contrôleur : notes de
                // l'élève, matières du prof, ou toutes les données pour l'admin.
                return $isAdmin || $isProf || $this->isStudent($user);

            case self::VIEW_PROFILE:
                // Un prof peut consulter la fiche d'un élève, mais pas celle
                // d'un autre prof ni celle d'un administrateur.
                return $isAdmin || $isOwner || ($isProf && $targetIsStudent);

            case self::UPDATE_PROFILE:
                // La modification reste réservée au propriétaire ou à l'admin.
                return $isAdmin || $isOwner;

            default:
                return false;
        }
    }

    /**
     * @param array<int|string,mixed> $roles
     * @return list<string>
     */
    private function normalizeRoles(array $roles): array
    {
        $normalized = array_map(
            static fn ($role): string => strtolower(trim((string) $role)),
            $roles
        );

        return array_values(array_unique(array_filter($normalized, static fn (string $role): bool => $role !== '')));
    }
}
