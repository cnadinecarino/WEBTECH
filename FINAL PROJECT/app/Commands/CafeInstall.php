<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class CafeInstall extends BaseCommand
{
    protected $group = 'CAFE!N';
    protected $name = 'cafein:install';
    protected $description = 'Create the required tables, seed the official menu, and create the first admin.';
    public function run(array $params)
    {
        try {
            if (!service('migrations')->latest()) throw new \RuntimeException('Migrations did not finish.');
            \Config\Database::seeder()->call('MenuSeeder');
            $db = db_connect();
            if ($db->table('users')->countAllResults() === 0) {
                $username = strtolower(trim(CLI::prompt('Admin username', 'admin')));
                $fullName = trim(CLI::prompt('Admin full name', 'Cafe Administrator'));
                if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,49}$/D', $username) || $fullName === '' || mb_strlen($fullName) > 100) throw new \InvalidArgumentException('Use a valid username and full name.');
                $password = bin2hex(random_bytes(10));
                $db->table('users')->insert(['username' => $username, 'full_name' => $fullName, 'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'auth_version' => 1, 'created_at' => date('Y-m-d H:i:s')]);
                CLI::write('Admin username: ' . $username, 'green');
                CLI::write('Initial password: ' . $password, 'yellow');
                CLI::write('Save this password now. Change it in Staff accounts after signing in.');
            }
            CLI::write('CAFE!N is ready. Products start at zero stock: enter actual stock in Products & stock.', 'green');
        } catch (\Throwable $e) {
            CLI::error('Setup failed: ' . $e->getMessage());
            CLI::write('Check your .env database settings, permissions and PHP extensions.');
        }
    }
}
