<?php
$title = 'Connexion';
require __DIR__ . '/partials/auth_header.php';
$old = $old ?? [];
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Connexion</h1>

                <?php if (empty($error) === false): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="post" action="/connexion" novalidate>
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="email"
                               value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="current-password" required>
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
                        <?php if (empty($error) === false): ?><div class="invalid-feedback d-block" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                </form>

                <div class="d-flex justify-content-between mt-3 small">
                    <a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
                    <a href="/inscription">Créer un compte</a>
                </div>

                <?php if (empty($unverified) === false): ?>
                    <hr>
                    <h2 class="h6">Renvoyer l'e-mail de vérification</h2>
                    <form method="post" action="/verifier-email/renvoyer" class="row g-2 mt-1">
                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                        <div class="col-12">
                            <input type="email" class="form-control" name="email" placeholder="Votre adresse e-mail"
                                   value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-outline-secondary w-100">Renvoyer le lien</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <p class="text-muted small text-center mt-3">
            Les erreurs de connexion sont volontairement génériques afin de ne pas révéler
            si une adresse e-mail existe.
        </p>

        <div class="card border-secondary mt-4">
            <div class="card-body py-3">
                <h2 class="h6 mb-2">Comptes de test</h2>
                <p class="text-muted small mb-2">Mot de passe administrateur : <code>Admin123!</code></p>
                <p class="text-muted small mb-2">Mot de passe professeurs : <code>Prof123!</code></p>
                <p class="text-muted small mb-2">Mot de passe élèves : <code>Etudiant123!</code></p>
                <ul class="list-unstyled small mb-0">
                    <li><strong>Admin :</strong> admin@ecole.mg</li>
                    <li><strong>Professeurs :</strong> paul.randria@ecole.mg, hanta.rasoa@ecole.mg</li>
                    <li><strong>Élèves :</strong> aina.r@mail.mg, mamy.r@mail.mg, lalaina.r@mail.mg</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
