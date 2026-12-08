<?php
$status = (int) ($status ?? 500);
$message = (string) ($message ?? 'Une erreur est survenue.');
$title = $status === 404 ? 'Page introuvable' : 'Une erreur est survenue';
require __DIR__ . '/../Auth/partials/auth_header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card shadow-sm text-center">
            <div class="card-body p-5">
                <p class="display-1 fw-bold text-primary mb-0"><?= $status ?></p>
                <h1 class="h3 mb-3"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="text-muted mb-4"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <a class="btn btn-primary" href="/tableau-de-bord">Retour au tableau de bord</a>
                <a class="btn btn-outline-secondary ms-2" href="/">Accueil</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
