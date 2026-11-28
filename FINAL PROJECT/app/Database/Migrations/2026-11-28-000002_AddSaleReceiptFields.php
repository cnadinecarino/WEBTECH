<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSaleReceiptFields extends Migration
{
    public function up()
    {
        $fields = [];
        if (! $this->db->fieldExists('addons_note', 'sales')) {
            $fields['addons_note'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
        }
        if (! $this->db->fieldExists('receipt_id', 'sales')) {
            $fields['receipt_id'] = ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true];
        }
        if ($fields !== []) {
            $this->forge->addColumn('sales', $fields);
        }
        $this->forge->addKey('receipt_id', false, false, 'sales_receipt_id');
        $this->forge->processIndexes('sales');
    }

    public function down()
    {
        if ($this->db->fieldExists('receipt_id', 'sales')) {
            $this->forge->dropKey('sales', 'sales_receipt_id');
            $this->forge->dropColumn('sales', 'receipt_id');
        }
        if ($this->db->fieldExists('addons_note', 'sales')) {
            $this->forge->dropColumn('sales', 'addons_note');
        }
    }
}
