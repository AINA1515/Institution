const OFFLINE_RESPONSE = `<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion réseau indisponible</title>
    <style>
        body{font:16px/1.5 system-ui,sans-serif;margin:0;padding:2rem;background:#f5f6f8;color:#212529}
        main{max-width:42rem;margin:8vh auto;padding:2rem;background:#fff;border:1px solid #dee2e6;border-radius:.75rem}
        h1{font-size:1.5rem;margin-top:0}p{margin-bottom:.75rem}
        .retry-button{display:inline-block;margin-top:.5rem;padding:.65rem 1rem;border-radius:.4rem;background:#212529;color:#fff;text-decoration:none;font-weight:600}
        .retry-button:hover,.retry-button:focus{background:#343a40;color:#fff;text-decoration:underline}
    </style>
</head>
<body>
    <main role="alert">
        <h1>Connexion réseau interrompue</h1>
        <p>La requête n’a pas reçu de réponse, car le réseau est indisponible.</p>
        <p>Son traitement peut être incertain. Vérifiez son état avant de la renvoyer.</p>
        <p id="saved-form-message" hidden>La saisie non sensible est conservée dans cet onglet. Vérifiez que l’envoi précédent n’a pas été traité avant de le relancer.</p>
        <p><a id="saved-form-link" class="retry-button" href="#" hidden>Retourner au formulaire pour réessayer</a></p>
    </main>
    <script>
        try {
            const state = JSON.parse(sessionStorage.getItem('ecole-offline-form-state') || 'null');
            if (state && Array.isArray(state.fields) && state.fields.length > 0) {
                const target = new URL(state.sourceUrl, window.location.href);
                if (target.origin === window.location.origin) {
                    const link = document.getElementById('saved-form-link');
                    link.href = target.href;
                    link.addEventListener('click', (event) => {
                        let cameFromLocalPage = false;
                        try {
                            cameFromLocalPage = document.referrer !== ''
                                && new URL(document.referrer).origin === window.location.origin;
                        } catch (_) {
                            cameFromLocalPage = false;
                        }
                        if (cameFromLocalPage && window.history.length > 1) {
                            event.preventDefault();
                            window.history.back();
                        }
                    });
                    link.hidden = false;
                    document.getElementById('saved-form-message').hidden = false;
                }
            }
        } catch (_) {
            // L’écran de perte réseau reste lisible même si le stockage est bloqué.
        }
    </script>
</body>
</html>`;

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.mode !== 'navigate' || !['GET', 'POST'].includes(request.method)) {
        return;
    }

    event.respondWith(
        fetch(request).catch(() => new Response(OFFLINE_RESPONSE, {
            status: 503,
            headers: {
                'Content-Type': 'text/html; charset=utf-8',
                'Cache-Control': 'no-store',
            },
        }))
    );
});
