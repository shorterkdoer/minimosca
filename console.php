#!/usr/bin/env php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use Core\CRUDGenerator;
use Database\Connection;
use Database\MigrationManager;
use Core\MasterDetailGenerator;

$config = require __DIR__ . '/config/database.php';
$connection = new Connection($config['default']);
$migrationsPath = __DIR__ . '/storage/migrations';

$migrationManager = new MigrationManager($connection, $migrationsPath);
$crudGenerator = new CRUDGenerator($connection, $migrationManager);

$command = $argv[1] ?? 'help';
$tableName = $argv[2] ?? null;

switch ($command) {
    case 'make:crud':
        if ($tableName) {
            $options = [];
            for ($i = 3; $i < count($argv); $i++) {
                if ($argv[$i] === '--no-migration') $options['create_migration'] = false;
                if ($argv[$i] === '--no-views') $options['create_views'] = false;
            }
            
            $result = $crudGenerator->generate($tableName, $options);
            echo "✅ CRUD generado para: {$tableName}\n";
        } else {
            echo "Uso: php console.php make:crud <table_name>\n";
        }
        break;
	// Agregar este caso al switch statement existente
	case 'make:master-detail':
		if ($tableName) {
			$detailTables = [];
			
			// Parsear tablas de detalle desde los argumentos
			for ($i = 3; $i < count($argv); $i++) {
				if (strpos($argv[$i], '--detail=') === 0) {
					$detailSpec = substr($argv[$i], 9); // Remover '--detail='
					$parts = explode(':', $detailSpec);
					$detailTable = $parts[0];
					$detailConfig = [
						'relationship_type' => $parts[1] ?? 'one_to_many',
						'foreign_key' => $parts[2] ?? "{$tableName}_id"
					];
					$detailTables[$detailTable] = $detailConfig;
				}
			}
			
			if (empty($detailTables)) {
				echo "Error: Debes especificar al menos una tabla detalle con --detail=tabla:tipo:foreign_key\n";
				break;
			}
			
			$generator = new MasterDetailGenerator($connection, $migrationManager);
			$result = $generator->generate($tableName, $detailTables);
			
			echo "✅ Master-Detail generado exitosamente\n";
			echo "📁 Maestro: {$tableName}\n";
			echo "📋 Detalles: " . implode(', ', array_keys($detailTables)) . "\n";
			echo "🔄 Tipo de relación: " . ($detailTables[array_key_first($detailTables)]['relationship_type'] ?? 'one_to_many') . "\n";
			
		} else {
			echo "Uso: php console.php make:master-detail <master_table> --detail=<detail_table>:<relationship_type>:<foreign_key>\n";
			echo "Ejemplo: php console.php make:master-detail orders --detail=order_items:one_to_many:order_id --detail=payments:one_to_many:order_id\n";
		}
		break;        
    default:
        echo "Comandos:\n  make:crud <table_name>  Generar CRUD completo\n";
        break;
}
