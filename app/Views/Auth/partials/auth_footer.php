<?php $cspNonce = $cspNonce ?? ''; ?>
</main>

<script src="/assets/js/bootstrap.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="/assets/js/password-toggle.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>">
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

    document.getElementById('page-refresh')?.addEventListener('click', () => window.location.reload());
</script>
</body>
</html>
