<?php
require_once 'verificar_permisos.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_amelia";
$password = "Piero2007-";
$dbname = "u188616411_amelia";  // Cambia esto por el nombre de tu base de datos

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
$conn_lotes = new mysqli($servername, $username, $password, "u188616411_amelia");
// Verificar conexión
if ($conn_lotes->connect_error) {
    die("Error de conexión a base de datos de lotes: " . $conn_lotes->connect_error);
}

// Función para contar lotes por estado
function contarLotesPorEstado($connection) {
    $sql = "SELECT estado, COUNT(*) as total FROM lotes GROUP BY estado";
    $result = $connection->query($sql);
    
    // Initialize all possible states to 0
    $conteo = [
        'Libre' => 0,
        'Reservado' => 0,
        'Financiamiento' => 0, // This was missing in the original
        'Vendido' => 0
    ];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Only update if the state exists in our expected states
            if (array_key_exists($row['estado'], $conteo)) {
                $conteo[$row['estado']] = $row['total'];
            }
        }
    }
    
    return $conteo;
}

$fechaInicio = date('Y-m-01'); // Primer día del mes actual
$fechaFin = date('Y-m-t'); // Último día del mes actual

// INGRESOS DEL MES ACTUAL (para tarjetas)
$sql_ingresos_mes_actual = "SELECT SUM(monto) as total FROM ingresos 
                           WHERE fecha_ingreso BETWEEN '$fechaInicio' AND '$fechaFin'";
$result_ingresos_mes_actual = $conn->query($sql_ingresos_mes_actual);
$ingresos_mes_actual = 0;
if ($result_ingresos_mes_actual && $result_ingresos_mes_actual->num_rows > 0) {
    $ingresos_mes_actual = $result_ingresos_mes_actual->fetch_assoc()['total'] ?? 0;
}

// EGRESOS DEL MES ACTUAL (ya existe pero verificamos)
$sql_egresos_mes_actual = "SELECT SUM(monto) as total FROM egresos 
                          WHERE fecha BETWEEN '$fechaInicio' AND '$fechaFin'";
$result_egresos_mes_actual = $conn->query($sql_egresos_mes_actual);
$egresos_mes_actual = 0;
if ($result_egresos_mes_actual && $result_egresos_mes_actual->num_rows > 0) {
    $egresos_mes_actual = $result_egresos_mes_actual->fetch_assoc()['total'] ?? 0;
}

// INGRESOS DIARIOS PARA EL GRÁFICO (corregir el loop de datos)
$ingresosDiarios = [];
$sql_ingresos_diarios = "SELECT DATE(fecha_ingreso) as fecha, SUM(monto) as total 
                        FROM ingresos 
                        WHERE fecha_ingreso >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                        GROUP BY DATE(fecha_ingreso)
                        ORDER BY fecha";
$result_ingresos_diarios = $conn->query($sql_ingresos_diarios);
if ($result_ingresos_diarios && $result_ingresos_diarios->num_rows > 0) {
    while ($row = $result_ingresos_diarios->fetch_assoc()) {
        $ingresosDiarios[$row['fecha']] = (float)$row['total'];
    }
}



// DEBUG: Mostrar valores para verificar
echo "<!-- DEBUG INFO:\n";
echo "Ingresos mes actual: " . $ingresos_mes_actual . "\n";
echo "Egresos mes actual: " . $egresos_mes_actual . "\n";
echo "Variable totalIngresos (vieja): " . ($totalIngresos ?? 'undefined') . "\n";
echo "Mes actual: " . date('Y-m') . "\n";
echo "Ingresos mensuales array: " . print_r($ingresosMonthly, true) . "\n";
echo "Egresos mensuales array: " . print_r($egresosMonthly, true) . "\n";
echo "-->";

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

// Obtener total general de egresos (HISTÓRICO)
$sql_total_general = "SELECT SUM(monto) as total FROM egresos";
$result_total_general = $conn->query($sql_total_general);
$total_general_egresos = 0;
if ($result_total_general && $result_total_general->num_rows > 0) {
    $total_general_egresos = $result_total_general->fetch_assoc()['total'] ?? 0;
}

// NUEVO: Obtener egresos del mes actual (para balance mensual)
$fechaInicio = date('Y-m-01'); // Primer día del mes actual
$fechaFin = date('Y-m-t'); // Último día del mes actual

$sql_egresos_mes_actual = "SELECT SUM(monto) as total FROM egresos 
                          WHERE fecha BETWEEN '$fechaInicio' AND '$fechaFin'";
$result_egresos_mes_actual = $conn->query($sql_egresos_mes_actual);
$egresos_mes_actual = 0;
if ($result_egresos_mes_actual && $result_egresos_mes_actual->num_rows > 0) {
    $egresos_mes_actual = $result_egresos_mes_actual->fetch_assoc()['total'] ?? 0;
}

// Obtener egresos del día actual
$sql_egresos_hoy = "SELECT SUM(monto) as total FROM egresos WHERE DATE(fecha) = CURDATE()";
$result_egresos_hoy = $conn->query($sql_egresos_hoy);
$egresos_hoy = 0;
if ($result_egresos_hoy && $result_egresos_hoy->num_rows > 0) {
    $egresos_hoy = $result_egresos_hoy->fetch_assoc()['total'] ?? 0;
}

// Obtener egresos del mes actual (manteniendo la variable original para otros usos)
$sql_egresos_mes = "SELECT SUM(monto) as total FROM egresos 
                   WHERE MONTH(fecha) = MONTH(CURRENT_DATE()) 
                   AND YEAR(fecha) = YEAR(CURRENT_DATE())";
$result_egresos_mes = $conn->query($sql_egresos_mes);
$egresos_mes = 0;
if ($result_egresos_mes && $result_egresos_mes->num_rows > 0) {
    $egresos_mes = $result_egresos_mes->fetch_assoc()['total'] ?? 0;
}

// NUEVO: Calcular totales históricos para comparación
$sql_total_historico_ingresos = "SELECT SUM(monto) as total FROM ingresos";
$result_total_historico_ingresos = $conn->query($sql_total_historico_ingresos);
$total_historico_ingresos = 0;
if ($result_total_historico_ingresos && $result_total_historico_ingresos->num_rows > 0) {
    $total_historico_ingresos = $result_total_historico_ingresos->fetch_assoc()['total'] ?? 0;
}
$conteo_lotes = contarLotesPorEstado($conn_lotes);

// Asignar variables individuales para compatibilidad con el HTML existente
$lotesLibres = $conteo_lotes['Libre'];
$lotesReservados = $conteo_lotes['Reservado'];
$lotesFinanciamiento = $conteo_lotes['Financiamiento']; // Esta era la que faltaba
$lotesVendidos = $conteo_lotes['Vendido'];

// Variables alternativas para mayor flexibilidad
$totalLotes = array_sum($conteo_lotes);
// Función para formatear montos en soles
function obtenerEstadisticasLotes($connection) {
    $estadisticas = [];
    
    // Conteo por estado
    $estadisticas['conteo'] = contarLotesPorEstado($connection);
    
    // Total de lotes
    $estadisticas['total'] = array_sum($estadisticas['conteo']);
    
    // Porcentajes
    if ($estadisticas['total'] > 0) {
        foreach ($estadisticas['conteo'] as $estado => $cantidad) {
            $estadisticas['porcentajes'][$estado] = round(($cantidad / $estadisticas['total']) * 100, 1);
        }
    } else {
        $estadisticas['porcentajes'] = [
            'Libre' => 0,
            'Reservado' => 0,
            'Financiamiento' => 0,
            'Vendido' => 0
        ];
    }
    
    // Valor total estimado
    $sql_valor = "SELECT SUM(precio_inicial) as valor_total FROM lotes";
    $result_valor = $connection->query($sql_valor);
    $estadisticas['valor_total'] = 0;
    if ($result_valor && $result_valor->num_rows > 0) {
        $row = $result_valor->fetch_assoc();
        $estadisticas['valor_total'] = (float)$row['valor_total'];
    }
    
    // Valor por estado
    $sql_valor_estado = "SELECT estado, SUM(precio_inicial) as valor FROM lotes GROUP BY estado";
    $result_valor_estado = $connection->query($sql_valor_estado);
    $estadisticas['valor_por_estado'] = [
        'Libre' => 0,
        'Reservado' => 0,
        'Financiamiento' => 0,
        'Vendido' => 0
    ];
    
    if ($result_valor_estado && $result_valor_estado->num_rows > 0) {
        while ($row = $result_valor_estado->fetch_assoc()) {
            $estadisticas['valor_por_estado'][$row['estado']] = (float)$row['valor'];
        }
    }
    
    return $estadisticas;
}

// Obtener estadísticas completas
$estadisticas_lotes = obtenerEstadisticasLotes($conn_lotes);

// ========================
// VERIFICAR Y CORREGIR ESTRUCTURA DE TABLA
// ========================
function verificarEstructuraLotes($connection) {
    // Verificar si la columna estado incluye 'Financiamiento'
    $result = $connection->query("SHOW COLUMNS FROM lotes LIKE 'estado'");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (strpos($row['Type'], 'Financiamiento') === false) {
            // Actualizar la estructura de la tabla
            $sql_alter = "ALTER TABLE lotes MODIFY COLUMN estado ENUM('Libre', 'Reservado', 'Financiamiento', 'Vendido') DEFAULT 'Libre'";
            $connection->query($sql_alter);
            return "Estructura de tabla actualizada";
        }
    }
    return "Estructura OK";
}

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
$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
        'color' => '#e74c3c',
        'icon' => 'fas fa-bullhorn'
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo'],
        'color' => '#9b59b6',
        'icon' => 'fas fa-briefcase'
    ],
    'Ventas' => [
        'subcategorias' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación'],
        'color' => '#2ecc71',
        'icon' => 'fas fa-handshake'
    ],
    'Terreno' => [
        'subcategorias' => ['Costo de Terreno'],
        'color' => '#c0392b',
        'icon' => 'fas fa-map-marked-alt'
    ],
    'Proyectos' => [
        'subcategorias' => ['Operativos', 'Pasajes Proyectos'],
        'color' => '#3498db',
        'icon' => 'fas fa-project-diagram'
    ],
    'Otros' => [
        'subcategorias' => ['Otros'],
        'color' => '#7f8c8d',
        'icon' => 'fas fa-ellipsis-h'
    ]
];

// Colores para subcategorías
$subcategoria_colores = [
    'Marketing Digital' => '#e74c3c',
    'Marketing Físico' => '#ec7063',
    'Merchandising' => '#f1948a',
    'Pasajes Marketing' => '#f5b7b1',
    
    'Administrativos' => '#9b59b6',
    'Tour Inmobiliario' => '#bb8fce',
    'Gasto Fijo' => '#d2b4de',
    'Ferias Inmobiliarias' => '#e8daef',
    'Planilla' => '#af7ac5',
    'Pasajes Administrativo' => '#c39bd3',
    
    'Comisión' => '#2ecc71',
    'Movilidad' => '#58d68d',
    'Pasajes Ventas' => '#82e0aa',
    'Viáticos' => '#abebc6',
    'Alimentación' => '#d5f4e6',
    
    'Costo de Terreno' => '#c0392b',
    
    'Operativos' => '#3498db',
    'Pasajes Proyectos' => '#5dade2',
    
    'Otros' => '#7f8c8d'
];

// Función para obtener categoría principal de una subcategoría
function obtenerCategoriaPrincipal($subcategoria, $categorias_principales) {
    foreach ($categorias_principales as $principal => $datos) {
        if (in_array($subcategoria, $datos['subcategorias'])) {
            return $principal;
        }
    }
    return 'Otros';
}

// Obtener egresos por subcategoría (como ya lo tienes)
$sql_totales = "SELECT categoria, SUM(monto) as total FROM egresos GROUP BY categoria";
$result_totales = $conn->query($sql_totales);
$totales_subcategorias = [];

if ($result_totales && $result_totales->num_rows > 0) {
    while ($row = $result_totales->fetch_assoc()) {
        $categoria = trim($row['categoria']);
        $totales_subcategorias[$categoria] = $row['total'];
    }
}

// Calcular totales por categoría principal
$totales_principales = [];
foreach ($categorias_principales as $principal => $config) {
    $totales_principales[$principal] = 0;
    foreach ($config['subcategorias'] as $subcategoria) {
        if (isset($totales_subcategorias[$subcategoria])) {
            $totales_principales[$principal] += $totales_subcategorias[$subcategoria];
        }
    }
}

// Variables para alternar entre vistas
$vista_actual = 'principales'; // Por defecto mostrar categorías principales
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

// Obtener ingresos mensuales para los últimos 6 meses (corregido)
$sql_ingresos_monthly = "SELECT DATE_FORMAT(fecha_ingreso, '%Y-%m') as month, SUM(monto) as total 
                        FROM ingresos 
                        WHERE fecha_ingreso >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
                        GROUP BY DATE_FORMAT(fecha_ingreso, '%Y-%m')
                        ORDER BY month";
$result_ingresos_monthly = $conn->query($sql_ingresos_monthly);
if ($result_ingresos_monthly && $result_ingresos_monthly->num_rows > 0) {
    while ($row = $result_ingresos_monthly->fetch_assoc()) {
        $ingresosMonthly[$row['month']] = (float)$row['total'];
    }
}

// Obtener egresos mensuales con el MISMO intervalo que ingresos
$sql_egresos_monthly = "SELECT DATE_FORMAT(fecha, '%Y-%m') as month, SUM(monto) as total 
                       FROM egresos 
                       WHERE fecha >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
                       GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                       ORDER BY month";
$result_egresos_monthly = $conn->query($sql_egresos_monthly);
if ($result_egresos_monthly && $result_egresos_monthly->num_rows > 0) {
    while ($row = $result_egresos_monthly->fetch_assoc()) {
        $egresosMonthly[$row['month']] = (float)$row['total'];
    }
}
// ============================================
$precio_total_proyecto = 70000;  // CAMBIAR POR EL PRECIO TOTAL DE TU PROYECTO
$cantidad_total_lotes = 21;       // CAMBIAR POR LA CANTIDAD TOTAL DE LOTES
// ============================================

// Calcular precio unitario por lote
$precio_unitario_lote = $precio_total_proyecto / $cantidad_total_lotes;

// Calcular estadísticas de valor basadas en los lotes actuales
$lotes_vendidos_financiados = $conteo_lotes['Vendido'] + $conteo_lotes['Financiamiento'];
$valor_generado = $lotes_vendidos_financiados * $precio_unitario_lote;
$valor_restante = ($conteo_lotes['Libre'] + $conteo_lotes['Reservado']) * $precio_unitario_lote;
$porcentaje_vendido = ($lotes_vendidos_financiados / $cantidad_total_lotes) * 100;

// Estadísticas adicionales
$lotes_disponibles = $conteo_lotes['Libre'] + $conteo_lotes['Reservado'];
$porcentaje_disponible = ($lotes_disponibles / $cantidad_total_lotes) * 100;
// Call function before closing connection
$conteo = contarLotesPorEstado($conn_lotes);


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
            --primary-color: #E91E8C;
            --primary-light: #F5B3D9;
            --primary-dark: #D91E6C;
            --secondary-color: #8B4789;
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
      --color-hover: rgba(201, 165, 92, 0.08);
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
            width: 200px;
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
        .egre{
display: none;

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
      height: 80px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 70px;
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
    .toggle-view-btn {
    background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
}

.toggle-view-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.subcategoria-item {
    padding: 8px 12px;
    margin: 4px 0;
    background: #f8f9fa;
    border-radius: 6px;
    border-left: 3px solid;
    font-size: 14px;
}

.categoria-grupo {
    margin-bottom: 15px;
}

.categoria-grupo h5 {
    margin: 0 0 8px 0;
    font-size: 14px;
    font-weight: 700;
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
        height: 80px;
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
.ingre{
display: none;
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
.status-counter {
    padding: 1rem;
    margin: 0.5rem 0;
    border-radius: 8px;
    border-left: 4px solid;
}

.status-counter.libre {
    background-color: #d4edda;
    border-left-color: #28a745;
}

.status-counter.reservado {
    background-color: #fff3cd;
    border-left-color: #ffc107;
}

.status-counter.financiamiento {
    background-color: #cce7ff;
    border-left-color: #007bff;
}

.status-counter.vendido {
    background-color: #f8d7da;
    border-left-color: #dc3545;
}

.status-counter h3 {
    margin: 0;
    color: #333;
    font-size: 1.5rem;
}

.status-counter p {
    margin: 0.5rem 0 0 0;
    color: #666;
    font-weight: 500;
}

.status-counter small {
    color: #999;
    font-size: 0.8rem;
}

.valor-estados {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-top: 1rem;
}

.valor-estado {
    text-align: center;
    padding: 1rem;
    border-radius: 8px;
    background-color: #f8f9fa;
}

.valor-estado.libre {
    border-top: 3px solid #28a745;
}

.valor-estado.reservado {
    border-top: 3px solid #ffc107;
}

.valor-estado.financiamiento {
    border-top: 3px solid #007bff;
}

.valor-estado.vendido {
    border-top: 3px solid #dc3545;
}

.valor-estado h4 {
    margin: 0;
    color: #333;
    font-size: 1.2rem;
}

.valor-estado p {
    margin: 0.5rem 0 0 0;
    color: #666;
    font-size: 0.9rem;
}

@media (max-width: 768px) {
    .valor-estados {
        grid-template-columns: 1fr;
    }
}


/* Responsivo para la barra de progreso */
@media (max-width: 768px) {
    .grid-container .col-3 {
        grid-column: span 6;
    }
}

@media (max-width: 480px) {
    .grid-container .col-3 {
        grid-column: span 12;
    }
}
  :root {
            --primary-color: #E91E8C;
            --secondary-color: #8B4789;
            --accent-color: #a88339;
            --light-color: #e3c989;
            --dark-color: #333;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        :root {
      --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
      --color-hover: rgba(201, 165, 92, 0.08);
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
            padding-top: 85px; /* Espacio para el header fijo */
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
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
        
        .exquisito_header.scrolled .lujoso_navbar {
            height: 70px;
            background-color: rgba(255, 255, 255, 0.98);
            box-shadow: var(--sombra-media);
            border-bottom: 1px solid var(--color-borde);
        }
        
        .brillante_logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .logo_imagen {
            height: 80px;
            margin-right: 12px;
            transition: var(--transicion);
        }
        
        .exquisito_header.scrolled .logo_imagen {
            height: 70px;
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
        
        .elegante_navegacion {
            display: flex;
            align-items: center;
        }
        
        .majestuoso_menu {
            display: flex;
            list-style: none;
            margin: 0px;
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
        
        .icono_elegante {
            margin-right: 8px;
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover .icono_elegante {
            transform: translateY(-2px);
        }
        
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
        
        /* ===== MENÚ HAMBURGUESA - CORRECCIONES ===== */
        .icono_hamburguesa {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            z-index: 101;
            position: relative;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            transition: var(--transicion);
        }
        
        .icono_hamburguesa:hover {
            background-color: var(--color-hover);
        }
        
        .hamburguesa_linea {
            display: block;
            width: 25px;
            height: 3px;
            margin: 3px 0;
            background-color: var(--color-texto);
            border-radius: 3px;
            transition: var(--transicion);
            transform-origin: center;
        }
        /* Modal para editar proyecto */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(3px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease;
}

.modal-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideDown 0.3s ease;
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-dark) 100%);
    color: white;
    border-radius: 12px 12px 0 0;
}

.modal-header h3 {
    margin: 0;
    font-size: 1.3rem;
}

.btn-close-modal {
    background: none;
    border: none;
    color: white;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.btn-close-modal:hover {
    background-color: rgba(255, 255, 255, 0.2);
    transform: rotate(90deg);
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.btn-editar-proyecto {
    background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 3px 10px rgba(102, 126, 234, 0.3);
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-editar-proyecto:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.btn-secondary {
    background-color: #6c757d;
}

.btn-secondary:hover {
    background-color: #5a6268;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideDown {
    from { 
        opacity: 0;
        transform: translateY(-50px);
    }
    to { 
        opacity: 1;
        transform: translateY(0);
    }
}
        
        /* Animación del botón hamburguesa cuando está activo */
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
            transform: rotate(45deg) translate(6px, 6px);
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
            opacity: 0;
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
            transform: rotate(-45deg) translate(6px, -6px);
        }
        
        /* Overlay para móvil */
        .discreto_overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(3px);
            opacity: 0;
            visibility: hidden;
            transition: var(--transicion);
            z-index: 98;
        }
        
        .discreto_overlay.visible {
            opacity: 1;
            visibility: visible;
        }
        
        /* Prevenir scroll cuando el menú está abierto */
        body.menu_abierto {
            overflow: hidden;
        }
        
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
        
        /* ===== RESPONSIVE - MÓVIL ===== */
        @media (max-width: 900px) {
            .icono_hamburguesa {
                display: flex;
            }
            
            .elegante_navegacion {
                position: fixed;
                top: 0;
                right: 0;
                width: 320px;
                max-width: 85vw;
                height: 100vh;
                background-color: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(12px);
                box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
                flex-direction: column;
                justify-content: flex-start;
                padding: 100px 30px 30px;
                transform: translateX(100%);
                transition: var(--transicion);
                z-index: 99;
                overflow-y: auto;
            }
            
            .elegante_navegacion.menu_visible {
                transform: translateX(0);
            }
            
            .majestuoso_menu {
                flex-direction: column;
                width: 100%;
                margin: 0;
                padding: 0;
                opacity: 1;
                transform: translateY(0);
            }
            
            .elegante_navegacion.menu_visible .majestuoso_menu {
                opacity: 1;
                transform: translateY(0);
                transition-delay: 0.1s;
            }
            
            .distinguido_item {
                margin: 8px 0;
                width: 100%;
            }
            
            .encantador_enlace {
                width: 100%;
                padding: 15px 20px;
                font-size: 16px;
                color: var(--color-texto);
                border-radius: var(--radio);
                justify-content: flex-start;
            }
            
            .encantador_enlace:hover {
                background-color: var(--color-hover);
            }
            
            .fascinante_acciones {
                margin-left: 0;
                margin-top: 20px;
                flex-direction: column;
                width: 100%;
            }
            
            .espectacular_boton {
                width: 100%;
                justify-content: center;
                margin-bottom: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .logo_imagen {
                height: 80px;
            }
            
            .logo_texto {
                font-size: 18px;
            }
            
            .elegante_navegacion {
                width: 100vw;
                right: 0;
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
        .btn-toggle-asesores {
    background: linear-gradient(45deg, #6c757d, #5a6268);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn-toggle-asesores:hover {
    background: linear-gradient(45deg, #5a6268, #495057);
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.btn-toggle-asesores.active {
    background: linear-gradient(45deg, #28a745, #20c997);
}

.btn-toggle-asesores.active:hover {
    background: linear-gradient(45deg, #218838, #1e7e34);
}

/* Animaciones para ocultar/mostrar asesores */
.asesor-card {
    transition: all 0.4s ease;
    transform: scale(1);
    opacity: 1;
}

.asesor-card.hidden {
    transform: scale(0.8);
    opacity: 0;
    pointer-events: none;
    margin: 0;
    padding: 0;
    width: 0;
    min-width: 0;
    overflow: hidden;
}

/* Ajustar el grid cuando hay elementos ocultos */
.stats-row {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    transition: all 0.4s ease;
}

.stats-row .stat-card:not(.hidden) {
    flex: 1;
    min-width: 200px;
}
.status-counter.bloqueado {
    background-color: #e8e9ea;
    border-left-color: #6c757d;
    color: #495057;
}

.status-counter.bloqueado h3 {
    color: #343a40;
}

.status-counter.bloqueado p {
    color: #495057;
}

.status-counter.bloqueado small {
    color: #6c757d;
}

.status-counter.bloqueado:hover {
    background-color: #dee2e6;
    transform: translateY(-3px);
    box-shadow: 0 4px 8px rgba(108, 117, 125, 0.2);
}
/* Estilo especial para la tarjeta de bloqueados */
.stat-card.bloqueado {
    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    color: white;
}

.stat-card.bloqueado .stat-icon {
    background-color: rgba(255, 255, 255, 0.2);
    color: white;
}

.stat-card.bloqueado h3,
.stat-card.bloqueado p {
    color: white;
}

.stat-card.bloqueado:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(108, 117, 125, 0.4);
}
/* Responsive adjustments */
@media (max-width: 768px) {
    .card-header {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start !important;
    }
    
    .btn-toggle-asesores {
        align-self: flex-end;
        font-size: 12px;
        padding: 6px 12px;
    }
    
    .stats-row .stat-card:not(.hidden) {
        min-width: 150px;
    }
}
    </style>

<!-- THEME OVERRIDE FROM buscarclientetotal.php -->
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

:root {
    --primary-color: #E91E8C !important;
    --primary-light: #F5B3D9 !important;
    --primary-dark: #7B2D8B !important;
    --secondary-color: #D91E6C !important;
    --white-color: #ffffff !important;
    --dark-color: #1e293b !important;
    --gray-color: #94a3b8 !important;
    --shadow-sm: 0 4px 20px rgba(0,0,0,.13), 0 1px 4px rgba(123,45,139,.08) !important;
    --shadow-md: 0 6px 28px rgba(0,0,0,.16), 0 2px 8px rgba(123,45,139,.12) !important;
    --shadow-lg: 0 12px 32px rgba(0,0,0,.18), 0 2px 8px rgba(123,45,139,.14) !important;
}

body {
    background: #160238 !important;
    font-family: 'Inter', 'Segoe UI', sans-serif !important;
    padding: 0 !important;
    margin: 0 !important;
    color: #1e293b !important;
}

.page-wrapper {
    background: transparent !important;
}

.header-section {
    background: linear-gradient(135deg, #7B2D8B 0%, #4A1A57 55%, #E91E8C 100%) !important;
    color: #fff !important;
    border-bottom: 1px solid rgba(123,45,139,0.15) !important;
    border-radius: 0 0 16px 16px !important;
    box-shadow: 0 2px 12px rgba(0,0,0,.08) !important;
}

.header-section h1 { font-weight: 800 !important; }
.header-section p { opacity: 0.85 !important; }

.card, .stat-card, .tarjeta_resumen, .tabla_contenedor, .filtro_contenedor, .seccion_filtros, .status-counter {
    background: #fff !important;
    border-radius: 14px !important;
    box-shadow: 0 4px 20px rgba(0,0,0,.13), 0 1px 4px rgba(123,45,139,.08) !important;
    border: 1px solid rgba(123,45,139,0.12) !important;
    color: #1e293b !important;
}

.card:hover, .stat-card:hover, .status-counter:hover, .tarjeta_resumen:hover {
    transform: translateY(-4px) !important;
    box-shadow: 0 12px 32px rgba(0,0,0,.18), 0 2px 8px rgba(123,45,139,.14) !important;
}

.card-header {
    background: transparent !important;
    border-bottom: 1.5px solid #f1f5f9 !important;
    color: #1e293b !important;
    padding-bottom: 6px !important;
    margin-bottom: 12px !important;
}

.card-header h3 {
    font-weight: 700 !important;
    font-size: .86rem !important;
    color: #1e293b !important;
    text-transform: uppercase !important;
    letter-spacing: .5px !important;
}

.card-header .header-icon {
    color: #7B2D8B !important;
}

.stat-card h3 { color: #1e293b !important; font-weight: 700 !important; }
.stat-card p { color: #94a3b8 !important; font-size: .75rem !important; text-transform: uppercase !important; letter-spacing: .5px !important; }
.stat-icon { color: #E91E8C !important; }

.status-counter.libre { background: #f8f9fc !important; border-left: 5px solid #3498db !important; }
.status-counter.reservado { background: #fff !important; border-left: 5px solid #f39c12 !important; }
.status-counter.vendido { background: #fff !important; border-left: 5px solid #2ecc71 !important; }

.status-counter h3 { color: #1e293b !important; font-weight: 700 !important; }
.status-counter p { color: #64748b !important; font-size: .80rem !important; font-weight: 600 !important; }

.form-control, .form-select, input, select {
    background: #f8f5ff !important;
    border: 1.5px solid rgba(123,45,139,.18) !important;
    border-radius: 7px !important;
    color: #1e293b !important;
    font-family: 'Inter', sans-serif !important;
    font-size: .88rem !important;
}

.form-control:focus, .form-select:focus, input:focus, select:focus {
    border-color: #7B2D8B !important;
    box-shadow: 0 0 0 3px rgba(123,45,139,.08) !important;
    outline: none !important;
}

.btn-primary, .btn-buscar {
    background: linear-gradient(135deg, #7B2D8B, #E91E8C) !important;
    color: #fff !important;
    border: none !important;
    border-radius: 7px !important;
    font-weight: 700 !important;
    font-family: 'Inter', sans-serif !important;
}
.btn-primary:hover, .btn-buscar:hover {
    filter: brightness(1.08) !important;
}

.table { color: #1e293b !important; font-size: .84rem !important; border-collapse: collapse !important; }
.table th {
    background: linear-gradient(135deg, #7B2D8B, #D91E6C) !important;
    color: #fff !important;
    font-size: .74rem !important;
    text-transform: uppercase !important;
    letter-spacing: .5px !important;
    border-bottom: none !important;
    padding: 9px 12px !important;
}
.table td {
    border-bottom: 1px solid #f1f5f9 !important;
    color: #1e293b !important;
    padding: 9px 12px !important;
}
.table-striped tbody tr:nth-of-type(odd) td {
    background: #fef8fc !important;
}
.table tr:hover td {
    background: #fef8fc !important;
}

.exquisito_header {
    background: rgba(22, 2, 56, 0.95) !important;
    backdrop-filter: blur(12px) !important;
    border-bottom: 1px solid rgba(123,45,139,0.15) !important;
}
.elegante_navegacion .encantador_enlace {
    color: #fff !important;
    font-family: 'Inter', sans-serif !important;
    font-size: .85rem !important;
}
.elegante_navegacion .encantador_enlace:hover {
    background: rgba(233,30,140,0.15) !important;
    color: #E91E8C !important;
}
.elegante_navegacion .encantador_enlace.activo {
    background: rgba(233,30,140,0.2) !important;
    color: #E91E8C !important;
    border-bottom: 2px solid #E91E8C !important;
}
.elegante_navegacion .icono_elegante {
    color: #E91E8C !important;
}
</style>
</head>
<body>
    <div class="page-wrapper">
        <div class="header-section">
            <h1><i class="fas fa-chart-line"></i> Dashboard RESIDENCIAL AMELIA</h1>
            <p>Panel de control y gestión del proyecto inmobiliario</p>
        </div>
        <header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="loginguindales.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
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
              <a href="ameliadash.php" class="encantador_enlace activo ">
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
  <a href="amelialotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="ameliacliente.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="ameliacobranza.php" class="encantador_enlace">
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
              <a href="ameliaingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="ameliaegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="ameliaflujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="ameliadocumento.php" class="encantador_enlace  ">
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
           
            
           <div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <h3><?php echo $totalClientes; ?></h3>
        <p>Total de clientes</p>
    </div>
    
    <div class="stat-card success">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <h3><?php echo $lotesLibres; ?></h3>
        <p>Lotes libres</p>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-icon">
            <i class="fas fa-bookmark"></i>
        </div>
        <h3><?php echo $lotesReservados; ?></h3>
        <p>Lotes reservados</p>
    </div>
    
    <!-- TARJETA CORREGIDA PARA FINANCIAMIENTO -->
    <div class="stat-card info">
        <div class="stat-icon">
            <i class="fas fa-credit-card"></i>
        </div>
        <h3><?php echo $lotesFinanciamiento; ?></h3>
        <p>En financiamiento</p>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-icon">
            <i class="fas fa-money-bill-wave"></i> 
        </div>
        <h3><?php echo $lotesVendidos; ?></h3>
        <p>Lotes vendidos</p>
    </div>
    
    <!-- 🔥 NUEVA TARJETA DE LOTES BLOQUEADOS -->
    <div class="stat-card" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%); color: white;">
        <div class="stat-icon" style="background-color: rgba(255, 255, 255, 0.2); color: white;">
            <i class="fas fa-lock"></i>
        </div>
        <h3 id="contador-bloqueados-dash" style="color: white;">0</h3>
        <p style="color: rgba(255, 255, 255, 0.9);">Lotes bloqueados</p>
    </div>
</div>
  
            
            <!-- Grid Layout for Charts and Status -->
            <<div class="grid-container">
    <!-- Asesores Chart -->
    <div class="col-12 col-lg-6 col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3><i class="fas fa-user-tie me-2"></i> Clientes por Asesor</h3>
                <button id="toggleAsesoresBtn" class="btn-toggle-asesores" onclick="toggleAsesoresPrincipales()">
                    <i class="fas fa-eye-slash"></i>
                    <span id="toggleText">Ocultar M&M</span>
                </button>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="asesoresChart"></canvas>
                </div>
                <div class="stats-row">
    <?php
    // Obtener todos los asesores con clientes de forma dinámica
    $sql_asesores = "SELECT asesor, COUNT(*) as total FROM clientes 
                     WHERE asesor IS NOT NULL AND asesor != '' 
                     GROUP BY asesor ORDER BY asesor";
    $result_asesores = $conn->query($sql_asesores);
    
    if ($result_asesores && $result_asesores->num_rows > 0):
        while ($asesor_data = $result_asesores->fetch_assoc()):
            $asesor_nombre = $asesor_data['asesor'];
            $asesor_total = $asesor_data['total'];
            $asesor_id = strtolower(str_replace(' ', '_', $asesor_nombre));
    ?>
    <div class="stat-card asesor-card" data-asesor="<?php echo $asesor_id; ?>" id="stat-<?php echo $asesor_id; ?>">
        <div class="stat-icon">
            <i class="fas fa-user-tie"></i>
        </div>
        <h3><?php echo $asesor_total; ?></h3>
        <p>Clientes de <?php echo htmlspecialchars($asesor_nombre); ?></p>
    </div>
    <?php 
        endwhile;
    else:
    ?>
    <div class="col-12">
        <p class="text-center text-muted">No hay asesores registrados aún</p>
    </div>
    <?php 
    endif;
    ?>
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
        <h3><?php echo $conteo_lotes['Libre']; ?></h3>
        <p><i class="fas fa-check-circle me-2"></i> Lotes Libres</p>
        <small><?php echo $estadisticas_lotes['porcentajes']['Libre']; ?>% del total</small>
    </div>
    <div class="status-counter reservado">
        <h3><?php echo $conteo_lotes['Reservado']; ?></h3>
        <p><i class="fas fa-clock me-2"></i> Lotes Reservados</p>
        <small><?php echo $estadisticas_lotes['porcentajes']['Reservado']; ?>% del total</small>
    </div>
    <div class="status-counter financiamiento">
        <h3><?php echo $conteo_lotes['Financiamiento']; ?></h3>
        <p><i class="fas fa-credit-card me-2"></i> En Financiamiento</p>
        <small><?php echo $estadisticas_lotes['porcentajes']['Financiamiento']; ?>% del total</small>
    </div>
    <div class="status-counter vendido">
        <h3><?php echo $conteo_lotes['Vendido']; ?></h3>
        <p><i class="fas fa-dollar-sign me-2"></i> Lotes Vendidos</p>
        <small><?php echo $estadisticas_lotes['porcentajes']['Vendido']; ?>% del total</small>
    </div>
    
    <!-- 🔥 NUEVA TARJETA DE BLOQUEADOS -->
    <div class="status-counter bloqueado">
        <h3 id="contador-bloqueados-grafico">0</h3>
        <p><i class="fas fa-lock me-2"></i> Lotes Bloqueados</p>
        <small id="porcentaje-bloqueados">0% del total</small>
    </div>
</div>
                
                <div class="summary-box">
                    <h4>Total de Lotes: <?php echo $totalLotes; ?></h4>
                    <p>Distribución de estados de lotes en el proyecto</p>
                    <hr>
                   
                </div>
            </div>
        </div>
    </div>
                
                <!-- Ingresos Section -->
                <div class="col-12 col-lg-6 col-md-12" style=display:none;>
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-money-bill-wave me-2"></i> Resumen de Ingresos</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="ingresosChart"></canvas>
                            </div>
                            
                            
                        </div>
                    </div>
                </div>
                
                <!-- Egresos Section -->
                <div class="col-12 col-lg-6 col-md-12" style=display:none;>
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
            <!-- Balance General -->
<div class="section">
    <h2 class="section-title">Balance General</h2>
    
    <div class="grid-container">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-balance-scale me-2"></i> Balance Mensual</h3>
                    <small class="text-muted">Período: <?php echo date('F Y'); ?></small>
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
                                <!-- CORREGIDO: Usar ingresos_mes_actual en lugar de totalIngresos -->
                                <h3><?php echo formatoSoles($ingresos_mes_actual); ?></h3>
                                <p>Ingresos del Mes</p>
                                <small>Histórico: <?php echo formatoSoles($total_historico_ingresos); ?></small>
                            </div>
                        </div>
                        
                        <div class="col-4 col-md-12">
                            <div class="stat-card danger">
                                <div class="stat-icon">
                                    <i class="fas fa-arrow-down"></i>
                                </div>
                                <h3><?php echo formatoSoles($egresos_mes_actual); ?></h3>
                                <p>Egresos del Mes</p>
                                <small>Histórico: <?php echo formatoSoles($total_general_egresos); ?></small>
                            </div>
                        </div>
                        
                        <div class="col-4 col-md-12">
                            <!-- CORREGIDO: Usar ingresos_mes_actual en lugar de totalIngresos -->
                            <div class="stat-card <?php echo ($ingresos_mes_actual - $egresos_mes_actual) >= 0 ? 'success' : 'danger'; ?>">
                                <div class="stat-icon">
                                    <i class="fas fa-calculator"></i>
                                </div>
                                <h3><?php echo formatoSoles($ingresos_mes_actual - $egresos_mes_actual); ?></h3>
                                <p>Balance del Mes</p>
                                <small>Histórico: <?php echo formatoSoles($total_historico_ingresos - $total_general_egresos); ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información adicional -->
                    <div class="mt-3">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">
                                    <i class="fas fa-calendar-day"></i> 
                                    Ingresos hoy: <?php echo formatoSoles($totalDiario); ?>
                                </small>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">
                                    <i class="fas fa-calendar-day"></i> 
                                    Egresos hoy: <?php echo formatoSoles($egresos_hoy); ?>
                                </small>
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
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h3><i class="fas fa-tags me-2"></i> <span id="chart-title">Distribución por Categoría</span></h3>
                    <button id="toggleView" class="toggle-view-btn">
                        <i class="fas fa-exchange-alt me-1"></i>
                        <span id="toggle-text">Ver Subcategorías</span>
                    </button>
                </div>
                <div class="card-body">
                    <div class="grid-container" style="margin-bottom: 0;">
                        <div class="col-5 col-lg-12">
                            <div class="chart-container" style="height: 350px;">
                                <canvas id="categoriesChart"></canvas>
                            </div>
                        </div>
                        <div class="col-7 col-lg-12">
                            <!-- Vista Categorías Principales -->
                            <div id="vista-principales" class="category-summary">
                                <?php foreach ($categorias_principales as $categoria => $config) : 
                                    $total = isset($totales_principales[$categoria]) ? $totales_principales[$categoria] : 0;
                                    $color = $config['color'];
                                    $icon = $config['icon'];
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

                            <!-- Vista Subcategorías -->
                            <div id="vista-subcategorias" class="category-summary" style="display: none;">
                                <?php foreach ($categorias_principales as $categoria => $config) : 
                                    $tiene_datos = false;
                                    foreach ($config['subcategorias'] as $sub) {
                                        if (isset($totales_subcategorias[$sub]) && $totales_subcategorias[$sub] > 0) {
                                            $tiene_datos = true;
                                            break;
                                        }
                                    }
                                    if ($tiene_datos) :
                                ?>
                                <div class="categoria-grupo">
                                    <h5 style="color: <?php echo $config['color']; ?>;">
                                        <i class="<?php echo $config['icon']; ?> me-1"></i><?php echo $categoria; ?>
                                    </h5>
                                    <?php foreach ($config['subcategorias'] as $subcategoria) : 
                                        $total_sub = isset($totales_subcategorias[$subcategoria]) ? $totales_subcategorias[$subcategoria] : 0;
                                        if ($total_sub > 0) :
                                    ?>
                                    <div class="subcategoria-item" style="border-left-color: <?php echo $subcategoria_colores[$subcategoria]; ?>;">
                                        <div style="display: flex; justify-content: space-between;">
                                            <span><?php echo $subcategoria; ?></span>
                                            <strong><?php echo formatoSoles($total_sub); ?></strong>
                                        </div>
                                    </div>
                                    <?php endif; endforeach; ?>
                                </div>
                                <?php endif; endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="section">
    <h2 class="section-title">Valor del Proyecto</h2>
    
    <div class="grid-container">
        <div class="col-12">
            <div class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3><i class="fas fa-chart-line me-2"></i> Análisis de Valor del Proyecto</h3>
                        <small class="text-muted" id="progreso-info">
                            Progreso: <span id="porcentaje-vendido-display">0</span>% vendido | 
                            <span id="porcentaje-disponible-display">0</span>% disponible
                        </small>
                    </div>
                    <button id="btn-editar-proyecto" class="btn-editar-proyecto" onclick="abrirModalProyecto()">
                        <i class="fas fa-edit"></i> Editar Proyecto
                    </button>
                </div>
                <div class="card-body">
                    
                    <!-- Barra de Progreso Principal -->
                    <div style="margin-bottom: 2rem;">
                        <div style="background-color: #f8f9fa; height: 25px; border-radius: 12px; overflow: hidden; position: relative; border: 2px solid #e9ecef;">
                            <!-- Vendidos -->
                            <div id="barra-vendidos" style="background: linear-gradient(90deg, #28a745 0%, #20c997 100%); 
                                       height: 100%; 
                                       width: 0%; 
                                       float: left;
                                       transition: width 0.3s ease;">
                            </div>
                            <!-- Financiamiento -->
                            <div id="barra-financiamiento" style="background: linear-gradient(90deg, #17a2b8 0%, #138496 100%); 
                                       height: 100%; 
                                       width: 0%;  
                                       float: left;
                                       transition: width 0.3s ease;">
                            </div>
                            
                            <!-- Texto central -->
                            <span id="texto-barra-progreso" style="position: absolute; 
                                        top: 50%; 
                                        left: 50%; 
                                        transform: translate(-50%, -50%); 
                                        font-size: 13px; 
                                        font-weight: 700; 
                                        color: #333;
                                        text-shadow: 1px 1px 2px rgba(255,255,255,0.8);">
                                0/0 lotes (0%)
                            </span>
                        </div>
                        
                        <!-- Leyenda -->
                        <div style="display: flex; justify-content: center; gap: 20px; margin-top: 10px; font-size: 12px;">
                            <span><span style="display: inline-block; width: 12px; height: 12px; background: #28a745; border-radius: 2px; margin-right: 5px;"></span>Vendidos (<span id="legend-vendidos"><?php echo $conteo_lotes['Vendido']; ?></span>)</span>
                            <span><span style="display: inline-block; width: 12px; height: 12px; background: #17a2b8; border-radius: 2px; margin-right: 5px;"></span>Financiamiento (<span id="legend-financiamiento"><?php echo $conteo_lotes['Financiamiento']; ?></span>)</span>
                            <span><span style="display: inline-block; width: 12px; height: 12px; background: #ffc107; border-radius: 2px; margin-right: 5px;"></span>Reservados (<span id="legend-reservados"><?php echo $conteo_lotes['Reservado']; ?></span>)</span>
                            <span><span style="display: inline-block; width: 12px; height: 12px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 2px; margin-right: 5px;"></span>Libres (<span id="legend-libres"><?php echo $conteo_lotes['Libre']; ?></span>)</span>
                        </div>
                    </div>
                    
                    <!-- Estadísticas de Valor -->
                    <div class="grid-container" style="margin-bottom: 0;">
                        <div class="col-3 col-md-6 col-sm-12">
                            <div class="stat-card success">
                                <div class="stat-icon">
                                    <i class="fas fa-coins"></i>
                                </div>
                                <h3 id="valor-generado-display">S/. 0.00</h3>
                                <p>Valor Generado</p>
                                <small id="lotes-vf-display">0 lotes (V+F)</small>
                            </div>
                        </div>
                        
                        <div class="col-3 col-md-6 col-sm-12">
                            <div class="stat-card warning">
                                <div class="stat-icon">
                                    <i class="fas fa-hourglass-half"></i>
                                </div>
                                <h3 id="valor-restante-display">S/. 0.00</h3>
                                <p>Valor Restante</p>
                                <small id="lotes-disponibles-display">0 lotes (L+R)</small>
                            </div>
                        </div>
                        
                        <div class="col-3 col-md-6 col-sm-12">
                            <div class="stat-card info">
                                <div class="stat-icon">
                                    <i class="fas fa-calculator"></i>
                                </div>
                                <h3 id="precio-unitario-display">S/. 0.00</h3>
                                <p>Precio Unitario</p>
                                <small>Por lote</small>
                            </div>
                        </div>
                        
                        <div class="col-3 col-md-6 col-sm-12">
                            <div class="stat-card primary">
                                <div class="stat-icon">
                                    <i class="fas fa-piggy-bank"></i>
                                </div>
                                <h3 id="valor-total-display">S/. 0.00</h3>
                                <p>Valor Total</p>
                                <small id="total-lotes-display">0 lotes totales</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Información adicional -->
                    <div class="mt-3" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e9ecef;">
                        <div class="grid-container" style="margin-bottom: 0;">
                            <div class="col-4 col-md-12">
                                <small class="text-muted">
                                    <i class="fas fa-percentage me-1" style="color: #28a745;"></i> 
                                    <strong>Avance de ventas (V+F):</strong> <span id="avance-ventas-display">0</span>%
                                </small>
                            </div>
                            <div class="col-4 col-md-12">
                                <small class="text-muted">
                                    <i class="fas fa-chart-line me-1" style="color: #17a2b8;"></i> 
                                    <strong>Valor promedio por lote:</strong> <span id="valor-promedio-display">S/. 0.00</span>
                                </small>
                            </div>
                            <div class="col-4 col-md-12">
                                <small class="text-muted">
                                    <i class="fas fa-bullseye me-1" style="color: #dc3545;"></i> 
                                    <strong>Meta restante:</strong> <span id="meta-restante-display">S/. 0.00</span>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 🔥 MODAL PARA EDITAR PROYECTO -->
<div id="modal-editar-proyecto" class="modal-overlay" style="display: none;">
    <div class="modal-container">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Configurar Proyecto</h3>
            <button class="btn-close-modal" onclick="cerrarModalProyecto()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label for="input-valor-total">
                    <i class="fas fa-dollar-sign"></i> Valor Total del Proyecto
                </label>
                <input 
                    type="number" 
                    id="input-valor-total" 
                    class="form-control" 
                    placeholder="Ej: 70000"
                    step="0.01"
                    min="0"
                >
            </div>
            
            <div class="form-group">
                <label for="input-cantidad-lotes">
                    <i class="fas fa-th"></i> Cantidad Total de Lotes
                </label>
                <input 
                    type="number" 
                    id="input-cantidad-lotes" 
                    class="form-control" 
                    placeholder="Ej: 21"
                    step="1"
                    min="1"
                    value="<?php echo $totalLotes; ?>"
                    readonly
                    style="background-color: #e9ecef; cursor: not-allowed;"
                >
                <small class="text-muted">
                    <i class="fas fa-info-circle"></i> Este valor se calcula automáticamente según los lotes registrados
                </small>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="cerrarModalProyecto()">
                <i class="fas fa-times"></i> Cancelar
            </button>
            <button class="btn btn-primary" onclick="guardarProyecto()">
                <i class="fas fa-save"></i> Guardar
            </button>
        </div>
    </div>
</div>

            <div class="print-button-container">
    <button id="printDashboard" class="print-button">
        <i class="fas fa-print"></i> Imprimir Reporte
    </button>
</div>
<div class="print-header">
    <h1>Reporte del Dashboard - Apata 2</h1>
    <p>Fecha: <span id="printDate"></span></p>
</div>
            <!-- Formulario de Registro de Egresos -->
            
    <!-- Scripts para gráficos -->
    <script>
       // Scripts para gráficos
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

// Variables globales para categorías
let vistaActual = 'principales';
let categoriesChart;

// Variables globales para el filtro de asesores
let asesoresPrincipalesOcultos = false;
let asesoresChart; // Variable para almacenar la instancia del gráfico

// Datos originales de los asesores (obtenidos de PHP de forma dinámica)
// 🔥 DATOS ORIGINALES DE LOS ASESORES (DINÁMICO) 🔥
const datosAsesoresCompletos = {};
const nombresAsesoresCompletos = [];

<?php
$sql_asesores_js = "SELECT asesor, COUNT(*) as total FROM clientes 
                    WHERE asesor IS NOT NULL AND asesor != '' 
                    GROUP BY asesor ORDER BY asesor";
$result_asesores_js = $conn->query($sql_asesores_js);

if ($result_asesores_js && $result_asesores_js->num_rows > 0) {
    while ($row = $result_asesores_js->fetch_assoc()) {
        $asesor_nombre = $row['asesor'];
        $asesor_key = strtolower(str_replace(' ', '_', $asesor_nombre));
        $asesor_total = $row['total'];
        
        echo "datosAsesoresCompletos['$asesor_key'] = $asesor_total;\n";
        echo "nombresAsesoresCompletos.push('$asesor_nombre');\n";
    }
}
?>

console.log('📊 Asesores cargados:', datosAsesoresCompletos);
console.log('👥 Nombres de asesores:', nombresAsesoresCompletos);

// Datos para categorías principales
const datosPrincipales = {
    labels: [
        <?php 
        foreach ($categorias_principales as $categoria => $config) {
            echo "'" . $categoria . "', ";
        }
        ?>
    ],
    data: [
        <?php 
        foreach ($categorias_principales as $categoria => $config) {
            $total = isset($totales_principales[$categoria]) ? $totales_principales[$categoria] : 0;
            echo $total . ", ";
        }
        ?>
    ],
    colors: [
        <?php 
        foreach ($categorias_principales as $categoria => $config) {
            echo "'" . $config['color'] . "', ";
        }
        ?>
    ]
};

// Datos para subcategorías
const datosSubcategorias = {
    labels: [
        <?php 
        foreach ($totales_subcategorias as $subcategoria => $total) {
            if ($total > 0) {
                echo "'" . $subcategoria . "', ";
            }
        }
        ?>
    ],
    data: [
        <?php 
        foreach ($totales_subcategorias as $subcategoria => $total) {
            if ($total > 0) {
                echo $total . ", ";
            }
        }
        ?>
    ],
    colors: [
        <?php 
        foreach ($totales_subcategorias as $subcategoria => $total) {
            if ($total > 0) {
                $color = isset($subcategoria_colores[$subcategoria]) ? $subcategoria_colores[$subcategoria] : '#7f8c8d';
                echo "'" . $color . "', ";
            }
        }
        ?>
    ]
};

// Función para alternar la visibilidad de Missael y Miguel
function toggleAsesoresPrincipales() {
    const btn = document.getElementById('toggleAsesoresBtn');
    const toggleText = document.getElementById('toggleText');
    const icon = btn.querySelector('i');
    
    // Alternar estado
    asesoresPrincipalesOcultos = !asesoresPrincipalesOcultos;
    
    // Elementos de Missael y Miguel
    const missaelCard = document.getElementById('stat-missael');
    const miguelCard = document.getElementById('stat-miguel');
    
    if (asesoresPrincipalesOcultos) {
        // Ocultar Missael y Miguel
        missaelCard.classList.add('hidden');
        miguelCard.classList.add('hidden');
        
        // Actualizar botón
        btn.classList.add('active');
        icon.className = 'fas fa-eye';
        toggleText.textContent = 'Mostrar M&M';
        
        // Actualizar gráfico sin Missael y Miguel
        actualizarGraficoAsesores(true);
        
    } else {
        // Mostrar Missael y Miguel
        missaelCard.classList.remove('hidden');
        miguelCard.classList.remove('hidden');
        
        // Actualizar botón
        btn.classList.remove('active');
        icon.className = 'fas fa-eye-slash';
        toggleText.textContent = 'Ocultar M&M';
        
        // Actualizar gráfico con todos los asesores
        actualizarGraficoAsesores(false);
    }
}

// Función para actualizar el gráfico de asesores
function actualizarGraficoAsesores(ocultarPrincipales = false) {
    let labels = [];
    let datos = [];
    let colores = [];
    let coloresBorde = [];
    
    // 🎨 Colores por defecto para TODOS los asesores
    const colorBase = { bg: getColor('#4b6cb7', 0.7), border: '#4b6cb7' };
    
    console.log('🔄 Actualizando gráfico. Ocultar principales:', ocultarPrincipales);
    
    // 🔥 PROCESAMIENTO DINÁMICO DE TODOS LOS ASESORES 🔥
    Object.entries(datosAsesoresCompletos).forEach(([asesorKey, cantidad]) => {
        if (cantidad > 0) {
            // Convertir key a nombre capitalizado (missael → Missael)
            const nombreAsesor = asesorKey
                .split('_')
                .map(word => word.charAt(0).toUpperCase() + word.slice(1))
                .join(' ');
            
            // 🚫 FILTRO: Ocultar Missael y Miguel si está activo
            if (ocultarPrincipales) {
                if (nombreAsesor.toLowerCase() === 'missael' || nombreAsesor.toLowerCase() === 'miguel') {
                    console.log('🚫 Ocultando:', nombreAsesor);
                    return; // Saltar este asesor
                }
            }
            
            labels.push(nombreAsesor);
            datos.push(cantidad);
            colores.push(colorBase.bg);
            coloresBorde.push(colorBase.border);
            
            console.log('✅ Agregado:', nombreAsesor, '-', cantidad);
        }
    });
    
    console.log('📊 Datos finales para gráfico:', { labels, datos });
    
    // Si el gráfico ya existe, actualizarlo
    if (asesoresChart) {
        asesoresChart.data.labels = labels;
        asesoresChart.data.datasets[0].data = datos;
        asesoresChart.data.datasets[0].backgroundColor = colores;
        asesoresChart.data.datasets[0].borderColor = coloresBorde;
        asesoresChart.update('active');
        console.log('✅ Gráfico actualizado');
    } else {
        // Crear el gráfico por primera vez
        console.log('🆕 Creando gráfico por primera vez');
        crearGraficoAsesores(labels, datos, colores, coloresBorde);
    }
}

// Función para crear el gráfico inicial de asesores
function crearGraficoAsesores(labels, datos, colores, coloresBorde) {
    const ctx = document.getElementById('asesoresChart');
    if (!ctx) return;
    
    asesoresChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Clientes por Asesor',
                data: datos,
                backgroundColor: colores,
                borderColor: coloresBorde,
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
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.label}: ${context.parsed.y} clientes`;
                        }
                    }
                }
            }
        }
    });
}

// 🔥 FUNCIÓN PARA ACTUALIZAR GRÁFICO DE LOTES CON BLOQUEADOS
function actualizarGraficoLotes() {
    // Obtener bloqueados desde localStorage
    const bloqueadosGuardados = localStorage.getItem('lotesBloqueados');
    let totalBloqueados = 0;
    
    if (bloqueadosGuardados) {
        const arrayBloqueados = JSON.parse(bloqueadosGuardados);
        totalBloqueados = arrayBloqueados.length;
    }
    
    // Datos de PHP
    const libres = <?php echo $conteo_lotes['Libre']; ?>;
    const reservados = <?php echo $conteo_lotes['Reservado']; ?>;
    const financiamiento = <?php echo $conteo_lotes['Financiamiento']; ?>;
    const vendidos = <?php echo $conteo_lotes['Vendido']; ?>;
    const totalLotes = <?php echo $totalLotes; ?>;
    
    // Actualizar contador y porcentaje de bloqueados
    const contadorGrafico = document.getElementById('contador-bloqueados-grafico');
    const porcentajeBloqueados = document.getElementById('porcentaje-bloqueados');
    
    if (contadorGrafico) {
        contadorGrafico.textContent = totalBloqueados;
        
        // Animación
        contadorGrafico.style.transform = 'scale(1.2)';
        setTimeout(() => {
            contadorGrafico.style.transform = 'scale(1)';
        }, 300);
    }
    
    if (porcentajeBloqueados && totalLotes > 0) {
        const porcentaje = ((totalBloqueados / totalLotes) * 100).toFixed(1);
        porcentajeBloqueados.textContent = porcentaje + '% del total';
    }
    
    // Actualizar gráfico
    if (lotesChart) {
        lotesChart.data.labels = ['Libres', 'Reservados', 'Financiamiento', 'Vendidos', 'Bloqueados'];
        lotesChart.data.datasets[0].data = [libres, reservados, financiamiento, vendidos, totalBloqueados];
        lotesChart.data.datasets[0].backgroundColor = [
            '#28a745', // Verde para libres
            '#ffc107', // Amarillo para reservados
            '#007bff', // Azul para financiamiento
            '#dc3545', // Rojo para vendidos
            '#6c757d'  // Gris para bloqueados
        ];
        lotesChart.update();
    }
}

// Gráfico de Lotes (versión inicial con bloqueados)
const ctxLotes = document.getElementById('lotesChart').getContext('2d');
const lotesChart = new Chart(ctxLotes, {
    type: 'doughnut',
    data: {
        labels: ['Libres', 'Reservados', 'Financiamiento', 'Vendidos', 'Bloqueados'],
        datasets: [{
            data: [
                <?php echo $conteo_lotes['Libre']; ?>,
                <?php echo $conteo_lotes['Reservado']; ?>,
                <?php echo $conteo_lotes['Financiamiento']; ?>,
                <?php echo $conteo_lotes['Vendido']; ?>,
                0 // Inicial en 0, se actualiza con localStorage
            ],
            backgroundColor: [
                '#28a745', // Verde para libres
                '#ffc107', // Amarillo para reservados
                '#007bff', // Azul para financiamiento
                '#dc3545', // Rojo para vendidos
                '#6c757d'  // Gris para bloqueados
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
    
    // Datos reales de ingresos diarios desde PHP
    <?php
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
],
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

// Obtener los meses reales de los datos PHP
const mesesReales = [];
const ingresosRealesData = [];
const egresosRealesData = [];

// Generar los últimos 6 meses para asegurar consistencia
const fechaActual = new Date();
for (let i = 5; i >= 0; i--) {
    const fecha = new Date(fechaActual.getFullYear(), fechaActual.getMonth() - i, 1);
    const yearMonth = fecha.getFullYear() + '-' + String(fecha.getMonth() + 1).padStart(2, '0');
    const mesNombre = fecha.toLocaleDateString('es-ES', { month: 'short' });
    
    mesesReales.push(mesNombre.charAt(0).toUpperCase() + mesNombre.slice(1));
    
    // Obtener datos de PHP para este mes
    <?php
    echo "const ingresosPhp = " . json_encode($ingresosMonthly) . ";\n";
    echo "const egresosPhp = " . json_encode($egresosMonthly) . ";\n";
    ?>
    
    ingresosRealesData.push(ingresosPhp[yearMonth] || 0);
    egresosRealesData.push(egresosPhp[yearMonth] || 0);
}

const balanceChart = new Chart(ctxBalance, {
    type: 'bar',
    data: {
        labels: mesesReales,
        datasets: [
            {
                label: 'Ingresos',
                data: ingresosRealesData,
                backgroundColor: getColor('#2ecc71', 0.7),
                borderColor: '#2ecc71',
                borderWidth: 1,
                borderRadius: 6,
                stack: 'Stack 0'
            },
            {
                label: 'Egresos',
                data: egresosRealesData,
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

// Función para crear el gráfico de categorías
function crearGraficoCategorias(datos) {
    const ctxCategories = document.getElementById('categoriesChart').getContext('2d');
    
    if (categoriesChart) {
        categoriesChart.destroy();
    }
    
    categoriesChart = new Chart(ctxCategories, {
        type: 'doughnut',
        data: {
            labels: datos.labels,
            datasets: [{
                data: datos.data,
                backgroundColor: datos.colors,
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
}

// Inicializar con categorías principales
crearGraficoCategorias(datosPrincipales);

// Función para alternar entre vistas
function alternarVista() {
    const vistaPrincipales = document.getElementById('vista-principales');
    const vistaSubcategorias = document.getElementById('vista-subcategorias');
    const toggleBtn = document.getElementById('toggleView');
    const toggleText = document.getElementById('toggle-text');
    const chartTitle = document.getElementById('chart-title');
    
    if (vistaActual === 'principales') {
        // Cambiar a subcategorías
        vistaPrincipales.style.display = 'none';
        vistaSubcategorias.style.display = 'block';
        toggleText.textContent = 'Ver Categorías';
        chartTitle.textContent = 'Distribución por Subcategoría';
        crearGraficoCategorias(datosSubcategorias);
        vistaActual = 'subcategorias';
    } else {
        // Cambiar a principales
        vistaPrincipales.style.display = 'block';
        vistaSubcategorias.style.display = 'none';
        toggleText.textContent = 'Ver Subcategorías';
        chartTitle.textContent = 'Distribución por Categoría';
        crearGraficoCategorias(datosPrincipales);
        vistaActual = 'principales';
    }
}

// Event listener para el botón de alternar
const toggleViewBtn = document.getElementById('toggleView');
if (toggleViewBtn) {
    toggleViewBtn.addEventListener('click', alternarVista);
}

// Resto del código JavaScript existente
const botonMenu = document.getElementById('boton_menu');
const navPrincipal = document.getElementById('nav_principal');
const overlayMenu = document.getElementById('overlay_menu');

if (botonMenu) {
    botonMenu.addEventListener('click', () => {
      botonMenu.classList.toggle('activo');
      navPrincipal.classList.toggle('menu_visible');
      overlayMenu.classList.toggle('visible');
      document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
    });
}

if (overlayMenu) {
    overlayMenu.addEventListener('click', () => {
      botonMenu.classList.remove('activo');
      navPrincipal.classList.remove('menu_visible');
      overlayMenu.classList.remove('visible');
      document.body.style.overflow = '';
    });
}

// Efecto de scroll
const headerPrincipal = document.getElementById('header_principal');
const logoImg = document.getElementById('logo_img');

if (headerPrincipal) {
    window.addEventListener('scroll', () => {
      if (window.scrollY > 30) {
        headerPrincipal.classList.add('scrolled');
      } else {
        headerPrincipal.classList.remove('scrolled');
      }
    });
}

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
    if (navPrincipal && navPrincipal.classList.contains('menu_visible')) {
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
    const printDateElement = document.getElementById('printDate');
    if (printDateElement) {
        printDateElement.textContent = now.toLocaleDateString('es-PE', options);
    }
}

// Funcionalidad de impresión
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando funciones');
    
    // 🔥 ACTUALIZAR GRÁFICO DE LOTES CON BLOQUEADOS (PRIMERO)
    actualizarGraficoLotes();
    
    // Inicializar gráfico de asesores con todos los datos
    actualizarGraficoAsesores(false);
    
    // 🔥 ACTUALIZAR CONTADOR DE BLOQUEADOS EN TARJETA
    actualizarContadorBloqueadosDash();
    
    // 🔥 ACTUALIZAR CADA 2 SEGUNDOS
    setInterval(function() {
        actualizarGraficoLotes();
        actualizarContadorBloqueadosDash();
    }, 2000);
    
    // Buscar el botón de impresión
    const printButton = document.getElementById('printDashboard');
    
    if (printButton) {
        console.log('Botón de impresión encontrado, añadiendo evento');
        
        // Añadir evento de clic
        printButton.addEventListener('click', function() {
            console.log('Botón de impresión clickeado');
            updatePrintDate();
            window.print();
        });
    } else {
        console.error('No se encontró el botón de impresión con ID "printDashboard"');
    }
});

// 🔥 SINCRONIZAR CONTADOR DE BLOQUEADOS ENTRE PÁGINAS
function actualizarContadorBloqueadosDash() {
    // Obtener del localStorage si existe
    const bloqueadosGuardados = localStorage.getItem('lotesBloqueados');
    
    if (bloqueadosGuardados) {
        const arrayBloqueados = JSON.parse(bloqueadosGuardados);
        const totalBloqueados = arrayBloqueados.length;
        
        // Actualizar el contador en el dashboard
        const contadorDash = document.getElementById('contador-bloqueados-dash');
        if (contadorDash) {
            contadorDash.textContent = totalBloqueados;
            
            // Animación al cambiar
            contadorDash.style.transform = 'scale(1.2)';
            setTimeout(() => {
                contadorDash.style.transform = 'scale(1)';
            }, 300);
        }
    }
}

// 🔥 ESCUCHAR CAMBIOS EN LOCALSTORAGE (SINCRONIZACIÓN ENTRE PESTAÑAS)
window.addEventListener('storage', function(e) {
    if (e.key === 'lotesBloqueados') {
        console.log('🔄 Cambio detectado en localStorage');
        actualizarGraficoLotes();
        actualizarContadorBloqueadosDash();
    }
});
// 🔥 GESTIÓN DE VALOR DEL PROYECTO CON LOCALSTORAGE

// Datos de PHP
const lotesData = {
    libre: <?php echo $conteo_lotes['Libre']; ?>,
    reservado: <?php echo $conteo_lotes['Reservado']; ?>,
    financiamiento: <?php echo $conteo_lotes['Financiamiento']; ?>,
    vendido: <?php echo $conteo_lotes['Vendido']; ?>,
    total: <?php echo $totalLotes; ?>
};

// Función para abrir modal
function abrirModalProyecto() {
    const modal = document.getElementById('modal-editar-proyecto');
    const inputValor = document.getElementById('input-valor-total');
    
    // Cargar valor guardado
    const valorGuardado = localStorage.getItem('valorTotalProyecto');
    if (valorGuardado) {
        inputValor.value = valorGuardado;
    }
    
    modal.style.display = 'flex';
}

// Función para cerrar modal
function cerrarModalProyecto() {
    const modal = document.getElementById('modal-editar-proyecto');
    modal.style.display = 'none';
}

// Función para guardar proyecto
function guardarProyecto() {
    const inputValor = document.getElementById('input-valor-total');
    const valorTotal = parseFloat(inputValor.value);
    
    if (!valorTotal || valorTotal <= 0) {
        alert('⚠️ Por favor ingresa un valor válido mayor a 0');
        return;
    }
    
    // Guardar en localStorage
    localStorage.setItem('valorTotalProyecto', valorTotal);
    
    // Actualizar visualización
    actualizarVisualizacionProyecto();
    
    // Cerrar modal
    cerrarModalProyecto();
    
    // Mensaje de éxito
    mostrarMensajeExito('✅ Proyecto actualizado correctamente');
}

// Función para actualizar toda la visualización
function actualizarVisualizacionProyecto() {
    const valorTotal = parseFloat(localStorage.getItem('valorTotalProyecto')) || 0;
    const cantidadLotes = lotesData.total;
    
    if (valorTotal === 0 || cantidadLotes === 0) {
        console.warn('⚠️ Valores no configurados correctamente');
        return;
    }
    
    // Calcular valores
    const precioUnitario = valorTotal / cantidadLotes;
    const lotesVendidosFinanciados = lotesData.vendido + lotesData.financiamiento;
    const valorGenerado = lotesVendidosFinanciados * precioUnitario;
    const lotesDisponibles = lotesData.libre + lotesData.reservado;
    const valorRestante = lotesDisponibles * precioUnitario;
    const porcentajeVendido = (lotesVendidosFinanciados / cantidadLotes) * 100;
    const porcentajeDisponible = (lotesDisponibles / cantidadLotes) * 100;
    
    // Actualizar barras de progreso
    document.getElementById('barra-vendidos').style.width = ((lotesData.vendido / cantidadLotes) * 100) + '%';
    document.getElementById('barra-financiamiento').style.width = ((lotesData.financiamiento / cantidadLotes) * 100) + '%';
    document.getElementById('texto-barra-progreso').textContent = `${lotesVendidosFinanciados}/${cantidadLotes} lotes (${porcentajeVendido.toFixed(1)}%)`;
    
    // Actualizar estadísticas principales
    document.getElementById('valor-generado-display').textContent = formatoSoles(valorGenerado);
    document.getElementById('lotes-vf-display').textContent = `${lotesVendidosFinanciados} lotes (V+F)`;
    
    document.getElementById('valor-restante-display').textContent = formatoSoles(valorRestante);
    document.getElementById('lotes-disponibles-display').textContent = `${lotesDisponibles} lotes (L+R)`;
    
    document.getElementById('precio-unitario-display').textContent = formatoSoles(precioUnitario);
    
    document.getElementById('valor-total-display').textContent = formatoSoles(valorTotal);
    document.getElementById('total-lotes-display').textContent = `${cantidadLotes} lotes totales`;
    
    // Actualizar información adicional
    document.getElementById('porcentaje-vendido-display').textContent = porcentajeVendido.toFixed(1);
    document.getElementById('porcentaje-disponible-display').textContent = porcentajeDisponible.toFixed(1);
    document.getElementById('avance-ventas-display').textContent = porcentajeVendido.toFixed(2);
    document.getElementById('valor-promedio-display').textContent = formatoSoles(precioUnitario);
    document.getElementById('meta-restante-display').textContent = formatoSoles(valorRestante);
}

// Función para formatear a soles
function formatoSoles(monto) {
    return 'S/. ' + monto.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// Función para mostrar mensaje de éxito
function mostrarMensajeExito(mensaje) {
    const alert = document.createElement('div');
    alert.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        z-index: 10001;
        font-weight: 600;
        animation: slideInRight 0.3s ease;
    `;
    alert.textContent = mensaje;
    document.body.appendChild(alert);
    
    setTimeout(() => {
        alert.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => alert.remove(), 300);
    }, 3000);
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e) {
    const modal = document.getElementById('modal-editar-proyecto');
    if (e.target === modal) {
        cerrarModalProyecto();
    }
});

// Inicializar al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    actualizarVisualizacionProyecto();
});
    </script>
</body>
</html>
<?php
   // Cerrar conexiones al final
   if (isset($conn) && $conn->ping()) {
       $conn->close();
   }
   if (isset($conn_lotes) && $conn_lotes->ping()) {
       $conn_lotes->close();
   }
   ?>