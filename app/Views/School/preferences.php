<?php
$title = 'Préférences';
$preferences = (array) ($preferences ?? []);
$langue = (string) ($preferences['langue'] ?? 'fr');
$notifications = (int) ($preferences['notifications_active'] ?? 1) === 1;
require __DIR__ . '/../Auth/partials/auth_header.php';
?>
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="card shadow-sm"><div class="card-body p-4">
            <h1 class="h4 mb-3">Préférences</h1>
            <p class="text-muted">Ces choix sont enregistrés sur votre compte et restent disponibles après reconnexion.</p>
            <form method="post" action="/preferences">
                <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                <div class="mb-3">
                    <label class="form-label" for="langue">Langue / Language</label>
                    <select class="form-select" id="langue" name="langue" required>
                        <option value="fr" <?= $langue === 'fr' ? 'selected' : '' ?>>Français</option>
                        <option value="en" <?= $langue === 'en' ? 'selected' : '' ?>>English</option>
                    </select>
                </div>
                <div class="form-check mb-4">
                    <input type="hidden" name="notifications_active" value="0">
                    <input class="form-check-input" type="checkbox" id="notifications_active" name="notifications_active" value="1" <?= $notifications ? 'checked' : '' ?>>
                    <label class="form-check-label" for="notifications_active">Recevoir les notifications</label>
                </div>
                <button class="btn btn-primary" type="submit">Enregistrer</button>
                <a class="btn btn-outline-secondary" href="/tableau-de-bord">Annuler</a>
            </form>
        </div></div>
    </div>
</div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
