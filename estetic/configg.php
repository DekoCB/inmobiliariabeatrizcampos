<?php
// configg.php - Configuración general del sistema
// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Incluir base de datos
require_once 'databasee.php';

// Constantes del sistema
define('SITE_URL', 'https://leongrupsistema.com/estetic/');
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Configuración de Google Calendar API
// IMPORTANTE: Asegúrate de que estas credenciales estén correctas
define('GOOGLE_CLIENT_ID', '719724431969-b9kis44q4ilgoa186vdaphvmr77aer39.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('GOOGLE_REDIRECT_URI', SITE_URL . 'google_calendar_auth.php'); // Cambiado a google_calendar_auth.php

// Función para conectar a la base de datos
function getDB() {
    $database = new Database();
    return $database->getConnection();
}

// Función para limpiar datos de entrada
function limpiar_entrada($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para validar sesión
function validar_sesion() {
    if (!isset($_SESSION['usuario_id'])) {
        header("Location: loginn.php");
        exit();
    }
}

// Función para formatear moneda
function formatear_moneda($monto) {
    return 'S/ ' . number_format($monto, 2, '.', ',');
}

// Función para formatear fecha
function formatear_fecha($fecha) {
    if (empty($fecha)) return '-';
    return date('d/m/Y H:i', strtotime($fecha));
}

// Función para subir imagen
function subir_imagen($file) {
    if (!file_exists(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $nombre_archivo = uniqid() . '.' . $extension;
    $ruta_destino = UPLOAD_DIR . $nombre_archivo;
    
    if (move_uploaded_file($file['tmp_name'], $ruta_destino)) {
        return $nombre_archivo;
    }
    return false;
}

// Función para verificar si el token de Google está expirado y renovarlo
function verificarYRenovarTokenGoogle() {
    $db = getDB();
    
    // Verificar si existe un token de expiración
    $stmt = $db->query("SELECT valor FROM configuracion WHERE clave = 'google_token_expires_at'");
    $expires = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Si el token está por expirar o ya expiró (con 5 minutos de margen)
    if ($expires && !empty($expires['valor'])) {
        $tiempo_expiracion = intval($expires['valor']);
        $tiempo_actual = time();
        
        // Si está expirado o por expirar en menos de 5 minutos
        if ($tiempo_actual >= ($tiempo_expiracion - 300)) {
            return renovarTokenGoogle();
        }
    }
    
    return true;
}

// Función para renovar el token de Google usando el refresh token
function renovarTokenGoogle() {
    $db = getDB();
    
    // Obtener el refresh token
    $stmt = $db->query("SELECT valor FROM configuracion WHERE clave = 'google_refresh_token'");
    $refresh = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$refresh || empty($refresh['valor'])) {
        error_log("No hay refresh token disponible");
        return false;
    }
    
    $token_url = 'https://oauth2.googleapis.com/token';
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'refresh_token' => $refresh['valor'],
        'grant_type' => 'refresh_token'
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
            // Actualizar el access token
            $stmt = $db->prepare("UPDATE configuracion SET valor = ? WHERE clave = 'google_access_token'");
            $stmt->execute([$token_data['access_token']]);
            
            // Actualizar el tiempo de expiración
            if (isset($token_data['expires_in'])) {
                $expires_at = time() + $token_data['expires_in'];
                $stmt = $db->prepare("UPDATE configuracion SET valor = ? WHERE clave = 'google_token_expires_at'");
                $stmt->execute([$expires_at]);
            }
            
            error_log("Token de Google renovado exitosamente");
            return true;
        }
    }
    
    error_log("Error renovando token de Google: HTTP $httpCode - $response - CURL Error: $error");
    return false;
}

// Función para obtener el token de acceso válido de Google
function obtenerTokenGoogleValido() {
    // Primero verificar y renovar si es necesario
    verificarYRenovarTokenGoogle();
    
    $db = getDB();
    $stmt = $db->query("SELECT valor FROM configuracion WHERE clave = 'google_access_token'");
    $token = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ($token && !empty($token['valor'])) ? $token['valor'] : null;
}

// Tiendas disponibles
$tiendas = ['Tienda 1', 'Tienda 2', 'General'];

// Categorías de egresos
$categorias_egresos = [
    'Gastos Fijos' => ['Alquiler', 'Servicios', 'Internet', 'Teléfono'],
    'Sueldos' => ['Salarios', 'Bonos', 'Aguinaldos'],
    'Mantenimiento' => ['Reparaciones', 'Limpieza', 'Equipos'],
    'Compras' => ['Mercadería', 'Insumos', 'Materiales'],
    'Otros' => ['Varios', 'Imprevistos']
];
?>