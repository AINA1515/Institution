<?php $cspNonce = $cspNonce ?? ''; ?>
</main>

<script src="/assets/js/bootstrap.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="/assets/js/password-toggle.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
    document.querySelectorAll('.nav-menu-toggle').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const group = toggle.closest('.nav-menu-group');
            document.querySelectorAll('.nav-menu-group.open').forEach((other) => {
                if (other !== group) { other.classList.remove('open'); other.querySelector('.nav-menu-toggle')?.setAttribute('aria-expanded', 'false'); }
            });
            const open = group.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.getElementById('notification-toggle')?.addEventListener('click', (event) => {
        event.stopPropagation();
        const menu = document.querySelector('.notification-menu');
        const open = menu.classList.toggle('open');
        event.currentTarget.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('.nav-menu-group')) document.querySelectorAll('.nav-menu-group.open').forEach((group) => group.classList.remove('open'));
        if (!event.target.closest('.notification-menu')) document.querySelector('.notification-menu')?.classList.remove('open');
    });

    document.querySelectorAll('.flash-message').forEach((message) => {
        window.setTimeout(() => {
            message.classList.remove('show');
            window.setTimeout(() => message.remove(), 300);
        }, 5000);
    });

    document.getElementById('page-back')?.addEventListener('click', () => {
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
        window.location.reload();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.target === '_blank') return;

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
        } catch (_) {
            // Ignore malformed links; the browser will handle their navigation.
        }
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('[data-loading-disabled="true"]').forEach((button) => {
            button.disabled = false;
            delete button.dataset.loadingDisabled;
        });
    });
</script>
</body>
</html>
