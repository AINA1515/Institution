<?php
$classe = $classe ?? []; $edit = (bool) ($edit ?? false); $profiles = (array) ($profiles ?? []);
$errors = (array) ($errors ?? []);
$fieldError = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$title = $edit ? 'Modifier une classe' : 'Ajouter une classe';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Classes', 'url' => '/classes'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
?>
<div class="row justify-content-center"><div class="col-12 col-lg-8"><div class="card shadow-sm"><div class="card-body p-4">
<h1 class="h4 mb-4"><?= $title ?></h1>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>
<form method="post" action="<?= $edit ? '/classes/' . (int) $classe['id_classe'] . '/modifier' : '/classes/ajouter' ?>">
<?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="nom_classe">Nom de la classe</label><input class="form-control" id="nom_classe" name="nom_classe" required value="<?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= $fieldError('nom_classe') ?></div>
<div class="col-md-6"><label class="form-label" for="niveau">Niveau</label><input class="form-control" id="niveau" name="niveau" required value="<?= htmlspecialchars((string) ($classe['niveau'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= $fieldError('niveau') ?></div>
<div class="col-md-6"><label class="form-label" for="annee_scolaire">Année scolaire</label><input class="form-control" id="annee_scolaire" name="annee_scolaire" required placeholder="2026-2027" value="<?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= $fieldError('annee_scolaire') ?></div>
<?php foreach ([['id_direction', 'Direction'], ['id_prof_principal', 'Professeur principal']] as [$field, $label]): ?><div class="col-md-6"><label class="form-label" for="<?= $field ?>"><?= $label ?></label><select class="form-select" id="<?= $field ?>" name="<?= $field ?>"><option value="">— Aucun —</option><?php foreach ($profiles as $profile): ?><option value="<?= (int) $profile['id_personne'] ?>" <?= (int) ($classe[$field] ?? 0) === (int) $profile['id_personne'] ? 'selected' : '' ?>><?= htmlspecialchars(trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? '')) . ' — ' . (string) ($profile['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div><?php endforeach; ?>
</div><div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-outline-secondary" href="/classes">Annuler</a></div></form>
</div></div></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
