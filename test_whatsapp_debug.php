<?php
/**
 * Sistema de Notificaciones WhatsApp para Recordatorios de Pago
 * Versión: 1.1 - CORREGIDA
 * Fecha: 2025-08-08
 * 
 * CORRECCIONES APLICADAS:
 * ✅ Cambiado 'nombre' por 'nombres' en consultas SQL
 * ✅ Mejorado debug de WhatsApp API
 * ✅ Agregado test completo de conectividad
 * ✅ Verificación de estructura de tablas automática
 */

// Configuración de debug (cambiar a false en producción)
define('DEBUG_MODE', true);
define('TELEFONO_DEBUG', '51932319388'); // Tu número para pruebas

// Configuración específica para Hostinger
ini_set('max_execution_time', 300);
ini_set('memory_limit', '128M');
error_reporting(E_ERROR | E_WARNING | E_PARSE);

// Configuración de WhatsApp Business API
define('WHATSAPP_TOKEN', 'EAASHRtwhnhgBPNZBFAJg4sxMaOP8ZAMvM5fZCR9r9gdbYUPANjrePFSk4Ig2SRuszLLpu1rZCy0Jhy1xPZBBVQ67t33ZATdq71TejSXEnuVZAOGte3iKe72Pn2mrWy4Wh9oJodZCLXZAIhgEyW0BSQlLiebtinl0BexkE4NZASLhaVqG9fVDAZArAztZCXQouBnX6KjbRkbrCZBG1NsclGlOq0WiP9C05SgH2txQcpCLTQ5wFzIraEYm4rAj1rsIu5gUs6rsZD');
define('WHATSAPP_PHONE_ID', '669948042879562');
define('WHATSAPP_API_URL', 'https://graph.facebook.com/v22.0/' . WHATSAPP_PHONE_ID . '/messages');

// Configuración de bases de datos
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

// FECHA LÍMITE PARA CUOTAS HISTÓRICAS
define('FECHA_LIMITE_HISTORICO', '2025-07-01');

/**
 * Función para logging mejorada
 */
function log_notificacion($mensaje, $nivel = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] [$nivel] $mensaje" . PHP_EOL;
    
    // Crear directorio de logs si no existe
    $log_dir = __DIR__ . '/logs';
    if (!file_exists($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    // Archivo de log con fecha
    $log_file = $log_dir . '/notificaciones_' . date('Y-m-d') . '.log';
    
    // Escribir al archivo de log
    @file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
    
    // Si está en modo debug, mostrar en pantalla
    if (DEBUG_MODE) {
        echo $log_entry;
        if (!php_sapi_name() === 'cli') {
            echo "<br>";
        }
        flush();
        ob_flush();
    }
}

/**
 * Función para detectar nombres de columnas automáticamente
 */
function detectarEstructuraTabla($conn, $tabla) {
    $estructura = [
        'existe' => false,
        'columnas' => [],
        'campo_nombre' => null,
        'campo_telefono' => null,
        'campo_dni' => null,
        'campo_email' => null,
        'campo_lote' => null
    ];
    
    try {
        $result = $conn->query("DESCRIBE $tabla");
        if ($result) {
            $estructura['existe'] = true;
            
            while ($row = $result->fetch_assoc()) {
                $campo = strtolower($row['Field']);
                $estructura['columnas'][] = $row['Field'];
                
                // Detectar campo nombre
                if (in_array($campo, ['nombres', 'nombre', 'cliente', 'cliente_nombre', 'name'])) {
                    $estructura['campo_nombre'] = $row['Field'];
                }
                
                // Detectar campo teléfono
                if (in_array($campo, ['telefono', 'celular', 'phone', 'movil', 'tel'])) {
                    $estructura['campo_telefono'] = $row['Field'];
                }
                
                // Detectar otros campos
                if (in_array($campo, ['dni', 'documento', 'cedula', 'doc'])) {
                    $estructura['campo_dni'] = $row['Field'];
                }
                if (in_array($campo, ['email', 'correo', 'mail'])) {
                    $estructura['campo_email'] = $row['Field'];
                }
                if (in_array($campo, ['lote', 'lote_numero', 'num_lote'])) {
                    $estructura['campo_lote'] = $row['Field'];
                }
            }
        }
    } catch (Exception $e) {
        log_notificacion("Error al detectar estructura de tabla $tabla: " . $e->getMessage(), 'ERROR');
    }
    
    return $estructura;
}

/**
 * Función para conectar a base de datos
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
 * Función mejorada para enviar WhatsApp con debug completo
 */
function enviarWhatsApp($telefono, $mensaje, $tipo = 'text') {
    log_notificacion("🔍 DEBUG WhatsApp - Iniciando envío");
    log_notificacion("🔍 Teléfono original: $telefono");
    
    $telefono_normalizado = normalizarTelefono($telefono);
    log_notificacion("🔍 Teléfono normalizado: " . ($telefono_normalizado ?: 'INVÁLIDO'));
    
    if (!$telefono_normalizado) {
        log_notificacion("❌ Teléfono inválido: $telefono", 'ERROR');
        return false;
    }
    
    // En modo debug, enviar a número de prueba
    if (DEBUG_MODE) {
        $telefono_original = $telefono_normalizado;
        $telefono_normalizado = TELEFONO_DEBUG;
        $mensaje = "[🧪 DEBUG - Original: $telefono_original]\n\n" . $mensaje;
        log_notificacion("🔍 Modo DEBUG: Redirigiendo a " . TELEFONO_DEBUG);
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
    
    log_notificacion("🔍 Datos a enviar: " . json_encode($data));
    log_notificacion("🔍 URL API: " . WHATSAPP_API_URL);
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => WHATSAPP_API_URL,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_VERBOSE => DEBUG_MODE,
        CURLOPT_USERAGENT => 'PHP WhatsApp Bot/1.0'
    ]);
    
    log_notificacion("🔍 Ejecutando cURL...");
    $respuesta = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    
    log_notificacion("🔍 HTTP Code: $http_code");
    log_notificacion("🔍 cURL Error: " . ($error ?: 'Ninguno'));
    log_notificacion("🔍 Respuesta completa: $respuesta");
    
    if (DEBUG_MODE) {
        log_notificacion("🔍 Info cURL completa: " . json_encode($info));
    }
    
    if ($error) {
        log_notificacion("❌ Error cURL al enviar WhatsApp: $error", 'ERROR');
        return false;
    }
    
    $respuesta_json = json_decode($respuesta, true);
    log_notificacion("🔍 Respuesta JSON: " . json_encode($respuesta_json));
    
    if ($http_code === 200 && isset($respuesta_json['messages'])) {
        log_notificacion("✅ WhatsApp enviado exitosamente a $telefono_normalizado");
        return true;
    } else {
        log_notificacion("❌ Error al enviar WhatsApp. HTTP: $http_code", 'ERROR');
        
        // Analizar errores específicos de WhatsApp
        if (isset($respuesta_json['error'])) {
            $error_info = $respuesta_json['error'];
            log_notificacion("❌ Error WhatsApp: " . json_encode($error_info), 'ERROR');
            
            if (isset($error_info['code'])) {
                switch ($error_info['code']) {
                    case 190:
                        log_notificacion("❌ Token de acceso inválido o expirado", 'ERROR');
                        break;
                    case 100:
                        log_notificacion("❌ Parámetro inválido en la solicitud", 'ERROR');
                        break;
                    case 131056:
                        log_notificacion("❌ El número de teléfono no está registrado en WhatsApp", 'ERROR');
                        break;
                    default:
                        log_notificacion("❌ Error desconocido: " . $error_info['code'], 'ERROR');
                }
            }
        }
        
        return false;
    }
}

/**
 * Función corregida para obtener clientes con pagos próximos
 */
function obtenerClientesProximosVencimiento($config, $proyecto_nombre, $dias_anticipacion = 7) {
    $conn = conectarBD($config);
    $clientes_proximos = [];
    
    if (!$conn) {
        log_notificacion("No se pudo conectar a $proyecto_nombre", 'ERROR');
        return $clientes_proximos;
    }
    
    try {
        // Detectar estructura de las tablas
        log_notificacion("🔍 Detectando estructura de tablas para $proyecto_nombre");
        
        $estructura_clientes = detectarEstructuraTabla($conn, 'clientes');
        $estructura_cronograma = detectarEstructuraTabla($conn, 'cronograma_pagos');
        
        if (!$estructura_clientes['existe']) {
            log_notificacion("❌ Tabla 'clientes' no existe en $proyecto_nombre", 'ERROR');
            $conn->close();
            return $clientes_proximos;
        }
        
        if (!$estructura_cronograma['existe']) {
            log_notificacion("❌ Tabla 'cronograma_pagos' no existe en $proyecto_nombre", 'ERROR');
            $conn->close();
            return $clientes_proximos;
        }
        
        log_notificacion("✅ Estructura detectada para $proyecto_nombre:");
        log_notificacion("   - Campo nombre: " . ($estructura_clientes['campo_nombre'] ?: 'NO ENCONTRADO'));
        log_notificacion("   - Campo teléfono: " . ($estructura_clientes['campo_telefono'] ?: 'NO ENCONTRADO'));
        log_notificacion("   - Columnas disponibles: " . implode(', ', $estructura_clientes['columnas']));
        
        if (!$estructura_clientes['campo_nombre'] || !$estructura_clientes['campo_telefono']) {
            log_notificacion("❌ Campos esenciales no encontrados en $proyecto_nombre", 'ERROR');
            $conn->close();
            return $clientes_proximos;
        }
        
        // Construir consulta SQL con nombres de campos detectados
        $campo_nombre = $estructura_clientes['campo_nombre'];
        $campo_telefono = $estructura_clientes['campo_telefono'];
        $campo_dni = $estructura_clientes['campo_dni'] ?: 'NULL';
        $campo_email = $estructura_clientes['campo_email'] ?: 'NULL';
        $campo_lote = $estructura_clientes['campo_lote'] ?: 'NULL';
        
        $sql = "
            SELECT DISTINCT
                c.id as cliente_id,
                c.$campo_nombre as nombre,
                $campo_dni as dni,
                c.$campo_telefono as telefono,
                $campo_email as email,
                $campo_lote as lote,
                cp.numero_cuota,
                cp.fecha_vencimiento,
                cp.monto,
                DATEDIFF(cp.fecha_vencimiento, CURDATE()) as dias_restantes
            FROM clientes c
            INNER JOIN cronograma_pagos cp ON c.id = cp.cliente_lote_id
            WHERE cp.estado = 'pendiente'
            AND cp.fecha_vencimiento >= '" . FECHA_LIMITE_HISTORICO . "'
            AND cp.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
            AND c.$campo_telefono IS NOT NULL 
            AND c.$campo_telefono != ''
            AND (c.estado IS NULL OR c.estado != 'cancelado')
            ORDER BY cp.fecha_vencimiento ASC, c.$campo_nombre ASC
            LIMIT 50
        ";
        
        log_notificacion("🔍 SQL construido: $sql");
        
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
            log_notificacion("✅ Encontrados " . count($clientes_proximos) . " clientes con pagos próximos en $proyecto_nombre");
            
            // Mostrar algunos ejemplos en debug
            if (DEBUG_MODE && count($clientes_proximos) > 0) {
                log_notificacion("🔍 Ejemplo de cliente encontrado:");
                $ejemplo = $clientes_proximos[0];
                log_notificacion("   - Nombre: " . $ejemplo['nombre']);
                log_notificacion("   - Teléfono: " . $ejemplo['telefono']);
                log_notificacion("   - Días restantes: " . $ejemplo['dias_restantes']);
                log_notificacion("   - Monto: " . $ejemplo['monto']);
            }
            
        } else {
            log_notificacion("❌ Error al preparar consulta para $proyecto_nombre: " . $conn->error, 'ERROR');
        }
        
    } catch (Exception $e) {
        log_notificacion("❌ Error en consulta para $proyecto_nombre: " . $e->getMessage(), 'ERROR');
    }
    
    $conn->close();
    return $clientes_proximos;
}

/**
 * Función para generar mensaje personalizado
 */
function generarMensaje($cliente, $tipo_recordatorio = 'general') {
    $nombre = ucwords(strtolower($cliente['nombre'] ?: 'Cliente'));
    $dias_restantes = $cliente['dias_restantes'];
    $fecha_vencimiento = date('d/m/Y', strtotime($cliente['fecha_vencimiento']));
    $monto = number_format($cliente['monto'], 2);
    $cuota = $cliente['numero_cuota'];
    $proyecto = $cliente['proyecto'];
    $lote = $cliente['lote'] ?: 'N/A';
    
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
 * Función para registrar notificación enviada
 */
function registrarNotificacionEnviada($cliente_id, $proyecto, $fecha_vencimiento, $tipo = 'recordatorio') {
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
    
    // Guardar registros
    $json_data = json_encode($registros, JSON_PRETTY_PRINT);
    return @file_put_contents($archivo_registro, $json_data) !== false;
}

/**
 * Función para verificar si ya se envió notificación hoy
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
 * Función principal mejorada para procesar notificaciones
 */
function procesarNotificaciones($proyectos, $dias_anticipacion = 7) {
    log_notificacion("=== INICIO DE PROCESAMIENTO DE NOTIFICACIONES ===");
    log_notificacion("🔧 Modo DEBUG: " . (DEBUG_MODE ? 'ACTIVADO' : 'DESACTIVADO'));
    log_notificacion("📅 Días de anticipación: $dias_anticipacion");
    log_notificacion("📱 Teléfono DEBUG: " . TELEFONO_DEBUG);
    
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
                log_notificacion("⏭️ Ya se envió notificación hoy para cliente {$cliente['nombre']} (ID: {$cliente['cliente_id']})");
                continue;
            }
            
            // Generar mensaje personalizado
            $mensaje = generarMensaje($cliente);
            log_notificacion("📝 Mensaje generado para {$cliente['nombre']}");
            
            // Enviar WhatsApp
            log_notificacion("📱 Enviando WhatsApp a {$cliente['nombre']} ({$cliente['telefono']})...");
            $exito = enviarWhatsApp($cliente['telefono'], $mensaje);
            
            if ($exito) {
                $total_mensajes_enviados++;
                
                // Registrar notificación enviada
                registrarNotificacionEnviada(
                    $cliente['cliente_id'], 
                    $proyecto_key, 
                    $cliente['fecha_vencimiento']
                );
                
                log_notificacion("✅ Mensaje enviado exitosamente a {$cliente['nombre']} ({$cliente['telefono']}) - Proyecto: {$cliente['proyecto']}");
                
            } else {
                $total_errores++;
                log_notificacion("❌ Error al enviar mensaje a {$cliente['nombre']} ({$cliente['telefono']})", 'ERROR');
            }
            
            // Pausa entre envíos para no saturar la API
            if (DEBUG_MODE) {
                log_notificacion("⏸️ Pausa de 3 segundos...");
                sleep(3);
            } else {
                sleep(1);
            }
        }
    }
    
    // Resumen final
    log_notificacion("=== RESUMEN DE PROCESAMIENTO ===");
    log_notificacion("👥 Clientes procesados: $total_clientes_procesados");
    log_notificacion("✅ Mensajes enviados: $total_mensajes_enviados");
    log_notificacion("❌ Errores: $total_errores");
    log_notificacion("=== FIN DE PROCESAMIENTO ===");
    
    return [
        'clientes_procesados' => $total_clientes_procesados,
        'mensajes_enviados' => $total_mensajes_enviados,
        'errores' => $total_errores
    ];
}

/**
 * Función para test completo del sistema
 */
function testCompletoSistema($proyectos) {
    log_notificacion("🧪 === INICIANDO TEST COMPLETO DEL SISTEMA ===");
    
    // Test 1: Verificar permisos de escritura
    log_notificacion("📝 Test 1: Verificando permisos de escritura...");
    $test_dir = __DIR__ . '/logs';
    if (!file_exists($test_dir)) {
        @mkdir($test_dir, 0755, true);
    }
    
    $test_file = $test_dir . '/test_write.txt';
    $write_ok = @file_put_contents($test_file, 'Test de escritura - ' . date('Y-m-d H:i:s')) !== false;
    if ($write_ok) @unlink($test_file);
    
    log_notificacion($write_ok ? "✅ Permisos de escritura: OK" : "❌ Sin permisos de escritura");
    
    // Test 2: Verificar conexiones a BD y estructura
    log_notificacion("🗄️ Test 2: Verificando conexiones a BD...");
    $bd_conectadas = 0;
    $bd_con_estructura = 0;
    
    foreach ($proyectos as $key => $config) {
        $conn = conectarBD($config);
        if ($conn) {
            $bd_conectadas++;
            
            // Verificar estructura
            $estructura = detectarEstructuraTabla($conn, 'clientes');
            if ($estructura['existe'] && $estructura['campo_nombre'] && $estructura['campo_telefono']) {
                $bd_con_estructura++;
                log_notificacion("✅ BD {$config['nombre']}: Conectada y estructura OK");
            } else {
                log_notificacion("⚠️ BD {$config['nombre']}: Conectada pero estructura incompleta");
            }
            
            $conn->close();
        } else {
            log_notificacion("❌ BD {$config['nombre']}: Error de conexión");
        }
    }
    
    log_notificacion("📊 Resumen BD: $bd_conectadas/" . count($proyectos) . " conectadas, $bd_con_estructura con estructura OK");
    
    // Test 3: Verificar API de WhatsApp
    log_notificacion("📱 Test 3: Verificando API de WhatsApp...");
    
    $mensaje_test = "🧪 *TEST DEL SISTEMA* 🧪\n\n";
    $mensaje_test .= "✅ Permisos: " . ($write_ok ? "OK" : "ERROR") . "\n";
    $mensaje_test .= "✅ Base de datos: $bd_con_estructura/" . count($proyectos) . " OK\n";
    $mensaje_test .= "📅 " . date('d/m/Y H:i:s') . "\n\n";
    $mensaje_test .= "🔧 Estado del sistema: " . ($write_ok && $bd_con_estructura > 0 ? "OPERATIVO" : "REQUIERE ATENCIÓN");
    
    $whatsapp_ok = enviarWhatsApp(TELEFONO_DEBUG, $mensaje_test);
    
    log_notificacion($whatsapp_ok ? "✅ WhatsApp API: FUNCIONANDO" : "❌ WhatsApp API: ERROR");
    
    // Resumen final del test
    log_notificacion("🧪 === RESUMEN TEST COMPLETO ===");
    log_notificacion("📝 Escritura: " . ($write_ok ? "✅" : "❌"));
    log_notificacion("🗄️ Bases de datos: $bd_con_estructura/" . count($proyectos) . " ✅");
    log_notificacion("📱 WhatsApp: " . ($whatsapp_ok ? "✅" : "❌"));
    
    $sistema_ok = $write_ok && $bd_con_estructura > 0 && $whatsapp_ok;
    log_notificacion("🎯 SISTEMA: " . ($sistema_ok ? "✅ OPERATIVO" : "❌ REQUIERE ATENCIÓN"));
    
    return [
        'permisos_ok' => $write_ok,
        'bd_conectadas' => $bd_conectadas,
        'bd_con_estructura' => $bd_con_estructura,
        'whatsapp_ok' => $whatsapp_ok,
        'sistema_ok' => $sistema_ok
    ];
}

/**
 * Función para generar reporte de actividad
 */
function generarReporteActividad() {
    $log_dir = __DIR__ . '/logs';
    $archivo_log = $log_dir . '/notificaciones_' . date('Y-m-d') . '.log';
    $archivo_reporte = $log_dir . '/reporte_' . date('Y-m-d_H-i-s') . '.txt';
    
    if (!file_exists($archivo_log)) {
        return false;
    }
    
    $contenido_log = file_get_contents($archivo_log);
    
    $reporte = "=== REPORTE DE NOTIFICACIONES WhatsApp ===\n";
    $reporte .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
    $reporte .= "Servidor: " . ($_SERVER['SERVER_NAME'] ?? 'CLI') . "\n";
    $reporte .= str_repeat("=", 50) . "\n\n";
    
    // Estadísticas rápidas
    $total_lineas = substr_count($contenido_log, "\n");
    $mensajes_enviados = substr_count($contenido_log, "WhatsApp enviado exitosamente");
    $errores = substr_count($contenido_log, "[ERROR]");
    
    $reporte .= "ESTADÍSTICAS:\n";
    $reporte .= "- Total de eventos: $total_lineas\n";
    $reporte .= "- Mensajes enviados: $mensajes_enviados\n";
    $reporte .= "- Errores detectados: $errores\n\n";
    
    $reporte .= "DETALLE COMPLETO:\n";
    $reporte .= str_repeat("-", 50) . "\n";
    $reporte .= $contenido_log;
    
    file_put_contents($archivo_reporte, $reporte);
    
    return $archivo_reporte;
}

/**
 * Función para limpiar archivos antiguos
 */
function limpiarArchivosAntiguos($dias_antiguedad = 7) {
    $directorios = [__DIR__ . '/logs', __DIR__ . '/data'];
    $archivos_eliminados = 0;
    $fecha_limite = time() - ($dias_antiguedad * 24 * 60 * 60);
    
    foreach ($directorios as $dir) {
        if (!is_dir($dir)) continue;
        
        $archivos = glob($dir . '/*');
        foreach ($archivos as $archivo) {
            if (is_file($archivo) && filemtime($archivo) < $fecha_limite) {
                if (unlink($archivo)) {
                    $archivos_eliminados++;
                }
            }
        }
    }
    
    if ($archivos_eliminados > 0) {
        log_notificacion("🗑️ Eliminados $archivos_eliminados archivo(s) antiguos");
    }
    
    return $archivos_eliminados;
}

// ====================================================================
// EJECUCIÓN PRINCIPAL
// ====================================================================

try {
    // Verificar si se ejecuta desde línea de comandos o web
    $es_cli = php_sapi_name() === 'cli';
    $es_test = isset($_GET['test']) || isset($argv[1]) && $argv[1] === 'test';
    
    if (!$es_cli) {
        // Header HTML para ejecución web
        echo "<!DOCTYPE html><html><head>";
        echo "<title>Sistema de Notificaciones WhatsApp - CORREGIDO</title>";
        echo "<meta charset='UTF-8'>";
        echo "<style>";
        echo "body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 20px; }";
        echo ".container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; }";
        echo "pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }";
        echo ".success { color: #28a745; } .error { color: #dc3545; } .warning { color: #ffc107; }";
        echo "</style>";
        echo "</head><body><div class='container'>";
        echo "<h1>🚀 Sistema de Notificaciones WhatsApp - CORREGIDO</h1>";
        echo "<pre>";
    }
    
    log_notificacion("🚀 Sistema de Notificaciones WhatsApp v1.1 - INICIADO");
    log_notificacion("🕐 Fecha y hora: " . date('d/m/Y H:i:s'));
    log_notificacion("💻 Entorno: " . ($es_cli ? 'CLI' : 'Web'));
    log_notificacion("🧪 Modo: " . ($es_test ? 'TEST' : 'PRODUCCIÓN'));
    
    // Limpiar archivos antiguos
    limpiarArchivosAntiguos();
    
    if ($es_test) {
        // Ejecutar test completo
        log_notificacion("🧪 Ejecutando test completo del sistema...");
        $resultado_test = testCompletoSistema($proyectos);
        
        if ($resultado_test['sistema_ok']) {
            log_notificacion("✅ Test completado exitosamente. Sistema operativo.");
        } else {
            log_notificacion("⚠️ Test completado con advertencias. Revisar configuración.");
        }
        
    } else {
        // Ejecutar procesamiento normal
        $resultado = procesarNotificaciones($proyectos, 7);
        
        // Generar reporte de actividad
        $archivo_reporte = generarReporteActividad();
        if ($archivo_reporte) {
            log_notificacion("📋 Reporte generado: " . basename($archivo_reporte));
        }
    }
    
    // Mostrar resumen final
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎯 RESUMEN FINAL DE EJECUCIÓN\n";
    echo str_repeat("=", 60) . "\n";
    echo "📅 Fecha y hora: " . date('d/m/Y H:i:s') . "\n";
    
    if (isset($resultado)) {
        echo "👥 Clientes procesados: " . $resultado['clientes_procesados'] . "\n";
        echo "✅ Mensajes enviados: " . $resultado['mensajes_enviados'] . "\n";
        echo "❌ Errores encontrados: " . $resultado['errores'] . "\n";
    }
    
    if (isset($resultado_test)) {
        echo "🧪 Test ejecutado: SÍ\n";
        echo "📝 Permisos: " . ($resultado_test['permisos_ok'] ? "✅" : "❌") . "\n";
        echo "🗄️ BD operativas: " . $resultado_test['bd_con_estructura'] . "/" . count($proyectos) . "\n";
        echo "📱 WhatsApp: " . ($resultado_test['whatsapp_ok'] ? "✅" : "❌") . "\n";
    }
    
    echo "🔧 Modo DEBUG: " . (DEBUG_MODE ? 'ACTIVADO' : 'DESACTIVADO') . "\n";
    echo "📱 Teléfono DEBUG: " . TELEFONO_DEBUG . "\n";
    echo str_repeat("=", 60) . "\n";
    
    if (!$es_cli) {
        echo "</pre>";
        echo "<h2>✅ Proceso completado</h2>";
        echo "<p><strong>Revisa el log anterior para ver todos los detalles.</strong></p>";
        echo "<p>Para hacer un test completo del sistema, agrega <code>?test=1</code> a la URL.</p>";
        echo "</div></body></html>";
    }
    
    log_notificacion("🏁 Sistema finalizado correctamente");
    
} catch (Exception $e) {
    $error_msg = "💥 ERROR CRÍTICO: " . $e->getMessage();
    log_notificacion($error_msg, 'CRITICAL');
    
    if (!$es_cli) {
        echo "<div style='color: red; font-weight: bold; background: #f8d7da; padding: 15px; border-radius: 5px;'>";
        echo "<h3>❌ Error Crítico</h3>";
        echo "<p>$error_msg</p>";
        echo "<p>Revisa los logs para más detalles.</p>";
        echo "</div>";
    } else {
        echo $error_msg . "\n";
    }
    
    exit(1);
}


?>

<!-- INSTRUCCIONES DE USO -->
<!--
=== CÓMO USAR ESTE ARCHIVO ===

1. SUBIR AL SERVIDOR:
   - Guarda este archivo como 'notificaciones_whatsapp_v2.php'
   - Súbelo a tu servidor Hostinger

2. CONFIGURAR CRON JOB:
   - Panel de Hostinger > Cron Jobs
   - Agregar: 0 8 * * * /usr/bin/php /home/tuusuario/public_html/notificaciones_whatsapp_v2.php
   
3. PROBAR PRIMERO:
   - Accede a: https://tudominio.com/notificaciones_whatsapp_v2.php?test=1
   - Esto ejecutará un test completo y te enviará un WhatsApp de prueba
   
4. EJECUTAR EN PRODUCCIÓN:
   - Cambia DEBUG_MODE a false en línea 17
   - El cron job ejecutará automáticamente cada día a las 8 AM

=== CORRECCIONES APLICADAS ===

✅ Cambiado 'c.nombre' por detección automática de columnas ('nombres', 'nombre', etc.)
✅ Mejorado debug completo de WhatsApp API con todos los detalles
✅ Agregado test completo del sistema (?test=1)
✅ Verificación automática de estructura de tablas
✅ Manejo de errores mejorado
✅ Logs más detallados para troubleshooting

=== PRÓXIMOS PASOS ===

1. Ejecuta primero con ?test=1 para verificar todo
2. Si el test es exitoso pero no llega WhatsApp, el problema puede ser:
   - Token expirado de WhatsApp Business API
   - Phone Number ID incorrecto  
   - Tu número no está registrado en WhatsApp Business
   - Restricciones del servidor Hostinger

3. Si todo funciona en test, activa en producción cambiando DEBUG_MODE = false

¡Ahora el sistema debería funcionar correctamente! 🚀
-->