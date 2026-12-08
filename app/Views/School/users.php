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
    <a class="btn btn-outline-secondary btn-sm" href="/tableau-de-bord">Retour au tableau de bord</a>
</div>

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
                                <a class="btn btn-sm btn-outline-primary" href="/profil/<?= $profileId ?>">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
