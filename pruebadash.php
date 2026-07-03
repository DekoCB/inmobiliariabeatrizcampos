<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_prueba";
$password = "AHJB231S-a";
$dbname = "u188616411_prueba";  // Cambia esto por el nombre de tu base de datos
    

// Crear conexión para la base de datos leon (clientes e ingresos)
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");
// Add this to your PHP section
$egresosDiarios = [];
$sql_egresos_diarios = "SELECT DATE(fecha) as fecha, SUM(monto) as total 
                       FROM egresos 
                       WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                       GROUP BY DATE(fecha)
                       ORDER BY fecha";
$result_egresos_diarios = $conn->query($sql_egresos_diarios);
if ($result_egresos_diarios && $result_egresos_diarios->num_rows > 0) {
    while ($row = $result_egresos_diarios->fetch_assoc()) {
        $egresosDiarios[$row['fecha']] = (float)$row['total'];
    }
}

// Then in your JavaScript section, replace the hardcoded data:
// Obtener estadísticas de clientes
$stats = [];

// Total de clientes
$result = $conn->query("SELECT COUNT(*) as total FROM clientes");
$totalClientes = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;

// Clientes con lotes reservados
$result = $conn->query("SELECT COUNT(*) as total FROM clientes WHERE estado = 'reservado'");
$clientesReservados = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;

// Clientes en financiamiento
$result = $conn->query("SELECT COUNT(*) as total FROM clientes WHERE estado = 'financiamiento'");
$clientesFinanciamiento = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;

// Clientes con pagos al contado
$result = $conn->query("SELECT COUNT(*) as total FROM clientes WHERE estado = 'contado'");
$clientesContado = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;

// Clientes por asesor
$result = $conn->query("SELECT asesor, COUNT(*) as total FROM clientes GROUP BY asesor");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $stats['clientes_' . strtolower($row['asesor'])] = $row['total'];
    }
}


// Inicializar variables para ingresos
$ingresos = [];
$totalIngresos = 0;
$ingresosDiarios = [];
$totalDiario = 0;
$maxIngreso = 0;
$resumenMensual = [];

// Verificar si la tabla de ingresos existe
$tableIngresos = $conn->query("SHOW TABLES LIKE 'ingresos'");

// Obtener datos de ingresos si la tabla existe
if ($tableIngresos->num_rows > 0) {
    // Por defecto, mostrar el mes actual
    $fechaInicio = date('Y-m-01'); // Primer día del mes actual
    $fechaFin = date('Y-m-t'); // Último día del mes actual
    
    // Consulta para obtener ingresos del mes actual
    $sqlIngresos = "SELECT i.*, c.nombres, c.apellidos 
                   FROM ingresos i 
                   LEFT JOIN clientes c ON i.cliente_dni = c.dni 
                   WHERE i.fecha_ingreso >= ? AND i.fecha_ingreso <= ?
                   ORDER BY i.fecha_ingreso DESC";
    
    $stmtIngresos = $conn->prepare($sqlIngresos);
    if ($stmtIngresos) {
        $stmtIngresos->bind_param("ss", $fechaInicio, $fechaFin);
        $stmtIngresos->execute();
        $resultIngresos = $stmtIngresos->get_result();
        
        // Procesar resultados
        if ($resultIngresos) {
            while ($ingreso = $resultIngresos->fetch_assoc()) {
                $ingresos[] = $ingreso;
                $totalIngresos += $ingreso['monto'];
                
                // Agrupar por día para ingresos diarios
                $dia = date('Y-m-d', strtotime($ingreso['fecha_ingreso']));
                if (!isset($ingresosDiarios[$dia])) {
                    $ingresosDiarios[$dia] = 0;
                }
                $ingresosDiarios[$dia] += $ingreso['monto'];
                
                // Si es hoy, sumar al total diario
                if ($dia == date('Y-m-d')) {
                    $totalDiario += $ingreso['monto'];
                }
                
                // Buscar el máximo ingreso
                if ($ingreso['monto'] > $maxIngreso) {
                    $maxIngreso = $ingreso['monto'];
                }
            }
            
            // Calcular resumen por mes
            foreach ($ingresos as $ingreso) {
                $mes = date('Y-m', strtotime($ingreso['fecha_ingreso']));
                if (!isset($resumenMensual[$mes])) {
                    $resumenMensual[$mes] = 0;
                }
                $resumenMensual[$mes] += $ingreso['monto'];
            }
        }
        $stmtIngresos->close();
    }
    
    // Consulta para obtener todos los ingresos (para estadísticas totales)
    $sqlTodos = "SELECT SUM(monto) as total FROM ingresos";
    $resultTodos = $conn->query($sqlTodos);
    if ($resultTodos && $resultTodos->num_rows > 0) {
        $totalHistorico = $resultTodos->fetch_assoc()['total'];
    } else {
        $totalHistorico = 0;
    }
    
    // Obtener el ingreso más alto histórico
    $sqlMax = "SELECT MAX(monto) as maximo FROM ingresos";
    $resultMax = $conn->query($sqlMax);
    if ($resultMax && $resultMax->num_rows > 0) {
        $maxHistorico = $resultMax->fetch_assoc()['maximo'];
        // Usar el máximo histórico si es mayor que el del período actual
        if ($maxHistorico > $maxIngreso) {
            $maxIngreso = $maxHistorico;
        }
    }
}

// Conexión a la base de datos de lotes (usamos la misma base de datos pero lo especificamos explícitamente)
$conn_lotes = new mysqli($servername, $username, $password, "u188616411_prueba");
// Verificar conexión
if ($conn_lotes->connect_error) {
    die("Error de conexión a base de datos de lotes: " . $conn_lotes->connect_error);
}

// Función para contar lotes por estado
function contarLotesPorEstado($connection) {
    $sql = "SELECT estado, COUNT(*) as total FROM lotes GROUP BY estado";
    $result = $connection->query($sql);
    
    $conteo = [
        'Libre' => 0,
        'Reservado' => 0,
        'Vendido' => 0
    ];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $conteo[$row['estado']] = $row['total'];
        }
    }
    
    return $conteo;
}

// SECCIÓN DE EGRESOS
// Configuración de la zona horaria
date_default_timezone_set('America/Lima');

// Filtro de categoría
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$where_clause = $categoria_filtro ? "WHERE categoria = '$categoria_filtro'" : "";

// Obtener egresos con filtro
$sql = "SELECT * FROM egresos $where_clause ORDER BY fecha DESC";
$result_egresos = $conn->query($sql);
$egresos = [];
if ($result_egresos && $result_egresos->num_rows > 0) {
    while ($row = $result_egresos->fetch_assoc()) {
        $egresos[] = $row;
    }
}

// Obtener totales por categoría
$sql_totales = "SELECT categoria, SUM(monto) as total FROM egresos GROUP BY categoria";
$result_totales = $conn->query($sql_totales);
$totales = [];

if ($result_totales && $result_totales->num_rows > 0) {
    while ($row = $result_totales->fetch_assoc()) {
        $categoria = trim($row['categoria']); // Trim any whitespace
        $totales[$categoria] = $row['total'];
    }
}

// Obtener total general de egresos
$sql_total_general = "SELECT SUM(monto) as total FROM egresos";
$result_total_general = $conn->query($sql_total_general);
$total_general_egresos = 0;
if ($result_total_general && $result_total_general->num_rows > 0) {
    $total_general_egresos = $result_total_general->fetch_assoc()['total'] ?? 0;
}

// Obtener egresos del día actual
$sql_egresos_hoy = "SELECT SUM(monto) as total FROM egresos WHERE DATE(fecha) = CURDATE()";
$result_egresos_hoy = $conn->query($sql_egresos_hoy);
$egresos_hoy = 0;
if ($result_egresos_hoy && $result_egresos_hoy->num_rows > 0) {
    $egresos_hoy = $result_egresos_hoy->fetch_assoc()['total'] ?? 0;
}

// Obtener egresos del mes actual
$sql_egresos_mes = "SELECT SUM(monto) as total FROM egresos 
                   WHERE MONTH(fecha) = MONTH(CURRENT_DATE()) 
                   AND YEAR(fecha) = YEAR(CURRENT_DATE())";
$result_egresos_mes = $conn->query($sql_egresos_mes);
$egresos_mes = 0;
if ($result_egresos_mes && $result_egresos_mes->num_rows > 0) {
    $egresos_mes = $result_egresos_mes->fetch_assoc()['total'] ?? 0;
}

// Función para formatear montos en soles
function formatoSoles($monto) {
    return 'S/. ' . number_format($monto, 2);
}

// Definición de iconos para categorías
$icons = [
    'Operativos' => 'fas fa-cogs',
    'Administrativos' => 'fas fa-file-alt',
    'Ventas' => 'fas fa-handshake',
    'Marketing Digital' => 'fas fa-laptop',
    'Marketing Físico' => 'fas fa-ad',
    'Movilidad' => 'fas fa-car',
    'Tour Inmobiliario' => 'fas fa-building',
    'Costo de Terreno' => 'fas fa-map-marked-alt',
    'Ferias Inmobiliarias' => 'fas fa-store',
    'Otros' => 'fas fa-ellipsis-h',
    '' => 'fas fa-question-circle' // Icono por defecto para categorías desconocidas
];

// Lista de todas las categorías para usar en el formulario y estadísticas
$categorias = [
    'Operativos',
    'Administrativos',
    'Ventas',
    'Marketing Digital',
    'Marketing Físico',
    'Movilidad',
    'Tour Inmobiliario',
    'Costo de Terreno',
    'Ferias Inmobiliarias',
    'Otros'
];

// Colores para las categorías
$categoria_colores = [
    'Operativos' => '#3498db',
    'Administrativos' => '#9b59b6',
    'Ventas' => '#2ecc71',
    'Marketing Digital' => '#e74c3c',
    'Marketing Físico' => '#f39c12',
    'Movilidad' => '#1abc9c',
    'Tour Inmobiliario' => '#d35400',
    'Costo de Terreno' => '#c0392b',
    'Ferias Inmobiliarias' => '#16a085',
    'Otros' => '#7f8c8d'
];

// Manejo de inserción de datos de egresos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['registrar_egreso'])) {
    // Validar y sanitizar datos de entrada
    $fecha = mysqli_real_escape_string($conn, $_POST['fecha']);
    $categoria = mysqli_real_escape_string($conn, $_POST['categoria']);
    $monto = floatval($_POST['monto']);
    $descripcion = mysqli_real_escape_string($conn, $_POST['descripcion']);
    
    $sql = "INSERT INTO egresos (fecha, categoria, monto, descripcion)
            VALUES ('$fecha', '$categoria', '$monto', '$descripcion')";
    
    if ($conn->query($sql) === TRUE) {
        // Redirigir después de guardar
        header("Location: " . $_SERVER['PHP_SELF'] . "?mensaje=ok");
        exit();
    } else {
        $mensaje = "Error: " . $conn->error;
        $tipo = "danger";
    }
}

// Obtener egresos diarios para el gráfico
$egresosDiarios = [];
$sql_egresos_diarios = "SELECT DATE(fecha) as fecha, SUM(monto) as total 
                       FROM egresos 
                       WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                       GROUP BY DATE(fecha)
                       ORDER BY fecha";
$result_egresos_diarios = $conn->query($sql_egresos_diarios);
if ($result_egresos_diarios && $result_egresos_diarios->num_rows > 0) {
    while ($row = $result_egresos_diarios->fetch_assoc()) {
        $egresosDiarios[$row['fecha']] = (float)$row['total'];
    }
}
// Obtener ingresos y egresos mensuales para el gráfico de balance
$ingresosMonthly = [];
$egresosMonthly = [];

// Obtener ingresos mensuales para los últimos 6 meses
$sql_ingresos_monthly = "SELECT DATE_FORMAT(fecha_ingreso, '%Y-%m') as month, SUM(monto) as total 
                        FROM ingresos 
                        WHERE fecha_ingreso >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
                        GROUP BY DATE_FORMAT(fecha_ingreso, '%Y-%m')
                        ORDER BY month";
$result_ingresos_monthly = $conn->query($sql_ingresos_monthly);
if ($result_ingresos_monthly && $result_ingresos_monthly->num_rows > 0) {
    while ($row = $result_ingresos_monthly->fetch_assoc()) {
        $ingresosMonthly[$row['month']] = (float)$row['total'];
    }
}

// Obtener egresos mensuales para los últimos 6 meses
$sql_egresos_monthly = "SELECT DATE_FORMAT(fecha, '%Y-%m') as month, SUM(monto) as total 
                       FROM egresos 
                       WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
                       GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                       ORDER BY month";
$result_egresos_monthly = $conn->query($sql_egresos_monthly);
if ($result_egresos_monthly && $result_egresos_monthly->num_rows > 0) {
    while ($row = $result_egresos_monthly->fetch_assoc()) {
        $egresosMonthly[$row['month']] = (float)$row['total'];
    }
}

// Call function before closing connection
$conteo = contarLotesPorEstado($conn_lotes);

// Cerrar las conexiones
$conn->close();
$conn_lotes->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestión de Proyectos</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        :root {
            --primary-color: #3a5a9c;
            --primary-light: #4b6cb7;
            --primary-dark: #182848;
            --secondary-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --gray-color: #6c757d;
            --white-color: #ffffff;
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 8px rgba(0,0,0,0.1);
            --shadow-lg: 0 8px 16px rgba(0,0,0,0.15);
            --border-radius-sm: 6px;
            --border-radius-md: 10px;
            --border-radius-lg: 16px;
            --transition-normal: all 0.3s ease;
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
      --radio: 12px;}
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .page-wrapper {
            width: 100%;
            min-height: 100vh;
            padding-bottom: 2rem;
        }
        
        /* Header Section */
        .header-section {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2rem;
            border-radius: 0 0 var(--border-radius-lg) var(--border-radius-lg);
            box-shadow: var(--shadow-md);
            text-align: center;
            margin-bottom: 2rem;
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
            background: radial-gradient(rgba(255,255,255,0.1), transparent);
            opacity: 0.6;
            z-index: 1;
        }
        
        .header-section h1 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }
        
        .header-section p {
            font-size: 1rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }
        
        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        /* Widget Grid System */
        .grid-container {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .col-1 { grid-column: span 1; }
        .col-2 { grid-column: span 2; }
        .col-3 { grid-column: span 3; }
        .col-4 { grid-column: span 4; }
        .col-5 { grid-column: span 5; }
        .col-6 { grid-column: span 6; }
        .col-7 { grid-column: span 7; }
        .col-8 { grid-column: span 8; }
        .col-9 { grid-column: span 9; }
        .col-10 { grid-column: span 10; }
        .col-11 { grid-column: span 11; }
        .col-12 { grid-column: span 12; }
        
        /* Card Components */
        .card {
            background: var(--white-color);
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            height: 100%;
            transition: var(--transition-normal);
            position: relative;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .card-header {
            padding: 1.25rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .card-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }
        
        .card-header .header-icon {
            font-size: 1.2rem;
            opacity: 0.8;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        /* Stat Cards */
        .stats-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            justify-content: center;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            padding: 1.5rem;
            width: 220px;
            text-align: center;
            transition: var(--transition-normal);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            height: 4px;
            width: 100%;
            background: var(--primary-light);
            transition: var(--transition-normal);
        }
        
        .stat-card:hover::after {
            height: 8px;
        }
        
        .stat-card.success::after { background: var(--secondary-color); }
        .stat-card.warning::after { background: var(--warning-color); }
        .stat-card.danger::after { background: var(--danger-color); }
        .stat-card.info::after { background: var(--info-color); }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            color: var(--primary-light);
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }
        
        .stat-card.success .stat-icon { color: var(--secondary-color); }
        .stat-card.warning .stat-icon { color: var(--warning-color); }
        .stat-card.danger .stat-icon { color: var(--danger-color); }
        .stat-card.info .stat-icon { color: var(--info-color); }
        
        .stat-card h3 {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }
        
        .stat-card p {
            color: var(--gray-color);
            font-size: 0.9rem;
            position: relative;
            z-index: 2;
        }
        
        /* Status Counters */
        .status-counters {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .status-counter {
            text-align: center;
            padding: 1.5rem;
            border-radius: var(--border-radius-md);
            min-width: 150px;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-normal);
            flex: 1;
            position: relative;
            overflow: hidden;
        }
        
        .status-counter::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(rgba(255,255,255,0.2), transparent);
            opacity: 0.6;
            z-index: 1;
        }
        
        .status-counter:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        
        .status-counter h3 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }
        
        .status-counter p {
            font-size: 1rem;
            position: relative;
            z-index: 2;
            font-weight: 500;
        }
        
        .status-counter.libre {
            background-color: #e3f2fd;
            color: #0d47a1;
        }
        
        .status-counter.reservado {
            background-color: #fff8e1;
            color: #ff8f00;
        }
        
        .status-counter.vendido {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        /* Mini Charts */
        .chart-container {
            position: relative;
            height: 200px;
            margin-bottom: 1rem;
        }
        
        /* Form Styling */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid rgba(0,0,0,0.1);
            border-radius: var(--border-radius-sm);
            font-size: 1rem;
            transition: var(--transition-normal);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-light);
            box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.2);
        }
        
        .btn {
            display: inline-block;
            font-weight: 600;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            user-select: none;
            border: 1px solid transparent;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            line-height: 1.5;
            border-radius: var(--border-radius-sm);
            transition: var(--transition-normal);
            cursor: pointer;
        }
        
        .btn-primary {
            color: white;
            background-color: var(--primary-light);
            border-color: var(--primary-light);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        /* Table Styling */
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        
        .table th, .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }
        
        .table th {
            background-color: var(--light-color);
            font-weight: 600;
            border-top: 1px solid rgba(0,0,0,0.1);
        }
        
        .table tbody tr {
            transition: var(--transition-normal);
        }
        
        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }
        
        /* Category Badge */
        .category-badge {
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            color: white;
            display: inline-block;
        }
        
        /* Category Summary */
        .category-summary {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .category-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: var(--border-radius-sm);
            background-color: white;
            box-shadow: var(--shadow-sm);
            transition: var(--transition-normal);
        }
        
        .category-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }
        
        .category-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 1rem;
            color: white;
        }
        
        .category-info {
            flex: 1;
        }
        
        .category-info h4 {
            font-size: 0.9rem;
            font-weight: 600;
            margin: 0 0 0.25rem 0;
            color: var(--gray-color);
        }
        
        .category-info p {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            color: var(--dark-color);
        }
        
        /* Alert Styling */
        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: none;
            border-radius: var(--border-radius-sm);
            color: white;
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 0.75rem;
            font-size: 1.2rem;
        }
        
        .alert-success {
            background-color: var(--secondary-color);
        }
        
        .alert-danger {
            background-color: var(--danger-color);
        }
        
        /* Sections */
        .section {
            margin-bottom: 2.5rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            position: relative;
            padding-bottom: 0.75rem;
            font-weight: 600;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--primary-light);
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .col-xl-6 { grid-column: span 6; }
            .col-xl-12 { grid-column: span 12; }
        }
        
        @media (max-width: 992px) {
            .col-lg-6 { grid-column: span 6; }
            .col-lg-12 { grid-column: span 12; }
            
            .stats-row {
                justify-content: center;
            }
            
            .stat-card {
                width: 45%;
                min-width: 200px;
            }
        }
        
        @media (max-width: 768px) {
            .col-md-6 { grid-column: span 6; }
            .col-md-12 { grid-column: span 12; }
            
            .grid-container {
                gap: 1rem;
            }
            
            .stat-card {
                width: 100%;
                max-width: 300px;
            }
            
            .status-counter {
                min-width: 100%;
            }
        }
        
        @media (max-width: 576px) {
            .col-sm-12 { grid-column: span 12; }
            
            .status-counters {
                flex-direction: column;
            }
            
            .category-summary {
                grid-template-columns: 1fr;
            }
        }
        
        /* Progress Bar Component */
        .progress {
            height: 8px;
            overflow: hidden;
            background-color: #e9ecef;
            border-radius: 50px;
            margin-top: 0.5rem;
        }
        
        .progress-bar {
            height: 100%;
            border-radius: 50px;
            transition: width 0.6s ease;
        }
        
        /* Dashboard Navigation */
        .dashboard-nav {
            background: white;
            padding: 1rem;
            border-radius: var(--border-radius-md);
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
        }
        
        .nav-link {
            padding: 0.75rem 1.25rem;
            color: var(--dark-color);
            text-decoration: none;
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
        }
        
        .nav-link i {
            margin-right: 0.5rem;
        }
        
        .nav-link:hover {
            background-color: rgba(0,0,0,0.05);
        }
        
        .nav-link.active {
            background-color: var(--primary-light);
            color: white;
        }
        
        /* Summary Box */
        .summary-box {
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: var(--border-radius-sm);
            margin-top: 1rem;
            text-align: center;
        }
        
        .summary-box h4 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }
        
        .summary-box p {
            color: var(--gray-color);
            margin: 0;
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
    /* Estilos para el botón de impresión */
.print-button-container {
    text-align: right;
    margin: 10px 20px;
    position: relative;
    z-index: 100;
}

.print-button {
  background-color: #3498db;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: background-color 0.3s;
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.print-button:hover {
    background-color: #2980b9;
}

.print-button i {
    font-size: 18px;
}

/* Estilos para la impresión */
@media print {
    body {
        padding: 0;
        margin: 0;
    }
    
    .print-button-container,
    #boton_menu,
    nav,
    #overlay_menu,
    footer,
    .no-print {
        display: none !important;
    }
    
    .section, .card {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    
    .grid-container {
        display: block;
    }
    
    .col-12, .col-lg-6, .col-md-12 {
        width: 100%;
        max-width: 100%;
        flex: 0 0 100%;
    }
    
    .card {
        border: 1px solid #ddd;
        box-shadow: none;
        margin-bottom: 20px;
    }
    
    .chart-container {
        height: 300px !important;
    }
    
    h2.section-title {
        font-size: 24px;
        margin-top: 20px;
        margin-bottom: 15px;
        color: #000;
    }
    
    .card-header h3 {
        font-size: 18px;
        color: #000;
    }
    
    /* Asegurarse de que los gráficos se vean bien */
    canvas {
        max-width: 100% !important;
    }
    
    /* Dar más espacio al contenido */
    .container {
        max-width: 100% !important;
        padding: 0 !important;
    }
}
/* Encabezado para impresión */
.print-header {
    display: none;
    text-align: center;
    margin-bottom: 20px;
}

.print-header h1 {
    font-size: 24px;
    margin-bottom: 5px;
}

.print-header p {
    font-size: 14px;
    color: #666;
}

@media print {
    .print-header {
        display: block;
    }
}
    </style>
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="header-section">
            <h1><i class="fas fa-chart-line"></i> Dashboard prueba</h1>
            <p>Panel de control y gestión del proyecto inmobiliario</p>
        </div>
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
        
        <div class="discreto_overlay" id="overlay_menu"></div>
        
        <div class="elegante_navegacion" id="nav_principal">
         <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="pruebadash.php" class="encantador_enlace activo ">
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
  <a href="pruebalotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="pruebaclientes.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="pruebacobranza.php" class="encantador_enlace">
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
              <a href="pruebaingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaflujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="pruebadocumento.php" class="encantador_enlace  ">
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
        <div class="main-container">
            <!-- Dashboard Navigation -->
           
            
            <!-- Sección de Estadísticas de Clientes -->
            <div class="section">
                <h2 class="section-title">Estadísticas de Clientes</h2>
                
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3><?php echo $totalClientes; ?></h3>
                        <p>Total de clientes</p>
                    </div>
                    
                    <div class="stat-card warning">
                        <div class="stat-icon">
                            <i class="fas fa-bookmark"></i>
                        </div>
                        <h3><?php echo $clientesReservados; ?></h3>
                        <p>Lotes reservados</p>
                    </div>
                    
                    <div class="stat-card info">
                        <div class="stat-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <h3><?php echo $clientesFinanciamiento; ?></h3>
                        <p>En financiamiento</p>
                    </div>
                    
                    <div class="stat-card success">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h3><?php echo $clientesContado; ?></h3>
                        <p>Pagos al contado</p>
                    </div>
                </div>
            </div>
            
            <!-- Grid Layout for Charts and Status -->
            <div class="grid-container">
                <!-- Asesores Chart -->
                <div class="col-12 col-lg-6 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-user-tie me-2"></i> Clientes por Asesor</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="asesoresChart"></canvas>
                            </div>
                            <div class="stats-row">
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                    <h3><?php echo isset($stats['clientes_missael']) ? $stats['clientes_missael'] : 0; ?></h3>
                                    <p>Clientes de Missael</p>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                    <h3><?php echo isset($stats['clientes_miguel']) ? $stats['clientes_miguel'] : 0; ?></h3>
                                    <p>Clientes de Miguel</p>
                                </div>
                                <div class="stat-card">
    <div class="stat-icon">
        <i class="fas fa-user-tie"></i>
    </div>
    <h3><?php echo isset($stats['clientes_jorge']) ? $stats['clientes_jorge'] : 0; ?></h3>
    <p>Clientes de Jorge</p>
</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Estado de Lotes -->
                <div class="col-12 col-lg-6 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-chart-pie me-2"></i> Estado de Lotes</h3>
                        </div>
                        <div class="card-body">
                            <!-- Chart for Lot Status -->
                            <div class="chart-container">
                                <canvas id="lotesChart"></canvas>
                            </div>
                            
                            <div class="status-counters">
                                <div class="status-counter libre">
                                    <h3><?php echo $conteo['Libre']; ?></h3>
                                    <p><i class="fas fa-check-circle me-2"></i> Lotes Libres</p>
                                </div>
                                <div class="status-counter reservado">
                                    <h3><?php echo $conteo['Reservado']; ?></h3>
                                    <p><i class="fas fa-clock me-2"></i> Lotes Reservados</p>
                                </div>
                                <div class="status-counter vendido">
                                    <h3><?php echo $conteo['Vendido']; ?></h3>
                                    <p><i class="fas fa-dollar-sign me-2"></i> Lotes Vendidos</p>
                                </div>
                            </div>
                            
                            <div class="summary-box">
                                <h4>Total de Lotes: <?php echo array_sum($conteo); ?></h4>
                                <p>Distribución de estados de lotes en el proyecto</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Ingresos Section -->
                <div class="col-12 col-lg-6 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-money-bill-wave me-2"></i> Resumen de Ingresos</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="ingresosChart"></canvas>
                            </div>
                            
                            <div class="grid-container" style="margin-bottom: 0;">
                                <div class="col-6 col-sm-12">
                                    <div class="stat-card info">
                                        <div class="stat-icon">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <h3><?php echo formatoSoles($totalDiario); ?></h3>
                                        <p>Ingresos Hoy</p>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-12">
                                    <div class="stat-card success">
                                        <div class="stat-icon">
                                            <i class="fas fa-calendar-week"></i>
                                        </div>
                                        <h3><?php echo formatoSoles($totalIngresos); ?></h3>
                                        <p>Ingresos del Mes</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Egresos Section -->
                <div class="col-12 col-lg-6 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-file-invoice-dollar me-2"></i> Resumen de Egresos</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="egresosChart"></canvas>
                            </div>
                            
                            <div class="grid-container" style="margin-bottom: 0;">
                                <div class="col-6 col-sm-12">
                                    <div class="stat-card danger">
                                        <div class="stat-icon">
                                            <i class="fas fa-calendar-day"></i>
                                        </div>
                                        <h3><?php echo formatoSoles($egresos_hoy); ?></h3>
                                        <p>Egresos Hoy</p>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-12">
                                    <div class="stat-card danger">
                                        <div class="stat-icon">
                                            <i class="fas fa-calendar-week"></i>
                                        </div>
                                        <h3><?php echo formatoSoles($egresos_mes); ?></h3>
                                        <p>Egresos del Mes</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Balance General -->
            <div class="section">
                <h2 class="section-title">Balance General</h2>
                
                <div class="grid-container">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-balance-scale me-2"></i> Balance Mensual</h3>
                            </div>
                            <div class="card-body">
                                <div class="chart-container" style="height: 300px;">
                                    <canvas id="balanceChart"></canvas>
                                </div>
                                
                                <div class="grid-container" style="margin-top: 1.5rem; margin-bottom: 0;">
                                    <div class="col-4 col-md-12">
                                        <div class="stat-card success">
                                            <div class="stat-icon">
                                                <i class="fas fa-arrow-up"></i>
                                            </div>
                                            <h3><?php echo formatoSoles($totalIngresos); ?></h3>
                                            <p>Total Ingresos</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-4 col-md-12">
                                        <div class="stat-card danger">
                                            <div class="stat-icon">
                                                <i class="fas fa-arrow-down"></i>
                                            </div>
                                            <h3><?php echo formatoSoles($total_general_egresos); ?></h3>
                                            <p>Total Egresos</p></div>
                                    </div>
                                    
                                    <div class="col-4 col-md-12">
                                        <div class="stat-card <?php echo ($totalIngresos - $total_general_egresos) >= 0 ? 'success' : 'danger'; ?>">
                                            <div class="stat-icon">
                                                <i class="fas fa-calculator"></i>
                                            </div>
                                            <h3><?php echo formatoSoles($totalIngresos - $total_general_egresos); ?></h3>
                                            <p>Balance Neto</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Categorías de Egresos Section -->
            <div class="section">
                <h2 class="section-title">Categorías de Egresos</h2>
                
                <div class="grid-container">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-tags me-2"></i> Distribución por Categoría</h3>
                            </div>
                            <div class="card-body">
                                <div class="grid-container" style="margin-bottom: 0;">
                                    <div class="col-5 col-lg-12">
                                        <div class="chart-container" style="height: 350px;">
                                            <canvas id="categoriesChart"></canvas>
                                        </div>
                                    </div>
                                    <div class="col-7 col-lg-12">
                                        <div class="category-summary">
                                            <?php foreach ($categorias as $categoria) : 
                                                $total = isset($totales[$categoria]) ? $totales[$categoria] : 0;
                                                $color = isset($categoria_colores[$categoria]) ? $categoria_colores[$categoria] : '#7f8c8d';
                                                $icon = isset($icons[$categoria]) ? $icons[$categoria] : 'fas fa-question-circle';
                                            ?>
                                            <div class="category-item">
                                                <div class="category-icon" style="background-color: <?php echo $color; ?>">
                                                    <i class="<?php echo $icon; ?>"></i>
                                                </div>
                                                <div class="category-info">
                                                    <h4><?php echo $categoria; ?></h4>
                                                    <p><?php echo formatoSoles($total); ?></p>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="print-button-container">
    <button id="printDashboard" class="print-button">
        <i class="fas fa-print"></i> Imprimir Reporte
    </button>
</div>
<div class="print-header">
    <h1>Reporte del Dashboard - prueba</h1>
    <p>Fecha: <span id="printDate"></span></p>
</div>
            <!-- Formulario de Registro de Egresos -->
            
    <!-- Scripts para gráficos -->
    <script>
        // Configuración común de los gráficos
        Chart.defaults.font.family = 'Segoe UI, Tahoma, Geneva, Verdana, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#6c757d';
        
        // Función para crear colores con transparencia
        function getColor(color, alpha = 1) {
            // Si es un color hexadecimal, convertirlo a rgba
            if (color.startsWith('#')) {
                const r = parseInt(color.slice(1, 3), 16);
                const g = parseInt(color.slice(3, 5), 16);
                const b = parseInt(color.slice(5, 7), 16);
                return `rgba(${r}, ${g}, ${b}, ${alpha})`;
            }
            // Si ya es rgba, modificar la transparencia
            return color.replace(/[\d\.]+\)$/, `${alpha})`);
        }
        
        // Gráfico de Lotes
        const ctxLotes = document.getElementById('lotesChart').getContext('2d');
        const lotesChart = new Chart(ctxLotes, {
            type: 'doughnut',
            data: {
                labels: ['Libres', 'Reservados', 'Vendidos'],
                datasets: [{
                    data: [
                        <?php echo $conteo['Libre']; ?>,
                        <?php echo $conteo['Reservado']; ?>,
                        <?php echo $conteo['Vendido']; ?>
                    ],
                    backgroundColor: [
                        '#3498db',
                        '#f39c12',
                        '#2ecc71'
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            boxWidth: 12,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico de Asesores
       const ctxAsesores = document.getElementById('asesoresChart').getContext('2d');
const asesoresChart = new Chart(ctxAsesores, {
    type: 'bar',
    data: {
        labels: ['Missael', 'Miguel', 'Jorge'],
        datasets: [{
            label: 'Clientes por Asesor',
            data: [
                <?php echo isset($stats['clientes_missael']) ? $stats['clientes_missael'] : 0; ?>,
                <?php echo isset($stats['clientes_miguel']) ? $stats['clientes_miguel'] : 0; ?>,
                <?php echo isset($stats['clientes_jorge']) ? $stats['clientes_jorge'] : 0; ?>
            ],
            backgroundColor: [
                getColor('#4b6cb7', 0.7),
                getColor('#3a5a9c', 0.7),
                getColor('#2a4a8c', 0.7)
            ],
            borderColor: [
                '#4b6cb7',
                '#3a5a9c',
                '#2a4a8c'
            ],
            borderWidth: 1,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
        // Gráfico de Ingresos
        const ctxIngresos = document.getElementById('ingresosChart').getContext('2d');
        // Generar datos de muestra para el gráfico de ingresos
        const ingresosLabels = [];
        const ingresosData = [];
        
        // Generamos los últimos 7 días
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            const day = date.getDate().toString().padStart(2, '0');
            const month = (date.getMonth() + 1).toString().padStart(2, '0');
            ingresosLabels.push(`${day}/${month}`);
            
            // Datos aleatorios para ejemplificar (en un caso real se usarían los datos reales)
            // Esta parte será reemplazada por datos reales de la base de datos
            <?php
            // Convertimos los ingresos diarios a un formato utilizable para JavaScript
            echo "const ingresosDiarios = " . json_encode($ingresosDiarios) . ";";
            ?>
            
            const dateStr = date.toISOString().split('T')[0];
            ingresosData.push(ingresosDiarios[dateStr] || 0);
        }
        
        const ingresosChart = new Chart(ctxIngresos, {
            type: 'line',
            data: {
                labels: ingresosLabels,
                datasets: [{
                    label: 'Ingresos Diarios',
                    data: ingresosData,
                    backgroundColor: getColor('#2ecc71', 0.2),
                    borderColor: '#2ecc71',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#2ecc71',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'S/. ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Ingresos: S/. ' + context.raw.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico de Egresos
        const ctxEgresos = document.getElementById('egresosChart').getContext('2d');
        // Generar datos de muestra para el gráfico de egresos
        // Similar a ingresos pero con otra serie de datos
        // Esta parte debe conectarse a datos reales
        
        const egresosChart = new Chart(ctxEgresos, {
            type: 'line',
            data: {
                labels: ingresosLabels, // Usamos las mismas etiquetas para mantener coherencia
                datasets: [{
                    label: 'Egresos Diarios',
                    data: [
    <?php
    // Generamos los últimos 7 días
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        echo isset($egresosDiarios[$date]) ? $egresosDiarios[$date] : 0;
        if ($i > 0) echo ", ";
    }
    ?>
], // Reemplazar con datos reales
                    backgroundColor: getColor('#e74c3c', 0.2),
                    borderColor: '#e74c3c',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#e74c3c',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'S/. ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Egresos: S/. ' + context.raw.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico de Balance
        const ctxBalance = document.getElementById('balanceChart').getContext('2d');
        // Generar datos de muestra para cada mes
        const meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const mesActual = new Date().getMonth();
        const mesesEtiquetas = [];
        
        // Tomamos los últimos 6 meses hasta el actual
        for (let i = 5; i >= 0; i--) {
            const mesIndex = (mesActual - i + 12) % 12; // Para manejar el ciclo de 12 meses
            mesesEtiquetas.push(meses[mesIndex]);
        }
        
        const balanceChart = new Chart(ctxBalance, {
            type: 'bar',
            data: {
                labels: mesesEtiquetas,
                datasets: [
                    {
                        label: 'Ingresos',
                        data: [
    <?php
    // Datos para los últimos 6 meses
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        echo isset($ingresosMonthly[$month]) ? $ingresosMonthly[$month] : 0;
        if ($i > 0) echo ", ";
    }
    ?>
], // Reemplazar con datos reales
                        backgroundColor: getColor('#2ecc71', 0.7),
                        borderColor: '#2ecc71',
                        borderWidth: 1,
                        borderRadius: 6,
                        stack: 'Stack 0'
                    },
                    {
                        label: 'Egresos',
                        data: [
    <?php
    // Datos para los últimos 6 meses
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        echo isset($egresosMonthly[$month]) ? $egresosMonthly[$month] : 0;
        if ($i > 0) echo ", ";
    }
    ?>
], // Reemplazar con datos reales
                        backgroundColor: getColor('#e74c3c', 0.7),
                        borderColor: '#e74c3c',
                        borderWidth: 1,
                        borderRadius: 6,
                        stack: 'Stack 1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'S/. ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': S/. ' + context.raw.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Gráfico de Categorías de Egresos
        const ctxCategories = document.getElementById('categoriesChart').getContext('2d');
        
        const categoriesChart = new Chart(ctxCategories, {
            type: 'doughnut',
            data: {
                labels: [
                    <?php 
                    foreach ($categorias as $categoria) {
                        echo "'" . $categoria . "', ";
                    }
                    ?>
                ],
                datasets: [{
                    data: [
                        <?php 
                        foreach ($categorias as $categoria) {
                            $total = isset($totales[$categoria]) ? $totales[$categoria] : 0;
                            echo $total . ", ";
                        }
                        ?>
                    ],
                    backgroundColor: [
                        <?php 
                        foreach ($categorias as $categoria) {
                            $color = isset($categoria_colores[$categoria]) ? $categoria_colores[$categoria] : '#7f8c8d';
                            echo "'" . $color . "', ";
                        }
                        ?>
                    ],
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            boxWidth: 12,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: S/. ${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                }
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
    // Actualizar la fecha en el encabezado de impresión
function updatePrintDate() {
    const now = new Date();
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    document.getElementById('printDate').textContent = now.toLocaleDateString('es-PE', options);
}

// Actualizar fecha antes de imprimir
document.getElementById('printDashboard').addEventListener('click', updatePrintDate);
// Esperar a que el DOM esté completamente cargado
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando botón de impresión');
    
    // Buscar el botón de impresión
    const printButton = document.getElementById('printDashboard');
    
    // Verificar si el botón existe
    if (printButton) {
        console.log('Botón de impresión encontrado, añadiendo evento');
        
        // Añadir evento de clic
        printButton.addEventListener('click', function() {
            console.log('Botón de impresión clickeado');
            window.print();
        });
    } else {
        console.error('No se encontró el botón de impresión con ID "printDashboard"');
    }
});
    </script>
</body>
</html>