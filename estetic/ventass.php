<?php
require_once 'configg.php';
$db = getDB();

// Procesar venta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'registrar_venta') {
    $tipo = limpiar_entrada($_POST['tipo']);
    $cliente_id = $_POST['cliente_id'] ? intval($_POST['cliente_id']) : null;
    $item_id = intval($_POST['item_id']);
    $cantidad = intval($_POST['cantidad']);
    $precio_unitario = floatval($_POST['precio_unitario']);
    $precio_total = $cantidad * $precio_unitario;
    $tienda = limpiar_entrada($_POST['tienda']);
    $descripcion = limpiar_entrada($_POST['descripcion']);
    
    $db->beginTransaction();
    try {
        if ($tipo === 'producto') {
            $stmt = $db->prepare("INSERT INTO ventas (cliente_id, tipo, producto_id, cantidad, precio_unitario, precio_total, tienda, descripcion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cliente_id, $tipo, $item_id, $cantidad, $precio_unitario, $precio_total, $tienda, $descripcion]);
            
            $stmt = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$cantidad, $item_id]);
        } else {
            $stmt = $db->prepare("INSERT INTO ventas (cliente_id, tipo, servicio_id, cantidad, precio_unitario, precio_total, tienda, descripcion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cliente_id, $tipo, $item_id, $cantidad, $precio_unitario, $precio_total, $tienda, $descripcion]);
        }
        
        $venta_id = $db->lastInsertId();
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Venta registrada exitosamente',
            'venta_id' => $venta_id
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

$productos = $db->query("SELECT id, nombre, precio, stock, tienda FROM productos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$servicios = $db->query("SELECT id, nombre, precio, tienda FROM servicios ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$clientes = $db->query("SELECT id, nombre, dni, telefono FROM clientes ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

$ultimas_ventas = $db->query("
    SELECT v.*, 
           c.nombre as cliente_nombre,
           p.nombre as producto_nombre,
           s.nombre as servicio_nombre
    FROM ventas v
    LEFT JOIN clientes c ON v.cliente_id = c.id
    LEFT JOIN productos p ON v.producto_id = p.id
    LEFT JOIN servicios s ON v.servicio_id = s.id
    ORDER BY v.fecha_venta DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$total_ventas_hoy = $db->query("SELECT COALESCE(SUM(precio_total), 0) as total FROM ventas WHERE DATE(fecha_venta) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'];
$cantidad_ventas_hoy = $db->query("SELECT COUNT(*) as total FROM ventas WHERE DATE(fecha_venta) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'];
$ventas_mes = $db->query("SELECT COUNT(*) as total FROM ventas WHERE MONTH(fecha_venta) = MONTH(CURDATE()) AND YEAR(fecha_venta) = YEAR(CURDATE())")->fetch(PDO::FETCH_ASSOC)['total'];
$ingresos_mes = $db->query("SELECT COALESCE(SUM(precio_total), 0) as total FROM ventas WHERE MONTH(fecha_venta) = MONTH(CURDATE()) AND YEAR(fecha_venta) = YEAR(CURDATE())")->fetch(PDO::FETCH_ASSOC)['total'];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Ventas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ESTILOS ENCAPSULADOS SOLO PARA VENTAS */
        .ventas-module {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f8f9fa;
            color: #2d3748;
            line-height: 1.6;
        }

        .ventas-module * {
            box-sizing: border-box;
        }

        /* Variables CSS encapsuladas */
        .ventas-module {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --gold-accent: #c9a961;
            --gold-light: #d4af6a;
            --gold-dark: #b8935c;
            --text-light: #e4e4e4;
            --text-dark: #2d3748;
            --text-muted: #a0a0a0;
            --bg-light: #f8f9fa;
            --bg-white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.08);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 25px rgba(0,0,0,0.15);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
        }

        .ventas-module .container-fluid {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .ventas-module .page-header {
            margin-bottom: 30px;
            animation: fadeInDown 0.6s ease-out;
        }

        .ventas-module .page-header h2 {
            color: var(--primary-dark);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ventas-module .page-header h2 i {
            color: var(--gold-accent);
        }

        .ventas-module .page-header p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin: 0;
        }

        .ventas-module .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            animation: fadeInUp 0.6s ease-out 0.2s both;
        }

        .ventas-module .stat-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-md);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-left: 4px solid var(--gold-accent);
            position: relative;
            overflow: hidden;
        }

        .ventas-module .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: var(--gold-accent);
            opacity: 0.05;
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .ventas-module .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-left-color: var(--gold-dark);
        }

        .ventas-module .stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .ventas-module .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            background: linear-gradient(135deg, rgba(201,169,97,0.1), rgba(201,169,97,0.05));
            color: var(--gold-accent);
        }

        .ventas-module .stat-label {
            font-size: 0.875rem;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .ventas-module .stat-value {
            font-size: 1.875rem;
            font-weight: 800;
            color: var(--primary-dark);
            line-height: 1;
        }

        .ventas-module .row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        @media (min-width: 992px) {
            .ventas-module .row.two-col {
                grid-template-columns: 1fr 380px;
            }
        }

        .ventas-module .card {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: fadeInUp 0.6s ease-out 0.4s both;
        }

        .ventas-module .card:hover {
            box-shadow: var(--shadow-lg);
        }

        .ventas-module .card-header {
            padding: 25px 30px;
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: white;
            border: none;
        }

        .ventas-module .card-header h5 {
            font-size: 1.125rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .ventas-module .card-header.light {
            background: white;
            color: var(--primary-dark);
            border-bottom: 2px solid var(--bg-light);
        }

        .ventas-module .card-body {
            padding: 30px;
        }

        .ventas-module .form-group {
            margin-bottom: 24px;
        }

        .ventas-module .form-label {
            display: block;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--primary-dark);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .ventas-module .form-label i {
            color: var(--gold-accent);
            font-size: 0.9rem;
        }

        .ventas-module .form-control, 
        .ventas-module .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: var(--radius-md);
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
            color: var(--text-dark);
        }

        .ventas-module .form-control:focus, 
        .ventas-module .form-select:focus {
            outline: none;
            border-color: var(--gold-accent);
            box-shadow: 0 0 0 3px rgba(201, 169, 97, 0.1);
        }

        .ventas-module .form-control:hover:not(:focus), 
        .ventas-module .form-select:hover:not(:focus) {
            border-color: #cbd5e0;
        }

        .ventas-module .form-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
        }

        @media (min-width: 768px) {
            .ventas-module .form-row.cols-2 {
                grid-template-columns: repeat(2, 1fr);
            }
            .ventas-module .form-row.cols-3 {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        /* NUEVO: Grid para cliente y tienda */
        .ventas-module .form-row.cliente-tienda {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            align-items: start;
        }

        @media (max-width: 768px) {
            .ventas-module .form-row.cliente-tienda {
                grid-template-columns: 1fr;
            }
        }

        .ventas-module .btn-group {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0;
            border-radius: var(--radius-md);
            overflow: hidden;
            border: 2px solid var(--gold-accent);
        }

        .ventas-module .btn-check {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .ventas-module .btn-outline-primary {
            padding: 14px 20px;
            background: white;
            border: none;
            color: var(--gold-accent);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .ventas-module .btn-outline-primary:hover {
            background: rgba(201, 169, 97, 0.1);
        }

        .ventas-module .btn-check:checked + .btn-outline-primary {
            background: var(--gold-accent);
            color: white;
        }

        .ventas-module .btn {
            padding: 14px 28px;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .ventas-module .btn-success {
            background: linear-gradient(135deg, #059669, #047857);
            color: white;
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
        }

        .ventas-module .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(5, 150, 105, 0.35);
            background: linear-gradient(135deg, #047857, #065f46);
        }

        .ventas-module .btn-info {
            background: var(--gold-accent);
            color: white;
            box-shadow: 0 4px 12px rgba(201, 169, 97, 0.25);
        }

        .ventas-module .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(201, 169, 97, 0.35);
            background: var(--gold-dark);
        }

        .ventas-module .btn-primary {
            background: var(--primary-dark);
            color: white;
            box-shadow: 0 4px 12px rgba(26, 26, 46, 0.25);
        }

        .ventas-module .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 26, 46, 0.35);
            background: var(--secondary-dark);
        }

        .ventas-module .btn-lg {
            padding: 16px 32px;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .ventas-module .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        .ventas-module .w-100 {
            width: 100%;
        }

        .ventas-module .table-container {
            overflow-x: auto;
            border-radius: var(--radius-md);
        }

        .ventas-module .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .ventas-module .table thead {
            background: linear-gradient(135deg, #f7fafc, #edf2f7);
        }

        .ventas-module .table th {
            padding: 16px 12px;
            text-align: left;
            font-weight: 700;
            font-size: 0.8rem;
            color: var(--primary-dark);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
        }

        .ventas-module .table td {
            padding: 16px 12px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
        }

        .ventas-module .table tbody tr {
            transition: all 0.2s ease;
        }

        .ventas-module .table tbody tr:hover {
            background: rgba(201, 169, 97, 0.03);
        }

        .ventas-module .badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .ventas-module .badge-primary {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
        }

        .ventas-module .badge-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }

        .ventas-module .info-box {
            background: linear-gradient(135deg, rgba(201,169,97,0.05), rgba(201,169,97,0.02));
            border-left: 4px solid var(--gold-accent);
            padding: 20px;
            border-radius: var(--radius-md);
            margin-top: 20px;
        }

        .ventas-module .info-box-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .ventas-module .info-box-header i {
            color: var(--gold-accent);
            font-size: 1.5rem;
        }

        .ventas-module .info-box-header h6 {
            margin: 0;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .ventas-module .info-box p {
            margin: 6px 0 6px 42px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .ventas-module .modal {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(26, 26, 46, 0.8);
            backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .ventas-module .modal.show {
            display: flex;
        }

        .ventas-module .modal-content {
            background: white;
            border-radius: var(--radius-xl);
            padding: 40px;
            max-width: 500px;
            width: 90%;
            text-align: center;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            animation: scaleIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .ventas-module .modal-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 25px;
            background: linear-gradient(135deg, #059669, #047857);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: bounceIn 0.6s ease-out 0.2s both;
        }

        .ventas-module .modal-icon i {
            font-size: 40px;
            color: white;
        }

        .ventas-module .modal-content h3 {
            font-size: 1.75rem;
            font-weight: 800;
            margin-bottom: 15px;
            color: var(--primary-dark);
        }

        .ventas-module .modal-content p {
            color: var(--text-muted);
            font-size: 1.05rem;
            margin-bottom: 30px;
        }

        .ventas-module .modal-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .ventas-module .text-muted {
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .ventas-module .small {
            font-size: 0.85rem;
        }

        .ventas-module #stockInfo {
            display: block;
            margin-top: 6px;
            font-weight: 500;
        }

        .ventas-module #precioSugerido {
            font-weight: 700;
            color: var(--gold-accent);
        }

        .ventas-module .info-metric {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            margin-bottom: 12px;
            transition: all 0.3s ease;
        }

        .ventas-module .info-metric:hover {
            background: rgba(201,169,97,0.05);
            transform: translateX(5px);
        }

        .ventas-module .info-metric-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        .ventas-module .info-metric-label i {
            color: var(--gold-accent);
            font-size: 1.1rem;
        }

        .ventas-module .info-metric-value {
            font-weight: 800;
            font-size: 1.25rem;
            color: var(--primary-dark);
        }

        /* Dropdown de clientes MEJORADO */
        .ventas-module .dropdown-clientes {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 2px solid var(--gold-accent);
            border-top: none;
            border-radius: 0 0 var(--radius-md) var(--radius-md);
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: var(--shadow-lg);
        }

        .ventas-module .dropdown-clientes.show {
            display: block;
        }

        .ventas-module .cliente-item {
            padding: 10px 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-bottom: 1px solid #f0f0f0;
        }

        .ventas-module .cliente-item:hover {
            background: rgba(201, 169, 97, 0.1);
        }

        .ventas-module .cliente-item:last-child {
            border-bottom: none;
        }

        .ventas-module .cliente-dni {
            font-weight: 700;
            color: var(--gold-accent);
            font-size: 0.85rem;
        }

        .ventas-module .cliente-nombre {
            font-weight: 600;
            color: var(--primary-dark);
            margin-top: 2px;
            font-size: 0.9rem;
        }

        .ventas-module .cliente-info {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .ventas-module .no-resultados {
            padding: 15px;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes bounceIn {
            0% {
                opacity: 0;
                transform: scale(0.3);
            }
            50% {
                transform: scale(1.05);
            }
            70% {
                transform: scale(0.9);
            }
            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        @media (max-width: 768px) {
            .ventas-module .container-fluid {
                padding: 20px 15px;
            }

            .ventas-module .page-header h2 {
                font-size: 1.5rem;
            }
            
            .ventas-module .card-body {
                padding: 20px;
            }
            
            .ventas-module .modal-content {
                padding: 30px 20px;
            }

            .ventas-module .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="ventas-module">
        <div class="container-fluid">
            <div class="page-header">
                <h2><i class="fas fa-cash-register"></i> Sistema de Ventas</h2>
                <p>Registra y gestiona tus ventas de forma eficiente</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                    <div class="stat-label">Ventas Hoy</div>
                    <div class="stat-value"><?php echo $cantidad_ventas_hoy; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                    <div class="stat-label">Total Hoy</div>
                    <div class="stat-value"><?php echo formatear_moneda($total_ventas_hoy); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-label">Ventas del Mes</div>
                    <div class="stat-value"><?php echo $ventas_mes; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                    </div>
                    <div class="stat-label">Ingresos Mes</div>
                    <div class="stat-value"><?php echo formatear_moneda($ingresos_mes); ?></div>
                </div>
            </div>

            <div class="row two-col">
                <div>
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-cart-plus"></i> Nueva Venta</h5>
                        </div>
                        <div class="card-body">
                            <form id="formVenta">
                                <input type="hidden" name="action" value="registrar_venta">
                                
                                <!-- NUEVO: Cliente y Tienda en la misma fila -->
                                <div class="form-row cliente-tienda">
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="form-label"><i class="fas fa-user"></i> Cliente (Opcional)</label>
                                        <div style="position: relative;">
                                            <input type="text" 
                                                   class="form-control" 
                                                   id="buscarCliente" 
                                                   placeholder="Buscar por DNI o nombre..."
                                                   autocomplete="off">
                                            <input type="hidden" name="cliente_id" id="cliente_id">
                                            <div id="resultadosClientes" class="dropdown-clientes"></div>
                                        </div>
                                        <small class="text-muted" id="clienteSeleccionado"></small>
                                    </div>
                                    
                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="form-label"><i class="fas fa-store"></i> Tienda *</label>
                                        <select class="form-select" name="tienda" required>
                                            <option value="Principal">Principal</option>
                                            <option value="Tienda 1">Tienda 1</option>
                                            <option value="Tienda 2">Tienda 2</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-tag"></i> Tipo de Venta *</label>
                                    <div class="btn-group">
                                        <input type="radio" class="btn-check" name="tipo" id="tipoProducto" value="producto" checked>
                                        <label class="btn-outline-primary" for="tipoProducto">
                                            <i class="fas fa-box"></i> Producto
                                        </label>
                                        
                                        <input type="radio" class="btn-check" name="tipo" id="tipoServicio" value="servicio">
                                        <label class="btn-outline-primary" for="tipoServicio">
                                            <i class="fas fa-spa"></i> Servicio
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-group" id="divProducto">
                                    <label class="form-label"><i class="fas fa-box-open"></i> Producto *</label>
                                    <select class="form-select" name="item_id" id="selectProducto">
                                        <option value="">Seleccionar producto</option>
                                        <?php foreach ($productos as $producto): ?>
                                            <option value="<?php echo $producto['id']; ?>" 
                                                    data-precio="<?php echo $producto['precio']; ?>"
                                                    data-stock="<?php echo $producto['stock']; ?>">
                                                <?php echo $producto['nombre']; ?> - <?php echo formatear_moneda($producto['precio']); ?> (Stock: <?php echo $producto['stock']; ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group" id="divServicio" style="display: none;">
                                    <label class="form-label"><i class="fas fa-hands-helping"></i> Servicio *</label>
                                    <select class="form-select" id="selectServicio">
                                        <option value="">Seleccionar servicio</option>
                                        <?php foreach ($servicios as $servicio): ?>
                                            <option value="<?php echo $servicio['id']; ?>" 
                                                    data-precio="<?php echo $servicio['precio']; ?>">
                                                <?php echo $servicio['nombre']; ?> - <?php echo formatear_moneda($servicio['precio']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-row cols-3">
                                    <div class="form-group">
                                        <label class="form-label"><i class="fas fa-sort-numeric-up"></i> Cantidad *</label>
                                        <input type="number" class="form-control" name="cantidad" id="cantidad" value="1" min="1" required>
                                        <small class="text-muted" id="stockInfo"></small>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label"><i class="fas fa-dollar-sign"></i> Precio Unit. *</label>
                                        <input type="number" step="0.01" class="form-control" name="precio_unitario" id="precioUnitario" required>
                                        <small class="text-muted">Sugerido: <span id="precioSugerido">-</span></small>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label"><i class="fas fa-calculator"></i> Total</label>
                                        <input type="text" class="form-control" id="precioTotal" readonly style="font-weight: 700; background: var(--bg-light);">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-sticky-note"></i> Descripción/Notas</label>
                                    <textarea class="form-control" name="descripcion" rows="3" placeholder="Añade notas o comentarios sobre esta venta..."></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-check-circle"></i> Registrar Venta
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="card" style="margin-top: 25px;">
                        <div class="card-header">
                            <h5><i class="fas fa-history"></i> Últimas Ventas</h5>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-hashtag"></i> Nº</th>
                                            <th><i class="fas fa-calendar"></i> Fecha</th>
                                            <th><i class="fas fa-user"></i> Cliente</th>
                                            <th><i class="fas fa-box"></i> Item</th>
                                            <th><i class="fas fa-tag"></i> Tipo</th>
                                            <th><i class="fas fa-money-bill-wave"></i> Total</th>
                                            <th style="text-align: center;"><i class="fas fa-cog"></i> Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($ultimas_ventas)): ?>
                                        <tr>
                                            <td colspan="7" style="text-align: center; padding: 50px 20px;">
                                                <i class="fas fa-inbox" style="font-size: 48px; color: #cbd5e0; margin-bottom: 15px; display: block;"></i>
                                                <p style="color: var(--text-muted); margin: 0; font-weight: 500;">No hay ventas registradas aún</p>
                                                <p style="color: var(--text-muted); margin: 5px 0 0 0; font-size: 0.875rem;">Las ventas aparecerán aquí cuando las registres</p>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($ultimas_ventas as $venta): ?>
                                        <tr>
                                            <td>
                                                <strong style="color: var(--gold-accent); font-weight: 700;">
                                                    #<?php echo str_pad($venta['id'], 6, '0', STR_PAD_LEFT); ?>
                                                </strong>
                                            </td>
                                            <td>
                                                <div style="font-size: 0.875rem;">
                                                    <div style="font-weight: 600; color: var(--text-dark);"><?php echo date('d/m/Y', strtotime($venta['fecha_venta'])); ?></div>
                                                    <div style="color: var(--text-muted); font-size: 0.8rem;"><?php echo date('H:i', strtotime($venta['fecha_venta'])); ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 8px;">
                                                    <i class="fas fa-user-circle" style="color: var(--gold-accent); font-size: 1.1rem;"></i>
                                                    <span style="font-weight: 500;"><?php echo $venta['cliente_nombre'] ?: 'Público General'; ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="max-width: 200px; font-weight: 500;">
                                                    <?php echo $venta['tipo'] === 'producto' ? $venta['producto_nombre'] : $venta['servicio_nombre']; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $venta['tipo'] === 'producto' ? 'badge-primary' : 'badge-success'; ?>">
                                                    <i class="fas fa-<?php echo $venta['tipo'] === 'producto' ? 'box' : 'spa'; ?>"></i>
                                                    <?php echo strtoupper($venta['tipo']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong style="color: var(--primary-dark); font-size: 1.05rem; font-weight: 700;">
                                                    <?php echo formatear_moneda($venta['precio_total']); ?>
                                                </strong>
                                            </td>
                                            <td style="text-align: center;">
                                                <a href="generar_nota_venta.php?id=<?php echo $venta['id']; ?>" 
                                                   target="_blank" 
                                                   class="btn btn-info btn-sm"
                                                   title="Ver nota de venta">
                                                    <i class="fas fa-receipt"></i> Nota
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="card">
                        <div class="card-header light">
                            <h5><i class="fas fa-chart-bar"></i> Resumen</h5>
                        </div>
                        <div class="card-body">
                            <div class="info-metric">
                                <div class="info-metric-label">
                                    <i class="fas fa-chart-line"></i>
                                    Ventas del Mes
                                </div>
                                <div class="info-metric-value"><?php echo $ventas_mes; ?></div>
                            </div>

                            <div class="info-metric">
                                <div class="info-metric-label">
                                    <i class="fas fa-money-bill-wave"></i>
                                    Ingresos del Mes
                                </div>
                                <div class="info-metric-value"><?php echo formatear_moneda($ingresos_mes); ?></div>
                            </div>

                            <div style="border-top: 2px solid var(--bg-light); padding-top: 20px; margin-top: 20px;">
                                <h6 style="font-weight: 700; margin-bottom: 15px; color: var(--primary-dark); font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <i class="fas fa-database"></i> Inventario
                                </h6>
                                <div class="info-metric">
                                    <div class="info-metric-label">
                                        <i class="fas fa-box"></i>
                                        Productos
                                    </div>
                                    <div class="info-metric-value"><?php echo count($productos); ?></div>
                                </div>
                                <div class="info-metric">
                                    <div class="info-metric-label">
                                        <i class="fas fa-spa"></i>
                                        Servicios
                                    </div>
                                    <div class="info-metric-value"><?php echo count($servicios); ?></div>
                                </div>
                            </div>

                            <div class="info-box">
                                <div class="info-box-header">
                                    <i class="fas fa-lightbulb"></i>
                                    <h6>Información Útil</h6>
                                </div>
                                <p>✓ Sistema automático de notas de venta</p>
                                <p>✓ Descarga e impresión disponible</p>
                                <p>✓ Actualización automática de stock</p>
                                <p style="margin-bottom: 0;">✓ Historial completo de ventas</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de éxito -->
        <div class="modal" id="modalExito">
            <div class="modal-content">
                <div class="modal-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>¡Venta Registrada!</h3>
                <p>La venta se ha registrado exitosamente en el sistema</p>
                <div class="modal-buttons">
                    <button onclick="verNota()" class="btn btn-primary">
                        <i class="fas fa-file-invoice"></i> Ver Nota
                    </button>
                    <button onclick="cerrarModal()" class="btn btn-info">
                        <i class="fas fa-times"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function() {
        'use strict';
        
        window.VentasApp = window.VentasApp || {};
        VentasApp.ultimaVentaId = null;

        // Referencias a elementos DOM
        const tipoRadios = document.querySelectorAll('.ventas-module [name="tipo"]');
        const divProducto = document.getElementById('divProducto');
        const divServicio = document.getElementById('divServicio');
        const selectProducto = document.getElementById('selectProducto');
        const selectServicio = document.getElementById('selectServicio');
        const precioUnitario = document.getElementById('precioUnitario');
        const precioSugerido = document.getElementById('precioSugerido');
        const stockInfo = document.getElementById('stockInfo');
        const cantidad = document.getElementById('cantidad');
        const precioTotal = document.getElementById('precioTotal');
        const formVenta = document.getElementById('formVenta');
        const modalExito = document.getElementById('modalExito');
        const buscarCliente = document.getElementById('buscarCliente');
        const resultadosClientes = document.getElementById('resultadosClientes');
        const clienteIdInput = document.getElementById('cliente_id');
        const clienteSeleccionado = document.getElementById('clienteSeleccionado');

        // Array de clientes
        const clientes = <?php echo json_encode($clientes); ?>;

        // Buscar clientes
        buscarCliente.addEventListener('input', function() {
            const busqueda = this.value.trim().toLowerCase();
            
            if (busqueda.length === 0) {
                resultadosClientes.classList.remove('show');
                resultadosClientes.innerHTML = '';
                return;
            }
            
            const filtrados = clientes.filter(cliente => {
                const dni = (cliente.dni || '').toLowerCase();
                const nombre = cliente.nombre.toLowerCase();
                return dni.includes(busqueda) || nombre.includes(busqueda);
            });
            
            if (filtrados.length > 0) {
                resultadosClientes.innerHTML = filtrados.map(cliente => `
                    <div class="cliente-item" data-id="${cliente.id}" data-nombre="${cliente.nombre}" data-dni="${cliente.dni || 'Sin DNI'}">
                        <div class="cliente-dni">DNI: ${cliente.dni || 'No registrado'}</div>
                        <div class="cliente-nombre">${cliente.nombre}</div>
                        ${cliente.telefono ? `<div class="cliente-info">📱 ${cliente.telefono}</div>` : ''}
                    </div>
                `).join('');
                resultadosClientes.classList.add('show');
            } else {
                resultadosClientes.innerHTML = '<div class="no-resultados"><i class="fas fa-search"></i> No se encontraron clientes</div>';
                resultadosClientes.classList.add('show');
            }
        });

        // Seleccionar cliente
        resultadosClientes.addEventListener('click', function(e) {
            const item = e.target.closest('.cliente-item');
            if (item) {
                const id = item.dataset.id;
                const nombre = item.dataset.nombre;
                const dni = item.dataset.dni;
                
                clienteIdInput.value = id;
                buscarCliente.value = `${dni} - ${nombre}`;
                clienteSeleccionado.innerHTML = `<i class="fas fa-check-circle" style="color: #059669;"></i> Cliente seleccionado: <strong>${nombre}</strong>`;
                resultadosClientes.classList.remove('show');
            }
        });

        // Cerrar dropdown al hacer clic fuera
        document.addEventListener('click', function(e) {
            if (!buscarCliente.contains(e.target) && !resultadosClientes.contains(e.target)) {
                resultadosClientes.classList.remove('show');
            }
        });

        // Limpiar selección si se borra el input
        buscarCliente.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' || e.key === 'Delete') {
                clienteIdInput.value = '';
                clienteSeleccionado.innerHTML = '';
            }
        });

        // Cambiar entre producto y servicio
        tipoRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'producto') {
                    divProducto.style.display = 'block';
                    divServicio.style.display = 'none';
                    selectProducto.required = true;
                    selectServicio.required = false;
                } else {
                    divProducto.style.display = 'none';
                    divServicio.style.display = 'block';
                    selectProducto.required = false;
                    selectServicio.required = true;
                }
                precioUnitario.value = '';
                precioSugerido.textContent = '-';
                stockInfo.textContent = '';
                precioTotal.value = '';
            });
        });

        // Actualizar precio cuando se selecciona producto
        selectProducto.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const precio = option.dataset.precio;
            const stock = option.dataset.stock;
            
            if (precio) {
                precioUnitario.value = precio;
                precioSugerido.textContent = 'S/ ' + parseFloat(precio).toFixed(2);
                stockInfo.textContent = '📦 Stock: ' + stock + ' unidades';
                calcularTotal();
            } else {
                precioUnitario.value = '';
                precioSugerido.textContent = '-';
                stockInfo.textContent = '';
                precioTotal.value = '';
            }
        });

        // Actualizar precio cuando se selecciona servicio
        selectServicio.addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const precio = option.dataset.precio;
            
            if (precio) {
                precioUnitario.value = precio;
                precioSugerido.textContent = 'S/ ' + parseFloat(precio).toFixed(2);
                calcularTotal();
            } else {
                precioUnitario.value = '';
                precioSugerido.textContent = '-';
                precioTotal.value = '';
            }
        });

        // Calcular total
        function calcularTotal() {
            const cant = parseFloat(cantidad.value) || 0;
            const precioUnit = parseFloat(precioUnitario.value) || 0;
            const total = cant * precioUnit;
            precioTotal.value = 'S/ ' + total.toFixed(2);
        }

        cantidad.addEventListener('input', calcularTotal);
        precioUnitario.addEventListener('input', calcularTotal);

        // Enviar formulario
        formVenta.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const tipo = formData.get('tipo');
            
            if (tipo === 'servicio') {
                formData.set('item_id', selectServicio.value);
            }
            
            const itemId = formData.get('item_id');
            if (!itemId) {
                alert('⚠️ Por favor selecciona un ' + (tipo === 'producto' ? 'producto' : 'servicio'));
                return;
            }
            
            const btnSubmit = this.querySelector('button[type="submit"]');
            const btnOriginalText = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            
            fetch('ventass.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = btnOriginalText;
                
                if (data.success) {
                    VentasApp.ultimaVentaId = data.venta_id;
                    VentasApp.mostrarModal();
                    formVenta.reset();
                    precioTotal.value = '';
                    precioSugerido.textContent = '-';
                    stockInfo.textContent = '';
                    clienteSeleccionado.innerHTML = '';
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = btnOriginalText;
                console.error('Error:', error);
                alert('❌ Error al procesar la venta. Por favor intenta nuevamente.');
            });
        });

        // Funciones del modal
        VentasApp.mostrarModal = function() {
            modalExito.classList.add('show');
        };

        VentasApp.cerrarModal = function() {
            modalExito.classList.remove('show');
        };

        VentasApp.verNota = function() {
            if (VentasApp.ultimaVentaId) {
                window.open('generar_nota_venta.php?id=' + VentasApp.ultimaVentaId, '_blank');
                VentasApp.cerrarModal();
            }
        };

        // Exponer funciones globalmente
        window.mostrarModal = VentasApp.mostrarModal;
        window.cerrarModal = VentasApp.cerrarModal;
        window.verNota = VentasApp.verNota;

        // Event listeners del modal
        modalExito.addEventListener('click', function(e) {
            if (e.target === this) {
                VentasApp.cerrarModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                VentasApp.cerrarModal();
            }
        });

        console.log('%c✓ Sistema de Ventas Cargado', 'color: #c9a961; font-weight: bold; font-size: 14px;');
    })();
    </script>
</body>
</html>