<?php
/**
 * Sistema de Notificaciones WhatsApp para Recordatorios de Pago
 * Versión: 1.0
 * Fecha: 2025-08-08
 * 
 * INSTRUCCIONES DE USO:
 * 1. Subir este archivo al servidor
 * 2. Configurar cron job para ejecutar cada día: 0 8 * * * /usr/bin/php /ruta/al/archivo/notificaciones_whatsapp.php
 * 3. Verificar que las credenciales de WhatsApp Business API estén correctas
 * 4. Probar primero con modo DEBUG activado
 */

// Configuración de debug (cambiar a false en producción)
define('DEBUG_MODE', true);
define('TELEFONO_DEBUG', '51932319388'); // Tu número para pruebas

// Configuración específica para Hostinger
ini_set('max_execution_time', 300); // 5 minutos máximo
ini_set('memory_limit', '128M');
error_reporting(E_ERROR | E_WARNING | E_PARSE);

// Configuración de WhatsApp Business API
define('WHATSAPP_TOKEN', 'EAASHRtwhnhgBPNs6sX5ywaKHdBHtENMx5gP4KNrNeaUQZCNsKjjJmZBvCVBgAK0iDDQ8td992U690jsDH2cnL9dBIPWVamb9sPbj0v74n5MKqzQvIISZACsQ82PwYfsOvcyJlsGPvKZCMcyFSEjtpRbXFBE8xatcHlkQCG4TAsT86bP3YHg9Nzr0I17RIZBOTS9V5onPNszMygQC0bZAZCsBSjTuZCFSQDXC3ydz21L1hW3RZBIqZBLAZAwBb0ZA7XYaIwZDZD');
define('WHATSAPP_PHONE_ID', '669948042879562');
define('WHATSAPP_API_URL', 'https://graph.facebook.com/v22.0/' . WHATSAPP_PHONE_ID . '/messages');

// Configuración de bases de datos (tu configuración existente)
$proyectos = [
    'pedregal' => [
        'nombre' => 'Proyecto Pedregal',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal'
    ],
    'Apata 1' => [
        'nombre' => 'Proyecto Apata 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1'
    ],
    'Apata 2' => [
        'nombre' => 'Proyecto Apata 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2'
    ],
    'Guindales' => [
        'nombre' => 'Proyecto Guindales',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema'
    ],
    'Orcotuna' => [
        'nombre' => 'Proyecto Orcotuna',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna'
    ],
    'Pilcomayo' => [
        'nombre' => 'Proyecto Pilcomayo',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo'
    ],
    'Sicaya' => [
        'nombre' => 'Proyecto Sicaya',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya'
    ],
    'Prueba' => [
        'nombre' => 'Proyecto Prueba',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'bd' => 'u188616411_prueba'
    ],
    'La Codiciada' => [
        'nombre' => 'La Codiciada',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'bd' => 'u188616411_selva'
    ],
    'LaHacienda' => [
        'nombre' => 'La Hacienda',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ]
];

// FECHA LÍMITE PARA CUOTAS HISTÓRICAS - Las cuotas hasta esta fecha se consideran pagadas
define('FECHA_LIMITE_HISTORICO', '2025-07-01');

/**
 * Función para logging con fecha y hora - Optimizada para Hostinger
 */
function log_notificacion($mensaje, $nivel = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$nivel] $mensaje" . PHP_EOL;
    
    // Crear directorio de logs si no existe
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    // Archivo de log con fecha para evitar archivos muy grandes
    $log_file = $log_dir . '/notificaciones_' . date('Y-m-d') . '.log';
    
    // Escribir al archivo de log con manejo de errores
    if (!@file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX)) {
        // Si falla escribir en archivo, usar syslog
        syslog(LOG_INFO, "WhatsApp Notifications: $mensaje");
    }
    
    // Si está en modo debug, también mostrar en consola
    if (DEBUG_MODE) {
        echo $log_entry;
        flush();
        ob_flush();
    }
}

/**
 * Función para conectar a una base de datos específica
 */
function conectarBD($config) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        $conn->set_charset("utf8mb4");
        
        if ($conn->ping()) {
            log_notificacion("Conexión exitosa a BD: " . $config['bd']);
            return $conn;
        } else {
            log_notificacion("Fallo en ping a BD: " . $config['bd'], 'ERROR');
            return null;
        }
        
    } catch (Exception $e) {
        log_notificacion("Error de conexión BD " . $config['bd'] . ": " . $e->getMessage(), 'ERROR');
        return null;
    }
}

/**
 * Función para normalizar número de teléfono
 */
function normalizarTelefono($telefono) {
    // Remover espacios, guiones y paréntesis
    $telefono_limpio = preg_replace('/[\s\-\(\)]/', '', $telefono);
    
    // Si no tiene código de país, agregar 51 (Perú)
    if (!preg_match('/^51/', $telefono_limpio) && strlen($telefono_limpio) == 9) {
        $telefono_limpio = '51' . $telefono_limpio;
    }
    
    // Verificar que tenga formato válido (51 + 9 dígitos)
    if (preg_match('/^51[0-9]{9}$/', $telefono_limpio)) {
        return $telefono_limpio;
    }
    
    return null;
}

/**
 * Función para enviar mensaje por WhatsApp
 */
function enviarWhatsApp($telefono, $mensaje, $tipo = 'text') {
    $telefono_normalizado = normalizarTelefono($telefono);
    
    if (!$telefono_normalizado) {
        log_notificacion("Teléfono inválido: $telefono", 'ERROR');
        return false;
    }
    
    // En modo debug, enviar a número de prueba
    if (DEBUG_MODE) {
        $telefono_normalizado = TELEFONO_DEBUG;
        $mensaje = "[DEBUG - Original: $telefono] " . $mensaje;
    }
    
    $data = [
        'messaging_product' => 'whatsapp',
        'to' => $telefono_normalizado,
        'type' => $tipo
    ];
    
    if ($tipo === 'text') {
        $data['text'] = ['body' => $mensaje];
    }
    
    $headers = [
        'Authorization: Bearer ' . WHATSAPP_TOKEN,
        'Content-Type: application/json'
    ];
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => WHATSAPP_API_URL,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true
    ]);
    
    $respuesta = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        log_notificacion("Error cURL al enviar WhatsApp: $error", 'ERROR');
        return false;
    }
    
    $respuesta_json = json_decode($respuesta, true);
    
    if ($http_code === 200 && isset($respuesta_json['messages'])) {
        log_notificacion("WhatsApp enviado exitosamente a $telefono_normalizado");
        return true;
    } else {
        log_notificacion("Error al enviar WhatsApp. HTTP: $http_code, Respuesta: $respuesta", 'ERROR');
        return false;
    }
}

/**
 * Función para obtener clientes con pagos próximos a vencer
 */
function obtenerClientesProximosVencimiento($config, $proyecto_nombre, $dias_anticipacion = 7) {
    $conn = conectarBD($config);
    $clientes_proximos = [];
    
    if (!$conn) {
        log_notificacion("No se pudo conectar a $proyecto_nombre", 'ERROR');
        return $clientes_proximos;
    }
    
    try {
        // Consulta para obtener clientes con pagos próximos a vencer
        // Solo considerar fechas posteriores a FECHA_LIMITE_HISTORICO
        $sql = "
            SELECT DISTINCT
                c.id as cliente_id,
                c.nombre,
                c.dni,
                c.telefono,
                c.email,
                c.lote,
                cp.numero_cuota,
                cp.fecha_vencimiento,
                cp.monto,
                DATEDIFF(cp.fecha_vencimiento, CURDATE()) as dias_restantes
            FROM clientes c
            INNER JOIN cronograma_pagos cp ON c.id = cp.cliente_lote_id
            WHERE cp.estado = 'pendiente'
            AND cp.fecha_vencimiento >= '" . FECHA_LIMITE_HISTORICO . "'
            AND cp.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND c.telefono IS NOT NULL 
            AND c.telefono != ''
            AND c.estado != 'cancelado'
            ORDER BY cp.fecha_vencimiento ASC, c.nombre ASC
        ";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $dias_anticipacion);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($row = $resultado->fetch_assoc()) {
                $row['proyecto'] = $proyecto_nombre;
                $clientes_proximos[] = $row;
            }
            
            $stmt->close();
            log_notificacion("Encontrados " . count($clientes_proximos) . " clientes con pagos próximos en $proyecto_nombre");
        } else {
            log_notificacion("Error al preparar consulta para $proyecto_nombre", 'ERROR');
        }
        
    } catch (Exception $e) {
        log_notificacion("Error en consulta para $proyecto_nombre: " . $e->getMessage(), 'ERROR');
    }
    
    $conn->close();
    return $clientes_proximos;
}

/**
 * Función para generar mensaje personalizado
 */
function generarMensaje($cliente, $tipo_recordatorio = 'general') {
    $nombre = ucwords(strtolower($cliente['nombre']));
    $dias_restantes = $cliente['dias_restantes'];
    $fecha_vencimiento = date('d/m/Y', strtotime($cliente['fecha_vencimiento']));
    $monto = number_format($cliente['monto'], 2);
    $cuota = $cliente['numero_cuota'];
    $proyecto = $cliente['proyecto'];
    $lote = $cliente['lote'];
    
    // Determinar urgencia del mensaje
    if ($dias_restantes <= 1) {
        $urgencia = $dias_restantes == 0 ? "¡HOY!" : "¡MAÑANA!";
        $emoji = "🚨";
    } elseif ($dias_restantes <= 3) {
        $urgencia = "en $dias_restantes días";
        $emoji = "⚠️";
    } else {
        $urgencia = "en $dias_restantes días";
        $emoji = "🔔";
    }
    
    // Generar mensaje personalizado
    $mensaje = "$emoji *RECORDATORIO DE PAGO* $emoji\n\n";
    $mensaje .= "Hola *$nombre*,\n\n";
    $mensaje .= "Te recordamos que tienes un pago pendiente:\n\n";
    $mensaje .= "📋 *Detalles del Pago:*\n";
    $mensaje .= "• Proyecto: *$proyecto*\n";
    $mensaje .= "• Lote: *$lote*\n";
    $mensaje .= "• Cuota #: *$cuota*\n";
    $mensaje .= "• Monto: *S/. $monto*\n";
    $mensaje .= "• Vence: *$urgencia* ($fecha_vencimiento)\n\n";
    
    if ($dias_restantes <= 1) {
        $mensaje .= "⏰ *¡ATENCIÓN!* Este pago vence $urgencia\n\n";
    } elseif ($dias_restantes <= 3) {
        $mensaje .= "⏰ Tu pago vence pronto ($urgencia)\n\n";
    }
    
    $mensaje .= "💡 *Opciones de Pago:*\n";
    $mensaje .= "• Transferencia bancaria\n";
    $mensaje .= "• Pago en oficina\n";
    $mensaje .= "• Yape/Plin\n\n";
    
    $mensaje .= "📞 Para coordinar tu pago o resolver dudas:\n";
    $mensaje .= "• Llámanos: (064) 123-456\n";
    $mensaje .= "• Oficina: Lun-Vie 8am-6pm\n\n";
    
    $mensaje .= "¡Gracias por ser parte de nuestra familia inmobiliaria! 🏡";
    
    return $mensaje;
}

/**
 * Función para registrar notificación enviada - Optimizada para Hostinger
 */
function registrarNotificacionEnviada($cliente_id, $proyecto, $fecha_vencimiento, $tipo = 'recordatorio') {
    // Crear directorio de datos si no existe
    $data_dir = __DIR__ . '/data';
    if (!file_exists($data_dir)) {
        @mkdir($data_dir, 0755, true);
    }
    
    $archivo_registro = $data_dir . '/notificaciones_enviadas.json';
    $hoy = date('Y-m-d');
    
    // Leer registros existentes
    $registros = [];
    if (file_exists($archivo_registro)) {
        $contenido = @file_get_contents($archivo_registro);
        $registros = $contenido ? json_decode($contenido, true) : [];
        if (!is_array($registros)) $registros = [];
    }
    
    // Limpiar registros antiguos (más de 7 días para ahorrar espacio)
    $fecha_limite = date('Y-m-d', strtotime('-7 days'));
    foreach ($registros as $key => $registro) {
        if (isset($registro['fecha_envio']) && $registro['fecha_envio'] < $fecha_limite) {
            unset($registros[$key]);
        }
    }
    
    // Agregar nuevo registro
    $clave_unica = $cliente_id . '_' . $proyecto . '_' . $fecha_vencimiento . '_' . $tipo;
    $registros[$clave_unica] = [
        'cliente_id' => $cliente_id,
        'proyecto' => $proyecto,
        'fecha_vencimiento' => $fecha_vencimiento,
        'tipo' => $tipo,
        'fecha_envio' => $hoy,
        'timestamp' => time()
    ];
    
    // Guardar registros con manejo de errores
    $json_data = json_encode($registros, JSON_PRETTY_PRINT);
    if (!@file_put_contents($archivo_registro, $json_data)) {
        log_notificacion("Error al guardar registro de notificación", 'WARNING');
        return false;
    }
    
    return true;
}

/**
 * Función para verificar si ya se envió notificación hoy - Optimizada para Hostinger
 */
function yaSeEnvioHoy($cliente_id, $proyecto, $fecha_vencimiento, $tipo = 'recordatorio') {
    $data_dir = __DIR__ . '/data';
    $archivo_registro = $data_dir . '/notificaciones_enviadas.json';
    $hoy = date('Y-m-d');
    
    if (!file_exists($archivo_registro)) {
        return false;
    }
    
    $contenido = @file_get_contents($archivo_registro);
    if (!$contenido) return false;
    
    $registros = json_decode($contenido, true);
    if (!is_array($registros)) return false;
    
    $clave_unica = $cliente_id . '_' . $proyecto . '_' . $fecha_vencimiento . '_' . $tipo;
    
    return isset($registros[$clave_unica]) && 
           isset($registros[$clave_unica]['fecha_envio']) && 
           $registros[$clave_unica]['fecha_envio'] === $hoy;
}

/**
 * Función principal para procesar notificaciones
 */
function procesarNotificaciones($proyectos, $dias_anticipacion = 7) {
    log_notificacion("=== INICIO DE PROCESAMIENTO DE NOTIFICACIONES ===");
    log_notificacion("Modo DEBUG: " . (DEBUG_MODE ? 'ACTIVADO' : 'DESACTIVADO'));
    log_notificacion("Días de anticipación: $dias_anticipacion");
    
    $total_clientes_procesados = 0;
    $total_mensajes_enviados = 0;
    $total_errores = 0;
    
    foreach ($proyectos as $proyecto_key => $config) {
        log_notificacion("--- Procesando proyecto: " . $config['nombre'] . " ---");
        
        // Obtener clientes con pagos próximos
        $clientes_proximos = obtenerClientesProximosVencimiento($config, $config['nombre'], $dias_anticipacion);
        
        foreach ($clientes_proximos as $cliente) {
            $total_clientes_procesados++;
            
            // Verificar si ya se envió notificación hoy
            if (yaSeEnvioHoy($cliente['cliente_id'], $proyecto_key, $cliente['fecha_vencimiento'])) {
                log_notificacion("Ya se envió notificación hoy para cliente {$cliente['nombre']} (ID: {$cliente['cliente_id']})");
                continue;
            }
            
            // Generar mensaje personalizado
            $mensaje = generarMensaje($cliente);
            
            // Enviar WhatsApp
            $exito = enviarWhatsApp($cliente['telefono'], $mensaje);
            
            if ($exito) {
                $total_mensajes_enviados++;
                
                // Registrar notificación enviada
                registrarNotificacionEnviada(
                    $cliente['cliente_id'], 
                    $proyecto_key, 
                    $cliente['fecha_vencimiento']
                );
                
                log_notificacion("Mensaje enviado exitosamente a {$cliente['nombre']} ({$cliente['telefono']}) - Proyecto: {$cliente['proyecto']}");
                
                // Pausa entre envíos para no saturar la API
                sleep(2);
                
            } else {
                $total_errores++;
                log_notificacion("Error al enviar mensaje a {$cliente['nombre']} ({$cliente['telefono']})", 'ERROR');
            }
        }
    }
    
    // Resumen final
    log_notificacion("=== RESUMEN DE PROCESAMIENTO ===");
    log_notificacion("Clientes procesados: $total_clientes_procesados");
    log_notificacion("Mensajes enviados: $total_mensajes_enviados");
    log_notificacion("Errores: $total_errores");
    log_notificacion("=== FIN DE PROCESAMIENTO ===");
    
    return [
        'clientes_procesados' => $total_clientes_procesados,
        'mensajes_enviados' => $total_mensajes_enviados,
        'errores' => $total_errores
    ];
}

/**
 * Función para generar reporte de actividad
 */
function generarReporteActividad() {
    $archivo_log = 'notificaciones_whatsapp.log';
    $archivo_reporte = 'reporte_notificaciones_' . date('Y-m-d') . '.txt';
    
    if (!file_exists($archivo_log)) {
        return false;
    }
    
    $lineas_log = file($archivo_log, FILE_IGNORE_NEW_LINES);
    $hoy = date('Y-m-d');
    $lineas_hoy = array_filter($lineas_log, function($linea) use ($hoy) {
        return strpos($linea, $hoy) !== false;
    });
    
    $reporte = "=== REPORTE DE NOTIFICACIONES WhatsApp ===\n";
    $reporte .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
    $reporte .= "Total de eventos del día: " . count($lineas_hoy) . "\n\n";
    $reporte .= "=== DETALLE DE ACTIVIDAD ===\n";
    $reporte .= implode("\n", $lineas_hoy);
    
    file_put_contents($archivo_reporte, $reporte);
    
    return $archivo_reporte;
}

/**
 * Función para limpiar logs antiguos
 */
function limpiarLogsAntiguos($dias_antiguedad = 30) {
    $archivos_log = glob('notificaciones_*.log');
    $archivos_reporte = glob('reporte_notificaciones_*.txt');
    $fecha_limite = time() - ($dias_antiguedad * 24 * 60 * 60);
    
    $archivos_eliminados = 0;
    
    foreach (array_merge($archivos_log, $archivos_reporte) as $archivo) {
        if (file_exists($archivo) && filemtime($archivo) < $fecha_limite) {
            unlink($archivo);
            $archivos_eliminados++;
        }
    }
    
    if ($archivos_eliminados > 0) {
        log_notificacion("Eliminados $archivos_eliminados archivo(s) de log antiguos");
    }
    
    return $archivos_eliminados;
}

// ====================================================================
// EJECUCIÓN PRINCIPAL
// ====================================================================

try {
    // Verificar si se ejecuta desde línea de comandos o web
    $es_cli = php_sapi_name() === 'cli';
    
    if (!$es_cli) {
        // Si se ejecuta desde web, mostrar header HTML
        echo "<!DOCTYPE html><html><head><title>Sistema de Notificaciones WhatsApp</title></head><body>";
        echo "<h1>Sistema de Notificaciones WhatsApp - Recordatorios de Pago</h1>";
        echo "<pre>";
    }
    
    // Limpiar logs antiguos
    limpiarLogsAntiguos();
    
    // Procesar notificaciones
    $resultado = procesarNotificaciones($proyectos);
    
    // Generar reporte de actividad
    $archivo_reporte = generarReporteActividad();
    
    // Mostrar resumen
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "RESUMEN FINAL DE EJECUCIÓN\n";
    echo str_repeat("=", 60) . "\n";
    echo "Fecha y hora: " . date('d/m/Y H:i:s') . "\n";
    echo "Clientes procesados: " . $resultado['clientes_procesados'] . "\n";
    echo "Mensajes enviados: " . $resultado['mensajes_enviados'] . "\n";
    echo "Errores encontrados: " . $resultado['errores'] . "\n";
    echo "Modo DEBUG: " . (DEBUG_MODE ? 'ACTIVADO' : 'DESACTIVADO') . "\n";
    
    if ($archivo_reporte) {
        echo "Reporte generado: $archivo_reporte\n";
    }
    
    echo str_repeat("=", 60) . "\n";
    
    if (!$es_cli) {
        echo "</pre>";
        echo "<p><strong>Proceso completado.</strong> Revisa los logs para más detalles.</p>";
        echo "</body></html>";
    }
    
} catch (Exception $e) {
    $error_msg = "ERROR CRÍTICO: " . $e->getMessage();
    log_notificacion($error_msg, 'CRITICAL');
    
    if (!$es_cli) {
        echo "<div style='color: red; font-weight: bold;'>$error_msg</div>";
    } else {
        echo $error_msg . "\n";
    }
    
    exit(1);
}

// Función adicional para testing manual - SOLO para Hostinger
if (isset($_GET['test']) && DEBUG_MODE) {
    echo "<h2>Modo de Prueba - Hostinger</h2>";
    
    // Verificar permisos de escritura
    $test_dir = __DIR__ . '/logs';
    $test_file = $test_dir . '/test_write.txt';
    
    if (!file_exists($test_dir)) {
        @mkdir($test_dir, 0755, true);
    }
    
    $write_ok = @file_put_contents($test_file, 'Test de escritura') !== false;
    if ($write_ok) @unlink($test_file);
    
    echo "<p><strong>Test de permisos:</strong> " . ($write_ok ? "✅ OK" : "❌ Sin permisos de escritura") . "</p>";
    
    // Test de conexión a base de datos
    $db_test_ok = false;
    foreach ($proyectos as $key => $config) {
        $conn = conectarBD($config);
        if ($conn) {
            $db_test_ok = true;
            $conn->close();
            echo "<p><strong>BD {$config['nombre']}:</strong> ✅ Conectado</p>";
            break;
        }
    }
    
    if (!$db_test_ok) {
        echo "<p><strong>Base de datos:</strong> ❌ Error de conexión</p>";
    }
    
    // Enviar mensaje de prueba solo si todo está OK
    if ($write_ok && $db_test_ok) {
        $mensaje_prueba = "🔔 *PRUEBA DEL SISTEMA - HOSTINGER* 🔔\n\n";
        $mensaje_prueba .= "✅ Permisos de escritura: OK\n";
        $mensaje_prueba .= "✅ Conexión BD: OK\n";
        $mensaje_prueba .= "✅ Sistema funcionando correctamente\n\n";
        $mensaje_prueba .= "📅 Fecha: " . date('d/m/Y H:i:s') . "\n";
        $mensaje_prueba .= "🌐 Servidor: Hostinger";
        
        $exito_prueba = enviarWhatsApp(TELEFONO_DEBUG, $mensaje_prueba);
        
        echo "<p><strong>Envío WhatsApp:</strong> " . ($exito_prueba ? "✅ EXITOSO" : "❌ FALLÓ") . "</p>";
    } else {
        echo "<p><strong>❌ No se puede enviar mensaje de prueba. Corrige los errores primero.</strong></p>";
    }
}

/**
 * INSTRUCCIONES ESPECÍFICAS PARA HOSTINGER:
 * 
 * 1. SUBIR EL ARCHIVO:
 *    - Sube este archivo a tu public_html
 *    - Nombre sugerido: notificaciones_whatsapp.php
 * 
 * 2. CONFIGURAR CRON JOB EN HOSTINGER:
 *    - Ve a hPanel > Cron Jobs
 *    - Comando: /usr/bin/php /home/u188616411/public_html/notificaciones_whatsapp.php
 *    - Horario: 0 8 * * * (diario a las 8:00 AM)
 * 
 * 3. TESTING INICIAL:
 *    - Visita: https://tudominio.com/notificaciones_whatsapp.php?test=1
 *    - Verifica que todo funcione antes de activar el cron
 * 
 * 4. PERMISOS DE CARPETAS:
 *    El script creará automáticamente:
 *    - /logs/ (para archivos de log)
 *    - /data/ (para registros de notificaciones)
 * 
 * 5. MONITOREO:
 *    - Revisa los logs en /logs/notificaciones_YYYY-MM-DD.log
 *    - Los archivos se crean automáticamente por día
 * 
 * 6. CONFIGURACIÓN DE TOKEN WHATSAPP:
 *    - Verifica que tu token esté activo
 *    - Si expira, actualiza WHATSAPP_TOKEN en la línea 15
 * 
 * 7. LÍMITES DE HOSTINGER:
 *    - Máximo 300 segundos de ejecución (configurado automáticamente)
 *    - 128MB de memoria RAM (suficiente para el proceso)
 *    - Máximo 2 segundos entre envíos (para no saturar la API)
 */

?>