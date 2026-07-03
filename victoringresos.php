<?php
 require_once 'verificar_permisos.php';   
ini_set('date.timezone', 'America/Lima');
date_default_timezone_set('America/Lima');
setlocale(LC_TIME, 'es_PE.UTF-8', 'spa');

// Definir la fecha actual para cálculos precisos - IMPORTANTE: formato Y-m-d
$hoy = date('Y-m-d');
$fechaHoraActualPeru = date('Y-m-d H:i:s');
$totalDiarioDashboard = 0;
$totalMensualDashboard = 0;
$primerDiaMes = date('Y-m-01'); // Primer día del mes actual
$ultimoDiaMes = date('Y-m-t');  // Último día del mes actual

// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_victor";
$password = "Piero2007-";
$dbname = "u188616411_victor";


// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->query("SET time_zone = '-05:00'");

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// Inicializar variables
$mensaje = "";
$error = "";
$fechaInicio = "";
$fechaFin = "";
$filtroCliente = "";
$filtroLote = ""; // Nuevo filtro para lote específico
$ingresos = [];
$totalIngresos = 0;
$ingresosDiarios = [];

// Verificar si las tablas existen
$tablePagos = $conn->query("SHOW TABLES LIKE 'pagos'");
$tableIngresos = $conn->query("SHOW TABLES LIKE 'ingresos'");
$tableClientes = $conn->query("SHOW TABLES LIKE 'clientes'");

// Verificar y crear tabla de ingresos si no existe
if ($tableIngresos->num_rows == 0) {
    $sqlCrearTablaIngresos = "CREATE TABLE ingresos (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        cliente_dni VARCHAR(20) NOT NULL,
        cliente_lote_id INT(11) DEFAULT NULL,
        fecha_ingreso DATE NOT NULL,
        concepto VARCHAR(255) NOT NULL,
        monto DECIMAL(10,2) NOT NULL,
        notas TEXT,
        pago_id INT(11),
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (cliente_dni),
        INDEX (cliente_lote_id),
        INDEX (pago_id)
    )";
    
    if ($conn->query($sqlCrearTablaIngresos) === TRUE) {
        $mensaje .= "Tabla de ingresos creada correctamente. ";
    } else {
        $error = "Error al crear la tabla de ingresos: " . $conn->error;
    }
} else {
    // Verificar si existe la columna cliente_lote_id, si no, añadirla
    $checkLoteIdColumn = $conn->query("SHOW COLUMNS FROM ingresos LIKE 'cliente_lote_id'");
    if ($checkLoteIdColumn->num_rows == 0) {
        $conn->query("ALTER TABLE ingresos ADD COLUMN cliente_lote_id INT(11) DEFAULT NULL");
        $conn->query("ALTER TABLE ingresos ADD INDEX (cliente_lote_id)");
        $mensaje .= "Se ha añadido campo para identificar el lote específico en los ingresos. ";
    }
}

// Si la tabla de pagos existe pero no hay ingresos, sincronizar los datos
if ($tablePagos->num_rows > 0 && $tableIngresos->num_rows > 0) {
    // Verificar si hay pagos pendientes de sincronizar
    $checkSincronizados = $conn->query("
        SELECT COUNT(*) as total 
        FROM pagos p 
        LEFT JOIN ingresos i ON p.id = i.pago_id 
        WHERE i.id IS NULL AND (
            p.estado = 'pagado' OR 
            p.estado = 'financiado' OR 
            p.estado = 'reservado' OR
            p.es_pago_inicial = 1 OR
            p.es_reserva = 1
        )
    ");
    $pendientes = $checkSincronizados->fetch_assoc();
    
    if ($pendientes['total'] > 0) {
        // Sincronizar pagos que no tienen ingreso, incluyendo cliente_lote_id
        $sincronizar = $conn->query("
            INSERT INTO ingresos (cliente_dni, cliente_lote_id, fecha_ingreso, concepto, monto, notas, pago_id)
            SELECT 
                p.cliente_dni,
                p.cliente_lote_id,
                p.fecha_pago,
                CASE 
                    WHEN p.es_pago_inicial = 1 THEN CONCAT('Pago inicial de financiamiento - Cliente: ', p.cliente_dni, ' - Lote ID: ', IFNULL(p.cliente_lote_id, 'N/A'))
                    WHEN p.es_reserva = 1 THEN CONCAT('Reserva de lote - Cliente: ', p.cliente_dni, ' - Lote ID: ', IFNULL(p.cliente_lote_id, 'N/A'))
                    WHEN p.estado = 'financiado' THEN CONCAT('Cuota de financiamiento - Cliente: ', p.cliente_dni, ' - Lote ID: ', IFNULL(p.cliente_lote_id, 'N/A'))
                    WHEN p.estado = 'reservado' THEN CONCAT('Reserva de lote - Cliente: ', p.cliente_dni, ' - Lote ID: ', IFNULL(p.cliente_lote_id, 'N/A'))
                    ELSE CONCAT('Pago de lote - Cliente: ', p.cliente_dni, ' - Lote ID: ', IFNULL(p.cliente_lote_id, 'N/A'))
                END,
                p.monto,
                CONCAT('Sincronizado automáticamente desde pago #', p.id, ' (', p.estado, ')'),
                p.id
            FROM pagos p
            LEFT JOIN ingresos i ON p.id = i.pago_id
            WHERE i.id IS NULL AND (
                p.estado = 'pagado' OR 
                p.estado = 'financiado' OR 
                p.estado = 'reservado' OR
                p.es_pago_inicial = 1 OR
                p.es_reserva = 1
            )
        ");
        
        if ($sincronizar) {
            $mensaje .= "Se sincronizaron " . $pendientes['total'] . " pagos como ingresos. ";
        } else {
            $error .= "Error al sincronizar pagos como ingresos: " . $conn->error;
        }
    }
}

function normalizarFechaParaBD($fecha) {
    if (empty($fecha)) return date('Y-m-d'); // Fecha actual por defecto
    
    // Si ya está en formato Y-m-d, devolverla tal cual
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return $fecha;
    }
    
    // Intentar convertir otros formatos (d/m/Y, d-m-Y, etc.)
    $timestamp = strtotime(str_replace('/', '-', $fecha));
    if ($timestamp === false) {
        return date('Y-m-d'); // Si falla, devolver fecha actual
    }
    
    return date('Y-m-d', $timestamp);
}
function formatearFechaParaVisualizar($fecha) {
    if (empty($fecha)) return '';
    
    try {
        // Si incluye hora, separarla
        $hora = '';
        if (strpos($fecha, ' ') !== false || strpos($fecha, 'T') !== false) {
            $partes = preg_split('/[T ]/', $fecha);
            $fecha = $partes[0];
            $hora = isset($partes[1]) ? substr($partes[1], 0, 5) : ''; // HH:MM
        }
        
        // Convertir Y-m-d a d/m/Y
        $timestamp = strtotime($fecha);
        if ($timestamp === false) return $fecha; // Si falla, devolver original
        
        $fechaFormateada = date('d/m/Y', $timestamp);
        
        // Agregar la hora si existe
        if (!empty($hora)) {
            $fechaFormateada .= ' ' . $hora;
        }
        
        return $fechaFormateada;
    } catch (Exception $e) {
        return $fecha; // Si hay error, devolver la fecha original
    }
}

/**
 * Verifica si una fecha (en cualquier formato) corresponde al día actual
 */
function esHoy($fecha) {
    // Normalizar la fecha de entrada a Y-m-d
    if (strpos($fecha, ' ') !== false || strpos($fecha, 'T') !== false) {
        $partes = preg_split('/[T ]/', $fecha);
        $fecha = $partes[0];
    }
    
    $timestamp = strtotime($fecha);
    if ($timestamp === false) return false;
    
    $fechaNormalizada = date('Y-m-d', $timestamp);
    $hoy = date('Y-m-d');
    
    return $fechaNormalizada === $hoy;
}

// Procesar nuevo ingreso manual - AÑADIDO SOPORTE PARA cliente_lote_id
if (isset($_POST['registrar_ingreso'])) {
    $cliente_dni = isset($_POST['cliente_dni']) ? mysqli_real_escape_string($conn, $_POST['cliente_dni']) : "";
    $cliente_lote_id = isset($_POST['cliente_lote_id']) ? intval($_POST['cliente_lote_id']) : NULL;
    // Asegurarse de que la fecha se guarda en formato Y-m-d
    $fecha_ingreso = normalizarFechaParaBD($_POST['fecha_ingreso']);
    $concepto = mysqli_real_escape_string($conn, $_POST['concepto']);
    $monto = floatval($_POST['monto']);
    $notas = mysqli_real_escape_string($conn, $_POST['notas']);
    
    // Verificar que el cliente existe si se proporciona un DNI
    if (!empty($cliente_dni)) {
        // Si se proporciona un ID de lote específico, verificamos ese lote
        if ($cliente_lote_id) {
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? AND dni = ? LIMIT 1");
            $checkCliente->bind_param("is", $cliente_lote_id, $cliente_dni);
        } else {
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE dni = ?");
            $checkCliente->bind_param("s", $cliente_dni);
        }
        
        $checkCliente->execute();
        $resultadoCliente = $checkCliente->get_result();
        
        if ($resultadoCliente->num_rows == 0) {
            if ($cliente_lote_id) {
                $error = "El lote ID " . $cliente_lote_id . " no existe para el cliente con DNI " . $cliente_dni;
            } else {
                $error = "El cliente con DNI " . $cliente_dni . " no existe.";
            }
            $checkCliente->close();
        } else {
            $checkCliente->close();
            
            // Preparar consulta de inserción con cliente_lote_id
            $stmt = $conn->prepare("INSERT INTO ingresos (cliente_dni, cliente_lote_id, fecha_ingreso, concepto, monto, notas, fecha_registro) 
                                  VALUES (?, ?, ?, ?, ?, ?, CONVERT_TZ(NOW(), '-05:00', '+00:00'))");            
            if ($stmt === false) {
                $error = "Error al preparar la consulta de inserción: " . $conn->error;
            } else {
                $stmt->bind_param("sissds", $cliente_dni, $cliente_lote_id, $fecha_ingreso, $concepto, $monto, $notas);
                
                if ($stmt->execute()) {
                    $mensaje = "Ingreso registrado con éxito";
                    // Redirigir para evitar reenvío del formulario
                    header("Location: " . $_SERVER['PHP_SELF'] . "?success=true");
                    exit;
                } else {
                    $error = "Error al registrar el ingreso: " . $stmt->error;
                }
                
                $stmt->close();
            }
        }
    } else {
        // Si no se proporciona DNI, es un ingreso sin cliente asociado
        $stmt = $conn->prepare("INSERT INTO ingresos (cliente_dni, cliente_lote_id, fecha_ingreso, concepto, monto, notas) VALUES ('N/A', NULL, ?, ?, ?, ?)");
        
        if ($stmt === false) {
            $error = "Error al preparar la consulta de inserción: " . $conn->error;
        } else {
            $stmt->bind_param("ssds", $fecha_ingreso, $concepto, $monto, $notas);
            
            if ($stmt->execute()) {
                $mensaje = "Ingreso sin cliente registrado con éxito";
                // Redirigir para evitar reenvío del formulario
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=true");
                exit;
            } else {
                $error = "Error al registrar el ingreso: " . $stmt->error;
            }
            
            $stmt->close();
        }
    }
}

// Obtener lista de clientes para el selector - MODIFICADO PARA MOSTRAR LOTES
$clientes = [];
$lotesClientes = [];
if ($tableClientes->num_rows > 0) {
    $stmtClientes = $conn->query("SELECT id, dni, nombres, apellidos, manzana, lote FROM clientes ORDER BY apellidos ASC");
    while ($cliente = $stmtClientes->fetch_assoc()) {
        // Añadir a la lista general
        $clientes[] = $cliente;
        
        // Crear una entrada específica para cada lote
        $lotesClientes[] = [
            'id' => $cliente['id'],
            'dni' => $cliente['dni'],
            'nombres' => $cliente['nombres'],
            'apellidos' => $cliente['apellidos'],
            'manzana' => $cliente['manzana'],
            'lote' => $cliente['lote'],
            'descripcion' => $cliente['apellidos'] . ' ' . $cliente['nombres'] . ' - Mz ' . $cliente['manzana'] . ' Lt ' . $cliente['lote']
        ];
    }
}

// Procesar filtros para el listado de ingresos - AÑADIDO FILTRO POR LOTE
if (isset($_GET['filtrar'])) {
    $fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : '';
    $fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';
    $filtroCliente = isset($_GET['filtro_cliente']) ? $_GET['filtro_cliente'] : '';
    $filtroLote = isset($_GET['filtro_lote']) ? intval($_GET['filtro_lote']) : '';
} else {
    // Por defecto, mostrar el mes actual
    $fechaInicio = date('Y-m-01'); // Primer día del mes actual
    $fechaFin = date('Y-m-t'); // Último día del mes actual
}

// Construir consulta para obtener ingresos - MODIFICADO PARA INCLUIR LOTE
$sqlIngresos = "SELECT i.*, 
               DATE(i.fecha_ingreso) as fecha_solo, 
               c.nombres, 
               c.apellidos,
               c.manzana,
               c.lote,
               CONVERT_TZ(i.fecha_registro, '+00:00', '-05:00') as fecha_registro_local
               FROM ingresos i 
               LEFT JOIN clientes c ON (
                   CASE 
                       WHEN i.cliente_lote_id IS NOT NULL THEN i.cliente_lote_id = c.id
                       ELSE i.cliente_dni = c.dni AND c.id = (
                           SELECT MIN(id) FROM clientes WHERE dni = i.cliente_dni
                       )
                   END
               )
               WHERE 1=1";

$params = [];
$types = "";

if (!empty($fechaInicio)) {
    $sqlIngresos .= " AND i.fecha_ingreso >= ?";
    $params[] = $fechaInicio;
    $types .= "s";
}

if (!empty($fechaFin)) {
    $sqlIngresos .= " AND i.fecha_ingreso <= ?";
    $params[] = $fechaFin;
    $types .= "s";
}

if (!empty($filtroCliente)) {
    $sqlIngresos .= " AND i.cliente_dni = ?";
    $params[] = $filtroCliente;
    $types .= "s";
}

// Añadir filtro por lote específico si existe
if (!empty($filtroLote)) {
    $sqlIngresos .= " AND i.cliente_lote_id = ?";
    $params[] = $filtroLote;
    $types .= "i";
}

$sqlIngresos .= " ORDER BY i.fecha_ingreso DESC";

// Preparar y ejecutar la consulta
if ($tableIngresos->num_rows > 0) {
    if (empty($params)) {
        $resultIngresos = $conn->query($sqlIngresos);
    } else {
        $stmtIngresos = $conn->prepare($sqlIngresos);
        if ($stmtIngresos) {
            if (!empty($types)) {
                $stmtIngresos->bind_param($types, ...$params);
            }
            $stmtIngresos->execute();
            $resultIngresos = $stmtIngresos->get_result();
        } else {
            $error .= "Error al preparar la consulta: " . $conn->error;
            $resultIngresos = null;
        }
    }
    
    // Procesar resultados - CORREGIDO PARA MANEJAR CORRECTAMENTE LAS FECHAS
    if ($resultIngresos) {
        while ($ingreso = $resultIngresos->fetch_assoc()) {
            $ingresos[] = $ingreso;
            $totalIngresos += $ingreso['monto'];
            
            // Usar el campo fecha_solo que extrajimos en la consulta SQL
            $dia = $ingreso['fecha_solo'];
            
            if (!isset($ingresosDiarios[$dia])) {
                $ingresosDiarios[$dia] = 0;
            }
            $ingresosDiarios[$dia] += $ingreso['monto'];
        }
    }
}

// SECCIÓN CORREGIDA - Detectar ingresos del día actual con mayor precisión
foreach ($ingresos as $ingreso) {
    // Convertir la fecha de ingreso a Y-m-d para comparación estándar
    $fechaIngreso = date('Y-m-d', strtotime($ingreso['fecha_ingreso']));
    
    // Comparar con la fecha actual (ya en formato Y-m-d)
    if ($fechaIngreso === $hoy) {
        $totalDiario += $ingreso['monto'];
    }
}

// Ordenar ingresos diarios (de más reciente a más antiguo)
krsort($ingresosDiarios);

// Calcular estadísticas adicionales
$maxIngreso = 0;
$promedioIngreso = 0;

if (!empty($ingresos)) {
    $promedioIngreso = $totalIngresos / count($ingresos);
    
    foreach ($ingresos as $ingreso) {
        if ($ingreso['monto'] > $maxIngreso) {
            $maxIngreso = $ingreso['monto'];
        }
    }
}

// Agregar depuración de fechas para diagnóstico
$debug_info = [
    'php_timezone' => date_default_timezone_get(),
    'hoy_sistema' => $hoy,
    'hora_actual' => date('Y-m-d H:i:s')
];
$totalDiario = 0;

// Calcular resumen mensual de ingresos
$resumenMensual = [];
$totalMensualActual = 0;

if (!empty($ingresos)) {
    foreach ($ingresos as $ingreso) {
        // Extraer año-mes de la fecha de ingreso
        $mesAno = date('Y-m', strtotime($ingreso['fecha_ingreso']));
        
        // Acumular por mes
        if (!isset($resumenMensual[$mesAno])) {
            $resumenMensual[$mesAno] = 0;
        }
        $resumenMensual[$mesAno] += $ingreso['monto'];
        
        // Calcular total del mes actual específicamente
        if ($mesAno === date('Y-m')) {
            $totalMensualActual += $ingreso['monto'];
        }
    }
}

// Ordenar resumen mensual por fecha (más reciente primero)
krsort($resumenMensual);

// También puedes calcular el total del mes actual de otra manera más directa:
$mesActual = date('Y-m');
$primerDiaMesActual = $mesActual . '-01';
$ultimoDiaMesActual = date('Y-m-t'); // Último día del mes actual

// Cerrar la conexión a la base de datos
$conn->close();
?>
<!DOCTYPE html>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Ingresos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --color-primario: #E91E8C;
            --color-secundario: #8B4789;
      --color-acento: #D91E6C;
      --color-hover: rgba(233, 30, 140, 0.08);
      --color-texto: #334155;
      --color-texto-claro: #64748b;
      --color-fondo: #ffffff;
      --color-borde: #e2e8f0;
      --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
      --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
      --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      --radio: 12px;
        }
        .container {
            max-width: 1200px;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .alert {
            margin-top: 20px;
        }
        /* === KPI CARDS PRINCIPALES === */
        .kpi-card {
            border-radius: 18px;
            padding: 20px 22px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 24px rgba(0,0,0,0.13);
            color: white;
            cursor: default;
        }
        .kpi-card::after {
            content: '';
            position: absolute;
            top: -28px; right: -28px;
            width: 110px; height: 110px;
            border-radius: 50%;
            background: rgba(255,255,255,0.12);
            pointer-events: none;
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            bottom: -30px; left: -20px;
            width: 80px; height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.07);
            pointer-events: none;
        }
        .kpi-card:hover { transform: translateY(-5px); box-shadow: 0 14px 36px rgba(0,0,0,0.2); }
        .kpi-card.kpi-today    { background: linear-gradient(135deg, #E91E8C 0%, #C4166E 100%); }
        .kpi-card.kpi-monthly  { background: linear-gradient(135deg, #8B4789 0%, #5E2B6B 100%); }
        .kpi-card.kpi-total    { background: linear-gradient(135deg, #B8166A 0%, #8B0D52 100%); }
        .kpi-card.kpi-max      { background: linear-gradient(135deg, #9B2D8C 0%, #6B1A6B 100%); }
        .kpi-icon-wrap {
            width: 54px; height: 54px;
            border-radius: 14px;
            background: rgba(255,255,255,0.22);
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; font-size: 21px;
            backdrop-filter: blur(4px);
        }
        .kpi-content { flex: 1; min-width: 0; }
        .kpi-label {
            font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 1.1px;
            opacity: 0.85; margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 19px; font-weight: 800;
            line-height: 1.2; letter-spacing: -0.5px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .kpi-sub { font-size: 11px; opacity: 0.72; margin-top: 3px; }

        /* === STATS CARDS (dentro de paneles) === */
        .stats-card {
            background: #fff;
            border-left: 4px solid #E91E8C;
            border-radius: 0 10px 10px 0;
            padding: 16px 18px;
            margin-bottom: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(233,30,140,0.06);
        }
        .stats-card:hover { transform: translateX(4px); box-shadow: 0 4px 18px rgba(233,30,140,0.14); }
        .stats-card.daily   { border-left-color: #E91E8C; }
        .stats-card.monthly { border-left-color: #8B4789; }
        .stats-card.total   { border-left-color: #B8166A; }
        .stats-card.max     { border-left-color: #9B2D8C; }
        .table-responsive {
            margin-top: 15px;
        }
        .nav-tabs {
            margin-bottom: 20px;
        }
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        .dashboard-header h1 {
            margin-bottom: 0;
        }
        .dashboard-date {
            font-size: 1.2rem;
            color: #6c757d;
        }
        .chart-container {
            height: 400px;
            position: relative;
            margin-bottom: 30px;
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.05) 0%, rgba(139, 71, 137, 0.05) 100%);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(233, 30, 140, 0.1);
            border: 1px solid rgba(233, 30, 140, 0.1);
        }
        .quick-actions {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .quick-actions .btn {
            flex: 1;
        }
        @media (max-width: 767px) {
            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .dashboard-date {
                margin-top: 10px;
            }
            .stats-row {
                flex-direction: column;
            }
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

    /* ================================================================
       REDISEÑO MARCA — colores del logo Beatriz Campos Inmobiliaria
       Primario: #E91E8C  |  Secundario: #8B4789
    ================================================================ */

    /* --- Card headers con gradiente de marca --- */
    .card-header-brand {
        background: linear-gradient(135deg, #E91E8C 0%, #8B4789 100%);
        color: white; border-bottom: none; padding: 14px 20px;
    }
    .card-header-brand-purple {
        background: linear-gradient(135deg, #8B4789 0%, #5E2B6B 100%);
        color: white; border-bottom: none; padding: 14px 20px;
    }
    .card-header-brand-pink {
        background: linear-gradient(135deg, #E91E8C 0%, #C4166E 100%);
        color: white; border-bottom: none; padding: 14px 20px;
    }
    .card-header-brand-dark {
        background: linear-gradient(135deg, #9B2D8C 0%, #6B1A6B 100%);
        color: white; border-bottom: none; padding: 14px 20px;
    }
    .card-header-brand h5,
    .card-header-brand-purple h5,
    .card-header-brand-pink h5,
    .card-header-brand-dark h5 { font-weight: 700; letter-spacing: 0.3px; }

    /* --- Botones de marca --- */
    .btn-brand-primary {
        background: linear-gradient(135deg, #E91E8C, #C4166E);
        color: white; border: none; font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 4px 14px rgba(233,30,140,0.35);
    }
    .btn-brand-primary:hover, .btn-brand-primary:focus {
        background: linear-gradient(135deg, #D91E7C, #B4105E);
        color: white; transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(233,30,140,0.45);
    }
    .btn-brand-secondary {
        background: linear-gradient(135deg, #8B4789, #5E2B6B);
        color: white; border: none; font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 4px 14px rgba(139,71,137,0.35);
    }
    .btn-brand-secondary:hover, .btn-brand-secondary:focus {
        background: linear-gradient(135deg, #7B3779, #4E1B5B);
        color: white; transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(139,71,137,0.45);
    }
    .btn-brand-outline {
        background: transparent; color: #E91E8C;
        border: 2px solid #E91E8C; font-weight: 600;
        transition: all 0.3s ease;
    }
    .btn-brand-outline:hover, .btn-brand-outline:focus {
        background: #E91E8C; color: white; transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(233,30,140,0.3);
    }

    /* --- Dashboard header --- */
    .dashboard-header h1 {
        font-weight: 800;
        background: linear-gradient(135deg, #E91E8C, #8B4789);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-size: 1.75rem;
    }
    .dashboard-date {
        font-size: 0.95rem; color: #8B4789; font-weight: 600;
        background: rgba(139,71,137,0.09);
        padding: 6px 16px; border-radius: 20px;
    }

    /* --- Quick actions --- */
    .quick-actions { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
    .quick-actions .btn {
        border-radius: 10px; padding: 10px 20px;
        font-weight: 600; font-size: 14px;
        display: inline-flex; align-items: center; gap: 8px;
    }

    /* --- Nav tabs --- */
    .nav-tabs { border-bottom: 2px solid rgba(233,30,140,0.15); gap: 4px; }
    .nav-tabs .nav-link {
        color: #64748b; font-weight: 500;
        border-radius: 10px 10px 0 0;
        transition: all 0.2s ease; border: none; padding: 10px 20px;
    }
    .nav-tabs .nav-link.active {
        color: #E91E8C; font-weight: 700; background: white;
        border-bottom: 3px solid #E91E8C;
        border-color: transparent transparent #fff;
    }
    .nav-tabs .nav-link:hover:not(.active) {
        color: #8B4789; background: rgba(233,30,140,0.06);
    }

    /* --- Tablas con marca --- */
    .table-brand thead tr th {
        background: linear-gradient(135deg, rgba(233,30,140,0.07), rgba(139,71,137,0.07));
        color: #334155; border-bottom: 2px solid rgba(233,30,140,0.18);
        font-weight: 700; font-size: 12px;
        text-transform: uppercase; letter-spacing: 0.6px; padding: 13px 14px;
    }
    .table-brand tbody tr:hover td { background: rgba(233,30,140,0.03); }
    .table-brand tfoot tr th {
        background: rgba(139,71,137,0.06); color: #334155;
        border-top: 2px solid rgba(233,30,140,0.18);
    }
    .badge-brand {
        background: linear-gradient(135deg, #E91E8C, #8B4789) !important;
        color: white !important; font-weight: 600;
        padding: 6px 14px; border-radius: 20px; font-size: 13px;
    }

    /* --- Cards generales --- */
    .card { border-radius: 14px; border: 1px solid rgba(0,0,0,0.07); box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
    .card-header { border-radius: 14px 14px 0 0 !important; }

    /* --- Modal headers con marca --- */
    .modal-header-brand { background: linear-gradient(135deg, #E91E8C, #8B4789); color: white; }
    .modal-header-brand .btn-close { filter: brightness(0) invert(1); }
    .modal-header-brand-purple { background: linear-gradient(135deg, #8B4789, #5E2B6B); color: white; }
    .modal-header-brand-purple .btn-close { filter: brightness(0) invert(1); }
    .modal-header-brand-pink { background: linear-gradient(135deg, #E91E8C, #C4166E); color: white; }
    .modal-header-brand-pink .btn-close { filter: brightness(0) invert(1); }
    .modal-header-brand-dark { background: linear-gradient(135deg, #9B2D8C, #6B1A6B); color: white; }
    .modal-header-brand-dark .btn-close { filter: brightness(0) invert(1); }
    </style>
</head>
<body>
<header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="index.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
        </a>
        
        <button class="icono_hamburguesa" id="boton_menu">
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
        </button>
        
        <div class="discreto_overlay" ></div>
        
        <div class="elegante_navegacion" id="nav_principal">
              <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="victordash.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"></rect>
        <rect x="14" y="3" width="7" height="7"></rect>
        <rect x="14" y="14" width="7" height="7"></rect>
        <rect x="3" y="14" width="7" height="7"></rect>
      </svg>
                Dashboard
              </a>
            </li>
                        <li class="distinguido_item">
  <a href="victorlotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="victorcliente.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="victorcobranza.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
        <line x1="12" y1="16" x2="12" y2="16"></line>
        <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
        <path d="M2 10h20"></path>
      </svg>
                Cobranza
              </a>
            </li>
            <li class="distinguido_item">
              <a href="victoringresos.php" class="encantador_enlace activo">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="victoregresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="victorflujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="victordocumento.php" class="encantador_enlace  ">
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 4h16v16H4z" stroke="none"/>
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
    </svg>
    Documentos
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
    <div class="container my-4">
        <div class="dashboard-header">
            <h1>Panel de Control - Ingresos</h1>
            <div class="dashboard-date">
                <i class="fas fa-calendar-alt me-2"></i> <?php echo date('d/m/Y'); ?>
            </div>
        </div>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] == 'true'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                Operación completada con éxito.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Estadísticas KPI -->
        <div class="row mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="kpi-card kpi-today">
                    <div class="kpi-icon-wrap">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-label">Ingresos Hoy</div>
                        <div class="kpi-value">S/. <?php echo number_format($totalDiario, 2); ?></div>
                        <div class="kpi-sub"><?php echo date('d/m/Y'); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="kpi-card kpi-monthly">
                    <div class="kpi-icon-wrap">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-label">Ingresos Mes Actual</div>
                        <div class="kpi-value">S/. <?php echo number_format(isset($resumenMensual[date('Y-m')]) ? $resumenMensual[date('Y-m')] : 0, 2); ?></div>
                        <div class="kpi-sub"><?php echo date('F Y'); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="kpi-card kpi-total">
                    <div class="kpi-icon-wrap">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-label">Total Ingresos</div>
                        <div class="kpi-value">S/. <?php echo number_format($totalIngresos, 2); ?></div>
                        <div class="kpi-sub">Período seleccionado</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="kpi-card kpi-max">
                    <div class="kpi-icon-wrap">
                        <i class="fas fa-arrow-trend-up"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-label">Ingreso Más Alto</div>
                        <div class="kpi-value">S/. <?php echo number_format($maxIngreso, 2); ?></div>
                        <div class="kpi-sub">Valor máximo registrado</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Acciones Rápidas -->
        <div class="quick-actions">
            <button class="btn btn-brand-primary" data-bs-toggle="modal" data-bs-target="#nuevoIngresoModal">
                <i class="fas fa-plus-circle"></i> Nuevo Ingreso
            </button>
            <button class="btn btn-brand-secondary" data-bs-toggle="modal" data-bs-target="#filtrarModal">
                <i class="fas fa-filter"></i> Filtrar Datos
            </button>
            <button class="btn btn-brand-outline" onclick="window.print();">
                <i class="fas fa-print"></i> Imprimir Reporte
            </button>
        </div>
        
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="resumen-tab" data-bs-toggle="tab" data-bs-target="#resumen" type="button" role="tab">Resumen</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="diario-tab" data-bs-toggle="tab" data-bs-target="#diario" type="button" role="tab">Ingresos Diarios</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="mensual-tab" data-bs-toggle="tab" data-bs-target="#mensual" type="button" role="tab">Ingresos Mensuales</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="listado-tab" data-bs-toggle="tab" data-bs-target="#listado" type="button" role="tab">Listado Completo</button>
            </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
            <!-- Pestaña de Resumen General -->
            <div class="tab-pane fade show active" id="resumen" role="tabpanel">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header card-header-brand">
                                <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Resumen de Ingresos</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="ingresosChart"></canvas>
                                </div>
                                <div class="mt-3">
                                    <small class="text-muted">* Datos del período: <?php echo date('d/m/Y', strtotime($fechaInicio)); ?> - <?php echo date('d/m/Y', strtotime($fechaFin)); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header card-header-brand-purple">
                                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Estadísticas Generales</h5>
                            </div>
                            <div class="card-body">
                                <div class="stats-card">
                                    <h5>Total de Ingresos</h5>
                                    <h3>S/. <?php echo number_format($totalIngresos, 2); ?></h3>
                                    <small class="text-muted">Período seleccionado</small>
                                </div>
                                <div class="stats-card">
                                    <h5>Total de Registros</h5>
                                    <h3><?php echo count($ingresos); ?></h3>
                                    <small class="text-muted">Número de transacciones</small>
                                </div>
                                <?php if (!empty($ingresos)): ?>
                                    <div class="stats-card">
                                        <h5>Promedio por Ingreso</h5>
                                        <h3>S/. <?php echo number_format($promedioIngreso, 2); ?></h3>
                                        <small class="text-muted">Valor promedio</small>
                                    </div>
                                    <div class="stats-card">
                                        <h5>Ingreso más Alto</h5>
                                        <h3>S/. <?php echo number_format($maxIngreso, 2); ?></h3>
                                        <small class="text-muted">Valor máximo registrado</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Últimos 5 ingresos -->
                <div class="card mt-4">
                    <div class="card-header card-header-brand-dark d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Últimos Ingresos Registrados</h5>
                        <a href="#" class="btn btn-sm btn-light fw-semibold" onclick="document.getElementById('listado-tab').click();">Ver todos</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-brand">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Cliente</th>
                                        <th>Concepto</th>
                                        <th class="text-end">Monto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $latestCount = 0;
                                    if (!empty($ingresos)): 
                                        foreach ($ingresos as $ingreso):
                                            if ($latestCount < 5): // Mostrar solo los últimos 5
                                                $latestCount++;
                                    ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y', strtotime($ingreso['fecha_ingreso'])); ?></td>
                                                <td>
                                                    <?php if ($ingreso['cliente_dni'] != 'N/A' && isset($ingreso['apellidos'])): ?>
                                                        <?php echo $ingreso['apellidos'] . ', ' . $ingreso['nombres']; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Sin cliente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $ingreso['concepto']; ?></td>
                                                <td class="text-end">S/. <?php echo number_format($ingreso['monto'], 2); ?></td>
                                            </tr>
                                    <?php 
                                            endif;
                                        endforeach; 
                                    else: 
                                    ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No hay ingresos registrados.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña de Ingresos Diarios -->
            <div class="tab-pane fade" id="diario" role="tabpanel">
                <div class="card">
                    <div class="card-header card-header-brand-pink">
                        <h5 class="mb-0"><i class="fas fa-calendar-week me-2"></i>Ingresos por Día</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-brand">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th class="text-end">Total del Día</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ingresosDiarios)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center">No hay datos para mostrar.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($ingresosDiarios as $dia => $total): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y (l)', strtotime($dia)); ?></td>
                                                <td class="text-end">S/. <?php echo number_format($total, 2); ?></td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm btn-info" onclick="verDetallesDia('<?php echo $dia; ?>')">
                                                        <i class="fas fa-search"></i> Ver detalles
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th>Total General</th>
                                        <th class="text-end">S/. <?php echo number_format($totalIngresos, 2); ?></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña de Ingresos Mensuales -->
            <div class="tab-pane fade" id="mensual" role="tabpanel">
                <div class="card">
                    <div class="card-header card-header-brand-purple">
                        <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Ingresos por Mes</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="ingresosMensualesChart"></canvas>
                        </div>
                        
                        <div class="table-responsive mt-4">
                            <table class="table table-hover table-brand">
                                <thead>
                                    <tr>
                                        <th>Mes</th>
                                        <th class="text-end">Total del Mes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($resumenMensual)): ?>
                                        <tr>
                                            <td colspan="2" class="text-center">No hay datos disponibles para mostrar un resumen.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($resumenMensual as $mes => $total): ?>
                                            <tr>
                                                <td>
                                                    <?php 
                                                        $timestamp = strtotime($mes . '-01');
                                                        echo strftime('%B %Y', $timestamp); 
                                                    ?>
                                                </td>
                                                <td class="text-end">S/. <?php echo number_format($total, 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th>Total General</th>
                                        <th class="text-end">S/. <?php echo number_format($totalIngresos, 2); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pestaña de Listado Completo -->
            <div class="tab-pane fade" id="listado" role="tabpanel">
                <div class="card">
                    <div class="card-header card-header-brand d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-table me-2"></i>Ingresos Registrados</h5>
                        <span class="badge badge-brand">Total: S/. <?php echo number_format($totalIngresos, 2); ?></span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                        <table class="table table-hover table-brand">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Fecha</th>
                                        <th>Cliente</th>
                                        <th>Concepto</th>
                                        <th>Monto</th>
                                        <th>Notas</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ingresos)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No hay ingresos registrados que coincidan con los filtros.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($ingresos as $index => $ingreso): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($ingreso['fecha_ingreso'])); ?></td>
                                                <td>
                                                    <?php if ($ingreso['cliente_dni'] != 'N/A' && isset($ingreso['apellidos'])): ?>
                                                        <?php echo $ingreso['apellidos'] . ', ' . $ingreso['nombres']; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">Sin cliente</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $ingreso['concepto']; ?></td>
                                                <td class="text-end">S/. <?php echo number_format($ingreso['monto'], 2); ?></td>
                                                <td><?php echo $ingreso['notas']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" title="Ver detalle" onclick="verDetalleIngreso(<?php echo $ingreso['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para ver detalle de ingreso -->
    <div class="modal fade" id="detalleIngresoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header-brand-dark">
                    <h5 class="modal-title"><i class="fas fa-eye me-2"></i>Detalle del Ingreso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detalleIngresoBody">
                    <!-- El contenido se cargará dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para registrar nuevo ingreso -->
    <div class="modal fade" id="nuevoIngresoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header modal-header-brand">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Registrar Nuevo Ingreso</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="" id="formIngreso" class="row g-3">
                        <div class="col-md-6">
                            <label for="cliente_dni" class="form-label">Cliente (Opcional)</label>
                            <select class="form-select" id="cliente_dni" name="cliente_dni">
                                <option value="">Sin cliente asociado</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?php echo $cliente['dni']; ?>">
                                        <?php echo $cliente['apellidos'] . ', ' . $cliente['nombres'] . ' (' . $cliente['dni'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_ingreso" class="form-label">Fecha de Ingreso</label>
                            <input type="date" class="form-control" id="fecha_ingreso" name="fecha_ingreso" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label for="concepto" class="form-label">Concepto</label>
                            <input type="text" class="form-control" id="concepto" name="concepto" required placeholder="Ej: Pago de lote, Reserva, etc.">
                        </div>
                        <div class="col-md-4">
                            <label for="monto" class="form-label">Monto (S/.)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="monto" name="monto" required placeholder="0.00">
                        </div>
                        <div class="col-12">
                            <label for="notas" class="form-label">Notas o Descripción</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3" placeholder="Detalles adicionales del ingreso..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formIngreso" name="registrar_ingreso" class="btn btn-primary">
                        <i class="fas fa-save"></i> Registrar Ingreso
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para filtrar datos -->
    <div class="modal fade" id="filtrarModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header modal-header-brand-purple">
                    <h5 class="modal-title"><i class="fas fa-filter me-2"></i>Filtrar Datos</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form method="GET" action="" id="formFiltro" class="row g-3">
                        <div class="col-md-6">
                            <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                            <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fechaInicio; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_fin" class="form-label">Fecha Fin</label>
                            <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?php echo $fechaFin; ?>">
                        </div>
                        <div class="col-12">
                            <label for="filtro_cliente" class="form-label">Cliente</label>
                            <select class="form-select" id="filtro_cliente" name="filtro_cliente">
                                <option value="">Todos los clientes</option>
                                <?php foreach ($clientes as $cliente): ?>
                                    <option value="<?php echo $cliente['dni']; ?>" <?php echo ($cliente['dni'] == $filtroCliente) ? 'selected' : ''; ?>>
                                        <?php echo $cliente['apellidos'] . ', ' . $cliente['nombres'] . ' (' . $cliente['dni'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="formFiltro" name="filtrar" value="1" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Aplicar Filtros
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para ver detalles del día -->
    <div class="modal fade" id="detalleDiaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header modal-header-brand-pink">
                    <h5 class="modal-title" id="detalleDiaTitle"><i class="fas fa-calendar-day me-2"></i>Detalle de Ingresos por Día</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detalleDiaBody">
                    <!-- El contenido se cargará dinámicamente -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Datos para los gráficos
        const datosIngresosDiarios = <?php echo json_encode($ingresosDiarios); ?>;
        const datosResumenMensual = <?php echo json_encode($resumenMensual); ?>;
        const ingresos = <?php echo json_encode($ingresos); ?>;
        
        // Función para mostrar el detalle de un ingreso
        function verDetalleIngreso(id) {
            // Buscar el ingreso en la lista de ingresos
            let ingresoEncontrado = null;
            
            for (const ingreso of ingresos) {
                if (ingreso.id == id) {
                    ingresoEncontrado = ingreso;
                    break;
                }
            }
            
            if (ingresoEncontrado) {
                let html = `
                    <div class="mb-3">
                        <strong>ID:</strong> ${ingresoEncontrado.id}
                    </div>
                    <div class="mb-3">
                        <strong>Fecha:</strong> ${formatDate(ingresoEncontrado.fecha_ingreso)}
                    </div>
                    <div class="mb-3">
                        <strong>Cliente:</strong> ${ingresoEncontrado.cliente_dni != 'N/A' ? 
                            (ingresoEncontrado.apellidos + ', ' + ingresoEncontrado.nombres) : 'Sin cliente asociado'}
                    </div>
                    <div class="mb-3">
                        <strong>Concepto:</strong> ${ingresoEncontrado.concepto}
                    </div>
                    <div class="mb-3">
                        <strong>Monto:</strong> S/. ${parseFloat(ingresoEncontrado.monto).toFixed(2)}
                    </div>
                    <div class="mb-3">
                        <strong>Notas:</strong> ${ingresoEncontrado.notas || 'Sin notas adicionales'}
                    </div>
                    <div class="mb-3">
                        <strong>Fecha de registro:</strong> ${formatDate(ingresoEncontrado.fecha_registro)}
                    </div>
                `;
                
                document.getElementById('detalleIngresoBody').innerHTML = html;
            } else {
                document.getElementById('detalleIngresoBody').innerHTML = '<p class="text-center">No se encontró la información del ingreso.</p>';
            }
            
            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('detalleIngresoModal'));
            modal.show();
        }
        
        // Función para ver detalles de un día específico
        function verDetallesDia(dia) {
            // Aquí filtraremos los ingresos por el día seleccionado
            const ingresosDelDia = ingresos.filter(ingreso => ingreso.fecha_ingreso.substring(0, 10) === dia);
            let totalDia = 0;
            
            let html = `
                <h6 class="mb-4">Ingresos del día: ${formatDateShort(dia)}</h6>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Concepto</th>
                                <th class="text-end">Monto</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            if (ingresosDelDia.length > 0) {
                ingresosDelDia.forEach(ingreso => {
                    totalDia += parseFloat(ingreso.monto);
                    html += `
                        <tr>
                            <td>${ingreso.cliente_dni != 'N/A' && ingreso.apellidos ? 
                                (ingreso.apellidos + ', ' + ingreso.nombres) : 'Sin cliente asociado'}</td>
                            <td>${ingreso.concepto}</td>
                            <td class="text-end">S/. ${parseFloat(ingreso.monto).toFixed(2)}</td>
                        </tr>
                    `;
                });
            } else {
                html += `
                    <tr>
                        <td colspan="3" class="text-center">No se encontraron detalles para este día.</td>
                    </tr>
                `;
            }
            
            html += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2">Total del día:</th>
                                <th class="text-end">S/. ${totalDia.toFixed(2)}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `;
            
            document.getElementById('detalleDiaTitle').textContent = `Ingresos del día ${formatDateShort(dia)}`;
            document.getElementById('detalleDiaBody').innerHTML = html;
            
            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('detalleDiaModal'));
            modal.show();
        }
        
        // Función para formatear fechas
      // Función para formatear fechas - CORREGIDA
function formatDate(dateString) {
    if (!dateString) return '';
    
    try {
        // Normalizar a YYYY-MM-DD primero
        const fechaNormalizada = normalizarFecha(dateString);
        const [year, month, day] = fechaNormalizada.split('-');
        
        // Si la fecha original tenía hora
        let hora = '';
        if (dateString.includes(' ') || dateString.includes('T')) {
            const partes = dateString.split(/[T ]/);
            if (partes[1]) {
                hora = ' ' + partes[1].substring(0, 5); // HH:MM
            }
        }
        
        return `${day}/${month}/${year}${hora}`;
    } catch (error) {
        console.error("Error formateando fecha:", error);
        return dateString;
    }
}

        
        // Función para formatear fechas cortas
       // Función para formatear fechas cortas - CORREGIDA
// Función para formatear fechas cortas - CORREGIDA
function formatDateShort(dateString) {
    if (!dateString) return '';
    
    try {
        // Dividir la fecha en componentes (año, mes, día)
        const [year, month, day] = dateString.split('-');
        
        // Nombres de días de la semana en español
        const diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        
        // Crear la fecha (usando UTC para evitar ajustes de zona horaria)
        const date = new Date(year, month-1, day);
        const diaSemana = diasSemana[date.getDay()];
        
        return `${day}/${month}/${year} (${diaSemana})`;
    } catch (error) {
        console.error("Error formateando fecha corta:", error);
        return dateString; // Devolver el valor original si hay error
    }
}

// Función para obtener la fecha actual en formato peruano
function getFechaActualLima() {
    const now = new Date();
    const day = String(now.getDate()).padStart(2, '0');
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const year = now.getFullYear();
    
    return `${day}/${month}/${year}`;
}

// Función para verificar si una fecha coincide con hoy
function esHoy(fechaString) {
    // Normalizar la fecha de entrada
    const fechaNormalizada = normalizarFecha(fechaString);
    
    // Obtener hoy en formato YYYY-MM-DD
    const hoy = new Date();
    const hoyFormateado = hoy.toISOString().split('T')[0];
    
    return fechaNormalizada === hoyFormateado;
}

// Para actualizar la fecha en el encabezado si es necesario
document.addEventListener('DOMContentLoaded', function() {
    // Si hay un elemento para mostrar la fecha actual
    const fechaElemento = document.getElementById('fecha_actual');
    if (fechaElemento) {
        fechaElemento.textContent = getFechaActualLima();
    }
});
        
        // Inicializar gráficos cuando el DOM esté cargado
        document.addEventListener('DOMContentLoaded', function() {
            // Preparar datos para el gráfico de ingresos
            const diasLabels = Object.keys(datosIngresosDiarios).map(dia => formatDateShort(dia));
            const ingresosDatos = Object.values(datosIngresosDiarios);
            
            // Gráfico de ingresos general — gradiente
            const ctxIngresos = document.getElementById('ingresosChart').getContext('2d');
            const gradBar = ctxIngresos.createLinearGradient(0, 0, 0, 350);
            gradBar.addColorStop(0, 'rgba(233, 30, 140, 0.88)');
            gradBar.addColorStop(1, 'rgba(139, 71, 137, 0.75)');
            new Chart(ctxIngresos, {
                type: 'bar',
                data: {
                    labels: diasLabels.slice(0, 7).reverse(),
                    datasets: [{
                        label: 'Ingresos por día (S/.)',
                        data: ingresosDatos.slice(0, 7).reverse(),
                        backgroundColor: gradBar,
                        borderColor: 'rgba(233,30,140,0)',
                        borderWidth: 0,
                        borderRadius: 10,
                        borderSkipped: false,
                        hoverBackgroundColor: 'rgba(233,30,140,0.95)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.88)',
                            titleFont: { size: 13, weight: '700' },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(ctx) {
                                    return '  S/. ' + ctx.parsed.y.toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2});
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                            ticks: {
                                callback: function(v) { return 'S/. ' + v; },
                                color: '#64748b', font: { size: 12 }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#64748b', font: { size: 11 } }
                        }
                    }
                }
            });
            
            // Preparar datos para el gráfico de ingresos mensuales
            const mesesLabels = Object.keys(datosResumenMensual).map(mes => {
                const fecha = new Date(mes + '-01');
                return fecha.toLocaleDateString('es-ES', { month: 'long', year: 'numeric' });
            });
            const ingresosMensuales = Object.values(datosResumenMensual);
            
            // Gráfico de ingresos mensuales — gradiente
            const ctxMensual = document.getElementById('ingresosMensualesChart').getContext('2d');
            const gradLine = ctxMensual.createLinearGradient(0, 0, 0, 380);
            gradLine.addColorStop(0, 'rgba(233, 30, 140, 0.28)');
            gradLine.addColorStop(0.6, 'rgba(139, 71, 137, 0.10)');
            gradLine.addColorStop(1, 'rgba(233, 30, 140, 0)');
            new Chart(ctxMensual, {
                type: 'line',
                data: {
                    labels: mesesLabels.reverse(),
                    datasets: [{
                        label: 'Ingresos mensuales (S/.)',
                        data: ingresosMensuales.reverse(),
                        backgroundColor: gradLine,
                        borderColor: '#E91E8C',
                        borderWidth: 3,
                        tension: 0.42,
                        fill: true,
                        pointRadius: 6,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#E91E8C',
                        pointBorderWidth: 3,
                        pointHoverRadius: 9,
                        pointHoverBackgroundColor: '#E91E8C',
                        pointHoverBorderColor: '#fff',
                        pointHoverBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15,23,42,0.88)',
                            titleFont: { size: 13, weight: '700' },
                            bodyFont: { size: 13 },
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: {
                                label: function(ctx) {
                                    return '  S/. ' + ctx.parsed.y.toLocaleString('es-PE', {minimumFractionDigits:2, maximumFractionDigits:2});
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                            ticks: {
                                callback: function(v) { return 'S/. ' + v; },
                                color: '#64748b', font: { size: 12 }
                            }
                        },
                        x: {
                            grid: { color: 'rgba(0,0,0,0.04)' },
                            ticks: { color: '#64748b', font: { size: 12 } }
                        }
                    }
                }
            });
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
    function normalizarFecha(fechaStr) {
    if (!fechaStr) return '';
    
    // Si ya es ISO (YYYY-MM-DD)
    if (/^\d{4}-\d{2}-\d{2}/.test(fechaStr)) {
        return fechaStr.split('T')[0].split(' ')[0];
    }
    
    // Si es formato DD/MM/YYYY
    if (/^\d{1,2}\/\d{1,2}\/\d{4}/.test(fechaStr)) {
        const partes = fechaStr.split('/');
        return `${partes[2]}-${partes[1].padStart(2, '0')}-${partes[0].padStart(2, '0')}`;
    }
    
    // Para otros formatos, usar Date
    try {
        const fecha = new Date(fechaStr);
        return fecha.toISOString().split('T')[0];
    } catch (e) {
        console.error("Error normalizando fecha:", e);
        return fechaStr;
    }
}
    console.log('Zona horaria del navegador:', Intl.DateTimeFormat().resolvedOptions().timeZone);
console.log('Fecha actual del navegador:', new Date().toLocaleString('es-PE'));
console.log('Fecha Y-m-d calculada:', new Date().toISOString().split('T')[0]);
    </script>
</body>
</html>