<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de la base de datos
$servidor = 'localhost';
$usuario = 'u188616411_prueba2';
$password = 'Prueba2_2025@';
$bd = 'u188616411_prueba2';

$conn = new mysqli($servidor, $usuario, $password, $bd);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Crear tablas
$sql_departamentos = "CREATE TABLE IF NOT EXISTS departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_departamentos);

$sql_subdepartamentos = "CREATE TABLE IF NOT EXISTS subdepartamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    departamento_id INT NOT NULL,
    descripcion TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departamento_id) REFERENCES departamentos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subdepto (nombre, departamento_id)
)";
$conn->query($sql_subdepartamentos);

$sql_areas = "CREATE TABLE IF NOT EXISTS areas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    subdepartamento_id INT NOT NULL,
    descripcion TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subdepartamento_id) REFERENCES subdepartamentos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_area (nombre, subdepartamento_id)
)";
$conn->query($sql_areas);

$mensaje = '';
$tipo_mensaje = '';

// ============= PROCESAR DEPARTAMENTOS =============
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_departamento'])) {
    $nombre = $conn->real_escape_string($_POST['nombre_depto']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_depto']);
    
    $sql = "INSERT INTO departamentos (nombre, descripcion) VALUES ('$nombre', '$descripcion')";
    if ($conn->query($sql)) {
        $mensaje = "Departamento agregado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error: " . $conn->error;
        $tipo_mensaje = "error";
    }
}

if (isset($_GET['eliminar_depto'])) {
    $id = intval($_GET['eliminar_depto']);
    if ($conn->query("DELETE FROM departamentos WHERE id = $id")) {
        $mensaje = "Departamento eliminado";
        $tipo_mensaje = "success";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_departamento'])) {
    $id = intval($_POST['id_depto']);
    $nombre = $conn->real_escape_string($_POST['nombre_depto']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_depto']);
    
    $sql = "UPDATE departamentos SET nombre = '$nombre', descripcion = '$descripcion' WHERE id = $id";
    if ($conn->query($sql)) {
        $mensaje = "Departamento actualizado";
        $tipo_mensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
        exit();
    }
}

// ============= PROCESAR SUBDEPARTAMENTOS =============
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_subdepartamento'])) {
    $nombre = $conn->real_escape_string($_POST['nombre_subdepto']);
    $depto_id = intval($_POST['departamento_id']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_subdepto']);
    
    $sql = "INSERT INTO subdepartamentos (nombre, departamento_id, descripcion) VALUES ('$nombre', $depto_id, '$descripcion')";
    if ($conn->query($sql)) {
        $mensaje = "Subdepartamento agregado exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error: " . $conn->error;
        $tipo_mensaje = "error";
    }
}

if (isset($_GET['eliminar_subdepto'])) {
    $id = intval($_GET['eliminar_subdepto']);
    if ($conn->query("DELETE FROM subdepartamentos WHERE id = $id")) {
        $mensaje = "Subdepartamento eliminado";
        $tipo_mensaje = "success";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_subdepartamento'])) {
    $id = intval($_POST['id_subdepto']);
    $nombre = $conn->real_escape_string($_POST['nombre_subdepto']);
    $depto_id = intval($_POST['departamento_id']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_subdepto']);
    
    $sql = "UPDATE subdepartamentos SET nombre = '$nombre', departamento_id = $depto_id, descripcion = '$descripcion' WHERE id = $id";
    if ($conn->query($sql)) {
        $mensaje = "Subdepartamento actualizado";
        $tipo_mensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
        exit();
    }
}

// ============= PROCESAR ÁREAS =============
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_area'])) {
    $nombre = $conn->real_escape_string($_POST['nombre_area']);
    $subdepto_id = intval($_POST['subdepartamento_id']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_area']);
    
    $sql = "INSERT INTO areas (nombre, subdepartamento_id, descripcion) VALUES ('$nombre', $subdepto_id, '$descripcion')";
    if ($conn->query($sql)) {
        $mensaje = "Área agregada exitosamente";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error: " . $conn->error;
        $tipo_mensaje = "error";
    }
}

if (isset($_GET['eliminar_area'])) {
    $id = intval($_GET['eliminar_area']);
    if ($conn->query("DELETE FROM areas WHERE id = $id")) {
        $mensaje = "Área eliminada";
        $tipo_mensaje = "success";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_area'])) {
    $id = intval($_POST['id_area']);
    $nombre = $conn->real_escape_string($_POST['nombre_area']);
    $subdepto_id = intval($_POST['subdepartamento_id']);
    $descripcion = $conn->real_escape_string($_POST['descripcion_area']);
    
    $sql = "UPDATE areas SET nombre = '$nombre', subdepartamento_id = $subdepto_id, descripcion = '$descripcion' WHERE id = $id";
    if ($conn->query($sql)) {
        $mensaje = "Área actualizada";
        $tipo_mensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
        exit();
    }
}

// Obtener datos para editar
$depto_editar = null;
$subdepto_editar = null;
$area_editar = null;

if (isset($_GET['editar_depto'])) {
    $id = intval($_GET['editar_depto']);
    $resultado = $conn->query("SELECT * FROM departamentos WHERE id = $id");
    $depto_editar = $resultado->fetch_assoc();
}

if (isset($_GET['editar_subdepto'])) {
    $id = intval($_GET['editar_subdepto']);
    $resultado = $conn->query("SELECT * FROM subdepartamentos WHERE id = $id");
    $subdepto_editar = $resultado->fetch_assoc();
}

if (isset($_GET['editar_area'])) {
    $id = intval($_GET['editar_area']);
    $resultado = $conn->query("SELECT * FROM areas WHERE id = $id");
    $area_editar = $resultado->fetch_assoc();
}

// Mensajes de URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
    $tipo_mensaje = isset($_GET['tipo']) ? $_GET['tipo'] : 'success';
}

// Obtener todos los datos
$departamentos = $conn->query("SELECT * FROM departamentos ORDER BY nombre");
$subdepartamentos = $conn->query("SELECT s.*, d.nombre as depto_nombre FROM subdepartamentos s 
                                  LEFT JOIN departamentos d ON s.departamento_id = d.id 
                                  ORDER BY d.nombre, s.nombre");
$areas = $conn->query("SELECT a.*, s.nombre as subdepto_nombre, d.nombre as depto_nombre 
                       FROM areas a 
                       LEFT JOIN subdepartamentos s ON a.subdepartamento_id = s.id 
                       LEFT JOIN departamentos d ON s.departamento_id = d.id 
                       ORDER BY d.nombre, s.nombre, a.nombre");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Estructura Organizacional - Inmobiliaria Beatriz Campos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap');

        :root {
            --primary: #E91E8C;
            --primary-dark: #C0156E;
            --primary-light: #FDEEF6;
            --secondary: #4A1A57;
            --bg-page: #FAFAFC;
            --bg-card: #FFFFFF;
            --bg-subtle: #F5F5F8;
            --border: #E7E7EF;
            --text-primary: #1A1A2E;
            --text-secondary: #6B7280;
            --text-tertiary: #9CA3AF;
            --success: #059669;
            --danger: #DC2626;
            --shadow-xs: 0 1px 2px rgba(16,24,40,0.05);
            --shadow-sm: 0 1px 3px rgba(16,24,40,0.07), 0 1px 2px rgba(16,24,40,0.04);
            --shadow-md: 0 4px 14px rgba(16,24,40,0.09);
            --radius: 12px;
            --radius-sm: 8px;
            --radius-xl: 20px;
            --space-1: 8px;
            --space-2: 16px;
            --space-3: 24px;
            --space-4: 32px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html { scroll-behavior: smooth; }

        :focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        body {
            font-family: 'Montserrat', -apple-system, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-page);
            color: var(--text-primary);
        }

        h1, h2, h3, h4, h5, h6 {
            font-weight: 700;
            color: var(--text-primary);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: var(--space-3);
        }

        /* ===== HEADER ===== */
        .page-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: var(--space-2);
            margin-bottom: var(--space-3);
            padding-bottom: var(--space-2);
            border-bottom: 1px solid var(--border);
        }

        .page-header-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-secondary);
            text-decoration: none;
            margin-bottom: 8px;
        }

        .page-header-back:hover { color: var(--primary-dark); }

        .page-header-eyebrow {
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--primary-dark);
            margin-bottom: 6px;
        }

        .page-header-title {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .page-header-title i { color: var(--primary); font-size: 1.5rem; }

        .page-header-desc {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 6px;
        }

        .page-header-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* ===== TABS ===== */
        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: var(--space-3);
            flex-wrap: wrap;
        }

        .tab-button {
            padding: 9px 18px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            border-radius: 999px;
            font-size: 0.8125rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .tab-button:hover:not(.active) {
            border-color: var(--primary);
            color: var(--primary-dark);
            background: var(--primary-light);
        }

        .tab-button.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            box-shadow: var(--shadow-xs);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .mensaje {
            padding: 12px 18px;
            margin-bottom: var(--space-2);
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 0.875rem;
            animation: slideDown 0.3s ease;
            box-shadow: var(--shadow-xs);
        }

        .mensaje.success {
            background: rgba(5,150,105,0.08);
            color: #047850;
            border: 1px solid rgba(5,150,105,0.3);
        }

        .mensaje.error {
            background: rgba(220,38,38,0.08);
            color: #b91c1c;
            border: 1px solid rgba(220,38,38,0.3);
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ===== SECCIÓN EN DOS COLUMNAS: formulario + lista ===== */
        .section-wrapper {
            display: grid;
            grid-template-columns: 1fr 1.6fr;
            gap: var(--space-3);
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xs);
            padding: var(--space-3);
            margin-bottom: var(--space-3);
        }

        .card-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: var(--space-2);
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-title i { color: var(--primary); font-size: 0.95rem; }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: var(--space-2);
            margin-bottom: var(--space-2);
        }

        .form-group {
            margin-bottom: var(--space-2);
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 0.8125rem;
            color: var(--text-secondary);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 0.8125rem;
            font-family: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            background: var(--bg-card);
            color: var(--text-primary);
        }

        .form-group input { height: 38px; }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.12);
        }

        /* ===== BOTONES ===== */
        .btn {
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 0.8125rem;
            padding: 0.6rem 1.15rem;
            border: 1px solid transparent;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-secondary {
            background: #fff;
            border: 1px solid var(--border);
            color: var(--text-secondary);
        }

        .btn-secondary:hover {
            background: var(--bg-subtle);
            color: var(--text-primary);
        }

        .btn-danger {
            background: rgba(220,38,38,0.9);
            color: white;
            padding: 6px 12px;
            font-size: 0.75rem;
        }

        .btn-danger:hover {
            background: var(--danger);
        }

        .btn-edit {
            background: var(--secondary);
            color: white;
            padding: 6px 12px;
            font-size: 0.75rem;
        }

        .btn-edit:hover {
            background: #360f40;
        }

        /* ===== TABLA ===== */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        thead {
            background: var(--bg-subtle);
        }

        thead th {
            padding: 10px 12px;
            text-align: left;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            font-size: 0.68rem;
            color: var(--text-tertiary);
        }

        tbody td {
            padding: 12px;
            color: var(--text-primary);
            font-size: 0.8125rem;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            background: var(--bg-card);
        }

        tbody td:first-child { border-left: 1px solid var(--border); border-radius: var(--radius-sm) 0 0 var(--radius-sm); }
        tbody td:last-child { border-right: 1px solid var(--border); border-radius: 0 var(--radius-sm) var(--radius-sm) 0; }

        tbody tr:hover td {
            background: var(--bg-subtle);
        }

        .actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            background: var(--primary-light);
            color: var(--primary-dark);
            white-space: nowrap;
        }

        .badge-subdepto { background: rgba(69,182,254,0.15); color: #1976d2; }

        .cancelar-edicion {
            margin-left: 10px;
        }

        @media (max-width: 1024px) {
            .section-wrapper { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .container { padding: var(--space-2); }
            .page-header-title { font-size: 1.4rem; }

            .form-row {
                grid-template-columns: 1fr;
            }

            .tabs {
                flex-direction: column;
            }

            .tab-button {
                width: 100%;
                justify-content: center;
            }

            table { border-spacing: 0; }
            thead { display: none; }
            table, tbody, tr, td { display: block; width: 100%; }
            tbody tr { margin-bottom: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 10px 12px; background: var(--bg-card); }
            tbody td { padding: 6px 0; border: none !important; border-radius: 0 !important; background: transparent !important; }
            tbody td::before {
                content: attr(data-label);
                display: block;
                font-size: 0.65rem;
                font-weight: 700;
                text-transform: uppercase;
                color: var(--text-tertiary);
                margin-bottom: 2px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <div>
                <a href="colaboradores.php" class="page-header-back"><i class="fas fa-arrow-left"></i> Planilla</a>
                <div class="page-header-eyebrow">Recursos Humanos</div>
                <h1 class="page-header-title"><i class="fas fa-sitemap"></i> Estructura Organizacional</h1>
                <p class="page-header-desc">Administra departamentos, subdepartamentos y áreas de la inmobiliaria.</p>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab-button active" onclick="openTab('departamentos')">
                <i class="fas fa-building"></i> Departamentos
            </button>
            <button class="tab-button" onclick="openTab('subdepartamentos')">
                <i class="fas fa-folder-tree"></i> Subdepartamentos
            </button>
            <button class="tab-button" onclick="openTab('areas')">
                <i class="fas fa-layer-group"></i> Áreas
            </button>
        </div>

        <!-- TAB DEPARTAMENTOS -->
        <div id="departamentos" class="tab-content active">
            <div class="section-wrapper">
            <div class="card">
                <h2 class="card-title">
                    <i class="fas <?php echo $depto_editar ? 'fa-pen' : 'fa-plus'; ?>"></i>
                    <?php echo $depto_editar ? 'Editar Departamento' : 'Agregar Departamento'; ?>
                </h2>

                <form method="POST">
                    <?php if ($depto_editar): ?>
                        <input type="hidden" name="id_depto" value="<?php echo $depto_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre_depto">Nombre del Departamento *</label>
                            <input type="text" id="nombre_depto" name="nombre_depto"
                                   value="<?php echo $depto_editar ? htmlspecialchars($depto_editar['nombre']) : ''; ?>"
                                   placeholder="Ej: Recursos Humanos, Ventas, Marketing" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="descripcion_depto">Descripción</label>
                        <textarea id="descripcion_depto" name="descripcion_depto"
                                  placeholder="Descripción del departamento..."><?php echo $depto_editar ? htmlspecialchars($depto_editar['descripcion']) : ''; ?></textarea>
                    </div>

                    <div style="margin-top: var(--space-2);">
                        <?php if ($depto_editar): ?>
                            <button type="submit" name="editar_departamento" class="btn btn-primary">
                                <i class="fas fa-floppy-disk"></i> Actualizar Departamento
                            </button>
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary cancelar-edicion">
                                <i class="fas fa-xmark"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="agregar_departamento" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Agregar Departamento
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2 class="card-title"><i class="fas fa-list-ul"></i> Lista de Departamentos</h2>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $departamentos->data_seek(0);
                            if ($departamentos->num_rows > 0):
                            ?>
                                <?php while ($d = $departamentos->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="ID"><?php echo $d['id']; ?></td>
                                        <td data-label="Nombre"><strong><?php echo htmlspecialchars($d['nombre']); ?></strong></td>
                                        <td data-label="Descripción"><?php echo htmlspecialchars($d['descripcion']); ?></td>
                                        <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($d['fecha_registro'])); ?></td>
                                        <td data-label="Acciones">
                                            <div class="actions">
                                                <a href="?editar_depto=<?php echo $d['id']; ?>" class="btn btn-edit" title="Editar">
                                                    <i class="fas fa-pen"></i> Editar
                                                </a>
                                                <a href="?eliminar_depto=<?php echo $d['id']; ?>"
                                                   class="btn btn-danger"
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Eliminar este departamento?')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: var(--space-4); color: var(--text-tertiary);">
                                        No hay departamentos registrados
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            </div>
        </div>

        <!-- TAB SUBDEPARTAMENTOS -->
        <div id="subdepartamentos" class="tab-content">
            <div class="section-wrapper">
            <div class="card">
                <h2 class="card-title">
                    <i class="fas <?php echo $subdepto_editar ? 'fa-pen' : 'fa-plus'; ?>"></i>
                    <?php echo $subdepto_editar ? 'Editar Subdepartamento' : 'Agregar Subdepartamento'; ?>
                </h2>

                <form method="POST">
                    <?php if ($subdepto_editar): ?>
                        <input type="hidden" name="id_subdepto" value="<?php echo $subdepto_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="departamento_id">Departamento *</label>
                            <select id="departamento_id" name="departamento_id" required>
                                <option value="">Seleccione un departamento</option>
                                <?php
                                $departamentos->data_seek(0);
                                while ($d = $departamentos->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $d['id']; ?>"
                                        <?php echo ($subdepto_editar && $subdepto_editar['departamento_id'] == $d['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($d['nombre']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nombre_subdepto">Nombre del Subdepartamento *</label>
                            <input type="text" id="nombre_subdepto" name="nombre_subdepto"
                                   value="<?php echo $subdepto_editar ? htmlspecialchars($subdepto_editar['nombre']) : ''; ?>"
                                   placeholder="Ej: Reclutamiento, Capacitación" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="descripcion_subdepto">Descripción</label>
                        <textarea id="descripcion_subdepto" name="descripcion_subdepto"
                                  placeholder="Descripción del subdepartamento..."><?php echo $subdepto_editar ? htmlspecialchars($subdepto_editar['descripcion']) : ''; ?></textarea>
                    </div>

                    <div style="margin-top: var(--space-2);">
                        <?php if ($subdepto_editar): ?>
                            <button type="submit" name="editar_subdepartamento" class="btn btn-primary">
                                <i class="fas fa-floppy-disk"></i> Actualizar Subdepartamento
                            </button>
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary cancelar-edicion">
                                <i class="fas fa-xmark"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="agregar_subdepartamento" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Agregar Subdepartamento
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2 class="card-title"><i class="fas fa-list-ul"></i> Lista de Subdepartamentos</h2>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Departamento</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $subdepartamentos->data_seek(0);
                            if ($subdepartamentos->num_rows > 0):
                            ?>
                                <?php while ($s = $subdepartamentos->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="ID"><?php echo $s['id']; ?></td>
                                        <td data-label="Departamento"><span class="badge"><i class="fas fa-building"></i> <?php echo htmlspecialchars($s['depto_nombre']); ?></span></td>
                                        <td data-label="Nombre"><strong><?php echo htmlspecialchars($s['nombre']); ?></strong></td>
                                        <td data-label="Descripción"><?php echo htmlspecialchars($s['descripcion']); ?></td>
                                        <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($s['fecha_registro'])); ?></td>
                                        <td data-label="Acciones">
                                            <div class="actions">
                                                <a href="?editar_subdepto=<?php echo $s['id']; ?>" class="btn btn-edit" title="Editar">
                                                    <i class="fas fa-pen"></i> Editar
                                                </a>
                                                <a href="?eliminar_subdepto=<?php echo $s['id']; ?>"
                                                   class="btn btn-danger"
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Eliminar este subdepartamento?')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: var(--space-4); color: var(--text-tertiary);">
                                        No hay subdepartamentos registrados
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            </div>
        </div>

        <!-- TAB ÁREAS -->
        <div id="areas" class="tab-content">
            <div class="section-wrapper">
            <div class="card">
                <h2 class="card-title">
                    <i class="fas <?php echo $area_editar ? 'fa-pen' : 'fa-plus'; ?>"></i>
                    <?php echo $area_editar ? 'Editar Área' : 'Agregar Área'; ?>
                </h2>

                <form method="POST">
                    <?php if ($area_editar): ?>
                        <input type="hidden" name="id_area" value="<?php echo $area_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="subdepartamento_id_area">Subdepartamento *</label>
                            <select id="subdepartamento_id_area" name="subdepartamento_id" required>
                                <option value="">Seleccione un subdepartamento</option>
                                <?php
                                $subdepartamentos->data_seek(0);
                                while ($s = $subdepartamentos->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $s['id']; ?>"
                                        <?php echo ($area_editar && $area_editar['subdepartamento_id'] == $s['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($s['depto_nombre'] . ' → ' . $s['nombre']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nombre_area">Nombre del Área *</label>
                            <input type="text" id="nombre_area" name="nombre_area"
                                   value="<?php echo $area_editar ? htmlspecialchars($area_editar['nombre']) : ''; ?>"
                                   placeholder="Ej: Selección, Onboarding" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="descripcion_area">Descripción</label>
                        <textarea id="descripcion_area" name="descripcion_area"
                                  placeholder="Descripción del área..."><?php echo $area_editar ? htmlspecialchars($area_editar['descripcion']) : ''; ?></textarea>
                    </div>

                    <div style="margin-top: var(--space-2);">
                        <?php if ($area_editar): ?>
                            <button type="submit" name="editar_area" class="btn btn-primary">
                                <i class="fas fa-floppy-disk"></i> Actualizar Área
                            </button>
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary cancelar-edicion">
                                <i class="fas fa-xmark"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="agregar_area" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Agregar Área
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="card">
                <h2 class="card-title"><i class="fas fa-list-ul"></i> Lista de Áreas</h2>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Departamento</th>
                                <th>Subdepartamento</th>
                                <th>Área</th>
                                <th>Descripción</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $areas->data_seek(0);
                            if ($areas->num_rows > 0):
                            ?>
                                <?php while ($a = $areas->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="ID"><?php echo $a['id']; ?></td>
                                        <td data-label="Departamento"><span class="badge"><i class="fas fa-building"></i> <?php echo htmlspecialchars($a['depto_nombre']); ?></span></td>
                                        <td data-label="Subdepartamento"><span class="badge badge-subdepto"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($a['subdepto_nombre']); ?></span></td>
                                        <td data-label="Área"><strong><?php echo htmlspecialchars($a['nombre']); ?></strong></td>
                                        <td data-label="Descripción"><?php echo htmlspecialchars($a['descripcion']); ?></td>
                                        <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($a['fecha_registro'])); ?></td>
                                        <td data-label="Acciones">
                                            <div class="actions">
                                                <a href="?editar_area=<?php echo $a['id']; ?>" class="btn btn-edit" title="Editar">
                                                    <i class="fas fa-pen"></i> Editar
                                                </a>
                                                <a href="?eliminar_area=<?php echo $a['id']; ?>"
                                                   class="btn btn-danger"
                                                   title="Eliminar"
                                                   onclick="return confirm('¿Eliminar esta área?')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: var(--space-4); color: var(--text-tertiary);">
                                        No hay áreas registradas
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            </div>
        </div>
    </div>

    <script>
        function openTab(tabName) {
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }

            const tabButtons = document.getElementsByClassName('tab-button');
            for (let i = 0; i < tabButtons.length; i++) {
                tabButtons[i].classList.remove('active');
            }

            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>