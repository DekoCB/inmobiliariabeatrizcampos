<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iniciar sesión
session_start();

// Verificar permisos

// Configuración
date_default_timezone_set('America/Lima');

// ========== VERIFICAR ACCESO ==========
if (!isset($_SESSION['usuario'])) {
    die("Acceso denegado. Debes iniciar sesión.");
}

$usuario_actual = $_SESSION['usuario'];

// Verificar si puede exportar
function puedeExportarExcel($usuario) {
    $roles_exportar = ['dueño', 'gerencia', 'administracion', 'marketing', 'asesor', 'ventas'];
    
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

if (!puedeExportarExcel($usuario_actual)) {
    die("No tienes permisos para exportar reportes.");
}

// ========== VERIFICAR SI ES ADMINISTRADOR ==========
function esRolAdmin($usuario) {
    $roles_admin = ['dueño', 'gerencia', 'administracion'];
    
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
        return in_array($rol, $roles_admin);
    }
    
    $stmt->close();
    $conn_usuarios->close();
    return false;
}

$es_admin = esRolAdmin($usuario_actual);

// ========== PARÁMETROS DE FILTRADO ==========
$proyecto = $_GET['proyecto'] ?? '';
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01');
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d');

// ✅ FILTRO INTELIGENTE DE RESPONSABLE
if (!$es_admin) {
    $responsable = $usuario_actual;
    $titulo_responsable = "Responsable: " . strtoupper($usuario_actual);
} else {
    $responsable = $_GET['responsable'] ?? '';
    $titulo_responsable = !empty($responsable) ? "Responsable: " . strtoupper($responsable) : "TODOS LOS RESPONSABLES";
}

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
    'lahacienda2' => [
        'nombre' => 'La Hacienda',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ],
    'lahacienda 1' => [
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
    'Pianto' => [
        'nombre' => 'Pianto',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pianto',
        'password' => 'pIant510',
        'bd' => 'u188616411_pianto'
    ],
    'Suiza 1' => [
        'nombre' => 'Suiza 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza1',
        'password' => 'Su1za1_53',
        'bd' => 'u188616411_suiza1'
    ],
    'Suiza 2' => [
        'nombre' => 'Suiza 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza2',
        'password' => 'Su1za2_53',
        'bd' => 'u188616411_suiza2'
    ],
    'VillaAlfaro' => [
        'nombre' => 'Villa Alfaro',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa'
    ]
];

// ========== FUNCIÓN PARA OBTENER CONEXIÓN ==========
function getConexion($proyecto_key, $proyectos) {
    if (!isset($proyectos[$proyecto_key])) {
        return false;
    }
    
    $config = $proyectos[$proyecto_key];
    $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
    
    if ($conn->connect_error) {
        return false;
    }
    
    return $conn;
}

// ========== CONECTAR A CAJA CHICA ==========
$conn_caja_chica = new mysqli('localhost', 'u188616411_cajachica', 'Cajachica#10-', 'u188616411_cajachica');

if ($conn_caja_chica->connect_error) {
    die("Error de conexión con Caja Chica: " . $conn_caja_chica->connect_error);
}

// ========== RECOPILAR DATOS DE PASAJES DE CAJA CHICA ==========
$datos_pasajes = [];
$proyectos_procesados = [];

if ($proyecto == 'todos') {
    $proyectos_procesados = array_keys($proyectos);
} else {
    $proyectos_procesados = [$proyecto];
}

foreach ($proyectos_procesados as $proj_key) {
    $conn = getConexion($proj_key, $proyectos);
    
    if ($conn) {
        // ========== QUERY PARA OBTENER SOLO EGRESOS DE CAJA CHICA ==========
        $sql = "SELECT 
                    e.id,
                    e.fecha,
                    e.responsable,
                    e.categoria,
                    e.monto,
                    e.descripcion,
                    e.motivo_viaje,
                    e.destino_viaje,
                    e.monto_viaje,
                    e.fecha_salida,
                    e.fecha_retorno,
                    e.observaciones_viaje,
                    '$proj_key' as proyecto_key
                FROM egresos e
                WHERE (
                    e.categoria LIKE '%pasajes%' 
                    OR e.categoria LIKE '%pasaje%'
                    OR e.categoria LIKE '%movilidad%'
                    OR e.motivo_viaje IS NOT NULL
                    OR e.destino_viaje IS NOT NULL
                )";
        
        $where_conditions = [];
        
        // Filtro de fechas
        if (!empty($fecha_desde) && !empty($fecha_hasta)) {
            $where_conditions[] = "e.fecha BETWEEN '" . mysqli_real_escape_string($conn, $fecha_desde) . "' 
                                   AND '" . mysqli_real_escape_string($conn, $fecha_hasta) . "'";
        }
        
        // Filtro de responsable (con búsqueda flexible)
if (!empty($responsable)) {
    $responsable_limpio = mysqli_real_escape_string($conn, $responsable);
    
    $where_conditions[] = "(
        LOWER(TRIM(e.responsable)) = LOWER(TRIM('$responsable_limpio'))
        OR LOWER(TRIM(e.responsable)) LIKE LOWER(CONCAT('%', TRIM('$responsable_limpio'), '%'))
        OR UPPER(TRIM(e.responsable)) = UPPER(TRIM('$responsable_limpio'))
        OR e.responsable REGEXP CONCAT('[[:<:]]', '$responsable_limpio', '[[:>:]]')
    )";
}
        if (!empty($where_conditions)) {
            $sql .= " AND " . implode(" AND ", $where_conditions);
        }
        
        $sql .= " ORDER BY e.fecha DESC, e.responsable ASC";
        
        $result = $conn->query($sql);
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                // ========== VERIFICAR SI ESTE EGRESO FUE REGISTRADO CON CAJA CHICA ==========
                $egreso_id = $row['id'];
                
                // Buscar en detalle_gastos_asignacion
                $stmt_verif = $conn_caja_chica->prepare("
                    SELECT dga.id, dga.asignacion_id, ar.responsable
                    FROM detalle_gastos_asignacion dga
                    INNER JOIN asignaciones_responsables ar ON dga.asignacion_id = ar.id
                    WHERE dga.egreso_id = ?
                    AND dga.proyecto_bd = ?
                    AND LOWER(TRIM(ar.responsable)) = LOWER(TRIM(?))
                    LIMIT 1
                ");
                
                $stmt_verif->bind_param("iss", $egreso_id, $proj_key, $row['responsable']);
                $stmt_verif->execute();
                $result_verif = $stmt_verif->get_result();
                
                // ✅ SOLO AGREGAR SI EXISTE EN CAJA CHICA
                if ($result_verif->num_rows > 0) {
                    $row['proyecto_nombre'] = $proyectos[$proj_key]['nombre'];
                    $row['fuente'] = 'Caja Chica Asignada';
                    $datos_pasajes[] = $row;
                }
                
                $stmt_verif->close();
            }
        }
        
        $conn->close();
    }
}

$conn_caja_chica->close();

if (empty($datos_pasajes)) {
    $mensaje_error = "No se encontraron registros de pasajes de Caja Chica para exportar.\n\n";
    
    if (!empty($responsable)) {
        $mensaje_error .= "📌 Responsable buscado: " . strtoupper($responsable) . "\n";
    }
    
    $mensaje_error .= "📅 Periodo: " . date('d/m/Y', strtotime($fecha_desde)) . " - " . date('d/m/Y', strtotime($fecha_hasta)) . "\n\n";
    $mensaje_error .= "✅ Verifica que:\n";
    $mensaje_error .= "   • Los pasajes se hayan registrado con Caja Chica Asignada\n";
    $mensaje_error .= "   • El nombre del responsable sea exacto\n";
    $mensaje_error .= "   • Las fechas incluyan los registros que buscas";
    
    die($mensaje_error);
}

// ========== GENERAR EXCEL ==========
$filename = 'Planilla_Pasajes_CajaChica_' . ($es_admin && empty($responsable) ? 'TODOS' : strtoupper($responsable)) . '_' . date('Y-m-d_His') . '.xls';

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
        th { background-color: #4ECDC4; color: white; font-weight: bold; text-align: center; }
        .header { background-color: #D4F1F4; font-weight: bold; font-size: 14pt; text-align: center; }
        .subheader { background-color: #B2EBEF; font-weight: bold; font-size: 11pt; text-align: center; }
        .total { background-color: #80DEEA; font-weight: bold; font-size: 12pt; }
        .info { font-weight: bold; background-color: #E8F8F5; }
        .number { text-align: right; }
        .firma { text-align: center; height: 40px; vertical-align: middle; }
        .fuente { background-color: #B2EBEF; font-style: italic; color: #00838F; }
    </style>
</head>
<body>

<table>
    <tr>
        <td colspan="7" class="header">PLANILLA POR GASTO DE MOVILIDAD - CAJA CHICA ASIGNADA</td>
    </tr>
    <tr>
        <td colspan="7" class="subheader">🏦 GASTOS REGISTRADOS CON BILLETERA DE CAJA CHICA</td>
    </tr>
    <tr><td colspan="7">&nbsp;</td></tr>
    <tr>
        <td class="info">Razón Social:</td>
        <td colspan="3">LEON GRUP S.A.C</td>
        <td class="info">Fecha de Emisión:</td>
        <td colspan="2"><?php echo date('d-M-y'); ?></td>
    </tr>
    <tr>
        <td class="info">RUC:</td>
        <td colspan="3">20612276611</td>
        <td class="info">Hora de Emisión:</td>
        <td colspan="2"><?php echo date('H:i'); ?></td>
    </tr>
    <tr>
        <td class="info">PERIODO:</td>
        <td colspan="6"><?php echo strtoupper(date('F', strtotime($fecha_desde))) . ' ' . date('Y', strtotime($fecha_desde)); ?></td>
    </tr>
    <tr>
        <td class="info">RESPONSABLE:</td>
        <td colspan="6"><?php echo $titulo_responsable; ?></td>
    </tr>
    <tr>
        <td class="info">FUENTE:</td>
        <td colspan="6" class="fuente">CAJA CHICA ASIGNADA (Billetera Personal)</td>
    </tr>
    <tr><td colspan="7">&nbsp;</td></tr>
    
    <!-- ENCABEZADOS -->
    <tr>
        <th>Día</th>
        <th>Mes</th>
        <th>Año</th>
        <th>Motivo</th>
        <th>Destino</th>
        <th>Viaje (S/)</th>
        <th>Gasto Trabajador (S/)</th>
        <th>Firma</th>
    </tr>
    
    <?php
    $total_viajes = 0;
    $total_gastado = 0;
    
    foreach ($datos_pasajes as $pasaje) {
        $fecha_gasto = strtotime($pasaje['fecha']);
        $dia = date('d', $fecha_gasto);
        $mes = date('m', $fecha_gasto);
        $anio = date('Y', $fecha_gasto);
        
        echo '<tr>';
        echo '<td>' . $dia . '</td>';
        echo '<td>' . $mes . '</td>';
        echo '<td>' . $anio . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['motivo_viaje'] ?? $pasaje['descripcion'] ?? 'PTS') . '</td>';
        echo '<td>' . htmlspecialchars($pasaje['destino_viaje'] ?? 'No especificado') . '</td>';
        echo '<td class="number">S/ ' . number_format(floatval($pasaje['monto_viaje'] ?? $pasaje['monto']), 2) . '</td>';
        echo '<td class="number">S/ ' . number_format(floatval($pasaje['monto']), 2) . '</td>';
        echo '<td class="firma">&nbsp;</td>';
        echo '</tr>';
        
        $total_viajes += floatval($pasaje['monto_viaje'] ?? $pasaje['monto']);
        $total_gastado += floatval($pasaje['monto']);
    }
    ?>
    
    <!-- TOTAL -->
    <tr class="total">
        <td colspan="5" style="text-align: right;">TOTAL GENERAL (CAJA CHICA):</td>
        <td class="number">S/ <?php echo number_format($total_viajes, 2); ?></td>
        <td class="number">S/ <?php echo number_format($total_gastado, 2); ?></td>
        <td>&nbsp;</td>
    </tr>
    
    <!-- PIE DE PÁGINA -->
    <tr><td colspan="7">&nbsp;</td></tr>
    <tr>
        <td colspan="7" style="font-size: 9pt; color: #666; text-align: center;">
            ✅ Este reporte incluye SOLO los gastos de pasajes registrados con CAJA CHICA ASIGNADA<br>
            📊 Para ver pasajes de Caja Personal, use el reporte correspondiente
        </td>
    </tr>
</table>

</body>
</html>
<?php
exit;
?>