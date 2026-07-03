<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Iniciar sesión solo si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar permisos (solo una vez)
require_once 'verificar_permisos.php';

// Configuración de la zona horaria
date_default_timezone_set('America/Lima');

// Configuración de proyectos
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
    ],
    'Oficina' => [
        'nombre' => 'Oficina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_oficina',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_oficina'
    ]
];
// MÓDULO RH: obtener usuarios del sistema
$conn_rh_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');
$todos_usuarios_rh = [];
if (!$conn_rh_usuarios->connect_error) {
    $r = $conn_rh_usuarios->query("SELECT usuario FROM usuarios ORDER BY usuario ASC");
    while ($row = $r->fetch_assoc()) $todos_usuarios_rh[] = $row['usuario'];
    $conn_rh_usuarios->close();
}
// Configuración de Caja Chica (para caja personal)
$caja_chica_config = [
    'servidor' => 'localhost',
    'usuario' => 'u188616411_cajachicaa',
    'password' => 'Piero2007-',
    'bd' => 'u188616411_cajachicaa'
];
// Mapeo de usuarios del sistema a responsables
$mapeo_usuarios_responsables = [
    // Administradores
    'Max' => 'Max',
    'MAX' => 'MAX',
    'Yonson' => 'Yonson',
    'Leon' => 'Leon',
     'yonson' => 'yonson',

    
    // Marketing
    'Marketing' => 'Andre',
    'Marketing2' => 'Eleam', 
    'Marketing3' => 'Densy',
    'Marketing4' => 'Edwin',
    
    // Administrativo
    'Alicia' => 'Rocio',
    
    // Ventas/Asesores
    'Asesor1' => 'Jorge',
    'Asesor2' => 'Rafael',
    'Asesor3' => 'Albert',
];

// Usuarios administradores que pueden ver todos los egresos
// ========== VERIFICACIÓN POR ROLES ==========
function esRolAdmin($usuario) {
    $roles_admin = ['dueño', 'gerencia', 'administracion']; // ✅ AGREGADO
    
    $conn_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');
    
    if ($conn_usuarios->connect_error) {
        return false;
    }
    
    $stmt = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $rol = strtolower(trim($row['rol']));
        $stmt->close();
        $conn_usuarios->close();
        return in_array($rol, $roles_admin);
    }
    
    $stmt->close();
    $conn_usuarios->close();
    return false;
}
function obtenerUsuarioActual() {
    if (!isset($_SESSION['usuario'])) {
        header("Location: acceso.php");
        exit();
    }
    return $_SESSION['usuario'];
}

function obtenerResponsableUsuario($usuario, $mapeo) {
    // ✅ Prioridad 1: Nombre de responsable en sesión
    if (isset($_SESSION['responsable_nombre']) && !empty($_SESSION['responsable_nombre'])) {
        $resp = $_SESSION['responsable_nombre'];
        error_log("📝 Responsable de sesión (responsable_nombre): '$resp'");
        return $resp;
    }
    
    // ✅ Prioridad 2: Nombre de asesor en sesión
    if (isset($_SESSION['asesor_nombre']) && !empty($_SESSION['asesor_nombre'])) {
        $resp = $_SESSION['asesor_nombre'];
        error_log("📝 Responsable de sesión (asesor_nombre): '$resp'");
        return $resp;
    }
    
    // ✅ Prioridad 3: Mapeo de usuario
    if (isset($mapeo[$usuario])) {
        $resp = $mapeo[$usuario];
        error_log("📝 Responsable de mapeo: '$resp' para usuario '$usuario'");
        return $resp;
    }
    
    // ✅ Prioridad 4: Usuario actual (FALLBACK)
    error_log("📝 Usando usuario como responsable: '$usuario' (no se encontró mapeo)");
    return $usuario;
}

function esUsuarioAdmin($usuario, $admins = null) {
    return esRolAdmin($usuario);
}
// ========== FUNCIÓN PARA VERIFICAR SI PUEDE EXPORTAR EXCEL ==========
function puedeExportarExcel($usuario) {
    $roles_exportar = ['dueño', 'gerencia', 'administracion'];
    
    $conn_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');
    
    if ($conn_usuarios->connect_error) {
        return false;
    }
    
    $stmt = $conn_usuarios->prepare("SELECT rol FROM usuarios WHERE usuario = ?");
    $stmt->bind_param("s", $usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $rol = strtolower(trim($row['rol']));
        $stmt->close();
        $conn_usuarios->close();
        return in_array($rol, $roles_exportar);
    }
    
    $stmt->close();
    $conn_usuarios->close();
    return false;
}
// Obtener información del usuario actual
$usuario_actual = obtenerUsuarioActual();
$responsable_usuario = obtenerResponsableUsuario($usuario_actual, $mapeo_usuarios_responsables);
$es_admin = esRolAdmin($usuario_actual);// ========== OBTENER AMBOS SALDOS ==========
$puede_exportar = puedeExportarExcel($usuario_actual);

// ========== OBTENER AMBOS SALDOS ==========
if ($es_admin) {
    $proyectos = ['todos' => ['nombre' => '📊 TODOS LOS PROYECTOS']] + $proyectos;
}
$saldo_caja_personal = obtenerSaldoCajaPersonal($usuario_actual, $caja_chica_config);
$saldo_caja_chica_asignado = obtenerSaldoCajaChicaAsignado($usuario_actual, $caja_chica_config);

// ========== CONFIGURACIÓN DINÁMICA DE RESPONSABLES POR ROL ==========
// Función para obtener usuarios por rol(es) desde la base de datos
function obtenerUsuariosPorRoles($roles) {
    $usuarios = [];
    $conn_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');

    if (!$conn_usuarios->connect_error) {
        // Convertir array de roles a minúsculas para búsqueda
        $roles_lower = array_map('strtolower', $roles);
        $placeholders = implode(',', array_fill(0, count($roles_lower), '?'));

        $sql = "SELECT DISTINCT usuario FROM usuarios WHERE LOWER(TRIM(rol)) IN ($placeholders) ORDER BY usuario";
        $stmt = $conn_usuarios->prepare($sql);

        // Bind dinámico de parámetros
        $types = str_repeat('s', count($roles_lower));
        $stmt->bind_param($types, ...$roles_lower);

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row['usuario'];
        }

        $stmt->close();
        $conn_usuarios->close();
    }

    return $usuarios;
}

// ===== OBTENER USUARIOS POR CADA TIPO DE ROL =====
$usuarios_marketing = obtenerUsuariosPorRoles(['marketing']);
$usuarios_admin = obtenerUsuariosPorRoles(['administracion', 'administrativo']);
$usuarios_ventas = obtenerUsuariosPorRoles(['asesor', 'ventas']);
$usuarios_gerencia = obtenerUsuariosPorRoles(['gerencia', 'dueño', 'administracion']); // ✅ AGREGAR
// ===== CONFIGURAR RESPONSABLES POR CATEGORÍA =====
$responsables_por_categoria = [
    'Marketing' => array_unique(array_merge(
        $usuarios_marketing,
        $usuarios_gerencia // ✅ Ya incluye administracion si actualizaste arriba
    )),
    'Administrativo' => array_unique(array_merge(
        $usuarios_admin,
        $usuarios_gerencia
    )),
    'Ventas' => array_unique(array_merge(
        $usuarios_ventas,
        $usuarios_gerencia
    )),
    'Terreno' => $usuarios_gerencia, // ✅ Ahora incluye administracion
    'Proyectos' => $usuarios_gerencia, // ✅ Ahora incluye administracion
    'Otros' => array_unique(array_merge(
        $usuarios_marketing,
        $usuarios_admin,
        $usuarios_ventas,
        $usuarios_gerencia
    ))
];

// ===== LISTA COMPLETA DE TODOS LOS RESPONSABLES =====
$todos_responsables = array_unique(array_merge(
    $usuarios_marketing,
    $usuarios_admin,
    $usuarios_ventas,
    $usuarios_gerencia
));

// Ordenar alfabéticamente para mejor visualización
sort($todos_responsables);
foreach ($responsables_por_categoria as &$lista) {
    sort($lista);
}
unset($lista); // Limpiar referencia del bucle;

// Configuración de la zona horaria
date_default_timezone_set('America/Lima');
// ========== OBTENER PROVEEDORES DE LA BASE DE DATOS ==========
$proveedores_disponibles = [];
$conn_proveedores = new mysqli(
    $caja_chica_config['servidor'],
    $caja_chica_config['usuario'],
    $caja_chica_config['password'],
    $caja_chica_config['bd']
);

if (!$conn_proveedores->connect_error) {
    $sql_proveedores = "SELECT id, nombre_empresa, subcategoria FROM proveedores ORDER BY subcategoria, nombre_empresa";
    $result_proveedores = $conn_proveedores->query($sql_proveedores);
    
    if ($result_proveedores) {
        while ($prov = $result_proveedores->fetch_assoc()) {
            $proveedores_disponibles[] = $prov;
        }
    }
    $conn_proveedores->close();
}
// ========== FIN OBTENER PROVEEDORES ==========

// Crear directorio de uploads si no existe
$upload_dir = 'uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// DEFINICIÓN DE CATEGORÍAS PRINCIPALES Y SUBCATEGORÍAS
$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
        'color' => '#FF6B6B',
        'icon' => 'fas fa-bullhorn'
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Pasajes Administrativo'],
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
    'Otros' => [
        'subcategorias' => ['Otros'],
        'color' => '#95A5A6',
        'icon' => 'fas fa-ellipsis-h'
    ],
    'Oficina' => [
        'subcategorias' => ['Gastos Notariales', 'Planilla', 'Renta', 'Oficina', 'Pasajes Oficina', 'Servicio a Terceros', 'Adelanto de Sueldo'],
        'color' => '#607D8B',
        'icon' => 'fas fa-building'
    ]
];
// Función para filtrar categorías según el proyecto seleccionado
// Función para filtrar categorías según el proyecto seleccionado
function obtenerCategoriasPorProyecto($proyecto_key, $categorias_principales) {
    // Si el proyecto es "prueba" (Oficina), mostrar categorías de Oficina + Administrativo
    if ($proyecto_key === 'Oficina') {
        return [
            'Oficina' => [
                'subcategorias' => ['Gastos Notariales', 'Planilla', 'Renta', 'Oficina', 'Pasajes Oficina', 'Servicio a Terceros', 'Adelanto de Sueldo'],
                'color' => '#607D8B',
                'icon' => 'fas fa-building'
            ],
            'Administrativo' => [
    'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo', 'Gastos Legales', 'Arbitrarios', 'Suministros'],
    'color' => '#4ECDC4',
    'icon' => 'fas fa-briefcase'
],
            'Sunat' => [
                'subcategorias' => ['AFP-NETA', 'NPS-RENTA', 'NPS-ESSALUD'],
                'color' => '#dc3545',
                'icon' => 'fas fa-landmark'
            ]
        ];
    }
    
    // Para todos los demás proyectos, mostrar todas las categorías excepto Oficina
    $categorias_filtradas = $categorias_principales;
    
    // Remover la categoría Oficina para proyectos que no sean "prueba"
    if (isset($categorias_filtradas['Oficina'])) {
        unset($categorias_filtradas['Oficina']);
    }
    
    return $categorias_filtradas;
}
// Función para obtener conexión a base de datos específica
function getConexion($proyecto_key, $proyectos) {
    // Si es "todos", no hay conexión específica (se itera por cada proyecto)
    if ($proyecto_key === 'todos') {
        return false;
    }
    
    if (!isset($proyectos[$proyecto_key])) {
        return false;
    }
    
    $config = $proyectos[$proyecto_key];
    
    // Verificar que existan las claves necesarias
    if (!isset($config['servidor'], $config['usuario'], $config['password'], $config['bd'])) {
        return false;
    }
    
    $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
    
    if ($conn->connect_error) {
        error_log("Conexión fallida para {$config['nombre']}: " . $conn->connect_error);
        return false;
    }
    
    return $conn;
}

// Función para agregar la columna responsable si no existe
function verificarColumnResponsable($conn) {
    $result = $conn->query("SHOW COLUMNS FROM egresos LIKE 'responsable'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE egresos ADD COLUMN responsable VARCHAR(100) DEFAULT NULL");
    }
}
// Función para verificar y crear columnas de comprobante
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
        'destino_viaje' => "VARCHAR(255) DEFAULT NULL",
        'monto_viaje' => "DECIMAL(10,2) DEFAULT NULL",
        'fecha_salida' => "DATE DEFAULT NULL",
        'fecha_retorno' => "DATE DEFAULT NULL",
        'observaciones_viaje' => "TEXT DEFAULT NULL"
    ];
    
    foreach ($columnas as $columna => $tipo) {
        $result = $conn->query("SHOW COLUMNS FROM egresos LIKE '$columna'");
        if ($result->num_rows == 0) {
            $conn->query("ALTER TABLE egresos ADD COLUMN $columna $tipo");
        }
    }
}
function verificarColumnasColaboradores($conn) {
    $columnas = [
        'nombre_colaborador' => "VARCHAR(255) DEFAULT NULL",
        'dni_colaborador' => "VARCHAR(8) DEFAULT NULL",
        'puesto_cargo' => "VARCHAR(100) DEFAULT NULL",
        'forma_pago' => "VARCHAR(50) DEFAULT NULL",
        'mes_servicio' => "VARCHAR(20) DEFAULT NULL",
        'periodo_pago' => "VARCHAR(50) DEFAULT NULL",
        'concepto_recibo' => "VARCHAR(255) DEFAULT NULL"
    ];
    
    foreach ($columnas as $columna => $tipo) {
        $result = $conn->query("SHOW COLUMNS FROM egresos LIKE '$columna'");
        if ($result->num_rows == 0) {
            $conn->query("ALTER TABLE egresos ADD COLUMN $columna $tipo");
        }
    }
}
// Variables para mensajes
// Variables para mensajes
$mensaje = '';
$tipo = '';

// Capturar mensajes de redirección
if (isset($_GET['msg']) && isset($_GET['tipo'])) {
    $mensaje = $_GET['msg'];
    $tipo = $_GET['tipo'];
}

// ==================== MANEJO DE ELIMINACIÓN DE EGRESOS CON DEVOLUCIÓN ====================
if (isset($_POST['eliminar_egreso']) && $_POST['eliminar_egreso'] == '1' && 
    isset($_POST['egreso_id']) && !empty($_POST['egreso_id']) && 
    isset($_POST['proyecto']) && !empty($_POST['proyecto'])) {
    
    $egreso_id = intval($_POST['egreso_id']);
    $proyecto_key = $_POST['proyecto'];
    
    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn) {
        // Verificar que el egreso existe y obtener su información
        $stmt = $conn->prepare("SELECT id, responsable, monto, categoria, fecha, descripcion FROM egresos WHERE id = ?");
        $stmt->bind_param("i", $egreso_id);
        $stmt->execute();
        $result_egreso = $stmt->get_result();
        
        if ($egreso = $result_egreso->fetch_assoc()) {
            $puede_eliminar = false;
            
            // Verificar permisos de eliminación
            if ($es_admin) {
                $puede_eliminar = true;
                $motivo = "Eliminado por administrador";
            } elseif ($egreso['responsable'] == $responsable_usuario) {
                $puede_eliminar = true;
                $motivo = "Eliminado por el responsable";
            }
            
            if ($puede_eliminar) {
                // ========== DETERMINAR FUENTE DE DINERO ORIGINAL ==========
                $fuente_dinero = 'desconocida';
                
                // 1. Si la categoría es "Caja Chica" → fue con Caja Chica Asignada
                if ($egreso['categoria'] === 'Caja Chica') {
                    $fuente_dinero = 'caja_chica';
                }
                // 2. Si tiene categoría específica → verificar si existe en caja_personal o es Caja General
                else if (!empty($egreso['categoria'])) {
                    // Verificar si existe registro en caja_personal (fue con Caja Personal)
                    $conn_caja = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
                    if (!$conn_caja->connect_error) {
                        $stmt_check = $conn_caja->prepare("
                            SELECT id FROM caja_personal 
                            WHERE LOWER(responsable) = LOWER(?) 
                            AND ABS(monto + ?) < 0.01
                            AND detalle LIKE ?
                            ORDER BY fecha DESC LIMIT 1
                        ");
                        $monto_negativo = -abs($egreso['monto']);
                        $detalle_busqueda = "EGRESO: " . $egreso['categoria'] . "%";
                        $stmt_check->bind_param("sds", $egreso['responsable'], $monto_negativo, $detalle_busqueda);
                        $stmt_check->execute();
                        $result_check = $stmt_check->get_result();
                        
                        if ($result_check->num_rows > 0) {
                            $fuente_dinero = 'caja_personal';
                        } else {
                            // Si no está en caja_personal, es Caja General
                            $fuente_dinero = 'caja_general';
                        }
                        $stmt_check->close();
                        $conn_caja->close();
                    }
                }
                
                // ========== COMENZAR TRANSACCIÓN ==========
                $conn->begin_transaction();
                
                try {
                    // 1. Obtener y eliminar archivos asociados
                    $stmt_archivos = $conn->prepare("SELECT ruta_archivo FROM archivo_egresos WHERE egreso_id = ?");
                    $stmt_archivos->bind_param("i", $egreso_id);
                    $stmt_archivos->execute();
                    $result_archivos = $stmt_archivos->get_result();
                    
                    while ($archivo = $result_archivos->fetch_assoc()) {
                        if (file_exists($archivo['ruta_archivo'])) {
                            unlink($archivo['ruta_archivo']);
                        }
                    }
                    
                    // 2. Eliminar registros de archivos
                    $stmt_del_archivos = $conn->prepare("DELETE FROM archivo_egresos WHERE egreso_id = ?");
                    $stmt_del_archivos->bind_param("i", $egreso_id);
                    $stmt_del_archivos->execute();
                    
                    // 3. Eliminar el egreso
                    $stmt_del_egreso = $conn->prepare("DELETE FROM egresos WHERE id = ?");
                    $stmt_del_egreso->bind_param("i", $egreso_id);
                    $stmt_del_egreso->execute();
                    
                    // 4. DEVOLVER DINERO SEGÚN LA FUENTE ORIGINAL
                    $mensaje_devolucion = "";
                    
                    if ($fuente_dinero === 'caja_personal') {
    // ===== DEVOLVER A CAJA PERSONAL =====
    $conn_caja_personal = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
    if (!$conn_caja_personal->connect_error) {
        $fecha_actual = date('Y-m-d');
        $detalle_devolucion = "DEVOLUCIÓN POR ELIMINACIÓN: " . $egreso['categoria'] . " - " . substr($egreso['descripcion'], 0, 100);
        $proyecto_devolucion = 'Devolución egreso eliminado';
        
        // ✅ OBTENER EL USUARIO CORRECTO (no el nombre de responsable)
        // Buscar el usuario en la BD de usuarios
    $conn_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');
        $responsable_usuario_real = $egreso['responsable']; // Por defecto usar el del egreso
        
        if (!$conn_usuarios->connect_error) {
            // Buscar el usuario que corresponde a este responsable
            $stmt_usuario = $conn_usuarios->prepare("SELECT usuario FROM usuarios WHERE LOWER(usuario) LIKE LOWER(?) LIMIT 1");
            $busqueda_responsable = "%" . substr($egreso['responsable'], 0, 5) . "%"; // Buscar por los primeros caracteres
            $stmt_usuario->bind_param("s", $busqueda_responsable);
            $stmt_usuario->execute();
            $result_usuario = $stmt_usuario->get_result();
            
            if ($row_usuario = $result_usuario->fetch_assoc()) {
                $responsable_usuario_real = $row_usuario['usuario'];
                error_log("📝 Usuario encontrado para devolución: " . $responsable_usuario_real);
            }
            $stmt_usuario->close();
            $conn_usuarios->close();
        }
        
        // ✅ INSERTAR DEVOLUCIÓN CON EL USUARIO CORRECTO
        $stmt_devolucion = $conn_caja_personal->prepare("
            INSERT INTO caja_personal (fecha, responsable, monto, proyecto, detalle) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt_devolucion->bind_param("ssdss", $fecha_actual, $responsable_usuario_real, $egreso['monto'], $proyecto_devolucion, $detalle_devolucion);
        
        if ($stmt_devolucion->execute()) {
            $mensaje_devolucion = " | ✅ Monto devuelto a Caja Personal del usuario: " . $responsable_usuario_real;
            error_log("💰 DEVOLUCIÓN EXITOSA: S/ {$egreso['monto']} a caja_personal de '{$responsable_usuario_real}'");
        } else {
            error_log("❌ ERROR DEVOLUCIÓN: " . $stmt_devolucion->error);
        }
        $stmt_devolucion->close();
        $conn_caja_personal->close();
    }
}
                    elseif ($fuente_dinero === 'caja_chica') {
                        // ===== DEVOLVER A CAJA CHICA ASIGNADA =====
                        $conn_caja_chica = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
                        if (!$conn_caja_chica->connect_error) {
                            // Buscar la asignación más reciente del responsable
                            $stmt_asig = $conn_caja_chica->prepare("
                                SELECT id, saldo_pendiente, monto_gastado 
                                FROM asignaciones_responsables 
                                WHERE LOWER(responsable) = LOWER(?)
                                AND (estado = 'activo' OR estado = 'liquidado')
                                ORDER BY fecha DESC LIMIT 1
                            ");
                            $stmt_asig->bind_param("s", $egreso['responsable']);
                            $stmt_asig->execute();
                            $result_asig = $stmt_asig->get_result();
                            
                            if ($asig = $result_asig->fetch_assoc()) {
                                $nuevo_saldo = $asig['saldo_pendiente'] + $egreso['monto'];
                                $nuevo_gastado = $asig['monto_gastado'] - $egreso['monto'];
                                $nuevo_estado = ($nuevo_saldo > 0.01) ? 'activo' : 'liquidado';
                                
                                $stmt_update_asig = $conn_caja_chica->prepare("
                                    UPDATE asignaciones_responsables 
                                    SET saldo_pendiente = ?, 
                                        monto_gastado = ?,
                                        estado = ?
                                    WHERE id = ?
                                ");
                                $stmt_update_asig->bind_param("ddsi", $nuevo_saldo, $nuevo_gastado, $nuevo_estado, $asig['id']);
                                
                                if ($stmt_update_asig->execute()) {
                                    $mensaje_devolucion = " | ✅ Monto devuelto a Caja Chica Asignada.";
                                    
                                    // Eliminar detalle de gasto si existe
                                    $stmt_del_detalle = $conn_caja_chica->prepare("DELETE FROM detalle_gastos_asignacion WHERE egreso_id = ?");
                                    $stmt_del_detalle->bind_param("i", $egreso_id);
                                    $stmt_del_detalle->execute();
                                    $stmt_del_detalle->close();
                                }
                                $stmt_update_asig->close();
                            }
                            $stmt_asig->close();
                            $conn_caja_chica->close();
                        }
                    }
                    elseif ($fuente_dinero === 'caja_general') {
                        // ===== DEVOLVER A CAJA GENERAL =====
                        $conn_caja_general = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
                        if (!$conn_caja_general->connect_error) {
                            // Obtener saldo actual de Caja General
                            $sql_saldo_actual = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
                            $result_saldo = $conn_caja_general->query($sql_saldo_actual);
                            $saldo_anterior = 0;
                            if ($result_saldo && $result_saldo->num_rows > 0) {
                                $saldo_anterior = floatval($result_saldo->fetch_assoc()['saldo_nuevo']);
                            }
                            
                            $saldo_nuevo = $saldo_anterior + $egreso['monto'];
                            $concepto_devolucion = "DEVOLUCIÓN POR ELIMINACIÓN: " . $egreso['categoria'] . " - Egreso #" . $egreso_id;
                            $tipo_movimiento = 'Ingreso';
                            
                            $stmt_caja_general = $conn_caja_general->prepare("
                                INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario) 
                                VALUES (?, ?, ?, NULL, ?, ?, ?)
                            ");
                            $stmt_caja_general->bind_param("sssdds", $tipo_movimiento, $egreso['monto'], $concepto_devolucion, $saldo_anterior, $saldo_nuevo, $usuario_actual);
                            
                            if ($stmt_caja_general->execute()) {
                                $mensaje_devolucion = " | ✅ Monto devuelto a Caja General (S/ " . number_format($saldo_nuevo, 2) . ").";
                            }
                            $stmt_caja_general->close();
                            $conn_caja_general->close();
                        }
                    }
                    
                    // Confirmar transacción
                    $conn->commit();
                    
                    $mensaje = "✅ Egreso eliminado exitosamente. (Monto: " . formatoSoles($egreso['monto']) . " - " . $egreso['categoria'] . ")" . $mensaje_devolucion;
                    $tipo = "success";
                    
                    // Log de seguridad
                    error_log("EGRESO ELIMINADO CON DEVOLUCIÓN - Usuario: {$usuario_actual} - Responsable: {$responsable_usuario} - ID: {$egreso_id} - Monto: {$egreso['monto']} - Fuente: {$fuente_dinero} - Proyecto: {$proyecto_key}");
                    
                } catch (Exception $e) {
                    // Revertir transacción en caso de error
                    $conn->rollback();
                    $mensaje = "❌ Error al eliminar el egreso: " . $e->getMessage();
                    $tipo = "danger";
                }
                
                if (isset($stmt_archivos)) $stmt_archivos->close();
                if (isset($stmt_del_archivos)) $stmt_del_archivos->close();
                if (isset($stmt_del_egreso)) $stmt_del_egreso->close();
                
            } else {
                $mensaje = "⚠️ No tienes permisos para eliminar este egreso. Solo puedes eliminar tus propios registros.";
                $tipo = "warning";
            }
        } else {
            $mensaje = "⚠️ El egreso no existe o ya fue eliminado.";
            $tipo = "warning";
        }
        
        $stmt->close();
        $conn->close();
    }
}

// MANEJO DE ELIMINACIÓN DE ARCHIVOS
elseif (isset($_POST['eliminar_archivo']) && $_POST['eliminar_archivo'] == '1' && 
    isset($_POST['archivo_id']) && !empty($_POST['archivo_id']) && 
    isset($_POST['proyecto']) && !empty($_POST['proyecto'])) {
    
    $archivo_id = intval($_POST['archivo_id']);
    $proyecto_key = $_POST['proyecto'];
    
    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn) {
        // Verificar permisos sobre el archivo a través del egreso
        $stmt = $conn->prepare("
            SELECT a.*, e.responsable 
            FROM archivo_egresos a 
            INNER JOIN egresos e ON a.egreso_id = e.id 
            WHERE a.id = ?
        ");
        $stmt->bind_param("i", $archivo_id);
        $stmt->execute();
        $result_archivo = $stmt->get_result();
        
        if ($row = $result_archivo->fetch_assoc()) {
            $puede_eliminar = $es_admin || ($row['responsable'] == $responsable_usuario);
            
            if ($puede_eliminar) {
                $ruta_archivo = $row['ruta_archivo'];
                $nombre_original = $row['nombre_original'];
                
                // Eliminar el archivo físico si existe
                if (file_exists($ruta_archivo)) {
                    unlink($ruta_archivo);
                }
                
                // Eliminar el registro de la base de datos
                $stmt_delete = $conn->prepare("DELETE FROM archivo_egresos WHERE id = ?");
                $stmt_delete->bind_param("i", $archivo_id);
                
                if ($stmt_delete->execute()) {
                    $mensaje = "Archivo eliminado exitosamente.";
                    $tipo = "success";
                } else {
                    $mensaje = "Error al eliminar el archivo: " . $conn->error;
                    $tipo = "danger";
                }
                $stmt_delete->close();
            } else {
                $mensaje = "No tienes permisos para eliminar este archivo.";
                $tipo = "warning";
            }
        }
        $stmt->close();
        $conn->close();
    }
}
// MANEJO DE SUBIDA DE RH (actualiza estado_rh)
elseif (isset($_POST['subir_rh']) && $_POST['subir_rh'] == '1' &&
        isset($_POST['egreso_id']) && !empty($_POST['egreso_id']) &&
        isset($_POST['proyecto']) && !empty($_POST['proyecto'])) {

    $egreso_id = intval($_POST['egreso_id']);
    $proyecto_key = $_POST['proyecto'];

    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn && isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        $archivo = $_FILES['archivo'];
        $nombre_original = $archivo['name'];
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
        $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png'];

        if (in_array($extension, $extensiones_permitidas) && $archivo['size'] <= 10 * 1024 * 1024) {
            $nombre_archivo = 'rh_' . $egreso_id . '_' . time() . '.' . $extension;
            $ruta_destino = $upload_dir . $nombre_archivo;

            if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                // Actualizar columnas RH en egresos
                $stmt = $conn->prepare("UPDATE egresos SET 
                    archivo_rh = ?, 
                    nombre_original_rh = ?, 
                    fecha_subida_rh = NOW(), 
                    estado_rh = 'sustentado' 
                    WHERE id = ?");
                $stmt->bind_param("ssi", $nombre_archivo, $nombre_original, $egreso_id);
                $stmt->execute();
                $stmt->close();

                // También actualizar notificacion_rh si existe
                $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
                if (!$conn_notif->connect_error) {
                    $stmt_n = $conn_notif->prepare("UPDATE notificaciones_rh SET estado='sustentado', fecha_sustento=NOW() WHERE egreso_id=? AND proyecto_bd=?");
                    $stmt_n->bind_param("is", $egreso_id, $proyecto_key);
                    $stmt_n->execute();
                    $stmt_n->close();
                    $conn_notif->close();
                }

                $mensaje = "✅ RH subido y marcado como sustentado.";
                $tipo = "success";
            }
        }
    }
    if ($conn) $conn->close();
}
// MANEJO DE ELIMINACIÓN DE RH
elseif (isset($_POST['eliminar_rh']) && $_POST['eliminar_rh'] == '1' &&
        isset($_POST['egreso_id']) && !empty($_POST['egreso_id']) &&
        isset($_POST['proyecto']) && !empty($_POST['proyecto'])) {

    $egreso_id = intval($_POST['egreso_id']);
    $proyecto_key = $_POST['proyecto'];
    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn && $es_admin) {
        $stmt = $conn->prepare("SELECT archivo_rh FROM egresos WHERE id = ?");
        $stmt->bind_param("i", $egreso_id);
        $stmt->execute();
        $row_rh = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!empty($row_rh['archivo_rh'])) {
            $ruta_fisica = 'uploads/' . $row_rh['archivo_rh'];
            if (file_exists($ruta_fisica)) unlink($ruta_fisica);
        }
        $stmt2 = $conn->prepare("UPDATE egresos SET archivo_rh=NULL, nombre_original_rh=NULL, fecha_subida_rh=NULL, estado_rh='pendiente', observacion_rh=NULL WHERE id=?");
        $stmt2->bind_param("i", $egreso_id);
        $stmt2->execute();
        $stmt2->close();
        $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
        if (!$conn_notif->connect_error) {
            $stmt_n = $conn_notif->prepare("UPDATE notificaciones_rh SET estado='pendiente', fecha_sustento=NULL WHERE egreso_id=? AND proyecto_bd=?");
            $stmt_n->bind_param("is", $egreso_id, $proyecto_key);
            $stmt_n->execute(); $stmt_n->close();
            $conn_notif->close();
        }
        $conn->close();
        $mensaje = "✅ RH eliminado. El egreso vuelve a estado pendiente.";
        $tipo = "success";
    }
}
// MANEJO DE OBSERVACIÓN RH (GUARDAR OBSERVACIÓN Y CAMBIAR ESTADO)
elseif (isset($_POST['guardar_observacion_rh']) && $_POST['guardar_observacion_rh'] == '1' && $es_admin) {
    $egreso_id   = intval($_POST['egreso_id']);
    $proyecto_key = $_POST['proyecto'];
    $observacion  = trim($_POST['observacion_rh'] ?? '');
    $nuevo_estado = $_POST['estado_rh_nuevo'] ?? '';

    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn) {
        $set_parts   = ["observacion_rh = ?"];
        $bind_types  = "s";
        $bind_values = [$observacion];

        if (in_array($nuevo_estado, ['pendiente', 'sustentado', 'observado'])) {
            $set_parts[]   = "estado_rh = ?";
            $bind_types   .= "s";
            $bind_values[] = $nuevo_estado;

            $conn_notif = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
            if (!$conn_notif->connect_error) {
                $stn = $conn_notif->prepare("UPDATE notificaciones_rh SET estado=? WHERE egreso_id=? AND proyecto_bd=?");
                $stn->bind_param("sis", $nuevo_estado, $egreso_id, $proyecto_key);
                $stn->execute();
                $stn->close();
                $conn_notif->close();
            }
        }

        $bind_types   .= "i";
        $bind_values[] = $egreso_id;

        $sql_obs = "UPDATE egresos SET " . implode(", ", $set_parts) . " WHERE id = ?";
        $stmt = $conn->prepare($sql_obs);
        $stmt->bind_param($bind_types, ...$bind_values);
        $mensaje = $stmt->execute()
            ? "✅ Observación guardada correctamente."
            : "❌ Error al guardar: " . $stmt->error;
        $tipo = $stmt->execute() !== false ? "success" : "danger";
        $stmt->close();
        $conn->close();
    }
    header("Location: ?proyecto={$proyecto_key}&vista=lista&msg=" . urlencode($mensaje) . "&tipo=success");
    exit();
}
// MANEJO DE SUBIDA DE ARCHIVOS
elseif (isset($_POST['subir_archivo']) && $_POST['subir_archivo'] == '1' && 
        isset($_POST['egreso_id']) && !empty($_POST['egreso_id']) && 
        isset($_POST['proyecto']) && !empty($_POST['proyecto'])) {
    
    $egreso_id = intval($_POST['egreso_id']);
    $proyecto_key = $_POST['proyecto'];
    
    $conn = getConexion($proyecto_key, $proyectos);
    if ($conn && isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        
        // Verificar permisos sobre el egreso
        $stmt_perm = $conn->prepare("SELECT responsable FROM egresos WHERE id = ?");
        $stmt_perm->bind_param("i", $egreso_id);
        $stmt_perm->execute();
        $result_perm = $stmt_perm->get_result();
        
        if ($egreso_perm = $result_perm->fetch_assoc()) {
            $puede_subir = $es_admin || ($egreso_perm['responsable'] == $responsable_usuario);
            
            if ($puede_subir) {
                $archivo = $_FILES['archivo'];
                $nombre_original = $archivo['name'];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                
                $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
                
                if (in_array($extension, $extensiones_permitidas)) {
                    if ($archivo['size'] <= 10 * 1024 * 1024) {
                        $nombre_archivo = 'egreso_' . $egreso_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                        $ruta_destino = $upload_dir . $nombre_archivo;
                        
                        if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                            $stmt = $conn->prepare("INSERT INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("issssi", $egreso_id, $nombre_archivo, $nombre_original, $ruta_destino, $archivo['type'], $archivo['size']);
                            
                            if ($stmt->execute()) {
                                $mensaje = "Archivo subido exitosamente.";
                                $tipo = "success";
                            } else {
                                $mensaje = "Error al guardar la información del archivo: " . $conn->error;
                                $tipo = "danger";
                                unlink($ruta_destino);
                            }
                            $stmt->close();
                        }
                    } else {
                        $mensaje = "El archivo es demasiado grande. Máximo 10MB.";
                        $tipo = "danger";
                    }
                } else {
                    $mensaje = "Tipo de archivo no permitido.";
                    $tipo = "danger";
                }
            } else {
                $mensaje = "No tienes permisos para subir archivos a este egreso.";
                $tipo = "warning";
            }
        }
        $stmt_perm->close();
        $conn->close();
    }
    if (empty($mensaje)) {
        $mensaje = "⚠️ No se seleccionó ningún archivo o no se pudo procesar.";
        $tipo = "warning";
    }
    header("Location: ?proyecto={$proyecto_key}&vista=lista&msg=" . urlencode($mensaje) . "&tipo={$tipo}");
    exit();
}

// MANEJO DE REGISTRO DE NUEVOS EGRESOS (MODIFICADO CON CAJA CHICA + ARCHIVO)
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && 
        isset($_POST['fecha']) && !empty($_POST['fecha']) && 
        isset($_POST['monto']) && !empty($_POST['monto']) &&
        isset($_POST['proyecto']) && !empty($_POST['proyecto']) &&
        !isset($_POST['subir_archivo']) && !isset($_POST['eliminar_archivo']) && !isset($_POST['eliminar_egreso'])) {
    
    $fecha = $_POST['fecha'];
    $monto = floatval($_POST['monto']);
    $descripcion = $_POST['descripcion'] ?? '';
    $proyecto_key = $_POST['proyecto'];
    $fuente_dinero = $_POST['fuente_dinero'] ?? 'caja_personal';
    
    // Determinar responsable
if (!$es_admin) {
    $responsable = $responsable_usuario;
    error_log("👤 Usuario NO ADMIN - Responsable: '$responsable'");
} else {
    // ✅ ADMIN: SIEMPRE usar su propio responsable
    $responsable = $responsable_usuario;
    error_log("👑 Usuario ADMIN - Responsable: '$responsable'");
}

// ✅ VALIDACIÓN FINAL: Nunca permitir vacío
if (empty($responsable) || trim($responsable) === '') {
    $responsable = $usuario_actual; // Usar el usuario actual como último recurso
    error_log("⚠️ FALLBACK - Usando usuario actual: '$responsable'");
}

error_log("✅ RESPONSABLE FINAL CONFIRMADO: '$responsable'");
    
    // ===== LÓGICA SEGÚN FUENTE DE DINERO =====
    
if ($fuente_dinero == 'caja_personal') {
    if (!isset($_POST['categoria']) || empty($_POST['categoria'])) {
        $mensaje = "❌ Debes seleccionar una categoría para registros de Caja Personal.";
        $tipo = "danger";
    } else {
        $categoria = $_POST['categoria'];
        
        // ✅✅ DETERMINAR RESPONSABLE - USAR SIEMPRE EL DEL USUARIO
        $responsable_bd = $responsable_usuario;
        
        // Si por alguna razón está vacío, usar usuario actual
        if (empty($responsable_bd)) {
            $responsable_bd = $usuario_actual;
        }
        
        // ✅ LIMPIAR Y VALIDAR
        $responsable_bd = strtoupper(trim($responsable_bd));
        
        if (empty($responsable_bd)) {
            error_log("❌ ERROR CRÍTICO: Responsable vacío antes de insertar");
            $mensaje = "❌ Error: No se pudo determinar el responsable";
            $tipo = "danger";
        } else {
             if (empty($responsable_bd) || trim($responsable_bd) === '' || $responsable_bd === '0') {
                $responsable_bd = strtoupper($usuario_actual);
                error_log("⚠️ FALLBACK ACTIVADO - Usando: '$responsable_bd'");
            }
            
            error_log("====== RESPONSABLE CONFIRMADO ======");
            error_log("Responsable final: '$responsable_bd'");
            error_log("====================================");
            // ✅ DETERMINAR USUARIO PARA CAJA_PERSONAL (login)
            $responsable_caja = '';
            if (isset($_SESSION['usuario']) && !empty($_SESSION['usuario'])) {
                $responsable_caja = strtoupper(trim($_SESSION['usuario']));
            } else {
                $responsable_caja = strtoupper(trim($usuario_actual));
            }
            
            error_log("====== DATOS DE RESPONSABLE ======");
            error_log("Responsable para BD egresos: '$responsable_bd'");
            error_log("Responsable para caja_personal: '$responsable_caja'");
            error_log("==================================");
            
            $detalle_caja = "EGRESO: " . $categoria . " - " . substr($descripcion, 0, 100);
            $caja_personal_config = [
                'servidor' => 'localhost',
                'usuario' => 'u188616411_cajachicaa',
                'password' => 'Piero2007-',
                'bd' => 'u188616411_cajachicaa'
            ];
            
            // ✅ DESCONTAR DE CAJA PERSONAL
            $resultado_caja = descontarDeCajaPersonal($responsable_caja, $monto, $detalle_caja, $caja_personal_config);
            
            if (!$resultado_caja['success']) {
                $mensaje = "❌ " . $resultado_caja['error'];
                $tipo = "danger";
            } else {
                $conn = getConexion($proyecto_key, $proyectos);
                if ($conn) {
                    verificarColumnResponsable($conn);
                    verificarColumnasComprobante($conn);
                    verificarColumnasColaboradores($conn);

                    $tipo_comprobante = !empty($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : NULL;
                    $serie_comprobante = !empty($_POST['serie_comprobante']) ? $_POST['serie_comprobante'] : NULL;
                    $numero_comprobante = !empty($_POST['numero_comprobante']) ? $_POST['numero_comprobante'] : NULL;
                    $ruc_proveedor = !empty($_POST['ruc_proveedor']) ? $_POST['ruc_proveedor'] : NULL;
                    $razon_social = !empty($_POST['razon_social']) ? $_POST['razon_social'] : NULL;
                    $tipo_compra = !empty($_POST['tipo_compra']) ? $_POST['tipo_compra'] : NULL;
                    $detalles_proveedor = !empty($_POST['detalles_proveedor']) ? $_POST['detalles_proveedor'] : NULL;
                    $motivo_viaje = !empty($_POST['motivo_viaje']) ? $_POST['motivo_viaje'] : NULL;
                    $destino_viaje = !empty($_POST['destino_viaje']) ? $_POST['destino_viaje'] : NULL;
                    $monto_viaje = !empty($_POST['monto_viaje']) ? floatval($_POST['monto_viaje']) : NULL;
                    $fecha_salida = !empty($_POST['fecha_salida']) ? $_POST['fecha_salida'] : NULL;
                    $fecha_retorno = !empty($_POST['fecha_retorno']) ? $_POST['fecha_retorno'] : NULL;
                    $observaciones_viaje = !empty($_POST['observaciones_viaje']) ? $_POST['observaciones_viaje'] : NULL;

                    $result_column = $conn->query("SHOW COLUMNS FROM egresos LIKE 'proveedor_id'");
                    if ($result_column->num_rows == 0) {
                        $conn->query("ALTER TABLE egresos ADD COLUMN proveedor_id INT DEFAULT NULL");
                    }

                    $proveedor_id = !empty($_POST['proveedor_id']) ? intval($_POST['proveedor_id']) : NULL;

                    error_log("====== INSERCIÓN EN EGRESOS ======");
                    error_log("Proyecto: " . $proyecto_key);
                    error_log("Responsable: '$responsable_bd'");
                    error_log("Tipo dato: " . gettype($responsable_bd));
                    error_log("Longitud: " . strlen($responsable_bd));
                    error_log("Categoría: '$categoria'");
                    error_log("Monto: $monto");
                    error_log("===================================");
                     $responsable_bd = trim(strval($responsable_bd));
                    
                    if (empty($responsable_bd)) {
                        error_log("❌❌ CRÍTICO: Responsable vacío - ABORTANDO");
                        $mensaje = "❌ Error: Responsable no válido";
                        $tipo = "danger";
                        $conn->close();
                        // No continuar con la inserción
                    } else {
                    // ✅✅ INSERTAR CON RESPONSABLE
                    $stmt = $conn->prepare("INSERT INTO egresos (
                        fecha, categoria, monto, descripcion, responsable, proveedor_id, 
                        tipo_comprobante, serie_comprobante, numero_comprobante, ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
                        motivo_viaje, destino_viaje, monto_viaje, fecha_salida, fecha_retorno, observaciones_viaje, registrado_por
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                    if (!$stmt) {
                        error_log("❌ ERROR PREPARE: " . $conn->error);
                        $mensaje = "❌ Error al preparar consulta: " . $conn->error;
                        $tipo = "danger";
                    } else {
                        // ✅✅ BIND CON RESPONSABLE_BD
                       $bind_result = $stmt->bind_param("ssdssisssssssssdssss",
                            $fecha, $categoria, $monto, $descripcion, $responsable_bd, $proveedor_id, 
                            $tipo_comprobante, $serie_comprobante, $numero_comprobante, $ruc_proveedor, $razon_social, $tipo_compra, $detalles_proveedor,
                            $motivo_viaje, $destino_viaje, $monto_viaje, $fecha_salida, $fecha_retorno, $observaciones_viaje, $usuario_actual
                        );
                        
                        if (!$bind_result) {
                            error_log("❌ ERROR BIND_PARAM: " . $stmt->error);
                        }
                        
                        if ($stmt->execute()) {
                            $egreso_id = $conn->insert_id;
                            // MÓDULO RH: si el tipo de comprobante es Recibo, crear notificación
$tipo_comp_rh   = $_POST['tipo_comprobante'] ?? '';
$usuario_rh     = trim($_POST['usuario_responsable_rh'] ?? '');
if ($tipo_comp_rh === 'Recibo' && !empty($usuario_rh)) {
    // Agregar columnas RH si no existen
    foreach (['usuario_responsable_rh VARCHAR(100) DEFAULT NULL',
              'archivo_rh VARCHAR(500) DEFAULT NULL',
              'nombre_original_rh VARCHAR(300) DEFAULT NULL',
              'fecha_subida_rh DATETIME DEFAULT NULL',
              "estado_rh ENUM('pendiente','sustentado','observado') DEFAULT NULL",
              'observacion_rh TEXT DEFAULT NULL'] as $col_def) {
        $col_name = explode(' ', $col_def)[0];
        $chk = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col_name'");
        if ($chk && $chk->num_rows === 0)
            $conn->query("ALTER TABLE egresos ADD COLUMN $col_def");
    }
    // Marcar egreso como pendiente de sustento
    $stmt_rh = $conn->prepare("UPDATE egresos SET usuario_responsable_rh=?, estado_rh='pendiente' WHERE id=?");
    $stmt_rh->bind_param('si', $usuario_rh, $egreso_id);
    $stmt_rh->execute(); $stmt_rh->close();
    // Crear notificación en tabla central
    $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
    if (!$conn_notif->connect_error) {
        $conn_notif->set_charset('utf8mb4');
        $conn_notif->query("CREATE TABLE IF NOT EXISTS notificaciones_rh (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_destino VARCHAR(100) NOT NULL,
            proyecto_bd VARCHAR(50) NOT NULL,
            egreso_id INT NOT NULL,
            categoria VARCHAR(150) DEFAULT NULL,
            monto DECIMAL(10,2) DEFAULT NULL,
            descripcion TEXT DEFAULT NULL,
            creado_por VARCHAR(100) DEFAULT NULL,
            fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            estado ENUM('pendiente','sustentado','observado') NOT NULL DEFAULT 'pendiente',
            fecha_lectura DATETIME DEFAULT NULL,
            fecha_sustento DATETIME DEFAULT NULL,
            INDEX idx_ud (usuario_destino, estado)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt_n = $conn_notif->prepare("INSERT INTO notificaciones_rh
            (usuario_destino,proyecto_bd,egreso_id,categoria,monto,descripcion,creado_por)
            VALUES (?,?,?,?,?,?,?)");
        $cat_rh = $categoria ?? '';
        $desc_rh = $descripcion ?? '';
        $stmt_n->bind_param('ssisdss', $usuario_rh, $proyecto_key, $egreso_id,
            $cat_rh, $monto, $desc_rh, $usuario_actual);
        $stmt_n->execute(); $stmt_n->close();
        $conn_notif->close();
        $mensaje .= " | 🔔 Notificación enviada a <strong>$usuario_rh</strong> para sustentar RH.";
    }
}
                            
                            // ✅ VERIFICAR INMEDIATAMENTE
                            $stmt_verify = $conn->prepare("SELECT id, responsable FROM egresos WHERE id = ?");
                            $stmt_verify->bind_param("i", $egreso_id);
                            $stmt_verify->execute();
                            $result_verify = $stmt_verify->get_result();
                            
                            if ($row_verify = $result_verify->fetch_assoc()) {
                                error_log("✅ VERIFICADO - ID: " . $row_verify['id'] . " | Responsable: '" . $row_verify['responsable'] . "'");
                                
                                if (empty($row_verify['responsable']) || $row_verify['responsable'] == '0') {
                                    error_log("❌❌ ERROR: Responsable se guardó vacío/cero en BD");
                                }
                            } else {
                                error_log("❌ No se pudo verificar el registro insertado");
                            }
                            $stmt_verify->close();
                            
                            // Manejar archivo si existe
                            if (isset($_FILES['archivo_nuevo']) && $_FILES['archivo_nuevo']['error'] == 0) {
                                $archivo = $_FILES['archivo_nuevo'];
                                $nombre_original = $archivo['name'];
                                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                                $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
                                
                                if (in_array($extension, $extensiones_permitidas) && $archivo['size'] <= 10 * 1024 * 1024) {
                                    $nombre_archivo = 'egreso_' . $egreso_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                                    $ruta_destino = $upload_dir . $nombre_archivo;
                                    
                                    if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                                        $stmt_archivo = $conn->prepare("INSERT INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?, ?, ?, ?, ?, ?)");
                                        $stmt_archivo->bind_param("issssi", $egreso_id, $nombre_archivo, $nombre_original, $ruta_destino, $archivo['type'], $archivo['size']);
                                        $stmt_archivo->execute();
                                        $stmt_archivo->close();
                                    }
                                }
                            }
                            
                            $mensaje = "✅ Egreso registrado con Caja Personal. Saldo anterior: S/ " . number_format($resultado_caja['saldo_anterior'], 2) . " | Nuevo saldo: S/ " . number_format($resultado_caja['saldo_nuevo'], 2);
                            $tipo = "success";
                            
                            header("Location: ?proyecto=" . $proyecto_key . "&vista=lista&msg=" . urlencode($mensaje) . "&tipo=success");
                            exit();
                        } else {
                            error_log("❌ ERROR EXECUTE: " . $stmt->error);
                            $mensaje = "❌ Error al guardar: " . $stmt->error;
                            $tipo = "danger";
                        }
                        $stmt->close();
                    }
                    }
                    $conn->close();
                } else {
                    error_log("❌ No se pudo conectar a la BD del proyecto");
                    $mensaje = "❌ Error de conexión";
                    $tipo = "danger";
                }
            }
        }
    }
}
elseif ($fuente_dinero == 'caja_chica') {
    // ===== CAJA CHICA: AHORA REQUIERE CATEGORÍA IGUAL QUE CAJA PERSONAL =====
    
    if (!isset($_POST['categoria']) || empty($_POST['categoria'])) {
        $mensaje = "❌ Debes seleccionar una categoría para registros de Caja Chica.";
        $tipo = "danger";
    } else {
        $categoria = $_POST['categoria'];
        
        $conn = getConexion($proyecto_key, $proyectos);
        if ($conn) {
            verificarColumnResponsable($conn);
            verificarColumnasComprobante($conn);
            verificarColumnasColaboradores($conn);

            $tipo_comprobante = !empty($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : NULL;
            $serie_comprobante = !empty($_POST['serie_comprobante']) ? $_POST['serie_comprobante'] : NULL;
            $numero_comprobante = !empty($_POST['numero_comprobante']) ? $_POST['numero_comprobante'] : NULL;
            $ruc_proveedor = !empty($_POST['ruc_proveedor']) ? $_POST['ruc_proveedor'] : NULL;
            $razon_social = !empty($_POST['razon_social']) ? $_POST['razon_social'] : NULL;
            $tipo_compra = !empty($_POST['tipo_compra']) ? $_POST['tipo_compra'] : NULL;
            $detalles_proveedor = !empty($_POST['detalles_proveedor']) ? $_POST['detalles_proveedor'] : NULL;
            $motivo_viaje = !empty($_POST['motivo_viaje']) ? $_POST['motivo_viaje'] : NULL;
            $destino_viaje = !empty($_POST['destino_viaje']) ? $_POST['destino_viaje'] : NULL;
            $monto_viaje = !empty($_POST['monto_viaje']) ? floatval($_POST['monto_viaje']) : NULL;
            $fecha_salida = !empty($_POST['fecha_salida']) ? $_POST['fecha_salida'] : NULL;
            $fecha_retorno = !empty($_POST['fecha_retorno']) ? $_POST['fecha_retorno'] : NULL;
            $observaciones_viaje = !empty($_POST['observaciones_viaje']) ? $_POST['observaciones_viaje'] : NULL;

            $result_column = $conn->query("SHOW COLUMNS FROM egresos LIKE 'proveedor_id'");
            if ($result_column->num_rows == 0) {
                $conn->query("ALTER TABLE egresos ADD COLUMN proveedor_id INT DEFAULT NULL");
            }

            $proveedor_id = !empty($_POST['proveedor_id']) ? intval($_POST['proveedor_id']) : NULL;
            
            $stmt = $conn->prepare("INSERT INTO egresos (
                fecha, categoria, monto, descripcion, responsable, proveedor_id, 
                tipo_comprobante, serie_comprobante, numero_comprobante, ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
                motivo_viaje, destino_viaje, monto_viaje, fecha_salida, fecha_retorno, observaciones_viaje, registrado_por
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->bind_param("ssdssisssssssssdssss",
                $fecha, $categoria, $monto, $descripcion, $responsable, $proveedor_id, 
                $tipo_comprobante, $serie_comprobante, $numero_comprobante, $ruc_proveedor, $razon_social, $tipo_compra, $detalles_proveedor,
                $motivo_viaje, $destino_viaje, $monto_viaje, $fecha_salida, $fecha_retorno, $observaciones_viaje, $usuario_actual
            );
        
        if ($stmt->execute()) {
            $egreso_id = $conn->insert_id;
            // MÓDULO RH: si el tipo de comprobante es Recibo, crear notificación
$tipo_comp_rh   = $_POST['tipo_comprobante'] ?? '';
$usuario_rh     = trim($_POST['usuario_responsable_rh'] ?? '');
if ($tipo_comp_rh === 'Recibo' && !empty($usuario_rh)) {
    // Agregar columnas RH si no existen
    foreach (['usuario_responsable_rh VARCHAR(100) DEFAULT NULL',
              'archivo_rh VARCHAR(500) DEFAULT NULL',
              'nombre_original_rh VARCHAR(300) DEFAULT NULL',
              'fecha_subida_rh DATETIME DEFAULT NULL',
              "estado_rh ENUM('pendiente','sustentado','observado') DEFAULT NULL",
              'observacion_rh TEXT DEFAULT NULL'] as $col_def) {
        $col_name = explode(' ', $col_def)[0];
        $chk = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col_name'");
        if ($chk && $chk->num_rows === 0)
            $conn->query("ALTER TABLE egresos ADD COLUMN $col_def");
    }
    // Marcar egreso como pendiente de sustento
    $stmt_rh = $conn->prepare("UPDATE egresos SET usuario_responsable_rh=?, estado_rh='pendiente' WHERE id=?");
    $stmt_rh->bind_param('si', $usuario_rh, $egreso_id);
    $stmt_rh->execute(); $stmt_rh->close();
    // Crear notificación en tabla central
    $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
    if (!$conn_notif->connect_error) {
        $conn_notif->set_charset('utf8mb4');
        $conn_notif->query("CREATE TABLE IF NOT EXISTS notificaciones_rh (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_destino VARCHAR(100) NOT NULL,
            proyecto_bd VARCHAR(50) NOT NULL,
            egreso_id INT NOT NULL,
            categoria VARCHAR(150) DEFAULT NULL,
            monto DECIMAL(10,2) DEFAULT NULL,
            descripcion TEXT DEFAULT NULL,
            creado_por VARCHAR(100) DEFAULT NULL,
            fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            estado ENUM('pendiente','sustentado','observado') NOT NULL DEFAULT 'pendiente',
            fecha_lectura DATETIME DEFAULT NULL,
            fecha_sustento DATETIME DEFAULT NULL,
            INDEX idx_ud (usuario_destino, estado)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $stmt_n = $conn_notif->prepare("INSERT INTO notificaciones_rh
            (usuario_destino,proyecto_bd,egreso_id,categoria,monto,descripcion,creado_por)
            VALUES (?,?,?,?,?,?,?)");
        $cat_rh = $categoria ?? '';
        $desc_rh = $descripcion ?? '';
        $stmt_n->bind_param('ssisdss', $usuario_rh, $proyecto_key, $egreso_id,
            $cat_rh, $monto, $desc_rh, $usuario_actual);
        $stmt_n->execute(); $stmt_n->close();
        $conn_notif->close();
        $mensaje .= " | 🔔 Notificación enviada a <strong>$usuario_rh</strong> para sustentar RH.";
    }
}
            // Variables para archivo
            $nombre_archivo_guardado = null;
            $ruta_archivo_guardada = null;
            
            // ===== MANEJAR ARCHIVO SI SE SUBIÓ =====
            if (isset($_FILES['archivo_nuevo']) && $_FILES['archivo_nuevo']['error'] == 0) {
                $archivo = $_FILES['archivo_nuevo'];
                $nombre_original = $archivo['name'];
                $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                
                $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
                
                if (in_array($extension, $extensiones_permitidas)) {
                    if ($archivo['size'] <= 10 * 1024 * 1024) {
                        $nombre_archivo_guardado = 'egreso_' . $egreso_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                        $ruta_archivo_guardada = $upload_dir . $nombre_archivo_guardado;
                        
                        if (move_uploaded_file($archivo['tmp_name'], $ruta_archivo_guardada)) {
                            $stmt_archivo = $conn->prepare("INSERT INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt_archivo->bind_param("issssi", $egreso_id, $nombre_archivo_guardado, $nombre_original, $ruta_archivo_guardada, $archivo['type'], $archivo['size']);
                            $stmt_archivo->execute();
                            $stmt_archivo->close();
                        }
                    }
                }
            }
            
            // Registrar uso de Caja Chica
            $resultado_caja_chica = registrarUsoCajaChica(
                $responsable, 
                $monto, 
                $proyectos[$proyecto_key]['nombre'], 
                $descripcion, 
                $egreso_id, 
                $proyecto_key, 
                $caja_chica_config
            );
// ✅ VINCULAR ARCHIVO A SISTEMA DE CAJA CHICA (SOLO SI USARON CAJA CHICA)
if ($resultado_caja_chica['success'] && !empty($nombre_archivo_guardado)) {
    $conn_caja_chica = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
    
    if (!$conn_caja_chica->connect_error) {
        // Buscar el movimiento recién creado en la tabla movimientos de caja chica
        $stmt_actualizar = $conn_caja_chica->prepare("
            UPDATE movimientos 
            SET archivo = ?
            WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
            AND fecha = ?
            AND ABS(monto - ?) < 0.01
            AND (archivo IS NULL OR archivo = '')
            ORDER BY fecha_creacion DESC 
            LIMIT 1
        ");
        $stmt_actualizar->bind_param("sssd", $nombre_archivo_guardado, $responsable, $fecha, $monto);
        
        if ($stmt_actualizar->execute()) {
            if ($stmt_actualizar->affected_rows > 0) {
                error_log("✅ ARCHIVO VINCULADO A CAJA CHICA: " . $nombre_archivo_guardado . " para " . $responsable);
            } else {
                error_log("⚠️ NO SE ACTUALIZÓ NINGÚN REGISTRO - Responsable: " . $responsable . " | Fecha: " . $fecha . " | Monto: " . $monto);
                
                // SEGUNDA BÚSQUEDA MÁS FLEXIBLE (sin condición de archivo vacío)
                $stmt_actualizar2 = $conn_caja_chica->prepare("
                    UPDATE movimientos 
                    SET archivo = ?
                    WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
                    AND fecha = ?
                    AND ABS(monto - ?) < 0.01
                    ORDER BY fecha_creacion DESC 
                    LIMIT 1
                ");
                $stmt_actualizar2->bind_param("sssd", $nombre_archivo_guardado, $responsable, $fecha, $monto);
                
                if ($stmt_actualizar2->execute() && $stmt_actualizar2->affected_rows > 0) {
                    error_log("✅ ARCHIVO ACTUALIZADO EN SEGUNDA BÚSQUEDA");
                } else {
                    error_log("❌ TAMPOCO SE ENCONTRÓ EN SEGUNDA BÚSQUEDA");
                }
                $stmt_actualizar2->close();
            }
        } else {
            error_log("❌ ERROR AL VINCULAR ARCHIVO: " . $stmt_actualizar->error);
        }
        
        $stmt_actualizar->close();
        $conn_caja_chica->close();
    }
}
                
                if ($resultado_caja_chica['success']) {
                    $mensaje = "✅ Egreso registrado con Caja Chica asignada. " . $resultado_caja_chica['mensaje'] . 
                               " Saldo asignación: S/ " . number_format($resultado_caja_chica['saldo_asignacion_nuevo'], 2);
                    $tipo = "success";
                    
                    // REDIRIGIR PARA EVITAR DUPLICACIÓN
                    header("Location: ?proyecto=" . $proyecto_key . "&vista=lista&msg=" . urlencode($mensaje) . "&tipo=success");
                    exit();
                } else {
                    // Revertir egreso si falla
                    $conn->query("DELETE FROM egresos WHERE id = $egreso_id");
                    $mensaje = "❌ " . $resultado_caja_chica['error'];
                    $tipo = "danger";
                }
            } else {
                $mensaje = "❌ Error: " . $conn->error;
                $tipo = "danger";
            }
            $stmt->close();
            $conn->close();
        }
    }}
elseif ($fuente_dinero == 'caja_general') {
        // ===== CAJA GENERAL: SOLO PARA ADMINISTRADORES =====
        
        if (!$es_admin) {
            $error = "❌ Solo administradores pueden usar Caja General.";
        } else {
            // Requiere categoría
            if (!isset($_POST['categoria']) || empty($_POST['categoria'])) {
                $error = "❌ Debes seleccionar una categoría para Caja General.";
            } else {
                $categoria = $_POST['categoria'];
                
                $conn = getConexion($proyecto_key, $proyectos);
                if ($conn) {
                    verificarColumnResponsable($conn);
                    verificarColumnasComprobante($conn);
                    verificarColumnasColaboradores($conn);

$tipo_comprobante = !empty($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : NULL;
$serie_comprobante = !empty($_POST['serie_comprobante']) ? $_POST['serie_comprobante'] : NULL;
$numero_comprobante = !empty($_POST['numero_comprobante']) ? $_POST['numero_comprobante'] : NULL;
$ruc_proveedor = !empty($_POST['ruc_proveedor']) ? $_POST['ruc_proveedor'] : NULL;
$razon_social = !empty($_POST['razon_social']) ? $_POST['razon_social'] : NULL;
$tipo_compra = !empty($_POST['tipo_compra']) ? $_POST['tipo_compra'] : NULL;
$detalles_proveedor = !empty($_POST['detalles_proveedor']) ? $_POST['detalles_proveedor'] : NULL;
$motivo_viaje = !empty($_POST['motivo_viaje']) ? $_POST['motivo_viaje'] : NULL;
$destino_viaje = !empty($_POST['destino_viaje']) ? $_POST['destino_viaje'] : NULL;
$monto_viaje = !empty($_POST['monto_viaje']) ? floatval($_POST['monto_viaje']) : NULL;
$fecha_salida = !empty($_POST['fecha_salida']) ? $_POST['fecha_salida'] : NULL;
$fecha_retorno = !empty($_POST['fecha_retorno']) ? $_POST['fecha_retorno'] : NULL;
$observaciones_viaje = !empty($_POST['observaciones_viaje']) ? $_POST['observaciones_viaje'] : NULL;

                    $result_column = $conn->query("SHOW COLUMNS FROM egresos LIKE 'proveedor_id'");
                    if ($result_column->num_rows == 0) {
                        $conn->query("ALTER TABLE egresos ADD COLUMN proveedor_id INT DEFAULT NULL");
                    }
                    
                    $proveedor_id = !empty($_POST['proveedor_id']) ? intval($_POST['proveedor_id']) : NULL;
                    
                    if ($proveedor_id) {
                        $stmt = $conn->prepare("INSERT INTO egresos (fecha, categoria, monto, descripcion, responsable, proveedor_id) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("ssdssi", $fecha, $categoria, $monto, $descripcion, $responsable, $proveedor_id);
                    } else {
$stmt = $conn->prepare("INSERT INTO egresos (
    fecha, categoria, monto, descripcion, responsable, 
    tipo_comprobante, serie_comprobante, numero_comprobante, ruc_proveedor, razon_social, tipo_compra, detalles_proveedor,
    motivo_viaje, destino_viaje, monto_viaje, fecha_salida, fecha_retorno, observaciones_viaje
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("ssdssssssssssssdss", 
    $fecha, $categoria, $monto, $descripcion, $responsable, 
    $tipo_comprobante, $serie_comprobante, $numero_comprobante, $ruc_proveedor, $razon_social, $tipo_compra, $detalles_proveedor,
    $motivo_viaje, $destino_viaje, $monto_viaje, $fecha_salida, $fecha_retorno, $observaciones_viaje
);
                    }
                    
                    if ($stmt->execute()) {
                        $egreso_id = $conn->insert_id;

                        // MÓDULO RH
                        $tipo_comp_rh = $_POST['tipo_comprobante'] ?? '';
                        $usuario_rh = trim($_POST['usuario_responsable_rh'] ?? '');
                        if ($tipo_comp_rh === 'Recibo' && !empty($usuario_rh)) {
                            foreach (['usuario_responsable_rh VARCHAR(100) DEFAULT NULL',
                                      'archivo_rh VARCHAR(500) DEFAULT NULL',
                                      'nombre_original_rh VARCHAR(300) DEFAULT NULL',
                                      'fecha_subida_rh DATETIME DEFAULT NULL',
                                      "estado_rh ENUM('pendiente','sustentado','observado') DEFAULT NULL",
                                      'observacion_rh TEXT DEFAULT NULL'] as $col_def) {
                                $col_name = explode(' ', $col_def)[0];
                                $chk = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col_name'");
                                if ($chk && $chk->num_rows === 0)
                                    $conn->query("ALTER TABLE egresos ADD COLUMN $col_def");
                            }
                            $stmt_rh = $conn->prepare("UPDATE egresos SET usuario_responsable_rh=?, estado_rh='pendiente' WHERE id=?");
                            $stmt_rh->bind_param('si', $usuario_rh, $egreso_id);
                            $stmt_rh->execute(); $stmt_rh->close();
                            $conn_notif = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
                            if (!$conn_notif->connect_error) {
                                $conn_notif->set_charset('utf8mb4');
                                $conn_notif->query("CREATE TABLE IF NOT EXISTS notificaciones_rh (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    usuario_destino VARCHAR(100) NOT NULL,
                                    proyecto_bd VARCHAR(50) NOT NULL,
                                    egreso_id INT NOT NULL,
                                    categoria VARCHAR(150) DEFAULT NULL,
                                    monto DECIMAL(10,2) DEFAULT NULL,
                                    descripcion TEXT DEFAULT NULL,
                                    creado_por VARCHAR(100) DEFAULT NULL,
                                    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
                                    estado ENUM('pendiente','sustentado','observado') NOT NULL DEFAULT 'pendiente',
                                    fecha_lectura DATETIME DEFAULT NULL,
                                    fecha_sustento DATETIME DEFAULT NULL,
                                    INDEX idx_ud (usuario_destino, estado)
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                $stmt_n = $conn_notif->prepare("INSERT INTO notificaciones_rh
                                    (usuario_destino,proyecto_bd,egreso_id,categoria,monto,descripcion,creado_por)
                                    VALUES (?,?,?,?,?,?,?)");
                                $cat_rh = $categoria ?? '';
                                $desc_rh = $descripcion ?? '';
                                $stmt_n->bind_param('ssisdss', $usuario_rh, $proyecto_key, $egreso_id,
                                    $cat_rh, $monto, $desc_rh, $usuario_actual);
                                $stmt_n->execute(); $stmt_n->close();
                                $conn_notif->close();
                                $mensaje .= " | 🔔 Notificación enviada a <strong>$usuario_rh</strong> para sustentar RH.";
                            }
                        }

                        // MÓDULO BOLETA
                        $usuario_boleta = trim($_POST['usuario_responsable_boleta'] ?? '');
                        if ($tipo_comp_rh === 'Boleta de Pago' && !empty($usuario_boleta)) {
                            foreach (['usuario_responsable_boleta VARCHAR(100) DEFAULT NULL',
                                      'archivo_rh VARCHAR(500) DEFAULT NULL',
'nombre_original_rh VARCHAR(300) DEFAULT NULL',
'fecha_subida_rh DATETIME DEFAULT NULL',
"estado_rh ENUM('pendiente','sustentado','observado') DEFAULT NULL",
'observacion_rh TEXT DEFAULT NULL'] as $col_def) {
                                $col_name = explode(' ', $col_def)[0];
                                $chk = $conn->query("SHOW COLUMNS FROM egresos LIKE '$col_name'");
                                if ($chk && $chk->num_rows === 0)
                                    $conn->query("ALTER TABLE egresos ADD COLUMN $col_def");
                            }
$stmt_boleta = $conn->prepare("UPDATE egresos SET usuario_responsable_rh=?, estado_rh='pendiente' WHERE id=?");
                            $stmt_boleta->bind_param('si', $usuario_boleta, $egreso_id);
                            $stmt_boleta->execute(); $stmt_boleta->close();
                            $conn_notif_b = new mysqli('localhost','u188616411_cajachicaa','Piero2007-','u188616411_cajachicaa');
                            if (!$conn_notif_b->connect_error) {
                                $conn_notif_b->set_charset('utf8mb4');
                                $conn_notif_b->query("CREATE TABLE IF NOT EXISTS notificaciones_rh (
                                    id INT AUTO_INCREMENT PRIMARY KEY,
                                    usuario_destino VARCHAR(100) NOT NULL,
                                    proyecto_bd VARCHAR(50) NOT NULL,
                                    egreso_id INT NOT NULL,
                                    categoria VARCHAR(150) DEFAULT NULL,
                                    monto DECIMAL(10,2) DEFAULT NULL,
                                    descripcion TEXT DEFAULT NULL,
                                    creado_por VARCHAR(100) DEFAULT NULL,
                                    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
                                    estado ENUM('pendiente','sustentado','observado') NOT NULL DEFAULT 'pendiente',
                                    fecha_lectura DATETIME DEFAULT NULL,
                                    fecha_sustento DATETIME DEFAULT NULL,
                                    INDEX idx_ud (usuario_destino, estado)
                                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                                $stmt_nb = $conn_notif_b->prepare("INSERT INTO notificaciones_rh
                                    (usuario_destino,proyecto_bd,egreso_id,categoria,monto,descripcion,creado_por)
                                    VALUES (?,?,?,?,?,?,?)");
                                $cat_b = $categoria ?? '';
                                $desc_b = $descripcion ?? '';
                                $stmt_nb->bind_param('ssisdss', $usuario_boleta, $proyecto_key, $egreso_id,
                                    $cat_b, $monto, $desc_b, $usuario_actual);
                                $stmt_nb->execute(); $stmt_nb->close();
                                $conn_notif_b->close();
                                $mensaje .= " | 🔔 Notificación de Boleta enviada a <strong>$usuario_boleta</strong>.";
                            }
                        }

                        // Manejar archivo si existe
                        if (isset($_FILES['archivo_nuevo']) && $_FILES['archivo_nuevo']['error'] == 0) {
                            $archivo = $_FILES['archivo_nuevo'];
                            $nombre_original = $archivo['name'];
                            $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
                            $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
                            
                            if (in_array($extension, $extensiones_permitidas) && $archivo['size'] <= 10 * 1024 * 1024) {
                                $nombre_archivo = 'egreso_' . $egreso_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                                $ruta_destino = $upload_dir . $nombre_archivo;
                                
                                if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                                    $stmt_archivo = $conn->prepare("INSERT INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?, ?, ?, ?, ?, ?)");
                                    $stmt_archivo->bind_param("issssi", $egreso_id, $nombre_archivo, $nombre_original, $ruta_destino, $archivo['type'], $archivo['size']);
                                    $stmt_archivo->execute();
                                    $stmt_archivo->close();
                                }
                            }
                        }
                        
                        // DESCONTAR DE CAJA GENERAL
                        $conn_caja_general = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
                        
                        if (!$conn_caja_general->connect_error) {
                            $sql_saldo = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
                            $result_saldo = $conn_caja_general->query($sql_saldo);
                            $saldo_anterior = 0;
                            if ($result_saldo && $result_saldo->num_rows > 0) {
                                $saldo_anterior = floatval($result_saldo->fetch_assoc()['saldo_nuevo']);
                            }
                            
                            if ($saldo_anterior >= $monto) {
                                $saldo_nuevo = $saldo_anterior - $monto;
                                $concepto = "EGRESO: " . $categoria . " - " . substr($descripcion, 0, 100);
                                $tipo = 'Egreso';
                                
                                $stmt_caja = $conn_caja_general->prepare("INSERT INTO caja_general (tipo, monto, concepto, requerimiento_id, saldo_anterior, saldo_nuevo, usuario) VALUES (?, ?, ?, NULL, ?, ?, ?)");
                                $stmt_caja->bind_param("sssdds", $tipo, $monto, $concepto, $saldo_anterior, $saldo_nuevo, $usuario_actual);
                                
                                if ($stmt_caja->execute()) {
                                    $mensaje = "✅ Egreso registrado con Caja General. Saldo anterior: S/ " . number_format($saldo_anterior, 2) . " | Nuevo saldo: S/ " . number_format($saldo_nuevo, 2);
                                    $tipo = "success";
                                    
                                    header("Location: ?proyecto=" . $proyecto_key . "&vista=lista&msg=" . urlencode($mensaje) . "&tipo=success");
                                    exit();
                                } else {
                                    $error = "❌ Error al actualizar Caja General";
                                }
                                $stmt_caja->close();
                            } else {
                                $error = "❌ Saldo insuficiente en Caja General. Disponible: S/ " . number_format($saldo_anterior, 2);
                            }
                        }
                        $conn_caja_general->close();

                    } // cierra if($stmt->execute())
                    $stmt->close();
                    $conn->close();
                }
            }
        }
    }

}
// Obtener proyecto seleccionado y filtros
$proyecto_default = array_key_first($proyectos);
$proyecto_seleccionado = isset($_GET['proyecto']) ? $_GET['proyecto'] : $proyecto_default;
if (!isset($proyectos[$proyecto_seleccionado])) {
    $proyecto_seleccionado = $proyecto_default;
}
$responsable_filtro = isset($_GET['responsable']) ? $_GET['responsable'] : '';
$vista = isset($_GET['vista']) ? $_GET['vista'] : 'lista';
// ========== NUEVOS FILTROS DE FECHA ==========
$filtro_fecha = isset($_GET['filtro_fecha']) ? $_GET['filtro_fecha'] : 'mes';
$fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';

$fecha_inicio = '';
$fecha_fin = date('Y-m-d');

switch ($filtro_fecha) {
    case 'dia':
        $fecha_inicio = date('Y-m-d');
        break;
    case 'semana':
        $fecha_inicio = date('Y-m-d', strtotime('-7 days'));
        break;
    case 'mes':
        $fecha_inicio = date('Y-m-d', strtotime('-30 days'));
        break;
    case 'personalizado':
        $fecha_inicio = !empty($fecha_desde) ? $fecha_desde : date('Y-m-d', strtotime('-30 days'));
        $fecha_fin = !empty($fecha_hasta) ? $fecha_hasta : date('Y-m-d');
        break;
    default:
        $fecha_inicio = date('Y-m-d', strtotime('-30 days'));
}

// Para "todos", no hay conexión individual
$conn_actual = ($proyecto_seleccionado !== 'todos') ? getConexion($proyecto_seleccionado, $proyectos) : null;

// Obtener categorías filtradas según el proyecto
$categorias_para_proyecto = obtenerCategoriasPorProyecto($proyecto_seleccionado, $categorias_principales);

if ($proyecto_seleccionado === 'Oficina') {
    // ✅ PARA OFICINA: TODOS LOS USUARIOS DISPONIBLES
    $responsables_por_categoria_proyecto = [
        'Oficina' => $todos_responsables
    ];
} else {
    $responsables_por_categoria_proyecto = $responsables_por_categoria;
}

// Verificar columna responsable en proyecto actual
// Verificar columna responsable en proyecto actual (excepto para "todos")
if ($conn_actual && $proyecto_seleccionado !== 'todos') {
    verificarColumnResponsable($conn_actual);
    verificarColumnasComprobante($conn_actual);
    
    // ✅ VERIFICAR COLUMNA registrado_por
    $result_reg = $conn_actual->query("SHOW COLUMNS FROM egresos LIKE 'registrado_por'");
    if ($result_reg->num_rows == 0) {
        $conn_actual->query("ALTER TABLE egresos ADD COLUMN registrado_por VARCHAR(100) DEFAULT NULL");
        error_log("✅ Columna 'registrado_por' agregada");
    }
}
// NUEVA LÓGICA DE FILTROS: Aplicar restricciones según tipo de usuario
// NUEVA LÓGICA DE FILTROS: Aplicar restricciones según tipo de usuario
$where_conditions = [];

// Función auxiliar para escapar strings sin conexión
function escapar_sql($string) {
    return str_replace(["'", "\\"], ["''", "\\\\"], $string);
}

// Si no es admin, solo mostrar sus propios egresos
if (!$es_admin && $responsable_usuario) {
    $where_conditions[] = "responsable = '" . escapar_sql($responsable_usuario) . "'";
}

// Filtro adicional por responsable (solo disponible para admins)
if (!empty($responsable_filtro) && $es_admin) {
    if (!$es_admin) {
        $where_conditions = [];
    }
    $where_conditions[] = "responsable = '" . escapar_sql($responsable_filtro) . "'";
}
// Filtro de rango de fechas
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where_conditions[] = "fecha BETWEEN '" . escapar_sql($fecha_inicio) . "' AND '" . escapar_sql($fecha_fin) . "'";
}
$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Obtener egresos del proyecto seleccionado con filtros
// ========== OBTENER EGRESOS (CON SOPORTE PARA "TODOS") ==========
// ========== OBTENER EGRESOS (CON SOPORTE PARA "TODOS") ==========
$egresos = [];
$total_general = 0;
$estadisticas_responsables = [];

if ($proyecto_seleccionado == 'todos' && $es_admin) {
    foreach ($proyectos as $key => $config) {
        if ($key == 'todos') continue;
        
        $conn_temp = getConexion($key, $proyectos);
        if ($conn_temp) {
            $sql_temp = "SELECT e.*, COUNT(a.id) as total_archivos, '{$config['nombre']}' as proyecto_nombre, '$key' as proyecto_bd
                        FROM egresos e 
                        LEFT JOIN archivo_egresos a ON e.id = a.egreso_id 
                        $where_clause
                        GROUP BY e.id 
                        ORDER BY e.fecha DESC";
            
            $result_temp = $conn_temp->query($sql_temp);
            if ($result_temp) {
                while ($row = $result_temp->fetch_assoc()) {
                    $egresos[] = $row;
                }
            }
            
            $sql_total_temp = "SELECT SUM(monto) as total FROM egresos $where_clause";
            $result_total_temp = $conn_temp->query($sql_total_temp);
            if ($result_total_temp) {
                $row_total_temp = $result_total_temp->fetch_assoc();
                $total_general += floatval($row_total_temp['total'] ?? 0);
            }
            
            $conn_temp->close();
        }
    }
    
    usort($egresos, function($a, $b) {
        return strtotime($b['fecha']) - strtotime($a['fecha']);
    });
    
    $stats_temp = [];
    foreach ($egresos as $egreso) {
        $resp = $egreso['responsable'] ?? 'Sin responsable';
        if (!isset($stats_temp[$resp])) {
            $stats_temp[$resp] = [
                'responsable' => $resp,
                'total_egresos' => 0,
                'total_gastado' => 0,
                'primer_gasto' => $egreso['fecha'],
                'ultimo_gasto' => $egreso['fecha']
            ];
        }
        $stats_temp[$resp]['total_egresos']++;
        $stats_temp[$resp]['total_gastado'] += $egreso['monto'];
        if ($egreso['fecha'] < $stats_temp[$resp]['primer_gasto']) {
            $stats_temp[$resp]['primer_gasto'] = $egreso['fecha'];
        }
        if ($egreso['fecha'] > $stats_temp[$resp]['ultimo_gasto']) {
            $stats_temp[$resp]['ultimo_gasto'] = $egreso['fecha'];
        }
    }
    
    foreach ($stats_temp as $stat) {
        $stat['promedio_gasto'] = $stat['total_gastado'] / $stat['total_egresos'];
        $estadisticas_responsables[] = $stat;
    }
    
    usort($estadisticas_responsables, function($a, $b) {
        return $b['total_gastado'] - $a['total_gastado'];
    });
    
} else if ($conn_actual) {
    $sql = "SELECT e.*, COUNT(a.id) as total_archivos, '$proyecto_seleccionado' as proyecto_bd
            FROM egresos e 
            LEFT JOIN archivo_egresos a ON e.id = a.egreso_id 
            $where_clause
            GROUP BY e.id 
            ORDER BY e.fecha DESC";
    $result = $conn_actual->query($sql);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $egresos[] = $row;
        }
    }
    
    $sql_total = "SELECT SUM(monto) as total FROM egresos $where_clause";
    $result_total = $conn_actual->query($sql_total);
    if ($result_total) {
        $row_total = $result_total->fetch_assoc();
        $total_general = $row_total['total'] ?? 0;
    }
    
    $stats_where = "WHERE responsable IS NOT NULL AND responsable != ''";
    if (!$es_admin && $responsable_usuario) {
        $stats_where .= " AND responsable = '" . mysqli_real_escape_string($conn_actual, $responsable_usuario) . "'";
    }
    // Filtro de fecha para estadísticas
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $stats_where .= " AND fecha BETWEEN '" . mysqli_real_escape_string($conn_actual, $fecha_inicio) . "' AND '" . mysqli_real_escape_string($conn_actual, $fecha_fin) . "'";
}
    $sql_stats = "SELECT 
                    responsable, 
                    COUNT(*) as total_egresos, 
                    SUM(monto) as total_gastado,
                    AVG(monto) as promedio_gasto,
                    MIN(fecha) as primer_gasto,
                    MAX(fecha) as ultimo_gasto
                  FROM egresos 
                  $stats_where 
                  GROUP BY responsable 
                  ORDER BY total_gastado DESC";
    $result_stats = $conn_actual->query($sql_stats);
    
    if ($result_stats) {
        while ($row = $result_stats->fetch_assoc()) {
            $estadisticas_responsables[] = $row;
        }
    }
}


function obtenerArchivosEgreso($conn, $egreso_id, $proyecto_bd = null) {
    global $proyectos;
    $cerrar_conexion_temporal = false;
    
    if (!$conn && $proyecto_bd) {
        $conn = getConexion($proyecto_bd, $proyectos);
        if (!$conn) {
            return new class {
                public function fetch_assoc() { return false; }
            };
        }
        $cerrar_conexion_temporal = true;
    }
    
    if (!$conn) {
        return new class {
            public function fetch_assoc() { return false; }
        };
    }
    
    try {
        $sql = "SELECT * FROM archivo_egresos WHERE egreso_id = ? ORDER BY fecha_subida DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $egreso_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $archivos_array = [];
        while ($row = $result->fetch_assoc()) {
            $archivos_array[] = $row;
        }
        
        $stmt->close();
        if ($cerrar_conexion_temporal) {
            $conn->close();
        }
        
        return new class($archivos_array) {
            private $data;
            private $position = 0;
            
            public function __construct($data) {
                $this->data = $data;
            }
            
            public function fetch_assoc() {
                if ($this->position < count($this->data)) {
                    return $this->data[$this->position++];
                }
                return false;
            }
        };
        
    } catch (Exception $e) {
        if ($cerrar_conexion_temporal && $conn) {
            $conn->close();
        }
        return new class {
            public function fetch_assoc() { return false; }
        };
    }
}
// Función para formatear montos
function formatoSoles($monto) {
    return 'S/. ' . number_format($monto, 2);
}
// ========== FUNCIONES PARA CAJA PERSONAL ==========
function obtenerSaldoCajaPersonal($responsable, $caja_config) {
    try {
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            error_log("Error conexión caja personal: " . $conn_caja->connect_error);
            return 0.00;
        }
        
        $conn_caja->set_charset("utf8mb4");
        
        // ✅ BUSCAR POR USUARIO (no por nombre)
        // El responsable puede venir como "PIERO ASESOR" pero en BD está como "pieroase"
        
        // Primero intentar obtener el usuario desde la sesión
        $usuario_buscar = $responsable;
        
        if (isset($_SESSION['usuario'])) {
            $usuario_buscar = $_SESSION['usuario'];
            error_log("🔍 Buscando saldo para usuario de sesión: " . $usuario_buscar);
        } else {
            error_log("🔍 Buscando saldo para responsable: " . $responsable);
        }
        
        $stmt = $conn_caja->prepare("
            SELECT SUM(monto) as saldo_total 
            FROM caja_personal 
            WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
        ");
        
        $stmt->bind_param("s", $usuario_buscar);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $saldo = floatval($row['saldo_total'] ?? 0);
            error_log("✅ Saldo encontrado para '$usuario_buscar': S/ " . number_format($saldo, 2));
            $stmt->close();
            $conn_caja->close();
            return $saldo;
        }
        
        error_log("⚠️ No se encontró saldo para '$usuario_buscar'");
        $stmt->close();
        $conn_caja->close();
        return 0.00;
        
    } catch (Exception $e) {
        error_log("Error obtener saldo caja personal: " . $e->getMessage());
        return 0.00;
    }
}

function descontarDeCajaPersonal($responsable, $monto, $descripcion, $caja_config) {
    try {
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            return ['success' => false, 'error' => 'Error de conexión'];
        }
        
        $conn_caja->set_charset("utf8mb4");
        
        // ✅ USAR EL USUARIO DE SESIÓN (no el nombre de responsable)
        $usuario_buscar = $_SESSION['usuario'] ?? $responsable;
        
        error_log("🔍 Descontando para usuario: '$usuario_buscar' (responsable original: '$responsable')");
        
        // Obtener saldo actual
        $stmt = $conn_caja->prepare("
            SELECT SUM(monto) as saldo_total 
            FROM caja_personal 
            WHERE LOWER(TRIM(responsable)) = LOWER(TRIM(?))
        ");
        $stmt->bind_param("s", $usuario_buscar);
        $stmt->execute();
        $result = $stmt->get_result();
        $saldo_actual = floatval($result->fetch_assoc()['saldo_total'] ?? 0);
        $stmt->close();
        
        error_log("💰 Saldo encontrado: S/ " . number_format($saldo_actual, 2) . " | Intentando descontar: S/ " . number_format($monto, 2));
        
        if ($saldo_actual < $monto) {
            $conn_caja->close();
            return [
                'success' => false, 
                'error' => 'Saldo insuficiente. Disponible: S/ ' . number_format($saldo_actual, 2) . ' (Usuario: ' . $usuario_buscar . ')'
            ];
        }
        
        // Registrar egreso como monto negativo
        $monto_negativo = -abs($monto);
        $fecha = date('Y-m-d');
        $proyecto = 'Egreso personal';
        
        // ✅ INSERTAR CON EL USUARIO DE SESIÓN
        $stmt = $conn_caja->prepare("
            INSERT INTO caja_personal (fecha, responsable, monto, proyecto, detalle) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param("ssdss", $fecha, $usuario_buscar, $monto_negativo, $proyecto, $descripcion);
        
        if ($stmt->execute()) {
            $nuevo_saldo = $saldo_actual - $monto;
            error_log("✅ Egreso registrado exitosamente. Nuevo saldo: S/ " . number_format($nuevo_saldo, 2));
            $stmt->close();
            $conn_caja->close();
            
            return [
                'success' => true,
                'saldo_anterior' => $saldo_actual,
                'saldo_nuevo' => $nuevo_saldo
            ];
        } else {
            $error = $stmt->error;
            error_log("❌ Error al insertar: " . $error);
            $stmt->close();
            $conn_caja->close();
            return ['success' => false, 'error' => $error];
        }
        
    } catch (Exception $e) {
        error_log("❌ Excepción: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
// ========== FIN FUNCIONES CAJA PERSONAL ==========
// ========== FUNCIONES NUEVAS PARA CAJA CHICA ASIGNADA ==========

// Obtener saldo de ASIGNACIONES de Caja Chica (NUEVA FUENTE - NO TOCA caja_personal)
function obtenerSaldoCajaChicaAsignado($responsable, $caja_config) {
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
        
        // Solo lee de asignaciones_responsables (NO de caja_personal)
        $stmt = $conn_caja->prepare("
            SELECT COALESCE(SUM(saldo_pendiente), 0) as saldo_disponible
            FROM asignaciones_responsables 
            WHERE LOWER(responsable) = LOWER(?)
            AND estado = 'activo'
        ");
        $stmt->bind_param("s", $responsable);
        $stmt->execute();
        $result = $stmt->get_result();
        $saldo = floatval($result->fetch_assoc()['saldo_disponible'] ?? 0);
        
        $stmt->close();
        $conn_caja->close();
        return $saldo;
        
    } catch (Exception $e) {
        error_log("Error obtener saldo caja chica asignado: " . $e->getMessage());
        return 0.00;
    }
}

// NOTA: La función obtenerSaldoCajaPersonal() YA EXISTE en tu código original
// y lee de la tabla caja_personal (requerimientos aprobados)
// NO TOCAR ESA FUNCIÓN

function registrarUsoCajaChica($responsable, $monto, $proyecto, $descripcion, $egreso_id, $proyecto_key, $caja_config) {
    try {
        $conn_caja = new mysqli(
            $caja_config['servidor'],
            $caja_config['usuario'],
            $caja_config['password'],
            $caja_config['bd']
        );
        
        if ($conn_caja->connect_error) {
            return ['success' => false, 'error' => 'Error de conexión'];
        }
        
        $conn_caja->begin_transaction();
        
        // 1. Buscar asignación activa con saldo suficiente
        $stmt = $conn_caja->prepare("
            SELECT id, saldo_pendiente 
            FROM asignaciones_responsables 
            WHERE LOWER(responsable) = LOWER(?)
            AND saldo_pendiente >= ?
            AND estado = 'activo'
            ORDER BY fecha ASC
            LIMIT 1
        ");
        $stmt->bind_param("sd", $responsable, $monto);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($asignacion = $result->fetch_assoc()) {
            $asignacion_id = $asignacion['id'];
            $saldo_asignacion_anterior = $asignacion['saldo_pendiente'];
            $nuevo_saldo_asignacion = $saldo_asignacion_anterior - $monto;
            $nuevo_estado = ($nuevo_saldo_asignacion <= 0.01) ? 'liquidado' : 'activo';
            
            // 2. Actualizar saldo de asignación (SOLO ESTO - NO TOCAR caja_personal)
            $stmt_update = $conn_caja->prepare("
                UPDATE asignaciones_responsables 
                SET monto_gastado = monto_gastado + ?,
                    saldo_pendiente = ?,
                    estado = ?
                WHERE id = ?
            ");
            $stmt_update->bind_param("ddsi", $monto, $nuevo_saldo_asignacion, $nuevo_estado, $asignacion_id);
            $stmt_update->execute();
            
            // 3. Registrar el detalle del gasto con comprobante (SOLO PARA CONTROL)
            $fecha_gasto = date('Y-m-d');
            $stmt_detalle = $conn_caja->prepare("
                INSERT INTO detalle_gastos_asignacion 
                (asignacion_id, egreso_id, proyecto_bd, fecha_gasto, monto, descripcion)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt_detalle->bind_param("iissds", $asignacion_id, $egreso_id, $proyecto_key, $fecha_gasto, $monto, $descripcion);
            $stmt_detalle->execute();
            
            $conn_caja->commit();
            
            return [
                'success' => true,
                'saldo_asignacion_anterior' => $saldo_asignacion_anterior,
                'saldo_asignacion_nuevo' => $nuevo_saldo_asignacion,
                'mensaje' => "Gasto registrado con Caja Chica. Se vinculó el comprobante."
            ];
            
        } else {
            $conn_caja->rollback();
            return ['success' => false, 'error' => 'No tienes saldo suficiente en asignaciones de Caja Chica'];
        }
        
    } catch (Exception $e) {
        if (isset($conn_caja)) $conn_caja->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
// ========== FIN FUNCIONES CAJA CHICA ASIGNADA ==========
// Función para formatear tamaño de archivo
function formatearTamano($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}

// Función para obtener categoría principal de una subcategoría
function obtenerCategoriaPrincipal($subcategoria, $categorias_principales) {
    foreach ($categorias_principales as $principal => $info) {
        if (in_array($subcategoria, $info['subcategorias'])) {
            return $principal;
        }
        if ($subcategoria == $principal) {
            return $principal;
        }
    }
    return 'Otros';
}

// Función para obtener color del avatar según responsable
function getAvatarColor($nombre) {
    $colores = [
        'Eleam' => '#FF6B6B',
        'Andre' => '#4ECDC4', 
        'Edwin' => '#45B7D1',
        'Densy' => '#FFA07A',
        'Rocio' => '#FF69B4',
        'Jorge' => '#98D8C8',
        'Rafael' => '#FFD93D',
        'Albert' => '#9B59B6',
        'Max' => '#6BCF7F',
        'MAX' => '#6BCF7F',
        'Yonson' => '#8B4789',
        'Leon' => '#8B4789'
    ];
    return $colores[$nombre] ?? '#95A5A6';
}

// Función para verificar si un usuario puede eliminar un egreso
function puedeEliminarEgreso($egreso, $usuario_actual, $responsable_usuario, $es_admin) {
    if ($es_admin) {
        return true; // Los administradores pueden eliminar cualquier egreso
    }
    
    if ($egreso['responsable'] == $responsable_usuario) {
        return true; // Los usuarios pueden eliminar sus propios egresos
    }
    
    return false;
}

// Manejo de descarga de archivos
if (isset($_GET['descargar']) && isset($_GET['archivo_id']) && isset($_GET['proyecto'])) {
    $archivo_id = intval($_GET['archivo_id']);
    $proyecto_key = $_GET['proyecto'];
    
    $conn_desc = getConexion($proyecto_key, $proyectos);
    if ($conn_desc) {
        $sql = "SELECT * FROM archivo_egresos WHERE id = ?";
        $stmt = $conn_desc->prepare($sql);
        $stmt->bind_param("i", $archivo_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($archivo = $result->fetch_assoc()) {
            $file_path = $archivo['ruta_archivo'];
            
            if (file_exists($file_path)) {
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $archivo['nombre_original'] . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($file_path));
                
                ob_clean();
                flush();
                readfile($file_path);
                $conn_desc->close();
                exit;
            }
        }
        $conn_desc->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Egresos Generales - Inmobiliaria Beatriz Campos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --warning-gradient: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            --dark-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
            --shadow-soft: 0 10px 40px rgba(0,0,0,0.1);
            --shadow-medium: 0 20px 60px rgba(0,0,0,0.15);
            --border-radius: 15px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            color: #2c3e50;
        }

        .main-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-medium);
            position: relative;
            overflow: hidden;
        }

        .main-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Ccircle cx='30' cy='30' r='4'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .main-header h1 {
            font-weight: 700;
            font-size: 2.5rem;
            margin: 0;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* NUEVOS ESTILOS PARA INFORMACIÓN DE USUARIO */
        .user-info-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            font-size: 0.9rem;
            margin-top: 1rem;
            display: inline-block;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        .admin-badge {
            background: linear-gradient(45deg, #FFD700, #FFA500);
            color: #333 !important;
            font-weight: 600;
        }

        .permission-info {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }

        .project-selector {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            margin-bottom: 2rem;
            border: 1px solid rgba(255,255,255,0.8);
        }

        .project-info {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            text-align: center;
        }

        .total-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-block;
            margin-top: 1rem;
        }

        .custom-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-soft);
            border: none;
            margin-bottom: 2rem;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .custom-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-medium);
        }

        .card-header-custom {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem 2rem;
            border: none;
            font-weight: 600;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.8rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .form-control:focus, .form-select:focus {
            border-color: #E91E8C;
            background-color: white;
            box-shadow: 0 0 0 0.2rem rgba(233, 30, 140, 0.25);
        }

        .btn-custom {
            padding: 0.8rem 2rem;
            font-weight: 600;
            border-radius: 10px;
            border: none;
            transition: all 0.3s ease;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .btn-primary-custom {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(233, 30, 140, 0.4);
        }

        /* NUEVOS ESTILOS PARA BOTONES DE ELIMINACIÓN */
        .btn-danger-custom {
            background: var(--danger-gradient);
            color: white;
            border: none;
            transition: all 0.3s ease;
        }

        .btn-danger-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(250, 112, 154, 0.4);
            color: white;
        }

        .delete-section {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            border: 1px solid #ffcdd2;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-top: 1.5rem;
        }

        .delete-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .expense-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 5px solid #E91E8C;
            transition: all 0.3s ease;
            position: relative;
        }

        .expense-card:hover {
            transform: translateX(5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .expense-actions {
            position: absolute;
            top: 1rem;
            right: 1rem;
            display: flex;
            gap: 0.5rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .expense-card:hover .expense-actions {
            opacity: 1;
        }

        .category-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .amount-display {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .date-badge {
            background: #f8f9fa;
            color: #6c757d;
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .responsable-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .responsable-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow-soft);
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }

        .responsable-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-medium);
            border-color: #E91E8C;
        }

        .responsable-card.active {
            border-color: #E91E8C;
            background: linear-gradient(135deg, #f8f9ff 0%, #e6f3ff 100%);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .view-toggle {
            background: white;
            border-radius: 10px;
            padding: 0.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
        }

        .view-toggle .btn {
            border: none;
            border-radius: 8px;
            padding: 0.8rem 1.5rem;
            margin: 0 0.2rem;
            transition: all 0.3s ease;
        }

        .view-toggle .btn.active {
            background: var(--primary-gradient);
            color: white;
        }

        .alert-custom {
            border: none;
            border-radius: var(--border-radius);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }

        .file-item {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin: 0.5rem 0;
        }

        .file-item-v2 {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            margin: 0.4rem 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }
        .file-item-v2:hover {
            background: #e8f4fd;
            border-color: #b3d9f5;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .file-info-click {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 1;
            cursor: pointer;
            min-width: 0;
        }
        .file-info-click:hover .file-nombre { color: #0d6efd; text-decoration: underline; }
        .file-info-click:hover .file-eye { opacity: 1; }
        .file-icon-big { font-size: 1.6rem; flex-shrink: 0; }
        .file-meta { flex: 1; min-width: 0; }
        .file-nombre { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 0.9rem; }
        .file-eye { opacity: 0; transition: opacity 0.2s; font-size: 0.8rem; color: #6c757d; }
        .file-actions-btns { display: flex; gap: 0.3rem; flex-shrink: 0; }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .filter-badge {
            background: var(--primary-gradient);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 1rem;
        }

/* Estilos para modales de confirmación */
.modal-header-danger {
    background: var(--danger-gradient);
    color: white;
    border: none;
}

/* ✅ FIX CRÍTICO: Asegurar que el modal esté siempre por encima */
.modal-backdrop {
    z-index: 1040 !important;
    pointer-events: none !important; /* ✅ NUEVO: Permitir clicks a través */
}

.modal {
    z-index: 1055 !important; /* ✅ AUMENTADO */
}

.modal-dialog {
    z-index: 1056 !important; /* ✅ AUMENTADO */
    position: relative;
}

.modal-content {
    z-index: 1057 !important; /* ✅ AUMENTADO */
    position: relative;
    background: white !important; /* ✅ ASEGURAR FONDO BLANCO */
}

/* ✅ Asegurar que todos los elementos del modal sean clickeables */
.modal-footer,
.modal-header,
.modal-body {
    position: relative;
    z-index: 1058 !important;
}

.modal-footer button,
.modal-footer form,
.modal-header button {
    position: relative;
    z-index: 1059 !important;
    pointer-events: auto !important;
    cursor: pointer !important;
}

/* ✅ NUEVO: Forzar que todos los elementos dentro del modal sean interactuables */
.modal * {
    pointer-events: auto !important;
}

/* ✅ NUEVO: Asegurar visibilidad del modal */
.modal.show {
    display: block !important;
    overflow-x: hidden;
    overflow-y: auto;
}

.modal-backdrop.show {
    opacity: 0.5;
}

        /* Responsivo mejorado */
        @media (max-width: 768px) {
            .main-header h1 {
                font-size: 2rem;
            }
            
            .expense-card {
                padding: 1rem;
                margin-bottom: 1.5rem;
            }
            
            .amount-display {
                font-size: 1.5rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .expense-actions {
                position: static;
                opacity: 1;
                justify-content: center;
                margin-top: 1rem;
            }

            .delete-section {
                padding: 1rem;
            }
        }

        /* Animaciones mejoradas */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .expense-card {
            animation: slideInUp 0.5s ease-out;
        }

        .modal.fade .modal-dialog {
            transform: scale(0.8);
        }

        .modal.show .modal-dialog {
            transform: scale(1);
        }
        /* NUEVOS ESTILOS PARA EL HEADER CON LOGO */
.header-content {
    display: flex;
    align-items: center;
    justify-content: space-between;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 2rem;
    position: relative;
    z-index: 2;
}

.logo-container {
    flex-shrink: 0;
    display: flex;
    align-items: center;
}

.logo-container img {
    height: 80px;
    width: auto;
    max-width: 200px;
    object-fit: contain;
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.2));
    transition: all 0.3s ease;
}

.logo-container img:hover {
    transform: scale(1.05);
    filter: drop-shadow(0 6px 12px rgba(0,0,0,0.3));
}

.header-info {
    flex: 1;
    text-align: center;
    padding: 0 2rem;
}

.header-info h1 {
    font-weight: 700;
    font-size: 2.5rem;
    margin: 0 0 0.5rem 0;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header-info .lead {
    font-size: 1.1rem;
    margin: 0 0 1rem 0;
    opacity: 0.9;
}

.user-info-section {
    flex-shrink: 0;
    text-align: right;
    min-width: 200px;
}

/* RESPONSIVE DESIGN */
@media (max-width: 992px) {
    .header-content {
        flex-direction: column;
        text-align: center;
        gap: 1.5rem;
    }

    .logo-container img {
        height: 70px;
    }

    .header-info {
        padding: 0;
        order: 1;
    }

    .user-info-section {
        order: 2;
        text-align: center;
        min-width: auto;
    }

    .header-info h1 {
        font-size: 2.2rem;
    }
}

@media (max-width: 768px) {
    .header-content {
        padding: 0 1rem;
        gap: 1rem;
    }

    .logo-container img {
        height: 60px;
    }

    .header-info h1 {
        font-size: 2rem;
    }

    .header-info .lead {
        font-size: 1rem;
    }

    .user-info-badge {
        font-size: 0.8rem;
        padding: 0.5rem 1rem;
    }
}

@media (max-width: 576px) {
    .main-header {
        padding: 1.5rem 0;
    }

    .header-content {
        gap: 0.8rem;
    }

    .logo-container img {
        height: 50px;
    }

    .header-info h1 {
        font-size: 1.8rem;
        margin-bottom: 0.3rem;
    }

    .header-info .lead {
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }
}
    </style>
    <style>
    /* ===== REDESIGN OVERRIDE ===== */
    :root {
        --pink: #e91e8c;
        --pink-d: #c2185b;
        --indigo: #4f46e5;
        --purple: #7c3aed;
        --emerald: #059669;
        --slate-900: #0f172a;
        --slate-700: #334155;
        --slate-500: #64748b;
        --slate-300: #cbd5e1;
        --slate-200: #e2e8f0;
        --slate-100: #f1f5f9;
        --sh: 0 1px 3px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.05);
        --sh-md: 0 4px 12px rgba(0,0,0,.08),0 2px 6px rgba(0,0,0,.05);
        --r: 12px;
        --r-sm: 8px;
    }
    body { background: var(--slate-100) !important; }
    .container-fluid.px-4 { max-width: 1400px; margin: 0 auto; }

    /* HEADER compacto */
    .main-header { padding: 1rem 0 !important; box-shadow: 0 4px 20px rgba(233,30,140,.25) !important; }
    .header-info h1 { font-size: 1.45rem !important; }
    .header-info .lead { font-size: 0.78rem !important; margin-bottom: 0 !important; }
    .logo-container img { height: 52px !important; }

    /* TARJETAS SALDO */
    .saldo-card {
        background: #fff;
        border-radius: var(--r);
        box-shadow: var(--sh-md);
        border: 1.5px solid var(--slate-200);
        height: 100%;
        padding: 1.1rem 1.25rem;
        transition: box-shadow .2s, transform .2s;
    }
    .saldo-card:hover { box-shadow: 0 8px 24px rgba(0,0,0,.12); transform: translateY(-2px); }
    .saldo-icon {
        width: 42px; height: 42px; border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1.1rem; flex-shrink: 0;
    }
    .saldo-amount { font-size: 1.65rem; font-weight: 800; color: var(--slate-900); line-height: 1.1; }
    .saldo-lbl { font-size: 0.82rem; font-weight: 600; color: var(--slate-700); }
    .saldo-sub { font-size: 0.7rem; color: var(--slate-500); }
    .saldo-badge { font-size: 0.68rem; font-weight: 600; padding: .25rem .6rem; border-radius: 20px; display:inline-flex; align-items:center; gap:.3rem; }

    /* PROJECT SELECTOR mejorado */
    .project-selector { border-radius: var(--r) !important; box-shadow: var(--sh-md) !important; padding: 1.1rem !important; margin-bottom: 1.1rem !important; }
    .project-info { padding: .85rem 1rem !important; border-radius: var(--r-sm) !important; }
    .project-info h3 { font-size: .95rem !important; margin-bottom: .35rem !important; }
    .total-badge { font-size: 1rem !important; padding: .35rem .9rem !important; }

    /* CARDS genéricas más compactas */
    .custom-card { border-radius: var(--r) !important; box-shadow: var(--sh-md) !important; margin-bottom: 1.1rem !important; }
    .custom-card:hover { transform: none !important; }
    .card-header-custom { padding: .85rem 1.25rem !important; font-size: .88rem !important; }

    /* VIEW TOGGLE mejorado */
    .view-toggle { border-radius: var(--r) !important; padding: .35rem !important; box-shadow: var(--sh-md) !important; margin-bottom: 1.1rem !important; display: flex !important; gap: .3rem; }
    .view-toggle .btn { border-radius: var(--r-sm) !important; padding: .55rem 1rem !important; font-size: .82rem !important; font-weight: 500; color: var(--slate-500); flex: 1; }
    .view-toggle .btn.active { background: linear-gradient(135deg,#e91e8c,#9c27b0) !important; color: #fff; box-shadow: var(--sh); }
    .view-toggle .btn:hover:not(.active):not(:disabled) { background: var(--slate-100) !important; color: var(--slate-700); }

    /* SECCIÓN EXPORTAR compacta */
    .export-section {
        background: #fff;
        border-radius: var(--r);
        box-shadow: var(--sh-md);
        padding: 1.1rem 1.25rem;
        margin-bottom: 1.1rem;
        border: 1.5px solid var(--slate-200);
    }
    .export-section-title {
        font-size: .72rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .9px; color: var(--slate-500);
        padding-bottom: .6rem; margin-bottom: .75rem;
        border-bottom: 1.5px solid var(--slate-200);
    }
    .export-row {
        display: flex; align-items: center; gap: .85rem;
        padding: .65rem .75rem; border-radius: var(--r-sm);
        background: var(--slate-100); border: 1.5px solid var(--slate-200);
        margin-bottom: .5rem; transition: border-color .2s, box-shadow .2s;
    }
    .export-row:last-child { margin-bottom: 0; }
    .export-row:hover { border-color: #f9a8d4; box-shadow: var(--sh); }
    .export-icon { width: 34px; height: 34px; border-radius: 8px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:.85rem; flex-shrink:0; }
    .export-info { flex: 1; min-width: 0; }
    .export-title { font-size: .82rem; font-weight: 600; color: var(--slate-900); display: block; }
    .export-desc { font-size: .7rem; color: var(--slate-500); display: block; }
    .export-right { display: flex; flex-direction: column; gap: .3rem; align-items: flex-end; flex-shrink: 0; }
    .export-select {
        font-size: .72rem; border: 1.5px solid var(--slate-300);
        border-radius: 6px; padding: .25rem .5rem; min-width: 160px;
        background: #fff; color: var(--slate-700);
    }
    .export-btn {
        padding: .35rem .85rem; font-size: .75rem; font-weight: 600;
        border-radius: 6px; border: none; cursor: pointer; color: #fff;
        white-space: nowrap; transition: opacity .2s;
    }
    .export-btn:hover { opacity: .88; }

    /* EXPENSE CARDS mejoradas */
    .expense-card {
        border-radius: var(--r-sm) !important; border: 1px solid var(--slate-200) !important;
        border-left: 3px solid var(--pink) !important; padding: .65rem .85rem !important;
        margin-bottom: .45rem !important; box-shadow: var(--sh) !important;
    }
    .expense-card:hover { transform: translateX(2px) !important; box-shadow: var(--sh-md) !important; border-color: #f9a8d4 !important; }
    .amount-display { font-size: 1.05rem !important; }

    /* ── Reorganización de la tarjeta de egreso: header / body / footer (versión compacta) ── */
    .expense-header {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: .6rem !important;
        flex-wrap: wrap !important;
        margin-bottom: .3rem !important;
    }
    .expense-header-left { flex: 1 1 auto !important; min-width: 0 !important; }
    .expense-header-right {
        display: flex !important;
        align-items: center !important;
        gap: .4rem !important;
        flex-shrink: 0 !important;
    }
    .expense-chips {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        gap: .3rem !important;
    }
    .expense-chips .badge { font-size: .66rem !important; font-weight: 600 !important; padding: .28rem .5rem !important; }
    .category-badge {
        padding: .22rem .55rem !important;
        border-radius: 20px !important;
        font-weight: 700 !important;
        font-size: .66rem !important;
        margin: 0 !important;
    }
    .date-badge { margin: 0 !important; font-weight: 600 !important; font-size: .66rem !important; padding: .22rem .5rem !important; }
    .expense-responsable {
        display: flex !important;
        align-items: center !important;
        gap: .3rem !important;
    }
    .expense-responsable .responsable-avatar {
        width: 22px !important; height: 22px !important; font-size: .62rem !important;
    }
    .amount-display { color: var(--pink) !important; white-space: nowrap !important; }
    .expense-actions {
        position: static !important;
        opacity: 1 !important;
        transition: transform .15s ease !important;
    }
    .expense-actions .btn { border-radius: 6px !important; padding: .15rem .45rem !important; font-size: .72rem !important; }
    .expense-actions .btn:hover { transform: scale(1.08) !important; }
    .expense-body { margin-top: .2rem !important; }
    .expense-body .mb-2, .expense-body .mb-3 { margin-bottom: .35rem !important; }
    .expense-desc {
        background: var(--slate-50, #f8f9fc) !important;
        border-left: 3px solid var(--slate-200) !important;
        border-radius: 0 6px 6px 0 !important;
        padding: .35rem .6rem !important;
        margin: .3rem 0 .35rem !important;
        color: var(--slate-600, #6c757d) !important;
        font-size: .78rem !important;
        font-style: italic !important;
        line-height: 1.4 !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
        overflow: hidden !important;
    }
    .expense-body .btn-outline-primary.btn-sm { font-size: .72rem !important; padding: .25rem .6rem !important; }
    .expense-body .badge { padding: .25rem .55rem !important; font-size: .68rem !important; }
    .expense-body .btn-xs { font-size: .68rem !important; padding: 1px 6px !important; }
    .expense-body small { font-size: .68rem !important; }
    .file-item-v2 { padding: .4rem .6rem !important; margin: .25rem 0 !important; }
    .file-icon-big { font-size: 1.15rem !important; }
    .file-nombre { font-size: .78rem !important; }
    .expense-footer {
        display: flex !important;
        align-items: center !important;
        flex-wrap: wrap !important;
        justify-content: flex-end !important;
        gap: .5rem !important;
        margin-top: .3rem !important;
        padding-top: .35rem !important;
        border-top: 1px dashed var(--slate-200) !important;
    }
    .expense-footer .upload-form { margin: 0 !important; }
    .expense-footer .btn-sm { font-size: .72rem !important; padding: .25rem .6rem !important; }
    @media (max-width: 768px) {
        .expense-header-right { margin-left: auto !important; }
    }

    /* FILTRO card */
    .filter-card { background:#fff; border-radius:var(--r); box-shadow:var(--sh-md); padding:1rem 1.25rem; margin-bottom:1.1rem; border:1.5px solid var(--slate-200); }
    </style>

    <style>
    /* ── BC Design v2 · Egresos Generales ── */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

    *, *::before, *::after { box-sizing: border-box; }

    body {
        font-family: 'Inter', 'Segoe UI', sans-serif !important;
        background: #160238 !important;
        padding: 0 !important;
        margin: 0 !important;
        min-height: 100vh !important;
    }

    /* Ocultar header (logo+título+usuario) redundante dentro del iframe */
    .main-header { display: none !important; }

    /* Container principal: transparente con padding */
    .container-fluid.px-4 {
        background: transparent !important;
        padding: 12px 14px !important;
        max-width: 100% !important;
    }

    /* Sombra más pronunciada en todas las tarjetas blancas para efecto flotante */
    .project-selector,
    .custom-card,
    .export-section,
    .view-toggle,
    .filter-card {
        box-shadow: 0 4px 24px rgba(0,0,0,.22) !important;
        border: none !important;
    }
    .saldo-card {
        box-shadow: 0 4px 24px rgba(0,0,0,.22) !important;
        border: none !important;
        position: relative !important;
        overflow: hidden !important;
    }
    .saldo-card::before {
        content: '' !important;
        position: absolute !important;
        top: 0 !important; left: 0 !important; right: 0 !important;
        height: 5px !important;
    }
    /* Diferenciación por tipo de caja: cada una con su propio degradado */
    .saldo-card--personal::before { background: linear-gradient(90deg,#e91e8c,#c2185b) !important; }
    .saldo-card--personal { background: linear-gradient(160deg, rgba(233,30,140,.07) 0%, #fff 50%) !important; }
    .saldo-card--personal .saldo-amount { color: #c2185b !important; }

    .saldo-card--general::before { background: linear-gradient(90deg,#4f46e5,#7c3aed) !important; }
    .saldo-card--general { background: linear-gradient(160deg, rgba(79,70,229,.07) 0%, #fff 50%) !important; }
    .saldo-card--general .saldo-amount { color: #4f46e5 !important; }

    .saldo-card--chica::before { background: linear-gradient(90deg,#a855f7,#ec4899) !important; }
    .saldo-card--chica { background: linear-gradient(160deg, rgba(168,85,247,.07) 0%, #fff 50%) !important; }
    .saldo-card--chica .saldo-amount { color: #9333ea !important; }

    /* Sección project-info: acento morado */
    .project-info {
        background: linear-gradient(135deg, #4A1A57 0%, #7B2D8B 100%) !important;
        border-radius: 10px !important;
        padding: .85rem 1rem !important;
    }
    .project-info h3 { color: #fff !important; }
    .total-badge {
        background: rgba(255,255,255,.18) !important;
        color: #fff !important;
        border: none !important;
    }
    .filter-badge {
        background: rgba(255,255,255,.15) !important;
        color: #fff !important;
    }

    /* Espaciado entre tarjetas */
    .project-selector { margin-bottom: 12px !important; }
    .row.g-3.mb-3 { margin-bottom: 12px !important; gap: 12px 0 !important; }
    .custom-card { margin-bottom: 12px !important; }
    .export-section { margin-bottom: 12px !important; }
    .view-toggle { margin-bottom: 12px !important; }
    </style>
</head>
<body>
   <header class="main-header">
    <div class="header-content">
        <!-- SECCIÓN DEL LOGO -->
        <a href="#" onclick="if(window.parent && window.parent.loadPage){window.parent.loadPage('dashboardgeneral.php','General');}else{window.top.location.href='loginguindales.php';}return false;" style="cursor:pointer;">
        <div class="logo-container">
            <img src="beatriz.png" alt="Inmobiliaria Beatriz Campos Logo">
        </div>
        </a>

        <!-- SECCIÓN CENTRAL CON INFORMACIÓN -->
        <div class="header-info">
            <h1><i class="fas fa-chart-line me-2"></i>Inmobiliaria Beatriz Campos</h1>
            <p class="lead">Sistema Centralizado de Gestión de Egresos</p>
        </div>

        <!-- SECCIÓN DE INFORMACIÓN DEL USUARIO -->
        <div class="user-info-section">
            <span class="user-info-badge <?php echo $es_admin ? 'admin-badge' : ''; ?>">
                <i class="fas fa-user me-2"></i>
                <?php echo $usuario_actual; ?>
                <?php if ($responsable_usuario): ?>
                    → <?php echo $responsable_usuario; ?>
                <?php endif; ?>
                <?php if ($es_admin): ?>
                    <i class="fas fa-crown ms-2"></i>Administrador
                <?php endif; ?>
            </span>
        </div>
    </div>
</header>

    <div class="container-fluid px-4">
        <!-- NUEVA SECCIÓN: Información de Permisos para Usuarios No Admin -->
        <?php if (!$es_admin): ?>
            <div class="permission-info">
                <div class="d-flex align-items-center">
                    <i class="fas fa-info-circle text-warning me-2"></i>
                    <div>
                        <strong>Vista personalizada:</strong> 
                        Solo puedes ver los egresos asignados a <strong><?php echo $responsable_usuario; ?></strong>.
                        Los nuevos egresos se registrarán automáticamente bajo tu responsabilidad.
                        <br>
                        <small class="mt-1 d-block">
                            <i class="fas fa-trash-alt me-1"></i>
                            Puedes eliminar tus propios egresos si necesitas corregir algún error.
                        </small>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Selector de Proyecto -->
        <div class="project-selector">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="project-info">
                        <h3><i class="fas fa-building me-2"></i><?php echo isset($proyectos[$proyecto_seleccionado]) ? $proyectos[$proyecto_seleccionado]['nombre'] : 'Proyecto'; ?></h3>
                        <div class="total-badge">
                            <i class="fas fa-coins me-2"></i>Total: <?php echo formatoSoles($total_general); ?>
                        </div>
                        <?php if (!empty($responsable_filtro) && $es_admin): ?>
                            <div class="mt-2">
                                <span class="filter-badge">
                                    <i class="fas fa-filter me-1"></i>Filtrando por: <?php echo $responsable_filtro; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <?php if (!$es_admin && $responsable_usuario): ?>
                            <div class="mt-2">
                                <span class="filter-badge">
                                    <i class="fas fa-user me-1"></i>Viendo egresos de: <?php echo $responsable_usuario; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6 mt-3 mt-lg-0">
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Proyecto:</label>
                            <select class="form-select" id="selectorProyecto" onchange="cambiarProyecto()">
                                <?php foreach ($proyectos as $key => $proyecto): ?>
                                    <option value="<?php echo $key; ?>" <?php echo $key == $proyecto_seleccionado ? 'selected' : ''; ?>>
                                        <?php echo $proyecto['nombre']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <?php if ($es_admin): ?>
                                <label class="form-label fw-bold">Filtrar por Responsable:</label>
                                <select class="form-select" id="filtroResponsable" onchange="filtrarPorResponsable()">
                                    <option value="">Todos los responsables</option>
                                    <?php foreach ($todos_responsables as $responsable): ?>
                                        <option value="<?php echo $responsable; ?>" <?php echo $responsable == $responsable_filtro ? 'selected' : ''; ?>>
                                            <?php echo $responsable; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <label class="form-label fw-bold">Tu Responsable:</label>
                                <div class="form-control bg-light d-flex align-items-center">
                                    <div class="responsable-avatar me-2" style="background-color: <?php echo getAvatarColor($responsable_usuario); ?>; width: 30px; height: 30px; font-size: 0.8rem;">
                                        <?php echo substr($responsable_usuario, 0, 2); ?>
                                    </div>
                                    <?php echo $responsable_usuario; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Widgets de Saldos -->
<?php $saldo_caja_general = 0; ?>
<div class="row g-3 mb-3">
    <!-- Mi Caja Personal -->
    <div class="<?php echo $es_admin ? 'col-md-4' : 'col-md-6'; ?>">
        <div class="saldo-card saldo-card--personal">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="saldo-icon" style="background:linear-gradient(135deg,#e91e8c,#c2185b)">
                    <i class="fas fa-wallet"></i>
                </div>
                <div>
                    <div class="saldo-lbl">Mi Caja Personal</div>
                    <div class="saldo-sub">De requerimientos aprobados</div>
                </div>
            </div>
            <div class="saldo-amount">S/ <?php echo number_format($saldo_caja_personal, 2); ?></div>
            <div class="mt-2">
                <?php if ($saldo_caja_personal <= 0): ?>
                    <span class="saldo-badge" style="background:#fee2e2;color:#dc2626"><i class="fas fa-exclamation-triangle"></i>SIN FONDOS</span>
                <?php elseif ($saldo_caja_personal < 100): ?>
                    <span class="saldo-badge" style="background:#fef9c3;color:#a16207"><i class="fas fa-exclamation-circle"></i>SALDO BAJO</span>
                <?php else: ?>
                    <span class="saldo-badge" style="background:#dcfce7;color:#16a34a"><i class="fas fa-check-circle"></i>SALDO OK</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($es_admin): ?>
    <!-- Caja General (solo admins) -->
    <div class="col-md-4">
        <div class="saldo-card saldo-card--general">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="saldo-icon" style="background:linear-gradient(135deg,#4f46e5,#7c3aed)">
                    <i class="fas fa-university"></i>
                </div>
                <div>
                    <div class="saldo-lbl">Caja General</div>
                    <div class="saldo-sub">Fondos centralizados</div>
                </div>
            </div>
            <?php
            $conn_caja_general = new mysqli('localhost', 'u188616411_cajachicaa', 'Piero2007-', 'u188616411_cajachicaa');
            $sql_saldo_general = "SELECT saldo_nuevo FROM caja_general ORDER BY id DESC LIMIT 1";
            $result_saldo_general = $conn_caja_general->query($sql_saldo_general);
            $saldo_caja_general = 0;
            if ($result_saldo_general && $result_saldo_general->num_rows > 0) {
                $saldo_caja_general = floatval($result_saldo_general->fetch_assoc()['saldo_nuevo']);
            }
            $conn_caja_general->close();
            ?>
            <div class="saldo-amount">S/ <?php echo number_format($saldo_caja_general, 2); ?></div>
            <div class="mt-2">
                <?php if ($saldo_caja_general <= 0): ?>
                    <span class="saldo-badge" style="background:#fee2e2;color:#dc2626"><i class="fas fa-exclamation-triangle"></i>SIN FONDOS</span>
                <?php elseif ($saldo_caja_general < 1000): ?>
                    <span class="saldo-badge" style="background:#fef9c3;color:#a16207"><i class="fas fa-exclamation-circle"></i>SALDO BAJO</span>
                <?php else: ?>
                    <span class="saldo-badge" style="background:#dcfce7;color:#16a34a"><i class="fas fa-check-circle"></i>DISPONIBLE</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Caja Chica Asignada -->
    <div class="<?php echo $es_admin ? 'col-md-4' : 'col-md-6'; ?>">
        <div class="saldo-card saldo-card--chica">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="saldo-icon" style="background:linear-gradient(135deg,#a855f7,#ec4899)">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
                <div>
                    <div class="saldo-lbl">Caja Chica Asignada</div>
                    <div class="saldo-sub">Asignada por Caja Chica</div>
                </div>
            </div>
            <div class="saldo-amount">S/ <?php echo number_format($saldo_caja_chica_asignado, 2); ?></div>
            <div class="mt-2">
                <?php if ($saldo_caja_chica_asignado <= 0): ?>
                    <span class="saldo-badge" style="background:#fee2e2;color:#dc2626"><i class="fas fa-times-circle"></i>SIN ASIGNACIÓN</span>
                <?php else: ?>
                    <span class="saldo-badge" style="background:#dcfce7;color:#16a34a"><i class="fas fa-check-circle"></i>DISPONIBLE</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- ========== FILTROS DE FECHA (SOLO ADMINS) ========== -->
<?php if ($es_admin): ?>
<div class="custom-card mb-4">
    <div class="card-body p-3">
        <form method="GET" id="formFiltros" class="row g-3 align-items-end">
            <input type="hidden" name="proyecto" value="<?php echo $proyecto_seleccionado; ?>">
            <input type="hidden" name="vista" value="<?php echo $vista; ?>">
            <?php if (!empty($responsable_filtro)): ?>
                <input type="hidden" name="responsable" value="<?php echo $responsable_filtro; ?>">
            <?php endif; ?>
            
            <div class="col-md-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-calendar-alt text-primary me-1"></i>Filtrar por:
                </label>
                <select name="filtro_fecha" class="form-select" id="selectFiltroFecha">
                    <option value="dia" <?php echo $filtro_fecha == 'dia' ? 'selected' : ''; ?>>📅 Hoy</option>
                    <option value="semana" <?php echo $filtro_fecha == 'semana' ? 'selected' : ''; ?>>📆 Última semana</option>
                    <option value="mes" <?php echo $filtro_fecha == 'mes' ? 'selected' : ''; ?>>📊 Último mes</option>
                    <option value="personalizado" <?php echo $filtro_fecha == 'personalizado' ? 'selected' : ''; ?>>🗓️ Rango personalizado</option>
                </select>
            </div>
            
            <div class="col-md-3" id="divFechaDesde" style="display: <?php echo $filtro_fecha == 'personalizado' ? 'block' : 'none'; ?>;">
                <label class="form-label fw-semibold">Desde:</label>
                <input type="date" name="fecha_desde" class="form-control" value="<?php echo $fecha_desde; ?>">
            </div>
            
            <div class="col-md-3" id="divFechaHasta" style="display: <?php echo $filtro_fecha == 'personalizado' ? 'block' : 'none'; ?>;">
                <label class="form-label fw-semibold">Hasta:</label>
                <input type="date" name="fecha_hasta" class="form-control" value="<?php echo $fecha_hasta; ?>">
            </div>
            
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-1"></i>Aplicar Filtro
                </button>
            </div>
        </form>
        
        <div class="mt-2 text-center">
            <small class="text-muted">
                <i class="fas fa-info-circle me-1"></i>
                Mostrando egresos desde <strong><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?></strong> 
                hasta <strong><?php echo date('d/m/Y', strtotime($fecha_fin)); ?></strong>
                (<?php echo count($egresos); ?> registros encontrados)
            </small>
        </div>
    </div>
</div>
<!-- ========== EXPORTACIONES COMPACTAS ========== -->
<div class="export-section">
    <div class="export-section-title"><i class="fas fa-file-export me-2"></i>Exportar Datos</div>

    <?php if ($puede_exportar): ?>
    <div class="export-row">
        <div class="export-icon" style="background:linear-gradient(135deg,#059669,#047857)"><i class="fas fa-file-excel"></i></div>
        <div class="export-info">
            <span class="export-title">Egresos a Excel</span>
            <span class="export-desc">Reporte completo con datos y comprobantes</span>
        </div>
        <div class="export-right">
            <button class="export-btn" style="background:#059669" onclick="exportarExcel()"><i class="fas fa-download me-1"></i>Descargar</button>
        </div>
    </div>
    <?php endif; ?>

    <div class="export-row">
        <div class="export-icon" style="background:linear-gradient(135deg,#4f46e5,#6d28d9)"><i class="fas fa-plane-departure"></i></div>
        <div class="export-info">
            <span class="export-title">Planilla Pasajes — Caja Personal</span>
            <span class="export-desc"><i class="fas fa-user me-1"></i>Responsable: <?php echo $responsable_usuario; ?></span>
        </div>
        <div class="export-right">
            <button class="export-btn" style="background:#4f46e5" onclick="exportarMisPasajesCajaPersonal()"><i class="fas fa-download me-1"></i>Planilla</button>
        </div>
    </div>

    <div class="export-row">
        <div class="export-icon" style="background:linear-gradient(135deg,#a855f7,#ec4899)"><i class="fas fa-hand-holding-usd"></i></div>
        <div class="export-info">
            <span class="export-title">Planilla Pasajes — Caja Chica Asignada</span>
            <span class="export-desc"><i class="fas fa-user me-1"></i>Responsable: <?php echo $responsable_usuario; ?></span>
        </div>
        <div class="export-right">
            <button class="export-btn" style="background:#a855f7" onclick="exportarMisPasajesCajaChica()"><i class="fas fa-download me-1"></i>Planilla</button>
        </div>
    </div>

    <?php if ($es_admin): ?>
    <div class="export-row">
        <div class="export-icon" style="background:linear-gradient(135deg,#7c3aed,#db2777)"><i class="fas fa-users-cog"></i></div>
        <div class="export-info">
            <span class="export-title">Planilla Pasajes Caja Chica — Otros Usuarios</span>
            <span class="export-desc"><i class="fas fa-crown me-1"></i>Vista administrativa</span>
            <select id="responsablePasajesCajaChicaAdmin" class="export-select mt-1">
                <option value="">Seleccionar responsable...</option>
                <?php foreach ($todos_responsables as $resp): ?>
                    <option value="<?php echo htmlspecialchars($resp); ?>"><?php echo $resp; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="export-right" style="justify-content:flex-end">
            <button class="export-btn" style="background:#7c3aed" onclick="exportarPasajesCajaChicaOtroUsuario()"><i class="fas fa-download me-1"></i>Planilla</button>
        </div>
    </div>

    <div class="export-row">
        <div class="export-icon" style="background:linear-gradient(135deg,#059669,#0d9488)"><i class="fas fa-users"></i></div>
        <div class="export-info">
            <span class="export-title">Planilla Pasajes — Otros Usuarios</span>
            <span class="export-desc"><i class="fas fa-crown me-1"></i>Vista administrativa</span>
            <select id="responsablePasajesAdmin" class="export-select mt-1">
                <option value="">Seleccionar responsable...</option>
                <?php foreach ($todos_responsables as $resp): ?>
                    <option value="<?php echo htmlspecialchars($resp); ?>"><?php echo $resp; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="export-right" style="justify-content:flex-end">
            <button class="export-btn" style="background:#059669" onclick="exportarPasajesOtroUsuario()"><i class="fas fa-download me-1"></i>Planilla</button>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
        <!-- Toggle de Vista -->
        <div class="view-toggle text-center">
            <button class="btn <?php echo $vista == 'lista' ? 'active' : ''; ?>" onclick="cambiarVista('lista')">
                <i class="fas fa-list me-2"></i>Lista de Egresos
            </button>
<button class="btn <?php echo $vista == 'registro' ? 'active' : ''; ?>" 
        onclick="cambiarVista('registro')"
        <?php echo ($proyecto_seleccionado == 'todos') ? 'disabled title="Selecciona un proyecto específico para registrar"' : ''; ?>>                <i class="fas fa-plus me-2"></i>Nuevo Egreso
            </button>
        </div>

        <!-- Mensajes -->
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-<?php echo $tipo; ?> alert-custom alert-dismissible fade show">
                <i class="fas <?php echo $tipo == 'success' ? 'fa-check-circle' : ($tipo == 'warning' ? 'fa-exclamation-triangle' : 'fa-exclamation-circle'); ?> me-2"></i>
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- VISTA DASHBOARD -->
        <?php if ($vista == 'dashboard'): ?>
            <div class="row">
                <div class="col-12">
                    <div class="custom-card">
                        <div class="card-header-custom">
                            <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Dashboard de Responsables</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if (empty($estadisticas_responsables)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-chart-bar"></i>
                                    <h4>No hay datos disponibles</h4>
                                    <p>Aún no hay egresos registrados con responsables asignados.</p>
                                </div>
                            <?php else: ?>
                                <div class="stats-grid">
                                    <?php foreach ($estadisticas_responsables as $stat): ?>
                                        <div class="responsable-card <?php echo !$es_admin ? 'cursor-default' : ''; ?>" 
                                             <?php if ($es_admin): ?>onclick="filtrarPorResponsable('<?php echo $stat['responsable']; ?>')"<?php endif; ?>>
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="responsable-avatar me-3" style="background-color: <?php echo getAvatarColor($stat['responsable']); ?>">
                                                    <?php echo substr($stat['responsable'], 0, 2); ?>
                                                </div>
                                                <div>
                                                    <h5 class="mb-1"><?php echo $stat['responsable']; ?></h5>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?php echo date('d/m/Y', strtotime($stat['primer_gasto'])); ?> - 
                                                        <?php echo date('d/m/Y', strtotime($stat['ultimo_gasto'])); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            
                                            <div class="row text-center">
                                                <div class="col-4">
                                                    <div class="h4 mb-1 text-primary"><?php echo formatoSoles($stat['total_gastado']); ?></div>
                                                    <small class="text-muted">Total Gastado</small>
                                                </div>
                                                <div class="col-4">
                                                    <div class="h4 mb-1 text-success"><?php echo $stat['total_egresos']; ?></div>
                                                    <small class="text-muted">Egresos</small>
                                                </div>
                                                <div class="col-4">
                                                    <div class="h4 mb-1 text-warning"><?php echo formatoSoles($stat['promedio_gasto']); ?></div>
                                                    <small class="text-muted">Promedio</small>
                                                </div>
                                            </div>
                                            
                                            <?php if ($es_admin): ?>
                                            <div class="mt-3">
                                                <button class="btn btn-outline-primary btn-sm w-100">
                                                    <i class="fas fa-eye me-1"></i>Ver Detalles
                                                </button>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- VISTA REGISTRO -->
        <?php if ($vista == 'registro'): ?>
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="custom-card">
                        <div class="card-header-custom">
                            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Registrar Nuevo Egreso</h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" id="formEgreso" class="needs-validation" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="proyecto" value="<?php echo $proyecto_seleccionado; ?>">
    
    <div class="row">
        <div class="col-md-6 mb-4">
            <label class="form-label fw-semibold">
                <i class="fas fa-calendar-alt text-primary me-2"></i>Fecha del Egreso
            </label>
            <input type="date" name="fecha" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
            <div class="invalid-feedback">Por favor selecciona una fecha válida.</div>
        </div>

        <div class="col-md-6 mb-4">
            <label class="form-label fw-semibold">
                <i class="fas fa-coins text-primary me-2"></i>Monto (S/.)
            </label>
            <div class="input-group">
                <span class="input-group-text bg-light">S/.</span>
                <input type="number" name="monto" class="form-control" step="0.01" min="0" required placeholder="0.00">
                <div class="invalid-feedback">Por favor ingresa un monto válido.</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-4">
            <label class="form-label fw-semibold">
                <i class="fas fa-money-bill-wave text-primary me-2"></i>Fuente de Dinero
            </label>
            <select name="fuente_dinero" class="form-select" required id="selectFuente">
    <option value="caja_personal">💰 Mi Caja Personal (S/ <?php echo number_format($saldo_caja_personal, 2); ?>)</option>
    <option value="caja_chica">🏦 Caja Chica Asignada (S/ <?php echo number_format($saldo_caja_chica_asignado, 2); ?>)</option>
    <?php if ($es_admin): ?>
        <option value="caja_general">🏛️ Caja General (S/ <?php echo number_format($saldo_caja_general, 2); ?>)</option>
    <?php endif; ?>
</select>
            <div class="form-text" id="textoAyuda" style="background: linear-gradient(135deg, #e3f2fd 0%, #fff3e0 100%); padding: 12px; border-radius: 8px; margin-top: 8px; border-left: 4px solid #2196F3; font-size: 0.85em;">
                <strong>💰 Caja Personal:</strong> El monto se descontará de tu saldo de requerimientos aprobados.
            </div>
        </div>

        <!-- CATEGORÍA - SE OCULTA SI SELECCIONA CAJA CHICA -->
        <div class="col-md-6 mb-4" id="divCategoria">
            
            <label class="form-label fw-semibold">
                <i class="fas fa-tags text-primary me-2"></i>Categoría
            </label>
            <select name="categoria" class="form-select" id="selectCategoria" <?php if ($es_admin): ?>onchange="actualizarResponsables()"<?php endif; ?>>
    <option value="">Seleccionar categoría...</option>
    <?php foreach ($categorias_para_proyecto as $principal => $info): ?>
        <optgroup label="<?php echo $principal; ?>">
            <?php foreach ($info['subcategorias'] as $subcategoria): ?>
                <option value="<?php echo $subcategoria; ?>" data-categoria="<?php echo $principal; ?>" data-color="<?php echo $info['color']; ?>">
                    └── <?php echo $subcategoria; ?>
                </option>
            <?php endforeach; ?>
        </optgroup>
    <?php endforeach; ?>
</select>
            <div class="invalid-feedback">Por favor selecciona una categoría.</div>
        </div>
         <!-- PROVEEDOR - APARECE SEGÚN SUBCATEGORÍA -->
        <div class="col-md-6 mb-4" id="divProveedor" style="display: none;">
            <label class="form-label fw-semibold">
                <i class="fas fa-building text-primary me-2"></i>Proveedor
            </label>
            <select name="proveedor_id" class="form-select" id="selectProveedor">
                <option value="">Primero selecciona una categoría...</option>
            </select>
            <div class="form-text">
                <i class="fas fa-info-circle me-1"></i>Solo aparecen proveedores de la subcategoría seleccionada
            </div>
        </div>
    </div>

    <div class="row">
        <!-- RESPONSABLE -->
        <!-- RESPONSABLE -->
<!-- RESPONSABLE -->
<div class="col-md-6 mb-4" id="divResponsable">
    <label class="form-label fw-semibold">
        <i class="fas fa-user-tie text-primary me-2"></i>Responsable
    </label>
    <div class="form-control bg-light d-flex align-items-center">
        <div class="responsable-avatar me-2" style="background-color: <?php echo getAvatarColor($responsable_usuario); ?>; width: 30px; height: 30px; font-size: 0.8rem;">
            <?php echo substr($responsable_usuario, 0, 2); ?>
        </div>
        <?php echo $responsable_usuario; ?>
        <small class="text-muted ms-2">(Asignado automáticamente)</small>
    </div>
      <input type="hidden" name="responsable_usuario" value="<?php echo htmlspecialchars($responsable_usuario); ?>">
        
        <!-- DEBUG -->
        <script>
        console.log('👤 Responsable:', '<?php echo $responsable_usuario; ?>');
        console.log('🔑 Usuario:', '<?php echo $usuario_actual; ?>');
        </script>

</div>

        <!-- SUBIR ARCHIVO (NUEVO) -->
        <div class="col-md-6 mb-4" id="divArchivoNuevo">
            <label class="form-label fw-semibold" id="labelArchivoNuevo">
                <i class="fas fa-paperclip text-primary me-2"></i>Adjuntar Comprobante (Opcional)
            </label>
            <input type="file" name="archivo_nuevo" id="inputArchivoNuevo" class="form-control"
                   accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt">
            <div class="form-text" id="textoArchivoNuevo">
                <i class="fas fa-info-circle me-1"></i>Máximo 10MB. Puedes agregar más archivos después.
            </div>
        </div>
    </div>

    <!-- ALERTA RH/VOUCHER PARA COMISIÓN Y PLANILLA -->
    <div id="alertaRHDoc" class="alert alert-warning border-start border-warning border-4 mb-3" style="display:none;">
        <div class="d-flex align-items-start">
            <i class="fas fa-exclamation-triangle text-warning me-3 mt-1 fs-5"></i>
            <div>
                <strong id="alertaRHTitulo">Documento RH requerido</strong><br>
                <span id="alertaRHTexto">Para esta categoría se recomienda adjuntar el documento de respaldo.</span>
            </div>
        </div>
    </div>
<!-- ========== INFORMACIÓN DEL COMPROBANTE / PASAJES ========== -->
<div class="card mb-4" id="cardComprobante" style="border-left: 4px solid #f5576c;">
    <div class="card-header bg-light">
        <h6 class="mb-0" id="tituloComprobante">
            <i class="fas fa-file-invoice text-danger me-2"></i>Información del Comprobante
        </h6>
    </div>
    <div class="card-body">
        <!-- CAMPOS NORMALES DE COMPROBANTE -->
        <div id="camposComprobante">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-receipt text-danger me-2"></i>Tipo de Comprobante
                    </label>
                    <select name="tipo_comprobante" class="form-select" id="selectTipoComprobante">
                        <option value="">-- Seleccionar --</option>
                        <option value="Factura">📄 Factura</option>
                        <option value="Boleta">🧾 Boleta de Venta</option>
                        <option value="Boleta de Pago">💰 Boleta de Pago</option>
                        <option value="Nota de Venta">📋 Nota de Venta</option>
                        <option value="Recibo">🧾 Recibo por Honorarios</option>
                        <option value="Ticket">🎫 Ticket / Vale</option>
                        <option value="Guía de Remisión">📦 Guía de Remisión</option>
                        <option value="Otro">📝 Otro</option>
                        <option value="Servicio">🔧 Servicio</option>
                    </select>
                </div>

                <div class="col-md-4 mb-3" id="campoSerie">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-barcode text-danger me-2"></i>Serie
                    </label>
                    <input type="text" name="serie_comprobante" class="form-control" placeholder="Ej: F001, B002">
                </div>

                <div class="col-md-4 mb-3" id="campoNumero">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-hashtag text-danger me-2"></i>N° Comprobante
                    </label>
                    <input type="text" name="numero_comprobante" class="form-control" placeholder="Ej: 0001234">
                </div>
            </div>

            <div class="row" id="camposGenerales">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-id-card text-danger me-2"></i>RUC del Proveedor
                    </label>
                    <input type="text" name="ruc_proveedor" class="form-control" placeholder="20XXXXXXXXX" maxlength="11">
                </div>

                <div class="col-md-8 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-building text-danger me-2"></i>Razón Social / Nombre Proveedor
                    </label>
                    <input type="text" name="razon_social" class="form-control" placeholder="Nombre o razón social del proveedor">
                </div>
            </div>

            <!-- BOLETA DE PAGO -->
            <div id="camposBoleta" style="display: none;">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Boleta de Pago:</strong> Complete los datos del colaborador
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-user text-primary me-2"></i>Nombre del Colaborador *
                        </label>
                        <input type="text" name="nombre_colaborador" class="form-control" placeholder="Nombre completo">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-id-card text-primary me-2"></i>DNI *
                        </label>
                        <input type="text" name="dni_colaborador" class="form-control" placeholder="12345678" maxlength="8">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-briefcase text-primary me-2"></i>Puesto/Cargo *
                        </label>
                        <input type="text" name="puesto_cargo" class="form-control" placeholder="Ej: Asistente">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-credit-card text-primary me-2"></i>Forma de Pago *
                        </label>
                        <select name="forma_pago" class="form-select">
                            <option value="">-- Seleccionar --</option>
                            <option value="Contado">💵 Contado</option>
                            <option value="Depósito">🏦 Depósito</option>
                                                        <option value="transferencia">🏦 transferencia</option>

                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-calendar text-primary me-2"></i>Mes de Servicio *
                        </label>
                        <input type="month" name="mes_servicio" class="form-control">
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-calendar-check text-primary me-2"></i>Periodo de Pago *
                        </label>
                        <input type="text" name="periodo_pago" class="form-control" placeholder="Ej: Quincenal, Mensual">
                    </div>
                </div>
                <div class="col-md-12 mb-3" id="divUsuarioBoleta">
    <label class="form-label fw-semibold">
        <i class="fas fa-user-tag text-primary me-2"></i>Usuario que debe sustentar esta Boleta *
    </label>
    <select name="usuario_responsable_boleta" class="form-select" id="selectUsuarioBoleta">
        <option value="">-- Seleccionar usuario --</option>
        <?php foreach ($todos_usuarios_rh as $u): ?>
            <option value="<?= htmlspecialchars($u) ?>"><?= $u ?></option>
        <?php endforeach; ?>
    </select>
    <div class="form-text text-primary">
        <i class="fas fa-bell me-1"></i>Este usuario recibirá notificación para subir su Boleta de Pago.
    </div>
</div>
            </div>

            <!-- RECIBO POR HONORARIOS -->
            <div id="camposRecibo" style="display: none;">
                <div class="alert alert-success">
                    <i class="fas fa-file-invoice me-2"></i>
                    <strong>Recibo por Honorarios:</strong> Complete los datos del profesional
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-user-tie text-success me-2"></i>Nombre del Colaborador *
                        </label>
                        <input type="text" name="nombre_colaborador_recibo" class="form-control" placeholder="Nombre completo del profesional">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-credit-card text-success me-2"></i>Forma de Pago *
                        </label>
                        <select name="forma_pago_recibo" class="form-select">
                            <option value="">-- Seleccionar --</option>
                            <option value="Contado">💵 Contado</option>
                            <option value="Depósito">🏦 Depósito</option>
                                                                                    <option value="transferencia">🏦 transferencia</option>

                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-file-alt text-success me-2"></i>Concepto *
                        </label>
                        <input type="text" name="concepto_recibo" class="form-control" placeholder="Ej: Servicios profesionales">
                    </div>
                </div>
                <div class="col-md-12 mb-3" id="divUsuarioRH">
    <label class="form-label fw-semibold">
        <i class="fas fa-user-tag text-success me-2"></i>Usuario que debe sustentar este RH *
    </label>
    <select name="usuario_responsable_rh" class="form-select" id="selectUsuarioRH">
        <option value="">-- Seleccionar usuario --</option>
        <?php foreach ($todos_usuarios_rh as $u): ?>
            <option value="<?= htmlspecialchars($u) ?>"><?= $u ?></option>
        <?php endforeach; ?>
    </select>
    <div class="form-text text-success">
        <i class="fas fa-bell me-1"></i>Este usuario recibirá notificación para subir su RH.
    </div>
</div>
            </div>

            <div class="row" id="camposCompraGenerales">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-shopping-cart text-danger me-2"></i>Tipo de Compra
                    </label>
                    <select name="tipo_compra" class="form-select">
                        <option value="">-- Seleccionar --</option>
                        <option value="Bienes">📦 Compra de Bienes</option>
                        <option value="Servicios">🔧 Contratación de Servicios</option>
                        <option value="Alquiler">🏠 Alquiler</option>
                        <option value="Mantenimiento">⚙️ Mantenimiento</option>
                        <option value="Combustible">⛽ Combustible</option>
                        <option value="Otro">📝 Otro</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-info-circle text-danger me-2"></i>Detalles del Proveedor
                    </label>
                    <input type="text" name="detalles_proveedor" class="form-control" placeholder="Ej: Dirección, contacto, etc.">
                </div>
            </div>
        </div>

<!-- ========== CAMPOS DE PASAJES (SIMPLIFICADO) ========== -->
<div id="camposPasajes" style="display: none;">
    <div class="alert alert-primary">
        <i class="fas fa-plane-departure me-2"></i>
        <strong>Registro de Pasajes:</strong> Complete los detalles del viaje
    </div>
    
    <div class="row">
        <div class="col-md-12 mb-3">
            <label class="form-label fw-semibold">
                <i class="fas fa-clipboard-list text-primary me-2"></i>Motivo del Viaje *
            </label>
            <input type="text" name="motivo_viaje" id="inputMotivoViaje" class="form-control" placeholder="Ej: Reunión con cliente, Supervisión de obra...">
        </div>
    </div>

    <div class="row">
        <div class="col-md-12 mb-3">
            <label class="form-label fw-semibold">
                <i class="fas fa-map-marker-alt text-primary me-2"></i>Destino *
            </label>
            <input type="text" name="destino_viaje" id="inputDestinoViaje" class="form-control" placeholder="Ej: Lima, Arequipa, Cusco...">
        </div>
    </div>
</div>
    </div>
</div>
    <div class="mb-4">
        <label class="form-label fw-semibold">
            <i class="fas fa-comment-alt text-primary me-2"></i>Descripción
        </label>
        <textarea name="descripcion" class="form-control" rows="4" placeholder="Describe el gasto realizado..."></textarea>
    </div>

    <div class="text-center">
        <button type="submit" class="btn btn-primary-custom btn-custom btn-lg">
            <i class="fas fa-save me-2"></i>Registrar Egreso
        </button>
    </div>
</form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- VISTA LISTA -->
        <?php if ($vista == 'lista'): ?>
            <div class="row">
                <div class="col-12">
                    <div class="custom-card">
                        <div class="card-header-custom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-list-alt me-2"></i>
                                Egresos Registrados
                                <?php if (!empty($responsable_filtro) && $es_admin): ?>
                                    - <?php echo $responsable_filtro; ?>
                                <?php elseif (!$es_admin): ?>
                                    - <?php echo $responsable_usuario; ?>
                                <?php endif; ?>
                            </h5>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-light text-dark me-2"><?php echo count($egresos); ?> registros</span>
                                <?php if (!empty($responsable_filtro) && $es_admin): ?>
                                    <button class="btn btn-sm btn-light me-2" onclick="limpiarFiltros()">
                                        <i class="fas fa-times me-1"></i>Limpiar Filtro
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-light" onclick="location.reload()">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div style="max-height: 800px; overflow-y: auto;">
                                <?php if (empty($egresos)): ?>
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <h4>No hay egresos registrados</h4>
                                        <?php if (!empty($responsable_filtro) && $es_admin): ?>
                                            <p>No se encontraron egresos para <strong><?php echo $responsable_filtro; ?></strong>.</p>
                                        <?php elseif (!$es_admin): ?>
                                            <p>Aún no tienes egresos registrados como <strong><?php echo $responsable_usuario; ?></strong>.</p>
                                        <?php else: ?>
                                            <p>Comienza registrando tu primer egreso para este proyecto.</p>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($egresos as $index => $egreso): ?>
                                        <?php 
                                        $categoria_principal = obtenerCategoriaPrincipal($egreso['categoria'], $categorias_principales);
                                        $color_categoria = $categorias_principales[$categoria_principal]['color'] ?? '#95A5A6';
                                        $archivos_result = obtenerArchivosEgreso(
    $conn_actual, 
    $egreso['id'], 
    $egreso['proyecto_bd'] ?? null
);
                                        $puede_eliminar = puedeEliminarEgreso($egreso, $usuario_actual, $responsable_usuario, $es_admin);
                                        ?>
                                        <div class="expense-card" style="border-left-color: <?php echo $color_categoria; ?>;">

                                            <!-- Encabezado: chips a la izquierda, monto + acciones a la derecha -->
                                            <div class="expense-header">
                                                <div class="expense-header-left">
                                                    <div class="expense-chips">
                                                        <?php if (!empty($egreso['responsable'])): ?>
                                                            <div class="expense-responsable">
                                                                <div class="responsable-avatar" style="background-color: <?php echo getAvatarColor($egreso['responsable']); ?>;">
                                                                    <?php echo substr($egreso['responsable'], 0, 2); ?>
                                                                </div>
                                                                <span class="badge bg-info"><?php echo $egreso['responsable']; ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="category-badge" style="background-color: <?php echo $color_categoria; ?>;">
                                                            <i class="<?php echo $categorias_principales[$categoria_principal]['icon']; ?> me-1"></i>
                                                            <?php echo $egreso['categoria']; ?>
                                                        </div>
                                                        <div class="date-badge">
                                                            <i class="fas fa-calendar me-1"></i>
                                                            <?php echo date('d/m/Y', strtotime($egreso['fecha'])); ?>
                                                        </div>
                                                        <?php if ($proyecto_seleccionado == 'todos'): ?>
                                                            <span class="badge bg-dark">
                                                                <i class="fas fa-building me-1"></i>
                                                                <?php echo $egreso['proyecto_nombre']; ?>
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if ($puede_eliminar): ?>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-edit me-1"></i>Editable
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="expense-header-right">
                                                    <div class="amount-display">
                                                        <?php echo formatoSoles($egreso['monto']); ?>
                                                    </div>
                                                    <?php if ($puede_eliminar): ?>
                                                        <div class="expense-actions">
                                                            <button type="button" class="btn btn-sm btn-outline-danger"
                                                                    onclick="confirmarEliminacion(<?php echo $egreso['id']; ?>, '<?php echo htmlspecialchars(addslashes($egreso['categoria'])); ?>', '<?php echo formatoSoles($egreso['monto']); ?>')">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <div class="expense-body">
                                                    <?php
// MÓDULO RH: badge de estado
if (!empty($egreso['estado_rh']) || !empty($egreso['usuario_responsable_rh'])):
    $rh_estado = $egreso['estado_rh'] ?? 'pendiente';
    $rh_colores = ['pendiente'=>'#dc3545','sustentado'=>'#28a745','observado'=>'#ffc107'];
    $rh_iconos  = ['pendiente'=>'fa-clock','sustentado'=>'fa-check-circle','observado'=>'fa-exclamation-triangle'];
    $rh_color   = $rh_colores[$rh_estado] ?? '#dc3545';
    $rh_icono   = $rh_iconos[$rh_estado]  ?? 'fa-clock';
    $rh_usuario = htmlspecialchars($egreso['usuario_responsable_rh'] ?? '');
    $rh_archivo = htmlspecialchars($egreso['nombre_original_rh'] ?? '');
    $rh_fecha   = !empty($egreso['fecha_subida_rh']) ? date('d/m/Y H:i', strtotime($egreso['fecha_subida_rh'])) : '';
    $rh_obs     = htmlspecialchars($egreso['observacion_rh'] ?? '');
?>
<div class="mb-2">
    <span class="badge" style="background:<?= $rh_color ?>;padding:0.4rem 0.9rem;border-radius:20px;font-size:0.78rem;">
        <i class="fas <?= $rh_icono ?> me-1"></i>RH <?= ucfirst($rh_estado) ?>
    </span>
    <?php if ($rh_usuario): ?>
        <span class="badge bg-secondary ms-1">
            <i class="fas fa-user me-1"></i><?= $rh_usuario ?>
        </span>
    <?php endif; ?>
    <?php if ($rh_archivo): ?>
        <br><small class="text-muted ms-1"><i class="fas fa-paperclip me-1"></i><?= $rh_archivo ?></small>
    <?php endif; ?>
    <?php if ($rh_fecha): ?>
        <small class="text-muted ms-2"><i class="fas fa-calendar me-1"></i><?= $rh_fecha ?></small>
    <?php endif; ?>
    <?php if ($rh_obs): ?>
        <br><small class="text-warning ms-1"><i class="fas fa-comment me-1"></i><?= $rh_obs ?></small>
    <?php endif; ?>
    <?php
    // ADMIN puede observar el RH
    if ($es_admin && !empty($egreso['estado_rh'])):
        $proj_bd = $egreso['proyecto_bd'] ?? $proyecto_seleccionado;
    ?>
<button class="btn btn-xs btn-outline-warning ms-2" style="font-size:0.75rem;padding:2px 8px;"
    onclick="observarRHDetalle(<?= $egreso['id'] ?>, '<?= addslashes($egreso['archivo_rh'] ?? '') ?>', '<?= addslashes($egreso['nombre_original_rh'] ?? '') ?>', '<?= $egreso['estado_rh'] ?? 'pendiente' ?>', '<?= addslashes($egreso['observacion_rh'] ?? '') ?>', '<?= $egreso['proyecto_bd'] ?? $proyecto_seleccionado ?>')">
    <i class="fas fa-eye me-1"></i>Observar
</button>
<button class="btn btn-xs btn-outline-success ms-1" style="font-size:0.75rem;padding:2px 8px;"
    onclick="document.getElementById('subirRH2_<?= $egreso['id'] ?>').click()">
    <i class="fas fa-upload me-1"></i>Subir RH
</button>
<?php if ($rh_estado === 'sustentado'): ?>
<form method="POST" style="display:inline;">
    <input type="hidden" name="eliminar_rh" value="1">
    <input type="hidden" name="egreso_id" value="<?= $egreso['id'] ?>">
    <input type="hidden" name="proyecto" value="<?= $proj_bd ?>">
    <button type="submit" class="btn btn-xs btn-outline-danger ms-1" style="font-size:0.75rem;padding:2px 8px;"
        onclick="return confirm('¿Eliminar el RH subido? Volverá a estado pendiente.')">
        <i class="fas fa-trash me-1"></i>Eliminar RH
    </button>
</form>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data" style="display:inline;">
    <input type="hidden" name="egreso_id" value="<?= $egreso['id'] ?>">
    <input type="hidden" name="proyecto" value="<?= $proj_bd ?>">
    <input type="hidden" name="subir_rh" value="1">
    <input type="file" id="subirRH2_<?= $egreso['id'] ?>" name="archivo" 
           style="display:none;" accept=".pdf,.jpg,.jpeg,.png" 
           onchange="this.form.submit()">
</form>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php
// MÓDULO BOLETA: badge de estado — solo mostrar si RH no está sustentado
if (($egreso['estado_rh'] ?? '') !== 'sustentado' && (!empty($egreso['estado_boleta']) || !empty($egreso['usuario_responsable_boleta']))):
    $b_estado = $egreso['estado_boleta'] ?? 'pendiente';
    $b_colores = ['pendiente'=>'#0d6efd','sustentado'=>'#28a745','observado'=>'#ffc107'];
    $b_iconos  = ['pendiente'=>'fa-clock','sustentado'=>'fa-check-circle','observado'=>'fa-exclamation-triangle'];
    $b_color   = $b_colores[$b_estado] ?? '#0d6efd';
    $b_icono   = $b_iconos[$b_estado]  ?? 'fa-clock';
    $b_usuario = htmlspecialchars($egreso['usuario_responsable_boleta'] ?? '');
    $b_archivo = htmlspecialchars($egreso['nombre_original_boleta'] ?? '');
    $b_fecha   = !empty($egreso['fecha_subida_boleta']) ? date('d/m/Y H:i', strtotime($egreso['fecha_subida_boleta'])) : '';
    $b_obs     = htmlspecialchars($egreso['observacion_boleta'] ?? '');
?>
<div class="mb-2">
    <span class="badge" style="background:<?= $b_color ?>;padding:0.4rem 0.9rem;border-radius:20px;font-size:0.78rem;">
        <i class="fas <?= $b_icono ?> me-1"></i>Boleta <?= ucfirst($b_estado) ?>
    </span>
    <?php if ($b_usuario): ?>
        <span class="badge bg-secondary ms-1">
            <i class="fas fa-user me-1"></i><?= $b_usuario ?>
        </span>
    <?php endif; ?>
    <?php if ($b_archivo): ?>
        <br><small class="text-muted ms-1"><i class="fas fa-paperclip me-1"></i><?= $b_archivo ?></small>
    <?php endif; ?>
    <?php if ($b_fecha): ?>
        <small class="text-muted ms-2"><i class="fas fa-calendar me-1"></i><?= $b_fecha ?></small>
    <?php endif; ?>
    <?php if ($b_obs): ?>
        <br><small class="text-warning ms-1"><i class="fas fa-comment me-1"></i><?= $b_obs ?></small>
    <?php endif; ?>
    <?php if ($es_admin && !empty($egreso['estado_boleta'])):
        $proj_bd_b = $egreso['proyecto_bd'] ?? $proyecto_seleccionado; ?>
    <button class="btn btn-xs btn-outline-warning ms-2" style="font-size:0.75rem;padding:2px 8px;"
        onclick="observarRHDetalle(<?= $egreso['id'] ?>, '<?= addslashes($egreso['archivo_boleta'] ?? $egreso['archivo_rh'] ?? '') ?>', '<?= addslashes($egreso['nombre_original_boleta'] ?? $egreso['nombre_original_rh'] ?? '') ?>', '<?= $egreso['estado_boleta'] ?? $egreso['estado_rh'] ?? 'pendiente' ?>', '<?= addslashes($egreso['observacion_rh'] ?? '') ?>', '<?= $egreso['proyecto_bd'] ?? $proyecto_seleccionado ?>')">
        <i class="fas fa-eye me-1"></i>Observar
    </button>
<button class="btn btn-xs btn-outline-success ms-1" style="font-size:0.75rem;padding:2px 8px;"
    onclick="document.getElementById('subirBoleta_<?= $egreso['id'] ?>').click()">
    <i class="fas fa-upload me-1"></i>Subir RH
</button>
<form method="POST" enctype="multipart/form-data" style="display:inline;">
    <input type="hidden" name="egreso_id" value="<?= $egreso['id'] ?>">
    <input type="hidden" name="proyecto" value="<?= $proj_bd_b ?>">
    <input type="hidden" name="subir_rh" value="1">
    <input type="file" id="subirBoleta_<?= $egreso['id'] ?>" name="archivo" 
           style="display:none;" accept=".pdf,.jpg,.jpeg,.png" 
           onchange="this.form.submit()">
</form>
    <?php endif; ?>
</div>
<?php endif; ?>
                                                    <?php if (!empty($egreso['descripcion'])): ?>
                                                        <p class="expense-desc">
                                                            <i class="fas fa-quote-left me-1"></i>
                                                            <?php echo htmlspecialchars($egreso['descripcion']); ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Alerta RH faltante para Comisión/Planilla -->
                                                    <?php if (in_array($egreso['categoria'], ['Comisión', 'Planilla']) && $egreso['total_archivos'] == 0): ?>
                                                        <div class="alert alert-warning alert-sm py-1 px-2 mb-2" style="font-size:0.82rem;">
                                                            <i class="fas fa-exclamation-triangle me-1"></i>
                                                            <?php echo $egreso['categoria'] === 'Comisión' ? 'Falta adjuntar Recibo de Honorarios (RH)' : 'Falta adjuntar Voucher de Planilla'; ?>
                                                        </div>
                                                    <?php endif; ?>

                                                    <!-- Información de archivos -->
                                                    <?php if ($egreso['total_archivos'] > 0): ?>
                                                        <div class="mb-3">
                                                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleArchivos(<?php echo $egreso['id']; ?>)">
                                                                <i class="fas fa-paperclip me-1"></i>
                                                                Ver <?php echo $egreso['total_archivos']; ?> archivo(s)
                                                            </button>

                                                            <div class="mt-2" style="display: none;" id="archivos-<?php echo $egreso['id']; ?>">
                                                                <?php while ($archivo = $archivos_result->fetch_assoc()):
                                                                    $ext_arch = strtolower(pathinfo($archivo['nombre_original'], PATHINFO_EXTENSION));
                                                                    $es_img = in_array($ext_arch, ['jpg','jpeg','png','gif','webp']);
                                                                    $es_pdf = ($ext_arch === 'pdf');
                                                                    $icono_arch = $es_pdf ? 'fa-file-pdf text-danger' : ($es_img ? 'fa-file-image text-success' : 'fa-file-alt text-primary');
                                                                    $ruta_arch = 'uploads/' . $archivo['nombre_archivo'];
                                                                ?>
                                                                    <div class="file-item-v2">
                                                                        <div class="file-info-click"
                                                                             onclick="abrirVisorArchivo('<?php echo $ruta_arch; ?>', '<?php echo htmlspecialchars(addslashes($archivo['nombre_original'])); ?>', '<?php echo $ext_arch; ?>', '<?php echo $archivo['id']; ?>', '<?php echo $proyecto_seleccionado; ?>')">
                                                                            <i class="fas <?php echo $icono_arch; ?> file-icon-big"></i>
                                                                            <div class="file-meta">
                                                                                <div class="fw-semibold file-nombre"><?php echo htmlspecialchars($archivo['nombre_original']); ?></div>
                                                                                <small class="text-muted"><?php echo formatearTamano($archivo['tamaño_archivo']); ?> · <?php echo strtoupper($ext_arch); ?></small>
                                                                            </div>
                                                                            <span class="file-eye"><i class="fas fa-eye me-1"></i>Ver</span>
                                                                        </div>
                                                                        <div class="file-actions-btns">
                                                                            <a href="?descargar=1&archivo_id=<?php echo $archivo['id']; ?>&proyecto=<?php echo $egreso['proyecto_bd'] ?? $proyecto_seleccionado; ?>"
                                                                               class="btn btn-sm btn-outline-success" title="Descargar">
                                                                                <i class="fas fa-download"></i>
                                                                            </a>
                                                                            <?php if ($puede_eliminar): ?>
                                                                            <form method="POST" style="display:inline;" onsubmit="return confirm('¿Eliminar este archivo?');">
                                                                                <input type="hidden" name="eliminar_archivo" value="1">
                                                                                <input type="hidden" name="archivo_id" value="<?php echo $archivo['id']; ?>">
                                                                                <input type="hidden" name="proyecto" value="<?php echo $egreso['proyecto_bd'] ?? $proyecto_seleccionado; ?>">
                                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                                                                    <i class="fas fa-trash-alt"></i>
                                                                                </button>
                                                                            </form>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                <?php endwhile; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                            </div>

                                            <!-- Pie: subir archivo + eliminar (móvil) -->
                                            <div class="expense-footer">
                                                <?php if ($puede_eliminar || $es_admin): ?>
                                                    <form method="POST" enctype="multipart/form-data" class="upload-form" id="uploadForm-<?php echo $egreso['id']; ?>">
                                                        <input type="hidden" name="subir_archivo" value="1">
                                                        <input type="hidden" name="egreso_id" value="<?php echo $egreso['id']; ?>">
                                                        <input type="hidden" name="proyecto" value="<?php echo $egreso['proyecto_bd'] ?? $proyecto_seleccionado; ?>">
                                                        <input type="file" name="archivo" id="fileInput-<?php echo $egreso['id']; ?>"
                                                               accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt"
                                                               style="display:none;"
                                                               onchange="subirArchivoAuto(this, <?php echo $egreso['id']; ?>)">
                                                        <button type="button" class="btn btn-outline-success btn-sm"
                                                                id="btnSubir-<?php echo $egreso['id']; ?>"
                                                                onclick="document.getElementById('fileInput-<?php echo $egreso['id']; ?>').click()">
                                                            <i class="fas fa-cloud-upload-alt me-1"></i>Subir Archivo
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <div class="text-muted small">
                                                        <i class="fas fa-lock me-2"></i>Solo el responsable puede modificar este egreso
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Zona de eliminación para móviles -->
                                                <?php if ($puede_eliminar): ?>
                                                    <div class="delete-section d-md-none w-100 mt-2">
                                                        <div class="delete-warning">
                                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                                            Puedes eliminar este egreso si cometiste un error al registrarlo.
                                                        </div>
                                                        <button type="button" class="btn btn-danger-custom btn-sm w-100"
                                                                onclick="confirmarEliminacion(<?php echo $egreso['id']; ?>, '<?php echo htmlspecialchars(addslashes($egreso['categoria'])); ?>', '<?php echo formatoSoles($egreso['monto']); ?>', '<?php echo $egreso['proyecto_bd'] ?? $proyecto_seleccionado; ?>')">
                                                            <i class="fas fa-trash-alt me-2"></i>Eliminar Egreso
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== MODAL OBSERVAR RH / SUSTENTO A DETALLE ===== -->
<div class="modal fade" id="modalObservarRH" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;overflow:hidden;">
            <div class="modal-header" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:white;border:none;">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-file-search me-2"></i>Detalle del Sustento / RH
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="row g-0" style="min-height:580px;">

                    <!-- COLUMNA IZQUIERDA: visor -->
                    <div class="col-lg-8 d-flex flex-column" style="background:#1e1e2e;">
                        <div class="px-3 py-2 d-flex align-items-center gap-2" style="background:rgba(255,255,255,0.06);border-bottom:1px solid rgba(255,255,255,0.08);">
                            <i class="fas fa-file-alt text-warning"></i>
                            <span id="nombreArchivoRH" class="text-white fw-semibold" style="font-size:.85rem;word-break:break-all;"></span>
                        </div>
                        <div id="visorArchivoRH" class="d-flex align-items-center justify-content-center p-3" style="flex-grow:1">
                            <span class="text-secondary"><i class="fas fa-spinner fa-spin fa-2x"></i></span>
                        </div>
                    </div>

                    <!-- COLUMNA DERECHA: acciones -->
                    <div class="col-lg-4 border-start d-flex flex-column">
                        <div class="p-4 overflow-auto" style="flex-grow:1">

                            <!-- Badge estado -->
                            <div class="mb-3">
                                <small class="text-uppercase text-muted fw-bold" style="font-size:.7rem;letter-spacing:.5px;">Estado actual</small>
                                <div id="estadoRHBadge" class="mt-1"></div>
                            </div>

                            <!-- Abrir en nueva pestaña -->
                            <a id="btnAbrirNuevaTab" href="#" target="_blank" class="btn btn-outline-secondary btn-sm w-100 mb-4">
                                <i class="fas fa-external-link-alt me-1"></i>Abrir en nueva pestaña
                            </a>

                            <!-- Formulario observación + estado -->
                            <form method="POST" id="formObservacionRH">
                                <input type="hidden" name="guardar_observacion_rh" value="1">
                                <input type="hidden" name="egreso_id" id="obsEgresoId">
                                <input type="hidden" name="proyecto" id="obsProyecto">

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" style="font-size:.85rem;">
                                        <i class="fas fa-exchange-alt text-warning me-1"></i>Cambiar estado
                                    </label>
                                    <select name="estado_rh_nuevo" class="form-select form-select-sm" id="selectEstadoRH">
                                        <option value="">-- Sin cambio --</option>
                                        <option value="pendiente">⏳ Pendiente</option>
                                        <option value="sustentado">✅ Sustentado</option>
                                        <option value="observado">⚠️ Observado</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" style="font-size:.85rem;">
                                        <i class="fas fa-pencil-alt text-primary me-1"></i>Observación / Comentario
                                    </label>
                                    <textarea name="observacion_rh" id="textObservacionRH" class="form-control form-control-sm"
                                              rows="4" placeholder="Escribe tu observación aquí..."></textarea>
                                </div>

                                <button type="submit" class="btn btn-warning w-100 mb-3 fw-bold">
                                    <i class="fas fa-save me-2"></i>Guardar observación
                                </button>
                            </form>

                            <hr class="my-3">

                            <!-- Cargar nuevo sustento (PDF o imagen) -->
                            <div>
                                <label class="form-label fw-semibold" style="font-size:.85rem;">
                                    <i class="fas fa-cloud-upload-alt text-success me-1"></i>Cargar nuevo sustento
                                </label>
                                <p class="text-muted" style="font-size:.78rem;">PDF, JPG o PNG — máx. 10 MB.<br>Reemplaza el archivo anterior.</p>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="subir_rh" value="1">
                                    <input type="hidden" name="egreso_id" id="subirRHEgresoId">
                                    <input type="hidden" name="proyecto"  id="subirRHProyecto">
                                    <div class="mb-2">
                                        <input type="file" name="archivo" class="form-control form-control-sm"
                                               accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-bold">
                                        <i class="fas fa-upload me-2"></i>Subir sustento
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
<!-- ===== FIN MODAL OBSERVAR RH ===== -->

    <!-- ===== MODAL VISOR DE ARCHIVOS ===== -->
<div class="modal fade" id="modalVisorArchivo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;overflow:hidden;">
            <div class="modal-header" style="background:linear-gradient(135deg,#0d6efd,#0a58ca);color:white;border:none;padding:1rem 1.5rem;">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" id="tituloModalVisor">
                    <i class="fas fa-file" id="iconoModalVisor"></i>
                    <span id="nombreModalVisor" style="font-size:.95rem;word-break:break-all;"></span>
                </h5>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a id="btnDescargarModalVisor" href="#" class="btn btn-light btn-sm fw-semibold">
                        <i class="fas fa-download me-1"></i>Descargar
                    </a>
                    <a id="btnNuevaTabModalVisor" href="#" target="_blank" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-external-link-alt me-1"></i>Nueva pestaña
                    </a>
                    <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-0" style="background:#1e1e2e;min-height:520px;display:flex;align-items:center;justify-content:center;">
                <div id="contenidoModalVisor" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:1rem;"></div>
            </div>
        </div>
    </div>
</div>
<!-- ===== FIN MODAL VISOR DE ARCHIVOS ===== -->

    <!-- Modal de Confirmación de Eliminación -->
<div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="z-index: 1060;">
            <div class="modal-header modal-header-danger">
                <h5 class="modal-title" id="modalEliminarLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>¡Atención!</strong> Esta acción no se puede deshacer.
                </div>
                
                <p class="mb-3">¿Estás seguro de que deseas eliminar el siguiente egreso?</p>
                
                <div class="card bg-light">
                    <div class="card-body">
                        <div class="row mb-2">
                            <div class="col-sm-4">
                                <strong>Categoría:</strong>
                            </div>
                            <div class="col-sm-8">
                                <span id="categoriaEliminar"></span>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <strong>Monto:</strong>
                            </div>
                            <div class="col-sm-8">
                                <span id="montoEliminar" class="text-danger fw-bold"></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-file me-1"></i>
                        También se eliminarán todos los archivos asociados a este egreso.
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Cancelar
                </button>
                <form method="POST" id="formEliminar" style="display: inline;">
                    <input type="hidden" name="eliminar_egreso" value="1">
                    <input type="hidden" name="egreso_id" id="egresoIdEliminar">
                    <input type="hidden" name="proyecto" value="<?php echo $proyecto_seleccionado; ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash-alt me-1"></i>Sí, Eliminar
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

    <!-- Footer -->
    <footer class="text-center py-4 mt-5">
        <div class="container">
            <p class="text-muted mb-0">
                © <?php echo date('Y'); ?> Inmobiliaria Beatriz Campos - de Gestión de Egresos
                <br>
                <small>
                    Usuario: <?php echo $usuario_actual; ?> | Responsable: <?php echo $responsable_usuario ?? 'No asignado'; ?>
                    <?php if (!$es_admin): ?>
                        | <i class="fas fa-edit text-success"></i> Puedes eliminar tus egresos
                    <?php endif; ?>
                </small>
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Configuración de responsables por categoría
const responsablesPorCategoria = <?php echo json_encode($responsables_por_categoria_proyecto); ?>;
const esAdmin = <?php echo $es_admin ? 'true' : 'false'; ?>;
        const responsableUsuario = '<?php echo $responsable_usuario ?? ''; ?>';
        
        // Función para cambiar proyecto
        function cambiarProyecto() {
            const selector = document.getElementById('selectorProyecto');
            const proyecto = selector.value;
            const vista = '<?php echo $vista; ?>';
            
            let url = '?proyecto=' + proyecto + '&vista=' + vista;
            
            // Solo agregar filtro de responsable si es admin
            if (esAdmin) {
                const filtro = document.getElementById('filtroResponsable')?.value;
                if (filtro) {
                    url += '&responsable=' + filtro;
                }
            }
            
            window.location.href = url;
        }

        // Función para filtrar por responsable (solo para admins)
        function filtrarPorResponsable(responsable = null) {
            if (!esAdmin) {
                console.log('Función no disponible para usuarios no administradores');
                return;
            }
            
            const selector = document.getElementById('filtroResponsable');
            const proyecto = '<?php echo $proyecto_seleccionado; ?>';
            const vista = '<?php echo $vista; ?>';
            
            if (responsable) {
                selector.value = responsable;
            }
            
            const filtro = responsable || selector.value;
            let url = '?proyecto=' + proyecto + '&vista=' + vista;
            if (filtro) {
                url += '&responsable=' + filtro;
            }
            
            window.location.href = url;
        }

        // Función para cambiar vista
        function cambiarVista(nuevaVista) {
            const proyecto = '<?php echo $proyecto_seleccionado; ?>';
            let url = '?proyecto=' + proyecto + '&vista=' + nuevaVista;
            
            // Solo agregar filtro si es admin
            if (esAdmin) {
                const filtro = '<?php echo $responsable_filtro; ?>';
                if (filtro) {
                    url += '&responsable=' + filtro;
                }
            }
            
            window.location.href = url;
        }

        // Función para limpiar filtros (solo para admins)
        function limpiarFiltros() {
            if (!esAdmin) return;
            
            const proyecto = '<?php echo $proyecto_seleccionado; ?>';
            const vista = '<?php echo $vista; ?>';
            window.location.href = '?proyecto=' + proyecto + '&vista=' + vista;
        }

function confirmarEliminacion(egresoId, categoria, monto, proyectoBD) {
    // ✅ Cerrar todos los modales previos
    const modalsAbiertos = document.querySelectorAll('.modal.show');
    modalsAbiertos.forEach(m => {
        const modalInstance = bootstrap.Modal.getInstance(m);
        if (modalInstance) modalInstance.hide();
    });
    
    // ✅ Remover backdrops huérfanos
    document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
    
    // ✅ Limpiar body
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
    
    // ✅ Esperar a que todo se limpie
    setTimeout(() => {
        document.getElementById('egresoIdEliminar').value = egresoId;
        
        if (proyectoBD) {
            const inputProyecto = document.querySelector('#formEliminar input[name="proyecto"]');
            if (inputProyecto) {
                inputProyecto.value = proyectoBD;
            }
        }
        
        document.getElementById('categoriaEliminar').textContent = categoria;
        document.getElementById('montoEliminar').textContent = monto;
        
        const modalElement = document.getElementById('modalEliminar');
        
        // ✅ Destruir instancia previa
        const oldModal = bootstrap.Modal.getInstance(modalElement);
        if (oldModal) oldModal.dispose();
        
        // ✅ Crear nueva instancia
        const modal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false,
            focus: true
        });
        
        // ✅ Forzar z-index antes de mostrar
        modalElement.style.zIndex = '1055';
        modalElement.style.display = 'block';
        
        modal.show();
        
        // ✅ Ajustar todo después de mostrar
        setTimeout(() => {
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.style.zIndex = '1040';
                backdrop.style.pointerEvents = 'none';
            }
            
            modalElement.style.zIndex = '1055';
            
            const modalDialog = modalElement.querySelector('.modal-dialog');
            if (modalDialog) modalDialog.style.zIndex = '1056';
            
            const modalContent = modalElement.querySelector('.modal-content');
            if (modalContent) modalContent.style.zIndex = '1057';
            
            // ✅ Forzar botones clickeables
            const buttons = modalElement.querySelectorAll('button, form');
            buttons.forEach(btn => {
                btn.style.zIndex = '1059';
                btn.style.pointerEvents = 'auto';
                btn.style.position = 'relative';
            });
            
            console.log('✅ Modal configurado - ID:', egresoId);
            
        }, 150);
        
    }, 350);
}

        // Función para mostrar/ocultar archivos
        function toggleArchivos(egresoId) {
            const archivos = document.getElementById('archivos-' + egresoId);
            const isVisible = archivos.style.display !== 'none';
            
            if (isVisible) {
                archivos.style.display = 'none';
            } else {
                archivos.style.display = 'block';
                archivos.style.animation = 'fadeIn 0.3s ease-in-out';
            }
        }
// Función eliminada - Ya no se necesita actualizar responsables

        // Validación del formulario
        (function() {
            'use strict';
            
            const form = document.getElementById('formEgreso');
            if (form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            }
        })();

        // Animaciones de entrada para las tarjetas
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.expense-card, .responsable-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1
            });

            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
                observer.observe(card);
            });

            // Información del sistema de usuarios
            console.log('=== INFORMACIÓN DEL SISTEMA ===');
            console.log('Usuario actual:', '<?php echo $usuario_actual; ?>');
            console.log('Responsable asignado:', responsableUsuario);
            console.log('Es administrador:', esAdmin);
            console.log('Puede eliminar egresos:', esAdmin || 'solo propios');
            console.log('============================');
        });

        // Notificaciones y confirmaciones mejoradas
        let isSubmitting = false;

        // Marcar como enviando cuando cualquier formulario se envía (solo si no fue cancelado)
        document.addEventListener('submit', function(e) {
            if (!e.defaultPrevented) {
                isSubmitting = true;
            }
        });

        // Marcar como enviando cuando un input[type=file] con onchange="this.form.submit()" cambia
        document.addEventListener('change', function(e) {
            if (e.target && e.target.type === 'file') {
                isSubmitting = true;
            }
        });

        // Solo mostrar diálogo de salida cuando se accede directamente (no desde iframe)
        if (window === window.top) {
            window.addEventListener('beforeunload', function(e) {
                if (isSubmitting) return;

                const formsWithData = document.querySelectorAll('form input:not([type="hidden"]), form textarea, form select');
                let hasData = false;

                formsWithData.forEach(input => {
                    if (input.value && input.value.trim() !== '' && input.defaultValue !== input.value) {
                        hasData = true;
                    }
                });

                if (hasData) {
                    e.preventDefault();
                    e.returnValue = '¿Estás seguro de que deseas salir? Los datos no guardados se perderán.';
                    return e.returnValue;
                }
            });
        }

        // Función de ayuda para mostrar información de permisos
        function mostrarPermisos() {
            let mensaje = `PERMISOS DEL USUARIO:\n\n`;
            mensaje += `Usuario: <?php echo $usuario_actual; ?>\n`;
            mensaje += `Responsable: ${responsableUsuario}\n`;
            mensaje += `Es Admin: ${esAdmin ? 'Sí' : 'No'}\n\n`;
            
            if (esAdmin) {
                mensaje += `PERMISOS DE ADMINISTRADOR:\n`;
                mensaje += `- Ver todos los egresos\n`;
                mensaje += `- Eliminar cualquier egreso\n`;
                mensaje += `- Filtrar por responsable\n`;
                mensaje += `- Asignar egresos a cualquier responsable\n`;
            } else {
                mensaje += `PERMISOS DE USUARIO ESTÁNDAR:\n`;
                mensaje += `- Ver solo tus egresos\n`;
                mensaje += `- Eliminar solo tus egresos\n`;
                mensaje += `- Los egresos se asignan automáticamente a tu responsabilidad\n`;
            }
            
            alert(mensaje);
        }

        // Activar ayuda de permisos con Ctrl+Shift+P
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.shiftKey && e.key === 'P') {
                e.preventDefault();
                mostrarPermisos();
            }
        });

        // Mejorar experiencia de usuario con tooltips
        document.addEventListener('DOMContentLoaded', function() {
            // Agregar tooltips a elementos importantes
            const elementsWithTooltip = [
                {
                    selector: '.expense-actions .btn-outline-danger',
                    title: 'Eliminar este egreso (solo tú puedes hacerlo)'
                },
                {
                    selector: '.badge:contains("Editable")',
                    title: 'Puedes modificar o eliminar este egreso'
                },
                {
                    selector: '.user-info-badge',
                    title: esAdmin ? 'Acceso de administrador - Puedes ver y editar todos los egresos' : 'Usuario estándar - Solo puedes ver y editar tus propios egresos'
                }
            ];

            // Agregar efecto de highlight a egresos eliminables
            const expenseCards = document.querySelectorAll('.expense-card');
            expenseCards.forEach(card => {
                const deleteButton = card.querySelector('.expense-actions .btn-outline-danger');
                if (deleteButton) {
                    card.classList.add('editable-expense');
                    card.style.borderLeftWidth = '6px';
                }
            });
        });

        // Agregar estilos dinámicos para egresos editables
        const dynamicStyles = `
            .editable-expense {
                border-left-color: #28a745 !important;
                box-shadow: 0 5px 15px rgba(40, 167, 69, 0.1) !important;
            }
            
            .editable-expense:hover {
                border-left-color: #218838 !important;
                box-shadow: 0 8px 25px rgba(40, 167, 69, 0.2) !important;
            }
        `;

        const styleElement = document.createElement('style');
        styleElement.textContent = dynamicStyles;
        document.head.appendChild(styleElement);
        // Actualizar texto de ayuda según fuente seleccionada
document.getElementById('selectFuente')?.addEventListener('change', function() {
    const textoAyuda = document.getElementById('textoAyuda');
    const divCategoria = document.getElementById('divCategoria');
    const selectCategoria = document.getElementById('selectCategoria');
    
    if (this.value === 'caja_personal') {
        divCategoria.style.display = 'block';
        selectCategoria.required = true;
        textoAyuda.innerHTML = '<strong>💰 Caja Personal:</strong> El monto se descontará de tu saldo de requerimientos aprobados.';
        textoAyuda.style.borderLeftColor = '#E91E8C';
        textoAyuda.style.background = 'linear-gradient(135deg, #e3f2fd 0%, #e8eaf6 100%)';
    } else if (this.value === 'caja_chica') {
        divCategoria.style.display = 'block';
        selectCategoria.required = true;
        textoAyuda.innerHTML = '<strong>🏦 Caja Chica Asignada:</strong> El monto se descontará de tu caja chica asignada. Selecciona categoría y proyecto para clasificar correctamente el gasto.';
        textoAyuda.style.borderLeftColor = '#f5576c';
        textoAyuda.style.background = 'linear-gradient(135deg, #fff3e0 0%, #fce4ec 100%)';
    }else if (this.value === 'caja_general') {
    // MOSTRAR CATEGORÍA
    divCategoria.style.display = 'block';
    selectCategoria.required = true;
    
    // RESPONSABLE ES OPCIONAL (no hacer nada, dejar visible)
    if (selectResponsable) {
        selectResponsable.required = false; // NO obligatorio para Caja General
    }
    
    textoAyuda.innerHTML = '<strong>🏛️ Caja General:</strong> Gasto centralizado. Categoría obligatoria, responsable opcional.';
    textoAyuda.style.borderLeftColor = '#8b5cf6';
    textoAyuda.style.background = 'linear-gradient(135deg, #f3e8ff 0%, #ede9fe 100%)';
}
});

// Ejecutar al cargar la página para aplicar estado inicial
document.addEventListener('DOMContentLoaded', function() {
    const selectFuente = document.getElementById('selectFuente');
    if (selectFuente) {
        selectFuente.dispatchEvent(new Event('change'));
    }
});
// ========== DATOS DE PROVEEDORES PARA JAVASCRIPT ==========
const proveedoresData = <?php echo json_encode($proveedores_disponibles); ?>;

// Función para actualizar proveedores según subcategoría
function actualizarProveedores() {
    const categoriaSelect = document.getElementById('selectCategoria');
    const proveedorSelect = document.getElementById('selectProveedor');
    const divProveedor = document.getElementById('divProveedor');
    
    const subcategoriaSeleccionada = categoriaSelect.value;
    
    // Limpiar opciones
    proveedorSelect.innerHTML = '<option value="">-- Seleccionar proveedor --</option>';
    
    if (subcategoriaSeleccionada) {
        // Filtrar proveedores por subcategoría
        const proveedoresFiltrados = proveedoresData.filter(p => p.subcategoria === subcategoriaSeleccionada);
        
        if (proveedoresFiltrados.length > 0) {
            // Mostrar el campo de proveedor
            divProveedor.style.display = 'block';
            
            // Agregar opciones
            proveedoresFiltrados.forEach(function(proveedor) {
                const option = document.createElement('option');
                option.value = proveedor.id;
                option.textContent = proveedor.nombre_empresa;
                proveedorSelect.appendChild(option);
            });
        } else {
            // Ocultar si no hay proveedores
            divProveedor.style.display = 'none';
        }
    } else {
        // Ocultar si no hay categoría seleccionada
        divProveedor.style.display = 'none';
    }
}

// Agregar evento al select de categoría
document.getElementById('selectCategoria')?.addEventListener('change', actualizarProveedores);
// ========== FILTRO DE FECHAS DINÁMICO ==========
document.getElementById('selectFiltroFecha')?.addEventListener('change', function() {
    const divDesde = document.getElementById('divFechaDesde');
    const divHasta = document.getElementById('divFechaHasta');
    
    if (this.value === 'personalizado') {
        divDesde.style.display = 'block';
        divHasta.style.display = 'block';
    } else {
        divDesde.style.display = 'none';
        divHasta.style.display = 'none';
    }
}); // ✅ CIERRE CORRECTO

// ========== EXPORTAR A EXCEL ==========
function exportarExcel() {
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    if (confirm(`¿Exportar egresos?\n\n📁 ${nombreProyecto}\n📅 ${fechaDesde} a ${fechaHasta}`)) {
        window.open(`egresosexcelgererales.php?proyecto=${proyecto}&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}`, '_blank');
    }
}
// ========== CAMPOS DINÁMICOS PARA SUNAT (SOLO 2 CAMPOS - SIN TIPO DE COMPROBANTE) ==========
document.getElementById('selectCategoria')?.addEventListener('change', function() {
    const categoriaSeleccionada = this.value;
    const cardComprobante = document.getElementById('cardComprobante');
    const tituloComprobante = document.getElementById('tituloComprobante');
    
    // Elementos a ocultar/mostrar
    const campoSerie = document.getElementById('campoSerie');
    const campoNumero = document.getElementById('campoNumero');
    const camposGenerales = document.getElementById('camposGenerales');
    const camposCompraGenerales = document.getElementById('camposCompraGenerales');
    const camposBoleta = document.getElementById('camposBoleta');
    const camposRecibo = document.getElementById('camposRecibo');
    
    // ✅ NUEVO: Campo del select de tipo de comprobante
    const campoTipoComprobante = campoSerie.parentElement.querySelector('.col-md-4');
    
    // ========== AFP-NETA ==========
    if (categoriaSeleccionada === 'AFP-NETA') {
        cardComprobante.style.borderLeftColor = '#dc3545';
        tituloComprobante.innerHTML = '<i class="fas fa-landmark text-danger me-2"></i>Pago AFP-NETA';
        
        // ✅ OCULTAR TODO EXCEPTO LOS 2 CAMPOS
        if (campoTipoComprobante) campoTipoComprobante.style.display = 'none';
        campoSerie.style.display = 'none';
        campoNumero.style.display = 'block';
        camposGenerales.style.display = 'none';
        camposCompraGenerales.style.display = 'none';
        camposBoleta.style.display = 'none';
        camposRecibo.style.display = 'none';
        
        // ✅ CAMBIAR LABELS
        campoNumero.querySelector('label').innerHTML = '<i class="fas fa-hashtag text-danger me-2"></i>NÚMERO DE PAGO SUNAT';
        campoNumero.querySelector('input').placeholder = 'N°XXXXXXXXXX';
        
        // ✅ AGREGAR CAMPO "TIPO DE PAGO"
        if (!document.getElementById('campoTipoPagoSunat')) {
            const divTipoPago = document.createElement('div');
            divTipoPago.id = 'campoTipoPagoSunat';
            divTipoPago.className = 'col-md-12 mb-3';
            divTipoPago.innerHTML = `
                <label class="form-label fw-semibold">
                    <i class="fas fa-money-check text-danger me-2"></i>TIPO DE PAGO
                </label>
                <input type="text" name="tipo_pago_sunat" class="form-control" placeholder="Ticket de Pago AFP-NETA">
            `;
            campoNumero.parentElement.appendChild(divTipoPago);
        }
        
        document.getElementById('campoTipoPagoSunat').style.display = 'block';
        document.getElementById('campoTipoPagoSunat').querySelector('input').placeholder = 'Ticket de Pago AFP-NETA';
    }
    
    // ========== NPS-RENTA ==========
    else if (categoriaSeleccionada === 'NPS-RENTA') {
        cardComprobante.style.borderLeftColor = '#dc3545';
        tituloComprobante.innerHTML = '<i class="fas fa-landmark text-danger me-2"></i>Pago NPS-RENTA';
        
        // ✅ OCULTAR TODO EXCEPTO LOS 2 CAMPOS
        if (campoTipoComprobante) campoTipoComprobante.style.display = 'none';
        campoSerie.style.display = 'none';
        campoNumero.style.display = 'block';
        camposGenerales.style.display = 'none';
        camposCompraGenerales.style.display = 'none';
        camposBoleta.style.display = 'none';
        camposRecibo.style.display = 'none';
        
        // ✅ CAMBIAR LABELS
        campoNumero.querySelector('label').innerHTML = '<i class="fas fa-hashtag text-danger me-2"></i>NÚMERO DE PAGO SUNAT';
        campoNumero.querySelector('input').placeholder = 'N°XXXXXXXXXX';
        
        // ✅ AGREGAR/MOSTRAR CAMPO "TIPO DE PAGO"
        if (!document.getElementById('campoTipoPagoSunat')) {
            const divTipoPago = document.createElement('div');
            divTipoPago.id = 'campoTipoPagoSunat';
            divTipoPago.className = 'col-md-12 mb-3';
            divTipoPago.innerHTML = `
                <label class="form-label fw-semibold">
                    <i class="fas fa-money-check text-danger me-2"></i>TIPO DE PAGO
                </label>
                <input type="text" name="tipo_pago_sunat" class="form-control" placeholder="Número de Pago SUNAT - Renta">
            `;
            campoNumero.parentElement.appendChild(divTipoPago);
        }
        
        document.getElementById('campoTipoPagoSunat').style.display = 'block';
        document.getElementById('campoTipoPagoSunat').querySelector('input').placeholder = 'Número de Pago SUNAT - Renta';
    }
    
    // ========== NPS-ESSALUD ==========
    else if (categoriaSeleccionada === 'NPS-ESSALUD') {
        cardComprobante.style.borderLeftColor = '#dc3545';
        tituloComprobante.innerHTML = '<i class="fas fa-landmark text-danger me-2"></i>Pago NPS-ESSALUD';
        
        // ✅ OCULTAR TODO EXCEPTO LOS 2 CAMPOS
        if (campoTipoComprobante) campoTipoComprobante.style.display = 'none';
        campoSerie.style.display = 'none';
        campoNumero.style.display = 'block';
        camposGenerales.style.display = 'none';
        camposCompraGenerales.style.display = 'none';
        camposBoleta.style.display = 'none';
        camposRecibo.style.display = 'none';
        
        // ✅ CAMBIAR LABELS
        campoNumero.querySelector('label').innerHTML = '<i class="fas fa-hashtag text-danger me-2"></i>NÚMERO DE PAGO SUNAT';
        campoNumero.querySelector('input').placeholder = 'N°XXXXXXXXXX';
        
        // ✅ AGREGAR/MOSTRAR CAMPO "TIPO DE PAGO"
        if (!document.getElementById('campoTipoPagoSunat')) {
            const divTipoPago = document.createElement('div');
            divTipoPago.id = 'campoTipoPagoSunat';
            divTipoPago.className = 'col-md-12 mb-3';
            divTipoPago.innerHTML = `
                <label class="form-label fw-semibold">
                    <i class="fas fa-money-check text-danger me-2"></i>TIPO DE PAGO
                </label>
                <input type="text" name="tipo_pago_sunat" class="form-control" placeholder="Número de Pago SUNAT - Essalud">
            `;
            campoNumero.parentElement.appendChild(divTipoPago);
        }
        
        document.getElementById('campoTipoPagoSunat').style.display = 'block';
        document.getElementById('campoTipoPagoSunat').querySelector('input').placeholder = 'Número de Pago SUNAT - Essalud';
    }
    
    // ========== OTRAS CATEGORÍAS (RESTAURAR NORMAL) ==========
    else {
        // ✅ MOSTRAR TIPO DE COMPROBANTE NUEVAMENTE
        if (campoTipoComprobante) campoTipoComprobante.style.display = 'block';
        
        // Ocultar campo TIPO DE PAGO de SUNAT
        if (document.getElementById('campoTipoPagoSunat')) {
            document.getElementById('campoTipoPagoSunat').style.display = 'none';
        }
        
        // Restaurar labels normales
        campoNumero.querySelector('label').innerHTML = '<i class="fas fa-hashtag text-danger me-2"></i>N° Comprobante';
        campoNumero.querySelector('input').placeholder = 'Ej: 0001234';
        
        // Restaurar visibilidad normal
        campoSerie.style.display = 'block';
        campoNumero.style.display = 'block';
        camposGenerales.style.display = 'block';
        camposCompraGenerales.style.display = 'flex';
    }
    
    // ========== RH / VOUCHER PARA COMISIÓN Y PLANILLA ==========
    const alertaRH = document.getElementById('alertaRHDoc');
    const labelArchivo = document.getElementById('labelArchivoNuevo');
    const textoArchivo = document.getElementById('textoArchivoNuevo');
    const inputArchivo = document.getElementById('inputArchivoNuevo');
    const alertaTitulo = document.getElementById('alertaRHTitulo');
    const alertaTexto = document.getElementById('alertaRHTexto');

    if (categoriaSeleccionada === 'Comisión') {
        if (alertaRH) alertaRH.style.display = 'flex';
        if (alertaTitulo) alertaTitulo.textContent = 'Adjuntar Recibo de Honorarios (RH)';
        if (alertaTexto) alertaTexto.textContent = 'Para registros de Comisión es obligatorio adjuntar el Recibo de Honorarios firmado por el asesor.';
        if (labelArchivo) labelArchivo.innerHTML = '<i class="fas fa-file-signature text-warning me-2"></i>Recibo de Honorarios (RH) <span class="text-danger">*</span>';
        if (textoArchivo) textoArchivo.innerHTML = '<i class="fas fa-info-circle me-1"></i>Sube el RH del asesor (PDF o imagen). Máximo 10MB.';
        if (inputArchivo) inputArchivo.required = true;
    } else if (categoriaSeleccionada === 'Planilla') {
        if (alertaRH) alertaRH.style.display = 'flex';
        if (alertaTitulo) alertaTitulo.textContent = 'Adjuntar Voucher de Planilla';
        if (alertaTexto) alertaTexto.textContent = 'Para registros de Planilla se recomienda adjuntar la boleta de pago o documento de planilla correspondiente.';
        if (labelArchivo) labelArchivo.innerHTML = '<i class="fas fa-file-invoice-dollar text-warning me-2"></i>Voucher / Boleta de Planilla <span class="text-danger">*</span>';
        if (textoArchivo) textoArchivo.innerHTML = '<i class="fas fa-info-circle me-1"></i>Sube la boleta de pago o planilla (PDF o imagen). Máximo 10MB.';
        if (inputArchivo) inputArchivo.required = true;
    } else {
        if (alertaRH) alertaRH.style.display = 'none';
        if (labelArchivo) labelArchivo.innerHTML = '<i class="fas fa-paperclip text-primary me-2"></i>Adjuntar Comprobante (Opcional)';
        if (textoArchivo) textoArchivo.innerHTML = '<i class="fas fa-info-circle me-1"></i>Máximo 10MB. Puedes agregar más archivos después.';
        if (inputArchivo) inputArchivo.required = false;
    }

    // ✅ CONTINUAR CON LÓGICA DE PASAJES (NO TOCAR)
    const esPasajes = categoriaSeleccionada.toLowerCase().includes('pasajes') ||
                      categoriaSeleccionada.toLowerCase().includes('pasaje');
    
    if (esPasajes) {
        cardComprobante.style.borderLeftColor = '#4ECDC4';
        tituloComprobante.innerHTML = '<i class="fas fa-plane-departure text-info me-2"></i>Registro de Pasajes';
        document.getElementById('camposComprobante').style.display = 'none';
        document.getElementById('camposPasajes').style.display = 'block';
        
        document.getElementById('inputMotivoViaje').required = true;
        document.getElementById('inputDestinoViaje').required = true;
    } else if (!['AFP-NETA', 'NPS-RENTA', 'NPS-ESSALUD'].includes(categoriaSeleccionada)) {
        cardComprobante.style.borderLeftColor = '#f5576c';
        tituloComprobante.innerHTML = '<i class="fas fa-file-invoice text-danger me-2"></i>Información del Comprobante';
        document.getElementById('camposComprobante').style.display = 'block';
        document.getElementById('camposPasajes').style.display = 'none';
        
        document.getElementById('inputMotivoViaje').required = false;
        document.getElementById('inputDestinoViaje').required = false;
    }
    
    // ✅ ACTUALIZAR PROVEEDORES
    actualizarProveedores();
});
// ========== LÓGICA PARA MOSTRAR/OCULTAR CAMPOS SEGÚN TIPO DE COMPROBANTE ==========
document.getElementById('selectTipoComprobante')?.addEventListener('change', function() {
    const tipoCom = this.value;
    
    // Elementos a mostrar/ocultar
    const campoSerie = document.getElementById('campoSerie');
    const campoNumero = document.getElementById('campoNumero');
    const camposGenerales = document.getElementById('camposGenerales');
    const camposBoleta = document.getElementById('camposBoleta');
    const camposRecibo = document.getElementById('camposRecibo');
    const camposCompraGenerales = document.getElementById('camposCompraGenerales');
    
    // RESETEAR TODO
    campoSerie.style.display = 'block';
    campoNumero.style.display = 'block';
    camposGenerales.style.display = 'block';
    camposBoleta.style.display = 'none';
    camposRecibo.style.display = 'none';
    camposCompraGenerales.style.display = 'flex';
    if (document.getElementById('campoDetalleServicio')) {
        document.getElementById('campoDetalleServicio').style.display = 'none';
    }
    
    // Limpiar campos
    document.querySelectorAll('#camposBoleta input, #camposBoleta select').forEach(input => {
        input.value = '';
        input.required = false;
    });
    document.querySelectorAll('#camposRecibo input, #camposRecibo select').forEach(input => {
        input.value = '';
        input.required = false;
    });
    
    // BOLETA DE PAGO
    if (tipoCom === 'Boleta de Pago') {
        campoSerie.style.display = 'none';
        campoNumero.style.display = 'none';
        camposGenerales.style.display = 'none';
        camposCompraGenerales.style.display = 'none';
        camposBoleta.style.display = 'block';
        
        // Hacer campos obligatorios
        document.querySelectorAll('#camposBoleta input[name="nombre_colaborador"], #camposBoleta input[name="dni_colaborador"], #camposBoleta input[name="puesto_cargo"], #camposBoleta select[name="forma_pago"], #camposBoleta input[name="mes_servicio"], #camposBoleta input[name="periodo_pago"]').forEach(input => {
            input.required = true;
        });
    }
// RECIBO POR HONORARIOS
    else if (tipoCom === 'Recibo') {
        camposGenerales.style.display = 'none';
        camposCompraGenerales.style.display = 'none';
        camposRecibo.style.display = 'block';
        
        // Hacer campos obligatorios
        document.querySelectorAll('#camposRecibo input[name="nombre_colaborador_recibo"], #camposRecibo select[name="forma_pago_recibo"], #camposRecibo input[name="concepto_recibo"]').forEach(input => {
            input.required = true;
        });
    }
    
    // SERVICIO
    else if (tipoCom === 'Servicio') {
        campoSerie.style.display = 'block';
        campoNumero.style.display = 'none';
        camposGenerales.style.display = 'none';
        camposBoleta.style.display = 'none';
        camposRecibo.style.display = 'none';
        camposCompraGenerales.style.display = 'none';

        if (!document.getElementById('campoDetalleServicio')) {
            const divDetalle = document.createElement('div');
            divDetalle.id = 'campoDetalleServicio';
            divDetalle.className = 'col-md-12 mb-3 mt-2';
            divDetalle.innerHTML = `
                <label class="form-label fw-semibold">
                    <i class="fas fa-clipboard-list text-warning me-2"></i>Detalle del Suministro / Servicio *
                </label>
                <textarea name="detalle_servicio" class="form-control" rows="3" 
                          placeholder="Describe el suministro o servicio recibido..."></textarea>
            `;
            campoSerie.parentElement.appendChild(divDetalle);
        }
        document.getElementById('campoDetalleServicio').style.display = 'block';
    }
});
// Ejecutar al cargar para aplicar estado inicial
document.addEventListener('DOMContentLoaded', function() {
    const selectTipo = document.getElementById('selectTipoComprobante');
    if (selectTipo && selectTipo.value) {
        selectTipo.dispatchEvent(new Event('change'));
    }
});
document.getElementById('selectCategoria')?.addEventListener('change', function() {
    const categoriaSeleccionada = this.value.toLowerCase();
    const cardComprobante = document.getElementById('cardComprobante');
    const tituloComprobante = document.getElementById('tituloComprobante');
    const camposComprobante = document.getElementById('camposComprobante');
    const camposPasajes = document.getElementById('camposPasajes');
    
    // ✅ DETECTAR SI LA CATEGORÍA CONTIENE "PASAJES" O "PASAJE"
    const esPasajes = categoriaSeleccionada.includes('pasajes') || 
                      categoriaSeleccionada.includes('pasaje');
    
    if (esPasajes) {
        // 🚀 MOSTRAR CAMPOS DE PASAJES
        cardComprobante.style.borderLeftColor = '#4ECDC4';
        tituloComprobante.innerHTML = '<i class="fas fa-plane-departure text-info me-2"></i>Registro de Pasajes';
        camposComprobante.style.display = 'none';
        camposPasajes.style.display = 'block';
        
        // Hacer campos obligatorios
// Hacer campos obligatorios (solo Motivo y Destino)
document.getElementById('inputMotivoViaje').required = true;
document.getElementById('inputDestinoViaje').required = true;
        
        // ✅ LIMPIAR CAMPOS DE COMPROBANTE (para evitar conflictos)
        document.querySelectorAll('#camposComprobante input, #camposComprobante select').forEach(input => {
            if (input.type !== 'hidden') {
                input.value = '';
                input.required = false;
            }
        });
        
    } else {
        // 📄 MOSTRAR CAMPOS NORMALES DE COMPROBANTE
        cardComprobante.style.borderLeftColor = '#f5576c';
        tituloComprobante.innerHTML = '<i class="fas fa-file-invoice text-danger me-2"></i>Información del Comprobante';
        camposComprobante.style.display = 'block';
        camposPasajes.style.display = 'none';
        
        // Quitar obligatoriedad de pasajes
document.getElementById('inputMotivoViaje').required = false;
document.getElementById('inputDestinoViaje').required = false;
        
        // ✅ LIMPIAR CAMPOS DE PASAJES
        document.querySelectorAll('#camposPasajes input, #camposPasajes textarea').forEach(input => {
            if (input.type !== 'hidden') {
                input.value = '';
            }
        });
    }
    
    // ✅ ACTUALIZAR RESPONSABLES SI ES ADMIN
   // Ya no se actualizan responsables - cada usuario solo puede asignar a su nombre

    
    // ✅ ACTUALIZAR PROVEEDORES
    actualizarProveedores();
});
// ========== EXPORTAR PLANILLA DE PASAJES ==========
// ========== EXPORTAR MI PLANILLA DE PASAJES PERSONAL ==========
function exportarMisPasajes() {
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    const miResponsable = '<?php echo $responsable_usuario; ?>'; // ✅ SIEMPRE EL USUARIO ACTUAL
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    // ✅ CONSTRUIR URL CON RESPONSABLE FORZADO
    let url = `egresosexcel_pasajes.php?proyecto=${proyecto}&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}&responsable=${encodeURIComponent(miResponsable)}`;
    
    if (confirm(`¿Exportar tu planilla de pasajes?\n\n📁 ${nombreProyecto}\n👤 Responsable: ${miResponsable}\n📅 ${fechaDesde} a ${fechaHasta}`)) {
        window.open(url, '_blank');
    }
}

// 🔧 CORRECCIÓN: Función para exportar pasajes de Caja Personal de otros usuarios
function exportarPasajesOtroUsuario() {
    if (!esAdmin) {
        alert('❌ Esta función solo está disponible para administradores');
        return;
    }
    
    const responsableSelect = document.getElementById('responsablePasajesAdmin');
    const responsableSeleccionado = responsableSelect.value;
    
    // ✅ DEBUG: Verificar valor seleccionado
    console.log('🔍 Responsable seleccionado:', responsableSeleccionado);
    console.log('🔍 Options disponibles:', responsableSelect.options.length);
    
    if (!responsableSeleccionado || responsableSeleccionado === '') {
        alert('⚠️ Por favor selecciona un responsable de la lista');
        responsableSelect.focus();
        return;
    }
    
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    // ✅ CRÍTICO: URL correcta con encoding
    let url = `egresosexcel_pasajes.php?proyecto=${encodeURIComponent(proyecto)}&fecha_desde=${encodeURIComponent(fechaDesde)}&fecha_hasta=${encodeURIComponent(fechaHasta)}&responsable=${encodeURIComponent(responsableSeleccionado)}`;
    
    console.log('📤 URL generada:', url);
    
    if (confirm(`¿Exportar planilla de pasajes?\n\n📁 Proyecto: ${nombreProyecto}\n👤 Responsable: ${responsableSeleccionado}\n📅 Periodo: ${fechaDesde} a ${fechaHasta}`)) {
        console.log('✅ Descargando...');
        window.open(url, '_blank');
    }
}

// 🔧 CORRECCIÓN: Función para exportar pasajes de Caja Chica de otros usuarios
function exportarPasajesCajaChicaOtroUsuario() {
    if (!esAdmin) {
        alert('❌ Esta función solo está disponible para administradores');
        return;
    }
    
    const responsableSelect = document.getElementById('responsablePasajesCajaChicaAdmin');
    const responsableSeleccionado = responsableSelect.value;
    
    // ✅ DEBUG
    console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    console.log('🔍 Responsable value:', responsableSeleccionado);
    console.log('🔍 Responsable text:', responsableSelect.options[responsableSelect.selectedIndex]?.text);
    console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    
    if (!responsableSeleccionado || responsableSeleccionado === '') {
        alert('⚠️ Por favor selecciona un responsable de la lista');
        responsableSelect.focus();
        return;
    }
    
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    const responsableTexto = responsableSelect.options[responsableSelect.selectedIndex].text;
    
    // ✅ URL correcta con encoding
    let url = `egresosexcel_pasajes_cajachica.php?proyecto=${encodeURIComponent(proyecto)}&fecha_desde=${encodeURIComponent(fechaDesde)}&fecha_hasta=${encodeURIComponent(fechaHasta)}&responsable=${encodeURIComponent(responsableSeleccionado)}`;
    
    console.log('📤 URL generada:', url);
    
    if (confirm(`¿Exportar planilla de pasajes de CAJA CHICA?\n\n📁 Proyecto: ${nombreProyecto}\n🏦 Fuente: Caja Chica Asignada\n👤 Responsable: ${responsableTexto}\n📅 Periodo: ${fechaDesde} a ${fechaHasta}`)) {
        console.log('✅ Intentando descargar...');
        
        // ✅ ALTERNATIVA: Usar form submit en lugar de window.open
        const form = document.createElement('form');
        form.method = 'GET';
        form.action = 'egresosexcel_pasajes_cajachica.php';
        form.target = '_blank';
        
        const params = {
            proyecto: proyecto,
            fecha_desde: fechaDesde,
            fecha_hasta: fechaHasta,
            responsable: responsableSeleccionado
        };
        
        for (const key in params) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = params[key];
            form.appendChild(input);
        }
        
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    }
}
function exportarMisPasajesCajaPersonal() {
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    const miResponsable = '<?php echo $responsable_usuario; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    // ✅ URL del archivo de pasajes de CAJA PERSONAL
    let url = `egresosexcel_pasajes.php?proyecto=${proyecto}&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}&responsable=${encodeURIComponent(miResponsable)}`;
    
    if (confirm(`¿Exportar planilla de pasajes de CAJA PERSONAL?\n\n📁 ${nombreProyecto}\n💰 Fuente: Caja Personal (Requerimientos)\n👤 Responsable: ${miResponsable}\n📅 ${fechaDesde} a ${fechaHasta}`)) {
        window.open(url, '_blank');
    }
}

// ========== EXPORTAR PASAJES DE CAJA CHICA ==========
function exportarMisPasajesCajaChica() {
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    const miResponsable = '<?php echo $responsable_usuario; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    // ✅ URL del archivo de pasajes de CAJA CHICA
    let url = `egresosexcel_pasajes_cajachica.php?proyecto=${proyecto}&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}&responsable=${encodeURIComponent(miResponsable)}`;
    
    if (confirm(`¿Exportar planilla de pasajes de CAJA CHICA ASIGNADA?\n\n📁 ${nombreProyecto}\n🏦 Fuente: Caja Chica Asignada (Billetera)\n👤 Responsable: ${miResponsable}\n📅 ${fechaDesde} a ${fechaHasta}`)) {
        window.open(url, '_blank');
    }
}
function exportarPasajesCajaChicaOtroUsuario() {
    if (!esAdmin) {
        alert('❌ Esta función solo está disponible para administradores');
        return;
    }
    
    const responsableSelect = document.getElementById('responsablePasajesCajaChicaAdmin');
    const responsableSeleccionado = responsableSelect.value;
    
    if (!responsableSeleccionado) {
        alert('⚠️ Por favor selecciona un responsable');
        responsableSelect.focus();
        return;
    }
    
    // ✅ OBTENER EL TEXTO VISIBLE DEL OPTION SELECCIONADO
    const responsableTexto = responsableSelect.options[responsableSelect.selectedIndex].text;
    
    console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    console.log('📌 VALOR del select:', responsableSeleccionado);
    console.log('📌 TEXTO visible:', responsableTexto);
    console.log('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    const proyecto = '<?php echo $proyecto_seleccionado; ?>';
    const fechaDesde = '<?php echo $fecha_inicio; ?>';
    const fechaHasta = '<?php echo $fecha_fin; ?>';
    
    const nombreProyecto = proyecto === 'todos' ? 'TODOS LOS PROYECTOS' : 
        document.getElementById('selectorProyecto').options[document.getElementById('selectorProyecto').selectedIndex].text;
    
    // ✅ URL del archivo de pasajes de CAJA CHICA
    let url = `egresosexcel_pasajes_cajachica.php?proyecto=${proyecto}&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}&responsable=${encodeURIComponent(responsableSeleccionado)}`;
    
    console.log('🚀 EXPORTANDO PASAJES CAJA CHICA PARA OTRO USUARIO');
    console.log('👤 Responsable seleccionado:', responsableSeleccionado);
    console.log('📁 Proyecto:', proyecto);
    console.log('📅 Desde:', fechaDesde, 'Hasta:', fechaHasta);
    console.log('🔗 URL completa:', url);
    
    // ✅ USAR EL TEXTO VISIBLE EN EL MENSAJE DE CONFIRMACIÓN
    if (confirm(`¿Exportar planilla de pasajes de CAJA CHICA?\n\n📁 Proyecto: ${nombreProyecto}\n🏦 Fuente: Caja Chica Asignada\n👤 Responsable: ${responsableTexto}\n📅 Periodo: ${fechaDesde} a ${fechaHasta}`)) {
        window.open(url, '_blank');
    }
}
// ========== VALIDACIÓN AL ENVIAR FORMULARIO ==========
// ========== VALIDACIÓN AL ENVIAR FORMULARIO (ACTUALIZADA PARA SUNAT) ==========
document.getElementById('formEgreso')?.addEventListener('submit', function(e) {
    const categoria = document.getElementById('selectCategoria')?.value;
    
    // ✅ VALIDAR SOLO PARA CATEGORÍAS SUNAT
    if (['AFP-NETA', 'NPS-RENTA', 'NPS-ESSALUD'].includes(categoria)) {
        const numeroComprobante = document.querySelector('input[name="numero_comprobante"]')?.value;
        const tipoPagoSunat = document.querySelector('input[name="tipo_pago_sunat"]')?.value;
        
        // Validar NÚMERO DE PAGO SUNAT
        if (!numeroComprobante || numeroComprobante.trim() === '') {
            e.preventDefault();
            alert('⚠️ Debes ingresar el NÚMERO DE PAGO SUNAT para ' + categoria);
            document.querySelector('input[name="numero_comprobante"]').focus();
            return false;
        }
        
        // Validar TIPO DE PAGO
        if (!tipoPagoSunat || tipoPagoSunat.trim() === '') {
            e.preventDefault();
            alert('⚠️ Debes completar el TIPO DE PAGO para ' + categoria);
            document.querySelector('input[name="tipo_pago_sunat"]').focus();
            return false;
        }
    }
});
function observarRH(egresoId, proyBd) {
    fetch('?proyecto=' + proyBd + '&get_archivos_rh=' + egresoId)
        .then(r => r.json())
        .then(data => {
            if (data.archivos && data.archivos.length > 0) {
                data.archivos.forEach(a => window.open(a.ruta, '_blank'));
            } else {
                alert('No hay archivos adjuntos para este egreso.');
            }
        })
        .catch(() => alert('Error al obtener los archivos.'));
}

function observarBoleta(egresoId, proyBd) { observarRH(egresoId, proyBd); }

// ===== MODAL OBSERVAR RH DETALLE =====
function observarRHDetalle(egresoId, archivoRH, nombreOriginal, estadoRH, observacionRH, proyBd) {
    // Datos ocultos
    document.getElementById('obsEgresoId').value      = egresoId;
    document.getElementById('obsProyecto').value       = proyBd;
    document.getElementById('subirRHEgresoId').value   = egresoId;
    document.getElementById('subirRHProyecto').value   = proyBd;

    // Nombre del archivo
    document.getElementById('nombreArchivoRH').textContent = nombreOriginal || archivoRH || 'Sin archivo';

    // Badge estado
    const colores = { pendiente:'#dc3545', sustentado:'#28a745', observado:'#f59e0b' };
    const textos  = { pendiente:'⏳ Pendiente', sustentado:'✅ Sustentado', observado:'⚠️ Observado' };
    const color   = colores[estadoRH] || '#6c757d';
    const texto   = textos[estadoRH]  || estadoRH;
    document.getElementById('estadoRHBadge').innerHTML =
        `<span class="badge" style="background:${color};padding:.45rem 1rem;font-size:.9rem;">${texto}</span>`;

    // Rellenar observación y estado
    document.getElementById('textObservacionRH').value = observacionRH || '';
    document.getElementById('selectEstadoRH').value    = '';

    // Visor
    const visor = document.getElementById('visorArchivoRH');
    if (!archivoRH) {
        visor.innerHTML = '<div class="text-secondary text-center"><i class="fas fa-file-slash fa-3x mb-3"></i><p>Sin archivo adjunto</p></div>';
    } else {
        const ruta = 'uploads/' + archivoRH;
        document.getElementById('btnAbrirNuevaTab').href = ruta;
        const ext = archivoRH.split('.').pop().toLowerCase();

        if (['jpg','jpeg','png','gif','webp'].includes(ext)) {
            visor.innerHTML = `<img src="${ruta}" style="max-width:100%;max-height:540px;object-fit:contain;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,0.4);" alt="Sustento">`;
        } else if (ext === 'pdf') {
            visor.innerHTML = `<iframe src="${ruta}" style="width:100%;height:540px;border:none;border-radius:8px;" title="PDF Sustento"></iframe>`;
        } else {
            visor.innerHTML = `<div class="text-secondary text-center"><i class="fas fa-file-alt fa-3x mb-3"></i><p>No se puede previsualizar.<br><a href="${ruta}" target="_blank" class="btn btn-light btn-sm mt-2"><i class="fas fa-download me-1"></i>Descargar</a></p></div>`;
        }
    }

    new bootstrap.Modal(document.getElementById('modalObservarRH')).show();
}

// Auto-subida al seleccionar archivo
function subirArchivoAuto(input, egresoId) {
    if (!input.files || input.files.length === 0) return;

    const file = input.files[0];
    const maxSize = 10 * 1024 * 1024;
    if (file.size > maxSize) {
        alert('⚠️ El archivo supera el límite de 10MB.');
        input.value = '';
        return;
    }

    const btn = document.getElementById('btnSubir-' + egresoId);
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Subiendo...';
    }

    isSubmitting = true;
    input.closest('form').submit();
}

// ===== VISOR DE ARCHIVOS =====
function abrirVisorArchivo(ruta, nombre, ext, archivoId, proyectoBd) {
    const imagenesExt = ['jpg','jpeg','png','gif','webp'];

    // Icono según tipo
    const iconoMap = { pdf:'fa-file-pdf', jpg:'fa-file-image', jpeg:'fa-file-image', png:'fa-file-image', gif:'fa-file-image', webp:'fa-file-image', doc:'fa-file-word', docx:'fa-file-word', xls:'fa-file-excel', xlsx:'fa-file-excel', txt:'fa-file-alt' };
    const icono = iconoMap[ext] || 'fa-file-alt';

    document.getElementById('iconoModalVisor').className = 'fas ' + icono;
    document.getElementById('nombreModalVisor').textContent = nombre;

    const descUrl = `?descargar=1&archivo_id=${archivoId}&proyecto=${proyectoBd}`;
    document.getElementById('btnDescargarModalVisor').href = descUrl;
    document.getElementById('btnNuevaTabModalVisor').href = ruta;

    const contenido = document.getElementById('contenidoModalVisor');

    if (imagenesExt.includes(ext)) {
        contenido.innerHTML = `<img src="${ruta}" style="max-width:100%;max-height:76vh;object-fit:contain;border-radius:8px;box-shadow:0 4px 24px rgba(0,0,0,0.5);" alt="${nombre}" onerror="this.parentElement.innerHTML='<div class=\\'text-white text-center p-4\\'><i class=\\'fas fa-exclamation-triangle fa-3x mb-3 text-warning\\'></i><p>No se pudo cargar la imagen</p></div>'">`;
    } else if (ext === 'pdf') {
        contenido.innerHTML = `<iframe src="${ruta}" style="width:100%;height:76vh;border:none;border-radius:8px;" title="${nombre}"></iframe>`;
    } else {
        contenido.innerHTML = `
            <div class="text-center text-white p-5">
                <i class="fas ${icono} fa-5x mb-4 opacity-50"></i>
                <p class="fw-semibold mb-1">${nombre}</p>
                <p class="text-secondary mb-4 small">Este tipo de archivo no tiene previsualización disponible.</p>
                <a href="${descUrl}" class="btn btn-light btn-lg me-3">
                    <i class="fas fa-download me-2"></i>Descargar
                </a>
                <a href="${ruta}" target="_blank" class="btn btn-outline-light btn-lg">
                    <i class="fas fa-external-link-alt me-2"></i>Abrir
                </a>
            </div>`;
    }

    new bootstrap.Modal(document.getElementById('modalVisorArchivo')).show();
}
    </script>
</body>
</html>