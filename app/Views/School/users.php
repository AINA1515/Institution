<?php
$title = 'Utilisateurs';
require __DIR__ . '/../Auth/partials/auth_header.php';

$profiles = $profiles ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 mb-1">Utilisateurs</h1>
        <p class="text-muted mb-0">Tous les comptes de l’établissement.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-primary btn-sm" href="/utilisateurs/ajouter">Créer un utilisateur</a>
        <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
    </div>
</div>

<?php $filterTarget = 'tbody tr'; require __DIR__ . '/partials/list_filter.php'; ?>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>E-mail</th>
                        <th>Nom</th>
                        <th>Rôles</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array) $profiles as $profile): ?>
                        <?php $profileId = (int) ($profile['id_personne'] ?? 0); ?>
                        <tr>
                            <td><?= $profileId ?></td>
                            <td><?= htmlspecialchars((string) ($profile['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(implode(', ', (array) ($profile['roles'] ?? [])) ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a class="btn btn-sm btn-outline-secondary" href="/profil/<?= $profileId ?>">Voir</a>
                                    <a class="btn btn-sm btn-outline-primary" href="/utilisateurs/<?= $profileId ?>/modifier">Modifier</a>
                                    <form method="post" action="/utilisateurs/<?= $profileId ?>/supprimer" class="d-inline js-confirm-delete"
                                          data-user="<?= htmlspecialchars(trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.js-confirm-delete').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const user = form.dataset.user || 'cet utilisateur';
            if (!window.confirm('Confirmer la suppression de ' + user + ' ? Cette action est définitive.')) {
                event.preventDefault();
            }
        });
    });
</script>

<?php require __DIR__ . '/partials/pagination.php'; ?>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
