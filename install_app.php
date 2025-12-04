<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

/**
 * Script de instalación de demo "Agenda de turnos" para Minimosca
 *
 * Pasos:
 *  1) Ejecuta migrate.php para crear las tablas base del framework
 *  2) Crea las tablas de la demo (especialidades, pacientes, profesionales, consultas, consulta_items)
 *  3) Ejecuta crudmaker.php y mdmaker.php para generar Models/Controllers/Views/Rutas/Menú
 *  4) Inserta algunos datos de ejemplo
 */

// ---------------------------------------------------------------------
// 1) Conexión a base de datos (ajustar según tu config/database.php)
// ---------------------------------------------------------------------

$config = require __DIR__ . '/config/database.php'; // ajustá si tu archivo es otro

$host     = $config['host']     ?? 'localhost';
$database = $config['database'] ?? 'mm_turnos';
$user     = $config['username'] ?? 'root';
$pass     = $config['password'] ?? '';

$dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $database);

$pdo = new PDO($dsn, $user, $pass, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

echo "Conectado a la base de datos {$database} en {$host}\n\n";

// ---------------------------------------------------------------------
// 2) Ejecutar migrate.php (core del framework)
// ---------------------------------------------------------------------

echo "Ejecutando migrate.php (tablas base del framework)...\n";

$cmd = escapeshellcmd(PHP_BINARY . ' migrate.php');
passthru($cmd, $exitCode);

if ($exitCode !== 0) {
    echo "ATENCIÓN: migrate.php devolvió código {$exitCode}. Revisá errores antes de seguir.\n";
} else {
    echo "migrate.php finalizado.\n\n";
}

// ---------------------------------------------------------------------
// 3) Crear tablas de la demo
// ---------------------------------------------------------------------

$sqlFiles = [
    'especialidades.sql',
    'pacientes.sql',
    'profesionales.sql',
    'consultas.sql',
    'consulta_items.sql',
];

foreach ($sqlFiles as $file) {
    $path = __DIR__ . '/database/sql/' . $file;
    if (!is_file($path)) {
        echo "[WARN] No se encontró {$path}, omitiendo.\n";
        continue;
    }
    echo "Creando/actualizando tabla desde {$file}...\n";
    $sql = file_get_contents($path);
    $pdo->exec($sql);
}

echo "\nTablas de demo creadas.\n\n";

// ---------------------------------------------------------------------
// 4) Generar CRUDs y Master-Detail con crudmaker/mdmaker
// ---------------------------------------------------------------------

// Asegurate de tener crudmaker.php y mdmaker.php en la raíz
$baseDir = __DIR__;

$commands = [
    // CRUD simples
    PHP_BINARY . ' crudmaker.php database/sql/especialidades.sql',
    PHP_BINARY . ' crudmaker.php database/sql/pacientes.sql',
    PHP_BINARY . ' crudmaker.php database/sql/profesionales.sql',
    // Master-Detail: consultas + consulta_items
    PHP_BINARY . ' mdmaker.php database/sql/consultas.sql database/sql/consulta_items.sql',
];

foreach ($commands as $c) {
    echo "Ejecutando: {$c}\n";
    passthru($c, $code);
    if ($code !== 0) {
        echo "[WARN] Comando terminó con código {$code}: {$c}\n";
    }
    echo "\n";
}

echo "Generación de CRUDs y Master-Detail completada.\n\n";

// ---------------------------------------------------------------------
// 5) Seed de datos de ejemplo (solo si las tablas están vacías)
// ---------------------------------------------------------------------

echo "Insertando datos de ejemplo...\n";

// Especialidades
$count = (int)$pdo->query("SELECT COUNT(*) FROM especialidades")->fetchColumn();
if ($count === 0) {
    $pdo->exec("
        INSERT INTO especialidades (nombre, descripcion, created_at) VALUES
        ('Clínica Médica', 'Medicina general de adultos', NOW()),
        ('Pediatría', 'Atención de niños', NOW()),
        ('Cardiología', 'Especialista en corazón', NOW())
    ");
    echo "- Insertadas especialidades de ejemplo.\n";
} else {
    echo "- Tabla especialidades ya tiene datos, no se insertan ejemplos.\n";
}

// Pacientes
$count = (int)$pdo->query("SELECT COUNT(*) FROM pacientes")->fetchColumn();
if ($count === 0) {
    $pdo->exec("
        INSERT INTO pacientes (nombre, documento, email, telefono, fecha_nacimiento, created_at) VALUES
        ('Juan Pérez', '20123456', 'juan@example.com', '2954-111111', '1980-05-10', NOW()),
        ('María García', '30123456', 'maria@example.com', '2954-222222', '1990-09-21', NOW()),
        ('Carlos López', '25123456', 'carlos@example.com', '2954-333333', '1985-02-15', NOW())
    ");
    echo "- Insertados pacientes de ejemplo.\n";
} else {
    echo "- Tabla pacientes ya tiene datos, no se insertan ejemplos.\n";
}

// Profesionales
$count = (int)$pdo->query("SELECT COUNT(*) FROM profesionales")->fetchColumn();
if ($count === 0) {
    // Tomamos algunas especialidades existentes
    $esp = $pdo->query("SELECT id, nombre FROM especialidades ORDER BY id")->fetchAll();
    $esp1 = $esp[0]['id'] ?? null;
    $esp2 = $esp[1]['id'] ?? $esp1;
    $esp3 = $esp[2]['id'] ?? $esp1;

    $stmt = $pdo->prepare("
        INSERT INTO profesionales (nombre, matricula, especialidad_id, email, telefono, created_at)
        VALUES (:nombre, :matricula, :especialidad_id, :email, :telefono, NOW())
    ");

    $stmt->execute([
        'nombre'          => 'Dr. Alejandro Gómez',
        'matricula'       => 'MP 1234',
        'especialidad_id' => $esp1,
        'email'           => 'agomez@example.com',
        'telefono'        => '2954-444444',
    ]);

    $stmt->execute([
        'nombre'          => 'Dra. Laura Fernández',
        'matricula'       => 'MP 2345',
        'especialidad_id' => $esp2,
        'email'           => 'lfernandez@example.com',
        'telefono'        => '2954-555555',
    ]);

    $stmt->execute([
        'nombre'          => 'Dr. Ricardo Martínez',
        'matricula'       => 'MP 3456',
        'especialidad_id' => $esp3,
        'email'           => 'rmartinez@example.com',
        'telefono'        => '2954-666666',
    ]);

    echo "- Insertados profesionales de ejemplo.\n";
} else {
    echo "- Tabla profesionales ya tiene datos, no se insertan ejemplos.\n";
}

// Consultas de ejemplo (si no hay ninguna)
$count = (int)$pdo->query("SELECT COUNT(*) FROM consultas")->fetchColumn();
if ($count === 0) {
    // usamos el primer paciente y el primer profesional
    $pacienteId     = (int)$pdo->query("SELECT id FROM pacientes ORDER BY id LIMIT 1")->fetchColumn();
    $profesionalId  = (int)$pdo->query("SELECT id FROM profesionales ORDER BY id LIMIT 1")->fetchColumn();

    if ($pacienteId && $profesionalId) {
        $pdo->exec("
            INSERT INTO consultas (paciente_id, profesional_id, fecha, hora, estado, motivo, created_at)
            VALUES
            ({$pacienteId}, {$profesionalId}, CURDATE(), '10:00:00', 'pendiente', 'Consulta de control', NOW())
        ");

        $consultaId = (int)$pdo->query("SELECT id FROM consultas ORDER BY id DESC LIMIT 1")->fetchColumn();

        if ($consultaId) {
            $pdo->exec("
                INSERT INTO consulta_items (consulta_id, practica, cantidad, precio_unit, created_at)
                VALUES
                ({$consultaId}, 'Consulta clínica', 1, 5000, NOW()),
                ({$consultaId}, 'ECG', 1, 3500, NOW())
            ");
        }

        echo "- Insertada consulta con items de ejemplo.\n";
    } else {
        echo "- No se pudo insertar consulta de ejemplo (faltan pacientes o profesionales).\n";
    }
} else {
    echo "- Tabla consultas ya tiene datos, no se insertan ejemplos.\n";
}

echo "\nInstalación de demo de agenda de turnos COMPLETADA.\n";
echo "Ahora podés entrar con tu usuario admin al sistema y ver las nuevas actividades en el menú.\n";
