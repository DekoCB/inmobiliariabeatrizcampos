<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'verificar_permisos.php';

// *** CONFIGURACIÓN DE ZONA HORARIA - AGREGAR AL INICIO ***
date_default_timezone_set('America/Lima'); // Zona horaria de Perú (UTC-5)

// Configuración de la base de datos
$host = 'localhost';
$username = 'u188616411_cajachicaa';
$password = 'Piero2007-';
$database = 'u188616411_cajachicaa';

// Crear conexión
$conn = new mysqli($host, $username, $password);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// *** CONFIGURAR ZONA HORARIA EN MYSQL ***
$conn->query("SET time_zone = '-05:00'");

// Crear base de datos si no existe
$sql = "CREATE DATABASE IF NOT EXISTS $database";
$conn->query($sql);
$conn->select_db($database);

// ========== SEGUNDA CONEXIÓN PARA USUARIOS ==========
$conn_usuarios = new mysqli($host, 'u188616411_pedregal_leon', 'Pedr3gal', 'u188616411_pedregal');

if ($conn_usuarios->connect_error) {
    die("Error al conectar a base de usuarios: " . $conn_usuarios->connect_error);
}

$conn_usuarios->query("SET time_zone = '-05:00'");

// ====================================================
// Crear tablas si no existen
$create_presupuesto = "CREATE TABLE IF NOT EXISTS presupuesto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    monto DECIMAL(10,2) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$create_movimientos = "CREATE TABLE IF NOT EXISTS movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    responsable VARCHAR(100) NOT NULL,
    proyecto VARCHAR(100) NOT NULL,
    detalle TEXT NOT NULL,
    archivo VARCHAR(255),
    tipo_caja VARCHAR(20) DEFAULT 'chica',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$conn->query($create_presupuesto);
$conn->query($create_movimientos);

// ========== CREAR TABLA DE PEDIDOS SI NO EXISTE ==========
$create_pedidos = "CREATE TABLE IF NOT EXISTS pedidos_caja_chica (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_solicitud DATE NOT NULL,
    solicitante VARCHAR(100) NOT NULL,
    monto_solicitado DECIMAL(10,2) NOT NULL,
    proyecto VARCHAR(100) NOT NULL,
    detalle TEXT NOT NULL,
    archivo VARCHAR(255),
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    fecha_respuesta TIMESTAMP NULL,
    respondido_por VARCHAR(100),
    comentario_respuesta TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado),
    INDEX idx_solicitante (solicitante)
)";
$conn->query($create_pedidos);

// Crear tabla asignaciones_responsables si no existe
$create_asignaciones = "CREATE TABLE IF NOT EXISTS asignaciones_responsables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    responsable VARCHAR(100) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    proyecto VARCHAR(100) NOT NULL,
    detalle TEXT NOT NULL,
    estado ENUM('activo', 'cerrado') DEFAULT 'activo',
    monto_gastado DECIMAL(10,2) DEFAULT 0.00,
    saldo_pendiente DECIMAL(10,2) NOT NULL,
    archivo VARCHAR(255) DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_responsable (responsable),
    INDEX idx_estado (estado)
)";
$conn->query($create_asignaciones);
// ========== FUNCIÓN PARA VERIFICAR COLUMNAS DE COMPROBANTE ==========
function verificarColumnasComprobante($conn) {
    $columnas = [
        'tipo_comprobante' => "VARCHAR(50) DEFAULT NULL",
        'serie_comprobante' => "VARCHAR(20) DEFAULT NULL",
        'numero_comprobante' => "VARCHAR(50) DEFAULT NULL",
        'ruc_proveedor' => "VARCHAR(11) DEFAULT NULL",
        'razon_social' => "VARCHAR(255) DEFAULT NULL",
        'tipo_compra' => "VARCHAR(50) DEFAULT NULL",
        'detalles_proveedor' => "VARCHAR(500) DEFAULT NULL",
        'motivo_viaje' => "VARCHAR(255) DEFAULT NULL",
        'destino_viaje' => "VARCHAR(255) DEFAULT NULL"
    ];
    
    foreach ($columnas as $columna => $tipo) {
        $result = $conn->query("SHOW COLUMNS FROM movimientos LIKE '$columna'");
        if ($result->num_rows == 0) {
            $conn->query("ALTER TABLE movimientos ADD COLUMN $columna $tipo");
        }
    }
}

// LLAMAR LA FUNCIÓN
verificarColumnasComprobante($conn);
// ========== CONFIGURACIÓN DE CATEGORÍAS ==========
// ========== CONFIGURACIÓN DE CATEGORÍAS ==========
$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
        'color' => '#FF6B6B',
        'icon' => 'fas fa-bullhorn'
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo'],
        'color' => '#4ECDC4',
        'icon' => 'fas fa-briefcase'
    ],
    'Ventas' => [
        'subcategorias' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación'],
        'color' => '#45B7D1',
        'icon' => 'fas fa-handshake'
    ],
    'Terreno' => [
        'subcategorias' => ['Costo de Terreno'],
        'color' => '#FFA07A',
        'icon' => 'fas fa-map-marked-alt'
    ],
    'Proyectos' => [
        'subcategorias' => ['Operativos', 'Pasajes Proyectos'],
        'color' => '#98D8C8',
        'icon' => 'fas fa-project-diagram'
    ],
    'Oficina' => [
        'subcategorias' => ['Oficina', 'Pasajes Oficina', 'Servicio a Terceros', 'Adelanto de Sueldo'],
        'color' => '#16a085',
        'icon' => 'fas fa-building'
    ],
    'Otros' => [
        'subcategorias' => ['Otros'],
        'color' => '#95A5A6',
        'icon' => 'fas fa-ellipsis-h'
    ]
];
// ========== CONFIGURACIÓN DE PROYECTOS PARA EGRESOS ==========
$proyectos_egresos = [
    'Proyecto Pedregal' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal'
    ],
    'Proyecto Apata 1' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1'
    ],
    'Proyecto Apata 2' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2'
    ],
    'Proyecto Guindales' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema'
    ],
    'Proyecto Orcotuna' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna'
    ],
    'Proyecto Pilcomayo' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo'
    ],
    'Proyecto Sicaya' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya'
    ],
    'Oficina' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'bd' => 'u188616411_prueba'
    ],
    'La Codiciada' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'bd' => 'u188616411_selva'
    ],
    'La Hacienda 2' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ],
        'La Hacienda 1' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_haci1',
        'password' => 'H4c1leon',
        'bd' => 'u188616411_haci1'
    ],
    'La Estancia' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'bd' => 'u188616411_estancia'
    ],
    'La Suiza 1' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza1',
        'password' => 'Su1za1_53',
        'bd' => 'u188616411_suiza1'
    ],
'La Suiza 2' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza2',
        'password' => 'Su1za2_53',
        'bd' => 'u188616411_suiza2'
    ],
    'Pianto' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pianto',
        'password' => 'pIant510',
        'bd' => 'u188616411_pianto'
    ],

    'Villa Alfaro' => [
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa'
    ]
];

// ========== FUNCIÓN PARA CONECTAR A PROYECTO Y VERIFICAR COLUMNAS ==========
// En la función conectarProyectoEgresos (línea ~250-280)
function conectarProyectoEgresos($proyecto_nombre, $proyectos_egresos) {
    if (!isset($proyectos_egresos[$proyecto_nombre])) {
        return false;
    }
    
    $config = $proyectos_egresos[$proyecto_nombre];
    $conn_proyecto = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
    
    if ($conn_proyecto->connect_error) {
        error_log("❌ Error conexión proyecto $proyecto_nombre: " . $conn_proyecto->connect_error);
        return false;
    }
    
    $conn_proyecto->query("SET time_zone = '-05:00'");
    
    // ✅ VERIFICAR COLUMNAS EN EL ORDEN CORRECTO
    $columnas = [
        'responsable' => "VARCHAR(100) DEFAULT NULL AFTER monto",
        'archivo' => "VARCHAR(255) DEFAULT NULL AFTER responsable",  // ⭐ DESPUÉS de responsable
        'tipo_comprobante' => "VARCHAR(50) DEFAULT NULL AFTER archivo",
        'serie_comprobante' => "VARCHAR(20) DEFAULT NULL AFTER tipo_comprobante",
        'numero_comprobante' => "VARCHAR(50) DEFAULT NULL AFTER serie_comprobante",
        'ruc_proveedor' => "VARCHAR(11) DEFAULT NULL AFTER numero_comprobante",
        'razon_social' => "VARCHAR(255) DEFAULT NULL AFTER ruc_proveedor",
        'tipo_compra' => "VARCHAR(50) DEFAULT NULL AFTER razon_social",
        'detalles_proveedor' => "VARCHAR(500) DEFAULT NULL AFTER tipo_compra",
        'motivo_viaje' => "VARCHAR(255) DEFAULT NULL AFTER detalles_proveedor",
        'destino_viaje' => "VARCHAR(255) DEFAULT NULL AFTER motivo_viaje"
    ];
    
    foreach ($columnas as $columna => $definicion) {
        $result = $conn_proyecto->query("SHOW COLUMNS FROM egresos LIKE '$columna'");
        if ($result->num_rows == 0) {
            // Separar el nombre de la columna de la definición AFTER
            $partes = explode(' AFTER ', $definicion);
            $tipo_columna = $partes[0];
            
            if (isset($partes[1])) {
                // Tiene AFTER
                $sql = "ALTER TABLE egresos ADD COLUMN $columna $tipo_columna AFTER {$partes[1]}";
            } else {
                // No tiene AFTER
                $sql = "ALTER TABLE egresos ADD COLUMN $columna $tipo_columna";
            }
            
            if ($conn_proyecto->query($sql)) {
                error_log("✅ Columna '$columna' agregada a egresos de $proyecto_nombre");
            } else {
                error_log("❌ Error al agregar columna '$columna': " . $conn_proyecto->error);
            }
        }
    }
    
    return $conn_proyecto;
}
// Crear directorios para archivos si no existen
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}
if (!file_exists('uploads/pedidos')) {
    mkdir('uploads/pedidos', 0777, true);
}

// Obtener rol del usuario logueado
$usuario_logueado = $_SESSION['nombre'] ?? '';
$rol_usuario = $_SESSION['rol'] ?? '';

// Variable para controlar mensajes
$mensaje = '';
$tipo_mensaje = 'success';

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
case 'aprobar_pedido':
if (in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])) {
        $pedido_id = intval($_POST['pedido_id']);
        $comentario = $_POST['comentario_aprobacion'] ?? '';
        
        error_log("========== INICIO APROBACIÓN PEDIDO ==========");
        error_log("👤 Usuario que aprueba: " . $usuario_logueado);
        error_log("🆔 ID Pedido: " . $pedido_id);
        
        // ===== PROCESAR MÚLTIPLES ARCHIVOS =====
        $archivos_subidos = [];
        if (isset($_FILES['archivos_aprobacion']) && !empty($_FILES['archivos_aprobacion']['name'][0])) {
            $total_archivos = count($_FILES['archivos_aprobacion']['name']);
            error_log("📎 Total archivos recibidos: " . $total_archivos);
            
            for ($i = 0; $i < $total_archivos; $i++) {
                if ($_FILES['archivos_aprobacion']['error'][$i] == 0) {
                    $nombre_archivo = time() . '_' . $i . '_' . $_FILES['archivos_aprobacion']['name'][$i];
                    $ruta_archivo = 'uploads/' . $nombre_archivo;
                    
                    if (move_uploaded_file($_FILES['archivos_aprobacion']['tmp_name'][$i], $ruta_archivo)) {
                        $archivos_subidos[] = $nombre_archivo;
                        error_log("✅ Archivo subido: " . $nombre_archivo);
                    } else {
                        error_log("❌ Error al mover archivo: " . $nombre_archivo);
                    }
                }
            }
        }
        
        $stmt = $conn->prepare("SELECT * FROM pedidos_caja_chica WHERE id = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $pedido = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($pedido) {
            error_log("📋 PEDIDO ENCONTRADO:");
            error_log("   - Solicitante: " . $pedido['solicitante']);
            error_log("   - Monto: S/ " . $pedido['monto_solicitado']);
            error_log("   - Proyecto: " . $pedido['proyecto']);
            error_log("   - Fecha: " . $pedido['fecha_solicitud']);
            
            $conn->begin_transaction();
            try {
            
                // 1. Actualizar estado del pedido CON ARCHIVOS
                // 🎯 FIX PRINCIPAL: Solo guardar JSON si hay archivos, sino NULL
                $archivos_json = !empty($archivos_subidos) ? json_encode($archivos_subidos) : NULL;
                error_log("💾 Guardando archivos JSON: " . ($archivos_json ?? 'NULL'));
                
                $stmt = $conn->prepare("UPDATE pedidos_caja_chica SET estado = 'aprobado', fecha_respuesta = NOW(), respondido_por = ?, comentario_respuesta = ?, archivos_respuesta = ? WHERE id = ?");
                $stmt->bind_param("sssi", $usuario_logueado, $comentario, $archivos_json, $pedido_id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error al actualizar pedido: " . $stmt->error);
                }
                $stmt->close();
                error_log("✅ Pedido actualizado a APROBADO");
                
                $responsable = strtolower(trim($pedido['solicitante']));
                error_log("👤 Responsable normalizado: '" . $responsable . "'");
                
              // Inicializar campos de comprobante
$tipo_comprobante = NULL;
$serie_comprobante = NULL;
$numero_comprobante = NULL;
$ruc_proveedor = NULL;
$razon_social = NULL;
$tipo_compra = NULL;
$detalles_proveedor = NULL;
$motivo_viaje = NULL;
$destino_viaje = NULL;

// ✅ CORRECCIÓN - Cambiar la línea ~378
$stmt_mov = $conn->prepare("INSERT INTO movimientos (
    fecha, monto, responsable, proyecto, detalle, archivo, tipo_caja,
    tipo_comprobante, serie_comprobante, numero_comprobante, 
    ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
    motivo_viaje, destino_viaje
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt_mov->bind_param("sdssssssssssssss",  // 16 caracteres
    $pedido['fecha_solicitud'],        // 1. s (string)
    $pedido['monto_solicitado'],       // 2. d (decimal)
    $responsable,                       // 3. s
    $pedido['proyecto'],                // 4. s
    $pedido['detalle'],                 // 5. s
    $pedido['archivo'],                 // 6. s
    $tipo_caja,                         // 7. s ⭐ ESTE FALTABA EN EL STRING
    $tipo_comprobante,                  // 8. s
    $serie_comprobante,                 // 9. s
    $numero_comprobante,                // 10. s
    $ruc_proveedor,                     // 11. s
    $razon_social,                      // 12. s
    $tipo_compra,                       // 13. s
    $detalles_proveedor,                // 14. s
    $motivo_viaje,                      // 15. s
    $destino_viaje                      // 16. s
);
                
// 3. Obtener ROL del solicitante
$stmt_usuario = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
$stmt_usuario->bind_param("s", $responsable);
$stmt_usuario->execute();
$result_usuario = $stmt_usuario->get_result();

if ($result_usuario->num_rows > 0) {
    $usuario_data = $result_usuario->fetch_assoc();
    $rol_solicitante = strtolower(trim($usuario_data['rol'])); // ✅ Normalizar a minúsculas y limpiar espacios
    error_log("👔 ROL del solicitante: '" . $rol_solicitante . "'");
    
    // 4. Asignar dinero a TODOS los roles excepto "administrativo"
    $roles_sin_asignacion = ['administrativo', 'administracion']; // ✅ Incluir variantes
    
    if (!in_array($rol_solicitante, $roles_sin_asignacion)) {
        error_log("🎯 PROCEDIENDO A ASIGNAR DINERO (Rol permitido: $rol_solicitante)");
        
        // Buscar asignación activa existente
        $stmt_check = $conn->prepare("
            SELECT id, monto, saldo_pendiente 
            FROM asignaciones_responsables 
            WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
            AND estado = 'activo' 
            ORDER BY fecha DESC 
            LIMIT 1
        ");
        $stmt_check->bind_param("s", $responsable);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($asignacion_existente = $result_check->fetch_assoc()) {
            // ✅ ACTUALIZAR asignación existente
            $nuevo_monto = floatval($asignacion_existente['monto']) + floatval($pedido['monto_solicitado']);
            $nuevo_saldo = floatval($asignacion_existente['saldo_pendiente']) + floatval($pedido['monto_solicitado']);
            
            error_log("📊 ACTUALIZANDO asignación ID: " . $asignacion_existente['id']);
            error_log("   - Monto anterior: S/ " . number_format($asignacion_existente['monto'], 2));
            error_log("   - Monto a sumar: S/ " . number_format($pedido['monto_solicitado'], 2));
            error_log("   - Monto nuevo: S/ " . number_format($nuevo_monto, 2));
            error_log("   - Saldo nuevo: S/ " . number_format($nuevo_saldo, 2));
            
            $stmt_update = $conn->prepare("
                UPDATE asignaciones_responsables 
                SET monto = ?, 
                    saldo_pendiente = ? 
                WHERE id = ?
            ");
            $stmt_update->bind_param("ddi", $nuevo_monto, $nuevo_saldo, $asignacion_existente['id']);
            
            if ($stmt_update->execute()) {
                error_log("✅ ASIGNACIÓN ACTUALIZADA EXITOSAMENTE");
                error_log("   - Responsable: " . $responsable);
                error_log("   - Nuevo total asignado: S/ " . number_format($nuevo_monto, 2));
            } else {
                error_log("❌ ERROR AL ACTUALIZAR: " . $stmt_update->error);
                throw new Exception("Error al actualizar asignación: " . $stmt_update->error);
            }
            $stmt_update->close();
            
        } else {
            // ✅ CREAR nueva asignación
            error_log("📊 CREANDO NUEVA ASIGNACIÓN");
            error_log("   - Responsable: " . $responsable);
            error_log("   - Monto: S/ " . number_format($pedido['monto_solicitado'], 2));
            error_log("   - Proyecto: " . $pedido['proyecto']);
            
            $stmt_asig = $conn->prepare("
                INSERT INTO asignaciones_responsables 
                (fecha, responsable, monto, proyecto, detalle, estado, monto_gastado, saldo_pendiente, archivo) 
                VALUES (?, ?, ?, ?, ?, 'activo', 0, ?, ?)
            ");
            
            $stmt_asig->bind_param("ssdssds", 
                $pedido['fecha_solicitud'], 
                $responsable, 
                $pedido['monto_solicitado'], 
                $pedido['proyecto'], 
                $pedido['detalle'], 
                $pedido['monto_solicitado'], 
                $pedido['archivo']
            );
            
            if ($stmt_asig->execute()) {
                $nueva_asignacion_id = $conn->insert_id;
                error_log("✅ NUEVA ASIGNACIÓN CREADA EXITOSAMENTE");
                error_log("   - ID de asignación: " . $nueva_asignacion_id);
                error_log("   - Responsable: " . $responsable);
                error_log("   - Monto asignado: S/ " . number_format($pedido['monto_solicitado'], 2));
            } else {
                error_log("❌ ERROR AL CREAR ASIGNACIÓN: " . $stmt_asig->error);
                throw new Exception("Error al crear asignación: " . $stmt_asig->error);
            }
            $stmt_asig->close();
        }
        
        $stmt_check->close();
        
    } else {
        error_log("⚠️ ROL '$rol_solicitante' NO RECIBE ASIGNACIÓN AUTOMÁTICA");
        error_log("   - Este rol solo registra gastos directos de caja chica");
        error_log("   - No se crea entrada en asignaciones_responsables");
    }
    
} else {
    error_log("❌ USUARIO NO ENCONTRADO EN BD");
    error_log("   - Buscando por nombre: '" . $responsable . "'");
    error_log("   - Verifica que el nombre en 'pedidos_caja_chica' coincida con 'usuarios.nombre'");
}

$stmt_usuario->close();
                
                $conn->commit();
                error_log("✅ TRANSACCIÓN CONFIRMADA");
                error_log("========== FIN APROBACIÓN PEDIDO ==========");
                
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=pedido_aprobado");
                exit();
                
            } catch (Exception $e) {
                $conn->rollback();
                error_log("❌ ERROR EN TRANSACCIÓN: " . $e->getMessage());
                error_log("========== ERROR EN APROBACIÓN ==========");
                header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_aprobar");
                exit();
            }
        } else {
            error_log("❌ PEDIDO NO ENCONTRADO - ID: " . $pedido_id);
        }
    } else {
        error_log("❌ USUARIO SIN PERMISOS: " . $usuario_logueado . " (Rol: " . $rol_usuario . ")");
    }
    break;
                
            case 'rechazar_pedido':
if (in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])) {
                    $pedido_id = intval($_POST['pedido_id']);
                    $comentario = $_POST['comentario_rechazo'];
                    
                    $stmt = $conn->prepare("UPDATE pedidos_caja_chica SET estado = 'rechazado', fecha_respuesta = NOW(), respondido_por = ?, comentario_respuesta = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $usuario_logueado, $comentario, $pedido_id);
                    
                    if ($stmt->execute()) {
                        header("Location: " . $_SERVER['PHP_SELF'] . "?success=pedido_rechazado");
                        exit();
                    }
                }
                break;
                
            case 'agregar_presupuesto':
                $monto = floatval($_POST['monto']);
                $stmt = $conn->prepare("INSERT INTO presupuesto (monto) VALUES (?)");
                $stmt->bind_param("d", $monto);
                if ($stmt->execute()) {
                    header("Location: " . $_SERVER['PHP_SELF'] . "?success=presupuesto_agregado");
                    exit();
                } else {
                    header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_presupuesto");
                    exit();
                }
                break;
                
          case 'registrar_gasto':
    $fecha = $_POST['fecha'];
    $monto = floatval($_POST['monto']);
    $responsable_original = $_POST['responsable'];
    $proyecto = $_POST['proyecto']; // Nombre del proyecto (ej: "Proyecto Pedregal")
$categoria = $_POST['categoria']; // Categoría seleccionada (ej: "Marketing Digital")
    $detalle = $_POST['detalle'];
    $archivo = '';
    
    // NORMALIZAR nombre del responsable a minúsculas
    $responsable = strtolower(trim($responsable_original));
    
    // Manejar subida de archivo
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        $nombre_archivo = time() . '_' . $_FILES['archivo']['name'];
        $ruta_archivo = 'uploads/' . $nombre_archivo;
        
        if (move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_archivo)) {
            $archivo = $nombre_archivo;
        }
    }
    
// OBTENER ROL DEL USUARIO DESDE LA BD DE USUARIOS
$stmt_usuario = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
$stmt_usuario->bind_param("s", $responsable);
$stmt_usuario->execute();
$result_usuario = $stmt_usuario->get_result();

if ($result_usuario->num_rows == 0) {
    header("Location: " . $_SERVER['PHP_SELF'] . "?error=responsable_invalido");
    exit();
}

$usuario_data = $result_usuario->fetch_assoc();
$rol_usuario = $usuario_data['rol'];
$stmt_usuario->close();

// Determinar tipo_caja según ROL
if (in_array($rol_usuario, ['asesor', 'marketing'])) {
    $tipo_caja = 'chica'; // Asignación a caja personal
} elseif ($rol_usuario === 'administrativo') {
    $tipo_caja = 'chica'; // Gasto directo de caja chica
} else {
    $tipo_caja = 'chica'; // Default
}
    
    // ===== COMENZAR TRANSACCIÓN =====
    $conn->begin_transaction();
    
    try {
        // 1. INSERTAR EN movimientos (gasto de Caja Chica)
// Capturar datos del formulario
$tipo_comprobante = !empty($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : NULL;
$serie_comprobante = !empty($_POST['serie_comprobante']) ? $_POST['serie_comprobante'] : NULL;
$numero_comprobante = !empty($_POST['numero_comprobante']) ? $_POST['numero_comprobante'] : NULL;
$ruc_proveedor = !empty($_POST['ruc_proveedor']) ? $_POST['ruc_proveedor'] : NULL;
$razon_social = !empty($_POST['razon_social']) ? $_POST['razon_social'] : NULL;
$tipo_compra = !empty($_POST['tipo_compra']) ? $_POST['tipo_compra'] : NULL;
$detalles_proveedor = !empty($_POST['detalles_proveedor']) ? $_POST['detalles_proveedor'] : NULL;
$motivo_viaje = !empty($_POST['motivo_viaje']) ? $_POST['motivo_viaje'] : NULL;
$destino_viaje = !empty($_POST['destino_viaje']) ? $_POST['destino_viaje'] : NULL;

$stmt = $conn->prepare("INSERT INTO movimientos (
    fecha, monto, responsable, proyecto, detalle, archivo, tipo_caja,
    tipo_comprobante, serie_comprobante, numero_comprobante, 
    ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
    motivo_viaje, destino_viaje
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sdssssssssssssss", 
    $fecha, 
    $monto, 
    $responsable, 
    $proyecto, 
    $detalle, 
    $archivo, 
    $tipo_caja,
    $tipo_comprobante, 
    $serie_comprobante, 
    $numero_comprobante,
    $ruc_proveedor, 
    $razon_social, 
    $tipo_compra, 
    $detalles_proveedor,
    $motivo_viaje, 
    $destino_viaje
);
        if (!$stmt->execute()) {
            throw new Exception("Error al registrar movimiento: " . $stmt->error);
        }
        $stmt->close();

// ===== INSERTAR TAMBIÉN EN EGRESOS DEL PROYECTO SELECCIONADO =====
$conn_proyecto = conectarProyectoEgresos($proyecto, $proyectos_egresos);

if ($conn_proyecto) {
    // ✅ PASO 1: Insertar egreso SIN columna archivo
    $stmt_egreso = $conn_proyecto->prepare("INSERT INTO egresos (
        fecha, 
        categoria, 
        monto, 
        descripcion, 
        responsable,
        tipo_comprobante, 
        serie_comprobante, 
        numero_comprobante, 
        ruc_proveedor, 
        razon_social, 
        tipo_compra, 
        detalles_proveedor,
        motivo_viaje, 
        destino_viaje
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt_egreso->bind_param("ssdsssssssssss",
        $fecha,              
        $categoria,          
        $monto,              
        $detalle,            
        $responsable,        
        $tipo_comprobante,   
        $serie_comprobante,  
        $numero_comprobante, 
        $ruc_proveedor,      
        $razon_social,       
        $tipo_compra,        
        $detalles_proveedor, 
        $motivo_viaje,       
        $destino_viaje       
    );
    
    if ($stmt_egreso->execute()) {
        $egreso_id = $conn_proyecto->insert_id;
        error_log("✅ Egreso registrado en $proyecto - ID: $egreso_id - Categoría: $categoria");
        
        // ✅ PASO 2: Si hay archivo, guardarlo en tabla archivo_egresos
        if (!empty($archivo)) {
            // Verificar si existe tabla archivo_egresos
            $result_table = $conn_proyecto->query("SHOW TABLES LIKE 'archivo_egresos'");
            
            if ($result_table->num_rows == 0) {
                // Crear tabla archivo_egresos
                $create_table = "CREATE TABLE IF NOT EXISTS archivo_egresos (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    egreso_id INT NOT NULL,
                    nombre_archivo VARCHAR(255) NOT NULL,
                    nombre_original VARCHAR(255) NOT NULL,
                    ruta_archivo VARCHAR(500) NOT NULL,
                    tipo_archivo VARCHAR(100),
                    tamaño_archivo INT,
                    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_egreso (egreso_id)
                )";
                
                if ($conn_proyecto->query($create_table)) {
                    error_log("✅ Tabla archivo_egresos creada en $proyecto");
                }
            }
            
            // Obtener info del archivo
            $ruta_archivo_completa = 'uploads/' . $archivo;
            
            if (file_exists($ruta_archivo_completa)) {
                $tipo_archivo = mime_content_type($ruta_archivo_completa);
                $tamano_archivo = filesize($ruta_archivo_completa);
                
                // Insertar en archivo_egresos
                $stmt_archivo = $conn_proyecto->prepare("INSERT INTO archivo_egresos 
                    (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) 
                    VALUES (?, ?, ?, ?, ?, ?)");
                
                $stmt_archivo->bind_param("issssi", 
                    $egreso_id, 
                    $archivo, 
                    $archivo, 
                    $ruta_archivo_completa, 
                    $tipo_archivo, 
                    $tamano_archivo
                );
                
                if ($stmt_archivo->execute()) {
                    error_log("✅ Archivo guardado en archivo_egresos de $proyecto - Archivo: $archivo");
                } else {
                    error_log("❌ Error al guardar archivo: " . $stmt_archivo->error);
                }
                
                $stmt_archivo->close();
            } else {
                error_log("⚠️ Archivo no encontrado: $ruta_archivo_completa");
            }
        }
        
    } else {
        error_log("❌ ERROR al registrar en egresos: " . $stmt_egreso->error);
        throw new Exception("Error al registrar en egresos: " . $stmt_egreso->error);
    }
    
    $stmt_egreso->close();
    $conn_proyecto->close();
} else {
    error_log("⚠️ No se pudo conectar al proyecto: $proyecto");
}
        // 2. CREAR/ACTUALIZAR EN asignaciones_responsables (solo para asesores y marketing)
if (in_array($rol_usuario, ['asesor', 'marketing', 'gerencia', 'dueño'])) {
            // Verificar si ya existe una asignación activa
            $stmt_check = $conn->prepare("
                SELECT id, monto, saldo_pendiente 
                FROM asignaciones_responsables 
                WHERE LOWER(responsable) = LOWER(?)
                AND estado = 'activo'
                ORDER BY fecha DESC
                LIMIT 1
            ");
            $stmt_check->bind_param("s", $responsable);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            
            if ($asignacion_existente = $result_check->fetch_assoc()) {
                // Actualizar asignación existente sumando el nuevo monto
                $nuevo_monto_total = $asignacion_existente['monto'] + $monto;
                $nuevo_saldo = $asignacion_existente['saldo_pendiente'] + $monto;
                
                $stmt_update = $conn->prepare("
                    UPDATE asignaciones_responsables 
                    SET monto = ?,
                        saldo_pendiente = ?
                    WHERE id = ?
                ");
                $stmt_update->bind_param("ddi", $nuevo_monto_total, $nuevo_saldo, $asignacion_existente['id']);
                
                if (!$stmt_update->execute()) {
                    throw new Exception("Error al actualizar asignación: " . $stmt_update->error);
                }
                $stmt_update->close();
            } else {
                // Crear nueva asignación
                $stmt_asignacion = $conn->prepare("
                    INSERT INTO asignaciones_responsables 
                    (fecha, responsable, monto, proyecto, detalle, estado, monto_gastado, saldo_pendiente, archivo)
                    VALUES (?, ?, ?, ?, ?, 'activo', 0, ?, ?)
                ");
                $stmt_asignacion->bind_param("ssdssds", $fecha, $responsable, $monto, $proyecto, $detalle, $monto, $archivo);
                
                if (!$stmt_asignacion->execute()) {
                    throw new Exception("Error al crear asignación: " . $stmt_asignacion->error);
                }
                $stmt_asignacion->close();
            }
            
            $stmt_check->close();
        }
        
        // CONFIRMAR TRANSACCIÓN
        $conn->commit();
        
        header("Location: " . $_SERVER['PHP_SELF'] . "?success=gasto_registrado");
        exit();
        
    } catch (Exception $e) {
        // REVERTIR TODO SI HAY ERROR
        $conn->rollback();
        error_log("ERROR TRANSACCIÓN CAJA CHICA: " . $e->getMessage());
        header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_gasto");
        exit();
    }
    break;
                
            case 'subir_archivo':
                $movimiento_id = intval($_POST['movimiento_id']);
                
                if (isset($_FILES['archivo_nuevo']) && $_FILES['archivo_nuevo']['error'] == 0) {
                    $nombre_archivo = time() . '_' . $_FILES['archivo_nuevo']['name'];
                    $ruta_archivo = 'uploads/' . $nombre_archivo;
                    
                    if (move_uploaded_file($_FILES['archivo_nuevo']['tmp_name'], $ruta_archivo)) {
                        $stmt = $conn->prepare("UPDATE movimientos SET archivo = ? WHERE id = ?");
                        $stmt->bind_param("si", $nombre_archivo, $movimiento_id);
                        
                        if ($stmt->execute()) {
                            header("Location: " . $_SERVER['PHP_SELF'] . "?success=archivo_subido");
                            exit();
                        } else {
                            header("Location: " . $_SERVER['PHP_SELF'] . "?error=error_archivo");
                            exit();
                        }
                        $stmt->close();
                    }
                }
                break;
        }
    }
}

// Manejar mensajes de éxito/error desde los parámetros GET
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'presupuesto_agregado':
            $mensaje = "Presupuesto agregado correctamente";
            $tipo_mensaje = 'success';
            break;
        case 'gasto_registrado':
            $mensaje = "Gasto registrado correctamente";
            $tipo_mensaje = 'success';
            break;
        case 'archivo_subido':
            $mensaje = "Archivo subido correctamente";
            $tipo_mensaje = 'success';
            break;
        case 'pedido_aprobado':
            $mensaje = "✅ Pedido aprobado y monto asignado correctamente";
            $tipo_mensaje = 'success';
            break;
        case 'pedido_rechazado':
            $mensaje = "❌ Pedido rechazado correctamente";
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'error_presupuesto':
            $mensaje = "Error al agregar presupuesto";
            $tipo_mensaje = 'error';
            break;
        case 'error_gasto':
            $mensaje = "Error al registrar gasto";
            $tipo_mensaje = 'error';
            break;
        case 'error_archivo':
            $mensaje = "Error al subir archivo";
            $tipo_mensaje = 'error';
            break;
        case 'error_aprobar':
            $mensaje = "Error al aprobar pedido";
            $tipo_mensaje = 'error';
            break;
    }
}

// ============ OBTENER PEDIDOS PENDIENTES ============
$pedidos_pendientes = null;
if (in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])) {
    $pedidos_pendientes = $conn->query("
        SELECT * FROM pedidos_caja_chica 
        WHERE estado = 'pendiente' 
        ORDER BY fecha_creacion DESC
    ");
}

// ============ FILTRO SIMPLE SOLO POR MES ============
$filtro_mes = isset($_GET['mes']) ? $_GET['mes'] : date('Y-m');

$where_cards = "WHERE DATE_FORMAT(fecha, '%Y-%m') = '" . $conn->real_escape_string($filtro_mes) . "'";
$where_presupuesto_cards = "WHERE DATE_FORMAT(fecha_creacion, '%Y-%m') = '" . $conn->real_escape_string($filtro_mes) . "'";
$where_presupuesto = $where_presupuesto_cards;

// ✅ PRESUPUESTO TOTAL = Solo incrementos positivos
$result_presupuesto = $conn->query("
    SELECT SUM(monto) as total 
    FROM presupuesto 
    $where_presupuesto_cards 
    AND monto > 0
");
$presupuesto_total = $result_presupuesto->fetch_assoc()['total'] ?? 0;

// ✅ GASTOS TOTALES = Movimientos + Pedidos Aprobados
$result_movimientos = $conn->query("SELECT SUM(monto) as total FROM movimientos $where_cards");
$gastos_movimientos = $result_movimientos->fetch_assoc()['total'] ?? 0;

$result_pedidos_aprobados = $conn->query("
    SELECT SUM(monto_solicitado) as total 
    FROM pedidos_caja_chica 
    WHERE estado = 'aprobado' 
    AND DATE_FORMAT(fecha_solicitud, '%Y-%m') = '" . $conn->real_escape_string($filtro_mes) . "'
");
$gastos_pedidos = $result_pedidos_aprobados->fetch_assoc()['total'] ?? 0;

// ✅ TOTAL DE GASTOS = Movimientos + Pedidos Aprobados
$gastos_total = $gastos_movimientos + $gastos_pedidos;

// ✅ SALDO DISPONIBLE
$saldo_disponible = $presupuesto_total - $gastos_total;


$query_movimientos = "
    SELECT 
        DATE_FORMAT(fecha, '%Y-%m') as mes,
        DATE_FORMAT(fecha, '%M %Y') as mes_nombre,
        COUNT(*) as cantidad,
        SUM(monto) as total_mes
    FROM movimientos
    $where_cards
    GROUP BY DATE_FORMAT(fecha, '%Y-%m') 
    ORDER BY mes DESC
";
$movimientos_por_mes = $conn->query($query_movimientos);

// Historial de presupuestos con filtros
$query_historial = "
    SELECT 
        id,
        monto,
        DATE_FORMAT(fecha_creacion, '%d/%m/%Y') as fecha_agregado,
        DATE_FORMAT(fecha_creacion, '%H:%i') as hora_agregado,
        fecha_creacion
    FROM presupuesto 
    $where_presupuesto
    ORDER BY fecha_creacion DESC
";
$historial_presupuestos = $conn->query($query_historial);
if (isset($_GET['corregir_historico']) && $_GET['corregir_historico'] == '1' && in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])) {
    
    echo "<div style='background: #8B4789; color: white; padding: 40px; margin: 20px; border-radius: 12px; font-family: monospace;'>";
    echo "<h2 style='color: #10b981; margin-bottom: 20px;'>🔧 CORRECCIÓN DE PRESUPUESTO HISTÓRICO</h2>";
    
    // Obtener todos los pedidos aprobados
    $pedidos_aprobados = $conn->query("
        SELECT id, monto_solicitado, fecha_solicitud, solicitante 
        FROM pedidos_caja_chica 
        WHERE estado = 'aprobado' 
        ORDER BY fecha_solicitud ASC
    ");
    
    if ($pedidos_aprobados && $pedidos_aprobados->num_rows > 0) {
        $total_descontado = 0;
        $contador = 0;
        
        echo "<p style='color: #fbbf24;'>📋 Total de pedidos aprobados encontrados: <strong>" . $pedidos_aprobados->num_rows . "</strong></p>";
        echo "<hr style='border-color: #374151; margin: 20px 0;'>";
        
        while ($pedido = $pedidos_aprobados->fetch_assoc()) {
            $monto_negativo = -1 * floatval($pedido['monto_solicitado']);
            
            $stmt_desc = $conn->prepare("INSERT INTO presupuesto (monto, fecha_creacion) VALUES (?, ?)");
            $stmt_desc->bind_param("ds", $monto_negativo, $pedido['fecha_solicitud']);
            
            if ($stmt_desc->execute()) {
                $total_descontado += $pedido['monto_solicitado'];
                $contador++;
                echo "<p style='color: #10b981;'>✅ ID #{$pedido['id']} - {$pedido['solicitante']} - S/. " . number_format($pedido['monto_solicitado'], 2) . " - " . date('d/m/Y', strtotime($pedido['fecha_solicitud'])) . "</p>";
            } else {
                echo "<p style='color: #ef4444;'>❌ ERROR ID #{$pedido['id']}: " . $stmt_desc->error . "</p>";
            }
            
            $stmt_desc->close();
        }
        
        echo "<hr style='border-color: #374151; margin: 20px 0;'>";
        echo "<h3 style='color: #10b981;'>✅ CORRECCIÓN COMPLETADA</h3>";
        echo "<p>📊 <strong>Pedidos procesados:</strong> $contador</p>";
        echo "<p>💰 <strong>Total descontado:</strong> S/. " . number_format($total_descontado, 2) . "</p>";
        echo "<p style='color: #fbbf24; margin-top: 20px;'>⚠️ <strong>IMPORTANTE:</strong> Elimina el parámetro <code>?corregir_historico=1</code> de la URL para evitar duplicados.</p>";
        
    } else {
        echo "<p style='color: #6b7280;'>ℹ️ No se encontraron pedidos aprobados para corregir.</p>";
    }
    
    echo "</div>";
    exit(); // Detener ejecución para mostrar solo el reporte
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Caja Chica - Inmobiliaria Beatriz Campos</title>
    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 50%, #f0fdf4 100%);
    min-height: 100vh;
    padding: 20px;
    color: #8B4789;
    line-height: 1.6;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 24px;
    box-shadow: 
        0 25px 50px -12px rgba(0, 0, 0, 0.1),
        0 0 0 1px rgba(255, 255, 255, 0.8);
    overflow: hidden;
    backdrop-filter: blur(20px);
}

.header {
    top:40px;
    background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
    color: white;
    padding: 48px 40px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: 
        radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
    pointer-events: none;
}

.header h1 {
    font-size: 3.2em;
    font-weight: 700;
    margin-bottom: 16px;
    letter-spacing: -0.02em;
    position: relative;
    z-index: 1;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.saldo-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin: 32px 0 0 0;
    position: relative;
    z-index: 1;
}

.saldo-card {
    background: rgba(255, 255, 255, 0.15);
    padding: 28px 24px;
    border-radius: 16px;
    text-align: center;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.saldo-card:hover {
    transform: translateY(-4px);
    background: rgba(255, 255, 255, 0.2);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
}

.saldo-card h3 {
    font-size: 0.95em;
    font-weight: 500;
    opacity: 0.9;
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.saldo-card .amount {
    font-size: 2.4em;
    font-weight: 800;
    letter-spacing: -0.02em;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.main-content {
    padding: 48px 40px;
}

.forms-container {
    display: grid;
    grid-template-columns: 1fr 1.5fr;
    gap: 32px;
    margin-bottom: 56px;
}

.form-card {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    padding: 32px;
    border-radius: 20px;
    border: 1px solid rgba(226, 232, 240, 0.8);
    box-shadow: 
        0 10px 25px -5px rgba(0, 0, 0, 0.06),
        0 8px 10px -6px rgba(0, 0, 0, 0.04);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.form-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #E91E8C 0%, #06b6d4 50%, #10b981 100%);
}

.form-card:hover {
    transform: translateY(-2px);
    box-shadow: 
        0 20px 40px -10px rgba(0, 0, 0, 0.12),
        0 10px 20px -8px rgba(0, 0, 0, 0.08);
}

.form-card h3 {
    color: #6B2F6B;
    margin-bottom: 28px;
    font-size: 1.5em;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 12px;
}

.form-group {
    margin-bottom: 24px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #334155;
    font-size: 0.95em;
    letter-spacing: 0.02em;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 16px 20px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-family: inherit;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: #ffffff;
    color: #8B4789;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #E91E8C;
    box-shadow: 
        0 0 0 3px rgba(233, 30, 140, 0.1),
        0 4px 12px rgba(233, 30, 140, 0.15);
    transform: translateY(-1px);
}

.form-group textarea {
    resize: vertical;
    min-height: 100px;
}

.btn {
    background: linear-gradient(135deg, #E91E8C 0%, #06b6d4 100%);
    color: white;
    padding: 16px 32px;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    font-family: inherit;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    width: 100%;
    position: relative;
    overflow: hidden;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
}

.btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(233, 30, 140, 0.4);
}

.btn:hover::before {
    left: 100%;
}

.btn:active {
    transform: translateY(0);
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-success:hover {
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.btn-danger:hover {
    box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
}

.btn-small {
    width: auto;
    padding: 10px 20px;
    font-size: 14px;
    margin: 4px;
    text-transform: none;
    letter-spacing: normal;
}

.btn-upload {
    background: linear-gradient(135deg, #E91E8C 0%, #3b82f6 100%);
    box-shadow: 0 4px 15px rgba(233, 30, 140, 0.25);
}

.loading {
    display: none;
}

.loading.show {
    display: inline-block;
}

.mensaje {
    padding: 20px 24px;
    border-radius: 12px;
    margin-bottom: 24px;
    border-left: 4px solid;
    font-weight: 500;
    backdrop-filter: blur(10px);
}

.mensaje.success {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
    color: #065f46;
    border-left-color: #10b981;
}

.mensaje.error {
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
    color: #991b1b;
    border-left-color: #ef4444;
}

.resumen-section {
    margin-top: 56px;
}

.resumen-section h2 {
    color: #6B2F6B;
    margin-bottom: 32px;
    font-size: 2.2em;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 16px;
    padding-bottom: 16px;
    border-bottom: 3px solid;
    border-image: linear-gradient(90deg, #E91E8C, #06b6d4, #10b981) 1;
}

.mes-card {
    background: #ffffff;
    border: 1px solid rgba(226, 232, 240, 0.6);
    border-radius: 16px;
    margin-bottom: 24px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.mes-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
}

.mes-header {
    background: linear-gradient(135deg, #8B4789 0%, #334155 100%);
    color: white;
    padding: 24px 28px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.mes-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: left 0.5s;
}

.mes-header:hover::before {
    left: 100%;
}

.mes-header:hover {
    background: linear-gradient(135deg, #6B2F6B 0%, #8B4789 100%);
}

.mes-content {
    display: none;
    padding: 32px 28px;
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
}

.mes-content.active {
    display: block;
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.controles-mes {
    display: flex;
    gap: 12px;
    margin-bottom: 28px;
    flex-wrap: wrap;
}

.movimientos-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
}

.movimientos-table th,
.movimientos-table td {
    padding: 16px 20px;
    text-align: left;
    border-bottom: 1px solid rgba(226, 232, 240, 0.8);
}

.movimientos-table th {
    background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    user-select: none;
    position: relative;
    text-transform: uppercase;
    font-size: 0.85em;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.movimientos-table th:hover {
    background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
    color: #8B4789;
}

.movimientos-table th.sortable::after {
    content: ' ↕️';
    font-size: 12px;
    opacity: 0.6;
}

.movimientos-table th.asc::after {
    content: ' ↑';
    color: #E91E8C;
}

.movimientos-table th.desc::after {
    content: ' ↓';
    color: #E91E8C;
}

.movimiento-row {
    transition: all 0.2s ease;
    border-left: 3px solid transparent;
}

.movimiento-row:hover {
    background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
    border-left-color: #E91E8C;
    transform: translateX(4px);
}

.monto-cell {
    font-weight: 700;
    color: #dc2626;
    font-size: 1.05em;
}

.archivo-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: linear-gradient(135deg, #E91E8C 0%, #3b82f6 100%);
    color: white;
    padding: 8px 14px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 0.85em;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(233, 30, 140, 0.3);
}

.archivo-link:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(233, 30, 140, 0.4);
}

.upload-form {
    display: inline-block;
    margin-left: 10px;
}

.file-upload-container {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 8px;
}

.file-input {
    width: auto;
    padding: 8px 12px;
    font-size: 13px;
    border-radius: 8px;
    border: 2px solid #e2e8f0;
    background: white;
}

.detalle-completo {
    max-width: 300px;
    word-wrap: break-word;
    line-height: 1.5;
    color: #475569;
}

.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(8px);
}

.modal-content {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
    margin: 10% auto;
    padding: 32px;
    border-radius: 20px;
    width: 90%;
    max-width: 600px;
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.8);
}

.modal-header {
    margin-bottom: 24px;
    border-bottom: 2px solid #e2e8f0;
    padding-bottom: 16px;
}

.modal-header h2 {
    color: #6B2F6B;
    font-size: 1.8em;
}

.close {
    color: #94a3b8;
    float: right;
    font-size: 32px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    line-height: 1;
}

.close:hover {
    color: #334155;
    transform: scale(1.1);
}

.badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
}

.badge-pendiente {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    color: #92400e;
}

.pedidos-pendientes {
    background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%);
    border: 2px solid #fb923c;
    border-radius: 20px;
    padding: 32px;
    margin-bottom: 40px;
    animation: pulseAlert 2s infinite;
}

@keyframes pulseAlert {
    0%, 100% { box-shadow: 0 0 0 0 rgba(251, 146, 60, 0.4); }
    50% { box-shadow: 0 0 0 10px rgba(251, 146, 60, 0); }
}

.pedidos-pendientes h3 {
    color: #c2410c;
    font-size: 1.8em;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.pedido-item {
    background: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 16px;
    border-left: 4px solid #fb923c;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
}

.pedido-item:hover {
    transform: translateX(8px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
}

.pedido-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 16px;
}

.pedido-info h4 {
    color: #8B4789;
    font-size: 1.2em;
    margin-bottom: 8px;
}

.pedido-monto {
    font-size: 2em;
    font-weight: 800;
    color: #E91E8C;
}

.pedido-details {
    color: #64748b;
    margin-bottom: 16px;
    line-height: 1.8;
}

.pedido-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

@media (max-width: 1024px) {
    .forms-container {
        grid-template-columns: 1fr;
        gap: 24px;
    }
    
    .main-content {
        padding: 32px 24px;
    }
    
    .header {
        padding: 32px 24px;
    }
    
    .header h1 {
        font-size: 2.5em;
    }
}

@media (max-width: 768px) {
    body {
        padding: 12px;
    }
    
    .container {
        border-radius: 16px;
    }
    
    .saldo-info {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    
    .saldo-card {
        padding: 20px;
    }
    
    .saldo-card .amount {
        font-size: 2em;
    }
    
    .main-content {
        padding: 24px 20px;
    }
    
    .form-card {
        padding: 24px 20px;
    }
    
    .movimientos-table {
        font-size: 14px;
    }
    
    .movimientos-table th,
    .movimientos-table td {
        padding: 12px 8px;
    }
    
    .controles-mes {
        flex-direction: column;
    }
    
    .btn-small {
        width: 100%;
        margin: 2px 0;
    }
    
    .mes-header {
        padding: 20px;
        flex-direction: column;
        gap: 8px;
        text-align: center;
    }
    
    .mes-content {
        padding: 20px;
    }
    
    .header h1 {
        font-size: 2em;
    }
    
    .resumen-section h2 {
        font-size: 1.8em;
    }
}

@media (max-width: 480px) {
    .header h1 {
        font-size: 1.8em;
    }
    
    .saldo-card .amount {
        font-size: 1.8em;
    }
    
    .movimientos-table {
        font-size: 12px;
    }
    
    .file-upload-container {
        flex-direction: column;
        align-items: stretch;
        gap: 8px;
    }
    
    .detalle-completo {
        max-width: 200px;
    }
}
.header-top {
    position: absolute;
    top: 20px;
    left: 20px;
    z-index: 10;
}

.btn-volver {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    color: white;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95em;
    border: 1px solid rgba(255, 255, 255, 0.3);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.btn-volver:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateX(-4px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.btn-volver span {
    font-size: 1.5em;
    line-height: 1;
    transition: transform 0.3s ease;
}

.btn-volver:hover span {
    transform: translateX(-4px);
}
/* FILTROS DE CARDS */
.filtros-cards {
    display: flex;
    gap: 12px;
    justify-content: center;
    margin-top: 24px;
    flex-wrap: wrap;
}

.btn-filtro {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(10px);
    color: white;
    padding: 10px 20px;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 12px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 14px;
}

.btn-filtro:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-2px);
}

.btn-filtro.active {
    background: white;
    color: #E91E8C;
    border-color: white;
}
.btn-exportar {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(16, 185, 129, 0.9);
    backdrop-filter: blur(10px);
    color: white;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95em;
    border: 1px solid rgba(255, 255, 255, 0.3);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-exportar:hover {
    background: rgba(5, 150, 105, 1);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.5);
}

.btn-exportar span {
    font-size: 1.3em;
    line-height: 1;
}
.btn-exportar-pasajes {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(59, 130, 246, 0.9);
    backdrop-filter: blur(10px);
    color: white;
    padding: 12px 24px;
    border-radius: 12px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.95em;
    border: 1px solid rgba(255, 255, 255, 0.3);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.btn-exportar-pasajes:hover {
    background: rgba(37, 99, 235, 1);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(59, 130, 246, 0.5);
}

.btn-exportar-pasajes span {
    font-size: 1.3em;
    line-height: 1;
}

/* ── COMPACT OVERRIDES ── */
.header { padding: 16px 24px !important; }
.header h1 { font-size: 1.7em !important; margin-bottom: 8px !important; }
.saldo-info { gap: 12px !important; margin: 10px 0 0 0 !important; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) !important; }
.saldo-card { padding: 11px 14px !important; border-radius: 10px !important; }
.saldo-card h3 { font-size: 0.78em !important; margin-bottom: 4px !important; }
.saldo-card .amount { font-size: 1.45em !important; }
.main-content { padding: 18px 22px !important; }
.forms-container { gap: 16px !important; margin-bottom: 18px !important; }
.form-card { padding: 14px 16px !important; border-radius: 12px !important; }
.form-card h3 { font-size: 1.0em !important; margin-bottom: 10px !important; gap: 8px !important; }
.form-group { margin-bottom: 9px !important; }
.form-group label { margin-bottom: 3px !important; font-size: 0.80em !important; }
.form-group input, .form-group textarea, .form-group select { padding: 6px 10px !important; font-size: 13px !important; border-radius: 7px !important; }
.form-group textarea { min-height: 54px !important; }
.btn { padding: 8px 16px !important; font-size: 13px !important; border-radius: 8px !important; }
.btn-small { padding: 5px 10px !important; font-size: 12px !important; margin: 2px !important; }
.resumen-section { margin-top: 18px !important; }
.resumen-section h2 { font-size: 1.2em !important; margin-bottom: 12px !important; padding-bottom: 8px !important; gap: 8px !important; }
.mes-card { margin-bottom: 10px !important; border-radius: 10px !important; }
.mes-header { padding: 10px 14px !important; }
.mes-content { padding: 12px 16px !important; }
.controles-mes { gap: 8px !important; margin-bottom: 10px !important; }
.movimientos-table th, .movimientos-table td { padding: 7px 10px !important; }
.movimientos-table th { font-size: 0.74em !important; }
.pedidos-pendientes { padding: 14px 18px !important; margin-bottom: 14px !important; border-radius: 12px !important; }
.pedidos-pendientes h3 { font-size: 1.1em !important; }
.modal-content { padding: 18px 22px !important; }
.modal-header h2 { font-size: 1.3em !important; }
.badge { padding: 3px 8px !important; font-size: 0.78em !important; }
.mensaje { padding: 10px 14px !important; margin-bottom: 12px !important; }
.btn-volver, .btn-exportar, .btn-exportar-pasajes { padding: 7px 14px !important; font-size: 0.82em !important; border-radius: 8px !important; }
.header-top { top: 10px !important; left: 12px !important; gap: 6px !important; display: flex !important; align-items: center !important; }
    </style>
<style>
/* ── BC Design v2 · CRM-style dashboard ── */
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

*, *::before, *::after { animation: none !important; transition-duration: .12s !important; box-sizing: border-box; }

body {
    font-family: 'Inter','Segoe UI',sans-serif !important;
    background: #160238 !important;
    padding: 10px 14px !important;
    margin: 0 !important;
    min-height: 100vh !important;
}

/* ── Container: flex-column con gap fijo (no colapsa nunca) ── */
.container {
    max-width: 1380px !important;
    margin: 0 auto !important;
    background: transparent !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    border: none !important;
    backdrop-filter: none !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 24px !important;
    overflow: visible !important;
}

/* ── Header: banner degradado morado→rosa con borde blanco (para que resalte sobre el fondo oscuro) ── */
.header {
    background: linear-gradient(135deg, #4A1A57 0%, #7B2D8B 50%, #E91E8C 100%) !important;
    border-radius: 14px !important;
    padding: 0 !important;
    margin-bottom: 0 !important;
    border: 10px solid #ffffff !important;
    box-shadow: 0 6px 26px rgba(0,0,0,.28) !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    position: static !important;
    top: auto !important;
}
.header::before { display: none !important; }

/* Logo + nombre: ocultar */
.header > div:first-child { display: none !important; }
.header h1 { display: none !important; }

/* ── Header-top: fila de botones dentro del banner ── */
.header-top {
    position: static !important;
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: wrap !important;
    justify-content: flex-start !important;
    padding: 14px 18px !important;
    border-bottom: none !important;
    background: transparent !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    margin: 0 !important;
    top: auto !important;
    left: auto !important;
    z-index: auto !important;
}

/* Filtro de mes: misma superficie del banner, sin corte de color */
.header > div[style*="justify-content: center"] {
    padding: 12px 18px !important;
    border-radius: 0 !important;
    margin: 0 !important;
    display: flex !important;
    justify-content: center !important;
    align-items: center !important;
    gap: 12px !important;
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
}
.header > div[style*="justify-content: center"] label { font-size: 0.85em !important; font-weight: 600 !important; color: #fff !important; }
.header > div[style*="justify-content: center"] select {
    padding: 7px 12px !important;
    font-size: 0.85em !important;
    min-width: 160px !important;
    border-radius: 8px !important;
    border: 1.5px solid rgba(255,255,255,.4) !important;
    color: #4A1A57 !important;
    background: #fff !important;
}
.header > div[style*="justify-content: center"] button {
    padding: 7px 18px !important;
    font-size: 0.85em !important;
    border-radius: 8px !important;
    font-weight: 700 !important;
    background: #fff !important;
    color: #E91E8C !important;
    border: none !important;
    cursor: pointer !important;
}

/* ── Stat cards: grid de 4 cards individuales ── */
.saldo-info {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 16px !important;
    margin: 0 !important;
    background: transparent !important;
    border-radius: 0 !important;
    padding: 0 !important;
    box-shadow: none !important;
    border: none !important;
}

.saldo-card {
    background: #fff !important;
    border-radius: 14px !important;
    padding: 18px 20px !important;
    text-align: left !important;
    border: 1px solid rgba(15,23,42,.06) !important;
    border-top: 3px solid #7B2D8B !important;
    backdrop-filter: none !important;
    transition: transform .15s, box-shadow .15s !important;
    box-shadow: 0 2px 10px rgba(15,23,42,.06) !important;
    display: flex !important;
    flex-direction: column !important;
}
.saldo-card:last-child { border-right: none !important; }
.saldo-card:hover { transform: translateY(-2px) !important; box-shadow: 0 8px 20px rgba(15,23,42,.10) !important; }
.saldo-info .saldo-card:nth-child(1) { border-top-color: #7B2D8B !important; }
.saldo-info .saldo-card:nth-child(2) { border-top-color: #E91E8C !important; }
.saldo-info .saldo-card:nth-child(3) { border-top-color: #0097a7 !important; }
.saldo-info .saldo-card:nth-child(4) { border-top-color: #f57c00 !important; }

/* Ícono: círculo de color sólido (usa el color ya asignado por card vía inline style) */
.saldo-icon {
    order: 1 !important;
    width: 40px !important;
    height: 40px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 50% !important;
    color: #fff !important;
    font-size: 1.05em !important;
    margin-bottom: 12px !important;
    box-shadow: 0 3px 8px rgba(15,23,42,.16) !important;
}

/* Reordenar visualmente: ícono → número grande → etiqueta pequeña */
.saldo-card .amount { order: 2 !important; }
.saldo-card h3 { order: 3 !important; }
.saldo-card p { order: 4 !important; }

.saldo-card h3 {
    font-size: 0.66em !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: .6px !important;
    opacity: 1 !important;
    margin-bottom: 0 !important;
}
.saldo-info .saldo-card:nth-child(1) h3 { color: #7B2D8B !important; }
.saldo-info .saldo-card:nth-child(2) h3 { color: #E91E8C !important; }
.saldo-info .saldo-card:nth-child(3) h3 { color: #0097a7 !important; }
.saldo-info .saldo-card:nth-child(4) h3 { color: #c2410c !important; }

.saldo-card .amount {
    font-size: 1.9em !important;
    font-weight: 800 !important;
    color: #1e293b !important;
    letter-spacing: -.02em !important;
    text-shadow: none !important;
    line-height: 1.1 !important;
    margin-bottom: 4px !important;
}

.btn-volver {
    background: #f1f5f9 !important;
    border: 1.5px solid #e2e8f0 !important;
    color: #3D1054 !important;
    border-radius: 7px !important;
    padding: 5px 12px !important;
    font-size: 0.74em !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
}
.btn-volver:hover { background: #e2e8f0 !important; transform: none !important; }
.btn-volver span { font-size: 1em !important; }

.btn-exportar {
    background: #10b981 !important;
    border: none !important;
    color: #fff !important;
    border-radius: 8px !important;
    padding: 8px 16px !important;
    font-size: 0.80em !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    box-shadow: 0 3px 10px rgba(16,185,129,.28) !important;
    transition: transform .15s, box-shadow .15s !important;
}
.btn-exportar:hover { opacity: 1 !important; transform: translateY(-1px) !important; box-shadow: 0 6px 16px rgba(16,185,129,.34) !important; }

.btn-exportar-pasajes {
    background: #3b82f6 !important;
    border: none !important;
    color: #fff !important;
    border-radius: 8px !important;
    padding: 8px 16px !important;
    font-size: 0.80em !important;
    font-weight: 600 !important;
    text-decoration: none !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    box-shadow: 0 3px 10px rgba(59,130,246,.28) !important;
    transition: transform .15s, box-shadow .15s !important;
}
.btn-exportar-pasajes:hover { opacity: 1 !important; transform: translateY(-1px) !important; box-shadow: 0 6px 16px rgba(59,130,246,.34) !important; }


/* ── Main content: card blanca normal (sin flotante) ── */
.main-content {
    background: #fff !important;
    padding: 20px 22px !important;
    border-radius: 14px !important;
    box-shadow: 0 4px 24px rgba(0,0,0,.18) !important;
    margin-top: 0 !important;
    overflow: visible !important;
    border-top: none !important;
    position: static !important;
}

/* ── Form cards: cards dentro del contenedor blanco ── */
.form-card {
    background: #fafafa !important;
    border-radius: 10px !important;
    padding: 12px 14px !important;
    border: 1px solid rgba(123,45,139,.10) !important;
    box-shadow: 0 2px 8px rgba(74,26,87,.07) !important;
    position: relative !important;
    overflow: hidden !important;
}
.form-card::before { display: none !important; }
.form-card:hover { transform: none !important; box-shadow: 0 4px 14px rgba(74,26,87,.12) !important; }
.form-card h3 {
    color: #3D1054 !important;
    font-size: 0.88em !important;
    font-weight: 700 !important;
    margin-bottom: 10px !important;
    gap: 6px !important;
}

/* ── Forms ── */
.forms-container { gap: 12px !important; margin-bottom: 14px !important; }
.form-group { margin-bottom: 8px !important; }
.form-group label { font-size: 0.74em !important; margin-bottom: 3px !important; color: #475569 !important; font-weight: 600 !important; }
.form-group input, .form-group textarea, .form-group select {
    padding: 5px 9px !important;
    font-size: 0.78em !important;
    border-radius: 7px !important;
    border: 1.5px solid #e2e8f0 !important;
    color: #1e293b !important;
}
.form-group textarea { min-height: 48px !important; }
.form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    border-color: #7B2D8B !important;
    box-shadow: 0 0 0 2px rgba(123,45,139,.12) !important;
    transform: none !important;
    outline: none !important;
}

/* ── Botón principal ── */
.btn {
    background: linear-gradient(135deg, #7B2D8B 0%, #E91E8C 100%) !important;
    border: none !important;
    border-radius: 10px !important;
    padding: 9px 18px !important;
    font-size: 0.80em !important;
    font-weight: 700 !important;
    color: #fff !important;
    box-shadow: 0 4px 12px rgba(123,45,139,.30) !important;
    text-transform: none !important;
    letter-spacing: .2px !important;
    transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease !important;
}
.btn::before { display: none !important; }
.btn:hover { opacity: 1 !important; transform: translateY(-2px) !important; box-shadow: 0 8px 18px rgba(123,45,139,.40) !important; }
.btn:active { transform: translateY(0) !important; box-shadow: 0 3px 8px rgba(123,45,139,.30) !important; }
.btn-success { background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important; box-shadow: 0 4px 12px rgba(16,185,129,.30) !important; }
.btn-success:hover { box-shadow: 0 8px 18px rgba(16,185,129,.40) !important; }
.btn-danger  { background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%) !important; box-shadow: 0 4px 12px rgba(239,68,68,.30) !important; }
.btn-danger:hover { box-shadow: 0 8px 18px rgba(239,68,68,.40) !important; }
.btn-small   { padding: 4px 9px !important; font-size: 0.72em !important; width: auto !important; margin: 2px !important; }

/* ── Sección resumen ── */
.resumen-section { margin-top: 14px !important; }
.resumen-section h2 {
    font-size: 0.92em !important;
    font-weight: 800 !important;
    color: #3D1054 !important;
    margin-bottom: 10px !important;
    padding-bottom: 7px !important;
    gap: 6px !important;
    border-image: linear-gradient(90deg, #7B2D8B, #E91E8C) 1 !important;
}

/* ── Mes cards: dentro del contenedor blanco ── */
.mes-card { margin-bottom: 8px !important; border-radius: 9px !important; border: 1px solid rgba(123,45,139,.10) !important; box-shadow: 0 1px 6px rgba(74,26,87,.06) !important; overflow: hidden !important; }
.mes-card:hover { transform: none !important; box-shadow: 0 3px 12px rgba(74,26,87,.10) !important; }
.mes-header {
    background: linear-gradient(135deg, #3D1054 0%, #7B2D8B 100%) !important;
    color: #fff !important;
    padding: 8px 12px !important;
}
.mes-header::before { display: none !important; }
.mes-header:hover { background: linear-gradient(135deg, #2d0c3e 0%, #5c2068 100%) !important; }
.mes-content { padding: 10px 12px !important; background: #fff !important; }

/* ── Tabla de movimientos ── */
.movimientos-table { box-shadow: none !important; border: 1px solid #f1f5f9 !important; border-radius: 8px !important; overflow: hidden !important; }
.movimientos-table th {
    background: #3D1054 !important;
    color: #fff !important;
    font-size: 0.65em !important;
    padding: 5px 8px !important;
    text-transform: uppercase !important;
    letter-spacing: .04em !important;
}
.movimientos-table th:hover { background: #2d0c3e !important; color: #fff !important; }
.movimientos-table td { font-size: 0.74em !important; padding: 5px 8px !important; color: #334155 !important; }
.movimiento-row:hover { background: #faf5ff !important; border-left-color: #7B2D8B !important; transform: none !important; }
.controles-mes { gap: 6px !important; margin-bottom: 8px !important; }
.controles-mes select, .controles-mes input {
    padding: 4px 8px !important; font-size: 0.76em !important;
    border-radius: 6px !important; border: 1.5px solid rgba(123,45,139,.22) !important;
}

/* ── Pedidos pendientes ── */
.pedidos-pendientes {
    background: linear-gradient(135deg, #fdf4ff 0%, #fff0fa 100%) !important;
    border: 1.5px solid #E91E8C !important;
    border-left: 4px solid #E91E8C !important;
    border-radius: 10px !important;
    padding: 12px 14px !important;
    margin-bottom: 12px !important;
    box-shadow: none !important;
}
.pedidos-pendientes h3 { color: #3D1054 !important; font-size: 0.92em !important; margin-bottom: 10px !important; gap: 6px !important; }
.pedido-item { border-left: 3px solid #7B2D8B !important; border-radius: 8px !important; padding: 10px 12px !important; margin-bottom: 8px !important; }
.pedido-item:hover { transform: none !important; }
.pedido-info h4 { font-size: 0.82em !important; color: #3D1054 !important; }
.pedido-monto { font-size: 1.1em !important; color: #E91E8C !important; }
.pedido-details { font-size: 0.76em !important; margin-bottom: 8px !important; }
.pedido-actions { gap: 6px !important; }

/* ── Badge ── */
.badge { font-size: 0.67em !important; padding: 2px 7px !important; border-radius: 5px !important; }
.badge-pendiente { background: #fef3c7 !important; color: #92400e !important; }

/* ── Mensaje ── */
.mensaje { padding: 8px 12px !important; margin-bottom: 10px !important; font-size: 0.80em !important; border-radius: 8px !important; }

/* ── Modal ── */
.modal { align-items: flex-start !important; justify-content: center !important; padding: 30px 16px !important; overflow-y: auto !important; }
.modal-content { border-radius: 12px !important; padding: 0 18px 16px !important; box-shadow: 0 20px 50px rgba(0,0,0,.30) !important; margin: 0 !important; max-height: calc(100vh - 60px) !important; overflow-y: auto !important; -webkit-overflow-scrolling: touch !important; }
.modal-header { background: linear-gradient(135deg, #3D1054, #7B2D8B) !important; color: #fff !important; border-radius: 8px 8px 0 0 !important; padding: 14px 18px !important; margin: 0 -18px 14px !important; position: sticky !important; top: 0 !important; z-index: 2 !important; }
.modal-header h2 { color: #fff !important; font-size: 0.95em !important; }
.close { color: rgba(255,255,255,.8) !important; font-size: 22px !important; }

/* ── Botones que abren los modales de Presupuesto / Gasto ── */
.forms-container > button.btn { padding: 16px 40px !important; font-size: 1.02em !important; border-radius: 12px !important; min-width: 280px !important; }

/* ── Modal Registrar Gasto: más ancho, campos en 2 columnas, estética formal ── */
#modalGasto .modal-content { max-width: 860px !important; width: 94% !important; padding: 0 28px 26px !important; }
#modalGasto .modal-header { margin: 0 -28px 18px !important; padding: 16px 28px !important; }
#modalGasto .form-row-2 { display: grid !important; grid-template-columns: 1fr 1fr !important; column-gap: 20px !important; row-gap: 0 !important; margin-bottom: 14px !important; }
#modalGasto .form-row-2 .form-group { margin-bottom: 0 !important; }
#modalGasto .form-group { margin-bottom: 14px !important; }
#modalGasto .form-group label { color: #334155 !important; font-size: 0.78em !important; font-weight: 700 !important; letter-spacing: .2px !important; margin-bottom: 5px !important; }
#modalGasto .form-group input,
#modalGasto .form-group select,
#modalGasto .form-group textarea { border-radius: 8px !important; border: 1.5px solid #dfe3ea !important; padding: 8px 12px !important; font-size: 0.85em !important; }
#modalGasto #cardComprobante { margin-top: 22px !important; padding: 16px 18px !important; }
#modalGasto #tituloComprobante { font-size: 0.85em !important; text-transform: uppercase !important; letter-spacing: .4px !important; }
#modalGasto button[type="submit"] { margin-top: 22px !important; padding: 12px 24px !important; font-size: 0.9em !important; }
@media (max-width: 640px) { #modalGasto .form-row-2 { grid-template-columns: 1fr !important; row-gap: 14px !important; } }

/* ── Sección Información del Comprobante (inline styles) ── */
#cardComprobante {
    border: 1px solid rgba(123,45,139,.18) !important;
    border-left: 3px solid #7B2D8B !important;
    border-radius: 8px !important;
    padding: 9px 11px !important;
    margin-top: 8px !important;
}
#cardComprobante > div:first-child {
    margin-bottom: 7px !important;
    padding-bottom: 6px !important;
    border-bottom: 1px solid #f1f5f9 !important;
}
#tituloComprobante { font-size: 0.76em !important; font-weight: 700 !important; }
/* Grids dentro del comprobante */
#camposComprobante > div { gap: 6px !important; margin-bottom: 6px !important; }
#camposComprobante > div > div.form-group { margin-bottom: 0 !important; }
/* Info del viaje (pasajes) */
#camposPasajes > div:first-child { padding: 7px 10px !important; font-size: 0.76em !important; border-radius: 6px !important; margin-bottom: 8px !important; }

/* ── Archivo link ── */
.archivo-link {
    background: linear-gradient(135deg, #7B2D8B, #E91E8C) !important;
    padding: 4px 9px !important;
    font-size: 0.72em !important;
    border-radius: 6px !important;
    box-shadow: none !important;
}
.archivo-link:hover { transform: none !important; box-shadow: none !important; }
.file-input { padding: 4px 7px !important; font-size: 0.72em !important; border-radius: 6px !important; }
.file-upload-container { gap: 6px !important; margin-top: 4px !important; }

/* ── Estados vacíos de resumen ── */
.resumen-section > div[style*="text-align: center"][style*="padding: 40px"] {
    padding: 18px 14px !important;
    border-radius: 9px !important;
}
.resumen-section > div[style*="text-align: center"] h3 { font-size: 0.86em !important; margin-bottom: 4px !important; }
.resumen-section > div[style*="text-align: center"] p { font-size: 0.76em !important; }

/* ── Historial presupuesto: estado vacío ── */
div[style*="padding: 60px 20px"][style*="border: 2px dashed"] {
    padding: 20px 14px !important;
    border-radius: 9px !important;
}
div[style*="padding: 60px 20px"] > div[style*="font-size: 4em"] { font-size: 2em !important; margin-bottom: 8px !important; }
div[style*="padding: 60px 20px"] h3 { font-size: 0.88em !important; margin-bottom: 4px !important; }
div[style*="padding: 60px 20px"] p { font-size: 0.76em !important; }

/* ── Historial presupuesto: tarjeta resumen verde ── */
div[style*="background: linear-gradient(135deg, #ecfdf5"] {
    padding: 10px 14px !important;
    border-radius: 9px !important;
    margin-bottom: 10px !important;
    border-width: 1px !important;
}
div[style*="background: linear-gradient(135deg, #ecfdf5"] h3 { font-size: 0.82em !important; margin-bottom: 3px !important; }
div[style*="background: linear-gradient(135deg, #ecfdf5"] p { font-size: 0.72em !important; }
div[style*="background: linear-gradient(135deg, #ecfdf5"] > div > div[style*="font-size: 2.5em"] { font-size: 1.3em !important; }
div[style*="background: white"][style*="border-radius: 16px"] { border-radius: 8px !important; }

/* ── Celdas de historial de presupuesto ── */
.movimiento-row td[style*="font-weight: 600"][style*="color: #6B2F6B"] { color: #3D1054 !important; font-size: 0.74em !important; }
.movimiento-row td span[style*="background: linear-gradient"] { padding: 4px 9px !important; font-size: 0.82em !important; border-radius: 6px !important; }

/* ── Monto cell ── */
.monto-cell { font-size: 0.82em !important; }

/* ── Resumen section margin-top inline ── */
div.resumen-section[style*="margin-top: 56px"] { margin-top: 14px !important; }

/* ── Fix: cards de formulario no se estiran (grid stretch) ── */
.forms-container {
    display: flex !important;
    align-items: flex-start !important;
    flex-wrap: wrap !important;
}
.forms-container > .form-card { height: auto !important; align-self: flex-start !important; }
.forms-container > .form-card:nth-child(1) { flex: 1 1 320px !important; }
.forms-container > .form-card:nth-child(2) { flex: 1.6 1 420px !important; }
</style>
</head>
<body>
    <div class="container">
       <div class="header">
    <div style="display:flex;align-items:center;margin-bottom:10px;"><img src="beatriz.png" alt="Inmobiliaria Beatriz Campos" style="height:80px; margin-right:15px; vertical-align:middle;"><span style="font-size:1.3em;font-weight:700;color:white;">Inmobiliaria Beatriz Campos</span></div>
    <div class="header-top">
    <?php if (in_array($rol_usuario, ['administracion', 'gerencia', 'dueño'])): ?>
    <!-- 📊 BOTÓN EXCEL COMPLETO -->
<a href="excelcajachicacompleto.php?mes=<?php echo $filtro_mes; ?>"
       class="btn-exportar" 
       style="margin-left: 12px;">
        <span>📊</span> Exportar Todo
    </a>
    
    <!-- ✈️ BOTÓN EXCEL PASAJES - NUEVO -->
<a href="excelcajachicapasajes.php?mes=<?php echo $filtro_mes; ?>"
class="btn-exportar-pasajes" 
       style="margin-left: 12px;">
        <span>✈️</span> Exportar Pasajes
    </a>
    <?php endif; ?>
</div>
    <h1>💰 Sistema de Caja Chica</h1>
    <!-- FILTROS PARA CARDS -->
<!-- FILTROS PARA CARDS -->
<!-- FILTRO SIMPLE POR MES -->
<div style="background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(10px); padding: 20px; border-radius: 16px; margin-top: 24px; display: flex; justify-content: center; align-items: center; gap: 16px; border: 2px solid rgba(255, 255, 255, 0.3);">
    <form method="GET" style="display: flex; gap: 16px; align-items: center;">
        <label style="color: white; font-weight: 600; font-size: 1.1em;">📅 Seleccionar Mes:</label>
        <select name="mes" style="padding: 12px 20px; border-radius: 12px; border: 2px solid rgba(255, 255, 255, 0.3); background: white; font-size: 1em; font-weight: 600; color: #8B4789; min-width: 200px;">
           <?php
$meses_es = ['01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'];

for ($i = 0; $i < 12; $i++) {
    $mes = date('Y-m', strtotime("-$i month"));
    $año = date('Y', strtotime("-$i month"));
    $mes_num = date('m', strtotime("-$i month"));
    $mes_nombre = $meses_es[$mes_num] . ' ' . $año;
    $selected = ($mes == $filtro_mes) ? 'selected' : '';
    echo "<option value='$mes' $selected>$mes_nombre</option>";
}
?>
        </select>
        <button type="submit" style="background: white; color: #E91E8C; padding: 12px 24px; border: none; border-radius: 12px; font-weight: 700; cursor: pointer;">
            Aplicar
        </button>
    </form>
</div>
</div><!-- /header -->

<div class="saldo-info">
    <div class="saldo-card">
        <div class="saldo-icon" style="background:#7B2D8B;">💰</div>
        <h3>Presupuesto Total</h3>
        <div class="amount">S/. <?php echo number_format($presupuesto_total, 2); ?></div>
    </div>
    <div class="saldo-card">
        <div class="saldo-icon" style="background:#E91E8C;">📉</div>
        <h3>Gastos Totales</h3>
        <div class="amount">S/. <?php echo number_format($gastos_total, 2); ?></div>
    </div>
    <div class="saldo-card">
        <div class="saldo-icon" style="background:<?php echo $saldo_disponible >= 0 ? '#0097a7' : '#e74c3c'; ?>;">✅</div>
        <h3>Saldo Disponible</h3>
        <div class="amount" style="color: <?php echo $saldo_disponible >= 0 ? '#0097a7' : '#e74c3c'; ?>">
            S/. <?php echo number_format($saldo_disponible, 2); ?>
        </div>
    </div>

    <!-- 🆕 AÑADE ESTA NUEVA TARJETA AQUÍ -->
    <?php
    // Obtener pedidos pendientes
    $result_pendientes = $conn->query("
        SELECT COUNT(*) as total, SUM(monto_solicitado) as monto_total
        FROM pedidos_caja_chica
        WHERE estado = 'pendiente'
    ");
    $pendientes_data = $result_pendientes->fetch_assoc();
    $cantidad_pendientes = $pendientes_data['total'] ?? 0;
    $monto_pendientes = $pendientes_data['monto_total'] ?? 0;
    ?>

    <div class="saldo-card">
        <div class="saldo-icon" style="background:#f57c00;">⏳</div>
        <h3 style="color: #c2410c;">Pedidos Pendientes</h3>
        <div class="amount" style="color: #ea580c;">
            <?php echo $cantidad_pendientes; ?>
        </div>
        <p style="margin-top: 8px; font-size: 0.78em; color: #9a3412; font-weight:600;">
            S/. <?php echo number_format($monto_pendientes, 2); ?>
        </p>
    </div>
</div>

        <div class="main-content">
            <?php if (!empty($mensaje)): ?>
                <div class="mensaje <?php echo $tipo_mensaje; ?>"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            
            <!-- ============ PEDIDOS PENDIENTES (SOLO ADMIN/GERENCIA) ============ -->
            <?php if ($pedidos_pendientes && $pedidos_pendientes->num_rows > 0): ?>
            <div class="pedidos-pendientes">
                <h3>🔔 Pedidos Pendientes de Aprobación (<?php echo $pedidos_pendientes->num_rows; ?>)</h3>
                
                <?php while($pedido = $pedidos_pendientes->fetch_assoc()): ?>
                <div class="pedido-item">
                    <div class="pedido-header">
                        <div class="pedido-info">
                            <h4><?php echo htmlspecialchars($pedido['solicitante']); ?> - <?php echo htmlspecialchars($pedido['proyecto']); ?></h4>
                            <span class="badge badge-pendiente">⏳ Pendiente</span>
                        </div>
                        <div class="pedido-monto">
                            S/. <?php echo number_format($pedido['monto_solicitado'], 2); ?>
                        </div>
                    </div>
                    
                    <div class="pedido-details">
                        <p><strong>📅 Fecha:</strong> <?php echo date('d/m/Y', strtotime($pedido['fecha_solicitud'])); ?></p>
                        <p><strong>📋 Detalle:</strong> <?php echo htmlspecialchars($pedido['detalle']); ?></p>
                        <?php if($pedido['archivo']): ?>
                        <p>
                            <a href="uploads/pedidos/<?php echo htmlspecialchars($pedido['archivo']); ?>" target="_blank" class="archivo-link">
                                📎 Ver Archivo
                            </a>
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="pedido-actions">
                        <button class="btn btn-small btn-success" onclick="aprobarPedido(<?php echo $pedido['id']; ?>)">
                            ✅ Aprobar
                        </button>
                        <button class="btn btn-small btn-danger" onclick="rechazarPedido(<?php echo $pedido['id']; ?>)">
                            ❌ Rechazar
                        </button>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
            
            <div class="forms-container" style="justify-content:center;">
                <button type="button" class="btn btn-success" style="width:auto;" onclick="abrirModal('modalPresupuesto')">
                    💵 Agregar Presupuesto
                </button>
                <button type="button" class="btn" style="width:auto;" onclick="abrirModal('modalGasto')">
                    📝 Registrar Gasto
                </button>
            </div>

            <!-- Modal: Agregar Presupuesto -->
            <div id="modalPresupuesto" class="modal">
                <div class="modal-content" style="max-width:420px;">
                    <div class="modal-header">
                        <span class="close" onclick="cerrarModal('modalPresupuesto')">&times;</span>
                        <h2>💵 Agregar Presupuesto</h2>
                    </div>
                    <form method="POST" id="form-presupuesto">
                        <input type="hidden" name="accion" value="agregar_presupuesto">
                        <div class="form-group">
                            <label for="monto_presupuesto">Monto a Agregar (S/.)</label>
                            <input type="number" step="0.01" name="monto" id="monto_presupuesto" required>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <span class="btn-text">Agregar Presupuesto</span>
                            <span class="loading">Procesando...</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Modal: Registrar Gasto -->
            <div id="modalGasto" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <span class="close" onclick="cerrarModal('modalGasto')">&times;</span>
                        <h2>📝 Registrar Gasto</h2>
                    </div>
                    <form method="POST" enctype="multipart/form-data" id="form-gasto">
                        <input type="hidden" name="accion" value="registrar_gasto">

                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="fecha">Fecha</label>
                                <input type="date" name="fecha" id="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="monto_gasto">Monto (S/.)</label>
                                <input type="number" step="0.01" name="monto" id="monto_gasto" required>
                            </div>
                        </div>

                        <div class="form-row-2">
<div class="form-group">
    <label for="responsable">Responsable</label>
    <select name="responsable" id="responsable" required>
        <option value="">-- Seleccionar Responsable --</option>
        <?php
        // Obtener solo usuarios con rol 'administracion'
        $usuarios_query = $conn_usuarios->query("
            SELECT nombre, rol
            FROM usuarios
            WHERE rol = 'administracion'
            ORDER BY nombre
        ");

        while ($user = $usuarios_query->fetch_assoc()): ?>
            <option value="<?php echo strtolower($user['nombre']); ?>">
                <?php echo ucfirst($user['nombre']); ?>
            </option>
        <?php endwhile; ?>
    </select>
</div>

                       <div class="form-group">
    <label for="proyecto_select">
        <i class="fas fa-building text-primary me-2"></i>Proyecto *
    </label>
    <select name="proyecto" id="proyecto_select" class="form-select" required>
        <option value="">-- Seleccionar Proyecto --</option>
        <?php foreach ($proyectos_egresos as $nombre_proyecto => $config): ?>
            <option value="<?php echo htmlspecialchars($nombre_proyecto); ?>">
                <?php echo $nombre_proyecto; ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
                        </div>

                        <div class="form-row-2">
<div class="form-group">
    <label for="categoria">
        <i class="fas fa-tags text-primary me-2"></i>Categoría *
    </label>
    <select name="categoria" class="form-select" id="selectCategoria" required>
        <option value="">-- Seleccionar Categoría --</option>
        <?php foreach ($categorias_principales as $principal => $info): ?>
            <optgroup label="<?php echo $principal; ?>">
                <?php foreach ($info['subcategorias'] as $subcategoria): ?>
                    <option value="<?php echo $subcategoria; ?>"
                            data-categoria="<?php echo $principal; ?>"
                            data-color="<?php echo $info['color']; ?>">
                        └── <?php echo $subcategoria; ?>
                    </option>
                <?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
    </select>
</div>

                        <div class="form-group">
                            <label for="detalle">Detalle</label>
                            <textarea name="detalle" id="detalle" rows="3" required></textarea>
                        </div>
                        </div>

                        <div class="form-group">
                            <label for="archivo">Archivo (Opcional)</label>
                            <input type="file" name="archivo" id="archivo" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                        </div>
                        <!-- ========== INFORMACIÓN DEL COMPROBANTE / PASAJES ========== -->
<div class="card mb-4" id="cardComprobante" style="border-left: 4px solid #f5576c; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-top: 20px;">
    <div style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid #e2e8f0;">
        <h6 style="margin: 0; font-size: 1.1em;" id="tituloComprobante">
            <i class="fas fa-file-invoice" style="color: #dc2626; margin-right: 8px;"></i>Información del Comprobante
        </h6>
    </div>

    <!-- CAMPOS NORMALES DE COMPROBANTE -->
    <div id="camposComprobante">
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 16px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-receipt" style="color: #dc2626; margin-right: 4px;"></i>Tipo de Comprobante</label>
                <select name="tipo_comprobante" class="form-select" id="selectTipoComprobante">
                    <option value="">-- Seleccionar --</option>
                    <option value="Factura">📄 Factura</option>
                    <option value="Boleta">🧾 Boleta de Venta</option>
                    <option value="Nota de Venta">📋 Nota de Venta</option>
                    <option value="Recibo">🧾 Recibo por Honorarios</option>
                    <option value="Ticket">🎫 Ticket / Vale</option>
                    <option value="Guía de Remisión">📦 Guía de Remisión</option>
                    <option value="Otro">📝 Otro</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-barcode" style="color: #dc2626; margin-right: 4px;"></i>Serie</label>
                <input type="text" name="serie_comprobante" placeholder="Ej: F001, B002">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-hashtag" style="color: #dc2626; margin-right: 4px;"></i>N° Comprobante</label>
                <input type="text" name="numero_comprobante" placeholder="Ej: 0001234">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 16px; margin-bottom: 16px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-id-card" style="color: #dc2626; margin-right: 4px;"></i>RUC del Proveedor</label>
                <input type="text" name="ruc_proveedor" placeholder="20XXXXXXXXX" maxlength="11">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-building" style="color: #dc2626; margin-right: 4px;"></i>Razón Social / Nombre</label>
                <input type="text" name="razon_social" placeholder="Nombre o razón social">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-shopping-cart" style="color: #dc2626; margin-right: 4px;"></i>Tipo de Compra</label>
                <select name="tipo_compra">
                    <option value="">-- Seleccionar --</option>
                    <option value="Bienes">📦 Compra de Bienes</option>
                    <option value="Servicios">🔧 Contratación de Servicios</option>
                    <option value="Alquiler">🏠 Alquiler</option>
                    <option value="Mantenimiento">⚙️ Mantenimiento</option>
                    <option value="Combustible">⛽ Combustible</option>
                    <option value="Otro">📝 Otro</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label><i class="fas fa-info-circle" style="color: #dc2626; margin-right: 4px;"></i>Detalles</label>
                <input type="text" name="detalles_proveedor" placeholder="Dirección, contacto...">
            </div>
        </div>
    </div>

    <!-- CAMPOS DE PASAJES -->
    <div id="camposPasajes" style="display: none;">
        <div style="background: #dbeafe; padding: 12px; border-radius: 8px; margin-bottom: 16px;">
            <i class="fas fa-plane-departure" style="margin-right: 8px;"></i>
            <strong>Registro de Pasajes:</strong> Complete los detalles del viaje
        </div>

        <div class="form-group">
            <label><i class="fas fa-clipboard-list" style="color: #3b82f6; margin-right: 4px;"></i>Motivo del Viaje *</label>
            <input type="text" name="motivo_viaje" id="inputMotivoViaje" placeholder="Reunión, supervisión...">
        </div>

        <div class="form-group">
            <label><i class="fas fa-map-marker-alt" style="color: #3b82f6; margin-right: 4px;"></i>Destino *</label>
            <input type="text" name="destino_viaje" id="inputDestinoViaje" placeholder="Lima, Arequipa...">
        </div>
    </div>
</div>

                        <button type="submit" class="btn">
                            <span class="btn-text">Registrar Gasto</span>
                            <span class="loading">Procesando...</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Resumen por meses -->
            <div class="resumen-section">
                <h2>📊 Resumen de Movimientos por Mes</h2>
                
                <?php if ($movimientos_por_mes->num_rows > 0): ?>
                    <?php while ($mes = $movimientos_por_mes->fetch_assoc()): ?>
                        <div class="mes-card">
                            <div class="mes-header" onclick="toggleMes('mes_<?php echo $mes['mes']; ?>')">
                                <div>
                                    <strong><?php echo $mes['mes_nombre']; ?></strong>
                                    <span style="opacity: 0.8; font-size: 0.9em;">
                                        (<?php echo $mes['cantidad']; ?> movimiento<?php echo $mes['cantidad'] != 1 ? 's' : ''; ?>)
                                    </span>
                                </div>
                                <div class="monto">S/. <?php echo number_format($mes['total_mes'], 2); ?></div>
                            </div>
                            
                            <div class="mes-content" id="mes_<?php echo $mes['mes']; ?>">
                                <table class="movimientos-table" id="table_<?php echo $mes['mes']; ?>">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Monto</th>
                                            <th>Responsable</th>
                                            <th>Proyecto</th>
                                            <th>Detalle</th>
                                            <th>Archivo</th>
                                        </tr>
                                    </thead>
                                   <tbody>
    <?php
    $movimientos_mes = $conn->query("
        SELECT 
            m.id,
            m.fecha, 
            m.monto, 
            m.responsable, 
            m.proyecto, 
            m.detalle, 
            m.archivo,
            m.fecha_creacion
        FROM movimientos m
        WHERE DATE_FORMAT(m.fecha, '%Y-%m') = '{$mes['mes']}'
        ORDER BY m.fecha DESC, m.fecha_creacion DESC
    ");
    
    while ($movimiento = $movimientos_mes->fetch_assoc()):
    ?>
        <tr class="movimiento-row">
            <td>
                <?php echo date('d/m/Y', strtotime($movimiento['fecha'])); ?>
            </td>
            <td class="monto-cell">
                -S/. <?php echo number_format($movimiento['monto'], 2); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($movimiento['responsable']); ?>
            </td>
            <td>
                <?php echo htmlspecialchars($movimiento['proyecto']); ?>
            </td>
            <td class="detalle-completo">
                <?php echo htmlspecialchars($movimiento['detalle']); ?>
            </td>
            <td>
                <?php if ($movimiento['archivo']): ?>
                    <a href="uploads/<?php echo htmlspecialchars($movimiento['archivo']); ?>" 
                       class="archivo-link" target="_blank">
                        📎 Ver Archivo
                    </a>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" class="upload-form" style="display: inline;">
                        <input type="hidden" name="accion" value="subir_archivo">
                        <input type="hidden" name="movimiento_id" value="<?php echo $movimiento['id']; ?>">
                        <div class="file-upload-container">
                            <input type="file" name="archivo_nuevo" class="file-input" 
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required>
                            <button type="submit" class="btn btn-small btn-upload">
                                📎 Subir
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endwhile; ?>
</tbody>
                                </table>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <h3>No hay movimientos registrados</h3>
                        <p>Comienza registrando tu primer gasto usando el formulario de arriba.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- ============ HISTORIAL DE PRESUPUESTOS AGREGADOS ============ -->
            <div class="resumen-section" style="margin-top: 56px;">
                <h2>💵 Historial de Presupuesto Agregado</h2>
                
                <?php
                // Obtener historial de presupuestos POSITIVOS (solo incrementos)
                $query_historial_presupuesto = "
                    SELECT 
                        id,
                        monto,
                        DATE_FORMAT(fecha_creacion, '%d/%m/%Y') as fecha_formateada,
                        DATE_FORMAT(fecha_creacion, '%H:%i') as hora,
                        DATE_FORMAT(fecha_creacion, '%Y-%m') as mes_año,
                        fecha_creacion
                    FROM presupuesto 
                    WHERE monto > 0
                    AND DATE_FORMAT(fecha_creacion, '%Y-%m') = '" . $conn->real_escape_string($filtro_mes) . "'
                    ORDER BY fecha_creacion DESC
                ";
                $historial_presupuestos = $conn->query($query_historial_presupuesto);
                
                if ($historial_presupuestos && $historial_presupuestos->num_rows > 0):
                    
                    // Calcular total agregado en el mes
                    $total_agregado = 0;
                    $historial_array = [];
                    while ($row = $historial_presupuestos->fetch_assoc()) {
                        $total_agregado += $row['monto'];
                        $historial_array[] = $row;
                    }
                ?>
                
                <div style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border: 2px solid #10b981; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="color: #065f46; font-size: 1.3em; margin-bottom: 8px;">
                                📊 Total Agregado en <?php 
                                    $meses_es = ['01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre'];
                                    $mes_num = date('m', strtotime($filtro_mes . '-01'));
                                    $año = date('Y', strtotime($filtro_mes . '-01'));
                                    echo $meses_es[$mes_num] . ' ' . $año;
                                ?>
                            </h3>
                            <p style="color: #047857; font-size: 0.95em;"><?php echo count($historial_array); ?> incremento(s) registrado(s)</p>
                        </div>
                        <div style="font-size: 2.5em; font-weight: 800; color: #10b981;">
                            S/. <?php echo number_format($total_agregado, 2); ?>
                        </div>
                    </div>
                </div>

                <div style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);">
                    <table class="movimientos-table">
                        <thead>
                            <tr>
                                <th style="width: 15%;">📅 Fecha</th>
                                <th style="width: 15%;">🕐 Hora</th>
                                <th style="width: 25%;">💰 Monto Agregado</th>
                                <th style="width: 45%;">📝 Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial_array as $registro): ?>
                            <tr class="movimiento-row" style="border-left-color: #10b981;">
                                <td style="font-weight: 600; color: #6B2F6B;">
                                    <?php echo $registro['fecha_formateada']; ?>
                                </td>
                                <td style="color: #64748b;">
                                    <?php echo $registro['hora']; ?>
                                </td>
                                <td>
                                    <span style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); color: #065f46; padding: 8px 16px; border-radius: 8px; font-weight: 700; font-size: 1.1em; display: inline-block;">
                                        +S/. <?php echo number_format($registro['monto'], 2); ?>
                                    </span>
                                </td>
                                <td style="color: #475569;">
                                    Incremento de presupuesto registrado el 
                                    <?php echo $registro['fecha_formateada']; ?> a las <?php echo $registro['hora']; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php else: ?>
                    <div style="text-align: center; padding: 60px 20px; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 16px; border: 2px dashed #cbd5e1;">
                        <div style="font-size: 4em; margin-bottom: 16px; opacity: 0.5;">💰</div>
                        <h3 style="color: #64748b; font-size: 1.5em; margin-bottom: 8px;">
                            No hay incrementos de presupuesto en este mes
                        </h3>
                        <p style="color: #94a3b8;">
                            Los presupuestos agregados aparecerán aquí cuando uses el formulario de arriba.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal para aprobar -->
    <div id="modalAprobar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close" onclick="cerrarModal('modalAprobar')">&times;</span>
                <h2>✅ Aprobar Pedido</h2>
            </div>
            <form method="POST" id="form-aprobar" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="aprobar_pedido">
                <input type="hidden" name="pedido_id" id="aprobar_pedido_id">
                
              <div class="form-group">
    <label for="comentario_aprobacion">Comentario (Opcional)</label>
    <textarea name="comentario_aprobacion" id="comentario_aprobacion" rows="3" placeholder="Agregar comentarios..."></textarea>
</div>

<div class="form-group">
    <label for="archivos_aprobacion">📎 Adjuntar Archivos (Opcional - Múltiples)</label>
    <input type="file" name="archivos_aprobacion[]" id="archivos_aprobacion" 
           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" 
           multiple>
    <small style="display: block; margin-top: 8px; color: #64748b;">
        Puedes seleccionar múltiples archivos (Ctrl/Cmd + Click)
    </small>
</div>
                
                <button type="submit" class="btn btn-success">Aprobar y Asignar Monto</button>
            </form>
        </div>
    </div>
    
    <!-- Modal para rechazar -->
    <div id="modalRechazar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <span class="close" onclick="cerrarModal('modalRechazar')">&times;</span>
                <h2>❌ Rechazar Pedido</h2>
            </div>
            <form method="POST" id="form-rechazar">
                <input type="hidden" name="accion" value="rechazar_pedido">
                <input type="hidden" name="pedido_id" id="rechazar_pedido_id">
                
                <div class="form-group">
                    <label for="comentario_rechazo">Motivo del Rechazo *</label>
                    <textarea name="comentario_rechazo" id="comentario_rechazo" rows="3" required placeholder="Explica el motivo del rechazo..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-danger">Rechazar Pedido</button>
            </form>
        </div>
    </div>
    
    <script>
        function toggleMes(mesId) {
            const content = document.getElementById(mesId);
            content.classList.toggle('active');
        }
        
        function aprobarPedido(pedidoId) {
            document.getElementById('aprobar_pedido_id').value = pedidoId;
            document.getElementById('modalAprobar').style.display = 'flex';
        }

        function rechazarPedido(pedidoId) {
            document.getElementById('rechazar_pedido_id').value = pedidoId;
            document.getElementById('modalRechazar').style.display = 'flex';
        }

        function cerrarModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function abrirModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

// ========== DETECTAR SI ES PASAJES Y MOSTRAR CAMPOS ==========
// ========== DETECTAR SI ES PASAJES Y MOSTRAR CAMPOS ==========
document.addEventListener('DOMContentLoaded', function() {
    const categoriaSelect = document.getElementById('selectCategoria');
    
    if (categoriaSelect) {  // ✅ FIX: Usar la variable correcta
        categoriaSelect.addEventListener('change', function() {
            const categoria = this.value.toLowerCase();
            const cardComprobante = document.getElementById('cardComprobante');
            const tituloComprobante = document.getElementById('tituloComprobante');
            const camposComprobante = document.getElementById('camposComprobante');
            const camposPasajes = document.getElementById('camposPasajes');
            
            // Detectar si contiene "pasajes"
            const esPasajes = categoria.includes('pasajes') || categoria.includes('pasaje');
            
            if (esPasajes) {
                // Mostrar campos de pasajes
                cardComprobante.style.borderLeftColor = '#4ECDC4';
                tituloComprobante.innerHTML = '<i class="fas fa-plane-departure" style="color: #3b82f6; margin-right: 8px;"></i>Registro de Pasajes';
                camposComprobante.style.display = 'none';
                camposPasajes.style.display = 'block';
                
                document.getElementById('inputMotivoViaje').required = true;
                document.getElementById('inputDestinoViaje').required = true;
            } else {
                // Mostrar campos normales
                cardComprobante.style.borderLeftColor = '#f5576c';
                tituloComprobante.innerHTML = '<i class="fas fa-file-invoice" style="color: #dc2626; margin-right: 8px;"></i>Información del Comprobante';
                camposComprobante.style.display = 'block';
                camposPasajes.style.display = 'none';
                
                document.getElementById('inputMotivoViaje').required = false;
                document.getElementById('inputDestinoViaje').required = false;
            }
        });
    }
});
    </script>
</body>
</html>

<?php
if (isset($conn_usuarios)) {
    $conn_usuarios->close();
}
$conn->close();
?>