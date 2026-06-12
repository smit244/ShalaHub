let deferredPrompt;
const installBtnId = 'pwa-install-btn';

// Register Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/shalahub/service-worker.js')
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
                alert("PWA is already installed or your browser doesn't support direct installation. Please install via your browser menu (Add to Home screen).");
            }
        });
    }
});

window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    console.log('[PWA] ShalaHub was installed.');
});
