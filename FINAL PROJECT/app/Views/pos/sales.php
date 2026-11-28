<p class="page-description">Every recorded transaction, with the product, customer, staff member, quantity and amount at the time of sale.</p>
<section class="panel"><div class="panel-heading"><h2>All transactions <span class="count"><?= (int) $count ?></span></h2><form class="search-form" method="get" role="search"><label for="q" class="sr-only">Search sales</label><input id="q" name="q" value="<?= esc($q) ?>" placeholder="Product, customer or staff"><button type="submit" aria-label="Search sales"><?= icon('search') ?></button></form></div><div class="table-wrap"><table><thead><tr><th>Sale</th><th>Product</th><th>Customer</th><th>Staff</th><th>Qty</th><th>Total</th><th>Date &amp; time</th><th class="col-actions">Actions</th></tr></thead><tbody>
<?php foreach ($sales as $sale): ?>
<tr>
    <td><a href="<?= site_url('pos/sales/' . $sale['id']) ?>">#<?= str_pad((string) $sale['id'], 5, '0', STR_PAD_LEFT) ?></a></td>
    <td><strong><?= esc($sale['product_name']) ?></strong><small><?= esc($sale['variant']) ?></small><?php if (!empty($sale['addons_note'])): ?><small class="addon-label"><?= esc($sale['addons_note']) ?></small><?php endif ?></td>
    <td><?= esc($sale['customer_name'] ?: 'Walk-in customer') ?></td>
    <td><?= esc($sale['staff_name']) ?></td>
    <td><?= (int) $sale['quantity'] ?></td>
    <td class="money"><?= peso($sale['total_price']) ?></td>
    <td class="date-cell"><?= esc(date('M j, Y', strtotime($sale['created_at']))) ?><small><?= esc(date('g:i A', strtotime($sale['created_at']))) ?> PHT</small></td>
    <td class="col-actions">
        <form method="post" action="<?= site_url('pos/sales/' . $sale['id'] . '/delete') ?>" onsubmit="return confirm('Delete sale #<?= str_pad((string) $sale['id'], 5, '0', STR_PAD_LEFT) ?> and restore stock?')">
            <?= csrf_field() ?>
            <button type="submit" class="delete-row-btn" title="Delete sale"><?= icon('trash') ?></button>
        </form>
    </td>
</tr>
<?php endforeach ?>
<?php if (!$sales): ?><tr><td colspan="8" class="table-empty">No transactions found. Recorded sales will appear here.</td></tr><?php endif ?>
</tbody></table></div>
<?php if ($count > 20): ?><nav class="pagination" aria-label="Sales pages"><?php if ($page > 1): ?><a class="button secondary" href="<?= site_url('pos/sales?' . http_build_query(['q' => $q, 'page' => $page - 1])) ?>">Previous</a><?php endif ?><span>Page <?= (int) $page ?> of <?= (int) ceil($count / 20) ?></span><?php if ($page * 20 < $count): ?><a class="button secondary" href="<?= site_url('pos/sales?' . http_build_query(['q' => $q, 'page' => $page + 1])) ?>">Next</a><?php endif ?></nav><?php endif ?></section>
