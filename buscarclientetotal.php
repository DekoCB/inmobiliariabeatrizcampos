<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("location: index.php");
    exit;
}

// ── Todas las bases de datos del sistema ─────────────────────
$proyectos = [
    'victor'   => ['nombre' => 'Residencial Victor Campos', 'usuario' => 'u188616411_victor',   'password' => 'Piero2007-',        'bd' => 'u188616411_victor',        'color' => '#e74c3c'],
    'hogar'    => ['nombre' => 'Residencial Mi Hogar',      'usuario' => 'u188616411_hogar',    'password' => 'Piero2007-',        'bd' => 'u188616411_hogar',         'color' => '#e67e22'],
    'aurora'   => ['nombre' => 'Residencial Aurora',        'usuario' => 'u188616411_aurora',   'password' => 'Piero2007-',        'bd' => 'u188616411_aurora',        'color' => '#9b59b6'],
    'colina'   => ['nombre' => 'Residencial La Colina',     'usuario' => 'u188616411_colina',   'password' => 'Piero2007-',        'bd' => 'u188616411_colina',        'color' => '#1abc9c'],
    'bosque'   => ['nombre' => 'Residencial El Bosque',     'usuario' => 'u188616411_bosque',   'password' => 'Piero2007-',        'bd' => 'u188616411_bosque',        'color' => '#27ae60'],
    'amelia'   => ['nombre' => 'Residencial Amelia',        'usuario' => 'u188616411_amelia',   'password' => 'Piero2007-',        'bd' => 'u188616411_amelia',        'color' => '#E91E8C'],
    'veliz'    => ['nombre' => 'Residencial Veliz',         'usuario' => 'u188616411_veliz',    'password' => 'Piero2007-',        'bd' => 'u188616411_veliz',         'color' => '#3498db'],
    'trujillo' => ['nombre' => 'Residencial Trujillo',      'usuario' => 'u188616411_trujillo', 'password' => 'Piero2007-',        'bd' => 'u188616411_trujillo',      'color' => '#f39c12'],
    'ignacio'  => ['nombre' => 'Residencial San Ignacio',   'usuario' => 'u188616411_ignacio',  'password' => 'Piero2007-',        'bd' => 'u188616411_ignacio',       'color' => '#2c3e50'],

];

// ── Búsqueda ─────────────────────────────────────────────────
$query         = trim($_GET['q'] ?? '');
$filtro_proy   = $_GET['proyecto'] ?? '';
$fecha_desde   = $_GET['fecha_desde'] ?? '';
$fecha_hasta   = $_GET['fecha_hasta'] ?? '';
$resultados    = [];
$detalle       = null;
$detalle_key   = $_GET['ver'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_mes    = $_GET['filtro_mes'] ?? '';
$tipo_fecha    = $_GET['tipo_fecha'] ?? 'separacion';
$tipo_fecha_activo = isset($_GET['tipo_fecha']); // usuario eligió modo explícitamente
$filtro_anio_sel = !empty($filtro_mes) ? substr($filtro_mes, 0, 4) : ($_GET['anio'] ?? date('Y'));
$meses_nombres_b = ['01'=>'Ene','02'=>'Feb','03'=>'Mar','04'=>'Abr','05'=>'May','06'=>'Jun','07'=>'Jul','08'=>'Ago','09'=>'Sep','10'=>'Oct','11'=>'Nov','12'=>'Dic'];

$valid_desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_desde);
$valid_hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_hasta);
if ($valid_desde && !$valid_hasta) { $fecha_hasta = $fecha_desde; $valid_hasta = true; }
if ($valid_hasta && !$valid_desde) { $fecha_desde = $fecha_hasta; $valid_desde = true; }
$modo_fecha = $valid_desde && $valid_hasta;

$buscar_activo = strlen($query) >= 2 || $modo_fecha || !empty($filtro_mes) || !empty($filtro_estado) || $tipo_fecha_activo;
$solo_detalle  = !strlen($query) && !$modo_fecha && !$filtro_mes && !$filtro_estado && !$tipo_fecha_activo && !empty($detalle_key);

// ── Estadísticas mensuales para botones de mes ────────────────
$stats_mes_b = [];
foreach ($proyectos as $key => $cfg) {
    if (!empty($filtro_proy) && $filtro_proy !== $key) continue;
    try {
        $connm = new mysqli('localhost', $cfg['usuario'], $cfg['password'], $cfg['bd']);
        if ($connm->connect_error) continue;
        $connm->set_charset("utf8mb4");
        $ay = $connm->real_escape_string($filtro_anio_sel);
        if ($tipo_fecha === 'cancelado') {
            $chkpm = $connm->query("SHOW TABLES LIKE 'pagos'");
            $rm = ($chkpm && $chkpm->num_rows > 0) ? $connm->query("SELECT DATE_FORMAT(p.fecha_pago,'%Y-%m') as mes, COUNT(DISTINCT c.id) as total FROM clientes c INNER JOIN pagos p ON p.cliente_lote_id=c.cliente_lote_id AND p.estado='pagado' WHERE YEAR(p.fecha_pago)='$ay' GROUP BY mes") : false;
        } else {
            $rm = $connm->query("SELECT DATE_FORMAT(fecha_registro,'%Y-%m') as mes, COUNT(*) as total FROM clientes WHERE YEAR(fecha_registro)='$ay' GROUP BY mes");
        }
        if ($rm) while ($r = $rm->fetch_assoc()) {
            $m = $r['mes'];
            $stats_mes_b[$m] = ($stats_mes_b[$m] ?? 0) + (int)$r['total'];
        }
        $connm->close();
    } catch (Exception $e) { continue; }
}

if ($buscar_activo) {
    foreach ($proyectos as $key => $cfg) {
        if (!empty($filtro_proy) && $filtro_proy !== $key) continue;
        try {
            $conn = new mysqli('localhost', $cfg['usuario'], $cfg['password'], $cfg['bd']);
            if ($conn->connect_error) continue;
            $conn->set_charset("utf8mb4");

            // ── Condiciones extra (estado + mes) ──────────────
            $extra = '';
            if (!empty($filtro_estado) && in_array(strtolower($filtro_estado), ['reservado','financiamiento','contado','desistido'])) {
                $fe = strtolower($filtro_estado);
                $extra .= " AND LOWER(TRIM(estado))='$fe'";
            }
            if (!empty($filtro_mes)) {
                $fm = $conn->real_escape_string($filtro_mes);
                if ($tipo_fecha === 'cancelado') {
                    $chkp = $conn->query("SHOW TABLES LIKE 'pagos'");
                    if ($chkp && $chkp->num_rows > 0) {
                        $extra .= " AND (EXISTS (SELECT 1 FROM pagos p WHERE p.cliente_lote_id=clientes.cliente_lote_id AND p.estado='pagado' AND DATE_FORMAT(p.fecha_pago,'%Y-%m')='$fm') OR (LOWER(TRIM(estado))='contado' AND DATE_FORMAT(fecha_registro,'%Y-%m')='$fm'))";
                    }
                } else {
                    $extra .= " AND DATE_FORMAT(fecha_registro,'%Y-%m')='$fm'";
                }
            }

            if ($modo_fecha && strlen($query) < 2) {
                $stmt = $conn->prepare("SELECT * FROM clientes WHERE DATE(fecha_registro) BETWEEN ? AND ?$extra ORDER BY fecha_registro ASC, nombres ASC");
                $stmt->bind_param("ss", $fecha_desde, $fecha_hasta);
                $stmt->execute();
                $res = $stmt->get_result();
            } elseif ($modo_fecha) {
                $q = '%' . $query . '%';
                $stmt = $conn->prepare("SELECT * FROM clientes
                    WHERE DATE(fecha_registro) BETWEEN ? AND ?
                      AND (nombres LIKE ? OR apellidos LIKE ? OR dni LIKE ?
                           OR CONCAT(nombres,' ',apellidos) LIKE ?
                           OR manzana LIKE ? OR lote LIKE ? OR telefono LIKE ?)
                    $extra ORDER BY fecha_registro ASC, nombres ASC");
                $stmt->bind_param("sssssssss", $fecha_desde, $fecha_hasta, $q, $q, $q, $q, $q, $q, $q);
                $stmt->execute();
                $res = $stmt->get_result();
            } elseif ($tipo_fecha_activo && empty($filtro_mes) && strlen($query) < 2 && !$modo_fecha) {
                // Modo tipo_fecha sin mes específico — todos del año seleccionado
                $ay2 = $conn->real_escape_string($filtro_anio_sel);
                if ($tipo_fecha === 'cancelado') {
                    $chkpc = $conn->query("SHOW TABLES LIKE 'pagos'");
                    if ($chkpc && $chkpc->num_rows > 0) {
                        $res = $conn->query("SELECT * FROM clientes WHERE (cliente_lote_id IN (SELECT cliente_lote_id FROM pagos WHERE estado='pagado' AND YEAR(fecha_pago)='$ay2') OR (LOWER(TRIM(estado))='contado' AND YEAR(fecha_registro)='$ay2'))$extra ORDER BY fecha_registro DESC LIMIT 300");
                    } else {
                        $res = $conn->query("SELECT * FROM clientes WHERE LOWER(TRIM(estado))='contado' AND YEAR(fecha_registro)='$ay2'$extra ORDER BY fecha_registro DESC LIMIT 300");
                    }
                } else {
                    $res = $conn->query("SELECT * FROM clientes WHERE YEAR(fecha_registro)='$ay2'$extra ORDER BY fecha_registro DESC LIMIT 300");
                }
            } elseif (!empty($extra) && strlen($query) < 2) {
                // Solo filtros de estado sin texto ni fechas
                $res = $conn->query("SELECT * FROM clientes WHERE 1=1$extra ORDER BY fecha_registro DESC");
            } else {
                $q = $conn->real_escape_string($query);
                $sql = "SELECT * FROM clientes
                        WHERE (nombres LIKE '%$q%'
                           OR apellidos LIKE '%$q%'
                           OR dni LIKE '%$q%'
                           OR CONCAT(nombres,' ',apellidos) LIKE '%$q%'
                           OR manzana LIKE '%$q%'
                           OR lote LIKE '%$q%'
                           OR telefono LIKE '%$q%')
                        $extra ORDER BY fecha_registro DESC LIMIT 100";
                $res = $conn->query($sql);
            }

            if ($res) {
                while ($r = $res->fetch_assoc()) {
                    $r['_proyecto_key']    = $key;
                    $r['_proyecto_nombre'] = $cfg['nombre'];
                    $r['_proyecto_color']  = $cfg['color'];
                    $resultados[] = $r;
                }
            }
            $conn->close();
        } catch (Exception $e) { continue; }
    }
}

// ── Detalle de cliente específico ────────────────────────────
if (!empty($detalle_key) && strpos($detalle_key, ':') !== false) {
    [$det_proy, $det_id] = explode(':', $detalle_key, 2);
    $det_id = (int)$det_id;
    if (isset($proyectos[$det_proy]) && $det_id > 0) {
        $cfg = $proyectos[$det_proy];
        try {
            $conn = new mysqli('localhost', $cfg['usuario'], $cfg['password'], $cfg['bd']);
            if (!$conn->connect_error) {
                $conn->set_charset("utf8mb4");
                // Datos del cliente
                $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
                $stmt->bind_param("i", $det_id);
                $stmt->execute();
                $det_res = $stmt->get_result();
                if ($det_res->num_rows > 0) {
                    $detalle = $det_res->fetch_assoc();
                    $detalle['_proyecto_key']    = $det_proy;
                    $detalle['_proyecto_nombre'] = $cfg['nombre'];
                    $detalle['_proyecto_color']  = $cfg['color'];

                    // Historial de pagos
                    $detalle['_pagos'] = [];
                    $check = $conn->query("SHOW TABLES LIKE 'pagos'");
                    if ($check && $check->num_rows > 0) {
                        $sp = $conn->prepare("SELECT * FROM pagos WHERE cliente_lote_id = ? ORDER BY fecha_pago DESC");
                        $sp->bind_param("i", $det_id);
                        $sp->execute();
                        $pres = $sp->get_result();
                        while ($p = $pres->fetch_assoc()) $detalle['_pagos'][] = $p;
                        $sp->close();
                    }

                    // Documentos
                    $detalle['_documentos'] = [];
                    $chkDoc = $conn->query("SHOW TABLES LIKE 'documentos_cliente'");
                    // Documentos subidos desde subirdocumento.php
                    $detalle['_docs_subidos'] = [];
                    $chkDoc2 = $conn->query("SHOW TABLES LIKE 'documentos_clientes'");
                    if ($chkDoc2 && $chkDoc2->num_rows > 0) {
                        $sd2 = $conn->prepare("SELECT * FROM documentos_clientes WHERE cliente_id = ? ORDER BY fecha_subida DESC");
                        $sd2->bind_param("i", $det_id);
                        $sd2->execute();
                        $dres2 = $sd2->get_result();
                        while ($d2 = $dres2->fetch_assoc()) $detalle['_docs_subidos'][] = $d2;
                        $sd2->close();
                    }
                    if ($chkDoc && $chkDoc->num_rows > 0) {
                        $sd = $conn->prepare("SELECT * FROM documentos_cliente WHERE cliente_id = ? ORDER BY fecha_subida DESC");
                        $sd->bind_param("i", $det_id);
                        $sd->execute();
                        $dres = $sd->get_result();
                        while ($d = $dres->fetch_assoc()) $detalle['_documentos'][] = $d;
                        $sd->close();
                    }
                }
                $stmt->close();
                $conn->close();
            }
        } catch (Exception $e) {}
    }
}

// ── Helpers ───────────────────────────────────────────────────
function fmt($v, $d=2) { return number_format(floatval($v), $d, '.', ','); }
function estadoBadge($e) {
    $e = strtolower(trim($e));
    return match($e) {
        'financiamiento' => ['#d1ecf1','#0c5460','Financiamiento'],
        'contado'        => ['#d4edda','#155724','Al Contado'],
        'desistido'      => ['#f8d7da','#721c24','Desistido'],
        default          => ['#fff3cd','#856404', ucfirst($e)],
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Buscar Cliente — Beatriz Campos Inmobiliaria</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="bc-design.css">
<style>
:root {
    --pink:#E91E8C; --pink2:#D91E6C; --dark:#1e293b;
}
body { background:#160238 !important; min-height:100vh; font-family:'Inter','Segoe UI',sans-serif; padding:0; margin:0; }

/* ── Search Hero — card flotante sticky ── */
.search-hero {
    background: #fff;
    border-radius: 16px;
    padding: 18px 20px 14px;
    box-shadow: 0 6px 28px rgba(0,0,0,.16), 0 2px 8px rgba(123,45,139,.12);
    margin: 14px 14px 12px;
    border: 1px solid rgba(123,45,139,0.16);
    position: sticky;
    top: 0;
    z-index: 100;
}
.sh-title { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
.sh-icon { background:linear-gradient(135deg,#7B2D8B,#E91E8C); border-radius:8px; width:34px; height:34px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.sh-icon i { color:#fff; font-size:.85rem; }
.sh-title h1 { font-size:1rem; font-weight:800; color:#1e293b; margin:0; }
.sh-title p { color:#94a3b8; font-size:.75rem; margin:0; }
.sh-main { display:flex; align-items:center; background:#f8f5ff; border:1.5px solid rgba(123,45,139,.20); border-radius:9px; overflow:hidden; margin-bottom:10px; transition:.2s; }
.sh-main:focus-within { border-color:#7B2D8B; box-shadow:0 0 0 3px rgba(123,45,139,.08); }
.sh-main-icon { padding:0 10px 0 14px; color:#bbb; font-size:.85rem; }
.sh-main input { flex:1; border:none; background:transparent; padding:10px 6px; font-size:.88rem; font-family:'Inter',sans-serif; outline:none; color:#1e293b; }
.sh-main input::placeholder { color:#bbb; }
.btn-search { background:linear-gradient(135deg,#7B2D8B,#E91E8C); color:#fff; border:none; border-radius:0 7px 7px 0; padding:0 20px; height:42px; font-size:.84rem; font-weight:700; cursor:pointer; white-space:nowrap; font-family:'Inter',sans-serif; transition:.2s; }
.btn-search:hover { filter:brightness(1.08); }
.sh-filters { display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-bottom:10px; }
.sh-date { border:1.5px solid rgba(123,45,139,.18); border-radius:7px; padding:6px 8px; font-size:.8rem; background:#fff; color:#1e293b; outline:none; cursor:pointer; font-family:'Inter',sans-serif; }
.sh-date:focus { border-color:#7B2D8B; }
.sh-sep { color:#ccc; font-size:.8rem; }
.sh-divider { width:1px; height:22px; background:#e2e8f0; flex-shrink:0; }
.sh-select { border:1.5px solid rgba(123,45,139,.18); border-radius:7px; padding:6px 8px; font-size:.8rem; background:#fff; color:#1e293b; outline:none; font-family:'Inter',sans-serif; }
.sh-select:focus { border-color:#7B2D8B; outline:none; }
.sh-btn-today { color:#3498db; font-size:.78rem; text-decoration:none; padding:5px 10px; border-radius:6px; border:1px solid #dbeafe; background:#eff6ff; white-space:nowrap; }
.sh-btn-today:hover { background:#dbeafe; }
.sh-btn-clear { color:#e74c3c; font-size:.78rem; text-decoration:none; padding:5px 10px; border-radius:6px; border:1px solid #fee2e2; background:#fff5f5; white-space:nowrap; }
.sh-btn-clear:hover { background:#fee2e2; color:#c0392b; }
.sh-months-box { background:#f8f5ff; border-radius:8px; padding:10px 12px; border:1px solid rgba(123,45,139,.12); }
.sh-months-top { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:8px; }
.sh-months-label { font-size:.73rem; font-weight:700; color:#7B2D8B; text-transform:uppercase; letter-spacing:.5px; display:flex; align-items:center; gap:5px; }
.sh-badge-mes { background:#E91E8C; color:#fff; border-radius:10px; padding:2px 9px; font-size:.72rem; font-weight:600; }
.sh-toggle { display:flex; border-radius:6px; overflow:hidden; border:1px solid rgba(123,45,139,.20); font-size:.73rem; }
.sh-toggle a { padding:3px 10px; text-decoration:none; color:#7B2D8B; background:#fff; transition:.15s; }
.sh-toggle a.on { background:#E91E8C; color:#fff; }
.sh-toggle a:hover:not(.on) { background:#ede8ff; }
.sh-years { display:flex; gap:3px; }
.sh-years a { padding:3px 8px; border-radius:5px; text-decoration:none; font-size:.73rem; font-weight:600; color:#555; background:#fff; border:1px solid #e2e8f0; transition:.15s; }
.sh-years a.on { background:#E91E8C; color:#fff; border-color:#E91E8C; }
.sh-pills { display:flex; flex-wrap:wrap; gap:5px; }
.sh-pill { display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:16px; font-size:.75rem; text-decoration:none; font-family:'Inter',sans-serif; font-weight:500; transition:.15s; }
.sh-pill.on { background:#E91E8C; color:#fff; }
.sh-pill.data { border:1.5px solid #E91E8C; color:#E91E8C; background:#fff; }
.sh-pill.none { background:#f0f0f0; color:#ccc; pointer-events:none; opacity:.5; }
.sh-pill-n { background:rgba(0,0,0,.15); color:inherit; border-radius:8px; padding:0 5px; font-size:.65rem; line-height:1.4; }
.sh-pill.on .sh-pill-n { background:rgba(255,255,255,.35); }
.sh-pill.data .sh-pill-n { background:#E91E8C; color:#fff; }

/* ── Results ── */
.results-wrap { display:grid; gap:12px; }
.result-card { background:#fff; border-radius:14px; padding:16px 20px; box-shadow:0 4px 20px rgba(0,0,0,.13), 0 1px 4px rgba(123,45,139,.08); cursor:pointer; transition:transform .2s, box-shadow .2s; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border:1px solid rgba(123,45,139,0.12); border-left:5px solid var(--pink); }
.result-card:hover { transform:translateY(-4px); box-shadow:0 12px 32px rgba(0,0,0,.18), 0 2px 8px rgba(123,45,139,.14); }
.result-card.active { background:#fef8fc; border-left-color:#7B2D8B; box-shadow:0 8px 28px rgba(123,45,139,.18); }
.rc-name { font-size:.95rem; font-weight:700; color:#1e293b; }
.rc-meta { font-size:.80rem; color:#64748b; margin-top:2px; }
.rc-badges { display:flex; gap:5px; flex-wrap:wrap; align-items:center; }
.badge-proy { padding:2px 10px; border-radius:20px; font-size:.70rem; font-weight:600; color:#fff; }
.badge-estado { padding:2px 9px; border-radius:20px; font-size:.70rem; font-weight:600; }
.rc-monto { text-align:right; }
.rc-monto strong { font-size:.95rem; color:#1e293b; font-weight:700; }
.rc-monto small { display:block; color:#94a3b8; font-size:.73rem; }

/* ── Detail Panel ── */
.detail-panel { background:#fff; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,.08); overflow:hidden; margin-top:10px; border:1px solid rgba(123,45,139,0.15); }
.dp-header { background:linear-gradient(135deg,#7B2D8B 0%,#4A1A57 55%,var(--pink) 100%); color:#fff; padding:16px 20px; }
.dp-header h2 { font-size:1.15rem; font-weight:700; margin:0 0 2px; }
.dp-header .sub { opacity:.85; font-size:.82rem; }
.dp-body { padding:18px 20px; }
.dp-section { margin-bottom:18px; }
.dp-section-title { font-weight:700; color:#1e293b; font-size:.86rem; border-bottom:1.5px solid #f1f5f9; padding-bottom:6px; margin-bottom:12px; display:flex; align-items:center; gap:7px; }
.info-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(165px,1fr)); gap:10px; }
.info-item label { display:block; font-size:.68rem; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; margin-bottom:2px; }
.info-item span { font-weight:600; color:#1e293b; font-size:.85rem; }

/* ── Progress bar ── */
.progress-section { background:#f8f9fc; border-radius:8px; padding:14px 16px; margin-bottom:14px; border:1px solid #e9ecef; }
.prog-labels { display:flex; justify-content:space-between; margin-bottom:8px; font-size:.82rem; }
.progress { height:10px; border-radius:8px; background:#e9ecef; }
.progress-bar { border-radius:8px; transition:width 1s ease; background:linear-gradient(90deg,#7B2D8B,#E91E8C) !important; }
.prog-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:14px; text-align:center; }
.prog-stat label { font-size:.7rem; text-transform:uppercase; color:#94a3b8; display:block; }
.prog-stat strong { font-size:1rem; color:#1e293b; }

/* ── Pagos table ── */
.pagos-table { width:100%; border-collapse:collapse; font-size:.84rem; }
.pagos-table th { background:linear-gradient(135deg,#7B2D8B,#D91E6C); color:#fff; padding:9px 12px; text-align:left; font-size:.74rem; text-transform:uppercase; letter-spacing:.5px; }
.pagos-table td { padding:9px 12px; border-bottom:1px solid #f1f5f9; }
.pagos-table tr:hover td { background:#fef8fc; }
.pagos-table .monto-cell { font-weight:700; color:var(--dark); }
.no-data { text-align:center; color:#aaa; padding:30px; }
.no-data i { font-size:2.5rem; margin-bottom:10px; display:block; }

/* ── Estado badge ── */
.pago-estado { padding:3px 10px; border-radius:10px; font-size:.75rem; font-weight:600; }
.pe-pagado    { background:#d4edda; color:#155724; }
.pe-pendiente { background:#fff3cd; color:#856404; }
.pe-vencido   { background:#f8d7da; color:#721c24; }

.count-badge { background:var(--pink); color:#fff; border-radius:20px; padding:2px 10px; font-size:.78rem; margin-left:8px; }

/* ── Empty state ── */
.empty-state { text-align:center; padding:28px 20px; background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,.12); border:1px solid rgba(123,45,139,0.14); }
.empty-state i { font-size:2rem; color:#e2e8f0; margin-bottom:8px; display:block; }
.empty-state h3 { color:#94a3b8; font-weight:500; font-size:.92rem; margin-bottom:4px; }

/* ── Fecha mode table ── */
.fecha-table-wrap { background:#fff; border-radius:12px; box-shadow:0 1px 8px rgba(0,0,0,.07); overflow:hidden; border:1px solid rgba(123,45,139,0.14); }
.fecha-table-header { background:linear-gradient(135deg,#7B2D8B 0%,#4A1A57 55%,var(--pink) 100%); color:#fff; padding:13px 18px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
.fecha-table-header h4 { margin:0; font-size:.95rem; font-weight:700; }
.ft { width:100%; border-collapse:collapse; font-size:.81rem; }
.ft thead th { background:linear-gradient(135deg,#7B2D8B,#D91E6C); color:#fff; padding:8px 10px; text-align:left; font-size:.71rem; text-transform:uppercase; letter-spacing:.4px; white-space:nowrap; position:sticky; top:0; }
.ft tbody td { padding:7px 10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.ft tbody tr:hover td { background:#faf5ff; }
.ft tbody tr:nth-child(even) td { background:#fafafa; }
.ft tbody tr:nth-child(even):hover td { background:#faf5ff; }
.ft .td-nombre { font-weight:700; color:var(--dark); white-space:nowrap; }
.ft .td-saldo-ok { color:#27ae60; font-weight:700; }
.ft .td-saldo-pend { color:var(--pink); font-weight:700; }
.ft .td-monto { font-weight:600; white-space:nowrap; }
.ft-summary { display:flex; gap:20px; flex-wrap:wrap; padding:12px 18px; background:#f8f9fa; border-top:1.5px solid #eee; font-size:.83rem; }
.ft-sum-item label { color:#888; font-size:.73rem; text-transform:uppercase; display:block; }
.ft-sum-item strong { color:var(--dark); font-size:.95rem; }

/* ── Responsive ── */
@media(max-width:600px){
    .search-hero { padding:14px 12px; }
    .info-grid { grid-template-columns:1fr 1fr; }
    .prog-stats { grid-template-columns:1fr 1fr; }
}
</style>
</head>
<body>
<div class="container-fluid" style="max-width:100%;padding:0 0 20px;">

    <?php if (!$solo_detalle): ?>
    <!-- ── Search Hero ── -->
    <div class="search-hero">
        <div class="sh-title">
            <div class="sh-icon"><i class="fas fa-search"></i></div>
            <div>
                <h1>Buscar Cliente</h1>
                <p>Todos los proyectos · nombre, DNI, teléfono, lote</p>
            </div>
        </div>

        <form method="GET" action="" id="searchForm">
            <?php if (!empty($detalle_key)): ?>
            <input type="hidden" name="ver" value="<?= htmlspecialchars($detalle_key) ?>">
            <?php endif; ?>

            <!-- Input principal -->
            <div class="sh-main">
                <i class="fas fa-search sh-main-icon"></i>
                <input type="text" name="q" id="searchInput"
                       value="<?= htmlspecialchars($query) ?>"
                       placeholder="Nombre, apellido, DNI, teléfono o lote..."
                       autofocus autocomplete="off">
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Buscar</button>
            </div>

            <!-- Filtros secundarios -->
            <div class="sh-filters">
                <input type="date" name="fecha_desde" value="<?= htmlspecialchars($fecha_desde) ?>" class="sh-date" title="Desde">
                <span class="sh-sep">→</span>
                <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($fecha_hasta) ?>" class="sh-date" title="Hasta">
                <div class="sh-divider"></div>
                <select name="proyecto" class="sh-select">
                    <option value="">Todos los proyectos</option>
                    <?php foreach ($proyectos as $k => $p): ?>
                    <option value="<?= $k ?>" <?= $filtro_proy===$k?'selected':'' ?>><?= $p['nombre'] ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="estado" class="sh-select">
                    <option value="">Todos los estados</option>
                    <option value="reservado"      <?= $filtro_estado==='reservado'?'selected':'' ?>>Reservado</option>
                    <option value="financiamiento" <?= $filtro_estado==='financiamiento'?'selected':'' ?>>Financiamiento</option>
                    <option value="contado"        <?= $filtro_estado==='contado'?'selected':'' ?>>Al Contado</option>
                    <option value="desistido"      <?= $filtro_estado==='desistido'?'selected':'' ?>>Desistido</option>
                </select>
                <a href="?fecha_desde=<?= date('Y-m-d') ?>&fecha_hasta=<?= date('Y-m-d') ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>" class="sh-btn-today">
                    <i class="fas fa-calendar-day fa-xs"></i> Hoy
                </a>
                <?php if ($query || $fecha_desde || $fecha_hasta || $filtro_estado || $filtro_mes): ?>
                <a href="buscarclientetotal.php" class="sh-btn-clear">
                    <i class="fas fa-times fa-xs"></i> Limpiar
                </a>
                <?php endif; ?>
            </div>

            <!-- Filtro por mes -->
            <div class="sh-months-box">
                <div class="sh-months-top">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="sh-months-label"><i class="fas fa-calendar-alt"></i> Por mes</span>
                        <?php if (!empty($filtro_mes)): ?>
                        <span class="sh-badge-mes">
                            <?= ['01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'][substr($filtro_mes,5,2)] ?? $filtro_mes ?> <?= substr($filtro_mes,0,4) ?>
                        </span>
                        <?php endif; ?>
                        <div class="sh-toggle">
                            <a href="?q=<?= urlencode($query) ?>&fecha_desde=<?= urlencode($fecha_desde) ?>&fecha_hasta=<?= urlencode($fecha_hasta) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&filtro_mes=<?= urlencode($filtro_mes) ?>&anio=<?= urlencode($filtro_anio_sel) ?>&tipo_fecha=separacion" class="<?= $tipo_fecha!=='cancelado'?'on':'' ?>">Separación</a>
                            <a href="?q=<?= urlencode($query) ?>&fecha_desde=<?= urlencode($fecha_desde) ?>&fecha_hasta=<?= urlencode($fecha_hasta) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&filtro_mes=<?= urlencode($filtro_mes) ?>&anio=<?= urlencode($filtro_anio_sel) ?>&tipo_fecha=cancelado" class="<?= $tipo_fecha==='cancelado'?'on':'' ?>">Cancelado</a>
                        </div>
                    </div>
                    <div class="sh-years">
                        <?php for ($y=(int)date('Y'); $y>=(int)date('Y')-2; $y--): ?>
                        <a href="?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&anio=<?= $y ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>" class="<?= (int)$filtro_anio_sel===$y?'on':'' ?>"><?= $y ?></a>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="sh-pills">
                    <a href="buscarclientetotal.php?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>" class="sh-pill <?= empty($filtro_mes)?'on':'' ?>">Todos</a>
                    <?php foreach ($meses_nombres_b as $num => $nombre):
                        $key_m = $filtro_anio_sel.'-'.$num;
                        $cnt_m = $stats_mes_b[$key_m] ?? 0;
                        $act_m = $filtro_mes === $key_m;
                    ?>
                    <a href="?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&filtro_mes=<?= urlencode($key_m) ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>"
                       class="sh-pill <?= $act_m?'on':($cnt_m>0?'data':'none') ?>"
                       title="<?= $nombre ?> <?= $filtro_anio_sel ?>: <?= $cnt_m ?> cliente(s)">
                        <?= $nombre ?>
                        <?php if ($cnt_m > 0): ?><span class="sh-pill-n"><?= $cnt_m ?></span><?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>
    </div>
    <?php endif; /* !$solo_detalle */ ?>

    <div style="padding:0 14px;">
    <?php if ($buscar_activo): ?>
    <!-- ── Results Header ── -->
    <div class="d-flex align-items-center mb-3 gap-3 flex-wrap">
        <h5 class="mb-0 text-white fw-bold">
            <?php if ($modo_fecha): ?>
            <i class="fas fa-calendar-check me-1"></i>
            <?= count($resultados) ?> cliente(s) registrado(s)
            <?php if ($fecha_desde === $fecha_hasta): ?>
                el <em><?= date('d/m/Y', strtotime($fecha_desde)) ?></em>
            <?php else: ?>
                del <em><?= date('d/m/Y', strtotime($fecha_desde)) ?></em>
                al <em><?= date('d/m/Y', strtotime($fecha_hasta)) ?></em>
            <?php endif; ?>
            <?php if ($query): ?> · búsqueda: "<em><?= htmlspecialchars($query) ?></em>"<?php endif; ?>
            <?php elseif ($tipo_fecha_activo && empty($query) && empty($filtro_mes)): ?>
            <i class="fas fa-<?= $tipo_fecha === 'cancelado' ? 'check-circle' : 'calendar-plus' ?> me-1"></i>
            <?= count($resultados) ?> cliente(s)
            <?= $tipo_fecha === 'cancelado' ? 'cancelados' : 'registrados' ?>
            en <em><?= $filtro_anio_sel ?></em>
            <?php else: ?>
            <?= count($resultados) ?> resultado(s) para "<em><?= htmlspecialchars($query) ?></em>"
            <?php endif; ?>
            <?php if (count($resultados) === 0): ?>
            <span style="font-weight:400;font-size:.9rem;opacity:.85"> — Sin resultados</span>
            <?php endif; ?>
        </h5>
        <?php if ($modo_fecha && count($resultados) > 0): ?>
        <button onclick="window.print()" class="btn btn-sm btn-light rounded-pill px-3" style="font-size:.8rem;">
            <i class="fas fa-print"></i> Imprimir
        </button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($resultados) || ($solo_detalle && $detalle)): ?>

    <?php if ($solo_detalle && $detalle): ?>
    <!-- ── SOLO DETALLE: abierto desde nueva pestaña ── -->
    <div class="detail-panel">
        <div style="padding:12px 20px;background:#f8f5ff;border-bottom:1px solid rgba(123,45,139,0.15);display:flex;align-items:center;justify-content:space-between;">
            <button onclick="window.close()" class="btn btn-sm btn-outline-secondary rounded-pill">
                <i class="fas fa-times fa-xs"></i> Cerrar ventana
            </button>
            <span style="font-size:.82rem;color:#888;">Vista detalle del cliente</span>
        </div>
        <?php
        $detalle_solo = $detalle;
        [$bgs,$fgs,$els] = estadoBadge($detalle_solo['estado']);
        $dps = floatval($detalle_solo['precio_lote']);
        $dpgs = floatval($detalle_solo['total_pagado'] ?? 0);
        $drs = max(0, $dps - $dpgs);
        $dpcts = $dps > 0 ? min(100, round($dpgs / $dps * 100, 1)) : 0;
        $dbars = $dpcts >= 100 ? '#27ae60' : ($dpcts >= 50 ? '#f39c12' : 'var(--pink)');
        ?>
        <div class="dp-header" style="background:linear-gradient(135deg,var(--dark) 0%,<?= $detalle_solo['_proyecto_color'] ?> 100%)">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h2><?= htmlspecialchars($detalle_solo['nombres'].' '.$detalle_solo['apellidos']) ?></h2>
                    <div class="sub">
                        <i class="fas fa-building"></i> <?= $detalle_solo['_proyecto_nombre'] ?>
                        &nbsp;·&nbsp;
                        <i class="fas fa-map-marker-alt"></i> Mz <?= htmlspecialchars($detalle_solo['manzana']) ?> Lt <?= htmlspecialchars($detalle_solo['lote']) ?>
                        &nbsp;·&nbsp; DNI <?= htmlspecialchars($detalle_solo['dni']) ?>
                    </div>
                </div>
                <span class="badge-estado fs-6" style="background:<?= $bgs ?>;color:<?= $fgs ?>;padding:8px 18px;border-radius:20px;"><?= $els ?></span>
            </div>
        </div>
        <div class="dp-body">
            <div class="dp-section">
                <div class="dp-section-title"><i class="fas fa-user" style="color:var(--pink)"></i> Datos Personales</div>
                <div class="info-grid">
                    <div class="info-item"><label>Nombres completos</label><span><?= htmlspecialchars($detalle_solo['nombres'].' '.$detalle_solo['apellidos']) ?></span></div>
                    <div class="info-item"><label>DNI</label><span><?= htmlspecialchars($detalle_solo['dni']) ?></span></div>
                    <div class="info-item"><label>Teléfono</label><span>
                        <?php if (!empty($detalle_solo['telefono'])): ?><a href="tel:<?= $detalle_solo['telefono'] ?>" style="color:var(--pink);text-decoration:none;"><i class="fas fa-phone fa-xs"></i> <?= htmlspecialchars($detalle_solo['telefono']) ?></a><?php else: ?><em class="text-muted">—</em><?php endif; ?>
                    </span></div>
                    <div class="info-item"><label>Asesor</label><span><?= htmlspecialchars($detalle_solo['asesor'] ?? '—') ?></span></div>
                    <div class="info-item"><label>Fecha de registro</label><span><?= !empty($detalle_solo['fecha_registro']) ? date('d/m/Y', strtotime($detalle_solo['fecha_registro'])) : '—' ?></span></div>
                    <?php
                    $cot_ns = $detalle_solo['co_titular_nombres'] ?? $detalle_solo['cotitular_nombres'] ?? '';
                    $cot_as = $detalle_solo['co_titular_apellidos'] ?? $detalle_solo['cotitular_apellidos'] ?? '';
                    if (!empty($cot_ns)): ?>
                    <div class="info-item"><label>Co-titular</label><span><?= htmlspecialchars($cot_ns.' '.$cot_as) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($detalle_solo['direccion'])): ?>
                    <div class="info-item" style="grid-column:1/-1"><label>Dirección</label><span><?= htmlspecialchars($detalle_solo['direccion']) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="dp-section">
                <div class="dp-section-title"><i class="fas fa-home" style="color:var(--pink)"></i> Lote y Estado de Cuenta</div>
                <div class="progress-section">
                    <div class="prog-labels">
                        <span style="font-weight:600;color:var(--dark)">Progreso de pago</span>
                        <span style="font-weight:700;color:<?= $dbars ?>"><?= $dpcts ?>%</span>
                    </div>
                    <div class="progress"><div class="progress-bar" style="width:<?= $dpcts ?>%;background:<?= $dbars ?>"></div></div>
                    <div class="prog-stats">
                        <div class="prog-stat"><label>Precio del lote</label><strong>S/ <?= fmt($dps) ?></strong></div>
                        <div class="prog-stat"><label>Total pagado</label><strong style="color:<?= $dbars ?>">S/ <?= fmt($dpgs) ?></strong></div>
                        <div class="prog-stat"><label>Saldo pendiente</label><strong style="color:<?= $drs > 0 ? 'var(--pink)' : '#27ae60' ?>"><?= $drs > 0 ? 'S/ '.fmt($drs) : '— Cancelado' ?></strong></div>
                    </div>
                </div>
                <div class="info-grid">
                    <div class="info-item"><label>Manzana</label><span><?= htmlspecialchars($detalle_solo['manzana']) ?></span></div>
                    <div class="info-item"><label>Lote</label><span><?= htmlspecialchars($detalle_solo['lote']) ?></span></div>
                    <div class="info-item"><label>Cuota mensual</label><span><?php if ($dpcts >= 100): ?><em class="text-success">— Saldo cancelado</em><?php else: ?>S/ <?= fmt($detalle_solo['cuota_mensual'] ?? 0) ?><?php endif; ?></span></div>
                    <div class="info-item"><label>Estado</label><span class="badge-estado" style="background:<?= $bgs ?>;color:<?= $fgs ?>;"><?= $els ?></span></div>
                    <div class="info-item"><label>Proyecto</label><span><?= $detalle_solo['_proyecto_nombre'] ?></span></div>
                </div>
            </div>
            <div class="dp-section">
                <div class="dp-section-title"><i class="fas fa-history" style="color:var(--pink)"></i> Historial de Pagos <span class="count-badge"><?= count($detalle_solo['_pagos']) ?></span></div>
                <?php if (empty($detalle_solo['_pagos'])): ?>
                <div class="no-data"><i class="fas fa-receipt"></i> Sin pagos registrados</div>
                <?php else: ?>
                <div class="table-responsive" style="border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07)">
                    <table class="pagos-table">
                        <thead><tr><th>#</th><th>Fecha</th><th>F. Límite</th><th>Monto</th><th>Estado</th><th>Notas</th><th>Comprobante</th></tr></thead>
                        <tbody>
                        <?php $nPs=1; foreach ($detalle_solo['_pagos'] as $ps):
                            $pes = strtolower(trim($ps['estado'] ?? 'pendiente'));
                            $peCs = match($pes) { 'pagado' => 'pe-pagado', 'vencido' => 'pe-vencido', default => 'pe-pendiente' };
                            $nlPs = array_filter(array_map('trim', explode('|', $ps['notas'] ?? '')));
                            $_flps = $detalle_solo['fecha_limite_pago'] ?? null;
                        ?>
                        <tr>
                            <td class="text-muted small"><?= $nPs++ ?></td>
                            <td><?= !empty($ps['fecha_pago']) ? date('d/m/Y', strtotime($ps['fecha_pago'])) : '—' ?></td>
                            <td><?php if ($_flps && $_flps !== '0000-00-00') { echo '<span class="badge bg-'.(strtotime($_flps)<time()?'danger':'success').'">'.date('d/m/Y',strtotime($_flps)).'</span>'; } else { echo '<span class="text-muted">—</span>'; } ?></td>
                            <td class="monto-cell">S/ <?= fmt($ps['monto']) ?></td>
                            <td><span class="pago-estado <?= $peCs ?>"><?= ucfirst($pes) ?></span></td>
                            <td style="max-width:200px;font-size:.82rem;color:#555;"><?php if (!empty($nlPs)): ?><ul class="mb-0 ps-3" style="font-size:.8rem;"><?php foreach ($nlPs as $nls): ?><li><?= htmlspecialchars($nls) ?></li><?php endforeach; ?></ul><?php else: ?><em class="text-muted">—</em><?php endif; ?></td>
                            <td><?php if (!empty($ps['archivo_comprobante'])): ?><a href="uploads/comprobantes_manuales/<?= htmlspecialchars($ps['archivo_comprobante']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:.75rem;"><i class="fas fa-file-alt"></i> Ver</a><?php else: ?><em class="text-muted small">—</em><?php endif; ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr style="background:#f8f9fa;font-weight:700;"><td colspan="3" style="padding:10px 14px;text-align:right;color:#555;">Total pagado:</td><td colspan="4" style="padding:10px 14px;color:var(--dark);">S/ <?= fmt(array_sum(array_column($detalle_solo['_pagos'], 'monto'))) ?></td></tr></tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($detalle_solo['_docs_subidos'])): ?>
            <div class="dp-section">
                <div class="dp-section-title"><i class="fas fa-file-upload" style="color:var(--pink)"></i> Documentos Subidos <span class="count-badge"><?= count($detalle_solo['_docs_subidos']) ?></span></div>
                <div class="row g-2">
                    <?php foreach ($detalle_solo['_docs_subidos'] as $docS):
                        $extS = strtolower(pathinfo($docS['nombre_original'], PATHINFO_EXTENSION));
                        $icoS = match($extS) { 'pdf' => 'fa-file-pdf text-danger', 'doc','docx' => 'fa-file-word text-primary', 'jpg','jpeg','png','gif' => 'fa-file-image text-success', 'xlsx','xls' => 'fa-file-excel text-success', default => 'fa-file text-secondary' };
                    ?>
                    <div class="col-sm-6 col-md-4">
                        <div style="background:#f8f9fa;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:center;">
                            <i class="fas <?= $icoS ?>" style="font-size:1.4rem;"></i>
                            <div style="flex:1;min-width:0;"><div style="font-weight:600;font-size:.85rem;color:var(--dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($docS['nombre_original']) ?></div><div style="font-size:.72rem;color:#888;"><?= htmlspecialchars($docS['tipo_documento']) ?> · <?= !empty($docS['fecha_subida']) ? date('d/m/Y', strtotime($docS['fecha_subida'])) : '' ?></div></div>
                            <a href="<?= htmlspecialchars($docS['ruta_archivo']) ?>" target="_blank" style="color:var(--pink);font-size:.8rem;white-space:nowrap;"><i class="fas fa-eye"></i> Ver</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="dp-section">
                <div class="dp-section-title"><i class="fas fa-external-link-alt" style="color:var(--pink)"></i> Acceso rápido</div>
                <?php
                $cobMapS = ['victor'=>'victorcobranza.php','hogar'=>'hogarcobranza.php','aurora'=>'auroracobranza.php','colina'=>'colinacobranza.php','bosque'=>'bosquecobranza.php','amelia'=>'ameliacobranza.php','veliz'=>'velizcobranza.php','trujillo'=>'trujillocobranza.php','ignacio'=>'ignaciocobranza.php'];
                $cobFileS = $cobMapS[$detalle_solo['_proyecto_key']] ?? null;
                ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($cobFileS): ?>
                    <a href="<?= $cobFileS ?>?dni=<?= urlencode($detalle_solo['dni']) ?>" class="btn btn-sm rounded-pill px-3" style="background:var(--pink);color:#fff;border:none;"><i class="fas fa-money-bill-wave"></i> Ir a Cobranza</a>
                    <?php endif; ?>
                    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fas fa-print"></i> Imprimir ficha</button>
                </div>
            </div>
        </div>
    </div>
    <?php elseif ($modo_fecha): ?>
    <!-- ── FECHA MODE: Tabla completa ── -->
    <div class="fecha-table-wrap mb-4">
        <div class="fecha-table-header">
            <h4><i class="fas fa-users me-2"></i>
            <?php if ($fecha_desde === $fecha_hasta): ?>
                Clientes del <?= date('d/m/Y', strtotime($fecha_desde)) ?>
            <?php else: ?>
                Clientes del <?= date('d/m/Y', strtotime($fecha_desde)) ?> al <?= date('d/m/Y', strtotime($fecha_hasta)) ?>
            <?php endif; ?>
            </h4>
            <span style="background:rgba(255,255,255,.2);padding:4px 14px;border-radius:20px;font-size:.85rem;font-weight:600;">
                <?= count($resultados) ?> registros
            </span>
        </div>
        <div style="overflow-x:auto;">
        <table class="ft">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre completo</th>
                    <th>DNI</th>
                    <th>Teléfono</th>
                    <th>Proyecto</th>
                    <th>Mz / Lt</th>
                    <th>Estado</th>
                    <th>Asesor</th>
                    <th>Fecha Registro</th>
                    <th>Precio Lote</th>
                    <th>Total Pagado</th>
                    <th>Saldo</th>
                    <th>% Pago</th>
                    <th>Cuota Mensual</th>
                    <th>F. Límite Pago</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $i = 1;
            $sum_precio = $sum_pagado = $sum_saldo = 0;
            foreach ($resultados as $r):
                [$bg, $fg, $elabel] = estadoBadge($r['estado']);
                $precio   = floatval($r['precio_lote']);
                $pagado   = floatval($r['total_pagado'] ?? 0);
                $saldo    = max(0, $precio - $pagado);
                $pct      = $precio > 0 ? min(100, round($pagado / $precio * 100, 1)) : 0;
                $barColor = $pct >= 100 ? '#27ae60' : ($pct >= 50 ? '#f39c12' : 'var(--pink)');
                $sum_precio  += $precio;
                $sum_pagado  += $pagado;
                $sum_saldo   += $saldo;
                $verKey = $r['_proyecto_key'].':'.$r['id'];
                $_flp = $r['fecha_limite_pago'] ?? null;
            ?>
            <tr>
                <td class="text-muted"><?= $i++ ?></td>
               <td class="td-nombre">
                                    <?= htmlspecialchars($r['nombres'].' '.$r['apellidos']) ?>
                                    <?php 
                                    $cot_n = $r['co_titular_nombres'] ?? $r['cotitular_nombres'] ?? '';
                                    $cot_a = $r['co_titular_apellidos'] ?? $r['cotitular_apellidos'] ?? '';
                                    if (!empty($cot_n)): ?>
                                    <div style="font-size:.72rem;color:#E91E8C;font-weight:500;"><i class="fas fa-user-friends fa-xs"></i> <?= htmlspecialchars($cot_n.' '.$cot_a) ?></div>
                                    <?php endif; ?>
                                </td>
                <td><?= htmlspecialchars($r['dni']) ?></td>
                <td>
                    <?php if (!empty($r['telefono'])): ?>
                    <a href="tel:<?= $r['telefono'] ?>" style="color:var(--pink);text-decoration:none;">
                        <i class="fas fa-phone fa-xs"></i> <?= htmlspecialchars($r['telefono']) ?>
                    </a>
                    <?php else: ?><em class="text-muted">—</em><?php endif; ?>
                </td>
                <td>
                    <span class="badge-proy" style="background:<?= $r['_proyecto_color'] ?>;font-size:.72rem;">
                        <?= $r['_proyecto_nombre'] ?>
                    </span>
                </td>
                <td style="white-space:nowrap;font-weight:600;">Mz <?= htmlspecialchars($r['manzana']) ?> Lt <?= htmlspecialchars($r['lote']) ?></td>
                <td><span class="badge-estado" style="background:<?= $bg ?>;color:<?= $fg ?>;white-space:nowrap;"><?= $elabel ?></span></td>
                <td style="white-space:nowrap;"><?= htmlspecialchars($r['asesor'] ?? '—') ?></td>
                <td style="white-space:nowrap;"><?= !empty($r['fecha_registro']) ? date('d/m/Y', strtotime($r['fecha_registro'])) : '—' ?></td>
                <td class="td-monto">S/ <?= fmt($precio) ?></td>
                <td class="td-monto" style="color:<?= $barColor ?>">S/ <?= fmt($pagado) ?></td>
                <td class="<?= $saldo > 0 ? 'td-saldo-pend' : 'td-saldo-ok' ?>">
                    <?= $saldo > 0 ? 'S/ '.fmt($saldo) : 'Cancelado' ?>
                </td>
                <td>
                    <div style="display:flex;align-items:center;gap:6px;min-width:80px;">
                        <div style="flex:1;background:#e9ecef;border-radius:4px;height:6px;overflow:hidden;">
                            <div style="width:<?= $pct ?>%;background:<?= $barColor ?>;height:100%;border-radius:4px;"></div>
                        </div>
                        <span style="font-size:.75rem;font-weight:700;color:<?= $barColor ?>;white-space:nowrap;"><?= $pct ?>%</span>
                    </div>
                </td>
                <td class="td-monto">
                    <?= $pct >= 100 ? '<em class="text-success" style="font-size:.78rem;">Saldo OK</em>' : 'S/ '.fmt($r['cuota_mensual'] ?? 0) ?>
                </td>
                <td style="white-space:nowrap;">
                    <?php if ($_flp && $_flp !== '0000-00-00'): ?>
                    <?php $venc = strtotime($_flp) < time(); ?>
                    <span class="badge bg-<?= $venc ? 'danger' : 'success' ?>"><?= date('d/m/Y', strtotime($_flp)) ?></span>
                    <?php else: ?><em class="text-muted">—</em><?php endif; ?>
                </td>
                <td>
                    <?php $isActiveRow = $detalle_key === $verKey; ?>
                    <a href="?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&fecha_desde=<?= urlencode($fecha_desde) ?>&fecha_hasta=<?= urlencode($fecha_hasta) ?>&ver=<?= $isActiveRow ? '' : urlencode($verKey) ?>"
                       class="btn btn-sm rounded-pill px-2" style="background:<?= $isActiveRow ? '#27ae60' : 'var(--pink)' ?>;color:#fff;font-size:.75rem;white-space:nowrap;">
                        <i class="fas fa-<?= $isActiveRow ? 'check' : 'eye' ?> fa-xs"></i> <?= $isActiveRow ? 'Activo' : 'Ver' ?>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:var(--dark);color:#fff;font-weight:700;">
                    <td colspan="9" style="padding:10px 12px;text-align:right;">TOTALES</td>
                    <td style="padding:10px 12px;white-space:nowrap;">S/ <?= fmt($sum_precio) ?></td>
                    <td style="padding:10px 12px;white-space:nowrap;color:#a8e6cf;">S/ <?= fmt($sum_pagado) ?></td>
                    <td style="padding:10px 12px;white-space:nowrap;color:#ffb3c1;">S/ <?= fmt($sum_saldo) ?></td>
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        </table>
        </div>
    </div>

    <?php if ($detalle): ?>
    <!-- ── Detail Panel (modo fecha — ancho completo bajo la tabla) ── -->
    <div class="detail-panel mt-3">
        <div style="padding:12px 20px;background:#f8f5ff;border-bottom:1px solid rgba(123,45,139,0.15);">
            <a href="?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&fecha_desde=<?= urlencode($fecha_desde) ?>&fecha_hasta=<?= urlencode($fecha_hasta) ?>"
               class="btn btn-sm btn-outline-secondary rounded-pill">
                <i class="fas fa-arrow-left fa-xs"></i> Volver a la tabla
            </a>
        </div>
                <div class="dp-header" style="background:linear-gradient(135deg,var(--dark) 0%,<?= $detalle['_proyecto_color'] ?> 100%)">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h2><?= htmlspecialchars($detalle['nombres'].' '.$detalle['apellidos']) ?></h2>
                            <div class="sub">
                                <i class="fas fa-building"></i> <?= $detalle['_proyecto_nombre'] ?>
                                &nbsp;·&nbsp;
                                <i class="fas fa-map-marker-alt"></i> Mz <?= htmlspecialchars($detalle['manzana']) ?> Lt <?= htmlspecialchars($detalle['lote']) ?>
                                &nbsp;·&nbsp; DNI <?= htmlspecialchars($detalle['dni']) ?>
                            </div>
                        </div>
                        <?php [$bg,$fg,$el] = estadoBadge($detalle['estado']); ?>
                        <span class="badge-estado fs-6" style="background:<?= $bg ?>;color:<?= $fg ?>;padding:8px 18px;border-radius:20px;">
                            <?= $el ?>
                        </span>
                    </div>
                </div>

                <div class="dp-body">

                    <!-- Datos personales -->
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-user" style="color:var(--pink)"></i> Datos Personales
                        </div>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Nombres completos</label>
                                <span><?= htmlspecialchars($detalle['nombres'].' '.$detalle['apellidos']) ?></span>
                            </div>
                            <div class="info-item">
                                <label>DNI</label>
                                <span><?= htmlspecialchars($detalle['dni']) ?></span>
                            </div>
                            <div class="info-item">
                                <label>Teléfono</label>
                                <span>
                                    <?php if (!empty($detalle['telefono'])): ?>
                                    <a href="tel:<?= $detalle['telefono'] ?>" style="color:var(--pink);text-decoration:none;">
                                        <i class="fas fa-phone fa-xs"></i> <?= htmlspecialchars($detalle['telefono']) ?>
                                    </a>
                                    <?php else: ?><em class="text-muted">—</em><?php endif; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label>Asesor</label>
                                <span><?= htmlspecialchars($detalle['asesor'] ?? '—') ?></span>
                            </div>
                            <div class="info-item">
                                <label>Fecha de registro</label>
                                <span><?= !empty($detalle['fecha_registro']) ? date('d/m/Y', strtotime($detalle['fecha_registro'])) : '—' ?></span>
                            </div>
                           <?php 
                            $cot_n = $detalle['co_titular_nombres'] ?? $detalle['cotitular_nombres'] ?? '';
                            $cot_a = $detalle['co_titular_apellidos'] ?? $detalle['cotitular_apellidos'] ?? '';
                            if (!empty($cot_n)): ?>
                            <div class="info-item">
                                <label>Co-titular</label>
                                <span><?= htmlspecialchars($cot_n.' '.$cot_a) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($detalle['direccion'])): ?>
                            <div class="info-item" style="grid-column:1/-1">
                                <label>Dirección</label>
                                <span><?= htmlspecialchars($detalle['direccion']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Estado de cuenta / lote -->
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-home" style="color:var(--pink)"></i> Lote y Estado de Cuenta
                        </div>
                        <?php
                        $precio    = floatval($detalle['precio_lote']);
                        $pagado    = floatval($detalle['total_pagado'] ?? 0);
                        $restante  = max(0, $precio - $pagado);
                        $pct       = $precio > 0 ? min(100, round($pagado / $precio * 100, 1)) : 0;
                        $barColor  = $pct >= 100 ? '#27ae60' : ($pct >= 50 ? '#f39c12' : 'var(--pink)');
                        ?>
                        <div class="progress-section">
                            <div class="prog-labels">
                                <span style="font-weight:600;color:var(--dark)">Progreso de pago</span>
                                <span style="font-weight:700;color:<?= $barColor ?>"><?= $pct ?>%</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
                            </div>
                            <div class="prog-stats">
                                <div class="prog-stat">
                                    <label>Precio del lote</label>
                                    <strong>S/ <?= fmt($precio) ?></strong>
                                </div>
                                <div class="prog-stat">
                                    <label>Total pagado</label>
                                    <strong style="color:<?= $barColor ?>">S/ <?= fmt($pagado) ?></strong>
                                </div>
                                <div class="prog-stat">
                                    <label>Saldo pendiente</label>
                                    <strong style="color:<?= $restante > 0 ? 'var(--pink)' : '#27ae60' ?>">
                                        <?= $restante > 0 ? 'S/ '.fmt($restante) : '— Cancelado' ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Manzana</label>
                                <span><?= htmlspecialchars($detalle['manzana']) ?></span>
                            </div>
                            <div class="info-item">
                                <label>Lote</label>
                                <span><?= htmlspecialchars($detalle['lote']) ?></span>
                            </div>
                            <div class="info-item">
                                <label>Cuota mensual</label>
                                <span>
                                    <?php if ($pct >= 100): ?>
                                    <em class="text-success">— Saldo cancelado</em>
                                    <?php else: ?>
                                    S/ <?= fmt($detalle['cuota_mensual'] ?? 0) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label>Estado</label>
                                <span class="badge-estado" style="background:<?= $bg ?>;color:<?= $fg ?>;"><?= $el ?></span>
                            </div>
                            <div class="info-item">
                                <label>Proyecto</label>
                                <span><?= $detalle['_proyecto_nombre'] ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Historial de pagos -->
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-history" style="color:var(--pink)"></i>
                            Historial de Pagos
                            <span class="count-badge"><?= count($detalle['_pagos']) ?></span>
                        </div>
                        <?php if (empty($detalle['_pagos'])): ?>
                        <div class="no-data">
                            <i class="fas fa-receipt"></i>
                            Sin pagos registrados
                        </div>
                        <?php else: ?>
                        <div class="table-responsive" style="border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07)">
                            <table class="pagos-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Fecha</th>
                                        <th>Fecha Límite de Pago</th>
                                        <th>Monto</th>
                                        <th>Estado</th>
                                        <th>Notas</th>
                                        <th>Comprobante</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php $nPago = 1; foreach ($detalle['_pagos'] as $p):
                                    $pe = strtolower(trim($p['estado'] ?? 'pendiente'));
                                    $peCls = match($pe) { 'pagado' => 'pe-pagado', 'vencido' => 'pe-vencido', default => 'pe-pendiente' };
                                    // Format notes: split by |
                                    $notaLines = array_filter(array_map('trim', explode('|', $p['notas'] ?? '')));
                                ?>
                                <tr>
                                    <td class="text-muted small"><?= $nPago++ ?></td>
                                    <td><?= !empty($p['fecha_pago']) ? date('d/m/Y', strtotime($p['fecha_pago'])) : '—' ?></td>
                                    <td><?php
                                    $_flp = $detalle['fecha_limite_pago'] ?? null;
                                    if ($_flp && $_flp !== '0000-00-00') {
                                        $color = strtotime($_flp) < time() ? 'danger' : 'success';
                                        echo '<span class="badge bg-' . $color . '">' . date('d/m/Y', strtotime($_flp)) . '</span>';
                                    } else { echo '<span class="text-muted">—</span>'; }
                                    ?></td>
                                    <td class="monto-cell">S/ <?= fmt($p['monto']) ?></td>
                                    <td><span class="pago-estado <?= $peCls ?>"><?= ucfirst($pe) ?></span></td>
                                    <td style="max-width:200px;font-size:.82rem;color:#555;">
                                        <?php if (!empty($notaLines)): ?>
                                        <ul class="mb-0 ps-3" style="font-size:.8rem;">
                                            <?php foreach ($notaLines as $nl): ?>
                                            <li><?= htmlspecialchars($nl) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <?php else: ?><em class="text-muted">—</em><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($p['archivo_comprobante'])): ?>
                                        <a href="uploads/comprobantes_manuales/<?= htmlspecialchars($p['archivo_comprobante']) ?>"
                                           target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:.75rem;">
                                            <i class="fas fa-file-alt"></i> Ver
                                        </a>
                                        <?php else: ?><em class="text-muted small">—</em><?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="background:#f8f9fa;font-weight:700;">
                                        <td colspan="3" style="padding:10px 14px;text-align:right;color:#555;">Total pagado:</td>
                                        <td colspan="4" style="padding:10px 14px;color:var(--dark);">
                                            S/ <?= fmt(array_sum(array_column($detalle['_pagos'], 'monto'))) ?>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Documentos -->
                    <?php if (!empty($detalle['_documentos'])): ?>
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-folder-open" style="color:var(--pink)"></i>
                            Documentos
                            <span class="count-badge"><?= count($detalle['_documentos']) ?></span>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($detalle['_documentos'] as $doc): ?>
                            <div class="col-sm-6 col-md-4">
                                <div style="background:#f8f9fa;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:center;">
                                    <i class="fas fa-file-pdf" style="color:var(--pink);font-size:1.4rem;"></i>
                                    <div>
                                        <div style="font-weight:600;font-size:.85rem;color:var(--dark);"><?= htmlspecialchars($doc['tipo_documento'] ?? 'Documento') ?></div>
                                        <div style="font-size:.75rem;color:#888;"><?= !empty($doc['fecha_subida']) ? date('d/m/Y', strtotime($doc['fecha_subida'])) : '' ?></div>
                                    </div>
                                    <?php if (!empty($doc['archivo'])): ?>
                                    <a href="uploads/<?= htmlspecialchars($doc['archivo']) ?>" target="_blank"
                                       style="margin-left:auto;color:var(--pink);font-size:.8rem;">Ver</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
<!-- Documentos subidos -->
                    <?php if (!empty($detalle['_docs_subidos'])): ?>
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-file-upload" style="color:var(--pink)"></i>
                            Documentos Subidos
                            <span class="count-badge"><?= count($detalle['_docs_subidos']) ?></span>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($detalle['_docs_subidos'] as $doc2):
                                $ext2 = strtolower(pathinfo($doc2['nombre_original'], PATHINFO_EXTENSION));
                                $ico2 = match($ext2) {
                                    'pdf'                    => 'fa-file-pdf text-danger',
                                    'doc','docx'             => 'fa-file-word text-primary',
                                    'jpg','jpeg','png','gif' => 'fa-file-image text-success',
                                    'xlsx','xls'             => 'fa-file-excel text-success',
                                    default                  => 'fa-file text-secondary'
                                };
                            ?>
                            <div class="col-sm-6 col-md-4">
                                <div style="background:#f8f9fa;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:center;">
                                    <i class="fas <?= $ico2 ?>" style="font-size:1.4rem;"></i>
                                    <div style="flex:1;min-width:0;">
                                        <div style="font-weight:600;font-size:.85rem;color:var(--dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <?= htmlspecialchars($doc2['nombre_original']) ?>
                                        </div>
                                        <div style="font-size:.72rem;color:#888;">
                                            <?= htmlspecialchars($doc2['tipo_documento']) ?>
                                            · <?= !empty($doc2['fecha_subida']) ? date('d/m/Y', strtotime($doc2['fecha_subida'])) : '' ?>
                                        </div>
                                    </div>
                                    <a href="<?= htmlspecialchars($doc2['ruta_archivo']) ?>" target="_blank"
                                       style="color:var(--pink);font-size:.8rem;white-space:nowrap;">
                                        <i class="fas fa-eye"></i> Ver
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- Acceso rápido a cobranza -->
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-external-link-alt" style="color:var(--pink)"></i> Acceso rápido
                        </div>
                        <?php
                        $cobranzaMap = [
                            'victor'=>'victorcobranza.php','hogar'=>'hogarcobranza.php','aurora'=>'auroracobranza.php',
                            'colina'=>'colinacobranza.php','bosque'=>'bosquecobranza.php','amelia'=>'ameliacobranza.php',
                            'veliz'=>'velizcobranza.php','trujillo'=>'trujillocobranza.php','ignacio'=>'ignaciocobranza.php',
                        ];
                        $cobFile = $cobranzaMap[$detalle['_proyecto_key']] ?? null;
                        ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($cobFile): ?>
                            <a href="<?= $cobFile ?>?dni=<?= urlencode($detalle['dni']) ?>"
                               class="btn btn-sm rounded-pill px-3"
                               style="background:var(--pink);color:#fff;border:none;">
                                <i class="fas fa-money-bill-wave"></i> Ir a Cobranza
                            </a>
                            <?php endif; ?>
                            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                <i class="fas fa-print"></i> Imprimir ficha
                            </button>
                        </div>
                    </div>

                </div><!-- /dp-body -->
    </div><!-- /detail-panel fecha -->
    <?php endif; /* fecha mode: detalle */ ?>

<?php else: ?>
    <!-- ── Results list + detail (modo normal) ── -->
    <div class="row g-3">
        <div class="<?= $detalle ? 'd-none' : 'col-12' ?>">
            <div class="results-wrap">
                <?php foreach ($resultados as $r):
                    $verKey  = $r['_proyecto_key'].':'.$r['id'];
                    $isActive = $detalle_key === $verKey;
                    [$bg, $fg, $elabel] = estadoBadge($r['estado']);
                    $pct = $r['precio_lote'] > 0 ? round(($r['total_pagado'] / $r['precio_lote']) * 100, 1) : 0;
                    $pct = min(100, $pct);
                ?>
                <a href="?ver=<?= urlencode($verKey) ?>" target="_blank"
                   class="text-decoration-none">
                   <div class="result-card <?= $isActive ? 'active' : '' ?>"
                         style="border-left-color:<?= $r['_proyecto_color'] ?>">
                        <div>
                            <div class="rc-name">
                                <?= htmlspecialchars($r['nombres'].' '.$r['apellidos']) ?>
                                <?php if (strtotime($r['fecha_registro']) >= strtotime('-30 days')): ?>
                                <span style="background:var(--pink);color:#fff;font-size:.68rem;padding:2px 7px;border-radius:10px;margin-left:4px;">NUEVO</span>
                                <?php endif; ?>
                            </div>
                            <?php
                            $cot_n = $r['co_titular_nombres'] ?? $r['cotitular_nombres'] ?? '';
                            $cot_a = $r['co_titular_apellidos'] ?? $r['cotitular_apellidos'] ?? '';
                            if (!empty($cot_n)): ?>
                            <div style="font-size:.78rem;color:#E91E8C;font-weight:500;margin-top:2px;">
                                <i class="fas fa-user-friends fa-xs"></i> <?= htmlspecialchars($cot_n.' '.$cot_a) ?>
                            </div>
                            <?php endif; ?>
                            <div class="rc-meta">
                                DNI <?= htmlspecialchars($r['dni']) ?>
                                &nbsp;·&nbsp; Mz <?= htmlspecialchars($r['manzana']) ?> Lt <?= htmlspecialchars($r['lote']) ?>
                                <?php if (!empty($r['telefono'])): ?>
                                &nbsp;·&nbsp; <i class="fas fa-phone fa-xs"></i> <?= htmlspecialchars($r['telefono']) ?>
                                <?php endif; ?>
                            </div>
                            <div class="rc-badges mt-2">
                                <span class="badge-proy" style="background:<?= $r['_proyecto_color'] ?>"><?= $r['_proyecto_nombre'] ?></span>
                                <span class="badge-estado" style="background:<?= $bg ?>;color:<?= $fg ?>"><?= $elabel ?></span>
                                <span style="font-size:.78rem;color:#888"><?= $pct ?>% pagado</span>
                            </div>
                        </div>
                        <div class="rc-monto">
                            <strong>S/ <?= fmt($r['precio_lote']) ?></strong>
                            <small>Precio lote</small>
                            <small style="color:var(--pink);font-weight:600;">S/ <?= fmt($r['total_pagado']) ?> pagado</small>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($detalle): ?>
        <!-- ── Detail Panel (modo normal) ── -->
        <div class="col-12">
            <div class="detail-panel">
                <div style="padding:12px 20px;background:#f8f5ff;border-bottom:1px solid rgba(123,45,139,0.15);">
                    <a href="?q=<?= urlencode($query) ?>&proyecto=<?= urlencode($filtro_proy) ?>&estado=<?= urlencode($filtro_estado) ?>&filtro_mes=<?= urlencode($filtro_mes) ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>"
                       class="btn btn-sm btn-outline-secondary rounded-pill">
                        <i class="fas fa-arrow-left fa-xs"></i> Volver a resultados
                    </a>
                </div>
                <div class="dp-header" style="background:linear-gradient(135deg,var(--dark) 0%,<?= $detalle['_proyecto_color'] ?> 100%)">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h2><?= htmlspecialchars($detalle['nombres'].' '.$detalle['apellidos']) ?></h2>
                            <div class="sub">
                                <i class="fas fa-building"></i> <?= $detalle['_proyecto_nombre'] ?>
                                &nbsp;·&nbsp;
                                <i class="fas fa-map-marker-alt"></i> Mz <?= htmlspecialchars($detalle['manzana']) ?> Lt <?= htmlspecialchars($detalle['lote']) ?>
                                &nbsp;·&nbsp; DNI <?= htmlspecialchars($detalle['dni']) ?>
                            </div>
                        </div>
                        <?php [$bg2,$fg2,$el2] = estadoBadge($detalle['estado']); ?>
                        <span class="badge-estado fs-6" style="background:<?= $bg2 ?>;color:<?= $fg2 ?>;padding:8px 18px;border-radius:20px;">
                            <?= $el2 ?>
                        </span>
                    </div>
                </div>
                <div class="dp-body">
                    <!-- Datos personales -->
                    <div class="dp-section">
                        <div class="dp-section-title"><i class="fas fa-user" style="color:var(--pink)"></i> Datos Personales</div>
                        <div class="info-grid">
                            <div class="info-item"><label>Nombres completos</label><span><?= htmlspecialchars($detalle['nombres'].' '.$detalle['apellidos']) ?></span></div>
                            <div class="info-item"><label>DNI</label><span><?= htmlspecialchars($detalle['dni']) ?></span></div>
                            <div class="info-item"><label>Teléfono</label><span>
                                <?php if (!empty($detalle['telefono'])): ?>
                                <a href="tel:<?= $detalle['telefono'] ?>" style="color:var(--pink);text-decoration:none;"><i class="fas fa-phone fa-xs"></i> <?= htmlspecialchars($detalle['telefono']) ?></a>
                                <?php else: ?><em class="text-muted">—</em><?php endif; ?>
                            </span></div>
                            <div class="info-item"><label>Asesor</label><span><?= htmlspecialchars($detalle['asesor'] ?? '—') ?></span></div>
                            <div class="info-item"><label>Fecha de registro</label><span><?= !empty($detalle['fecha_registro']) ? date('d/m/Y', strtotime($detalle['fecha_registro'])) : '—' ?></span></div>
                            <?php 
                            $cot_n = $detalle['co_titular_nombres'] ?? $detalle['cotitular_nombres'] ?? '';
                            $cot_a = $detalle['co_titular_apellidos'] ?? $detalle['cotitular_apellidos'] ?? '';
                            if (!empty($cot_n)): ?>
                            <div class="info-item"><label>Co-titular</label><span><?= htmlspecialchars($cot_n.' '.$cot_a) ?></span></div>
                            <?php endif; ?>
                            <?php if (!empty($detalle['direccion'])): ?>
                            <div class="info-item" style="grid-column:1/-1"><label>Dirección</label><span><?= htmlspecialchars($detalle['direccion']) ?></span></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Lote y cuenta -->
                    <div class="dp-section">
                        <div class="dp-section-title"><i class="fas fa-home" style="color:var(--pink)"></i> Lote y Estado de Cuenta</div>
                        <?php
                        $dprecio = floatval($detalle['precio_lote']);
                        $dpagado = floatval($detalle['total_pagado'] ?? 0);
                        $drest   = max(0, $dprecio - $dpagado);
                        $dpct    = $dprecio > 0 ? min(100, round($dpagado / $dprecio * 100, 1)) : 0;
                        $dbar    = $dpct >= 100 ? '#27ae60' : ($dpct >= 50 ? '#f39c12' : 'var(--pink)');
                        ?>
                        <div class="progress-section">
                            <div class="prog-labels">
                                <span style="font-weight:600;color:var(--dark)">Progreso de pago</span>
                                <span style="font-weight:700;color:<?= $dbar ?>"><?= $dpct ?>%</span>
                            </div>
                            <div class="progress"><div class="progress-bar" style="width:<?= $dpct ?>%;background:<?= $dbar ?>"></div></div>
                            <div class="prog-stats">
                                <div class="prog-stat"><label>Precio del lote</label><strong>S/ <?= fmt($dprecio) ?></strong></div>
                                <div class="prog-stat"><label>Total pagado</label><strong style="color:<?= $dbar ?>">S/ <?= fmt($dpagado) ?></strong></div>
                                <div class="prog-stat"><label>Saldo pendiente</label><strong style="color:<?= $drest > 0 ? 'var(--pink)' : '#27ae60' ?>"><?= $drest > 0 ? 'S/ '.fmt($drest) : '— Cancelado' ?></strong></div>
                            </div>
                        </div>
                        <div class="info-grid">
                            <div class="info-item"><label>Manzana</label><span><?= htmlspecialchars($detalle['manzana']) ?></span></div>
                            <div class="info-item"><label>Lote</label><span><?= htmlspecialchars($detalle['lote']) ?></span></div>
                            <div class="info-item"><label>Cuota mensual</label><span>
                                <?php if ($dpct >= 100): ?><em class="text-success">— Saldo cancelado</em><?php else: ?>S/ <?= fmt($detalle['cuota_mensual'] ?? 0) ?><?php endif; ?>
                            </span></div>
                            <div class="info-item"><label>Estado</label><span class="badge-estado" style="background:<?= $bg2 ?>;color:<?= $fg2 ?>;"><?= $el2 ?></span></div>
                            <div class="info-item"><label>Proyecto</label><span><?= $detalle['_proyecto_nombre'] ?></span></div>
                        </div>
                    </div>
                    <!-- Historial de pagos -->
                    <div class="dp-section">
                        <div class="dp-section-title"><i class="fas fa-history" style="color:var(--pink)"></i> Historial de Pagos <span class="count-badge"><?= count($detalle['_pagos']) ?></span></div>
                        <?php if (empty($detalle['_pagos'])): ?>
                        <div class="no-data"><i class="fas fa-receipt"></i> Sin pagos registrados</div>
                        <?php else: ?>
                        <div class="table-responsive" style="border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07)">
                            <table class="pagos-table">
                                <thead><tr><th>#</th><th>Fecha</th><th>F. Límite</th><th>Monto</th><th>Estado</th><th>Notas</th><th>Comprobante</th></tr></thead>
                                <tbody>
                                <?php $nPago2=1; foreach ($detalle['_pagos'] as $p2):
                                    $pe2 = strtolower(trim($p2['estado'] ?? 'pendiente'));
                                    $peCls2 = match($pe2) { 'pagado' => 'pe-pagado', 'vencido' => 'pe-vencido', default => 'pe-pendiente' };
                                    $notaLines2 = array_filter(array_map('trim', explode('|', $p2['notas'] ?? '')));
                                    $_flp2 = $detalle['fecha_limite_pago'] ?? null;
                                ?>
                                <tr>
                                    <td class="text-muted small"><?= $nPago2++ ?></td>
                                    <td><?= !empty($p2['fecha_pago']) ? date('d/m/Y', strtotime($p2['fecha_pago'])) : '—' ?></td>
                                    <td><?php if ($_flp2 && $_flp2 !== '0000-00-00') { echo '<span class="badge bg-'.( strtotime($_flp2)<time()?'danger':'success').'">'.date('d/m/Y',strtotime($_flp2)).'</span>'; } else { echo '<span class="text-muted">—</span>'; } ?></td>
                                    <td class="monto-cell">S/ <?= fmt($p2['monto']) ?></td>
                                    <td><span class="pago-estado <?= $peCls2 ?>"><?= ucfirst($pe2) ?></span></td>
                                    <td style="max-width:200px;font-size:.82rem;color:#555;">
                                        <?php if (!empty($notaLines2)): ?><ul class="mb-0 ps-3" style="font-size:.8rem;"><?php foreach ($notaLines2 as $nl2): ?><li><?= htmlspecialchars($nl2) ?></li><?php endforeach; ?></ul><?php else: ?><em class="text-muted">—</em><?php endif; ?>
                                    </td>
                                    <td><?php if (!empty($p2['archivo_comprobante'])): ?><a href="uploads/comprobantes_manuales/<?= htmlspecialchars($p2['archivo_comprobante']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill" style="font-size:.75rem;"><i class="fas fa-file-alt"></i> Ver</a><?php else: ?><em class="text-muted small">—</em><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot><tr style="background:#f8f9fa;font-weight:700;"><td colspan="3" style="padding:10px 14px;text-align:right;color:#555;">Total pagado:</td><td colspan="4" style="padding:10px 14px;color:var(--dark);">S/ <?= fmt(array_sum(array_column($detalle['_pagos'], 'monto'))) ?></td></tr></tfoot>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                    <!-- Documentos -->
                    <?php if (!empty($detalle['_documentos'])): ?>
                    <div class="dp-section">
                        <div class="dp-section-title"><i class="fas fa-folder-open" style="color:var(--pink)"></i> Documentos <span class="count-badge"><?= count($detalle['_documentos']) ?></span></div>
                        <div class="row g-2">
                            <?php foreach ($detalle['_documentos'] as $doc): ?>
                            <div class="col-sm-6 col-md-4"><div style="background:#f8f9fa;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:center;"><i class="fas fa-file-pdf" style="color:var(--pink);font-size:1.4rem;"></i><div><div style="font-weight:600;font-size:.85rem;color:var(--dark);"><?= htmlspecialchars($doc['tipo_documento'] ?? 'Documento') ?></div><div style="font-size:.75rem;color:#888;"><?= !empty($doc['fecha_subida']) ? date('d/m/Y', strtotime($doc['fecha_subida'])) : '' ?></div></div><?php if (!empty($doc['archivo'])): ?><a href="uploads/<?= htmlspecialchars($doc['archivo']) ?>" target="_blank" style="margin-left:auto;color:var(--pink);font-size:.8rem;">Ver</a><?php endif; ?></div></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- Documentos subidos -->
                    <?php if (!empty($detalle['_docs_subidos'])): ?>
                    <div class="dp-section">
                        <div class="dp-section-title">
                            <i class="fas fa-file-upload" style="color:var(--pink)"></i>
                            Documentos Subidos
                            <span class="count-badge"><?= count($detalle['_docs_subidos']) ?></span>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($detalle['_docs_subidos'] as $doc2):
                                $ext2 = strtolower(pathinfo($doc2['nombre_original'], PATHINFO_EXTENSION));
                                $ico2 = match($ext2) {
                                    'pdf'                    => 'fa-file-pdf text-danger',
                                    'doc','docx'             => 'fa-file-word text-primary',
                                    'jpg','jpeg','png','gif' => 'fa-file-image text-success',
                                    'xlsx','xls'             => 'fa-file-excel text-success',
                                    default                  => 'fa-file text-secondary'
                                };
                            ?>
                            <div class="col-sm-6 col-md-4">
                                <div style="background:#f8f9fa;border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:center;">
                                    <i class="fas <?= $ico2 ?>" style="font-size:1.4rem;"></i>
                                    <div style="flex:1;min-width:0;">
                                        <div style="font-weight:600;font-size:.85rem;color:var(--dark);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <?= htmlspecialchars($doc2['nombre_original']) ?>
                                        </div>
                                        <div style="font-size:.72rem;color:#888;">
                                            <?= htmlspecialchars($doc2['tipo_documento']) ?>
                                            · <?= !empty($doc2['fecha_subida']) ? date('d/m/Y', strtotime($doc2['fecha_subida'])) : '' ?>
                                        </div>
                                    </div>
                                    <a href="<?= htmlspecialchars($doc2['ruta_archivo']) ?>" target="_blank"
                                       style="color:var(--pink);font-size:.8rem;white-space:nowrap;">
                                        <i class="fas fa-eye"></i> Ver
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- Acceso rápido -->
                    <div class="dp-section">
                        <div class="dp-section-title"><i class="fas fa-external-link-alt" style="color:var(--pink)"></i> Acceso rápido</div>
                        <?php
                        $cobranzaMap2 = ['victor'=>'victorcobranza.php','hogar'=>'hogarcobranza.php','aurora'=>'auroracobranza.php','colina'=>'colinacobranza.php','bosque'=>'bosquecobranza.php','amelia'=>'ameliacobranza.php','veliz'=>'velizcobranza.php','trujillo'=>'trujillocobranza.php','ignacio'=>'ignaciocobranza.php'];
                        $cobFile2 = $cobranzaMap2[$detalle['_proyecto_key']] ?? null;
                        ?>
                        <div class="d-flex gap-2 flex-wrap">
                            <?php if ($cobFile2): ?>
                            <a href="<?= $cobFile2 ?>?dni=<?= urlencode($detalle['dni']) ?>" class="btn btn-sm rounded-pill px-3" style="background:var(--pink);color:#fff;border:none;"><i class="fas fa-money-bill-wave"></i> Ir a Cobranza</a>
                            <?php endif; ?>
                            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fas fa-print"></i> Imprimir ficha</button>
                        </div>
                    </div>
                </div><!-- /dp-body -->
            </div><!-- /detail-panel -->
        </div><!-- /col-lg-8 -->
        <?php endif; /* normal mode detalle */ ?>

    </div><!-- /row -->
<?php endif; /* $modo_fecha */ ?>

    <?php elseif ($buscar_activo && empty($resultados)): ?>
    <div class="empty-state">
        <i class="fas fa-user-slash"></i>
        <h3>No se encontraron clientes</h3>
        <p class="text-muted">
            <?php if ($modo_fecha): ?>
                <?= $fecha_desde === $fecha_hasta
                    ? 'Ningún cliente fue registrado el '.date('d/m/Y', strtotime($fecha_desde)).'.'
                    : 'Ningún cliente fue registrado entre el '.date('d/m/Y', strtotime($fecha_desde)).' y el '.date('d/m/Y', strtotime($fecha_hasta)).'.'; ?>
            <?php else: ?>
                Intenta buscar con otro término o revisa la ortografía.
            <?php endif; ?>
        </p>
    </div>

    <?php elseif (!$buscar_activo): ?>
    <div class="empty-state">
        <i class="fas fa-search"></i>
        <h3 style="color:#bbb;">Busca por nombre o selecciona una fecha</h3>
        <p class="text-muted" style="max-width:440px;margin:0 auto;">
            Escribe un nombre, DNI, teléfono o lote — o elige una <strong>fecha</strong> para ver todos
            los clientes registrados ese día en todos los proyectos.
        </p>
    </div>
    <?php endif; ?>

</div><!-- /container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto-submit on Enter
document.getElementById('searchInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        // Remove 'ver' param when doing a new search
        document.querySelectorAll('input[name=ver]').forEach(el => el.remove());
    }
});

// Scroll to top when detail panel is shown
<?php if ($detalle): ?>
window.scrollTo({ top: 0, behavior: 'smooth' });
<?php endif; ?>
</script>
</body>
</html>
