<?php
require_once 'verificar_permisos.php';
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_trujillo";
$password = "Piero2007-";
$dbname = "u188616411_trujillo";
// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// Configuración de la zona horaria
date_default_timezone_set('America/Lima');

// Inicializar variables
$fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-01'); // Primer día del mes actual
$fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-t'); // Último día del mes actual
$filtroCliente = isset($_GET['filtro_cliente']) ? $_GET['filtro_cliente'] : '';

// ==== SECCIÓN DE INGRESOS ====
// Obtener total de ingresos para el período
$sqlTotalIngresos = "SELECT SUM(monto) as total FROM ingresos 
                     WHERE fecha_ingreso BETWEEN '$fechaInicio' AND '$fechaFin'";
$resultTotalIngresos = $conn->query($sqlTotalIngresos);
$totalIngresos = $resultTotalIngresos->fetch_assoc()['total'] ?? 0;

// Obtener ingresos diarios (hoy)
$hoy = date('Y-m-d');
$sqlIngresosHoy = "SELECT SUM(monto) as total FROM ingresos WHERE fecha_ingreso = '$hoy'";
$resultIngresosHoy = $conn->query($sqlIngresosHoy);
$totalDiario = $resultIngresosHoy->fetch_assoc()['total'] ?? 0;

// Obtener ingresos del mes actual
$mesActual = date('Y-m');
$sqlIngresosMes = "SELECT SUM(monto) as total FROM ingresos 
                   WHERE DATE_FORMAT(fecha_ingreso, '%Y-%m') = '$mesActual'";
$resultIngresosMes = $conn->query($sqlIngresosMes);
$totalMensual = $resultIngresosMes->fetch_assoc()['total'] ?? 0;

// Obtener ingreso más alto
$sqlMaxIngreso = "SELECT MAX(monto) as maximo FROM ingresos";
$resultMaxIngreso = $conn->query($sqlMaxIngreso);
$maxIngreso = $resultMaxIngreso->fetch_assoc()['maximo'] ?? 0;

// ==== SECCIÓN DE EGRESOS ====
// Obtener total de egresos para el período
$sqlTotalEgresos = "SELECT SUM(monto) as total FROM egresos 
                    WHERE fecha BETWEEN '$fechaInicio' AND '$fechaFin'";
$resultTotalEgresos = $conn->query($sqlTotalEgresos);
$total_general = $resultTotalEgresos->fetch_assoc()['total'] ?? 0;

// Obtener egresos diarios (hoy)
$sqlEgresosHoy = "SELECT SUM(monto) as total FROM egresos WHERE fecha = '$hoy'";
$resultEgresosHoy = $conn->query($sqlEgresosHoy);
$totalEgresosDiario = $resultEgresosHoy->fetch_assoc()['total'] ?? 0;

// Obtener egresos del mes actual
$sqlEgresosMes = "SELECT SUM(monto) as total FROM egresos 
                  WHERE DATE_FORMAT(fecha, '%Y-%m') = '$mesActual'";
$resultEgresosMes = $conn->query($sqlEgresosMes);
$totalEgresosMensual = $resultEgresosMes->fetch_assoc()['total'] ?? 0;

// Obtener totales por categoría
$sql_totales = "SELECT categoria, SUM(monto) as total FROM egresos GROUP BY categoria";
$result_totales = $conn->query($sql_totales);
$totales = [];

while ($row = $result_totales->fetch_assoc()) {
    $categoria = trim($row['categoria']); 
    $totales[$categoria] = $row['total'];
}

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

// Calcular flujo de caja (ingresos - egresos)
$flujo_caja = $totalIngresos - $total_general;

// ===== DATOS PARA GRÁFICOS =====
// Obtener datos para el gráfico de flujo mensual
$meses_nombres = [
    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', 
    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
];

// Preparar datos para gráficos mensuales
$sql_ingresos_mensuales = "SELECT DATE_FORMAT(fecha_ingreso, '%Y-%m') as mes, SUM(monto) as total 
                          FROM ingresos 
                          WHERE fecha_ingreso >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                          GROUP BY DATE_FORMAT(fecha_ingreso, '%Y-%m')
                          ORDER BY mes ASC";
                          
$sql_egresos_mensuales = "SELECT DATE_FORMAT(fecha, '%Y-%m') as mes, SUM(monto) as total 
                         FROM egresos 
                         WHERE fecha >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                         GROUP BY DATE_FORMAT(fecha, '%Y-%m')
                         ORDER BY mes ASC";

$result_ingresos_mensuales = $conn->query($sql_ingresos_mensuales);
$result_egresos_mensuales = $conn->query($sql_egresos_mensuales);

// Inicializar arrays para los gráficos
$labels_meses = [];
$datos_ingresos = [];
$datos_egresos = [];
$datos_flujo = [];

// SOLUCIÓN DINÁMICA: Últimos 12 meses desde hoy
$meses_datos = [];
$meses_ordenados = [];

// Obtener fecha actual
$hoy = new DateTime();

for ($i = 11; $i >= 0; $i--) {
    // Crear fecha para cada mes
    $fecha_temporal = new DateTime();
    $fecha_temporal->setDate($hoy->format('Y'), $hoy->format('n'), 1); // Primer día del mes actual
    $fecha_temporal->modify("-$i months"); // Retroceder i meses
    
    // Obtener clave y etiqueta
    $mes_key = $fecha_temporal->format('Y-m');
    $mes_numero = $fecha_temporal->format('m');
    $año = $fecha_temporal->format('Y');
    
    // Crear etiqueta del mes
    $mes_nombre = $meses_nombres[$mes_numero];
    $labels_meses[] = $mes_nombre . ' ' . $año;
    
    // Inicializar datos
    $meses_datos[$mes_key] = ['ingresos' => 0, 'egresos' => 0];
    $meses_ordenados[] = $mes_key;
}

// Procesar datos de ingresos mensuales
if ($result_ingresos_mensuales) {
    while ($row = $result_ingresos_mensuales->fetch_assoc()) {
        if (isset($meses_datos[$row['mes']])) {
            $meses_datos[$row['mes']]['ingresos'] = (float)$row['total'];
        }
    }
}

// Procesar datos de egresos mensuales
if ($result_egresos_mensuales) {
    while ($row = $result_egresos_mensuales->fetch_assoc()) {
        if (isset($meses_datos[$row['mes']])) {
            $meses_datos[$row['mes']]['egresos'] = (float)$row['total'];
        }
    }
}

// CORRECCIÓN: Preparar los datos respetando el orden correcto de los meses
foreach ($meses_ordenados as $mes_key) {
    $datos = $meses_datos[$mes_key];
    $datos_ingresos[] = $datos['ingresos'];
    $datos_egresos[] = $datos['egresos'];
    $datos_flujo[] = $datos['ingresos'] - $datos['egresos'];
}

// Convertir datos a formato JSON para usar en JavaScript
$chart_labels = json_encode($labels_meses);
$chart_ingresos = json_encode($datos_ingresos);
$chart_egresos = json_encode($datos_egresos);
$chart_flujo = json_encode($datos_flujo);
// Datos para el gráfico de distribución de egresos por categoría
$categorias_nombres = [];
$categorias_valores = [];

foreach ($totales as $categoria => $total) {
    $categorias_nombres[] = $categoria;
    $categorias_valores[] = $total;
}

$chart_categorias = json_encode($categorias_nombres);
$chart_valores_categorias = json_encode($categorias_valores);

// Datos para el gráfico de tendencia diaria (últimos 30 días)
// Consulta para obtener datos diarios de los últimos 30 días
$sql_ingresos_diarios = "SELECT DATE_FORMAT(fecha_ingreso, '%Y-%m-%d') as dia, SUM(monto) as total 
                         FROM ingresos 
                         WHERE fecha_ingreso >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                         GROUP BY DATE_FORMAT(fecha_ingreso, '%Y-%m-%d')
                         ORDER BY dia ASC";

$sql_egresos_diarios = "SELECT DATE_FORMAT(fecha, '%Y-%m-%d') as dia, SUM(monto) as total 
                        FROM egresos 
                        WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                        GROUP BY DATE_FORMAT(fecha, '%Y-%m-%d')
                        ORDER BY dia ASC";

$result_ingresos_diarios = $conn->query($sql_ingresos_diarios);
$result_egresos_diarios = $conn->query($sql_egresos_diarios);

// Inicializar arrays para los gráficos diarios
$dias_etiquetas = [];
$ingresos_diarios = [];
$egresos_diarios = [];

// Crear un array con los últimos 30 días
$dias_datos = [];
for ($i = 29; $i >= 0; $i--) {
    $dia_key = date('Y-m-d', strtotime("-$i days"));
    $dias_etiquetas[] = date('d/m', strtotime("-$i days"));
    $dias_datos[$dia_key] = ['ingresos' => 0, 'egresos' => 0];
}

// Procesar datos de ingresos diarios
if ($result_ingresos_diarios) {
    while ($row = $result_ingresos_diarios->fetch_assoc()) {
        if (isset($dias_datos[$row['dia']])) {
            $dias_datos[$row['dia']]['ingresos'] = (float)$row['total'];
        }
    }
}

// Procesar datos de egresos diarios
if ($result_egresos_diarios) {
    while ($row = $result_egresos_diarios->fetch_assoc()) {
        if (isset($dias_datos[$row['dia']])) {
            $dias_datos[$row['dia']]['egresos'] = (float)$row['total'];
        }
    }
}

// Preparar los datos para el gráfico diario
foreach ($dias_datos as $dia => $datos) {
    $ingresos_diarios[] = $datos['ingresos'];
    $egresos_diarios[] = $datos['egresos'];
}

$chart_dias = json_encode($dias_etiquetas);
$chart_ingresos_diarios = json_encode($ingresos_diarios);
$chart_egresos_diarios = json_encode($egresos_diarios);

// Cerrar la conexión a la base de datos
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Flujo de Caja - Sistema León</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .stats-card {
            padding: 20px;
            border-radius: 10px;
            background-color: #ffffff;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 15px;
            position: relative;
            overflow: hidden;
        }

        .stats-card h3 {
            font-size: 1.75rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .stats-card h6 {
            font-weight: 500;
            margin-bottom: 10px;
        }

        .stats-card.income h3 {
            color: #28a745;
        }

        .stats-card.expense h3 {
            color: #dc3545;
        }

        .stats-card.cashflow.positive h3 {
            color: #17a2b8;
        }

        .stats-card.cashflow.negative h3 {
            color: #ffc107;
        }

        .card {
            border: none;
            margin-bottom: 20px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }

        .card-header {
            font-weight: 500;
        }

        /* Colores para las categorías de egresos */
        :root {
            --operativos-color: #ff5252;
            --administrativos-color: #E91E8C;
            --ventas-color: #D91E6C;
            --marketing-digital-color: #B9101C;
            --marketing-fisico-color: #8B4789;
            --movilidad-color: #9E5B8C;
            --tour-inmobiliario-color: #6F3A6B;
            --costo-terreno-color: #F5B3D9;
            --ferias-inmobiliarias-color: #E891C0;
            --otros-color: #D371AD;
            --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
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

        .filters-container {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
      background-color: rgba(201, 165, 92, 0.1);
    }
    
    /* Efecto luminoso en hover */
    .encantador_enlace::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at center, rgba(20, 25, 33, 0.15) 0%, rgba(20, 25, 33, 0) 70%);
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
      background-color: rgba(201, 165, 92, 0.1);
      color: var(--color-primario);
      border: 1px solid transparent;
      margin-right: 12px;
    }
    
    .boton_secundario:hover {
      background-color: rgba(201, 165, 92, 0.2);
      transform: translateY(-2px);
    }
    
    .boton_primario {
      background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
      color: white;
      border: none;
      box-shadow: 0 4px 15px rgba(201, 165, 92, 0.35);
    }
    
    .boton_primario:hover {
      box-shadow: 0 8px 20px rgba(201, 165, 92, 0.4);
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
      background: radial-gradient(circle at 50% 0, rgba(20, 25, 33, 0.1), rgba(20, 25, 33, 0) 70%);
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
    </style>
</head>
<body>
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
        
        <div class="discreto_overlay" ></div>
        
        <div class="elegante_navegacion" id="nav_principal">
 <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="trujillodash.php" class="encantador_enlace ">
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
  <a href="trujillolotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="trujillocliente.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="trujillocobranza.php" class="encantador_enlace">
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
              <a href="trujilloingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="trujilloegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="trujilloflujo_caja.php" class="encantador_enlace activo">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="trujillodocumento.php" class="encantador_enlace  ">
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
    <div class="container mt-4">
        <h2 class="mb-4">Utilidad</h2>

        <!-- Filtros de fecha -->
        <div class="filters-container">
            <form method="GET" class="row align-items-end">
                <div class="col-md-3 mb-3">
                    <label for="fecha_inicio">Fecha Inicio:</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?php echo $fechaInicio; ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="fecha_fin">Fecha Fin:</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?php echo $fechaFin; ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <a href="?reset=1" class="btn btn-secondary ms-2">Reiniciar</a>
                </div>
            </form>
        </div>

        <!-- Resumen del Flujo de Caja -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Resumen de Flujo de Caja</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="stats-card income">
                                    <h6 class="text-muted">Total Ingresos</h6>
                                    <h3>S/. <?php echo number_format($totalIngresos, 2); ?></h3>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: 100%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card expense">
                                    <h6 class="text-muted">Total Egresos</h6>
                                    <h3>S/. <?php echo number_format($total_general, 2); ?></h3>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-danger" role="progressbar" style="width: 100%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stats-card cashflow <?php echo $flujo_caja >= 0 ? 'positive' : 'negative'; ?>">
                                    <h6 class="text-muted">Utilidad</h6>
                                    <h3>S/. <?php echo number_format($flujo_caja, 2); ?></h3>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar <?php echo $flujo_caja >= 0 ? 'bg-info' : 'bg-warning'; ?>" role="progressbar" style="width: 100%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas de estadísticas adicionales -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card daily">
                    <h6 class="text-muted">Ingresos Hoy</h6>
                    <h3>S/. <?php echo number_format($totalDiario, 2); ?></h3>
                    <small class="text-muted"><?php echo date('d/m/Y'); ?></small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card monthly">
                    <h6 class="text-muted">Ingresos Mes Actual</h6>
                    <h3>S/. <?php echo number_format($totalMensual, 2); ?></h3>
                    <small class="text-muted"><?php echo date('F Y'); ?></small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h6 class="text-muted">Egresos Hoy</h6>
                    <h3 class="text-danger">S/. <?php echo number_format($totalEgresosDiario, 2); ?></h3>
                    <small class="text-muted"><?php echo date('d/m/Y'); ?></small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h6 class="text-muted">Egresos Mes Actual</h6>
                    <h3 class="text-danger">S/. <?php echo number_format($totalEgresosMensual, 2); ?></h3>
                    <small class="text-muted"><?php echo date('F Y'); ?></small>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <!-- Gráfico de Flujo de Caja Mensual -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Flujo de Caja Mensual</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="flujoCajaChart" height="400"></canvas>
                    </div>
                </div>
            </div>

            <!-- Gráfico de Distribución de Egresos -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Distribución de Egresos</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="egresosDistribucionChart" height="400"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico de Ingresos vs Egresos Diarios -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Tendencia de Ingresos vs Egresos (Últimos 30 días)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="tendenciaChart" height="400"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Incluir Bootstrap JS y Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
    // Configuración de colores
    const colors = {
        ingresos: 'rgba(75, 192, 192, 0.7)',
        egresos: 'rgba(255, 99, 132, 0.7)',
        flujo: 'rgba(54, 162, 235, 0.7)',
        categorias: [
            'rgba(255, 99, 132, 0.7)',
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 206, 86, 0.7)',
            'rgba(75, 192, 192, 0.7)',
            'rgba(153, 102, 255, 0.7)',
            'rgba(255, 159, 64, 0.7)',
            'rgba(199, 199, 199, 0.7)',
            'rgba(83, 102, 255, 0.7)',
            'rgba(40, 159, 64, 0.7)',
            'rgba(210, 105, 30, 0.7)'
        ]
    };

    // Función para formatear montos en soles
    const formatoSoles = (valor) => {
        return 'S/. ' + parseFloat(valor).toLocaleString('es-PE', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    };

    // Gráfico de Flujo de Caja Mensual
    const ctxFlujo = document.getElementById('flujoCajaChart').getContext('2d');
    const flujoCajaChart = new Chart(ctxFlujo, {
        type: 'bar',
        data: {
            labels: <?php echo $chart_labels; ?>,
            datasets: [
                {
                    label: 'Ingresos',
                    data: <?php echo $chart_ingresos; ?>,
                    backgroundColor: colors.ingresos,
                    borderColor: colors.ingresos.replace('0.7', '1'),
                    borderWidth: 2,
                    borderRadius: 8,
                    hoverBackgroundColor: colors.ingresos.replace('0.7', '0.9')
                },
                {
                    label: 'Egresos',
                    data: <?php echo $chart_egresos; ?>,
                    backgroundColor: colors.egresos,
                    borderColor: colors.egresos.replace('0.7', '1'),
                    borderWidth: 2,
                    borderRadius: 8,
                    hoverBackgroundColor: colors.egresos.replace('0.7', '0.9')
                },
                {
                    label: 'Flujo de Caja',
                    data: <?php echo $chart_flujo; ?>,
                    type: 'line',
                    backgroundColor: 'transparent',
                    borderColor: colors.flujo.replace('0.7', '1'),
                    borderWidth: 3,
                    pointRadius: 6,
                    pointBackgroundColor: colors.flujo,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 8,
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(233, 30, 140, 0.1)' },
                    ticks: {
                        callback: function(value) {
                            return formatoSoles(value);
                        },
                        color: '#64748b'
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b' }
                }
            },
            plugins: {
                legend: {
                    labels: {
                        font: { size: 12, weight: 'bold' },
                        color: '#334155',
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(233, 30, 140, 0.9)',
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    borderColor: '#E91E8C',
                    borderWidth: 1,
                    borderRadius: 8,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + formatoSoles(context.raw);
                        }
                    }
                }
            }
        }
    });

    // Gráfico de Distribución de Egresos
    const ctxEgresos = document.getElementById('egresosDistribucionChart').getContext('2d');
    const egresosDistribucionChart = new Chart(ctxEgresos, {
        type: 'doughnut',
        data: {
            labels: <?php echo $chart_categorias; ?>,
            datasets: [{
                data: <?php echo $chart_valores_categorias; ?>,
                backgroundColor: colors.categorias,
                borderColor: colors.categorias.map(color => color.replace('0.7', '1')),
                borderWidth: 2,
                hoverBorderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        boxWidth: 14,
                        font: { size: 12, weight: 'bold' },
                        color: '#334155',
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(233, 30, 140, 0.9)',
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    borderColor: '#E91E8C',
                    borderWidth: 1,
                    borderRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const value = context.raw;
                            const total = context.dataset.data.reduce((acc, val) => acc + val, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${context.label}: ${formatoSoles(value)} (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Gráfico de tendencia de los últimos 30 días
    const ctxTendencia = document.getElementById('tendenciaChart').getContext('2d');
    const tendenciaChart = new Chart(ctxTendencia, {
        type: 'line',
        data: {
            labels: <?php echo $chart_dias; ?>,
            datasets: [
                {
                    label: 'Ingresos',
                    data: <?php echo $chart_ingresos_diarios; ?>,
                    backgroundColor: colors.ingresos.replace('0.7', '0.15'),
                    borderColor: colors.ingresos.replace('0.7', '1'),
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7
                },
                {
                    label: 'Egresos',
                    data: <?php echo $chart_egresos_diarios; ?>,
                    backgroundColor: colors.egresos.replace('0.7', '0.15'),
                    borderColor: colors.egresos.replace('0.7', '1'),
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(233, 30, 140, 0.1)' },
                    ticks: {
                        callback: function(value) {
                            return formatoSoles(value);
                        },
                        color: '#64748b'
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#64748b' }
                }
            },
            plugins: {
                legend: {
                    labels: {
                        font: { size: 12, weight: 'bold' },
                        color: '#334155',
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(233, 30, 140, 0.9)',
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    borderColor: '#E91E8C',
                    borderWidth: 1,
                    borderRadius: 8,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + formatoSoles(context.raw);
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
    </script>
</body>
</html>