<?php $cspNonce = $cspNonce ?? ''; ?>
</main>

<div id="connection-status" class="alert alert-warning position-fixed bottom-0 start-50 translate-middle-x mb-3 shadow" role="status" aria-live="polite" hidden></div>
<script src="/assets/js/bootstrap.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="/assets/js/password-toggle.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
    const connectionStatus = document.getElementById('connection-status');
    let onlineStatusTimeout;
    const updateConnectionStatus = (online) => {
        if (!connectionStatus) return;
        window.clearTimeout(onlineStatusTimeout);

        if (online) {
            connectionStatus.className = 'alert alert-success position-fixed bottom-0 start-50 translate-middle-x mb-3 shadow';
            connectionStatus.textContent = 'Connexion rétablie.';
            connectionStatus.hidden = false;
            onlineStatusTimeout = window.setTimeout(() => { connectionStatus.hidden = true; }, 4000);
            return;
        }

        connectionStatus.className = 'alert alert-warning position-fixed bottom-0 start-50 translate-middle-x mb-3 shadow';
        connectionStatus.textContent = 'Vous êtes hors ligne. Certaines actions peuvent échouer.';
        connectionStatus.hidden = false;
    };

    if (!navigator.onLine) updateConnectionStatus(false);
    window.addEventListener('offline', () => updateConnectionStatus(false));
    window.addEventListener('online', () => updateConnectionStatus(true));

    const offlineFormStateKey = 'ecole-offline-form-state';
    const currentFormPage = () => window.location.pathname + window.location.search + window.location.hash;
    const formActionPath = (form) => {
        const action = new URL(form.action || window.location.href, window.location.href);
        return action.origin === window.location.origin ? action.pathname + action.search : null;
    };

    const persistFormFieldsBeforeSubmit = (form) => {
        if (form.method.toLowerCase() !== 'post' || form.target === '_blank') return;
        const action = formActionPath(form);
        if (action === null) return;

        const fields = [];
        Array.from(form.elements).forEach((field) => {
            if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)
                || !field.name || field.disabled) return;

            const type = field instanceof HTMLInputElement ? field.type.toLowerCase() : field.tagName.toLowerCase();
            if (['hidden', 'password', 'file', 'submit', 'button', 'reset', 'image'].includes(type)
                || /password|token|csrf|secret|credential/i.test(field.name)) return;

            if ((type === 'checkbox' || type === 'radio') && !field.checked) return;
            if (field instanceof HTMLSelectElement && field.multiple) {
                Array.from(field.selectedOptions).forEach((option) => fields.push([field.name, type, option.value]));
                return;
            }
            fields.push([field.name, type, field.value]);
        });

        if (fields.length === 0) return;
        try {
            sessionStorage.setItem(offlineFormStateKey, JSON.stringify({
                sourceUrl: currentFormPage(),
                action,
                formIndex: Array.from(document.forms).indexOf(form),
                fields,
            }));
        } catch (_) {
            // La soumission normale continue si le stockage du navigateur est indisponible.
        }
    };

    const restoreFormFieldsAfterNetworkFailure = () => {
        let state;
        try {
            state = JSON.parse(sessionStorage.getItem(offlineFormStateKey) || 'null');
        } catch (_) {
            sessionStorage.removeItem(offlineFormStateKey);
            return;
        }
        if (!state) return;
        if (state.sourceUrl !== currentFormPage()) {
            sessionStorage.removeItem(offlineFormStateKey);
            return;
        }

        const forms = Array.from(document.forms);
        let form = forms[state.formIndex];
        if (!form || formActionPath(form) !== state.action) {
            form = forms.find((candidate) => formActionPath(candidate) === state.action);
        }
        if (!form || !Array.isArray(state.fields)) {
            sessionStorage.removeItem(offlineFormStateKey);
            return;
        }

        const valuesByField = new Map();
        state.fields.forEach(([name, type, value]) => {
            const key = name + '\u0000' + type;
            valuesByField.set(key, [...(valuesByField.get(key) || []), String(value)]);
        });
        valuesByField.forEach((values, key) => {
            const separator = key.indexOf('\u0000');
            const name = key.slice(0, separator);
            const type = key.slice(separator + 1);
            const controls = Array.from(form.elements).filter((field) => field.name === name);
            if (type === 'checkbox' || type === 'radio') {
                controls.forEach((field) => { field.checked = values.includes(field.value); });
            } else if (type === 'select-multiple') {
                const select = controls.find((field) => field instanceof HTMLSelectElement);
                if (select) Array.from(select.options).forEach((option) => { option.selected = values.includes(option.value); });
            } else if (controls[0]) {
                controls[0].value = values[values.length - 1];
            }
        });

        sessionStorage.removeItem(offlineFormStateKey);
    };

    restoreFormFieldsAfterNetworkFailure();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/service-worker.js').catch(() => {
            // L’application reste utilisable si le navigateur refuse le service worker.
        });
    }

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
        if (event.defaultPrevented === false) persistFormFieldsBeforeSubmit(form);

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
