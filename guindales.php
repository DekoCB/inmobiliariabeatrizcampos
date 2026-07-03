<?php
require_once 'verificar_permisos.php';
$servername = "localhost";
$username = "u188616411_leon";
$password = "Le0n2025";
$dbname = "u188616411_leon_sistema";

// Conexión a la base de datos
function conectarDB() {
    global $servername, $username, $password, $dbname;
    
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    return $conn;
}

function sincronizarEstadoLote($manzana, $lote, $conn) {
    try {
        // Obtener todos los clientes de este lote específico, EXCLUYENDO desistidos
        $stmtClientes = $conn->prepare("
            SELECT id, dni, precio_lote, total_pagado, estado, cuota_mensual
            FROM clientes 
            WHERE manzana = ? AND lote = ? AND estado != 'desistido'
            ORDER BY fecha_registro DESC
        ");
        
        $stmtClientes->bind_param("ss", $manzana, $lote);
        $stmtClientes->execute();
        $resultClientes = $stmtClientes->get_result();
        
        if ($resultClientes->num_rows == 0) {
            // No hay clientes activos para este lote, debe estar Libre
            $nuevoEstado = 'Libre';
        } else {
            // Analizar el estado de los clientes activos
            $clienteActivo = $resultClientes->fetch_assoc();
            
            $precioLote = floatval($clienteActivo['precio_lote']);
            $totalPagado = floatval($clienteActivo['total_pagado']);
            $estadoCliente = strtolower(trim($clienteActivo['estado']));
            
            // 🎯 LÓGICA DE SINCRONIZACIÓN CORREGIDA
            if ($totalPagado >= $precioLote) {
                $nuevoEstado = 'Vendido';
            } else {
                switch ($estadoCliente) {
                    case 'reservado':
                        $nuevoEstado = 'Reservado';
                        break;
                    case 'financiamiento':
                    case 'financiado':
                        $nuevoEstado = 'Financiamiento';
                        break;
                    case 'pagado':
                    case 'contado':
                        $nuevoEstado = 'Vendido';
                        break;
                    case 'desistido':
                        // ✅ CORRECCIÓN: Si está desistido, liberar el lote
                        $nuevoEstado = 'Libre';
                        break;
                    default:
                        $nuevoEstado = ($totalPagado > 0) ? 'Reservado' : 'Libre';
                        break;
                }
            }
        }
        
        // Actualizar el estado del lote
        $stmtUpdate = $conn->prepare("UPDATE lotes SET estado = ? WHERE manzana = ? AND lote = ?");
        $stmtUpdate->bind_param("sss", $nuevoEstado, $manzana, $lote);
        $resultado = $stmtUpdate->execute();
        
        $stmtClientes->close();
        $stmtUpdate->close();
        
        if ($resultado) {
            error_log("✅ SYNC: Lote $manzana-$lote actualizado a estado: $nuevoEstado");
        }
        
        return $resultado;
        
    } catch (Exception $e) {
        error_log("❌ Error sincronizando lote $manzana-$lote: " . $e->getMessage());
        return false;
    }
}
// NUEVA FUNCIÓN: Obtener conteo actualizado con sincronización
function contarLotesPorEstadoSincronizado() {
    $conn = conectarDB();
    
    // Primero sincronizar todos los lotes
    $todosLosLotes = $conn->query("SELECT manzana, lote FROM lotes");
    while ($lote = $todosLosLotes->fetch_assoc()) {
        sincronizarEstadoLote($lote['manzana'], $lote['lote'], $conn);
    }
    
    // Ahora obtener el conteo actualizado
    $sql = "SELECT estado, COUNT(*) as total FROM lotes GROUP BY estado";
    $result = $conn->query($sql);
    
    $conteo = [
        'Libre' => 0,
        'Reservado' => 0,
        'Financiamiento' => 0,
        'Vendido' => 0
    ];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $conteo[$row['estado']] = $row['total'];
        }
    }
    
    $conn->close();
    return $conteo;
}

// Crear la base de datos y tabla si no existen
function inicializarDB() {
    global $servername, $username, $password, $dbname;
    
    // Conectar al servidor
    $conn = new mysqli($servername, $username, $password);
    
    // Crear base de datos si no existe
    $sql = "CREATE DATABASE IF NOT EXISTS $dbname";
    if ($conn->query($sql) !== TRUE) {
        die("Error al crear la base de datos: " . $conn->error);
    }
    
    $conn->close();
    
    // Conectar a la base de datos
    $conn = conectarDB();
    
    // Crear tabla lotes si no existe (ahora con Financiamiento incluido)
    $sql = "CREATE TABLE IF NOT EXISTS lotes (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        manzana VARCHAR(5) NOT NULL,
        lote INT(11) NOT NULL,
        metraje DECIMAL(10,2) NOT NULL,
        precio_inicial DECIMAL(10,2) NOT NULL,
        estado ENUM('Libre', 'Reservado', 'Financiamiento', 'Vendido') DEFAULT 'Libre',
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) !== TRUE) {
        die("Error al crear la tabla: " . $conn->error);
    }
    
    // Verificar si necesitamos actualizar la estructura de la tabla existente
    $result = $conn->query("SHOW COLUMNS FROM lotes LIKE 'estado'");
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Si no incluye 'Financiamiento', actualizar la tabla
        if (strpos($row['Type'], 'Financiamiento') === false) {
            $sql_alter = "ALTER TABLE lotes MODIFY COLUMN estado ENUM('Libre', 'Reservado', 'Financiamiento', 'Vendido') DEFAULT 'Libre'";
            $conn->query($sql_alter);
        }
    }
    
    // Verificar si la tabla está vacía
    $result = $conn->query("SELECT COUNT(*) as total FROM lotes");
    $row = $result->fetch_assoc();
    
    // Si está vacía, insertar datos iniciales
    if ($row['total'] == 0) {
        $datos = [
            // Manzana A
            ['A', 1, 105.28, 10000.00],
            ['A', 2, 106.41, 15000.00],
            ['A', 3, 103.36, 16000.00],
            ['A', 4, 103.21, 17000.00],
            ['A', 5, 103.81, 18000.00],
            // Manzana B
            ['B', 1, 105.13, 10000.00],
            ['B', 2, 105.35, 12000.00],
            ['B', 3, 105.43, 13000.00],
            ['B', 4, 104.71, 14000.00],
            ['B', 5, 100.14, 15000.00]

        ];
        
        foreach ($datos as $lote) {
            $sql = "INSERT INTO lotes (manzana, lote, metraje, precio_inicial) 
                    VALUES ('{$lote[0]}', {$lote[1]}, {$lote[2]}, {$lote[3]})";
            $conn->query($sql);
        }
    }
    
    $conn->close();
}

// Funciones para gestionar los lotes
function obtenerLotes() {
    $conn = conectarDB();
    $sql = "SELECT * FROM lotes ORDER BY manzana, lote";
    $result = $conn->query($sql);
    
    $lotes = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $lotes[] = $row;
        }
    }
    
    $conn->close();
    return $lotes;
}

// FUNCIÓN MODIFICADA: Actualizar estado y sincronizar
function actualizarEstadoLote($id, $estado) {
    $conn = conectarDB();
    
    // Primero obtener datos del lote
    $getLote = $conn->prepare("SELECT manzana, lote FROM lotes WHERE id = ?");
    $getLote->bind_param("i", $id);
    $getLote->execute();
    $resultLote = $getLote->get_result();
    
    if ($resultLote->num_rows == 0) {
        $conn->close();
        return false;
    }
    
    $loteData = $resultLote->fetch_assoc();
    $manzana = $loteData['manzana'];
    $lote = $loteData['lote'];
    $getLote->close();
    
    // Actualizar el estado del lote
    $sql = "UPDATE lotes SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $estado, $id);
    $resultado = $stmt->execute();
    $stmt->close();
    
    // 🎯 NUEVA LÓGICA: Si se está liberando un lote, verificar si hay clientes
    if ($estado === 'Libre') {
        // Verificar si existen clientes para este lote
        $checkClientes = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM clientes 
            WHERE manzana = ? AND lote = ?
        ");
        $checkClientes->bind_param("ss", $manzana, $lote);
        $checkClientes->execute();
        $resultCheck = $checkClientes->get_result();
        $clientesExisten = $resultCheck->fetch_assoc()['total'] > 0;
        $checkClientes->close();
        
        if ($clientesExisten) {
            // Si hay clientes, no permitir liberar el lote, sincronizar estado correcto
            sincronizarEstadoLote($manzana, $lote, $conn);
            error_log("⚠️ ADVERTENCIA: Intento de liberar lote $manzana-$lote que tiene clientes. Se sincronizó el estado correcto.");
        }
    }
    
    $conn->close();
    return $resultado;
}

function contarLotesPorEstado() {
    // Usar la nueva función sincronizada
    return contarLotesPorEstadoSincronizado();
}

function buscarLotes($busqueda) {
    $conn = conectarDB();
    $busqueda = $conn->real_escape_string($busqueda);
    
    $sql = "SELECT * FROM lotes 
            WHERE manzana LIKE '%$busqueda%' 
            OR lote LIKE '%$busqueda%' 
            OR estado LIKE '%$busqueda%' 
            ORDER BY manzana, lote";
    
    $result = $conn->query($sql);
    
    $lotes = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $lotes[] = $row;
        }
    }
    
    $conn->close();
    return $lotes;
}

function filtrarLotesPorEstado($estado) {
    $conn = conectarDB();
    $estado = $conn->real_escape_string($estado);
    
    $sql = "SELECT * FROM lotes WHERE estado = '$estado' ORDER BY manzana, lote";
    $result = $conn->query($sql);
    
    $lotes = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $lotes[] = $row;
        }
    }
    
    $conn->close();
    return $lotes;
}

// NUEVA FUNCIÓN: Endpoint para obtener conteo en tiempo real
function obtenerConteoTiempoReal() {
    $conteo = contarLotesPorEstadoSincronizado();
    return json_encode([
        'success' => true,
        'conteo' => $conteo,
        'timestamp' => date('Y-m-d H:i:s'),
        'total' => array_sum($conteo)
    ]);
}
// NUEVA FUNCIÓN: Obtener información del cliente por manzana y lote
function obtenerClientePorLote($manzana, $lote, $conn) {
    try {
        $sql = "SELECT nombres, apellidos, dni, estado, telefono 
                FROM clientes 
                WHERE manzana = ? AND lote = ? AND estado != 'desistido'
                ORDER BY fecha_registro DESC 
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $manzana, $lote);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cliente = $result->fetch_assoc();
            $stmt->close();
            return [
                'success' => true,
                'cliente' => $cliente
            ];
        } else {
            $stmt->close();
            return [
                'success' => false,
                'message' => 'No hay cliente asignado a este lote'
            ];
        }
        
    } catch (Exception $e) {
        error_log("Error al obtener cliente: " . $e->getMessage());
        return [
            'success' => false,
            'message' => 'Error al consultar la información'
        ];
    }
}
// Manejar solicitudes AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'actualizar_estado') {
            $id = $_POST['id'];
            $estado = $_POST['estado'];
            
            $resultado = actualizarEstadoLote($id, $estado);
            
            // Devolver también el conteo actualizado para el dashboard
            $conteoActualizado = contarLotesPorEstadoSincronizado();
            
            echo json_encode([
                'success' => $resultado,
                'conteo_actualizado' => $conteoActualizado,
                'mensaje' => $resultado ? 'Estado actualizado correctamente' : 'Error al actualizar estado'
            ]);
            exit;
        }
        
        if ($action === 'obtener_conteo') {
            // Nuevo endpoint para obtener solo el conteo
            echo obtenerConteoTiempoReal();
            exit;
        }
        
        if ($action === 'buscar') {
            $busqueda = $_POST['busqueda'];
            $lotes = buscarLotes($busqueda);
            echo json_encode($lotes);
            exit;
        }
        
        if ($action === 'filtrar') {
            $estado = $_POST['estado'];
            if ($estado === 'todos') {
                $lotes = obtenerLotes();
            } else {
                $lotes = filtrarLotesPorEstado($estado);
            }
            echo json_encode($lotes);
            exit;
        }
        
        if ($action === 'sincronizar_todos') {
            // Nuevo endpoint para forzar sincronización de todos los lotes
            $conn = conectarDB();
            $todosLosLotes = $conn->query("SELECT manzana, lote FROM lotes");
            $sincronizados = 0;
            
            while ($lote = $todosLosLotes->fetch_assoc()) {
                if (sincronizarEstadoLote($lote['manzana'], $lote['lote'], $conn)) {
                    $sincronizados++;
                }
            }
            
            $conn->close();
            $conteoActualizado = contarLotesPorEstadoSincronizado();
            
            echo json_encode([
                'success' => true,
                'sincronizados' => $sincronizados,
                'conteo_actualizado' => $conteoActualizado,
                'mensaje' => "Se sincronizaron $sincronizados lotes"
            ]);
            exit;
        }
        if ($action === 'obtener_cliente_lote') {
            $manzana = isset($_POST['manzana']) ? $_POST['manzana'] : '';
            $lote = isset($_POST['lote']) ? $_POST['lote'] : '';
            
            if (empty($manzana) || empty($lote)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Datos incompletos'
                ]);
                exit;
            }
            
            $conn = conectarDB();
            $resultado = obtenerClientePorLote($manzana, $lote, $conn);
            $conn->close();
            
            header('Content-Type: application/json');
            echo json_encode($resultado);
            exit;
        }
    }
}

// Manejar solicitudes GET para el endpoint de tiempo real
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'conteo') {
    header('Content-Type: application/json');
    echo obtenerConteoTiempoReal();
    exit;
}

// Inicializar la base de datos
inicializarDB();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Lotes</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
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
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: none;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            font-weight: bold;
        }
        
        .status-counter {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            color: white;
            text-align: center;
        }
        
        .status-counter h3 {
            margin: 0;
            font-size: 2rem;
        }
        
        .status-counter p {
            margin: 5px 0 0;
            font-size: 1.2rem;
        }
        
        .libre {
            background-color: var(--secondary-color);
        }
        
        .reservado {
            background-color: var(--warning-color);
        }
        
        .vendido {
            background-color: var(--danger-color);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .btn-status {
            margin: 2px;
            font-size: 0.8rem;
        }
        
        .estado-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        
        .btn-filtro {
            margin-right: 5px;
            border-radius: 20px;
        }
        
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }
        
        .search-box input {
            border-radius: 20px;
            padding-left: 40px;
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 10px;
            color: #aaa;
        }
        
        .responsive-table {
            overflow-x: auto;
        }
        
        /* Estado del lote */
        .estado-Libre {
            background-color: #d4edda;
            color: #155724;
        }
        
        .estado-Reservado {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .estado-Vendido {
            background-color: #f8d7da;
            color: #721c24;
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
    
    /* Efecto al hacer scroll */
    .exquisito_header.scrolled .lujoso_navbar {
      height: 70px;
      background-color: rgba(255, 255, 255, 0.98);
      box-shadow: var(--sombra-media);
      border-bottom: 1px solid var(--color-borde);
    }
    
    /* Área del logo */
    .brillante_logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }
    
    .logo_imagen {
      height: 38px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 34px;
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
    
    /* Navegación principal */
    .elegante_navegacion {
      display: flex;
      align-items: center;
    }
    
    .majestuoso_menu {
      display: flex;
      list-style: none;
      margin: 120px;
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
    
    /* Efecto luminoso en hover */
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
    
    /* Indicador debajo de los enlaces */

    
    /* Íconos en enlaces */
    .icono_elegante {
      margin-right: 8px;
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover .icono_elegante {
      transform: translateY(-2px);
    }
    
    /* Botones de acción */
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
    
    /* Decoración para el efecto del menú */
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
    .text-center{
    margin-top:30px;
    padding-top: 30px;
}
    /* Menú móvil */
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
    
    /* Media queries para responsividad */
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
        background-color: #000;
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
      
      /* Animación hamburguesa a X */
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
        opacity: 0;
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -8px);
      }
      
      /* Overlay para cerrar el menú al hacer clic fuera */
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
        height: 32px;
      }
      
      .logo_texto {
        font-size: 18px;
      }
    }
    
    /* Animaciones */
    @keyframes suavePulso {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .animacion_pulso {
      animation: suavePulso 2s infinite;
    }
    /* Estilos para los estados de lotes */
.estado-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85em;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.estado-Libre {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.estado-Reservado {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.estado-Financiamiento {
    background-color: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.estado-Vendido {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

/* Estilos para los contadores de estado */
.status-counter {
    padding: 15px;
    margin-bottom: 15px;
    border-radius: 8px;
    text-align: center;
    transition: transform 0.2s ease;
}

.status-counter:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.status-counter h3 {
    margin: 0;
    font-size: 2.5rem;
    font-weight: bold;
}

.status-counter p {
    margin: 5px 0 0 0;
    font-size: 0.9rem;
    opacity: 0.8;
}

.status-counter.libre {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
}

.status-counter.reservado {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    color: #856404;
}

.status-counter.financiamiento {
    background: linear-gradient(135deg, #d1ecf1, #bee5eb);
    color: #0c5460;
}

.status-counter.vendido {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
}

/* Estilos para los botones de acciones */
.btn-group {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.btn-status {
    font-size: 0.75rem;
    padding: 4px 8px;
    border-radius: 4px;
    transition: all 0.2s ease;
}

.btn-status:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

/* Estilos para la búsqueda */
.search-box {
    position: relative;
}

.search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    z-index: 10;
}

.search-box input {
    padding-left: 35px;
}

/* Responsive design */
@media (max-width: 768px) {
    .btn-group {
        flex-direction: column;
    }
    
    .btn-status {
        width: 100%;
        margin-bottom: 2px;
    }
    
    .status-counter h3 {
        font-size: 2rem;
    }
}
.dashboard-container {
            padding: 2rem 0;
        }

        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .dashboard-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-color);
        }

        .dashboard-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .card-libre::before { --gradient-color: linear-gradient(45deg, #28a745, #20c997); }
        .card-reservado::before { --gradient-color: linear-gradient(45deg, #ffc107, #fd7e14); }
        .card-financiamiento::before { --gradient-color: linear-gradient(45deg, #17a2b8, #007bff); }
        .card-vendido::before { --gradient-color: linear-gradient(45deg, #dc3545, #e83e8c); }

        .status-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }

        .status-number {
            font-size: 4rem;
            font-weight: 700;
            margin: 0;
            background: var(--gradient-color);
            -webkit-background-clip: text;
            background-clip: text;
            text-align: center;
            transition: all 0.3s ease;
            color: black;
        }

        .status-label {
            font-size: 1.2rem;
            color: #6c757d;
            margin: 0;
            font-weight: 600;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .icon-libre { color: #28a745; }
        .icon-reservado { color: #ffc107; }
        .icon-financiamiento { color: #17a2b8; }
        .icon-vendido { color: #dc3545; }

        .status-change {
            animation: pulse 0.6s ease-in-out;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .last-update {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.9);
            padding: 10px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            color: #666;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .sync-button {
            background: linear-gradient(45deg, #007bff, #0056b3);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .sync-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.3);
        }

        .page-title {
            color: white;
            text-align: center;
            margin-bottom: 3rem;
            font-weight: 300;
            font-size: 2.5rem;
        }

        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 5px;
        }

        .status-online { background-color: #28a745; }
        .status-offline { background-color: #dc3545; }

        .alert-custom {
            border: none;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }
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
    
    /* Contenedor principal del menú */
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
    
    /* Efecto al hacer scroll */
    .exquisito_header.scrolled .lujoso_navbar {
      height: 70px;
      background-color: rgba(255, 255, 255, 0.98);
      box-shadow: var(--sombra-media);
      border-bottom: 1px solid var(--color-borde);
    }
    
    /* Área del logo */
    .brillante_logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }
    
    .logo_imagen {
      height: 38px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 34px;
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
    
    /* Navegación principal */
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
    
    /* Efecto luminoso en hover */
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
    
    /* Indicador debajo de los enlaces */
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
    
    /* Íconos en enlaces */
    .icono_elegante {
      margin-right: 8px;
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover .icono_elegante {
      transform: translateY(-2px);
    }
    
    /* Botones de acción */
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
    
    /* Decoración para el efecto del menú */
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
    
    /* Menú móvil */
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
    
    /* Media queries para responsividad */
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
      
      /* Animación hamburguesa a X */
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
        opacity: 0;
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -8px);
      }
      
      /* Overlay para cerrar el menú al hacer clic fuera */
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
        height: 32px;
      }
      
      .logo_texto {
        font-size: 18px;
      }
    }
    
    /* Animaciones */
    @keyframes suavePulso {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .animacion_pulso {
      animation: suavePulso 2s infinite;
    }
    .admin-controls {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 20px;
}

@media (min-width: 768px) {
    .admin-controls {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
}

/* Mejorar la caja de búsqueda en móviles */
.search-box {
    position: relative;
    width: 100%;
}

@media (min-width: 768px) {
    .search-box {
        width: auto;
        min-width: 300px;
    }
}

.search-box input {
    width: 100%;
    padding: 12px 15px 12px 45px;
    border-radius: 25px;
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
}

.search-box input:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 0.2rem rgba(52, 144, 220, 0.25);
    outline: none;
}

/* Contenedor de filtros más responsive */
.filtros-container {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: center;
}

@media (min-width: 768px) {
    .filtros-container {
        justify-content: flex-end;
        flex-wrap: nowrap;
    }
}

/* Botones de filtro mejorados */
.btn-filtro {
    flex: 1;
    min-width: 80px;
    padding: 8px 12px;
    font-size: 0.85rem;
    border-radius: 20px;
    white-space: nowrap;
    transition: all 0.3s ease;
}

@media (min-width: 576px) {
    .btn-filtro {
        flex: none;
        min-width: auto;
        padding: 10px 16px;
        font-size: 0.9rem;
    }
}

/* Tabla responsive mejorada */
.responsive-table {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.table {
    margin-bottom: 0;
    min-width: 800px; /* Asegurar ancho mínimo */
}

/* Mejorar las acciones en la tabla para móviles */
.btn-group {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    justify-content: center;
}

@media (max-width: 767px) {
    .btn-group {
        flex-direction: column;
        width: 100%;
    }
    
    .btn-status {
        width: 100%;
        margin-bottom: 4px;
        padding: 8px 12px;
        font-size: 0.8rem;
    }
    
    /* Hacer la tabla más compacta en móviles */
    .table td, .table th {
        padding: 8px 6px;
        font-size: 0.85rem;
    }
    
    .estado-badge {
        padding: 4px 8px;
        font-size: 0.75rem;
    }
}

/* Mejorar el layout de las cards en móviles */
@media (max-width: 767px) {
    .container .row {
        margin: 0;
    }
    
    .col-md-4, .col-md-8 {
        padding: 0 10px;
        margin-bottom: 15px;
    }
    
    .card {
        margin-bottom: 15px;
    }
}

/* Hacer que los contadores se adapten mejor */
@media (max-width: 576px) {
    .status-counter {
        padding: 12px;
        margin-bottom: 10px;
    }
    
    .status-counter h3 {
        font-size: 1.8rem;
    }
    
    .status-counter p {
        font-size: 0.9rem;
    }
}

/* Mejorar el espaciado general en móviles */
@media (max-width: 767px) {
    .card-body {
        padding: 15px;
    }
    
    .card-header {
        padding: 12px 15px;
        font-size: 1rem;
    }
    
    /* Hacer que el texto sea más legible en pantallas pequeñas */
    .table {
        font-size: 0.9rem;
    }
    
    .table th {
        font-size: 0.85rem;
        font-weight: 600;
    }
}

/* Scroll horizontal más suave en la tabla */
.responsive-table::-webkit-scrollbar {
    height: 8px;
}

.responsive-table::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.responsive-table::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

.responsive-table::-webkit-scrollbar-thumb:hover {
    background: #a1a1a1;
}

/* Indicador visual para scroll horizontal */
@media (max-width: 767px) {
    .responsive-table::after {
        content: "← Desliza para ver más →";
        position: absolute;
        bottom: -25px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 0.75rem;
        color: #6c757d;
        font-style: italic;
    }
    
    .responsive-table {
        position: relative;
        margin-bottom: 30px;
    }
}
/* ========================================
   ESTILOS PARA MODAL DE INFORMACIÓN DEL CLIENTE
   ======================================== */

.cliente-info-modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(5px);
}

.cliente-info-content {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    margin: 10% auto;
    padding: 0;
    border-radius: 20px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s ease-out;
    overflow: hidden;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.cliente-info-header {
    background: rgba(255, 255, 255, 0.95);
    padding: 25px 30px;
    border-bottom: 3px solid #667eea;
}

.cliente-info-header h3 {
    margin: 0;
    color: #667eea;
    font-size: 1.5rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
}

.cliente-info-body {
    padding: 30px;
    background: white;
}

.info-item {
    margin-bottom: 20px;
    padding: 15px;
    background: rgba(102, 126, 234, 0.05);
    border-radius: 12px;
    border-left: 4px solid #667eea;
    transition: all 0.3s ease;
}

.info-item:hover {
    background: rgba(102, 126, 234, 0.1);
    transform: translateX(5px);
}

.info-label {
    font-weight: 600;
    color: #667eea;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
}

.info-value {
    font-size: 1.1rem;
    color: #333;
    font-weight: 500;
}

.close-cliente-info {
    color: #999;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.close-cliente-info:hover,
.close-cliente-info:focus {
    color: #667eea;
    background: rgba(102, 126, 234, 0.1);
}

.no-cliente-info {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.no-cliente-info i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 15px;
}

.btn-ver-cliente {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 0.9rem;
    min-width: 40px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-ver-cliente:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.btn-ver-cliente i {
    font-size: 1rem;
}

@media (max-width: 600px) {
    .cliente-info-content {
        width: 95%;
        margin: 5% auto;
    }
    
    .cliente-info-header {
        padding: 20px;
    }
    
    .cliente-info-body {
        padding: 20px;
    }
}
    </style>
</head>
<body>
<header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="loginguindales.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="LOGO-LEON.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
        </a>
        
        <button class="icono_hamburguesa" id="boton_menu">
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
        </button>
        
        <div class="discreto_overlay" ></div>
        
        <div class="elegante_navegacion" id="nav_principal">
    <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="dashboardnuevo.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"></rect>
        <rect x="14" y="3" width="7" height="7"></rect>
        <rect x="14" y="14" width="7" height="7"></rect>
        <rect x="3" y="14" width="7" height="7"></rect>
      </svg>
                Dashboard
              </a>
                          <li class="distinguido_item">
  <a href="guindales.php" class="encantador_enlace activo"  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>

            </li>
            <li class="distinguido_item">
              <a href="clientes.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>

            <li class="distinguido_item">
              <a href="cobranza.php" class="encantador_enlace">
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
              <a href="ingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="egresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="flujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="losguindalesdocumentos.php" class="encantador_enlace  ">
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 4h16v16H4z" stroke="none"/>
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
    </svg>
    Documentos
  </a>
</li>
            
          </ul>
          <div class="fascinante_acciones">
            
          </div>
        </div>
      </nav>
    </div>
    <div class="deslumbrante_decoracion"></div>
  </header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-map"></i> Sistema de Gestión de Lotes</a>
        </div>
    </nav>

   <div class="container">
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-2"></i> Estado de Lotes
                </div>
                <div class="card-body">
                    <?php
                    $conteo = contarLotesPorEstado();
                    ?>
                    <div class="status-counter libre">
                        <h3><?php echo $conteo['Libre']; ?></h3>
                        <p><i class="fas fa-check-circle me-2"></i> Lotes Libres</p>
                    </div>
                    <div class="status-counter reservado">
                        <h3><?php echo $conteo['Reservado']; ?></h3>
                        <p><i class="fas fa-clock me-2"></i> Lotes Reservados</p>
                    </div>
                    <div class="status-counter financiamiento">
                        <h3><?php echo $conteo['Financiamiento']; ?></h3>
                        <p><i class="fas fa-credit-card me-2"></i> Lotes en Financiamiento</p>
                    </div>
                    <div class="status-counter vendido">
                        <h3><?php echo $conteo['Vendido']; ?></h3>
                        <p><i class="fas fa-dollar-sign me-2"></i> Lotes Vendidos</p>
                    </div>
                    <div class="text-center mt-3">
                        <h5>Total de Lotes: <?php echo array_sum($conteo); ?></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-th me-2"></i> Administración de Lotes
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="search-box">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="busqueda" class="form-control" placeholder="Buscar lote...">
                            </div>
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="btn btn-sm btn-filtro btn-outline-secondary" data-filtro="todos">
                                <i class="fas fa-border-all me-1"></i> Todos
                            </button>
                            <button class="btn btn-sm btn-filtro btn-outline-success" data-filtro="Libre">
                                <i class="fas fa-check-circle me-1"></i> Libres
                            </button>
                            <button class="btn btn-sm btn-filtro btn-outline-warning" data-filtro="Reservado">
                                <i class="fas fa-clock me-1"></i> Reservados
                            </button>
                            <button class="btn btn-sm btn-filtro btn-outline-info" data-filtro="Financiamiento">
                                <i class="fas fa-credit-card me-1"></i> Financiamiento
                            </button>
                            <button class="btn btn-sm btn-filtro btn-outline-danger" data-filtro="Vendido">
                                <i class="fas fa-dollar-sign me-1"></i> Vendidos
                            </button>
                        </div>
                    </div>

                    <div class="responsive-table">
                        <table class="table table-striped table-hover" id="tabla-lotes">
                            <thead class="table-dark">
                                <tr>
                                    <th>Manzana</th>
                                    <th>Lote</th>
                                    <th>Metraje (m²)</th>
                                    <th>Precio Inicial (S/)</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $lotes = obtenerLotes();
                                foreach ($lotes as $lote) :
                                    $estado_class = "estado-" . $lote['estado'];
                                ?>
                                    <tr data-id="<?php echo $lote['id']; ?>">
                                        <td><?php echo $lote['manzana']; ?></td>
                                        <td><?php echo $lote['lote']; ?></td>
                                        <td><?php echo $lote['metraje']; ?></td>
                                        <td>S/ <?php echo number_format($lote['precio_inicial'], 2); ?></td>
                                        <td>
                                            <span class="estado-badge <?php echo $estado_class; ?>">
                                                <?php echo $lote['estado']; ?>
                                            </span>
                                        </td>
                                       <td>
                                            <div style="display: flex; gap: 5px; align-items: center; flex-wrap: wrap;">
                                                <!-- BOTÓN VER CLIENTE (OJO) -->
                                                <button class="btn-ver-cliente" 
                                                        onclick="verCliente('<?php echo $lote['manzana']; ?>', '<?php echo $lote['lote']; ?>')"
                                                        title="Ver información del cliente">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <!-- BOTONES DE ESTADO ORIGINALES -->
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-success btn-status cambiar-estado" data-estado="Libre">
                                                        <i class="fas fa-check-circle"></i> Libre
                                                    </button>
                                                    <button class="btn btn-sm btn-warning btn-status cambiar-estado" data-estado="Reservado">
                                                        <i class="fas fa-clock"></i> Reservar
                                                    </button>
                                                    <button class="btn btn-sm btn-info btn-status cambiar-estado" data-estado="Financiamiento">
                                                        <i class="fas fa-credit-card"></i> Financiar
                                                    </button>
                                                    <button class="btn btn-sm btn-danger btn-status cambiar-estado" data-estado="Vendido">
                                                        <i class="fas fa-dollar-sign"></i> Vender
                                                    </button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="container dashboard-container">
        <h1 class="page-title">
            <i class="fas fa-chart-line me-3"></i>
            Dashboard de Lotes en Tiempo Real
        </h1>

        <!-- Botón de sincronización manual -->
        <div class="text-center">
            <button id="syncBtn" class="btn sync-button">
                <i class="fas fa-sync-alt me-2"></i>
                Sincronizar Ahora
            </button>
        </div>

        <!-- Estado de conexión -->
        <div class="alert alert-custom text-center" id="connectionStatus">
            <span class="status-indicator status-online"></span>
            <strong>En Línea</strong> - Dashboard actualizándose automáticamente cada 5 segundos
        </div>

        <!-- Dashboard Cards -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card card-libre" id="card-libre">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-check-circle status-icon icon-libre"></i>
                        <div class="status-number" id="count-libre">0</div>
                        <p class="status-label">Lotes Libres</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card card-reservado" id="card-reservado">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-clock status-icon icon-reservado"></i>
                        <div class="status-number" id="count-reservado">0</div>
                        <p class="status-label">Lotes Reservados</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card card-financiamiento" id="card-financiamiento">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-credit-card status-icon icon-financiamiento"></i>
                        <div class="status-number" id="count-financiamiento">0</div>
                        <p class="status-label">En Financiamiento</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card card-vendido" id="card-vendido">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-dollar-sign status-icon icon-vendido"></i>
                        <div class="status-number" id="count-vendido">0</div>
                        <p class="status-label">Lotes Vendidos</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen Total -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="dashboard-card">
                    <div class="card-body text-center p-4">
                        <h3 class="mb-3">
                            <i class="fas fa-chart-pie me-2"></i>
                            Resumen Total
                        </h3>
                        <div class="row">
                            <div class="col-md-3">
                                <h4 id="total-lotes" class="text-primary">0</h4>
                                <p class="text-muted mb-0">Total de Lotes</p>
                            </div>
                            <div class="col-md-3">
                                <h4 id="porcentaje-vendidos" class="text-success">0%</h4>
                                <p class="text-muted mb-0">Vendidos</p>
                            </div>
                            <div class="col-md-3">
                                <h4 id="porcentaje-ocupados" class="text-info">0%</h4>
                                <p class="text-muted mb-0">Ocupados</p>
                            </div>
                            <div class="col-md-3">
                                <h4 id="porcentaje-disponibles" class="text-warning">0%</h4>
                                <p class="text-muted mb-0">Disponibles</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Indicador de última actualización -->
        <div class="last-update" id="lastUpdate">
            <i class="fas fa-clock me-2"></i>
            <span id="updateTime">Cargando...</span>
        </div>
    </div>
    <!-- ================================
     MODAL DE INFORMACIÓN DEL CLIENTE
     ================================ -->
<div id="modalClienteInfo" class="cliente-info-modal">
    <div class="cliente-info-content">
        <div class="cliente-info-header">
            <span class="close-cliente-info" onclick="cerrarModalCliente()">&times;</span>
            <h3>
                <i class="fas fa-user-circle"></i>
                Información del Cliente
            </h3>
        </div>
        <div class="cliente-info-body" id="clienteInfoBody">
            <!-- El contenido se cargará dinámicamente -->
        </div>
    </div>
</div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    // Cambiar estado de lote y redirigir a formulario de clientes
    $('.cambiar-estado').click(function() {
        const btn = $(this);
        const fila = btn.closest('tr');
        const id = fila.data('id');
        const estado = btn.data('estado');
        const manzana = fila.find('td:eq(0)').text(); // Obtener manzana de la primera columna
        const lote = fila.find('td:eq(1)').text(); // Obtener lote de la segunda columna
        const precioInicial = fila.find('td:eq(3)').text().replace('S/ ', '').replace(',', ''); // Obtener precio inicial
        
        // Mapear estados de lotes a estados de clientes
        let estadoCliente = '';
        if (estado === 'Vendido') {
            estadoCliente = 'contado';
        } else if (estado === 'Reservado') {
            estadoCliente = 'reservado';
        } else if (estado === 'Financiamiento') {
            estadoCliente = 'financiamiento';
        } else {
            estadoCliente = 'libre'; // Para estado 'Libre'
        }
        
        $.ajax({
            url: 'guindales.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'actualizar_estado',
                id: id,
                estado: estado
            },
            success: function(response) {
                if (response.success) {
                    // Actualizar estado en la tabla
                    const estadoBadge = fila.find('.estado-badge');
                    estadoBadge.removeClass('estado-Libre estado-Reservado estado-Financiamiento estado-Vendido');
                    estadoBadge.addClass('estado-' + estado);
                    estadoBadge.text(estado);
                    
                    // Si el estado es "Libre", simplemente actualizamos la interfaz sin redirigir
                    if (estado === 'Libre') {
                        location.reload(); // Recargar para actualizar contadores
                    } else {
                        // Redirigir al formulario de registro de clientes con los datos del lote
                        window.location.href = 'clientes.php?manzana=' + encodeURIComponent(manzana) + 
                                          '&lote=' + encodeURIComponent(lote) + 
                                          '&estado=' + encodeURIComponent(estadoCliente) +
                                          '&precio=' + encodeURIComponent(precioInicial);
                    }
                } else {
                    alert('Error al actualizar el estado del lote.');
                }
            },
            error: function() {
                alert('Error de conexión.');
            }
        });
    });
    
    // Resto del código existente para filtros y búsqueda
    $('.btn-filtro').click(function() {
        const filtro = $(this).data('filtro');
        
        $.ajax({
            url: 'guindales.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'filtrar',
                estado: filtro
            },
            success: function(lotes) {
                actualizarTabla(lotes);
                vincularEventos(); // Vincular eventos después de actualizar la tabla
            },
            error: function() {
                alert('Error de conexión.');
            }
        });
    });
    
    // Búsqueda de lotes
    $('#busqueda').on('keyup', function() {
        const busqueda = $(this).val();
        
        if (busqueda.length > 2 || busqueda.length === 0) {
            $.ajax({
                url: 'guindales.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'buscar',
                    busqueda: busqueda
                },
                success: function(lotes) {
                    actualizarTabla(lotes);
                    vincularEventos(); // Vincular eventos después de actualizar la tabla
                },
                error: function() {
                    alert('Error de conexión.');
                }
            });
        }
    });
    
    // Función para actualizar la tabla con los resultados
     // Función para actualizar la tabla con los resultados
    function actualizarTabla(lotes) {
        const tbody = $('#tabla-lotes tbody');
        tbody.empty();
        
        lotes.forEach(function(lote) {
            const estado_class = "estado-" + lote.estado;
            
            const fila = `
                <tr data-id="${lote.id}">
                    <td>${lote.manzana}</td>
                    <td>${lote.lote}</td>
                    <td>${lote.metraje}</td>
                    <td>S/ ${parseFloat(lote.precio_inicial).toFixed(2)}</td>
                    <td>
                        <span class="estado-badge ${estado_class}">
                            ${lote.estado}
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 5px; align-items: center; flex-wrap: wrap;">
                            <!-- BOTÓN VER CLIENTE (OJO) -->
                            <button class="btn-ver-cliente" 
                                    onclick="verCliente('${lote.manzana}', '${lote.lote}')"
                                    title="Ver información del cliente">
                                <i class="fas fa-eye"></i>
                            </button>
                            
                            <!-- BOTONES DE ESTADO -->
                            <div class="btn-group">
                                <button class="btn btn-sm btn-success btn-status cambiar-estado" data-estado="Libre">
                                    <i class="fas fa-check-circle"></i> Libre
                                </button>
                                <button class="btn btn-sm btn-warning btn-status cambiar-estado" data-estado="Reservado">
                                    <i class="fas fa-clock"></i> Reservar
                                </button>
                                <button class="btn btn-sm btn-info btn-status cambiar-estado" data-estado="Financiamiento">
                                    <i class="fas fa-credit-card"></i> Financiar
                                </button>
                                <button class="btn btn-sm btn-danger btn-status cambiar-estado" data-estado="Vendido">
                                    <i class="fas fa-dollar-sign"></i> Vender
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            `;
            
            tbody.append(fila);
        });
    }
    
    // Función para vincular eventos a los botones después de actualizar la tabla
    function vincularEventos() {
        $('.cambiar-estado').click(function() {
            const btn = $(this);
            const fila = btn.closest('tr');
            const id = fila.data('id');
            const estado = btn.data('estado');
            const manzana = fila.find('td:eq(0)').text(); // Obtener manzana de la primera columna
            const lote = fila.find('td:eq(1)').text(); // Obtener lote de la segunda columna
            const precioInicial = fila.find('td:eq(3)').text().replace('S/ ', '').replace(',', ''); // Obtener precio inicial
            
            // Mapear estados de lotes a estados de clientes
            let estadoCliente = '';
            if (estado === 'Vendido') {
                estadoCliente = 'contado';
            } else if (estado === 'Reservado') {
                estadoCliente = 'reservado';
            } else if (estado === 'Financiamiento') {
                estadoCliente = 'financiamiento';
            } else {
                estadoCliente = 'libre'; // Para estado 'Libre'
            }
            
            $.ajax({
                url: 'guindales.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'actualizar_estado',
                    id: id,
                    estado: estado
                },
                success: function(response) {
                    if (response.success) {
                        // Actualizar estado en la tabla
                        const estadoBadge = fila.find('.estado-badge');
                        estadoBadge.removeClass('estado-Libre estado-Reservado estado-Financiamiento estado-Vendido');
                        estadoBadge.addClass('estado-' + estado);
                        estadoBadge.text(estado);
                        
                        // Si el estado es "Libre", simplemente actualizamos la interfaz sin redirigir
                        if (estado === 'Libre') {
                            location.reload(); // Recargar para actualizar contadores
                        } else {
                            // Redirigir al formulario de registro de clientes con los datos del lote
                            window.location.href = 'clientes.php?manzana=' + encodeURIComponent(manzana) + 
                                              '&lote=' + encodeURIComponent(lote) + 
                                              '&estado=' + encodeURIComponent(estadoCliente) +
                                              '&precio=' + encodeURIComponent(precioInicial);
                        }
                    } else {
                        alert('Error al actualizar el estado del lote.');
                    }
                },
                error: function() {
                    alert('Error de conexión.');
                }
            });
        });
    }
});
 let previousCounts = {};
        let updateInterval;
        let isOnline = true;

        $(document).ready(function() {
            // Cargar datos iniciales
            actualizarDashboard();
            
            // Configurar actualización automática cada 5 segundos
            updateInterval = setInterval(actualizarDashboard, 5000);
            
            // Botón de sincronización manual
            $('#syncBtn').click(function() {
                sincronizarTodos();
            });
        });

        function actualizarDashboard() {
            $.ajax({
                url: 'guindales.php',
                type: 'POST',
                dataType: 'json',
                data: { action: 'obtener_conteo' },
                timeout: 10000,
                success: function(response) {
                    if (response.success) {
                        actualizarContadores(response.conteo);
                        actualizarResumen(response.conteo, response.total);
                        actualizarUltimaActualizacion(response.timestamp);
                        
                        // Marcar como en línea
                        if (!isOnline) {
                            marcarOnline();
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error al actualizar dashboard:', error);
                    marcarOffline();
                }
            });
        }

        function actualizarContadores(conteo) {
            // Lista de estados para iterar
            const estados = ['libre', 'reservado', 'financiamiento', 'vendido'];
            
            estados.forEach(function(estado) {
                const estadoCapitalized = estado.charAt(0).toUpperCase() + estado.slice(1);
                const nuevoValor = conteo[estadoCapitalized] || 0;
                const valorAnterior = previousCounts[estadoCapitalized] || 0;
                
                // Actualizar el número en pantalla
                $(`#count-${estado}`).text(nuevoValor);
                
                // Animar si hay cambio
                if (valorAnterior !== nuevoValor && valorAnterior !== undefined) {
                    $(`#card-${estado}`).addClass('status-change');
                    setTimeout(function() {
                        $(`#card-${estado}`).removeClass('status-change');
                    }, 600);
                    
                    // Log del cambio
                    console.log(`📊 ${estadoCapitalized}: ${valorAnterior} → ${nuevoValor}`);
                }
            });
            
            // Guardar valores actuales para la próxima comparación
            previousCounts = { ...conteo };
        }

        function actualizarResumen(conteo, total) {
            const vendidos = conteo.Vendido || 0;
            const ocupados = (conteo.Reservado || 0) + (conteo.Financiamiento || 0) + vendidos;
            const disponibles = conteo.Libre || 0;
            
            $('#total-lotes').text(total);
            
            if (total > 0) {
                $('#porcentaje-vendidos').text(Math.round((vendidos / total) * 100) + '%');
                $('#porcentaje-ocupados').text(Math.round((ocupados / total) * 100) + '%');
                $('#porcentaje-disponibles').text(Math.round((disponibles / total) * 100) + '%');
            } else {
                $('#porcentaje-vendidos, #porcentaje-ocupados, #porcentaje-disponibles').text('0%');
            }
        }

        function actualizarUltimaActualizacion(timestamp) {
            const fecha = new Date(timestamp);
            const ahora = new Date();
            const diferencia = Math.floor((ahora - fecha) / 1000);
            
            let textoActualizacion;
            if (diferencia < 60) {
                textoActualizacion = `Actualizado hace ${diferencia} segundos`;
            } else if (diferencia < 3600) {
                textoActualizacion = `Actualizado hace ${Math.floor(diferencia / 60)} minutos`;
            } else {
                textoActualizacion = `Actualizado: ${fecha.toLocaleTimeString()}`;
            }
            
            $('#updateTime').text(textoActualizacion);
        }

        function sincronizarTodos() {
            const $btn = $('#syncBtn');
            const textoOriginal = $btn.html();
            
            $btn.prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin me-2"></i>Sincronizando...');
            
            $.ajax({
                url: 'guindales.php',
                type: 'POST',
                dataType: 'json',
                data: { action: 'sincronizar_todos' },
                success: function(response) {
                    if (response.success) {
                        actualizarContadores(response.conteo_actualizado);
                        actualizarResumen(response.conteo_actualizado, Object.values(response.conteo_actualizado).reduce((a, b) => a + b, 0));
                        
                        // Mostrar mensaje de éxito
                        mostrarNotificacion('success', `✅ ${response.mensaje}`);
                    } else {
                        mostrarNotificacion('error', '❌ Error al sincronizar');
                    }
                },
                error: function() {
                    mostrarNotificacion('error', '❌ Error de conexión al sincronizar');
                },
                complete: function() {
                    setTimeout(function() {
                        $btn.prop('disabled', false).html(textoOriginal);
                    }, 1000);
                }
            });
        }

        function marcarOnline() {
            isOnline = true;
            $('#connectionStatus')
                .removeClass('alert-danger')
                .addClass('alert-success')
                .html('<span class="status-indicator status-online"></span><strong>En Línea</strong> - Dashboard actualizándose automáticamente cada 5 segundos');
        }

        function marcarOffline() {
            isOnline = false;
            $('#connectionStatus')
                .removeClass('alert-success')
                .addClass('alert-danger')
                .html('<span class="status-indicator status-offline"></span><strong>Sin Conexión</strong> - Reintentando conexión...');
        }

        function mostrarNotificacion(tipo, mensaje) {
            const alertClass = tipo === 'success' ? 'alert-success' : 'alert-danger';
            const notificacion = $(`
                <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                     style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                    ${mensaje}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            
            $('body').append(notificacion);
            
            // Auto-remover después de 5 segundos
            setTimeout(function() {
                notificacion.alert('close');
            }, 5000);
        }

        // Limpiar interval al salir de la página
        window.addEventListener('beforeunload', function() {
            if (updateInterval) {
                clearInterval(updateInterval);
            }
        });

        // Pausar actualizaciones cuando la pestaña no está visible
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                if (updateInterval) {
                    clearInterval(updateInterval);
                }
            } else {
                // Reanudar actualizaciones cuando la pestaña vuelve a ser visible
                actualizarDashboard(); // Actualización inmediata
                updateInterval = setInterval(actualizarDashboard, 5000);
            }
        });
        // ========================================
// FUNCIONES PARA VER INFORMACIÓN DEL CLIENTE
// ========================================

// Función para ver información del cliente
function verCliente(manzana, lote) {
    // Mostrar modal con loading
    const modal = document.getElementById('modalClienteInfo');
    const body = document.getElementById('clienteInfoBody');
    
    body.innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin fa-3x" style="color: #667eea;"></i>
            <p style="margin-top: 20px; color: #666;">Cargando información...</p>
        </div>
    `;
    
    modal.style.display = 'block';
    
    // Hacer petición AJAX
    $.ajax({
        url: 'guindales.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'obtener_cliente_lote',
            manzana: manzana,
            lote: lote
        },
        success: function(response) {
            if (response.success && response.cliente) {
                const cliente = response.cliente;
                
                // Determinar el color del estado
                let estadoColor = '#667eea';
                if (cliente.estado === 'reservado') estadoColor = '#ffc107';
                else if (cliente.estado === 'financiamiento') estadoColor = '#17a2b8';
                else if (cliente.estado === 'contado') estadoColor = '#28a745';
                
                body.innerHTML = `
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-map-marker-alt"></i> Ubicación del Lote
                        </div>
                        <div class="info-value">
                            Manzana ${manzana} - Lote ${lote}
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-user"></i> Nombre Completo
                        </div>
                        <div class="info-value">
                            ${cliente.nombres} ${cliente.apellidos}
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-id-card"></i> DNI
                        </div>
                        <div class="info-value">
                            ${cliente.dni}
                        </div>
                    </div>
                    
                    ${cliente.telefono ? `
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-phone"></i> Teléfono
                        </div>
                        <div class="info-value">
                            ${cliente.telefono}
                        </div>
                    </div>
                    ` : ''}
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-flag"></i> Estado
                        </div>
                        <div class="info-value">
                            <span style="
                                background-color: ${estadoColor}; 
                                color: white; 
                                padding: 5px 15px; 
                                border-radius: 20px;
                                font-size: 0.9rem;
                                text-transform: uppercase;
                                font-weight: 600;
                            ">
                                ${cliente.estado}
                            </span>
                        </div>
                    </div>
                `;
            } else {
                body.innerHTML = `
                    <div class="no-cliente-info">
                        <i class="fas fa-user-slash"></i>
                        <h4 style="color: #666; margin-top: 15px;">Lote Disponible</h4>
                        <p style="color: #999; margin-top: 10px;">
                            ${response.message || 'No hay cliente asignado a este lote'}
                        </p>
                        <p style="color: #667eea; font-weight: 600; margin-top: 15px;">
                            Manzana ${manzana} - Lote ${lote}
                        </p>
                    </div>
                `;
            }
        },
        error: function() {
            body.innerHTML = `
                <div class="no-cliente-info">
                    <i class="fas fa-exclamation-triangle" style="color: #dc3545;"></i>
                    <h4 style="color: #dc3545; margin-top: 15px;">Error</h4>
                    <p style="color: #666; margin-top: 10px;">
                        No se pudo cargar la información del cliente
                    </p>
                </div>
            `;
        }
    });
}

// Función para cerrar el modal
function cerrarModalCliente() {
    document.getElementById('modalClienteInfo').style.display = 'none';
}

// Cerrar modal al hacer clic fuera de él
window.onclick = function(event) {
    const modal = document.getElementById('modalClienteInfo');
    if (event.target === modal) {
        cerrarModalCliente();
    }
}
const botonMenu = document.getElementById('boton_menu');
const navPrincipal = document.getElementById('nav_principal');
const overlayMenu = document.getElementById('overlay_menu');

// ✅ SOLUCIÓN: Verificar que los elementos existan antes de agregar eventos
if (botonMenu) {
    botonMenu.addEventListener('click', () => {
        botonMenu.classList.toggle('activo');
        if (navPrincipal) {
            navPrincipal.classList.toggle('menu_visible');
        }
        if (overlayMenu) {
            overlayMenu.classList.toggle('visible');
        }
        if (navPrincipal) {
            document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
        }
    });
}

if (overlayMenu) {
    overlayMenu.addEventListener('click', () => {
        if (botonMenu) {
            botonMenu.classList.remove('activo');
        }
        if (navPrincipal) {
            navPrincipal.classList.remove('menu_visible');
        }
        overlayMenu.classList.remove('visible');
        document.body.style.overflow = '';
    });
}
    
    // Efecto de scroll
    const headerPrincipal = document.getElementById('header_principal');
    const logoImg = document.getElementById('logo_img');
    
    window.addEventListener('scroll', () => {
      if (window.scrollY > 30) {
        headerPrincipal.classList.add('scrolled');
      } else {
        headerPrincipal.classList.remove('scrolled');
      }
    });
    
    // Navegación activa
    const enlaces = document.querySelectorAll('.encantador_enlace');
    
    enlaces.forEach(enlace => {
      enlace.addEventListener('click', (e) => {
        
        // Remover clase activo de todos los enlaces
        enlaces.forEach(link => {
          link.classList.remove('activo');
        });
        
        // Agregar clase activo al enlace clickeado
        enlace.classList.add('activo');
        
        // Cerrar menú móvil si está abierto
        if (navPrincipal.classList.contains('menu_visible')) {
          botonMenu.classList.remove('activo');
          navPrincipal.classList.remove('menu_visible');
          overlayMenu.classList.remove('visible');
          document.body.style.overflow = '';
        }
      });
    });
    
    // Efecto hover mejorado
    enlaces.forEach(enlace => {
      enlace.addEventListener('mouseenter', () => {
        enlaces.forEach(otroEnlace => {
          if (otroEnlace !== enlace) {
            otroEnlace.style.opacity = '0.7';
          }
        });
      });
      
      enlace.addEventListener('mouseleave', () => {
        enlaces.forEach(otroEnlace => {
          otroEnlace.style.opacity = '1';
        });
      });
    });
</script>
</body>
</html>