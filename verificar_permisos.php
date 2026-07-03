<?php
// Archivo: verificar_permisos.php
// Sistema de verificación de permisos de acceso

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Función para verificar si el usuario tiene acceso a una página
function verificarAcceso($pagina_actual) {
    // Verificar si hay sesión activa
    if (!isset($_SESSION['usuario'])) {
        header("Location: acceso.php");
        exit();
    }
    
    // Obtener solo el nombre del archivo actual
    $archivo_actual = basename($pagina_actual);
    
    // 🔓 PÁGINAS QUE NO REQUIEREN VERIFICACIÓN (acceso libre para todos los usuarios logueados)
    $paginas_libres = [
        'loginguindales.php',          // Dashboard principal
        'cerrar_sesion.php',           // Cerrar sesión
        'acceso_denegado.php',         // Página de error
        'perfil.php',                  // Perfil de usuario
        'cambiar_password.php',        // Cambiar contraseña
        'index.php',                   // Inicio
        'acceso.php'                   // Login
    ];
    
    // Si la página está en la lista libre, permitir acceso
    if (in_array($archivo_actual, $paginas_libres)) {
        return true;
    }
    
    // Debug: Log de información de sesión
    error_log("Verificando acceso - Usuario: " . $_SESSION['usuario'] . " - Rol: " . ($_SESSION['rol'] ?? 'no definido') . " - Página: " . $archivo_actual);
    
if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'dueño') {
    error_log("Usuario DUEÑO - Acceso completo permitido");
    return true;
}
    
    // 🔒 PARA OTROS ROLES (incluyendo administracion): Verificar permisos específicos
    $paginas_permitidas = $_SESSION['paginas_permitidas'] ?? [];
    
    // Debug: Log de verificación
    error_log("Verificando permisos - Archivo: " . $archivo_actual . " - Páginas permitidas: " . implode(', ', $paginas_permitidas));
    
    // Verificar si el archivo está en la lista de páginas permitidas
    if (in_array($archivo_actual, $paginas_permitidas)) {
        error_log("Acceso permitido");
        return true;
    } else {
        error_log("Acceso DENEGADO - Redirigiendo");
        // Redirigir a página de acceso denegado
        header("Location: acceso_denegado.php?pagina=" . urlencode($archivo_actual));
        exit();
    }
}

// Función para mostrar menú según permisos
function mostrarMenuSegunPermisos() {
    // SOLO el dueño ve todo el menú
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'dueño') {
        return true;
    }
    return false; // Todos los demás (incluyendo gerencia) ven menú limitado
}

// Función para verificar acceso a una funcionalidad específica
function tienePermisoFuncionalidad($funcionalidad) {
    // SOLO el dueño tiene todos los permisos
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'dueño') {
        return true;
    }
    
    // Definir funcionalidades permitidas para otros roles
    $funcionalidades_permitidas = [
        'ver_clientes',
        'agregar_clientes',
        'editar_clientes',
        'ver_lotes',
        'agregar_lotes',
        'editar_lotes'
    ];
    
    return in_array($funcionalidad, $funcionalidades_permitidas);
}

// Función para verificar si una página específica está permitida
function paginaPermitida($pagina) {
    // SOLO si es dueño, todas las páginas están permitidas
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'dueño') {
        return true;
    }
    
    // Para otros roles, verificar contra la lista de páginas permitidas
    $paginas_permitidas = $_SESSION['paginas_permitidas'] ?? [];
    return in_array($pagina, $paginas_permitidas);
}

// Función para obtener información del usuario actual
function obtenerInfoUsuario() {
    return [
        'id' => $_SESSION['id'] ?? null,
        'usuario' => $_SESSION['usuario'] ?? null,
        'nombre' => $_SESSION['nombre'] ?? null,
        'rol' => $_SESSION['rol'] ?? 'sin rol'
    ];
}

// Función para verificar si es admin
function esAdmin() {
    // SOLO el dueño es admin
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'dueño';
}


// Función para obtener páginas permitidas del usuario actual
function obtenerPaginasPermitidas() {
    return $_SESSION['paginas_permitidas'] ?? [];
}

// Función para crear enlaces seguros según permisos
function crearEnlaceSeguro($pagina, $texto, $clase = '') {
    if (paginaPermitida($pagina)) {
        return "<a href='$pagina' class='$clase'>$texto</a>";
    } else {
        return "<span class='enlace-deshabilitado $clase' title='No tienes permisos para acceder a esta página' style='opacity: 0.5; cursor: not-allowed;'>$texto</span>";
    }
}

// Función para debuging - mostrar información de sesión (quitar en producción)
function mostrarInfoSesion() {
    if (isset($_SESSION['usuario'])) {
        echo "<!-- DEBUG INFO: ";
        echo "Usuario: " . $_SESSION['usuario'] . " | ";
        echo "Rol: " . ($_SESSION['rol'] ?? 'no definido') . " | ";
        echo "Páginas permitidas: " . implode(', ', $_SESSION['paginas_permitidas'] ?? []);
        echo " -->";
    }
}

// ⚡ AUTO-VERIFICACIÓN AL INCLUIR ESTE ARCHIVO
$pagina_actual = $_SERVER['PHP_SELF'];
$archivo_actual = basename($pagina_actual);

// 🔓 Páginas que NO requieren verificación (acceso libre)
$paginas_sin_verificacion = [
    'loginguindales.php',
    'cerrar_sesion.php',
    'acceso_denegado.php',
    'perfil.php',
    'cambiar_password.php',
    'index.php',
    'acceso.php',
    'gestion_permisos.php',        // Solo accesible por admin (tiene su propia verificación)
    'gestion_paginas_sistema.php'  // Solo accesible por admin (tiene su propia verificación)
];

// Solo verificar si NO está en la lista de páginas libres
if (!in_array($archivo_actual, $paginas_sin_verificacion)) {
    verificarAcceso($pagina_actual);
}
?>