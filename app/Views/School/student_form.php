<?php
$student = $student ?? []; $edit = (bool) ($edit ?? false);
$errors = (array) ($errors ?? []);
$fieldError = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$title = $edit ? 'Modifier un élève' : 'Ajouter un élève';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Élèves', 'url' => '/eleves'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
$value = static fn (string $key): string => htmlspecialchars((string) ($student[$key] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<div class="row justify-content-center"><div class="col-12 col-lg-8"><div class="card shadow-sm"><div class="card-body p-4">
<h1 class="h4 mb-4"><?= $title ?></h1>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>
<form method="post" action="<?= $edit ? '/eleves/' . (int) $student['id_personne'] . '/modifier' : '/eleves/ajouter' ?>">
<?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input class="form-control" id="prenom" name="prenom" required value="<?= $value('prenom') ?>"><?= $fieldError('prenom') ?></div>
<div class="col-md-6"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" name="nom" required value="<?= $value('nom') ?>"><?= $fieldError('nom') ?></div>
<div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" required value="<?= $value('email') ?>"><?= $fieldError('email') ?></div>
<div class="col-md-6"><label class="form-label" for="password">Mot de passe<?= $edit ? ' (laisser vide pour conserver)' : '' ?></label><input class="form-control" type="password" id="password" name="password" <?= $edit ? '' : 'required' ?> minlength="8"><?= $fieldError('password') ?></div>
<div class="col-md-6"><label class="form-label" for="matricule">Matricule</label><input class="form-control" id="matricule" name="matricule" value="<?= $value('matricule') ?>"><?= $fieldError('matricule') ?></div>
<div class="col-md-6"><label class="form-label" for="date_naissance">Date de naissance</label><input class="form-control" type="date" id="date_naissance" name="date_naissance" value="<?= $value('date_naissance') ?>"></div>
<div class="col-md-4"><label class="form-label" for="sexe">Sexe</label><select class="form-select" id="sexe" name="sexe"><option value="">—</option><option value="F" <?= ($student['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>F</option><option value="M" <?= ($student['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>M</option></select></div>
<div class="col-md-8"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" id="telephone" name="telephone" value="<?= $value('telephone') ?>"></div>
<div class="col-12"><label class="form-label" for="adresse">Adresse</label><input class="form-control" id="adresse" name="adresse" value="<?= $value('adresse') ?>"></div>
</div><div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-outline-secondary" href="/eleves">Annuler</a></div>
</form></div></div></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
