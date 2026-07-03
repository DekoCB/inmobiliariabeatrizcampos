<?php
require_once 'configg.php';
$db = getDB();

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$tienda_filtro = $_GET['tienda'] ?? '';

// Debug: Mostrar egresos de hoy específicamente
$stmt_hoy = $db->prepare("SELECT * FROM egresos WHERE fecha_egreso = ? LIMIT 5");
$stmt_hoy->execute([date('Y-m-d')]);
$egresos_hoy = $stmt_hoy->fetchAll(PDO::FETCH_ASSOC);
if (!empty($egresos_hoy)) {
    echo "<!-- DEBUG HOY: Egresos encontrados para hoy (" . date('Y-m-d') . "): " . count($egresos_hoy) . " -->";
    foreach ($egresos_hoy as $eg) {
        echo "<!-- DEBUG HOY: ID=" . $eg['id'] . ", Monto=" . $eg['monto'] . ", Tienda=" . $eg['tienda'] . ", Fecha=" . $eg['fecha_egreso'] . " -->";
    }
}

// Obtener ingresos
$sql_ingresos = "SELECT DATE(fecha_venta) as fecha, SUM(precio_total) as total 
                 FROM ventas 
                 WHERE fecha_venta BETWEEN ? AND ?";
$params = [$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59'];

if ($tienda_filtro) {
    $sql_ingresos .= " AND tienda = ?";
    $params[] = $tienda_filtro;
}

$sql_ingresos .= " GROUP BY DATE(fecha_venta) ORDER BY fecha";

$stmt = $db->prepare($sql_ingresos);
$stmt->execute($params);
$ingresos_diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener egresos
$sql_egresos = "SELECT fecha_egreso as fecha, SUM(monto) as total 
                FROM egresos 
                WHERE fecha_egreso BETWEEN ? AND ?";
$params_egresos = [$fecha_inicio, $fecha_fin];

if ($tienda_filtro) {
    $sql_egresos .= " AND tienda = ?";
    $params_egresos[] = $tienda_filtro;
}

$sql_egresos .= " GROUP BY fecha_egreso ORDER BY fecha";

$stmt = $db->prepare($sql_egresos);
$stmt->execute($params_egresos);
$egresos_diarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales
$total_ingresos = array_sum(array_column($ingresos_diarios, 'total'));
$total_egresos = array_sum(array_column($egresos_diarios, 'total'));
$saldo_neto = $total_ingresos - $total_egresos;

// Crear array combinado por fecha
$flujo = [];
foreach ($ingresos_diarios as $ingreso) {
    $flujo[$ingreso['fecha']]['ingresos'] = $ingreso['total'];
}
foreach ($egresos_diarios as $egreso) {
    $flujo[$egreso['fecha']]['egresos'] = $egreso['total'];
}

// Calcular saldo acumulado
$saldo_acumulado = 0;
foreach ($flujo as $fecha => &$datos) {
    $datos['ingresos'] = $datos['ingresos'] ?? 0;
    $datos['egresos'] = $datos['egresos'] ?? 0;
    $datos['saldo'] = $datos['ingresos'] - $datos['egresos'];
    $saldo_acumulado += $datos['saldo'];
    $datos['saldo_acumulado'] = $saldo_acumulado;
}

// Debug: Verificar datos
if (empty($ingresos_diarios) && empty($egresos_diarios)) {
    echo "<!-- DEBUG: No hay datos de ingresos ni egresos para el período seleccionado -->";
}
if (empty($egresos_diarios)) {
    echo "<!-- DEBUG: No hay egresos registrados en el período " . $fecha_inicio . " a " . $fecha_fin . " -->";
    echo "<!-- DEBUG: Verificando egresos en la base de datos... -->";
    $stmt_debug = $db->query("SELECT COUNT(*) as total, MIN(fecha_egreso) as min_fecha, MAX(fecha_egreso) as max_fecha FROM egresos");
    $debug_info = $stmt_debug->fetch(PDO::FETCH_ASSOC);
    echo "<!-- DEBUG: Total egresos en BD: " . $debug_info['total'] . ", Rango: " . $debug_info['min_fecha'] . " - " . $debug_info['max_fecha'] . " -->";
}
echo "<!-- DEBUG: Filtros - Inicio: " . $fecha_inicio . ", Fin: " . $fecha_fin . ", Tienda: " . ($tienda_filtro ?: 'Todas') . " -->";
echo "<!-- DEBUG: Ingresos encontrados: " . count($ingresos_diarios) . " -->";
echo "<!-- DEBUG: Egresos encontrados: " . count($egresos_diarios) . " -->";
?>

<style>
    :root {
        --primary-dark: #1a1a2e;
        --secondary-dark: #16213e;
        --gold-accent: #c9a961;
        --gold-light: #d4af6a;
        --gold-dark: #b8935c;
        --text-light: #e4e4e4;
        --text-muted: #a0a0a0;
        --bg-light: #f8f9fa;
        --shadow: 0 2px 10px rgba(0,0,0,0.08);
        --shadow-hover: 0 4px 20px rgba(201,169,97,0.15);
    }

    .flujo-caja-section {
        animation: fadeInUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes fadeInUp {
        from { 
            opacity: 0; 
            transform: translateY(20px);
        }
        to { 
            opacity: 1; 
            transform: translateY(0);
        }
    }

    /* Header Elegante */
    .flujo-caja-section .flujo-header {
        display: flex;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid rgba(201,169,97,0.2);
    }

    .flujo-caja-section .flujo-header h2 {
        font-size: 28px;
        font-weight: 600;
        color: var(--primary-dark);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .flujo-caja-section .flujo-header i {
        color: var(--gold-accent);
        font-size: 32px;
    }

    /* Cards Mejoradas */
    .flujo-caja-section .flujo-card {
        border: none;
        border-radius: 16px;
        box-shadow: var(--shadow);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
        background: white;
    }

    .flujo-caja-section .flujo-card:hover {
        box-shadow: var(--shadow-hover);
        transform: translateY(-4px);
    }

    .flujo-caja-section .flujo-card .card-body {
        padding: 25px;
    }

    /* Card de Filtros */
    .flujo-caja-section .filter-card {
        background: linear-gradient(135deg, rgba(201,169,97,0.03), rgba(201,169,97,0.08));
        border: 1px solid rgba(201,169,97,0.2);
    }

    .flujo-caja-section .filter-card .form-label {
        font-weight: 600;
        color: var(--primary-dark);
        font-size: 14px;
        margin-bottom: 8px;
    }

    .flujo-caja-section .filter-card .form-control,
    .flujo-caja-section .filter-card .form-select {
        border-radius: 10px;
        border: 1px solid #e0e0e0;
        padding: 10px 15px;
        transition: all 0.3s ease;
        font-size: 14px;
    }

    .flujo-caja-section .filter-card .form-control:focus,
    .flujo-caja-section .filter-card .form-select:focus {
        border-color: var(--gold-accent);
        box-shadow: 0 0 0 0.2rem rgba(201,169,97,0.15);
    }

    .flujo-caja-section .filter-card .btn-primary {
        background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
        color: var(--primary-dark);
        border: none;
        font-weight: 600;
        padding: 10px 20px;
        transition: all 0.3s ease;
    }

    .flujo-caja-section .filter-card .btn-primary:hover {
        background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(201,169,97,0.3);
    }

    /* Stats Cards */
    .flujo-caja-section .stats-card {
        position: relative;
        overflow: hidden;
    }

    .flujo-caja-section .stats-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        transform: translate(30%, -30%);
    }

    .flujo-caja-section .stats-card .card-body {
        position: relative;
        z-index: 1;
    }

    .flujo-caja-section .stats-card h6 {
        font-size: 13px;
        font-weight: 600;
        letter-spacing: 0.5px;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .flujo-caja-section .stats-card h2 {
        font-size: 32px;
        font-weight: 700;
        margin: 0;
    }

    .flujo-caja-section .stats-card.ingresos {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
    }

    .flujo-caja-section .stats-card.egresos {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
    }

    .flujo-caja-section .stats-card.saldo-positivo {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
    }

    .flujo-caja-section .stats-card.saldo-negativo {
        background: linear-gradient(135deg, #f59e0b, #d97706);
        color: white;
    }

    .flujo-caja-section .stats-card.margen {
        background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
        color: white;
    }

    /* Table Elegante */
    .flujo-caja-section .table-card .card-header {
        background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
        color: var(--text-light);
        padding: 20px 25px;
        border-radius: 16px 16px 0 0;
        border: none;
    }

    .flujo-caja-section .table-card .card-header h5 {
        margin: 0;
        font-size: 18px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .flujo-caja-section .table-responsive {
        border-radius: 0 0 16px 16px;
        overflow: hidden;
    }

    .flujo-caja-section .flujo-table {
        margin: 0;
    }

    .flujo-caja-section .flujo-table thead {
        background: linear-gradient(135deg, rgba(201,169,97,0.1), rgba(201,169,97,0.05));
    }

    .flujo-caja-section .flujo-table thead th {
        font-weight: 600;
        color: var(--primary-dark);
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 16px;
        border: none;
    }

    .flujo-caja-section .flujo-table tbody td {
        padding: 16px;
        vertical-align: middle;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        font-size: 14px;
    }

    .flujo-caja-section .flujo-table tbody tr {
        transition: all 0.2s ease;
    }

    .flujo-caja-section .flujo-table tbody tr:hover {
        background: rgba(201,169,97,0.05);
        transform: scale(1.005);
    }

    .flujo-caja-section .flujo-table tbody tr:last-child td {
        border-bottom: none;
    }

    .flujo-caja-section .flujo-table tfoot {
        background: linear-gradient(135deg, rgba(201,169,97,0.08), rgba(201,169,97,0.03));
    }

    .flujo-caja-section .flujo-table tfoot th {
        padding: 18px 16px;
        font-weight: 700;
        color: var(--primary-dark);
        border: none;
        font-size: 15px;
    }

    /* Badges Mejorados */
    .flujo-caja-section .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 12px;
        display: inline-block;
        letter-spacing: 0.3px;
    }

    .flujo-caja-section .status-badge.positivo {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
    }

    .flujo-caja-section .status-badge.negativo {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
    }

    /* Text Colors */
    .flujo-caja-section .text-success-custom { color: #10b981 !important; font-weight: 600; }
    .flujo-caja-section .text-danger-custom { color: #ef4444 !important; font-weight: 600; }
    .flujo-caja-section .text-info-custom { color: #3b82f6 !important; font-weight: 600; }
    .flujo-caja-section .text-warning-custom { color: #f59e0b !important; font-weight: 600; }

    /* Chart Card */
    .flujo-caja-section .chart-card .card-header {
        background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
        color: white;
    }

    .flujo-caja-section .chart-card .card-body {
        padding: 30px;
        background: #ffffff;
    }

    /* Tabs para gráficos */
    .flujo-caja-section .chart-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        border-bottom: 2px solid #e0e0e0;
        padding-bottom: 0;
    }

    .flujo-caja-section .chart-tab {
        padding: 12px 24px;
        border: none;
        background: transparent;
        color: #6c757d;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        border-bottom: 3px solid transparent;
        font-size: 14px;
    }

    .flujo-caja-section .chart-tab:hover {
        color: var(--gold-accent);
    }

    .flujo-caja-section .chart-tab.active {
        color: var(--gold-accent);
        border-bottom-color: var(--gold-accent);
    }

    .flujo-caja-section .chart-container {
        min-height: 400px;
        position: relative;
    }

    /* Empty State */
    .flujo-caja-section .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-muted);
    }

    .flujo-caja-section .empty-state i {
        font-size: 64px;
        color: rgba(201,169,97,0.3);
        margin-bottom: 20px;
    }

    .flujo-caja-section .empty-state h5 {
        color: var(--primary-dark);
        font-weight: 600;
        margin-bottom: 10px;
    }

    .flujo-caja-section .empty-state p {
        color: var(--text-muted);
        font-size: 14px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .flujo-caja-section .flujo-header h2 {
            font-size: 24px;
        }

        .flujo-caja-section .stats-card h2 {
            font-size: 26px;
        }

        .flujo-caja-section .flujo-card .card-body {
            padding: 20px;
        }

        .flujo-caja-section .chart-card .card-body {
            padding: 20px;
        }

        .flujo-caja-section .chart-tabs {
            overflow-x: auto;
            flex-wrap: nowrap;
        }

        .flujo-caja-section .chart-tab {
            white-space: nowrap;
        }
    }
</style>

<div class="flujo-caja-section">
    <div class="container-fluid">
        <!-- Header -->
        <div class="flujo-header">
            <h2>
                <i class="fas fa-money-bill-wave"></i>
                Flujo de Caja
            </h2>
        </div>

        <!-- Filtros -->
        <div class="card flujo-card filter-card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3" id="formFiltros">
                    <div class="col-md-4">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tienda</label>
                        <select class="form-select" name="tienda">
                            <option value="">Todas</option>
                            <option value="Tienda 1" <?php echo $tienda_filtro === 'Tienda 1' ? 'selected' : ''; ?>>Tienda 1</option>
                            <option value="Tienda 2" <?php echo $tienda_filtro === 'Tienda 2' ? 'selected' : ''; ?>>Tienda 2</option>
                            <option value="General" <?php echo $tienda_filtro === 'General' ? 'selected' : ''; ?>>General</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="button" class="btn btn-primary d-block w-100" onclick="aplicarFiltros()">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resumen General -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card flujo-card stats-card ingresos">
                    <div class="card-body">
                        <h6><i class="fas fa-plus-circle"></i> Total Ingresos</h6>
                        <h2><?php echo formatear_moneda($total_ingresos); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card flujo-card stats-card egresos">
                    <div class="card-body">
                        <h6><i class="fas fa-minus-circle"></i> Total Egresos</h6>
                        <h2><?php echo formatear_moneda($total_egresos); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card flujo-card stats-card <?php echo $saldo_neto >= 0 ? 'saldo-positivo' : 'saldo-negativo'; ?>">
                    <div class="card-body">
                        <h6><i class="fas fa-equals"></i> Saldo Neto</h6>
                        <h2><?php echo formatear_moneda($saldo_neto); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card flujo-card stats-card margen">
                    <div class="card-body">
                        <h6><i class="fas fa-percentage"></i> Margen</h6>
                        <h2><?php echo $total_ingresos > 0 ? round(($saldo_neto / $total_ingresos) * 100, 1) : 0; ?>%</h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráfico Profesional -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card flujo-card chart-card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Análisis Visual del Flujo de Caja</h5>
                    </div>
                    <div class="card-body">
                        <!-- Tabs -->
                        <div class="chart-tabs">
                            <button class="chart-tab active">
                                <i class="fas fa-chart-bar"></i> Análisis Comparativo
                            </button>
                            <button class="chart-tab" onclick="recargarFlujoCaja()" style="margin-left: auto; background: rgba(201,169,97,0.1); color: var(--gold-accent);">
                                <i class="fas fa-sync-alt"></i> Actualizar Datos
                            </button>
                        </div>

                        <!-- Gráfico -->
                        <div class="chart-container active">
                            <canvas id="chartComparativo"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Flujo por Tienda -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card flujo-card table-card">
                    <div class="card-header">
                        <h5><i class="fas fa-store"></i> Flujo por Tienda</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table flujo-table">
                                <thead>
                                    <tr>
                                        <th>Tienda</th>
                                        <th>Ingresos</th>
                                        <th>Egresos</th>
                                        <th>Saldo</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $stmt = $db->prepare("SELECT DISTINCT tienda FROM (
                                        SELECT tienda FROM ventas WHERE fecha_venta BETWEEN ? AND ?
                                        UNION
                                        SELECT tienda FROM egresos WHERE fecha_egreso BETWEEN ? AND ?
                                    ) as tiendas WHERE tienda IS NOT NULL AND tienda != ''");
                                    $stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59', $fecha_inicio, $fecha_fin]);
                                    $tiendas = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                    
                                    foreach ($tiendas as $tienda): 
                                        $stmt = $db->prepare("SELECT COALESCE(SUM(precio_total), 0) as total FROM ventas WHERE tienda = ? AND fecha_venta BETWEEN ? AND ?");
                                        $stmt->execute([$tienda, $fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
                                        $ing = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                                        
                                        $stmt = $db->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE tienda = ? AND fecha_egreso BETWEEN ? AND ?");
                                        $stmt->execute([$tienda, $fecha_inicio, $fecha_fin]);
                                        $egr = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                                        
                                        $saldo_tienda = $ing - $egr;
                                    ?>
                                    <tr>
                                        <td><strong><?php echo $tienda ?: 'Sin tienda'; ?></strong></td>
                                        <td class="text-success-custom"><?php echo formatear_moneda($ing); ?></td>
                                        <td class="text-danger-custom"><?php echo formatear_moneda($egr); ?></td>
                                        <td class="fw-bold <?php echo $saldo_tienda >= 0 ? 'text-success-custom' : 'text-danger-custom'; ?>">
                                            <?php echo formatear_moneda($saldo_tienda); ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $saldo_tienda >= 0 ? 'positivo' : 'negativo'; ?>">
                                                <?php echo $saldo_tienda >= 0 ? 'Positivo' : 'Negativo'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Flujo Diario -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card flujo-card table-card">
                    <div class="card-header">
                        <h5><i class="fas fa-calendar-day"></i> Flujo Diario</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table flujo-table">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Ingresos</th>
                                        <th>Egresos</th>
                                        <th>Saldo Diario</th>
                                        <th>Saldo Acumulado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($flujo) > 0): ?>
                                        <?php foreach ($flujo as $fecha => $datos): ?>
                                        <tr>
                                            <td><strong><?php echo date('d/m/Y', strtotime($fecha)); ?></strong></td>
                                            <td class="text-success-custom"><?php echo formatear_moneda($datos['ingresos']); ?></td>
                                            <td class="text-danger-custom"><?php echo formatear_moneda($datos['egresos']); ?></td>
                                            <td class="fw-bold <?php echo $datos['saldo'] >= 0 ? 'text-success-custom' : 'text-danger-custom'; ?>">
                                                <?php echo formatear_moneda($datos['saldo']); ?>
                                            </td>
                                            <td class="fw-bold <?php echo $datos['saldo_acumulado'] >= 0 ? 'text-info-custom' : 'text-warning-custom'; ?>">
                                                <?php echo formatear_moneda($datos['saldo_acumulado']); ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5">
                                                <div class="empty-state">
                                                    <i class="fas fa-inbox"></i>
                                                    <h5>No hay movimientos</h5>
                                                    <p>No se encontraron movimientos en el período seleccionado</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>TOTAL</th>
                                        <th class="text-success-custom"><?php echo formatear_moneda($total_ingresos); ?></th>
                                        <th class="text-danger-custom"><?php echo formatear_moneda($total_egresos); ?></th>
                                        <th class="fw-bold <?php echo $saldo_neto >= 0 ? 'text-success-custom' : 'text-danger-custom'; ?>">
                                            <?php echo formatear_moneda($saldo_neto); ?>
                                        </th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
function aplicarFiltros() {
    const form = document.getElementById('formFiltros');
    const formData = new FormData(form);
    const params = new URLSearchParams(formData);
    
    fetch('flujo_cajaa.php?' + params.toString())
        .then(response => response.text())
        .then(html => {
            document.getElementById('flujo-caja-content').innerHTML = html;
        });
}

// Preparar datos para el gráfico
const flujoData = <?php echo json_encode($flujo); ?>;
console.log('Datos de flujo:', flujoData);

const fechas = Object.keys(flujoData).map(f => {
    const fecha = new Date(f + 'T00:00:00');
    return fecha.toLocaleDateString('es-PE', {day: '2-digit', month: 'short'});
});
const ingresos = Object.values(flujoData).map(d => parseFloat(d.ingresos) || 0);
const egresos = Object.values(flujoData).map(d => parseFloat(d.egresos) || 0);
const saldos = Object.values(flujoData).map(d => (parseFloat(d.ingresos) || 0) - (parseFloat(d.egresos) || 0));

console.log('Fechas:', fechas);
console.log('Ingresos:', ingresos);
console.log('Egresos:', egresos);
console.log('Saldos:', saldos);

// GRÁFICO PROFESIONAL CON BARRAS Y LÍNEA DE SALDO
const ctxComparativo = document.getElementById('chartComparativo');
if (ctxComparativo) {
    const ctx = ctxComparativo.getContext('2d');

    // Crear gradientes sofisticados
    const gradienteVerde = ctx.createLinearGradient(0, 0, 0, 400);
    gradienteVerde.addColorStop(0, 'rgba(16, 185, 129, 0.85)');
    gradienteVerde.addColorStop(1, 'rgba(5, 150, 105, 0.65)');

    const gradienteRojo = ctx.createLinearGradient(0, 0, 0, 400);
    gradienteRojo.addColorStop(0, 'rgba(239, 68, 68, 0.85)');
    gradienteRojo.addColorStop(1, 'rgba(220, 38, 38, 0.65)');

    const gradienteAzul = ctx.createLinearGradient(0, 0, 0, 400);
    gradienteAzul.addColorStop(0, 'rgba(59, 130, 246, 0.3)');
    gradienteAzul.addColorStop(1, 'rgba(37, 99, 235, 0.05)');

    const chartComparativo = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: fechas,
            datasets: [
                {
                    label: 'Ingresos',
                    data: ingresos,
                    backgroundColor: gradienteVerde,
                    borderColor: '#10b981',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 'flex',
                    maxBarThickness: 40,
                    yAxisID: 'y',
                    order: 2
                },
                {
                    label: 'Egresos',
                    data: egresos,
                    backgroundColor: gradienteRojo,
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 'flex',
                    maxBarThickness: 40,
                    yAxisID: 'y',
                    order: 3
                },
                {
                    label: 'Saldo Neto',
                    data: saldos,
                    type: 'line',
                    borderColor: '#3b82f6',
                    backgroundColor: gradienteAzul,
                    borderWidth: 3,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    pointHoverBorderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y',
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2.5,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    align: 'center',
                    labels: {
                        padding: 20,
                        font: {
                            size: 14,
                            weight: '600',
                            family: 'system-ui, -apple-system, "Segoe UI", sans-serif'
                        },
                        color: '#1a1a2e',
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 12,
                        boxHeight: 12,
                        generateLabels: function(chart) {
                            const datasets = chart.data.datasets;
                            return datasets.map((dataset, i) => ({
                                text: dataset.label,
                                fillStyle: dataset.type === 'line' ? dataset.borderColor : dataset.backgroundColor,
                                strokeStyle: dataset.borderColor,
                                lineWidth: dataset.type === 'line' ? 3 : 0,
                                hidden: !chart.isDatasetVisible(i),
                                index: i,
                                pointStyle: dataset.type === 'line' ? 'line' : 'rect'
                            }));
                        }
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(26, 26, 46, 0.96)',
                    padding: 16,
                    cornerRadius: 10,
                    titleFont: { 
                        size: 15, 
                        weight: '700',
                        family: 'system-ui, -apple-system, sans-serif'
                    },
                    bodyFont: { 
                        size: 14,
                        weight: '500',
                        family: 'system-ui, -apple-system, sans-serif'
                    },
                    bodySpacing: 10,
                    borderColor: '#c9a961',
                    borderWidth: 2,
                    displayColors: true,
                    boxWidth: 14,
                    boxHeight: 14,
                    boxPadding: 8,
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    callbacks: {
                        title: function(context) {
                            return '📅 ' + context[0].label;
                        },
                        label: function(context) {
                            const label = context.dataset.label || '';
                            const value = context.parsed.y;
                            
                            let icon = '';
                            if (label.includes('Ingresos')) {
                                icon = '💰 ';
                            } else if (label.includes('Egresos')) {
                                icon = '💸 ';
                            } else if (label.includes('Saldo')) {
                                icon = value >= 0 ? '✅ ' : '⚠️ ';
                            }
                            
                            return icon + label + ': S/ ' + value.toFixed(2);
                        },
                        afterBody: function(context) {
                            let ingreso = 0;
                            let egreso = 0;
                            
                            context.forEach(item => {
                                if (item.dataset.label.includes('Ingresos')) {
                                    ingreso = item.parsed.y;
                                } else if (item.dataset.label.includes('Egresos')) {
                                    egreso = item.parsed.y;
                                }
                            });
                            
                            const diferencia = ingreso - egreso;
                            const icono = diferencia >= 0 ? '✅' : '⚠️';
                            const texto = diferencia >= 0 ? 'Ganancia' : 'Pérdida';
                            const porcentaje = ingreso > 0 ? ((diferencia / ingreso) * 100).toFixed(1) : 0;
                            
                            return '\n━━━━━━━━━━━━━━━━\n' + 
                                   icono + ' ' + texto + ' del día: S/ ' + Math.abs(diferencia).toFixed(2) + 
                                   '\n📊 Margen: ' + porcentaje + '%';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.06)',
                        drawBorder: false,
                        lineWidth: 1
                    },
                    border: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 12,
                            weight: '600'
                        },
                        color: '#4a5568',
                        padding: 10,
                        callback: function(value) {
                            return 'S/ ' + value.toLocaleString('es-PE', {minimumFractionDigits: 0});
                        }
                    },
                    title: {
                        display: true,
                        text: 'Monto en Soles (S/)',
                        font: {
                            size: 13,
                            weight: '700'
                        },
                        color: '#1a1a2e',
                        padding: 12
                    }
                },
                x: {
                    grid: {
                        display: false,
                        drawBorder: false
                    },
                    border: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            weight: '600'
                        },
                        color: '#4a5568',
                        padding: 8,
                        maxRotation: 45,
                        minRotation: 0
                    },
                    title: {
                        display: true,
                        text: 'Período de Análisis',
                        font: {
                            size: 13,
                            weight: '700'
                        },
                        color: '#1a1a2e',
                        padding: 12
                    }
                }
            }
        }
    });
}

// Función para recargar el flujo de caja
function recargarFlujoCaja() {
    if (typeof parent.paginasCargadas !== 'undefined') {
        delete parent.paginasCargadas['flujo-caja'];
    }
    location.reload();
}
</script>