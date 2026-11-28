/* CAFE!N POS — pos.js */
'use strict';

/* ── Helpers ───────────────────────────────────────── */
const qs  = (sel, ctx = document) => ctx.querySelector(sel);
const qsa = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];
const fmt = (pesos) => '₱' + Number(pesos).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/* ── Mobile sidebar toggle ────────────────────────── */
const mobileNav = qs('.mobile-nav');
const sidebar   = qs('#pos-nav');
if (mobileNav && sidebar) {
    mobileNav.addEventListener('click', () => {
        const open = mobileNav.getAttribute('aria-expanded') === 'true';
        mobileNav.setAttribute('aria-expanded', String(!open));
        sidebar.classList.toggle('open', !open);
    });
}

/* ── Print button ─────────────────────────────────── */
document.addEventListener('click', e => {
    if (e.target.closest('[data-print]')) window.print();
});

/* ── RECORD SALE — cart system ────────────────────── */
/* Runs only on record-sale page (guarded by #product-grid) */
const grid = qs('#product-grid');
if (grid) {
    const searchInput    = qs('#picker-search');
    const tabs           = qsa('.picker-tab');
    const addToCartBtn   = qs('#add-to-cart-btn');
    const recordBtn      = qs('#record-button');
    const cartList       = qs('#cart-list');
    const cartEmpty      = qs('#cart-empty');
    const cartCount      = qs('#cart-count');
    const cartTotal      = qs('#cart-total');
    const cartJson       = qs('#cart_json');
    const qtyInput       = qs('#item-qty');
    const unitPrice      = qs('#unit-price');
    const stockHint      = qs('#stock-hint');
    const addonsSection  = qs('#addons-section');
    const variantPicker  = qs('#variant-picker');
    const variantButtons = qs('#variant-buttons');
    const saleForm       = qs('#sale-form');

    let selectedTile    = null;
    let selectedVariant = null;   // { id, name, variant, price, stock, image }
    let activeCategory  = tabs[0] ? tabs[0].dataset.cat : '';
    let cart            = [];
    let cartIdSeq       = 0;

    /* ── Category tabs ───────────────────────────────── */
    function filterGrid(cat) {
        activeCategory = cat;
        const q = searchInput ? searchInput.value.toLowerCase() : '';
        qsa('.product-tile', grid).forEach(t => {
            const inCat    = !cat || t.dataset.category === cat;
            const inSearch = !q   || t.dataset.name.toLowerCase().includes(q) || t.dataset.category.toLowerCase().includes(q);
            t.style.display = (inCat && inSearch) ? '' : 'none';
        });
        qsa('.picker-tab').forEach(b => {
            const active = b.dataset.cat === cat;
            b.classList.toggle('active', active);
            b.setAttribute('aria-selected', String(active));
        });
    }

    tabs.forEach(tab => tab.addEventListener('click', () => filterGrid(tab.dataset.cat)));

    /* ── Live search ─────────────────────────────────── */
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase();
            if (q) {
                qsa('.product-tile', grid).forEach(t => {
                    t.style.display = (t.dataset.name.toLowerCase().includes(q) || t.dataset.category.toLowerCase().includes(q)) ? '' : 'none';
                });
                qsa('.picker-tab').forEach(b => { b.classList.remove('active'); b.setAttribute('aria-selected', 'false'); });
                activeCategory = '';
            } else {
                filterGrid(activeCategory || (tabs[0] ? tabs[0].dataset.cat : ''));
            }
        });
    }

    /* ── Reset state ─────────────────────────────────── */
    function resetSelection() {
        if (selectedTile) { selectedTile.setAttribute('aria-pressed', 'false'); selectedTile = null; }
        selectedVariant = null;
        if (variantPicker)  variantPicker.style.display  = 'none';
        if (addonsSection)  addonsSection.style.display  = 'none';
        if (addToCartBtn)   addToCartBtn.disabled        = true;
        if (unitPrice)      unitPrice.textContent        = '—';
        if (stockHint)      stockHint.textContent        = 'Select a product above.';
        if (qtyInput)       qtyInput.value               = 1;
        qsa('.addon-cb').forEach(cb => { cb.checked = false; });
    }

    /* ── Apply a chosen variant ──────────────────────── */
    function applyVariant(v) {
        selectedVariant = {
            id: v.id,
            name: v.name,
            variant: v.variant,
            price: parseFloat(v.price),
            stock: parseInt(v.stock_quantity, 10),
            image: selectedTile?.querySelector('.tile-img img')?.currentSrc
                || selectedTile?.querySelector('.tile-img img')?.src
                || selectedTile?.dataset.image
                || '',
        };
        if (unitPrice)  unitPrice.textContent  = fmt(selectedVariant.price);
        if (qtyInput)   { qtyInput.max = selectedVariant.stock; if (parseInt(qtyInput.value, 10) > selectedVariant.stock) qtyInput.value = selectedVariant.stock; }
        if (stockHint)  stockHint.textContent  = selectedVariant.name + (selectedVariant.variant ? ' · ' + selectedVariant.variant : '') + ' — ' + selectedVariant.stock + ' in stock.';
        if (addonsSection) addonsSection.style.display = '';
        if (addToCartBtn)  addToCartBtn.disabled = false;
    }

    /* ── Tile click ──────────────────────────────────── */
    function selectTile(tile) {
        if (selectedTile && selectedTile !== tile) {
            selectedTile.setAttribute('aria-pressed', 'false');
        }
        selectedTile = tile;
        tile.setAttribute('aria-pressed', 'true');
        selectedVariant = null;
        if (addToCartBtn) addToCartBtn.disabled = true;
        if (addonsSection) addonsSection.style.display = 'none';
        qsa('.addon-cb').forEach(cb => { cb.checked = false; });

        const variants = JSON.parse(tile.dataset.variants || '[]');

        if (variants.length === 1) {
            // Single variant: auto-select immediately
            if (variantPicker) variantPicker.style.display = 'none';
            applyVariant(variants[0]);
        } else {
            // Multiple variants: show picker buttons
            if (variantButtons) {
                variantButtons.innerHTML = '';
                variants.forEach(v => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'variant-btn';
                    btn.textContent = v.variant;
                    btn.dataset.stock = v.stock_quantity;
                    if (parseInt(v.stock_quantity, 10) <= 0) { btn.disabled = true; btn.classList.add('out-of-stock'); }
                    btn.addEventListener('click', () => {
                        qsa('.variant-btn', variantButtons).forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        applyVariant(v);
                    });
                    variantButtons.appendChild(btn);
                });
            }
            if (variantPicker) variantPicker.style.display = '';
            if (stockHint) stockHint.textContent = tile.dataset.name + ' — choose a variant above.';
            if (unitPrice) unitPrice.textContent = '—';
        }
    }

    grid.addEventListener('click', e => {
        const tile = e.target.closest('.product-tile');
        if (tile) selectTile(tile);
    });

    /* ── Addon totals ────────────────────────────────── */
    function getAddonInfo() {
        const checked = qsa('.addon-cb:checked');
        const labels  = checked.map(cb => cb.value.split('|')[0]);
        const cents   = checked.reduce((sum, cb) => sum + parseInt(cb.value.split('|')[1] || '0', 10), 0);
        return { note: labels.join(', '), cents };
    }

    /* ── Add to cart ─────────────────────────────────── */
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', () => {
            if (!selectedVariant) return;
            const qty   = parseInt(qtyInput ? qtyInput.value : '1', 10);
            const stock = selectedVariant.stock;
            const qtyErr = qs('#qty-error');

            if (isNaN(qty) || qty < 1) { if (qtyErr) qtyErr.textContent = 'Enter a valid quantity.'; return; }
            if (qty > stock)            { if (qtyErr) qtyErr.textContent = 'Only ' + stock + ' in stock.'; return; }
            if (qtyErr) qtyErr.textContent = '';

            const { note, cents } = getAddonInfo();
            cart.push({
                _id:                ++cartIdSeq,
                product_id:         selectedVariant.id,
                name:               selectedVariant.name,
                variant:            selectedVariant.variant,
                image:              selectedVariant.image,
                price:              selectedVariant.price,
                qty,
                addons_note:        note,
                addons_total_cents: cents,
                subtotal:           (selectedVariant.price + cents) * qty,
            });
            renderCart();
            resetSelection();
        });
    }

    /* ── Cart rendering ──────────────────────────────── */
    function renderCart() {
        qsa('.cart-item', cartList || document).forEach(el => el.remove());

        if (cart.length === 0) {
            if (cartEmpty)  cartEmpty.style.display  = '';
            if (cartCount)  cartCount.textContent    = '0';
            if (cartTotal)  cartTotal.textContent    = '₱0';
            if (recordBtn)  recordBtn.disabled       = true;
            if (cartJson)   cartJson.value           = '';
            return;
        }
        if (cartEmpty) cartEmpty.style.display = 'none';

        const grand = cart.reduce((s, it) => s + it.subtotal, 0);

        cart.forEach(item => {
            const li = document.createElement('li');
            li.className   = 'cart-item';
            li.dataset.id  = item._id;
            li.innerHTML =
                '<div class="cart-item-img">' +
                (item.image ? '<img src="' + item.image + '" alt="" width="48" height="36" loading="lazy">' : '<span class="cart-img-placeholder"></span>') +
                '</div>' +
                '<div class="cart-item-body">' +
                '<strong>' + escHtml(item.name) + '</strong>' +
                '<small>' + escHtml(item.variant) + '</small>' +
                (item.addons_note ? '<small class="addon-label">' + escHtml(item.addons_note) + '</small>' : '') +
                '<span class="cart-item-meta">Qty: ' + item.qty + ' &middot; ' + fmt(item.subtotal) + '</span>' +
                '</div>' +
                '<button type="button" class="cart-remove" aria-label="Remove ' + escHtml(item.name) + '" data-id="' + item._id + '">&#x2715;</button>';
            if (cartList) cartList.appendChild(li);
        });

        if (cartCount) cartCount.textContent = cart.length;
        if (cartTotal) cartTotal.textContent = fmt(grand);
        if (recordBtn) recordBtn.disabled    = false;
        if (cartJson)  cartJson.value        = JSON.stringify(cart.map(it => ({
            product_id:         it.product_id,
            quantity:           it.qty,
            addons_note:        it.addons_note,
            addons_total_cents: it.addons_total_cents,
        })));
    }

    /* ── Remove from cart ───────────────────────────── */
    if (cartList) {
        cartList.addEventListener('click', e => {
            const btn = e.target.closest('.cart-remove');
            if (!btn) return;
            cart = cart.filter(it => it._id !== parseInt(btn.dataset.id, 10));
            renderCart();
        });
    }

    /* ── Form submit guard ──────────────────────────── */
    if (saleForm) {
        saleForm.addEventListener('submit', e => {
            if (cart.length === 0) { e.preventDefault(); alert('Your cart is empty. Add at least one item.'); }
        });
    }

    /* ── Utility ────────────────────────────────────── */
    function escHtml(str) {
        return String(str).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    /* ── Init ───────────────────────────────────────── */
    filterGrid(activeCategory);
}
