<?php
$breadcrumbs = (array) ($breadcrumbs ?? []);
if ($breadcrumbs !== []):
?>
<nav aria-label="Fil d’Ariane" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <?php $isCurrent = $index === array_key_last($breadcrumbs); ?>
            <li class="breadcrumb-item<?= $isCurrent ? ' active' : '' ?>">
                <?php if (!$isCurrent && isset($crumb['url'])): ?>
                    <a href="<?= htmlspecialchars((string) $crumb['url'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $crumb['label'], ENT_QUOTES, 'UTF-8') ?></a>
                <?php else: ?>
                    <span<?= $isCurrent ? ' aria-current="page"' : '' ?>><?= htmlspecialchars((string) ($crumb['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>
