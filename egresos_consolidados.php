<?php
require_once "verificar_permisos.php";

// ===== CONFIGURACIÓN DE BASES DE DATOS =====
$databases = [
    "victor" => [
        "name" => "Residencial Victor Campos",
        "servername" => "localhost",
        "username" => "u188616411_victor",
        "password" => "Piero2007-",
        "dbname" => "u188616411_victor",
        "color" => "#e74c3c",
    ],
    "hogar" => [
        "name" => "Residencial Mi Hogar",
        "servername" => "localhost",
        "username" => "u188616411_hogar",
        "password" => "Piero2007-",
        "dbname" => "u188616411_hogar",
        "color" => "#e67e22",
    ],
    "aurora" => [
        "name" => "Residencial Aurora",
        "servername" => "localhost",
        "username" => "u188616411_aurora",
        "password" => "Piero2007-",
        "dbname" => "u188616411_aurora",
        "color" => "#9b59b6",
    ],
    "colina" => [
        "name" => "Residencial La Colina",
        "servername" => "localhost",
        "username" => "u188616411_colina",
        "password" => "Piero2007-",
        "dbname" => "u188616411_colina",
        "color" => "#1abc9c",
    ],
    "bosque" => [
        "name" => "Residencial El Bosque",
        "servername" => "localhost",
        "username" => "u188616411_bosque",
        "password" => "Piero2007-",
        "dbname" => "u188616411_bosque",
        "color" => "#27ae60",
    ],
    "amelia" => [
        "name" => "Residencial Amelia",
        "servername" => "localhost",
        "username" => "u188616411_amelia",
        "password" => "Piero2007-",
        "dbname" => "u188616411_amelia",
        "color" => "#E91E8C",
    ],
    "veliz" => [
        "name" => "Residencial Veliz",
        "servername" => "localhost",
        "username" => "u188616411_veliz",
        "password" => "Piero2007-",
        "dbname" => "u188616411_veliz",
        "color" => "#3498db",
    ],
    "trujillo" => [
        "name" => "Residencial Trujillo",
        "servername" => "localhost",
        "username" => "u188616411_trujillo",
        "password" => "Piero2007-",
        "dbname" => "u188616411_trujillo",
        "color" => "#f39c12",
    ],
    "ignacio" => [
        "name" => "Residencial San Ignacio",
        "servername" => "localhost",
        "username" => "u188616411_ignacio",
        "password" => "Piero2007-",
        "dbname" => "u188616411_ignacio",
        "color" => "#2c3e50",
    ],
];

// DEFINICIÓN DE CATEGORÍAS PRINCIPALES Y SUBCATEGORÍAS
// DEFINICIÓN DE CATEGORÍAS PRINCIPALES Y SUBCATEGORÍAS
$categorias_principales = [
    "Marketing" => [
        "subcategorias" => [
            "Marketing Digital",
            "Marketing Físico",
            "Merchandising",
            "Pasajes Marketing",
        ],
        "color" => "#e74c3c",
        "icon" => "fas fa-bullhorn",
    ],
    "Administrativo" => [
        "subcategorias" => [
            "Administrativos",
            "Tour Inmobiliario",
            "Gasto Fijo",
            "Ferias Inmobiliarias",
            "Planilla",
            "Pasajes Administrativo",
            "Desistimientos",
        ],
        "color" => "#3498db",
        "icon" => "fas fa-briefcase",
    ],
    "Ventas" => [
        "subcategorias" => [
            "Comisión",
            "Movilidad",
            "Pasajes Ventas",
            "Viáticos",
            "Alimentación",
        ],
        "color" => "#2ecc71",
        "icon" => "fas fa-handshake",
    ],
    "Terreno" => [
        "subcategorias" => ["Costo de Terreno"],
        "color" => "#f39c12",
        "icon" => "fas fa-map-marked-alt",
    ],
    "Proyectos" => [
        "subcategorias" => ["Operativos", "Pasajes Proyectos"],
        "color" => "#9b59b6",
        "icon" => "fas fa-project-diagram",
    ],
    "Otros" => [
        "subcategorias" => ["Otros"],
        "color" => "#7f8c8d",
        "icon" => "fas fa-ellipsis-h",
    ],
    "Sunat" => [
        "subcategorias" => ["AFP-NETA", "NPS-RENTA", "NPS-ESSALUD"],
        "color" => "#dc3545",
        "icon" => "fas fa-landmark",
    ],
    "Oficina" => [
        // ← AGREGAR ESTO
        "subcategorias" => [
            "Oficina",
            "Pasajes Oficina",
            "Servicio a Terceros",
        ],
        "color" => "#16a085",
        "icon" => "fas fa-building",
    ],
];

// Zona horaria
date_default_timezone_set("America/Lima");

// Filtros
$categoria_principal_filtro = isset($_GET["categoria_principal"])
    ? $_GET["categoria_principal"]
    : "";
$categoria_filtro = isset($_GET["categoria"]) ? $_GET["categoria"] : "";
$proyecto_filtro = isset($_GET["proyecto"]) ? $_GET["proyecto"] : "";
$mes_filtro = isset($_GET["mes"]) ? $_GET["mes"] : "";
$anio_filtro = isset($_GET["anio"]) ? $_GET["anio"] : "";

// Función para conectar a base de datos
function conectarDB($config)
{
    $conn = new mysqli(
        $config["servername"],
        $config["username"],
        $config["password"],
        $config["dbname"],
    );
    if ($conn->connect_error) {
        return null;
    }
    $conn->set_charset("utf8");
    return $conn;
}

// NUEVA FUNCIÓN: Obtener egresos detallados de una subcategoría específica
function obtenerEgresosDetallados(
    $databases,
    $categoria_especifica,
    $mes_filtro,
    $anio_filtro,
    $proyecto_filtro,
) {
    $egresos_detallados = [];

    foreach ($databases as $dbKey => $config) {
        if ($proyecto_filtro && $proyecto_filtro != $dbKey) {
            continue;
        }

        $conn = conectarDB($config);
        if (!$conn) {
            continue;
        }

        $where_conditions = [
            "categoria = '" .
            mysqli_real_escape_string($conn, $categoria_especifica) .
            "'",
        ];

        if ($mes_filtro && $anio_filtro) {
            $where_conditions[] =
                "MONTH(fecha) = " .
                intval($mes_filtro) .
                " AND YEAR(fecha) = " .
                intval($anio_filtro);
        } elseif ($mes_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
        } elseif ($anio_filtro) {
            $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
        }

        $where_clause = "WHERE " . implode(" AND ", $where_conditions);

        // Obtener egresos con conteo de archivos
        $sql = "SELECT e.*, COUNT(a.id) as total_archivos, '$dbKey' as proyecto_key, '{$config["name"]}' as proyecto_nombre, '{$config["color"]}' as proyecto_color
                FROM egresos e
                LEFT JOIN archivo_egresos a ON e.id = a.egreso_id
                $where_clause
                GROUP BY e.id
                ORDER BY e.fecha DESC";

        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $egresos_detallados[] = $row;
            }
        }

        $conn->close();
    }

    return $egresos_detallados;
}

// NUEVA FUNCIÓN: Obtener archivos de un egreso específico
function obtenerArchivosEgreso($databases, $egreso_id, $proyecto_key)
{
    if (!isset($databases[$proyecto_key])) {
        return [];
    }

    $conn = conectarDB($databases[$proyecto_key]);
    if (!$conn) {
        return [];
    }

    $sql =
        "SELECT * FROM archivo_egresos WHERE egreso_id = ? ORDER BY fecha_subida DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $egreso_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $archivos = [];
    while ($row = $result->fetch_assoc()) {
        $archivos[] = $row;
    }

    $stmt->close();
    $conn->close();

    return $archivos;
}

// Función para obtener totales por categoría principal de todos los proyectos
function obtenerTotalesPrincipales(
    $databases,
    $categorias_principales,
    $mes_filtro,
    $anio_filtro,
    $proyecto_filtro,
) {
    $totales = [];

    foreach ($categorias_principales as $principal => $info) {
        $total = 0;

        foreach ($databases as $dbKey => $config) {
            if ($proyecto_filtro && $proyecto_filtro != $dbKey) {
                continue;
            }

            $conn = conectarDB($config);
            if (!$conn) {
                continue;
            }

            $subcategorias = $info["subcategorias"];
            $subcategorias_escaped = array_map(function ($cat) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $cat) . "'";
            }, $subcategorias);

            $where_conditions = [
                "categoria IN (" . implode(",", $subcategorias_escaped) . ")",
            ];

            if ($mes_filtro && $anio_filtro) {
                $where_conditions[] =
                    "MONTH(fecha) = " .
                    intval($mes_filtro) .
                    " AND YEAR(fecha) = " .
                    intval($anio_filtro);
            } elseif ($mes_filtro) {
                $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
            } elseif ($anio_filtro) {
                $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
            }

            $where_clause = "WHERE " . implode(" AND ", $where_conditions);

            $sql = "SELECT SUM(monto) as total FROM egresos $where_clause";
            $result = $conn->query($sql);

            if ($result) {
                $row = $result->fetch_assoc();
                $total += $row["total"] ?? 0;
            }

            $conn->close();
        }

        $totales[$principal] = $total;
    }

    return $totales;
}

// Función para obtener totales por subcategoría
function obtenerTotalesSubcategorias(
    $databases,
    $categorias_principales,
    $mes_filtro,
    $anio_filtro,
    $proyecto_filtro,
    $categoria_principal_filtro = "",
) {
    $totales = [];

    foreach ($databases as $dbKey => $config) {
        if ($proyecto_filtro && $proyecto_filtro != $dbKey) {
            continue;
        }

        $conn = conectarDB($config);
        if (!$conn) {
            continue;
        }

        $where_conditions = [];

        if (
            $categoria_principal_filtro &&
            isset($categorias_principales[$categoria_principal_filtro])
        ) {
            $subcategorias =
                $categorias_principales[$categoria_principal_filtro][
                    "subcategorias"
                ];
            $subcategorias_escaped = array_map(function ($cat) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $cat) . "'";
            }, $subcategorias);
            $where_conditions[] =
                "categoria IN (" . implode(",", $subcategorias_escaped) . ")";
        }

        if ($mes_filtro && $anio_filtro) {
            $where_conditions[] =
                "MONTH(fecha) = " .
                intval($mes_filtro) .
                " AND YEAR(fecha) = " .
                intval($anio_filtro);
        } elseif ($mes_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
        } elseif ($anio_filtro) {
            $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
        }

        $where_clause = !empty($where_conditions)
            ? "WHERE " . implode(" AND ", $where_conditions)
            : "";

        $sql = "SELECT categoria, SUM(monto) as total FROM egresos $where_clause GROUP BY categoria";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categoria = trim($row["categoria"]);
                if (!isset($totales[$categoria])) {
                    $totales[$categoria] = 0;
                }
                $totales[$categoria] += $row["total"];
            }
        }

        $conn->close();
    }

    return $totales;
}

// Función para obtener totales por proyecto
function obtenerTotalesPorProyecto($databases, $mes_filtro, $anio_filtro)
{
    $totales = [];

    foreach ($databases as $dbKey => $config) {
        $conn = conectarDB($config);
        if (!$conn) {
            continue;
        }

        $where_conditions = [];

        if ($mes_filtro && $anio_filtro) {
            $where_conditions[] =
                "MONTH(fecha) = " .
                intval($mes_filtro) .
                " AND YEAR(fecha) = " .
                intval($anio_filtro);
        } elseif ($mes_filtro) {
            $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
        } elseif ($anio_filtro) {
            $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
        }

        $where_clause = !empty($where_conditions)
            ? "WHERE " . implode(" AND ", $where_conditions)
            : "";

        $sql = "SELECT SUM(monto) as total FROM egresos $where_clause";
        $result = $conn->query($sql);

        if ($result) {
            $row = $result->fetch_assoc();
            $totales[$dbKey] = [
                "nombre" => $config["name"],
                "total" => $row["total"] ?? 0,
                "color" => $config["color"],
            ];
        }

        $conn->close();
    }

    return $totales;
}

// Obtener totales
$totales_principales = obtenerTotalesPrincipales(
    $databases,
    $categorias_principales,
    $mes_filtro,
    $anio_filtro,
    $proyecto_filtro,
);
$totales_subcategorias = obtenerTotalesSubcategorias(
    $databases,
    $categorias_principales,
    $mes_filtro,
    $anio_filtro,
    $proyecto_filtro,
    $categoria_principal_filtro,
);
$totales_proyectos = obtenerTotalesPorProyecto(
    $databases,
    $mes_filtro,
    $anio_filtro,
);

$total_general = array_sum($totales_principales);

// NUEVO: Si hay un filtro de categoría específica, obtener los egresos detallados
$egresos_detallados = [];
if ($categoria_filtro) {
    $egresos_detallados = obtenerEgresosDetallados(
        $databases,
        $categoria_filtro,
        $mes_filtro,
        $anio_filtro,
        $proyecto_filtro,
    );
}

// Obtener años disponibles
$anios_disponibles = [];
foreach ($databases as $dbKey => $config) {
    $conn = conectarDB($config);
    if (!$conn) {
        continue;
    }

    $sql =
        "SELECT DISTINCT YEAR(fecha) as anio FROM egresos ORDER BY anio DESC";
    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if (!in_array($row["anio"], $anios_disponibles)) {
                $anios_disponibles[] = $row["anio"];
            }
        }
    }

    $conn->close();
}
sort($anios_disponibles);
$anios_disponibles = array_reverse($anios_disponibles);

// Función para formatear montos
function formatoSoles($monto)
{
    return "S/. " . number_format($monto, 2);
}

// Función para obtener nombre del mes
function getNombreMes($numero)
{
    $meses = [
        1 => "Enero",
        2 => "Febrero",
        3 => "Marzo",
        4 => "Abril",
        5 => "Mayo",
        6 => "Junio",
        7 => "Julio",
        8 => "Agosto",
        9 => "Septiembre",
        10 => "Octubre",
        11 => "Noviembre",
        12 => "Diciembre",
    ];
    return $meses[$numero] ?? "";
}

// Función para obtener la categoría principal de una subcategoría
function obtenerCategoriaPrincipal($subcategoria, $categorias_principales)
{
    foreach ($categorias_principales as $principal => $info) {
        if (in_array($subcategoria, $info["subcategorias"])) {
            return $principal;
        }
    }
    return "Otros";
}

// Función para formatear tamaño de archivo
function formatearTamano($bytes)
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . " MB";
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . " KB";
    } else {
        return $bytes . " bytes";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Egresos Consolidados - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="bc-design.css">

    <style>
        :root {
            --primary-blue: #E91E8C;
            --secondary-blue: #D91E6C;
            --light-blue: #F5B3D9;
            --accent-blue: #8B4789;
            --dark-blue: #6B2F6B;
            --background: linear-gradient(135deg, #fff0f8 0%, #F5B3D9 30%, #f5f7fa 100%);
            --card-bg: rgba(255, 255, 255, 0.95);
            --card-shadow: 0 10px 40px rgba(233, 30, 140, 0.1);
            --card-shadow-hover: 0 20px 60px rgba(233, 30, 140, 0.15);
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --border-radius: 20px;
            --border-radius-sm: 12px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--background);
            min-height: 100vh;
            padding-top: 100px;
            color: var(--text-primary);
            overflow-x: hidden;
        }

        /* Header */
        .modern-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid rgba(233, 30, 140, 0.1);
            transition: var(--transition);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-radius: var(--border-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .logo-text {
            font-size: 24px;
            font-weight: 800;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn-back {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(233, 30, 140, 0.4);
            color: white;
        }

        /* Page Title */
        .page-title {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-title h1 {
            font-size: clamp(28px, 5vw, 48px);
            font-weight: 800;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 18px;
            font-weight: 400;
        }

        /* Filter Section */
        .filter-section {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(240, 249, 255, 0.8));
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
            position: relative;
        }

        .filter-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #e74c3c, #c0392b);
        }

        .filter-controls {
            display: flex;
            align-items: end;
            gap: 15px;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .form-select {
            border: 2px solid var(--light-blue);
            border-radius: var(--border-radius-sm);
            padding: 12px 16px;
            font-weight: 500;
            background: white;
            color: var(--text-primary);
            font-size: 15px;
            width: 100%;
            transition: var(--transition);
        }

        .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.1);
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border: none;
            padding: 12px 24px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            color: white;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
            cursor: pointer;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(231, 76, 60, 0.4);
        }

        .btn-clear {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            border: none;
            padding: 12px 24px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            color: white;
            transition: var(--transition);
            cursor: pointer;
        }

        .btn-clear:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(149, 165, 166, 0.4);
        }

        /* Dashboard Principal */
        .dashboard-principal {
            margin-bottom: 40px;
        }

        .stats-grid-principal {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card-principal {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            text-align: center;
            transition: var(--transition);
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .stat-card-principal:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow-hover);
            border-color: var(--primary-blue);
        }

        .stat-icon-principal {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .stat-title-principal {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--text-primary);
        }

        .stat-value-principal {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .stat-subcategorias {
            font-size: 0.9rem;
            color: var(--text-secondary);
            font-style: italic;
        }

        /* Detalle Subcategorías */
        .detalle-subcategorias {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }

        .detalle-subcategorias h3 {
            color: var(--text-primary);
            margin-bottom: 25px;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .stats-grid-subcategorias {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .stat-card-subcategoria {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), rgba(233, 30, 140, 0.02));
            border-radius: var(--border-radius-sm);
            padding: 20px;
            text-align: center;
            transition: var(--transition);
            border: 1px solid rgba(233, 30, 140, 0.1);
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .stat-card-subcategoria:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.1);
        }

        .stat-icon-subcategoria {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-title-subcategoria {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-value-subcategoria {
            font-size: 1.5rem;
            font-weight: 800;
        }

        /* Proyectos Section */
        .proyectos-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }

        .proyectos-section h3 {
            color: var(--text-primary);
            margin-bottom: 25px;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .proyectos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .proyecto-card {
            background: white;
            border-radius: var(--border-radius-sm);
            padding: 20px;
            border-left: 5px solid;
            transition: var(--transition);
            cursor: pointer;
        }

        .proyecto-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .proyecto-nombre {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .proyecto-monto {
            font-size: 1.5rem;
            font-weight: 800;
        }

        /* Charts */
        .chart-container {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }

        .chart-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-wrapper {
            position: relative;
            height: 400px;
        }

        /* NUEVO: Estilos para la tabla de egresos detallados */
        .egresos-detallados-section {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--card-shadow);
        }

        .egresos-detallados-section h3 {
            color: var(--text-primary);
            margin-bottom: 25px;
            font-size: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-responsive {
            overflow-x: auto;
            border-radius: var(--border-radius-sm);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: var(--border-radius-sm);
            overflow: hidden;
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
        }

        .table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }

        .table tbody tr:hover {
            background-color: rgba(233, 30, 140, 0.05);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        .proyecto-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
        }

        .badge-archivos {
            background: #10b981;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            display: inline-block;
            margin-bottom: 5px;
        }

        .archivos-lista {
            margin-top: 5px;
            font-size: 0.85rem;
        }

        .archivo-item {
            margin-bottom: 3px;
        }

        .archivo-link {
            color: var(--primary-blue);
            text-decoration: none;
            margin-right: 5px;
        }

        .archivo-link:hover {
            text-decoration: underline;
        }

        .sin-archivos {
            color: #95a5a6;
            font-style: italic;
            font-size: 0.9rem;
        }

        .back-button-section {
            margin-bottom: 20px;
        }

        .btn-back-filter {
            background: linear-gradient(135deg, #8B4789, #8b5cf6);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(139, 71, 137, 0.4);
            color: white;
        }
.btn-excel {
    background: linear-gradient(135deg, #10b981, #059669);
    border: none;
    padding: 12px 24px;
    border-radius: var(--border-radius-sm);
    font-weight: 600;
    color: white;
    transition: var(--transition);
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-excel:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
    color: white;
}
        /* Responsive */
        @media (max-width: 768px) {
            body { padding-top: 80px; }

            .stats-grid-principal,
            .stats-grid-subcategorias,
            .proyectos-grid {
                grid-template-columns: 1fr;
            }

            .filter-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .form-group {
                width: 100%;
            }

            .table {
                font-size: 0.85rem;
            }

            .table th,
            .table td {
                padding: 10px;
            }
        }

        /* ── BC Design overrides ── */
        body { background: linear-gradient(135deg,#FFF5FB,#FFF0F8,#f8f4ff) !important; }
        .modern-header { background: linear-gradient(135deg,#7B2D8B 0%,#4A1A57 55%,#D91E6C 100%) !important; box-shadow:0 8px 32px rgba(123,45,139,0.30) !important; }
        .header-title { background:linear-gradient(45deg,#fff,#fbbf24) !important; -webkit-background-clip:text !important; -webkit-text-fill-color:transparent !important; background-clip:text !important; }
        .stat-card { background:#fff !important; border:1px solid rgba(123,45,139,0.18) !important; border-radius:12px !important; box-shadow:0 2px 10px rgba(0,0,0,0.07) !important; }
        .stat-card:hover { transform:translateY(-3px) !important; box-shadow:0 8px 20px rgba(0,0,0,0.12) !important; }
        .filters-section { background:rgba(248,245,255,0.85) !important; border:1px solid rgba(123,45,139,0.16) !important; border-radius:10px !important; }
        .table thead { background:linear-gradient(135deg,#7B2D8B,#D91E6C) !important; }
        .table thead th { color:#fff !important; font-weight:700 !important; border:none !important; font-size:0.78rem !important; }
        .table-container, .chart-card { border:1px solid rgba(123,45,139,0.14) !important; border-radius:12px !important; box-shadow:0 2px 10px rgba(0,0,0,0.07) !important; }
        .modal-header { background:linear-gradient(135deg,#7B2D8B,#D91E6C) !important; border-bottom:none !important; }
        .modal-content { border-radius:12px !important; overflow:hidden; }
        .btn-primary { background:linear-gradient(135deg,#E91E8C,#D91E6C) !important; border:none !important; }
        .btn-success { background:linear-gradient(135deg,#10b981,#059669) !important; border:none !important; }
        .back-btn, .back-link { background:rgba(255,255,255,0.20) !important; border:1px solid rgba(255,255,255,0.35) !important; border-radius:24px !important; color:#fff !important; }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="modern-header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="logo-text">Egresos Consolidados</div>
            </div>
            <a href="loginguindales.php" class="btn-back" style="background:linear-gradient(135deg,#E91E8C,#D91E6C);color:white;font-weight:700;padding:10px 20px;border-radius:8px;text-decoration:none;display:inline-flex;align-items:center;gap:8px;">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
        </div>
    </header>

    <div class="container-fluid px-4">
        <!-- Page Title -->
        <div class="page-title">
            <h1><i class="fas fa-chart-pie"></i> Egresos Generales por Categoría</h1>
            <p class="page-subtitle">Análisis Consolidado de Todos los Proyectos</p>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <form method="GET">
                <div class="filter-controls">
                    <div class="form-group">
                        <label class="form-label">Proyecto:</label>
                        <select name="proyecto" class="form-select">
                            <option value="">Todos los proyectos</option>
                            <?php foreach ($databases as $dbKey => $config): ?>
                                <option value="<?php echo $dbKey; ?>" <?php echo $proyecto_filtro ==
$dbKey
    ? "selected"
    : ""; ?>>
                                    <?php echo $config["name"]; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Mes:</label>
                        <select name="mes" class="form-select">
                            <option value="">Todos los meses</option>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $mes_filtro ==
$i
    ? "selected"
    : ""; ?>>
                                    <?php echo getNombreMes($i); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Año:</label>
                        <select name="anio" class="form-select">
                            <option value="">Todos los años</option>
                            <?php foreach ($anios_disponibles as $anio): ?>
                                <option value="<?php echo $anio; ?>" <?php echo $anio_filtro ==
$anio
    ? "selected"
    : ""; ?>>
                                    <?php echo $anio; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-search"></i> Filtrar
                    </button>

                    <a href="egresos_consolidados.php" class="btn-clear">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                    <a href="excel_egresos_consolidados_dash.php?<?php
                    $params = [];
                    if ($categoria_principal_filtro) {
                        $params[] =
                            "categoria_principal=" .
                            urlencode($categoria_principal_filtro);
                    }
                    if ($categoria_filtro) {
                        $params[] = "categoria=" . urlencode($categoria_filtro);
                    }
                    if ($proyecto_filtro) {
                        $params[] = "proyecto=" . urlencode($proyecto_filtro);
                    }
                    if ($mes_filtro) {
                        $params[] = "mes=" . $mes_filtro;
                    }
                    if ($anio_filtro) {
                        $params[] = "anio=" . $anio_filtro;
                    }
                    echo implode("&", $params);
                    ?>" class="btn-excel">
    <i class="fas fa-file-excel"></i> Descargar Excel
</a>
                </div>
            </form>
        </div>

        <!-- NUEVO: Botón para volver cuando está en vista de detalle de subcategoría -->
        <?php if ($categoria_filtro): ?>
        <div class="back-button-section">
            <a href="?<?php
            $params = [];
            if ($categoria_principal_filtro) {
                $params[] =
                    "categoria_principal=" .
                    urlencode($categoria_principal_filtro);
            }
            if ($proyecto_filtro) {
                $params[] = "proyecto=" . urlencode($proyecto_filtro);
            }
            if ($mes_filtro) {
                $params[] = "mes=" . $mes_filtro;
            }
            if ($anio_filtro) {
                $params[] = "anio=" . $anio_filtro;
            }
            echo implode("&", $params);
            ?>" class="btn-back-filter">
                <i class="fas fa-arrow-left"></i> Volver a la vista de subcategorías
            </a>
        </div>
        <?php endif; ?>

        <!-- Dashboard Principal - Categorías Principales (solo si no hay filtro de categoría específica) -->
        <?php if (!$categoria_filtro): ?>
        <div class="dashboard-principal">
            <div class="stats-grid-principal">
                <?php foreach (
                    $categorias_principales
                    as $cat_principal => $info
                ): ?>
                    <?php $total_principal =
                        $totales_principales[$cat_principal] ?? 0; ?>
                    <a href="?categoria_principal=<?php
                    echo urlencode($cat_principal);
                    echo $proyecto_filtro
                        ? "&proyecto=" . urlencode($proyecto_filtro)
                        : "";
                    echo $mes_filtro ? "&mes=" . $mes_filtro : "";
                    echo $anio_filtro ? "&anio=" . $anio_filtro : "";
                    ?>"
                       class="stat-card-principal">
                        <div class="stat-icon-principal" style="color: <?php echo $info[
                            "color"
                        ]; ?>;">
                            <i class="<?php echo $info["icon"]; ?>"></i>
                        </div>
                        <div class="stat-title-principal"><?php echo $cat_principal; ?></div>
                        <div class="stat-value-principal" style="color: <?php echo $info[
                            "color"
                        ]; ?>;">
                            <?php echo formatoSoles($total_principal); ?>
                        </div>
                        <div class="stat-subcategorias">
                            <?php echo count(
                                $info["subcategorias"],
                            ); ?> subcategorías
                        </div>
                    </a>
                <?php endforeach; ?>

                <!-- Total General -->
                <div class="stat-card-principal" style="background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(192, 57, 43, 0.05));">
                    <div class="stat-icon-principal" style="color: #e74c3c;">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="stat-title-principal">Total General</div>
                    <div class="stat-value-principal" style="color: #e74c3c;">
                        <?php echo formatoSoles($total_general); ?>
                    </div>
                    <div class="stat-subcategorias">
                        Todas las categorías
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Detalle de Subcategorías (mostrar solo si hay filtro de categoría principal pero NO de categoría específica) -->
        <?php if (
            $categoria_principal_filtro &&
            !$categoria_filtro &&
            isset($categorias_principales[$categoria_principal_filtro])
        ): ?>
        <div class="detalle-subcategorias">
            <h3>
                <i class="<?php echo $categorias_principales[
                    $categoria_principal_filtro
                ]["icon"]; ?>"></i>
                <?php echo $categoria_principal_filtro; ?> - Detalle por Subcategorías
            </h3>
            <div class="stats-grid-subcategorias">
                <?php foreach (
                    $categorias_principales[$categoria_principal_filtro][
                        "subcategorias"
                    ]
                    as $subcat
                ): ?>
                    <?php
                    $subcat_amount = 0;
                    foreach ($totales_subcategorias as $db_cat => $amount) {
                        if (
                            mb_strtolower(trim($db_cat)) ===
                            mb_strtolower(trim($subcat))
                        ) {
                            $subcat_amount = $amount;
                            break;
                        }
                    }
                    ?>
                    <a href="?categoria=<?php
                    echo urlencode($subcat);
                    echo $categoria_principal_filtro
                        ? "&categoria_principal=" .
                            urlencode($categoria_principal_filtro)
                        : "";
                    echo $proyecto_filtro
                        ? "&proyecto=" . urlencode($proyecto_filtro)
                        : "";
                    echo $mes_filtro ? "&mes=" . $mes_filtro : "";
                    echo $anio_filtro ? "&anio=" . $anio_filtro : "";
                    ?>"
                       class="stat-card-subcategoria">
                        <div class="stat-icon-subcategoria" style="color: <?php echo $categorias_principales[
                            $categoria_principal_filtro
                        ]["color"]; ?>;">
                            <i class="fas fa-tag"></i>
                        </div>
                        <div class="stat-title-subcategoria"><?php echo $subcat; ?></div>
                        <div class="stat-value-subcategoria" style="color: <?php echo $categorias_principales[
                            $categoria_principal_filtro
                        ]["color"]; ?>;">
                            <?php echo formatoSoles($subcat_amount); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- NUEVO: Tabla de Egresos Detallados (mostrar solo si hay filtro de categoría específica) -->
        <?php if ($categoria_filtro && !empty($egresos_detallados)): ?>
        <div class="egresos-detallados-section">
            <h3>
                <i class="fas fa-list-alt"></i>
                Gastos Detallados - <?php echo $categoria_filtro; ?>
                <small style="font-size: 0.8rem; color: var(--text-secondary); margin-left: 10px;">
                    (<?php echo count(
                        $egresos_detallados,
                    ); ?> registros - Total: <?php echo formatoSoles(
     array_sum(array_column($egresos_detallados, "monto")),
 ); ?>)
                </small>
            </h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Proyecto</th>
                            <th>Descripción</th>
                            <th>Monto</th>
                            <th>Archivos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($egresos_detallados as $egreso): ?>
                        <tr>
                            <td><?php echo date(
                                "d/m/Y",
                                strtotime($egreso["fecha"]),
                            ); ?></td>
                            <td>
                                <span class="proyecto-badge" style="background-color: <?php echo $egreso[
                                    "proyecto_color"
                                ]; ?>;">
                                    <?php echo $egreso["proyecto_nombre"]; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(
                                $egreso["descripcion"] ?: "Sin descripción",
                            ); ?></td>
                            <td style="font-weight: 600; color: var(--primary-blue);">
                                <?php echo formatoSoles($egreso["monto"]); ?>
                            </td>
                            <td>
                                <?php if ($egreso["total_archivos"] > 0): ?>
                                    <span class="badge-archivos">
                                        <i class="fas fa-paperclip"></i> <?php echo $egreso[
                                            "total_archivos"
                                        ]; ?> archivo(s)
                                    </span>
                                    <div class="archivos-lista">
                                        <?php
                                        $archivos = obtenerArchivosEgreso(
                                            $databases,
                                            $egreso["id"],
                                            $egreso["proyecto_key"],
                                        );
                                        foreach ($archivos as $archivo): ?>
                                            <div class="archivo-item">
                                                <a href="<?php echo $archivo[
                                                    "ruta_archivo"
                                                ]; ?>" target="_blank" class="archivo-link">
                                                    <i class="fas fa-file"></i> <?php echo htmlspecialchars(
                                                        $archivo[
                                                            "nombre_original"
                                                        ],
                                                    ); ?>
                                                </a>
                                                <small>(<?php echo formatearTamano(
                                                    $archivo["tamaño_archivo"],
                                                ); ?>)</small>
                                            </div>
                                        <?php endforeach;
                                        ?>
                                    </div>
                                <?php else: ?>
                                    <span class="sin-archivos">Sin archivos</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($categoria_filtro && empty($egresos_detallados)): ?>
        <div class="egresos-detallados-section">
            <h3>
                <i class="fas fa-list-alt"></i>
                Gastos Detallados - <?php echo $categoria_filtro; ?>
            </h3>
            <p style="text-align: center; padding: 40px; color: var(--text-secondary);">
                <i class="fas fa-info-circle" style="font-size: 3rem; margin-bottom: 15px; display: block;"></i>
                No se encontraron egresos para esta subcategoría con los filtros aplicados.
            </p>
        </div>
        <?php endif; ?>

        <!-- Distribución por Proyecto (solo si no hay filtro de proyecto ni de categoría específica) -->
        <?php if (!$proyecto_filtro && !$categoria_filtro): ?>
        <div class="proyectos-section">
            <h3><i class="fas fa-building"></i> Distribución por Proyecto</h3>
            <div class="proyectos-grid">
                <?php foreach ($totales_proyectos as $dbKey => $proyecto): ?>
                    <?php if ($proyecto["total"] > 0): ?>
                    <div class="proyecto-card" style="border-left-color: <?php echo $proyecto[
                        "color"
                    ]; ?>;">
                        <div class="proyecto-nombre" style="color: <?php echo $proyecto[
                            "color"
                        ]; ?>;">
                            <?php echo $proyecto["nombre"]; ?>
                        </div>
                        <div class="proyecto-monto" style="color: <?php echo $proyecto[
                            "color"
                        ]; ?>;">
                            <?php echo formatoSoles($proyecto["total"]); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Charts (solo si no hay filtro de categoría específica) -->
        <?php if (!$categoria_filtro): ?>
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5 class="chart-title">
                        <i class="fas fa-chart-bar"></i> Distribución por Categoría Principal
                    </h5>
                    <div class="chart-wrapper">
                        <canvas id="categoriasChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h5 class="chart-title">
                        <i class="fas fa-chart-pie"></i> Top 10 Subcategorías
                    </h5>
                    <div class="chart-wrapper">
                        <canvas id="subcategoriasChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$proyecto_filtro): ?>
        <div class="row">
            <div class="col-12">
                <div class="chart-container">
                    <h5 class="chart-title">
                        <i class="fas fa-building"></i> Egresos por Proyecto
                    </h5>
                    <div class="chart-wrapper">
                        <canvas id="proyectosChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Datos PHP para JavaScript
        const totalesPrincipales = <?php echo json_encode(
            $totales_principales,
        ); ?>;
        const totalesSubcategorias = <?php echo json_encode(
            $totales_subcategorias,
        ); ?>;
        const totalesProyectos = <?php echo json_encode($totales_proyectos); ?>;
        const categoriasPrincipales = <?php echo json_encode(
            $categorias_principales,
        ); ?>;
        const categoriaFiltro = <?php echo json_encode($categoria_filtro); ?>;

        // Función para inicializar gráficos (solo si no hay filtro de categoría específica)
        function initCharts() {
            if (categoriaFiltro) {
                // No mostrar gráficos cuando hay filtro de categoría específica
                return;
            }

            // Gráfico de Categorías Principales
            const ctxCategorias = document.getElementById('categoriasChart');
            if (ctxCategorias) {
                const labels = [];
                const data = [];
                const colors = [];

                Object.keys(categoriasPrincipales).forEach(key => {
                    labels.push(key);
                    data.push(totalesPrincipales[key] || 0);
                    colors.push(categoriasPrincipales[key].color);
                });

                new Chart(ctxCategorias, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Monto',
                            data: data,
                            backgroundColor: colors.map(c => c + '80'),
                            borderColor: colors,
                            borderWidth: 2,
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'S/. ' + context.parsed.y.toLocaleString('es-PE', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'S/. ' + value.toLocaleString('es-PE');
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Gráfico de Subcategorías (Top 10)
            const ctxSubcategorias = document.getElementById('subcategoriasChart');
            if (ctxSubcategorias) {
                const subcatArray = Object.entries(totalesSubcategorias)
                    .sort((a, b) => b[1] - a[1])
                    .slice(0, 10);

                const labels = subcatArray.map(item => item[0]);
                const data = subcatArray.map(item => item[1]);

                new Chart(ctxSubcategorias, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: [
                                '#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6',
                                '#1abc9c', '#e67e22', '#34495e', '#16a085', '#c0392b'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right'
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.label + ': S/. ' + context.parsed.toLocaleString('es-PE', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Gráfico de Proyectos
            const ctxProyectos = document.getElementById('proyectosChart');
            if (ctxProyectos) {
                const labels = [];
                const data = [];
                const colors = [];

                Object.values(totalesProyectos).forEach(proyecto => {
                    if (proyecto.total > 0) {
                        labels.push(proyecto.nombre.replace('Proyecto ', ''));
                        data.push(proyecto.total);
                        colors.push(proyecto.color);
                    }
                });

                new Chart(ctxProyectos, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Egresos',
                            data: data,
                            backgroundColor: colors.map(c => c + '80'),
                            borderColor: colors,
                            borderWidth: 2,
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: 'y',
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'S/. ' + context.parsed.x.toLocaleString('es-PE', {
                                            minimumFractionDigits: 2,
                                            maximumFractionDigits: 2
                                        });
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'S/. ' + value.toLocaleString('es-PE');
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // Inicializar cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
        });
    </script>
</body>
</html>
