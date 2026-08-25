<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'weboldal');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

define('SITE_URL',   'http://localhost/weboldal');
define('ADMIN_URL',  'http://localhost/weboldal/admin');
define('ASSETS_URL', 'http://localhost/weboldal/assets');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL',  'http://localhost/weboldal/uploads/');

define('SITE_NAME',   'Weboldal CMS');
define('CMS_VERSION', '1.0.0');

date_default_timezone_set('Europe/Budapest');

ini_set('display_errors', 1);
error_reporting(E_ALL);