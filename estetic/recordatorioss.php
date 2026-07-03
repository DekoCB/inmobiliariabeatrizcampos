<?php
// recordatorioss.php - Sistema de Citas (Mejorado con notificaciones de clientes)
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once 'configg.php';
    $db = getDB();
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Verificar si la tabla citas existe
try {
    $stmt = $db->query("SHOW TABLES LIKE 'citas'");
    if ($stmt->rowCount() == 0) {
        die('<div class="alert alert-danger"><h4>Tabla "citas" no existe</h4></div>');
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'agregar') {
            $descripcion = limpiar_entrada($_POST['descripcion'] ?? '');
            $servicio = limpiar_entrada($_POST['servicio'] ?? '');
            $fecha_cita = $_POST['fecha'];
            $hora_cita = $_POST['hora'];
            $cliente_id = !empty($_POST['cliente_id']) ? intval($_POST['cliente_id']) : null;
            
            $stmt = $db->prepare("
                INSERT INTO citas (id_cliente, fecha_cita, hora_cita, servicio, descripcion, estado)
                VALUES (?, ?, ?, ?, ?, 'pendiente')
            ");
            $stmt->execute([$cliente_id, $fecha_cita, $hora_cita, $servicio, $descripcion]);
            
            echo json_encode(['success' => true, 'message' => 'Cita creada exitosamente']);
            exit;
        }
        
        if ($action === 'actualizar_estado') {
            $id = intval($_POST['id']);
            $estado = $_POST['estado'];
            
            // PRIMERO: Actualizar estado de la cita
            $stmt = $db->prepare("UPDATE citas SET estado = ? WHERE id = ?");
            $stmt->execute([$estado, $id]);
            
            // SEGUNDO: Si se completó, registrar ingreso
            if ($estado === 'completada') {
                try {
                    // Obtener datos de la cita con JOIN seguro
                    $stmt = $db->prepare("
                        SELECT 
                            c.id as cita_id,
                            c.servicio as servicio_nombre,
                            c.id_cliente,
                            s.id as servicio_id,
                            s.precio as servicio_precio
                        FROM citas c
                        LEFT JOIN servicios s ON c.servicio COLLATE utf8mb4_unicode_ci = s.nombre COLLATE utf8mb4_unicode_ci
                        WHERE c.id = ?
                    ");
                    $stmt->execute([$id]);
                    $cita = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Log para debug
                    error_log("CITA COMPLETADA - ID: $id, Datos: " . print_r($cita, true));
                    
                    if ($cita) {
                        $servicio_id = $cita['servicio_id'];
                        $precio = floatval($cita['servicio_precio'] ?? 0);
                        $cliente_id = $cita['id_cliente'];
                        
                        error_log("Servicio ID: $servicio_id, Precio: $precio");
                        
                        // Solo registrar si hay servicio y precio válido
                        if ($servicio_id && $precio > 0) {
                            // Verificar duplicados
                            $stmt_check = $db->prepare("
                                SELECT COUNT(*) as existe 
                                FROM ventas 
                                WHERE tipo = 'servicio' 
                                AND servicio_id = ? 
                                AND DATE(fecha_venta) = CURDATE()
                                AND (cliente_id = ? OR (cliente_id IS NULL AND ? IS NULL))
                            ");
                            $stmt_check->execute([$servicio_id, $cliente_id, $cliente_id]);
                            $existe = $stmt_check->fetch(PDO::FETCH_ASSOC)['existe'];
                            
                            error_log("¿Ya existe venta? $existe");
                            
                            if ($existe == 0) {
                                // Insertar venta
                                $stmt_insert = $db->prepare("
                                    INSERT INTO ventas (
                                        tipo,
                                        servicio_id,
                                        cliente_id,
                                        cantidad,
                                        precio_unitario,
                                        precio_total,
                                        tienda,
                                        descripcion,
                                        fecha_venta
                                    ) VALUES (
                                        'servicio',
                                        ?,
                                        ?,
                                        1,
                                        ?,
                                        ?,
                                        'General',
                                        CONCAT('Cita #', ?),
                                        NOW()
                                    )
                                ");
                                
                                $resultado = $stmt_insert->execute([
                                    $servicio_id,
                                    $cliente_id,
                                    $precio,
                                    $precio,
                                    $id
                                ]);
                                
                                if ($resultado) {
                                    error_log("✅ VENTA REGISTRADA CORRECTAMENTE - ID: " . $db->lastInsertId());
                                } else {
                                    error_log("❌ ERROR AL INSERTAR: " . print_r($stmt_insert->errorInfo(), true));
                                }
                            } else {
                                error_log("ℹ️ Ya existe una venta para este servicio hoy");
                            }
                        } else {
                            error_log("⚠️ No se puede registrar venta - Servicio ID: $servicio_id, Precio: $precio");
                        }
                    } else {
                        error_log("❌ No se encontró la cita con ID: $id");
                    }
                } catch (Exception $e) {
                    error_log("❌ EXCEPCIÓN al registrar ingreso: " . $e->getMessage());
                    error_log("Stack trace: " . $e->getTraceAsString());
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente']);
            exit;
        }
        
        if ($action === 'eliminar') {
            $id = intval($_POST['id']);
            $stmt = $db->prepare("DELETE FROM citas WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Cita eliminada']);
            exit;
        }
        
        if ($action === 'editar') {
            $id = intval($_POST['id']);
            $descripcion = limpiar_entrada($_POST['descripcion'] ?? '');
            $servicio = limpiar_entrada($_POST['servicio'] ?? '');
            $fecha_cita = $_POST['fecha'];
            $hora_cita = $_POST['hora'];
            $cliente_id = !empty($_POST['cliente_id']) ? intval($_POST['cliente_id']) : null;
            
            $stmt = $db->prepare("
                UPDATE citas SET descripcion = ?, servicio = ?, fecha_cita = ?, hora_cita = ?, id_cliente = ?
                WHERE id = ?
            ");
            $stmt->execute([$descripcion, $servicio, $fecha_cita, $hora_cita, $cliente_id, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Cita actualizada']);
            exit;
        }
        
        // Nueva acción: Marcar notificación como leída
        if ($action === 'marcar_leida') {
            $id = intval($_POST['id']);
            $stmt = $db->prepare("UPDATE notificaciones SET leida = TRUE WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            exit;
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Obtener citas con información del cliente (EXCLUIR COMPLETADAS DEL CALENDARIO)
$fecha_actual = date('Y-m-d');
try {
    $stmt = $db->query("
        SELECT c.*, 
               cl.nombre as cliente_nombre,
               cl.telefono as cliente_telefono,
               cl.email as cliente_email
        FROM citas c 
        LEFT JOIN clientes cl ON c.id_cliente = cl.id 
        WHERE c.estado != 'completada'
        ORDER BY c.fecha_cita DESC, c.hora_cita DESC
    ");
    $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $citas = [];
}

// Separar citas
$pendientes = array_filter($citas, function($c) use ($fecha_actual) {
    return $c['estado'] === 'pendiente' && $c['fecha_cita'] >= $fecha_actual;
});
$vencidas = array_filter($citas, function($c) use ($fecha_actual) {
    return $c['estado'] === 'pendiente' && $c['fecha_cita'] < $fecha_actual;
});
$completadas = array_filter($citas, function($c) {
    return $c['estado'] === 'completada';
});
$confirmadas = array_filter($citas, function($c) use ($fecha_actual) {
    return $c['estado'] === 'confirmada' && $c['fecha_cita'] >= $fecha_actual;
});

// Obtener notificaciones NO LEÍDAS
$notificaciones_nuevas = [];
try {
    $stmt = $db->query("
        SELECT n.*, 
               c.servicio as cita_servicio,
               c.fecha_cita,
               c.hora_cita,
               cl.nombre as cliente_nombre
        FROM notificaciones n
        LEFT JOIN citas c ON n.cita_id = c.id
        LEFT JOIN clientes cl ON n.cliente_id = cl.id
        WHERE n.leida = FALSE
        ORDER BY n.fecha_creacion DESC
        LIMIT 10
    ");
    $notificaciones_nuevas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $notificaciones_nuevas = [];
}

$total_notificaciones = count($notificaciones_nuevas);

// Obtener clientes
try {
    $clientes = $db->query("SELECT id, nombre FROM clientes ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $clientes = [];
}
// Obtener SOLO servicios (filtrados por categoría)
try {
    $stmt = $db->query("
    SELECT id, nombre, precio, descripcion
    FROM servicios 
    ORDER BY nombre
");
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $servicios = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sistema de Citas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .calendar-container { background: white; border-radius: 20px; padding: 25px; box-shadow: 0 8px 30px rgba(0,0,0,0.1); }
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid #e0e0e0; }
        .calendar-header h3 { font-size: 24px; font-weight: 800; margin: 0; color: #1a1a2e; }
        .calendar-nav { display: flex; gap: 15px; align-items: center; }
        .calendar-nav button { background: linear-gradient(135deg, #3b82f6, #60a5fa); color: white; border: none; padding: 10px 18px; border-radius: 10px; cursor: pointer; font-weight: 700; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; }
        .calendar-day-header { text-align: center; font-weight: 800; padding: 12px; background: #f3f4f6; border-radius: 10px; font-size: 13px; }
        .calendar-day { min-height: 100px; padding: 10px; border: 2px solid #e5e7eb; border-radius: 12px; background: white; position: relative; }
        .calendar-day.today { background: #dbeafe; border-color: #3b82f6; }
        .calendar-day-number { font-weight: 700; font-size: 14px; }
        .calendar-event { padding: 4px 8px; border-radius: 6px; font-size: 11px; margin-bottom: 4px; color: white; cursor: pointer; background: #3b82f6; }
        .event-badge { position: absolute; top: 8px; right: 8px; background: #ef4444; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; }
        
        .cita-card { background: white; border-radius: 14px; padding: 20px; margin-bottom: 16px; border-left: 5px solid #3b82f6; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: all 0.3s ease; }
        .cita-card:hover { transform: translateX(5px); box-shadow: 0 6px 20px rgba(0,0,0,0.12); }
        .cita-titulo { font-size: 17px; font-weight: 800; margin-bottom: 6px; }
        .cita-info { font-size: 13px; color: #6b7280; margin-bottom: 4px; }
        .cita-acciones { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
        
        .estado-badge { padding: 5px 12px; border-radius: 8px; font-size: 11px; font-weight: 800; }
        .estado-pendiente { background: #fef3c7; color: #92400e; }
        .estado-confirmada { background: #dbeafe; color: #1e40af; }
        .estado-completada { background: #d1fae5; color: #065f46; }
        
        /* Notificaciones */
        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 24px;
            color: #3b82f6;
            transition: all 0.3s ease;
        }
        
        .notification-bell:hover {
            color: #2563eb;
            transform: scale(1.1);
        }
        
        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.15); }
        }
        
        .notification-panel {
            display: none;
            position: fixed;
            top: 70px;
            right: 20px;
            width: 450px;
            max-height: 600px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            z-index: 1000;
            overflow: hidden;
        }
        
        .notification-panel.active {
            display: block;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .notification-header {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            padding: 20px;
            font-weight: 800;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .notification-body {
            max-height: 500px;
            overflow-y: auto;
            padding: 15px;
        }
        
        .notification-item {
            background: linear-gradient(135deg, #f0f9ff, #e0f2fe);
            border-left: 4px solid #3b82f6;
            padding: 15px;
            margin-bottom: 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .notification-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(59,130,246,0.2);
        }
        
        .notification-item.cita-cliente {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left-color: #f59e0b;
        }
        
        .notification-title {
            font-weight: 800;
            font-size: 14px;
            margin-bottom: 8px;
            color: #1e293b;
        }
        
        .notification-message {
            font-size: 12px;
            color: #475569;
            line-height: 1.5;
            white-space: pre-line;
        }
        
        .notification-time {
            font-size: 10px;
            color: #94a3b8;
            margin-top: 8px;
            font-weight: 600;
        }
        
        .notification-close {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .notification-close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }
        
        .cliente-badge {
            display: inline-block;
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            margin-left: 8px;
            text-transform: uppercase;
        }
        .calendar-event { 
    padding: 4px 8px; 
    border-radius: 6px; 
    font-size: 11px; 
    margin-bottom: 4px; 
    color: white; 
    cursor: pointer; 
    background: #3b82f6; 
    transition: all 0.3s ease;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.calendar-event:hover {
    background: #2563eb;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="fas fa-calendar-alt"></i> Sistema de Citas</h2>
        </div>
        <div class="col-md-4 text-end">
            <div class="d-inline-block me-3" style="position: relative;">
                <i class="fas fa-bell notification-bell" onclick="toggleNotifications()"></i>
                <?php if ($total_notificaciones > 0): ?>
                <span class="notification-count"><?php echo $total_notificaciones; ?></span>
                <?php endif; ?>
            </div>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCita">
                <i class="fas fa-plus"></i> Nueva Cita
            </button>
        </div>
    </div>

    <!-- Panel de Notificaciones -->
    <div class="notification-panel" id="notificationPanel">
        <div class="notification-header">
            <span><i class="fas fa-bell me-2"></i>Notificaciones (<?php echo $total_notificaciones; ?>)</span>
            <button class="notification-close" onclick="toggleNotifications()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="notification-body">
            <?php if (empty($notificaciones_nuevas)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-check-circle fa-3x mb-3"></i>
                    <p>No hay notificaciones nuevas</p>
                </div>
            <?php else: ?>
                <?php foreach ($notificaciones_nuevas as $notif): ?>
                <div class="notification-item <?php echo isset($notif['tipo']) ? 'cita-cliente' : ''; ?>" 
                     onclick="marcarLeida(<?php echo $notif['id']; ?>)">
                    <div class="notification-title">
                        <?php echo htmlspecialchars($notif['titulo']); ?>
                        <?php if (isset($notif['tipo']) && $notif['tipo'] === 'cita_cliente'): ?>
                        <span class="cliente-badge">Cliente</span>
                        <?php endif; ?>
                    </div>
                    <div class="notification-message">
                        <?php echo nl2br(htmlspecialchars($notif['mensaje'])); ?>
                    </div>
                    <div class="notification-time">
                        <i class="fas fa-clock me-1"></i>
                        <?php 
                        if (isset($notif['fecha_creacion'])) {
                            $fecha = strtotime($notif['fecha_creacion']);
                            $ahora = time();
                            $diff = $ahora - $fecha;
                            
                            if ($diff < 3600) {
                                echo 'Hace ' . floor($diff / 60) . ' minutos';
                            } elseif ($diff < 86400) {
                                echo 'Hace ' . floor($diff / 3600) . ' horas';
                            } else {
                                echo date('d/m/Y H:i', $fecha);
                            }
                        }
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h6><i class="fas fa-exclamation-triangle"></i> Vencidas</h6>
                    <h2><?php echo count($vencidas); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h6><i class="fas fa-clock"></i> Pendientes</h6>
                    <h2><?php echo count($pendientes); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6><i class="fas fa-check-circle"></i> Confirmadas</h6>
                    <h2><?php echo count($confirmadas); ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6><i class="fas fa-check-double"></i> Completadas</h6>
                    <h2><?php echo count($completadas); ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Calendario -->
    <div class="card mb-4">
        <div class="card-body p-4">
            <div class="calendar-container">
                <div class="calendar-header">
                    <h3 id="calendarMonth"></h3>
                    <div class="calendar-nav">
                        <button onclick="cambiarMes(-1)"><i class="fas fa-chevron-left"></i> Anterior</button>
                        <button onclick="irHoy()"><i class="fas fa-calendar-day"></i> Hoy</button>
                        <button onclick="cambiarMes(1)">Siguiente <i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
                <div id="calendarGrid"></div>
            </div>
        </div>
    </div>

    <!-- Listas de Citas -->
    <div class="row">
        <?php if (count($vencidas) > 0): ?>
        <div class="col-12 mb-4">
            <div class="card border-warning">
                <div class="card-header bg-warning text-white">
                    <h5><i class="fas fa-exclamation-triangle"></i> Vencidas (<?php echo count($vencidas); ?>)</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($vencidas as $cita): ?>
                        <div class="cita-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="cita-titulo">
                                        <?php echo htmlspecialchars($cita['servicio']); ?>
                                    </div>
                                    <div class="cita-info">
                                        <i class="fas fa-calendar"></i> <?php echo date("d/m/Y", strtotime($cita['fecha_cita'])); ?> 
                                        <i class="fas fa-clock ms-2"></i> <?php echo $cita['hora_cita']; ?>
                                    </div>
                                    <?php if ($cita['cliente_nombre']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($cita['cliente_nombre']); ?>
                                        <?php if ($cita['cliente_telefono']): ?>
                                        <i class="fas fa-phone ms-2"></i> <?php echo htmlspecialchars($cita['cliente_telefono']); ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($cita['descripcion']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-comment"></i> <?php echo htmlspecialchars($cita['descripcion']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <span class="estado-badge estado-pendiente"><?php echo ucfirst($cita['estado']); ?></span>
                            </div>
                            <div class="cita-acciones">
                                <button class="btn btn-sm btn-info" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'confirmada')">
                                    <i class="fas fa-check"></i> Confirmar
                                </button>
                                <button class="btn btn-sm btn-success" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'completada')">
                                    <i class="fas fa-check-double"></i> Completar
                                </button>
                                <button class="btn btn-sm btn-primary" onclick="editarCita(<?php echo $cita['id']; ?>)">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarCita(<?php echo $cita['id']; ?>)">
                                    <i class="fas fa-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-calendar-check"></i> Próximas Citas (<?php echo count($pendientes) + count($confirmadas); ?>)</h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    <?php 
                    $proximas = array_merge($confirmadas, $pendientes);
                    if (count($proximas) > 0):
                        foreach ($proximas as $cita): 
                    ?>
                        <div class="cita-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="cita-titulo">
                                        <?php echo htmlspecialchars($cita['servicio']); ?>
                                    </div>
                                    <div class="cita-info">
                                        <i class="fas fa-calendar"></i> <?php echo date("d/m/Y", strtotime($cita['fecha_cita'])); ?> 
                                        <i class="fas fa-clock ms-2"></i> <?php echo $cita['hora_cita']; ?>
                                    </div>
                                    <?php if ($cita['cliente_nombre']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($cita['cliente_nombre']); ?>
                                        <?php if ($cita['cliente_telefono']): ?>
                                        <i class="fas fa-phone ms-2"></i> <?php echo htmlspecialchars($cita['cliente_telefono']); ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($cita['cliente_email']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($cita['cliente_email']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($cita['descripcion']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-comment"></i> <?php echo htmlspecialchars($cita['descripcion']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <span class="estado-badge estado-<?php echo $cita['estado']; ?>">
                                    <?php echo ucfirst($cita['estado']); ?>
                                </span>
                            </div>
                            <div class="cita-acciones">
                                <?php if ($cita['estado'] === 'pendiente'): ?>
                                    <button class="btn btn-sm btn-info" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'confirmada')">
                                        <i class="fas fa-check"></i> Confirmar
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-success" onclick="cambiarEstado(<?php echo $cita['id']; ?>, 'completada')">
                                    <i class="fas fa-check-double"></i> Completar
                                </button>
                                <button class="btn btn-sm btn-primary" onclick="editarCita(<?php echo $cita['id']; ?>)">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarCita(<?php echo $cita['id']; ?>)">
                                    <i class="fas fa-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    <?php 
                        endforeach;
                    else: 
                    ?>
                        <p class="text-center text-muted py-5">
                            <i class="fas fa-calendar-times fa-3x mb-3"></i><br>
                            No hay citas pendientes
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5><i class="fas fa-check-double"></i> Completadas (<?php echo count($completadas); ?>)</h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    <?php 
                    if (count($completadas) > 0):
                        foreach (array_slice($completadas, 0, 20) as $cita): 
                    ?>
                        <div class="cita-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="cita-titulo">
                                        <?php echo htmlspecialchars($cita['servicio']); ?>
                                    </div>
                                    <div class="cita-info">
                                        <i class="fas fa-calendar"></i> <?php echo date("d/m/Y", strtotime($cita['fecha_cita'])); ?> 
                                        <i class="fas fa-clock ms-2"></i> <?php echo $cita['hora_cita']; ?>
                                    </div>
                                    <?php if ($cita['cliente_nombre']): ?>
                                    <div class="cita-info">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($cita['cliente_nombre']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <span class="estado-badge estado-completada">
                                    <?php echo ucfirst($cita['estado']); ?>
                                </span>
                            </div>
                        </div>
                    <?php 
                        endforeach;
                    else: 
                    ?>
                        <p class="text-center text-muted py-5">
                            <i class="fas fa-check-circle fa-3x mb-3"></i><br>
                            No hay citas completadas
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nueva Cita -->
<div class="modal fade" id="modalCita" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-calendar-plus"></i> <span id="modalTitulo">Nueva Cita</span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCita" onsubmit="guardarCita(event)">
                <div class="modal-body">
                    <input type="hidden" id="citaId" name="id">
                    <input type="hidden" id="citaAction" name="action" value="agregar">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-calendar me-2"></i>Fecha *</label>
                            <input type="date" class="form-control" id="citaFecha" name="fecha" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-clock me-2"></i>Hora *</label>
                            <input type="time" class="form-control" id="citaHora" name="hora" required>
                        </div>
                    </div>
                    
                    <div class="row">
                       <div class="col-md-6 mb-3">
    <label class="form-label"><i class="fas fa-spa me-2"></i>Servicio *</label>
    <select class="form-select" id="citaServicio" name="servicio" required>
        <option value="">Seleccione un servicio</option>
        <?php if (!empty($servicios)): ?>
            <?php foreach ($servicios as $servicio): ?>
                <option value="<?php echo htmlspecialchars($servicio['nombre']); ?>">
                    <?php echo htmlspecialchars($servicio['nombre']); ?>
                    <?php if (!empty($servicio['precio']) && $servicio['precio'] > 0): ?>
                        - S/. <?php echo number_format($servicio['precio'], 2); ?>
                    <?php endif; ?>
                </option>
            <?php endforeach; ?>
        <?php else: ?>
            <option value="" disabled>No hay servicios disponibles</option>
        <?php endif; ?>
    </select>
    <?php if (empty($servicios)): ?>
        <small class="text-danger">
            <i class="fas fa-exclamation-triangle"></i> 
            No hay servicios registrados. Agregue servicios desde el módulo correspondiente.
        </small>
    <?php endif; ?>
</div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><i class="fas fa-user me-2"></i>Cliente</label>
                            <select class="form-select" id="citaCliente" name="cliente_id">
                                <option value="">Sin cliente</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?php echo $cliente['id']; ?>">
                                        <?php echo htmlspecialchars($cliente['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-comment-dots me-2"></i>Descripción</label>
                        <textarea class="form-control" id="citaDescripcion" name="descripcion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ===================================
// DECLARAR DATOS GLOBALMENTE
// ===================================
window.citasData = <?php echo json_encode($citas); ?>;
const citas = window.citasData;
let mesActual = new Date().getMonth();
let añoActual = new Date().getFullYear();

// ===== FUNCIONES GLOBALES =====

window.toggleNotifications = function() {
    const panel = document.getElementById('notificationPanel');
    if (panel) panel.classList.toggle('active');
};

window.marcarLeida = function(id) {
    const formData = new FormData();
    formData.append('action', 'marcar_leida');
    formData.append('id', id);
    
    fetch('recordatorioss.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => { if (data.success) location.reload(); })
    .catch(err => console.error('Error:', err));
};

window.renderizarCalendario = function() {
    const primerDia = new Date(añoActual, mesActual, 1).getDay();
    const diasMes = new Date(añoActual, mesActual + 1, 0).getDate();
    const hoy = new Date();
    const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    const monthElement = document.getElementById('calendarMonth');
    if (!monthElement) return;
    
    monthElement.textContent = `${meses[mesActual]} ${añoActual}`;
    
    let html = '<div class="calendar-grid">';
    const dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    dias.forEach(dia => html += `<div class="calendar-day-header">${dia}</div>`);
    
    for (let i = 0; i < primerDia; i++) html += `<div class="calendar-day"></div>`;
    
    for (let dia = 1; dia <= diasMes; dia++) {
        const fecha = `${añoActual}-${String(mesActual + 1).padStart(2, '0')}-${String(dia).padStart(2, '0')}`;
        const esHoy = hoy.getDate() === dia && hoy.getMonth() === mesActual && hoy.getFullYear() === añoActual;
        const citasDia = citas.filter(c => c.fecha_cita === fecha);
        
        html += `<div class="calendar-day ${esHoy ? 'today' : ''}"><div class="calendar-day-number">${dia}</div>`;
        if (citasDia.length > 0) {
            html += `<span class="event-badge">${citasDia.length}</span>`;
            citasDia.slice(0, 2).forEach(cita => {
                const estadoIcon = cita.estado === 'confirmada' ? '✓' : '○';
                const clienteInfo = cita.cliente_nombre || 'Sin cliente';
                html += `<div class="calendar-event" onclick="window.verDetalleCita(${cita.id})" title="Click para ver detalles">
                    ${estadoIcon} ${cita.hora_cita.substring(0, 5)} - ${clienteInfo}
                </div>`;
            });
        }
        html += '</div>';
    }
    html += '</div>';
    
    const gridElement = document.getElementById('calendarGrid');
    if (gridElement) gridElement.innerHTML = html;
};

window.cambiarMes = function(delta) {
    mesActual += delta;
    if (mesActual > 11) { mesActual = 0; añoActual++; }
    else if (mesActual < 0) { mesActual = 11; añoActual--; }
    window.renderizarCalendario();
};

window.irHoy = function() {
    mesActual = new Date().getMonth();
    añoActual = new Date().getFullYear();
    window.renderizarCalendario();
};

window.guardarCita = function(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    fetch('recordatorioss.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            location.reload();
        } else {
            alert('❌ Error: ' + data.message);
        }
    })
    .catch(err => alert('❌ Error: ' + err.message));
};

window.editarCita = function(id) {
    const cita = citas.find(c => c.id === id);
    if (!cita) return;
    
    document.getElementById('modalTitulo').textContent = 'Editar Cita';
    document.getElementById('citaId').value = cita.id;
    document.getElementById('citaAction').value = 'editar';
    document.getElementById('citaFecha').value = cita.fecha_cita;
    document.getElementById('citaHora').value = cita.hora_cita;
    document.getElementById('citaServicio').value = cita.servicio || '';
    document.getElementById('citaCliente').value = cita.id_cliente || '';
    document.getElementById('citaDescripcion').value = cita.descripcion || '';
    
    new bootstrap.Modal(document.getElementById('modalCita')).show();
};

window.cambiarEstado = function(id, estado) {
    if (!confirm(`¿Cambiar estado a "${estado}"?`)) return;
    const formData = new FormData();
    formData.append('action', 'actualizar_estado');
    formData.append('id', id);
    formData.append('estado', estado);
    fetch('recordatorioss.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => { 
        if (data.success) {
            alert('✓ Estado actualizado');
            location.reload();
        }
    });
};

window.eliminarCita = function(id) {
    if (!confirm('¿Eliminar esta cita?')) return;
    const formData = new FormData();
    formData.append('action', 'eliminar');
    formData.append('id', id);
    fetch('recordatorioss.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => { 
        if (data.success) {
            alert('✓ Cita eliminada');
            location.reload();
        }
    });
};

window.verDetalleCita = function(id) {
    const cita = citas.find(c => c.id === id);
    if (!cita) return;
    
    const estadoBadge = {
        'pendiente': '<span style="background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:800;">Pendiente</span>',
        'confirmada': '<span style="background:#dbeafe;color:#1e40af;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:800;">Confirmada</span>',
        'completada': '<span style="background:#d1fae5;color:#065f46;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:800;">Completada</span>'
    };
    
    const detalles = `
        <div style="text-align:left;">
            <p style="margin-bottom:10px;"><strong><i class="fas fa-spa"></i> Servicio:</strong> ${cita.servicio}</p>
            <p style="margin-bottom:10px;"><strong><i class="fas fa-calendar"></i> Fecha:</strong> ${new Date(cita.fecha_cita + 'T00:00:00').toLocaleDateString('es-ES', {day: '2-digit', month: 'long', year: 'numeric'})}</p>
            <p style="margin-bottom:10px;"><strong><i class="fas fa-clock"></i> Hora:</strong> ${cita.hora_cita}</p>
            <p style="margin-bottom:10px;"><strong><i class="fas fa-user"></i> Cliente:</strong> ${cita.cliente_nombre || 'Sin asignar'}</p>
            ${cita.cliente_telefono ? `<p style="margin-bottom:10px;"><strong><i class="fas fa-phone"></i> Teléfono:</strong> ${cita.cliente_telefono}</p>` : ''}
            ${cita.cliente_email ? `<p style="margin-bottom:10px;"><strong><i class="fas fa-envelope"></i> Email:</strong> ${cita.cliente_email}</p>` : ''}
            ${cita.descripcion ? `<p style="margin-bottom:10px;"><strong><i class="fas fa-comment"></i> Nota:</strong> ${cita.descripcion}</p>` : ''}
            <p style="margin-bottom:0;"><strong><i class="fas fa-info-circle"></i> Estado:</strong> ${estadoBadge[cita.estado]}</p>
        </div>
    `;
    
    const modal = document.createElement('div');
    modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.6);display:flex;align-items:center;justify-content:center;z-index:9999;';
    modal.innerHTML = `
        <div style="background:white;padding:30px;border-radius:16px;max-width:500px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,0.3);">
            <h4 style="margin-bottom:20px;color:#1e293b;border-bottom:3px solid #3b82f6;padding-bottom:10px;">
                <i class="fas fa-info-circle"></i> Detalles de la Cita
            </h4>
            ${detalles}
            <button onclick="this.closest('[style*=fixed]').remove()" 
                    style="margin-top:20px;width:100%;padding:12px;background:#3b82f6;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:700;">
                <i class="fas fa-times"></i> Cerrar
            </button>
        </div>
    `;
    document.body.appendChild(modal);
    modal.addEventListener('click', (e) => { if (e.target === modal) modal.remove(); });
};

// ===== EVENTOS =====

document.addEventListener('click', function(e) {
    const panel = document.getElementById('notificationPanel');
    const bell = document.querySelector('.notification-bell');
    
    if (panel && bell && panel.classList.contains('active') && 
        !panel.contains(e.target) && !bell.contains(e.target)) {
        panel.classList.remove('active');
    }
});

const modalCita = document.getElementById('modalCita');
if (modalCita) {
    modalCita.addEventListener('hidden.bs.modal', function() {
        document.getElementById('formCita').reset();
        document.getElementById('modalTitulo').textContent = 'Nueva Cita';
        document.getElementById('citaId').value = '';
        document.getElementById('citaAction').value = 'agregar';
    });
}

// Inicialización
document.addEventListener('DOMContentLoaded', function() {
    window.renderizarCalendario();
    const hoy = new Date().toISOString().split('T')[0];
    const fechaInput = document.getElementById('citaFecha');
    if (fechaInput) fechaInput.setAttribute('min', hoy);
});

// Si los elementos ya existen, renderizar inmediatamente
if (document.getElementById('calendarGrid')) {
    window.renderizarCalendario();
}
</script>
</body>
</html>