<?php
require_once 'verificar_permisos.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();

// Configuración de proyectos y bases de datos
$proyectos_config = [
   'victor' => [
        'nombre' => 'Proyecto Victor',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_victor',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_victor'
    ],
    'hogar' => [
        'nombre' => 'Proyecto Hogar',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hogar',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_hogar'
    ],
    'aurora' => [
        'nombre' => 'Proyecto Aurora',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_aurora',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_aurora'
    ],
    'colina' => [
        'nombre' => 'Proyecto Colina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_colina',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_colina'
    ]
];

// Variables globales
$conn = null;
$embedded = isset($_GET['embedded']);
$proyecto_actual = isset($_GET['proyecto']) ? $_GET['proyecto'] : 'todos';
$asesor_filtro = isset($_GET['asesor']) ? $_GET['asesor'] : '';
$estado_filtro = isset($_GET['estado_pago']) ? $_GET['estado_pago'] : '';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : date('Y-m-d');
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : date('Y-m-d', strtotime('+30 days'));

// Función para conectar a la base de datos del proyecto seleccionado
function conectarProyecto($proyecto_key, $proyectos_config) {
    if (!isset($proyectos_config[$proyecto_key])) {
        return null;
    }
    
    $config = $proyectos_config[$proyecto_key];
    
    try {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if ($conn->connect_error) {
            throw new Exception("Error de conexión: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8");
        return $conn;
        
    } catch (Exception $e) {
        return null;
    }
}

// Función para obtener asesores del proyecto
function obtenerAsesores($proyectos_config, $proyecto_key = 'todos') {
    $asesores = [];

    $primera_bd = array_key_first($proyectos_config);
    $conn = conectarProyecto($primera_bd, $proyectos_config);
    
    if ($conn) {
        $check = $conn->query("SHOW TABLES LIKE 'usuarios'");
        if ($check && $check->num_rows > 0) {
            $sql = "SELECT DISTINCT nombre
                    FROM usuarios
                    WHERE rol = 'asesor'
                    ORDER BY nombre";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $asesores[] = $row['nombre'];
                }
            }
        }
        $conn->close();
    }
    
    return $asesores;
}
// Función para obtener clientes con próximos vencimientos
function obtenerProximosVencimientos($proyectos_config, $proyecto_key, $asesor_filtro, $fecha_desde, $fecha_hasta) {
    $clientes = [];
    
    if ($proyecto_key === 'todos') {
        foreach ($proyectos_config as $key => $config) {
            $conn = conectarProyecto($key, $proyectos_config);
            if ($conn) {
                $clientes_proyecto = obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $config['nombre']);
                $clientes = array_merge($clientes, $clientes_proyecto);
                $conn->close();
            }
        }
    } else {
        $conn = conectarProyecto($proyecto_key, $proyectos_config);
        if ($conn) {
            $clientes = obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $proyectos_config[$proyecto_key]['nombre']);
            $conn->close();
        }
    }
    
usort($clientes, function($a, $b) {
    $fecha_a = $a['proxima_fecha'] ? strtotime($a['proxima_fecha']) : 0;
    $fecha_b = $b['proxima_fecha'] ? strtotime($b['proxima_fecha']) : 0;
    return $fecha_a - $fecha_b;
});
    
    return $clientes;
}

function asegurarColumnaFechaLimite($conn) {
    $r = $conn->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'fecha_limite_pago'");
    if ($r && $r->fetch_row()[0] == 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN fecha_limite_pago DATE NULL");
    }
}

function obtenerClientesProyecto($conn, $asesor_filtro, $fecha_desde, $fecha_hasta, $nombre_proyecto) {
    $clientes = [];

    if (!$conn) return $clientes;

    asegurarColumnaFechaLimite($conn);
    
    $sql = "SELECT 
                c.id,
                c.nombres,
                c.apellidos,
                c.dni,
                c.manzana,
                c.lote,
                c.telefono,
                c.asesor,
                c.precio_lote,
                c.total_pagado,
                c.cuota_mensual,
                c.estado,
                c.fecha_limite_pago as proxima_fecha,
                p.monto as ultimo_monto,
                p.fecha_pago as ultimo_pago,
                DATEDIFF(c.fecha_limite_pago, CURDATE()) as dias_restantes
            FROM clientes c
            LEFT JOIN (
                SELECT cliente_lote_id, monto, fecha_pago,
                       ROW_NUMBER() OVER (PARTITION BY cliente_lote_id ORDER BY fecha_pago DESC) as rn
                FROM pagos
            ) p ON c.id = p.cliente_lote_id AND p.rn = 1
            WHERE c.estado IN ('financiamiento', 'reservado')
            AND c.fecha_limite_pago BETWEEN ? AND ?";
    
    $params = [$fecha_desde, $fecha_hasta];
    $types = "ss";
    
    if (!empty($asesor_filtro)) {
        $sql .= " AND c.asesor = ?";
        $params[] = $asesor_filtro;
        $types .= "s";
    }
    
    $sql .= " ORDER BY c.fecha_limite_pago ASC, c.asesor ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['proyecto'] = $nombre_proyecto;
            $clientes[] = $row;
        }
        
        $stmt->close();
    }
    
    return $clientes;
}

// Función para obtener pagos vencidos
function obtenerPagosVencidos($proyectos_config, $proyecto_key, $asesor_filtro) {
    $vencidos = [];
    
    if ($proyecto_key === 'todos') {
        foreach ($proyectos_config as $key => $config) {
            $conn = conectarProyecto($key, $proyectos_config);
            if ($conn) {
                $vencidos_proyecto = obtenerVencidosProyecto($conn, $asesor_filtro, $config['nombre']);
                $vencidos = array_merge($vencidos, $vencidos_proyecto);
                $conn->close();
            }
        }
    } else {
        $conn = conectarProyecto($proyecto_key, $proyectos_config);
        if ($conn) {
            $vencidos = obtenerVencidosProyecto($conn, $asesor_filtro, $proyectos_config[$proyecto_key]['nombre']);
            $conn->close();
        }
    }
    
usort($vencidos, function($a, $b) {
    $fecha_a = $a['fecha_vencida'] ? strtotime($a['fecha_vencida']) : 0;
    $fecha_b = $b['fecha_vencida'] ? strtotime($b['fecha_vencida']) : 0;
    return $fecha_a - $fecha_b;
});
    
    return $vencidos;
}

function obtenerVencidosProyecto($conn, $asesor_filtro, $nombre_proyecto) {
    $vencidos = [];

    if (!$conn) return $vencidos;

    asegurarColumnaFechaLimite($conn);
    
    $sql = "SELECT 
                c.id,
                c.nombres,
                c.apellidos,
                c.dni,
                c.manzana,
                c.lote,
                c.telefono,
                c.asesor,
                c.precio_lote,
                c.total_pagado,
                c.cuota_mensual,
                c.fecha_limite_pago as fecha_vencida,
                p.monto as monto_vencido,
                DATEDIFF(CURDATE(), c.fecha_limite_pago) as dias_vencido
            FROM clientes c
            LEFT JOIN (
                SELECT cliente_lote_id, monto,
                       ROW_NUMBER() OVER (PARTITION BY cliente_lote_id ORDER BY fecha_pago DESC) as rn
                FROM pagos
            ) p ON c.id = p.cliente_lote_id AND p.rn = 1
            WHERE c.estado IN ('financiamiento', 'reservado')
            AND c.fecha_limite_pago IS NOT NULL
            AND c.fecha_limite_pago < CURDATE()";
    
    if (!empty($asesor_filtro)) {
        $sql .= " AND c.asesor = ?";
    }
    
    $sql .= " ORDER BY c.fecha_limite_pago ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if (!empty($asesor_filtro)) {
            $stmt->bind_param("s", $asesor_filtro);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $row['proyecto'] = $nombre_proyecto;
            $vencidos[] = $row;
        }
        
        $stmt->close();
    }
    
    return $vencidos;
}

// Conectar a la base de datos del proyecto seleccionado
// Conectar y obtener datos
$asesores = obtenerAsesores($proyectos_config, $proyecto_actual);
$proximosVencimientos = obtenerProximosVencimientos($proyectos_config, $proyecto_actual, $asesor_filtro, $fecha_desde, $fecha_hasta);
$pagosVencidos = obtenerPagosVencidos($proyectos_config, $proyecto_actual, $asesor_filtro);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fechas de Vencimiento - BC Design</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
            --table-header: #3D1054;
            --table-alt: #f9f5ff;
            --table-hover: #ede8fa;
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
        .bc-header-right { margin-left: auto; display: flex; align-items: center; gap: 10px; }
        .bc-user-info { color: #fff; font-size: .82rem; font-weight: 600; }
        
        /* Stats */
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
        .bc-btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .bc-btn-primary { background: var(--header-bg); }
        .bc-btn-success { background: var(--success); }
        .bc-btn-danger { background: var(--danger); }
        .bc-btn-info { background: var(--info); }
        .bc-btn-small { padding: 5px 10px; font-size: .75rem; }
        
        /* Tables */
        .bc-table-container {
            overflow-x: auto;
            border-radius: 8px;
            border: 1px solid rgba(123,45,139,.14);
        }
        .bc-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .bc-table th {
            background: var(--table-header);
            color: #fff;
            text-transform: uppercase;
            font-size: .68rem;
            padding: 9px 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .bc-table td {
            padding: 9px 12px;
            font-size: .80rem;
            color: var(--text-main);
            border-bottom: 1px solid rgba(123,45,139,.08);
        }
        .bc-table tr:nth-child(even) { background: var(--table-alt); }
        .bc-table tr:nth-child(odd) { background: #fff; }
        .bc-table tr { transition: background 0.2s; border-left: 3px solid transparent; }
        .bc-table tr:hover { background: var(--table-hover); border-left-color: var(--header-bg); }
        
        .bc-badge {
            padding: 3px 8px;
            border-radius: 20px;
            font-size: .70rem;
            font-weight: 700;
            color: #fff;
            display: inline-block;
        }
        .bc-badge.danger { background: var(--danger); }
        .bc-badge.warning { background: var(--warning); }
        .bc-badge.success { background: var(--success); }
        .bc-badge.neutral { background: var(--text-muted); }
        
        .bc-contact-link {
            color: var(--info);
            font-weight: 600;
            text-decoration: none;
        }
        .bc-contact-link:hover { text-decoration: underline; }
        .bc-empty {
            text-align: center;
            padding: 20px;
            color: var(--text-muted);
            font-size: .85rem;
            font-style: italic;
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
                <h1 class="bc-header-title">Inmobiliaria Beatriz Campos</h1>
                <p class="bc-header-sub">Control de Fechas de Pago por Asesor</p>
            </div>
            <div class="bc-header-right">
                <span class="bc-user-info"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['usuario'] ?? ''); ?></span>
                <a href="clientestotales.php" class="bc-btn bc-btn-primary bc-btn-small" style="background: rgba(255,255,255,0.2);"><i class="fas fa-arrow-left"></i> Clientes Totales</a>
            </div>
        </header>
        <?php endif; ?>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</div>
            <form method="GET" action="" class="bc-form">
                <div class="bc-form-group">
                    <label class="bc-form-label">Proyecto</label>
                    <select name="proyecto" class="bc-input" onchange="this.form.submit()">
                        <option value="todos" <?php echo $proyecto_actual == 'todos' ? 'selected' : ''; ?>>🏢 Todos los Proyectos</option>
                        <?php foreach ($proyectos_config as $key => $config): ?>
                            <option value="<?php echo $key; ?>" <?php echo $key == $proyecto_actual ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($config['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bc-form-group">
                    <label class="bc-form-label">Asesor</label>
                    <select name="asesor" class="bc-input">
                        <option value="">Todos los asesores</option>
                        <?php foreach ($asesores as $asesor): ?>
                            <option value="<?php echo htmlspecialchars($asesor); ?>" <?php echo $asesor == $asesor_filtro ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($asesor); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bc-form-group">
                    <label class="bc-form-label">Desde</label>
                    <input type="date" name="fecha_desde" class="bc-input" value="<?php echo $fecha_desde; ?>">
                </div>
                <div class="bc-form-group">
                    <label class="bc-form-label">Hasta</label>
                    <input type="date" name="fecha_hasta" class="bc-input" value="<?php echo $fecha_hasta; ?>">
                </div>
                <div class="bc-form-group full" style="flex-direction: row; gap: 8px;">
                    <button type="submit" class="bc-btn bc-btn-info"><i class="fas fa-search"></i> Filtrar</button>
                    <button type="button" onclick="exportarExcel()" class="bc-btn bc-btn-success"><i class="fas fa-file-excel"></i> Exportar a Excel</button>
                </div>
            </form>
        </div>

        <div class="bc-stats-grid">
            <div class="bc-stat-card danger">
                <div class="bc-stat-label">Pagos Vencidos</div>
                <div class="bc-stat-value"><?php echo count($pagosVencidos); ?></div>
            </div>
            <div class="bc-stat-card warning">
                <div class="bc-stat-label">Próximos Vencimientos</div>
                <div class="bc-stat-value"><?php echo count($proximosVencimientos); ?></div>
            </div>
            <div class="bc-stat-card success">
                <div class="bc-stat-label">Al Día</div>
                <div class="bc-stat-value">
                    <?php 
                    $total_clientes = count($proximosVencimientos) + count($pagosVencidos);
                    $al_dia = max(0, $total_clientes - count($pagosVencidos));
                    echo $al_dia;
                    ?>
                </div>
            </div>
            <div class="bc-stat-card" style="border-top-color: var(--title-color);">
                <div class="bc-stat-label">Proyecto Actual</div>
                <div class="bc-stat-value" style="font-size: 1rem; margin-top: 4px;"><?php echo $proyecto_actual == 'todos' ? 'Todos' : htmlspecialchars($proyectos_config[$proyecto_actual]['nombre']); ?></div>
            </div>
        </div>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-exclamation-triangle" style="color:var(--danger)"></i> Pagos Vencidos (<?php echo count($pagosVencidos); ?>)</div>
            <div class="bc-table-container">
                <?php if (count($pagosVencidos) > 0): ?>
                    <table class="bc-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Lote</th>
                                <th>Asesor</th>
                                <th>Fecha Límite</th>
                                <th>Días Vencido</th>
                                <th>Monto</th>
                                <th>Teléfono</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagosVencidos as $cliente): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></strong><br>
                                        <small style="color: var(--text-muted);">DNI: <?php echo htmlspecialchars($cliente['dni']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cliente['manzana'] . '-' . $cliente['lote']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['asesor']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($cliente['fecha_vencida'])); ?></td>
                                    <td><span class="bc-badge danger"><?php echo $cliente['dias_vencido']; ?> días</span></td>
                                    <td><strong>S/. <?php echo number_format($cliente['monto_vencido'], 2); ?></strong></td>
                                    <td>
                                        <?php if ($cliente['telefono']): ?>
                                            <a href="tel:<?php echo htmlspecialchars($cliente['telefono']); ?>" class="bc-contact-link"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($cliente['telefono']); ?></a>
                                        <?php else: ?>
                                            <span style="color: #bdc3c7;">Sin teléfono</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="bc-empty">🎉 ¡Excelente! No hay pagos vencidos.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="bc-card">
            <div class="bc-card-title"><i class="fas fa-calendar-alt" style="color:var(--warning)"></i> Próximos Vencimientos (<?php echo count($proximosVencimientos); ?>)</div>
            <div class="bc-table-container">
                <?php if (count($proximosVencimientos) > 0): ?>
                    <table class="bc-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Lote</th>
                                <th>Asesor</th>
                                <th>Fecha Límite</th>
                                <th>En</th>
                                <th>Cuota</th>
                                <th>Teléfono</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proximosVencimientos as $cliente): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></strong><br>
                                        <small style="color: var(--text-muted);">DNI: <?php echo htmlspecialchars($cliente['dni']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cliente['manzana'] . '-' . $cliente['lote']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['asesor']); ?></td>
                                    <td>
                                        <?php 
                                        if ($cliente['proxima_fecha']) {
                                            echo date('d/m/Y', strtotime($cliente['proxima_fecha']));
                                        } else {
                                            echo '<span style="color: #bdc3c7;">Sin fecha</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($cliente['dias_restantes'] !== null) {
                                            $dias = $cliente['dias_restantes'];
                                            if ($dias < 0) {
                                                echo '<span class="bc-badge danger">' . abs($dias) . ' días vencido</span>';
                                            } elseif ($dias <= 7) {
                                                echo '<span class="bc-badge warning">' . $dias . ' días</span>';
                                            } else {
                                                echo '<span class="bc-badge success">' . $dias . ' días</span>';
                                            }
                                        } else {
                                            echo '<span style="color: #bdc3c7;">-</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>S/. <?php echo number_format($cliente['cuota_mensual'] ?: 0, 2); ?></td>
                                    <td>
                                        <?php if ($cliente['telefono']): ?>
                                            <a href="tel:<?php echo htmlspecialchars($cliente['telefono']); ?>" class="bc-contact-link"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($cliente['telefono']); ?></a>
                                        <?php else: ?>
                                            <span style="color: #bdc3c7;">Sin teléfono</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="bc-empty">📋 No se encontraron próximos vencimientos en el rango seleccionado.</div>
                <?php endif; ?>
            </div>
        </div>
        
    </div>

    <script>
        // Actualizar automáticamente cada 5 minutos
        setTimeout(function() {
            window.location.reload();
        }, 300000);

        function exportarExcel() {
            const params = new URLSearchParams(window.location.search);
            window.location.href = 'excel_fechas.php?' + params.toString();
        }
    </script>
</body>
</html>
<?php
// Cerrar conexión
if ($conn) {
    $conn->close();
}
?>
