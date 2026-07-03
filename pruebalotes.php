<?php
$servername = "localhost";
$username = "u188616411_prueba";
$password = "AHJB231S-a";
$dbname = "u188616411_prueba";

// Conexión a la base de datos
function conectarDB() {
    global $servername, $username, $password, $dbname;
    
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    return $conn;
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
    
    // Crear tabla lotes si no existe
    $sql = "CREATE TABLE IF NOT EXISTS lotes (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        manzana VARCHAR(5) NOT NULL,
        lote INT(11) NOT NULL,
        metraje DECIMAL(10,2) NOT NULL,
        precio_inicial DECIMAL(10,2) NOT NULL,
        estado ENUM('Libre', 'Reservado', 'Vendido') DEFAULT 'Libre',
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) !== TRUE) {
        die("Error al crear la tabla: " . $conn->error);
    }
    
    // Verificar si la tabla está vacía
    $result = $conn->query("SELECT COUNT(*) as total FROM lotes");
    $row = $result->fetch_assoc();
    
    // Si está vacía, insertar datos iniciales
    if ($row['total'] == 0) {
        $datos = [
          // Manzana A
          ['A', 1, 105.94, 9500.00],
          ['A', 2, 105.94, 12000.00],
          ['A', 3, 105.94, 10800.00],
          ['A', 4, 105.94, 12000.00],
          ['A', 5, 105.94, 0.00], // Sin precio definido
          ['A', 6, 105.94, 10000.00],
          ['A', 7, 105.94, 10000.00],
          ['A', 8, 105.94, 9500.00],
          ['A', 9, 105.94, 95000.00],
          ['A', 10, 105.94, 9500.00],
          ['A', 11, 105.94, 9500.00],
          ['A', 12, 105.94, 10000.00],
          ['A', 13, 105.94, 10000.00],
          ['A', 14, 105.94, 0.00], // Sin precio definido
          ['A', 15, 105.94, 9000.00],
          ['A', 16, 105.94, 9000.00],
          ['A', 17, 105.94, 7000.00],
          ['A', 18, 105.94, 9500.00],
          
          // Manzana B
          ['B', 1, 100.64, 12000.00],
          ['B', 2, 100.58, 12000.00],
          ['B', 3, 100.58, 9500.00],
          ['B', 4, 100.58, 9500.00],
          ['B', 5, 100.58, 9500.00],
          ['B', 6, 100.58, 10400.00],
          ['B', 7, 100.58, 0.00], // Sin precio definido
          ['B', 8, 100.58, 0.00], // Sin precio definido
          ['B', 9, 100.00, 7500.00],
          ['B', 10, 101.16, 7500.00],
          ['B', 11, 100.58, 7000.00],
          ['B', 12, 100.58, 7000.00],
          ['B', 13, 100.58, 0.00], // Sin precio definido
          ['B', 14, 100.58, 9500.00],
          ['B', 15, 100.58, 9500.00],
          ['B', 16, 100.58, 9500.00],
          ['B', 17, 100.58, 7000.00],
          ['B', 18, 100.64, 0.00], // Sin precio definido
          
          // Manzana C
          ['C', 1, 102.73, 0.00], // Sin precio definido
          ['C', 2, 102.73, 9500.00],
          ['C', 3, 102.73, 0.00], // Sin precio definido
          ['C', 4, 102.73, 9500.00],
          ['C', 5, 102.73, 10000.00],
          ['C', 6, 102.73, 1000.00],
          ['C', 7, 102.73, 10500.00],
          ['C', 8, 102.73, 10000.00],
          ['C', 9, 102.73, 7500.00],
          ['C', 10, 102.74, 0.00], // Sin precio definido
          ['C', 11, 102.74, 10500.00],
          ['C', 12, 102.74, 10500.00],
          ['C', 13, 102.74, 10000.00],
          ['C', 14, 102.74, 10000.00],
          ['C', 15, 102.74, 9500.00],
          ['C', 16, 102.74, 0.00], // Sin precio definido
          ['C', 17, 102.74, 9500.00],
          ['C', 18, 102.82, 8500.00],
          
          // Manzana D
          ['D', 1, 115.00, 12000.00],
          ['D', 2, 115.24, 12000.00],
          
          // Manzana E
          ['E', 5, 109.49, 10000.00],
          ['E', 6, 109.49, 8000.00],
          ['E', 7, 109.49, 9500.00],
          ['E', 8, 109.52, 8000.00],
          
          // Manzana F
          ['F', 1, 104.77, 10000.00],
          ['F', 2, 100.00, 9000.00],
          ['F', 3, 104.77, 7000.00],
          ['F', 4, 104.77, 7000.00],
          ['F', 5, 104.77, 9000.00],
          ['F', 6, 104.81, 9000.00],
          ['F', 7, 104.77, 7000.00],
          ['F', 8, 104.77, 7000.00],
          ['F', 9, 100.00, 7000.00],
          ['F', 10, 90.00, 9000.00],
          
          // Manzana G
          ['G', 1, 100.00, 10000.00],
          ['G', 2, 96.39, 12500.00],
          ['G', 3, 95.77, 12000.00],
          ['G', 4, 92.47, 10000.00],
          
          // Manzana H
          ['H', 1, 102.08, 10000.00],
          ['H', 2, 100.00, 10000.00],
          ['H', 3, 100.00, 10000.00],
          ['H', 4, 106.21, 10000.00],
          ['H', 5, 100.00, 7000.00],
          ['H', 6, 100.00, 7000.00],
          ['H', 7, 106.21, 7000.00],
          ['H', 8, 101.07, 14200.00],
          
          // Manzana I
          ['I', 1, 230.80, 18000.00],
          ['I', 2, 115.40, 8000.00],
          ['I', 3, 115.40, 7000.00],
          ['I', 4, 111.75, 10000.00],
          ['I', 5, 115.40, 9000.00],
          ['I', 6, 115.80, 9000.00],
          
          // Manzana J
          ['J', 1, 108.54, 9000.00],
          ['J', 2, 108.54, 9000.00],
          ['J', 3, 115.40, 9500.00],
          ['J', 4, 108.55, 9500.00],
          ['J', 5, 108.55, 9000.00],
          
          // Manzana K
          ['K', 1, 101.40, 10000.00],
          ['K', 2, 101.40, 10000.00],
          ['K', 3, 94.30, 9000.00],
          ['K', 4, 91.41, 10500.00],
          ['K', 5, 92.16, 10000.00],
          
          // Manzana L
          ['L', 1, 100.00, 10000.00],
          ['L', 2, 105.42, 10000.00],
          ['L', 3, 105.42, 7000.00],
          ['L', 4, 105.42, 7000.00],
          ['L', 5, 102.71, 9000.00],
          ['L', 6, 102.71, 7000.00],
          ['L', 7, 100.00, 7500.00],
          ['L', 8, 90.00, 7500.00],
          ['L', 9, 102.71, 12000.00],
          ['L', 10, 108.62, 6680.00],
          ['L', 11, 108.62, 6650.00],
          ['L', 12, 100.29, 8800.00],
          ['L', 13, 100.29, 8800.00],
          ['L', 14, 83.28, 11000.00],
          ['L', 15, 100.29, 8800.00],
          ['L', 16, 102.71, 8800.00],
          ['L', 17, 102.71, 8800.00],
          ['L', 18, 102.71, 8000.00],
          ['L', 19, 102.71, 6670.00],
          ['L', 20, 102.71, 12000.00],
          ['L', 21, 102.71, 8000.00],
          ['L', 22, 100.00, 7500.00],
          ['L', 23, 105.42, 7500.00],
          ['L', 24, 102.71, 10000.00],
          ['L', 25, 102.71, 10000.00],
          ['L', 26, 102.71, 8000.00],
          ['L', 27, 102.71, 7000.00],
          ['L', 28, 102.71, 9000.00],
          
          // Manzana M
          ['M', 1, 108.62, 14000.00],
          ['M', 2, 108.62, 7000.00],
          ['M', 3, 108.62, 11000.00],
          ['M', 4, 108.62, 0.00], // Sin precio definido
          ['M', 5, 108.62, 7000.00],
          ['M', 6, 100.00, 7000.00],
          ['M', 7, 90.00, 0.00], // Sin precio definido
          ['M', 8, 110.00, 9000.00],
          ['M', 9, 110.00, 8000.00],
          ['M', 10, 108.62, 7000.00],
          ['M', 11, 108.62, 11000.00],
          ['M', 12, 108.62, 7000.00],
          ['M', 13, 116.65, 12000.00],
          ['M', 14, 118.44, 10000.00],
          ['M', 15, 90.30, 9000.00],
          ['M', 16, 102.71, 9000.00],
          ['M', 17, 102.71, 11500.00],
          ['M', 18, 102.71, 11500.00],
          ['M', 19, 107.24, 8000.00],
          ['M', 20, 107.24, 9000.00],
          ['M', 21, 108.62, 9000.00],
          ['M', 22, 100.00, 7000.00],
          ['M', 23, 134.48, 7000.00],
          ['M', 24, 108.62, 7000.00],
          ['M', 25, 108.62, 7000.00],
          ['M', 26, 115.00, 12000.00],
          ['M', 27, 102.24, 12000.00],
          
          // Manzana N
          ['N', 1, 107.08, 11000.00],
          ['N', 2, 107.08, 11000.00],
          ['N', 3, 107.08, 11000.00],
          ['N', 4, 107.08, 7000.00],
          ['N', 5, 107.08, 13000.00],
          ['N', 6, 107.08, 10000.00],
          ['N', 7, 107.08, 7500.00],
          ['N', 8, 107.08, 7000.00],
          ['N', 9, 107.08, 8000.00],
          ['N', 10, 107.08, 9000.00],
          ['N', 11, 107.08, 8000.00],
          ['N', 12, 107.08, 8000.00],
          ['N', 13, 107.08, 11000.00],
          ['N', 14, 107.08, 10000.00],
          ['N', 15, 85.74, 10500.00]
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

function actualizarEstadoLote($id, $estado) {
    $conn = conectarDB();
    $sql = "UPDATE lotes SET estado = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $estado, $id);
    $resultado = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $resultado;
}

function contarLotesPorEstado() {
    $conn = conectarDB();
    $sql = "SELECT estado, COUNT(*) as total FROM lotes GROUP BY estado";
    $result = $conn->query($sql);
    
    $conteo = [
        'Libre' => 0,
        'Reservado' => 0,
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

// Manejar solicitudes AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'actualizar_estado') {
            $id = $_POST['id'];
            $estado = $_POST['estado'];
            
            $resultado = actualizarEstadoLote($id, $estado);
            echo json_encode(['success' => $resultado]);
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
    }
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
              <a href="pruebadash.php" class="encantador_enlace ">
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
  <a href="pruebalotes.php" class="encantador_enlace activo "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="pruebaclientes.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="pruebacobranza.php" class="encantador_enlace">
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
              <a href="pruebaingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="pruebaflujo_caja.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
  <a href="pruebadocumento.php" class="encantador_enlace  ">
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
        } else {
            estadoCliente = 'financiamiento'; // Por defecto para estado 'Libre'
        }
        
        $.ajax({
            url: 'pruebalotes.php',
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
                    estadoBadge.removeClass('estado-Libre estado-Reservado estado-Vendido');
                    estadoBadge.addClass('estado-' + estado);
                    estadoBadge.text(estado);
                    
                    // Si el estado es "Libre", simplemente actualizamos la interfaz sin redirigir
                    if (estado === 'Libre') {
                        location.reload(); // Recargar para actualizar contadores
                    } else {
                        // Redirigir al formulario de registro de clientes con los datos del lote
                        window.location.href = 'pruebaclientes.php?manzana=' + encodeURIComponent(manzana) + 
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
            url: 'pruebalotes.php',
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
                url: 'pruebalotes.php',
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
            } else {
                estadoCliente = 'financiamiento'; // Por defecto para estado 'Libre'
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
                        estadoBadge.removeClass('estado-Libre estado-Reservado estado-Vendido');
                        estadoBadge.addClass('estado-' + estado);
                        estadoBadge.text(estado);
                        
                        // Si el estado es "Libre", simplemente actualizamos la interfaz sin redirigir
                        if (estado === 'Libre') {
                            location.reload(); // Recargar para actualizar contadores
                        } else {
                            // Redirigir al formulario de registro de clientes con los datos del lote
                            window.location.href = 'pruebaclientes.php?manzana=' + encodeURIComponent(manzana) + 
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
    </script>
</body>
</html>