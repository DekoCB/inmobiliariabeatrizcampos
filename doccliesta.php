<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verificar si hay una sesión activa
if (!isset($_SESSION['usuario'])) {
    header("Location: acceso.php");
    exit();
}

// Configuración de conexión a base de datos
try {
$servername = "localhost";
    $username = "u188616411_estancia";
    $password = "Estanci4_proyec@";
    $dbname = "u188616411_estancia";
    
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener ID del cliente y tipo de documento
$cliente_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tipo_documento = isset($_GET['tipo']) ? $_GET['tipo'] : 'general';

if ($cliente_id <= 0) {
    die("ID de cliente inválido");
}

// Obtener información del cliente
$cliente_info = null;
$sql_cliente = "SELECT * FROM clientes WHERE id = ?";
$stmt = $conn->prepare($sql_cliente);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $cliente_info = $result->fetch_assoc();
} else {
    die("Cliente no encontrado");
}
$stmt->close();

// Crear tabla de documentos si no existe
$create_table_sql = "
CREATE TABLE IF NOT EXISTS documentos_clientes (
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
    INDEX idx_cliente_id (cliente_id),
    INDEX idx_tipo_documento (tipo_documento)
)";

$conn->query($create_table_sql);

// Configurar directorio de subida
$directorio_base = "documentos_clientes/";
if (!file_exists($directorio_base)) {
    mkdir($directorio_base, 0755, true);
}

$directorio_cliente = $directorio_base . "cliente_" . $cliente_id . "/";
if (!file_exists($directorio_cliente)) {
    mkdir($directorio_cliente, 0755, true);
}

$mensaje = "";
$error = "";

// PROCESO DE ELIMINACIÓN - MEJORADO
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $doc_id = (int)$_GET['eliminar'];
    
    try {
        // Obtener información del documento antes de eliminarlo
        $sql_doc = "SELECT * FROM documentos_clientes WHERE id = ? AND cliente_id = ?";
        $stmt = $conn->prepare($sql_doc);
        
        if (!$stmt) {
            throw new Exception("Error preparando consulta: " . $conn->error);
        }
        
        $stmt->bind_param("ii", $doc_id, $cliente_id);
        $stmt->execute();
        $doc_result = $stmt->get_result();
        
        if ($doc_result->num_rows > 0) {
            $doc_info = $doc_result->fetch_assoc();
            $archivo_eliminado = false;
            
            // Intentar eliminar archivo físico
            if (!empty($doc_info['ruta_archivo']) && file_exists($doc_info['ruta_archivo'])) {
                if (unlink($doc_info['ruta_archivo'])) {
                    $archivo_eliminado = true;
                    error_log("Archivo físico eliminado exitosamente: " . $doc_info['ruta_archivo']);
                } else {
                    error_log("ADVERTENCIA: No se pudo eliminar el archivo físico: " . $doc_info['ruta_archivo']);
                    // Continúa con la eliminación de la base de datos aunque el archivo no se elimine
                }
            } else {
                error_log("ADVERTENCIA: Archivo físico no encontrado: " . $doc_info['ruta_archivo']);
            }
            
            // Eliminar registro de la base de datos
            $sql_delete = "DELETE FROM documentos_clientes WHERE id = ? AND cliente_id = ?";
            $stmt_delete = $conn->prepare($sql_delete);
            
            if (!$stmt_delete) {
                throw new Exception("Error preparando eliminación: " . $conn->error);
            }
            
            $stmt_delete->bind_param("ii", $doc_id, $cliente_id);
            
            if ($stmt_delete->execute()) {
                if ($stmt_delete->affected_rows > 0) {
                    $mensaje = "Documento eliminado correctamente";
                    if (!$archivo_eliminado) {
                        $mensaje .= " (registro eliminado de la base de datos, pero el archivo físico no pudo ser eliminado)";
                    }
                    error_log("Documento eliminado exitosamente - ID: $doc_id, Cliente: $cliente_id");
                } else {
                    $error = "No se encontró el documento para eliminar o ya fue eliminado";
                }
            } else {
                throw new Exception("Error al eliminar documento de la base de datos: " . $stmt_delete->error);
            }
            
            $stmt_delete->close();
            
        } else {
            $error = "Documento no encontrado o no pertenece a este cliente";
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $error = "Error al eliminar documento: " . $e->getMessage();
        error_log("Error eliminando documento ID $doc_id para cliente $cliente_id: " . $e->getMessage());
    }
    
    // Redireccionar para evitar reenvío del formulario
    $redirect_url = "estacliente.php?id=" . $cliente_id . "&tipo=" . urlencode($tipo_documento);
    if (!empty($mensaje)) {
        $redirect_url .= "&msg=" . urlencode($mensaje);
    } elseif (!empty($error)) {
        $redirect_url .= "&err=" . urlencode($error);
    }
    
    header("Location: " . $redirect_url);
    exit();
}

// Procesar subida de archivo
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['documento'])) {
    try {
        $archivo = $_FILES['documento'];
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
        $tipo_doc = isset($_POST['tipo_documento']) ? $_POST['tipo_documento'] : $tipo_documento;
        
        // Validaciones básicas
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Error en la subida del archivo: " . $archivo['error']);
        }
        
        if ($archivo['size'] > 50 * 1024 * 1024) { // 50MB límite
            throw new Exception("El archivo es demasiado grande. Máximo 50MB permitido.");
        }
        
        // Extensiones permitidas
        $extensiones_permitidas = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif', 'txt', 'xlsx', 'xls'];
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $extensiones_permitidas)) {
            throw new Exception("Tipo de archivo no permitido. Extensiones permitidas: " . implode(', ', $extensiones_permitidas));
        }
        
        // Generar nombre único para el archivo
        $timestamp = time();
        $nombre_archivo = $timestamp . "_" . uniqid() . "." . $extension;
        $ruta_completa = $directorio_cliente . $nombre_archivo;
        
        // Mover archivo
        if (!move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            throw new Exception("Error al guardar el archivo en el servidor");
        }
        
        // Guardar información en base de datos
        $sql_insert = "INSERT INTO documentos_clientes 
                      (cliente_id, cliente_dni, cliente_nombre, tipo_documento, nombre_archivo, 
                       nombre_original, ruta_archivo, tamano_archivo, tipo_mime, descripcion, subido_por) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql_insert);
        $cliente_nombre_completo = $cliente_info['nombres'] . ' ' . $cliente_info['apellidos'];
        
        $stmt->bind_param("issssssssss",
            $cliente_id,
            $cliente_info['dni'],
            $cliente_nombre_completo,
            $tipo_doc,
            $nombre_archivo,
            $archivo['name'],
            $ruta_completa,
            $archivo['size'],
            $archivo['type'],
            $descripcion,
            $_SESSION['usuario']
        );
        
        if ($stmt->execute()) {
            $mensaje = "Documento subido correctamente";
        } else {
            throw new Exception("Error al guardar en base de datos: " . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        
        // Eliminar archivo si se subió pero falló la base de datos
        if (isset($ruta_completa) && file_exists($ruta_completa)) {
            unlink($ruta_completa);
        }
    }
}

// Obtener documentos existentes del cliente
$documentos_existentes = [];
$sql_docs = "SELECT * FROM documentos_clientes WHERE cliente_id = ? ORDER BY fecha_subida DESC";
$stmt = $conn->prepare($sql_docs);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$result_docs = $stmt->get_result();

while ($doc = $result_docs->fetch_assoc()) {
    $documentos_existentes[] = $doc;
}
$stmt->close();

// Mostrar mensajes de redirección
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
}
if (isset($_GET['err'])) {
    $error = $_GET['err'];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Documentos - Cliente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            padding: 2rem 0;
        }
        
        .document-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
            backdrop-filter: blur(8.5px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .client-info {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        
        .upload-area {
            border: 3px dashed #667eea;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: #764ba2;
            background-color: rgba(102, 126, 234, 0.05);
        }
        
        .document-item {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .document-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 0.7rem 2rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .btn-danger {
            border-radius: 20px;
        }
        
        .btn-success {
            border-radius: 20px;
        }
        
        .file-icon {
            font-size: 2rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .document-type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .type-general { background-color: #e3f2fd; color: #1565c0; }
        .type-contrato { background-color: #f3e5f5; color: #7b1fa2; }
        
        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 50px;
            padding: 0.5rem 1rem;
            text-decoration: none;
            color: #667eea;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-btn:hover {
            background: white;
            color: #764ba2;
            transform: translateX(-5px);
        }
        /* Estilos para impresión */
@media print {
    body {
        background: white !important;
    }
    
    .back-btn,
    .document-card:first-child,
    .btn,
    .no-print {
        display: none !important;
    }
    
    .document-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
        page-break-inside: avoid;
    }
    
    .client-info {
        background: #f0f0f0 !important;
        color: black !important;
        border: 1px solid #ccc;
    }
    
    .document-item {
        page-break-inside: avoid;
        border: 1px solid #ddd !important;
    }
    
    .print-header {
        display: block !important;
        text-align: center;
        margin-bottom: 20px;
        border-bottom: 2px solid #333;
        padding-bottom: 10px;
    }
    
    .print-footer {
        display: block !important;
        text-align: center;
        margin-top: 30px;
        padding-top: 10px;
        border-top: 1px solid #ccc;
        font-size: 0.8rem;
    }
}

.print-only {
    display: none;
}

@media print {
    .print-only {
        display: block !important;
    }
}

.btn-print {
    background: linear-gradient(45deg, #28a745, #20c997);
    border: none;
    border-radius: 25px;
    padding: 0.7rem 2rem;
    transition: all 0.3s ease;
    color: white;
}

.btn-print:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
}
    </style>
</head>
<body>
    <a href="estacliente.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Volver
    </a>

    <div class="container">
        <div class="document-card">
            <!-- Información del Cliente -->
            <div class="client-info">
                <h2><i class="fas fa-user"></i> <?php echo htmlspecialchars($cliente_info['nombres'] . ' ' . $cliente_info['apellidos']); ?></h2>
                <p><strong>DNI:</strong> <?php echo htmlspecialchars($cliente_info['dni']); ?></p>
                <p><strong>Lote:</strong> Manzana <?php echo htmlspecialchars($cliente_info['manzana']); ?>, Lote <?php echo htmlspecialchars($cliente_info['lote']); ?></p>
                <p><strong>Tipo de Documento:</strong> 
                    <span class="badge bg-light text-dark">
                        <?php echo $tipo_documento === 'general' ? 'Documentos Generales' : 'Contratos'; ?>
                    </span>
                </p>
            </div>

            <!-- Mensajes -->
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Formulario de Subida -->
            <h3><i class="fas fa-cloud-upload-alt"></i> Subir Documento</h3>
            <form method="post" enctype="multipart/form-data">
                <div class="upload-area" id="uploadArea">
                    <i class="fas fa-cloud-upload-alt file-icon"></i>
                    <h5>Arrastra tu archivo aquí o haz clic para seleccionar</h5>
                    <p class="text-muted">Archivos permitidos: PDF, DOC, DOCX, JPG, PNG, TXT, Excel (Máximo 50MB)</p>
                    <input type="file" class="form-control" id="documento" name="documento" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.txt,.xlsx,.xls" style="display: none;">
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="tipo_documento" class="form-label">Tipo de Documento:</label>
                        <select class="form-select" id="tipo_documento" name="tipo_documento">
                            <option value="general" <?php echo $tipo_documento === 'general' ? 'selected' : ''; ?>>Documentos Generales</option>
                            <option value="contrato" <?php echo $tipo_documento === 'contrato' ? 'selected' : ''; ?>>Contratos</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción (Opcional):</label>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="3" placeholder="Describe el contenido del documento..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Subir Documento
                </button>
            </form>
        </div>

        <!-- Lista de Documentos Existentes -->
        <div class="document-card">
           <div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="fas fa-folder-open"></i> Documentos del Cliente (<?php echo count($documentos_existentes); ?>)</h3>
    <?php if (!empty($documentos_existentes)): ?>
        <button onclick="imprimirDocumentos()" class="btn btn-primary">
            <i class="fas fa-print"></i> Imprimir Lista
        </button>
    <?php endif; ?>
</div>
            
            <?php if (!empty($documentos_existentes)): ?>
                <?php foreach ($documentos_existentes as $doc): ?>
                    <div class="document-item">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <?php
                                $extension = strtolower(pathinfo($doc['nombre_original'], PATHINFO_EXTENSION));
                                $icon_class = 'fas fa-file';
                                
                                switch ($extension) {
                                    case 'pdf': $icon_class = 'fas fa-file-pdf text-danger'; break;
                                    case 'doc':
                                    case 'docx': $icon_class = 'fas fa-file-word text-primary'; break;
                                    case 'jpg':
                                    case 'jpeg':
                                    case 'png':
                                    case 'gif': $icon_class = 'fas fa-file-image text-success'; break;
                                    case 'xlsx':
                                    case 'xls': $icon_class = 'fas fa-file-excel text-success'; break;
                                    case 'txt': $icon_class = 'fas fa-file-alt text-secondary'; break;
                                }
                                ?>
                                <i class="<?php echo $icon_class; ?>" style="font-size: 1.5rem;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($doc['nombre_original']); ?></h6>
                                <small class="text-muted">
                                    <span class="document-type-badge type-<?php echo $doc['tipo_documento']; ?>">
                                        <?php echo $doc['tipo_documento']; ?>
                                    </span>
                                    | Subido: <?php echo date('d/m/Y H:i', strtotime($doc['fecha_subida'])); ?>
                                    | Por: <?php echo htmlspecialchars($doc['subido_por']); ?>
                                    | <?php echo number_format($doc['tamano_archivo'] / 1024, 2); ?> KB
                                </small>
                                <?php if (!empty($doc['descripcion'])): ?>
                                    <p class="mb-0 mt-1 text-muted small"><?php echo htmlspecialchars($doc['descripcion']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="document-actions">
                            <a href="<?php echo $doc['ruta_archivo']; ?>" target="_blank" class="btn btn-success btn-sm me-2">
                                <i class="fas fa-download"></i> Ver
                            </a>
                            <button type="button" class="btn btn-danger btn-sm" 
                                    onclick="confirmarEliminar(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['nombre_original'], ENT_QUOTES); ?>')">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-folder-open" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="mt-2">No hay documentos subidos para este cliente</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Funcionalidad drag & drop
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('documento');

        uploadArea.addEventListener('click', () => {
            fileInput.click();
        });

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#764ba2';
            uploadArea.style.backgroundColor = 'rgba(118, 75, 162, 0.1)';
        });

        uploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#667eea';
            uploadArea.style.backgroundColor = 'transparent';
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#667eea';
            uploadArea.style.backgroundColor = 'transparent';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                updateFileName(files[0].name);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                updateFileName(e.target.files[0].name);
            }
        });

        function updateFileName(fileName) {
            const uploadText = uploadArea.querySelector('h5');
            uploadText.textContent = 'Archivo seleccionado: ' + fileName;
        }

        // FUNCIÓN DE ELIMINACIÓN MEJORADA
        function confirmarEliminar(docId, nombreArchivo) {
            // Crear un mensaje más específico
            const mensaje = `¿Está seguro que desea eliminar el documento "${nombreArchivo}"?\n\nEsta acción no se puede deshacer.`;
            
            if (confirm(mensaje)) {
                // Mostrar indicador de carga
                const btnEliminar = event.target.closest('button');
                const textoOriginal = btnEliminar.innerHTML;
                btnEliminar.disabled = true;
                btnEliminar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Eliminando...';
                
                // Construir URL de eliminación
                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.set('eliminar', docId);
                
                // Redirigir para eliminar
                window.location.href = currentUrl.toString();
            }
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                if (alert.classList.contains('show')) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            });
        }, 5000);

        // Debug: Agregar logs para verificar funcionamiento
        console.log('Script de eliminación cargado correctamente');
        
        // Verificar que todos los botones de eliminar tengan el evento
        document.addEventListener('DOMContentLoaded', function() {
            const botonesEliminar = document.querySelectorAll('.btn-danger');
            console.log('Botones de eliminar encontrados:', botonesEliminar.length);
        });
       
function imprimirDocumentosConImagenes() {
    const ventanaImpresion = window.open('', '_blank');
    
    const contenidoImpresion = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Documentos - <?php echo htmlspecialchars($cliente_info['nombres'] . ' ' . $cliente_info['apellidos']); ?></title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; }
                .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
                .client-info { background: #f0f0f0; padding: 15px; margin-bottom: 20px; border-radius: 8px; }
                .documento { border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; page-break-inside: avoid; }
                .documento h4 { margin: 0 0 10px 0; color: #333; }
                .documento img { max-width: 200px; max-height: 150px; margin-top: 10px; }
                .footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #ccc; text-align: center; font-size: 0.8rem; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>LISTA DE DOCUMENTOS DEL CLIENTE</h1>
                <p><strong>Fecha:</strong> ${new Date().toLocaleDateString('es-PE')}</p>
            </div>
            
            <div class="client-info">
                <h3><?php echo htmlspecialchars($cliente_info['nombres'] . ' ' . $cliente_info['apellidos']); ?></h3>
                <p><strong>DNI:</strong> <?php echo htmlspecialchars($cliente_info['dni']); ?></p>
                <p><strong>Lote:</strong> Manzana <?php echo htmlspecialchars($cliente_info['manzana']); ?>, Lote <?php echo htmlspecialchars($cliente_info['lote']); ?></p>
            </div>
            
            <h3>Documentos (<?php echo count($documentos_existentes); ?>)</h3>
            
            <?php foreach ($documentos_existentes as $doc): ?>
            <div class="documento">
                <h4><?php echo htmlspecialchars($doc['nombre_original']); ?></h4>
                <p><strong>Tipo:</strong> <?php echo htmlspecialchars($doc['tipo_documento']); ?></p>
                <p><strong>Fecha subida:</strong> <?php echo date('d/m/Y H:i', strtotime($doc['fecha_subida'])); ?></p>
                <p><strong>Subido por:</strong> <?php echo htmlspecialchars($doc['subido_por']); ?></p>
                <p><strong>Tamaño:</strong> <?php echo number_format($doc['tamano_archivo'] / 1024, 2); ?> KB</p>
                <?php if (!empty($doc['descripcion'])): ?>
                <p><strong>Descripción:</strong> <?php echo htmlspecialchars($doc['descripcion']); ?></p>
                <?php endif; ?>
                
                <?php 
                $extension = strtolower(pathinfo($doc['nombre_original'], PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])):
                ?>
                <img src="<?php echo $doc['ruta_archivo']; ?>" alt="Vista previa">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            
            <div class="footer">
                <p>Documento generado por el Sistema de Gestión</p>
                <p>Usuario: <?php echo htmlspecialchars($_SESSION['usuario']); ?></p>
            </div>
        </body>
        </html>
    `;
    
    ventanaImpresion.document.write(contenidoImpresion);
    ventanaImpresion.document.close();
    
    ventanaImpresion.onload = function() {
        ventanaImpresion.print();
    };
}
// 🖨️ IMPRIMIR TODOS LOS DOCUMENTOS REALES
function imprimirDocumentos() {
    const documentos = [
        <?php foreach ($documentos_existentes as $index => $doc): ?>
        {
            ruta: '<?php echo $doc['ruta_archivo']; ?>',
            nombre: '<?php echo htmlspecialchars($doc['nombre_original'], ENT_QUOTES); ?>',
            extension: '<?php echo strtolower(pathinfo($doc['nombre_original'], PATHINFO_EXTENSION)); ?>'
        }<?php echo $index < count($documentos_existentes) - 1 ? ',' : ''; ?>
        <?php endforeach; ?>
    ];

    if (documentos.length === 0) {
        alert('No hay documentos para imprimir');
        return;
    }

    if (!confirm(`Se abrirán ${documentos.length} documento(s) en pestañas separadas para imprimir. ¿Continuar?`)) {
        return;
    }

    // Abrir cada documento
    documentos.forEach((doc, index) => {
        setTimeout(() => {
            const ventana = window.open(doc.ruta, '_blank');
            
            // Para imágenes, crear página HTML con autoimpresión
            if (['jpg', 'jpeg', 'png', 'gif'].includes(doc.extension)) {
                setTimeout(() => {
                    ventana.document.write(`
                        <!DOCTYPE html>
                        <html>
                        <head>
                            <title>${doc.nombre}</title>
                            <style>
                                body { 
                                    margin: 0; 
                                    display: flex; 
                                    justify-content: center; 
                                    align-items: center; 
                                    min-height: 100vh; 
                                    background: #f0f0f0;
                                }
                                img { 
                                    max-width: 95%; 
                                    max-height: 95vh;
                                    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                                }
                                @media print {
                                    body { background: white; }
                                    img { 
                                        max-width: 100%; 
                                        box-shadow: none;
                                    }
                                }
                            </style>
                        </head>
                        <body>
                            <img src="${doc.ruta}" alt="${doc.nombre}" onload="setTimeout(() => window.print(), 500)">
                        </body>
                        </html>
                    `);
                    ventana.document.close();
                }, 100);
            } else if (doc.extension === 'pdf') {
                // PDFs se abren y el usuario imprime manualmente con Ctrl+P
                setTimeout(() => {
                    try {
                        ventana.print();
                    } catch (e) {
                        console.log('Usuario debe usar Ctrl+P para imprimir el PDF');
                    }
                }, 1500);
            }
        }, index * 800); // 800ms entre cada ventana
    });
}
    </script>
</body>
</html>

<?php $conn->close(); ?>