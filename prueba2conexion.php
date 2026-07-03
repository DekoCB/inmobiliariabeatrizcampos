<?php
$servername = "localhost";
$username = "u188616411_prueba2";
$password = "Prueba2_2025@";
$dbname = "u188616411_prueba2"; // Cambia esto por el nombre de tu base de datos
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
