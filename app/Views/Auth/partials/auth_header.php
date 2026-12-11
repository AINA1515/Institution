<?php
/** @var string $title */
$title = $title ?? 'Ecole Flight';
$flash = $flash ?? [];
$currentUser = $currentUser ?? null;
$csrfField = $csrfField ?? '';

$navRoles = array_map(
    static fn ($role): string => strtolower((string) $role),
    (array) ($currentUser['roles'] ?? [])
);
$isAdmin = in_array('admin', $navRoles, true);
$isProf = in_array('prof', $navRoles, true);
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$navClass = static function (string $prefix) use ($currentPath): string {
    if ($prefix === '/') {
        return $currentPath === '/' ? 'nav-link active' : 'nav-link';
    }

    return strpos($currentPath, $prefix) === 0 ? 'nav-link active' : 'nav-link';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> — Ecole Flight</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="/">Ecole Flight</a>

        <?php if ($currentUser !== null): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir la navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="<?= $navClass('/tableau-de-bord') ?>" href="/tableau-de-bord">Tableau de bord</a>
                    </li>
                    <li class="nav-item">
                        <a class="<?= $navClass('/profil') ?>" href="/profil">Mon profil</a>
                    </li>

                    <?php if ($isAdmin): ?>
                        <li class="nav-item">
                            <a class="<?= $navClass('/utilisateurs') ?>" href="/utilisateurs">Utilisateurs</a>
                        </li>
                        <li class="nav-item"><a class="<?= $navClass('/livres') ?>" href="/livres">Livres</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/categories') ?>" href="/categories">Catégories</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/gestion/reservations') ?>" href="/gestion/reservations">Réservations</a></li>
                        <li class="nav-item"><a class="<?= $navClass('/admin/journal') ?>" href="/admin/journal">Journal d’audit</a></li>
                    <?php endif; ?>

                    <?php if ($isAdmin || $isProf): ?>
                        <li class="nav-item">
                            <a class="<?= $navClass('/eleves') ?>" href="/eleves">Élèves</a>
                        </li>
                        <li class="nav-item">
                            <a class="<?= $navClass('/classes') ?>" href="/classes">Classes</a>
                        </li>
                        <li class="nav-item">
                            <a class="<?= $navClass('/matieres') ?>" href="/matieres">Matières</a>
                        </li>
                    <?php endif; ?>

                    <li class="nav-item">
                        <a class="<?= $navClass('/reservations') ?>" href="/reservations/ajouter">Réserver des livres</a>
                    </li>
                    <li class="nav-item">
                        <a class="<?= $navClass('/profil') ?>" href="/profil#reservations">Mes réservations</a>
                    </li>

                    <li class="nav-item">
                        <a class="<?= $navClass('/notes') ?>" href="/notes">Notes</a>
                    </li>
                    <li class="nav-item">
                        <a class="<?= $navClass('/emploi-du-temps') ?>" href="/emploi-du-temps">Emploi du temps</a>
                    </li>
                </ul>

                <span class="text-white-50 small d-none d-xl-inline me-3">
                    <?= htmlspecialchars((string) ($currentUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($navRoles !== []): ?>
                        · <?= htmlspecialchars(implode(', ', $navRoles), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </span>

                <form method="post" action="/deconnexion" class="m-0">
                    <?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?>
                    <button type="submit" class="btn btn-light btn-sm">Déconnexion</button>
                </form>
            </div>
        <?php else: ?>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a class="btn btn-outline-light btn-sm" href="/connexion">Connexion</a>
                <a class="btn btn-light btn-sm" href="/inscription">Inscription</a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<main class="container py-5">
    <div id="action-loading" class="alert alert-info d-inline-flex align-items-center gap-2 py-2 px-3 position-fixed top-0 start-50 translate-middle-x mt-3 shadow"
         role="status" aria-live="polite" aria-atomic="true" hidden>
        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
        <span id="action-loading-text">Chargement en cours…</span>
    </div>
    <div class="d-flex justify-content-end gap-2 mb-3" role="group" aria-label="Navigation de la page">
        <button class="btn btn-outline-secondary btn-sm" id="page-back" type="button" aria-label="Revenir à la page précédente">
            <span aria-hidden="true">←</span> Retour
        </button>
        <button class="btn btn-outline-secondary btn-sm" id="page-refresh" type="button" aria-label="Actualiser cette page">
            <span aria-hidden="true">↻</span> Actualiser
        </button>
    </div>
    <?php foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $type => $class): ?>
        <?php if (empty($flash[$type]) === false): ?>
            <?php foreach ((array) $flash[$type] as $message): ?>
                <div class="alert alert-<?= $class ?> alert-dismissible fade show flash-message" role="alert">
                    <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endforeach; ?>
