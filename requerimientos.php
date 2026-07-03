<?php
require_once 'verificar_permisos.php';
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Thu, 01 Jan 1970 00:00:00 GMT");

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// Activar reporte de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

$servername = "localhost";
$username = "u188616411_info";
$password = "jU3uw&*K6t";
$dbname = "u188616411_info";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$ROLES_CONFIG = [
    'gerencia' => ['nivel' => 'inicial', 'tipo_caja' => 'personal'],
    'dueño' => ['nivel' => 'final', 'tipo_caja' => 'personal'],
    'administracion' => ['nivel' => 'operativo', 'tipo_caja_fijo' => 'chica'],
    'marketing' => ['nivel' => 'operativo', 'tipo_caja' => 'personal'],
    'asesor' => ['nivel' => 'operativo', 'tipo_caja' => 'personal']
];

function obtenerRolUsuario($usuario) {
    global $conn;
    $sql = "SELECT rol FROM usuarios WHERE LOWER(TRIM(usuario)) = LOWER(TRIM(?))";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null;
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stmt->close();
        return strtolower(trim($row['rol']));
    }
    $stmt->close();
    return null;
}

function esAdminPorRol($usuario) {
    global $ROLES_CONFIG;
    $rol = obtenerRolUsuario($usuario);
    if (!$rol || !isset($ROLES_CONFIG[$rol])) return false;
    return in_array($ROLES_CONFIG[$rol]['nivel'], ['inicial', 'final']);
}

function obtenerAdminsFinalesPorRol() {
    global $conn, $ROLES_CONFIG;
    $admins = [];
    foreach ($ROLES_CONFIG as $rol => $config) {
        if ($config['nivel'] === 'final') {
            $sql = "SELECT usuario, nombre FROM usuarios WHERE LOWER(TRIM(rol)) = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $rol);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $admins[] = ['usuario' => $row['usuario'], 'nombre' => $row['nombre']];
            }
            $stmt->close();
        }
    }
    return $admins;
}
// DEFINICIÓN DE PROYECTOS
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

// CONFIGURACIÓN DE CAJA CHICA - debe estar DESPUÉS de $proyectos y ANTES de las funciones
$caja_chica_config = [
    'servidor' => 'localhost',
    'usuario' => 'u188616411_cajachicaa',
    'password' => 'Piero2007-',
    'bd' => 'u188616411_cajachicaa'
];
// CATEGORÍAS DE EGRESOS
$categorias_egresos = [
    'Operativos',
    'Administrativos',
    'Comision',
    'Marketing Digital',
    'Marketing Fisico',
    'Movilidad',
    'Tour Inmobiliario',
    'Costo de Terreno',
    'Ferias Inmobiliarias',
    'Planilla',
    'Gasto Fijo',
    'Merchandising',
    'Otros',
    'Alimentacion',
    'Pasajes Marketing',
    'Viaticos',
    'Pasajes Administrativo',
    'Pasajes Ventas',
    'Pasajes Proyectos',
    'Oficina'
];

// Función para ajustar hora del servidor
function horaLima($timestamp) {
    if (empty($timestamp) || $timestamp == '0000-00-00 00:00:00') {
        return "Sin fecha";
    }
    
    try {
        $fecha_utc = new DateTime($timestamp, new DateTimeZone('UTC'));
        $fecha_lima = $fecha_utc->setTimezone(new DateTimeZone('America/Lima'));
        return $fecha_lima->format('d/m/Y H:i');
    } catch (Exception $e) {
        $timestamp_unix = strtotime($timestamp);
        $timestamp_lima = $timestamp_unix - 25200;
        return date('d/m/Y H:i', $timestamp_lima);
    }
}

// FUNCIÓN MEJORADA PARA REGISTRAR EGRESO AUTOMÁTICAMENTE
function registrarEgresoAutomatico($proyecto_key, $requerimiento_data, $proyectos) {
    try {
        error_log("Intentando registrar egreso automático para proyecto: " . $proyecto_key);
        
        // LÓGICA ESPECIAL PARA CATEGORÍA OFICINA - se registra siempre en base de datos de oficina
        if ($requerimiento_data['categoria_egreso'] === 'Oficina') {
            $proyecto_key = 'oficina'; // FORZAR el uso de la conexión de oficina
            error_log("Categoría Oficina detectada - redirigiendo a base de datos de oficina");
        }
        
        if (!isset($proyectos[$proyecto_key])) {
            error_log("Proyecto no encontrado: " . $proyecto_key);
            return ['success' => false, 'error' => 'Proyecto no encontrado'];
        }
        
        $proyecto = $proyectos[$proyecto_key];
        error_log("Conectando a proyecto: " . $proyecto['nombre']);
        
        // Crear conexión al proyecto específico
        $conn_proyecto = new mysqli(
            $proyecto['servidor'], 
            $proyecto['usuario'], 
            $proyecto['password'], 
            $proyecto['bd']
        );
        
        if ($conn_proyecto->connect_error) {
            $error = "Error de conexión al proyecto {$proyecto_key}: " . $conn_proyecto->connect_error;
            error_log($error);
            return ['success' => false, 'error' => $error];
        }
        
        error_log("Conexión exitosa al proyecto " . $proyecto['nombre']);
        
        // Verificar si existe la tabla egresos
        $sql_check_table = "SHOW TABLES LIKE 'egresos'";
        $result_check = $conn_proyecto->query($sql_check_table);
        
        if ($result_check->num_rows == 0) {
            error_log("Tabla egresos no existe, creándola...");
            // Crear tabla egresos si no existe
            $sql_create_table = "CREATE TABLE egresos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                fecha DATE NOT NULL,
                categoria VARCHAR(100) NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                descripcion TEXT,
                requerimiento_id INT NULL,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                registrado_por VARCHAR(50) NULL
            )";
            
            if (!$conn_proyecto->query($sql_create_table)) {
                $error = "Error al crear tabla egresos: " . $conn_proyecto->error;
                error_log($error);
                $conn_proyecto->close();
                return ['success' => false, 'error' => $error];
            }
            error_log("Tabla egresos creada exitosamente");
        }
        
        // Preparar datos del egreso
        $fecha = date('Y-m-d');
        $categoria = $conn_proyecto->real_escape_string($requerimiento_data['categoria_egreso']);
        $monto = floatval($requerimiento_data['monto']);
        $descripcion_base = "REQUERIMIENTO APROBADO: " . $requerimiento_data['titulo'];
        if (strlen($requerimiento_data['descripcion']) > 0) {
            $descripcion_base .= "\nDescripción: " . substr($requerimiento_data['descripcion'], 0, 500);
        }
        $descripcion_base .= "\nAprobado por: " . $requerimiento_data['aprobado_por'];
        
        // NOTA ESPECIAL PARA CATEGORÍA OFICINA
        if ($requerimiento_data['categoria_egreso'] === 'Oficina') {
            $descripcion_base .= "\nREGISTRADO EN OFICINA CENTRAL";
        }
        
        $descripcion = $conn_proyecto->real_escape_string($descripcion_base);
        $requerimiento_id = intval($requerimiento_data['id']);
        $registrado_por = $conn_proyecto->real_escape_string($requerimiento_data['aprobado_por']);
        
        error_log("Preparando inserción del egreso - Monto: $monto, Categoría: $categoria");
        
        // Usar prepared statement para mayor seguridad
        $sql_insert = "INSERT INTO egresos (fecha, categoria, monto, descripcion, requerimiento_id, registrado_por) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn_proyecto->prepare($sql_insert);
        
        if (!$stmt) {
            $error = "Error al preparar consulta: " . $conn_proyecto->error;
            error_log($error);
            $conn_proyecto->close();
            return ['success' => false, 'error' => $error];
        }
        
        $stmt->bind_param("ssdsis", $fecha, $categoria, $monto, $descripcion, $requerimiento_id, $registrado_por);
        
        if ($stmt->execute()) {
            $egreso_id = $conn_proyecto->insert_id;
            error_log("Egreso registrado exitosamente en {$proyecto_key}: ID {$egreso_id}");
            $stmt->close();
            $conn_proyecto->close();
            return ['success' => true, 'egreso_id' => $egreso_id];
        } else {
            $error = "Error al insertar egreso: " . $stmt->error;
            error_log($error);
            $stmt->close();
            $conn_proyecto->close();
            return ['success' => false, 'error' => $error];
        }
        
    } catch (Exception $e) {
        $error = "Excepción en registrarEgresoAutomatico: " . $e->getMessage();
        error_log($error);
        return ['success' => false, 'error' => $error];
    }
}
// FUNCIÓN PARA AGREGAR PRESUPUESTO EN CAJA DE ASESORES - SOLO POR ROLES
function registrarEnCajaAsesor($responsable, $requerimiento_data, $caja_config) {
    try {
        error_log("=== INICIO registrarEnCajaAsesor ===");
        error_log("Usuario recibido: " . $responsable);
        error_log("Monto a SUMAR: " . $requerimiento_data['monto']);
        
        // ========== VALIDAR ASESOR SOLO POR ROL (SIN HARDCODED) ==========
        $responsable_limpio = strtolower(trim($responsable));
        
        // Obtener rol del usuario
        $rol_responsable = obtenerRolUsuario($responsable_limpio);
        
        error_log("🔍 Validación de '$responsable_limpio':");
        error_log("   - Rol detectado: '" . ($rol_responsable ?? 'NULL') . "'");
        
        // Roles válidos para caja personal
$roles_validos = ['asesor', 'marketing', 'gerencia', 'dueño', 'administracion'];        
        if (!$rol_responsable) {
            error_log("❌ ERROR: Usuario '$responsable' NO tiene rol asignado en la BD");
            return [
                'success' => false, 
                'error' => "Usuario '$responsable' no tiene rol asignado. Por favor contacte al administrador."
            ];
        }
        
        if (!in_array($rol_responsable, $roles_validos)) {
            error_log("❌ ERROR: Rol '$rol_responsable' NO es válido para caja personal");
            error_log("   - Roles válidos: " . implode(', ', $roles_validos));
            return [
                'success' => false, 
                'error' => "Usuario '$responsable' con rol '$rol_responsable' no tiene permisos para caja personal."
            ];
        }
        
        error_log("✅ Usuario '$responsable_limpio' validado con rol: $rol_responsable");
        // ========== FIN VALIDACIÓN ASESOR ==========
        
        // Conectar a BD de caja
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            error_log("❌ ERROR conexión BD: " . $conn_caja->connect_error);
            return ['success' => false, 'error' => "Error de conexión a base de datos"];
        }
        
        $conn_caja->set_charset("utf8mb4");
        
        // Preparar datos
        $fecha = date('Y-m-d');
        $monto = floatval($requerimiento_data['monto']);
        $proyecto = $requerimiento_data['proyecto_nombre'] ?? 'Proyecto no especificado';
        $requerimiento_id = isset($requerimiento_data['id']) ? intval($requerimiento_data['id']) : null;
        
        $detalle = "REQUERIMIENTO APROBADO: " . $conn_caja->real_escape_string($requerimiento_data['titulo']);
        $detalle .= " | Proyecto: " . $conn_caja->real_escape_string($proyecto);
        
        error_log("💾 Insertando en caja_personal:");
        error_log("   - Responsable: $responsable_limpio");
        error_log("   - Monto: S/ $monto");
        error_log("   - Fecha: $fecha");
        
        // INSERTAR EN TABLA caja_personal
        $sql_insert = "INSERT INTO caja_personal (fecha, responsable, monto, proyecto, detalle, requerimiento_id) 
                       VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn_caja->prepare($sql_insert);
        
        if (!$stmt) {
            error_log("❌ Error al preparar consulta: " . $conn_caja->error);
            $conn_caja->close();
            return ['success' => false, 'error' => "Error al preparar consulta SQL"];
        }
        
        $stmt->bind_param("ssdssi", $fecha, $responsable_limpio, $monto, $proyecto, $detalle, $requerimiento_id);
        
        if ($stmt->execute()) {
            $movimiento_id = $conn_caja->insert_id;
            
            // Calcular nuevo saldo SOLO de tabla caja_personal
            $stmt_saldo = $conn_caja->prepare("
                SELECT SUM(monto) as presupuesto_total 
                FROM caja_personal 
                WHERE LOWER(responsable) = LOWER(?)
            ");
            $stmt_saldo->bind_param("s", $responsable_limpio);
            $stmt_saldo->execute();
            $result_saldo = $stmt_saldo->get_result();
            $nuevo_presupuesto = floatval($result_saldo->fetch_assoc()['presupuesto_total'] ?? 0);
            $stmt_saldo->close();
            
            error_log("✅✅✅ REGISTRO EXITOSO:");
            error_log("   - ID movimiento: $movimiento_id");
            error_log("   - Nuevo presupuesto: S/ " . number_format($nuevo_presupuesto, 2, '.', ','));
            error_log("   - Usuario: $responsable_limpio (Rol: $rol_responsable)");
            
            $stmt->close();
            $conn_caja->close();
            
            return [
                'success' => true, 
                'movimiento_id' => $movimiento_id,
                'nuevo_presupuesto' => $nuevo_presupuesto,
                'responsable' => $responsable_limpio,
                'rol' => $rol_responsable
            ];
        } else {
            $error = $stmt->error;
            error_log("❌ Error al insertar: " . $error);
            $stmt->close();
            $conn_caja->close();
            return ['success' => false, 'error' => "Error al registrar en caja personal: $error"];
        }
        
    } catch (Exception $e) {
        error_log("❌ Excepción en registrarEnCajaAsesor: " . $e->getMessage());
        error_log("   Stack trace: " . $e->getTraceAsString());
        return ['success' => false, 'error' => "Error interno: " . $e->getMessage()];
    }
}
// ========== FUNCIONES PARA CAJA GENERAL ==========

function descontarDeCajaGeneral($monto, $requerimiento_data, $caja_config, $usuario_aprobador) {
    try {
        error_log("Descontando S/ $monto de Caja General");
        
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            return ['success' => false, 'error' => "Error conexión: " . $conn_caja->connect_error];
        }
        
        $conn_caja->set_charset("utf8mb4");
        
        $sql_saldo = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
        $result_saldo = $conn_caja->query($sql_saldo);
        
        $saldo_anterior = 0.00;
        if ($result_saldo && $result_saldo->num_rows > 0) {
            $row_saldo = $result_saldo->fetch_assoc();
            $saldo_anterior = floatval($row_saldo['saldo_nuevo']);
        }
        
        if ($saldo_anterior < $monto) {
            $conn_caja->close();
            return ['success' => false, 'error' => "Saldo insuficiente en Caja General. Disponible: S/ " . number_format($saldo_anterior, 2, '.', ',')];
        }
        
        $saldo_nuevo = $saldo_anterior - $monto;
        
        $concepto = "REQUERIMIENTO APROBADO: " . $requerimiento_data['titulo'];
        $concepto .= " | Responsable: " . $requerimiento_data['responsable_nombre'];
        $concepto .= " | Proyecto: " . $requerimiento_data['proyecto_nombre'];
        $concepto_escaped = $conn_caja->real_escape_string($concepto);
        
        $requerimiento_id = intval($requerimiento_data['id']);
        $tipo = 'Egreso';
        
        $sql_insert = "INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario) 
                       VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn_caja->prepare($sql_insert);
        if (!$stmt) {
            $conn_caja->close();
            return ['success' => false, 'error' => "Error preparar: " . $conn_caja->error];
        }
        
        $stmt->bind_param("sdsidds", $tipo, $monto, $concepto_escaped, $requerimiento_id, $saldo_anterior, $saldo_nuevo, $usuario_aprobador);
        
        if ($stmt->execute()) {
            $movimiento_id = $conn_caja->insert_id;
            $stmt->close();
            $conn_caja->close();
            
            error_log("Egreso registrado en Caja General ID: $movimiento_id");
            
            return [
                'success' => true, 
                'movimiento_id' => $movimiento_id,
                'saldo_anterior' => $saldo_anterior,
                'saldo_nuevo' => $saldo_nuevo
            ];
        } else {
            $error = $stmt->error;
            $stmt->close();
            $conn_caja->close();
            return ['success' => false, 'error' => $error];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function obtenerSaldoCajaGeneral($caja_config) {
    try {
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            return 0.00;
        }
        
        $sql = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
        $result = $conn_caja->query($sql);
        
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $conn_caja->close();
            return floatval($row['saldo_nuevo']);
        }
        
        $conn_caja->close();
        return 0.00;
        
    } catch (Exception $e) {
        error_log("Error obtener saldo: " . $e->getMessage());
        return 0.00;
    }
}
function obtenerSaldosCajasAsesores($caja_config) {
    try {
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            error_log("Error conexión cajas asesores: " . $conn_caja->connect_error);
            return [];
        }
        
        $conn_caja->set_charset("utf8mb4");
        
        // Obtener saldos de caja personal de cada asesor
        $sql = "SELECT 
                    responsable,
                    SUM(monto) as saldo_total,
                    COUNT(*) as total_movimientos,
                    MAX(fecha) as ultima_actualizacion
                FROM caja_personal 
                WHERE responsable IS NOT NULL
                GROUP BY responsable
                ORDER BY saldo_total DESC";
        
        $result = $conn_caja->query($sql);
        $asesores_cajas = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $asesores_cajas[] = [
                    'responsable' => $row['responsable'],
                    'saldo_total' => floatval($row['saldo_total']),
                    'total_movimientos' => intval($row['total_movimientos']),
                    'ultima_actualizacion' => $row['ultima_actualizacion']
                ];
            }
        }
        
        $conn_caja->close();
        return $asesores_cajas;
        
    } catch (Exception $e) {
        error_log("Error obtener saldos cajas asesores: " . $e->getMessage());
        return [];
    }
}
// ========== FIN FUNCIONES CAJA GENERAL ==========
// Crear/verificar tabla requerimientos con manejo de errores
try {
    // Primero verificar si la tabla existe
    $sql_check_reqs = "SHOW TABLES LIKE 'requerimientos'";
    $result_check_reqs = $conn->query($sql_check_reqs);
    
    if ($result_check_reqs->num_rows == 0) {
        // Crear tabla requerimientos
        $sql_create_reqs = "CREATE TABLE requerimientos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            responsable_usuario VARCHAR(50) NOT NULL,
            responsable_nombre VARCHAR(100) NOT NULL,
            proyecto VARCHAR(50) NOT NULL DEFAULT 'pedregal',
            titulo VARCHAR(255) NOT NULL,
            descripcion TEXT NOT NULL,
            monto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            categoria_egreso VARCHAR(100) NOT NULL DEFAULT 'Otros',
            prioridad ENUM('Baja', 'Media', 'Alta', 'Urgente') DEFAULT 'Media',
            estado ENUM('Pendiente', 'En_Revision', 'Aprobado', 'Rechazado', 'Observado') DEFAULT 'Pendiente',
            fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            aprobado_por VARCHAR(50) NULL,
            comentarios_admin TEXT NULL,
            fecha_aprobacion TIMESTAMP NULL,
            egreso_registrado BOOLEAN DEFAULT FALSE
            enviado_a VARCHAR(50) NULL DEFAULT 'gerencia',
            nivel_aprobacion ENUM('pendiente_max', 'en_revision_final', 'aprobado_max', 'aprobado_final', 'rechazado', 'observado') DEFAULT 'pendiente_max',
            tipo_caja ENUM('personal', 'chica') NULL,
            aprobado_por_max VARCHAR(50) NULL,
            fecha_aprobacion_max TIMESTAMP NULL,
            enviado_a_final VARCHAR(50) NULL,
            fecha_envio_final TIMESTAMP NULL,
        )";
        
        if (!$conn->query($sql_create_reqs)) {
            throw new Exception("Error al crear tabla requerimientos: " . $conn->error);
        }
    } else {
        // Agregar columnas si no existen (usando ALTER TABLE más seguro)
        $columns_to_add = [
            ['proyecto', 'VARCHAR(50) NOT NULL DEFAULT "pedregal"'],
            ['categoria_egreso', 'VARCHAR(100) NOT NULL DEFAULT "Otros"'],
            ['egreso_registrado', 'BOOLEAN DEFAULT FALSE'],
            ['respuesta_observacion', 'TEXT NULL'],
['fecha_respuesta_observacion', 'TIMESTAMP NULL']
        ];
        
        foreach ($columns_to_add as $column) {
            $sql_check_column = "SHOW COLUMNS FROM requerimientos LIKE '{$column[0]}'";
            $result_check_column = $conn->query($sql_check_column);
            
            if ($result_check_column->num_rows == 0) {
                $sql_add_column = "ALTER TABLE requerimientos ADD COLUMN {$column[0]} {$column[1]}";
                if (!$conn->query($sql_add_column)) {
                    error_log("Advertencia: No se pudo agregar columna {$column[0]}: " . $conn->error);
                }
            }
        }
    }
    
    // Crear tabla de archivos si no existe
    $sql_check_files = "SHOW TABLES LIKE 'requerimientos_archivos'";
    $result_check_files = $conn->query($sql_check_files);
    
    if ($result_check_files->num_rows == 0) {
        $sql_create_files = "CREATE TABLE requerimientos_archivos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            requerimiento_id INT NOT NULL,
            nombre_archivo VARCHAR(255) NOT NULL,
            ruta_archivo VARCHAR(500) NOT NULL,
            tipo_archivo VARCHAR(100) NOT NULL,
            tamano_archivo INT NOT NULL,
            fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            tipo_adjunto VARCHAR(50) DEFAULT 'usuario',
            usuario_subida VARCHAR(50) NULL,
            INDEX idx_requerimiento_id (requerimiento_id)
        )";
        
        if (!$conn->query($sql_create_files)) {
            error_log("Error al crear tabla requerimientos_archivos: " . $conn->error);
        }
    } else {
        // Agregar columnas adicionales para archivos de administrador si no existen
        $file_columns_to_add = [
            ['tipo_adjunto', 'VARCHAR(50) DEFAULT "usuario"'],
            ['usuario_subida', 'VARCHAR(50) NULL']
        ];
        
        foreach ($file_columns_to_add as $column) {
            $sql_check_column = "SHOW COLUMNS FROM requerimientos_archivos LIKE '{$column[0]}'";
            $result_check_column = $conn->query($sql_check_column);
            
            if ($result_check_column->num_rows == 0) {
                $sql_add_column = "ALTER TABLE requerimientos_archivos ADD COLUMN {$column[0]} {$column[1]}";
                if (!$conn->query($sql_add_column)) {
                    error_log("Advertencia: No se pudo agregar columna {$column[0]} a requerimientos_archivos: " . $conn->error);
                }
            }
        }
    }
    // Crear tabla sustentos si no existe
$sql_check_sustentos = "SHOW TABLES LIKE 'requerimientos_sustentos'";
$result_check_sustentos = $conn->query($sql_check_sustentos);

if ($result_check_sustentos->num_rows == 0) {
    $sql_create_sustentos = "CREATE TABLE requerimientos_sustentos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        requerimiento_id INT NOT NULL,
        usuario VARCHAR(50) NOT NULL,
        descripcion TEXT NOT NULL,
        fecha_sustentacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_req_id (requerimiento_id)
    )";
    $conn->query($sql_create_sustentos);
}

$sql_check_sustentos_arch = "SHOW TABLES LIKE 'requerimientos_sustentos_archivos'";
$result_check_sustentos_arch = $conn->query($sql_check_sustentos_arch);

if ($result_check_sustentos_arch->num_rows == 0) {
    $sql_create_sustentos_arch = "CREATE TABLE requerimientos_sustentos_archivos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sustento_id INT NOT NULL,
        requerimiento_id INT NOT NULL,
        nombre_archivo VARCHAR(255) NOT NULL,
        ruta_archivo VARCHAR(500) NOT NULL,
        tipo_archivo VARCHAR(100) NOT NULL,
        tamano_archivo INT NOT NULL,
        fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sustento_id (sustento_id),
        INDEX idx_req_id (requerimiento_id)
    )";
    $conn->query($sql_create_sustentos_arch);
}
} catch (Exception $e) {
    error_log("Error en creación/verificación de tablas: " . $e->getMessage());
}

// Variables
$mensaje = "";
$error = "";

// Verificar mensajes temporales de sesión (PRG pattern)
if (isset($_SESSION['mensaje_temporal'])) {
    $mensaje = $_SESSION['mensaje_temporal'];
    unset($_SESSION['mensaje_temporal']);
}

if (isset($_SESSION['error_temporal'])) {
    $error = $_SESSION['error_temporal'];
    unset($_SESSION['error_temporal']);
}

$usuario_actual = $_SESSION['usuario'];
$nombre_responsable = $_SESSION['responsable_nombre'] ?? $usuario_actual;

// ========== DETECCIÓN DE ADMIN: HARDCODED + ROLES (SISTEMA HÍBRIDO) ==========
$usuario_actual = $_SESSION['usuario'];
$nombre_responsable = $_SESSION['responsable_nombre'] ?? $usuario_actual;
$usuario_lower = strtolower($usuario_actual);

// Verificar por ROL
$rol_usuario = obtenerRolUsuario($usuario_actual);
$es_max_por_rol = false;
$es_final_por_rol = false;

if ($rol_usuario && isset($ROLES_CONFIG[$rol_usuario])) {
    $es_max_por_rol = ($ROLES_CONFIG[$rol_usuario]['nivel'] === 'inicial');
    $es_final_por_rol = ($ROLES_CONFIG[$rol_usuario]['nivel'] === 'final');
}

$es_admin_inicial = $es_max_por_rol;   // gerencia
$es_admin_final   = $es_final_por_rol; // dueño
$es_admin = $es_admin_inicial || $es_admin_final;

// Mantener variables compatibles con código existente
$es_max = $es_admin_inicial;
$es_yonson_leon = $es_admin_final;

// Log detallado para debugging
error_log("=== DETECCIÓN DE PERMISOS ===");
error_log("Usuario: {$usuario_actual}");
error_log("Rol: '" . ($rol_usuario ?? 'NULL') . "' → Gerencia=" . ($es_max_por_rol ? 'SI' : 'NO') . " | Final=" . ($es_final_por_rol ? 'SI' : 'NO'));
error_log("RESULTADO FINAL: Admin Inicial=" . ($es_admin_inicial ? 'SI' : 'NO') . " | Admin Final=" . ($es_admin_final ? 'SI' : 'NO'));
error_log("============================");
// ========== DEFINIR USUARIOS BASE (HARDCODED + ROLES DINÁMICOS) ==========
// Lista hardcoded (mantener compatibilidad)
$usuarios_base_hardcoded = ['jorge', 'rafael', 'albert', 'andre', 'eleam', 'densy', 'edwin', 'asesor1', 'asesor2', 'asesor3', 'asesor4', 'asesor5', 'asesor6', 'asesor7', 'marketing', 'marketing2', 'alicia', 'yonson', 'leon'];

// NUEVO: Obtener usuarios con roles operativos desde BD
$usuarios_base_dinamicos = [];
$sql_usuarios_base = "SELECT LOWER(TRIM(usuario)) as usuario FROM usuarios WHERE LOWER(TRIM(rol)) IN ('asesor', 'marketing', 'administracion')";
$result_usuarios = $conn->query($sql_usuarios_base);
if ($result_usuarios && $result_usuarios->num_rows > 0) {
    while ($row = $result_usuarios->fetch_assoc()) {
        $usuarios_base_dinamicos[] = $row['usuario'];
    }
}

// COMBINAR hardcoded + dinámicos
$usuarios_base = array_unique(array_merge($usuarios_base_hardcoded, $usuarios_base_dinamicos));

// Verificar si el usuario actual es base
$es_usuario_base = in_array($usuario_lower, $usuarios_base);

error_log("👥 Total usuarios base: " . count($usuarios_base) . " (Hardcoded: " . count($usuarios_base_hardcoded) . " + Dinámicos: " . count($usuarios_base_dinamicos) . ")");
error_log("🔍 Usuario '$usuario_actual' es base: " . ($es_usuario_base ? 'SI' : 'NO'));
// ========== FIN DEFINICIÓN USUARIOS BASE ==========


function getTipoCaja($usuario) {
    global $ROLES_CONFIG;
    $usuario_lower = strtolower(trim($usuario));
    
    // HARDCODED (mantener compatibilidad)
    if ($usuario_lower === 'alicia') {
        return 'chica';
    }
    
    $caja_personal_hardcoded = ['jorge', 'rafael', 'albert', 'andre', 'eleam', 'densy', 'edwin',
                  'asesor1', 'asesor2', 'asesor3', 'asesor4', 'asesor5', 'asesor6', 'asesor7',
                  'marketing', 'marketing2', 'alicia', 'yonson', 'leon'];
    
    if (in_array($usuario_lower, $caja_personal_hardcoded)) {
        return 'personal';
    }
    
    // NUEVO: Por rol
    $rol = obtenerRolUsuario($usuario);
    if ($rol && isset($ROLES_CONFIG[$rol])) {
        if (isset($ROLES_CONFIG[$rol]['tipo_caja_fijo'])) {
            return $ROLES_CONFIG[$rol]['tipo_caja_fijo'];
        }
        if (isset($ROLES_CONFIG[$rol]['tipo_caja'])) {
            return $ROLES_CONFIG[$rol]['tipo_caja'];
        }
    }
    
    return 'personal'; // default
}

// ========== PROCESAR SUSTENTACIÓN PRIMERO (debe ir ANTES del try-catch principal) ==========
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['registrar_sustentacion'])) {
    error_log("=== SUSTENTACIÓN RECIBIDA ===");
    error_log("req_id_sustento: " . ($_POST['req_id_sustento'] ?? 'NO EXISTE'));
    error_log("descripcion: " . ($_POST['descripcion_sustento'] ?? 'NO EXISTE'));
    error_log("FILES count: " . (isset($_FILES['archivos_sustento']) ? count($_FILES['archivos_sustento']['name']) : 'NO FILES'));
    error_log("POST_MAX_SIZE: " . ini_get('post_max_size'));
    error_log("UPLOAD_MAX: " . ini_get('upload_max_filesize'));
    
    $req_id = intval($_POST['req_id_sustento']);
    $descripcion = $conn->real_escape_string(trim($_POST['descripcion_sustento']));

    if (empty($descripcion)) {
        $_SESSION['error_temporal'] = "La descripción es obligatoria.";
        header("Location: " . $_SERVER['PHP_SELF'] . "?filtro=aprobado");
        exit();
    }

    $sql_sustento = "INSERT INTO requerimientos_sustentos (requerimiento_id, usuario, descripcion) VALUES (?, ?, ?)";
    $stmt_sustento = $conn->prepare($sql_sustento);
    $stmt_sustento->bind_param("iss", $req_id, $usuario_actual, $descripcion);

    if ($stmt_sustento->execute()) {
        $sustento_id = $conn->insert_id;
        $stmt_sustento->close();

        $upload_dir = "uploads/sustentos_requerimientos/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $archivos_subidos = 0;
        $extensiones_permitidas = ['pdf','doc','docx','jpg','jpeg','png','xls','xlsx','ppt','pptx','txt','zip'];

        if (isset($_FILES['archivos_sustento']) && is_array($_FILES['archivos_sustento']['name'])) {
            for ($i = 0; $i < count($_FILES['archivos_sustento']['name']); $i++) {
                if (empty($_FILES['archivos_sustento']['name'][$i]) || $_FILES['archivos_sustento']['error'][$i] != 0) {
                    error_log("Archivo $i saltado - error: " . $_FILES['archivos_sustento']['error'][$i]);
                    continue;
                }
                $nombre_original = $_FILES['archivos_sustento']['name'][$i];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                if (!in_array($extension, $extensiones_permitidas)) continue;
                if ($_FILES['archivos_sustento']['size'][$i] > 15728640) continue;

                $nombre_limpio = preg_replace('/[^a-zA-Z0-9\._-]/', '_', pathinfo($nombre_original, PATHINFO_FILENAME));
                $nombre_archivo = "sust_" . $req_id . "_" . $sustento_id . "_" . time() . "_" . $i . "_" . $nombre_limpio . "." . $extension;
                $ruta_archivo = $upload_dir . $nombre_archivo;

                error_log("TMP: " . $_FILES['archivos_sustento']['tmp_name'][$i]);
                error_log("Destino: " . $ruta_archivo);
                error_log("Dir escribible: " . (is_writable($upload_dir) ? 'SI' : 'NO'));
                error_log("TMP existe: " . (file_exists($_FILES['archivos_sustento']['tmp_name'][$i]) ? 'SI' : 'NO'));

                if (move_uploaded_file($_FILES['archivos_sustento']['tmp_name'][$i], $ruta_archivo)) {
                    error_log("Archivo movido OK: " . $ruta_archivo);
                    $tipo   = $_FILES['archivos_sustento']['type'][$i];
                    $tamano = (int)$_FILES['archivos_sustento']['size'][$i];

                    $sql_arch = "INSERT INTO requerimientos_sustentos_archivos 
                                 (sustento_id, requerimiento_id, nombre_archivo, ruta_archivo, tipo_archivo, tamano_archivo) 
                                 VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt_arch = $conn->prepare($sql_arch);
                    if ($stmt_arch) {
                        $stmt_arch->bind_param("iisssi", $sustento_id, $req_id, $nombre_original, $ruta_archivo, $tipo, $tamano);
                        if ($stmt_arch->execute()) {
                            $archivos_subidos++;
                            error_log("INSERT OK - sustento_id=$sustento_id, req_id=$req_id");
                        } else {
                            error_log("ERROR execute INSERT: " . $stmt_arch->error);
                        }
                        $stmt_arch->close();
                    } else {
                        error_log("ERROR prepare INSERT: " . $conn->error);
                    }
                } else {
                    error_log("ERROR move_uploaded_file: " . $nombre_original);
                }
            }
        }

        $_SESSION['mensaje_temporal'] = "✅ Sustentación registrada con $archivos_subidos archivo(s).";
    } else {
        $_SESSION['error_temporal'] = "Error al registrar la sustentación: " . $stmt_sustento->error;
        $stmt_sustento->close();
    }

    header("Location: " . $_SERVER['PHP_SELF'] . "?filtro=aprobado");
    exit();
}
// ========== FIN PROCESAR SUSTENTACIÓN ==========

// Procesar formularios
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
   
    
    try {
        // RESPONDER A OBSERVACIÓN
        // RESPONDER A OBSERVACIÓN CON ACTUALIZACIÓN DE MONTO Y ARCHIVOS
if (isset($_POST['responder_observacion'])) {
    $req_id = intval($_POST['req_id']);
    $respuesta = $conn->real_escape_string($_POST['respuesta_observacion']);
    $nuevo_monto = isset($_POST['nuevo_monto']) ? floatval($_POST['nuevo_monto']) : null;
    
    if (empty($respuesta)) {
        $error = "Debes escribir una respuesta a la observación";
    } else {
        // Preparar SQL base
        $sql_update = "UPDATE requerimientos SET 
                      estado = 'Pendiente',
                      nivel_aprobacion = 'pendiente_max',
                      respuesta_observacion = ?,
                      fecha_respuesta_observacion = CURRENT_TIMESTAMP";
        
        // Si hay nuevo monto, agregarlo al UPDATE
        if ($nuevo_monto && $nuevo_monto >= 1) {
            $sql_update .= ", monto = " . $nuevo_monto;
            $sql_update .= ", comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n\n[RESPUESTA DEL USUARIO - MONTO ACTUALIZADO A S/ " . number_format($nuevo_monto, 2, '.', ',') . "] ', ?)";
        } else {
            $sql_update .= ", comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n\n[RESPUESTA DEL USUARIO] ', ?)";
        }
        
        $sql_update .= " WHERE id = ? AND LOWER(TRIM(responsable_usuario)) = LOWER(TRIM(?))";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ssis", $respuesta, $respuesta, $req_id, $usuario_actual);
        
        if ($stmt_update->execute()) {
            // PROCESAR NUEVOS ARCHIVOS SI EXISTEN
            $archivos_nuevos = 0;
            if (isset($_FILES['archivos_correccion']) && is_array($_FILES['archivos_correccion']['name'])) {
                $upload_dir = "uploads/requerimientos/";
                
                for ($i = 0; $i < count($_FILES['archivos_correccion']['name']); $i++) {
                    if (empty($_FILES['archivos_correccion']['name'][$i]) || $_FILES['archivos_correccion']['error'][$i] != 0) {
                        continue;
                    }
                    
                    $nombre_original = $_FILES['archivos_correccion']['name'][$i];
                    $tmp_name = $_FILES['archivos_correccion']['tmp_name'][$i];
                    $tipo_archivo = $_FILES['archivos_correccion']['type'][$i];
                    $tamano_archivo = $_FILES['archivos_correccion']['size'][$i];
                    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                    
                    // Validar tamaño y extensión
                    if ($tamano_archivo > 10485760) continue;
                    if (!in_array($extension, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'])) continue;
                    
                    $nombre_limpio = preg_replace('/[^a-zA-Z0-9\._-]/', '_', pathinfo($nombre_original, PATHINFO_FILENAME));
                    $nombre_archivo = $req_id . "_correccion_" . time() . "_" . $i . "_" . $nombre_limpio . "." . $extension;
                    $ruta_archivo = $upload_dir . $nombre_archivo;
                    
                    if (move_uploaded_file($tmp_name, $ruta_archivo)) {
                        $sql_archivo = "INSERT INTO requerimientos_archivos (requerimiento_id, nombre_archivo, ruta_archivo, tipo_archivo, tamano_archivo, tipo_adjunto, usuario_subida) VALUES (?, ?, ?, ?, ?, 'usuario_correccion', ?)";
                        $stmt_archivo = $conn->prepare($sql_archivo);
                        $stmt_archivo->bind_param("isssss", $req_id, $nombre_original, $ruta_archivo, $tipo_archivo, $tamano_archivo, $usuario_actual);
                        
                        if ($stmt_archivo->execute()) {
                            $archivos_nuevos++;
                        }
                        $stmt_archivo->close();
                    }
                }
            }
            
            $mensaje = "✅ Respuesta enviada. Tu requerimiento ha sido reenviado a revisión.";
            if ($nuevo_monto && $nuevo_monto >= 1) {
                $mensaje .= " | Monto actualizado a S/ " . number_format($nuevo_monto, 2, '.', ',');
            }
            if ($archivos_nuevos > 0) {
                $mensaje .= " | " . $archivos_nuevos . " archivo(s) adicional(es) subido(s)";
            }
            
            $_SESSION['mensaje_temporal'] = $mensaje;
            header("Location: " . $_SERVER['PHP_SELF'] . "?filtro=pendiente");
            exit();
        } else {
            $error = "Error al enviar respuesta: " . $stmt_update->error;
        }
        $stmt_update->close();
    }
}
        // Crear nuevo requerimiento
        if (isset($_POST['crear_requerimiento'])) {
            $titulo = $conn->real_escape_string($_POST['titulo']);
            $descripcion = $conn->real_escape_string($_POST['descripcion']);
            $monto = floatval($_POST['monto']);
            $prioridad = $_POST['prioridad'];
            $proyecto = $_POST['proyecto'];
            $categoria_egreso = $_POST['categoria_egreso'];
            
            // VALIDACIÓN MEJORADA DE ARCHIVOS
            $archivos_validos = false;
            if (isset($_FILES['archivos']) && is_array($_FILES['archivos']['name'])) {
                foreach ($_FILES['archivos']['name'] as $index => $nombre) {
                    if (!empty($nombre) && $_FILES['archivos']['error'][$index] == 0) {
                        $archivos_validos = true;
                        break;
                    }
                }
            }
            
            if (!$archivos_validos) {
                $error = "Es obligatorio adjuntar al menos un archivo al requerimiento.";
            } else {
                // REEMPLAZAR el INSERT de requerimientos con:
$tipos_caja_validos = ['personal', 'chica'];
$tipo_caja_seleccionado = $_POST['tipo_caja'] ?? '';
$categoria_egreso = $_POST['categoria_egreso'] ?? '';

if (!in_array($tipo_caja_seleccionado, $tipos_caja_validos)) {
    $error = "Debe seleccionar un destino válido para el presupuesto (Caja Personal o Caja Chica)";
} else {
    // ========== INSERTAR REQUERIMIENTO ==========
    if ($es_admin_inicial) {
        // Gerencia va directo a revisión final
        $sql = "INSERT INTO requerimientos (responsable_usuario, responsable_nombre, proyecto, titulo, descripcion, monto, categoria_egreso, prioridad, enviado_a, nivel_aprobacion, enviado_a_final, fecha_envio_final, tipo_caja)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'gerencia', 'en_revision_final', 'yonson', CURRENT_TIMESTAMP, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error al preparar consulta: " . $conn->error);
        }
        
        // 9 parámetros: 8 strings + 1 decimal
        $stmt->bind_param("sssssdsss", 
            $usuario_actual, 
            $nombre_responsable, 
            $proyecto, 
            $titulo, 
            $descripcion, 
            $monto, 
            $categoria_egreso, 
            $prioridad, 
            $tipo_caja_seleccionado  // ⭐⭐⭐ AQUÍ ESTÁ LA CORRECCIÓN
        );
        
    } else {
        // Usuarios normales van a Gerencia
        $sql = "INSERT INTO requerimientos (responsable_usuario, responsable_nombre, proyecto, titulo, descripcion, monto, categoria_egreso, prioridad, enviado_a, nivel_aprobacion, tipo_caja)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'gerencia', 'pendiente_max', ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error al preparar consulta: " . $conn->error);
        }
        
        // 9 parámetros: 8 strings + 1 decimal
        $stmt->bind_param("sssssdsss", 
            $usuario_actual, 
            $nombre_responsable, 
            $proyecto, 
            $titulo, 
            $descripcion, 
            $monto, 
            $categoria_egreso, 
            $prioridad, 
            $tipo_caja_seleccionado  // ⭐⭐⭐ AQUÍ ESTÁ LA CORRECCIÓN
        );
    }
    
    // Ejecutar
    if ($stmt->execute()) {
                    $requerimiento_id = $conn->insert_id;
                    error_log("Requerimiento creado con ID: " . $requerimiento_id);
                    
                    // Procesar archivos adjuntos - VERSIÓN MEJORADA
                    $upload_dir = "uploads/requerimientos/";
                    if (!file_exists($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            throw new Exception("No se pudo crear directorio: " . $upload_dir);
                        }
                        error_log("Directorio creado: " . $upload_dir);
                    }
                    
                    $archivos_subidos = 0;
                    $errores_archivos = [];
                    
                    // ITERAR SOBRE CADA ARCHIVO CON VALIDACIONES
                    for ($i = 0; $i < count($_FILES['archivos']['name']); $i++) {
                        // Verificar si el archivo es válido
                        if (empty($_FILES['archivos']['name'][$i]) || $_FILES['archivos']['error'][$i] != 0) {
                            error_log("Archivo $i saltado - Error: " . $_FILES['archivos']['error'][$i]);
                            continue;
                        }
                        
                        $nombre_original = $_FILES['archivos']['name'][$i];
                        $tmp_name = $_FILES['archivos']['tmp_name'][$i];
                        $tipo_archivo = $_FILES['archivos']['type'][$i];
                        $tamano_archivo = $_FILES['archivos']['size'][$i];
                        
                        // Validar tamaño (max 10MB)
                        if ($tamano_archivo > 10485760) {
                            $errores_archivos[] = "Archivo '$nombre_original' muy grande";
                            continue;
                        }
                        
                        // Validar extensión
                        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                        $extensiones_permitidas = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'];
                        
                        if (!in_array($extension, $extensiones_permitidas)) {
                            $errores_archivos[] = "Extensión '$extension' no permitida";
                            continue;
                        }
                        
                        // Generar nombre seguro
                        $nombre_limpio = preg_replace('/[^a-zA-Z0-9\._-]/', '_', pathinfo($nombre_original, PATHINFO_FILENAME));
                        $nombre_archivo = $requerimiento_id . "_" . time() . "_" . $i . "_" . $nombre_limpio . "." . $extension;
                        $ruta_archivo = $upload_dir . $nombre_archivo;
                        
                        error_log("Intentando mover: " . $tmp_name . " -> " . $ruta_archivo);
                        
                        if (move_uploaded_file($tmp_name, $ruta_archivo)) {
                            error_log("Archivo movido exitosamente: " . $ruta_archivo);
                            
                            // Registrar en base de datos
                          $sql_archivo = "INSERT INTO requerimientos_archivos (requerimiento_id, nombre_archivo, ruta_archivo, tipo_archivo, tamano_archivo, usuario_subida) VALUES (?, ?, ?, ?, ?, ?)";
$stmt_archivo = $conn->prepare($sql_archivo);

if ($stmt_archivo) {
    $stmt_archivo->bind_param("issssi", $requerimiento_id, $nombre_original, $ruta_archivo, $tipo_archivo, $tamano_archivo, $usuario_actual);
                                
                                if ($stmt_archivo->execute()) {
                                    $archivos_subidos++;
                                    error_log("Archivo registrado en BD: " . $nombre_original);
                                } else {
                                    error_log("Error BD: " . $stmt_archivo->error);
                                    $errores_archivos[] = "Error BD para '$nombre_original'";
                                }
                                $stmt_archivo->close();
                            } else {
                                error_log("Error preparar BD: " . $conn->error);
                                $errores_archivos[] = "Error preparar BD";
                            }
                        } else {
                            error_log("Error mover archivo: " . $tmp_name . " -> " . $ruta_archivo);
                            $errores_archivos[] = "Error subir '$nombre_original'";
                        }
                    }
                    
                    // Verificar resultado
                    if ($archivos_subidos > 0) {
                        $mensaje = "Requerimiento creado exitosamente con $archivos_subidos archivo(s) adjunto(s)";
                        if (!empty($errores_archivos)) {
                            $mensaje .= ". Algunos archivos con problemas: " . implode(", ", $errores_archivos);
                        }
                        $_SESSION['mensaje_temporal'] = $mensaje;
                        header("Location: " . $_SERVER['PHP_SELF']);
                        exit();
                    } else {
                        // Eliminar requerimiento si no se subió ningún archivo
                        $sql_delete = "DELETE FROM requerimientos WHERE id = ?";
                        $stmt_delete = $conn->prepare($sql_delete);
                        $stmt_delete->bind_param("i", $requerimiento_id);
                        $stmt_delete->execute();
                        $stmt_delete->close();
                        
                        $error = "No se subió ningún archivo. Errores: " . implode(", ", $errores_archivos);
                    }
                    $stmt->close();
                } else {
                    throw new Exception("Error al crear el requerimiento: " . $stmt->error);
                }
            }
                
            }
        }
        
// Aprobar/Rechazar/Observar requerimiento - SISTEMA JERÁRQUICO
if ($es_admin && isset($_POST['cambiar_estado'])) {
    $req_id = intval($_POST['req_id']);
    $accion = $_POST['accion']; // 'aprobar', 'rechazar', 'observar', 'enviar_final'
    $comentarios = $conn->real_escape_string($_POST['comentarios_admin']);
    
    // Obtener datos del requerimiento
    $sql_req = "SELECT * FROM requerimientos WHERE id = ?";
    $stmt_req = $conn->prepare($sql_req);
    $stmt_req->bind_param("i", $req_id);
    $stmt_req->execute();
    $result_req = $stmt_req->get_result();
    $requerimiento = $result_req->fetch_assoc();
    $stmt_req->close();
    
    if (!$requerimiento) {
        throw new Exception("Requerimiento no encontrado");
    }
    
    // ============ ACCIONES DE GERENCIA ============
if ($es_max) {
if ($accion === 'aprobar') {
    // Gerencia aprueba y asigna caja
    $sql_update = "UPDATE requerimientos SET 
                  nivel_aprobacion = 'aprobado_max',
                  estado = 'Aprobado',
                  aprobado_por_max = ?,
                  aprobado_por = ?,
                  fecha_aprobacion_max = CURRENT_TIMESTAMP,
                  fecha_aprobacion = CURRENT_TIMESTAMP,
                  comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[GERENCIA - APROBADO] ', ?)
                  WHERE id = ?";
    
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("sssi", $usuario_actual, $usuario_actual, $comentarios, $req_id);
    
    if ($stmt_update->execute()) {
        // ✅✅✅ CORRECCIÓN CRÍTICA: USAR tipo_caja DE LA BASE DE DATOS
        $tipo_caja = $requerimiento['tipo_caja'] ?? 'personal';
        
        error_log("🔥🔥🔥 APROBACIÓN GERENCIA:");
        error_log("   - Tipo de caja GUARDADO en BD: " . $tipo_caja);
        error_log("   - Usuario: " . $requerimiento['responsable_usuario']);
        error_log("   - Monto: S/ " . $requerimiento['monto']);
        
        $mensaje = "Requerimiento aprobado por Gerencia - Caja: " . strtoupper($tipo_caja);

        // GERENCIA: SOLO CAJA GENERAL Y CAJA PERSONAL/CHICA (NO EGRESOS)
        if (!$requerimiento['egreso_registrado']) {
            error_log("GERENCIA: Registrando en cajas (NO egresos de proyecto)");
            
            // 1. DESCONTAR DE CAJA GENERAL
            $caja_general_data = [
                'id' => $requerimiento['id'],
                'titulo' => $requerimiento['titulo'],
                'responsable_nombre' => $requerimiento['responsable_nombre'],
                'proyecto_nombre' => isset($proyectos[$requerimiento['proyecto']]) ? $proyectos[$requerimiento['proyecto']]['nombre'] : $requerimiento['proyecto']
            ];
            
            $resultado_caja_general = descontarDeCajaGeneral(
                $requerimiento['monto'], 
                $caja_general_data, 
                $caja_chica_config, 
                $usuario_actual
            );
            
            // 2. REGISTRAR EN LA CAJA CORRESPONDIENTE
            $resultado_caja = ['success' => false, 'error' => 'Tipo de caja no procesado'];
            
            if ($tipo_caja === 'personal') {
                // ✅ CAJA PERSONAL
                error_log("✅ Procesando CAJA PERSONAL para: " . $requerimiento['responsable_usuario']);
                
                $caja_data = [
                    'id' => $requerimiento['id'],
                    'titulo' => $requerimiento['titulo'],
                    'monto' => $requerimiento['monto'],
                    'proyecto_nombre' => isset($proyectos[$requerimiento['proyecto']]) ? $proyectos[$requerimiento['proyecto']]['nombre'] : $requerimiento['proyecto']
                ];
                
                $resultado_caja = registrarEnCajaAsesor(
                    $requerimiento['responsable_usuario'],
                    $caja_data, 
                    $caja_chica_config
                );
                
            } elseif ($tipo_caja === 'chica') {
                // ✅ CAJA CHICA (ROCÍO)
                error_log("✅✅✅ Procesando CAJA CHICA");
                
                try {
                    $conn_caja = new mysqli(
                        $caja_chica_config['servidor'],
                        $caja_chica_config['usuario'],
                        $caja_chica_config['password'],
                        $caja_chica_config['bd']
                    );
                    
                    if ($conn_caja->connect_error) {
                        throw new Exception("Error conexión: " . $conn_caja->connect_error);
                    }
                    
                    $conn_caja->set_charset("utf8mb4");
                    
                    $monto = floatval($requerimiento['monto']);
                    
                    // ✅ INSERTAR EN TABLA PRESUPUESTO (CAJA CHICA)
                    $sql_presupuesto = "INSERT INTO presupuesto (monto) VALUES (?)";
                    
                    $stmt_pres = $conn_caja->prepare($sql_presupuesto);
                    if (!$stmt_pres) {
                        throw new Exception("Error preparar: " . $conn_caja->error);
                    }
                    
                    $stmt_pres->bind_param("d", $monto);
                    
                    if ($stmt_pres->execute()) {
                        $presupuesto_id = $conn_caja->insert_id;
                        
                        // Calcular nuevo total
                        $sql_total = "SELECT SUM(monto) as total FROM presupuesto";
                        $result_total = $conn_caja->query($sql_total);
                        $nuevo_total = 0;
                        
                        if ($result_total && $result_total->num_rows > 0) {
                            $row_total = $result_total->fetch_assoc();
                            $nuevo_total = floatval($row_total['total'] ?? 0);
                        }
                        
                        error_log("✅✅✅ CAJA CHICA ACTUALIZADA:");
                        error_log("   - Presupuesto ID: $presupuesto_id");
                        error_log("   - Monto agregado: S/ $monto");
                        error_log("   - Nuevo total: S/ $nuevo_total");
                        
                        $resultado_caja = [
                            'success' => true, 
                            'mensaje' => 'Presupuesto agregado a Caja Chica',
                            'presupuesto_id' => $presupuesto_id,
                            'nuevo_total' => $nuevo_total
                        ];
                        
                    } else {
                        throw new Exception("Error insertar: " . $stmt_pres->error);
                    }
                    
                    $stmt_pres->close();
                    $conn_caja->close();
                    
                } catch (Exception $e) {
                    error_log("❌ ERROR CAJA CHICA: " . $e->getMessage());
                    $resultado_caja = [
                        'success' => false, 
                        'error' => 'Error Caja Chica: ' . $e->getMessage()
                    ];
                }
                
            } else {
                error_log("❌ TIPO DE CAJA NO RECONOCIDO: " . $tipo_caja);
                $resultado_caja = ['success' => false, 'error' => 'Tipo de caja inválido: ' . $tipo_caja];
            }
            
            // ✅ EVALUAR RESULTADOS
            $procesos_exitosos = 0;
            $errores = [];
            
            if ($resultado_caja_general['success']) {
                $procesos_exitosos++;
                $mensaje .= " | Caja General: S/ " . number_format($requerimiento['monto'], 2, '.', ',') . " descontado";
            } else {
                $errores[] = "Caja General: " . $resultado_caja_general['error'];
            }
            
            if ($resultado_caja['success']) {
                $procesos_exitosos++;
                $mensaje .= " | ✅ Asignado a " . strtoupper($tipo_caja);
                
                if (isset($resultado_caja['nuevo_presupuesto'])) {
                    $mensaje .= " | Nuevo presupuesto: S/ " . number_format($resultado_caja['nuevo_presupuesto'], 2, '.', ',');
                }
                if (isset($resultado_caja['nuevo_total'])) {
                    $mensaje .= " | Nuevo total Caja Chica: S/ " . number_format($resultado_caja['nuevo_total'], 2, '.', ',');
                }
            } else {
                $errores[] = "Caja " . strtoupper($tipo_caja) . ": " . ($resultado_caja['error'] ?? 'Error desconocido');
            }
            
            // ✅ MARCAR COMO REGISTRADO SI TODO SALIÓ BIEN
            if ($procesos_exitosos === 2) {
                $sql_mark = "UPDATE requerimientos SET egreso_registrado = TRUE WHERE id = ?";
                $stmt_mark = $conn->prepare($sql_mark);
                $stmt_mark->bind_param("i", $req_id);
                $stmt_mark->execute();
                $stmt_mark->close();
                $mensaje .= " | ✅✅ Proceso completado exitosamente";
            } else {
                $mensaje .= " | ⚠️ ADVERTENCIA: Solo " . $procesos_exitosos . "/2 procesos completados";
                if (!empty($errores)) {
                    $mensaje .= " | Errores: " . implode(" | ", $errores);
                }
            }
        }
    }
    $stmt_update->close();
} elseif ($accion === 'rechazar') {
        $sql_update = "UPDATE requerimientos SET 
                      nivel_aprobacion = 'rechazado',
                      estado = 'Rechazado',
                      aprobado_por_max = ?,
                      aprobado_por = ?,
                      fecha_aprobacion = CURRENT_TIMESTAMP,
                      comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[GERENCIA - RECHAZADO] ', ?)
                      WHERE id = ?";

        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssi", $usuario_actual, $usuario_actual, $comentarios, $req_id);
        $stmt_update->execute();
        $stmt_update->close();
        $mensaje = "Requerimiento RECHAZADO por Gerencia";
} elseif ($accion === 'observar') {
    // VALIDAR QUE HAYA COMENTARIOS
    if (empty(trim($comentarios))) {
        $_SESSION['error_temporal'] = "❌ Debes escribir un comentario explicando la observación";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    $sql_update = "UPDATE requerimientos SET 
                  nivel_aprobacion = 'observado',
                  estado = 'Observado',
                  respuesta_observacion = NULL,
                  fecha_respuesta_observacion = NULL,
                  comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[GERENCIA - OBSERVADO] ', ?)
                  WHERE id = ?";
    
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("si", $comentarios, $req_id);
    $stmt_update->execute();
    $stmt_update->close();
    $mensaje = "Requerimiento OBSERVADO - devuelto al usuario";
   
        
    } elseif ($accion === 'enviar_final') {
        $enviar_a = $_POST['admin_final'];
        
        $sql_update = "UPDATE requerimientos SET 
                      nivel_aprobacion = 'en_revision_final',
                      enviado_a_final = ?,
                      fecha_envio_final = CURRENT_TIMESTAMP,
                      comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[GERENCIA - Enviado a ', UPPER(?), '] ', ?)
                      WHERE id = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssi", $enviar_a, $enviar_a, $comentarios, $req_id);
        $stmt_update->execute();
        $stmt_update->close();
        $mensaje = "Requerimiento enviado a " . strtoupper($enviar_a) . " para revision final";
    }
 elseif ($accion === 'eliminar') {
    // SOLO PERMITIR ELIMINACIÓN A ADMINISTRADORES
    if (!$es_admin_inicial && !$es_admin_final) {
        throw new Exception("No tienes permisos para eliminar requerimientos");
    }
    
    try {
        error_log("🗑️ Iniciando eliminación del requerimiento #$req_id por: $usuario_actual");
        
        // PASO 1: Eliminar archivos físicos del servidor
        $sql_archivos = "SELECT ruta_archivo FROM requerimientos_archivos WHERE requerimiento_id = ?";
        $stmt_archivos = $conn->prepare($sql_archivos);
        $stmt_archivos->bind_param("i", $req_id);
        $stmt_archivos->execute();
        $result_archivos = $stmt_archivos->get_result();
        
        $archivos_eliminados = 0;
        while ($archivo = $result_archivos->fetch_assoc()) {
            if (file_exists($archivo['ruta_archivo'])) {
                if (unlink($archivo['ruta_archivo'])) {
                    $archivos_eliminados++;
                    error_log("✅ Archivo eliminado: " . $archivo['ruta_archivo']);
                }
            }
        }
        $stmt_archivos->close();
        
        // PASO 2: Eliminar registros de archivos de la BD
        $sql_delete_archivos = "DELETE FROM requerimientos_archivos WHERE requerimiento_id = ?";
        $stmt_delete_archivos = $conn->prepare($sql_delete_archivos);
        $stmt_delete_archivos->bind_param("i", $req_id);
        $stmt_delete_archivos->execute();
        $registros_archivos = $stmt_delete_archivos->affected_rows;
        $stmt_delete_archivos->close();
        
        // PASO 3: Eliminar el requerimiento
        $sql_delete_req = "DELETE FROM requerimientos WHERE id = ?";
        $stmt_delete_req = $conn->prepare($sql_delete_req);
        $stmt_delete_req->bind_param("i", $req_id);
        
        if ($stmt_delete_req->execute()) {
            $stmt_delete_req->close();
            $mensaje = "✅ Requerimiento #$req_id ELIMINADO exitosamente por " . strtoupper($usuario_actual);
            $mensaje .= " | Archivos eliminados: $archivos_eliminados | Registros BD: $registros_archivos";
            error_log("🗑️✅ Requerimiento #$req_id eliminado completamente");
        } else {
            throw new Exception("Error al eliminar el requerimiento: " . $stmt_delete_req->error);
        }
        
    } catch (Exception $e) {
        error_log("❌ Error en eliminación de requerimiento #$req_id: " . $e->getMessage());
        $error = "❌ Error al eliminar el requerimiento: " . $e->getMessage();
    }
}
}
// ============ ACCIONES DE YONSON/LEON ============
// ============ ACCIONES DE YONSON/LEON ============
if ($es_admin_final && $requerimiento['nivel_aprobacion'] === 'en_revision_final') {
    if ($accion === 'aprobar') {
        $sql_update = "UPDATE requerimientos SET 
                      nivel_aprobacion = 'aprobado_final',
                      estado = 'Aprobado',
                      aprobado_por = ?,
                      fecha_aprobacion = CURRENT_TIMESTAMP,
                      comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[', UPPER(?), ' - APROBADO FINAL] ', ?)
                      WHERE id = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssi", $usuario_actual, $usuario_actual, $comentarios, $req_id);
        
        if ($stmt_update->execute()) {
            $mensaje = "Requerimiento APROBADO FINALMENTE por " . strtoupper($usuario_actual);
            
            // YONSON: SOLO REGISTRAR COMO INGRESO EN CAJA GENERAL
            if (!$requerimiento['egreso_registrado']) {
                error_log("YONSON: Registrando INGRESO en Caja General");
                
                try {
                    $conn_caja = new mysqli(
                        $caja_chica_config['servidor'],
                        $caja_chica_config['usuario'],
                        $caja_chica_config['password'],
                        $caja_chica_config['bd']
                    );
                    
                    if ($conn_caja->connect_error) {
                        throw new Exception("Error conexión: " . $conn_caja->connect_error);
                    }
                    
                    $conn_caja->set_charset("utf8mb4");
                    
                    // Obtener saldo anterior
                    $sql_saldo = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
                    $result_saldo = $conn_caja->query($sql_saldo);
                    
                    $saldo_anterior = 0.00;
                    if ($result_saldo && $result_saldo->num_rows > 0) {
                        $row_saldo = $result_saldo->fetch_assoc();
                        $saldo_anterior = floatval($row_saldo['saldo_nuevo']);
                    }
                    
                    $saldo_nuevo = $saldo_anterior + $requerimiento['monto'];
                    
                    $concepto = "INGRESO POR REQUERIMIENTO APROBADO: " . $requerimiento['titulo'];
                    $concepto .= " | Responsable: " . $requerimiento['responsable_nombre'];
                    $concepto .= " | Proyecto: " . (isset($proyectos[$requerimiento['proyecto']]) ? $proyectos[$requerimiento['proyecto']]['nombre'] : $requerimiento['proyecto']);
                    $concepto_escaped = $conn_caja->real_escape_string($concepto);
                    
                    $requerimiento_id = intval($requerimiento['id']);
                    $tipo = 'Ingreso';
                    
                    $sql_insert = "INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?)";
                    
                    $stmt_caja = $conn_caja->prepare($sql_insert);
                    if (!$stmt_caja) {
                        throw new Exception("Error preparar: " . $conn_caja->error);
                    }
                    
                    $stmt_caja->bind_param("sdsidds", $tipo, $requerimiento['monto'], $concepto_escaped, $requerimiento_id, $saldo_anterior, $saldo_nuevo, $usuario_actual);
                    
                    if ($stmt_caja->execute()) {
                        $movimiento_id = $conn_caja->insert_id;
                        error_log("Ingreso registrado en Caja General ID: $movimiento_id");
                        
                        $mensaje .= " | Ingreso registrado en Caja General: S/ " . number_format($requerimiento['monto'], 2, '.', ',');
                        $mensaje .= " | Nuevo saldo: S/ " . number_format($saldo_nuevo, 2, '.', ',');
                        
                        // Marcar como registrado
                        $sql_mark = "UPDATE requerimientos SET egreso_registrado = TRUE WHERE id = ?";
                        $stmt_mark = $conn->prepare($sql_mark);
                        $stmt_mark->bind_param("i", $req_id);
                        $stmt_mark->execute();
                        $stmt_mark->close();
                        
                    } else {
                        throw new Exception("Error al insertar: " . $stmt_caja->error);
                    }
                    
                    $stmt_caja->close();
                    $conn_caja->close();
                    
                } catch (Exception $e) {
                    error_log("Error en Caja General: " . $e->getMessage());
                    $mensaje .= " | ERROR al registrar en Caja General: " . $e->getMessage();
                }
            }
        }
        $stmt_update->close();
        
    } elseif ($accion === 'rechazar') {
        $sql_update = "UPDATE requerimientos SET 
                      nivel_aprobacion = 'rechazado',
                      estado = 'Rechazado',
                      aprobado_por = ?,
                      fecha_aprobacion = CURRENT_TIMESTAMP,
                      comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[', UPPER(?), ' - RECHAZADO] ', ?)
                      WHERE id = ?";
        
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sssi", $usuario_actual, $usuario_actual, $comentarios, $req_id);
        $stmt_update->execute();
        $stmt_update->close();
        $mensaje = "Requerimiento RECHAZADO por " . strtoupper($usuario_actual);
        
}  elseif ($accion === 'observar') {
    // VALIDAR QUE HAYA COMENTARIOS
    if (empty(trim($comentarios))) {
        $_SESSION['error_temporal'] = "❌ Debes escribir un comentario explicando la observación";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    $sql_update = "UPDATE requerimientos SET 
                  nivel_aprobacion = 'pendiente_max',
                  estado = 'Observado',
                  respuesta_observacion = NULL,
                  fecha_respuesta_observacion = NULL,
                  comentarios_admin = CONCAT(IFNULL(comentarios_admin, ''), '\n[', UPPER(?), ' - DEVUELTO A GERENCIA] ', ?)
                  WHERE id = ?";
    
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssi", $usuario_actual, $comentarios, $req_id);
    $stmt_update->execute();
    $stmt_update->close();
    $mensaje = "Requerimiento OBSERVADO - devuelto a GERENCIA";
}
    // YONSON/LEON también pueden eliminar
    try {
        error_log("🗑️ Iniciando eliminación del requerimiento #$req_id por: $usuario_actual");
        
        // PASO 1: Eliminar archivos físicos
        $sql_archivos = "SELECT ruta_archivo FROM requerimientos_archivos WHERE requerimiento_id = ?";
        $stmt_archivos = $conn->prepare($sql_archivos);
        $stmt_archivos->bind_param("i", $req_id);
        $stmt_archivos->execute();
        $result_archivos = $stmt_archivos->get_result();
        
        $archivos_eliminados = 0;
        while ($archivo = $result_archivos->fetch_assoc()) {
            if (file_exists($archivo['ruta_archivo'])) {
                if (unlink($archivo['ruta_archivo'])) {
                    $archivos_eliminados++;
                    error_log("✅ Archivo eliminado: " . $archivo['ruta_archivo']);
                }
            }
        }
        $stmt_archivos->close();
        
        // PASO 2: Eliminar registros de archivos
        $sql_delete_archivos = "DELETE FROM requerimientos_archivos WHERE requerimiento_id = ?";
        $stmt_delete_archivos = $conn->prepare($sql_delete_archivos);
        $stmt_delete_archivos->bind_param("i", $req_id);
        $stmt_delete_archivos->execute();
        $registros_archivos = $stmt_delete_archivos->affected_rows;
        $stmt_delete_archivos->close();
        
        // PASO 3: Eliminar requerimiento
        $sql_delete_req = "DELETE FROM requerimientos WHERE id = ?";
        $stmt_delete_req = $conn->prepare($sql_delete_req);
        $stmt_delete_req->bind_param("i", $req_id);
        
        if ($stmt_delete_req->execute()) {
            $stmt_delete_req->close();
            $mensaje = "✅ Requerimiento #$req_id ELIMINADO por " . strtoupper($usuario_actual);
            $mensaje .= " | Archivos: $archivos_eliminados | Registros BD: $registros_archivos";
            error_log("🗑️✅ Requerimiento #$req_id eliminado por admin final");
        } else {
            throw new Exception("Error al eliminar: " . $stmt_delete_req->error);
        }
        
    } catch (Exception $e) {
        error_log("❌ Error eliminación #$req_id: " . $e->getMessage());
        $error = "❌ Error al eliminar: " . $e->getMessage();
    }
}
}
    
    // Procesar archivos del administrador si existen
    if (isset($_FILES['archivos_admin']) && is_array($_FILES['archivos_admin']['name']) && !empty($_FILES['archivos_admin']['name'][0])) {
        $upload_dir = "uploads/requerimientos/";
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $archivos_subidos_admin = 0;
        for ($i = 0; $i < count($_FILES['archivos_admin']['name']); $i++) {
    // Saltar archivos vacíos
    if (empty($_FILES['archivos_admin']['name'][$i])) {
        continue;
    }
    
    if ($_FILES['archivos_admin']['error'][$i] == 0) {
                $nombre_original = $_FILES['archivos_admin']['name'][$i];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                $nombre_limpio = preg_replace('/[^a-zA-Z0-9\._-]/', '_', pathinfo($nombre_original, PATHINFO_FILENAME));
                $nombre_archivo = $req_id . "_admin_" . time() . "_" . $i . "_" . $nombre_limpio . "." . $extension;
                $ruta_archivo = $upload_dir . $nombre_archivo;
                
                if (move_uploaded_file($_FILES['archivos_admin']['tmp_name'][$i], $ruta_archivo)) {
                    $tipo_archivo = $_FILES['archivos_admin']['type'][$i];
                    $tamano_archivo = $_FILES['archivos_admin']['size'][$i];
                    
                    $sql_archivo = "INSERT INTO requerimientos_archivos (requerimiento_id, nombre_archivo, ruta_archivo, tipo_archivo, tamano_archivo, tipo_adjunto, usuario_subida) VALUES (?, ?, ?, ?, ?, 'admin_respuesta', ?)";
                    $stmt_archivo = $conn->prepare($sql_archivo);
                    $stmt_archivo->bind_param("isssis", $req_id, $nombre_original, $ruta_archivo, $tipo_archivo, $tamano_archivo, $usuario_actual);
                    $stmt_archivo->execute();
                    $stmt_archivo->close();
                    $archivos_subidos_admin++;
                }
            }
        }
        
        if ($archivos_subidos_admin > 0) {
            $mensaje .= " | $archivos_subidos_admin archivo(s) adjunto(s)";
        }
    }
    
$_SESSION['mensaje_temporal'] = $mensaje;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
     catch (Exception $e) {
        error_log("Error en procesamiento de formulario: " . $e->getMessage());
        $error = "Error en el procesamiento: " . $e->getMessage();
    }
}


// Obtener estadísticas para dashboard
// ========== FILTROS DE FECHA PARA DASHBOARD ==========
$filtro_mes = isset($_GET['mes']) ? $_GET['mes'] : date('Y-m');
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : '';
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : '';

// Determinar qué filtro usar
$usando_filtro_mes = !empty($filtro_mes) && empty($fecha_inicio) && empty($fecha_fin);
$usando_filtro_personalizado = !empty($fecha_inicio) && !empty($fecha_fin);

// Construir condición WHERE según filtro activo
$where_fecha = "";
if ($usando_filtro_personalizado) {
    $where_fecha = " WHERE DATE(fecha_creacion) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
} elseif ($usando_filtro_mes) {
    $where_fecha = " WHERE DATE_FORMAT(fecha_creacion, '%Y-%m') = '$filtro_mes'";
}

// Obtener estadísticas para dashboard
$estadisticas_generales = null;
if ($es_admin) {
    $cajas_asesores = obtenerSaldosCajasAsesores($caja_chica_config);
    $total_cajas_asesores = array_sum(array_column($cajas_asesores, 'saldo_total'));
    
    try {
        // Estadísticas generales CON FILTRO DE FECHA
        $sql_stats = "SELECT 
            COUNT(*) as total_requerimientos,
            COUNT(CASE WHEN estado = 'Pendiente' THEN 1 END) as pendientes,
            COUNT(CASE WHEN estado = 'Aprobado' THEN 1 END) as aprobados,
            COUNT(CASE WHEN estado = 'Rechazado' THEN 1 END) as rechazados,
            COUNT(CASE WHEN estado = 'Observado' THEN 1 END) as observados,
            SUM(CASE WHEN estado = 'Aprobado' THEN monto ELSE 0 END) as monto_aprobado,
            SUM(monto) as monto_total,
            AVG(monto) as monto_promedio,
            COUNT(CASE WHEN egreso_registrado = TRUE THEN 1 END) as egresos_registrados
            FROM requerimientos" . $where_fecha;
        
        $result_stats = $conn->query($sql_stats);
        if ($result_stats) {
            $estadisticas_generales = $result_stats->fetch_assoc();
        }
        
        // Estadísticas por ASESOR CON FILTRO DE FECHA
        $sql_asesores = "SELECT 
            responsable_nombre as asesor,
            responsable_usuario as usuario,
            COUNT(*) as total_requerimientos,
            COUNT(CASE WHEN estado = 'Pendiente' THEN 1 END) as pendientes,
            SUM(CASE WHEN estado = 'Pendiente' THEN monto ELSE 0 END) as monto_pendiente,
            COUNT(CASE WHEN estado = 'Aprobado' THEN 1 END) as aprobados,
            COUNT(CASE WHEN estado = 'Rechazado' THEN 1 END) as rechazados,
            COUNT(CASE WHEN estado = 'Observado' THEN 1 END) as observados,
            SUM(CASE WHEN estado = 'Aprobado' THEN monto ELSE 0 END) as monto_aprobado,
            SUM(monto) as monto_solicitado,
            COUNT(CASE WHEN egreso_registrado = TRUE THEN 1 END) as registros_procesados,
            MAX(fecha_creacion) as ultimo_requerimiento
            FROM requerimientos" . $where_fecha . "
            GROUP BY responsable_usuario, responsable_nombre
            ORDER BY monto_aprobado DESC";
        
        $result_asesores = $conn->query($sql_asesores);
        
    } catch (Exception $e) {
        error_log("Error al obtener estadísticas: " . $e->getMessage());
    }
}
$filtro_estado = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
// ========== FILTRO DE FECHAS PARA REQUERIMIENTOS ==========
$where_fecha_req = "";
if (isset($_GET['fecha_inicio_req']) && isset($_GET['fecha_fin_req']) && 
    !empty($_GET['fecha_inicio_req']) && !empty($_GET['fecha_fin_req'])) {
    
    $fecha_inicio_req = $conn->real_escape_string($_GET['fecha_inicio_req']);
    $fecha_fin_req = $conn->real_escape_string($_GET['fecha_fin_req']);
    
    $where_fecha_req = " AND DATE(r.fecha_creacion) BETWEEN '$fecha_inicio_req' AND '$fecha_fin_req'";
}

// Obtener requerimientos según rol
// Obtener requerimientos según rol
try {
    if ($es_admin_final) {
        // YONSON/LEON ven: SUS PROPIOS requerimientos + Los enviados a revisión final
        $sql_admin_final = "SELECT r.*, 
                           (SELECT COUNT(*) FROM requerimientos_archivos WHERE requerimiento_id = r.id) as num_archivos
                           FROM requerimientos r 
                           WHERE (LOWER(TRIM(r.responsable_usuario)) = LOWER(TRIM(?))
                                  OR (LOWER(TRIM(r.enviado_a_final)) = LOWER(TRIM(?)) 
                                      AND r.nivel_aprobacion = 'en_revision_final'))";
        
        // Aplicar filtro de estado
        if ($filtro_estado !== 'todos') {
            $estado_filtro = ucfirst(strtolower($filtro_estado));
            $sql_admin_final .= " AND r.estado = ?";
        }
        
        $sql_admin_final .= $where_fecha_req; // ⭐ NUEVA LÍNEA
    $sql_admin_final .= " ORDER BY FIELD(r.nivel_aprobacion, 'en_revision_final', 'pendiente_max'), r.fecha_creacion DESC";
        
        $stmt_reqs = $conn->prepare($sql_admin_final);
        
        // Normalizar nombre de usuario
        $usuario_normalizado = strtolower(trim($usuario_actual));
        
        if ($filtro_estado !== 'todos') {
            $stmt_reqs->bind_param("sss", $usuario_normalizado, $usuario_normalizado, $estado_filtro);
        } else {
            $stmt_reqs->bind_param("ss", $usuario_normalizado, $usuario_normalizado);
        }
        
        $stmt_reqs->execute();
        $result_reqs = $stmt_reqs->get_result();
        
    } elseif ($es_usuario_base && !$es_admin_final && !$es_max) {
        // Usuarios base normales (NO admins) ven solo sus propios requerimientos
        $sql_base = "SELECT r.*, 
                     (SELECT COUNT(*) FROM requerimientos_archivos WHERE requerimiento_id = r.id) as num_archivos
                     FROM requerimientos r 
                     WHERE LOWER(TRIM(r.responsable_usuario)) = LOWER(TRIM(?))";
        
        // Aplicar filtro de estado
        if ($filtro_estado !== 'todos') {
            $sql_base .= " AND r.estado = ?";
        }
        
        $sql_base .= $where_fecha_req; // ⭐ NUEVA LÍNEA
    $sql_base .= " ORDER BY r.fecha_creacion DESC";
        
        $stmt_reqs = $conn->prepare($sql_base);
        
        if ($filtro_estado !== 'todos') {
            $estado_filtro = ucfirst(strtolower($filtro_estado));
            $stmt_reqs->bind_param("ss", $usuario_actual, $estado_filtro);
        } else {
            $stmt_reqs->bind_param("s", $usuario_actual);
        }
        
        $stmt_reqs->execute();
        $result_reqs = $stmt_reqs->get_result();
        
    }elseif ($es_max) {
    // GERENCIA/MAX ven: pendientes, observados, aprobados POR ELLOS y sus propios requerimientos
$sql_max = "SELECT r.*, 
            (SELECT COUNT(*) FROM requerimientos_archivos WHERE requerimiento_id = r.id) as num_archivos
            FROM requerimientos r 
            WHERE (r.nivel_aprobacion IN ('pendiente_max', 'observado', 'en_revision_final')
               OR (LOWER(TRIM(r.aprobado_por_max)) = LOWER(TRIM(?)) AND r.nivel_aprobacion != 'en_revision_final')
               OR LOWER(TRIM(r.responsable_usuario)) = LOWER(TRIM(?)))";
    
    // Aplicar filtro de estado
    if ($filtro_estado !== 'todos') {
        $estado_filtro = ucfirst(strtolower($filtro_estado));
        $sql_max .= " AND r.estado = ?";
    }
    $sql_max .= $where_fecha_req; // ⭐ NUEVA LÍNEA
    $sql_max .= " ORDER BY FIELD(r.nivel_aprobacion, 'pendiente_max', 'observado'), r.fecha_creacion DESC";
    
    $stmt_reqs = $conn->prepare($sql_max);
    
    if ($filtro_estado !== 'todos') {
        $stmt_reqs->bind_param("sss", $usuario_actual, $usuario_actual, $estado_filtro);
    } else {
        $stmt_reqs->bind_param("ss", $usuario_actual, $usuario_actual);
    }
    
    $stmt_reqs->execute();
    $result_reqs = $stmt_reqs->get_result();
    } elseif ($es_admin_final) {
    // YONSON/LEON ven: SUS PROPIOS requerimientos + Los enviados a revisión final
    $sql_final = "SELECT r.*, 
                  (SELECT COUNT(*) FROM requerimientos_archivos WHERE requerimiento_id = r.id) as num_archivos
                  FROM requerimientos r 
                  WHERE (LOWER(TRIM(r.responsable_usuario)) = LOWER(TRIM(?))
                         OR (LOWER(TRIM(r.enviado_a_final)) = LOWER(TRIM(?)) 
                             AND r.nivel_aprobacion = 'en_revision_final'))";
        // Aplicar filtro de estado
        if ($filtro_estado !== 'todos') {
            $estado_filtro = ucfirst(strtolower($filtro_estado));
            $sql_final .= " AND r.estado = ?";
        }
        
        $sql_final .= " ORDER BY r.fecha_creacion DESC";
        
        $stmt_reqs = $conn->prepare($sql_final);
        
        if ($filtro_estado !== 'todos') {
    $stmt_reqs->bind_param("ssss", $usuario_actual, $usuario_actual, $estado_filtro);
} else {
    $stmt_reqs->bind_param("ss", $usuario_actual, $usuario_actual);
}
        
        $stmt_reqs->execute();
        $result_reqs = $stmt_reqs->get_result();
    } else {
        // Fallback: no muestra nada
        $result_reqs = null;
    }
} catch (Exception $e) {
    error_log("Error al obtener requerimientos: " . $e->getMessage());
    $result_reqs = null;
}

// Contar requerimientos por estado para los badges de filtro
$contadores = [
    'todos' => 0,
    'pendiente' => 0,
    'aprobado' => 0,
    'rechazado' => 0,
    'observado' => 0
];

try {
    if ($es_admin_final) {
        // YONSON/LEON cuentan: Sus propios + Los de revisión final
        $sql_count = "SELECT estado, COUNT(*) as total FROM requerimientos 
                      WHERE (LOWER(TRIM(responsable_usuario)) = LOWER(TRIM(?))
                             OR (LOWER(TRIM(enviado_a_final)) = LOWER(TRIM(?)) 
                                 AND nivel_aprobacion = 'en_revision_final'))
                      GROUP BY estado";
        $stmt_count = $conn->prepare($sql_count);
        $usuario_normalizado = strtolower(trim($usuario_actual));
        $stmt_count->bind_param("ss", $usuario_normalizado, $usuario_normalizado);
        
    } elseif ($es_usuario_base && !$es_admin_final && !$es_max) {
        $sql_count = "SELECT estado, COUNT(*) as total FROM requerimientos WHERE LOWER(TRIM(responsable_usuario)) = LOWER(TRIM(?)) GROUP BY estado";
        $stmt_count = $conn->prepare($sql_count);
        $stmt_count->bind_param("s", $usuario_actual);
        
    } elseif ($es_max) {
        $sql_count = "SELECT estado, COUNT(*) as total FROM requerimientos
                      WHERE nivel_aprobacion IN ('pendiente_max', 'observado')
                      OR (aprobado_por_max IS NOT NULL AND nivel_aprobacion != 'en_revision_final')
                      GROUP BY estado";
        $stmt_count = $conn->prepare($sql_count);
    } 
    if (isset($stmt_count)) {
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        
        while ($row = $result_count->fetch_assoc()) {
            $estado_key = strtolower($row['estado']);
            if (isset($contadores[$estado_key])) {
                $contadores[$estado_key] = $row['total'];
                $contadores['todos'] += $row['total'];
            }
        }
        $stmt_count->close();
    }
} catch (Exception $e) {
    error_log("Error al contar requerimientos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requerimientos - Inmobiliaria Beatriz Campos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="bc-design.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 215, 0, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(233, 30, 140, 0.2) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            box-shadow: 
                0 25px 50px rgba(0, 20, 40, 0.2),
                0 0 0 1px rgba(255, 255, 255, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            overflow: hidden;
            border: 1px solid rgba(255, 215, 0, 0.2);
        }
        
        .header {
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 215, 0, 0.1) 0%, transparent 100%);
            pointer-events: none;
        }
        
        .header h1 {
            font-size: 3em;
            margin-bottom: 15px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            background: linear-gradient(45deg, #ffffff, #ffd700);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
        }
        
        .user-info {
            background: rgba(255, 215, 0, 0.15);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 15px;
            margin-top: 25px;
            border: 1px solid rgba(255, 215, 0, 0.3);
            box-shadow: 0 8px 32px rgba(255, 215, 0, 0.1);
        }
        
        .content {
            padding: 40px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.9) 0%, rgba(240, 248, 255, 0.9) 100%);
        }
        
        .tabs {
            display: flex;
            margin-bottom: 40px;
            border-bottom: 3px solid rgba(233, 30, 140, 0.2);
            background: rgba(255, 255, 255, 0.7);
            border-radius: 15px 15px 0 0;
            padding: 10px;
            backdrop-filter: blur(10px);
        }
        
        .tab {
            padding: 18px 35px;
            cursor: pointer;
            border: none;
            background: transparent;
            font-size: 16px;
            font-weight: 700;
            color: #1e40af;
            border-radius: 12px;
            border-bottom: 4px solid transparent;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }

        .tab::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255, 215, 0, 0.1), rgba(233, 30, 140, 0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .tab:hover::before {
            opacity: 1;
        }
        
        .tab.active {
            color: white;
            background: linear-gradient(135deg, #E91E8C, #1e40af);
            border-bottom-color: #ffd700;
            box-shadow: 0 10px 20px rgba(233, 30, 140, 0.3);
            transform: translateY(-2px);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(248, 250, 252, 0.9));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(233, 30, 140, 0.2);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #E91E8C, #1e40af, #ffd700);
        }
        
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px rgba(0, 20, 40, 0.15);
            border-color: rgba(255, 215, 0, 0.4);
        }
        
        .stat-number {
            font-size: 3em;
            font-weight: 900;
            background: linear-gradient(45deg, #E91E8C, #1e40af);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 18px;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-money {
            background: linear-gradient(45deg, #059669, #10b981);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .asesores-table {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0, 20, 40, 0.1);
            border: 1px solid rgba(233, 30, 140, 0.2);
            margin-bottom: 40px;
        }
        
        .table-header {
            background: linear-gradient(135deg, #6B2F6B, #D91E6C, #E91E8C);
            color: white;
            padding: 25px 30px;
            position: relative;
        }

        .table-header::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255, 215, 0, 0.2));
        }
        
        .table-header h3 {
            font-size: 1.8em;
            margin-bottom: 10px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .table-content {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid rgba(233, 30, 140, 0.1);
        }
        
        th {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.1), rgba(30, 64, 175, 0.1));
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #1e40af;
            font-size: 13px;
        }
        
        tr:hover {
            background: rgba(233, 30, 140, 0.05);
        }
        
        .money-cell {
            font-weight: 700;
            color: #059669;
        }
        
        .date-cell {
            color: #64748b;
            font-size: 13px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #E91E8C;
        }
        
        .form-group textarea {
            height: 120px;
            resize: vertical;
        }
        
        .btn {
            background: linear-gradient(135deg, #E91E8C, #1e40af);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.3);
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255, 215, 0, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(233, 30, 140, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #059669, #10b981);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover {
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            box-shadow: 0 10px 30px rgba(239, 68, 68, 0.3);
        }
.btn-delete {
    background: linear-gradient(135deg, #dc2626, #991b1b) !important;
    border: 2px solid #7f1d1d !important;
}

.btn-delete:hover {
    background: linear-gradient(135deg, #991b1b, #7f1d1d) !important;
    box-shadow: 0 20px 40px rgba(220, 38, 38, 0.5) !important;
    transform: translateY(-3px) !important;
}
        .btn-danger:hover {
            box-shadow: 0 20px 40px rgba(239, 68, 68, 0.4);
        }
        
        .req-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 215, 0, 0.2);
            border-radius: 20px;
            margin-bottom: 30px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);
        }
        
        .req-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 50px rgba(0, 20, 40, 0.15);
            border-color: rgba(255, 215, 0, 0.4);
        }
        
        .req-header {
            background: linear-gradient(135deg, #6B2F6B, #D91E6C, #E91E8C);
            color: white;
            padding: 25px 30px;
            position: relative;
        }

        .req-header::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255, 215, 0, 0.2));
        }
        
        .req-body {
            padding: 20px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .status-badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.2), transparent);
        }
        
        .status-pendiente {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: white;
            box-shadow: 0 5px 15px rgba(251, 191, 36, 0.3);
        }
        
        .status-en_revision {
            background: linear-gradient(135deg, #E91E8C, #0284c7);
            color: white;
            box-shadow: 0 5px 15px rgba(233, 30, 140, 0.3);
        }
        
        .status-aprobado {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
        }
        
        .status-rechazado {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);
        }
        
        .status-observado {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
            color: white;
            box-shadow: 0 5px 15px rgba(139, 92, 246, 0.3);
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 600;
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
        
        .file-upload {
            border: 2px dashed #e74c3c;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            background: #fff5f5;
            transition: all 0.3s ease;
        }
        
        .file-upload:hover {
            border-color: #c0392b;
            background: #ffeaea;
        }
        
        .admin-controls {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
        
        .req-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        .info-item {
            background: white;
            padding: 10px;
            border-radius: 6px;
            border-left: 4px solid #E91E8C;
        }
        
        .info-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-weight: 600;
            color: #333;
        }
        

@media (max-width: 768px) {
    /* DESHABILITAR TODAS LAS TRANSICIONES */
    *,
    *::before,
    *::after {
        transition: none !important;
        animation: none !important;
    }
    
    /* ELIMINAR HOVER EFFECTS */
    .btn:hover,
    .tab:hover,
    .stat-card:hover,
    .req-card:hover,
    .filtro-btn:hover,
    tr:hover,
    a:hover,
    button:hover {
        transform: none !important;
        box-shadow: inherit !important;
        background: inherit !important;
        border-color: inherit !important;
    }
    
    /* ELIMINAR PSEUDO-ELEMENTOS ANIMADOS */
    body::before,
    .header::before,
    .header::after,
    .btn::before,
    .status-badge::before,
    .tab::before,
    .req-header::after,
    .table-header::after {
        display: none !important;
    }
    
    .tabs {
        flex-direction: column;
        gap: 5px;
    }
    
    .tab {
        padding: 15px 20px;
        font-size: 14px;
        width: 100%;
        text-align: center;
    }
    
    .req-info {
        grid-template-columns: 1fr;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .table-content {
        font-size: 14px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    th, td {
        padding: 10px 8px;
        white-space: nowrap;
    }
    
    .header h1 {
        font-size: 2em;
    }
    
    .user-info {
        flex-direction: column !important;
        gap: 15px;
        text-align: center;
    }
    
    .btn {
        padding: 12px 25px;
        font-size: 14px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    .form-group input,
    .form-group textarea,
    .form-group select {
        font-size: 16px;
        padding: 15px;
    }
    
    .filtro-btn {
        width: 100%;
        justify-content: center;
        margin-bottom: 10px;
    }
    
    .content {
        padding: 20px;
    }
    
    .header {
        padding: 20px;
    }
    
    .req-body {
        padding: 15px;
    }
    
    .req-card {
        margin-bottom: 20px;
    }
    
    .stat-card {
        margin-bottom: 15px;
    }
}

/* HOVER EFFECTS SOLO EN DESKTOP */
@media (min-width: 769px) {
    .filtro-btn {
        transition: all 0.3s ease;
    }
    
    .filtro-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15) !important;
    }

    .filtro-btn.activo {
        transform: scale(1.05);
    }
    
    .btn {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 40px rgba(233, 30, 140, 0.4);
    }
    
    .tab {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .tab:hover::before {
        opacity: 1;
    }
    
    .stat-card {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 25px 50px rgba(0, 20, 40, 0.15);
        border-color: rgba(255, 215, 0, 0.4);
    }
    
    .req-card {
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .req-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 25px 50px rgba(0, 20, 40, 0.15);
        border-color: rgba(255, 215, 0, 0.4);
    }
    
    tr {
        transition: background 0.2s ease;
    }
    
    tr:hover {
        background: rgba(233, 30, 140, 0.05);
    }
}

.filtro-btn.activo {
    transform: scale(1.05);
}
    </style>
    <style>
    /* ===== REDESIGN OVERRIDE — REQUERIMIENTOS ===== */
    :root {
        --pink: #e91e8c; --pink-d: #c2185b;
        --indigo: #4f46e5; --purple: #7c3aed; --emerald: #059669;
        --slate-900: #0f172a; --slate-700: #334155; --slate-500: #64748b;
        --slate-300: #cbd5e1; --slate-200: #e2e8f0; --slate-100: #f1f5f9;
        --sh: 0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
        --sh-md: 0 4px 12px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
        --r: 12px; --r-sm: 8px;
    }
    body { background: var(--slate-100) !important; padding: 0 !important; }
    body::before { display: none !important; }

    /* CONTENEDOR */
    .container {
        max-width: 100% !important; border-radius: 0 !important;
        box-shadow: none !important; border: none !important;
        background: transparent !important; backdrop-filter: none !important;
    }

    /* HEADER COMPACTO */
    .rq-header-wrap {
        background: linear-gradient(135deg,#e91e8c,#c2185b);
        padding: .75rem 1.5rem;
        box-shadow: 0 4px 20px rgba(233,30,140,.25);
        display: flex; align-items: center; gap: 1rem;
    }
    .rq-logo { height: 52px; width: auto; object-fit: contain; flex-shrink: 0;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,.2)); }
    .rq-title-area { flex: 1; }
    .rq-title-area h1 { font-size: 1.35rem; font-weight: 700; color: #fff;
        margin: 0 0 .1rem; text-shadow: 0 1px 2px rgba(0,0,0,.15); }
    .rq-title-area .rq-sub { font-size: .75rem; color: rgba(255,255,255,.85); margin: 0; }
    .rq-user-area { flex-shrink: 0; display: flex; align-items: center; gap: .6rem; }
    .rq-user-badge {
        background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3);
        border-radius: 20px; padding: .35rem .9rem; font-size: .78rem;
        color: #fff; font-weight: 500; display: inline-flex; align-items: center; gap: .35rem;
    }
    .rq-admin-tag {
        background: linear-gradient(45deg,#ffd700,#f59e0b); color: #333;
        border-radius: 12px; padding: .2rem .6rem; font-size: .68rem; font-weight: 700;
    }
    .rq-back-btn {
        background: rgba(255,255,255,.2); border: 1.5px solid rgba(255,255,255,.4);
        color: #fff; border-radius: 20px; padding: .35rem .9rem; text-decoration: none;
        font-size: .78rem; font-weight: 600; display: inline-flex; align-items: center; gap: .35rem;
        transition: background .2s;
    }
    .rq-back-btn:hover { background: rgba(255,255,255,.32); color: #fff; }

    /* CONTENT AREA */
    .content {
        background: transparent !important; padding: 1.1rem 1.25rem !important;
        max-width: 1400px; margin: 0 auto;
    }

    /* TABS */
    .tabs {
        background: #fff !important; border-radius: var(--r) !important;
        box-shadow: var(--sh-md) !important; padding: .35rem !important;
        border-bottom: none !important; margin-bottom: 1.1rem !important;
        display: flex !important; gap: .3rem;
    }
    .tab {
        border-radius: var(--r-sm) !important; padding: .55rem 1rem !important;
        font-size: .82rem !important; font-weight: 500 !important;
        color: var(--slate-500) !important; text-transform: none !important;
        letter-spacing: 0 !important; flex: 1; background: transparent !important;
        border-bottom: none !important; box-shadow: none !important;
    }
    .tab::before { display: none !important; }
    .tab.active {
        background: linear-gradient(135deg,#e91e8c,#9c27b0) !important;
        color: #fff !important; box-shadow: var(--sh) !important;
        border-bottom: none !important; transform: none !important;
    }
    .tab:hover:not(.active) {
        background: var(--slate-100) !important; color: var(--slate-700) !important;
        transform: none !important; box-shadow: none !important;
    }

    /* STAT CARDS */
    .stat-card {
        background: #fff !important; border-radius: var(--r) !important;
        box-shadow: var(--sh-md) !important; border: 1.5px solid var(--slate-200) !important;
        padding: 1.1rem !important; backdrop-filter: none !important;
    }
    .stat-card::before { display: none !important; }
    .stat-card:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 24px rgba(0,0,0,.12) !important;
        border-color: #f9a8d4 !important;
    }
    .stat-number { font-size: 2rem !important; font-weight: 800 !important; }
    .stat-label { font-size: .78rem !important; letter-spacing: .5px !important; }
    .dashboard-grid { gap: 1rem !important; margin-bottom: 1.1rem !important; }

    /* TABLA ASESORES */
    .asesores-table {
        background: #fff !important; border-radius: var(--r) !important;
        box-shadow: var(--sh-md) !important; border: 1.5px solid var(--slate-200) !important;
        margin-bottom: 1.1rem !important;
    }
    .table-header {
        background: linear-gradient(135deg,#e91e8c,#c2185b) !important;
        padding: .85rem 1.1rem !important;
    }
    .table-header::after { display: none !important; }
    .table-header h3 { font-size: .95rem !important; margin-bottom: 0 !important; }
    th { font-size: .72rem !important; letter-spacing: .5px !important; }
    th, td { padding: .65rem .9rem !important; }

    /* FORMULARIO */
    .form-group input, .form-group textarea, .form-group select {
        border: 1.5px solid var(--slate-300) !important; border-radius: var(--r-sm) !important;
        padding: .7rem .9rem !important; background: #f8fafc !important;
        font-size: .88rem !important;
    }
    .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
        border-color: var(--pink) !important; background: #fff !important;
        box-shadow: 0 0 0 3px rgba(233,30,140,.12) !important; outline: none !important;
    }
    .form-group label { font-size: .83rem !important; font-weight: 600 !important;
        color: var(--slate-700) !important; }

    /* BOTONES */
    .btn {
        border-radius: var(--r-sm) !important; padding: .6rem 1.4rem !important;
        font-size: .83rem !important; letter-spacing: .3px !important;
        text-transform: none !important; box-shadow: var(--sh) !important;
        background: linear-gradient(135deg,#e91e8c,#c2185b) !important;
    }
    .btn::before { display: none !important; }
    .btn:hover { transform: translateY(-1px) !important;
        box-shadow: 0 6px 20px rgba(233,30,140,.35) !important; }
    .btn-success { background: linear-gradient(135deg,#059669,#047857) !important; }
    .btn-success:hover { box-shadow: 0 6px 20px rgba(5,150,105,.35) !important; }
    .btn-danger { background: linear-gradient(135deg,#dc2626,#b91c1c) !important; }
    .btn-danger:hover { box-shadow: 0 6px 20px rgba(220,38,38,.35) !important; }
    .btn-delete { background: linear-gradient(135deg,#dc2626,#991b1b) !important; }

    /* REQ CARDS */
    .req-card {
        background: #fff !important; border-radius: var(--r) !important;
        box-shadow: var(--sh-md) !important; border: 1.5px solid var(--slate-200) !important;
        margin-bottom: .65rem !important; backdrop-filter: none !important;
    }
    .req-card:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 24px rgba(0,0,0,.12) !important;
        border-color: #f9a8d4 !important;
    }
    .req-header {
        background: linear-gradient(135deg,#e91e8c,#c2185b) !important;
        padding: .8rem 1rem !important;
    }
    .req-header::after { display: none !important; }
    .req-body { padding: .9rem !important; }

    /* ALERTS */
    .alert { border-radius: var(--r-sm) !important; font-size: .86rem !important;
        padding: .8rem 1rem !important; }
    .alert-success { background: #dcfce7 !important; color: #166534 !important;
        border-color: #bbf7d0 !important; }
    .alert-error { background: #fee2e2 !important; color: #991b1b !important;
        border-color: #fecaca !important; }

    /* FILE UPLOAD */
    .file-upload {
        border: 2px dashed var(--slate-300) !important; border-radius: var(--r-sm) !important;
        background: var(--slate-100) !important;
    }
    .file-upload:hover { border-color: var(--pink) !important; background: #fdf2f8 !important; }

    /* ADMIN CONTROLS */
    .admin-controls {
        background: #fefce8 !important; border: 1.5px solid #fde047 !important;
        border-radius: var(--r-sm) !important;
    }

    /* INFO ITEMS */
    .info-item {
        border-radius: var(--r-sm) !important; border-left: 3px solid var(--pink) !important;
        background: var(--slate-100) !important;
    }
    .info-label { font-size: .7rem !important; }
    .info-value { font-size: .86rem !important; }

    /* STATUS BADGES */
    .status-badge {
        border-radius: 20px !important; font-size: .7rem !important;
        padding: .28rem .7rem !important; backdrop-filter: none !important;
    }
    .status-badge::before { display: none !important; }

    /* FILTRO BOTONES */
    .filtro-btn { border-radius: var(--r-sm) !important; font-size: .78rem !important; }
    .filtro-btn:hover { transform: none !important; }
    .filtro-btn.activo { transform: none !important; }

    /* FECHA INPUTS EN DASHBOARD */
    #filtro-mes input[type="month"],
    #filtro-personalizado input[type="date"] {
        border: 1.5px solid var(--slate-300) !important;
        border-radius: var(--r-sm) !important; padding: .6rem .8rem !important;
        font-size: .88rem !important; background: #fff !important;
    }

    /* ── BC Design overrides ── */
    body { background: linear-gradient(135deg,#FFF5FB,#FFF0F8,#f8f4ff) !important; }
    .rq-header-wrap {
        background: linear-gradient(135deg,#7B2D8B 0%,#4A1A57 55%,#D91E6C 100%) !important;
        box-shadow: 0 8px 32px rgba(123,45,139,0.30) !important;
    }
    .rq-title { background:linear-gradient(45deg,#fff,#fbbf24) !important; -webkit-background-clip:text !important; -webkit-text-fill-color:transparent !important; background-clip:text !important; }
    .modal-header { background:linear-gradient(135deg,#7B2D8B,#D91E6C) !important; border-bottom:none !important; }
    .modal-content { border-radius:14px !important; overflow:hidden; }
    .kpi-card, .kpi-value-box { background:#fff !important; border:1px solid rgba(123,45,139,0.18) !important; border-radius:14px !important; box-shadow:0 4px 16px rgba(0,0,0,0.08) !important; }

    /* ── BC Design v2 · Dark Purple Theme ── */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
    body {
        background: #160238 !important;
        font-family: 'Inter', 'Segoe UI', sans-serif !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    /* Ocultar header redundante (el topbar de loginguindales ya muestra la info) */
    .rq-header-wrap { display: none !important; }
    /* Container y content: transparentes */
    .container { background: transparent !important; }
    .content { background: transparent !important; padding: 12px 14px !important; max-width: 100% !important; }
    /* Título h2 sobre fondo oscuro */
    h2, #dashboard > h2 { color: #fff !important; font-size: 1.05rem !important; font-weight: 700 !important; margin-bottom: 10px !important; letter-spacing: 0 !important; }
    /* Reforzar sombras en tarjetas blancas para efecto flotante */
    .stat-card, .asesores-table, .req-card, .kpi-card, .kpi-value-box {
        box-shadow: 0 4px 24px rgba(0,0,0,.22) !important;
        border: none !important;
    }
    .tabs { box-shadow: 0 4px 24px rgba(0,0,0,.22) !important; border: none !important; }
    /* Card filtro de fechas (tiene backdrop-filter en inline style) */
    div[style*="backdrop-filter"] {
        background: #fff !important;
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        border: none !important;
        box-shadow: 0 4px 24px rgba(0,0,0,.22) !important;
        border-radius: 14px !important;
    }
    /* Colores de texto en card filtros sobre fondo blanco */
    div[style*="backdrop-filter"] h3 { color: #4A1A57 !important; }
    div[style*="backdrop-filter"] label { color: #4A1A57 !important; }
    /* Espaciado entre secciones */
    .dashboard-grid { margin-bottom: 12px !important; gap: 10px !important; }
    .tabs { margin-bottom: 12px !important; }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER REDISEÑADO -->
        <div class="rq-header-wrap">
            <a href="loginguindales.php" style="display:flex;align-items:center;flex-shrink:0;">
                <img src="beatriz.png" class="rq-logo" alt="Beatriz Campos">
            </a>
            <div class="rq-title-area">
                <h1><i class="fas fa-file-alt" style="font-size:.9em;margin-right:.35rem;"></i>Inmobiliaria Beatriz Campos</h1>
                <p class="rq-sub">Sistema de Requerimientos</p>
            </div>
            <div class="rq-user-area">
                <span class="rq-user-badge">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($nombre_responsable); ?>
                    (<?php echo htmlspecialchars($usuario_actual); ?>)
                    <?php if ($es_admin): ?>
                        <span class="rq-admin-tag"><i class="fas fa-crown"></i> Admin</span>
                    <?php endif; ?>
                </span>
                <a href="loginguindales.php" class="rq-back-btn">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </div>
        </div>
        <!-- FIN HEADER -->
        <div class="header" style="display:none;"></div>
        
        <div class="content">
            <?php if ($mensaje): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
<div class="tabs">
    <?php if ($es_admin): ?>
        <button class="tab <?php echo !isset($_GET['filtro']) ? 'active' : ''; ?>" onclick="showTab('dashboard')">Dashboard</button>
    <?php endif; ?>
    <button class="tab" onclick="showTab('crear')">Crear Requerimiento</button>
    <button class="tab <?php echo !$es_admin || isset($_GET['filtro']) ? 'active' : ''; ?>" onclick="showTab('historial')">
        <?php echo $es_admin ? 'Gestionar Requerimientos' : 'Mis Requerimientos'; ?>
    </button>
</div>
            
            <!-- DASHBOARD -->
          <?php if ($es_admin && $estadisticas_generales): ?>
<div id="dashboard" class="tab-content <?php echo !isset($_GET['filtro']) ? 'active' : ''; ?>">
                <h2>Dashboard Ejecutivo</h2>
                <!-- ========== FILTROS DE FECHA ========== -->
<div style="background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(240,248,255,0.95)); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(233, 30, 140, 0.2); 
            border-radius: 20px; 
            padding: 25px; 
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);">
    
    <h3 style="margin-bottom: 20px; color: #1e40af; font-size: 1.3em; display: flex; align-items: center; gap: 10px;">
        📅 Filtrar Requerimientos por Fecha
    </h3>
    
    <!-- TABS PARA TIPO DE FILTRO -->
    <div style="display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid rgba(233, 30, 140, 0.2); padding-bottom: 10px;">
        <button onclick="mostrarFiltro('mes')" 
                id="btn-filtro-mes"
                style="padding: 10px 25px; border: 2px solid #E91E8C; border-radius: 25px; background: <?php echo $usando_filtro_mes || (!$usando_filtro_personalizado && !$usando_filtro_mes) ? 'linear-gradient(135deg, #E91E8C, #1e40af)' : 'white'; ?>; color: <?php echo $usando_filtro_mes || (!$usando_filtro_personalizado && !$usando_filtro_mes) ? 'white' : '#E91E8C'; ?>; font-weight: 700; cursor: pointer; transition: all 0.3s ease;">
            📆 Por Mes
        </button>
        <button onclick="mostrarFiltro('personalizado')" 
                id="btn-filtro-personalizado"
                style="padding: 10px 25px; border: 2px solid #E91E8C; border-radius: 25px; background: <?php echo $usando_filtro_personalizado ? 'linear-gradient(135deg, #E91E8C, #1e40af)' : 'white'; ?>; color: <?php echo $usando_filtro_personalizado ? 'white' : '#E91E8C'; ?>; font-weight: 700; cursor: pointer; transition: all 0.3s ease;">
            📅 Rango Personalizado
        </button>
        <a href="?" style="padding: 10px 25px; border: 2px solid #64748b; border-radius: 25px; background: white; color: #64748b; font-weight: 700; text-decoration: none; transition: all 0.3s ease;">
            🔄 Limpiar Filtros
        </a>
    </div>
    
    <!-- FILTRO POR MES -->
    <div id="filtro-mes" style="<?php echo !$usando_filtro_personalizado ? 'display: block;' : 'display: none;'; ?>">
        <form method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #1e40af;">
                    Selecciona el mes:
                </label>
                <input type="month" 
                       name="mes" 
                       value="<?php echo $filtro_mes; ?>"
                       style="width: 100%; padding: 12px; border: 2px solid #E91E8C; border-radius: 12px; font-size: 16px; font-weight: 600;">
            </div>
            <button type="submit" 
                    style="background: linear-gradient(135deg, #E91E8C, #1e40af); color: white; border: none; padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer; margin-top: 20px; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(233, 30, 140, 0.3);">
                🔍 Filtrar
            </button>
        </form>
    </div>
    
    <!-- FILTRO PERSONALIZADO -->
    <div id="filtro-personalizado" style="<?php echo $usando_filtro_personalizado ? 'display: block;' : 'display: none;'; ?>">
        <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #1e40af;">
                    Fecha Inicio:
                </label>
                <input type="date" 
                       name="fecha_inicio" 
                       value="<?php echo $fecha_inicio; ?>"
                       style="width: 100%; padding: 12px; border: 2px solid #E91E8C; border-radius: 12px; font-size: 16px; font-weight: 600;">
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #1e40af;">
                    Fecha Fin:
                </label>
                <input type="date" 
                       name="fecha_fin" 
                       value="<?php echo $fecha_fin; ?>"
                       style="width: 100%; padding: 12px; border: 2px solid #E91E8C; border-radius: 12px; font-size: 16px; font-weight: 600;">
            </div>
            <button type="submit" 
                    style="background: linear-gradient(135deg, #E91E8C, #1e40af); color: white; border: none; padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 5px 15px rgba(233, 30, 140, 0.3);">
                🔍 Filtrar
            </button>
        </form>
    </div>
    
    <!-- INDICADOR DE FILTRO ACTIVO -->
    <?php if ($usando_filtro_mes || $usando_filtro_personalizado): ?>
    <div style="margin-top: 20px; padding: 15px; background: rgba(233, 30, 140, 0.1); border-radius: 12px; border-left: 4px solid #E91E8C;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <strong style="color: #1e40af;">📊 Filtro Activo:</strong>
                <span style="color: #E91E8C; font-weight: 600; margin-left: 10px;">
                    <?php 
                    if ($usando_filtro_mes) {
                        $fecha_obj = DateTime::createFromFormat('Y-m', $filtro_mes);
                        echo $fecha_obj->format('F Y');
                    } else {
                        $inicio_obj = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
                        $fin_obj = DateTime::createFromFormat('Y-m-d', $fecha_fin);
                        echo $inicio_obj->format('d/m/Y') . ' - ' . $fin_obj->format('d/m/Y');
                    }
                    ?>
                </span>
            </div>
            <a href="?" style="background: #ef4444; color: white; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: 700; font-size: 0.9em;">
                ❌ Quitar Filtro
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>
                <?php 
// Obtener saldo de Caja General (SOLO PARA ADMINS)
$saldo_caja_general = obtenerSaldoCajaGeneral($caja_chica_config);
?>

<!-- SALDO DE CAJA GENERAL - SOLO VISIBLE PARA ADMINISTRADORES -->
<div style="background: linear-gradient(135deg, #10b981, #059669); color: white; padding: 40px; border-radius: 20px; text-align: center; margin-bottom: 30px; box-shadow: 0 20px 40px rgba(16, 185, 129, 0.3); position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);"></div>
    
    <div style="position: relative; z-index: 1;">
        <div style="font-size: 1.2em; opacity: 0.9; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 2px;">
            Saldo Disponible en Caja General
        </div>
        <div style="font-size: 4em; font-weight: 900; text-shadow: 2px 2px 4px rgba(0,0,0,0.2); margin-bottom: 15px;">
            S/ <?php echo number_format($saldo_caja_general, 2, '.', ','); ?>
        </div>
        <div style="display: flex; gap: 15px; justify-content: center; align-items: center; margin-top: 20px; flex-wrap: wrap;">
            <a href="cajageneral.php" style="background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(10px); padding: 12px 30px; border-radius: 25px; color: white; text-decoration: none; font-weight: 700; border: 2px solid rgba(255, 255, 255, 0.3); transition: all 0.3s ease;">
                Ir a Caja General
            </a>
            <?php if ($saldo_caja_general <= 0): ?>
                <span style="background: #ef4444; padding: 8px 20px; border-radius: 20px; font-weight: 700; font-size: 0.9em;">
                    SIN FONDOS
                </span>
            <?php elseif ($saldo_caja_general < 5000): ?>
                <span style="background: #f59e0b; padding: 8px 20px; border-radius: 20px; font-weight: 700; font-size: 0.9em;">
                    SALDO BAJO
                </span>
            <?php endif; ?>
        </div>
        <p style="margin-top: 15px; opacity: 0.9; font-size: 0.95em;">
            Este saldo se descuenta automáticamente al aprobar requerimientos
        </p>
    </div>
</div>
                
                <div class="dashboard-grid">
                   <div class="stat-card">
        <div class="stat-number"><?php echo $estadisticas_generales['total_requerimientos']; ?></div>
        <div class="stat-label">Total Requerimientos</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $estadisticas_generales['pendientes']; ?></div>
        <div class="stat-label">Pendientes</div>
        <div style="font-size: 1.2em; color: #f59e0b; margin-top: 10px; font-weight: 700;">
            S/ <?php 
            $sql_monto_pendiente = "SELECT SUM(monto) as total_pendiente FROM requerimientos WHERE estado = 'Pendiente'" . str_replace("WHERE", "AND", $where_fecha);
            $result_pendiente = $conn->query($sql_monto_pendiente);
            $monto_pendiente = $result_pendiente && $result_pendiente->num_rows > 0 ? $result_pendiente->fetch_assoc()['total_pendiente'] : 0;
            echo number_format($monto_pendiente ?? 0, 2, '.', ',');
            ?>
        </div>
    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $estadisticas_generales['aprobados']; ?></div>
                        <div class="stat-label">Aprobados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $estadisticas_generales['egresos_registrados']; ?></div>
                        <div class="stat-label">Egresos Registrados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">S/ <?php echo number_format($estadisticas_generales['monto_aprobado'], 0, '.', ','); ?></div>
                        <div class="stat-label">Monto Aprobado</div>
                    </div>
                </div>
                
<!-- ========== NUEVA SECCIÓN: CAJA DE ASESORES (REEMPLAZA "Estadísticas por Asesor") ========== -->
<?php $total_cajas_asesores = $total_cajas_asesores ?? 0; ?>
<?php if (!empty($cajas_asesores)): ?>
<div class="asesores-table">
    <div class="table-header">
        <h3>💰 Caja Personal de Asesores</h3>
        <p style="font-size: 0.9em; opacity: 0.9; margin-top: 5px;">
            Saldos de requerimientos aprobados - Actualizado en tiempo real
        </p>
        <div style="background: rgba(255, 255, 255, 0.2); padding: 15px; border-radius: 12px; margin-top: 15px; backdrop-filter: blur(10px);">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div style="font-size: 1.1em;">
                        <i class="fas fa-users me-2"></i>
                        Total de Asesores: <strong><?php echo count($cajas_asesores); ?></strong>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <div style="font-size: 1.3em; font-weight: 700;">
                        <i class="fas fa-wallet me-2"></i>
                        Suma Total: S/ <?php echo number_format($total_cajas_asesores, 2, '.', ','); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="table-content">
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 25%;">
                        <i class="fas fa-user me-2"></i>Asesor
                    </th>
                    <th style="width: 20%; text-align: right;">
                        <i class="fas fa-wallet me-2"></i>Saldo Disponible
                    </th>
                    <th style="width: 15%; text-align: center;">
                        <i class="fas fa-exchange-alt me-2"></i>Movimientos
                    </th>
                    <th style="width: 20%;">
                        <i class="fas fa-clock me-2"></i>Última Actualización
                    </th>
                    <th style="width: 15%; text-align: center;">
                        <i class="fas fa-chart-line me-2"></i>Estado
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $contador = 1;
                foreach ($cajas_asesores as $caja): 
                    // Determinar estado según saldo
                    if ($caja['saldo_total'] <= 0) {
                        $estado_badge = '<span style="background: #ef4444; color: white; padding: 5px 12px; border-radius: 15px; font-weight: 700; font-size: 0.75em;"><i class="fas fa-exclamation-circle me-1"></i>SIN FONDOS</span>';
                        $row_color = 'background: rgba(239, 68, 68, 0.05);';
                    } elseif ($caja['saldo_total'] < 100) {
                        $estado_badge = '<span style="background: #f59e0b; color: white; padding: 5px 12px; border-radius: 15px; font-weight: 700; font-size: 0.75em;"><i class="fas fa-exclamation-triangle me-1"></i>BAJO</span>';
                        $row_color = 'background: rgba(245, 158, 11, 0.05);';
                    } else {
                        $estado_badge = '<span style="background: #10b981; color: white; padding: 5px 12px; border-radius: 15px; font-weight: 700; font-size: 0.75em;"><i class="fas fa-check-circle me-1"></i>ACTIVO</span>';
                        $row_color = '';
                    }
                ?>
                <tr style="<?php echo $row_color; ?>">
                    <td style="text-align: center; font-weight: 700; color: #64748b;">
                        <?php echo $contador++; ?>
                    </td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 0.9em;">
                                <?php echo strtoupper(substr($caja['responsable'], 0, 2)); ?>
                            </div>
                            <div>
                                <div style="font-weight: 700; color: #1e40af; font-size: 1.05em;">
                                    <?php echo htmlspecialchars($caja['responsable']); ?>
                                </div>
                                <div style="font-size: 0.8em; color: #64748b;">
                                    <i class="fas fa-id-badge me-1"></i>Asesor de Ventas
                                </div>
                            </div>
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <div style="font-size: 1.4em; font-weight: 800; color: <?php echo $caja['saldo_total'] > 0 ? '#059669' : '#dc2626'; ?>;">
                            S/ <?php echo number_format($caja['saldo_total'], 2, '.', ','); ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <span style="background: #e0f2fe; color: #0284c7; padding: 6px 14px; border-radius: 15px; font-weight: 700; font-size: 0.9em;">
                            <?php echo $caja['total_movimientos']; ?>
                        </span>
                    </td>
                    <td>
                        <div style="font-size: 0.9em; color: #64748b;">
                            <i class="fas fa-calendar-check me-1"></i>
                            <?php 
                            if ($caja['ultima_actualizacion']) {
                                $fecha = new DateTime($caja['ultima_actualizacion']);
                                echo $fecha->format('d/m/Y H:i');
                            } else {
                                echo 'N/A';
                            }
                            ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <?php echo $estado_badge; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <!-- FILA DE TOTALES -->
                <tr style="background: linear-gradient(135deg, rgba(233, 30, 140, 0.15), rgba(30, 64, 175, 0.15)); border-top: 3px solid #E91E8C; font-weight: 800;">
                    <td colspan="2" style="text-align: right; padding-right: 20px; font-size: 1.1em; color: #1e40af;">
                        <i class="fas fa-calculator me-2"></i>TOTAL GENERAL:
                    </td>
                    <td style="text-align: right;">
                        <div style="font-size: 1.5em; font-weight: 900; color: #059669;">
                            S/ <?php echo number_format($total_cajas_asesores, 2, '.', ','); ?>
                        </div>
                    </td>
                    <td style="text-align: center;">
                        <span style="background: #dbeafe; color: #1e40af; padding: 6px 14px; border-radius: 15px; font-weight: 700; font-size: 0.9em;">
                            <?php echo array_sum(array_column($cajas_asesores, 'total_movimientos')); ?>
                        </span>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <!-- BOTÓN PARA VER DETALLES -->
    <div style="padding: 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-top: 1px solid #dee2e6;">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div style="font-size: 0.9em; color: #64748b;">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Nota:</strong> Los saldos se actualizan automáticamente al aprobar requerimientos. 
                    Para ver movimientos detallados, accede a la sección de Egresos Generales.
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="añaegresos.php" class="btn" style="background: linear-gradient(135deg, #E91E8C, #1e40af); color: white; padding: 10px 25px; border-radius: 25px; font-weight: 700; text-decoration: none; transition: all 0.3s ease;">
                    <i class="fas fa-file-invoice-dollar me-2"></i>Ver Egresos Detallados
                </a>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICO DE DISTRIBUCIÓN DE SALDOS -->
<div class="asesores-table" style="margin-top: 30px;">
    <div class="table-header">
        <h3>📊 Distribución de Fondos</h3>
    </div>
    <div class="card-body" style="background: white; padding: 30px;">
        <div class="row">
            <?php 
            // Calcular estadísticas adicionales
            $saldos = array_column($cajas_asesores, 'saldo_total');
            $asesores_activos = count(array_filter($saldos, function($s) { return $s > 0; }));
            $asesores_sin_fondos = count($saldos) - $asesores_activos;
            $saldo_promedio = count($cajas_asesores) > 0 ? $total_cajas_asesores / count($cajas_asesores) : 0;
            $saldo_maximo = !empty($saldos) ? max($saldos) : 0;
            $saldo_minimo = !empty($saldos) ? min($saldos) : 0;
            ?>
            
            <div class="col-md-3">
                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #dbeafe, #bfdbfe); border-radius: 15px; border-left: 5px solid #3b82f6;">
                    <div style="font-size: 2.5em; font-weight: 900; color: #1e40af;">
                        <?php echo $asesores_activos; ?>
                    </div>
                    <div style="font-size: 0.9em; color: #64748b; margin-top: 5px; font-weight: 600;">
                        <i class="fas fa-user-check me-1"></i>Asesores Activos
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #fee2e2, #fecaca); border-radius: 15px; border-left: 5px solid #ef4444;">
                    <div style="font-size: 2.5em; font-weight: 900; color: #dc2626;">
                        <?php echo $asesores_sin_fondos; ?>
                    </div>
                    <div style="font-size: 0.9em; color: #64748b; margin-top: 5px; font-weight: 600;">
                        <i class="fas fa-user-times me-1"></i>Sin Fondos
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #d1fae5, #a7f3d0); border-radius: 15px; border-left: 5px solid #10b981;">
                    <div style="font-size: 1.8em; font-weight: 900; color: #059669;">
                        S/ <?php echo number_format($saldo_promedio, 2, '.', ','); ?>
                    </div>
                    <div style="font-size: 0.9em; color: #64748b; margin-top: 5px; font-weight: 600;">
                        <i class="fas fa-balance-scale me-1"></i>Saldo Promedio
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div style="text-align: center; padding: 20px; background: linear-gradient(135deg, #fef3c7, #fde68a); border-radius: 15px; border-left: 5px solid #f59e0b;">
                    <div style="font-size: 1.8em; font-weight: 900; color: #d97706;">
                        S/ <?php echo number_format($saldo_maximo, 2, '.', ','); ?>
                    </div>
                    <div style="font-size: 0.9em; color: #64748b; margin-top: 5px; font-weight: 600;">
                        <i class="fas fa-trophy me-1"></i>Saldo Máximo
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- ========== FIN SECCIÓN CAJA DE ASESORES ========== -->

            </div>
            <?php endif; ?>
            
            <!-- CREAR REQUERIMIENTO -->
<div id="crear" class="tab-content">
                <h2>Crear Nuevo Requerimiento</h2>
                <form method="POST" enctype="multipart/form-data" id="requerimiento-form">
                    <div class="form-group">
                        <label>Responsable:</label>
                        <input type="text" value="<?php echo htmlspecialchars($nombre_responsable); ?>" readonly style="background: #f8f9fa; color: #666;">
                    </div>
                    
                   <input type="hidden" name="proyecto" value="oficina">

                    
                    <div class="form-group">
                        <label for="titulo">Título del Requerimiento *</label>
                        <input type="text" id="titulo" name="titulo" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción Detallada *</label>
                        <textarea id="descripcion" name="descripcion" required placeholder="Describe detalladamente tu requerimiento..."></textarea>
                    </div>
                    
                   <div class="form-group">
    <label for="monto">Monto Estimado (S/) *</label>
    <input type="text" inputmode="decimal" id="monto" name="monto" required placeholder="0.00" style="text-align: right;" autocomplete="off">
    <small style="color: #dc2626; display: block; margin-top: 5px;">
        ⚠️ El monto mínimo es S/ 1.00
    </small>
</div>
                    
                  <div class="form-group">
    <label for="categoria_egreso">Categoría del Gasto *</label>
    <select id="categoria_egreso" name="categoria_egreso" required>
        <option value="">Seleccionar categoría...</option>
        <?php foreach ($categorias_egresos as $cat): ?>
            <option value="<?php echo htmlspecialchars($cat); ?>">
                <?php echo htmlspecialchars($cat); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small style="color: #64748b; display: block; margin-top: 5px;">
        ℹ️ Tipo de gasto para clasificación contable
    </small>
</div>

<div class="form-group">
    <label for="tipo_caja">💼 Asignar Presupuesto a: *</label>
    <select id="tipo_caja" name="tipo_caja" required>
        <option value="">Seleccionar destino...</option>
        <option value="personal">💰 Mi Caja Personal</option>
        <option value="chica">🏦 Caja Chica </option>
    </select>
    <small style="color: #64748b; display: block; margin-top: 5px;">
        ℹ️ Dónde se debe asignar el dinero al aprobar
    </small>
</div>

                    
                    <div class="form-group">
                        <label for="prioridad">Prioridad</label>
                        <select id="prioridad" name="prioridad">
                            <option value="Baja">Baja</option>
                            <option value="Media" selected>Media</option>
                            <option value="Alta">Alta</option>
                            <option value="Urgente">Urgente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="archivos">Archivos Adjuntos *</label>
                        <div class="file-upload">
                            <input type="file" id="archivos" name="archivos[]" multiple required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                            <p>Arrastra archivos aquí o haz clic para seleccionar</p>
                            <small>Formatos permitidos: PDF, DOC, DOCX, JPG, PNG, XLS, XLSX</small>
                        </div>
                    </div>
                    
                    <button type="submit" name="crear_requerimiento" class="btn">Crear Requerimiento</button>
                </form>
            </div>
            
            <!-- HISTORIAL -->
<div id="historial" class="tab-content <?php echo !$es_admin || isset($_GET['filtro']) ? 'active' : ''; ?>">
                <h2><?php echo $es_admin ? 'Todos los Requerimientos' : 'Mis Requerimientos'; ?></h2>
                
                <div style="background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(240,248,255,0.95)); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(233, 30, 140, 0.2); 
            border-radius: 20px; 
            padding: 25px; 
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);">
    
    <h3 style="margin-bottom: 20px; color: #1e40af; font-size: 1.3em;">
        📊 Filtrar Requerimientos
    </h3>
    
    <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
        <a href="?filtro=todos" 
           class="filtro-btn <?php echo $filtro_estado === 'todos' ? 'activo' : ''; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; border-radius: 25px; 
                  text-decoration: none; font-weight: 700; transition: all 0.3s ease; border: 2px solid;
                  <?php echo $filtro_estado === 'todos' 
                      ? 'background: linear-gradient(135deg, #E91E8C, #1e40af); color: white; border-color: #E91E8C; box-shadow: 0 8px 20px rgba(233, 30, 140, 0.3);' 
                      : 'background: white; color: #64748b; border-color: #e2e8f0;'; ?>">
            📋 Todos
            <span style="background: rgba(255,255,255,0.3); padding: 3px 10px; border-radius: 12px; font-size: 0.85em;">
                <?php echo $contadores['todos']; ?>
            </span>
        </a>
        
        <a href="?filtro=pendiente" 
           class="filtro-btn <?php echo $filtro_estado === 'pendiente' ? 'activo' : ''; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; border-radius: 25px; 
                  text-decoration: none; font-weight: 700; transition: all 0.3s ease; border: 2px solid;
                  <?php echo $filtro_estado === 'pendiente' 
                      ? 'background: linear-gradient(135deg, #fbbf24, #f59e0b); color: white; border-color: #fbbf24; box-shadow: 0 8px 20px rgba(251, 191, 36, 0.3);' 
                      : 'background: white; color: #64748b; border-color: #e2e8f0;'; ?>">
            ⏳ Pendientes
            <span style="background: rgba(255,255,255,0.3); padding: 3px 10px; border-radius: 12px; font-size: 0.85em;">
                <?php echo $contadores['pendiente']; ?>
            </span>
        </a>
        
        <a href="?filtro=aprobado" 
           class="filtro-btn <?php echo $filtro_estado === 'aprobado' ? 'activo' : ''; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; border-radius: 25px; 
                  text-decoration: none; font-weight: 700; transition: all 0.3s ease; border: 2px solid;
                  <?php echo $filtro_estado === 'aprobado' 
                      ? 'background: linear-gradient(135deg, #10b981, #059669); color: white; border-color: #10b981; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3);' 
                      : 'background: white; color: #64748b; border-color: #e2e8f0;'; ?>">
            ✅ Aprobados
            <span style="background: rgba(255,255,255,0.3); padding: 3px 10px; border-radius: 12px; font-size: 0.85em;">
                <?php echo $contadores['aprobado']; ?>
            </span>
        </a>
        
        <a href="?filtro=rechazado" 
           class="filtro-btn <?php echo $filtro_estado === 'rechazado' ? 'activo' : ''; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; border-radius: 25px; 
                  text-decoration: none; font-weight: 700; transition: all 0.3s ease; border: 2px solid;
                  <?php echo $filtro_estado === 'rechazado' 
                      ? 'background: linear-gradient(135deg, #ef4444, #dc2626); color: white; border-color: #ef4444; box-shadow: 0 8px 20px rgba(239, 68, 68, 0.3);' 
                      : 'background: white; color: #64748b; border-color: #e2e8f0;'; ?>">
            ❌ Rechazados
            <span style="background: rgba(255,255,255,0.3); padding: 3px 10px; border-radius: 12px; font-size: 0.85em;">
                <?php echo $contadores['rechazado']; ?>
            </span>
        </a>
        
        <a href="?filtro=observado" 
           class="filtro-btn <?php echo $filtro_estado === 'observado' ? 'activo' : ''; ?>"
           style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 25px; border-radius: 25px; 
                  text-decoration: none; font-weight: 700; transition: all 0.3s ease; border: 2px solid;
                  <?php echo $filtro_estado === 'observado' 
                      ? 'background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white; border-color: #8b5cf6; box-shadow: 0 8px 20px rgba(139, 92, 246, 0.3);' 
                      : 'background: white; color: #64748b; border-color: #e2e8f0;'; ?>">
            📝 Observados
            <span style="background: rgba(255,255,255,0.3); padding: 3px 10px; border-radius: 12px; font-size: 0.85em;">
                <?php echo $contadores['observado']; ?>
            </span>
        </a>
    </div>
    <!-- ========== FILTRO DE FECHAS ========== -->
<div style="background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(240,248,255,0.95)); 
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(233, 30, 140, 0.2); 
            border-radius: 20px; 
            padding: 25px; 
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 20, 40, 0.1);">
    
    <h3 style="margin-bottom: 20px; color: #1e40af; font-size: 1.3em;">
        📅 Filtrar por Fecha
    </h3>
    
    <form method="GET" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
        <input type="hidden" name="filtro" value="<?php echo htmlspecialchars($filtro_estado); ?>">
        
        <div style="flex: 1; min-width: 200px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #1e40af;">
                📅 Desde:
            </label>
            <input type="date" 
                   name="fecha_inicio_req" 
                   value="<?php echo isset($_GET['fecha_inicio_req']) ? htmlspecialchars($_GET['fecha_inicio_req']) : ''; ?>"
                   style="width: 100%; padding: 12px; border: 2px solid #E91E8C; border-radius: 12px; font-size: 16px;">
        </div>
        
        <div style="flex: 1; min-width: 200px;">
            <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #1e40af;">
                📅 Hasta:
            </label>
            <input type="date" 
                   name="fecha_fin_req" 
                   value="<?php echo isset($_GET['fecha_fin_req']) ? htmlspecialchars($_GET['fecha_fin_req']) : ''; ?>"
                   style="width: 100%; padding: 12px; border: 2px solid #E91E8C; border-radius: 12px; font-size: 16px;">
        </div>
        
        <button type="submit" 
                style="background: linear-gradient(135deg, #E91E8C, #1e40af); color: white; border: none; padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer;">
            🔍 Filtrar
        </button>
        
        <a href="?filtro=<?php echo $filtro_estado; ?>" 
           style="background: #ef4444; color: white; padding: 12px 30px; border-radius: 25px; text-decoration: none; font-weight: 700;">
            🔄 Limpiar
        </a>
    </form>
    
    <?php if (isset($_GET['fecha_inicio_req']) && isset($_GET['fecha_fin_req'])): ?>
    <div style="margin-top: 15px; padding: 10px 20px; background: rgba(233, 30, 140, 0.1); border-radius: 12px;">
        <strong>📌 Mostrando:</strong> 
        <?php echo date('d/m/Y', strtotime($_GET['fecha_inicio_req'])); ?> 
        al 
        <?php echo date('d/m/Y', strtotime($_GET['fecha_fin_req'])); ?>
    </div>
    <?php endif; ?>
</div>
    <?php if ($filtro_estado !== 'todos'): ?>
    <div style="margin-top: 15px; padding: 10px 20px; background: rgba(233, 30, 140, 0.1); border-radius: 12px; border-left: 4px solid #E91E8C;">
        <small style="color: #1e40af; font-weight: 600;">
            📌 Mostrando solo requerimientos con estado: 
            <strong><?php echo strtoupper(str_replace('_', ' ', $filtro_estado)); ?></strong>
        </small>
    </div>
    <?php endif; ?>
</div>
                
                <?php if ($result_reqs && $result_reqs->num_rows > 0): ?>
                    <?php while ($req = $result_reqs->fetch_assoc()): ?>
                        <div class="req-card">
                            <div class="req-header">
    <h3><?php echo htmlspecialchars($req['titulo']); ?></h3>
    <div>
        <span class="status-badge status-<?php echo strtolower($req['estado']); ?>">
            <?php echo str_replace('_', ' ', $req['estado']); ?>
        </span>
        <span style="background: #f3e8ff; color: #7c3aed; padding: 4px 8px; border-radius: 12px; font-size: 11px; margin-left: 8px;">
            <?php echo htmlspecialchars($req['categoria_egreso']); ?>
        </span>
        <?php if ($req['egreso_registrado']): ?>
            <span style="background: #10b981; color: white; padding: 4px 8px; border-radius: 12px; font-size: 11px; margin-left: 8px;">
                EGRESO REGISTRADO
            </span>
        <?php endif; ?>
    </div>
</div>
                            
                            <div class="req-body">
                                <div class="req-info">
    <div class="info-item">
        <div class="info-label">Responsable</div>
        <div class="info-value"><?php echo htmlspecialchars($req['responsable_nombre']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Tipo de Operación</div>
        <div class="info-value"><?php echo htmlspecialchars($req['categoria_egreso']); ?></div>
    </div>
    <div class="info-item">
        <div class="info-label">Monto</div>
        <div class="info-value money-cell">
            S/ <?php echo number_format($req['monto'], 2, '.', ','); ?>
        </div>
    </div>
    <div class="info-item">
        <div class="info-label">Fecha</div>
        <div class="info-value date-cell">
            <?php echo horaLima($req['fecha_creacion']); ?>
        </div>
    </div>
</div>
                                
                                <div style="margin: 15px 0;">
                                    <strong>Descripción:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($req['descripcion'])); ?>
                                </div>
                                
                             <?php 
// Mostrar archivos del usuario - VERSIÓN CORREGIDA
$sql_archivos_usuario = "SELECT * FROM requerimientos_archivos 
                        WHERE requerimiento_id = ? 
                        AND (tipo_adjunto != 'admin_respuesta' OR tipo_adjunto IS NULL)
                        ORDER BY fecha_subida ASC";
$stmt_archivos_usuario = $conn->prepare($sql_archivos_usuario);
if ($stmt_archivos_usuario) {
    $stmt_archivos_usuario->bind_param("i", $req['id']);
    $stmt_archivos_usuario->execute();
    $result_archivos_usuario = $stmt_archivos_usuario->get_result();

    if ($result_archivos_usuario && $result_archivos_usuario->num_rows > 0): ?>
        <div style="background: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; border-radius: 8px; margin: 15px 0;">
            <strong>📎 Archivos Adjuntos:</strong>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <?php while ($archivo = $result_archivos_usuario->fetch_assoc()): ?>
                    <li style="margin: 5px 0;">
                        <a href="<?php echo htmlspecialchars($archivo['ruta_archivo']); ?>" 
                           target="_blank" 
                           style="color: #007bff; text-decoration: none;">
                            📄 <?php echo htmlspecialchars($archivo['nombre_archivo']); ?>
                        </a>
                        <small style="color: #666; margin-left: 10px;">
                            (<?php echo number_format($archivo['tamano_archivo'] / 1024, 1, '.', ','); ?> KB - 
                             <?php echo horaLima($archivo['fecha_subida']); ?>)
                        </small>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    <?php 
    endif;
    $stmt_archivos_usuario->close();
}
?>
                 <?php 
// Mostrar archivos de CORRECCIÓN (subidos al responder observaciones)
$sql_archivos_correccion = "SELECT * FROM requerimientos_archivos 
                            WHERE requerimiento_id = ? 
                            AND tipo_adjunto = 'usuario_correccion'
                            ORDER BY fecha_subida DESC";
$stmt_archivos_correccion = $conn->prepare($sql_archivos_correccion);
if ($stmt_archivos_correccion) {
    $stmt_archivos_correccion->bind_param("i", $req['id']);
    $stmt_archivos_correccion->execute();
    $result_archivos_correccion = $stmt_archivos_correccion->get_result();

    if ($result_archivos_correccion && $result_archivos_correccion->num_rows > 0): ?>
        <div style="background: #e0f2fe; border: 2px solid #E91E8C; padding: 15px; border-radius: 8px; margin: 15px 0;">
            <strong style="color: #0284c7;">📎 Archivos de Corrección (Respuesta a Observaciones):</strong>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <?php while ($archivo = $result_archivos_correccion->fetch_assoc()): ?>
                    <li style="margin: 5px 0;">
                        <a href="<?php echo htmlspecialchars($archivo['ruta_archivo']); ?>" 
                           target="_blank" 
                           style="color: #0284c7; text-decoration: none; font-weight: 600;">
                            📄 <?php echo htmlspecialchars($archivo['nombre_archivo']); ?>
                        </a>
                        <small style="color: #666; margin-left: 10px;">
                            (<?php echo number_format($archivo['tamano_archivo'] / 1024, 1, '.', ','); ?> KB - 
                             <?php echo horaLima($archivo['fecha_subida']); ?>)
                        </small>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
    <?php 
    endif;
    $stmt_archivos_correccion->close();
}
?>               
                                <?php if ($req['comentarios_admin']): ?>
                                    <div style="background: #f1f3f4; padding: 15px; border-radius: 8px; margin: 15px 0;">
                                        <strong>Comentarios del Administrador:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($req['comentarios_admin'])); ?>
                                    </div>
                                <?php endif; ?>
                                <?php 
// PANEL PARA RESPONDER A OBSERVACIONES
// PANEL PARA RESPONDER A OBSERVACIONES
if ($req['estado'] === 'Observado' && 
    strtolower(trim($req['responsable_usuario'])) === strtolower(trim($usuario_actual)) && 
    !$es_admin): 
?>
    <div style="background: linear-gradient(135deg, #fef3c7, #fde68a); 
                border: 3px solid #f59e0b; 
                padding: 25px; 
                border-radius: 15px; 
                margin: 20px 0;
                box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);">
        
        <h4 style="color: #d97706; margin-bottom: 15px; font-size: 1.3em;">
            ⚠️ Este requerimiento tiene OBSERVACIONES
        </h4>
        
        <div style="background: white; 
                    padding: 15px; 
                    border-radius: 10px; 
                    margin-bottom: 20px;
                    border-left: 5px solid #f59e0b;">
            <strong style="color: #d97706;">📝 Observaciones del administrador:</strong><br>
            <div style="margin-top: 10px; color: #1f2937; line-height: 1.6;">
                <?php echo nl2br(htmlspecialchars($req['comentarios_admin'])); ?>
            </div>
        </div>
        
        <?php if ($req['respuesta_observacion']): ?>
            <div style="background: #e0f2fe; 
                        padding: 15px; 
                        border-radius: 10px; 
                        margin-bottom: 20px;
                        border-left: 5px solid #E91E8C;">
                <strong style="color: #0284c7;">✅ Tu respuesta enviada:</strong><br>
                <div style="margin-top: 10px; color: #1f2937;">
                    <?php echo nl2br(htmlspecialchars($req['respuesta_observacion'])); ?>
                </div>
                <small style="color: #64748b; display: block; margin-top: 10px;">
                    📅 Enviado el: <?php echo horaLima($req['fecha_respuesta_observacion']); ?>
                </small>
            </div>
        <?php else: ?>
            <form method="POST" style="background: white; padding: 20px; border-radius: 10px;">
                <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                
                <div class="form-group">
                    <label style="font-weight: 700; color: #1f2937; font-size: 1.1em;">
                        📝 Escribe tu respuesta a las observaciones: *
                    </label>
                    <textarea name="respuesta_observacion" 
                              rows="5" 
                              required 
                              placeholder="Explica cómo has corregido o respondido a las observaciones..."
                              style="width: 100%; 
                                     padding: 15px; 
                                     border: 2px solid #f59e0b; 
                                     border-radius: 10px; 
                                     font-size: 16px;
                                     resize: vertical;"></textarea>
                    <small style="color: #64748b; display: block; margin-top: 5px;">
                        💡 Sé específico sobre los cambios realizados o aclaraciones
                    </small>
                </div>
                
                <button type="submit" 
                        name="responder_observacion" 
                        class="btn btn-success"
                        style="background: linear-gradient(135deg, #10b981, #059669); 
                               padding: 15px 40px; 
                               font-size: 1.1em;
                               margin-top: 10px;">
                    ✅ Enviar Respuesta y Reenviar Requerimiento
                </button>
                
                <p style="margin-top: 15px; 
                         color: #64748b; 
                         font-size: 0.95em; 
                         background: #f3f4f6; 
                         padding: 12px; 
                         border-radius: 8px;">
                    ℹ️ <strong>Importante:</strong> Al enviar tu respuesta, el requerimiento será 
                    reenviado automáticamente para nueva revisión.
                </p>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
                                <?php 
                                // Mostrar archivos del administrador
                                $sql_archivos_admin = "SELECT * FROM requerimientos_archivos WHERE requerimiento_id = ? AND tipo_adjunto = 'admin_respuesta' ORDER BY fecha_subida DESC";
                                $stmt_archivos_admin = $conn->prepare($sql_archivos_admin);
                                $stmt_archivos_admin->bind_param("i", $req['id']);
                                $stmt_archivos_admin->execute();
                                $result_archivos_admin = $stmt_archivos_admin->get_result();

                                if ($result_archivos_admin->num_rows > 0): ?>
                                    <div style="background: #f0f9f4; border: 1px solid #10b981; padding: 15px; border-radius: 8px; margin: 15px 0;">
                                        <strong style="color: #10b981;">📎 Archivos del Administrador:</strong>
                                        <ul style="margin: 10px 0; padding-left: 20px;">
                                            <?php while ($archivo_admin = $result_archivos_admin->fetch_assoc()): ?>
                                                <li style="margin: 5px 0;">
                                                    <a href="<?php echo htmlspecialchars($archivo_admin['ruta_archivo']); ?>" 
                                                       target="_blank" 
                                                       style="color: #10b981; text-decoration: none;">
                                                        📄 <?php echo htmlspecialchars($archivo_admin['nombre_archivo']); ?>
                                                    </a>
                                                    <small style="color: #666; margin-left: 10px;">
                                                        (Subido por: <?php echo htmlspecialchars($archivo_admin['usuario_subida']); ?> - 
                                                         <?php echo horaLima($archivo_admin['fecha_subida']); ?>)
                                                    </small>
                                                </li>
                                            <?php endwhile; ?>
                                        </ul>
                                    </div>
                                <?php 
                                endif;
                                $stmt_archivos_admin->close();
                                ?>
                                
                                <?php if ($req['egreso_registrado'] && $req['estado'] === 'Aprobado'): ?>
                                    <div style="background: #f0f9f4; border: 2px solid #10b981; padding: 15px; border-radius: 8px; margin: 15px 0;">
    <strong style="color: #10b981;">✓ INGRESO REGISTRADO EN CAJA GENERAL</strong>
    <p>Este requerimiento se ha registrado como INGRESO en Caja General por S/ <?php echo number_format($req['monto'], 2, '.', ','); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if ($req['estado'] === 'Aprobado'): ?>

<!-- BOTONES SUSTENTAR / VER SUSTENTACIONES -->
<div style="margin: 15px 0; display:flex; gap:12px; flex-wrap:wrap;">
    <button onclick="toggleSustentacion(<?php echo $req['id']; ?>)"
            style="background: linear-gradient(135deg, #7c3aed, #5b21b6); color: white; border: none;
                   padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer;
                   font-size: 15px; box-shadow: 0 8px 20px rgba(124, 58, 237, 0.3); letter-spacing: 1px;">
        📋 Sustentar Requerimiento
    </button>
    <button onclick="toggleHistorialSustentaciones(<?php echo $req['id']; ?>)"
            style="background: linear-gradient(135deg, #0369a1, #075985); color: white; border: none;
                   padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer;
                   font-size: 15px; box-shadow: 0 8px 20px rgba(3, 105, 161, 0.3); letter-spacing: 1px;">
        📂 Ver Sustentaciones
    </button>
</div>

<!-- MODAL/PANEL DE SUSTENTACIÓN -->
<div id="panel-sustentacion-<?php echo $req['id']; ?>" style="display:none; background: linear-gradient(135deg, #f5f3ff, #ede9fe); border: 2px solid #7c3aed; border-radius: 15px; padding: 25px; margin: 15px 0;">
    <h4 style="color: #5b21b6; margin-bottom: 20px; font-size: 1.2em;">📋 Registrar Sustentación</h4>

   <form method="POST" enctype="multipart/form-data" id="form-sustentacion-<?php echo $req['id']; ?>" action="<?php echo $_SERVER['PHP_SELF']; ?>?filtro=aprobado">
    <input type="hidden" name="req_id_sustento" value="<?php echo $req['id']; ?>">
    <input type="hidden" name="registrar_sustentacion" value="1">

        <div class="form-group">
            <label style="font-weight: 700; color: #5b21b6;">Descripción / Observación *</label>
            <textarea name="descripcion_sustento" rows="4" required
                      placeholder="Describe detalladamente la sustentación del gasto realizado..."
                      style="width:100%; padding:12px; border: 2px solid #7c3aed; border-radius:10px; font-size:15px; resize:vertical;"></textarea>
        </div>

        <div class="form-group">
            <label style="font-weight: 700; color: #5b21b6;">Archivos de Sustento (múltiples)</label>
            <div style="border: 2px dashed #7c3aed; border-radius: 10px; padding: 20px; text-align: center; background: white;" id="dropzone-<?php echo $req['id']; ?>">
                <input type="file" name="archivos_sustento[]" multiple
                       accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx,.ppt,.pptx,.txt,.zip"
                       id="files-sustento-<?php echo $req['id']; ?>"
                       onchange="mostrarArchivosSeleccionados(this, <?php echo $req['id']; ?>)"
                       style="display:none;">
                <label for="files-sustento-<?php echo $req['id']; ?>" style="cursor:pointer;">
                    <div style="font-size: 2em; margin-bottom: 10px;">📁</div>
                    <div style="font-weight: 600; color: #7c3aed;">Clic para seleccionar archivos</div>
                    <div style="color: #64748b; font-size: 0.85em; margin-top: 5px;">PDF, Word, Excel, Imágenes, PPT, ZIP — Máx. 15MB por archivo</div>
                </label>
                <div id="lista-archivos-<?php echo $req['id']; ?>" style="margin-top:15px; text-align:left;"></div>
            </div>
        </div>

        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;">
<button type="submit"
                    style="background: linear-gradient(135deg, #7c3aed, #5b21b6); color: white; border: none;
                           padding: 12px 30px; border-radius: 25px; font-weight: 700; cursor: pointer; font-size: 15px;">
                ✅ Guardar Sustentación
            </button>
            <button type="button" onclick="toggleSustentacion(<?php echo $req['id']; ?>)"
                    style="background: #64748b; color: white; border: none; padding: 12px 25px;
                           border-radius: 25px; font-weight: 700; cursor: pointer;">
                ✖ Cancelar
            </button>
        </div>
    </form>
</div>

<!-- HISTORIAL DE SUSTENTACIONES -->
<?php
$sql_hist = "SELECT s.*, COUNT(a.id) as total_archivos
             FROM requerimientos_sustentos s
             LEFT JOIN requerimientos_sustentos_archivos a ON a.sustento_id = s.id
             WHERE s.requerimiento_id = ?
             GROUP BY s.id
             ORDER BY s.fecha_sustentacion DESC";
$stmt_hist = $conn->prepare($sql_hist);
$stmt_hist->bind_param("i", $req['id']);
$stmt_hist->execute();
$result_hist = $stmt_hist->get_result();
?>
<div id="historial-sustentaciones-<?php echo $req['id']; ?>" style="display:none; background: #f5f3ff; border: 1px solid #c4b5fd; border-radius: 12px; padding: 20px; margin: 15px 0;">
<?php if ($result_hist->num_rows > 0):
?>
    <h5 style="color: #5b21b6; margin-bottom: 15px; font-size: 1.1em;">📂 Historial de Sustentaciones</h5>
    <?php while ($sust = $result_hist->fetch_assoc()): ?>
    <div style="background: white; border-left: 4px solid #7c3aed; border-radius: 8px; padding: 15px; margin-bottom: 12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 8px; flex-wrap:wrap; gap:8px;">
            <span style="font-weight: 700; color: #5b21b6;">
                👤 <?php echo htmlspecialchars($sust['usuario']); ?>
            </span>
            <span style="font-size: 0.85em; color: #64748b;">
                📅 <?php echo horaLima($sust['fecha_sustentacion']); ?>
            </span>
            <span style="background: #ede9fe; color: #7c3aed; padding: 3px 12px; border-radius: 12px; font-size: 0.82em; font-weight: 700;">
                📎 <?php echo $sust['total_archivos']; ?> archivo(s)
            </span>
        </div>
        <p style="color: #374151; margin-bottom: 10px; line-height:1.6;">
            <?php echo nl2br(htmlspecialchars($sust['descripcion'])); ?>
        </p>

        <?php
        $sql_arch_hist = "SELECT * FROM requerimientos_sustentos_archivos WHERE sustento_id = ? ORDER BY fecha_subida ASC";
        $stmt_arch_hist = $conn->prepare($sql_arch_hist);
        $stmt_arch_hist->bind_param("i", $sust['id']);
        $stmt_arch_hist->execute();
        $result_arch_hist = $stmt_arch_hist->get_result();
        if ($result_arch_hist->num_rows > 0):
        ?>
        <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:8px;">
            <?php while ($arch = $result_arch_hist->fetch_assoc()): ?>
            <a href="<?php echo htmlspecialchars($arch['ruta_archivo']); ?>" target="_blank"
               style="background: #ede9fe; color: #5b21b6; padding: 6px 14px; border-radius: 20px; text-decoration: none;
                      font-size: 0.85em; font-weight: 600; border: 1px solid #c4b5fd; display:inline-flex; align-items:center; gap:5px;">
                📄 <?php echo htmlspecialchars($arch['nombre_archivo']); ?>
                <span style="color: #94a3b8; font-size:0.8em;">(<?php echo round($arch['tamano_archivo']/1024, 1); ?> KB)</span>
            </a>
            <?php endwhile; ?>
        </div>
        <?php
        endif;
        $stmt_arch_hist->close();
        ?>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="color: #6b7280; text-align:center; padding: 10px;">No hay sustentaciones registradas aún.</p>
<?php endif;
$stmt_hist->close();
?>
</div>

<?php endif; // fin estado === Aprobado ?>
                               <!-- Controles de administrador -->
<?php if (($es_max || $es_admin_final) && in_array($req['nivel_aprobacion'], ['pendiente_max', 'observado', 'en_revision_final'])): ?>    <div class="admin-controls">
        <h4>🔹 Controles de GERENCIA</h4>
        <div style="background: #e8f4fd; padding: 15px; border-radius: 8px; margin: 10px 0;">
            <strong>Tipo de caja asignada:</strong> 
            <span style="background: <?php echo $req['tipo_caja'] === 'personal' ? '#10b981' : '#f59e0b'; ?>; color: white; padding: 5px 15px; border-radius: 15px; font-weight: bold;">
<?php echo strtoupper($req['tipo_caja'] ?? 'PERSONAL'); ?>
</span>
            <br>
            <small style="color: #2980b9; margin-top: 5px; display: block;">
                Al aprobar se registrará en: <?php echo $req['tipo_caja'] === 'personal' ? 'Caja Personal del Asesor' : 'Caja Chica'; ?>
            </small>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
            <input type="hidden" name="cambiar_estado" value="1">
            
           <div class="form-group">
    <label>Comentarios: <span style="color: #ef4444;">*</span></label>
    <textarea name="comentarios_admin" 
              id="comentarios_admin_<?php echo $req['id']; ?>"
              rows="3" 
              placeholder="Escribe tus comentarios aquí..."
              style="border: 2px solid #e5e7eb;"></textarea>
    <small style="color: #64748b; display: block; margin-top: 5px;">
        📝 Obligatorio al observar o rechazar
    </small>
</div>
            <div class="form-group">
                <label>Adjuntar archivos (opcional):</label>
                <div class="file-upload">
                    <input type="file" name="archivos_admin[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                    <p>Archivos de respuesta o documentos adicionales</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 15px;">
                <button type="submit" name="accion" value="aprobar" class="btn btn-success"
                        onclick="return confirm('¿Aprobar y asignar a caja <?php echo strtoupper($req['tipo_caja']); ?>?');">
                    ✅ Aprobar y Asignar
                </button>
                <button type="submit" name="accion" value="rechazar" class="btn btn-danger"
                        onclick="return confirm('¿Confirma RECHAZAR este requerimiento?');">
                    ❌ Rechazar
                </button>
                <button type="submit" name="accion" value="observar" class="btn" style="background: #8b5cf6;"
                        onclick="return confirm('¿Marcar como OBSERVADO y devolver al usuario?');">
                    📝 Observar
                </button>
                <button type="submit" name="accion" value="eliminar" class="btn btn-danger"
        style="background: linear-gradient(135deg, #dc2626, #991b1b); border: 2px solid #7f1d1d;"
        onclick="return confirm('⚠️⚠️ ¿Estás COMPLETAMENTE SEGURO de ELIMINAR este requerimiento?\n\n❌ Esta acción es PERMANENTE y NO se puede deshacer.\n❌ Se borrarán TODOS los archivos adjuntos.\n\n¿Confirmas la eliminación?');">
    🗑️ Eliminar Permanentemente
</button>
                <button type="button" class="btn" style="background: #f59e0b;" 
                        onclick="document.getElementById('envio-final-<?php echo $req['id']; ?>').style.display='block';">
                    📤 Enviar a Revisión Final
                </button>
            </div>
            
            <!-- Panel oculto para envío a revisión final -->
            <div id="envio-final-<?php echo $req['id']; ?>" style="display: none; margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; border: 2px solid #f59e0b;">
                <h5 style="color: #f59e0b;">📤 Enviar a Revisión Final</h5>
                <div class="form-group">
                    <label>Selecciona administrador final:</label>
                    <select name="admin_final" style="padding: 10px; font-size: 16px;">
    <!-- HARDCODED (mantener compatibilidad) -->
    <option value="yonson">Yonson</option>
    <option value="leon">Leon</option>
    
    <!-- DINÁMICO (nuevos admins por rol) -->
    <?php 
    $admins_dinamicos = obtenerAdminsFinalesPorRol();
    foreach ($admins_dinamicos as $admin) {
        $usuario_admin = strtolower($admin['usuario']);
        // No duplicar si ya está hardcoded
        if (!in_array($usuario_admin, ['yonson', 'leon'])) {
            echo '<option value="' . htmlspecialchars($admin['usuario']) . '">';
            echo htmlspecialchars($admin['nombre']) . ' (Dueño)';
            echo '</option>';
        }
    }
    ?>
</select>
                </div>
                <button type="submit" name="accion" value="enviar_final" class="btn" style="background: #f59e0b;"
                        onclick="return confirm('¿Confirma enviar a revisión final?');">
                    Confirmar Envío
                </button>
                <button type="button" class="btn btn-danger" 
                        onclick="document.getElementById('envio-final-<?php echo $req['id']; ?>').style.display='none';">
                    Cancelar
                </button>
            </div>
        </form>
    </div>

<?php elseif ($es_admin_final && $req['nivel_aprobacion'] === 'en_revision_final' && strtolower(trim($req['enviado_a_final'])) === strtolower(trim($usuario_actual))): ?>
    <div class="admin-controls" style="background: #fff3cd; border: 2px solid #f59e0b;">
        <h4>🔸 Controles de <?php echo strtoupper($usuario_actual); ?> (Revisión Final)</h4>
        <div style="background: white; padding: 15px; border-radius: 8px; margin: 10px 0;">
            <strong>📋 Información del requerimiento:</strong><br>
            <small style="color: #666;">
                Enviado por MAX el <?php echo horaLima($req['fecha_envio_final']); ?><br>
                Tipo de caja: <strong><?php echo strtoupper($req['tipo_caja']); ?></strong>
            </small>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
            <input type="hidden" name="cambiar_estado" value="1">
            
            <div class="form-group">
                <label>Comentarios finales:</label>
                <textarea name="comentarios_admin" rows="3" placeholder="Escribe tu decisión final..."></textarea>
            </div>
            
            <div class="form-group">
                <label>Adjuntar archivos (opcional):</label>
                <div class="file-upload">
                    <input type="file" name="archivos_admin[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xls,.xlsx">
                    <p>Documentos adicionales para tu respuesta</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 15px;">
                <button type="submit" name="accion" value="aprobar" class="btn btn-success"
        onclick="return confirm('¿APROBAR FINALMENTE este requerimiento? Se registrará como INGRESO en Caja General.');">
    ✅ Aprobar → Ingreso Caja General
</button>
                <button type="submit" name="accion" value="rechazar" class="btn btn-danger"
                        onclick="return confirm('¿Confirma RECHAZAR este requerimiento?');">
                    ❌ Rechazar
                </button>
                <button type="submit" name="accion" value="observar" class="btn" style="background: #8b5cf6;"
                        onclick="return confirm('¿Devolver a GERENCIA para nueva revisión?');">
                    📝 Devolver a GERENCIA
                </button>
                <button type="submit" name="accion" value="eliminar" class="btn btn-danger"
        style="background: linear-gradient(135deg, #dc2626, #991b1b); border: 2px solid #7f1d1d;"
        onclick="return confirm('⚠️⚠️ ¿ELIMINAR PERMANENTEMENTE este requerimiento?\n\n❌ Esta acción NO se puede deshacer.\n❌ Se eliminarán TODOS los archivos.\n\n¿Confirmas?');">
    🗑️ Eliminar Permanentemente
</button>
            </div>
        </form>
    </div>
<?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px; color: #666;">
                        <h3>No hay requerimientos</h3>
                        <p><?php echo $es_admin ? 'No se han creado requerimientos aún.' : 'No has creado ningún requerimiento aún.'; ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>

    function fmtMiles(n, dec) {
        dec = (dec === undefined) ? 2 : dec;
        if (n === null || n === undefined || isNaN(parseFloat(n))) n = 0;
        return parseFloat(n).toLocaleString('en-US', {minimumFractionDigits: dec, maximumFractionDigits: dec});
    }
    function parseMiles(s) {
        if (typeof s === 'number') return s;
        return parseFloat(String(s).replace(/,/g, '')) || 0;
    }
    function initFmtInput(el) {
        if (!el || el.dataset.fmtInit) return;
        el.dataset.fmtInit = '1';
        el.addEventListener('blur', function() { var v=parseMiles(this.value); if(v>0) this.value=fmtMiles(v); });
        el.addEventListener('focus', function() { this.value=this.value.replace(/,/g,''); });
    }

          let cajaChicaDesbloqueada = false;
        const PASSWORD_CORRECTA = 'AdminL3on';

        // Agregar evento al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            // Formato de miles en campo monto
            initFmtInput(document.getElementById('monto'));

            const selectCaja = document.getElementById('tipo_caja');

            if (selectCaja) {
                selectCaja.addEventListener('change', function() {
                    if (this.value === 'chica') {
                        if (!cajaChicaDesbloqueada) {
                            // Solicitar contraseña
                            const password = prompt('🔐 Ingresa la contraseña de administrador para Caja Chica:');
                            
                            if (password === PASSWORD_CORRECTA) {
                                cajaChicaDesbloqueada = true;
                                alert('✅ Acceso concedido a Caja Chica');
                            } else {
                                // Volver a opción vacía
                                this.value = '';
                                alert('❌ Contraseña incorrecta. No tienes acceso a Caja Chica.');
                            }
                        }
                    }
                });
            }
        });
        
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        // Validación del formulario mejorada
        document.getElementById('requerimiento-form')?.addEventListener('submit', function(e) {
            // Quitar comas del monto antes de enviar al servidor
            const montoEl = document.getElementById('monto');
            if (montoEl) montoEl.value = montoEl.value.replace(/,/g, '');

            const archivosInput = document.getElementById('archivos');

              const selectCaja = document.getElementById('tipo_caja');
            
            // ========== VALIDAR CAJA CHICA ==========
            if (selectCaja.value === 'chica' && !cajaChicaDesbloqueada) {
                e.preventDefault();
                alert('❌ Debes desbloquear Caja Chica con la contraseña correcta');
                return;
            }
            // Validar archivos
            if (!archivosInput.files || archivosInput.files.length === 0) {
                e.preventDefault();
                alert('Es obligatorio adjuntar al menos un archivo.');
                archivosInput.focus();
                return;
            }
            
            // Validar tamaño y extensiones
            const maxSize = 10 * 1024 * 1024; // 10MB
            const allowedExt = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xls', 'xlsx'];
            
            for (let file of archivosInput.files) {
                if (file.size > maxSize) {
                    e.preventDefault();
                    alert(`El archivo "${file.name}" es muy grande (máximo 10MB)`);
                    return;
                }
                
                const extension = file.name.split('.').pop().toLowerCase();
                if (!allowedExt.includes(extension)) {
                    e.preventDefault();
                    alert(`Extensión "${extension}" no permitida para "${file.name}"`);
                    return;
                }
            }
        });
        
        // Mejora de archivo upload
        document.getElementById('archivos')?.addEventListener('change', function() {
            const fileUpload = this.closest('.file-upload');
            const text = fileUpload.querySelector('p');
            if (this.files.length > 0) {
                text.textContent = `${this.files.length} archivo(s) seleccionado(s)`;
                fileUpload.style.borderColor = '#10b981';
                fileUpload.style.background = '#f0f9f4';
            } else {
                text.textContent = 'Arrastra archivos aquí o haz clic para seleccionar';
                fileUpload.style.borderColor = '#e74c3c';
                fileUpload.style.background = '#fff5f5';
            }
        });
        function mostrarFiltro(tipo) {
    const filtroMes = document.getElementById('filtro-mes');
    const filtroPersonalizado = document.getElementById('filtro-personalizado');
    const btnMes = document.getElementById('btn-filtro-mes');
    const btnPersonalizado = document.getElementById('btn-filtro-personalizado');
    
    if (tipo === 'mes') {
        filtroMes.style.display = 'block';
        filtroPersonalizado.style.display = 'none';
        btnMes.style.background = 'linear-gradient(135deg, #E91E8C, #1e40af)';
        btnMes.style.color = 'white';
        btnPersonalizado.style.background = 'white';
        btnPersonalizado.style.color = '#E91E8C';
    } else {
        filtroMes.style.display = 'none';
        filtroPersonalizado.style.display = 'block';
        btnPersonalizado.style.background = 'linear-gradient(135deg, #E91E8C, #1e40af)';
        btnPersonalizado.style.color = 'white';
        btnMes.style.background = 'white';
        btnMes.style.color = '#E91E8C';
    }
}
// VALIDAR COMENTARIOS AL OBSERVAR/RECHAZAR
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const accion = e.submitter?.value;
        
        if (accion === 'observar' || accion === 'rechazar') {
            const comentariosField = this.querySelector('textarea[name="comentarios_admin"]');
            
            if (comentariosField && comentariosField.value.trim() === '') {
                e.preventDefault();
                alert('⚠️ Debes escribir comentarios obligatorios para ' + 
                      (accion === 'observar' ? 'observar' : 'rechazar') + 
                      ' el requerimiento');
                comentariosField.focus();
                comentariosField.style.border = '3px solid #ef4444';
                return false;
            }
        }
    });
});
function toggleSustentacion(id) {
    const panel = document.getElementById('panel-sustentacion-' + id);
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    if (panel.style.display === 'block') {
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}
function toggleHistorialSustentaciones(id) {
    const panel = document.getElementById('historial-sustentaciones-' + id);
    panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    if (panel.style.display === 'block') {
        panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function mostrarArchivosSeleccionados(input, id) {
    const lista = document.getElementById('lista-archivos-' + id);
    lista.innerHTML = '';
    if (input.files.length === 0) return;

    const titulo = document.createElement('div');
    titulo.style.cssText = 'font-weight:700; color:#5b21b6; margin-bottom:8px;';
    titulo.textContent = input.files.length + ' archivo(s) seleccionado(s):';
    lista.appendChild(titulo);

    Array.from(input.files).forEach(function(file) {
        const ext = file.name.split('.').pop().toLowerCase();
        const iconos = {pdf:'📕', doc:'📘', docx:'📘', xls:'📗', xlsx:'📗',
                        jpg:'🖼️', jpeg:'🖼️', png:'🖼️', ppt:'📙', pptx:'📙',
                        txt:'📄', zip:'🗜️'};
        const icono = iconos[ext] || '📎';
        const size = (file.size / 1024).toFixed(1);
        const color = file.size > 15728640 ? '#ef4444' : '#059669';

        const item = document.createElement('div');
        item.style.cssText = 'padding:6px 10px; background:white; border-radius:8px; margin-bottom:5px; border:1px solid #c4b5fd; display:flex; justify-content:space-between; align-items:center;';
        item.innerHTML = '<span>' + icono + ' ' + file.name + '</span>' +
                         '<span style="color:' + color + '; font-weight:700; font-size:0.85em;">' + size + ' KB</span>';
        lista.appendChild(item);
    });
}
    </script>
</body>
</html>

<?php
$conn->close();
?>