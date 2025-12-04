<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
//echo "Conectando a la base de datos...\n";

require_once __DIR__ . '/../vendor/autoload.php';

$app = new Core\App();
$app->run(); 