<?php
require_once 'verificar_permisos.php';

$servername = "localhost";
    $username = "u188616411_estancia";
    $password = "Estanci4_proyec@";
    $dbname = "u188616411_estancia";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Configuración de la zona horaria
date_default_timezone_set('America/Lima');

// DEFINICIÓN DE CATEGORÍAS PRINCIPALES Y SUBCATEGORÍAS (mismo que en el archivo principal)
$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
        'color' => '--marketing-color',
        'icon' => 'fas fa-bullhorn'
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo'],
        'color' => '--administrativo-color',
        'icon' => 'fas fa-briefcase'
    ],
    'Ventas' => [
        'subcategorias' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación'],
        'color' => '--ventas-color',
        'icon' => 'fas fa-handshake'
    ],
    'Terreno' => [
        'subcategorias' => ['Costo de Terreno'],
        'color' => '--terreno-color',
        'icon' => 'fas fa-map-marked-alt'
    ],
    'Proyectos' => [
        'subcategorias' => ['Operativos', 'Pasajes Proyectos'],
        'color' => '--proyectos-color',
        'icon' => 'fas fa-project-diagram'
    ],
    'Otros' => [
        'subcategorias' => ['Otros'],
        'color' => '--otros-color',
        'icon' => 'fas fa-ellipsis-h'
    ]
];

// Función para obtener la categoría principal de una subcategoría
function obtenerCategoriaPrincipal($subcategoria, $categorias_principales) {
    foreach ($categorias_principales as $principal => $info) {
        if (in_array($subcategoria, $info['subcategorias'])) {
            return $principal;
        }
    }
    return 'Otros';
}

// Función para formatear montos en soles
function formatoSoles($monto) {
    return 'S/. ' . number_format($monto, 2);
}

// Obtener filtros de la URL
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$categoria_principal_filtro = isset($_GET['categoria_principal']) ? $_GET['categoria_principal'] : '';
$mes_filtro = isset($_GET['mes']) ? $_GET['mes'] : '';
$anio_filtro = isset($_GET['anio']) ? $_GET['anio'] : '';

// Construir WHERE clause con múltiples filtros
$where_conditions = [];

if ($categoria_filtro) {
    $where_conditions[] = "categoria = '" . mysqli_real_escape_string($conn, $categoria_filtro) . "'";
} elseif ($categoria_principal_filtro && isset($categorias_principales[$categoria_principal_filtro])) {
    $subcategorias = $categorias_principales[$categoria_principal_filtro]['subcategorias'];
    $subcategorias_escaped = array_map(function($cat) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $cat) . "'";
    }, $subcategorias);
    $where_conditions[] = "categoria IN (" . implode(',', $subcategorias_escaped) . ")";
}

if ($mes_filtro && $anio_filtro) {
    $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro) . " AND YEAR(fecha) = " . intval($anio_filtro);
} elseif ($mes_filtro) {
    $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
} elseif ($anio_filtro) {
    $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Obtener egresos con filtros
$sql = "SELECT e.*, COUNT(a.id) as total_archivos 
        FROM egresos e 
        LEFT JOIN archivo_egresos a ON e.id = a.egreso_id 
        $where_clause 
        GROUP BY e.id 
        ORDER BY e.fecha DESC";
$result = $conn->query($sql);

// Calcular total general
$sql_total_general = "SELECT SUM(monto) as total FROM egresos $where_clause";
$result_total_general = $conn->query($sql_total_general);
$total_general = $result_total_general->fetch_assoc()['total'] ?? 0;

// Crear nombre del archivo
$nombre_archivo = 'Egresos_' . date('Y-m-d_H-i-s');
if ($categoria_principal_filtro) {
    $nombre_archivo .= '_' . str_replace(' ', '_', $categoria_principal_filtro);
}
if ($categoria_filtro) {
    $nombre_archivo .= '_' . str_replace(' ', '_', $categoria_filtro);
}
if ($mes_filtro && $anio_filtro) {
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    $nombre_archivo .= '_' . $meses[$mes_filtro] . '_' . $anio_filtro;
} elseif ($anio_filtro) {
    $nombre_archivo .= '_' . $anio_filtro;
}
$nombre_archivo .= '.xls';

// Configurar headers para descarga de Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombre_archivo\"");
header("Pragma: no-cache");
header("Expires: 0");

// Comenzar el contenido del archivo Excel
echo "\xEF\xBB\xBF"; // BOM para UTF-8
?>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        .header {
            font-weight: bold;
            font-size: 16px;
            color: #2c3e50;
        }
        .subheader {
            font-weight: bold;
            font-size: 14px;
            color: #34495e;
        }
        .total {
            font-weight: bold;
            color: #e74c3c;
        }
        .categoria {
            font-weight: bold;
        }
        .numero {
            mso-number-format: "#,##0.00";
        }
        .fecha {
            mso-number-format: "dd/mm/yyyy";
        }
    </style>
</head>
<body>
    <table border="1">
        <!-- Encabezado del reporte -->
        <tr>
            <td colspan="7" class="header">SISTEMA DE GESTIÓN DE EGRESOS</td>
        </tr>
        <tr>
            <td colspan="7" class="subheader">Reporte generado el: <?php echo date('d/m/Y H:i:s'); ?></td>
        </tr>
        <?php if ($categoria_principal_filtro || $categoria_filtro || $mes_filtro || $anio_filtro): ?>
        <tr>
            <td colspan="7" class="subheader">
                Filtros aplicados: 
                <?php 
                $filtros = [];
                if ($categoria_principal_filtro) $filtros[] = "Cat. Principal: $categoria_principal_filtro";
                if ($categoria_filtro) $filtros[] = "Subcategoría: $categoria_filtro";
                if ($mes_filtro && $anio_filtro) {
                    $meses = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 
                             7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];
                    $filtros[] = "Período: {$meses[$mes_filtro]} $anio_filtro";
                } elseif ($anio_filtro) {
                    $filtros[] = "Año: $anio_filtro";
                }
                echo implode(' | ', $filtros);
                ?>
            </td>
        </tr>
        <?php endif; ?>
        <tr>
            <td colspan="7" class="total">TOTAL GENERAL: <?php echo formatoSoles($total_general); ?></td>
        </tr>
        <tr><td colspan="7"></td></tr>
        
        <!-- Encabezados de columnas -->
        <tr style="background-color: #3498db; color: white; font-weight: bold;">
            <td>FECHA</td>
            <td>CATEGORÍA PRINCIPAL</td>
            <td>SUBCATEGORÍA</td>
            <td>MONTO (S/.)</td>
            <td>DESCRIPCIÓN</td>
            <td>ARCHIVOS</td>
            <td>FECHA REGISTRO</td>
        </tr>
        
        <!-- Datos de egresos -->
        <?php 
        if ($result && $result->num_rows > 0):
            while ($row = $result->fetch_assoc()): 
                $cat_principal = obtenerCategoriaPrincipal($row['categoria'], $categorias_principales);
        ?>
        <tr>
            <td class="fecha"><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></td>
            <td class="categoria"><?php echo $cat_principal; ?></td>
            <td><?php echo $row['categoria']; ?></td>
            <td class="numero"><?php echo number_format($row['monto'], 2); ?></td>
            <td><?php echo htmlspecialchars($row['descripcion'] ?: 'Sin descripción'); ?></td>
            <td><?php echo $row['total_archivos'] . ' archivo(s)'; ?></td>
            <td class="fecha"><?php echo date('d/m/Y H:i', strtotime($row['fecha'])); ?></td>
        </tr>
        <?php 
            endwhile;
        else:
        ?>
        <tr>
            <td colspan="7" style="text-align: center; font-style: italic;">No hay egresos registrados con los filtros aplicados</td>
        </tr>
        <?php endif; ?>
        
        <!-- Fila de total -->
        <tr style="background-color: #ecf0f1; font-weight: bold;">
            <td colspan="3">TOTAL:</td>
            <td class="numero total"><?php echo number_format($total_general, 2); ?></td>
            <td colspan="3"></td>
        </tr>
    </table>

    <!-- Resumen por categorías principales -->
    <?php 
    // Calcular totales por categoría principal
    $totales_principales = [];
    foreach ($categorias_principales as $principal => $info) {
        $subcategorias = $info['subcategorias'];
        $subcategorias_escaped = array_map(function($cat) use ($conn) {
            return "'" . mysqli_real_escape_string($conn, $cat) . "'";
        }, $subcategorias);
        
        $where_principal = $where_clause ? 
            $where_clause . " AND categoria IN (" . implode(',', $subcategorias_escaped) . ")" :
            "WHERE categoria IN (" . implode(',', $subcategorias_escaped) . ")";
            
        $sql_principal = "SELECT SUM(monto) as total FROM egresos $where_principal";
        $result_principal = $conn->query($sql_principal);
        $total = $result_principal->fetch_assoc()['total'] ?? 0;
        
        if ($total > 0) {
            $totales_principales[$principal] = $total;
        }
    }
    
    if (!empty($totales_principales)):
    ?>
    
    <br><br>
    <table border="1">
        <tr>
            <td colspan="3" class="header">RESUMEN POR CATEGORÍAS PRINCIPALES</td>
        </tr>
        <tr style="background-color: #34495e; color: white; font-weight: bold;">
            <td>CATEGORÍA PRINCIPAL</td>
            <td>MONTO (S/.)</td>
            <td>PORCENTAJE</td>
        </tr>
        <?php foreach ($totales_principales as $categoria => $total): ?>
        <tr>
            <td class="categoria"><?php echo $categoria; ?></td>
            <td class="numero"><?php echo number_format($total, 2); ?></td>
            <td><?php echo $total_general > 0 ? number_format(($total / $total_general) * 100, 1) . '%' : '0%'; ?></td>
        </tr>
        <?php endforeach; ?>
        <tr style="background-color: #ecf0f1; font-weight: bold;">
            <td>TOTAL GENERAL:</td>
            <td class="numero total"><?php echo number_format($total_general, 2); ?></td>
            <td>100.0%</td>
        </tr>
    </table>
    <?php endif; ?>

</body>
</html>

<?php
$conn->close();
exit();
?>