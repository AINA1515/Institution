<?php
$p = $produit ?? []; $edit = (bool) ($edit ?? false); $cats = (array) ($categories ?? []); $errors = (array) ($errors ?? []);
$title = $edit ? 'Modifier un livre' : 'Ajouter un livre';
$error = static fn (string $field): string => isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . htmlspecialchars((string) $errors[$field], ENT_QUOTES, 'UTF-8') . '</div>' : '';
$value = static fn (string $field, $default = ''): string => htmlspecialchars((string) ($p[$field] ?? $default), ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../Auth/partials/auth_header.php';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/tableau-de-bord'], ['label' => 'Livres', 'url' => '/livres'], ['label' => $title]];
require __DIR__ . '/partials/breadcrumb.php';
?>
<div class="card shadow-sm"><div class="card-body"><h1 class="h4"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert">Veuillez corriger les champs signalés.</div><?php endif; ?>
<form method="post" action="<?= $edit ? '/livres/' . (int) $p['id_produit'] . '/modifier' : '/livres/ajouter' ?>">
<?= $csrfField ?><?= \app\Utils\FormSubmission::field() ?><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="titre">Titre</label><input id="titre" class="form-control" name="titre" required value="<?= $value('titre') ?>"><?= $error('titre') ?></div>
<div class="col-md-6"><label class="form-label" for="auteur">Auteur</label><input id="auteur" class="form-control" name="auteur" required value="<?= $value('auteur') ?>"><?= $error('auteur') ?></div>
<div class="col-md-6"><label class="form-label" for="id_categorie">Catégorie</label><select id="id_categorie" class="form-select" name="id_categorie" required><option value="">— Choisir —</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id_categorie'] ?>" <?= (int) ($p['id_categorie'] ?? 0) === (int) $c['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['nom'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?= $error('id_categorie') ?></div>
<div class="col-md-6"><label class="form-label" for="isbn">ISBN</label><input id="isbn" class="form-control" name="isbn" value="<?= $value('isbn') ?>"><?= $error('isbn') ?></div>
<div class="col-md-4"><label class="form-label" for="editeur">Éditeur</label><input id="editeur" class="form-control" name="editeur" value="<?= $value('editeur') ?>"></div>
<div class="col-md-4"><label class="form-label" for="annee_publication">Année</label><input id="annee_publication" class="form-control" type="number" name="annee_publication" value="<?= $value('annee_publication') ?>"></div>
<div class="col-md-4"><label class="form-label" for="prix">Prix</label><input id="prix" class="form-control" type="number" min="0" step="0.01" name="prix" required value="<?= $value('prix', 0) ?>"><?= $error('prix') ?></div>
<div class="col-md-4"><label class="form-label" for="stock">Stock</label><input id="stock" class="form-control" type="number" min="0" name="stock" required value="<?= $value('stock', 0) ?>"><?= $error('stock') ?></div>
<div class="col-12"><label class="form-label" for="description">Description</label><textarea id="description" class="form-control" name="description"><?= $value('description') ?></textarea></div>
</div><button class="btn btn-dark mt-3">Enregistrer</button> <a class="btn btn-outline-secondary mt-3" href="/livres">Annuler</a></form></div></div>
<?php require __DIR__ . '/../Auth/partials/auth_footer.php'; ?>
