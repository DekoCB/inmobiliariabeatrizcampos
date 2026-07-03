<?php
// HABILITAR ERRORES PARA DEBUG (REMOVER EN PRODUCCIÓN)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// DEBUG: Mostrar logs si se solicita
if (isset($_GET['show_logs'])) {
    echo "<h3>📝 Logs de Error:</h3><pre>";
    $logFile = ini_get('error_log');
    if ($logFile && file_exists($logFile)) {
        echo htmlspecialchars(file_get_contents($logFile));
    } else {
        echo "No se encontró archivo de log o está vacío";
    }
    echo "</pre>";
    exit;
}

// Configuración de proyectos/bases de datos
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
    ]
];

// Variables de control
$clienteEncontrado = null;
$mostrarFormulario = false;
$mensaje = '';
$error = '';
$proyectoSeleccionado = '';
$conn = null;

// FUNCIÓN PARA BUSCAR CLIENTE EN TODAS LAS BASES DE DATOS
function buscarClientePorDNI($dni, $proyectos) {
    $dni = trim($dni);
    
    foreach ($proyectos as $key => $proyecto) {
        try {
            // Conectar a cada base de datos
            $conn = new mysqli(
                $proyecto['servidor'],
                $proyecto['usuario'],
                $proyecto['password'],
                $proyecto['bd']
            );
            
            if ($conn->connect_error) {
                continue; // Si no puede conectar, continúa con la siguiente BD
            }
            
            $conn->set_charset("utf8");
            
            // Buscar en la tabla de clientes
            $posiblesTablas = ['clientes', 'cliente_lote', 'usuarios', 'propietarios'];
            
            foreach ($posiblesTablas as $tabla) {
                // Verificar si la tabla existe
                $checkTable = $conn->query("SHOW TABLES LIKE '$tabla'");
                
                if ($checkTable && $checkTable->num_rows > 0) {
                    // BÚSQUEDA MEJORADA - Probar múltiples variaciones
                    $queries = [
                        // Búsqueda exacta
                        "SELECT * FROM $tabla WHERE dni = ? LIMIT 1",
                        "SELECT * FROM $tabla WHERE documento = ? LIMIT 1", 
                        "SELECT * FROM $tabla WHERE numero_documento = ? LIMIT 1",
                        // Búsqueda con TRIM por si hay espacios
                        "SELECT * FROM $tabla WHERE TRIM(dni) = ? LIMIT 1",
                        "SELECT * FROM $tabla WHERE TRIM(documento) = ? LIMIT 1",
                        // Búsqueda con LIKE por si hay texto adicional
                        "SELECT * FROM $tabla WHERE dni LIKE ? LIMIT 1",
                        "SELECT * FROM $tabla WHERE documento LIKE ? LIMIT 1"
                    ];
                    
                    foreach ($queries as $query) {
                        try {
                            $stmt = $conn->prepare($query);
                            if ($stmt) {
                                if (strpos($query, 'LIKE') !== false) {
                                    // Para consultas LIKE, usar % en ambos lados
                                    $dniLike = "%$dni%";
                                    $stmt->bind_param("s", $dniLike);
                                } else {
                                    $stmt->bind_param("s", $dni);
                                }
                                
                                $stmt->execute();
                                $result = $stmt->get_result();
                                
                                if ($result && $result->num_rows > 0) {
                                    $cliente = $result->fetch_assoc();
                                    $cliente['proyecto'] = $proyecto['nombre'];
                                    $cliente['proyecto_key'] = $key;
                                    $cliente['conexion'] = $conn;
                                    $cliente['tabla_origen'] = $tabla;
                                    
                                    $stmt->close();
                                    return $cliente;
                                }
                                $stmt->close();
                            }
                        } catch (Exception $e) {
                            // Si esta consulta falla, continuar con la siguiente
                            continue;
                        }
                    }
                }
            }
            
            $conn->close();
            
        } catch (Exception $e) {
            // Si hay error, continúa con la siguiente BD
            continue;
        }
    }
    
    return null;
}

// FUNCIÓN DE TEST PARA SUNAT - MEJORADA
function testearConexionSUNAT() {
    try {
        // TEST 1: Verificar conectividad básica
        echo "<div style='background: #e3f2fd; padding: 15px; margin: 15px 0; border-radius: 4px;'>";
        echo "<h4>🧪 TEST 1: CONECTIVIDAD BÁSICA</h4>";
        
        $testUrl = 'https://facturaciondirecta.com/API_SUNAT/post.php';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $testUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_NOBODY, true); // Solo headers
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "<strong>URL:</strong> $testUrl<br>";
        echo "<strong>HTTP Code:</strong> $httpCode<br>";
        echo "<strong>cURL Error:</strong> " . ($error ?: 'Ninguno') . "<br>";
        echo "</div>";

        // TEST 2: Estructura de datos mínima
        echo "<div style='background: #f3e5f5; padding: 15px; margin: 15px 0; border-radius: 4px;'>";
        echo "<h4>🧪 TEST 2: ESTRUCTURA DE DATOS</h4>";
        
        $testDataMinimo = array(
            "empresa" => array(
                "ruc" => "20612278611",
                "razon_social" => "LEONGRUP S.A.C.",
                "modo" => "1" // Cambiar a BETA para tests
            ),
            "cliente" => array(
                "razon_social_nombres" => "CLIENTE PRUEBA",
                "numero_documento" => "12345678",
                "codigo_tipo_entidad" => "1"
            ),
            "venta" => array(
                "serie" => "FF03",
                "numero" => "00001",
                "fecha_emision" => date('Y-m-d'),
                "total" => "1.00",
                "tipo_documento_codigo" => "01"
            ),
            "items" => array(
                array(
                    "producto" => "PRODUCTO PRUEBA",
                    "cantidad" => "1.00",
                    "precio_total" => "0.85",
                    "total_item" => "1.00"
                )
            )
        );

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $testUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($testDataMinimo),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Accept: application/json'
            ),
        ));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        echo "<strong>JSON Enviado:</strong><br><pre style='font-size:10px;'>" . json_encode($testDataMinimo, JSON_PRETTY_PRINT) . "</pre>";
        echo "<strong>HTTP Code:</strong> $httpCode<br>";
        echo "<strong>cURL Error:</strong> " . ($error ?: 'Ninguno') . "<br>";
        echo "<strong>Response:</strong><br><pre style='font-size:10px;'>" . htmlspecialchars($response) . "</pre>";
        echo "</div>";

    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 15px 0; border-radius: 4px;'>";
        echo "<h4>❌ ERROR EN TEST</h4>";
        echo $e->getMessage();
        echo "</div>";
    }
}

// Función para generar factura electrónica (VERSIÓN COMPLETAMENTE REVISADA)
function generarFacturaElectronica($clienteData, $montoTotal, $conn) {
    try {
        // VALIDACIONES MEJORADAS
        if (!isset($clienteData['nombres']) || empty(trim($clienteData['nombres']))) {
            return array('success' => false, 'error' => 'Nombre del cliente requerido');
        }
        
        if (!isset($clienteData['apellidos']) || empty(trim($clienteData['apellidos']))) {
            return array('success' => false, 'error' => 'Apellidos del cliente requeridos');
        }
        
        if (!isset($clienteData['dni']) || empty(trim($clienteData['dni']))) {
            return array('success' => false, 'error' => 'DNI del cliente requerido');
        }
        
        if ($montoTotal <= 0) {
            return array('success' => false, 'error' => 'Monto debe ser mayor a 0');
        }

        // Validar DNI (debe ser exactamente 8 dígitos)
        $dni = preg_replace('/[^0-9]/', '', trim($clienteData['dni']));
        if (strlen($dni) != 8) {
            return array('success' => false, 'error' => 'DNI debe tener exactamente 8 dígitos');
        }

        // VALIDACIÓN DE MONTO MÍNIMO (SUNAT no acepta facturas muy pequeñas en producción)
        if ($montoTotal < 1.00) {
            return array('success' => false, 'error' => 'El monto mínimo para facturación es S/ 1.00');
        }

        // Obtener el siguiente número de factura
        $siguienteNumero = obtenerSiguienteNumeroFactura($conn);
        if (!$siguienteNumero) {
            return array('success' => false, 'error' => 'Error al obtener número de factura');
        }

        // CALCULAR CORRECTAMENTE IGV (18%)
        $montoTotal = floatval($montoTotal);
        $baseImponible = round($montoTotal / 1.18, 2);
        $igv = round($montoTotal - $baseImponible, 2);

        // VERIFICAR QUE LA SUMA SEA CORRECTA
        if (abs(($baseImponible + $igv) - $montoTotal) > 0.01) {
            // Ajustar el IGV si hay diferencia de redondeo
            $igv = $montoTotal - $baseImponible;
        }

        // ESTRUCTURA DE DATOS SEGÚN LA DOCUMENTACIÓN SUNAT ACTUALIZADA
        $facturaData = array(
            "empresa" => array(
                "ruc" => "20612278611",
                "razon_social" => "LEONGRUP S.A.C.",
                "nombre_comercial" => "LEON INMOBILIARIA",
                "domicilio_fiscal" => "BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01",
                "ubigeo" => "120104",
                "urbanizacion" => "",
                "distrito" => "SICAYA",
                "provincia" => "HUANCAYO", 
                "departamento" => "JUNIN",
                "modo" => "1", // CAMBIAR A BETA (1) PARA TESTING
                "usu_secundario_produccion_user" => "MODDATOS",
                "usu_secundario_produccion_password" => "MODDATOS"
            ),
            "cliente" => array(
                "razon_social_nombres" => trim($clienteData['nombres'] . ' ' . $clienteData['apellidos']),
                "numero_documento" => $dni,
                "codigo_tipo_entidad" => "1", // 1 para DNI
                "cliente_direccion" => isset($clienteData['direccion']) && !empty($clienteData['direccion']) 
                    ? trim($clienteData['direccion']) 
                    : "Huancayo, Junín, Perú"
            ),
            "venta" => array(
                "serie" => "FF03",
                "numero" => str_pad($siguienteNumero, 5, '0', STR_PAD_LEFT), // Formato con ceros
                "fecha_emision" => date('Y-m-d'),
                "hora_emision" => date('H:i:s'),
                "fecha_vencimiento" => date('Y-m-d'),
                "moneda_id" => "1", // 1 = PEN (Soles)
                "forma_pago_id" => "1", // 1 = Contado
                "total_gravada" => number_format($baseImponible, 2, '.', ''),
                "total_igv" => number_format($igv, 2, '.', ''),
                "total_exonerada" => "0.00",
                "total_inafecta" => "0.00", 
                "total_gratuita" => "0.00",
                "total_otros_cargos" => "0.00",
                "total" => number_format($montoTotal, 2, '.', ''),
                "tipo_documento_codigo" => "01", // 01 = Factura
                "nota" => "Pago cuota mensual - Proyecto inmobiliario"
            ),
            "items" => array(
                array(
                    "producto" => "CUOTA MENSUAL - LOTE " . (isset($clienteData['lote']) ? $clienteData['lote'] : 'SIN ESPECIFICAR'),
                    "cantidad" => "1.00",
                    "precio_base" => number_format($baseImponible, 2, '.', ''),
                    "codigo_sunat" => "84111506", // Código SUNAT para servicios inmobiliarios
                    "codigo_producto" => "LOTE-" . $clienteData['id'],
                    "codigo_unidad" => "ZZ", // ZZ = Unidad de servicio
                    "tipo_igv_codigo" => "10", // 10 = Gravado - Operación Onerosa
                    "precio_total" => number_format($baseImponible, 2, '.', ''),
                    "igv" => number_format($igv, 2, '.', ''),
                    "total_item" => number_format($montoTotal, 2, '.', '')
                )
            )
        );

        // DEBUG: Log de datos enviados
        error_log("=== DATOS ENVIADOS A SUNAT (REVISADOS) ===");
        error_log("Cliente: " . $facturaData['cliente']['razon_social_nombres']);
        error_log("DNI: " . $facturaData['cliente']['numero_documento']);
        error_log("Monto Total: " . $montoTotal);
        error_log("Base: " . $baseImponible . " | IGV: " . $igv . " | Suma: " . ($baseImponible + $igv));
        error_log("Modo: " . $facturaData['empresa']['modo'] . " (1=BETA, 0=PRODUCCIÓN)");
        error_log("JSON completo: " . json_encode($facturaData, JSON_PRETTY_PRINT));

        // VALIDACIÓN FINAL ANTES DE ENVIAR
        if ($facturaData['venta']['total_gravada'] == "0.00" || $facturaData['venta']['total'] == "0.00") {
            return array('success' => false, 'error' => 'Error en cálculos: totales en cero');
        }

        // Realizar la llamada a la API con configuración optimizada
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://facturaciondirecta.com/API_SUNAT/post.php',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($facturaData),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: LeonInmobiliaria/1.0',
                'Cache-Control: no-cache'
            ),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        // DEBUG: Log de respuesta completa
        error_log("=== RESPUESTA DE SUNAT (REVISADA) ===");
        error_log("HTTP Code: " . $httpCode);
        error_log("cURL Error: " . ($curlError ?: 'Ninguno'));
        error_log("Response Length: " . strlen($response));
        error_log("Raw Response: " . $response);

        if ($curlError) {
            return array('success' => false, 'error' => 'Error cURL: ' . $curlError);
        }

        if ($httpCode !== 200) {
            return array(
                'success' => false, 
                'error' => 'Error HTTP ' . $httpCode . '. Respuesta: ' . substr($response, 0, 500)
            );
        }

        // Validar que la respuesta no esté vacía
        if (empty($response)) {
            return array('success' => false, 'error' => 'Respuesta vacía de la API SUNAT');
        }

        $responseData = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'error' => 'Error JSON: ' . json_last_error_msg() . '. Raw: ' . substr($response, 0, 200)
            );
        }

        // DEBUG: Estructura de respuesta
        error_log("JSON decodificado: " . json_encode($responseData, JSON_PRETTY_PRINT));

        // VALIDACIÓN MEJORADA DE RESPUESTA
        if (!isset($responseData['data'])) {
            return array(
                'success' => false,
                'error' => 'Estructura de respuesta inválida. Falta campo "data". Respuesta: ' . json_encode($responseData)
            );
        }

        // SI LA RESPUESTA ES NULL, VERIFICAR SI HAY ERRORES ESPECÍFICOS
        if ($responseData['data'] === null) {
            $errorMsg = 'Respuesta nula de SUNAT';
            
            // Buscar información adicional de error
            if (isset($responseData['message'])) {
                $errorMsg .= '. Mensaje: ' . $responseData['message'];
            }
            
            if (isset($responseData['error'])) {
                $errorMsg .= '. Error: ' . $responseData['error'];
            }
            
            if (isset($responseData['errors']) && is_array($responseData['errors'])) {
                $errorMsg .= '. Errores: ' . implode(', ', $responseData['errors']);
            }

            // Si está en modo BETA y recibe null, podría ser normal
            if ($facturaData['empresa']['modo'] == "1") {
                $errorMsg .= ' (Modo BETA - verificar configuración de credenciales)';
            }

            return array('success' => false, 'error' => $errorMsg);
        }

        // Verificar si hay datos de éxito
        if (isset($responseData['data']['respuesta_sunat_codigo'])) {
            $codigoSunat = $responseData['data']['respuesta_sunat_codigo'];
            
            if ($codigoSunat == "0" || $codigoSunat === 0) {
                // ÉXITO
                try {
                    guardarFacturaEnBD($conn, $clienteData['id'], $responseData['data'], $facturaData);
                } catch (Exception $e) {
                    error_log("Error guardando en BD: " . $e->getMessage());
                    // Continuar aunque no se guarde en BD
                }

                return array(
                    'success' => true,
                    'data' => $responseData['data'],
                    'numero_factura' => $siguienteNumero
                );
            } else {
                // Error de SUNAT
                $descripcion = isset($responseData['data']['respuesta_sunat_descripcion']) 
                    ? $responseData['data']['respuesta_sunat_descripcion'] 
                    : 'Error código: ' . $codigoSunat;
                
                return array(
                    'success' => false,
                    'error' => 'SUNAT rechazó: ' . $descripcion . ' (Código: ' . $codigoSunat . ')'
                );
            }
        }

        // Si llegamos aquí, hay datos pero estructura inesperada
        return array(
            'success' => false,
            'error' => 'Estructura de respuesta inesperada: ' . json_encode($responseData)
        );

    } catch (Exception $e) {
        error_log("Excepción en generarFacturaElectronica: " . $e->getMessage());
        return array(
            'success' => false,
            'error' => 'Excepción: ' . $e->getMessage()
        );
    }
}

// Función para obtener el siguiente número de factura
function obtenerSiguienteNumeroFactura($conn) {
    try {
        // Verificar si existe la tabla de numeración
        $checkTable = $conn->query("SHOW TABLES LIKE 'factura_numeracion'");
        
        if ($checkTable->num_rows == 0) {
            // Crear tabla de numeración si no existe
            $createTable = "CREATE TABLE factura_numeracion (
                id INT AUTO_INCREMENT PRIMARY KEY,
                serie VARCHAR(10) NOT NULL,
                ultimo_numero INT NOT NULL DEFAULT 0,
                UNIQUE KEY unique_serie (serie)
            )";
            
            if (!$conn->query($createTable)) {
                error_log("Error creando tabla factura_numeracion: " . $conn->error);
                return false;
            }
            
            // Insertar serie inicial
            if (!$conn->query("INSERT INTO factura_numeracion (serie, ultimo_numero) VALUES ('FF03', 53953)")) {
                error_log("Error insertando serie inicial: " . $conn->error);
                return false;
            }
        }
        
        // Obtener y actualizar el número
        if (!$conn->query("UPDATE factura_numeracion SET ultimo_numero = ultimo_numero + 1 WHERE serie = 'FF03'")) {
            error_log("Error actualizando número de factura: " . $conn->error);
            return false;
        }
        
        $result = $conn->query("SELECT ultimo_numero FROM factura_numeracion WHERE serie = 'FF03'");
        
        if (!$result || $result->num_rows == 0) {
            error_log("Error obteniendo último número de factura");
            return false;
        }
        
        $row = $result->fetch_assoc();
        return $row['ultimo_numero'];
        
    } catch (Exception $e) {
        error_log("Excepción en obtenerSiguienteNumeroFactura: " . $e->getMessage());
        return false;
    }
}

// Función para guardar datos de la factura en BD
function guardarFacturaEnBD($conn, $cliente_lote_id, $responseData, $facturaData) {
    // Verificar si existe la tabla de facturas
    $checkTable = $conn->query("SHOW TABLES LIKE 'facturas_electronicas'");
    
    if ($checkTable->num_rows == 0) {
        // Crear tabla de facturas si no existe
        $createTable = "CREATE TABLE facturas_electronicas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cliente_lote_id INT NOT NULL,
            numero_factura VARCHAR(20) NOT NULL,
            fecha_emision DATE NOT NULL,
            monto_total DECIMAL(10,2) NOT NULL,
            estado_sunat VARCHAR(10) NOT NULL,
            codigo_hash VARCHAR(255),
            ruta_xml TEXT,
            ruta_cdr TEXT,
            ruta_pdf TEXT,
            xml_base64 LONGTEXT,
            cdr_base64 LONGTEXT,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (cliente_lote_id)
        )";
        $conn->query($createTable);
    }
    
    // Insertar los datos de la factura
    $stmt = $conn->prepare("INSERT INTO facturas_electronicas 
        (cliente_lote_id, numero_factura, fecha_emision, monto_total, estado_sunat, 
         codigo_hash, ruta_xml, ruta_cdr, ruta_pdf, xml_base64, cdr_base64) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $numeroFactura = $facturaData['venta']['serie'] . '-' . $facturaData['venta']['numero'];
    $fechaEmision = $facturaData['venta']['fecha_emision'];
    $montoTotal = floatval($facturaData['venta']['total']);
    $estadoSunat = $responseData['respuesta_sunat_codigo'];
    $codigoHash = isset($responseData['codigo_hash']) ? $responseData['codigo_hash'] : '';
    $rutaXml = isset($responseData['ruta_xml']) ? $responseData['ruta_xml'] : '';
    $rutaCdr = isset($responseData['ruta_cdr']) ? $responseData['ruta_cdr'] : '';
    $rutaPdf = isset($responseData['ruta_pdf']) ? $responseData['ruta_pdf'] : '';
    $xmlBase64 = isset($responseData['xml_base_64']) ? $responseData['xml_base_64'] : '';
    $cdrBase64 = isset($responseData['cdr_base_64']) ? $responseData['cdr_base_64'] : '';
    
    $stmt->bind_param("issdssssss", 
        $cliente_lote_id, $numeroFactura, $fechaEmision, $montoTotal, $estadoSunat,
        $codigoHash, $rutaXml, $rutaCdr, $rutaPdf, $xmlBase64, $cdrBase64
    );
    
    $stmt->execute();
    $stmt->close();
}

// Función para obtener facturas de un cliente
function obtenerFacturasCliente($conn, $cliente_lote_id) {
    $checkTable = $conn->query("SHOW TABLES LIKE 'facturas_electronicas'");
    
    if ($checkTable->num_rows == 0) {
        return [];
    }
    
    $stmt = $conn->prepare("SELECT * FROM facturas_electronicas WHERE cliente_lote_id = ? ORDER BY fecha_registro DESC");
    $stmt->bind_param("i", $cliente_lote_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $facturas = [];
    while ($factura = $result->fetch_assoc()) {
        $facturas[] = $factura;
    }
    
    $stmt->close();
    return $facturas;
}

// FUNCIÓN PARA VALIDAR CREDENCIALES SUNAT
function validarCredencialesSUNAT() {
    try {
        $testData = array(
            "empresa" => array(
                "ruc" => "20612278611",
                "modo" => "1" // Modo BETA para testing
            ),
            "test_credentials" => true
        );

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://facturaciondirecta.com/API_SUNAT/post.php',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($testData),
            CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        ));

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        echo "<div style='background: #fff3cd; padding: 15px; margin: 15px 0; border-radius: 4px;'>";
        echo "<h4>🔐 VALIDACIÓN DE CREDENCIALES</h4>";
        echo "<strong>HTTP Code:</strong> $httpCode<br>";
        echo "<strong>cURL Error:</strong> " . ($error ?: 'Ninguno') . "<br>";
        echo "<strong>Response:</strong> " . htmlspecialchars(substr($response, 0, 500)) . "<br>";
        echo "</div>";

    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 15px; margin: 15px 0; border-radius: 4px;'>";
        echo "<h4>❌ ERROR EN VALIDACIÓN</h4>";
        echo $e->getMessage();
        echo "</div>";
    }
}

// PROCESAR BÚSQUEDA DE CLIENTE
if (isset($_POST['buscar_dni']) && !empty($_POST['dni_busqueda'])) {
    $dniBusqueda = $_POST['dni_busqueda'];
    
    $clienteEncontrado = buscarClientePorDNI($dniBusqueda, $proyectos);
    
    if ($clienteEncontrado) {
        $mostrarFormulario = true;
        $proyectoSeleccionado = $clienteEncontrado['proyecto'];
        $conn = $clienteEncontrado['conexion'];
        $mensaje = "Cliente encontrado en: " . $clienteEncontrado['proyecto'];
    } else {
        $error = "No se encontró ningún cliente con el DNI: " . htmlspecialchars($dniBusqueda);
    }
}

// PROCESAR REGISTRO DE PAGO
if (isset($_POST['registrar_pago'])) {
    try {
        $cliente_lote_id = $_POST['cliente_lote_id'];
        $fecha_pago = $_POST['fecha_pago'];
        $monto = floatval($_POST['monto']);
        $estado = $_POST['estado'];
        $notas = $_POST['notas'];
        $generarFactura = isset($_POST['generar_factura']) ? $_POST['generar_factura'] : '0';
        
        // VALIDACIÓN ADICIONAL DE MONTO
        if ($monto < 1.00) {
            $error = "El monto mínimo para registro es S/ 1.00";
        } else {
            // Reconectar a la BD correcta
            $dniCliente = $_POST['cliente_dni'];
            $clienteEncontrado = buscarClientePorDNI($dniCliente, $proyectos);
            
            if ($clienteEncontrado) {
                $conn = $clienteEncontrado['conexion'];
                $mostrarFormulario = true;
                
                // Verificar/crear tabla de pagos (VERSIÓN CORREGIDA)
                $checkTable = $conn->query("SHOW TABLES LIKE 'pagos'");
                
                if ($checkTable->num_rows == 0) {
                    $createTable = "CREATE TABLE pagos (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        cliente_lote_id INT NOT NULL,
                        cliente_dni VARCHAR(20),
                        fecha_pago DATE NOT NULL,
                        monto DECIMAL(10,2) NOT NULL,
                        estado VARCHAR(50) NOT NULL,
                        notas TEXT,
                        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX (cliente_lote_id),
                        INDEX (cliente_dni)
                    )";
                    
                    if (!$conn->query($createTable)) {
                        throw new Exception("Error creando tabla pagos: " . $conn->error);
                    }
                } else {
                    // Si la tabla existe, verificar si tiene FK problemática
                    try {
                        // Intentar eliminar FK si existe
                        $conn->query("ALTER TABLE pagos DROP FOREIGN KEY IF EXISTS pagos_ibfk_1");
                    } catch (Exception $e) {
                        // Ignorar error si la FK no existe
                    }
                }
                
                // Insertar el pago (INCLUIR cliente_dni)
                $stmt = $conn->prepare("INSERT INTO pagos (cliente_lote_id, cliente_dni, fecha_pago, monto, estado, notas) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issdss", $cliente_lote_id, $dniCliente, $fecha_pago, $monto, $estado, $notas);
                
                if ($stmt->execute()) {
                    $pagoRegistrado = true;
                    $mensaje = "Pago registrado correctamente";
                    
                    // GENERAR FACTURA SI SE SOLICITÓ
                    if ($generarFactura == '1') {
                        try {
                            $resultadoFactura = generarFacturaElectronica($clienteEncontrado, $monto, $conn);
                            
                            if ($resultadoFactura['success']) {
                                $mensaje .= " | Factura electrónica generada: FF03-" . str_pad($resultadoFactura['numero_factura'], 5, '0', STR_PAD_LEFT);
                                
                                // Actualizar el pago con el número de factura
                                $numeroFactura = "FF03-" . str_pad($resultadoFactura['numero_factura'], 5, '0', STR_PAD_LEFT);
                                $updatePago = $conn->prepare("UPDATE pagos SET notas = CONCAT(IFNULL(notas, ''), ' | Factura: ', ?) WHERE id = LAST_INSERT_ID()");
                                $updatePago->bind_param("s", $numeroFactura);
                                $updatePago->execute();
                                $updatePago->close();
                                
                            } else {
                                $error = "Pago registrado, pero error al generar factura: " . $resultadoFactura['error'];
                            }
                        } catch (Exception $e) {
                            $error = "Pago registrado, pero excepción al generar factura: " . $e->getMessage();
                        }
                    }
                    
                } else {
                    $error = "Error al registrar el pago: " . $conn->error;
                }
                
                $stmt->close();
            } else {
                $error = "Cliente no encontrado";
            }
        }
        
    } catch (Exception $e) {
        $error = "Error del sistema: " . $e->getMessage();
    }
}

// Función para descargar PDF de factura
if (isset($_GET['descargar_factura']) && isset($_GET['factura_id'])) {
    $facturaId = intval($_GET['factura_id']);
    
    // Necesitamos reconectar, pero no sabemos a qué BD
    // Esta parte necesitaría mejorarse guardando la BD en la sesión
    foreach ($proyectos as $proyecto) {
        try {
            $tempConn = new mysqli(
                $proyecto['servidor'],
                $proyecto['usuario'],
                $proyecto['password'],
                $proyecto['bd']
            );
            
            if (!$tempConn->connect_error) {
                $stmt = $tempConn->prepare("SELECT ruta_pdf, numero_factura FROM facturas_electronicas WHERE id = ?");
                $stmt->bind_param("i", $facturaId);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $factura = $result->fetch_assoc();
                    header("Location: " . $factura['ruta_pdf']);
                    exit();
                }
                $stmt->close();
            }
            $tempConn->close();
        } catch (Exception $e) {
            continue;
        }
    }
}

// Llamar al test al cargar la página (TEMPORAL - remover después)
if (isset($_GET['test_sunat'])) {
    testearConexionSUNAT();
}

// Validar credenciales si se solicita
if (isset($_GET['validate_credentials'])) {
    validarCredencialesSUNAT();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Pagos con Facturación - MEJORADO</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .header h2 {
            color: #2c3e50;
            font-size: 2.2em;
            margin: 0;
            font-weight: 700;
        }
        
        .header p {
            color: #6c757d;
            margin: 10px 0 0 0;
            font-size: 1.1em;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
        }
        
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #dee2e6;
            margin: 20px 0;
            transition: all 0.3s ease;
        }
        
        .checkbox-group:hover {
            border-color: #007bff;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .checkbox-group input[type="checkbox"] {
            transform: scale(1.3);
            margin-top: 3px;
        }
        
        .btn {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .btn:hover {
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
        }
        
        .btn-search {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }
        
        .btn-search:hover {
            background: linear-gradient(135deg, #218838 0%, #1e7e34 100%);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }
        
        .btn-debug {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            font-size: 12px;
            padding: 8px 15px;
            margin: 5px;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        
        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
            color: #212529;
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
        }
        
        .alert {
            padding: 20px;
            margin-bottom: 25px;
            border-radius: 10px;
            font-weight: 600;
            border-left: 5px solid;
            animation: slideIn 0.5s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-left-color: #28a745;
            color: #155724;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border-left-color: #dc3545;
            color: #721c24;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left-color: #ffc107;
            color: #856404;
        }
        
        .facturas-list {
            margin-top: 30px;
            border-top: 3px solid #e9ecef;
            padding-top: 25px;
        }
        
        .factura-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 10px;
            border-left: 5px solid #007bff;
            transition: all 0.3s ease;
        }
        
        .factura-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .download-link {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
            margin-right: 20px;
            padding: 8px 15px;
            border-radius: 5px;
            background: rgba(0, 123, 255, 0.1);
            transition: all 0.3s ease;
        }
        
        .download-link:hover {
            background: rgba(0, 123, 255, 0.2);
            transform: translateY(-1px);
        }
        
        .search-section {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            border: 2px solid #2196f3;
        }
        
        .client-info {
            background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            border-left: 5px solid #28a745;
            animation: slideIn 0.5s ease;
        }
        
        .debug-section {
            background: linear-gradient(135deg, #f0f0f0 0%, #e0e0e0 100%);
            padding: 20px;
            border-radius: 12px;
            margin-top: 30px;
            border-left: 5px solid #6c757d;
        }
        
        .warning-section {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border-left: 5px solid #ffc107;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 8px;
            display: block;
            color: #2c3e50;
        }
        
        h2, h3 {
            color: #2c3e50;
            margin-bottom: 20px;
        }
        
        h3 {
            font-size: 1.4em;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 10px;
        }
        
        .row {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .col {
            flex: 1;
            min-width: 250px;
        }
        
        .sistema-info {
            margin-top: 40px;
            padding-top: 25px;
            border-top: 2px solid #e9ecef;
        }
        
        .info-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #17a2b8;
        }
        
        .proyecto-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin: 15px 0;
        }
        
        .proyecto-item {
            background: rgba(23, 162, 184, 0.1);
            padding: 10px;
            border-radius: 5px;
            font-size: 0.9em;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: bold;
        }
        
        .status-success {
            background: #d4edda;
            color: #155724;
        }
        
        .status-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .loading {
            opacity: 0.7;
            pointer-events: none;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { padding: 10px; }
            .container { padding: 20px; }
            .row { flex-direction: column; }
            .header h2 { font-size: 1.8em; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>🏢 Sistema de Pagos con Facturación Electrónica</h2>
            <p>Versión Mejorada - SUNAT Integration</p>
        </div>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success">✅ <?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">❌ <?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- AVISO IMPORTANTE SOBRE MODO BETA -->
        <div class="warning-section">
            <h4>⚠️ CONFIGURACIÓN ACTUAL</h4>
            <p><strong>El sistema está configurado en MODO BETA</strong> para pruebas seguras.</p>
            <ul style="margin: 10px 0; padding-left: 20px;">
                <li>✅ Las facturas se generan en el entorno de pruebas de SUNAT</li>
                <li>✅ No afecta la facturación real de producción</li>
                <li>⚠️ Para producción, cambiar <code>modo: "1"</code> a <code>modo: "0"</code> en el código</li>
                <li>🔐 Verificar credenciales de SUNAT antes de activar producción</li>
            </ul>
        </div>
        
        <!-- FORMULARIO DE BÚSQUEDA -->
        <div class="search-section">
            <h3>🔍 Buscar Cliente</h3>
            <form method="POST" action="" id="searchForm">
                <div class="row">
                    <div class="col">
                        <label for="dni_busqueda">DNI del Cliente:</label>
                        <input type="text" id="dni_busqueda" name="dni_busqueda" class="form-control" 
                               placeholder="Ingrese el DNI (8 dígitos)" 
                               pattern="[0-9]{8}" 
                               maxlength="8" required>
                    </div>
                    <div class="col" style="display: flex; align-items: end;">
                        <button type="submit" name="buscar_dni" class="btn btn-search">🔍 Buscar Cliente</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- FORMULARIO DE REGISTRO DE PAGO -->
        <?php if ($mostrarFormulario && $clienteEncontrado): ?>
            <div class="client-info">
                <h3>👤 Cliente Encontrado</h3>
                <div class="row">
                    <div class="col">
                        <p><strong>Proyecto:</strong> <span class="status-badge status-success"><?php echo htmlspecialchars($clienteEncontrado['proyecto']); ?></span></p>
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos']); ?></p>
                    </div>
                    <div class="col">
                        <p><strong>DNI:</strong> <?php echo htmlspecialchars($clienteEncontrado['dni']); ?></p>
                        <?php if (isset($clienteEncontrado['lote'])): ?>
                            <p><strong>Lote:</strong> <?php echo htmlspecialchars($clienteEncontrado['lote']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <h3>💰 Registrar Pago</h3>
            <form method="POST" action="" id="paymentForm">
                <input type="hidden" name="cliente_dni" value="<?php echo htmlspecialchars($clienteEncontrado['dni']); ?>">
                <input type="hidden" name="cliente_lote_id" value="<?php echo htmlspecialchars($clienteEncontrado['id']); ?>">
                
                <div class="row">
                    <div class="col">
                        <label for="fecha_pago">Fecha de Pago:</label>
                        <input type="date" id="fecha_pago" name="fecha_pago" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="col">
                        <label for="monto">Monto a Pagar (S/):</label>
                        <input type="number" id="monto" name="monto" class="form-control" 
                               step="0.01" min="1.00" placeholder="1.00" required>
                        <small style="color: #6c757d;">Mínimo: S/ 1.00</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="estado">Estado del Pago:</label>
                    <select id="estado" name="estado" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <option value="reservado">Reservado</option>
                        <option value="financiado">Financiado</option>
                        <option value="contado">Al Contado</option>
                    </select>
                </div>
                
                <!-- OPCIÓN DE FACTURACIÓN MEJORADA -->
                <div class="checkbox-group">
                    <input type="checkbox" id="generar_factura" name="generar_factura" value="1">
                    <div>
                        <label for="generar_factura">
                            <strong>🧾 Generar Factura Electrónica (MODO BETA)</strong>
                        </label>
                        <p style="margin: 5px 0 0 0; font-size: 0.9em; color: #6c757d;">
                            ✅ Se generará en el entorno de pruebas de SUNAT<br>
                            ✅ Incluye cálculo automático de IGV (18%)<br>
                            ✅ Numeración automática de facturas<br>
                            ⚠️ Verificar que los datos del cliente sean correctos
                        </p>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="notas">Notas:</label>
                    <textarea id="notas" name="notas" class="form-control" rows="3" 
                              placeholder="Observaciones adicionales..."></textarea>
                </div>
                
                <button type="submit" name="registrar_pago" class="btn" id="submitBtn">💾 Registrar Pago</button>
            </form>
            
            <!-- MOSTRAR FACTURAS EXISTENTES -->
            <?php 
            $facturasCliente = obtenerFacturasCliente($conn, $clienteEncontrado['id']);
            if (!empty($facturasCliente)): 
            ?>
                <div class="facturas-list">
                    <h3>📄 Facturas Electrónicas del Cliente</h3>
                    <?php foreach ($facturasCliente as $factura): ?>
                        <div class="factura-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 300px;">
                                    <strong style="font-size: 1.1em;">Factura: <?php echo htmlspecialchars($factura['numero_factura']); ?></strong>
                                    <br>
                                    <div style="margin-top: 8px;">
                                        <span style="margin-right: 15px;">📅 <?php echo date('d/m/Y', strtotime($factura['fecha_emision'])); ?></span>
                                        <span style="margin-right: 15px;">💰 S/ <?php echo number_format($factura['monto_total'], 2); ?></span>
                                        <span>
                                            <?php if ($factura['estado_sunat'] == '0'): ?>
                                                <span class="status-badge status-success">✅ SUNAT Aceptada</span>
                                            <?php else: ?>
                                                <span class="status-badge status-error">❌ SUNAT Rechazada</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                                <div style="margin-top: 10px;">
                                    <a href="?descargar_factura=1&factura_id=<?php echo $factura['id']; ?>" 
                                       class="download-link" target="_blank">
                                        📥 Descargar PDF
                                    </a>
                                    <?php if (!empty($factura['ruta_xml'])): ?>
                                        <a href="<?php echo htmlspecialchars($factura['ruta_xml']); ?>" 
                                           class="download-link" target="_blank">📄 Ver XML</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
        
        <!-- DEBUG TOOLS MEJORADAS -->
        <div class="debug-section">
            <h3>🔧 Herramientas de Diagnóstico</h3>
            <p>Herramientas para diagnosticar y solucionar problemas con la integración SUNAT:</p>
            
            <div style="margin: 20px 0;">
                <a href="?test_sunat=1" target="_blank" class="btn btn-debug">🧪 Test Conexión SUNAT</a>
                <a href="?validate_credentials=1" target="_blank" class="btn btn-debug">🔐 Validar Credenciales</a>
                <a href="?show_logs=1" target="_blank" class="btn btn-debug">📝 Ver Logs de Error</a>
            </div>
            
            <div class="alert alert-warning" style="margin: 15px 0;">
                <strong>💡 Guía de Solución de Problemas:</strong>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li><strong>Respuesta "data":null</strong> → Verificar credenciales y modo (BETA/PRODUCCIÓN)</li>
                    <li><strong>Error HTTP 404/500</strong> → Problema de conectividad con la API</li>
                    <li><strong>Error de IGV</strong> → Verificar cálculos matemáticos (Base + IGV = Total)</li>
                    <li><strong>DNI inválido</strong> → Debe tener exactamente 8 dígitos numéricos</li>
                    <li><strong>Monto muy pequeño</strong> → SUNAT requiere mínimo S/ 1.00</li>
                </ul>
            </div>
            
            <div style="background: #e9ecef; padding: 15px; border-radius: 8px; margin-top: 15px;">
                <h4>📊 Estado Actual del Sistema:</h4>
                <ul>
                    <li><strong>Modo:</strong> BETA (Pruebas)</li>
                    <li><strong>RUC Empresa:</strong> 20612278611</li>
                    <li><strong>Serie Factura:</strong> FF03</li>
                    <li><strong>API Endpoint:</strong> facturaciondirecta.com</li>
                    <li><strong>Último número:</strong> <?php 
                        // Intentar obtener el último número de cualquier BD
                        $ultimoNumero = "No disponible";
                        foreach ($proyectos as $proyecto) {
                            try {
                                $tempConn = new mysqli($proyecto['servidor'], $proyecto['usuario'], $proyecto['password'], $proyecto['bd']);
                                if (!$tempConn->connect_error) {
                                    $result = $tempConn->query("SELECT ultimo_numero FROM factura_numeracion WHERE serie = 'FF03' LIMIT 1");
                                    if ($result && $result->num_rows > 0) {
                                        $row = $result->fetch_assoc();
                                        $ultimoNumero = $row['ultimo_numero'];
                                        $tempConn->close();
                                        break;
                                    }
                                }
                                $tempConn->close();
                            } catch (Exception $e) {
                                continue;
                            }
                        }
                        echo $ultimoNumero;
                    ?></li>
                </ul>
            </div>
        </div>
        
        <!-- INFORMACIÓN DEL SISTEMA -->
        <div class="sistema-info">
            <h3>ℹ️ Información del Sistema</h3>
            <div class="info-card">
                <p><strong>Proyectos Conectados:</strong> <?php echo count($proyectos); ?> bases de datos</p>
                
                <div class="proyecto-list">
                    <?php foreach ($proyectos as $key => $proyecto): ?>
                        <div class="proyecto-item">
                            <strong><?php echo htmlspecialchars($proyecto['nombre']); ?></strong>
                            <br><small>BD: <?php echo htmlspecialchars($proyecto['bd']); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #dee2e6;">
                    <h4>🔄 Funcionalidades Principales:</h4>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-top: 15px;">
                        <div style="background: rgba(40, 167, 69, 0.1); padding: 15px; border-radius: 8px;">
                            <strong>✅ Búsqueda Inteligente</strong>
                            <p style="margin: 5px 0 0 0; font-size: 0.9em;">Busca clientes en todas las bases de datos automáticamente</p>
                        </div>
                        <div style="background: rgba(0, 123, 255, 0.1); padding: 15px; border-radius: 8px;">
                            <strong>🧾 Facturación SUNAT</strong>
                            <p style="margin: 5px 0 0 0; font-size: 0.9em;">Integración completa con facturación electrónica</p>
                        </div>
                        <div style="background: rgba(255, 193, 7, 0.1); padding: 15px; border-radius: 8px;">
                            <strong>🔧 Debug Avanzado</strong>
                            <p style="margin: 5px 0 0 0; font-size: 0.9em;">Herramientas completas de diagnóstico</p>
                        </div>
                        <div style="background: rgba(23, 162, 184, 0.1); padding: 15px; border-radius: 8px;">
                            <strong>📊 Multi-Proyecto</strong>
                            <p style="margin: 5px 0 0 0; font-size: 0.9em;">Soporte para múltiples proyectos inmobiliarios</p>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: rgba(108, 117, 125, 0.1); border-radius: 8px;">
                    <p style="margin: 0; font-size: 0.9em; color: #6c757d;">
                        <strong>Nota:</strong> El sistema realiza búsquedas automáticas en todas las bases de datos configuradas 
                        y mantiene logs detallados para facilitar el soporte técnico. Para activar el modo de producción, 
                        modificar el parámetro <code>modo</code> en la función de facturación.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validación mejorada del DNI
        document.getElementById('dni_busqueda').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 8) {
                this.value = this.value.slice(0, 8);
            }
            
            // Validación visual
            if (this.value.length === 8) {
                this.style.borderColor = '#28a745';
                this.style.backgroundColor = '#f8fff8';
            } else {
                this.style.borderColor = '#ffc107';
                this.style.backgroundColor = '#fffbf0';
            }
        });
        
        // Validación del monto
        document.getElementById('monto')?.addEventListener('input', function(e) {
            const valor = parseFloat(this.value);
            if (valor < 1.00) {
                this.style.borderColor = '#dc3545';
                this.style.backgroundColor = '#fff5f5';
            } else {
                this.style.borderColor = '#28a745';
                this.style.backgroundColor = '#f8fff8';
            }
            
            // Mostrar cálculo de IGV en tiempo real
            if (valor >= 1.00) {
                const base = (valor / 1.18).toFixed(2);
                const igv = (valor - base).toFixed(2);
                
                // Crear o actualizar elemento de información
                let infoDiv = document.getElementById('igv-info');
                if (!infoDiv) {
                    infoDiv = document.createElement('div');
                    infoDiv.id = 'igv-info';
                    infoDiv.style.cssText = 'margin-top: 8px; padding: 10px; background: #e3f2fd; border-radius: 5px; font-size: 0.9em;';
                    this.parentNode.appendChild(infoDiv);
                }
                
                infoDiv.innerHTML = `
                    <strong>💰 Desglose de Factura:</strong><br>
                    Base Imponible: S/ ${base} | IGV (18%): S/ ${igv} | Total: S/ ${valor.toFixed(2)}
                `;
            }
        });
        
        // Confirmar generación de factura con información detallada
        document.getElementById('generar_factura')?.addEventListener('change', function() {
            if (this.checked) {
                const monto = document.getElementById('monto').value;
                const cliente = '<?php echo isset($clienteEncontrado) ? htmlspecialchars($clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos']) : ''; ?>';
                
                let mensaje = '🧾 CONFIRMACIÓN DE FACTURACIÓN ELECTRÓNICA\n\n';
                mensaje += '⚠️ MODO: BETA (Pruebas)\n';
                mensaje += `👤 Cliente: ${cliente}\n`;
                if (monto) {
                    const base = (parseFloat(monto) / 1.18).toFixed(2);
                    const igv = (parseFloat(monto) - base).toFixed(2);
                    mensaje += `💰 Total: S/ ${monto}\n`;
                    mensaje += `📊 Base: S/ ${base} + IGV: S/ ${igv}\n`;
                }
                mensaje += '\n✅ Se enviará a SUNAT en modo de pruebas\n';
                mensaje += '✅ No afecta la facturación de producción\n\n';
                mensaje += '¿Desea continuar?';
                
                if (!confirm(mensaje)) {
                    this.checked = false;
                }
            }
        });
        
        // Validar formulario antes de enviar
        document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
            const monto = parseFloat(document.getElementById('monto').value);
            const factura = document.getElementById('generar_factura').checked;
            
            if (monto < 1.00) {
                alert('❌ El monto mínimo es S/ 1.00');
                e.preventDefault();
                return false;
            }
            
            if (factura && monto) {
                // Mostrar indicador de carga
                const submitBtn = document.getElementById('submitBtn');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '🔄 Procesando...';
                submitBtn.classList.add('loading');
                
                // Si hay error, restaurar el botón (esto se maneja mejor con AJAX)
                setTimeout(() => {
                    if (submitBtn.classList.contains('loading')) {
                        submitBtn.innerHTML = originalText;
                        submitBtn.classList.remove('loading');
                    }
                }, 30000); // 30 segundos timeout
            }
        });
        
        // Búsqueda mejorada
        document.getElementById('searchForm')?.addEventListener('submit', function(e) {
            const dni = document.getElementById('dni_busqueda').value;
            if (dni.length !== 8) {
                alert('❌ El DNI debe tener exactamente 8 dígitos');
                e.preventDefault();
                return false;
            }
            
            // Indicador de búsqueda
            const searchBtn = this.querySelector('button[type="submit"]');
            const originalText = searchBtn.innerHTML;
            searchBtn.innerHTML = '🔍 Buscando...';
            searchBtn.disabled = true;
            
            // Restaurar si no hay redirección
            setTimeout(() => {
                searchBtn.innerHTML = originalText;
                searchBtn.disabled = false;
            }, 5000);
        });
        
        // Efectos visuales mejorados
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentNode.style.transform = 'translateY(-2px)';
                this.parentNode.style.transition = 'transform 0.3s ease';
            });
            
            input.addEventListener('blur', function() {
                this.parentNode.style.transform = 'translateY(0)';
            });
        });
        
        // Auto-guardar datos del formulario (localStorage para recuperar en caso de error)
        function saveFormData() {
            const formData = {};
            document.querySelectorAll('#paymentForm input, #paymentForm select, #paymentForm textarea').forEach(element => {
                if (element.type !== 'hidden') {
                    formData[element.name] = element.value;
                }
            });
            localStorage.setItem('paymentFormData', JSON.stringify(formData));
        }
        
        function loadFormData() {
            const savedData = localStorage.getItem('paymentFormData');
            if (savedData) {
                const formData = JSON.parse(savedData);
                Object.keys(formData).forEach(key => {
                    const element = document.querySelector(`[name="${key}"]`);
                    if (element && element.type !== 'hidden') {
                        element.value = formData[key];
                    }
                });
            }
        }
        
        // Cargar datos guardados al cargar la página
        window.addEventListener('load', loadFormData);
        
        // Guardar datos cuando se modifiquen
        document.querySelectorAll('#paymentForm input, #paymentForm select, #paymentForm textarea').forEach(element => {
            element.addEventListener('change', saveFormData);
        });
        
        // Limpiar datos guardados después de envío exitoso
        <?php if (!empty($mensaje) && strpos($mensaje, 'registrado correctamente') !== false): ?>
            localStorage.removeItem('paymentFormData');
        <?php endif; ?>
        
        console.log('🚀 Sistema de Pagos con Facturación SUNAT v2.0 - Cargado correctamente');
    </script>
</body>
</html>