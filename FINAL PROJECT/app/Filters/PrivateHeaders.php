<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PrivateHeaders implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null) {}
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        if (preg_match('~(?:^|/)(login|logout|admin|pos)(?:/|$)~', trim($request->getUri()->getPath(), '/'))) {
            $response->setHeader('Cache-Control', 'no-store, private');
        }
    }
}
