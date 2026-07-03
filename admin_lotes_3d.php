<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuración de proyectos (misma que en el archivo principal)
$proyectos = [
    'victor' => [
        'nombre' => 'Proyecto Victor',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_victor',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_victor'
    ],
    'hogar' => [
        'nombre' => 'Proyecto Hogar',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hogar',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_hogar'
    ],
    'aurora' => [
        'nombre' => 'Proyecto Aurora',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_aurora',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_aurora'
    ],
    'colina' => [
        'nombre' => 'Proyecto Colina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_colina',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_colina'
    ]
];

// ============================================
// CREAR TABLA EN TODAS LAS BASES DE DATOS
// ============================================
// ============================================
// CREAR/ACTUALIZAR TABLA EN TODAS LAS BASES DE DATOS
// ============================================
$sql_crear_tabla = "
CREATE TABLE IF NOT EXISTS lotes_3d (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proyecto_key VARCHAR(50) NOT NULL,
    url_3d TEXT NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_proyecto (proyecto_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

$resultados_creacion = [];

foreach ($proyectos as $key => $config) {
    try {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if ($conn->connect_error) {
            $resultados_creacion[$key] = "❌ Error de conexión: " . $conn->connect_error;
            continue;
        }
        
        $conn->set_charset("utf8mb4");
        
        // 1. Crear tabla si no existe
        if ($conn->query($sql_crear_tabla) === TRUE) {
            $resultado_tabla = "✅ Tabla verificada";
        } else {
            $resultado_tabla = "⚠️ Error tabla: " . $conn->error;
        }
        
        // 2. Verificar si existe la columna url_ubicacion
        $check_column = $conn->query("SHOW COLUMNS FROM lotes_3d LIKE 'url_ubicacion'");
        
        if ($check_column->num_rows == 0) {
            // La columna NO existe, agregarla
            if ($conn->query("ALTER TABLE lotes_3d ADD COLUMN url_ubicacion TEXT NULL AFTER url_3d")) {
                $resultado_columna = " | ✅ Columna url_ubicacion agregada";
            } else {
                $resultado_columna = " | ⚠️ Error columna: " . $conn->error;
            }
        } else {
            $resultado_columna = " | ✅ Columna url_ubicacion ya existe";
        }
        
        $resultados_creacion[$key] = $resultado_tabla . $resultado_columna;
        
        $conn->close();
        
    } catch (Exception $e) {
        $resultados_creacion[$key] = "❌ Excepción: " . $e->getMessage();
    }
}
// ============================================
// PROCESAR FORMULARIOS
// ============================================
$mensaje = "";
$error = "";

// Guardar/Actualizar enlace 3D
if (isset($_POST['guardar_enlace'])) {
    $proyecto_key = $_POST['proyecto_key'];
    $url_3d = trim($_POST['url_3d']);
    $url_ubicacion = trim($_POST['url_ubicacion']); // NUEVO
    $descripcion = trim($_POST['descripcion']);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    if (empty($proyecto_key) || empty($url_3d)) {
        $error = "El proyecto y la URL 3D son obligatorios";
    } else {
        $guardados = 0;
        
        foreach ($proyectos as $key => $config) {
            try {
                $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
                
                if ($conn->connect_error) continue;
                
                $conn->set_charset("utf8mb4");
                
                $check = $conn->prepare("SELECT id FROM lotes_3d WHERE proyecto_key = ?");
                $check->bind_param("s", $proyecto_key);
                $check->execute();
                $result = $check->get_result();
                
                if ($result->num_rows > 0) {
                    // Actualizar
                    $stmt = $conn->prepare("UPDATE lotes_3d SET url_3d = ?, url_ubicacion = ?, descripcion = ?, activo = ? WHERE proyecto_key = ?");
                    $stmt->bind_param("sssis", $url_3d, $url_ubicacion, $descripcion, $activo, $proyecto_key);
                } else {
                    // Insertar
                    $stmt = $conn->prepare("INSERT INTO lotes_3d (proyecto_key, url_3d, url_ubicacion, descripcion, activo) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssi", $proyecto_key, $url_3d, $url_ubicacion, $descripcion, $activo);
                }
                
                if ($stmt->execute()) {
                    $guardados++;
                }
                
                $stmt->close();
                $conn->close();
                
            } catch (Exception $e) {
                // Continuar
            }
        }
        
        if ($guardados > 0) {
            $mensaje = "✅ Enlaces guardados correctamente en {$guardados} bases de datos";
        } else {
            $error = "❌ No se pudo guardar en ninguna base de datos";
        }
    }
}

// Eliminar enlace
if (isset($_GET['eliminar'])) {
    $proyecto_key = $_GET['eliminar'];
    
    $eliminados = 0;
    
    foreach ($proyectos as $key => $config) {
        try {
            $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
            
            if ($conn->connect_error) continue;
            
            $stmt = $conn->prepare("DELETE FROM lotes_3d WHERE proyecto_key = ?");
            $stmt->bind_param("s", $proyecto_key);
            
            if ($stmt->execute()) {
                $eliminados++;
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            // Continuar
        }
    }
    
    if ($eliminados > 0) {
        $mensaje = "✅ Enlace eliminado de {$eliminados} bases de datos";
    }
}

// ============================================
// OBTENER ENLACES ACTUALES
// ============================================
$enlaces_actuales = [];

// Obtener de la primera base de datos disponible
foreach ($proyectos as $key => $config) {
    try {
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        
        if ($conn->connect_error) continue;
        
        $result = $conn->query("SELECT * FROM lotes_3d ORDER BY proyecto_key");
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                // Evitar duplicados
                if (!isset($enlaces_actuales[$row['proyecto_key']])) {
                    $enlaces_actuales[$row['proyecto_key']] = $row;
                }
            }
        }
        
        $conn->close();
        break; // Solo necesitamos leer de una BD
        
    } catch (Exception $e) {
        continue;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lotes 3D - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 1400px;
            margin: 0 auto;
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 3s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .header h1 {
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .header p {
            font-size: 1.1em;
            opacity: 0.95;
            position: relative;
            z-index: 1;
        }
        
        .btn-dashboard {
            background: white;
            color: #E91E8C;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .btn-dashboard:hover {
            background: #f0f4ff;
            color: #E91E8C;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        
        .status-badge {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-success { 
            background: #d4edda; 
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .status-error { 
            background: #f8d7da; 
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .status-warning { 
            background: #fff3cd; 
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }
        
        .card-header {
            border: none;
            padding: 20px 30px;
            font-weight: 600;
            font-size: 1.1em;
        }
        
        .bg-info {
            background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%) !important;
        }
        
        .bg-primary {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%) !important;
        }
        
        .bg-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .form-label {
            font-weight: 600;
            color: #E91E8C;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e3e8f0;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #D91E6C;
            box-shadow: 0 0 0 0.2rem rgba(42, 82, 152, 0.15);
        }
        
        .form-check-input:checked {
            background-color: #D91E6C;
            border-color: #D91E6C;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #152a52 0%, #E91E8C 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(233, 30, 140, 0.4);
        }
        
        .table {
            border-radius: 10px;
            overflow: hidden;
        }
        
        .table-dark {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
        }
        
        .table-hover tbody tr {
            transition: all 0.3s ease;
        }
        
        .table-hover tbody tr:hover {
            background-color: #f0f4ff;
            transform: scale(1.01);
        }
        
        .btn-action {
            margin: 2px;
            border-radius: 8px;
            padding: 8px 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%);
            border: none;
        }
        
        .btn-info:hover {
            background: linear-gradient(135deg, #138496 0%, #1a9970 100%);
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            border: none;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #c82333 0%, #bd2130 100%);
            transform: translateY(-2px);
        }
        
        .alert {
            border: none;
            border-radius: 12px;
            padding: 20px 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: slideDown 0.5s ease-in;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .badge {
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .badge.bg-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
        }
        
        .badge.bg-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%) !important;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-container {
                padding: 20px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 1.5em;
            }
            
            .btn-action {
                margin-bottom: 5px;
            }
        }
        
        /* Efectos adicionales */
        .text-primary {
            color: #D91E6C !important;
        }
        
        .text-primary:hover {
            color: #E91E8C !important;
        }
        
        small.text-muted {
            color: #6c757d !important;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <div style="display:flex;align-items:center;gap:15px;"><img src="beatriz.png" alt="Inmobiliaria Beatriz Campos" style="height:80px; margin-right:15px; vertical-align:middle;"><div><h1 style="margin:0;"><i class="fas fa-cube me-2"></i>Lotes 3D</h1><p style="margin:0;opacity:.85;font-size:.9em;">Inmobiliaria Beatriz Campos</p></div></div>
                    <p class="mb-0">Gestiona los enlaces de visualización 3D por proyecto</p>
                </div>
               <button type="button" class="btn-dashboard" style="cursor: pointer; position: relative; z-index: 999; border: none;" onclick="window.location.href='loginguindales.php'">
    <i class="fas fa-arrow-left"></i>
    Volver al Dashboard
</button>
            </div>
        </div>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- MOSTRAR RESULTADOS DE CREACIÓN DE TABLAS -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-database me-2"></i>Estado de las Tablas en las Bases de Datos</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($resultados_creacion as $proyecto => $resultado): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="status-badge status-<?= strpos($resultado, '✅') !== false ? 'success' : (strpos($resultado, '⚠️') !== false ? 'warning' : 'error') ?>">
                                <strong><?= $proyectos[$proyecto]['nombre'] ?>:</strong><br>
                                <?= $resultado ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- FORMULARIO PARA AGREGAR/EDITAR -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Agregar/Editar Enlace 3D</h5>
            </div>
            <div class="card-body">
 <form method="post">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label"><i class="fas fa-folder me-2"></i>Proyecto *</label>
            <select name="proyecto_key" class="form-select" required>
                <option value="">-- Seleccione un proyecto --</option>
                <?php foreach ($proyectos as $key => $proyecto): ?>
                    <option value="<?= $key ?>"><?= $proyecto['nombre'] ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="col-md-6 mb-3">
            <label class="form-label"><i class="fas fa-toggle-on me-2"></i>Estado</label>
            <div class="form-check form-switch mt-2">
                <input class="form-check-input" type="checkbox" name="activo" id="activo" checked>
                <label class="form-check-label" for="activo">
                    Activo
                </label>
            </div>
        </div>
    </div>
    
    <div class="mb-3">
        <label class="form-label"><i class="fas fa-cube me-2"></i>URL del Lote 3D *</label>
        <input type="url" name="url_3d" class="form-control" 
               placeholder="https://ejemplo.com/lote3d" required>
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Ingresa la URL completa del visualizador 3D (ej: link de Sketchfab, Matterport, etc.)
        </small>
    </div>
    
    <div class="mb-3">
        <label class="form-label"><i class="fas fa-map-marker-alt me-2"></i>URL de Ubicación Google Maps</label>
        <input type="url" name="url_ubicacion" class="form-control" 
               placeholder="https://goo.gl/maps/xxxxx">
        <small class="text-muted">
            <i class="fas fa-info-circle me-1"></i>
            Link de Google Maps del proyecto (opcional)
        </small>
    </div>
    
    <div class="mb-3">
        <label class="form-label"><i class="fas fa-align-left me-2"></i>Descripción (opcional)</label>
        <textarea name="descripcion" class="form-control" rows="3" 
                  placeholder="Descripción del modelo 3D..."></textarea>
    </div>
    
    <button type="submit" name="guardar_enlace" class="btn btn-primary btn-lg">
        <i class="fas fa-save me-2"></i>Guardar Enlaces
    </button>
</form>
            </div>
        </div>
        
        <!-- TABLA DE ENLACES ACTUALES -->
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Enlaces 3D Configurados</h5>
            </div>
            <div class="card-body">
                <?php if (empty($enlaces_actuales)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3 d-block"></i>
                        <h5>No hay enlaces 3D configurados aún</h5>
                        <p class="mb-0">Agrega uno usando el formulario de arriba para comenzar.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
<thead class="table-dark">
    <tr>
        <th><i class="fas fa-folder me-2"></i>Proyecto</th>
        <th><i class="fas fa-cube me-2"></i>URL 3D</th>
        <th><i class="fas fa-map-marker-alt me-2"></i>Ubicación</th>
        <th><i class="fas fa-align-left me-2"></i>Descripción</th>
        <th><i class="fas fa-toggle-on me-2"></i>Estado</th>
        <th><i class="fas fa-clock me-2"></i>Última Actualización</th>
        <th><i class="fas fa-cogs me-2"></i>Acciones</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($enlaces_actuales as $enlace): ?>
        <tr>
            <td>
                <strong class="text-primary">
                    <?= $proyectos[$enlace['proyecto_key']]['nombre'] ?? $enlace['proyecto_key'] ?>
                </strong>
            </td>
            <td>
                <a href="<?= htmlspecialchars($enlace['url_3d']) ?>" 
                   target="_blank" 
                   class="text-primary">
                    <i class="fas fa-cube me-1"></i>
                    <?= substr($enlace['url_3d'], 0, 30) ?>...
                </a>
            </td>
            <td>
                <?php if (!empty($enlace['url_ubicacion'])): ?>
                    <a href="<?= htmlspecialchars($enlace['url_ubicacion']) ?>" 
                       target="_blank" 
                       class="text-success">
                        <i class="fas fa-map-marker-alt me-1"></i>
                        Ver en Maps
                    </a>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($enlace['descripcion'] ?? '-') ?></td>
            <td>
                <?php if ($enlace['activo']): ?>
                    <span class="badge bg-success">
                        <i class="fas fa-check-circle me-1"></i>Activo
                    </span>
                <?php else: ?>
                    <span class="badge bg-secondary">
                        <i class="fas fa-times-circle me-1"></i>Inactivo
                    </span>
                <?php endif; ?>
            </td>
            <td>
                <small>
                    <i class="fas fa-calendar me-1"></i>
                    <?= date('d/m/Y H:i', strtotime($enlace['fecha_actualizacion'])) ?>
                </small>
            </td>
            <td>
                <a href="<?= htmlspecialchars($enlace['url_3d']) ?>" 
                   target="_blank" 
                   class="btn btn-sm btn-info btn-action">
                    <i class="fas fa-eye"></i> Ver 3D
                </a>
                <?php if (!empty($enlace['url_ubicacion'])): ?>
                    <a href="<?= htmlspecialchars($enlace['url_ubicacion']) ?>" 
                       target="_blank" 
                       class="btn btn-sm btn-success btn-action">
                        <i class="fas fa-map-marker-alt"></i> Maps
                    </a>
                <?php endif; ?>
                <a href="?eliminar=<?= $enlace['proyecto_key'] ?>" 
                   class="btn btn-sm btn-danger btn-action"
                   onclick="return confirm('¿Estás seguro de eliminar estos enlaces?')">
                    <i class="fas fa-trash"></i> Eliminar
                </a>
            </td>
        </tr>
    <?php endforeach; ?>
</tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>