<?php
require_once "verificar_permisos.php";
$embedded = isset($_GET["embedded"]) && $_GET["embedded"] == "1";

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

// Configuración de zona horaria
date_default_timezone_set("America/Lima");
$hoy = date("Y-m-d");

// ===== MANEJO DE FILTROS DE FECHA =====
$tipoFiltro = isset($_GET["tipo_filtro"]) ? $_GET["tipo_filtro"] : "mes";
$valorFiltro = isset($_GET["valor_filtro"]) ? $_GET["valor_filtro"] : "";

switch ($tipoFiltro) {
    case "dia":
        $fechaSeleccionada = $valorFiltro ?: date("Y-m-d");
        $primerDia = $fechaSeleccionada;
        $ultimoDia = $fechaSeleccionada;
        $esPeriodoActual = $fechaSeleccionada === date("Y-m-d");
        $etiquetaPeriodo = date("d/m/Y", strtotime($fechaSeleccionada));
        break;

    case "semana":
        $fechaSeleccionada = $valorFiltro ?: date("Y-\WW");
        [$año, $semana] = explode("-W", $fechaSeleccionada);
        $dto = new DateTime();
        $dto->setISODate($año, $semana);
        $primerDia = $dto->format("Y-m-d");
        $dto->modify("+6 days");
        $ultimoDia = $dto->format("Y-m-d");
        $esPeriodoActual = $fechaSeleccionada === date("Y-\WW");
        $etiquetaPeriodo = "Semana $semana - $año";
        break;

    case "año":
        $añoSeleccionado = $valorFiltro ?: date("Y");
        $primerDia = $añoSeleccionado . "-01-01";
        $ultimoDia = $añoSeleccionado . "-12-31";
        $esPeriodoActual = $añoSeleccionado == date("Y");
        $etiquetaPeriodo = "Año $añoSeleccionado";
        break;
    case "rango":
        $fechaInicio = isset($_GET["fecha_inicio"])
            ? $_GET["fecha_inicio"]
            : date("Y-m-01");
        $fechaFin = isset($_GET["fecha_fin"])
            ? $_GET["fecha_fin"]
            : date("Y-m-d");
        $primerDia = $fechaInicio;
        $ultimoDia = $fechaFin;
        $esPeriodoActual = $fechaFin === date("Y-m-d");
        $etiquetaPeriodo =
            date("d/m/Y", strtotime($fechaInicio)) .
            " - " .
            date("d/m/Y", strtotime($fechaFin));
        break;
    case "mes":
    default:
        $mesSeleccionado = $valorFiltro ?: date("Y-m");
        $primerDia = $mesSeleccionado . "-01";
        $ultimoDia = date("Y-m-t", strtotime($primerDia));
        $esPeriodoActual = $mesSeleccionado === date("Y-m");
        $mesesEspanol = [
            "01" => "Enero",
            "02" => "Febrero",
            "03" => "Marzo",
            "04" => "Abril",
            "05" => "Mayo",
            "06" => "Junio",
            "07" => "Julio",
            "08" => "Agosto",
            "09" => "Septiembre",
            "10" => "Octubre",
            "11" => "Noviembre",
            "12" => "Diciembre",
        ];
        $mesNumero = substr($mesSeleccionado, 5, 2);
        $añoNum = substr($mesSeleccionado, 0, 4);
        $etiquetaPeriodo = $mesesEspanol[$mesNumero] . " " . $añoNum;
        break;
}

$hoy = date("Y-m-d");
$esMesActual = $esPeriodoActual; // Para compatibilidad con código existente

// ===== FUNCIÓN PARA CONECTAR A UNA BASE DE DATOS =====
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

// ===== FUNCIÓN PARA OBTENER ESTADÍSTICAS DE VENDEDORES CON FILTRO =====
function obtenerEstadisticasVendedores(
    $dbKey,
    $config,
    $primerDia,
    $ultimoDia,
    $hoy,
    $esPeriodoActual,
) {
    $conn = conectarDB($config);
    if (!$conn) {
        return [];
    }

    $vendedores = [];

    // Verificar si existe la tabla clientes y la columna asesor
    $tablas = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tablas[] = $row[0];
    }

    if (in_array("clientes", $tablas)) {
        // Verificar si existe la columna asesor
        $result = $conn->query("SHOW COLUMNS FROM clientes LIKE 'asesor'");
        if ($result && $result->num_rows > 0) {
            // 🔥 Condición para clientes de hoy (solo si es período actual)
            $clientesHoyCondition = $esPeriodoActual
                ? "SUM(CASE WHEN DATE(fecha_registro) = '$hoy' THEN 1 ELSE 0 END)"
                : "0";

            // 🔥 BUSCAR ESTA SECCIÓN Y REEMPLAZARLA:
            $sql = "SELECT
    TRIM(asesor) as asesor,
    COUNT(*) as total_clientes,
    $clientesHoyCondition as clientes_hoy,
    SUM(CASE WHEN DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as clientes_mes,

    -- ✅ CORREGIR: Separar reservados de financiamiento
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'reservado' AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as lotes_reservados,

    -- ✅ NUEVO: Contar financiamiento por separado
    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('financiamiento', 'financiado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as lotes_financiamiento,

    -- ✅ CORREGIR: Solo contar vendidos (contado o pagado completo)
    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('contado', 'pagado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as lotes_vendidos,

    SUM(CASE WHEN LOWER(TRIM(estado)) = 'contado' AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as ventas_contado,
    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('financiamiento', 'financiado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN 1 ELSE 0 END) as ventas_financiamiento,

    -- ✅ NUEVO: Calcular montos según tipo de operación
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'reservado' AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN total_pagado ELSE 0 END) as monto_reservas,

    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('financiamiento', 'financiado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN total_pagado ELSE 0 END) as monto_financiamiento,

    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('contado', 'pagado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN precio_lote ELSE 0 END) as monto_contado,

    -- ✅ Total histórico (todo lo vendido/financiado)
    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('financiamiento', 'contado', 'pagado', 'financiado') THEN precio_lote ELSE 0 END) as valor_total_vendido,

    -- ✅ Total del período
    SUM(CASE WHEN LOWER(TRIM(estado)) IN ('financiamiento', 'contado', 'pagado', 'financiado', 'reservado') AND DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' THEN total_pagado ELSE 0 END) as valor_vendido_mes

FROM clientes
WHERE asesor IS NOT NULL
AND TRIM(asesor) != ''
AND LOWER(TRIM(estado)) != 'desistido'
GROUP BY TRIM(asesor)
HAVING clientes_mes > 0 OR lotes_vendidos > 0 OR lotes_reservados > 0 OR lotes_financiamiento > 0
ORDER BY lotes_vendidos DESC, lotes_financiamiento DESC, valor_vendido_mes DESC";

            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    // 🔥 ACTUALIZAR ESTA PARTE:
                    $vendedores[] = [
                        "nombre" => $row["asesor"],
                        "total_clientes" => $row["total_clientes"],
                        "clientes_hoy" => $row["clientes_hoy"],
                        "clientes_mes" => $row["clientes_mes"],
                        "lotes_reservados" => $row["lotes_reservados"],
                        "lotes_financiamiento" => $row["lotes_financiamiento"], // ✅ NUEVO
                        "lotes_vendidos" => $row["lotes_vendidos"],
                        "ventas_contado" => $row["ventas_contado"],
                        "ventas_financiamiento" =>
                            $row["ventas_financiamiento"],
                        "monto_reservas" => $row["monto_reservas"], // ✅ NUEVO
                        "monto_financiamiento" => $row["monto_financiamiento"], // ✅ NUEVO
                        "monto_contado" => $row["monto_contado"], // ✅ NUEVO
                        "valor_total_vendido" => $row["valor_total_vendido"],
                        "valor_vendido_mes" => $row["valor_vendido_mes"],
                        "proyecto" => $config["name"],
                        "proyecto_key" => $dbKey,
                        "color" => $config["color"],
                    ];
                }
            }
        }
    }

    $conn->close();
    return $vendedores;
}

// ===== FUNCIÓN PARA OBTENER ESTADÍSTICAS CON FILTRO DE FECHA =====
function obtenerEstadisticas(
    $dbKey,
    $config,
    $primerDia,
    $ultimoDia,
    $hoy,
    $esPeriodoActual,
) {
    $conn = conectarDB($config);
    if (!$conn) {
        return [
            "error" => true,
            "mensaje" => "Error de conexión",
        ];
    }

    $stats = [
        "db_name" => $config["name"],
        "db_key" => $dbKey,
        "color" => $config["color"],
        "clientes_total" => 0,
        "clientes_hoy" => 0,
        "ingresos_total" => 0,
        "ingresos_hoy" => 0,
        "ingresos_mes" => 0,
        "egresos_total" => 0,
        "egresos_hoy" => 0,
        "egresos_mes" => 0,
        "flujo_caja_mes" => 0,
        "lotes_disponibles" => 0,
        "lotes_reservados" => 0,
        "lotes_vendidos" => 0,
    ];

    // === ESTADÍSTICAS DE CLIENTES ===
    $tablas = [];
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_array()) {
        $tablas[] = $row[0];
    }

    if (in_array("clientes", $tablas)) {
        // Total de clientes (histórico)
        $result = $conn->query("SELECT COUNT(*) as total FROM clientes");
        if ($result) {
            $stats["clientes_total"] = $result->fetch_assoc()["total"];
        }

        // Clientes registrados hoy (solo si es el mes actual)
        if ($esPeriodoActual) {
            $result = $conn->query(
                "SELECT COUNT(*) as total FROM clientes WHERE DATE(fecha_registro) = '$hoy'",
            );
            if ($result) {
                $stats["clientes_hoy"] = $result->fetch_assoc()["total"];
            }
        }

        // Estados de lotes para el mes seleccionado
        $result = $conn->query("SHOW COLUMNS FROM clientes LIKE 'estado'");
        if ($result && $result->num_rows > 0) {
            $result = $conn->query(
                "SELECT estado, COUNT(*) as total FROM clientes WHERE DATE(fecha_registro) BETWEEN '$primerDia' AND '$ultimoDia' GROUP BY estado",
            );
            while ($row = $result->fetch_assoc()) {
                switch ($row["estado"]) {
                    case "reservado":
                        $stats["lotes_reservados"] = $row["total"];
                        break;
                    case "financiamiento":
                    case "contado":
                        $stats["lotes_vendidos"] += $row["total"];
                        break;
                }
            }
        }
    }

    // === ESTADÍSTICAS DE INGRESOS ===
    if (in_array("ingresos", $tablas)) {
        // Total de ingresos (histórico)
        $result = $conn->query("SELECT SUM(monto) as total FROM ingresos");
        if ($result) {
            $stats["ingresos_total"] = $result->fetch_assoc()["total"] ?: 0;
        }

        // Ingresos de hoy (solo si es el mes actual)
        if ($esPeriodoActual) {
            $result = $conn->query(
                "SELECT SUM(monto) as total FROM ingresos WHERE DATE(fecha_ingreso) = '$hoy'",
            );
            if ($result) {
                $stats["ingresos_hoy"] = $result->fetch_assoc()["total"] ?: 0;
            }
        }

        // Ingresos del mes seleccionado
        $result = $conn->query(
            "SELECT SUM(monto) as total FROM ingresos WHERE DATE(fecha_ingreso) BETWEEN '$primerDia' AND '$ultimoDia'",
        );
        if ($result) {
            $stats["ingresos_mes"] = $result->fetch_assoc()["total"] ?: 0;
        }
    }

    // === ESTADÍSTICAS DE EGRESOS ===
    if (in_array("egresos", $tablas)) {
        // Total de egresos (histórico)
        $result = $conn->query("SELECT SUM(monto) as total FROM egresos");
        if ($result) {
            $stats["egresos_total"] = $result->fetch_assoc()["total"] ?: 0;
        }

        // Egresos de hoy (solo si es el mes actual)
        if ($esPeriodoActual) {
            $result = $conn->query(
                "SELECT SUM(monto) as total FROM egresos WHERE DATE(fecha) = '$hoy'",
            );
            if ($result) {
                $stats["egresos_hoy"] = $result->fetch_assoc()["total"] ?: 0;
            }
        }

        // Egresos del mes seleccionado
        $result = $conn->query(
            "SELECT SUM(monto) as total FROM egresos WHERE DATE(fecha) BETWEEN '$primerDia' AND '$ultimoDia'",
        );
        if ($result) {
            $stats["egresos_mes"] = $result->fetch_assoc()["total"] ?: 0;
        }
    }

    // Calcular flujo de caja del mes
    $stats["flujo_caja_mes"] = $stats["ingresos_mes"] - $stats["egresos_mes"];

    $conn->close();
    return $stats;
}

// ===== OBTENER ESTADÍSTICAS DE TODAS LAS BASES DE DATOS =====
$todasLasEstadisticas = [];
$todosLosVendedores = [];
$totalesGenerales = [
    "clientes_total" => 0,
    "clientes_hoy" => 0,
    "ingresos_total" => 0,
    "ingresos_hoy" => 0,
    "ingresos_mes" => 0,
    "egresos_total" => 0,
    "egresos_hoy" => 0,
    "egresos_mes" => 0,
    "flujo_caja_mes" => 0,
    "lotes_totales" => 0,
];

foreach ($databases as $key => $config) {
    $stats = obtenerEstadisticas(
        $key,
        $config,
        $primerDia,
        $ultimoDia,
        $hoy,
        $esPeriodoActual,
    );
    $todasLasEstadisticas[$key] = $stats;

    // Obtener estadísticas de vendedores
    $vendedores = obtenerEstadisticasVendedores(
        $key,
        $config,
        $primerDia,
        $ultimoDia,
        $hoy,
        $esPeriodoActual,
    );
    $todosLosVendedores = array_merge($todosLosVendedores, $vendedores);

    if (!isset($stats["error"])) {
        $totalesGenerales["clientes_total"] += $stats["clientes_total"];
        $totalesGenerales["clientes_hoy"] += $stats["clientes_hoy"];
        $totalesGenerales["ingresos_total"] += $stats["ingresos_total"];
        $totalesGenerales["ingresos_hoy"] += $stats["ingresos_hoy"];
        $totalesGenerales["ingresos_mes"] += $stats["ingresos_mes"];
        $totalesGenerales["egresos_total"] += $stats["egresos_total"];
        $totalesGenerales["egresos_hoy"] += $stats["egresos_hoy"];
        $totalesGenerales["egresos_mes"] += $stats["egresos_mes"];
        $totalesGenerales["flujo_caja_mes"] += $stats["flujo_caja_mes"];
        $totalesGenerales["lotes_totales"] +=
            $stats["lotes_reservados"] + $stats["lotes_vendidos"];
    }
}

// Consolidar vendedores por nombre
$vendedoresConsolidados = [];
foreach ($todosLosVendedores as $vendedor) {
    $nombre = $vendedor["nombre"];

    // 🔥 ACTUALIZAR:
    if (!isset($vendedoresConsolidados[$nombre])) {
        $vendedoresConsolidados[$nombre] = [
            "nombre" => $nombre,
            "total_clientes" => 0,
            "clientes_hoy" => 0,
            "clientes_mes" => 0,
            "lotes_reservados" => 0,
            "lotes_financiamiento" => 0, // ✅ NUEVO
            "lotes_vendidos" => 0,
            "ventas_contado" => 0,
            "ventas_financiamiento" => 0,
            "monto_reservas" => 0, // ✅ NUEVO
            "monto_financiamiento" => 0, // ✅ NUEVO
            "monto_contado" => 0, // ✅ NUEVO
            "valor_total_vendido" => 0,
            "valor_vendido_mes" => 0,
            "proyectos" => [],
        ];
    }

    $vendedoresConsolidados[$nombre]["total_clientes"] +=
        $vendedor["total_clientes"];
    $vendedoresConsolidados[$nombre]["clientes_hoy"] +=
        $vendedor["clientes_hoy"];
    $vendedoresConsolidados[$nombre]["clientes_mes"] +=
        $vendedor["clientes_mes"];
    $vendedoresConsolidados[$nombre]["lotes_reservados"] +=
        $vendedor["lotes_reservados"];
    $vendedoresConsolidados[$nombre]["lotes_financiamiento"] +=
        $vendedor["lotes_financiamiento"]; // ✅ NUEVO
    $vendedoresConsolidados[$nombre]["lotes_vendidos"] +=
        $vendedor["lotes_vendidos"];
    $vendedoresConsolidados[$nombre]["ventas_contado"] +=
        $vendedor["ventas_contado"];
    $vendedoresConsolidados[$nombre]["ventas_financiamiento"] +=
        $vendedor["ventas_financiamiento"];
    $vendedoresConsolidados[$nombre]["monto_reservas"] +=
        $vendedor["monto_reservas"]; // ✅ NUEVO
    $vendedoresConsolidados[$nombre]["monto_financiamiento"] +=
        $vendedor["monto_financiamiento"]; // ✅ NUEVO
    $vendedoresConsolidados[$nombre]["monto_contado"] +=
        $vendedor["monto_contado"]; // ✅ NUEVO
    $vendedoresConsolidados[$nombre]["valor_total_vendido"] +=
        $vendedor["valor_total_vendido"];
    $vendedoresConsolidados[$nombre]["valor_vendido_mes"] +=
        $vendedor["valor_vendido_mes"];

    $vendedoresConsolidados[$nombre]["proyectos"][] = [
        "nombre" => $vendedor["proyecto"],
        "color" => $vendedor["color"],
        "lotes_vendidos" => $vendedor["lotes_vendidos"],
    ];
}

// 🔥 ACTUALIZAR para priorizar ventas, luego financiamiento, luego reservas:
uasort($vendedoresConsolidados, function ($a, $b) {
    // Primero por lotes vendidos (contado/pagado)
    if ($a["lotes_vendidos"] != $b["lotes_vendidos"]) {
        return $b["lotes_vendidos"] <=> $a["lotes_vendidos"];
    }
    // Luego por lotes en financiamiento
    if ($a["lotes_financiamiento"] != $b["lotes_financiamiento"]) {
        return $b["lotes_financiamiento"] <=> $a["lotes_financiamiento"];
    }
    // Finalmente por monto total del mes
    return $b["valor_vendido_mes"] <=> $a["valor_vendido_mes"];
});

// Función para formatear montos
function formatoSoles($monto)
{
    return "S/. " . number_format($monto, 2);
}

// Función para generar opciones de meses
function generarOpcionesFiltro($tipoFiltro)
{
    $opciones = "";
    $fechaActual = new DateTime();

    switch ($tipoFiltro) {
        case "dia":
            for ($i = 0; $i < 30; $i++) {
                $fecha = clone $fechaActual;
                $fecha->sub(new DateInterval("P" . $i . "D"));
                $valor = $fecha->format("Y-m-d");
                $texto = $fecha->format("d/m/Y");
                $selected =
                    $valor === ($_GET["valor_filtro"] ?? date("Y-m-d"))
                        ? "selected"
                        : "";
                $opciones .= "<option value=\"$valor\" $selected>$texto</option>\n";
            }
            break;

        case "semana":
            for ($i = 0; $i < 12; $i++) {
                $fecha = clone $fechaActual;
                $fecha->sub(new DateInterval("P" . $i * 7 . "D"));
                $valor = $fecha->format("Y-\WW");
                $semana = $fecha->format("W");
                $año = $fecha->format("Y");
                $texto = "Semana $semana - $año";
                $selected =
                    $valor === ($_GET["valor_filtro"] ?? date("Y-\WW"))
                        ? "selected"
                        : "";
                $opciones .= "<option value=\"$valor\" $selected>$texto</option>\n";
            }
            break;

        case "año":
            $añoActual = (int) date("Y");
            for ($i = 0; $i < 5; $i++) {
                $año = $añoActual - $i;
                $selected =
                    $año == ($_GET["valor_filtro"] ?? date("Y"))
                        ? "selected"
                        : "";
                $opciones .= "<option value=\"$año\" $selected>Año $año</option>\n";
            }
            break;

        case "mes":
        default:
            $mesesEspanol = [
                "January" => "Enero",
                "February" => "Febrero",
                "March" => "Marzo",
                "April" => "Abril",
                "May" => "Mayo",
                "June" => "Junio",
                "July" => "Julio",
                "August" => "Agosto",
                "September" => "Septiembre",
                "October" => "Octubre",
                "November" => "Noviembre",
                "December" => "Diciembre",
            ];

            for ($i = 0; $i < 24; $i++) {
                $fecha = clone $fechaActual;
                $fecha->sub(new DateInterval("P" . $i . "M"));
                $valor = $fecha->format("Y-m");
                $texto = $fecha->format("F Y");
                foreach ($mesesEspanol as $ingles => $espanol) {
                    $texto = str_replace($ingles, $espanol, $texto);
                }
                $selected =
                    $valor === ($_GET["valor_filtro"] ?? date("Y-m"))
                        ? "selected"
                        : "";
                $opciones .= "<option value=\"$valor\" $selected>$texto</option>\n";
            }
            break;
    }

    return $opciones;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard General - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-blue: #E91E8C;
            --secondary-blue: #D91E6C;
            --light-blue: #FFF0F8;
            --accent-blue: #F5B3D9;
            --dark-blue: #6B2F6B;
            --background: linear-gradient(135deg, #FFF5FB 0%, #FFF0F8 30%, #F5B3D9 70%, #F5B3D9 100%);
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
            padding-top: <?php echo $embedded ? "0" : "100px"; ?>;
            color: var(--text-primary);
            overflow-x: hidden;
        }
        <?php if ($embedded): ?>
        .modern-header { display: none !important; }
        .bg-decoration { display: none !important; }

        /* ── Fondo: color único sin gradiente ── */
        body {
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        /* ── Contenedor: compacto y centrado ── */
        .container-fluid {
            padding: 0 18px 20px !important;
            max-width: 1280px !important;
            margin: 0 auto !important;
        }

        /* Ocultar título redundante */
        .page-title { display: none !important; }

        /* ══════════════════════════════════════════
           FILTROS — card blanca, borde morado
        ══════════════════════════════════════════ */
        .filter-section {
            background: #ffffff !important;
            border: 1px solid rgba(123,45,139,0.28) !important;
            border-radius: 12px !important;
            padding: 10px 16px !important;
            margin-bottom: 12px !important;
            box-shadow: 0 3px 14px rgba(0,0,0,0.14) !important;
        }
        .filter-section::before {
            background: linear-gradient(90deg, #7B2D8B, #A855C8, #E91E8C) !important;
            height: 3px !important;
            border-radius: 12px 12px 0 0 !important;
        }
        .filter-title {
            color: #7B2D8B !important;
            font-size: 0.78rem !important;
            font-weight: 700 !important;
            margin-bottom: 8px !important;
        }
        .filter-controls { gap: 8px !important; flex-wrap: wrap !important; align-items: flex-end !important; }
        .form-label { color: #4A1A57 !important; font-size: 0.68rem !important; font-weight: 600 !important; margin-bottom: 2px !important; }
        .form-select {
            background: #fff !important;
            border: 1px solid rgba(123,45,139,0.28) !important;
            color: #3b1055 !important;
            font-size: 0.76rem !important;
            padding: 5px 10px !important;
            min-width: 120px !important;
            border-radius: 8px !important;
        }
        .form-select:focus { border-color: #7B2D8B !important; box-shadow: 0 0 0 2px rgba(123,45,139,0.12) !important; }
        .btn-primary {
            padding: 5px 14px !important;
            font-size: 0.75rem !important;
            border-radius: 8px !important;
            background: linear-gradient(135deg,#7B2D8B,#A855C8) !important;
            box-shadow: 0 2px 8px rgba(123,45,139,0.30) !important;
            border: none !important;
        }
        .btn-outline-primary {
            padding: 5px 12px !important;
            font-size: 0.75rem !important;
            border-radius: 8px !important;
            border: 1px solid #7B2D8B !important;
            color: #7B2D8B !important;
            background: transparent !important;
        }
        .btn-outline-primary:hover { background: #7B2D8B !important; color: #fff !important; }
        .month-indicator {
            font-size: 0.72rem !important;
            padding: 5px 11px !important;
            background: rgba(123,45,139,0.07) !important;
            color: #7B2D8B !important;
            border: 1px solid rgba(123,45,139,0.18) !important;
            border-radius: 20px !important;
        }

        /* ══════════════════════════════════════════
           RESUMEN EJECUTIVO — morado elegante
        ══════════════════════════════════════════ */
        .summary-section {
            background: linear-gradient(135deg, #7B2D8B 0%, #5a1f6e 50%, #3d1254 100%) !important;
            border-radius: 12px !important;
            padding: 12px 16px !important;
            margin-bottom: 12px !important;
            box-shadow: 0 4px 20px rgba(123,45,139,0.30) !important;
            border: 1px solid rgba(168,85,200,0.22) !important;
        }
        .summary-title { font-size: 0.78rem !important; font-weight: 700 !important; margin-bottom: 10px !important; color: #fff !important; }
        .summary-grid  { gap: 8px !important; grid-template-columns: repeat(auto-fit, minmax(110px,1fr)) !important; }
        .summary-item  {
            padding: 8px 10px !important;
            border-radius: 8px !important;
            background: rgba(255,255,255,0.10) !important;
            border: 1px solid rgba(255,255,255,0.15) !important;
        }
        .summary-value { font-size: 0.88rem !important; font-weight: 800 !important; color: #fff !important; margin-bottom: 2px !important; }
        .summary-label { font-size: 0.60rem !important; opacity: 0.80 !important; color: rgba(255,255,255,0.80) !important; }
        /* Ocultar botón "Ver Egresos" del resumen para reducir altura */
        .summary-section .btn-primary[href*="egresos"] { display: none !important; }

        /* ══════════════════════════════════════════
           GRÁFICAS — card blanca, borde morado
        ══════════════════════════════════════════ */
        .chart-container {
            background: #ffffff !important;
            border: 1px solid rgba(123,45,139,0.18) !important;
            border-radius: 12px !important;
            padding: 10px 14px !important;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10) !important;
            margin-bottom: 0 !important;
        }
        .chart-title { color: #7B2D8B !important; font-size: 0.76rem !important; font-weight: 700 !important; margin-bottom: 8px !important; }
        .chart-wrapper { height: 180px !important; }
        .kpi-card {
            padding: 9px 12px !important; border-radius: 10px !important; gap: 9px !important;
            border: 1px solid rgba(123,45,139,0.14) !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07) !important;
        }
        .kpi-icon { width: 34px !important; height: 34px !important; font-size: 14px !important; border-radius: 9px !important; }
        .kpi-val { font-size: 0.85rem !important; }
        .kpi-lbl { font-size: 0.56rem !important; }
        .row.mb-4 { margin-bottom: 12px !important; }
        .col-lg-6 { padding-bottom: 0 !important; }
        .col-lg-6:first-child { padding-right: 8px !important; }
        .col-lg-6:last-child  { padding-left:  8px !important; }

        /* ══════════════════════════════════════════
           RANKING — header morado, cuerpo blanco
        ══════════════════════════════════════════ */
        .ranking-side-card {
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
            border: 1px solid rgba(123,45,139,0.20);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .ranking-container {
            border-radius: 12px !important;
            margin-bottom: 12px !important;
            box-shadow: 0 2px 12px rgba(0,0,0,0.12) !important;
            border: 1px solid rgba(123,45,139,0.18) !important;
            overflow: hidden !important;
        }
        .ranking-header {
            background: linear-gradient(135deg, #7B2D8B, #4A1A57) !important;
            padding: 10px 16px !important;
        }
        .ranking-title { font-size: 0.88rem !important; }
        .ranking-subtitle { font-size: 0.68rem !important; }
        .trophy-icon { font-size: 1.2rem !important; }
        .ranking-table-section { background: #fff !important; padding: 10px 14px !important; }
        .ranking-table th { padding: 8px 10px !important; font-size: 0.68rem !important; }
        .seller-row td { padding: 8px 10px !important; font-size: 0.78rem !important; }
        .rank-badge { width: 28px !important; height: 28px !important; font-size: 0.72rem !important; }
        .seller-avatar { width: 28px !important; height: 28px !important; font-size: 0.80rem !important; }
        .seller-name { font-size: 0.78rem !important; }
        .stat-badge { padding: 4px 8px !important; font-size: 0.70rem !important; }
        .stat-badge strong { font-size: 0.78rem !important; }
        .amount-total { font-size: 0.82rem !important; }

        /* ══════════════════════════════════════════
           CARDS DE PROYECTOS — blancas, borde morado
        ══════════════════════════════════════════ */
        .projects-compact-section { margin-bottom: 12px !important; }
        .compact-section-title {
            color: #ffffff !important;
            font-size: 0.76rem !important;
            font-weight: 700 !important;
            margin-bottom: 8px !important;
            text-shadow: 0 1px 4px rgba(0,0,0,0.30) !important;
        }
        .projects-compact-grid { gap: 8px !important; }
        .project-compact-card {
            background: #ffffff !important;
            border: 1px solid rgba(123,45,139,0.16) !important;
            border-radius: 10px !important;
            padding: 9px 11px !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08) !important;
        }
        .pcc-header { color: inherit !important; font-size: 0.72rem !important; margin-bottom: 6px !important; }
        .pcc-val { color: #3b1055 !important; font-weight: 700 !important; font-size: 0.76rem !important; }
        .pcc-lbl { color: #94a3b8 !important; font-size: 0.58rem !important; }
        .pcc-stat { background: rgba(123,45,139,0.04) !important; border-radius: 6px !important; padding: 4px 3px !important; }
        .pcc-stats { gap: 4px !important; }

        /* ══════════════════════════════════════════
           INFO DEL SISTEMA — card blanca compacta
        ══════════════════════════════════════════ */
        .system-info {
            background: rgba(255,255,255,0.90) !important;
            border: 1px solid rgba(123,45,139,0.14) !important;
            border-radius: 10px !important;
            color: #64748b !important;
            font-size: 0.70rem !important;
            padding: 9px 14px !important;
            margin-top: 0 !important;
        }
        <?php endif; ?>

        /* Animated Background Elements */
        .bg-decoration {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }

        .bg-decoration::before,
        .bg-decoration::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(45deg, rgba(233, 30, 140, 0.1), rgba(233, 30, 140, 0.05));
            animation: float 20s infinite ease-in-out;
        }

        .bg-decoration::before {
            width: 300px;
            height: 300px;
            top: -150px;
            right: -150px;
            animation-delay: -10s;
        }

        .bg-decoration::after {
            width: 200px;
            height: 200px;
            bottom: -100px;
            left: -100px;
            animation-delay: -5s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        /* Modern Header */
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
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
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
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-links {
            display: flex;
            gap: 8px;
            list-style: none;
        }

        .nav-link {
            padding: 10px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            font-size: 14px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .nav-link:hover {
            color: var(--primary-blue);
            background: var(--light-blue);
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: white;
            background: var(--primary-blue);
            box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
        }

        /* Mobile Menu */
        .mobile-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--primary-blue);
            cursor: pointer;
        }

        @media (max-width: 992px) {
            .nav-links {
                position: fixed;
                top: 80px;
                right: -300px;
                width: 280px;
                height: calc(100vh - 80px);
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 20px;
                border-left: 1px solid var(--light-blue);
                transition: var(--transition);
            }

            .nav-links.active {
                right: 0;
            }

            .mobile-toggle {
                display: block;
            }

            .nav-link {
                width: 100%;
                text-align: center;
                padding: 15px;
            }
        }

        /* Filter Section */
        .filter-section {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(240, 249, 255, 0.8));
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            padding: 14px 20px;
            margin-bottom: 14px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }

        .filter-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-blue));
        }

        .filter-title {
            color: var(--dark-blue);
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-controls {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .form-select {
            border: 2px solid var(--light-blue);
            border-radius: var(--border-radius-sm);
            padding: 12px 16px;
            font-weight: 500;
            background: white;
            color: var(--text-primary);
            font-size: 15px;
            min-width: 220px;
            transition: var(--transition);
        }

        .form-select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.1);
            outline: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            border: none;
            padding: 12px 24px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            color: white;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(233, 30, 140, 0.4);
        }

        .btn-outline-primary {
            border: 2px solid var(--primary-blue);
            color: var(--primary-blue);
            background: transparent;
            padding: 10px 20px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-outline-primary:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-2px);
        }

        .month-indicator {
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border: 1px solid var(--glass-border);
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            color: var(--dark-blue);
            font-size: 14px;
        }

        /* Page Title */
        .page-title {
            text-align: center;
            margin-bottom: 10px;
        }

        .page-title h1 {
            font-size: clamp(16px, 2.5vw, 22px);
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 2px;
        }

        .page-subtitle {
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 400;
        }

        /* Dashboard Cards */
        .dashboard-card {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            overflow: hidden;
            position: relative;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-blue), var(--accent-blue));
            opacity: 0;
            transition: var(--transition);
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-shadow-hover);
        }

        .dashboard-card:hover::before {
            opacity: 1;
        }

        /* Summary Section */
        .summary-section {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.9), rgba(233, 30, 140, 0.8));
            border-radius: var(--border-radius);
            padding: 16px 20px;
            margin-bottom: 16px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .summary-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .summary-content {
            position: relative;
            z-index: 2;
        }

        .summary-title {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 10px;
        }

        .summary-item {
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius-sm);
            padding: 10px 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .summary-value {
            font-size: clamp(13px, 1.8vw, 18px);
            font-weight: 800;
            margin-bottom: 3px;
            line-height: 1.1;
        }

        .summary-label {
            font-size: 11px;
            opacity: 0.9;
            font-weight: 500;
        }

        /* Chart Containers */
        .chart-container {
            background: var(--card-bg);
            border-radius: var(--border-radius);
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: var(--card-shadow);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
        }

        .chart-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--dark-blue);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-wrapper {
            position: relative;
            height: 260px;
            min-height: 200px;
        }

        /* ── Ranking scroll body webkit ── */
        .ranking-scroll-body::-webkit-scrollbar { width: 4px; }
        .ranking-scroll-body::-webkit-scrollbar-track { background: transparent; }
        .ranking-scroll-body::-webkit-scrollbar-thumb { background: rgba(217,30,108,0.30); border-radius: 4px; }
        .ranking-scroll-body::-webkit-scrollbar-thumb:hover { background: rgba(217,30,108,0.55); }

        /* ── KPI top cards ── */
        .kpi-card {
            background: rgba(255,255,255,0.97);
            border-radius: 16px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 13px;
            border: 1px solid rgba(233,30,140,0.10);
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            height: 100%;
        }
        .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 28px rgba(0,0,0,0.12); }
        .kpi-icon {
            width: 46px; height: 46px; flex-shrink: 0;
            border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-size: 19px; color: white;
        }
        .kpi-body { flex: 1; min-width: 0; }
        .kpi-val {
            font-size: 1.05rem; font-weight: 800; color: #1e293b;
            line-height: 1.1; margin-bottom: 2px;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .kpi-lbl {
            font-size: 0.60rem; color: #94a3b8; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.9px;
        }

        /* Vendedores Section */
        .vendedores-section {
            background: linear-gradient(135deg, rgba(8, 145, 178, 0.9), rgba(14, 116, 144, 0.8));
            border-radius: var(--border-radius);
            padding: 40px;
            margin-bottom: 40px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .vendedores-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.05"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.05"/><circle cx="50" cy="10" r="1" fill="white" opacity="0.05"/><circle cx="10" cy="90" r="1" fill="white" opacity="0.05"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }
/* Estilos para colapsar/expandir ranking */
.ranking-content {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.5s ease-in-out, opacity 0.3s ease-in-out;
    opacity: 0;
}

.ranking-content.expanded {
    max-height: 10000px; /* Valor alto para permitir contenido dinámico */
    opacity: 1;
}

.ranking-header {
    cursor: pointer;
    user-select: none;
}

.ranking-header:hover {
    background: linear-gradient(135deg, #0a7c9e, #0c5f78);
}

.toggle-icon {
    transition: transform 0.3s ease;
    font-size: 24px;
    margin-left: auto;
}

.toggle-icon.rotated {
    transform: rotate(180deg);
}
        .vendedor-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: var(--border-radius-sm);
            padding: 25px;
            margin-bottom: 20px;
            color: var(--text-primary);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--primary-blue);
        }

        .vendedor-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
        }

        .top-vendedor {
            border-left-color: #ffd700;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), rgba(255, 255, 255, 0.95));
        }

        .ranking-badge {
            position: absolute;
            top: -10px;
            right: -10px;
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #ffd700, #ffed4a);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: #1a1a1a;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .vendedor-nombre {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--dark-blue);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .stat-item {
            background: var(--light-blue);
            border-radius: var(--border-radius-sm);
            padding: 15px 12px;
            text-align: center;
            transition: var(--transition);
        }

        .stat-item:hover {
            background: rgba(233, 30, 140, 0.1);
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary-blue);
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Project Details */
        .project-section {
            margin-bottom: 16px;
        }

        .project-header {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            padding: 10px 16px;
            border-left: 6px solid var(--primary-blue);
            margin-bottom: 0;
            border: 1px solid var(--glass-border);
            border-bottom: none;
        }

        .project-title {
            font-size: 14px;
            font-weight: 700;
            margin: 0;
            color: var(--dark-blue);
        }

        .project-cards {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: 0 0 var(--border-radius) var(--border-radius);
            padding: 12px;
            border: 1px solid var(--glass-border);
            border-top: none;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 10px;
        }

        .metric-card {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), rgba(233, 30, 140, 0.02));
            border-radius: var(--border-radius-sm);
            padding: 12px 10px;
            text-align: center;
            border: 1px solid rgba(233, 30, 140, 0.1);
            transition: var(--transition);
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(233, 30, 140, 0.1);
        }

        .metric-icon {
            font-size: 18px;
            margin-bottom: 6px;
            color: var(--primary-blue);
        }

        .metric-value {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 3px;
            color: var(--text-primary);
        }

        .metric-label {
            font-size: 11px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        /* Loading Overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(240, 249, 255, 0.95);
            backdrop-filter: blur(10px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-content {
            text-align: center;
            color: var(--primary-blue);
        }
.form-control[type="date"] {
    border: 2px solid var(--light-blue);
    border-radius: var(--border-radius-sm);
    padding: 12px 16px;
    font-weight: 500;
    background: white;
    color: var(--text-primary);
    font-size: 15px;
    min-width: 200px;
    transition: var(--transition);
}

.form-control[type="date"]:focus {
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.1);
    outline: none;
}
        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(233, 30, 140, 0.2);
            border-top: 4px solid var(--primary-blue);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            body { padding-top: 80px; }

            .header-content { padding: 10px 20px; }

            .filter-section, .summary-section, .vendedores-section {
                margin-left: 15px;
                margin-right: 15px;
                padding: 25px 20px;
            }

            .filter-controls {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .form-select, .btn-primary, .btn-outline-primary {
                width: 100%;
            }

            .summary-grid {
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .metrics-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .chart-wrapper {
                height: 300px;
            }
        }

        @media (max-width: 480px) {
            .summary-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
        }

        /* Animation Classes */
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease-out forwards;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in {
            opacity: 0;
            transform: translateX(-20px);
            animation: slideInRight 0.6s ease-out forwards;
        }

        @keyframes slideInRight {
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Badge Styles */
        .proyecto-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin: 3px;
            color: white;
            background: var(--primary-blue);
            box-shadow: 0 2px 8px rgba(233, 30, 140, 0.2);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
        }

        .bg-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue)) !important;
        }

        .bg-warning {
            background: linear-gradient(135deg, #f59e0b, #d97706) !important;
        }

        /* Alert Styles */
        .alert {
            border-radius: var(--border-radius-sm);
            border: none;
            padding: 20px;
            backdrop-filter: blur(10px);
        }

        .alert-info {
            background: rgba(233, 30, 140, 0.1);
            color: var(--dark-blue);
            border-left: 4px solid var(--primary-blue);
        }

        /* Footer Info */
        .system-info {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            border-radius: var(--border-radius);
            padding: 20px;
            text-align: center;
            color: var(--text-secondary);
            font-size: 13px;
            border: 1px solid var(--glass-border);
            margin-top: 40px;
        }
        /* ============================================
   🏆 RANKING PREMIUM DE VENDEDORES
   ============================================ */

.ranking-container {
    background: linear-gradient(135deg, rgba(8, 145, 178, 0.05), rgba(14, 116, 144, 0.02));
    border-radius: 16px;
    padding: 0;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.07);
}

.ranking-header {
    background: linear-gradient(135deg, #D91E6C, #8B4789);
    padding: 14px 20px;
    position: relative;
    overflow: hidden;
}

.ranking-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1), transparent);
    border-radius: 50%;
}

.ranking-title-section {
    display: flex;
    align-items: center;
    gap: 20px;
    position: relative;
    z-index: 2;
}

.trophy-icon {
    font-size: 30px;
    animation: bounce 2s infinite;
}

.ranking-title {
    font-size: 18px;
    font-weight: 800;
    color: white;
    margin: 0;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.ranking-subtitle {
    color: rgba(255, 255, 255, 0.9);
    font-size: 12px;
    margin: 2px 0 0 0;
}

/* ===== PODIO TOP 3 ===== */
.podium-section {
    padding: 24px 20px;
    background: white;
}

.podium-container {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
    align-items: flex-end;
}

.podium-item {
    position: relative;
    animation: fadeInUp 0.6s ease-out forwards;
    opacity: 0;
}

.podium-item:nth-child(1) { animation-delay: 0.2s; }
.podium-item:nth-child(2) { animation-delay: 0s; }
.podium-item:nth-child(3) { animation-delay: 0.4s; }

.podium-card {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(250, 250, 250, 0.8));
    border-radius: 14px;
    padding: 16px 12px;
    text-align: center;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
    border: 2px solid var(--podium-color);
    position: relative;
    transition: transform 0.3s ease;
}

.podium-card:hover {
    transform: translateY(-10px);
}

.medal-badge {
    position: absolute;
    top: -12px;
    right: -6px;
    font-size: 28px;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
    animation: rotate 3s infinite ease-in-out;
}

@keyframes rotate {
    0%, 100% { transform: rotate(-5deg); }
    50% { transform: rotate(5deg); }
}

.podium-avatar {
    width: 50px;
    height: 50px;
    margin: 0 auto 8px;
    background: linear-gradient(135deg, var(--podium-color), rgba(255, 255, 255, 0.5));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: white;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

.podium-name {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 8px 0;
}

.podium-stats {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin-bottom: 8px;
}

.podium-stat {
    background: var(--light-blue);
    border-radius: 7px;
    padding: 5px 8px;
    display: flex;
    align-items: center;
    gap: 7px;
    transition: all 0.3s ease;
}

.podium-stat:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(233, 30, 140, 0.2);
}

.podium-stat i {
    font-size: 13px;
    color: var(--primary-blue);
}

.podium-stat.primary i { color: #3b82f6; }
.podium-stat.success i { color: #10b981; }
.podium-stat.info i { color: #E91E8C; }

.stat-info {
    text-align: left;
    flex: 1;
}

.stat-value {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #1e293b;
}

.stat-label {
    display: block;
    font-size: 11px;
    color: #64748b;
    text-transform: uppercase;
}

.podium-projects {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: center;
}

.project-tag {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    color: white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.project-tag.more {
    background: #64748b;
}

.podium-base {
    height: calc(var(--podium-height) * 0.4);
    background: linear-gradient(180deg, var(--podium-color), rgba(255, 255, 255, 0.3));
    border-radius: 8px 8px 0 0;
    margin-top: 10px;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding-top: 8px;
    box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
}

.rank-number {
    font-size: 24px;
    font-weight: 900;
    color: white;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

/* ===== TABLA DE RANKING ===== */
.ranking-table-section {
    padding: 16px 20px;
    background: linear-gradient(to bottom, white, #f8fafc);
}

.section-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--dark-blue);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-scroll {
    overflow-x: auto;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.ranking-table {
    width: 100%;
    background: white;
    border-collapse: collapse;
}

.ranking-table thead {
    background: linear-gradient(135deg, #D91E6C, #8B4789);
}

.ranking-table th {
    padding: 18px 15px;
    color: white;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.5px;
}

.ranking-table .rank-col { width: 80px; text-align: center; }
.ranking-table .seller-col { width: 200px; }
.ranking-table .stat-col { width: 120px; text-align: center; }
.ranking-table .amount-col { width: 180px; }
.ranking-table .projects-col { width: 250px; }

.seller-row {
    border-bottom: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}

.seller-row:hover {
    background: rgba(233, 30, 140, 0.03);
    transform: scale(1.01);
}

.seller-row.top-seller {
    background: linear-gradient(90deg, rgba(255, 215, 0, 0.08), transparent);
}

.seller-row td {
    padding: 20px 15px;
    vertical-align: middle;
}

.rank-badge {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #e2e8f0, #cbd5e1);
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    position: relative;
}

.rank-badge.gold {
    background: linear-gradient(135deg, #FFD700, #FFA500);
    color: #1a1a1a;
}

.rank-badge.silver {
    background: linear-gradient(135deg, #C0C0C0, #A8A8A8);
    color: #1a1a1a;
}

.rank-badge.bronze {
    background: linear-gradient(135deg, #CD7F32, #B87333);
    color: white;
}

.rank-badge i {
    position: absolute;
    top: -8px;
    right: -8px;
    font-size: 16px;
}

.seller-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.seller-avatar {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 18px;
}

.seller-name {
    font-weight: 600;
    color: #1e293b;
    font-size: 15px;
}

.stat-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 14px;
}

.stat-badge.sold {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.05));
    color: #059669;
}

.stat-badge.reserved {
    background: linear-gradient(135deg, rgba(245, 158, 11, 0.1), rgba(245, 158, 11, 0.05));
    color: #d97706;
}

.stat-badge.clients {
    background: linear-gradient(135deg, rgba(233, 30, 140, 0.1), rgba(233, 30, 140, 0.05));
    color: #D91E6C;
}

.stat-badge strong {
    font-size: 16px;
}

.today-badge {
    background: #ef4444;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 600;
    margin-left: 6px;
}

.amount-info {
    text-align: right;
}

.amount-total {
    display: block;
    font-size: 17px;
    font-weight: 700;
    color: var(--primary-blue);
    margin-bottom: 6px;
}

.amount-breakdown {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    font-size: 12px;
    color: #64748b;
}

.breakdown-item {
    display: flex;
    align-items: center;
    gap: 4px;
}

.projects-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.project-tag-mini {
    padding: 5px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    color: white;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}

.project-tag-mini.more {
    background: #94a3b8;
}

.empty-ranking {
    background: white;
    border-radius: 20px;
    padding: 80px 40px;
    text-align: center;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.05);
}

.empty-ranking i {
    font-size: 80px;
    color: #cbd5e1;
    margin-bottom: 20px;
}

.empty-ranking h3 {
    font-size: 24px;
    color: #475569;
    margin-bottom: 10px;
}

.empty-ranking p {
    color: #94a3b8;
    font-size: 16px;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 1024px) {
    .podium-container {
        gap: 20px;
    }

    .podium-card {
        padding: 20px 15px;
    }
}

@media (max-width: 768px) {
    .podium-container {
        grid-template-columns: 1fr;
    }

    .podium-item {
        max-width: 400px;
        margin: 0 auto;
    }

    .podium-base {
        height: 120px !important;
    }

    .ranking-table-section {
        padding: 20px 15px;
    }

    .table-scroll {
        margin: 0 -15px;
    }
}
        /* Compact Projects Section */
        /* ── PROYECTO CARDS premium ── */
        .projects-compact-section { margin-bottom: 20px; }
        .compact-section-title {
            font-size: 14px; font-weight: 700; color: var(--dark-blue);
            margin-bottom: 14px; display: flex; align-items: center; gap: 8px;
        }
        /* 4 cards per row, compact */
        .projects-compact-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }
        @media (max-width: 1100px) { .projects-compact-grid { grid-template-columns: repeat(2,1fr); } }
        @media (max-width: 600px)  { .projects-compact-grid { grid-template-columns: 1fr; } }

        /* ── PROJECT CARD ── */
        .project-premium-card {
            border-radius: 16px; overflow: hidden; position: relative;
            cursor: pointer; text-decoration: none;
            display: flex; flex-direction: column; color: #1e293b !important;
            background: #ffffff;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            min-height: 240px;
        }
        .project-premium-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 44px rgba(0,0,0,0.22) !important;
            color: #1e293b !important;
        }

        /* Colored header section */
        .ppc-card-header {
            padding: 13px 15px 12px;
            flex-shrink: 0;
        }

        /* Badge hoy */
        .ppc-chip-wrapper { position: relative; display: inline-flex; }
        .ppc-today-badge {
            position: absolute; top: -7px; right: -10px; z-index: 10;
            background: #fbbf24;
            border: none; color: #1a1a1a;
            font-size: 0.50rem; font-weight: 900; padding: 2px 6px; border-radius: 20px;
            letter-spacing: 0.4px; white-space: nowrap;
            box-shadow: 0 2px 8px rgba(0,0,0,0.28);
        }

        /* White content area */
        .ppc-card-content {
            position: relative;
            padding: 12px 15px 13px;
            display: flex; flex-direction: column; flex: 1;
        }

        /* Top row: chip + project name (inside colored header) */
        .ppc-card-top {
            display: flex; justify-content: space-between; align-items: flex-start;
        }
        /* Chip on colored background */
        .ppc-chip {
            width: 38px; height: 38px;
            background: rgba(255,255,255,0.25);
            border: 1.5px solid rgba(255,255,255,0.55);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            transition: background 0.30s ease;
            backdrop-filter: blur(4px);
        }
        .project-premium-card:hover .ppc-chip { background: rgba(255,255,255,0.40); }
        .ppc-chip svg { width: 20px; height: 20px; fill: white; }

        /* Brand — white text on colored header */
        .ppc-brand { text-align: right; }
        .ppc-brand-name {
            font-size: 1.0rem; font-weight: 900;
            letter-spacing: 2.5px; line-height: 1;
            color: #ffffff;
            text-shadow: 0 1px 8px rgba(0,0,0,0.25);
        }
        .ppc-brand-type {
            font-size: 0.46rem; color: rgba(255,255,255,0.88);
            font-weight: 700; letter-spacing: 2px; margin-top: 3px;
        }

        /* Main large number */
        .ppc-main-stat { margin-bottom: 10px; }
        .ppc-main-val {
            font-size: 2.4rem; font-weight: 900; color: #0f172a;
            letter-spacing: 3px; line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .ppc-main-lbl {
            font-size: 0.46rem; color: rgba(0,0,0,0.50);
            letter-spacing: 1.5px; text-transform: uppercase;
            font-weight: 700; margin-top: 4px;
        }

        /* Divider */
        .ppc-card-divider {
            height: 1.5px;
            margin: 0 0 10px 0;
            border-radius: 2px;
        }

        /* Three fields — Ingresos grande arriba, Egresos+Reservados abajo */
        .ppc-card-bottom {
            display: flex; flex-direction: column; gap: 0;
            margin-bottom: 10px; flex: 1;
        }
        .ppc-field-hero {
            padding-bottom: 7px; margin-bottom: 7px;
            border-bottom: 1px solid rgba(0,0,0,0.07);
        }
        .ppc-field-hero-val {
            font-size: 1.38rem; font-weight: 900;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.15;
        }
        .ppc-field-row {
            display: flex; gap: 0; align-items: flex-start;
        }
        .ppc-field {
            flex: 1; min-width: 0; overflow: hidden;
            padding-right: 7px; margin-right: 7px;
            border-right: 1.5px solid rgba(0,0,0,0.08);
        }
        .ppc-field:last-child { border-right: none; padding-right: 0; margin-right: 0; }
        .ppc-field-label {
            font-size: 0.44rem; color: rgba(0,0,0,0.42);
            font-weight: 800; text-transform: uppercase; letter-spacing: 0.2px; margin-bottom: 3px;
            white-space: nowrap;
        }
        .ppc-field-value {
            font-size: 0.96rem; font-weight: 800; color: #0f172a;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        /* Flujo de caja footer */
        .ppc-flujo-strip {
            border-radius: 8px;
            padding: 7px 10px;
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
        }
        .ppc-flujo-strip-label {
            font-size: 0.48rem; white-space: nowrap; flex-shrink: 0;
            font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
            display: flex; align-items: center; gap: 4px;
        }
        .ppc-flujo-strip-val {
            font-size: 0.95rem; font-weight: 900; white-space: nowrap;
        }
    </style>
</head>
<body>
    <!-- Background Decoration -->
    <div class="bg-decoration"></div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <h5>Cargando Dashboard...</h5>
            <p>Procesando datos empresariales</p>
        </div>
    </div>

    <!-- Modern Header -->
    <header class="modern-header">
        <div class="header-content">
            <div class="logo-section">
                <img src="beatriz.png" alt="Inmobiliaria Beatriz Campos" style="height:70px;margin-right:10px;">
                <div class="logo-text">Inmobiliaria Beatriz Campos</div>
            </div>

            <button class="mobile-toggle" id="mobileToggle">
                <i class="fas fa-bars"></i>
            </button>

            <nav>
                                                <ul class="nav-links" id="navLinks">
                    <li><a href="victordash.php" class="nav-link"><i class="fas fa-home"></i> VICTOR</a></li>
                    <li><a href="hogardash.php" class="nav-link"><i class="fas fa-home"></i> HOGAR</a></li>
                    <li><a href="auroradash.php" class="nav-link"><i class="fas fa-star"></i> AURORA</a></li>
                    <li><a href="colinadash.php" class="nav-link"><i class="fas fa-mountain"></i> COLINA</a></li>
                    <li><a href="loginguindales.php" class="nav-link" style="background:linear-gradient(135deg,#E91E8C,#D91E6C);color:white;font-weight:700;"><i class="fas fa-arrow-left"></i> Volver al Dashboard</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container-fluid">
        <!-- Page Title -->
        <div class="page-title fade-in">
            <h1><i class="fas fa-chart-pie"></i> Inmobiliaria Beatriz Campos</h1>
            <p class="page-subtitle">Dashboard General</p>
        </div>


        <!-- ── Fila de KPIs ── -->
        <div class="row mb-3">
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <div class="kpi-card fade-in">
                    <div class="kpi-icon" style="background:linear-gradient(135deg,#E91E8C,#9B2D8B);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="kpi-body">
                        <div class="kpi-val"><?php echo number_format(
                            $totalesGenerales["clientes_total"],
                        ); ?></div>
                        <div class="kpi-lbl">Clientes</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <div class="kpi-card fade-in">
                    <div class="kpi-icon" style="background:linear-gradient(135deg,#10b981,#059669);">
                        <i class="fas fa-circle-arrow-up"></i>
                    </div>
                    <div class="kpi-body">
                        <div class="kpi-val" style="color:#10b981;"><?php echo formatoSoles(
                            $totalesGenerales["ingresos_mes"],
                        ); ?></div>
                        <div class="kpi-lbl">Ingresos</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-card fade-in">
                    <div class="kpi-icon" style="background:linear-gradient(135deg,#ef4444,#dc2626);">
                        <i class="fas fa-circle-arrow-down"></i>
                    </div>
                    <div class="kpi-body">
                        <div class="kpi-val" style="color:#ef4444;"><?php echo formatoSoles(
                            $totalesGenerales["egresos_mes"],
                        ); ?></div>
                        <div class="kpi-lbl">Egresos</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="kpi-card fade-in">
                    <div class="kpi-icon" style="background:linear-gradient(135deg,<?php echo $totalesGenerales[
                        "flujo_caja_mes"
                    ] >= 0
                        ? "#0891b2,#0e7490"
                        : "#f97316,#ea580c"; ?>);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="kpi-body">
                        <div class="kpi-val" style="color:<?php echo $totalesGenerales[
                            "flujo_caja_mes"
                        ] >= 0
                            ? "#0891b2"
                            : "#f97316"; ?>;"><?php echo formatoSoles(
    $totalesGenerales["flujo_caja_mes"],
); ?></div>
                        <div class="kpi-lbl">Flujo de Caja</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts + Panel derecho -->
        <div class="row mb-4" style="align-items: stretch;">
            <!-- Gráficas lado a lado (izquierda) -->
            <div class="col-lg-8" style="display:flex; flex-direction:column;">
                <div class="row" style="flex:1; align-items:stretch;">
                    <div class="col-6" style="display:flex; flex-direction:column;">
                        <div class="chart-container fade-in" style="margin-bottom:0; flex:1; display:flex; flex-direction:column;">
                            <h5 class="chart-title">
                                <i class="fas fa-chart-bar"></i> Análisis Financiero por Proyecto
                            </h5>
                            <div class="chart-wrapper" style="flex:1; min-height:200px;">
                                <canvas id="ingresosChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-6" style="display:flex; flex-direction:column;">
                        <div class="chart-container fade-in" style="margin-bottom:0; flex:1; display:flex; flex-direction:column;">
                            <h5 class="chart-title">
                                <i class="fas fa-chart-pie"></i> Distribución de Flujo
                            </h5>
                            <div class="chart-wrapper" style="flex:1; min-height:200px;">
                                <canvas id="flujoCajaChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel derecho: ranking compacto -->
            <div class="col-lg-4" style="display:flex; flex-direction:column;">

                <!-- Ranking compacto de asesores -->
                <?php if (!empty($vendedoresConsolidados)): ?>
                <div class="fade-in" style="
                    border-radius: 14px;
                    overflow: hidden;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.10);
                    border: 1px solid rgba(123,45,139,0.18);
                    display: flex; flex-direction: column; flex: 1;
                ">
                    <div class="ranking-header" style="border-radius:0; cursor:default; padding:12px 16px; flex-shrink:0;">
                        <div class="ranking-title-section">
                            <div class="trophy-icon" style="font-size:1.2rem;">🏆</div>
                            <div style="flex:1;">
                                <h2 class="ranking-title" style="font-size:13px;">Ranking Ejecutivos</h2>
                                <p class="ranking-subtitle" style="font-size:0.68rem;"><?php echo $etiquetaPeriodo; ?></p>
                            </div>
                        </div>
                    </div>
                    <div style="background:#fff; padding:10px; overflow-y:auto; flex:1;
                        scrollbar-width:thin; scrollbar-color:rgba(217,30,108,0.25) transparent;"
                        class="ranking-scroll-body">
                        <?php
                        $sidePos = 0;
                        foreach ($vendedoresConsolidados as $v):

                            $sidePos++;
                            if ($sidePos > 3) {
                                break;
                            }
                            $medal =
                                $sidePos === 1
                                    ? "🥇"
                                    : ($sidePos === 2
                                        ? "🥈"
                                        : "🥉");
                            $borderColor =
                                $sidePos === 1
                                    ? "#FFD700"
                                    : ($sidePos === 2
                                        ? "#C0C0C0"
                                        : "#CD7F32");
                            $bgColor =
                                $sidePos === 1
                                    ? "linear-gradient(135deg,rgba(255,215,0,0.10),rgba(255,255,255,0.98))"
                                    : "#fff";
                            ?>
                        <div style="
                            background:<?php echo $bgColor; ?>;
                            border:1.5px solid <?php echo $borderColor; ?>;
                            border-radius:10px; padding:10px 12px; margin-bottom:8px;
                            box-shadow:0 2px 6px rgba(0,0,0,0.06);
                        ">
                            <div style="display:flex; align-items:center; gap:9px; margin-bottom:6px;">
                                <div style="
                                    width:34px; height:34px; border-radius:50%;
                                    background:linear-gradient(135deg,#D91E6C,#8B4789);
                                    display:flex; align-items:center; justify-content:center;
                                    color:#fff; font-size:13px; font-weight:700; flex-shrink:0;
                                "><?php echo strtoupper(
                                    substr($v["nombre"], 0, 2),
                                ); ?></div>
                                <div style="flex:1; min-width:0;">
                                    <div style="font-weight:700; font-size:12px; color:#1a1a2e; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?php echo htmlspecialchars(
                                            $v["nombre"],
                                        ); ?>
                                    </div>
                                    <div style="font-size:10px; color:#888;"><?php echo $medal; ?> Posición <?php echo $sidePos; ?></div>
                                </div>
                                <div style="font-weight:800; font-size:12px; color:#D91E6C; white-space:nowrap;">
                                    <?php echo formatoSoles(
                                        $v["valor_vendido_mes"],
                                    ); ?>
                                </div>
                            </div>
                            <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:5px; font-size:10px; text-align:center;">
                                <div style="background:#fef3fb; border-radius:6px; padding:4px 3px;">
                                    <div style="font-weight:700; color:#D91E6C;"><?php echo $v[
                                        "lotes_vendidos"
                                    ]; ?></div>
                                    <div style="color:#888;">Contado</div>
                                </div>
                                <div style="background:#f0f7ff; border-radius:6px; padding:4px 3px;">
                                    <div style="font-weight:700; color:#0891b2;"><?php echo $v[
                                        "lotes_financiamiento"
                                    ]; ?></div>
                                    <div style="color:#888;">Financ.</div>
                                </div>
                                <div style="background:#fffbeb; border-radius:6px; padding:4px 3px;">
                                    <div style="font-weight:700; color:#d97706;"><?php echo $v[
                                        "lotes_reservados"
                                    ]; ?></div>
                                    <div style="color:#888;">Reserv.</div>
                                </div>
                            </div>
                        </div>
                        <?php
                        endforeach;
                        ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="fade-in" style="
                    border-radius: 14px;
                    overflow: hidden;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.10);
                    border: 1px solid rgba(123,45,139,0.18);
                    display: flex; flex-direction: column; flex: 1;
                ">
                    <!-- Header igual al ranking real -->
                    <div class="ranking-header" style="border-radius:0; cursor:default; padding:12px 16px; flex-shrink:0;">
                        <div class="ranking-title-section">
                            <div class="trophy-icon" style="font-size:1.2rem;">🏆</div>
                            <div style="flex:1;">
                                <h2 class="ranking-title" style="font-size:13px;">Ranking Ejecutivos</h2>
                                <p class="ranking-subtitle" style="font-size:0.68rem;"><?php echo $etiquetaPeriodo; ?></p>
                            </div>
                        </div>
                    </div>
                    <!-- Placeholder body -->
                    <div style="
                        background:#fff; flex:1;
                        display:flex; flex-direction:column;
                        align-items:center; justify-content:center;
                        padding:30px 20px; text-align:center;
                        gap:14px;
                    ">
                        <div style="font-size:3rem; opacity:0.25;">🏆</div>
                        <div>
                            <div style="font-weight:700; font-size:13px; color:#3D1054; margin-bottom:6px;">
                                Sin actividad en <?php echo $etiquetaPeriodo; ?>
                            </div>
                            <div style="font-size:11px; color:#94a3b8; line-height:1.5;">
                                Aquí se visualizará el ranking de<br>ejecutivos cuando haya ventas,<br>reservas o clientes registrados.
                            </div>
                        </div>
                        <div style="
                            display:flex; gap:6px; flex-wrap:wrap; justify-content:center; margin-top:4px;
                        ">
                            <span style="background:#fef3fb; border:1px solid #f9a8d4; color:#D91E6C; border-radius:20px; padding:3px 10px; font-size:10px; font-weight:600;">🥇 1er lugar</span>
                            <span style="background:#f8fafc; border:1px solid #cbd5e1; color:#64748b; border-radius:20px; padding:3px 10px; font-size:10px; font-weight:600;">🥈 2do lugar</span>
                            <span style="background:#fffbeb; border:1px solid #fcd34d; color:#92400e; border-radius:20px; padding:3px 10px; font-size:10px; font-weight:600;">🥉 3er lugar</span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div><!-- fin col-lg-4 -->
        </div><!-- fin row charts -->


        <!-- Detalles por Proyecto (compacto) -->
        <div class="projects-compact-section fade-in">
            <h5 class="compact-section-title">
                <i class="fas fa-home"></i> Proyectos Residenciales — <?php echo $etiquetaPeriodo; ?>
            </h5>
            <div class="projects-compact-grid">
                <?php
                $dashUrls = [
                    "victor" => "victordash.php",
                    "hogar" => "hogardash.php",
                    "aurora" => "auroradash.php",
                    "colina" => "colinadash.php",
                ];
                foreach ($todasLasEstadisticas as $dbKey => $stats):
                    $dashUrl = $dashUrls[$dbKey] ?? "#"; ?>
                    <?php if (isset($stats["error"])): ?>
                        <div class="project-premium-card" style="border:2.5px solid #ef4444; box-shadow:0 8px 28px rgba(239,68,68,0.22), 0 2px 8px rgba(0,0,0,0.08);">
                            <div class="ppc-card-header" style="background:#ef4444;">
                                <div class="ppc-card-top">
                                    <div class="ppc-chip">
                                        <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                                    </div>
                                    <div class="ppc-brand">
                                        <div class="ppc-brand-name"><?php echo str_replace(
                                            "RESIDENCIAL ",
                                            "",
                                            $databases[$dbKey]["name"],
                                        ); ?></div>
                                        <div class="ppc-brand-type">RESIDENCIAL</div>
                                    </div>
                                </div>
                            </div>
                            <div class="ppc-card-content">
                                <div class="ppc-main-stat" style="margin-top:auto;">
                                    <div class="ppc-main-val" style="font-size:1.4rem;color:#f87171;">Sin conexión</div>
                                    <div class="ppc-main-lbl">Error de conexión</div>
                                </div>
                                <div class="ppc-card-divider" style="background:linear-gradient(90deg,#ef444455,transparent,#ef444455); margin-top:auto;"></div>
                                <div class="ppc-flujo-strip" style="background:#ef444411; border:1.5px solid #ef444444; border-left:4px solid #ef4444;">
                                    <span class="ppc-flujo-strip-label" style="color:#ef4444;"><i class="fas fa-exclamation-triangle"></i> Error</span>
                                    <span style="font-size:0.75rem;font-weight:700;color:#f87171;"><?php echo $stats[
                                        "mensaje"
                                    ]; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php else:
                        $c = $stats["color"];
                        $shortName = str_replace(
                            "RESIDENCIAL ",
                            "",
                            $stats["db_name"],
                        );
                        ?>
                        <a class="project-premium-card"
                           href="<?php echo $dashUrl; ?>"
                           target="<?php echo $embedded
                               ? "_parent"
                               : "_self"; ?>"
                           style="border:2.5px solid <?php echo $c; ?>; box-shadow:0 8px 28px <?php echo $c; ?>33, 0 2px 8px rgba(0,0,0,0.08);">
                            <!-- Colored header -->
                            <div class="ppc-card-header" style="background:<?php echo $c; ?>;">
                                <div class="ppc-card-top">
                                    <div class="ppc-chip-wrapper">
                                        <div class="ppc-chip">
                                            <svg viewBox="0 0 24 24"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                                        </div>
                                        <?php if (
                                            $esMesActual &&
                                            $stats["clientes_hoy"] > 0
                                        ): ?>
                                        <div class="ppc-today-badge">+<?php echo $stats[
                                            "clientes_hoy"
                                        ]; ?> hoy</div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ppc-brand">
                                        <div class="ppc-brand-name"><?php echo $shortName; ?></div>
                                        <div class="ppc-brand-type">RESIDENCIAL</div>
                                    </div>
                                </div>
                            </div>
                            <!-- White content area -->
                            <div class="ppc-card-content">
                                <!-- Main big number -->
                                <div class="ppc-main-stat">
                                    <div class="ppc-main-val"><?php echo number_format(
                                        $stats["clientes_total"],
                                    ); ?></div>
                                    <div class="ppc-main-lbl">Clientes totales · <?php echo $etiquetaPeriodo; ?></div>
                                </div>
                                <!-- Divider with project color -->
                                <div class="ppc-card-divider" style="background:linear-gradient(90deg, <?php echo $c; ?>55, transparent, <?php echo $c; ?>55);"></div>
                                <!-- Ingresos grande arriba / Egresos+Reservados abajo -->
                                <div class="ppc-card-bottom">
                                    <div class="ppc-field-hero">
                                        <div class="ppc-field-label">Ingresos</div>
                                        <div class="ppc-field-hero-val" style="color:#10b981;"><?php echo formatoSoles(
                                            $stats["ingresos_mes"],
                                        ); ?></div>
                                    </div>
                                    <div class="ppc-field-row">
                                        <div class="ppc-field">
                                            <div class="ppc-field-label">Egresos</div>
                                            <div class="ppc-field-value" style="color:#ef4444;"><?php echo formatoSoles(
                                                $stats["egresos_mes"],
                                            ); ?></div>
                                        </div>
                                        <div class="ppc-field">
                                            <div class="ppc-field-label">Reservados</div>
                                            <div class="ppc-field-value" style="color:<?php echo $c; ?>;"><?php echo $stats[
    "lotes_reservados"
]; ?></div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Flujo de caja footer -->
                                <div class="ppc-flujo-strip" style="background:<?php echo $c; ?>11; border:1.5px solid <?php echo $c; ?>44; border-left:4px solid <?php echo $c; ?>;">
                                    <span class="ppc-flujo-strip-label" style="color:<?php echo $c; ?>;"><i class="fas fa-chart-line"></i> Flujo de Caja</span>
                                    <span class="ppc-flujo-strip-val" style="color:<?php echo $c; ?>;"><?php echo formatoSoles(
    $stats["flujo_caja_mes"],
); ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endif; ?>
                <?php
                endforeach;
                ?>
            </div>
        </div>

        <!-- System Information -->
        <div class="system-info fade-in">
            <div class="row">
                <div class="col-md-12">
                    <i class="fas fa-info-circle"></i> <strong>Información del Sistema</strong><br>
                    <div class="mt-2">
                        <i class="fas fa-clock"></i> Última actualización: <?php echo date(
                            "d/m/Y H:i:s",
                        ); ?> (Lima, Perú) |
                        <i class="fas fa-database"></i> Proyectos conectados: <?php echo count(
                            $databases,
                        ); ?> |
                      <i class="fas fa-calendar-alt"></i> Período: <?php echo $etiquetaPeriodo; ?>
                        <?php if (!$esMesActual): ?>
                            <span class="badge bg-warning ms-2">Histórico</span>
                        <?php else: ?>
                            <span class="badge bg-success ms-2">Actual</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script>
        // Variables PHP para JavaScript - DEFINIR PRIMERO
        const estadisticas = <?php echo json_encode($todasLasEstadisticas); ?>;
        const totalesGenerales = <?php echo json_encode($totalesGenerales); ?>;
        const esMesActual = <?php echo json_encode($esMesActual); ?>;

        // Loading functions
        function showLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if (overlay) overlay.style.display = 'flex';
        }

        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if (overlay) overlay.style.display = 'none';
        }

        // Filter functions
        function submitFilter() {
            showLoading();
            document.getElementById('filterForm').submit();
        }

function cambiarTipoFiltro() {
    const tipo = document.getElementById('tipo_filtro').value;
    const filtroNormal = document.getElementById('filtro-normal');
    const filtroRango = document.getElementById('filtro-rango');

    if (tipo === 'rango') {
        filtroNormal.style.display = 'none';
        filtroRango.style.display = 'flex';
    } else {
        filtroNormal.style.display = 'block';
        filtroRango.style.display = 'none';
        showLoading();
        window.location.href = '?tipo_filtro=' + tipo;
    }
}
function resetToCurrentMonth() {
    showLoading();
    window.location.href = '?tipo_filtro=mes';
}

        // Initialize charts
        function initCharts() {
            try {
                // Verificar si Chart está disponible
                if (typeof Chart === 'undefined') {
                    console.error('Chart.js no está disponible');
                    return;
                }

                console.log('Inicializando gráficos con datos:', estadisticas);

                // Prepare data for charts
                const proyectos = [];
                const ingresos = [];
                const egresos = [];
                const flujosCaja = [];
                const colores = [];

                // Validar que estadisticas esté definido
                if (typeof estadisticas === 'undefined' || !estadisticas) {
                    console.error('No hay datos de estadísticas disponibles');
                    return;
                }

                Object.entries(estadisticas).forEach(([key, stats]) => {
                    if (stats && !stats.error) {
                        proyectos.push((stats.db_name || 'Proyecto').replace('Proyecto ', ''));
                        ingresos.push(parseFloat(stats.ingresos_mes) || 0);
                        egresos.push(parseFloat(stats.egresos_mes) || 0);
                        flujosCaja.push(parseFloat(stats.flujo_caja_mes) || 0);
                        colores.push(stats.color || '#E91E8C');
                    }
                });

                console.log('Datos procesados:', { proyectos, ingresos, egresos });

                // Ingresos Chart
                const ingresosCanvas = document.getElementById('ingresosChart');
                if (ingresosCanvas && proyectos.length > 0) {
                    const ctxIngresos = ingresosCanvas.getContext('2d');

                    new Chart(ctxIngresos, {
                        type: 'bar',
                        data: {
                            labels: proyectos,
                            datasets: [{
                                label: 'Ingresos',
                                data: ingresos,
                                backgroundColor: colores.map(color => color + '80'),
                                borderColor: colores,
                                borderWidth: 2,
                                borderRadius: 6,
                                borderSkipped: false,
                            }, {
                                label: 'Egresos',
                                data: egresos,
                                backgroundColor: colores.map(color => color + '40'),
                                borderColor: colores.map(color => color + '60'),
                                borderWidth: 1,
                                borderRadius: 6,
                                borderSkipped: false,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                intersect: false,
                                mode: 'index'
                            },
                            plugins: {
                                legend: {
                                    position: 'top',
                                    labels: {
                                        padding: 20,
                                        usePointStyle: true,
                                        font: {
                                            size: 12,
                                            weight: '500'
                                        }
                                    }
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(255, 255, 255, 0.95)',
                                    titleColor: '#1e293b',
                                    bodyColor: '#64748b',
                                    borderColor: '#FFF0F8',
                                    borderWidth: 1,
                                    cornerRadius: 8,
                                    displayColors: true,
                                    callbacks: {
                                        label: function(context) {
                                            const value = context.parsed.y || 0;
                                            return context.dataset.label + ': S/. ' +
                                                   value.toLocaleString('es-PE', {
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
                                    grid: {
                                        color: 'rgba(233, 30, 140, 0.1)',
                                    },
                                    ticks: {
                                        callback: function(value) {
                                            return 'S/. ' + value.toLocaleString('es-PE');
                                        },
                                        font: {
                                            size: 11
                                        }
                                    }
                                },
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        maxRotation: 45,
                                        font: {
                                            size: 11,
                                            weight: '500'
                                        }
                                    }
                                }
                            }
                        }
                    });

                    console.log('Gráfico de ingresos creado exitosamente');
                }

                // Flujo de Caja Chart
                const flujoCanvas = document.getElementById('flujoCajaChart');
                if (flujoCanvas && flujosCaja.length > 0) {
                    const ctxFlujo = flujoCanvas.getContext('2d');

                    const positivos = flujosCaja.filter(f => f > 0);
                    const negativos = flujosCaja.filter(f => f < 0);
                    const neutros = flujosCaja.filter(f => f === 0);

                    const chartData = [];
                    const chartLabels = [];
                    const chartColors = [];

                    if (positivos.length > 0) {
                        const totalPositivos = positivos.reduce((a, b) => a + b, 0);
                        chartData.push(totalPositivos);
                        chartLabels.push(`Flujos Positivos (${positivos.length})`);
                        chartColors.push('#10b981');
                    }

                    if (negativos.length > 0) {
                        const totalNegativos = Math.abs(negativos.reduce((a, b) => a + b, 0));
                        chartData.push(totalNegativos);
                        chartLabels.push(`Flujos Negativos (${negativos.length})`);
                        chartColors.push('#ef4444');
                    }

                    if (neutros.length > 0) {
                        chartData.push(neutros.length * 5000); // Valor representativo para visualización
                        chartLabels.push(`Proyectos Neutros (${neutros.length})`);
                        chartColors.push('#6b7280');
                    }

                    if (chartData.length > 0) {
                        new Chart(ctxFlujo, {
                            type: 'doughnut',
                            data: {
                                labels: chartLabels,
                                datasets: [{
                                    data: chartData,
                                    backgroundColor: chartColors,
                                    borderColor: chartColors,
                                    borderWidth: 2,
                                    hoverOffset: 4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: {
                                            padding: 20,
                                            usePointStyle: true,
                                            font: {
                                                size: 12,
                                                weight: '500'
                                            }
                                        }
                                    },
                                    tooltip: {
                                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                                        titleColor: '#1e293b',
                                        bodyColor: '#64748b',
                                        borderColor: '#FFF0F8',
                                        borderWidth: 1,
                                        cornerRadius: 8,
                                        callbacks: {
                                            label: function(context) {
                                                const value = context.parsed;
                                                if (context.label.includes('Neutros')) {
                                                    const proyectos = Math.round(value / 5000);
                                                    return `${proyectos} proyectos neutros`;
                                                }
                                                return context.label.split('(')[0] + ': S/. ' +
                                                       value.toLocaleString('es-PE', {
                                                           minimumFractionDigits: 2,
                                                           maximumFractionDigits: 2
                                                       });
                                            }
                                        }
                                    }
                                }
                            }
                        });

                        console.log('Gráfico de flujo de caja creado exitosamente');
                    }
                }

            } catch (error) {
                console.error('Error al inicializar gráficos:', error);
            }
        }

        // Setup event listeners
        function setupEventListeners() {
            try {
                // Mobile menu toggle
                const mobileToggle = document.getElementById('mobileToggle');
                if (mobileToggle) {
                    mobileToggle.addEventListener('click', function() {
                        const navLinks = document.getElementById('navLinks');
                        if (navLinks) {
                            navLinks.classList.toggle('active');

                            const icon = this.querySelector('i');
                            if (icon) {
                                icon.className = navLinks.classList.contains('active') ? 'fas fa-times' : 'fas fa-bars';
                            }
                        }
                    });
                }

                // Form submit with loading
                const filterForm = document.getElementById('filterForm');
                if (filterForm) {
                    filterForm.addEventListener('submit', function() {
                        showLoading();
                    });
                }

                // Keyboard shortcuts
                document.addEventListener('keydown', function(event) {
                    if (event.ctrlKey && event.key === 'r') {
                        event.preventDefault();
                        resetToCurrentMonth();
                    }

                    if (event.key === 'Escape') {
                        const navLinks = document.getElementById('navLinks');
                        if (navLinks && navLinks.classList.contains('active')) {
                            navLinks.classList.remove('active');
                            const toggle = document.getElementById('mobileToggle');
                            if (toggle) {
                                const icon = toggle.querySelector('i');
                                if (icon) icon.className = 'fas fa-bars';
                            }
                        }
                    }
                });

                // Auto refresh for current month every 5 minutes
                if (typeof esMesActual !== 'undefined' && esMesActual) {
                    setInterval(() => {
                        if (document.visibilityState === 'visible') {
                            location.reload();
                        }
                    }, 300000);
                }

            } catch (error) {
                console.error('Error setting up event listeners:', error);
            }
        }

        // Animations
        function animateElements() {
            try {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.style.animationDelay = Math.random() * 0.3 + 's';
                            entry.target.classList.add('fade-in');
                        }
                    });
                }, {
                    threshold: 0.1
                });

                document.querySelectorAll('.dashboard-card, .metric-card, .vendedor-card').forEach(el => {
                    observer.observe(el);
                });
            } catch (error) {
                console.error('Error setting up animations:', error);
            }
        }

        // Initialize app
        function initializeApp() {
            console.log('Inicializando aplicación...');
            hideLoading();
            initCharts();
            animateElements();
            setupEventListeners();
        }

        // Initialize when DOM is ready
       // Variable global para evitar inicialización múltiple
let chartsInitialized = false;

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, Chart disponible:', typeof Chart !== 'undefined');

    // Pequeño delay para asegurar que todo esté cargado
    setTimeout(() => {
        if (typeof Chart !== 'undefined' && !chartsInitialized) {
            chartsInitialized = true;
            initializeApp();
        } else if (typeof Chart === 'undefined') {
            console.error('Chart.js no se cargó correctamente');
            hideLoading();
            setupEventListeners();
        }
    }, 100);
});

        // Fallback para window load
        window.addEventListener('load', function() {
            setTimeout(() => {
                if (typeof Chart !== 'undefined' && !window.appInitialized) {
                    window.appInitialized = true;
                    initializeApp();
                }
            }, 200);
        });
        // Count-up animation para valores de tarjetas de proyecto
        function animarContadores() {
            document.querySelectorAll('.ppc-main-val, .ppc-field-value, .ppc-flujo-strip-val').forEach(el => {
                const text = el.textContent.trim();
                const hasSoles = text.startsWith('S/.');
                const numStr = text.replace('S/. ', '').replace(/,/g, '');
                const target = parseFloat(numStr);
                if (isNaN(target) || target === 0) return;
                const isFloat = numStr.includes('.');
                const duration = 900;
                const start = performance.now();
                const tick = (now) => {
                    const elapsed = now - start;
                    const progress = Math.min(elapsed / duration, 1);
                    const ease = 1 - Math.pow(1 - progress, 3);
                    const current = target * ease;
                    const formatted = isFloat
                        ? current.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                        : Math.floor(current).toLocaleString('es-PE');
                    el.textContent = hasSoles ? 'S/. ' + formatted : formatted;
                    if (progress < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            });
        }
        // Ejecutar cuando las cards entran al viewport
        const cardObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animarContadores();
                    cardObserver.disconnect();
                }
            });
        }, { threshold: 0.2 });
        document.addEventListener('DOMContentLoaded', () => {
            const grid = document.querySelector('.projects-compact-grid');
            if (grid) cardObserver.observe(grid);
        });

        // Toggle para mostrar/ocultar ranking completo
function toggleRanking() {
    const content = document.getElementById('rankingContent');
    const icon = document.getElementById('rankingToggleIcon');

    content.classList.toggle('expanded');
    icon.classList.toggle('rotated');
}
    </script>
</body>
</html>
