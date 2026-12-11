<?php
$title = 'Détail de la classe';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Classes', 'url' => '/classes'], ['label' => 'Détail de la classe']];
require __DIR__ . '/partials/breadcrumb.php';

$classe = $classe ?? [];
$students = $students ?? [];
$subjects = $subjects ?? [];
$schedule = $schedule ?? [];

$classeId = (int) ($classe['id_classe'] ?? 0);
$direction = trim((string) ($classe['direction_prenom'] ?? '') . ' ' . (string) ($classe['direction_nom'] ?? ''));
$prof = trim((string) ($classe['prof_prenom'] ?? '') . ' ' . (string) ($classe['prof_nom'] ?? ''));
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><?= htmlspecialchars((string) ($classe['nom_classe'] ?? 'Classe'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted mb-0">
            <?= htmlspecialchars((string) ($classe['niveau'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            · <?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/classes">Retour aux classes</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Direction</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($direction !== '' ? $direction : '—', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt class="col-sm-3">Professeur principal</dt>
            <dd class="col-sm-9"><?= htmlspecialchars($prof !== '' ? $prof : '—', ENT_QUOTES, 'UTF-8') ?></dd>

            <dt class="col-sm-3">Effectif</dt>
            <dd class="col-sm-9"><?= (int) ($classe['nb_eleves'] ?? 0) ?> élève(s)</dd>
        </dl>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-3">Élèves</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>E-mail</th>
                        <th>Nom</th>
                        <th>Matricule</th>
                        <th class="text-end">Profil</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $students === []): ?>
                        <tr>
                            <td colspan="5" class="text-muted text-center py-3">Aucun élève inscrit.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ((array) $students as $student): ?>
                        <?php $studentId = (int) ($student['id_personne'] ?? 0); ?>
                        <tr>
                            <td><?= $studentId ?></td>
                            <td><?= htmlspecialchars((string) ($student['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(trim((string) ($student['prenom'] ?? '') . ' ' . (string) ($student['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($student['matricule'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/profil/<?= $studentId ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5 mb-3">Matières</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Matière</th>
                        <th>Coefficient</th>
                        <th>Heures / semaine</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $subjects === []): ?>
                        <tr>
                            <td colspan="4" class="text-muted text-center py-3">Aucune matière.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ((array) $subjects as $subject): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($subject['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a href="/matieres/<?= (int) ($subject['id_matiere'] ?? 0) ?>">
                                    <?= htmlspecialchars((string) ($subject['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars((string) ($subject['coefficient'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($subject['heures_semaine'] ?? 0) ?> h</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="h5 mb-3">Emploi du temps</h2>
        <?php require __DIR__ . '/partials/schedule_table.php'; ?>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
