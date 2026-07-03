<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autenticado']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Lima');

$cajachica_cfg = [
    'host' => 'localhost',
    'user' => 'u188616411_cajachicaa',
    'pass' => 'Piero2007-',
    'db'   => 'u188616411_cajachicaa',
];

$proyectos_cfg = [
    'victor'  => ['user' => 'u188616411_victor',  'pass' => 'Piero2007-', 'db' => 'u188616411_victor'],
    'hogar'   => ['user' => 'u188616411_hogar',   'pass' => 'Piero2007-', 'db' => 'u188616411_hogar'],
    'aurora'  => ['user' => 'u188616411_aurora',  'pass' => 'Piero2007-', 'db' => 'u188616411_aurora'],
    'colina'  => ['user' => 'u188616411_colina',  'pass' => 'Piero2007-', 'db' => 'u188616411_colina'],
'Oficina' => ['user' => 'u188616411_oficina', 'pass' => 'Piero2007-', 'db' => 'u188616411_oficina'],
'prueba'  => ['user' => 'u188616411_oficina', 'pass' => 'Piero2007-', 'db' => 'u188616411_oficina'],

];

$upload_dir    = __DIR__ . '/uploads_rh/';
$usuario_login = strtolower(trim($_SESSION['usuario'] ?? ''));

if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

function rh_conectarProyecto(string $key, array $cfg): ?mysqli {
    if (!isset($cfg[$key])) return null;
    $c = $cfg[$key];
    $conn = new mysqli('localhost', $c['user'], $c['pass'], $c['db']);
    if ($conn->connect_error) return null;
    $conn->set_charset('utf8mb4');
    return $conn;
}

function rh_asegurarColumnasRH(mysqli $conn): void {
    $cols = [
        'usuario_responsable_rh' => "VARCHAR(100) DEFAULT NULL",
        'archivo_rh'             => "VARCHAR(500) DEFAULT NULL",
        'nombre_original_rh'     => "VARCHAR(300) DEFAULT NULL",
        'fecha_subida_rh'        => "DATETIME DEFAULT NULL",
        'estado_rh'              => "ENUM('pendiente','sustentado','observado') DEFAULT NULL",
        'observacion_rh'         => "TEXT DEFAULT NULL",
    ];
    foreach ($cols as $col => $def) {
        $r = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col'");
        if ($r && $r->num_rows === 0)
            $conn->query("ALTER TABLE egresos ADD COLUMN $col $def");
    }
}

function rh_asegurarColumnasBoleta(mysqli $conn): void {
    $cols = [
        'usuario_responsable_boleta' => "VARCHAR(100) DEFAULT NULL",
        'archivo_boleta'             => "VARCHAR(500) DEFAULT NULL",
        'nombre_original_boleta'     => "VARCHAR(300) DEFAULT NULL",
        'fecha_subida_boleta'        => "DATETIME DEFAULT NULL",
        'estado_boleta'              => "ENUM('pendiente','sustentado','observado') DEFAULT NULL",
        'observacion_boleta'         => "TEXT DEFAULT NULL",
    ];
    foreach ($cols as $col => $def) {
        $r = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col'");
        if ($r && $r->num_rows === 0)
            $conn->query("ALTER TABLE egresos ADD COLUMN $col $def");
    }
}

function rh_conectarNotif(array $cfg, string $tabla): mysqli {
    $conn = new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['db']);
    $conn->set_charset('utf8mb4');
    $conn->query("CREATE TABLE IF NOT EXISTS `$tabla` (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        usuario_destino  VARCHAR(100) NOT NULL,
        proyecto_bd      VARCHAR(50)  NOT NULL,
        egreso_id        INT          NOT NULL,
        categoria        VARCHAR(150) DEFAULT NULL,
        monto            DECIMAL(10,2) DEFAULT NULL,
        descripcion      TEXT         DEFAULT NULL,
        creado_por       VARCHAR(100) DEFAULT NULL,
        fecha_creacion   DATETIME     DEFAULT CURRENT_TIMESTAMP,
        estado           ENUM('pendiente','sustentado','observado') NOT NULL DEFAULT 'pendiente',
        fecha_lectura    DATETIME     DEFAULT NULL,
        fecha_sustento   DATETIME     DEFAULT NULL,
        INDEX idx_ud (usuario_destino, estado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $conn;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'contar_pendientes') {
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_rh');
    $stmt  = $connN->prepare("SELECT COUNT(*) as total FROM notificaciones_rh WHERE LOWER(TRIM(usuario_destino))=? AND estado='pendiente'");
    $stmt->bind_param('s', $usuario_login);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'pendientes'=>intval($total)]); exit;
}

if ($action === 'obtener_notificaciones') {
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_rh');
    $stmt  = $connN->prepare("SELECT * FROM notificaciones_rh WHERE LOWER(TRIM(usuario_destino))=? ORDER BY fecha_creacion DESC LIMIT 50");
    $stmt->bind_param('s', $usuario_login);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) $data[] = $row;
    $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'notificaciones'=>$data]); exit;
}

if ($action === 'upload_rh') {
    $notif_id   = intval($_POST['notif_id'] ?? 0);
    $proyecto_bd = trim($_POST['proyecto_bd'] ?? '');
    $egreso_id   = intval($_POST['egreso_id'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');

    if (!isset($_FILES['archivo_rh']) || $_FILES['archivo_rh']['error'] !== 0) {
        echo json_encode(['success'=>false,'error'=>'No se recibió archivo']);
        exit;
    }

    $archivo   = $_FILES['archivo_rh'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    $permitidos = ['pdf','jpg','jpeg','png'];

    if (!in_array($extension, $permitidos)) {
        echo json_encode(['success'=>false,'error'=>'Tipo de archivo no permitido']);
        exit;
    }

    $upload_dir = __DIR__ . '/uploads/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0755, true);

    $nombre_archivo   = 'rh_' . $egreso_id . '_' . time() . '.' . $extension;
    $nombre_original  = $archivo['name'];
    $ruta_destino     = $upload_dir . $nombre_archivo;

    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        echo json_encode(['success'=>false,'error'=>'Error al mover el archivo']);
        exit;
    }

    // ✅ 1. Actualizar notificaciones_rh
    $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
    if (!$conn_notif->connect_error) {
        $stmt = $conn_notif->prepare("UPDATE notificaciones_rh SET 
            estado='sustentado', 
            fecha_sustento=NOW() 
            WHERE id=? OR (egreso_id=? AND proyecto_bd=?)");
        $stmt->bind_param("iis", $notif_id, $egreso_id, $proyecto_bd);
        $stmt->execute();
        $stmt->close();
        $conn_notif->close();
    }

    // ✅ 2. Actualizar tabla egresos del proyecto correspondiente
    $proyectos_config = [
        'victor'  => ['u','u188616411_victor',  'Piero2007-','u188616411_victor'],
        'hogar'   => ['u','u188616411_hogar',   'Piero2007-','u188616411_hogar'],
        'aurora'  => ['u','u188616411_aurora',  'Piero2007-','u188616411_aurora'],
        'colina'  => ['u','u188616411_colina',  'Piero2007-','u188616411_colina'],
        'Oficina' => ['u','u188616411_oficina', 'Piero2007-','u188616411_oficina'],
    ];

    if (isset($proyectos_config[$proyecto_bd])) {
        $cfg  = $proyectos_config[$proyecto_bd];
        $conn_proy = new mysqli('localhost', $cfg[1], $cfg[2], $cfg[3]);

        if (!$conn_proy->connect_error) {
            // Verificar/crear columnas RH si no existen
            $cols = [
                'archivo_rh'          => "VARCHAR(500) DEFAULT NULL",
                'nombre_original_rh'  => "VARCHAR(300) DEFAULT NULL",
                'fecha_subida_rh'     => "DATETIME DEFAULT NULL",
                'estado_rh'           => "ENUM('pendiente','sustentado','observado') DEFAULT NULL",
                'observacion_rh'      => "TEXT DEFAULT NULL",
            ];
            foreach ($cols as $col => $def) {
                $chk = $conn_proy->query("SHOW COLUMNS FROM egresos LIKE '$col'");
                if ($chk && $chk->num_rows === 0) {
                    $conn_proy->query("ALTER TABLE egresos ADD COLUMN $col $def");
                }
            }

            $stmt2 = $conn_proy->prepare("UPDATE egresos SET 
                archivo_rh         = ?,
                nombre_original_rh = ?,
                fecha_subida_rh    = NOW(),
                estado_rh          = 'sustentado',
                observacion_rh     = ?
                WHERE id = ?");
            $stmt2->bind_param("sssi", $nombre_archivo, $nombre_original, $observacion, $egreso_id);
            $stmt2->execute();
            $stmt2->close();
            $conn_proy->close();
        }
    }

    echo json_encode([
        'success' => true,
        'mensaje' => '✅ RH subido y marcado como sustentado correctamente.'
    ]);
    exit;
}
if ($action === 'contar_pendientes_boleta') {
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_boleta');
    $stmt  = $connN->prepare("SELECT COUNT(*) as total FROM notificaciones_boleta WHERE LOWER(TRIM(usuario_destino))=? AND estado='pendiente'");
    $stmt->bind_param('s', $usuario_login);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'pendientes'=>intval($total)]); exit;
}

if ($action === 'obtener_notificaciones_boleta') {
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_boleta');
    $stmt  = $connN->prepare("SELECT * FROM notificaciones_boleta WHERE LOWER(TRIM(usuario_destino))=? ORDER BY fecha_creacion DESC LIMIT 50");
    $stmt->bind_param('s', $usuario_login);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = [];
    while ($row = $res->fetch_assoc()) $data[] = $row;
    $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'notificaciones'=>$data]); exit;
}

if ($action === 'upload_boleta') {
    $notif_id    = intval($_POST['notif_id']  ?? 0);
    $proyecto_bd = trim($_POST['proyecto_bd'] ?? '');
    $egreso_id   = intval($_POST['egreso_id'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    if (!$notif_id || !$proyecto_bd || !$egreso_id) { echo json_encode(['success'=>false,'error'=>'Datos incompletos']); exit; }
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_boleta');
    $stmt  = $connN->prepare("SELECT * FROM notificaciones_boleta WHERE id=? AND LOWER(TRIM(usuario_destino))=?");
    $stmt->bind_param('is', $notif_id, $usuario_login);
    $stmt->execute();
    $notif = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$notif) { $connN->close(); echo json_encode(['success'=>false,'error'=>'Sin permiso']); exit; }
    if (!isset($_FILES['archivo_boleta']) || $_FILES['archivo_boleta']['error'] !== UPLOAD_ERR_OK) { $connN->close(); echo json_encode(['success'=>false,'error'=>'Archivo inválido']); exit; }
    $file = $_FILES['archivo_boleta'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf','jpg','jpeg','png'])) { $connN->close(); echo json_encode(['success'=>false,'error'=>'Solo PDF, JPG o PNG']); exit; }
    if ($file['size'] > 15*1024*1024) { $connN->close(); echo json_encode(['success'=>false,'error'=>'Supera 15 MB']); exit; }
    $nombre_guardado = 'boleta_'.$egreso_id.'_'.$usuario_login.'_'.time().'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'], $upload_dir.$nombre_guardado)) { $connN->close(); echo json_encode(['success'=>false,'error'=>'Error al guardar archivo']); exit; }
    $now = date('Y-m-d H:i:s');
    $connP = rh_conectarProyecto($proyecto_bd, $proyectos_cfg);
    if ($connP) {
        rh_asegurarColumnasBoleta($connP);
        $stmt = $connP->prepare("UPDATE egresos SET archivo_boleta=?,nombre_original_boleta=?,fecha_subida_boleta=?,estado_boleta='sustentado',observacion_boleta=? WHERE id=?");
        $stmt->bind_param('ssssi', $nombre_guardado, $file['name'], $now, $observacion, $egreso_id);
        $stmt->execute(); $stmt->close(); $connP->close();
    }
    $stmt = $connN->prepare("UPDATE notificaciones_boleta SET estado='sustentado',fecha_sustento=? WHERE id=?");
    $stmt->bind_param('si', $now, $notif_id);
    $stmt->execute(); $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'mensaje'=>'Boleta de Pago subida exitosamente']); exit;
}

if ($action === 'observar_rh') {
    $notif_id    = intval($_POST['notif_id']  ?? 0);
    $proyecto_bd = trim($_POST['proyecto_bd'] ?? '');
    $egreso_id   = intval($_POST['egreso_id'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    $connP = rh_conectarProyecto($proyecto_bd, $proyectos_cfg);
    if ($connP) {
        rh_asegurarColumnasRH($connP);
        $stmt = $connP->prepare("UPDATE egresos SET estado_rh='observado',observacion_rh=? WHERE id=?");
        $stmt->bind_param('si', $observacion, $egreso_id);
        $stmt->execute(); $stmt->close(); $connP->close();
    }
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_rh');
    $stmt  = $connN->prepare("UPDATE notificaciones_rh SET estado='observado' WHERE id=?");
    $stmt->bind_param('i', $notif_id);
    $stmt->execute(); $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'mensaje'=>'RH marcado como observado']); exit;
}

if ($action === 'observar_boleta') {
    $notif_id    = intval($_POST['notif_id']  ?? 0);
    $proyecto_bd = trim($_POST['proyecto_bd'] ?? '');
    $egreso_id   = intval($_POST['egreso_id'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    $connP = rh_conectarProyecto($proyecto_bd, $proyectos_cfg);
    if ($connP) {
        rh_asegurarColumnasBoleta($connP);
        $stmt = $connP->prepare("UPDATE egresos SET estado_boleta='observado',observacion_boleta=? WHERE id=?");
        $stmt->bind_param('si', $observacion, $egreso_id);
        $stmt->execute(); $stmt->close(); $connP->close();
    }
    $connN = rh_conectarNotif($cajachica_cfg, 'notificaciones_boleta');
    $stmt  = $connN->prepare("UPDATE notificaciones_boleta SET estado='observado' WHERE id=?");
    $stmt->bind_param('i', $notif_id);
    $stmt->execute(); $stmt->close(); $connN->close();
    echo json_encode(['success'=>true,'mensaje'=>'Boleta marcada como observada']); exit;
}

echo json_encode(['success'=>false,'error'=>'Accion no reconocida']);
