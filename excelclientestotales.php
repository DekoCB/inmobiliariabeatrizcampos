<?php
session_start();

// Verificar si el usuario está autenticado
if (!isset($_SESSION["usuario"]) || !isset($_SESSION["responsable_nombre"])) {
    header("location: index.php");
    exit();
}

// Configuración de bases de datos
$bases_datos = [
    "victor" => [
        "nombre" => "Proyecto Victor",
        "servidor" => "localhost",
        "usuario" => "u188616411_victor",
        "password" => "Piero2007-",
        "bd" => "u188616411_victor",
    ],
    "hogar" => [
        "nombre" => "Proyecto Hogar",
        "servidor" => "localhost",
        "usuario" => "u188616411_hogar",
        "password" => "Piero2007-",
        "bd" => "u188616411_hogar",
    ],
    "aurora" => [
        "nombre" => "Proyecto Aurora",
        "servidor" => "localhost",
        "usuario" => "u188616411_aurora",
        "password" => "Piero2007-",
        "db" => "u188616411_aurora",
        "color" => "#9b59b6",
    ],
    "colina" => [
        "nombre" => "Proyecto Colina",
        "servidor" => "localhost",
        "usuario" => "u188616411_colina",
        "password" => "Piero2007-",
        "db" => "u188616411_colina",
        "color" => "#1abc9c",
    ],
    "bosque" => [
        "nombre" => "Proyecto Bosque",
        "servidor" => "localhost",
        "usuario" => "u188616411_bosque",
        "password" => "Piero2007-",
        "db" => "u188616411_bosque",
        "color" => "#27ae60",
    ],
    "amelia" => [
        "nombre" => "Proyecto Amelia",
        "servidor" => "localhost",
        "usuario" => "u188616411_amelia",
        "password" => "Piero2007-",
        "db" => "u188616411_amelia",
        "color" => "#E91E8C",
    ],
    "veliz" => [
        "nombre" => "Proyecto Veliz",
        "servidor" => "localhost",
        "usuario" => "u188616411_veliz",
        "password" => "Piero2007-",
        "db" => "u188616411_veliz",
        "color" => "#3498db",
    ],
    "trujillo" => [
        "nombre" => "Proyecto Trujillo",
        "servidor" => "localhost",
        "usuario" => "u188616411_trujillo",
        "password" => "Piero2007-",
        "db" => "u188616411_trujillo",
        "color" => "#f39c12",
    ],
    "ignacio" => [
        "nombre" => "Proyecto Ignacio",
        "servidor" => "localhost",
        "usuario" => "u188616411_ignacio",
        "password" => "Piero2007-",
        "db" => "u188616411_ignacio",
        "color" => "#2c3e50",
    ],
];

// Obtener parámetros
$tipo = isset($_GET["tipo"]) ? $_GET["tipo"] : "todos";
$proyecto_key = isset($_GET["proyecto"]) ? $_GET["proyecto"] : "";

// Validar si se solicita un proyecto específico
if ($tipo === "proyecto" && empty($proyecto_key)) {
    die("Error: Debe especificar un proyecto");
}

// Array para almacenar todos los clientes
$todos_clientes = [];

// Función para obtener clientes de un proyecto
function obtenerClientesProyecto($config)
{
    try {
        $conn = new mysqli(
            $config["servidor"],
            $config["usuario"],
            $config["password"],
            $config["bd"],
        );

        if ($conn->connect_error) {
            return [];
        }

        $conn->set_charset("utf8mb4");

        $query = "SELECT
            nombres,
            apellidos,
            dni,
            manzana,
            lote,
            precio_lote,
            cuota_mensual,
            telefono,
            direccion,
            fecha_registro,
            estado,
            asesor,
            total_pagado,
            precio_restante
        FROM clientes
        ORDER BY fecha_registro DESC";

        $result = $conn->query($query);
        $clientes = [];

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $clientes[] = $row;
            }
        }

        $conn->close();
        return $clientes;
    } catch (Exception $e) {
        return [];
    }
}

// Obtener clientes según el tipo de exportación
if ($tipo === "todos") {
    // Exportar todos los proyectos
    foreach ($bases_datos as $key => $config) {
        $clientes = obtenerClientesProyecto($config);
        foreach ($clientes as $cliente) {
            $cliente["proyecto"] = $config["nombre"];
            $todos_clientes[] = $cliente;
        }
    }
    $nombre_archivo = "Clientes_Todos_Proyectos_" . date("Y-m-d_His") . ".xls";
} else {
    // Exportar un proyecto específico
    if (!isset($bases_datos[$proyecto_key])) {
        die("Error: Proyecto no válido");
    }

    $config = $bases_datos[$proyecto_key];
    $clientes = obtenerClientesProyecto($config);
    foreach ($clientes as $cliente) {
        $cliente["proyecto"] = $config["nombre"];
        $todos_clientes[] = $cliente;
    }
    $nombre_archivo =
        "Clientes_" .
        str_replace(" ", "_", $config["nombre"]) .
        "_" .
        date("Y-m-d_His") .
        ".xls";
}

// Configurar headers para descarga de Excel
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombre_archivo\"");
header("Pragma: no-cache");
header("Expires: 0");

// Agregar BOM para UTF-8
echo "\xEF\xBB\xBF";

// Crear tabla HTML que Excel interpretará
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th {
            background-color: #2c3e50;
            color: white;
            font-weight: bold;
            padding: 10px;
            text-align: center;
            border: 1px solid #000;
        }
        td {
            padding: 8px;
            border: 1px solid #000;
            text-align: left;
        }
        .numero {
            mso-number-format: "\#\,\#\#0\.00";
        }
        .texto {
            mso-number-format: "\@";
        }
    </style>
</head>
<body>
    <table>
        <thead>
            <tr>
                <th>PROYECTO</th>
                <th>NOMBRES</th>
                <th>APELLIDOS</th>
                <th>DNI</th>
                <th>MANZANA</th>
                <th>LOTE</th>
                <th>PRECIO LOTE (S/)</th>
                <th>CUOTA MENSUAL (S/)</th>
                <th>TELÉFONO</th>
                <th>DIRECCIÓN</th>
                <th>FECHA REGISTRO</th>
                <th>ESTADO</th>
                <th>ASESOR</th>
                <th>TOTAL PAGADO (S/)</th>
                <th>PRECIO RESTANTE (S/)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($todos_clientes)): ?>
                <tr>
                    <td colspan="15" style="text-align: center;">No hay clientes registrados</td>
                </tr>
            <?php else: ?>
                <?php foreach ($todos_clientes as $cliente): ?>
                    <tr>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["proyecto"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["nombres"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["apellidos"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["dni"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["manzana"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["lote"],
                        ); ?></td>
                        <td class="numero"><?php echo number_format(
                            $cliente["precio_lote"],
                            2,
                            ".",
                            "",
                        ); ?></td>
                        <td class="numero"><?php echo number_format(
                            $cliente["cuota_mensual"],
                            2,
                            ".",
                            "",
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["telefono"],
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["direccion"],
                        ); ?></td>
                        <td class="texto"><?php echo date(
                            "d/m/Y",
                            strtotime($cliente["fecha_registro"]),
                        ); ?></td>
                        <td class="texto"><?php echo strtoupper(
                            htmlspecialchars($cliente["estado"]),
                        ); ?></td>
                        <td class="texto"><?php echo htmlspecialchars(
                            $cliente["asesor"],
                        ); ?></td>
                        <td class="numero"><?php echo number_format(
                            $cliente["total_pagado"] ?? 0,
                            2,
                            ".",
                            "",
                        ); ?></td>
                        <td class="numero"><?php echo number_format(
                            $cliente["precio_restante"] ??
                                $cliente["precio_lote"],
                            2,
                            ".",
                            "",
                        ); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
