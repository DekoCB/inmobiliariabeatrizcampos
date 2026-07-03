<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'auth_checkk.php';
require_once 'configg.php';
header('Content-Type: application/json');

// Verificar que sea cliente
if (!es_cliente()) {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit();
}

try {
    $db = getDB();
    
    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['productos']) || empty($input['productos'])) {
        throw new Exception('No hay productos en el pedido');
    }
    
    $productos = $input['productos'];
    $usuario_id = obtener_id_usuario();
    
    // Verificar qué columna ID usa la tabla productos
    $columns = $db->query("SHOW COLUMNS FROM productos")->fetchAll(PDO::FETCH_COLUMN);
    $id_column = 'id_producto';
    if (in_array('id', $columns)) {
        $id_column = 'id';
    } elseif (in_array('producto_id', $columns)) {
        $id_column = 'producto_id';
    }
    
    // Obtener ID del cliente asociado al usuario
    $stmt = $db->prepare("SELECT id, nombre FROM clientes WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Si no existe cliente, crear uno
    if (!$cliente) {
        $nombre_usuario = obtener_nombre_usuario();
        $stmt = $db->prepare("
            INSERT INTO clientes (usuario_id, nombre, email, telefono, fecha_registro) 
            VALUES (?, ?, '', '', NOW())
        ");
        $stmt->execute([$usuario_id, $nombre_usuario]);
        $cliente_id = $db->lastInsertId();
    } else {
        $cliente_id = $cliente['id'];
    }
    
    // Iniciar transacción
    $db->beginTransaction();
    
    // Calcular total
    $total = 0;
    foreach ($productos as $producto) {
        $total += $producto['precio'] * $producto['cantidad'];
    }
    
    // Crear el pedido
    $stmt = $db->prepare("
        INSERT INTO pedidos (usuario_id, total, estado, fecha_pedido) 
        VALUES (?, ?, 'pendiente', NOW())
    ");
    $stmt->execute([$usuario_id, $total]);
    $pedido_id = $db->lastInsertId();
    
    // Insertar detalles del pedido, actualizar stock Y REGISTRAR VENTAS
    $ventas_registradas = [];
    
    foreach ($productos as $producto) {
        // Verificar stock disponible
        $stmt = $db->prepare("SELECT stock, tienda FROM productos WHERE {$id_column} = ?");
        $stmt->execute([$producto['id']]);
        $producto_db = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$producto_db) {
            throw new Exception("Producto no encontrado: " . $producto['nombre']);
        }
        
        if ($producto_db['stock'] < $producto['cantidad']) {
            throw new Exception("Stock insuficiente para: " . $producto['nombre']);
        }
        
        // Insertar detalle del pedido
        $stmt = $db->prepare("
            INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, precio_unitario, subtotal) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $subtotal = $producto['precio'] * $producto['cantidad'];
        $stmt->execute([
            $pedido_id,
            $producto['id'],
            $producto['cantidad'],
            $producto['precio'],
            $subtotal
        ]);
        
        // Actualizar stock del producto
        $stmt = $db->prepare("
            UPDATE productos 
            SET stock = stock - ? 
            WHERE {$id_column} = ?
        ");
        $stmt->execute([$producto['cantidad'], $producto['id']]);
        
        // ✅ REGISTRAR LA VENTA AUTOMÁTICAMENTE
        $tienda = $producto_db['tienda'] ?? 'Tienda Online';
        $descripcion = "Venta desde catálogo online - Pedido #{$pedido_id}";
        
        $stmt = $db->prepare("
            INSERT INTO ventas 
            (cliente_id, tipo, producto_id, cantidad, precio_unitario, precio_total, tienda, descripcion, fecha_venta) 
            VALUES (?, 'producto', ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $cliente_id,
            $producto['id'],
            $producto['cantidad'],
            $producto['precio'],
            $subtotal,
            $tienda,
            $descripcion
        ]);
        
        $venta_id = $db->lastInsertId();
        
        $ventas_registradas[] = [
            'venta_id' => $venta_id,
            'producto' => $producto['nombre'],
            'cantidad' => $producto['cantidad'],
            'total' => $subtotal
        ];
    }
    
    // ✅ CREAR NOTIFICACIÓN PARA ADMIN
    try {
        $mensaje_notif = "Nuevo pedido #{$pedido_id} realizado por " . obtener_nombre_usuario() . " por un total de S/ " . number_format($total, 2);
        
        $stmt = $db->prepare("
            INSERT INTO notificaciones (tipo, mensaje, referencia_id, fecha_creacion, leido) 
            VALUES ('pedido', ?, ?, NOW(), 0)
        ");
        $stmt->execute([$mensaje_notif, $pedido_id]);
    } catch (Exception $e) {
        // Si falla la notificación, continuar (no es crítico)
        error_log("Error creando notificación: " . $e->getMessage());
    }
    
    // Confirmar transacción
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Pedido realizado con éxito',
        'pedido_id' => $pedido_id,
        'ventas_registradas' => count($ventas_registradas),
        'total' => $total,
        'detalles_ventas' => $ventas_registradas
    ]);
    
} catch (Exception $e) {
    // Revertir transacción en caso de error
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    error_log("Error en procesar_pedido.php: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>