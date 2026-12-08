<?php
$title = 'Emploi du temps';
require __DIR__ . '/../Auth/partials/auth_header.php';

$schedule = (array) ($schedule ?? []);
$scope = (string) ($scope ?? '');
$isAdmin = (bool) ($isAdmin ?? false);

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
    <?php if ($isAdmin): ?><a class="btn btn-primary btn-sm" href="/emploi-du-temps/ajouter">Ajouter un créneau</a><?php endif; ?>
</div>

<?php if ($schedule === []): ?>
    <div class="alert alert-info">Aucun cours n’est prévu pour votre profil.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($days as $day): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <section class="card shadow-sm h-100">
                    <div class="card-header bg-primary text-white fw-semibold"><?= htmlspecialchars($day, ENT_QUOTES, 'UTF-8') ?></div>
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
                                            <span class="badge text-bg-light"><?= htmlspecialchars((string) ($lesson['salle'] ?? 'Salle non définie'), ENT_QUOTES, 'UTF-8') ?></span>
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
                                                    <a class="btn btn-sm btn-outline-secondary" href="/emploi-du-temps/<?= (int) $lesson['id_emploi'] ?>/modifier">Modifier</a>
                                                    <form method="post" action="/emploi-du-temps/<?= (int) $lesson['id_emploi'] ?>/supprimer" class="d-inline confirm-delete" data-confirm="Confirmer la suppression définitive de ce créneau ?">
                                                        <?= $csrfField ?>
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
