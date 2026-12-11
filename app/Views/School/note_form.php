<?php
$note = $note ?? [];
$edit = (bool) ($edit ?? false);
$errors = (array) ($errors ?? []);
$fieldError = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$students = (array) ($students ?? []);
$subjects = (array) ($subjects ?? []);
$noteId = (int) ($note['id_note'] ?? 0);
$title = $edit ? 'Modifier une note' : 'Ajouter une note';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Notes', 'url' => '/notes'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
$types = ['Devoir' => 'Devoir', 'Examen' => 'Examen', 'Controle' => 'Contrôle', 'Projet' => 'Projet'];
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-4"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div>
                <?php endif; ?>

                <form method="post" action="<?= $edit ? '/notes/' . $noteId . '/modifier' : '/notes/ajouter' ?>">
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_personne" class="form-label">Élève</label>
                            <select class="form-select" id="id_personne" name="id_personne" required>
                                <option value="">Choisir un élève</option>
                                <?php foreach ($students as $student): ?>
                                    <?php $studentId = (int) ($student['id_personne'] ?? 0); ?>
                                    <?php $studentName = trim((string) ($student['prenom'] ?? '') . ' ' . (string) ($student['nom'] ?? '')); ?>
                                    <option value="<?= $studentId ?>" <?= (int) ($note['id_personne'] ?? 0) === $studentId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(($studentName !== '' ? $studentName : (string) ($student['email'] ?? 'Élève')) . ' — ' . (string) ($student['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('id_personne') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="id_matiere" class="form-label">Matière</label>
                            <select class="form-select" id="id_matiere" name="id_matiere" required>
                                <option value="">Choisir une matière</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <?php $subjectId = (int) ($subject['id_matiere'] ?? 0); ?>
                                    <option value="<?= $subjectId ?>" <?= (int) ($note['id_matiere'] ?? 0) === $subjectId ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) ($subject['code'] ?? '') . ' — ' . (string) ($subject['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('id_matiere') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="valeur" class="form-label">Note sur 20</label>
                            <input type="number" class="form-control" id="valeur" name="valeur" min="0" max="20" step="0.01" required
                                   value="<?= htmlspecialchars((string) ($note['valeur'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= $fieldError('valeur') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="type_eval" class="form-label">Type d’évaluation</label>
                            <select class="form-select" id="type_eval" name="type_eval" required>
                                <?php foreach ($types as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($note['type_eval'] ?? 'Devoir') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('type_eval') ?>
                        </div>
                        <div class="col-md-6">
                            <label for="date_eval" class="form-label">Date de l’évaluation</label>
                            <input type="date" class="form-control" id="date_eval" name="date_eval" required
                                   value="<?= htmlspecialchars((string) ($note['date_eval'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <?= $fieldError('date_eval') ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary"><?= $edit ? 'Enregistrer' : 'Ajouter la note' ?></button>
                        <a class="btn btn-outline-secondary" href="/notes">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
