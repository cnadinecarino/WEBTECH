<?php
namespace App\Controllers;

use App\Services\AuthService;

class Auth extends BaseController
{
    public function index()
    {
        if (cafe_user()) return redirect()->to(site_url('pos'));
        return view('pos/login', ['cafe' => config('Cafe')]);
    }

    public function login()
    {
        $username = (string) $this->request->getPost('username');
        $password = (string) $this->request->getPost('password');
        $key = 'cafein_login_' . hash('sha256', $this->request->getIPAddress());
        if (!service('throttler')->check($key, 10, 300)) {
            return redirect()->to(site_url('login'))->with('error', 'Too many sign-in attempts. Please wait five minutes and try again.');
        }
        try {
            if ((new AuthService())->login($username, $password)) return redirect()->to(site_url('pos'));
        } catch (\Throwable $e) {
            log_message('error', 'Login database connection failed.');
            return redirect()->to(site_url('login'))->with('error', 'Sign-in is temporarily unavailable. Please check the database connection.');
        }
        return redirect()->to(site_url('login'))->with('error', 'The username or password is incorrect, or this account is inactive.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to(site_url('login'));
    }
}
