<script>
    // --- API TOKEN PERSISTENCE (shared partial) ---
    // 1) Immediately capture api_token from URL and store it
    (function immediateCaptureToken() {
        try {
            const params = new URLSearchParams(window.location.search);
            const tokenFromUrl = params.get('api_token');
            if (tokenFromUrl && tokenFromUrl.length > 0) {
                localStorage.setItem('api_token', tokenFromUrl);
                console.log('Token partial: stored api_token from URL.');
            }
        } catch (e) {
            console.warn('Token partial: failed to parse api_token from URL:', e);
        }
    })();

    // 1b) Global click guard: ensure api_token is present on any internal link before navigation
    document.addEventListener('click', function tokenGuardOnClick(e) {
        try {
            const target = e.target.closest && e.target.closest('a[href]');
            if (!target) return;
            if (e.defaultPrevented) return;
            const href = target.getAttribute('href');
            if (!href) return;
            // Simple internal check (also supports relative URLs)
            const isInternal = href.startsWith('/') || !href.startsWith('http');
            if (!isInternal) return;
            const token = localStorage.getItem('api_token');
            if (!token) return;

            const url = new URL(href, window.location.origin);
            if (!url.searchParams.has('api_token')) {
                e.preventDefault();
                url.searchParams.set('api_token', token);
                window.location.href = url.toString();
            }
        } catch (err) {
            // Non-fatal
        }
    }, true);

    // 2) After DOM is ready, append token to ALL internal links and forms
    document.addEventListener('DOMContentLoaded', function onReadyAttachToken() {
        const token = localStorage.getItem('api_token');
        if (!token) {
            console.warn('Token partial: no api_token in localStorage; subsequent clicks may be unauthorized.');
            return;
        }

        function isInternalHref(href) {
            if (!href) return false;
            if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return false;
            if (href.startsWith('/') || !href.startsWith('http')) return true; // treat relative as internal
            try {
                const u = new URL(href);
                return u.origin === window.location.origin;
            } catch {
                return false;
            }
        }

        // Update anchors
        document.querySelectorAll('a[href]')?.forEach(a => {
            const href = a.getAttribute('href');
            if (!isInternalHref(href)) return;
            try {
                const url = new URL(href, window.location.origin);
                if (!url.searchParams.has('api_token')) {
                    url.searchParams.set('api_token', token);
                    a.setAttribute('href', url.pathname + url.search + url.hash);
                }
            } catch (e) {
                // ignore malformed hrefs
            }
        });

        // Update forms
        document.querySelectorAll('form')?.forEach(form => {
            // Hidden input with api_token
            let hidden = form.querySelector('input[name="api_token"]');
            if (!hidden) {
                hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'api_token';
                hidden.value = token;
                form.appendChild(hidden);
            } else {
                hidden.value = token;
            }

            // Add to GET form action
            try {
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                const action = form.getAttribute('action') || window.location.pathname;
                if (isInternalHref(action)) {
                    const url = new URL(action, window.location.origin);
                    if (method === 'GET' && !url.searchParams.has('api_token')) {
                        url.searchParams.set('api_token', token);
                        form.setAttribute('action', url.pathname + url.search + url.hash);
                    }
                }
            } catch (e) {
                // ignore
            }
        });

        console.log('Token partial: applied api_token to internal links and forms.');
    });
</script>
