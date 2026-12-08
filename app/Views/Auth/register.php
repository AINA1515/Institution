<?php
$title = 'Inscription';
require __DIR__ . '/partials/auth_header.php';
$old = $old ?? [];
$messages = (array) ($errors ?? []);
$emailError = null; $passwordError = null;
foreach ($messages as $message) { if (str_contains((string) $message, 'e-mail')) $emailError = (string) $message; else $passwordError = isset($passwordError) ? $passwordError . ' ' . $message : (string) $message; }
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Créer un compte</h1>

                <?php if (empty($error) === false): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($messages !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>

                <form method="post" action="/inscription" novalidate>
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>

                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom (optionnel)</label>
                        <input type="text" class="form-control" id="nom" name="nom" maxlength="100"
                               autocomplete="name"
                               value="<?= htmlspecialchars((string) ($old['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="email"
                               value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if ($emailError !== null): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($emailError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary password-toggle" type="button"
                                    data-password-toggle="password"
                                    aria-label="Afficher le mot de passe" aria-pressed="false"
                                    title="Afficher le mot de passe">
                                <svg class="password-icon-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                     fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                    <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                    <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                </svg>
                                <svg class="password-icon-hide d-none" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                                     fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
                                    <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.03 7.03 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.278-.524.554z"/>
                                    <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.944.943a3.5 3.5 0 0 1-4.475-4.474l.823.823a2.5 2.5 0 0 0 2.83 2.83zM8 11.5c-2.12 0-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8q.086-.13.195-.288c.335-.48.83-1.12 1.465-1.755q.247-.278.524-.554l.771.771A13 13 0 0 0 1.173 8a13 13 0 0 0 1.66 2.043C4.12 11.332 5.88 12.5 8 12.5q.586-.001 1.13-.116l.83.83A7 7 0 0 1 8 13.5z"/>
                                    <path d="M13.646 14.354l-12-12 .708-.708 12 12z"/>
                                </svg>
                            </button>
                        </div>
                        <div class="form-text">
                            Au moins 8 caractères, dont une lettre et un chiffre. Il est stocké
                            uniquement sous forme de hash (Argon2id / bcrypt).
                        </div>
                        <?php if ($passwordError !== null): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Créer le compte</button>
                </form>

                <p class="text-muted small mt-3 mb-0">
                    Un e-mail de vérification sera envoyé. La connexion ne sera possible
                    qu'après validation de votre adresse.
                </p>
                <p class="small mt-2 mb-0"><a href="/connexion">J'ai déjà un compte</a></p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
