<?php
$title = 'Mot de passe oublié';
require __DIR__ . '/partials/auth_header.php';
$old = $old ?? [];
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Mot de passe oublié</h1>
                <p class="text-muted">
                    Saisissez votre adresse e-mail. Si un compte correspond, vous recevrez
                    un lien de réinitialisation valable 30 minutes.
                </p>

                <form method="post" action="/mot-de-passe-oublie" novalidate>
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="email"
                               value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Envoyer le lien</button>
                </form>

                <p class="small mt-3 mb-0">
                    Pour des raisons de sécurité, la réponse est identique que l'adresse existe ou non.
                </p>
                <p class="small mt-2 mb-0"><a href="/connexion">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
