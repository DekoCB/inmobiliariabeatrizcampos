<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

try {
    // Conexión a la base de datos para eliminar el token de sesión
    $host = "localhost";
    $db_name = "u188616411_estetic";
    $username = "u188616411_estetic";
    $password = "Estetic_2025";
    
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Eliminar token de sesión de la base de datos si existe
    if (isset($_SESSION['session_token'])) {
        $stmt = $conn->prepare("DELETE FROM sesiones WHERE token = ?");
        $stmt->execute([$_SESSION['session_token']]);
    }
    
    // También podemos marcar como cerrada por ID de usuario
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("UPDATE sesiones SET fecha_cierre = NOW() WHERE id_usuario = ? AND fecha_cierre IS NULL");
        $stmt->execute([$_SESSION['user_id']]);
    }
    
} catch (PDOException $e) {
    // Si hay error en BD, continuar con el cierre de sesión de todas formas
    error_log("Error al cerrar sesión en BD: " . $e->getMessage());
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la cookie de sesión si existe
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destruir la sesión completamente
session_destroy();

// Redirigir al login
header('Location: loginn.php');
exit();
?>