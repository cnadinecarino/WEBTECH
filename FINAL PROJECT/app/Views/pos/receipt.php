<section class="panel receipt">
    <div class="receipt-brand">CAFE!N<span>Point of sale receipt</span></div>
    <h2>Sale recorded.</h2>
    <p class="receipt-number">
        <?php if (count($sales) === 1): ?>
        #<?= str_pad((string) $sales[0]['id'], 5, '0', STR_PAD_LEFT) ?>
        <?php else: ?>
        Receipt #<?= strtoupper(substr($receiptId, 0, 8)) ?>
        <?php endif ?>
        · <?= esc(date('M j, Y · g:i A', strtotime($sales[0]['created_at']))) ?> PHT
    </p>

    <?php foreach ($sales as $i => $sale): ?>
    <dl class="receipt-details <?= count($sales) > 1 ? 'receipt-item-block' : '' ?>">
        <?php if (count($sales) > 1): ?>
        <div class="receipt-item-label"><strong>Item <?= $i + 1 ?></strong></div>
        <?php endif ?>
        <div>
            <dt>Product</dt>
            <dd><?= esc($sale['product_name']) ?><small><?= esc($sale['variant']) ?></small></dd>
        </div>
        <?php if (!empty($sale['addons_note'])): ?>
        <div>
            <dt>Add-ons</dt>
            <dd><?= esc($sale['addons_note']) ?></dd>
        </div>
        <?php endif ?>
        <div>
            <dt>Quantity</dt>
            <dd><?= (int) $sale['quantity'] ?></dd>
        </div>
        <div>
            <dt>Unit price</dt>
            <dd><?= peso($sale['unit_price']) ?></dd>
        </div>
        <?php if (count($sales) > 1): ?>
        <div>
            <dt>Subtotal</dt>
            <dd><?= peso($sale['total_price']) ?></dd>
        </div>
        <?php endif ?>
    </dl>
    <?php endforeach ?>

    <dl class="receipt-details" style="margin-top:0">
        <div>
            <dt>Customer</dt>
            <dd><?= esc($sales[0]['customer_name'] ?: 'Walk-in customer') ?></dd>
        </div>
        <div>
            <dt>Recorded by</dt>
            <dd><?= esc($sales[0]['staff_name']) ?></dd>
        </div>
    </dl>

    <div class="sale-total">
        <span>Grand total</span>
        <strong><?= peso($grandTotal) ?></strong>
    </div>

    <p class="field-hint">Saved in your cafe sales history.</p>

    <div class="form-actions no-print">
        <a class="button" href="<?= site_url('pos/record-sale') ?>">Next sale <?= icon('arrow') ?></a>
        <button class="button secondary" type="button" data-print>Print record</button>
    </div>

    <?php if (count($sales) === 1): ?>
    <form method="post" action="<?= site_url('pos/sales/' . $sales[0]['id'] . '/delete') ?>" class="delete-sale-form no-print" onsubmit="return confirm('Delete this sale and restore stock?')">
        <?= csrf_field() ?>
        <button type="submit" class="delete-link"><?= icon('trash') ?> Delete sale &amp; restore stock</button>
    </form>
    <?php endif ?>

    <a class="cancel-link no-print" href="<?= site_url('pos/sales') ?>">Back to sales history</a>
</section>
