<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CafeAdmin extends BaseCommand
{
    protected $group = 'CAFE!N';
    protected $name = 'cafein:admin';
    protected $description = 'Create the first administrator after manually importing the database SQL.';
    public function run(array $params)
    {
        try {
            $db = db_connect();
            if ($db->table('users')->countAllResults() > 0) { CLI::error('A staff account already exists. Use Staff accounts while signed in as an administrator.'); return; }
            $username = strtolower(trim(CLI::prompt('Admin username', 'admin')));
            $name = trim(CLI::prompt('Admin full name', 'Cafe Administrator'));
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,49}$/D', $username) || $name === '' || mb_strlen($name) > 100) throw new \InvalidArgumentException('Use a valid username and full name.');
            $password = bin2hex(random_bytes(10));
            $db->table('users')->insert(['username' => $username, 'full_name' => $name, 'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'auth_version' => 1, 'created_at' => date('Y-m-d H:i:s')]);
            CLI::write('Admin username: ' . $username, 'green');
            CLI::write('Initial password: ' . $password, 'yellow');
            CLI::write('Save this password. Change it in Staff accounts after signing in.');
        } catch (\Throwable $e) { CLI::error('Could not create the first administrator: ' . $e->getMessage()); }
    }
}
