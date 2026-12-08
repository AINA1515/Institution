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
    <div class="d-flex gap-2">
        <?php if ($isAdmin): ?>
            <a class="btn btn-primary btn-sm" href="/matieres/ajouter">Ajouter une matière</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    </div>
</div>

<?php $filterTarget = 'tbody tr'; require __DIR__ . '/partials/list_filter.php'; ?>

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
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="/matieres/<?= $matiereId ?>">Détails</a>
                                    <?php if ($isAdmin): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="/matieres/<?= $matiereId ?>/modifier">Modifier</a>
                                        <form method="post" action="/matieres/<?= $matiereId ?>/supprimer" class="d-inline js-confirm-delete-matiere"
                                              data-name="<?= htmlspecialchars((string) ($matiere['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.js-confirm-delete-matiere').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const name = form.dataset.name || 'cette matière';
            const message = 'Supprimer « ' + name + ' » ? Ses notes, affectations aux classes et cours dans les emplois du temps seront également supprimés.';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
