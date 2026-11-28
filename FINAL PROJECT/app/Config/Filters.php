<?php
namespace Config;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\SecureHeaders;
class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf' => CSRF::class, 'forcehttps' => ForceHTTPS::class,
        'invalidchars' => InvalidChars::class, 'secureheaders' => SecureHeaders::class,
        'staffauth' => \App\Filters\StaffAuth::class, 'privateheaders' => \App\Filters\PrivateHeaders::class,
    ];
    public array $required = ['before' => ['forcehttps'], 'after' => []];
    public array $globals = ['before' => ['invalidchars', 'csrf'], 'after' => ['secureheaders', 'privateheaders']];
    public array $methods = [];
    public array $filters = [];
}
