<?php
$title = 'Détail de la matière';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Matières', 'url' => '/matieres'], ['label' => 'Détail de la matière']];
require __DIR__ . '/partials/breadcrumb.php';

$matiere = $matiere ?? [];
$teachers = $teachers ?? [];
$classes = $classes ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><?= htmlspecialchars((string) ($matiere['nom'] ?? 'Matière'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted mb-0">Code <?= htmlspecialchars((string) ($matiere['code'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/matieres">Retour aux matières</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Coefficient</dt>
            <dd class="col-sm-9"><?= htmlspecialchars((string) ($matiere['coefficient'] ?? ''), ENT_QUOTES, 'UTF-8') ?></dd>

            <dt class="col-sm-3">Volume horaire</dt>
            <dd class="col-sm-9"><?= (int) ($matiere['volume_horaire'] ?? 0) ?> h</dd>
        </dl>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-3">Professeurs</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>E-mail</th>
                        <th>Nom</th>
                        <th class="text-end">Profil</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $teachers === []): ?>
                        <tr>
                            <td colspan="4" class="text-muted text-center py-3">Aucun professeur affecté.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ((array) $teachers as $teacher): ?>
                        <?php $teacherId = (int) ($teacher['id_personne'] ?? 0); ?>
                        <tr>
                            <td><?= $teacherId ?></td>
                            <td><?= htmlspecialchars((string) ($teacher['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(trim((string) ($teacher['prenom'] ?? '') . ' ' . (string) ($teacher['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/profil/<?= $teacherId ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="h5 mb-3">Classes</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Classe</th>
                        <th>Niveau</th>
                        <th>Année</th>
                        <th>Heures / semaine</th>
                        <th class="text-end">Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $classes === []): ?>
                        <tr>
                            <td colspan="6" class="text-muted text-center py-3">Aucune classe concernée.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ((array) $classes as $classe): ?>
                        <?php $classeId = (int) ($classe['id_classe'] ?? 0); ?>
                        <tr>
                            <td><?= $classeId ?></td>
                            <td><?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($classe['niveau'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($classe['heures_semaine'] ?? 0) ?> h</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/classes/<?= $classeId ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
