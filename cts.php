<?php
// Configuración de la base de datos
$db_host = 'localhost';
$db_name = 'u188616411_contaa';
$db_user = 'u188616411_contaa';
$db_pass = 'Piero2007-';

// Crear conexión
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Configurar charset
$conn->set_charset("utf8mb4");

// Crear tablas si no existen
$sql_create_tables = "
CREATE TABLE IF NOT EXISTS sunat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tercera_categoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_registro DATE NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS planilla_mensual (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_registro DATE NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS afp_onp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_registro DATE NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS localizacion_terceros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    cargo VARCHAR(255) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS trabajadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    cargo VARCHAR(255) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    tipo_archivo ENUM('contrato', 'otros') NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    fecha_registro DATE NOT NULL,
    archivo_nombre VARCHAR(255) NOT NULL,
    archivo_ruta VARCHAR(500) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
";

// Ejecutar creación de tablas
if ($conn->multi_query($sql_create_tables)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->next_result());
}

// Directorio para guardar archivos
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Procesar eliminación
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $tabla = $_GET['tabla'] ?? '';
    
    if ($tabla && $id > 0) {
        // Obtener ruta del archivo antes de eliminar
        $stmt = $conn->prepare("SELECT archivo_ruta FROM $tabla WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            // Eliminar archivo físico
            if (file_exists($row['archivo_ruta'])) {
                unlink($row['archivo_ruta']);
            }
        }
        $stmt->close();
        
        // Eliminar registro de la base de datos
        $stmt = $conn->prepare("DELETE FROM $tabla WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=deleted");
        exit;
    }
}

// Procesar actualización
if (isset($_POST['update'])) {
    $id = intval($_POST['id']);
    $tabla = $_POST['tabla'] ?? '';
    
    if ($tabla && $id > 0) {
        switch($tabla) {
            case 'localizacion_terceros':
                $nombre = $_POST['nombre'];
                $cargo = $_POST['cargo'];
                $fecha_inicio = $_POST['fecha_inicio'];
                $fecha_fin = $_POST['fecha_fin'];
                $stmt = $conn->prepare("UPDATE localizacion_terceros SET nombre = ?, cargo = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $nombre, $cargo, $fecha_inicio, $fecha_fin, $id);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'trabajadores':
                $nombre = $_POST['nombre'];
                $cargo = $_POST['cargo'];
                $fecha_inicio = $_POST['fecha_inicio'];
                $fecha_fin = $_POST['fecha_fin'];
                $stmt = $conn->prepare("UPDATE trabajadores SET nombre = ?, cargo = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $nombre, $cargo, $fecha_inicio, $fecha_fin, $id);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'cts':
                $nombre = $_POST['nombre'];
                $fecha = $_POST['fecha'];
                $stmt = $conn->prepare("UPDATE cts SET nombre = ?, fecha_registro = ? WHERE id = ?");
                $stmt->bind_param("ssi", $nombre, $fecha, $id);
                $stmt->execute();
                $stmt->close();
                break;
                
            case 'tercera_categoria':
            case 'planilla_mensual':
            case 'afp_onp':
                $fecha = $_POST['fecha'];
                $stmt = $conn->prepare("UPDATE $tabla SET fecha_registro = ? WHERE id = ?");
                $stmt->bind_param("si", $fecha, $id);
                $stmt->execute();
                $stmt->close();
                break;
        }
        
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=updated");
        exit;
    }
}

// Procesar formularios
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'deleted') {
        $mensaje = "Registro eliminado exitosamente";
        $tipo_mensaje = "success";
    } elseif ($_GET['msg'] == 'updated') {
        $mensaje = "Registro actualizado exitosamente";
        $tipo_mensaje = "success";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['update'])) {
    $seccion = $_POST['seccion'] ?? '';
    
    try {
        switch($seccion) {
            case 'sunat':
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO sunat (archivo_nombre, archivo_ruta) VALUES (?, ?)");
                                $stmt->bind_param("ss", $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) SUNAT exitosamente";
                        $tipo_mensaje = "success";
                    } else {
                        $mensaje = "No se pudo guardar ningún archivo";
                        $tipo_mensaje = "error";
                    }
                }
                break;
                
            case 'tercera':
                $fecha = $_POST['fecha'] ?? '';
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4 && $fecha) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO tercera_categoria (fecha_registro, archivo_nombre, archivo_ruta) VALUES (?, ?, ?)");
                                $stmt->bind_param("sss", $fecha, $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) 3ra Categoría exitosamente";
                        $tipo_mensaje = "success";
                    }
                } else {
                    $mensaje = "Error: Debe seleccionar archivos y una fecha";
                    $tipo_mensaje = "error";
                }
                break;
                
            case 'planilla':
                $fecha = $_POST['fecha'] ?? '';
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4 && $fecha) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO planilla_mensual (fecha_registro, archivo_nombre, archivo_ruta) VALUES (?, ?, ?)");
                                $stmt->bind_param("sss", $fecha, $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) Planilla Mensual exitosamente";
                        $tipo_mensaje = "success";
                    }
                }
                break;
                
            case 'afp':
                $fecha = $_POST['fecha'] ?? '';
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4 && $fecha) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO afp_onp (fecha_registro, archivo_nombre, archivo_ruta) VALUES (?, ?, ?)");
                                $stmt->bind_param("sss", $fecha, $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) AFP-ONP exitosamente";
                        $tipo_mensaje = "success";
                    }
                }
                break;
                
            case 'localizacion':
                $nombre = $_POST['nombre'] ?? '';
                $cargo = $_POST['cargo'] ?? '';
                $fecha_inicio = $_POST['fecha_inicio'] ?? '';
                $fecha_fin = $_POST['fecha_fin'] ?? '';
                
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4 && $nombre && $cargo && $fecha_inicio && $fecha_fin) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO localizacion_terceros (nombre, cargo, fecha_inicio, fecha_fin, archivo_nombre, archivo_ruta) VALUES (?, ?, ?, ?, ?, ?)");
                                $stmt->bind_param("ssssss", $nombre, $cargo, $fecha_inicio, $fecha_fin, $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) de Localización de Terceros exitosamente";
                        $tipo_mensaje = "success";
                    }
                } else {
                    $mensaje = "Error: Complete todos los campos obligatorios y seleccione al menos un archivo";
                    $tipo_mensaje = "error";
                }
                break;
                
            case 'trabajadores':
                $nombre = $_POST['nombre'] ?? '';
                $cargo = $_POST['cargo'] ?? '';
                $fecha_inicio = $_POST['fecha_inicio'] ?? '';
                $fecha_fin = $_POST['fecha_fin'] ?? '';
                
                if ($nombre && $cargo && $fecha_inicio && $fecha_fin) {
                    $contador = 0;
                    
                    // Procesar contratos
                    if (isset($_FILES['contratos']) && $_FILES['contratos']['error'][0] != 4) {
                        foreach ($_FILES['contratos']['tmp_name'] as $key => $tmp_name) {
                            if ($_FILES['contratos']['error'][$key] == 0) {
                                $filename = time() . '_' . $key . '_' . basename($_FILES['contratos']['name'][$key]);
                                $filepath = $upload_dir . $filename;
                                
                                if (move_uploaded_file($tmp_name, $filepath)) {
                                    $tipo = 'contrato';
                                    $stmt = $conn->prepare("INSERT INTO trabajadores (nombre, cargo, fecha_inicio, fecha_fin, tipo_archivo, archivo_nombre, archivo_ruta) VALUES (?, ?, ?, ?, ?, ?, ?)");
                                    $stmt->bind_param("sssssss", $nombre, $cargo, $fecha_inicio, $fecha_fin, $tipo, $_FILES['contratos']['name'][$key], $filepath);
                                    if($stmt->execute()) {
                                        $contador++;
                                    }
                                    $stmt->close();
                                }
                            }
                        }
                    }
                    
                    // Procesar otros archivos
                    if (isset($_FILES['otros_archivos']) && $_FILES['otros_archivos']['error'][0] != 4) {
                        foreach ($_FILES['otros_archivos']['tmp_name'] as $key => $tmp_name) {
                            if ($_FILES['otros_archivos']['error'][$key] == 0) {
                                $filename = time() . '_' . $key . '_' . basename($_FILES['otros_archivos']['name'][$key]);
                                $filepath = $upload_dir . $filename;
                                
                                if (move_uploaded_file($tmp_name, $filepath)) {
                                    $tipo = 'otros';
                                    $stmt = $conn->prepare("INSERT INTO trabajadores (nombre, cargo, fecha_inicio, fecha_fin, tipo_archivo, archivo_nombre, archivo_ruta) VALUES (?, ?, ?, ?, ?, ?, ?)");
                                    $stmt->bind_param("sssssss", $nombre, $cargo, $fecha_inicio, $fecha_fin, $tipo, $_FILES['otros_archivos']['name'][$key], $filepath);
                                    if($stmt->execute()) {
                                        $contador++;
                                    }
                                    $stmt->close();
                                }
                            }
                        }
                    }
                    
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) de Trabajadores exitosamente";
                        $tipo_mensaje = "success";
                    } else {
                        $mensaje = "Error: Debe seleccionar al menos un archivo (contrato u otro)";
                        $tipo_mensaje = "error";
                    }
                } else {
                    $mensaje = "Error: Complete todos los campos obligatorios (Nombre, Cargo, Fechas)";
                    $tipo_mensaje = "error";
                }
                break;
                
            case 'cts':
                $nombre = $_POST['nombre'] ?? '';
                $fecha = $_POST['fecha'] ?? '';
                if (isset($_FILES['archivos']) && $_FILES['archivos']['error'][0] != 4 && $nombre && $fecha) {
                    $contador = 0;
                    foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {
                        if ($_FILES['archivos']['error'][$key] == 0) {
                            $filename = time() . '_' . $key . '_' . basename($_FILES['archivos']['name'][$key]);
                            $filepath = $upload_dir . $filename;
                            
                            if (move_uploaded_file($tmp_name, $filepath)) {
                                $stmt = $conn->prepare("INSERT INTO cts (nombre, fecha_registro, archivo_nombre, archivo_ruta) VALUES (?, ?, ?, ?)");
                                $stmt->bind_param("ssss", $nombre, $fecha, $_FILES['archivos']['name'][$key], $filepath);
                                if($stmt->execute()) {
                                    $contador++;
                                }
                                $stmt->close();
                            }
                        }
                    }
                    if($contador > 0) {
                        $mensaje = "Se guardaron $contador archivo(s) CTS exitosamente";
                        $tipo_mensaje = "success";
                    }
                }
                break;
        }
    } catch (Exception $e) {
        $mensaje = "Error al procesar: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// Funciones para obtener datos
function obtenerRegistros($conn, $tabla, $mes = null, $anio = null) {
    $query = "SELECT * FROM $tabla";
    
    // Filtrar por mes y año si aplica
    if ($mes && $anio && in_array($tabla, ['tercera_categoria', 'planilla_mensual', 'afp_onp', 'cts'])) {
        $query .= " WHERE MONTH(fecha_registro) = $mes AND YEAR(fecha_registro) = $anio";
    }
    
    $query .= " ORDER BY fecha_subida DESC";
    
    $result = $conn->query($query);
    $registros = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $registros[] = $row;
        }
    }
    
    return $registros;
}

function obtenerMesesDisponibles($conn, $tabla) {
    $query = "SELECT DISTINCT YEAR(fecha_registro) as anio, MONTH(fecha_registro) as mes 
              FROM $tabla 
              ORDER BY anio DESC, mes DESC";
    
    $result = $conn->query($query);
    $meses = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $meses[] = $row;
        }
    }
    
    return $meses;
}

// Función aditiva, solo de presentación: elige un ícono Font Awesome según la
// extensión del archivo. No lee ni modifica nada en base de datos.
function iconoPorExtension($nombreArchivo) {
    $ext = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
    switch ($ext) {
        case 'pdf': return 'fa-file-pdf';
        case 'doc': case 'docx': return 'fa-file-word';
        case 'xls': case 'xlsx': return 'fa-file-excel';
        case 'jpg': case 'jpeg': case 'png': case 'gif': return 'fa-file-image';
        case 'zip': case 'rar': return 'fa-file-zipper';
        default: return 'fa-file';
    }
}

// Bloque aditivo y aislado, solo de presentación (KPIs del header): cuenta
// documentos reales por sección. No modifica ninguna consulta ni variable existente.
function contarDocumentos($conn, $tabla) {
    $result = $conn->query("SELECT COUNT(*) as total FROM $tabla");
    return $result ? (int)$result->fetch_assoc()['total'] : 0;
}

function contarDocumentosEsteMes($conn, $tabla) {
    $result = $conn->query("SELECT COUNT(*) as total FROM $tabla WHERE MONTH(fecha_subida) = MONTH(CURDATE()) AND YEAR(fecha_subida) = YEAR(CURDATE())");
    return $result ? (int)$result->fetch_assoc()['total'] : 0;
}

$tablas_documentos = ['sunat', 'tercera_categoria', 'planilla_mensual', 'afp_onp', 'localizacion_terceros', 'trabajadores', 'cts'];
$conteo_total_documentos = 0;
$conteo_documentos_mes = 0;
$conteo_secciones_sin_documentos = 0;
foreach ($tablas_documentos as $tabla_doc) {
    $total_tabla = contarDocumentos($conn, $tabla_doc);
    $conteo_total_documentos += $total_tabla;
    $conteo_documentos_mes += contarDocumentosEsteMes($conn, $tabla_doc);
    if ($total_tabla === 0) {
        $conteo_secciones_sin_documentos++;
    }
}
$conteo_secciones_activas = count($tablas_documentos) - $conteo_secciones_sin_documentos;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Datos Contables - Centro de Gestión Documental</title>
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
            gap: 10px;
            box-shadow: 0 3px 14px rgba(123,45,139,.30);
            border: none;
            margin-bottom: 0;
        }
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

        /* ===== KPIs ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px;
            margin-bottom: 0;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid rgba(123,45,139,.14);
            border-top: 3px solid var(--header-bg);
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: none;
            gap: 0;
        }
        .stat-card.danger { border-top-color: var(--danger); }
        .stat-card.warning { border-top-color: var(--warning); }
        .stat-card.success { border-top-color: var(--success); }
        .stat-card.info { border-top-color: #3b82f6; }
        
        .stat-icon { display: none; }
        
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

        /* ===== TABS ===== */
        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 0;
        }
        .tab-button {
            padding: 6px 12px;
            border: 1px solid rgba(123,45,139,.20);
            background: #fff;
            color: var(--text-muted);
            border-radius: 7px;
            font-size: .75rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .tab-button:hover { background: #f9f5ff; border-color: var(--header-bg); color: var(--header-bg); }
        .tab-button.active {
            background: var(--header-bg);
            border-color: var(--header-bg);
            color: #fff;
            box-shadow: none;
        }

        .content-section { display: none; }
        .content-section.active { display: block; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* ===== CARDS (form & documents) ===== */
        .section-wrapper {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 0;
        }
        @media (min-width: 992px) { 
            .section-wrapper { flex-direction: row; align-items: flex-start; } 
            .form-card { flex: 1; } 
            .documents-card { flex: 2; } 
        }
        
        .form-card, .documents-card {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,.20);
            border: none;
        }
        .documents-card {
            max-height: 700px;
            overflow-y: auto;
        }
        
        .section-title {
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
        .section-title i { color: var(--header-bg); font-size: .92rem; }

        /* ===== FORMS ===== */
        .two-column {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 14px;
        }
        .form-group { margin-bottom: 10px; display: flex; flex-direction: column; gap: 4px; }
        label {
            font-size: .75rem;
            font-weight: 600;
            color: var(--title-color);
            margin: 0;
            display: block;
        }
        .required { color: var(--danger); }
        
        input[type="text"], input[type="date"], select {
            padding: 7px 10px;
            border: 1.5px solid rgba(123,45,139,.20);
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
        input[type="text"]:focus, input[type="date"]:focus, select:focus { border-color: var(--header-bg); }

        /* ===== DROPZONE ===== */
        .dropzone {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            border: 1.5px dashed rgba(123,45,139,.30);
            border-radius: 7px;
            background: #f9f5ff;
            padding: 12px;
            cursor: pointer;
            transition: all 0.2s;
            text-align: center;
        }
        .dropzone:hover { border-color: var(--header-bg); background: #f3e8ff; }
        .dropzone-icon { color: var(--header-bg); font-size: 1.2rem; }
        .dropzone-text { font-size: .75rem; color: var(--title-color); font-weight: 600; }
        .dropzone-hint { font-size: .65rem; color: var(--text-muted); }
        .dropzone-input { display: none; }
        
        .file-preview { font-size: .75rem; margin-top: 6px; color: var(--title-color); }

        /* ===== BUTTONS ===== */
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
            margin-top: 8px;
        }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-primary { background: var(--header-bg); color: #fff; }
        
        /* ===== DOCUMENTS TABLE ===== */
        .documents-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding-bottom: 0;
            border: none;
        }
        .doc-count-chip {
            background: #f9f5ff;
            color: var(--header-bg);
            padding: 3px 8px;
            border-radius: 20px;
            font-size: .70rem;
            font-weight: 700;
        }
        .filter-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .filter-field { flex: 1; display: flex; flex-direction: column; gap: 4px; min-width: 150px; }
        .filter-field label { font-size: .7rem; text-transform: uppercase; color: var(--text-muted); }
        
        .documents-table {
            width: 100%;
            border-collapse: collapse;
        }
        .documents-table th {
            background: #f9f5ff;
            color: var(--header-bg);
            padding: 8px 10px;
            text-align: left;
            font-size: .75rem;
            font-weight: 700;
            border-bottom: 2px solid rgba(123,45,139,.1);
            text-transform: none;
            letter-spacing: normal;
        }
        .documents-table td {
            padding: 10px;
            font-size: .80rem;
            border-bottom: 1px solid #eee;
            color: var(--text-main);
        }
        .documents-table tbody tr:hover td { background: #fafafa; }
        
        .doc-name-cell { display: flex; align-items: center; gap: 6px; font-weight: 600; }
        .doc-icon { color: var(--info); width: auto; font-size: .9rem; }
        
        .month-badge {
            background: #f1f5f9;
            color: var(--text-muted);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: .7rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .action-buttons { display: flex; gap: 4px; flex-wrap: wrap; }
        .btn-icon {
            width: 26px; height: 26px;
            border-radius: 5px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: .75rem;
            cursor: pointer;
            text-decoration: none;
            transition: opacity 0.2s;
        }
        .btn-download { background: var(--success); }
        .btn-preview { background: var(--info); }
        .btn-edit { background: var(--warning); }
        .btn-delete { background: var(--danger); }
        .btn-icon:hover { opacity: 0.8; color: #fff; }

        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(22,2,56,0.6);
            animation: fadeIn 0.2s ease;
        }
        .modal-content {
            background: var(--card-bg);
            margin: 5% auto;
            padding: 22px;
            border-radius: 16px;
            width: 90%;
            max-width: 520px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            border: none;
            color: var(--text-main);
        }
        .close-modal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            line-height: 1;
        }
        .close-modal:hover { color: var(--danger); }
        
        .mensaje {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 12px;
            animation: fadeIn 0.3s ease;
            box-shadow: none;
        }
        .mensaje.success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .mensaje.error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        
        .no-documents {
            text-align: center;
            padding: 30px;
            color: var(--text-muted);
            font-size: .85rem;
        }
        .no-documents i { font-size: 2rem; color: #e2e8f0; margin-bottom: 10px; display: block; opacity: 1; }
        
        @media (max-width: 768px) {
            .documents-table thead { display: none; }
            .documents-table, .documents-table tbody, .documents-table tr, .documents-table td { display: block; width: 100%; }
            .documents-table tbody tr { margin-bottom: 10px; border: 1px solid #eee; border-radius: 7px; padding: 10px; background: #fff; }
            .documents-table td { padding: 4px 0; border: none; }
            .documents-table td::before {
                content: attr(data-label);
                display: block;
                font-size: 0.65rem;
                font-weight: 700;
                color: var(--text-muted);
                margin-bottom: 2px;
            }
        }
</style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <div>
                <div class="page-header-eyebrow">Centro de Gestión Documental</div>
                <h1 class="page-header-title"><i class="fas fa-building-columns"></i> Datos Contables</h1>
                <p class="page-header-desc">Administra documentos tributarios y de recursos humanos.</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card secondary">
                <div class="stat-icon"><i class="fas fa-folder-open"></i></div>
                <div>
                    <div class="stat-value"><?php echo $conteo_total_documentos; ?></div>
                    <div class="stat-label">Total de documentos</div>
                </div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon"><i class="fas fa-calendar-plus"></i></div>
                <div>
                    <div class="stat-value"><?php echo $conteo_documentos_mes; ?></div>
                    <div class="stat-label">Subidos este mes</div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
                <div>
                    <div class="stat-value"><?php echo $conteo_secciones_sin_documentos; ?></div>
                    <div class="stat-label">Secciones sin documentos</div>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="stat-value"><?php echo $conteo_secciones_activas; ?> / <?php echo count($tablas_documentos); ?></div>
                    <div class="stat-label">Secciones activas</div>
                </div>
            </div>
        </div>

        <?php if ($mensaje): ?>
        <div class="mensaje <?php echo $tipo_mensaje; ?>">
            <?php echo $mensaje; ?>
        </div>
        <?php endif; ?>

        <div class="tabs">
            <button class="tab-button active" onclick="showTab('sunat', this)"><i class="fas fa-file-invoice"></i> SUNAT</button>
            <button class="tab-button" onclick="showTab('tercera', this)"><i class="fas fa-receipt"></i> 3ra Categoría</button>
            <button class="tab-button" onclick="showTab('planilla', this)"><i class="fas fa-briefcase"></i> Planilla Mensual</button>
            <button class="tab-button" onclick="showTab('afp', this)"><i class="fas fa-piggy-bank"></i> AFP-ONP Mensual</button>
            <button class="tab-button" onclick="showTab('localizacion', this)"><i class="fas fa-location-dot"></i> Localización de Terceros</button>
            <button class="tab-button" onclick="showTab('trabajadores', this)"><i class="fas fa-user-tie"></i> Trabajadores</button>
            <button class="tab-button" onclick="showTab('cts', this)"><i class="fas fa-hand-holding-dollar"></i> CTS</button>
        </div>

        <!-- SUNAT -->
        <div id="sunat" class="content-section active">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-file-invoice"></i> SUNAT — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('sunat')">
                        <input type="hidden" name="seccion" value="sunat">
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="sunat-files">
                                <input type="file" name="archivos[]" id="sunat-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="sunat-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'sunat');
                    $totalSeccion = count($registros);
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-sunat">Buscar documento</label>
                            <input type="text" id="buscar-sunat" placeholder="Nombre de archivo…" oninput="filtrarPorTexto('sunat', this.value)">
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th>Fecha de Subida</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-sunat">
                            <?php foreach ($registros as $reg): ?>
                            <tr>
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Fecha de Subida"><?php echo date('d/m/Y H:i', strtotime($reg['fecha_subida'])); ?></td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'sunat')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 3RA CATEGORIA -->
        <div id="tercera" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-receipt"></i> 3ra Categoría — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('tercera')">
                        <input type="hidden" name="seccion" value="tercera">
                        <div class="form-group">
                            <label>Fecha <span class="required">*</span></label>
                            <input type="date" name="fecha" id="tercera-fecha" required>
                        </div>
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="tercera-files">
                                <input type="file" name="archivos[]" id="tercera-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="tercera-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'tercera_categoria');
                    $totalSeccion = count($registros);
                    $meses = obtenerMesesDisponibles($conn, 'tercera_categoria');
                    $meses_nombre = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-tercera">Buscar documento</label>
                            <input type="text" id="buscar-tercera" placeholder="Nombre de archivo…" oninput="filtrarPorTexto('tercera', this.value)">
                        </div>
                        <div class="filter-field">
                            <label for="mes-tercera">Mes</label>
                            <select id="mes-tercera" onchange="filtrarPorMes('tercera', this.value)">
                                <option value="">Todos los meses</option>
                                <?php foreach ($meses as $mes): ?>
                                <option value="<?php echo $mes['anio'] . '-' . $mes['mes']; ?>">
                                    <?php echo $meses_nombre[$mes['mes']] . ' ' . $mes['anio']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th>Fecha Registro</th>
                                <th>Mes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-tercera">
                            <?php foreach ($registros as $reg): ?>
                            <tr data-fecha="<?php echo date('Y-n', strtotime($reg['fecha_registro'])); ?>">
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($reg['fecha_registro'])); ?></td>
                                <td data-label="Mes"><span class="month-badge"><?php echo $meses_nombre[date('n', strtotime($reg['fecha_registro']))] . ' ' . date('Y', strtotime($reg['fecha_registro'])); ?></span></td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditar(<?php echo $reg['id']; ?>, 'tercera_categoria', '<?php echo $reg['fecha_registro']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'tercera_categoria')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- PLANILLA MENSUAL -->
        <div id="planilla" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-briefcase"></i> Planilla Mensual — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('planilla')">
                        <input type="hidden" name="seccion" value="planilla">
                        <div class="form-group">
                            <label>Fecha <span class="required">*</span></label>
                            <input type="date" name="fecha" id="planilla-fecha" required>
                        </div>
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="planilla-files">
                                <input type="file" name="archivos[]" id="planilla-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="planilla-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'planilla_mensual');
                    $totalSeccion = count($registros);
                    $meses = obtenerMesesDisponibles($conn, 'planilla_mensual');
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-planilla">Buscar documento</label>
                            <input type="text" id="buscar-planilla" placeholder="Nombre de archivo…" oninput="filtrarPorTexto('planilla', this.value)">
                        </div>
                        <div class="filter-field">
                            <label for="mes-planilla">Mes</label>
                            <select id="mes-planilla" onchange="filtrarPorMes('planilla', this.value)">
                                <option value="">Todos los meses</option>
                                <?php foreach ($meses as $mes): ?>
                                <option value="<?php echo $mes['anio'] . '-' . $mes['mes']; ?>">
                                    <?php echo $meses_nombre[$mes['mes']] . ' ' . $mes['anio']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th>Fecha Registro</th>
                                <th>Mes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-planilla">
                            <?php foreach ($registros as $reg): ?>
                            <tr data-fecha="<?php echo date('Y-n', strtotime($reg['fecha_registro'])); ?>">
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($reg['fecha_registro'])); ?></td>
                                <td data-label="Mes"><span class="month-badge"><?php echo $meses_nombre[date('n', strtotime($reg['fecha_registro']))] . ' ' . date('Y', strtotime($reg['fecha_registro'])); ?></span></td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditar(<?php echo $reg['id']; ?>, 'planilla_mensual', '<?php echo $reg['fecha_registro']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'planilla_mensual')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- AFP-ONP MENSUAL -->
        <div id="afp" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-piggy-bank"></i> AFP-ONP Mensual — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('afp')">
                        <input type="hidden" name="seccion" value="afp">
                        <div class="form-group">
                            <label>Fecha <span class="required">*</span></label>
                            <input type="date" name="fecha" id="afp-fecha" required>
                        </div>
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="afp-files">
                                <input type="file" name="archivos[]" id="afp-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="afp-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'afp_onp');
                    $totalSeccion = count($registros);
                    $meses = obtenerMesesDisponibles($conn, 'afp_onp');
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-afp">Buscar documento</label>
                            <input type="text" id="buscar-afp" placeholder="Nombre de archivo…" oninput="filtrarPorTexto('afp', this.value)">
                        </div>
                        <div class="filter-field">
                            <label for="mes-afp">Mes</label>
                            <select id="mes-afp" onchange="filtrarPorMes('afp', this.value)">
                                <option value="">Todos los meses</option>
                                <?php foreach ($meses as $mes): ?>
                                <option value="<?php echo $mes['anio'] . '-' . $mes['mes']; ?>">
                                    <?php echo $meses_nombre[$mes['mes']] . ' ' . $mes['anio']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Archivo</th>
                                <th>Fecha Registro</th>
                                <th>Mes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-afp">
                            <?php foreach ($registros as $reg): ?>
                            <tr data-fecha="<?php echo date('Y-n', strtotime($reg['fecha_registro'])); ?>">
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($reg['fecha_registro'])); ?></td>
                                <td data-label="Mes"><span class="month-badge"><?php echo $meses_nombre[date('n', strtotime($reg['fecha_registro']))] . ' ' . date('Y', strtotime($reg['fecha_registro'])); ?></span></td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditar(<?php echo $reg['id']; ?>, 'afp_onp', '<?php echo $reg['fecha_registro']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'afp_onp')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- LOCALIZACIÓN DE TERCEROS -->
        <div id="localizacion" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-location-dot"></i> Localización de Terceros — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('localizacion')">
                        <input type="hidden" name="seccion" value="localizacion">
                        <div class="two-column">
                            <div class="form-group">
                                <label>Nombre <span class="required">*</span></label>
                                <input type="text" name="nombre" id="localizacion-nombre" placeholder="Ingrese el nombre" required>
                            </div>
                            <div class="form-group">
                                <label>Cargo <span class="required">*</span></label>
                                <input type="text" name="cargo" id="localizacion-cargo" placeholder="Ingrese el cargo" required>
                            </div>
                        </div>
                        <div class="two-column">
                            <div class="form-group">
                                <label>Fecha Inicio Contrato <span class="required">*</span></label>
                                <input type="date" name="fecha_inicio" id="localizacion-inicio" required>
                            </div>
                            <div class="form-group">
                                <label>Fecha Fin Contrato <span class="required">*</span></label>
                                <input type="date" name="fecha_fin" id="localizacion-fin" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="localizacion-files">
                                <input type="file" name="archivos[]" id="localizacion-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="localizacion-files-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'localizacion_terceros');
                    $totalSeccion = count($registros);
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-localizacion">Buscar documento</label>
                            <input type="text" id="buscar-localizacion" placeholder="Nombre, cargo o archivo…" oninput="filtrarPorTexto('localizacion', this.value)">
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cargo</th>
                                <th>Periodo Contrato</th>
                                <th>Archivo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-localizacion">
                            <?php foreach ($registros as $reg): ?>
                            <tr>
                                <td data-label="Nombre"><strong><?php echo htmlspecialchars($reg['nombre']); ?></strong></td>
                                <td data-label="Cargo"><?php echo htmlspecialchars($reg['cargo']); ?></td>
                                <td data-label="Periodo Contrato">
                                    <span class="month-badge">
                                        <i class="fas fa-calendar-days"></i> <?php echo date('d/m/Y', strtotime($reg['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($reg['fecha_fin'])); ?>
                                    </span>
                                </td>
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditarTerceros(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['nombre']); ?>', '<?php echo htmlspecialchars($reg['cargo']); ?>', '<?php echo $reg['fecha_inicio']; ?>', '<?php echo $reg['fecha_fin']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'localizacion_terceros')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TRABAJADORES -->
        <div id="trabajadores" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-user-tie"></i> Trabajadores — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('trabajadores')">
                        <input type="hidden" name="seccion" value="trabajadores">
                        <div class="two-column">
                            <div class="form-group">
                                <label>Nombre <span class="required">*</span></label>
                                <input type="text" name="nombre" id="trabajador-nombre" placeholder="Ingrese el nombre del trabajador" required>
                            </div>
                            <div class="form-group">
                                <label>Cargo <span class="required">*</span></label>
                                <input type="text" name="cargo" id="trabajador-cargo" placeholder="Ingrese el cargo" required>
                            </div>
                        </div>
                        <div class="two-column">
                            <div class="form-group">
                                <label>Fecha Inicio Contrato <span class="required">*</span></label>
                                <input type="date" name="fecha_inicio" id="trabajador-inicio" required>
                            </div>
                            <div class="form-group">
                                <label>Fecha Fin Contrato <span class="required">*</span></label>
                                <input type="date" name="fecha_fin" id="trabajador-fin" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subir Contratos</label>
                            <label class="dropzone" for="trabajador-contratos">
                                <input type="file" name="contratos[]" id="trabajador-contratos" multiple class="dropzone-input">
                                <i class="fas fa-file-contract dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre contratos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="trabajador-contratos-preview"></div>
                        </div>
                        <div class="form-group">
                            <label>Otros Archivos</label>
                            <label class="dropzone" for="trabajador-otros">
                                <input type="file" name="otros_archivos[]" id="trabajador-otros" multiple class="dropzone-input">
                                <i class="fas fa-paperclip dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="trabajador-otros-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'trabajadores');
                    $totalSeccion = count($registros);
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-trabajadores">Buscar documento</label>
                            <input type="text" id="buscar-trabajadores" placeholder="Nombre, cargo o archivo…" oninput="filtrarPorTexto('trabajadores', this.value)">
                        </div>
                        <div class="filter-field">
                            <label for="tipo-trabajadores">Tipo</label>
                            <select id="tipo-trabajadores" onchange="filtrarPorTipo('trabajadores', this.value)">
                                <option value="">Todos</option>
                                <option value="contrato">Contrato</option>
                                <option value="otros">Otros</option>
                            </select>
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cargo</th>
                                <th>Periodo Contrato</th>
                                <th>Tipo</th>
                                <th>Archivo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-trabajadores">
                            <?php foreach ($registros as $reg): ?>
                            <tr data-tipo="<?php echo htmlspecialchars($reg['tipo_archivo']); ?>">
                                <td data-label="Nombre"><strong><?php echo htmlspecialchars($reg['nombre']); ?></strong></td>
                                <td data-label="Cargo"><?php echo htmlspecialchars($reg['cargo']); ?></td>
                                <td data-label="Periodo Contrato">
                                    <span class="month-badge">
                                        <i class="fas fa-calendar-days"></i> <?php echo date('d/m/Y', strtotime($reg['fecha_inicio'])); ?> - <?php echo date('d/m/Y', strtotime($reg['fecha_fin'])); ?>
                                    </span>
                                </td>
                                <td data-label="Tipo">
                                    <?php if ($reg['tipo_archivo'] == 'contrato'): ?>
                                    <span class="month-badge" style="background:#FFF4E5; color:#B45309;"><i class="fas fa-file-contract"></i> Contrato</span>
                                    <?php else: ?>
                                    <span class="month-badge"><i class="fas fa-paperclip"></i> Otros</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditarTrabajador(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['nombre']); ?>', '<?php echo htmlspecialchars($reg['cargo']); ?>', '<?php echo $reg['fecha_inicio']; ?>', '<?php echo $reg['fecha_fin']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'trabajadores')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- CTS -->
        <div id="cts" class="content-section">
            <div class="section-wrapper">
                <div class="form-card">
                    <h2 class="section-title"><i class="fas fa-hand-holding-dollar"></i> CTS — Subir Documentos</h2>
                    <form method="POST" enctype="multipart/form-data" onsubmit="return validateForm('cts')">
                        <input type="hidden" name="seccion" value="cts">
                        <div class="two-column">
                            <div class="form-group">
                                <label>Nombre <span class="required">*</span></label>
                                <input type="text" name="nombre" id="cts-nombre" placeholder="Ingrese el nombre" required>
                            </div>
                            <div class="form-group">
                                <label>Fecha <span class="required">*</span></label>
                                <input type="date" name="fecha" id="cts-fecha" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subir Archivos <span class="required">*</span></label>
                            <label class="dropzone" for="cts-files">
                                <input type="file" name="archivos[]" id="cts-files" multiple required class="dropzone-input">
                                <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                                <span class="dropzone-text">Arrastre archivos aquí o <strong>seleccione archivos</strong></span>
                                <span class="dropzone-hint">PDF, JPG, PNG, DOC, XLS — múltiples archivos permitidos</span>
                            </label>
                            <div class="file-preview" id="cts-preview"></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Guardar Documentos</button>
                    </form>
                </div>

                <div class="documents-card">
                    <?php
                    $registros = obtenerRegistros($conn, 'cts');
                    $totalSeccion = count($registros);
                    $meses = obtenerMesesDisponibles($conn, 'cts');
                    ?>
                    <div class="documents-card-header">
                        <h3 class="section-title"><i class="fas fa-folder-open"></i> Documentos Guardados</h3>
                        <span class="doc-count-chip"><?php echo $totalSeccion; ?> documento<?php echo $totalSeccion == 1 ? '' : 's'; ?></span>
                    </div>
                    <?php if ($totalSeccion > 0): ?>
                    <div class="filter-row">
                        <div class="filter-field filter-search">
                            <label for="buscar-cts">Buscar documento</label>
                            <input type="text" id="buscar-cts" placeholder="Nombre o archivo…" oninput="filtrarPorTexto('cts', this.value)">
                        </div>
                        <div class="filter-field">
                            <label for="mes-cts">Mes</label>
                            <select id="mes-cts" onchange="filtrarPorMes('cts', this.value)">
                                <option value="">Todos los meses</option>
                                <?php foreach ($meses as $mes): ?>
                                <option value="<?php echo $mes['anio'] . '-' . $mes['mes']; ?>">
                                    <?php echo $meses_nombre[$mes['mes']] . ' ' . $mes['anio']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <table class="documents-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Fecha Registro</th>
                                <th>Mes</th>
                                <th>Archivo</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tabla-cts">
                            <?php foreach ($registros as $reg): ?>
                            <tr data-fecha="<?php echo date('Y-n', strtotime($reg['fecha_registro'])); ?>">
                                <td data-label="Nombre"><strong><?php echo htmlspecialchars($reg['nombre']); ?></strong></td>
                                <td data-label="Fecha Registro"><?php echo date('d/m/Y', strtotime($reg['fecha_registro'])); ?></td>
                                <td data-label="Mes"><span class="month-badge"><?php echo $meses_nombre[date('n', strtotime($reg['fecha_registro']))] . ' ' . date('Y', strtotime($reg['fecha_registro'])); ?></span></td>
                                <td data-label="Archivo">
                                    <span class="doc-name-cell">
                                        <i class="fas <?php echo iconoPorExtension($reg['archivo_nombre']); ?> doc-icon"></i>
                                        <?php echo htmlspecialchars($reg['archivo_nombre']); ?>
                                    </span>
                                </td>
                                <td data-label="Acciones">
                                    <div class="action-buttons">
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" download class="btn-icon btn-download" title="Descargar"><i class="fas fa-download"></i></a>
                                        <a href="<?php echo htmlspecialchars($reg['archivo_ruta']); ?>" target="_blank" class="btn-icon btn-preview" title="Vista previa"><i class="fas fa-eye"></i></a>
                                        <button onclick="abrirModalEditarCTS(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['nombre']); ?>', '<?php echo $reg['fecha_registro']; ?>')" class="btn-icon btn-edit" title="Editar"><i class="fas fa-pen"></i></button>
                                        <button onclick="confirmarEliminar(<?php echo $reg['id']; ?>, 'cts')" class="btn-icon btn-delete" title="Eliminar"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="no-documents">
                        <i class="fas fa-folder-open"></i>
                        <p>No hay documentos guardados todavía</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Editar -->
    <div id="modalEditar" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="cerrarModal()">&times;</span>
            <h2 class="section-title"><i class="fas fa-pen"></i> Editar Registro</h2>
            <form id="formEditar" method="POST">
                <input type="hidden" name="update" value="1">
                <input type="hidden" name="id" id="edit-id">
                <input type="hidden" name="tabla" id="edit-tabla">
                <div id="campos-editar"></div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Actualizar</button>
            </form>
        </div>
    </div>

    <script>
        function showTab(tabName, btn) {
            document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));
            document.getElementById(tabName).classList.add('active');
            btn.classList.add('active');
        }

        // Preview de archivos
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                const previewId = this.id + '-preview';
                const preview = document.getElementById(previewId);
                
                if (preview && this.files.length > 0) {
                    let fileList = '<strong><i class="fas fa-folder-open"></i> Archivos seleccionados:</strong><br>';
                    for (let i = 0; i < this.files.length; i++) {
                        fileList += `<i class="fas fa-file"></i> ${this.files[i].name} (${formatBytes(this.files[i].size)})<br>`;
                    }
                    preview.innerHTML = fileList;
                } else if (preview) {
                    preview.innerHTML = '';
                }
            });
        });

        // Additivo: habilita arrastrar y soltar sobre las nuevas cajas .dropzone.
        // No reemplaza el listener de preview de arriba — solo asigna los archivos
        // soltados al <input> real y dispara un evento 'change' nativo, que ese
        // listener ya captura sin cambios.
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

        function formatBytes(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function validateForm(formType) {
            return true;
        }

        // Función para confirmar eliminación
        function confirmarEliminar(id, tabla) {
            if (confirm('¿Está seguro que desea eliminar este registro? Esta acción no se puede deshacer.')) {
                window.location.href = '?delete=' + id + '&tabla=' + tabla;
            }
        }

        // Función para filtrar por mes
        function filtrarPorMes(seccion, filtro) {
            const tablaId = 'tabla-' + seccion;
            const tabla = document.getElementById(tablaId);

            if (!tabla) return;

            const filas = tabla.getElementsByTagName('tr');

            for (let i = 0; i < filas.length; i++) {
                const fecha = filas[i].getAttribute('data-fecha');

                if (!filtro || filtro === '') {
                    filas[i].style.display = '';
                } else if (fecha === filtro) {
                    filas[i].style.display = '';
                } else {
                    filas[i].style.display = 'none';
                }
            }
        }

        // Additivo: búsqueda por texto sobre los documentos de una sección,
        // mismo patrón que filtrarPorMes (client-side, no toca backend).
        function filtrarPorTexto(seccion, texto) {
            const tabla = document.getElementById('tabla-' + seccion);
            if (!tabla) return;

            const filtro = texto.trim().toLowerCase();
            const filas = tabla.getElementsByTagName('tr');

            for (let i = 0; i < filas.length; i++) {
                const contenido = filas[i].textContent.toLowerCase();
                filas[i].style.display = (!filtro || contenido.includes(filtro)) ? '' : 'none';
            }
        }

        // Additivo: filtro por tipo de archivo (solo usado en Trabajadores,
        // única sección con la columna tipo_archivo real en base de datos).
        function filtrarPorTipo(seccion, tipo) {
            const tabla = document.getElementById('tabla-' + seccion);
            if (!tabla) return;

            const filas = tabla.getElementsByTagName('tr');
            for (let i = 0; i < filas.length; i++) {
                const filaTipo = filas[i].getAttribute('data-tipo');
                filas[i].style.display = (!tipo || filaTipo === tipo) ? '' : 'none';
            }
        }

        // Funciones para modales de edición
        function abrirModalEditar(id, tabla, fecha) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-tabla').value = tabla;
            
            const camposDiv = document.getElementById('campos-editar');
            camposDiv.innerHTML = `
                <div class="form-group">
                    <label>Fecha <span class="required">*</span></label>
                    <input type="date" name="fecha" value="${fecha}" required>
                </div>
            `;
            
            document.getElementById('modalEditar').style.display = 'block';
        }

        function abrirModalEditarTerceros(id, nombre, cargo, fecha_inicio, fecha_fin) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-tabla').value = 'localizacion_terceros';
            
            const camposDiv = document.getElementById('campos-editar');
            camposDiv.innerHTML = `
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" name="nombre" value="${nombre}" required>
                </div>
                <div class="form-group">
                    <label>Cargo <span class="required">*</span></label>
                    <input type="text" name="cargo" value="${cargo}" required>
                </div>
                <div class="two-column">
                    <div class="form-group">
                        <label>Fecha Inicio <span class="required">*</span></label>
                        <input type="date" name="fecha_inicio" value="${fecha_inicio}" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha Fin <span class="required">*</span></label>
                        <input type="date" name="fecha_fin" value="${fecha_fin}" required>
                    </div>
                </div>
            `;
            
            document.getElementById('modalEditar').style.display = 'block';
        }

        function abrirModalEditarTrabajador(id, nombre, cargo, fecha_inicio, fecha_fin) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-tabla').value = 'trabajadores';
            
            const camposDiv = document.getElementById('campos-editar');
            camposDiv.innerHTML = `
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" name="nombre" value="${nombre}" required>
                </div>
                <div class="form-group">
                    <label>Cargo <span class="required">*</span></label>
                    <input type="text" name="cargo" value="${cargo}" required>
                </div>
                <div class="two-column">
                    <div class="form-group">
                        <label>Fecha Inicio <span class="required">*</span></label>
                        <input type="date" name="fecha_inicio" value="${fecha_inicio}" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha Fin <span class="required">*</span></label>
                        <input type="date" name="fecha_fin" value="${fecha_fin}" required>
                    </div>
                </div>
            `;
            
            document.getElementById('modalEditar').style.display = 'block';
        }

        function abrirModalEditarCTS(id, nombre, fecha) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-tabla').value = 'cts';
            
            const camposDiv = document.getElementById('campos-editar');
            camposDiv.innerHTML = `
                <div class="form-group">
                    <label>Nombre <span class="required">*</span></label>
                    <input type="text" name="nombre" value="${nombre}" required>
                </div>
                <div class="form-group">
                    <label>Fecha <span class="required">*</span></label>
                    <input type="date" name="fecha" value="${fecha}" required>
                </div>
            `;
            
            document.getElementById('modalEditar').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('modalEditar').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera de él
        window.onclick = function(event) {
            const modal = document.getElementById('modalEditar');
            if (event.target == modal) {
                cerrarModal();
            }
        }

        // Auto-ocultar mensaje después de 5 segundos
        const mensaje = document.querySelector('.mensaje');
        if (mensaje) {
            setTimeout(() => {
                mensaje.style.transition = 'opacity 0.5s';
                mensaje.style.opacity = '0';
                setTimeout(() => mensaje.remove(), 500);
            }, 5000);
        }
    </script>
</body>
</html>
<?php
// Cerrar conexión al final
$conn->close();
?>