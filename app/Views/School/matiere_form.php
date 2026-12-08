<?php
$matiere = $matiere ?? [];
$edit = (bool) ($edit ?? false);
$errors = (array) ($errors ?? []);
$title = $edit ? 'Modifier une matière' : 'Ajouter une matière';
require __DIR__ . '/../Auth/partials/auth_header.php';
$matiereId = (int) ($matiere['id_matiere'] ?? 0);
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-4"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= $edit ? '/matieres/' . $matiereId . '/modifier' : '/matieres/ajouter' ?>">
                    <?= $csrfField ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="code" class="form-label">Code</label>
                            <input type="text" class="form-control" id="code" name="code" maxlength="50" required
                                   value="<?= htmlspecialchars((string) ($matiere['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="nom" class="form-label">Nom de la matière</label>
                            <input type="text" class="form-control" id="nom" name="nom" maxlength="255" required
                                   value="<?= htmlspecialchars((string) ($matiere['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="coefficient" class="form-label">Coefficient</label>
                            <input type="number" class="form-control" id="coefficient" name="coefficient" min="0.01" step="0.01" required
                                   value="<?= htmlspecialchars((string) ($matiere['coefficient'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="volume_horaire" class="form-label">Volume horaire (heures)</label>
                            <input type="number" class="form-control" id="volume_horaire" name="volume_horaire" min="0" step="1" required
                                   value="<?= htmlspecialchars((string) ($matiere['volume_horaire'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary" type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter la matière' ?></button>
                        <a class="btn btn-outline-secondary" href="/matieres">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
