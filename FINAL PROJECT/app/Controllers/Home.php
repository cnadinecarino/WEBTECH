<?php
namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return $this->render(false);
    }

    private function render(bool $menuOnly)
    {
        $catalog = json_decode(file_get_contents(APPPATH . 'Data/menu.json'), true, 512, JSON_THROW_ON_ERROR);
        $databaseReady = false;
        try {
            $db = db_connect();
            if ($db->tableExists('products')) {
                $products = $db->table('products')->where('is_active', 1)->orderBy('id')->get()->getResultArray();
                $databaseReady = true;
                $catalog['items'] = $products;
                $catalog['categories'] = array_values(array_unique(array_merge($catalog['categories'], array_column($products, 'category'))));
            }
        } catch (\Throwable $e) {
            // The public cafe page stays useful while the local POS database is being set up.
            log_message('notice', 'Showing the supplied cafe menu while the POS database is unavailable.');
        }
        $reviews = json_decode(file_get_contents(APPPATH . 'Data/reviews.json'), true) ?? [];
        // Reviews are published only with a reviewer's name, exact quote and a source link.
        $reviews = array_filter($reviews, static fn ($r) => !empty($r['author']) && !empty($r['text']) && !empty($r['source']) && str_starts_with($r['source'], 'https://'));
        return view('site/home', ['catalog' => $catalog, 'cafe' => config('Cafe'), 'reviews' => array_values($reviews), 'menuOnly' => $menuOnly]);
    }

    public function menu()
    {
        return $this->render(true);
    }
}
