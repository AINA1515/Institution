<?php
$title = 'Tableau de bord';
require __DIR__ . '/../Auth/partials/auth_header.php';

$user = $user ?? [];
$accessRole = $accessRole ?? 'aucun';
$stats = $stats ?? [];
$roles = array_map(static fn ($role): string => strtolower((string) $role), (array) ($user['roles'] ?? []));
$isAdmin = in_array('admin', $roles, true);
$isProf = in_array('prof', $roles, true);
$roleLabels = ['admin' => 'Administrateur', 'prof' => 'Professeur', 'eleve' => 'Élève'];
$badgeClass = $accessRole === 'admin' ? 'bg-danger' : ($accessRole === 'prof' ? 'bg-warning text-dark' : 'bg-primary');
$name = trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? ''));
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

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
