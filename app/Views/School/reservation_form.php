<?php
$title = 'Réserver des livres';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Livres', 'url' => '/livres'], ['label' => 'Réserver des livres']];
require __DIR__ . '/partials/breadcrumb.php';
$products = (array) ($products ?? []);
$quantities = (array) ($quantities ?? []);
$errors = (array) ($errors ?? []);
$fieldErrors = (array) ($fieldErrors ?? []);
$editId = (int) ($editId ?? 0);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1"><?= $editId > 0 ? 'Modifier la réservation' : 'Réserver des livres' ?></h1>
        <p class="text-muted mb-0">Choisissez un ou plusieurs livres et indiquez les quantités souhaitées.</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($products === []): ?>
    <div class="alert alert-info">Aucun livre n’est actuellement disponible en stock.</div>
<?php else: ?>
    <form method="post" action="<?= $editId > 0 ? '/reservations/' . $editId . '/modifier' : '/reservations/ajouter' ?>">
        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Livre</th>
                            <th>Auteur</th>
                            <th class="text-end">Prix</th>
                            <th class="text-end">Stock</th>
                            <th style="width: 150px">Quantité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $productIndex => $product): ?>
                            <?php $productId = (int) $product['id_produit']; ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars((string) $product['titre'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <div class="small text-muted"><?= htmlspecialchars((string) ($product['categorie_nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td><?= htmlspecialchars((string) $product['auteur'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-end">
                                    <?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar
                                    <input type="hidden" class="book-price" value="<?= htmlspecialchars((string) $product['prix'], ENT_QUOTES, 'UTF-8') ?>">
                                </td>
                                <td class="text-end"><?= (int) $product['stock'] ?></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm book-quantity"
                                           name="quantites[<?= $productId ?>]" min="0" max="<?= (int) $product['stock'] ?>" step="1"
                                           value="<?= htmlspecialchars((string) ($quantities[$productId] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                           aria-label="Quantité pour <?= htmlspecialchars((string) $product['titre'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?php if (isset($fieldErrors[(string) $productId])): ?><div class="invalid-feedback d-block"><?= htmlspecialchars((string) $fieldErrors[(string) $productId], ENT_QUOTES, 'UTF-8') ?></div><?php elseif ($productIndex === array_key_first($products) && $errors !== []): ?><div class="invalid-feedback d-block"><?= htmlspecialchars((string) $errors[0], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Total estimé</th>
                            <th class="text-end"><span id="reservation-total">0</span> Ar</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-body border-top">
                <p class="small text-muted">La réservation confirme la disponibilité des livres et bloque le stock. Le paiement et le retrait se font en magasin, aucun paiement en ligne n’est effectué. Le retrait est prévu sous 7 jours.</p>
                <button type="submit" class="btn btn-primary"><?= $editId > 0 ? 'Enregistrer les modifications' : 'Confirmer la réservation' ?></button>
            </div>
        </div>
    </form>
    <script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        const updateReservationEstimate = function () {
            let total = 0;
            document.querySelectorAll('.book-quantity').forEach(function (input) {
                const price = parseFloat(input.closest('tr').querySelector('.book-price').value) || 0;
                const quantity = parseInt(input.value, 10) || 0;
                total += price * quantity;
            });
            document.getElementById('reservation-total').textContent = total.toLocaleString('fr-FR');
        };
        document.querySelectorAll('.book-quantity').forEach(function (input) {
            input.addEventListener('input', updateReservationEstimate);
        });
        updateReservationEstimate();
    </script>
<?php endif; ?>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
