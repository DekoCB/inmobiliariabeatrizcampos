
<?php
require_once "verificar_permisos.php";
session_start();
ini_set("display_errors", 1);
error_reporting(E_ALL);

// Configuración de bases de datos
$databases = [
    "victor" => [
        "servername" => "localhost",
        "username" => "u188616411_victor",
        "password" => "Piero2007-",
        "dbname" => "u188616411_victor",
        "proyecto" => "RESIDENCIAL VICTOR",
    ],
    "hogar" => [
        "servername" => "localhost",
        "username" => "u188616411_hogar",
        "password" => "Piero2007-",
        "dbname" => "u188616411_hogar",
        "proyecto" => "RESIDENCIAL HOGAR",
        "color" => "#e67e22",
    ],
    "aurora" => [
        "servername" => "localhost",
        "username" => "u188616411_aurora",
        "password" => "Piero2007-",
        "dbname" => "u188616411_aurora",
        "proyecto" => "RESIDENCIAL AURORA",
        "color" => "#9b59b6",
    ],
    "colina" => [
        "servername" => "localhost",
        "username" => "u188616411_colina",
        "password" => "Piero2007-",
        "dbname" => "u188616411_colina",
        "proyecto" => "RESIDENCIAL COLINA",
        "color" => "#1abc9c",
    ],
    "bosque" => [
        "servername" => "localhost",
        "username" => "u188616411_bosque",
        "password" => "Piero2007-",
        "dbname" => "u188616411_bosque",
        "proyecto" => "RESIDENCIAL BOSQUE",
        "color" => "#27ae60",
    ],
    "amelia" => [
        "servername" => "localhost",
        "username" => "u188616411_amelia",
        "password" => "Piero2007-",
        "dbname" => "u188616411_amelia",
        "proyecto" => "RESIDENCIAL AMELIA",
        "color" => "#E91E8C",
    ],
    "veliz" => [
        "servername" => "localhost",
        "username" => "u188616411_veliz",
        "password" => "Piero2007-",
        "dbname" => "u188616411_veliz",
        "proyecto" => "RESIDENCIAL VELIZ",
        "color" => "#3498db",
    ],
    "trujillo" => [
        "servername" => "localhost",
        "username" => "u188616411_trujillo",
        "password" => "Piero2007-",
        "dbname" => "u188616411_trujillo",
        "proyecto" => "RESIDENCIAL TRUJILLO",
        "color" => "#f39c12",
    ],
    "ignacio" => [
        "servername" => "localhost",
        "username" => "u188616411_ignacio",
        "password" => "Piero2007-",
        "dbname" => "u188616411_ignacio",
        "proyecto" => "RESIDENCIAL SAN IGNACIO",
        "color" => "#2c3e50",
    ],
];

// Obtener filtros
$mesSeleccionado = isset($_GET["mes"]) ? $_GET["mes"] : date("Y-m");
$proyectoSeleccionado = isset($_GET["proyecto"]) ? $_GET["proyecto"] : "todos";

// Función para obtener comprobantes de una base de datos
function obtenerComprobantes($config, $mes, $nombreProyecto)
{
    $conn = new mysqli(
        $config["servername"],
        $config["username"],
        $config["password"],
        $config["dbname"],
    );

    if ($conn->connect_error) {
        error_log("Error conexión {$nombreProyecto}: " . $conn->connect_error);
        return [];
    }

    $conn->set_charset("utf8");

    // Construir filtro de fecha
    $fechaInicio = $mes . "-01";
    $fechaFin = date("Y-m-t", strtotime($fechaInicio));

    $sql = "SELECT
                ce.id,
                ce.tipo_comprobante,
                ce.serie_comprobante,
                ce.numero_comprobante,
                ce.fecha_emision,
                ce.monto_total,
                ce.estado_sunat,
                c.nombres,
                c.apellidos,
                c.dni,
                c.ruc,
                c.razon_social,
                c.manzana,
                c.lote,
                p.fecha_pago,
                p.tipo_operacion_factura,
                p.tipo_operacion_boleta,
                p.tipo_exoneracion,
                p.tipo_exoneracion_boleta
            FROM comprobantes_electronicos ce
            INNER JOIN pagos p ON ce.pago_id = p.id
            INNER JOIN clientes c ON p.cliente_lote_id = c.id
            WHERE ce.fecha_emision BETWEEN ? AND ?
            ORDER BY ce.fecha_emision DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $result = $stmt->get_result();

    $comprobantes = [];
    while ($row = $result->fetch_assoc()) {
        $row["proyecto"] = $nombreProyecto;
        $comprobantes[] = $row;
    }

    $stmt->close();
    $conn->close();

    return $comprobantes;
}

// Si se solicita descarga
if (isset($_GET["descargar"])) {

    $todosComprobantes = [];

    // Obtener comprobantes de todas las bases de datos o solo de la seleccionada
    foreach ($databases as $key => $config) {
        if (
            $proyectoSeleccionado === "todos" ||
            $proyectoSeleccionado === $key
        ) {
            $comprobantes = obtenerComprobantes(
                $config,
                $mesSeleccionado,
                $config["proyecto"],
            );
            $todosComprobantes = array_merge($todosComprobantes, $comprobantes);
        }
    }

    // Calcular total general
    $totalGeneral = 0;
    foreach ($todosComprobantes as $comp) {
        $totalGeneral += $comp["monto_total"];
    }

    // Nombre del archivo
    $nombreArchivo =
        "Comprobantes_" .
        str_replace("-", "_", $mesSeleccionado) .
        "_" .
        date("YmdHis") .
        ".xls";

    // Headers para descarga DIRECTA sin advertencia
    header("Content-Type: application/vnd.ms-excel");
    header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
    header("Cache-Control: max-age=0");
    header("Pragma: public");

    // Crear HTML con estilos para Excel
    ?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <x:ExcelWorksheet>
                    <x:Name>Comprobantes</x:Name>
                    <x:WorksheetOptions>
                        <x:Print>
                            <x:ValidPrinterInfo/>
                        </x:Print>
                    </x:WorksheetOptions>
                </x:ExcelWorksheet>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            font-family: Arial, sans-serif;
        }

        .header-title {
            background-color: #E91E8C;
            color: white;
            font-weight: bold;
            font-size: 16px;
            text-align: center;
            padding: 10px;
            border: 1px solid #000;
        }

        .header-info {
            background-color: #DBEAFE;
            padding: 5px;
            font-size: 11px;
            border: 1px solid #93C5FD;
        }

        .column-header {
            background-color: #3B82F6;
            color: white;
            font-weight: bold;
            text-align: center;
            padding: 8px;
            border: 1px solid #E91E8C;
            font-size: 11px;
        }

        .data-cell {
            border: 1px solid #BFDBFE;
            padding: 6px;
            font-size: 11px;
        }

        .data-row-even {
            background-color: #EFF6FF;
        }

        .data-row-odd {
            background-color: #FFFFFF;
        }

        .cell-center {
            text-align: center;
        }

        .cell-right {
            text-align: right;
        }

        .total-row {
            background-color: #93C5FD;
            font-weight: bold;
            border: 2px solid #E91E8C;
        }

        .grand-total {
            background-color: #3B82F6;
            color: white;
            font-weight: bold;
            font-size: 13px;
            border: 2px solid #E91E8C;
        }

        .estado-aceptado {
            background-color: #D1FAE5;
            color: #059669;
            font-weight: bold;
        }

        .nota-credito {
            background-color: #FEF3C7;
            color: #D97706;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <table border="1">
        <!-- Título -->
        <tr>
            <td colspan="12" class="header-title">
                REPORTE DE COMPROBANTES ELECTRÓNICOS - INMOBILIARIA BEATRIZ CAMPOS
            </td>
        </tr>

        <!-- Info del período -->
        <tr>
            <td colspan="12" class="header-info">
                <strong>Período:</strong> <?php echo date(
                    "F Y",
                    strtotime($mesSeleccionado . "-01"),
                ); ?>
            </td>
        </tr>
        <tr>
            <td colspan="12" class="header-info">
                <strong>Generado:</strong> <?php echo date("d/m/Y H:i:s"); ?>
            </td>
        </tr>

        <!-- Fila vacía -->
        <tr><td colspan="12" style="height: 10px;"></td></tr>

        <!-- Encabezados de columnas -->
        <tr>
            <td class="column-header">FECHA</td>
            <td class="column-header">TIPO DE COM.</td>
            <td class="column-header">SERIE</td>
            <td class="column-header">Nº DE COM.</td>
            <td class="column-header">RUC</td>
            <td class="column-header">DATOS DEL CLIENTE</td>
            <td class="column-header">MONTO</td>
            <td class="column-header">PROYECTO</td>
            <td class="column-header">Nº DE LOTE</td>
            <td class="column-header">FINANCIADO</td>
            <td class="column-header">CONTADO</td>
            <td class="column-header">ESTADO SUNAT</td>
        </tr>

        <?php
        $rowNum = 0;
        foreach ($todosComprobantes as $comp):

            // Detectar si es Nota de Crédito por la serie
            $serie = strtoupper($comp["serie_comprobante"]);
            $esNotaCredito =
                strpos($serie, "FC") === 0 || strpos($serie, "BC") === 0;

            // Determinar tipo de comprobante
            if ($esNotaCredito) {
                $tipoComp = "NOTA DE CRÉDITO";
                $esFactura = strpos($serie, "FC") === 0; // FC = nota de crédito de factura
            } else {
                $esFactura = $comp["tipo_comprobante"] === "01";
                $tipoComp = $esFactura ? "FACTURA" : "BOLETA";
            }

            // Determinar tipo de operación
            $tipoOperacion = "CON IGV";
            if ($esFactura) {
                if (
                    !empty($comp["tipo_operacion_factura"]) &&
                    $comp["tipo_operacion_factura"] === "sin_igv"
                ) {
                    $tipoOperacion = strtoupper(
                        $comp["tipo_exoneracion"] ?: "SIN IGV",
                    );
                }
            } else {
                if (
                    !empty($comp["tipo_operacion_boleta"]) &&
                    $comp["tipo_operacion_boleta"] === "sin_igv"
                ) {
                    $tipoOperacion = strtoupper(
                        $comp["tipo_exoneracion_boleta"] ?: "SIN IGV",
                    );
                }
            }

            // Cliente
            $cliente = strtoupper($comp["nombres"] . " " . $comp["apellidos"]);
            if ($esFactura && !empty($comp["razon_social"])) {
                $cliente = strtoupper($comp["razon_social"]);
            }

            // RUC/DNI
            $documento =
                $esFactura && !empty($comp["ruc"])
                    ? $comp["ruc"]
                    : $comp["dni"];

            // Lote
            $lote = $comp["manzana"] . "-" . $comp["lote"];

            // Clase de fila
            $rowClass = $rowNum % 2 == 0 ? "data-row-even" : "data-row-odd";
            $rowNum++;
            ?>
        <tr class="<?php echo $rowClass; ?>">
            <td class="data-cell cell-center"><?php echo date(
                "d/m/Y",
                strtotime($comp["fecha_emision"]),
            ); ?></td>
            <td class="data-cell cell-center <?php echo $esNotaCredito
                ? "nota-credito"
                : ""; ?>"><?php echo $tipoComp; ?></td>
            <td class="data-cell cell-center"><?php echo $comp[
                "serie_comprobante"
            ]; ?></td>
            <td class="data-cell cell-center"><?php echo $comp[
                "numero_comprobante"
            ]; ?></td>
            <td class="data-cell cell-center"><?php echo $documento; ?></td>
            <td class="data-cell"><?php echo $cliente; ?></td>
            <td class="data-cell cell-right">S/ <?php echo number_format(
                $comp["monto_total"],
                2,
            ); ?></td>
            <td class="data-cell"><?php echo $comp["proyecto"]; ?></td>
            <td class="data-cell cell-center"><?php echo $lote; ?></td>
            <td class="data-cell cell-center"><?php echo $tipoOperacion; ?></td>
            <td class="data-cell cell-center"><?php echo $tipoOperacion ===
            "CON IGV"
                ? "SÍ"
                : "NO"; ?></td>
            <td class="data-cell cell-center <?php echo $comp[
                "estado_sunat"
            ] === "ACEPTADO"
                ? "estado-aceptado"
                : ""; ?>">
                <?php echo strtoupper($comp["estado_sunat"] ?: "PROCESADO"); ?>
            </td>
        </tr>
        <?php
        endforeach;
        ?>

        <!-- Fila vacía -->
        <tr><td colspan="12" style="height: 10px;"></td></tr>

        <!-- Total de comprobantes -->
        <tr>
            <td colspan="2" class="data-cell total-row">TOTAL COMPROBANTES:</td>
            <td class="data-cell total-row cell-center"><?php echo count(
                $todosComprobantes,
            ); ?></td>
            <td colspan="9" class="data-cell total-row"></td>
        </tr>

        <!-- Total general -->
        <tr>
            <td colspan="6" class="data-cell grand-total cell-right">TOTAL GENERAL:</td>
            <td class="data-cell grand-total cell-right">S/ <?php echo number_format(
                $totalGeneral,
                2,
            ); ?></td>
            <td colspan="5" class="data-cell grand-total"></td>
        </tr>
    </table>
</body>
</html>
<?php exit();
}

// HTML - Interfaz de filtros
?>
<!DOCTYPE html>
<html lang="es" style="background:#1a0533;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exportar Comprobantes a Excel - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="bc-design.css">
    <style>
        :root {
            --azul-primario: #E91E8C;
            --azul-secundario: #3B82F6;
            --celeste-claro: #DBEAFE;
            --celeste-medio: #93C5FD;
        }

        body {
            background: linear-gradient(135deg, #EFF6FF 0%, #DBEAFE 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.1);
        }

        .card-header {
            background: linear-gradient(135deg, var(--azul-primario) 0%, var(--azul-secundario) 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 25px;
        }

        .card-header h2 {
            margin: 0;
            font-weight: 600;
        }

        .form-label {
            color: var(--azul-primario);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 2px solid var(--celeste-medio);
            border-radius: 10px;
            padding: 12px;
            transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--azul-secundario);
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--azul-primario) 0%, var(--azul-secundario) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: var(--celeste-medio);
            color: var(--azul-primario);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }

        .btn-secondary:hover {
            background: var(--azul-secundario);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #059669 0%, #10B981 100%);
            border: none;
            border-radius: 10px;
            padding: 15px 40px;
            font-weight: 600;
            font-size: 18px;
        }

        .info-box {
            background: white;
            border-left: 5px solid var(--azul-secundario);
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }

        .info-box h5 {
            color: var(--azul-primario);
            margin-bottom: 15px;
        }

        .info-box ul {
            color: #64748B;
        }

        .preview-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-top: 30px;
        }

        .preview-section h4 {
            color: var(--azul-primario);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--celeste-claro);
        }

        .stat-card {
            background: linear-gradient(135deg, var(--celeste-claro) 0%, white 100%);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 2px solid var(--celeste-medio);
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: var(--azul-primario);
        }

        .stat-card .label {
            color: #64748B;
            font-size: 14px;
        }

        /* ── BC Design overrides (estructura tipo "Gestión de Leads") ── */
        html { background:#1a0533 !important; }
        body { font-family:'Inter','Segoe UI',sans-serif !important; background:#1a0533 !important; padding:clamp(8px,2vw,20px) !important; min-height:100vh; }
        /* Encabezado tipo header-section: barra sólida en vez de texto suelto */
        .header-section { background:#fff; border:1px solid rgba(123,45,139,0.16); border-radius:10px; padding:12px 16px; margin-bottom:10px; box-shadow:0 1px 6px rgba(0,0,0,.10); text-align:center; }
        .page-title { color:#7B2D8B !important; font-size:1.15rem !important; font-weight:700 !important; margin-bottom:2px !important; }
        .page-subtitle { color:#4A1A57 !important; opacity:.75; font-size:.78rem !important; margin-bottom:0 !important; }
        /* Card — panel blanco sólido, igual que en Gestión de Leads */
        .card { background:#fff !important; border:1px solid rgba(123,45,139,0.16) !important; border-radius:10px !important; box-shadow:0 1px 6px rgba(0,0,0,.07) !important; }
        .card-header { background:#7B2D8B !important; border-radius:10px 10px 0 0 !important; padding:10px 16px !important; border-bottom:none !important; }
        .card-header h2 { font-size:.95rem !important; font-weight:700 !important; color:#fff !important; }
        .card-body { background:#fff !important; padding:14px 16px !important; }
        /* Inputs */
        .form-label { font-size:.76rem !important; font-weight:600 !important; color:#4A1A57 !important; margin-bottom:3px !important; }
        .form-control, .form-select { border:1.5px solid rgba(123,45,139,0.25) !important; border-radius:7px !important; padding:6px 10px !important; font-size:.82rem !important; height:34px !important; }
        .form-control:focus, .form-select:focus { border-color:#7B2D8B !important; box-shadow:0 0 0 3px rgba(123,45,139,0.12) !important; }
        /* Botones — verde para exportar, igual convención que "Exportar a Excel" en Leads */
        .btn-success { background:linear-gradient(135deg,#1A6B25 0%,#2E9B39 100%) !important; border:none !important; border-radius:7px !important; font-weight:700 !important; font-size:.82rem !important; padding:7px 20px !important; color:#fff !important; box-shadow:0 3px 10px rgba(26,107,37,.35) !important; }
        .btn-success:hover { background:linear-gradient(135deg,#145218 0%,#1B6B22 100%) !important; }
        .btn-secondary { background:#2d0c3e !important; color:#fff !important; border:none !important; border-radius:7px !important; font-weight:600 !important; font-size:.82rem !important; padding:7px 16px !important; }
        .btn-secondary:hover { background:#1a0533 !important; color:#fff !important; }
        /* Info box — panel blanco con franja izquierda de color, como en Leads */
        .info-box { background:#fff !important; border:1px solid rgba(123,45,139,0.16) !important; border-left:4px solid #7B2D8B !important; border-radius:8px !important; padding:12px 16px !important; margin-top:10px !important; box-shadow:0 1px 6px rgba(0,0,0,.06) !important; }
        .info-box h5 { color:#7B2D8B !important; font-size:.84rem !important; margin-bottom:8px !important; }
        .info-box ul { font-size:.78rem !important; color:#475569 !important; margin-bottom:0 !important; padding-left:18px !important; }
        .info-box ul li { margin-bottom:3px !important; }
        .info-box strong { color:#3D1054 !important; }
        /* Preview section — panel blanco sólido */
        .preview-section { background:#fff !important; border-radius:10px !important; padding:16px 20px !important; margin-top:10px !important; border:1px solid rgba(123,45,139,0.16) !important; box-shadow:0 1px 6px rgba(0,0,0,.07) !important; }
        .preview-section h4 { color:#7B2D8B !important; font-size:.90rem !important; font-weight:700 !important; margin-bottom:14px !important; padding-bottom:8px !important; border-bottom:1px solid rgba(123,45,139,0.15) !important; }
        /* Stat cards — franja superior de color + icono, igual patrón que las tarjetas de Leads */
        .stat-card { background:#fff !important; border:1px solid rgba(123,45,139,0.14) !important; border-radius:10px !important; padding:14px 10px !important; box-shadow:0 1px 6px rgba(0,0,0,.06) !important; transition:transform .15s,box-shadow .15s; }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 4px 12px rgba(0,0,0,.12) !important; }
        .stat-card .number { width:44px; height:44px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; border-radius:10px; font-size:1.2rem !important; color:#fff !important; }
        .stat-card .label { font-size:.74rem !important; color:#4A1A57 !important; font-weight:700; text-transform:uppercase; letter-spacing:.3px; }
        /* Botones responsive */
        .d-flex.gap-2 { flex-wrap:wrap; }
        .btn-success, .btn-secondary { flex:1 1 auto; min-width:140px; text-align:center; }
        /* Pantallas medianas (≥768px) */
        @media (min-width:768px) {
            .page-title { font-size:1.25rem !important; }
            .card-header h2 { font-size:1rem !important; }
        }
        /* Pantallas grandes (≥1200px) */
        @media (min-width:1200px) {
            .page-title { font-size:1.35rem !important; }
        }
        /* Pantallas pequeñas (≤576px) */
        @media (max-width:576px) {
            .page-title { font-size:.95rem !important; }
            .page-subtitle { font-size:.72rem !important; }
            .card-header h2 { font-size:.82rem !important; }
            .card-body { padding:10px !important; }
            .info-box { padding:9px 12px !important; }
            .info-box ul { font-size:.74rem !important; }
            .preview-section { padding:9px 12px !important; }
            .btn-success, .btn-secondary { font-size:.76rem !important; padding:6px 12px !important; }
        }
    </style>
</head>
<body>
    <div class="container-fluid" style="max-width:min(96vw,1320px);padding:0 12px;">
        <!-- Encabezado tipo header-section -->
        <div class="header-section">
            <h1 class="page-title"><i class="bi bi-file-earmark-excel me-1"></i> Exportar Comprobantes a Excel</h1>
            <p class="page-subtitle mb-0">Sistema de Reportes — Inmobiliaria Beatriz Campos</p>
        </div>

        <!-- Card Principal: Filtros -->
        <div class="card mb-2">
            <div class="card-header">
                <h2 class="mb-0"><i class="bi bi-funnel me-1"></i> Filtros de Exportación</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-calendar-month"></i> Mes de Emisión</label>
                            <input type="month" name="mes" class="form-control" value="<?php echo $mesSeleccionado; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-building"></i> Proyecto</label>
                            <select name="proyecto" class="form-select">
                                <option value="todos" <?php echo $proyectoSeleccionado ===
                                "todos"
                                    ? "selected"
                                    : ""; ?>>📊 Todos los Proyectos</option>
                                <?php foreach (
                                    $databases
                                    as $key => $config
                                ): ?>
                                <option value="<?php echo $key; ?>" <?php echo $proyectoSeleccionado ===
$key
    ? "selected"
    : ""; ?>><?php echo $config["proyecto"]; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-center mt-3">
                        <button type="submit" name="descargar" value="1" class="btn btn-success">
                            <i class="bi bi-download me-1"></i> Descargar Excel/CSV
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Información -->
        <div class="info-box mb-2">
            <h5><i class="bi bi-info-circle me-1"></i> Información del Reporte</h5>
            <ul>
                <li><strong>✅ Excel con estilos y colores</strong> — bordes, encabezados con color, filas alternadas</li>
                <li>Incluye todos los comprobantes (Facturas, Boletas y Notas de Crédito) del período seleccionado</li>
                <li><strong>Notas de Crédito:</strong> detectadas automáticamente por serie FC o BC</li>
                <li>Reporte incluye: Fecha, Tipo, Serie, Número, Cliente, Monto, Proyecto, Lote y Estado SUNAT</li>
                <li>Los totales se calculan automáticamente al final del documento</li>
                <li><strong>NO requiere librerías adicionales</strong> — funciona directo en Hostinger</li>
            </ul>
        </div>

        <!-- Proyectos Disponibles -->
        <div class="preview-section">
            <h4><i class="bi bi-building me-1"></i> Proyectos Disponibles</h4>
            <div class="row g-2">
                <?php
                $colores_proyecto = [
                    "#7B2D8B",
                    "#E91E8C",
                    "#0097a7",
                    "#607d8b",
                ];
                $i = 0;
                foreach ($databases as $config):

                    $color = $colores_proyecto[$i % count($colores_proyecto)];
                    $i++;
                    ?>
                <div class="col-6 col-md-3">
                    <div class="stat-card text-center" style="border-top:4px solid <?php echo $color; ?> !important;">
                        <div class="number" style="background:<?php echo $color; ?> !important;"><i class="bi bi-building"></i></div>
                        <div class="label"><?php echo $config[
                            "proyecto"
                        ]; ?></div>
                    </div>
                </div>
                <?php
                endforeach;
                ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>html,body{background:#1a0533!important;}</style>
</body>
</html>
