<?php
$title = 'Corbeille';
require __DIR__ . '/../Auth/partials/auth_header.php';
$pagination = (array) ($pagination ?? []);
$items = (array) ($pagination['items'] ?? []);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Corbeille</h1>
        <p class="text-muted mb-0"><?= (int) ($pagination['total'] ?? 0) ?> élément(s) placé(s) dans la corbeille</p>
        <p class="small text-muted mb-0">Les éléments liés ne sont pas restaurés automatiquement. Restaurez d’abord leurs éléments parents.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Type</th><th>Élément</th><th>Supprimé le</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">La corbeille est vide.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $item['entity_type'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>#<?= (int) $item['entity_id'] ?> · <?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars((string) $item['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" action="/admin/corbeille/<?= rawurlencode((string) $item['entity_type']) ?>/<?= (int) $item['entity_id'] ?>/restaurer" class="d-inline">
                                <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                <button class="btn btn-sm btn-outline-primary" type="submit">Restaurer</button>
                            </form>
                            <form method="post" action="/admin/corbeille/<?= rawurlencode((string) $item['entity_type']) ?>/<?= (int) $item['entity_id'] ?>/supprimer-definitivement" class="d-inline js-permanent-delete" data-label="<?= htmlspecialchars((string) $item['label'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.js-permanent-delete').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm('Supprimer définitivement « ' + form.dataset.label + ' » ? Cette action est irréversible.')) {
                event.preventDefault();
            }
        });
    });
</script>

<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
