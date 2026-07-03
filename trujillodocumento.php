<?php
require_once 'verificar_permisos.php';
$servername = "localhost";
$username = "u188616411_trujillo";
$password = "Piero2007-";
$dbname = "u188616411_trujillo";

// Función para establecer mensajes flash
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Función para obtener y borrar mensajes flash
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}
// ========================================
// FUNCIÓN PARA SINCRONIZAR CON CLIENTE
// ========================================
function sincronizarDocumentoConCliente($manzana, $lote, $ruta_archivo, $nombre_original, $file_size, $file_type, $categoria, $conn) {
    try {
        // 1. Buscar cliente del lote
        $sql_cliente = "SELECT id, dni, nombres, apellidos 
                        FROM clientes 
                        WHERE manzana = ? AND lote = ? 
                        AND estado != 'desistido'
                        ORDER BY fecha_registro DESC 
                        LIMIT 1";
        
        $stmt_cliente = $conn->prepare($sql_cliente);
        $stmt_cliente->execute([$manzana, $lote]);
        
        if ($stmt_cliente->rowCount() > 0) {
            $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
            $cliente_id = $cliente['id'];
            $cliente_dni = $cliente['dni'];
            $cliente_nombre = $cliente['nombres'] . ' ' . $cliente['apellidos'];
            
            // 2. Crear directorio del cliente
            $directorio_cliente = "documentos_clientes/cliente_" . $cliente_id . "/";
            if (!file_exists($directorio_cliente)) {
                mkdir($directorio_cliente, 0755, true);
            }
            
            // 3. Copiar archivo
            $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
            $nombre_copia = time() . "_lote_" . uniqid() . "." . $extension;
            $ruta_copia = $directorio_cliente . $nombre_copia;
            
            if (copy($ruta_archivo, $ruta_copia)) {
                // 4. Insertar en documentos_clientes
                $tipo_doc = ($categoria === 'plano') ? 'plano' : 'general';
                $descripcion_auto = "Documento del Lote " . $manzana . "-" . $lote;
                
                // Crear tabla si no existe
                $create_table = "CREATE TABLE IF NOT EXISTS documentos_clientes (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    cliente_id INT NOT NULL,
                    cliente_dni VARCHAR(20),
                    cliente_nombre VARCHAR(255),
                    tipo_documento VARCHAR(50) NOT NULL,
                    nombre_archivo VARCHAR(255) NOT NULL,
                    nombre_original VARCHAR(255) NOT NULL,
                    ruta_archivo VARCHAR(500) NOT NULL,
                    tamano_archivo INT,
                    tipo_mime VARCHAR(100),
                    descripcion TEXT,
                    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    subido_por VARCHAR(100),
                    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
                    INDEX idx_cliente_id (cliente_id)
                )";
                $conn->exec($create_table);
                
                $sql_doc_cliente = "INSERT INTO documentos_clientes 
                                    (cliente_id, cliente_dni, cliente_nombre, tipo_documento, 
                                     nombre_archivo, nombre_original, ruta_archivo, 
                                     tamano_archivo, tipo_mime, descripcion, subido_por) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_doc = $conn->prepare($sql_doc_cliente);
                $usuario_actual = isset($_SESSION['usuario']) ? $_SESSION['usuario'] : 'Sistema';
                
                $stmt_doc->execute([
                    $cliente_id,
                    $cliente_dni,
                    $cliente_nombre,
                    $tipo_doc,
                    $nombre_copia,
                    $nombre_original,
                    $ruta_copia,
                    $file_size,
                    $file_type,
                    $descripcion_auto,
                    $usuario_actual
                ]);
                
                error_log("✅ Documento sincronizado: Cliente $cliente_id - Lote $manzana-$lote");
                return true;
            }
        } else {
            error_log("ℹ️ No se encontró cliente para Lote $manzana-$lote");
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("💥 Error sincronizando: " . $e->getMessage());
        return false;
    }
}
// Conexión a la base de datos
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbConnected = true;
} catch(PDOException $e) {
    $dbConnected = false;
    $dbError = "Error de conexión: " . $e->getMessage();
}

// Configuración para DOCUMENTOS
$uploadDirDocumentos = 'uploads/documentos/';
$maxFileSizeDocumentos = 10 * 1024 * 1024; // 10MB
$allowedExtensionsDocumentos = array('jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt');

// Configuración para PLANOS
$uploadDirPlanos = 'uploads/planos/';
$maxFileSizePlanos = 20 * 1024 * 1024; // 20MB para planos más grandes
$allowedExtensionsPlanos = array('pdf', 'dwg', 'dxf', 'jpg', 'jpeg', 'png', 'svg');
// NUEVA FUNCIÓN: Obtener lista de lotes
function obtenerListaLotes() {
    global $servername, $username, $password, $dbname;
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $conn->prepare("SELECT DISTINCT manzana, lote FROM lotes ORDER BY manzana, lote");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}
// Crear directorios si no existen
if (!file_exists($uploadDirDocumentos)) {
    mkdir($uploadDirDocumentos, 0777, true);
}
if (!file_exists($uploadDirPlanos)) {
    mkdir($uploadDirPlanos, 0777, true);
}

// Buscar mensajes flash
$flashMessage = getFlashMessage();
$message = $flashMessage ? $flashMessage['message'] : '';
$messageType = $flashMessage ? $flashMessage['type'] : '';

// Procesar DOCUMENTOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_documento']) && $dbConnected) {
    $file = $_FILES['file_documento'];
    $manzana = isset($_POST['manzana_doc']) ? $_POST['manzana_doc'] : NULL;
    $lote = isset($_POST['lote_doc']) ? $_POST['lote_doc'] : NULL;
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error al subir el documento.';
        $messageType = 'error';
    } else {
        if ($file['size'] > $maxFileSizeDocumentos) {
            $message = 'El documento es demasiado grande. Máximo ' . ($maxFileSizeDocumentos / 1024 / 1024) . 'MB.';
            $messageType = 'error';
        } else {
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($fileExtension, $allowedExtensionsDocumentos)) {
                $message = 'Tipo de documento no permitido.';
                $messageType = 'error';
            } else {
                $newFileName = uniqid() . '_' . $file['name'];
                $uploadPath = $uploadDirDocumentos . $newFileName;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    try {
                        $stmt = $conn->prepare("
                            INSERT INTO archivos (nombre_original, nombre_sistema, ruta, tipo, tamaño, fecha_subida, categoria, manzana, lote) 
                            VALUES (?, ?, ?, ?, ?, NOW(), 'documento', ?, ?)
                        ");
                        $stmt->execute([
    $file['name'],
    $newFileName,
    $uploadPath,
    $fileExtension,
    $file['size'],
    $manzana,
    $lote
]);

// ========================================
// 🔥 SINCRONIZAR CON CLIENTE DEL LOTE
// ========================================
if ($manzana && $lote) {
    sincronizarDocumentoConCliente(
        $manzana, 
        $lote, 
        $uploadPath, 
        $file['name'], 
        $file['size'], 
        $file['type'], 
        'documento', 
        $conn
    );
}

setFlashMessage('success', '¡Documento subido correctamente!' . ($manzana && $lote ? " (Lote: $manzana-$lote)" : ''));
header("Location: " . $_SERVER['PHP_SELF']);
exit;
                    } catch(PDOException $e) {
                        $message = 'Error al registrar el documento: ' . $e->getMessage();
                        $messageType = 'error';
                    }
                } else {
                    $message = 'Error al guardar el documento.';
                    $messageType = 'error';
                }
            }
        }
    }
    
    if ($messageType === 'error') {
        setFlashMessage('error', $message);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Procesar PLANOS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_plano']) && $dbConnected) {
    $file = $_FILES['file_plano'];
    $manzana = isset($_POST['manzana_plano']) ? $_POST['manzana_plano'] : NULL;
    $lote = isset($_POST['lote_plano']) ? $_POST['lote_plano'] : NULL;
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $message = 'Error al subir el plano.';
        $messageType = 'error';
    } else {
        if ($file['size'] > $maxFileSizePlanos) {
            $message = 'El plano es demasiado grande. Máximo ' . ($maxFileSizePlanos / 1024 / 1024) . 'MB.';
            $messageType = 'error';
        } else {
            $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($fileExtension, $allowedExtensionsPlanos)) {
                $message = 'Tipo de plano no permitido.';
                $messageType = 'error';
            } else {
                $newFileName = uniqid() . '_' . $file['name'];
                $uploadPath = $uploadDirPlanos . $newFileName;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    try {
                        $stmt = $conn->prepare("
                            INSERT INTO archivos (nombre_original, nombre_sistema, ruta, tipo, tamaño, fecha_subida, categoria, manzana, lote) 
                            VALUES (?, ?, ?, ?, ?, NOW(), 'plano', ?, ?)
                        ");
                       $stmt->execute([
    $file['name'],
    $newFileName,
    $uploadPath,
    $fileExtension,
    $file['size'],
    $manzana,
    $lote
]);

// ========================================
// 🔥 SINCRONIZAR PLANO CON CLIENTE
// ========================================
if ($manzana && $lote) {
    sincronizarDocumentoConCliente(
        $manzana, 
        $lote, 
        $uploadPath, 
        $file['name'], 
        $file['size'], 
        $file['type'], 
        'plano', 
        $conn
    );
}

setFlashMessage('success', '¡Plano subido correctamente!' . ($manzana && $lote ? " (Lote: $manzana-$lote)" : ''));
header("Location: " . $_SERVER['PHP_SELF']);
exit;
                    } catch(PDOException $e) {
                        $message = 'Error al registrar el plano: ' . $e->getMessage();
                        $messageType = 'error';
                    }
                } else {
                    $message = 'Error al guardar el plano.';
                    $messageType = 'error';
                }
            }
        }
    }
    
    if ($messageType === 'error') {
        setFlashMessage('error', $message);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Eliminar archivo (tanto documentos como planos)
if (isset($_GET['delete']) && $dbConnected) {
    $id = $_GET['delete'];
    try {
        $stmt = $conn->prepare("SELECT ruta FROM archivos WHERE id = ?");
        $stmt->execute([$id]);
        $archivo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($archivo) {
            // Eliminar archivo físico
            if (file_exists($archivo['ruta'])) {
                unlink($archivo['ruta']);
            }
            
            // Eliminar registro de BD
            $stmt = $conn->prepare("DELETE FROM archivos WHERE id = ?");
            $stmt->execute([$id]);
            
            setFlashMessage('success', '¡Archivo eliminado correctamente!');
        }
    } catch(PDOException $e) {
        setFlashMessage('error', 'Error al eliminar: ' . $e->getMessage());
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}



// Obtener archivos por categoría con filtro de lote
function getArchivosPorCategoria($conn, $categoria, $manzana = null, $lote = null) {
    try {
        // ✅ SI HAY FILTRO DE LOTE, APLICARLO
        if ($manzana && $lote) {
            $stmt = $conn->prepare("
                SELECT * FROM archivos 
                WHERE categoria = ? AND manzana = ? AND lote = ? 
                ORDER BY fecha_subida DESC
            ");
            $stmt->execute([$categoria, $manzana, $lote]);
        } else {
            // SIN FILTRO, MOSTRAR TODOS
            $stmt = $conn->prepare("
                SELECT * FROM archivos 
                WHERE categoria = ? 
                ORDER BY fecha_subida DESC
            ");
            $stmt->execute([$categoria]);
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Error al obtener archivos: " . $e->getMessage());
        return [];
    }
}

$lotesFiltro = obtenerListaLotes();

// Obtener filtros de la URL
$manzanaFiltro = isset($_GET['manzana']) ? $_GET['manzana'] : null;
$loteFiltro = isset($_GET['lote']) ? $_GET['lote'] : null;

// Obtener documentos y planos con filtro
$documentos = $dbConnected ? getArchivosPorCategoria($conn, 'documento', $manzanaFiltro, $loteFiltro) : [];
$planos = $dbConnected ? getArchivosPorCategoria($conn, 'plano', $manzanaFiltro, $loteFiltro) : [];

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Documentos y Planos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #E91E8C;
            --primary-light: #F5B3D9;
            --primary-dark: #D91E6C;
            --secondary-color: #8B4789;
            --success-color: #2ecc71;
            --error-color: #e74c3c;
            --warning-color: #f39c12;
            --text-color: #2d3748;
            --text-light: #718096;
            --border-color: #e2e8f0;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px rgba(0,0,0,0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #f5f7fa;
            padding: 0;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeIn 0.8s ease;
        }
        
        .header h1 {
            margin-top:80px;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 2.5rem;
            font-weight: 700;
        }
        
        .header p {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        /* Tabs para cambiar entre secciones */
        .tabs-container {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .tab-button {
            padding: 15px 40px;
            background-color: white;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-color);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: var(--shadow-sm);
        }

        .tab-button i {
            font-size: 20px;
        }

        .tab-button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: var(--primary-color);
        }

        .tab-button.active {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-color: var(--primary-color);
        }

        /* Contenedor de secciones */
        .section-container {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .section-container.active {
            display: block;
        }
        
        .card {
            background-color: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            padding: 30px;
            margin-bottom: 40px;
            transition: var(--transition);
            animation: slideUp 0.5s ease;
        }
        
        .card:hover {
            box-shadow: var(--shadow-lg);
        }

        .section-title {
            font-size: 1.8rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-title i {
            font-size: 1.5rem;
        }
        
        .upload-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border: 2px dashed var(--border-color);
            border-radius: var(--border-radius);
            padding: 50px 20px;
            text-align: center;
            background-color: var(--secondary-color);
            transition: var(--transition);
            cursor: pointer;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }
        
        .upload-area:hover {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
        }
        
        .upload-area.highlight {
            border-color: var(--primary-color);
            background-color: var(--primary-light);
            animation: pulse 1.5s infinite;
        }

        .upload-area.planos-area {
            border-color: var(--warning-color);
        }

        .upload-area.planos-area:hover {
            border-color: var(--warning-color);
            background-color: #fff9e6;
        }
        
        .upload-icon {
            font-size: 64px;
            color: var(--primary-color);
            margin-bottom: 20px;
            transition: var(--transition);
        }

        .planos-area .upload-icon {
            color: var(--warning-color);
        }
        
        .upload-area:hover .upload-icon {
            transform: scale(1.1);
        }
        
        .upload-text {
            font-size: 18px;
            color: var(--text-color);
            margin-bottom: 25px;
            font-weight: 500;
        }
        
        .file-input {
            display: none;
        }
        
        .btn {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: var(--shadow-sm);
        }
        
        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        
        .btn:active {
            transform: translateY(0);
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-upload {
            background: linear-gradient(45deg, var(--primary-color), var(--primary-dark));
            padding: 14px 32px;
            box-shadow: 0 4px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-planos {
            background: linear-gradient(45deg, var(--warning-color), #e67e22);
        }
        
        .file-info {
            margin-top: 20px;
            font-size: 14px;
            color: var(--text-light);
            background-color: var(--secondary-color);
            padding: 10px 20px;
            border-radius: var(--border-radius);
            border: 1px solid var(--border-color);
        }
        
        .alert {
            padding: 18px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            animation: slideIn 0.5s ease;
        }
        
        .alert i {
            margin-right: 15px;
            font-size: 24px;
        }
        
        .alert-success {
            background-color: rgba(46, 204, 113, 0.1);
            border-left: 4px solid var(--success-color);
            color: var(--success-color);
        }
        
        .alert-error {
            background-color: rgba(231, 76, 60, 0.1);
            border-left: 4px solid var(--error-color);
            color: var(--error-color);
        }
        
        .files-list {
            margin-top: 40px;
        }
        
        .files-list h2 {
            margin-bottom: 20px;
            color: var(--text-color);
            font-size: 1.5rem;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }
        
        .files-list h2::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background-color: var(--primary-color);
            border-radius: 10px;
        }
        
        .file-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .file-table th, .file-table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .file-table th {
            background-color: var(--secondary-color);
            font-weight: 600;
            color: var(--text-color);
            position: sticky;
            top: 0;
            z-index: 1;
        }
        
        .file-table tr {
            transition: var(--transition);
        }
        
        .file-table tr:hover {
            background-color: var(--primary-light);
        }
        
        .file-type {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            background-color: var(--primary-light);
            color: var(--primary-color);
        }
        
        .file-actions {
            display: flex;
            gap: 10px;
        }
        
        .file-actions a, .file-actions button {
            color: white;
            text-decoration: none;
            font-size: 14px;
            padding: 6px 12px;
            border-radius: var(--border-radius);
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            border: none;
            cursor: pointer;
        }
        
        .file-actions i {
            margin-right: 5px;
        }
        
        .action-view {
            background-color: #3498db;
        }
        
        .action-download {
            background-color: #2ecc71;
        }

        .action-delete {
            background-color: var(--error-color);
        }
        
        .action-view:hover, .action-download:hover, .action-delete:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }
        
        .no-files {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
            font-style: italic;
            background-color: var(--secondary-color);
            border-radius: var(--border-radius);
            border: 1px dashed var(--border-color);
        }
        
        .progress-container {
            width: 100%;
            background-color: #f1f1f1;
            border-radius: var(--border-radius);
            margin-top: 20px;
            overflow: hidden;
            height: 8px;
            display: none;
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(45deg, var(--primary-color), var(--primary-dark));
            border-radius: var(--border-radius);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .selected-file-container {
            display: none;
            margin-top: 25px;
            animation: fadeIn 0.5s ease;
        }
        
        .selected-file {
            background-color: var(--primary-light);
            padding: 15px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            border: 1px solid var(--primary-color);
        }
        
        .file-icon {
            font-size: 30px;
            margin-right: 15px;
            color: var(--primary-color);
        }
        
        .file-details {
            flex: 1;
        }
        
        .file-name {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 5px;
            word-break: break-all;
        }
        
        .file-size {
            font-size: 13px;
            color: var(--text-light);
        }
        
        .remove-file {
            color: var(--error-color);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
            padding: 5px;
            transition: var(--transition);
        }
        
        .remove-file:hover {
            transform: scale(1.2);
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(67, 97, 238, 0); }
            100% { box-shadow: 0 0 0 0 rgba(67, 97, 238, 0); }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .upload-area {
                padding: 30px 15px;
            }
            
            .btn {
                padding: 10px 20px;
                font-size: 14px;
            }
            
            .file-table {
                display: block;
                overflow-x: auto;
            }
            
            .file-table th, .file-table td {
                padding: 12px;
            }
            
            .file-actions {
                flex-direction: column;
                gap: 5px;
            }
            
            .file-actions a, .file-actions button {
                width: 100%;
                justify-content: center;
            }

            .tabs-container {
                flex-direction: column;
            }

            .tab-button {
                width: 100%;
                justify-content: center;
            }
        }

        /* Estilos del menú (mantenidos del original) */
        :root {
            --color-primario: #2563eb;
            --color-secundario: #6366f1;
            --color-acento: #8b5cf6;
            --color-hover: rgba(37, 99, 235, 0.08);
            --color-texto: #334155;
            --color-texto-claro: #64748b;
            --color-fondo: #ffffff;
            --color-borde: #e2e8f0;
            --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
            --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
            --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --radio: 12px;
        }
        
        .exquisito_header {
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 9999;
            transition: var(--transicion);
        }
        
        .divino_contenedor {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 25px;
        }
        
        .lujoso_navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 85px;
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid transparent;
            box-shadow: var(--sombra-suave);
            border-radius: 0 0 var(--radio) var(--radio);
            transition: var(--transicion);
            padding: 0 20px;
        }
        
        .exquisito_header.scrolled .lujoso_navbar {
            height: 70px;
            background-color: rgba(255, 255, 255, 0.98);
            box-shadow: var(--sombra-media);
            border-bottom: 1px solid var(--color-borde);
        }
        
        .brillante_logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .logo_imagen {
            height: 80px;
            margin-right: 12px;
            transition: var(--transicion);
        }
        
        .exquisito_header.scrolled .logo_imagen {
            height: 70px;
        }
        
        .logo_texto {
            font-size: 22px;
            font-weight: 700;
            color: var(--color-texto);
            letter-spacing: -0.5px;
            transition: var(--transicion);
            position: relative;
        }
        
        .logo_texto span {
            color: var(--color-primario);
        }
        
        .logo_texto::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: -10px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--color-acento), var(--color-secundario));
        }
        
        .elegante_navegacion {
            display: flex;
            align-items: center;
        }
        
        .majestuoso_menu {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .distinguido_item {
            position: relative;
            margin: 0 4px;
        }
        
        .encantador_enlace {
            display: flex;
            align-items: center;
            padding: 8px 18px;
            color: var(--color-texto);
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
            transition: var(--transicion);
            border-radius: var(--radio);
            position: relative;
            overflow: hidden;
        }
        
        .encantador_enlace:hover {
            color: var(--color-primario);
            background-color: var(--color-hover);
        }
        
        .encantador_enlace.activo {
            color: var(--color-primario);
            font-weight: 600;
            background-color: rgba(37, 99, 235, 0.1);
        }
        
        .encantador_enlace::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
            opacity: 0;
            transform: scale(0.8);
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover::before {
            opacity: 1;
            transform: scale(1.5);
        }
        
        .encantador_enlace::after {
            content: '';
            position: absolute;
            bottom: 6px;
            left: 50%;
            transform: translateX(-50%) scaleX(0);
            width: 20px;
            height: 3px;
            background: linear-gradient(90deg, var(--color-secundario), var(--color-acento));
            border-radius: 3px;
            transition: transform 0.3s ease;
        }
        
        .encantador_enlace.activo::after {
            transform: translateX(-50%) scaleX(1);
        }
        
        .icono_elegante {
            margin-right: 8px;
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover .icono_elegante {
            transform: translateY(-2px);
        }
        
        .fascinante_acciones {
            display: flex;
            align-items: center;
            margin-left: 15px;
        }
        
        .espectacular_boton {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 22px;
            border-radius: var(--radio);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transicion);
        }
        
        .boton_secundario {
            background-color: rgba(37, 99, 235, 0.1);
            color: var(--color-primario);
            border: 1px solid transparent;
            margin-right: 12px;
        }
        
        .boton_secundario:hover {
            background-color: rgba(37, 99, 235, 0.2);
            transform: translateY(-2px);
        }
        
        .boton_primario {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
        }
        
        .boton_primario:hover {
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            transform: translateY(-2px);
        }
        
        .espectacular_boton svg {
            margin-right: 8px;
        }
        
        .deslumbrante_decoracion {
            position: absolute;
            top: -100px;
            left: 0;
            right: 0;
            height: 200px;
            background: radial-gradient(circle at 50% 0, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0) 70%);
            pointer-events: none;
            z-index: -1;
        }
        
        .icono_hamburguesa {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
            z-index: 100;
        }
        
        .hamburguesa_linea {
            display: block;
            width: 25px;
            height: 3px;
            margin: 5px 0;
            background-color: var(--color-texto);
            border-radius: 3px;
            transition: var(--transicion);
        }
        
        @media (max-width: 1024px) {
            .encantador_enlace {
                padding: 8px 14px;
                font-size: 14px;
            }
            
            .espectacular_boton {
                padding: 9px 16px;
                font-size: 13px;
            }
        }
        
        @media (max-width: 900px) {
            .icono_hamburguesa {
                display: block;
            }
            
            .elegante_navegacion {
                position: fixed;
                top: 0;
                right: 0;
                width: 300px;
                height: 100vh;
                background-color: var(--color-fondo);
                box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
                flex-direction: column;
                justify-content: flex-start;
                padding: 100px 30px 30px;
                transform: translateX(100%);
                transition: var(--transicion);
                z-index: 90;
            }
            
            .elegante_navegacion.menu_visible {
                transform: translateX(0);
            }
            
            .majestuoso_menu {
                flex-direction: column;
                width: 100%;
            }
            
            .distinguido_item {
                margin: 8px 0;
                width: 100%;
            }
            
            .encantador_enlace {
                width: 100%;
                padding: 12px 18px;
                font-size: 16px;
            }
            
            .fascinante_acciones {
                flex-direction: column;
                width: 100%;
                margin-left: 0;
                margin-top: 20px;
            }
            
            .espectacular_boton {
                width: 100%;
                margin-right: 0;
                margin-bottom: 12px;
                padding: 12px 18px;
            }
            
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
                transform: rotate(45deg) translate(5px, 5px);
            }
            
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
                opacity: 0;
            }
            
            .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
                transform: rotate(-45deg) translate(7px, -8px);
            }
            
            .discreto_overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(15, 23, 42, 0.4);
                backdrop-filter: blur(3px);
                opacity: 0;
                visibility: hidden;
                transition: var(--transicion);
                z-index: 80;
            }
            
            .discreto_overlay.visible {
                opacity: 1;
                visibility: visible;
            }
        }
        
        @media (max-width: 480px) {
            .logo_imagen {
                height: 80px;
            }
            
            .logo_texto {
                font-size: 18px;
            }
        }
        
        @keyframes suavePulso {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .animacion_pulso {
            animation: suavePulso 2s infinite;
        }
    </style>
</head>
<body>
    <header class="exquisito_header" id="header_principal">
        <div class="divino_contenedor">
            <nav class="lujoso_navbar">
                <a href="loginguindales.php" class="brillante_logo">
                    <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
                </a>
                
                <button class="icono_hamburguesa" id="boton_menu">
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                </button>
                
                <div class="discreto_overlay" id="overlay_menu"></div>
                
                <div class="elegante_navegacion" id="nav_principal">
                    <ul class="majestuoso_menu">
                        <li class="distinguido_item">
                            <a href="trujillodash.php" class="encantador_enlace">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="3" width="7" height="7"></rect>
                                    <rect x="14" y="14" width="7" height="7"></rect>
                                    <rect x="3" y="14" width="7" height="7"></rect>
                                </svg>
                                Dashboard
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="trujillolotes.php" class="encantador_enlace">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                Lotes
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="trujillocliente.php" class="encantador_enlace ">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Clientes
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="trujillocobranza.php" class="encantador_enlace">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
                                    <line x1="12" y1="16" x2="12" y2="16"></line>
                                    <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
                                    <path d="M2 10h20"></path>
                                </svg>
                                Cobranza
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="trujilloingresos.php" class="encantador_enlace">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="19" x2="12" y2="5"></line>
                                    <polyline points="5 12 12 5 19 12"></polyline>
                                </svg>
                                Ingreso
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="trujilloegresos.php" class="encantador_enlace">
                                <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <polyline points="19 12 12 19 5 12"></polyline>
                                </svg>
                                Egreso
                            </a>
                        </li>
            <li class="distinguido_item">
              <a href="trujilloflujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="trujillodocumento.php" class="encantador_enlace activo ">
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 4h16v16H4z" stroke="none"/>
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
    </svg>
    Documentos
  </a>
</li>
            
          </ul>
                    <div class="fascinante_acciones"></div>
                </div>
            </nav>
        </div>
        <div class="deslumbrante_decoracion"></div>
    </header>

    <div class="container">
        <div class="header">
            <h1>Gestión de Documentos y Planos</h1>
            <p>Administra todos tus archivos de forma organizada</p>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <div><?php echo $message; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if (!$dbConnected): ?>
            <div class="alert alert-error">
                <i class="fas fa-database"></i>
                <div><?php echo $dbError; ?></div>
            </div>
        <?php endif; ?>

        <!-- Tabs para cambiar entre secciones -->
        <div class="tabs-container">
            <button class="tab-button active" data-tab="documentos">
                <i class="fas fa-file-alt"></i>
                Documentos Generales
            </button>
            <button class="tab-button" data-tab="planos">
                <i class="fas fa-drafting-compass"></i>
                Planos Técnicos
            </button>
        </div>
    <!-- SELECTOR DE LOTES -->
<div class="card" style="margin-bottom: 30px;">
    <div class="card-body">
        <h5 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-filter"></i> Filtrar por Lote
        </h5>
        <form method="GET" action="<?php echo $_SERVER['PHP_SELF']; ?>" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: var(--text-color);">
                    <i class="fas fa-map-marker-alt"></i> Manzana
                </label>
                <select name="manzana" id="selectManzana" class="form-control" style="padding: 10px; border-radius: 8px;">
                    <option value="">Todas las manzanas</option>
                    <?php
                    $manzanasUnicas = array_unique(array_column($lotesFiltro, 'manzana'));
                    foreach ($manzanasUnicas as $manz): ?>
                        <option value="<?php echo $manz; ?>" <?php echo ($manzanaFiltro == $manz) ? 'selected' : ''; ?>>
                            Manzana <?php echo $manz; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: var(--text-color);">
                    <i class="fas fa-th"></i> Lote
                </label>
                <select name="lote" id="selectLote" class="form-control" style="padding: 10px; border-radius: 8px;">
                    <option value="">Todos los lotes</option>
                    <?php foreach ($lotesFiltro as $lt): ?>
                        <option value="<?php echo $lt['lote']; ?>" 
                                data-manzana="<?php echo $lt['manzana']; ?>"
                                <?php echo ($manzanaFiltro == $lt['manzana'] && $loteFiltro == $lt['lote']) ? 'selected' : ''; ?>>
                            Lote <?php echo $lt['lote']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn" style="padding: 10px 24px;">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn" style="padding: 10px 24px; background-color: #6c757d;">
                    <i class="fas fa-redo"></i> Limpiar
                </a>
            </div>
        </form>
        
        <?php if ($manzanaFiltro && $loteFiltro): ?>
        <div style="margin-top: 15px; padding: 12px; background-color: var(--primary-light); border-left: 4px solid var(--primary-color); border-radius: 8px;">
            <strong><i class="fas fa-info-circle"></i> Filtrando:</strong> 
            Manzana <?php echo $manzanaFiltro; ?> - Lote <?php echo $loteFiltro; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
        <!-- SECCIÓN DE DOCUMENTOS -->
        <div id="documentos-section" class="section-container active">
            <div class="card">
                <h2 class="section-title">
                    <i class="fas fa-file-alt"></i>
                    Subir Documentos Generales
                </h2>
                <form id="uploadFormDocumentos" action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" enctype="multipart/form-data">
                     <div style="margin-bottom: 25px; padding: 20px; background-color: var(--primary-light); border-radius: var(--border-radius); border: 2px solid var(--primary-color);">
        <h6 style="margin-bottom: 15px; color: var(--primary-color); font-weight: 700;">
            <i class="fas fa-map-pin"></i> Asignar a Lote (Opcional)
        </h6>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Manzana</label>
                <select name="manzana_doc" id="manzanaDoc" class="form-control">
                    <option value="">Sin asignar</option>
                    <?php
                    $manzanasUnicas = array_unique(array_column($lotesFiltro, 'manzana'));
                    foreach ($manzanasUnicas as $manz): ?>
                        <option value="<?php echo $manz; ?>">Manzana <?php echo $manz; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Lote</label>
                <select name="lote_doc" id="loteDoc" class="form-control">
                    <option value="">Sin asignar</option>
                    <?php foreach ($lotesFiltro as $lt): ?>
                        <option value="<?php echo $lt['lote']; ?>" data-manzana="<?php echo $lt['manzana']; ?>">
                            Lote <?php echo $lt['lote']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
                    <div class="upload-area" id="dropAreaDocumentos">
                        <div class="upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="upload-text">Arrastra y suelta documentos aquí o haz clic para seleccionar</div>
                        <input type="file" name="file_documento" id="fileInputDocumentos" class="file-input">
                        <button type="button" class="btn" id="browseBtnDocumentos">
                            <i class="fas fa-folder-open"></i> Seleccionar documento
                        </button>
                        <div class="file-info">
                            <div><i class="fas fa-info-circle"></i> Formatos permitidos: <?php echo implode(', ', $allowedExtensionsDocumentos); ?></div>
                            <div><i class="fas fa-weight-hanging"></i> Tamaño máximo: <?php echo $maxFileSizeDocumentos / 1024 / 1024; ?> MB</div>
                        </div>
                    </div>
                    
                    <div id="selectedFileContainerDocumentos" class="selected-file-container">
                        <div class="selected-file">
                            <div class="file-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="file-details">
                                <div class="file-name" id="fileNameDocumentos"></div>
                                <div class="file-size" id="fileSizeDocumentos"></div>
                            </div>
                            <button type="button" class="remove-file" id="removeFileDocumentos">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="progress-container" id="progressContainerDocumentos">
                        <div class="progress-bar" id="progressBarDocumentos"></div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 25px;">
                        <button type="submit" class="btn btn-upload" id="uploadBtnDocumentos">
                            <i class="fas fa-upload"></i> Subir documento
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card files-list">
                <h2>Documentos subidos</h2>
                
                <?php if (empty($documentos)): ?>
                    <div class="no-files">
                        <i class="fas fa-folder-open" style="font-size: 48px; margin-bottom: 15px; color: var(--text-light);"></i>
                        <div>No hay documentos subidos todavía</div>
                    </div>
                <?php else: ?>
                    <table class="file-table">
                       <thead>
    <tr>
        <th>Nombre</th>
        <th>Lote</th> <!-- ⬅️ NUEVA COLUMNA -->
        <th>Tipo</th>
        <th>Tamaño</th>
        <th>Fecha</th>
        <th>Acciones</th>
    </tr>
</thead>
                        <tbody>
                            <?php foreach ($documentos as $file): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($file['nombre_original']); ?></td>
                                     <td>
            <?php if ($file['manzana'] && $file['lote']): ?>
                <span style="background-color: var(--primary-light); color: var(--primary-color); padding: 4px 10px; border-radius: 15px; font-size: 0.85em; font-weight: 600;">
                    <?php echo $file['manzana'] . '-' . $file['lote']; ?>
                </span>
            <?php else: ?>
                <span style="color: #999; font-style: italic;">General</span>
            <?php endif; ?>
        </td>
                                    <td><span class="file-type"><?php echo strtoupper($file['tipo']); ?></span></td>
                                    <td><?php echo round($file['tamaño'] / 1024, 2); ?> KB</td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($file['fecha_subida'])); ?></td>
                                    <td class="file-actions">
                                        <a href="<?php echo $file['ruta']; ?>" target="_blank" class="action-view">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <a href="<?php echo $file['ruta']; ?>" download class="action-download">
                                            <i class="fas fa-download"></i> Descargar
                                        </a>
                                        <button onclick="confirmarEliminar(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['nombre_original']); ?>')" class="action-delete">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- SECCIÓN DE PLANOS -->
        <div id="planos-section" class="section-container">
            <div class="card">
                <h2 class="section-title">
                    <i class="fas fa-drafting-compass"></i>
                    Subir Planos Técnicos
                </h2>
                <form id="uploadFormPlanos" action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST" enctype="multipart/form-data">
                    <div style="margin-bottom: 25px; padding: 20px; background-color: #fff9e6; border-radius: var(--border-radius); border: 2px solid var(--warning-color);">
        <h6 style="margin-bottom: 15px; color: var(--warning-color); font-weight: 700;">
            <i class="fas fa-map-pin"></i> Asignar a Lote (Opcional)
        </h6>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Manzana</label>
                <select name="manzana_plano" id="manzanaPlano" class="form-control">
                    <option value="">Sin asignar</option>
                    <?php foreach ($manzanasUnicas as $manz): ?>
                        <option value="<?php echo $manz; ?>">Manzana <?php echo $manz; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex: 1; min-width: 150px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 600;">Lote</label>
                <select name="lote_plano" id="lotePlano" class="form-control">
                    <option value="">Sin asignar</option>
                    <?php foreach ($lotesFiltro as $lt): ?>
                        <option value="<?php echo $lt['lote']; ?>" data-manzana="<?php echo $lt['manzana']; ?>">
                            Lote <?php echo $lt['lote']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
                    <div class="upload-area planos-area" id="dropAreaPlanos">
                        <div class="upload-icon">
                            <i class="fas fa-ruler-combined"></i>
                        </div>
                        <div class="upload-text">Arrastra y suelta planos aquí o haz clic para seleccionar</div>
                        <input type="file" name="file_plano" id="fileInputPlanos" class="file-input">
                        <button type="button" class="btn btn-planos" id="browseBtnPlanos">
                            <i class="fas fa-folder-open"></i> Seleccionar plano
                        </button>
                        <div class="file-info">
                            <div><i class="fas fa-info-circle"></i> Formatos permitidos: <?php echo implode(', ', $allowedExtensionsPlanos); ?></div>
                            <div><i class="fas fa-weight-hanging"></i> Tamaño máximo: <?php echo $maxFileSizePlanos / 1024 / 1024; ?> MB</div>
                        </div>
                    </div>
                    
                    <div id="selectedFileContainerPlanos" class="selected-file-container">
                        <div class="selected-file">
                            <div class="file-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="file-details">
                                <div class="file-name" id="fileNamePlanos"></div>
                                <div class="file-size" id="fileSizePlanos"></div>
                            </div>
                            <button type="button" class="remove-file" id="removeFilePlanos">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="progress-container" id="progressContainerPlanos">
                        <div class="progress-bar" id="progressBarPlanos"></div>
                    </div>
                    
                    <div style="text-align: center; margin-top: 25px;">
                        <button type="submit" class="btn btn-planos" id="uploadBtnPlanos">
                            <i class="fas fa-upload"></i> Subir plano
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card files-list">
                <h2>Planos subidos</h2>
                
                <?php if (empty($planos)): ?>
                    <div class="no-files">
                        <i class="fas fa-folder-open" style="font-size: 48px; margin-bottom: 15px; color: var(--text-light);"></i>
                        <div>No hay planos subidos todavía</div>
                    </div>
                <?php else: ?>
                    <table class="file-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                        <th>Lote</th> <!-- NUEVA COLUMNA -->

                                <th>Tipo</th>
                                <th>Tamaño</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($planos as $file): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($file['nombre_original']); ?></td>
                                     <td> <!-- NUEVA CELDA -->
                <?php if ($file['manzana'] && $file['lote']): ?>
                    <span style="background-color: var(--primary-light); color: var(--primary-color); padding: 4px 10px; border-radius: 15px; font-size: 0.85em; font-weight: 600;">
                        <?php echo $file['manzana'] . '-' . $file['lote']; ?>
                    </span>
                <?php else: ?>
                    <span style="color: #999; font-style: italic;">General</span>
                <?php endif; ?>
            </td>
                                    <td><span class="file-type"><?php echo strtoupper($file['tipo']); ?></span></td>
                                    <td><?php echo round($file['tamaño'] / 1024, 2); ?> KB</td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($file['fecha_subida'])); ?></td>
                                    <td class="file-actions">
                                        <a href="<?php echo $file['ruta']; ?>" target="_blank" class="action-view">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                        <a href="<?php echo $file['ruta']; ?>" download class="action-download">
                                            <i class="fas fa-download"></i> Descargar
                                        </a>
                                        <button onclick="confirmarEliminar(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars($file['nombre_original']); ?>')" class="action-delete">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Función para confirmar eliminación
        function confirmarEliminar(id, nombre) {
            if (confirm('¿Estás seguro de que deseas eliminar "' + nombre + '"?')) {
                window.location.href = '<?php echo $_SERVER['PHP_SELF']; ?>?delete=' + id;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Sistema de Tabs
            const tabButtons = document.querySelectorAll('.tab-button');
            const sections = document.querySelectorAll('.section-container');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const targetTab = button.getAttribute('data-tab');
                    
                    // Remover clase active de todos los botones y secciones
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    sections.forEach(section => section.classList.remove('active'));
                    
                    // Activar el botón y sección correspondiente
                    button.classList.add('active');
                    document.getElementById(targetTab + '-section').classList.add('active');
                });
            });

            // Función genérica para manejar upload
            function setupUploadArea(prefix) {
                const dropArea = document.getElementById('dropArea' + prefix);
                const fileInput = document.getElementById('fileInput' + prefix);
                const browseBtn = document.getElementById('browseBtn' + prefix);
                const selectedFileContainer = document.getElementById('selectedFileContainer' + prefix);
                const fileName = document.getElementById('fileName' + prefix);
                const fileSize = document.getElementById('fileSize' + prefix);
                const removeFile = document.getElementById('removeFile' + prefix);
                const progressContainer = document.getElementById('progressContainer' + prefix);
                const progressBar = document.getElementById('progressBar' + prefix);
                const uploadForm = document.getElementById('uploadForm' + prefix);
                const uploadBtn = document.getElementById('uploadBtn' + prefix);
                
                browseBtn.addEventListener('click', function() {
                    fileInput.click();
                });
                
                dropArea.addEventListener('click', function(e) {
                    if (e.target !== browseBtn && !e.target.closest('.btn')) {
                        fileInput.click();
                    }
                });
                
                ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                    dropArea.addEventListener(eventName, preventDefaults, false);
                });
                
                function preventDefaults(e) {
                    e.preventDefault();
                    e.stopPropagation();
                }
                
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropArea.addEventListener(eventName, () => dropArea.classList.add('highlight'), false);
                });
                
                ['dragleave', 'drop'].forEach(eventName => {
                    dropArea.addEventListener(eventName, () => dropArea.classList.remove('highlight'), false);
                });
                
                dropArea.addEventListener('drop', handleDrop, false);
                
                function handleDrop(e) {
                    const dt = e.dataTransfer;
                    const files = dt.files;
                    
                    if (files.length > 0) {
                        fileInput.files = files;
                        updateFileInfo(files[0]);
                    }
                }
                
                fileInput.addEventListener('change', function() {
                    if (this.files.length > 0) {
                        updateFileInfo(this.files[0]);
                    }
                });
                
                function updateFileInfo(file) {
                    fileName.textContent = file.name;
                    fileSize.textContent = formatFileSize(file.size);
                    selectedFileContainer.style.display = 'block';
                    
                    const fileIcon = selectedFileContainer.querySelector('.file-icon i');
                    const extension = file.name.split('.').pop().toLowerCase();
                    
                    const iconMap = {
                        'pdf': 'fa-file-pdf',
                        'doc': 'fa-file-word',
                        'docx': 'fa-file-word',
                        'xls': 'fa-file-excel',
                        'xlsx': 'fa-file-excel',
                        'txt': 'fa-file-alt',
                        'jpg': 'fa-file-image',
                        'jpeg': 'fa-file-image',
                        'png': 'fa-file-image',
                        'dwg': 'fa-drafting-compass',
                        'dxf': 'fa-drafting-compass',
                        'svg': 'fa-vector-square',
                    };
                    
                    fileIcon.className = `fas ${iconMap[extension] || 'fa-file'}`;
                }
                
                removeFile.addEventListener('click', function() {
                    fileInput.value = '';
                    selectedFileContainer.style.display = 'none';
                });
                
                function formatFileSize(bytes) {
                    if (bytes === 0) return '0 Bytes';
                    const k = 1024;
                    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                    const i = Math.floor(Math.log(bytes) / Math.log(k));
                    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
                }
                
                uploadForm.addEventListener('submit', function(e) {
                    if (fileInput.files.length > 0) {
                        progressContainer.style.display = 'block';
                        uploadBtn.disabled = true;
                        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subiendo...';
                        simulateUpload();
                    } else {
                        e.preventDefault();
                        alert('Por favor, selecciona un archivo primero.');
                    }
                });
                
                function simulateUpload() {
                    let width = 0;
                    const interval = setInterval(function() {
                        if (width >= 100) {
                            clearInterval(interval);
                        } else {
                            width += 3;
                            progressBar.style.width = width + '%';
                        }
                    }, 50);
                }
            }

            // Configurar ambas áreas de upload
            setupUploadArea('Documentos');
            setupUploadArea('Planos');
            
            // Ocultar alertas después de un tiempo
            const alerts = document.querySelectorAll('.alert');
            if (alerts.length > 0) {
                setTimeout(() => {
                    alerts.forEach(alert => {
                        alert.style.opacity = '0';
                        alert.style.transition = 'opacity 0.5s ease';
                        setTimeout(() => {
                            alert.style.display = 'none';
                        }, 500);
                    });
                }, 5000);
            }

            // Control del menú móvil
            const botonMenu = document.getElementById('boton_menu');
            const navPrincipal = document.getElementById('nav_principal');
            const overlayMenu = document.getElementById('overlay_menu');
            
            botonMenu.addEventListener('click', () => {
                botonMenu.classList.toggle('activo');
                navPrincipal.classList.toggle('menu_visible');
                overlayMenu.classList.toggle('visible');
                document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
            });
            
            overlayMenu.addEventListener('click', () => {
                botonMenu.classList.remove('activo');
                navPrincipal.classList.remove('menu_visible');
                overlayMenu.classList.remove('visible');
                document.body.style.overflow = '';
            });
            
            // Efecto de scroll
            const headerPrincipal = document.getElementById('header_principal');
            
            window.addEventListener('scroll', () => {
                if (window.scrollY > 30) {
                    headerPrincipal.classList.add('scrolled');
                } else {
                    headerPrincipal.classList.remove('scrolled');
                }
            });
        });
        // Filtrado dinámico de lotes según manzana seleccionada
function setupLoteFiltrado(selectManzanaId, selectLoteId) {
    const selectManzana = document.getElementById(selectManzanaId);
    const selectLote = document.getElementById(selectLoteId);
    
    if (!selectManzana || !selectLote) return;
    
    const todasLasOpciones = Array.from(selectLote.options);
    
    selectManzana.addEventListener('change', function() {
        const manzanaSeleccionada = this.value;
        
        // Limpiar opciones
        selectLote.innerHTML = '<option value="">Seleccione un lote</option>';
        
        if (!manzanaSeleccionada) {
            selectLote.innerHTML = '<option value="">Primero seleccione una manzana</option>';
            return;
        }
        
        // Filtrar y agregar opciones
        todasLasOpciones.forEach(option => {
            if (option.value && option.dataset.manzana === manzanaSeleccionada) {
                selectLote.appendChild(option.cloneNode(true));
            }
        });
    });
}

// Aplicar a todos los selectores
setupLoteFiltrado('selectManzana', 'selectLote');
setupLoteFiltrado('manzanaDoc', 'loteDoc');
setupLoteFiltrado('manzanaPlano', 'lotePlano');
    </script>
</body>
</html>