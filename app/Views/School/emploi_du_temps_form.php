<?php
$lesson = $lesson ?? []; $edit = (bool) ($edit ?? false);
$errors = (array) ($errors ?? []);
$fieldError = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$classes = (array) ($classes ?? []); $subjects = (array) ($subjects ?? []); $teachers = (array) ($teachers ?? []);
$title = $edit ? 'Modifier un créneau' : 'Ajouter un créneau';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Emploi du temps', 'url' => '/emploi-du-temps'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
$selected = static fn (string $key, $value): string => (string) ($lesson[$key] ?? '') === (string) $value ? 'selected' : '';
?>
<div class="row justify-content-center"><div class="col-12 col-lg-8"><div class="card shadow-sm"><div class="card-body p-4">
<h1 class="h4 mb-4"><?= $title ?></h1>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>
<form method="post" action="<?= $edit ? '/emploi-du-temps/' . (int) $lesson['id_emploi'] . '/modifier' : '/emploi-du-temps/ajouter' ?>">
<?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?><input type="hidden" name="id_classe" value="<?= (int) ($lesson['id_classe'] ?? 0) ?>"><input type="hidden" name="annee_scolaire" value="<?= htmlspecialchars((string) ($lesson['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><div class="row g-3">
<?php if (isset($errors['id_classe'])): ?><div class="col-12"><div class="invalid-feedback d-block"><?= htmlspecialchars((string) $errors['id_classe'], ENT_QUOTES, 'UTF-8') ?></div></div><?php endif; ?>
<div class="col-md-6"><label class="form-label" for="id_matiere">Matière</label><select class="form-select" id="id_matiere" name="id_matiere" required><option value="">— Choisir —</option><?php foreach ($subjects as $subject): ?><option value="<?= (int) $subject['id_matiere'] ?>" <?= $selected('id_matiere', $subject['id_matiere']) ?>><?= htmlspecialchars((string) $subject['code'] . ' — ' . (string) $subject['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?= $fieldError('id_matiere') ?></div>
<div class="col-md-6"><label class="form-label" for="id_prof">Professeur</label><select class="form-select" id="id_prof" name="id_prof" required><option value="">— Choisir —</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id_personne'] ?>" <?= $selected('id_prof', $teacher['id_personne']) ?>><?= htmlspecialchars(trim((string) ($teacher['prenom'] ?? '') . ' ' . (string) ($teacher['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?= $fieldError('id_prof') ?></div>
<div class="col-md-6"><label class="form-label" for="jour">Jour</label><select class="form-select" id="jour" name="jour" required><?php foreach (['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'] as $day): ?><option <?= $selected('jour', $day) ?>><?= $day ?></option><?php endforeach; ?></select><?= $fieldError('jour') ?></div>
<div class="col-md-4"><label class="form-label" for="heure_debut">Heure de début</label><input class="form-control" type="time" id="heure_debut" name="heure_debut" required value="<?= htmlspecialchars((string) ($lesson['heure_debut'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= $fieldError('heure_debut') ?></div>
<div class="col-md-4"><label class="form-label" for="heure_fin">Heure de fin</label><input class="form-control" type="time" id="heure_fin" name="heure_fin" required value="<?= htmlspecialchars((string) ($lesson['heure_fin'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= $fieldError('heure_fin') ?></div>
</div><div class="d-flex gap-2 mt-4"><button class="btn btn-dark" type="submit">Enregistrer</button><a class="btn btn-outline-secondary" href="/emploi-du-temps">Annuler</a></div></form>
</div></div></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
