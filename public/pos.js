(() => {
    const form = document.getElementById('pos-form');
    if (!form) return;
    const cart = new Map();
    const tiles = [...document.querySelectorAll('.product-tile')];
    const currency = document.getElementById('currency');
    const search = document.getElementById('product-search');
    const discount = document.getElementById('discount');
    const paid = document.getElementById('amount-paid');
    const paymentMode = document.getElementById('payment-mode');
    const creditFields = document.getElementById('credit-fields');
    const changeBox = document.getElementById('change-box');
    const amountLabel = document.getElementById('amount-label');
    const rows = document.getElementById('cart-lines');
    const cashFmt = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });
    const uuid = () => crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, char => { const value=crypto.getRandomValues(new Uint8Array(1))[0]&15; return (char==='x'?value:(value&3)|8).toString(16); });
    document.getElementById('sale-uuid').value = uuid();

    const money = (amount) => `${cashFmt.format(amount || 0)} ${currency.value}`;
    const normalizeText = (value) => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('fr');
    const total = () => [...cart.values()].reduce((sum, p) => sum + p.price * p.quantity, 0);
    function update() {
        const subtotal = total();
        const reduction = Math.min(Number(discount.value || 0), subtotal);
        const due = Math.max(0, subtotal - reduction);
        if (!paid.dataset.touched) paid.value = (paymentMode.value === 'cash' ? due : 0).toFixed(2);
        const tendered = Number(paid.value || 0);
        document.getElementById('net-total').textContent = money(due);
        document.getElementById('change-amount').textContent = money(Math.max(0, tendered - due));
        creditFields.hidden = paymentMode.value !== 'credit';
        changeBox.hidden = paymentMode.value !== 'cash';
        amountLabel.firstChild.textContent = paymentMode.value === 'credit' ? 'Avance reçue aujourd’hui' : 'Montant reçu';
        paid.max = paymentMode.value === 'credit' ? Math.max(0, due - 0.01).toFixed(2) : '';
        document.getElementById('cart-count').textContent = `${[...cart.values()].reduce((n,p) => n+p.quantity, 0)} article(s)`;
        document.getElementById('cart-empty').hidden = cart.size > 0;
        const table = document.getElementById('cart-table');
        table.hidden = cart.size === 0;
        rows.replaceChildren();
        let i = 0;
        for (const p of cart.values()) {
            const row = document.createElement('tr');
            row.innerHTML = `<td>${escapeHtml(p.name)}<input type="hidden" name="items[${i}][product_id]" value="${p.id}"></td><td><input class="qty-input" aria-label="Quantité" type="number" name="items[${i}][quantity]" min="1" max="${p.stock}" value="${p.quantity}" data-id="${p.id}" required></td><td>${money(p.price*p.quantity)}</td><td><button class="icon-button remove-item" type="button" data-id="${p.id}" aria-label="Retirer">×</button></td>`;
            rows.append(row);
            i++;
        }
    }
    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
    function filterProducts() {
        const q = normalizeText(search.value.trim());
        tiles.forEach(tile => {
            const sameCurrency = !currency.value || tile.dataset.currency === currency.value;
            tile.hidden = !sameCurrency || !normalizeText(tile.dataset.info).includes(q);
        });
    }
    tiles.forEach(tile => tile.addEventListener('click', () => {
        if (!currency.value && cart.size === 0) currency.value = tile.dataset.currency;
        const id = tile.dataset.id;
        const item = cart.get(id) || { id, name: tile.dataset.name, price: Number(tile.dataset.price), stock: Number(tile.dataset.stock), quantity: 0 };
        if (item.quantity < item.stock) item.quantity++;
        cart.set(id, item); filterProducts(); update();
    }));
    currency.addEventListener('change', () => { cart.clear(); paid.dataset.touched = ''; filterProducts(); update(); });
    search.addEventListener('input', filterProducts);
    discount.addEventListener('input', update); paid.addEventListener('input', () => { paid.dataset.touched = '1'; update(); });
    paymentMode.addEventListener('change', () => {
        if (paymentMode.value === 'credit') { paid.value = '0'; paid.dataset.touched = '1'; }
        else { paid.dataset.touched = ''; }
        update();
    });
    rows.addEventListener('input', e => {
        if (!e.target.matches('.qty-input')) return;
        const item = cart.get(e.target.dataset.id); item.quantity = Math.min(item.stock, Math.max(1, Number(e.target.value)||1)); update();
    });
    rows.addEventListener('click', e => { const button = e.target.closest('.remove-item'); if (button) { cart.delete(button.dataset.id); update(); } });
    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (cart.size === 0) return showError('Ajoutez au moins un article.');
        const subtotal = total();
        if (Number(discount.value || 0) >= subtotal) return showError('La remise doit être inférieure au sous-total.');
        const due = subtotal - Number(discount.value || 0);
        const received = Number(paid.value || 0);
        if (paymentMode.value === 'cash' && received < due) {
            return showError('Le montant reçu doit couvrir le total. Choisissez « À crédit » pour enregistrer une avance.');
        }
        if (paymentMode.value === 'credit' && received >= due) {
            return showError('Pour une vente à crédit, l’avance doit être inférieure au total. Choisissez « Il paie tout maintenant » si le client paie tout.');
        }
        if (paymentMode.value === 'credit' && (!document.querySelector('[name="customer_name"]').value.trim() || !document.querySelector('[name="customer_phone"]').value.trim())) {
            return showError('Pour retrouver cette dette, saisissez le nom et le téléphone du client.');
        }
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.items = [...cart.values()].map(p => ({product_id:p.id,quantity:p.quantity}));
        const button = form.querySelector('[type="submit"]');
        button.disabled = true; button.textContent = 'Enregistrement…';
        if (!navigator.onLine) return queueForLater(payload, button);
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{'Accept':'application/json'}});
            const finalPath = new URL(response.url).pathname;
            if (response.ok && /\/ventes\/\d+\/recu$/.test(finalPath)) { window.location.assign(response.url); return; }
            if (response.ok && finalPath === '/connexion') {
                await queueForLater(payload, button);
                window.location.assign(response.url);
                return;
            }
            const result = await response.json().catch(() => ({}));
            button.disabled = false; button.textContent = 'Valider la vente';
            showError(Object.values(result.errors || {}).flat()[0] || result.message || 'La vente n’a pas pu être enregistrée.');
        } catch (error) {
            await queueForLater(payload, button);
        }
    });
    async function queueForLater(payload, button) {
        try {
            await enqueueSale(payload);
            document.getElementById('sale-uuid').value = uuid();
            paid.dataset.touched = ''; paid.value = '0'; discount.value = '0';
            cart.clear(); update(); button.disabled = false; button.textContent = 'Valider la vente';
            showError('Vente mise en attente sur cet appareil. Elle sera validée et synchronisée au retour de la connexion.');
        } catch (error) {
            button.disabled = false; button.textContent = 'Valider la vente';
            showError('Impossible d’enregistrer la vente hors connexion sur cet appareil. Réessayez ou notez la vente.');
        }
    }
    function showError(message) { const el=document.getElementById('pos-error'); el.textContent=message; el.hidden=false; }
    function openDb() { return new Promise((resolve,reject)=>{ const req=indexedDB.open('jonathan-shop',3); req.onupgradeneeded=()=>{if(!req.result.objectStoreNames.contains('sales'))req.result.createObjectStore('sales',{keyPath:'uuid'});if(!req.result.objectStoreNames.contains('products'))req.result.createObjectStore('products',{keyPath:'id'});if(!req.result.objectStoreNames.contains('actions'))req.result.createObjectStore('actions',{keyPath:'id'});}; req.onsuccess=()=>resolve(req.result); req.onerror=()=>reject(req.error); }); }
    async function enqueueSale(sale) { const db=await openDb(); const action={id:sale.uuid,type:'sale',url:new URL('/ventes',location.origin).href,method:'POST',entries:[],data:sale,userId:Number(sale.offline_user_id||window.POS_USER_ID),csrf:document.querySelector('meta[name="csrf-token"]')?.content,createdAt:Date.now(),status:'pending'}; return new Promise((resolve,reject)=>{const tx=db.transaction('actions','readwrite');tx.objectStore('actions').put(action);tx.oncomplete=()=>{resolve();if('serviceWorker'in navigator)navigator.serviceWorker.ready.then(reg=>reg.sync?.register('jonathan-shop-actions')).catch(()=>{});if(navigator.onLine)window.dispatchEvent(new Event('online'));};tx.onerror=()=>reject(tx.error);}); }
    async function cacheProducts() { const db=await openDb(); const tx=db.transaction('products','readwrite'); const store=tx.objectStore('products'); store.clear(); store.put({id:'__settings',user_id:Number(window.POS_USER_ID),csrf:document.querySelector('meta[name="csrf-token"]')?.content}); tiles.forEach(tile=>store.put({id:Number(tile.dataset.id),name:tile.dataset.name,price:Number(tile.dataset.price),stock:Number(tile.dataset.stock),currency:tile.dataset.currency,info:tile.dataset.info})); }
    filterProducts(); update(); cacheProducts().catch(()=>{});
})();
