<?php
$servername = "localhost";
$username = "u188616411_selva";
$password = "Selva_club12";
$dbname = "u188616411_selva"; // Cambia esto por el nombre de tu base de datos
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
