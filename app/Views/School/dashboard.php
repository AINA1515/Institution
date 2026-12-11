<?php
$title = 'Tableau de bord';
require __DIR__ . '/../Auth/partials/auth_header.php';

$user = $user ?? [];
$accessRole = $accessRole ?? 'aucun';
$stats = $stats ?? [];
$lowStockBooks = (array) ($lowStockBooks ?? []);
$lowStockThreshold = (int) ($lowStockThreshold ?? 5);
$overdueReservations = (array) ($overdueReservations ?? []);
$roles = array_map(static fn ($role): string => strtolower((string) $role), (array) ($user['roles'] ?? []));
$isAdmin = in_array('admin', $roles, true);
$isProf = in_array('prof', $roles, true);
$roleLabels = ['admin' => 'Administrateur', 'prof' => 'Professeur', 'eleve' => 'Élève'];
$badgeClass = $accessRole === 'admin' ? 'bg-danger' : ($accessRole === 'prof' ? 'bg-warning text-dark' : 'bg-primary');
$name = trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? ''));
$chartLabels = json_encode(array_keys((array) $stats), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$chartValues = json_encode(array_map('intval', array_values((array) $stats)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Bonjour <?= htmlspecialchars($name !== '' ? $name : (string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="text-muted mb-0">Voici les pages auxquelles votre rôle donne accès.</p>
            </div>
            <span class="badge fs-6 <?= $badgeClass ?>">
                <?= htmlspecialchars($roleLabels[$accessRole] ?? $accessRole, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>

        <?php if ($isAdmin && $lowStockBooks !== []): ?>
            <div class="alert alert-warning shadow-sm" role="alert">
                <h2 class="h5">Alerte de stock faible</h2>
                <p class="mb-2">Les livres dont le stock est inférieur ou égal à <?= $lowStockThreshold ?> exemplaires :</p>
                <ul class="mb-2">
                    <?php foreach ($lowStockBooks as $book): ?>
                        <li><strong><?= htmlspecialchars((string) $book['titre'], ENT_QUOTES, 'UTF-8') ?></strong> — <?= (int) $book['stock'] ?> exemplaire(s)</li>
                    <?php endforeach; ?>
                </ul>
                <a class="btn btn-sm btn-dark" href="/livres">Gérer les livres</a>
            </div>
        <?php endif; ?>
        <?php if ($isAdmin && $overdueReservations !== []): ?>
            <div class="alert alert-danger shadow-sm" role="alert">
                <h2 class="h5">Réservations en retard</h2>
                <p class="mb-2">Ces réservations confirmées ont dépassé leur date limite de retrait :</p>
                <ul class="mb-2">
                    <?php foreach ($overdueReservations as $reservation): ?><li>Réservation #<?= (int) $reservation['id_reservation'] ?> — <?= htmlspecialchars((string) ($reservation['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?> — limite : <?= htmlspecialchars((string) $reservation['date_limite_retrait'], ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?>
                </ul>
                <a class="btn btn-sm btn-dark" href="/gestion/reservations?statut=retard">Voir les réservations</a>
            </div>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
            <form method="get" action="/tableau-de-bord" class="card card-body shadow-sm mb-4">
                <label class="form-label" for="stock_threshold">Seuil d’alerte de stock</label>
                <div class="input-group">
                    <input class="form-control" type="number" min="0" max="999999" id="stock_threshold" name="stock_threshold" value="<?= $lowStockThreshold ?>" required>
                    <button class="btn btn-dark" type="submit">Appliquer</button>
                </div>
                <div class="form-text">Les livres ayant un stock inférieur ou égal à ce seuil seront signalés.</div>
            </form>
            <?php if ($lowStockBooks === []): ?><div class="alert alert-success">Aucun livre n’est sous le seuil de <?= $lowStockThreshold ?> exemplaires.</div><?php endif; ?>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <?php foreach ((array) $stats as $label => $value): ?>
                <div class="col-6 col-md-3">
                    <div class="card shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="display-6 fw-semibold"><?= (int) $value ?></div>
                            <div class="text-muted small"><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ((array) $stats !== []): ?>
            <?php $chartFallback = htmlspecialchars(implode(', ', array_map(static fn ($label, $value): string => (string) $label . ' : ' . (int) $value, array_keys((array) $stats), array_values((array) $stats))), ENT_QUOTES, 'UTF-8'); ?>
            <div class="row g-3 mb-4">
                <div class="col-12 col-lg-7">
                    <section class="card shadow-sm h-100" aria-labelledby="dashboard-chart-title">
                        <div class="card-body">
                            <h2 class="h5 mb-3" id="dashboard-chart-title">Valeurs par indicateur</h2>
                            <div style="position: relative; height: 280px">
                                <canvas id="dashboard-stats-chart"
                                        data-labels="<?= htmlspecialchars($chartLabels ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                                        data-values="<?= htmlspecialchars($chartValues ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                                        role="img" aria-label="Graphique en barres des indicateurs du tableau de bord">
                                    Graphique des indicateurs : <?= $chartFallback ?>.
                                </canvas>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="col-12 col-lg-5">
                    <section class="card shadow-sm h-100" aria-labelledby="dashboard-share-title">
                        <div class="card-body">
                            <h2 class="h5 mb-2" id="dashboard-share-title">Part des valeurs affichées</h2>
                            <p class="small text-muted">Les catégories peuvent se recouper (par exemple, les élèves font partie des utilisateurs).</p>
                            <div style="position: relative; height: 230px">
                                <canvas id="dashboard-stats-share-chart"
                                        data-labels="<?= htmlspecialchars($chartLabels ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                                        data-values="<?= htmlspecialchars($chartValues ?: '[]', ENT_QUOTES, 'UTF-8') ?>"
                                        role="img" aria-label="Graphique circulaire de la part des valeurs affichées">
                                    Répartition des indicateurs : <?= $chartFallback ?>.
                                </canvas>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
            <p id="dashboard-charts-status" class="small text-muted mt-2" role="status" aria-live="polite">Chargement des graphiques…</p>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h5">Mon profil</h2>
                        <p class="text-muted small">Consulter et modifier vos informations personnelles.</p>
                        <a class="btn btn-outline-primary btn-sm" href="/profil">Ouvrir mon profil</a>
                    </div>
                </div>
            </div>

            <?php if ($isAdmin): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5">Utilisateurs</h2>
                            <p class="text-muted small">Annuaire complet des comptes de l’établissement.</p>
                            <a class="btn btn-outline-primary btn-sm" href="/utilisateurs">Voir les utilisateurs</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($isAdmin || $isProf): ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5">Élèves</h2>
                            <p class="text-muted small">Liste des élèves et accès à leurs fiches.</p>
                            <a class="btn btn-outline-primary btn-sm" href="/eleves">Voir les élèves</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5">Classes</h2>
                            <p class="text-muted small">Classes, professeurs principaux et effectifs.</p>
                            <a class="btn btn-outline-primary btn-sm" href="/classes">Voir les classes</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5">Matières</h2>
                            <p class="text-muted small">Matières, professeurs et classes concernées.</p>
                            <a class="btn btn-outline-primary btn-sm" href="/matieres">Voir les matières</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h5">Notes</h2>
                        <p class="text-muted small">
                            <?= $isAdmin ? 'Toutes les notes.' : ($isProf ? 'Notes de vos matières.' : 'Vos notes personnelles.') ?>
                        </p>
                        <a class="btn btn-outline-primary btn-sm" href="/notes">Voir les notes</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h5">Emploi du temps</h2>
                        <p class="text-muted small">
                            <?= $isAdmin ? 'Toutes les classes.' : ($isProf ? 'Vos cours.' : 'Les cours de votre classe.') ?>
                        </p>
                        <a class="btn btn-outline-primary btn-sm" href="/emploi-du-temps">Voir l’emploi du temps</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mt-4">
            <div class="card-body">
                <h2 class="h5 mb-3">Mon compte</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-3">E-mail</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-3">Rôles en base</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars(implode(', ', (array) ($user['roles'] ?? [])) ?: '—', ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-3">Dernière connexion</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars((string) ($user['last_login_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/dashboard-charts.js" defer nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
