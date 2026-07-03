<?php
// ============================================
// API PARA RECIBIR MENSAJES DE WHATSAPP
// Archivo: recibir-mensajes.php
// Configurado para Hostinger
// ============================================

// Permitir solicitudes desde cualquier origen (CORS)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Si es una petición OPTIONS (preflight), responder OK
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'error' => 'Método no permitido',
        'mensaje' => 'Solo se aceptan peticiones POST'
    ]);
    exit();
}

// ============================================
// VALIDAR API KEY (Seguridad básica)
// ============================================
$api_key_valida = 'leon-whatsapp-2026-secreto'; // CAMBIA ESTO POR ALGO MÁS SEGURO

$headers = getallheaders();
$api_key_recibida = isset($headers['Authorization']) 
    ? str_replace('Bearer ', '', $headers['Authorization']) 
    : '';

if ($api_key_recibida !== $api_key_valida) {
    http_response_code(401);
    echo json_encode([
        'error' => 'No autorizado',
        'mensaje' => 'API Key inválida'
    ]);
    exit();
}

// ============================================
// LEER DATOS DEL MENSAJE
// ============================================
$json = file_get_contents('php://input');
$datos = json_decode($json, true);

if (!$datos) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Datos inválidos',
        'mensaje' => 'No se pudo decodificar el JSON'
    ]);
    exit();
}

// Validar campos requeridos
if (!isset($datos['mensaje_id']) || !isset($datos['numero']) || !isset($datos['contenido'])) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Faltan datos requeridos',
        'mensaje' => 'Se requiere: mensaje_id, numero, contenido'
    ]);
    exit();
}

// ============================================
// CONECTAR A LA BASE DE DATOS - HOSTINGER
// ============================================
$host = 'localhost';
$db_name = 'u188616411_botardo';
$username = 'u188616411_botardo';
$password = '=gCoK8v^';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
    
    // CREAR TABLAS SI NO EXISTEN
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nombre_completo VARCHAR(100),
        activo TINYINT DEFAULT 1,
        fecha_creado DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    $pdo->exec("CREATE TABLE IF NOT EXISTS asignacion_numeros (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero VARCHAR(50) UNIQUE NOT NULL,
        usuario_id INT NOT NULL,
        fecha_asignacion DATETIME DEFAULT CURRENT_TIMESTAMP,
        total_mensajes INT DEFAULT 0,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Agregar columna usuario_id si no existe
    try {
        $pdo->exec("ALTER TABLE mensajes_whatsapp ADD COLUMN usuario_id INT DEFAULT NULL");
    } catch(PDOException $e) {}
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error de conexión a BD',
        'mensaje' => $e->getMessage()
    ]);
    exit();
}

// ============================================
// GUARDAR MENSAJE EN BASE DE DATOS
// ============================================
try {
    // ASIGNAR NÚMERO A USUARIO SI NO ESTÁ ASIGNADO
    $stmt_check = $pdo->prepare("SELECT usuario_id FROM asignacion_numeros WHERE numero = ?");
    $stmt_check->execute([$datos['numero']]);
    $asignacion = $stmt_check->fetch();
    
    if ($asignacion) {
        $usuario_id = $asignacion['usuario_id'];
        
        // Actualizar contador de mensajes
        $pdo->prepare("UPDATE asignacion_numeros SET total_mensajes = total_mensajes + 1 WHERE numero = ?")
            ->execute([$datos['numero']]);
    } else {
        // ASIGNAR NÚMERO AL USUARIO CON MENOS NÚMEROS (ROUND ROBIN)
        $stmt_usuario = $pdo->query("
            SELECT u.id, COUNT(a.id) as total
            FROM usuarios u
            LEFT JOIN asignacion_numeros a ON u.id = a.usuario_id
            WHERE u.activo = 1
            GROUP BY u.id
            ORDER BY total ASC, u.id ASC
            LIMIT 1
        ");
        $usuario = $stmt_usuario->fetch();
        
        if ($usuario) {
            $usuario_id = $usuario['id'];
            
            // Crear asignación
            $pdo->prepare("INSERT INTO asignacion_numeros (numero, usuario_id, total_mensajes) VALUES (?, ?, 1)")
                ->execute([$datos['numero'], $usuario_id]);
        } else {
            $usuario_id = null;
        }
    }
    
    $sql = "INSERT INTO mensajes_whatsapp 
            (mensaje_id, numero, nombre, contenido, timestamp, tipo, chat, usuario_id, fecha_recibido)
            VALUES 
            (:mensaje_id, :numero, :nombre, :contenido, :timestamp, :tipo, :chat, :usuario_id, NOW())
            ON DUPLICATE KEY UPDATE 
            nombre = :nombre,
            contenido = :contenido,
            fecha_actualizado = NOW()";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':mensaje_id' => $datos['mensaje_id'],
        ':numero' => $datos['numero'],
        ':nombre' => $datos['nombre'] ?? 'Desconocido',
        ':contenido' => $datos['contenido'],
        ':timestamp' => $datos['timestamp'] ?? time(),
        ':tipo' => $datos['tipo'] ?? 'chat',
        ':chat' => $datos['chat'] ?? '',
        ':usuario_id' => $usuario_id
    ]);
    
    // También guardar en archivo de log (backup)
    $log_dir = __DIR__ . '/logs_whatsapp';
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $fecha = date('Y-m-d');
    $log_file = $log_dir . "/mensajes_$fecha.txt";
    
    $log_line = sprintf(
        "[%s] %s (%s): %s\n",
        date('Y-m-d H:i:s'),
        $datos['nombre'] ?? 'Desconocido',
        $datos['numero'],
        $datos['contenido']
    );
    
    file_put_contents($log_file, $log_line, FILE_APPEND);
    
    // Responder éxito
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'mensaje' => 'Mensaje guardado correctamente',
        'id' => $pdo->lastInsertId(),
        'mensaje_id' => $datos['mensaje_id'],
        'timestamp' => time()
    ]);
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error al guardar mensaje',
        'mensaje' => $e->getMessage()
    ]);
}
?>