#!/usr/bin/env php
<?php
declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

/**
 * Master-Detail Maker para Minimosca
 *
 * Uso:
 *   php mdmaker.php maestro.sql detalle.sql [MasterModel] [DetailModel] [Controller]
 *
 * Ejemplo:
 *   php mdmaker.php database/sql/pedidos.sql database/sql/pedido_items.sql
 *   php mdmaker.php database/sql/pedidos.sql database/sql/pedido_items.sql Pedido PedidoItem PedidosController
 */

if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Este script se ejecuta sólo por CLI.\n");
    exit(1);
}

$basePath = __DIR__;

$masterSqlFile   = $argv[1] ?? null;
$detailSqlFile   = $argv[2] ?? null;
$customMaster    = $argv[3] ?? null;
$customDetail    = $argv[4] ?? null;
$customCtrl      = $argv[5] ?? null;

if (!$masterSqlFile || !$detailSqlFile) {
    fwrite(STDERR, "Uso: php mdmaker.php maestro.sql detalle.sql [MasterModel] [DetailModel] [Controller]\n");
    exit(1);
}

if (!is_file($masterSqlFile)) {
    fwrite(STDERR, "No se encuentra el archivo SQL maestro: {$masterSqlFile}\n");
    exit(1);
}
if (!is_file($detailSqlFile)) {
    fwrite(STDERR, "No se encuentra el archivo SQL detalle: {$detailSqlFile}\n");
    exit(1);
}

$masterSql = file_get_contents($masterSqlFile);
$detailSql = file_get_contents($detailSqlFile);
if ($masterSql === false || $detailSql === false) {
    fwrite(STDERR, "No se pudieron leer los archivos SQL.\n");
    exit(1);
}

// ---------------------------------------------------------
//  PARSEO DE SQL
// ---------------------------------------------------------

[$masterTable, $masterCols, $masterPk] = parseCreateTable($masterSql);
[$detailTable, $detailCols, $detailPk] = parseCreateTable($detailSql);

if (!$masterTable || !$detailTable) {
    fwrite(STDERR, "No se detectó CREATE TABLE válido en alguno de los SQL.\n");
    exit(1);
}

$masterModel = $customMaster ?: studlyCase(singular($masterTable));
$detailModel = $customDetail ?: studlyCase(singular($detailTable));
$controller  = $customCtrl   ?: studlyCase($masterTable) . 'Controller';

// Inferir foreign key: <master>_id
$fkGuess = singular($masterTable) . '_id';
$detailFk = $fkGuess;
$fkExists = false;
foreach ($detailCols as $c) {
    if ($c['name'] === $fkGuess) {
        $fkExists = true;
        break;
    }
}

if (!$fkExists) {
    fwrite(STDERR, "Advertencia: no se encontró columna de FK '{$fkGuess}' en tabla detalle '{$detailTable}'. Ajustá mdmaker.php o tu SQL.\n");
}

echo "Maestro: {$masterTable} (Model: {$masterModel}, PK: {$masterPk})\n";
echo "Detalle: {$detailTable} (Model: {$detailModel}, PK: {$detailPk}, FK: {$detailFk})\n";
echo "Controller: {$controller}\n";

$masterFillable = buildFillable($masterCols, $masterPk);
$detailFillable = buildFillable($detailCols, $detailPk);

// ---------------------------------------------------------
//  PATHS DESTINO
// ---------------------------------------------------------

$masterModelPath = "{$basePath}/src/Models/{$masterModel}.php";
$detailModelPath = "{$basePath}/src/Models/{$detailModel}.php";
$controllerPath  = "{$basePath}/src/Controllers/{$controller}.php";

$routesDir       = "{$basePath}/routes/generated";
$routesPath      = "{$routesDir}/{$masterTable}.php";

$viewsDir        = "{$basePath}/views/{$masterTable}";
$indexViewPath   = "{$viewsDir}/index.php";
$formViewPath    = "{$viewsDir}/form.php";

$menuConfigPath  = "{$basePath}/config/menu.php";

@mkdir(dirname($masterModelPath), 0777, true);
@mkdir(dirname($detailModelPath), 0777, true);
@mkdir(dirname($controllerPath), 0777, true);
@mkdir($routesDir, 0777, true);
@mkdir($viewsDir, 0777, true);

// ---------------------------------------------------------
//  CÓDIGO GENERADO
// ---------------------------------------------------------

$masterModelCode = generateMasterModelCode($masterModel, $masterTable, $masterPk, $masterFillable, $detailModel, $detailTable, $detailFk);
$detailModelCode = generateDetailModelCode($detailModel, $detailTable, $detailPk, $detailFillable, $masterModel, $masterTable, $detailFk);

$controllerCode  = generateMdControllerCode(
    $controller,
    $masterModel,
    $detailModel,
    $masterTable,
    $detailTable,
    $masterPk,
    $detailFk,
    $masterFillable,
    $detailFillable
);

$routesCode      = generateMdRoutesCode($masterTable, $controller);
$indexViewCode   = generateMdIndexViewCode($masterTable, $masterCols, $masterPk);
$formViewCode    = generateMdFormViewCode($masterTable, $detailTable, $masterCols, $detailCols, $masterPk, $detailFk);

$menuEntryCode   = generateMenuEntryCode($masterTable);

// ---------------------------------------------------------
//  ESCRITURA
// ---------------------------------------------------------

writeIfNotExists($masterModelPath, $masterModelCode);
writeIfNotExists($detailModelPath, $detailModelCode);
writeIfNotExists($controllerPath,  $controllerCode);
writeIfNotExists($routesPath,      $routesCode);
writeIfNotExists($indexViewPath,   $indexViewCode);
writeIfNotExists($formViewPath,    $formViewCode);

injectMenuEntry($menuConfigPath, $menuEntryCode);

echo "\\nMaster-Detail generado:\\n";
echo "- Model maestro:  {$masterModelPath}\\n";
echo "- Model detalle:  {$detailModelPath}\\n";
echo "- Controller:     {$controllerPath}\\n";
echo "- Routes:         {$routesPath}\\n";
echo "- Views:          {$viewsDir}\\n";
echo "- Menú:           entrada agregada en menu.php (revisar permisos)\\n\\n";
echo "Recordá incluir las rutas generadas en routes.php, por ejemplo:\\n";
echo "  foreach (glob(__DIR__ . '/routes/generated/*.php') as \$file) { require \$file; }\\n\\n";

// ==========================================================
//           FUNCIONES AUXILIARES
// ==========================================================

function writeIfNotExists(string $path, string $content): void
{
    if (file_exists($path)) {
        echo "[skip] Ya existe: {$path}\\n";
        return;
    }
    file_put_contents($path, $content);
    echo "[ok]   Creado: {$path}\\n";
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
        if ($line === '') continue;

        if (stripos($line, 'PRIMARY KEY') === 0) {
            if (preg_match('~PRIMARY KEY\\s*\\((`?)([a-zA-Z0-9_]+)\\1\\)~i', $line, $pm)) {
                $primaryKey = $pm[2];
            }
            continue;
        }

        if (preg_match('~^(UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN)~i', $line)) {
            continue;
        }

        if (preg_match('~^`?([a-zA-Z0-9_]+)`?\\s+([a-zA-Z0-9()]+)~', $line, $cm)) {
            $colName  = $cm[1];
            $colType  = strtolower($cm[2]);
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

// ==========================================================
//           GENERADORES: MODELOS
// ==========================================================

function generateMasterModelCode(
    string $modelName,
    string $tableName,
    string $primaryKey,
    array $fillable,
    string $detailModel,
    string $detailTable,
    string $detailFk
): string {
    $fillableExport = var_export($fillable, true);

    return <<<PHP
<?php
namespace Models;

use Database\Model;

class {$modelName} extends Model
{
    protected string \$table = '{$tableName}';
    protected string \$primaryKey = '{$primaryKey}';

    protected array \$fillable = {$fillableExport};

    public function items()
    {
        // Maestro tiene muchos detalle
        return \$this->hasMany({$detailModel}::class, '{$detailFk}', '{$primaryKey}');
    }
}

PHP;
}

function generateDetailModelCode(
    string $modelName,
    string $tableName,
    string $primaryKey,
    array $fillable,
    string $masterModel,
    string $masterTable,
    string $detailFk
): string {
    $fillableExport = var_export($fillable, true);

    return <<<PHP
<?php
namespace Models;

use Database\Model;

class {$modelName} extends Model
{
    protected string \$table = '{$tableName}';
    protected string \$primaryKey = '{$primaryKey}';

    protected array \$fillable = {$fillableExport};

    public function master()
    {
        // Detalle pertenece a maestro
        return \$this->belongsTo({$masterModel}::class, '{$detailFk}', '{$primaryKey}');
    }
}

PHP;
}

// ==========================================================
//           GENERADOR: CONTROLLER MASTER-DETAIL
// ==========================================================

function generateMdControllerCode(
    string $controllerName,
    string $masterModel,
    string $detailModel,
    string $masterTable,
    string $detailTable,
    string $masterPk,
    string $detailFk,
    array $masterFillable,
    array $detailFillable
): string {
    $varMaster   = singular($masterTable);
    $varMasters  = $masterTable;
    $masterFqcn  = "\\Models\\{$masterModel}";
    $detailFqcn  = "\\Models\\{$detailModel}";

    $masterFields = "'" . implode("','", $masterFillable) . "'";

    // Campos detalle: excluimos PK y FK
    $detailFieldsClean = array_diff($detailFillable, [$detailFk]);
    $detailFields = "'" . implode("','", $detailFieldsClean) . "'";

    return <<<PHP
<?php
namespace Controllers;

use Http\Request;
use Http\Response;
use {$masterFqcn};
use {$detailFqcn};

class {$controllerName}
{
    public function index(Request \$req, Response \$res)
    {
        \${$varMasters} = {$masterModel}::query()->orderBy('{$masterPk}', 'DESC')->get();
        return view('{$masterTable}/index', compact('{$varMasters}'));
    }

    public function create(Request \$req, Response \$res)
    {
        \${$varMaster} = new {$masterModel}();
        \$items = [];
        return view('{$masterTable}/form', compact('{$varMaster}', 'items'));
    }

    public function store(Request \$req, Response \$res)
    {
        // Datos maestro
        \$dataMaster = \$req->only([{$masterFields}]);
        \${$varMaster} = {$masterModel}::create(\$dataMaster);

        // Detalle (solo crea nuevas filas)
        \$rows = \$req->input('items', []);
        foreach (\$rows as \$row) {
            if (!empty(\$row['__delete'])) continue;

            \$dataDetail = array_intersect_key(\$row, array_flip([{$detailFields}]));
            \$allEmpty = true;
            foreach (\$dataDetail as \$v) {
                if (\$v !== null && \$v !== '') { \$allEmpty = false; break; }
            }
            if (\$allEmpty) continue;

            \$dataDetail['{$detailFk}'] = \${$varMaster}->{$masterPk};
            {$detailModel}::create(\$dataDetail);
        }

        return \$res->redirect('/{$masterTable}')->with('ok', 'Registro creado');
    }

    public function edit(Request \$req, Response \$res, \$id)
    {
        \${$varMaster} = {$masterModel}::findOrFail(\$id);
        \$items = \${$varMaster}->items()->get();
        return view('{$masterTable}/form', compact('{$varMaster}', 'items'));
    }

    public function update(Request \$req, Response \$res, \$id)
    {
        \${$varMaster} = {$masterModel}::findOrFail(\$id);
        \$dataMaster = \$req->only([{$masterFields}]);
        \${$varMaster}->fill(\$dataMaster)->save();

        \$rows = \$req->input('items', []);

        foreach (\$rows as \$row) {
            \$itemId = \$row['id'] ?? null;
            \$toDelete = !empty(\$row['__delete']);

            \$dataDetail = array_intersect_key(\$row, array_flip([{$detailFields}]));

            // ¿La fila está vacía?
            \$allEmpty = true;
            foreach (\$dataDetail as \$v) {
                if (\$v !== null && \$v !== '') { \$allEmpty = false; break; }
            }

            if (\$itemId) {
                // Fila existente
                \$item = {$detailModel}::findOrFail(\$itemId);

                if (\$toDelete || \$allEmpty) {
                    \$item->delete();
                    continue;
                }

                \$item->fill(\$dataDetail)->save();
            }
            else {
                // Fila nueva
                if (\$toDelete || \$allEmpty) continue;

                \$dataDetail['{$detailFk}'] = \${$varMaster}->{$masterPk};
                {$detailModel}::create(\$dataDetail);
            }
        }

        return \$res->redirect('/{$masterTable}')->with('ok', 'Registro actualizado');
    }

    public function destroy(Request \$req, Response \$res, \$id)
    {
        \${$varMaster} = {$masterModel}::findOrFail(\$id);
        \${$varMaster}->delete();

        return \$res->redirect('/{$masterTable}')->with('ok', 'Registro eliminado');
    }
}

PHP;
}

// ==========================================================
//           GENERADOR: RUTAS
// ==========================================================

function generateMdRoutesCode(string $masterTable, string $controllerName): string
{
    $ctrl = addslashes($controllerName);

    return <<<PHP
<?php

use Middlewares\\AuthMiddleware;

\$router->group(['middleware' => AuthMiddleware::class], function(\$router) {
    \$router->get('/{$masterTable}', '{$ctrl}@index')->name('{$masterTable}.index');
    \$router->get('/{$masterTable}/crear', '{$ctrl}@create')->name('{$masterTable}.create');
    \$router->post('/{$masterTable}', '{$ctrl}@store')->name('{$masterTable}.store');
    \$router->get('/{$masterTable}/{id}/editar', '{$ctrl}@edit')->name('{$masterTable}.edit');
    \$router->post('/{$masterTable}/{id}', '{$ctrl}@update')->name('{$masterTable}.update');
    \$router->post('/{$masterTable}/{id}/borrar', '{$ctrl}@destroy')->name('{$masterTable}.destroy');
});

PHP;
}

// ==========================================================
//           GENERADOR: VISTAS
// ==========================================================

function generateMdIndexViewCode(string $masterTable, array $masterCols, string $masterPk): string
{
    $varMasters = $masterTable;
    $varMaster  = singular($masterTable);

    $headers = '';
    $cells   = '';
    foreach ($masterCols as $c) {
        $name = $c['name'];
        $headers .= "            <th>" . htmlspecialchars($name, ENT_QUOTES) . "</th>\\n";
        $cells   .= "            <td><?= e(\${$varMaster}->{$name}) ?></td>\\n";
    }

    return <<<PHP
<?php \$this->layout('layouts/app', ['title' => '{$masterTable}']) ?>

<h1>{$masterTable}</h1>

<a href="/{$masterTable}/crear" class="btn btn-primary">Nuevo</a>

<table class="table">
    <thead>
        <tr>
{$headers}            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach (\${$varMasters} as \${$varMaster}): ?>
        <tr>
{$cells}            <td>
                <a href="/{$masterTable}/<?= \${$varMaster}->{$masterPk} ?>/editar">Editar</a>
                <form action="/{$masterTable}/<?= \${$varMaster}->{$masterPk} ?>/borrar" method="post" style="display:inline">
                    <button onclick="return confirm('¿Seguro?')">Borrar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

PHP;
}

function generateMdFormViewCode(
    string $masterTable,
    string $detailTable,
    array $masterCols,
    array $detailCols,
    string $masterPk,
    string $detailFk
): string {

    $varMaster = singular($masterTable);

    // Campos maestro
    $masterFieldsHtml = '';
    foreach ($masterCols as $c) {
        $name = $c['name'];
        if (in_array($name, [$masterPk,'created_at','updated_at','deleted_at'], true)) continue;

        $label = ucfirst(str_replace('_',' ',$name));
        $type = mapFieldTypeToInput($c['type']);

        if ($type === 'textarea') {
            $masterFieldsHtml .= <<<HTML

    <div class="form-group">
        <label>{$label}</label>
        <textarea name="{$name}" class="form-control"><?= e(\${$varMaster}->{$name}) ?></textarea>
    </div>

HTML;
        }
        else if ($type === 'checkbox') {
            $masterFieldsHtml .= <<<HTML

    <div class="form-group">
        <label>
            <input type="checkbox" name="{$name}" value="1" <?= \${$varMaster}->{$name} ? 'checked' : '' ?>>
            {$label}
        </label>
    </div>

HTML;
        }
        else {
            $extra = $type === 'number' ? ' step="0.01"' : '';
            $masterFieldsHtml .= <<<HTML

    <div class="form-group">
        <label>{$label}</label>
        <input type="{$type}" name="{$name}" value="<?= e(\${$varMaster}->{$name}) ?>" class="form-control"{$extra}>
    </div>

HTML;
        }
    }

    // Tabla detalle: HEADERS
    $detailHeaders = '';
    foreach ($detailCols as $c) {
        $name = $c['name'];
        if (in_array($name, [$detailFk,'created_at','updated_at','deleted_at'], true)) continue;
        $label = ucfirst(str_replace('_',' ',$name));
        $detailHeaders .= "                <th>{$label}</th>\\n";
    }
    $detailHeaders .= "                <th></th>\\n";

    // PROTOTIPO para filas nuevas
    $prototype = '';
    foreach ($detailCols as $c) {
        $name = $c['name'];
        if (in_array($name, [$detailFk,'created_at','updated_at','deleted_at'], true)) continue;

        $type = mapFieldTypeToInput($c['type']);

        if ($type === 'textarea') {
            $prototype .= "            <td><textarea name=\"items[{{i}}][{$name}]\" class=\"form-control\"></textarea></td>\\n";
        }
        elseif ($type === 'checkbox') {
            $prototype .= "            <td style=\"text-align:center;\"><input type=\"checkbox\" name=\"items[{{i}}][{$name}]\" value=\"1\"></td>\\n";
        }
        else {
            $extra = ($type === 'number') ? ' step="0.01"' : '';
            $prototype .= "            <td><input type=\"{$type}\" name=\"items[{{i}}][{$name}]\" class=\"form-control\"{$extra}></td>\\n";
        }
    }

    // col control
    $prototype .= <<<HTML
            <td>
                <button type="button" class="btn btn-sm btn-danger md-remove-row">X</button>
                <input type="hidden" name="items[{{i}}][id]" value="">
                <input type="hidden" name="items[{{i}}][__delete]" value="">
            </td>

HTML;

    // escape para JS
    $prototypeJs = str_replace(["\n","'"], ["\\n","\\'"], $prototype);

    // Para la parte de filas existentes, necesitamos exportar meta de columnas detalle a PHP
    $detailColsExport = var_export($detailCols, true);

    return <<<PHP
<?php \$this->layout('layouts/app', ['title' => \${$varMaster}->{$masterPk} ? 'Editar {$masterTable}' : 'Nuevo {$masterTable}']) ?>

<h1><?= \${$varMaster}->{$masterPk} ? 'Editar' : 'Nuevo' ?> {$masterTable}</h1>

<form method="post" action="<?= \${$varMaster}->{$masterPk} ? '/{$masterTable}/'.\${$varMaster}->{$masterPk} : '/{$masterTable}' ?>">

{$masterFieldsHtml}

<h2>Detalle: {$detailTable}</h2>

<table class="table" id="md-detalle">
    <thead>
        <tr>
{$detailHeaders}        </tr>
    </thead>
    <tbody>
    <?php
        \$rows = \$items ?? [];
        if (!\$rows) \$rows = [ [] ];
        foreach (array_values(\$rows) as \$i => \$it):
            \$cols = {$detailColsExport};
    ?>
        <tr>
        <?php foreach (\$cols as \$c):
            \$name = \$c['name'];
            if (in_array(\$name, ['{$detailFk}','created_at','updated_at','deleted_at'], true)) continue;
            \$type = strtolower(\$c['type']);
            \$value = is_object(\$it) ? (\$it->\$name ?? '') : (\$it[\$name] ?? '');
            if (strpos(\$type,'text') !== false): ?>
            <td><textarea name="items[<?= \$i ?>][<?= \$name ?>]" class="form-control"><?= e(\$value) ?></textarea></td>
        <?php elseif (strpos(\$type,'tinyint(1)') !== false): ?>
            <td style="text-align:center;"><input type="checkbox" name="items[<?= \$i ?>][<?= \$name ?>]" value="1" <?= \$value ? 'checked' : '' ?>></td>
        <?php else:
            \$extra = (strpos(\$type,'int')!==false || strpos(\$type,'decimal')!==false || strpos(\$type,'float')!==false || strpos(\$type,'double')!==false) ? ' step="0.01"' : '';
        ?>
            <td><input type="text" name="items[<?= \$i ?>][<?= \$name ?>]" value="<?= e(\$value) ?>" class="form-control"<?= \$extra ?>></td>
        <?php endif; endforeach; ?>
            <td>
                <button type="button" class="btn btn-sm btn-danger md-remove-row">X</button>
                <input type="hidden" name="items[<?= \$i ?>][id]" value="<?= e(is_object(\$it) ? (\$it->id ?? '') : '') ?>">
                <input type="hidden" name="items[<?= \$i ?>][__delete]" value="">
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<button type="button" id="md-add-row" class="btn btn-secondary">Agregar ítem</button>

<br><br>
<button class="btn btn-primary">Guardar</button>

</form>

<script>
// JS dinámico para agregar / borrar filas detalle
(function() {
    const tbody = document.querySelector('#md-detalle tbody');
    const addBtn = document.getElementById('md-add-row');

    function bindRemoveButtons() {
        tbody.querySelectorAll('.md-remove-row').forEach(btn => {
            btn.onclick = function() {
                const tr = this.closest('tr');
                if (!tr) return;

                const idInput  = tr.querySelector('input[name*="[id]"]');
                const delInput = tr.querySelector('input[name*="__delete"]');

                if (idInput && idInput.value) {
                    // fila existente => marcar delete y ocultar
                    if (delInput) delInput.value = '1';
                    tr.style.display = 'none';
                } else {
                    // fila nueva => eliminar del DOM
                    tr.remove();
                }
            };
        });
    }

    addBtn.addEventListener('click', () => {
        const i = tbody.children.length;
        let html = '{$prototypeJs}';
        html = html.replace(/\\{\\{i\\}\\}/g, i);

        const tr = document.createElement('tr');
        tr.innerHTML = html;
        tbody.appendChild(tr);
        bindRemoveButtons();
    });

    bindRemoveButtons();
})();
</script>

PHP;
}

// ==========================================================
//           MENÚ
// ==========================================================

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

function injectMenuEntry(string $menuConfigPath, string $entryCode): void
{
    if (!is_file($menuConfigPath)) {
        echo "[warn] No se encontró menu.php, no se actualiza el menú.\\n";
        echo "Pegá manualmente esta entrada en tu menú:\\n{$entryCode}\\n";
        return;
    }

    $content = file_get_contents($menuConfigPath);
    if ($content === false) {
        echo "[warn] No se pudo leer menu.php.\\n";
        echo "Pegá manualmente esta entrada en tu menú:\\n{$entryCode}\\n";
        return;
    }

    $pos = strrpos($content, '];');
    if ($pos === false) {
        echo "[warn] menu.php no parece ser un array simple.\\n";
        echo "Pegá manualmente esta entrada en tu menú:\\n{$entryCode}\\n";
        return;
    }

    $before = substr($content, 0, $pos);
    $after  = substr($content, $pos);
    $new    = $before . "\\n{$entryCode}\\n" . $after;

    file_put_contents($menuConfigPath, $new);
    echo "[ok] Entrada de menú inyectada en menu.php\\n";
}
