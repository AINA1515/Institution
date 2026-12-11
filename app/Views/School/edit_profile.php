<?php
$title = 'Modifier le profil';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Profil', 'url' => '/profil/' . (int) ($profile['id_personne'] ?? 0)], ['label' => 'Modifier le profil']];
require __DIR__ . '/partials/breadcrumb.php';

$profile = $profile ?? [];
$personId = (int) ($profile['id_personne'] ?? 0);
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
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
