<?php
$title = 'Tableau de bord';
require __DIR__ . '/partials/auth_header.php';
$user = $user ?? ($currentUser ?? []);
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm auth-card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Tableau de bord</h1>
                <p class="text-muted">Vous êtes connecté.</p>

                <dl class="row mb-4">
                    <dt class="col-sm-4">E-mail</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Nom</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars(trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Rôles</dt>
                    <dd class="col-sm-8">
                        <?php $roleLabels = (array) ($user['roles'] ?? []); ?>
                        <?= htmlspecialchars($roleLabels === [] ? '—' : implode(', ', $roleLabels), ENT_QUOTES, 'UTF-8') ?>
                    </dd>

                    <dt class="col-sm-4">E-mail vérifié le</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($user['email_verified_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Dernière connexion</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($user['last_login_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>

                <form method="post" action="/deconnexion">
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                    <button type="submit" class="btn btn-danger">Se déconnecter</button>
                </form>
            </div>
        </div>

        <div class="card shadow-sm auth-card mt-4">
            <div class="card-body p-4">
                <h2 class="h5">Tests d’autorisation</h2>
                <p class="text-muted mb-3">
                    Pages et routes API protégées pour tester les rôles, les droits par action
                    et la propriété des données.
                </p>
                <a class="btn btn-outline-primary" href="/test/autorisation">Ouvrir les tests</a>
            </div>
        </div>

        <div class="card shadow-sm auth-card mt-4">
            <div class="card-body p-4">
                <h2 class="h5">API JWT</h2>
                <p class="text-muted mb-2">
                    L'API expose une connexion par jeton JWT de courte durée (15 min),
                    révocable à la déconnexion.
                </p>
                <ul class="small mb-0">
                    <li><code>POST /api/auth/login</code> — corps JSON <code>{"email":"…","password":"…"}</code></li>
                    <li><code>GET /api/auth/me</code> — en-tête <code>Authorization: Bearer &lt;jeton&gt;</code></li>
                    <li><code>POST /api/auth/logout</code> — révoque le jeton courant</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/partials/auth_footer.php'; ?>
