<?php

declare(strict_types=1);

namespace app\Models\School;

use PDO;
use Throwable;

/**
 * Accès aux personnes et à leurs rôles.
 *
 * Une personne regroupe l'identité, les informations scolaires et les données
 * d'authentification. Ses rôles sont stockés dans role_personne : une personne
 * peut donc cumuler plusieurs rôles si nécessaire.
 *
 * Les mots de passe ne sont jamais manipulés ici en clair : le modèle reçoit
 * uniquement un hash produit par password_hash().
 */
class PersonneModel
{
    private PDO $db;
    private RoleModel $roles;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? \Flight::db();
        $this->roles = new RoleModel($this->db);
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM personne WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $personne = $stmt->fetch(PDO::FETCH_ASSOC);

        return $personne === false ? null : $personne;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM personne WHERE id_personne = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([':id' => $id]);
        $personne = $stmt->fetch(PDO::FETCH_ASSOC);

        return $personne === false ? null : $personne;
    }

    /**
     * Profil sans données sensibles (pas de hash de mot de passe, pas de
     * compteurs d'authentification).
     *
     * @return array<string,mixed>|null
     */
    public function findPublicProfile(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_personne, email, nom, prenom, telephone, adresse, matricule,
                    poste, specialite, date_naissance, sexe, date_inscription, email_verified_at
             FROM personne
             WHERE id_personne = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($profile === false) {
            return null;
        }

        $profile['id_personne'] = (int) $profile['id_personne'];
        $profile['roles'] = $this->roles->codesForPersonne($id);

        return $profile;
    }

    /**
     * Liste des profils publics, avec les rôles concaténés.
     *
     * $roleCode permet de restreindre la liste à un rôle (par exemple `eleve`
     * pour la page professeur). Le filtre est appliqué en SQL, côté serveur.
     *
     * @return list<array<string,mixed>>
     */
    public function allPublicProfiles(?string $roleCode = null): array
    {
        $sql = 'SELECT p.id_personne, p.email, p.nom, p.prenom, p.telephone, p.adresse,
                       p.matricule, p.poste, p.specialite, p.date_naissance, p.sexe,
                       p.date_inscription, GROUP_CONCAT(r.code) AS role_codes
                FROM personne p
                LEFT JOIN role_personne rp ON rp.id_personne = p.id_personne
                LEFT JOIN role r ON r.id_role = rp.id_role';

        $params = [];
        $sql .= ' WHERE p.deleted_at IS NULL';
        if ($roleCode !== null) {
            $sql .= ' AND p.id_personne IN (
                          SELECT rp2.id_personne
                          FROM role_personne rp2
                          INNER JOIN role r2 ON r2.id_role = rp2.id_role
                          WHERE r2.code = :role_code
                      )';
            $params[':role_code'] = $roleCode;
        }

        $sql .= ' GROUP BY p.id_personne ORDER BY p.id_personne';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static function (array $row): array {
            $codes = $row['role_codes'] !== null ? explode(',', (string) $row['role_codes']) : [];
            unset($row['role_codes']);

            $row['id_personne'] = (int) $row['id_personne'];
            $row['roles'] = array_values(array_unique($codes));

            return $row;
        }, $rows);
    }

    /**
     * Met à jour uniquement les champs de profil autorisés.
     *
     * Le rôle, l'e-mail, le mot de passe et les identifiants ne sont jamais
     * modifiables par cette méthode, même si le client les envoie.
     *
     * @param array<string,mixed> $fields
     */
    public function updateProfile(int $id, array $fields): bool
    {
        $allowed = ['nom', 'prenom', 'telephone', 'adresse'];
        $sets = [];
        $params = [':id' => $id, ':now' => self::now()];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $fields) === false) {
                continue;
            }

            $value = $fields[$field];
            if (is_string($value)) {
                $value = trim($value);
            }

            $sets[] = $field . ' = :' . $field;
            $params[':' . $field] = ($value === null || $value === '') ? null : (string) $value;
        }

        if ($sets === []) {
            return false;
        }

        $sets[] = 'updated_at = :now';

        $stmt = $this->db->prepare(
            'UPDATE personne SET ' . implode(', ', $sets) . ' WHERE id_personne = :id'
        );
        $stmt->execute($params);

        return true;
    }

    public function isEmailAvailable(string $email, int $excludePersonId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM personne
             WHERE id_personne <> :id
               AND (email = :email OR pending_email = :email)'
        );
        $stmt->execute([':id' => $excludePersonId, ':email' => trim($email)]);

        return (int) $stmt->fetchColumn() === 0;
    }

    public function pendingEmailFor(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT pending_email FROM personne WHERE id_personne = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $email = $stmt->fetchColumn();

        return $email === false || $email === null ? null : (string) $email;
    }

    public function setPendingEmail(int $id, string $email): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE personne SET pending_email = :email, updated_at = :now WHERE id_personne = :id'
        );
        $stmt->execute([':email' => trim($email), ':now' => self::now(), ':id' => $id]);

        return $stmt->rowCount() > 0 || $this->pendingEmailFor($id) === trim($email);
    }

    /** Replaces the current address only after its pending address is confirmed. */
    public function confirmPendingEmail(int $id): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET email = pending_email, pending_email = NULL,
                 email_verified_at = :now, updated_at = :now
             WHERE id_personne = :id AND pending_email IS NOT NULL'
        );
        $stmt->execute([':now' => self::now(), ':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /** Crée un compte élève administré depuis l'espace admin. */
    public function createStudent(array $fields): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO personne (email, password_hash, nom, prenom, telephone, date_naissance, sexe, adresse, matricule, date_inscription, email_verified_at)
             VALUES (:email, :password_hash, :nom, :prenom, :telephone, :date_naissance, :sexe, :adresse, :matricule, :date_inscription, :email_verified_at)'
        );
        $stmt->execute([
            ':email' => trim((string) $fields['email']),
            ':password_hash' => password_hash((string) $fields['password'], PASSWORD_DEFAULT),
            ':nom' => trim((string) $fields['nom']), ':prenom' => trim((string) $fields['prenom']),
            ':telephone' => $this->nullable($fields['telephone'] ?? null),
            ':date_naissance' => $this->nullable($fields['date_naissance'] ?? null),
            ':sexe' => $this->nullable($fields['sexe'] ?? null), ':adresse' => $this->nullable($fields['adresse'] ?? null),
            ':matricule' => $this->nullable($fields['matricule'] ?? null),
            ':date_inscription' => $this->nullable($fields['date_inscription'] ?? null),
            ':email_verified_at' => self::now(),
        ]);
        $id = (int) $this->db->lastInsertId();
        $this->roles->assign($id, 'eleve');

        return $id;
    }

    /** Met à jour les données d'un élève, sans modifier son rôle. */
    public function updateStudent(int $id, array $fields): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE personne SET nom = :nom, prenom = :prenom,
             telephone = :telephone, date_naissance = :date_naissance, sexe = :sexe,
             adresse = :adresse, matricule = :matricule, date_inscription = :date_inscription,
             updated_at = :now WHERE id_personne = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':nom' => trim((string) $fields['nom']),
            ':prenom' => trim((string) $fields['prenom']), ':telephone' => $this->nullable($fields['telephone'] ?? null),
            ':date_naissance' => $this->nullable($fields['date_naissance'] ?? null), ':sexe' => $this->nullable($fields['sexe'] ?? null),
            ':adresse' => $this->nullable($fields['adresse'] ?? null), ':matricule' => $this->nullable($fields['matricule'] ?? null),
            ':date_inscription' => $this->nullable($fields['date_inscription'] ?? null), ':now' => self::now(), ':id' => $id,
        ]);
        if (!empty($fields['password'])) {
            $this->setPasswordHash($id, password_hash((string) $fields['password'], PASSWORD_DEFAULT));
        }

        return true;
    }

    /** Place un élève dans la corbeille sans supprimer ses données liées. */
    public function deleteStudent(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE personne
             SET deleted_at = CURRENT_TIMESTAMP, session_version = session_version + 1,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id_personne = :id AND deleted_at IS NULL
             AND id_personne IN (
                 SELECT rp.id_personne FROM role_personne rp
                 INNER JOIN role r ON r.id_role = rp.id_role
                 WHERE r.code = 'eleve'
             )
             AND id_personne NOT IN (
                 SELECT rp.id_personne FROM role_personne rp
                 INNER JOIN role r ON r.id_role = rp.id_role
                 WHERE r.code = 'admin'
             )"
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    private function nullable($value): ?string
    {
        $value = is_string($value) ? trim($value) : $value;

        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * Crée une personne et lui attribue un rôle initial.
     */
    public function create(
        string $email,
        string $passwordHash,
        ?string $nom = null,
        ?string $prenom = null,
        string $role = 'eleve'
    ): int {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO personne (email, password_hash, nom, prenom)
                 VALUES (:email, :password_hash, :nom, :prenom)'
            );
            $stmt->execute([
                ':email'         => $email,
                ':password_hash' => $passwordHash,
                ':nom'           => $nom,
                ':prenom'        => $prenom,
            ]);

            $personId = (int) $this->db->lastInsertId();
            $this->roles->assign($personId, $role);

            $this->db->commit();

            return $personId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Met à jour les informations de compte et remplace les rôles d'une personne.
     * Utilisé par l'administration uniquement.
     *
     * @param array<string,mixed> $fields
     */
    public function updateAccount(int $id, array $fields, string $role, ?string $passwordHash = null): bool
    {
        $this->db->beginTransaction();

        try {
            $sql = 'UPDATE personne SET nom = :nom, prenom = :prenom,
                        telephone = :telephone, adresse = :adresse, updated_at = :now';
            if ($passwordHash !== null) {
                $sql .= ', password_hash = :password_hash,
                         session_version = session_version + 1,
                         failed_login_attempts = 0, locked_until = NULL';
            }
            $sql .= ' WHERE id_personne = :id';

            $params = [
                ':nom' => $fields['nom'],
                ':prenom' => $fields['prenom'],
                ':telephone' => $fields['telephone'],
                ':adresse' => $fields['adresse'],
                ':now' => self::now(),
                ':id' => $id,
            ];
            if ($passwordHash !== null) {
                $params[':password_hash'] = $passwordHash;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->rowCount() === 0 && $this->findById($id) === null) {
                $this->db->rollBack();
                return false;
            }

            $delete = $this->db->prepare('DELETE FROM role_personne WHERE id_personne = :id');
            $delete->execute([':id' => $id]);
            $this->roles->assign($id, $role);
            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function countWithRole(string $roleCode): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM role_personne rp
             INNER JOIN role r ON r.id_role = rp.id_role
             INNER JOIN personne p ON p.id_personne = rp.id_personne
             WHERE r.code = :code AND p.deleted_at IS NULL'
        );
        $stmt->execute([':code' => $roleCode]);

        return (int) $stmt->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM personne WHERE deleted_at IS NULL')->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $this->db->beginTransaction();

        try {
            // Supprime explicitement les dépendances avant le compte. Les
            // relations sont aussi déclarées en cascade dans les migrations,
            // mais ce nettoyage protège les bases créées avec un ancien schéma.
            foreach ([
                'note',
                'personne_classe',
                'personne_matiere',
                'emploidutemps',
                'role_personne',
                'email_verification_tokens',
                'password_reset_tokens',
            ] as $table) {
                $stmt = $this->db->prepare('DELETE FROM ' . $table . ' WHERE id_personne = :id');
                $stmt->execute([':id' => $id]);
            }

            $stmt = $this->db->prepare(
                'UPDATE revoked_tokens SET id_personne = NULL WHERE id_personne = :id'
            );
            $stmt->execute([':id' => $id]);

            // Les classes gardent leur existence, mais perdent la personne
            // référencée comme direction ou professeur principal.
            $stmt = $this->db->prepare(
                'UPDATE classe SET id_direction = NULL WHERE id_direction = :id'
            );
            $stmt->execute([':id' => $id]);
            $stmt = $this->db->prepare(
                'UPDATE classe SET id_prof_principal = NULL WHERE id_prof_principal = :id'
            );
            $stmt->execute([':id' => $id]);

            $stmt = $this->db->prepare('DELETE FROM personne WHERE id_personne = :id');
            $stmt->execute([':id' => $id]);
            $deleted = $stmt->rowCount() > 0;
            $this->db->commit();

            return $deleted;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markEmailVerified(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET email_verified_at = COALESCE(email_verified_at, :now), updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([':now' => self::now(), ':id' => $id]);
    }

    public function touchLastLogin(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET last_login_at = :now, updated_at = :now,
                 failed_login_attempts = 0, locked_until = NULL
             WHERE id_personne = :id'
        );
        $stmt->execute([':now' => self::now(), ':id' => $id]);
    }

    public function registerFailedLogin(int $id, int $maxAttempts, int $lockMinutes): void
    {
        $now = self::now();
        $lockUntil = gmdate('Y-m-d H:i:s', time() + ($lockMinutes * 60));

        $stmt = $this->db->prepare(
            'UPDATE personne
             SET failed_login_attempts = failed_login_attempts + 1,
                 updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([':now' => $now, ':id' => $id]);

        // SQLite évalue les expressions d'un UPDATE avec les anciennes valeurs :
        // on se base donc sur le compteur déjà incrémenté par la requête ci-dessus.
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET locked_until = :lock_until
             WHERE id_personne = :id AND failed_login_attempts >= :max_attempts'
        );
        $stmt->execute([
            ':lock_until'   => $lockUntil,
            ':max_attempts' => $maxAttempts,
            ':id'           => $id,
        ]);
    }

    public function clearFailedLogins(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET failed_login_attempts = 0, locked_until = NULL, updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([':now' => self::now(), ':id' => $id]);
    }

    /**
     * Met à jour le hash sans invalider les sessions (rehash transparent).
     */
    public function setPasswordHash(int $id, string $passwordHash): void
    {
        $stmt = $this->db->prepare(
            'UPDATE personne SET password_hash = :password_hash, updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':now'           => self::now(),
            ':id'            => $id,
        ]);
    }

    /**
     * Change le mot de passe et invalide toutes les sessions/JWT existants.
     */
    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $stmt = $this->db->prepare(
            'UPDATE personne
             SET password_hash = :password_hash,
                 session_version = session_version + 1,
                 failed_login_attempts = 0,
                 locked_until = NULL,
                 updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':now'           => self::now(),
            ':id'            => $id,
        ]);
    }

    public function changePassword(int $id, string $currentPassword, string $newPassword): bool
    {
        $personne = $this->findById($id);
        if ($personne === null || password_verify($currentPassword, (string) $personne['password_hash']) === false) {
            return false;
        }

        $this->updatePasswordHash($id, password_hash($newPassword, PASSWORD_DEFAULT));

        return true;
    }

    public function incrementSessionVersion(int $id): int
    {
        $stmt = $this->db->prepare(
            'UPDATE personne SET session_version = session_version + 1, updated_at = :now
             WHERE id_personne = :id'
        );
        $stmt->execute([':now' => self::now(), ':id' => $id]);

        $stmt = $this->db->prepare('SELECT session_version FROM personne WHERE id_personne = :id');
        $stmt->execute([':id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array{id_role:int,code:string,libelle:string}>
     */
    public function rolesFor(int $id): array
    {
        return $this->roles->forPersonne($id);
    }

    /**
     * @return list<string>
     */
    public function roleCodes(int $id): array
    {
        return $this->roles->codesForPersonne($id);
    }

    private static function now(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}
