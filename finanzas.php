<?php
require_once 'verificar_permisos.php';

// Configuración de la base de datos
$servername = "localhost";
$username = "u188616411_selva";
$password = "Selva_club12";
$dbname = "u188616411_selva";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8");

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar zona horaria
date_default_timezone_set('America/Lima');

// Función para generar Excel de Balance General
function generarBalanceGeneral($conn, $fechaCorte = null) {
    if (!$fechaCorte) {
        $fechaCorte = date('Y-m-d');
    }
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Balance_General_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Balance General</x:Name>';
    echo '<x:WorksheetSource HRef="balance.xls"/>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '<style>';
    echo '.header { background-color: #4472C4; color: white; font-weight: bold; text-align: center; }';
    echo '.subheader { background-color: #B4C6E7; font-weight: bold; }';
    echo '.total { background-color: #E7E6E6; font-weight: bold; }';
    echo '.currency { text-align: right; }';
    echo '.detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }';
    echo '.calculation { background-color: #FFF3CD; font-size: 10px; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="3" style="font-size: 16px; padding: 10px;">SELVA CLUB - BALANCE GENERAL DETALLADO</td>';
    echo '</tr>';
    echo '<tr class="header">';
    echo '<td colspan="3">Al ' . date('d/m/Y', strtotime($fechaCorte)) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // ACTIVOS
    echo '<tr class="subheader"><td colspan="3">ACTIVOS</td></tr>';
    
    // Activo Corriente
    echo '<tr class="subheader"><td colspan="2">ACTIVO CORRIENTE</td><td class="currency">S/</td></tr>';
    
    // Caja y Bancos (Total de ingresos menos egresos hasta la fecha)
    $sqlCaja = "SELECT COALESCE(SUM(i.monto), 0) as total_ingresos FROM ingresos i WHERE i.fecha_ingreso <= ?";
    $stmt = $conn->prepare($sqlCaja);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalIngresos = $stmt->get_result()->fetch_assoc()['total_ingresos'] ?? 0;
    $stmt->close();
    
    $sqlEgresos = "SELECT COALESCE(SUM(e.monto), 0) as total_egresos FROM egresos e WHERE e.fecha <= ?";
    $stmt = $conn->prepare($sqlEgresos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalEgresos = $stmt->get_result()->fetch_assoc()['total_egresos'] ?? 0;
    $stmt->close();
    
    $cajaBancos = $totalIngresos - $totalEgresos;
    
    echo '<tr><td style="padding-left: 20px;">Caja y Bancos</td><td></td><td class="currency">' . number_format($cajaBancos, 2) . '</td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Total Ingresos Acumulados: S/ ' . number_format($totalIngresos, 2) . '</td><td></td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Menos: Total Egresos Acumulados: S/ ' . number_format($totalEgresos, 2) . '</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' . number_format($totalIngresos, 2) . ' - ' . number_format($totalEgresos, 2) . ' = ' . number_format($cajaBancos, 2) . '</td><td></td></tr>';
    
    // Cuentas por Cobrar (Saldos pendientes de clientes)
    $sqlVentasClientes = "SELECT COALESCE(SUM(c.precio_lote), 0) as ventas_totales FROM clientes c";
    $stmt = $conn->prepare($sqlVentasClientes);
    $stmt->execute();
    $ventasTotales = $stmt->get_result()->fetch_assoc()['ventas_totales'] ?? 0;
    $stmt->close();
    
    $sqlPagosRecibidos = "SELECT COALESCE(SUM(p.monto), 0) as pagos_recibidos FROM pagos p WHERE p.fecha_pago <= ?";
    $stmt = $conn->prepare($sqlPagosRecibidos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $pagosRecibidos = $stmt->get_result()->fetch_assoc()['pagos_recibidos'] ?? 0;
    $stmt->close();
    
    $cuentasPorCobrar = $ventasTotales - $pagosRecibidos;
    if ($cuentasPorCobrar < 0) $cuentasPorCobrar = 0;
    
    echo '<tr><td style="padding-left: 20px;">Cuentas por Cobrar - Clientes</td><td></td><td class="currency">' . number_format($cuentasPorCobrar, 2) . '</td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Total Ventas de Lotes: S/ ' . number_format($ventasTotales, 2) . '</td><td></td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Menos: Pagos Recibidos: S/ ' . number_format($pagosRecibidos, 2) . '</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' . number_format($ventasTotales, 2) . ' - ' . number_format($pagosRecibidos, 2) . ' = ' . number_format($cuentasPorCobrar, 2) . '</td><td></td></tr>';
    
    $totalActivoCorriente = $cajaBancos + $cuentasPorCobrar;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO CORRIENTE</td><td class="currency">' . number_format($totalActivoCorriente, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // Activo No Corriente
    echo '<tr class="subheader"><td colspan="2">ACTIVO NO CORRIENTE</td><td class="currency">S/</td></tr>';
    
    // Terrenos e Inmuebles (Costos de terreno de egresos)
    $sqlTerrenos = "SELECT COALESCE(SUM(monto), 0) as terrenos FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha <= ?";
    $stmt = $conn->prepare($sqlTerrenos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $terrenos = $stmt->get_result()->fetch_assoc()['terrenos'] ?? 0;
    $stmt->close();
    
    // Contar registros de terrenos para más detalle
    $sqlCountTerrenos = "SELECT COUNT(*) as registros, MIN(fecha) as fecha_primera, MAX(fecha) as fecha_ultima 
                         FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha <= ?";
    $stmt = $conn->prepare($sqlCountTerrenos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $detalleTerrenos = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    echo '<tr><td style="padding-left: 20px;">Terrenos e Inmuebles</td><td></td><td class="currency">' . number_format($terrenos, 2) . '</td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Inversiones en Costo de Terreno</td><td></td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Registros: ' . ($detalleTerrenos['registros'] ?? 0) . ' transacciones</td><td></td></tr>';
    if ($detalleTerrenos['fecha_primera']) {
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Período: ' . date('d/m/Y', strtotime($detalleTerrenos['fecha_primera'])) . ' - ' . date('d/m/Y', strtotime($detalleTerrenos['fecha_ultima'])) . '</td><td></td></tr>';
    }
    
    $totalActivoNoCorriente = $terrenos;
    echo '<tr class="total"><td colspan="2">TOTAL ACTIVO NO CORRIENTE</td><td class="currency">' . number_format($totalActivoNoCorriente, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    $totalActivos = $totalActivoCorriente + $totalActivoNoCorriente;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL ACTIVOS</td><td class="currency">' . number_format($totalActivos, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // PASIVOS Y PATRIMONIO
    echo '<tr class="subheader"><td colspan="3">PASIVOS Y PATRIMONIO</td></tr>';
    
    // Pasivo Corriente
    echo '<tr class="subheader"><td colspan="2">PASIVO CORRIENTE</td><td class="currency">S/</td></tr>';
    
    // Cuentas por Pagar (Desglose detallado)
    $sqlProveedores = "SELECT COALESCE(SUM(monto), 0) * 0.05 as proveedores FROM egresos WHERE categoria IN ('Administrativos', 'Operativos') AND fecha <= ?";
    $stmt = $conn->prepare($sqlProveedores);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $proveedores = $stmt->get_result()->fetch_assoc()['proveedores'] ?? 0;
    $stmt->close();
    
    $sqlComisionesPendientes = "SELECT COALESCE(SUM(monto), 0) * 0.1 as comisiones FROM egresos WHERE categoria = 'Comisión' AND fecha <= ?";
    $stmt = $conn->prepare($sqlComisionesPendientes);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $comisionesPendientes = $stmt->get_result()->fetch_assoc()['comisiones'] ?? 0;
    $stmt->close();
    
    $sqlImpuestos = "SELECT COALESCE(SUM(monto), 0) * 0.03 as impuestos FROM ingresos WHERE fecha_ingreso <= ?";
    $stmt = $conn->prepare($sqlImpuestos);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $impuestosPendientes = $stmt->get_result()->fetch_assoc()['impuestos'] ?? 0;
    $stmt->close();
    
    if ($proveedores > 0) {
        echo '<tr><td style="padding-left: 20px;">Cuentas por Pagar - Proveedores</td><td></td><td class="currency">' . number_format($proveedores, 2) . '</td></tr>';
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 5% de gastos administrativos y operativos</td><td></td></tr>';
    }
    
    if ($comisionesPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Comisiones por Pagar</td><td></td><td class="currency">' . number_format($comisionesPendientes, 2) . '</td></tr>';
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 10% de comisiones pagadas pendientes</td><td></td></tr>';
    }
    
    if ($impuestosPendientes > 0) {
        echo '<tr><td style="padding-left: 20px;">Impuestos por Pagar</td><td></td><td class="currency">' . number_format($impuestosPendientes, 2) . '</td></tr>';
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 3% de ingresos (IGV y otros)</td><td></td></tr>';
    }
    
    // Obligaciones Laborales
    $sqlPlanilla = "SELECT COALESCE(SUM(monto), 0) as planilla FROM egresos WHERE categoria = 'Planilla' AND fecha <= ?";
    $stmt = $conn->prepare($sqlPlanilla);
    $stmt->bind_param("s", $fechaCorte);
    $stmt->execute();
    $totalPlanilla = $stmt->get_result()->fetch_assoc()['planilla'] ?? 0;
    $stmt->close();
    
    $obligacionesLaborales = $totalPlanilla * 0.15; // 15% estimado para beneficios pendientes
    
    if ($obligacionesLaborales > 0) {
        echo '<tr><td style="padding-left: 20px;">Obligaciones Laborales</td><td></td><td class="currency">' . number_format($obligacionesLaborales, 2) . '</td></tr>';
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Base planilla total: S/ ' . number_format($totalPlanilla, 2) . '</td><td></td></tr>';
        echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Estimación: 15% (CTS, gratificaciones, vacaciones)</td><td></td></tr>';
        echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: ' . number_format($totalPlanilla, 2) . ' × 15% = ' . number_format($obligacionesLaborales, 2) . '</td><td></td></tr>';
    }
    
    $totalPasivoCorriente = $proveedores + $comisionesPendientes + $impuestosPendientes + $obligacionesLaborales;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVO CORRIENTE</td><td class="currency">' . number_format($totalPasivoCorriente, 2) . '</td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="font-size: 10px;">Suma de: Proveedores + Comisiones + Impuestos + Oblig. Laborales</td><td></td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // Pasivo No Corriente
    $deudaLargoPlazo = 0; // Por ahora asumimos que no hay deudas a largo plazo
    
    if ($deudaLargoPlazo > 0) {
        echo '<tr class="subheader"><td colspan="2">PASIVO NO CORRIENTE</td><td class="currency">S/</td></tr>';
        echo '<tr><td style="padding-left: 20px;">Deudas a Largo Plazo</td><td></td><td class="currency">' . number_format($deudaLargoPlazo, 2) . '</td></tr>';
        echo '<tr class="total"><td colspan="2">TOTAL PASIVO NO CORRIENTE</td><td class="currency">' . number_format($deudaLargoPlazo, 2) . '</td></tr>';
        echo '<tr><td colspan="3"></td></tr>';
    }
    
    $totalPasivos = $totalPasivoCorriente + $deudaLargoPlazo;
    echo '<tr class="total"><td colspan="2">TOTAL PASIVOS</td><td class="currency">' . number_format($totalPasivos, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // Patrimonio
    echo '<tr class="subheader"><td colspan="2">PATRIMONIO</td><td class="currency">S/</td></tr>';
    
    $capitalSocial = 50000; // Capital social inicial estimado
    $utilidadesRetenidas = $totalActivos - $totalPasivos - $capitalSocial;
    
    echo '<tr><td style="padding-left: 20px;">Capital Social</td><td></td><td class="currency">' . number_format($capitalSocial, 2) . '</td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Capital social inicial estimado</td><td></td></tr>';
    
    echo '<tr><td style="padding-left: 20px;">Utilidades Retenidas</td><td></td><td class="currency">' . number_format($utilidadesRetenidas, 2) . '</td></tr>';
    echo '<tr class="detail"><td colspan="2" style="padding-left: 40px;">• Utilidades acumuladas del negocio</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">Cálculo: Total Activos - Total Pasivos - Capital Social</td><td></td></tr>';
    echo '<tr class="calculation"><td colspan="2" style="padding-left: 40px;">' . number_format($totalActivos, 2) . ' - ' . number_format($totalPasivos, 2) . ' - ' . number_format($capitalSocial, 2) . ' = ' . number_format($utilidadesRetenidas, 2) . '</td><td></td></tr>';
    
    $totalPatrimonio = $capitalSocial + $utilidadesRetenidas;
    echo '<tr class="total"><td colspan="2">TOTAL PATRIMONIO</td><td class="currency">' . number_format($totalPatrimonio, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    $totalPasivoPatrimonio = $totalPasivos + $totalPatrimonio;
    echo '<tr class="total" style="font-size: 14px;"><td colspan="2">TOTAL PASIVO Y PATRIMONIO</td><td class="currency">' . number_format($totalPasivoPatrimonio, 2) . '</td></tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // Verificación de cuadre
    $diferencia = $totalActivos - $totalPasivoPatrimonio;
    if (abs($diferencia) > 0.01) {
        echo '<tr style="background-color: #FFE6E6; color: red; font-weight: bold;"><td colspan="2">DIFERENCIA (debe ser 0)</td><td class="currency">' . number_format($diferencia, 2) . '</td></tr>';
    } else {
        echo '<tr style="background-color: #E6FFE6; color: green; font-weight: bold;"><td colspan="2">BALANCE CUADRADO ✓</td><td class="currency">0.00</td></tr>';
    }
    
    // Notas explicativas
    echo '<tr><td colspan="3"></td></tr>';
    echo '<tr class="subheader"><td colspan="3">NOTAS EXPLICATIVAS</td></tr>';
    echo '<tr class="detail"><td colspan="3">1. Los valores en "Cuentas por Pagar" son estimaciones basadas en porcentajes históricos</td></tr>';
    echo '<tr class="detail"><td colspan="3">2. Las "Obligaciones Laborales" incluyen provisiones para CTS, gratificaciones y vacaciones</td></tr>';
    echo '<tr class="detail"><td colspan="3">3. Los "Impuestos por Pagar" son una estimación del 3% sobre ingresos</td></tr>';
    echo '<tr class="detail"><td colspan="3">4. El "Capital Social" es un valor estimado inicial de S/ 50,000</td></tr>';
    echo '<tr class="detail"><td colspan="3">5. Las "Utilidades Retenidas" se calculan por diferencia para cuadrar el balance</td></tr>';
    
    echo '</table>';
    echo '</body></html>';
    exit;
}

// Función para generar Excel de Estado de Resultados
function generarEstadoResultados($conn, $fechaInicio = null, $fechaFin = null) {
    if (!$fechaInicio) {
        $fechaInicio = date('Y-01-01'); // Inicio del año
    }
    if (!$fechaFin) {
        $fechaFin = date('Y-m-d'); // Fecha actual
    }
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Estado_Resultados_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Estado de Resultados</x:Name>';
    echo '<x:WorksheetSource HRef="resultados.xls"/>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '<style>';
    echo '.header { background-color: #70AD47; color: white; font-weight: bold; text-align: center; }';
    echo '.subheader { background-color: #C6E0B4; font-weight: bold; }';
    echo '.total { background-color: #E7E6E6; font-weight: bold; }';
    echo '.currency { text-align: right; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="2" style="font-size: 16px; padding: 10px;">SELVA CLUB - ESTADO DE RESULTADOS</td>';
    echo '</tr>';
    echo '<tr class="header">';
    echo '<td colspan="2">Del ' . date('d/m/Y', strtotime($fechaInicio)) . ' al ' . date('d/m/Y', strtotime($fechaFin)) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // INGRESOS
    echo '<tr class="subheader"><td colspan="2">INGRESOS</td></tr>';
    
    // Ventas de Lotes
    $sqlVentas = "SELECT COALESCE(SUM(monto), 0) as ventas FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlVentas);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $ventasLotes = $stmt->get_result()->fetch_assoc()['ventas'] ?? 0;
    $stmt->close();
    
    echo '<tr><td>Ventas de Lotes</td><td class="currency">' . number_format($ventasLotes, 2) . '</td></tr>';
    echo '<tr class="total"><td>TOTAL INGRESOS</td><td class="currency">' . number_format($ventasLotes, 2) . '</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // GASTOS
    echo '<tr class="subheader"><td colspan="2">GASTOS</td></tr>';
    
    // Obtener gastos por categoría
    $categorias = [
        'Marketing Digital' => 'Gastos de Marketing Digital',
        'Marketing Físico' => 'Gastos de Marketing Físico',
        'Administrativos' => 'Gastos Administrativos',
        'Operativos' => 'Gastos Operativos',
        'Comisión' => 'Comisiones de Ventas',
        'Movilidad' => 'Gastos de Movilidad',
        'Planilla' => 'Gastos de Personal',
        'Costo de Terreno' => 'Costo de Ventas'
    ];
    
    $totalGastos = 0;
    
    foreach ($categorias as $categoria => $descripcion) {
        $sqlGasto = "SELECT COALESCE(SUM(monto), 0) as gasto FROM egresos WHERE categoria = ? AND fecha BETWEEN ? AND ?";
        $stmt = $conn->prepare($sqlGasto);
        $stmt->bind_param("sss", $categoria, $fechaInicio, $fechaFin);
        $stmt->execute();
        $gasto = $stmt->get_result()->fetch_assoc()['gasto'] ?? 0;
        $stmt->close();
        
        if ($gasto > 0) {
            echo '<tr><td>' . $descripcion . '</td><td class="currency">' . number_format($gasto, 2) . '</td></tr>';
            $totalGastos += $gasto;
        }
    }
    
    // Otros gastos
    $sqlOtrosGastos = "SELECT COALESCE(SUM(monto), 0) as otros FROM egresos 
                       WHERE categoria NOT IN ('" . implode("','", array_keys($categorias)) . "') 
                       AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlOtrosGastos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $otrosGastos = $stmt->get_result()->fetch_assoc()['otros'] ?? 0;
    $stmt->close();
    
    if ($otrosGastos > 0) {
        echo '<tr><td>Otros Gastos</td><td class="currency">' . number_format($otrosGastos, 2) . '</td></tr>';
        $totalGastos += $otrosGastos;
    }
    
    echo '<tr class="total"><td>TOTAL GASTOS</td><td class="currency">' . number_format($totalGastos, 2) . '</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // RESULTADO
    $utilidadNeta = $ventasLotes - $totalGastos;
    $colorResultado = $utilidadNeta >= 0 ? 'color: green;' : 'color: red;';
    
    echo '<tr class="total" style="font-size: 14px; ' . $colorResultado . '"><td>';
    echo $utilidadNeta >= 0 ? 'UTILIDAD NETA' : 'PÉRDIDA NETA';
    echo '</td><td class="currency">' . number_format($utilidadNeta, 2) . '</td></tr>';
    
    // Ratios financieros
    echo '<tr><td colspan="2"></td></tr>';
    echo '<tr class="subheader"><td colspan="2">INDICADORES FINANCIEROS</td></tr>';
    
    $margenUtilidad = $ventasLotes > 0 ? ($utilidadNeta / $ventasLotes) * 100 : 0;
    echo '<tr><td>Margen de Utilidad</td><td class="currency">' . number_format($margenUtilidad, 2) . '%</td></tr>';
    
    echo '</table>';
    echo '</body></html>';
    exit;
}

// Función para generar Excel de Flujo de Efectivo
function generarFlujoEfectivo($conn, $fechaInicio = null, $fechaFin = null) {
    if (!$fechaInicio) {
        $fechaInicio = date('Y-01-01');
    }
    if (!$fechaFin) {
        $fechaFin = date('Y-m-d');
    }
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Flujo_Efectivo_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Flujo de Efectivo</x:Name>';
    echo '<x:WorksheetSource HRef="flujo.xls"/>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '<style>';
    echo '.header { background-color: #FFC000; color: black; font-weight: bold; text-align: center; }';
    echo '.subheader { background-color: #FFE699; font-weight: bold; }';
    echo '.total { background-color: #E7E6E6; font-weight: bold; }';
    echo '.currency { text-align: right; }';
    echo '.positive { color: green; }';
    echo '.negative { color: red; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="2" style="font-size: 16px; padding: 10px;">SELVA CLUB - ESTADO DE FLUJO DE EFECTIVO</td>';
    echo '</tr>';
    echo '<tr class="header">';
    echo '<td colspan="2">Del ' . date('d/m/Y', strtotime($fechaInicio)) . ' al ' . date('d/m/Y', strtotime($fechaFin)) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // FLUJO DE EFECTIVO DE ACTIVIDADES OPERATIVAS
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES OPERATIVAS</td></tr>';
    
    // Cobranzas por ventas
    $sqlCobranzas = "SELECT COALESCE(SUM(monto), 0) as cobranzas FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlCobranzas);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $cobranzas = $stmt->get_result()->fetch_assoc()['cobranzas'] ?? 0;
    $stmt->close();
    
    echo '<tr><td>Cobranzas por Ventas de Lotes</td><td class="currency positive">' . number_format($cobranzas, 2) . '</td></tr>';
    
    // Pagos a proveedores y gastos operativos
    $categoriasOperativas = ['Administrativos', 'Operativos', 'Marketing Digital', 'Marketing Físico', 'Movilidad', 'Planilla'];
    $sqlPagosOperativos = "SELECT COALESCE(SUM(monto), 0) as pagos FROM egresos 
                           WHERE categoria IN ('" . implode("','", $categoriasOperativas) . "') 
                           AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlPagosOperativos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $pagosOperativos = $stmt->get_result()->fetch_assoc()['pagos'] ?? 0;
    $stmt->close();
    
    echo '<tr><td>Pagos Operativos</td><td class="currency negative">(' . number_format($pagosOperativos, 2) . ')</td></tr>';
    
    // Pago de comisiones
    $sqlComisiones = "SELECT COALESCE(SUM(monto), 0) as comisiones FROM egresos WHERE categoria = 'Comisión' AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlComisiones);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $comisiones = $stmt->get_result()->fetch_assoc()['comisiones'] ?? 0;
    $stmt->close();
    
    if ($comisiones > 0) {
        echo '<tr><td>Pago de Comisiones</td><td class="currency negative">(' . number_format($comisiones, 2) . ')</td></tr>';
    }
    
    $flujoOperativo = $cobranzas - $pagosOperativos - $comisiones;
    $colorOperativo = $flujoOperativo >= 0 ? 'positive' : 'negative';
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES OPERATIVAS</td><td class="currency ' . $colorOperativo . '">' . 
         ($flujoOperativo >= 0 ? '' : '(') . number_format(abs($flujoOperativo), 2) . ($flujoOperativo >= 0 ? '' : ')') . '</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // FLUJO DE EFECTIVO DE ACTIVIDADES DE INVERSIÓN
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE INVERSIÓN</td></tr>';
    
    // Compra de terrenos
    $sqlTerrenos = "SELECT COALESCE(SUM(monto), 0) as terrenos FROM egresos WHERE categoria = 'Costo de Terreno' AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlTerrenos);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $compraTerrenos = $stmt->get_result()->fetch_assoc()['terrenos'] ?? 0;
    $stmt->close();
    
    if ($compraTerrenos > 0) {
        echo '<tr><td>Adquisición de Terrenos</td><td class="currency negative">(' . number_format($compraTerrenos, 2) . ')</td></tr>';
    }
    
    $flujoInversion = -$compraTerrenos;
    $colorInversion = $flujoInversion >= 0 ? 'positive' : 'negative';
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE INVERSIÓN</td><td class="currency ' . $colorInversion . '">' . 
         ($flujoInversion >= 0 ? '' : '(') . number_format(abs($flujoInversion), 2) . ($flujoInversion >= 0 ? '' : ')') . '</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // FLUJO DE EFECTIVO DE ACTIVIDADES DE FINANCIAMIENTO
    echo '<tr class="subheader"><td colspan="2">FLUJO DE EFECTIVO DE ACTIVIDADES DE FINANCIAMIENTO</td></tr>';
    echo '<tr><td>Aportes de Capital</td><td class="currency">0.00</td></tr>';
    echo '<tr class="total"><td>EFECTIVO NETO DE ACTIVIDADES DE FINANCIAMIENTO</td><td class="currency">0.00</td></tr>';
    echo '<tr><td colspan="2"></td></tr>';
    
    // AUMENTO/DISMINUCIÓN NETO EN EFECTIVO
    $cambioEfectivo = $flujoOperativo + $flujoInversion;
    $colorCambio = $cambioEfectivo >= 0 ? 'positive' : 'negative';
    echo '<tr class="total" style="font-size: 14px;"><td>AUMENTO (DISMINUCIÓN) NETO EN EFECTIVO</td><td class="currency ' . $colorCambio . '">' . 
         ($cambioEfectivo >= 0 ? '' : '(') . number_format(abs($cambioEfectivo), 2) . ($cambioEfectivo >= 0 ? '' : ')') . '</td></tr>';
    
    // Efectivo al inicio del período (estimado)
    $efectivoInicial = 10000; // Estimación
    echo '<tr><td>Efectivo al Inicio del Período</td><td class="currency">' . number_format($efectivoInicial, 2) . '</td></tr>';
    
    $efectivoFinal = $efectivoInicial + $cambioEfectivo;
    echo '<tr class="total" style="font-size: 14px;"><td>EFECTIVO AL FINAL DEL PERÍODO</td><td class="currency">' . number_format($efectivoFinal, 2) . '</td></tr>';
    
    echo '</table>';
    echo '</body></html>';
    exit;
}
// Función para generar Excel de Cálculo de IGV
function generarCalculoIGV($conn, $fechaInicio = null, $fechaFin = null) {
    if (!$fechaInicio) {
        $fechaInicio = date('Y-01-01');
    }
    if (!$fechaFin) {
        $fechaFin = date('Y-m-d');
    }
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Calculo_IGV_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Cálculo IGV</x:Name>';
    echo '<x:WorksheetSource HRef="igv.xls"/>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '<style>';
    echo '.header { background-color: #4472C4; color: white; font-weight: bold; text-align: center; }';
    echo '.subheader { background-color: #B4C6E7; font-weight: bold; }';
    echo '.total { background-color: #FFD966; font-weight: bold; }';
    echo '.pagar { background-color: #FF6B6B; color: white; font-weight: bold; }';
    echo '.favor { background-color: #51CF66; color: white; font-weight: bold; }';
    echo '.currency { text-align: right; }';
    echo '.detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="3" style="font-size: 16px; padding: 10px;">SELVA CLUB - CÁLCULO DE IGV</td>';
    echo '</tr>';
    echo '<tr class="header">';
    echo '<td colspan="3">Del ' . date('d/m/Y', strtotime($fechaInicio)) . ' al ' . date('d/m/Y', strtotime($fechaFin)) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // 1. IGV VENTAS
    $sqlVentasIGV = "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlVentasIGV);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $totalVentasIGV = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();
    
    $baseImponibleVentas = $totalVentasIGV / 1.18;
    $igvVentas = $totalVentasIGV - $baseImponibleVentas;
    
    // 2. IGV COMPRAS
    $sqlComprasIGV = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos 
                      WHERE categoria IN ('Costo de Terreno', 'Administrativos', 'Operativos', 'Marketing Digital', 'Marketing Físico', 'Movilidad') 
                      AND fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlComprasIGV);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $totalComprasIGV = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();
    
    $baseImponibleCompras = $totalComprasIGV / 1.18;
    $igvCompras = $totalComprasIGV - $baseImponibleCompras;
    
    // 3. IGV DETERMINADO
    $igvDeterminado = $igvVentas - $igvCompras;
    
    // 4. CRÉDITO FISCAL
    $creditoFiscal = $igvCompras;
    
    // 5. AGENTES DE RETENCIÓN
    $agentesRetencion = $totalVentasIGV * 0.03;
    
    // 6. AGENTES DE PERCEPCIÓN
    $agentesPercepcion = $totalComprasIGV * 0.02;
    
    // 7. SALDOS A FAVOR
    $sqlSaldoAnterior = "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso < ?";
    $stmt = $conn->prepare($sqlSaldoAnterior);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $ingresosAnteriores = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();
    
    $sqlEgresosAnterior = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha < ?";
    $stmt = $conn->prepare($sqlEgresosAnterior);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $egresosAnteriores = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();
    
    $igvAnterioresVentas = ($ingresosAnteriores / 1.18) * 0.18;
    $igvAnterioresCompras = ($egresosAnteriores / 1.18) * 0.18;
    $saldoFavor = max(0, $igvAnterioresCompras - $igvAnterioresVentas);
    
    // IGV A PAGAR
    $igvPagar = $igvDeterminado - $saldoFavor - $agentesRetencion + $agentesPercepcion;
    
    // Tabla de cálculo
    echo '<tr class="subheader">';
    echo '<td width="50%">CONCEPTO</td>';
    echo '<td width="25%" class="currency">BASE IMPONIBLE</td>';
    echo '<td width="25%" class="currency">IGV (18%)</td>';
    echo '</tr>';
    
    // IGV VENTAS
    echo '<tr class="subheader" style="background-color: #E8F5E9;">';
    echo '<td><strong>IGV VENTAS - Registro de Ventas</strong></td>';
    echo '<td class="currency">S/ ' . number_format($baseImponibleVentas, 2) . '</td>';
    echo '<td class="currency" style="color: green;"><strong>S/ ' . number_format($igvVentas, 2) . '</strong></td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td style="padding-left: 20px;">Total ventas con IGV incluido</td>';
    echo '<td class="currency">S/ ' . number_format($totalVentasIGV, 2) . '</td>';
    echo '<td></td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // IGV COMPRAS
    echo '<tr class="subheader" style="background-color: #FFEBEE;">';
    echo '<td><strong>IGV COMPRAS - Registro de Compras</strong></td>';
    echo '<td class="currency">S/ ' . number_format($baseImponibleCompras, 2) . '</td>';
    echo '<td class="currency" style="color: red;"><strong>S/ ' . number_format($igvCompras, 2) . '</strong></td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td style="padding-left: 20px;">Total compras con IGV incluido</td>';
    echo '<td class="currency">S/ ' . number_format($totalComprasIGV, 2) . '</td>';
    echo '<td></td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // IGV DETERMINADO
    echo '<tr class="total">';
    echo '<td><strong>IGV DETERMINADO</strong></td>';
    echo '<td class="currency">(IGV Ventas - IGV Compras)</td>';
    echo '<td class="currency"><strong>S/ ' . number_format($igvDeterminado, 2) . '</strong></td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // CRÉDITO FISCAL
    echo '<tr>';
    echo '<td><strong>Crédito Fiscal</strong></td>';
    echo '<td class="currency">(Igual a IGV Compras)</td>';
    echo '<td class="currency">S/ ' . number_format($creditoFiscal, 2) . '</td>';
    echo '</tr>';
    
    // BASE IMPONIBLE
    echo '<tr style="background-color: #E3F2FD;">';
    echo '<td><strong>BASE IMPONIBLE</strong></td>';
    echo '<td class="currency"><strong>S/ ' . number_format($baseImponibleVentas, 2) . '</strong></td>';
    echo '<td class="currency">-</td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // AGENTES DE RETENCIÓN
    echo '<tr>';
    echo '<td><strong>Agentes de Retención</strong></td>';
    echo '<td class="currency">(3% sobre ventas)</td>';
    echo '<td class="currency">S/ ' . number_format($agentesRetencion, 2) . '</td>';
    echo '</tr>';
    
    // AGENTES DE PERCEPCIÓN
    echo '<tr>';
    echo '<td><strong>Agentes de Percepción</strong></td>';
    echo '<td class="currency">(2% sobre compras)</td>';
    echo '<td class="currency">S/ ' . number_format($agentesPercepcion, 2) . '</td>';
    echo '</tr>';
    
    // SALDOS A FAVOR
    echo '<tr>';
    echo '<td><strong>Saldos a Favor (períodos anteriores)</strong></td>';
    echo '<td class="currency">Acumulado anterior</td>';
    echo '<td class="currency">S/ ' . number_format($saldoFavor, 2) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="3"></td></tr>';
    
    // TOTAL A PAGAR O SALDO A FAVOR
    if ($igvPagar > 0) {
        echo '<tr class="pagar">';
        echo '<td colspan="2"><strong>IGV A PAGAR</strong></td>';
        echo '<td class="currency"><strong>S/ ' . number_format($igvPagar, 2) . '</strong></td>';
        echo '</tr>';
        echo '<tr class="pagar">';
        echo '<td colspan="3" style="text-align: center;">DEUDA TRIBUTARIA - Debe declarar y pagar este monto</td>';
        echo '</tr>';
    } else {
        echo '<tr class="favor">';
        echo '<td colspan="2"><strong>SALDO A FAVOR</strong></td>';
        echo '<td class="currency"><strong>S/ ' . number_format(abs($igvPagar), 2) . '</strong></td>';
        echo '</tr>';
        echo '<tr class="favor">';
        echo '<td colspan="3" style="text-align: center;">CRÉDITO FISCAL - Puede usar este saldo en futuros períodos</td>';
        echo '</tr>';
    }
    
    echo '<tr><td colspan="3"></td></tr>';
    
    // RESUMEN DE CÁLCULO
    echo '<tr class="subheader">';
    echo '<td colspan="3">RESUMEN DEL CÁLCULO</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>IGV Ventas (IGV cobrado a clientes)</td>';
    echo '<td></td>';
    echo '<td class="currency">S/ ' . number_format($igvVentas, 2) . '</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>Menos: IGV Compras (IGV pagado a proveedores)</td>';
    echo '<td></td>';
    echo '<td class="currency">(S/ ' . number_format($igvCompras, 2) . ')</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>Menos: Saldo a Favor período anterior</td>';
    echo '<td></td>';
    echo '<td class="currency">(S/ ' . number_format($saldoFavor, 2) . ')</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>Menos: Retenciones</td>';
    echo '<td></td>';
    echo '<td class="currency">(S/ ' . number_format($agentesRetencion, 2) . ')</td>';
    echo '</tr>';
    echo '<tr>';
    echo '<td>Más: Percepciones</td>';
    echo '<td></td>';
    echo '<td class="currency">S/ ' . number_format($agentesPercepcion, 2) . '</td>';
    echo '</tr>';
    echo '<tr class="total">';
    echo '<td><strong>RESULTADO FINAL</strong></td>';
    echo '<td></td>';
    echo '<td class="currency"><strong>S/ ' . number_format($igvPagar, 2) . '</strong></td>';
    echo '</tr>';
    
    echo '<tr><td colspan="3"></td></tr>';
    
    // NOTAS
    echo '<tr class="subheader">';
    echo '<td colspan="3">NOTAS IMPORTANTES</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">1. El IGV en Perú es del 18%</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">2. Base Imponible = Monto Total / 1.18</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">3. IGV = Monto Total - Base Imponible</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">4. Los agentes de retención y percepción son estimados (3% y 2% respectivamente)</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">5. Este reporte es referencial. Consulte con su contador antes de presentar declaraciones</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="3">6. Fecha de generación: ' . date('d/m/Y H:i:s') . '</td>';
    echo '</tr>';
    
    echo '</table>';
    echo '</body></html>';
    exit;
}
// Función para generar Excel del Estado de Patrimonio
function generarEstadoPatrimonio($conn, $fechaInicio = null, $fechaFin = null) {
    if (!$fechaInicio) {
        $fechaInicio = date('Y-01-01');
    }
    if (!$fechaFin) {
        $fechaFin = date('Y-m-d');
    }
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="Estado_Patrimonio_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Estado de Patrimonio</x:Name>';
    echo '<x:WorksheetSource HRef="patrimonio.xls"/>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '<style>';
    echo '.header { background-color: #9F2B68; color: white; font-weight: bold; text-align: center; }';
    echo '.subheader { background-color: #D6A3BC; font-weight: bold; }';
    echo '.total { background-color: #E7E6E6; font-weight: bold; }';
    echo '.currency { text-align: right; }';
    echo '.detail { background-color: #F8F9FA; font-style: italic; font-size: 11px; }';
    echo '.calculation { background-color: #E8F5E8; font-size: 10px; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    
    // Encabezado
    echo '<tr class="header">';
    echo '<td colspan="5" style="font-size: 16px; padding: 10px;">SELVA CLUB - ESTADO DE CAMBIOS EN EL PATRIMONIO</td>';
    echo '</tr>';
    echo '<tr class="header">';
    echo '<td colspan="5">Del ' . date('d/m/Y', strtotime($fechaInicio)) . ' al ' . date('d/m/Y', strtotime($fechaFin)) . '</td>';
    echo '</tr>';
    echo '<tr><td colspan="5"></td></tr>';
    
    // Cabeceras de columnas
    echo '<tr class="subheader">';
    echo '<td>Conceptos</td>';
    echo '<td class="currency">Capital Social</td>';
    echo '<td class="currency">Utilidades Retenidas</td>';
    echo '<td class="currency">Utilidad del Ejercicio</td>';
    echo '<td class="currency">Total Patrimonio</td>';
    echo '</tr>';
    
    // Calcular valores necesarios
    $capitalSocial = 50000; // Capital social inicial estimado
    
    // Utilidad del ejercicio actual
    $sqlIngresosEjercicio = "SELECT COALESCE(SUM(monto), 0) as ingresos FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlIngresosEjercicio);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $ingresosEjercicio = $stmt->get_result()->fetch_assoc()['ingresos'] ?? 0;
    $stmt->close();
    
    $sqlEgresosEjercicio = "SELECT COALESCE(SUM(monto), 0) as egresos FROM egresos WHERE fecha BETWEEN ? AND ?";
    $stmt = $conn->prepare($sqlEgresosEjercicio);
    $stmt->bind_param("ss", $fechaInicio, $fechaFin);
    $stmt->execute();
    $egresosEjercicio = $stmt->get_result()->fetch_assoc()['egresos'] ?? 0;
    $stmt->close();
    
    $utilidadEjercicio = $ingresosEjercicio - $egresosEjercicio;
    
    // Utilidades retenidas (ejercicios anteriores)
    $sqlIngresosAnteriores = "SELECT COALESCE(SUM(monto), 0) as ingresos FROM ingresos WHERE fecha_ingreso < ?";
    $stmt = $conn->prepare($sqlIngresosAnteriores);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $ingresosAnteriores = $stmt->get_result()->fetch_assoc()['ingresos'] ?? 0;
    $stmt->close();
    
    $sqlEgresosAnteriores = "SELECT COALESCE(SUM(monto), 0) as egresos FROM egresos WHERE fecha < ?";
    $stmt = $conn->prepare($sqlEgresosAnteriores);
    $stmt->bind_param("s", $fechaInicio);
    $stmt->execute();
    $egresosAnteriores = $stmt->get_result()->fetch_assoc()['egresos'] ?? 0;
    $stmt->close();
    
    $utilidadesRetenidas = $ingresosAnteriores - $egresosAnteriores;
    
    // Saldo inicial del período
    $patrimonioInicial = $capitalSocial + $utilidadesRetenidas;
    echo '<tr>';
    echo '<td>SALDO AL ' . strtoupper(date('d/m/Y', strtotime($fechaInicio))) . '</td>';
    echo '<td class="currency">' . number_format($capitalSocial, 2) . '</td>';
    echo '<td class="currency">' . number_format($utilidadesRetenidas, 2) . '</td>';
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' . number_format($patrimonioInicial, 2) . '</td>';
    echo '</tr>';
    
    echo '<tr class="detail">';
    echo '<td colspan="5">• Patrimonio acumulado hasta el inicio del período de análisis</td>';
    echo '</tr>';
    echo '<tr><td colspan="5"></td></tr>';
    
    // Movimientos del período
    echo '<tr class="subheader">';
    echo '<td colspan="5">MOVIMIENTOS DEL PERÍODO</td>';
    echo '</tr>';
    
    // Aportes de capital (si los hubiera)
    $aportesCapital = 0; // Asumimos que no hay aportes adicionales en el período
    if ($aportesCapital > 0) {
        echo '<tr>';
        echo '<td>Aportes de Capital</td>';
        echo '<td class="currency">' . number_format($aportesCapital, 2) . '</td>';
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">' . number_format($aportesCapital, 2) . '</td>';
        echo '</tr>';
    }
    
    // Utilidad del ejercicio
    $colorUtilidad = $utilidadEjercicio >= 0 ? 'color: green;' : 'color: red;';
    echo '<tr style="' . $colorUtilidad . '">';
    echo '<td>' . ($utilidadEjercicio >= 0 ? 'Utilidad del Ejercicio' : 'Pérdida del Ejercicio') . '</td>';
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">0.00</td>';
    echo '<td class="currency">' . number_format($utilidadEjercicio, 2) . '</td>';
    echo '<td class="currency">' . number_format($utilidadEjercicio, 2) . '</td>';
    echo '</tr>';
    
    echo '<tr class="detail">';
    echo '<td colspan="5">• Resultado obtenido durante el período: Ingresos S/ ' . number_format($ingresosEjercicio, 2) . ' - Egresos S/ ' . number_format($egresosEjercicio, 2) . '</td>';
    echo '</tr>';
    
    // Distribución de utilidades (si las hubiera)
    $distribucionUtilidades = 0; // Asumimos que no se distribuyeron utilidades
    if ($distribucionUtilidades > 0) {
        echo '<tr style="color: red;">';
        echo '<td>Distribución de Utilidades</td>';
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">(' . number_format($distribucionUtilidades, 2) . ')</td>';
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">(' . number_format($distribucionUtilidades, 2) . ')</td>';
        echo '</tr>';
    }
    
    // Reserva legal (si aplica)
    $reservaLegal = $utilidadEjercicio > 0 ? $utilidadEjercicio * 0.05 : 0; // 5% de la utilidad
    if ($reservaLegal > 0) {
        echo '<tr>';
        echo '<td>Transferencia a Reserva Legal</td>';
        echo '<td class="currency">0.00</td>';
        echo '<td class="currency">' . number_format($reservaLegal, 2) . '</td>';
        echo '<td class="currency">(' . number_format($reservaLegal, 2) . ')</td>';
        echo '<td class="currency">0.00</td>';
        echo '</tr>';
        echo '<tr class="detail">';
        echo '<td colspan="5">• Reserva legal obligatoria: 5% de la utilidad del ejercicio</td>';
        echo '</tr>';
    }
    
    echo '<tr><td colspan="5"></td></tr>';
    
    // Saldo final del período
    $capitalFinal = $capitalSocial + $aportesCapital;
    $utilidadesRetenidasFinal = $utilidadesRetenidas + $reservaLegal - $distribucionUtilidades;
    $utilidadEjercicioFinal = $utilidadEjercicio - $reservaLegal;
    $patrimonioFinal = $capitalFinal + $utilidadesRetenidasFinal + $utilidadEjercicioFinal;
    
    echo '<tr class="total" style="font-size: 14px;">';
    echo '<td>SALDO AL ' . strtoupper(date('d/m/Y', strtotime($fechaFin))) . '</td>';
    echo '<td class="currency">' . number_format($capitalFinal, 2) . '</td>';
    echo '<td class="currency">' . number_format($utilidadesRetenidasFinal, 2) . '</td>';
    echo '<td class="currency">' . number_format($utilidadEjercicioFinal, 2) . '</td>';
    echo '<td class="currency">' . number_format($patrimonioFinal, 2) . '</td>';
    echo '</tr>';
    
    echo '<tr class="calculation">';
    echo '<td colspan="5">Patrimonio Total: S/ ' . number_format($patrimonioFinal, 2) . ' (Capital: ' . number_format($capitalFinal, 2) . ' + Utilidades Retenidas: ' . number_format($utilidadesRetenidasFinal, 2) . ' + Utilidad Ejercicio: ' . number_format($utilidadEjercicioFinal, 2) . ')</td>';
    echo '</tr>';
    
    echo '<tr><td colspan="5"></td></tr>';
    
    // Análisis de variación
    echo '<tr class="subheader">';
    echo '<td colspan="5">ANÁLISIS DE VARIACIÓN PATRIMONIAL</td>';
    echo '</tr>';
    
    $variacionPatrimonio = $patrimonioFinal - $patrimonioInicial;
    $porcentajeVariacion = $patrimonioInicial > 0 ? ($variacionPatrimonio / $patrimonioInicial) * 100 : 0;
    
    echo '<tr>';
    echo '<td>Patrimonio Inicial</td>';
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' . number_format($patrimonioInicial, 2) . '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td>Patrimonio Final</td>';
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' . number_format($patrimonioFinal, 2) . '</td>';
    echo '</tr>';
    
    $colorVariacion = $variacionPatrimonio >= 0 ? 'color: green;' : 'color: red;';
    echo '<tr style="' . $colorVariacion . '">';
    echo '<td>' . ($variacionPatrimonio >= 0 ? 'Incremento Patrimonial' : 'Disminución Patrimonial') . '</td>';
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' . number_format($variacionPatrimonio, 2) . '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td>Porcentaje de Variación</td>';
    echo '<td colspan="3"></td>';
    echo '<td class="currency">' . number_format($porcentajeVariacion, 2) . '%</td>';
    echo '</tr>';
    
    echo '<tr><td colspan="5"></td></tr>';
    
    // Composición porcentual del patrimonio
    echo '<tr class="subheader">';
    echo '<td colspan="5">COMPOSICIÓN PORCENTUAL DEL PATRIMONIO</td>';
    echo '</tr>';
    
    if ($patrimonioFinal > 0) {
        $pctCapital = ($capitalFinal / $patrimonioFinal) * 100;
        $pctUtilRetenidas = ($utilidadesRetenidasFinal / $patrimonioFinal) * 100;
        $pctUtilEjercicio = ($utilidadEjercicioFinal / $patrimonioFinal) * 100;
        
        echo '<tr>';
        echo '<td>Capital Social</td>';
        echo '<td colspan="3">' . number_format($pctCapital, 1) . '%</td>';
        echo '<td class="currency">' . number_format($capitalFinal, 2) . '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<td>Utilidades Retenidas</td>';
        echo '<td colspan="3">' . number_format($pctUtilRetenidas, 1) . '%</td>';
        echo '<td class="currency">' . number_format($utilidadesRetenidasFinal, 2) . '</td>';
        echo '</tr>';
        
        echo '<tr>';
        echo '<td>Utilidad del Ejercicio</td>';
        echo '<td colspan="3">' . number_format($pctUtilEjercicio, 1) . '%</td>';
        echo '<td class="currency">' . number_format($utilidadEjercicioFinal, 2) . '</td>';
        echo '</tr>';
    }
    
    echo '<tr><td colspan="5"></td></tr>';
    
    // Indicadores patrimoniales
    echo '<tr class="subheader">';
    echo '<td colspan="5">INDICADORES PATRIMONIALES</td>';
    echo '</tr>';
    
    // ROE - Retorno sobre patrimonio
    $roe = $patrimonioInicial > 0 ? ($utilidadEjercicio / $patrimonioInicial) * 100 : 0;
    echo '<tr>';
    echo '<td>ROE - Rentabilidad Patrimonial</td>';
    echo '<td colspan="3">' . number_format($roe, 2) . '%</td>';
    echo '<td class="detail">Utilidad / Patrimonio Inicial</td>';
    echo '</tr>';
    
    // Grado de capitalización
    $gradoCapitalizacion = $patrimonioFinal > 0 ? ($capitalSocial / $patrimonioFinal) * 100 : 0;
    echo '<tr>';
    echo '<td>Grado de Capitalización</td>';
    echo '<td colspan="3">' . number_format($gradoCapitalizacion, 2) . '%</td>';
    echo '<td class="detail">Capital / Patrimonio Total</td>';
    echo '</tr>';
    
    // Autofinanciación
    $autofinanciacion = $patrimonioFinal > 0 ? (($utilidadesRetenidasFinal + $utilidadEjercicioFinal) / $patrimonioFinal) * 100 : 0;
    echo '<tr>';
    echo '<td>Grado de Autofinanciación</td>';
    echo '<td colspan="3">' . number_format($autofinanciacion, 2) . '%</td>';
    echo '<td class="detail">Utilidades / Patrimonio Total</td>';
    echo '</tr>';
    
    echo '<tr><td colspan="5"></td></tr>';
    
    // Notas explicativas
    echo '<tr class="subheader">';
    echo '<td colspan="5">NOTAS EXPLICATIVAS</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="5">1. El Capital Social inicial es un valor estimado de S/ 50,000</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="5">2. Las Utilidades Retenidas incluyen resultados acumulados de ejercicios anteriores</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="5">3. La Reserva Legal se calcula como el 5% de la utilidad del ejercicio</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="5">4. El ROE mide la rentabilidad obtenida sobre el patrimonio invertido</td>';
    echo '</tr>';
    echo '<tr class="detail">';
    echo '<td colspan="5">5. Los porcentajes de composición suman 100% del patrimonio total</td>';
    echo '</tr>';
    
    echo '</table>';
    echo '</body></html>';
    exit;
}

// Procesar solicitudes de descarga
if (isset($_GET['generar'])) {
    $tipo = $_GET['generar'];
    $fechaInicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
    $fechaFin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;
    
    switch ($tipo) {
        case 'balance':
            generarBalanceGeneral($conn, $fechaFin);
            break;
        case 'resultados':
            generarEstadoResultados($conn, $fechaInicio, $fechaFin);
            break;
        case 'flujo':
            generarFlujoEfectivo($conn, $fechaInicio, $fechaFin);
            break;
        case 'patrimonio':
            generarEstadoPatrimonio($conn, $fechaInicio, $fechaFin);
            break;
            case 'igv':
            generarCalculoIGV($conn, $fechaInicio, $fechaFin);
            break;
        default:
            header('Location: finanzas.php');
            exit;
    }
}

// Obtener datos para mostrar en pantalla
$fechaActual = date('Y-m-d');
$inicioAño = date('Y-01-01');

// Calcular totales rápidos
$sqlTotalIngresos = "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
$stmt = $conn->prepare($sqlTotalIngresos);
$stmt->bind_param("ss", $inicioAño, $fechaActual);
$stmt->execute();
$totalIngresos = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

$sqlTotalEgresos = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha BETWEEN ? AND ?";
$stmt = $conn->prepare($sqlTotalEgresos);
$stmt->bind_param("ss", $inicioAño, $fechaActual);
$stmt->execute();
$totalEgresos = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
$stmt->close();

$utilidadAño = $totalIngresos - $totalEgresos;

// Calcular patrimonio total estimado
$capitalSocial = 50000;
$patrimonioTotal = $capitalSocial + $utilidadAño;

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estados Financieros - SELVA CLUB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color-primario: #2563eb;
            --color-secundario: #6366f1;
            --color-acento: #8b5cf6;
            --color-hover: rgba(37, 99, 235, 0.08);
            --color-texto: #334155;
            --color-texto-claro: #64748b;
            --color-fondo: #ffffff;
            --color-borde: #e2e8f0;
            --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
            --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
            --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --radio: 12px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8fafc;
            color: var(--color-texto);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
            padding: 2rem;
            border-radius: var(--radio);
            margin-bottom: 2rem;
            box-shadow: var(--sombra-suave);
        }
        
        .financial-card {
            background: white;
            border-radius: var(--radio);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--sombra-suave);
            border: 1px solid var(--color-borde);
            transition: var(--transicion);
        }
        
        .financial-card:hover {
            box-shadow: var(--sombra-media);
            transform: translateY(-2px);
        }
        
        .download-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: var(--radio);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transicion);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            min-width: 200px;
            justify-content: center;
        }
        
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
            color: white;
            text-decoration: none;
        }
        
        .download-btn.balance {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }
        
        .download-btn.balance:hover {
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }
        
        .download-btn.flujo {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
        }
        
        .download-btn.flujo:hover {
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
        }
        
        .download-btn.patrimonio {
            background: linear-gradient(135deg, #9f2b68, #7c1d51);
            box-shadow: 0 4px 15px rgba(159, 43, 104, 0.3);
        }
        
        .download-btn.patrimonio:hover {
            box-shadow: 0 6px 20px rgba(159, 43, 104, 0.4);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radio);
            box-shadow: var(--sombra-suave);
            text-align: center;
            border-left: 4px solid;
        }
        
        .stat-card.ingresos {
            border-left-color: #10b981;
        }
        
        .stat-card.egresos {
            border-left-color: #ef4444;
        }
        
        .stat-card.utilidad {
            border-left-color: var(--color-primario);
        }
        
        .stat-card.patrimonio {
            border-left-color: #9f2b68;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--color-texto-claro);
            font-size: 0.9rem;
        }
        
        .date-range-form {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: var(--radio);
            margin-bottom: 1rem;
        }
        
        .form-control {
            border: 2px solid var(--color-borde);
            border-radius: 8px;
            padding: 0.75rem;
            transition: var(--transicion);
        }
        
        .form-control:focus {
            border-color: var(--color-primario);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .navbar-custom {
            background: white;
            box-shadow: var(--sombra-suave);
            padding: 1rem 0;
            margin-bottom: 2rem;
        }
        
        .financial-description {
            background: #f0f9ff;
            border-left: 4px solid var(--color-primario);
            padding: 1rem;
            border-radius: 0 var(--radio) var(--radio) 0;
            margin-bottom: 1rem;
        }
        
        .estados-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .estados-grid {
                grid-template-columns: 1fr;
            }
            
            .download-btn {
                width: 100%;
                justify-content: center;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar-custom">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <img src="LOGO-LEON.png" alt="Logo" height="40" class="me-3">
                <h5 class="mb-0">Sistema Financiero</h5>
            </div>
            <a href="selvaegresos.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left"></i> Volver a Egresos
            </a>
        </div>
    </nav>

    <div class="container">
        <!-- Header -->
        <div class="header-section text-center">
            <h1><i class="fas fa-chart-line"></i> Estados Financieros Completos</h1>
            <p class="mb-0">Reportes financieros profesionales en formato Excel</p>
            <small>Fecha de generación: <?php echo date('d/m/Y H:i'); ?></small>
        </div>

        <!-- Estadísticas Rápidas -->
        <div class="stats-grid">
            <div class="stat-card ingresos">
                <div class="stat-value" style="color: #10b981;">
                    S/. <?php echo number_format($totalIngresos, 2); ?>
                </div>
                <div class="stat-label">Total Ingresos <?php echo date('Y'); ?></div>
            </div>
            <div class="stat-card egresos">
                <div class="stat-value" style="color: #ef4444;">
                    S/. <?php echo number_format($totalEgresos, 2); ?>
                </div>
                <div class="stat-label">Total Egresos <?php echo date('Y'); ?></div>
            </div>
            <div class="stat-card utilidad">
                <div class="stat-value" style="color: <?php echo $utilidadAño >= 0 ? '#10b981' : '#ef4444'; ?>;">
                    S/. <?php echo number_format($utilidadAño, 2); ?>
                </div>
                <div class="stat-label"><?php echo $utilidadAño >= 0 ? 'Utilidad' : 'Pérdida'; ?> del Año</div>
            </div>
            <div class="stat-card patrimonio">
                <div class="stat-value" style="color: #9f2b68;">
                    S/. <?php echo number_format($patrimonioTotal, 2); ?>
                </div>
                <div class="stat-label">Patrimonio Estimado</div>
            </div>
        </div>

        <!-- Configuración de Fechas -->
        <div class="financial-card">
            <h4><i class="fas fa-calendar-alt"></i> Configurar Período de Análisis</h4>
            <div class="financial-description">
                <small><strong>Nota:</strong> Los estados financieros se generarán según el período seleccionado. 
                Para el Balance General solo se considera la fecha final como corte.</small>
            </div>
            
            <form id="dateRangeForm" class="date-range-form">
                <div class="row">
                    <div class="col-md-4">
                        <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" id="fecha_inicio" value="<?php echo $inicioAño; ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="fecha_fin" class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" id="fecha_fin" value="<?php echo $fechaActual; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" class="btn btn-outline-secondary w-100" onclick="setCurrentMonth()">
                            <i class="fas fa-calendar"></i> Mes Actual
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Estados Financieros -->
        <div class="estados-grid">
            <!-- Balance General -->
            <div class="financial-card h-100">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-balance-scale fa-3x text-primary"></i>
                    </div>
                    <h4>Balance General</h4>
                    <p class="text-muted">Estado de situación financiera que muestra activos, pasivos y patrimonio en una fecha específica.</p>
                    
                    <div class="financial-description text-start">
                        <strong>Incluye:</strong>
                        <ul class="small mt-2 mb-0">
                            <li>Activos corrientes y no corrientes</li>
                            <li>Pasivos y obligaciones</li>
                            <li>Patrimonio neto</li>
                            <li>Análisis de liquidez</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <a href="#" onclick="downloadBalance()" class="download-btn balance">
                            <i class="fas fa-download"></i>
                            Descargar Balance
                        </a>
                    </div>
                </div>
            </div>

            <!-- Estado de Resultados -->
            <div class="financial-card h-100">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-chart-line fa-3x text-success"></i>
                    </div>
                    <h4>Estado de Resultados</h4>
                    <p class="text-muted">Reporte de ingresos, gastos y utilidades durante un período específico.</p>
                    
                    <div class="financial-description text-start">
                        <strong>Incluye:</strong>
                        <ul class="small mt-2 mb-0">
                            <li>Ingresos por ventas</li>
                            <li>Gastos operativos por categoría</li>
                            <li>Utilidad o pérdida neta</li>
                            <li>Indicadores de rentabilidad</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <a href="#" onclick="downloadResultados()" class="download-btn">
                            <i class="fas fa-download"></i>
                            Descargar Estado
                        </a>
                    </div>
                </div>
            </div>

            <!-- Flujo de Efectivo -->
            <div class="financial-card h-100">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-water fa-3x text-warning"></i>
                    </div>
                    <h4>Flujo de Efectivo</h4>
                    <p class="text-muted">Movimiento de efectivo clasificado por actividades operativas, de inversión y financiamiento.</p>
                    
                    <div class="financial-description text-start">
                        <strong>Incluye:</strong>
                        <ul class="small mt-2 mb-0">
                            <li>Flujo operativo</li>
                            <li>Flujo de inversiones</li>
                            <li>Flujo de financiamiento</li>
                            <li>Efectivo neto generado</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <a href="#" onclick="downloadFlujo()" class="download-btn flujo">
                            <i class="fas fa-download"></i>
                            Descargar Flujo
                        </a>
                    </div>
                </div>
            </div>

            <!-- Estado de Patrimonio -->
            <div class="financial-card h-100">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-university fa-3x" style="color: #9f2b68;"></i>
                    </div>
                    <h4>Estado de Patrimonio</h4>
                    <p class="text-muted">Evolución y composición del patrimonio neto de la empresa durante el período.</p>
                    
                    <div class="financial-description text-start">
                        <strong>Incluye:</strong>
                        <ul class="small mt-2 mb-0">
                            <li>Capital social y aportes</li>
                            <li>Utilidades retenidas</li>
                            <li>Resultado del ejercicio</li>
                            <li>Variación patrimonial</li>
                            <li>Indicadores patrimoniales</li>
                        </ul>
                    </div>
                    
                    <div class="mt-3">
                        <a href="#" onclick="downloadPatrimonio()" class="download-btn patrimonio">
                            <i class="fas fa-download"></i>
                            Descargar Patrimonio
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información Adicional -->
        <div class="financial-card">
            <h4><i class="fas fa-info-circle"></i> Información Importante</h4>
            <div class="row">
                <div class="col-md-6">
                    <h6>Sobre los Reportes:</h6>
                    <ul class="small">
                        <li>Los archivos se generan en formato Excel (.xls)</li>
                        <li>Incluyen formato profesional con colores y estilos</li>
                        <li>Los datos se extraen en tiempo real de la base de datos</li>
                        <li>Compatible con Microsoft Excel y LibreOffice Calc</li>
                        <li><strong>NUEVO:</strong> Estado de Patrimonio con análisis completo</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Consideraciones Técnicas:</h6>
                    <ul class="small">
                        <li>Los valores se muestran en soles peruanos (S/.)</li>
                        <li>Las fechas siguen el formato peruano (dd/mm/yyyy)</li>
                        <li>Los cálculos incluyen estimaciones para cuentas no registradas</li>
                        <li>Los reportes reflejan la situación financiera actual</li>
                        <li>El patrimonio incluye indicadores de rentabilidad (ROE)</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Estados Financieros Explicados -->
        <div class="financial-card">
            <h4><i class="fas fa-graduation-cap"></i> Guía de Estados Financieros</h4>
            <div class="row">
                <div class="col-md-3">
                    <div class="text-center mb-3">
                        <i class="fas fa-balance-scale fa-2x text-primary"></i>
                        <h6 class="mt-2">Balance General</h6>
                    </div>
                    <small>Foto instantánea de la situación financiera en una fecha determinada. Muestra qué tiene la empresa (activos) versus qué debe (pasivos) y cuánto le pertenece a los dueños (patrimonio).</small>
                </div>
                <div class="col-md-3">
                    <div class="text-center mb-3">
                        <i class="fas fa-chart-line fa-2x text-success"></i>
                        <h6 class="mt-2">Estado de Resultados</h6>
                    </div>
                    <small>Película de los ingresos y gastos durante un período. Determina si la empresa ganó o perdió dinero y cuánto fue el resultado del período analizado.</small>
                </div>
                <div class="col-md-3">
                    <div class="text-center mb-3">
                        <i class="fas fa-water fa-2x text-warning"></i>
                        <h6 class="mt-2">Flujo de Efectivo</h6>
                    </div>
                    <small>Seguimiento del efectivo que entra y sale de la empresa. Clasifica los movimientos en operativos, de inversión y financiamiento para analizar la liquidez.</small>
                </div>
                <div class="col-md-3">
                    <div class="text-center mb-3">
                        <i class="fas fa-university fa-2x" style="color: #9f2b68;"></i>
                        <h6 class="mt-2">Estado de Patrimonio</h6>
                    </div>
                    <small>Evolución del patrimonio de los dueños. Muestra cómo cambió el capital, las utilidades retenidas y qué tan rentable fue la inversión de los socios.</small>
                </div>
            </div>
        </div>
<!-- Cálculo de IGV -->
        <div class="financial-card">
            <h4><i class="fas fa-calculator"></i> Cálculo de IGV - Ejercicio Fiscal <?php echo date('Y'); ?></h4>
            <div class="financial-description">
                <small><strong>Cálculo del IGV del <?php echo date('d/m/Y', strtotime($inicioAño)); ?> al <?php echo date('d/m/Y', strtotime($fechaActual)); ?></strong></small>
            </div>
            
            <?php
            // Reconectar a la base de datos
            $conn = new mysqli($servername, $username, $password, $dbname);
            $conn->set_charset("utf8");
            
            // 1. IGV VENTAS
            $sqlVentasIGV = "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso BETWEEN ? AND ?";
            $stmt = $conn->prepare($sqlVentasIGV);
            $stmt->bind_param("ss", $inicioAño, $fechaActual);
            $stmt->execute();
            $totalVentasIGV = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();
            
            $baseImponibleVentas = $totalVentasIGV / 1.18;
            $igvVentas = $totalVentasIGV - $baseImponibleVentas;
            
            // 2. IGV COMPRAS
            $sqlComprasIGV = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos 
                              WHERE categoria IN ('Costo de Terreno', 'Administrativos', 'Operativos', 'Marketing Digital', 'Marketing Físico', 'Movilidad') 
                              AND fecha BETWEEN ? AND ?";
            $stmt = $conn->prepare($sqlComprasIGV);
            $stmt->bind_param("ss", $inicioAño, $fechaActual);
            $stmt->execute();
            $totalComprasIGV = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();
            
            $baseImponibleCompras = $totalComprasIGV / 1.18;
            $igvCompras = $totalComprasIGV - $baseImponibleCompras;
            
            // 3. IGV DETERMINADO
            $igvDeterminado = $igvVentas - $igvCompras;
            
            // 4. CRÉDITO FISCAL (mismo que IGV Compras)
            $creditoFiscal = $igvCompras;
            
            // 5. AGENTES DE RETENCIÓN (estimado 3% de ventas)
            $agentesRetencion = $totalVentasIGV * 0.03;
            
            // 6. AGENTES DE PERCEPCIÓN (estimado 2% de compras)
            $agentesPercepcion = $totalComprasIGV * 0.02;
            
            // 7. SALDOS A FAVOR periodos anteriores
            $sqlSaldoAnterior = "SELECT COALESCE(SUM(monto), 0) as total FROM ingresos WHERE fecha_ingreso < ?";
            $stmt = $conn->prepare($sqlSaldoAnterior);
            $stmt->bind_param("s", $inicioAño);
            $stmt->execute();
            $ingresosAnteriores = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();
            
            $sqlEgresosAnterior = "SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha < ?";
            $stmt = $conn->prepare($sqlEgresosAnterior);
            $stmt->bind_param("s", $inicioAño);
            $stmt->execute();
            $egresosAnteriores = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
            $stmt->close();
            
            $igvAnterioresVentas = ($ingresosAnteriores / 1.18) * 0.18;
            $igvAnterioresCompras = ($egresosAnteriores / 1.18) * 0.18;
            $saldoFavor = max(0, $igvAnterioresCompras - $igvAnterioresVentas);
            
            // IGV A PAGAR (o saldo a favor)
            $igvPagar = $igvDeterminado - $saldoFavor - $agentesRetencion + $agentesPercepcion;
            
            $conn->close();
            ?>
            
            <div class="table-responsive mt-3">
                <table class="table table-bordered">
                    <thead class="table-primary">
                        <tr>
                            <th width="60%">Concepto</th>
                            <th width="20%" class="text-end">Base Imponible</th>
                            <th width="20%" class="text-end">IGV (18%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- IGV VENTAS -->
                        <tr class="table-light">
                            <td><strong>IGV VENTAS - Registro de Ventas</strong></td>
                            <td class="text-end">S/ <?php echo number_format($baseImponibleVentas, 2); ?></td>
                            <td class="text-end text-success"><strong>S/ <?php echo number_format($igvVentas, 2); ?></strong></td>
                        </tr>
                        <tr>
                            <td class="ps-4"><small>Total ventas con IGV incluido</small></td>
                            <td class="text-end"><small>S/ <?php echo number_format($totalVentasIGV, 2); ?></small></td>
                            <td></td>
                        </tr>
                        
                        <!-- IGV COMPRAS -->
                        <tr class="table-light">
                            <td><strong>IGV COMPRAS - Registro de Compras</strong></td>
                            <td class="text-end">S/ <?php echo number_format($baseImponibleCompras, 2); ?></td>
                            <td class="text-end text-danger"><strong>S/ <?php echo number_format($igvCompras, 2); ?></strong></td>
                        </tr>
                        <tr>
                            <td class="ps-4"><small>Total compras con IGV incluido</small></td>
                            <td class="text-end"><small>S/ <?php echo number_format($totalComprasIGV, 2); ?></small></td>
                            <td></td>
                        </tr>
                        
                        <!-- IGV DETERMINADO -->
                        <tr class="table-warning">
                            <td><strong>IGV DETERMINADO</strong></td>
                            <td class="text-end"><small>(IGV Ventas - IGV Compras)</small></td>
                            <td class="text-end"><strong>S/ <?php echo number_format($igvDeterminado, 2); ?></strong></td>
                        </tr>
                        
                        <!-- CRÉDITO FISCAL -->
                        <tr>
                            <td><strong>Crédito Fiscal</strong></td>
                            <td class="text-end"><small>(Igual a IGV Compras)</small></td>
                            <td class="text-end">S/ <?php echo number_format($creditoFiscal, 2); ?></td>
                        </tr>
                        
                        <!-- BASE IMPONIBLE -->
                        <tr class="table-info">
                            <td><strong>BASE IMPONIBLE</strong></td>
                            <td class="text-end"><strong>S/ <?php echo number_format($baseImponibleVentas, 2); ?></strong></td>
                            <td class="text-end">-</td>
                        </tr>
                        
                        <!-- AGENTES DE RETENCIÓN -->
                        <tr>
                            <td><strong>Agentes de Retención</strong></td>
                            <td class="text-end"><small>(3% estimado sobre ventas)</small></td>
                            <td class="text-end text-primary">S/ <?php echo number_format($agentesRetencion, 2); ?></td>
                        </tr>
                        
                        <!-- AGENTES DE PERCEPCIÓN -->
                        <tr>
                            <td><strong>Agentes de Percepción</strong></td>
                            <td class="text-end"><small>(2% estimado sobre compras)</small></td>
                            <td class="text-end text-warning">S/ <?php echo number_format($agentesPercepcion, 2); ?></td>
                        </tr>
                        
                        <!-- SALDOS A FAVOR -->
                        <tr>
                            <td><strong>Saldos a Favor (períodos anteriores)</strong></td>
                            <td class="text-end"><small>Acumulado anterior a <?php echo date('Y'); ?></small></td>
                            <td class="text-end text-info">S/ <?php echo number_format($saldoFavor, 2); ?></td>
                        </tr>
                        
                        <!-- TOTAL A PAGAR -->
                        <tr class="table-success">
                            <td colspan="2"><strong>IGV A PAGAR (o SALDO A FAVOR)</strong></td>
                            <td class="text-end">
                                <strong style="font-size: 1.2em; color: <?php echo $igvPagar > 0 ? '#dc3545' : '#198754'; ?>;">
                                    S/ <?php echo number_format($igvPagar, 2); ?>
                                </strong>
                            </td>
                        </tr>
                        
                        <?php if ($igvPagar > 0): ?>
                        <tr>
                            <td colspan="3" class="text-center bg-danger text-white">
                                <i class="fas fa-exclamation-triangle"></i> 
                                <strong>DEUDA TRIBUTARIA: Debe pagar IGV por S/ <?php echo number_format($igvPagar, 2); ?></strong>
                            </td>
                        </tr>
                        <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center bg-success text-white">
                                <i class="fas fa-check-circle"></i> 
                                <strong>SALDO A FAVOR: Tiene crédito fiscal de S/ <?php echo number_format(abs($igvPagar), 2); ?></strong>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
           <button class="download-btn" onclick="downloadIGV()">
    <i class="fas fa-file-excel"></i>
    Descargar Reporte Excel de IGV
</button>
            
            <div class="financial-description mt-3">
                <small>
                    <strong>Notas:</strong><br>
                    • El IGV en Perú es del 18%<br>
                    • Base Imponible = Monto Total / 1.18<br>
                    • IGV = Monto Total - Base Imponible<br>
                    • Los agentes de retención y percepción son estimados<br>
                    • Consulte con su contador para valores exactos
                </small>
            </div>
        </div>
        <!-- Footer -->
        <div class="text-center mt-4">
            <small class="text-muted">
                Sistema Financiero SELVA CLUB &copy; <?php echo date('Y'); ?> - 
                Generado el <?php echo date('d/m/Y H:i'); ?>
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function downloadBalance() {
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `finanzas.php?generar=balance&fecha_fin=${fechaFin}`;
        }
        
        function downloadResultados() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `finanzas.php?generar=resultados&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }
        
        function downloadFlujo() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `finanzas.php?generar=flujo&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }
        
        function downloadPatrimonio() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;
            window.location.href = `finanzas.php?generar=patrimonio&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        }
        
        function setCurrentMonth() {
            const now = new Date();
            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            
            document.getElementById('fecha_inicio').value = firstDay.toISOString().split('T')[0];
            document.getElementById('fecha_fin').value = lastDay.toISOString().split('T')[0];
        }
        function downloadIGV() {
    const fechaInicio = document.getElementById('fecha_inicio').value;
    const fechaFin = document.getElementById('fecha_fin').value;
    window.location.href = `finanzas.php?generar=igv&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
}
        
        // Validación de fechas
        document.getElementById('fecha_inicio').addEventListener('change', function() {
            const fechaInicio = new Date(this.value);
            const fechaFin = new Date(document.getElementById('fecha_fin').value);
            
            if (fechaInicio > fechaFin) {
                document.getElementById('fecha_fin').value = this.value;
            }
        });
        
        document.getElementById('fecha_fin').addEventListener('change', function() {
            const fechaInicio = new Date(document.getElementById('fecha_inicio').value);
            const fechaFin = new Date(this.value);
            
            if (fechaFin < fechaInicio) {
                document.getElementById('fecha_inicio').value = this.value;
            }
        });
        
        // Efectos visuales
        document.querySelectorAll('.download-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                // Agregar efecto de loading
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
                this.style.pointerEvents = 'none';
                
                // Restaurar después de 2 segundos
                setTimeout(() => {
                    this.innerHTML = originalText;
                    this.style.pointerEvents = 'auto';
                }, 2000);
            });
        });
        
        // Animación de entrada para las tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.financial-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>