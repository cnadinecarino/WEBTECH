<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
class MenuSeeder extends Seeder
{
    public function run()
    {
        $catalog = json_decode(file_get_contents(APPPATH . 'Data/menu.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($catalog['items'] as $row) {
            if ($this->db->table('products')->where(['name' => $row['name'], 'category' => $row['category'], 'variant' => $row['variant']])->countAllResults()) continue;
            $row['stock_quantity'] = 0;
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('products')->insert($row);
        }
    }
}
