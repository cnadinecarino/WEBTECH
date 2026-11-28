<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;

class CreateCafeTables extends Migration
{
    public function up()
    {
        $tableAttributes = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB'] : [];
        $id = ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true];
        $fk = ['type' => 'INT', 'unsigned' => true];
        $created = ['type' => 'DATETIME'];
        $money = ['type' => 'DECIMAL', 'constraint' => '10,2'];
        $text = static fn ($length, $null = false) => ['type' => 'VARCHAR', 'constraint' => $length, 'null' => $null];
        $this->forge->addField([
            'id' => $id, 'name' => $text(100), 'price' => $money,
            'stock_quantity' => ['type' => 'INT', 'default' => 0], 'image' => $text(255, true), 'created_at' => $created,
            'category' => $text(60), 'variant' => $text(60), 'description' => $text(500, true),
            'is_active' => ['type' => 'TINYINT', 'default' => 1],
        ]);
        $this->forge->addField('CHECK (price > 0 AND stock_quantity >= 0)');
        $this->forge->addKey('id', true); $this->forge->addKey(['is_active', 'category']);
        $this->forge->createTable('products', false, $tableAttributes);
        $this->forge->addField(['id' => $id, 'full_name' => $text(100), 'email' => $text(100), 'phone' => $text(20, true), 'created_at' => $created]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('customers', false, $tableAttributes);
        $this->forge->addField([
            'id' => $id, 'username' => $text(50), 'full_name' => $text(100), 'password' => $text(255),
            'avatar' => $text(255, true), 'created_at' => $created,
            'role' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'staff'],
            'is_active' => ['type' => 'TINYINT', 'default' => 1], 'auth_version' => ['type' => 'INT', 'default' => 1],
        ]);
        $this->forge->addKey('id', true); $this->forge->addUniqueKey('username');
        $this->forge->createTable('users', false, $tableAttributes);
        $this->forge->addField([
            'id' => $id, 'product_id' => $fk, 'customer_id' => array_merge($fk, ['null' => true]), 'sold_by' => $fk,
            'quantity' => ['type' => 'INT'], 'total_price' => $money, 'created_at' => $created,
            'unit_price' => $money, 'product_name' => $text(100), 'variant' => $text(60),
            'customer_name' => $text(100, true), 'staff_name' => $text(100), 'request_key' => $text(64),
        ]);
        $this->forge->addField('CHECK (quantity > 0 AND total_price > 0)');
        $this->forge->addKey('id', true); $this->forge->addKey('created_at'); $this->forge->addUniqueKey('request_key');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('customer_id', 'customers', 'id', 'RESTRICT', 'SET NULL');
        $this->forge->addForeignKey('sold_by', 'users', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('sales', false, $tableAttributes);
    }
    public function down()
    {
        foreach (['sales', 'users', 'customers', 'products'] as $table) $this->forge->dropTable($table);
    }
}
