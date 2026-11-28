'use strict';
(() => {
    /* ── Mobile nav ─────────────────────────────── */
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.site-nav');
    toggle?.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        nav.classList.toggle('is-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    });
    const closeNav = () => {
        nav?.classList.remove('is-open');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.setAttribute('aria-label', 'Open navigation');
        document.body.style.overflow = '';
    };
    nav?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeNav));
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && toggle?.getAttribute('aria-expanded') === 'true') { closeNav(); toggle.focus(); }
    });

    /* ── Menu data ──────────────────────────────── */
    const data = document.getElementById('menu-data');
    const list = document.getElementById('menu-list');
    if (!data || !list) return;

    const catalog = JSON.parse(data.textContent);
    const categoryBtns = [...document.querySelectorAll('[data-category]')];
    const searchInput = document.getElementById('menu-search');
    const isFull = list.dataset.full === 'true';

    const money = n => new Intl.NumberFormat('en-PH', {
        style: 'currency', currency: 'PHP', maximumFractionDigits: Number(n) % 1 ? 2 : 0
    }).format(n);

    /* ── Category emoji map ─────────────────────── */
    const catEmoji = {
        'Signature coffee': '☕',
        'Classic coffee':   '🤍',
        'Non-coffee':       '🍵',
        'Refreshers':       '🍋',
        'Croffles':         '🥐',
        'Customs':          '✨',
    };

    /* ── Build grouped items (by name within category) ─ */
    function getGroups(category) {
        const groups = new Map();
        catalog.items
            .filter(p => p.category === category)
            .forEach(p => {
                const existing = groups.get(p.name) || [];
                existing.push(p);
                groups.set(p.name, existing);
            });
        return groups;
    }

    /* ── Render a card ──────────────────────────── */
    function makeCard(name, variants) {
        const card = document.createElement('article');
        card.className = 'menu-card';

        // Image
        const anyImage = variants.find(v => v.image)?.image;
        if (anyImage) {
            const imgWrap = document.createElement('div');
            imgWrap.className = 'menu-card-img';
            const img = document.createElement('img');
            img.src = anyImage.startsWith('http') ? anyImage : '/' + anyImage;
            img.alt = name;
            img.loading = 'lazy';
            img.width = 400;
            img.height = 300;
            imgWrap.appendChild(img);
            card.appendChild(imgWrap);
        } else {
            const ph = document.createElement('div');
            ph.className = 'menu-card-img-placeholder';
            ph.setAttribute('aria-hidden', 'true');
            ph.textContent = catEmoji[variants[0]?.category] || '☕';
            card.appendChild(ph);
        }

        // Body
        const body = document.createElement('div');
        body.className = 'menu-card-body';

        const nameEl = document.createElement('div');
        nameEl.className = 'menu-card-name';
        nameEl.textContent = name;
        body.appendChild(nameEl);

        // Description
        const desc = variants[0]?.description;
        if (desc) {
            const descEl = document.createElement('div');
            descEl.className = 'menu-card-desc';
            descEl.textContent = desc;
            body.appendChild(descEl);
        }

        // Footer — pricing
        const footer = document.createElement('div');
        footer.className = 'menu-card-footer';

        const isSingle = variants[0]?.category === 'Croffles' || variants[0]?.category === 'Customs';
        const isSignature = variants[0]?.category === 'Signature coffee';

        if (isSingle) {
            const priceEl = document.createElement('div');
            priceEl.className = 'menu-price-group';
            const lbl = document.createElement('div');
            lbl.className = 'menu-price-label';
            const noteSpan = document.createElement('span');
            noteSpan.textContent = variants[0]?.variant || '';
            lbl.appendChild(noteSpan);
            const pSpan = document.createElement('span');
            pSpan.className = 'menu-price';
            pSpan.textContent = money(variants[0]?.price);
            lbl.appendChild(pSpan);
            priceEl.appendChild(lbl);
            footer.appendChild(priceEl);
        } else {
            const priceGroup = document.createElement('div');
            priceGroup.className = 'menu-price-group';

            variants.forEach(v => {
                const lbl = document.createElement('div');
                lbl.className = 'menu-price-label';
                const variantSpan = document.createElement('span');
                variantSpan.textContent = isSignature
                    ? (v.variant.startsWith('12') ? '12 oz' : '16 oz')
                    : (v.variant === 'Hot' || v.variant.includes('hot') ? 'Hot' : 'Iced');
                lbl.appendChild(variantSpan);
                const priceSpan = document.createElement('span');
                priceSpan.className = 'menu-price';
                priceSpan.textContent = money(v.price);
                lbl.appendChild(priceSpan);
                priceGroup.appendChild(lbl);
            });
            footer.appendChild(priceGroup);
        }

        body.appendChild(footer);
        card.appendChild(body);
        return card;
    }

    /* ── Render all cards for a category ────────── */
    let currentCategory = '';
    let rendering       = false;   // guard against double renders

    function render(category, searchQuery) {
        if (rendering) return;
        rendering = true;

        currentCategory = category;
        categoryBtns.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.category === category)));
        list.innerHTML = '';   // clear — works in all browsers

        const groups = getGroups(category);
        const q = (searchQuery || '').toLowerCase().trim();

        let entries = [...groups.entries()];

        // Apply search filter across all items if query given
        if (q) {
            const searchMap = new Map();
            catalog.items.forEach(p => {
                if (p.name.toLowerCase().includes(q) ||
                    p.category.toLowerCase().includes(q) ||
                    (p.description || '').toLowerCase().includes(q)) {
                    const ex = searchMap.get(p.name) || [];
                    ex.push(p);
                    searchMap.set(p.name, ex);
                }
            });
            entries = [...searchMap.entries()];
        }

        // Deduplicate by name (belt-and-suspenders)
        const seen = new Set();
        entries = entries.filter(([name]) => {
            if (seen.has(name)) return false;
            seen.add(name);
            return true;
        });

        if (!isFull && !q) {
            entries = entries.slice(0, 6);
        }

        if (!entries.length) {
            const empty = document.createElement('p');
            empty.className = 'menu-empty';
            empty.textContent = q ? `No items match "${searchQuery}".` : 'Nothing in this category right now.';
            list.appendChild(empty);
            rendering = false;
            return;
        }

        entries.forEach(([name, variants]) => {
            list.appendChild(makeCard(name, variants));
        });

        rendering = false;
    }

    /* ── Category button clicks ──────────────────── */
    categoryBtns.forEach(b => b.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        render(b.dataset.category, '');
    }));

    /* ── Search ──────────────────────────────────── */
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim();
            if (q) {
                categoryBtns.forEach(b => b.setAttribute('aria-pressed', 'false'));
                render(currentCategory, q);
            } else {
                render(currentCategory, '');
            }
        });
    }

    /* ── Initial render ──────────────────────────── */
    const slug = t => t.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    const initial =
        categoryBtns.find(b => slug(b.dataset.category) === location.hash.slice(1))?.dataset.category
        || categoryBtns[0]?.dataset.category;
    if (initial) render(initial, '');
})();
