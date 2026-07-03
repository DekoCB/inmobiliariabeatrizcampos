<?php
// ==========================================
// SEGURIDAD: Iniciar sesión PRIMERO
// ==========================================
session_start();

// Al inicio del archivo PHP, antes de cualquier salida
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

// Capturar errores fatales
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error interno del servidor'
        ]);
    }
});

// Configuración de los proyectos y sus bases de datos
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
    
    // Continúa con los demás proyectos...
];

// Variables de sesión y control
$cliente_logueado = null;
$proyecto_actual = null;
$mensaje = "";
$error = "";
$mostrar_dashboard = false;

// Función para conectar a una base de datos específica
function conectarBD($config) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        $conn->set_charset("utf8");
        
        if ($conn->ping()) {
            error_log("Conexión exitosa a BD: " . $config['bd']);
            return $conn;
        } else {
            error_log("Fallo en ping a BD: " . $config['bd']);
            return null;
        }
        
    } catch (Exception $e) {
        error_log("Error de conexión BD " . $config['bd'] . ": " . $e->getMessage());
        return null;
    }
}

// Función para obtener todos los lotes de un proyecto (solo información básica)
function obtenerLotesProyecto($proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    
    if (!$conn) return [];
    
    try {
        // Obtener solo información básica de los lotes
        $sql = "SELECT manzana, lote, metraje, precio_inicial, estado
                FROM lotes 
                ORDER BY manzana, CAST(lote AS UNSIGNED)";
        
        $result = $conn->query($sql);
        $lotes = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $lotes[] = $row;
            }
        }
        
        $conn->close();
        return $lotes;
        
    } catch (Exception $e) {
        error_log("Error obteniendo lotes del proyecto $proyecto_key: " . $e->getMessage());
        $conn->close();
        return [];
    }
}

// Función para contar lotes por estado en un proyecto
function contarLotesPorEstadoProyecto($proyecto_key, $proyectos) {
    $lotes = obtenerLotesProyecto($proyecto_key, $proyectos);
    
    $conteo = [
        'Libre' => 0,
        'Reservado' => 0,
        'Financiamiento' => 0,
        'Vendido' => 0
    ];
    
    foreach ($lotes as $lote) {
        if (isset($conteo[$lote['estado']])) {
            $conteo[$lote['estado']]++;
        }
    }
    
    return $conteo;
}

// Función para buscar cliente por DNI en todos los proyectos
function buscarClientePorDNI($dni, $proyectos) {
    $clientes = [];
    
    foreach ($proyectos as $key => $config) {
        $conn = conectarBD($config);
        if ($conn) {
            try {
                $stmt = $conn->prepare("
                    SELECT c.id, c.dni, c.nombres, c.apellidos, c.manzana, c.lote
                    FROM clientes c 
                    WHERE c.dni = ?
                ");
                
                if ($stmt) {
                    $stmt->bind_param("s", $dni);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                    
                    while ($cliente = $resultado->fetch_assoc()) {
                        $cliente['proyecto_key'] = $key;
                        $cliente['proyecto_nombre'] = $config['nombre'];
                        $clientes[] = $cliente;
                    }
                    $stmt->close();
                }
            } catch (Exception $e) {
                error_log("Error buscando cliente en proyecto $key: " . $e->getMessage());
            }
            $conn->close();
        }
    }
    
    return $clientes;
}

// Función para obtener información básica del lote del cliente
function obtenerLoteCliente($cliente_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    
    if (!$conn) return null;
    
    try {
        $stmt = $conn->prepare("
            SELECT c.nombres, c.apellidos, c.dni, c.manzana, c.lote, 
                   l.metraje, l.precio_inicial, l.estado
            FROM clientes c 
            LEFT JOIN lotes l ON c.manzana = l.manzana AND c.lote = l.lote 
            WHERE c.id = ?
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $cliente = $resultado->fetch_assoc();
                $stmt->close();
                $conn->close();
                return $cliente;
            }
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Error obteniendo lote del cliente: " . $e->getMessage());
    }
    
    $conn->close();
    return null;
}

// Función para gestionar planos (imágenes por proyecto)
function obtenerPlanoProyecto($proyecto_key) {
    $directorio_planos = __DIR__ . '/planos/';
    if (!is_dir($directorio_planos)) {
        mkdir($directorio_planos, 0755, true);
    }
    
    $extensiones = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    foreach ($extensiones as $ext) {
        $archivo = $directorio_planos . $proyecto_key . '.' . $ext;
        if (file_exists($archivo)) {
            return 'planos/' . $proyecto_key . '.' . $ext;
        }
    }
    
    return null;
}

// ==========================================
// FUNCIÓN PARA SUBIR/REEMPLAZAR PLANOS (SIN VERIFICACIÓN DE ADMIN)
// ==========================================
function subirPlanoProyecto($proyecto_key, $archivo_tmp, $nombre_archivo) {
    $directorio_planos = __DIR__ . '/planos/';
    
    // Crear directorio si no existe
    if (!is_dir($directorio_planos)) {
        if (!mkdir($directorio_planos, 0755, true)) {
            error_log("❌ Error: No se pudo crear el directorio planos/");
            return ['success' => false, 'mensaje' => 'No se pudo crear el directorio de planos'];
        }
        error_log("✓ Directorio planos/ creado correctamente");
    }
    
    // Verificar que el directorio sea escribible
    if (!is_writable($directorio_planos)) {
        error_log("❌ Error: El directorio planos/ no tiene permisos de escritura");
        return ['success' => false, 'mensaje' => 'El directorio no tiene permisos de escritura'];
    }
    
    $info = pathinfo($nombre_archivo);
    $extension = strtolower($info['extension']);
    
    $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($extension, $extensiones_permitidas)) {
        error_log("❌ Formato no permitido: " . $extension);
        return ['success' => false, 'mensaje' => 'Formato no permitido. Use: JPG, JPEG, PNG, GIF o WEBP'];
    }
    
    // ==========================================
    // PASO CRÍTICO: ELIMINAR ARCHIVOS ANTERIORES
    // ==========================================
    $patron = $directorio_planos . $proyecto_key . '.*';
    $archivos_encontrados = glob($patron);
    
    if ($archivos_encontrados && count($archivos_encontrados) > 0) {
        error_log("🔍 Encontrados " . count($archivos_encontrados) . " archivo(s) anterior(es) para el proyecto: " . $proyecto_key);
        
        foreach ($archivos_encontrados as $archivo_viejo) {
            if (file_exists($archivo_viejo) && is_file($archivo_viejo)) {
                if (unlink($archivo_viejo)) {
                    error_log("✓ Plano anterior ELIMINADO: " . basename($archivo_viejo));
                } else {
                    error_log("❌ No se pudo eliminar el archivo: " . basename($archivo_viejo));
                    return ['success' => false, 'mensaje' => 'No se pudo eliminar el plano anterior. Verifique permisos.'];
                }
            }
        }
    } else {
        error_log("ℹ️ No se encontraron planos anteriores para: " . $proyecto_key);
    }
    
    // ==========================================
    // SUBIR EL NUEVO ARCHIVO
    // ==========================================
    $nuevo_nombre = $proyecto_key . '.' . $extension;
    $ruta_destino = $directorio_planos . $nuevo_nombre;
    
    // Verificar que el archivo temporal existe
    if (!file_exists($archivo_tmp)) {
        error_log("❌ El archivo temporal no existe: " . $archivo_tmp);
        return ['success' => false, 'mensaje' => 'Error: archivo temporal no encontrado'];
    }
    
    if (move_uploaded_file($archivo_tmp, $ruta_destino)) {
        chmod($ruta_destino, 0644);
        error_log("✓✓✓ NUEVO PLANO SUBIDO EXITOSAMENTE: " . $nuevo_nombre);
        return [
            'success' => true, 
            'archivo' => 'planos/' . $nuevo_nombre,
            'mensaje' => 'Plano actualizado correctamente'
        ];
    } else {
        error_log("❌ Error al mover el archivo subido a: " . $ruta_destino);
        return ['success' => false, 'mensaje' => 'Error al guardar el archivo en el servidor'];
    }
}

// ==========================================
// PROCESAR SUBIDA DE PLANO (ABIERTO PARA TODOS)
// ==========================================
if (isset($_POST['subir_plano'])) {
    $proyecto_seleccionado = $_POST['proyecto_plano'] ?? '';
    
    if (empty($proyecto_seleccionado)) {
        $error = "❌ Debe seleccionar un proyecto";
    } elseif (!isset($proyectos[$proyecto_seleccionado])) {
        $error = "❌ Proyecto no válido";
    } elseif (!isset($_FILES['archivo_plano']) || $_FILES['archivo_plano']['error'] !== UPLOAD_ERR_OK) {
        $error = "❌ No se seleccionó ningún archivo o hubo un error en la carga";
        error_log("Error de carga - Código: " . ($_FILES['archivo_plano']['error'] ?? 'desconocido'));
    } else {
        error_log("📤 Iniciando subida de plano para proyecto: " . $proyecto_seleccionado);
        
        $resultado = subirPlanoProyecto(
            $proyecto_seleccionado,
            $_FILES['archivo_plano']['tmp_name'],
            $_FILES['archivo_plano']['name']
        );
        
        if ($resultado['success']) {
            $mensaje = "✓✓✓ Plano actualizado correctamente para: " . $proyectos[$proyecto_seleccionado]['nombre'];
            error_log("✓ Proceso completado exitosamente");
        } else {
            $error = "❌ " . $resultado['mensaje'];
            error_log("❌ Proceso falló: " . $resultado['mensaje']);
        }
    }
}

// Procesar login del cliente
if (isset($_POST['login_cliente'])) {
    $dni_busqueda = trim($_POST['dni_cliente']);
    
    if (empty($dni_busqueda)) {
        $error = "Por favor ingrese su DNI.";
    } else {
        $clientes = buscarClientePorDNI($dni_busqueda, $proyectos);
        
        if (empty($clientes)) {
            $error = "No se encontró ningún cliente con el DNI: " . $dni_busqueda;
        } else {
            if (count($clientes) > 1) {
                $_SESSION['clientes_multiples'] = $clientes;
                $_SESSION['dni_busqueda'] = $dni_busqueda;
            } else {
                $cliente = $clientes[0];
                $_SESSION['cliente_logueado'] = $cliente;
                $_SESSION['proyecto_actual'] = $cliente['proyecto_key'];
                $mostrar_dashboard = true;
            }
        }
    }
}

// Procesar selección de lote específico
if (isset($_POST['seleccionar_lote_cliente'])) {
    $cliente_seleccionado = intval($_POST['cliente_seleccionado']);
    
    if (isset($_SESSION['clientes_multiples'][$cliente_seleccionado])) {
        $cliente = $_SESSION['clientes_multiples'][$cliente_seleccionado];
        $_SESSION['cliente_logueado'] = $cliente;
        $_SESSION['proyecto_actual'] = $cliente['proyecto_key'];
        unset($_SESSION['clientes_multiples']);
        $mostrar_dashboard = true;
    }
}

// Logout


// Verificar si hay cliente logueado
if (isset($_SESSION['cliente_logueado'])) {
    $cliente_logueado = $_SESSION['cliente_logueado'];
    $proyecto_actual = $_SESSION['proyecto_actual'];
    $mostrar_dashboard = true;
}

// API endpoints
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['api']) {
        case 'lote_cliente':
            if (isset($_SESSION['cliente_logueado'])) {
                $lote = obtenerLoteCliente(
                    $_SESSION['cliente_logueado']['id'],
                    $_SESSION['proyecto_actual'],
                    $proyectos
                );
                echo json_encode(['success' => true, 'data' => $lote]);
            } else {
                echo json_encode(['success' => false, 'mensaje' => 'No hay cliente logueado']);
            }
            exit;
            
        case 'lotes_proyecto':
            if (isset($_SESSION['proyecto_actual'])) {
                $lotes = obtenerLotesProyecto($_SESSION['proyecto_actual'], $proyectos);
                $conteo = contarLotesPorEstadoProyecto($_SESSION['proyecto_actual'], $proyectos);
                echo json_encode([
                    'success' => true, 
                    'lotes' => $lotes,
                    'conteo' => $conteo,
                    'proyecto' => $proyectos[$_SESSION['proyecto_actual']]['nombre']
                ]);
            } else {
                echo json_encode(['success' => false, 'mensaje' => 'No hay proyecto activo']);
            }
            exit;
            
        case 'plano_proyecto':
            if (isset($_SESSION['proyecto_actual'])) {
                $plano = obtenerPlanoProyecto($_SESSION['proyecto_actual']);
                echo json_encode(['success' => true, 'plano' => $plano]);
            } else {
                echo json_encode(['success' => false, 'mensaje' => 'No hay proyecto activo']);
            }
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Lote - Inmobiliaria Beatriz Campos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
* {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Alertas */
        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Login Container */
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            max-width: 500px;
            margin: 0 auto;
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h1 {
            color: #333;
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .login-header p {
            color: #666;
            font-size: 1.1em;
        }

        /* Tabs */
        .login-tabs {
            display: flex;
            margin-bottom: 30px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 5px;
        }

        .tab-btn {
            flex: 1;
            padding: 12px 20px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .tab-btn.active {
            background: #E91E8C;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #E91E8C;
        }

        .btn {
            width: 100%;
            padding: 15px;
            background: #E91E8C;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn:hover {
            background: #0770c2;
        }

        /* File Upload */
        .file-upload {
            position: relative;
            margin-top: 10px;
        }

        .file-upload input[type=file] {
            display: none;
        }

        .file-upload-label {
            display: block;
            padding: 30px;
            border: 2px dashed #E91E8C;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            background: #f8f9ff;
            transition: all 0.3s;
        }

        .file-upload-label:hover {
            border-color: #0770c2;
            background: #e6f3ff;
        }

        /* Planos Grid en Tab Lotes */
        .planos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .plano-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
        }

        .plano-card img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .plano-card .no-image {
            width: 100%;
            height: 120px;
            background: #e9ecef;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            margin-bottom: 10px;
        }

        .plano-card p {
            font-size: 0.9em;
            color: #333;
            font-weight: 500;
        }

        .plano-card .status {
            font-size: 0.8em;
            margin-top: 5px;
        }

        .plano-card .status.success {
            color: #28a745;
        }

        .plano-card .status.pending {
            color: #6c757d;
        }

        /* Dashboard */
        .dashboard {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .dashboard-header {
            background: linear-gradient(135deg, #E91E8C, #0770c2);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .client-info h2 {
            margin-bottom: 5px;
        }

        .dashboard-content {
            padding: 30px;
        }

        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: #c82333;
            text-decoration: none;
            color: white;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .loading i {
            font-size: 2em;
            margin-bottom: 15px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Stats */
        .stats-section {
            margin-bottom: 30px;
        }

        .stats-section h3 {
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.4em;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-libre { color: #8B4789; }
        .stat-reservado { color: #fdcb6e; }
        .stat-financiamiento { color: #F5B3D9; }
        .stat-vendido { color: #fd79a8; }

        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5em;
            color: white;
        }

        .card-icon.blue { background: #E91E8C; }
        .card-icon.green { background: #8B4789; }
        .card-icon.orange { background: #fd7e14; }
        .card-icon.purple { background: #6f42c1; }

        .card-title {
            font-size: 1.1em;
            font-weight: 600;
            color: #333;
        }

        .card-value {
            font-size: 2em;
            font-weight: bold;
            color: #E91E8C;
            margin-bottom: 10px;
        }

        /* Filter Section */
        .filter-section {
            margin-bottom: 25px;
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-section h3 {
            margin-bottom: 15px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.2em;
            font-weight: 600;
        }

        .filter-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #e1e8ed;
            background: white;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 0.9em;
        }

        .filter-btn.active {
            background: #E91E8C;
            color: white;
            border-color: #E91E8C;
        }

        .filter-btn:hover {
            border-color: #E91E8C;
            transform: translateY(-1px);
        }

        /* Lotes Grid */
        .lotes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .lote-card {
            background: white;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .lote-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }

        .lote-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .lote-numero {
            font-size: 1.1em;
            font-weight: bold;
            color: #333;
        }

        .estado-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .estado-libre { background: #d4edda; color: #155724; }
        .estado-reservado { background: #fff3cd; color: #856404; }
        .estado-financiamiento { background: #d1ecf1; color: #0c5460; }
        .estado-vendido { background: #f8d7da; color: #721c24; }

        .lote-info {
            margin-bottom: 12px;
        }

        .lote-info p {
            margin-bottom: 4px;
            color: #666;
            font-size: 0.9em;
        }

        /* Plano Container */
        .plano-container {
            margin-bottom: 30px;
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .plano-container h3 {
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.4em;
        }

        .plano-imagen {
            width: 100%;
            max-width: 100%;
            height: 500px;
            object-fit: contain;
            border-radius: 15px;
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            background: #f8f9fa;
            border: 2px solid #e9ecef;
        }

        .plano-imagen:hover {
            transform: scale(1.02);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.2);
        }

        #plano-contenido {
            text-align: center;
        }

        #plano-contenido p {
            margin-top: 15px;
            color: #666;
            font-style: italic;
        }

        .no-plano {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            background: #f8f9fa;
            border-radius: 15px;
            border: 2px dashed #dee2e6;
        }

        .no-plano i {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Grid layout */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }

            .login-container {
                padding: 20px;
                margin: 10px;
            }

            .dashboard-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-buttons {
                justify-content: center;
            }

            .lotes-grid {
                grid-template-columns: 1fr;
            }

            .plano-imagen {
                height: 300px;
            }

            .planos-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .login-tabs {
                flex-direction: column;
            }

            .filter-btn {
                font-size: 0.8em;
                padding: 6px 12px;
            }

            .planos-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Estilos para el contenedor del plano */
        .plano-wrapper {
            text-align: center;
        }

        .plano-acciones {
            margin-top: 15px;
        }

        /* Botón de descarga del plano */
        .btn-descargar-plano {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
        }

        .btn-descargar-plano:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.4);
            background: linear-gradient(45deg, #218838, #1e7e34);
        }

        .btn-descargar-plano:active {
            transform: translateY(0);
        }

        .btn-descargar-plano i {
            font-size: 16px;
        }

        /* Animaciones para mensajes */
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        /* Mensajes temporales */
        .mensaje-temporal {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Responsive para móviles */
        @media (max-width: 768px) {
            .btn-descargar-plano {
                padding: 10px 20px;
                font-size: 14px;
                width: 100%;
                justify-content: center;
                margin-top: 15px;
            }
            
            .plano-imagen {
                margin-bottom: 15px;
            }
            
            .mensaje-temporal {
                right: 10px;
                left: 10px;
                top: 10px;
                text-align: center;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <?php if ($mensaje): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!$mostrar_dashboard): ?>
            <!-- FORMULARIO DE LOGIN -->
            <div class="login-container">
                <div class="login-header">
                    <h1><i class="fas fa-home"></i> Mi Lote</h1>
                    <p>Sistema de consulta de lotes</p>
                </div>

              <div class="login-tabs">
    <button class="tab-btn active" onclick="switchTab('lotes')">
        <i class="fas fa-map"></i> Lotes
    </button>
</div>

                <!-- Tab Cliente -->
<div id="cliente-tab" class="tab-content">                    <?php if (isset($_SESSION['clientes_multiples'])): ?>
                        <form method="POST">
                            <div class="form-group">
                                <label>Seleccione su lote:</label>
                                <select name="cliente_seleccionado" class="form-control" required>
                                    <option value="">-- Seleccione un lote --</option>
                                    <?php foreach ($_SESSION['clientes_multiples'] as $index => $cliente): ?>
                                        <option value="<?= $index ?>">
                                            <?= htmlspecialchars($cliente['proyecto_nombre']) ?> - 
                                            Lote <?= htmlspecialchars($cliente['manzana']) ?>-<?= htmlspecialchars($cliente['lote']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="seleccionar_lote_cliente" class="btn">
                                <i class="fas fa-sign-in-alt"></i> Acceder a mi lote
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="dni_cliente">
                                    <i class="fas fa-id-card"></i> Número de DNI
                                </label>
                                <input type="text" 
                                       id="dni_cliente" 
                                       name="dni_cliente" 
                                       class="form-control" 
                                       placeholder="Ingrese su DNI" 
                                       required
                                       maxlength="8"
                                       pattern="[0-9]{8}">
                            </div>
                            <button type="submit" name="login_cliente" class="btn">
                                <i class="fas fa-sign-in-alt"></i> Consultar mi lote
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Tab Lotes (antes Admin) - SIN LOGIN -->
                <div id="lotes-tab" class="tab-content active">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="proyecto_plano">
                                <i class="fas fa-building"></i> Seleccionar Proyecto
                            </label>
                            <select name="proyecto_plano" id="proyecto_plano" class="form-control" required>
                                <option value="">-- Seleccione un proyecto --</option>
                                <?php foreach ($proyectos as $key => $proyecto): ?>
                                    <option value="<?= htmlspecialchars($key) ?>">
                                        <?= htmlspecialchars($proyecto['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <i class="fas fa-image"></i> Imagen del Plano
                            </label>
                            <div class="file-upload">
                                <input type="file" 
                                       id="archivo_plano" 
                                       name="archivo_plano" 
                                       accept="image/*" 
                                       required>
                                <label for="archivo_plano" class="file-upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i><br>
                                    Haz clic para seleccionar una imagen<br>
                                    <small>Formatos: JPG, PNG, GIF, WEBP</small>
                                </label>
                            </div>
                        </div>

                        <button type="submit" name="subir_plano" class="btn">
                            <i class="fas fa-upload"></i> Subir/Reemplazar Plano
                        </button>
                    </form>

                    <!-- Mostrar planos existentes -->
                    <div style="margin-top: 30px;">
                        <h4 style="margin-bottom: 15px; color: #333;"><i class="fas fa-images"></i> Planos Actuales</h4>
                        <div class="planos-grid">
                            <?php foreach ($proyectos as $key => $proyecto): ?>
                                <?php $plano = obtenerPlanoProyecto($key); ?>
                                <div class="plano-card">
                                    <?php if ($plano): ?>
                                        <img src="<?= htmlspecialchars($plano) ?>?v=<?= time() ?>" 
                                             alt="Plano <?= htmlspecialchars($proyecto['nombre']) ?>">
                                        <p><?= htmlspecialchars($proyecto['nombre']) ?></p>
                                        <p class="status success"><i class="fas fa-check-circle"></i> Disponible</p>
                                    <?php else: ?>
                                        <div class="no-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                        <p><?= htmlspecialchars($proyecto['nombre']) ?></p>
                                        <p class="status pending"><i class="fas fa-clock"></i> Sin plano</p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- DASHBOARD DEL CLIENTE -->
            <div class="dashboard">
                <div class="dashboard-header">
                    <div class="client-info">
                        <h2><i class="fas fa-user"></i> <?= htmlspecialchars($cliente_logueado['nombres'] . ' ' . $cliente_logueado['apellidos']) ?></h2>
                        <p><i class="fas fa-building"></i> <?= htmlspecialchars($proyectos[$proyecto_actual]['nombre']) ?> - Lote <?= htmlspecialchars($cliente_logueado['manzana']) ?>-<?= htmlspecialchars($cliente_logueado['lote']) ?></p>
                    </div>
<a href="Asistemaclientes.php" class="logout-btn">
    <i class="fas fa-arrow-left"></i> Volver al Portal
</a>
                </div>

                <div class="dashboard-content">
                    <div id="loading" class="loading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>Cargando información...</p>
                    </div>

                    <div id="contenido-dashboard" style="display: none;">
                        <!-- Estadísticas del Proyecto -->
                        <div class="stats-section">
                            <h3><i class="fas fa-chart-pie"></i> Estadísticas del Proyecto</h3>
                            <div class="stats-grid" id="stats-container">
                                <div class="stat-card">
                                    <div class="stat-number stat-libre" id="stat-libre">-</div>
                                    <div class="stat-label">Libres</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number stat-reservado" id="stat-reservado">-</div>
                                    <div class="stat-label">Reservados</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number stat-financiamiento" id="stat-financiamiento">-</div>
                                    <div class="stat-label">Financiamiento</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number stat-vendido" id="stat-vendido">-</div>
                                    <div class="stat-label">Vendidos</div>
                                </div>
                            </div>
                        </div>

                        <!-- Información del Lote del Cliente -->
                        <div class="grid">
                            <div class="card">
                                <div class="card-header">
                                    <div class="card-icon blue">
                                        <i class="fas fa-home"></i>
                                    </div>
                                    <div class="card-title">Mi Lote</div>
                                </div>
                                <div class="card-value" id="info-lote">-</div>
                                <p id="metraje-lote">-</p>
                            </div>

                            <div class="card">
                                <div class="card-header">
                                    <div class="card-icon green">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                    <div class="card-title">Precio del Lote</div>
                                </div>
                                <div class="card-value" id="precio-lote">S/. 0</div>
                                <p id="estado-lote">-</p>
                            </div>
                        </div>

                        <!-- Filtros para los lotes -->
                        <div class="filter-section">
                            <h3><i class="fas fa-filter"></i> Todos los Lotes del Proyecto</h3>
                            <div class="filter-buttons">
                                <button class="filter-btn active" onclick="filtrarLotes('todos')">Todos</button>
                                <button class="filter-btn" onclick="filtrarLotes('Libre')">Libres</button>
                                <button class="filter-btn" onclick="filtrarLotes('Reservado')">Reservados</button>
                                <button class="filter-btn" onclick="filtrarLotes('Financiamiento')">Financiamiento</button>
                                <button class="filter-btn" onclick="filtrarLotes('Vendido')">Vendidos</button>
                            </div>
                        </div>

                        <!-- Grid de todos los lotes -->
                        <div class="lotes-grid" id="lotes-container">
                            <div class="loading">
                                <i class="fas fa-spinner fa-spin"></i>
                                <p>Cargando lotes...</p>
                            </div>
                        </div>

                        <!-- Plano del proyecto -->
                        <div class="plano-container">
                            <h3><i class="fas fa-map"></i> Plano del Proyecto</h3>
                            <div id="plano-contenido">
                                <div class="loading">
                                    <i class="fas fa-spinner fa-spin"></i>
                                    <p>Cargando plano...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let lotesData = [];
        let lotesOriginales = [];

        function switchTab(tab) {
            // Ocultar todos los tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Mostrar tab seleccionado
            document.getElementById(tab + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        // Función para cargar información básica del lote del cliente
        async function cargarLoteCliente() {
            try {
                const response = await fetch('?api=lote_cliente');
                const data = await response.json();
                
                if (data.success && data.data) {
                    const lote = data.data;
                    
                    // Actualizar información del lote
                    document.getElementById('info-lote').textContent = 
                        `${lote.manzana}-${lote.lote}`;
                    document.getElementById('metraje-lote').textContent = 
                        `${lote.metraje} m²`;
                    
                    // Actualizar precio del lote
                    const precio = parseFloat(lote.precio_inicial || 0);
                    document.getElementById('precio-lote').textContent = 
                        `S/. ${precio.toLocaleString('es-PE', {minimumFractionDigits: 2})}`;
                    document.getElementById('estado-lote').textContent = lote.estado || 'N/A';
                }
                
            } catch (error) {
                console.error('Error cargando datos del lote:', error);
            }
        }

        // Función para cargar lotes del proyecto
        async function cargarLotesProyecto() {
            try {
                const response = await fetch('?api=lotes_proyecto');
                const data = await response.json();
                
                if (data.success) {
                    lotesData = data.lotes || [];
                    lotesOriginales = [...lotesData];
                    
                    // Actualizar estadísticas
                    if (data.conteo) {
                        document.getElementById('stat-libre').textContent = data.conteo.Libre || 0;
                        document.getElementById('stat-reservado').textContent = data.conteo.Reservado || 0;
                        document.getElementById('stat-financiamiento').textContent = data.conteo.Financiamiento || 0;
                        document.getElementById('stat-vendido').textContent = data.conteo.Vendido || 0;
                    }
                    
                    // Mostrar lotes
                    mostrarLotes(lotesData);
                }
                
            } catch (error) {
                console.error('Error cargando lotes:', error);
                document.getElementById('lotes-container').innerHTML = `
                    <div class="no-plano">
                        <i class="fas fa-exclamation-triangle" style="font-size: 3em; color: #dc3545; margin-bottom: 15px;"></i>
                        <p>Error al cargar los lotes</p>
                    </div>
                `;
            }
        }

        // Función para mostrar lotes en el grid
        function mostrarLotes(lotes) {
            const container = document.getElementById('lotes-container');
            
            if (!lotes || lotes.length === 0) {
                container.innerHTML = `
                    <div class="no-plano">
                        <i class="fas fa-home" style="font-size: 3em; color: #666; margin-bottom: 15px;"></i>
                        <p>No hay lotes disponibles</p>
                    </div>
                `;
                return;
            }

            let html = '';
            
            lotes.forEach(lote => {
                const estadoClass = `estado-${lote.estado.toLowerCase()}`;
                
                html += `
                    <div class="lote-card">
                        <div class="lote-header">
                            <div class="lote-numero">Lote ${lote.manzana}-${lote.lote}</div>
                            <div class="estado-badge ${estadoClass}">${lote.estado}</div>
                        </div>
                        
                        <div class="lote-info">
                            <p><strong>Metraje:</strong> ${parseFloat(lote.metraje).toFixed(2)} m²</p>
                            <p><strong>Precio:</strong> S/. ${parseFloat(lote.precio_inicial).toLocaleString('es-PE', {minimumFractionDigits: 2})}</p>
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        // Función para filtrar lotes
        function filtrarLotes(filtro) {
            // Actualizar botones
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Filtrar datos
            let lotesFiltrados;
            if (filtro === 'todos') {
                lotesFiltrados = lotesOriginales;
            } else {
                lotesFiltrados = lotesOriginales.filter(lote => lote.estado === filtro);
            }
            
            mostrarLotes(lotesFiltrados);
        }

        async function cargarPlano() {
            try {
                const response = await fetch('?api=plano_proyecto&t=' + new Date().getTime());
                const data = await response.json();
                
                const contenedor = document.getElementById('plano-contenido');
                
                if (data.success && data.plano) {
                    contenedor.innerHTML = `
                        <div class="plano-wrapper">
                            <img src="${data.plano}?v=${new Date().getTime()}" 
                                 alt="Plano del proyecto" 
                                 class="plano-imagen"
                                 onclick="window.open('${data.plano}', '_blank')">
                            
                            <div class="plano-acciones">
                                <p><i class="fas fa-search-plus"></i> Haz clic en la imagen para ampliar</p>
                                
                                <button onclick="descargarPlano('${data.plano}')" 
                                        class="btn-descargar-plano">
                                    <i class="fas fa-download"></i>
                                    Descargar Plano
                                </button>
                            </div>
                        </div>
                    `;
                } else {
                    contenedor.innerHTML = `
                        <div class="no-plano">
                            <i class="fas fa-image" style="font-size: 3em; color: #ccc; margin-bottom: 15px;"></i>
                            <p>No hay plano disponible para este proyecto</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error cargando plano:', error);
                document.getElementById('plano-contenido').innerHTML = `
                    <div class="no-plano">
                        <i class="fas fa-exclamation-triangle" style="font-size: 3em; color: #dc3545; margin-bottom: 15px;"></i>
                        <p>Error al cargar el plano</p>
                    </div>
                `;
            }
        }

        // Función para descargar el plano
        function descargarPlano(urlPlano) {
            try {
                const link = document.createElement('a');
                link.href = urlPlano;
                const nombreArchivo = urlPlano.split('/').pop() || 'plano_proyecto';
                link.download = nombreArchivo;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                mostrarMensaje('Descarga iniciada', 'success');
            } catch (error) {
                console.error('Error al descargar plano:', error);
                mostrarMensaje('Error al descargar el plano', 'error');
            }
        }

        // Función auxiliar para mostrar mensajes
        function mostrarMensaje(mensaje, tipo = 'info') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `mensaje-temporal mensaje-${tipo}`;
            messageDiv.innerHTML = `
                <i class="fas fa-${tipo === 'success' ? 'check-circle' : tipo === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                ${mensaje}
            `;
            
            messageDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 6px;
                color: white;
                font-weight: 500;
                z-index: 9999;
                animation: slideIn 0.3s ease;
                background-color: ${tipo === 'success' ? '#28a745' : tipo === 'error' ? '#dc3545' : '#17a2b8'};
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            `;
            
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    if (messageDiv.parentNode) {
                        document.body.removeChild(messageDiv);
                    }
                }, 300);
            }, 3000);
        }

        // Función principal para cargar todo
        async function cargarTodosLosDatos() {
            try {
                await cargarLoteCliente();
                await cargarLotesProyecto();
                await cargarPlano();
                
                document.getElementById('loading').style.display = 'none';
                document.getElementById('contenido-dashboard').style.display = 'block';
                
            } catch (error) {
                console.error('Error general:', error);
                document.getElementById('loading').innerHTML = 
                    '<i class="fas fa-exclamation-triangle"></i><p>Error al cargar los datos</p>';
            }
        }

        // Manejar cambio de archivo en el formulario
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('archivo_plano');
            if (fileInput) {
                fileInput.addEventListener('change', function() {
                    const label = document.querySelector('.file-upload-label');
                    if (this.files.length > 0) {
                        label.innerHTML = `
                            <i class="fas fa-check-circle" style="color: #28a745;"></i><br>
                            Archivo seleccionado: ${this.files[0].name}<br>
                            <small>Listo para subir</small>
                        `;
                    }
                });
            }
            
            // Si estamos en el dashboard del cliente, cargar datos
            <?php if ($mostrar_dashboard): ?>
            cargarTodosLosDatos();
            
            // Actualizar datos cada 30 segundos
            setInterval(() => {
                cargarLoteCliente();
                cargarLotesProyecto();
            }, 30000);
            <?php endif; ?>
        });

        // Función para actualizar datos manualmente
        function actualizarDatos() {
            document.getElementById('loading').style.display = 'block';
            document.getElementById('contenido-dashboard').style.display = 'none';
            cargarTodosLosDatos();
        }
    </script>
</body>
</html>