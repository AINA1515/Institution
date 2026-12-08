<?php
$lesson = $lesson ?? []; $edit = (bool) ($edit ?? false);
$classes = (array) ($classes ?? []); $subjects = (array) ($subjects ?? []); $teachers = (array) ($teachers ?? []);
$title = $edit ? 'Modifier un créneau' : 'Ajouter un créneau';
require __DIR__ . '/../Auth/partials/auth_header.php';
$selected = static fn (string $key, $value): string => (string) ($lesson[$key] ?? '') === (string) $value ? 'selected' : '';
?>
<div class="row justify-content-center"><div class="col-12 col-lg-8"><div class="card shadow-sm"><div class="card-body p-4">
<h1 class="h4 mb-4"><?= $title ?></h1>
<form method="post" action="<?= $edit ? '/emploi-du-temps/' . (int) $lesson['id_emploi'] . '/modifier' : '/emploi-du-temps/ajouter' ?>">
<?= $csrfField ?><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="id_classe">Classe</label><select class="form-select" id="id_classe" name="id_classe" required><option value="">— Choisir —</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id_classe'] ?>" <?= $selected('id_classe', $class['id_classe']) ?>><?= htmlspecialchars((string) $class['nom_classe'] . ' — ' . (string) $class['annee_scolaire'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="id_matiere">Matière</label><select class="form-select" id="id_matiere" name="id_matiere" required><option value="">— Choisir —</option><?php foreach ($subjects as $subject): ?><option value="<?= (int) $subject['id_matiere'] ?>" <?= $selected('id_matiere', $subject['id_matiere']) ?>><?= htmlspecialchars((string) $subject['code'] . ' — ' . (string) $subject['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="id_prof">Professeur</label><select class="form-select" id="id_prof" name="id_prof" required><option value="">— Choisir —</option><?php foreach ($teachers as $teacher): ?><option value="<?= (int) $teacher['id_personne'] ?>" <?= $selected('id_prof', $teacher['id_personne']) ?>><?= htmlspecialchars(trim((string) ($teacher['prenom'] ?? '') . ' ' . (string) ($teacher['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label" for="jour">Jour</label><select class="form-select" id="jour" name="jour" required><?php foreach (['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'] as $day): ?><option <?= $selected('jour', $day) ?>><?= $day ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label" for="heure_debut">Heure de début</label><input class="form-control" type="time" id="heure_debut" name="heure_debut" required value="<?= htmlspecialchars((string) ($lesson['heure_debut'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-4"><label class="form-label" for="heure_fin">Heure de fin</label><input class="form-control" type="time" id="heure_fin" name="heure_fin" required value="<?= htmlspecialchars((string) ($lesson['heure_fin'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-4"><label class="form-label" for="salle">Salle</label><input class="form-control" id="salle" name="salle" value="<?= htmlspecialchars((string) ($lesson['salle'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
<div class="col-md-6"><label class="form-label" for="annee_scolaire">Année scolaire</label><input class="form-control" id="annee_scolaire" name="annee_scolaire" required placeholder="2026-2027" value="<?= htmlspecialchars((string) ($lesson['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
</div><div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn btn-outline-secondary" href="/emploi-du-temps">Annuler</a></div></form>
</div></div></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
