<?php
// Solo requerir sesión si NO se está accediendo con parámetros de cliente_id y pago_id
if (!isset($_GET['cliente_id']) || !isset($_GET['pago_id'])) {
    require_once 'verificar_permisos.php';
    session_start();
    
    if (!isset($_SESSION['usuario'])) {
        header("Location: loginguindales.php");
        exit();
    }
} else {
    // Permitir acceso público a la nota de venta con los parámetros
    session_start();
}

$proyectos = [
    'pedregal' => [
        'nombre' => 'PROYECTO PEDREGAL',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal',
        'color_primario' => '#8B4513',
        'color_secundario' => '#D2691E'
    ],
    'apata1' => [
        'nombre' => 'PROYECTO APATA 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1',
        'color_primario' => '#2E7D32',
        'color_secundario' => '#66BB6A'
    ],
    'apata2' => [
        'nombre' => 'PROYECTO APATA 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2',
        'color_primario' => '#1565C0',
        'color_secundario' => '#42A5F5'
    ],
    'guindales' => [
        'nombre' => 'PROYECTO GUINDALES',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema',
        'color_primario' => '#C62828',
        'color_secundario' => '#EF5350'
    ],
    'orcotuna' => [
        'nombre' => 'PROYECTO ORCOTUNA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna',
        'color_primario' => '#6A1B9A',
        'color_secundario' => '#AB47BC'
    ],
    'pilcomayo' => [
        'nombre' => 'PROYECTO PILCOMAYO',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo',
        'color_primario' => '#00838F',
        'color_secundario' => '#26C6DA'
    ],
    'sicaya' => [
        'nombre' => 'PROYECTO SICAYA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya',
        'color_primario' => '#F57C00',
        'color_secundario' => '#FFB74D'
    ],
    'prueba' => [
        'nombre' => 'OFICINA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'bd' => 'u188616411_prueba',
        'color_primario' => '#424242',
        'color_secundario' => '#757575'
    ],
    'lacodiciada' => [
        'nombre' => 'LA CODICIADA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'bd' => 'u188616411_selva',
        'color_primario' => '#4CAF50',
        'color_secundario' => '#81C784'
    ],
    'lahacienda' => [
        'nombre' => 'LA HACIENDA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda',
        'color_primario' => '#D32F2F',
        'color_secundario' => '#EF5350'
    ],
    'lahacienda1' => [
        'nombre' => 'LA HACIENDA 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_haci1',
        'password' => 'H4c1leon',
        'bd' => 'u188616411_haci1',
        'color_primario' => '#E91E63',
        'color_secundario' => '#F48FB1'
    ],
    'laestancia' => [
        'nombre' => 'LA ESTANCIA',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'bd' => 'u188616411_estancia',
        'color_primario' => '#7B1FA2',
        'color_secundario' => '#BA68C8'
    ],
    'pianto' => [
        'nombre' => 'PIANTO',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pianto',
        'password' => 'pIant510',
        'bd' => 'u188616411_pianto',
        'color_primario' => '#00897B',
        'color_secundario' => '#4DB6AC'
    ],
    'suiza1' => [
        'nombre' => 'SUIZA 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza1',
        'password' => 'Su1za1_53',
        'bd' => 'u188616411_suiza1',
        'color_primario' => '#5E35B1',
        'color_secundario' => '#9575CD'
    ],
    'suiza2' => [
        'nombre' => 'SUIZA 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza2',
        'password' => 'Su1za2_53',
        'bd' => 'u188616411_suiza2',
        'color_primario' => '#3949AB',
        'color_secundario' => '#7986CB'
    ],
    'VillaAlfaro' => [
        'nombre' => 'VILLA ALFARO',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa',
        'color_primario' => '#1976D2',
        'color_secundario' => '#64B5F6'
    ]
];

// ==================================================================================
// DETECTAR PROYECTO ACTUAL
// ==================================================================================
function detectarProyectoActual($proyectos) {
    // 1️⃣ Si viene por parámetro GET
    if (isset($_GET['proyecto']) && isset($proyectos[$_GET['proyecto']])) {
        $_SESSION['proyecto_actual'] = $_GET['proyecto'];
        return $_GET['proyecto'];
    }
    
    // 2️⃣ Detectar por URL actual (HTTP_HOST)
    if (isset($_SERVER['HTTP_HOST'])) {
        $host = strtolower($_SERVER['HTTP_HOST']);
        
        // Orden de detección: más específicos primero
        if (strpos($host, 'hacienda1') !== false) return 'lahacienda1';
        if (strpos($host, 'hacienda') !== false) return 'lahacienda';
        if (strpos($host, 'estancia') !== false) return 'laestancia';
        if (strpos($host, 'apata2') !== false) return 'apata2';
        if (strpos($host, 'apata1') !== false) return 'apata1';
        if (strpos($host, 'pedregal') !== false) return 'pedregal';
        if (strpos($host, 'guindales') !== false) return 'guindales';
        if (strpos($host, 'orcotuna') !== false) return 'orcotuna';
        if (strpos($host, 'pilcomayo') !== false) return 'pilcomayo';
        if (strpos($host, 'sicaya') !== false) return 'sicaya';
        if (strpos($host, 'selva') !== false) return 'lacodiciada';
        if (strpos($host, 'villa') !== false) return 'VillaAlfaro';
        if (strpos($host, 'pianto') !== false) return 'pianto';
        if (strpos($host, 'suiza2') !== false) return 'suiza2';
        if (strpos($host, 'suiza1') !== false) return 'suiza1';
    }
    
    // 3️⃣ Detectar por Referer
    if (isset($_SERVER['HTTP_REFERER'])) {
        $referer = strtolower($_SERVER['HTTP_REFERER']);
        
        if (strpos($referer, 'hacienda1') !== false) return 'lahacienda1';
        if (strpos($referer, 'hacienda') !== false) return 'lahacienda';
        if (strpos($referer, 'estancia') !== false) return 'laestancia';
        if (strpos($referer, 'apata2') !== false) return 'apata2';
        if (strpos($referer, 'apata1') !== false) return 'apata1';
        if (strpos($referer, 'pedregal') !== false) return 'pedregal';
        if (strpos($referer, 'guindales') !== false) return 'guindales';
        if (strpos($referer, 'orcotuna') !== false) return 'orcotuna';
        if (strpos($referer, 'pilcomayo') !== false) return 'pilcomayo';
        if (strpos($referer, 'sicaya') !== false) return 'sicaya';
        if (strpos($referer, 'selva') !== false) return 'lacodiciada';
        if (strpos($referer, 'villa') !== false) return 'VillaAlfaro';
        if (strpos($referer, 'pianto') !== false) return 'pianto';
        if (strpos($referer, 'suiza2') !== false) return 'suiza2';
        if (strpos($referer, 'suiza1') !== false) return 'suiza1';
    }
    
    // 4️⃣ Si viene por sesión
    if (isset($_SESSION['proyecto_actual']) && isset($proyectos[$_SESSION['proyecto_actual']])) {
        return $_SESSION['proyecto_actual'];
    }
    
    // Por defecto
    return 'lacodiciada';
}

$proyectoActual = detectarProyectoActual($proyectos);
$configProyecto = $proyectos[$proyectoActual];

// ==================================================================================
// CONEXIÓN A BASE DE DATOS
// ==================================================================================
$conn = new mysqli(
    $configProyecto['servidor'],
    $configProyecto['usuario'],
    $configProyecto['password'],
    $configProyecto['bd']
);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// ==================================================================================
// OBTENER DATOS DEL CLIENTE Y PAGO
// ==================================================================================
$cliente = null;
$pago = null;
$mensaje = "";
$error = "";

// Verificar que ambos parámetros estén presentes
if (!isset($_GET['cliente_id']) || !isset($_GET['pago_id'])) {
    $error = "Faltan parámetros requeridos. La URL debe incluir cliente_id y pago_id.";
} elseif (empty($_GET['cliente_id']) || empty($_GET['pago_id'])) {
    $error = "Los parámetros cliente_id y pago_id no pueden estar vacíos.";
} else {
    $cliente_id = intval($_GET['cliente_id']);
    $pago_id = intval($_GET['pago_id']);
    
    if ($cliente_id <= 0 || $pago_id <= 0) {
        $error = "Los parámetros cliente_id y pago_id deben ser números válidos.";
    } else {
        // ✅ PASO 1: Obtener datos del cliente (SIN JOIN problemático)
        $stmtCliente = $conn->prepare("
            SELECT c.*, 
                   (SELECT COALESCE(SUM(p2.monto), 0) 
                    FROM pagos p2 
                    WHERE p2.cliente_lote_id = c.id) as total_pagado
            FROM clientes c
            WHERE c.id = ?
        ");
        
        if ($stmtCliente === false) {
            $error = "Error preparando consulta de cliente: " . $conn->error;
        } else {
            $stmtCliente->bind_param("i", $cliente_id);
            $stmtCliente->execute();
            $resultCliente = $stmtCliente->get_result();
            
            if ($resultCliente->num_rows > 0) {
                $cliente = $resultCliente->fetch_assoc();
                
                // ✅ PASO 2: Obtener datos del pago específico
                $stmtPago = $conn->prepare("
                    SELECT * FROM pagos 
                    WHERE id = ? AND cliente_lote_id = ?
                ");
                
                if ($stmtPago === false) {
                    $error = "Error preparando consulta de pago: " . $conn->error;
                } else {
                    $stmtPago->bind_param("ii", $pago_id, $cliente_id);
                    $stmtPago->execute();
                    $resultPago = $stmtPago->get_result();
                    
                    if ($resultPago->num_rows > 0) {
                        $pago = $resultPago->fetch_assoc();
                        
                        // ✅ TODO CORRECTO
                        error_log("✅ Cliente y pago cargados correctamente: Cliente #$cliente_id, Pago #$pago_id");
                    } else {
                        $error = "No se encontró el pago #$pago_id para este cliente (ID #$cliente_id).";
                        error_log("❌ Pago no encontrado: Pago ID $pago_id, Cliente ID $cliente_id");
                    }
                    
                    $stmtPago->close();
                }
            } else {
                $error = "No se encontró el cliente con ID #$cliente_id en la base de datos.";
                error_log("❌ Cliente no encontrado: ID $cliente_id");
            }
            
            $stmtCliente->close();
        }
    }
}

// ==================================================================================
// FUNCIÓN PARA CONVERTIR NÚMERO A LETRAS
// ==================================================================================
function numeroALetras($numero) {
    $formatter = new NumberFormatter('es', NumberFormatter::SPELLOUT);
    $entero = floor($numero);
    $decimales = round(($numero - $entero) * 100);
    
    $letras = strtoupper($formatter->format($entero));
    return $letras . ' CON ' . str_pad($decimales, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
}

// ==================================================================================
// GENERAR PDF SI SE SOLICITA
// ==================================================================================
if (isset($_GET['descargar']) && $cliente && $pago) {
    require_once('tcpdf/tcpdf.php');
    
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    
    $pdf->SetCreator('LEONGRUP S.A.C.');
    $pdf->SetAuthor('Sistema de Cobranza');
    $pdf->SetTitle('Nota de Venta - ' . $cliente['nombres'] . ' ' . $cliente['apellidos']);
    
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);
    $pdf->AddPage();
    
    $colorPrimario = $configProyecto['color_primario'];
    $colorSecundario = $configProyecto['color_secundario'];
    
    // Convertir colores hex a RGB
    list($r, $g, $b) = sscanf($colorPrimario, "#%02x%02x%02x");
    
    // Header con logo
    $pdf->SetFillColor($r, $g, $b);
    $pdf->Rect(0, 0, 210, 40, 'F');
    
    if (file_exists('LOGO-LEON.png')) {
        $pdf->Image('LOGO-LEON.png', 15, 10, 40, 0, 'PNG');
    }
    
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->SetXY(60, 15);
    $pdf->Cell(0, 10, 'NOTA DE VENTA', 0, 1, 'L');
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetXY(60, 25);
    $pdf->Cell(0, 5, $configProyecto['nombre'], 0, 1, 'L');
    
    // Información de la empresa
    $pdf->SetY(45);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 5, 'LEONGRUP S.A.C.', 0, 1, 'L');
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'RUC: 20612278611', 0, 1, 'L');
    $pdf->Cell(0, 5, 'BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01', 0, 1, 'L');
    $pdf->Cell(0, 5, 'SICAYA - HUANCAYO - JUNIN', 0, 1, 'L');
    
    // Número de nota
    $pdf->SetY(45);
    $pdf->SetFont('helvetica', 'B', 12);
    $pdf->Cell(0, 5, 'N° ' . str_pad($pago['id'], 8, '0', STR_PAD_LEFT), 0, 1, 'R');
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(0, 5, 'Fecha: ' . date('d/m/Y', strtotime($pago['fecha_pago'])), 0, 1, 'R');
    
    $pdf->SetY(70);
    
    // Datos del cliente
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, 'DATOS DEL CLIENTE', 0, 1, 'L', true);
    
    $pdf->SetFont('helvetica', '', 9);
    $pdf->Cell(40, 6, 'Cliente:', 0, 0, 'L');
    $pdf->Cell(0, 6, strtoupper($cliente['nombres'] . ' ' . $cliente['apellidos']), 0, 1, 'L');
    
    $pdf->Cell(40, 6, 'DNI:', 0, 0, 'L');
    $pdf->Cell(0, 6, $cliente['dni'], 0, 1, 'L');
    
    $pdf->Cell(40, 6, 'Lote:', 0, 0, 'L');
    $pdf->Cell(0, 6, 'MANZANA ' . strtoupper($cliente['manzana']) . ' - LOTE ' . strtoupper($cliente['lote']), 0, 1, 'L');
    
    $pdf->Ln(5);
    
    // Detalle del pago
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(0, 7, 'DETALLE DEL PAGO', 0, 1, 'L', true);
    
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell(100, 7, 'DESCRIPCIÓN', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'MONTO', 1, 1, 'C', true);
    
    $pdf->SetFont('helvetica', '', 9);
    
    $descripcion = 'CUOTA MENSUAL - ' . strtoupper($cliente['manzana']) . '-' . strtoupper($cliente['lote']);
    if ($pago['es_pago_inicial']) {
        $descripcion = 'PAGO INICIAL - ' . strtoupper($cliente['manzana']) . '-' . strtoupper($cliente['lote']);
    } elseif ($pago['es_reserva']) {
        $descripcion = 'RESERVA - ' . strtoupper($cliente['manzana']) . '-' . strtoupper($cliente['lote']);
    }
    
    $pdf->Cell(100, 6, $descripcion, 1, 0, 'L');
    $pdf->Cell(40, 6, 'S/. ' . number_format($pago['monto'], 2), 1, 1, 'R');
    
    $pdf->Ln(3);
    
    // Total
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(100, 8, 'TOTAL:', 0, 0, 'R');
    $pdf->SetFillColor($r, $g, $b);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(40, 8, 'S/. ' . number_format($pago['monto'], 2), 1, 1, 'R', true);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(3);
    
    // Monto en letras
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->Cell(0, 6, 'SON: ' . numeroALetras($pago['monto']), 0, 1, 'L');
    
    $pdf->Ln(5);
    
    // Información adicional
    if (!empty($pago['notas'])) {
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, 'OBSERVACIONES:', 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 8);
        $pdf->MultiCell(0, 5, $pago['notas'], 0, 'L');
        $pdf->Ln(3);
    }
    
    // Resumen del lote
    $pdf->SetFillColor(240, 240, 240);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(0, 6, 'RESUMEN DEL LOTE', 0, 1, 'L', true);
    
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(70, 5, 'Precio total del lote:', 0, 0, 'L');
    $pdf->Cell(0, 5, 'S/. ' . number_format($cliente['precio_lote'], 2), 0, 1, 'L');
    
    $pdf->Cell(70, 5, 'Total pagado hasta la fecha:', 0, 0, 'L');
    $pdf->Cell(0, 5, 'S/. ' . number_format($cliente['total_pagado'], 2), 0, 1, 'L');
    
    $saldoPendiente = $cliente['precio_lote'] - $cliente['total_pagado'];
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->Cell(70, 5, 'Saldo pendiente:', 0, 0, 'L');
    $pdf->SetTextColor($r, $g, $b);
    $pdf->Cell(0, 5, 'S/. ' . number_format($saldoPendiente, 2), 0, 1, 'L');
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(10);
    
    // ✅ CÓDIGO QR - AGREGADO
    // Verificar si existe la imagen del QR
    if (file_exists('qr-firmacontrato.png')) {
        $pdf->Image('qr-poli.png', 155, $pdf->GetY(), 35, 35, 'PNG');
    }
    
    // Firma
    $pdf->SetFont('helvetica', '', 8);
    $pdf->Cell(100, 5, '_______________________________', 0, 1, 'L');
    $pdf->Cell(100, 5, 'FIRMA Y SELLO', 0, 1, 'L');
    
    // Footer
    $pdf->SetY(-25);
    $pdf->SetFont('helvetica', 'I', 7);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 5, 'Generado por Sistema de Cobranza LEONGRUP S.A.C.', 0, 1, 'C');
    
    $pdf->Output('Nota_Venta_' . $cliente['dni'] . '_' . date('Ymd') . '.pdf', 'D');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota de Venta - <?php echo $configProyecto['nombre']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --color-primario: <?php echo $configProyecto['color_primario']; ?>;
            --color-secundario: <?php echo $configProyecto['color_secundario']; ?>;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        
        .nota-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .nota-header {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
            padding: 30px;
            position: relative;
        }
        
        .nota-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, white, transparent);
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .logo-img {
            width: 170px;
            height: 80px;
            background: white;
            padding: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .nota-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .nota-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin: 5px 0 0 0;
        }
        
        .nota-numero {
            position: absolute;
            top: 30px;
            right: 30px;
            background: rgba(255,255,255,0.2);
            padding: 15px 25px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .nota-numero h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .nota-body {
            padding: 40px;
        }
        
        .info-section {
            background: #f8f9fa;
            border-left: 4px solid var(--color-primario);
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 8px;
        }
        
        .info-section h4 {
            color: var(--color-primario);
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #6c757d;
        }
        
        .info-value {
            color: #212529;
            text-align: right;
        }
        
        .detalle-table {
            width: 100%;
            margin: 25px 0;
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .detalle-table thead {
            background: var(--color-primario);
            color: white;
        }
        
        .detalle-table th {
            padding: 15px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        
        .detalle-table td {
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .detalle-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .total-section {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin: 25px 0;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .total-row:last-child {
            margin-bottom: 0;
            font-size: 1.5rem;
            font-weight: 700;
            padding-top: 15px;
            border-top: 2px solid rgba(255,255,255,0.3);
        }
        
        .monto-letras {
            background: #e7f3ff;
            border-left: 4px solid #0d6efd;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            font-style: italic;
            color: #0d6efd;
        }
        
        .resumen-lote {
            background: #fff9e6;
            border: 2px dashed #ffc107;
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
        }
        
        .resumen-lote h5 {
            color: #f59e0b;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* ✅ ESTILOS PARA QR CODE */
        .qr-section {
            background: #ffffff;
            border: 2px solid var(--color-primario);
            padding: 20px;
            border-radius: 10px;
            margin: 25px 0;
            text-align: center;
        }
        
        .qr-section h5 {
            color: var(--color-primario);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .qr-code-img {
            max-width: 200px;
            height: auto;
            border: 3px solid var(--color-secundario);
            padding: 10px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .qr-instruction {
            margin-top: 15px;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .btn-action {
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-whatsapp {
            background: #25D366;
            color: white;
            border: none;
        }
        
        .btn-whatsapp:hover {
            background: #128C7E;
            color: white;
        }
        
        .btn-pdf {
            background: #dc3545;
            color: white;
            border: none;
        }
        
        .btn-pdf:hover {
            background: #c82333;
            color: white;
        }
        
        .btn-volver {
            background: #6c757d;
            color: white;
            border: none;
        }
        
        .btn-volver:hover {
            background: #5a6268;
            color: white;
        }
        
        .actions-container {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 30px;
        }
        
        @media print {
            body {
                background: white;
            }
            
            .actions-container,
            .btn-action {
                display: none !important;
            }
            
            .nota-container {
                box-shadow: none;
            }
        }
        
        @media (max-width: 768px) {
            .nota-header {
                padding: 20px;
            }
            
            .nota-numero {
                position: static;
                margin-top: 15px;
            }
            
            .nota-body {
                padding: 20px;
            }
            
            .actions-container {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
                justify-content: center;
            }
            
            .qr-code-img {
                max-width: 150px;
            }
        }
    </style>
</head>
<body>
    <?php if ($cliente && $pago): ?>
    <div class="nota-container">
        <div class="nota-header">
            <div class="logo-container">
                <?php if (file_exists('LOGO-LEON.png')): ?>
                    <img src="LOGO-LEON.png" alt="Logo" class="logo-img">
                <?php endif; ?>
                <div>
                    <h1 class="nota-title">NOTA DE VENTA</h1>
                    <p class="nota-subtitle"><?php echo $configProyecto['nombre']; ?></p>
                </div>
            </div>
            
            <div class="nota-numero">
                <h3>N° <?php echo str_pad($pago['id'], 8, '0', STR_PAD_LEFT); ?></h3>
                <small><?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></small>
            </div>
        </div>
        
        <div class="nota-body">
            <!-- Información de la Empresa -->
            <div class="info-section">
                <h4><i class="bi bi-building"></i> DATOS DE LA EMPRESA</h4>
                <div class="info-row">
                    <span class="info-label">Razón Social:</span>
                    <span class="info-value">LEONGRUP S.A.C.</span>
                </div>
                <div class="info-row">
                    <span class="info-label">RUC:</span>
                    <span class="info-value">20612278611</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Dirección:</span>
                    <span class="info-value">BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Ubicación:</span>
                    <span class="info-value">SICAYA - HUANCAYO - JUNIN</span>
                </div>
            </div>
            
            <!-- Información del Cliente -->
            <div class="info-section">
                <h4><i class="bi bi-person-circle"></i> DATOS DEL CLIENTE</h4>
                <div class="info-row">
                    <span class="info-label">Cliente:</span>
                    <span class="info-value"><?php echo strtoupper($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">DNI:</span>
                    <span class="info-value"><?php echo $cliente['dni']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Lote:</span>
                    <span class="info-value">MANZANA <?php echo strtoupper($cliente['manzana']); ?> - LOTE <?php echo strtoupper($cliente['lote']); ?></span>
                </div>
                <?php if (!empty($cliente['direccion'])): ?>
                <div class="info-row">
                    <span class="info-label">Dirección:</span>
                    <span class="info-value"><?php echo htmlspecialchars($cliente['direccion']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Detalle del Pago -->
            <h4 style="color: var(--color-primario); margin-bottom: 20px;">
                <i class="bi bi-receipt"></i> DETALLE DEL PAGO
            </h4>
            
            <table class="detalle-table">
                <thead>
                    <tr>
                        <th>DESCRIPCIÓN</th>
                        <th style="width: 150px; text-align: right;">MONTO</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <?php
                            $descripcion = 'CUOTA MENSUAL - MANZANA ' . strtoupper($cliente['manzana']) . ' - LOTE ' . strtoupper($cliente['lote']);
                            
                            if ($pago['es_pago_inicial'] == 1) {
                                $descripcion = 'PAGO INICIAL - MANZANA ' . strtoupper($cliente['manzana']) . ' - LOTE ' . strtoupper($cliente['lote']);
                            } elseif ($pago['es_reserva'] == 1) {
                                $descripcion = 'RESERVA - MANZANA ' . strtoupper($cliente['manzana']) . ' - LOTE ' . strtoupper($cliente['lote']);
                            }
                            
                            echo $descripcion;
                            ?>
                            <?php if (!empty($pago['notas'])): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($pago['notas']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right; font-weight: 600;">
                            S/. <?php echo number_format($pago['monto'], 2); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <!-- Total -->
            <div class="total-section">
                <div class="total-row">
                    <span>SUBTOTAL:</span>
                    <span>S/. <?php echo number_format($pago['monto'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span><strong>TOTAL A PAGAR:</strong></span>
                    <span><strong>S/. <?php echo number_format($pago['monto'], 2); ?></strong></span>
                </div>
            </div>
            
            <!-- Monto en Letras -->
            <div class="monto-letras">
                <strong>SON:</strong> <?php echo numeroALetras($pago['monto']); ?>
            </div>
            
            <!-- ✅ SECCIÓN DE CÓDIGO QR -->
            <?php if (file_exists('qr-firmacontrato.png')): ?>
            <div class="qr-section">
                <h5>
                    <i class="bi bi-qr-code-scan"></i>
                    CÓDIGO QR - TÉRMINOS Y CONDICIONES
                </h5>
                <img src="qr-firmacontrato.png" alt="Código QR" class="qr-code-img">
                <p class="qr-instruction">
                    <i class="bi bi-info-circle"></i>
                    Escanea este código para revisar los términos y condiciones
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Resumen del Lote -->
            <div class="resumen-lote">
                <h5>
                    <i class="bi bi-bar-chart-fill"></i>
                    RESUMEN DEL LOTE
                </h5>
                <div class="info-row">
                    <span class="info-label">Precio total del lote:</span>
                    <span class="info-value" style="font-weight: 600;">S/. <?php echo number_format($cliente['precio_lote'], 2); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Total pagado hasta la fecha:</span>
                    <span class="info-value" style="color: #28a745; font-weight: 600;">
                        S/. <?php echo number_format($cliente['total_pagado'], 2); ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label" style="font-size: 1.1rem;">Saldo pendiente:</span>
                    <span class="info-value" style="color: var(--color-primario); font-size: 1.3rem; font-weight: 700;">
                        S/. <?php echo number_format($cliente['precio_lote'] - $cliente['total_pagado'], 2); ?>
                    </span>
                </div>
            </div>
            
            <!-- Información Adicional -->
            <div class="alert alert-info" style="border-left: 4px solid #0dcaf0;">
                <i class="bi bi-info-circle-fill"></i>
                <strong>Nota:</strong> Este documento es una nota de venta tiene plazo de 3 horas.
                Para solicitar una factura o boleta electrónica, comuníquese con nuestras oficinas.
            </div>
             <div class="alert alert-info" style="border-left: 4px solid #0dcaf0;">
                <i class="bi bi-info-circle-fill"></i>
                <strong>Nota IMPORTANTE:</strong> Conservar el voucher original del depósito & imagen de transferencia por app
            </div>
            
            <!-- Botones de Acción - SOLO PARA ADMINISTRADORES -->
            <?php if (isset($_SESSION['usuario'])): ?>
            <div class="actions-container">
                <a href="?descargar=1&cliente_id=<?php echo $cliente['id']; ?>&pago_id=<?php echo $pago['id']; ?>&proyecto=<?php echo $proyectoActual; ?>" 
                   class="btn btn-action btn-pdf">
                    <i class="bi bi-file-pdf-fill"></i>
                    Descargar PDF
                </a>
                
                <button onclick="enviarWhatsApp()" class="btn btn-action btn-whatsapp">
                    <i class="bi bi-whatsapp"></i>
                    Enviar por WhatsApp
                </button>
                
                <button onclick="window.print()" class="btn btn-action" style="background: #17a2b8; color: white;">
                    <i class="bi bi-printer-fill"></i>
                    Imprimir
                </button>
                
                <a href="villacobranza.php" class="btn btn-action btn-volver">
                    <i class="bi bi-arrow-left-circle"></i>
                    Volver a Cobranza
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
function enviarWhatsApp() {
    const nombreCliente = '<?php echo addslashes($cliente['nombres'] . ' ' . $cliente['apellidos']); ?>';
    const monto = '<?php echo number_format($pago['monto'], 2); ?>';
    const lote = 'MANZANA <?php echo strtoupper($cliente['manzana']); ?> - LOTE <?php echo strtoupper($cliente['lote']); ?>';
    const fecha = '<?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?>';
    const proyecto = '<?php echo $configProyecto['nombre']; ?>';
    const notaNumero = '<?php echo str_pad($pago['id'], 8, '0', STR_PAD_LEFT); ?>';
    
    const clienteId = <?php echo $cliente['id']; ?>;
    const pagoId = <?php echo $pago['id']; ?>;
    const urlNota = `https://leongrupsistema.com/nota_venta.php?cliente_id=${clienteId}%26pago_id=${pagoId}%26proyecto=<?php echo $proyectoActual; ?>`;
    
    const mensaje = `*NOTA DE VENTA - ${proyecto}*%0A` +
                  `N° ${notaNumero}%0A%0A` +
                  `*Cliente:* ${nombreCliente}%0A` +
                  `*Lote:* ${lote}%0A` +
                  `*Fecha:* ${fecha}%0A` +
                  `*Monto pagado:* S/. ${monto}%0A%0A` +
                  `Gracias por su pago. 😊%0A%0A` +
                  `📄 *Ver nota de venta completa:*%0A${urlNota}%0A%0A` +
                  `_Este documento es una nota de venta._`;
    
    <?php if (!empty($cliente['telefono'])): ?>
    const telefono = '51<?php echo preg_replace('/[^0-9]/', '', $cliente['telefono']); ?>';
    const urlWhatsApp = `https://wa.me/${telefono}?text=${mensaje}`;
    <?php else: ?>
    const urlWhatsApp = `https://wa.me/?text=${mensaje}`;
    <?php endif; ?>
    
    window.open(urlWhatsApp, '_blank');
}

document.addEventListener('DOMContentLoaded', function() {
    const container = document.querySelector('.nota-container');
    container.style.opacity = '0';
    container.style.transform = 'translateY(30px)';
    
    setTimeout(() => {
        container.style.transition = 'all 0.6s ease';
        container.style.opacity = '1';
        container.style.transform = 'translateY(0)';
    }, 100);
});
    </script>
    
    <?php else: ?>
    <!-- Vista cuando no hay datos -->
    <div class="nota-container" style="padding: 60px; text-align: center;">
        <i class="bi bi-exclamation-triangle-fill" style="font-size: 4rem; color: #ffc107;"></i>
        <h2 style="margin-top: 20px; color: #6c757d;">No se encontró información</h2>
        <p style="color: #adb5bd; margin-bottom: 15px;">
            <?php 
            if (!empty($error)) {
                echo htmlspecialchars($error);
            } else {
                echo "No se pudo cargar la información del cliente o del pago.";
            }
            ?>
        </p>
        <?php if (!empty($_GET['cliente_id']) || !empty($_GET['pago_id'])): ?>
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px auto; max-width: 500px;">
            <p style="color: #6c757d; margin: 0; font-size: 0.9rem;">
                <strong>URL actual:</strong><br>
                <?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>
            </p>
            <p style="color: #6c757d; margin-top: 10px; font-size: 0.85rem;">
                <i class="bi bi-info-circle"></i> La URL debe tener este formato:<br>
                <code style="background: #e9ecef; padding: 5px 10px; border-radius: 5px; display: inline-block; margin-top: 5px;">
                    nota_venta.php?cliente_id=XX&pago_id=YY&proyecto=NOMBRE
                </code>
            </p>
        </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['usuario'])): ?>
        <a href="villacobranza.php" class="btn btn-action btn-volver">
            <i class="bi bi-arrow-left-circle"></i>
            Volver a Cobranza
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
if (isset($conn)) {
    $conn->close();
}
?>