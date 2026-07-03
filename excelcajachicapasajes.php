<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iniciar sesión
session_start();

// Verificar permisos
require_once 'verificar_permisos.php';

// Configuración
date_default_timezone_set('America/Lima');

// ========== VERIFICAR ACCESO ==========
if (!isset($_SESSION['usuario'])) {
    die("Acceso denegado. Debes iniciar sesión.");
}

$usuario_actual = $_SESSION['usuario'];

// ========== PARÁMETROS DE FILTRADO ==========
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$responsable = $_GET['responsable'] ?? '';
$titulo_responsable = !empty($responsable) ? "Responsable: " . strtoupper($responsable) : "TODOS LOS RESPONSABLES";

// ========== CONEXIÓN A CAJA CHICA ==========
$conn = new mysqli('localhost', 'u188616411_cajachica', 'Cajachica#10-', 'u188616411_cajachica');

if ($conn->connect_error) {
    die("❌ ERROR DE CONEXIÓN: " . $conn->connect_error);
}

$conn->query("SET time_zone = '-05:00'");

// ========== CONSULTA DE PASAJES ==========
$sql = "SELECT 
            m.id,
            m.fecha,
            m.responsable,
            m.proyecto,
            m.monto,
            m.detalle,
            m.motivo_viaje,
            m.destino_viaje
        FROM movimientos m
        WHERE (m.motivo_viaje IS NOT NULL 
        OR m.destino_viaje IS NOT NULL)";

$where_conditions = [];

if (!empty($fecha_desde) && !empty($fecha_hasta)) {
    $where_conditions[] = "m.fecha BETWEEN '" . $conn->real_escape_string($fecha_desde) . "' 
                           AND '" . $conn->real_escape_string($fecha_hasta) . "'";
}

if (!empty($responsable)) {
    $where_conditions[] = "LOWER(TRIM(m.responsable)) = LOWER(TRIM('" . $conn->real_escape_string($responsable) . "'))";
}

if (!empty($where_conditions)) {
    $sql .= " AND " . implode(" AND ", $where_conditions);
}

$sql .= " ORDER BY m.fecha DESC, m.responsable ASC";

$result = $conn->query($sql);
$datos_pasajes = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $datos_pasajes[] = $row;
    }
}

$conn->close();

// ========== VALIDAR QUE HAYA DATOS ==========
if (empty($datos_pasajes)) {
    die("No se encontraron registros de pasajes en Caja Chica para exportar.");
}

// ========== GENERAR EXCEL ==========
$filename = 'Planilla_Pasajes_CajaChica_' . (!empty($responsable) ? strtoupper($responsable) : 'TODOS') . '_' . date('Y-m-d_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

echo "\xEF\xBB\xBF"; // UTF-8 BOM

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial; }
        th, td { border: 1px solid black; padding: 8px; text-align: left; }
        th { background-color: #4472C4; color: white; font-weight: bold; text-align: center; }
        .header { background-color: #D9E1F2; font-weight: bold; font-size: 14pt; text-align: center; }
        .total { background-color: #FFC000; font-weight: bold; font-size: 12pt; }
        .subtotal { background-color: #F2F2F2; font-weight: bold; }
        .info { font-weight: bold; }
        .number { text-align: right; }
    </style>
</head>
<body>

<table>
    <tr>
        <td colspan="9" class="header">PLANILLA POR GASTO DE MOVILIDAD - CAJA CHICA</td>
    </tr>
    <tr><td colspan="9">&nbsp;</td></tr>
    <tr>
        <td class="info">Razón Social:</td>
        <td colspan="4">LEON GRUP S.A.C</td>
        <td class="info">Fecha de Emisión:</td>
        <td colspan="3"><?php echo date('d-M-y'); ?></td>
    </tr>
    <tr>
        <td class="info">RUC:</td>
        <td colspan="4">20612276611</td>
        <td class="info">Hora de Emisión:</td>
        <td colspan="3"><?php echo date('H:i'); ?></td>
    </tr>
    <tr>
        <td class="info">PERIODO:</td>
        <td colspan="8"><?php echo strtoupper(date('F', strtotime($fecha_desde))) . ' ' . date('Y', strtotime($fecha_desde)); ?></td>
    </tr>
    <tr>
        <td class="info">RESPONSABLE:</td>
        <td colspan="8"><?php echo $titulo_responsable; ?></td>
    </tr>
    <tr><td colspan="9">&nbsp;</td></tr>
    
    <!-- ENCABEZADOS -->
    <tr>
        <th>Día</th>
        <th>Mes</th>
        <th>Año</th>
        <th>Motivo</th>
        <th>Destino</th>
        <th>Viaje (S/)</th>
        <th>Monto Gastado (S/)</th>
        <th>Proyecto</th>
        <th>Responsable</th>
    </tr>
    
    <?php
    $total_viajes = 0;
    $total_gastado = 0;
    $responsable_anterior = '';
    
    foreach ($datos_pasajes as $pasaje) {
        $fecha_gasto = strtotime($pasaje['fecha']);
        $dia = date('d', $fecha_gasto);
        $mes = date('m', $fecha_gasto);
        $anio = date('Y', $fecha_gasto);
        
        // Cambio de responsable
        if (empty($_GET['responsable']) && $responsable_anterior != '' && $responsable_anterior != $pasaje['responsable']) {
            echo '<tr class="subtotal">';
            echo '<td colspan="9" style="text-align: center;">--- CAMBIO DE RESPONSABLE ---</td>';
            echo '</tr>';
        }
        $responsable_anterior = $pasaje['responsable'];
        
        echo '<tr>';
        echo '<td>' . $dia . '</td>';
        echo '<td>' . $mes . '</td>';
        echo '<td>' . $anio . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['motivo_viaje'] ?? $pasaje['detalle'] ?? 'Sin motivo') . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['destino_viaje'] ?? 'No especificado') . '</td>';
        echo '<td class="number">S/ ' . number_format(floatval($pasaje['monto']), 2) . '</td>';
        echo '<td class="number">S/ ' . number_format(floatval($pasaje['monto']), 2) . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['proyecto']) . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['responsable']) . '</td>';
        echo '</tr>';
        
        $total_viajes += floatval($pasaje['monto']);
        $total_gastado += floatval($pasaje['monto']);
    }
    ?>
    
    <!-- TOTAL -->
    <tr class="total">
        <td colspan="5" style="text-align: right;">TOTAL GENERAL:</td>
        <td class="number">S/ <?php echo number_format($total_viajes, 2); ?></td>
        <td class="number">S/ <?php echo number_format($total_gastado, 2); ?></td>
        <td colspan="2">&nbsp;</td>
    </tr>
    
    <tr><td colspan="9">&nbsp;</td></tr>
    <tr><td colspan="9">&nbsp;</td></tr>
    <tr>
        <td colspan="8">&nbsp;</td>
        <td style="text-align: center; font-weight: bold;">Firma</td>
    </tr>
</table>

</body>
</html>
<?php
exit;
?>