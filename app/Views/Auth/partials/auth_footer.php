<?php $cspNonce = $cspNonce ?? ''; ?>
</main>

<script src="/assets/js/bootstrap.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="/assets/js/password-toggle.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
    const actionLoadingIndicator = document.getElementById('action-loading');
    const actionLoadingText = document.getElementById('action-loading-text');
    const pageContent = document.querySelector('main');
    let actionLoadingShowTimer;
    let actionLoadingLongTimer;
    const showActionLoading = () => {
        window.clearTimeout(actionLoadingShowTimer);
        window.clearTimeout(actionLoadingLongTimer);
        if (actionLoadingText) actionLoadingText.textContent = 'Chargement en cours…';
        actionLoadingShowTimer = window.setTimeout(() => {
            if (actionLoadingIndicator) actionLoadingIndicator.hidden = false;
            actionLoadingLongTimer = window.setTimeout(() => {
                if (actionLoadingText) actionLoadingText.textContent = 'Le chargement prend plus de temps que prévu…';
            }, 5000);
        }, 250);
        pageContent?.setAttribute('aria-busy', 'true');
    };

    hideActionLoading();
    window.addEventListener('load', hideActionLoading);
    window.setTimeout(hideActionLoading, 5000);
    document.querySelectorAll('.flash-message').forEach((message) => {
        window.setTimeout(() => {
            message.classList.remove('show');
            window.setTimeout(() => message.remove(), 300);
        }, 5000);
    });

    document.getElementById('page-back')?.addEventListener('click', () => {
        showActionLoading();
        let previousPageIsLocal = false;
        try {
            previousPageIsLocal = document.referrer !== ''
                && new URL(document.referrer).origin === window.location.origin;
        } catch (_) {
            previousPageIsLocal = false;
        }

        if (previousPageIsLocal && window.history.length > 1) {
            window.history.back();
            return;
        }

        window.location.assign(<?= json_encode($currentUser !== null ? '/tableau-de-bord' : '/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    });

    document.getElementById('page-refresh')?.addEventListener('click', () => {
        showActionLoading();
        window.location.reload();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.target === '_blank') return;

        showActionLoading();
        if (event.submitter instanceof HTMLButtonElement || event.submitter instanceof HTMLInputElement) {
            event.submitter.disabled = true;
            event.submitter.dataset.loadingDisabled = 'true';
        }
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

        try {
            const destination = new URL(link.href, window.location.href);
            if (destination.origin !== window.location.origin) return;
            if (destination.pathname === window.location.pathname
                && destination.search === window.location.search
                && destination.hash !== '') return;
            showActionLoading();
        } catch (_) {
            // Ignore malformed links; the browser will handle their navigation.
        }
    });

    window.addEventListener('pageshow', () => {
        window.clearTimeout(actionLoadingShowTimer);
        window.clearTimeout(actionLoadingLongTimer);
        if (actionLoadingIndicator) actionLoadingIndicator.hidden = true;
        if (actionLoadingText) actionLoadingText.textContent = 'Chargement en cours…';
        pageContent?.removeAttribute('aria-busy');
        document.querySelectorAll('[data-loading-disabled="true"]').forEach((button) => {
            button.disabled = false;
            delete button.dataset.loadingDisabled;
        });
    });
</script>
</body>
</html>
