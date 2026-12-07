<?php $cspNonce = $cspNonce ?? ''; ?>
</main>

<script src="/assets/js/bootstrap.min.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
<script src="/assets/js/password-toggle.js" nonce="<?= htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
