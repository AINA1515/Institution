<?php
$title = 'Profil';
require __DIR__ . '/../Auth/partials/auth_header.php';

$user = $user ?? [];
$profile = $profile ?? [];
$classes = $classes ?? [];
$canEdit = $canEdit ?? false;
$accessRole = $accessRole ?? 'aucun';

$currentRoles = array_map(static fn ($role): string => strtolower((string) $role), (array) ($user['roles'] ?? []));
$isAdmin = in_array('admin', $currentRoles, true);
$isProf = in_array('prof', $currentRoles, true);
$canOpenClasses = $isAdmin || $isProf;

$personId = (int) ($profile['id_personne'] ?? 0);
$name = trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? ''));
$backLink = $isAdmin ? '/utilisateurs' : ($isProf ? '/eleves' : '/tableau-de-bord');
$backLabel = $isAdmin ? 'Retour aux utilisateurs' : ($isProf ? 'Retour aux élèves' : 'Retour au tableau de bord');
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h1 class="h4 mb-1"><?= htmlspecialchars($name !== '' ? $name : 'Profil', ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="text-muted mb-0">Profil #<?= $personId ?></p>
                    </div>
                    <?php if ($canEdit): ?>
                        <a class="btn btn-primary btn-sm" href="/profil/<?= $personId ?>/modifier">Modifier</a>
                    <?php endif; ?>
                </div>

                <dl class="row mb-4">
                    <dt class="col-sm-4">E-mail</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['email'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Téléphone</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['telephone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Adresse</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['adresse'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Matricule</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['matricule'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Poste</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['poste'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Spécialité</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['specialite'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Rôles</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars(implode(', ', (array) ($profile['roles'] ?? [])) ?: '—', ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Classe(s)</dt>
                    <dd class="col-sm-8">
                        <?php if ((array) $classes === []): ?>
                            —
                        <?php else: ?>
                            <?php foreach ((array) $classes as $classe): ?>
                                <?php $classeId = (int) ($classe['id_classe'] ?? 0); ?>
                                <?php if ($canOpenClasses): ?>
                                    <a href="/classes/<?= $classeId ?>"><?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                                <span class="text-muted small">(<?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</span><?= $classe !== end($classes) ? ', ' : '' ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </dd>
                </dl>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($backLink, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if ($isAdmin || $isProf): ?>
                        <a class="btn btn-outline-primary" href="/notes">Voir les notes</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
