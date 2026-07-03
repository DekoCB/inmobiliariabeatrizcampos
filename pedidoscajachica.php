<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// *** CONFIGURACIÓN DE ZONA HORARIA ***
date_default_timezone_set('America/Lima');

// ✅ FIX: VERIFICAR Y OBTENER NOMBRE DEL USUARIO
if (empty($_SESSION['nombre']) && !empty($_SESSION['usuario'])) {
    $conn_temp = new mysqli('localhost', 'u188616411_pedregal_leon', 'Pedr3gal', 'u188616411_pedregal');
    
    if ($conn_temp->connect_error == false) {
        $stmt_nombre = $conn_temp->prepare("SELECT nombre FROM usuarios WHERE usuario = ? LIMIT 1");
        $stmt_nombre->bind_param("s", $_SESSION['usuario']);
        $stmt_nombre->execute();
        $result_nombre = $stmt_nombre->get_result();
        
        if ($result_nombre->num_rows > 0) {
            $user_data = $result_nombre->fetch_assoc();
            $_SESSION['nombre'] = $user_data['nombre'];
        }
        
        $stmt_nombre->close();
        $conn_temp->close();
    }
}

// Configuración de la base de datos
$host = 'localhost';
$username = 'u188616411_cajachicaa';
$password = 'Piero2007-';
$database = 'u188616411_cajachicaa';

// Crear conexión principal
$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->query("SET time_zone = '-05:00'");

// ========== SEGUNDA CONEXIÓN PARA USUARIOS ==========
$conn_usuarios = new mysqli($host, 'u188616411_pedregal_leon', 'Pedr3gal', 'u188616411_pedregal');

if ($conn_usuarios->connect_error) {
    die("Error al conectar a base de usuarios: " . $conn_usuarios->connect_error);
}

$conn_usuarios->query("SET time_zone = '-05:00'");

// ========== CREAR TABLA DE PEDIDOS SI NO EXISTE ==========
$create_pedidos = "CREATE TABLE IF NOT EXISTS pedidos_caja_chica (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_solicitud DATE NOT NULL,
    solicitante VARCHAR(100) NOT NULL,
    monto_solicitado DECIMAL(10,2) NOT NULL,
    proyecto VARCHAR(100) NOT NULL,
    detalle TEXT NOT NULL,
    archivo VARCHAR(255),
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    fecha_respuesta TIMESTAMP NULL,
    respondido_por VARCHAR(100),
    comentario_respuesta TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_solicitante (solicitante),
    INDEX idx_estado (estado),
    INDEX idx_fecha (fecha_solicitud)
)";

$conn->query($create_pedidos);

// Crear tabla asignaciones_responsables si no existe
$create_asignaciones = "CREATE TABLE IF NOT EXISTS asignaciones_responsables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    responsable VARCHAR(100) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    proyecto VARCHAR(100) NOT NULL,
    detalle TEXT NOT NULL,
    estado ENUM('activo', 'cerrado') DEFAULT 'activo',
    monto_gastado DECIMAL(10,2) DEFAULT 0.00,
    saldo_pendiente DECIMAL(10,2) NOT NULL,
    archivo VARCHAR(255) DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_responsable (responsable),
    INDEX idx_estado (estado),
    INDEX idx_fecha (fecha)
)";

$conn->query($create_asignaciones);

// Crear directorio para archivos si no existe
if (!file_exists('uploads/pedidos')) {
    mkdir('uploads/pedidos', 0777, true);
}

// ========== MANEJAR PETICIONES AJAX ==========
if (isset($_GET['ajax']) && $_GET['ajax'] == 'detalle') {
    $pedido_id = intval($_GET['id'] ?? 0);
    
    if ($pedido_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM pedidos_caja_chica WHERE id = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $pedido = $stmt->get_result()->fetch_assoc();
        
        if ($pedido):
?>
        <div class="info-row">
            <span class="info-label">ID Pedido:</span>
            <span class="info-value">#<?php echo $pedido['id']; ?></span>
        </div>
        
        <div class="info-row">
            <span class="info-label">Fecha Solicitud:</span>
            <span class="info-value"><?php echo date('d/m/Y', strtotime($pedido['fecha_solicitud'])); ?></span>
        </div>
        
        <div class="info-row">
            <span class="info-label">Solicitante:</span>
            <span class="info-value"><?php echo htmlspecialchars($pedido['solicitante']); ?></span>
        </div>
        
        <div class="info-row">
            <span class="info-label">Monto Solicitado:</span>
            <span class="info-value" style="font-weight: 700; color: #E91E8C; font-size: 1.2em;">
                S/. <?php echo number_format($pedido['monto_solicitado'], 2); ?>
            </span>
        </div>
        
        <div class="info-row">
            <span class="info-label">Proyecto:</span>
            <span class="info-value"><?php echo htmlspecialchars($pedido['proyecto']); ?></span>
        </div>
        
        <div class="info-row">
            <span class="info-label">Estado:</span>
            <span class="info-value">
                <span class="badge badge-<?php echo $pedido['estado']; ?>">
                    <?php 
                    echo $pedido['estado'] == 'pendiente' ? '⏳ Pendiente' : 
                         ($pedido['estado'] == 'aprobado' ? '✅ Aprobado' : '❌ Rechazado'); 
                    ?>
                </span>
            </span>
        </div>
        
        <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #e2e8f0;">
            <h3 style="margin-bottom: 12px; color: #334155;">Detalle:</h3>
            <p style="line-height: 1.6; color: #475569;">
                <?php echo nl2br(htmlspecialchars($pedido['detalle'])); ?>
            </p>
        </div>
        
        <?php if ($pedido['archivo']): ?>
        <div style="margin-top: 20px;">
            <a href="uploads/pedidos/<?php echo htmlspecialchars($pedido['archivo']); ?>" 
               class="archivo-link" target="_blank">
                📎 Ver Archivo Adjunto
            </a>
        </div>
        
        <?php endif; ?>
        
        <?php if ($pedido['estado'] != 'pendiente'): ?>
        <div style="margin-top: 24px; padding: 16px; background: <?php echo $pedido['estado'] == 'aprobado' ? '#d1fae5' : '#fee2e2'; ?>; border-radius: 12px;">
            <h3 style="margin-bottom: 8px; color: <?php echo $pedido['estado'] == 'aprobado' ? '#065f46' : '#991b1b'; ?>;">
                <?php echo $pedido['estado'] == 'aprobado' ? '✅ Respuesta de Aprobación' : '❌ Motivo de Rechazo'; ?>
            </h3>
            <p><strong>Respondido por:</strong> <?php echo htmlspecialchars($pedido['respondido_por']); ?></p>
            <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_respuesta'])); ?></p>
            <?php if ($pedido['comentario_respuesta']): ?>
            <p style="margin-top: 12px;">
                <strong>Comentario:</strong><br>
                <?php echo nl2br(htmlspecialchars($pedido['comentario_respuesta'])); ?>
            </p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
                <?php if (!empty($pedido['archivos_respuesta'])): ?>
            <?php 
            $archivos_admin = json_decode($pedido['archivos_respuesta'], true);
            if ($archivos_admin && count($archivos_admin) > 0):
            ?>
            <div style="margin-top: 16px; padding: 16px; background: #e0f2fe; border-radius: 12px; border-left: 4px solid #E91E8C;">
                <h4 style="margin-bottom: 12px; color: #0369a1; font-size: 1.1em;">
                    📎 Archivos Adjuntos del Administrador
                </h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <?php foreach ($archivos_admin as $archivo): ?>
                        <a href="uploads/<?php echo htmlspecialchars($archivo); ?>" 
                           class="archivo-link" target="_blank" style="display: inline-block;">
                            📄 <?php echo htmlspecialchars(substr($archivo, strpos($archivo, '_', strpos($archivo, '_') + 1) + 1)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
<?php
        else:
            echo "<p style='text-align: center; padding: 20px; color: #ef4444;'>Pedido no encontrado</p>";
        endif;
    } else {
        echo "<p style='text-align: center; padding: 20px; color: #ef4444;'>ID inválido</p>";
    }
    
    $conn_usuarios->close();
    $conn->close();
    exit();
}

// ========== OBTENER INFORMACIÓN DEL USUARIO LOGUEADO ==========
$usuario_logueado = $_SESSION['nombre'] ?? '';

// ✅ FIX: Si no hay nombre en sesión, buscar en la BD
if (empty($usuario_logueado) && !empty($_SESSION['usuario'])) {
    $stmt_nombre = $conn_usuarios->prepare("SELECT nombre FROM usuarios WHERE usuario = ? LIMIT 1");
    $stmt_nombre->bind_param("s", $_SESSION['usuario']);
    $stmt_nombre->execute();
    $result_nombre = $stmt_nombre->get_result();
    
    if ($result_nombre->num_rows > 0) {
        $user_data = $result_nombre->fetch_assoc();
        $usuario_logueado = $user_data['nombre'];
        $_SESSION['nombre'] = $usuario_logueado; // Guardar en sesión
    }
    $stmt_nombre->close();
}

$rol_usuario = $_SESSION['rol'] ?? '';

// Variable para mensajes
$mensaje = '';
$tipo_mensaje = 'success';

// ========== PROCESAR FORMULARIOS ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
case 'crear_pedido':
    $fecha = $_POST['fecha_solicitud'];
    $monto = floatval($_POST['monto']);
    $proyecto = $_POST['proyecto'];
    $detalle = $_POST['detalle'];
    $archivo = '';
    
    // *** VALIDACIÓN DE MONTO MÁXIMO ***
if ($monto > 500) {
    header("Location: " . $_SERVER['PHP_SELF'] . "?error=monto_excedido");
    exit();
}
    
    if ($monto <= 0) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=monto_invalido");
        exit();
    }
    
    // Manejar subida de archivo
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        $nombre_archivo = time() . '_' . $_FILES['archivo']['name'];
        $ruta_archivo = 'uploads/pedidos/' . $nombre_archivo;
        
        if (move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_archivo)) {
            $archivo = $nombre_archivo;
        }
    }
    
// ✅ OBTENER NOMBRE CORRECTO DEL USUARIO
    $solicitante = '';
    
    if (!empty($_SESSION['nombre'])) {
        $solicitante = $_SESSION['nombre'];
    }
    elseif (!empty($_SESSION['usuario'])) {
        $stmt_get_nombre = $conn_usuarios->prepare("SELECT nombre FROM usuarios WHERE usuario = ? LIMIT 1");
        $stmt_get_nombre->bind_param("s", $_SESSION['usuario']);
        $stmt_get_nombre->execute();
        $result_get_nombre = $stmt_get_nombre->get_result();
        
        if ($result_get_nombre->num_rows > 0) {
            $user_temp = $result_get_nombre->fetch_assoc();
            $solicitante = $user_temp['nombre'];
            $_SESSION['nombre'] = $solicitante;
        }
        $stmt_get_nombre->close();
    }
    
    if (empty($solicitante)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=usuario_invalido");
        exit();
    }
    
    $stmt = $conn->prepare("INSERT INTO pedidos_caja_chica (fecha_solicitud, solicitante, monto_solicitado, proyecto, detalle, archivo) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsss", $fecha, $solicitante, $monto, $proyecto, $detalle, $archivo);
    
    if ($stmt->execute()) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=pedido_creado");
        exit();
    } else {
        error_log("ERROR AL CREAR PEDIDO: " . $stmt->error);
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_crear");
        exit();
    }
    break;
           case 'aprobar_pedido':
    if (in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])) {
        $pedido_id = intval($_POST['pedido_id']);
        $comentario = $_POST['comentario_aprobacion'] ?? '';
        
        $archivos_subidos = [];
        if (isset($_FILES['archivos_aprobacion']) && !empty($_FILES['archivos_aprobacion']['name'][0])) {
            $total_archivos = count($_FILES['archivos_aprobacion']['name']);
            
            for ($i = 0; $i < $total_archivos; $i++) {
                if ($_FILES['archivos_aprobacion']['error'][$i] == 0) {
                    $nombre_archivo = time() . '_' . $i . '_' . $_FILES['archivos_aprobacion']['name'][$i];
                    $ruta_archivo = 'uploads/' . $nombre_archivo;
                    
                    if (move_uploaded_file($_FILES['archivos_aprobacion']['tmp_name'][$i], $ruta_archivo)) {
                        $archivos_subidos[] = $nombre_archivo;
                    }
                }
            }
        }
        
        $stmt = $conn->prepare("SELECT * FROM pedidos_caja_chica WHERE id = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $pedido = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($pedido) {
            $conn->begin_transaction();
            
            try {
                $archivos_json = !empty($archivos_subidos) ? json_encode($archivos_subidos) : NULL;
                
                $stmt = $conn->prepare("UPDATE pedidos_caja_chica SET estado = 'aprobado', fecha_respuesta = NOW(), respondido_por = ?, comentario_respuesta = ?, archivos_respuesta = ? WHERE id = ?");
                $stmt->bind_param("sssi", $usuario_logueado, $comentario, $archivos_json, $pedido_id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error al actualizar pedido: " . $stmt->error);
                }
                $stmt->close();
                
                $responsable = strtolower(trim($pedido['solicitante']));
                
                $stmt_usuario = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
                $stmt_usuario->bind_param("s", $responsable);
                $stmt_usuario->execute();
                $result_usuario = $stmt_usuario->get_result();
                
                if ($result_usuario->num_rows > 0) {
                    $usuario_data = $result_usuario->fetch_assoc();
                    $rol_solicitante = strtolower(trim($usuario_data['rol']));
                    
                    if (in_array($rol_solicitante, ['asesor', 'marketing'])) {
                        $tipo_caja = 'chica';
                    } elseif ($rol_solicitante === 'administrativo') {
                        $tipo_caja = 'chica';
                    } else {
                        $tipo_caja = 'chica';
                    }
                    
                } else {
                    $tipo_caja = 'chica';
                    $rol_solicitante = 'desconocido';
                }
                $stmt_usuario->close();
                
                $tipo_comprobante = NULL;
                $serie_comprobante = NULL;
                $numero_comprobante = NULL;
                $ruc_proveedor = NULL;
                $razon_social = NULL;
                $tipo_compra = NULL;
                $detalles_proveedor = NULL;
                $motivo_viaje = NULL;
                $destino_viaje = NULL;
                
                $stmt_mov = $conn->prepare("INSERT INTO movimientos (
                    fecha, monto, responsable, proyecto, detalle, archivo, tipo_caja,
                    tipo_comprobante, serie_comprobante, numero_comprobante, 
                    ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
                    motivo_viaje, destino_viaje
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt_mov->bind_param("sdssssssssssssss",
                    $pedido['fecha_solicitud'],
                    $pedido['monto_solicitado'],
                    $responsable,
                    $pedido['proyecto'],
                    $pedido['detalle'],
                    $pedido['archivo'],
                    $tipo_caja,
                    $tipo_comprobante,
                    $serie_comprobante,
                    $numero_comprobante,
                    $ruc_proveedor,
                    $razon_social,
                    $tipo_compra,
                    $detalles_proveedor,
                    $motivo_viaje,
                    $destino_viaje
                );
                
                if (!$stmt_mov->execute()) {
                    throw new Exception("Error al registrar movimiento: " . $stmt_mov->error);
                }
                $stmt_mov->close();
                
                $roles_sin_asignacion = ['administrativo', 'administracion'];
                
                if (!in_array($rol_solicitante, $roles_sin_asignacion)) {
                    $stmt_check = $conn->prepare("
                        SELECT id, monto, saldo_pendiente 
                        FROM asignaciones_responsables 
                        WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
                        AND estado = 'activo' 
                        ORDER BY fecha DESC 
                        LIMIT 1
                    ");
                    $stmt_check->bind_param("s", $responsable);
                    $stmt_check->execute();
                    $result_check = $stmt_check->get_result();
                    
                    if ($asignacion_existente = $result_check->fetch_assoc()) {
                        $nuevo_monto = floatval($asignacion_existente['monto']) + floatval($pedido['monto_solicitado']);
                        $nuevo_saldo = floatval($asignacion_existente['saldo_pendiente']) + floatval($pedido['monto_solicitado']);
                        
                        $stmt_update = $conn->prepare("
                            UPDATE asignaciones_responsables 
                            SET monto = ?, 
                                saldo_pendiente = ? 
                            WHERE id = ?
                        ");
                        $stmt_update->bind_param("ddi", $nuevo_monto, $nuevo_saldo, $asignacion_existente['id']);
                        
                        if (!$stmt_update->execute()) {
                            throw new Exception("Error al actualizar asignación: " . $stmt_update->error);
                        }
                        $stmt_update->close();
                        
                    } else {
                        $stmt_asig = $conn->prepare("
                            INSERT INTO asignaciones_responsables 
                            (fecha, responsable, monto, proyecto, detalle, estado, monto_gastado, saldo_pendiente, archivo) 
                            VALUES (?, ?, ?, ?, ?, 'activo', 0, ?, ?)
                        ");
                        
                        $stmt_asig->bind_param("ssdssds", 
                            $pedido['fecha_solicitud'], 
                            $responsable, 
                            $pedido['monto_solicitado'], 
                            $pedido['proyecto'], 
                            $pedido['detalle'], 
                            $pedido['monto_solicitado'], 
                            $pedido['archivo']
                        );
                        
                        if (!$stmt_asig->execute()) {
                            throw new Exception("Error al crear asignación: " . $stmt_asig->error);
                        }
                        $stmt_asig->close();
                    }
                    
                    $stmt_check->close();
                }

                $check_ajuste = $conn->query("SELECT COUNT(*) as total FROM presupuesto WHERE monto < 0");
                $resultado_check = $check_ajuste->fetch_assoc();

                if ($resultado_check['total'] == 0) {
                    $pedidos_aprobados = $conn->query("
                        SELECT id, monto_solicitado, fecha_respuesta 
                        FROM pedidos_caja_chica 
                        WHERE estado = 'aprobado' 
                        AND fecha_respuesta >= '2024-12-01 00:00:00'
                        AND id != $pedido_id
                    ");
                    
                    if ($pedidos_aprobados && $pedidos_aprobados->num_rows > 0) {
                        while ($pedido_anterior = $pedidos_aprobados->fetch_assoc()) {
                            $monto_descuento = -$pedido_anterior['monto_solicitado'];
                            $stmt_retro = $conn->prepare("INSERT INTO presupuesto (monto, fecha_creacion) VALUES (?, ?)");
                            $stmt_retro->bind_param("ds", $monto_descuento, $pedido_anterior['fecha_respuesta']);
                            $stmt_retro->execute();
                            $stmt_retro->close();
                        }
                    }
                }

                $monto_negativo = -$pedido['monto_solicitado'];
                $stmt_presupuesto = $conn->prepare("INSERT INTO presupuesto (monto) VALUES (?)");
                $stmt_presupuesto->bind_param("d", $monto_negativo);

                if (!$stmt_presupuesto->execute()) {
                    throw new Exception("Error al descontar del presupuesto: " . $stmt_presupuesto->error);
                }
                $stmt_presupuesto->close();

                $conn->commit();
                
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=pedido_aprobado");
                exit();
                
            } catch (Exception $e) {
                $conn->rollback();
                header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_aprobar");
                exit();
            }
        } else {
            header("Location: " . $_SERVER['PHP_SELF'] . "?error=pedido_no_encontrado");
            exit();
        }
    } else {
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=sin_permisos");
        exit();
    }
    break;
                
            case 'rechazar_pedido':
if (in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño'])) {
                    $pedido_id = intval($_POST['pedido_id']);
                    $comentario = $_POST['comentario_rechazo'];
                    
                    $stmt = $conn->prepare("UPDATE pedidos_caja_chica SET estado = 'rechazado', fecha_respuesta = NOW(), respondido_por = ?, comentario_respuesta = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $usuario_logueado, $comentario, $pedido_id);
                    
                    if ($stmt->execute()) {
                        header("Location: " . $_SERVER['PHP_SELF'] . "?success=pedido_rechazado");
                        exit();
                    } else {
                        header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_rechazar");
                        exit();
                    }
                }
                break;
        }
    }
}

// Manejar mensajes
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'pedido_creado':
            $mensaje = "Pedido creado correctamente. Espera la aprobación del administrador.";
            $tipo_mensaje = 'success';
            break;
        case 'pedido_aprobado':
            $mensaje = "Pedido aprobado y monto asignado correctamente";
            $tipo_mensaje = 'success';
            break;
        case 'pedido_rechazado':
            $mensaje = "Pedido rechazado";
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'error_crear':
            $mensaje = "Error al crear el pedido";
            $tipo_mensaje = 'error';
            break;
        case 'error_aprobar':
            $mensaje = "Error al aprobar el pedido";
            $tipo_mensaje = 'error';
            break;
        case 'error_rechazar':
            $mensaje = "Error al rechazar el pedido";
            $tipo_mensaje = 'error';
            break;
       case 'monto_excedido':
    $mensaje = "⚠️ El monto solicitado no puede exceder los S/. 500.00";
    $tipo_mensaje = 'error';
    break;
        case 'monto_invalido':
            $mensaje = "⚠️ El monto debe ser mayor a S/. 0.00";
            $tipo_mensaje = 'error';
            break;
    }
}

// ========== OBTENER PEDIDOS ==========
if (in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño'])) {
    $query_pedidos = "
        SELECT * FROM pedidos_caja_chica 
        ORDER BY 
            CASE estado 
                WHEN 'pendiente' THEN 1 
                WHEN 'aprobado' THEN 2 
                WHEN 'rechazado' THEN 3 
            END,
            fecha_creacion DESC
    ";
    $pedidos = $conn->query($query_pedidos);
} else {
    $stmt = $conn->prepare("
        SELECT * FROM pedidos_caja_chica 
        WHERE LOWER(solicitante) = LOWER(?)
        ORDER BY 
            CASE estado 
                WHEN 'pendiente' THEN 1 
                WHEN 'aprobado' THEN 2 
                WHEN 'rechazado' THEN 3 
            END,
            fecha_creacion DESC
    ");
    $stmt->bind_param("s", $usuario_logueado);
    $stmt->execute();
    $pedidos = $stmt->get_result();
}

// Estadísticas
$stmt_stats = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
        SUM(CASE WHEN estado = 'aprobado' THEN 1 ELSE 0 END) as aprobados,
        SUM(CASE WHEN estado = 'rechazado' THEN 1 ELSE 0 END) as rechazados,
        SUM(CASE WHEN estado = 'aprobado' THEN monto_solicitado ELSE 0 END) as monto_aprobado
    FROM pedidos_caja_chica
" . (in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño']) ? "" : "WHERE LOWER(solicitante) = LOWER(?)") . "
");

if (!in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño'])) {
    $stmt_stats->bind_param("s", $usuario_logueado);
}

$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos Caja Chica - Inmobiliaria Beatriz Campos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bc-bg: #160238;
    --bc-header: #7B2D8B;
    --bc-grad: linear-gradient(135deg, #4A1A57 0%, #7B2D8B 50%, #E91E8C 100%);
    --bc-green: #10b981;
    --bc-green-hover: #059669;
    --bc-red: #ef4444;
    --bc-red-hover: #dc2626;
    --bc-purple: #4A1A57;
    --bc-purple-hover: #3D1054;
    --bc-pink: #C2185B;
    --bc-pink-hover: #880E4F;
    --bc-table-header: #3D1054;
    --bc-row-alt: #f9f5ff;
    --bc-row-hover: #ede8fa;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Inter','Segoe UI',sans-serif;
    background: var(--bc-bg);
    padding: 15px;
    color: #1e293b;
    line-height: 1.5;
}
.container {
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* HEADER */
.cc-header-wrap {
    background: var(--bc-header);
    border-radius: 10px;
    padding: 10px 16px;
    display: flex;
    align-items: center;
    gap: 10px;
    box-shadow: 0 3px 14px rgba(123,45,139,.30);
}
.cc-logo { height: 34px; border-radius:6px; }
.cc-title-area { display:flex; flex-direction:column; }
.cc-header-wrap h1 { color:#fff; font-size:.98rem; font-weight:700; margin:0; display:flex; align-items:center; }
.cc-sub { color:rgba(255,255,255,.85); font-size:.72rem; margin:1px 0 0; }
.cc-user-area { margin-left:auto; display:flex; gap:8px; align-items:center; }
.cc-user-badge { color:#fff; font-size:.78rem; display:flex; align-items:center; gap:5px; background:rgba(255,255,255,.15); padding:4px 10px; border-radius:20px; }
.cc-back-btn { color:#fff; font-size:.78rem; text-decoration:none; display:flex; align-items:center; gap:5px; background:rgba(255,255,255,.15); padding:4px 10px; border-radius:20px; }
.cc-back-btn:hover { background:rgba(255,255,255,.28); }

/* BARRA DE ESTADÍSTICAS — compacta */
.cc-stats-bar {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 8px;
}
@media (max-width: 767px){ .cc-stats-bar{ grid-template-columns: repeat(2,1fr); } }
.cc-stat-item {
    background: #fff;
    border: 1px solid rgba(123,45,139,.14);
    border-top: 3px solid var(--bc-header);
    border-radius: 8px;
    padding: 10px 12px;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.cc-stat-item:nth-child(2){ border-top-color:#f59e0b; }
.cc-stat-item:nth-child(3){ border-top-color:var(--bc-green); }
.cc-stat-item:nth-child(4){ border-top-color:var(--bc-red); }
.cc-stat-item:nth-child(5){ border-top-color:var(--bc-green); }
.cc-stat-label {
    font-size: .68rem;
    text-transform: uppercase;
    color: #64748b;
    font-weight: 700;
    letter-spacing: .03em;
    display:flex; align-items:center; gap:5px;
}
.cc-stat-num {
    font-size: 1.35rem;
    font-weight: 800;
    color: var(--bc-header);
    line-height: 1.15;
}

/* TARJETAS DE CONTENIDO */
.main-content { display:flex; flex-direction:column; gap:12px; }
.mensaje { padding:10px 14px; border-radius:8px; font-weight:600; font-size:.82rem; border-left:4px solid; }
.mensaje.success { background:rgba(16,185,129,.10); color:#065f46; border-left-color:#10b981; }
.mensaje.error { background:rgba(239,68,68,.09); color:#7f1d1d; border-left-color:#ef4444; }

.form-card {
    background: #fff;
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 4px 24px rgba(0,0,0,.20);
}
.form-card h3 { font-size:.92rem; color:var(--bc-purple); margin-bottom:12px; font-weight:700; }

.form-grid { display:grid; grid-template-columns: repeat(2, 1fr); gap: 10px 14px; }
.form-grid .full { grid-column: 1 / -1; }
@media (max-width:600px){ .form-grid{ grid-template-columns:1fr; } }

.form-group { margin-bottom: 0; }
.form-group label { display:block; margin-bottom:4px; font-weight:600; color:#4A1A57; font-size:.75rem; }
.form-group input, .form-group textarea, .form-group select {
    width:100%; padding:7px 10px; border:1.5px solid rgba(123,45,139,.20); border-radius:7px;
    font-size:.82rem; font-family:inherit; background:#fff; color:#1e293b;
}
.form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    outline:none; border-color:#7B2D8B;
}
.form-group textarea { resize:vertical; min-height:60px; }

.btn {
    background: var(--bc-green); color:#fff; border:none; border-radius:7px; cursor:pointer;
    font-size:.82rem; font-weight:700; padding:8px 18px; font-family:inherit;
    display:inline-flex; align-items:center; justify-content:center; gap:6px;
}
.btn:hover { background: var(--bc-green-hover); }
.btn-full { width:100%; margin-top:6px; }
.btn-success { background:var(--bc-green); }
.btn-success:hover { background:var(--bc-green-hover); }
.btn-danger { background:var(--bc-red); }
.btn-danger:hover { background:var(--bc-red-hover); }
.btn-small { padding:5px 10px; font-size:.72rem; }

/* SECTION TITLE */
.section-title {
    color:#fff; font-size:.9rem; font-weight:700; display:flex; align-items:center; gap:8px;
    margin: 2px 0 0;
}

/* TABLA */
.pedidos-table-wrap {
    background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 4px 24px rgba(0,0,0,.20);
}
.pedidos-table { width:100%; border-collapse:collapse; }
.pedidos-table th {
    background: var(--bc-table-header); color:#fff; text-transform:uppercase; font-size:.68rem;
    padding:9px 12px; text-align:left; font-weight:700; letter-spacing:.03em;
}
.pedidos-table td { padding:9px 12px; font-size:.80rem; border-left:3px solid transparent; }
.pedidos-table tbody tr:nth-child(odd){ background:#fff; }
.pedidos-table tbody tr:nth-child(even){ background:var(--bc-row-alt); }
.pedidos-table tbody tr:hover td { background:var(--bc-row-hover); border-left-color:#7B2D8B; }

.badge { border-radius:50rem; padding:3px 10px; font-size:.68rem; font-weight:700; color:#fff; display:inline-block; }
.badge-pendiente { background:#f59e0b; }
.badge-aprobado { background:#10b981; }
.badge-rechazado { background:#ef4444; }

.actions-cell { display:flex; gap:6px; flex-wrap:wrap; }

/* MODAL */
.modal {
    display:none; position:fixed; z-index:1000; inset:0; background:rgba(0,0,0,.6); overflow-y:auto;
}
.modal-content {
    background:#fff; margin:5% auto; padding:22px; border-radius:16px; width:90%; max-width:520px;
    max-height:85vh; overflow-y:auto; box-shadow:0 25px 50px rgba(0,0,0,.2);
}
.modal-header { margin-bottom:14px; border-bottom:2px solid #e2e8f0; padding-bottom:10px; display:flex; justify-content:space-between; align-items:center; }
.modal-header h2 { color:var(--bc-purple); font-size:1.05rem; }
.close { color:#94a3b8; font-size:26px; font-weight:bold; cursor:pointer; line-height:1; }
.close:hover { color:#334155; }
.info-row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f1f5f9; font-size:.82rem; }
.info-label { font-weight:600; color:#475569; }
.info-value { color:#1e293b; }
.archivo-link {
    display:inline-flex; align-items:center; gap:6px; background:var(--bc-pink); color:#fff;
    padding:6px 12px; border-radius:8px; text-decoration:none; font-size:.78rem; font-weight:600;
}
</style>
</head>
<body>
    <div class="container">

        <div class="cc-header-wrap">
            <a href="loginguindales.php" style="display:flex;align-items:center;flex-shrink:0;">
                <img src="beatriz.png" class="cc-logo" alt="Beatriz Campos">
            </a>
            <div class="cc-title-area">
                <h1><i class="fas fa-cash-register" style="font-size:.9em;margin-right:.35rem;"></i>Inmobiliaria Beatriz Campos</h1>
                <p class="cc-sub">Pedidos de Caja Chica</p>
            </div>
            <div class="cc-user-area">
                <span class="cc-user-badge"><i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario_logueado ?: ($_SESSION['usuario'] ?? '')); ?></span>
            </div>
        </div>

        <div class="cc-stats-bar">
            <div class="cc-stat-item">
                <span class="cc-stat-label"><i class="fas fa-list"></i> Total</span>
                <span class="cc-stat-num"><?php echo $stats['total'] ?? 0; ?></span>
            </div>
            <div class="cc-stat-item">
                <span class="cc-stat-label" style="color:#f59e0b;"><i class="fas fa-clock"></i> Pendientes</span>
                <span class="cc-stat-num" style="color:#f59e0b;"><?php echo $stats['pendientes'] ?? 0; ?></span>
            </div>
            <div class="cc-stat-item">
                <span class="cc-stat-label" style="color:#10b981;"><i class="fas fa-check-circle"></i> Aprobados</span>
                <span class="cc-stat-num" style="color:#10b981;"><?php echo $stats['aprobados'] ?? 0; ?></span>
            </div>
            <div class="cc-stat-item">
                <span class="cc-stat-label" style="color:#ef4444;"><i class="fas fa-times-circle"></i> Rechazados</span>
                <span class="cc-stat-num" style="color:#ef4444;"><?php echo $stats['rechazados'] ?? 0; ?></span>
            </div>
            <div class="cc-stat-item">
                <span class="cc-stat-label" style="color:#10b981;"><i class="fas fa-wallet"></i> Monto Aprobado</span>
                <span class="cc-stat-num" style="color:#10b981;">S/. <?php echo number_format($stats['monto_aprobado'] ?? 0, 2); ?></span>
            </div>
        </div>

        <div class="main-content">
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>"><?php echo $mensaje; ?></div>
            <?php endif; ?>

            <div class="form-card">
                <h3>🆕 Crear Nuevo Pedido</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="crear_pedido">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fecha_solicitud">Fecha de Solicitud</label>
                            <input type="date" name="fecha_solicitud" id="fecha_solicitud" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="monto">Monto Solicitado (S/.) — Máx. S/. 500.00</label>
                            <input type="number" step="0.01" name="monto" id="monto" min="0.01" max="500" required>
                        </div>
                        <div class="form-group">
                            <label for="proyecto">Proyecto</label>
                            <input type="text" name="proyecto" id="proyecto" required>
                        </div>
                        <div class="form-group">
                            <label for="archivo">Archivo Adjunto (Opcional)</label>
                            <input type="file" name="archivo" id="archivo" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        </div>
                        <div class="form-group full">
                            <label for="detalle">Detalle / Justificación</label>
                            <textarea name="detalle" id="detalle" rows="3" required placeholder="Describe el motivo del pedido..."></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-full">Enviar Pedido</button>
                </form>
            </div>

            <h2 class="section-title">📊 <?php echo in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño']) ? 'Todos los Pedidos' : 'Mis Pedidos'; ?></h2>

            <div class="pedidos-table-wrap">
                <div style="overflow-x:auto;">
                <table class="pedidos-table">
                    <thead>
                        <tr>
                            <th>Fecha</th><th>Solicitante</th><th>Monto</th><th>Proyecto</th><th>Estado</th><th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pedidos && $pedidos->num_rows > 0): ?>
                            <?php while($pedido = $pedidos->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($pedido['fecha_solicitud'])); ?></td>
                                    <td><?php echo htmlspecialchars($pedido['solicitante']); ?></td>
                                    <td style="font-weight:700;color:#E91E8C;">S/. <?php echo number_format($pedido['monto_solicitado'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($pedido['proyecto']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $pedido['estado']; ?>">
                                            <?php echo $pedido['estado'] == 'pendiente' ? '⏳ Pendiente' : ($pedido['estado'] == 'aprobado' ? '✅ Aprobado' : '❌ Rechazado'); ?>
                                        </span>
                                    </td>
                                    <td class="actions-cell">
                                        <button class="btn btn-small" onclick="verDetalle(<?php echo $pedido['id']; ?>)">👁️ Ver</button>
                                        <?php if (in_array($rol_usuario, ['administracion', 'administrativo', 'gerencia', 'dueño']) && $pedido['estado'] == 'pendiente'): ?>
                                            <button class="btn btn-small btn-success" onclick="aprobarPedido(<?php echo $pedido['id']; ?>)">✅ Aprobar</button>
                                            <button class="btn btn-small btn-danger" onclick="rechazarPedido(<?php echo $pedido['id']; ?>)">❌ Rechazar</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center;padding:30px;color:#64748b;font-size:.85rem;">
                                    No hay pedidos registrados. Crea tu primer pedido usando el formulario de arriba.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>

    <div id="modalDetalle" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2>📄 Detalle del Pedido</h2><span class="close" onclick="cerrarModal('modalDetalle')">&times;</span></div>
            <div id="contenido-detalle"></div>
        </div>
    </div>

    <div id="modalAprobar" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2>✅ Aprobar Pedido</h2><span class="close" onclick="cerrarModal('modalAprobar')">&times;</span></div>
            <form method="POST" id="form-aprobar">
                <input type="hidden" name="accion" value="aprobar_pedido">
                <input type="hidden" name="pedido_id" id="aprobar_pedido_id">
                <div class="form-group">
                    <label for="comentario_aprobacion">Comentario (Opcional)</label>
                    <textarea name="comentario_aprobacion" id="comentario_aprobacion" rows="3" placeholder="Agregar comentarios..."></textarea>
                </div>
                <button type="submit" class="btn btn-success btn-full">Aprobar y Asignar Monto</button>
            </form>
        </div>
    </div>

    <div id="modalRechazar" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h2>❌ Rechazar Pedido</h2><span class="close" onclick="cerrarModal('modalRechazar')">&times;</span></div>
            <form method="POST" id="form-rechazar">
                <input type="hidden" name="accion" value="rechazar_pedido">
                <input type="hidden" name="pedido_id" id="rechazar_pedido_id">
                <div class="form-group">
                    <label for="comentario_rechazo">Motivo del Rechazo *</label>
                    <textarea name="comentario_rechazo" id="comentario_rechazo" rows="3" required placeholder="Explica el motivo del rechazo..."></textarea>
                </div>
                <button type="submit" class="btn btn-danger btn-full">Rechazar Pedido</button>
            </form>
        </div>
    </div>

    <script>
        function verDetalle(id) {
            fetch('?ajax=detalle&id=' + id).then(r=>r.text()).then(html=>{
                document.getElementById('contenido-detalle').innerHTML = html;
                document.getElementById('modalDetalle').style.display = 'block';
            }).catch(()=>alert('Error al cargar detalles'));
        }
        function aprobarPedido(id){ document.getElementById('aprobar_pedido_id').value=id; document.getElementById('modalAprobar').style.display='block'; }
        function rechazarPedido(id){ document.getElementById('rechazar_pedido_id').value=id; document.getElementById('modalRechazar').style.display='block'; }
        function cerrarModal(id){ document.getElementById(id).style.display='none'; }
        window.onclick = function(e){ if (e.target.classList.contains('modal')) e.target.style.display='none'; }
    </script>
</body>
</html>

<?php
$conn_usuarios->close();
$conn->close();
?>