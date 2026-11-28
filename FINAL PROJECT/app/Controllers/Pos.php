<?php
namespace App\Controllers;

class Pos extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $today = date('Y-m-d');
        $totals = $db->table('sales')->selectSum('total_price', 'revenue')->selectSum('quantity', 'units')->selectCount('id', 'transactions')->where('created_at >=', $today . ' 00:00:00')->get()->getRowArray();
        return $this->page('pos/dashboard', [
            'totals'       => $totals,
            'lowStock'     => $db->table('products')->where('is_active', 1)->where('stock_quantity <=', 5)->orderBy('stock_quantity')->limit(6)->get()->getResultArray(),
            'recent'       => $db->table('sales')->orderBy('id', 'DESC')->limit(5)->get()->getResultArray(),
            'productCount' => $db->table('products')->where('is_active', 1)->countAllResults(),
        ], 'Overview');
    }

    public function record()
    {
        $key = bin2hex(random_bytes(32));
        $keys = (array) session('sale_nonces');
        $keys[] = $key;
        session()->set('sale_nonces', array_slice($keys, -20));
        return $this->page('pos/record_sale', [
            'products'   => db_connect()->table('products')->where('is_active', 1)->orderBy('category')->orderBy('name')->orderBy('price')->get()->getResultArray(),
            'customers'  => db_connect()->table('customers')->orderBy('full_name')->get()->getResultArray(),
            'requestKey' => $key,
        ], 'Record a sale');
    }

    public function saveSale()
    {
        try {
            $post       = (array) $this->request->getPost();
            $staffId    = (int) cafe_user()['id'];
            $cartJson   = $post['cart_json'] ?? '';
            $cart       = json_decode($cartJson, true, 10, JSON_THROW_ON_ERROR);

            if (!is_array($cart) || empty($cart)) {
                throw new \InvalidArgumentException('Your cart is empty. Add at least one item before recording a sale.');
            }
            if (count($cart) > 30) {
                throw new \InvalidArgumentException('Maximum 30 items per transaction.');
            }

            $requestKey = (string) ($post['request_key'] ?? '');
            $receiptId = substr(hash('sha256', $requestKey), 0, 16); // stable across safe form retries
            $service   = new \App\Services\SaleService();
            $ids       = [];

            foreach ($cart as $index => $item) {
                $ids[] = $service->record($staffId, array_merge($post, [
                    'product_id'  => $item['product_id'] ?? '',
                    'quantity'    => $item['quantity']   ?? 1,
                    'addons_note' => $item['addons_note'] ?? '',
                    'addons_total_cents' => (int) ($item['addons_total_cents'] ?? 0),
                    'receipt_id'  => $receiptId,
                    'line_number' => $index + 1,
                ]));
            }

            session()->set('sale_nonces', array_values(array_diff((array) session('sale_nonces'), [$requestKey])));

            return redirect()->to(site_url('pos/receipt/' . $receiptId))->with('success', count($ids) . ' item' . (count($ids) > 1 ? 's' : '') . ' recorded. Stock has been updated.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->to(site_url('pos/record-sale'))->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Sale recording failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->to(site_url('pos/record-sale'))->with('error', 'The sale was not completed. Your stock has not been changed. Please try again.');
        }
    }

    public function sales()
    {
        $q      = trim((string) $this->request->getGet('q'));
        $page   = max(1, (int) $this->request->getGet('page'));
        $builder = db_connect()->table('sales');
        if ($q !== '') $builder->groupStart()->like('product_name', $q)->orLike('customer_name', $q)->orLike('staff_name', $q)->groupEnd();
        $count = $builder->countAllResults(false);
        return $this->page('pos/sales', ['sales' => $builder->orderBy('id', 'DESC')->get(20, ($page - 1) * 20)->getResultArray(), 'q' => $q, 'page' => $page, 'count' => $count], 'Sales history');
    }

    public function receipt(string $receiptId)
    {
        $db    = db_connect();
        // Support both old numeric IDs (backward compat) and new receipt_id strings
        if (ctype_digit($receiptId)) {
            $sale = $db->table('sales')->where('id', (int) $receiptId)->get()->getRowArray();
            if (!$sale) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            $sales     = [$sale];
            $grandTotal = $sale['total_price'];
        } else {
            $sales = $db->table('sales')->where('receipt_id', $receiptId)->orderBy('id')->get()->getResultArray();
            if (!$sales) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            $grandTotal = array_sum(array_column($sales, 'total_price'));
        }
        return $this->page('pos/receipt', ['sales' => $sales, 'grandTotal' => $grandTotal, 'receiptId' => $receiptId], 'Receipt');
    }

    public function deleteSale(int $id)
    {
        $db   = db_connect();
        $sale = $db->table('sales')->where('id', $id)->get()->getRowArray();
        if (!$sale) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        // Restore stock
        $db->table('products')->set('stock_quantity', 'stock_quantity + ' . (int) $sale['quantity'], false)
           ->where('id', $sale['product_id'])->update();
        $db->table('sales')->delete(['id' => $id]);
        return redirect()->to(site_url('pos/sales'))->with('success', 'Sale #' . str_pad((string) $id, 5, '0', STR_PAD_LEFT) . ' deleted and stock restored.');
    }
}
