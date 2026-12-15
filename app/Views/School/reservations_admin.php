<?php
$title = 'Gestion des réservations';
require __DIR__ . '/../Auth/partials/auth_header.php';
$reservations = (array) ($reservations ?? []);
$statusLabels = [
    'brouillon' => 'Brouillon',
    'confirmee' => 'Confirmée',
    'retiree' => 'Retirée',
    'annulee' => 'Annulée',
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Gestion des réservations</h1>
    <p class="text-muted mb-0">Finalisez les réservations retirées par le client ou annulez-les si nécessaire.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Retrait avant le</th>
                    <th>Date retrait/livraison</th>
                    <th>Livres</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reservations === []): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Aucune réservation.</td></tr>
                <?php endif; ?>
                <?php foreach ($reservations as $reservation): ?>
                    <?php
                    $reservationId = (int) $reservation['id_reservation'];
                    $clientName = trim((string) ($reservation['prenom'] ?? '') . ' ' . (string) ($reservation['nom'] ?? ''));
                    $canCancel = in_array($reservation['statut'], ['brouillon', 'confirmee'], true);
                    $canRetire = $reservation['statut'] === 'confirmee';
                    ?>
                    <tr>
                        <td>#<?= $reservationId ?></td>
                        <td>
                            <?= htmlspecialchars($clientName !== '' ? $clientName : (string) $reservation['email'], ENT_QUOTES, 'UTF-8') ?>
                            <div class="small text-muted"><?= htmlspecialchars((string) $reservation['email'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td><?= htmlspecialchars((string) $reservation['date_reservation'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $reservation['date_limite_retrait'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($reservation['date_retrait'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $reservation['nb_lignes'] ?></td>
                        <td><?= number_format((float) $reservation['total'], 0, ',', ' ') ?> Ar</td>
                        <td>
                            <?= htmlspecialchars($statusLabels[$reservation['statut']] ?? (string) $reservation['statut'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($reservation['motif_annulation'] !== null): ?>
                                <div class="small text-muted"><?= $reservation['motif_annulation'] === 'admin' ? 'par le gestionnaire' : htmlspecialchars((string) $reservation['motif_annulation'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($reservation['statut'] === 'confirmee'): ?>
                                <form method="post" action="/gestion/reservations/<?= $reservationId ?>/retirer" class="d-inline js-retire-reservation" data-number="<?= $reservationId ?>">
                                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                    <input class="form-control form-control-sm d-inline-block" style="width: 175px" type="datetime-local" name="date_retrait" title="Facultatif : maintenant par défaut">
                                    <button type="submit" class="btn btn-sm btn-outline-success">Retirée/livrée</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($canCancel): ?>
                                <form method="post" action="/gestion/reservations/<?= $reservationId ?>/annuler"
                                      class="d-inline js-cancel-reservation" data-number="<?= $reservationId ?>">
                                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.js-cancel-reservation').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm('Voulez-vous supprimer la réservation n°' + form.dataset.number + ' ? Le stock réservé sera remis en disponibilité.')) {
                event.preventDefault();
            }
        });
    });
    document.querySelectorAll('.js-retire-reservation').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm('Finaliser la réservation n°' + form.dataset.number + ' comme retirée/livrée ?')) event.preventDefault();
        });
    });
</script>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
