<?php
use app\Utils\FormSubmission;
$title = 'Changer le mot de passe';
$personId = (int) ($personId ?? 0);
$errors = (array) ($errors ?? []);
require __DIR__ . '/../Auth/partials/auth_header.php';
?>
<div class="row justify-content-center"><div class="col-12 col-lg-6"><div class="card shadow-sm"><div class="card-body p-4">
<h1 class="h4 mb-3">Changer le mot de passe</h1>
<?php if ($errors !== []): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="/profil/<?= $personId ?>/mot-de-passe">
<?= $csrfField ?><?= FormSubmission::field() ?>
<div class="mb-3"><label class="form-label" for="current_password">Ancien mot de passe</label><input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
<div class="mb-3"><label class="form-label" for="new_password">Nouveau mot de passe</label><input class="form-control" type="password" id="new_password" name="new_password" required autocomplete="new-password"></div>
<div class="mb-3"><label class="form-label" for="new_password_confirm">Confirmer le nouveau mot de passe</label><input class="form-control" type="password" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password"></div>
<button class="btn btn-dark" type="submit">Changer le mot de passe</button> <a class="btn btn-outline-secondary" href="/profil/<?= $personId ?>">Annuler</a>
</form></div></div></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
