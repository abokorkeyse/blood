(() => {
    const root = new URL('./', document.currentScript.src);
    const display = matchMedia('(display-mode: standalone)');
    let installed = display.matches || navigator.standalone === true;
    let pending;
    window.addEventListener('beforeinstallprompt', event => {
        if (!document.querySelector('[data-install]')) return;
        event.preventDefault();
        pending = event;
    });
    function refresh() {
        document.querySelectorAll('[data-install]').forEach(button => {
            button.style.display = installed ? 'none' : '';
        });
    }
    window.addEventListener('appinstalled', () => {
        installed = true;
        pending = null;
        refresh();
    });
    function showHelp() {
        const apple = /iPhone|iPad|iPod/.test(navigator.userAgent) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const english = document.querySelector('[data-install]').textContent.includes('Install app');
        const dialog = document.createElement('dialog');
        dialog.style.cssText = 'margin:auto;padding:24px;width:min(90%,390px);border:0;border-radius:8px;background:white;color:#172137;line-height:1.6';
        dialog.setAttribute('aria-labelledby', 'install-title');
        dialog.innerHTML = '<img width="56" height="56" alt="" style="border-radius:12px"><h2 id="install-title" style="font-size:22px;font-weight:700;margin:12px 0"></h2><p></p><form method="dialog"><button style="margin-top:18px;color:white;background:#c81036;padding:10px 24px;cursor:pointer;border:none;border-radius:8px"></button></form>';
        dialog.querySelector('img').src = new URL('assets/pwa/icon-192.png', root);
        dialog.querySelector('h2').textContent = english ? 'Install BloodSave' : 'Rakib BloodSave';
        dialog.querySelector('button').textContent = english ? 'Close' : 'Xir';
        const help = dialog.querySelector('p');
        if (apple) {
            help.textContent = english ? 'Open in Safari. Choose Share, Add to Home Screen, then Add.' :
                'Ku fur Safari. Taabo Share, dooro Add to Home Screen, kadibna taabo Add.';
        } else {
            help.textContent = english ? 'Open the Chrome or Edge menu and choose Install BloodSave or Add to Home screen. If missing, check your installed apps.' :
                'Fur liiska Chrome ama Edge. Dooro Install BloodSave ama Add to Home screen. Haddii aadan arkin, hubi in app-ku hore u rakiban yahay.';
        }
        document.body.append(dialog);
        dialog.addEventListener('close', () => dialog.remove(), {once:true});
        dialog.showModal();
    }
    document.addEventListener('DOMContentLoaded', () => {
        refresh();
        for (const button of document.querySelectorAll('[data-install]')) {
            button.addEventListener('click', async () => {
                if (!pending) return showHelp();
                const prompt = pending;
                pending = null;
                try {
                    await prompt.prompt();
                } catch {
                    showHelp();
                }
            });
        }
        if ('serviceWorker' in navigator && window.isSecureContext) {
            navigator.serviceWorker.register(new URL('sw.js', root), {scope: root.href})
                .catch(error => console.warn('BloodSave offline mode unavailable', error));
        }
    });
})();
