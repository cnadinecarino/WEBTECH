<?php
namespace App\Services;

final class AuthService
{
    public function current(): ?array
    {
        $id = session('user_id');
        if (!$id) return null;
        $user = db_connect()->table('users')->where('id', (int) $id)->get()->getRowArray();
        if (!$user || !(int) $user['is_active'] || (int) $user['auth_version'] !== (int) session('auth_version')) {
            session()->remove(['user_id', 'auth_version']);
            return null;
        }
        unset($user['password']);
        return $user;
    }

    public function login(string $username, string $password): bool
    {
        $user = db_connect()->table('users')->where('username', strtolower(trim($username)))->get()->getRowArray();
        // Always perform a password check, including when the username does not exist.
        $hash = $user['password'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = password_verify($password, $hash);
        if (!$valid || !$user || !(int) $user['is_active']) return false;
        session()->regenerate(true);
        session()->set(['user_id' => (int) $user['id'], 'auth_version' => (int) $user['auth_version']]);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            db_connect()->table('users')->where('id', $user['id'])->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return true;
    }
}
