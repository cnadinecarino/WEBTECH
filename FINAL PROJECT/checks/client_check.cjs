/* Execute the actual menu and sale scripts against a small DOM contract.
   These verify client behavior; they are not a substitute for browser tests. */
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const root = path.resolve(__dirname, '..');

class Element {
    constructor(tag = 'div') {
        this.tagName = tag;
        this.children = [];
        this.dataset = {};
        this.attributes = {};
        this.events = {};
        this.textContent = '';
        this.value = '';
        this.className = '';
        this.style = {};
        this.classList = { toggle() {}, remove() {} };
    }
    append(...children) { this.children.push(...children); }
    appendChild(child) { this.children.push(child); return child; }
    replaceChildren(...children) { this.children = children; }
    set innerHTML(value) { this._innerHTML = value; if (value === '') this.children = []; }
    get innerHTML() { return this._innerHTML || ''; }
    setAttribute(key, value) { this.attributes[key] = value; }
    getAttribute(key) { return this.attributes[key]; }
    addEventListener(key, callback) { this.events[key] = callback; }
    querySelector() { return null; }
    querySelectorAll() { return []; }
    setCustomValidity(value) { this.validationMessage = value; }
}

function menuTest(full) {
    const catalog = JSON.parse(fs.readFileSync(path.join(root, 'app/Data/menu.json'), 'utf8'));
    const list = new Element();
    list.dataset.full = String(full);
    const data = new Element();
    data.textContent = JSON.stringify(catalog);
    const buttons = catalog.categories.map(category => {
        const button = new Element('button');
        button.dataset.category = category;
        return button;
    });
    const document = {
        querySelector: () => null,
        querySelectorAll: selector => selector === '[data-category]' ? buttons : [],
        getElementById: id => ({ 'menu-data': data, 'menu-list': list }[id] || null),
        createElement: tag => new Element(tag),
        addEventListener() {},
    };

    vm.runInNewContext(
        fs.readFileSync(path.join(root, 'public/assets/site.js'), 'utf8'),
        { document, location: { hash: '' }, Intl, URL },
    );

    assert.equal(list.children.length, full ? 17 : 6);
    buttons.find(button => button.dataset.category === 'Non-coffee').events.click();
    const matcha = list.children.find(row => row.children[1]?.children[0]?.textContent === 'Matcha Latte');
    const matchaPrices = matcha.children[1].children.at(-1).children[0].children;
    assert.equal(matchaPrices[0].children[1].textContent, '\u20b1120');
    assert.equal(matchaPrices[1].children[1].textContent, '\u20b1145');

    buttons.find(button => button.dataset.category === 'Croffles').events.click();
    const plain = list.children[0];
    assert.equal(plain.children[1].children[0].textContent, 'Plain');
    assert.equal(plain.children[1].children.at(-1).children[0].children[0].children[1].textContent, '\u20b185');
    if (full) assert.equal(list.children.length, 10);
    assert.equal(
        buttons.find(button => button.dataset.category === 'Croffles').attributes['aria-pressed'],
        'true',
    );
    console.log(`PASS official menu rendering, category switching and exact prices (${full ? 'full menu' : 'landing page'})`);
}

function saleTest() {
    const selectors = [
        '#product-grid', '#add-to-cart-btn', '#record-button', '#cart-list',
        '#cart-empty', '#cart-count', '#cart-total', '#cart_json', '#item-qty',
        '#unit-price', '#stock-hint', '#addons-section', '#variant-picker',
        '#variant-buttons', '#sale-form', '#qty-error',
    ];
    const elements = Object.fromEntries(selectors.map(selector => [selector, new Element()]));
    const grid = elements['#product-grid'];
    const tab = new Element('button');
    tab.dataset.cat = 'Signature coffee';
    const tile = new Element('button');
    tile.dataset.category = 'Signature coffee';
    tile.dataset.name = 'Cafe Mocha';
    tile.dataset.variants = JSON.stringify([{
        id: 1,
        name: 'Cafe Mocha',
        variant: '12 oz hot / iced',
        price: '130.10',
        stock_quantity: '5',
        image: '',
    }]);
    tile.style = {};
    grid.querySelectorAll = selector => selector === '.product-tile' ? [tile] : [];
    const quantity = elements['#item-qty'];
    quantity.value = '3';
    const document = {
        querySelector: selector => elements[selector] || null,
        querySelectorAll: selector => selector === '.picker-tab' ? [tab] : [],
        addEventListener() {},
        createElement: tag => new Element(tag),
    };

    vm.runInNewContext(
        fs.readFileSync(path.join(root, 'public/assets/pos.js'), 'utf8'),
        { document, Intl, Number, URL, window: {} },
    );

    grid.events.click({ target: { closest: () => tile } });
    assert.equal(elements['#unit-price'].textContent, '\u20b1130.10');
    assert.equal(elements['#add-to-cart-btn'].disabled, false);
    elements['#add-to-cart-btn'].events.click();
    assert.equal(elements['#cart-total'].textContent, '\u20b1390.30');
    assert.equal(elements['#record-button'].disabled, false);
    assert.equal(JSON.parse(elements['#cart_json'].value)[0].quantity, 3);

    grid.events.click({ target: { closest: () => tile } });
    quantity.value = '6';
    elements['#add-to-cart-btn'].events.click();
    assert.match(elements['#qty-error'].textContent, /Only 5 in stock/);
    assert.equal(elements['#cart-total'].textContent, '\u20b1390.30');
    console.log('PASS cart selection, server payload, total calculation and overselling guard');
}

menuTest(false);
menuTest(true);
saleTest();
