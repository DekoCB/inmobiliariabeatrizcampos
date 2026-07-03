<?php
// Archivo: exportar_excel.php
// Este script exporta los datos de la tabla clientes a un archivo Excel con estilos mejorados

// Configuración de la conexión a la base de datos
$servername = "localhost";
    $username = "u188616411_estancia";
    $password = "Estanci4_proyec@";
    $dbname = "u188616411_estancia";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// Consulta para obtener todos los clientes
$sql = "SELECT * FROM clientes ORDER BY fecha_registro DESC";
$result = $conn->query($sql);

// Nombre del archivo
$filename = "Registro_Clientes_" . date('Y-m-d_H-i-s') . ".xls";

// Configurar cabeceras para la descarga del archivo Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Crear el archivo Excel con estilos mejorados
echo '
<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <x:ExcelWorksheet>
                    <x:Name>Registro de Clientes</x:Name>
                    <x:WorksheetOptions>
                        <x:DisplayGridlines/>
                        <x:Print>
                            <x:ValidPrinterInfo/>
                            <x:PaperSizeIndex>9</x:PaperSizeIndex>
                            <x:HorizontalResolution>600</x:HorizontalResolution>
                            <x:VerticalResolution>600</x:VerticalResolution>
                        </x:Print>
                        <x:Selected/>
                        <x:FreezePanes/>
                        <x:FrozenNoSplit/>
                        <x:SplitHorizontal>1</x:SplitHorizontal>
                        <x:TopRowBottomPane>1</x:TopRowBottomPane>
                        <x:ActivePane>2</x:ActivePane>
                    </x:WorksheetOptions>
                </x:ExcelWorksheet>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            border: 2px solid #000000;
            font-family: Arial, sans-serif;
        }
        th {
            background-color: #4472C4;
            color: white;
            font-weight: bold;
            text-align: center;
            border: 1px solid #2F528F;
            padding: 10px;
            font-size: 12pt;
        }
        td {
            border: 1px solid #BFBFBF;
            padding: 8px;
            text-align: left;
            font-size: 10pt;
        }
        .numero {
            text-align: right;
        }
        .fecha {
            text-align: center;
        }
        .estado-reservado {
            background-color: #FFF2CC;
        }
        .estado-vendido {
            background-color: #C6EFCE;
        }
        .estado-cancelado {
            background-color: #FFC7CE;
        }
        tr:nth-child(even) {
            background-color: #F2F2F2;
        }
        h1 {
            font-family: Arial, sans-serif;
            font-size: 16pt;
            font-weight: bold;
            color: #1F4E78;
            margin-bottom: 10px;
        }
        .info {
            font-family: Arial, sans-serif;
            font-size: 10pt;
            color: #666666;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <h1>Registro de Clientes</h1>
    <div class="info">Fecha de exportación: ' . date('d/m/Y H:i:s') . '</div>
    
    <table>
        <tr>
            <th style="width: 40px;">ID</th>
            <th style="width: 120px;">Nombres</th>
            <th style="width: 120px;">Apellidos</th>
            <th style="width: 80px;">DNI</th>
            <th style="width: 80px;">Manzana</th>
            <th style="width: 60px;">Lote</th>
            <th style="width: 100px;">Precio Lote</th>
            <th style="width: 100px;">Cuota Mensual</th>
            <th style="width: 100px;">Teléfono</th>
            <th style="width: 150px;">Dirección</th>
            <th style="width: 100px;">Fecha Registro</th>
            <th style="width: 80px;">Estado</th>
            <th style="width: 100px;">Asesor</th>
        </tr>';

// Datos de los clientes
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Determinar la clase de estilo para el estado
        $estadoClass = '';
        if (isset($row['estado'])) {
            if (strtolower($row['estado']) == 'reservado') {
                $estadoClass = 'estado-reservado';
            } elseif (strtolower($row['estado']) == 'vendido') {
                $estadoClass = 'estado-vendido';
            } elseif (strtolower($row['estado']) == 'cancelado') {
                $estadoClass = 'estado-cancelado';
            }
        }
        
        echo '<tr>';
        echo '<td>' . (isset($row['id']) ? htmlspecialchars($row['id']) : '') . '</td>';
        echo '<td>' . htmlspecialchars($row['nombres']) . '</td>';
        echo '<td>' . htmlspecialchars($row['apellidos']) . '</td>';
        echo '<td>' . htmlspecialchars($row['dni']) . '</td>';
        echo '<td>' . htmlspecialchars($row['manzana']) . '</td>';
        echo '<td>' . htmlspecialchars($row['lote']) . '</td>';
        echo '<td class="numero">' . number_format(floatval($row['precio_lote']), 2, '.', ',') . '</td>';
        echo '<td class="numero">' . (isset($row['cuota_mensual']) ? number_format(floatval($row['cuota_mensual']), 2, '.', ',') : '0.00') . '</td>';
        echo '<td>' . (isset($row['telefono']) ? htmlspecialchars($row['telefono']) : '') . '</td>';
        echo '<td>' . (isset($row['direccion']) ? htmlspecialchars($row['direccion']) : '') . '</td>';
        echo '<td class="fecha">' . date('d/m/Y', strtotime($row['fecha_registro'])) . '</td>';
        echo '<td class="' . $estadoClass . '">' . htmlspecialchars($row['estado']) . '</td>';
        echo '<td>' . (isset($row['asesor']) ? htmlspecialchars($row['asesor']) : '') . '</td>';
        echo '</tr>';
    }
} else {
    echo '<tr><td colspan="13" style="text-align: center;">No hay clientes registrados</td></tr>';
}

echo '
    </table>
    
    <div class="info" style="margin-top: 15px;">Total de registros: ' . $result->num_rows . '</div>
</body>
</html>';

// Cerrar conexión
$conn->close();
?>