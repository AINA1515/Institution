<?php
$title = 'Nouveau mot de passe';
require __DIR__ . '/partials/auth_header.php';
$token = $token ?? '';
$messages = (array) ($errors ?? []);
$passwordError = $messages === [] ? null : implode(' ', array_map('strval', $messages));
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Choisir un nouveau mot de passe</h1>

                <?php if (empty($error) === false): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($messages !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>

                <?php if ($token !== ''): ?>
                    <form method="post" action="/reinitialiser-mot-de-passe" novalidate>
                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label for="password" class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="new-password" required>
                            <div class="form-text">Au moins 8 caractères, dont une lettre et un chiffre.</div>
                            <?php if ($passwordError !== null): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                                   autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Réinitialiser</button>
                    </form>
                <?php else: ?>
                    <p class="mb-0">
                        Demandez un nouveau lien : <a href="/mot-de-passe-oublie">mot de passe oublié</a>.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
