#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

/**
 * CRUD Maker para Minimosca
 *
 * Uso:
 *   php crudmaker.php ruta/al/archivo.sql [NombreModelo] [NombreController]
 *
 * Ejemplos:
 *   php crudmaker.php database/sql/clientes.sql
 *   php crudmaker.php database/sql/clientes.sql Cliente ClientesController
 */

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Este script se ejecuta sólo por CLI.\n");
    exit(1);
}

$basePath = __DIR__;

$sqlFile       = $argv[1] ?? null;
$customModel   = $argv[2] ?? null;
$customControl = $argv[3] ?? null;

if (!$sqlFile) {
    fwrite(STDERR, "Uso: php crudmaker.php ruta/al/archivo.sql [ModelName] [ControllerName]\n");
    exit(1);
}

if (!is_file($sqlFile)) {
    fwrite(STDERR, "No se encuentra el archivo SQL: {$sqlFile}\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer el archivo SQL.\n");
    exit(1);
}

// ---------------------------------------------------------
//  PARSEO DEL SQL
// ---------------------------------------------------------

[$tableName, $columns, $primaryKey] = parseCreateTable($sql);
if (!$tableName) {
    fwrite(STDERR, "No se encontró un CREATE TABLE válido en el SQL.\n");
    exit(1);
}

$modelName      = $customModel   ?: studlyCase(singular($tableName));
$controllerName = $customControl ?: studlyCase($tableName) . 'Controller';

echo "Tabla detectada: {$tableName}\n";
echo "Modelo:          {$modelName}\n";
echo "Controller:      {$controllerName}\n";
echo "Primary key:     {$primaryKey}\n";

$fillable = buildFillable($columns, $primaryKey);

// ---------------------------------------------------------
//  PATHS DESTINO
// ---------------------------------------------------------

$modelPath      = "{$basePath}/src/Models/{$modelName}.php";
$controllerPath = "{$basePath}/src/Controllers/{$controllerName}.php";
$routesDir      = "{$basePath}/routes/generated";
$routesPath     = "{$routesDir}/{$tableName}.php";
$viewsDir       = "{$basePath}/views/{$tableName}";
$indexViewPath  = "{$viewsDir}/index.php";
$formViewPath   = "{$viewsDir}/form.php";
$menuConfigPath = "{$basePath}/config/menu.php";

@mkdir(dirname($modelPath), 0777, true);
@mkdir(dirname($controllerPath), 0777, true);
@mkdir($routesDir, 0777, true);
@mkdir($viewsDir, 0777, true);

// ---------------------------------------------------------
//  CÓDIGO GENERADO
// ---------------------------------------------------------

$modelCode      = generateModelCode($modelName, $tableName, $primaryKey, $fillable);
$controllerCode = generateControllerCode($controllerName, $modelName, $tableName, $primaryKey, $fillable);
$routesCode     = generateRoutesCode($tableName, $controllerName);
$indexViewCode  = generateIndexViewCode($tableName, $columns, $primaryKey);
$formViewCode   = generateFormViewCode($tableName, $columns, $primaryKey);
$menuEntryCode  = generateMenuEntryCode($tableName);

// ---------------------------------------------------------
//  ESCRITURA
// ---------------------------------------------------------

writeIfNotExists($modelPath, $modelCode);
writeIfNotExists($controllerPath, $controllerCode);
writeIfNotExists($routesPath, $routesCode);
writeIfNotExists($indexViewPath, $indexViewCode);
writeIfNotExists($formViewPath, $formViewCode);

injectMenuEntry($menuConfigPath, $menuEntryCode);

echo "\nCRUD generado:\n";
echo "- Model:      {$modelPath}\n";
echo "- Controller: {$controllerPath}\n";
echo "- Routes:     {$routesPath}\n";
echo "- Views:      {$viewsDir}\n";
echo "- Menú:       entrada agregada en menu.php (revisar permisos)\n\n";

echo "Recordá incluir las rutas generadas en routes.php, por ejemplo:\n";
echo "  foreach (glob(__DIR__ . '/routes/generated/*.php') as \$file) { require \$file; }\n\n";

// ==========================================================
//           FUNCIONES AUXILIARES
// ==========================================================

function writeIfNotExists(string $path, string $content): void
{
    if (file_exists($path)) {
        echo "[skip] Ya existe: {$path}\n";
        return;
    }
    file_put_contents($path, $content);
    echo "[ok]   Creado: {$path}\n";
}

/**
 * Parseo simple de CREATE TABLE
 * Devuelve: [tableName, columns[], primaryKey]
 * columns[] = ['name' => ..., 'type' => ..., 'nullable' => bool]
 */
function parseCreateTable(string $sql): array
{
    $tableName  = null;
    $primaryKey = 'id';
    $columns    = [];

    if (preg_match('~CREATE\\s+TABLE\\s+(IF\\s+NOT\\s+EXISTS\\s+)?[`"]?([a-zA-Z0-9_]+)[`"]?\\s*\\(~i', $sql, $m)) {
        $tableName = $m[2];
    } else {
        return [null, [], $primaryKey];
    }

    $start = strpos($sql, '(');
    $end   = strrpos($sql, ')');
    if ($start === false || $end === false || $end <= $start) {
        return [$tableName, [], $primaryKey];
    }

    $inside = substr($sql, $start + 1, $end - $start - 1);
    $lines  = preg_split('/,(?![^()]*\\))/m', $inside);

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        // PRIMARY KEY (...)
        if (stripos($line, 'PRIMARY KEY') === 0) {
            if (preg_match('~PRIMARY KEY\\s*\\((`?)([a-zA-Z0-9_]+)\\1\\)~i', $line, $pm)) {
                $primaryKey = $pm[2];
            }
            continue;
        }

        // otras constraints/índices
        if (preg_match('~^(UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN)~i', $line)) {
            continue;
        }

        // Columna normal
        if (preg_match('~^`?([a-zA-Z0-9_]+)`?\\s+([a-zA-Z0-9()]+)~', $line, $cm)) {
            $colName = $cm[1];
            $colType = strtolower($cm[2]);
            $nullable = stripos($line, 'NOT NULL') === false;

            $columns[] = [
                'name'     => $colName,
                'type'     => $colType,
                'nullable' => $nullable,
            ];
        }
    }

    return [$tableName, $columns, $primaryKey];
}

function buildFillable(array $columns, string $primaryKey): array
{
    $exclude  = [$primaryKey, 'created_at', 'updated_at', 'deleted_at'];
    $fillable = [];
    foreach ($columns as $c) {
        if (!in_array($c['name'], $exclude, true)) {
            $fillable[] = $c['name'];
        }
    }
    return $fillable;
}

function studlyCase(string $str): string
{
    $str = str_replace(['-', '_'], ' ', strtolower($str));
    $str = ucwords($str);
    return str_replace(' ', '', $str);
}

function endsWith(string $haystack, string $needle): bool
{
    if ($needle === '') return true;
    return substr($haystack, -strlen($needle)) === $needle;
}

function singular(string $str): string
{
    if (endsWith($str, 'es')) {
        return substr($str, 0, -2);
    }
    if (endsWith($str, 's')) {
        return substr($str, 0, -1);
    }
    return $str;
}

function contains(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

// ================= GENERADORES =================

function generateModelCode(string $modelName, string $tableName, string $primaryKey, array $fillable): string
{
    $fillableExport = var_export($fillable, true);
    $extra = '';

    // Si es la tabla users, agregamos roles() y hasPermission()
    if (strtolower($tableName) === 'users') {
        $extra = <<<PHP

    // Relación con roles (ajustar según tu implementación)
    public function roles()
    {
        // return \$this->belongsToMany(Role::class, 'user_role', 'user_id', 'role_id');
        return [];
    }

    // Chequeo de permisos (stub para adaptar a tu esquema real)
    public function hasPermission(string \$clave): bool
    {
        if (property_exists(\$this, 'is_super_admin') && \$this->is_super_admin) {
            return true;
        }
        // TODO: implementar lógica real de permisos
        return false;
    }

PHP;
    }

    return <<<PHP
<?php
namespace Models;

use Database\Model;

class {$modelName} extends Model
{
    protected string \$table = '{$tableName}';
    protected string \$primaryKey = '{$primaryKey}';

    protected array \$fillable = {$fillableExport};{$extra}
}

PHP;
}

function generateControllerCode(string $controllerName, string $modelName, string $tableName, string $primaryKey, array $fillable): string
{
    $varItem   = rtrim($tableName, 's'); // clientes -> cliente (heurística simple)
    $varItems  = $tableName;
    $modelFqcn = "\\Models\\{$modelName}";
    $fieldsArrayCode = "'" . implode("','", $fillable) . "'";

    return <<<PHP
<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use {$modelFqcn};

class {$controllerName}
{
    public function index(Request \$req, Response \$res)
    {
        \${$varItems} = {$modelName}::query()->orderBy('{$primaryKey}', 'DESC')->get();
        return view('{$tableName}/index', compact('{$varItems}'));
    }

    public function create(Request \$req, Response \$res)
    {
        \${$varItem} = new {$modelName}();
        return view('{$tableName}/form', compact('{$varItem}'));
    }

    public function store(Request \$req, Response \$res)
    {
        \$data = \$req->only([{$fieldsArrayCode}]);

        // TODO: agregar validación si lo necesitás
        \${$varItem} = {$modelName}::create(\$data);

        return \$res->redirect('/{$tableName}')->with('ok', 'Registro creado');
    }

    public function edit(Request \$req, Response \$res, \$id)
    {
        \${$varItem} = {$modelName}::findOrFail(\$id);
        return view('{$tableName}/form', compact('{$varItem}'));
    }

    public function update(Request \$req, Response \$res, \$id)
    {
        \${$varItem} = {$modelName}::findOrFail(\$id);
        \$data = \$req->only([{$fieldsArrayCode}]);

        // TODO: agregar validación si lo necesitás
        \${$varItem}->fill(\$data)->save();

        return \$res->redirect('/{$tableName}')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request \$req, Response \$res, \$id)
    {
        \${$varItem} = {$modelName}::findOrFail(\$id);
        \${$varItem}->delete();

        return \$res->redirect('/{$tableName}')->with('ok', 'Registro eliminado');
    }
}

PHP;
}

function generateRoutesCode(string $tableName, string $controllerName): string
{
    $ctrl = addslashes($controllerName);

    return <<<PHP
<?php

use Middlewares\\AuthMiddleware;

\$router->group(['middleware' => AuthMiddleware::class], function(\$router) {
    \$router->get('/{$tableName}', '{$ctrl}@index')->name('{$tableName}.index');
    \$router->get('/{$tableName}/crear', '{$ctrl}@create')->name('{$tableName}.create');
    \$router->post('/{$tableName}', '{$ctrl}@store')->name('{$tableName}.store');
    \$router->get('/{$tableName}/{id}/editar', '{$ctrl}@edit')->name('{$tableName}.edit');
    \$router->post('/{$tableName}/{id}', '{$ctrl}@update')->name('{$tableName}.update');
    \$router->post('/{$tableName}/{id}/borrar', '{$ctrl}@destroy')->name('{$tableName}.destroy');
});

PHP;
}

function generateIndexViewCode(string $tableName, array $columns, string $primaryKey): string
{
    $varItems = $tableName;
    $varItem  = rtrim($tableName, 's');

    $headers = '';
    $cells   = '';
    foreach ($columns as $c) {
        $name = $c['name'];
        $headers .= "            <th>" . htmlspecialchars($name, ENT_QUOTES) . "</th>\n";
        $cells   .= "            <td><?= e(\${$varItem}->{$name}) ?></td>\n";
    }

    return <<<PHP
<?php \$this->layout('layouts/app', ['title' => '{$tableName}']) ?>

<h1>{$tableName}</h1>

<a href="/{$tableName}/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
{$headers}            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach (\${$varItems} as \${$varItem}): ?>
        <tr>
{$cells}            <td>
                <a href="/{$tableName}/<?= \${$varItem}->{$primaryKey} ?>/editar">Editar</a>
                <form action="/{$tableName}/<?= \${$varItem}->{$primaryKey} ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

PHP;
}

function mapFieldTypeToInput(string $type): string
{
    $t = strtolower($type);
    if (contains($t, 'int')) return 'number';
    if (contains($t, 'date') || contains($t, 'time')) return 'date';
    if (contains($t, 'text')) return 'textarea';
    if (contains($t, 'tinyint(1)')) return 'checkbox';
    if (contains($t, 'decimal') || contains($t, 'float') || contains($t, 'double')) return 'number';
    return 'text';
}

function generateFormViewCode(string $tableName, array $columns, string $primaryKey): string
{
    $varItem  = rtrim($tableName, 's');

    $fieldsHtml = '';
    foreach ($columns as $c) {
        $name = $c['name'];
        if (in_array($name, [$primaryKey, 'created_at', 'updated_at', 'deleted_at'], true)) {
            continue;
        }
        $type  = mapFieldTypeToInput($c['type']);
        $label = ucfirst(str_replace('_', ' ', $name));

        if ($type === 'textarea') {
            $fieldsHtml .= <<<HTML

    <div class="form-group">
        <label>{$label}</label>
        <textarea name="{$name}" class="form-control"><?= e(\${$varItem}->{$name}) ?></textarea>
    </div>

HTML;
        } elseif ($type === 'checkbox') {
            $fieldsHtml .= <<<HTML

    <div class="form-group">
        <label>
            <input type="checkbox" name="{$name}" value="1" <?= \${$varItem}->{$name} ? 'checked' : '' ?>>
            {$label}
        </label>
    </div>

HTML;
        } else {
            $extra = $type === 'number' ? ' step="0.01"' : '';
            $fieldsHtml .= <<<HTML

    <div class="form-group">
        <label>{$label}</label>
        <input type="{$type}" name="{$name}" value="<?= e(\${$varItem}->{$name}) ?>" class="form-control"{$extra}>
    </div>

HTML;
        }
    }

    return <<<PHP
<?php \$this->layout('layouts/app', ['title' => \${$varItem}->{$primaryKey} ? 'Editar {$tableName}' : 'Nuevo {$tableName}']) ?>

<h1><?= \${$varItem}->{$primaryKey} ? 'Editar' : 'Nuevo' ?> {$tableName}</h1>

<form method="post" action="<?= \${$varItem}->{$primaryKey} ? '/{$tableName}/'.\${$varItem}->{$primaryKey} : '/{$tableName}' ?>">
{$fieldsHtml}
    <button class="btn btn-primary">Guardar</button>
</form>

PHP;
}

function generateMenuEntryCode(string $tableName): string
{
    $label = ucfirst(str_replace('_', ' ', $tableName));
    $perm  = "{$tableName}.index";

    return <<<PHP
    [
        'label' => '{$label}',
        'icon'  => 'list',
        'url'   => '/{$tableName}',
        'perm'  => '{$perm}',
    ],

PHP;
}

/**
 * Inyecta una entrada en el array de menu.php (return [ ... ])
 */
function injectMenuEntry(string $menuConfigPath, string $entryCode): void
{
    if (!is_file($menuConfigPath)) {
        echo "[warn] No se encontró menu.php, no se actualiza el menú.\n";
        echo "Pegá manualmente esta entrada en tu menú:\n{$entryCode}\n";
        return;
    }

    $content = file_get_contents($menuConfigPath);
    if ($content === false) {
        echo "[warn] No se pudo leer menu.php.\n";
        echo "Pegá manualmente esta entrada en tu menú:\n{$entryCode}\n";
        return;
    }

    $pos = strrpos($content, '];');
    if ($pos === false) {
        echo "[warn] menu.php no parece ser un array simple.\n";
        echo "Pegá manualmente esta entrada en tu menú:\n{$entryCode}\n";
        return;
    }

    $before = substr($content, 0, $pos);
    $after  = substr($content, $pos);
    $new    = $before . "\n{$entryCode}\n" . $after;

    file_put_contents($menuConfigPath, $new);
    echo "[ok] Entrada de menú inyectada en menu.php\n";
}
