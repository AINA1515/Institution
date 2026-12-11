<?php
$title = 'Classes';
require __DIR__ . '/../Auth/partials/auth_header.php';

$classes = $classes ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Classes</h1>
        <p class="text-muted mb-0">Classes, professeurs principaux et effectifs.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    <?php if (in_array('admin', array_map('strtolower', (array) ($currentUser['roles'] ?? [])), true)): ?>
        <a class="btn btn-primary btn-sm" href="/classes/ajouter">Ajouter une classe</a>
    <?php endif; ?>
</div>

<?php $filterTarget = 'tbody tr'; require __DIR__ . '/partials/list_filter.php'; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Classe</th>
                        <th>Niveau</th>
                        <th>Année</th>
                        <th>Direction</th>
                        <th>Prof. principal</th>
                        <th>Élèves</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array) $classes as $classe): ?>
                        <?php
                        $classeId = (int) ($classe['id_classe'] ?? 0);
                        $direction = trim((string) ($classe['direction_prenom'] ?? '') . ' ' . (string) ($classe['direction_nom'] ?? ''));
                        $prof = trim((string) ($classe['prof_prenom'] ?? '') . ' ' . (string) ($classe['prof_nom'] ?? ''));
                        ?>
                        <tr>
                            <td><?= $classeId ?></td>
                            <td><?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($classe['niveau'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($direction !== '' ? $direction : '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($prof !== '' ? $prof : '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($classe['nb_eleves'] ?? 0) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/classes/<?= $classeId ?>">Détails</a>
                                <?php if (in_array('admin', array_map('strtolower', (array) ($currentUser['roles'] ?? [])), true)): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="/classes/<?= $classeId ?>/modifier">Modifier</a>
                                    <form method="post" action="/classes/<?= $classeId ?>/supprimer" class="d-inline confirm-delete" data-confirm="Déplacer cette classe dans la corbeille ? Ses données liées seront conservées.">
                                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Mettre à la corbeille</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
document.querySelectorAll('.confirm-delete').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm || 'Confirmer la suppression ?')) event.preventDefault();
    });
});
</script>
<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
