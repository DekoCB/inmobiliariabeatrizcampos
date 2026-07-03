<?php
// eliminar_cliente.php - Versión mejorada para manejar pagos sin información de lote
include 'pilcomayoconexion.php';

// Habilitar la visualización de errores para depuración
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Función para registrar mensajes de depuración
function log_debug($message) {
    file_put_contents('debug_eliminar_cliente.log', date('Y-m-d H:i:s') . ': ' . $message . "\n", FILE_APPEND);
}

// Verificar si se recibió un ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>
        alert('No se especificó un registro para eliminar');
        window.location.href = 'pilcomayocliente.php'; 
    </script>";
    exit;
}

$id = $_GET['id'];
log_debug("ID recibido: $id");

try {
    // Iniciar transacción para asegurar integridad de datos
    $conn->autocommit(FALSE);
    
    // Obtener las columnas de la tabla clientes
    $columns_query = "SHOW COLUMNS FROM clientes";
    $columns_result = $conn->query($columns_query);

    if (!$columns_result) {
        throw new Exception("Error al consultar la estructura de la tabla: " . $conn->error);
    }

    $column_names = [];
    while ($column = $columns_result->fetch_assoc()) {
        $column_names[] = $column['Field'];
    }

    // Identificar la columna de ID primario correcta
    $primary_id_column = '';
    if (in_array('id', $column_names)) {
        $primary_id_column = 'id';
    } elseif (in_array('ID', $column_names)) {
        $primary_id_column = 'ID';
    } elseif (in_array('Id', $column_names)) {
        $primary_id_column = 'Id';
    } else {
        throw new Exception("No se encontró una columna de ID en la tabla clientes");
    }

    log_debug("Columna de ID primario: $primary_id_column");

    // Obtener información completa del cliente específico
    $check_sql = "SELECT * FROM clientes WHERE $primary_id_column = ?";
    $check_stmt = $conn->prepare($check_sql);

    if (!$check_stmt) {
        throw new Exception("Error al preparar la consulta de verificación: " . $conn->error);
    }

    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("No se encontró ningún cliente con el ID: $id");
    }

    $cliente_info = $result->fetch_assoc();
    $client_dni = isset($cliente_info['dni']) ? $cliente_info['dni'] : '';
    $client_id = $cliente_info[$primary_id_column];
    $client_lote = isset($cliente_info['lote']) ? $cliente_info['lote'] : '';
    $client_manzana = isset($cliente_info['manzana']) ? $cliente_info['manzana'] : '';
    
    log_debug("Cliente encontrado - ID: $client_id, DNI: $client_dni, Lote: $client_lote, Manzana: $client_manzana");
    $check_stmt->close();

    // Verificar si el cliente tiene otros lotes
    $otros_lotes_sql = "SELECT COUNT(*) as total, GROUP_CONCAT(CONCAT('Lote: ', lote, ' (ID: ', $primary_id_column, ')') SEPARATOR ', ') as lotes_info FROM clientes WHERE dni = ? AND $primary_id_column != ?";
    $otros_lotes_stmt = $conn->prepare($otros_lotes_sql);
    $otros_lotes_stmt->bind_param("si", $client_dni, $client_id);
    $otros_lotes_stmt->execute();
    $otros_lotes_result = $otros_lotes_stmt->get_result();
    $otros_lotes_data = $otros_lotes_result->fetch_assoc();
    $tiene_otros_lotes = $otros_lotes_data['total'] > 0;
    $info_otros_lotes = $otros_lotes_data['lotes_info'];
    $otros_lotes_stmt->close();
    
    log_debug("Cliente tiene otros lotes: " . ($tiene_otros_lotes ? 'SÍ' : 'NO'));
    if ($tiene_otros_lotes) {
        log_debug("Otros lotes del cliente: " . $info_otros_lotes);
    }

    // Variables para contar eliminaciones
    $eliminaciones_total = [
        'cronograma_pagos' => 0,
        'ingresos' => 0,
        'pagos' => 0
    ];

    // PASO 1: Eliminar cronograma_pagos específico del lote
    $check_cronograma_table = $conn->query("SHOW TABLES LIKE 'cronograma_pagos'");
    if ($check_cronograma_table && $check_cronograma_table->num_rows > 0) {
        log_debug("Eliminando cronograma_pagos...");
        
        // Obtener columnas de cronograma_pagos
        $cronograma_columns_query = "SHOW COLUMNS FROM cronograma_pagos";
        $cronograma_columns_result = $conn->query($cronograma_columns_query);
        $cronograma_column_names = [];
        
        if ($cronograma_columns_result) {
            while ($column = $cronograma_columns_result->fetch_assoc()) {
                $cronograma_column_names[] = $column['Field'];
            }
        }

        // Estrategia de eliminación para cronograma_pagos
        if (in_array('cliente_lote_id', $cronograma_column_names)) {
            $delete_cronograma_sql = "DELETE FROM cronograma_pagos WHERE cliente_lote_id = ?";
            $delete_cronograma_stmt = $conn->prepare($delete_cronograma_sql);
            $delete_cronograma_stmt->bind_param("i", $client_id);
            
            if ($delete_cronograma_stmt->execute()) {
                $eliminaciones_total['cronograma_pagos'] = $delete_cronograma_stmt->affected_rows;
                log_debug("Cronograma eliminado por cliente_lote_id: " . $eliminaciones_total['cronograma_pagos']);
            }
            $delete_cronograma_stmt->close();
        } elseif (!empty($client_dni) && !empty($client_lote)) {
            $has_dni = in_array('cliente_dni', $cronograma_column_names);
            $has_lote = in_array('lote', $cronograma_column_names);
            $has_manzana = in_array('manzana', $cronograma_column_names);
            
            if ($has_dni && $has_lote) {
                if ($has_manzana && !empty($client_manzana)) {
                    $delete_cronograma_sql = "DELETE FROM cronograma_pagos WHERE cliente_dni = ? AND lote = ? AND manzana = ?";
                    $delete_cronograma_stmt = $conn->prepare($delete_cronograma_sql);
                    $delete_cronograma_stmt->bind_param("sss", $client_dni, $client_lote, $client_manzana);
                } else {
                    $delete_cronograma_sql = "DELETE FROM cronograma_pagos WHERE cliente_dni = ? AND lote = ?";
                    $delete_cronograma_stmt = $conn->prepare($delete_cronograma_sql);
                    $delete_cronograma_stmt->bind_param("ss", $client_dni, $client_lote);
                }
                
                if ($delete_cronograma_stmt && $delete_cronograma_stmt->execute()) {
                    $eliminaciones_total['cronograma_pagos'] = $delete_cronograma_stmt->affected_rows;
                    log_debug("Cronograma eliminado por DNI+Lote: " . $eliminaciones_total['cronograma_pagos']);
                }
                if ($delete_cronograma_stmt) $delete_cronograma_stmt->close();
            }
        }
    }

    // PASO 2: Eliminar ingresos específicos del lote
    log_debug("Eliminando ingresos...");
    $ingresos_columns_query = "SHOW COLUMNS FROM ingresos";
    $ingresos_columns_result = $conn->query($ingresos_columns_query);
    $ingresos_column_names = [];
    
    if ($ingresos_columns_result) {
        while ($column = $ingresos_columns_result->fetch_assoc()) {
            $ingresos_column_names[] = $column['Field'];
        }
    }

    if (in_array('cliente_lote_id', $ingresos_column_names)) {
        $delete_ingresos_sql = "DELETE FROM ingresos WHERE cliente_lote_id = ?";
        $delete_ingresos_stmt = $conn->prepare($delete_ingresos_sql);
        $delete_ingresos_stmt->bind_param("i", $client_id);
        
        if ($delete_ingresos_stmt->execute()) {
            $eliminaciones_total['ingresos'] = $delete_ingresos_stmt->affected_rows;
            log_debug("Ingresos eliminados por cliente_lote_id: " . $eliminaciones_total['ingresos']);
        }
        $delete_ingresos_stmt->close();
    } elseif (!$tiene_otros_lotes && !empty($client_dni) && in_array('cliente_dni', $ingresos_column_names)) {
        $delete_ingresos_sql = "DELETE FROM ingresos WHERE cliente_dni = ?";
        $delete_ingresos_stmt = $conn->prepare($delete_ingresos_sql);
        $delete_ingresos_stmt->bind_param("s", $client_dni);
        
        if ($delete_ingresos_stmt->execute()) {
            $eliminaciones_total['ingresos'] = $delete_ingresos_stmt->affected_rows;
            log_debug("Ingresos eliminados por DNI (sin otros lotes): " . $eliminaciones_total['ingresos']);
        }
        $delete_ingresos_stmt->close();
    }

    // PASO 3: MEJORADO - Eliminar pagos con estrategia más robusta
    log_debug("Eliminando pagos con estrategia mejorada...");
    $pagos_columns_query = "SHOW COLUMNS FROM pagos";
    $pagos_columns_result = $conn->query($pagos_columns_query);
    $pagos_column_names = [];
    
    if ($pagos_columns_result) {
        while ($column = $pagos_columns_result->fetch_assoc()) {
            $pagos_column_names[] = $column['Field'];
        }
    }

    // Verificar qué pagos existen para este DNI
    $check_pagos_sql = "SELECT COUNT(*) as total, 
                                GROUP_CONCAT(DISTINCT 
                                    CASE 
                                        WHEN lote IS NOT NULL AND lote != '' THEN CONCAT('Lote: ', lote)
                                        ELSE 'Sin lote específico'
                                    END
                                    SEPARATOR ', '
                                ) as info_pagos
                        FROM pagos WHERE cliente_dni = ?";
    $check_pagos_stmt = $conn->prepare($check_pagos_sql);
    $check_pagos_stmt->bind_param("s", $client_dni);
    $check_pagos_stmt->execute();
    $pagos_info = $check_pagos_stmt->get_result()->fetch_assoc();
    $total_pagos_dni = $pagos_info['total'];
    $info_pagos_dni = $pagos_info['info_pagos'];
    $check_pagos_stmt->close();
    
    log_debug("Total pagos para DNI $client_dni: $total_pagos_dni - Detalle: $info_pagos_dni");

    // Estrategia de eliminación de pagos más inteligente
    if (in_array('cliente_lote_id', $pagos_column_names)) {
        // Opción 1: Por cliente_lote_id (más específico)
        $delete_pagos_sql = "DELETE FROM pagos WHERE cliente_lote_id = ?";
        $delete_pagos_stmt = $conn->prepare($delete_pagos_sql);
        $delete_pagos_stmt->bind_param("i", $client_id);
        
        if ($delete_pagos_stmt->execute()) {
            $eliminaciones_total['pagos'] = $delete_pagos_stmt->affected_rows;
            log_debug("Pagos eliminados por cliente_lote_id: " . $eliminaciones_total['pagos']);
        }
        $delete_pagos_stmt->close();
        
    } elseif (!empty($client_dni) && !empty($client_lote)) {
        // Opción 2: Por DNI + lote específico
        $has_dni = in_array('cliente_dni', $pagos_column_names);
        $has_lote = in_array('lote', $pagos_column_names);
        $has_manzana = in_array('manzana', $pagos_column_names);
        
        if ($has_dni && $has_lote) {
            if ($has_manzana && !empty($client_manzana)) {
                $delete_pagos_sql = "DELETE FROM pagos WHERE cliente_dni = ? AND lote = ? AND manzana = ?";
                $delete_pagos_stmt = $conn->prepare($delete_pagos_sql);
                $delete_pagos_stmt->bind_param("sss", $client_dni, $client_lote, $client_manzana);
            } else {
                $delete_pagos_sql = "DELETE FROM pagos WHERE cliente_dni = ? AND lote = ?";
                $delete_pagos_stmt = $conn->prepare($delete_pagos_sql);
                $delete_pagos_stmt->bind_param("ss", $client_dni, $client_lote);
            }
            
            if ($delete_pagos_stmt && $delete_pagos_stmt->execute()) {
                $eliminaciones_total['pagos'] = $delete_pagos_stmt->affected_rows;
                log_debug("Pagos eliminados por DNI+Lote específico: " . $eliminaciones_total['pagos']);
            }
            if ($delete_pagos_stmt) $delete_pagos_stmt->close();
        }
    }

    // PASO 3.5: NUEVO - Manejar pagos sin información de lote específico
    if (!$tiene_otros_lotes && !empty($client_dni)) {
        // Si no tiene otros lotes, eliminar TODOS los pagos restantes del DNI
        $check_remaining_sql = "SELECT COUNT(*) as total FROM pagos WHERE cliente_dni = ?";
        $check_remaining_stmt = $conn->prepare($check_remaining_sql);
        $check_remaining_stmt->bind_param("s", $client_dni);
        $check_remaining_stmt->execute();
        $remaining_count = $check_remaining_stmt->get_result()->fetch_assoc()['total'];
        $check_remaining_stmt->close();
        
        if ($remaining_count > 0) {
            log_debug("ELIMINANDO pagos restantes sin lote específico - Cliente sin otros lotes");
            $delete_remaining_sql = "DELETE FROM pagos WHERE cliente_dni = ?";
            $delete_remaining_stmt = $conn->prepare($delete_remaining_sql);
            $delete_remaining_stmt->bind_param("s", $client_dni);
            
            if ($delete_remaining_stmt->execute()) {
                $eliminaciones_adicionales = $delete_remaining_stmt->affected_rows;
                $eliminaciones_total['pagos'] += $eliminaciones_adicionales;
                log_debug("Pagos adicionales eliminados (sin lote específico): $eliminaciones_adicionales");
            }
            $delete_remaining_stmt->close();
        }
        
    } elseif ($tiene_otros_lotes) {
        // Si tiene otros lotes, intentar eliminar solo pagos sin información de lote
        $has_lote = in_array('lote', $pagos_column_names);
        
        if ($has_lote) {
            // Eliminar solo pagos que no tienen lote especificado o tienen el lote actual
            $delete_specific_sql = "DELETE FROM pagos WHERE cliente_dni = ? AND (lote IS NULL OR lote = '' OR lote = ?)";
            $delete_specific_stmt = $conn->prepare($delete_specific_sql);
            $delete_specific_stmt->bind_param("ss", $client_dni, $client_lote);
            
            if ($delete_specific_stmt->execute()) {
                $eliminaciones_adicionales = $delete_specific_stmt->affected_rows;
                $eliminaciones_total['pagos'] += $eliminaciones_adicionales;
                log_debug("Pagos sin lote específico eliminados: $eliminaciones_adicionales");
            }
            $delete_specific_stmt->close();
        }
    }

    // PASO 4: Verificación final de pagos restantes
    $check_final_pagos_sql = "SELECT COUNT(*) as total FROM pagos WHERE cliente_dni = ?";
    $check_final_stmt = $conn->prepare($check_final_pagos_sql);
    $check_final_stmt->bind_param("s", $client_dni);
    $check_final_stmt->execute();
    $pagos_finales_restantes = $check_final_stmt->get_result()->fetch_assoc()['total'];
    $check_final_stmt->close();
    
    log_debug("Pagos finales restantes: $pagos_finales_restantes");

    // Si aún quedan pagos y el cliente tiene otros lotes, mostrar error más específico
    if ($pagos_finales_restantes > 0 && $tiene_otros_lotes) {
        // Obtener detalles de los pagos restantes
        $details_sql = "SELECT COUNT(*) as total, 
                               GROUP_CONCAT(DISTINCT 
                                   CASE 
                                       WHEN lote IS NOT NULL AND lote != '' THEN CONCAT('Lote: ', lote)
                                       ELSE 'Sin lote'
                                   END
                                   SEPARATOR ', '
                               ) as detalles
                        FROM pagos WHERE cliente_dni = ?";
        $details_stmt = $conn->prepare($details_sql);
        $details_stmt->bind_param("s", $client_dni);
        $details_stmt->execute();
        $details_result = $details_stmt->get_result()->fetch_assoc();
        $detalles_pagos = $details_result['detalles'];
        $details_stmt->close();
        
        throw new Exception("No se puede eliminar el cliente porque aún existen $pagos_finales_restantes pago(s) que no pudieron ser eliminados automáticamente.\\n\\n" .
                          "Pagos restantes: $detalles_pagos\\n\\n" .
                          "El cliente tiene otros lotes: $info_otros_lotes\\n\\n" .
                          "Posibles soluciones:\\n" .
                          "1. Eliminar manualmente los pagos desde la administración\\n" .
                          "2. Verificar si los pagos corresponden a otros lotes del cliente\\n" .
                          "3. Contactar al administrador del sistema");
    }

    // PASO 5: Eliminar el registro del cliente
    log_debug("Eliminando cliente...");
    $delete_cliente_sql = "DELETE FROM clientes WHERE $primary_id_column = ? LIMIT 1";
    $delete_cliente_stmt = $conn->prepare($delete_cliente_sql);
    
    if (!$delete_cliente_stmt) {
        throw new Exception("Error al preparar la consulta de eliminación del cliente: " . $conn->error);
    }
    
    $delete_cliente_stmt->bind_param("i", $client_id);
    
    if (!$delete_cliente_stmt->execute()) {
        throw new Exception("Error al ejecutar la eliminación del cliente: " . $delete_cliente_stmt->error);
    }
    
    $cliente_eliminado = $delete_cliente_stmt->affected_rows > 0;
    $delete_cliente_stmt->close();

    if ($cliente_eliminado) {
        // Confirmar la transacción
        $conn->commit();
        
        // Construir mensaje de éxito detallado
        $mensaje = "✅ Cliente eliminado correctamente";
        $mensaje .= "\\n📍 Lote: $client_lote" . (!empty($client_manzana) ? ", Manzana: $client_manzana" : "");
        $mensaje .= "\\n🆔 DNI: $client_dni";
        
        $detalles_eliminacion = [];
        
        if ($eliminaciones_total['cronograma_pagos'] > 0) {
            $detalles_eliminacion[] = "📅 " . $eliminaciones_total['cronograma_pagos'] . " cronograma(s) de pago";
        }
        
        if ($eliminaciones_total['ingresos'] > 0) {
            $detalles_eliminacion[] = "💰 " . $eliminaciones_total['ingresos'] . " ingreso(s)";
        }
        
        if ($eliminaciones_total['pagos'] > 0) {
            $detalles_eliminacion[] = "💳 " . $eliminaciones_total['pagos'] . " pago(s)";
        }
        
        if (!empty($detalles_eliminacion)) {
            $mensaje .= "\\n\\n🗑️ Registros eliminados:\\n" . implode("\\n", $detalles_eliminacion);
        }
        
        if ($tiene_otros_lotes) {
            $mensaje .= "\\n\\n⚠️ NOTA: El cliente tiene otros lotes que permanecen intactos:\\n$info_otros_lotes";
        }
        
        log_debug("✅ Eliminación completada exitosamente: Cliente ID $client_id eliminado");
        
        echo "<script>
            alert('$mensaje');
            window.location.href = 'pilcomayocliente.php';
        </script>";
        
    } else {
        throw new Exception("No se pudo eliminar el cliente. Sin cambios en la base de datos.");
    }

} catch (Exception $e) {
    // Revertir la transacción en caso de error
    $conn->rollback();
    
    $error_message = $e->getMessage();
    log_debug("❌ Error durante la eliminación: $error_message");
    
    echo "<script>
        alert('❌ Error: $error_message');
        window.location.href = 'pilcomayocliente.php';
    </script>";
} finally {
    // Restaurar autocommit y cerrar conexión
    $conn->autocommit(TRUE);
    $conn->close();
}
?>