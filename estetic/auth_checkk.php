<?php
// auth_checkk.php - Sistema de verificación de acceso por roles
// Versión Completa para Sistema Estetic

session_start();

// Configuración de zona horaria
date_default_timezone_set('America/Lima');

// ============================================
// VERIFICACIÓN DE SESIÓN BÁSICA
// ============================================

// Verificar si hay sesión activa
if (!isset($_SESSION['user_id']) || !isset($_SESSION['tipo_usuario'])) {
    // Si no hay sesión, redirigir al login
    header('Location: loginn.php');
    exit();
}

// ============================================
// FUNCIONES DE VERIFICACIÓN DE ROLES
// ============================================

/**
 * Verificar acceso según tipo de usuario
 * @param array $roles_permitidos - Array con los roles que tienen acceso
 * @return bool
 */
function verificar_acceso($roles_permitidos = []) {
    if (!isset($_SESSION['tipo_usuario'])) {
        header('Location: loginn.php');
        exit();
    }
    
    $tipo_usuario = $_SESSION['tipo_usuario'];
    
    // Si no se especifican roles, permitir acceso
    if (empty($roles_permitidos)) {
        return true;
    }
    
    // Verificar si el tipo de usuario tiene acceso
    if (!in_array($tipo_usuario, $roles_permitidos)) {
        header('Location: sin_acceso.php');
        exit();
    }
    
    return true;
}

/**
 * Verificar si el usuario es cliente
 * @return bool
 */
function es_cliente() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'cliente';
}

/**
 * Verificar si el usuario es administrador
 * @return bool
 */
function es_administrador() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'administrador';
}

/**
 * Verificar si el usuario es vendedor
 * @return bool
 */
function es_vendedor() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'vendedor';
}

/**
 * Verificar si puede gestionar (admin o vendedor)
 * @return bool
 */
function puede_gestionar() {
    return es_administrador() || es_vendedor();
}

/**
 * Verificar si puede ver configuración (solo admin)
 * @return bool
 */
function puede_configurar() {
    return es_administrador();
}

// ============================================
// DEFINICIÓN DE PERMISOS POR MÓDULO
// ============================================

$permisos_modulos = [
    // Módulos disponibles para todos los usuarios
    'dashboard' => ['administrador', 'vendedor', 'cliente'],
    'productos' => ['administrador', 'vendedor', 'cliente'],
    'servicios' => ['administrador', 'vendedor', 'cliente'],
    'clientes' => ['administrador', 'vendedor', 'cliente'],
    'ventas' => ['administrador', 'vendedor', 'cliente'],
    'egresos' => ['administrador', 'vendedor', 'cliente'],
    'almacen' => ['administrador', 'vendedor', 'cliente'],
    'recordatorios' => ['administrador', 'vendedor', 'cliente'],
    'ingresos' => ['administrador', 'vendedor', 'cliente'],
    'flujo-caja' => ['administrador', 'vendedor', 'cliente'],
    
    // Módulos solo para Administradores
    'configuracion' => ['administrador'],
    'usuarios' => ['administrador'],
    'reportes' => ['administrador']
];

/**
 * Verificar acceso a un módulo específico
 * @param string $modulo - Nombre del módulo
 * @return bool
 */
function tiene_acceso_modulo($modulo) {
    global $permisos_modulos;
    
    if (!isset($permisos_modulos[$modulo])) {
        return false;
    }
    
    return in_array($_SESSION['tipo_usuario'], $permisos_modulos[$modulo]);
}

// ============================================
// FUNCIONES DE INFORMACIÓN DEL USUARIO
// ============================================

/**
 * Obtener nombre completo del usuario actual
 * @return string
 */
function obtener_nombre_usuario() {
    $nombre = isset($_SESSION['nombre']) ? $_SESSION['nombre'] : '';
    $apellido = isset($_SESSION['apellido']) ? $_SESSION['apellido'] : '';
    return trim($nombre . ' ' . $apellido);
}

/**
 * Obtener solo el nombre del usuario
 * @return string
 */
function obtener_nombre() {
    return isset($_SESSION['nombre']) ? $_SESSION['nombre'] : 'Usuario';
}

/**
 * Obtener email del usuario
 * @return string
 */
function obtener_email_usuario() {
    return isset($_SESSION['email']) ? $_SESSION['email'] : '';
}

/**
 * Obtener ID del usuario
 * @return int
 */
function obtener_id_usuario() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
}

/**
 * Obtener rol del usuario actual con formato legible
 * @return string
 */
function obtener_rol_usuario() {
    $roles = [
        'administrador' => 'Administrador',
        'vendedor' => 'Vendedor',
        'cliente' => 'Cliente'
    ];
    
    $tipo = isset($_SESSION['tipo_usuario']) ? $_SESSION['tipo_usuario'] : '';
    return isset($roles[$tipo]) ? $roles[$tipo] : 'Usuario';
}

/**
 * Obtener tipo de usuario (valor original)
 * @return string
 */
function obtener_tipo_usuario() {
    return isset($_SESSION['tipo_usuario']) ? $_SESSION['tipo_usuario'] : '';
}

/**
 * Obtener color según el rol
 * @return string
 */
function obtener_color_rol() {
    $tipo = obtener_tipo_usuario();
    
    switch($tipo) {
        case 'administrador':
            return '#c9a961'; // Dorado
        case 'vendedor':
            return '#3b82f6'; // Azul
        case 'cliente':
            return '#10b981'; // Verde
        default:
            return '#6b7280'; // Gris
    }
}

/**
 * Obtener icono según el rol
 * @return string
 */
function obtener_icono_rol() {
    $tipo = obtener_tipo_usuario();
    
    switch($tipo) {
        case 'administrador':
            return 'fa-user-shield';
        case 'vendedor':
            return 'fa-user-tie';
        case 'cliente':
            return 'fa-user';
        default:
            return 'fa-user-circle';
    }
}

// ============================================
// GESTIÓN DE SESIÓN Y SEGURIDAD
// ============================================

/**
 * Verificar expiración de sesión (24 horas)
 */
function verificar_expiracion_sesion() {
    if (isset($_SESSION['ultimo_acceso'])) {
        $tiempo_inactivo = time() - $_SESSION['ultimo_acceso'];
        
        // Si han pasado más de 24 horas (86400 segundos)
        if ($tiempo_inactivo > 86400) {
            session_destroy();
            header('Location: loginn.php?sesion_expirada=1');
            exit();
        }
    }
    
    // Actualizar último acceso
    $_SESSION['ultimo_acceso'] = time();
}

// Ejecutar verificación de expiración
verificar_expiracion_sesion();

/**
 * Verificar token de sesión en base de datos
 * @return bool
 */
function verificar_token_sesion() {
    if (!isset($_SESSION['session_token'])) {
        return false;
    }
    
    try {
        require_once 'configg.php';
        $db = getDB();
        
        $stmt = $db->prepare("SELECT id, fecha_expiracion FROM sesiones WHERE token = ? AND id_usuario = ?");
        $stmt->execute([$_SESSION['session_token'], $_SESSION['user_id']]);
        $sesion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$sesion) {
            return false;
        }
        
        // Verificar si la sesión ha expirado
        if (strtotime($sesion['fecha_expiracion']) < time()) {
            // Eliminar sesión expirada
            $stmt = $db->prepare("DELETE FROM sesiones WHERE id = ?");
            $stmt->execute([$sesion['id']]);
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error verificando token de sesión: " . $e->getMessage());
        return false;
    }
}

/**
 * Registrar actividad del usuario
 * @param string $accion - Acción realizada
 */
function registrar_actividad($accion) {
    try {
        require_once 'configg.php';
        $db = getDB();
        
        $stmt = $db->prepare("INSERT INTO actividad_usuarios (usuario_id, accion, fecha) VALUES (?, ?, NOW())");
        $stmt->execute([obtener_id_usuario(), $accion]);
    } catch (Exception $e) {
        error_log("Error registrando actividad: " . $e->getMessage());
    }
}

// ============================================
// FUNCIONES DE REDIRECCIÓN
// ============================================

/**
 * Redirigir al dashboard (indexx.php para todos)
 */
function redirigir_a_dashboard() {
    header('Location: indexx.php');
    exit();
}

/**
 * Redirigir a página de inicio (indexx.php para todos)
 */
function redirigir_a_inicio() {
    header('Location: indexx.php');
    exit();
}

// ============================================
// FUNCIONES DE VALIDACIÓN
// ============================================

/**
 * Validar que el usuario pueda editar un recurso
 * @param int $propietario_id - ID del propietario del recurso
 * @return bool
 */
function puede_editar_recurso($propietario_id) {
    // Los administradores pueden editar todo
    if (es_administrador()) {
        return true;
    }
    
    // Los vendedores pueden editar todo
    if (es_vendedor()) {
        return true;
    }
    
    // Los clientes solo pueden editar sus propios recursos
    return obtener_id_usuario() == $propietario_id;
}

/**
 * Validar que el usuario pueda eliminar un recurso
 * @param int $propietario_id - ID del propietario del recurso
 * @return bool
 */
function puede_eliminar_recurso($propietario_id) {
    // Solo administradores pueden eliminar
    return es_administrador();
}

// ============================================
// MENSAJES Y ALERTAS
// ============================================

/**
 * Establecer mensaje flash en sesión
 * @param string $mensaje
 * @param string $tipo - success, danger, warning, info
 */
function set_mensaje_flash($mensaje, $tipo = 'info') {
    $_SESSION['mensaje_flash'] = [
        'texto' => $mensaje,
        'tipo' => $tipo
    ];
}

/**
 * Obtener y limpiar mensaje flash
 * @return array|null
 */
function get_mensaje_flash() {
    if (isset($_SESSION['mensaje_flash'])) {
        $mensaje = $_SESSION['mensaje_flash'];
        unset($_SESSION['mensaje_flash']);
        return $mensaje;
    }
    return null;
}

// ============================================
// INFORMACIÓN DE DEBUG (Solo en desarrollo)
// ============================================

/**
 * Verificar si está en modo debug
 * @return bool
 */
function es_modo_debug() {
    return defined('DEBUG_MODE') && DEBUG_MODE === true;
}

/**
 * Log de debug
 * @param mixed $data
 */
function debug_log($data) {
    if (es_modo_debug()) {
        error_log(print_r($data, true));
    }
}

// ============================================
// PROTECCIÓN CSRF (Opcional)
// ============================================

/**
 * Generar token CSRF
 * @return string
 */
function generar_token_csrf() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 * @param string $token
 * @return bool
 */
function verificar_token_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============================================
// CONSTANTES ÚTILES
// ============================================

define('ROL_ADMIN', 'administrador');
define('ROL_VENDEDOR', 'vendedor');
define('ROL_CLIENTE', 'cliente');

// ============================================
// INFORMACIÓN DE LA SESIÓN ACTUAL
// ============================================

// Variables globales de sesión (fácil acceso)
$USUARIO_ACTUAL = [
    'id' => obtener_id_usuario(),
    'nombre' => obtener_nombre_usuario(),
    'nombre_corto' => obtener_nombre(),
    'email' => obtener_email_usuario(),
    'rol' => obtener_tipo_usuario(),
    'rol_texto' => obtener_rol_usuario(),
    'es_admin' => es_administrador(),
    'es_vendedor' => es_vendedor(),
    'es_cliente' => es_cliente(),
    'puede_gestionar' => puede_gestionar(),
    'puede_configurar' => puede_configurar(),
    'color_rol' => obtener_color_rol(),
    'icono_rol' => obtener_icono_rol()
];

// ============================================
// LOG DE ACCESO (Opcional)
// ============================================

// Registrar acceso a la página actual
if (isset($_SERVER['REQUEST_URI'])) {
    $pagina_actual = basename($_SERVER['REQUEST_URI']);
    debug_log("Usuario: " . obtener_nombre_usuario() . " accedió a: " . $pagina_actual);
}

// ============================================
// FIN DEL ARCHIVO
// ============================================

// El archivo está listo para ser incluido en cualquier página
// que necesite autenticación y control de acceso

?>