<?php
// Activar reporte de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

require_once 'configg.php';

try {
    $db = getDB();
} catch (Exception $e) {
    die("Error de conexión a base de datos: " . $e->getMessage());
}

// Definir constantes si no están en configg.php
// IMPORTANTE: Reemplaza estos valores con tus credenciales reales
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', '719724431969-b9kis44q4ilgoa186vdaphvmr77aer39.apps.googleusercontent.com');
}
if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', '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');
}
if (!defined('GOOGLE_REDIRECT_URI')) {
    define('GOOGLE_REDIRECT_URI', 'https://leongrupsistema.com/estetic/google_calendar_auth.php');
}

// Si ya viene el código de autorización de Google
if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    // Intercambiar código por token de acceso
    $token_url = 'https://oauth2.googleapis.com/token';
    $params = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code' // Esto estaba mal
    ];
    
    $ch = curl_init($token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($httpCode == 200) {
        $token_data = json_decode($response, true);
        
        if (isset($token_data['access_token'])) {
            // Guardar token en la base de datos
            $stmt = $db->prepare("INSERT INTO configuracion (clave, valor) VALUES ('google_access_token', ?) 
                                  ON DUPLICATE KEY UPDATE valor = ?");
            $stmt->execute([$token_data['access_token'], $token_data['access_token']]);
            
            // Si hay refresh token, guardarlo también
            if (isset($token_data['refresh_token'])) {
                $stmt = $db->prepare("INSERT INTO configuracion (clave, valor) VALUES ('google_refresh_token', ?) 
                                      ON DUPLICATE KEY UPDATE valor = ?");
                $stmt->execute([$token_data['refresh_token'], $token_data['refresh_token']]);
            }
            
            // Guardar fecha de expiración
            if (isset($token_data['expires_in'])) {
                $expires_at = time() + $token_data['expires_in'];
                $stmt = $db->prepare("INSERT INTO configuracion (clave, valor) VALUES ('google_token_expires_at', ?) 
                                      ON DUPLICATE KEY UPDATE valor = ?");
                $stmt->execute([$expires_at, $expires_at]);
            }
            
            echo "<!DOCTYPE html>
            <html>
            <head>
                <title>Conexión Exitosa</title>
                <script>
                    alert('¡Google Calendar conectado exitosamente! Los nuevos recordatorios se sincronizarán automáticamente.');
                    window.location.href = 'indexx.php#recordatorios';
                </script>
            </head>
            <body>
                <p>Redirigiendo...</p>
            </body>
            </html>";
            exit;
        }
    } else {
        error_log("Error de Google OAuth: HTTP $httpCode - $response - CURL Error: $error");
        echo "<!DOCTYPE html>
        <html>
        <head>
            <title>Error de Conexión</title>
            <script>
                alert('Error al conectar con Google Calendar: " . addslashes($response) . "');
                window.location.href = 'indexx.php#recordatorios';
            </script>
        </head>
        <body>
            <p>Redirigiendo...</p>
        </body>
        </html>";
        exit;
    }
}

// Redirigir a Google para autenticación
$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth';
$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'https://www.googleapis.com/auth/calendar',
    'access_type' => 'offline',
    'prompt' => 'consent'
];

$url = $auth_url . '?' . http_build_query($params);
header('Location: ' . $url);
exit;
?>