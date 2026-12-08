<?php
$title = 'Élèves';
require __DIR__ . '/../Auth/partials/auth_header.php';

$students = $students ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Élèves</h1>
        <p class="text-muted mb-0">Liste des élèves de l’établissement.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    <?php if (in_array('admin', array_map('strtolower', (array) ($currentUser['roles'] ?? [])), true)): ?>
        <a class="btn btn-primary btn-sm" href="/eleves/ajouter">Ajouter un élève</a>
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
                        <th>E-mail</th>
                        <th>Nom</th>
                        <th>Matricule</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array) $students as $student): ?>
                        <?php $studentId = (int) ($student['id_personne'] ?? 0); ?>
                        <tr>
                            <td><?= $studentId ?></td>
                            <td><?= htmlspecialchars((string) ($student['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(trim((string) ($student['prenom'] ?? '') . ' ' . (string) ($student['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($student['matricule'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/profil/<?= $studentId ?>">Voir</a>
                                <?php if (in_array('admin', array_map('strtolower', (array) ($currentUser['roles'] ?? [])), true)): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="/eleves/<?= $studentId ?>/modifier">Modifier</a>
                                    <form method="post" action="/eleves/<?= $studentId ?>/supprimer" class="d-inline confirm-delete" data-confirm="Confirmer la suppression définitive de cet élève et de toutes ses données ?">
                                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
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
