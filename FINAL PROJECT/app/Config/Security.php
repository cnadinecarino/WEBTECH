<?php
namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    public string $csrfProtection = 'session';
    public bool $tokenRandomize = true;
    public string $tokenName = 'cafein_csrf';
    public string $headerName = 'X-CSRF-TOKEN';
    public string $cookieName = 'cafein_csrf_cookie';
    public int $expires = 43200;
    public bool $regenerate = false;
    public bool $redirect = false;
}
