<?php
$title = 'Matières';
require __DIR__ . '/../Auth/partials/auth_header.php';

$matieres = $matieres ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Matières</h1>
        <p class="text-muted mb-0">Matières, professeurs et classes concernées.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Matière</th>
                        <th>Coefficient</th>
                        <th>Volume horaire</th>
                        <th>Professeurs</th>
                        <th>Classes</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array) $matieres as $matiere): ?>
                        <?php $matiereId = (int) ($matiere['id_matiere'] ?? 0); ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($matiere['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($matiere['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($matiere['coefficient'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($matiere['volume_horaire'] ?? 0) ?> h</td>
                            <td><?= (int) ($matiere['nb_profs'] ?? 0) ?></td>
                            <td><?= (int) ($matiere['nb_classes'] ?? 0) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/matieres/<?= $matiereId ?>">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
