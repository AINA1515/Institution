<?php
$mode = $mode ?? 'create';
$profile = $profile ?? [];
$roles = $roles ?? [];
$errors = $errors ?? [];
$fieldError = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$profileRoles = (array) ($profile['roles'] ?? []);
$selectedRole = $selectedRole ?? ($profileRoles[0] ?? 'eleve');
$userId = (int) ($profile['id_personne'] ?? 0);
$isEdit = $mode === 'edit';
$title = $isEdit ? 'Modifier un utilisateur' : 'Créer un utilisateur';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Utilisateurs', 'url' => '/utilisateurs'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div>
                <?php endif; ?>

                <form method="post" action="<?= $isEdit ? '/utilisateurs/' . $userId . '/modifier' : '/utilisateurs/ajouter' ?>">
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="254" required
                               value="<?= htmlspecialchars((string) ($profile['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= $fieldError('email') ?>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="prenom" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" maxlength="255" required
                                   value="<?= htmlspecialchars((string) ($profile['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= $fieldError('prenom') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" maxlength="255" required
                                   value="<?= htmlspecialchars((string) ($profile['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= $fieldError('nom') ?>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="telephone" class="form-label">Téléphone</label>
                            <input type="text" class="form-control" id="telephone" name="telephone" maxlength="255"
                                   value="<?= htmlspecialchars((string) ($profile['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= $fieldError('telephone') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="role" class="form-label">Rôle</label>
                            <select class="form-select" id="role" name="role" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= htmlspecialchars((string) $role['code'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $selectedRole === $role['code'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) $role['libelle'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('role') ?>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse</label>
                        <input type="text" class="form-control" id="adresse" name="adresse" maxlength="255"
                               value="<?= htmlspecialchars((string) ($profile['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= $fieldError('adresse') ?>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe<?= $isEdit ? ' (laisser vide pour ne pas le modifier)' : '' ?></label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="128"
                               autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
                        <?= $fieldError('password') ?>
                        <div class="form-text">Au moins 8 caractères, avec une lettre et un chiffre.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer l’utilisateur' ?></button>
                        <a class="btn btn-outline-secondary" href="/utilisateurs">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
