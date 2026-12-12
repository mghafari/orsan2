(() => {
    const worker = new URL('orsan-worker.js', document.currentScript.src);
    const button = document.querySelector('[data-install-orsan]');
    if (!button) return;

    let pending;
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        pending = event;
        button.hidden = false;
    });

    button.addEventListener('click', async () => {
        if (!pending) return;
        const prompt = pending;
        pending = null;
        button.hidden = true;
        await prompt.prompt();
        await prompt.userChoice;
    });

    window.addEventListener('appinstalled', () => {
        pending = null;
        button.hidden = true;
    });

    if (window.isSecureContext && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register(worker).catch(console.error);
    }
})();
