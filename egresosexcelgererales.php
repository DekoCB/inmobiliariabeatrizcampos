<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// ========== VERIFICAR PERMISOS PARA EXPORTAR ==========
function puedeExportarExcel($usuario) {
    $roles_exportar = ['dueño', 'gerencia', 'administracion'];
    
    $conn_usuarios = new mysqli('localhost', 'u188616411_pedregal_leon', 'Pedr3gal', 'u188616411_pedregal');
    
    if ($conn_usuarios->connect_error) {
        return false;
    }
    
    $stmt = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $rol = strtolower(trim($row['rol']));
        $stmt->close();
        $conn_usuarios->close();
        return in_array($rol, $roles_exportar);
    }
    
    $stmt->close();
    $conn_usuarios->close();
    return false;
}

$usuario_actual = $_SESSION['usuario'] ?? '';
$puede_exportar = puedeExportarExcel($usuario_actual);

if (!$puede_exportar) {
    die("❌ ACCESO DENEGADO: Solo roles de Gerencia, Administración o Dueño pueden exportar.");
}

// ========== CONFIGURACIÓN DE PROYECTOS ==========
// ========== CONFIGURACIÓN DE PROYECTOS ==========
$proyectos = [
    'pedregal' => ['nombre' => 'Proyecto Pedregal', 'servidor' => 'localhost', 'usuario' => 'u188616411_pedregal_leon', 'password' => 'Pedr3gal', 'bd' => 'u188616411_pedregal'],
    'apata1' => ['nombre' => 'Proyecto Apata 1', 'servidor' => 'localhost', 'usuario' => 'u188616411_apata1', 'password' => 'Apata1_Leon', 'bd' => 'u188616411_apata1'],
    'apata2' => ['nombre' => 'Proyecto Apata 2', 'servidor' => 'localhost', 'usuario' => 'u188616411_apata2', 'password' => 'Apata2_Leon', 'bd' => 'u188616411_apata2'],
    'guindales' => ['nombre' => 'Proyecto Guindales', 'servidor' => 'localhost', 'usuario' => 'u188616411_leon', 'password' => 'Le0n2025', 'bd' => 'u188616411_leon_sistema'],
    'orcotuna' => ['nombre' => 'Proyecto Orcotuna', 'servidor' => 'localhost', 'usuario' => 'u188616411_encan_orcotuna', 'password' => 'encanto#1412Orco', 'bd' => 'u188616411_encan_orcotuna'],
    'pilcomayo' => ['nombre' => 'Proyecto Pilcomayo', 'servidor' => 'localhost', 'usuario' => 'u188616411_pilcomayo', 'password' => 'P1lC0m4yo_L30n', 'bd' => 'u188616411_pilcomayo'],
    'sicaya' => ['nombre' => 'Proyecto Sicaya', 'servidor' => 'localhost', 'usuario' => 'u188616411_sicaya', 'password' => 'Sicaya_Leon29', 'bd' => 'u188616411_sicaya'],
    'prueba' => ['nombre' => 'Oficina', 'servidor' => 'localhost', 'usuario' => 'u188616411_prueba', 'password' => 'AHJB231S-a', 'bd' => 'u188616411_prueba'],
    'lacodiciada' => ['nombre' => 'La Codiciada', 'servidor' => 'localhost', 'usuario' => 'u188616411_selva', 'password' => 'Selva_club12', 'bd' => 'u188616411_selva'],
    'lahacienda2' => ['nombre' => 'La Hacienda', 'servidor' => 'localhost', 'usuario' => 'u188616411_hacienda', 'password' => 'haciendaS_23', 'bd' => 'u188616411_hacienda'],
    'lahacienda1' => ['nombre' => 'La Hacienda 1', 'servidor' => 'localhost', 'usuario' => 'u188616411_haci1', 'password' => 'H4c1leon', 'bd' => 'u188616411_haci1'],
    'laestancia' => ['nombre' => 'La Estancia', 'servidor' => 'localhost', 'usuario' => 'u188616411_estancia', 'password' => 'Estanci4_proyec@', 'bd' => 'u188616411_estancia'],
    'pianto' => ['nombre' => 'Pianto', 'servidor' => 'localhost', 'usuario' => 'u188616411_pianto', 'password' => 'pIant510', 'bd' => 'u188616411_pianto'],
    'suiza1' => ['nombre' => 'Suiza 1', 'servidor' => 'localhost', 'usuario' => 'u188616411_suiza1', 'password' => 'Su1za1_53', 'bd' => 'u188616411_suiza1'],
    'suiza2' => ['nombre' => 'Suiza 2', 'servidor' => 'localhost', 'usuario' => 'u188616411_suiza2', 'password' => 'Su1za2_53', 'bd' => 'u188616411_suiza2'],
    'VillaAlfaro' => ['nombre' => 'Villa Alfaro', 'servidor' => 'localhost', 'usuario' => 'u188616411_villa', 'password' => 'Villa_alfaro19', 'bd' => 'u188616411_villa']
];
// ========== RECIBIR PARÁMETROS ==========
$proyecto_key = $_GET['proyecto'] ?? '';
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');

// ========== OBTENER DATOS ==========
$datos = [];

if ($proyecto_key === 'todos') {
    foreach ($proyectos as $key => $config) {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        if (!$conn->connect_error) {
            $where = "WHERE 1=1";
            if (!empty($fecha_desde)) $where .= " AND fecha >= '$fecha_desde'";
            if (!empty($fecha_hasta)) $where .= " AND fecha <= '$fecha_hasta'";
            
            $result_columns = $conn->query("SHOW COLUMNS FROM egresos");
            $columnas_existentes = [];
            while ($col = $result_columns->fetch_assoc()) {
                $columnas_existentes[] = $col['Field'];
            }
            
            $select_parts = ['fecha'];
            
            if (in_array('tipo_comprobante', $columnas_existentes)) {
                $select_parts[] = 'tipo_comprobante';
            } else {
                $select_parts[] = "NULL as tipo_comprobante";
            }
            
            if (in_array('serie_comprobante', $columnas_existentes)) {
                $select_parts[] = 'serie_comprobante';
            } else {
                $select_parts[] = "NULL as serie_comprobante";
            }
            
            if (in_array('numero_comprobante', $columnas_existentes)) {
                $select_parts[] = 'numero_comprobante';
            } else {
                $select_parts[] = "NULL as numero_comprobante";
            }
            
            if (in_array('ruc_proveedor', $columnas_existentes)) {
                $select_parts[] = 'ruc_proveedor';
            } else {
                $select_parts[] = "NULL as ruc_proveedor";
            }
            
            if (in_array('razon_social', $columnas_existentes)) {
                $select_parts[] = 'razon_social';
            } else {
                $select_parts[] = "NULL as razon_social";
            }
            
            $select_parts[] = 'monto';
            
            if (in_array('tipo_compra', $columnas_existentes)) {
                $select_parts[] = 'tipo_compra';
            } else {
                $select_parts[] = "NULL as tipo_compra";
            }
            
            // ✅✅✅ FIX CRÍTICO: AGREGAR RESPONSABLE AL SELECT ✅✅✅
            if (in_array('responsable', $columnas_existentes)) {
                $select_parts[] = 'responsable';
            } else {
                $select_parts[] = "NULL as responsable";
            }
            // ✅✅✅ FIN DEL FIX ✅✅✅
            
            $sql = "SELECT " . implode(', ', $select_parts) . " FROM egresos $where ORDER BY fecha ASC";
            $result = $conn->query($sql);
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $row['proyecto'] = $config['nombre'];
                    $datos[] = $row;
                }
            }
            $conn->close();
        }
    }
} else {
    if (isset($proyectos[$proyecto_key])) {
        $config = $proyectos[$proyecto_key];
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if (!$conn->connect_error) {
            $where = "WHERE 1=1";
            if (!empty($fecha_desde)) $where .= " AND fecha >= '$fecha_desde'";
            if (!empty($fecha_hasta)) $where .= " AND fecha <= '$fecha_hasta'";
            
            $sql = "SELECT fecha, tipo_comprobante, serie_comprobante, numero_comprobante, ruc_proveedor, razon_social, monto, tipo_compra, responsable FROM egresos $where ORDER BY fecha ASC";
            $result = $conn->query($sql);
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $row['proyecto'] = $config['nombre'];
                    $datos[] = $row;
                }
            }
            $conn->close();
        }
    }
}

// ========== GENERAR EXCEL ==========
$nombre_proyecto = ($proyecto_key === 'todos') ? 'TODOS_LOS_PROYECTOS' : ($proyectos[$proyecto_key]['nombre'] ?? 'PROYECTO');
$nombre_archivo = "EGRESOS_{$nombre_proyecto}_" . date('Y-m-d_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombre_archivo\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        th { background-color: #4472C4; color: white; font-weight: bold; border: 1px solid #000; padding: 8px; text-align: center; }
        td { border: 1px solid #000; padding: 6px; }
        .numero { text-align: right; }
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
            </tr>
        </thead>
        <tbody>
            <?php if (empty($datos)): ?>
                <tr>
                    <td colspan="10" style="text-align: center; color: red;">NO HAY DATOS PARA EXPORTAR</td>
                </tr>
            <?php else: ?>
                <?php foreach ($datos as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['fecha'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['tipo_comprobante'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['serie_comprobante'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['numero_comprobante'] ?? '') ?></td>
                        <td style="mso-number-format:'\@';"><?= htmlspecialchars($row['ruc_proveedor'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['razon_social'] ?? '') ?></td>
                        <td class="numero"><?= number_format($row['monto'] ?? 0, 2) ?></td>
                        <td><?= htmlspecialchars($row['tipo_compra'] ?? '') ?></td>
                        <td style="mso-number-format:'\@';"><?php 
                            $resp = $row['responsable'] ?? '';
                            
                            // ✅ Validación simple y directa
                            if (empty($resp) || is_null($resp) || $resp === 'NULL') {
                                echo 'Sin Asignar';
                            } else {
                                // ✅ Limpiar espacios y mostrar con comilla para forzar texto
                                echo "'" . htmlspecialchars(trim($resp));
                            }
                        ?></td>
                        <td><?= htmlspecialchars($row['proyecto'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>