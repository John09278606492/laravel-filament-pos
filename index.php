<?php
// Simulate .htaccess rewrite
if (!isset($_SERVER['REQUEST_URI'])) {
    $_SERVER['REQUEST_URI'] = '/';
}
$_SERVER['SCRIPT_NAME'] = '/index.php';

// Load Laravel
require __DIR__ . '/public/index.php';
