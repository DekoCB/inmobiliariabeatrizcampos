<?php
require_once 'configg.php';
$db = getDB();

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$tienda_filtro = $_GET['tienda'] ?? '';

// Construir query
$sql = "SELECT v.*, c.nombre as cliente_nombre, p.nombre as producto_nombre, s.nombre as servicio_nombre 
        FROM ventas v 
        LEFT JOIN clientes c ON v.cliente_id = c.id 
        LEFT JOIN productos p ON v.producto_id = p.id 
        LEFT JOIN servicios s ON v.servicio_id = s.id 
        WHERE v.fecha_venta BETWEEN ? AND ?";

$params = [$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59'];

if ($tienda_filtro) {
    $sql .= " AND v.tienda = ?";
    $params[] = $tienda_filtro;
}

$sql .= " ORDER BY v.fecha_venta DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales
$total_ingresos = array_sum(array_column($ventas, 'precio_total'));

// Ingresos por tienda
$stmt = $db->prepare("SELECT tienda, SUM(precio_total) as total, COUNT(*) as cantidad 
                      FROM ventas 
                      WHERE fecha_venta BETWEEN ? AND ? 
                      GROUP BY tienda");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$ingresos_tienda = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ingresos por tipo
$stmt = $db->prepare("SELECT tipo, SUM(precio_total) as total, COUNT(*) as cantidad 
                      FROM ventas 
                      WHERE fecha_venta BETWEEN ? AND ? 
                      GROUP BY tipo");
$stmt->execute([$fecha_inicio . ' 00:00:00', $fecha_fin . ' 23:59:59']);
$ingresos_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresos - Sistema de Gestión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* RESET - Limpiar estilos previos */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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

        body.page-ingresoss {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            background: #f5f5f5 !important;
            padding: 20px !important;
            color: #333 !important;
        }

        /* Cards Mejoradas */
        body.page-ingresoss .card {
            border: none !important;
            border-radius: 16px !important;
            box-shadow: var(--shadow) !important;
            transition: all 0.3s ease !important;
            overflow: hidden !important;
            background: white !important;
            margin-bottom: 20px !important;
        }

        body.page-ingresoss .card:hover {
            box-shadow: var(--shadow-hover) !important;
            transform: translateY(-2px) !important;
        }

        body.page-ingresoss .card-header {
            background: white !important;
            border-bottom: 1px solid rgba(201,169,97,0.1) !important;
            padding: 20px 25px !important;
            font-weight: 600 !important;
            color: #333 !important;
        }

        body.page-ingresoss .card-header.bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            color: white !important;
            border-bottom: none !important;
        }

        body.page-ingresoss .card-body {
            padding: 25px !important;
            color: #333 !important;
        }

        /* Cards de Resumen con Colores */
        body.page-ingresoss .card.bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            color: white !important;
            border: none !important;
        }

        body.page-ingresoss .card.bg-info {
            background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
            color: white !important;
            border: none !important;
        }

        body.page-ingresoss .card.bg-primary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)) !important;
            color: var(--primary-dark) !important;
            border: none !important;
        }

        body.page-ingresoss .card.bg-success .card-body,
        body.page-ingresoss .card.bg-info .card-body,
        body.page-ingresoss .card.bg-primary .card-body {
            padding: 20px !important;
        }

        body.page-ingresoss .card.bg-success h6,
        body.page-ingresoss .card.bg-info h6,
        body.page-ingresoss .card.bg-primary h6 {
            font-size: 0.9rem !important;
            font-weight: 500 !important;
            margin-bottom: 10px !important;
            opacity: 0.95 !important;
        }

        body.page-ingresoss .card.bg-success h2,
        body.page-ingresoss .card.bg-info h2,
        body.page-ingresoss .card.bg-primary h2 {
            font-size: 2rem !important;
            font-weight: 700 !important;
            margin: 10px 0 !important;
        }

        body.page-ingresoss .card.bg-success small,
        body.page-ingresoss .card.bg-info small,
        body.page-ingresoss .card.bg-primary small {
            opacity: 0.9 !important;
            font-size: 0.85rem !important;
        }

        /* Botones */
        body.page-ingresoss .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)) !important;
            color: var(--primary-dark) !important;
            border: none !important;
            border-radius: 10px !important;
            padding: 10px 20px !important;
            font-weight: 500 !important;
            transition: all 0.3s ease !important;
        }

        body.page-ingresoss .btn-primary:hover {
            background: linear-gradient(135deg, var(--gold-light), var(--gold-accent)) !important;
            color: var(--primary-dark) !important;
            box-shadow: 0 4px 15px rgba(201,169,97,0.3) !important;
            transform: translateY(-2px) !important;
        }

        body.page-ingresoss .btn-light {
            background: white !important;
            color: #333 !important;
            border: 1px solid #ddd !important;
            border-radius: 10px !important;
            padding: 10px 20px !important;
            font-weight: 500 !important;
            transition: all 0.3s ease !important;
        }

        body.page-ingresoss .btn-light:hover {
            background: #f8f9fa !important;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
            color: #333 !important;
        }

        body.page-ingresoss .btn-sm {
            padding: 6px 12px !important;
            font-size: 14px !important;
        }

        /* Progress Bars */
        body.page-ingresoss .progress {
            height: 20px !important;
            border-radius: 10px !important;
            background: #e9ecef !important;
            overflow: hidden !important;
        }

        body.page-ingresoss .progress-bar {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: white !important;
            font-weight: 600 !important;
            font-size: 12px !important;
            transition: width 0.6s ease !important;
        }

        body.page-ingresoss .progress-bar.bg-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
        }

        body.page-ingresoss .progress-bar.bg-info {
            background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
        }

        /* Tables */
        body.page-ingresoss .table thead {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark)) !important;
            color: var(--text-light) !important;
        }

        body.page-ingresoss .table thead th {
            padding: 12px !important;
            font-weight: 600 !important;
            border: none !important;
            font-size: 14px !important;
            color: var(--text-light) !important;
        }

        body.page-ingresoss .table tbody td {
            padding: 12px !important;
            vertical-align: middle !important;
            border-bottom: 1px solid #e9ecef !important;
            color: #333 !important;
        }

        body.page-ingresoss .table tbody tr {
            transition: all 0.2s ease !important;
        }

        body.page-ingresoss .table tbody tr:hover {
            background: rgba(201,169,97,0.05) !important;
        }

        body.page-ingresoss .table tfoot {
            background: #f8f9fa !important;
            font-weight: 600 !important;
        }

        body.page-ingresoss .table tfoot td {
            padding: 12px !important;
            border-top: 2px solid #dee2e6 !important;
            color: #333 !important;
        }

        /* Badges */
        body.page-ingresoss .badge {
            padding: 6px 12px !important;
            border-radius: 8px !important;
            font-weight: 500 !important;
            font-size: 12px !important;
        }

        body.page-ingresoss .badge.bg-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268) !important;
            color: white !important;
        }

        /* Text Utilities */
        body.page-ingresoss .text-success {
            color: #10b981 !important;
        }

        body.page-ingresoss .text-muted {
            color: #6c757d !important;
        }

        body.page-ingresoss h2, 
        body.page-ingresoss h5 {
            color: var(--primary-dark) !important;
            font-weight: 600 !important;
        }

        body.page-ingresoss h2 {
            font-size: 1.75rem !important;
        }

        body.page-ingresoss h5 {
            font-size: 1.25rem !important;
            margin: 0 !important;
        }

        body.page-ingresoss h6 {
            font-size: 1rem !important;
            margin: 0 !important;
        }

        body.page-ingresoss i {
            margin-right: 8px !important;
        }

        body.page-ingresoss .form-label {
            color: #333 !important;
            font-weight: 500 !important;
            margin-bottom: 0.5rem !important;
        }

        body.page-ingresoss .form-control,
        body.page-ingresoss .form-select {
            color: #333 !important;
        }

        body.page-ingresoss strong {
            color: #333 !important;
        }

        body.page-ingresoss span:not(.badge):not(.progress-bar) {
            color: #333 !important;
        }
    </style>
</head>
<body class="page-ingresoss">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="fas fa-arrow-up"></i> Reporte de Ingresos</h2>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tienda</label>
                        <select class="form-select" name="tienda">
                            <option value="">Todas</option>
                            <option value="Tienda 1" <?php echo $tienda_filtro === 'Tienda 1' ? 'selected' : ''; ?>>Tienda 1</option>
                            <option value="Tienda 2" <?php echo $tienda_filtro === 'Tienda 2' ? 'selected' : ''; ?>>Tienda 2</option>
                            <option value="General" <?php echo $tienda_filtro === 'General' ? 'selected' : ''; ?>>General</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block w-100">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resumen -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-money-bill-wave"></i> Total Ingresos</h6>
                        <h2><?php echo formatear_moneda($total_ingresos); ?></h2>
                        <small>Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-receipt"></i> Total Ventas</h6>
                        <h2><?php echo count($ventas); ?></h2>
                        <small>Transacciones registradas</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-primary">
                    <div class="card-body">
                        <h6><i class="fas fa-chart-line"></i> Promedio por Venta</h6>
                        <h2><?php echo count($ventas) > 0 ? formatear_moneda($total_ingresos / count($ventas)) : 'S/ 0.00'; ?></h2>
                        <small>Ticket promedio</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-store"></i> Ingresos por Tienda</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($ingresos_tienda)): ?>
                            <p class="text-muted">No hay datos para mostrar en el período seleccionado.</p>
                        <?php else: ?>
                            <?php foreach ($ingresos_tienda as $ingreso): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong><?php echo $ingreso['tienda'] ?: 'Sin tienda'; ?></strong>
                                        <span><?php echo formatear_moneda($ingreso['total']); ?></span>
                                    </div>
                                    <div class="progress">
                                        <?php $porcentaje = ($total_ingresos > 0) ? ($ingreso['total'] / $total_ingresos * 100) : 0; ?>
                                        <div class="progress-bar bg-success" style="width: <?php echo $porcentaje; ?>%">
                                            <?php echo round($porcentaje, 1); ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo $ingreso['cantidad']; ?> ventas</small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Ingresos por Tipo</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($ingresos_tipo)): ?>
                            <p class="text-muted">No hay datos para mostrar en el período seleccionado.</p>
                        <?php else: ?>
                            <?php foreach ($ingresos_tipo as $ingreso): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong><?php echo ucfirst($ingreso['tipo']); ?></strong>
                                        <span><?php echo formatear_moneda($ingreso['total']); ?></span>
                                    </div>
                                    <div class="progress">
                                        <?php $porcentaje = ($total_ingresos > 0) ? ($ingreso['total'] / $total_ingresos * 100) : 0; ?>
                                        <div class="progress-bar bg-info" style="width: <?php echo $porcentaje; ?>%">
                                            <?php echo round($porcentaje, 1); ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo $ingreso['cantidad']; ?> transacciones</small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de ventas -->
        <div class="card">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5><i class="fas fa-list"></i> Detalle de Ingresos</h5>
                <button class="btn btn-light btn-sm" onclick="exportarExcel()">
                    <i class="fas fa-file-excel"></i> Exportar
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaIngresos">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Tipo</th>
                                <th>Producto/Servicio</th>
                                <th>Cantidad</th>
                                <th>Precio Unit.</th>
                                <th>Total</th>
                                <th>Tienda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ventas)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No hay ingresos registrados en el período seleccionado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ventas as $venta): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha_venta'])); ?></td>
                                    <td><?php echo $venta['cliente_nombre'] ?: 'Sin cliente'; ?></td>
                                    <td><span class="badge bg-secondary"><?php echo ucfirst($venta['tipo']); ?></span></td>
                                    <td><?php echo $venta['producto_nombre'] ?: $venta['servicio_nombre']; ?></td>
                                    <td><?php echo $venta['cantidad']; ?></td>
                                    <td><?php echo formatear_moneda($venta['precio_unitario']); ?></td>
                                    <td class="text-success fw-bold"><?php echo formatear_moneda($venta['precio_total']); ?></td>
                                    <td><?php echo $venta['tienda']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($ventas)): ?>
                        <tfoot>
                            <tr>
                                <td colspan="6" class="text-end fw-bold">TOTAL:</td>
                                <td class="text-success fw-bold"><?php echo formatear_moneda($total_ingresos); ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function exportarExcel() {
        const tabla = document.getElementById('tablaIngresos');
        let html = tabla.outerHTML;
        const url = 'data:application/vnd.ms-excel,' + encodeURIComponent(html);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'ingresos_<?php echo date('Y-m-d'); ?>.xls';
        link.click();
    }
    </script>
</body>
</html>