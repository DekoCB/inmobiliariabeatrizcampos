<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Configuración de la base de datos
$servername = "localhost";
$username = "u188616411_selva";
$password = "Selva_club12";
$dbname = "u188616411_selva";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// ==================================================================================
// OBTENER DATOS DEL COMPROBANTE
// ==================================================================================
if (isset($_GET['id'])) {
    $comprobanteId = intval($_GET['id']);
    
    // ✅ PRIMERO: Obtener datos del comprobante y cliente
    // ✅ PRIMERO: Obtener datos del comprobante y cliente
    $sql = "SELECT 
            ce.*,
            c.nombres,
            c.apellidos,
            c.dni,
            c.telefono,
            c.direccion,
            c.manzana,
            c.lote,
            c.ruc,
            c.razon_social,
            c.direccion_fiscal,
            c.departamento_fiscal,
            c.provincia_fiscal,
            c.distrito_fiscal,
            c.ubigeo_fiscal,
            c.ciudad_fiscal,
            c.pais_fiscal,
            c.tipo_operacion_fiscal as cliente_tipo_operacion,
            c.tipo_exoneracion as cliente_tipo_exoneracion,
            c.asesor,
            p.notas,
            p.monto as monto_pago,
            p.fecha_pago,
            p.tipo_operacion_factura,
            p.tipo_operacion_boleta,
            p.tipo_exoneracion as pago_tipo_exoneracion_factura,
            p.tipo_exoneracion_boleta
        FROM comprobantes_electronicos ce
        INNER JOIN pagos p ON ce.pago_id = p.id
        INNER JOIN clientes c ON p.cliente_lote_id = c.id
        WHERE ce.id = ?
        LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $comprobanteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        die("Comprobante no encontrado");
    }
    
    $comprobante = $result->fetch_assoc();
    $stmt->close();
    
    // 🔥 DETECTAR TIPO DE COMPROBANTE
    $esFactura = ($comprobante['tipo_comprobante'] === '01');
    $tituloComprobante = $esFactura ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA';
    $nombreArchivo = $esFactura ? 'FACTURA' : 'BOLETA';
    
// ✅ DETERMINAR TIPO DE OPERACIÓN SEGÚN EL COMPROBANTE
$tipoOperacion = 'con_igv'; // Por defecto
$tipoExoneracion = '';

if ($esFactura) {
    // FACTURA: Priorizar datos del pago, luego del cliente
    if (!empty($comprobante['tipo_operacion_factura'])) {
        $tipoOperacion = $comprobante['tipo_operacion_factura'];
        $tipoExoneracion = $comprobante['pago_tipo_exoneracion_factura'] ?? '';
    } else if (!empty($comprobante['cliente_tipo_operacion'])) {
        $tipoOperacion = $comprobante['cliente_tipo_operacion'];
        $tipoExoneracion = $comprobante['cliente_tipo_exoneracion'] ?? '';
    }
} else {
    // 🔥 BOLETA: CORRECCIÓN - Leer desde la tabla pagos
    if (!empty($comprobante['tipo_operacion_boleta'])) {
        $tipoOperacion = trim($comprobante['tipo_operacion_boleta']);
        error_log("✅ BOLETA detectó: $tipoOperacion");
    }
    
    if (!empty($comprobante['tipo_exoneracion_boleta'])) {
        $tipoExoneracion = trim($comprobante['tipo_exoneracion_boleta']);
        error_log("✅ BOLETA exoneración: $tipoExoneracion");
    }
}

error_log("=== COMPROBANTE ID: $comprobanteId ===");
error_log("Tipo comprobante: " . ($esFactura ? 'FACTURA' : 'BOLETA'));
error_log("Tipo operación final: $tipoOperacion");
error_log("Tipo exoneración: $tipoExoneracion");
error_log("Monto total: {$comprobante['monto_total']}");
error_log("===============================");
   
    
    // ✅ CALCULAR TOTALES SEGÚN TIPO DE OPERACIÓN
    $valorSinIgv = 0;
    $montoIgv = 0;
    $montoExonerado = 0;
    $montoInafecto = 0;
    $montoGratuito = 0;
    $textoTipoOperacion = '';
    
    if ($tipoOperacion === 'con_igv') {
        // CON IGV (Operación Gravada)
        $valorSinIgv = round($comprobante['monto_total'] / 1.18, 2);
        $montoIgv = round($comprobante['monto_total'] - $valorSinIgv, 2);
        $textoTipoOperacion = 'OPERACIÓN GRAVADA';
        
        error_log("💰 CON IGV: Base=$valorSinIgv | IGV=$montoIgv | Total={$comprobante['monto_total']}");
        
    } elseif ($tipoOperacion === 'sin_igv') {
        // SIN IGV (Exonerado, Inafecto o Gratuito)
        $valorSinIgv = $comprobante['monto_total'];
        $montoIgv = 0;
        
        if ($tipoExoneracion === 'exonerado') {
            $montoExonerado = $comprobante['monto_total'];
            $textoTipoOperacion = 'OPERACIÓN EXONERADA';
            error_log("💰 EXONERADO: Monto=$montoExonerado");
        } elseif ($tipoExoneracion === 'inafecto') {
            $montoInafecto = $comprobante['monto_total'];
            $textoTipoOperacion = 'OPERACIÓN INAFECTA';
            error_log("💰 INAFECTO: Monto=$montoInafecto");
        } elseif ($tipoExoneracion === 'gratuito') {
            $montoGratuito = $comprobante['monto_total'];
            $textoTipoOperacion = 'TRANSFERENCIA GRATUITA';
            error_log("💰 GRATUITO: Monto=$montoGratuito");
        } else {
            // Por defecto, considerar como exonerado
            $montoExonerado = $comprobante['monto_total'];
            $textoTipoOperacion = 'OPERACIÓN EXONERADA';
            error_log("💰 EXONERADO (por defecto): Monto=$montoExonerado");
        }
        
    } elseif ($tipoOperacion === 'exportacion') {
        // EXPORTACIÓN (Sin IGV)
        $valorSinIgv = $comprobante['monto_total'];
        $montoIgv = 0;
        $textoTipoOperacion = 'EXPORTACIÓN';
        error_log("💰 EXPORTACIÓN: Monto=$valorSinIgv");
    }
    
    // Convertir a letras
    $formatter = new NumberFormatter('es', NumberFormatter::SPELLOUT);
    $entero = floor($comprobante['monto_total']);
    $decimales = round(($comprobante['monto_total'] - $entero) * 100);
    $letras = strtoupper($formatter->format($entero)) . ' CON ' . str_pad($decimales, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    
    // Si se solicita descarga
    if (isset($_GET['descargar'])) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '_' . $comprobante['serie_comprobante'] . '_' . $comprobante['numero_comprobante'] . '.pdf"');
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $tituloComprobante; ?> <?php echo $comprobante['serie_comprobante'] . '-' . $comprobante['numero_comprobante']; ?></title>
   <style>
        /* ========================================
           VARIABLES CSS
           ======================================== */
        :root {
            --color-primary: #0033cc;
            --color-danger: #dc0000;
            --color-success: #28a745;
            --color-secondary: #6c757d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            background: #ffffff;
            padding: 20mm;
        }
        
        .boleta-container {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
            border: 2px solid #0033cc;
            padding: 10mm;
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            border-bottom: 3px solid #0033cc;
            padding-bottom: 15px;
        }
        
        .logo-section {
            flex: 0 0 120px;
        }
        
        .logo {
            width: 100px;
            height: auto;
        }
        
        .empresa-info {
            flex: 1;
            padding: 0 20px;
        }
        
        .empresa-info h1 {
            color: #0033cc;
            font-size: 20px;
            margin-bottom: 5px;
        }
        
        .empresa-info h2 {
            color: #666;
            font-size: 14px;
            font-weight: normal;
            margin-bottom: 10px;
        }
        
        .empresa-info p {
            color: #333;
            font-size: 11px;
            margin: 2px 0;
        }
        
        .comprobante-box {
            flex: 0 0 150px;
            border: 3px solid #0033cc;
            padding: 15px;
            text-align: center;
            background: #f8f9ff;
        }
        
        .comprobante-box h3 {
            color: #0033cc;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .comprobante-box .numero {
            color: #dc0000;
            font-size: 16px;
            font-weight: bold;
            margin-top: 10px;
        }
        
        /* Cliente */
        .cliente-section {
            background: #f0f5ff;
            padding: 15px;
            margin: 20px 0;
            border-left: 5px solid #0033cc;
        }
        
        .cliente-section h3 {
            color: #0033cc;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .cliente-datos {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        
        .dato-item {
            font-size: 11px;
        }
        
        .dato-item strong {
            color: #0033cc;
            display: inline-block;
            min-width: 100px;
        }
        
        /* Tabla */
        .detalle-section {
            margin: 20px 0;
        }
        
        .detalle-section h3 {
            color: #0033cc;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        
        table thead {
            background: #0033cc;
            color: white;
        }
        
        table th {
            padding: 10px;
            text-align: center;
            font-size: 11px;
            font-weight: bold;
        }
        
        table td {
            padding: 10px;
            border: 1px solid #ddd;
            text-align: center;
            font-size: 11px;
        }
        
        table tbody tr {
            background: #fafafa;
        }
        
        /* Totales */
        .totales-section {
            margin: 20px 0;
            text-align: right;
        }
        
        .totales-section table {
            margin-left: auto;
            width: 300px;
        }
        
        .totales-section td {
            padding: 8px;
            border: none;
            text-align: right;
        }
        
        .totales-section .label {
            font-weight: bold;
            color: #666;
        }
        
        .totales-section .total-final {
            background: #0033cc;
            color: white;
            font-size: 16px;
            font-weight: bold;
        }
        
        /* Monto en letras */
        .monto-letras {
            background: #f5f5f5;
            padding: 12px;
            margin: 20px 0;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        
        .monto-letras strong {
            color: #0033cc;
        }
        
        /* QR y Footer */
        .footer-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
        }
        
        .qr-section {
            flex: 0 0 120px;
        }
        
        .qr-placeholder {
            width: 120px;
            height: 120px;
            border: 2px solid #0033cc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            text-align: center;
            color: #666;
            background: #f8f9ff;
        }
        
        .info-adicional {
            flex: 1;
            padding-left: 20px;
            font-size: 10px;
            color: #666;
        }
        
        .info-adicional h4 {
            color: #0033cc;
            font-size: 12px;
            margin-bottom: 8px;
        }
        
        .info-adicional p {
            margin: 5px 0;
        }
        
        .estado-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #28a745;
            color: white;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 10px;
        }
        
        /* Botones de acción */
        .acciones {
            text-align: center;
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #0033cc;
            color: white;
        }
        
        .btn-primary:hover {
            background: #002299;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        /* Tipo de operación destacado */
        .tipo-operacion-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #dc0000;
            color: white;
            border-radius: 5px;
            font-weight: bold;
            font-size: 11px;
            margin-left: 10px;
        }

        .dato-item.destacado {
            background: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
        }

        /* Estilo para mostrar el asesor */
        .asesor-badge {
            display: inline-block;
            padding: 4px 12px;
            background: #28a745;
            color: white;
            border-radius: 15px;
            font-weight: bold;
            font-size: 10px;
            margin-left: 10px;
        }

        /* Permitir imagen QR personalizada */
        .qr-container {
            width: 120px;
            height: 120px;
            border: 2px solid #0033cc;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9ff;
            overflow: hidden;
        }

        .qr-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        /* ========================================
           RESPONSIVE DESIGN - TABLETS
           ======================================== */
        @media screen and (max-width: 768px) {
            body {
                padding: 10px;
                font-size: 11px;
            }

            .boleta-container {
                padding: 15px;
                border-width: 1px;
            }

            /* Header responsive */
            .header {
                flex-wrap: wrap;
                gap: 15px;
            }

            .logo-section {
                flex: 0 0 80px;
            }

            .logo {
                width: 80px;
            }

            .empresa-info {
                flex: 1 1 100%;
                padding: 10px 0;
                text-align: center;
            }

            .empresa-info h1 {
                font-size: 18px;
            }

            .empresa-info h2 {
                font-size: 13px;
            }

            .empresa-info p {
                font-size: 10px;
            }

            .comprobante-box {
                flex: 1 1 100%;
                max-width: 200px;
                margin: 0 auto;
            }

            .comprobante-box h3 {
                font-size: 13px;
            }

            .comprobante-box .numero {
                font-size: 15px;
            }

            /* Cliente datos en una columna */
            .cliente-datos {
                grid-template-columns: 1fr;
            }

            .dato-item {
                font-size: 10px;
            }

            .dato-item strong {
                min-width: 80px;
            }

            /* Tabla con scroll horizontal */
            .detalle-section {
                overflow-x: auto;
            }

            table {
                min-width: 500px;
            }

            table th,
            table td {
                padding: 8px 5px;
                font-size: 10px;
            }

            /* Totales */
            .totales-section table {
                width: 100%;
                max-width: 280px;
            }

            .totales-section td {
                font-size: 11px;
                padding: 6px;
            }

            .totales-section .total-final {
                font-size: 14px;
            }

            /* Footer responsive */
            .footer-section {
                flex-wrap: wrap;
                gap: 20px;
            }

            .qr-section {
                flex: 0 0 100px;
                margin: 0 auto;
            }

            .qr-container,
            .qr-placeholder {
                width: 100px;
                height: 100px;
            }

            .info-adicional {
                flex: 1 1 100%;
                padding: 0;
                text-align: center;
            }

            .info-adicional h4 {
                font-size: 11px;
            }

            .info-adicional p {
                font-size: 9px;
            }

            /* Botones responsive */
            .acciones {
                padding: 15px 10px;
            }

            .btn {
                display: block;
                width: 100%;
                margin: 5px 0;
                padding: 10px 20px;
                font-size: 13px;
            }

            .tipo-operacion-badge {
                margin-left: 0;
                margin-top: 5px;
                display: block;
                width: fit-content;
            }

            .asesor-badge {
                margin-left: 0;
                margin-top: 5px;
            }
        }
.qr-section {
    flex: 0 0 120px;
    text-align: center;
}

.qr-texto {
    color: #dc0000;
    font-size: 10px;
    font-weight: bold;
    margin-bottom: 8px;
    line-height: 1.3;
}

        /* ========================================
           RESPONSIVE DESIGN - MÓVILES
           ======================================== */
        @media screen and (max-width: 480px) {
            body {
                padding: 5px;
                font-size: 10px;
            }

            .boleta-container {
                padding: 10px;
            }

            /* Header mobile */
            .header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .logo-section {
                flex: none;
                margin-bottom: 10px;
            }

            .logo {
                width: 70px;
            }

            .empresa-info {
                padding: 0;
            }

            .empresa-info h1 {
                font-size: 16px;
            }

            .empresa-info h2 {
                font-size: 12px;
            }

            .empresa-info p {
                font-size: 9px;
            }

            .comprobante-box {
                width: 100%;
                max-width: 180px;
                padding: 10px;
            }

            .comprobante-box h3 {
                font-size: 12px;
            }

            .comprobante-box .numero {
                font-size: 14px;
            }

            /* Cliente section */
            .cliente-section {
                padding: 10px;
            }
.qr-texto {
    font-size: 8px;
    margin-bottom: 5px;
}
            .cliente-section h3 {
                font-size: 12px;
            }

            .dato-item {
                font-size: 9px;
            }

            .dato-item strong {
                display: block;
                margin-bottom: 3px;
                min-width: auto;
            }

            /* Tabla mobile */
            table {
                font-size: 9px;
            }

            table th,
            table td {
                padding: 5px 3px;
            }

            .detalle-section h3 {
                font-size: 12px;
            }

            /* Totales mobile */
            .totales-section {
                overflow-x: auto;
            }

            .totales-section table {
                min-width: 250px;
            }

            .totales-section td {
                font-size: 10px;
                padding: 5px;
            }

            .totales-section .total-final {
                font-size: 13px;
            }

            /* Monto en letras */
            .monto-letras {
                padding: 8px;
                font-size: 9px;
            }

            /* Footer mobile */
            .footer-section {
                flex-direction: column;
                align-items: center;
            }

            .qr-section {
                order: 1;
                margin-bottom: 15px;
            }

            .qr-container,
            .qr-placeholder {
                width: 90px;
                height: 90px;
            }

            .info-adicional {
                order: 2;
                font-size: 8px;
            }

            .info-adicional h4 {
                font-size: 10px;
            }

            .info-adicional p {
                font-size: 8px;
                line-height: 1.3;
            }

            /* Badges mobile */
            .estado-badge {
                font-size: 9px;
                padding: 4px 10px;
            }

            .tipo-operacion-badge {
                font-size: 9px;
                padding: 4px 10px;
            }

            .asesor-badge {
                font-size: 8px;
                padding: 3px 8px;
            }

            /* Botones mobile */
            .acciones {
                padding: 10px 5px;
            }

            .btn {
                padding: 10px 15px;
                font-size: 12px;
                margin: 5px 0;
            }
        }

        /* ========================================
           PRINT STYLES
           ======================================== */
        @media print {
            body {
                padding: 0;
                background: white;
            }
            
            .boleta-container {
                border: 2px solid #0033cc;
                box-shadow: none;
                page-break-after: always;
                max-width: 100%;
            }
            
            .no-print {
                display: none !important;
            }

            /* Forzar colores en impresión */
            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .header {
                page-break-inside: avoid;
            }

            .cliente-section {
                page-break-inside: avoid;
            }

            table {
                page-break-inside: avoid;
            }

            .footer-section {
                page-break-inside: avoid;
            }
        }

        /* ========================================
           LANDSCAPE MODE (Horizontal)
           ======================================== */
        @media screen and (max-width: 768px) and (orientation: landscape) {
            .cliente-datos {
                grid-template-columns: 1fr 1fr;
            }

            .footer-section {
                flex-direction: row;
            }

            .info-adicional {
                text-align: left;
            }
            .qr-section {
    flex: 0 0 100px;
    margin: 0 auto;
    text-align: center;
}

.qr-texto {
    font-size: 9px;
}
        }
</style>
</head>
<body>
    <div class="boleta-container">
        <!-- Header -->
        <div class="header">
            <div class="logo-section">
                <?php if (file_exists(__DIR__ . '/LOGO-LEON.png')): ?>
                    <img src="LOGO-LEON.png" alt="Logo" class="logo">
                <?php endif; ?>
            </div>
            
            <div class="empresa-info">
                <h1>LEONGRUP S.A.C.</h1>
                <h2>LEON INMOBILIARIA</h2>
                <p><strong>RUC:</strong> 20612278611</p>
                <p>BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01</p>
                <p>SICAYA - HUANCAYO - JUNIN</p>
                <p>Cel: 967465566 - 908842976</p>
            </div>
            
            <div class="comprobante-box">
                <h3><?php echo strtoupper($tituloComprobante); ?></h3>
                <div class="numero"><?php echo $comprobante['serie_comprobante'] . '-' . $comprobante['numero_comprobante']; ?></div>
            </div>
        </div>
        
        <!-- Datos del Cliente -->
        <div class="cliente-section">
            <h3>DATOS DEL CLIENTE</h3>
            <div class="cliente-datos">
                <?php if ($esFactura): ?>
                    <!-- DATOS PARA FACTURA -->
                    <div class="dato-item">
                        <strong>RUC:</strong>
                        <?php echo $comprobante['ruc'] ?: $comprobante['dni']; ?>
                    </div>
                    <div class="dato-item">
                        <strong>Razón Social:</strong>
                        <?php echo strtoupper($comprobante['razon_social'] ?: ($comprobante['nombres'] . ' ' . $comprobante['apellidos'])); ?>
                    </div>
                    <div class="dato-item">
                        <strong>Dirección Fiscal:</strong>
                        <?php echo strtoupper($comprobante['direccion_fiscal'] ?: $comprobante['direccion'] ?: 'NO ESPECIFICADO'); ?>
                    </div>
                    <div class="dato-item">
                        <strong>Ubigeo:</strong>
                        <?php echo $comprobante['ubigeo_fiscal'] ?: 'NO ESPECIFICADO'; ?>
                    </div>
                    <div class="dato-item">
                        <strong>Departamento:</strong>
                        <?php echo strtoupper($comprobante['departamento_fiscal'] ?: 'JUNIN'); ?>
                    </div>
                    <div class="dato-item">
                        <strong>Provincia:</strong>
                        <?php echo strtoupper($comprobante['provincia_fiscal'] ?: 'HUANCAYO'); ?>
                    </div>
                    <div class="dato-item">
                        <strong>Distrito:</strong>
                        <?php echo strtoupper($comprobante['distrito_fiscal'] ?: 'SICAYA'); ?>
                    </div>
                    <?php if (!empty($comprobante['ciudad_fiscal'])): ?>
                    <div class="dato-item">
                        <strong>Ciudad:</strong>
                        <?php echo strtoupper($comprobante['ciudad_fiscal']); ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- DATOS PARA BOLETA -->
                    <div class="dato-item">
                        <strong>Señor(es):</strong>
                        <?php echo strtoupper($comprobante['nombres'] . ' ' . $comprobante['apellidos']); ?>
                    </div>
                    <div class="dato-item">
                        <strong>DNI:</strong>
                        <?php echo $comprobante['dni']; ?>
                    </div>
                    <div class="dato-item">
                        <strong>Dirección:</strong>
                        <?php echo strtoupper($comprobante['direccion'] ?? 'NO ESPECIFICADO'); ?>
                    </div>
                <?php endif; ?>
                
                <div class="dato-item">
                    <strong>Fecha Emisión:</strong>
                    <?php echo date('d/m/Y', strtotime($comprobante['fecha_emision'])); ?>
                </div>
                <!-- ✅ NUEVO: Mostrar asesor -->
<?php if (!empty($comprobante['asesor'])): ?>
<div class="dato-item">
    <strong>Asesor:</strong>
    <?php echo strtoupper($comprobante['asesor']); ?>
    <span class="asesor-badge">👤 RESPONSABLE</span>
</div>
<?php endif; ?>
                
                <?php if (!empty($textoTipoOperacion)): ?>
                <div class="dato-item" style="grid-column: 1 / -1;">
                    <strong>Tipo de Operación:</strong>
                    <span style="color: #dc0000; font-weight: bold;"><?php echo $textoTipoOperacion; ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Detalle del Servicio -->
        <div class="detalle-section">
            <h3>DETALLE DEL SERVICIO</h3>
            <table>
                <thead>
                    <tr>
                        <th>CANT.</th>
                        <th>CÓDIGO</th>
                        <th>DESCRIPCIÓN</th>
                        <th>P. UNIT.</th>
                        <th>TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>SRV001</td>
                        <td>CUOTA MENSUAL - LOTE <?php echo strtoupper($comprobante['manzana'] . '-' . $comprobante['lote']); ?></td>
                        <td>S/ <?php echo number_format($valorSinIgv, 2); ?></td>
                        <td>S/ <?php echo number_format($valorSinIgv, 2); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Totales -->
        <div class="totales-section">
            <table>
                <?php if ($tipoOperacion === 'con_igv'): ?>
                    <!-- CON IGV -->
                    <tr>
                        <td class="label">OP. GRAVADA:</td>
                        <td>S/ <?php echo number_format($valorSinIgv, 2); ?></td>
                    </tr>
                    <tr>
                        <td class="label">IGV (18%):</td>
                        <td>S/ <?php echo number_format($montoIgv, 2); ?></td>
                    </tr>
                <?php elseif ($montoExonerado > 0): ?>
                    <!-- EXONERADO -->
                    <tr>
                        <td class="label">OP. EXONERADA:</td>
                        <td>S/ <?php echo number_format($montoExonerado, 2); ?></td>
                    </tr>
                    <tr>
                        <td class="label">IGV (18%):</td>
                        <td>S/ 0.00</td>
                    </tr>
                <?php elseif ($montoInafecto > 0): ?>
                    <!-- INAFECTO -->
                    <tr>
                        <td class="label">OP. INAFECTA:</td>
                        <td>S/ <?php echo number_format($montoInafecto, 2); ?></td>
                    </tr>
                    <tr>
                        <td class="label">IGV (18%):</td>
                        <td>S/ 0.00</td>
                    </tr>
                <?php elseif ($montoGratuito > 0): ?>
                    <!-- GRATUITO -->
                    <tr>
                        <td class="label">TRANSFERENCIA GRATUITA:</td>
                        <td>S/ <?php echo number_format($montoGratuito, 2); ?></td>
                    </tr>
                    <tr>
                        <td class="label">IGV (18%):</td>
                        <td>S/ 0.00</td>
                    </tr>
                <?php else: ?>
                    <!-- EXPORTACIÓN U OTRO -->
                    <tr>
                        <td class="label">SUBTOTAL:</td>
                        <td>S/ <?php echo number_format($valorSinIgv, 2); ?></td>
                    </tr>
                    <tr>
                        <td class="label">IGV (18%):</td>
                        <td>S/ 0.00</td>
                    </tr>
                <?php endif; ?>
                
                <tr class="total-final">
                    <td>IMPORTE TOTAL:</td>
                    <td>S/ <?php echo number_format($comprobante['monto_total'], 2); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Monto en Letras -->
        <div class="monto-letras">
            <strong>SON:</strong> <?php echo $letras; ?>
        </div>
        
        <!-- Footer con QR e Información -->
        <div class="footer-section">
          <div class="qr-section">
    <p class="qr-texto">Para conocer los Términos y Condiciones de la empresa, escanee el siguiente código QR.</p>
    <div class="qr-container">
        <?php 
        $rutaQR = __DIR__ . '/qr-reserva.png';
        if (file_exists($rutaQR)): 
        ?>
            <img src="qr-reserva.png" alt="Código QR">
        <?php else: ?>
            <div class="qr-placeholder">
                [CÓDIGO QR]<br>
                <small>SUNAT</small><br>
                <small style="color: #999; font-size: 8px;">Sube: qr-reserva.png</small>
            </div>
        <?php endif; ?>
    </div>
</div>
            
           <div class="info-adicional">
    <h4>REPRESENTACIÓN IMPRESA DE LA <?php echo strtoupper($esFactura ? 'FACTURA' : 'BOLETA'); ?> ELECTRÓNICA</h4>
    <p>Autorizado mediante Resolución de Superintendencia N° 097-2012/SUNAT</p>
    <p>Consulte su comprobante en: www.sunat.gob.pe</p>
    <?php if (!empty($comprobante['hash_cpe'])): ?>
        <p><strong>Hash:</strong> <?php echo substr($comprobante['hash_cpe'], 0, 40); ?>...</p>
    <?php endif; ?>
    
    <!-- ✅ NUEVO: Cláusulas y Derechos -->
    <p style="margin-top: 10px; font-size: 9px; color: #666; line-height: 1.4;">
        <strong>CLÁUSULAS IMPORTANTES:</strong><br>
        • El cliente acepta los términos y condiciones establecidos en el contrato de compraventa y/o plazos.<br>
        • Los pagos realizados son no reembolsables una vez iniciado el proceso de escrituración.<br>
        • El comprobante es válido para fines contables y tributarios.<br>
        • Conserve este documento como respaldo de su transacción.
    </p>
    
    <p style="font-size: 9px; color: #666; line-height: 1.4;">
        <strong>DERECHOS DEL CONSUMIDOR:</strong><br>
        • Derecho a recibir información clara y oportuna sobre su compra.<br>
        • Derecho a reclamar por defectos o vicios ocultos según Ley N° 29571.<br>
        • Para consultas o reclamos, contactar a: administracion@leongrup.com
    </p>
    
    <p>
        <span class="estado-badge">
            Estado SUNAT: <?php echo strtoupper($comprobante['estado_sunat'] ?: 'PROCESADO'); ?>
        </span>
    </p>
    <p style="margin-top: 15px; font-size: 9px; color: #999;">
        Sistema de Cobranza León Inmobiliaria - Generado: <?php echo date('d/m/Y H:i:s'); ?>
    </p>
</div>
        </div>
    </div>
    
<!-- Botones de Acción (No se imprimen) -->
    <div class="acciones no-print">
        <button onclick="window.print()" class="btn btn-primary">
            🖨️ Imprimir / Guardar PDF
        </button>
        
        <?php
        // ✅ Generar link de la boleta
        $urlBoleta = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['SCRIPT_NAME'] . "?id=" . $comprobanteId;
        
        $nombreCliente = strtoupper($comprobante['nombres'] . ' ' . $comprobante['apellidos']);
        $numeroComprobante = $comprobante['serie_comprobante'] . '-' . $comprobante['numero_comprobante'];
        $montoTotal = number_format($comprobante['monto_total'], 2);
        
        // Mensaje para WhatsApp
        $mensaje = "🧾 *" . ($esFactura ? "FACTURA" : "BOLETA") . " ELECTRÓNICA*%0A%0A";
        $mensaje .= "📋 Número: *{$numeroComprobante}*%0A";
        $mensaje .= "👤 Cliente: {$nombreCliente}%0A";
        $mensaje .= "💰 Monto: S/ {$montoTotal}%0A%0A";
        $mensaje .= "🔗 Ver comprobante:%0A{$urlBoleta}%0A%0A";
        $mensaje .= "_León Inmobiliaria - LEONGRUP S.A.C._";
        
        // ✅ OBTENER TELÉFONO DEL CLIENTE
        $telefonoCliente = '';
        if (!empty($comprobante['telefono'])) {
            // Limpiar el teléfono (quitar espacios, guiones, etc.)
            $telefonoCliente = preg_replace('/[^0-9]/', '', $comprobante['telefono']);
            
            // Si el teléfono no empieza con 51, agregarlo (código de Perú)
            if (strlen($telefonoCliente) == 9 && !str_starts_with($telefonoCliente, '51')) {
                $telefonoCliente = '51' . $telefonoCliente;
            }
        }
        
        // Generar link de WhatsApp
        if (!empty($telefonoCliente)) {
            $whatsappLink = "https://wa.me/{$telefonoCliente}?text=" . $mensaje;
        } else {
            // Si no hay teléfono, abrir WhatsApp sin número específico
            $whatsappLink = "https://wa.me/?text=" . $mensaje;
        }
        ?>
        
        <a href="<?php echo $whatsappLink; ?>" target="_blank" class="btn btn-success">
            <i class="bi bi-whatsapp"></i> 📱 Enviar por WhatsApp
        </a>
        
        <a href="selvacobranza.php" class="btn btn-secondary">
            ← Volver a Cobranza
        </a>
        
        <a href="boletacobranzaselva.php" class="btn btn-info">
            📄 Ver Todos los Comprobantes
        </a>
    </div>
</body>
</html>
<?php
    $conn->close();
    exit;
}

// ==================================================================================
// LISTA DE COMPROBANTES (Si no hay ID específico)
// ==================================================================================
$sqlBoletas = "SELECT 
                    ce.*,
                    c.nombres,
                    c.apellidos,
                    c.dni,
                    p.fecha_pago
               FROM comprobantes_electronicos ce
               INNER JOIN pagos p ON ce.pago_id = p.id
               INNER JOIN clientes c ON p.cliente_lote_id = c.id
               ORDER BY ce.fecha_registro DESC";

$resultBoletas = $conn->query($sqlBoletas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobantes Electrónicos - León Inmobiliaria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-5">
        <h1 class="text-center mb-4"><i class="bi bi-receipt"></i> Comprobantes Electrónicos Generados</h1>
        <div class="text-end mb-3">
            <a href="selvacobranza.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Volver a Cobranza
            </a>
        </div>
        
        <?php if ($resultBoletas && $resultBoletas->num_rows > 0): ?>
        <table class="table table-hover table-striped">
            <thead class="table-primary">
                <tr>
                    <th>Tipo</th>
                    <th>Serie-Número</th>
                    <th>Fecha Emisión</th>
                    <th>Cliente</th>
                    <th>DNI/RUC</th>
                    <th>Monto</th>
                    <th>Estado SUNAT</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while($boleta = $resultBoletas->fetch_assoc()): 
                    $esFact = ($boleta['tipo_comprobante'] === '01');
                    $tipoTexto = $esFact ? 'Factura' : 'Boleta';
                    $colorBadge = $esFact ? 'primary' : 'info';
                ?>
                <tr>
                    <td>
                        <span class="badge bg-<?php echo $colorBadge; ?>">
                            <i class="bi bi-<?php echo $esFact ? 'file-earmark-text' : 'receipt'; ?>"></i>
                            <?php echo $tipoTexto; ?>
                        </span>
                    </td>
                    <td><strong><?php echo $boleta['serie_comprobante'] . '-' . $boleta['numero_comprobante']; ?></strong></td>
                    <td><?php echo date('d/m/Y', strtotime($boleta['fecha_emision'])); ?></td>
                    <td><?php echo strtoupper($boleta['nombres'] . ' ' . $boleta['apellidos']); ?></td>
                    <td><?php echo $boleta['cliente_dni']; ?></td>
                    <td><strong>S/ <?php echo number_format($boleta['monto_total'], 2); ?></strong></td>
                    <td>
                        <span class="badge <?php echo ($boleta['estado_sunat'] == 'ACEPTADO') ? 'bg-success' : 'bg-warning'; ?>">
                            <?php echo strtoupper($boleta['estado_sunat'] ?: 'PROCESADO'); ?>
                        </span>
                    </td>
                    <td>
                        <a href="boletacobranzaselva.php?id=<?php echo $boleta['id']; ?>" 
                           class="btn btn-sm btn-primary" target="_blank">
                            <i class="bi bi-eye"></i> Ver
                        </a>
                        <a href="boletacobranzaselva.php?id=<?php echo $boleta['id']; ?>&descargar=1" 
                           class="btn btn-sm btn-success">
                            <i class="bi bi-download"></i> PDF
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="bi bi-info-circle"></i> No hay comprobantes generados aún.
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>