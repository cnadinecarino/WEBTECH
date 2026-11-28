<p class="page-description">Pick items and add them to your cart. You can add multiple products before recording the sale.</p>

<div class="sale-layout" id="sale-wrapper">
<section class="panel sale-fields">
    <h2>Add items</h2>

    <!-- Product search -->
    <div class="product-picker-search">
        <input type="text" id="picker-search" class="picker-search-input" placeholder="Search by name or category…" autocomplete="off" aria-label="Search products">
    </div>

    <!-- Category tabs -->
    <div class="picker-tabs" role="tablist" aria-label="Product categories">
        <?php
        $categories = array_unique(array_column($products, 'category'));
        $categoryOrder = ['Signature coffee','Classic coffee','Non-coffee','Refreshers','Croffles'];
        usort($categories, fn($a,$b) => (array_search($a,$categoryOrder) ?: 99) <=> (array_search($b,$categoryOrder) ?: 99));
        foreach ($categories as $i => $cat):
        ?>
        <button type="button" class="picker-tab<?= $i === 0 ? ' active' : '' ?>"
            role="tab" data-cat="<?= esc($cat) ?>"
            aria-selected="<?= $i === 0 ? 'true' : 'false' ?>">
            <?= esc($cat) ?>
        </button>
        <?php endforeach ?>
    </div>

    <!-- Product grid: one tile per drink name, variants in data-attribute -->
    <div class="product-grid" id="product-grid" role="group" aria-label="Select a product">
    <?php
    // Group by name within category so Hot+Iced share one tile
    $grouped = [];
    foreach ($products as $p) {
        $key = $p['category'] . '|||' . $p['name'];
        if (!isset($grouped[$key])) {
            $grouped[$key] = ['name' => $p['name'], 'category' => $p['category'], 'image' => $p['image'], 'variants' => []];
        }
        $grouped[$key]['variants'][] = $p;
    }
    foreach ($grouped as $group):
        $first = $group['variants'][0];
        $variantsJson = json_encode($group['variants'], JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
        $minPrice = min(array_column($group['variants'], 'price'));
        $maxPrice = max(array_column($group['variants'], 'price'));
        $priceLabel = $minPrice == $maxPrice ? peso($minPrice) : peso($minPrice) . '–' . peso($maxPrice);
        $totalStock = array_sum(array_column($group['variants'], 'stock_quantity'));
    ?>
        <button type="button"
            class="product-tile"
            data-name="<?= esc($group['name']) ?>"
            data-category="<?= esc($group['category']) ?>"
            data-image="<?= $group['image'] ? esc(base_url($group['image'])) : '' ?>"
            data-variants="<?= esc($variantsJson) ?>"
            aria-pressed="false">
            <?php if ($group['image']): ?>
            <div class="tile-img">
                <img src="<?= base_url($group['image']) ?>" alt="" loading="lazy" width="100" height="75">
            </div>
            <?php endif ?>
            <div class="tile-body">
                <span class="tile-name"><?= esc($group['name']) ?></span>
                <?php if (count($group['variants']) === 1): ?>
                <span class="tile-variant"><?= esc($first['variant']) ?></span>
                <?php endif ?>
            </div>
            <div class="tile-footer">
                <span class="tile-price"><?= $priceLabel ?></span>
                <span class="tile-stock <?= $totalStock <= 5 ? 'low' : '' ?>">
                    <?= $totalStock ?> left
                </span>
            </div>
        </button>
    <?php endforeach ?>
    </div>
    <p class="field-hint" id="stock-hint" aria-live="polite" style="margin-top:12px">Select a product above.</p>

    <!-- Variant picker (shown when product has Hot/Iced or size options) -->
    <div id="variant-picker" class="variant-picker" style="display:none">
        <label>Choose variant</label>
        <div class="variant-buttons" id="variant-buttons"></div>
    </div>

    <!-- Quantity -->
    <div class="form-pair" style="margin-top:16px">
        <div>
            <label for="item-qty">Quantity <span>required</span></label>
            <input id="item-qty" type="number" min="1" max="10000" step="1" value="1" aria-describedby="qty-error">
            <p class="field-error" id="qty-error" aria-live="polite"></p>
        </div>
        <div>
            <label>Unit price</label>
            <output id="unit-price" class="field-output">—</output>
        </div>
    </div>

    <!-- Add-ons -->
    <fieldset class="addons-fieldset" id="addons-section" style="display:none">
        <legend>Customizations <span style="font-weight:400;font-size:13px;color:var(--muted)">optional</span></legend>
        <div class="addons-grid">
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Oat milk|40"> <span>Oat milk <strong>+₱40</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Whipped cream|30"> <span>Whipped cream <strong>+₱30</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Cream cheese foam|30"> <span>Cream cheese foam <strong>+₱30</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Flavored syrup|30"> <span>Flavored syrup <strong>+₱30</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Caramel drizzle|40"> <span>Caramel drizzle <strong>+₱40</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Extra espresso|40"> <span>Extra espresso <strong>+₱40</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Caramel sauce|40"> <span>Caramel sauce <strong>+₱40</strong></span></label>
            <label class="addon-check"><input type="checkbox" class="addon-cb" value="Matcha upgrade|50"> <span>Matcha upgrade <strong>+₱50</strong></span></label>
        </div>
    </fieldset>

    <button type="button" class="button" id="add-to-cart-btn" disabled style="margin-top:20px;width:100%">
        <?= icon('plus') ?> Add to cart
    </button>
</section>

<aside class="panel sale-summary">
    <h2>Cart <span class="count" id="cart-count">0</span></h2>

    <ul class="cart-list" id="cart-list">
        <li class="cart-empty" id="cart-empty">No items yet. Select a product and click "Add to cart".</li>
    </ul>

    <form method="post" action="<?= site_url('pos/record-sale') ?>" id="sale-form">
        <?= csrf_field() ?>
        <input type="hidden" name="request_key" value="<?= esc($requestKey) ?>">
        <input type="hidden" name="cart_json" id="cart_json">

        <div class="cart-divider"></div>

        <label for="customer_id" style="margin-top:16px;display:block">Customer <span>optional</span></label>
        <select id="customer_id" name="customer_id">
            <option value="">Walk-in customer</option>
            <?php foreach ($customers as $customer): ?>
            <option value="<?= (int)$customer['id'] ?>"><?= esc($customer['full_name']) ?> · <?= esc($customer['email']) ?></option>
            <?php endforeach ?>
        </select>

        <div class="sale-total" style="margin-top:16px">
            <span>Grand total</span>
            <strong id="cart-total">₱0</strong>
        </div>

        <p class="field-hint">Stock is updated when you submit.</p>
        <button class="button" id="record-button" type="submit" disabled><?= icon('check') ?>Record sale</button>
        <a class="cancel-link" href="<?= site_url('pos') ?>">Cancel</a>
    </form>
</aside>
</div>
