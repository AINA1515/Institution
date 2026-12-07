<?php
$title = 'Vérification de l\'adresse e-mail';
require __DIR__ . '/partials/auth_header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-7 col-lg-5">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4 text-center">
                <?php if (empty($success) === false): ?>
                    <div class="display-6 mb-2">✓</div>
                    <h1 class="h4">Adresse vérifiée</h1>
                    <p class="text-muted"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="/connexion" class="btn btn-primary">Se connecter</a>
                <?php else: ?>
                    <div class="display-6 mb-2">!</div>
                    <h1 class="h4">Lien invalide</h1>
                    <p class="text-muted"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="/connexion" class="btn btn-outline-secondary">Retour à la connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
