const OFFLINE_RESPONSE = `<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion réseau indisponible</title>
    <style>
        *{box-sizing:border-box}
        body{min-height:100vh;display:grid;place-items:center;margin:0;padding:1.25rem;background:radial-gradient(ellipse at top,#fff8eb 0,#f4f6f9 55%,#e9eef5 100%);color:#243044;font:16px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif}
        main{width:min(100%,38rem);padding:clamp(1.5rem,5vw,2.75rem);background:#fff;border:1px solid #e2e7ef;border-top:5px solid #d88719;border-radius:1.1rem;box-shadow:0 1.25rem 3.5rem #2430441c}
        h1{display:flex;align-items:center;gap:.85rem;margin:0 0 1.25rem;color:#172337;font-size:clamp(1.35rem,4vw,1.75rem);line-height:1.25;letter-spacing:-.025em}
        h1::before{content:"!";display:grid;flex:0 0 2.6rem;height:2.6rem;place-items:center;border-radius:50%;background:#fff0d8;color:#9a5700;font-size:1.4rem;font-weight:800}
        p{margin:.75rem 0;color:#526075}
        #saved-form-message{margin-top:1.25rem;padding:1rem;border:1px solid #f0d5a8;border-radius:.7rem;background:#fff9ef;color:#704815}
        .retry-button{display:inline-flex;align-items:center;justify-content:center;min-height:2.9rem;margin-top:.5rem;padding:.7rem 1.1rem;border:1px solid #1d2b40;border-radius:.6rem;background:#1d2b40;color:#fff;text-decoration:none;font-weight:650;transition:background-color .15s ease,transform .15s ease}
        .retry-button:hover{transform:translateY(-1px);background:#31445f;color:#fff}
        .retry-button:focus-visible{outline:3px solid #e8a638;outline-offset:3px}
        [hidden]{display:none!important}
        @media(max-width:30rem){body{padding:1rem}main{border-radius:.85rem}.retry-button{width:100%;text-align:center}}
        @media(prefers-reduced-motion:reduce){.retry-button{transition:none}.retry-button:hover{transform:none}}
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
