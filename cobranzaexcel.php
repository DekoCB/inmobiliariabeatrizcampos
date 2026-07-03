<?php
require_once 'verificar_permisos.php';

// Configuración de proyectos
$proyectos = [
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
    'lahacienda' => [
        'nombre' => 'La Hacienda',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ],
    'laestancia' => [
        'nombre' => 'La Estancia',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'bd' => 'u188616411_estancia'
    ],
    'VillaAlfaro' => [
        'nombre' => 'Villa Alfaro',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa'
    ]
];

// Configurar headers para descarga de Excel
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="Reporte_Cobranzas_Todos_Proyectos_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: max-age=0');
header('Expires: 0');
header('Pragma: public');

// Función para sanitizar datos para Excel
function sanitizarParaExcel($valor) {
    if (is_null($valor)) return '';
    if (is_numeric($valor)) return $valor;
    $valor = str_replace(['&', '<', '>', '"', "'"], ['&amp;', '&lt;', '&gt;', '&quot;', '&#39;'], $valor);
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

// Función para formatear fecha
function formatearFechaExcel($fecha) {
    if (empty($fecha) || $fecha == '0000-00-00') return '';
    $fecha_obj = DateTime::createFromFormat('Y-m-d', $fecha);
    if ($fecha_obj) {
        return $fecha_obj->format('Y-m-d') . 'T00:00:00.000';
    }
    return '';
}

// Arrays para almacenar datos consolidados
$datos_consolidados = [];
$resumen_por_proyecto = [];
$total_general = [
    'clientes' => 0,
    'recaudado' => 0,
    'esperado' => 0,
    'pendiente' => 0,
    'transacciones' => 0
];

// Recopilar datos de todos los proyectos
foreach ($proyectos as $key => $proyecto) {
    try {
        // Crear conexión
        $conn = new mysqli(
            $proyecto['servidor'],
            $proyecto['usuario'],
            $proyecto['password'],
            $proyecto['bd']
        );

        // Verificar conexión
        if ($conn->connect_error) {
            $resumen_por_proyecto[$key] = [
                'nombre' => $proyecto['nombre'],
                'error' => 'Error de conexión: ' . $conn->connect_error,
                'clientes' => 0,
                'recaudado' => 0,
                'esperado' => 0
            ];
            continue;
        }

        $conn->set_charset("utf8");

        // CONSULTA PRINCIPAL
        $sql_principal = "
            SELECT 
                c.id as cliente_id,
                c.nombres,
                c.apellidos,
                c.dni,
                c.manzana,
                c.lote,
                c.precio_lote,
                c.cuota_mensual,
                c.estado as estado_cliente,
                c.total_pagado,
                c.precio_restante,
                c.numero_cuotas,
                c.asesor,
                c.fecha_registro as fecha_registro_cliente,
                p.id as pago_id,
                p.fecha_pago,
                p.fecha_inicio,
                p.fecha_final,
                p.monto as monto_pago,
                p.estado as estado_pago,
                p.notas,
                p.fecha_registro as fecha_registro_pago,
                p.es_pago_inicial,
                p.es_reserva,
                CASE 
                    WHEN p.es_pago_inicial = 1 THEN 'Pago Inicial'
                    WHEN p.es_reserva = 1 THEN 'Reserva'
                    WHEN p.estado = 'contado' THEN 'Contado'
                    WHEN p.estado = 'financiado' THEN 'Financiamiento'
                    WHEN p.estado = 'pagado' THEN 'Cuota Regular'
                    WHEN p.estado = 'reservado' THEN 'Reserva'
                    ELSE 'Otro'
                END as tipo_pago,
                CASE 
                    WHEN c.total_pagado >= c.precio_lote THEN 'COMPLETAMENTE PAGADO'
                    WHEN c.total_pagado > 0 THEN 'PAGOS PARCIALES'
                    ELSE 'SIN PAGOS'
                END as estado_cobranza,
                CASE 
                    WHEN c.total_pagado >= c.precio_lote THEN 100
                    WHEN c.precio_lote > 0 THEN ROUND((c.total_pagado / c.precio_lote) * 100, 2)
                    ELSE 0
                END as porcentaje_pagado
            FROM clientes c
            LEFT JOIN pagos p ON c.id = p.cliente_lote_id
            ORDER BY c.apellidos ASC, c.nombres ASC, p.fecha_pago DESC
        ";

        $result = $conn->query($sql_principal);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['proyecto'] = $proyecto['nombre'];
                $row['proyecto_key'] = $key;
                $datos_consolidados[] = $row;
            }
        }

        // RESUMEN DEL PROYECTO
        $sql_resumen = "
            SELECT 
                COUNT(DISTINCT c.id) as total_clientes,
                COALESCE(SUM(c.total_pagado), 0) as total_recaudado,
                COALESCE(SUM(c.precio_lote), 0) as total_esperado,
                COALESCE(SUM(c.precio_restante), 0) as total_pendiente,
                COUNT(CASE WHEN c.total_pagado >= c.precio_lote THEN 1 END) as clientes_pagados,
                COUNT(CASE WHEN c.total_pagado > 0 AND c.total_pagado < c.precio_lote THEN 1 END) as clientes_parciales,
                COUNT(CASE WHEN c.total_pagado = 0 OR c.total_pagado IS NULL THEN 1 END) as clientes_sin_pagos,
                COUNT(DISTINCT p.id) as total_transacciones
            FROM clientes c
            LEFT JOIN pagos p ON c.id = p.cliente_lote_id
        ";

        $resumen_result = $conn->query($sql_resumen);
        if ($resumen_result) {
            $resumen = $resumen_result->fetch_assoc();
            $resumen_por_proyecto[$key] = [
                'nombre' => $proyecto['nombre'],
                'clientes' => $resumen['total_clientes'],
                'recaudado' => $resumen['total_recaudado'],
                'esperado' => $resumen['total_esperado'],
                'pendiente' => $resumen['total_pendiente'],
                'transacciones' => $resumen['total_transacciones'],
                'pagados' => $resumen['clientes_pagados'],
                'parciales' => $resumen['clientes_parciales'],
                'sin_pagos' => $resumen['clientes_sin_pagos']
            ];

            // Acumular totales generales
            $total_general['clientes'] += $resumen['total_clientes'];
            $total_general['recaudado'] += $resumen['total_recaudado'];
            $total_general['esperado'] += $resumen['total_esperado'];
            $total_general['pendiente'] += $resumen['total_pendiente'];
            $total_general['transacciones'] += $resumen['total_transacciones'];
        }

        $conn->close();

    } catch (Exception $e) {
        $resumen_por_proyecto[$key] = [
            'nombre' => $proyecto['nombre'],
            'error' => 'Error: ' . $e->getMessage(),
            'clientes' => 0,
            'recaudado' => 0,
            'esperado' => 0
        ];
    }
}

// Crear el contenido XML del archivo Excel
$excel_content = '<?xml version="1.0" encoding="UTF-8"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">

<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
<Title>Reporte Consolidado de Todos los Proyectos</Title>
<Author>Sistema de Cobranza Multi-Proyecto</Author>
<Created>' . date('Y-m-d\TH:i:s\Z') . '</Created>
<Description>Reporte completo consolidado de todos los proyectos</Description>
</DocumentProperties>

<Styles>
    <Style ss:ID="header">
        <Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="11"/>
        <Interior ss:Color="#2F5597" ss:Pattern="Solid"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2"/>
        </Borders>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="currency">
        <NumberFormat ss:Format="&quot;S/. &quot;#,##0.00"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="percentage">
        <NumberFormat ss:Format="0.00%"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="date">
        <NumberFormat ss:Format="dd/mm/yyyy"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="data">
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="pagado_completo">
        <Interior ss:Color="#D5E8D4" ss:Pattern="Solid"/>
        <Font ss:Bold="1"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="pagado_parcial">
        <Interior ss:Color="#FFF2CC" ss:Pattern="Solid"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="sin_pagos">
        <Interior ss:Color="#F8CECC" ss:Pattern="Solid"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="titulo_hoja">
        <Font ss:Bold="1" ss:Size="14" ss:Color="#2F5597"/>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="subtitulo">
        <Font ss:Bold="1" ss:Size="12" ss:Color="#000000"/>
        <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
    </Style>
    <Style ss:ID="proyecto_header">
        <Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="10"/>
        <Interior ss:Color="#4472C4" ss:Pattern="Solid"/>
        <Borders>
            <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
            <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
        </Borders>
        <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
    </Style>
</Styles>';

// ===========================
// HOJA 1: RESUMEN CONSOLIDADO
// ===========================
$excel_content .= '
<Worksheet ss:Name="Resumen Consolidado">
<Table>';

$excel_content .= '
<Row ss:Height="30">
    <Cell ss:MergeAcross="8" ss:StyleID="titulo_hoja">
        <Data ss:Type="String">RESUMEN CONSOLIDADO - TODOS LOS PROYECTOS</Data>
    </Cell>
</Row>
<Row ss:Height="20">
    <Cell ss:MergeAcross="8" ss:StyleID="data">
        <Data ss:Type="String">Fecha de Generación: ' . date('d/m/Y H:i:s') . '</Data>
    </Cell>
</Row>
<Row></Row>';

// Totales generales
$excel_content .= '
<Row><Cell ss:StyleID="subtitulo"><Data ss:Type="String">TOTALES GENERALES</Data></Cell></Row>
<Row>
    <Cell ss:StyleID="header"><Data ss:Type="String">CONCEPTO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">VALOR</Data></Cell>
</Row>';

$porcentaje_cobranza_general = $total_general['esperado'] > 0 ? 
    ($total_general['recaudado'] / $total_general['esperado']) * 100 : 0;

$excel_content .= '
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total de Proyectos</Data></Cell>
    <Cell ss:StyleID="data"><Data ss:Type="Number">' . count($resumen_por_proyecto) . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total de Clientes (Todos los Proyectos)</Data></Cell>
    <Cell ss:StyleID="data"><Data ss:Type="Number">' . $total_general['clientes'] . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total Esperado</Data></Cell>
    <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $total_general['esperado'] . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total Recaudado</Data></Cell>
    <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $total_general['recaudado'] . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total Pendiente</Data></Cell>
    <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $total_general['pendiente'] . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Porcentaje de Cobranza General</Data></Cell>
    <Cell ss:StyleID="percentage"><Data ss:Type="Number">' . ($porcentaje_cobranza_general / 100) . '</Data></Cell>
</Row>
<Row>
    <Cell ss:StyleID="data"><Data ss:Type="String">Total de Transacciones</Data></Cell>
    <Cell ss:StyleID="data"><Data ss:Type="Number">' . $total_general['transacciones'] . '</Data></Cell>
</Row>
<Row></Row>';

// Resumen por proyecto
$excel_content .= '
<Row><Cell ss:StyleID="subtitulo"><Data ss:Type="String">RESUMEN POR PROYECTO</Data></Cell></Row>
<Row>
    <Cell ss:StyleID="header"><Data ss:Type="String">PROYECTO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">CLIENTES</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">PAGADOS</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">PARCIALES</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">SIN PAGOS</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">TOTAL ESPERADO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">TOTAL RECAUDADO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">TOTAL PENDIENTE</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">% COBRANZA</Data></Cell>
</Row>';

foreach ($resumen_por_proyecto as $resumen) {
    if (isset($resumen['error'])) {
        $excel_content .= '
        <Row>
            <Cell ss:StyleID="sin_pagos"><Data ss:Type="String">' . sanitizarParaExcel($resumen['nombre']) . '</Data></Cell>
            <Cell ss:MergeAcross="7" ss:StyleID="sin_pagos"><Data ss:Type="String">ERROR: ' . sanitizarParaExcel($resumen['error']) . '</Data></Cell>
        </Row>';
    } else {
        $porcentaje_proyecto = $resumen['esperado'] > 0 ? 
            ($resumen['recaudado'] / $resumen['esperado']) * 100 : 0;
        
        $excel_content .= '
        <Row>
            <Cell ss:StyleID="data"><Data ss:Type="String">' . sanitizarParaExcel($resumen['nombre']) . '</Data></Cell>
            <Cell ss:StyleID="data"><Data ss:Type="Number">' . $resumen['clientes'] . '</Data></Cell>
            <Cell ss:StyleID="pagado_completo"><Data ss:Type="Number">' . $resumen['pagados'] . '</Data></Cell>
            <Cell ss:StyleID="pagado_parcial"><Data ss:Type="Number">' . $resumen['parciales'] . '</Data></Cell>
            <Cell ss:StyleID="sin_pagos"><Data ss:Type="Number">' . $resumen['sin_pagos'] . '</Data></Cell>
            <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $resumen['esperado'] . '</Data></Cell>
            <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $resumen['recaudado'] . '</Data></Cell>
            <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $resumen['pendiente'] . '</Data></Cell>
            <Cell ss:StyleID="percentage"><Data ss:Type="Number">' . ($porcentaje_proyecto / 100) . '</Data></Cell>
        </Row>';
    }
}

$excel_content .= '</Table></Worksheet>';

// ===========================
// HOJA 2: DATOS COMPLETOS
// ===========================
$excel_content .= '
<Worksheet ss:Name="Datos Completos">
<Table>';

$excel_content .= '
<Row ss:Height="25">
    <Cell ss:MergeAcross="20" ss:StyleID="titulo_hoja">
        <Data ss:Type="String">DATOS COMPLETOS DE TODOS LOS PROYECTOS</Data>
    </Cell>
</Row>
<Row></Row>';

// Encabezados
$headers_completos = [
    'PROYECTO', 'NOMBRES', 'APELLIDOS', 'DNI', 'MANZANA', 'LOTE', 'PRECIO LOTE', 
    'TOTAL PAGADO', 'PRECIO RESTANTE', '% PAGADO', 'ESTADO CLIENTE', 
    'CUOTA MENSUAL', 'NUM CUOTAS', 'ASESOR', 'FECHA PAGO', 'MONTO PAGO', 
    'TIPO PAGO', 'ESTADO PAGO', 'NOTAS', 'ESTADO COBRANZA', 'FECHA REGISTRO'
];

$excel_content .= '<Row ss:Height="20">';
foreach ($headers_completos as $header) {
    $excel_content .= '<Cell ss:StyleID="header"><Data ss:Type="String">' . $header . '</Data></Cell>';
}
$excel_content .= '</Row>';

// Datos
foreach ($datos_consolidados as $row) {
    $estilo_fila = 'data';
    if ($row['estado_cobranza'] == 'COMPLETAMENTE PAGADO') {
        $estilo_fila = 'pagado_completo';
    } elseif ($row['estado_cobranza'] == 'PAGOS PARCIALES') {
        $estilo_fila = 'pagado_parcial';
    } elseif ($row['estado_cobranza'] == 'SIN PAGOS') {
        $estilo_fila = 'sin_pagos';
    }
    
    $excel_content .= '<Row>';
    
    // Proyecto
    $excel_content .= '<Cell ss:StyleID="proyecto_header"><Data ss:Type="String">' . sanitizarParaExcel($row['proyecto']) . '</Data></Cell>';
    
    // Datos del cliente
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['nombres']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['apellidos']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['dni']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['manzana']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['lote']) . '</Data></Cell>';
    
    // Montos
    $excel_content .= '<Cell ss:StyleID="currency"><Data ss:Type="Number">' . floatval($row['precio_lote']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="currency"><Data ss:Type="Number">' . floatval($row['total_pagado']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="currency"><Data ss:Type="Number">' . floatval($row['precio_restante']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="percentage"><Data ss:Type="Number">' . (floatval($row['porcentaje_pagado']) / 100) . '</Data></Cell>';
    
    // Estados y datos adicionales
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['estado_cliente']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="currency"><Data ss:Type="Number">' . floatval($row['cuota_mensual']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="Number">' . intval($row['numero_cuotas']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['asesor']) . '</Data></Cell>';
    
    // Datos del pago
    if (!empty($row['fecha_pago'])) {
        $fecha_excel = formatearFechaExcel($row['fecha_pago']);
        $excel_content .= '<Cell ss:StyleID="date"><Data ss:Type="DateTime">' . $fecha_excel . '</Data></Cell>';
        $excel_content .= '<Cell ss:StyleID="currency"><Data ss:Type="Number">' . floatval($row['monto_pago']) . '</Data></Cell>';
        $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['tipo_pago']) . '</Data></Cell>';
        $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['estado_pago']) . '</Data></Cell>';
        $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['notas']) . '</Data></Cell>';
    } else {
        for ($i = 0; $i < 5; $i++) {
            $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">-</Data></Cell>';
        }
    }
    
    $excel_content .= '<Cell ss:StyleID="' . $estilo_fila . '"><Data ss:Type="String">' . sanitizarParaExcel($row['estado_cobranza']) . '</Data></Cell>';
    $excel_content .= '<Cell ss:StyleID="date"><Data ss:Type="DateTime">' . formatearFechaExcel($row['fecha_registro_cliente']) . '</Data></Cell>';
    
    $excel_content .= '</Row>';
}

$excel_content .= '</Table></Worksheet>';

// ===========================
// HOJA 3: COMPARATIVA PROYECTOS
// ===========================
$excel_content .= '
<Worksheet ss:Name="Comparativa Proyectos">
<Table>';

$excel_content .= '
<Row ss:Height="25">
    <Cell ss:MergeAcross="5" ss:StyleID="titulo_hoja">
        <Data ss:Type="String">COMPARATIVA ENTRE PROYECTOS</Data>
    </Cell>
</Row>
<Row></Row>';

$excel_content .= '
<Row>
    <Cell ss:StyleID="header"><Data ss:Type="String">PROYECTO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">CLIENTES</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">RECAUDADO</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">% DEL TOTAL</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">% COBRANZA</Data></Cell>
    <Cell ss:StyleID="header"><Data ss:Type="String">RANKING</Data></Cell>
</Row>';

// Ordenar proyectos por recaudación
uasort($resumen_por_proyecto, function($a, $b) {
    return ($b['recaudado'] ?? 0) <=> ($a['recaudado'] ?? 0);
});

$ranking = 1;
foreach ($resumen_por_proyecto as $resumen) {
    if (!isset($resumen['error'])) {
        $porcentaje_del_total = $total_general['recaudado'] > 0 ? 
            ($resumen['recaudado'] / $total_general['recaudado']) * 100 : 0;
        $porcentaje_cobranza = $resumen['esperado'] > 0 ? 
            ($resumen['recaudado'] / $resumen['esperado']) * 100 : 0;
        
        $excel_content .= '
        <Row>
            <Cell ss:StyleID="data"><Data ss:Type="String">' . sanitizarParaExcel($resumen['nombre']) . '</Data></Cell>
            <Cell ss:StyleID="data"><Data ss:Type="Number">' . $resumen['clientes'] . '</Data></Cell>
            <Cell ss:StyleID="currency"><Data ss:Type="Number">' . $resumen['recaudado'] . '</Data></Cell>
            <Cell ss:StyleID="percentage"><Data ss:Type="Number">' . ($porcentaje_del_total / 100) . '</Data></Cell>
            <Cell ss:StyleID="percentage"><Data ss:Type="Number">' . ($porcentaje_cobranza / 100) . '</Data></Cell>
            <Cell ss:StyleID="data"><Data ss:Type="Number">' . $ranking . '</Data></Cell>
        </Row>';
        
        $ranking++;
    }
}

$excel_content .= '</Table></Worksheet>';

// Cerrar el archivo Excel
$excel_content .= '</Workbook>';

// Enviar contenido
echo $excel_content;
exit;
?>