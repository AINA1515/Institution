<?php
$title = 'Notes';
require __DIR__ . '/../Auth/partials/auth_header.php';

$notes = $notes ?? [];
$scope = $scope ?? '';
$average = $average ?? null;
$canOpenProfiles = $canOpenProfiles ?? false;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Notes</h1>
        <p class="text-muted mb-0"><?= htmlspecialchars((string) $scope, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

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
                    </tr>
                </thead>
                <tbody>
                    <?php if ((array) $notes === []): ?>
                        <tr>
                            <td colspan="5" class="text-muted text-center py-4">Aucune note à afficher.</td>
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
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
