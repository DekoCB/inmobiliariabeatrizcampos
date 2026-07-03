<?php
$servername = "localhost";
$username = "u188616411_leon";
$password = "Le0n2025";
$dbname = "u188616411_leon_sistema"; // Asegúrate de que la base de datos existe

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
