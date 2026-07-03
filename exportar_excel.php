<?php
require_once 'verificar_permisos.php';

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// Configuración de la base de datos
$host = 'localhost';
$username = 'u188616411_cajachica';
$password = 'Cajachica#10-';
$database = 'u188616411_cajachica';

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->query("SET time_zone = '-05:00'");

// Obtener filtros de fecha si existen
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$filtro_mes = isset($_GET['filtro_mes']) ? $_GET['filtro_mes'] : '';

// Construir condiciones WHERE para filtros
$where_fechas = "";
$nombre_archivo_filtro = "todos_los_registros";

if ($filtro_mes) {
    $where_fechas = "WHERE DATE_FORMAT(fecha, '%Y-%m') = '" . $conn->real_escape_string($filtro_mes) . "'";
    $nombre_archivo_filtro = "mes_" . str_replace('-', '_', $filtro_mes);
} elseif ($fecha_desde && $fecha_hasta) {
    $where_fechas = "WHERE fecha BETWEEN '" . $conn->real_escape_string($fecha_desde) . "' AND '" . $conn->real_escape_string($fecha_hasta) . "'";
    $nombre_archivo_filtro = "desde_" . str_replace('-', '_', $fecha_desde) . "_hasta_" . str_replace('-', '_', $fecha_hasta);
} elseif ($fecha_desde) {
    $where_fechas = "WHERE fecha >= '" . $conn->real_escape_string($fecha_desde) . "'";
    $nombre_archivo_filtro = "desde_" . str_replace('-', '_', $fecha_desde);
} elseif ($fecha_hasta) {
    $where_fechas = "WHERE fecha <= '" . $conn->real_escape_string($fecha_hasta) . "'";
    $nombre_archivo_filtro = "hasta_" . str_replace('-', '_', $fecha_hasta);
}

// Configurar headers para descarga de Excel
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="caja_chica_' . $nombre_archivo_filtro . '_' . date('Y-m-d_His') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Obtener datos de resumen
$presupuesto_total = 0;
$gastos_total = 0;

$result_presupuesto = $conn->query("SELECT SUM(monto) as total FROM presupuesto");
$presupuesto_total = $result_presupuesto->fetch_assoc()['total'] ?? 0;

$result_gastos = $conn->query("SELECT SUM(monto) as total FROM movimientos $where_fechas");
$gastos_total = $result_gastos->fetch_assoc()['total'] ?? 0;

$saldo_disponible = $presupuesto_total - $gastos_total;

// Obtener todos los movimientos
$query_movimientos = "
    SELECT 
        fecha,
        monto,
        responsable,
        proyecto,
        detalle,
        archivo,
        tipo_caja,
        DATE_FORMAT(fecha_creacion, '%d/%m/%Y %H:%i:%s') as fecha_registro
    FROM movimientos
    $where_fechas
    ORDER BY fecha DESC, fecha_creacion DESC
";

$movimientos = $conn->query($query_movimientos);

// Obtener historial de presupuestos
$query_presupuestos = "
    SELECT 
        monto,
        DATE_FORMAT(fecha_creacion, '%d/%m/%Y %H:%i:%s') as fecha_creacion
    FROM presupuesto
    ORDER BY fecha_creacion DESC
";

$presupuestos = $conn->query($query_presupuestos);

// ====== GENERAR EXCEL ======
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .header { background-color: #0ea5e9; color: white; font-weight: bold; padding: 10px; }
        .resumen { background-color: #e0f2fe; padding: 5px; margin: 10px 0; }
        .seccion-titulo { background-color: #334155; color: white; font-weight: bold; padding: 8px; margin-top: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th { background-color: #f1f5f9; font-weight: bold; padding: 8px; border: 1px solid #cbd5e1; text-align: left; }
        td { padding: 8px; border: 1px solid #e2e8f0; }
        .monto-negativo { color: #dc2626; font-weight: bold; }
        .monto-positivo { color: #10b981; font-weight: bold; }
        .total { background-color: #fef3c7; font-weight: bold; }
    </style>
</head>
<body>

<!-- ENCABEZADO PRINCIPAL -->
<div class="header">
    <h1>REPORTE DE CAJA CHICA</h1>
    <p>Generado el: <?php echo date('d/m/Y H:i:s'); ?></p>
    <?php if ($fecha_desde || $fecha_hasta || $filtro_mes): ?>
        <p>Filtro aplicado: 
        <?php 
        if ($filtro_mes) {
            echo "Mes de " . date('F Y', strtotime($filtro_mes . '-01'));
        } else {
            echo ($fecha_desde ? 'Desde ' . date('d/m/Y', strtotime($fecha_desde)) : '') . 
                 ($fecha_hasta ? ' Hasta ' . date('d/m/Y', strtotime($fecha_hasta)) : '');
        }
        ?>
        </p>
    <?php endif; ?>
</div>

<!-- RESUMEN FINANCIERO -->
<div class="resumen">
    <h2>RESUMEN FINANCIERO</h2>
    <table>
        <tr>
            <th>CONCEPTO</th>
            <th style="text-align: right;">MONTO (S/.)</th>
        </tr>
        <tr>
            <td><strong>Presupuesto Total</strong></td>
            <td class="monto-positivo" style="text-align: right;">
                S/. <?php echo number_format($presupuesto_total, 2); ?>
            </td>
        </tr>
        <tr>
            <td><strong>Gastos Totales</strong></td>
            <td class="monto-negativo" style="text-align: right;">
                -S/. <?php echo number_format($gastos_total, 2); ?>
            </td>
        </tr>
        <tr class="total">
            <td><strong>SALDO DISPONIBLE</strong></td>
            <td style="text-align: right; <?php echo $saldo_disponible >= 0 ? 'color: #10b981;' : 'color: #dc2626;'; ?>">
                S/. <?php echo number_format($saldo_disponible, 2); ?>
            </td>
        </tr>
    </table>
</div>

<!-- DETALLE DE MOVIMIENTOS -->
<div class="seccion-titulo">
    DETALLE DE GASTOS (<?php echo $movimientos->num_rows; ?> registros)
</div>

<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Monto (S/.)</th>
            <th>Responsable</th>
            <th>Proyecto</th>
            <th>Detalle</th>
            <th>Tipo Caja</th>
            <th>Archivo</th>
            <th>Fecha Registro</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        if ($movimientos->num_rows > 0):
            $total_gastos_mostrados = 0;
            while ($mov = $movimientos->fetch_assoc()): 
                $total_gastos_mostrados += $mov['monto'];
        ?>
            <tr>
                <td><?php echo date('d/m/Y', strtotime($mov['fecha'])); ?></td>
                <td class="monto-negativo" style="text-align: right;">
                    -S/. <?php echo number_format($mov['monto'], 2); ?>
                </td>
                <td><?php echo htmlspecialchars(ucfirst($mov['responsable'])); ?></td>
                <td><?php echo htmlspecialchars($mov['proyecto']); ?></td>
                <td><?php echo htmlspecialchars($mov['detalle']); ?></td>
                <td><?php echo htmlspecialchars(ucfirst($mov['tipo_caja'])); ?></td>
                <td><?php echo $mov['archivo'] ? 'Sí' : 'No'; ?></td>
                <td><?php echo $mov['fecha_registro']; ?></td>
            </tr>
        <?php 
            endwhile; 
        ?>
            <tr class="total">
                <td colspan="1"><strong>TOTAL GASTOS:</strong></td>
                <td class="monto-negativo" style="text-align: right;">
                    <strong>-S/. <?php echo number_format($total_gastos_mostrados, 2); ?></strong>
                </td>
                <td colspan="6"></td>
            </tr>
        <?php else: ?>
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #666;">
                    No hay movimientos registrados
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- HISTORIAL DE PRESUPUESTOS -->
<div class="seccion-titulo">
    HISTORIAL DE PRESUPUESTOS
</div>

<table>
    <thead>
        <tr>
            <th>Fecha y Hora</th>
            <th>Monto Agregado (S/.)</th>
            <th>Tipo</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        if ($presupuestos->num_rows > 0):
            $total_presupuestos = 0;
            while ($pres = $presupuestos->fetch_assoc()): 
                $total_presupuestos += $pres['monto'];
        ?>
            <tr>
                <td><?php echo $pres['fecha_creacion']; ?></td>
                <td class="monto-positivo" style="text-align: right;">
                    +S/. <?php echo number_format($pres['monto'], 2); ?>
                </td>
                <td>Presupuesto</td>
            </tr>
        <?php 
            endwhile; 
        ?>
            <tr class="total">
                <td><strong>TOTAL PRESUPUESTOS:</strong></td>
                <td class="monto-positivo" style="text-align: right;">
                    <strong>+S/. <?php echo number_format($total_presupuestos, 2); ?></strong>
                </td>
                <td></td>
            </tr>
        <?php else: ?>
            <tr>
                <td colspan="3" style="text-align: center; padding: 20px;">
                    No hay presupuestos registrados
                </td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<!-- PIE DE PÁGINA -->
<div style="margin-top: 30px; padding: 10px; background-color: #f8f9fa; text-align: center; border-top: 2px solid #0ea5e9;">
    <p><strong>Sistema de Caja Chica</strong></p>
    <p>Reporte generado automáticamente el <?php echo date('d/m/Y'); ?> a las <?php echo date('H:i:s'); ?></p>
</div>

</body>
</html>

<?php
$conn->close();
?>