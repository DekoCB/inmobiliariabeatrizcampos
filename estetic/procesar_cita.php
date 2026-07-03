<?php
// procesar_cita.php - Compatible con recordatorioss.php

@ini_set('display_errors', 0);
@ini_set('log_errors', 1);
@error_reporting(E_ALL);

if (ob_get_level()) ob_end_clean();
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    require_once 'auth_checkk.php';
    require_once 'configg.php';
} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Error cargando archivos: ' . $e->getMessage()]);
    exit();
}

ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

if (!function_exists('es_cliente') || !es_cliente()) {
    echo json_encode(['success' => false, 'message' => 'No autorizado. Debe iniciar sesión como cliente.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$json = file_get_contents('php://input');
if (empty($json)) {
    echo json_encode(['success' => false, 'message' => 'No se recibieron datos']);
    exit();
}

$data = json_decode($json, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'JSON inválido: ' . json_last_error_msg()]);
    exit();
}

try {
    $db = getDB();
    
    // ✅✅✅ PRIMERO: MANEJAR EDICIÓN Y CANCELACIÓN (ANTES DE CUALQUIER VALIDACIÓN)
    if (isset($data['accion'])) {
        $accion = $data['accion'];
        
        // ==================== EDITAR CITA ====================
        if ($accion === 'editar') {
            if (empty($data['cita_id'])) {
                throw new Exception('ID de cita no proporcionado');
            }
            
            $cita_id = intval($data['cita_id']);
            $fecha_cita = trim($data['fecha_cita']);
            $hora_cita = trim($data['hora_cita']);
            $servicio = trim($data['servicio']);
            $descripcion = isset($data['descripcion']) ? trim($data['descripcion']) : '';
            
            // Validar formato de fecha
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_cita)) {
                throw new Exception('Formato de fecha inválido');
            }
            
            // Validar formato de hora
            if (!preg_match('/^\d{2}:\d{2}$/', $hora_cita)) {
                throw new Exception('Formato de hora inválido');
            }
            
            // Obtener cliente ID
            $usuario_id = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id'] ?? null;
            
            if (!$usuario_id) {
                throw new Exception('No se pudo identificar el usuario');
            }
            
            $stmt = $db->prepare("SELECT id FROM clientes WHERE usuario_id = ?");
            $stmt->execute([$usuario_id]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                throw new Exception('Cliente no encontrado');
            }
            
            // Verificar que la cita sea del cliente y esté pendiente
            $stmt = $db->prepare("SELECT estado FROM citas WHERE id = ? AND id_cliente = ?");
            $stmt->execute([$cita_id, $cliente['id']]);
            $cita = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$cita) {
                throw new Exception('Cita no encontrada o no tienes permiso para editarla');
            }
            
            if ($cita['estado'] !== 'pendiente') {
                throw new Exception('Solo puedes editar citas en estado PENDIENTE. Esta cita ya fue ' . $cita['estado'] . '.');
            }
            
            // Actualizar cita
            $stmt = $db->prepare("
                UPDATE citas 
                SET fecha_cita = ?, hora_cita = ?, servicio = ?, descripcion = ?
                WHERE id = ? AND id_cliente = ?
            ");
            
            $resultado = $stmt->execute([
                $fecha_cita,
                $hora_cita,
                $servicio,
                $descripcion,
                $cita_id,
                $cliente['id']
            ]);
            
            if (!$resultado) {
                throw new Exception('Error al actualizar la cita');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Cita actualizada exitosamente',
                'fecha' => date('d/m/Y', strtotime($fecha_cita)),
                'hora' => date('h:i A', strtotime($hora_cita)),
                'servicio' => $servicio
            ], JSON_UNESCAPED_UNICODE);
            exit(); // ⚠️ IMPORTANTE: Salir aquí para no crear nueva cita
        }
        
        // ==================== CANCELAR CITA ====================
        if ($accion === 'cancelar') {
            if (empty($data['cita_id'])) {
                throw new Exception('ID de cita no proporcionado');
            }
            
            $cita_id = intval($data['cita_id']);
            
            // Obtener cliente ID
            $usuario_id = $_SESSION['user_id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id'] ?? null;
            
            if (!$usuario_id) {
                throw new Exception('No se pudo identificar el usuario');
            }
            
            $stmt = $db->prepare("SELECT id FROM clientes WHERE usuario_id = ?");
            $stmt->execute([$usuario_id]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                throw new Exception('Cliente no encontrado');
            }
            
            // Verificar que la cita sea del cliente y no esté completada
            $stmt = $db->prepare("SELECT estado FROM citas WHERE id = ? AND id_cliente = ?");
            $stmt->execute([$cita_id, $cliente['id']]);
            $cita = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$cita) {
                throw new Exception('Cita no encontrada');
            }
            
            if ($cita['estado'] === 'completada') {
                throw new Exception('No puedes cancelar una cita completada');
            }
            
            // Eliminar cita
            $stmt = $db->prepare("DELETE FROM citas WHERE id = ? AND id_cliente = ?");
            $resultado = $stmt->execute([$cita_id, $cliente['id']]);
            
            if (!$resultado) {
                throw new Exception('Error al cancelar la cita');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Cita cancelada exitosamente'
            ], JSON_UNESCAPED_UNICODE);
            exit(); // ⚠️ IMPORTANTE: Salir aquí
        }
    }
    
    // ==================== CREAR NUEVA CITA ====================
    // Solo llega aquí si NO hay acción de editar/cancelar
    
    // Validar datos requeridos
    if (empty($data['fecha_cita']) || empty($data['hora_cita']) || empty($data['servicio'])) {
        throw new Exception('Complete todos los campos requeridos (fecha, hora y servicio)');
    }
    
    $fecha_cita = trim($data['fecha_cita']);
    $hora_cita = trim($data['hora_cita']);
    $servicio = trim($data['servicio']);
    $descripcion = isset($data['descripcion']) ? trim($data['descripcion']) : '';
    
    // Validar formato de fecha
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_cita)) {
        throw new Exception('Formato de fecha inválido');
    }
    
    // Validar formato de hora
    if (!preg_match('/^\d{2}:\d{2}$/', $hora_cita)) {
        throw new Exception('Formato de hora inválido');
    }
    
    // Validar fecha (no puede ser en el pasado)
    $fecha_hora_completa = $fecha_cita . ' ' . $hora_cita . ':00';
    $timestamp = strtotime($fecha_hora_completa);
    
    if ($timestamp === false) {
        throw new Exception('Fecha u hora inválida');
    }
    
    if ($timestamp < time()) {
        throw new Exception('No se pueden agendar citas en el pasado. Seleccione una fecha futura.');
    }
    
    // Obtener ID del usuario desde la sesión
    $usuario_id = null;
    
    if (isset($_SESSION['user_id'])) {
        $usuario_id = $_SESSION['user_id'];
    } elseif (isset($_SESSION['usuario_id'])) {
        $usuario_id = $_SESSION['usuario_id'];
    } elseif (isset($_SESSION['id'])) {
        $usuario_id = $_SESSION['id'];
    }
    
    if (!$usuario_id) {
        throw new Exception('No se pudo identificar el usuario. Por favor, cierre sesión e ingrese nuevamente.');
    }
    
    // Buscar cliente asociado al usuario
    $stmt = $db->prepare("SELECT id, nombre, telefono, email FROM clientes WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) {
        throw new Exception('No se encontró el perfil de cliente. Contacte al administrador.');
    }
    
    $cliente_id = $cliente['id'];
    
    // Verificar disponibilidad del horario
    $stmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM citas 
        WHERE fecha_cita = ? 
        AND hora_cita = ?
        AND estado IN ('pendiente', 'confirmada')
    ");
    $stmt->execute([$fecha_cita, $hora_cita]);
    $existe = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existe['total'] > 0) {
        throw new Exception('Este horario ya está ocupado. Por favor, elija otra fecha u hora.');
    }
    
    // Configuración de servicios
    $duraciones = [
        'Corte de Cabello' => 45,
        'Manicure' => 60,
        'Pedicure' => 60,
        'Tratamiento Facial' => 90,
        'Maquillaje' => 60,
        'Depilación' => 45,
        'Masajes' => 90,
        'Tinte de Cabello' => 120,
        'Keratina' => 180,
        'Otro' => 60
    ];
    
    $duracion = isset($duraciones[$servicio]) ? $duraciones[$servicio] : 60;
    
    // INSERTAR CITA (Compatible con recordatorioss.php)
    $stmt = $db->prepare("
        INSERT INTO citas (
            id_cliente,
            fecha_cita,
            hora_cita,
            servicio,
            descripcion,
            estado,
            creado_en
        ) VALUES (?, ?, ?, ?, ?, 'pendiente', NOW())
    ");
    
    $resultado = $stmt->execute([
        $cliente_id,
        $fecha_cita,
        $hora_cita,
        $servicio,
        $descripcion
    ]);
    
    if (!$resultado) {
        throw new Exception('Error al guardar la cita en la base de datos');
    }
    
    $cita_id = $db->lastInsertId();
    
    // Crear notificación para el administrador
    $notificacion_creada = false;
    try {
        $tables = $db->query("SHOW TABLES LIKE 'notificaciones'")->fetchAll();
        
        if (count($tables) > 0) {
            $notif_titulo = "🔔 Nueva cita agendada por cliente";
            $notif_mensaje = sprintf(
                "El cliente %s ha agendado una nueva cita:\n\n" .
                "📅 Fecha: %s\n" .
                "🕐 Hora: %s\n" .
                "💆 Servicio: %s\n" .
                "⏱️ Duración estimada: %d minutos\n" .
                "📞 Teléfono: %s\n" .
                "📧 Email: %s\n\n" .
                "Estado: Pendiente de confirmación",
                $cliente['nombre'],
                date('d/m/Y', strtotime($fecha_cita)),
                date('h:i A', strtotime($hora_cita)),
                $servicio,
                $duracion,
                $cliente['telefono'] ?? 'No registrado',
                $cliente['email'] ?? 'No registrado'
            );
            
            // Verificar estructura de la tabla notificaciones
            $notif_columns = $db->query("SHOW COLUMNS FROM notificaciones")->fetchAll(PDO::FETCH_COLUMN);
            
            $notif_insert_cols = ['titulo', 'mensaje', 'leida'];
            $notif_insert_vals = ['?', '?', '0'];
            $notif_insert_data = [$notif_titulo, $notif_mensaje];
            
            // Agregar columnas opcionales si existen
            if (in_array('tipo', $notif_columns)) {
                $notif_insert_cols[] = 'tipo';
                $notif_insert_vals[] = '?';
                $notif_insert_data[] = 'cita_cliente';
            }
            
            if (in_array('cita_id', $notif_columns)) {
                $notif_insert_cols[] = 'cita_id';
                $notif_insert_vals[] = '?';
                $notif_insert_data[] = $cita_id;
            }
            
            if (in_array('cliente_id', $notif_columns)) {
                $notif_insert_cols[] = 'cliente_id';
                $notif_insert_vals[] = '?';
                $notif_insert_data[] = $cliente_id;
            }
            
            if (in_array('fecha_creacion', $notif_columns)) {
                $notif_insert_cols[] = 'fecha_creacion';
                $notif_insert_vals[] = 'NOW()';
            }
            
            $notif_sql = "INSERT INTO notificaciones (" . implode(', ', $notif_insert_cols) . ") 
                         VALUES (" . implode(', ', $notif_insert_vals) . ")";
            
            $stmt = $db->prepare($notif_sql);
            $notificacion_creada = $stmt->execute($notif_insert_data);
        }
    } catch (Exception $e) {
        @error_log("Error creando notificación: " . $e->getMessage());
    }
    
    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'message' => 'Cita agendada exitosamente',
        'cita_id' => $cita_id,
        'fecha' => date('d/m/Y', strtotime($fecha_cita)),
        'hora' => date('h:i A', strtotime($hora_cita)),
        'servicio' => $servicio,
        'duracion' => $duracion,
        'cliente' => $cliente['nombre'],
        'notificacion_creada' => $notificacion_creada
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    @error_log("Error BD en procesar_cita.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos. Por favor, contacte al administrador.'
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    @error_log("Error en procesar_cita.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

exit();