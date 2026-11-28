<?php
// Run from a terminal: php checks/preflight.php
$ok = true;
foreach (['PHP 8.2+' => version_compare(PHP_VERSION, '8.2', '>='), 'intl' => extension_loaded('intl'), 'mbstring' => extension_loaded('mbstring'), 'mysqli' => extension_loaded('mysqli'), 'gd' => extension_loaded('gd'), 'fileinfo' => extension_loaded('fileinfo')] as $label => $pass) {
    echo ($pass ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL; $ok = $ok && $pass;
}
$root = dirname(__DIR__);
foreach (['writable', 'writable/session', 'writable/cache', 'writable/logs', 'public/uploads/products', 'public/uploads/avatars'] as $directory) {
    $pass = is_dir($root . '/' . $directory) && is_writable($root . '/' . $directory);
    echo ($pass ? '[PASS] ' : '[FAIL] ') . $directory . ' is writable' . PHP_EOL; $ok = $ok && $pass;
}
echo (is_file($root . '/.env') ? '[PASS] .env exists' : '[ACTION] Copy env to .env and set your local database details.') . PHP_EOL;
exit($ok ? 0 : 1);
