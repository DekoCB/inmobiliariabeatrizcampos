<?php
// Script: crea categoría propia para cada proyecto e inserta sus 9 páginas
$servername = "localhost";
$username   = "u188616411_info";
$password   = "jU3uw&*K6t";
$dbname     = "u188616411_info";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

echo "<h2>Insertando categorías y páginas de nuevos proyectos</h2><pre>";

// Orden base para las nuevas categorías (se suma al final de las existentes)
$max_orden = $conn->query("SELECT COALESCE(MAX(orden),0)+1 AS o FROM categorias_paginas")->fetch_assoc()['o'];

$proyectos = [
    ['prefijo' => 'amelia',   'nombre' => 'AMELIA',      'icono' => 'fas fa-home'],
    ['prefijo' => 'veliz',    'nombre' => 'VELIZ',       'icono' => 'fas fa-home'],
    ['prefijo' => 'trujillo', 'nombre' => 'TRUJILLO',    'icono' => 'fas fa-home'],
    ['prefijo' => 'ignacio',  'nombre' => 'SAN IGNACIO', 'icono' => 'fas fa-home'],
];

$paginas = [
    ['archivo' => '{p}lotes.php',      'nombre' => 'Lotes',          'orden' => 1],
    ['archivo' => '{p}dash.php',       'nombre' => 'Dashboard',      'orden' => 2],
    ['archivo' => '{p}cliente.php',    'nombre' => 'Clientes',       'orden' => 3],
    ['archivo' => '{p}cobranza.php',   'nombre' => 'Cobranza',       'orden' => 4],
    ['archivo' => '{p}ingresos.php',   'nombre' => 'Ingresos',       'orden' => 5],
    ['archivo' => '{p}egresos.php',    'nombre' => 'Egresos',        'orden' => 6],
    ['archivo' => '{p}flujo_caja.php', 'nombre' => 'Flujo de Caja', 'orden' => 7],
    ['archivo' => '{p}documento.php',  'nombre' => 'Documentos',     'orden' => 8],
    ['archivo' => 'doccli{p}.php',     'nombre' => 'Doc. Clientes',  'orden' => 9],
];

foreach ($proyectos as $i => $proyecto) {
    $prefijo = $proyecto['prefijo'];
    $nombre  = $proyecto['nombre'];
    $icono   = $proyecto['icono'];
    $orden   = $max_orden + $i;

    echo "\n=== PROYECTO: $nombre ===\n";

    // 1. Crear categoría si no existe
    $check_cat = $conn->query("SELECT id FROM categorias_paginas WHERE nombre = '$nombre' LIMIT 1");
    if ($check_cat && $check_cat->num_rows > 0) {
        $cat_id = $check_cat->fetch_assoc()['id'];
        echo "  Categoría ya existe (id: $cat_id)\n";
    } else {
        $conn->query("INSERT INTO categorias_paginas (nombre, icono, orden) VALUES ('$nombre', '$icono', $orden)");
        $cat_id = $conn->insert_id;
        echo "  Categoría creada (id: $cat_id)\n";
    }

    // 2. Insertar las 9 páginas bajo esa categoría
    foreach ($paginas as $pag) {
        $archivo = str_replace('{p}', $prefijo, $pag['archivo']);
        $nom_pag = $pag['nombre'];
        $ord_pag = $pag['orden'];

        $check_pag = $conn->query("SELECT id FROM paginas_sistema WHERE archivo = '$archivo' LIMIT 1");
        if ($check_pag && $check_pag->num_rows > 0) {
            echo "  SKIP (ya existe): $archivo\n";
            continue;
        }

        $sql = "INSERT INTO paginas_sistema (categoria_id, archivo, nombre_descriptivo, descripcion, orden, activa)
                VALUES ($cat_id, '$archivo', '$nom_pag', 'Módulo $nom_pag de $nombre', $ord_pag, 1)";

        if ($conn->query($sql)) {
            echo "  OK: $archivo\n";
        } else {
            echo "  ERROR: $archivo → " . $conn->error . "\n";
        }
    }
}

echo "\n=== LISTO ===\n";
echo "</pre>";
echo "<a href='gestion_paginas_sistema.php'>← Volver a Gestión de Páginas</a>";
$conn->close();
?>
