<?php
// debug_enlaces.php - Script para verificar qué IDs se están generando
include 'pruebaconexion.php';

echo "<h2>Verificación de IDs en la tabla clientes</h2>";

$sql = "SELECT id, nombres, apellidos, dni, lote, manzana FROM clientes WHERE dni = '60981370' ORDER BY id";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f2f2f2;'>";
    echo "<th>ID Real</th>";
    echo "<th>Nombre Completo</th>";
    echo "<th>DNI</th>";
    echo "<th>Lote</th>";
    echo "<th>Manzana</th>";
    echo "<th>Enlace Correcto</th>";
    echo "<th>Enlace Incorrecto</th>";
    echo "</tr>";
    
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td><strong>" . $row['id'] . "</strong></td>";
        echo "<td>" . $row['nombres'] . " " . $row['apellidos'] . "</td>";
        echo "<td>" . $row['dni'] . "</td>";
        echo "<td>" . $row['lote'] . "</td>";
        echo "<td>" . $row['manzana'] . "</td>";
        echo "<td style='color: green;'><a href='eliminar_cliente.php?id=" . $row['id'] . "'>✅ Eliminar ID:" . $row['id'] . "</a></td>";
        echo "<td style='color: red;'><a href='eliminar_cliente.php?id=" . $row['dni'] . "'>❌ Eliminar DNI:" . $row['dni'] . "</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><h3>Resumen:</h3>";
    echo "<ul>";
    echo "<li><strong>✅ Enlaces CORRECTOS</strong>: Usan el ID real del registro (263, 264, 265, 266)</li>";
    echo "<li><strong>❌ Enlaces INCORRECTOS</strong>: Usan el DNI (60981370) - Estos causan el error</li>";
    echo "</ul>";
    
    echo "<h3>¿Cómo verificar tu código en pruebaclientes.php?</h3>";
    echo "<p>Busca en tu archivo pruebaclientes.php el código que genera los enlaces de eliminación.</p>";
    echo "<p><strong>Si encuentras:</strong> <code>eliminar_cliente.php?id=<?php echo \$row['dni']; ?></code></p>";
    echo "<p><strong>Cámbialo por:</strong> <code>eliminar_cliente.php?id=<?php echo \$row['id']; ?></code></p>";
    
} else {
    echo "<p>No se encontraron registros para el DNI 60981370</p>";
}

$conn->close();
?>