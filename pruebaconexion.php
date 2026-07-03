<?php
    $servername = "localhost";
    $username = "u188616411_prueba";
    $password = "AHJB231S-a";
    $dbname = "u188616411_prueba";

    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
