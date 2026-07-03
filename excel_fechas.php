<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Configuración de proyectos y bases de datos
$proyectos_config = [
    'pedregal' => [
        'nombre' => 'Proyecto Pedregal',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal'
    ],
    'apata1' => [
        'nombre' => 'Proyecto Apata 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1'
    ],
    'apata2' => [
        'nombre' => 'Proyecto Apata 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2'
    ],
    'guindales' => [
        'nombre' => 'Proyecto Guindales',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema'
    ],
    'orcotuna' => [
        'nombre' => 'Proyecto Orcotuna',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna'
    ],
    'pilcomayo' => [
        'nombre' => 'Proyecto Pilcomayo',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo'
    ],
    'sicaya' => [
        'nombre' => 'Proyecto Sicaya',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya'
    ],
    'prueba' => [
        'nombre' => 'Oficina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'bd' => 'u188616411_prueba'
    ],
    'lacodiciada' => [
        'nombre' => 'La Codiciada',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'bd' => 'u188616411_selva'
    ],
    'lahacienda2' => [
        'nombre' => 'La Hacienda',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ],
    'lahacienda1' => [
        'nombre' => 'La Hacienda 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_haci1',
        'password' => 'H4c1leon',
        'bd' => 'u188616411_haci1'
    ],
    'laestancia' => [
        'nombre' => 'La Estancia',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'bd' => 'u188616411_estancia'
    ],
    'pianto' => [
        'nombre' => 'Pianto',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pianto',
        'password' => 'pIant510',
        'bd' => 'u188616411_pianto'
    ],
    'suiza1' => [
        'nombre' => 'Suiza 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza1',
        'password' => 'Su1za1_53',
        'bd' => 'u188616411_suiza1'
    ],
    'suiza2' => [
        'nombre' => 'Suiza 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza2',
        'password' => 'Su1za2_53',
        'bd' => 'u188616411_suiza2'
    ],
    'villaalfaro' => [
        'nombre' => 'Villa Alfaro',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa'
    ]
];

// Variables de filtros
$proyecto_actual = isset($_GET['proyecto']) ? $_GET['proyecto'] : 'todos';
$asesor_filtro = isset($_GET['asesor']) ? $_GET['asesor'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : date('Y-m-d', strtotime('+30 days'));

// Función para conectar a la base de datos del proyecto seleccionado
function conectarProyecto($proyecto_key, $proyectos_config) {
    if (!isset($proyectos_config[$proyecto_key])) {
        return null;
    }
    
    $config = $proyectos_config[$proyecto_key];
    
    try {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if ($conn->connect_error) {
            throw new Exception("Error de conexión: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8");
        return $conn;
        
    } catch (Exception $e) {
        return null;
    }
}

// Función para obtener clientes con próximos vencimientos
function obtenerProximosVencimientos($proyectos_config, $proyecto_key, $asesor_filtro, $fecha_desde, $fecha_hasta) {
    $clientes = [];
    
    if ($proyecto_key === 'todos') {
        foreach ($proyectos_config as $key => $config) {
            $conn = conectarProyecto($key, $proyectos_config);
            if ($conn) {
                $clientes_proyecto = obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $config['nombre']);
                $clientes = array_merge($clientes, $clientes_proyecto);
                $conn->close();
            }
        }
    } else {
        $conn = conectarProyecto($proyecto_key, $proyectos_config);
        if ($conn) {
            $clientes = obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $proyectos_config[$proyecto_key]['nombre']);
            $conn->close();
        }
    }
    
    usort($clientes, function($a, $b) {
        $fecha_a = $a['proxima_fecha'] ? strtotime($a['proxima_fecha']) : 0;
        $fecha_b = $b['proxima_fecha'] ? strtotime($b['proxima_fecha']) : 0;
        return $fecha_a - $fecha_b;
    });
    
    return $clientes;
}

function obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $nombre_proyecto) {
    $clientes = [];
    
    if (!$conn) return $clientes;
    
    $sql = "SELECT 
                c.id,
                c.nombres,
                c.apellidos,
                c.dni,
                c.manzana,
                c.lote,
                c.telefono,
                c.asesor,
                c.precio_lote,
                c.total_pagado,
                c.cuota_mensual,
                c.estado,
                p.fecha_final as proxima_fecha,
                p.monto as ultimo_monto,
                p.fecha_pago as ultimo_pago,
                DATEDIFF(p.fecha_final, CURDATE()) as dias_restantes
            FROM clientes c
            LEFT JOIN (
                SELECT cliente_lote_id, fecha_final, monto, fecha_pago,
                       ROW_NUMBER() OVER (PARTITION BY cliente_lote_id ORDER BY fecha_pago DESC) as rn
                FROM pagos 
                WHERE fecha_final BETWEEN ? AND ?
            ) p ON c.id = p.cliente_lote_id AND p.rn = 1
            WHERE c.estado IN ('financiamiento', 'reservado')";
    
    $params = [$fecha_desde, $fecha_hasta];
    $types = "ss";
    
    if (!empty($asesor_filtro)) {
        $sql .= " AND c.asesor = ?";
        $params[] = $asesor_filtro;
        $types .= "s";
    }
    
    $sql .= " ORDER BY p.fecha_final ASC, c.asesor ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['proyecto'] = $nombre_proyecto;
            $clientes[] = $row;
        }
        
        $stmt->close();
    }
    
    return $clientes;
}

// Función para obtener pagos vencidos
function obtenerPagosVencidos($proyectos_config, $proyecto_key, $asesor_filtro) {
    $vencidos = [];
    
    if ($proyecto_key === 'todos') {
        foreach ($proyectos_config as $key => $config) {
            $conn = conectarProyecto($key, $proyectos_config);
            if ($conn) {
                $vencidos_proyecto = obtenerVencidosProyecto($conn, $asesor_filtro, $config['nombre']);
                $vencidos = array_merge($vencidos, $vencidos_proyecto);
                $conn->close();
            }
        }
    } else {
        $conn = conectarProyecto($proyecto_key, $proyectos_config);
        if ($conn) {
            $vencidos = obtenerVencidosProyecto($conn, $asesor_filtro, $proyectos_config[$proyecto_key]['nombre']);
            $conn->close();
        }
    }
    
    usort($vencidos, function($a, $b) {
        $fecha_a = $a['fecha_vencida'] ? strtotime($a['fecha_vencida']) : 0;
        $fecha_b = $b['fecha_vencida'] ? strtotime($b['fecha_vencida']) : 0;
        return $fecha_a - $fecha_b;
    });
    
    return $vencidos;
}

function obtenerVencidosProyecto($conn, $asesor_filtro, $nombre_proyecto) {
    $vencidos = [];
    
    if (!$conn) return $vencidos;
    
    $sql = "SELECT 
                c.id,
                c.nombres,
                c.apellidos,
                c.dni,
                c.manzana,
                c.lote,
                c.telefono,
                c.asesor,
                c.precio_lote,
                c.total_pagado,
                c.cuota_mensual,
                p.fecha_final as fecha_vencida,
                p.monto as monto_vencido,
                DATEDIFF(CURDATE(), p.fecha_final) as dias_vencido
            FROM clientes c
            LEFT JOIN (
                SELECT cliente_lote_id, fecha_final, monto,
                       ROW_NUMBER() OVER (PARTITION BY cliente_lote_id ORDER BY fecha_pago DESC) as rn
                FROM pagos 
                WHERE fecha_final < CURDATE()
            ) p ON c.id = p.cliente_lote_id AND p.rn = 1
            WHERE c.estado IN ('financiamiento', 'reservado')
            AND p.fecha_final IS NOT NULL";
    
    if (!empty($asesor_filtro)) {
        $sql .= " AND c.asesor = ?";
    }
    
    $sql .= " ORDER BY p.fecha_final ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if (!empty($asesor_filtro)) {
            $stmt->bind_param("s", $asesor_filtro);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['proyecto'] = $nombre_proyecto;
            $vencidos[] = $row;
        }
        
        $stmt->close();
    }
    
    return $vencidos;
}

// Obtener datos
$proximosVencimientos = obtenerProximosVencimientos($proyectos_config, $proyecto_actual, $asesor_filtro, $fecha_desde, $fecha_hasta);
$pagosVencidos = obtenerPagosVencidos($proyectos_config, $proyecto_actual, $asesor_filtro);

// Configurar headers para Excel
$nombre_proyecto = $proyecto_actual == 'todos' ? 'Todos_los_Proyectos' : $proyectos_config[$proyecto_actual]['nombre'];
$nombre_proyecto = str_replace(' ', '_', $nombre_proyecto);
$filename = "Control_Fechas_Pago_" . $nombre_proyecto . "_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // BOM para UTF-8
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid black;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4472C4;
            color: white;
            font-weight: bold;
        }
        .header-section {
            background-color: #E7E6E6;
            font-weight: bold;
            font-size: 14pt;
        }
        .vencido {
            background-color: #FFC7CE;
            color: #9C0006;
        }
        .proximo {
            background-color: #FFEB9C;
            color: #9C5700;
        }
        .normal {
            background-color: #C6EFCE;
            color: #006100;
        }
    </style>
</head>
<body>
    <h1>Control de Fechas de Pago por Asesor</h1>
    <p><strong>Proyecto:</strong> <?php echo $proyecto_actual == 'todos' ? 'Todos los Proyectos' : htmlspecialchars($proyectos_config[$proyecto_actual]['nombre']); ?></p>
    <p><strong>Asesor:</strong> <?php echo !empty($asesor_filtro) ? htmlspecialchars($asesor_filtro) : 'Todos'; ?></p>
    <p><strong>Período:</strong> <?php echo date('d/m/Y', strtotime($fecha_desde)) . ' - ' . date('d/m/Y', strtotime($fecha_hasta)); ?></p>
    <p><strong>Fecha de generación:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
    
    <br>
    
    <!-- RESUMEN -->
    <table>
        <tr>
            <th colspan="3" class="header-section">RESUMEN</th>
        </tr>
        <tr>
            <th>Concepto</th>
            <th>Cantidad</th>
            <th>Estado</th>
        </tr>
        <tr class="vencido">
            <td>Pagos Vencidos</td>
            <td><?php echo count($pagosVencidos); ?></td>
            <td>URGENTE</td>
        </tr>
        <tr class="proximo">
            <td>Próximos Vencimientos</td>
            <td><?php echo count($proximosVencimientos); ?></td>
            <td>PENDIENTE</td>
        </tr>
        <tr class="normal">
            <td>Total de Registros</td>
            <td><?php echo count($pagosVencidos) + count($proximosVencimientos); ?></td>
            <td>-</td>
        </tr>
    </table>
    
    <br><br>
    
    <!-- PAGOS VENCIDOS -->
    <table>
        <tr>
            <th colspan="11" class="header-section">PAGOS VENCIDOS (<?php echo count($pagosVencidos); ?>)</th>
        </tr>
        <tr>
            <th>Proyecto</th>
            <th>Cliente</th>
            <th>DNI</th>
            <th>Manzana</th>
            <th>Lote</th>
            <th>Asesor</th>
            <th>Fecha Vencida</th>
            <th>Días Vencido</th>
            <th>Monto Vencido</th>
            <th>Cuota Mensual</th>
            <th>Teléfono</th>
        </tr>
        <?php if (count($pagosVencidos) > 0): ?>
            <?php foreach ($pagosVencidos as $cliente): ?>
                <tr class="vencido">
                    <td><?php echo htmlspecialchars($cliente['proyecto']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['dni']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['manzana']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['lote']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['asesor']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($cliente['fecha_vencida'])); ?></td>
                    <td><?php echo $cliente['dias_vencido']; ?></td>
                    <td>S/. <?php echo number_format($cliente['monto_vencido'], 2); ?></td>
                    <td>S/. <?php echo number_format($cliente['cuota_mensual'] ?: 0, 2); ?></td>
                    <td><?php echo htmlspecialchars($cliente['telefono'] ?: 'Sin teléfono'); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="11" style="text-align: center;">No hay pagos vencidos</td>
            </tr>
        <?php endif; ?>
    </table>
    
    <br><br>
    
    <!-- PRÓXIMOS VENCIMIENTOS -->
    <table>
        <tr>
            <th colspan="12" class="header-section">PRÓXIMOS VENCIMIENTOS (<?php echo count($proximosVencimientos); ?>)</th>
        </tr>
        <tr>
            <th>Proyecto</th>
            <th>Cliente</th>
            <th>DNI</th>
            <th>Manzana</th>
            <th>Lote</th>
            <th>Asesor</th>
            <th>Próximo Pago</th>
            <th>Días Restantes</th>
            <th>Estado</th>
            <th>Cuota Mensual</th>
            <th>Total Pagado</th>
            <th>Teléfono</th>
        </tr>
        <?php if (count($proximosVencimientos) > 0): ?>
            <?php foreach ($proximosVencimientos as $cliente): ?>
                <?php
                $dias = $cliente['dias_restantes'];
                $clase_estado = '';
                $texto_estado = '';
                
                if ($dias < 0) {
                    $clase_estado = 'vencido';
                    $texto_estado = abs($dias) . ' días vencido';
                } elseif ($dias <= 7) {
                    $clase_estado = 'proximo';
                    $texto_estado = $dias . ' días';
                } else {
                    $clase_estado = 'normal';
                    $texto_estado = $dias . ' días';
                }
                ?>
                <tr class="<?php echo $clase_estado; ?>">
                    <td><?php echo htmlspecialchars($cliente['proyecto']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['dni']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['manzana']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['lote']); ?></td>
                    <td><?php echo htmlspecialchars($cliente['asesor']); ?></td>
                    <td><?php echo $cliente['proxima_fecha'] ? date('d/m/Y', strtotime($cliente['proxima_fecha'])) : 'Sin fecha'; ?></td>
                    <td><?php echo $dias !== null ? $dias : '-'; ?></td>
                    <td><?php echo $texto_estado; ?></td>
                    <td>S/. <?php echo number_format($cliente['cuota_mensual'] ?: 0, 2); ?></td>
                    <td>S/. <?php echo number_format($cliente['total_pagado'] ?: 0, 2); ?></td>
                    <td><?php echo htmlspecialchars($cliente['telefono'] ?: 'Sin teléfono'); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="12" style="text-align: center;">No se encontraron próximos vencimientos en el rango seleccionado</td>
            </tr>
        <?php endif; ?>
    </table>
</body>
</html>