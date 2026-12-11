<?php
$title = 'Modifier le profil';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Profil', 'url' => '/profil/' . (int) ($profile['id_personne'] ?? 0)], ['label' => 'Modifier le profil']];
require __DIR__ . '/partials/breadcrumb.php';

$profile = $profile ?? [];
$personId = (int) ($profile['id_personne'] ?? 0);
$pendingEmail = $pendingEmail ?? null;
$canChangeOwnEmail = (int) ($currentUser['id_personne'] ?? 0) === $personId;
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Modifier le profil #<?= $personId ?></h1>

                <p class="small text-muted">
                    Seuls le nom, le prénom, le téléphone et l’adresse sont modifiables.
                    Le rôle, l’e-mail et le mot de passe ne sont jamais acceptés par cette action.
                </p>

                <form method="post" action="/profil/<?= $personId ?>/modifier" novalidate>
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>

                    <div class="mb-3">
                        <label for="prenom" class="form-label">Prénom</label>
                        <input type="text" class="form-control" id="prenom" name="prenom" maxlength="255"
                               value="<?= htmlspecialchars((string) ($profile['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom" maxlength="255"
                               value="<?= htmlspecialchars((string) ($profile['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="text" class="form-control" id="telephone" name="telephone" maxlength="255"
                               value="<?= htmlspecialchars((string) ($profile['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <input type="text" class="form-control" id="adresse" name="adresse" maxlength="255"
                               value="<?= htmlspecialchars((string) ($profile['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                        <a class="btn btn-outline-secondary" href="/profil/<?= $personId ?>">Annuler</a>
                    </div>
                </form>

                <?php if ($canChangeOwnEmail): ?>
                    <hr class="my-4">
                    <h2 class="h5">Changer mon adresse e-mail</h2>
                    <p class="small text-muted">L’adresse actuelle reste active jusqu’à ce que vous confirmiez la nouvelle adresse reçue par e-mail.</p>
                    <?php if (is_string($pendingEmail) && $pendingEmail !== ''): ?>
                        <div class="alert alert-info" role="status">
                            Confirmation en attente pour <strong><?= htmlspecialchars($pendingEmail, ENT_QUOTES, 'UTF-8') ?></strong>.
                            Vous pouvez renvoyer le lien en soumettant à nouveau cette adresse.
                        </div>
                    <?php endif; ?>
                    <form method="post" action="/profil/<?= $personId ?>/changer-email" class="row g-2">
                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                        <div class="col-12 col-md-8">
                            <label for="new-email" class="form-label">Nouvelle adresse e-mail</label>
                            <input class="form-control" type="email" id="new-email" name="email" required maxlength="255"
                                   autocomplete="email" value="<?= htmlspecialchars((string) $pendingEmail, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-12 col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-outline-primary w-100">Envoyer le lien de confirmation</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
