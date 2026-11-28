<?php
$routes->setAutoRoute(false);
$routes->get('/', 'Home::index');
$routes->get('menu', 'Home::menu');
$routes->get('login', 'Auth::index');
$routes->get('admin/login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->group('', ['filter' => 'staffauth'], static function ($routes): void {
    $routes->post('logout', 'Auth::logout');
    $routes->get('pos', 'Pos::index');
    $routes->get('pos/record-sale', 'Pos::record');
    $routes->post('pos/record-sale', 'Pos::saveSale');
    $routes->get('pos/sales', 'Pos::sales');
    $routes->get('pos/sales/(:num)', 'Pos::receipt/$1');
    $routes->get('pos/receipt/(:alphanum)', 'Pos::receipt/$1');
    $routes->post('pos/sales/(:num)/delete', 'Pos::deleteSale/$1');
    $routes->get('pos/customers', 'Manage::customers');
    $routes->post('pos/customers', 'Manage::saveCustomer');
    $routes->post('pos/customers/(:num)', 'Manage::saveCustomer/$1');
    $routes->post('pos/customers/(:num)/delete', 'Manage::deleteCustomer/$1');
});
$routes->group('admin', ['filter' => 'staffauth:admin'], static function ($routes): void {
    $routes->get('/', 'Pos::index');
    $routes->get('products', 'Manage::products');
    $routes->post('products', 'Manage::saveProduct');
    $routes->post('products/(:num)', 'Manage::saveProduct/$1');
    $routes->post('products/(:num)/archive', 'Manage::archiveProduct/$1');
    $routes->get('staff', 'Manage::users');
    $routes->post('staff', 'Manage::saveUser');
    $routes->post('staff/(:num)', 'Manage::saveUser/$1');
    $routes->post('staff/(:num)/delete', 'Manage::deleteUser/$1');
});
