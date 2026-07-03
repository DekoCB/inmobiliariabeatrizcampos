<?php
require_once 'verificar_permisos.php';
$embedded = isset($_GET['embedded']) && $_GET['embedded'] == '1';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de la base de datos
$servidor = 'localhost';
$usuario = 'u188616411_prueba2';
$password = 'Prueba2_2025@';
$bd = 'u188616411_prueba2';

// Crear conexión
$conn = new mysqli($servidor, $usuario, $password, $bd);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Crear carpetas necesarias si no existen
if (!file_exists('contratos')) {
    mkdir('contratos', 0777, true);
}
if (!file_exists('fotos_colaboradores')) {
    mkdir('fotos_colaboradores', 0777, true);
}

// Crear tabla con todos los campos incluyendo estructura organizacional
$sql_tabla = "CREATE TABLE IF NOT EXISTS colaboradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    cargo VARCHAR(100) NOT NULL,
    celular VARCHAR(20) NOT NULL,
    dni VARCHAR(20) NOT NULL,
    honorarios DECIMAL(10,2) NOT NULL DEFAULT 0,
    fecha_pago VARCHAR(50) NOT NULL,
    tipo_pago ENUM('recibo_honorarios', 'planilla') NOT NULL DEFAULT 'recibo_honorarios',
    contrato VARCHAR(255) NULL,
    foto VARCHAR(255) NULL,
    redes_sociales VARCHAR(255) NULL,
    departamento_id INT NULL,
    subdepartamento_id INT NULL,
    area_id INT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_tabla);

// Agregar columnas si no existen
@$conn->query("ALTER TABLE colaboradores ADD COLUMN IF NOT EXISTS foto VARCHAR(255) NULL");
@$conn->query("ALTER TABLE colaboradores ADD COLUMN IF NOT EXISTS redes_sociales VARCHAR(255) NULL");
@$conn->query("ALTER TABLE colaboradores ADD COLUMN IF NOT EXISTS departamento_id INT NULL");
@$conn->query("ALTER TABLE colaboradores ADD COLUMN IF NOT EXISTS subdepartamento_id INT NULL");
@$conn->query("ALTER TABLE colaboradores ADD COLUMN IF NOT EXISTS area_id INT NULL");

$mensaje = '';
$tipo_mensaje = '';

// Procesar formulario de agregar
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $apellido = $conn->real_escape_string($_POST['apellido']);
    $cargo = $conn->real_escape_string($_POST['cargo']);
    $celular = $conn->real_escape_string($_POST['celular']);
    $dni = $conn->real_escape_string($_POST['dni']);
    $honorarios = floatval($_POST['honorarios']);
    $fecha_pago = $conn->real_escape_string($_POST['fecha_pago']);
    $tipo_pago = $conn->real_escape_string($_POST['tipo_pago']);
    $redes_sociales = $conn->real_escape_string($_POST['redes_sociales']);
    $departamento_id = !empty($_POST['departamento_id']) ? intval($_POST['departamento_id']) : 'NULL';
    $subdepartamento_id = !empty($_POST['subdepartamento_id']) ? intval($_POST['subdepartamento_id']) : 'NULL';
    $area_id = !empty($_POST['area_id']) ? intval($_POST['area_id']) : 'NULL';
    
    $contrato_nombre = '';
    $foto_nombre = '';
    
    // Procesar archivo de contrato
    if (isset($_FILES['contrato']) && $_FILES['contrato']['error'] == 0) {
        $archivo = $_FILES['contrato'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        
        if (in_array($extension, $extensiones_permitidas)) {
            $contrato_nombre = 'contrato_' . $dni . '_' . time() . '.' . $extension;
            $ruta_destino = 'contratos/' . $contrato_nombre;
            
            if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                $mensaje = "Error al subir el contrato";
                $tipo_mensaje = "error";
            }
        } else {
            $mensaje = "Formato de archivo no permitido. Use PDF, DOC, DOCX, JPG o PNG";
            $tipo_mensaje = "error";
        }
    }
    
    // Procesar foto del colaborador
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $archivo = $_FILES['foto'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($extension, $extensiones_permitidas)) {
            $foto_nombre = 'foto_' . $dni . '_' . time() . '.' . $extension;
            $ruta_destino = 'fotos_colaboradores/' . $foto_nombre;
            
            if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                $mensaje = "Error al subir la foto";
                $tipo_mensaje = "error";
            }
        } else {
            $mensaje = "Formato de imagen no permitido. Use JPG, PNG o GIF";
            $tipo_mensaje = "error";
        }
    }
    
    if ($tipo_mensaje != 'error') {
        $sql = "INSERT INTO colaboradores (nombre, apellido, cargo, celular, dni, honorarios, fecha_pago, tipo_pago, contrato, foto, redes_sociales, departamento_id, subdepartamento_id, area_id) 
                VALUES ('$nombre', '$apellido', '$cargo', '$celular', '$dni', $honorarios, '$fecha_pago', '$tipo_pago', '$contrato_nombre', '$foto_nombre', '$redes_sociales', $departamento_id, $subdepartamento_id, $area_id)";
        
        if ($conn->query($sql) === TRUE) {
            $mensaje = "Colaborador agregado exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error: " . $conn->error;
            $tipo_mensaje = "error";
        }
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    // Obtener archivos antes de eliminar
    $resultado = $conn->query("SELECT contrato, foto FROM colaboradores WHERE id = $id");
    if ($fila = $resultado->fetch_assoc()) {
        if (!empty($fila['contrato']) && file_exists('contratos/' . $fila['contrato'])) {
            unlink('contratos/' . $fila['contrato']);
        }
        if (!empty($fila['foto']) && file_exists('fotos_colaboradores/' . $fila['foto'])) {
            unlink('fotos_colaboradores/' . $fila['foto']);
        }
    }
    
    $sql = "DELETE FROM colaboradores WHERE id = $id";
    if ($conn->query($sql)) {
        $mensaje = "Colaborador eliminado exitosamente";
        $tipo_mensaje = "success";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
    exit();
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $apellido = $conn->real_escape_string($_POST['apellido']);
    $cargo = $conn->real_escape_string($_POST['cargo']);
    $celular = $conn->real_escape_string($_POST['celular']);
    $dni = $conn->real_escape_string($_POST['dni']);
    $honorarios = floatval($_POST['honorarios']);
    $fecha_pago = $conn->real_escape_string($_POST['fecha_pago']);
    $tipo_pago = $conn->real_escape_string($_POST['tipo_pago']);
    $redes_sociales = $conn->real_escape_string($_POST['redes_sociales']);
    $departamento_id = !empty($_POST['departamento_id']) ? intval($_POST['departamento_id']) : 'NULL';
    $subdepartamento_id = !empty($_POST['subdepartamento_id']) ? intval($_POST['subdepartamento_id']) : 'NULL';
    $area_id = !empty($_POST['area_id']) ? intval($_POST['area_id']) : 'NULL';
    
    // Obtener datos actuales
    $resultado = $conn->query("SELECT contrato, foto FROM colaboradores WHERE id = $id");
    $datos_actuales = $resultado->fetch_assoc();
    $contrato_nombre = $datos_actuales['contrato'];
    $foto_nombre = $datos_actuales['foto'];
    
    // Procesar nuevo contrato si se sube uno
    if (isset($_FILES['contrato']) && $_FILES['contrato']['error'] == 0) {
        $archivo = $_FILES['contrato'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        
        if (in_array($extension, $extensiones_permitidas)) {
            if (!empty($contrato_nombre) && file_exists('contratos/' . $contrato_nombre)) {
                unlink('contratos/' . $contrato_nombre);
            }
            
            $contrato_nombre = 'contrato_' . $dni . '_' . time() . '.' . $extension;
            $ruta_destino = 'contratos/' . $contrato_nombre;
            move_uploaded_file($archivo['tmp_name'], $ruta_destino);
        }
    }
    
    // Procesar nueva foto si se sube una
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $archivo = $_FILES['foto'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($extension, $extensiones_permitidas)) {
            if (!empty($foto_nombre) && file_exists('fotos_colaboradores/' . $foto_nombre)) {
                unlink('fotos_colaboradores/' . $foto_nombre);
            }
            
            $foto_nombre = 'foto_' . $dni . '_' . time() . '.' . $extension;
            $ruta_destino = 'fotos_colaboradores/' . $foto_nombre;
            move_uploaded_file($archivo['tmp_name'], $ruta_destino);
        }
    }
    
    $sql = "UPDATE colaboradores SET 
            nombre = '$nombre',
            apellido = '$apellido',
            cargo = '$cargo',
            celular = '$celular',
            dni = '$dni',
            honorarios = $honorarios,
            fecha_pago = '$fecha_pago',
            tipo_pago = '$tipo_pago',
            contrato = '$contrato_nombre',
            foto = '$foto_nombre',
            redes_sociales = '$redes_sociales',
            departamento_id = $departamento_id,
            subdepartamento_id = $subdepartamento_id,
            area_id = $area_id
            WHERE id = $id";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Colaborador actualizado exitosamente";
        $tipo_mensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje) . "&tipo=success");
        exit();
    }
}

// Obtener colaborador para editar
$colaborador_editar = null;
if (isset($_GET['editar'])) {
    $id = intval($_GET['editar']);
    $resultado = $conn->query("SELECT * FROM colaboradores WHERE id = $id");
    $colaborador_editar = $resultado->fetch_assoc();
}

// Mensajes de URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
    $tipo_mensaje = isset($_GET['tipo']) ? $_GET['tipo'] : 'success';
}

// Obtener filtros
$filtro_depto = isset($_GET['filtro_depto']) ? intval($_GET['filtro_depto']) : 0;
$filtro_subdepto = isset($_GET['filtro_subdepto']) ? intval($_GET['filtro_subdepto']) : 0;
$filtro_area = isset($_GET['filtro_area']) ? intval($_GET['filtro_area']) : 0;
$orden = isset($_GET['orden']) ? $_GET['orden'] : 'fecha_desc';

// Construir query con filtros
$where_clauses = [];
if ($filtro_depto > 0) {
    $where_clauses[] = "c.departamento_id = $filtro_depto";
}
if ($filtro_subdepto > 0) {
    $where_clauses[] = "c.subdepartamento_id = $filtro_subdepto";
}
if ($filtro_area > 0) {
    $where_clauses[] = "c.area_id = $filtro_area";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Determinar orden
$order_sql = "ORDER BY ";
switch($orden) {
    case 'nombre_asc':
        $order_sql .= "c.nombre ASC, c.apellido ASC";
        break;
    case 'nombre_desc':
        $order_sql .= "c.nombre DESC, c.apellido DESC";
        break;
    case 'fecha_asc':
        $order_sql .= "c.fecha_registro ASC";
        break;
    case 'fecha_desc':
    default:
        $order_sql .= "c.fecha_registro DESC";
        break;
}

// Obtener todos los colaboradores con sus datos organizacionales
$sql_colaboradores = "SELECT c.*, 
                      d.nombre as departamento_nombre,
                      s.nombre as subdepartamento_nombre,
                      a.nombre as area_nombre
                      FROM colaboradores c
                      LEFT JOIN departamentos d ON c.departamento_id = d.id
                      LEFT JOIN subdepartamentos s ON c.subdepartamento_id = s.id
                      LEFT JOIN areas a ON c.area_id = a.id
                      $where_sql
                      $order_sql";
$colaboradores = $conn->query($sql_colaboradores);

// Obtener listas para selectores
$departamentos = $conn->query("SELECT * FROM departamentos ORDER BY nombre");
$subdepartamentos = $conn->query("SELECT s.*, d.nombre as depto_nombre FROM subdepartamentos s 
                                  LEFT JOIN departamentos d ON s.departamento_id = d.id 
                                  ORDER BY d.nombre, s.nombre");
$areas = $conn->query("SELECT a.*, s.nombre as subdepto_nombre FROM areas a 
                       LEFT JOIN subdepartamentos s ON a.subdepartamento_id = s.id 
                       ORDER BY s.nombre, a.nombre");

// Para filtros
$departamentos_filtro = $conn->query("SELECT * FROM departamentos ORDER BY nombre");
$subdepartamentos_filtro = $conn->query("SELECT s.*, d.nombre as depto_nombre FROM subdepartamentos s 
                                         LEFT JOIN departamentos d ON s.departamento_id = d.id 
                                         ORDER BY d.nombre, s.nombre");
$areas_filtro = $conn->query("SELECT a.*, s.nombre as subdepto_nombre FROM areas a 
                              LEFT JOIN subdepartamentos s ON a.subdepartamento_id = s.id 
                              ORDER BY s.nombre, a.nombre");
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Planilla - Inmobiliaria Beatriz Campos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #C2185B;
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

        .container {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* ===== HEADER ===== */
        .page-header {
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
        .page-header > div { flex: 1; min-width: 250px; }
        .page-header-title {
            color: #fff;
            font-size: .98rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-header-title i { color: #fff; font-size: .98rem; }
        .page-header-eyebrow { display: none; }
        .page-header-desc {
            color: rgba(255,255,255,.85);
            font-size: .72rem;
            margin: 0;
            margin-top: 2px;
        }
        .page-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }

        /* ===== MENSAJES ===== */
        .mensaje {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 0;
            animation: fadeIn 0.3s ease;
        }
        .mensaje.success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .mensaje.error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* ===== CARDS ===== */
        .card, .filtros-container {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,.20);
            border: none;
            margin-bottom: 0;
        }
        
        .card-title, .filtros-title {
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
        .card-title i, .filtros-title i { color: var(--header-bg); font-size: .92rem; }

        .form-section-title {
            font-size: .75rem;
            color: var(--title-color);
            font-weight: 700;
            margin: 14px 0 10px;
            display: flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
        }
        .form-section-title i { color: var(--header-bg); }

        /* ===== FORMS ===== */
        .form-row, .filtros-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px 14px;
            margin-bottom: 10px;
        }
        .form-group { margin-bottom: 0; display: flex; flex-direction: column; gap: 4px; }
        .form-group label {
            font-size: .75rem;
            font-weight: 600;
            color: var(--title-color);
            margin: 0;
        }
        
        input[type="text"], input[type="date"], input[type="number"], select {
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
        input:focus, select:focus { border-color: var(--header-bg); }

        /* ===== DROPZONE / AVATAR ===== */
        .avatar-uploader { display: flex; align-items: center; gap: 12px; }
        .avatar-preview, .avatar-placeholder {
            width: 56px; height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--header-bg);
            flex-shrink: 0;
        }
        .avatar-placeholder {
            background: #f9f5ff;
            color: var(--header-bg);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
        }
        
        .dropzone {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            border: 1.5px dashed var(--border);
            border-radius: 7px;
            background: #f9f5ff;
            padding: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        .dropzone:hover { border-color: var(--header-bg); background: #f3e8ff; }
        .dropzone i { color: var(--header-bg); font-size: 1.2rem; margin-bottom: 2px; }
        .dropzone-text { font-size: .75rem; color: var(--title-color); font-weight: 600; }
        .dropzone-hint { font-size: .65rem; color: var(--text-muted); display: block;}
        .dropzone-input { display: none; }
        .dropzone.dropzone-file { flex-direction: column; padding: 16px; }

        /* ===== BOTONES ===== */
        .btn {
            border: none;
            border-radius: 7px;
            font-weight: 700;
            padding: 8px 18px;
            font-size: .82rem;
            cursor: pointer;
            transition: opacity 0.2s, transform 0.1s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-decoration: none;
            margin-top: 4px;
        }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-primary { background: var(--header-bg); color: #fff; }
        .btn-secondary { background: #f1f5f9; color: var(--text-main); border: 1px solid #cbd5e1; }
        .btn-danger { background: var(--danger); color: #fff; padding: 6px 12px; font-size: .75rem; margin-top: 0; }
        .btn-edit { background: var(--warning); color: #fff; padding: 6px 12px; font-size: .75rem; margin-top: 0;}

        /* ===== TABLA ===== */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        thead { background: #f9f5ff; }
        thead th {
            padding: 8px 10px;
            text-align: left;
            font-weight: 700;
            font-size: .75rem;
            color: var(--header-bg);
            border-bottom: 2px solid rgba(123,45,139,.1);
            text-transform: none;
            letter-spacing: normal;
        }
        tbody td {
            padding: 10px;
            font-size: .80rem;
            border-bottom: 1px solid #eee;
            color: var(--text-main);
            background: #fff;
        }
        tbody tr:hover td { background: #fafafa; }
        
        .foto-tabla { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid #f9f5ff; }
        .sin-foto {
            width: 36px; height: 36px; border-radius: 50%; background: #f9f5ff;
            color: var(--header-bg); display: flex; align-items: center; justify-content: center;
            font-size: .8rem; font-weight: 700;
        }

        .colaborador-cell { display: flex; align-items: center; gap: 10px; }
        .colaborador-nombre { font-weight: 600; color: var(--title-color); }
        .colaborador-sub { font-size: .7rem; color: var(--text-muted); }
        
        .contacto-cell { display: flex; flex-direction: column; gap: 3px; font-size: .75rem; }
        .contacto-cell span { display: flex; align-items: center; gap: 6px; }
        .contacto-cell i { color: var(--text-muted); width: 12px; text-align: center; }

        .estructura-cell { display: flex; flex-direction: column; gap: 4px; align-items: flex-start; }
        
        .badge {
            display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px;
            border-radius: 4px; font-size: .7rem; font-weight: 600; white-space: nowrap;
        }
        .badge-recibo { background: rgba(59,130,246,0.1); color: #2563eb; }
        .badge-planilla { background: #f9f5ff; color: var(--header-bg); }
        .badge-depto { background: #f1f5f9; color: var(--text-muted); }
        .badge-subdepto { background: #f1f5f9; color: var(--text-muted); }
        .badge-area { background: #f1f5f9; color: var(--text-muted); }
        
        .precio { font-weight: 700; color: var(--title-color); display: block; }
        .pago-sub { font-size: .7rem; color: var(--text-muted); margin-top: 2px; }

        .actions { display: flex; gap: 4px; flex-wrap: wrap; }
        .contrato-link { color: var(--header-bg); text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; font-size: .75rem; }
        .contrato-link:hover { text-decoration: underline; }
        .no-contrato, .sin-dato { color: var(--text-muted); font-style: italic; font-size: .75rem; }

        @media (max-width: 768px) {
            .form-row, .filtros-row { grid-template-columns: 1fr; }
            table, thead, tbody, th, td, tr { display: block; width: 100%; }
            thead { display: none; }
            tbody tr { margin-bottom: 10px; border: 1px solid #eee; border-radius: 7px; padding: 10px; }
            tbody td { padding: 4px 0; border: none; }
            tbody td::before {
                content: attr(data-label); display: block; font-size: 0.65rem;
                font-weight: 700; color: var(--text-muted); margin-bottom: 2px;
            }
        }
</style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <div>
                <div class="page-header-eyebrow">Recursos Humanos</div>
                <h1 class="page-header-title"><i class="fas fa-id-badge"></i> Planilla</h1>
                <p class="page-header-desc">Gestiona colaboradores, honorarios y estructura organizacional.</p>
            </div>
            <div class="page-header-actions">
                <a href="gestion_estructura.php" class="btn btn-secondary"><i class="fas fa-sitemap"></i> Estructura Organizacional</a>
                <a href="#form-colaborador" class="btn btn-primary"><i class="fas fa-user-plus"></i> Nuevo colaborador</a>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de agregar/editar -->
        <div class="card" id="form-colaborador">
            <h2 class="card-title">
                <i class="fas <?php echo $colaborador_editar ? 'fa-pen' : 'fa-user-plus'; ?>"></i>
                <?php echo $colaborador_editar ? 'Editar Colaborador' : 'Agregar Nuevo Colaborador'; ?>
            </h2>

            <form method="POST" enctype="multipart/form-data">
                <?php if ($colaborador_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $colaborador_editar['id']; ?>">
                <?php endif; ?>

                <!-- INFORMACIÓN PERSONAL -->
                <div class="form-section-title"><i class="fas fa-user"></i> Información Personal</div>
                <div class="form-group">
                    <label for="foto">Foto del Colaborador</label>
                    <div class="avatar-uploader">
                        <?php if ($colaborador_editar && !empty($colaborador_editar['foto'])): ?>
                            <img src="fotos_colaboradores/<?php echo htmlspecialchars($colaborador_editar['foto']); ?>"
                                 alt="Foto actual" id="preview-img" class="avatar-preview">
                        <?php else: ?>
                            <img src="" alt="Vista previa" id="preview-img" class="avatar-preview" style="display:none;">
                            <div class="avatar-placeholder" id="avatar-placeholder"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <div>
                            <label for="foto" class="dropzone">
                                <input type="file" id="foto" name="foto" class="dropzone-input"
                                       accept="image/jpeg,image/png,image/jpg,image/gif"
                                       onchange="previewFoto(event)">
                                <i class="fas fa-camera"></i>
                                <span class="dropzone-text">Cambiar foto</span>
                            </label>
                            <span class="dropzone-hint" id="file-name-foto">
                                <?php
                                if ($colaborador_editar && !empty($colaborador_editar['foto'])) {
                                    echo "Actual: " . htmlspecialchars($colaborador_editar['foto']);
                                } else {
                                    echo "Ninguna foto seleccionada";
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" id="nombre" name="nombre"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['nombre']) : ''; ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="apellido">Apellido *</label>
                        <input type="text" id="apellido" name="apellido"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['apellido']) : ''; ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="dni">DNI *</label>
                        <input type="text" id="dni" name="dni"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['dni']) : ''; ?>"
                               required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="celular">Número de Celular *</label>
                        <input type="text" id="celular" name="celular"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['celular']) : ''; ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="redes_sociales"><i class="fas fa-share-nodes"></i> Redes Sociales</label>
                        <input type="text" id="redes_sociales" name="redes_sociales"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['redes_sociales']) : ''; ?>"
                               placeholder="Ej: @facebook, @instagram, @linkedin">
                    </div>
                </div>

                <!-- INFORMACIÓN LABORAL -->
                <div class="form-section-title"><i class="fas fa-briefcase"></i> Información Laboral</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="cargo">Cargo *</label>
                        <input type="text" id="cargo" name="cargo"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['cargo']) : ''; ?>"
                               placeholder="Ej: Gerente, Asistente, Supervisor" required>
                    </div>

                    <div class="form-group">
                        <label for="departamento_id">Departamento</label>
                        <select id="departamento_id" name="departamento_id" onchange="cargarSubdepartamentos()">
                            <option value="">Seleccione un departamento</option>
                            <?php
                            $departamentos->data_seek(0);
                            while ($d = $departamentos->fetch_assoc()):
                            ?>
                                <option value="<?php echo $d['id']; ?>"
                                    <?php echo ($colaborador_editar && $colaborador_editar['departamento_id'] == $d['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="subdepartamento_id">Subdepartamento</label>
                        <select id="subdepartamento_id" name="subdepartamento_id" onchange="cargarAreas()">
                            <option value="">Seleccione un subdepartamento</option>
                            <?php
                            $subdepartamentos->data_seek(0);
                            while ($s = $subdepartamentos->fetch_assoc()):
                            ?>
                                <option value="<?php echo $s['id']; ?>" data-depto="<?php echo $s['departamento_id']; ?>"
                                    <?php echo ($colaborador_editar && $colaborador_editar['subdepartamento_id'] == $s['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['depto_nombre'] . ' → ' . $s['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="area_id">Área</label>
                        <select id="area_id" name="area_id">
                            <option value="">Seleccione un área</option>
                            <?php
                            $areas->data_seek(0);
                            while ($a = $areas->fetch_assoc()):
                            ?>
                                <option value="<?php echo $a['id']; ?>" data-subdepto="<?php echo $a['subdepartamento_id']; ?>"
                                    <?php echo ($colaborador_editar && $colaborador_editar['area_id'] == $a['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($a['subdepto_nombre'] . ' → ' . $a['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tipo_pago">Tipo de Pago *</label>
                        <select id="tipo_pago" name="tipo_pago" required>
                            <option value="recibo_honorarios"
                                <?php echo ($colaborador_editar && $colaborador_editar['tipo_pago'] == 'recibo_honorarios') ? 'selected' : ''; ?>>
                                Recibo por Honorarios
                            </option>
                            <option value="planilla"
                                <?php echo ($colaborador_editar && $colaborador_editar['tipo_pago'] == 'planilla') ? 'selected' : ''; ?>>
                                Planilla
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="fecha_pago">Fecha de Pago *</label>
                        <input type="text" id="fecha_pago" name="fecha_pago"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['fecha_pago']) : ''; ?>"
                               placeholder="Ej: Día 15 de cada mes, Quincenal" required>
                    </div>
                </div>

                <!-- INFORMACIÓN ECONÓMICA -->
                <div class="form-section-title"><i class="fas fa-sack-dollar"></i> Información Económica</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="honorarios">Honorarios (S/.) *</label>
                        <input type="number" id="honorarios" name="honorarios" step="0.01" min="0"
                               value="<?php echo $colaborador_editar ? htmlspecialchars($colaborador_editar['honorarios']) : ''; ?>"
                               placeholder="Ej: 1500.00" required>
                    </div>
                </div>

                <!-- DOCUMENTOS -->
                <div class="form-section-title"><i class="fas fa-file-contract"></i> Documentos</div>
                <div class="form-group">
                    <label for="contrato">Contrato (PDF, Word, Imagen)</label>
                    <label class="dropzone dropzone-file" for="contrato">
                        <input type="file" id="contrato" name="contrato" class="dropzone-input"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                        <i class="fas fa-cloud-arrow-up"></i>
                        <span class="dropzone-text">Arrastre el contrato aquí o <strong>seleccione un archivo</strong></span>
                        <span class="dropzone-hint" id="file-name">
                            <?php
                            if ($colaborador_editar && !empty($colaborador_editar['contrato'])) {
                                echo "Actual: " . htmlspecialchars($colaborador_editar['contrato']);
                            } else {
                                echo "Ningún archivo seleccionado";
                            }
                            ?>
                        </span>
                    </label>
                </div>

                <div style="margin-top: var(--space-2);">
                    <?php if ($colaborador_editar): ?>
                        <button type="submit" name="editar" class="btn btn-primary">
                            <i class="fas fa-floppy-disk"></i> Actualizar Colaborador
                        </button>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary cancelar-edicion">
                            <i class="fas fa-xmark"></i> Cancelar
                        </a>
                    <?php else: ?>
                        <button type="submit" name="agregar" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Colaborador
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Filtros y ordenamiento -->
        <div class="filtros-container">
            <div class="filtros-title"><i class="fas fa-filter"></i> Filtros y Ordenamiento</div>
            <form method="GET">
                <div class="filtros-row">
                    <div class="form-group">
                        <label for="filtro_depto">Departamento</label>
                        <select id="filtro_depto" name="filtro_depto">
                            <option value="0">Todos</option>
                            <?php
                            $departamentos_filtro->data_seek(0);
                            while ($d = $departamentos_filtro->fetch_assoc()):
                            ?>
                                <option value="<?php echo $d['id']; ?>" <?php echo ($filtro_depto == $d['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="filtro_subdepto">Subdepartamento</label>
                        <select id="filtro_subdepto" name="filtro_subdepto">
                            <option value="0">Todos</option>
                            <?php
                            $subdepartamentos_filtro->data_seek(0);
                            while ($s = $subdepartamentos_filtro->fetch_assoc()):
                            ?>
                                <option value="<?php echo $s['id']; ?>" <?php echo ($filtro_subdepto == $s['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['depto_nombre'] . ' → ' . $s['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="filtro_area">Área</label>
                        <select id="filtro_area" name="filtro_area">
                            <option value="0">Todas</option>
                            <?php
                            $areas_filtro->data_seek(0);
                            while ($a = $areas_filtro->fetch_assoc()):
                            ?>
                                <option value="<?php echo $a['id']; ?>" <?php echo ($filtro_area == $a['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($a['subdepto_nombre'] . ' → ' . $a['nombre']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="orden">Ordenar por</label>
                        <select id="orden" name="orden">
                            <option value="fecha_desc" <?php echo ($orden == 'fecha_desc') ? 'selected' : ''; ?>>Más recientes</option>
                            <option value="fecha_asc" <?php echo ($orden == 'fecha_asc') ? 'selected' : ''; ?>>Más antiguos</option>
                            <option value="nombre_asc" <?php echo ($orden == 'nombre_asc') ? 'selected' : ''; ?>>Nombre A-Z</option>
                            <option value="nombre_desc" <?php echo ($orden == 'nombre_desc') ? 'selected' : ''; ?>>Nombre Z-A</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">
                            <i class="fas fa-magnifying-glass"></i> Filtrar
                        </button>
                    </div>

                    <div class="form-group">
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary" style="width: 100%; justify-content: center;">
                            <i class="fas fa-rotate-left"></i> Limpiar
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lista de colaboradores -->
        <div class="card">
            <h2 class="card-title"><i class="fas fa-users"></i> Lista de Colaboradores</h2>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Colaborador</th>
                            <th>Cargo</th>
                            <th>Estructura</th>
                            <th>Contacto</th>
                            <th>Pago</th>
                            <th>Contrato</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($colaboradores->num_rows > 0): ?>
                            <?php while ($col = $colaboradores->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="Foto">
                                        <?php if (!empty($col['foto']) && file_exists('fotos_colaboradores/' . $col['foto'])): ?>
                                            <img src="fotos_colaboradores/<?php echo htmlspecialchars($col['foto']); ?>"
                                                 alt="Foto" class="foto-tabla">
                                        <?php else: ?>
                                            <div class="sin-foto">
                                                <?php echo strtoupper(substr($col['nombre'], 0, 1) . substr($col['apellido'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Colaborador">
                                        <div class="colaborador-nombre"><?php echo htmlspecialchars($col['nombre'] . ' ' . $col['apellido']); ?></div>
                                        <div class="colaborador-sub">DNI <?php echo htmlspecialchars($col['dni']); ?></div>
                                    </td>
                                    <td data-label="Cargo"><?php echo htmlspecialchars($col['cargo']); ?></td>
                                    <td data-label="Estructura">
                                        <div class="estructura-cell">
                                            <?php if (!empty($col['departamento_nombre'])): ?>
                                                <span class="badge badge-depto" title="Departamento"><i class="fas fa-building"></i> <?php echo htmlspecialchars($col['departamento_nombre']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($col['subdepartamento_nombre'])): ?>
                                                <span class="badge badge-subdepto" title="Subdepartamento"><i class="fas fa-folder"></i> <?php echo htmlspecialchars($col['subdepartamento_nombre']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($col['area_nombre'])): ?>
                                                <span class="badge badge-area" title="Área"><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($col['area_nombre']); ?></span>
                                            <?php endif; ?>
                                            <?php if (empty($col['departamento_nombre']) && empty($col['subdepartamento_nombre']) && empty($col['area_nombre'])): ?>
                                                <span class="sin-dato">Sin asignar</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Contacto">
                                        <div class="contacto-cell">
                                            <span title="Celular"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($col['celular']); ?></span>
                                            <?php if (!empty($col['redes_sociales'])): ?>
                                                <span title="Redes sociales"><i class="fas fa-share-nodes"></i> <?php echo htmlspecialchars($col['redes_sociales']); ?></span>
                                            <?php else: ?>
                                                <span class="sin-dato">Sin redes</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td data-label="Pago" class="pago-cell">
                                        <span class="precio">S/. <?php echo number_format($col['honorarios'], 2); ?></span>
                                        <span class="badge <?php echo $col['tipo_pago'] == 'recibo_honorarios' ? 'badge-recibo' : 'badge-planilla'; ?>">
                                            <i class="fas <?php echo $col['tipo_pago'] == 'recibo_honorarios' ? 'fa-file-invoice' : 'fa-clipboard-list'; ?>"></i>
                                            <?php echo $col['tipo_pago'] == 'recibo_honorarios' ? 'Recibo' : 'Planilla'; ?>
                                        </span>
                                        <div class="pago-sub" title="Fecha de pago"><?php echo htmlspecialchars($col['fecha_pago']); ?></div>
                                    </td>
                                    <td data-label="Contrato">
                                        <?php if (!empty($col['contrato'])): ?>
                                            <a href="contratos/<?php echo htmlspecialchars($col['contrato']); ?>"
                                               target="_blank" class="contrato-link">
                                                <i class="fas fa-file-lines"></i> Ver
                                            </a>
                                        <?php else: ?>
                                            <span class="no-contrato">Sin contrato</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Acciones">
                                        <div class="actions">
                                            <a href="?editar=<?php echo $col['id']; ?>" class="btn btn-edit" title="Editar">
                                                <i class="fas fa-pen"></i> Editar
                                            </a>
                                            <a href="?eliminar=<?php echo $col['id']; ?>"
                                               class="btn btn-danger"
                                               title="Eliminar"
                                               onclick="return confirm('¿Estás seguro de eliminar este colaborador?')">
                                                <i class="fas fa-trash"></i> Eliminar
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: var(--space-4); color: var(--text-tertiary);">
                                    No hay colaboradores registrados aún
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Mostrar nombre del archivo de contrato seleccionado
        document.getElementById('contrato').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Ningún archivo seleccionado';
            document.getElementById('file-name').textContent = fileName;
        });

        // Mostrar nombre del archivo de foto y vista previa
        document.getElementById('foto').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'Ninguna foto seleccionada';
            document.getElementById('file-name-foto').textContent = fileName;
        });

        // Vista previa de la foto
        function previewFoto(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewImg = document.getElementById('preview-img');
                    const placeholder = document.getElementById('avatar-placeholder');
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                    if (placeholder) placeholder.style.display = 'none';
                }
                reader.readAsDataURL(file);
            }
        }

        // Filtrar subdepartamentos según departamento seleccionado
        function cargarSubdepartamentos() {
            const deptoId = document.getElementById('departamento_id').value;
            const subdeptoSelect = document.getElementById('subdepartamento_id');
            const areaSelect = document.getElementById('area_id');
            
            // Resetear subdepartamentos y áreas
            subdeptoSelect.value = '';
            areaSelect.value = '';
            
            // Mostrar/ocultar opciones de subdepartamento
            const opciones = subdeptoSelect.querySelectorAll('option');
            opciones.forEach(opcion => {
                if (opcion.value === '') {
                    opcion.style.display = 'block';
                } else {
                    const deptoOpcion = opcion.getAttribute('data-depto');
                    if (deptoId === '' || deptoOpcion === deptoId) {
                        opcion.style.display = 'block';
                    } else {
                        opcion.style.display = 'none';
                    }
                }
            });
        }

        // Filtrar áreas según subdepartamento seleccionado
        function cargarAreas() {
            const subdeptoId = document.getElementById('subdepartamento_id').value;
            const areaSelect = document.getElementById('area_id');
            
            // Resetear áreas
            areaSelect.value = '';
            
            // Mostrar/ocultar opciones de área
            const opciones = areaSelect.querySelectorAll('option');
            opciones.forEach(opcion => {
                if (opcion.value === '') {
                    opcion.style.display = 'block';
                } else {
                    const subdeptoOpcion = opcion.getAttribute('data-subdepto');
                    if (subdeptoId === '' || subdeptoOpcion === subdeptoId) {
                        opcion.style.display = 'block';
                    } else {
                        opcion.style.display = 'none';
                    }
                }
            });
        }

        // Inicializar filtros al cargar la página
        window.addEventListener('load', function() {
            cargarSubdepartamentos();
            cargarAreas();
        });

        // Additivo: habilita arrastrar y soltar sobre las cajas .dropzone (foto y contrato).
        // Asigna los archivos soltados al <input> real y dispara 'change', que los listeners
        // de arriba (preview de nombre, previewFoto) ya capturan sin cambios.
        document.querySelectorAll('.dropzone').forEach(zone => {
            const input = zone.querySelector('input[type="file"]');
            if (!input) return;
            ['dragenter', 'dragover'].forEach(evt =>
                zone.addEventListener(evt, e => { e.preventDefault(); zone.classList.add('is-dragover'); })
            );
            ['dragleave', 'drop'].forEach(evt =>
                zone.addEventListener(evt, e => { e.preventDefault(); zone.classList.remove('is-dragover'); })
            );
            zone.addEventListener('drop', e => {
                if (!e.dataTransfer || !e.dataTransfer.files.length) return;
                input.files = e.dataTransfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>