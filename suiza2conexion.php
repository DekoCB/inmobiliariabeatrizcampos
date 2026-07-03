<?php
    $servername = "localhost";
    $username = "u188616411_suiza2";
    $password = "Su1za2_53";
    $dbname = "u188616411_suiza2";
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>