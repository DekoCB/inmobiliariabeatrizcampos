<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: acceso.php"); exit(); }

$egreso_id = intval($_GET['egreso_id'] ?? 0);
$proyecto  = $_GET['proyecto'] ?? '';

$proyectos = [
    'victor'  => ['s'=>'localhost','u'=>'u188616411_victor', 'p'=>'Piero2007-','bd'=>'u188616411_victor'],
    'hogar'   => ['s'=>'localhost','u'=>'u188616411_hogar',  'p'=>'Piero2007-','bd'=>'u188616411_hogar'],
    'aurora'  => ['s'=>'localhost','u'=>'u188616411_aurora', 'p'=>'Piero2007-','bd'=>'u188616411_aurora'],
    'colina'  => ['s'=>'localhost','u'=>'u188616411_colina', 'p'=>'Piero2007-','bd'=>'u188616411_colina'],
    'Oficina' => ['s'=>'localhost','u'=>'u188616411_oficina','p'=>'Piero2007-','bd'=>'u188616411_oficina'],
];

if (!isset($proyectos[$proyecto])) die('Proyecto no válido');

$cfg  = $proyectos[$proyecto];
$conn = new mysqli($cfg['s'], $cfg['u'], $cfg['p'], $cfg['bd']);
if ($conn->connect_error) die('Error de conexión');

// Obtener archivos de tabla archivo_egresos
$stmt = $conn->prepare("SELECT * FROM archivo_egresos WHERE egreso_id = ? ORDER BY fecha_subida DESC");
$stmt->bind_param("i", $egreso_id);
$stmt->execute();
$archivos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Obtener archivo_rh directo del egreso
$stmt2 = $conn->prepare("SELECT archivo_rh, nombre_original_rh FROM egresos WHERE id = ?");
$stmt2->bind_param("i", $egreso_id);
$stmt2->execute();
$egreso = $stmt2->get_result()->fetch_assoc();
$stmt2->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Archivos Egreso #<?= $egreso_id ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background:#f5f0f7; font-family:sans-serif; padding:2rem; }
        .archivo-card { background:white; border-radius:12px; padding:1.5rem; margin-bottom:1rem; box-shadow:0 4px 15px rgba(0,0,0,0.08); border-left:4px solid #e91e8c; }
        .btn-ver { background:linear-gradient(135deg,#e91e8c,#d91e6c); color:white; border:none; border-radius:8px; padding:0.6rem 1.5rem; text-decoration:none; }
        h2 { color:#4a1260; font-weight:700; margin-bottom:1.5rem; }
    </style>
</head>
<body>
<div class="container" style="max-width:700px;">
    <h2><i class="fas fa-paperclip me-2" style="color:#e91e8c;"></i>Archivos del Egreso #<?= $egreso_id ?></h2>

    <?php $encontrados = 0; ?>

    <?php foreach ($archivos as $arch):
        $ruta = $arch['ruta_archivo'];
        $encontrados++;
    ?>
    <div class="archivo-card">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-file me-2" style="color:#e91e8c;"></i>
                <strong><?= htmlspecialchars($arch['nombre_original']) ?></strong><br>
                <small class="text-muted"><?= $arch['fecha_subida'] ?? '' ?></small>
            </div>
            <?php if (file_exists($ruta)): ?>
                <a href="<?= $ruta ?>" target="_blank" class="btn-ver">
                    <i class="fas fa-eye me-1"></i>Ver
                </a>
            <?php else: ?>
                <span class="badge bg-danger">No encontrado</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (!empty($egreso['archivo_rh'])):
        $ruta_rh = $egreso['archivo_rh'];
        $encontrados++;
    ?>
    <div class="archivo-card" style="border-left-color:#7b2d8b;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-file-signature me-2" style="color:#7b2d8b;"></i>
                <strong><?= htmlspecialchars($egreso['nombre_original_rh'] ?? 'Archivo RH') ?></strong>
            </div>
            <?php if (file_exists($ruta_rh)): ?>
                <a href="<?= $ruta_rh ?>" target="_blank" class="btn-ver" style="background:linear-gradient(135deg,#7b2d8b,#a855c8);">
                    <i class="fas fa-eye me-1"></i>Ver
                </a>
            <?php else: ?>
                <span class="badge bg-danger">No encontrado: <?= $ruta_rh ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($encontrados === 0): ?>
        <div class="text-center p-4 text-muted">
            <i class="fas fa-folder-open" style="font-size:3rem;opacity:0.3;"></i>
            <p class="mt-2">No hay archivos adjuntos para este egreso.</p>
        </div>
    <?php endif; ?>

    <div class="text-center mt-3">
        <button onclick="window.close()" class="btn btn-secondary">
            <i class="fas fa-times me-1"></i>Cerrar
        </button>
    </div>
</div>
</body>
</html>
