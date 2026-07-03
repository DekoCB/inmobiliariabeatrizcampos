<?php
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_leon";
$password = "Le0n2025";
$dbname = "u188616411_leon_sistema";
// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);
// Verificar conexión
if ($conn->connect_error) {
    die(json_encode(['error' => 'Error de conexión: ' . $conn->connect_error]));
}
// Establecer charset
$conn->set_charset("utf8");
// Verificar que se ha proporcionado un DNI
if (!isset($_GET['dni'])) {
    echo json_encode(['error' => 'No se proporcionó un DNI']);
    exit;
}
$dni = mysqli_real_escape_string($conn, $_GET['dni']);
// Obtener información del cliente
$clienteQuery = $conn->prepare("SELECT * FROM clientes WHERE dni = ?");
$clienteQuery->bind_param("s", $dni);
$clienteQuery->execute();
$clienteResult = $clienteQuery->get_result();
if ($clienteResult->num_rows === 0) {
    echo json_encode(['error' => 'Cliente no encontrado']);
    exit;
}
$cliente = $clienteResult->fetch_assoc();
$clienteQuery->close();
// Verificar si hay un número de cuotas específico en la solicitud
$numero_cuotas_request = isset($_GET['numero_cuotas']) ? intval($_GET['numero_cuotas']) : null;

// Obtener el precio del lote desde la base de datos
$precio_lote = isset($cliente['precio_lote']) ? floatval($cliente['precio_lote']) : 0;

// Obtener cuotas del cronograma
$cuotasQuery = $conn->prepare("
    SELECT * FROM cronograma_pagos 
    WHERE cliente_dni = ?
    ORDER BY numero_cuota ASC 
");
$cuotasQuery->bind_param("s", $dni);
$cuotasQuery->execute();
$cuotasResult = $cuotasQuery->get_result();
$cuotas = [];
while ($cuota = $cuotasResult->fetch_assoc()) {
    $cuotas[] = $cuota;
}
$cuotasQuery->close();
// Si no hay cuotas en el cronograma, generar un cronograma temporal
if (count($cuotas) === 0) {
    // Determinar el número de cuotas a usar
    // Priorizar: 1) Número de la solicitud, 2) Número guardado en cliente, 3) Default 12
    $numeroCuotas = $numero_cuotas_request ?: ($cliente['numero_cuotas'] ?: 12);
    
    // NUEVA LÓGICA: Calcular monto por cuota basado en el precio del lote dividido por el número de cuotas
    $montoPorCuota = ($numeroCuotas > 0 && $precio_lote > 0) ? ($precio_lote / $numeroCuotas) : 0;
    
    $fechaActual = new DateTime();
    
    for ($i = 1; $i <= $numeroCuotas; $i++) {
        if ($i > 1) {
            $fechaActual->modify('+1 month');
        }
        
        $cuotas[] = [
            'numero_cuota' => $i,
            'fecha_vencimiento' => $fechaActual->format('Y-m-d'),
            'monto' => $montoPorCuota,
            'estado' => 'pendiente'
        ];
    }
}
// Si hay un número específico de cuotas solicitado y es diferente al número de cuotas existentes,
// regeneramos el cronograma con el nuevo número
else if ($numero_cuotas_request && count($cuotas) != $numero_cuotas_request) {
    $cuotas = [];
    
    // NUEVA LÓGICA: Calcular monto por cuota basado en el precio del lote dividido por el número de cuotas
    $montoPorCuota = ($numero_cuotas_request > 0 && $precio_lote > 0) ? ($precio_lote / $numero_cuotas_request) : 0;
    
    $fechaActual = new DateTime();
    
    for ($i = 1; $i <= $numero_cuotas_request; $i++) {
        if ($i > 1) {
            $fechaActual->modify('+1 month');
        }
        
        $cuotas[] = [
            'numero_cuota' => $i,
            'fecha_vencimiento' => $fechaActual->format('Y-m-d'),
            'monto' => $montoPorCuota,
            'estado' => 'pendiente'
        ];
    }
}
// Devolver los datos en formato JSON
echo json_encode([
    'cliente' => $cliente,
    'cuotas' => $cuotas
]);
// Cerrar la conexión
$conn->close();
?>