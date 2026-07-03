<?php
require_once 'verificar_permisos.php';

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
$username = "u188616411_amelia";
$password = "Piero2007-";
$dbname = "u188616411_amelia";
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
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'actualizar_cliente') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $id_actualizar = intval($_POST['id_cliente']);
        
        // Verificar que el cliente existe
        $checkSql = "SELECT * FROM clientes WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $id_actualizar);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Cliente no encontrado");
        }
        
        $cliente_actual = $checkResult->fetch_assoc();
        $checkStmt->close();
        
        // Verificar permisos
        if (!puedeVerTodo() && $cliente_actual['asesor'] != $_SESSION['asesor_nombre']) {
            throw new Exception("No tiene permisos para editar este cliente");
        }
        
        // Recoger datos del formulario
        $nombres = mysqli_real_escape_string($conn, $_POST['nombres']);
        $apellidos = mysqli_real_escape_string($conn, $_POST['apellidos']);
        $dni = mysqli_real_escape_string($conn, $_POST['dni']);
        $fecha_limite_pago = isset($_POST['fecha_limite_pago']) && !empty($_POST['fecha_limite_pago']) ? mysqli_real_escape_string($conn, $_POST['fecha_limite_pago']) : null;
        $tasa_interes_upd  = isset($_POST['tasa_interes']) ? floatval($_POST['tasa_interes']) : 0;
        $plazo_meses_upd   = isset($_POST['plazo_meses'])  ? intval($_POST['plazo_meses'])   : 1;
        $cuota_mensual_upd = isset($_POST['cuota_mensual'])? floatval($_POST['cuota_mensual']): 0;
        $cotitular_nombres   = isset($_POST['cotitular_nombres'])   ? mysqli_real_escape_string($conn, $_POST['cotitular_nombres'])   : '';
        $cotitular_apellidos = isset($_POST['cotitular_apellidos']) ? mysqli_real_escape_string($conn, $_POST['cotitular_apellidos']) : '';
        $cotitular_dni       = isset($_POST['cotitular_dni'])       ? mysqli_real_escape_string($conn, $_POST['cotitular_dni'])       : '';
        $cotitular_telefono  = isset($_POST['cotitular_telefono'])  ? mysqli_real_escape_string($conn, $_POST['cotitular_telefono'])  : '';
        $manzana = mysqli_real_escape_string($conn, $_POST['manzana']);
        $lote = mysqli_real_escape_string($conn, $_POST['lote']);
        $telefono = mysqli_real_escape_string($conn, $_POST['telefono']);
        $direccion = mysqli_real_escape_string($conn, $_POST['direccion']);
        $estado = strtolower(trim($_POST['estado']));
        
        // Manejo de asesor
        if (puedeVerTodo()) {
            $asesor = mysqli_real_escape_string($conn, $_POST['asesor']);
        } else {
            $asesor = $_SESSION['asesor_nombre'];
        }
        
        // Verificar que no exista otro cliente con la misma manzana y lote
        $checkDupSql = "SELECT id FROM clientes WHERE manzana = ? AND lote = ? AND id != ? AND estado != 'desistido'";
        $checkDupStmt = $conn->prepare($checkDupSql);
        $checkDupStmt->bind_param("ssi", $manzana, $lote, $id_actualizar);
        $checkDupStmt->execute();
        $checkDupResult = $checkDupStmt->get_result();
        
        if ($checkDupResult->num_rows > 0) {
            throw new Exception("Ya existe otro cliente en Manzana " . $manzana . " Lote " . $lote);
        }
        $checkDupStmt->close();
        
        // Actualizar cliente
$updateSql = "UPDATE clientes SET
              nombres = ?,
              apellidos = ?,
              dni = ?,
              manzana = ?,
              lote = ?,
              telefono = ?,
              direccion = ?,
              precio_lote = ?,
              cuota_mensual = ?,
              tasa_interes = ?,
              plazo_meses = ?,
              estado = ?,
              asesor = ?,
              cotitular_nombres = ?,
              cotitular_apellidos = ?,
              cotitular_dni = ?,
              cotitular_telefono = ?,
              fecha_limite_pago = ?
              WHERE id = ?";

$updateStmt = $conn->prepare($updateSql);

// Obtener precio_lote del POST
$precio_lote = floatval($_POST['precio_lote']);

$updateStmt->bind_param("sssssssdddississssi",
    $nombres,
    $apellidos,
    $dni,
    $manzana,
    $lote,
    $telefono,
    $direccion,
    $precio_lote,
    $cuota_mensual_upd,
    $tasa_interes_upd,
    $plazo_meses_upd,
    $estado,
    $asesor,
    $cotitular_nombres,
    $cotitular_apellidos,
    $cotitular_dni,
    $cotitular_telefono,
    $fecha_limite_pago,
    $id_actualizar
);
        
        if ($updateStmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Cliente actualizado exitosamente';
        } else {
            throw new Exception("Error al actualizar: " . $updateStmt->error);
        }
        
        $updateStmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'obtener_cliente') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => '', 'cliente' => null];
    
    try {
        $id = intval($_POST['id']);
        
        $sql = "SELECT * FROM clientes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $cliente = $result->fetch_assoc();
            
            // Verificar permisos
            if (!puedeVerTodo() && $cliente['asesor'] != $_SESSION['asesor_nombre']) {
                throw new Exception("No tiene permisos para ver este cliente");
            }
            
            $response['success'] = true;
            $response['cliente'] = $cliente;
        } else {
            throw new Exception("Cliente no encontrado");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'eliminar_cliente') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $id = intval($_POST['id']);
        
        // Verificar que el cliente existe
        $checkSql = "SELECT * FROM clientes WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows === 0) {
            throw new Exception("Cliente no encontrado");
        }
        
        $cliente = $checkResult->fetch_assoc();
        $checkStmt->close();
        
        // Verificar permisos
        if (!puedeVerTodo() && $cliente['asesor'] != $_SESSION['asesor_nombre']) {
            throw new Exception("No tiene permisos para eliminar este cliente");
        }
        
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // Eliminar pagos relacionados si existen
            $deletePagosSql = "DELETE FROM pagos WHERE cliente_lote_id = ?";
            $deletePagosStmt = $conn->prepare($deletePagosSql);
            if ($deletePagosStmt) {
                $deletePagosStmt->bind_param("i", $id);
                $deletePagosStmt->execute();
                $deletePagosStmt->close();
            }
            
            // Eliminar ingresos relacionados si existen
            $deleteIngresosSql = "DELETE FROM ingresos WHERE cliente_lote_id = ?";
            $deleteIngresosStmt = $conn->prepare($deleteIngresosSql);
            if ($deleteIngresosStmt) {
                $deleteIngresosStmt->bind_param("i", $id);
                $deleteIngresosStmt->execute();
                $deleteIngresosStmt->close();
            }
            
            // Eliminar documentos relacionados si existe la tabla
            $checkDocTable = $conn->query("SHOW TABLES LIKE 'documentos'");
            if ($checkDocTable && $checkDocTable->num_rows > 0) {
                $deleteDocsSql = "DELETE FROM documentos WHERE cliente_id = ?";
                $deleteDocsStmt = $conn->prepare($deleteDocsSql);
                if ($deleteDocsStmt) {
                    $deleteDocsStmt->bind_param("i", $id);
                    $deleteDocsStmt->execute();
                    $deleteDocsStmt->close();
                }
            }
            
            // Eliminar el cliente
            $deleteClienteSql = "DELETE FROM clientes WHERE id = ?";
            $deleteClienteStmt = $conn->prepare($deleteClienteSql);
            $deleteClienteStmt->bind_param("i", $id);
            
            if ($deleteClienteStmt->execute()) {
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Cliente eliminado exitosamente';
            } else {
                throw new Exception("Error al eliminar el cliente");
            }
            
            $deleteClienteStmt->close();
            
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

function obtenerAsesoresDisponibles($conn) {
    $asesores = [];
    
    try {
        // 🔥 CREAR CONEXIÓN A LA BD DE USUARIOS (pedregal)
        $conn_usuarios = new mysqli("localhost", "u188616411_info", "jU3uw&*K6t", "u188616411_info");
        
        if ($conn_usuarios->connect_error) {
            throw new Exception("Error conectando a BD usuarios: " . $conn_usuarios->connect_error);
        }
        
        $conn_usuarios->set_charset("utf8");
        
        $sql = "SELECT DISTINCT nombre, rol 
                FROM usuarios 
                WHERE rol IN ('asesor', 'gerencia', 'dueño', 'admin', 'administracion')
                ORDER BY nombre ASC";
        
        $result = $conn_usuarios->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $asesores[] = [
                    'nombre' => $row['nombre'],
                    'rol' => $row['rol']
                ];
            }
            error_log("✅ Asesores encontrados: " . count($asesores));
        } else {
            error_log("❌ No se encontraron asesores en la BD");
        }
        
        // Cerrar conexión secundaria
        $conn_usuarios->close();
        
    } catch (Exception $e) {
        error_log("💥 Error al obtener asesores: " . $e->getMessage());
    }
    
    return $asesores;
}
// ==========================================
// FUNCIÓN MEJORADA: CONFIGURAR PERMISOS POR ROLES
// ==========================================
function configurarAsesorSesion() {
    // Ya no necesitamos el array de configuración hardcodeado
    // Ahora todo viene de la base de datos a través del login
    
    // El rol ya viene configurado desde acceso.php
    $rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'asesor';
    
    // El nombre del responsable ya viene configurado
    $responsable_nombre = isset($_SESSION['responsable_nombre']) ? $_SESSION['responsable_nombre'] : $_SESSION['nombre'];
    
    // Determinar si puede ver todo basado en el ROL
    // Gerencia y Dueño pueden ver todo
$puede_ver_todo = in_array($rol, ['gerencia', 'dueño', 'admin', 'administracion']);
    
    // Actualizar variables de sesión
    $_SESSION['rol'] = $rol;
    $_SESSION['asesor_nombre'] = $responsable_nombre;
    $_SESSION['puede_ver_todo'] = $puede_ver_todo;
    
    // Log para depuración
    error_log("Usuario: {$_SESSION['usuario']} - Rol: $rol - Responsable: $responsable_nombre - Ver todo: " . ($puede_ver_todo ? 'Sí' : 'No'));
}

if (isset($_POST['action']) && $_POST['action'] === 'desistir_cliente') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $cliente_id = isset($_POST['cliente_id']) ? intval($_POST['cliente_id']) : 0;
        $monto_devolucion = isset($_POST['monto_devolucion']) ? floatval($_POST['monto_devolucion']) : 0;
        $motivo = isset($_POST['motivo_desistimiento']) ? trim($_POST['motivo_desistimiento']) : '';
        $cronograma_devolucion = isset($_POST['cronograma_devolucion']) && !empty($_POST['cronograma_devolucion']) ? $_POST['cronograma_devolucion'] : null;
        $cuotas_json = $cronograma_devolucion ? json_decode($cronograma_devolucion, true) : null;
        $cuotas_devolucion = $cuotas_json ? count($cuotas_json) : (isset($_POST['cuotas_devolucion']) ? intval($_POST['cuotas_devolucion']) : 1);
        $fecha_inicio_devolucion = ($cuotas_json && !empty($cuotas_json[0]['fecha_venc'])) ? $cuotas_json[0]['fecha_venc'] : (isset($_POST['fecha_inicio_devolucion']) && !empty($_POST['fecha_inicio_devolucion']) ? $_POST['fecha_inicio_devolucion'] : null);
        $notas_devolucion = isset($_POST['notas_devolucion']) ? trim($_POST['notas_devolucion']) : '';
        
        if ($cliente_id <= 0) {
            throw new Exception('ID de cliente inválido');
        }
        
        if ($monto_devolucion < 0) {
            throw new Exception('El monto de devolución no puede ser negativo');
        }
        
        // PASO 1: Obtener datos del cliente original
        $stmtCliente = $conn->prepare("
            SELECT id, manzana, lote, dni, nombres, apellidos, estado 
            FROM clientes 
            WHERE id = ?
            LIMIT 1
        ");
        
        $stmtCliente->bind_param("i", $cliente_id);
        $stmtCliente->execute();
        $resultCliente = $stmtCliente->get_result();
        
        if ($resultCliente->num_rows == 0) {
            throw new Exception("Cliente no encontrado");
        }
        
        $cliente = $resultCliente->fetch_assoc();
        $stmtCliente->close();
        
        // Verificar si ya está desistido
        if (strtolower(trim($cliente['estado'])) === 'desistido') {
            throw new Exception("Este cliente ya está marcado como desistido");
        }
        
        $manzana = $cliente['manzana'];
        $lote = $cliente['lote'];
        $dni = $cliente['dni'];
        $nombre_completo = $cliente['nombres'] . ' ' . $cliente['apellidos'];
        
        // PASO 2: Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // 1. PRIMERO: Eliminar cualquier duplicado que exista con el mismo DNI y diferente ID
            $deleteDuplicados = $conn->prepare("
                DELETE FROM clientes 
                WHERE dni = ? AND id != ?
            ");
            
            $deleteDuplicados->bind_param("si", $dni, $cliente_id);
            $deleteDuplicados->execute();
            $duplicados_eliminados = $deleteDuplicados->affected_rows;
            $deleteDuplicados->close();
            
            if ($duplicados_eliminados > 0) {
                error_log("🗑️ Eliminados $duplicados_eliminados duplicados del DNI $dni");
            }
            
            // 2. Actualizar SOLO el registro original a 'desistido'
            $stmtUpdateCliente = $conn->prepare("
                UPDATE clientes
                SET estado = 'desistido',
                    fecha_desistimiento = CURDATE(),
                    cuotas_devolucion = ?,
                    fecha_inicio_devolucion = ?,
                    notas_devolucion = ?,
                    cronograma_devolucion = ?
                WHERE id = ?
                LIMIT 1
            ");

            $stmtUpdateCliente->bind_param("isssi", $cuotas_devolucion, $fecha_inicio_devolucion, $notas_devolucion, $cronograma_devolucion, $cliente_id);
            
            if (!$stmtUpdateCliente->execute()) {
                throw new Exception("Error al actualizar estado: " . $stmtUpdateCliente->error);
            }
            
            $filasAfectadas = $stmtUpdateCliente->affected_rows;
            $stmtUpdateCliente->close();
            
            if ($filasAfectadas === 0) {
                throw new Exception("No se pudo actualizar el cliente");
            }
            
            error_log("✅ Cliente ID $cliente_id actualizado a DESISTIDO");
            
            // 3. Liberar el lote
            $checkLotesTable = $conn->query("SHOW TABLES LIKE 'lotes'");
            if ($checkLotesTable && $checkLotesTable->num_rows > 0) {
                $stmtUpdateLote = $conn->prepare("
                    UPDATE lotes 
                    SET estado = 'Libre'
                    WHERE manzana = ? AND lote = ?
                    LIMIT 1
                ");
                
                $stmtUpdateLote->bind_param("ss", $manzana, $lote);
                $stmtUpdateLote->execute();
                error_log("✅ Lote $manzana-$lote liberado");
                $stmtUpdateLote->close();
            }
            
            // 4. Registrar egreso por devolución
            if ($monto_devolucion > 0) {
                $fecha_actual = date('Y-m-d');
                $categoria = 'Desistimientos';
                
                $descripcion_egreso = "Devolución por desistimiento - Cliente: $nombre_completo (DNI: $dni) - Lote: $manzana-$lote";
                
                if (!empty($motivo)) {
                    $descripcion_egreso .= " - Motivo: $motivo";
                }
                
                $stmtEgreso = $conn->prepare("
                    INSERT INTO egresos (fecha, categoria, monto, descripcion) 
                    VALUES (?, ?, ?, ?)
                ");
                
                $stmtEgreso->bind_param("ssds", 
                    $fecha_actual, 
                    $categoria, 
                    $monto_devolucion, 
                    $descripcion_egreso
                );
                
                if (!$stmtEgreso->execute()) {
                    throw new Exception("Error al registrar egreso: " . $stmtEgreso->error);
                }
                
                $stmtEgreso->close();
                error_log("💰 Egreso registrado: S/. $monto_devolucion");
            }
            
            // 5. VERIFICACIÓN FINAL: Confirmar que solo existe 1 registro con este DNI
            $verificar = $conn->prepare("
                SELECT COUNT(*) as total 
                FROM clientes 
                WHERE dni = ?
            ");
            
            $verificar->bind_param("s", $dni);
            $verificar->execute();
            $resultVerif = $verificar->get_result();
            $totalRegistros = $resultVerif->fetch_assoc()['total'];
            $verificar->close();
            
            if ($totalRegistros > 1) {
                error_log("⚠️ ADVERTENCIA: Existen $totalRegistros registros con DNI $dni");
                // Eliminar duplicados excepto el que acabamos de actualizar
                $limpiar = $conn->prepare("DELETE FROM clientes WHERE dni = ? AND id != ?");
                $limpiar->bind_param("si", $dni, $cliente_id);
                $limpiar->execute();
                $limpiar->close();
                error_log("🧹 Limpieza de duplicados completada");
            }
            
            // 6. Confirmar transacción
            $conn->commit();
            
            error_log("✅ DESISTIMIENTO COMPLETO: $nombre_completo - DNI: $dni - Lote: $manzana-$lote");
            
            $response['success'] = true;
            $response['message'] = "Desistimiento procesado exitosamente.";
            $response['cliente'] = $nombre_completo;
            $response['lote'] = "$manzana-$lote";
            $response['monto_devuelto'] = $monto_devolucion;
            
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
        error_log("❌ Error en desistimiento: " . $e->getMessage());
    }
    
    echo json_encode($response);
    exit;
}
// ==========================================
// MANEJO DE COMENTARIOS DE CLIENTES
// ==========================================
// ==========================================
// MANEJO DE COMENTARIOS DE CLIENTES
// ==========================================

if (isset($_POST['action']) && $_POST['action'] === 'obtener_comentarios') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'comentarios' => []];
    
    try {
        $cliente_id = intval($_POST['cliente_id']);
        
        // Verificar si la tabla de comentarios existe
        $checkTable = $conn->query("SHOW TABLES LIKE 'comentarios_clientes'");
        
        if ($checkTable->num_rows == 0) {
            // Crear tabla si no existe
            $createTable = "CREATE TABLE comentarios_clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id INT NOT NULL,
                usuario VARCHAR(100) NOT NULL,
                comentario TEXT NOT NULL,
                fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
            )";
            $conn->query($createTable);
        }
        
        // Obtener comentarios
        $sql = "SELECT * FROM comentarios_clientes 
                WHERE cliente_id = ? 
                ORDER BY fecha_creacion DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $comentarios = [];
        while ($row = $result->fetch_assoc()) {
            $comentarios[] = $row;
        }
        
        $stmt->close();
        
        $response['success'] = true;
        $response['comentarios'] = $comentarios;
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'agregar_comentario') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $cliente_id = intval($_POST['cliente_id']);
        $comentario = trim($_POST['comentario']);
        $usuario = $_SESSION['usuario'];
        
        if (empty($comentario)) {
            throw new Exception("El comentario no puede estar vacío");
        }
        
        // Insertar comentario
        $sql = "INSERT INTO comentarios_clientes (cliente_id, usuario, comentario) 
                VALUES (?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $cliente_id, $usuario, $comentario);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Comentario agregado exitosamente';
        } else {
            throw new Exception("Error al guardar el comentario");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'editar_comentario') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $comentario_id = intval($_POST['comentario_id']);
        $nuevo_comentario = trim($_POST['comentario']);
        $usuario = $_SESSION['usuario'];
        
        if (empty($nuevo_comentario)) {
            throw new Exception("El comentario no puede estar vacío");
        }
        
        // Verificar que el comentario pertenece al usuario (o es admin)
        $checkSql = "SELECT usuario FROM comentarios_clientes WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $comentario_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Comentario no encontrado");
        }
        
        $comentarioData = $result->fetch_assoc();
        $checkStmt->close();
        
        // Solo el autor o admin/gerencia puede editar
        if ($comentarioData['usuario'] !== $usuario && !puedeVerTodo()) {
            throw new Exception("No tiene permisos para editar este comentario");
        }
        
        // Actualizar comentario
        $sql = "UPDATE comentarios_clientes SET comentario = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nuevo_comentario, $comentario_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Comentario actualizado exitosamente';
        } else {
            throw new Exception("Error al actualizar el comentario");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'eliminar_comentario') {
    header('Content-Type: application/json');
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        $comentario_id = intval($_POST['comentario_id']);
        $usuario = $_SESSION['usuario'];
        
        // Verificar que el comentario pertenece al usuario (o es admin)
        $checkSql = "SELECT usuario FROM comentarios_clientes WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("i", $comentario_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Comentario no encontrado");
        }
        
        $comentarioData = $result->fetch_assoc();
        $checkStmt->close();
        
        // Solo el autor o admin/gerencia puede eliminar
        if ($comentarioData['usuario'] !== $usuario && !puedeVerTodo()) {
            throw new Exception("No tiene permisos para eliminar este comentario");
        }
        
        // Eliminar comentario
        $sql = "DELETE FROM comentarios_clientes WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $comentario_id);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Comentario eliminado exitosamente';
        } else {
            throw new Exception("Error al eliminar el comentario");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}
// Configurar la sesión del asesor
configurarAsesorSesion();
error_log("=== DEBUG MAX ===");
error_log("Usuario: " . ($_SESSION['usuario'] ?? 'NO DEFINIDO'));
error_log("Rol: " . ($_SESSION['rol'] ?? 'NO DEFINIDO'));
error_log("Puede ver todo: " . (puedeVerTodo() ? 'SÍ' : 'NO'));
error_log("Responsable: " . ($_SESSION['responsable_nombre'] ?? 'NO DEFINIDO'));
error_log("Asesor nombre: " . ($_SESSION['asesor_nombre'] ?? 'NO DEFINIDO'));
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
    // Si puede ver todo (gerencia/dueño), usar Missael como default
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

        // Auto-agregar columnas de co-titular si no existen
        $cotitular_cols = [
            'cotitular_nombres'      => 'VARCHAR(100) NULL',
            'cotitular_apellidos'    => 'VARCHAR(100) NULL',
            'cotitular_dni'          => 'VARCHAR(20) NULL',
            'cotitular_telefono'     => 'VARCHAR(20) NULL',
            'fecha_limite_pago'      => 'DATE NULL',
            'cuotas_devolucion'      => 'INT DEFAULT 1',
            'fecha_inicio_devolucion'=> 'DATE NULL',
            'notas_devolucion'       => 'TEXT NULL',
            'tasa_interes'           => 'DECIMAL(5,2) DEFAULT 0',
            'plazo_meses'            => 'INT DEFAULT 1',
            'cronograma_devolucion'  => 'TEXT NULL',
        ];
        foreach ($cotitular_cols as $col => $def) {
            if (!in_array($col, $existing_columns)) {
                $conn->query("ALTER TABLE clientes ADD COLUMN $col $def");
                $existing_columns[] = $col;
            }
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
        'fecha_limite_pago' => '',
        'tasa_interes' => 0,
        'plazo_meses' => 1,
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
            if ($column_info && $column_info['Type'] != "enum('financiamiento','reservado','contado','desistido')") {
                echo "<div class='alert alert-warning'>La columna 'estado' existe pero no es del tipo correcto. Ejecute el siguiente SQL para corregirla:</div>";
                echo "<pre>ALTER TABLE clientes MODIFY COLUMN estado ENUM('financiamiento', 'reservado', 'contado', 'desistido') NOT NULL DEFAULT 'reservado';</pre>";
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
        $cliente['apellidos'] = isset($_POST['apellidos']) ? mysqli_real_escape_string($conn, $_POST['apellidos']) : '';
        $cliente['dni'] = isset($_POST['dni']) ? mysqli_real_escape_string($conn, $_POST['dni']) : '';
        $cliente['cotitular_nombres']   = isset($_POST['cotitular_nombres'])   ? mysqli_real_escape_string($conn, $_POST['cotitular_nombres'])   : '';
        $cliente['cotitular_apellidos'] = isset($_POST['cotitular_apellidos']) ? mysqli_real_escape_string($conn, $_POST['cotitular_apellidos']) : '';
        $cliente['cotitular_dni']       = isset($_POST['cotitular_dni'])       ? mysqli_real_escape_string($conn, $_POST['cotitular_dni'])       : '';
        $cliente['cotitular_telefono']  = isset($_POST['cotitular_telefono'])  ? mysqli_real_escape_string($conn, $_POST['cotitular_telefono'])  : '';
        $cliente['manzana'] = isset($_POST['manzana']) ? mysqli_real_escape_string($conn, $_POST['manzana']) : '';
        $cliente['lote'] = isset($_POST['lote']) ? mysqli_real_escape_string($conn, $_POST['lote']) : '';
        $cliente['precio_lote']  = isset($_POST['precio_lote'])  ? floatval($_POST['precio_lote'])  : 0;
        $cliente['cuota_mensual']= isset($_POST['cuota_mensual'])? floatval($_POST['cuota_mensual']): 0;
        $cliente['tasa_interes'] = isset($_POST['tasa_interes']) ? floatval($_POST['tasa_interes']) : 0;
        $cliente['plazo_meses']  = isset($_POST['plazo_meses'])  ? intval($_POST['plazo_meses'])    : 1;
        $cliente['telefono'] = isset($_POST['telefono']) ? mysqli_real_escape_string($conn, $_POST['telefono']) : '';
        $cliente['direccion'] = isset($_POST['direccion']) ? mysqli_real_escape_string($conn, $_POST['direccion']) : '';
        $cliente['fecha_registro'] = isset($_POST['fecha_registro']) ? mysqli_real_escape_string($conn, $_POST['fecha_registro']) : date('Y-m-d');
        $cliente['fecha_limite_pago'] = isset($_POST['fecha_limite_pago']) && !empty($_POST['fecha_limite_pago']) ? mysqli_real_escape_string($conn, $_POST['fecha_limite_pago']) : null;
        
        // LÓGICA CORREGIDA PARA ASIGNACIÓN DE ASESOR
        if (puedeVerTodo()) {
            // Si puede ver todo (gerencia/dueño), puede elegir el asesor del formulario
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
        
        // Ignorar clientes desistidos para permitir reutilizar el lote
        $checkSql = "SELECT * FROM clientes WHERE manzana = ? AND lote = ? AND estado != 'desistido'";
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
            $sql = "INSERT INTO clientes (nombres, apellidos, dni, manzana, lote, precio_lote, cuota_mensual, tasa_interes, plazo_meses, telefono, direccion, fecha_registro, estado, asesor, cotitular_nombres, cotitular_apellidos, cotitular_dni, cotitular_telefono, fecha_limite_pago)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if ($stmt === false) {
                throw new Exception("Error al preparar la consulta de inserción: " . $conn->error);
            }

            $stmt->bind_param("sssssdddissssssssss",
                $cliente['nombres'],
                $cliente['apellidos'],
                $cliente['dni'],
                $cliente['manzana'],
                $cliente['lote'],
                $cliente['precio_lote'],
                $cliente['cuota_mensual'],
                $cliente['tasa_interes'],
                $cliente['plazo_meses'],
                $cliente['telefono'],
                $cliente['direccion'],
                $cliente['fecha_registro'],
                $cliente['estado'],
                $cliente['asesor'],
                $cliente['cotitular_nombres'],
                $cliente['cotitular_apellidos'],
                $cliente['cotitular_dni'],
                $cliente['cotitular_telefono'],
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
                'manzana' => $cliente['manzana'],
                'lote' => $cliente['lote'],
                'precio_lote' => $cliente['precio_lote'],
                'cuota_mensual' => '',
                'telefono' => '',
                'direccion' => '',
                'fecha_registro' => date('Y-m-d'),
                'estado' => 'reservado',
                'asesor' => $asesor_default,
                'cotitular_nombres' => '',
                'cotitular_apellidos' => '',
                'cotitular_dni' => '',
                'cotitular_telefono' => '',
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

// ==========================================
// ESTADÍSTICAS CON FILTRO DE ASESOR - DINÁMICO
// ==========================================

$totalClientes = 0;
$clientesReservados = 0;
$clientesFinanciamiento = 0;
$clientesContado = 0;
$clientesDesistidos = 0;
$totalMonto = 0;
$stats = [];
$asesores_stats = [];

// Aplicar filtro de asesor a las estadísticas
$filtroAsesor = obtenerFiltroAsesor($conn);

// Consulta base de estadísticas
$statsQuery = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'reservado' THEN 1 ELSE 0 END) as reservados,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'financiamiento' THEN 1 ELSE 0 END) as financiamiento,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'contado' THEN 1 ELSE 0 END) as contado,
    SUM(CASE WHEN LOWER(TRIM(estado)) = 'desistido' THEN 1 ELSE 0 END) as desistidos,
    SUM(precio_lote) as monto_total
FROM clientes WHERE 1=1" . $filtroAsesor;

$statsResult = $conn->query($statsQuery);

if ($statsResult && $statsResult->num_rows > 0) {
    $stats = $statsResult->fetch_assoc();
    $totalClientes = $stats['total'];
    $clientesReservados = $stats['reservados'];
    $clientesFinanciamiento = $stats['financiamiento'];
    $clientesContado = $stats['contado'];
    $clientesDesistidos = $stats['desistidos'];
    $totalMonto = $stats['monto_total'];
}

// 🔥 OBTENER ASESORES DESDE LA TABLA CLIENTES 🔥
if (puedeVerTodo()) {
    try {
        // Obtener asesores únicos de la tabla clientes con su conteo
        $asesoresQuery = "SELECT 
                            TRIM(asesor) as nombre_asesor,
                            COUNT(*) as total_clientes
                          FROM clientes
                          WHERE asesor IS NOT NULL 
                          AND TRIM(asesor) != ''
                          AND estado != 'desistido'
                          GROUP BY TRIM(asesor)
                          ORDER BY nombre_asesor ASC";
        
        $asesoresResult = $conn->query($asesoresQuery);
        
        if ($asesoresResult && $asesoresResult->num_rows > 0) {
            while ($row = $asesoresResult->fetch_assoc()) {
                $asesores_stats[] = [
                    'asesor' => $row['nombre_asesor'],
                    'total_clientes' => $row['total_clientes']
                ];
            }
            
            error_log("✅ Total asesores encontrados: " . count($asesores_stats));
        } else {
            error_log("❌ No se encontraron asesores en clientes");
        }
    } catch (Exception $e) {
        error_log("💥 Error: " . $e->getMessage());
    }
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
    
    // Separar búsqueda por espacios para buscar manzana y lote por separado
    $palabras = explode(' ', $busqueda);
    
    if (count($palabras) >= 2) {
        // Si hay 2 o más palabras, buscar en manzana Y lote
        $whereClause .= " WHERE (
            (manzana LIKE '%{$palabras[0]}%' AND lote LIKE '%{$palabras[1]}%') OR
            nombres LIKE '%$busqueda%' OR 
            apellidos LIKE '%$busqueda%' OR 
            dni LIKE '%$busqueda%'
        )";
    } else {
        // Si hay una sola palabra, búsqueda normal
        $whereClause .= " WHERE (
            nombres LIKE '%$busqueda%' OR 
            apellidos LIKE '%$busqueda%' OR 
            dni LIKE '%$busqueda%' OR 
            manzana LIKE '%$busqueda%' OR 
            lote LIKE '%$busqueda%'
        )";
    }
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
    --primary-color: #E91E8C;
    --primary-hover: #a88339;
    --secondary-color: #8B4789;
    --secondary-hover: #2c323c;
    --accent-color: #e3c989;
    --accent-hover: #c9a55c;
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
            --primary-color: #E91E8C;
            --secondary-color: #8B4789;
            --accent-color: #a88339;
            --light-color: #e3c989;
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
      --color-hover: rgba(201, 165, 92, 0.08);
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
            padding-top: 85px; /* Espacio para el header fijo */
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
        
        .exquisito_header.scrolled .lujoso_navbar {
            height: 70px;
            background-color: rgba(255, 255, 255, 0.98);
            box-shadow: var(--sombra-media);
            border-bottom: 1px solid var(--color-borde);
        }
        
        .brillante_logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .logo_imagen {
            height: 80px;
            margin-right: 12px;
            transition: var(--transicion);
        }
        
        .exquisito_header.scrolled .logo_imagen {
            height: 70px;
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
        
        .elegante_navegacion {
            display: flex;
            align-items: center;
        }
        
        .majestuoso_menu {
            display: flex;
            list-style: none;
            margin: 0px;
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
        
        .icono_elegante {
            margin-right: 8px;
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover .icono_elegante {
            transform: translateY(-2px);
        }
        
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
        
        /* ===== MENÚ HAMBURGUESA - CORRECCIONES ===== */
        .icono_hamburguesa {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            z-index: 101;
            position: relative;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            transition: var(--transicion);
        }
        
        .icono_hamburguesa:hover {
            background-color: var(--color-hover);
        }
        
        .hamburguesa_linea {
            display: block;
            width: 25px;
            height: 3px;
            margin: 3px 0;
            background-color: var(--color-texto);
            border-radius: 3px;
            transition: var(--transicion);
            transform-origin: center;
        }
        
        /* Animación del botón hamburguesa cuando está activo */
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
            transform: rotate(45deg) translate(6px, 6px);
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
            opacity: 0;
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
            transform: rotate(-45deg) translate(6px, -6px);
        }
        
        /* Overlay para móvil */
        .discreto_overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(3px);
            opacity: 0;
            visibility: hidden;
            transition: var(--transicion);
            z-index: 98;
        }
        
        .discreto_overlay.visible {
            opacity: 1;
            visibility: visible;
        }
        
        /* Prevenir scroll cuando el menú está abierto */
        body.menu_abierto {
            overflow: hidden;
        }
        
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
        
        /* ===== RESPONSIVE - MÓVIL ===== */
        @media (max-width: 900px) {
            .icono_hamburguesa {
                display: flex;
            }
            
            .elegante_navegacion {
                position: fixed;
                top: 0;
                right: 0;
                width: 320px;
                max-width: 85vw;
                height: 100vh;
                background-color: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(12px);
                box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
                flex-direction: column;
                justify-content: flex-start;
                padding: 100px 30px 30px;
                transform: translateX(100%);
                transition: var(--transicion);
                z-index: 99;
                overflow-y: auto;
            }
            
            .elegante_navegacion.menu_visible {
                transform: translateX(0);
            }
            
            .majestuoso_menu {
                flex-direction: column;
                width: 100%;
                margin: 0;
                padding: 0;
                opacity: 1;
                transform: translateY(0);
            }
            
            .elegante_navegacion.menu_visible .majestuoso_menu {
                opacity: 1;
                transform: translateY(0);
                transition-delay: 0.1s;
            }
            
            .distinguido_item {
                margin: 8px 0;
                width: 100%;
            }
            
            .encantador_enlace {
                width: 100%;
                padding: 15px 20px;
                font-size: 16px;
                color: var(--color-texto);
                border-radius: var(--radio);
                justify-content: flex-start;
            }
            
            .encantador_enlace:hover {
                background-color: var(--color-hover);
            }
            
            .fascinante_acciones {
                margin-left: 0;
                margin-top: 20px;
                flex-direction: column;
                width: 100%;
            }
            
            .espectacular_boton {
                width: 100%;
                justify-content: center;
                margin-bottom: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .logo_imagen {
                height: 80px;
            }
            
            .logo_texto {
                font-size: 18px;
            }
            
            .elegante_navegacion {
                width: 100vw;
                right: 0;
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
        /* Estilo para estado desistido */
.status-desistido {
    background-color: rgba(108, 117, 125, 0.1);
    color: #6c757d;
    border: 1px solid #dee2e6;
}

.state-desistido {
    background-color: rgba(108, 117, 125, 0.1);
    color: #6c757d;
    border-radius: 50px;
    padding: 5px 15px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

/* Estilo para el botón de advertencia (desistir) */
.action-btn.warning {
    background-color: #ffc107;
    color: white;
}

.action-btn.warning:hover {
    background-color: #e0a800;
    transform: scale(1.1);
    box-shadow: 0 4px 8px rgba(255, 193, 7, 0.3);
}
    </style>
</head>
<body>
        <div class="container">
        <h1 class="text-center">Registro de Clientes</h1>
        
        <!-- Mostrar información del usuario actual -->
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

<?php if (!in_array('asesor', $existing_columns)): ?>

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
                    <label class="form-label">Co-titular <small class="text-muted">(cónyuge / co-titular)</small>:</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="cotitular_resumen" placeholder="Opcional" readonly
                               style="background:#fff; cursor:default;">
                        <button type="button" class="btn btn-outline-primary" onclick="abrirModalCotitular()">
                            <i class="fas fa-user-plus"></i> Agregar
                        </button>
                    </div>
                    <input type="hidden" id="cotitular_nombres"   name="cotitular_nombres"   value="">
                    <input type="hidden" id="cotitular_apellidos" name="cotitular_apellidos" value="">
                    <input type="hidden" id="cotitular_dni"       name="cotitular_dni"       value="">
                    <input type="hidden" id="cotitular_telefono"  name="cotitular_telefono"  value="">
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
                <!-- Campo de Asesor - Solo visible para usuarios que pueden ver todo -->
<div class="col-md-6 mb-3">
    <label for="asesor" class="form-label">Asesor:</label>
    <?php if (puedeVerTodo()): ?>
        <select class="form-select" id="asesor" name="asesor" required>
            <?php 
            // 🔥 Obtener asesores dinámicamente de la BD
            $asesores_disponibles = obtenerAsesoresDisponibles($conn);
            
            if (empty($asesores_disponibles)) {
                echo '<option value="">No hay asesores disponibles</option>';
            } else {
                foreach ($asesores_disponibles as $asesor_opt): 
                    $selected = (isset($cliente['asesor']) && $cliente['asesor'] == $asesor_opt['nombre']) ? 'selected' : '';
                ?>
                    <option value="<?php echo htmlspecialchars($asesor_opt['nombre']); ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($asesor_opt['nombre']); ?>
                        <?php if ($asesor_opt['rol'] !== 'asesor'): ?>
                            (<?php echo ucfirst($asesor_opt['rol']); ?>)
                        <?php endif; ?>
                    </option>
                <?php 
                endforeach;
            }
            ?>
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
<body>
    <header class="exquisito_header" id="header_principal">
        <div class="divino_contenedor">
            <nav class="lujoso_navbar">
                <a href="loginguindales.php" class="brillante_logo">
                    <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
                    <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
                </a>
                
                <button class="icono_hamburguesa" id="boton_menu">
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                </button>
                
                <div class="discreto_overlay"></div>
                
                <div class="elegante_navegacion" id="nav_principal">
                    <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="ameliadash.php" class="encantador_enlace ">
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
  <a href="amelialotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="ameliacliente.php" class="encantador_enlace activo ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="ameliacobranza.php" class="encantador_enlace">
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
              <a href="ameliaingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="ameliaegresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="ameliaflujo_caja.php" class="encantador_enlace">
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
  <a href="ameliadocumento.php" class="encantador_enlace  ">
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
<?php if (puedeVerTodo()): ?>
    <!-- 🔥 MOSTRAR TARJETAS DINÁMICAS DE TODOS LOS ASESORES 🔥 -->
    <?php if (!empty($asesores_stats)): ?>
        <?php foreach ($asesores_stats as $asesor_stat): ?>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <h3><?php echo $asesor_stat['total_clientes']; ?></h3>
                <p>Clientes de <?php echo htmlspecialchars($asesor_stat['asesor']); ?></p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <h3>0</h3>
            <p>No hay asesores registrados</p>
        </div>
    <?php endif; ?>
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
<input type="text" name="busqueda" placeholder="Buscar: Nombre, DNI, o 'mzn A - 4' para Manzana/Lote..." class="search-input" value="<?php echo htmlspecialchars($busqueda); ?>">                
              <select name="estado" class="filter-dropdown">
    <option value="">Todos los estados</option>
    <option value="reservado" <?php if($filtroEstado == 'reservado') echo 'selected'; ?>>Reservado</option>
    <option value="financiamiento" <?php if($filtroEstado == 'financiamiento') echo 'selected'; ?>>Financiamiento</option>
    <option value="contado" <?php if($filtroEstado == 'contado') echo 'selected'; ?>>Al Contado</option>
    <option value="desistido" <?php if($filtroEstado == 'desistido') echo 'selected'; ?>>Desistido</option>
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
                                    <?php if (!empty($cliente['cotitular_nombres'])): ?>
                                        <div style="color: #c2185b; font-size: 0.85rem; margin-top: 4px;">
                                            <i class="fas fa-user-friends"></i>
                                            <strong>Co-titular:</strong> <?php echo htmlspecialchars($cliente['cotitular_nombres'] . ' ' . $cliente['cotitular_apellidos']); ?>
                                            <?php if (!empty($cliente['cotitular_dni'])): ?>
                                                &mdash; DNI: <?php echo htmlspecialchars($cliente['cotitular_dni']); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($cliente['dni']); ?></td>
                                <td>
                                    <div>Manzana: <strong><?php echo htmlspecialchars($cliente['manzana']); ?></strong></div>
                                    <div>Lote: <strong><?php echo htmlspecialchars($cliente['lote']); ?></strong></div>
                                </td>
                                <td>
                                    <div class="fw-bold">S/ <?php echo number_format($cliente['precio_lote'], 2); ?></div>
                                    <?php if (!empty($cliente['cuota_mensual'])): ?>
                                        <div style="color:#777;font-size:0.82rem;">Cuota: S/ <?php echo number_format($cliente['cuota_mensual'], 2); ?></div>
                                    <?php endif; ?>
                                    <?php
                                    $__pagado    = floatval($cliente['total_pagado'] ?? 0);
                                    $__restante  = floatval($cliente['precio_lote']) - $__pagado;
                                    if ($__pagado > 0):
                                    ?>
                                    <div style="font-size:0.8rem;margin-top:3px;line-height:1.5;">
                                        <span class="text-success"><i class="fas fa-check-circle"></i> S/ <?php echo number_format($__pagado,2); ?> pagado</span><br>
                                        <span class="<?php echo $__restante > 0.01 ? 'text-danger fw-bold' : 'text-success'; ?>">
                                            <i class="fas fa-<?php echo $__restante > 0.01 ? 'hourglass-half' : 'check-double'; ?>"></i>
                                            S/ <?php echo number_format(max(0,$__restante),2); ?> restante
                                        </span>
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
        case 'desistido':
        $statusClass = 'status-desistido';
        $statusText = 'Desistido';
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
    <?php if (isset($cliente['estado']) && strtolower(trim($cliente['estado'])) === 'desistido'): ?>
        <div style="font-size:0.78rem; margin-top:4px; color:#6c757d;">
            <?php if (!empty($cliente['fecha_desistimiento'])): ?>
                <i class="fas fa-calendar-times"></i> <?php echo date('d/m/Y', strtotime($cliente['fecha_desistimiento'])); ?><br>
            <?php endif; ?>
            <?php
            $crono = (!empty($cliente['cronograma_devolucion'])) ? json_decode($cliente['cronograma_devolucion'], true) : null;
            if ($crono && is_array($crono)) {
                $pagadas  = count(array_filter($crono, fn($c) => ($c['estado'] ?? '') === 'pagado'));
                $total_c  = count($crono);
                $pendientes = $total_c - $pagadas;
                $color = $pagadas === $total_c ? 'text-success' : ($pendientes === $total_c ? 'text-warning' : 'text-info');
                echo '<i class="fas fa-list-ol ' . $color . '"></i> ';
                echo $pagadas . '/' . $total_c . ' cuotas pagadas';
                if (!empty($crono[0]['fecha_venc'])) echo ' — 1ª: ' . date('d/m/Y', strtotime($crono[0]['fecha_venc']));
            } elseif (!empty($cliente['cuotas_devolucion'])) {
                $nc = $cliente['cuotas_devolucion'];
                echo $nc > 1
                    ? '<i class="fas fa-money-bill-wave text-warning"></i> Devol. en ' . $nc . ' cuotas'
                    : '<i class="fas fa-money-bill-wave text-success"></i> Devolución única';
                if (!empty($cliente['fecha_inicio_devolucion']))
                    echo ' — ' . date('d/m/Y', strtotime($cliente['fecha_inicio_devolucion']));
            }
            if (!empty($cliente['notas_devolucion'])) echo '<br><i class="fas fa-sticky-note"></i> ' . htmlspecialchars($cliente['notas_devolucion']);
            ?>
        </div>
    <?php endif; ?>
</td>
<td>
    <?php echo htmlspecialchars(isset($cliente['asesor']) ? $cliente['asesor'] : 'No asignado'); ?>
</td>
<td>
    <div class="action-buttons">
        <?php 
        $cliente_lote_id = $cliente['id'];
        $estado_cliente = trim(strtolower($cliente['estado']));

        if (!empty($cliente_lote_id)) {
            // BOTÓN EDITAR
            echo '<button type="button" onclick="abrirModalEditar(' . $cliente_lote_id . ')" class="action-btn edit" title="Editar Cliente"><i class="fas fa-edit"></i></button>';
            
            // BOTÓN DESISTIR - Solo mostrar si NO está desistido
            if ($estado_cliente !== 'desistido') {
                echo '<button type="button" onclick="confirmarDesistimiento(' . $cliente_lote_id . ')" class="action-btn warning" title="Marcar como Desistido" style="background-color: #ffc107;"><i class="fas fa-user-times"></i></button>';
            }
            
            // Botón para "Documentos Generales"
           echo '<a href="doccliamelia.php?id=' . $cliente_lote_id . '&tipo=general" class="action-btn" title="Subir Documentos"><i class="fas fa-folder-plus"></i></a>';
            
            // Botón para "Contratos"

            // BOTÓN ELIMINAR
            echo '<button type="button" onclick="confirmarEliminar(' . $cliente_lote_id . ')" class="action-btn delete" title="Eliminar"><i class="fas fa-trash-alt"></i></button>';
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
            <a href="ameliacliente.php" class="fancy-btn primary-btn">
                <i class="fas fa-user-plus"></i> Nuevo Cliente
            </a>
            <a href="excelamelia.php" class="fancy-btn secondary-btn">
                <i class="fas fa-file-excel"></i> Exportar a Excel
            </a>
            <a href="ameliadash.php" class="fancy-btn secondary-btn">
                <i class="fas fa-chart-bar"></i> Ver Reportes
            </a>
        </div>
        
        <div class="footer-section">
            <p>Sistema de Gestión de Clientes &copy; <?php echo date('Y'); ?> | Desarrollado para la administración de lotes</p>
        </div>
    </div>
    <div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalEditarClienteLabel">
                    <i class="fas fa-edit"></i> Editar Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditarCliente">
                <div class="modal-body">
                    <input type="hidden" id="edit_id_cliente" name="id_cliente">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_nombres" class="form-label">Nombres *</label>
                            <input type="text" class="form-control" id="edit_nombres" name="nombres" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_apellidos" class="form-label">Apellidos *</label>
                            <input type="text" class="form-control" id="edit_apellidos" name="apellidos" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_dni" class="form-label">DNI *</label>
                            <input type="text" class="form-control" id="edit_dni" name="dni" required maxlength="8">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="edit_telefono" name="telefono">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label for="edit_direccion" class="form-label">Dirección</label>
                            <input type="text" class="form-control" id="edit_direccion" name="direccion">
                        </div>

                        <!-- Co-titular -->
                        <div class="col-12 mb-1">
                            <hr style="border-color:#c2185b; opacity:0.3;">
                            <p class="fw-semibold mb-2" style="color:#c2185b;">
                                <i class="fas fa-user-friends me-1"></i> Co-titular (cónyuge / co-titular)
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombres</label>
                            <input type="text" class="form-control" id="edit_cotitular_nombres" name="cotitular_nombres" placeholder="Opcional">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Apellidos</label>
                            <input type="text" class="form-control" id="edit_cotitular_apellidos" name="cotitular_apellidos" placeholder="Opcional">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">DNI</label>
                            <input type="text" class="form-control" id="edit_cotitular_dni" name="cotitular_dni" placeholder="Opcional" maxlength="8">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="edit_cotitular_telefono" name="cotitular_telefono" placeholder="Opcional">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="edit_manzana" class="form-label">Manzana *</label>
                            <input type="text" class="form-control" id="edit_manzana" name="manzana" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_lote" class="form-label">Lote *</label>
                            <input type="text" class="form-control" id="edit_lote" name="lote" required>
                        </div>
                        
                       <div class="col-md-6 mb-3">
    <label for="edit_precio_lote" class="form-label">Precio del Lote *</label>
    <input type="number" step="0.01" class="form-control" id="edit_precio_lote" name="precio_lote" required oninput="calcularCuotaEdit()">
</div>

                        <!-- Bloque financiamiento en modal edición -->
                        <div id="bloque_financiamiento_edit" class="col-12" style="display:none;">
                            <div class="card border-info mb-3">
                                <div class="card-header bg-info bg-opacity-10 py-2 fw-bold text-info">
                                    <i class="fas fa-percent"></i> Condiciones de Financiamiento
                                </div>
                                <div class="card-body py-2">
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label small">Tasa de Interés (%)</label>
                                            <input type="number" step="0.01" min="0" max="100" class="form-control form-control-sm" id="edit_tasa_interes" name="tasa_interes" value="0" oninput="calcularCuotaEdit()">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small">Plazo (meses)</label>
                                            <input type="number" min="1" max="360" class="form-control form-control-sm" id="edit_plazo_meses" name="plazo_meses" value="1" oninput="calcularCuotaEdit()">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small">Cuota Mensual (S/)</label>
                                            <input type="number" step="0.01" class="form-control form-control-sm" id="edit_cuota_mensual" name="cuota_mensual" placeholder="Auto-calculado">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="edit_estado" class="form-label">Estado *</label>
                            <select class="form-select" id="edit_estado" name="estado" required>
                                <option value="reservado">Reservado</option>
                                <option value="financiamiento">Financiamiento</option>
                                <option value="contado">Al Contado</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="edit_fecha_limite_pago" class="form-label">Fecha Límite de Pago</label>
                            <input type="date" class="form-control" id="edit_fecha_limite_pago" name="fecha_limite_pago">
                            <div class="form-text text-muted">Fecha máxima para el pago mensual.</div>
                        </div>

                       <?php if (puedeVerTodo()): ?>
<div class="col-md-6 mb-3">
    <label for="edit_asesor" class="form-label">Asesor *</label>
    <select class="form-select" id="edit_asesor" name="asesor" required>
        <?php 
        $asesores_disponibles = obtenerAsesoresDisponibles($conn);
        foreach ($asesores_disponibles as $asesor_opt): 
        ?>
            <option value="<?php echo htmlspecialchars($asesor_opt['nombre']); ?>">
                <?php echo htmlspecialchars($asesor_opt['nombre']); ?>
                <?php if ($asesor_opt['rol'] !== 'asesor'): ?>
                    (<?php echo ucfirst($asesor_opt['rol']); ?>)
                <?php endif; ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
<?php else: ?>
<input type="hidden" id="edit_asesor" name="asesor" value="<?php echo htmlspecialchars($_SESSION['asesor_nombre']); ?>">
<div class="col-md-6 mb-3">
    <label class="form-label">Asesor Asignado</label>
    <input type="text" class="form-control" value="<?php echo htmlspecialchars($_SESSION['asesor_nombre']); ?>" readonly style="background-color: #e9ecef;">
    <small class="form-text text-muted">Solo puede gestionar sus propios clientes</small>
</div>
<?php endif; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal de Comentarios -->
<div class="modal fade" id="modalComentarios" tabindex="-1" aria-labelledby="modalComentariosLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="modalComentariosLabel">
                    <i class="fas fa-comments"></i> Comentarios del Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="comentario_cliente_id">
                
                <!-- Formulario para agregar comentario -->
                <div class="card mb-4" style="border: 2px solid #17a2b8; border-radius: 12px;">
                    <div class="card-body">
                        <h6 class="card-title mb-3">
                            <i class="fas fa-plus-circle"></i> Agregar Nuevo Comentario
                        </h6>
                        <form id="formAgregarComentario">
                            <div class="mb-3">
                                <textarea 
                                    class="form-control" 
                                    id="nuevo_comentario" 
                                    name="comentario" 
                                    rows="4" 
                                    placeholder="Escribe tu comentario aquí..."
                                    required
                                    style="border: 1px solid #17a2b8; border-radius: 8px;"></textarea>
                            </div>
                            <button type="submit" class="btn btn-info text-white" style="width: 100%;">
                                <i class="fas fa-paper-plane"></i> Publicar Comentario
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de comentarios -->
                <div id="listaComentarios">
                    <div class="text-center py-4">
                        <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
                        <p class="mt-2 text-muted">Cargando comentarios...</p>
                    </div>
                </div>
            </div>
        </div>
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
    // Crear modal de confirmación personalizado
    const confirmHTML = `
        <div class="modal fade" id="modalConfirmarEliminar" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <i class="fas fa-trash-alt fa-3x text-danger mb-3"></i>
                        <h5>¿Está seguro que desea eliminar este cliente?</h5>
                        <p class="text-muted mb-0">Esta acción no se puede deshacer.</p>
                        <p class="text-muted"><small>Se eliminarán todos los datos relacionados (pagos, documentos, etc.)</small></p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-danger" onclick="eliminarCliente(${id})">
                            <i class="fas fa-trash-alt"></i> Sí, Eliminar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remover modal anterior si existe
    const modalAnterior = document.getElementById('modalConfirmarEliminar');
    if (modalAnterior) {
        modalAnterior.remove();
    }
    
    // Agregar modal al body
    document.body.insertAdjacentHTML('beforeend', confirmHTML);
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminar'));
    modal.show();
    
    // Limpiar modal después de cerrar
    document.getElementById('modalConfirmarEliminar').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

function eliminarCliente(id) {
    // Cerrar modal de confirmación
    const modalConfirm = bootstrap.Modal.getInstance(document.getElementById('modalConfirmarEliminar'));
    if (modalConfirm) {
        modalConfirm.hide();
    }
    
    // Mostrar indicador de carga
    mostrarCargandoEliminacion(true);
    
    // Enviar petición AJAX
    const formData = new FormData();
    formData.append('action', 'eliminar_cliente');
    formData.append('id', id);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        mostrarCargandoEliminacion(false);
        
        if (data.success) {
            mostrarMensajeModal('Cliente eliminado exitosamente', 'success');
            
            // Recargar la página después de 1.5 segundos
            setTimeout(() => {
                window.location.href = window.location.pathname;
            }, 1500);
        } else {
            mostrarMensajeModal('Error: ' + data.message, 'error');
        }
    })
    .catch(error => {
        mostrarCargandoEliminacion(false);
        console.error('Error:', error);
        mostrarMensajeModal('Error al eliminar el cliente', 'error');
    });
}

function mostrarCargandoEliminacion(mostrar) {
    if (mostrar) {
        const loadingHTML = `
            <div id="loadingEliminar" style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.7);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 99999;
            ">
                <div style="
                    background: white;
                    padding: 30px 50px;
                    border-radius: 15px;
                    text-align: center;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                ">
                    <i class="fas fa-spinner fa-spin fa-3x text-danger mb-3"></i>
                    <h5 style="color: #333; margin: 0;">Eliminando cliente...</h5>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', loadingHTML);
    } else {
        const loading = document.getElementById('loadingEliminar');
        if (loading) {
            loading.remove();
        }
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
function abrirModalEditar(id) {
    // Obtener datos del cliente
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=obtener_cliente&id=' + id
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.cliente) {
            const cliente = data.cliente;
            
            // Llenar el formulario del modal
            document.getElementById('edit_id_cliente').value = cliente.id;
            document.getElementById('edit_nombres').value = cliente.nombres || '';
            document.getElementById('edit_apellidos').value = cliente.apellidos || '';
            document.getElementById('edit_dni').value = cliente.dni || '';
            document.getElementById('edit_telefono').value = cliente.telefono || '';
            document.getElementById('edit_direccion').value = cliente.direccion || '';
            document.getElementById('edit_manzana').value = cliente.manzana || '';
            document.getElementById('edit_lote').value = cliente.lote || '';
document.getElementById('edit_precio_lote').value = cliente.precio_lote || '';
            document.getElementById('edit_estado').value = cliente.estado || 'reservado';
            // Financiamiento
            if (document.getElementById('edit_tasa_interes')) document.getElementById('edit_tasa_interes').value = cliente.tasa_interes || 0;
            if (document.getElementById('edit_plazo_meses'))  document.getElementById('edit_plazo_meses').value  = cliente.plazo_meses  || 1;
            if (document.getElementById('edit_cuota_mensual'))document.getElementById('edit_cuota_mensual').value= cliente.cuota_mensual|| '';
            const editBloqueF = document.getElementById('bloque_financiamiento_edit');
            if (editBloqueF) editBloqueF.style.display = (cliente.estado === 'financiamiento') ? '' : 'none';
            document.getElementById('edit_cotitular_nombres').value   = cliente.cotitular_nombres   || '';
            document.getElementById('edit_cotitular_apellidos').value = cliente.cotitular_apellidos || '';
            document.getElementById('edit_cotitular_dni').value       = cliente.cotitular_dni       || '';
            document.getElementById('edit_cotitular_telefono').value  = cliente.cotitular_telefono  || '';
            document.getElementById('edit_fecha_limite_pago').value   = cliente.fecha_limite_pago   || '';

            <?php if (puedeVerTodo()): ?>
            document.getElementById('edit_asesor').value = cliente.asesor || 'Missael';
            <?php endif; ?>

            // Abrir el modal
            const modal = new bootstrap.Modal(document.getElementById('modalEditarCliente'));
            modal.show();
        } else {
            alert('Error: ' + (data.message || 'No se pudo obtener los datos del cliente'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al cargar los datos del cliente');
    });
}

// Manejar el envío del formulario de edición
document.getElementById('formEditarCliente').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'actualizar_cliente');
    
    // Mostrar indicador de carga
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            // Cerrar modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('modalEditarCliente'));
            modal.hide();
            
            // Mostrar mensaje de éxito
            mostrarMensajeModal('Cliente actualizado exitosamente', 'success');
            
            // Recargar la página después de 1.5 segundos
            setTimeout(() => {
                window.location.href = window.location.pathname;
            }, 1500);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        console.error('Error:', error);
        alert('Error al actualizar el cliente');
    });
});

function mostrarMensajeModal(mensaje, tipo) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `alert alert-${tipo === 'success' ? 'success' : 'danger'} auto-message`;
    messageDiv.textContent = mensaje;
    messageDiv.style.cssText = `
        position: fixed;
        top: 100px;
        right: 20px;
        z-index: 99999;
        max-width: 350px;
        padding: 15px 20px;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 600;
        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        opacity: 0;
        transform: translateX(100%);
        transition: all 0.4s ease;
    `;
    
    if (tipo === 'success') {
        messageDiv.style.backgroundColor = '#10b981';
        messageDiv.style.color = 'white';
    } else {
        messageDiv.style.backgroundColor = '#ef4444';
        messageDiv.style.color = 'white';
    }
    
    document.body.appendChild(messageDiv);
    
    setTimeout(() => {
        messageDiv.style.opacity = '1';
        messageDiv.style.transform = 'translateX(0)';
    }, 100);
    
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        messageDiv.style.transform = 'translateX(100%)';
        setTimeout(() => {
            if (messageDiv.parentNode) {
                messageDiv.parentNode.removeChild(messageDiv);
            }
        }, 400);
    }, 3000);
}
// ============================================
// FUNCIONES PARA DESISTIMIENTO DE CLIENTES
// ============================================

// Función para confirmar desistimiento
function confirmarDesistimiento(clienteId) {
    const confirmHTML = `
        <div class="modal fade" id="modalConfirmarDesistimiento" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-circle"></i> Confirmar Desistimiento
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body py-4">
                        <div class="text-center mb-4">
                            <i class="fas fa-user-times fa-3x text-warning mb-3"></i>
                            <h5>¿Está seguro que desea marcar este cliente como desistido?</h5>
                            <p class="text-muted mb-3">
                                Esta acción liberará el lote automáticamente y conservará toda la información del cliente.
                            </p>
                        </div>
                        
                        <div class="alert alert-info mb-4">
                            <i class="fas fa-info-circle"></i> 
                            El lote quedará disponible para ser asignado a otro cliente.
                        </div>
                        
                        <form id="formDesistimiento">
                            <div class="mb-3">
                                <label for="monto_devolucion" class="form-label fw-bold">
                                    <i class="fas fa-money-bill-wave"></i> Monto a Devolver (S/.)
                                </label>
                                <input 
                                    type="number" 
                                    class="form-control form-control-lg" 
                                    id="monto_devolucion" 
                                    name="monto_devolucion" 
                                    step="0.01" 
                                    min="0"
                                    placeholder="Ingrese el monto a devolver"
                                    required
                                    style="font-size: 1.1rem; border: 2px solid #ffc107;">
                                <small class="form-text text-muted">
                                    <i class="fas fa-lightbulb"></i> Ingrese 0 si no hay devolución
                                </small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="motivo_desistimiento" class="form-label fw-bold">
                                    <i class="fas fa-comment-alt"></i> Motivo del Desistimiento (Opcional)
                                </label>
                                <textarea 
                                    class="form-control" 
                                    id="motivo_desistimiento" 
                                    name="motivo_desistimiento" 
                                    rows="3"
                                    placeholder="Describa el motivo del desistimiento..."></textarea>
                            </div>

                            <hr>
                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                                    <label class="form-label fw-bold mb-0">
                                        <i class="fas fa-table text-info"></i> Configurar Cronograma
                                    </label>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="small text-muted">Nº cuotas:</span>
                                        <input type="number" id="gen_num_cuotas" min="1" max="48" value="3" class="form-control form-control-sm" style="width:65px">
                                        <span class="small text-muted">Intervalo:</span>
                                        <select id="gen_intervalo" class="form-select form-select-sm" style="width:110px">
                                            <option value="mensual">Mensual</option>
                                            <option value="quincenal">Quincenal</option>
                                            <option value="semanal">Semanal</option>
                                        </select>
                                        <button type="button" class="btn btn-sm btn-warning fw-bold" onclick="generarCronograma()">
                                            <i class="fas fa-magic"></i> Generar
                                        </button>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height:240px;overflow-y:auto;">
                                    <table class="table table-sm table-bordered mb-0" id="tablaCronograma">
                                        <thead class="table-light" style="position:sticky;top:0">
                                            <tr>
                                                <th style="width:35px">#</th>
                                                <th>FECHA VENC.</th>
                                                <th>MONTO (S/)</th>
                                                <th>ESTADO</th>
                                                <th style="width:40px"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="cronograma_tbody"></tbody>
                                    </table>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-2 flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="agregarFilaCronograma()">
                                        <i class="fas fa-plus"></i> Añadir cuota
                                    </button>
                                    <div id="totalCronograma" class="small fw-bold"></div>
                                </div>
                                <input type="hidden" id="cronograma_devolucion" name="cronograma_devolucion">
                                <div class="mt-2">
                                    <label class="form-label small">Notas del Plan</label>
                                    <input type="text" class="form-control form-control-sm" id="notas_devolucion" name="notas_devolucion" placeholder="Ej: Pago mensual por transferencia">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-warning" onclick="procesarDesistimiento(${clienteId})">
                            <i class="fas fa-user-times"></i> Sí, Marcar como Desistido
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const modalAnterior = document.getElementById('modalConfirmarDesistimiento');
    if (modalAnterior) {
        modalAnterior.remove();
    }
    
    document.body.insertAdjacentHTML('beforeend', confirmHTML);
    
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarDesistimiento'));
    modal.show();
    
    document.getElementById('modalConfirmarDesistimiento').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

// Función para procesar el desistimiento
function procesarDesistimiento(clienteId) {
    const montoInput = document.getElementById('monto_devolucion');
    const motivoInput = document.getElementById('motivo_desistimiento');
    
    if (!montoInput.value || montoInput.value === '') {
        alert('Por favor, ingrese el monto a devolver (puede ser 0)');
        montoInput.focus();
        return;
    }
    
    const montoDevolucion = parseFloat(montoInput.value);
    if (isNaN(montoDevolucion) || montoDevolucion < 0) {
        alert('Por favor, ingrese un monto válido');
        montoInput.focus();
        return;
    }
    
    const motivo = motivoInput.value.trim();
    
    const modalConfirm = bootstrap.Modal.getInstance(document.getElementById('modalConfirmarDesistimiento'));
    if (modalConfirm) {
        modalConfirm.hide();
    }
    
    mostrarCargandoDesistimiento(true);
    
    const formData = new FormData();
    formData.append('action', 'desistir_cliente');
    formData.append('cliente_id', clienteId);
    formData.append('monto_devolucion', montoDevolucion);
    formData.append('motivo_desistimiento', motivo);

    const notasDevInput = document.getElementById('notas_devolucion');
    if (notasDevInput) formData.append('notas_devolucion', notasDevInput.value || '');

    const cronogramaJSON = obtenerCronogramaJSON();
    formData.append('cronograma_devolucion', cronogramaJSON);
    const numFilas = document.getElementById('cronograma_tbody') ? document.getElementById('cronograma_tbody').rows.length : 1;
    formData.append('cuotas_devolucion', numFilas);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        mostrarCargandoDesistimiento(false);
        
        if (data.success) {
            let mensaje = `Desistimiento procesado exitosamente.<br>
                Cliente: ${data.cliente}<br>
                Lote liberado: ${data.lote}`;
            
            if (data.monto_devuelto > 0) {
                mensaje += `<br>Monto devuelto: S/. ${data.monto_devuelto.toFixed(2)}<br>
                            <small class="text-muted">Registrado en Egresos > Administrativo > Desistimientos</small>`;
            }
            
            mostrarMensajeModal(mensaje, 'success');
            
            setTimeout(() => {
                window.location.reload();
            }, 2500);
        } else {
            mostrarMensajeModal('Error: ' + data.message, 'error');
        }
    })
    .catch(error => {
        mostrarCargandoDesistimiento(false);
        console.error('Error:', error);
        mostrarMensajeModal('Error al procesar el desistimiento', 'error');
    });
}
// ── CRONOGRAMA DE DEVOLUCIÓN ──────────────────────────────────────────────────
function generarCronograma() {
    const monto = parseFloat(document.getElementById('monto_devolucion').value) || 0;
    const n = parseInt(document.getElementById('gen_num_cuotas').value) || 1;
    const intervalo = document.getElementById('gen_intervalo').value;
    const tbody = document.getElementById('cronograma_tbody');
    tbody.innerHTML = '';
    const base = Math.floor(monto / n * 100) / 100;
    const ultima = Math.round((monto - base * (n - 1)) * 100) / 100;
    let fecha = new Date();
    for (let i = 1; i <= n; i++) {
        if (i > 1) {
            if (intervalo === 'mensual')   fecha.setMonth(fecha.getMonth() + 1);
            else if (intervalo === 'quincenal') fecha.setDate(fecha.getDate() + 15);
            else                           fecha.setDate(fecha.getDate() + 7);
        }
        agregarFilaCronograma(fecha.toISOString().split('T')[0], i === n ? ultima : base, i === 1 ? 'pagado' : 'pendiente');
    }
    actualizarTotalCronograma();
}

function agregarFilaCronograma(fecha, monto, estado) {
    fecha = fecha || '';
    monto = monto !== undefined ? monto : '';
    estado = estado || 'pendiente';
    const tbody = document.getElementById('cronograma_tbody');
    const n = tbody.rows.length + 1;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td class="text-center fw-bold">${n}</td>
        <td><input type="date" class="form-control form-control-sm crono-fecha" value="${fecha}"></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm crono-monto" value="${monto}" oninput="actualizarTotalCronograma()"></td>
        <td><select class="form-select form-select-sm crono-estado">
            <option value="pendiente" ${estado==='pendiente'?'selected':''}>⏰ Pendiente</option>
            <option value="pagado"    ${estado==='pagado'   ?'selected':''}>✓ Pagado</option>
        </select></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" onclick="eliminarFilaCronograma(this)" title="Eliminar">
            <i class="fas fa-trash-alt" style="font-size:.75rem"></i></button></td>`;
    tbody.appendChild(tr);
    actualizarTotalCronograma();
}

function eliminarFilaCronograma(btn) {
    btn.closest('tr').remove();
    renumerarCronograma();
    actualizarTotalCronograma();
}

function renumerarCronograma() {
    [...document.getElementById('cronograma_tbody').rows].forEach((r, i) => r.cells[0].textContent = i + 1);
}

function actualizarTotalCronograma() {
    const monto = parseFloat(document.getElementById('monto_devolucion').value) || 0;
    let total = 0;
    document.querySelectorAll('.crono-monto').forEach(el => total += parseFloat(el.value) || 0);
    total = Math.round(total * 100) / 100;
    const ok = Math.abs(total - monto) < 0.02;
    document.getElementById('totalCronograma').innerHTML =
        `Total cuotas: <span class="${ok?'text-success':'text-danger'}">S/ ${total.toFixed(2)}</span> ` +
        (ok ? '<span class="text-success">✓ Correcto</span>' : '<span class="text-danger">⚠ Difiere del monto</span>');
}

function obtenerCronogramaJSON() {
    const rows = document.getElementById('cronograma_tbody').rows;
    const cuotas = [];
    for (let i = 0; i < rows.length; i++) {
        cuotas.push({
            numero: i + 1,
            fecha_venc: rows[i].querySelector('.crono-fecha').value,
            monto: parseFloat(rows[i].querySelector('.crono-monto').value) || 0,
            estado: rows[i].querySelector('.crono-estado').value
        });
    }
    return JSON.stringify(cuotas);
}

// ── FINANCIAMIENTO: AUTO-CALCULO DE CUOTA ────────────────────────────────────
function calcularCuota(precioId, tasaId, plazoId, cuotaId) {
    const precio = parseFloat(document.getElementById(precioId)?.value) || 0;
    const tasa   = parseFloat(document.getElementById(tasaId)?.value)   || 0;
    const plazo  = parseInt(document.getElementById(plazoId)?.value)    || 1;
    const cuotaEl = document.getElementById(cuotaId);
    if (!cuotaEl) return;
    let cuota;
    if (tasa === 0) { cuota = precio / plazo; }
    else { const r = tasa/100/12; cuota = precio * r * Math.pow(1+r,plazo) / (Math.pow(1+r,plazo)-1); }
    cuotaEl.value = cuota.toFixed(2);
}
function calcularCuotaReg()  { calcularCuota('precio_lote','tasa_interes','plazo_meses','cuota_mensual'); }
function calcularCuotaEdit() { calcularCuota('edit_precio_lote','edit_tasa_interes','edit_plazo_meses','edit_cuota_mensual'); }

document.addEventListener('DOMContentLoaded', function() {
    // Mostrar/ocultar bloque financiamiento al cambiar estado
    const estadoEl = document.getElementById('estado');
    const bloqueEl = document.getElementById('bloque_financiamiento_reg');
    function toggleFinanciamiento() {
        if (bloqueEl) bloqueEl.style.display = (estadoEl && estadoEl.value === 'financiamiento') ? '' : 'none';
    }
    if (estadoEl) { estadoEl.addEventListener('change', toggleFinanciamiento); toggleFinanciamiento(); }

    // Edit modal: toggle financiamiento block on estado change
    const editEstadoEl = document.getElementById('edit_estado');
    const editBloqueF  = document.getElementById('bloque_financiamiento_edit');
    if (editEstadoEl && editBloqueF) {
        editEstadoEl.addEventListener('change', function() {
            editBloqueF.style.display = this.value === 'financiamiento' ? '' : 'none';
        });
    }

    // Auto-sugerir fecha_limite_pago cuando se elige fecha_registro
    const fechaRegEl  = document.getElementById('fecha_registro');
    const fechaLimEl  = document.getElementById('fecha_limite_pago');
    if (fechaRegEl && fechaLimEl) {
        fechaRegEl.addEventListener('change', function() {
            if (!fechaLimEl.value) {
                const d = new Date(this.value + 'T12:00:00');
                d.setMonth(d.getMonth() + 1);
                fechaLimEl.value = d.toISOString().split('T')[0];
            }
        });
    }

    // Cuando se abre el modal de desistimiento, generar un cronograma vacío inicial
    document.addEventListener('shown.bs.modal', function(e) {
        if (e.target && e.target.id === 'modalConfirmarDesistimiento') {
            if (document.getElementById('cronograma_tbody') && document.getElementById('cronograma_tbody').rows.length === 0) {
                generarCronograma();
            }
        }
    });
});

// Función para mostrar indicador de carga durante desistimiento
function mostrarCargandoDesistimiento(mostrar) {
    if (mostrar) {
        const loadingHTML = `
            <div id="loadingDesistir" style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.7);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 99999;
            ">
                <div style="
                    background: white;
                    padding: 30px 50px;
                    border-radius: 15px;
                    text-align: center;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                ">
                    <i class="fas fa-spinner fa-spin fa-3x text-warning mb-3"></i>
                    <h5 style="color: #333; margin: 0;">Procesando desistimiento...</h5>
                    <p style="color: #666; margin-top: 10px; font-size: 14px;">Liberando el lote...</p>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', loadingHTML);
    } else {
        const loading = document.getElementById('loadingDesistir');
        if (loading) {
            loading.remove();
        }
    }
}
// ==========================================
// FUNCIONES PARA COMENTARIOS
// ==========================================

function abrirModalComentarios(clienteId) {
    document.getElementById('comentario_cliente_id').value = clienteId;
    document.getElementById('nuevo_comentario').value = '';
    
    cargarComentarios(clienteId);
    
    const modal = new bootstrap.Modal(document.getElementById('modalComentarios'));
    modal.show();
}

function cargarComentarios(clienteId) {
    const listaDiv = document.getElementById('listaComentarios');
    listaDiv.innerHTML = `
        <div class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x text-info"></i>
            <p class="mt-2 text-muted">Cargando comentarios...</p>
        </div>
    `;
    
    const formData = new FormData();
    formData.append('action', 'obtener_comentarios');
    formData.append('cliente_id', clienteId);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarComentarios(data.comentarios);
        } else {
            listaDiv.innerHTML = `
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    Error al cargar comentarios
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        listaDiv.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-times-circle"></i> 
                Error de conexión
            </div>
        `;
    });
}

function mostrarComentarios(comentarios) {
    const listaDiv = document.getElementById('listaComentarios');
    const usuarioActual = '<?php echo $_SESSION['usuario']; ?>';
    const puedeVerTodo = <?php echo puedeVerTodo() ? 'true' : 'false'; ?>;
    
    if (comentarios.length === 0) {
        listaDiv.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                <p class="text-muted">No hay comentarios aún. ¡Sé el primero en comentar!</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="comentarios-lista">';
    
    comentarios.forEach(comentario => {
        const fecha = new Date(comentario.fecha_creacion);
        const fechaFormateada = fecha.toLocaleDateString('es-PE', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        // Verificar si el usuario puede editar/eliminar
        const puedeEditar = (comentario.usuario === usuarioActual || puedeVerTodo);
        
        html += `
            <div class="card mb-3" style="border-left: 4px solid #17a2b8; border-radius: 8px;" id="comentario-${comentario.id}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="mb-0" style="color: #17a2b8;">
                                <i class="fas fa-user-circle"></i> ${escapeHtml(comentario.usuario)}
                            </h6>
                            <small class="text-muted">
                                <i class="fas fa-clock"></i> ${fechaFormateada}
                            </small>
                        </div>
                        ${puedeEditar ? `
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="editarComentario(${comentario.id}, '${escapeHtml(comentario.comentario).replace(/'/g, "\\'")}')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmarEliminarComentario(${comentario.id})">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                        ` : ''}
                    </div>
                    <div class="comentario-texto" id="texto-${comentario.id}">
                        <p class="mb-0 mt-2" style="white-space: pre-wrap;">${escapeHtml(comentario.comentario)}</p>
                    </div>
                    <div class="comentario-editar d-none" id="editar-${comentario.id}">
                        <textarea class="form-control mb-2" id="textarea-${comentario.id}" rows="3" style="border: 1px solid #17a2b8;">${escapeHtml(comentario.comentario)}</textarea>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-success" onclick="guardarEdicion(${comentario.id})">
                                <i class="fas fa-save"></i> Guardar
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="cancelarEdicion(${comentario.id})">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    listaDiv.innerHTML = html;
}

function editarComentario(comentarioId, comentarioTexto) {
    document.getElementById(`texto-${comentarioId}`).classList.add('d-none');
    document.getElementById(`editar-${comentarioId}`).classList.remove('d-none');
    document.getElementById(`textarea-${comentarioId}`).focus();
}

function cancelarEdicion(comentarioId) {
    document.getElementById(`texto-${comentarioId}`).classList.remove('d-none');
    document.getElementById(`editar-${comentarioId}`).classList.add('d-none');
}

function guardarEdicion(comentarioId) {
    const nuevoTexto = document.getElementById(`textarea-${comentarioId}`).value.trim();
    
    if (!nuevoTexto) {
        alert('El comentario no puede estar vacío');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'editar_comentario');
    formData.append('comentario_id', comentarioId);
    formData.append('comentario', nuevoTexto);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const clienteId = document.getElementById('comentario_cliente_id').value;
            cargarComentarios(clienteId);
            mostrarMensajeModal('Comentario actualizado exitosamente', 'success');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar el comentario');
    });
}

function confirmarEliminarComentario(comentarioId) {
    const confirmHTML = `
        <div class="modal fade" id="modalConfirmarEliminarComentario" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">
                            <i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <i class="fas fa-comment-slash fa-3x text-danger mb-3"></i>
                        <h5>¿Está seguro que desea eliminar este comentario?</h5>
                        <p class="text-muted mb-0">Esta acción no se puede deshacer.</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="button" class="btn btn-danger" onclick="eliminarComentario(${comentarioId})">
                            <i class="fas fa-trash-alt"></i> Sí, Eliminar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const modalAnterior = document.getElementById('modalConfirmarEliminarComentario');
    if (modalAnterior) {
        modalAnterior.remove();
    }
    
    document.body.insertAdjacentHTML('beforeend', confirmHTML);
    
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEliminarComentario'));
    modal.show();
    
    document.getElementById('modalConfirmarEliminarComentario').addEventListener('hidden.bs.modal', function() {
        this.remove();
    });
}

function eliminarComentario(comentarioId) {
    const modalConfirm = bootstrap.Modal.getInstance(document.getElementById('modalConfirmarEliminarComentario'));
    if (modalConfirm) {
        modalConfirm.hide();
    }
    
    const formData = new FormData();
    formData.append('action', 'eliminar_comentario');
    formData.append('comentario_id', comentarioId);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const clienteId = document.getElementById('comentario_cliente_id').value;
            cargarComentarios(clienteId);
            mostrarMensajeModal('Comentario eliminado exitosamente', 'success');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al eliminar el comentario');
    });
}
// Manejar envío del formulario de comentarios
document.getElementById('formAgregarComentario').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const clienteId = document.getElementById('comentario_cliente_id').value;
    const comentario = document.getElementById('nuevo_comentario').value.trim();
    
    if (!comentario) {
        alert('Por favor, escribe un comentario');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'agregar_comentario');
    formData.append('cliente_id', clienteId);
    formData.append('comentario', comentario);
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Publicando...';
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            document.getElementById('nuevo_comentario').value = '';
            cargarComentarios(clienteId);
            mostrarMensajeModal('Comentario agregado exitosamente', 'success');
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        console.error('Error:', error);
        alert('Error al agregar el comentario');
    });
});

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
    </script>

<!-- ===== MODAL CO-TITULAR ===== -->
<div class="modal fade" id="modalCotitular" tabindex="-1" aria-labelledby="modalCotitularLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg,#c2185b,#880e4f); color:#fff;">
                <h5 class="modal-title" id="modalCotitularLabel">
                    <i class="fas fa-user-plus me-2"></i> Agregar Co-titular
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombres <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="modal_cot_nombres" placeholder="Nombres del co-titular">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Apellidos <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="modal_cot_apellidos" placeholder="Apellidos del co-titular">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">DNI</label>
                    <input type="text" class="form-control" id="modal_cot_dni" placeholder="DNI del co-titular" maxlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="tel" class="form-control" id="modal_cot_telefono" placeholder="Teléfono del co-titular">
                </div>
                <div id="modal_cot_error" class="alert alert-danger d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnQuitarCotitular" style="display:none;" onclick="quitarCotitular()">
                    <i class="fas fa-trash"></i> Quitar
                </button>
                <button type="button" class="btn btn-primary" onclick="confirmarCotitular()">
                    <i class="fas fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function abrirModalCotitular() {
    document.getElementById('modal_cot_nombres').value   = document.getElementById('cotitular_nombres').value;
    document.getElementById('modal_cot_apellidos').value = document.getElementById('cotitular_apellidos').value;
    document.getElementById('modal_cot_dni').value       = document.getElementById('cotitular_dni').value;
    document.getElementById('modal_cot_telefono').value  = document.getElementById('cotitular_telefono').value;
    document.getElementById('modal_cot_error').classList.add('d-none');
    const tieneCotitular = document.getElementById('cotitular_nombres').value !== '';
    document.getElementById('btnQuitarCotitular').style.display = tieneCotitular ? 'inline-block' : 'none';
    const modal = new bootstrap.Modal(document.getElementById('modalCotitular'));
    modal.show();
}
function confirmarCotitular() {
    const nombres   = document.getElementById('modal_cot_nombres').value.trim();
    const apellidos = document.getElementById('modal_cot_apellidos').value.trim();
    const dni       = document.getElementById('modal_cot_dni').value.trim();
    const telefono  = document.getElementById('modal_cot_telefono').value.trim();
    const errorDiv  = document.getElementById('modal_cot_error');
    if (!nombres || !apellidos) {
        errorDiv.textContent = 'Los campos Nombres y Apellidos son obligatorios.';
        errorDiv.classList.remove('d-none');
        return;
    }
    document.getElementById('cotitular_nombres').value   = nombres;
    document.getElementById('cotitular_apellidos').value = apellidos;
    document.getElementById('cotitular_dni').value       = dni;
    document.getElementById('cotitular_telefono').value  = telefono;
    document.getElementById('cotitular_resumen').value   = nombres + ' ' + apellidos + (dni ? ' — DNI: ' + dni : '');
    bootstrap.Modal.getInstance(document.getElementById('modalCotitular')).hide();
}
function quitarCotitular() {
    document.getElementById('cotitular_nombres').value   = '';
    document.getElementById('cotitular_apellidos').value = '';
    document.getElementById('cotitular_dni').value       = '';
    document.getElementById('cotitular_telefono').value  = '';
    document.getElementById('cotitular_resumen').value   = '';
    bootstrap.Modal.getInstance(document.getElementById('modalCotitular')).hide();
}
</script>
</body>
</html>