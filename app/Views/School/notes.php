<?php
$title = 'Notes';
require __DIR__ . '/../Auth/partials/auth_header.php';

$notes = $notes ?? [];
$scope = $scope ?? '';
$average = $average ?? null;
$canOpenProfiles = $canOpenProfiles ?? false;
$canManageNotes = $canManageNotes ?? false;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Notes</h1>
        <p class="text-muted mb-0"><?= htmlspecialchars((string) $scope, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManageNotes): ?>
            <a class="btn btn-primary btn-sm" href="/notes/ajouter">Ajouter une note</a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    </div>
</div>

<?php $filterTarget = 'tbody tr'; require __DIR__ . '/partials/list_filter.php'; ?>

<?php if ($average !== null): ?>
    <div class="alert alert-info d-flex justify-content-between align-items-center">
        <span>Moyenne de vos notes</span>
        <strong><?= htmlspecialchars(number_format((float) $average, 2, ',', ' '), ENT_QUOTES, 'UTF-8') ?> / 20</strong>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Élève</th>
                        <th>Matière</th>
                        <th>Type</th>
                        <th class="text-end">Note</th>
                        <?php if ($canManageNotes): ?><th class="text-end">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $notes === []): ?>
                        <tr>
                            <td colspan="<?= $canManageNotes ? 6 : 5 ?>" class="text-muted text-center py-4">Aucune note à afficher.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ((array) $notes as $note): ?>
                        <?php
                        $studentId = (int) ($note['id_personne'] ?? 0);
                        $studentName = trim((string) ($note['personne_prenom'] ?? '') . ' ' . (string) ($note['personne_nom'] ?? ''));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string) ($note['date_eval'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($canOpenProfiles): ?>
                                    <a href="/profil/<?= $studentId ?>"><?= htmlspecialchars($studentName !== '' ? $studentName : (string) ($note['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars($studentName !== '' ? $studentName : (string) ($note['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars((string) ($note['matiere_nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($note['type_eval'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><strong><?= htmlspecialchars(number_format((float) ($note['valeur'] ?? 0), 2, ',', ' '), ENT_QUOTES, 'UTF-8') ?> / 20</strong></td>
                            <?php if ($canManageNotes): ?>
                                <?php
                                $noteDescription = trim($studentName . ' — ' . (string) ($note['matiere_nom'] ?? '') . ' — ' . (string) ($note['date_eval'] ?? ''));
                                $noteId = (int) ($note['id_note'] ?? 0);
                                ?>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="/notes/<?= $noteId ?>/modifier">Modifier</a>
                                        <form method="post" action="/notes/<?= $noteId ?>/supprimer" class="d-inline js-confirm-delete-note"
                                              data-description="<?= htmlspecialchars($noteDescription, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Mettre à la corbeille</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canManageNotes): ?>
<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.js-confirm-delete-note').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const description = form.dataset.description || 'cette note';
            if (!window.confirm('Déplacer la note de ' + description + ' dans la corbeille ?')) {
                event.preventDefault();
            }
        });
    });
</script>
<?php endif; ?>

<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
