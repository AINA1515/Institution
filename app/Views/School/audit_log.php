<?php
$title = 'Journal d’audit';
require __DIR__ . '/../Auth/partials/auth_header.php';
$pagination = (array) ($pagination ?? []);
$entries = (array) ($pagination['items'] ?? []);
$filters = (array) ($filters ?? []);
$actions = (array) ($actions ?? []);
$filterErrors = (array) ($filterErrors ?? []);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Journal d’audit</h1>
        <p class="text-muted mb-0"><?= (int) ($pagination['total'] ?? 0) ?> événement(s) enregistré(s)</p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

<?php if ($filterErrors !== []): ?>
    <div class="alert alert-warning" role="alert">
        <?php foreach ($filterErrors as $error): ?>
            <div><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="get" action="/admin/journal" class="card card-body shadow-sm mb-3">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-xl-3">
            <label class="form-label" for="filter-action">Action</label>
            <select class="form-select" id="filter-action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= htmlspecialchars((string) $action, ENT_QUOTES, 'UTF-8') ?>" <?= ($filters['action'] ?? '') === $action ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $action, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <label class="form-label" for="filter-user">Utilisateur</label>
            <input class="form-control" id="filter-user" name="user" type="search" maxlength="100"
                   placeholder="Nom, e-mail ou identifiant"
                   value="<?= htmlspecialchars((string) ($filters['user'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-6 col-xl-2">
            <label class="form-label" for="filter-date-from">Du</label>
            <input class="form-control" id="filter-date-from" name="date_from" type="date"
                   value="<?= htmlspecialchars((string) ($filters['date_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-6 col-xl-2">
            <label class="form-label" for="filter-date-to">Au</label>
            <input class="form-control" id="filter-date-to" name="date_to" type="date"
                   value="<?= htmlspecialchars((string) ($filters['date_to'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-12 col-xl-2 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-outline-secondary" href="/admin/journal">Effacer</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Acteur</th>
                    <th>Action</th>
                    <th>Cible</th>
                    <th>Détails</th>
                    <th>Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($entries === []): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Aucun événement enregistré.</td></tr>
                <?php endif; ?>
                <?php foreach ($entries as $entry): ?>
                    <?php
                    $details = json_decode((string) ($entry['details'] ?? ''), true);
                    $detailsText = is_array($details)
                        ? json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)
                        : (string) ($entry['details'] ?? '');
                    $actorName = trim((string) ($entry['actor_prenom'] ?? '') . ' ' . (string) ($entry['actor_nom'] ?? ''));
                    ?>
                    <tr>
                        <td class="text-nowrap"><?= htmlspecialchars((string) ($entry['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if (!empty($entry['actor_email'])): ?>
                                <?= htmlspecialchars($actorName !== '' ? $actorName : (string) $entry['actor_email'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($actorName !== ''): ?><div class="small text-muted"><?= htmlspecialchars((string) $entry['actor_email'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                            <?php elseif (str_starts_with((string) ($entry['action'] ?? ''), 'auth.login.')): ?>
                                Non authentifié
                            <?php else: ?>
                                Compte supprimé ou inconnu
                            <?php endif; ?>
                        </td>
                        <td><code><?= htmlspecialchars((string) ($entry['action'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td>
                            <?= htmlspecialchars((string) ($entry['entity_type'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($entry['entity_id'])): ?><div class="small text-muted">#<?= htmlspecialchars((string) $entry['entity_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </td>
                        <td style="min-width: 240px; max-width: 420px">
                            <?php if ($detailsText !== ''): ?>
                                <pre class="small mb-0 text-wrap"><?= htmlspecialchars((string) $detailsText, ENT_QUOTES, 'UTF-8') ?></pre>
                            <?php else: ?>—<?php endif; ?>
                            <?php if (!empty($entry['user_agent'])): ?><div class="small text-muted mt-1 text-break"><?= htmlspecialchars((string) $entry['user_agent'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars((string) ($entry['ip_address'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
