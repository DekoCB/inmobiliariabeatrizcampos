<?php
$servername = "localhost";
    $username = "u188616411_prueba2";
    $password = "Prueba2_2025@";
    $dbname = "u188616411_prueba2";
// Conexión a la base de datos
function conectarDB() {
    global $servername, $username, $password, $dbname;
    
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    return $conn;
}

// NUEVA FUNCIÓN: Sincronizar estado de lote basado en pagos de clientes
function sincronizarEstadoLote($manzana, $lote, $conn) {
    try {
        // Obtener todos los clientes de este lote específico
        $stmtClientes = $conn->prepare("
            SELECT id, dni, precio_lote, total_pagado, estado, cuota_mensual
            FROM clientes 
            WHERE manzana = ? AND lote = ?
            ORDER BY fecha_registro DESC
        ");
        
        $stmtClientes->bind_param("ss", $manzana, $lote);
        $stmtClientes->execute();
        $resultClientes = $stmtClientes->get_result();
        
        if ($resultClientes->num_rows == 0) {
            // No hay clientes para este lote, debe estar Libre
            $nuevoEstado = 'Libre';
        } else {
            // Analizar el estado de los clientes
            $clienteActivo = $resultClientes->fetch_assoc(); // Tomar el más reciente
            
            $precioLote = floatval($clienteActivo['precio_lote']);
            $totalPagado = floatval($clienteActivo['total_pagado']);
            $estadoCliente = strtolower(trim($clienteActivo['estado']));
            
            // 🎯 LÓGICA DE SINCRONIZACIÓN
            if ($totalPagado >= $precioLote) {
                // Cliente pagó completamente = Lote VENDIDO
                $nuevoEstado = 'Vendido';
            } else {
                // Cliente no ha pagado completamente, determinar por estado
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
                    default:
                        // Si hay cliente pero estado incierto, considerar reservado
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
            ['A', 1, 106.02, 27700.00],
            ['A', 2, 105.75, 27700.00],
            ['A', 3, 105.65, 27700.00],
            ['A', 4, 105.37, 27700.00],
            ['A', 5, 105.7, 25500.00],
            ['A', 6, 106.17, 25500.00],
            ['A', 7, 106.7, 25500.00],
            ['A', 8, 105.38, 24400.00],
            ['A', 9, 104.36, 24400.00],
            ['A', 10, 118.06, 22200.00],
            ['A', 11, 116.48, 22200.00],

            // Manzana B
            ['B', 1, 103.35, 27700.00],
            ['B', 2, 103.6, 27700.00],
            ['B', 3, 103.11, 27700.00],
            ['B', 4, 103.26, 27700.00],
            ['B', 5, 103.04, 25500.00],
            ['B', 6, 103.38, 25500.00],
            ['B', 7, 103.79, 24400.00],
            ['B', 8, 103.87, 24400.00],
            ['B', 9, 103.71, 22200.00],
            ['B', 10, 101.53, 22200.00]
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
        #dni.loading {
    background-image: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 50 50"><circle cx="25" cy="25" r="20" fill="none" stroke="%23007bff" stroke-width="3" stroke-dasharray="31.416" stroke-dashoffset="31.416"><animate attributeName="stroke-dasharray" dur="1.5s" values="0 31.416;15.708 15.708;0 31.416" repeatCount="indefinite"/><animate attributeName="stroke-dashoffset" dur="1.5s" values="0;-15.708;-31.416" repeatCount="indefinite"/></circle></svg>');
    background-repeat: no-repeat;
    background-position: right 12px center;
    background-size: 18px 18px;
    padding-right: 40px !important;
    background-color: #f8f9fa;
}

/* Campos autocompletados */
.campo-autocompletado {
    background-color: #d4edda !important;
    border-color: #28a745 !important;
    box-shadow: 0 0 0 0.15rem rgba(40, 167, 69, 0.25) !important;
    transition: all 0.4s ease;
}

.campo-autocompletado.enfoque-autocompletado {
    background-color: #ffffff !important;
    border-color: #28a745 !important;
    box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.35) !important;
}

/* Animación de pulsación para campos recién completados */
.pulsacion {
    animation: pulseVerde 1s ease-out;
}

@keyframes pulseVerde {
    0% { 
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); 
    }
    50% {
        transform: scale(1.02);
    }
    70% { 
        box-shadow: 0 0 0 8px rgba(40, 167, 69, 0); 
    }
    100% { 
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); 
    }
}

/* DNI completo */
.dni-completo {
    border-color: #17a2b8 !important;
    background-color: #f0f9ff;
}

/* Mensajes de DNI */
.mensaje-dni {
    animation: slideDownFade 0.4s ease-out;
    border-radius: 0.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

@keyframes slideDownFade {
    from {
        opacity: 0;
        transform: translateY(-15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Mejorar apariencia del campo DNI */
#dni {
    font-family: 'Courier New', monospace;
    font-weight: 500;
    letter-spacing: 0.5px;
    font-size: 1.1rem;
}

/* Responsive */
@media (max-width: 768px) {
    #dni.loading {
        background-size: 16px 16px;
        padding-right: 35px !important;
    }
    
    .mensaje-dni {
        font-size: 0.85rem;
    }
}

/* Hover effects */
.campo-autocompletado:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.15) !important;
}

/* Estados del formulario */
.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.campo-autocompletado:focus {
    border-color: #28a745 !important;
    box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.35) !important;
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
              <a href="prueba2.php" class="encantador_enlace ">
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
  <a href="prueba2lotes.php" class="encantador_enlace activo"  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="prueba2cliente.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="prueba2cobranza.php" class="encantador_enlace">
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
              <a href="prueba2aingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="prueba2egresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="prueba2flujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="prueba2documento.php" class="encantador_enlace  ">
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
                                            <div class="btn-group flex-nowrap">
                                                <button class="btn btn-sm btn-success btn-status cambiar-estado" data-estado="Libre" title="Libre">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                                <button class="btn btn-sm btn-warning btn-status cambiar-estado" data-estado="Reservado" title="Reservar">
                                                    <i class="fas fa-clock"></i>
                                                </button>
                                                <button class="btn btn-sm btn-info btn-status cambiar-estado" data-estado="Financiamiento" title="Financiar">
                                                    <i class="fas fa-credit-card"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger btn-status cambiar-estado" data-estado="Vendido" title="Vender">
                                                    <i class="fas fa-dollar-sign"></i>
                                                </button>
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
            url: 'prueba2lotes.php',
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
                        window.location.href = 'prueba2cliente.php?manzana=' + encodeURIComponent(manzana) + 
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
            url: 'prueba2lotes.php',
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
                url: 'prueba2lotes.php',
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
                        <div class="btn-group flex-nowrap">
                            <button class="btn btn-sm btn-success btn-status cambiar-estado" data-estado="Libre" title="Libre">
                                <i class="fas fa-check-circle"></i>
                            </button>
                            <button class="btn btn-sm btn-warning btn-status cambiar-estado" data-estado="Reservado" title="Reservar">
                                <i class="fas fa-clock"></i>
                            </button>
                            <button class="btn btn-sm btn-info btn-status cambiar-estado" data-estado="Financiamiento" title="Financiar">
                                <i class="fas fa-credit-card"></i>
                            </button>
                            <button class="btn btn-sm btn-danger btn-status cambiar-estado" data-estado="Vendido" title="Vender">
                                <i class="fas fa-dollar-sign"></i>
                            </button>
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
                url: 'prueba2lotes.php',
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
                            window.location.href = 'prueba2cliente.php?manzana=' + encodeURIComponent(manzana) + 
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
                url: 'prueba2lotes.php',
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
                url: 'prueba2lotes.php',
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
        $(document).ready(function() {
    // Autocompletado por DNI - Adaptado a tu formulario
    $('#dni').on('blur', function() {
        const dni = $(this).val().trim();
        
        // Validar que el DNI tenga 8 dígitos
        if (dni.length === 8 && /^\d{8}$/.test(dni)) {
            buscarClientePorDNI(dni);
        }
    });
    
    // También buscar al presionar Enter en el campo DNI
    $('#dni').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            e.preventDefault(); // Evitar envío del formulario
            const dni = $(this).val().trim();
            if (dni.length === 8 && /^\d{8}$/.test(dni)) {
                buscarClientePorDNI(dni);
            }
        }
    });
    
    function buscarClientePorDNI(dni) {
        // Mostrar indicador de carga
        $('#dni').addClass('loading');
        $('.mensaje-dni').remove(); // Remover mensajes anteriores
        
        $.ajax({
            url: 'prueba2cliente.php', // Ajusta según el nombre de tu archivo PHP
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'buscar_cliente_dni',
                dni: dni
            },
            success: function(response) {
                $('#dni').removeClass('loading');
                
                if (response.success) {
                    if (response.existe) {
                        // Cliente encontrado, completar los campos
                        const cliente = response.cliente;
                        
                        $('#nombres').val(cliente.nombres || '');
                        $('#apellidos').val(cliente.apellidos || '');
                        $('#telefono').val(cliente.telefono || '');
                        $('#direccion').val(cliente.direccion || '');
                        
                        // Mostrar mensaje de éxito
                        mostrarMensajeDNI('success', '✅ Datos del cliente cargados automáticamente');
                        
                        // Resaltar campos completados con animación
                        $('#nombres, #apellidos, #telefono, #direccion').addClass('campo-autocompletado pulsacion');
                        
                        // Remover la animación después de 1 segundo
                        setTimeout(function() {
                            $('#nombres, #apellidos, #telefono, #direccion').removeClass('pulsacion');
                        }, 1000);
                        
                        // Enfocar el campo de manzana si está vacío
                        if (!$('#manzana').val()) {
                            $('#manzana').focus();
                        }
                        
                    } else {
                        // DNI no encontrado, limpiar campos y mostrar mensaje
                        limpiarCamposCliente();
                        mostrarMensajeDNI('info', 'ℹ️ DNI no encontrado. Complete los datos del cliente.');
                        
                        // Enfocar el campo de nombres para continuar
                        $('#nombres').focus();
                    }
                } else {
                    // Error en la búsqueda
                    mostrarMensajeDNI('error', '❌ Error al buscar cliente: ' + (response.error || 'Error desconocido'));
                }
            },
            error: function(xhr, status, error) {
                $('#dni').removeClass('loading');
                mostrarMensajeDNI('error', '❌ Error de conexión al buscar cliente');
                console.error('Error AJAX:', error);
            }
        });
    }
    
    function limpiarCamposCliente() {
        // Solo limpiar los campos que se autocompletan
        $('#nombres, #apellidos, #telefono, #direccion').val('').removeClass('campo-autocompletado');
    }
    
    function mostrarMensajeDNI(tipo, mensaje) {
        // Remover mensaje anterior
        $('.mensaje-dni').remove();
        
        let alertClass = '';
        switch(tipo) {
            case 'success':
                alertClass = 'alert-success';
                break;
            case 'error':
                alertClass = 'alert-danger';
                break;
            case 'info':
                alertClass = 'alert-info';
                break;
            default:
                alertClass = 'alert-secondary';
        }
        
        const mensajeHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show mt-2 mensaje-dni" role="alert">
                <small><strong>${mensaje}</strong></small>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        // Insertar el mensaje después del campo DNI
        $('#dni').closest('.col-md-6').append(mensajeHTML);
        
        // Auto-remover después de 7 segundos
        setTimeout(function() {
            $('.mensaje-dni').fadeOut(500, function() {
                $(this).remove();
            });
        }, 7000);
    }
    
    // Remover resaltado cuando el usuario empiece a escribir manualmente
    $('#nombres, #apellidos, #telefono, #direccion').on('input', function() {
        $(this).removeClass('campo-autocompletado');
    });
    
    // Validar DNI mientras se escribe
    $('#dni').on('input', function() {
        const dni = $(this).val();
        
        // Solo permitir números y máximo 8 dígitos
        const dniLimpio = dni.replace(/\D/g, '').substring(0, 8);
        
        if (dni !== dniLimpio) {
            $(this).val(dniLimpio);
        }
        
        // Limpiar campos y mensaje si el DNI es modificado
        if (dniLimpio.length < 8) {
            $('.mensaje-dni').fadeOut(300, function() { $(this).remove(); });
            $('#nombres, #apellidos, #telefono, #direccion').removeClass('campo-autocompletado');
        }
        
        // Validación visual del DNI
        if (dniLimpio.length === 8) {
            $(this).addClass('dni-completo');
        } else {
            $(this).removeClass('dni-completo');
        }
    });
    
    // Efecto visual al enfocar campos autocompletados
    $('#nombres, #apellidos, #telefono, #direccion').on('focus', function() {
        if ($(this).hasClass('campo-autocompletado')) {
            $(this).addClass('enfoque-autocompletado');
        }
    }).on('blur', function() {
        $(this).removeClass('enfoque-autocompletado');
    });
});
</script>
</body>
</html>