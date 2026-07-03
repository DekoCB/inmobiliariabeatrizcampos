<?php
require_once 'verificar_permisos.php';
// Configuración de la base de datos
header('Alt-Svc: clear');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$host = 'localhost';
$dbname = 'u188616411_ofiinventarioo';
$username = 'u188616411_ofiinventarioo';
$password = 'Piero2007-';

// Conexión a la base de datos
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Crear tablas si no existen
$createTables = "
CREATE TABLE IF NOT EXISTS categorias_inventario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    color VARCHAR(7) DEFAULT '#4A90E2',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS inventario_oficina (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nombre_bien VARCHAR(200) NOT NULL,
    descripcion TEXT,
    codigo_inventario VARCHAR(50) UNIQUE,
    marca VARCHAR(100),
    modelo VARCHAR(100),
    numero_serie VARCHAR(100),
    estado ENUM('Excelente', 'Bueno', 'Regular', 'Malo', 'En reparación') DEFAULT 'Bueno',
    ubicacion VARCHAR(200),
    responsable VARCHAR(100),
    fecha_adquisicion DATE,
    tipo_adquisicion ENUM('Comprado', 'Alquiler') DEFAULT 'Comprado',
    valor_compra DECIMAL(10,2),
    empresa_alquiler VARCHAR(200),
    encargado_alquiler VARCHAR(100),
    celular_alquiler VARCHAR(20),
    monto_alquiler DECIMAL(10,2),
    foto_base64 LONGTEXT,
    observaciones TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias_inventario(id) ON DELETE CASCADE
);
";

try {
    $pdo->exec($createTables);
} catch(PDOException $e) {
    // Las tablas ya existen
}

// Insertar categorías predeterminadas si no existen
$categoriasPredeterminadas = [
    ['Marketing', '#FF6B6B'],
    ['Ventas', '#4ECDC4'],
    ['Administración', '#45B7D1'],
    ['Gerencia', '#96CEB4'],
    ['Sistemas', '#6C5CE7'],
    ['Recursos Humanos', '#FFA502'],
    ['Contabilidad', '#26DE81'],
    ['Logística', '#FDA7DF']
];

foreach ($categoriasPredeterminadas as $cat) {
    try {
        $stmt = $pdo->prepare("INSERT IGNORE INTO categorias_inventario (nombre, color) VALUES (?, ?)");
        $stmt->execute($cat);
    } catch(PDOException $e) {
        // Categoría ya existe
    }
}

// Procesar formularios
$mensaje = '';
$tipoMensaje = '';

// Verificar si hay mensaje en la sesión
session_start();
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipoMensaje = $_SESSION['tipo_mensaje'];
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo_mensaje']);
}

// Agregar nueva categoría
if (isset($_POST['agregar_categoria'])) {
    $nombreCat = trim($_POST['nombre_categoria']);
    $colorCat = $_POST['color_categoria'];
    
    if (!empty($nombreCat)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categorias_inventario (nombre, color) VALUES (?, ?)");
            $stmt->execute([$nombreCat, $colorCat]);
            $_SESSION['mensaje'] = "Categoría '$nombreCat' agregada exitosamente";
            $_SESSION['tipo_mensaje'] = 'success';
        } catch(PDOException $e) {
            $_SESSION['mensaje'] = "Error: La categoría ya existe o hubo un problema";
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Agregar nuevo bien al inventario
if (isset($_POST['agregar_bien'])) {
    $categoria_id = $_POST['categoria_id'];
    $nombre_bien = trim($_POST['nombre_bien']);
    $descripcion = trim($_POST['descripcion']);
    $codigo_inventario = trim($_POST['codigo_inventario']);
    $marca = trim($_POST['marca']);
    $modelo = trim($_POST['modelo']);
    $numero_serie = trim($_POST['numero_serie']);
    $estado = $_POST['estado'];
    $ubicacion = trim($_POST['ubicacion']);
    $responsable = trim($_POST['responsable']);
    $fecha_adquisicion = $_POST['fecha_adquisicion'];
    $tipo_adquisicion = $_POST['tipo_adquisicion'];
    $valor_compra = $_POST['valor_compra'];
    $empresa_alquiler = trim($_POST['empresa_alquiler']);
    $encargado_alquiler = trim($_POST['encargado_alquiler']);
    $celular_alquiler = trim($_POST['celular_alquiler']);
    $monto_alquiler = $_POST['monto_alquiler'];
    $foto_base64 = $_POST['foto_capturada'];
    $observaciones = trim($_POST['observaciones']);
    
    if (!empty($nombre_bien) && !empty($categoria_id)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO inventario_oficina 
                (categoria_id, nombre_bien, descripcion, codigo_inventario, marca, modelo, numero_serie, 
                estado, ubicacion, responsable, fecha_adquisicion, tipo_adquisicion, valor_compra, 
                empresa_alquiler, encargado_alquiler, celular_alquiler, monto_alquiler, foto_base64, observaciones) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $categoria_id, $nombre_bien, $descripcion, $codigo_inventario, $marca, $modelo, 
                $numero_serie, $estado, $ubicacion, $responsable, $fecha_adquisicion, $tipo_adquisicion,
                $valor_compra, $empresa_alquiler, $encargado_alquiler, $celular_alquiler, $monto_alquiler,
                $foto_base64, $observaciones
            ]);
            
            $_SESSION['mensaje'] = "Bien '$nombre_bien' registrado exitosamente en el inventario";
            $_SESSION['tipo_mensaje'] = 'success';
        } catch(PDOException $e) {
            $_SESSION['mensaje'] = "Error al registrar el bien: " . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
        }
    } else {
        $_SESSION['mensaje'] = "Por favor complete los campos obligatorios";
        $_SESSION['tipo_mensaje'] = 'error';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Editar bien del inventario
if (isset($_POST['editar_bien'])) {
    $id = $_POST['bien_id'];
    $categoria_id = $_POST['categoria_id'];
    $nombre_bien = trim($_POST['nombre_bien']);
    $descripcion = trim($_POST['descripcion']);
    $codigo_inventario = trim($_POST['codigo_inventario']);
    $marca = trim($_POST['marca']);
    $modelo = trim($_POST['modelo']);
    $numero_serie = trim($_POST['numero_serie']);
    $estado = $_POST['estado'];
    $ubicacion = trim($_POST['ubicacion']);
    $responsable = trim($_POST['responsable']);
    $fecha_adquisicion = $_POST['fecha_adquisicion'];
    $tipo_adquisicion = $_POST['tipo_adquisicion'];
    $valor_compra = $_POST['valor_compra'];
    $empresa_alquiler = trim($_POST['empresa_alquiler']);
    $encargado_alquiler = trim($_POST['encargado_alquiler']);
    $celular_alquiler = trim($_POST['celular_alquiler']);
    $monto_alquiler = $_POST['monto_alquiler'];
    $foto_base64 = $_POST['foto_capturada'];
    $observaciones = trim($_POST['observaciones']);
    
    if (!empty($nombre_bien) && !empty($categoria_id)) {
        try {
            // Si hay nueva foto, actualizar con foto, si no, mantener la anterior
            if (!empty($foto_base64)) {
                $stmt = $pdo->prepare("UPDATE inventario_oficina SET 
                    categoria_id=?, nombre_bien=?, descripcion=?, codigo_inventario=?, marca=?, 
                    modelo=?, numero_serie=?, estado=?, ubicacion=?, responsable=?, 
                    fecha_adquisicion=?, tipo_adquisicion=?, valor_compra=?, empresa_alquiler=?, 
                    encargado_alquiler=?, celular_alquiler=?, monto_alquiler=?, foto_base64=?, observaciones=? 
                    WHERE id=?");
                
                $stmt->execute([
                    $categoria_id, $nombre_bien, $descripcion, $codigo_inventario, $marca, $modelo, 
                    $numero_serie, $estado, $ubicacion, $responsable, $fecha_adquisicion, $tipo_adquisicion,
                    $valor_compra, $empresa_alquiler, $encargado_alquiler, $celular_alquiler, $monto_alquiler,
                    $foto_base64, $observaciones, $id
                ]);
            } else {
                $stmt = $pdo->prepare("UPDATE inventario_oficina SET 
                    categoria_id=?, nombre_bien=?, descripcion=?, codigo_inventario=?, marca=?, 
                    modelo=?, numero_serie=?, estado=?, ubicacion=?, responsable=?, 
                    fecha_adquisicion=?, tipo_adquisicion=?, valor_compra=?, empresa_alquiler=?, 
                    encargado_alquiler=?, celular_alquiler=?, monto_alquiler=?, observaciones=? 
                    WHERE id=?");
                
                $stmt->execute([
                    $categoria_id, $nombre_bien, $descripcion, $codigo_inventario, $marca, $modelo, 
                    $numero_serie, $estado, $ubicacion, $responsable, $fecha_adquisicion, $tipo_adquisicion,
                    $valor_compra, $empresa_alquiler, $encargado_alquiler, $celular_alquiler, $monto_alquiler,
                    $observaciones, $id
                ]);
            }
            
            $_SESSION['mensaje'] = "Bien '$nombre_bien' actualizado exitosamente";
            $_SESSION['tipo_mensaje'] = 'success';
        } catch(PDOException $e) {
            $_SESSION['mensaje'] = "Error al actualizar el bien: " . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Eliminar bien
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    try {
        $stmt = $pdo->prepare("DELETE FROM inventario_oficina WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['mensaje'] = "Bien eliminado exitosamente";
        $_SESSION['tipo_mensaje'] = 'success';
    } catch(PDOException $e) {
        $_SESSION['mensaje'] = "Error al eliminar el bien";
        $_SESSION['tipo_mensaje'] = 'error';
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Obtener todas las categorías con conteo de bienes
$stmt = $pdo->query("
    SELECT c.*, COUNT(i.id) as cantidad_bienes 
    FROM categorias_inventario c 
    LEFT JOIN inventario_oficina i ON c.id = i.categoria_id 
    GROUP BY c.id 
    ORDER BY c.nombre
");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener inventario con nombres de categorías
$stmt = $pdo->query("
    SELECT i.*, c.nombre as categoria_nombre, c.color as categoria_color 
    FROM inventario_oficina i 
    LEFT JOIN categorias_inventario c ON i.categoria_id = c.id 
    ORDER BY i.fecha_registro DESC
");
$inventario = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Función para obtener estadísticas
$totalBienes = count($inventario);
$totalCategorias = count($categorias);

// Calcular valor total del inventario
$valorTotal = 0;
foreach ($inventario as $item) {
    if ($item['tipo_adquisicion'] == 'Comprado') {
        $valorTotal += floatval($item['valor_compra']);
    }
}

// Iconos para las categorías
$iconosCategorias = [
    'Marketing' => 'fa-bullhorn',
    'Ventas' => 'fa-chart-line',
    'Administración' => 'fa-briefcase',
    'Gerencia' => 'fa-user-tie',
    'Sistemas' => 'fa-laptop-code',
    'Recursos Humanos' => 'fa-users',
    'Contabilidad' => 'fa-calculator',
    'Logística' => 'fa-truck'
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Inventario de Oficina</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #E8F4F8 0%, #F0F8FF 50%, #FAFEFF 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(74, 144, 226, 0.3);
            margin-bottom: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.95;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            text-align: center;
            border-left: 5px solid;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stat-card:nth-child(1) {
            border-left-color: #4A90E2;
        }

        .stat-card:nth-child(2) {
            border-left-color: #26DE81;
        }

        .stat-card:nth-child(3) {
            border-left-color: #FF6B6B;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin: 0 auto 15px;
        }

        .stat-info h3 {
            font-size: 2em;
            margin-bottom: 10px;
            color: #333;
        }

        .stat-info p {
            color: #666;
            font-size: 0.95em;
        }

        .actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #357ABD 0%, #2868A8 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 144, 226, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #26DE81 0%, #20BA68 100%);
            color: white;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #20BA68 0%, #19A559 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(38, 222, 129, 0.4);
        }

        .btn-back {
            background: linear-gradient(135deg, #95A5A6 0%, #7F8C8D 100%);
            color: white;
        }

        .btn-back:hover {
            background: linear-gradient(135deg, #7F8C8D 0%, #6C7A7B 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(149, 165, 166, 0.4);
        }

        .search-box {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .search-box input {
            width: 100%;
            padding: 12px;
            border: 2px solid #E0E0E0;
            border-radius: 8px;
            font-size: 1em;
            transition: border 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        /* Estilos para las tarjetas de categorías */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .category-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 3px solid transparent;
        }

        .category-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }

        .category-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            color: white;
            margin: 0 auto 20px;
        }

        .category-name {
            font-size: 1.5em;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }

        .category-count {
            font-size: 1.1em;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .inventory-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .inventory-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .inventory-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.15);
        }

        .card-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: #F0F0F0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .card-image i {
            font-size: 60px;
            color: #ccc;
        }

        .card-content {
            padding: 20px;
        }

        .card-category {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            color: white;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .card-title {
            font-size: 1.3em;
            color: #333;
            margin-bottom: 10px;
        }

        .card-info {
            color: #666;
            margin-bottom: 15px;
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 0.9em;
            flex: 1;
            justify-content: center;
        }

        .btn-view {
            background: #4CAF50;
            color: white;
        }

        .btn-edit {
            background: #2196F3;
            color: white;
        }

        .btn-delete {
            background: #f44336;
            color: white;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            overflow-y: auto;
            padding: 20px;
        }

        .modal-content {
            background: white;
            max-width: 900px;
            margin: 20px auto;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease;
            overflow: hidden;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            color: white;
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 1.8em;
            margin: 0;
        }

        .close {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 0.95em;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #E0E0E0;
            border-radius: 8px;
            font-size: 1em;
            transition: border 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .camera-section {
            background: #F8F9FA;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border: 2px dashed #4A90E2;
        }

        .camera-section h3 {
            margin-bottom: 15px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .photo-options {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .btn-photo-option {
            flex: 1;
            min-width: 150px;
            padding: 12px 20px;
            border: 2px solid #4A90E2;
            background: white;
            color: #4A90E2;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-photo-option:hover {
            background: #4A90E2;
            color: white;
        }

        .btn-photo-option.active {
            background: #4A90E2;
            color: white;
        }

        #fileInput,
        #editFileInput {
            display: none;
        }

        video {
            width: 100%;
            max-width: 500px;
            border-radius: 10px;
            background: #000;
            margin: 15px auto;
            display: none;
        }

        .foto-preview {
            max-width: 100%;
            max-height: 400px;
            border-radius: 10px;
            margin-top: 15px;
            display: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        .mensaje {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mensaje-success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }

        .mensaje-error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .badge-excelente {
            background: #4CAF50;
            color: white;
        }

        .badge-bueno {
            background: #2196F3;
            color: white;
        }

        .badge-regular {
            background: #FF9800;
            color: white;
        }

        .badge-malo {
            background: #f44336;
            color: white;
        }

        .badge-en {
            background: #9C27B0;
            color: white;
        }

        .badge-comprado {
            background: #4CAF50;
            color: white;
        }

        .badge-alquiler {
            background: #FF9800;
            color: white;
        }

        .inventory-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }

        .info-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #666;
            min-width: 150px;
        }

        .info-value {
            color: #333;
        }

        /* Estilos para sección de alquiler */
        .alquiler-section {
            background: #FFF3CD;
            border: 2px solid #FFC107;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
            display: none;
        }

        .alquiler-section.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .alquiler-section h4 {
            color: #FF8F00;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .section-title {
            font-size: 1.8em;
            color: #333;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.8em;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .inventory-grid {
                grid-template-columns: 1fr;
            }

            .categories-grid {
                grid-template-columns: 1fr;
            }

            .photo-options {
                flex-direction: column;
            }

            .btn-photo-option {
                width: 100%;
            }
        }

        /* Ocultar secciones */
        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1><i class="fas fa-boxes"></i> Sistema de Inventario de Oficina</h1>
                    <p>Gestión Inteligente y Profesional de Bienes y Equipos</p>
                </div>
                <a href="loginguindales.php" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 2px solid white;">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <!-- Mensajes -->
        <?php if ($mensaje): ?>
            <div class="mensaje mensaje-<?php echo $tipoMensaje; ?>">
                <i class="fas fa-<?php echo $tipoMensaje == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $totalBienes; ?></h3>
                    <p>Total de Bienes</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #26DE81 0%, #20BA68 100%);">
                    <i class="fas fa-folder"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $totalCategorias; ?></h3>
                    <p>Categorías</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #FF6B6B 0%, #EE5A6F 100%);">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <h3>S/ <?php echo number_format($valorTotal, 2); ?></h3>
                    <p>Valor Total del Inventario</p>
                </div>
            </div>
        </div>

        <!-- Acciones -->
        <div class="actions">
            <button class="btn btn-primary" onclick="abrirModal('modalAgregarBien')">
                <i class="fas fa-plus-circle"></i> Agregar Bien al Inventario
            </button>
            <button class="btn btn-secondary" onclick="abrirModal('modalAgregarCategoria')">
                <i class="fas fa-folder-plus"></i> Nueva Categoría
            </button>
            <button class="btn btn-back hidden" id="btnVolverCategorias" onclick="volverACategorias()">
                <i class="fas fa-arrow-left"></i> Volver a Categorías
            </button>
        </div>

        <!-- Vista de Categorías (por defecto visible) -->
        <div id="vistaCategorias">
            <h2 class="section-title">
                <i class="fas fa-th-large"></i> Categorías del Inventario
            </h2>
          <div class="categories-grid">
    <?php foreach ($categorias as $cat): ?>
        <div class="category-card" 
             data-categoria-id="<?php echo $cat['id']; ?>"
             data-categoria-nombre="<?php echo htmlspecialchars($cat['nombre']); ?>"
             data-categoria-color="<?php echo $cat['color']; ?>">
            <div class="category-icon" style="background: linear-gradient(135deg, <?php echo $cat['color']; ?> 0%, <?php echo $cat['color']; ?>CC 100%);">
                <i class="fas <?php echo isset($iconosCategorias[$cat['nombre']]) ? $iconosCategorias[$cat['nombre']] : 'fa-folder'; ?>"></i>
            </div>
            <div class="category-name" style="color: <?php echo $cat['color']; ?>;">
                <?php echo $cat['nombre']; ?>
            </div>
            <div class="category-count">
                <i class="fas fa-box"></i>
                <?php echo $cat['cantidad_bienes']; ?> bien<?php echo $cat['cantidad_bienes'] != 1 ? 'es' : ''; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
        </div>

        <!-- Vista de Bienes (inicialmente oculta) -->
        <div id="vistaBienes" class="hidden">
            <h2 class="section-title" id="tituloCategoria">
                <i class="fas fa-boxes"></i> Bienes de la Categoría
            </h2>
            
            <!-- Búsqueda -->
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="🔍 Buscar en el inventario..." onkeyup="filtrarInventario()">
            </div>

            <!-- Inventario -->
            <div class="inventory-grid" id="inventoryGrid">
                <?php foreach ($inventario as $item): ?>
                    <div class="inventory-card" data-categoria-id="<?php echo $item['categoria_id']; ?>" data-nombre="<?php echo strtolower($item['nombre_bien']); ?>" data-categoria="<?php echo strtolower($item['categoria_nombre']); ?>">
                        <div class="card-image">
                            <?php if ($item['foto_base64']): ?>
                                <img src="<?php echo $item['foto_base64']; ?>" alt="<?php echo $item['nombre_bien']; ?>">
                            <?php else: ?>
                                <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div class="card-content">
                            <span class="card-category" style="background-color: <?php echo $item['categoria_color']; ?>">
                                <?php echo $item['categoria_nombre']; ?>
                            </span>
                            <h3 class="card-title"><?php echo $item['nombre_bien']; ?></h3>
                            <div class="card-info">
                                <?php if ($item['codigo_inventario']): ?>
                                    <p><i class="fas fa-barcode"></i> <?php echo $item['codigo_inventario']; ?></p>
                                <?php endif; ?>
                                <p><i class="fas fa-info-circle"></i> Estado: 
                                    <span class="badge badge-<?php echo strtolower($item['estado']); ?>">
                                        <?php echo $item['estado']; ?>
                                    </span>
                                </p>
                                <p><i class="fas fa-shopping-cart"></i> Tipo: 
                                    <span class="badge badge-<?php echo strtolower($item['tipo_adquisicion']); ?>">
                                        <?php echo $item['tipo_adquisicion']; ?>
                                    </span>
                                </p>
                            </div>
                            <div class="card-actions">
                                <button class="btn btn-small btn-view" onclick="verDetalle(<?php echo $item['id']; ?>)">
                                    <i class="fas fa-eye"></i> Ver
                                </button>
                                <button class="btn btn-small btn-edit" onclick="editarBien(<?php echo $item['id']; ?>)">
                                    <i class="fas fa-edit"></i> Editar
                                </button>
                                <button class="btn btn-small btn-delete" onclick="confirmarEliminar(<?php echo $item['id']; ?>, '<?php echo addslashes($item['nombre_bien']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Modal Agregar Bien -->
    <div id="modalAgregarBien" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Agregar Bien al Inventario</h2>
                <button class="close" onclick="cerrarModal('modalAgregarBien')">&times;</button>
            </div>
            <div class="modal-body">
            <form method="POST" id="formAgregarBien">
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Categoría *</label>
                    <select name="categoria_id" id="categoria_select" required onchange="mostrarOpcionesFoto()">
                        <option value="">Seleccione una categoría</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['nombre']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sección de Foto (se muestra al seleccionar categoría) -->
                <div id="cameraSection" class="camera-section" style="display: none;">
                    <h3><i class="fas fa-camera"></i> Agregar Foto del Bien</h3>
                    
                    <!-- Opciones: Cámara o Archivo -->
                    <div class="photo-options">
                        <button type="button" class="btn-photo-option" onclick="seleccionarOpcionFoto('camara')">
                            <i class="fas fa-camera"></i> Usar Cámara
                        </button>
                        <button type="button" class="btn-photo-option" onclick="seleccionarOpcionFoto('archivo')">
                            <i class="fas fa-upload"></i> Cargar Archivo
                        </button>
                    </div>
                    
                    <input type="file" id="fileInput" accept="image/*" onchange="cargarImagenDesdeArchivo(this)">
                    
                    <div id="cameraControls" style="display: none;">
                        <button type="button" class="btn btn-primary" id="btnIniciarCamara" onclick="iniciarCamara()">
                            <i class="fas fa-camera"></i> Iniciar Cámara
                        </button>
                        <button type="button" class="btn btn-secondary" id="btnCapturar" onclick="capturarFoto()" style="display: none;">
                            <i class="fas fa-camera"></i> Capturar Foto
                        </button>
                        <button type="button" class="btn btn-secondary" id="btnNuevaFoto" onclick="tomarNuevaFoto()" style="display: none;">
                            <i class="fas fa-redo"></i> Tomar Nueva Foto
                        </button>
                    </div>
                    
                    <video id="video" autoplay></video>
                    <img id="fotoPreview" class="foto-preview" alt="Vista previa">
                    <input type="hidden" name="foto_capturada" id="fotoCapturada">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nombre del Bien *</label>
                    <input type="text" name="nombre_bien" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Código de Inventario</label>
                        <input type="text" name="codigo_inventario">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-info-circle"></i> Estado</label>
                        <select name="estado">
                            <option value="Excelente">Excelente</option>
                            <option value="Bueno" selected>Bueno</option>
                            <option value="Regular">Regular</option>
                            <option value="Malo">Malo</option>
                            <option value="En reparación">En reparación</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-trademark"></i> Marca</label>
                        <input type="text" name="marca">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-cog"></i> Modelo</label>
                        <input type="text" name="modelo">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-hashtag"></i> Número de Serie</label>
                        <input type="text" name="numero_serie">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Ubicación</label>
                        <input type="text" name="ubicacion">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Responsable</label>
                        <input type="text" name="responsable">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Fecha de Adquisición</label>
                        <input type="date" name="fecha_adquisicion">
                    </div>
                </div>

                <!-- Tipo de Adquisición -->
                <div class="form-group">
                    <label><i class="fas fa-shopping-cart"></i> Tipo de Adquisición *</label>
                    <select name="tipo_adquisicion" id="tipo_adquisicion" required onchange="toggleAlquilerSection()">
                        <option value="Comprado">Comprado</option>
                        <option value="Alquiler">Alquiler</option>
                    </select>
                </div>

                <!-- Sección para Comprado -->
                <div id="compradoSection" class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Valor de Compra (S/)</label>
                    <input type="number" step="0.01" name="valor_compra" id="valor_compra">
                </div>

                <!-- Sección para Alquiler (se muestra solo si selecciona Alquiler) -->
                <div id="alquilerSection" class="alquiler-section">
                    <h4><i class="fas fa-handshake"></i> Información de Alquiler</h4>
                    
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Nombre de la Empresa</label>
                        <input type="text" name="empresa_alquiler" id="empresa_alquiler">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user-tie"></i> Encargado</label>
                            <input type="text" name="encargado_alquiler" id="encargado_alquiler">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Celular</label>
                            <input type="tel" name="celular_alquiler" id="celular_alquiler">
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-money-bill-wave"></i> Monto de Alquiler Mensual (S/)</label>
                        <input type="number" step="0.01" name="monto_alquiler" id="monto_alquiler">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Descripción</label>
                    <textarea name="descripcion" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Observaciones</label>
                    <textarea name="observaciones" rows="2"></textarea>
                </div>

                <button type="submit" name="agregar_bien" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Guardar Bien en el Inventario
                </button>
            </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Bien -->
    <div id="modalEditarBien" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Editar Bien del Inventario</h2>
                <button class="close" onclick="cerrarModal('modalEditarBien')">&times;</button>
            </div>
            <div class="modal-body">
            <form method="POST" id="formEditarBien">
                <input type="hidden" name="bien_id" id="edit_bien_id">
                
                <div class="form-group">
                    <label><i class="fas fa-folder"></i> Categoría *</label>
                    <select name="categoria_id" id="edit_categoria_select" required>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo $cat['nombre']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Sección de Foto para Editar -->
                <div id="editCameraSection" class="camera-section">
                    <h3><i class="fas fa-camera"></i> Actualizar Foto del Bien</h3>
                    
                    <!-- Opciones: Cámara o Archivo -->
                    <div class="photo-options">
                        <button type="button" class="btn-photo-option" onclick="seleccionarOpcionFotoEdit('camara')">
                            <i class="fas fa-camera"></i> Usar Cámara
                        </button>
                        <button type="button" class="btn-photo-option" onclick="seleccionarOpcionFotoEdit('archivo')">
                            <i class="fas fa-upload"></i> Cargar Archivo
                        </button>
                    </div>
                    
                    <input type="file" id="editFileInput" accept="image/*" onchange="cargarImagenDesdeArchivoEdit(this)">
                    
                    <div id="editCameraControls" style="display: none;">
                        <button type="button" class="btn btn-primary" id="editBtnIniciarCamara" onclick="iniciarCamaraEdit()">
                            <i class="fas fa-camera"></i> Iniciar Cámara
                        </button>
                        <button type="button" class="btn btn-secondary" id="editBtnCapturar" onclick="capturarFotoEdit()" style="display: none;">
                            <i class="fas fa-camera"></i> Capturar Foto
                        </button>
                        <button type="button" class="btn btn-secondary" id="editBtnNuevaFoto" onclick="tomarNuevaFotoEdit()" style="display: none;">
                            <i class="fas fa-redo"></i> Tomar Nueva Foto
                        </button>
                    </div>
                    
                    <video id="editVideo" autoplay></video>
                    <img id="editFotoPreview" class="foto-preview" alt="Vista previa">
                    <input type="hidden" name="foto_capturada" id="editFotoCapturada">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nombre del Bien *</label>
                    <input type="text" name="nombre_bien" id="edit_nombre_bien" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-barcode"></i> Código de Inventario</label>
                        <input type="text" name="codigo_inventario" id="edit_codigo_inventario">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-info-circle"></i> Estado</label>
                        <select name="estado" id="edit_estado">
                            <option value="Excelente">Excelente</option>
                            <option value="Bueno">Bueno</option>
                            <option value="Regular">Regular</option>
                            <option value="Malo">Malo</option>
                            <option value="En reparación">En reparación</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-trademark"></i> Marca</label>
                        <input type="text" name="marca" id="edit_marca">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-cog"></i> Modelo</label>
                        <input type="text" name="modelo" id="edit_modelo">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-hashtag"></i> Número de Serie</label>
                        <input type="text" name="numero_serie" id="edit_numero_serie">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Ubicación</label>
                        <input type="text" name="ubicacion" id="edit_ubicacion">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Responsable</label>
                        <input type="text" name="responsable" id="edit_responsable">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Fecha de Adquisición</label>
                        <input type="date" name="fecha_adquisicion" id="edit_fecha_adquisicion">
                    </div>
                </div>

                <!-- Tipo de Adquisición para Editar -->
                <div class="form-group">
                    <label><i class="fas fa-shopping-cart"></i> Tipo de Adquisición *</label>
                    <select name="tipo_adquisicion" id="edit_tipo_adquisicion" required onchange="toggleAlquilerSectionEdit()">
                        <option value="Comprado">Comprado</option>
                        <option value="Alquiler">Alquiler</option>
                    </select>
                </div>

                <!-- Sección para Comprado -->
                <div id="editCompradoSection" class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Valor de Compra (S/)</label>
                    <input type="number" step="0.01" name="valor_compra" id="edit_valor_compra">
                </div>

                <!-- Sección para Alquiler -->
                <div id="editAlquilerSection" class="alquiler-section">
                    <h4><i class="fas fa-handshake"></i> Información de Alquiler</h4>
                    
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Nombre de la Empresa</label>
                        <input type="text" name="empresa_alquiler" id="edit_empresa_alquiler">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user-tie"></i> Encargado</label>
                            <input type="text" name="encargado_alquiler" id="edit_encargado_alquiler">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-phone"></i> Celular</label>
                            <input type="tel" name="celular_alquiler" id="edit_celular_alquiler">
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-money-bill-wave"></i> Monto de Alquiler Mensual (S/)</label>
                        <input type="number" step="0.01" name="monto_alquiler" id="edit_monto_alquiler">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Descripción</label>
                    <textarea name="descripcion" id="edit_descripcion" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Observaciones</label>
                    <textarea name="observaciones" id="edit_observaciones" rows="2"></textarea>
                </div>

                <button type="submit" name="editar_bien" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Actualizar Bien
                </button>
            </form>
            </div>
        </div>
    </div>

    <!-- Modal Agregar Categoría -->
    <div id="modalAgregarCategoria" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2><i class="fas fa-folder-plus"></i> Agregar Nueva Categoría</h2>
                <button class="close" onclick="cerrarModal('modalAgregarCategoria')">&times;</button>
            </div>
            <div class="modal-body">
            <form method="POST">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nombre de la Categoría *</label>
                    <input type="text" name="nombre_categoria" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-palette"></i> Color</label>
                    <input type="color" name="color_categoria" value="#4A90E2">
                </div>

                <button type="submit" name="agregar_categoria" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Guardar Categoría
                </button>
            </form>
            </div>
        </div>
    </div>

    <!-- Modal Detalle -->
    <div id="modalDetalle" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-info-circle"></i> Detalle del Bien</h2>
                <button class="close" onclick="cerrarModal('modalDetalle')">&times;</button>
            </div>
            <div class="modal-body">
                <div id="detalleContenido"></div>
            </div>
        </div>
    </div>

    <script>
        // Variable para almacenar la categoría actual seleccionada
        var categoriaActualId = null;
        var categoriaActualNombre = '';
        document.addEventListener('DOMContentLoaded', function() {
        // Agregar evento click a todas las tarjetas de categoría
        document.querySelectorAll('.category-card').forEach(function(card) {
            card.addEventListener('click', function() {
                var categoriaId = this.getAttribute('data-categoria-id');
                var categoriaNombre = this.getAttribute('data-categoria-nombre');
                var categoriaColor = this.getAttribute('data-categoria-color');
                mostrarBienesCategoria(categoriaId, categoriaNombre, categoriaColor);
            });
        });
    });

        // Función para mostrar bienes de una categoría específica
        function mostrarBienesCategoria(categoriaId, categoriaNombre, categoriaColor) {
            categoriaActualId = categoriaId;
            categoriaActualNombre = categoriaNombre;
            
            // Ocultar vista de categorías
            document.getElementById('vistaCategorias').classList.add('hidden');
            
            // Mostrar vista de bienes
            document.getElementById('vistaBienes').classList.remove('hidden');
            
            // Mostrar botón volver
            document.getElementById('btnVolverCategorias').classList.remove('hidden');
            
            // Actualizar título
            document.getElementById('tituloCategoria').innerHTML = '<i class="fas fa-boxes"></i> <span style="color: ' + categoriaColor + ';">' + categoriaNombre + '</span>';
            
            // Filtrar y mostrar solo los bienes de esta categoría
            var cards = document.querySelectorAll('.inventory-card');
            cards.forEach(function(card) {
                var cardCategoriaId = card.getAttribute('data-categoria-id');
                if (cardCategoriaId == categoriaId) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Función para volver a la vista de categorías
        function volverACategorias() {
            categoriaActualId = null;
            categoriaActualNombre = '';
            
            // Mostrar vista de categorías
            document.getElementById('vistaCategorias').classList.remove('hidden');
            
            // Ocultar vista de bienes
            document.getElementById('vistaBienes').classList.add('hidden');
            
            // Ocultar botón volver
            document.getElementById('btnVolverCategorias').classList.add('hidden');
            
            // Limpiar búsqueda
            document.getElementById('searchInput').value = '';
        }

        // Variables globales para cámara (Agregar)
        let stream = null;
        const video = document.getElementById('video');
        const fotoPreview = document.getElementById('fotoPreview');
        const fotoCapturada = document.getElementById('fotoCapturada');
        const btnIniciarCamara = document.getElementById('btnIniciarCamara');
        const btnCapturar = document.getElementById('btnCapturar');
        const btnNuevaFoto = document.getElementById('btnNuevaFoto');

        // Variables globales para cámara (Editar)
        let editStream = null;
        const editVideo = document.getElementById('editVideo');
        const editFotoPreview = document.getElementById('editFotoPreview');
        const editFotoCapturada = document.getElementById('editFotoCapturada');
        const editBtnIniciarCamara = document.getElementById('editBtnIniciarCamara');
        const editBtnCapturar = document.getElementById('editBtnCapturar');
        const editBtnNuevaFoto = document.getElementById('editBtnNuevaFoto');

        // Mostrar/Ocultar sección de alquiler (Agregar)
        function toggleAlquilerSection() {
            const tipoAdquisicion = document.getElementById('tipo_adquisicion').value;
            const alquilerSection = document.getElementById('alquilerSection');
            const compradoSection = document.getElementById('compradoSection');
            
            if (tipoAdquisicion === 'Alquiler') {
                alquilerSection.classList.add('active');
                compradoSection.style.display = 'none';
            } else {
                alquilerSection.classList.remove('active');
                compradoSection.style.display = 'block';
            }
        }

        // Mostrar/Ocultar sección de alquiler (Editar)
        function toggleAlquilerSectionEdit() {
            const tipoAdquisicion = document.getElementById('edit_tipo_adquisicion').value;
            const alquilerSection = document.getElementById('editAlquilerSection');
            const compradoSection = document.getElementById('editCompradoSection');
            
            if (tipoAdquisicion === 'Alquiler') {
                alquilerSection.classList.add('active');
                compradoSection.style.display = 'none';
            } else {
                alquilerSection.classList.remove('active');
                compradoSection.style.display = 'block';
            }
        }

        // Mostrar opciones de foto al seleccionar categoría
        function mostrarOpcionesFoto() {
            const categoriaSelect = document.getElementById('categoria_select');
            const cameraSection = document.getElementById('cameraSection');
            
            if (categoriaSelect.value) {
                cameraSection.style.display = 'block';
            } else {
                cameraSection.style.display = 'none';
                detenerCamara();
            }
        }

        // Seleccionar opción de foto (Agregar)
        function seleccionarOpcionFoto(opcion) {
            const cameraControls = document.getElementById('cameraControls');
            const fileInput = document.getElementById('fileInput');
            const buttons = document.querySelectorAll('#modalAgregarBien .btn-photo-option');
            
            detenerCamara();
            video.style.display = 'none';
            fotoPreview.style.display = 'none';
            btnIniciarCamara.style.display = 'none';
            btnCapturar.style.display = 'none';
            btnNuevaFoto.style.display = 'none';
            
            buttons.forEach(btn => btn.classList.remove('active'));
            
            if (opcion === 'camara') {
                cameraControls.style.display = 'block';
                btnIniciarCamara.style.display = 'inline-flex';
                buttons[0].classList.add('active');
            } else if (opcion === 'archivo') {
                cameraControls.style.display = 'none';
                fileInput.click();
                buttons[1].classList.add('active');
            }
        }

        // Seleccionar opción de foto (Editar)
        function seleccionarOpcionFotoEdit(opcion) {
            const cameraControls = document.getElementById('editCameraControls');
            const fileInput = document.getElementById('editFileInput');
            const buttons = document.querySelectorAll('#modalEditarBien .btn-photo-option');
            
            detenerCamaraEdit();
            editVideo.style.display = 'none';
            editFotoPreview.style.display = 'none';
            editBtnIniciarCamara.style.display = 'none';
            editBtnCapturar.style.display = 'none';
            editBtnNuevaFoto.style.display = 'none';
            
            buttons.forEach(btn => btn.classList.remove('active'));
            
            if (opcion === 'camara') {
                cameraControls.style.display = 'block';
                editBtnIniciarCamara.style.display = 'inline-flex';
                buttons[0].classList.add('active');
            } else if (opcion === 'archivo') {
                cameraControls.style.display = 'none';
                fileInput.click();
                buttons[1].classList.add('active');
            }
        }

        // Cargar imagen desde archivo (Agregar)
        function cargarImagenDesdeArchivo(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    fotoPreview.src = e.target.result;
                    fotoPreview.style.display = 'block';
                    fotoCapturada.value = e.target.result;
                    video.style.display = 'none';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Cargar imagen desde archivo (Editar)
        function cargarImagenDesdeArchivoEdit(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    editFotoPreview.src = e.target.result;
                    editFotoPreview.style.display = 'block';
                    editFotoCapturada.value = e.target.result;
                    editVideo.style.display = 'none';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Iniciar cámara (Agregar)
        async function iniciarCamara() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { facingMode: 'environment' }, 
                    audio: false 
                });
                video.srcObject = stream;
                video.style.display = 'block';
                fotoPreview.style.display = 'none';
                btnIniciarCamara.style.display = 'none';
                btnCapturar.style.display = 'inline-flex';
                btnNuevaFoto.style.display = 'none';
            } catch (error) {
                alert('Error al acceder a la cámara: ' + error.message);
            }
        }

        // Capturar foto (Agregar)
        function capturarFoto() {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            
            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
            fotoPreview.src = dataUrl;
            fotoCapturada.value = dataUrl;
            
            video.style.display = 'none';
            fotoPreview.style.display = 'block';
            btnCapturar.style.display = 'none';
            btnNuevaFoto.style.display = 'inline-flex';
            
            detenerCamara();
        }

        // Tomar nueva foto (Agregar)
        function tomarNuevaFoto() {
            fotoPreview.style.display = 'none';
            fotoCapturada.value = '';
            btnNuevaFoto.style.display = 'none';
            iniciarCamara();
        }

        // Detener cámara (Agregar)
        function detenerCamara() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }
        }

        // Iniciar cámara (Editar)
        async function iniciarCamaraEdit() {
            try {
                editStream = await navigator.mediaDevices.getUserMedia({ 
                    video: { facingMode: 'environment' }, 
                    audio: false 
                });
                editVideo.srcObject = editStream;
                editVideo.style.display = 'block';
                editFotoPreview.style.display = 'none';
                editBtnIniciarCamara.style.display = 'none';
                editBtnCapturar.style.display = 'inline-flex';
                editBtnNuevaFoto.style.display = 'none';
            } catch (error) {
                alert('Error al acceder a la cámara: ' + error.message);
            }
        }

        // Capturar foto (Editar)
        function capturarFotoEdit() {
            const canvas = document.createElement('canvas');
            canvas.width = editVideo.videoWidth;
            canvas.height = editVideo.videoHeight;
            canvas.getContext('2d').drawImage(editVideo, 0, 0);
            
            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
            editFotoPreview.src = dataUrl;
            editFotoCapturada.value = dataUrl;
            
            editVideo.style.display = 'none';
            editFotoPreview.style.display = 'block';
            editBtnCapturar.style.display = 'none';
            editBtnNuevaFoto.style.display = 'inline-flex';
            
            detenerCamaraEdit();
        }

        // Tomar nueva foto (Editar)
        function tomarNuevaFotoEdit() {
            editFotoPreview.style.display = 'none';
            editFotoCapturada.value = '';
            editBtnNuevaFoto.style.display = 'none';
            iniciarCamaraEdit();
        }

        // Detener cámara (Editar)
        function detenerCamaraEdit() {
            if (editStream) {
                editStream.getTracks().forEach(track => track.stop());
                editStream = null;
            }
        }

        // Filtrar inventario (solo filtra dentro de la categoría actual)
        function filtrarInventario() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.inventory-card');
            
            cards.forEach(card => {
                const cardCategoriaId = card.getAttribute('data-categoria-id');
                
                // Solo procesar si la tarjeta pertenece a la categoría actual
                if (categoriaActualId && cardCategoriaId != categoriaActualId) {
                    return;
                }
                
                const nombre = card.getAttribute('data-nombre');
                const categoria = card.getAttribute('data-categoria');
                
                if (nombre.includes(searchTerm) || categoria.includes(searchTerm)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Confirmar eliminación
        function confirmarEliminar(id, nombre) {
            if (confirm(`¿Está seguro de eliminar "${nombre}" del inventario?`)) {
                window.location.href = '?eliminar=' + id;
            }
        }

        // Abrir modal
        function abrirModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        // Cerrar modal
        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            
            if (modalId === 'modalAgregarBien') {
                detenerCamara();
                document.getElementById('formAgregarBien').reset();
                document.getElementById('cameraSection').style.display = 'none';
                document.getElementById('alquilerSection').classList.remove('active');
                video.style.display = 'none';
                fotoPreview.style.display = 'none';
                btnIniciarCamara.style.display = 'inline-flex';
                btnCapturar.style.display = 'none';
                btnNuevaFoto.style.display = 'none';
            }
            
            if (modalId === 'modalEditarBien') {
                detenerCamaraEdit();
                document.getElementById('formEditarBien').reset();
                document.getElementById('editCameraSection').style.display = 'none';
                document.getElementById('editAlquilerSection').classList.remove('active');
                editVideo.style.display = 'none';
                editFotoPreview.style.display = 'none';
                editBtnIniciarCamara.style.display = 'inline-flex';
                editBtnCapturar.style.display = 'none';
                editBtnNuevaFoto.style.display = 'none';
            }
        }

        // Cerrar modal al hacer clic fuera
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                cerrarModal(e.target.id);
            }
        });

        // Función para editar bien
        function editarBien(id) {
            const inventario = <?php echo json_encode($inventario); ?>;
            const item = inventario.find(i => i.id == id);
            
            if (!item) return;
            
            // Llenar el formulario con los datos actuales
            document.getElementById('edit_bien_id').value = item.id;
            document.getElementById('edit_categoria_select').value = item.categoria_id;
            document.getElementById('edit_nombre_bien').value = item.nombre_bien || '';
            document.getElementById('edit_codigo_inventario').value = item.codigo_inventario || '';
            document.getElementById('edit_marca').value = item.marca || '';
            document.getElementById('edit_modelo').value = item.modelo || '';
            document.getElementById('edit_numero_serie').value = item.numero_serie || '';
            document.getElementById('edit_estado').value = item.estado || 'Bueno';
            document.getElementById('edit_ubicacion').value = item.ubicacion || '';
            document.getElementById('edit_responsable').value = item.responsable || '';
            document.getElementById('edit_fecha_adquisicion').value = item.fecha_adquisicion || '';
            document.getElementById('edit_tipo_adquisicion').value = item.tipo_adquisicion || 'Comprado';
            document.getElementById('edit_valor_compra').value = item.valor_compra || '';
            document.getElementById('edit_empresa_alquiler').value = item.empresa_alquiler || '';
            document.getElementById('edit_encargado_alquiler').value = item.encargado_alquiler || '';
            document.getElementById('edit_celular_alquiler').value = item.celular_alquiler || '';
            document.getElementById('edit_monto_alquiler').value = item.monto_alquiler || '';
            document.getElementById('edit_descripcion').value = item.descripcion || '';
            document.getElementById('edit_observaciones').value = item.observaciones || '';
            
            // Mostrar foto actual si existe
            if (item.foto_base64) {
                editFotoPreview.src = item.foto_base64;
                editFotoPreview.style.display = 'block';
            }
            
            // Mostrar/ocultar sección de alquiler según el tipo
            toggleAlquilerSectionEdit();
            
            // Mostrar sección de cámara
            document.getElementById('editCameraSection').style.display = 'block';
            
            // Abrir modal
            abrirModal('modalEditarBien');
        }

        // Ver detalle del bien
        function verDetalle(id) {
            const inventario = <?php echo json_encode($inventario); ?>;
            const item = inventario.find(i => i.id == id);
            
            if (!item) return;
            
            let html = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div>
                        ${item.foto_base64 ? 
                            `<img src="${item.foto_base64}" style="width: 100%; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">` :
                            `<div style="width: 100%; height: 300px; background: #F0F0F0; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-image" style="font-size: 80px; color: #CCC;"></i>
                            </div>`
                        }
                    </div>
                    <div>
                        <h2 style="color: ${item.categoria_color}; margin-bottom: 20px;">
                            ${item.nombre_bien}
                        </h2>
                        
                        <div class="inventory-info">
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-folder"></i> Categoría:</span>
                                <span class="info-value">${item.categoria_nombre}</span>
                            </div>
                            ${item.codigo_inventario ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-barcode"></i> Código:</span>
                                <span class="info-value">${item.codigo_inventario}</span>
                            </div>` : ''}
                            ${item.marca ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-tag"></i> Marca:</span>
                                <span class="info-value">${item.marca}</span>
                            </div>` : ''}
                            ${item.modelo ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-cog"></i> Modelo:</span>
                                <span class="info-value">${item.modelo}</span>
                            </div>` : ''}
                            ${item.numero_serie ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-hashtag"></i> Serie:</span>
                                <span class="info-value">${item.numero_serie}</span>
                            </div>` : ''}
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-info-circle"></i> Estado:</span>
                                <span class="info-value">
                                    <span class="badge badge-${item.estado.toLowerCase()}">${item.estado}</span>
                                </span>
                            </div>
                            ${item.ubicacion ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-map-marker-alt"></i> Ubicación:</span>
                                <span class="info-value">${item.ubicacion}</span>
                            </div>` : ''}
                            ${item.responsable ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-user"></i> Responsable:</span>
                                <span class="info-value">${item.responsable}</span>
                            </div>` : ''}
                            ${item.fecha_adquisicion ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-calendar"></i> Fecha Adquisición:</span>
                                <span class="info-value">${item.fecha_adquisicion}</span>
                            </div>` : ''}
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-shopping-cart"></i> Tipo:</span>
                                <span class="info-value">
                                    <span class="badge badge-${item.tipo_adquisicion.toLowerCase()}">${item.tipo_adquisicion}</span>
                                </span>
                            </div>
                            ${item.tipo_adquisicion === 'Comprado' && item.valor_compra ? `
                            <div class="info-row">
                                <span class="info-label"><i class="fas fa-dollar-sign"></i> Valor:</span>
                                <span class="info-value">S/ ${parseFloat(item.valor_compra).toFixed(2)}</span>
                            </div>` : ''}
                        </div>
                        
                        ${item.tipo_adquisicion === 'Alquiler' ? `
                        <div style="margin-top: 20px; padding: 15px; background: #FFF3CD; border-radius: 8px; border: 2px solid #FFC107;">
                            <h4 style="color: #FF8F00; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-handshake"></i> Información de Alquiler
                            </h4>
                            <div class="inventory-info">
                                ${item.empresa_alquiler ? `
                                <div class="info-row" style="border-color: #FFE082;">
                                    <span class="info-label"><i class="fas fa-building"></i> Empresa:</span>
                                    <span class="info-value">${item.empresa_alquiler}</span>
                                </div>` : ''}
                                ${item.encargado_alquiler ? `
                                <div class="info-row" style="border-color: #FFE082;">
                                    <span class="info-label"><i class="fas fa-user-tie"></i> Encargado:</span>
                                    <span class="info-value">${item.encargado_alquiler}</span>
                                </div>` : ''}
                                ${item.celular_alquiler ? `
                                <div class="info-row" style="border-color: #FFE082;">
                                    <span class="info-label"><i class="fas fa-phone"></i> Celular:</span>
                                    <span class="info-value">${item.celular_alquiler}</span>
                                </div>` : ''}
                                ${item.monto_alquiler ? `
                                <div class="info-row" style="border-color: #FFE082;">
                                    <span class="info-label"><i class="fas fa-money-bill-wave"></i> Monto Mensual:</span>
                                    <span class="info-value">S/ ${parseFloat(item.monto_alquiler).toFixed(2)}</span>
                                </div>` : ''}
                            </div>
                        </div>` : ''}
                        
                        ${item.descripcion ? `
                        <div style="margin-top: 20px; padding: 15px; background: #F8F9FA; border-radius: 8px;">
                            <strong><i class="fas fa-align-left"></i> Descripción:</strong>
                            <p style="margin-top: 10px;">${item.descripcion}</p>
                        </div>` : ''}
                        
                        ${item.observaciones ? `
                        <div style="margin-top: 15px; padding: 15px; background: #E3F2FD; border-radius: <div class="category-card" onclick="mostrarBienesCategoria(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['nombre']); ?>', '<?php echo $cat['color']; ?>')">
8px;">
                            <strong><i class="fas fa-sticky-note"></i> Observaciones:</strong>
                            <p style="margin-top: 10px;">${item.observaciones}</p>
                        </div>` : ''}
                        
                        <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid #E0E0E0; font-size: 0.9em; color: #666;">
                            <i class="fas fa-clock"></i> Registrado: ${item.fecha_registro}
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('detalleContenido').innerHTML = html;
            abrirModal('modalDetalle');
        }

        // Auto-cerrar mensajes después de 5 segundos
        setTimeout(() => {
            const mensajes = document.querySelectorAll('.mensaje');
            mensajes.forEach(m => {
                m.style.transition = 'opacity 0.5s';
                m.style.opacity = '0';
                setTimeout(() => m.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>