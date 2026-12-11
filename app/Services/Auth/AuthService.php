<?php

declare(strict_types=1);

namespace app\Services\Auth;

use app\Models\Auth\AuthAttemptModel;
use app\Models\Auth\AuditLogModel;
use app\Models\Auth\AuthTokenModel;
use app\Models\Auth\RevokedTokenModel;
use app\Models\School\PersonneModel;
use app\Utils\Csrf;
use app\Utils\Session;
use app\Utils\Token;
use app\Utils\Validator;
use PDO;
use Throwable;

/**
 * Logique métier d'authentification.
 *
 * Règles de sécurité appliquées ici :
 * - mots de passe hachés avec Argon2id (ou l'algorithme par défaut de PHP) ;
 * - jetons de vérification / réinitialisation aléatoires, hachés en base et expirants ;
 * - messages génériques pour ne pas révéler l'existence d'une adresse ;
 * - limitation des tentatives par e-mail et par adresse IP ;
 * - régénération de session à la connexion et invalidation après changement de mot de passe.
 */
final class AuthService
{
    /** Hash factice pour égaliser le temps de réponse quand l'e-mail n'existe pas. */
    private const DUMMY_HASH = '$2y$10$2wI4eNsCHpa8I0ZjvQVZvuHDhgdu884WHPhZtKXjG.snIsUkEfpR6';

    private PDO $db;
    private array $config;
    private array $security;
    private PersonneModel $personnes;
    private AuthTokenModel $tokens;
    private AuthAttemptModel $attempts;
    private AuditLogModel $auditLog;
    private RevokedTokenModel $revoked;
    private MailService $mailer;

    public function __construct(PDO $db, array $config = [])
    {
        $this->db = $db;
        $this->config = $config;

        $this->security = array_merge([
            'login_max_attempts'          => 5,
            'login_window_minutes'        => 15,
            'login_ip_max_attempts'       => 30,
            'lock_minutes'                => 15,
            'verification_ttl_minutes'    => 1440,
            'reset_ttl_minutes'           => 30,
            'reset_max_per_hour'          => 3,
            'reset_max_per_day'           => 3,
            'reset_ip_max_per_hour'       => 10,
            'resend_max_per_hour'         => 3,
            'resend_ip_max_per_hour'      => 10,
            'register_max_per_hour'       => 5,
            'register_ip_max_per_hour'    => 20,
            'session_idle_minutes'        => 30,
        ], $config['security'] ?? []);

        $this->personnes = new PersonneModel($db);
        $this->tokens = new AuthTokenModel($db);
        $this->attempts = new AuthAttemptModel($db);
        $this->auditLog = new AuditLogModel($db);
        $this->revoked = new RevokedTokenModel($db);
        $this->mailer = new MailService($config['mail'] ?? [], $config['app'] ?? []);
    }

    // ------------------------------------------------------------------
    // Inscription
    // ------------------------------------------------------------------

    /**
     * @return array{success:bool, message:string, errors?:list<string>}
     */
    public function register(
        string $email,
        string $password,
        ?string $nom,
        string $ip,
        ?string $userAgent
    ): array {
        $email = Validator::normalizeEmail($email);
        $nom = $nom !== null ? trim($nom) : null;
        if ($nom === '') {
            $nom = null;
        } elseif (mb_strlen($nom) > 100) {
            $nom = mb_substr($nom, 0, 100);
        }

        $errors = [];

        if (Validator::isValidEmail($email) === false) {
            $errors[] = 'Veuillez saisir une adresse e-mail valide.';
        }

        $errors = array_merge($errors, Validator::passwordErrors($password));

        if (count($errors) > 0) {
            return ['success' => false, 'message' => 'Veuillez corriger les erreurs ci-dessous.', 'errors' => $errors];
        }

        if ($this->requestRateLimited(
            'register',
            $email,
            $ip,
            (int) $this->security['register_max_per_hour'],
            (int) $this->security['register_ip_max_per_hour']
        )) {
            return ['success' => false, 'message' => 'Trop de demandes de création de compte. Réessayez plus tard.'];
        }

        $genericSuccess = [
            'success' => true,
            'message' => 'Si les informations fournies sont valides, un e-mail de vérification a été envoyé.',
        ];

        // On ne révèle pas si l'adresse existe déjà.
        $existing = $this->personnes->findByEmail($email);
        if ($existing !== null) {
            $this->attempts->record('register', $email, $ip, $userAgent, false);

            return $genericSuccess;
        }

        try {
            $userId = $this->personnes->create($email, $this->hashPassword($password), $nom);
        } catch (Throwable $e) {
            // Course entre deux inscriptions avec la même adresse : même réponse générique.
            $this->attempts->record('register', $email, $ip, $userAgent, false);

            return $genericSuccess;
        }

        $this->attempts->record('register', $email, $ip, $userAgent, true);
        $this->issueVerificationToken($userId, $email);

        return $genericSuccess;
    }

    // ------------------------------------------------------------------
    // Connexion / session
    // ------------------------------------------------------------------

    /**
     * @return array{success:bool, message:string, code:string, user?:array, rate_limited?:bool, unverified?:bool}
     */
    public function login(
        string $email,
        string $password,
        string $ip,
        ?string $userAgent,
        bool $startSession = true
    ): array {
        $email = Validator::normalizeEmail($email);
        $genericInvalid = [
            'success' => false,
            'message' => 'E-mail ou mot de passe incorrect.',
            'code'    => 'invalid',
        ];

        if (Validator::isValidEmail($email) === false || $password === '') {
            $this->attempts->record('login', $email !== '' ? $email : 'invalide', $ip, $userAgent, false);
            $this->recordFailedLogin(null, $email, 'invalid_input', $ip, $userAgent);

            return $genericInvalid;
        }

        if ($this->loginRateLimited($email, $ip)) {
            $this->attempts->record('login', $email, $ip, $userAgent, false);
            $this->recordFailedLogin(null, $email, 'rate_limited', $ip, $userAgent);

            return [
                'success'      => false,
                'message'      => 'Trop de tentatives de connexion. Réessayez dans quelques minutes.',
                'code'         => 'rate_limited',
                'rate_limited' => true,
            ];
        }

        $user = $this->personnes->findByEmail($email);

        if ($user === null) {
            // Coût de calcul comparable à une vérification réelle.
            password_verify($password, self::DUMMY_HASH);
            $this->attempts->record('login', $email, $ip, $userAgent, false);
            $this->recordFailedLogin(null, $email, 'invalid_credentials', $ip, $userAgent);

            return $genericInvalid;
        }

        if ($this->userIsLocked($user)) {
            $this->attempts->record('login', $email, $ip, $userAgent, false);
            $this->recordFailedLogin((int) $user['id_personne'], $email, 'account_locked', $ip, $userAgent);

            return [
                'success'      => false,
                'message'      => 'Trop de tentatives de connexion. Réessayez dans quelques minutes.',
                'code'         => 'rate_limited',
                'rate_limited' => true,
            ];
        }

        // Verrou expiré : on repart d'un compteur propre.
        if (empty($user['locked_until']) === false) {
            $this->personnes->clearFailedLogins((int) $user['id_personne']);
            $user['locked_until'] = null;
            $user['failed_login_attempts'] = 0;
        }

        if (password_verify($password, (string) $user['password_hash']) === false) {
            $this->personnes->registerFailedLogin(
                (int) $user['id_personne'],
                (int) $this->security['login_max_attempts'],
                (int) $this->security['lock_minutes']
            );
            $this->attempts->record('login', $email, $ip, $userAgent, false);
            $this->recordFailedLogin((int) $user['id_personne'], $email, 'invalid_credentials', $ip, $userAgent);

            return $genericInvalid;
        }

        // Rehash transparent si les paramètres de hachage ont évolué.
        if ($this->passwordNeedsRehash((string) $user['password_hash'])) {
            $this->personnes->setPasswordHash((int) $user['id_personne'], $this->hashPassword($password));
        }

        if (empty($user['email_verified_at'])) {
            $this->personnes->clearFailedLogins((int) $user['id_personne']);
            $this->attempts->record('login', $email, $ip, $userAgent, true);
            $this->attempts->clearFailuresForEmail('login', $email);
            $this->recordFailedLogin((int) $user['id_personne'], $email, 'email_not_verified', $ip, $userAgent);

            return [
                'success'    => false,
                'message'    => 'Votre adresse e-mail n\'est pas encore vérifiée. Consultez votre boîte de réception ou demandez un nouveau lien.',
                'code'       => 'unverified',
                'unverified' => true,
            ];
        }

        $this->personnes->touchLastLogin((int) $user['id_personne']);
        $this->attempts->record('login', $email, $ip, $userAgent, true);
        $this->attempts->clearFailuresForEmail('login', $email);

        $freshUser = $this->personnes->findById((int) $user['id_personne']) ?? $user;

        if ($startSession) {
            $this->establishSession($freshUser);
        }

        return [
            'success' => true,
            'message' => 'Connexion réussie.',
            'code'    => 'ok',
            'user'    => $this->publicUser($freshUser),
        ];
    }

    public function user(): ?array
    {
        if (PHP_SAPI === 'cli') {
            return null;
        }

        Session::start();

        if (isset($_SESSION) === false) {
            return null;
        }

        $userId = isset($_SESSION['auth_personne_id']) ? (int) $_SESSION['auth_personne_id'] : 0;
        if ($userId <= 0) {
            return null;
        }

        $user = $this->personnes->findById($userId);

        if ($user === null || empty($user['email_verified_at'])) {
            $this->logout();

            return null;
        }

        $sessionVersion = (int) ($_SESSION['auth_session_version'] ?? -1);
        if ($sessionVersion !== (int) $user['session_version']) {
            $this->logout();

            return null;
        }

        $idleMinutes = (int) $this->security['session_idle_minutes'];
        $lastActivity = (int) ($_SESSION['auth_last_activity'] ?? 0);

        if ($idleMinutes > 0 && $lastActivity > 0 && (time() - $lastActivity) > ($idleMinutes * 60)) {
            $this->logout();

            return null;
        }

        $_SESSION['auth_last_activity'] = time();

        return $this->publicUser($user);
    }

    public function logout(): void
    {
        Session::destroy();
    }

    // ------------------------------------------------------------------
    // Vérification d'adresse e-mail
    // ------------------------------------------------------------------

    /**
     * @return array{success:bool, message:string}
     */
    public function verifyEmail(string $token): array
    {
        $invalid = [
            'success' => false,
            'message' => 'Ce lien de vérification est invalide ou a expiré.',
        ];

        if (Token::hasValidFormat($token) === false) {
            return $invalid;
        }

        $row = $this->tokens->findValid('email_verification_tokens', Token::hash($token));
        if ($row === null) {
            return $invalid;
        }

        $user = $this->personnes->findById((int) $row['id_personne']);
        if ($user === null) {
            $this->tokens->markUsed('email_verification_tokens', (int) $row['id']);

            return $invalid;
        }

        $isEmailChange = !empty($user['pending_email']);
        if ($isEmailChange) {
            try {
                if ($this->personnes->confirmPendingEmail((int) $user['id_personne']) === false) {
                    $this->tokens->markUsed('email_verification_tokens', (int) $row['id']);

                    return $invalid;
                }
            } catch (Throwable $e) {
                $this->tokens->markUsed('email_verification_tokens', (int) $row['id']);

                return [
                    'success' => false,
                    'message' => 'Cette nouvelle adresse ne peut plus être utilisée. Veuillez recommencer la demande.',
                ];
            }
        } else {
            $this->personnes->markEmailVerified((int) $user['id_personne']);
        }
        $this->tokens->markUsed('email_verification_tokens', (int) $row['id']);
        $this->tokens->invalidateAllForPersonne('email_verification_tokens', (int) $user['id_personne']);
        $this->tokens->deleteExpired('email_verification_tokens');

        return [
            'success' => true,
            'message' => $isEmailChange
                ? 'Votre nouvelle adresse e-mail est confirmée. Elle remplace maintenant votre ancienne adresse.'
                : 'Votre adresse e-mail a bien été vérifiée. Vous pouvez maintenant vous connecter.',
        ];
    }

    /** @return array{success:bool, message:string, errors?:array<string,string>} */
    public function requestEmailChange(int $personId, string $newEmail, string $ip, ?string $userAgent): array
    {
        $newEmail = Validator::normalizeEmail($newEmail);
        if (Validator::isValidEmail($newEmail) === false) {
            return ['success' => false, 'message' => 'Veuillez saisir une adresse e-mail valide.', 'errors' => ['email' => 'Veuillez saisir une adresse e-mail valide.']];
        }

        $user = $this->personnes->findById($personId);
        if ($user === null || empty($user['email_verified_at'])) {
            return ['success' => false, 'message' => 'Ce compte ne peut pas demander un changement d’adresse e-mail.'];
        }

        if (strcasecmp($newEmail, (string) $user['email']) === 0) {
            return ['success' => false, 'message' => 'Cette adresse est déjà associée à votre compte.', 'errors' => ['email' => 'Saisissez une autre adresse e-mail.']];
        }

        if ($this->requestRateLimited(
            'email_verification_resend',
            $newEmail,
            $ip,
            (int) $this->security['resend_max_per_hour'],
            (int) $this->security['resend_ip_max_per_hour']
        )) {
            return ['success' => false, 'message' => 'Trop de demandes de vérification. Réessayez plus tard.'];
        }

        if ($this->personnes->isEmailAvailable($newEmail, $personId) === false) {
            return ['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée ou fait l’objet d’une autre demande.', 'errors' => ['email' => 'Cette adresse e-mail n’est pas disponible.']];
        }

        try {
            if ($this->personnes->setPendingEmail($personId, $newEmail) === false) {
                return ['success' => false, 'message' => 'Impossible d’enregistrer cette demande. Veuillez réessayer.'];
            }
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée ou fait l’objet d’une autre demande.', 'errors' => ['email' => 'Cette adresse e-mail n’est pas disponible.']];
        }

        $this->attempts->record('email_verification_resend', $newEmail, $ip, $userAgent, true);
        $this->issueEmailChangeVerificationToken($personId, $newEmail);

        return [
            'success' => true,
            'message' => 'Un lien de confirmation a été envoyé à la nouvelle adresse. Votre adresse actuelle reste active jusqu’à sa confirmation.',
        ];
    }

    /**
     * @return array{success:bool, message:string}
     */
    public function resendVerification(string $email, string $ip, ?string $userAgent): array
    {
        $generic = [
            'success' => true,
            'message' => 'Si un compte non vérifié correspond à cette adresse, un nouvel e-mail de vérification a été envoyé.',
        ];

        $email = Validator::normalizeEmail($email);

        if (Validator::isValidEmail($email) === false) {
            return $generic;
        }

        if ($this->requestRateLimited(
            'email_verification_resend',
            $email,
            $ip,
            (int) $this->security['resend_max_per_hour'],
            (int) $this->security['resend_ip_max_per_hour']
        )) {
            return $generic;
        }

        $this->attempts->record('email_verification_resend', $email, $ip, $userAgent, true);

        $user = $this->personnes->findByEmail($email);
        if ($user !== null && empty($user['email_verified_at'])) {
            $this->issueVerificationToken((int) $user['id_personne'], $user['email']);
        }

        return $generic;
    }

    // ------------------------------------------------------------------
    // Mot de passe oublié / réinitialisation
    // ------------------------------------------------------------------

    /**
     * @return array{success:bool, message:string}
     */
    public function requestPasswordReset(string $email, string $ip, ?string $userAgent): array
    {
        $generic = [
            'success' => true,
            'message' => 'Si un compte correspond à cette adresse, un e-mail de réinitialisation a été envoyé.',
        ];

        $email = Validator::normalizeEmail($email);

        if (Validator::isValidEmail($email) === false) {
            return $generic;
        }

        if ($this->passwordResetRateLimited($email, $ip)) {
            return $generic;
        }

        $this->attempts->record('password_reset', $email, $ip, $userAgent, true);

        $user = $this->personnes->findByEmail($email);
        if ($user !== null) {
            $this->issuePasswordResetToken((int) $user['id_personne'], $user['email']);
        }

        return $generic;
    }

    public function isPasswordResetTokenValid(string $token): bool
    {
        if (Token::hasValidFormat($token) === false) {
            return false;
        }

        return $this->tokens->findValid('password_reset_tokens', Token::hash($token)) !== null;
    }

    /**
     * @return array{success:bool, message:string, errors?:list<string>}
     */
    public function resetPassword(string $token, string $password, string $passwordConfirm): array
    {
        $invalid = [
            'success' => false,
            'message' => 'Ce lien de réinitialisation est invalide ou a expiré.',
        ];

        if (Token::hasValidFormat($token) === false) {
            return $invalid;
        }

        $row = $this->tokens->findValid('password_reset_tokens', Token::hash($token));
        if ($row === null) {
            return $invalid;
        }

        $errors = Validator::passwordErrors($password);
        if ($password !== $passwordConfirm) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (count($errors) > 0) {
            return [
                'success' => false,
                'message' => 'Veuillez corriger les erreurs ci-dessous.',
                'errors'  => $errors,
            ];
        }

        $user = $this->personnes->findById((int) $row['id_personne']);
        if ($user === null) {
            $this->tokens->markUsed('password_reset_tokens', (int) $row['id']);

            return $invalid;
        }

        $this->personnes->updatePasswordHash((int) $user['id_personne'], $this->hashPassword($password));
        $this->tokens->markUsed('password_reset_tokens', (int) $row['id']);
        $this->tokens->invalidateAllForPersonne('password_reset_tokens', (int) $user['id_personne']);
        $this->tokens->deleteExpired('password_reset_tokens');
        $this->attempts->clearFailuresForEmail('login', $user['email']);
        $this->mailer->sendPasswordChanged($user['email']);

        return [
            'success' => true,
            'message' => 'Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.',
        ];
    }

    // ------------------------------------------------------------------
    // API JWT
    // ------------------------------------------------------------------

    public function userFromJwtPayload(array $payload): ?array
    {
        $userId = filter_var($payload['sub'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId <= 0) {
            return null;
        }

        $user = $this->personnes->findById((int) $userId);
        if ($user === null || empty($user['email_verified_at'])) {
            return null;
        }

        if ((int) $user['session_version'] !== (int) ($payload['sv'] ?? -1)) {
            return null;
        }

        return $this->publicUser($user);
    }

    public function isTokenRevoked(string $jti): bool
    {
        return $this->revoked->isRevoked($jti);
    }

    public function revokeToken(string $jti, ?int $personId, string $expiresAt): void
    {
        $this->revoked->revoke($jti, $personId, $expiresAt);
        $this->revoked->pruneExpired();
    }

    public function publicUser(array $user): array
    {
        $roles = $this->personnes->roleCodes((int) $user['id_personne']);

        return [
            'id_personne'      => (int) $user['id_personne'],
            'email'            => (string) $user['email'],
            'nom'              => $user['nom'] !== null ? (string) $user['nom'] : null,
            'prenom'           => $user['prenom'] !== null ? (string) $user['prenom'] : null,
            'roles'            => $roles,
            'role'             => $roles[0] ?? null,
            'email_verified_at' => $user['email_verified_at'],
            'last_login_at'    => $user['last_login_at'],
            'session_version'  => (int) $user['session_version'],
        ];
    }

    // ------------------------------------------------------------------
    // Internes
    // ------------------------------------------------------------------

    private function recordFailedLogin(?int $personId, string $email, string $reason, string $ip, ?string $userAgent): void
    {
        try {
            $this->auditLog->record(
                'auth.login.failed',
                $personId,
                'personne',
                $personId !== null ? (string) $personId : null,
                [
                    'email' => mb_substr($email, 0, 255),
                    'reason' => $reason,
                ],
                $ip !== '' ? $ip : null,
                $userAgent
            );
        } catch (Throwable $e) {
            // A logging failure must not change the generic authentication response.
        }
    }

    private function establishSession(array $user): void
    {
        Session::start();
        Session::regenerate();

        $_SESSION['auth_personne_id'] = (int) $user['id_personne'];
        $_SESSION['auth_session_version'] = (int) $user['session_version'];
        $_SESSION['auth_last_activity'] = time();

        Csrf::rotate();
    }

    private function issueVerificationToken(int $personId, string $email): void
    {
        $this->tokens->invalidateAllForPersonne('email_verification_tokens', $personId);
        $this->tokens->deleteExpired('email_verification_tokens');

        $rawToken = Token::generate();
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int) $this->security['verification_ttl_minutes'] * 60));

        $this->tokens->create('email_verification_tokens', $personId, Token::hash($rawToken), $expiresAt);
        $this->mailer->sendVerification($email, $rawToken);
    }

    private function issueEmailChangeVerificationToken(int $personId, string $email): void
    {
        $this->tokens->invalidateAllForPersonne('email_verification_tokens', $personId);
        $this->tokens->deleteExpired('email_verification_tokens');

        $rawToken = Token::generate();
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int) $this->security['verification_ttl_minutes'] * 60));

        $this->tokens->create('email_verification_tokens', $personId, Token::hash($rawToken), $expiresAt);
        $this->mailer->sendEmailChangeVerification($email, $rawToken);
    }

    private function issuePasswordResetToken(int $personId, string $email): void
    {
        $this->tokens->invalidateAllForPersonne('password_reset_tokens', $personId);
        $this->tokens->deleteExpired('password_reset_tokens');

        $rawToken = Token::generate();
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ((int) $this->security['reset_ttl_minutes'] * 60));

        $this->tokens->create('password_reset_tokens', $personId, Token::hash($rawToken), $expiresAt);
        $this->mailer->sendPasswordReset($email, $rawToken);
    }

    private function loginRateLimited(string $email, string $ip): bool
    {
        $since = $this->ago((int) $this->security['login_window_minutes'] * 60);
        $maxEmail = (int) $this->security['login_max_attempts'];
        $maxIp = (int) $this->security['login_ip_max_attempts'];

        if ($this->attempts->countFailedSince('login', 'email', $email, $since) >= $maxEmail) {
            return true;
        }

        if ($ip !== '' && $this->attempts->countFailedSince('login', 'ip_address', $ip, $since) >= $maxIp) {
            return true;
        }

        return false;
    }

    private function requestRateLimited(string $action, string $email, string $ip, int $maxEmail, int $maxIp): bool
    {
        $since = $this->ago(3600);

        if ($this->attempts->countSince($action, 'email', $email, $since) >= $maxEmail) {
            return true;
        }

        if ($ip !== '' && $this->attempts->countSince($action, 'ip_address', $ip, $since) >= $maxIp) {
            return true;
        }

        return false;
    }

    private function passwordResetRateLimited(string $email, string $ip): bool
    {
        $sinceDay = $this->ago(86400);
        if ($this->attempts->countSince('password_reset', 'email', $email, $sinceDay)
            >= (int) $this->security['reset_max_per_day']) {
            return true;
        }

        return $ip !== '' && $this->attempts->countSince(
            'password_reset', 'ip_address', $ip, $this->ago(3600)
        ) >= (int) $this->security['reset_ip_max_per_hour'];
    }

    private function userIsLocked(array $user): bool
    {
        return empty($user['locked_until']) === false
            && (string) $user['locked_until'] > gmdate('Y-m-d H:i:s');
    }

    private function hashPassword(string $password): string
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        return password_hash($password, $algorithm);
    }

    private function passwordNeedsRehash(string $hash): bool
    {
        $algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

        return password_needs_rehash($hash, $algorithm);
    }

    private function ago(int $seconds): string
    {
        return gmdate('Y-m-d H:i:s', time() - $seconds);
    }
}
