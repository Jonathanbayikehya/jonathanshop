(() => {
    let notice = document.getElementById('connection-status');
    if (!notice) {
        notice = document.createElement('div');
        notice.id = 'connection-status';
        notice.setAttribute('role', 'status');
        notice.style.cssText = 'position:fixed;left:50%;bottom:16px;transform:translateX(-50%);z-index:20;padding:10px 16px;border-radius:999px;background:#0f274d;color:white;font:600 13px system-ui;box-shadow:0 5px 22px #0f274d33;display:none;max-width:calc(100% - 24px);text-align:center';
        document.body.append(notice);
    }
    function connectionStatus() {
        if (!navigator.onLine) {
            notice.textContent = 'Hors connexion · les actions sont enregistrées sur cet appareil.';
            notice.style.display = 'block';
            sessionStorage.setItem('was-offline', '1');
        } else if (sessionStorage.getItem('was-offline')) {
            notice.textContent = 'Connexion rétablie · synchronisation des actions en attente…';
            notice.style.display = 'block';
        }
    }
    window.addEventListener('online', connectionStatus);
    window.addEventListener('offline', connectionStatus);
    connectionStatus();

    const menuButton = document.getElementById('mobile-menu-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');
    const closeMenu = () => {
        document.body.classList.remove('menu-open');
        menuButton?.setAttribute('aria-expanded', 'false');
        menuButton?.setAttribute('aria-label', 'Ouvrir le menu');
    };
    menuButton?.addEventListener('click', () => {
        const isOpen = document.body.classList.toggle('menu-open');
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Fermer le menu' : 'Ouvrir le menu');
    });
    backdrop?.addEventListener('click', closeMenu);
    document.querySelectorAll('#main-sidebar nav a').forEach(link => link.addEventListener('click', closeMenu));
    document.addEventListener('keydown', event => { if (event.key === 'Escape') closeMenu(); });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!csrf || !('indexedDB' in window)) return;
    function openDb() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open('jonathan-shop', 3);
            request.onupgradeneeded = () => {
                if (!request.result.objectStoreNames.contains('sales')) request.result.createObjectStore('sales', { keyPath: 'uuid' });
                if (!request.result.objectStoreNames.contains('products')) request.result.createObjectStore('products', { keyPath: 'id' });
                if (!request.result.objectStoreNames.contains('actions')) request.result.createObjectStore('actions', { keyPath: 'id' });
            };
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }
    async function syncPendingSales() {
        if (!navigator.onLine) return;
        const db = await openDb();
        const tx = db.transaction('sales', 'readonly');
        const pending = await new Promise((resolve, reject) => {
            const request = tx.objectStore('sales').getAll(); request.onsuccess = () => resolve(request.result); request.onerror = () => reject(request.error);
        });
        for (const sale of pending) {
            try {
                const response = await fetch('/ventes', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(sale) });
                const path = new URL(response.url).pathname;
                if (response.ok && /\/ventes\/\d+\/recu$/.test(path)) {
                    const deletion = db.transaction('sales', 'readwrite'); deletion.objectStore('sales').delete(sale.uuid);
                } else if (path === '/connexion' || !navigator.onLine) break;
                else if (response.status === 422 || response.status === 403) {
                    const result = await response.json().catch(() => ({}));
                    const reason = Object.values(result.errors || {}).flat()[0] || result.message || 'le stock ou les données ont changé';
                    notice.textContent = `Vente hors ligne à vérifier : ${reason}`;
                    notice.style.display = 'block';
                    break;
                } else break;
            } catch (error) { break; }
        }
        if (pending.length && navigator.onLine) {
            sessionStorage.removeItem('was-offline');
            setTimeout(() => { if (notice.textContent.includes('synchronisation')) notice.style.display = 'none'; }, 4500);
        }
    }
    const userId = document.querySelector('meta[name="app-user-id"]')?.content;
    function showPending(message) {
        notice.textContent = message;
        notice.style.display = 'block';
    }
    function buildOfflineAction(form) {
        const data = new FormData(form);
        const entries = [];
        for (const [key, value] of data.entries()) {
            if (value instanceof File && value.size) throw new Error('Les pièces jointes ne peuvent pas encore être enregistrées hors connexion.');
            entries.push([key, value instanceof File ? '' : String(value)]);
        }
        return {
            id: crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, char => {
                const value = crypto.getRandomValues(new Uint8Array(1))[0] & 15;
                return (char === 'x' ? value : (value & 3) | 8).toString(16);
            }),
            url: form.action, method: form.method.toUpperCase(), entries, userId,
            csrf, createdAt: Date.now(), status: 'pending',
        };
    }
    async function queueOfflineForm(form, action) {
        action = action || buildOfflineAction(form);
        const db = await openDb();
        await new Promise((resolve, reject) => {
            const tx = db.transaction('actions', 'readwrite');
            tx.objectStore('actions').put(action);
            tx.oncomplete = resolve;
            tx.onerror = () => reject(tx.error);
        });
        const all = await getQueuedActions();
        showPending(`Action enregistrée sur cet appareil · ${all.filter(item => item.status === 'pending').length} en attente de synchronisation.`);
        if ('serviceWorker' in navigator) navigator.serviceWorker.ready.then(registration => registration.sync?.register('jonathan-shop-actions')).catch(() => {});
        if (navigator.onLine) setTimeout(() => syncPendingActions().catch(() => {}), 300);
        if (form.dataset.clearOffline === 'true') form.reset();
    }
    async function getQueuedActions() {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const request = db.transaction('actions', 'readonly').objectStore('actions').getAll();
            request.onsuccess = () => resolve(request.result);
            request.onerror = () => reject(request.error);
        });
    }
    async function syncPendingActions() {
        if (!navigator.onLine) return;
        const actions = (await getQueuedActions()).filter(action => action.status === 'pending').sort((a, b) => a.createdAt - b.createdAt);
        for (const action of actions) {
            if (String(action.userId) !== String(userId)) {
                showPending('Une action en attente appartient à un autre compte. Reconnectez-vous avec le compte qui l’a créée.');
                return;
            }
            const isSale = action.type === 'sale';
            const body = isSale ? JSON.stringify({ ...action.data, _token: csrf }) : new FormData();
            if (!isSale) for (const [key, value] of action.entries) body.append(key, key === '_token' ? csrf : value);
            try {
                const response = await fetch(action.url, {
                    method: action.method, body, credentials: 'same-origin', redirect: 'follow',
                    headers: { Accept: 'application/json', ...(isSale ? { 'Content-Type': 'application/json' } : {}), 'X-CSRF-TOKEN': csrf, 'X-Offline-Action-Id': action.id, 'X-Offline-User-Id': String(action.userId) },
                });
                const finalPath = new URL(response.url).pathname;
                if (finalPath === '/connexion') {
                    showPending('Connectez-vous au compte qui a créé l’action hors ligne pour la synchroniser.');
                    return;
                }
                if (response.status === 419 || response.status === 401) {
                    showPending('La session a expiré. Reconnectez-vous pour synchroniser les actions en attente.');
                    return;
                }
                if (!response.ok) {
                    if (response.status >= 500 || response.status === 429) {
                        showPending('Le serveur est temporairement indisponible · les actions restent en attente.');
                        return;
                    }
                    const result = await response.json().catch(() => ({}));
                    const reason = Object.values(result.errors || {}).flat()[0] || result.message || 'Le serveur n’a pas accepté cette action.';
                    const db = await openDb();
                    action.status = 'failed'; action.error = String(reason);
                    await new Promise((resolve, reject) => { const tx = db.transaction('actions', 'readwrite'); tx.objectStore('actions').put(action); tx.oncomplete = resolve; tx.onerror = () => reject(tx.error); });
                    showPending(`Action à vérifier : ${reason}`);
                    return;
                }
                const db = await openDb();
                await new Promise((resolve, reject) => { const tx = db.transaction('actions', 'readwrite'); tx.objectStore('actions').delete(action.id); tx.oncomplete = resolve; tx.onerror = () => reject(tx.error); });
            } catch (_) {
                showPending('Connexion instable · les actions en attente seront synchronisées lorsque le réseau reviendra.');
                return;
            }
        }
        const remaining = await getQueuedActions();
        const waiting = remaining.filter(action => action.status === 'pending').length;
        const failed = remaining.filter(action => action.status === 'failed').length;
        if (failed) showPending(`${failed} action(s) n’ont pas été acceptées. Vérifiez-les et refaites-les en ligne.`);
        else if (waiting === 0 && remaining.length === 0) {
            sessionStorage.removeItem('was-offline');
            notice.textContent = 'Synchronisation terminée · toutes les actions ont été envoyées.';
            notice.style.display = 'block';
            setTimeout(() => { if (notice.textContent.includes('Synchronisation terminée')) notice.style.display = 'none'; }, 4500);
        } else if (waiting) showPending(`${waiting} action(s) en attente de synchronisation.`);
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        const actionUrl = new URL(form.action);
        if (form.method.toUpperCase() === 'GET') return;
        if (actionUrl.pathname === '/deconnexion') {
            if (!navigator.onLine) { event.preventDefault(); showPending('Reconnectez-vous à Internet pour fermer cette session.'); }
            return;
        }
        if (actionUrl.pathname === '/ventes') return;
        event.preventDefault();
        let action;
        try { action = buildOfflineAction(form); }
        catch (error) { showPending(error.message); return; }
        if (!navigator.onLine) {
            queueOfflineForm(form, action).catch(error => showPending(error.message || 'Impossible d’enregistrer cette action hors connexion.'));
            return;
        }
        const isSale = action.type === 'sale';
        const body = isSale ? JSON.stringify({ ...action.data, _token: csrf }) : new FormData();
        if (!isSale) for (const [key, value] of action.entries) body.append(key, key === '_token' ? csrf : value);
        try {
            const response = await fetch(action.url, {
                method: action.method, body, credentials: 'same-origin', redirect: 'follow',
                headers: { Accept: 'application/json', ...(isSale ? { 'Content-Type': 'application/json' } : {}), 'X-CSRF-TOKEN': csrf, 'X-Offline-Action-Id': action.id, 'X-Offline-User-Id': String(action.userId) },
            });
            const finalPath = new URL(response.url).pathname;
            if (finalPath === '/connexion') { location.assign(response.url); return; }
            if (response.ok) { location.assign(response.url || location.href); return; }
            if (response.status >= 500 || response.status === 429) {
                queueOfflineForm(form, action).catch(error => showPending(error.message || 'Le serveur est indisponible.'));
                return;
            }
            const result = await response.json().catch(() => ({}));
            showPending(Object.values(result.errors || {}).flat()[0] || result.message || 'Le serveur n’a pas accepté cette action. Corrigez les champs puis réessayez.');
        } catch (_) {
            queueOfflineForm(form, action).catch(error => showPending(error.message || 'La connexion a échoué et l’action n’a pas pu être mise en attente.'));
        }
    });

    async function cacheNavigationPages() {
        if (!navigator.onLine || !('serviceWorker' in navigator)) return;
        const urls = [...document.querySelectorAll('a[href]')].map(link => {
            const url = new URL(link.href, location.href);
            if (url.origin !== location.origin) return null;
            url.hash = '';
            return url.href;
        }).filter(Boolean);
        urls.push(location.href);
        const registration = await navigator.serviceWorker.ready;
        registration.active?.postMessage({ type: 'CACHE_PAGES', urls: [...new Set(urls)].slice(0, 60) });
    }
    cacheNavigationPages().catch(() => {});
    if (navigator.onLine) {
        syncPendingSales().catch(() => {});
        syncPendingActions().catch(() => {});
    } else {
        getQueuedActions().then(actions => {
            const count = actions.filter(action => action.status === 'pending').length;
            if (count) showPending(`Hors connexion · ${count} action(s) attendent le retour du réseau.`);
        }).catch(() => {});
    }
    window.addEventListener('online', () => {
        syncPendingSales().catch(() => {});
        syncPendingActions().catch(() => {});
        cacheNavigationPages().catch(() => {});
    });

})();
