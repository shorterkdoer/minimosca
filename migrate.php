#!/usr/bin/env php
<?php
require_once __DIR__ . '/vendor/autoload.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Database\Connection;
use Database\MigrationManager;



// Configuración
$config = require __DIR__ . '/config/database.php';
$connection = new Connection($config['default']);
$migrationsPath = __DIR__ . '/storage/migrations';

$manager = new MigrationManager($connection, $migrationsPath);

// Procesar comando
$command = $argv[1] ?? 'help';

switch ($command) {
    case 'migrate':
        $manager->migrate();
        break;
        
    case 'rollback':
        $steps = $argv[2] ?? 1;
        $manager->rollback($steps);
        break;
        
    case 'reset':
        $manager->reset();
        break;
        
    case 'create':
        $name = $argv[2] ?? null;
        if ($name) {
            $manager->create($name);
        } else {
            echo "Uso: php migrate.php create <nombre_migracion>\n";
        }
        break;
        
    default:
        echo "Comandos disponibles:\n";
        echo "  migrate                 Ejecutar migraciones pendientes\n";
        echo "  rollback [steps]        Revertir migraciones (opcional: número de batches)\n";
        echo "  reset                   Revertir todas las migraciones\n";
        echo "  create <name>           Crear nueva migración\n";
        break;
}