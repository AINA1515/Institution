<?php
$title = 'Emploi du temps';
require __DIR__ . '/../Auth/partials/auth_header.php';

$schedule = (array) ($schedule ?? []);
$scope = (string) ($scope ?? '');
$isAdmin = (bool) ($isAdmin ?? false);
$classes = (array) ($classes ?? []);
$selectedClassId = (int) ($selectedClassId ?? 0);

$days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$byDay = array_fill_keys($days, []);
foreach ($schedule as $lesson) {
    $day = (string) ($lesson['jour'] ?? '');
    if (array_key_exists($day, $byDay)) {
        $byDay[$day][] = $lesson;
    }
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h4 mb-1">Mon emploi du temps</h1>
        <p class="text-muted mb-0"><?= htmlspecialchars($scope, ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    <?php if ($isAdmin && $selectedClassId > 0): ?><a class="btn btn-dark btn-sm" href="/emploi-du-temps/ajouter?classe=<?= $selectedClassId ?>">Ajouter un créneau</a><?php endif; ?>
</div>

<?php if ($isAdmin): ?>
    <form method="get" action="/emploi-du-temps" class="card card-body shadow-sm mb-4">
        <div class="row align-items-end g-2">
            <div class="col-12 col-md-8">
                <label class="form-label" for="classe">Afficher l’emploi du temps de la classe</label>
                <select class="form-select" id="classe" name="classe" required>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?= (int) $class['id_classe'] ?>" <?= $selectedClassId === (int) $class['id_classe'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $class['nom_classe'] . ' — ' . (string) $class['annee_scolaire'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4"><button class="btn btn-primary w-100" type="submit">Afficher la classe</button></div>
        </div>
    </form>
<?php endif; ?>

<?php if ($schedule === []): ?>
    <div class="alert alert-info">Aucun cours n’est prévu pour votre profil.</div>
<?php else: ?>
    <?php $filterTarget = '.list-group-item'; require __DIR__ . '/partials/list_filter.php'; ?>
    <div class="row g-3">
        <?php foreach ($days as $day): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <section class="card shadow-sm h-100">
                    <div class="card-header bg-dark text-white fw-semibold"><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="card-body p-0">
                        <?php if ($byDay[$day] === []): ?>
                            <p class="text-muted small text-center my-4">Aucun cours</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($byDay[$day] as $lesson): ?>
                                    <?php
                                    $teacher = trim((string) ($lesson['prof_prenom'] ?? '') . ' ' . (string) ($lesson['prof_nom'] ?? ''));
                                    ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between gap-2">
                                            <strong><?= htmlspecialchars((string) ($lesson['heure_debut'] ?? '') . ' – ' . (string) ($lesson['heure_fin'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="badge text-bg-light">Classe : <?= htmlspecialchars((string) ($lesson['nom_classe'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="mt-2">
                                            <div class="fw-semibold"><?= htmlspecialchars((string) ($lesson['matiere_nom'] ?? 'Matière'), ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="small text-muted">
                                                <?= htmlspecialchars((string) ($lesson['matiere_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                <?php if ($teacher !== ''): ?> · <?= htmlspecialchars($teacher, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                            </div>
                                            <?php if (($lesson['nom_classe'] ?? '') !== ''): ?>
                                                <div class="small text-muted">Classe : <?= htmlspecialchars((string) $lesson['nom_classe'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php endif; ?>
                                            <?php if ($isAdmin): ?>
                                                <div class="mt-2">
                                                    <a class="btn btn-sm btn-outline-dark" href="/emploi-du-temps/<?= (int) $lesson['id_emploi'] ?>/modifier">Modifier</a>
                                                    <form method="post" action="/emploi-du-temps/<?= (int) $lesson['id_emploi'] ?>/supprimer" class="d-inline confirm-delete" data-confirm="Confirmer la suppression définitive de ce créneau ?">
                                                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/pagination.php'; ?>

<?php if ($isAdmin): ?>
<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
document.querySelectorAll('.confirm-delete').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(form.dataset.confirm || 'Confirmer la suppression ?')) event.preventDefault();
    });
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
