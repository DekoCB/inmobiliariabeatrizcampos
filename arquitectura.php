<?php
require_once 'verificar_permisos.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de base de datos
$host = 'localhost';
$dbname = 'u188616411_ofiinventarioo';
$username = 'u188616411_ofiinventarioo';
$password = 'Piero2007-';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Crear tabla de proyectos actualizada
$sql_create_proyectos = "CREATE TABLE IF NOT EXISTS proyectos_arquitectura (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_proyecto VARCHAR(255) NOT NULL,
    metraje DECIMAL(10,2) NOT NULL,
    levantamiento DECIMAL(10,2) DEFAULT NULL,
    departamento VARCHAR(100) DEFAULT NULL,
    provincia VARCHAR(100) DEFAULT NULL,
    distrito VARCHAR(100) DEFAULT NULL,
    anexo VARCHAR(100) DEFAULT NULL,
    paraje VARCHAR(100) DEFAULT NULL,
    descripcion TEXT NOT NULL,
    plano_archivo VARCHAR(255) NOT NULL,
    enlace_maps TEXT DEFAULT NULL,
    estado_proyecto ENUM('inicio', 'vigente', 'liquidado', 'otros') DEFAULT 'inicio',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('activo', 'en_proceso', 'finalizado') DEFAULT 'activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$pdo->exec($sql_create_proyectos);

// Crear tabla para archivos adicionales
$sql_create_archivos = "CREATE TABLE IF NOT EXISTS archivos_proyecto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proyecto_id INT NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(50) NOT NULL,
    tamano BIGINT NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proyecto_id) REFERENCES proyectos_arquitectura(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
$pdo->exec($sql_create_archivos);

// Crear directorio de uploads si no existe
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

$mensaje = '';
$tipo_mensaje = '';
$proyecto_editar = null;

// AJAX: Obtener archivos de un proyecto
if (isset($_GET['ajax_archivos'])) {
    header('Content-Type: application/json');
    $proyecto_id = $_GET['ajax_archivos'];
    
    $stmt = $pdo->prepare("SELECT * FROM proyectos_arquitectura WHERE id = ?");
    $stmt->execute([$proyecto_id]);
    $proyecto = $stmt->fetch();
    
    $stmt_archivos = $pdo->prepare("SELECT * FROM archivos_proyecto WHERE proyecto_id = ? ORDER BY fecha_subida DESC");
    $stmt_archivos->execute([$proyecto_id]);
    $archivos = $stmt_archivos->fetchAll();
    
    echo json_encode([
        'nombre_proyecto' => $proyecto['nombre_proyecto'],
        'plano_principal' => $proyecto['plano_archivo'],
        'archivos_adicionales' => $archivos
    ]);
    exit;
}

// Eliminar archivo individual
if (isset($_GET['eliminar_archivo'])) {
    $archivo_id = $_GET['eliminar_archivo'];
    $stmt = $pdo->prepare("SELECT * FROM archivos_proyecto WHERE id = ?");
    $stmt->execute([$archivo_id]);
    $archivo = $stmt->fetch();
    
    if ($archivo && file_exists('uploads/' . $archivo['nombre_archivo'])) {
        unlink('uploads/' . $archivo['nombre_archivo']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM archivos_proyecto WHERE id = ?");
    $stmt->execute([$archivo_id]);
    
    $mensaje = 'Archivo eliminado correctamente';
    $tipo_mensaje = 'success';
}

// Editar proyecto - cargar datos
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $stmt = $pdo->prepare("SELECT * FROM proyectos_arquitectura WHERE id = ?");
    $stmt->execute([$id]);
    $proyecto_editar = $stmt->fetch();
}

// Procesar formulario de edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_proyecto'])) {
    $id = $_POST['id'];
    $nombre = $_POST['nombre_proyecto'];
    $metraje = $_POST['metraje'];
    $levantamiento = $_POST['levantamiento'];
    $departamento = $_POST['departamento'];
    $provincia = $_POST['provincia'];
    $distrito = $_POST['distrito'];
    $anexo = $_POST['anexo'];
    $paraje = $_POST['paraje'];
    $descripcion = $_POST['descripcion'];
    $enlace_maps = $_POST['enlace_maps'];  // ✅ NUEVO
    $estado_proyecto = $_POST['estado_proyecto'];  // ✅ NUEVO
    
    // Si se sube un nuevo archivo principal
    if (isset($_FILES['plano']) && $_FILES['plano']['error'] === 0) {
        $stmt = $pdo->prepare("SELECT plano_archivo FROM proyectos_arquitectura WHERE id = ?");
        $stmt->execute([$id]);
        $proyecto_anterior = $stmt->fetch();
        
        if ($proyecto_anterior && file_exists('uploads/' . $proyecto_anterior['plano_archivo'])) {
            unlink('uploads/' . $proyecto_anterior['plano_archivo']);
        }
        
        $extensiones = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'dxf'];
        $extension = strtolower(pathinfo($_FILES['plano']['name'], PATHINFO_EXTENSION));
        
        if (in_array($extension, $extensiones)) {
            $nombre_archivo = uniqid() . '_' . basename($_FILES['plano']['name']);
            $ruta = 'uploads/' . $nombre_archivo;
            
            if (move_uploaded_file($_FILES['plano']['tmp_name'], $ruta)) {
                $stmt = $pdo->prepare("UPDATE proyectos_arquitectura SET 
    nombre_proyecto=?, metraje=?, levantamiento=?, departamento=?, provincia=?, 
    distrito=?, anexo=?, paraje=?, descripcion=?, plano_archivo=?, enlace_maps=?, estado_proyecto=? 
    WHERE id=?");
$stmt->execute([$nombre, $metraje, $levantamiento, $departamento, $provincia, 
    $distrito, $anexo, $paraje, $descripcion, $nombre_archivo, $enlace_maps, $estado_proyecto, $id]);
            }
        }
    } else {
        $stmt = $pdo->prepare("UPDATE proyectos_arquitectura SET 
    nombre_proyecto=?, metraje=?, levantamiento=?, departamento=?, provincia=?, 
    distrito=?, anexo=?, paraje=?, descripcion=?, enlace_maps=?, estado_proyecto=? 
    WHERE id=?");
$stmt->execute([$nombre, $metraje, $levantamiento, $departamento, $provincia, 
    $distrito, $anexo, $paraje, $descripcion, $enlace_maps, $estado_proyecto, $id]);
    }
    
    // Procesar archivos adicionales
    if (isset($_FILES['archivos_adicionales'])) {
        $total_archivos = count($_FILES['archivos_adicionales']['name']);
        
        for ($i = 0; $i < $total_archivos; $i++) {
            if ($_FILES['archivos_adicionales']['error'][$i] === 0) {
                $extensiones = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'dxf', 'doc', 'docx', 'xls', 'xlsx'];
                $extension = strtolower(pathinfo($_FILES['archivos_adicionales']['name'][$i], PATHINFO_EXTENSION));
                
                if (in_array($extension, $extensiones)) {
                    $nombre_archivo = uniqid() . '_' . basename($_FILES['archivos_adicionales']['name'][$i]);
                    $ruta = 'uploads/' . $nombre_archivo;
                    
                    if (move_uploaded_file($_FILES['archivos_adicionales']['tmp_name'][$i], $ruta)) {
                        $stmt = $pdo->prepare("INSERT INTO archivos_proyecto (proyecto_id, nombre_archivo, nombre_original, tipo_archivo, tamano) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $id,
                            $nombre_archivo,
                            $_FILES['archivos_adicionales']['name'][$i],
                            $extension,
                            $_FILES['archivos_adicionales']['size'][$i]
                        ]);
                    }
                }
            }
        }
    }
    
    $mensaje = 'Proyecto actualizado exitosamente';
    $tipo_mensaje = 'success';
    header("Location: arquitectura.php");
    exit;
}

// Procesar formulario de nuevo proyecto
// Procesar formulario de nuevo proyecto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar_proyecto'])) {
    $nombre = $_POST['nombre_proyecto'];
    $metraje = $_POST['metraje'];
    $levantamiento = $_POST['levantamiento'];
    $departamento = $_POST['departamento'];
    $provincia = $_POST['provincia'];
    $distrito = $_POST['distrito'];
    $anexo = $_POST['anexo'];
    $paraje = $_POST['paraje'];
    $descripcion = $_POST['descripcion'];
    $enlace_maps = $_POST['enlace_maps'];  // ✅ AGREGAR ESTO
    $estado_proyecto = $_POST['estado_proyecto'];  // ✅ AGREGAR ESTO
    
    // Procesar archivo principal
    if (isset($_FILES['plano']) && $_FILES['plano']['error'] === 0) {
        $extensiones = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'dxf'];
        $extension = strtolower(pathinfo($_FILES['plano']['name'], PATHINFO_EXTENSION));
        
        if (in_array($extension, $extensiones)) {
            $nombre_archivo = uniqid() . '_' . basename($_FILES['plano']['name']);
            $ruta = 'uploads/' . $nombre_archivo;
            
            if (move_uploaded_file($_FILES['plano']['tmp_name'], $ruta)) {
                $stmt = $pdo->prepare("INSERT INTO proyectos_arquitectura 
    (nombre_proyecto, metraje, levantamiento, departamento, provincia, distrito, anexo, paraje, descripcion, plano_archivo, enlace_maps, estado_proyecto) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$nombre, $metraje, $levantamiento, $departamento, $provincia, $distrito, $anexo, $paraje, $descripcion, $nombre_archivo, $enlace_maps, $estado_proyecto]);
                
                $proyecto_id = $pdo->lastInsertId();
                
                // Procesar archivos adicionales
                if (isset($_FILES['archivos_adicionales'])) {
                    $total_archivos = count($_FILES['archivos_adicionales']['name']);
                    
                    for ($i = 0; $i < $total_archivos; $i++) {
                        if ($_FILES['archivos_adicionales']['error'][$i] === 0) {
                            $extensiones_adicionales = ['pdf', 'dwg', 'jpg', 'jpeg', 'png', 'dxf', 'doc', 'docx', 'xls', 'xlsx'];
                            $extension_adicional = strtolower(pathinfo($_FILES['archivos_adicionales']['name'][$i], PATHINFO_EXTENSION));
                            
                            if (in_array($extension_adicional, $extensiones_adicionales)) {
                                $nombre_archivo_adicional = uniqid() . '_' . basename($_FILES['archivos_adicionales']['name'][$i]);
                                $ruta_adicional = 'uploads/' . $nombre_archivo_adicional;
                                
                                if (move_uploaded_file($_FILES['archivos_adicionales']['tmp_name'][$i], $ruta_adicional)) {
                                    $stmt = $pdo->prepare("INSERT INTO archivos_proyecto (proyecto_id, nombre_archivo, nombre_original, tipo_archivo, tamano) VALUES (?, ?, ?, ?, ?)");
                                    $stmt->execute([
                                        $proyecto_id,
                                        $nombre_archivo_adicional,
                                        $_FILES['archivos_adicionales']['name'][$i],
                                        $extension_adicional,
                                        $_FILES['archivos_adicionales']['size'][$i]
                                    ]);
                                }
                            }
                        }
                    }
                }
                
                $mensaje = 'Proyecto agregado exitosamente';
                $tipo_mensaje = 'success';
            } else {
                $mensaje = 'Error al subir el archivo';
                $tipo_mensaje = 'error';
            }
        } else {
            $mensaje = 'Formato de archivo no permitido';
            $tipo_mensaje = 'error';
        }
    } else {
        $mensaje = 'Debe adjuntar un plano';
        $tipo_mensaje = 'error';
    }
}

// Eliminar proyecto
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    
    // Eliminar archivos adicionales
    $stmt = $pdo->prepare("SELECT nombre_archivo FROM archivos_proyecto WHERE proyecto_id = ?");
    $stmt->execute([$id]);
    $archivos = $stmt->fetchAll();
    
    foreach ($archivos as $archivo) {
        if (file_exists('uploads/' . $archivo['nombre_archivo'])) {
            unlink('uploads/' . $archivo['nombre_archivo']);
        }
    }
    
    // Eliminar archivo principal
    $stmt = $pdo->prepare("SELECT plano_archivo FROM proyectos_arquitectura WHERE id = ?");
    $stmt->execute([$id]);
    $proyecto = $stmt->fetch();
    
    if ($proyecto && file_exists('uploads/' . $proyecto['plano_archivo'])) {
        unlink('uploads/' . $proyecto['plano_archivo']);
    }
    
    $stmt = $pdo->prepare("DELETE FROM proyectos_arquitectura WHERE id = ?");
    $stmt->execute([$id]);
    $mensaje = 'Proyecto eliminado correctamente';
    $tipo_mensaje = 'success';
    header("Location: arquitectura.php");
    exit;
}

// Obtener todos los proyectos
$proyectos = $pdo->query("SELECT * FROM proyectos_arquitectura ORDER BY fecha_registro DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arquitectura - Inmobiliaria Beatriz Campos</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        :root {
            --bg-body: #160238;
            --header-bg: #7B2D8B;
            --card-bg: #fff;
            --text-main: #333;
            --text-muted: #64748b;
            --title-color: #4A1A57;
            --success: #10b981;
            --success-light: #ecfdf5;
            --danger: #ef4444;
            --danger-light: #fef2f2;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --info: #3b82f6;
            --info-light: #eff6ff;
            --secondary: #6366f1;
            --secondary-light: #eef2ff;
            --border: rgba(123,45,139,.20);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: var(--bg-body);
            padding: 15px;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            color: var(--text-main);
            min-height: 100vh;
        }

        .container, .admin-container, .top-bar-content {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* ===== HEADER ===== */
        .page-header, .top-bar, .header {
            background: var(--header-bg);
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 3px 14px rgba(123,45,139,.30);
            border: none;
            margin-bottom: 0;
            flex-wrap: wrap;
        }
        .page-header > div, .header > div { flex: 1; min-width: 250px; }
        .page-header-title, .logo-section h1, .header h1 {
            color: #fff;
            font-size: .98rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-header-title i, .logo-section h1 i, .header h1 i { color: #fff; font-size: .98rem; }
        .page-header-eyebrow { display: none; }
        .page-header-desc, .header p {
            color: rgba(255,255,255,.85);
            font-size: .72rem;
            margin: 0;
            margin-top: 2px;
        }
        .page-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .page-header-back { display: none; }

        /* ===== MENSAJES ===== */
        .mensaje, .alert {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 0;
            animation: fadeIn 0.3s ease;
        }
        .mensaje.success, .alert.success, .alert-success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .mensaje.error, .alert.error, .alert-error, .alert-danger { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* ===== JERARQUÍA ===== */
        .section-eyebrow, .section-title {
            font-size: .75rem;
            color: #fff;
            font-weight: 700;
            margin: 10px 0 0;
            text-transform: uppercase;
            border: none;
        }
        .section-eyebrow-first { margin-top: 0; }

        /* ===== KPIs ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px;
            margin-bottom: 0;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: 3px solid var(--header-bg);
            border-left: none;
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0;
            transition: transform 0.15s;
            box-shadow: none;
        }
        .stat-card.danger { border-top-color: var(--danger); }
        .stat-card.warning { border-top-color: var(--warning); }
        .stat-card.success { border-top-color: var(--success); }
        .stat-card.info { border-top-color: #3b82f6; }
        .stat-card.secondary { border-top-color: var(--secondary); }
        
        .stat-icon { display: none; }
        
        .stat-card > div { display: flex; flex-direction: column; }
        .stat-label {
            font-size: .68rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 2px;
            order: 1;
        }
        .stat-value {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--title-color);
            line-height: 1;
            order: 2;
        }
        
        .stat-card.danger .stat-value { color: var(--danger); }
        .stat-card.warning .stat-value { color: var(--warning); }
        .stat-card.success .stat-value { color: var(--success); }
        .stat-card.info .stat-value { color: #3b82f6; }
        .stat-card.secondary .stat-value { color: var(--secondary); }

        .stat-card.is-clickable { cursor: pointer; }
        .stat-card.is-clickable:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        /* ===== EMPTY STATE ===== */
        .empty-state { text-align: center; padding: 20px; color: var(--text-muted); background: var(--card-bg); border-radius: 14px; border: none; box-shadow: 0 4px 24px rgba(0,0,0,.20); }
        .empty-state i { font-size: 2rem; margin-bottom: 10px; display: block; opacity: 0.5; }

        /* ===== CARDS & BREADCRUMBS ===== */
        .card, .filtros-container, .form-card, .login-container, .breadcrumb, .info-section {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,.20);
            border: none;
            margin-bottom: 0;
            border-top: none;
        }
        
        .card-header { background: transparent; padding: 0; border: none; margin-bottom: 12px; }
        .card-header h5 { font-size: .92rem; color: var(--title-color); font-weight: 700; display: flex; align-items: center; gap: 8px; margin:0;}
        .card-header h5 i { color: var(--header-bg); font-size: .92rem; }
        .card-body { padding: 0; }

        .card-title, .filtros-title, .form-card h2, .login-header h1 {
            font-size: .92rem;
            color: var(--title-color);
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            padding: 0;
        }
        .card-title i, .filtros-title i, .form-card h2 i { color: var(--header-bg); font-size: .92rem; }
        .login-header p { display: none; }

        /* ===== FORMS & GRIDS ===== */
        .form-row, .filtros-row, .form-grid, .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px 14px;
            margin-bottom: 10px;
        }
        .form-grid-3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px 14px;
            margin-bottom: 10px;
        }
        .form-group, .mb-3 { margin-bottom: 10px; display: flex; flex-direction: column; gap: 4px; }
        .form-group label, .form-label, label {
            font-size: .75rem;
            font-weight: 600;
            color: var(--title-color);
            margin: 0;
            display: block;
        }
        
        input[type="text"], input[type="date"], input[type="number"], input[type="url"], input[type="time"], input[type="password"], select, textarea, .form-control, .form-select {
            padding: 7px 10px;
            border: 1.5px solid var(--border);
            border-radius: 7px;
            font-size: .82rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
            width: 100%;
            height: auto;
            color: var(--text-main);
            background: #fff;
        }
        input:focus, select:focus, textarea:focus, .form-control:focus, .form-select:focus { border-color: var(--header-bg); box-shadow: none; }
        textarea { min-height: 80px; resize: vertical; }

        .form-hint, small.text-muted { font-size: .72rem; color: var(--text-muted); }

        /* ===== TABS DEL FORMULARIO ===== */
        .form-tabs, .login-tabs, .nav-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; background: transparent; padding: 0; border:none; }
        .form-tab-button, .tab-btn, .nav-link {
            padding: 6px 12px; border: 1px solid var(--border); background: #fff;
            color: var(--text-muted); border-radius: 7px; font-size: .75rem; font-weight: 600;
            cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px;
        }
        .form-tab-button:hover:not(.active), .tab-btn:hover:not(.active), .nav-link:hover:not(.active) { background: #f9f5ff; border-color: var(--header-bg); color: var(--header-bg); }
        .form-tab-button.active, .tab-btn.active, .nav-link.active { background: var(--header-bg) !important; border-color: var(--header-bg) !important; color: #fff !important; box-shadow: none; }
        .form-tab-content, .tab-content, .tab-pane { display: none; animation: fadeIn 0.2s ease; }
        .form-tab-content.active, .tab-content.active, .tab-pane.active { display: block; }
        .input-with-button { display: flex; gap: 10px; align-items: end; }
        .input-with-button select { flex: 1; }

        /* ===== DROPZONE & FILES ===== */
        .dropzone, input[type="file"], .file-upload {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 4px; border: 1.5px dashed var(--border); border-radius: 7px; background: #f9f5ff;
            padding: 12px; cursor: pointer; transition: all 0.2s; text-align: center; font-size: .82rem; color: var(--text-main);
        }
        .dropzone:hover, input[type="file"]:hover, .file-upload:hover { border-color: var(--header-bg); background: #f3e8ff; }

        /* ===== BOTONES ===== */
        .btn, .btn-volver, .btn-dashboard, .btn-action {
            border: none; border-radius: 7px; font-weight: 700; padding: 8px 18px;
            font-size: .82rem; cursor: pointer; transition: opacity 0.2s, transform 0.1s;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            text-decoration: none; margin-top: 4px; height: 36px; line-height:1;
        }
        .btn:hover, .btn-volver:hover, .btn-dashboard:hover, .btn-action:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-primary, .btn-dashboard { background: var(--header-bg) !important; color: #fff !important; border: none; box-shadow: none; }
        .btn-secondary, .btn-volver { background: #f1f5f9 !important; color: var(--text-main) !important; border: 1px solid #cbd5e1; box-shadow: none; }
        .btn-danger { background: var(--danger) !important; color: #fff !important; padding: 6px 12px; font-size: .75rem; margin-top: 0; }
        .btn-edit, .btn-info, .btn-view { background: var(--warning) !important; color: #fff !important; padding: 6px 12px; font-size: .75rem; margin-top: 0;}
        .btn-contrato { background: #f9f5ff; color: var(--header-bg); padding: 6px 12px; font-size: .75rem; border: 1px solid var(--border); border-radius: 5px; }

        .form-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }

        /* ===== TABLA ===== */
        .table-responsive { overflow-x: auto; }
        table, .table { width: 100%; border-collapse: collapse; margin-top: 10px; background: #fff; border-radius: 7px; overflow: hidden; }
        thead, .table-dark { background: #f9f5ff !important; color: var(--header-bg) !important; border: none; }
        thead th, .table th {
            padding: 8px 10px; text-align: left; font-weight: 700; font-size: .75rem;
            color: var(--header-bg); border-bottom: 2px solid rgba(123,45,139,.1); text-transform: none; letter-spacing: normal; background:transparent !important;
        }
        tbody td, .table td {
            padding: 10px; font-size: .80rem; border-bottom: 1px solid #eee;
            color: var(--text-main); background: #fff; vertical-align: middle;
        }
        tbody tr:hover td, .table-hover tbody tr:hover { background: #fafafa; transform: none; }
        
        .badge, .status-badge {
            display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px;
            border-radius: 4px; font-size: .7rem; font-weight: 600; white-space: nowrap; border: none;
        }
        .badge-vencido, .status-error, .bg-danger { background: var(--danger-light) !important; color: var(--danger) !important; }
        .badge-proximo, .status-warning, .bg-warning { background: var(--warning-light) !important; color: var(--warning) !important; }
        .badge-normal, .status-success, .bg-success { background: var(--success-light) !important; color: var(--success) !important; }
        .badge-sin-contrato, .bg-secondary { background: #f1f5f9 !important; color: var(--text-muted) !important; }
        .badge-yape { background: rgba(59,130,246,0.1); color: #2563eb; }
        .badge-plin, .bg-primary { background: #f9f5ff !important; color: var(--header-bg) !important; }
        .bg-info { background: #eff6ff !important; color: #3b82f6 !important; }

        .actions, .btn-group { display: flex; gap: 4px; flex-wrap: wrap; }
        
        /* Modal, Info Text */
        .text-primary { color: var(--header-bg) !important; }

        @media (max-width: 768px) {
            .form-row, .filtros-row, .form-grid, .form-grid-3, .row { grid-template-columns: 1fr; display: flex; flex-direction: column; }
            table, thead, tbody, th, td, tr, .table { display: block; width: 100%; }
            thead, .table thead { display: none; }
            tbody tr, .table tbody tr { margin-bottom: 10px; border: 1px solid #eee; border-radius: 7px; padding: 10px; display:block; }
            tbody td, .table tbody td { padding: 4px 0; border: none; display:flex; flex-direction:column; }
            tbody td::before, .table tbody td::before {
                content: attr(data-label); display: block; font-size: 0.65rem;
                font-weight: 700; color: var(--text-muted); margin-bottom: 2px;
            }
        }
</style>
</head>
<body>
    <div class="top-bar">
        <div class="top-bar-content">
            <div class="logo-section" style="display:flex;align-items:center;"><img src="beatriz.png" alt="Inmobiliaria Beatriz Campos" style="height:80px; margin-right:15px; vertical-align:middle;">
                <h1>📐 Sistema de Arquitectura</h1>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="breadcrumb">
        </div>

        <?php if ($mensaje): ?>
            <div class="alert <?php echo $tipo_mensaje; ?>">
                <?php if($tipo_mensaje == 'success'): ?>✓<?php else: ?>✗<?php endif; ?> <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <div class="form-card">
            <h2><?php echo $proyecto_editar ? '✏️ Editar Proyecto' : '➕ Nuevo Proyecto'; ?></h2>
            <form method="POST" enctype="multipart/form-data" id="formProyecto">
                <?php if ($proyecto_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $proyecto_editar['id']; ?>">
                <?php endif; ?>

                <div class="section-title">📋 Información General</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_proyecto">Nombre del Proyecto <span class="required">*</span></label>
                        <input type="text" id="nombre_proyecto" name="nombre_proyecto" required value="<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar['nombre_proyecto']) : ''; ?>" placeholder="Ej: Edificio Corporativo Torre Central">
                    </div>

                    <div class="form-group">
                        <label for="metraje">Metraje según levantamiento (m²) <span class="required">*</span></label>
                        <input type="number" id="metraje" name="metraje" step="0.01" required value="<?php echo $proyecto_editar ? $proyecto_editar['metraje'] : ''; ?>" placeholder="Ej: 250.75">
                    </div>

                    <div class="form-group">
                        <label for="levantamiento">Área según documento (m²)</label>
                        <input type="number" id="levantamiento" name="levantamiento" step="0.01" value="<?php echo $proyecto_editar ? $proyecto_editar['levantamiento'] : ''; ?>" placeholder="Ej: 150.50">
                    </div>
                </div>

                <div class="section-title">📍 Ubicación del Levantamiento</div>
<div class="form-grid-3">
    <div class="form-group">
        <label for="departamento">Departamento</label>
        <select id="departamento" name="departamento" onchange="cargarProvincias()">
            <option value="">Seleccione departamento</option>
        </select>
    </div>

    <div class="form-group">
        <label for="provincia">Provincia</label>
        <select id="provincia" name="provincia" onchange="cargarDistritos()" disabled>
            <option value="">Primero seleccione departamento</option>
        </select>
    </div>

    <div class="form-group">
        <label for="distrito">Distrito</label>
        <select id="distrito" name="distrito" disabled>
            <option value="">Primero seleccione provincia</option>
        </select>
    </div>

                    <div class="form-group">
                        <label for="anexo">Anexo</label>
                        <input type="text" id="anexo" name="anexo" value="<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar['anexo']) : ''; ?>" placeholder="Ej: Anexo Central">
                    </div>

                    <div class="form-group">
                        <label for="paraje">Paraje</label>
                        <input type="text" id="paraje" name="paraje" value="<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar['paraje']) : ''; ?>" placeholder="Ej: Las Lomas">
                    </div>
                </div>
 <div class="section-title">🌐 Información Adicional</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="enlace_maps">🗺️ Enlace Google Maps/Earth</label>
                        <input type="url" id="enlace_maps" name="enlace_maps" value="<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar['enlace_maps']) : ''; ?>" placeholder="https://maps.google.com/...">
                        <div class="file-info">
                            📍 Pegue el enlace de ubicación de Google Maps o Google Earth
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="estado_proyecto">📊 Estado del Proyecto <span class="required">*</span></label>
                        <select id="estado_proyecto" name="estado_proyecto" required>
                            <option value="inicio" <?php echo ($proyecto_editar && $proyecto_editar['estado_proyecto'] == 'inicio') ? 'selected' : ''; ?>>🟢 Inicio</option>
                            <option value="vigente" <?php echo ($proyecto_editar && $proyecto_editar['estado_proyecto'] == 'vigente') ? 'selected' : ''; ?>>🔵 Vigente</option>
                            <option value="liquidado" <?php echo ($proyecto_editar && $proyecto_editar['estado_proyecto'] == 'liquidado') ? 'selected' : ''; ?>>🟣 Liquidado</option>
                            <option value="otros" <?php echo ($proyecto_editar && $proyecto_editar['estado_proyecto'] == 'otros') ? 'selected' : ''; ?>>⚪ Otros</option>
                        </select>
                    </div>
                </div>

                <div class="form-group full">
                    <label for="descripcion">Descripción del Proyecto <span class="required">*</span></label>
                    <textarea id="descripcion" name="descripcion" required placeholder="Detalle las características técnicas, materiales y especificaciones del proyecto arquitectónico..."><?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar['descripcion']) : ''; ?></textarea>
                </div>

                <div class="section-title">📎 Archivos del Proyecto</div>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="plano">
                            <?php echo $proyecto_editar ? 'Actualizar Plano Principal (dejar vacío para mantener el actual)' : 'Plano Principal'; ?> 
                            <?php if (!$proyecto_editar): ?><span class="required">*</span><?php endif; ?>
                        </label>
                        <input type="file" id="plano" name="plano" accept=".pdf,.dwg,.jpg,.jpeg,.png,.dxf" <?php echo !$proyecto_editar ? 'required' : ''; ?>>
                        <div class="file-info">
                            📄 Formatos: PDF, DWG, DXF, JPG, PNG | Tamaño máximo: 50MB
                            <?php if ($proyecto_editar): ?>
                                <br>📌 Archivo actual: <?php echo htmlspecialchars($proyecto_editar['plano_archivo']); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label for="archivos_adicionales">Minutas, Memorias, etc (múltiples)</label>
                        <input type="file" id="archivos_adicionales" name="archivos_adicionales[]" accept=".pdf,.dwg,.jpg,.jpeg,.png,.dxf,.doc,.docx,.xls,.xlsx" multiple>
                        <div class="file-info">
                            📎 Puede seleccionar múltiples archivos | Formatos: PDF, DWG, DXF, JPG, PNG, DOC, DOCX, XLS, XLSX
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <?php if ($proyecto_editar): ?>
                        <button type="submit" name="actualizar_proyecto" class="btn btn-primary">💾 Actualizar Proyecto</button>
                        <a href="arquitectura.php" class="btn btn-secondary">✕ Cancelar</a>
                    <?php else: ?>
                        <button type="submit" name="agregar_proyecto" class="btn btn-primary">✓ Agregar Proyecto</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

<div class="form-card">
    <h2>📂 Proyectos Registrados</h2>
    
    <?php if (count($proyectos) > 0): ?>
        <!-- BUSCADOR -->
        <div class="search-section">
            <div class="search-container">
                <div class="search-input-wrapper">
                    <input 
                        type="text" 
                        id="searchInput" 
                        class="search-input" 
                        placeholder="🔍 Buscar por nombre de proyecto, ubicación, descripción..."
                        autocomplete="off"
                    >
                    <button class="clear-search" id="clearSearch" title="Limpiar búsqueda">✕</button>
                    <span class="search-icon">🔍</span>
                </div>
                <div class="search-stats" id="searchStats">
                    📊 Total: <?php echo count($proyectos); ?> proyectos
                </div>
            </div>
        </div>

        <div class="proyectos-grid" id="proyectosGrid">
            <?php foreach ($proyectos as $proyecto): ?>
                <?php
                $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM archivos_proyecto WHERE proyecto_id = ?");
                $stmt_count->execute([$proyecto['id']]);
                $total_archivos = $stmt_count->fetchColumn();
                ?>
                <div class="proyecto-card" 
                     data-nombre="<?php echo strtolower(htmlspecialchars($proyecto['nombre_proyecto'])); ?>"
                     data-departamento="<?php echo strtolower(htmlspecialchars($proyecto['departamento'])); ?>"
                     data-provincia="<?php echo strtolower(htmlspecialchars($proyecto['provincia'])); ?>"
                     data-distrito="<?php echo strtolower(htmlspecialchars($proyecto['distrito'])); ?>"
                     data-anexo="<?php echo strtolower(htmlspecialchars($proyecto['anexo'])); ?>"
                     data-paraje="<?php echo strtolower(htmlspecialchars($proyecto['paraje'])); ?>"
                     data-descripcion="<?php echo strtolower(htmlspecialchars($proyecto['descripcion'])); ?>"
                     data-estado="<?php echo strtolower($proyecto['estado_proyecto']); ?>">
                    
                    <div class="proyecto-header">
                        <h3 class="proyecto-nombre-title"><?php echo htmlspecialchars($proyecto['nombre_proyecto']); ?></h3>
                        <div class="proyecto-stats">
                            <div class="stat-badge">
                                <span>📏</span> <?php echo number_format($proyecto['metraje'], 2); ?> m²
                            </div>
                            <?php if ($proyecto['levantamiento']): ?>
                            <div class="stat-badge">
                                <span>📐</span> <?php echo number_format($proyecto['levantamiento'], 2); ?> m²
                            </div>
                            <?php endif; ?>
                            <div class="stat-badge">
                                <span>📎</span> <?php echo $total_archivos + 1; ?> archivos
                            </div>
                            <div class="stat-badge">
                                <span>📊</span> <?php 
                                    $estados = ['inicio' => 'Inicio', 'vigente' => 'Vigente', 'liquidado' => 'Liquidado', 'otros' => 'Otros'];
                                    echo $estados[$proyecto['estado_proyecto']]; 
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="proyecto-body">
                        <?php if ($proyecto['departamento'] || $proyecto['provincia'] || $proyecto['distrito']): ?>
                        <div class="proyecto-ubicacion">
                            <?php if ($proyecto['departamento']): ?>
                            <div class="proyecto-ubicacion-item">
                                <span>🏛️ Departamento:</span>
                                <strong class="proyecto-departamento"><?php echo htmlspecialchars($proyecto['departamento']); ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if ($proyecto['provincia']): ?>
                            <div class="proyecto-ubicacion-item">
                                <span>🏘️ Provincia:</span>
                                <strong class="proyecto-provincia"><?php echo htmlspecialchars($proyecto['provincia']); ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if ($proyecto['distrito']): ?>
                            <div class="proyecto-ubicacion-item">
                                <span>🏠 Distrito:</span>
                                <strong class="proyecto-distrito"><?php echo htmlspecialchars($proyecto['distrito']); ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if ($proyecto['anexo']): ?>
                            <div class="proyecto-ubicacion-item">
                                <span>📍 Anexo:</span>
                                <strong class="proyecto-anexo"><?php echo htmlspecialchars($proyecto['anexo']); ?></strong>
                            </div>
                            <?php endif; ?>
                            <?php if ($proyecto['paraje']): ?>
                            <div class="proyecto-ubicacion-item">
                                <span>🗺️ Paraje:</span>
                                <strong class="proyecto-paraje"><?php echo htmlspecialchars($proyecto['paraje']); ?></strong>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($proyecto['enlace_maps']): ?>
                        <div style="margin: 15px 0;">
                            <a href="<?php echo htmlspecialchars($proyecto['enlace_maps']); ?>" target="_blank" class="btn btn-download" style="width: 100%; justify-content: center;">
                                🗺️ Ver en Google Maps
                            </a>
                        </div>
                        <?php endif; ?>
                        <p class="proyecto-descripcion-text">
                            <?php echo htmlspecialchars($proyecto['descripcion']); ?>
                        </p>
                        <div class="proyecto-info">
                            <div class="proyecto-fecha">
                                <span>📅</span> <?php echo date('d/m/Y H:i', strtotime($proyecto['fecha_registro'])); ?>
                            </div>
                            <div class="proyecto-actions">
                                <a href="javascript:void(0)" onclick="mostrarArchivos(<?php echo $proyecto['id']; ?>)" class="btn btn-view">
                                    👁️ Ver Archivos
                                </a>
                                <a href="?editar=<?php echo $proyecto['id']; ?>" class="btn btn-edit">
                                    ✏️ Editar
                                </a>
                                <a href="?eliminar=<?php echo $proyecto['id']; ?>" class="btn btn-danger" onclick="return confirm('⚠️ ¿Está seguro de eliminar este proyecto?\n\nEsta acción eliminará el proyecto y todos sus archivos.')">
                                    🗑️ Eliminar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="no-results" id="noResults" style="display: none;">
            <div class="no-results-icon">🔍</div>
            <h3>No se encontraron proyectos</h3>
            <p>No hay proyectos que coincidan con tu búsqueda. Intenta con otros términos.</p>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <svg fill="#ccc" viewBox="0 0 24 24">
                <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14zm-5.04-6.71l-2.75 3.54-1.96-2.36L6.5 17h11l-3.54-4.71z"/>
            </svg>
            <h3>No hay proyectos registrados</h3>
            <p>Comience agregando su primer proyecto arquitectónico utilizando el formulario superior</p>
        </div>
    <?php endif; ?>
</div>
    </div>

    <div id="modalArchivos" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitulo">📂 Archivos del Proyecto</h2>
                <span class="close" onclick="cerrarModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalContenido">
                <p style="text-align: center; padding: 40px;">Cargando archivos...</p>
            </div>
        </div>
    </div>

    <script>
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            }, 5000);
        });

        function mostrarArchivos(proyectoId) {
            const modal = document.getElementById('modalArchivos');
            const contenido = document.getElementById('modalContenido');
            
            modal.style.display = 'block';
            contenido.innerHTML = '<p style="text-align: center; padding: 40px;">⏳ Cargando archivos...</p>';
            
            fetch(`?ajax_archivos=${proyectoId}`)
                .then(response => response.json())
                .then(data => {
                    const titulo = document.getElementById('modalTitulo');
                    titulo.textContent = `📂 Archivos del Proyecto: ${data.nombre_proyecto}`;
                    
                    let html = '<div class="archivos-lista">';
                    
                    html += generarHTMLArchivo(
                        data.plano_principal,
                        'Plano Principal',
                        true,
                        proyectoId
                    );
                    
                    if (data.archivos_adicionales && data.archivos_adicionales.length > 0) {
                        data.archivos_adicionales.forEach(archivo => {
                            html += generarHTMLArchivo(
                                archivo.nombre_archivo,
                                archivo.nombre_original,
                                false,
                                proyectoId,
                                archivo.id,
                                archivo.tipo_archivo,
                                archivo.tamano
                            );
                        });
                    }
                    
                    html += '</div>';
                    
                    if (!data.archivos_adicionales || data.archivos_adicionales.length === 0) {
                        html += '<p style="text-align: center; color: #6c757d; margin-top: 20px;">Solo hay el archivo principal del proyecto</p>';
                    }
                    
                    contenido.innerHTML = html;
                })
                .catch(error => {
                    console.error('Error:', error);
                    contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">❌ Error al cargar los archivos</p>';
                });
        }

        function generarHTMLArchivo(nombreArchivo, nombreOriginal, esPrincipal, proyectoId, archivoId = null, tipoArchivo = null, tamano = null) {
            const extension = nombreArchivo.split('.').pop().toLowerCase();
            const icono = obtenerIconoArchivo(extension);
            const tamanoFormateado = tamano ? formatBytes(tamano) : '';
            
            let html = `
                <div class="archivo-item">
                    <div class="archivo-icono">${icono}</div>
                    <div class="archivo-nombre">${nombreOriginal}</div>
                    ${esPrincipal ? '<div style="color: #e8530e; font-weight: 600; font-size: 0.85em; margin-bottom: 10px;">⭐ Archivo Principal</div>' : ''}
                    <div class="archivo-info">
                        ${extension.toUpperCase()} ${tamanoFormateado ? '• ' + tamanoFormateado : ''}
                    </div>
                    <div class="archivo-actions">
                        <a href="uploads/${nombreArchivo}" target="_blank" class="btn btn-view">
                            👁️ Ver
                        </a>
                        <a href="uploads/${nombreArchivo}" download class="btn btn-download">
                            📥 Descargar
                        </a>
            `;
            
            if (!esPrincipal && archivoId) {
                html += `
                        <a href="?eliminar_archivo=${archivoId}" class="btn btn-danger" onclick="return confirm('¿Eliminar este archivo?')">
                            🗑️
                        </a>
                `;
            }
            
            html += `
                    </div>
                </div>
            `;
            
            return html;
        }

        function obtenerIconoArchivo(extension) {
            const iconos = {
                'pdf': '📄',
                'dwg': '📐',
                'dxf': '📐',
                'jpg': '🖼️',
                'jpeg': '🖼️',
                'png': '🖼️',
                'doc': '📝',
                'docx': '📝',
                'xls': '📊',
                'xlsx': '📊'
            };
            return iconos[extension] || '📎';
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function cerrarModal() {
            document.getElementById('modalArchivos').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modalArchivos');
            if (event.target == modal) {
                cerrarModal();
            }
        }

        document.getElementById('archivos_adicionales').addEventListener('change', function(e) {
            const count = e.target.files.length;
            if (count > 0) {
                console.log(`${count} archivo(s) seleccionado(s)`);
            }
        });
        // Datos de ubicaciones del Perú
const ubicaciones = {
    "Amazonas": {
        "Chachapoyas": ["Chachapoyas", "Asunción", "Balsas", "Cheto", "Chiliquin", "Chuquibamba"],
        "Bagua": ["Bagua", "Aramango", "Copallin", "El Parco", "Imaza", "La Peca"],
        "Bongará": ["Jumbilla", "Chisquilla", "Churuja", "Corosha", "Cuispes", "Florida"]
    },
    "Áncash": {
        "Huaraz": ["Huaraz", "Cochabamba", "Colcabamba", "Huanchay", "Independencia", "Jangas", "La Libertad"],
        "Aija": ["Aija", "Coris", "Huacllan", "La Merced", "Succha"],
        "Casma": ["Casma", "Buena Vista Alta", "Comandante Noel", "Yautan"]
    },
    "Apurímac": {
        "Abancay": ["Abancay", "Chacoche", "Circa", "Curahuasi", "Huanipaca", "Lambrama"],
        "Andahuaylas": ["Andahuaylas", "Andarapa", "Chiara", "Huancarama", "Huancaray"],
        "Antabamba": ["Antabamba", "El Oro", "Huaquirca", "Juan Espinoza Medrano"]
    },
    "Arequipa": {
        "Arequipa": ["Arequipa", "Alto Selva Alegre", "Cayma", "Cerro Colorado", "Characato", "Chiguata", "Jacobo Hunter", "José Luis Bustamante", "Mariano Melgar", "Miraflores", "Paucarpata", "Sachaca", "Sabandia", "Socabaya", "Tiabaya", "Uchumayo", "Yanahuara", "Yarabamba", "Yura"],
        "Camaná": ["Camaná", "José María Quimper", "Mariano Nicolás Valcárcel", "Mariscal Cáceres", "Nicolás de Pierola", "Ocoña", "Quilca", "Samuel Pastor"],
        "Caravelí": ["Caravelí", "Acarí", "Atico", "Atiquipa", "Bella Unión", "Cahuacho", "Chala", "Chaparra"]
    },
    "Ayacucho": {
        "Huamanga": ["Ayacucho", "Acocro", "Acos Vinchos", "Carmen Alto", "Chiara", "Ocros", "Pacaycasa", "Quinua", "San José de Ticllas", "San Juan Bautista", "Santiago de Pischa", "Socos", "Tambillo", "Vinchos", "Jesús Nazareno"],
        "Cangallo": ["Cangallo", "Chuschi", "Los Morochucos", "María Parado de Bellido", "Paras", "Totos"],
        "Huanta": ["Huanta", "Ayahuanco", "Huamanguilla", "Iguain", "Luricocha", "Santillana"]
    },
    "Cajamarca": {
        "Cajamarca": ["Cajamarca", "Asunción", "Chetilla", "Cospan", "Encañada", "Jesús", "Llacanora", "Los Baños del Inca", "Magdalena", "Matara", "Namora", "San Juan"],
        "Cajabamba": ["Cajabamba", "Cachachi", "Condebamba", "Sitacocha"],
        "Celendín": ["Celendín", "Chumuch", "Cortegana", "Huasmin", "Jorge Chávez", "José Gálvez"]
    },
    "Callao": {
        "Callao": ["Callao", "Bellavista", "Carmen de La Legua Reynoso", "La Perla", "La Punta", "Ventanilla", "Mi Perú"]
    },
    "Cusco": {
        "Cusco": ["Cusco", "Ccorca", "Poroy", "San Jerónimo", "San Sebastián", "Santiago", "Saylla", "Wanchaq"],
        "Acomayo": ["Acomayo", "Acopia", "Acos", "Mosoc Llacta", "Pomacanchi", "Rondocan", "Sangarara"],
        "Anta": ["Anta", "Ancahuasi", "Cachimayo", "Chinchaypujio", "Huarocondo", "Limatambo", "Mollepata", "Pucyura", "Zurite"]
    },
    "Huancavelica": {
        "Huancavelica": ["Huancavelica", "Acobambilla", "Acoria", "Conayca", "Cuenca", "Huachocolpa", "Huayllahuara"],
        "Acobamba": ["Acobamba", "Andabamba", "Anta", "Caja", "Marcas", "Paucara", "Pomacocha", "Rosario"],
        "Angaraes": ["Lircay", "Anchonga", "Callanmarca", "Ccochaccasa", "Chincho", "Congalla", "Huanca-Huanca"]
    },
    "Huánuco": {
        "Huánuco": ["Huánuco", "Amarilis", "Chinchao", "Churubamba", "Margos", "Quisqui", "San Francisco de Cayran", "San Pedro de Chaulan", "Santa María del Valle", "Yarumayo", "Pillco Marca", "Yacus", "San Pablo de Pillao"],
        "Ambo": ["Ambo", "Cayna", "Colpas", "Conchamarca", "Huacar", "San Francisco", "San Rafael", "Tomay Kichwa"],
        "Dos de Mayo": ["La Unión", "Chuquis", "Marías", "Pachas", "Quivilla", "Ripan", "Shunqui", "Sillapata", "Yanas"]
    },
    "Ica": {
        "Ica": ["Ica", "La Tinguiña", "Los Aquijes", "Ocucaje", "Pachacutec", "Parcona", "Pueblo Nuevo", "Salas", "San José de Los Molinos", "San Juan Bautista", "Santiago", "Subtanjalla", "Tate", "Yauca del Rosario"],
        "Chincha": ["Chincha Alta", "Alto Larán", "Chavín", "Chincha Baja", "El Carmen", "Grocio Prado", "Pueblo Nuevo", "San Juan de Yanac", "San Pedro de Huacarpana", "Sunampe", "Tambo de Mora"],
        "Nasca": ["Nasca", "Changuillo", "El Ingenio", "Marcona", "Vista Alegre"]
    },
    "Junín": {
        "Huancayo": ["Huancayo", "Carhuacallanga", "Chacapampa", "Chicche", "Chilca", "Chongos Alto", "Chupuro", "Colca", "Cullhuas", "El Tambo", "Huacrapuquio", "Hualhuas", "Huancan", "Huasicancha", "Huayucachi", "Ingenio", "Pariahuanca", "Pilcomayo", "Pucará", "Quichuay", "Quilcas", "San Agustín", "San Jerónimo de Tunán", "Saño", "Sapallanga", "Sicaya", "Santo Domingo de Acobamba", "Viques"],
        "Concepción": ["Concepción", "Aco", "Andamarca", "Chambará", "Cochas", "Comas", "Heroínas Toledo", "Manzanares", "Mariscal Castilla", "Matahuasi", "Mito", "Nueve de Julio", "Orcotuna", "San José de Quero", "Santa Rosa de Ocopa"],
        "Chanchamayo": ["Chanchamayo", "Perené", "Pichanaqui", "San Luis de Shuaro", "San Ramón", "Vitoc"],
        "Jauja": ["Jauja", "Acolla", "Apata", "Ataura", "Canchayllo", "Curicaca", "El Mantaro", "Huamali", "Huaripampa", "Huertas", "Janjaillo", "Julcán", "Leonor Ordóñez", "Llocllapampa", "Marco", "Masma", "Masma Chicche", "Molinos", "Monobamba", "Muqui", "Muquiyauyo", "Paca", "Paccha", "Pancan", "Parco", "Pomacancha", "Ricran", "San Lorenzo", "San Pedro de Chunan", "Sausa", "Sincos", "Tunan Marca", "Yauli", "Yauyos"],
        "Tarma": ["Tarma", "Acobamba", "Huaricolca", "Huasahuasi", "La Unión", "Palca", "Palcamayo", "San Pedro de Cajas", "Tapo"],
        "Satipo": ["Satipo", "Coviriali", "Llaylla", "Mazamari", "Pampa Hermosa", "Pangoa", "Río Negro", "Río Tambo", "Vizcatan del Ene"]
    },
    "La Libertad": {
        "Trujillo": ["Trujillo", "El Porvenir", "Florencia de Mora", "Huanchaco", "La Esperanza", "Laredo", "Moche", "Poroto", "Salaverry", "Simbal", "Victor Larco Herrera"],
        "Ascope": ["Ascope", "Casa Grande", "Chicama", "Chocope", "Magdalena de Cao", "Paijan", "Razuri", "Santiago de Cao"],
        "Chepén": ["Chepén", "Pacanga", "Pueblo Nuevo"]
    },
    "Lambayeque": {
        "Chiclayo": ["Chiclayo", "Cayaltí", "Chongoyape", "Eten", "Eten Puerto", "José Leonardo Ortiz", "La Victoria", "Lagunas", "Monsefú", "Nueva Arica", "Oyotún", "Pátapo", "Picsi", "Pimentel", "Pomalca", "Pucalá", "Reque", "Santa Rosa", "Saña", "Tumán"],
        "Ferreñafe": ["Ferreñafe", "Cañaris", "Incahuasi", "Manuel Antonio Mesones Muro", "Pitipo", "Pueblo Nuevo"],
        "Lambayeque": ["Lambayeque", "Chochope", "Illimo", "Jayanca", "Mochumi", "Morrope", "Motupe", "Olmos", "Pacora", "Salas", "San José", "Tucume"]
    },
    "Lima": {
        "Lima": ["Lima", "Ancón", "Ate", "Barranco", "Breña", "Carabayllo", "Chaclacayo", "Chorrillos", "Cieneguilla", "Comas", "El Agustino", "Independencia", "Jesús María", "La Molina", "La Victoria", "Lince", "Los Olivos", "Lurigancho", "Lurín", "Magdalena del Mar", "Miraflores", "Pachacamac", "Pucusana", "Pueblo Libre", "Puente Piedra", "Punta Hermosa", "Punta Negra", "Rímac", "San Bartolo", "San Borja", "San Isidro", "San Juan de Lurigancho", "San Juan de Miraflores", "San Luis", "San Martín de Porres", "San Miguel", "Santa Anita", "Santa María del Mar", "Santa Rosa", "Santiago de Surco", "Surquillo", "Villa El Salvador", "Villa María del Triunfo"],
        "Barranca": ["Barranca", "Paramonga", "Pativilca", "Supe", "Supe Puerto"],
        "Cajatambo": ["Cajatambo", "Copa", "Gorgor", "Huancapon", "Manas"],
        "Canta": ["Canta", "Arahuay", "Huamantanga", "Huaros", "Lachaqui", "San Buenaventura", "Santa Rosa de Quives"],
        "Cañete": ["San Vicente de Cañete", "Asia", "Calango", "Cerro Azul", "Chilca", "Coayllo", "Imperial", "Lunahuana", "Mala", "Nuevo Imperial", "Pacaran", "Quilmana", "San Antonio", "San Luis", "Santa Cruz de Flores", "Zuñiga"],
        "Huaral": ["Huaral", "Atavillos Alto", "Atavillos Bajo", "Aucallama", "Chancay", "Ihuari", "Lampian", "Pacaraos", "San Miguel de Acos", "Santa Cruz de Andamarca", "Sumbilca", "Veintisiete de Noviembre"],
        "Huarochirí": ["Matucana", "Antioquia", "Callahuanca", "Carampoma", "Chicla", "Cuenca", "Huachupampa", "Huanza", "Huarochirí", "Lahuaytambo", "Langa", "Laraos", "Mariatana", "Ricardo Palma", "San Andrés de Tupicocha", "San Antonio", "San Bartolomé", "San Damian", "San Juan de Iris", "San Juan de Tantaranche", "San Lorenzo de Quinti", "San Mateo", "San Mateo de Otao", "San Pedro de Casta", "San Pedro de Huancayre", "Sangallaya", "Santa Cruz de Cocachacra", "Santa Eulalia", "Santiago de Anchucaya", "Santiago de Tuna", "Santo Domingo de Los Olleros", "Surco"],
        "Huaura": ["Huacho", "Ambar", "Caleta de Carquin", "Checras", "Hualmay", "Huaura", "Leoncio Prado", "Paccho", "Santa Leonor", "Santa María", "Sayan", "Vegueta"]
    },
    "Loreto": {
        "Maynas": ["Iquitos", "Alto Nanay", "Fernando Lores", "Indiana", "Las Amazonas", "Mazan", "Napo", "Punchana", "Putumayo", "San Juan Bautista", "Torres Causana", "Belen"],
        "Alto Amazonas": ["Yurimaguas", "Balsapuerto", "Jeberos", "Lagunas", "Santa Cruz", "Teniente Cesar López Rojas"],
        "Loreto": ["Nauta", "Parinari", "Tigre", "Trompeteros", "Urarinas"]
    },
    "Madre de Dios": {
        "Tambopata": ["Tambopata", "Inambari", "Las Piedras", "Laberinto"],
        "Manu": ["Manu", "Fitzcarrald", "Madre de Dios", "Huepetuhe"],
        "Tahuamanu": ["Iñapari", "Iberia", "Tahuamanu"]
    },
    "Moquegua": {
        "Mariscal Nieto": ["Moquegua", "Carumas", "Cuchumbaya", "Samegua", "San Cristobal", "Torata"],
        "General Sánchez Cerro": ["Omate", "Chojata", "Coalaque", "Ichuña", "La Capilla", "Lloque", "Matalaque", "Puquina", "Quinistaquillas", "Ubinas", "Yunga"],
        "Ilo": ["Ilo", "El Algarrobal", "Pacocha"]
    },
    "Pasco": {
        "Pasco": ["Chaupimarca", "Huachon", "Huariaca", "Huayllay", "Ninacaca", "Pallanchacra", "Paucartambo", "San Francisco de Asis de Yarusyacan", "Simon Bolivar", "Ticlacayan", "Tinyahuarco", "Vicco", "Yanacancha"],
        "Daniel Alcides Carrión": ["Yanahuanca", "Chacayan", "Goyllarisquizga", "Paucar", "San Pedro de Pillao", "Santa Ana de Tusi", "Tapuc", "Vilcabamba"],
        "Oxapampa": ["Oxapampa", "Chontabamba", "Huancabamba", "Palcazu", "Pozuzo", "Puerto Bermudez", "Villa Rica", "Constitucion"]
    },
    "Piura": {
        "Piura": ["Piura", "Castilla", "Catacaos", "Cura Mori", "El Tallan", "La Arena", "La Unión", "Las Lomas", "Tambo Grande", "Veintiseis de Octubre"],
        "Ayabaca": ["Ayabaca", "Frias", "Jilili", "Lagunas", "Montero", "Pacaipampa", "Paimas", "Sapillica", "Sicchez", "Suyo"],
        "Huancabamba": ["Huancabamba", "Canchaque", "El Carmen de La Frontera", "Huarmaca", "Lalaquiz", "San Miguel de El Faique", "Sondor", "Sondorillo"],
        "Morropón": ["Chulucanas", "Buenos Aires", "Chalaco", "La Matanza", "Morropon", "Salitral", "San Juan de Bigote", "Santa Catalina de Mossa", "Santo Domingo", "Yamango"],
        "Paita": ["Paita", "Amotape", "Arenal", "Colan", "La Huaca", "Tamarindo", "Vichayal"],
        "Sullana": ["Sullana", "Bellavista", "Ignacio Escudero", "Lancones", "Marcavelica", "Miguel Checa", "Querecotillo", "Salitral"],
        "Talara": ["Pariñas", "El Alto", "La Brea", "Lobitos", "Los Organos", "Mancora"],
        "Sechura": ["Sechura", "Bellavista de La Unión", "Bernal", "Cristo Nos Valga", "Vice", "Rinconada Llicuar"]
    },
    "Puno": {
        "Puno": ["Puno", "Acora", "Amantani", "Atuncolla", "Capachica", "Chucuito", "Coata", "Huata", "Mañazo", "Paucarcolla", "Pichacani", "Plateria", "San Antonio", "Tiquillaca", "Vilque"],
        "Azángaro": ["Azángaro", "Achaya", "Arapa", "Asillo", "Caminaca", "Chupa", "José Domingo Choquehuanca", "Muñani", "Potoni", "Saman", "San Anton", "San José", "San Juan de Salinas", "Santiago de Pupuja", "Tirapata"],
        "Carabaya": ["Macusani", "Ajoyani", "Ayapata", "Coasa", "Corani", "Crucero", "Ituata", "Ollachea", "San Gaban", "Usicayos"]
    },
    "San Martín": {
        "Moyobamba": ["Moyobamba", "Calzada", "Habana", "Jepelacio", "Soritor", "Yantalo"],
        "Bellavista": ["Bellavista", "Alto Biavo", "Bajo Biavo", "Huallaga", "San Pablo", "San Rafael"],
        "El Dorado": ["San José de Sisa", "Agua Blanca", "San Martín", "Santa Rosa", "Shatoja"]
    },
    "Tacna": {
        "Tacna": ["Tacna", "Alto de La Alianza", "Calana", "Ciudad Nueva", "Inclan", "Pachia", "Palca", "Pocollay", "Sama", "Coronel Gregorio Albarracin Lanchipa"],
        "Candarave": ["Candarave", "Cairani", "Camilaca", "Curibaya", "Huanuara", "Quilahuani"],
        "Jorge Basadre": ["Locumba", "Ilabaya", "Ite"],
        "Tarata": ["Tarata", "Chucatamani", "Estique", "Estique-Pampa", "Sitajara", "Susapaya", "Tarucachi", "Ticaco"]
    },
    "Tumbes": {
        "Tumbes": ["Tumbes", "Corrales", "La Cruz", "Pampas de Hospital", "San Jacinto", "San Juan de La Virgen"],
        "Contralmirante Villar": ["Zorritos", "Casitas", "Canoas de Punta Sal"],
        "Zarumilla": ["Zarumilla", "Aguas Verdes", "Matapalo", "Papayal"]
    },
    "Ucayali": {
        "Coronel Portillo": ["Calleria", "Campoverde", "Iparia", "Masisea", "Yarinacocha", "Nueva Requena", "Manantay"],
        "Atalaya": ["Raymondi", "Sepahua", "Tahuania", "Yurua"],
        "Padre Abad": ["Padre Abad", "Irazola", "Curimana", "Neshuya"],
        "Purús": ["Purús"]
    }
};

// Cargar departamentos al iniciar
window.addEventListener('DOMContentLoaded', function() {
    const selectDepartamento = document.getElementById('departamento');
    const valorActual = selectDepartamento.dataset.value || '<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar["departamento"]) : ""; ?>';
    
    Object.keys(ubicaciones).sort().forEach(depto => {
        const option = document.createElement('option');
        option.value = depto;
        option.textContent = depto;
        if (depto === valorActual) option.selected = true;
        selectDepartamento.appendChild(option);
    });
    
    if (valorActual) {
        cargarProvincias();
    }
});

function cargarProvincias() {
    const departamento = document.getElementById('departamento').value;
    const selectProvincia = document.getElementById('provincia');
    const selectDistrito = document.getElementById('distrito');
    const valorActualProvincia = '<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar["provincia"]) : ""; ?>';
    
    selectProvincia.innerHTML = '<option value="">Seleccione provincia</option>';
    selectDistrito.innerHTML = '<option value="">Primero seleccione provincia</option>';
    selectDistrito.disabled = true;
    
    if (departamento && ubicaciones[departamento]) {
        selectProvincia.disabled = false;
        Object.keys(ubicaciones[departamento]).sort().forEach(prov => {
            const option = document.createElement('option');
            option.value = prov;
            option.textContent = prov;
            if (prov === valorActualProvincia) option.selected = true;
            selectProvincia.appendChild(option);
        });
        
        if (valorActualProvincia) {
            cargarDistritos();
        }
    } else {
        selectProvincia.disabled = true;
    }
}

function cargarDistritos() {
    const departamento = document.getElementById('departamento').value;
    const provincia = document.getElementById('provincia').value;
    const selectDistrito = document.getElementById('distrito');
    const valorActualDistrito = '<?php echo $proyecto_editar ? htmlspecialchars($proyecto_editar["distrito"]) : ""; ?>';
    
    selectDistrito.innerHTML = '<option value="">Seleccione distrito</option>';
    
    if (departamento && provincia && ubicaciones[departamento] && ubicaciones[departamento][provincia]) {
        selectDistrito.disabled = false;
        ubicaciones[departamento][provincia].sort().forEach(dist => {
            const option = document.createElement('option');
            option.value = dist;
            option.textContent = dist;
            if (dist === valorActualDistrito) option.selected = true;
            selectDistrito.appendChild(option);
        });
    } else {
        selectDistrito.disabled = true;
    }
}
const searchInput = document.getElementById('searchInput');
const clearSearch = document.getElementById('clearSearch');
const searchStats = document.getElementById('searchStats');
const proyectosGrid = document.getElementById('proyectosGrid');
const noResults = document.getElementById('noResults');
const totalProyectos = <?php echo count($proyectos); ?>;

if (searchInput) {
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        
        // Mostrar/ocultar botón de limpiar
        if (searchTerm.length > 0) {
            clearSearch.classList.add('active');
        } else {
            clearSearch.classList.remove('active');
        }
        
        filterProjects(searchTerm);
    });
    
    clearSearch.addEventListener('click', function() {
        searchInput.value = '';
        clearSearch.classList.remove('active');
        filterProjects('');
        searchInput.focus();
    });
}

function filterProjects(searchTerm) {
    const cards = document.querySelectorAll('.proyecto-card');
    let visibleCount = 0;
    
    cards.forEach(card => {
        if (searchTerm === '') {
            card.style.display = 'block';
            removeHighlights(card);
            visibleCount++;
        } else {
            const nombre = card.dataset.nombre || '';
            const departamento = card.dataset.departamento || '';
            const provincia = card.dataset.provincia || '';
            const distrito = card.dataset.distrito || '';
            const anexo = card.dataset.anexo || '';
            const paraje = card.dataset.paraje || '';
            const descripcion = card.dataset.descripcion || '';
            const estado = card.dataset.estado || '';
            
            const matches = 
                nombre.includes(searchTerm) ||
                departamento.includes(searchTerm) ||
                provincia.includes(searchTerm) ||
                distrito.includes(searchTerm) ||
                anexo.includes(searchTerm) ||
                paraje.includes(searchTerm) ||
                descripcion.includes(searchTerm) ||
                estado.includes(searchTerm);
            
            if (matches) {
                card.style.display = 'block';
                highlightMatches(card, searchTerm);
                visibleCount++;
            } else {
                card.style.display = 'none';
                removeHighlights(card);
            }
        }
    });
    
    // Actualizar estadísticas
    if (searchTerm === '') {
        searchStats.innerHTML = `📊 Total: ${totalProyectos} proyectos`;
        proyectosGrid.style.display = 'grid';
        noResults.style.display = 'none';
    } else {
        if (visibleCount > 0) {
            searchStats.innerHTML = `🔍 Encontrados: ${visibleCount} de ${totalProyectos} proyectos`;
            proyectosGrid.style.display = 'grid';
            noResults.style.display = 'none';
        } else {
            searchStats.innerHTML = `❌ 0 resultados de ${totalProyectos} proyectos`;
            proyectosGrid.style.display = 'none';
            noResults.style.display = 'block';
        }
    }
}

function highlightMatches(card, searchTerm) {
    removeHighlights(card);
    
    const elementos = [
        card.querySelector('.proyecto-nombre-title'),
        card.querySelector('.proyecto-departamento'),
        card.querySelector('.proyecto-provincia'),
        card.querySelector('.proyecto-distrito'),
        card.querySelector('.proyecto-anexo'),
        card.querySelector('.proyecto-paraje'),
        card.querySelector('.proyecto-descripcion-text')
    ];
    
    elementos.forEach(elemento => {
        if (elemento && elemento.textContent) {
            const texto = elemento.textContent;
            const regex = new RegExp(`(${searchTerm})`, 'gi');
            const textoResaltado = texto.replace(regex, '<span class="highlight">$1</span>');
            elemento.innerHTML = textoResaltado;
        }
    });
}

function removeHighlights(card) {
    const elementos = [
        card.querySelector('.proyecto-nombre-title'),
        card.querySelector('.proyecto-departamento'),
        card.querySelector('.proyecto-provincia'),
        card.querySelector('.proyecto-distrito'),
        card.querySelector('.proyecto-anexo'),
        card.querySelector('.proyecto-paraje'),
        card.querySelector('.proyecto-descripcion-text')
    ];
    
    elementos.forEach(elemento => {
        if (elemento) {
            const texto = elemento.textContent;
            elemento.textContent = texto;
        }
    });
}
    </script>
</body>
</html>