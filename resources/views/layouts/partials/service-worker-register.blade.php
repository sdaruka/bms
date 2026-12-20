<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!('serviceWorker' in navigator)) {
        console.warn('Service Workers are not supported in this browser.');
        return;
    }

    // Pick correct SW path for local vs production
    const swPath = `${window.APP_URL}/sw.js`;

    navigator.serviceWorker.register(swPath)
        .then((registration) => {
            // console.log('[PWA] Service Worker registered:', registration.scope);
            return navigator.serviceWorker.ready;
        })
        .then((registration) => {
            if (typeof initializeFirebaseAndMessaging === 'function' && window.firebaseClientConfig) {
                initializeFirebaseAndMessaging();
                if (typeof requestPermissionAndGetToken === 'function') {
                    requestPermissionAndGetToken(registration);
                }
            } else {
                console.warn('[PWA] Firebase config or init function missing.');
            }
        })
        .catch((error) => {
            console.error('[PWA] Service Worker registration failed:', error);
        });
});
</script>
