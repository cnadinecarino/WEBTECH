<?php
namespace App\Services;

use App\Libraries\Fields;

final class SaleService
{
    public function record(int $staffId, array $input): int
    {
        $productId  = Fields::integer($input['product_id']  ?? '', 'Product',  1);
        $quantity   = Fields::integer($input['quantity']    ?? '', 'Quantity',  1, 10000);
        $customerId = ($input['customer_id'] ?? '') === '' ? null : Fields::integer($input['customer_id'], 'Customer', 1);
        $key        = Fields::text($input['request_key']    ?? '', 'Sale reference', 64);
        $receiptId  = $input['receipt_id'] ?? null;
        $addonsNote  = $input['addons_note'] ?? null;
        // JS sends addon totals in whole pesos (e.g. 30 for ₱30 whipped cream)
        // multiply by 100 to convert to cents before combining with productCents below
        $addonsRaw   = (int) ($input['addons_total_cents'] ?? 0);
        if ($addonsRaw < 0 || $addonsRaw > 10000) $addonsRaw = 0;
        $addonsCents = $addonsRaw * 100;  // now in cents, same unit as Fields::cents()

        if (!preg_match('/^[a-f0-9]{64}$/D', $key)) throw new \InvalidArgumentException('Reload the sale form and try again.');

        $db = db_connect();

        // For multi-item carts, idempotency is per receipt_id+product_id+quantity combo instead of per-request-key
        // We still check for the nonce on the first item and trust the receipt_id for the rest
        if (!in_array($key, (array) session('sale_nonces'), true)) {
            // Allow if a sale with this receipt_id already exists (retry of multi-item)
            if (!$receiptId || !$db->table('sales')->where('receipt_id', $receiptId)->countAllResults()) {
                throw new \InvalidArgumentException('The sale form has expired. Reload it and try again.');
            }
        }

        $db->transException(true);
        if (!$db->transBegin()) throw new \RuntimeException('A database transaction could not be started.');
        try {
            $staff = $db->table('users')->where(['id' => $staffId, 'is_active' => 1])->get()->getRowArray();
            if (!$staff) throw new \InvalidArgumentException('Your account is no longer active. Please sign in again.');

            $product = $db->table('products')->where(['id' => $productId, 'is_active' => 1])->get()->getRowArray();
            if (!$product) throw new \InvalidArgumentException('Product #' . $productId . ' is no longer active.');

            $customer = $customerId ? $db->table('customers')->where('id', $customerId)->get()->getRowArray() : null;
            if ($customerId && !$customer) throw new \InvalidArgumentException('The selected customer no longer exists.');

            $db->table('products')->set('stock_quantity', 'stock_quantity - ' . $quantity, false)
                ->where('id', $productId)->where('is_active', 1)->where('stock_quantity >=', $quantity)->update();
            if ($db->affectedRows() !== 1) {
                $remaining = $db->table('products')->where('id', $productId)->get()->getRowArray();
                if (!$remaining || !(int) $remaining['is_active']) throw new \InvalidArgumentException($product['name'] . ' is no longer active.');
                throw new \InvalidArgumentException('Not enough stock. ' . $product['name'] . ' only has ' . (int) ($remaining['stock_quantity'] ?? 0) . ' left.');
            }

            $productCents = Fields::cents($product['price']);
            $totalCents   = ($productCents * $quantity) + ($addonsCents * $quantity);
            if ($totalCents > 9999999999) throw new \InvalidArgumentException('Sale total exceeds supported limit. Use a smaller quantity.');

            $db->table('sales')->insert([
                'product_id'   => $productId,
                'customer_id'  => $customerId,
                'sold_by'      => $staffId,
                'quantity'     => $quantity,
                'total_price'  => Fields::decimal($totalCents),
                'unit_price'   => $product['price'],
                'product_name' => $product['name'],
                'variant'      => $product['variant'],
                'customer_name'=> $customer['full_name'] ?? null,
                'staff_name'   => $staff['full_name'],
                'addons_note'  => $addonsNote ?: null,
                'receipt_id'   => $receiptId,
                'request_key'  => substr($key, 0, 60) . '_' . ($receiptId ?? 'x') . '_' . $productId,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            $id = (int) $db->insertID();
            if (!$db->transStatus())  throw new \RuntimeException('The sale could not be recorded.');
            if (!$db->transCommit())  throw new \RuntimeException('The sale could not be committed.');

            // Clear nonce after first successful item in this batch
            session()->set('sale_nonces', array_values(array_diff((array) session('sale_nonces'), [$key])));
            return $id;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }
}
