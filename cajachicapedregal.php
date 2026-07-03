<?php
require_once 'verificar_permisos.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Configuración de la base de datos
$host = "localhost";
$usuario = "u188616411_pedregal_leon";
$clave = "Pedr3gal";
$bd = "u188616411_pedregal";

// Conexión a la base de datos
$conexion = new mysqli($host, $usuario, $clave, $bd);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
$conexion->set_charset("utf8");

// Función para obtener el presupuesto actual
function obtenerPresupuesto($conexion) {
    $sql = "SELECT SUM(monto) as total FROM presupuesto";
    $resultado = $conexion->query($sql);
    $fila = $resultado->fetch_assoc();
    return $fila['total'] ?? 0; // Si es NULL, devuelve 0
}

// Función para obtener el total de gastos
function obtenerTotalGastos($conexion) {
    $sql = "SELECT SUM(monto) as total FROM gastos";
    $resultado = $conexion->query($sql);
    $fila = $resultado->fetch_assoc();
    return $fila['total'] ?? 0; // Si es NULL, devuelve 0
}

// Función para obtener el saldo disponible
function obtenerSaldoDisponible($conexion) {
    return obtenerPresupuesto($conexion) - obtenerTotalGastos($conexion);
}

// Función para obtener todos los gastos
function obtenerGastos($conexion) {
    $sql = "SELECT * FROM gastos ORDER BY fecha DESC";
    return $conexion->query($sql);
}

// Función para obtener gastos mensuales para el gráfico
function obtenerGastosMensuales($conexion) {
    // Obtener datos de los últimos 12 meses
    $sql = "SELECT 
                DATE_FORMAT(fecha, '%Y-%m') as mes, 
                SUM(monto) as total 
            FROM gastos 
            WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) 
            GROUP BY DATE_FORMAT(fecha, '%Y-%m') 
            ORDER BY mes ASC";
    $resultado = $conexion->query($sql);
    
    $meses = array();
    $totales = array();
    
    while ($fila = $resultado->fetch_assoc()) {
        // Formatear nombre del mes para mostrar (ejemplo: "Ene 2023")
        $fecha = date_create($fila['mes'] . '-01');
        $nombre_mes = date_format($fecha, 'M Y');
        
        $meses[] = $nombre_mes;
        $totales[] = floatval($fila['total']);
    }
    
    return [
        'meses' => $meses,
        'totales' => $totales
    ];
}

// Función para obtener los gastos agrupados por mes
function obtenerGastosPorMes($conexion) {
    // Consulta SQL para agrupar gastos por mes
    $sql = "SELECT 
                DATE_FORMAT(fecha, '%Y-%m') as mes,
                DATE_FORMAT(fecha, '%M %Y') as nombre_mes,
                COUNT(*) as num_gastos,
                SUM(monto) as total_mes
            FROM gastos
            GROUP BY DATE_FORMAT(fecha, '%Y-%m')
            ORDER BY mes DESC";
    
    $resultado = $conexion->query($sql);
    
    return $resultado;
}

// Función para obtener los gastos de un mes específico
function obtenerGastosDelMes($conexion, $mes_anio) {
    $sql = "SELECT * FROM gastos 
            WHERE DATE_FORMAT(fecha, '%Y-%m') = ? 
            ORDER BY fecha DESC";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $mes_anio);
    $stmt->execute();
    
    return $stmt->get_result();
}

// Añadir esto al inicio del script para manejar los mensajes de redirección
if (isset($_GET['mensaje']) && isset($_GET['tipo_mensaje'])) {
    $mensaje = $_GET['mensaje'];
    $tipo_mensaje = $_GET['tipo_mensaje'];
}

// Procesar formulario de ingreso de nuevo presupuesto
if (isset($_POST['agregar_presupuesto'])) {
    $monto = floatval($_POST['monto_presupuesto']);
    if ($monto > 0) {
        $sql = "INSERT INTO presupuesto (monto, fecha) VALUES (?, NOW())";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("d", $monto);
        
        if ($stmt->execute()) {
            $mensaje = "Presupuesto agregado correctamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al agregar el presupuesto: " . $conexion->error;
            $tipo_mensaje = "danger";
        }
        $stmt->close();
    }
}

// Procesar formulario de registro de gastos
if (isset($_POST['registrar_gasto'])) {
    $fecha = $_POST['fecha'];
    $detalle = $_POST['detalle'];
    $proyecto = $_POST['proyecto'];
    $responsable = $_POST['responsable'];
    $observacion = $_POST['observacion'];
    $monto = floatval($_POST['monto']);
    $comprobante = "";
    
    // Verificar si hay un archivo para subir
    if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] == 0) {
        $dir_subida = 'comprobantes/';
        
        // Crear el directorio si no existe
        if (!file_exists($dir_subida)) {
            mkdir($dir_subida, 0777, true);
        }
        
        $nombre_archivo = uniqid() . '_' . $_FILES['comprobante']['name'];
        $ruta_completa = $dir_subida . $nombre_archivo;
        
        // Verificar si es un archivo de imagen válido
        $tipos_permitidos = array('jpg', 'jpeg', 'png', 'pdf');
        $extension = strtolower(pathinfo($_FILES['comprobante']['name'], PATHINFO_EXTENSION));
        
        if (in_array($extension, $tipos_permitidos)) {
            if (move_uploaded_file($_FILES['comprobante']['tmp_name'], $ruta_completa)) {
                $comprobante = $ruta_completa;
            } else {
                $mensaje = "Error al subir el archivo";
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "Tipo de archivo no permitido. Solo se permiten JPG, JPEG, PNG y PDF";
            $tipo_mensaje = "danger";
        }
    }
    
    // Verificar si el monto no excede el saldo disponible
    $saldo_disponible = obtenerSaldoDisponible($conexion);
    if ($monto > $saldo_disponible) {
        $mensaje = "El monto del gasto excede el saldo disponible";
        $tipo_mensaje = "danger";
    } else {
        // Insertar el gasto en la base de datos
        $sql = "INSERT INTO gastos (fecha, detalle, proyecto, responsable, observacion, comprobante, monto) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("ssssssd", $fecha, $detalle, $proyecto, $responsable, $observacion, $comprobante, $monto);
        
        if ($stmt->execute()) {
            $mensaje = "Gasto registrado correctamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al registrar el gasto: " . $conexion->error;
            $tipo_mensaje = "danger";
        }
        $stmt->close();
    }
}

// Procesar eliminación de gasto
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    // Verificar si hay que redirigir a una página específica después de eliminar
    $redireccion = "";
    if (isset($_GET['redirigir'])) {
        $partes = explode(',', $_GET['redirigir']);
        if (count($partes) == 2) {
            $redireccion = "?" . $partes[0] . "=" . $partes[1];
        }
    }
    
    // Primero verificamos si el gasto tiene un comprobante para eliminarlo
    $sql = "SELECT comprobante FROM gastos WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($fila = $resultado->fetch_assoc()) {
        if (!empty($fila['comprobante']) && file_exists($fila['comprobante'])) {
            unlink($fila['comprobante']); // Eliminar el archivo
        }
    }
    
    // Ahora eliminamos el registro de la base de datos
    $sql = "DELETE FROM gastos WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $mensaje = "Gasto eliminado correctamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al eliminar el gasto: " . $conexion->error;
        $tipo_mensaje = "danger";
    }
    $stmt->close();
    
    // Redirigir si es necesario
    if (!empty($redireccion)) {
        header("Location: " . $redireccion . "&mensaje=" . urlencode($mensaje) . "&tipo_mensaje=" . $tipo_mensaje);
        exit;
    }
}

// Obtener el presupuesto y saldo actual
$presupuesto_total = obtenerPresupuesto($conexion);
$total_gastos = obtenerTotalGastos($conexion);
$saldo_disponible = $presupuesto_total - $total_gastos;

// Obtener datos para el gráfico
$datos_grafico = obtenerGastosMensuales($conexion);

// Verificar si estamos en modo de visualización de un comprobante
$modo_visualizacion = false;
$comprobante_actual = "";

if (isset($_GET['ver_comprobante'])) {
    $id = intval($_GET['ver_comprobante']);
    $sql = "SELECT comprobante FROM gastos WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($fila = $resultado->fetch_assoc()) {
        if (!empty($fila['comprobante']) && file_exists($fila['comprobante'])) {
            $modo_visualizacion = true;
            $comprobante_actual = $fila['comprobante'];
        }
    }
    $stmt->close();
}

// Variables para la vista de resumen mensual
$ver_mes = isset($_GET['ver_mes']) ? $_GET['ver_mes'] : null;
$nombre_mes_actual = null;

if ($ver_mes) {
    // Formatear el nombre del mes para mostrar
    $timestamp = strtotime($ver_mes . "-01");
    $nombre_mes_actual = date("F Y", $timestamp);
    
    // Obtener los gastos del mes seleccionado
    $gastos_del_mes = obtenerGastosDelMes($conexion, $ver_mes);
    
    // Calcular el total de gastos del mes
    $sql = "SELECT SUM(monto) as total FROM gastos WHERE DATE_FORMAT(fecha, '%Y-%m') = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $ver_mes);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $total_gastos_mes = $fila['total'] ?? 0;
}

// Función para formatear montos con dos decimales
function formatoMoneda($monto) {
    return number_format($monto, 2, '.', ',');
}

// Porcentaje de presupuesto utilizado
$porcentaje_utilizado = ($presupuesto_total > 0) ? ($total_gastos / $presupuesto_total) * 100 : 0;
function obtenerGastosPorFechas($conexion, $fecha_inicio = null, $fecha_fin = null) {
    $sql = "SELECT * FROM gastos WHERE 1=1";
    $params = array();
    $types = "";
    
    if ($fecha_inicio) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_inicio;
        $types .= "s";
    }
    
    if ($fecha_fin) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_fin;
        $types .= "s";
    }
    
    $sql .= " ORDER BY fecha DESC";
    
    $stmt = $conexion->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    return $stmt->get_result();
}

// Función para obtener totales por rango de fechas
function obtenerTotalesPorFechas($conexion, $fecha_inicio = null, $fecha_fin = null) {
    $sql = "SELECT SUM(monto) as total FROM gastos WHERE 1=1";
    $params = array();
    $types = "";
    
    if ($fecha_inicio) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_inicio;
        $types .= "s";
    }
    
    if ($fecha_fin) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_fin;
        $types .= "s";
    }
    
    $stmt = $conexion->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    return $fila['total'] ?? 0;
}

// Función para obtener resumen mensual filtrado por fechas
function obtenerResumenMensualFiltrado($conexion, $fecha_inicio = null, $fecha_fin = null) {
    $sql = "SELECT 
                DATE_FORMAT(fecha, '%Y-%m') as mes,
                DATE_FORMAT(fecha, '%M %Y') as nombre_mes,
                COUNT(*) as num_gastos,
                SUM(monto) as total_mes
            FROM gastos 
            WHERE 1=1";
    
    $params = array();
    $types = "";
    
    if ($fecha_inicio) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_inicio;
        $types .= "s";
    }
    
    if ($fecha_fin) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_fin;
        $types .= "s";
    }
    
    $sql .= " GROUP BY DATE_FORMAT(fecha, '%Y-%m') ORDER BY mes DESC";
    
    $stmt = $conexion->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    return $stmt->get_result();
}

// Función para obtener datos del gráfico filtrados por fechas
function obtenerGastosMusualesFiltrado($conexion, $fecha_inicio = null, $fecha_fin = null) {
    $sql = "SELECT 
                DATE_FORMAT(fecha, '%Y-%m') as mes, 
                SUM(monto) as total 
            FROM gastos 
            WHERE 1=1";
    
    $params = array();
    $types = "";
    
    if ($fecha_inicio) {
        $sql .= " AND fecha >= ?";
        $params[] = $fecha_inicio;
        $types .= "s";
    } else {
        // Si no hay fecha inicio, usar últimos 12 meses como default
        $sql .= " AND fecha >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)";
    }
    
    if ($fecha_fin) {
        $sql .= " AND fecha <= ?";
        $params[] = $fecha_fin;
        $types .= "s";
    }
    
    $sql .= " GROUP BY DATE_FORMAT(fecha, '%Y-%m') ORDER BY mes ASC";
    
    $stmt = $conexion->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    
    $resultado = $stmt->get_result();
    
    $meses = array();
    $totales = array();
    
    while ($fila = $resultado->fetch_assoc()) {
        $fecha = date_create($fila['mes'] . '-01');
        $nombre_mes = date_format($fecha, 'M Y');
        
        $meses[] = $nombre_mes;
        $totales[] = floatval($fila['total']);
    }
    
    return [
        'meses' => $meses,
        'totales' => $totales
    ];
}

// Procesar filtros de fecha
$fecha_inicio_filtro = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
$fecha_fin_filtro = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;

// Variables para mostrar el filtro activo
$filtro_activo = !empty($fecha_inicio_filtro) || !empty($fecha_fin_filtro);

// Si hay filtros activos, obtener datos filtrados
if ($filtro_activo) {
    $total_gastos_filtrado = obtenerTotalesPorFechas($conexion, $fecha_inicio_filtro, $fecha_fin_filtro);
    $saldo_disponible_filtrado = $presupuesto_total - $total_gastos_filtrado;
    $datos_grafico_filtrado = obtenerGastosMusualesFiltrado($conexion, $fecha_inicio_filtro, $fecha_fin_filtro);
}

// Función para limpiar filtros
if (isset($_GET['limpiar_filtros'])) {
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}
function actualizarComprobante($conexion, $id_gasto, $nueva_ruta_comprobante) {
    // Primero obtenemos el comprobante actual para eliminarlo si existe
    $sql = "SELECT comprobante FROM gastos WHERE id = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_gasto);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($fila = $resultado->fetch_assoc()) {
        $comprobante_anterior = $fila['comprobante'];
        
        // Eliminar el archivo anterior si existe
        if (!empty($comprobante_anterior) && file_exists($comprobante_anterior)) {
            unlink($comprobante_anterior);
        }
        
        // Actualizar con el nuevo comprobante
        $sql_update = "UPDATE gastos SET comprobante = ? WHERE id = ?";
        $stmt_update = $conexion->prepare($sql_update);
        $stmt_update->bind_param("si", $nueva_ruta_comprobante, $id_gasto);
        
        if ($stmt_update->execute()) {
            return true;
        }
    }
    
    return false;
}

// Procesar la subida de comprobante (añadir después del procesamiento de formularios existentes)
if (isset($_POST['subir_comprobante'])) {
    $id_gasto = intval($_POST['id_gasto']);
    $comprobante_nuevo = "";
    
    // Verificar si hay un archivo para subir
    if (isset($_FILES['comprobante_nuevo']) && $_FILES['comprobante_nuevo']['error'] == 0) {
        $dir_subida = 'comprobantes/';
        
        // Crear el directorio si no existe
        if (!file_exists($dir_subida)) {
            mkdir($dir_subida, 0777, true);
        }
        
        $nombre_archivo = uniqid() . '_' . $_FILES['comprobante_nuevo']['name'];
        $ruta_completa = $dir_subida . $nombre_archivo;
        
        // Verificar si es un archivo válido
        $tipos_permitidos = array('jpg', 'jpeg', 'png', 'pdf');
        $extension = strtolower(pathinfo($_FILES['comprobante_nuevo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($extension, $tipos_permitidos)) {
            if (move_uploaded_file($_FILES['comprobante_nuevo']['tmp_name'], $ruta_completa)) {
                // Actualizar el comprobante en la base de datos
                if (actualizarComprobante($conexion, $id_gasto, $ruta_completa)) {
                    $mensaje = "Comprobante actualizado correctamente";
                    $tipo_mensaje = "success";
                } else {
                    $mensaje = "Error al actualizar el comprobante en la base de datos";
                    $tipo_mensaje = "danger";
                    // Eliminar el archivo subido si no se pudo actualizar en BD
                    if (file_exists($ruta_completa)) {
                        unlink($ruta_completa);
                    }
                }
            } else {
                $mensaje = "Error al subir el archivo";
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "Tipo de archivo no permitido. Solo se permiten JPG, JPEG, PNG y PDF";
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "No se seleccionó ningún archivo";
        $tipo_mensaje = "danger";
    }
    
    // Verificar si hay que redirigir a una página específica después de actualizar
    $redireccion = "";
    if (isset($_POST['redirigir_a'])) {
        $partes = explode(',', $_POST['redirigir_a']);
        if (count($partes) == 2) {
            $redireccion = "?" . $partes[0] . "=" . $partes[1];
        }
    }
    
    // Redirigir si es necesario
    if (!empty($redireccion)) {
        header("Location: " . $redireccion . "&mensaje=" . urlencode($mensaje) . "&tipo_mensaje=" . $tipo_mensaje);
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Caja Chica</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="bc-design.css">
    <!-- Chart.js para gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
/* Estilos generales */
/* ESTILOS PREMIUM PARA EL SISTEMA DE CAJA CHICA */

/* Importación de fuentes */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

/* Estilos base y reset */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

/* Estilos generales del body */
body {
    background-color: #f9fafc;
    padding-top: 35px;
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    color: #2d3748;
    line-height: 1.6;
}

/* Contenedor principal */
.container {
    max-width: 1200px;
    padding: 0 20px;
}

/* Estilos para títulos */
h1, h2, h3, h4, h5, h6 {
    font-weight: 600;
    line-height: 1.3;
}

h1.text-center.text-primary {
    font-size: 2.6rem;
    margin-bottom: 1.5rem;
    color: #1a56db !important;
    font-weight: 700;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.05);
    letter-spacing: -0.02em;
    position: relative;
    padding-bottom: 10px;
}

h1.text-center.text-primary:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(90deg, #1a56db, #3182ce);
    border-radius: 2px;
}

/* Estilos para todas las tarjetas */
.card {
    border-radius: 16px;
    border: none;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
    margin-bottom: 28px;
    overflow: hidden;
    background-color: #ffffff;
    width: 1200px;
}

.card:hover {
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.08);
    transform: translateY(-3px);
}

.card-header {
    background-color: #fff;
    border-bottom: 1px solid #f0f4f8;
    padding: 18px 22px;
    font-weight: 600;
    color: #1e293b;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
}

.card-header i {
    margin-right: 10px;
    color: #3182ce;
    font-size: 1.2rem;
}

.card-body {
    padding: 24px;
}

/* Estilos para las tarjetas del dashboard */
.dashboard-card {
    transition: transform 0.35s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.35s cubic-bezier(0.165, 0.84, 0.44, 1);
    border-radius: 16px;
    border: none;
    height: 100%;
    position: relative;
    overflow: hidden;
}

.dashboard-card:before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    transform: translate(50%, -50%);
    z-index: 0;
}

.dashboard-card:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 120px;
    height: 120px;
    background: rgba(255,255,255,0.08);
    border-radius: 50%;
    transform: translate(-50%, 50%);
    z-index: 0;
}

.dashboard-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 30px rgba(0, 0, 0, 0.15);
}

.dashboard-card .card-body {
    padding: 28px;
    position: relative;
    z-index: 1;
}

.dashboard-card h2 {
    font-size: 2.4rem;
    font-weight: 700;
    margin-top: 8px;
    margin-bottom: 0;
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

.dashboard-card h6 {
    font-size: 0.95rem;
    opacity: 0.95;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    font-weight: 500;
}

.dashboard-card .bg-white {
    height: 55px;
    width: 55px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    border-radius: 50%;
    box-shadow: 0 8px 15px rgba(0,0,0,0.15);
}

/* Colores mejorados para las tarjetas */
.bg-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af) !important;
}

.bg-danger {
    background: linear-gradient(135deg, #dc2626, #991b1b) !important;
}

.bg-success {
    background: linear-gradient(135deg, #059669, #065f46) !important;
}

/* Barra de progreso */
.progress {
    height: 14px;
    border-radius: 8px;
    background-color: #e2e8f0;
    margin-top: 15px;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.08);
    overflow: hidden;
}

.progress-bar {
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.15);
    transition: width 0.6s cubic-bezier(0.165, 0.84, 0.44, 1);
    position: relative;
    overflow: hidden;
}

.progress-bar:after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(
        90deg,
        rgba(255,255,255,0) 0%,
        rgba(255,255,255,0.2) 50%,
        rgba(255,255,255,0) 100%
    );
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* Badges */
.badge {
    padding: 7px 12px;
    font-weight: 600;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.08);
    letter-spacing: 0.02em;
    font-size: 0.75rem;
}

/* Tabla de gastos */
.table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    margin-bottom: 0;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: #f8fafc;
}

.table th {
    font-weight: 600;
    color: #334155;
    border-bottom: 2px solid #e2e8f0;
    padding: 16px;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
}

.table td {
    padding: 16px;
    vertical-align: middle;
    border-top: 1px solid #f1f5f9;
    font-size: 0.95rem;
    color: #475569;
}

.table-hover tbody tr:hover {
    background-color: rgba(59, 130, 246, 0.04);
}

/* Estilizar cabecera de tabla responsive */
.table-responsive {
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.03);
    overflow: hidden;
}

/* Botones */
.btn {
    border-radius: 8px;
    font-weight: 500;
    padding: 10px 18px;
    transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    box-shadow: 0 4px 6px rgba(0,0,0,0.07);
    position: relative;
    overflow: hidden;
    font-size: 0.95rem;
}

.btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 7px 14px rgba(0,0,0,0.1);
}

.btn:active {
    transform: translateY(-1px);
}

.btn:after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(255,255,255,0.2);
    transform: scaleX(0);
    transform-origin: right;
    transition: transform 0.3s cubic-bezier(0.19, 1, 0.22, 1);
    z-index: 1;
}

.btn:hover:after {
    transform: scaleX(1);
    transform-origin: left;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.85rem;
    border-radius: 6px;
}

.btn-primary {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    border: none;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    border: none;
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    border: none;
}

.btn-info {
    color: #fff;
    background: linear-gradient(135deg, #06b6d4, #0891b2);
    border: none;
}

.btn-secondary {
    background: linear-gradient(135deg, #64748b, #475569);
    border: none;
    color: #fff;
}

/* Etiquetas */
.tag {
    display: inline-block;
    padding: 5px 12px;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 20px;
    background-color: #dbeafe;
    color: #2563eb;
    margin-right: 6px;
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.1);
    transition: all 0.2s ease;
}

.tag:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 6px rgba(37, 99, 235, 0.15);
}

/* Formularios */
.form-label {
    font-weight: 500;
    margin-bottom: 10px;
    color: #334155;
    display: block;
    font-size: 0.95rem;
}

.form-control {
    border-radius: 8px;
    padding: 12px 16px;
    border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
    font-size: 0.95rem;
    color: #1e293b;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    background-color: #fff;
}

.form-control:focus {
    border-color: #93c5fd;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
    outline: none;
}

.form-control::placeholder {
    color: #94a3b8;
}

.input-group-text {
    background-color: #f8fafc;
    border-color: #e2e8f0;
    color: #64748b;
    font-weight: 500;
    border-radius: 8px;
    padding: 12px 16px;
}

.input-group > :first-child {
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}

.input-group > :last-child {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
}

/* Vista previa del comprobante */
.comprobante-preview {
    max-width: 100%;
    max-height: 650px;
    margin: 0 auto;
    display: block;
    border-radius: 10px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
}

.comprobante-preview:hover {
    transform: scale(1.01);
    box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
}

/* Breadcrumb */
.breadcrumb {
    background-color: transparent;
    padding: 0.75rem 0;
    margin-bottom: 0;
    display: flex;
    flex-wrap: wrap;
}

.breadcrumb-item a {
    color: #3b82f6;
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s ease;
}

.breadcrumb-item a:hover {
    color: #2563eb;
    text-decoration: underline;
}

.breadcrumb-item.active {
    color: #64748b;
    font-weight: 400;
}

.breadcrumb-item + .breadcrumb-item::before {
    color: #94a3b8;
}

/* Gráfico */
.chart-container {
    position: relative;
    height: 380px;
    width: 100%;
    padding: 15px 10px;
}

/* Alertas */
.alert {
    border-radius: 10px;
    padding: 16px 20px;
    border: none;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
}

.alert:before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: 5px;
}

.alert-success {
    background-color: #ecfdf5;
    color: #065f46;
}

.alert-success:before {
    background-color: #10b981;
}

.alert-danger {
    background-color: #fef2f2;
    color: #991b1b;
}

.alert-danger:before {
    background-color: #ef4444;
}

.alert .btn-close {
    box-shadow: none;
    color: inherit;
    opacity: 0.7;
    transition: opacity 0.2s ease;
}

.alert .btn-close:hover {
    opacity: 1;
}

/* Footer */
footer {
    padding: 25px 0;
    margin-top: 40px;
    border-top: 1px solid #e2e8f0;
    color: #64748b;
    text-align: center;
}

footer p {
    margin-bottom: 0;
    font-size: 0.9rem;
}

/* Estilos para iconos */
.fa, .fas, .far, .fab {
    margin-right: 6px;
    vertical-align: middle;
}

/* Estilos para dispositivos móviles */
@media (max-width: 767.98px) {
    body {
        padding-top: 20px;
    }
    
    h1.text-center.text-primary {
        font-size: 1.8rem;
    }
    
    h1.text-center.text-primary:after {
        width: 60px;
        height: 3px;
    }
    
    .dashboard-card .card-body {
        padding: 20px;
    }
    
    .dashboard-card h2 {
        font-size: 1.8rem;
    }
    
    .table th, .table td {
        padding: 12px 10px;
        font-size: 0.85rem;
    }
    
    .btn {
        padding: 8px 14px;
        font-size: 0.9rem;
    }
    
    .card-header {
        padding: 15px 18px;
        font-size: 1rem;
    }
    
    .form-control {
        padding: 10px 14px;
    }
}

/* Animaciones y efectos visuales */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInLeft {
    from { opacity: 0; transform: translateX(-30px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes slideInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

.card {
    animation: fadeIn 0.5s ease-out forwards;
}

.row:nth-child(odd) .card {
    animation: slideInLeft 0.5s ease-out forwards;
}

.row:nth-child(even) .card {
    animation: slideInRight 0.5s ease-out forwards;
}

.alert {
    animation: slideInLeft 0.4s ease-out forwards;
}

/* Scrollbar personalizado */
::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 5px;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 5px;
    transition: all 0.3s ease;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
 :root {
      --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
      --color-hover: rgba(37, 99, 235, 0.08);
      --color-texto: #334155;
      --color-texto-claro: #64748b;
      --color-fondo: #ffffff;
      --color-borde: #e2e8f0;
      --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
      --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
      --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      --radio: 12px;
    }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f0f2f5;
            color: var(--dark-color);
        }
        
        .page-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(rgba(255, 255, 255, 0.1), transparent 70%);
            z-index: 0;
        }
        
        .header-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .header-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            display: inline-flex;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: rgba(58, 110, 165, 0.1);
            color: var(--primary-color);
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #777;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .table-wrapper {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .client-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .client-table th {
            background-color: var(--secondary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        
        .client-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .client-table tr:hover {
            background-color: rgba(58, 110, 165, 0.05);
        }
        
        .client-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-financiamiento {
            background-color: rgba(23, 162, 184, 0.1);
            color: var(--info-color);
        }
        
        .status-reservado {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .status-contado {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background-color: #f5f5f5;
            color: #555;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .action-btn.edit:hover {
            background-color: var(--warning-color);
        }
        
        .action-btn.delete:hover {
            background-color: var(--danger-color);
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }
        
        .pagination {
            display: flex;
            list-style: none;
            gap: 5px;
        }
        
        .pagination-item {
            display: flex;
        }
        
        .pagination-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: white;
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .pagination-link:hover, .pagination-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .footer-section {
            text-align: center;
            margin-top: 50px;
            padding: 20px;
            color: #777;
            font-size: 0.9rem;
        }
        
        .btn-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .fancy-btn {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .primary-btn {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 10px rgba(58, 110, 165, 0.3);
        }
        
        .primary-btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(58, 110, 165, 0.4);
        }
        
        .secondary-btn {
            background-color: white;
            color: var(--dark-color);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
        
        .secondary-btn:hover {
            background-color: #f5f5f5;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }
        
        .search-section {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .search-container {
            display: flex;
            gap: 15px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        .filter-dropdown {
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            transition: all 0.3s;
        }
        
        .filter-dropdown:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .table-wrapper {
                overflow-x: auto;
            }
            
            .header-section h1 {
                font-size: 2rem;
            }
            
            .search-container {
                flex-direction: column;
            }
            
            .btn-container {
                flex-direction: column;
                align-items: center;
            }
        }
        .exquisito_header {
      width: 100%;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 9999;
      transition: var(--transicion);
    }
    
    .divino_contenedor {
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 25px;
    }
    
    .lujoso_navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      height: 85px;
      background-color: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid transparent;
      box-shadow: var(--sombra-suave);
      border-radius: 0 0 var(--radio) var(--radio);
      transition: var(--transicion);
      padding: 0 20px;
    }
    
    /* Efecto al hacer scroll */
    .exquisito_header.scrolled .lujoso_navbar {
      height: 70px;
      background-color: rgba(255, 255, 255, 0.98);
      box-shadow: var(--sombra-media);
      border-bottom: 1px solid var(--color-borde);
    }
    
    /* Área del logo */
    .brillante_logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }
    
    .logo_imagen {
      height: 38px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 34px;
    }
    
    .logo_texto {
      font-size: 22px;
      font-weight: 700;
      color: var(--color-texto);
      letter-spacing: -0.5px;
      transition: var(--transicion);
      position: relative;
    }
    
    .logo_texto span {
      color: var(--color-primario);
    }
    
    .logo_texto::after {
      content: '';
      position: absolute;
      bottom: 0;
      right: -10px;
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--color-acento), var(--color-secundario));
    }
    
    /* Navegación principal */
    .elegante_navegacion {
      display: flex;
      align-items: center;
    }
    
    .majestuoso_menu {
      display: flex;
      list-style: none;
      margin: 120px;
      padding: 0;
    }
    
    .distinguido_item {
      position: relative;
      margin: 0 4px;
    }
    
    .encantador_enlace {
      display: flex;
      align-items: center;
      padding: 8px 18px;
      color: var(--color-texto);
      text-decoration: none;
      font-weight: 500;
      font-size: 15px;
      transition: var(--transicion);
      border-radius: var(--radio);
      position: relative;
      overflow: hidden;
    }
    
    .encantador_enlace:hover {
      color: var(--color-primario);
      background-color: var(--color-hover);
    }
    
    .encantador_enlace.activo {
      color: var(--color-primario);
      font-weight: 600;
      background-color: rgba(37, 99, 235, 0.1);
    }
    
    /* Efecto luminoso en hover */
    .encantador_enlace::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at center, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
      opacity: 0;
      transform: scale(0.8);
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover::before {
      opacity: 1;
      transform: scale(1.5);
    }
    
    /* Indicador debajo de los enlaces */

    
    /* Íconos en enlaces */
    .icono_elegante {
      margin-right: 8px;
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover .icono_elegante {
      transform: translateY(-2px);
    }
    
    /* Botones de acción */
    .fascinante_acciones {
      display: flex;
      align-items: center;
      margin-left: 15px;
    }
    
    .espectacular_boton {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 22px;
      border-radius: var(--radio);
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      transition: var(--transicion);
    }
    
    .boton_secundario {
      background-color: rgba(37, 99, 235, 0.1);
      color: var(--color-primario);
      border: 1px solid transparent;
      margin-right: 12px;
    }
    
    .boton_secundario:hover {
      background-color: rgba(37, 99, 235, 0.2);
      transform: translateY(-2px);
    }
    
    .boton_primario {
      background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
      color: white;
      border: none;
      box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
    }
    
    .boton_primario:hover {
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
      transform: translateY(-2px);
    }
    
    .espectacular_boton svg {
      margin-right: 8px;
    }
    .rower{
        margin-top: 100px;
    }
    /* Decoración para el efecto del menú */
    .deslumbrante_decoracion {
      position: absolute;
      top: -100px;
      left: 0;
      right: 0;
      height: 200px;
      background: radial-gradient(circle at 50% 0, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0) 70%);
      pointer-events: none;
      z-index: -1;
    }
    .text-center{
    margin-top:30px;
    padding-top: 30px;
}
    /* Menú móvil */
    .icono_hamburguesa {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      padding: 5px;
      z-index: 100;
    }
    
    .hamburguesa_linea {
      display: block;
      width: 25px;
      height: 3px;
      margin: 5px 0;
      background-color: var(--color-texto);
      border-radius: 3px;
      transition: var(--transicion);
    }
    .table th {
            border-top: none;
            font-weight: 600;
            background-color: #f8f9fa;
        }
        
        .tag {
            background-color: #e3f2fd;
            color: #1976d2;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.875em;
            font-weight: 500;
        }
        
        .btn-sm {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
        }
        
        .text-nowrap {
            white-space: nowrap;
        }
        
        .modal-body .alert {
            border-left: 4px solid #17a2b8;
        }
        
        .table-responsive {
            border-radius: 0.375rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .btn-warning {
            background-color: #ffc107;
            border-color: #ffc107;
            color: #000;
        }
        
        .btn-warning:hover {
            background-color: #ffca2c;
            border-color: #ffc720;
            color: #000;
        }
    
    /* Media queries para responsividad */
    @media (max-width: 1024px) {
      .encantador_enlace {
        padding: 8px 14px;
        font-size: 14px;
      }
      
      .espectacular_boton {
        padding: 9px 16px;
        font-size: 13px;
      }
    }
    
    @media (max-width: 900px) {
      .icono_hamburguesa {
        display: block;
      }
      
      .elegante_navegacion {
        position: fixed;
        top: 0;
        right: 0;
        width: 300px;
        height: 100vh;
        background-color: #000;
        box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
        flex-direction: column;
        justify-content: flex-start;
        padding: 100px 30px 30px;
        transform: translateX(100%);
        transition: var(--transicion);
        z-index: 90;
      }
      
      .elegante_navegacion.menu_visible {
        transform: translateX(0);
      }
      
      .majestuoso_menu {
        flex-direction: column;
        width: 100%;
      }
      
      .distinguido_item {
        margin: 8px 0;
        width: 100%;
      }
      
      .encantador_enlace {
        width: 100%;
        padding: 12px 18px;
        font-size: 16px;
      }
      
      .fascinante_acciones {
        flex-direction: column;
        width: 100%;
        margin-left: 0;
        margin-top: 20px;
      }
      
      .espectacular_boton {
        width: 100%;
        margin-right: 0;
        margin-bottom: 12px;
        padding: 12px 18px;
      }
      
      /* Animación hamburguesa a X */
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
        opacity: 0;
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -8px);
      }
      
      /* Overlay para cerrar el menú al hacer clic fuera */
      .discreto_overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(3px);
        opacity: 0;
        visibility: hidden;
        transition: var(--transicion);
        z-index: 80;
      }
      
      .discreto_overlay.visible {
        opacity: 1;
        visibility: visible;
      }
    }
    
    @media (max-width: 480px) {
      .logo_imagen {
        height: 32px;
      }
      
      .logo_texto {
        font-size: 18px;
      }
    }
    
    /* Animaciones */
    @keyframes suavePulso {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .animacion_pulso {
      animation: suavePulso 2s infinite;
    }

    /* ── BC Design overrides ── */
    body { background: linear-gradient(135deg,#FFF5FB,#FFF0F8,#f8f4ff) !important; font-family:'Inter',sans-serif !important; }
    .card-header { background: linear-gradient(135deg,#7B2D8B,#4A1A57) !important; color:#fff !important; border-bottom:none !important; padding:0.6rem 1rem !important; font-size:0.88rem !important; }
    .card-header * { color:#fff !important; }
    .card-header.bg-info { background: linear-gradient(135deg,#0891b2,#0e7490) !important; }
    .dashboard-card.bg-primary { background: linear-gradient(135deg,#7B2D8B,#4A1A57) !important; border:none !important; }
    .card { border:1px solid rgba(123,45,139,0.18) !important; border-radius:12px !important; box-shadow:0 2px 10px rgba(0,0,0,0.07) !important; overflow:hidden; }
    .card-body { padding:0.85rem !important; }
    .bg-primary { background: linear-gradient(135deg,#7B2D8B,#4A1A57) !important; }
    .modal-header { background:linear-gradient(135deg,#7B2D8B,#D91E6C) !important; border-bottom:none !important; }
    .modal-content { border-radius:12px !important; overflow:hidden; }
    table thead { background:linear-gradient(135deg,#7B2D8B,#D91E6C) !important; }
    table thead th { color:#fff !important; font-weight:700 !important; border:none !important; }
    tbody tr:hover { background:rgba(233,30,140,0.04) !important; }
    .btn-primary { background:linear-gradient(135deg,#E91E8C,#D91E6C) !important; border:none !important; border-radius:10px !important; }
    .btn-success { background:linear-gradient(135deg,#10b981,#059669) !important; border:none !important; border-radius:10px !important; }
    .btn-danger { background:linear-gradient(135deg,#ef4444,#dc2626) !important; border:none !important; border-radius:10px !important; }
    .exquisito_header { background:linear-gradient(135deg,#7B2D8B 0%,#4A1A57 55%,#D91E6C 100%) !important; }
    </style>

    <!-- ── BC Design System Override · Caja Chica ────────────────────── -->
    <style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');
*{box-sizing:border-box;}
body{font-family:'Inter','Segoe UI',sans-serif!important;background:#f5f7fa!important;padding-top:0!important;}

/* ── Navbar compacto ── */
.exquisito_header{
  background:linear-gradient(135deg,#4A1A57 0%,#7B2D8B 60%,#E91E8C 100%)!important;
  position:sticky!important;top:0!important;z-index:9999!important;
  box-shadow:0 2px 8px rgba(74,26,87,.35)!important;
}
.divino_contenedor{max-width:100%!important;margin:0!important;padding:0 12px!important;}
.lujoso_navbar{
  display:flex!important;align-items:center!important;height:40px!important;
  background:transparent!important;box-shadow:none!important;border-radius:0!important;
  border:none!important;padding:0!important;
}
.logo_imagen{height:24px!important;margin-right:7px!important;filter:brightness(0) invert(1)!important;}
.logo_texto{font-size:.78rem!important;color:#fff!important;font-weight:700!important;}
.logo_texto span{color:#ffd700!important;}
.logo_texto::after{display:none!important;}
.majestuoso_menu{
  display:flex!important;list-style:none!important;
  margin:0 0 0 14px!important;padding:0!important;gap:0!important;
}
.distinguido_item{margin:0!important;}
.encantador_enlace{
  padding:3px 8px!important;font-size:.68rem!important;
  color:rgba(255,255,255,.80)!important;border-radius:12px!important;
  font-weight:500!important;text-decoration:none!important;
  display:flex!important;align-items:center!important;gap:3px!important;
}
.encantador_enlace:hover,.encantador_enlace.activo{
  color:#fff!important;background:rgba(255,255,255,.16)!important;
}
.encantador_enlace::before,.encantador_enlace::after{display:none!important;}
.icono_elegante{width:11px!important;height:11px!important;margin-right:2px!important;}
.fascinante_acciones{margin-left:auto!important;}
.deslumbrante_decoracion{display:none!important;}
.icono_hamburguesa{display:none!important;}

/* ── Layout ── */
.rower{margin-top:6px!important;}
.container{max-width:1100px!important;padding:6px 12px!important;}
.text-center{margin-top:2px!important;padding-top:0!important;}
h1.text-center.text-primary{
  font-size:.92rem!important;color:#7B2D8B!important;
  font-weight:700!important;margin-bottom:6px!important;padding-bottom:0!important;
}
h1.text-center.text-primary::after{display:none!important;}

/* ── Cards ── */
.card{
  border-radius:10px!important;border:1px solid rgba(123,45,139,.16)!important;
  box-shadow:none!important;margin-bottom:8px!important;
  animation:none!important;transition:none!important;width:auto!important;
}
.card:hover{transform:none!important;box-shadow:0 3px 10px rgba(0,0,0,.08)!important;}
.card-header{
  background:linear-gradient(135deg,#3D1054,#7B2D8B)!important;
  color:#fff!important;border-bottom:none!important;
  padding:7px 12px!important;font-size:.78rem!important;font-weight:700!important;
  display:flex!important;align-items:center!important;
}
.card-header *{color:#fff!important;}
.card-header i{margin-right:5px!important;color:#ffd700!important;font-size:.82rem!important;}
.card-header.bg-info{background:linear-gradient(135deg,#0891b2,#0e7490)!important;}
.card-body{padding:9px 11px!important;}

/* Dashboard cards compactas */
.dashboard-card{border-radius:10px!important;}
.dashboard-card::before,.dashboard-card::after{display:none!important;}
.dashboard-card:hover{transform:none!important;box-shadow:0 3px 10px rgba(0,0,0,.09)!important;}
.dashboard-card .card-body{padding:10px 12px!important;z-index:1!important;position:relative!important;}
.dashboard-card h2{font-size:1.28rem!important;font-weight:800!important;margin-top:3px!important;margin-bottom:0!important;text-shadow:none!important;}
.dashboard-card h6{font-size:.65rem!important;opacity:.9!important;letter-spacing:.5px!important;font-weight:600!important;}
.dashboard-card .bg-white{
  width:32px!important;height:32px!important;font-size:.85rem!important;
  border-radius:50%!important;display:flex!important;align-items:center!important;
  justify-content:center!important;box-shadow:0 3px 8px rgba(0,0,0,.12)!important;
}
.bg-primary{background:linear-gradient(135deg,#7B2D8B,#4A1A57)!important;}
.bg-danger{background:linear-gradient(135deg,#ef4444,#dc2626)!important;}
.bg-success{background:linear-gradient(135deg,#10b981,#059669)!important;}
.bg-warning{background:linear-gradient(135deg,#f59e0b,#d97706)!important;}

/* Progress */
.progress{height:7px!important;border-radius:4px!important;margin-top:5px!important;background:#e9d5ff!important;}
.progress-bar{border-radius:4px!important;box-shadow:none!important;}
.progress-bar::after{display:none!important;}

/* Badges */
.badge{font-size:.66rem!important;padding:2px 7px!important;border-radius:9px!important;box-shadow:none!important;}
.badge.bg-primary{background:#7B2D8B!important;}
.badge.bg-info{background:#0891b2!important;}
.badge.bg-secondary{background:#64748b!important;}

/* ── Tabla ── */
.table-responsive{
  border-radius:8px!important;overflow:hidden!important;
  box-shadow:none!important;max-height:320px;overflow-y:auto;
}
.table{border-collapse:collapse!important;width:100%!important;margin-bottom:0!important;}
.table th{
  font-size:.66rem!important;padding:7px 9px!important;
  font-weight:700!important;text-transform:uppercase!important;letter-spacing:.5px!important;
  background:#3D1054!important;color:#fff!important;border:none!important;
  position:sticky!important;top:0!important;z-index:5!important;
  border-right:1px solid rgba(255,255,255,.22)!important;
}
.table td{
  font-size:.76rem!important;padding:7px 9px!important;
  border-bottom:1px solid #e5e7eb!important;vertical-align:middle!important;
  border-top:none!important;color:#374151!important;
}
.table-striped tbody tr:nth-of-type(odd){background:#fff!important;}
.table-striped tbody tr:nth-of-type(even){background:#f9f5ff!important;}
.table-hover tbody tr:hover{background:#ede8fa!important;box-shadow:inset 3px 0 0 #7B2D8B!important;}
.table tfoot td{
  font-size:.76rem!important;padding:7px 9px!important;
  background:#f3e8ff!important;font-weight:700!important;border-top:1.5px solid #c4b5fd!important;
}
.table-light{background:transparent!important;}

/* ── Botones ── */
.btn{
  border-radius:7px!important;font-size:.77rem!important;
  padding:5px 11px!important;font-weight:700!important;
  box-shadow:none!important;transition:opacity .2s!important;
  letter-spacing:0!important;text-transform:none!important;
}
.btn:hover{transform:none!important;box-shadow:none!important;opacity:.85!important;}
.btn::after,.btn-primary::before,.btn-success::before,.btn-danger::before{display:none!important;}
.btn-primary{background:linear-gradient(135deg,#7B2D8B,#4A1A57)!important;border:none!important;color:#fff!important;}
.btn-success{background:linear-gradient(135deg,#10b981,#059669)!important;border:none!important;color:#fff!important;}
.btn-danger{background:linear-gradient(135deg,#ef4444,#dc2626)!important;border:none!important;color:#fff!important;}
.btn-secondary{background:linear-gradient(135deg,#64748b,#475569)!important;border:none!important;color:#fff!important;}
.btn-info{background:linear-gradient(135deg,#0891b2,#0e7490)!important;border:none!important;color:#fff!important;}
.btn-warning{background:linear-gradient(135deg,#f59e0b,#d97706)!important;border:none!important;color:#fff!important;}
.btn-outline-secondary{background:transparent!important;border:1.5px solid rgba(100,116,139,.4)!important;color:#475569!important;}
.btn-outline-info{background:transparent!important;border:1.5px solid rgba(8,145,178,.4)!important;color:#0891b2!important;}
.btn-sm{padding:3px 8px!important;font-size:.70rem!important;border-radius:5px!important;}

/* ── Formularios ── */
.form-label{font-size:.73rem!important;font-weight:600!important;margin-bottom:3px!important;color:#4A1A57!important;display:block!important;}
.form-control{
  padding:5px 8px!important;font-size:.78rem!important;
  border-radius:6px!important;border:1.5px solid rgba(123,45,139,.20)!important;
  box-shadow:none!important;color:#1e293b!important;background:#fff!important;
}
.form-control:focus{border-color:#7B2D8B!important;box-shadow:none!important;outline:none!important;}
.form-control::placeholder{color:#94a3b8!important;font-size:.73rem!important;}
.form-text{font-size:.68rem!important;color:#64748b!important;margin-top:2px!important;}
.input-group-text{
  padding:5px 8px!important;font-size:.78rem!important;
  border:1.5px solid rgba(123,45,139,.20)!important;
  background:#f9f5ff!important;color:#7B2D8B!important;font-weight:700!important;
}
.mb-3{margin-bottom:7px!important;}
.row.g-3{--bs-gutter-y:7px;--bs-gutter-x:9px;}

/* ── Alertas ── */
.alert{
  padding:6px 11px!important;font-size:.76rem!important;
  border-radius:7px!important;margin-bottom:7px!important;
  animation:none!important;display:flex;align-items:center;
}
.alert::before{display:none!important;}
.alert-success{background:rgba(16,185,129,.09)!important;color:#065f46!important;border:none!important;border-left:4px solid #10b981!important;}
.alert-danger{background:rgba(239,68,68,.08)!important;color:#7f1d1d!important;border:none!important;border-left:4px solid #ef4444!important;}
.alert-info{background:rgba(8,145,178,.07)!important;color:#0e7490!important;border:none!important;border-left:4px solid #0891b2!important;}
.alert-warning{background:rgba(245,158,11,.08)!important;color:#92400e!important;border:none!important;border-left:4px solid #f59e0b!important;}

/* ── Modal ── */
.modal-header{background:linear-gradient(135deg,#3D1054,#E91E8C)!important;border-bottom:none!important;padding:9px 13px!important;}
.modal-title{font-size:.86rem!important;font-weight:700!important;color:#fff!important;}
.modal-content{border-radius:12px!important;overflow:hidden!important;border:none!important;box-shadow:0 20px 50px rgba(0,0,0,.22)!important;}
.modal-body{padding:11px 13px!important;}
.modal-footer{padding:8px 13px!important;border-top:1px solid #e5e7eb!important;}
.btn-close{filter:invert(1)!important;}

/* Tags */
.tag{background:#ede8fa!important;color:#7B2D8B!important;font-size:.66rem!important;padding:2px 7px!important;border-radius:9px!important;box-shadow:none!important;}

/* Gráfico */
.chart-container{height:190px!important;padding:5px 4px!important;}

/* Footer */
footer{padding:7px 0!important;margin-top:7px!important;font-size:.68rem!important;border-top:1px solid #e5e7eb!important;}

/* Espaciados */
.row.mb-4{margin-bottom:9px!important;}
.mb-4{margin-bottom:9px!important;}
.mt-4{margin-top:9px!important;}
.mt-3{margin-top:7px!important;}
.py-4{padding-top:7px!important;padding-bottom:7px!important;}
.col-md-6.mb-3{margin-bottom:6px!important;}
.d-flex.gap-2{gap:6px!important;}

/* Breadcrumb */
.breadcrumb{background:transparent!important;padding:0!important;margin:0!important;font-size:.72rem!important;}
.breadcrumb-item a{color:#E91E8C!important;text-decoration:none!important;}
.breadcrumb-item.active{color:#64748b!important;}

/* Scrollbar */
::-webkit-scrollbar{width:5px;height:5px;}
::-webkit-scrollbar-track{background:#f1f5f9;border-radius:3px;}
::-webkit-scrollbar-thumb{background:#c4b5fd;border-radius:3px;}
::-webkit-scrollbar-thumb:hover{background:#a78bfa;}
    </style>
</head>
<body>
       <header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="loginguindales.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="LOGO-LEON.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
        </a>
        
        <button class="icono_hamburguesa" id="boton_menu">
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
        </button>
        
        <div class="discreto_overlay" ></div>
        
        <div class="elegante_navegacion" id="nav_principal">
          <ul class="majestuoso_menu">

            </li>
            <li class="distinguido_item">
              <a href="clientes" class="encantador_enlace activo">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                GUINDALES
              </a>
            </li>


            <li class="distinguido_item">
              <a href="cobranzA" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
        <line x1="12" y1="16" x2="12" y2="16"></line>
        <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
        <path d="M2 10h20"></path>
      </svg>
                PEDREGRAL
              </a>
            </li>
            <li class="distinguido_item">
              <a href="ingresos" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                MITO
              </a>
            </li>
            <li class="distinguido_item">
              <a href="egresos" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                SICAYA
              </a>
            </li>
            <li class="distinguido_item">
              <a href="flujo_caja" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 PILCOMAYO
              </a>
            </li>
            <li class="distinguido_item">
  <a href="losguindalesdocumentos" class="encantador_enlace  ">
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 4h16v16H4z" stroke="none"/>
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
    </svg>
    PILCOMAYO CONDOMINIO
  </a>
</li>
          </ul>
          
          <div class="fascinante_acciones">
            
          </div>
        </div>
      </nav>
    </div>
    <div class="deslumbrante_decoracion"></div>
  </header>
 
    <div class="container">
         <div class="rower">
    <div class="col-md-12">
        <div class="card border-info">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                   
                    <?php if($filtro_activo): ?>
                      
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="get" action="" class="row g-3">
                    <div class="col-md-4">
                        <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" 
                               value="<?php echo htmlspecialchars($fecha_inicio_filtro ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="fecha_fin" class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" 
                               value="<?php echo htmlspecialchars($fecha_fin_filtro ?? ''); ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-info">
                            <i class="fas fa-search me-1"></i>Filtrar
                        </button>
                        <?php if($filtro_activo): ?>
                            <a href="?limpiar_filtros=1" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Limpiar
                            </a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-info" onclick="establecerFiltrosRapidos('mes_actual')">
                            Este Mes
                        </button>
                        <button type="button" class="btn btn-outline-info" onclick="establecerFiltrosRapidos('mes_anterior')">
                            Mes Anterior
                        </button>
                    </div>
                </form>
                
                <?php if($filtro_activo): ?>
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <strong>Filtro Activo:</strong>
                            <?php
                            if($fecha_inicio_filtro && $fecha_fin_filtro) {
                                echo "Desde " . date('d/m/Y', strtotime($fecha_inicio_filtro)) . 
                                     " hasta " . date('d/m/Y', strtotime($fecha_fin_filtro));
                            } elseif($fecha_inicio_filtro) {
                                echo "Desde " . date('d/m/Y', strtotime($fecha_inicio_filtro));
                            } elseif($fecha_fin_filtro) {
                                echo "Hasta " . date('d/m/Y', strtotime($fecha_fin_filtro));
                            }
                            ?>
                            - <strong>Total Gastos Filtrados:</strong> S/<?php echo formatoMoneda($total_gastos_filtrado ?? 0); ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard modificado para mostrar datos filtrados -->
<?php if($filtro_activo): ?>
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card dashboard-card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title">Presupuesto Total</h6>
                        <h2 class="mb-0">S/<?php echo formatoMoneda($presupuesto_total); ?></h2>
                        <small>Sin cambios por filtro</small>
                    </div>
                    <div class="bg-white p-2 rounded-circle text-primary">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card bg-danger text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title">Gastos Filtrados</h6>
                        <h2 class="mb-0">S/<?php echo formatoMoneda($total_gastos_filtrado); ?></h2>
                        <small>En el período seleccionado</small>
                    </div>
                    <div class="bg-white p-2 rounded-circle text-danger">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card dashboard-card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="card-title">% del Presupuesto</h6>
                        <h2 class="mb-0"><?php echo round(($total_gastos_filtrado / $presupuesto_total) * 100, 1); ?>%</h2>
                        <small>En el período filtrado</small>
                    </div>
                    <div class="bg-white p-2 rounded-circle text-warning">
                        <i class="fas fa-percentage"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tabla de gastos filtrada -->
<?php if($filtro_activo): ?>
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>Gastos Filtrados
            <span class="badge bg-primary ms-2">
                <?php 
                $gastos_filtrados = obtenerGastosPorFechas($conexion, $fecha_inicio_filtro, $fecha_fin_filtro);
                echo $gastos_filtrados->num_rows; 
                ?> registros
            </span>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Detalle</th>
                        <th>Proyecto</th>
                        <th>Responsable</th>
                        <th>Monto</th>
                        <th>Comprobante</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Reiniciar el cursor de la consulta
                    $gastos_filtrados = obtenerGastosPorFechas($conexion, $fecha_inicio_filtro, $fecha_fin_filtro);
                    if ($gastos_filtrados->num_rows > 0) {
                        while ($gasto = $gastos_filtrados->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . date('d/m/Y', strtotime($gasto['fecha'])) . '</td>';
                            echo '<td>' . htmlspecialchars($gasto['detalle']) . '</td>';
                            echo '<td><span class="badge bg-secondary">' . htmlspecialchars($gasto['proyecto']) . '</span></td>';
                            echo '<td>' . htmlspecialchars($gasto['responsable']) . '</td>';
                            echo '<td class="fw-bold">S/' . formatoMoneda($gasto['monto']) . '</td>';
                            echo '<td>';
                            if (!empty($gasto['comprobante'])) {
                                echo '<a href="?ver_comprobante=' . $gasto['id'] . '" class="btn btn-sm btn-info" title="Ver comprobante">
                                        <i class="fas fa-eye"></i>
                                      </a>';
                            } else {
                                echo '<span class="badge bg-secondary">No disponible</span>';
                            }
                            echo '</td>';
                            echo '<td>
                                    <a href="?eliminar=' . $gasto['id'] . '" class="btn btn-sm btn-danger" 
                                       onclick="return confirm(\'¿Está seguro de eliminar este registro?\')"
                                       title="Eliminar gasto">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                  </td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="7" class="text-center text-muted">No hay gastos en el período seleccionado</td></tr>';
                    }
                    ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Total:</td>
                        <td class="fw-bold text-danger">S/<?php echo formatoMoneda($total_gastos_filtrado); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Resumen mensual filtrado -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Resumen Mensual (Período Filtrado)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Mes</th>
                        <th>Cantidad de Gastos</th>
                        <th>Total</th>
                        <th>% del Total Filtrado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $resumen_filtrado = obtenerResumenMensualFiltrado($conexion, $fecha_inicio_filtro, $fecha_fin_filtro);
                    if ($resumen_filtrado->num_rows > 0) {
                        while ($mes = $resumen_filtrado->fetch_assoc()) {
                            $porcentaje_mes = ($total_gastos_filtrado > 0) ? ($mes['total_mes'] / $total_gastos_filtrado) * 100 : 0;
                            echo '<tr>';
                            echo '<td>' . ucfirst($mes['nombre_mes']) . '</td>';
                            echo '<td><span class="badge bg-info">' . $mes['num_gastos'] . ' gastos</span></td>';
                            echo '<td class="fw-bold">S/' . formatoMoneda($mes['total_mes']) . '</td>';
                            echo '<td>
                                    <div class="d-flex align-items-center">
                                        <div class="progress me-2" style="width: 100px; height: 20px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: ' . round($porcentaje_mes, 1) . '%" 
                                                 aria-valuenow="' . round($porcentaje_mes, 1) . '" 
                                                 aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <span class="small">' . round($porcentaje_mes, 1) . '%</span>
                                    </div>
                                  </td>';
                            echo '</tr>';
                        }
                    } else {
                        echo '<tr><td colspan="4" class="text-center text-muted">No hay datos en el período seleccionado</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
        <div class="row mb-4">
            <div class="col-md-12">
                <h1 class="text-center text-primary mb-3">Sistema de Gestión de Caja Chica</h1>
                
                <?php if(isset($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>
                
                <?php if($modo_visualizacion): ?>
                <div class="card">
                    <div class="card-header">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="?">Inicio</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Ver Comprobante</li>
                            </ol>
                        </nav>
                    </div>
                    <div class="card-body text-center">
                        <h5 class="card-title mb-4">Visualización de Comprobante</h5>
                        <?php
                        $extension = strtolower(pathinfo($comprobante_actual, PATHINFO_EXTENSION));
                        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                            echo '<img src="' . $comprobante_actual . '" class="comprobante-preview" alt="Comprobante">';
                        } elseif ($extension === 'pdf') {
                            echo '<embed src="' . $comprobante_actual . '" type="application/pdf" width="100%" height="500px" />';
                        } else {
                            echo '<div class="alert alert-warning">No se puede previsualizar este tipo de archivo.</div>';
                        }
                        ?>
                        <div class="mt-3">
                            <a href="?descargar=<?php echo basename($comprobante_actual); ?>" class="btn btn-success"><i class="fas fa-download"></i> Descargar</a>
                            <a href="?" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Dashboard de Resumen -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card dashboard-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title">Presupuesto Total</h6>
                                        <h2 class="mb-0">S/<?php echo formatoMoneda($presupuesto_total); ?></h2>
                                    </div>
                                    <div class="bg-white p-2 rounded-circle text-primary">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card dashboard-card bg-danger text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title">Total Gastos</h6>
                                        <h2 class="mb-0">S/<?php echo formatoMoneda($total_gastos); ?></h2>
                                    </div>
                                    <div class="bg-white p-2 rounded-circle text-danger">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card dashboard-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="card-title">Saldo Disponible</h6>
                                        <h2 class="mb-0">S/<?php echo formatoMoneda($saldo_disponible); ?></h2>
                                    </div>
                                    <div class="bg-white p-2 rounded-circle text-success">
                                        <i class="fas fa-wallet"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Uso del Presupuesto</h5>
                                <span class="badge bg-<?php echo ($porcentaje_utilizado > 90) ? 'danger' : (($porcentaje_utilizado > 70) ? 'warning' : 'info'); ?>">
                                    <?php echo round($porcentaje_utilizado, 1); ?>%
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="progress">
                                    <div class="progress-bar bg-<?php echo ($porcentaje_utilizado > 90) ? 'danger' : (($porcentaje_utilizado > 70) ? 'warning' : 'primary'); ?>" 
                                         role="progressbar" 
                                         style="width: <?php echo $porcentaje_utilizado; ?>%" 
                                         aria-valuenow="<?php echo $porcentaje_utilizado; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de gastos mensuales -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Gastos por Mes</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="gastosMensualesChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Formulario para agregar presupuesto -->
                    <div class="col-md-5">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Agregar Presupuesto</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" action="">
                                    <div class="mb-3">
                                        <label for="monto_presupuesto" class="form-label">Monto a agregar</label>
                                        <div class="input-group">
                                            <span class="input-group-text">S/</span>
                                            <input type="number" step="0.01" min="0.01" class="form-control" id="monto_presupuesto" name="monto_presupuesto" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="agregar_presupuesto" class="btn btn-primary"><i class="fas fa-save me-2"></i>Agregar Fondos</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Formulario para registrar gastos -->
                    <div class="col-md-7">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Registrar Gasto</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" action="" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="fecha" class="form-label">Fecha</label>
                                            <input type="date" class="form-control" id="fecha" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="monto" class="form-label">Monto</label>
                                            <div class="input-group">
                                                <span class="input-group-text">S/</span>
                                                <input type="number" step="0.01" min="0.01" class="form-control" id="monto" name="monto" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="detalle" class="form-label">Detalle</label>
                                        <input type="text" class="form-control" id="detalle" name="detalle" required>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="proyecto" class="form-label">Proyecto</label>
                                            <input type="text" class="form-control" id="proyecto" name="proyecto" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="responsable" class="form-label">Responsable</label>
                                            <input type="text" class="form-control" id="responsable" name="responsable" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="observacion" class="form-label">Observación</label>
                                        <textarea class="form-control" id="observacion" name="observacion" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="comprobante" class="form-label">Comprobante</label>
                                        <input type="file" class="form-control" id="comprobante" name="comprobante">
                                        <div class="form-text">Formatos permitidos: JPG, JPEG, PNG, PDF</div>
                                    </div>
                                    <button type="submit" name="registrar_gasto" class="btn btn-success"><i class="fas fa-save me-2"></i>Registrar Gasto</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Listado de Gastos -->
                <div class="card mt-4" style="display: none">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Historial de Gastos</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Detalle</th>
                                        <th>Proyecto</th>
                                        <th>Responsable</th>
                                        <th>Monto</th>
                                        <th>Comprobante</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $gastos = obtenerGastos($conexion);
                                    if ($gastos->num_rows > 0) {
                                        while ($gasto = $gastos->fetch_assoc()) {
                                            echo '<tr>';
                                            echo '<td>' . date('d/m/Y', strtotime($gasto['fecha'])) . '</td>';
                                            echo '<td>' . htmlspecialchars($gasto['detalle']) . '</td>';
                                            echo '<td><span class="tag">' . htmlspecialchars($gasto['proyecto']) . '</span></td>';
                                            echo '<td>' . htmlspecialchars($gasto['responsable']) . '</td>';
                                            echo '<td>S/' . formatoMoneda($gasto['monto']) . '</td>';
                                            echo '<td>';
                                            if (!empty($gasto['comprobante'])) {
                                                echo '<a href="?ver_comprobante=' . $gasto['id'] . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>';
                                            } else {
                                                echo '<span class="badge bg-secondary">No disponible</span>';
                                            }
                                            echo '</td>';
                                            echo '<td>
                                                    <a href="?eliminar=' . $gasto['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'¿Está seguro de eliminar este registro?\')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                  </td>';
                                            echo '</tr>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="7" class="text-center">No hay gastos registrados</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if(!$modo_visualizacion && !$ver_mes): ?>
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Resumen por Mes</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Mes</th>
                                <th>Cantidad de Gastos</th>
                                <th>Total</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $gastos_por_mes = obtenerGastosPorMes($conexion);
                            if ($gastos_por_mes->num_rows > 0) {
                                while ($mes = $gastos_por_mes->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td>' . ucfirst($mes['nombre_mes']) . '</td>';
                                    echo '<td>' . $mes['num_gastos'] . ' gastos</td>';
                                    echo '<td>S/' . formatoMoneda($mes['total_mes']) . '</td>';
                                    echo '<td>
                                            <a href="?ver_mes=' . $mes['mes'] . '" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> Ver detalle
                                            </a>
                                        </td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="4" class="text-center">No hay gastos registrados</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Vista de gastos de un mes específico -->
<?php if($ver_mes): ?>
<div class="container-fluid py-4">
        <!-- Mensajes de alerta -->
        <?php if (isset($mensaje)): ?>
        <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensaje); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Vista de gastos de un mes específico ACTUALIZADA -->
        <?php if($ver_mes): ?>
        <div class="card mt-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="?">Inicio</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Gastos de <?php echo ucfirst($nombre_mes_actual); ?></li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <span class="badge bg-primary">Total: S/<?php echo formatoMoneda($total_gastos_mes); ?></span>
                </div>
            </div>
            <div class="card-body">
                <h5 class="card-title mb-4">Gastos de <?php echo ucfirst($nombre_mes_actual); ?></h5>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Detalle</th>
                                <th>Proyecto</th>
                                <th>Responsable</th>
                                <th>Monto</th>
                                <th>Comprobante</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($gastos_del_mes->num_rows > 0) {
                                while ($gasto = $gastos_del_mes->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td>' . date('d/m/Y', strtotime($gasto['fecha'])) . '</td>';
                                    echo '<td>' . htmlspecialchars($gasto['detalle']) . '</td>';
                                    echo '<td><span class="tag">' . htmlspecialchars($gasto['proyecto']) . '</span></td>';
                                    echo '<td>' . htmlspecialchars($gasto['responsable']) . '</td>';
                                    echo '<td>S/' . formatoMoneda($gasto['monto']) . '</td>';
                                    echo '<td>';
                                    if (!empty($gasto['comprobante'])) {
                                        echo '<a href="?ver_comprobante=' . $gasto['id'] . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>';
                                    } else {
                                        echo '<span class="badge bg-secondary">No disponible</span>';
                                    }
                                    echo '</td>';
                                    echo '<td class="text-nowrap">
                                            <button class="btn btn-sm btn-warning me-1" onclick="abrirModalComprobante(' . $gasto['id'] . ', \'ver_mes,' . $ver_mes . '\')" title="Subir/Actualizar comprobante">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                            <a href="?eliminar=' . $gasto['id'] . '&redirigir=ver_mes,' . $ver_mes . '" class="btn btn-sm btn-danger" onclick="return confirm(\'¿Está seguro de eliminar este registro?\')" title="Eliminar gasto">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="7" class="text-center">No hay gastos registrados en este mes</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <a href="?" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Modal para subir/actualizar comprobante -->
        <div class="modal fade" id="modalComprobante" tabindex="-1" aria-labelledby="modalComprobanteLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalComprobanteLabel">
                            <i class="fas fa-upload me-2"></i>Subir/Actualizar Comprobante
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="modal-body">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Tipos permitidos:</strong> JPG, JPEG, PNG, PDF<br>
                                <strong>Nota:</strong> Si ya existe un comprobante, será reemplazado por el nuevo archivo.
                            </div>
                            
                            <div class="mb-3">
                                <label for="comprobante_nuevo" class="form-label">
                                    <i class="fas fa-file me-2"></i>Seleccionar archivo
                                </label>
                                <input type="file" class="form-control" id="comprobante_nuevo" name="comprobante_nuevo" 
                                       accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                            
                            <input type="hidden" id="id_gasto_modal" name="id_gasto" value="">
                            <input type="hidden" id="redirigir_modal" name="redirigir_a" value="">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="fas fa-times me-2"></i>Cancelar
                            </button>
                            <button type="submit" name="subir_comprobante" class="btn btn-primary">
                                <i class="fas fa-upload me-2"></i>Subir Comprobante
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Listado de Gastos ACTUALIZADO (para la vista principal) -->
        <div class="card mt-4" style="<?php echo ($modo_visualizacion || $ver_mes) ? 'display: none' : ''; ?>">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Historial de Gastos</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Detalle</th>
                                <th>Proyecto</th>
                                <th>Responsable</th>
                                <th>Monto</th>
                                <th>Comprobante</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $gastos = obtenerGastos($conexion);
                            if ($gastos->num_rows > 0) {
                                while ($gasto = $gastos->fetch_assoc()) {
                                    echo '<tr>';
                                    echo '<td>' . date('d/m/Y', strtotime($gasto['fecha'])) . '</td>';
                                    echo '<td>' . htmlspecialchars($gasto['detalle']) . '</td>';
                                    echo '<td><span class="tag">' . htmlspecialchars($gasto['proyecto']) . '</span></td>';
                                    echo '<td>' . htmlspecialchars($gasto['responsable']) . '</td>';
                                    echo '<td>S/' . formatoMoneda($gasto['monto']) . '</td>';
                                    echo '<td>';
                                    if (!empty($gasto['comprobante'])) {
                                        echo '<a href="?ver_comprobante=' . $gasto['id'] . '" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>';
                                    } else {
                                        echo '<span class="badge bg-secondary">No disponible</span>';
                                    }
                                    echo '</td>';
                                    echo '<td class="text-nowrap">
                                            <button class="btn btn-sm btn-warning me-1" onclick="abrirModalComprobante(' . $gasto['id'] . ', \'\')" title="Subir/Actualizar comprobante">
                                                <i class="fas fa-upload"></i>
                                            </button>
                                            <a href="?eliminar=' . $gasto['id'] . '" class="btn btn-sm btn-danger" onclick="return confirm(\'¿Está seguro de eliminar este registro?\')" title="Eliminar gasto">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>';
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="7" class="text-center">No hay gastos registrados</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
                    
                </tbody>
            </table>
        </div>
        
        <div class="mt-3">
            <a href="?" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Volver</a>
        </div>
    </div>
</div>
<?php endif; ?>
        
        <footer class="text-center text-muted py-3">
            <p>Sistema de Gestión de Caja Chica &copy; <?php echo date('Y'); ?></p>
        </footer>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Inicializar los tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
        
        // Inicialización del gráfico de gastos mensuales
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('gastosMensualesChart');
            
            // Verificamos si existe el canvas (podría no existir en la vista de comprobante)
            if (ctx) {
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?php echo json_encode($datos_grafico['meses']); ?>,
                        datasets: [{
                            label: 'Gastos mensuales (S/)',
                            data: <?php echo json_encode($datos_grafico['totales']); ?>,
                            backgroundColor: 'rgba(54, 162, 235, 0.7)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            },
                            title: {
                                display: true,
                                text: 'Gastos por mes (últimos 12 meses)'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'S/ ' + context.parsed.y.toFixed(2);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'S/ ' + value;
                                    }
                                }
                            }
                        }
                    }
                });
            }
            
            // Validación del formulario de gastos
            const formGasto = document.querySelector('form[name="registrar_gasto"]');
            if (formGasto) {
                formGasto.addEventListener('submit', function(event) {
                    const montoInput = document.getElementById('monto');
                    const saldoDisponible = <?php echo $saldo_disponible; ?>;
                    
                    if (parseFloat(montoInput.value) > saldoDisponible) {
                        alert('El monto del gasto excede el saldo disponible de S/ ' + saldoDisponible.toFixed(2));
                        event.preventDefault();
                    }
                });
            }
        });
           const botonMenu = document.getElementById('boton_menu');
    const navPrincipal = document.getElementById('nav_principal');
    const overlayMenu = document.getElementById('overlay_menu');
    
    botonMenu.addEventListener('click', () => {
      botonMenu.classList.toggle('activo');
      navPrincipal.classList.toggle('menu_visible');
      overlayMenu.classList.toggle('visible');
      document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
    });
    
    overlayMenu.addEventListener('click', () => {
      botonMenu.classList.remove('activo');
      navPrincipal.classList.remove('menu_visible');
      overlayMenu.classList.remove('visible');
      document.body.style.overflow = '';
    });
    
    // Efecto de scroll
    const headerPrincipal = document.getElementById('header_principal');
    const logoImg = document.getElementById('logo_img');
    
    window.addEventListener('scroll', () => {
      if (window.scrollY > 30) {
        headerPrincipal.classList.add('scrolled');
      } else {
        headerPrincipal.classList.remove('scrolled');
      }
    });
    
    // Navegación activa
    const enlaces = document.querySelectorAll('.encantador_enlace');
    
    enlaces.forEach(enlace => {
      enlace.addEventListener('click', (e) => {
        
        // Remover clase activo de todos los enlaces
        enlaces.forEach(link => {
          link.classList.remove('activo');
        });
        
        // Agregar clase activo al enlace clickeado
        enlace.classList.add('activo');
        
        // Cerrar menú móvil si está abierto
        if (navPrincipal.classList.contains('menu_visible')) {
          botonMenu.classList.remove('activo');
          navPrincipal.classList.remove('menu_visible');
          overlayMenu.classList.remove('visible');
          document.body.style.overflow = '';
        }
      });
    });
    
    // Efecto hover mejorado
    enlaces.forEach(enlace => {
      enlace.addEventListener('mouseenter', () => {
        enlaces.forEach(otroEnlace => {
          if (otroEnlace !== enlace) {
            otroEnlace.style.opacity = '0.7';
          }
        });
      });
      
      enlace.addEventListener('mouseleave', () => {
        enlaces.forEach(otroEnlace => {
          otroEnlace.style.opacity = '1';
        });
      });
    });
    function establecerFiltrosRapidos(tipo) {
    const fechaInicio = document.getElementById('fecha_inicio');
    const fechaFin = document.getElementById('fecha_fin');
    const hoy = new Date();
    
    if (tipo === 'mes_actual') {
        // Primer día del mes actual
        const primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
        fechaInicio.value = primerDia.toISOString().split('T')[0];
        fechaFin.value = hoy.toISOString().split('T')[0];
    } else if (tipo === 'mes_anterior') {
        // Mes anterior completo
        const primerDiaMesAnterior = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1);
        const ultimoDiaMesAnterior = new Date(hoy.getFullYear(), hoy.getMonth(), 0);
        fechaInicio.value = primerDiaMesAnterior.toISOString().split('T')[0];
        fechaFin.value = ultimoDiaMesAnterior.toISOString().split('T')[0];
    }
}

// Validación de fechas
document.getElementById('fecha_inicio').addEventListener('change', function() {
    const fechaFin = document.getElementById('fecha_fin');
    if (fechaFin.value && this.value > fechaFin.value) {
        alert('La fecha de inicio no puede ser mayor que la fecha de fin');
        this.value = '';
    }
});

document.getElementById('fecha_fin').addEventListener('change', function() {
    const fechaInicio = document.getElementById('fecha_inicio');
    if (fechaInicio.value && this.value < fechaInicio.value) {
        alert('La fecha de fin no puede ser menor que la fecha de inicio');
        this.value = '';
    }
});
// Modificar el JavaScript existente del gráfico para soportar filtros
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('gastosMensualesChart');
    
    if (ctx) {
        // Verificar si hay filtros activos para usar datos filtrados
        const filtroActivo = <?php echo json_encode($filtro_activo); ?>;
        let datosGrafico;
        let tituloGrafico;
        
        if (filtroActivo) {
            datosGrafico = <?php echo json_encode($datos_grafico_filtrado ?? $datos_grafico); ?>;
            tituloGrafico = 'Gastos por mes (Período Filtrado)';
        } else {
            datosGrafico = <?php echo json_encode($datos_grafico); ?>;
            tituloGrafico = 'Gastos por mes (últimos 12 meses)';
        }
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: datosGrafico.meses,
                datasets: [{
                    label: 'Gastos mensuales (S/)',
                    data: datosGrafico.totales,
                    backgroundColor: filtroActivo ? 'rgba(23, 162, 184, 0.7)' : 'rgba(54, 162, 235, 0.7)',
                    borderColor: filtroActivo ? 'rgba(23, 162, 184, 1)' : 'rgba(54, 162, 235, 1)',
                    borderWidth: 1,
                    borderRadius: 4,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            color: '#333',
                            font: {
                                size: 12
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: tituloGrafico,
                        font: {
                            size: 16,
                            weight: 'bold'
                        },
                        color: '#333'
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: filtroActivo ? 'rgba(23, 162, 184, 1)' : 'rgba(54, 162, 235, 1)',
                        borderWidth: 1,
                        callbacks: {
                            label: function(context) {
                                return 'S/ ' + context.parsed.y.toFixed(2);
                            },
                            afterLabel: function(context) {
                                if (filtroActivo) {
                                    return 'Período filtrado';
                                }
                                return '';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        },
                        ticks: {
                            color: '#666',
                            callback: function(value) {
                                return 'S/ ' + value.toFixed(0);
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#666',
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                animation: {
                    duration: 1000,
                    easing: 'easeOutQuart'
                }
            }
        });
    }
    
    // Validación del formulario de gastos (mantener existente)
    const formGasto = document.querySelector('form[name="registrar_gasto"]');
    if (formGasto) {
        formGasto.addEventListener('submit', function(event) {
            const montoInput = document.getElementById('monto');
            const saldoDisponible = <?php echo $saldo_disponible; ?>;
            
            if (parseFloat(montoInput.value) > saldoDisponible) {
                alert('El monto del gasto excede el saldo disponible de S/ ' + saldoDisponible.toFixed(2));
                event.preventDefault();
            }
        });
    }
    
    // Función para exportar datos filtrados (opcional)
    window.exportarDatosFiltrados = function() {
        const filtroActivo = <?php echo json_encode($filtro_activo); ?>;
        if (!filtroActivo) {
            alert('No hay filtros activos para exportar');
            return;
        }
        
        // Aquí puedes implementar la lógica de exportación
        // Por ejemplo, generar un CSV o PDF con los datos filtrados
        console.log('Exportando datos filtrados...');
    };
});

// Función para actualizar el gráfico cuando se cambian los filtros
function actualizarGraficoFiltrado() {
    // Esta función se puede usar si implementas AJAX para filtros dinámicos
    console.log('Actualizando gráfico con nuevos filtros...');
}

// Función para mostrar estadísticas rápidas de los filtros
function mostrarEstadisticasFiltro() {
    const filtroActivo = <?php echo json_encode($filtro_activo); ?>;
    if (filtroActivo) {
        const totalFiltrado = <?php echo json_encode($total_gastos_filtrado ?? 0); ?>;
        const fechaInicio = <?php echo json_encode($fecha_inicio_filtro ?? ''); ?>;
        const fechaFin = <?php echo json_encode($fecha_fin_filtro ?? ''); ?>;
        
        console.log('Estadísticas del filtro activo:');
        console.log('- Período:', fechaInicio, 'a', fechaFin);
        console.log('- Total gastos:', 'S/', totalFiltrado);
    }
}
function abrirModalComprobante(idGasto, redirigir = '') {
            document.getElementById('id_gasto_modal').value = idGasto;
            document.getElementById('redirigir_modal').value = redirigir;
            
            // Limpiar el campo de archivo
            document.getElementById('comprobante_nuevo').value = '';
            
            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('modalComprobante'));
            modal.show();
        }

        // Validación del archivo antes de subir
        document.getElementById('comprobante_nuevo').addEventListener('change', function() {
            const archivo = this.files[0];
            if (archivo) {
                const tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
                const tamañoMaximo = 5 * 1024 * 1024; // 5MB

                if (!tiposPermitidos.includes(archivo.type)) {
                    alert('Tipo de archivo no permitido. Solo se permiten JPG, JPEG, PNG y PDF');
                    this.value = '';
                    return;
                }

                if (archivo.size > tamañoMaximo) {
                    alert('El archivo es demasiado grande. El tamaño máximo permitido es 5MB');
                    this.value = '';
                    return;
                }
            }
        });

        // Mejorar la experiencia del usuario con el modal
        document.getElementById('modalComprobante').addEventListener('show.bs.modal', function() {
            // Enfocar el campo de archivo cuando se abre el modal
            setTimeout(() => {
                document.getElementById('comprobante_nuevo').focus();
            }, 500);
        });

        // Mostrar progreso de subida (opcional)
        document.querySelector('form[method="POST"][enctype="multipart/form-data"]').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[name="subir_comprobante"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Subiendo...';
            
            // Restaurar el botón después de 10 segundos (por si hay algún error)
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 10000);
        });
    </script>
</body>
</html>