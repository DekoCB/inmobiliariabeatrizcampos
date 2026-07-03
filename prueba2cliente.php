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

// ==========================================
// CONFIGURACIÓN DE CONEXIÓN A BASE DE DATOS
// ==========================================
try {
    $servername = "localhost";
    $username = "u188616411_prueba2";
    $password = "Prueba2_2025@";
    $dbname = "u188616411_prueba2";

    // Crear conexión
    $conn = new mysqli($servername, $username, $password, $dbname);
        
    // Verificar conexión
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }
    
    // Establecer charset
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    if (isset($_POST['action']) && $_POST['action'] === 'buscar_dni') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
        exit;
    }
    $error = "Error de conexión: " . $e->getMessage();
}

// ==========================================
// MANEJO DE BÚSQUEDA POR DNI
// ==========================================
if (isset($_POST['action']) && $_POST['action'] === 'buscar_dni' && isset($_POST['dni'])) {
    header('Content-Type: application/json');
    
    $dni = trim($_POST['dni']);
    $response = ['success' => false, 'message' => '', 'cliente' => null];
    
    try {
        // Validar formato del DNI
        if (!preg_match('/^\d{8}$/', $dni)) {
            throw new Exception('Formato de DNI inválido');
        }
        
        // Buscar el cliente más reciente con ese DNI
        $sql = "SELECT nombres, apellidos, telefono, direccion, dni 
                FROM clientes 
                WHERE dni = ? 
                ORDER BY fecha_registro DESC, id DESC 
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception("Error al preparar la consulta: " . $conn->error);
        }
        
        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cliente = $result->fetch_assoc();
            
            // Limpiar y preparar los datos
            $clienteData = [
                'nombres' => trim($cliente['nombres'] ?? ''),
                'apellidos' => trim($cliente['apellidos'] ?? ''),
                'telefono' => trim($cliente['telefono'] ?? ''),
                'direccion' => trim($cliente['direccion'] ?? ''),
                'dni' => trim($cliente['dni'] ?? '')
            ];
            
            $response['success'] = true;
            $response['message'] = 'Cliente encontrado';
            $response['cliente'] = $clienteData;
            
            error_log("DNI encontrado: " . $dni . " - Cliente: " . $clienteData['nombres'] . " " . $clienteData['apellidos']);
        } else {
            $response['message'] = 'DNI no encontrado en registros anteriores';
            error_log("DNI no encontrado: " . $dni);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
        error_log("Error en búsqueda DNI: " . $e->getMessage());
    }
    
    echo json_encode($response);
    exit; // Importante: salir aquí para no mostrar el HTML
}

// ==========================================
// CONFIGURACIÓN DE ROLES Y ASESORES
// ==========================================

/**
 * Define la configuración de asesores y sus permisos
 */
function configurarAsesorSesion() {
    $usuario = strtolower($_SESSION['usuario']);
    
    // Configuración de asesores por usuario
    $configuracion_asesores = [
        'jorge' => [
            'rol' => 'asesor',
            'asesor_nombre' => 'Jorge',
            'puede_ver_todo' => false
        ],
        'asesor1' => [
            'rol' => 'asesor', 
            'asesor_nombre' => 'Jorge',
            'puede_ver_todo' => false
        ],
        'asesor2' => [
            'rol' => 'asesor',
            'asesor_nombre' => 'Rafael',
            'puede_ver_todo' => false
        ],
        'asesor3' => [
            'rol' => 'asesor',
            'asesor_nombre' => 'Albert',
            'puede_ver_todo' => false
        ],
        'alicia' => [
            'rol' => 'supervisor',
            'asesor_nombre' => 'Alicia',
            'puede_ver_todo' => true
        ],
        'max' => [
            'rol' => 'admin',
            'asesor_nombre' => 'Max',
            'puede_ver_todo' => true
        ],
        'MAX' => [
            'rol' => 'admin',
            'asesor_nombre' => 'MAX',
            'puede_ver_todo' => true
        ],
        'yonson' => [
            'rol' => 'admin', 
            'asesor_nombre' => 'Yonson',
            'puede_ver_todo' => true
        ]
    ];
    
    if (isset($configuracion_asesores[$usuario])) {
        $config = $configuracion_asesores[$usuario];
        $_SESSION['rol'] = $config['rol'];
        $_SESSION['asesor_nombre'] = $config['asesor_nombre'];
        $_SESSION['puede_ver_todo'] = $config['puede_ver_todo'];
    } else {
        // Usuario no configurado, asignar valores por defecto
        $_SESSION['rol'] = 'asesor';
        $_SESSION['asesor_nombre'] = ucfirst($usuario);
        $_SESSION['puede_ver_todo'] = false;
    }
    
    // Log para depuración
    error_log("Usuario: $usuario - Rol: {$_SESSION['rol']} - Asesor: {$_SESSION['asesor_nombre']} - Ver todo: " . ($_SESSION['puede_ver_todo'] ? 'Sí' : 'No'));
}

// Configurar la sesión del asesor
configurarAsesorSesion();

// ==========================================
// FUNCIONES DE FILTRADO
// ==========================================

/**
 * Determina si el usuario actual puede ver todos los clientes
 */
function puedeVerTodo() {
    return isset($_SESSION['puede_ver_todo']) && $_SESSION['puede_ver_todo'] === true;
}

/**
 * Obtiene el filtro SQL para limitar por asesor
 */
function obtenerFiltroAsesor($conn) {
    // Si puede ver todo, no aplicar filtro
    if (puedeVerTodo()) {
        return "";
    }
    
    // Si es un asesor específico, filtrar solo sus clientes
    if (isset($_SESSION['asesor_nombre'])) {
        $nombre_asesor = $conn->real_escape_string($_SESSION['asesor_nombre']);
        return " AND asesor = '$nombre_asesor'";
    }
    
    return "";
}

/**
 * Aplica el filtro de asesor a una consulta
 */
function obtenerCondicionAsesor($conn, $tieneWhere = false) {
    $filtro = obtenerFiltroAsesor($conn);
    
    if (empty($filtro)) {
        return "";
    }
    
    // Si ya hay WHERE en la consulta, usar AND
    if ($tieneWhere) {
        return $filtro;
    }
    
    // Si no hay WHERE, convertir AND a WHERE
    return str_replace(" AND ", " WHERE ", $filtro);
}

/**
 * Obtiene el asesor por defecto para nuevos registros
 */
function obtenerAsesorDefault() {
    // Si puede ver todo (admin/supervisor), usar Missael como default
    if (puedeVerTodo()) {
        return 'Missael';
    }
    
    // Si es un asesor específico, usar su nombre
    return isset($_SESSION['asesor_nombre']) ? $_SESSION['asesor_nombre'] : 'Missael';
}

// ==========================================
// CONFIGURACIÓN DE BASE DE DATOS Y TABLAS
// ==========================================

try {
    // Inicializar variables
    $mensaje = "";
    $error = "";
    $required_columns = ['nombres', 'apellidos', 'dni', 'manzana', 'lote', 'precio_lote', 'estado', 'fecha_registro'];
    $missing_columns = [];
    
    // Verificar si la tabla existe
    $table_exists = false;
    $existing_columns = [];
    
    $check_table = $conn->query("SHOW TABLES LIKE 'clientes'");
    if ($check_table->num_rows > 0) {
        $table_exists = true;
        
        // Verificar las columnas de la tabla
        $columns_result = $conn->query("SHOW COLUMNS FROM clientes");
        while ($column = $columns_result->fetch_assoc()) {
            $existing_columns[] = $column['Field'];
        }
        
        // Comprobar qué columnas requeridas están faltando
        foreach ($required_columns as $col) {
            if (!in_array($col, $existing_columns)) {
                $missing_columns[] = $col;
            }
        }
        
        // Si faltan columnas, mostrar mensaje y detalles
        if (!empty($missing_columns)) {
            $error = "La tabla 'clientes' existe pero no tiene todas las columnas necesarias. " . 
                    "Columnas faltantes: " . implode(", ", $missing_columns) . ". " .
                    "La estructura actual de la tabla es: " . implode(", ", $existing_columns);
        }
    } else {
        $error = "La tabla 'clientes' no existe en la base de datos. Por favor, crea la tabla manualmente con la siguiente estructura: " .
                 implode(", ", $required_columns);
    }
    
    // Verificar si existe la tabla de ingresos
    $ingresos_table_exists = false;
    $check_ingresos_table = $conn->query("SHOW TABLES LIKE 'ingresos'");
    if ($check_ingresos_table->num_rows > 0) {
        $ingresos_table_exists = true;
    }
    
    // Auto-agregar columna fecha_limite_pago si no existe
    if ($table_exists && !in_array('fecha_limite_pago', $existing_columns)) {
        $conn->query("ALTER TABLE clientes ADD COLUMN fecha_limite_pago DATE NULL");
        $existing_columns[] = 'fecha_limite_pago';
    }
    if ($table_exists && !in_array('cuotas_devolucion', $existing_columns)) {
        $conn->query("ALTER TABLE clientes ADD COLUMN cuotas_devolucion INT DEFAULT 1");
        $existing_columns[] = 'cuotas_devolucion';
    }
    if ($table_exists && !in_array('fecha_inicio_devolucion', $existing_columns)) {
        $conn->query("ALTER TABLE clientes ADD COLUMN fecha_inicio_devolucion DATE NULL");
        $existing_columns[] = 'fecha_inicio_devolucion';
    }
    if ($table_exists && !in_array('notas_devolucion', $existing_columns)) {
        $conn->query("ALTER TABLE clientes ADD COLUMN notas_devolucion TEXT NULL");
        $existing_columns[] = 'notas_devolucion';
    }

    // Obtener el asesor por defecto
    $asesor_default = obtenerAsesorDefault();
    
    // Inicializar el array de cliente
    $cliente = [
        'nombres' => '',
        'apellidos' => '',
        'dni' => '',
        'manzana' => '',
        'lote' => '',
        'precio_lote' => '',
        'cuota_mensual' => '',
        'telefono' => '',
        'direccion' => '',
        'fecha_registro' => date('Y-m-d'),
        'estado' => 'reservado',
        'asesor' => $asesor_default,
        'fecha_limite_pago' => ''
    ];
    
    // Procesar parámetros GET
    if (isset($_GET['manzana'])) {
        $cliente['manzana'] = htmlspecialchars($_GET['manzana']);
    }
    if (isset($_GET['lote'])) {
        $cliente['lote'] = htmlspecialchars($_GET['lote']);
    }
    if (isset($_GET['estado'])) {
        $estado = strtolower(trim($_GET['estado']));
        
        // Verificar columna estado solo si la tabla existe
        if ($table_exists && in_array('estado', $existing_columns)) {
            $column_info_query = $conn->query("SHOW COLUMNS FROM clientes LIKE 'estado'");
            $column_info = $column_info_query->fetch_assoc();
            
            if ($column_info && $column_info['Type'] != "enum('financiamiento','reservado','contado')") {
                echo "<div class='alert alert-warning'>La columna 'estado' existe pero no es del tipo correcto. Ejecute el siguiente SQL para corregirla:</div>";
                echo "<pre>ALTER TABLE clientes MODIFY COLUMN estado ENUM('financiamiento', 'reservado', 'contado') NOT NULL DEFAULT 'reservado';</pre>";
            }
        }
    }
    if (isset($_GET['precio'])) {
        $cliente['precio_lote'] = htmlspecialchars($_GET['precio']);
    }
    
    // ==========================================
    // PROCESAMIENTO DEL FORMULARIO
    // ==========================================
    
    // Solo procesar el formulario si la tabla existe y tiene la estructura correcta
    if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['action'])) {
        
        if (!$table_exists) {
            throw new Exception("No se puede procesar el formulario: la tabla 'clientes' no existe");
        }
        
        if (!empty($missing_columns)) {
            throw new Exception("No se puede procesar el formulario: faltan columnas en la tabla 'clientes': " . implode(", ", $missing_columns));
        }
        
        // Recoger y limpiar los datos del formulario
        $cliente['nombres'] = isset($_POST['nombres']) ? mysqli_real_escape_string($conn, $_POST['nombres']) : '';
        if (!empty($_POST['nombre_adicional'])) {
            $cliente['nombres'] .= ' / ' . mysqli_real_escape_string($conn, $_POST['nombre_adicional']);
        }
        $cliente['apellidos'] = isset($_POST['apellidos']) ? mysqli_real_escape_string($conn, $_POST['apellidos']) : '';
        $cliente['dni'] = isset($_POST['dni']) ? mysqli_real_escape_string($conn, $_POST['dni']) : '';
        $cliente['manzana'] = isset($_POST['manzana']) ? mysqli_real_escape_string($conn, $_POST['manzana']) : '';
        $cliente['lote'] = isset($_POST['lote']) ? mysqli_real_escape_string($conn, $_POST['lote']) : '';
        $cliente['precio_lote'] = isset($_POST['precio_lote']) ? floatval($_POST['precio_lote']) : 0;
        $cliente['cuota_mensual'] = isset($_POST['cuota_mensual']) ? floatval($_POST['cuota_mensual']) : 0;
        $cliente['telefono'] = isset($_POST['telefono']) ? mysqli_real_escape_string($conn, $_POST['telefono']) : '';
        $cliente['direccion'] = isset($_POST['direccion']) ? mysqli_real_escape_string($conn, $_POST['direccion']) : '';
        $cliente['fecha_registro'] = isset($_POST['fecha_registro']) ? mysqli_real_escape_string($conn, $_POST['fecha_registro']) : date('Y-m-d');
        $cliente['fecha_limite_pago'] = isset($_POST['fecha_limite_pago']) && !empty($_POST['fecha_limite_pago']) ? mysqli_real_escape_string($conn, $_POST['fecha_limite_pago']) : null;
        
        // LÓGICA CORREGIDA PARA ASIGNACIÓN DE ASESOR
        if (puedeVerTodo()) {
            // Si puede ver todo (admin/supervisor), puede elegir el asesor del formulario
            $cliente['asesor'] = isset($_POST['asesor']) ? mysqli_real_escape_string($conn, $_POST['asesor']) : $asesor_default;
        } else {
            // Si es asesor específico, siempre usar su propio nombre
            $cliente['asesor'] = $asesor_default;
        }
        
        // Normalizar el estado
        if (isset($_POST['estado'])) {
            $estado = strtolower(trim($_POST['estado']));
            if (in_array($estado, ['reservado', 'financiamiento', 'contado'])) {
                $cliente['estado'] = $estado;
            } else {
                $cliente['estado'] = 'reservado';
            }
        } else {
            $cliente['estado'] = 'reservado';
        }
        
        // Verificar si ya existe un cliente con el mismo lote y manzana
        $checkSql = "SELECT * FROM clientes WHERE manzana = ? AND lote = ?";
        $checkStmt = $conn->prepare($checkSql);
        
        if ($checkStmt === false) {
            throw new Exception("Error al preparar la consulta de verificación: " . $conn->error);
        }
        
        $checkStmt->bind_param("ss", $cliente['manzana'], $cliente['lote']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            throw new Exception("Ya existe un cliente registrado para la manzana " . $cliente['manzana'] . " y lote " . $cliente['lote']);
        }
        
        // Comenzar una transacción
        $conn->begin_transaction();
        
        try {
            // Preparar la consulta de inserción del cliente
            $sql = "INSERT INTO clientes (nombres, apellidos, dni, manzana, lote, precio_lote, cuota_mensual, telefono, direccion, fecha_registro, estado, asesor, fecha_limite_pago) 
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            
            if ($stmt === false) {
                throw new Exception("Error al preparar la consulta de inserción: " . $conn->error);
            }
            
            $stmt->bind_param("sssssddssssss", 
                $cliente['nombres'], 
                $cliente['apellidos'],
                $cliente['dni'],
                $cliente['manzana'], 
                $cliente['lote'], 
                $cliente['precio_lote'], 
                $cliente['cuota_mensual'], 
                $cliente['telefono'], 
                $cliente['direccion'], 
                $cliente['fecha_registro'], 
                $cliente['estado'],
                $cliente['asesor'],
                $cliente['fecha_limite_pago']
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error al registrar el cliente: " . $stmt->error);
            }
            
            $cliente_id = $stmt->insert_id;
            $stmt->close();
            
            if ($cliente_id > 0) {
                $updateClienteLoteId = $conn->prepare("UPDATE clientes SET cliente_lote_id = ? WHERE id = ?");
                if ($updateClienteLoteId === false) {
                    throw new Exception("Error al preparar la actualización de cliente_lote_id: " . $conn->error);
                }
                
                $updateClienteLoteId->bind_param("ii", $cliente_id, $cliente_id);
                if (!$updateClienteLoteId->execute()) {
                    throw new Exception("Error al actualizar cliente_lote_id: " . $updateClienteLoteId->error);
                }
                $updateClienteLoteId->close();
            } else {
                throw new Exception("Error: No se pudo obtener el ID del cliente insertado");
            }
            
            // Si el estado es "contado", procesar pago automático
            if ($cliente['estado'] == 'contado') {
                
                // Verificar si existe la tabla de pagos
                $check_pagos_table = $conn->query("SHOW TABLES LIKE 'pagos'");
                if ($check_pagos_table->num_rows > 0) {
                    
                    $sqlPago = "INSERT INTO pagos (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas) 
                               VALUES (?, ?, ?, ?, ?, ?, 'pagado', ?)";
                    $stmtPago = $conn->prepare($sqlPago);
                    
                    if ($stmtPago === false) {
                        throw new Exception("Error al preparar la consulta de pago: " . $conn->error);
                    }
                    
                    $fechaActual = $cliente['fecha_registro'];
                    $fechaFinal = date('Y-m-d', strtotime($fechaActual . ' +1 year'));
                    $notasPago = "Pago al contado por lote completo";
                    
                    $stmtPago->bind_param("sisssds", 
                        $cliente['dni'],
                        $cliente_id,
                        $fechaActual,
                        $fechaActual,
                        $fechaFinal,
                        $cliente['precio_lote'],
                        $notasPago
                    );
                    
                    if (!$stmtPago->execute()) {
                        throw new Exception("Error al registrar el pago automático: " . $stmtPago->error);
                    }
                    
                    $stmtPago->close();
                }
                
                // Actualizar total_pagado y precio_restante en la tabla clientes
                $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = precio_lote, precio_restante = 0 WHERE id = ?");
                if ($updateCliente === false) {
                    throw new Exception("Error al preparar la actualización del cliente: " . $conn->error);
                }
                
                $updateCliente->bind_param("i", $cliente_id);
                if (!$updateCliente->execute()) {
                    throw new Exception("Error al actualizar el cliente: " . $updateCliente->error);
                }
                $updateCliente->close();
                
                $mensaje = "Cliente registrado con éxito y se ha generado un pago automático por el pago al contado.";
            } else {
                $mensaje = "Cliente registrado con éxito";
            }
            
            // Confirmar la transacción
            $conn->commit();
            
            // Limpiar el formulario manteniendo el asesor correcto
            $cliente = [
                'nombres' => '',
                'apellidos' => '',
                'dni' => '',
                'manzana' => '',
                'lote' => '',
                'precio_lote' => '',
                'cuota_mensual' => '',
                'telefono' => '',
                'direccion' => '',
                'fecha_registro' => date('Y-m-d'),
                'estado' => 'reservado',
                'asesor' => $asesor_default
            ];
            
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
        
        $checkStmt->close();
    }
    
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
}

// ==========================================
// ESTADÍSTICAS CON FILTRO DE ASESOR
// ==========================================

// Configurar estadísticas con filtros por asesor
$totalClientes = 0;
$clientesReservados = 0;
$clientesFinanciamiento = 0;
$clientesContado = 0;
$totalMonto = 0;
$stats = [];

// Aplicar filtro de asesor a las estadísticas
$filtroAsesor = obtenerFiltroAsesor($conn);

$statsQuery = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'reservado' THEN 1 ELSE 0 END) as reservados,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'financiamiento' THEN 1 ELSE 0 END) as financiamiento,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'contado' THEN 1 ELSE 0 END) as contado,
    SUM(precio_lote) as monto_total,
    SUM(CASE WHEN asesor = 'Missael' THEN 1 ELSE 0 END) as clientes_missael,
    SUM(CASE WHEN asesor = 'Miguel' THEN 1 ELSE 0 END) as clientes_miguel,
    SUM(CASE WHEN asesor = 'Jorge' THEN 1 ELSE 0 END) as clientes_jorge,
    SUM(CASE WHEN asesor = 'Albert' THEN 1 ELSE 0 END) as clientes_Albert,
    SUM(CASE WHEN asesor = 'Rafael' THEN 1 ELSE 0 END) as clientes_rafael,
        SUM(CASE WHEN asesor = 'Majesvil' THEN 1 ELSE 0 END) as clientes_majesvil

FROM clientes WHERE 1=1" . $filtroAsesor;

$statsResult = $conn->query($statsQuery);
    
if ($statsResult && $statsResult->num_rows > 0) {
    $stats = $statsResult->fetch_assoc();
    $totalClientes = $stats['total'];
    $clientesReservados = $stats['reservados'];
    $clientesFinanciamiento = $stats['financiamiento'];
    $clientesContado = $stats['contado'];
    $totalMonto = $stats['monto_total'];
}

// Configuración de paginación
$porPagina = 10;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$inicio = ($pagina - 1) * $porPagina;

// Configuración de búsqueda y filtrado
$busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
$filtroEstado = isset($_GET['estado']) ? $_GET['estado'] : '';

// Construir la consulta SQL con filtros Y FILTRO DE ASESOR
$whereClause = "";
if (!empty($busqueda)) {
    $busqueda = $conn->real_escape_string($busqueda);
    $whereClause .= " WHERE (nombres LIKE '%$busqueda%' OR apellidos LIKE '%$busqueda%' OR dni LIKE '%$busqueda%' OR manzana LIKE '%$busqueda%' OR lote LIKE '%$busqueda%')";
}

if (!empty($filtroEstado)) {
    $filtroEstado = strtolower(trim($conn->real_escape_string($filtroEstado)));
    if (empty($whereClause)) {
        $whereClause .= " WHERE LOWER(TRIM(estado)) = '$filtroEstado'";
    } else {
        $whereClause .= " AND LOWER(TRIM(estado)) = '$filtroEstado'";
    }
}

// AGREGAR FILTRO DE ASESOR
$filtroAsesorConsulta = obtenerCondicionAsesor($conn, !empty($whereClause));
$whereClause .= $filtroAsesorConsulta;

// Consulta para obtener el número total de registros con filtros
$totalQuery = "SELECT COUNT(*) as total FROM clientes" . $whereClause;
$totalResult = $conn->query($totalQuery);
$totalRegistros = ($totalResult && $totalResult->num_rows > 0) ? $totalResult->fetch_assoc()['total'] : 0;
$totalPaginas = ceil($totalRegistros / $porPagina);

// Consulta para obtener los clientes con paginación y filtros
$clientesQuery = "SELECT * FROM clientes" . $whereClause . " ORDER BY fecha_registro DESC LIMIT $inicio, $porPagina";
$clientesResult = $conn->query($clientesQuery);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
    --primary-color: #4f46e5;
    --primary-hover: #4338ca;
    --secondary-color: #06b6d4;
    --secondary-hover: #0891b2;
    --accent-color: #f43f5e;
    --accent-hover: #e11d48;
    --success-color: #10b981;
    --info-color: #0ea5e9;
    --warning-color: #f59e0b;
    --danger-color: #ef4444;
    --light-color: #f8fafc;
    --dark-color: #1e293b;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --gray-900: #111827;
    --text-color: #334155;
}

body {
    font-family: 'Poppins', sans-serif;
    background: radial-gradient(ellipse at top, #f0f9ff, #e0f2fe);
    color: var(--text-color);
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
    padding: 40px 0;
}

/* Patrón de fondo */
body::before {
    content: "";
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: 
        radial-gradient(circle at 25px 25px, rgba(255, 255, 255, 0.2) 2%, transparent 0%),
        radial-gradient(circle at 75px 75px, rgba(255, 255, 255, 0.2) 2%, transparent 0%);
    background-size: 100px 100px;
    pointer-events: none;
    z-index: -1;
}

.container {
    max-width: 1200px;
    position: relative;
}

/* Tarjeta principal */
.card {
    border: none;
    border-radius: 16px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    overflow: hidden;
    background-color: white;
    margin-bottom: 30px;
    backdrop-filter: blur(10px);
    background-color: rgba(255, 255, 255, 0.98);
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.card-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    border-bottom: none;
    padding: 25px 30px;
    font-weight: 600;
    letter-spacing: 0.5px;
    position: relative;
    overflow: hidden;
}

.card-header::before {
    content: "";
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(
        to bottom right,
        rgba(255, 255, 255, 0.2) 0%,
        rgba(255, 255, 255, 0) 80%
    );
    transform: rotate(30deg);
    pointer-events: none;
}

/* Encabezado de la página */
h1 {
    font-weight: 800;
    font-size: 2.4rem;
    margin-bottom: 40px;
    text-align: center;
    color: var(--primary-color);
    position: relative;
    text-transform: uppercase;
    letter-spacing: 1px;
    text-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

h1:after {
    content: "";
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
    border-radius: 2px;
}

.header-container {
    position: relative;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    border-radius: 20px;
    padding: 40px;
    margin-bottom: 50px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    overflow: hidden;
}

.header-container::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-9-21c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM60 91c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM35 41c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2zM12 60c1.105 0 2-.895 2-2s-.895-2-2-2-2 .895-2 2 .895 2 2 2z' fill='rgba(255,255,255,0.1)' fill-rule='evenodd'/%3E%3C/svg%3E");
    opacity: 0.5;
    pointer-events: none;
}

/* Controles de formulario */
.form-label {
    font-weight: 600;
    margin-bottom: 10px;
    color: var(--gray-700);
    display: block;
    font-size: 0.9rem;
    position: relative;
}

.form-label::after {
    content: "";
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 20px;
    height: 2px;
    background: linear-gradient(to right, var(--primary-color), transparent);
    border-radius: 2px;
}

.form-control, .form-select {
    border-radius: 10px;
    padding: 14px 16px;
    font-size: 0.95rem;
    border: 1px solid var(--gray-200);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    background-color: var(--gray-50);
}

.form-control:focus, .form-select:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    background-color: white;
}

.form-control::placeholder {
    color: var(--gray-400);
}

.input-group-text {
    background-color: var(--gray-100);
    border: 1px solid var(--gray-200);
    border-radius: 10px 0 0 10px;
    color: var(--gray-600);
    padding: 0 16px;
}

/* Botones */
.btn {
    border-radius: 10px;
    padding: 12px 24px;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    font-size: 0.85rem;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(50, 50, 93, 0.11), 0 1px 3px rgba(0, 0, 0, 0.08);
    position: relative;
    overflow: hidden;
}

.btn:after {
    content: "";
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.7s ease;
}

.btn:hover:after {
    left: 100%;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-hover) 100%);
    border: none;
    color: white;
}

.btn-primary:hover, .btn-primary:focus {
    background: linear-gradient(135deg, var(--primary-hover) 0%, var(--primary-color) 100%);
    transform: translateY(-2px);
    box-shadow: 0 7px 14px rgba(50, 50, 93, 0.15), 0 3px 6px rgba(0, 0, 0, 0.1);
}

.btn-secondary {
    background: linear-gradient(135deg, var(--gray-600) 0%, var(--gray-700) 100%);
    border: none;
    color: white;
}

.btn-secondary:hover, .btn-secondary:focus {
    background: linear-gradient(135deg, var(--gray-700) 0%, var(--gray-800) 100%);
    transform: translateY(-2px);
    box-shadow: 0 7px 14px rgba(50, 50, 93, 0.15), 0 3px 6px rgba(0, 0, 0, 0.1);
}

/* Alertas */
.alert {
    border: none;
    border-radius: 12px;
    padding: 20px 25px;
    font-weight: 500;
    margin-bottom: 25px;
    box-shadow: 0 7px 14px rgba(50, 50, 93, 0.1), 0 3px 6px rgba(0, 0, 0, 0.08);
    position: relative;
    overflow: hidden;
}

.alert::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 5px;
    height: 100%;
}

.alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    color: var(--success-color);
}

.alert-success::before {
    background-color: var(--success-color);
}

.alert-danger {
    background-color: rgba(239, 68, 68, 0.1);
    color: var(--danger-color);
}

.alert-danger::before {
    background-color: var(--danger-color);
}

pre {
    background-color: var(--gray-800);
    color: var(--gray-100);
    padding: 20px;
    border-radius: 12px;
    margin: 25px 0;
    font-size: 0.9rem;
    border: none;
    white-space: pre-wrap;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

/* Sección de formulario */
.form-section {
    background-color: white;
    border-radius: 16px;
    padding: 35px;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    position: relative;
    overflow: hidden;
}

.form-section::before {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    opacity: 0.05;
    border-radius: 0 0 0 100%;
    pointer-events: none;
}

.form-group {
    margin-bottom: 25px;
    position: relative;
}

.icon-input {
    position: absolute;
    top: 50%;
    left: 15px;
    transform: translateY(-50%);
    color: var(--gray-500);
    z-index: 10;
}

.has-icon {
    padding-left: 45px;
}

.card-sql {
    background-color: var(--gray-800);
    color: var(--gray-100);
}

.card-sql .card-header {
    background-color: var(--info-color);
}

/* Estilos para campos flotantes */
.form-floating > .form-control,
.form-floating > .form-select {
    height: calc(3.5rem + 2px);
    padding: 1.5rem 0.75rem 0.5rem;
    line-height: 1.25;
}

.form-floating > label {
    padding: 0.75rem 0.75rem;
    color: var(--gray-500);
}

.form-floating > .form-control:focus ~ label,
.form-floating > .form-control:not(:placeholder-shown) ~ label,
.form-floating > .form-select ~ label {
    transform: scale(0.85) translateY(-0.75rem) translateX(-0.15rem);
    color: var(--primary-color);
}

/* Footer */
.footer {
    text-align: center;
    margin-top: 50px;
    color: var(--gray-600);
    font-size: 0.9rem;
    padding: 20px;
    background-color: rgba(255, 255, 255, 0.8);
    border-radius: 12px;
    backdrop-filter: blur(10px);
}

/* Grupo de botones */
.btn-group {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

/* Títulos de sección */
.form-section-title {
    font-size: 1.25rem;
    font-weight: 700;
    margin-bottom: 25px;
    color: var(--primary-color);
    border-bottom: 2px solid var(--gray-200);
    padding-bottom: 15px;
    display: flex;
    align-items: center;
    position: relative;
}

.form-section-title::after {
    content: "";
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 60px;
    height: 2px;
    background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
}

.form-section-title i {
    margin-right: 12px;
    color: var(--secondary-color);
}

/* Divisor de sección */
.section-divider {
    margin: 40px 0;
    border: none;
    height: 1px;
    background: linear-gradient(to right, transparent, var(--gray-300), transparent);
}

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInLeft {
    from { opacity: 0; transform: translateX(-30px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes slideInRight {
    from { opacity: 0; transform: translateX(30px); }
    to { opacity: 1; transform: translateX(0); }
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.animate-fade-in {
    animation: fadeIn 0.6s ease-out forwards;
}

.animate-slide-left {
    animation: slideInLeft 0.6s ease-out forwards;
}

.animate-slide-right {
    animation: slideInRight 0.6s ease-out forwards;
}

.animate-pulse {
    animation: pulse 2s infinite;
}

/* Colores de estado */
.state-financiamiento {
    background-color: rgba(79, 70, 229, 0.1);
    color: var(--primary-color);
    border-radius: 50px;
    padding: 5px 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.state-reservado {
    background-color: rgba(245, 158, 11, 0.1);
    color: var(--warning-color);
    border-radius: 50px;
    padding: 5px 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.state-contado {
    background-color: rgba(16, 185, 129, 0.1);
    color: var(--success-color);
    border-radius: 50px;
    padding: 5px 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

/* Efectos en hover */
.form-control:hover, .form-select:hover {
    border-color: var(--gray-300);
}

/* Mejoras adicionales para select */
.form-select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%234b5563' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
    background-position: right 1rem center;
    background-size: 16px 12px;
    padding-right: 2.5rem;
}

/* Efecto de campo obligatorio */
.form-control:required, .form-select:required {
    background-image: 
        linear-gradient(45deg, transparent 98%, var(--accent-color) 0 100%);
    background-position: top right;
    background-size: 15px 15px;
    background-repeat: no-repeat;
}

/* Resaltar fila al pasar el mouse */
.table tr:hover {
    background-color: rgba(79, 70, 229, 0.05);
}

/* Efectos para tarjetas SQL */
.card-sql:hover {
    transform: translateY(-5px) scale(1.01);
}

/* Efecto shake para alertas de error */
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
    20%, 40%, 60%, 80% { transform: translateX(5px); }
}

.shake {
    animation: shake 0.6s;
}

/* Glassmorphism para elementos de primer plano */
.glass-effect {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 8px 32px rgba(31, 38, 135, 0.1);
}

/* Estilos para dispositivos móviles */
@media (max-width: 768px) {
    .container {
        padding: 15px;
    }
    
    .form-section {
        padding: 25px 20px;
    }
    
    h1 {
        font-size: 1.8rem;
        margin-bottom: 30px;
    }
    
    .btn {
        width: 100%;
        margin-bottom: 10px;
    }
    
    .btn-group {
        flex-direction: column;
        gap: 10px;
    }
    
    .card-header {
        padding: 20px;
    }
    
    .alert {
        padding: 15px 20px;
    }
    
    pre {
        padding: 15px;
        font-size: 0.8rem;
    }
    
    .form-section-title {
        font-size: 1.1rem;
    }
    
    .form-label {
        font-size: 0.85rem;
    }
    
    .form-control, .form-select {
        padding: 12px 15px;
        font-size: 0.9rem;
    }
}

/* Efectos de entrada para nuevos elementos */
.row > div {
    opacity: 0;
    animation: fadeIn 0.5s ease-out forwards;
}

.row > div:nth-child(odd) {
    animation-delay: 0.1s;
}

.row > div:nth-child(even) {
    animation-delay: 0.2s;
}

/* Efecto para el logo o imagen de cabecera */
.logo-container {
    position: relative;
    text-align: center;
    margin-bottom: 20px;
}

.logo-container img {
    max-width: 150px;
    filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.1));
    transition: all 0.3s ease;
}

.logo-container:hover img {
    transform: scale(1.05);
    filter: drop-shadow(0 10px 15px rgba(0, 0, 0, 0.2));
}

/* Barra de desplazamiento personalizada */
::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

::-webkit-scrollbar-track {
    background: var(--gray-100);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(var(--primary-color), var(--secondary-color));
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(var(--primary-hover), var(--secondary-hover));
}

        :root {
            --primary-color: #3a6ea5;
            --secondary-color: #004e98;
            --accent-color: #ff9505;
            --light-color: #f6f6f6;
            --dark-color: #333;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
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
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f0f2f5;
            color: var(--dark-color);
        }
        
        .page-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(rgba(255, 255, 255, 0.1), transparent 70%);
            z-index: 0;
        }
        
        .header-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .header-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            display: inline-flex;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: rgba(58, 110, 165, 0.1);
            color: var(--primary-color);
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #777;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .table-wrapper {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .client-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .client-table th {
            background-color: var(--secondary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        
        .client-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .client-table tr:hover {
            background-color: rgba(58, 110, 165, 0.05);
        }
        
        .client-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-financiamiento {
            background-color: rgba(23, 162, 184, 0.1);
            color: var(--info-color);
        }
        
        .status-reservado {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .status-contado {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background-color: #f5f5f5;
            color: #555;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .action-btn.edit:hover {
            background-color: var(--warning-color);
        }
        
        .action-btn.delete:hover {
            background-color: var(--danger-color);
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }
        
        .pagination {
            display: flex;
            list-style: none;
            gap: 5px;
        }
        
        .pagination-item {
            display: flex;
        }
        
        .pagination-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: white;
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .pagination-link:hover, .pagination-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .footer-section {
            text-align: center;
            margin-top: 50px;
            padding: 20px;
            color: #777;
            font-size: 0.9rem;
        }
        
        .btn-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .fancy-btn {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .primary-btn {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 10px rgba(58, 110, 165, 0.3);
        }
        
        .primary-btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(58, 110, 165, 0.4);
        }
        
        .secondary-btn {
            background-color: white;
            color: var(--dark-color);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
        
        .secondary-btn:hover {
            background-color: #f5f5f5;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }
        
        .search-section {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .search-container {
            display: flex;
            gap: 15px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        .filter-dropdown {
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            transition: all 0.3s;
        }
        
        .filter-dropdown:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .table-wrapper {
                overflow-x: auto;
            }
            
            .header-section h1 {
                font-size: 2rem;
            }
            
            .search-container {
                flex-direction: column;
            }
            
            .btn-container {
                flex-direction: column;
                align-items: center;
            }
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
        <div class="container">
        <h1 class="text-center">Registro de Clientes</h1>
        
        <!-- Mostrar información del usuario actual -->
        <div class="alert alert-info">
            <strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['usuario']); ?> 
            <strong>Rol:</strong> <?php echo htmlspecialchars($_SESSION['rol']); ?>
            <?php if (isset($_SESSION['asesor_nombre'])): ?>
                <strong>Asesor:</strong> <?php echo htmlspecialchars($_SESSION['asesor_nombre']); ?>
            <?php endif; ?>
            <?php if (!puedeVerTodo()): ?>
                <span class="badge bg-warning">Solo puede ver sus propios clientes</span>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            
            <?php if (!empty($missing_columns)): ?>
                <div class="card mt-3">
                    <div class="card-header bg-info text-white">
                        Estructura SQL para corregir la tabla
                    </div>
                    <div class="card-body">
                        <pre>
-- Para corregir la estructura de la tabla, ejecuta el siguiente SQL en phpMyAdmin:

<?php if (!$table_exists): ?>
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL,
    manzana VARCHAR(20) NOT NULL,
    lote VARCHAR(20) NOT NULL,
    precio_lote DECIMAL(10,2) NOT NULL,
    cuota_mensual DECIMAL(10,2),
    telefono VARCHAR(20),
    direccion VARCHAR(255),
    fecha_registro DATE NOT NULL,
    estado ENUM('financiamiento', 'reservado', 'contado') NOT NULL DEFAULT 'reservado',
    asesor VARCHAR(50) NOT NULL DEFAULT 'Missael',
    cliente_lote_id INT,
    total_pagado DECIMAL(10,2) DEFAULT 0,
    precio_restante DECIMAL(10,2) DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
<?php else: ?>
-- Añadir columna asesor si no existe
<?php if (!in_array('asesor', $existing_columns)): ?>
ALTER TABLE clientes ADD COLUMN asesor VARCHAR(50) NOT NULL DEFAULT 'Missael';
<?php endif; ?>

<?php foreach ($missing_columns as $col): ?>
<?php 
    $type = "";
    switch ($col) {
        case 'nombres':
        case 'apellidos':
            $type = "VARCHAR(100) NOT NULL";
            break;
        case 'dni':
            $type = "VARCHAR(20) NOT NULL";
            break;
        case 'manzana':
        case 'lote':
            $type = "VARCHAR(20) NOT NULL";
            break;
        case 'precio_lote':
        case 'cuota_mensual':
            $type = "DECIMAL(10,2) NOT NULL";
            break;
        case 'telefono':
            $type = "VARCHAR(20)";
            break;
        case 'direccion':
            $type = "VARCHAR(255)";
            break;
        case 'fecha_registro':
            $type = "DATE NOT NULL";
            break;
        case 'estado':
            $type = "ENUM('financiamiento', 'reservado', 'contado') NOT NULL DEFAULT 'reservado'";
            break;
        default:
            $type = "VARCHAR(100)";
    }
?>
ALTER TABLE clientes ADD COLUMN <?php echo $col . " " . $type; ?>;
<?php endforeach; ?>
<?php endif; ?>
                        </pre>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if ($table_exists && empty($missing_columns)): ?>
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nombres" class="form-label">Nombres:</label>
                    <input type="text" class="form-control" id="nombres" name="nombres" value="<?php echo htmlspecialchars($cliente['nombres']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="nombre_adicional" class="form-label">Nombre adicional <small class="text-muted">(cónyuge / co-titular)</small>:</label>
                    <input type="text" class="form-control" id="nombre_adicional" name="nombre_adicional" value="" placeholder="Opcional">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="apellidos" class="form-label">Apellidos:</label>
                    <input type="text" class="form-control" id="apellidos" name="apellidos" value="<?php echo htmlspecialchars($cliente['apellidos']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="dni" class="form-label">DNI:</label>
                    <input type="text" class="form-control" id="dni" name="dni" value="<?php echo htmlspecialchars($cliente['dni']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="manzana" class="form-label">Manzana:</label>
                    <input type="text" class="form-control" id="manzana" name="manzana" value="<?php echo htmlspecialchars($cliente['manzana']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="lote" class="form-label">Lote:</label>
                    <input type="text" class="form-control" id="lote" name="lote" value="<?php echo htmlspecialchars($cliente['lote']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="precio_lote" class="form-label">Precio del Lote:</label>
                    <input type="number" step="0.01" class="form-control" id="precio_lote" name="precio_lote" value="<?php echo htmlspecialchars($cliente['precio_lote']); ?>" required>
                </div>
                
                
                <div class="col-md-6 mb-3">
                    <label for="telefono" class="form-label">Teléfono:</label>
                    <input type="tel" class="form-control" id="telefono" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono']); ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="direccion" class="form-label">Dirección:</label>
                    <input type="text" class="form-control" id="direccion" name="direccion" value="<?php echo htmlspecialchars($cliente['direccion']); ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="fecha_registro" class="form-label">Fecha de Registro:</label>
                    <input type="date" class="form-control" id="fecha_registro" name="fecha_registro" value="<?php echo htmlspecialchars($cliente['fecha_registro']); ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="fecha_limite_pago" class="form-label">&#128197; Fecha L&iacute;mite de Pago:</label>
                    <input type="date" class="form-control" id="fecha_limite_pago" name="fecha_limite_pago" value="<?php echo htmlspecialchars($cliente['fecha_limite_pago'] ?? ''); ?>">
                    <div class="form-text text-muted">Fecha m&aacute;xima en que el cliente debe realizar su pago mensual.</div>
                </div>

                <!-- Campo de Asesor - Solo visible para usuarios que pueden ver todo -->
                <div class="col-md-6 mb-3">
                    <label for="asesor" class="form-label">Asesor:</label>
                    <?php if (puedeVerTodo()): ?>
                        <select class="form-select" id="asesor" name="asesor" required>
                            <option value="Missael" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Missael') echo 'selected'; ?>>Missael</option>
                            <option value="Miguel" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Miguel') echo 'selected'; ?>>Miguel</option>
                            <option value="Jorge" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Jorge') echo 'selected'; ?>>Jorge</option>
                            <option value="Albert" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Albert') echo 'selected'; ?>>Albert</option>
                            <option value="Rafael" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Rafael') echo 'selected'; ?>>Rafael</option>
                                                        <option value="Majesvil" <?php if (isset($cliente['asesor']) && $cliente['asesor'] == 'Majesvil') echo 'selected'; ?>>Majesvil</option>

                        </select>
                    <?php else: ?>
                        <!-- Para asesores específicos, mostrar solo como texto readonly -->
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($cliente['asesor']); ?>" readonly>
                        <input type="hidden" name="asesor" value="<?php echo htmlspecialchars($cliente['asesor']); ?>">
                        <small class="form-text text-muted">Como asesor, todos sus clientes se asignan automáticamente a su nombre.</small>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label for="estado" class="form-label">Estado:</label>
                    <select class="form-select" id="estado" name="estado" required>
                        <option value="financiamiento" <?php if ($cliente['estado'] == 'financiamiento') echo 'selected'; ?>>Financiamiento</option>
                        <option value="reservado" <?php if ($cliente['estado'] == 'reservado') echo 'selected'; ?>>Reservado</option>
                        <option value="contado" <?php if ($cliente['estado'] == 'contado') echo 'selected'; ?>>Al Contado</option>
                    </select>
                </div>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary">Registrar Cliente</button>
               
            </div>
        </form>
        <?php else: ?>
            <div class="text-center mt-4">
                <p>El formulario está deshabilitado hasta que se corrija la estructura de la tabla.</p>
                <p>Por favor, ejecuta el SQL proporcionado arriba en phpMyAdmin para corregir la estructura de la tabla.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resumen de Clientes</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
   
</head>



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
              <a href="prueba2dash.php" class="encantador_enlace ">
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
              <a href="asistencias.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
                Asistencias
              </a>
            </li>
            <li class="distinguido_item">
  <a href="prueba2lotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="prueba2cliente.php" class="encantador_enlace activo ">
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
              <a href="prueba2ingresos.php" class="encantador_enlace">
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
              <a href="asistencias.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
                Asistencias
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
  
 
   <div class="page-wrapper">
        <div class="header-section">
            <h1 style="color:white;"><i class="fas fa-users"></i> Resumen de Clientes</h1>
            <p>Panel de control y gestión de clientes registrados</p>
        </div>
        
        <div class="stats-container">
    <?php if ($_SESSION['rol'] == 'admin'): ?>
        <!-- Solo mostrar estadísticas de todos los asesores si es admin -->
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_missael']) ? $stats['clientes_missael'] : 0; ?></h3>
            <p>Clientes de Missael</p>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_miguel']) ? $stats['clientes_miguel'] : 0; ?></h3>
            <p>Clientes de Miguel</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_jorge']) ? $stats['clientes_jorge'] : 0; ?></h3>
            <p>Clientes de Jorge</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_Albert']) ? $stats['clientes_Albert'] : 0; ?></h3>
            <p>Clientes de Albert</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_rafael']) ? $stats['clientes_rafael'] : 0; ?></h3>
            <p>Clientes de Rafael</p>
        </div>
                <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-user-tie"></i>
            </div>
            <h3><?php echo isset($stats['clientes_majesvil']) ? $stats['clientes_majesvil'] : 0; ?></h3>
            <p>Clientes de Majesvil</p>
        </div>
    <?php else: ?>
        <!-- Si es asesor, solo mostrar sus propias estadísticas -->
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <h3><?php echo $totalClientes; ?></h3>
            <p>Mis Clientes Totales</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-bookmark"></i>
            </div>
            <h3><?php echo $clientesReservados; ?></h3>
            <p>Reservados</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-credit-card"></i>
            </div>
            <h3><?php echo $clientesFinanciamiento; ?></h3>
            <p>Financiamiento</p>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <h3><?php echo $clientesContado; ?></h3>
            <p>Al Contado</p>
        </div>
        
       
    <?php endif; ?>
</div>


        <div class="search-section">
            <form action="" method="GET" class="search-container">
                <input type="text" name="busqueda" placeholder="Buscar por nombre, DNI, manzana o lote..." class="search-input" value="<?php echo htmlspecialchars($busqueda); ?>">
                
                <select name="estado" class="filter-dropdown">
                    <option value="">Todos los estados</option>
                    <option value="reservado" <?php if($filtroEstado == 'reservado') echo 'selected'; ?>>Reservado</option>
                    <option value="financiamiento" <?php if($filtroEstado == 'financiamiento') echo 'selected'; ?>>Financiamiento</option>
                    <option value="contado" <?php if($filtroEstado == 'contado') echo 'selected'; ?>>Al Contado</option>
                </select>
                
                <button type="submit" class="fancy-btn primary-btn">
                    <i class="fas fa-search"></i> Buscar
                </button>
            </form>
        </div>
        
        <div class="table-wrapper">
            <table class="client-table">
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>DNI</th>
                        <th>Ubicación</th>
                        <th>Precio</th>
                        <th>Registro</th>
                        <th>Estado</th>
                        <th>Asesor</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($clientesResult && $clientesResult->num_rows > 0): ?>
                        <?php while ($cliente = $clientesResult->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600;"><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></div>
                                    <?php if (!empty($cliente['telefono'])): ?>
                                        <div style="color: #777; font-size: 0.9rem;">
                                            <i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($cliente['telefono']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($cliente['dni']); ?></td>
                                <td>
                                    <div>Manzana: <strong><?php echo htmlspecialchars($cliente['manzana']); ?></strong></div>
                                    <div>Lote: <strong><?php echo htmlspecialchars($cliente['lote']); ?></strong></div>
                                </td>
                                <td>
                                    <div>S/ <?php echo number_format($cliente['precio_lote'], 2); ?></div>
                                    <?php if (!empty($cliente['cuota_mensual'])): ?>
                                        <div style="color: #777; font-size: 0.9rem;">
                                            Cuota: S/ <?php echo number_format($cliente['cuota_mensual'], 2); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($cliente['fecha_registro'])); ?></td>
    
<!-- Reemplazar el código de la sección de visualización de estados en la tabla -->
<td>
    <?php
    $statusClass = '';
    $statusText = '';
    
    // Manejo mejorado del estado
    $estado = isset($cliente['estado']) ? trim(strtolower($cliente['estado'])) : '';
    
    // Log detallado para depuración
    error_log("Procesando cliente ID: " . (isset($cliente['cliente_id']) ? $cliente['cliente_id'] : 'N/A') . 
              ", DNI: " . (isset($cliente['dni']) ? $cliente['dni'] : 'N/A') . 
              ", Estado original: '" . (isset($cliente['estado']) ? $cliente['estado'] : 'no definido') . "'");
    
    // Normalización de estado para garantizar compatibilidad
    // Normalización de estado para garantizar compatibilidad
switch ($estado) {
    case 'financiamiento':
        $statusClass = 'status-financiamiento';
        $statusText = 'Financiamiento';
        break;
    case 'reservado':
        $statusClass = 'status-reservado';
        $statusText = 'Reservado';
        break;
    case 'contado':
        $statusClass = 'status-contado';
        $statusText = 'Al Contado';
        break;
    default:
        // Si el estado no coincide con ninguno de los valores esperados, establecer un valor predeterminado
        $statusClass = 'status-reservado'; // Usamos reservado como estado predeterminado
        $statusText = 'Reservado';
        
        // Registrar el estado no reconocido para depuración
        error_log("Estado no reconocido normalizado a 'Reservado': '" . $estado . "' para cliente: " . 
                 (isset($cliente['dni']) ? $cliente['dni'] : 'DNI desconocido'));
        
        // Actualizar automáticamente el estado en la base de datos (opcional)
        if (isset($cliente['cliente_id']) || isset($cliente['id_cliente'])) {
            $update_id = isset($cliente['cliente_id']) ? $cliente['cliente_id'] : $cliente['id_cliente'];
            $update_sql = "UPDATE clientes SET estado = 'reservado' WHERE id = ? OR cliente_id = ? OR id_cliente = ?";
            if ($stmt = $conn->prepare($update_sql)) {
                $stmt->bind_param("iii", $update_id, $update_id, $update_id);
                $stmt->execute();
                $stmt->close();
                
                error_log("Estado actualizado automáticamente a 'reservado' para cliente ID: " . $update_id);
            }
        }
}
    ?>
    <span class="status-badge <?php echo $statusClass; ?>">
        <?php echo $statusText; ?>
    </span>
</td>
<td>
    <?php echo htmlspecialchars(isset($cliente['asesor']) ? $cliente['asesor'] : 'No asignado'); ?>
</td>
<td>
    <div class="action-buttons">
        <?php 
        $cliente_lote_id = $cliente['id']; // Este es el ID único de cada lote

        if (!empty($cliente_lote_id)) {
            // Botón único para "Documentos Generales" - Subir cualquier documento
            echo '<a href="selclidoc.php?id=' . $cliente_lote_id . '&tipo=general" class="action-btn" title="Subir Documentos"><i class="fas fa-folder-plus"></i></a>';
            
            // Botón para "Contratos" - Subir contratos específicamente
            echo '<a href="subir_documentohaci.php?id=' . $cliente_lote_id . '&tipo=contrato" class="action-btn" title="Subir Contrato"><i class="fas fa-file-contract"></i></a>';
            
            // Botón para Eliminar (mantener la lógica existente para eliminar)
            $identificador_eliminar = isset($cliente['cliente_id']) ? $cliente['cliente_id'] : 
                                     (isset($cliente['id_cliente']) ? $cliente['id_cliente'] : 
                                     (isset($cliente['dni']) ? $cliente['dni'] : ''));
            echo '<button type="button" onclick="confirmarEliminar(\'' . $identificador_eliminar . '\')" class="action-btn" title="Eliminar"><i class="fas fa-trash-alt"></i></button>';
        }
        ?>
    </div>
</td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px;">
                                <i class="fas fa-search" style="font-size: 3rem; color: #ddd; margin-bottom: 15px;"></i>
                                <p>No se encontraron clientes que coincidan con los criterios de búsqueda</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($totalPaginas > 1): ?>
            <div class="pagination-container">
                <ul class="pagination">
                    <?php if ($pagina > 1): ?>
                        <li class="pagination-item">
                            <a href="?pagina=1<?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?><?php echo !empty($filtroEstado) ? '&estado=' . urlencode($filtroEstado) : ''; ?>" class="pagination-link">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                        </li>
                        <li class="pagination-item">
                            <a href="?pagina=<?php echo $pagina - 1; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?><?php echo !empty($filtroEstado) ? '&estado=' . urlencode($filtroEstado) : ''; ?>" class="pagination-link">
                                <i class="fas fa-angle-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php
                    $inicio_paginas = max(1, $pagina - 2);
                    $fin_paginas = min($totalPaginas, $pagina + 2);
                    
                    for ($i = $inicio_paginas; $i <= $fin_paginas; $i++): ?>
                        <li class="pagination-item">
                            <a href="?pagina=<?php echo $i; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?><?php echo !empty($filtroEstado) ? '&estado=' . urlencode($filtroEstado) : ''; ?>" class="pagination-link <?php echo ($i == $pagina) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($pagina < $totalPaginas): ?>
                        <li class="pagination-item">
                            <a href="?pagina=<?php echo $pagina + 1; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?><?php echo !empty($filtroEstado) ? '&estado=' . urlencode($filtroEstado) : ''; ?>" class="pagination-link">
                                <i class="fas fa-angle-right"></i>
                            </a>
                        </li>
                        <li class="pagination-item">
                            <a href="?pagina=<?php echo $totalPaginas; ?><?php echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : ''; ?><?php echo !empty($filtroEstado) ? '&estado=' . urlencode($filtroEstado) : ''; ?>" class="pagination-link">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="btn-container">
            <a href="selvacliente.php" class="fancy-btn primary-btn">
                <i class="fas fa-user-plus"></i> Nuevo Cliente
            </a>
            <a href="excelselva.php" class="fancy-btn secondary-btn">
                <i class="fas fa-file-excel"></i> Exportar a Excel
            </a>
            <a href="selvadash.php" class="fancy-btn secondary-btn">
                <i class="fas fa-chart-bar"></i> Ver Reportes
            </a>
        </div>
        
        <div class="footer-section">
            <p>Sistema de Gestión de Clientes &copy; <?php echo date('Y'); ?> | Desarrollado para la administración de lotes</p>
        </div>
    </div>
    <script>
         
        const botonMenu = document.getElementById('boton_menu');
        const navPrincipal = document.getElementById('nav_principal');
        const overlayMenu = document.getElementById('overlay_menu');
        
        if (botonMenu && navPrincipal) {
            botonMenu.addEventListener('click', () => {
              botonMenu.classList.toggle('activo');
              navPrincipal.classList.toggle('menu_visible');
              if (overlayMenu) {
                overlayMenu.classList.toggle('visible');
              }
              document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
            });
        }
        
        if (overlayMenu) {
            overlayMenu.addEventListener('click', () => {
              if (botonMenu) botonMenu.classList.remove('activo');
              if (navPrincipal) navPrincipal.classList.remove('menu_visible');
              overlayMenu.classList.remove('visible');
              document.body.style.overflow = '';
            });
        }
        
        // Efecto de scroll para header
        const headerPrincipal = document.getElementById('header_principal');
        const logoImg = document.getElementById('logo_img');
        
        if (headerPrincipal) {
            window.addEventListener('scroll', () => {
              if (window.scrollY > 30) {
                headerPrincipal.classList.add('scrolled');
              } else {
                headerPrincipal.classList.remove('scrolled');
              }
            });
        }
        
        // Función para confirmar eliminación
        function confirmarEliminar(id) {
            if (confirm('¿Está seguro que desea eliminar este cliente? Esta acción no se puede deshacer.')) {
                window.location.href = 'eliminar_clienteselva.php?id=' + id;
            }
        }
        
        // Validación del formulario
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const dni = document.getElementById('dni')?.value;
            const nombres = document.getElementById('nombres')?.value;
            const apellidos = document.getElementById('apellidos')?.value;
            const manzana = document.getElementById('manzana')?.value;
            const lote = document.getElementById('lote')?.value;
            const precio = document.getElementById('precio_lote')?.value;
            
            if (!dni || !nombres || !apellidos || !manzana || !lote || !precio) {
                alert('Por favor, complete todos los campos obligatorios.');
                e.preventDefault();
                return false;
            }
            
            // Validar DNI (debe tener 8 dígitos)
            if (!/^\d{8}$/.test(dni)) {
                alert('El DNI debe tener exactamente 8 dígitos.');
                e.preventDefault();
                return false;
            }
            
            // Validar precio
            if (parseFloat(precio) <= 0) {
                alert('El precio del lote debe ser mayor que 0.');
                e.preventDefault();
                return false;
            }
            
            return true;
        });
        document.addEventListener('DOMContentLoaded', function() {
    const dniInput = document.getElementById('dni');
    
    if (dniInput) {
        // Agregar evento cuando el usuario termine de escribir el DNI
        dniInput.addEventListener('blur', function() {
            const dni = this.value.trim();
            
            // Verificar que el DNI tenga exactamente 8 dígitos
            if (dni.length === 8 && /^\d{8}$/.test(dni)) {
                buscarClientePorDNI(dni);
            }
        });
        
        // También verificar cuando se presiona Enter en el campo DNI
        dniInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const dni = this.value.trim();
                if (dni.length === 8 && /^\d{8}$/.test(dni)) {
                    buscarClientePorDNI(dni);
                }
            }
        });
    }
});

function buscarClientePorDNI(dni) {
    // Mostrar indicador de carga
    mostrarIndicadorCarga(true);
    
    // Crear FormData para enviar la petición
    const formData = new FormData();
    formData.append('action', 'buscar_dni');
    formData.append('dni', dni);
    
    // Realizar petición AJAX al mismo archivo
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        mostrarIndicadorCarga(false);
        
        if (data.success && data.cliente) {
            // Llenar los campos con los datos encontrados
            rellenarCampos(data.cliente);
            mostrarMensaje('Datos del cliente encontrados y cargados automáticamente', 'success');
        } else if (data.message) {
            // DNI no encontrado - no mostrar error, es normal para clientes nuevos
            console.log('DNI no encontrado en registros anteriores - cliente nuevo');
        }
    })
    .catch(error => {
        mostrarIndicadorCarga(false);
        console.error('Error al buscar cliente:', error);
        mostrarMensaje('Error al buscar los datos del cliente', 'error');
    });
}

function rellenarCampos(cliente) {
    // Solo rellenar si los campos están vacíos para no sobrescribir datos ya ingresados
    const campos = {
        'nombres': cliente.nombres,
        'apellidos': cliente.apellidos,
        'telefono': cliente.telefono,
        'direccion': cliente.direccion
    };
    
    Object.keys(campos).forEach(campo => {
        const input = document.getElementById(campo);
        if (input && (!input.value || input.value.trim() === '') && campos[campo]) {
            input.value = campos[campo];
            // Agregar efecto visual para mostrar que se llenó automáticamente
            input.classList.add('auto-filled');
            setTimeout(() => {
                input.classList.remove('auto-filled');
            }, 2000);
        }
    });
}

function mostrarIndicadorCarga(mostrar) {
    const dniInput = document.getElementById('dni');
    if (mostrar) {
        dniInput.classList.add('loading');
        dniInput.style.backgroundImage = "url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M21 12a9 9 0 1 1-6.219-8.56\"/></svg>')";
        dniInput.style.backgroundSize = "20px 20px";
        dniInput.style.backgroundPosition = "right 10px center";
        dniInput.style.backgroundRepeat = "no-repeat";
        dniInput.style.animation = "spin 1s linear infinite";
    } else {
        dniInput.classList.remove('loading');
        dniInput.style.backgroundImage = "";
        dniInput.style.animation = "";
    }
}

function mostrarMensaje(mensaje, tipo) {
    // Crear elemento de mensaje
    const messageDiv = document.createElement('div');
    messageDiv.className = `alert alert-${tipo === 'success' ? 'success' : 'warning'} auto-message`;
    messageDiv.textContent = mensaje;
    messageDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 300px;
        padding: 10px 15px;
        border-radius: 5px;
        font-size: 14px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.3s ease;
    `;
    
    if (tipo === 'success') {
        messageDiv.style.backgroundColor = '#d4edda';
        messageDiv.style.color = '#155724';
        messageDiv.style.border = '1px solid #c3e6cb';
    } else {
        messageDiv.style.backgroundColor = '#fff3cd';
        messageDiv.style.color = '#856404';
        messageDiv.style.border = '1px solid #ffeaa7';
    }
    
    document.body.appendChild(messageDiv);
    
    // Animación de entrada
    setTimeout(() => {
        messageDiv.style.opacity = '1';
        messageDiv.style.transform = 'translateX(0)';
    }, 100);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        messageDiv.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 300);
    }, 3000);
}

// CSS para efectos visuales
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    .auto-filled {
        background-color: #e8f5e8 !important;
        border-color: #28a745 !important;
        transition: all 0.3s ease;
    }
    
    .loading {
        background-color: #f8f9fa !important;
    }
`;
document.head.appendChild(style);
    </script>
</body>
</html>