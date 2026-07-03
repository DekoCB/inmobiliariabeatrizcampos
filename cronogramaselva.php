<?php
// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_selva";
$password = "Selva_club12";
$dbname = "u188616411_selva";


// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die(json_encode(['error' => 'Error de conexión: ' . $conn->connect_error]));
}

// Establecer charset
$conn->set_charset("utf8");

// 🔥 CORRECCIÓN CRÍTICA: Verificar que se proporcionen AMBOS parámetros
if (!isset($_GET['dni']) || !isset($_GET['cliente_lote_id'])) {
    echo json_encode(['error' => 'Se requiere DNI y cliente_lote_id para obtener el cronograma específico']);
    exit;
}

$dni = mysqli_real_escape_string($conn, $_GET['dni']);
$cliente_lote_id = intval($_GET['cliente_lote_id']);

// 🎯 OBTENER INFORMACIÓN DEL CLIENTE ESPECÍFICO POR LOTE
$clienteQuery = $conn->prepare("SELECT * FROM clientes WHERE dni = ? AND id = ?");
$clienteQuery->bind_param("si", $dni, $cliente_lote_id);
$clienteQuery->execute();
$clienteResult = $clienteQuery->get_result();

if ($clienteResult->num_rows === 0) {
    echo json_encode(['error' => 'Cliente o lote específico no encontrado']);
    exit;
}

$cliente = $clienteResult->fetch_assoc();
$clienteQuery->close();

// Verificar si hay un número de cuotas específico en la solicitud
$numero_cuotas_request = isset($_GET['numero_cuotas']) ? intval($_GET['numero_cuotas']) : null;

// 🔥 CONSULTA CORREGIDA: Usar AMBOS filtros para obtener cronograma específico
$cuotasQuery = $conn->prepare("
    SELECT * FROM cronograma_pagos 
    WHERE cliente_dni = ? AND cliente_lote_id = ?
    ORDER BY numero_cuota ASC 
");
$cuotasQuery->bind_param("si", $dni, $cliente_lote_id);
$cuotasQuery->execute();
$cuotasResult = $cuotasQuery->get_result();

$cuotas = [];
while ($cuota = $cuotasResult->fetch_assoc()) {
    $cuotas[] = $cuota;
}
$cuotasQuery->close();

// 🎯 LÓGICA MEJORADA: Si no hay cuotas o se solicita regeneración
$regenerar_cronograma = false;

// Verificar si necesitamos regenerar el cronograma
if (count($cuotas) === 0) {
    $regenerar_cronograma = true;
    error_log("🔄 Regenerando cronograma: No existe cronograma para cliente_lote_id=$cliente_lote_id");
} elseif ($numero_cuotas_request && count($cuotas) != $numero_cuotas_request) {
    $regenerar_cronograma = true;
    error_log("🔄 Regenerando cronograma: Cambio de cuotas de " . count($cuotas) . " a $numero_cuotas_request");
} elseif (isset($_GET['monto_por_cuota'])) {
    // Si se está cambiando el monto por cuota, regenerar
    $monto_solicitado = floatval($_GET['monto_por_cuota']);
    $monto_actual = count($cuotas) > 0 ? floatval($cuotas[0]['monto']) : 0;
    
    if (abs($monto_solicitado - $monto_actual) > 0.01) { // Diferencia mayor a 1 centavo
        $regenerar_cronograma = true;
        error_log("🔄 Regenerando cronograma: Cambio de cuota de $monto_actual a $monto_solicitado");
    }
}

if ($regenerar_cronograma) {
    // Limpiar cronograma existente para este lote específico
    $limpiarQuery = $conn->prepare("DELETE FROM cronograma_pagos WHERE cliente_dni = ? AND cliente_lote_id = ?");
    $limpiarQuery->bind_param("si", $dni, $cliente_lote_id);
    $limpiarQuery->execute();
    $limpiarQuery->close();
    
    // Determinar parámetros para el nuevo cronograma
    $numeroCuotas = $numero_cuotas_request ?: ($cliente['numero_cuotas'] ?: 12);
    
    // 🎯 USAR CUOTA MENSUAL DEL CLIENTE O LA SOLICITADA
    $montoPorCuota = 0;
    if (isset($_GET['monto_por_cuota'])) {
        $montoPorCuota = floatval($_GET['monto_por_cuota']);
        
        // Actualizar la cuota mensual en la base de datos
        $updateCuota = $conn->prepare("UPDATE clientes SET cuota_mensual = ? WHERE id = ?");
        $updateCuota->bind_param("di", $montoPorCuota, $cliente_lote_id);
        $updateCuota->execute();
        $updateCuota->close();
        
        error_log("✅ Cuota mensual actualizada a $montoPorCuota para cliente_lote_id=$cliente_lote_id");
    } else {
        $montoPorCuota = floatval($cliente['cuota_mensual']) ?: 0;
    }
    
    // Si aún no tenemos cuota, calcular basándose en el precio
    if ($montoPorCuota <= 0) {
        // Obtener pagos iniciales para cálculo correcto
        $pagosQuery = $conn->prepare("
            SELECT COALESCE(SUM(CASE WHEN es_reserva = 1 OR es_pago_inicial = 1 THEN monto ELSE 0 END), 0) as pagos_iniciales
            FROM pagos 
            WHERE cliente_lote_id = ?
        ");
        $pagosQuery->bind_param("i", $cliente_lote_id);
        $pagosQuery->execute();
        $pagosResult = $pagosQuery->get_result();
        $pagosIniciales = $pagosResult->fetch_assoc()['pagos_iniciales'];
        $pagosQuery->close();
        
        $montoRestante = $cliente['precio_lote'] - $pagosIniciales;
        $montoPorCuota = round($montoRestante / $numeroCuotas, 2);
    }
    
    // Generar el nuevo cronograma
    $cuotas = [];
    $fechaActual = new DateTime();
    
    for ($i = 1; $i <= $numeroCuotas; $i++) {
        if ($i > 1) {
            $fechaActual->modify('+1 month');
        }
        
        $fechaVencimiento = $fechaActual->format('Y-m-d');
        
        // Insertar cuota en la base de datos
        $insertQuery = $conn->prepare("
            INSERT INTO cronograma_pagos (cliente_dni, cliente_lote_id, fecha_vencimiento, numero_cuota, monto, estado) 
            VALUES (?, ?, ?, ?, ?, 'pendiente')
        ");
        $insertQuery->bind_param("sisid", $dni, $cliente_lote_id, $fechaVencimiento, $i, $montoPorCuota);
        $insertQuery->execute();
        $insertQuery->close();
        
        // Agregar al array de respuesta
        $cuotas[] = [
            'numero_cuota' => $i,
            'fecha_vencimiento' => $fechaVencimiento,
            'monto' => $montoPorCuota,
            'estado' => 'pendiente',
            'cliente_dni' => $dni,
            'cliente_lote_id' => $cliente_lote_id,
            'cliente_id' => $cliente['id']
        ];
    }
    
    error_log("✅ Cronograma regenerado: $numeroCuotas cuotas de S/. $montoPorCuota c/u para cliente_lote_id=$cliente_lote_id");
}

// 🔥 VALIDACIÓN FINAL: Asegurar que todas las cuotas tienen cliente_lote_id
foreach ($cuotas as &$cuota) {
    if (!isset($cuota['cliente_lote_id']) || $cuota['cliente_lote_id'] != $cliente_lote_id) {
        $cuota['cliente_lote_id'] = $cliente_lote_id;
    }
    
    // Asegurar que el cliente_id esté presente
    if (!isset($cuota['cliente_id'])) {
        $cuota['cliente_id'] = $cliente['id'];
    }
}

// 🎯 RESPUESTA MEJORADA CON INFORMACIÓN ADICIONAL
$response = [
    'cliente' => $cliente,
    'cuotas' => $cuotas,
    'resumen' => [
        'total_cuotas' => count($cuotas),
        'monto_por_cuota' => count($cuotas) > 0 ? floatval($cuotas[0]['monto']) : 0,
        'total_cronograma' => array_sum(array_column($cuotas, 'monto')),
        'cliente_lote_id' => $cliente_lote_id,
        'regenerado' => $regenerar_cronograma
    ]
];

// Log para debugging
error_log("📊 Cronograma enviado: " . count($cuotas) . " cuotas para {$cliente['nombres']} {$cliente['apellidos']} (Lote: {$cliente['manzana']}-{$cliente['lote']})");

// Devolver los datos en formato JSON
echo json_encode($response);

// Cerrar la conexión
$conn->close();
?>