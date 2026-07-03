<?php
// obtener_cliente.php
require_once 'conexion.php'; // Ajusta la ruta según tu proyecto

// Verificar que se ha proporcionado un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de cliente no proporcionado']);
    exit;
}

$clienteId = $_GET['id'];

// Preparar consulta
$consulta = "SELECT * FROM clientes WHERE id = ? OR dni = ? LIMIT 1";
$stmt = $conn->prepare($consulta);
$stmt->bind_param('ss', $clienteId, $clienteId);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $cliente = $resultado->fetch_assoc();
    
    // Formatear para enviar como JSON
    $clienteData = [
        'id' => $cliente['id'] ?? $cliente['cliente_id'] ?? $cliente['id_cliente'] ?? $cliente['dni'],
        'nombres' => $cliente['nombres'],
        'apellidos' => $cliente['apellidos'],
        'dni' => $cliente['dni'],
        'telefono' => $cliente['telefono'] ?? '',
        'manzana' => $cliente['manzana'],
        'lote' => $cliente['lote'],
        'precio_lote' => $cliente['precio_lote'],
        'cuota_mensual' => $cliente['cuota_mensual'] ?? '',
        'estado' => $cliente['estado'],
        'asesor' => $cliente['asesor'] ?? '',
        'fecha_registro' => $cliente['fecha_registro']
    ];
    
    echo json_encode(['success' => true, 'cliente' => $clienteData]);
} else {
    echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
}

$stmt->close();
$conn->close();
?>