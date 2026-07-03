<?php
// ── CONFIG ──────────────────────────────────────────────────────────────────
error_reporting(E_ALL);
ini_set('display_errors', 0); // OFF en producción para no romper JSON responses
ini_set('log_errors', 1);
date_default_timezone_set('America/Lima'); // ← AGREGAR AQUÍ

session_start();

// ── DB ───────────────────────────────────────────────────────────────────────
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
} catch (PDOException $e) {
    // Si falla la conexión, mostrar error limpio
    if (isset($_POST['action']) || isset($_GET['get_lead'])) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'msg' => 'Error de conexión BD']);
        exit;
    }
    die('<h2 style="font-family:sans-serif;color:red;padding:30px">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</h2>');
}

// ── CREAR TABLAS (robusto, sin UNIQUE KEY IF NOT EXISTS) ─────────────────────
function crearTablas($pdo) {
    // usuarios_panel
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios_panel (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(50) NOT NULL,
        password VARCHAR(255) NOT NULL,
        nombre_completo VARCHAR(100) NOT NULL,
        es_admin TINYINT(1) DEFAULT 0,
        fecha_creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_usuario (usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Agregar columna es_admin si no existe
    try {
        $pdo->exec("ALTER TABLE usuarios_panel ADD COLUMN es_admin TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) { /* ya existe, ignorar */ }

    // numeros_asignados
    $pdo->exec("CREATE TABLE IF NOT EXISTS numeros_asignados (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero VARCHAR(30) NOT NULL,
        usuario_id INT NOT NULL,
        fecha_asignado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uk_numero (numero)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // leads - sin UNIQUE KEY problemático
    $pdo->exec("CREATE TABLE IF NOT EXISTS leads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero VARCHAR(30) NOT NULL,
        usuario_id INT NOT NULL,
        nombre_lead VARCHAR(100) DEFAULT NULL,
        celular VARCHAR(30) DEFAULT NULL,
        grado_interes VARCHAR(30) DEFAULT NULL,
        referido VARCHAR(100) DEFAULT NULL,
        tipo_publicidad VARCHAR(50) DEFAULT NULL,
        observacion TEXT,
        fecha_primera_llamada DATE DEFAULT NULL,
        comentario_primera_llamada TEXT,
        fecha_rellamada1 DATE DEFAULT NULL,
        comentario_rellamada1 TEXT,
        fecha_rellamada2 DATE DEFAULT NULL,
        comentario_rellamada2 TEXT,
        fecha_rellamada3 DATE DEFAULT NULL,
        comentario_rellamada3 TEXT,
        fecha_creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Agregar índice único en leads.numero si no existe
    try {
        $pdo->exec("ALTER TABLE leads ADD UNIQUE KEY uk_lead_numero (numero)");
    } catch (PDOException $e) { /* ya existe, ignorar */ }

    // Admin por defecto
    $stmt = $pdo->query("SELECT COUNT(*) as c FROM usuarios_panel WHERE es_admin=1");
    $r = $stmt->fetch();
    if ($r['c'] == 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO usuarios_panel (usuario, password, nombre_completo, es_admin) VALUES (?,?,?,1)");
        $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrador']);
    }
}

// Solo crear tablas si hay sesión o es primera vez
$debug_mode = !isset($_SESSION['usuario_id']) && !isset($_GET['iniciar']) && !isset($_COOKIE['sistema_iniciado']);

if ($debug_mode) {
    try { crearTablas($pdo); } catch (PDOException $e) {}
} else {
    // Siempre intentar crear tabla leads silenciosamente
    try { crearTablas($pdo); } catch (PDOException $e) {}
}

// ── LOGOUT ───────────────────────────────────────────────────────────────────
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER['PHP_SELF'], '?'));
    exit;
}

if (isset($_GET['iniciar'])) {
    setcookie('sistema_iniciado', '1', time() + 86400 * 30, '/');
    header('Location: ' . strtok($_SERVER['PHP_SELF'], '?'));
    exit;
}

// ── AJAX: GUARDAR LEAD ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'guardar_lead') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode(['ok' => false, 'msg' => 'Sesión expirada, recarga la página']);
        exit;
    }
    $numero = trim($_POST['numero'] ?? '');
    $uid    = (int)$_SESSION['usuario_id'];
    if (empty($numero)) {
        echo json_encode(['ok' => false, 'msg' => 'Número inválido']);
        exit;
    }
    $campos = [
        'nombre_lead', 'celular', 'grado_interes', 'referido', 'tipo_publicidad', 'observacion',
        'fecha_primera_llamada', 'comentario_primera_llamada',
        'fecha_rellamada1', 'comentario_rellamada1',
        'fecha_rellamada2', 'comentario_rellamada2',
        'fecha_rellamada3', 'comentario_rellamada3'
    ];
    $vals = [];
    foreach ($campos as $c) {
        $vals[$c] = (isset($_POST[$c]) && $_POST[$c] !== '') ? $_POST[$c] : null;
    }
    // Fechas vacías = NULL
    foreach (['fecha_primera_llamada','fecha_rellamada1','fecha_rellamada2','fecha_rellamada3'] as $f) {
        if (empty($vals[$f])) $vals[$f] = null;
    }
    try {
        $stmt = $pdo->prepare("SELECT id FROM leads WHERE numero = ?");
        $stmt->execute([$numero]);
        $existing = $stmt->fetch();

        if ($existing) {
            // UPDATE
            $setParts = [];
            foreach (array_keys($vals) as $k) $setParts[] = "$k = ?";
            $sql = "UPDATE leads SET " . implode(', ', $setParts) . " WHERE numero = ?";
            $stmt = $pdo->prepare($sql);
            $params = array_values($vals);
            $params[] = $numero;
            $stmt->execute($params);
        } else {
            // INSERT
            $colNames = 'numero, usuario_id, ' . implode(', ', array_keys($vals));
            $placeholders = '?, ?, ' . implode(', ', array_fill(0, count($vals), '?'));
            $sql = "INSERT INTO leads ($colNames) VALUES ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $params = [$numero, $uid];
            foreach ($vals as $v) $params[] = $v;
            $stmt->execute($params);
        }
        echo json_encode(['ok' => true, 'msg' => 'Lead guardado correctamente ✓']);
    } catch (PDOException $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error DB: ' . $e->getMessage()]);
    }
    exit;
}
if (isset($_GET['get_new_count']) && isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    $uid2 = (int)$_SESSION['usuario_id'];
    $count = 0;
    try {
        $stmt2 = $pdo->prepare("SELECT COUNT(*) as c FROM numeros_asignados WHERE usuario_id = ?");
        $stmt2->execute([$uid2]);
        $mis2 = $pdo->query("SELECT numero FROM numeros_asignados WHERE usuario_id = $uid2")->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($mis2)) {
            $phs2 = implode(',', array_fill(0, count($mis2), '?'));
            $stmt2 = $pdo->prepare("SELECT COUNT(*) as c FROM mensajes_whatsapp 
                WHERE numero IN ($phs2) AND tipo = 'chat' 
                AND DATE(CONVERT_TZ(fecha_recibido, '+00:00', '-05:00')) = CURDATE()");
            $stmt2->execute($mis2);
            $r2 = $stmt2->fetch();
            $count = (int)$r2['c'];
        }
    } catch (PDOException $e) {}
    echo json_encode(['count' => $count]);
    exit;
}
// ── AJAX: GET LEAD ───────────────────────────────────────────────────────────
if (isset($_GET['get_lead']) && isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("SELECT * FROM leads WHERE numero = ?");
        $stmt->execute([trim($_GET['get_lead'])]);
        $lead = $stmt->fetch();
        echo json_encode($lead ? $lead : new stdClass());
    } catch (PDOException $e) {
        echo json_encode(new stdClass());
    }
    exit;
}

function asignarNumeroAUsuario($pdo, $numero) {
    try {
        $stmt = $pdo->prepare("SELECT usuario_id FROM numeros_asignados WHERE numero = ?");
        $stmt->execute([$numero]);
        $a = $stmt->fetch();
        if ($a) return $a['usuario_id'];

        // Obtener usuarios activos (no admin, activo=1) ordenados por id
        $stmt = $pdo->query("SELECT id FROM usuarios_panel WHERE es_admin = 0 AND activo = 1 ORDER BY id");
        $usuarios = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (empty($usuarios)) return null;

        // Buscar quién fue el ÚLTIMO en recibir un número asignado
        $phs = implode(',', array_fill(0, count($usuarios), '?'));
        $stmt = $pdo->prepare("SELECT usuario_id FROM numeros_asignados WHERE usuario_id IN ($phs) ORDER BY id DESC LIMIT 1");
        $stmt->execute($usuarios);
        $ultimo = $stmt->fetch();

        if (!$ultimo) {
            // Nadie tiene números aún, empezar con el primero
            $sel = $usuarios[0];
        } else {
            // Encontrar el siguiente en la lista circular
            $idx = array_search($ultimo['usuario_id'], $usuarios);
            $sel = $usuarios[($idx + 1) % count($usuarios)];
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO numeros_asignados (numero, usuario_id) VALUES (?, ?)");
            $stmt->execute([$numero, $sel]);
        } catch (PDOException $e) { /* duplicate, ignore */ }

        return $sel;
    } catch (PDOException $e) { return null; }
}

function limpiarNumero($n) {
    return preg_replace('/[^0-9]/', '', $n);
}

function iconoTipo($t) {
    switch ($t) {
        case 'image':    return '<i class="fas fa-image"></i>';
        case 'video':    return '<i class="fas fa-video"></i>';
        case 'audio':    return '<i class="fas fa-microphone"></i>';
        case 'document': return '<i class="fas fa-file-alt"></i>';
        default:         return '';
    }
}

function clsAva($t) {
    switch ($t) {
        case 'image': return 'av-b';
        case 'video': return 'av-r';
        case 'audio': return 'av-o';
        default:      return 'av-g';
    }
}

function safeQ($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        return false;
    }
}

// ── FORM HANDLING ─────────────────────────────────────────────────────────────
$mensaje = ''; $error = '';

// Registro público
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registro'])) {
    $nu = trim($_POST['nuevo_usuario'] ?? '');
    $np = $_POST['nuevo_password'] ?? '';
    $nn = trim($_POST['nuevo_nombre'] ?? '');
    $cp = $_POST['confirmar_password'] ?? '';
    if ($nu && $np && $nn && $cp) {
        if ($np === $cp) {
            if (strlen($np) >= 6) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO usuarios_panel (usuario, password, nombre_completo, es_admin) VALUES (?, ?, ?, 0)");
                    $stmt->execute([$nu, password_hash($np, PASSWORD_DEFAULT), $nn]);
                    $mensaje = "Cuenta creada exitosamente. Ya puedes iniciar sesión.";
                } catch (PDOException $e) {
                    $error = strpos($e->getMessage(), 'Duplicate') !== false ? "El usuario '$nu' ya existe." : "Error: " . $e->getMessage();
                }
            } else { $error = "La contraseña debe tener al menos 6 caracteres."; }
        } else { $error = "Las contraseñas no coinciden."; }
    } else { $error = "Todos los campos son requeridos."; }
}

// Crear usuario (admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_usuario']) && !empty($_SESSION['es_admin'])) {
    $nu = trim($_POST['nuevo_usuario'] ?? '');
    $np = $_POST['nuevo_password'] ?? '';
    $nn = trim($_POST['nuevo_nombre'] ?? '');
    if ($nu && $np && $nn) {
        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios_panel (usuario, password, nombre_completo, es_admin) VALUES (?, ?, ?, 0)");
            $stmt->execute([$nu, password_hash($np, PASSWORD_DEFAULT), $nn]);
            $mensaje = "Usuario '$nu' creado exitosamente.";
        } catch (PDOException $e) {
            $error = strpos($e->getMessage(), 'Duplicate') !== false ? "El usuario ya existe." : $e->getMessage();
        }
    } else { $error = "Todos los campos son requeridos."; }
}

// Eliminar usuario
if (isset($_GET['eliminar_usuario']) && !empty($_SESSION['es_admin'])) {
    $stmt = $pdo->prepare("DELETE FROM usuarios_panel WHERE id = ? AND es_admin = 0");
    $stmt->execute([(int)$_GET['eliminar_usuario']]);
    header('Location: ?vista=admin'); exit;
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $uname = trim($_POST['usuario'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = $pdo->prepare("SELECT * FROM usuarios_panel WHERE usuario = ?");
    $stmt->execute([$uname]);
    $user = $stmt->fetch();
    if ($user && password_verify($pass, $user['password'])) {
    $_SESSION['usuario_id']      = $user['id'];
    $_SESSION['usuario']         = $user['usuario'];
    $_SESSION['nombre_completo'] = $user['nombre_completo'];
    $_SESSION['es_admin']        = (int)$user['es_admin'];
    if ((int)$user['es_admin'] === 1) {
        header('Location: admin_panel.php');
    } else {
        header('Location: ' . strtok($_SERVER['PHP_SELF'], '?'));
    }
    exit;
    } else { $error = 'Usuario o contraseña incorrectos.'; }
}

// Recargar sesión si falta nombre
if (isset($_SESSION['usuario_id']) && !isset($_SESSION['nombre_completo'])) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios_panel WHERE id = ?");
    $stmt->execute([$_SESSION['usuario_id']]);
    $u = $stmt->fetch();
    if ($u) {
        $_SESSION['usuario']         = $u['usuario'];
        $_SESSION['nombre_completo'] = $u['nombre_completo'];
        $_SESSION['es_admin']        = (int)$u['es_admin'];
    } else {
        session_destroy();
        header('Location: ' . strtok($_SERVER['PHP_SELF'], '?'));
        exit;
    }
}

// ── DATA LOADING ──────────────────────────────────────────────────────────────
// (Solo si hay sesión)
if (isset($_SESSION['usuario_id'])) {
    $uid   = (int)$_SESSION['usuario_id'];
    $ase   = $_SESSION['nombre_completo'] ?? 'Asesor';
    $adm   = !empty($_SESSION['es_admin']);
    $vista = $_GET['vista'] ?? 'mensajes';
    $tf    = $_GET['tipo'] ?? 'todos';
    $bus   = trim($_GET['buscar'] ?? '');
    $numa  = isset($_GET['numero']) ? trim($_GET['numero']) : null;

    // Verificar que mensajes_whatsapp existe
    $tabla_existe = false;
    try {
        $r = $pdo->query("SHOW TABLES LIKE 'mensajes_whatsapp'");
        $tabla_existe = ($r->rowCount() > 0);
    } catch (PDOException $e) {}

    // Asignar números
    $mis = [];
    if ($tabla_existe) {
$stmt = safeQ($pdo, "SELECT DISTINCT numero FROM mensajes_whatsapp WHERE tipo NOT IN ('e2e_notification','notification_template') AND (chat IS NULL OR chat NOT LIKE '%status@broadcast%')");
     if ($stmt) {
            $tnums = $stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tnums as $n) asignarNumeroAUsuario($pdo, $n);
        }
        $stmt = safeQ($pdo, "SELECT numero FROM numeros_asignados WHERE usuario_id = ?", [$uid]);
        if ($stmt) $mis = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Stats
    $st = ['tm' => 0, 'tc' => 0, 'mh' => 0, 'tl' => 0];
    if (!empty($mis) && $tabla_existe) {
        $phs = implode(',', array_fill(0, count($mis), '?'));
        $stmt = safeQ($pdo,
            "SELECT COUNT(*) as tm, COUNT(DISTINCT numero) as tc,
SUM(CASE WHEN DATE(CONVERT_TZ(fecha_recibido, '+00:00', '-05:00'))=CURDATE() THEN 1 ELSE 0 END) as mh
             FROM mensajes_whatsapp WHERE numero IN ($phs) AND tipo = 'chat'",
            $mis
        );
        if ($stmt) {
            $r = $stmt->fetch();
            $st['tm'] = (int)$r['tm']; $st['tc'] = (int)$r['tc']; $st['mh'] = (int)$r['mh'];
        }
    }
    $stmt = safeQ($pdo, "SELECT COUNT(*) as c FROM leads WHERE usuario_id = ?", [$uid]);
    if ($stmt) { $r = $stmt->fetch(); $st['tl'] = (int)$r['c']; }

    // Contactos agrupados
    $conts = [];
    if (!empty($mis) && $tabla_existe) {
        $phs = implode(',', array_fill(0, count($mis), '?'));
$sql = "SELECT m.numero,
                    MAX(m.nombre) as nombre,
                    COUNT(*) as tot,
MAX(CONVERT_TZ(m.fecha_recibido, '+00:00', '-05:00')) as ult,
                   (SELECT x.contenido FROM mensajes_whatsapp x WHERE x.numero=m.numero AND x.tipo NOT IN ('e2e_notification','notification_template') AND (x.chat IS NULL OR x.chat NOT LIKE '%status@broadcast%') ORDER BY x.fecha_recibido DESC LIMIT 1) as uc,
                   (SELECT x.tipo FROM mensajes_whatsapp x WHERE x.numero=m.numero AND x.tipo NOT IN ('e2e_notification','notification_template') AND (x.chat IS NULL OR x.chat NOT LIKE '%status@broadcast%') ORDER BY x.fecha_recibido DESC LIMIT 1) as ut
                FROM mensajes_whatsapp m
                WHERE m.numero IN ($phs)
                AND m.tipo NOT IN ('e2e_notification','notification_template')
                AND (m.chat IS NULL OR m.chat NOT LIKE '%status@broadcast%')";
        $p2 = $mis;
        if ($tf !== 'todos' && $tf !== 'chat') { $sql .= " AND m.tipo = ?"; $p2[] = $tf; }
        if ($bus !== '') {
            $sql .= " AND (m.contenido LIKE ? OR m.numero LIKE ? OR m.nombre LIKE ?)";
            $p2[] = "%$bus%"; $p2[] = "%$bus%"; $p2[] = "%$bus%";
        }
        $sql .= " GROUP BY m.numero ORDER BY ult DESC";
        $stmt = safeQ($pdo, $sql, $p2);
        if ($stmt) $conts = $stmt->fetchAll();
    }

    // Mensajes activos del contacto seleccionado
    $msgs = []; $cact = null;
    if ($numa !== null && in_array($numa, $mis) && $tabla_existe) {
$stmt = safeQ($pdo, "SELECT *, CONVERT_TZ(fecha_recibido, '+00:00', '-05:00') as fecha_recibido FROM mensajes_whatsapp WHERE numero = ? ORDER BY fecha_recibido ASC LIMIT 300", [$numa]);        if ($stmt) $msgs = $stmt->fetchAll();
        $stmt = safeQ($pdo, "SELECT nombre, numero FROM mensajes_whatsapp WHERE numero = ? LIMIT 1", [$numa]);
        if ($stmt) $cact = $stmt->fetch();
    }

    // Resumen leads
    $leds = [];
    $lfi = $_GET['lfi'] ?? ''; $lfp = $_GET['lfp'] ?? '';
    $lfb = trim($_GET['lfb'] ?? ''); $lfd = $_GET['lfd'] ?? ''; $lfh = $_GET['lfh'] ?? '';
    // ── EXPORTAR LEADS AJAX ───────────────────────────────────────────────────────
if (isset($_GET['export_leads']) && isset($_SESSION['usuario_id'])) {
    header('Content-Type: application/json');
    $uid_e = (int)$_SESSION['usuario_id'];
    $adm_e = !empty($_SESSION['es_admin']);
    $lfi_e = $_GET['lfi'] ?? '';
    $lfp_e = $_GET['lfp'] ?? '';
    $lfb_e = trim($_GET['lfb'] ?? '');
    $lfd_e = $_GET['lfd'] ?? '';
    $lfh_e = $_GET['lfh'] ?? '';

    $ls_e = "SELECT l.nombre_lead, l.celular, l.grado_interes, l.tipo_publicidad,
                    l.referido, l.observacion,
                    l.fecha_primera_llamada, l.comentario_primera_llamada,
                    l.fecha_rellamada1, l.comentario_rellamada1,
                    l.fecha_rellamada2, l.comentario_rellamada2,
                    l.fecha_rellamada3, l.comentario_rellamada3,
                    l.numero, u.nombre_completo as asesor,
                    l.fecha_actualizado
             FROM leads l
             JOIN usuarios_panel u ON l.usuario_id = u.id
             WHERE 1=1";
    $lp_e = [];
    if (!$adm_e) { $ls_e .= " AND l.usuario_id = ?"; $lp_e[] = $uid_e; }
    if ($lfi_e)  { $ls_e .= " AND l.grado_interes = ?"; $lp_e[] = $lfi_e; }
    if ($lfp_e)  { $ls_e .= " AND l.tipo_publicidad = ?"; $lp_e[] = $lfp_e; }
    if ($lfb_e)  { $ls_e .= " AND (l.nombre_lead LIKE ? OR l.celular LIKE ? OR l.numero LIKE ?)"; $lp_e[] = "%$lfb_e%"; $lp_e[] = "%$lfb_e%"; $lp_e[] = "%$lfb_e%"; }
    if ($lfd_e)  { $ls_e .= " AND DATE(l.fecha_creado) >= ?"; $lp_e[] = $lfd_e; }
    if ($lfh_e)  { $ls_e .= " AND DATE(l.fecha_creado) <= ?"; $lp_e[] = $lfh_e; }
    $ls_e .= " ORDER BY l.fecha_actualizado DESC";

    $stmt_e = safeQ($pdo, $ls_e, $lp_e);
    $leds_e = $stmt_e ? $stmt_e->fetchAll() : [];
    echo json_encode(['ok' => true, 'data' => $leds_e]);
    exit;
}
    if ($vista === 'resumen') {
        $ls = "SELECT l.*, u.nombre_completo as asesor
               FROM leads l
               JOIN usuarios_panel u ON l.usuario_id = u.id
               WHERE 1=1";
        $lp = [];
        if (!$adm) { $ls .= " AND l.usuario_id = ?"; $lp[] = $uid; }
        if ($lfi)  { $ls .= " AND l.grado_interes = ?"; $lp[] = $lfi; }
        if ($lfp)  { $ls .= " AND l.tipo_publicidad = ?"; $lp[] = $lfp; }
        if ($lfb)  { $ls .= " AND (l.nombre_lead LIKE ? OR l.celular LIKE ? OR l.numero LIKE ?)"; $lp[] = "%$lfb%"; $lp[] = "%$lfb%"; $lp[] = "%$lfb%"; }
        if ($lfd)  { $ls .= " AND DATE(l.fecha_creado) >= ?"; $lp[] = $lfd; }
        if ($lfh)  { $ls .= " AND DATE(l.fecha_creado) <= ?"; $lp[] = $lfh; }
        $ls .= " ORDER BY l.fecha_actualizado DESC";
        $stmt = safeQ($pdo, $ls, $lp);
        if ($stmt) $leds = $stmt->fetchAll();
    }

    // Admin data
    $ad = [];
    if ($vista === 'admin' && $adm) {
        $stmt = safeQ($pdo, "SELECT u.*, (SELECT COUNT(*) FROM numeros_asignados WHERE usuario_id=u.id) as nums FROM usuarios_panel u ORDER BY u.id");
        if ($stmt) $ad['u'] = $stmt->fetchAll();
        $ad['tm'] = 0; $ad['tn'] = 0; $ad['tu'] = 0; $ad['tl'] = 0;
        if ($tabla_existe) { $stmt = safeQ($pdo,"SELECT COUNT(*) as c FROM mensajes_whatsapp"); if($stmt){$r=$stmt->fetch();$ad['tm']=(int)$r['c'];} }
        $stmt = safeQ($pdo,"SELECT COUNT(*) as c FROM numeros_asignados"); if($stmt){$r=$stmt->fetch();$ad['tn']=(int)$r['c'];}
        $stmt = safeQ($pdo,"SELECT COUNT(*) as c FROM usuarios_panel WHERE es_admin=0"); if($stmt){$r=$stmt->fetch();$ad['tu']=(int)$r['c'];}
        $stmt = safeQ($pdo,"SELECT COUNT(*) as c FROM leads"); if($stmt){$r=$stmt->fetch();$ad['tl']=(int)$r['c'];}
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>WhatsApp CRM – Leon Grup</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- SONIDO DE NOTIFICACIÓN -->
<audio id="notif-sound" preload="auto">
  <source src="https://assets.mixkit.co/active_storage/sfx/1862/1862-preview.mp3" type="audio/mpeg">
</audio>
<style>
:root{
  --wa:#25D366;--wa-d:#128C7E;
  --acc:#00c6ff;--acc2:#0072ff;
  --pur:#7c3aed;--pur2:#4f46e5;
  --dan:#ef4444;--wrn:#f59e0b;
  --dk:#0f172a;--mid:#334155;--mut:#64748b;
  --bdr:#e2e8f0;--lt:#f1f5f9;--wh:#fff;
  --sw:220px;
}
*{margin:0;padding:0;box-sizing:border-box}
html,body{height:100%;overflow:hidden}
body{font-family:'Sora',sans-serif;background:var(--lt);color:var(--dk);font-size:14px}
::-webkit-scrollbar{width:4px;height:4px}
::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:4px}
::-webkit-scrollbar-track{background:transparent}

/* AUTH */
.auth-pg{height:100vh;overflow:auto;display:flex;align-items:center;justify-content:center;padding:16px;background:linear-gradient(135deg,#128C7E,#075E54)}
.auth-bx{background:#fff;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.25);width:100%;max-width:410px;overflow:hidden;animation:up .4s ease}
@keyframes up{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.a-top{background:linear-gradient(135deg,var(--wa),var(--wa-d));padding:30px;text-align:center;color:#fff}
.a-top h1{font-size:22px;font-weight:800;margin-bottom:4px}
.a-top p{font-size:12px;opacity:.9}
.a-body{padding:26px}
.tabs{display:flex;background:var(--lt);border-radius:10px;padding:3px;gap:3px;margin-bottom:20px}
.tab{flex:1;padding:9px;border:none;background:transparent;border-radius:8px;font-family:inherit;font-size:12px;font-weight:700;color:var(--mut);cursor:pointer;transition:.2s}
.tab.on{background:#fff;color:var(--acc2);box-shadow:0 2px 6px rgba(0,0,0,.08)}
.aform{display:none}.aform.on{display:block}
.fg{margin-bottom:14px}
.fg label{display:block;font-size:11px;font-weight:700;color:var(--mid);text-transform:uppercase;letter-spacing:.4px;margin-bottom:5px}
.fi{width:100%;padding:10px 13px;border:2px solid var(--bdr);border-radius:9px;font-family:inherit;font-size:14px;transition:.2s;color:var(--dk)}
.fi:focus{outline:none;border-color:var(--wa);box-shadow:0 0 0 3px rgba(37,211,102,.12)}
.btn-auth{width:100%;padding:12px;border:none;border-radius:9px;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;background:linear-gradient(135deg,var(--wa),var(--wa-d));color:#fff;transition:.2s}
.btn-auth:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(37,211,102,.3)}
.al{padding:11px 14px;border-radius:8px;font-size:13px;display:flex;align-items:center;gap:8px;margin-bottom:14px}
.al-ok{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7}
.al-er{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}

/* APP SHELL */
.app{display:flex;height:100vh;overflow:hidden}

/* SIDEBAR */
.sidebar{width:var(--sw);flex-shrink:0;background:var(--dk);display:flex;flex-direction:column;overflow:hidden;z-index:50}
.sb-hd{padding:14px 12px;border-bottom:1px solid rgba(255,255,255,.07);flex-shrink:0}
.logo{display:flex;align-items:center;gap:9px;color:#fff;font-size:15px;font-weight:800;white-space:nowrap;overflow:hidden}
.logo-ico{width:33px;height:33px;background:var(--wa);border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:15px;color:#fff;flex-shrink:0}
.sb-nav{flex:1;padding:8px 7px;overflow-y:auto;display:flex;flex-direction:column;gap:1px}
.nl{font-size:10px;font-weight:700;color:rgba(255,255,255,.25);text-transform:uppercase;letter-spacing:.7px;padding:9px 9px 3px;white-space:nowrap;overflow:hidden}
.ni{display:flex;align-items:center;gap:9px;padding:10px 11px;border-radius:9px;color:rgba(255,255,255,.55);text-decoration:none;font-size:13px;font-weight:500;transition:.15s;border:none;background:transparent;font-family:inherit;width:100%;cursor:pointer;white-space:nowrap;overflow:hidden}
.ni:hover{background:rgba(255,255,255,.07);color:#fff}
.ni.on{background:rgba(0,198,255,.14);color:var(--acc)}
.ni i{width:16px;font-size:15px;flex-shrink:0}
.nbadge{margin-left:auto;background:var(--wa);color:#fff;border-radius:20px;padding:1px 7px;font-size:10px;font-weight:700;flex-shrink:0}
.sb-ft{padding:10px;border-top:1px solid rgba(255,255,255,.07);flex-shrink:0}
.ucard{display:flex;align-items:center;gap:9px;padding:9px;background:rgba(255,255,255,.05);border-radius:10px;overflow:hidden}
.uava{width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,var(--acc),var(--acc2));display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0}
.uname{font-size:12px;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.urole{font-size:10px;color:rgba(255,255,255,.35)}
.btn-lo{background:transparent;border:none;color:rgba(239,68,68,.7);cursor:pointer;padding:5px;border-radius:6px;transition:.2s;flex-shrink:0;margin-left:auto}
.btn-lo:hover{color:var(--dan);background:rgba(239,68,68,.1)}

/* MAIN */
.main{flex:1;display:flex;flex-direction:column;overflow:hidden;min-width:0}
.mhd{height:52px;background:#fff;border-bottom:1px solid var(--bdr);display:flex;align-items:center;padding:0 16px;gap:12px;flex-shrink:0;box-shadow:0 1px 3px rgba(0,0,0,.04)}
.mt{font-size:16px;font-weight:800;color:var(--dk)}
.ms{font-size:11px;color:var(--mut)}

/* PAGES */
.page{flex:1;overflow:hidden;display:none;flex-direction:column;min-height:0}
.page.on{display:flex}

/* STATS */
.stats{display:flex;gap:10px;padding:12px 14px;flex-shrink:0;overflow-x:auto}
.sc{background:#fff;border-radius:12px;padding:12px 16px;min-width:130px;flex:1;display:flex;align-items:center;gap:11px;box-shadow:0 1px 3px rgba(0,0,0,.05);transition:.2s}
.sc:hover{transform:translateY(-2px);box-shadow:0 5px 14px rgba(0,0,0,.08)}
.sico{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.sg{background:rgba(37,211,102,.12);color:var(--wa-d)}
.sb2{background:rgba(0,198,255,.12);color:var(--acc2)}
.so{background:rgba(245,158,11,.12);color:var(--wrn)}
.sr{background:rgba(124,58,237,.12);color:var(--pur)}
.sv{font-size:22px;font-weight:800;color:var(--dk);line-height:1}
.sl{font-size:11px;color:var(--mut);margin-top:2px;font-weight:500}

/* CHAT LAYOUT */
.chat-lay{flex:1;display:flex;overflow:hidden;padding:0 12px 12px;gap:10px;min-height:0}

/* Contact panel */
.cpan{width:290px;flex-shrink:0;background:#fff;border-radius:13px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.06)}
.cph{padding:11px 13px;border-bottom:1px solid var(--bdr);flex-shrink:0}
.cpt{font-size:13px;font-weight:800;color:var(--dk);margin-bottom:8px}
.swrap{position:relative}
.swrap input{width:100%;padding:8px 11px 8px 32px;border:none;background:var(--lt);border-radius:8px;font-family:inherit;font-size:13px;color:var(--dk)}
.swrap input:focus{outline:none;background:#e2e8f0}
.swrap i{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--mut);font-size:12px}
.ftabs{display:flex;gap:3px;padding:6px 13px;border-bottom:1px solid var(--bdr);overflow-x:auto;flex-shrink:0}
.ftab{padding:5px 9px;border:none;background:transparent;border-radius:20px;font-family:inherit;font-size:11px;font-weight:600;color:var(--mut);cursor:pointer;white-space:nowrap;transition:.15s}
.ftab:hover{background:rgba(0,0,0,.05);color:var(--dk)}
.ftab.on{background:var(--wa);color:#fff}
.clist{flex:1;overflow-y:auto}
.ci{display:flex;align-items:center;gap:10px;padding:10px 13px;cursor:pointer;transition:.12s;border-bottom:1px solid rgba(0,0,0,.04)}
.ci:hover{background:var(--lt)}
.ci.on{background:#e8faf0}
.cava{width:42px;height:42px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:15px;flex-shrink:0;position:relative}
.av-g{background:linear-gradient(135deg,#25D366,#128C7E)}
.av-b{background:linear-gradient(135deg,#3b82f6,#1d4ed8)}
.av-r{background:linear-gradient(135deg,#ef4444,#b91c1c)}
.av-o{background:linear-gradient(135deg,#f59e0b,#d97706)}
.ubdg{position:absolute;top:-2px;right:-2px;min-width:16px;height:16px;background:var(--wa);border-radius:9px;font-size:9px;font-weight:700;color:#fff;display:flex;align-items:center;justify-content:center;padding:0 3px;border:2px solid #fff}
.cinf{flex:1;min-width:0}
.cnam{font-weight:700;font-size:13px;color:var(--dk);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cnum{font-size:10px;color:var(--mut);margin:1px 0}
.cprev{font-size:11px;color:var(--mut);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cmeta{text-align:right;flex-shrink:0}
.ctime{font-size:10px;color:var(--mut)}

/* Chat panel */
.chatpan{flex:1;background:#fff;border-radius:13px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.06);min-width:0}
.chat-hd{padding:10px 13px;background:#fff;border-bottom:1px solid var(--bdr);display:flex;align-items:center;gap:9px;flex-shrink:0;flex-wrap:wrap;gap:8px}
.cha{width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;flex-shrink:0}
.chn{font-weight:800;font-size:14px;color:var(--dk);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.chs{font-size:11px;color:var(--mut)}
.chat-acts{display:flex;gap:6px;margin-left:auto;flex-wrap:wrap}
.ba{display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;border:none;font-family:inherit;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;transition:.2s;white-space:nowrap;line-height:1}
.ba-wa{background:var(--wa);color:#fff}
.ba-wa:hover{background:#1fba59;transform:translateY(-1px);box-shadow:0 4px 10px rgba(37,211,102,.3)}
.ba-call{background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff}
.ba-call:hover{transform:translateY(-1px);box-shadow:0 4px 10px rgba(0,198,255,.3)}
.ba-lead{background:linear-gradient(135deg,var(--pur),var(--pur2));color:#fff}
.ba-lead:hover{transform:translateY(-1px);box-shadow:0 4px 10px rgba(124,58,237,.3)}

.msgs{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:5px;background:#f5f7fa}
.ddiv{text-align:center;margin:5px 0}
.ddiv span{background:rgba(0,0,0,.06);color:var(--mut);padding:3px 10px;border-radius:7px;font-size:10px;font-weight:600}
.mrow{display:flex;justify-content:flex-start}
.mbub{background:#fff;padding:8px 12px;border-radius:2px 12px 12px 12px;max-width:70%;box-shadow:0 1px 2px rgba(0,0,0,.07)}
.mbd{display:inline-flex;align-items:center;gap:4px;font-size:10px;font-weight:700;color:var(--wa-d);background:rgba(18,140,126,.08);padding:2px 6px;border-radius:5px;margin-bottom:4px}
.mtx{font-size:13px;color:var(--dk);line-height:1.5;word-break:break-word}
.mmedia{display:flex;align-items:center;gap:6px;color:var(--mut);font-style:italic;font-size:12px}
.mtime{font-size:10px;color:var(--mut);margin-top:3px;text-align:right}
.chatft{padding:8px 13px;background:#fff;border-top:1px solid var(--bdr);display:flex;gap:6px;align-items:center;flex-shrink:0;flex-wrap:wrap}
.ftlbl{font-size:11px;color:var(--mut);font-weight:600}

.no-sel{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--mut);background:#f5f7fa;border-radius:13px}
.no-sel i{font-size:48px;color:var(--wa);opacity:.2;margin-bottom:12px}
.no-sel h3{font-size:16px;font-weight:700;color:var(--mid);margin-bottom:5px}
.no-sel p{font-size:12px;max-width:240px;text-align:center;color:var(--mut)}

/* RESUMEN */
.res-pg{flex:1;overflow-y:auto;padding:12px 14px}
.res-fi{display:flex;flex-wrap:wrap;gap:7px;margin-bottom:12px;background:#fff;padding:11px 13px;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);align-items:center}
.res-fi select,.res-fi input[type=text],.res-fi input[type=date]{padding:7px 11px;border:2px solid var(--bdr);border-radius:8px;font-family:inherit;font-size:12px;background:#fff;color:var(--dk);min-width:110px}
.res-fi select:focus,.res-fi input:focus{outline:none;border-color:var(--acc)}
.btn-fi{padding:7px 14px;border:none;border-radius:8px;background:linear-gradient(135deg,var(--acc),var(--acc2));color:#fff;font-family:inherit;font-size:12px;font-weight:700;cursor:pointer}
.btn-cl{padding:7px 11px;border:2px solid var(--bdr);border-radius:8px;background:#fff;font-family:inherit;font-size:12px;font-weight:600;color:var(--mut);cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.tw{background:#fff;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);overflow:hidden}
.twh{padding:11px 15px;border-bottom:1px solid var(--bdr);display:flex;align-items:center;justify-content:space-between}
.twh h3{font-size:13px;font-weight:800;color:var(--dk)}
.twcnt{font-size:11px;color:var(--mut)}
table.lt{width:100%;border-collapse:collapse}
table.lt thead{background:var(--lt)}
table.lt th{padding:8px 11px;text-align:left;font-size:10px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.4px;white-space:nowrap}
table.lt td{padding:8px 11px;border-bottom:1px solid var(--bdr);font-size:12px;vertical-align:middle}
table.lt tr:last-child td{border-bottom:none}
table.lt tr:hover td{background:var(--lt)}
.ib{padding:3px 8px;border-radius:5px;font-size:10px;font-weight:700}
.ib-mi{background:rgba(37,211,102,.12);color:var(--wa-d)}
.ib-i{background:rgba(0,198,255,.12);color:var(--acc2)}
.ib-d{background:rgba(239,68,68,.1);color:var(--dan)}
.lt-empty{text-align:center;padding:36px;color:var(--mut)}
.lt-empty i{font-size:34px;margin-bottom:10px;opacity:.25;display:block}
.dot{display:inline-flex;width:17px;height:17px;background:var(--wa);border-radius:50%;color:#fff;font-size:9px;font-weight:700;align-items:center;justify-content:center;margin:1px}

/* ADMIN */
.adm-pg{flex:1;overflow-y:auto;padding:12px 14px}
.adm-stats{display:flex;gap:10px;margin-bottom:12px;flex-wrap:wrap}
.admc{background:#fff;border-radius:12px;padding:14px;box-shadow:0 1px 3px rgba(0,0,0,.05);flex:1;min-width:130px}
.admc h4{font-size:10px;font-weight:600;color:var(--mut);text-transform:uppercase;margin-bottom:5px}
.admc .n{font-size:24px;font-weight:800;color:var(--dk)}
.adm-fc{background:#fff;border-radius:12px;padding:14px;box-shadow:0 1px 3px rgba(0,0,0,.05);margin-bottom:12px}
.adm-fc h3{font-size:13px;font-weight:800;margin-bottom:11px}
.fg-rw{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:11px}
.adm-tc{background:#fff;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);overflow:hidden}
.adm-tc h3{font-size:13px;font-weight:800;padding:11px 15px;border-bottom:1px solid var(--bdr)}
table.at{width:100%;border-collapse:collapse}
table.at th{padding:8px 11px;text-align:left;font-size:10px;font-weight:700;color:var(--mut);text-transform:uppercase;background:var(--lt)}
table.at td{padding:8px 11px;border-bottom:1px solid var(--bdr);font-size:12px}
table.at tr:hover td{background:var(--lt)}
.ub2{padding:3px 8px;border-radius:5px;font-size:10px;font-weight:700}
.ub2-a{background:rgba(245,158,11,.1);color:var(--wrn)}
.ub2-u{background:rgba(0,198,255,.1);color:var(--acc2)}
.btn-del{padding:5px 9px;border:none;border-radius:6px;background:var(--dan);color:#fff;font-size:11px;cursor:pointer;font-family:inherit;font-weight:700}
.btn-cr{padding:8px 16px;border:none;border-radius:8px;background:linear-gradient(135deg,var(--wa),var(--wa-d));color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer}

/* MODAL */
.mbk{position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(4px);z-index:1000;display:none;align-items:center;justify-content:center;padding:12px}
.mbk.show{display:flex}
.mbox{background:#fff;border-radius:17px;width:100%;max-width:560px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 30px 80px rgba(0,0,0,.25);animation:mi .28s ease}
@keyframes mi{from{opacity:0;transform:scale(.96) translateY(-8px)}to{opacity:1;transform:scale(1) translateY(0)}}
.mhd2{padding:14px 18px;border-bottom:1px solid var(--bdr);display:flex;align-items:center;gap:10px;flex-shrink:0}
.mhd2 h2{font-size:15px;font-weight:800;color:var(--dk);flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mc2{background:transparent;border:none;font-size:17px;color:var(--mut);cursor:pointer;padding:4px;border-radius:6px;transition:.2s;flex-shrink:0}
.mc2:hover{background:var(--lt);color:var(--dan)}
.mbd3{padding:14px 18px;overflow-y:auto;flex:1}
.mft2{padding:11px 18px;border-top:1px solid var(--bdr);display:flex;gap:8px;justify-content:flex-end;flex-shrink:0;background:#fff}
.mg3{margin-bottom:11px}
.mg3 label{display:block;font-size:10px;font-weight:700;color:var(--mid);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px}
.mi3{width:100%;padding:9px 11px;border:2px solid var(--bdr);border-radius:8px;font-family:inherit;font-size:13px;transition:.2s;color:var(--dk);background:#fff}
.mi3:focus{outline:none;border-color:var(--pur);box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.mi3-ta{resize:vertical;min-height:62px}
.frow{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.sdiv{font-size:10px;font-weight:800;color:var(--acc2);text-transform:uppercase;letter-spacing:.5px;margin:13px 0 9px;display:flex;align-items:center;gap:7px}
.sdiv::after{content:'';flex:1;height:1px;background:var(--bdr)}
.fcb{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:9px;padding:11px;margin-bottom:9px}
.fcb .ct{font-size:10px;font-weight:700;color:var(--wa-d);text-transform:uppercase;letter-spacing:.4px;margin-bottom:6px;display:flex;align-items:center;gap:5px}
.fcb .mi3{margin-bottom:5px}
.cgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:7px}
.cc{background:var(--lt);border-radius:9px;padding:9px}
.cc .ct{font-size:10px;font-weight:700;color:var(--mut);text-transform:uppercase;letter-spacing:.4px;margin-bottom:5px;display:flex;align-items:center;gap:4px}
.cc .mi3{margin-bottom:5px;font-size:12px;padding:7px 10px}
.btn-can{padding:8px 16px;border:2px solid var(--bdr);border-radius:8px;background:#fff;font-family:inherit;font-size:13px;font-weight:700;color:var(--mut);cursor:pointer;transition:.2s}
.btn-can:hover{border-color:var(--dan);color:var(--dan)}
.btn-sav{padding:8px 20px;border:none;border-radius:8px;background:linear-gradient(135deg,var(--pur),var(--pur2));color:#fff;font-family:inherit;font-size:13px;font-weight:700;cursor:pointer;transition:.2s}
.btn-sav:hover{transform:translateY(-1px);box-shadow:0 5px 14px rgba(124,58,237,.35)}
.btn-sav:disabled{opacity:.6;cursor:not-allowed;transform:none}

/* Toast */
.toast{position:fixed;bottom:18px;right:18px;background:var(--dk);color:#fff;padding:10px 16px;border-radius:9px;font-size:13px;font-weight:600;z-index:2000;transform:translateY(60px);opacity:0;transition:.3s;pointer-events:none;display:flex;align-items:center;gap:6px;max-width:300px}
.toast.show{transform:translateY(0);opacity:1}
.tok{border-left:4px solid var(--wa)}
.terr{border-left:4px solid var(--dan)}
#btn-notif.activo { color: var(--wa) !important; }
#btn-notif.activo i { color: var(--wa); }
#btn-notif.bloqueado { color: var(--dan) !important; opacity: 0.6; cursor: not-allowed; }
@keyframes bell-ring {
  0%,100%{ transform: rotate(0); }
  20%    { transform: rotate(-20deg); }
  40%    { transform: rotate(20deg); }
  60%    { transform: rotate(-10deg); }
  80%    { transform: rotate(10deg); }
}
.bell-ring { animation: bell-ring 0.6s ease; }
/* RESPONSIVE */
@media(max-width:980px){
  :root{--sw:50px}
  .logo span,.nl,.ni span,.nbadge,.uname,.urole{display:none}
  .logo{justify-content:center}
  .ni{justify-content:center;padding:11px 0}
  .ucard{justify-content:center;padding:7px}
  .btn-lo{margin-left:0}
  .cpan{width:260px}
}
@media(max-width:700px){
  .chat-lay{padding:0 8px 8px;gap:8px}
  .cpan{width:220px}
  .ba{padding:6px 9px;font-size:11px}
  .cgrid{grid-template-columns:1fr}
  .frow{grid-template-columns:1fr}
  .stats{padding:8px 10px;gap:8px}
  .sc{min-width:110px}
}
@media(max-width:580px){
  .cpan{display:none}
  .stats{flex-wrap:wrap}
  .sc{min-width:calc(50% - 5px);flex:none}
}

/* ═══════════════════════════════════════
   RESPONSIVE MÓVIL COMPLETO
═══════════════════════════════════════ */
@media(max-width:480px){

  /* Shell */
  html,body{height:100%;overflow:hidden}
  .app{flex-direction:column;height:100vh}

  /* SIDEBAR → barra inferior fija */
  .sidebar{
    width:100%;height:60px;
    flex-direction:row;
    order:2;
    border-top:1px solid rgba(255,255,255,.1);
    border-right:none;
  }
  .sb-hd,.sb-ft,.nl{display:none}
  .sb-nav{
    flex-direction:row;
    padding:0;
    gap:0;
    align-items:stretch;
    overflow-x:auto;
    width:100%;
    justify-content:space-around;
  }
  .ni{
    flex-direction:column;
    padding:8px 4px 6px;
    font-size:9px;
    gap:3px;
    border-radius:0;
    min-width:70px;
    flex:1;
    align-items:center;
    justify-content:center;
    height:60px;
  }
  .ni i{font-size:20px;width:auto}
  .ni span{display:block!important;font-size:9px;font-weight:600;text-align:center}
  .nbadge{
    position:absolute;
    top:6px;
    right:12px;
    margin-left:0;
    font-size:9px;
    padding:1px 5px;
  }
  .ni{position:relative}

  /* MAIN ocupa todo menos barra inferior */
  .main{
    flex:1;
    height:calc(100vh - 60px);
    overflow:hidden;
    order:1;
    display:flex;
    flex-direction:column;
  }

  /* Header main */
  .mhd{
    padding:0 12px;
    height:46px;
    flex-shrink:0;
  }
  .mt{font-size:14px}
  .ms{font-size:10px}

  /* Stats: 2 columnas compactas */
  .stats{
    padding:8px;
    gap:6px;
    flex-wrap:wrap;
    flex-shrink:0;
  }
  .sc{
    min-width:calc(50% - 3px);
    flex:none;
    padding:10px 12px;
    border-radius:10px;
    gap:8px;
  }
  .sico{width:32px;height:32px;font-size:14px}
  .sv{font-size:20px}
  .sl{font-size:10px}

  /* Chat layout: columna única */
  .chat-lay{
    flex:1;
    flex-direction:column;
    padding:0;
    gap:0;
    overflow:hidden;
    min-height:0;
  }

  /* Panel contactos: barra horizontal compacta */
  .cpan{
    display:flex!important;
    width:100%;
    height:auto;
    flex-direction:column;
    flex-shrink:0;
    border-radius:0;
    box-shadow:none;
    border-bottom:1px solid var(--bdr);
    max-height:210px;
  }
  .cph{padding:8px 12px 6px}
  .cpt{font-size:12px;margin-bottom:5px}
  .swrap input{padding:6px 10px 6px 28px;font-size:12px}
  .ftabs{padding:4px 10px;gap:4px}
  .ftab{padding:4px 8px;font-size:11px}

  /* Lista contactos: scroll horizontal con tarjetas */
  .clist{
    display:flex;
    flex-direction:row;
    overflow-x:auto;
    overflow-y:hidden;
    padding:6px 10px 8px;
    gap:8px;
  }
  .ci{
    flex-direction:column;
    align-items:center;
    min-width:72px;
    max-width:72px;
    padding:6px 4px;
    border-bottom:none;
    border-radius:10px;
    text-align:center;
    gap:3px;
  }
  .ci.on{background:#e8faf0;outline:2px solid var(--wa)}
  .cava{width:44px;height:44px;font-size:16px}
  .cnam{font-size:10px;font-weight:700;white-space:normal;line-height:1.2;max-height:28px;overflow:hidden}
  .cnum,.cprev,.cmeta{display:none}
  .ubdg{top:-3px;right:-3px;font-size:8px;min-width:15px;height:15px}

  /* Chat activo: ocupa el resto */
  .chatpan{
    flex:1;
    border-radius:0;
    box-shadow:none;
    min-height:0;
    overflow:hidden;
  }

  /* Header del chat activo */
  .chat-hd{
    padding:8px 10px;
    flex-wrap:nowrap;
    gap:6px;
    overflow-x:auto;
  }
  .cha{width:32px;height:32px;font-size:13px;flex-shrink:0}
  .chn{font-size:13px}
  .chs{font-size:10px}
  .chat-acts{
    flex-wrap:nowrap;
    gap:4px;
    flex-shrink:0;
  }
  .ba{
    padding:5px 8px;
    font-size:10px;
    border-radius:7px;
    white-space:nowrap;
  }

  /* Mensajes */
  .msgs{padding:8px}
  .mbub{max-width:88%}
  .mtx{font-size:13px}

  /* Footer chat */
  .chatft{
    padding:6px 10px;
    flex-wrap:nowrap;
    gap:4px;
    overflow-x:auto;
  }
  .ftlbl{display:none}

  /* No seleccionado */
  .no-sel{border-radius:0}
  .no-sel i{font-size:36px}
  .no-sel h3{font-size:14px}

  /* Modal */
  .mbk{padding:0;align-items:flex-end}
  .mbox{
    max-height:92vh;
    border-radius:16px 16px 0 0;
    width:100%;
  }
  .mhd2{padding:12px 14px}
  .mhd2 h2{font-size:14px}
  .mbd3{padding:12px 14px}
  .mft2{padding:10px 14px;gap:6px}
  .frow,.cgrid{grid-template-columns:1fr}
  .btn-can,.btn-sav{padding:10px 16px;font-size:13px;flex:1}

  /* Resumen */
  .res-pg{padding:8px}
  .res-fi{flex-direction:column;gap:6px}
  .res-fi select,
  .res-fi input[type=text],
  .res-fi input[type=date]{width:100%;min-width:unset}
  .btn-fi,.btn-cl{width:100%;justify-content:center;text-align:center}
  table.lt{font-size:11px}
  table.lt th,table.lt td{padding:6px 8px}

  /* Admin */
  .adm-pg{padding:8px}
  .adm-stats{flex-direction:column;gap:6px}
  .admc{padding:12px}
  .fg-rw{grid-template-columns:1fr}
}
.btn-export{
  padding:7px 14px;border:none;border-radius:8px;
  background:linear-gradient(135deg,#1e7e34,#28a745);
  color:#fff;font-family:inherit;font-size:12px;font-weight:700;
  cursor:pointer;display:inline-flex;align-items:center;gap:6px;transition:.2s;
}
.btn-export:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(40,167,69,.4)}
</style>
</head>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<body>

<?php if ($debug_mode): ?>
<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.1)">
  <h2 style="color:#25D366;margin-bottom:16px">🔧 Configuración Inicial</h2>
  <p style="color:green;font-weight:600">✅ Conexión exitosa a la base de datos</p>
  <p style="margin-top:10px;color:#334155">El sistema está listo.</p>
  <a href="?iniciar" style="display:inline-block;margin-top:16px;background:#25D366;color:#fff;padding:11px 22px;border-radius:9px;text-decoration:none;font-weight:700">Ir al Panel →</a>
</div>
<?php exit; endif; ?>

<?php if (!isset($_SESSION['usuario_id'])): ?>
<!-- AUTH -->
<div class="auth-pg">
<div class="auth-bx">
  <div class="a-top"><h1><i class="fab fa-whatsapp"></i> WhatsApp CRM</h1><p>Leon Grup · Sistema de Gestión</p></div>
  <div class="a-body">
    <?php if ($mensaje): ?><div class="al al-ok"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="al al-er"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="tabs">
      <button class="tab on" onclick="stab('l',this)">Iniciar Sesión</button>
      <button class="tab" onclick="stab('r',this)">Registrarse</button>
    </div>
    <form method="POST" class="aform on" id="l-form">
      <div class="fg"><label>Usuario</label><input type="text" name="usuario" class="fi" placeholder="Tu usuario" required autocomplete="username"></div>
      <div class="fg"><label>Contraseña</label><input type="password" name="password" class="fi" placeholder="Tu contraseña" required autocomplete="current-password"></div>
      <button type="submit" name="login" class="btn-auth"><i class="fas fa-sign-in-alt"></i> Ingresar</button>
    </form>
    <form method="POST" class="aform" id="r-form">
      <div class="fg"><label>Nombre Completo</label><input type="text" name="nuevo_nombre" class="fi" required></div>
      <div class="fg"><label>Usuario</label><input type="text" name="nuevo_usuario" class="fi" required autocomplete="off"></div>
      <div class="fg"><label>Contraseña</label><input type="password" name="nuevo_password" class="fi" required autocomplete="new-password"></div>
      <div class="fg"><label>Confirmar Contraseña</label><input type="password" name="confirmar_password" class="fi" required></div>
      <button type="submit" name="registro" class="btn-auth"><i class="fas fa-user-plus"></i> Crear Cuenta</button>
    </form>
  </div>
</div>
</div>
<script>
function stab(id,el){
  document.querySelectorAll('.tab').forEach(function(t){t.classList.remove('on')});
  document.querySelectorAll('.aform').forEach(function(f){f.classList.remove('on')});
  el.classList.add('on');
  document.getElementById(id+'-form').classList.add('on');
}
</script>
<?php exit; endif; ?>

<!-- APP -->
<div class="app">

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sb-hd">
    <div class="logo">
      <div class="logo-ico"><i class="fab fa-whatsapp"></i></div>
      <span>WhatsApp CRM</span>
    </div>
  </div>
  <div class="sb-nav">
    <div class="nl">Menú</div>
    <button class="ni <?= $vista === 'mensajes' ? 'on' : '' ?>" onclick="go('mensajes')">
      <i class="fas fa-comments"></i><span>Mensajes</span>
      <?php if ($st['mh'] > 0): ?><span class="nbadge"><?= $st['mh'] ?></span><?php endif; ?>
    </button>
    <button class="ni <?= $vista === 'resumen' ? 'on' : '' ?>" onclick="go('resumen')">
      <i class="fas fa-chart-pie"></i><span>Resumen Leads</span>
      <?php if ($st['tl'] > 0): ?><span class="nbadge"><?= $st['tl'] ?></span><?php endif; ?>
    </button>
    <div class="nl">Notificaciones</div>
    <button class="ni" id="btn-notif" onclick="toggleNotifications()">
      <i class="far fa-bell" id="notif-icon"></i>
      <span id="notif-txt">Activar alertas</span>
    </button>
    <?php if ($adm): ?>
    <div class="nl">Admin</div>
    <button class="ni <?= $vista === 'admin' ? 'on' : '' ?>" onclick="go('admin')">
      <i class="fas fa-users-cog"></i><span>Administración</span>
    </button>
    <?php endif; ?>
  </div>
  <div class="sb-ft">
    <div class="ucard">
      <div class="uava"><?= strtoupper(substr($ase, 0, 1)) ?></div>
      <div style="flex:1;min-width:0">
        <div class="uname"><?= htmlspecialchars($ase) ?></div>
        <div class="urole"><?= $adm ? 'Admin' : 'Asesor' ?></div>
      </div>
      <a href="?logout" class="btn-lo" title="Salir"><i class="fas fa-sign-out-alt"></i></a>
    </div>
  </div>
</div>

<!-- MAIN -->
<div class="main">
  <div class="mhd">
    <div>
      <div class="mt">
        <?php if ($vista === 'resumen') echo 'Resumen de Leads';
              elseif ($vista === 'admin') echo 'Administración';
              else echo 'Mis Conversaciones'; ?>
      </div>
      <div class="ms">Leon Grup · <?= htmlspecialchars($ase) ?></div>
    </div>
    <div style="margin-left:auto;font-size:11px;color:var(--mut)">
      <i class="fas fa-circle" style="color:var(--wa);font-size:8px"></i> En línea
    </div>
  </div>

  <!-- PAGE MENSAJES -->
  <div class="page <?= $vista === 'mensajes' ? 'on' : '' ?>">
    <div class="stats">
      <div class="sc"><div class="sico sg"><i class="fas fa-comments"></i></div><div><div class="sv"><?= number_format($st['tm']) ?></div><div class="sl">Mensajes</div></div></div>
      <div class="sc"><div class="sico sb2"><i class="fas fa-users"></i></div><div><div class="sv"><?= number_format($st['tc']) ?></div><div class="sl">Contactos</div></div></div>
      <div class="sc"><div class="sico so"><i class="fas fa-calendar-day"></i></div><div><div class="sv"><?= number_format($st['mh']) ?></div><div class="sl">Hoy</div></div></div>
      <div class="sc"><div class="sico sr"><i class="fas fa-user-tie"></i></div><div><div class="sv"><?= number_format($st['tl']) ?></div><div class="sl">Leads</div></div></div>
    </div>
    <div class="chat-lay">
      <!-- Lista contactos -->
      <div class="cpan">
        <div class="cph">
          <div class="cpt">Contactos (<?= count($conts) ?>)</div>
          <div class="swrap">
            <i class="fas fa-search"></i>
            <input type="text" id="srch" placeholder="Buscar..." value="<?= htmlspecialchars($bus) ?>" oninput="dbs(this.value)">
          </div>
        </div>
        <div class="ftabs">
          <button class="ftab <?= $tf === 'todos' ? 'on' : '' ?>" onclick="fil('todos')">Todos</button>
          <button class="ftab <?= $tf === 'chat' ? 'on' : '' ?>" onclick="fil('chat')">💬</button>
          <button class="ftab <?= $tf === 'image' ? 'on' : '' ?>" onclick="fil('image')">🖼</button>
          <button class="ftab <?= $tf === 'video' ? 'on' : '' ?>" onclick="fil('video')">🎬</button>
          <button class="ftab <?= $tf === 'audio' ? 'on' : '' ?>" onclick="fil('audio')">🎙</button>
        </div>
        <div class="clist">
          <?php if (empty($conts)): ?>
          <div style="text-align:center;padding:32px 14px;color:var(--mut)">
            <i class="fas fa-inbox" style="font-size:32px;opacity:.2;display:block;margin-bottom:10px"></i>
            <p style="font-size:12px">Sin contactos asignados</p>
          </div>
          <?php else: foreach ($conts as $c):
            $nl = limpiarNumero($c['numero']);
            $nd = ($c['nombre'] && trim($c['nombre']) !== '') ? trim($c['nombre']) : 'Sin nombre';
            $ini = strtoupper(substr($nd === 'Sin nombre' ? $c['numero'] : $nd, 0, 1));
            $on  = ($numa === $c['numero']);
            $ts  = strtotime($c['ult']);
            $hd  = date('Y-m-d');
            if (date('Y-m-d', $ts) === $hd) $tw = date('H:i', $ts);
            elseif (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day'))) $tw = 'Ayer';
            else $tw = date('d/m', $ts);
          ?>
          <div class="ci <?= $on ? 'on' : '' ?>" onclick="selC('<?= htmlspecialchars($c['numero'], ENT_QUOTES) ?>')">
            <div class="cava <?= clsAva($c['ut']) ?>">
              <?= $ini ?>
              <span class="ubdg"><?= min((int)$c['tot'], 99) ?></span>
            </div>
            <div class="cinf">
              <div class="cnam"><?= htmlspecialchars($nd) ?></div>
              <div class="cnum"><?= htmlspecialchars($c['numero']) ?></div>
              <div class="cprev">
                <?php if ($c['ut'] !== 'chat'): echo iconoTipo($c['ut']) . ' ' . ucfirst($c['ut']);
                else: echo htmlspecialchars(substr($c['uc'] ?? '', 0, 38)); endif; ?>
              </div>
            </div>
            <div class="cmeta"><div class="ctime"><?= $tw ?></div></div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Chat activo -->
      <?php if ($cact && !empty($msgs)):
        $nl2 = limpiarNumero($cact['numero']);
        $nc  = ($cact['nombre'] && trim($cact['nombre']) !== '') ? trim($cact['nombre']) : 'Sin nombre';
        $msg_wa = urlencode("Hola! Soy {$ase}, tu asesor de ventas de Leon Grup. Me comunico para atenderte personalmente. ¿En qué puedo ayudarte?");
        $wa_url = "https://wa.me/{$nl2}?text={$msg_wa}";
        $inih   = strtoupper(substr($nc === 'Sin nombre' ? $cact['numero'] : $nc, 0, 1));
        $numJS  = htmlspecialchars($cact['numero'], ENT_QUOTES);
        $ncJS   = htmlspecialchars($nc, ENT_QUOTES);
      ?>
      <div class="chatpan">
        <div class="chat-hd">
          <div class="cha av-g"><?= $inih ?></div>
          <div style="flex:1;min-width:0">
            <div class="chn"><?= htmlspecialchars($nc) ?></div>
            <div class="chs"><?= htmlspecialchars($cact['numero']) ?> · <?= count($msgs) ?> mensajes</div>
          </div>
          <div class="chat-acts">
            <a href="tel:<?= $nl2 ?>" class="ba ba-call"><i class="fas fa-phone"></i> Llamar</a>
            <a href="<?= $wa_url ?>" target="_blank" class="ba ba-wa"><i class="fab fa-whatsapp"></i> WhatsApp</a>
            <button class="ba ba-lead" onclick="openLead('<?= $numJS ?>','<?= $ncJS ?>','<?= $nl2 ?>')">
              <i class="fas fa-user-tie"></i> Gestionar Lead
            </button>
          </div>
        </div>
        <div class="msgs" id="msgs-area">
          <?php
          $fd = null;
          foreach ($msgs as $m):
            $md = date('Y-m-d', strtotime($m['fecha_recibido']));
            if ($md !== $fd):
              $fd = $md;
              if ($md === date('Y-m-d')) $lbl = 'Hoy';
              elseif ($md === date('Y-m-d', strtotime('-1 day'))) $lbl = 'Ayer';
              else $lbl = date('d/m/Y', strtotime($md));
          ?>
          <div class="ddiv"><span><?= $lbl ?></span></div>
          <?php endif; ?>
          <div class="mrow">
            <div class="mbub">
              <?php if ($m['tipo'] !== 'chat'): ?>
              <div class="mbd"><?= iconoTipo($m['tipo']) ?> <?= ucfirst($m['tipo']) ?></div>
              <?php endif; ?>
              <?php if (!empty($m['contenido'])): ?>
              <div class="mtx"><?= nl2br(htmlspecialchars($m['contenido'])) ?></div>
              <?php else: ?>
              <div class="mmedia"><?= iconoTipo($m['tipo']) ?><span>Mensaje multimedia</span></div>
              <?php endif; ?>
<div class="mtime"><?= date('H:i', strtotime($m['fecha_recibido']) - 0) ?></div>            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="chatft">
          <span class="ftlbl">Acciones:</span>
          <a href="<?= $wa_url ?>" target="_blank" class="ba ba-wa" style="padding:6px 10px;font-size:11px"><i class="fab fa-whatsapp"></i> Chat</a>
          <a href="tel:<?= $nl2 ?>" class="ba ba-call" style="padding:6px 10px;font-size:11px"><i class="fas fa-phone"></i> Llamar</a>
          <button class="ba ba-lead" style="padding:6px 10px;font-size:11px" onclick="openLead('<?= $numJS ?>','<?= $ncJS ?>','<?= $nl2 ?>')">
            <i class="fas fa-user-tie"></i> Gestionar Lead
          </button>
        </div>
      </div>
      <?php else: ?>
      <div class="no-sel">
        <i class="fab fa-whatsapp"></i>
        <h3>Selecciona un contacto</h3>
        <p>Elige un contacto de la lista para ver su conversación y gestionar el lead</p>
      </div>
      <?php endif; ?>
    </div>
  </div><!-- /mensajes -->

  <!-- PAGE RESUMEN -->
  <div class="page <?= $vista === 'resumen' ? 'on' : '' ?>">
    <div class="res-pg">
      <?php
      $ic = ['Muy Interesado' => 0, 'Interesado' => 0, 'Desinteresado' => 0];
      foreach ($leds as $lr) if (isset($ic[$lr['grado_interes']])) $ic[$lr['grado_interes']]++;
      ?>
      <div class="stats" style="padding:0 0 10px">
        <div class="sc"><div class="sico sb2"><i class="fas fa-users"></i></div><div><div class="sv"><?= count($leds) ?></div><div class="sl">Total Leads</div></div></div>
        <div class="sc"><div class="sico sg"><i class="fas fa-fire"></i></div><div><div class="sv"><?= $ic['Muy Interesado'] ?></div><div class="sl">Muy Interesados</div></div></div>
        <div class="sc"><div class="sico so"><i class="fas fa-thumbs-up"></i></div><div><div class="sv"><?= $ic['Interesado'] ?></div><div class="sl">Interesados</div></div></div>
        <div class="sc"><div class="sico sr"><i class="fas fa-times-circle"></i></div><div><div class="sv"><?= $ic['Desinteresado'] ?></div><div class="sl">Desinteresados</div></div></div>
      </div>
      <form class="res-fi" method="GET">
        <input type="hidden" name="vista" value="resumen">
        <input type="text" name="lfb" placeholder="🔍 Buscar lead..." value="<?= htmlspecialchars($lfb) ?>">
        <select name="lfi">
          <option value="">Todos los intereses</option>
          <?php foreach (['Muy Interesado','Interesado','Desinteresado'] as $o): ?>
          <option value="<?= $o ?>" <?= $lfi === $o ? 'selected' : '' ?>><?= $o ?></option>
          <?php endforeach; ?>
        </select>
        <select name="lfp">
          <option value="">Toda publicidad</option>
          <?php foreach (['Facebook','Instagram','TikTok','Google','Referido','Otro'] as $o): ?>
          <option value="<?= $o ?>" <?= $lfp === $o ? 'selected' : '' ?>><?= $o ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="lfd" value="<?= htmlspecialchars($lfd) ?>" title="Desde">
        <input type="date" name="lfh" value="<?= htmlspecialchars($lfh) ?>" title="Hasta">
        <button type="submit" class="btn-fi"><i class="fas fa-filter"></i> Filtrar</button>
       <a href="?vista=resumen" class="btn-cl"><i class="fas fa-times"></i> Limpiar</a>
<button type="button" class="btn-export" onclick="exportarLeads()">
  <i class="fas fa-file-excel"></i> Exportar Excel
</button>
      </form>
      <div class="tw">
        <div class="twh">
          <h3><i class="fas fa-list-alt"></i> Leads Registrados</h3>
          <span class="twcnt"><?= count($leds) ?> resultado(s)</span>
        </div>
        <?php if (empty($leds)): ?>
        <div class="lt-empty"><i class="fas fa-inbox"></i><p>Sin leads con esos filtros</p></div>
        <?php else: ?>
        <div style="overflow-x:auto">
        <table class="lt">
          <thead><tr>
            <th>Nombre</th><th>Celular</th><th>Interés</th><th>Publicidad</th><th>Referido</th>
            <th>1ª Llamada</th><th>Rellamadas</th>
            <?php if ($adm): ?><th>Asesor</th><?php endif; ?>
            <th>Obs.</th><th>Actualizado</th><th></th>
          </tr></thead>
          <tbody>
          <?php foreach ($leds as $lr):
            $ib = '';
            if ($lr['grado_interes'] === 'Muy Interesado') $ib = 'ib-mi';
            elseif ($lr['grado_interes'] === 'Interesado') $ib = 'ib-i';
            else $ib = 'ib-d';
            $rr = 0;
            if (!empty($lr['fecha_rellamada1'])) $rr++;
            if (!empty($lr['fecha_rellamada2'])) $rr++;
            if (!empty($lr['fecha_rellamada3'])) $rr++;
            $lnl = limpiarNumero($lr['numero']);
            $lnom = htmlspecialchars($lr['nombre_lead'] ?? '', ENT_QUOTES);
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($lr['nombre_lead'] ?? '-') ?></strong></td>
            <td><?= htmlspecialchars($lr['celular'] ?? '-') ?></td>
            <td><span class="ib <?= $ib ?>"><?= htmlspecialchars($lr['grado_interes'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($lr['tipo_publicidad'] ?? '-') ?></td>
            <td><?= htmlspecialchars($lr['referido'] ?? '-') ?></td>
            <td style="font-size:11px"><?= !empty($lr['fecha_primera_llamada']) ? date('d/m/y', strtotime($lr['fecha_primera_llamada'])) : '-' ?></td>
            <td>
              <?php for ($i = 1; $i <= $rr; $i++): ?><span class="dot"><?= $i ?></span><?php endfor; ?>
              <?php if (!$rr): echo '-'; endif; ?>
            </td>
            <?php if ($adm): ?><td><?= htmlspecialchars($lr['asesor'] ?? '-') ?></td><?php endif; ?>
            <td style="max-width:110px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($lr['observacion'] ?? '') ?>"><?= htmlspecialchars(substr($lr['observacion'] ?? '', 0, 30)) ?><?= strlen($lr['observacion'] ?? '') > 30 ? '…' : '' ?></td>
            <td style="font-size:10px;white-space:nowrap;color:var(--mut)"><?= date('d/m/y H:i', strtotime($lr['fecha_actualizado'])) ?></td>
            <td>
              <button class="ba ba-lead" style="padding:5px 9px;font-size:11px"
                onclick="openLead('<?= htmlspecialchars($lr['numero'], ENT_QUOTES) ?>','<?= $lnom ?>','<?= $lnl ?>')">
                <i class="fas fa-edit"></i>
              </button>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div><!-- /resumen -->

  <!-- PAGE ADMIN -->
  <?php if ($adm): ?>
  <div class="page <?= $vista === 'admin' ? 'on' : '' ?>">
    <div class="adm-pg">
      <?php if ($mensaje): ?><div class="al al-ok" style="margin-bottom:11px"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensaje) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="al al-er" style="margin-bottom:11px"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <div class="adm-stats">
        <div class="admc"><h4>Mensajes</h4><div class="n"><?= number_format($ad['tm'] ?? 0) ?></div></div>
        <div class="admc"><h4>Usuarios</h4><div class="n"><?= $ad['tu'] ?? 0 ?></div></div>
        <div class="admc"><h4>Números</h4><div class="n"><?= $ad['tn'] ?? 0 ?></div></div>
        <div class="admc"><h4>Leads</h4><div class="n"><?= $ad['tl'] ?? 0 ?></div></div>
      </div>
      <div class="adm-fc">
        <h3><i class="fas fa-user-plus"></i> Crear Usuario</h3>
        <form method="POST">
          <div class="fg-rw">
            <div class="fg"><label>Nombre Completo</label><input type="text" name="nuevo_nombre" class="fi" required></div>
            <div class="fg"><label>Usuario</label><input type="text" name="nuevo_usuario" class="fi" required></div>
            <div class="fg"><label>Contraseña</label><input type="password" name="nuevo_password" class="fi" required></div>
          </div>
          <button type="submit" name="crear_usuario" class="btn-cr"><i class="fas fa-plus"></i> Crear Usuario</button>
        </form>
      </div>
      <div class="adm-tc">
        <h3><i class="fas fa-users"></i> Usuarios (<?= count($ad['u'] ?? []) ?>)</h3>
        <div style="overflow-x:auto">
        <table class="at">
          <thead><tr><th>Usuario</th><th>Nombre</th><th>Tipo</th><th>Nums</th><th>Fecha</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($ad['u'] ?? [] as $au): ?>
          <tr>
            <td><?= htmlspecialchars($au['usuario']) ?></td>
            <td><?= htmlspecialchars($au['nombre_completo']) ?></td>
            <td><?= $au['es_admin'] ? '<span class="ub2 ub2-a">👑 Admin</span>' : '<span class="ub2 ub2-u">👤 Asesor</span>' ?></td>
            <td><?= $au['nums'] ?></td>
            <td style="font-size:10px"><?= date('d/m/y', strtotime($au['fecha_creado'])) ?></td>
            <td><?php if (!$au['es_admin']): ?><button class="btn-del" onclick="if(confirm('¿Eliminar usuario?'))location.href='?vista=admin&eliminar_usuario=<?= $au['id'] ?>'"><i class="fas fa-trash"></i></button><?php endif; ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</div><!-- /main -->
</div><!-- /app -->

<!-- MODAL GESTIONAR LEAD -->
<div class="mbk" id="modal-lead">
<div class="mbox">
  <div class="mhd2">
    <i class="fas fa-user-tie" style="color:var(--pur);font-size:18px;flex-shrink:0"></i>
    <h2 id="modal-ttl">Gestionar Lead</h2>
    <button class="mc2" onclick="closeLead()"><i class="fas fa-times"></i></button>
  </div>
  <div class="mbd3">
    <form id="flead">
      <input type="hidden" id="ln" name="numero">
      <input type="hidden" name="action" value="guardar_lead">
      <div class="frow">
        <div class="mg3"><label>Nombre del Lead *</label><input type="text" name="nombre_lead" id="fl-n" class="mi3" placeholder="Sin nombre" required></div>
        <div class="mg3"><label>📱 Celular *</label><input type="text" name="celular" id="fl-c" class="mi3" placeholder="Ej: 987654321" required></div>
      </div>
      <div class="frow">
        <div class="mg3"><label>❤ Grado de Interés *</label>
          <select name="grado_interes" id="fl-i" class="mi3" required>
            <option value="">Seleccione...</option>
            <option value="Muy Interesado">Muy Interesado</option>
            <option value="Interesado">Interesado</option>
            <option value="Desinteresado">Desinteresado</option>
          </select>
        </div>
        <div class="mg3"><label>👥 Referido</label><input type="text" name="referido" id="fl-r" class="mi3" placeholder="¿Quién lo refirió?"></div>
      </div>
      <div class="mg3"><label>📢 Tipo de Publicidad *</label>
        <select name="tipo_publicidad" id="fl-p" class="mi3" required>
          <option value="">Seleccione...</option>
          <option value="Facebook">Facebook</option>
          <option value="Instagram">Instagram</option>
          <option value="TikTok">TikTok</option>
          <option value="Google">Google</option>
          <option value="Referido">Referido</option>
          <option value="Otro">Otro</option>
        </select>
      </div>
      <div class="mg3"><label>📋 Observación</label>
        <textarea name="observacion" id="fl-o" class="mi3 mi3-ta" placeholder="Detalles del contacto con el lead..."></textarea>
      </div>

      <div class="sdiv"><i class="fas fa-phone-volume"></i> Fechas de Llamadas y Comentarios</div>

      <div class="fcb">
        <div class="ct"><i class="fas fa-phone"></i> Primera Llamada</div>
        <input type="date" name="fecha_primera_llamada" id="fl-f1" class="mi3">
        <label style="font-size:10px;color:var(--mut);margin:5px 0 3px;display:block;font-weight:600;text-transform:uppercase;letter-spacing:.4px">Comentario de la primera llamada</label>
        <textarea name="comentario_primera_llamada" id="fl-c1" class="mi3 mi3-ta" placeholder="¿Qué pasó en esta llamada?"></textarea>
      </div>

      <div class="cgrid">
        <?php for ($i = 1; $i <= 3; $i++): ?>
        <div class="cc">
          <div class="ct" style="color:var(--mut)">
            <span style="background:var(--acc2);color:#fff;width:15px;height:15px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:9px;flex-shrink:0"><?= $i ?></span>
            Rellamada <?= $i ?>
          </div>
          <input type="date" name="fecha_rellamada<?= $i ?>" id="fl-fr<?= $i ?>" class="mi3">
          <textarea name="comentario_rellamada<?= $i ?>" id="fl-cr<?= $i ?>" class="mi3 mi3-ta" style="min-height:52px" placeholder="Comentario..."></textarea>
        </div>
        <?php endfor; ?>
      </div>
    </form>
  </div>
  <div class="mft2">
    <button class="btn-can" onclick="closeLead()"><i class="fas fa-times"></i> Cancelar</button>
    <button class="btn-sav" id="btn-sav" onclick="saveLead()"><i class="fas fa-save"></i> Guardar Lead</button>
  </div>
</div>
</div>

<div class="toast" id="toast"></div>

<script>
// NAV
function go(v) {
  var p = new URLSearchParams(window.location.search);
  p.set('vista', v);
  if (v !== 'mensajes') p.delete('numero');
  location.href = '?' + p.toString();
}

// SELECCIONAR CONTACTO
function selC(num) {
  var p = new URLSearchParams();
  p.set('vista', 'mensajes');
  p.set('numero', num);
  var t = document.getElementById('srch');
  var bus = t ? t.value : '';
  var f = '<?= addslashes($tf) ?>';
  if (f && f !== 'todos') p.set('tipo', f);
  if (bus) p.set('buscar', bus);
  location.href = '?' + p.toString();
}

// FILTRO TIPO
function fil(t) {
  var p = new URLSearchParams(window.location.search);
  p.set('tipo', t);
  p.set('vista', 'mensajes');
  location.href = '?' + p.toString();
}

// BÚSQUEDA CON DEBOUNCE
var st2;
function dbs(v) {
  clearTimeout(st2);
  st2 = setTimeout(function() {
    var p = new URLSearchParams(window.location.search);
    p.set('buscar', v);
    p.set('vista', 'mensajes');
    location.href = '?' + p.toString();
  }, 450);
}

// SCROLL A ÚLTIMO MENSAJE
var ma = document.getElementById('msgs-area');
if (ma) ma.scrollTop = ma.scrollHeight;

// MODAL LEAD
function openLead(num, nom, clean) {
  _modalOpen = true;
  document.getElementById('ln').value = num;
  document.getElementById('modal-ttl').textContent = 'Gestionar Lead – ' + nom;
  resetForm();
  document.getElementById('fl-n').value = (nom && nom !== 'Sin nombre') ? nom : '';
  document.getElementById('fl-c').value = clean || '';

  // Cargar datos existentes via AJAX
  fetch(location.pathname + '?get_lead=' + encodeURIComponent(num))
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d && d.id) {
        sf('fl-n',  d.nombre_lead);
        sf('fl-c',  d.celular);
        sf('fl-i',  d.grado_interes);
        sf('fl-r',  d.referido);
        sf('fl-p',  d.tipo_publicidad);
        sf('fl-o',  d.observacion);
        sf('fl-f1', d.fecha_primera_llamada);
        sf('fl-c1', d.comentario_primera_llamada);
        sf('fl-fr1', d.fecha_rellamada1); sf('fl-cr1', d.comentario_rellamada1);
        sf('fl-fr2', d.fecha_rellamada2); sf('fl-cr2', d.comentario_rellamada2);
        sf('fl-fr3', d.fecha_rellamada3); sf('fl-cr3', d.comentario_rellamada3);
      }
    })
    .catch(function() {});

  document.getElementById('modal-lead').classList.add('show');
}

function sf(id, val) {
  var el = document.getElementById(id);
  if (el && val !== null && val !== undefined && val !== '') el.value = val;
}

function resetForm() {
  var ids = ['fl-n','fl-c','fl-r','fl-o','fl-f1','fl-c1','fl-fr1','fl-cr1','fl-fr2','fl-cr2','fl-fr3','fl-cr3'];
  ids.forEach(function(id) { var e = document.getElementById(id); if (e) e.value = ''; });
  ['fl-i','fl-p'].forEach(function(id) { var e = document.getElementById(id); if (e) e.selectedIndex = 0; });
}

function closeLead() {
  _modalOpen = false;
  document.getElementById('modal-lead').classList.remove('show');
}

function saveLead() {
  var btn = document.getElementById('btn-sav');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';

  var fd = new FormData(document.getElementById('flead'));

  fetch(location.pathname, { method: 'POST', body: fd })
    .then(function(r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(function(d) {
      toast(d.msg, d.ok ? 'tok' : 'terr');
      if (d.ok) {
        closeLead();
        setTimeout(function() { location.reload(); }, 1200);
      }
    })
    .catch(function(e) {
      toast('Error de conexión: ' + e.message, 'terr');
    })
    .finally(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save"></i> Guardar Lead';
    });
}

// Cerrar al click fuera
document.getElementById('modal-lead').addEventListener('click', function(e) {
  if (e.target === this) closeLead();
});

// ESC cierra modal
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeLead();
});

// TOAST
function toast(msg, cls) {
  cls = cls || 'tok';
  var t = document.getElementById('toast');
  t.textContent = (cls === 'tok' ? '✅ ' : '❌ ') + msg;
  t.className = 'toast show ' + cls;
  setTimeout(function() { t.classList.remove('show'); }, 3500);
}

// AUTO-REFRESH CON DETECCIÓN DE NUEVOS MENSAJES Y PUSH
var VAPID_PUBLIC_KEY = 'BK4OoPnNnUFI2iBp5FKrIYpUpEVAFNGKAvzLBfRFO081uQD4NPZ_XOTlAtHlBXC2BPqoxjY6OrvN2KjqTAcZFOw';
var _pushActive   = false;
var _lastMsgCount = <?= !empty($mis) && $tabla_existe ? (int)$st['mh'] : 0 ?>;
var _modalOpen = false;

function urlBase64ToUint8Array(base64String) {
  var padding = '='.repeat((4 - base64String.length % 4) % 4);
  var base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  var raw     = atob(base64);
  var output  = new Uint8Array(raw.length);
  for (var i = 0; i < raw.length; i++) output[i] = raw.charCodeAt(i);
  return output;
}

function registerSW() {
  if (!('serviceWorker' in navigator)) return Promise.reject('SW no soportado');
  return navigator.serviceWorker.register('/sw.js');
}

function subscribeToPush(registration) {
  return registration.pushManager.subscribe({
    userVisibleOnly: true,
    applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
  }).then(function(subscription) {
    return fetch('push_save.php?action=save_subscription', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(subscription)
    });
  });
}

function toggleNotifications() {
  if (!('Notification' in window)) { toast('Tu navegador no soporta notificaciones', 'terr'); return; }
  if (_pushActive) {
    navigator.serviceWorker.getRegistration('/sw.js').then(function(reg) {
      if (reg) reg.pushManager.getSubscription().then(function(sub) { if (sub) sub.unsubscribe(); });
    });
    fetch('push_save.php?action=remove_subscription', { method: 'POST' });
    _pushActive = false;
    localStorage.removeItem('push_active');
    updateNotifBtn();
    toast('Notificaciones desactivadas', 'terr');
    return;
  }
  Notification.requestPermission().then(function(perm) {
    if (perm === 'denied') { toast('Permiso bloqueado en el navegador', 'terr'); updateNotifBtn('bloqueado'); return; }
    if (perm !== 'granted') { toast('Permiso no concedido', 'terr'); return; }
    registerSW().then(function(reg) { return subscribeToPush(reg); })
      .then(function() {
        _pushActive = true;
        localStorage.setItem('push_active', '1');
        updateNotifBtn();
        toast('Notificaciones activadas en este dispositivo', 'tok');
        var ico = document.getElementById('notif-icon');
        if (ico) { ico.classList.add('bell-ring'); setTimeout(function(){ ico.classList.remove('bell-ring'); }, 700); }
      })
      .catch(function(err) { toast('Error: ' + err, 'terr'); });
  });
}

function updateNotifBtn(estado) {
  var btn = document.getElementById('btn-notif');
  var ico = document.getElementById('notif-icon');
  var txt = document.getElementById('notif-txt');
  if (!btn) return;
  btn.classList.remove('activo','bloqueado');
  if (estado === 'bloqueado') { btn.classList.add('bloqueado'); if(ico) ico.className='fas fa-bell-slash'; if(txt) txt.textContent='Bloqueado'; return; }
  if (_pushActive) { btn.classList.add('activo'); if(ico) ico.className='fas fa-bell'; if(txt) txt.textContent='Alertas activas'; }
  else { if(ico) ico.className='far fa-bell'; if(txt) txt.textContent='Activar alertas'; }
}

function playNotifSound() {
  var snd = document.getElementById('notif-sound');
  if (!snd) return;
  snd.currentTime = 0;
  var p = snd.play();
  if (p !== undefined) p.catch(function(){});
}

<?php if ($vista === 'mensajes'): ?>
function checkNewMessages() {
  if (_modalOpen) { setTimeout(checkNewMessages, 20000); return; }
  fetch(location.pathname + '?get_new_count=1')
    .then(function(r) { return r.json(); })
    .then(function(d) {
      var newCount = d.count || 0;
      if (newCount > _lastMsgCount) {
        var diff = newCount - _lastMsgCount;
        playNotifSound();
        var ico = document.getElementById('notif-icon');
        if (ico) { ico.classList.add('bell-ring'); setTimeout(function(){ ico.classList.remove('bell-ring'); }, 700); }
        if (_pushActive) fetch('push_save.php?action=check_and_send').catch(function(){});
        if (Notification.permission === 'granted' && !_pushActive) {
          new Notification('💬 ' + diff + ' mensaje' + (diff > 1 ? 's' : '') + ' nuevo' + (diff > 1 ? 's' : ''), {
            body: 'Tienes mensajes nuevos en el CRM Leon Grup',
            icon: '/icon-192.png', tag: 'wa-crm'
          });
        }
        _lastMsgCount = newCount;
      }
      setTimeout(function() { location.reload(); }, 500);
    })
    .catch(function() { location.reload(); });
}
setTimeout(checkNewMessages, 20000);
<?php endif; ?>

(function init() {
  var unlocked = false;
  function unlockAudio() {
    if (unlocked) return;
    var snd = document.getElementById('notif-sound');
    if (snd) {
      snd.volume = 0;
      snd.play().then(function() { snd.pause(); snd.currentTime = 0; snd.volume = 1; unlocked = true; }).catch(function(){});
    }
  }
  document.addEventListener('click',      unlockAudio, { once: true });
  document.addEventListener('touchstart', unlockAudio, { once: true });
  if (localStorage.getItem('push_active') === '1' && 'Notification' in window && Notification.permission === 'granted') {
    registerSW().then(function(reg) { return reg.pushManager.getSubscription(); })
      .then(function(sub) { if (sub) { _pushActive = true; } else { localStorage.removeItem('push_active'); } updateNotifBtn(); })
      .catch(function() { updateNotifBtn(); });
  } else { updateNotifBtn(); }
  if ('Notification' in window && Notification.permission === 'denied') updateNotifBtn('bloqueado');
})();
function exportarLeads() {
  // Leer filtros actuales de la URL
  var p = new URLSearchParams(window.location.search);
  var params = new URLSearchParams({
    export_leads: '1',
    lfi: p.get('lfi') || '',
    lfp: p.get('lfp') || '',
    lfb: p.get('lfb') || '',
    lfd: p.get('lfd') || '',
    lfh: p.get('lfh') || ''
  });

  toast('Generando Excel...', 'tok');

  fetch(location.pathname + '?' + params.toString())
    .then(function(r) { return r.json(); })
    .then(function(res) {
      if (!res.ok) { toast('Error al obtener datos', 'terr'); return; }
      generarExcel(res.data);
    })
    .catch(function() { toast('Error de conexión', 'terr'); });
}

function generarExcel(data) {
  var wb = XLSX.utils.book_new();

  // ── HOJA 1: DATOS ────────────────────────────────────────────────
  var headers = [
    'Nombre Lead','Celular','N° WhatsApp','Grado de Interés',
    'Tipo Publicidad','Referido','Observación',
    'Fecha 1ª Llamada','Comentario 1ª Llamada',
    'Fecha Rellamada 1','Comentario Rellamada 1',
    'Fecha Rellamada 2','Comentario Rellamada 2',
    'Fecha Rellamada 3','Comentario Rellamada 3',
    'Asesor','Última Actualización'
  ];

  var rows = [headers];
  data.forEach(function(d) {
    rows.push([
      d.nombre_lead    || '',
      d.celular        || '',
      d.numero         || '',
      d.grado_interes  || '',
      d.tipo_publicidad|| '',
      d.referido       || '',
      d.observacion    || '',
      d.fecha_primera_llamada     || '',
      d.comentario_primera_llamada|| '',
      d.fecha_rellamada1  || '',
      d.comentario_rellamada1 || '',
      d.fecha_rellamada2  || '',
      d.comentario_rellamada2 || '',
      d.fecha_rellamada3  || '',
      d.comentario_rellamada3 || '',
      d.asesor            || '',
      d.fecha_actualizado || ''
    ]);
  });

  var ws = XLSX.utils.aoa_to_sheet(rows);

  var border = {
    top:    {style:'thin',color:{rgb:'BDC3C7'}},
    bottom: {style:'thin',color:{rgb:'BDC3C7'}},
    left:   {style:'thin',color:{rgb:'BDC3C7'}},
    right:  {style:'thin',color:{rgb:'BDC3C7'}}
  };

  var range = XLSX.utils.decode_range(ws['!ref']);
  for (var R = range.s.r; R <= range.e.r; R++) {
    for (var C = range.s.c; C <= range.e.c; C++) {
      var addr = XLSX.utils.encode_cell({r:R,c:C});
      if (!ws[addr]) ws[addr] = {v:'',t:'s'};
      var cell = ws[addr];

      if (R === 0) {
        cell.s = {
          font:      {bold:true, color:{rgb:'FFFFFF'}, name:'Arial', sz:11},
          fill:      {fgColor:{rgb:'1B4F72'}},
          border:    border,
          alignment: {horizontal:'center', vertical:'center', wrapText:true}
        };
      } else {
        var fillColor = (R % 2 === 0) ? 'FFFFFF' : 'D6EAF8';
        // Columna Grado de Interés (índice 3)
        if (C === 3) {
          var v = (cell.v || '').toString();
          if (v === 'Muy Interesado')  fillColor = 'D5F5E3';
          else if (v === 'Interesado') fillColor = 'FEF9E7';
          else if (v === 'Desinteresado') fillColor = 'FADBD8';
        }
        cell.s = {
          font:      {name:'Arial', sz:10},
          fill:      {fgColor:{rgb:fillColor}},
          border:    border,
          alignment: {vertical:'center', wrapText:true}
        };
      }
    }
  }

  ws['!cols'] = [
    {wch:22},{wch:14},{wch:16},{wch:18},{wch:14},{wch:18},{wch:32},
    {wch:14},{wch:28},{wch:14},{wch:28},{wch:14},{wch:28},{wch:14},{wch:28},
    {wch:20},{wch:18}
  ];
  ws['!rows'] = [{hpt:32}];
  for (var i = 1; i < rows.length; i++) ws['!rows'].push({hpt:20});

  XLSX.utils.book_append_sheet(wb, ws, 'Leads');

  // ── HOJA 2: RESUMEN ──────────────────────────────────────────────
  var total  = data.length;
  var cMI    = data.filter(function(d){return d.grado_interes==='Muy Interesado';}).length;
  var cI     = data.filter(function(d){return d.grado_interes==='Interesado';}).length;
  var cD     = data.filter(function(d){return d.grado_interes==='Desinteresado';}).length;
  var pubs   = {};
  data.forEach(function(d){ var k=d.tipo_publicidad||'Sin especificar'; pubs[k]=(pubs[k]||0)+1; });

  var ws2data = [
    ['RESUMEN DE LEADS – LEON GRUP',''],
    ['',''],
    ['INDICADOR','CANTIDAD'],
    ['Total Leads', total],
    ['Muy Interesados', cMI],
    ['Interesados', cI],
    ['Desinteresados', cD],
    ['',''],
    ['POR TIPO DE PUBLICIDAD','']
  ];
  Object.keys(pubs).forEach(function(k){ ws2data.push([k, pubs[k]]); });

  var ws2 = XLSX.utils.aoa_to_sheet(ws2data);

  var b2 = {top:{style:'thin',color:{rgb:'BDC3C7'}},bottom:{style:'thin',color:{rgb:'BDC3C7'}},left:{style:'thin',color:{rgb:'BDC3C7'}},right:{style:'thin',color:{rgb:'BDC3C7'}}};
  function sc2(addr,font,fill,align){
    if(!ws2[addr]) ws2[addr]={v:'',t:'s'};
    ws2[addr].s={font:font,fill:fill,border:b2,alignment:align||{vertical:'center'}};
  }

  // Título
  sc2('A1',{bold:true,sz:15,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'1B4F72'}},{horizontal:'center',vertical:'center'});
  sc2('B1',{bold:true,sz:15,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'1B4F72'}},{horizontal:'center',vertical:'center'});
  // Cabecera tabla
  sc2('A3',{bold:true,sz:11,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'2980B9'}},{horizontal:'center',vertical:'center'});
  sc2('B3',{bold:true,sz:11,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'2980B9'}},{horizontal:'center',vertical:'center'});
  // Total
  sc2('A4',{bold:true,sz:11,name:'Arial'},{fgColor:{rgb:'EBF5FB'}},{});
  sc2('B4',{bold:true,sz:13,name:'Arial'},{fgColor:{rgb:'EBF5FB'}},{horizontal:'center'});
  // Muy Interesado
  sc2('A5',{bold:true,sz:11,name:'Arial'},{fgColor:{rgb:'D5F5E3'}},{});
  sc2('B5',{bold:true,sz:13,name:'Arial'},{fgColor:{rgb:'D5F5E3'}},{horizontal:'center'});
  // Interesado
  sc2('A6',{bold:true,sz:11,name:'Arial'},{fgColor:{rgb:'FEF9E7'}},{});
  sc2('B6',{bold:true,sz:13,name:'Arial'},{fgColor:{rgb:'FEF9E7'}},{horizontal:'center'});
  // Desinteresado
  sc2('A7',{bold:true,sz:11,name:'Arial'},{fgColor:{rgb:'FADBD8'}},{});
  sc2('B7',{bold:true,sz:13,name:'Arial'},{fgColor:{rgb:'FADBD8'}},{horizontal:'center'});
  // Cabecera publicidad
  sc2('A9',{bold:true,sz:11,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'7D3C98'}},{horizontal:'center',vertical:'center'});
  sc2('B9',{bold:true,sz:11,color:{rgb:'FFFFFF'},name:'Arial'},{fgColor:{rgb:'7D3C98'}},{horizontal:'center',vertical:'center'});

  ws2['!cols']   = [{wch:25},{wch:14}];
  ws2['!merges'] = [{s:{r:0,c:0},e:{r:0,c:1}}];
  ws2['!rows']   = [{hpt:36},{hpt:8},{hpt:26},{hpt:24},{hpt:24},{hpt:24},{hpt:24},{hpt:8},{hpt:26}];

  XLSX.utils.book_append_sheet(wb, ws2, 'Resumen');

  // ── GUARDAR ──────────────────────────────────────────────────────
  var hoy  = new Date();
  var fStr = hoy.getFullYear()+'-'+String(hoy.getMonth()+1).padStart(2,'0')+'-'+String(hoy.getDate()).padStart(2,'0');
  XLSX.writeFile(wb, 'Leads_LeonGrup_'+fStr+'.xlsx', {bookType:'xlsx',type:'binary',cellStyles:true});
  toast('✅ Excel exportado: ' + total + ' leads', 'tok');
}
</script>
</body>
</html>