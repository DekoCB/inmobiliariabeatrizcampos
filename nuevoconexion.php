<?php
$servername = "localhost";
$username = "u188616411_nuevos";
$password = "Piero2007-";
$dbname = "u188616411_nuevos";
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
