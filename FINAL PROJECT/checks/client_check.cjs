/* Execute the actual menu and sale scripts against a small DOM contract.
   These verify client behavior; they are not a substitute for browser tests. */
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
class Element {
    constructor(tag = 'div') { this.tagName = tag; this.children = []; this.dataset = {}; this.attributes = {}; this.events = {}; this.style = {}; this.textContent = ''; this.value = ''; this.className = ''; this.classList = {toggle(){},remove(){},add(){}}; }
    set innerHTML(value) { this._innerHTML = value; if (value === '') this.children = []; }
    get innerHTML() { return this._innerHTML || ''; }
    append(...children) { this.children.push(...children); }
    appendChild(child) { this.children.push(child); return child; }
    replaceChildren(...children) { this.children = children; }
    setAttribute(k,v) { this.attributes[k] = v; }
    getAttribute(k) { return this.attributes[k]; }
    addEventListener(k,f) { this.events[k] = f; }
    querySelectorAll() { return []; }
    setCustomValidity(value) { this.validationMessage = value; }
}
function menuTest(full) {
    const catalog = JSON.parse(fs.readFileSync(path.join(root,'app/Data/menu.json'),'utf8'));
    const list = new Element(); list.dataset.full = String(full);
    const data = new Element(); data.textContent = JSON.stringify(catalog);
    const buttons = catalog.categories.map(category => { const b = new Element('button'); b.dataset.category = category; return b; });
    const document = {querySelector: () => null, querySelectorAll: s => s === '[data-category]' ? buttons : [], getElementById: id => ({'menu-data':data,'menu-list':list}[id] || null), createElement: tag => new Element(tag), addEventListener(){}};
    vm.runInNewContext(fs.readFileSync(path.join(root,'public/assets/site.js'),'utf8'), {document,location:{hash:''},Intl,URL});
    assert.equal(list.children.length, full ? 17 : 6);
    buttons.find(b => b.dataset.category === 'Non-coffee').events.click();
    const matcha = list.children.find(row => row.children[1]?.children[0]?.textContent === 'Matcha Latte');
    const matchaPrices = matcha.children[1].children[1].children[0].children;
    assert.equal(matchaPrices[0].children[1].textContent, '₱120'); assert.equal(matchaPrices[1].children[1].textContent, '₱145');
    buttons.find(b => b.dataset.category === 'Croffles').events.click();
    assert.equal(list.children[0].children[1].children[0].textContent,'Plain');
    assert.equal(list.children[0].children[1].children[1].children[0].children[0].children[1].textContent,'₱85');
    if (full) assert.equal(list.children.length, 10);
    assert.equal(buttons.find(b=>b.dataset.category==='Croffles').attributes['aria-pressed'],'true');
    console.log('PASS official menu rendering, category switching and exact prices ('+(full?'full menu':'landing page')+')');
}
function saleTest() {
    const selectors = ['#product-grid','#picker-search','#add-to-cart-btn','#record-button','#cart-list','#cart-empty','#cart-count','#cart-total','#cart_json','#item-qty','#unit-price','#stock-hint','#addons-section','#variant-picker','#variant-buttons','#sale-form','#qty-error'];
    const elements = Object.fromEntries(selectors.map(selector => [selector, new Element()]));
    const tile = new Element('button');
    tile.dataset.name = 'Cafe Mocha'; tile.dataset.category = 'Signature coffee';
    tile.dataset.variants = JSON.stringify([{id:1,name:'Cafe Mocha',variant:'12 oz hot / iced',price:'130.10',stock_quantity:'5',image:''}]);
    const tab = new Element('button'); tab.dataset.cat = 'Signature coffee';
    elements['#item-qty'].value = '3';
    const document = {
        querySelector: selector => elements[selector] || null,
        querySelectorAll: selector => selector === '.picker-tab' ? [tab] : selector === '.product-tile' ? [tile] : [],
        createElement: tag => new Element(tag),
        addEventListener() {},
    };
    vm.runInNewContext(fs.readFileSync(path.join(root,'public/assets/pos.js'),'utf8'),{document,Intl,Number,URL,window:{print(){}}});
    elements['#product-grid'].events.click({target:{closest:() => tile}});
    assert.equal(elements['#unit-price'].textContent,'₱130.10');
    elements['#add-to-cart-btn'].events.click();
    assert.equal(elements['#cart-total'].textContent,'₱390.30');
    assert.equal(elements['#record-button'].disabled,false);
    assert.deepEqual(JSON.parse(elements['#cart_json'].value), [{product_id:1,quantity:3,addons_note:'',addons_total_cents:0}]);
    console.log('PASS sale product selection, exact total, cart payload and submission state');
}
menuTest(false);menuTest(true);saleTest();
