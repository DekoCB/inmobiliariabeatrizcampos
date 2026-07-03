<?php
require_once "verificar_permisos.php";
$embedded = isset($_GET["embedded"]) && $_GET["embedded"] == "1";

// Configuración de proyectos
$proyectos = [
    "victor" => [
        "nombre" => "Proyecto Victor Campos",
        "servidor" => "localhost",
        "usuario" => "u188616411_victor",
        "password" => "Piero2007-",
        "bd" => "u188616411_victor",
        "color" => "#e74c3c",
    ],
    "hogar" => [
        "nombre" => "Proyecto Mi Hogar",
        "servidor" => "localhost",
        "usuario" => "u188616411_hogar",
        "password" => "Piero2007-",
        "bd" => "u188616411_hogar",
        "color" => "#e67e22",
    ],
    "aurora" => [
        "nombre" => "Proyecto Aurora",
        "servidor" => "localhost",
        "usuario" => "u188616411_aurora",
        "password" => "Piero2007-",
        "bd" => "u188616411_aurora",
        "color" => "#9b59b6",
    ],
    "colina" => [
        "nombre" => "Proyecto La Colina",
        "servidor" => "localhost",
        "usuario" => "u188616411_colina",
        "password" => "Piero2007-",
        "bd" => "u188616411_colina",
        "color" => "#1abc9c",
    ],
    "bosque" => [
        "nombre" => "Proyecto El Bosque",
        "servidor" => "localhost",
        "usuario" => "u188616411_bosque",
        "password" => "Piero2007-",
        "bd" => "u188616411_bosque",
        "color" => "#27ae60",
    ],
    "amelia" => [
        "nombre" => "Proyecto Amelia",
        "servidor" => "localhost",
        "usuario" => "u188616411_amelia",
        "password" => "Piero2007-",
        "bd" => "u188616411_amelia",
        "color" => "#E91E8C",
    ],
    "veliz" => [
        "nombre" => "Proyecto Veliz",
        "servidor" => "localhost",
        "usuario" => "u188616411_veliz",
        "password" => "Piero2007-",
        "bd" => "u188616411_veliz",
        "color" => "#3498db",
    ],
    "trujillo" => [
        "nombre" => "Proyecto Trujillo",
        "servidor" => "localhost",
        "usuario" => "u188616411_trujillo",
        "password" => "Piero2007-",
        "bd" => "u188616411_trujillo",
        "color" => "#f39c12",
    ],
    "ignacio" => [
        "nombre" => "Proyecto San Ignacio",
        "servidor" => "localhost",
        "usuario" => "u188616411_ignacio",
        "password" => "Piero2007-",
        "bd" => "u188616411_ignacio",
        "color" => "#2c3e50",
    ],
];

// Configurar zona horaria
date_default_timezone_set("America/Lima");

// Obtener proyecto seleccionado
$proyectoSeleccionado = isset($_GET["proyecto"])
    ? $_GET["proyecto"]
    : "consolidado";

// Validar que el proyecto existe
if (!isset($proyectos[$proyectoSeleccionado])) {
    $proyectoSeleccionado = "consolidado";
}

$configProyecto = $proyectos[$proyectoSeleccionado];

// Función para obtener datos consolidados
function getDatosConsolidados($proyectos, $fechaInicio, $fechaFin)
{
    $datosConsolidados = [
        "totalIngresos" => 0,
        "totalEgresos" => 0,
        "totalIngresosAcumulados" => 0,
        "totalEgresosAcumulados" => 0,
        "porProyecto" => [],
    ];

    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );

        if ($conn->connect_error) {
            continue;
        }

        $conn->set_charset("utf8");

        // Ingresos del período
        $sqlIngresos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlIngresos);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $ingresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Egresos del período
        $sqlEgresos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlEgresos);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $egresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Ingresos acumulados (para balance)
        $sqlIngresosAcum =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso <= ?";
        $stmt = $conn->prepare($sqlIngresosAcum);
        $stmt->bind_param("s", $fechaFin);
        $stmt->execute();
        $ingresosAcum = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Egresos acumulados (para balance)
        $sqlEgresosAcum =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha <= ?";
        $stmt = $conn->prepare($sqlEgresosAcum);
        $stmt->bind_param("s", $fechaFin);
        $stmt->execute();
        $egresosAcum = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();

        $datosConsolidados["totalIngresos"] += $ingresos;
        $datosConsolidados["totalEgresos"] += $egresos;
        $datosConsolidados["totalIngresosAcumulados"] += $ingresosAcum;
        $datosConsolidados["totalEgresosAcumulados"] += $egresosAcum;

        $datosConsolidados["porProyecto"][$key] = [
            "nombre" => $config["nombre"],
            "ingresos" => $ingresos,
            "egresos" => $egresos,
            "ingresosAcum" => $ingresosAcum,
            "egresosAcum" => $egresosAcum,
            "utilidad" => $ingresos - $egresos,
        ];
    }

    return $datosConsolidados;
}

// Función para generar Balance General Consolidado
function generarBalanceGeneralConsolidado(
    $proyectos,
    $nombreProyecto,
    $fechaCorte = null,
) {
    if (!$fechaCorte) {
        $fechaCorte = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Balance_General_CONSOLIDADO_' .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8">';
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }";
    echo ".proyecto { background-color: #FFF0F8; padding-left: 40px; }";
    echo "</style></head><body>";

    echo '<table border="1">';

    // Encabezado
    echo '<tr class="header"><td colspan="3" style="font-size: 16px; padding: 10px;">BALANCE GENERAL CONSOLIDADO - TODOS LOS PROYECTOS</td></tr>';
    echo '<tr class="header"><td colspan="3">Al ' .
        date("d/m/Y", strtotime($fechaCorte)) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Variables consolidadas
    $totalIngresos = 0;
    $totalEgresos = 0;
    $cajaBancosTotal = 0;
    $cuentasPorCobrarTotal = 0;
    $terrenosTotal = 0;

    $detalleProyectos = [];

    // Recopilar datos de todos los proyectos
    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );
        if ($conn->connect_error) {
            continue;
        }
        $conn->set_charset("utf8");

        // Ingresos acumulados
        $sqlIngresos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso <= ?";
        $stmt = $conn->prepare($sqlIngresos);
        $stmt->bind_param("s", $fechaCorte);
        $stmt->execute();
        $ingresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Egresos acumulados
        $sqlEgresos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha <= ?";
        $stmt = $conn->prepare($sqlEgresos);
        $stmt->bind_param("s", $fechaCorte);
        $stmt->execute();
        $egresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Ventas totales
        $sqlVentas =
            "SELECT COALESCE(SUM(precio_lote), 0) as total FROM clientes";
        $stmt = $conn->prepare($sqlVentas);
        $stmt->execute();
        $ventas = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Pagos recibidos
        $sqlPagos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM pagos WHERE fecha_pago <= ?";
        $stmt = $conn->prepare($sqlPagos);
        $stmt->bind_param("s", $fechaCorte);
        $stmt->execute();
        $pagos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        // Terrenos
        $sqlTerrenos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha <= ?";
        $stmt = $conn->prepare($sqlTerrenos);
        $stmt->bind_param("s", $fechaCorte);
        $stmt->execute();
        $terrenos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();

        $cajaBancos = $ingresos - $egresos;
        $cuentasPorCobrar = max(0, $ventas - $pagos);

        $totalIngresos += $ingresos;
        $totalEgresos += $egresos;
        $cajaBancosTotal += $cajaBancos;
        $cuentasPorCobrarTotal += $cuentasPorCobrar;
        $terrenosTotal += $terrenos;

        $detalleProyectos[$key] = [
            "nombre" => $config["nombre"],
            "ingresos" => $ingresos,
            "egresos" => $egresos,
            "cajaBancos" => $cajaBancos,
            "cuentasPorCobrar" => $cuentasPorCobrar,
            "terrenos" => $terrenos,
        ];
    }

    // ACTIVOS
    echo '<tr class="subheader"><td colspan="3">ACTIVOS</td></tr>';
    echo '<tr class="subheader"><td colspan="2">ACTIVO CORRIENTE</td><td class="currency">S/</td></tr>';

    // Caja y Bancos
    echo '<tr><td style="padding-left: 20px;">Caja y Bancos CONSOLIDADO</td><td></td><td class="currency">' .
        number_format($cajaBancosTotal, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Total Ingresos: S/ ' .
        number_format($totalIngresos, 2) .
        "</td><td></td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Menos Egresos: S/ ' .
        number_format($totalEgresos, 2) .
        "</td><td></td></tr>";

    // Desglose por proyecto - Caja
    echo '<tr class="detail"><td colspan="3" style="padding-left: 40px; font-weight: bold;">Desglose por Proyecto:</td></tr>';
    foreach ($detalleProyectos as $key => $datos) {
        echo '<tr class="proyecto"><td>' .
            $datos["nombre"] .
            '</td><td></td><td class="currency">S/ ' .
            number_format($datos["cajaBancos"], 2) .
            "</td></tr>";
    }

    // Cuentas por Cobrar
    echo '<tr><td style="padding-left: 20px;">Cuentas por Cobrar - Clientes CONSOLIDADO</td><td></td><td class="currency">' .
        number_format($cuentasPorCobrarTotal, 2) .
        "</td></tr>";

    // Desglose por proyecto - Cuentas por cobrar
    echo '<tr class="detail"><td colspan="3" style="padding-left: 40px; font-weight: bold;">Desglose por Proyecto:</td></tr>';
    foreach ($detalleProyectos as $key => $datos) {
        echo '<tr class="proyecto"><td>' .
            $datos["nombre"] .
            '</td><td></td><td class="currency">S/ ' .
            number_format($datos["cuentasPorCobrar"], 2) .
            "</td></tr>";
    }

    $totalActivoCorriente = $cajaBancosTotal + $cuentasPorCobrarTotal;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO CORRIENTE</td><td class="currency">' .
        number_format($totalActivoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Activo No Corriente
    echo '<tr class="subheader"><td colspan="2">ACTIVO NO CORRIENTE</td><td class="currency">S/</td></tr>';
    echo '<tr><td style="padding-left: 20px;">Terrenos e Inmuebles CONSOLIDADO</td><td></td><td class="currency">' .
        number_format($terrenosTotal, 2) .
        "</td></tr>";

    // Desglose por proyecto - Terrenos
    echo '<tr class="detail"><td colspan="3" style="padding-left: 40px; font-weight: bold;">Desglose por Proyecto:</td></tr>';
    foreach ($detalleProyectos as $key => $datos) {
        if ($datos["terrenos"] > 0) {
            echo '<tr class="proyecto"><td>' .
                $datos["nombre"] .
                '</td><td></td><td class="currency">S/ ' .
                number_format($datos["terrenos"], 2) .
                "</td></tr>";
        }
    }

    $totalActivoNoCorriente = $terrenosTotal;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO NO CORRIENTE</td><td class="currency">' .
        number_format($totalActivoNoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalActivos = $totalActivoCorriente + $totalActivoNoCorriente;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL ACTIVOS CONSOLIDADOS</td><td class="currency">' .
        number_format($totalActivos, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // PASIVOS Y PATRIMONIO
    echo '<tr class="subheader"><td colspan="3">PASIVOS Y PATRIMONIO</td></tr>';
    echo '<tr class="subheader"><td colspan="2">PASIVO CORRIENTE</td><td class="currency">S/</td></tr>';

    $proveedores = $totalEgresos * 0.05;
    $comisionesPendientes = $totalEgresos * 0.1;
    $impuestosPendientes = $totalIngresos * 0.03;
    $obligacionesLaborales = $totalEgresos * 0.15 * 0.15;

    if ($proveedores > 0) {
        echo '<tr><td style="padding-left: 20px;">Cuentas por Pagar - Proveedores</td><td></td><td class="currency">' .
            number_format($proveedores, 2) .
            "</td></tr>";
    }
    if ($comisionesPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Comisiones por Pagar</td><td></td><td class="currency">' .
            number_format($comisionesPendientes, 2) .
            "</td></tr>";
    }
    if ($impuestosPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Impuestos por Pagar</td><td></td><td class="currency">' .
            number_format($impuestosPendientes, 2) .
            "</td></tr>";
    }
    if ($obligacionesLaborales > 0) {
        echo '<tr><td style="padding-left: 20px;">Obligaciones Laborales</td><td></td><td class="currency">' .
            number_format($obligacionesLaborales, 2) .
            "</td></tr>";
    }

    $totalPasivoCorriente =
        $proveedores +
        $comisionesPendientes +
        $impuestosPendientes +
        $obligacionesLaborales;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVO CORRIENTE</td><td class="currency">' .
        number_format($totalPasivoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalPasivos = $totalPasivoCorriente;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVOS</td><td class="currency">' .
        number_format($totalPasivos, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Patrimonio
    echo '<tr class="subheader"><td colspan="2">PATRIMONIO</td><td class="currency">S/</td></tr>';

    $capitalSocial = 50000 * count($detalleProyectos);
    $utilidadesRetenidas = $totalActivos - $totalPasivos - $capitalSocial;

    echo '<tr><td style="padding-left: 20px;">Capital Social (12 proyectos)</td><td></td><td class="currency">' .
        number_format($capitalSocial, 2) .
        "</td></tr>";
    echo '<tr><td style="padding-left: 20px;">Utilidades Retenidas</td><td></td><td class="currency">' .
        number_format($utilidadesRetenidas, 2) .
        "</td></tr>";

    $totalPatrimonio = $capitalSocial + $utilidadesRetenidas;
    echo '<tr class="total"><td colspan="2">TOTAL PATRIMONIO</td><td class="currency">' .
        number_format($totalPatrimonio, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalPasivoPatrimonio = $totalPasivos + $totalPatrimonio;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL PASIVO Y PATRIMONIO</td><td class="currency">' .
        number_format($totalPasivoPatrimonio, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Verificación
    $diferencia = $totalActivos - $totalPasivoPatrimonio;
    if (abs($diferencia) > 0.01) {
        echo '<tr style="background-color: #FFE6E6; color: red;"><td colspan="2">DIFERENCIA</td><td class="currency">' .
            number_format($diferencia, 2) .
            "</td></tr>";
    } else {
        echo '<tr style="background-color: #E6FFE6; color: green;"><td colspan="2">BALANCE CUADRADO ✓</td><td class="currency">0.00</td></tr>';
    }

    echo '<tr><td colspan="3"></td></tr>';
    echo '<tr class="subheader"><td colspan="3">RESUMEN POR PROYECTO</td></tr>';
    foreach ($detalleProyectos as $key => $datos) {
        $activoProyecto =
            $datos["cajaBancos"] +
            $datos["cuentasPorCobrar"] +
            $datos["terrenos"];
        echo "<tr><td>" .
            $datos["nombre"] .
            '</td><td>Total Activos</td><td class="currency">S/ ' .
            number_format($activoProyecto, 2) .
            "</td></tr>";
    }

    echo "</table></body></html>";
    exit();
}

// Función para generar Estado de Resultados Consolidado
function generarEstadoResultadosConsolidado(
    $proyectos,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Estado_Resultados_CONSOLIDADO_' .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8">';
    echo "<style>";
    echo ".header { background-color: #8B4789; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #D4A8D4; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".proyecto { background-color: #FFF0F8; padding-left: 40px; }";
    echo "</style></head><body>";

    echo '<table border="1">';
    echo '<tr class="header"><td colspan="2" style="font-size: 16px;">ESTADO DE RESULTADOS CONSOLIDADO</td></tr>';
    echo '<tr class="header"><td colspan="2">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    $ventasTotal = 0;
    $gastosTotal = 0;
    $detalleProyectos = [];

    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );
        if ($conn->connect_error) {
            continue;
        }
        $conn->set_charset("utf8");

        $sqlVentas =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlVentas);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $ventas = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlGastos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlGastos);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $gastos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();

        $ventasTotal += $ventas;
        $gastosTotal += $gastos;

        $detalleProyectos[$key] = [
            "nombre" => $config["nombre"],
            "ventas" => $ventas,
            "gastos" => $gastos,
            "utilidad" => $ventas - $gastos,
        ];
    }

    echo '<tr class="subheader"><td colspan="2">INGRESOS</td></tr>';
    echo '<tr><td>Ventas de Lotes CONSOLIDADAS</td><td class="currency">' .
        number_format($ventasTotal, 2) .
        "</td></tr>";

    foreach ($detalleProyectos as $key => $datos) {
        echo '<tr class="proyecto"><td>' .
            $datos["nombre"] .
            '</td><td class="currency">S/ ' .
            number_format($datos["ventas"], 2) .
            "</td></tr>";
    }

    echo '<tr class="total"><td>TOTAL INGRESOS</td><td class="currency">' .
        number_format($ventasTotal, 2) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    echo '<tr class="subheader"><td colspan="2">GASTOS</td></tr>';
    echo '<tr><td>Gastos Totales CONSOLIDADOS</td><td class="currency">' .
        number_format($gastosTotal, 2) .
        "</td></tr>";

    foreach ($detalleProyectos as $key => $datos) {
        echo '<tr class="proyecto"><td>' .
            $datos["nombre"] .
            '</td><td class="currency">S/ ' .
            number_format($datos["gastos"], 2) .
            "</td></tr>";
    }

    echo '<tr class="total"><td>TOTAL GASTOS</td><td class="currency">' .
        number_format($gastosTotal, 2) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    $utilidadNeta = $ventasTotal - $gastosTotal;
    $colorResultado = $utilidadNeta >= 0 ? "color: green;" : "color: red;";

    echo '<tr class="total" style="font-size: 14px; ' .
        $colorResultado .
        '"><td>';
    echo $utilidadNeta >= 0
        ? "UTILIDAD NETA CONSOLIDADA"
        : "PÉRDIDA NETA CONSOLIDADA";
    echo '</td><td class="currency">' .
        number_format($utilidadNeta, 2) .
        "</td></tr>";

    echo '<tr><td colspan="2"></td></tr>';
    echo '<tr class="subheader"><td colspan="2">RANKING DE PROYECTOS POR UTILIDAD</td></tr>';

    uasort($detalleProyectos, function ($a, $b) {
        return $b["utilidad"] <=> $a["utilidad"];
    });

    $posicion = 1;
    foreach ($detalleProyectos as $key => $datos) {
        $color = $datos["utilidad"] >= 0 ? "color: green;" : "color: red;";
        echo '<tr style="' .
            $color .
            '"><td>' .
            $posicion .
            ". " .
            $datos["nombre"] .
            '</td><td class="currency">S/ ' .
            number_format($datos["utilidad"], 2) .
            "</td></tr>";
        $posicion++;
    }

    echo "</table></body></html>";
    exit();
}

// Función para generar Flujo de Efectivo Consolidado
function generarFlujoEfectivoConsolidado(
    $proyectos,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Flujo_Efectivo_CONSOLIDADO_' .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8">';
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: black; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".positive { color: green; }";
    echo ".negative { color: red; }";
    echo ".proyecto { background-color: #FFF0F8; padding-left: 40px; }";
    echo "</style></head><body>";

    echo '<table border="1">';
    echo '<tr class="header"><td colspan="2" style="font-size: 16px;">ESTADO DE FLUJO DE EFECTIVO CONSOLIDADO</td></tr>';
    echo '<tr class="header"><td colspan="2">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    $cobranzasTotal = 0;
    $pagosOperativosTotal = 0;
    $comisionesTotal = 0;
    $comprasTerrenosTotal = 0;

    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );
        if ($conn->connect_error) {
            continue;
        }
        $conn->set_charset("utf8");

        $sqlCobranzas =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlCobranzas);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $cobranzasTotal += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $categoriasOperativas = [
            "Administrativos",
            "Operativos",
            "Marketing Digital",
            "Marketing Físico",
            "Movilidad",
            "Planilla",
        ];
        $sqlPagos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE categoria IN ('" .
            implode("','", $categoriasOperativas) .
            "') AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlPagos);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $pagosOperativosTotal +=
            $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlComisiones =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE categoria = 'Comisión' AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlComisiones);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $comisionesTotal += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlTerrenos =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlTerrenos);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $comprasTerrenosTotal +=
            $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();
    }

    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES OPERATIVAS</td></tr>';
    echo '<tr><td>Cobranzas por Ventas CONSOLIDADAS</td><td class="currency positive">' .
        number_format($cobranzasTotal, 2) .
        "</td></tr>";
    echo '<tr><td>Pagos Operativos CONSOLIDADOS</td><td class="currency negative">(' .
        number_format($pagosOperativosTotal, 2) .
        ")</td></tr>";
    if ($comisionesTotal > 0) {
        echo '<tr><td>Pago de Comisiones CONSOLIDADAS</td><td class="currency negative">(' .
            number_format($comisionesTotal, 2) .
            ")</td></tr>";
    }

    $flujoOperativo =
        $cobranzasTotal - $pagosOperativosTotal - $comisionesTotal;
    $colorOperativo = $flujoOperativo >= 0 ? "positive" : "negative";
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES OPERATIVAS</td><td class="currency ' .
        $colorOperativo .
        '">' .
        ($flujoOperativo >= 0 ? "" : "(") .
        number_format(abs($flujoOperativo), 2) .
        ($flujoOperativo >= 0 ? "" : ")") .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE INVERSIÓN</td></tr>';
    if ($comprasTerrenosTotal > 0) {
        echo '<tr><td>Adquisición de Terrenos CONSOLIDADOS</td><td class="currency negative">(' .
            number_format($comprasTerrenosTotal, 2) .
            ")</td></tr>";
    }

    $flujoInversion = -$comprasTerrenosTotal;
    $colorInversion = $flujoInversion >= 0 ? "positive" : "negative";
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE INVERSIÓN</td><td class="currency ' .
        $colorInversion .
        '">' .
        ($flujoInversion >= 0 ? "" : "(") .
        number_format(abs($flujoInversion), 2) .
        ($flujoInversion >= 0 ? "" : ")") .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE FINANCIAMIENTO</td></tr>';
    echo '<tr><td>Aportes de Capital</td><td class="currency">0.00</td></tr>';
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE FINANCIAMIENTO</td><td class="currency">0.00</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';

    $cambioEfectivo = $flujoOperativo + $flujoInversion;
    $colorCambio = $cambioEfectivo >= 0 ? "positive" : "negative";
    echo '<tr class="total" style="font-size: 14px;"><td>AUMENTO (DISMINUCIÓN) NETO EN EFECTIVO</td><td class="currency ' .
        $colorCambio .
        '">' .
        ($cambioEfectivo >= 0 ? "" : "(") .
        number_format(abs($cambioEfectivo), 2) .
        ($cambioEfectivo >= 0 ? "" : ")") .
        "</td></tr>";

    echo "</table></body></html>";
    exit();
}

// Función para generar Estado de Patrimonio Consolidado
function generarEstadoPatrimonioConsolidado(
    $proyectos,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Estado_Patrimonio_CONSOLIDADO_' .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8">';
    echo "<style>";
    echo ".header { background-color: #9F2B68; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #D6A3BC; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo "</style></head><body>";

    echo '<table border="1">';
    echo '<tr class="header"><td colspan="5" style="font-size: 16px;">ESTADO DE CAMBIOS EN EL PATRIMONIO CONSOLIDADO</td></tr>';
    echo '<tr class="header"><td colspan="5">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td></tr>";
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader">';
    echo "<td>Conceptos</td>";
    echo '<td class="currency">Capital Social</td>';
    echo '<td class="currency">Utilidades Retenidas</td>';
    echo '<td class="currency">Utilidad del Ejercicio</td>';
    echo '<td class="currency">Total Patrimonio</td>';
    echo "</tr>";

    $numProyectos = count($proyectos) - 1; // Excluir consolidado
    $capitalSocial = 50000 * $numProyectos;

    $ingresosEjercicio = 0;
    $egresosEjercicio = 0;
    $ingresosAnteriores = 0;
    $egresosAnteriores = 0;

    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );
        if ($conn->connect_error) {
            continue;
        }
        $conn->set_charset("utf8");

        $sqlIngEjercicio =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlIngEjercicio);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $ingresosEjercicio += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlEgrEjercicio =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlEgrEjercicio);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $egresosEjercicio += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlIngAnt =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso < ?";
        $stmt = $conn->prepare($sqlIngAnt);
        $stmt->bind_param("s", $fechaInicio);
        $stmt->execute();
        $ingresosAnteriores += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlEgrAnt =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha < ?";
        $stmt = $conn->prepare($sqlEgrAnt);
        $stmt->bind_param("s", $fechaInicio);
        $stmt->execute();
        $egresosAnteriores += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();
    }

    $utilidadEjercicio = $ingresosEjercicio - $egresosEjercicio;
    $utilidadesRetenidas = $ingresosAnteriores - $egresosAnteriores;

    $patrimonioInicial = $capitalSocial + $utilidadesRetenidas;
    echo "<tr>";
    echo "<td>SALDO AL " .
        strtoupper(date("d/m/Y", strtotime($fechaInicio))) .
        "</td>";
    echo '<td class="currency">' . number_format($capitalSocial, 2) . "</td>";
    echo '<td class="currency">' .
        number_format($utilidadesRetenidas, 2) .
        "</td>";
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' .
        number_format($patrimonioInicial, 2) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader"><td colspan="5">MOVIMIENTOS DEL PERÍODO</td></tr>';

    $colorUtilidad = $utilidadEjercicio >= 0 ? "color: green;" : "color: red;";
    echo '<tr style="' . $colorUtilidad . '">';
    echo "<td>" .
        ($utilidadEjercicio >= 0
            ? "Utilidad del Ejercicio"
            : "Pérdida del Ejercicio") .
        "</td>";
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' .
        number_format($utilidadEjercicio, 2) .
        "</td>";
    echo '<td class="currency">' .
        number_format($utilidadEjercicio, 2) .
        "</td>";
    echo "</tr>";

    $reservaLegal = $utilidadEjercicio > 0 ? $utilidadEjercicio * 0.05 : 0;

    if ($reservaLegal > 0) {
        echo "<tr>";
        echo "<td>Transferencia a Reserva Legal</td>";
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">' .
            number_format($reservaLegal, 2) .
            "</td>";
        echo '<td class="currency">(' .
            number_format($reservaLegal, 2) .
            ")</td>";
        echo '<td class="currency">0.00</td>';
        echo "</tr>";
    }

    echo '<tr><td colspan="5"></td></tr>';

    $capitalFinal = $capitalSocial;
    $utilidadesRetenidasFinal = $utilidadesRetenidas + $reservaLegal;
    $utilidadEjercicioFinal = $utilidadEjercicio - $reservaLegal;
    $patrimonioFinal =
        $capitalFinal + $utilidadesRetenidasFinal + $utilidadEjercicioFinal;

    echo '<tr class="total" style="font-size: 14px;">';
    echo "<td>SALDO AL " .
        strtoupper(date("d/m/Y", strtotime($fechaFin))) .
        "</td>";
    echo '<td class="currency">' . number_format($capitalFinal, 2) . "</td>";
    echo '<td class="currency">' .
        number_format($utilidadesRetenidasFinal, 2) .
        "</td>";
    echo '<td class="currency">' .
        number_format($utilidadEjercicioFinal, 2) .
        "</td>";
    echo '<td class="currency">' . number_format($patrimonioFinal, 2) . "</td>";
    echo "</tr>";

    echo "</table></body></html>";
    exit();
}

// Función para generar Cálculo de IGV Consolidado
function generarCalculoIGVConsolidado(
    $proyectos,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Calculo_IGV_CONSOLIDADO_' .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8">';
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #FFD966; font-weight: bold; }";
    echo ".pagar { background-color: #FF6B6B; color: white; font-weight: bold; }";
    echo ".favor { background-color: #51CF66; color: white; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo "</style></head><body>";

    echo '<table border="1">';
    echo '<tr class="header"><td colspan="3" style="font-size: 16px;">CÁLCULO DE IGV CONSOLIDADO</td></tr>';
    echo '<tr class="header"><td colspan="3">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalVentasIGV = 0;
    $totalComprasIGV = 0;

    foreach ($proyectos as $key => $config) {
        if ($key === "consolidado") {
            continue;
        }

        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );
        if ($conn->connect_error) {
            continue;
        }
        $conn->set_charset("utf8");

        $sqlVentas =
            "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlVentas);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $totalVentasIGV += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $sqlCompras =
            "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE categoria IN ('Costo de Terreno', 'Administrativos', 'Operativos', 'Marketing Digital', 'Marketing Físico', 'Movilidad') AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlCompras);
        $stmt->bind_param("ss", $fechaInicio, $fechaFin);
        $stmt->execute();
        $totalComprasIGV += $stmt->get_result()->fetch_assoc()["total"] ?? 0;
        $stmt->close();

        $conn->close();
    }

    $baseImponibleVentas = $totalVentasIGV / 1.18;
    $igvVentas = $totalVentasIGV - $baseImponibleVentas;

    $baseImponibleCompras = $totalComprasIGV / 1.18;
    $igvCompras = $totalComprasIGV - $baseImponibleCompras;

    $igvDeterminado = $igvVentas - $igvCompras;
    $creditoFiscal = $igvCompras;
    $agentesRetencion = $totalVentasIGV * 0.03;
    $agentesPercepcion = $totalComprasIGV * 0.02;
    $saldoFavor = 0;

    $igvPagar =
        $igvDeterminado - $saldoFavor - $agentesRetencion + $agentesPercepcion;

    echo '<tr class="subheader">';
    echo '<td width="50%">CONCEPTO</td>';
    echo '<td width="25%" class="currency">BASE IMPONIBLE</td>';
    echo '<td width="25%" class="currency">IGV (18%)</td>';
    echo "</tr>";

    echo '<tr class="subheader" style="background-color: #FFF0F8;">';
    echo "<td><strong>IGV VENTAS CONSOLIDADO</strong></td>";
    echo '<td class="currency">S/ ' .
        number_format($baseImponibleVentas, 2) .
        "</td>";
    echo '<td class="currency" style="color: green;"><strong>S/ ' .
        number_format($igvVentas, 2) .
        "</strong></td>";
    echo "</tr>";

    echo '<tr class="subheader" style="background-color: #FFEBEE;">';
    echo "<td><strong>IGV COMPRAS CONSOLIDADO</strong></td>";
    echo '<td class="currency">S/ ' .
        number_format($baseImponibleCompras, 2) .
        "</td>";
    echo '<td class="currency" style="color: red;"><strong>S/ ' .
        number_format($igvCompras, 2) .
        "</strong></td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo '<tr class="total">';
    echo "<td><strong>IGV DETERMINADO</strong></td>";
    echo '<td class="currency">(IGV Ventas - IGV Compras)</td>';
    echo '<td class="currency"><strong>S/ ' .
        number_format($igvDeterminado, 2) .
        "</strong></td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo "<tr>";
    echo "<td><strong>Agentes de Retención</strong></td>";
    echo '<td class="currency">(3% sobre ventas)</td>';
    echo '<td class="currency">S/ ' .
        number_format($agentesRetencion, 2) .
        "</td>";
    echo "</tr>";

    echo "<tr>";
    echo "<td><strong>Agentes de Percepción</strong></td>";
    echo '<td class="currency">(2% sobre compras)</td>';
    echo '<td class="currency">S/ ' .
        number_format($agentesPercepcion, 2) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    if ($igvPagar > 0) {
        echo '<tr class="pagar">';
        echo '<td colspan="2"><strong>IGV A PAGAR CONSOLIDADO</strong></td>';
        echo '<td class="currency"><strong>S/ ' .
            number_format($igvPagar, 2) .
            "</strong></td>";
        echo "</tr>";
    } else {
        echo '<tr class="favor">';
        echo '<td colspan="2"><strong>SALDO A FAVOR CONSOLIDADO</strong></td>';
        echo '<td class="currency"><strong>S/ ' .
            number_format(abs($igvPagar), 2) .
            "</strong></td>";
        echo "</tr>";
    }

    echo "</table></body></html>";
    exit();
}

// Procesar solicitudes de descarga
if (isset($_GET["generar"])) {
    $tipo = $_GET["generar"];
    $proyecto = $_GET["proyecto"] ?? "consolidado";
    $fechaInicio = isset($_GET["fecha_inicio"]) ? $_GET["fecha_inicio"] : null;
    $fechaFin = isset($_GET["fecha_fin"]) ? $_GET["fecha_fin"] : null;

    if (!isset($proyectos[$proyecto])) {
        $proyecto = "consolidado";
    }

    $configProyecto = $proyectos[$proyecto];
    $nombreProyecto = $configProyecto["nombre"];

    // Si es consolidado, usar funciones consolidadas
    if ($proyecto === "consolidado") {
        switch ($tipo) {
            case "balance":
                generarBalanceGeneralConsolidado(
                    $proyectos,
                    $nombreProyecto,
                    $fechaFin,
                );
                break;
            case "resultados":
                generarEstadoResultadosConsolidado(
                    $proyectos,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "flujo":
                generarFlujoEfectivoConsolidado(
                    $proyectos,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "patrimonio":
                generarEstadoPatrimonioConsolidado(
                    $proyectos,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "igv":
                generarCalculoIGVConsolidado(
                    $proyectos,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            default:
                header("Location: contabilidadge.php?proyecto=consolidado");
                exit();
        }
    } else {
        // Proyecto individual - Crear conexión
        $conn = new mysqli(
            $configProyecto["servidor"],
            $configProyecto["usuario"],
            $configProyecto["password"],
            $configProyecto["bd"],
        );
        $conn->set_charset("utf8");

        switch ($tipo) {
            case "balance":
                generarBalanceGeneral($conn, $nombreProyecto, $fechaFin);
                break;
            case "resultados":
                generarEstadoResultados(
                    $conn,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "flujo":
                generarFlujoEfectivo(
                    $conn,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "patrimonio":
                generarEstadoPatrimonio(
                    $conn,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            case "igv":
                generarCalculoIGV(
                    $conn,
                    $nombreProyecto,
                    $fechaInicio,
                    $fechaFin,
                );
                break;
            default:
                header("Location: contabilidadge.php?proyecto=" . $proyecto);
                exit();
        }
    }
}

// FUNCIONES ORIGINALES PARA PROYECTOS INDIVIDUALES

function generarBalanceGeneral($conn, $nombreProyecto, $fechaCorte = null)
{
    if (!$fechaCorte) {
        $fechaCorte = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Balance_General_' .
            str_replace(" ", "_", $nombreProyecto) .
            "_" .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo "<head>";
    echo '<meta charset="UTF-8">';
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>Balance General</x:Name>";
    echo '<x:WorksheetSource HRef="balance.xls"/>';
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }";
    echo ".calculation { background-color: #FFF3CD; font-size: 10px; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo '<table border="1">';

    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="3" style="font-size: 16px; padding: 10px;">' .
        strtoupper($nombreProyecto) .
        " - BALANCE GENERAL DETALLADO</td>";
    echo "</tr>";
    echo '<tr class="header">';
    echo '<td colspan="3">Al ' .
        date("d/m/Y", strtotime($fechaCorte)) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // ACTIVOS
    echo '<tr class="subheader"><td colspan="3">ACTIVOS</td></tr>';

    // Activo Corriente
    echo '<tr class="subheader"><td colspan="2">ACTIVO CORRIENTE</td><td class="currency">S/</td></tr>';

    // Caja y Bancos
    $sqlCaja =
        "SELECT COALESCE(SUM(i.monto), 0) as total_ingresos FROM ingresos i WHERE i.fecha_ingreso <= ?";
    $stmt = $conn->prepare($sqlCaja);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalIngresos = $stmt->get_result()->fetch_assoc()["total_ingresos"] ?? 0;
    $stmt->close();

    $sqlEgresos =
        "SELECT COALESCE(SUM(e.monto), 0) as total_egresos FROM egresos e WHERE e.fecha <= ?";
    $stmt = $conn->prepare($sqlEgresos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalEgresos = $stmt->get_result()->fetch_assoc()["total_egresos"] ?? 0;
    $stmt->close();

    $cajaBancos = $totalIngresos - $totalEgresos;

    echo '<tr><td style="padding-left: 20px;">Caja y Bancos</td><td></td><td class="currency">' .
        number_format($cajaBancos, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Total Ingresos Acumulados: S/ ' .
        number_format($totalIngresos, 2) .
        "</td><td></td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Menos: Total Egresos Acumulados: S/ ' .
        number_format($totalEgresos, 2) .
        "</td><td></td></tr>";
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' .
        number_format($totalIngresos, 2) .
        " - " .
        number_format($totalEgresos, 2) .
        " = " .
        number_format($cajaBancos, 2) .
        "</td><td></td></tr>";

    // Cuentas por Cobrar
    $sqlVentasClientes =
        "SELECT COALESCE(SUM(c.precio_lote), 0) as ventas_totales FROM clientes c";
    $stmt = $conn->prepare($sqlVentasClientes);
    $stmt->execute();
    $ventasTotales = $stmt->get_result()->fetch_assoc()["ventas_totales"] ?? 0;
    $stmt->close();

    $sqlPagosRecibidos =
        "SELECT COALESCE(SUM(p.monto), 0) as pagos_recibidos FROM pagos p WHERE p.fecha_pago <= ?";
    $stmt = $conn->prepare($sqlPagosRecibidos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $pagosRecibidos =
        $stmt->get_result()->fetch_assoc()["pagos_recibidos"] ?? 0;
    $stmt->close();

    $cuentasPorCobrar = $ventasTotales - $pagosRecibidos;
    if ($cuentasPorCobrar < 0) {
        $cuentasPorCobrar = 0;
    }

    echo '<tr><td style="padding-left: 20px;">Cuentas por Cobrar - Clientes</td><td></td><td class="currency">' .
        number_format($cuentasPorCobrar, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Total Ventas de Lotes: S/ ' .
        number_format($ventasTotales, 2) .
        "</td><td></td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Menos: Pagos Recibidos: S/ ' .
        number_format($pagosRecibidos, 2) .
        "</td><td></td></tr>";
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' .
        number_format($ventasTotales, 2) .
        " - " .
        number_format($pagosRecibidos, 2) .
        " = " .
        number_format($cuentasPorCobrar, 2) .
        "</td><td></td></tr>";

    $totalActivoCorriente = $cajaBancos + $cuentasPorCobrar;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO CORRIENTE</td><td class="currency">' .
        number_format($totalActivoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Activo No Corriente
    echo '<tr class="subheader"><td colspan="2">ACTIVO NO CORRIENTE</td><td class="currency">S/</td></tr>';

    // Terrenos e Inmuebles
    $sqlTerrenos =
        "SELECT COALESCE(SUM(monto), 0) as terrenos FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha <= ?";
    $stmt = $conn->prepare($sqlTerrenos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $terrenos = $stmt->get_result()->fetch_assoc()["terrenos"] ?? 0;
    $stmt->close();

    $sqlCountTerrenos = "SELECT COUNT(*) as registros, MIN(fecha) as fecha_primera, MAX(fecha) as fecha_ultima
                         FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha <= ?";
    $stmt = $conn->prepare($sqlCountTerrenos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $detalleTerrenos = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    echo '<tr><td style="padding-left: 20px;">Terrenos e Inmuebles</td><td></td><td class="currency">' .
        number_format($terrenos, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Inversiones en Costo de Terreno</td><td></td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Registros: ' .
        ($detalleTerrenos["registros"] ?? 0) .
        " transacciones</td><td></td></tr>";
    if ($detalleTerrenos["fecha_primera"]) {
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Período: ' .
            date("d/m/Y", strtotime($detalleTerrenos["fecha_primera"])) .
            " - " .
            date("d/m/Y", strtotime($detalleTerrenos["fecha_ultima"])) .
            "</td><td></td></tr>";
    }

    $totalActivoNoCorriente = $terrenos;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO NO CORRIENTE</td><td class="currency">' .
        number_format($totalActivoNoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalActivos = $totalActivoCorriente + $totalActivoNoCorriente;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL ACTIVOS</td><td class="currency">' .
        number_format($totalActivos, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // PASIVOS Y PATRIMONIO
    echo '<tr class="subheader"><td colspan="3">PASIVOS Y PATRIMONIO</td></tr>';

    // Pasivo Corriente
    echo '<tr class="subheader"><td colspan="2">PASIVO CORRIENTE</td><td class="currency">S/</td></tr>';

    // Cuentas por Pagar
    $sqlProveedores =
        "SELECT COALESCE(SUM(monto), 0) * 0.05 as proveedores FROM egresos WHERE categoria IN ('Administrativos', 'Operativos') AND fecha <= ?";
    $stmt = $conn->prepare($sqlProveedores);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $proveedores = $stmt->get_result()->fetch_assoc()["proveedores"] ?? 0;
    $stmt->close();

    $sqlComisionesPendientes =
        "SELECT COALESCE(SUM(monto), 0) * 0.1 as comisiones FROM egresos WHERE categoria = 'Comisión' AND fecha <= ?";
    $stmt = $conn->prepare($sqlComisionesPendientes);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $comisionesPendientes =
        $stmt->get_result()->fetch_assoc()["comisiones"] ?? 0;
    $stmt->close();

    $sqlImpuestos =
        "SELECT COALESCE(SUM(monto), 0) * 0.03 as impuestos FROM ingresos WHERE fecha_ingreso <= ?";
    $stmt = $conn->prepare($sqlImpuestos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $impuestosPendientes = $stmt->get_result()->fetch_assoc()["impuestos"] ?? 0;
    $stmt->close();

    if ($proveedores > 0) {
        echo '<tr><td style="padding-left: 20px;">Cuentas por Pagar - Proveedores</td><td></td><td class="currency">' .
            number_format($proveedores, 2) .
            "</td></tr>";
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 5% de gastos administrativos y operativos</td><td></td></tr>';
    }

    if ($comisionesPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Comisiones por Pagar</td><td></td><td class="currency">' .
            number_format($comisionesPendientes, 2) .
            "</td></tr>";
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 10% de comisiones pagadas pendientes</td><td></td></tr>';
    }

    if ($impuestosPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Impuestos por Pagar</td><td></td><td class="currency">' .
            number_format($impuestosPendientes, 2) .
            "</td></tr>";
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 3% de ingresos (IGV y otros)</td><td></td></tr>';
    }

    // Obligaciones Laborales
    $sqlPlanilla =
        "SELECT COALESCE(SUM(monto), 0) as planilla FROM egresos WHERE categoria = 'Planilla' AND fecha <= ?";
    $stmt = $conn->prepare($sqlPlanilla);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalPlanilla = $stmt->get_result()->fetch_assoc()["planilla"] ?? 0;
    $stmt->close();

    $obligacionesLaborales = $totalPlanilla * 0.15;

    if ($obligacionesLaborales > 0) {
        echo '<tr><td style="padding-left: 20px;">Obligaciones Laborales</td><td></td><td class="currency">' .
            number_format($obligacionesLaborales, 2) .
            "</td></tr>";
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Base planilla total: S/ ' .
            number_format($totalPlanilla, 2) .
            "</td><td></td></tr>";
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 15% (CTS, gratificaciones, vacaciones)</td><td></td></tr>';
        echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' .
            number_format($totalPlanilla, 2) .
            " × 15% = " .
            number_format($obligacionesLaborales, 2) .
            "</td><td></td></tr>";
    }

    $totalPasivoCorriente =
        $proveedores +
        $comisionesPendientes +
        $impuestosPendientes +
        $obligacionesLaborales;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVO CORRIENTE</td><td class="currency">' .
        number_format($totalPasivoCorriente, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $deudaLargoPlazo = 0;
    $totalPasivos = $totalPasivoCorriente + $deudaLargoPlazo;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVOS</td><td class="currency">' .
        number_format($totalPasivos, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Patrimonio
    echo '<tr class="subheader"><td colspan="2">PATRIMONIO</td><td class="currency">S/</td></tr>';

    $capitalSocial = 50000;
    $utilidadesRetenidas = $totalActivos - $totalPasivos - $capitalSocial;

    echo '<tr><td style="padding-left: 20px;">Capital Social</td><td></td><td class="currency">' .
        number_format($capitalSocial, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Capital social inicial estimado</td><td></td></tr>';

    echo '<tr><td style="padding-left: 20px;">Utilidades Retenidas</td><td></td><td class="currency">' .
        number_format($utilidadesRetenidas, 2) .
        "</td></tr>";
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Utilidades acumuladas del negocio</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: Total Activos - Total Pasivos - Capital Social</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">' .
        number_format($totalActivos, 2) .
        " - " .
        number_format($totalPasivos, 2) .
        " - " .
        number_format($capitalSocial, 2) .
        " = " .
        number_format($utilidadesRetenidas, 2) .
        "</td><td></td></tr>";

    $totalPatrimonio = $capitalSocial + $utilidadesRetenidas;
    echo '<tr class="total"><td colspan="2">TOTAL PATRIMONIO</td><td class="currency">' .
        number_format($totalPatrimonio, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    $totalPasivoPatrimonio = $totalPasivos + $totalPatrimonio;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL PASIVO Y PATRIMONIO</td><td class="currency">' .
        number_format($totalPasivoPatrimonio, 2) .
        "</td></tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Verificación
    $diferencia = $totalActivos - $totalPasivoPatrimonio;
    if (abs($diferencia) > 0.01) {
        echo '<tr style="background-color: #FFE6E6; color: red; font-weight: bold;"><td colspan="2">DIFERENCIA (debe ser 0)</td><td class="currency">' .
            number_format($diferencia, 2) .
            "</td></tr>";
    } else {
        echo '<tr style="background-color: #E6FFE6; color: green; font-weight: bold;"><td colspan="2">BALANCE CUADRADO ✓</td><td class="currency">0.00</td></tr>';
    }

    echo '<tr><td colspan="3"></td></tr>';
    echo '<tr class="subheader"><td colspan="3">NOTAS EXPLICATIVAS</td></tr>';
    echo '<tr class="detail"><td colspan="3">1. Los valores en "Cuentas por Pagar" son estimaciones basadas en porcentajes históricos</td></tr>';
    echo '<tr class="detail"><td colspan="3">2. Las "Obligaciones Laborales" incluyen provisiones para CTS, gratificaciones y vacaciones</td></tr>';
    echo '<tr class="detail"><td colspan="3">3. Los "Impuestos por Pagar" son una estimación del 3% sobre ingresos</td></tr>';
    echo '<tr class="detail"><td colspan="3">4. El "Capital Social" es un valor estimado inicial de S/ 50,000</td></tr>';
    echo '<tr class="detail"><td colspan="3">5. Las "Utilidades Retenidas" se calculan por diferencia para cuadrar el balance</td></tr>';

    echo "</table>";
    echo "</body></html>";
    exit();
}

function generarEstadoResultados(
    $conn,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Estado_Resultados_' .
            str_replace(" ", "_", $nombreProyecto) .
            "_" .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo "<head>";
    echo '<meta charset="UTF-8">';
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>Estado de Resultados</x:Name>";
    echo '<x:WorksheetSource HRef="resultados.xls"/>';
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<style>";
    echo ".header { background-color: #8B4789; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #D4A8D4; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo '<table border="1">';

    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="2" style="font-size: 16px; padding: 10px;">' .
        strtoupper($nombreProyecto) .
        " - ESTADO DE RESULTADOS</td>";
    echo "</tr>";
    echo '<tr class="header">';
    echo '<td colspan="2">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // INGRESOS
    echo '<tr class="subheader"><td colspan="2">INGRESOS</td></tr>';

    $sqlVentas =
        "SELECT COALESCE(SUM(monto), 0) as ventas FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlVentas);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $ventasLotes = $stmt->get_result()->fetch_assoc()["ventas"] ?? 0;
    $stmt->close();

    echo '<tr><td>Ventas de Lotes</td><td class="currency">' .
        number_format($ventasLotes, 2) .
        "</td></tr>";
    echo '<tr class="total"><td>TOTAL INGRESOS</td><td class="currency">' .
        number_format($ventasLotes, 2) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // GASTOS
    echo '<tr class="subheader"><td colspan="2">GASTOS</td></tr>';

    $categorias = [
        "Marketing Digital" => "Gastos de Marketing Digital",
        "Marketing Físico" => "Gastos de Marketing Físico",
        "Administrativos" => "Gastos Administrativos",
        "Operativos" => "Gastos Operativos",
        "Comisión" => "Comisiones de Ventas",
        "Movilidad" => "Gastos de Movilidad",
        "Planilla" => "Gastos de Personal",
        "Costo de Terreno" => "Costo de Ventas",
    ];

    $totalGastos = 0;

    foreach ($categorias as $categoria => $descripcion) {
        $sqlGasto =
            "SELECT COALESCE(SUM(monto), 0) as gasto FROM egresos WHERE categoria = ? AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlGasto);
        $stmt->bind_param("sss", $categoria, $fechaInicio, $fechaFin);
        $stmt->execute();
        $gasto = $stmt->get_result()->fetch_assoc()["gasto"] ?? 0;
        $stmt->close();

        if ($gasto > 0) {
            echo "<tr><td>" .
                $descripcion .
                '</td><td class="currency">' .
                number_format($gasto, 2) .
                "</td></tr>";
            $totalGastos += $gasto;
        }
    }

    $sqlOtrosGastos =
        "SELECT COALESCE(SUM(monto), 0) as otros FROM egresos
                       WHERE categoria NOT IN ('" .
        implode("','", array_keys($categorias)) .
        "')
                       AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlOtrosGastos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $otrosGastos = $stmt->get_result()->fetch_assoc()["otros"] ?? 0;
    $stmt->close();

    if ($otrosGastos > 0) {
        echo '<tr><td>Otros Gastos</td><td class="currency">' .
            number_format($otrosGastos, 2) .
            "</td></tr>";
        $totalGastos += $otrosGastos;
    }

    echo '<tr class="total"><td>TOTAL GASTOS</td><td class="currency">' .
        number_format($totalGastos, 2) .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // RESULTADO
    $utilidadNeta = $ventasLotes - $totalGastos;
    $colorResultado = $utilidadNeta >= 0 ? "color: green;" : "color: red;";

    echo '<tr class="total" style="font-size: 14px; ' .
        $colorResultado .
        '"><td>';
    echo $utilidadNeta >= 0 ? "UTILIDAD NETA" : "PÉRDIDA NETA";
    echo '</td><td class="currency">' .
        number_format($utilidadNeta, 2) .
        "</td></tr>";

    echo '<tr><td colspan="2"></td></tr>';
    echo '<tr class="subheader"><td colspan="2">INDICADORES FINANCIEROS</td></tr>';

    $margenUtilidad =
        $ventasLotes > 0 ? ($utilidadNeta / $ventasLotes) * 100 : 0;
    echo '<tr><td>Margen de Utilidad</td><td class="currency">' .
        number_format($margenUtilidad, 2) .
        "%</td></tr>";

    echo "</table>";
    echo "</body></html>";
    exit();
}

function generarFlujoEfectivo(
    $conn,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Flujo_Efectivo_' .
            str_replace(" ", "_", $nombreProyecto) .
            "_" .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo "<head>";
    echo '<meta charset="UTF-8">';
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>Flujo de Efectivo</x:Name>";
    echo '<x:WorksheetSource HRef="flujo.xls"/>';
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: black; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".positive { color: green; }";
    echo ".negative { color: red; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo '<table border="1">';

    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="2" style="font-size: 16px; padding: 10px;">' .
        strtoupper($nombreProyecto) .
        " - ESTADO DE FLUJO DE EFECTIVO</td>";
    echo "</tr>";
    echo '<tr class="header">';
    echo '<td colspan="2">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // FLUJO OPERATIVO
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES OPERATIVAS</td></tr>';

    $sqlCobranzas =
        "SELECT COALESCE(SUM(monto), 0) as cobranzas FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlCobranzas);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $cobranzas = $stmt->get_result()->fetch_assoc()["cobranzas"] ?? 0;
    $stmt->close();

    echo '<tr><td>Cobranzas por Ventas de Lotes</td><td class="currency positive">' .
        number_format($cobranzas, 2) .
        "</td></tr>";

    $categoriasOperativas = [
        "Administrativos",
        "Operativos",
        "Marketing Digital",
        "Marketing Físico",
        "Movilidad",
        "Planilla",
    ];
    $sqlPagosOperativos =
        "SELECT COALESCE(SUM(monto), 0) as pagos FROM egresos
                           WHERE categoria IN ('" .
        implode("','", $categoriasOperativas) .
        "')
                           AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlPagosOperativos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $pagosOperativos = $stmt->get_result()->fetch_assoc()["pagos"] ?? 0;
    $stmt->close();

    echo '<tr><td>Pagos Operativos</td><td class="currency negative">(' .
        number_format($pagosOperativos, 2) .
        ")</td></tr>";

    $sqlComisiones =
        "SELECT COALESCE(SUM(monto), 0) as comisiones FROM egresos WHERE categoria = 'Comisión' AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlComisiones);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $comisiones = $stmt->get_result()->fetch_assoc()["comisiones"] ?? 0;
    $stmt->close();

    if ($comisiones > 0) {
        echo '<tr><td>Pago de Comisiones</td><td class="currency negative">(' .
            number_format($comisiones, 2) .
            ")</td></tr>";
    }

    $flujoOperativo = $cobranzas - $pagosOperativos - $comisiones;
    $colorOperativo = $flujoOperativo >= 0 ? "positive" : "negative";
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES OPERATIVAS</td><td class="currency ' .
        $colorOperativo .
        '">' .
        ($flujoOperativo >= 0 ? "" : "(") .
        number_format(abs($flujoOperativo), 2) .
        ($flujoOperativo >= 0 ? "" : ")") .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // FLUJO DE INVERSIÓN
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE INVERSIÓN</td></tr>';

    $sqlTerrenos =
        "SELECT COALESCE(SUM(monto), 0) as terrenos FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlTerrenos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $compraTerrenos = $stmt->get_result()->fetch_assoc()["terrenos"] ?? 0;
    $stmt->close();

    if ($compraTerrenos > 0) {
        echo '<tr><td>Adquisición de Terrenos</td><td class="currency negative">(' .
            number_format($compraTerrenos, 2) .
            ")</td></tr>";
    }

    $flujoInversion = -$compraTerrenos;
    $colorInversion = $flujoInversion >= 0 ? "positive" : "negative";
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE INVERSIÓN</td><td class="currency ' .
        $colorInversion .
        '">' .
        ($flujoInversion >= 0 ? "" : "(") .
        number_format(abs($flujoInversion), 2) .
        ($flujoInversion >= 0 ? "" : ")") .
        "</td></tr>";
    echo '<tr><td colspan="2"></td></tr>';

    // FLUJO DE FINANCIAMIENTO
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE FINANCIAMIENTO</td></tr>';
    echo '<tr><td>Aportes de Capital</td><td class="currency">0.00</td></tr>';
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE FINANCIAMIENTO</td><td class="currency">0.00</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';

    $cambioEfectivo = $flujoOperativo + $flujoInversion;
    $colorCambio = $cambioEfectivo >= 0 ? "positive" : "negative";
    echo '<tr class="total" style="font-size: 14px;"><td>AUMENTO (DISMINUCIÓN) NETO EN EFECTIVO</td><td class="currency ' .
        $colorCambio .
        '">' .
        ($cambioEfectivo >= 0 ? "" : "(") .
        number_format(abs($cambioEfectivo), 2) .
        ($cambioEfectivo >= 0 ? "" : ")") .
        "</td></tr>";

    $efectivoInicial = 10000;
    echo '<tr><td>Efectivo al Inicio del Período</td><td class="currency">' .
        number_format($efectivoInicial, 2) .
        "</td></tr>";

    $efectivoFinal = $efectivoInicial + $cambioEfectivo;
    echo '<tr class="total" style="font-size: 14px;"><td>EFECTIVO AL FINAL DEL PERÍODO</td><td class="currency">' .
        number_format($efectivoFinal, 2) .
        "</td></tr>";

    echo "</table>";
    echo "</body></html>";
    exit();
}

function generarEstadoPatrimonio(
    $conn,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Estado_Patrimonio_' .
            str_replace(" ", "_", $nombreProyecto) .
            "_" .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo "<head>";
    echo '<meta charset="UTF-8">';
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>Estado de Patrimonio</x:Name>";
    echo '<x:WorksheetSource HRef="patrimonio.xls"/>';
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<style>";
    echo ".header { background-color: #9F2B68; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #D6A3BC; font-weight: bold; }";
    echo ".total { background-color: #E7E6E6; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }";
    echo ".calculation { background-color: #E8F5E8; font-size: 10px; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo '<table border="1">';

    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="5" style="font-size: 16px; padding: 10px;">' .
        strtoupper($nombreProyecto) .
        " - ESTADO DE CAMBIOS EN EL PATRIMONIO</td>";
    echo "</tr>";
    echo '<tr class="header">';
    echo '<td colspan="5">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="5"></td></tr>';

    // Cabeceras
    echo '<tr class="subheader">';
    echo "<td>Conceptos</td>";
    echo '<td class="currency">Capital Social</td>';
    echo '<td class="currency">Utilidades Retenidas</td>';
    echo '<td class="currency">Utilidad del Ejercicio</td>';
    echo '<td class="currency">Total Patrimonio</td>';
    echo "</tr>";

    // Calcular valores
    $capitalSocial = 50000;

    $sqlIngresosEjercicio =
        "SELECT COALESCE(SUM(monto), 0) as ingresos FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlIngresosEjercicio);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $ingresosEjercicio = $stmt->get_result()->fetch_assoc()["ingresos"] ?? 0;
    $stmt->close();

    $sqlEgresosEjercicio =
        "SELECT COALESCE(SUM(monto), 0) as egresos FROM egresos WHERE fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlEgresosEjercicio);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $egresosEjercicio = $stmt->get_result()->fetch_assoc()["egresos"] ?? 0;
    $stmt->close();

    $utilidadEjercicio = $ingresosEjercicio - $egresosEjercicio;

    $sqlIngresosAnteriores =
        "SELECT COALESCE(SUM(monto), 0) as ingresos FROM ingresos WHERE fecha_ingreso < ?";
    $stmt = $conn->prepare($sqlIngresosAnteriores);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $ingresosAnteriores = $stmt->get_result()->fetch_assoc()["ingresos"] ?? 0;
    $stmt->close();

    $sqlEgresosAnteriores =
        "SELECT COALESCE(SUM(monto), 0) as egresos FROM egresos WHERE fecha < ?";
    $stmt = $conn->prepare($sqlEgresosAnteriores);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $egresosAnteriores = $stmt->get_result()->fetch_assoc()["egresos"] ?? 0;
    $stmt->close();

    $utilidadesRetenidas = $ingresosAnteriores - $egresosAnteriores;

    $patrimonioInicial = $capitalSocial + $utilidadesRetenidas;
    echo "<tr>";
    echo "<td>SALDO AL " .
        strtoupper(date("d/m/Y", strtotime($fechaInicio))) .
        "</td>";
    echo '<td class="currency">' . number_format($capitalSocial, 2) . "</td>";
    echo '<td class="currency">' .
        number_format($utilidadesRetenidas, 2) .
        "</td>";
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' .
        number_format($patrimonioInicial, 2) .
        "</td>";
    echo "</tr>";

    echo '<tr class="detail">';
    echo '<td colspan="5">• Patrimonio acumulado hasta el inicio del período de análisis</td>';
    echo "</tr>";
    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="5">MOVIMIENTOS DEL PERÍODO</td>';
    echo "</tr>";

    $aportesCapital = 0;
    $colorUtilidad = $utilidadEjercicio >= 0 ? "color: green;" : "color: red;";
    echo '<tr style="' . $colorUtilidad . '">';
    echo "<td>" .
        ($utilidadEjercicio >= 0
            ? "Utilidad del Ejercicio"
            : "Pérdida del Ejercicio") .
        "</td>";
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' .
        number_format($utilidadEjercicio, 2) .
        "</td>";
    echo '<td class="currency">' .
        number_format($utilidadEjercicio, 2) .
        "</td>";
    echo "</tr>";

    echo '<tr class="detail">';
    echo '<td colspan="5">• Resultado obtenido durante el período: Ingresos S/ ' .
        number_format($ingresosEjercicio, 2) .
        " - Egresos S/ " .
        number_format($egresosEjercicio, 2) .
        "</td>";
    echo "</tr>";

    $distribucionUtilidades = 0;
    $reservaLegal = $utilidadEjercicio > 0 ? $utilidadEjercicio * 0.05 : 0;

    if ($reservaLegal > 0) {
        echo "<tr>";
        echo "<td>Transferencia a Reserva Legal</td>";
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">' .
            number_format($reservaLegal, 2) .
            "</td>";
        echo '<td class="currency">(' .
            number_format($reservaLegal, 2) .
            ")</td>";
        echo '<td class="currency">0.00</td>';
        echo "</tr>";
        echo '<tr class="detail">';
        echo '<td colspan="5">• Reserva legal obligatoria: 5% de la utilidad del ejercicio</td>';
        echo "</tr>";
    }

    echo '<tr><td colspan="5"></td></tr>';

    $capitalFinal = $capitalSocial + $aportesCapital;
    $utilidadesRetenidasFinal =
        $utilidadesRetenidas + $reservaLegal - $distribucionUtilidades;
    $utilidadEjercicioFinal = $utilidadEjercicio - $reservaLegal;
    $patrimonioFinal =
        $capitalFinal + $utilidadesRetenidasFinal + $utilidadEjercicioFinal;

    echo '<tr class="total" style="font-size: 14px;">';
    echo "<td>SALDO AL " .
        strtoupper(date("d/m/Y", strtotime($fechaFin))) .
        "</td>";
    echo '<td class="currency">' . number_format($capitalFinal, 2) . "</td>";
    echo '<td class="currency">' .
        number_format($utilidadesRetenidasFinal, 2) .
        "</td>";
    echo '<td class="currency">' .
        number_format($utilidadEjercicioFinal, 2) .
        "</td>";
    echo '<td class="currency">' . number_format($patrimonioFinal, 2) . "</td>";
    echo "</tr>";

    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="5">ANÁLISIS DE VARIACIÓN PATRIMONIAL</td>';
    echo "</tr>";

    $variacionPatrimonio = $patrimonioFinal - $patrimonioInicial;
    $porcentajeVariacion =
        $patrimonioInicial > 0
            ? ($variacionPatrimonio / $patrimonioInicial) * 100
            : 0;

    echo "<tr>";
    echo "<td>Patrimonio Inicial</td>";
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' .
        number_format($patrimonioInicial, 2) .
        "</td>";
    echo "</tr>";

    echo "<tr>";
    echo "<td>Patrimonio Final</td>";
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' . number_format($patrimonioFinal, 2) . "</td>";
    echo "</tr>";

    $colorVariacion =
        $variacionPatrimonio >= 0 ? "color: green;" : "color: red;";
    echo '<tr style="' . $colorVariacion . '">';
    echo "<td>" .
        ($variacionPatrimonio >= 0
            ? "Incremento Patrimonial"
            : "Disminución Patrimonial") .
        "</td>";
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' .
        number_format($variacionPatrimonio, 2) .
        "</td>";
    echo "</tr>";

    echo "<tr>";
    echo "<td>Porcentaje de Variación</td>";
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' .
        number_format($porcentajeVariacion, 2) .
        "%</td>";
    echo "</tr>";

    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="5">INDICADORES PATRIMONIALES</td>';
    echo "</tr>";

    $roe =
        $patrimonioInicial > 0
            ? ($utilidadEjercicio / $patrimonioInicial) * 100
            : 0;
    echo "<tr>";
    echo "<td>ROE - Rentabilidad Patrimonial</td>";
    echo '<td colspan="3">' . number_format($roe, 2) . "%</td>";
    echo '<td class="detail">Utilidad / Patrimonio Inicial</td>';
    echo "</tr>";

    echo '<tr><td colspan="5"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="5">NOTAS EXPLICATIVAS</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="5">1. El Capital Social inicial es un valor estimado de S/ 50,000</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="5">2. Las Utilidades Retenidas incluyen resultados acumulados de ejercicios anteriores</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="5">3. La Reserva Legal se calcula como el 5% de la utilidad del ejercicio</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="5">4. El ROE mide la rentabilidad obtenida sobre el patrimonio invertido</td>';
    echo "</tr>";

    echo "</table>";
    echo "</body></html>";
    exit();
}

function generarCalculoIGV(
    $conn,
    $nombreProyecto,
    $fechaInicio = null,
    $fechaFin = null,
) {
    if (!$fechaInicio) {
        $fechaInicio = date("Y-01-01");
    }
    if (!$fechaFin) {
        $fechaFin = date("Y-m-d");
    }

    header("Content-Type: application/vnd.ms-excel");
    header(
        'Content-Disposition: attachment;filename="Calculo_IGV_' .
            str_replace(" ", "_", $nombreProyecto) .
            "_" .
            date("Y-m-d") .
            '.xls"',
    );
    header("Cache-Control: max-age=0");

    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo "<head>";
    echo '<meta charset="UTF-8">';
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>Cálculo IGV</x:Name>";
    echo '<x:WorksheetSource HRef="igv.xls"/>';
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<style>";
    echo ".header { background-color: #E91E8C; color: white; font-weight: bold; text-align: center; }";
    echo ".subheader { background-color: #F5B3D9; font-weight: bold; }";
    echo ".total { background-color: #FFD966; font-weight: bold; }";
    echo ".pagar { background-color: #FF6B6B; color: white; font-weight: bold; }";
    echo ".favor { background-color: #51CF66; color: white; font-weight: bold; }";
    echo ".currency { text-align: right; }";
    echo ".detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }";
    echo "</style>";
    echo "</head>";
    echo "<body>";

    echo '<table border="1">';

    echo '<tr class="header">';
    echo '<td colspan="3" style="font-size: 16px; padding: 10px;">' .
        strtoupper($nombreProyecto) .
        " - CÁLCULO DE IGV</td>";
    echo "</tr>";
    echo '<tr class="header">';
    echo '<td colspan="3">Del ' .
        date("d/m/Y", strtotime($fechaInicio)) .
        " al " .
        date("d/m/Y", strtotime($fechaFin)) .
        "</td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    // Calcular IGV
    $sqlVentasIGV =
        "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlVentasIGV);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $totalVentasIGV = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $baseImponibleVentas = $totalVentasIGV / 1.18;
    $igvVentas = $totalVentasIGV - $baseImponibleVentas;

    $sqlComprasIGV = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos
                      WHERE categoria IN ('Costo de Terreno', 'Administrativos', 'Operativos', 'Marketing Digital', 'Marketing Físico', 'Movilidad')
                      AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlComprasIGV);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $totalComprasIGV = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $baseImponibleCompras = $totalComprasIGV / 1.18;
    $igvCompras = $totalComprasIGV - $baseImponibleCompras;

    $igvDeterminado = $igvVentas - $igvCompras;
    $creditoFiscal = $igvCompras;
    $agentesRetencion = $totalVentasIGV * 0.03;
    $agentesPercepcion = $totalComprasIGV * 0.02;

    $sqlSaldoAnterior =
        "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso < ?";
    $stmt = $conn->prepare($sqlSaldoAnterior);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $ingresosAnteriores = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $sqlEgresosAnterior =
        "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha < ?";
    $stmt = $conn->prepare($sqlEgresosAnterior);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $egresosAnteriores = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $igvAnterioresVentas = ($ingresosAnteriores / 1.18) * 0.18;
    $igvAnterioresCompras = ($egresosAnteriores / 1.18) * 0.18;
    $saldoFavor = max(0, $igvAnterioresCompras - $igvAnterioresVentas);

    $igvPagar =
        $igvDeterminado - $saldoFavor - $agentesRetencion + $agentesPercepcion;

    echo '<tr class="subheader">';
    echo '<td width="50%">CONCEPTO</td>';
    echo '<td width="25%" class="currency">BASE IMPONIBLE</td>';
    echo '<td width="25%" class="currency">IGV (18%)</td>';
    echo "</tr>";

    echo '<tr class="subheader" style="background-color: #FFF0F8;">';
    echo "<td><strong>IGV VENTAS - Registro de Ventas</strong></td>";
    echo '<td class="currency">S/ ' .
        number_format($baseImponibleVentas, 2) .
        "</td>";
    echo '<td class="currency" style="color: green;"><strong>S/ ' .
        number_format($igvVentas, 2) .
        "</strong></td>";
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td style="padding-left: 20px;">Total ventas con IGV incluido</td>';
    echo '<td class="currency">S/ ' .
        number_format($totalVentasIGV, 2) .
        "</td>";
    echo "<td></td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo '<tr class="subheader" style="background-color: #FFEBEE;">';
    echo "<td><strong>IGV COMPRAS - Registro de Compras</strong></td>";
    echo '<td class="currency">S/ ' .
        number_format($baseImponibleCompras, 2) .
        "</td>";
    echo '<td class="currency" style="color: red;"><strong>S/ ' .
        number_format($igvCompras, 2) .
        "</strong></td>";
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td style="padding-left: 20px;">Total compras con IGV incluido</td>';
    echo '<td class="currency">S/ ' .
        number_format($totalComprasIGV, 2) .
        "</td>";
    echo "<td></td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo '<tr class="total">';
    echo "<td><strong>IGV DETERMINADO</strong></td>";
    echo '<td class="currency">(IGV Ventas - IGV Compras)</td>';
    echo '<td class="currency"><strong>S/ ' .
        number_format($igvDeterminado, 2) .
        "</strong></td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo "<tr>";
    echo "<td><strong>Crédito Fiscal</strong></td>";
    echo '<td class="currency">(Igual a IGV Compras)</td>';
    echo '<td class="currency">S/ ' .
        number_format($creditoFiscal, 2) .
        "</td>";
    echo "</tr>";

    echo '<tr style="background-color: #E3F2FD;">';
    echo "<td><strong>BASE IMPONIBLE</strong></td>";
    echo '<td class="currency"><strong>S/ ' .
        number_format($baseImponibleVentas, 2) .
        "</strong></td>";
    echo '<td class="currency">-</td>';
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    echo "<tr>";
    echo "<td><strong>Agentes de Retención</strong></td>";
    echo '<td class="currency">(3% sobre ventas)</td>';
    echo '<td class="currency">S/ ' .
        number_format($agentesRetencion, 2) .
        "</td>";
    echo "</tr>";

    echo "<tr>";
    echo "<td><strong>Agentes de Percepción</strong></td>";
    echo '<td class="currency">(2% sobre compras)</td>';
    echo '<td class="currency">S/ ' .
        number_format($agentesPercepcion, 2) .
        "</td>";
    echo "</tr>";

    echo "<tr>";
    echo "<td><strong>Saldos a Favor (períodos anteriores)</strong></td>";
    echo '<td class="currency">Acumulado anterior</td>';
    echo '<td class="currency">S/ ' . number_format($saldoFavor, 2) . "</td>";
    echo "</tr>";
    echo '<tr><td colspan="3"></td></tr>';

    if ($igvPagar > 0) {
        echo '<tr class="pagar">';
        echo '<td colspan="2"><strong>IGV A PAGAR</strong></td>';
        echo '<td class="currency"><strong>S/ ' .
            number_format($igvPagar, 2) .
            "</strong></td>";
        echo "</tr>";
        echo '<tr class="pagar">';
        echo '<td colspan="3" style="text-align: center;">DEUDA TRIBUTARIA - Debe declarar y pagar este monto</td>';
        echo "</tr>";
    } else {
        echo '<tr class="favor">';
        echo '<td colspan="2"><strong>SALDO A FAVOR</strong></td>';
        echo '<td class="currency"><strong>S/ ' .
            number_format(abs($igvPagar), 2) .
            "</strong></td>";
        echo "</tr>";
        echo '<tr class="favor">';
        echo '<td colspan="3" style="text-align: center;">CRÉDITO FISCAL - Puede usar este saldo en futuros períodos</td>';
        echo "</tr>";
    }

    echo '<tr><td colspan="3"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="3">RESUMEN DEL CÁLCULO</td>';
    echo "</tr>";
    echo "<tr>";
    echo "<td>IGV Ventas (IGV cobrado a clientes)</td>";
    echo "<td></td>";
    echo '<td class="currency">S/ ' . number_format($igvVentas, 2) . "</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td>Menos: IGV Compras (IGV pagado a proveedores)</td>";
    echo "<td></td>";
    echo '<td class="currency">(S/ ' . number_format($igvCompras, 2) . ")</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td>Menos: Saldo a Favor período anterior</td>";
    echo "<td></td>";
    echo '<td class="currency">(S/ ' . number_format($saldoFavor, 2) . ")</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td>Menos: Retenciones</td>";
    echo "<td></td>";
    echo '<td class="currency">(S/ ' .
        number_format($agentesRetencion, 2) .
        ")</td>";
    echo "</tr>";
    echo "<tr>";
    echo "<td>Más: Percepciones</td>";
    echo "<td></td>";
    echo '<td class="currency">S/ ' .
        number_format($agentesPercepcion, 2) .
        "</td>";
    echo "</tr>";
    echo '<tr class="total">';
    echo "<td><strong>RESULTADO FINAL</strong></td>";
    echo "<td></td>";
    echo '<td class="currency"><strong>S/ ' .
        number_format($igvPagar, 2) .
        "</strong></td>";
    echo "</tr>";

    echo '<tr><td colspan="3"></td></tr>';

    echo '<tr class="subheader">';
    echo '<td colspan="3">NOTAS IMPORTANTES</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">1. El IGV en Perú es del 18%</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">2. Base Imponible = Monto Total / 1.18</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">3. IGV = Monto Total - Base Imponible</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">4. Los agentes de retención y percepción son estimados (3% y 2% respectivamente)</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">5. Este reporte es referencial. Consulte con su contador antes de presentar declaraciones</td>';
    echo "</tr>";
    echo '<tr class="detail">';
    echo '<td colspan="3">6. Fecha de generación: ' .
        date("d/m/Y H:i:s") .
        "</td>";
    echo "</tr>";

    echo "</table>";
    echo "</body></html>";
    exit();
}

// Variables para la interfaz
$fechaActual = date("Y-m-d");
$inicioAño = date("Y-01-01");

// Si es modo consolidado, obtener datos de todos los proyectos
if ($proyectoSeleccionado === "consolidado") {
    $datos = getDatosConsolidados($proyectos, $inicioAño, $fechaActual);
    $totalIngresos = $datos["totalIngresos"];
    $totalEgresos = $datos["totalEgresos"];
    $utilidadAño = $totalIngresos - $totalEgresos;
    $capitalSocial = 50000 * (count($proyectos) - 1); // Excluir 'consolidado'
    $patrimonioTotal = $capitalSocial + $utilidadAño;
    $conn = null; // No hay conexión individual
} else {
    // Crear conexión al proyecto individual
    $conn = new mysqli(
        $configProyecto["servidor"],
        $configProyecto["usuario"],
        $configProyecto["password"],
        $configProyecto["bd"],
    );

    $conn->set_charset("utf8");

    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    // Calcular totales del proyecto individual
    $sqlTotalIngresos =
        "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlTotalIngresos);
    $stmt->bind_param("ss", $inicioAño, $fechaActual);
    $stmt->execute();
    $totalIngresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $sqlTotalEgresos =
        "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlTotalEgresos);
    $stmt->bind_param("ss", $inicioAño, $fechaActual);
    $stmt->execute();
    $totalEgresos = $stmt->get_result()->fetch_assoc()["total"] ?? 0;
    $stmt->close();

    $utilidadAño = $totalIngresos - $totalEgresos;
    $capitalSocial = 50000;
    $patrimonioTotal = $capitalSocial + $utilidadAño;
}

// Cerrar conexión si existe
if ($conn) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contabilidad General - BC Design</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-body: #160238;
            --header-bg: #7B2D8B;
            --card-bg: #fff;
            --text-main: #333;
            --text-muted: #64748b;
            --title-color: #4A1A57;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #C2185B;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg-body);
            padding: 15px;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            color: var(--text-main);
            min-height: 100vh;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: transparent;
            box-shadow: none;
            padding: 0;
        }

        /* Header */
        .bc-header {
            background: var(--header-bg);
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 3px 14px rgba(123,45,139,.30);
        }
        .bc-logo { height: 40px; border-radius: 6px; }
        .bc-header-titles { display: flex; flex-direction: column; justify-content: center; }
        .bc-header-title { color: #fff; font-size: .98rem; font-weight: 700; margin: 0; line-height: 1.2; }
        .bc-header-sub { color: rgba(255,255,255,.85); font-size: .72rem; margin: 0; }
        .bc-header-right { margin-left: auto; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .bc-user-info { color: #fff; font-size: .82rem; font-weight: 600; }

        /* Buttons */
        .bc-btn {
            border: none;
            border-radius: 7px;
            font-weight: 700;
            padding: 8px 18px;
            font-size: .82rem;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #fff;
        }
        .bc-btn:hover { opacity: 0.9; transform: translateY(-1px); color: #fff; }
        .bc-btn-primary { background: var(--header-bg); }
        .bc-btn-success { background: var(--success); }
        .bc-btn-danger { background: var(--danger); }
        .bc-btn-info { background: var(--info); }
        .bc-btn-small { padding: 5px 10px; font-size: .75rem; }

        /* Stats Grid */
        .bc-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px;
        }
        @media (max-width: 767px) { .bc-stats-grid { grid-template-columns: repeat(2, 1fr); } }
        .bc-stat-card {
            background: var(--card-bg);
            border: 1px solid rgba(123,45,139,.14);
            border-top: 3px solid var(--header-bg);
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .bc-stat-card.danger { border-top-color: var(--danger); }
        .bc-stat-card.warning { border-top-color: var(--warning); }
        .bc-stat-card.success { border-top-color: var(--success); }
        .bc-stat-label { font-size: .68rem; text-transform: uppercase; color: var(--text-muted); font-weight: 600; margin-bottom: 2px; }
        .bc-stat-value { font-size: 1.35rem; font-weight: 800; color: var(--title-color); line-height: 1; }
        .bc-stat-card.danger .bc-stat-value { color: var(--danger); }
        .bc-stat-card.warning .bc-stat-value { color: var(--warning); }
        .bc-stat-card.success .bc-stat-value { color: var(--success); }

        /* Content Cards */
        .bc-card {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,.20);
        }
        .bc-card-title {
            font-size: .92rem;
            color: var(--title-color);
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Forms */
        .bc-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 14px;
            align-items: end;
        }
        @media (max-width: 767px) { .bc-form { grid-template-columns: 1fr; } }
        .bc-form-group { display: flex; flex-direction: column; gap: 4px; }
        .bc-form-group.full { grid-column: 1 / -1; }
        .bc-form-label { font-size: .75rem; font-weight: 600; color: var(--title-color); }
        .bc-input {
            padding: 7px 10px;
            border: 1.5px solid rgba(123,45,139,.20);
            border-radius: 7px;
            font-size: .82rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
            width: 100%;
        }
        .bc-input:focus { border-color: var(--header-bg); }

        /* Reportes Grid */
        .bc-report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 8px;
        }
        .bc-report-card {
            background: var(--card-bg);
            border: 1px solid rgba(123,45,139,.14);
            border-radius: 8px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,.05);
        }
        .bc-report-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }
        .bc-report-icon {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: #f9f5ff;
            color: var(--header-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .9rem;
        }
        .bc-report-info-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
        }
        .bc-report-title {
            font-size: .85rem;
            font-weight: 700;
            color: var(--title-color);
            margin: 0;
        }
        .bc-report-desc {
            font-size: .72rem;
            color: var(--text-muted);
            margin: 0;
            line-height: 1.3;
            flex-grow: 1;
        }

        /* Proyectos List Grid */
        .bc-project-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 8px;
        }
        .bc-project-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--card-bg);
            border: 1px solid rgba(123,45,139,.14);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: .82rem;
            font-weight: 600;
            color: var(--title-color);
        }
        .bc-project-item.active {
            border-color: var(--header-bg);
            background: #f9f5ff;
        }
        .bc-badge {
            padding: 3px 8px;
            border-radius: 20px;
            font-size: .70rem;
            font-weight: 700;
            color: #fff;
            display: inline-block;
        }
        .bc-badge.neutral {
            background: var(--header-bg);
        }

        /* Modals */
        .modal-content {
            border-radius: 16px;
            border: none;
            padding: 22px;
        }
        .modal-dialog {
            max-width: 520px;
        }
        .modal-header {
            border-bottom: 1px solid rgba(123,45,139,.14);
            padding: 0 0 15px 0;
        }
        .modal-title {
            font-size: 1.05rem;
            color: var(--title-color);
            font-weight: 700;
        }
        .modal-body {
            padding: 15px 0 0 0;
            font-size: .82rem;
            color: var(--text-main);
        }
        .modal-body h6 {
            color: var(--title-color);
            font-weight: 700;
            font-size: .9rem;
            margin-bottom: 8px;
        }
        .modal-body ul {
            padding-left: 20px;
        }
        .modal-body li {
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="container">

        <?php if (!$embedded): ?>
        <header class="bc-header">
            <a href="loginguindales.php">
                <img src="beatriz.png" alt="Logo" class="bc-logo" onerror="this.style.display='none'">
            </a>
            <div class="bc-header-titles">
                <h1 class="bc-header-title"><i class="fas fa-scale-balanced" style="margin-right:4px;"></i> Contabilidad General</h1>
                <p class="bc-header-sub">Estados financieros y patrimonio por proyecto</p>
            </div>
            <div class="bc-header-right">
                <span class="bc-user-info"><i class="fas fa-user"></i> <?php echo htmlspecialchars(
                    $_SESSION["usuario"] ?? "",
                ); ?></span>
                <button type="button" class="bc-btn bc-btn-primary bc-btn-small" data-bs-toggle="modal" data-bs-target="#modalAyuda" style="background: rgba(255,255,255,0.2);">
                    <i class="fas fa-question"></i> Ayuda
                </button>
            </div>
        </header>
        <?php endif; ?>

        <div class="bc-stats-grid">
            <div class="bc-stat-card" style="border-top-color: var(--title-color);">
                <div class="bc-stat-label">Utilidad del Año<?php echo $proyectoSeleccionado ===
                "consolidado"
                    ? " · Consolidada"
                    : ""; ?></div>
                <div class="bc-stat-value" style="color: <?php echo $utilidadAño >=
                0
                    ? "var(--success)"
                    : "var(--danger)"; ?>;">S/. <?php echo number_format(
    $utilidadAño,
    2,
); ?></div>
            </div>
            <div class="bc-stat-card success">
                <div class="bc-stat-label">Ingresos <?php echo date(
                    "Y",
                ); ?></div>
                <div class="bc-stat-value">S/. <?php echo number_format(
                    $totalIngresos,
                    2,
                ); ?></div>
            </div>
            <div class="bc-stat-card danger">
                <div class="bc-stat-label">Egresos <?php echo date(
                    "Y",
                ); ?></div>
                <div class="bc-stat-value">S/. <?php echo number_format(
                    $totalEgresos,
                    2,
                ); ?></div>
            </div>
            <div class="bc-stat-card warning">
                <div class="bc-stat-label">Patrimonio Estimado</div>
                <div class="bc-stat-value">S/. <?php echo number_format(
                    $patrimonioTotal,
                    2,
                ); ?></div>
            </div>
        </div>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-filter"></i> Filtros</div>
            <form method="GET" action="contabilidadge.php" class="bc-form">
                <div class="bc-form-group">
                    <label class="bc-form-label">Proyecto</label>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <select name="proyecto" class="bc-input" onchange="this.form.submit()" style="flex:1;">
                            <option value="consolidado" <?php echo $proyectoSeleccionado === "consolidado" ? "selected" : ""; ?>>Todos los proyectos (Consolidado)</option>
                            <?php foreach ($proyectos as $key => $proyecto): ?>
                                <option value="<?php echo $key; ?>" <?php echo $key ===
$proyectoSeleccionado
    ? "selected"
    : ""; ?>>
                                    <?php echo $proyecto["nombre"]; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($proyectoSeleccionado === "consolidado"): ?>
                            <span class="bc-badge neutral" style="white-space:nowrap;"><i class="fas fa-chart-pie"></i> 12 Proyectos</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="bc-form-group" style="grid-column: 1 / -1; display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px;">
                    <div class="bc-form-group">
                        <label class="bc-form-label">Desde</label>
                        <input type="date" class="bc-input" id="fecha_inicio" value="<?php echo $inicioAño; ?>">
                    </div>
                    <div class="bc-form-group">
                        <label class="bc-form-label">Hasta (Corte)</label>
                        <input type="date" class="bc-input" id="fecha_fin" value="<?php echo $fechaActual; ?>">
                    </div>
                </div>
                <div class="bc-form-group full" style="flex-direction: row; gap: 8px;">
                    <button type="button" class="bc-btn bc-btn-info" onclick="aplicarFiltros(this)"><i class="fas fa-check"></i> Aplicar Rango</button>
                    <button type="button" class="bc-btn bc-btn-primary" onclick="setCurrentMonth()">Mes</button>
                    <button type="button" class="bc-btn bc-btn-primary" onclick="setCurrentYear()">Año</button>
                </div>
            </form>
        </div>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-file-invoice"></i> Estados Financieros</div>
            <div class="bc-report-grid">
                <!-- Balance General -->
                <div class="bc-report-card">
                    <div class="bc-report-card-top">
                        <div class="bc-report-icon"><i class="fas fa-balance-scale"></i></div>
                        <button type="button" class="bc-report-info-btn" data-bs-toggle="tooltip" title="Incluye: activos, pasivos y patrimonio a la fecha de corte.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                    <h4 class="bc-report-title">Balance General</h4>
                    <p class="bc-report-desc">Activos, pasivos y patrimonio a la fecha de corte.</p>
                    <a href="#" onclick="downloadBalance()" class="bc-btn bc-btn-primary bc-btn-small" style="margin-top:auto;"><i class="fas fa-file-excel"></i> Excel</a>
                </div>

                <!-- Estado de Resultados -->
                <div class="bc-report-card">
                    <div class="bc-report-card-top">
                        <div class="bc-report-icon"><i class="fas fa-chart-line"></i></div>
                        <button type="button" class="bc-report-info-btn" data-bs-toggle="tooltip" title="Incluye: ingresos, gastos y utilidad del período.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                    <h4 class="bc-report-title">Estado de Resultados</h4>
                    <p class="bc-report-desc">Ingresos, gastos y utilidad del período.</p>
                    <a href="#" onclick="downloadResultados()" class="bc-btn bc-btn-primary bc-btn-small" style="margin-top:auto;"><i class="fas fa-file-excel"></i> Excel</a>
                </div>

                <!-- Flujo de Efectivo -->
                <div class="bc-report-card">
                    <div class="bc-report-card-top">
                        <div class="bc-report-icon"><i class="fas fa-water"></i></div>
                        <button type="button" class="bc-report-info-btn" data-bs-toggle="tooltip" title="Incluye: flujo operativo, inversión y financiamiento.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                    <h4 class="bc-report-title">Flujo de Efectivo</h4>
                    <p class="bc-report-desc">Movimiento de efectivo operativo, de inversión y financiamiento.</p>
                    <a href="#" onclick="downloadFlujo()" class="bc-btn bc-btn-primary bc-btn-small" style="margin-top:auto;"><i class="fas fa-file-excel"></i> Excel</a>
                </div>

                <!-- Estado de Patrimonio -->
                <div class="bc-report-card">
                    <div class="bc-report-card-top">
                        <div class="bc-report-icon"><i class="fas fa-university"></i></div>
                        <button type="button" class="bc-report-info-btn" data-bs-toggle="tooltip" title="Incluye: evolución del patrimonio y utilidades retenidas.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                    <h4 class="bc-report-title">Estado de Patrimonio</h4>
                    <p class="bc-report-desc">Evolución y composición del patrimonio neto.</p>
                    <a href="#" onclick="downloadPatrimonio()" class="bc-btn bc-btn-primary bc-btn-small" style="margin-top:auto;"><i class="fas fa-file-excel"></i> Excel</a>
                </div>

                <!-- Cálculo de IGV -->
                <div class="bc-report-card">
                    <div class="bc-report-card-top">
                        <div class="bc-report-icon"><i class="fas fa-calculator"></i></div>
                        <button type="button" class="bc-report-info-btn" data-bs-toggle="tooltip" title="Incluye: IGV ventas, compras, retenciones y saldo.">
                            <i class="fas fa-info-circle"></i>
                        </button>
                    </div>
                    <h4 class="bc-report-title">Cálculo de IGV</h4>
                    <p class="bc-report-desc">IGV a pagar o saldo a favor del período.</p>
                    <a href="#" onclick="downloadIGV()" class="bc-btn bc-btn-primary bc-btn-small" style="margin-top:auto;"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            </div>
        </div>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-folder-open"></i> Proyectos Disponibles</div>
            <div class="bc-project-grid">
                <?php foreach ($proyectos as $key => $proyecto): ?>
                    <div class="bc-project-item <?php echo $key ===
                    $proyectoSeleccionado
                        ? "active"
                        : ""; ?>">
                        <div>
                            <i class="fas fa-<?php echo $key === "consolidado"
                                ? "chart-pie"
                                : "folder"; ?>" style="margin-right:6px;"></i>
                            <?php echo $proyecto["nombre"]; ?>
                        </div>
                        <?php if ($key === $proyectoSeleccionado): ?>
                            <span class="bc-badge neutral">Activo</span>
                        <?php else: ?>
                            <a href="?proyecto=<?php echo $key; ?>" class="bc-btn bc-btn-primary bc-btn-small" style="padding:4px 10px;">Abrir</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    </div>

    <!-- Modal de Ayuda -->
    <div class="modal fade" id="modalAyuda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-circle-info" style="color:var(--info); margin-right:6px;"></i> Sobre los reportes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <h6>Detalles Generales</h6>
                    <ul>
                        <li>Los archivos se generan en formato Excel (.xls)</li>
                        <li>Los valores se muestran en soles peruanos (S/.)</li>
                        <li>Las fechas siguen el formato peruano (dd/mm/yyyy)</li>
                        <?php if ($proyectoSeleccionado === "consolidado"): ?>
                            <li><strong>Consolidado: Incluye datos de los 12 proyectos combinados y desgloses individuales.</strong></li>
                        <?php else: ?>
                            <li>Cada reporte incluye el nombre del proyecto actual.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const proyectoActual = '<?php echo $proyectoSeleccionado; ?>';

        function downloadBalance() {
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `contabilidadge.php?generar=balance&proyecto=${proyectoActual}&fecha_fin=${fechaFin}`;
        }

        function downloadResultados() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `contabilidadge.php?generar=resultados&proyecto=${proyectoActual}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }

        function downloadFlujo() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `contabilidadge.php?generar=flujo&proyecto=${proyectoActual}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }

        function downloadPatrimonio() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `contabilidadge.php?generar=patrimonio&proyecto=${proyectoActual}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }

        function downloadIGV() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `contabilidadge.php?generar=igv&proyecto=${proyectoActual}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }

        function setCurrentMonth() {
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);

            document.getElementById('fecha_inicio').value = firstDay.toISOString().split('T')[0];
            document.getElementById('fecha_fin').value = lastDay.toISOString().split('T')[0];
        }

        function setCurrentYear() {
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), 0, 1);

            document.getElementById('fecha_inicio').value = firstDay.toISOString().split('T')[0];
            document.getElementById('fecha_fin').value = now.toISOString().split('T')[0];
        }

        function aplicarFiltros(btn) {
            const fechaInicio = document.getElementById('fecha_inicio');
            const fechaFin = document.getElementById('fecha_fin');
            if (new Date(fechaInicio.value) > new Date(fechaFin.value)) {
                fechaFin.value = fechaInicio.value;
            }
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Aplicado';
            setTimeout(() => { btn.innerHTML = originalHTML; }, 1200);
        }

        // Validación de fechas
        document.getElementById('fecha_inicio').addEventListener('change', function() {
            const fechaInicio = new Date(this.value);
            const fechaFin = new Date(document.getElementById('fecha_fin').value);
            if (fechaInicio > fechaFin) document.getElementById('fecha_fin').value = this.value;
        });

        document.getElementById('fecha_fin').addEventListener('change', function() {
            const fechaInicio = new Date(document.getElementById('fecha_inicio').value);
            const fechaFin = new Date(this.value);
            if (fechaFin < fechaInicio) document.getElementById('fecha_inicio').value = this.value;
        });

        // Tooltips
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
        });
    </script>
</body>
</html>
