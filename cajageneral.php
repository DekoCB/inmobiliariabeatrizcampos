<?php
session_start();
require_once 'verificar_permisos.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

$usuario_actual = $_SESSION['usuario'];
// REEMPLAZAR CON:
$rol_usuario = $_SESSION['rol'] ?? '';

if (!in_array($rol_usuario, ['admin', 'gerencia'])) {
    die("Acceso denegado. Solo administradores y gerencia pueden acceder a Caja General.");
}

$es_admin = ($rol_usuario === 'admin');

// Activar reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

// CONEXIÓN A BASE DE DATOS DE CAJA GENERAL
$host = 'localhost';
$username = 'u188616411_cajachicaa';
$password = 'Piero2007-';
$database = 'u188616411_cajachicaa';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// CREAR TABLA DE CAJA GENERAL SI NO EXISTE
$sql_create_table = "CREATE TABLE IF NOT EXISTS caja_general (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    tipo ENUM('Ingreso', 'Egreso') NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    concepto TEXT NOT NULL,
    requerimiento_id INT NULL,
    saldo_anterior DECIMAL(10,2) NOT NULL,
    saldo_nuevo DECIMAL(10,2) NOT NULL,
    usuario VARCHAR(50) NOT NULL,
    voucher_nombre VARCHAR(255) NULL,
    voucher_ruta TEXT NULL,
    INDEX idx_fecha (fecha),
    INDEX idx_tipo (tipo)
)";

if (!$conn->query($sql_create_table)) {
    error_log("Error al crear tabla caja_general: " . $conn->error);
}

// Agregar columnas de voucher si no existen (para tablas ya creadas)
$conn->query("ALTER TABLE caja_general ADD COLUMN IF NOT EXISTS voucher_nombre VARCHAR(255) NULL");
$conn->query("ALTER TABLE caja_general ADD COLUMN IF NOT EXISTS voucher_ruta TEXT NULL");
$conn->query("ALTER TABLE caja_general ADD COLUMN IF NOT EXISTS proyecto VARCHAR(100) NULL");

// Directorio para vouchers de retiros
$voucher_dir = 'uploads/vouchers_caja/';
if (!file_exists($voucher_dir)) mkdir($voucher_dir, 0755, true);

// Función para ajustar hora del servidor
function horaLima($timestamp) {
    if (empty($timestamp) || $timestamp == '0000-00-00 00:00:00') {
        return "Sin fecha";
    }
    
    try {
        $fecha_utc = new DateTime($timestamp, new DateTimeZone('UTC'));
        $fecha_lima = $fecha_utc->setTimezone(new DateTimeZone('America/Lima'));
        return $fecha_lima->format('d/m/Y H:i');
    } catch (Exception $e) {
        $timestamp_unix = strtotime($timestamp);
        $timestamp_lima = $timestamp_unix - 25200;
        return date('d/m/Y H:i', $timestamp_lima);
    }
}

// FUNCIÓN PARA OBTENER SALDO ACTUAL
function obtenerSaldoActual($conn) {
    $sql = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return floatval($row['saldo_nuevo']);
    }
    
    return 0.00;
}

// FUNCIÓN PARA REGISTRAR MOVIMIENTO
function registrarMovimiento($conn, $tipo, $monto, $concepto, $requerimiento_id, $usuario, $proyecto = null) {
    try {
        $saldo_anterior = obtenerSaldoActual($conn);

        if ($tipo === 'Ingreso') {
            $saldo_nuevo = $saldo_anterior + $monto;
        } else { // Egreso
            if ($saldo_anterior < $monto) {
                return ['success' => false, 'error' => 'Saldo insuficiente'];
            }
            $saldo_nuevo = $saldo_anterior - $monto;
        }

        $sql = "INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario, proyecto)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'error' => 'Error preparar consulta: ' . $conn->error];
        }

        $stmt->bind_param("sdsiddss", $tipo, $monto, $concepto, $requerimiento_id, $saldo_anterior, $saldo_nuevo, $usuario, $proyecto);
        
        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'saldo_nuevo' => $saldo_nuevo];
        } else {
            $error = $stmt->error;
            $stmt->close();
            return ['success' => false, 'error' => $error];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ============================================
// NUEVA FUNCIÓN: ELIMINAR MOVIMIENTO Y REVERTIR DINERO
// ============================================
function eliminarMovimiento($conn, $movimiento_id, $usuario_admin) {
    try {
        error_log("=== ELIMINANDO MOVIMIENTO ID: {$movimiento_id} ===");
        
        // 1. Obtener datos del movimiento a eliminar
        $sql_mov = "SELECT * FROM caja_general WHERE id = ?";
        $stmt_mov = $conn->prepare($sql_mov);
        $stmt_mov->bind_param("i", $movimiento_id);
        $stmt_mov->execute();
        $result_mov = $stmt_mov->get_result();
        
        if ($result_mov->num_rows === 0) {
            $stmt_mov->close();
            return ['success' => false, 'error' => 'Movimiento no encontrado'];
        }
        
        $movimiento = $result_mov->fetch_assoc();
        $stmt_mov->close();
        
        $tipo = $movimiento['tipo'];
        $monto = floatval($movimiento['monto']);
        
        error_log("Tipo: {$tipo} | Monto: {$monto}");
        
        // 2. Obtener saldo actual (antes de eliminar)
        $saldo_actual = obtenerSaldoActual($conn);
        
        // 3. CALCULAR REVERSIÓN
        // Si era INGRESO (+), al eliminar debemos RESTAR (-)
        // Si era EGRESO (-), al eliminar debemos SUMAR (+)
        if ($tipo === 'Ingreso') {
            $saldo_nuevo = $saldo_actual - $monto;
            $tipo_reverso = 'Egreso';
            $signo = '-';
        } else {
            $saldo_nuevo = $saldo_actual + $monto;
            $tipo_reverso = 'Ingreso';
            $signo = '+';
        }
        
        error_log("Saldo actual: {$saldo_actual} | Nuevo saldo: {$saldo_nuevo}");
        
        // 4. REGISTRAR MOVIMIENTO DE CORRECCIÓN
        $concepto = "CORRECCIÓN - Eliminación de movimiento ID #{$movimiento_id}: {$movimiento['concepto']}";
        
        $sql_correccion = "INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario) 
                          VALUES (?, ?, ?, NULL, ?, ?, ?)";
        
        $stmt_corr = $conn->prepare($sql_correccion);
        if (!$stmt_corr) {
            throw new Exception("Error preparar corrección: " . $conn->error);
        }
        
        $stmt_corr->bind_param("ssddds", $tipo_reverso, $monto, $concepto, $saldo_actual, $saldo_nuevo, $usuario_admin);
        
        if (!$stmt_corr->execute()) {
            throw new Exception("Error insertar corrección: " . $stmt_corr->error);
        }
        
        $correccion_id = $conn->insert_id;
        $stmt_corr->close();
        
        error_log("✅ Corrección registrada ID: {$correccion_id}");
        
        // 5. ELIMINAR EL MOVIMIENTO ORIGINAL
        $sql_delete = "DELETE FROM caja_general WHERE id = ?";
        $stmt_delete = $conn->prepare($sql_delete);
        $stmt_delete->bind_param("i", $movimiento_id);
        
        if (!$stmt_delete->execute()) {
            throw new Exception("Error al eliminar: " . $stmt_delete->error);
        }
        
        $stmt_delete->close();
        
        error_log("✅ Movimiento eliminado exitosamente");
        
        return [
            'success' => true,
            'mensaje' => "Movimiento eliminado y dinero revertido",
            'tipo_original' => $tipo,
            'monto' => $monto,
            'operacion' => $signo,
            'saldo_nuevo' => $saldo_nuevo
        ];
        
    } catch (Exception $e) {
        error_log("❌ ERROR: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
// ============================================
// EXPORTAR A EXCEL
// ============================================
if (isset($_GET['exportar_excel'])) {
    $where_clauses = [];
    $params = [];
    $types = "";

    if (!empty($_GET['filtro_fecha_desde'])) {
        $where_clauses[] = "DATE(fecha) >= ?";
        $params[] = $_GET['filtro_fecha_desde'];
        $types .= "s";
    }
    if (!empty($_GET['filtro_fecha_hasta'])) {
        $where_clauses[] = "DATE(fecha) <= ?";
        $params[] = $_GET['filtro_fecha_hasta'];
        $types .= "s";
    }
    if (!empty($_GET['filtro_tipo']) && $_GET['filtro_tipo'] !== 'todos') {
        $where_clauses[] = "tipo = ?";
        $params[] = $_GET['filtro_tipo'];
        $types .= "s";
    }
    if (!empty($_GET['filtro_usuario']) && $_GET['filtro_usuario'] !== 'todos') {
        $where_clauses[] = "usuario = ?";
        $params[] = $_GET['filtro_usuario'];
        $types .= "s";
    }

    $where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";
    $sql_export = "SELECT id, fecha, tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario, proyecto
                   FROM caja_general $where_sql ORDER BY fecha DESC, id DESC";

    $stmt_exp = $conn->prepare($sql_export);
    if (!empty($types) && !empty($params)) {
        $stmt_exp->bind_param($types, ...$params);
    }
    $stmt_exp->execute();
    $result_exp = $stmt_exp->get_result();

    $nombre_archivo = "caja_general";
    if (!empty($_GET['filtro_usuario']) && $_GET['filtro_usuario'] !== 'todos') {
        $nombre_archivo .= "_" . $_GET['filtro_usuario'];
    }
    if (!empty($_GET['filtro_fecha_desde'])) $nombre_archivo .= "_desde_" . $_GET['filtro_fecha_desde'];
    if (!empty($_GET['filtro_fecha_hasta'])) $nombre_archivo .= "_hasta_" . $_GET['filtro_fecha_hasta'];
    $nombre_archivo .= "_" . date('Ymd_His') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
    header('Pragma: no-cache');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8 para Excel

    fputcsv($output, ['ID', 'Fecha', 'Tipo', 'Monto (S/)', 'Concepto', 'Req. ID', 'Saldo Anterior', 'Saldo Nuevo', 'Responsable', 'Proyecto'], ';');

    $total_ingresos = 0;
    $total_egresos = 0;

    while ($row = $result_exp->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            horaLima($row['fecha']),
            $row['tipo'],
            number_format($row['monto'], 2, '.', ''),
            $row['concepto'],
            $row['requerimiento_id'] ?? '',
            number_format($row['saldo_anterior'], 2, '.', ''),
            number_format($row['saldo_nuevo'], 2, '.', ''),
            $row['usuario'],
            $row['proyecto'] ?? ''
        ], ';');

        if ($row['tipo'] === 'Ingreso') $total_ingresos += $row['monto'];
        else $total_egresos += $row['monto'];
    }

    // Fila de totales
    fputcsv($output, [], ';');
    fputcsv($output, ['', '', 'TOTAL INGRESOS', number_format($total_ingresos, 2, '.', ''), '', '', '', '', '', ''], ';');
    fputcsv($output, ['', '', 'TOTAL EGRESOS', number_format($total_egresos, 2, '.', ''), '', '', '', '', '', ''], ';');
    fputcsv($output, ['', '', 'SALDO NETO', number_format($total_ingresos - $total_egresos, 2, '.', ''), '', '', '', '', '', ''], ';');

    fclose($output);
    exit();
}
// Variables para mensajes
$mensaje = "";
$error = "";

// PROCESAR FORMULARIOS
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // REGISTRAR INGRESO
    if (isset($_POST['registrar_ingreso'])) {
        $monto = floatval($_POST['monto_ingreso']);
        $concepto = $conn->real_escape_string($_POST['concepto_ingreso']);
        $proyecto_ingreso = !empty($_POST['proyecto_ingreso']) ? $conn->real_escape_string($_POST['proyecto_ingreso']) : null;

        if ($monto <= 0) {
            $error = "El monto debe ser mayor a cero";
        } else {
            $resultado = registrarMovimiento($conn, 'Ingreso', $monto, $concepto, null, $usuario_actual, $proyecto_ingreso);

            if ($resultado['success']) {
                $proyecto_label = $proyecto_ingreso ? " | Proyecto: $proyecto_ingreso" : '';
                $_SESSION['mensaje_temporal'] = "Ingreso registrado exitosamente. Nuevo saldo: S/ " . number_format($resultado['saldo_nuevo'], 2) . $proyecto_label;
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $error = "Error al registrar ingreso: " . $resultado['error'];
            }
        }
    }
    
    // REGISTRAR RETIRO (EGRESO)
    if (isset($_POST['registrar_egreso'])) {
        $monto = floatval($_POST['monto_egreso']);
        $concepto = $conn->real_escape_string($_POST['concepto_egreso']);

        if ($monto <= 0) {
            $error = "El monto debe ser mayor a cero";
        } else {
            $resultado = registrarMovimiento($conn, 'Egreso', $monto, $concepto, null, $usuario_actual);

            if ($resultado['success']) {
                $nuevo_id = $conn->insert_id;
                // Procesar voucher si se adjuntó
                if (isset($_FILES['voucher_retiro']) && $_FILES['voucher_retiro']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['voucher_retiro']['name'], PATHINFO_EXTENSION));
                    $permitidos = ['pdf','jpg','jpeg','png','gif'];
                    if (in_array($ext, $permitidos) && $_FILES['voucher_retiro']['size'] <= 10*1024*1024) {
                        $nombre_voucher = 'retiro_' . $nuevo_id . '_' . time() . '.' . $ext;
                        $ruta_voucher = $voucher_dir . $nombre_voucher;
                        if (move_uploaded_file($_FILES['voucher_retiro']['tmp_name'], $ruta_voucher)) {
                            $conn->query("UPDATE caja_general SET voucher_nombre='$nombre_voucher', voucher_ruta='$ruta_voucher' WHERE id=$nuevo_id");
                        }
                    }
                }
                $_SESSION['mensaje_temporal'] = "✅ Retiro registrado. Nuevo saldo: S/ " . number_format($resultado['saldo_nuevo'], 2);
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $error = "Error al registrar retiro: " . $resultado['error'];
            }
        }
    }
    
    // ============================================
    // NUEVA FUNCIONALIDAD: ELIMINAR MOVIMIENTO
    // ============================================
    if (isset($_POST['eliminar_movimiento'])) {
        $movimiento_id = intval($_POST['movimiento_id']);
        
        $resultado = eliminarMovimiento($conn, $movimiento_id, $usuario_actual);
        
        if ($resultado['success']) {
            $mensaje_texto = "✅ Movimiento eliminado exitosamente<br>";
            $mensaje_texto .= "<strong>Tipo original:</strong> {$resultado['tipo_original']}<br>";
            $mensaje_texto .= "<strong>Monto:</strong> S/ " . number_format($resultado['monto'], 2) . "<br>";
            $mensaje_texto .= "<strong>Operación realizada:</strong> {$resultado['operacion']} S/ " . number_format($resultado['monto'], 2) . "<br>";
            $mensaje_texto .= "<strong>Nuevo saldo:</strong> S/ " . number_format($resultado['saldo_nuevo'], 2);
            
            $_SESSION['mensaje_temporal'] = $mensaje_texto;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $error = "Error al eliminar: " . $resultado['error'];
        }
    }
}

// Verificar mensajes temporales
if (isset($_SESSION['mensaje_temporal'])) {
    $mensaje = $_SESSION['mensaje_temporal'];
    unset($_SESSION['mensaje_temporal']);
}

// OBTENER SALDO ACTUAL
$saldo_actual = obtenerSaldoActual($conn);

// OBTENER ESTADÍSTICAS
$sql_stats = "SELECT 
    COUNT(*) as total_movimientos,
    COUNT(CASE WHEN tipo = 'Ingreso' THEN 1 END) as total_ingresos,
    COUNT(CASE WHEN tipo = 'Egreso' THEN 1 END) as total_egresos,
    COALESCE(SUM(CASE WHEN tipo = 'Ingreso' THEN monto ELSE 0 END), 0) as suma_ingresos,
    COALESCE(SUM(CASE WHEN tipo = 'Egreso' THEN monto ELSE 0 END), 0) as suma_egresos,
    COUNT(CASE WHEN tipo = 'Egreso' AND requerimiento_id IS NOT NULL THEN 1 END) as egresos_requerimientos
    FROM caja_general";

$result_stats = $conn->query($sql_stats);
$estadisticas = $result_stats->fetch_assoc();
// OBTENER LISTA DE USUARIOS (para filtro)
$sql_usuarios = "SELECT DISTINCT usuario FROM caja_general ORDER BY usuario ASC";
$result_usuarios = $conn->query($sql_usuarios);
$lista_usuarios = [];
while ($u = $result_usuarios->fetch_assoc()) {
    $lista_usuarios[] = $u['usuario'];
}
// Filtros aplicados al historial
$where_h = [];
$params_h = [];
$types_h = "";

if (!empty($_GET['filtro_fecha_desde'])) {
    $where_h[] = "DATE(fecha) >= ?"; $params_h[] = $_GET['filtro_fecha_desde']; $types_h .= "s";
}
if (!empty($_GET['filtro_fecha_hasta'])) {
    $where_h[] = "DATE(fecha) <= ?"; $params_h[] = $_GET['filtro_fecha_hasta']; $types_h .= "s";
}
if (!empty($_GET['filtro_tipo']) && $_GET['filtro_tipo'] !== 'todos') {
    $where_h[] = "tipo = ?"; $params_h[] = $_GET['filtro_tipo']; $types_h .= "s";
}
if (!empty($_GET['filtro_usuario']) && $_GET['filtro_usuario'] !== 'todos') {
    $where_h[] = "usuario = ?"; $params_h[] = $_GET['filtro_usuario']; $types_h .= "s";
}

$where_h_sql = count($where_h) > 0 ? "WHERE " . implode(" AND ", $where_h) : "";
$sql_historial = "SELECT * FROM caja_general $where_h_sql ORDER BY fecha DESC, id DESC LIMIT 100";
$stmt_h = $conn->prepare($sql_historial);
if (!empty($types_h) && !empty($params_h)) {
    $stmt_h->bind_param($types_h, ...$params_h);
}
$stmt_h->execute();
$result_historial = $stmt_h->get_result();
// OBTENER MOVIMIENTOS DE HOY
$sql_hoy = "SELECT 
    COUNT(*) as movimientos_hoy,
    SUM(CASE WHEN tipo = 'Ingreso' THEN monto ELSE 0 END) as ingresos_hoy,
    SUM(CASE WHEN tipo = 'Egreso' THEN monto ELSE 0 END) as egresos_hoy
    FROM caja_general 
    WHERE DATE(fecha) = CURDATE()";

$result_hoy = $conn->query($sql_hoy);
$datos_hoy = $result_hoy->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caja General - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="bc-design.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(233, 30, 140, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        .container{
            width:100%;
            max-width:100%;
            margin:0;
            padding:15px;
            background:transparent;
            border:none;
            border-radius:0;
            box-shadow:none;
        }
        
        .header {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 215, 0, 0.1) 0%, transparent 100%);
            pointer-events: none;
        }
        
        .header h1 {
            font-size: 3em;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            background: linear-gradient(45deg, #ffffff, #ffd700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }

        .back-link {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 215, 0, 0.3);
        }

        .back-link:hover {
            background: rgba(255, 215, 0, 0.3);
            transform: translateY(-2px);
        }
        
        .content{
            background:#ffffff;
            border-radius:15px;
            padding:18px;
            border:none;
            box-shadow:0 5px 20px rgba(0,0,0,.10);
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 12px;
            font-weight: 600;
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border: 2px solid #10b981;
        }
        
        .alert-error {
            background: linear-gradient(135deg, #f8d7da, #f5c6cb);
            color: #721c24;
            border: 2px solid #ef4444;
        }

        .saldo-principal {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3);
            position: relative;
            overflow: hidden;
        }

        .saldo-principal::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .saldo-label {
            font-size: 1.2em;
            opacity: 0.9;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .saldo-monto {
            font-size: 4em;
            font-weight: 900;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
            position: relative;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(248, 250, 252, 0.9));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(233, 30, 140, 0.2);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.4s ease;
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #4A1A57, #7B2D8B, #E91E8C);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px rgba(0, 20, 40, 0.15);
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: 900;
            color: #7B2D8B;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .forms-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 20, 40, 0.1);
            border: 1px solid rgba(233, 30, 140, 0.2);
        }

        .form-card h3 {
            margin-bottom: 20px;
            color: #7B2D8B;
            font-size: 1.5em;
        }

        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #E91E8C;
        }

        .btn {
            background: linear-gradient(135deg, #4A1A57, #7B2D8B);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            transition: all 0.4s ease;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            width: 100%;
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(233, 30, 140, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #059669, #10b981);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
            padding: 8px 16px;
            font-size: 12px;
            width: auto;
        }

        .btn-danger:hover {
            box-shadow: 0 15px 35px rgba(239, 68, 68, 0.4);
        }

        .historial-table {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 20, 40, 0.1);
            border: 1px solid rgba(233, 30, 140, 0.2);
        }
        
        .table-header {
            background: #3D1054;
            color: white;
            padding: 25px 30px;
            border-bottom: 2px solid #ffffff;
        }
        
        .table-header h3 {
            font-size: 1.8em;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid rgba(233, 30, 140, 0.1);
        }
        
        th {
            background: #3D1054;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #ffffff;
            font-size: 13px;
        }
        
        tr:hover {
            background: rgba(233, 30, 140, 0.05);
        }

        .tipo-ingreso {
            color: #10b981;
            font-weight: 700;
        }

        .tipo-egreso {
            color: #ef4444;
            font-weight: 700;
        }

        .badge-ingreso {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-egreso {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        @media (max-width: 768px) {
            .forms-container {
                grid-template-columns: 1fr;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 10px 8px;
            }

            .saldo-monto {
                font-size: 2.5em;
            }
        }

        /* ── BC Design overrides ── */
        body { font-family:'Inter','Segoe UI',sans-serif !important; background:#160238 !important; padding:15px !important; margin:0 !important; }
        body::before { display:none !important; }
        /* Container */
        .container { max-width:1100px !important; border-radius:0 !important; box-shadow:none !important; border:none !important; background:transparent !important; overflow:visible !important; backdrop-filter:none !important; -webkit-backdrop-filter:none !important; }
        /* Header */
        .header { background:#7B2D8B !important; padding:10px 16px !important; border-radius:10px !important; text-align:left !important; box-shadow:0 3px 14px rgba(123,45,139,.30) !important; display:flex !important; align-items:center !important; flex-wrap:wrap !important; gap:8px !important; margin-bottom:10px !important; }
        .header::before { display:none !important; }
        .header h1 { font-size:1.02rem !important; font-weight:700 !important; margin:0 !important; background:none !important; -webkit-text-fill-color:#fff !important; color:#fff !important; }
        .header p { font-size:.74rem !important; opacity:.85 !important; margin:1px 0 0 !important; }
        .back-link { background:rgba(255,255,255,.18) !important; border:1px solid rgba(255,255,255,.35) !important; border-radius:18px !important; color:#fff !important; font-size:.74rem !important; padding:3px 11px !important; text-decoration:none !important; }
        /* Content — transparente, múltiples tarjetas flotantes */
        .content { background:transparent !important; border-radius:0 !important; padding:0 !important; border:none !important; box-shadow:none !important; overflow:visible !important; display:flex !important; flex-direction:column !important; gap:12px !important; }
        .bc-card { background:#fff !important; border-radius:14px !important; padding:18px 20px !important; box-shadow:0 4px 24px rgba(0,0,0,.20) !important; margin:0 !important; }
        .bc-card-flush { background:#fff !important; border-radius:14px !important; padding:4px !important; overflow:hidden !important; box-shadow:0 4px 24px rgba(0,0,0,.20) !important; margin:0 !important; border:16px solid #ffffff !important; }
        .bc-card-flush .historial-table { border-radius:10px !important; }
        /* Saldo */
        .saldo-principal { background:linear-gradient(135deg,#4A1A57 0%,#7B2D8B 50%,#E91E8C 100%) !important; padding:14px 20px !important; border-radius:10px !important; box-shadow:0 4px 14px rgba(123,45,139,.25) !important; margin-bottom:12px !important; }
        .saldo-principal::before { display:none !important; }
        .saldo-label { font-size:.76rem !important; letter-spacing:1.5px !important; margin-bottom:2px !important; }
        .saldo-monto { font-size:2.1rem !important; font-weight:900 !important; text-shadow:none !important; }
        .saldo-principal p { margin-top:4px !important; font-size:.78rem !important; opacity:.85 !important; }
        /* Stat cards */
        .dashboard-grid { gap:8px !important; margin-bottom:10px !important; grid-template-columns:repeat(4,1fr) !important; }
        .stat-card { padding:10px 12px !important; border-radius:8px !important; box-shadow:none !important; border:1px solid rgba(123,45,139,.14) !important; background:#fff !important; animation:none !important; }
        .stat-card::before { height:3px !important; background:#7B2D8B !important; }
        .stat-card:hover { transform:none !important; box-shadow:0 3px 12px rgba(0,0,0,.08) !important; }
        .stat-number { font-size:1.45rem !important; font-weight:800 !important; margin-bottom:3px !important; }
        .stat-label { font-size:.65rem !important; letter-spacing:.5px !important; }
        /* Forms */
        .forms-container { gap:10px !important; margin-bottom:10px !important; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)) !important; }
        .form-card { padding:12px 14px !important; border-radius:10px !important; box-shadow:none !important; border:1px solid rgba(123,45,139,.16) !important; background:#fff !important; }
        .form-card h3 { font-size:.86rem !important; font-weight:700 !important; margin-bottom:10px !important; color:#7B2D8B !important; }
        .form-group { margin-bottom:8px !important; }
        .form-group label { font-size:.75rem !important; font-weight:600 !important; margin-bottom:3px !important; color:#4A1A57 !important; }
        .form-group input, .form-group textarea, .form-group select { padding:5px 9px !important; font-size:.80rem !important; border-radius:6px !important; border:1.5px solid rgba(123,45,139,.20) !important; }
        .form-group input:focus, .form-group textarea:focus { border-color:#7B2D8B !important; box-shadow:none !important; }
        .form-group textarea { min-height:50px !important; }
        /* Buttons */
        .btn { padding:7px 16px !important; font-size:.80rem !important; border-radius:7px !important; letter-spacing:0 !important; text-transform:none !important; box-shadow:none !important; font-weight:700 !important; width:100% !important; }
        .btn:hover { transform:none !important; box-shadow:none !important; }
        .btn-success { background:#10b981 !important; border:none !important; }
        .btn-success:hover { background:#059669 !important; }
        .btn-danger { background:#ef4444 !important; border:none !important; box-shadow:none !important; }
        .btn-danger:hover { background:#dc2626 !important; }
        /* Historial table — el marco de cartilla blanca lo da .bc-card-flush; esta no debe duplicarlo */
        .historial-table { border-radius:0 !important; box-shadow:none !important; border:none !important; overflow:hidden !important; }
        .table-header { background:#3D1054 !important; padding:10px 16px !important; border-bottom:2px solid #ffffff !important; }
        .table-header h3 { font-size:.88rem !important; font-weight:700 !important; }
        .table-header p { font-size:.72rem !important; margin-top:2px !important; opacity:.85 !important; }
        table thead th { background:#3D1054 !important; color:#fff !important; font-size:.70rem !important; padding:9px 10px !important; font-weight:700 !important; letter-spacing:.5px !important; position:sticky !important; top:0 !important; z-index:5 !important; border-right:1px solid rgba(255,255,255,0.35) !important; border-bottom:none !important; }
        tbody td { padding:9px 10px !important; font-size:.78rem !important; border-bottom:1px solid #e5e7eb !important; vertical-align:middle !important; }
        tbody tr:nth-child(odd)  { background:#ffffff !important; }
        tbody tr:nth-child(even) { background:#f9f5ff !important; }
        tbody tr:hover { background:#ede8fa !important; box-shadow:inset 3px 0 0 #7B2D8B !important; }
        .badge-ingreso { padding:4px 10px !important; font-size:.69rem !important; border-radius:20px !important; background:#10b981 !important; color:#fff !important; font-weight:700 !important; }
        .badge-egreso  { padding:4px 10px !important; font-size:.69rem !important; border-radius:20px !important; background:#ef4444 !important; color:#fff !important; font-weight:700 !important; }
        .tipo-ingreso  { color:#059669 !important; font-weight:700 !important; }
        .tipo-egreso   { color:#dc2626 !important; font-weight:700 !important; }
        /* Alerts */
        .alert { padding:7px 12px !important; font-size:.79rem !important; border-radius:8px !important; margin-bottom:8px !important; font-weight:600 !important; }
        .alert-success { background:rgba(16,185,129,.10) !important; color:#065f46 !important; border-left:4px solid #10b981 !important; border:none !important; border-left:4px solid #10b981 !important; }
        .alert-error { background:rgba(239,68,68,.09) !important; color:#7f1d1d !important; border:none !important; border-left:4px solid #ef4444 !important; }
        /* Modal z-index fix (iframe context) */
        .modal-backdrop { z-index:10040 !important; }
        .modal { z-index:10050 !important; }
        .modal-dialog { z-index:10051 !important; position:relative !important; }
        .modal-content { pointer-events:auto !important; }
    </style>
</head>
<body>
    
        <div class="content">

            <!-- ── TARJETA 1: SALDO + ESTADÍSTICAS + ACCIONES ── -->
            <div class="bc-card">

            <?php if ($mensaje): ?>
                <div class="alert alert-success"><?php echo $mensaje; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- SALDO PRINCIPAL -->
            <div class="saldo-principal" style="margin-bottom:14px;">
                <div class="saldo-label">Saldo Disponible</div>
                <div class="saldo-monto">S/ <?php echo number_format($saldo_actual, 2); ?></div>
                <p style="margin-top: 15px; opacity: 0.9; font-size: 1.1em;">
                    <?php echo $saldo_actual > 0 ? 'Fondos disponibles para requerimientos' : 'Sin fondos disponibles'; ?>
                </p>
            </div>

            <!-- ESTADÍSTICAS -->
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($estadisticas['total_movimientos']); ?></div>
                    <div class="stat-label">Total Movimientos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="background:linear-gradient(45deg,#10b981,#059669);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">
                        S/ <?php echo number_format($estadisticas['suma_ingresos'], 0); ?>
                    </div>
                    <div class="stat-label">Total Ingresos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="background:linear-gradient(45deg,#ef4444,#dc2626);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;">
                        S/ <?php echo number_format($estadisticas['suma_egresos'], 0); ?>
                    </div>
                    <div class="stat-label">Total Egresos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($datos_hoy['movimientos_hoy']); ?></div>
                    <div class="stat-label">Movimientos Hoy</div>
                </div>
            </div>

            <!-- BOTONES DE ACCIÓN -->
            <div style="display:flex;gap:12px;margin-top:14px;margin-bottom:14px;flex-wrap:wrap;">
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalIngreso"
                    style="flex:1;min-width:160px;background:linear-gradient(135deg,#059669,#10b981);color:#fff;border:none;border-radius:10px;padding:14px 20px;font-size:.92rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(16,185,129,.30);display:flex;align-items:center;justify-content:center;gap:8px;">
                    💵 Registrar Ingreso
                </button>
                <button type="button" data-bs-toggle="modal" data-bs-target="#modalEgreso"
                    style="flex:1;min-width:160px;background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;border:none;border-radius:10px;padding:14px 20px;font-size:.92rem;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(239,68,68,.30);display:flex;align-items:center;justify-content:center;gap:8px;">
                    💸 Retirar Dinero
                </button>
            </div>

            </div><!-- /bc-card-stats -->

            <!-- ── TARJETA 2: FILTROS ── -->
            <div class="bc-card">
    <h3 style="color:#7B2D8B;font-size:.86rem;font-weight:700;margin-bottom:8px;">🔍 Filtrar y Exportar a Excel</h3>
    <form method="GET" action="" id="form-filtros">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin-bottom:8px;">
            <div>
                <label style="display:block;font-weight:600;color:#4A1A57;margin-bottom:3px;font-size:.75rem;">📅 Desde</label>
                <input type="date" name="filtro_fecha_desde" value="<?php echo htmlspecialchars($_GET['filtro_fecha_desde'] ?? ''); ?>"
                    style="width:100%;padding:5px 9px;border:1.5px solid rgba(123,45,139,.20);border-radius:6px;font-size:.80rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:#4A1A57;margin-bottom:3px;font-size:.75rem;">📅 Hasta</label>
                <input type="date" name="filtro_fecha_hasta" value="<?php echo htmlspecialchars($_GET['filtro_fecha_hasta'] ?? ''); ?>"
                    style="width:100%;padding:5px 9px;border:1.5px solid rgba(123,45,139,.20);border-radius:6px;font-size:.80rem;">
            </div>
            <div>
                <label style="display:block;font-weight:600;color:#4A1A57;margin-bottom:3px;font-size:.75rem;">💱 Tipo</label>
                <select name="filtro_tipo" style="width:100%;padding:5px 9px;border:1.5px solid rgba(123,45,139,.20);border-radius:6px;font-size:.80rem;">
                    <option value="todos" <?php echo (($_GET['filtro_tipo'] ?? 'todos') === 'todos') ? 'selected' : ''; ?>>Todos</option>
                    <option value="Ingreso" <?php echo (($_GET['filtro_tipo'] ?? '') === 'Ingreso') ? 'selected' : ''; ?>>Ingreso</option>
                    <option value="Egreso" <?php echo (($_GET['filtro_tipo'] ?? '') === 'Egreso') ? 'selected' : ''; ?>>Egreso</option>
                </select>
            </div>
            <div>
                <label style="display:block;font-weight:600;color:#4A1A57;margin-bottom:3px;font-size:.75rem;">👤 Responsable</label>
                <select name="filtro_usuario" style="width:100%;padding:5px 9px;border:1.5px solid rgba(123,45,139,.20);border-radius:6px;font-size:.80rem;">
                    <option value="todos">Todos</option>
                    <?php foreach ($lista_usuarios as $u): ?>
                        <option value="<?php echo htmlspecialchars($u); ?>" <?php echo (($_GET['filtro_usuario'] ?? '') === $u) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst($u)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="submit" style="background:linear-gradient(135deg,#880E4F,#C2185B);color:#fff;border:none;padding:6px 18px;border-radius:7px;cursor:pointer;font-size:.80rem;font-weight:700;box-shadow:0 2px 8px rgba(136,14,79,0.35);">
                🔍 Aplicar Filtros
            </button>
            <button type="submit" name="exportar_excel" value="1" style="background:linear-gradient(135deg,#065F46,#059669);color:#fff;border:none;padding:6px 18px;border-radius:7px;cursor:pointer;font-size:.80rem;font-weight:700;box-shadow:0 2px 8px rgba(6,95,70,0.35);">
                📊 Descargar Excel
            </button>
            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" style="background:linear-gradient(135deg,#3D1054,#4A1A57);color:#fff;padding:6px 16px;border-radius:7px;font-size:.80rem;font-weight:700;text-decoration:none;box-shadow:0 2px 8px rgba(30,0,51,0.35);display:inline-block;">
                ✖ Limpiar
            </a>
        </div>
    </form>
            </div><!-- /bc-card-filtros -->

            <!-- ── TARJETA 3: HISTORIAL ── -->
            <div class="bc-card-flush">
            <div class="historial-table" style="border-radius:0;box-shadow:none;border:none;">
                <div class="table-header">
                    <h3>📋 Historial de Movimientos</h3>
                    <p style="opacity: 0.9; margin-top: 5px;">Últimos 100 movimientos registrados</p>
                </div>
                
                <div style="overflow-x:auto;max-height:420px;overflow-y:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Monto</th>
                                <th>Concepto</th>
                                <th>Proyecto</th>
                                <th>Saldo Anterior</th>
                                <th>Saldo Nuevo</th>
                                <th>Usuario</th>
                                <th>Voucher</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_historial && $result_historial->num_rows > 0): ?>
                                <?php while ($mov = $result_historial->fetch_assoc()): ?>
                                    <tr>
                                        <td style="font-size: 12px; color: #64748b;">
                                            <?php echo horaLima($mov['fecha']); ?>
                                        </td>
                                        <td>
                                            <span class="badge-<?php echo strtolower($mov['tipo']); ?>">
                                                <?php echo $mov['tipo']; ?>
                                            </span>
                                        </td>
                                        <td class="tipo-<?php echo strtolower($mov['tipo']); ?>" style="font-size: 1.1em;">
                                            <?php echo $mov['tipo'] === 'Ingreso' ? '+' : '-'; ?> 
                                            S/ <?php echo number_format($mov['monto'], 2); ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($mov['concepto']); ?>
                                            <?php if ($mov['requerimiento_id']): ?>
                                                <br><small style="color: #8b5cf6; font-weight: 600;">
                                                    REQ #<?php echo $mov['requerimiento_id']; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 0.85rem; color: #475569;">
                                            <?php if (!empty($mov['proyecto'])): ?>
                                                <span style="background:#e0f2fe; color:#0369a1; padding:2px 8px; border-radius:12px; font-weight:600; white-space:nowrap;">
                                                    🏠 <?php echo htmlspecialchars($mov['proyecto']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:#cbd5e1;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 600; color: #64748b;">
                                            S/ <?php echo number_format($mov['saldo_anterior'], 2); ?>
                                        </td>
                                        <td style="font-weight: 700; font-size: 1.1em; color: <?php echo $mov['tipo'] === 'Ingreso' ? '#10b981' : '#ef4444'; ?>;">
                                            S/ <?php echo number_format($mov['saldo_nuevo'], 2); ?>
                                        </td>
                                        <td style="color: #475569; font-weight: 600;">
                                            <?php echo htmlspecialchars($mov['usuario']); ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($mov['voucher_ruta']) && file_exists($mov['voucher_ruta'])): ?>
                                                <a href="<?php echo htmlspecialchars($mov['voucher_ruta']); ?>" target="_blank" download style="display:inline-block; padding:5px 10px; background:#0d6efd; color:#fff; border-radius:6px; font-size:0.8rem; text-decoration:none;">
                                                    📥 Descargar
                                                </a>
                                            <?php else: ?>
                                                <span style="color:#ccc; font-size:0.8rem;">Sin voucher</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ ¿ELIMINAR este movimiento?\n\nTipo: <?php echo $mov['tipo']; ?>\nMonto: S/ <?php echo number_format($mov['monto'], 2); ?>\n\nEsto <?php echo $mov['tipo'] === 'Ingreso' ? 'RESTARÁ' : 'SUMARÁ'; ?> automáticamente el dinero.');">
                                                <input type="hidden" name="movimiento_id" value="<?php echo $mov['id']; ?>">
                                                <button type="submit" name="eliminar_movimiento" class="btn btn-danger" title="Eliminar y revertir dinero">
                                                    🗑️ Eliminar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 40px; color: #666;">
                                        <h3>No hay movimientos registrados</h3>
                                        <p>Comienza registrando un ingreso para iniciar la caja general</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div><!-- /historial-table -->
            </div><!-- /bc-card-flush -->
        </div><!-- /content -->

    <!-- MODAL: REGISTRAR INGRESO -->
    <div class="modal fade" id="modalIngreso" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius:12px;border:1px solid rgba(16,185,129,.25);">
                <div class="modal-header" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff;border-radius:12px 12px 0 0;padding:12px 16px;">
                    <h5 class="modal-title" style="font-size:.95rem;font-weight:700;">💵 Registrar Ingreso</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="padding:16px;">
                    <form method="POST">
                        <div class="form-group">
                            <label for="monto_ingreso">Monto (S/) *</label>
                            <input type="number" id="monto_ingreso" name="monto_ingreso" step="0.01" min="0.01" required placeholder="0.00" style="text-align:right;font-weight:700;">
                        </div>
                        <div class="form-group">
                            <label for="proyecto_ingreso">🏠 Proyecto de Origen</label>
                            <select id="proyecto_ingreso" name="proyecto_ingreso" style="width:100%;padding:5px 9px;border:1.5px solid rgba(123,45,139,.20);border-radius:6px;font-size:.80rem;">
                                <option value="">-- Sin proyecto específico --</option>
                                <option value="RESIDENCIAL VICTOR">Residencial Victor</option>
                                <option value="RESIDENCIAL HOGAR">Residencial Hogar</option>
                                <option value="RESIDENCIAL AURORA">Residencial Aurora</option>
                                <option value="RESIDENCIAL COLINA">Residencial Colina</option>
                                <option value="RESIDENCIAL AMELIA">Residencial Amelia</option>
                                <option value="RESIDENCIAL VELIZ">Residencial Veliz</option>
                                <option value="RESIDENCIAL TRUJILLO">Residencial Trujillo</option>
                                <option value="RESIDENCIAL SAN IGNACIO">Residencial San Ignacio</option>
                                <option value="RESIDENCIAL EL BOSQUE">Residencial El Bosque</option>
                                <option value="RESIDENCIAL PIANTO">Residencial Pianto</option>
                                <option value="RESIDENCIAL SELVA">Residencial Selva</option>
                                <option value="RESIDENCIAL SUIZA 2">Residencial Suiza 2</option>
                                <option value="OFICINA GENERAL">Oficina General</option>
                                <option value="OTRO">Otro</option>
                            </select>
                            <small style="color:#666;display:block;margin-top:3px;font-size:.72rem;">Indica el proyecto del que proviene este ingreso.</small>
                        </div>
                        <div class="form-group">
                            <label for="concepto_ingreso">Concepto *</label>
                            <textarea id="concepto_ingreso" name="concepto_ingreso" required placeholder="Ej: Aporte inicial, Recarga mensual, Transferencia, etc." rows="3"></textarea>
                        </div>
                        <button type="submit" name="registrar_ingreso" class="btn btn-success">💵 Registrar Ingreso</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: RETIRAR DINERO -->
    <div class="modal fade" id="modalEgreso" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius:12px;border:1px solid rgba(239,68,68,.25);">
                <div class="modal-header" style="background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;border-radius:12px 12px 0 0;padding:12px 16px;">
                    <h5 class="modal-title" style="font-size:.95rem;font-weight:700;">💸 Retirar Dinero</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="padding:16px;">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="monto_egreso">Monto a Retirar (S/) *</label>
                            <input type="number" id="monto_egreso" name="monto_egreso" step="0.01" min="0.01" required placeholder="0.00" style="text-align:right;font-weight:700;">
                        </div>
                        <div class="form-group">
                            <label for="concepto_egreso">Motivo del Retiro *</label>
                            <textarea id="concepto_egreso" name="concepto_egreso" required placeholder="Ej: Pago proveedor, Gasto operativo, Retiro autorizado, etc." rows="3"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="voucher_retiro">📎 Adjuntar Voucher (Opcional)</label>
                            <input type="file" id="voucher_retiro" name="voucher_retiro" accept=".pdf,.jpg,.jpeg,.png,.gif" style="width:100%;font-size:.78rem;">
                            <small style="color:#666;display:block;margin-top:3px;font-size:.72rem;">Formatos: PDF, JPG, PNG. Máximo 10MB.</small>
                        </div>
                        <button type="submit" name="registrar_egreso" class="btn btn-danger">💸 Confirmar Retiro</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Formatear inputs de monto
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value) {
                    this.value = parseFloat(this.value).toFixed(2);
                }
            });
        });

        // Validación antes de enviar
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const montoInput = this.querySelector('input[type="number"]');
                
                if (montoInput) {
                    const monto = parseFloat(montoInput.value);
                    
                    if (monto <= 0) {
                        e.preventDefault();
                        alert('El monto debe ser mayor a cero');
                        montoInput.focus();
                        return false;
                    }

                    // Confirmación para egresos
                    if (this.querySelector('button[name="registrar_egreso"]')) {
                        const saldoActual = <?php echo $saldo_actual; ?>;
                        if (monto > saldoActual) {
                            e.preventDefault();
                            alert('Saldo insuficiente. Saldo actual: S/ ' + saldoActual.toFixed(2));
                            return false;
                        }
                        
                        if (!confirm('¿Confirma registrar un egreso de S/ ' + monto.toFixed(2) + '?')) {
                            e.preventDefault();
                            return false;
                        }
                    }

                    // Confirmación para ingresos
                    if (this.querySelector('button[name="registrar_ingreso"]')) {
                        if (!confirm('¿Confirma registrar un ingreso de S/ ' + monto.toFixed(2) + '?')) {
                            e.preventDefault();
                            return false;
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>