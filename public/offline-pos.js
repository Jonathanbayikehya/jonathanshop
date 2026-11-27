(() => {
    const productsEl = document.getElementById('offline-products');
    const cartEl = document.getElementById('offline-cart');
    const form = document.getElementById('offline-pos');
    const moneyEl = document.getElementById('offline-total');
    const currency = document.getElementById('offline-currency');
    const search = document.getElementById('offline-search');
    const cart = new Map();
    let products = [];
    let offlineUserId = null;
    let offlineCsrf = null;
    let counter = 0;
    const uuid = () => crypto.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, char => { const value=crypto.getRandomValues(new Uint8Array(1))[0]&15; return (char==='x'?value:(value&3)|8).toString(16); });
    const fmt = new Intl.NumberFormat('fr-FR', {maximumFractionDigits:2});
    const paid = document.getElementById('offline-paid');
    const openDb = () => new Promise((resolve,reject)=>{
        const request=indexedDB.open('jonathan-shop',3);
        request.onupgradeneeded=()=>{if(!request.result.objectStoreNames.contains('sales'))request.result.createObjectStore('sales',{keyPath:'uuid'});if(!request.result.objectStoreNames.contains('products'))request.result.createObjectStore('products',{keyPath:'id'});if(!request.result.objectStoreNames.contains('actions'))request.result.createObjectStore('actions',{keyPath:'id'});};
        request.onsuccess=()=>resolve(request.result);request.onerror=()=>reject(request.error);
    });
    async function loadProducts(){
        try{
            const db=await openDb();const tx=db.transaction('products','readonly');
            const cached=await new Promise((resolve,reject)=>{const r=tx.objectStore('products').getAll();r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error);});
            offlineUserId=cached.find(p=>p.id==='__settings')?.user_id||null;offlineCsrf=cached.find(p=>p.id==='__settings')?.csrf||null;products=cached.filter(p=>p.id!=='__settings');
            renderProducts();
            document.getElementById('offline-empty').hidden=products.length>0;
            const queueTx=db.transaction(['actions','sales'],'readonly');const queue=await new Promise((resolve,reject)=>{const actionRequest=queueTx.objectStore('actions').getAll();const legacyRequest=queueTx.objectStore('sales').getAll();let actions,legacy;const done=()=>{if(actions&&legacy)resolve([...actions.filter(a=>a.status==='pending'),...legacy]);};actionRequest.onsuccess=()=>{actions=actionRequest.result;done();};legacyRequest.onsuccess=()=>{legacy=legacyRequest.result;done();};actionRequest.onerror=legacyRequest.onerror=()=>reject(actionRequest.error||legacyRequest.error);});
            counter=queue.length;document.getElementById('offline-pending-count').textContent=String(counter);
        }catch(e){document.getElementById('offline-empty').hidden=false;}
    }
    function renderProducts(){
        const query=search.value.trim().toLocaleLowerCase('fr');productsEl.replaceChildren();
        for(const product of products){
            if(product.currency!==currency.value||!product.info.includes(query))continue;
            const button=document.createElement('button');button.type='button';button.className='product-tile';
            button.innerHTML=`<strong>${escapeHtml(product.name)}</strong><span>${fmt.format(product.price)} ${product.currency}</span><small>Stock mémorisé : ${product.stock}</small>`;
            button.addEventListener('click',()=>{const item=cart.get(product.id)||{...product,quantity:0};if(item.quantity<item.stock)item.quantity++;cart.set(product.id,item);renderCart();});productsEl.append(button);
        }
    }
    function renderCart(){
        cartEl.replaceChildren();let subtotal=0;let index=0;
        for(const item of cart.values()){
            subtotal+=item.price*item.quantity;
            const row=document.createElement('tr');row.innerHTML=`<td>${escapeHtml(item.name)}<input type="hidden" name="items[${index}][product_id]" value="${item.id}"></td><td>${item.quantity}</td><td>${fmt.format(item.price*item.quantity)}</td><td><button class="icon-button" type="button" aria-label="Retirer">×</button></td>`;
            row.querySelector('button').addEventListener('click',()=>{cart.delete(item.id);renderCart();});cartEl.append(row);index++;
        }
        const net=Math.max(0,subtotal-Number(document.getElementById('offline-discount').value||0));
        moneyEl.textContent=`${fmt.format(net)} ${currency.value}`;
        if(!paid.dataset.touched)paid.value=net.toFixed(2);
        document.getElementById('offline-credit').hidden=Number(paid.value||0)>=net;
    }
    function escapeHtml(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
    function show(message){const el=document.getElementById('offline-message');el.textContent=message;el.hidden=false;}
    async function enqueue(sale){
        const db=await openDb();const action={id:sale.uuid,type:'sale',url:'/ventes',method:'POST',entries:[],data:sale,userId:Number(sale.offline_user_id||offlineUserId),csrf:offlineCsrf,createdAt:Date.now(),status:'pending'};return new Promise((resolve,reject)=>{const tx=db.transaction('actions','readwrite');tx.objectStore('actions').put(action);tx.oncomplete=()=>{resolve();if('serviceWorker'in navigator)navigator.serviceWorker.ready.then(reg=>reg.sync?.register('jonathan-shop-actions')).catch(()=>{});};tx.onerror=()=>reject(tx.error);});
    }
    currency.addEventListener('change',()=>{cart.clear();paid.dataset.touched='';paid.value='0';renderProducts();renderCart();});
    search.addEventListener('input',renderProducts);
    document.getElementById('offline-discount').addEventListener('input',renderCart);
    paid.addEventListener('input',()=>{paid.dataset.touched='1';const net=[...cart.values()].reduce((sum,p)=>sum+p.price*p.quantity,0)-Number(document.getElementById('offline-discount').value||0);document.getElementById('offline-credit').hidden=Number(paid.value||0)>=net;});
    form.addEventListener('submit',async e=>{
        e.preventDefault();const items=[...cart.values()].map(p=>({product_id:p.id,quantity:p.quantity}));
        if(!items.length)return show('Ajoutez au moins un article.');
        const amount=Number(document.getElementById('offline-paid').value||0);
        const subtotal=[...cart.values()].reduce((sum,p)=>sum+p.price*p.quantity,0);
        const due=Math.max(0,subtotal-Number(document.getElementById('offline-discount').value||0));
        const name=document.getElementById('offline-customer-name').value;
        const phone=document.getElementById('offline-customer-phone').value;
        if(amount<due&&(!name||!phone))return show('Pour une vente à crédit, saisissez le nom et le téléphone du client.');
        try{
            await enqueue({uuid:uuid(),offline_user_id:offlineUserId,currency:currency.value,discount:document.getElementById('offline-discount').value||0,amount_paid:amount,customer_name:name,customer_phone:phone,items});
            counter++;document.getElementById('offline-pending-count').textContent=String(counter);cart.clear();paid.dataset.touched='';renderCart();show('Vente mise en attente sur cet appareil. Elle sera vérifiée par le serveur au retour du réseau.');
        }catch(error){show('Le stockage hors connexion est indisponible sur cet appareil.');}
    });
    window.addEventListener('online',()=>{show('Connexion rétablie. Connectez-vous pour synchroniser les ventes en attente.');setTimeout(()=>location.assign('/connexion'),900);});
    loadProducts();
})();
