<?php
require_once 'verificar_permisos.php';
// ============================================
// CONFIGURACIÓN Y PROCESAMIENTO BACKEND
// ============================================

$host = 'localhost';
$dbname = 'u188616411_ofiinventarioo';
$username = 'u188616411_ofiinventarioo';
$password = 'Piero2007-';

// Conexión a la base de datos
try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Procesar acciones AJAX
if (isset($_GET['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    switch($_GET['action']) {
        case 'listar':
            $where = "WHERE 1=1";
            $params = [];
            
            // Filtro por estado
            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $where .= " AND p.estado = :estado";
                $params[':estado'] = $_GET['estado'];
            }
             if (isset($_GET['buscar']) && $_GET['buscar'] !== '') {
                $where .= " AND p.nombre_proyecto LIKE :buscar";
                $params[':buscar'] = '%' . $_GET['buscar'] . '%';
            }
            // Filtro por fecha
            if (isset($_GET['filtro_fecha']) && $_GET['filtro_fecha'] !== '') {
                $hoy = date('Y-m-d');
                switch($_GET['filtro_fecha']) {
                    case 'dia':
                        $where .= " AND DATE(p.fecha_registro) = :fecha";
                        $params[':fecha'] = $hoy;
                        break;
                    case 'semana':
                        $where .= " AND YEARWEEK(p.fecha_registro, 1) = YEARWEEK(:fecha, 1)";
                        $params[':fecha'] = $hoy;
                        break;
                    case 'mes':
                        $where .= " AND YEAR(p.fecha_registro) = YEAR(:fecha) AND MONTH(p.fecha_registro) = MONTH(:fecha)";
                        $params[':fecha'] = $hoy;
                        break;
                    case 'año':
                        $where .= " AND YEAR(p.fecha_registro) = YEAR(:fecha)";
                        $params[':fecha'] = $hoy;
                        break;
                }
            }
            
            $query = "SELECT p.*, 
                      (SELECT COUNT(*) FROM documentos_proyectos WHERE proyecto_id = p.id) as total_documentos
                      FROM proyectos_anteriores p 
                      $where
                      ORDER BY p.fecha_registro DESC";
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
            
        case 'obtener':
            $query = "SELECT * FROM proyectos_anteriores WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $_GET['id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetch(PDO::FETCH_ASSOC)]);
            exit;
            
        case 'crear':
            $data = json_decode(file_get_contents("php://input"), true);
            $query = "INSERT INTO proyectos_anteriores 
                      (nombre_proyecto, direccion, departamento, provincia, distrito, anexo, paraje,
                       metraje_terreno, metraje_construccion, descripcion, costo_compra, monto_pagado,
                       ruc, responsable_firma, dni, link_google_earth, estado) 
                      VALUES (:nombre, :direccion, :departamento, :provincia, :distrito, :anexo, :paraje,
                              :metraje_terreno, :metraje_construccion, :descripcion, :costo_compra, :monto_pagado,
                              :ruc, :responsable_firma, :dni, :link_google_earth, :estado)";
            $stmt = $conn->prepare($query);
            $result = $stmt->execute([
                ':nombre' => $data['nombre_proyecto'],
                ':direccion' => $data['direccion'],
                ':departamento' => $data['departamento'] ?? null,
                ':provincia' => $data['provincia'] ?? null,
                ':distrito' => $data['distrito'] ?? null,
                ':anexo' => $data['anexo'] ?? null,
                ':paraje' => $data['paraje'] ?? null,
                ':metraje_terreno' => $data['metraje_terreno'] ?? null,
                ':metraje_construccion' => $data['metraje_construccion'] ?? null,
                ':descripcion' => $data['descripcion'],
                ':costo_compra' => $data['costo_compra'] ?? 0,
                ':monto_pagado' => $data['monto_pagado'] ?? 0,
                ':ruc' => $data['ruc'] ?? null,
                ':responsable_firma' => $data['responsable_firma'] ?? null,
                ':dni' => $data['dni'] ?? null,
                ':link_google_earth' => $data['link_google_earth'] ?? null,
                ':estado' => $data['estado']
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Proyecto creado exitosamente' : 'Error al crear proyecto', 'id' => $conn->lastInsertId()]);
            exit;
            
        case 'actualizar':
            $data = json_decode(file_get_contents("php://input"), true);
            $query = "UPDATE proyectos_anteriores 
                      SET nombre_proyecto = :nombre, direccion = :direccion,
                          departamento = :departamento, provincia = :provincia, distrito = :distrito,
                          anexo = :anexo, paraje = :paraje,
                          metraje_terreno = :metraje_terreno, metraje_construccion = :metraje_construccion,
                          descripcion = :descripcion, costo_compra = :costo_compra, monto_pagado = :monto_pagado,
                          ruc = :ruc, responsable_firma = :responsable_firma, dni = :dni,
                          link_google_earth = :link_google_earth, estado = :estado
                      WHERE id = :id";
            $stmt = $conn->prepare($query);
            $result = $stmt->execute([
                ':nombre' => $data['nombre_proyecto'],
                ':direccion' => $data['direccion'],
                ':departamento' => $data['departamento'] ?? null,
                ':provincia' => $data['provincia'] ?? null,
                ':distrito' => $data['distrito'] ?? null,
                ':anexo' => $data['anexo'] ?? null,
                ':paraje' => $data['paraje'] ?? null,
                ':metraje_terreno' => $data['metraje_terreno'] ?? null,
                ':metraje_construccion' => $data['metraje_construccion'] ?? null,
                ':descripcion' => $data['descripcion'],
                ':costo_compra' => $data['costo_compra'] ?? 0,
                ':monto_pagado' => $data['monto_pagado'] ?? 0,
                ':ruc' => $data['ruc'] ?? null,
                ':responsable_firma' => $data['responsable_firma'] ?? null,
                ':dni' => $data['dni'] ?? null,
                ':link_google_earth' => $data['link_google_earth'] ?? null,
                ':estado' => $data['estado'],
                ':id' => $data['id']
            ]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Proyecto actualizado exitosamente' : 'Error al actualizar proyecto']);
            exit;
            
        case 'eliminar':
            $stmt = $conn->prepare("DELETE FROM proyectos_anteriores WHERE id = :id");
            $result = $stmt->execute([':id' => $_GET['id']]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Proyecto eliminado exitosamente' : 'Error al eliminar proyecto']);
            exit;
            
        case 'documentos':
            $query = "SELECT * FROM documentos_proyectos WHERE proyecto_id = :proyecto_id ORDER BY fecha_subida DESC";
            $stmt = $conn->prepare($query);
            $stmt->execute([':proyecto_id' => $_GET['proyecto_id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            exit;
            
        case 'subir_documento':
            if (isset($_FILES['documento']) && isset($_POST['proyecto_id'])) {
                $proyecto_id = $_POST['proyecto_id'];
                $archivo = $_FILES['documento'];
                $directorio = 'uploads/proyectos/' . $proyecto_id . '/';
                
                if (!file_exists($directorio)) {
                    mkdir($directorio, 0777, true);
                }
                
                $nombre_archivo = time() . '_' . basename($archivo['name']);
                $ruta_completa = $directorio . $nombre_archivo;
                
                if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                    $query = "INSERT INTO documentos_proyectos 
                              (proyecto_id, nombre_documento, ruta_archivo, tipo_documento, tamano_archivo) 
                              VALUES (:proyecto_id, :nombre, :ruta, :tipo, :tamano)";
                    $stmt = $conn->prepare($query);
                    $result = $stmt->execute([
                        ':proyecto_id' => $proyecto_id,
                        ':nombre' => $archivo['name'],
                        ':ruta' => $ruta_completa,
                        ':tipo' => $archivo['type'],
                        ':tamano' => $archivo['size']
                    ]);
                    echo json_encode(['success' => $result, 'message' => $result ? 'Documento subido exitosamente' : 'Error al guardar']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al subir archivo']);
                }
            }
            exit;
            
        case 'eliminar_documento':
            $query = "SELECT ruta_archivo FROM documentos_proyectos WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->execute([':id' => $_GET['id']]);
            $documento = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($documento && file_exists($documento['ruta_archivo'])) {
                unlink($documento['ruta_archivo']);
            }
            
            $stmt = $conn->prepare("DELETE FROM documentos_proyectos WHERE id = :id");
            $result = $stmt->execute([':id' => $_GET['id']]);
            echo json_encode(['success' => $result, 'message' => $result ? 'Documento eliminado exitosamente' : 'Error al eliminar']);
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Proyectos Anteriores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2193b0 0%, #6dd5ed 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            color: white;
            font-size: 2rem;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .filtros-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .filtros-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filtro-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .filtro-group label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }

        .filtro-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filtro-group select:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(79, 172, 254, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-back {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .proyectos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
        }

        .proyecto-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 5px solid #4facfe;
        }

        .proyecto-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .proyecto-card h3 {
            color: #1e3c72;
            margin-bottom: 15px;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-row {
            margin: 10px 0;
            color: #555;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 0.95rem;
        }

        .info-row i {
            color: #4facfe;
            margin-top: 3px;
            min-width: 16px;
        }

        .proyecto-descripcion {
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            color: #666;
            line-height: 1.6;
            max-height: 100px;
            overflow: hidden;
        }

        .proyecto-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px solid #e9ecef;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge.proceso {
            background: #fff3cd;
            color: #856404;
        }

        .badge.activo {
            background: #d4edda;
            color: #155724;
        }

        .badge.pendiente {
            background: #f8d7da;
            color: #721c24;
        }

        .badge.liquidado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .estado-pagos {
            margin: 10px 0;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #28a745;
        }

        .estado-pagos.pendiente-pago {
            border-left-color: #dc3545;
        }

        .progreso-bar {
            width: 100%;
            height: 8px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            margin: 8px 0;
        }

        .progreso-fill {
            height: 100%;
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        .progreso-fill.bajo {
            background: linear-gradient(90deg, #dc3545 0%, #f093fb 100%);
        }

        .progreso-fill.medio {
            background: linear-gradient(90deg, #ffc107 0%, #ffeb3b 100%);
        }

        .proyecto-acciones {
            display: flex;
            gap: 8px;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .btn-icon.btn-view {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-icon.btn-edit {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            color: #333;
        }

        .btn-icon.btn-delete {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .btn-icon:hover {
            transform: scale(1.1);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 900px;
            max-height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }

        .modal-large {
            max-width: 1000px;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .close:hover {
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
            overflow-y: auto;
            max-height: calc(90vh - 80px);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1e3c72;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4facfe;
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }

        .form-section {
            margin: 25px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #4facfe;
        }

        .form-section h3 {
            color: #1e3c72;
            margin-bottom: 15px;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e9ecef;
        }

        .detalles-container {
            display: grid;
            gap: 25px;
        }

        .info-proyecto {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #4facfe;
        }

        .info-proyecto h3 {
            color: #1e3c72;
            margin-bottom: 20px;
            font-size: 1.3rem;
        }

        .info-item {
            margin: 12px 0;
            padding: 12px;
            background: white;
            border-radius: 8px;
        }

        .info-item strong {
            color: #1e3c72;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .documentos-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #4facfe;
        }

        .documentos-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .documentos-header h3 {
            color: #1e3c72;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .upload-form {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .form-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 15px;
        }

        .documentos-lista {
            display: grid;
            gap: 12px;
        }

        .documento-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .documento-item:hover {
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .documento-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .documento-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .documento-detalles h4 {
            color: #1e3c72;
            margin-bottom: 3px;
        }

        .documento-detalles p {
            color: #888;
            font-size: 0.85rem;
        }

        .documento-acciones {
            display: flex;
            gap: 8px;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .spinner {
            width: 60px;
            height: 60px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #4facfe;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 4rem;
            color: #4facfe;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #1e3c72;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
            }

            .header-content > div {
                width: 100%;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .header-content .btn {
                width: 100%;
                justify-content: center;
            }

            .proyectos-grid {
                grid-template-columns: 1fr;
            }

            .form-row, .form-row-3 {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                margin: 5% auto;
            }

            .filtros-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <h1><i class="fas fa-building"></i> Proyectos Anteriores</h1>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <button class="btn btn-back" onclick="window.location.href='loginguindales.php'">
                        <i class="fas fa-arrow-left"></i> Volver
                    </button>
                    <button class="btn btn-primary" onclick="abrirModalProyecto()">
                        <i class="fas fa-plus"></i> Nuevo Proyecto
                    </button>
                </div>
            </div>
        </header>

        <!-- Filtros -->
        <div class="filtros-container">
            <div class="filtros-row">
                <div class="filtro-group">
                    <label><i class="fas fa-calendar-alt"></i> Período</label>
                    <select id="filtroFecha" onchange="aplicarFiltros()">
                        <option value="">Todos</option>
                        <option value="dia">Hoy</option>
                        <option value="semana">Esta Semana</option>
                        <option value="mes">Este Mes</option>
                        <option value="año">Este Año</option>
                    </select>
                </div>
                <div class="filtro-group">
                    <label><i class="fas fa-flag"></i> Estado</label>
                    <select id="filtroEstado" onchange="aplicarFiltros()">
                        <option value="">Todos</option>
                        <option value="proceso">En Proceso</option>
                        <option value="activo">Activo</option>
                        <option value="pendiente">Pendiente</option>
                        <option value="liquidado">Liquidado</option>
                    </select>
                </div>
                <div class="filtro-group" style="display: flex; align-items: flex-end;">
                    <button class="btn btn-secondary btn-small" onclick="limpiarFiltros()" style="width: 100%;">
                        <i class="fas fa-eraser"></i> Limpiar Filtros
                    </button>
                </div>
            </div>
        </div>
<div class="filtros-container" style="margin-top: -10px;">
            <div class="form-group" style="margin: 0;">
                <label><i class="fas fa-search"></i> Buscar por nombre</label>
                <input type="text" id="buscadorNombre" placeholder="Escribe el nombre del proyecto..." 
                       style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 1rem;"
                       oninput="aplicarFiltros()">
            </div>
        </div>
        <section class="proyectos-section">
            <div class="proyectos-grid" id="proyectosGrid"></div>
        </section>

        <!-- Modal Proyecto -->
        <div id="modalProyecto" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="modalTitle"><i class="fas fa-project-diagram"></i> Nuevo Proyecto</h2>
                    <span class="close" onclick="cerrarModal()">&times;</span>
                </div>
                <div class="modal-body">
                    <form id="formProyecto" onsubmit="guardarProyecto(event)">
                        <input type="hidden" id="proyectoId">
                        
                        <!-- Información Básica -->
                        <div class="form-section">
                            <h3><i class="fas fa-info-circle"></i> Información Básica</h3>
                            
                            <div class="form-group">
                                <label><i class="fas fa-project-diagram"></i> Nombre del Proyecto *</label>
                                <input type="text" id="nombreProyecto" required placeholder="Ej: Edificio Residencial Las Palmeras">
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Descripción *</label>
                                <textarea id="descripcion" rows="3" required placeholder="Descripción detallada del proyecto"></textarea>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-flag"></i> Estado *</label>
                                <select id="estado" required>
                                    <option value="proceso">En Proceso</option>
                                    <option value="activo">Activo</option>
                                    <option value="pendiente">Pendiente</option>
                                    <option value="liquidado">Liquidado</option>
                                </select>
                            </div>
                        </div>

                        <!-- Ubicación -->
                        <div class="form-section">
                            <h3><i class="fas fa-map-marked-alt"></i> Ubicación</h3>
                            
                            <div class="form-row-3">
                                <div class="form-group">
                                    <label><i class="fas fa-map"></i> Departamento</label>
                                    <input type="text" id="departamento" placeholder="Ej: Lima">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-map-pin"></i> Provincia</label>
                                    <input type="text" id="provincia" placeholder="Ej: Lima">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-location-arrow"></i> Distrito</label>
                                    <input type="text" id="distrito" placeholder="Ej: Miraflores">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-map-marker"></i> Anexo</label>
                                    <input type="text" id="anexo" placeholder="Opcional">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-location-dot"></i> Paraje</label>
                                    <input type="text" id="paraje" placeholder="Opcional">
                                </div>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-map-marker-alt"></i> Dirección Completa *</label>
                                <textarea id="direccion" rows="2" required placeholder="Dirección completa del proyecto"></textarea>
                            </div>

                            <div class="form-group">
                                <label><i class="fas fa-globe"></i> Link Google Earth</label>
                                <input type="url" id="linkGoogleEarth" placeholder="https://earth.google.com/...">
                            </div>
                        </div>

                        <!-- Dimensiones -->
                        <div class="form-section">
                            <h3><i class="fas fa-ruler-combined"></i> Dimensiones</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-ruler-combined"></i> Metraje Terreno (m²)</label>
                                    <input type="number" id="metrajeTerreno" step="0.01" placeholder="0.00">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-ruler"></i> Metraje Construcción (m²)</label>
                                    <input type="number" id="metrajeConstruccion" step="0.01" placeholder="0.00">
                                </div>
                            </div>
                        </div>

                        <!-- Información Financiera -->
                        <div class="form-section">
                            <h3><i class="fas fa-dollar-sign"></i> Información Financiera</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-money-bill"></i> Costo de Compra (S/)</label>
                                    <input type="number" id="costoCompra" step="0.01" placeholder="0.00" onchange="calcularProgreso()">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-hand-holding-usd"></i> Monto Pagado (S/)</label>
                                    <input type="number" id="montoPagado" step="0.01" placeholder="0.00" onchange="calcularProgreso()">
                                </div>
                            </div>

                            <div id="previewPagos" style="margin-top: 15px; display: none;">
                                <div class="estado-pagos">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                        <span><strong>Pagado:</strong> S/ <span id="prevPagado">0.00</span></span>
                                        <span><strong>Saldo:</strong> S/ <span id="prevSaldo">0.00</span></span>
                                    </div>
                                    <div class="progreso-bar">
                                        <div class="progreso-fill" id="prevProgreso" style="width: 0%"></div>
                                    </div>
                                    <div style="text-align: center; margin-top: 5px; font-size: 0.9rem;">
                                        <strong><span id="prevPorcentaje">0</span>%</strong> Pagado
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Responsables -->
                        <div class="form-section">
                            <h3><i class="fas fa-user-tie"></i> Responsables</h3>
                            
                            <div class="form-group">
                                <label><i class="fas fa-user-circle"></i> Responsable de Firma</label>
                                <input type="text" id="responsableFirma" placeholder="Nombre del responsable">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label><i class="fas fa-id-card"></i> DNI</label>
                                    <input type="text" id="dni" placeholder="12345678" maxlength="8" pattern="[0-9]{8}">
                                </div>
                                <div class="form-group">
                                    <label><i class="fas fa-file-invoice"></i> RUC</label>
                                    <input type="text" id="ruc" placeholder="20123456789" maxlength="11" pattern="[0-9]{11}">
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" onclick="cerrarModal()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Proyecto
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal Detalles -->
        <div id="modalDetalles" class="modal">
            <div class="modal-content modal-large">
                <div class="modal-header">
                    <h2><i class="fas fa-info-circle"></i> Detalles del Proyecto</h2>
                    <span class="close" onclick="cerrarModalDetalles()">&times;</span>
                </div>
                <div class="modal-body">
                    <div class="detalles-container">
                        <!-- Información General -->
                        <div class="info-proyecto">
                            <h3><i class="fas fa-info-circle"></i> Información General</h3>
                            <div class="info-item">
                                <strong><i class="fas fa-project-diagram"></i> Proyecto:</strong>
                                <span id="detNombre"></span>
                            </div>
                            <div class="info-item">
                                <strong><i class="fas fa-align-left"></i> Descripción:</strong>
                                <p id="detDescripcion" style="margin-top: 8px; line-height: 1.6;"></p>
                            </div>
                            <div class="info-item">
                                <strong><i class="fas fa-flag"></i> Estado:</strong>
                                <span id="detEstado" class="badge"></span>
                            </div>
                        </div>

                        <!-- Ubicación -->
                        <div class="info-proyecto">
                            <h3><i class="fas fa-map-marked-alt"></i> Ubicación</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <strong><i class="fas fa-map"></i> Departamento:</strong>
                                    <span id="detDepartamento"></span>
                                </div>
                                <div class="info-item">
                                    <strong><i class="fas fa-map-pin"></i> Provincia:</strong>
                                    <span id="detProvincia"></span>
                                </div>
                                <div class="info-item">
                                    <strong><i class="fas fa-location-arrow"></i> Distrito:</strong>
                                    <span id="detDistrito"></span>
                                </div>
                            </div>
                            <div class="info-grid" style="margin-top: 10px;">
                                <div class="info-item">
                                    <strong><i class="fas fa-map-marker"></i> Anexo:</strong>
                                    <span id="detAnexo"></span>
                                </div>
                                <div class="info-item">
                                    <strong><i class="fas fa-location-dot"></i> Paraje:</strong>
                                    <span id="detParaje"></span>
                                </div>
                            </div>
                            <div class="info-item" style="margin-top: 10px;">
                                <strong><i class="fas fa-map-marker-alt"></i> Dirección:</strong>
                                <span id="detDireccion"></span>
                            </div>
                            <div class="info-item" id="detLinkGoogleEarthContainer" style="display: none;">
                                <strong><i class="fas fa-globe"></i> Google Earth:</strong>
                                <a id="detLinkGoogleEarth" href="#" target="_blank" style="color: #4facfe; text-decoration: none;">
                                    <i class="fas fa-external-link-alt"></i> Ver en Google Earth
                                </a>
                            </div>
                        </div>

                        <!-- Dimensiones -->
                        <div class="info-proyecto">
                            <h3><i class="fas fa-ruler-combined"></i> Dimensiones</h3>
                            <div class="info-grid">
                                <div class="info-item">
                                    <strong><i class="fas fa-ruler-combined"></i> Terreno:</strong>
                                    <span id="detMetrajeTerreno"></span>
                                </div>
                                <div class="info-item">
                                    <strong><i class="fas fa-ruler"></i> Construcción:</strong>
                                    <span id="detMetrajeConstruccion"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Estado de Pagos -->
                        <div class="info-proyecto">
                            <h3><i class="fas fa-dollar-sign"></i> Estado de Pagos</h3>
                            <div id="detEstadoPagos"></div>
                        </div>

                        <!-- Responsables -->
                        <div class="info-proyecto">
                            <h3><i class="fas fa-user-tie"></i> Responsables</h3>
                            <div class="info-item">
                                <strong><i class="fas fa-user-circle"></i> Responsable:</strong>
                                <span id="detResponsableFirma"></span>
                            </div>
                            <div class="info-grid">
                                <div class="info-item">
                                    <strong><i class="fas fa-id-card"></i> DNI:</strong>
                                    <span id="detDni"></span>
                                </div>
                                <div class="info-item">
                                    <strong><i class="fas fa-file-invoice"></i> RUC:</strong>
                                    <span id="detRuc"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Documentos -->
                        <div class="documentos-section">
                            <div class="documentos-header">
                                <h3><i class="fas fa-file-alt"></i> Documentos</h3>
                                <button class="btn btn-small btn-primary" onclick="mostrarFormSubida()">
                                    <i class="fas fa-upload"></i> Subir
                                </button>
                            </div>
                            
                            <div id="formSubirDocumento" class="upload-form" style="display: none;">
                                <form onsubmit="subirDocumento(event)">
                                    <div class="form-group">
                                        <label><i class="fas fa-paperclip"></i> Seleccionar archivo</label>
                                        <input type="file" id="documentoFile" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="form-buttons">
                                        <button type="button" class="btn btn-small btn-secondary" onclick="ocultarFormSubida()">Cancelar</button>
                                        <button type="submit" class="btn btn-small btn-primary">
                                            <i class="fas fa-check"></i> Subir
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <div class="documentos-lista" id="documentosLista"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="loadingOverlay" class="loading-overlay">
            <div class="spinner"></div>
        </div>
    </div>

    <script>
        let proyectoDetalleId = null;
        const API_URL = window.location.pathname;

        document.addEventListener('DOMContentLoaded', () => {
            cargarProyectos();
        });

        function aplicarFiltros() {
            cargarProyectos();
        }

       function limpiarFiltros() {
            document.getElementById('filtroFecha').value = '';
            document.getElementById('filtroEstado').value = '';
            document.getElementById('buscadorNombre').value = '';
            cargarProyectos();
        }

        async function cargarProyectos() {
            mostrarLoading();
            try {
                const filtroFecha = document.getElementById('filtroFecha').value;
                const filtroEstado = document.getElementById('filtroEstado').value;
                const buscador = document.getElementById('buscadorNombre').value;
                
                let url = API_URL + '?action=listar';
                if (filtroFecha) url += '&filtro_fecha=' + filtroFecha;
                if (filtroEstado) url += '&estado=' + filtroEstado;
                if (buscador) url += '&buscar=' + encodeURIComponent(buscador);
                
                const response = await fetch(url);
                const data = await response.json();
                if (data.success) mostrarProyectos(data.data);
            } catch (error) {
                console.error('Error:', error);
                alert('Error al cargar proyectos');
            }
            ocultarLoading();
        }

        function mostrarProyectos(proyectos) {
            const grid = document.getElementById('proyectosGrid');
            if (proyectos.length === 0) {
                grid.innerHTML = '<div class="empty-state"><i class="fas fa-folder-open"></i><h3>No hay proyectos</h3><p>Comienza agregando tu primer proyecto o ajusta los filtros</p></div>';
                return;
            }
            
            grid.innerHTML = proyectos.map(p => {
                const desc = p.descripcion.length > 120 ? p.descripcion.substring(0, 120) + '...' : p.descripcion;
                
                // Calcular estado de pagos
                const costo = parseFloat(p.costo_compra) || 0;
                const pagado = parseFloat(p.monto_pagado) || 0;
                const saldo = costo - pagado;
                const porcentaje = costo > 0 ? (pagado / costo * 100).toFixed(1) : 0;
                
                let claseProgreso = 'progreso-fill';
                if (porcentaje < 30) claseProgreso += ' bajo';
                else if (porcentaje < 70) claseProgreso += ' medio';
                
                let estadoPagosHTML = '';
                if (costo > 0) {
                    const estadoClase = saldo > 0 ? 'pendiente-pago' : '';
                    estadoPagosHTML = `
                        <div class="estado-pagos ${estadoClase}">
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                                <span><strong>Pagado:</strong> S/ ${pagado.toFixed(2)}</span>
                                <span><strong>Saldo:</strong> S/ ${saldo.toFixed(2)}</span>
                            </div>
                            <div class="progreso-bar">
                                <div class="${claseProgreso}" style="width: ${porcentaje}%"></div>
                            </div>
                            <div style="text-align: center; margin-top: 5px; font-size: 0.85rem;">
                                <strong>${porcentaje}%</strong> Pagado
                            </div>
                        </div>
                    `;
                }
                
                return `
                    <div class="proyecto-card">
                        <h3><i class="fas fa-building"></i> ${p.nombre_proyecto}</h3>
                        <div class="proyecto-info">
                            ${p.departamento || p.provincia || p.distrito ? `
                                <div class="info-row">
                                    <i class="fas fa-map-marked-alt"></i>
                                    <span>${[p.departamento, p.provincia, p.distrito].filter(Boolean).join(', ')}</span>
                                </div>
                            ` : ''}
                            <div class="info-row">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>${p.direccion}</span>
                            </div>
                            ${p.metraje_terreno ? `<div class="info-row"><i class="fas fa-ruler-combined"></i><strong>Terreno:</strong> ${p.metraje_terreno} m²</div>` : ''}
                            ${p.metraje_construccion ? `<div class="info-row"><i class="fas fa-ruler"></i><strong>Construcción:</strong> ${p.metraje_construccion} m²</div>` : ''}
                            ${p.responsable_firma ? `<div class="info-row"><i class="fas fa-user-tie"></i><strong>Responsable:</strong> ${p.responsable_firma}</div>` : ''}
                            <div class="proyecto-descripcion">${desc}</div>
                            ${estadoPagosHTML}
                            <div class="info-row"><i class="fas fa-file-alt"></i><strong>Documentos:</strong> ${p.total_documentos || 0}</div>
                        </div>
                        <div class="proyecto-footer">
                            <span class="badge ${p.estado}">${obtenerTextoEstado(p.estado)}</span>
                            <div class="proyecto-acciones">
                                <button class="btn-icon btn-view" onclick="abrirModalDetalles(${p.id})" title="Ver Detalles">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-icon btn-edit" onclick="editarProyecto(${p.id})" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" onclick="eliminarProyecto(${p.id})" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function obtenerTextoEstado(estado) {
            const estados = {
                'proceso': 'En Proceso',
                'activo': 'Activo',
                'pendiente': 'Pendiente',
                'liquidado': 'Liquidado'
            };
            return estados[estado] || estado;
        }

        function calcularProgreso() {
            const costo = parseFloat(document.getElementById('costoCompra').value) || 0;
            const pagado = parseFloat(document.getElementById('montoPagado').value) || 0;
            
            if (costo > 0) {
                const saldo = costo - pagado;
                const porcentaje = (pagado / costo * 100).toFixed(1);
                
                document.getElementById('prevPagado').textContent = pagado.toFixed(2);
                document.getElementById('prevSaldo').textContent = saldo.toFixed(2);
                document.getElementById('prevPorcentaje').textContent = porcentaje;
                
                const progreso = document.getElementById('prevProgreso');
                progreso.style.width = porcentaje + '%';
                
                progreso.className = 'progreso-fill';
                if (porcentaje < 30) progreso.classList.add('bajo');
                else if (porcentaje < 70) progreso.classList.add('medio');
                
                document.getElementById('previewPagos').style.display = 'block';
            } else {
                document.getElementById('previewPagos').style.display = 'none';
            }
        }

        function abrirModalProyecto(proyecto = null) {
            document.getElementById('modalTitle').innerHTML = proyecto ? '<i class="fas fa-edit"></i> Editar Proyecto' : '<i class="fas fa-plus"></i> Nuevo Proyecto';
            
            if (proyecto) {
                document.getElementById('proyectoId').value = proyecto.id;
                document.getElementById('nombreProyecto').value = proyecto.nombre_proyecto;
                document.getElementById('direccion').value = proyecto.direccion;
                document.getElementById('departamento').value = proyecto.departamento || '';
                document.getElementById('provincia').value = proyecto.provincia || '';
                document.getElementById('distrito').value = proyecto.distrito || '';
                document.getElementById('anexo').value = proyecto.anexo || '';
                document.getElementById('paraje').value = proyecto.paraje || '';
                document.getElementById('metrajeTerreno').value = proyecto.metraje_terreno || '';
                document.getElementById('metrajeConstruccion').value = proyecto.metraje_construccion || '';
                document.getElementById('descripcion').value = proyecto.descripcion;
                document.getElementById('costoCompra').value = proyecto.costo_compra || '';
                document.getElementById('montoPagado').value = proyecto.monto_pagado || '';
                document.getElementById('ruc').value = proyecto.ruc || '';
                document.getElementById('responsableFirma').value = proyecto.responsable_firma || '';
                document.getElementById('dni').value = proyecto.dni || '';
                document.getElementById('linkGoogleEarth').value = proyecto.link_google_earth || '';
                document.getElementById('estado').value = proyecto.estado;
                calcularProgreso();
            } else {
                document.getElementById('formProyecto').reset();
                document.getElementById('proyectoId').value = '';
                document.getElementById('previewPagos').style.display = 'none';
            }
            document.getElementById('modalProyecto').style.display = 'block';
        }

        function cerrarModal() {
            document.getElementById('modalProyecto').style.display = 'none';
            document.getElementById('formProyecto').reset();
            document.getElementById('previewPagos').style.display = 'none';
        }

        async function guardarProyecto(event) {
            event.preventDefault();
            const datos = {
                id: document.getElementById('proyectoId').value,
                nombre_proyecto: document.getElementById('nombreProyecto').value,
                direccion: document.getElementById('direccion').value,
                departamento: document.getElementById('departamento').value || null,
                provincia: document.getElementById('provincia').value || null,
                distrito: document.getElementById('distrito').value || null,
                anexo: document.getElementById('anexo').value || null,
                paraje: document.getElementById('paraje').value || null,
                metraje_terreno: document.getElementById('metrajeTerreno').value || null,
                metraje_construccion: document.getElementById('metrajeConstruccion').value || null,
                descripcion: document.getElementById('descripcion').value,
                costo_compra: document.getElementById('costoCompra').value || 0,
                monto_pagado: document.getElementById('montoPagado').value || 0,
                ruc: document.getElementById('ruc').value || null,
                responsable_firma: document.getElementById('responsableFirma').value || null,
                dni: document.getElementById('dni').value || null,
                link_google_earth: document.getElementById('linkGoogleEarth').value || null,
                estado: document.getElementById('estado').value
            };
            
            mostrarLoading();
            const url = datos.id ? API_URL + '?action=actualizar' : API_URL + '?action=crear';
            const method = datos.id ? 'PUT' : 'POST';
            
            try {
                const response = await fetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(datos)
                });
                const data = await response.json();
                if (data.success) {
                    alert(data.message);
                    cerrarModal();
                    cargarProyectos();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error al guardar');
            }
            ocultarLoading();
        }

        async function editarProyecto(id) {
            mostrarLoading();
            try {
                const response = await fetch(API_URL + '?action=obtener&id=' + id);
                const data = await response.json();
                if (data.success) abrirModalProyecto(data.data);
            } catch (error) {
                console.error('Error:', error);
            }
            ocultarLoading();
        }

        async function eliminarProyecto(id) {
            if (!confirm('¿Estás seguro de eliminar este proyecto? Esta acción no se puede deshacer.')) return;
            mostrarLoading();
            try {
                const response = await fetch(API_URL + '?action=eliminar&id=' + id, { method: 'DELETE' });
                const data = await response.json();
                alert(data.message);
                if (data.success) cargarProyectos();
            } catch (error) {
                console.error('Error:', error);
                alert('Error al eliminar');
            }
            ocultarLoading();
        }

        async function abrirModalDetalles(id) {
            proyectoDetalleId = id;
            mostrarLoading();
            try {
                const response = await fetch(API_URL + '?action=obtener&id=' + id);
                const data = await response.json();
                if (data.success) {
                    const p = data.data;
                    
                    // Información General
                    document.getElementById('detNombre').textContent = p.nombre_proyecto;
                    document.getElementById('detDescripcion').textContent = p.descripcion;
                    const badge = document.getElementById('detEstado');
                    badge.textContent = obtenerTextoEstado(p.estado);
                    badge.className = 'badge ' + p.estado;
                    
                    // Ubicación
                    document.getElementById('detDepartamento').textContent = p.departamento || 'N/A';
                    document.getElementById('detProvincia').textContent = p.provincia || 'N/A';
                    document.getElementById('detDistrito').textContent = p.distrito || 'N/A';
                    document.getElementById('detAnexo').textContent = p.anexo || 'N/A';
                    document.getElementById('detParaje').textContent = p.paraje || 'N/A';
                    document.getElementById('detDireccion').textContent = p.direccion;
                    
                    if (p.link_google_earth) {
                        document.getElementById('detLinkGoogleEarth').href = p.link_google_earth;
                        document.getElementById('detLinkGoogleEarthContainer').style.display = 'block';
                    } else {
                        document.getElementById('detLinkGoogleEarthContainer').style.display = 'none';
                    }
                    
                    // Dimensiones
                    document.getElementById('detMetrajeTerreno').textContent = p.metraje_terreno ? p.metraje_terreno + ' m²' : 'N/A';
                    document.getElementById('detMetrajeConstruccion').textContent = p.metraje_construccion ? p.metraje_construccion + ' m²' : 'N/A';
                    
                    // Estado de Pagos
                    const costo = parseFloat(p.costo_compra) || 0;
                    const pagado = parseFloat(p.monto_pagado) || 0;
                    const saldo = costo - pagado;
                    const porcentaje = costo > 0 ? (pagado / costo * 100).toFixed(1) : 0;
                    
                    let estadoPagosHTML = '';
                    if (costo > 0) {
                        let claseProgreso = 'progreso-fill';
                        if (porcentaje < 30) claseProgreso += ' bajo';
                        else if (porcentaje < 70) claseProgreso += ' medio';
                        
                        const estadoClase = saldo > 0 ? 'pendiente-pago' : '';
                        
                        estadoPagosHTML = `
                            <div class="info-item">
                                <strong><i class="fas fa-money-bill"></i> Costo Total:</strong>
                                <span style="font-size: 1.2rem; color: #1e3c72;">S/ ${costo.toFixed(2)}</span>
                            </div>
                            <div class="estado-pagos ${estadoClase}" style="margin-top: 15px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                    <div>
                                        <strong><i class="fas fa-hand-holding-usd"></i> Pagado:</strong>
                                        <div style="font-size: 1.3rem; color: #28a745; margin-top: 5px;">S/ ${pagado.toFixed(2)}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <strong><i class="fas fa-exclamation-circle"></i> Saldo:</strong>
                                        <div style="font-size: 1.3rem; color: ${saldo > 0 ? '#dc3545' : '#28a745'}; margin-top: 5px;">S/ ${saldo.toFixed(2)}</div>
                                    </div>
                                </div>
                                <div class="progreso-bar" style="height: 12px;">
                                    <div class="${claseProgreso}" style="width: ${porcentaje}%"></div>
                                </div>
                                <div style="text-align: center; margin-top: 10px; font-size: 1.1rem;">
                                    <strong>${porcentaje}%</strong> Completado
                                </div>
                            </div>
                        `;
                    } else {
                        estadoPagosHTML = '<div class="info-item"><p style="color: #888; text-align: center;"><i class="fas fa-info-circle"></i> No se ha registrado información financiera</p></div>';
                    }
                    document.getElementById('detEstadoPagos').innerHTML = estadoPagosHTML;
                    
                    // Responsables
                    document.getElementById('detResponsableFirma').textContent = p.responsable_firma || 'N/A';
                    document.getElementById('detDni').textContent = p.dni || 'N/A';
                    document.getElementById('detRuc').textContent = p.ruc || 'N/A';
                    
                    cargarDocumentos(id);
                    document.getElementById('modalDetalles').style.display = 'block';
                }
            } catch (error) {
                console.error('Error:', error);
            }
            ocultarLoading();
        }

        function cerrarModalDetalles() {
            document.getElementById('modalDetalles').style.display = 'none';
            proyectoDetalleId = null;
            ocultarFormSubida();
        }

        async function cargarDocumentos(id) {
            try {
                const response = await fetch(API_URL + '?action=documentos&proyecto_id=' + id);
                const data = await response.json();
                if (data.success) mostrarDocumentos(data.data);
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function mostrarDocumentos(docs) {
            const lista = document.getElementById('documentosLista');
            if (docs.length === 0) {
                lista.innerHTML = '<div class="empty-state" style="padding: 30px;"><i class="fas fa-file"></i><p>No hay documentos adjuntos</p></div>';
                return;
            }
            
            lista.innerHTML = docs.map(doc => {
                const fecha = new Date(doc.fecha_subida).toLocaleDateString('es-ES');
                const tamano = formatearTamano(doc.tamano_archivo);
                const icono = obtenerIcono(doc.tipo_documento);
                return `
                    <div class="documento-item">
                        <div class="documento-info">
                            <div class="documento-icon"><i class="${icono}"></i></div>
                            <div class="documento-detalles">
                                <h4>${doc.nombre_documento}</h4>
                                <p>${tamano} • ${fecha}</p>
                            </div>
                        </div>
                        <div class="documento-acciones">
                            <button class="btn-icon btn-view" onclick="window.open('${doc.ruta_archivo}', '_blank')" title="Descargar">
                                <i class="fas fa-download"></i>
                            </button>
                            <button class="btn-icon btn-delete" onclick="eliminarDocumento(${doc.id})" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function mostrarFormSubida() {
            document.getElementById('formSubirDocumento').style.display = 'block';
        }

        function ocultarFormSubida() {
            document.getElementById('formSubirDocumento').style.display = 'none';
            document.getElementById('documentoFile').value = '';
        }

        async function subirDocumento(event) {
            event.preventDefault();
            const fileInput = document.getElementById('documentoFile');
            if (!fileInput.files.length) {
                alert('Selecciona un archivo');
                return;
            }
            
            const formData = new FormData();
            formData.append('documento', fileInput.files[0]);
            formData.append('proyecto_id', proyectoDetalleId);
            
            mostrarLoading();
            try {
                const response = await fetch(API_URL + '?action=subir_documento', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                alert(data.message);
                if (data.success) {
                    ocultarFormSubida();
                    cargarDocumentos(proyectoDetalleId);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error al subir');
            }
            ocultarLoading();
        }

        async function eliminarDocumento(id) {
            if (!confirm('¿Eliminar este documento?')) return;
            mostrarLoading();
            try {
                const response = await fetch(API_URL + '?action=eliminar_documento&id=' + id, { method: 'DELETE' });
                const data = await response.json();
                alert(data.message);
                if (data.success) cargarDocumentos(proyectoDetalleId);
            } catch (error) {
                console.error('Error:', error);
            }
            ocultarLoading();
        }

        function mostrarLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        function ocultarLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        function formatearTamano(bytes) {
            if (!bytes) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function obtenerIcono(tipo) {
            if (!tipo) return 'fas fa-file';
            if (tipo.includes('pdf')) return 'fas fa-file-pdf';
            if (tipo.includes('word') || tipo.includes('document')) return 'fas fa-file-word';
            if (tipo.includes('excel') || tipo.includes('spreadsheet')) return 'fas fa-file-excel';
            if (tipo.includes('image')) return 'fas fa-file-image';
            return 'fas fa-file';
        }

        window.onclick = function(event) {
            const modalProyecto = document.getElementById('modalProyecto');
            const modalDetalles = document.getElementById('modalDetalles');
            if (event.target === modalProyecto) cerrarModal();
            if (event.target === modalDetalles) cerrarModalDetalles();
        }
    </script>
</body>
</html>