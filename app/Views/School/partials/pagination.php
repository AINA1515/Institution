<?php if (($pagination['pages'] ?? 1) > 1): ?>
<nav class="p-3" aria-label="Pagination"><ul class="pagination pagination-sm justify-content-center mb-0">
<?php for ($page = 1; $page <= (int) $pagination['pages']; $page++): ?>
<?php $query = $_GET; $query['page'] = $page; ?>
<li class="page-item <?= $page === (int) $pagination['page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= htmlspecialchars(http_build_query($query), ENT_QUOTES, 'UTF-8') ?>"><?= $page ?></a></li>
<?php endfor; ?></ul></nav>
<?php endif; ?>
