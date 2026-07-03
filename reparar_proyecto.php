<?php
/**
 * Script de reparación de tablas para proyectos dinámicos.
 * Ejecutar UNA VEZ cuando hay errores de columnas faltantes.
 * Eliminar o proteger después de usar.
 */
session_start();
if (!isset($_SESSION['usuario'])) { header('Location: loginguindales.php'); exit(); }
$rol = $_SESSION['rol'] ?? '';
if (!in_array($rol, ['admin','dueño','gerencia','administracion'])) {
    die('Acceso denegado.');
}

$proyectos_dinamicos = [];
if (file_exists(__DIR__ . '/_proyectos_config.php')) {
    $proyectos_dinamicos = include __DIR__ . '/_proyectos_config.php';
}

$resultados = [];

foreach ($proyectos_dinamicos as $key => $cfg) {
    $res = ['key' => $key, 'nombre' => $cfg['nombre'], 'ops' => [], 'errores' => []];

    try {
        $conn = new mysqli('localhost', $cfg['usuario'], $cfg['password'], $cfg['bd']);
        if ($conn->connect_error) {
            $res['errores'][] = 'Conexión fallida: ' . $conn->connect_error;
            $resultados[] = $res;
            continue;
        }
        $conn->set_charset('utf8mb4');

        // ── TABLA lotes ──────────────────────────────────────────
        $chk = $conn->query("SHOW TABLES LIKE 'lotes'");
        if ($chk && $chk->num_rows > 0) {
            // Añadir columna metraje si falta
            $c = $conn->query("SHOW COLUMNS FROM lotes LIKE 'metraje'");
            if ($c && $c->num_rows == 0) {
                if ($conn->query("ALTER TABLE lotes ADD COLUMN metraje DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER lote")) {
                    $res['ops'][] = '✅ lotes: columna <code>metraje</code> añadida';
                } else {
                    $res['errores'][] = '❌ lotes.metraje: ' . $conn->error;
                }
            } else {
                $res['ops'][] = '✔ lotes.metraje ya existe';
            }

            // Añadir columna precio_inicial si falta
            $c = $conn->query("SHOW COLUMNS FROM lotes LIKE 'precio_inicial'");
            if ($c && $c->num_rows == 0) {
                if ($conn->query("ALTER TABLE lotes ADD COLUMN precio_inicial DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER metraje")) {
                    $res['ops'][] = '✅ lotes: columna <code>precio_inicial</code> añadida';
                } else {
                    $res['errores'][] = '❌ lotes.precio_inicial: ' . $conn->error;
                }
            } else {
                $res['ops'][] = '✔ lotes.precio_inicial ya existe';
            }

            // Actualizar enum estado si falta Financiamiento
            $c = $conn->query("SHOW COLUMNS FROM lotes LIKE 'estado'");
            if ($c && $c->num_rows > 0) {
                $r = $c->fetch_assoc();
                if (strpos($r['Type'], 'Financiamiento') === false) {
                    $conn->query("ALTER TABLE lotes MODIFY COLUMN estado ENUM('Libre','Reservado','Financiamiento','Vendido') DEFAULT 'Libre'");
                    $res['ops'][] = '✅ lotes: enum <code>estado</code> actualizado';
                }
            }
        } else {
            // Crear tabla lotes completa
            $conn->query("CREATE TABLE IF NOT EXISTS lotes (
                id INT(11) AUTO_INCREMENT PRIMARY KEY,
                manzana VARCHAR(5) NOT NULL,
                lote INT(11) NOT NULL,
                metraje DECIMAL(10,2) NOT NULL DEFAULT 0,
                precio_inicial DECIMAL(10,2) NOT NULL DEFAULT 0,
                estado ENUM('Libre','Reservado','Financiamiento','Vendido') DEFAULT 'Libre',
                fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $res['ops'][] = '✅ Tabla <code>lotes</code> creada';
        }

        // ── TABLA pagos — columna archivo_comprobante ─────────────
        $chkP = $conn->query("SHOW TABLES LIKE 'pagos'");
        if ($chkP && $chkP->num_rows > 0) {
            $c = $conn->query("SHOW COLUMNS FROM pagos LIKE 'archivo_comprobante'");
            if ($c && $c->num_rows == 0) {
                $conn->query("ALTER TABLE pagos ADD COLUMN archivo_comprobante VARCHAR(255) NULL");
                $res['ops'][] = '✅ pagos: columna <code>archivo_comprobante</code> añadida';
            }
            $c = $conn->query("SHOW COLUMNS FROM pagos LIKE 'cliente_lote_id'");
            if ($c && $c->num_rows == 0) {
                $conn->query("ALTER TABLE pagos ADD COLUMN cliente_lote_id INT DEFAULT NULL");
                $conn->query("ALTER TABLE pagos ADD INDEX(cliente_lote_id)");
                $res['ops'][] = '✅ pagos: columna <code>cliente_lote_id</code> añadida';
            }
        }

        // ── TABLA clientes — columnas extra ───────────────────────
        $chkCli = $conn->query("SHOW TABLES LIKE 'clientes'");
        if ($chkCli && $chkCli->num_rows > 0) {
            $extras = [
                'numero_cuotas'       => 'INT DEFAULT 0',
                'fecha_limite_pago'   => 'DATE NULL',
                'co_titular_nombres'  => 'VARCHAR(100)',
                'co_titular_apellidos'=> 'VARCHAR(100)',
                'co_titular_dni'      => 'VARCHAR(20)',
                'precio_restante'     => 'DECIMAL(10,2) DEFAULT 0',
            ];
            foreach ($extras as $col => $def) {
                $c = $conn->query("SHOW COLUMNS FROM clientes LIKE '$col'");
                if ($c && $c->num_rows == 0) {
                    $conn->query("ALTER TABLE clientes ADD COLUMN $col $def");
                    $res['ops'][] = "✅ clientes: columna <code>$col</code> añadida";
                }
            }
        }

        $conn->close();
    } catch (Exception $e) {
        $res['errores'][] = 'Excepción: ' . $e->getMessage();
    }

    $resultados[] = $res;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reparar Proyectos</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
<div style="max-width:750px;margin:0 auto;">
    <div class="d-flex align-items-center gap-3 mb-4">
        <h2 class="mb-0">🔧 Reparación de tablas</h2>
        <a href="loginguindales.php" class="btn btn-sm btn-outline-secondary ms-auto">← Dashboard</a>
    </div>

    <?php if (empty($proyectos_dinamicos)): ?>
    <div class="alert alert-warning">No hay proyectos dinámicos en <code>_proyectos_config.php</code>.</div>
    <?php else: ?>
    <?php foreach ($resultados as $r): ?>
    <div class="card mb-3">
        <div class="card-header fw-bold">
            <?= htmlspecialchars($r['nombre']) ?> <small class="text-muted">(<?= $r['key'] ?>)</small>
        </div>
        <div class="card-body py-2">
            <?php if ($r['errores']): ?>
            <div class="alert alert-danger py-2 mb-2">
                <?php foreach ($r['errores'] as $e): ?>
                <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php foreach ($r['ops'] as $op): ?>
            <div style="font-size:.88rem;padding:2px 0;"><?= $op ?></div>
            <?php endforeach; ?>
            <?php if (!$r['ops'] && !$r['errores']): ?>
            <span class="text-muted">Sin cambios necesarios.</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="alert alert-success mt-3">
        <strong>✅ Reparación completada.</strong>
        Ahora puedes <a href="nuevolotes.php">abrir el proyecto nuevamente</a>.
        <br><small class="text-muted">Puedes eliminar este archivo <code>reparar_proyecto.php</code> cuando ya no lo necesites.</small>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
