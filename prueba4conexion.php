<?php
$servername = "localhost";
$username = "u188616411_nuevo2";
$password = "
2Zswb>rPe|
";
$dbname = "u188616411_nuevo2";
    

$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar la conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}
?>
