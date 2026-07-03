<?php
// test_insert.php - Prueba de inserción manual
require_once 'configg.php';
$db = getDB();

echo "<h2>🧪 Test de Inserción Manual en Ventas</h2>";
echo "<hr>";

// 1. Verificar última cita completada
echo "<h3>1. Última cita completada</h3>";
try {
    $stmt = $db->query("
        SELECT c.*, s.id as servicio_id, s.precio, s.nombre as servicio_nombre_real
        FROM citas c
        LEFT JOIN servicios s ON TRIM(LOWER(c.servicio)) = TRIM(LOWER(s.nombre))
        WHERE c.estado = 'completada'
        ORDER BY c.id DESC
        LIMIT 1
    ");
    $cita = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($cita) {
        echo "<pre>";
        print_r($cita);
        echo "</pre>";
        
        $cita_id = $cita['id'];
        $servicio_id = $cita['servicio_id'];
        $precio = floatval($cita['precio'] ?? 0);
        $cliente_id = $cita['id_cliente'];
        
        echo "<p><strong>Análisis:</strong></p>";
        echo "<ul>";
        echo "<li>ID Cita: $cita_id</li>";
        echo "<li>Servicio en cita: '{$cita['servicio']}'</li>";
        echo "<li>Servicio ID encontrado: " . ($servicio_id ? $servicio_id : "❌ NULL") . "</li>";
        echo "<li>Precio: S/ $precio</li>";
        echo "<li>Cliente ID: " . ($cliente_id ? $cliente_id : "NULL") . "</li>";
        echo "</ul>";
        
        // 2. Intentar inserción manual
        echo "<h3>2. Intentando inserción manual</h3>";
        
        if ($servicio_id && $precio > 0) {
            try {
                // Primero verificar si ya existe
                $stmt_check = $db->prepare("
                    SELECT * FROM ventas 
                    WHERE tipo = 'servicio' 
                    AND servicio_id = ?
                    AND DATE(fecha_venta) = CURDATE()
                ");
                $stmt_check->execute([$servicio_id]);
                $existe = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if ($existe) {
                    echo "<p style='color:orange'>⚠️ Ya existe una venta para este servicio hoy:</p>";
                    echo "<pre>";
                    print_r($existe);
                    echo "</pre>";
                } else {
                    // Intentar insertar
                    $stmt_insert = $db->prepare("
                        INSERT INTO ventas (
                            tipo,
                            servicio_id,
                            cliente_id,
                            cantidad,
                            precio_unitario,
                            precio_total,
                            tienda,
                            descripcion,
                            fecha_venta
                        ) VALUES (
                            'servicio',
                            ?,
                            ?,
                            1,
                            ?,
                            ?,
                            'General',
                            ?,
                            NOW()
                        )
                    ");
                    
                    $descripcion = "Test manual - Cita #$cita_id";
                    
                    $resultado = $stmt_insert->execute([
                        $servicio_id,
                        $cliente_id,
                        $precio,
                        $precio,
                        $descripcion
                    ]);
                    
                    if ($resultado) {
                        $nuevo_id = $db->lastInsertId();
                        echo "<p style='color:green; font-size:18px; font-weight:bold'>✅ VENTA INSERTADA CORRECTAMENTE</p>";
                        echo "<p>Nuevo ID de venta: <strong>$nuevo_id</strong></p>";
                        
                        // Verificar que se insertó
                        $stmt_verify = $db->prepare("SELECT * FROM ventas WHERE id = ?");
                        $stmt_verify->execute([$nuevo_id]);
                        $venta_nueva = $stmt_verify->fetch(PDO::FETCH_ASSOC);
                        
                        echo "<p>Datos insertados:</p>";
                        echo "<pre>";
                        print_r($venta_nueva);
                        echo "</pre>";
                        
                        echo "<hr>";
                        echo "<h3>✅ AHORA VERIFICA:</h3>";
                        echo "<ol>";
                        echo "<li>Ve al módulo de <strong>Ingresos</strong></li>";
                        echo "<li>Asegúrate de que el filtro de fechas incluya hoy</li>";
                        echo "<li>Debería aparecer la venta con ID: $nuevo_id</li>";
                        echo "</ol>";
                        
                    } else {
                        echo "<p style='color:red'>❌ Error al insertar</p>";
                        echo "<pre>";
                        print_r($stmt_insert->errorInfo());
                        echo "</pre>";
                    }
                }
                
            } catch (Exception $e) {
                echo "<p style='color:red'>❌ Excepción: " . $e->getMessage() . "</p>";
                echo "<pre>" . $e->getTraceAsString() . "</pre>";
            }
        } else {
            echo "<p style='color:red'>❌ No se puede insertar:</p>";
            echo "<ul>";
            if (!$servicio_id) {
                echo "<li>No se encontró el servicio_id (el nombre del servicio no coincide)</li>";
                echo "<li>Servicio en cita: '{$cita['servicio']}'</li>";
                echo "<li>Servicios disponibles:</li>";
                $stmt_servicios = $db->query("SELECT id, nombre FROM servicios");
                while ($s = $stmt_servicios->fetch(PDO::FETCH_ASSOC)) {
                    echo "<li style='margin-left:20px'>ID {$s['id']}: '{$s['nombre']}'</li>";
                }
            }
            if ($precio <= 0) {
                echo "<li>El precio es 0 o inválido</li>";
            }
            echo "</ul>";
        }
        
    } else {
        echo "<p style='color:orange'>⚠️ No hay citas completadas</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}

// 3. Mostrar todas las ventas actuales
echo "<hr>";
echo "<h3>3. Todas las ventas en la base de datos</h3>";
try {
    $stmt = $db->query("
        SELECT v.*, 
               s.nombre as servicio_nombre,
               cl.nombre as cliente_nombre
        FROM ventas v
        LEFT JOIN servicios s ON v.servicio_id = s.id
        LEFT JOIN clientes cl ON v.cliente_id = cl.id
        ORDER BY v.id DESC
        LIMIT 10
    ");
    $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($ventas)) {
        echo "<p style='color:orange'>⚠️ NO HAY VENTAS EN LA BASE DE DATOS</p>";
    } else {
        echo "<table border='1' cellpadding='8' style='border-collapse:collapse; width:100%'>";
        echo "<tr style='background:#333; color:white'>";
        echo "<th>ID</th><th>Tipo</th><th>Servicio</th><th>Cliente</th><th>Precio</th><th>Fecha</th>";
        echo "</tr>";
        foreach ($ventas as $v) {
            echo "<tr>";
            echo "<td>{$v['id']}</td>";
            echo "<td>{$v['tipo']}</td>";
            echo "<td>" . ($v['servicio_nombre'] ?? 'N/A') . "</td>";
            echo "<td>" . ($v['cliente_nombre'] ?? 'Sin cliente') . "</td>";
            echo "<td style='color:green; font-weight:bold'>S/ {$v['precio_total']}</td>";
            echo "<td>{$v['fecha_venta']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}

// 4. Verificar estructura de filtros en ingresoss.php
echo "<hr>";
echo "<h3>4. Verificación de fechas actuales</h3>";
$hoy = date('Y-m-d');
$inicio_mes = date('Y-m-01');
$fin_mes = date('Y-m-t');
echo "<ul>";
echo "<li>Fecha de hoy: <strong>$hoy</strong></li>";
echo "<li>Inicio del mes: <strong>$inicio_mes</strong></li>";
echo "<li>Fin del mes: <strong>$fin_mes</strong></li>";
echo "</ul>";

echo "<p><strong>IMPORTANTE:</strong> Cuando vayas a Ingresos, asegúrate de que los filtros incluyan estas fechas.</p>";
?>