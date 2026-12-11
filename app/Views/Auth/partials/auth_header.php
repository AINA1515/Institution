<?php

/** @var string $title */
$title = $title ?? 'Ecole Flight';
$flash = $flash ?? [];
$currentUser = $currentUser ?? null;
$csrfField = $csrfField ?? '';

$navRoles = array_map(
    static fn($role): string => strtolower((string) $role),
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
                        <li class="nav-item"><a class="nav-link" href="/tableau-de-bord">Accueil</a></li>
                        <li class="nav-item nav-menu-group">
                            <button class="nav-link nav-menu-toggle" type="button" aria-expanded="false">Mon espace <span>▾</span></button>
                            <div class="nav-menu-panel">
                                <a href="/profil">Mon profil</a>
                                <a href="/preferences">Préférences</a>
                                <a href="/profil#reservations">Mes réservations</a>
                                <a href="/notes">Mes notes</a>
                                <a href="/emploi-du-temps">Mon emploi du temps</a>
                            </div>
                        </li>
                        <?php if ($isAdmin || $isProf): ?>
                            <li class="nav-item nav-menu-group">
                                <button class="nav-link nav-menu-toggle" type="button" aria-expanded="false">Scolarité <span>▾</span></button>
                                <div class="nav-menu-panel">
                                    <?php if ($isAdmin): ?><a href="/utilisateurs">Utilisateurs</a><?php endif; ?>
                                    <a href="/eleves">Élèves</a><a href="/classes">Classes</a><a href="/matieres">Matières</a>
                                    <?php if ($isAdmin): ?><a href="/admin/journal">Journal d’audit</a><?php endif; ?>
                                    <?php if ($isAdmin): ?><a href="/admin/corbeille">Corbeille</a><?php endif; ?>
                                </div>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item nav-menu-group">
                            <button class="nav-link nav-menu-toggle" type="button" aria-expanded="false">Bibliothèque <span>▾</span></button>
                            <div class="nav-menu-panel">
                                <?php if ($isAdmin): ?><a href="/livres">Livres</a><a href="/categories">Catégories</a><?php endif; ?>
                                <a href="/reservations/ajouter">Réserver un livre</a>
                                <?php if ($isAdmin): ?><a href="/gestion/reservations">Gestion des réservations</a><?php endif; ?>
                            </div>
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
