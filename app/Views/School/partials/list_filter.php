<div class="card card-body shadow-sm mb-3">
    <label class="form-label mb-1" for="list-filter">Filtrer la liste</label>
    <input class="form-control list-filter" id="list-filter" type="search" placeholder="Rechercher..." data-filter-target="<?= htmlspecialchars((string) ($filterTarget ?? 'tbody tr'), ENT_QUOTES, 'UTF-8') ?>">
</div>
<script nonce="<?= htmlspecialchars((string) ($cspNonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
(function () {
    var filterCard = document.currentScript.previousElementSibling;
    function initFilter() {
        var input = filterCard.querySelector('.list-filter');
        var target = input.dataset.filterTarget;
        var elements = Array.from(document.querySelectorAll(target));
        var container = elements.length ? elements[0].parentElement : null;
        var emptyMessage = document.createElement(container && container.tagName === 'TBODY' ? 'tr' : 'div');
        emptyMessage.className = 'text-muted text-center py-3 filter-empty d-none';
        if (emptyMessage.tagName === 'TR') {
            var emptyCell = document.createElement('td');
            emptyCell.colSpan = 99;
            emptyCell.textContent = 'Aucun résultat pour ce filtre.';
            emptyMessage.appendChild(emptyCell);
        } else {
            emptyMessage.textContent = 'Aucun résultat pour ce filtre.';
        }
        if (container) container.appendChild(emptyMessage);

        input.addEventListener('input', function () {
            var value = input.value.toLowerCase().trim();
            var visible = 0;
            elements.forEach(function (element) {
                var match = value === '' || element.textContent.toLowerCase().indexOf(value) !== -1;
                element.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            emptyMessage.classList.toggle('d-none', visible !== 0);
        });

        var table = elements.length && elements[0].closest('table');
        if (!table) return;
        table.querySelectorAll('thead th').forEach(function (header, index) {
            header.style.cursor = 'pointer';
            header.title = 'Cliquer pour trier';
            header.addEventListener('click', function () {
                var ascending = header.dataset.sortDirection !== 'asc';
                header.dataset.sortDirection = ascending ? 'asc' : 'desc';
                var body = table.querySelector('tbody');
                var rows = Array.from(body.querySelectorAll('tr'));
                rows.sort(function (a, b) {
                    var left = a.children[index] ? a.children[index].textContent.trim().toLowerCase() : '';
                    var right = b.children[index] ? b.children[index].textContent.trim().toLowerCase() : '';
                    return ascending ? left.localeCompare(right, 'fr', {numeric: true}) : right.localeCompare(left, 'fr', {numeric: true});
                });
                rows.forEach(function (row) { body.appendChild(row); });
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initFilter);
    else initFilter();
}());
</script>
