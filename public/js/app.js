// Sidebar toggle
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('overlay').classList.toggle('active');
}

document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const installPopup = document.getElementById('installPopup');
    const installButton = document.getElementById('installButton');
    const cancelInstallButton = document.getElementById('cancelInstallButton');
    let deferredPrompt;

    // Overlay click to close sidebar
    overlay?.addEventListener('click', () => {
        sidebar?.classList.remove('active');
        overlay.classList.remove('active');
    });

    // ESC key to close sidebar
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            sidebar?.classList.remove('active');
            overlay?.classList.remove('active');
        }
    });

    // Before install prompt
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        // Optional: delay popup for UX
        setTimeout(() => {
            if (!localStorage.getItem('btmsInstallDismissed')) {
                installPopup.style.display = 'block';
            }
        }, 1000);
    });

    // Handle install button
    installButton?.addEventListener('click', async () => {
        if (deferredPrompt) {
            installPopup.style.display = 'none';
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            console.log(`User response to install prompt: ${outcome}`);
            deferredPrompt = null;
        }
    });

    // Handle cancel button
    cancelInstallButton?.addEventListener('click', () => {
        installPopup.style.display = 'none';
        localStorage.setItem('btmsInstallDismissed', 'true');
        console.log('User dismissed install prompt.');
    });

    // App installed event
    window.addEventListener('appinstalled', () => {
        console.log('App successfully installed!');
        installPopup.style.display = 'none';
        deferredPrompt = null;
    });

    // Service worker registration (optional during dev)
    /*
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js')
        .then(reg => console.log('Service Worker registered:', reg))
        .catch(err => console.error('Service Worker failed:', err));
    }
    */
    
    //dissmiss alert
    const alerts = document.querySelectorAll('.alert-dismissible');

    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 3000); // 3 seconds
    });
});




//for partial delivery


