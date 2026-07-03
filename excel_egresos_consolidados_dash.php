<?php

// ===== CONFIGURACIÓN DE BASES DE DATOS =====
$databases = [
    'pedregal' => [
        'name' => 'Proyecto pedregal',
        'servername' => 'localhost',
        'username' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'dbname' => 'u188616411_pedregal'
    ],
    'guindales' => [
        'name' => 'Proyecto Guindales',
        'servername' => 'localhost',
        'username' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'dbname' => 'u188616411_leon_sistema'
    ],
    'apata1' => [
        'name' => 'Proyecto Apata 1',
        'servername' => 'localhost',
        'username' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'dbname' => 'u188616411_apata1'
    ],
    'apata2' => [
        'name' => 'Proyecto Apata 2',
        'servername' => 'localhost',
        'username' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'dbname' => 'u188616411_apata2'
    ],
    'pilcomayo' => [
        'name' => 'Proyecto pilcomayo',
        'servername' => 'localhost',
        'username' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'dbname' => 'u188616411_pilcomayo'
    ],
    'sicaya' => [
        'name' => 'Proyecto Sicaya',
        'servername' => 'localhost',
        'username' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'dbname' => 'u188616411_sicaya'
    ],
    'Orcotuna' => [
        'name' => 'Proyecto Orcotuna',
        'servername' => 'localhost',
        'username' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'dbname' => 'u188616411_encan_orcotuna'
    ],
    'LaCodiciada' => [
        'name' => 'La Codiciada',
        'servername' => 'localhost',
        'username' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'dbname' => 'u188616411_selva'
    ],
    'LaHacienda' => [
        'name' => 'La Hacienda',
        'servername' =>'localhost',
        'username' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'dbname' => 'u188616411_hacienda'
    ],
    'Laestancia' => [
        'name' => 'La Estancia',
        'servername' =>'localhost',
        'username' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'dbname' => 'u188616411_estancia'
    ],
    'VillaAlfaro' => [
        'name' => 'Villa Alfaro',
        'servername' => 'localhost',
        'username' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'dbname' => 'u188616411_villa'
    ],
    'Prueba2' => [
        'name' => 'Planilla',
        'servername' => 'localhost',
        'username' => 'u188616411_prueba2',
        'password' => 'Prueba2_2025@',
        'dbname' => 'u188616411_prueba2'
    ],
    'Prueba1' => [
        'name' => 'Oficina',
        'servername' => 'localhost',
        'username' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'dbname' => 'u188616411_prueba'
    ]
];

$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing']
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo', 'Desistimientos']
    ],
    'Ventas' => [
        'subcategorias' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación']
    ],
    'Terreno' => [
        'subcategorias' => ['Costo de Terreno']
    ],
    'Proyectos' => [
        'subcategorias' => ['Operativos', 'Pasajes Proyectos']
    ],
    'Otros' => [
        'subcategorias' => ['Otros']
    ],
    'Sunat' => [
        'subcategorias' => ['AFP-NETA', 'NPS-RENTA', 'NPS-ESSALUD']
    ],
    'Oficina' => [
        'subcategorias' => ['Oficina', 'Pasajes Oficina', 'Servicio a Terceros']
    ]
];

date_default_timezone_set('America/Lima');

// Filtros
$categoria_principal_filtro = isset($_GET['categoria_principal']) ? $_GET['categoria_principal'] : '';
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$proyecto_filtro = isset($_GET['proyecto']) ? $_GET['proyecto'] : '';
$mes_filtro = isset($_GET['mes']) ? $_GET['mes'] : '';
$anio_filtro = isset($_GET['anio']) ? $_GET['anio'] : '';

// Función para conectar a base de datos
function conectarDB($config) {
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    if ($conn->connect_error) {
        return null;
    }
    $conn->set_charset("utf8");
    return $conn;
}

// Función para obtener todos los egresos con filtros
function obtenerTodosLosEgresos($databases, $mes_filtro, $anio_filtro, $proyecto_filtro, $categoria_principal_filtro, $categoria_filtro, $categorias_principales) {
    $egresos = [];
    
    foreach ($databases as $dbKey => $config) {
        if ($proyecto_filtro && $proyecto_filtro != $dbKey) {
            continue;
        }
        
        $conn = conectarDB($config);
        if (!$conn) continue;
        
        $where_conditions = [];
        
        if ($categoria_filtro) {
            $where_conditions[] = "categoria = '" . mysqli_real_escape_string($conn, $categoria_filtro) . "'";
        } elseif ($categoria_principal_filtro && isset($categorias_principales[$categoria_principal_filtro])) {
            $subcategorias = $categorias_principales[$categoria_principal_filtro]['subcategorias'];
            $subcategorias_escaped = array_map(function($cat) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $cat) . "'";
            }, $subcategorias);
            $where_conditions[] = "categoria IN (" . implode(',', $subcategorias_escaped) . ")";
        }
        
        if ($mes_filtro && $anio_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro) . " AND YEAR(fecha) = " . intval($anio_filtro);
        } elseif ($mes_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
        } elseif ($anio_filtro) {
            $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
        }
        
        $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
        
        $sql = "SELECT *, '$dbKey' as proyecto_key, '{$config['name']}' as proyecto_nombre 
                FROM egresos 
                $where_clause 
                ORDER BY fecha DESC";
        
        $result = $conn->query($sql);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $egresos[] = $row;
            }
        }
        
        $conn->close();
    }
    
    return $egresos;
}

// Función para obtener totales por categoría principal
function obtenerTotalesPrincipales($databases, $categorias_principales, $mes_filtro, $anio_filtro, $proyecto_filtro) {
    $totales = [];
    
    foreach ($categorias_principales as $principal => $info) {
        $total = 0;
        
        foreach ($databases as $dbKey => $config) {
            if ($proyecto_filtro && $proyecto_filtro != $dbKey) {
                continue;
            }
            
            $conn = conectarDB($config);
            if (!$conn) continue;
            
            $subcategorias = $info['subcategorias'];
            $subcategorias_escaped = array_map(function($cat) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $cat) . "'";
            }, $subcategorias);
            
            $where_conditions = ["categoria IN (" . implode(',', $subcategorias_escaped) . ")"];
            
            if ($mes_filtro && $anio_filtro) {
                $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro) . " AND YEAR(fecha) = " . intval($anio_filtro);
            } elseif ($mes_filtro) {
                $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
            } elseif ($anio_filtro) {
                $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
            }
            
            $where_clause = "WHERE " . implode(" AND ", $where_conditions);
            
            $sql = "SELECT SUM(monto) as total FROM egresos $where_clause";
            $result = $conn->query($sql);
            
            if ($result) {
                $row = $result->fetch_assoc();
                $total += $row['total'] ?? 0;
            }
            
            $conn->close();
        }
        
        $totales[$principal] = $total;
    }
    
    return $totales;
}

// Función para obtener totales por proyecto
function obtenerTotalesPorProyecto($databases, $mes_filtro, $anio_filtro) {
    $totales = [];
    
    foreach ($databases as $dbKey => $config) {
        $conn = conectarDB($config);
        if (!$conn) continue;
        
        $where_conditions = [];
        
        if ($mes_filtro && $anio_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro) . " AND YEAR(fecha) = " . intval($anio_filtro);
        } elseif ($mes_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
        } elseif ($anio_filtro) {
            $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
        }
        
        $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
        
        $sql = "SELECT SUM(monto) as total FROM egresos $where_clause";
        $result = $conn->query($sql);
        
        if ($result) {
            $row = $result->fetch_assoc();
            $totales[$dbKey] = [
                'nombre' => $config['name'],
                'total' => $row['total'] ?? 0
            ];
        }
        
        $conn->close();
    }
    
    return $totales;
}

function getNombreMes($numero) {
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    return $meses[$numero] ?? '';
}

// Obtener datos
$todos_egresos = obtenerTodosLosEgresos($databases, $mes_filtro, $anio_filtro, $proyecto_filtro, $categoria_principal_filtro, $categoria_filtro, $categorias_principales);
$totales_principales = obtenerTotalesPrincipales($databases, $categorias_principales, $mes_filtro, $anio_filtro, $proyecto_filtro);
$totales_proyectos = obtenerTotalesPorProyecto($databases, $mes_filtro, $anio_filtro);

// Configurar headers para descarga de Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=Reporte_Egresos_Consolidados_" . date('Y-m-d_His') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Iniciar el contenido del Excel
echo "\xEF\xBB\xBF"; // BOM para UTF-8
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        .header {
            background-color: #E74C3C;
            color: white;
            font-weight: bold;
            text-align: center;
            font-size: 14pt;
        }
        .subheader {
            background-color: #3498DB;
            color: white;
            font-weight: bold;
            text-align: center;
        }
        .total {
            background-color: #F39C12;
            font-weight: bold;
        }
        .filtros {
            background-color: #ECF0F1;
            font-weight: bold;
        }
        .numero {
            mso-number-format: "#,##0.00";
        }
    </style>
</head>
<body>

<!-- HOJA 1: INFORMACIÓN DE FILTROS Y RESUMEN -->
<table border="1">
    <tr>
        <td colspan="2" class="header">REPORTE DE EGRESOS CONSOLIDADOS</td>
    </tr>
    <tr>
        <td colspan="2" class="header">Fecha de Generación: <?php echo date('d/m/Y H:i:s'); ?></td>
    </tr>
    <tr><td colspan="2">&nbsp;</td></tr>
    
    <tr class="filtros">
        <td colspan="2">FILTROS APLICADOS</td>
    </tr>
    <tr>
        <td><b>Proyecto:</b></td>
        <td><?php echo $proyecto_filtro ? $databases[$proyecto_filtro]['name'] : 'Todos los proyectos'; ?></td>
    </tr>
    <tr>
        <td><b>Categoría Principal:</b></td>
        <td><?php echo $categoria_principal_filtro ?: 'Todas'; ?></td>
    </tr>
    <tr>
        <td><b>Subcategoría:</b></td>
        <td><?php echo $categoria_filtro ?: 'Todas'; ?></td>
    </tr>
    <tr>
        <td><b>Mes:</b></td>
        <td><?php echo $mes_filtro ? getNombreMes($mes_filtro) : 'Todos'; ?></td>
    </tr>
    <tr>
        <td><b>Año:</b></td>
        <td><?php echo $anio_filtro ?: 'Todos'; ?></td>
    </tr>
    <tr><td colspan="2">&nbsp;</td></tr>
    
    <tr class="subheader">
        <td colspan="2">RESUMEN POR CATEGORÍA PRINCIPAL</td>
    </tr>
    <tr>
        <td><b>Categoría</b></td>
        <td><b>Total</b></td>
    </tr>
    <?php 
    $total_general = 0;
    foreach($totales_principales as $categoria => $total): 
        $total_general += $total;
    ?>
    <tr>
        <td><?php echo $categoria; ?></td>
        <td class="numero"><?php echo number_format($total, 2, '.', ''); ?></td>
    </tr>
    <?php endforeach; ?>
    <tr class="total">
        <td>TOTAL GENERAL</td>
        <td class="numero"><?php echo number_format($total_general, 2, '.', ''); ?></td>
    </tr>
    
    <tr><td colspan="2">&nbsp;</td></tr>
    
    <tr class="subheader">
        <td colspan="2">RESUMEN POR PROYECTO</td>
    </tr>
    <tr>
        <td><b>Proyecto</b></td>
        <td><b>Total</b></td>
    </tr>
    <?php foreach($totales_proyectos as $proyecto): ?>
    <?php if($proyecto['total'] > 0): ?>
    <tr>
        <td><?php echo $proyecto['nombre']; ?></td>
        <td class="numero"><?php echo number_format($proyecto['total'], 2, '.', ''); ?></td>
    </tr>
    <?php endif; ?>
    <?php endforeach; ?>
</table>

<br><br>

<!-- HOJA 2: DETALLE DE TODOS LOS EGRESOS -->
<table border="1">
    <tr class="header">
        <td colspan="7">DETALLE DE EGRESOS</td>
    </tr>
    <tr class="subheader">
        <td>Fecha</td>
        <td>Proyecto</td>
        <td>Categoría</td>
        <td>Descripción</td>
        <td>Monto</td>
        <td>Mes</td>
        <td>Año</td>
    </tr>
    <?php 
    $total_detalle = 0;
    foreach($todos_egresos as $egreso): 
        $total_detalle += $egreso['monto'];
    ?>
    <tr>
        <td><?php echo date('d/m/Y', strtotime($egreso['fecha'])); ?></td>
        <td><?php echo $egreso['proyecto_nombre']; ?></td>
        <td><?php echo $egreso['categoria']; ?></td>
        <td><?php echo htmlspecialchars($egreso['descripcion'] ?: 'Sin descripción'); ?></td>
        <td class="numero"><?php echo number_format($egreso['monto'], 2, '.', ''); ?></td>
        <td><?php echo date('m', strtotime($egreso['fecha'])); ?></td>
        <td><?php echo date('Y', strtotime($egreso['fecha'])); ?></td>
    </tr>
    <?php endforeach; ?>
    <tr class="total">
        <td colspan="4">TOTAL</td>
        <td class="numero"><?php echo number_format($total_detalle, 2, '.', ''); ?></td>
        <td colspan="2"></td>
    </tr>
    <tr>
        <td colspan="7"><b>Total de registros: <?php echo count($todos_egresos); ?></b></td>
    </tr>
</table>

</body>
</html>
