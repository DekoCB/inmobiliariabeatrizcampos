<?php
session_start();
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');

$host     = 'localhost';
$db_name  = 'u188616411_botardo';
$username = 'u188616411_botardo';
$password = '=gCoK8v^';

define('VAPID_PUBLIC_KEY',  'BK4OoPnNnUFI2iBp5FKrIYpUpEVAFNGKAvzLBfRFO081uQD4NPZ_XOTlAtHlBXC2BPqoxjY6OrvN2KjqTAcZFOw');
define('VAPID_PRIVATE_KEY', 'OGrYhP1to3G49FEIdePvSkxaEIXF52Ev4f5qkk2tGEo');
define('VAPID_SUBJECT',     'mailto:admin@leongroup.com');

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db_name;charset=utf8mb4",
        $username, $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    echo json_encode(['ok' => false, 'msg' => 'DB error']);
    exit;
}

$pdo->exec("CREATE TABLE IF NOT EXISTS push_subscriptions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id   INT NOT NULL,
    endpoint     TEXT NOT NULL,
    p256dh       TEXT NOT NULL,
    auth_key     TEXT NOT NULL,
    fecha_creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$pdo->exec("CREATE TABLE IF NOT EXISTS push_last_count (
    usuario_id   INT PRIMARY KEY,
    last_count   INT DEFAULT 0,
    last_check   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$action    = $_POST['action'] ?? $_GET['action'] ?? '';
$body_raw  = file_get_contents('php://input');
$body_json = json_decode($body_raw, true);

if ($action === 'save_subscription') {
    if (!isset($_SESSION['usuario_id'])) {
        echo json_encode(['ok' => false, 'msg' => 'No autenticado']);
        exit;
    }
    $uid      = (int)$_SESSION['usuario_id'];
    $endpoint = trim($body_json['endpoint'] ?? '');
    $p256dh   = trim($body_json['keys']['p256dh'] ?? '');
    $auth     = trim($body_json['keys']['auth']   ?? '');
    if (!$endpoint || !$p256dh || !$auth) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
        exit;
    }
    $pdo->prepare("DELETE FROM push_subscriptions WHERE usuario_id = ?")->execute([$uid]);
    $pdo->prepare("INSERT INTO push_subscriptions (usuario_id, endpoint, p256dh, auth_key) VALUES (?, ?, ?, ?)")
        ->execute([$uid, $endpoint, $p256dh, $auth]);
    echo json_encode(['ok' => true, 'msg' => 'Suscripcion guardada']);
    exit;
}

if ($action === 'remove_subscription') {
    if (!isset($_SESSION['usuario_id'])) { echo json_encode(['ok' => false]); exit; }
    $uid = (int)$_SESSION['usuario_id'];
    $pdo->prepare("DELETE FROM push_subscriptions WHERE usuario_id = ?")->execute([$uid]);
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'check_and_send') {
    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoload)) {
        echo json_encode(['ok' => false, 'msg' => 'vendor/autoload.php no encontrado']);
        exit;
    }
    require_once $autoload;

    $tabla_existe = false;
    try {
        $r = $pdo->query("SHOW TABLES LIKE 'mensajes_whatsapp'");
        $tabla_existe = ($r->rowCount() > 0);
    } catch (Exception $e) {}

    if (!$tabla_existe) {
        echo json_encode(['ok' => false, 'msg' => 'Tabla mensajes_whatsapp no existe']);
        exit;
    }

    $subs = $pdo->query(
        "SELECT ps.*, up.nombre_completo
         FROM push_subscriptions ps
         JOIN usuarios_panel up ON ps.usuario_id = up.id"
    )->fetchAll();

    if (empty($subs)) {
        echo json_encode(['ok' => true, 'msg' => 'Sin suscriptores']);
        exit;
    }

    $auth_config = [
        'VAPID' => [
            'subject'    => VAPID_SUBJECT,
            'publicKey'  => VAPID_PUBLIC_KEY,
            'privateKey' => VAPID_PRIVATE_KEY,
        ]
    ];

    $webPush  = new \Minishlink\WebPush\WebPush($auth_config);
    $enviados = 0;

    foreach ($subs as $sub) {
        $uid = (int)$sub['usuario_id'];
        $mis = $pdo->prepare("SELECT numero FROM numeros_asignados WHERE usuario_id = ?");
        $mis->execute([$uid]);
        $numeros = $mis->fetchAll(PDO::FETCH_COLUMN);
        if (empty($numeros)) continue;

        $phs  = implode(',', array_fill(0, count($numeros), '?'));
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) as c FROM mensajes_whatsapp
             WHERE numero IN ($phs)
             AND tipo = 'chat'
             AND DATE(CONVERT_TZ(fecha_recibido,'+00:00','-05:00')) = CURDATE()"
        );
        $stmt->execute($numeros);
        $current_count = (int)$stmt->fetch()['c'];

        $lc = $pdo->prepare("SELECT last_count FROM push_last_count WHERE usuario_id = ?");
        $lc->execute([$uid]);
        $row        = $lc->fetch();
        $last_count = $row ? (int)$row['last_count'] : 0;

        if ($current_count > $last_count) {
            $diff    = $current_count - $last_count;
            $payload = json_encode([
                'title' => '💬 ' . $diff . ' mensaje' . ($diff > 1 ? 's' : '') . ' nuevo' . ($diff > 1 ? 's' : ''),
                'body'  => 'Tienes mensajes nuevos en el CRM Leon Grup',
                'url'   => '/?vista=mensajes',
                'tag'   => 'wa-msg-' . $uid
            ]);

            $subscription = \Minishlink\WebPush\Subscription::create([
                'endpoint' => $sub['endpoint'],
                'keys'     => [
                    'p256dh' => $sub['p256dh'],
                    'auth'   => $sub['auth_key'],
                ]
            ]);

            $webPush->queueNotification($subscription, $payload);
            $enviados++;

            $pdo->prepare(
                "INSERT INTO push_last_count (usuario_id, last_count) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE last_count = ?"
            )->execute([$uid, $current_count, $current_count]);
        }
    }

    if ($enviados > 0) {
        foreach ($webPush->flush() as $report) {
            if (!$report->isSuccess()) {
                $ep = $report->getEndpoint();
                $pdo->prepare("DELETE FROM push_subscriptions WHERE endpoint LIKE ?")
                    ->execute(['%' . substr($ep, -50) . '%']);
            }
        }
    }

    echo json_encode(['ok' => true, 'enviados' => $enviados]);
    exit;
}

echo json_encode(['ok' => false, 'msg' => 'Accion no reconocida']);