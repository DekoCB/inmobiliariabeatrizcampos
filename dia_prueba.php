<?php
// ARCHIVO: debug_estados.php
// DIAGNÓSTICO COMPLETO DE PROBLEMAS CON ESTADOS

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_prueba";
$password = "AHJB231S-a";
$dbname = "u188616411_prueba";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

echo "<!DOCTYPE html>
<html>
<head>
    <title>🔍 Diagnóstico de Estados</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .error { background-color: #ffebee; border-color: #f44336; }
        .warning { background-color: #fff3e0; border-color: #ff9800; }
        .success { background-color: #e8f5e8; border-color: #4caf50; }
        .info { background-color: #e3f2fd; border-color: #2196f3; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
        th { background-color: #f2f2f2; }
        .problema { background-color: #ffcdd2; }
        .ok { background-color: #c8e6c9; }
        .btn { padding: 10px 15px; margin: 5px; background-color: #2196f3; color: white; text-decoration: none; border-radius: 3px; }
        .btn:hover { background-color: #1976d2; }
        pre { background-color: #f5f5f5; padding: 10px; border-radius: 3px; overflow-x: auto; }
    </style>
</head>
<body>
<div class='container'>";

// FUNCIÓN 1: DIAGNÓSTICO COMPLETO DE ESTADOS
function diagnosticoCompleto($conn) {
    echo "<div class='section info'>
            <h2>🔍 DIAGNÓSTICO COMPLETO DE ESTADOS</h2>";
    
    $query = "SELECT 
                c.id,
                c.dni,
                c.nombres,
                c.apellidos,
                c.manzana,
                c.lote,
                c.estado,
                CHAR_LENGTH(c.estado) as longitud_estado,
                ASCII(c.estado) as ascii_primer_char,
                HEX(c.estado) as hex_estado,
                c.total_pagado,
                c.precio_lote,
                c.precio_restante,
                COALESCE(SUM(p.monto), 0) as suma_pagos_reales,
                COUNT(p.id) as total_pagos,
                -- Estado que debería tener
                CASE 
                    WHEN c.total_pagado >= c.precio_lote THEN 'contado'
                    WHEN c.total_pagado > 0 THEN 'financiamiento'
                    ELSE 'reservado'
                END as estado_esperado,
                -- Tipo de problema
                CASE 
                    WHEN c.estado IS NULL THEN 'ESTADO_NULL'
                    WHEN c.estado = '' THEN 'ESTADO_VACIO'
                    WHEN CHAR_LENGTH(c.estado) = 0 THEN 'ESTADO_LONGITUD_CERO'
                    WHEN c.estado NOT IN ('reservado', 'financiamiento', 'contado') THEN 'ESTADO_INVALIDO'
                    WHEN c.total_pagado != COALESCE(SUM(p.monto), 0) THEN 'INCONSISTENCIA_PAGOS'
                    WHEN (c.total_pagado >= c.precio_lote AND c.estado != 'contado') THEN 'DEBERIA_SER_CONTADO'
                    WHEN (c.total_pagado > 0 AND c.total_pagado < c.precio_lote AND c.estado != 'financiamiento') THEN 'DEBERIA_SER_FINANCIAMIENTO'
                    ELSE 'OK'
                END as problema
              FROM clientes c
              LEFT JOIN pagos p ON c.id = p.cliente_id
              GROUP BY c.id
              ORDER BY c.dni, c.manzana, c.lote";
    
    $result = $conn->query($query);
    
    echo "<table>
            <tr>
                <th>ID</th>
                <th>DNI</th>
                <th>Nombre</th>
                <th>Lote</th>
                <th>Estado BD</th>
                <th>Longitud</th>
                <th>HEX</th>
                <th>Estado Esperado</th>
                <th>Total Pagado</th>
                <th>Suma Pagos</th>
                <th>Problema</th>
            </tr>";
    
    $problemas = 0;
    $estados_vacios = 0;
    $estados_null = 0;
    
    while ($row = $result->fetch_assoc()) {
        $clase = ($row['problema'] != 'OK') ? 'problema' : 'ok';
        if ($row['problema'] != 'OK') $problemas++;
        if ($row['estado'] === '' || $row['longitud_estado'] == 0) $estados_vacios++;
        if ($row['estado'] === null) $estados_null++;
        
        echo "<tr class='$clase'>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['dni'] . "</td>";
        echo "<td>" . $row['nombres'] . " " . $row['apellidos'] . "</td>";
        echo "<td>" . $row['manzana'] . "-" . $row['lote'] . "</td>";
        echo "<td><strong>'" . ($row['estado'] ?? 'NULL') . "'</strong></td>";
        echo "<td>" . $row['longitud_estado'] . "</td>";
        echo "<td>" . $row['hex_estado'] . "</td>";
        echo "<td>" . $row['estado_esperado'] . "</td>";
        echo "<td>$" . number_format($row['total_pagado'], 2) . "</td>";
        echo "<td>$" . number_format($row['suma_pagos_reales'], 2) . "</td>";
        echo "<td><strong>" . $row['problema'] . "</strong></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "<div class='warning'>
            <h3>📊 RESUMEN DE PROBLEMAS:</h3>
            <ul>
                <li><strong>Total de registros con problemas:</strong> $problemas</li>
                <li><strong>Estados vacíos:</strong> $estados_vacios</li>
                <li><strong>Estados NULL:</strong> $estados_null</li>
            </ul>
          </div>";
    echo "</div>";
    
    return ['problemas' => $problemas, 'vacios' => $estados_vacios, 'nulls' => $estados_null];
}

// FUNCIÓN 2: VERIFICAR ESTRUCTURA DE LA TABLA
function verificarEstructuraTabla($conn) {
    echo "<div class='section info'>
            <h2>🔧 VERIFICACIÓN DE ESTRUCTURA DE TABLA</h2>";
    
    // Obtener información de la columna estado
    $query = "SHOW COLUMNS FROM clientes LIKE 'estado'";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $column_info = $result->fetch_assoc();
        echo "<h3>Información de la columna 'estado':</h3>";
        echo "<pre>" . print_r($column_info, true) . "</pre>";
        
        // Verificar si es ENUM
        if (strpos($column_info['Type'], 'enum') !== false) {
            echo "<div class='success'>✅ La columna es de tipo ENUM</div>";
        } else {
            echo "<div class='error'>❌ La columna NO es de tipo ENUM</div>";
        }
    } else {
        echo "<div class='error'>❌ No se encontró la columna 'estado'</div>";
    }
    
    echo "</div>";
}

// FUNCIÓN 3: RASTREAR CAMBIOS DE ESTADO EN TIEMPO REAL
function rastrearCambiosEstado($conn, $cliente_id) {
    echo "<div class='section warning'>
            <h2>🔍 RASTREADOR DE CAMBIOS DE ESTADO</h2>";
    
    if (!$cliente_id) {
        echo "<p>Especifica un cliente_id para rastrear cambios.</p>";
        return;
    }
    
    // Estado ANTES
    $query_antes = "SELECT id, dni, nombres, apellidos, manzana, lote, estado, 
                           total_pagado, precio_lote, precio_restante 
                    FROM clientes WHERE id = ?";
    $stmt = $conn->prepare($query_antes);
    $stmt->bind_param("i", $cliente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $antes = $result->fetch_assoc();
        echo "<h3>📋 ESTADO ANTES:</h3>";
        echo "<table>
                <tr><th>Campo</th><th>Valor</th><th>Tipo</th><th>Longitud</th><th>HEX</th></tr>
                <tr><td>ID</td><td>{$antes['id']}</td><td>" . gettype($antes['id']) . "</td><td>-</td><td>-</td></tr>
                <tr><td>DNI</td><td>{$antes['dni']}</td><td>" . gettype($antes['dni']) . "</td><td>" . strlen($antes['dni']) . "</td><td>" . bin2hex($antes['dni']) . "</td></tr>
                <tr><td>Estado</td><td>'{$antes['estado']}'</td><td>" . gettype($antes['estado']) . "</td><td>" . strlen($antes['estado']) . "</td><td>" . bin2hex($antes['estado']) . "</td></tr>
                <tr><td>Total Pagado</td><td>{$antes['total_pagado']}</td><td>" . gettype($antes['total_pagado']) . "</td><td>-</td><td>-</td></tr>
                <tr><td>Precio Lote</td><td>{$antes['precio_lote']}</td><td>" . gettype($antes['precio_lote']) . "</td><td>-</td><td>-</td></tr>
              </table>";
    }
    $stmt->close();
    
    echo "</div>";
}

// FUNCIÓN 4: SIMULAR COBRANZA Y RASTREAR CAMBIOS
function simularCobranzaConRastreo($conn, $cliente_id, $monto_pago) {
    echo "<div class='section warning'>
            <h2>🧪 SIMULACIÓN DE COBRANZA CON RASTREO COMPLETO</h2>";
    
    if (!$cliente_id || !$monto_pago) {
        echo "<p>Especifica cliente_id y monto_pago para simular.</p>";
        return;
    }
    
    try {
        // PASO 1: Estado inicial
        echo "<h3>PASO 1: Estado inicial</h3>";
        $query_inicial = "SELECT * FROM clientes WHERE id = ?";
        $stmt = $conn->prepare($query_inicial);
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $inicial = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$inicial) {
            echo "<div class='error'>Cliente no encontrado</div>";
            return;
        }
        
        echo "<table>
                <tr><th>Campo</th><th>Valor</th><th>HEX</th></tr>
                <tr><td>Estado</td><td>'{$inicial['estado']}'</td><td>" . bin2hex($inicial['estado']) . "</td></tr>
                <tr><td>Total Pagado</td><td>{$inicial['total_pagado']}</td><td>-</td></tr>
                <tr><td>Precio Restante</td><td>{$inicial['precio_restante']}</td><td>-</td></tr>
              </table>";
        
        // PASO 2: Calcular nuevos valores
        echo "<h3>PASO 2: Cálculos</h3>";
        $nuevo_total_pagado = $inicial['total_pagado'] + $monto_pago;
        $nuevo_precio_restante = $inicial['precio_lote'] - $nuevo_total_pagado;
        
        if ($nuevo_precio_restante < 0) {
            $nuevo_precio_restante = 0;
            $nuevo_total_pagado = $inicial['precio_lote'];
        }
        
        // Determinar estado
        $nuevo_estado = $inicial['estado'];
        if ($nuevo_total_pagado >= $inicial['precio_lote']) {
            $nuevo_estado = 'contado';
        } elseif ($nuevo_total_pagado > 0) {
            $nuevo_estado = 'financiamiento';
        }
        
        echo "<table>
                <tr><th>Campo</th><th>Valor Anterior</th><th>Valor Nuevo</th></tr>
                <tr><td>Total Pagado</td><td>{$inicial['total_pagado']}</td><td>$nuevo_total_pagado</td></tr>
                <tr><td>Precio Restante</td><td>{$inicial['precio_restante']}</td><td>$nuevo_precio_restante</td></tr>
                <tr><td>Estado</td><td>'{$inicial['estado']}'</td><td>'$nuevo_estado'</td></tr>
              </table>";
        
        // PASO 3: Preparar query de actualización
        echo "<h3>PASO 3: Query de actualización</h3>";
        $query_update = "UPDATE clientes SET total_pagado = ?, precio_restante = ?, estado = ? WHERE id = ?";
        echo "<pre>Query: $query_update</pre>";
        echo "<pre>Parámetros: 
total_pagado = $nuevo_total_pagado (tipo: " . gettype($nuevo_total_pagado) . ")
precio_restante = $nuevo_precio_restante (tipo: " . gettype($nuevo_precio_restante) . ")
estado = '$nuevo_estado' (tipo: " . gettype($nuevo_estado) . ", longitud: " . strlen($nuevo_estado) . ", HEX: " . bin2hex($nuevo_estado) . ")
id = $cliente_id</pre>";
        
        // PASO 4: Ejecutar actualización con debugging
        echo "<h3>PASO 4: Ejecutando actualización</h3>";
        $stmt_update = $conn->prepare($query_update);
        
        if (!$stmt_update) {
            echo "<div class='error'>Error al preparar query: " . $conn->error . "</div>";
            return;
        }
        
        $stmt_update->bind_param("ddsi", $nuevo_total_pagado, $nuevo_precio_restante, $nuevo_estado, $cliente_id);
        
        if (!$stmt_update->execute()) {
            echo "<div class='error'>Error al ejecutar query: " . $stmt_update->error . "</div>";
            return;
        }
        
        echo "<div class='success'>✅ Query ejecutada correctamente. Filas afectadas: " . $stmt_update->affected_rows . "</div>";
        $stmt_update->close();
        
        // PASO 5: Verificar estado después de la actualización
        echo "<h3>PASO 5: Estado después de la actualización</h3>";
        $query_despues = "SELECT * FROM clientes WHERE id = ?";
        $stmt = $conn->prepare($query_despues);
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $despues = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        echo "<table>
                <tr><th>Campo</th><th>Valor</th><th>HEX</th><th>¿Cambió?</th></tr>
                <tr><td>Estado</td><td>'{$despues['estado']}'</td><td>" . bin2hex($despues['estado']) . "</td><td>" . ($inicial['estado'] != $despues['estado'] ? 'SÍ' : 'NO') . "</td></tr>
                <tr><td>Total Pagado</td><td>{$despues['total_pagado']}</td><td>-</td><td>" . ($inicial['total_pagado'] != $despues['total_pagado'] ? 'SÍ' : 'NO') . "</td></tr>
                <tr><td>Precio Restante</td><td>{$despues['precio_restante']}</td><td>-</td><td>" . ($inicial['precio_restante'] != $despues['precio_restante'] ? 'SÍ' : 'NO') . "</td></tr>
              </table>";
        
        // PASO 6: Verificar si el estado se corrompió
        if ($despues['estado'] != $nuevo_estado) {
            echo "<div class='error'>
                    <h4>❌ PROBLEMA DETECTADO:</h4>
                    <p>El estado esperado era '<strong>$nuevo_estado</strong>' pero se guardó '<strong>{$despues['estado']}</strong>'</p>
                    <p>Longitud esperada: " . strlen($nuevo_estado) . ", Longitud guardada: " . strlen($despues['estado']) . "</p>
                    <p>HEX esperado: " . bin2hex($nuevo_estado) . ", HEX guardado: " . bin2hex($despues['estado']) . "</p>
                  </div>";
        } else {
            echo "<div class='success'>✅ El estado se guardó correctamente</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>Error en simulación: " . $e->getMessage() . "</div>";
    }
    
    echo "</div>";
}

// FUNCIÓN 5: REPARAR ESTADOS CORRUPTOS
function repararEstadosCorruptos($conn) {
    echo "<div class='section warning'>
            <h2>🔧 REPARAR ESTADOS CORRUPTOS</h2>";
    
    try {
        $conn->begin_transaction();
        
        // Encontrar registros con estados problemáticos
        $query = "SELECT id, estado, total_pagado, precio_lote,
                         CASE 
                             WHEN total_pagado >= precio_lote THEN 'contado'
                             WHEN total_pagado > 0 THEN 'financiamiento'
                             ELSE 'reservado'
                         END as estado_correcto
                  FROM clientes 
                  WHERE estado IS NULL 
                     OR estado = '' 
                     OR CHAR_LENGTH(estado) = 0
                     OR estado NOT IN ('reservado', 'financiamiento', 'contado')";
        
        $result = $conn->query($query);
        $reparaciones = 0;
        
        echo "<h3>Registros a reparar:</h3>";
        echo "<table>
                <tr><th>ID</th><th>Estado Actual</th><th>Estado Correcto</th><th>Resultado</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            $update_query = "UPDATE clientes SET estado = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $row['estado_correcto'], $row['id']);
            
            if ($stmt->execute()) {
                echo "<tr><td>{$row['id']}</td><td>'{$row['estado']}'</td><td>'{$row['estado_correcto']}'</td><td class='success'>✅ Reparado</td></tr>";
                $reparaciones++;
            } else {
                echo "<tr><td>{$row['id']}</td><td>'{$row['estado']}'</td><td>'{$row['estado_correcto']}'</td><td class='error'>❌ Error</td></tr>";
            }
            $stmt->close();
        }
        
        echo "</table>";
        echo "<p><strong>Total reparaciones: $reparaciones</strong></p>";
        
        $conn->commit();
        echo "<div class='success'>✅ Reparaciones completadas</div>";
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<div class='error'>Error: " . $e->getMessage() . "</div>";
    }
    
    echo "</div>";
}

// INTERFAZ PRINCIPAL
echo "<h1>🔍 DIAGNÓSTICO COMPLETO DE ESTADOS</h1>";

// Navegación
echo "<div class='section'>
        <h2>Selecciona una acción:</h2>
        <a href='?accion=diagnostico' class='btn'>📊 Diagnóstico Completo</a>
        <a href='?accion=estructura' class='btn'>🔧 Verificar Estructura</a>
        <a href='?accion=rastrear&cliente_id=1' class='btn'>🔍 Rastrear Cliente ID 1</a>
        <a href='?accion=simular&cliente_id=1&monto=500' class='btn'>🧪 Simular Cobranza</a>
        <a href='?accion=reparar' class='btn'>🔧 Reparar Estados</a>
      </div>";

// Ejecutar acción seleccionada
$accion = $_GET['accion'] ?? 'diagnostico';

switch ($accion) {
    case 'diagnostico':
        diagnosticoCompleto($conn);
        break;
    
    case 'estructura':
        verificarEstructuraTabla($conn);
        break;
    
    case 'rastrear':
        $cliente_id = $_GET['cliente_id'] ?? null;
        rastrearCambiosEstado($conn, $cliente_id);
        break;
    
    case 'simular':
        $cliente_id = $_GET['cliente_id'] ?? null;
        $monto = $_GET['monto'] ?? null;
        simularCobranzaConRastreo($conn, $cliente_id, $monto);
        break;
    
    case 'reparar':
        repararEstadosCorruptos($conn);
        break;
}

echo "</div>
</body>
</html>";

$conn->close();
?>