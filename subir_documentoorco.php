<?php
// Manejo de errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Conexión a la base de datos
$servername = "localhost";
$username = "u188616411_encan_orcotuna";
$password = "encanto#1412Orco";
$dbname = "u188616411_encan_orcotuna";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// Verificar que se hayan recibido los parámetros necesarios
if (!isset($_GET['id']) || !isset($_GET['tipo'])) {
    die("Error: Parámetros incorrectos. Se requiere ID del cliente y tipo de documento.");
}

$cliente_id = $_GET['id'];
$tipo_documento = $_GET['tipo'];

// Validar el tipo de documento
$tipos_validos = ['reservado', 'financiado', 'venta'];
if (!in_array($tipo_documento, $tipos_validos)) {
    die("Error: Tipo de documento no válido");
}

// Primero verificar la estructura de la tabla clientes para encontrar las columnas correctas
$columnas_tabla = [];
$result_columns = $conn->query("SHOW COLUMNS FROM clientes");
while($row = $result_columns->fetch_assoc()) {
    $columnas_tabla[] = $row['Field'];
}

// Construir la consulta basada en las columnas que existen
$query_parts = [];
$bind_types = "";
$bind_params = [];

// Añadir condiciones para cada posible columna de identificación
if (in_array('dni', $columnas_tabla)) {
    $query_parts[] = "dni = ?";
    $bind_types .= "s";
    $bind_params[] = $cliente_id;
}

if (in_array('cliente_id', $columnas_tabla)) {
    $query_parts[] = "cliente_id = ?";
    $bind_types .= "s";
    $bind_params[] = $cliente_id;
}

if (in_array('id_cliente', $columnas_tabla)) {
    $query_parts[] = "id_cliente = ?";
    $bind_types .= "s";
    $bind_params[] = $cliente_id;
}

if (in_array('id', $columnas_tabla)) {
    $query_parts[] = "id = ?";
    $bind_types .= "s";
    $bind_params[] = $cliente_id;
}

// Si no hay columnas válidas, mostrar error
if (empty($query_parts)) {
    die("Error: No se encontraron columnas de identificación válidas en la tabla clientes.");
}

// Construir la consulta completa
$query = "SELECT nombres, apellidos, dni FROM clientes WHERE " . implode(' OR ', $query_parts);

// Preparar y ejecutar la consulta
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Error en la preparación de la consulta: " . $conn->error);
}

// Usar reflection para poder pasar un array de parámetros a bind_param
if (!empty($bind_params)) {
    $bind_params_refs = [];
    foreach ($bind_params as $key => $value) {
        $bind_params_refs[$key] = &$bind_params[$key];
    }
    
    array_unshift($bind_params_refs, $bind_types);
    
    $reflection_stmt = new ReflectionClass($stmt);
    $method = $reflection_stmt->getMethod('bind_param');
    $method->invokeArgs($stmt, $bind_params_refs);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: Cliente no encontrado con ID: " . htmlspecialchars($cliente_id));
}

$cliente = $result->fetch_assoc();
$nombre_cliente = $cliente['nombres'] . ' ' . $cliente['apellidos'];
$dni_cliente = $cliente['dni']; // Guardar el DNI para usarlo después

// Verificar si la tabla documentos existe
$check_table = $conn->query("SHOW TABLES LIKE 'documentos'");
if ($check_table->num_rows === 0) {
    // Crear la tabla documentos si no existe con la estructura especificada
    $sql_crear_tabla = "CREATE TABLE IF NOT EXISTS `documentos` (
        `id_documento` int(11) NOT NULL AUTO_INCREMENT,
        `cliente_id` varchar(50) NOT NULL COMMENT 'Puede ser DNI o ID del cliente',
        `tipo_documento` varchar(20) NOT NULL COMMENT 'reservado, financiado, venta',
        `nombre_archivo` varchar(255) NOT NULL,
        `ruta_archivo` varchar(255) NOT NULL,
        `descripcion` text DEFAULT NULL,
        `fecha_subida` datetime NOT NULL,
        PRIMARY KEY (`id_documento`),
        KEY `cliente_id` (`cliente_id`),
        KEY `tipo_documento` (`tipo_documento`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    if (!$conn->query($sql_crear_tabla)) {
        die("Error al crear la tabla documentos: " . $conn->error);
    }
}

// Procesar el formulario si se ha enviado
$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificar si se ha subido un archivo
    if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
        $nombre_archivo = $_FILES['documento']['name'];
        $tipo_archivo = $_FILES['documento']['type'];
        $tamano_archivo = $_FILES['documento']['size'];
        $tmp_archivo = $_FILES['documento']['tmp_name'];
        
        // Crear carpeta de documentos si no existe
        $directorio = 'documentos/' . $dni_cliente . '/';
        if (!is_dir($directorio)) {
            // Intenta crear el directorio con permisos completos
            if (!mkdir($directorio, 0777, true)) {
                $error = "Error al crear el directorio. Verifique los permisos del servidor.";
            }
        }
        
        if (empty($error)) {
            // Generar un nombre único para el archivo
            $nombre_archivo_final = $tipo_documento . '_' . date('Ymd_His') . '_' . $nombre_archivo;
            $ruta_completa = $directorio . $nombre_archivo_final;
            
            // Mover el archivo subido a la carpeta de destino
            if (move_uploaded_file($tmp_archivo, $ruta_completa)) {
                // Registrar la descripción si se proporcionó
                $descripcion = isset($_POST['descripcion']) ? $_POST['descripcion'] : '';
                
                // Insertar el documento en la base de datos usando la estructura definida
                $sql = "INSERT INTO documentos (cliente_id, tipo_documento, nombre_archivo, ruta_archivo, descripcion, fecha_subida) 
                       VALUES (?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("sssss", $dni_cliente, $tipo_documento, $nombre_archivo_final, $ruta_completa, $descripcion);
                    if ($stmt->execute()) {
                        $mensaje = "Documento subido correctamente";
                    } else {
                        $error = "Error al registrar el documento en la base de datos: " . $stmt->error;
                    }
                } else {
                    $error = "Error al preparar la consulta: " . $conn->error;
                }
                
                // Actualizar el estado del cliente si se ha solicitado
                if (isset($_POST['actualizar_estado']) && $_POST['actualizar_estado'] == 'si') {
                    $nuevo_estado = '';
                    switch ($tipo_documento) {
                        case 'reservado':
                            $nuevo_estado = 'reservado';
                            break;
                        case 'financiado':
                            $nuevo_estado = 'financiamiento';
                            break;
                        case 'venta':
                            $nuevo_estado = 'contado';
                            break;
                    }
                    
                    if (!empty($nuevo_estado)) {
                        // Verificar primero si la columna 'estado' existe
                        $check_column = $conn->query("SHOW COLUMNS FROM clientes LIKE 'estado'");
                        if ($check_column->num_rows > 0) {
                            // Construir la cláusula WHERE basada en los valores disponibles
                            $where_parts = [];
                            $update_bind_types = "s";
                            $update_bind_params = [$nuevo_estado];
                            
                            if (in_array('dni', $columnas_tabla)) {
                                $where_parts[] = "dni = ?";
                                $update_bind_types .= "s";
                                $update_bind_params[] = $dni_cliente;
                            }
                            
                            if (in_array('cliente_id', $columnas_tabla)) {
                                $where_parts[] = "cliente_id = ?";
                                $update_bind_types .= "s";
                                $update_bind_params[] = $cliente_id;
                            }
                            
                            if (in_array('id_cliente', $columnas_tabla)) {
                                $where_parts[] = "id_cliente = ?";
                                $update_bind_types .= "s";
                                $update_bind_params[] = $cliente_id;
                            }
                            
                            if (in_array('id', $columnas_tabla)) {
                                $where_parts[] = "id = ?";
                                $update_bind_types .= "s";
                                $update_bind_params[] = $cliente_id;
                            }
                            
                            $sql_update = "UPDATE clientes SET estado = ? WHERE " . implode(' OR ', $where_parts);
                            $stmt_update = $conn->prepare($sql_update);
                            
                            if ($stmt_update) {
                                // Usar reflection para bind_param con array
                                $update_bind_params_refs = [];
                                foreach ($update_bind_params as $key => $value) {
                                    $update_bind_params_refs[$key] = &$update_bind_params[$key];
                                }
                                
                                array_unshift($update_bind_params_refs, $update_bind_types);
                                
                                $reflection_update = new ReflectionClass($stmt_update);
                                $method_update = $reflection_update->getMethod('bind_param');
                                $method_update->invokeArgs($stmt_update, $update_bind_params_refs);
                                
                                if ($stmt_update->execute()) {
                                    $mensaje .= " y el estado del cliente ha sido actualizado a '" . $nuevo_estado . "'";
                                } else {
                                    $error = "Error al actualizar el estado del cliente: " . $stmt_update->error;
                                }
                            } else {
                                $error = "Error al preparar la consulta de actualización: " . $conn->error;
                            }
                        } else {
                            $mensaje .= ". No se pudo actualizar el estado del cliente porque la columna 'estado' no existe en la tabla 'clientes'.";
                        }
                    }
                }
            } else {
                $error = "Error al subir el archivo. Verifique los permisos de escritura en el servidor.";
            }
        }
    } else {
        $error = "No se ha seleccionado ningún archivo o ha ocurrido un error al subirlo (Código: " . $_FILES['documento']['error'] . ")";
    }
}

// Obtener documentos existentes para este cliente y tipo
$documentos = [];

// Consulta utilizando id_documento como columna primaria y cliente_id para la búsqueda
$sql_documentos = "SELECT id_documento, nombre_archivo, descripcion, fecha_subida, ruta_archivo FROM documentos 
                 WHERE cliente_id = ? AND tipo_documento = ? 
                 ORDER BY fecha_subida DESC";
$stmt_docs = $conn->prepare($sql_documentos);

if ($stmt_docs) {
    $stmt_docs->bind_param("ss", $dni_cliente, $tipo_documento);
    $stmt_docs->execute();
    $result_docs = $stmt_docs->get_result();
    
    while ($doc = $result_docs->fetch_assoc()) {
        $documentos[] = $doc;
    }
}

// Título según el tipo de documento
$titulo_pagina = "";
switch ($tipo_documento) {
    case 'reservado':
        $titulo_pagina = "Documentos de Reserva";
        $icono = "fas fa-bookmark";
        break;
    case 'financiado':
        $titulo_pagina = "Documentos de Financiamiento";
        $icono = "fas fa-credit-card";
        break;
    case 'venta':
        $titulo_pagina = "Documentos de Venta";
        $icono = "fas fa-money-bill-wave";
        break;
    default:
        $titulo_pagina = "Documentos";
        $icono = "fas fa-file";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="estilos.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a56d4;
            --secondary-color: #48bfe3;
            --accent-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --success-color: #06d6a0;
            --warning-color: #ffd166;
            --danger-color: #ef476f;
            --border-radius: 8px;
            --box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            color: #333;
            background-color: #f4f6f9;
            line-height: 1.6;
        }
        
        .page-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 30px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .header-section h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .header-section h1 i {
            margin-right: 15px;
            font-size: 2.2rem;
        }
        
        .header-section p {
            margin: 0;
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }
        
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            overflow: hidden;
            transition: var(--transition);
        }
        
        .card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            transform: translateY(-3px);
        }
        
        .card-header {
            padding: 20px 25px;
            background-color: #fff;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
        }
        
        .card-header h2 i {
            margin-right: 12px;
            color: var(--primary-color);
            font-size: 1.4rem;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e1e5eb;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .help-text {
            display: block;
            margin-top: 6px;
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-top: 20px;
            cursor: pointer;
        }
        
        .checkbox-group input[type="checkbox"] {
            margin-right: 10px;
            cursor: pointer;
            width: 18px;
            height: 18px;
        }
        
        .checkbox-group label {
            cursor: pointer;
            font-weight: normal;
            margin-bottom: 0;
        }
        
        .btn-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 25px;
            border-radius: var(--border-radius);
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            font-size: 16px;
            min-width: 160px;
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background-color: #e9ecef;
            color: var(--dark-color);
        }
        
        .btn-secondary:hover {
            background-color: #dde2e6;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
        }
        
        .alert i {
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        .alert-success {
            background-color: rgba(6, 214, 160, 0.15);
            color: #06d6a0;
            border: 1px solid rgba(6, 214, 160, 0.3);
        }
        
        .alert-danger {
            background-color: rgba(239, 71, 111, 0.15);
            color: #ef476f;
            border: 1px solid rgba(239, 71, 111, 0.3);
        }
        
        .documents-list {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .documents-list th, .documents-list td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eaedf0;
        }
        
        .documents-list th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .documents-list tr:hover {
            background-color: #f8f9ff;
        }
        
        .doc-link {
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .doc-link i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .doc-link:hover {
            color: var(--primary-dark);
        }
        
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            color: #6c757d;
            text-decoration: none;
            margin-right: 8px;
            transition: var(--transition);
            background-color: #f8f9fa;
        }
        
        .action-btn:hover {
            background-color: #e9ecef;
            color: var(--primary-color);
        }
        
        .action-btn.view:hover {
            color: var(--primary-color);
        }
        
        .action-btn.download:hover {
            color: var(--success-color);
        }
        
        .action-btn.delete:hover {
            color: var(--danger-color);
        }
        
        .no-documents {
            padding: 30px 20px;
            text-align: center;
            color: #6c757d;
            background-color: #f8f9fa;
            border-radius: var(--border-radius);
            font-size: 1.1rem;
        }
        
        .no-documents i {
            display: block;
            font-size: 3rem;
            color: #adb5bd;
            margin-bottom: 15px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 30px;
            color: white;
            margin-left: 8px;
        }
        
        .badge-reservado {
            background-color: var(--warning-color);
            color: #000;
        }
        
        .badge-financiado {
            background-color: var(--secondary-color);
        }
        
        .badge-venta {
            background-color: var(--success-color);
        }
        
        .fecha-formato {
            font-size: 0.85rem;
            color: #6c757d;
            display: block;
        }
        
        .footer-section {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: auto;
        }
        
        .footer-section p {
            margin: 0;
            opacity: 0.7;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .btn-section {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .documents-list {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .header-section h1 {
                font-size: 2rem;
            }
            
            .action-buttons {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
        }
        
        /* Custom file input styling */
        .file-input-container {
            position: relative;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .file-input-container input[type="file"] {
            position: absolute;
            font-size: 100px;
            opacity: 0;
            right: 0;
            top: 0;
            cursor: pointer;
        }
        
        .file-input-trigger {
            display: block;
            padding: 12px 15px;
            background-color: #f8f9fa;
            border: 1px dashed #ced4da;
            border-radius: var(--border-radius);
            text-align: center;
            color: #6c757d;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .file-input-trigger:hover {
            background-color: #e9ecef;
            border-color: #adb5bd;
        }
        
        .file-input-trigger i {
            margin-right: 8px;
        }
        
        #file-name {
            margin-top: 8px;
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        /* Focus visible for accessibility */
        a:focus, button:focus, input:focus, textarea:focus, select:focus {
            outline: 3px solid rgba(67, 97, 238, 0.3);
            outline-offset: 2px;
        }
        
        /* Descriptions styling */
        .description-text {
            max-width: 300px;
            white-space: normal;
            word-break: break-word;
        }
        
        .empty-description {
            color: #adb5bd;
            font-style: italic;
        }
        /* Estilos para la lista de documentos */
.document-list {
    margin-top: 20px;
}

.document-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 15px;
    background-color: #f8f9fa;
    border-radius: 6px;
    margin-bottom: 10px;
    border-left: 4px solid #4a6da7;
    transition: all 0.2s ease;
}

.document-item:hover {
    background-color: #e9ecef;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.document-info {
    display: flex;
    flex-direction: column;
}

.document-name {
    font-weight: 600;
    color: #343a40;
    margin-bottom: 2px;
}

.document-date {
    font-size: 0.85rem;
    color: #6c757d;
}

.document-actions {
    display: flex;
    gap: 8px;
}

.action-btn {
    background-color: #fff;
    border: 1px solid #dee2e6;
    color: #495057;
    border-radius: 4px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    cursor: pointer;
}

.action-btn:hover {
    background-color: #e9ecef;
}

.action-btn.delete-doc-btn:hover {
    color: #dc3545;
    border-color: #dc3545;
}

.no-documents {
    padding: 30px;
    text-align: center;
    color: #6c757d;
    background-color: #f8f9fa;
    border-radius: 6px;
    margin-top: 20px;
}

.no-documents p {
    margin: 0;
}
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="header-section">
            <h1><i class="<?php echo $icono; ?>"></i> <?php echo $titulo_pagina; ?></h1>
            <p>Cliente: <?php echo htmlspecialchars($nombre_cliente ?? ''); ?> 
               <?php if (!empty($cliente_id)): ?>
                   (ID: <?php echo htmlspecialchars($cliente_id); ?>)
               <?php endif; ?>
            </p>
        </div>

        <div class="container">
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Sección de documentos existentes -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-folder-open"></i> Documentos Existentes</h2>
                </div>
                <div class="card-body">
                    <?php if (count($documentos) > 0): ?>
                        <div class="table-responsive">
                            <table class="documents-list">
                                <thead>
                                    <tr>
                                        <th>Nombre del Archivo</th>
                                        <th>Descripción</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($documentos as $doc): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo htmlspecialchars($doc['ruta_archivo']); ?>" target="_blank" class="doc-link">
                                                    <i class="<?php 
                                                        $extension = pathinfo($doc['nombre_archivo'], PATHINFO_EXTENSION);
                                                        switch(strtolower($extension)) {
                                                            case 'pdf': echo 'fas fa-file-pdf'; break;
                                                            case 'doc': case 'docx': echo 'fas fa-file-word'; break;
                                                            case 'jpg': case 'jpeg': case 'png': echo 'fas fa-file-image'; break;
                                                            default: echo 'fas fa-file';
                                                        }
                                                    ?>"></i>
                                                    <?php echo htmlspecialchars($doc['nombre_archivo']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div class="description-text">
                                                    <?php if (!empty($doc['descripcion'])): ?>
                                                        <?php echo htmlspecialchars($doc['descripcion']); ?>
                                                    <?php else: ?>
                                                        <span class="empty-description">Sin descripción</span>
                                                        <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="fecha-formato">
                                                    <?php 
                                                        $fecha = new DateTime($doc['fecha_subida']);
                                                        echo $fecha->format('d/m/Y H:i'); 
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="<?php echo htmlspecialchars($doc['ruta_archivo']); ?>" target="_blank" class="action-btn view" title="Ver documento">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="<?php echo htmlspecialchars($doc['ruta_archivo']); ?>" download class="action-btn download" title="Descargar documento">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <button type="button" onclick="confirmarEliminarDocumento(<?php echo $doc['id_documento']; ?>)" class="action-btn delete" title="Eliminar documento">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="no-documents">
                            <i class="fas fa-folder-open"></i>
                            No hay documentos disponibles para este cliente en la categoría de 
                            <span class="badge badge-<?php echo $tipo_documento; ?>">
                                <?php echo ucfirst($tipo_documento); ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sección para subir un nuevo documento -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-cloud-upload-alt"></i> Subir Nuevo Documento</h2>
                </div>
                <div class="card-body">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="documento">Seleccionar documento:</label>
                            <div class="file-input-container">
                                <div class="file-input-trigger" id="file-input-display">
                                    <i class="fas fa-file-upload"></i> Seleccionar archivo
                                </div>
                                <input type="file" name="documento" id="documento" class="form-control-file" required>
                            </div>
                            <div id="file-name"></div>
                            <span class="help-text">Formatos permitidos: PDF, DOC, DOCX, JPG, PNG (Max: 10MB)</span>
                        </div>

                        <div class="form-group">
                            <label for="descripcion">Descripción del documento:</label>
                            <textarea name="descripcion" id="descripcion" class="form-control" rows="4" placeholder="Añada una breve descripción del documento..."></textarea>
                        </div>

                        <div class="checkbox-group">
                            <input type="checkbox" name="actualizar_estado" id="actualizar_estado" value="si" checked>
                            <label for="actualizar_estado">
                                Actualizar el estado del cliente a "<?php 
                                    switch($tipo_documento) {
                                        case 'reservado': echo 'reservado'; break;
                                        case 'financiado': echo 'financiamiento'; break;
                                        case 'venta': echo 'contado'; break;
                                    }
                                ?>"
                            </label>
                        </div>

                        <div class="btn-section">
                            <a href="sicayacliente.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-cloud-upload-alt"></i> Subir Documento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="footer-section">
            <p>Sistema de Gestión de Clientes &copy; <?php echo date('Y'); ?> | Desarrollado para la administración de lotes</p>
        </div>
    </div>

    <script>
        // Código JavaScript para validar el formulario y mejorar la UX
        document.addEventListener('DOMContentLoaded', function() {
            // Personalización del input de archivo
            const fileInput = document.getElementById('documento');
            const fileDisplay = document.getElementById('file-input-display');
            const fileName = document.getElementById('file-name');

            fileInput.addEventListener('change', function() {
                if (fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    fileName.textContent = 'Archivo seleccionado: ' + file.name;
                    
                    // Cambiar estilo del botón cuando se selecciona un archivo
                    fileDisplay.innerHTML = '<i class="fas fa-check"></i> Archivo seleccionado';
                    fileDisplay.style.backgroundColor = '#e8f4ff';
                    fileDisplay.style.borderColor = '#4361ee';
                    fileDisplay.style.color = '#4361ee';
                } else {
                    fileName.textContent = '';
                    fileDisplay.innerHTML = '<i class="fas fa-file-upload"></i> Seleccionar archivo';
                    fileDisplay.style.backgroundColor = '#f8f9fa';
                    fileDisplay.style.borderColor = '#ced4da';
                    fileDisplay.style.color = '#6c757d';
                }
            });

            // Validación del formulario
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const maxSize = 10 * 1024 * 1024; // 10MB en bytes
                
                if (fileInput.files.length > 0) {
                    const fileSize = fileInput.files[0].size;
                    if (fileSize > maxSize) {
                        e.preventDefault();
                        alert('El archivo es demasiado grande. El tamaño máximo permitido es 10MB.');
                        return false;
                    }
                    
                    // Validar extensión del archivo
                    const fileName = fileInput.files[0].name;
                    const extension = fileName.split('.').pop().toLowerCase();
                    const allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
                    
                    if (!allowedExtensions.includes(extension)) {
                        e.preventDefault();
                        alert('Formato de archivo no permitido. Los formatos permitidos son: PDF, DOC, DOCX, JPG, PNG');
                        return false;
                    }
                }
            });
        });

        // Función para confirmar eliminación de un documento
function confirmarEliminarDocumento(documentoId) {
    if (confirm('¿Estás seguro de que deseas eliminar este documento? Esta acción no se puede deshacer.')) {
        // Create and send AJAX request
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'eliminar_documentosicaya.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            console.log('Response received:', this.responseText);
            try {
                const response = JSON.parse(this.responseText);
                if (response.success) {
                    alert(response.message);
                    // Reload the page to reflect changes
                    location.reload();
                } else {
                    alert('Error: ' + response.message);
                }
            } catch (e) {
                console.error('Error parsing JSON:', e);
                alert('Error en la respuesta del servidor');
            }
        };
        
        xhr.onerror = function() {
            console.error('Request error');
            alert('Error al comunicarse con el servidor');
        };
        
        // Send the data
        xhr.send('id_documento=' + documentoId);
    }
}
        // Función para mostrar alertas con animación
        function mostrarAlerta(mensaje, tipo) {
            const alerta = document.createElement('div');
            alerta.className = 'alert alert-' + tipo;
            alerta.innerHTML = '<i class="fas fa-' + (tipo === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + mensaje;
            
            // Insertar alerta al principio del contenedor
            const container = document.querySelector('.container');
            container.insertBefore(alerta, container.firstChild);
            
            // Aplicar estilo para animación
            setTimeout(() => {
                alerta.style.opacity = '1';
            }, 10);
            
            // Eliminar la alerta después de 5 segundos
            setTimeout(() => {
                alerta.style.opacity = '0';
                setTimeout(() => {
                    alerta.remove();
                }, 300);
            }, 5000);
        }
    </script>
</body>
</html>