<?php
$title = 'Profil';
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Profil']];
require __DIR__ . '/partials/breadcrumb.php';

$user = $user ?? [];
$profile = $profile ?? [];
$classes = $classes ?? [];
$reservations = (array) ($reservations ?? []);
$canEdit = $canEdit ?? false;
$accessRole = $accessRole ?? 'aucun';

$currentRoles = array_map(static fn ($role): string => strtolower((string) $role), (array) ($user['roles'] ?? []));
$isAdmin = in_array('admin', $currentRoles, true);
$isProf = in_array('prof', $currentRoles, true);
$canOpenClasses = $isAdmin || $isProf;

$personId = (int) ($profile['id_personne'] ?? 0);
$isOwnProfile = (int) ($user['id_personne'] ?? 0) === $personId;
$name = trim((string) ($profile['prenom'] ?? '') . ' ' . (string) ($profile['nom'] ?? ''));
$backLink = $isAdmin ? '/utilisateurs' : ($isProf ? '/eleves' : '/tableau-de-bord');
$backLabel = $isAdmin ? 'Retour aux utilisateurs' : ($isProf ? 'Retour aux élèves' : 'Retour au tableau de bord');
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-9">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h1 class="h4 mb-1"><?= htmlspecialchars($name !== '' ? $name : 'Profil', ENT_QUOTES, 'UTF-8') ?></h1>
                        <p class="text-muted mb-0">Profil #<?= $personId ?></p>
                    </div>
                    <?php if ($canEdit): ?>
                        <a class="btn btn-primary btn-sm" href="/profil/<?= $personId ?>/modifier">Modifier</a>
                        <a class="btn btn-outline-dark btn-sm" href="/profil/<?= $personId ?>/mot-de-passe">Changer le mot de passe</a>
                    <?php endif; ?>
                </div>

                <dl class="row mb-4">
                    <dt class="col-sm-4">E-mail</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['email'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Téléphone</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['telephone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Adresse</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['adresse'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Matricule</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['matricule'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Poste</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['poste'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Spécialité</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars((string) ($profile['specialite'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Rôles</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars(implode(', ', (array) ($profile['roles'] ?? [])) ?: '—', ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Classe(s)</dt>
                    <dd class="col-sm-8">
                        <?php if ((array) $classes === []): ?>
                            —
                        <?php else: ?>
                            <?php foreach ((array) $classes as $classe): ?>
                                <?php $classeId = (int) ($classe['id_classe'] ?? 0); ?>
                                <?php if ($canOpenClasses): ?>
                                    <a href="/classes/<?= $classeId ?>"><?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?></a>
                                <?php else: ?>
                                    <?= htmlspecialchars((string) ($classe['nom_classe'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                                <span class="text-muted small">(<?= htmlspecialchars((string) ($classe['annee_scolaire'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</span><?= $classe !== end($classes) ? ', ' : '' ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </dd>
                </dl>

                <?php if ($isOwnProfile && empty($profile['email_verified_at'])): ?>
                    <div class="alert alert-warning">
                        <strong>Adresse e-mail non vérifiée.</strong>
                        <form method="post" action="/verifier-email/renvoyer" class="d-inline ms-2">
                            <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                            <input type="hidden" name="email" value="<?= htmlspecialchars((string) ($profile['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button class="btn btn-sm btn-outline-dark" type="submit">Renvoyer le lien</button>
                        </form>
                    </div>
                <?php elseif (!empty($profile['email_verified_at'])): ?>
                    <p class="text-success small">✓ Adresse e-mail vérifiée</p>
                <?php endif; ?>

                <h2 id="reservations" class="h5 border-top pt-3">Réservations de livres</h2>
                <?php if ($reservations === []): ?>
                    <p class="text-muted">Aucune réservation.</p>
                <?php else: ?>
                    <div class="table-responsive mb-4"><table class="table table-sm align-middle">
                        <thead><tr><th>N°</th><th>Date</th><th>Statut</th><th>Retrait avant le</th><th>Retirée/livrée le</th><th>Total</th><th></th></tr></thead>
                        <tbody><?php foreach ($reservations as $reservation): ?><tr>
                            <td>#<?= (int) $reservation['id_reservation'] ?></td>
                            <td><?= htmlspecialchars((string) $reservation['date_reservation'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $reservation['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $reservation['date_limite_retrait'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($reservation['date_retrait'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format((float) $reservation['total'], 0, ',', ' ') ?> Ar</td>
                            <td>
                                <a class="btn btn-sm btn-outline-dark" href="/reservations/<?= (int) $reservation['id_reservation'] ?>/confirmation">Détails</a>
                                <?php if (in_array((string) $reservation['statut'], ['brouillon', 'confirmee'], true)): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="/reservations/<?= (int) $reservation['id_reservation'] ?>/modifier">Modifier</a>
                                    <form method="post" action="/reservations/<?= (int) $reservation['id_reservation'] ?>/supprimer" class="d-inline js-delete-reservation" data-number="<?= (int) $reservation['id_reservation'] ?>">
                                        <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr><?php endforeach; ?></tbody>
                    </table></div>
                <?php endif; ?>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($backLink, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?></a>
                    <?php if ($isAdmin || $isProf): ?>
                        <a class="btn btn-outline-primary" href="/notes">Voir les notes</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
document.querySelectorAll('.js-delete-reservation').forEach(function (form) { form.addEventListener('submit', function (event) { if (!window.confirm('Voulez-vous supprimer la réservation n°' + form.dataset.number + ' ?')) event.preventDefault(); }); });
</script>
