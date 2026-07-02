let deferredPrompt;
const installBtnId = 'pwa-install-btn';

// Register Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/schoolos/service-worker.js')
            .then((registration) => {
                console.log('[PWA] Service Worker registered with scope:', registration.scope);
            })
            .catch((error) => {
                console.error('[PWA] Service Worker registration failed:', error);
            });
    });
}

// Handle Install Prompt
window.addEventListener('beforeinstallprompt', (e) => {
    // Prevent the mini-infobar from appearing on mobile
    e.preventDefault();
    // Stash the event so it can be triggered later.
    deferredPrompt = e;
});

document.addEventListener('DOMContentLoaded', () => {
    const installBtn = document.getElementById(installBtnId);
    if (installBtn) {
        installBtn.addEventListener('click', async () => {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log(`[PWA] User response: ${outcome}`);
                deferredPrompt = null;
            } else {
                if (window.location.protocol === 'http:' && window.location.hostname !== 'localhost') {
                    alert("App Installation requires a secure connection (HTTPS). Since you are testing on a local IP (" + window.location.hostname + "), direct install is blocked by your browser. Please install via your browser's menu -> 'Add to Home screen'.");
                } else {
                    alert("Install App button failed. This usually means:\n1. The app is ALREADY installed on your phone (Check your app drawer).\n2. Your browser needs to be completely closed and reopened to fetch the new manifest.\n\nTry checking if SchoolOS is already in your apps, or install it manually via the browser menu (3 dots -> Add to Home screen).");
                }
            }
        });
    }
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    console.log('[PWA] SchoolOS was installed.');
});

// Cache Clearing Logic for Multi-Tenant Support
window.clearPwaCache = async function() {
    console.log('[PWA] Clearing PWA Cache for tenant switch...');
    try {
        if ('serviceWorker' in navigator) {
            const registrations = await navigator.serviceWorker.getRegistrations();
            for (let registration of registrations) {
                await registration.unregister();
                console.log('[PWA] Service Worker unregistered.');
            }
        }
        if ('caches' in window) {
            const cacheNames = await caches.keys();
            for (let cacheName of cacheNames) {
                await caches.delete(cacheName);
                console.log('[PWA] Cache deleted:', cacheName);
            }
        }
    } catch (e) {
        console.error('[PWA] Error clearing cache:', e);
    }
};

// Auto clear on login/logout if flag is present
if (window.location.search.includes('clear_cache=1')) {
    window.clearPwaCache().then(() => {
        // Remove the query param without refreshing
        const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
        window.history.replaceState({path: newUrl}, '', newUrl);
    });
}
