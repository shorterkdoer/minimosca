<?php
/**
 * Test simple y rápido del fix de login
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Test Simple de Login ===\n\n";

// Test 1: Verificar que los archivos modificados existen
echo "1. Verificando archivos modificados...\n";
$files = [
    'src/Auth/Auth.php',
    'src/Http/Response.php',
    'src/Controllers/AuthController.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "   ✓ $file existe\n";
    } else {
        echo "   ✗ $file NO existe\n";
        exit(1);
    }
}

// Test 2: Verificar que los cambios están presentes
echo "\n2. Verificando cambios en Auth.php...\n";
$authContent = file_get_contents('src/Auth/Auth.php');
if (strpos($authContent, 'session_regenerate_id') !== false) {
    echo "   ✓ session_regenerate_id() presente\n";
} else {
    echo "   ✗ session_regenerate_id() NO encontrado\n";
}

if (strpos($authContent, 'session_write_close') !== false) {
    echo "   ✓ session_write_close() presente\n";
} else {
    echo "   ✗ session_write_close() NO encontrado\n";
}

echo "\n3. Verificando cambios en Response.php...\n";
$responseContent = file_get_contents('src/Http/Response.php');
if (strpos($responseContent, 'session_write_close') !== false) {
    echo "   ✓ session_write_close() en redirect presente\n";
} else {
    echo "   ✗ session_write_close() en redirect NO encontrado\n";
}

if (strpos($responseContent, 'exit') !== false) {
    echo "   ✓ exit en send() presente\n";
} else {
    echo "   ✗ exit en send() NO encontrado\n";
}

// Test 3: Simular login con curl
echo "\n4. Probando login con curl...\n";
$url = 'http://admin.minimosca.local/login';
$cookieFile = '/tmp/test_login_' . uniqid() . '.txt';

// Obtener página de login
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    echo "   ✓ Página de login accesible (HTTP $httpCode)\n";
} else {
    echo "   ✗ Error al acceder a login (HTTP $httpCode)\n";
    @unlink($cookieFile);
    exit(1);
}

// Enviar credenciales
echo "\n5. Enviando credenciales de login...\n";
$postData = [
    'email' => 'admin@minimosca.local',
    'password' => 'admin123',
    'remember' => '0'
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

echo "   HTTP Code: $httpCode\n";
echo "   Redirect URL: " . ($redirectUrl ?: 'ninguno') . "\n";

if ($httpCode == 302 && strpos($redirectUrl, 'dashboard') !== false) {
    echo "   ✓ Login exitoso - Redirige a dashboard\n";
} elseif (strpos($response, 'Credenciales inválidas') !== false) {
    echo "   ✗ Credenciales inválidas - Verificar usuario en BD\n";
    @unlink($cookieFile);
    exit(1);
} else {
    echo "   ? Respuesta inesperada\n";
}

// Test 4: Verificar que la sesión persiste
echo "\n6. Verificando persistencia de sesión...\n";
$dashboardUrl = 'http://admin.minimosca.local/dashboard';

$ch = curl_init($dashboardUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$redirectUrl = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
curl_close($ch);

echo "   HTTP Code: $httpCode\n";

if ($httpCode == 200) {
    echo "   ✓✓✓ ÉXITO - Dashboard accesible sin redirect\n";
    echo "\n";
    echo "╔════════════════════════════════════════╗\n";
    echo "║  ✓ LOGIN FIX FUNCIONANDO CORRECTAMENTE ║\n";
    echo "╚════════════════════════════════════════╝\n";
    $success = true;
} elseif ($httpCode == 302 && strpos($redirectUrl, 'login') !== false) {
    echo "   ✗✗✗ FALLO - Loop detectado (redirige a login)\n";
    echo "\n";
    echo "╔════════════════════════════════════════╗\n";
    echo "║  ✗ LOGIN LOOP AÚN PRESENTE             ║\n";
    echo "╚════════════════════════════════════════╝\n";
    $success = false;
} else {
    echo "   ? Respuesta inesperada (HTTP $httpCode)\n";
    $success = false;
}

// Limpiar
@unlink($cookieFile);

echo "\n=== Fin del Test ===\n";
exit($success ? 0 : 1);
