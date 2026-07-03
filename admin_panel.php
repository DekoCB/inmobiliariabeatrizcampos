<?php
// ── CONFIG ──────────────────────────────────────────────────────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

$host     = 'localhost';
$db_name  = 'u188616411_botardo';
$username = 'u188616411_botardo';
$password = '=gCoK8v^';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
        $username, $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ]
    );
    $pdo->exec("SET time_zone = '-05:00'");
    date_default_timezone_set('America/Lima');
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;color:red">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</div>');
}

// ── LOGOUT ───────────────────────────────────────────────────────────────────
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER['PHP_SELF'], '?'));
    exit;
}

// ── LOGIN ────────────────────────────────────────────────────────────────────
// ── REQUIERE LOGIN ADMIN ──────────────────────────────────────────────────────
// Usa la sesión del sistema principal, no tiene login propio
if (!isset($_SESSION['usuario_id']) || empty($_SESSION['es_admin'])) {
    header('Location: ver-mensajes.php'); //← cambia index.php por el nombre de tu archivo principal
    exit;
}
$_SESSION['admin_id']   = $_SESSION['usuario_id'];
$_SESSION['admin_name'] = $_SESSION['nombre_completo'];
$loggedIn = true;

// ── REQUIERE LOGIN ADMIN ──────────────────────────────────────────────────────
$loggedIn = isset($_SESSION['admin_id']);

// ── AJAX: datos para gráficos ─────────────────────────────────────────────────
if (isset($_GET['api']) && $loggedIn) {
    header('Content-Type: application/json');
    $api = $_GET['api'];

    try {
        // Verificar tabla mensajes_whatsapp
        $tbl = false;
        $r = $pdo->query("SHOW TABLES LIKE 'mensajes_whatsapp'");
        $tbl = ($r->rowCount() > 0);

        if ($api === 'dashboard') {
            $data = [];

            // Stats globales
            $data['total_usuarios'] = $pdo->query("SELECT COUNT(*) FROM usuarios_panel WHERE es_admin=0")->fetchColumn();
            $data['total_leads']    = $pdo->query("SELECT COUNT(*) FROM leads")->fetchColumn();
            $data['total_numeros']  = $pdo->query("SELECT COUNT(*) FROM numeros_asignados")->fetchColumn();
            $data['total_mensajes'] = $tbl ? $pdo->query("SELECT COUNT(*) FROM mensajes_whatsapp")->fetchColumn() : 0;
            $data['leads_hoy']      = $pdo->query("SELECT COUNT(*) FROM leads WHERE DATE(fecha_creado)=CURDATE()")->fetchColumn();
            $data['leads_semana']   = $pdo->query("SELECT COUNT(*) FROM leads WHERE fecha_creado >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();

            // Mensajes por usuario
            if ($tbl) {
                $stmt = $pdo->query("
                    SELECT u.nombre_completo as nombre, u.usuario,
                           COUNT(DISTINCT na.numero) as numeros_asignados,
                           COALESCE(SUM(CASE WHEN DATE(m.fecha_recibido)=CURDATE() THEN 1 ELSE 0 END),0) as mensajes_hoy,
                           COALESCE(COUNT(m.id),0) as total_mensajes,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id) as total_leads,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Muy Interesado') as muy_interesados,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Interesado') as interesados,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Desinteresado') as desinteresados
                    FROM usuarios_panel u
                    LEFT JOIN numeros_asignados na ON na.usuario_id=u.id
                    LEFT JOIN mensajes_whatsapp m ON m.numero=na.numero
                    WHERE u.es_admin=0
                    GROUP BY u.id
                    ORDER BY total_mensajes DESC
                ");
            } else {
                $stmt = $pdo->query("
                    SELECT u.nombre_completo as nombre, u.usuario,
                           COUNT(DISTINCT na.numero) as numeros_asignados,
                           0 as mensajes_hoy, 0 as total_mensajes,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id) as total_leads,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Muy Interesado') as muy_interesados,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Interesado') as interesados,
                           (SELECT COUNT(*) FROM leads l WHERE l.usuario_id=u.id AND l.grado_interes='Desinteresado') as desinteresados
                    FROM usuarios_panel u
                    LEFT JOIN numeros_asignados na ON na.usuario_id=u.id
                    WHERE u.es_admin=0
                    GROUP BY u.id
                    ORDER BY total_leads DESC
                ");
            }
            $data['asesores'] = $stmt->fetchAll();

            // Leads por interés global
            $stmt = $pdo->query("SELECT grado_interes, COUNT(*) as cnt FROM leads WHERE grado_interes IS NOT NULL GROUP BY grado_interes");
            $data['leads_interes'] = $stmt->fetchAll();

            // Leads por publicidad
            $stmt = $pdo->query("SELECT tipo_publicidad, COUNT(*) as cnt FROM leads WHERE tipo_publicidad IS NOT NULL GROUP BY tipo_publicidad ORDER BY cnt DESC");
            $data['leads_publicidad'] = $stmt->fetchAll();

            // Leads últimos 14 días
            $stmt = $pdo->query("
                SELECT DATE(fecha_creado) as dia, COUNT(*) as cnt
                FROM leads
                WHERE fecha_creado >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                GROUP BY DATE(fecha_creado)
                ORDER BY dia ASC
            ");
            $data['leads_timeline'] = $stmt->fetchAll();

            // Mensajes últimos 7 días por asesor (si existe tabla)
            if ($tbl) {
                $stmt = $pdo->query("
                    SELECT u.nombre_completo as nombre,
                           DATE(m.fecha_recibido) as dia,
                           COUNT(*) as cnt
                    FROM mensajes_whatsapp m
                    JOIN numeros_asignados na ON na.numero=m.numero
                    JOIN usuarios_panel u ON u.id=na.usuario_id
                    WHERE m.fecha_recibido >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                    AND u.es_admin=0
                    GROUP BY u.id, DATE(m.fecha_recibido)
                    ORDER BY dia ASC
                ");
                $data['mensajes_timeline'] = $stmt->fetchAll();
            } else {
                $data['mensajes_timeline'] = [];
            }

            // Top leads recientes
            $stmt = $pdo->query("
                SELECT l.nombre_lead, l.celular, l.grado_interes, l.tipo_publicidad,
                       l.fecha_actualizado, u.nombre_completo as asesor
                FROM leads l
                JOIN usuarios_panel u ON u.id=l.usuario_id
                ORDER BY l.fecha_actualizado DESC
                LIMIT 8
            ");
            $data['leads_recientes'] = $stmt->fetchAll();

            echo json_encode($data);
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard – Leon Grup</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
:root {
  --bg: #0a0e1a;
  --bg2: #0f1524;
  --card: #141927;
  --card2: #1a2035;
  --border: rgba(255,255,255,0.06);
  --wa: #25D366;
  --wa2: #128C7E;
  --acc: #00d4ff;
  --acc2: #0099cc;
  --pur: #a855f7;
  --pur2: #7c3aed;
  --grn: #22c55e;
  --red: #ef4444;
  --org: #f97316;
  --yel: #eab308;
  --txt: #e2e8f0;
  --txt2: #94a3b8;
  --txt3: #475569;
  --sw: 240px;
  --hh: 60px;
}
* { margin:0; padding:0; box-sizing:border-box; }
html, body { height:100%; overflow:hidden; }
body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--txt); font-size:14px; }

::-webkit-scrollbar { width:5px; height:5px; }
::-webkit-scrollbar-thumb { background:#2d3748; border-radius:5px; }
::-webkit-scrollbar-track { background:transparent; }

/* ─── AUTH ─────────────────────────────────────────────────── */
.auth-wrap {
  min-height:100vh; overflow:auto;
  display:flex; align-items:center; justify-content:center;
  background: radial-gradient(ellipse at 20% 50%, rgba(168,85,247,0.15) 0%, transparent 60%),
              radial-gradient(ellipse at 80% 20%, rgba(0,212,255,0.1) 0%, transparent 50%),
              var(--bg);
}
.auth-card {
  width:100%; max-width:400px; margin:20px;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:20px;
  overflow:hidden;
  box-shadow: 0 40px 80px rgba(0,0,0,0.6), inset 0 1px 0 rgba(255,255,255,0.05);
  animation: fadeUp 0.4s ease;
}
@keyframes fadeUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
.auth-top {
  padding:32px;
  background: linear-gradient(135deg, rgba(37,211,102,0.15), rgba(0,212,255,0.08));
  border-bottom:1px solid var(--border);
  text-align:center;
}
.auth-logo {
  width:60px; height:60px; border-radius:16px;
  background:linear-gradient(135deg,var(--wa),var(--wa2));
  display:inline-flex; align-items:center; justify-content:center;
  font-size:26px; color:#fff; margin-bottom:14px;
  box-shadow:0 8px 24px rgba(37,211,102,0.3);
}
.auth-top h1 { font-size:20px; font-weight:800; color:#fff; margin-bottom:4px; }
.auth-top p { font-size:12px; color:var(--txt2); letter-spacing:1px; text-transform:uppercase; }
.auth-body { padding:28px; }
.auth-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.8px; color:var(--txt2); display:block; margin-bottom:6px; }
.auth-input {
  width:100%; padding:11px 14px;
  background:var(--bg2); border:1.5px solid var(--border);
  border-radius:10px; font-family:inherit; font-size:14px;
  color:var(--txt); transition:all 0.2s; margin-bottom:14px;
}
.auth-input:focus { outline:none; border-color:var(--wa); box-shadow:0 0 0 3px rgba(37,211,102,0.12); }
.auth-btn {
  width:100%; padding:13px;
  background:linear-gradient(135deg,var(--wa),var(--wa2));
  border:none; border-radius:10px;
  font-family:inherit; font-size:14px; font-weight:700;
  color:#fff; cursor:pointer; transition:all 0.2s;
  box-shadow:0 4px 16px rgba(37,211,102,0.25);
}
.auth-btn:hover { transform:translateY(-1px); box-shadow:0 8px 24px rgba(37,211,102,0.35); }
.auth-err {
  background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3);
  border-radius:8px; padding:10px 13px; color:#fca5a5;
  font-size:12px; margin-bottom:14px; display:flex; align-items:center; gap:7px;
}

/* ─── APP SHELL ─────────────────────────────────────────────── */
.app { display:flex; height:100vh; overflow:hidden; }

/* SIDEBAR */
.sidebar {
  width:var(--sw); flex-shrink:0;
  background:var(--card);
  border-right:1px solid var(--border);
  display:flex; flex-direction:column;
  overflow:hidden; z-index:100;
  box-shadow:4px 0 20px rgba(0,0,0,0.3);
}
.sb-logo {
  padding:18px 16px;
  border-bottom:1px solid var(--border);
  display:flex; align-items:center; gap:10px;
}
.sb-logo-icon {
  width:36px; height:36px; border-radius:10px;
  background:linear-gradient(135deg,var(--wa),var(--wa2));
  display:flex; align-items:center; justify-content:center;
  font-size:16px; color:#fff; flex-shrink:0;
  box-shadow:0 4px 12px rgba(37,211,102,0.3);
}
.sb-logo span { font-size:14px; font-weight:800; color:#fff; }
.sb-logo sub { font-size:10px; color:var(--txt2); display:block; font-weight:400; }
.sb-nav { flex:1; padding:10px 8px; overflow-y:auto; }
.sb-section { font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:var(--txt3); padding:12px 10px 4px; }
.sb-item {
  display:flex; align-items:center; gap:10px;
  padding:10px 12px; border-radius:10px;
  color:var(--txt2); text-decoration:none;
  font-size:13px; font-weight:500;
  transition:all 0.15s; cursor:pointer;
  border:none; background:transparent; font-family:inherit; width:100%;
  white-space:nowrap;
}
.sb-item:hover { background:rgba(255,255,255,0.05); color:var(--txt); }
.sb-item.active { background:rgba(0,212,255,0.1); color:var(--acc); }
.sb-item i { width:18px; font-size:15px; flex-shrink:0; }
.sb-badge {
  margin-left:auto; background:var(--wa); color:#fff;
  border-radius:20px; padding:1px 7px; font-size:10px; font-weight:700;
}
.sb-footer {
  padding:12px; border-top:1px solid var(--border);
}
.sb-user {
  display:flex; align-items:center; gap:9px;
  padding:10px; background:var(--bg2);
  border-radius:10px; border:1px solid var(--border);
}
.sb-avatar {
  width:32px; height:32px; border-radius:9px;
  background:linear-gradient(135deg,var(--pur),var(--pur2));
  display:flex; align-items:center; justify-content:center;
  color:#fff; font-weight:800; font-size:13px; flex-shrink:0;
}
.sb-uname { font-size:12px; font-weight:700; color:#fff; }
.sb-urole { font-size:10px; color:var(--txt3); }
.sb-logout {
  background:transparent; border:none; color:rgba(239,68,68,0.6);
  cursor:pointer; padding:5px; border-radius:6px; margin-left:auto;
  transition:all 0.2s; font-size:14px;
}
.sb-logout:hover { color:var(--red); background:rgba(239,68,68,0.1); }

/* MAIN */
.main-wrap { flex:1; display:flex; flex-direction:column; overflow:hidden; min-width:0; }

/* TOPBAR */
.topbar {
  height:var(--hh); flex-shrink:0;
  background:var(--card);
  border-bottom:1px solid var(--border);
  display:flex; align-items:center;
  padding:0 20px; gap:14px;
  box-shadow:0 2px 10px rgba(0,0,0,0.2);
}
.topbar-title { font-size:17px; font-weight:800; color:#fff; }
.topbar-sub { font-size:11px; color:var(--txt2); margin-left:4px; }
.topbar-right { margin-left:auto; display:flex; align-items:center; gap:10px; }
.status-dot { display:flex; align-items:center; gap:5px; font-size:11px; color:var(--grn); font-weight:600; }
.status-dot::before { content:''; width:7px; height:7px; border-radius:50%; background:var(--grn); animation:pulse 2s infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.5} }
.refresh-btn {
  background:var(--bg2); border:1px solid var(--border);
  color:var(--txt2); padding:7px 13px; border-radius:8px;
  font-family:inherit; font-size:12px; font-weight:600;
  cursor:pointer; transition:all 0.2s; display:flex; align-items:center; gap:6px;
}
.refresh-btn:hover { border-color:var(--acc); color:var(--acc); }

/* CONTENT */
.content { flex:1; overflow-y:auto; padding:18px 20px; }

/* PAGES */
.page { display:none; }
.page.active { display:block; }

/* KPI GRID */
.kpi-grid {
  display:grid;
  grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));
  gap:12px; margin-bottom:18px;
}
.kpi-card {
  background:var(--card); border:1px solid var(--border);
  border-radius:14px; padding:16px 18px;
  position:relative; overflow:hidden;
  transition:all 0.2s;
  box-shadow:0 2px 8px rgba(0,0,0,0.2);
}
.kpi-card:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(0,0,0,0.3); }
.kpi-card::before {
  content:''; position:absolute; inset:0;
  background:linear-gradient(135deg, var(--kpi-color, transparent) 0%, transparent 60%);
  opacity:0.06;
}
.kpi-top { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
.kpi-icon {
  width:38px; height:38px; border-radius:10px;
  display:flex; align-items:center; justify-content:center;
  font-size:16px; flex-shrink:0;
}
.kpi-trend { font-size:11px; font-weight:700; padding:3px 7px; border-radius:6px; }
.kpi-val { font-size:26px; font-weight:800; color:#fff; font-family:'Space Mono',monospace; line-height:1; margin-bottom:3px; }
.kpi-lbl { font-size:11px; color:var(--txt2); font-weight:500; }

/* CHARTS GRID */
.charts-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
.chart-card {
  background:var(--card); border:1px solid var(--border);
  border-radius:14px; padding:16px 18px;
  box-shadow:0 2px 8px rgba(0,0,0,0.2);
}
.chart-card.full { grid-column:1 / -1; }
.chart-title { font-size:13px; font-weight:800; color:#fff; margin-bottom:4px; display:flex; align-items:center; gap:7px; }
.chart-sub { font-size:11px; color:var(--txt2); margin-bottom:14px; }
.chart-wrap { position:relative; }

/* ASESORES TABLE */
.asesores-section { margin-bottom:18px; }
.section-header {
  display:flex; align-items:center; justify-content:space-between;
  margin-bottom:12px;
}
.section-title { font-size:14px; font-weight:800; color:#fff; display:flex; align-items:center; gap:8px; }
.section-count { font-size:11px; color:var(--txt2); background:var(--card2); padding:3px 9px; border-radius:20px; }
.asesores-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:12px; }
.asesor-card {
  background:var(--card); border:1px solid var(--border);
  border-radius:14px; padding:16px;
  transition:all 0.2s;
  box-shadow:0 2px 8px rgba(0,0,0,0.2);
}
.asesor-card:hover { transform:translateY(-2px); border-color:rgba(0,212,255,0.2); box-shadow:0 8px 24px rgba(0,0,0,0.3); }
.asesor-top { display:flex; align-items:center; gap:10px; margin-bottom:14px; }
.asesor-avatar {
  width:44px; height:44px; border-radius:12px;
  background:linear-gradient(135deg,var(--acc),var(--acc2));
  display:flex; align-items:center; justify-content:center;
  color:#fff; font-weight:800; font-size:18px; flex-shrink:0;
}
.asesor-name { font-size:14px; font-weight:700; color:#fff; }
.asesor-user { font-size:11px; color:var(--txt2); font-family:'Space Mono',monospace; }
.asesor-stats { display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:12px; }
.as-stat {
  background:var(--bg2); border-radius:9px; padding:9px 11px;
  border:1px solid var(--border);
}
.as-stat-val { font-size:20px; font-weight:800; color:#fff; font-family:'Space Mono',monospace; line-height:1; }
.as-stat-lbl { font-size:10px; color:var(--txt2); margin-top:2px; }
.lead-bar { margin-top:4px; }
.lead-bar-label { display:flex; justify-content:space-between; font-size:10px; color:var(--txt2); margin-bottom:4px; }
.bar-track { background:var(--bg2); border-radius:4px; height:5px; overflow:hidden; }
.bar-fill { height:100%; border-radius:4px; transition:width 0.8s ease; }
.interesse-badges { display:flex; gap:5px; flex-wrap:wrap; }
.ibadge { padding:3px 9px; border-radius:6px; font-size:10px; font-weight:700; }
.ibadge-hot { background:rgba(34,197,94,0.15); color:var(--grn); border:1px solid rgba(34,197,94,0.2); }
.ibadge-med { background:rgba(0,212,255,0.12); color:var(--acc); border:1px solid rgba(0,212,255,0.15); }
.ibadge-cold { background:rgba(239,68,68,0.1); color:var(--red); border:1px solid rgba(239,68,68,0.15); }

/* LEADS TABLE */
.table-card {
  background:var(--card); border:1px solid var(--border);
  border-radius:14px; overflow:hidden;
  box-shadow:0 2px 8px rgba(0,0,0,0.2);
  margin-bottom:18px;
}
.table-header {
  padding:14px 18px; border-bottom:1px solid var(--border);
  display:flex; align-items:center; justify-content:space-between;
}
.table-header h3 { font-size:13px; font-weight:800; color:#fff; display:flex; align-items:center; gap:7px; }
table.dt { width:100%; border-collapse:collapse; }
table.dt thead { background:var(--bg2); }
table.dt th {
  padding:9px 14px; text-align:left;
  font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.7px;
  color:var(--txt3); white-space:nowrap;
}
table.dt td { padding:10px 14px; border-bottom:1px solid var(--border); font-size:12px; vertical-align:middle; }
table.dt tr:last-child td { border-bottom:none; }
table.dt tr:hover td { background:rgba(255,255,255,0.02); }
.tag { padding:3px 8px; border-radius:5px; font-size:10px; font-weight:700; white-space:nowrap; }
.tag-hot { background:rgba(34,197,94,0.15); color:var(--grn); }
.tag-med { background:rgba(0,212,255,0.12); color:var(--acc); }
.tag-cold { background:rgba(239,68,68,0.1); color:var(--red); }
.tag-pub { background:rgba(168,85,247,0.12); color:var(--pur); }
.empty-row { text-align:center; padding:40px; color:var(--txt3); font-size:13px; }

/* LOADING */
.loading-overlay {
  position:fixed; inset:0; background:var(--bg);
  display:flex; flex-direction:column; align-items:center; justify-content:center;
  z-index:9999; transition:opacity 0.3s;
}
.loading-overlay.hidden { opacity:0; pointer-events:none; }
.spinner { width:40px; height:40px; border:3px solid var(--border); border-top-color:var(--wa); border-radius:50%; animation:spin 0.8s linear infinite; margin-bottom:14px; }
@keyframes spin { to{transform:rotate(360deg)} }
.loading-text { font-size:13px; color:var(--txt2); }

/* RESPONSIVE */
@media(max-width:1100px) {
  .charts-grid { grid-template-columns:1fr; }
}
@media(max-width:820px) {
  :root { --sw:52px; }
  .sb-logo span, .sb-logo sub, .sb-section, .sb-item span, .sb-badge, .sb-uname, .sb-urole { display:none; }
  .sb-logo-icon { margin:0 auto; }
  .sb-item { justify-content:center; padding:12px 0; }
  .sb-item i { width:auto; }
  .sb-user { justify-content:center; }
  .sb-avatar { margin:0; }
  .sb-logout { margin-left:0; }
}
@media(max-width:600px) {
  .kpi-grid { grid-template-columns:1fr 1fr; }
  .asesores-grid { grid-template-columns:1fr; }
  .content { padding:12px 14px; }
}
</style>
</head>
<body>

<div class="loading-overlay" id="loader">
  <div class="spinner"></div>
  <div class="loading-text">Cargando dashboard...</div>
</div>

<?php if (!$loggedIn): ?>
<!-- ─── LOGIN ─────────────────────────────────────────────────── -->
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-top">
      <div class="auth-logo"><i class="fab fa-whatsapp"></i></div>
      <h1>Panel Administrativo</h1>
      <p>Leon Grup · CRM System</p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?>
      <div class="auth-err"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <label class="auth-label">Usuario</label>
        <input type="text" name="usuario" class="auth-input" placeholder="admin" required autocomplete="username" value="<?= isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : '' ?>">
        <label class="auth-label">Contraseña</label>
        <input type="password" name="password" class="auth-input" placeholder="••••••••" required autocomplete="current-password">
        <button type="submit" name="login" class="auth-btn"><i class="fas fa-lock"></i> Acceder al Panel</button>
      </form>
    </div>
  </div>
</div>
<script>document.getElementById('loader').classList.add('hidden');</script>

<?php else: ?>
<!-- ─── APP ─────────────────────────────────────────────────── -->
<div class="app">

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sb-logo">
    <div class="sb-logo-icon"><i class="fab fa-whatsapp"></i></div>
    <div>
      <span>CRM Admin</span>
      <sub>Leon Grup</sub>
    </div>
  </div>
  <div class="sb-nav">
    <div class="sb-section">Panel</div>
    <button class="sb-item active" onclick="showPage('overview',this)">
      <i class="fas fa-chart-line"></i><span>Overview</span>
    </button>
    <button class="sb-item" onclick="showPage('asesores',this)">
      <i class="fas fa-users"></i><span>Asesores</span>
      <span class="sb-badge" id="cnt-asesores">...</span>
    </button>
    <button class="sb-item" onclick="showPage('mensajes',this)">
      <i class="fas fa-comments"></i><span>Mensajes</span>
    </button>
    <button class="sb-item" onclick="showPage('leads',this)">
      <i class="fas fa-user-tie"></i><span>Leads</span>
      <span class="sb-badge" id="cnt-leads">...</span>
    </button>
  </div>
  <div class="sb-footer">
    <div class="sb-user">
      <div class="sb-avatar"><?= strtoupper(substr($_SESSION['admin_name'], 0, 1)) ?></div>
      <div style="flex:1;min-width:0">
        <div class="sb-uname"><?= htmlspecialchars($_SESSION['admin_name']) ?></div>
        <div class="sb-urole">Administrador</div>
      </div>
      <a href="?logout" class="sb-logout"><i class="fas fa-sign-out-alt"></i></a>
    </div>
  </div>
</div>

<!-- MAIN -->
<div class="main-wrap">
  <!-- TOPBAR -->
  <div class="topbar">
    <div>
      <span class="topbar-title" id="topbar-title">Overview General</span>
      <span class="topbar-sub" id="topbar-sub">· Panel de control</span>
    </div>
    <div class="topbar-right">
      <div class="status-dot">En línea</div>
      <button class="refresh-btn" onclick="loadData()"><i class="fas fa-sync-alt" id="sync-icon"></i> Actualizar</button>
    </div>
  </div>

  <!-- CONTENT -->
  <div class="content" id="main-content">

    <!-- ─── PAGE: OVERVIEW ─── -->
    <div class="page active" id="page-overview">

      <!-- KPIs -->
      <div class="kpi-grid" id="kpi-grid">
        <div class="kpi-card" style="--kpi-color:#25D366">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(37,211,102,0.15);color:var(--wa)"><i class="fas fa-comments"></i></div>
          </div>
          <div class="kpi-val" id="kpi-mensajes">—</div>
          <div class="kpi-lbl">Total Mensajes</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#00d4ff">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(0,212,255,0.12);color:var(--acc)"><i class="fas fa-users"></i></div>
          </div>
          <div class="kpi-val" id="kpi-usuarios">—</div>
          <div class="kpi-lbl">Asesores Activos</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#a855f7">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(168,85,247,0.12);color:var(--pur)"><i class="fas fa-user-tie"></i></div>
          </div>
          <div class="kpi-val" id="kpi-leads">—</div>
          <div class="kpi-lbl">Total Leads</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#22c55e">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(34,197,94,0.12);color:var(--grn)"><i class="fas fa-fire"></i></div>
          </div>
          <div class="kpi-val" id="kpi-leads-hoy">—</div>
          <div class="kpi-lbl">Leads Hoy</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#f97316">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(249,115,22,0.12);color:var(--org)"><i class="fas fa-phone-alt"></i></div>
          </div>
          <div class="kpi-val" id="kpi-numeros">—</div>
          <div class="kpi-lbl">Números Asignados</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#eab308">
          <div class="kpi-top">
            <div class="kpi-icon" style="background:rgba(234,179,8,0.12);color:var(--yel)"><i class="fas fa-calendar-week"></i></div>
          </div>
          <div class="kpi-val" id="kpi-leads-semana">—</div>
          <div class="kpi-lbl">Leads esta semana</div>
        </div>
      </div>

      <!-- CHARTS ROW 1 -->
      <div class="charts-grid">
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-chart-area" style="color:var(--wa)"></i> Leads por día (últimas 2 semanas)</div>
          <div class="chart-sub">Nuevos leads registrados por fecha</div>
          <div class="chart-wrap"><canvas id="ch-timeline" height="200"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-chart-pie" style="color:var(--pur)"></i> Grado de Interés</div>
          <div class="chart-sub">Distribución global de leads</div>
          <div class="chart-wrap" style="max-width:260px;margin:0 auto"><canvas id="ch-interes" height="220"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-bullhorn" style="color:var(--acc)"></i> Fuente de Publicidad</div>
          <div class="chart-sub">¿De dónde vienen los leads?</div>
          <div class="chart-wrap"><canvas id="ch-publicidad" height="200"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-chart-bar" style="color:var(--org)"></i> Leads por Asesor</div>
          <div class="chart-sub">Comparativa de rendimiento</div>
          <div class="chart-wrap"><canvas id="ch-asesores-bar" height="200"></canvas></div>
        </div>
      </div>

      <!-- MENSAJES TIMELINE (full width) -->
      <div class="chart-card full" style="margin-bottom:18px">
        <div class="chart-title"><i class="fas fa-comments" style="color:var(--wa)"></i> Mensajes recibidos por asesor (últimos 7 días)</div>
        <div class="chart-sub">Actividad de mensajes de WhatsApp</div>
        <div class="chart-wrap"><canvas id="ch-msg-timeline" height="160"></canvas></div>
      </div>

      <!-- LEADS RECIENTES -->
      <div class="table-card">
        <div class="table-header">
          <h3><i class="fas fa-clock" style="color:var(--acc)"></i> Leads Recientes</h3>
          <span style="font-size:11px;color:var(--txt2)">Últimas 8 actualizaciones</span>
        </div>
        <div style="overflow-x:auto">
        <table class="dt">
          <thead><tr>
            <th>Nombre</th><th>Celular</th><th>Interés</th><th>Publicidad</th><th>Asesor</th><th>Última actualización</th>
          </tr></thead>
          <tbody id="leads-recientes-body">
            <tr><td colspan="6" class="empty-row"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>
          </tbody>
        </table>
        </div>
      </div>
    </div><!-- /overview -->

    <!-- ─── PAGE: ASESORES ─── -->
    <div class="page" id="page-asesores">
      <div class="asesores-section">
        <div class="section-header">
          <div class="section-title"><i class="fas fa-users" style="color:var(--acc)"></i> Rendimiento por Asesor</div>
          <span class="section-count" id="asesores-count">...</span>
        </div>
        <div class="asesores-grid" id="asesores-grid">
          <div style="text-align:center;padding:40px;color:var(--txt2);font-size:13px">
            <i class="fas fa-spinner fa-spin" style="font-size:24px;margin-bottom:10px;display:block"></i>Cargando asesores...
          </div>
        </div>
      </div>
      <!-- Gráfico comparativo -->
      <div class="chart-card">
        <div class="chart-title"><i class="fas fa-chart-bar" style="color:var(--acc)"></i> Comparativa total de leads por asesor</div>
        <div class="chart-sub">Muy Interesado · Interesado · Desinteresado</div>
        <div class="chart-wrap"><canvas id="ch-asesores-stacked" height="220"></canvas></div>
      </div>
    </div>

    <!-- ─── PAGE: MENSAJES ─── -->
    <div class="page" id="page-mensajes">
      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:18px">
        <div class="kpi-card" style="--kpi-color:#25D366">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(37,211,102,0.15);color:var(--wa)"><i class="fas fa-comments"></i></div></div>
          <div class="kpi-val" id="m-total">—</div><div class="kpi-lbl">Total mensajes</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#f97316">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(249,115,22,0.12);color:var(--org)"><i class="fas fa-phone-alt"></i></div></div>
          <div class="kpi-val" id="m-numeros">—</div><div class="kpi-lbl">Números asignados</div>
        </div>
      </div>
      <div class="chart-card" style="margin-bottom:14px">
        <div class="chart-title"><i class="fas fa-comments" style="color:var(--wa)"></i> Mensajes por asesor (7 días)</div>
        <div class="chart-sub">Comparativa diaria de recepción de mensajes</div>
        <div class="chart-wrap"><canvas id="ch-msg-asesor" height="260"></canvas></div>
      </div>
      <div class="asesores-section">
        <div class="section-header">
          <div class="section-title"><i class="fas fa-table" style="color:var(--acc)"></i> Detalle por Asesor</div>
        </div>
        <div class="table-card">
          <div style="overflow-x:auto">
          <table class="dt">
            <thead><tr>
              <th>Asesor</th><th>Núms. Asignados</th><th>Total Mensajes</th><th>Mensajes Hoy</th><th>Total Leads</th>
            </tr></thead>
            <tbody id="msg-table-body">
              <tr><td colspan="5" class="empty-row">Cargando...</td></tr>
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ─── PAGE: LEADS ─── -->
    <div class="page" id="page-leads">
      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:18px">
        <div class="kpi-card" style="--kpi-color:#a855f7">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(168,85,247,0.12);color:var(--pur)"><i class="fas fa-users"></i></div></div>
          <div class="kpi-val" id="l-total">—</div><div class="kpi-lbl">Total leads</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#22c55e">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(34,197,94,0.12);color:var(--grn)"><i class="fas fa-fire"></i></div></div>
          <div class="kpi-val" id="l-hot">—</div><div class="kpi-lbl">Muy interesados</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#00d4ff">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(0,212,255,0.12);color:var(--acc)"><i class="fas fa-thumbs-up"></i></div></div>
          <div class="kpi-val" id="l-med">—</div><div class="kpi-lbl">Interesados</div>
        </div>
        <div class="kpi-card" style="--kpi-color:#ef4444">
          <div class="kpi-top"><div class="kpi-icon" style="background:rgba(239,68,68,0.1);color:var(--red)"><i class="fas fa-times-circle"></i></div></div>
          <div class="kpi-val" id="l-cold">—</div><div class="kpi-lbl">Desinteresados</div>
        </div>
      </div>
      <div class="charts-grid" style="margin-bottom:18px">
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-chart-pie" style="color:var(--pur)"></i> Por grado de interés</div>
          <div class="chart-sub">Distribución global</div>
          <div class="chart-wrap" style="max-width:250px;margin:0 auto"><canvas id="ch-l-interes" height="220"></canvas></div>
        </div>
        <div class="chart-card">
          <div class="chart-title"><i class="fas fa-bullhorn" style="color:var(--acc)"></i> Por fuente de publicidad</div>
          <div class="chart-sub">Origen de los leads</div>
          <div class="chart-wrap"><canvas id="ch-l-pub" height="220"></canvas></div>
        </div>
      </div>
      <div class="chart-card" style="margin-bottom:18px">
        <div class="chart-title"><i class="fas fa-calendar-alt" style="color:var(--grn)"></i> Evolución de leads (14 días)</div>
        <div class="chart-sub">Nuevos leads por día</div>
        <div class="chart-wrap"><canvas id="ch-l-timeline" height="180"></canvas></div>
      </div>
    </div>

  </div><!-- /content -->
</div><!-- /main-wrap -->
</div><!-- /app -->

<script>
// ─── STATE ──────────────────────────────────────────────────────────
var dashData = null;
var charts = {};

// ─── NAVIGATION ─────────────────────────────────────────────────────
function showPage(id, btn) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.sb-item').forEach(i => i.classList.remove('active'));
  document.getElementById('page-' + id).classList.add('active');
  btn.classList.add('active');
  var titles = { overview:'Overview General', asesores:'Gestión de Asesores', mensajes:'Análisis de Mensajes', leads:'Gestión de Leads' };
  var subs = { overview:'· Panel de control', asesores:'· Rendimiento individual', mensajes:'· Actividad WhatsApp', leads:'· Gestión y seguimiento' };
  document.getElementById('topbar-title').textContent = titles[id] || id;
  document.getElementById('topbar-sub').textContent = subs[id] || '';
  if (dashData) renderPage(id);
}

// ─── DATA LOADING ────────────────────────────────────────────────────
function loadData() {
  var icon = document.getElementById('sync-icon');
  icon.classList.add('fa-spin');
  fetch('?api=dashboard')
    .then(r => r.json())
    .then(data => {
      dashData = data;
      renderAll(data);
      icon.classList.remove('fa-spin');
      document.getElementById('loader').classList.add('hidden');
    })
    .catch(e => {
      console.error(e);
      icon.classList.remove('fa-spin');
      document.getElementById('loader').classList.add('hidden');
    });
}

// ─── RENDER ALL ──────────────────────────────────────────────────────
function renderAll(d) {
  // KPIs
  ani('kpi-mensajes',  d.total_mensajes);
  ani('kpi-usuarios',  d.total_usuarios);
  ani('kpi-leads',     d.total_leads);
  ani('kpi-leads-hoy', d.leads_hoy);
  ani('kpi-numeros',   d.total_numeros);
  ani('kpi-leads-semana', d.leads_semana);

  // Sidebar badges
  document.getElementById('cnt-asesores').textContent = d.total_usuarios;
  document.getElementById('cnt-leads').textContent = d.total_leads;

  // Leads KPIs page
  document.getElementById('l-total').textContent = d.total_leads;
  document.getElementById('m-total').textContent = d.total_mensajes;
  document.getElementById('m-numeros').textContent = d.total_numeros;

  var hot=0, med=0, cold=0;
  (d.leads_interes||[]).forEach(li => {
    if (li.grado_interes==='Muy Interesado') hot=li.cnt;
    else if (li.grado_interes==='Interesado') med=li.cnt;
    else cold=li.cnt;
  });
  document.getElementById('l-hot').textContent = hot;
  document.getElementById('l-med').textContent = med;
  document.getElementById('l-cold').textContent = cold;

  renderCharts(d);
  renderAsesoresGrid(d.asesores || []);
  renderLeadsRecientes(d.leads_recientes || []);
  renderMsgTable(d.asesores || []);
}

function renderPage(id) { /* charts already rendered */ }

// ─── ANIMATE NUMBER ──────────────────────────────────────────────────
function ani(id, target) {
  var el = document.getElementById(id);
  if (!el) return;
  var start = 0, end = parseInt(target)||0, dur = 800, step = dur/60;
  var timer = setInterval(() => {
    start += end/60;
    if (start >= end) { el.textContent = end.toLocaleString(); clearInterval(timer); }
    else el.textContent = Math.floor(start).toLocaleString();
  }, step);
}

// ─── CHARTS ──────────────────────────────────────────────────────────
Chart.defaults.color = '#64748b';
Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';

var palette = ['#25D366','#00d4ff','#a855f7','#f97316','#eab308','#ef4444','#22c55e','#ec4899'];

function mkChart(id, config) {
  var el = document.getElementById(id);
  if (!el) return;
  if (charts[id]) charts[id].destroy();
  charts[id] = new Chart(el, config);
  return charts[id];
}

function renderCharts(d) {
  // ── Timeline leads ──
  var days = [], counts = [];
  // Fill all 14 days
  for (var i=13; i>=0; i--) {
    var dt = new Date(); dt.setDate(dt.getDate()-i);
    var key = dt.toISOString().slice(0,10);
    days.push(dt.toLocaleDateString('es-PE',{day:'2-digit',month:'short'}));
    var found = (d.leads_timeline||[]).find(x=>x.dia===key);
    counts.push(found ? parseInt(found.cnt) : 0);
  }
  var gradCfg = ctx => {
    var g = ctx.createLinearGradient(0,0,0,200);
    g.addColorStop(0,'rgba(37,211,102,0.35)');
    g.addColorStop(1,'rgba(37,211,102,0)');
    return g;
  };
  mkChart('ch-timeline', {
    type:'line',
    data:{ labels:days, datasets:[{ label:'Leads', data:counts, borderColor:'#25D366', backgroundColor:ctx=>gradCfg(ctx.chart.ctx), tension:0.4, fill:true, pointRadius:3, pointBackgroundColor:'#25D366', pointBorderColor:'#0a0e1a', pointBorderWidth:2 }] },
    options:{ responsive:true, plugins:{ legend:{display:false} }, scales:{ x:{ grid:{color:'rgba(255,255,255,0.03)'} }, y:{ beginAtZero:true, grid:{color:'rgba(255,255,255,0.04)'}, ticks:{stepSize:1} } } }
  });
  mkChart('ch-l-timeline', {
    type:'bar',
    data:{ labels:days, datasets:[{ label:'Leads', data:counts, backgroundColor:'rgba(37,211,102,0.7)', borderColor:'#25D366', borderWidth:1.5, borderRadius:5 }] },
    options:{ responsive:true, plugins:{ legend:{display:false} }, scales:{ x:{ grid:{display:false} }, y:{ beginAtZero:true, grid:{color:'rgba(255,255,255,0.04)'}, ticks:{stepSize:1} } } }
  });

  // ── Interés doughnut ──
  var intLabels = [], intData = [], intColors = [];
  var imap = {'Muy Interesado':['#22c55e','rgba(34,197,94,0.8)'], 'Interesado':['#00d4ff','rgba(0,212,255,0.8)'], 'Desinteresado':['#ef4444','rgba(239,68,68,0.8)']};
  (d.leads_interes||[]).forEach(li => {
    intLabels.push(li.grado_interes||'Sin clasificar');
    intData.push(parseInt(li.cnt));
    intColors.push((imap[li.grado_interes]||['#64748b'])[0]);
  });
  var doughnutCfg = (id2,lbl,data,cols) => mkChart(id2, {
    type:'doughnut',
    data:{ labels:lbl, datasets:[{ data:data, backgroundColor:cols, borderColor:cols.map(c=>c+'33'), borderWidth:1, hoverOffset:6 }] },
    options:{ responsive:true, cutout:'68%', plugins:{ legend:{ position:'bottom', labels:{ padding:12, font:{size:11} } } } }
  });
  doughnutCfg('ch-interes', intLabels, intData, intColors);
  doughnutCfg('ch-l-interes', intLabels, intData, intColors);

  // ── Publicidad bar ──
  var pubL=[], pubD=[], pubC=[];
  (d.leads_publicidad||[]).forEach((p,i) => { pubL.push(p.tipo_publicidad||'N/A'); pubD.push(parseInt(p.cnt)); pubC.push(palette[i%palette.length]); });
  var hBarCfg = (id2,lbl,data,cols) => mkChart(id2, {
    type:'bar',
    data:{ labels:lbl, datasets:[{ label:'Leads', data:data, backgroundColor:cols.map(c=>c+'cc'), borderColor:cols, borderWidth:1.5, borderRadius:6 }] },
    options:{ indexAxis:'y', responsive:true, plugins:{ legend:{display:false} }, scales:{ x:{beginAtZero:true,grid:{color:'rgba(255,255,255,0.04)'}}, y:{grid:{display:false}} } }
  });
  hBarCfg('ch-publicidad', pubL, pubD, pubC);
  hBarCfg('ch-l-pub', pubL, pubD, pubC);

  // ── Asesores bar ──
  var asL=(d.asesores||[]).map(a=>a.nombre.split(' ')[0]);
  var asD=(d.asesores||[]).map(a=>parseInt(a.total_leads));
  mkChart('ch-asesores-bar', {
    type:'bar',
    data:{ labels:asL, datasets:[{ label:'Leads', data:asD, backgroundColor:'rgba(168,85,247,0.7)', borderColor:'#a855f7', borderWidth:1.5, borderRadius:6 }] },
    options:{ responsive:true, plugins:{ legend:{display:false} }, scales:{ x:{grid:{display:false}}, y:{beginAtZero:true,grid:{color:'rgba(255,255,255,0.04)'},ticks:{stepSize:1}} } }
  });

  // ── Asesores stacked ──
  mkChart('ch-asesores-stacked', {
    type:'bar',
    data:{ labels:asL, datasets:[
      { label:'Muy Interesado', data:(d.asesores||[]).map(a=>parseInt(a.muy_interesados)), backgroundColor:'rgba(34,197,94,0.8)', borderRadius:4 },
      { label:'Interesado',     data:(d.asesores||[]).map(a=>parseInt(a.interesados)),     backgroundColor:'rgba(0,212,255,0.7)',  borderRadius:4 },
      { label:'Desinteresado',  data:(d.asesores||[]).map(a=>parseInt(a.desinteresados)),  backgroundColor:'rgba(239,68,68,0.7)',  borderRadius:4 }
    ] },
    options:{ responsive:true, plugins:{ legend:{ position:'top', labels:{ padding:14, font:{size:11} } } }, scales:{ x:{stacked:true,grid:{display:false}}, y:{stacked:true,beginAtZero:true,grid:{color:'rgba(255,255,255,0.04)'}} } }
  });

  // ── Mensajes timeline por asesor ──
  var msgRaw = d.mensajes_timeline || [];
  var asesoresList = [...new Set(msgRaw.map(x=>x.nombre))];
  var msgDays = [];
  for (var i=6; i>=0; i--) {
    var dt2 = new Date(); dt2.setDate(dt2.getDate()-i);
    msgDays.push(dt2.toISOString().slice(0,10));
  }
  var msgDayLabels = msgDays.map(d2 => new Date(d2+'T12:00:00').toLocaleDateString('es-PE',{weekday:'short',day:'2-digit'}));

  var msgDatasets = asesoresList.map((nombre,idx) => ({
    label: nombre.split(' ')[0],
    data: msgDays.map(day => {
      var found = msgRaw.find(x=>x.nombre===nombre && x.dia===day);
      return found ? parseInt(found.cnt) : 0;
    }),
    borderColor: palette[idx%palette.length],
    backgroundColor: palette[idx%palette.length]+'33',
    tension:0.4, fill:false, pointRadius:4
  }));

  var mkLine = (id2,lbl,ds) => mkChart(id2, {
    type:'line',
    data:{ labels:lbl, datasets:ds.length?ds:[{label:'Sin datos',data:lbl.map(()=>0),borderColor:'#475569'}] },
    options:{ responsive:true, plugins:{ legend:{ position:'top', labels:{ padding:12, font:{size:11} } } }, scales:{ x:{grid:{color:'rgba(255,255,255,0.03)'}}, y:{beginAtZero:true,grid:{color:'rgba(255,255,255,0.04)'},ticks:{stepSize:1}} } }
  });
  mkLine('ch-msg-timeline', msgDayLabels, msgDatasets);
  mkLine('ch-msg-asesor', msgDayLabels, msgDatasets);
}

// ─── ASESORES GRID ──────────────────────────────────────────────────
function renderAsesoresGrid(asesores) {
  var el = document.getElementById('asesores-grid');
  document.getElementById('asesores-count').textContent = asesores.length + ' asesor(es)';
  if (!asesores.length) { el.innerHTML = '<div style="text-align:center;padding:40px;color:var(--txt2)">Sin asesores registrados</div>'; return; }
  el.innerHTML = asesores.map((a,i) => {
    var tot = parseInt(a.total_leads)||0;
    var hot = parseInt(a.muy_interesados)||0, med = parseInt(a.interesados)||0, cold = parseInt(a.desinteresados)||0;
    var pct = tot>0 ? Math.round((hot/tot)*100) : 0;
    var colors = ['rgba(0,212,255,0.8)','rgba(168,85,247,0.8)','rgba(37,211,102,0.8)','rgba(249,115,22,0.8)','rgba(234,179,8,0.8)','rgba(239,68,68,0.8)'];
    var bc = colors[i%colors.length];
    return `
    <div class="asesor-card">
      <div class="asesor-top">
        <div class="asesor-avatar" style="background:linear-gradient(135deg,${bc},${bc}99)">${a.nombre.charAt(0).toUpperCase()}</div>
        <div>
          <div class="asesor-name">${esc(a.nombre)}</div>
          <div class="asesor-user">@${esc(a.usuario)}</div>
        </div>
      </div>
      <div class="asesor-stats">
        <div class="as-stat">
          <div class="as-stat-val" style="color:var(--wa)">${parseInt(a.total_mensajes)||0}</div>
          <div class="as-stat-lbl">💬 Mensajes</div>
        </div>
        <div class="as-stat">
          <div class="as-stat-val" style="color:var(--acc)">${parseInt(a.numeros_asignados)||0}</div>
          <div class="as-stat-lbl">📱 Números</div>
        </div>
        <div class="as-stat">
          <div class="as-stat-val" style="color:var(--pur)">${tot}</div>
          <div class="as-stat-lbl">👤 Leads</div>
        </div>
        <div class="as-stat">
          <div class="as-stat-val" style="color:var(--org)">${parseInt(a.mensajes_hoy)||0}</div>
          <div class="as-stat-lbl">📅 Hoy</div>
        </div>
      </div>
      <div class="lead-bar">
        <div class="lead-bar-label"><span>Efectividad (muy interesados)</span><span>${pct}%</span></div>
        <div class="bar-track"><div class="bar-fill" style="width:${pct}%;background:linear-gradient(90deg,#22c55e,#16a34a)"></div></div>
      </div>
      <div class="interesse-badges" style="margin-top:10px">
        <span class="ibadge ibadge-hot">🔥 ${hot} Muy interesados</span>
        <span class="ibadge ibadge-med">✅ ${med} Interesados</span>
        <span class="ibadge ibadge-cold">❌ ${cold} Desinteresados</span>
      </div>
    </div>`;
  }).join('');
}

// ─── LEADS RECIENTES ─────────────────────────────────────────────────
function renderLeadsRecientes(leads) {
  var el = document.getElementById('leads-recientes-body');
  if (!leads.length) { el.innerHTML = '<tr><td colspan="6" class="empty-row">Sin leads registrados aún</td></tr>'; return; }
  var imap = {'Muy Interesado':'tag-hot','Interesado':'tag-med','Desinteresado':'tag-cold'};
  el.innerHTML = leads.map(l => `
    <tr>
      <td><strong>${esc(l.nombre_lead||'Sin nombre')}</strong></td>
      <td style="font-family:'Space Mono',monospace;font-size:11px">${esc(l.celular||'-')}</td>
      <td><span class="tag ${imap[l.grado_interes]||''}">${esc(l.grado_interes||'-')}</span></td>
      <td><span class="tag tag-pub">${esc(l.tipo_publicidad||'-')}</span></td>
      <td>${esc(l.asesor||'-')}</td>
      <td style="font-size:11px;color:var(--txt2)">${fmtDate(l.fecha_actualizado)}</td>
    </tr>`).join('');
}

// ─── MSG TABLE ────────────────────────────────────────────────────────
function renderMsgTable(asesores) {
  var el = document.getElementById('msg-table-body');
  if (!asesores.length) { el.innerHTML = '<tr><td colspan="5" class="empty-row">Sin asesores</td></tr>'; return; }
  el.innerHTML = asesores.map(a => `
    <tr>
      <td><strong>${esc(a.nombre)}</strong></td>
      <td>${parseInt(a.numeros_asignados)||0}</td>
      <td style="font-family:'Space Mono',monospace">${parseInt(a.total_mensajes)||0}</td>
      <td style="font-family:'Space Mono',monospace">${parseInt(a.mensajes_hoy)||0}</td>
      <td style="font-family:'Space Mono',monospace">${parseInt(a.total_leads)||0}</td>
    </tr>`).join('');
}

// ─── UTILS ───────────────────────────────────────────────────────────
function esc(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function fmtDate(s) {
  if (!s) return '-';
  var d = new Date(s.replace(' ','T'));
  return d.toLocaleDateString('es-PE',{day:'2-digit',month:'2-digit',year:'2-digit'}) + ' ' + d.toLocaleTimeString('es-PE',{hour:'2-digit',minute:'2-digit'});
}

// ─── INIT ─────────────────────────────────────────────────────────────
loadData();
// Auto-refresh cada 60s
setInterval(loadData, 60000);
</script>
<?php endif; ?>
</body>
</html>
