<?php
$reservation = $reservation ?? [];
$lines = (array) ($lines ?? []);
$statusHistory = (array) ($statusHistory ?? []);
$status = (string) ($reservation['statut'] ?? 'confirmee');
$cancellationReason = (string) ($reservation['motif_annulation'] ?? '');
$statusTitles = [
    'brouillon' => 'Brouillon de réservation',
    'retiree' => 'Réservation retirée',
    'annulee' => 'Réservation annulée',
    'confirmee' => 'Réservation confirmée',
];
$statusLabels = [
    'brouillon' => 'Brouillon',
    'confirmee' => 'Confirmée',
    'retiree' => 'Retirée',
    'annulee' => 'Annulée',
];
$title = $statusTitles[$status] ?? 'Réservation';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Réservations', 'url' => '/reservations/ajouter'], ['label' => 'Confirmation de réservation']];
require __DIR__ . '/partials/breadcrumb.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="alert <?= $status === 'annulee' ? 'alert-warning' : 'alert-success' ?>" role="status">
                    <h1 class="h4"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($status === 'brouillon'): ?>
                        <p class="mb-0">Ce brouillon ne réserve pas encore le stock.</p>
                    <?php elseif ($status === 'confirmee'): ?>
                        <p class="mb-0">Votre stock est réservé jusqu’au <?= htmlspecialchars((string) $reservation['date_limite_retrait'], ENT_QUOTES, 'UTF-8') ?>.</p>
                    <?php elseif ($status === 'retiree'): ?>
                        <p class="mb-0">Cette réservation a été marquée comme retirée<?= !empty($reservation['date_retrait']) ? ' le ' . htmlspecialchars((string) $reservation['date_retrait'], ENT_QUOTES, 'UTF-8') : '' ?>.</p>
                    <?php elseif ($cancellationReason === 'expiration'): ?>
                        <p class="mb-0">Le délai de retrait a expiré ; les livres ont été remis en stock.</p>
                    <?php elseif ($cancellationReason === 'admin'): ?>
                        <p class="mb-0">Le gestionnaire a annulé cette réservation et remis les livres en stock.</p>
                    <?php else: ?>
                        <p class="mb-0">Cette réservation a été annulée.</p>
                    <?php endif; ?>
                </div>

                <p>Réservation n°<?= (int) $reservation['id_reservation'] ?> · <?= htmlspecialchars((string) $reservation['date_reservation'], ENT_QUOTES, 'UTF-8') ?></p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Livre</th><th>Quantité</th><th class="text-end">Prix unitaire</th><th class="text-end">Sous-total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lines as $line): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars((string) $line['titre'], ENT_QUOTES, 'UTF-8') ?>
                                        <div class="small text-muted"><?= htmlspecialchars((string) $line['auteur'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td><?= (int) $line['quantite'] ?></td>
                                    <td class="text-end"><?= number_format((float) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                                    <td class="text-end"><?= number_format((float) $line['quantite'] * (float) $line['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><th colspan="3" class="text-end">Total</th><th class="text-end"><?= number_format((float) $reservation['total'], 0, ',', ' ') ?> Ar</th></tr>
                        </tfoot>
                    </table>
                </div>

                <div class="alert alert-info mb-4">
                    Le paiement se fera en magasin au retrait. Aucun paiement en ligne n’a été effectué.
                </div>

                <section class="mb-4" aria-labelledby="status-history-title">
                    <h2 class="h5" id="status-history-title">Historique des statuts</h2>
                    <?php if ($statusHistory === []): ?>
                        <p class="text-muted mb-0">Aucun changement de statut enregistré.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Utilisateur</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($statusHistory as $change): ?>
                                        <?php
                                        $actorName = trim((string) ($change['utilisateur_prenom'] ?? '') . ' ' . (string) ($change['utilisateur_nom'] ?? ''));
                                        $actorLabel = $actorName !== '' ? $actorName : (string) ($change['utilisateur_email'] ?? 'Compte supprimé ou inconnu');
                                        ?>
                                        <tr>
                                            <td class="text-nowrap"><?= htmlspecialchars((string) $change['date_changement'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= $change['ancien_statut'] === null ? 'Création' : htmlspecialchars($statusLabels[(string) $change['ancien_statut']] ?? (string) $change['ancien_statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($statusLabels[(string) $change['nouveau_statut']] ?? (string) $change['nouveau_statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($actorLabel, ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <a class="btn btn-primary" href="/reservations/ajouter">Faire une autre réservation</a>
                <a class="btn btn-outline-secondary ms-2" href="/tableau-de-bord">Retour au tableau de bord</a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
