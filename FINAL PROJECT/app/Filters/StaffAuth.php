<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class StaffAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = (new \App\Services\AuthService())->current();
        if (!$user) return redirect()->to(site_url('login'))->with('error', 'Please sign in to access the POS.');
        if (in_array('admin', $arguments ?? [], true) && $user['role'] !== 'admin') {
            return service('response')->setStatusCode(403)->setBody(view('pos/forbidden'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
