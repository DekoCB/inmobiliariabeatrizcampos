<?php
    $servername = "localhost";
    $username = "u188616411_pianto";
    $password = "pIant510";
    $dbname = "u188616411_pianto";
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>