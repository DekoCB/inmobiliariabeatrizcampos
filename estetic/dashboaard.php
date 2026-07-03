<?php
require_once 'configg.php';
$db = getDB();

// Obtener estadísticas
$fecha_inicio_mes = date('Y-m-01');
$fecha_fin_mes = date('Y-m-t');

// Total ventas del mes
$stmt = $db->prepare("SELECT COALESCE(SUM(precio_total), 0) as total FROM ventas WHERE fecha_venta BETWEEN ? AND ?");
$stmt->execute([$fecha_inicio_mes, $fecha_fin_mes]);
$ventas_mes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total egresos del mes
$stmt = $db->prepare("SELECT COALESCE(SUM(monto), 0) as total FROM egresos WHERE fecha_egreso BETWEEN ? AND ?");
$stmt->execute([$fecha_inicio_mes, $fecha_fin_mes]);
$egresos_mes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Utilidad del mes
$utilidad_mes = $ventas_mes - $egresos_mes;

// Total productos en almacén
$stmt = $db->query("SELECT COUNT(*) as total FROM productos");
$total_productos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total clientes
$stmt = $db->query("SELECT COUNT(*) as total FROM clientes");
$total_clientes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Productos con stock bajo
$stmt = $db->query("SELECT COUNT(*) as total FROM productos WHERE stock < 10");
$productos_bajo_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Últimas ventas
$stmt = $db->query("SELECT v.*, c.nombre as cliente_nombre, p.nombre as producto_nombre, s.nombre as servicio_nombre 
                    FROM ventas v 
                    LEFT JOIN clientes c ON v.cliente_id = c.id 
                    LEFT JOIN productos p ON v.producto_id = p.id 
                    LEFT JOIN servicios s ON v.servicio_id = s.id 
                    ORDER BY v.fecha_venta DESC LIMIT 5");
$ultimas_ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ventas por tienda
$stmt = $db->query("SELECT tienda, COALESCE(SUM(precio_total), 0) as total 
                    FROM ventas 
                    WHERE fecha_venta BETWEEN '$fecha_inicio_mes' AND '$fecha_fin_mes' 
                    GROUP BY tienda");
$ventas_tienda = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .dashboard-header {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: white;
        padding: 40px;
        border-radius: 20px;
        margin-bottom: 30px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
    }

    .dashboard-header h2 {
        font-weight: 700;
        font-size: 32px;
        margin-bottom: 10px;
    }

    .dashboard-header p {
        color: rgba(255,255,255,0.7);
        font-size: 16px;
    }

    .stat-card {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        border: none;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        opacity: 0.1;
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(201,169,97,0.2);
    }

    .stat-card.success::before {
        background: linear-gradient(135deg, #10b981, #059669);
    }

    .stat-card.danger::before {
        background: linear-gradient(135deg, #ef4444, #dc2626);
    }

    .stat-card.info::before {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
    }

    .stat-card.primary::before {
        background: linear-gradient(135deg, #c9a961, #d4af6a);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        margin-bottom: 20px;
        position: relative;
        z-index: 1;
    }

    .stat-card.success .stat-icon {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        box-shadow: 0 4px 15px rgba(16,185,129,0.3);
    }

    .stat-card.danger .stat-icon {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        box-shadow: 0 4px 15px rgba(239,68,68,0.3);
    }

    .stat-card.info .stat-icon {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: white;
        box-shadow: 0 4px 15px rgba(59,130,246,0.3);
    }

    .stat-card.primary .stat-icon {
        background: linear-gradient(135deg, #c9a961, #d4af6a);
        color: #1a1a2e;
        box-shadow: 0 4px 15px rgba(201,169,97,0.3);
    }

    .stat-title {
        font-size: 14px;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 10px;
    }

    .stat-value {
        font-size: 36px;
        font-weight: 700;
        color: #1a1a2e;
        margin-bottom: 5px;
    }

    .stat-subtitle {
        font-size: 13px;
        color: #9ca3af;
    }

    .content-card {
        background: white;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
        border: none;
    }

    .content-card-header {
        background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        color: white;
        padding: 25px 30px;
        border: none;
    }

    .content-card-header h5 {
        margin: 0;
        font-weight: 600;
        font-size: 18px;
    }

    .content-card-body {
        padding: 30px;
    }

    .progress-item {
        margin-bottom: 25px;
    }

    .progress-item:last-child {
        margin-bottom: 0;
    }

    .progress-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .progress-label {
        font-weight: 600;
        color: #1a1a2e;
        font-size: 15px;
    }

    .progress-value {
        font-weight: 700;
        color: #c9a961;
        font-size: 15px;
    }

    .progress {
        height: 12px;
        border-radius: 10px;
        background: #f3f4f6;
        overflow: hidden;
    }

    .progress-bar {
        background: linear-gradient(90deg, #c9a961, #d4af6a);
        border-radius: 10px;
        transition: width 0.6s ease;
    }

    .table-elegant {
        margin: 0;
    }

    .table-elegant thead {
        background: linear-gradient(135deg, #f9fafb, #f3f4f6);
    }

    .table-elegant thead th {
        border: none;
        padding: 18px 20px;
        font-weight: 600;
        color: #374151;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table-elegant tbody td {
        padding: 18px 20px;
        vertical-align: middle;
        border-bottom: 1px solid #f3f4f6;
        font-size: 14px;
        color: #4b5563;
    }

    .table-elegant tbody tr {
        transition: all 0.2s ease;
    }

    .table-elegant tbody tr:hover {
        background: rgba(201,169,97,0.05);
        transform: scale(1.01);
    }

    .badge-elegant {
        padding: 6px 14px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12px;
        letter-spacing: 0.3px;
    }

    .warning-alert {
        background: linear-gradient(135deg, #fef3c7, #fde68a);
        border: none;
        border-radius: 12px;
        padding: 15px 20px;
        color: #92400e;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .warning-alert i {
        font-size: 20px;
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

    .animate-in {
        animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }
</style>

<div class="container-fluid">
    <!-- Header Elegante -->
    <div class="dashboard-header animate-in">
        <h2><i class="fas fa-chart-line me-3"></i>Dashboard Ejecutivo</h2>
        <p>Resumen general del rendimiento empresarial - <?php echo date('F Y'); ?></p>
    </div>

    <!-- Tarjetas de Estadísticas -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3 animate-in" style="animation-delay: 0.1s">
            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-title">Ingresos del Mes</div>
                <div class="stat-value"><?php echo formatear_moneda($ventas_mes); ?></div>
                <div class="stat-subtitle">Ventas totales</div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3 animate-in" style="animation-delay: 0.2s">
            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <div class="stat-title">Egresos del Mes</div>
                <div class="stat-value"><?php echo formatear_moneda($egresos_mes); ?></div>
                <div class="stat-subtitle">Gastos totales</div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3 animate-in" style="animation-delay: 0.3s">
            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="stat-title">Utilidad Neta</div>
                <div class="stat-value"><?php echo formatear_moneda($utilidad_mes); ?></div>
                <div class="stat-subtitle">Ganancia del mes</div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3 animate-in" style="animation-delay: 0.4s">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-title">Total Clientes</div>
                <div class="stat-value"><?php echo $total_clientes; ?></div>
                <div class="stat-subtitle">Base de clientes</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4 mb-3 animate-in" style="animation-delay: 0.5s">
            <div class="content-card">
                <div class="content-card-body">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                        <i class="fas fa-box" style="color: white;"></i>
                    </div>
                    <div class="stat-title">Productos en Stock</div>
                    <div class="stat-value"><?php echo $total_productos; ?></div>
                    <?php if ($productos_bajo_stock > 0): ?>
                        <div class="warning-alert mt-3">
                            <i class="fas fa-exclamation-triangle"></i>
                            <span><?php echo $productos_bajo_stock; ?> productos con stock bajo</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8 mb-3 animate-in" style="animation-delay: 0.6s">
            <div class="content-card">
                <div class="content-card-header">
                    <h5><i class="fas fa-store me-2"></i>Ventas por Tienda</h5>
                </div>
                <div class="content-card-body">
                    <?php foreach ($ventas_tienda as $venta): ?>
                        <div class="progress-item">
                            <div class="progress-header">
                                <span class="progress-label">
                                    <i class="fas fa-shop me-2"></i>
                                    <?php echo $venta['tienda'] ?: 'Sin tienda'; ?>
                                </span>
                                <span class="progress-value"><?php echo formatear_moneda($venta['total']); ?></span>
                            </div>
                            <div class="progress">
                                <?php 
                                $porcentaje = ($ventas_mes > 0) ? ($venta['total'] / $ventas_mes * 100) : 0;
                                ?>
                                <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Últimas Ventas -->
    <div class="row animate-in" style="animation-delay: 0.7s">
        <div class="col-12">
            <div class="content-card">
                <div class="content-card-header">
                    <h5><i class="fas fa-receipt me-2"></i>Últimas Transacciones</h5>
                </div>
                <div class="content-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-elegant">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-calendar me-2"></i>Fecha</th>
                                    <th><i class="fas fa-user me-2"></i>Cliente</th>
                                    <th><i class="fas fa-tag me-2"></i>Tipo</th>
                                    <th><i class="fas fa-box me-2"></i>Producto/Servicio</th>
                                    <th><i class="fas fa-store me-2"></i>Tienda</th>
                                    <th class="text-end"><i class="fas fa-money-bill me-2"></i>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ultimas_ventas as $venta): ?>
                                <tr>
                                    <td><?php echo formatear_fecha($venta['fecha_venta']); ?></td>
                                    <td>
                                        <strong><?php echo $venta['cliente_nombre'] ?: 'Sin cliente'; ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge-elegant bg-secondary">
                                            <?php echo $venta['tipo']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $venta['producto_nombre'] ?: $venta['servicio_nombre']; ?></td>
                                    <td><?php echo $venta['tienda']; ?></td>
                                    <td class="text-end">
                                        <strong style="color: #10b981; font-size: 15px;">
                                            <?php echo formatear_moneda($venta['precio_total']); ?>
                                        </strong>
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
</div>