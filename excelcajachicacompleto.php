<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ========== CONEXIÓN A CAJA CHICA ==========
$conn = new mysqli('localhost', 'u188616411_cajachica', 'Cajachica#10-', 'u188616411_cajachica');

if ($conn->connect_error) {
    die("❌ ERROR DE CONEXIÓN: " . $conn->connect_error);
}

$conn->query("SET time_zone = '-05:00'");$mes_label = !empty($_GET['mes']) ? '_' . $_GET['mes'] : '';
$nombre_archivo = "CAJA_CHICA_COMPLETA" . $mes_label . $filtro_texto . "_" . date('Y-m-d_His') . ".xls";


// ========== RECIBIR PARÁMETROS ==========
// ========== RECIBIR PARÁMETROS ==========
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');
$responsable_filtro = $_GET['responsable'] ?? '';
$proyecto_filtro = $_GET['proyecto'] ?? '';

// ✅ SOPORTE PARA FILTRO POR MES (viene desde cajachica.php como ?mes=2025-03)
if (!empty($_GET['mes'])) {
    $mes = $_GET['mes']; // formato: "2025-03"
    $fecha_desde = $mes . '-01';
    $fecha_hasta = date('Y-m-t', strtotime($fecha_desde)); // último día del mes
}

// ========== CONSTRUIR CONSULTA CON FILTROS ==========
$where = "WHERE 1=1";
if (!empty($fecha_desde)) $where .= " AND fecha >= '" . $conn->real_escape_string($fecha_desde) . "'";
if (!empty($fecha_hasta)) $where .= " AND fecha <= '" . $conn->real_escape_string($fecha_hasta) . "'";
if (!empty($responsable_filtro)) $where .= " AND LOWER(responsable) = LOWER('" . $conn->real_escape_string($responsable_filtro) . "')";
if (!empty($proyecto_filtro)) $where .= " AND proyecto = '" . $conn->real_escape_string($proyecto_filtro) . "'";

$sql = "SELECT 
    fecha, 
    tipo_comprobante, 
    serie_comprobante, 
    numero_comprobante, 
    ruc_proveedor, 
    razon_social, 
    monto, 
    tipo_compra, 
    responsable, 
    proyecto,
    detalle,
    detalles_proveedor,
    motivo_viaje,
    destino_viaje
FROM movimientos 
$where 
ORDER BY fecha ASC, fecha_creacion ASC";

$result = $conn->query($sql);
$datos = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $datos[] = $row;
    }
}

$conn->close();

// ========== GENERAR NOMBRE DE ARCHIVO ==========
$filtro_texto = '';
if (!empty($responsable_filtro)) $filtro_texto .= '_' . strtoupper($responsable_filtro);
if (!empty($proyecto_filtro)) $filtro_texto .= '_' . str_replace(' ', '_', strtoupper($proyecto_filtro));

$mes_label = !empty($_GET['mes']) ? '_' . $_GET['mes'] : '';
$nombre_archivo = "CAJA_CHICA_COMPLETA" . $mes_label . $filtro_texto . "_" . date('Y-m-d_His') . ".xls";

// ========== HEADERS PARA EXCEL ==========
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombre_archivo\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM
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
        th { 
            background-color: #4472C4; 
            color: white; 
            font-weight: bold; 
            border: 1px solid #000; 
            padding: 8px; 
            text-align: center; 
        }
        td { 
            border: 1px solid #000; 
            padding: 6px; 
        }
        .numero { 
            text-align: right; 
        }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th>FECHA</th>
                <th colspan="3">DATOS DEL COMPROBANTE</th>
                <th>RUC</th>
                <th>DATOS DEL PROVEEDOR</th>
                <th>MONTO</th>
                <th>TIPO DE COMPRA</th>
                <th>RESPONSABLE</th>
                <th>PROYECTO</th>
                <th>DETALLE</th>
                <th>MOTIVO VIAJE</th>
                <th>DESTINO</th>
            </tr>
            <tr>
                <th></th>
                <th>TIPO DE COM.</th>
                <th>SERIE</th>
                <th>N° DE COM.</th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($datos)): ?>
                <tr>
                    <td colspan="13" style="text-align: center; color: red;">NO HAY DATOS PARA EXPORTAR</td>
                </tr>
            <?php else: ?>
                <?php foreach ($datos as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['fecha'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['tipo_comprobante'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['serie_comprobante'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['numero_comprobante'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['ruc_proveedor'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['razon_social'] ?? '') ?></td>
                        <td class="numero"><?= number_format($row['monto'] ?? 0, 2) ?></td>
                        <td><?= htmlspecialchars($row['tipo_compra'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['responsable'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['proyecto'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['detalle'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['motivo_viaje'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['destino_viaje'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>