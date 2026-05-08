<?php
// Entry point
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH',  ROOT_PATH . '/app');

require_once APP_PATH . '/Core/helpers.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/Auth.php';
require_once APP_PATH . '/Core/Controller.php';
require_once APP_PATH . '/Core/App.php';

session_start();

$app = new App();
$app->run();
