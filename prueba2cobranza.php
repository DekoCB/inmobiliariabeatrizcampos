<?php
require_once 'verificar_permisos.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Configuración de la conexión a la base de datos
$servername = "localhost";
$username = "u188616411_prueba2";
$password = "Prueba2_2025@";
$dbname = "u188616411_prueba2";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset
$conn->set_charset("utf8");

// PRG: Recuperar mensaje de pago de la sesión (para evitar duplicación al recargar)
$_pago_flash = '';
if (isset($_SESSION['pago_registrado_msg'])) {
    $_pago_flash = $_SESSION['pago_registrado_msg'];
    unset($_SESSION['pago_registrado_msg']);
}

// IMPORTANTE: Inicializar tablas de facturación ANTES de usarlas
if (!crearTablasFacturacion($conn)) {
    error_log("Error crítico: No se pudieron crear las tablas de facturación");
}

// ==================== FUNCIONES DE FACTURACIÓN SUNAT ====================

function crearTablasFacturacion($conn) {
    try {
        // Crear tabla de numeración de comprobantes
        $sqlNumeracion = "CREATE TABLE IF NOT EXISTS comprobantes_numeracion (
            id INT AUTO_INCREMENT PRIMARY KEY,
            serie VARCHAR(10) NOT NULL,
            tipo_comprobante VARCHAR(20) NOT NULL,
            ultimo_numero INT NOT NULL DEFAULT 0,
            fecha_ultimo TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_serie (serie, tipo_comprobante)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$conn->query($sqlNumeracion)) {
            error_log("Error creando tabla comprobantes_numeracion: " . $conn->error);
        }
        
        // Crear tabla de comprobantes electrónicos (basada en tu estructura actual)
        $sqlComprobantes = "CREATE TABLE IF NOT EXISTS comprobantes_electronicos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT NOT NULL,
            pago_id INT DEFAULT NULL,
            tipo_comprobante ENUM('boleta', 'factura') NOT NULL,
            serie VARCHAR(10) NOT NULL,
            numero VARCHAR(20) NOT NULL,
            fecha_emision DATE NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            igv DECIMAL(10,2) NOT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            concepto TEXT,
            xml_generado LONGTEXT,
            xml_firmado LONGTEXT,
            estado_sunat ENUM('pendiente', 'enviado', 'aceptado', 'rechazado') DEFAULT 'pendiente',
            hash_cpe VARCHAR(255),
            cdr_sunat LONGTEXT,
            codigo_error VARCHAR(50),
            mensaje_error TEXT,
            fecha_envio_sunat TIMESTAMP NULL,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            -- Columnas adicionales para compatibilidad con el código actual
            cliente_dni VARCHAR(20),
            cliente_nombres VARCHAR(200),
            numero_comprobante VARCHAR(30) NOT NULL UNIQUE,
            correlativo VARCHAR(10) NOT NULL,
            monto_base DECIMAL(10,2) NOT NULL,
            monto_igv DECIMAL(10,2) NOT NULL,
            monto_total DECIMAL(10,2) NOT NULL,
            moneda VARCHAR(3) DEFAULT 'PEN',
            estado_comprobante VARCHAR(20) DEFAULT 'ACTIVO',
            codigo_respuesta_sunat VARCHAR(10),
            descripcion_respuesta_sunat TEXT,
            codigo_hash VARCHAR(255),
            ruta_xml TEXT,
            ruta_cdr TEXT,
            ruta_pdf TEXT,
            xml_base64 LONGTEXT,
            cdr_base64 LONGTEXT,
            usuario_emision VARCHAR(100),
            
            INDEX idx_cliente_id (cliente_id),
            INDEX idx_cliente_dni (cliente_dni),
            INDEX idx_pago_id (pago_id),
            INDEX idx_tipo_comprobante (tipo_comprobante),
            INDEX idx_estado_comprobante (estado_comprobante),
            INDEX idx_fecha_emision (fecha_emision)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$conn->query($sqlComprobantes)) {
            error_log("Error creando tabla comprobantes_electronicos: " . $conn->error);
            return false;
        }
        
        // Verificar y crear tabla clientes si no existe
        $checkClientes = $conn->query("SHOW TABLES LIKE 'clientes'");
        if ($checkClientes->num_rows == 0) {
            $sqlClientes = "CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombres VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100) NOT NULL,
                dni VARCHAR(20) UNIQUE NOT NULL,
                telefono VARCHAR(20),
                email VARCHAR(100),
                direccion TEXT,
                manzana VARCHAR(10) NOT NULL,
                lote VARCHAR(10) NOT NULL,
                precio_lote DECIMAL(10,2) NOT NULL,
                total_pagado DECIMAL(10,2) DEFAULT 0.00,
                precio_restante DECIMAL(10,2),
                estado VARCHAR(50) DEFAULT 'activo',
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                cuota_mensual DECIMAL(10,2) DEFAULT 0,
                numero_cuotas INT DEFAULT 0,
                asesor VARCHAR(100),
                INDEX idx_dni (dni),
                INDEX idx_manzana_lote (manzana, lote)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $conn->query($sqlClientes);
        }
        
        // Verificar y crear tabla pagos si no existe
        $checkPagos = $conn->query("SHOW TABLES LIKE 'pagos'");
        if ($checkPagos->num_rows == 0) {
            $sqlPagos = "CREATE TABLE IF NOT EXISTS pagos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_dni VARCHAR(20) NOT NULL,
                cliente_lote_id INT NOT NULL,
                fecha_pago DATE NOT NULL,
                fecha_inicio DATE,
                fecha_final DATE,
                monto DECIMAL(10,2) NOT NULL,
                estado VARCHAR(20) NOT NULL,
                notas TEXT,
                comprobante_id INT DEFAULT NULL,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                es_pago_inicial TINYINT(1) DEFAULT 0,
                es_reserva TINYINT(1) DEFAULT 0,
                INDEX idx_cliente_dni (cliente_dni),
                INDEX idx_cliente_lote_id (cliente_lote_id),
                INDEX idx_comprobante_id (comprobante_id),
                INDEX idx_fecha_pago (fecha_pago)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            $conn->query($sqlPagos);
        }
        
        // Agregar columna comprobante_id a la tabla pagos si no existe
        $checkColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'comprobante_id'");
        if ($checkColumn->num_rows == 0) {
            $conn->query("ALTER TABLE pagos ADD COLUMN comprobante_id INT DEFAULT NULL");
            $conn->query("ALTER TABLE pagos ADD INDEX idx_comprobante_id (comprobante_id)");
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error en crearTablasFacturacion: " . $e->getMessage());
        return false;
    }
}

function obtenerSiguienteNumero($conn, $serie, $tipoComprobante) {
    $check = $conn->prepare("SELECT ultimo_numero FROM comprobantes_numeracion WHERE serie = ? AND tipo_comprobante = ?");
    $check->bind_param("ss", $serie, $tipoComprobante);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows == 0) {
        $insert = $conn->prepare("INSERT INTO comprobantes_numeracion (serie, tipo_comprobante, ultimo_numero) VALUES (?, ?, 0)");
        $insert->bind_param("ss", $serie, $tipoComprobante);
        $insert->execute();
        $insert->close();
    }
    $check->close();
    
    $update = $conn->prepare("UPDATE comprobantes_numeracion SET ultimo_numero = ultimo_numero + 1 WHERE serie = ? AND tipo_comprobante = ?");
    $update->bind_param("ss", $serie, $tipoComprobante);
    $update->execute();
    $update->close();
    
    $select = $conn->prepare("SELECT ultimo_numero FROM comprobantes_numeracion WHERE serie = ? AND tipo_comprobante = ?");
    $select->bind_param("ss", $serie, $tipoComprobante);
    $select->execute();
    $result = $select->get_result();
    $row = $result->fetch_assoc();
    $select->close();
    
    return $row['ultimo_numero'];
}

function emitirComprobante($clienteData, $monto, $tipoComprobante, $conn, $pagoId = null, $usuario = 'SISTEMA') {
    try {
        if ($monto < 1.00) {
            return ['success' => false, 'error' => 'El monto mínimo es S/ 1.00'];
        }
        
        $dni = preg_replace('/[^0-9]/', '', trim($clienteData['dni']));
        
        if ($tipoComprobante == 'FACTURA' && strlen($dni) != 11) {
            return ['success' => false, 'error' => 'Las facturas requieren RUC (11 dígitos)'];
        }
        
        if ($tipoComprobante == 'BOLETA' && strlen($dni) != 8 && strlen($dni) != 11) {
            return ['success' => false, 'error' => 'Las boletas requieren DNI (8 dígitos) o RUC (11 dígitos)'];
        }
        
        // Determinar serie según tipo de documento
        $serie = $tipoComprobante == 'FACTURA' ? 'FF01' : 'BB01';
        
        $numeroCorrelativo = obtenerSiguienteNumero($conn, $serie, $tipoComprobante);
        if (!$numeroCorrelativo) {
            return ['success' => false, 'error' => 'Error al obtener numeración'];
        }
        
        $numeroComprobante = $serie . '-' . str_pad($numeroCorrelativo, 8, '0', STR_PAD_LEFT);
        
        $montoTotal = floatval($monto);
        $baseImponible = round($montoTotal / 1.18, 2);
        $igv = round($montoTotal - $baseImponible, 2);
        
        if (abs(($baseImponible + $igv) - $montoTotal) > 0.01) {
            $igv = $montoTotal - $baseImponible;
        }
        
        $datosComprobante = [
    "empresa" => [
        "ruc" => "20612278611",
        "razon_social" => "LEONGRUP S.A.C.",
        "nombre_comercial" => "LEON INMOBILIARIA",
        "domicilio_fiscal" => "BAR. BARRIO LA LIBERTAD - PARAJE HUERTA 01",
        "ubigeo" => "120104",
        "distrito" => "SICAYA",
        "provincia" => "HUANCAYO",
        "departamento" => "JUNIN",
        "modo" => "1",
        "usu_secundario_produccion_user" => "MODDATOS",
        "usu_secundario_produccion_password" => "MODDATOS"
    ],
    "cliente" => [
        "razon_social_nombres" => trim($clienteData['nombres'] . ' ' . $clienteData['apellidos']),
        "numero_documento" => $dni,
        "codigo_tipo_entidad" => strlen($dni) == 8 ? "1" : "6",
        "cliente_direccion" => isset($clienteData['direccion']) && !empty($clienteData['direccion']) 
            ? trim($clienteData['direccion']) 
            : "Huancayo, Junín, Perú"
    ],
    // AGREGAR CAMPOS REQUERIDOS EN NIVEL SUPERIOR
    "tipo_documento_codigo" => $tipoComprobante == 'FACTURA' ? "01" : "03",
    "serie" => $serie,
    "numero" => str_pad($numeroCorrelativo, 8, '0', STR_PAD_LEFT),
    "fecha_emision" => date('Y-m-d'),
    "hora_emision" => date('H:i:s'),
    "moneda_id" => "1",
    "total_gravada" => number_format($baseImponible, 2, '.', ''),
    "total_igv" => number_format($igv, 2, '.', ''),
    "total" => number_format($montoTotal, 2, '.', ''),
    "venta" => [
        "serie" => $serie,
        "numero" => str_pad($numeroCorrelativo, 8, '0', STR_PAD_LEFT),
        "fecha_emision" => date('Y-m-d'),
        "hora_emision" => date('H:i:s'),
        "fecha_vencimiento" => date('Y-m-d'),
        "moneda_id" => "1",
        "forma_pago_id" => "1",
        "total_gravada" => number_format($baseImponible, 2, '.', ''),
        "total_igv" => number_format($igv, 2, '.', ''),
        "total_exonerada" => "0.00",
        "total_inafecta" => "0.00",
        "total_gratuita" => "0.00",
        "total_otros_cargos" => "0.00",
        "total" => number_format($montoTotal, 2, '.', ''),
        "tipo_documento_codigo" => $tipoComprobante == 'FACTURA' ? "01" : "03",
        "nota" => "Pago cuota mensual - Lote " . (isset($clienteData['manzana']) ? $clienteData['manzana'] . '-' . $clienteData['lote'] : 'N/A')
    ],
    "items" => [
        [
            "producto" => "CUOTA MENSUAL - LOTE " . (isset($clienteData['lote']) ? $clienteData['manzana'] . '-' . $clienteData['lote'] : 'N/A'),
            "cantidad" => "1.00",
            "precio_base" => number_format($baseImponible, 2, '.', ''),
            "codigo_sunat" => "84111506",
            "codigo_producto" => "LOTE-" . $clienteData['id'],
            "codigo_unidad" => "ZZ",
            "tipo_igv_codigo" => "10",
            "precio_total" => number_format($baseImponible, 2, '.', ''),
            "igv" => number_format($igv, 2, '.', ''),
            "total_item" => number_format($montoTotal, 2, '.', '')
        ]
    ]
];
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => 'https://facturaciondirecta.com/API_SUNAT/post.php',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($datosComprobante),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);
        
        if ($curlError) {
            return ['success' => false, 'error' => 'Error cURL: ' . $curlError];
        }
        
        if ($httpCode !== 200) {
            return ['success' => false, 'error' => 'Error HTTP ' . $httpCode . '. Respuesta: ' . substr($response, 0, 500)];
        }
        
        if (empty($response)) {
            return ['success' => false, 'error' => 'La API no devolvió ninguna respuesta'];
        }
        
        $responseData = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['success' => false, 'error' => 'Error JSON: ' . json_last_error_msg() . '. Respuesta: ' . substr($response, 0, 200)];
        }
        
        // Verificar diferentes estructuras de respuesta posibles
        if (!is_array($responseData)) {
            return ['success' => false, 'error' => 'La respuesta no es un array JSON válido. Respuesta: ' . substr($response, 0, 200)];
        }
        
        // Manejar diferentes formatos de respuesta
        $codigoSunat = null;
        $descripcionSunat = '';
        $datosRespuesta = null;
        
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            $dataContent = $responseData['data'];
            
            if (isset($dataContent['respuesta_sunat_codigo'])) {
                $codigoSunat = $dataContent['respuesta_sunat_codigo'];
                $descripcionSunat = isset($dataContent['respuesta_sunat_descripcion']) ? $dataContent['respuesta_sunat_descripcion'] : '';
                $datosRespuesta = $dataContent;
            }
        } elseif (isset($responseData['respuesta_sunat_codigo'])) {
            $codigoSunat = $responseData['respuesta_sunat_codigo'];
            $descripcionSunat = isset($responseData['respuesta_sunat_descripcion']) ? $responseData['respuesta_sunat_descripcion'] : '';
            $datosRespuesta = $responseData;
        } else {
            // Asumir éxito si la estructura es diferente pero válida
            $codigoSunat = '0';
            $descripcionSunat = 'Comprobante procesado correctamente';
            $datosRespuesta = $responseData;
        }
        
        if ($codigoSunat === null) {
            return ['success' => false, 'error' => 'No se pudo determinar el estado de la respuesta SUNAT'];
        }
        
        // Preparar datos para insertar en BD
        $stmt = $conn->prepare("INSERT INTO comprobantes_electronicos 
    (cliente_id, cliente_dni, cliente_nombres, tipo_comprobante, numero_comprobante, 
    serie, correlativo, fecha_emision, monto_base, monto_igv, monto_total, 
    estado_sunat, estado_comprobante, codigo_respuesta_sunat, descripcion_respuesta_sunat,
    codigo_hash, ruta_xml, ruta_cdr, ruta_pdf, xml_base64, cdr_base64, pago_id, usuario_emision) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $clienteNombres = $clienteData['nombres'] . ' ' . $clienteData['apellidos'];
        $estadoComprobante = ($codigoSunat == "0" || $codigoSunat === 0) ? 'ACTIVO' : 'RECHAZADO';
        $estadoSunat = $codigoSunat;
        $codigoHash = isset($datosRespuesta['codigo_hash']) ? $datosRespuesta['codigo_hash'] : '';
        $rutaXml = isset($datosRespuesta['ruta_xml']) ? $datosRespuesta['ruta_xml'] : '';
        $rutaCdr = isset($datosRespuesta['ruta_cdr']) ? $datosRespuesta['ruta_cdr'] : '';
        $rutaPdf = isset($datosRespuesta['ruta_pdf']) ? $datosRespuesta['ruta_pdf'] : '';
        $xmlBase64 = isset($datosRespuesta['xml_base_64']) ? $datosRespuesta['xml_base_64'] : '';
        $cdrBase64 = isset($datosRespuesta['cdr_base_64']) ? $datosRespuesta['cdr_base_64'] : '';
        $fechaEmision = date('Y-m-d');
        $correlativoStr = str_pad($numeroCorrelativo, 8, '0', STR_PAD_LEFT);
        
        $stmt->bind_param("issssssdddsssssssssssis",
            $clienteData['id'], $dni, $clienteNombres, $tipoComprobante, $numeroComprobante,
            $serie, $correlativoStr, $fechaEmision, $baseImponible, $igv, $montoTotal,
            $estadoSunat, $estadoComprobante, $codigoSunat, $descripcionSunat,
            $codigoHash, $rutaXml, $rutaCdr, $rutaPdf, $xmlBase64, $cdrBase64, $pagoId, $usuario
        );
        
        if (!$stmt->execute()) {
            return ['success' => false, 'error' => 'Error al guardar comprobante en base de datos: ' . $stmt->error];
        }
        
        $comprobanteId = $conn->insert_id;
        $stmt->close();
        
        // Actualizar el pago con el ID del comprobante
        if ($pagoId) {
            $updatePago = $conn->prepare("UPDATE pagos SET comprobante_id = ? WHERE id = ?");
            $updatePago->bind_param("ii", $comprobanteId, $pagoId);
            $updatePago->execute();
            $updatePago->close();
        }
        
        if ($codigoSunat == "0" || $codigoSunat === 0) {
            return [
                'success' => true,
                'data' => $datosRespuesta,
                'comprobante_id' => $comprobanteId,
                'numero_comprobante' => $numeroComprobante,
                'tipo' => $tipoComprobante,
                'descripcion' => $descripcionSunat
            ];
        } else {
            return [
                'success' => false,
                'error' => 'SUNAT rechazó: ' . $descripcionSunat . ' (Código: ' . $codigoSunat . ')',
                'comprobante_guardado' => true
            ];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Excepción: ' . $e->getMessage()];
    }
}

function formatearMonto($valor, $decimales = 2) {
    if ($valor === null || $valor === '' || !is_numeric($valor)) {
        return number_format(0, $decimales);
    }
    return number_format(floatval($valor), $decimales);
}

function generarCronograma($clienteDni, $numeroCuotas, $montoTotal, $fechaInicio, $clienteLotelId, $conn) {
    // Eliminar cronograma usando AMBOS filtros
    $eliminarCronograma = $conn->prepare("DELETE FROM cronograma_pagos WHERE cliente_dni = ? AND cliente_lote_id = ?");
    $eliminarCronograma->bind_param("si", $clienteDni, $clienteLotelId);
    $eliminarCronograma->execute();
    $eliminarCronograma->close();
    
    // Obtener datos del cliente para cálculo preciso
    $stmtCliente = $conn->prepare("SELECT precio_lote, cuota_mensual FROM clientes WHERE id = ?");
    $stmtCliente->bind_param("i", $clienteLotelId);
    $stmtCliente->execute();
    $clienteInfo = $stmtCliente->get_result()->fetch_assoc();
    $stmtCliente->close();
    
    // Obtener todos los pagos previos
    $pagosAnteriores = obtenerTotalPagadoPorCliente($clienteLotelId, $conn);
    
    // Calcular monto para cronograma considerando reservas como parte del pago inicial
    $pagoInicialTotal = $pagosAnteriores['total_reserva'] + $pagosAnteriores['total_inicial'];
    $montoParaCronograma = $clienteInfo['precio_lote'] - $pagoInicialTotal;
    
    // Usar la cuota mensual del cliente
    $montoPorCuota = floatval($clienteInfo['cuota_mensual']);
    
    if ($montoPorCuota <= 0) {
        $montoPorCuota = round($montoParaCronograma / $numeroCuotas, 2);
    }
    
    // Insertar las cuotas en el cronograma
    $fechaActual = new DateTime($fechaInicio);
    
    for ($i = 1; $i <= $numeroCuotas; $i++) {
        if ($i > 1) {
            $fechaActual->modify('+1 month');
        }
        
        $fechaVencimiento = $fechaActual->format('Y-m-d');
        $montoCuotaActual = $montoPorCuota;
        
        $insertarCuota = $conn->prepare("INSERT INTO cronograma_pagos (cliente_dni, fecha_vencimiento, numero_cuota, monto, estado, cliente_lote_id) VALUES (?, ?, ?, ?, 'pendiente', ?)");
        $insertarCuota->bind_param("ssidi", $clienteDni, $fechaVencimiento, $i, $montoCuotaActual, $clienteLotelId);
        $insertarCuota->execute();
        $insertarCuota->close();
    }
    
    return true;
}

function determinarEstadoCliente($cliente, $conn) {
    $precio_lote = floatval($cliente['precio_lote']);
    $total_pagado = floatval($cliente['total_pagado']);
    
    if ($total_pagado >= $precio_lote) {
        return 'pagado';
    }
    
    $estado_actual = strtolower(trim($cliente['estado']));
    $estados_validos = ['financiamiento', 'financiado', 'reservado', 'pagado', 'contado'];
    
    if (in_array($estado_actual, $estados_validos)) {
        if ($estado_actual == 'financiado') {
            return 'financiamiento';
        }
        if ($estado_actual == 'contado') {
            return 'pagado';
        }
        return $estado_actual;
    }
    
    $stmtPagos = $conn->prepare("
        SELECT COUNT(*) as total_pagos,
               MAX(CASE WHEN es_pago_inicial = 1 THEN 1 ELSE 0 END) as tiene_financiamiento,
               MAX(CASE WHEN es_reserva = 1 THEN 1 ELSE 0 END) as tiene_reserva,
               MAX(CASE WHEN estado = 'contado' THEN 1 ELSE 0 END) as tiene_contado
        FROM pagos 
        WHERE cliente_lote_id = ?
    ");
    
    $stmtPagos->bind_param("i", $cliente['id']);
    $stmtPagos->execute();
    $resultPagos = $stmtPagos->get_result();
    $infoPagos = $resultPagos->fetch_assoc();
    $stmtPagos->close();
    
    $total_pagos = intval($infoPagos['total_pagos']);
    
    if ($total_pagos == 0) {
        return 'sin_pagos';
    }
    
    if ($infoPagos['tiene_contado']) {
        return 'pagado';
    } elseif ($infoPagos['tiene_financiamiento']) {
        return 'financiamiento';
    } elseif ($infoPagos['tiene_reserva']) {
        return 'reservado';
    }
    
    return 'pendiente';
}

function obtenerTotalPagadoPorCliente($clienteLotelId, $conn) {
    $stmtTotalPagado = $conn->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN es_reserva = 1 THEN monto ELSE 0 END), 0) as total_reserva,
            COALESCE(SUM(CASE WHEN es_pago_inicial = 1 THEN monto ELSE 0 END), 0) as total_inicial,
            COALESCE(SUM(CASE WHEN es_reserva = 0 AND es_pago_inicial = 0 THEN monto ELSE 0 END), 0) as total_cuotas
        FROM pagos 
        WHERE cliente_lote_id = ?
    ");
    
    $stmtTotalPagado->bind_param("i", $clienteLotelId);
    $stmtTotalPagado->execute();
    $resultado = $stmtTotalPagado->get_result();
    $totales = $resultado->fetch_assoc();
    $stmtTotalPagado->close();
    
    return [
        'total_reserva' => floatval($totales['total_reserva']),
        'total_inicial' => floatval($totales['total_inicial']),
        'total_cuotas' => floatval($totales['total_cuotas']),
        'total_pagado' => floatval($totales['total_reserva']) + floatval($totales['total_inicial']) + floatval($totales['total_cuotas'])
    ];
}

// Inicializar variables
$mensaje = "";
$error = "";
$mostrarFormulario = false;
$clienteEncontrado = null;
$pagoRegistrado = false;
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'registro';
$multipleLotes = [];
$mostrarSelectorLotes = false;

// Verificar si las tablas existen
$tableClientes = $conn->query("SHOW TABLES LIKE 'clientes'");
$tablePagos = $conn->query("SHOW TABLES LIKE 'pagos'");

if ($tableClientes->num_rows == 0) {
    $error = "La tabla 'clientes' no existe en la base de datos.";
}

// IMPORTANTE: Inicializar tablas de facturación ANTES de usarlas
crearTablasFacturacion($conn);

// Verificar y crear campos adicionales necesarios
if ($tableClientes->num_rows > 0) {
    $checkColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'precio_restante'");
    if ($checkColumn->num_rows == 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN precio_restante DECIMAL(10,2) DEFAULT NULL");
        $conn->query("UPDATE clientes SET precio_restante = precio_lote");
        $conn->query("ALTER TABLE pagos ADD COLUMN cliente_lote_id INT DEFAULT NULL");
        $conn->query("ALTER TABLE pagos ADD INDEX (cliente_lote_id)");
    }
    
    $checkTotalPagadoColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'total_pagado'");
    if ($checkTotalPagadoColumn->num_rows == 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN total_pagado DECIMAL(10,2) DEFAULT 0");
    }
    
    $checkCuotaColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'cuota_mensual'");
    if ($checkCuotaColumn->num_rows == 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN cuota_mensual DECIMAL(10,2) DEFAULT 0");
    }
    
    $checkNumCuotasColumn = $conn->query("SHOW COLUMNS FROM clientes LIKE 'numero_cuotas'");
    if ($checkNumCuotasColumn->num_rows == 0) {
        $conn->query("ALTER TABLE clientes ADD COLUMN numero_cuotas INT DEFAULT 0");
    }
    
    // Verificar y agregar columna comprobante_id a pagos si no existe
    $checkComprobanteIdColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'comprobante_id'");
    if ($checkComprobanteIdColumn->num_rows == 0) {
        $conn->query("ALTER TABLE pagos ADD COLUMN comprobante_id INT DEFAULT NULL");
        $conn->query("ALTER TABLE pagos ADD INDEX (comprobante_id)");
    }
}

// Crear tabla de cronograma si no existe
$tableCronograma = $conn->query("SHOW TABLES LIKE 'cronograma_pagos'");
if ($tableCronograma->num_rows == 0) {
    $sqlCrearTablaCronograma = "CREATE TABLE cronograma_pagos (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        cliente_dni VARCHAR(20) NOT NULL,
        fecha_vencimiento DATE NOT NULL,
        numero_cuota INT NOT NULL,
        monto DECIMAL(10,2) NOT NULL,
        estado VARCHAR(50) DEFAULT 'pendiente',
        cliente_lote_id INT DEFAULT NULL,
        INDEX (cliente_dni),
        INDEX (cliente_lote_id)
    )";
    $conn->query($sqlCrearTablaCronograma);
}

// ==================== PROCESAMIENTO DE BÚSQUEDA DE CLIENTE ====================

if (isset($_POST['buscar_dni'])) {
    $dni_busqueda = mysqli_real_escape_string($conn, trim($_POST['dni_busqueda']));
    
    if (empty($dni_busqueda)) {
        $error = "Por favor ingrese un DNI para buscar.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE dni = ?");
        
        if ($stmt === false) {
            $error = "Error al preparar la consulta: " . $conn->error;
        } else {
            $stmt->bind_param("s", $dni_busqueda);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $lotesCliente = [];
                while($row = $resultado->fetch_assoc()) {
                    $lotesCliente[] = $row;
                }
                
                if (count($lotesCliente) > 1) {
                    $clienteEncontrado = null;
                    $mostrarFormulario = false;
                    $mostrarSelectorLotes = true;
                    $multipleLotes = $lotesCliente;
                } else {
                    $clienteEncontrado = $lotesCliente[0];
                    $mostrarFormulario = true;
                    $mostrarSelectorLotes = false;
                }
            } else {
                $error = "No se encontró ningún cliente con el DNI: " . $dni_busqueda;
            }
            
            $stmt->close();
        }
        
        $activeTab = 'registro';
    }
}

// Manejar selección de lote específico
if (isset($_POST['seleccionar_lote']) && isset($_POST['cliente_id'])) {
    $cliente_id = intval($_POST['cliente_id']);
    
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
    
    if ($stmt === false) {
        $error = "Error al preparar la consulta: " . $conn->error;
    } else {
        $stmt->bind_param("i", $cliente_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $clienteEncontrado = $resultado->fetch_assoc();
            $mostrarFormulario = true;
            $mostrarSelectorLotes = false;
            
            $checkCronograma = $conn->prepare("SELECT COUNT(*) as total FROM cronograma_pagos WHERE cliente_dni = ? AND cliente_lote_id = ?");
            $checkCronograma->bind_param("si", $clienteEncontrado['dni'], $cliente_id);
            $checkCronograma->execute();
            $resultCronograma = $checkCronograma->get_result();
            $cronogramaExiste = $resultCronograma->fetch_assoc()['total'] > 0;
            $checkCronograma->close();
            
            if (!$cronogramaExiste && isset($clienteEncontrado['numero_cuotas']) && $clienteEncontrado['numero_cuotas'] > 0) {
                $fechaInicio = date('Y-m-d');
                generarCronograma(
                    $clienteEncontrado['dni'], 
                    $clienteEncontrado['numero_cuotas'], 
                    $clienteEncontrado['precio_restante'], 
                    $fechaInicio, 
                    $cliente_id, 
                    $conn
                );
                $mensaje .= "Cronograma generado para el lote específico. ";
            }
        } else {
            $error = "No se encontró el cliente seleccionado.";
        }
        
        $stmt->close();
    }
    
    $activeTab = 'registro';
}

// ==================== PROCESAMIENTO DE COBRANZA CON FACTURACIÓN ====================

if (isset($_POST['registrar_pago'])) {
    $cliente_dni = mysqli_real_escape_string($conn, $_POST['cliente_dni']);
    $cliente_lote_id = isset($_POST['cliente_lote_id']) ? intval($_POST['cliente_lote_id']) : 0;
    $fecha_pago = mysqli_real_escape_string($conn, $_POST['fecha_pago']);
    
    $fecha_inicio = $fecha_pago;
    $fecha_obj = new DateTime($fecha_pago);
    $fecha_obj->modify('+1 month');
    $fecha_final = $fecha_obj->format('Y-m-d');
    
    $monto = isset($_POST['monto']) ? floatval($_POST['monto']) : 0;
    $estado_pago = mysqli_real_escape_string($conn, $_POST['estado']);
    $pago_inicial = isset($_POST['pago_inicial']) ? floatval($_POST['pago_inicial']) : 0;
    $monto_reserva = isset($_POST['monto_reserva']) ? floatval($_POST['monto_reserva']) : 0;
    $numero_cuotas = isset($_POST['numero_cuotas']) ? intval($_POST['numero_cuotas']) : 12;
        $tasa_interes_post  = isset($_POST['tasa_interes']) ? floatval($_POST['tasa_interes']) : null;
        $plazo_meses_post   = isset($_POST['plazo_meses'])  ? intval($_POST['plazo_meses'])   : null;
    
    // Verificar si se debe emitir comprobante
    $emitir_comprobante = isset($_POST['emitir_comprobante']) && $_POST['emitir_comprobante'] == '1';
    $tipo_comprobante = isset($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : 'BOLETA';
    
    $permitir_monto_cero = ($estado_pago == "contado" || 
                           ($estado_pago == "financiado" && $pago_inicial > 0) || 
                           ($estado_pago == "reservado" && $monto_reserva > 0));
    
    if ($monto <= 0 && !$permitir_monto_cero) {
        $error = "Por favor ingrese un monto válido mayor a cero.";
    } else {
        $notas = isset($_POST['notas']) ? mysqli_real_escape_string($conn, $_POST['notas']) : '';
        
        // Obtener datos del cliente
        if ($cliente_lote_id > 0) {
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
            $checkCliente->bind_param("i", $cliente_lote_id);
        } else {
            $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE dni = ? LIMIT 1");
            $checkCliente->bind_param("s", $cliente_dni);
        }
        
        $checkCliente->execute();
        $resultadoCliente = $checkCliente->get_result();
        
        if ($resultadoCliente->num_rows == 0) {
            $error = "No se encontró el lote seleccionado.";
            $checkCliente->close();
        } else {
            $clienteData = $resultadoCliente->fetch_assoc();
            $cliente_dni = $clienteData['dni'];
            $cliente_lote_id = $clienteData['id'];
            
            // Variables para el registro del pago
            $es_pago_inicial = 0;
            $es_reserva = 0;
            $montoEfectivo = $monto;
            $estado_pago_final = $estado_pago;
            $estadoClienteNuevo = $estado_pago;
            
            $nuevaCuotaMensual = $clienteData['cuota_mensual'];
            $actualizarCuotaMensual = false;
            
            switch ($estado_pago) {
                case "financiado":
                    $estadoClienteNuevo = "financiamiento";
                    $pagosAnteriores = obtenerTotalPagadoPorCliente($cliente_lote_id, $conn);
                    $pagosPreviosReserva = $pagosAnteriores['total_reserva'];
                    $pagosPreviosIniciales = $pagosAnteriores['total_inicial'];
                    
                    if ($pago_inicial > 0) {
                        $pagoInicialTotal = $pago_inicial + $pagosPreviosReserva + $pagosPreviosIniciales;
                        $notas = "Pago inicial: S/. " . number_format($pago_inicial, 2);
                        
                        if ($pagosPreviosReserva > 0) {
                            $notas .= " (incluye reserva previa: S/. " . number_format($pagosPreviosReserva, 2) . ")";
                        }
                        
                        $notas .= ". " . $notas;
                        $es_pago_inicial = 1;
                        $montoEfectivo = $pago_inicial;
                        
                        $montoRestante = $clienteData['precio_lote'] - $pagoInicialTotal;
                        $nuevaCuotaMensual = round($montoRestante / $numero_cuotas, 2);
                    } else {
                        if ($pagosPreviosReserva > 0) {
                            $pagoInicialTotal = $pagosPreviosReserva + $pagosPreviosIniciales;
                            $montoRestante = $clienteData['precio_lote'] - $pagoInicialTotal;
                            $cuotaSugerida = round($montoRestante / $numero_cuotas, 2);
                            
                            if ($monto > 0 && $monto != $cuotaSugerida) {
                                $nuevaCuotaMensual = $monto;
                                $notas = "Cambio a financiamiento. Cuota manual: S/. " . number_format($monto, 2);
                            } else {
                                $nuevaCuotaMensual = $cuotaSugerida;
                                $notas = "Cambio a financiamiento. Cuota automática: S/. " . number_format($cuotaSugerida, 2);
                            }
                            
                            $montoEfectivo = 0;
                        } else {
                            $notas = "Cambio a modalidad financiamiento. Cuota: S/. " . number_format($monto, 2) . ". ";
                            $montoEfectivo = 0;
                            $nuevaCuotaMensual = $monto;
                        }
                    }
                    $actualizarCuotaMensual = true;
                    break;
                    
                case "reservado":
                    if ($monto_reserva > 0) {
                        $notas = "Monto de reserva: S/. " . number_format($monto_reserva, 2) . ". " . $notas;
                        $es_reserva = 1;
                        $montoEfectivo = $monto_reserva;
                        $monto = $monto_reserva;
                        $estadoClienteNuevo = "reservado";
                        $nuevaCuotaMensual = 0;
                        $actualizarCuotaMensual = true;
                    }
                    break;
                    
                case "contado":
                    $notas = "Pago al contado. " . $notas;
                    $estado_pago_final = "pagado";
                    $estadoClienteNuevo = "pagado";
                    $montoEfectivo = ($monto == 0) ? $clienteData['precio_lote'] : $monto;
                    $monto = $montoEfectivo;
                    $nuevaCuotaMensual = $clienteData['precio_lote'];
                    $actualizarCuotaMensual = true;
                    break;
                    
                case "ajuste_cuota":
                    $estadoClienteNuevo = $clienteData['estado'];
                    $notas = "Ajuste de cuota mensual de S/. " . number_format($clienteData['cuota_mensual'], 2) . " a S/. " . number_format($monto, 2) . ". " . $notas;
                    $montoEfectivo = 0;
                    $nuevaCuotaMensual = $monto;
                    $actualizarCuotaMensual = true;
                    $regenerarCronograma = true;
                    break;
                    
                case "pagado":
                    $estadoClienteNuevo = "financiamiento";
                    $nuevaCuotaMensual = $clienteData['cuota_mensual'];
                    $actualizarCuotaMensual = false;
                    $montoEfectivo = $monto;
                    break;
                    case "amortizacion":
                        // Abono a capital: reduce la deuda restante directamente
                        $estadoClienteNuevo = $clienteData['estado'] ?: "financiamiento";
                        $deuda_actual = $clienteData['precio_lote'] - $clienteData['total_pagado'];
                        $deuda_restante = max(0, $deuda_actual - $monto);
                        $notas = "Amortización: S/. " . number_format($monto, 2) .
                                 " | Deuda anterior: S/. " . number_format($deuda_actual, 2) .
                                 " | Saldo restante: S/. " . number_format($deuda_restante, 2) .
                                 ($notas ? ". " . $notas : "");
                        $montoEfectivo = $monto;
                        $nuevaCuotaMensual = $clienteData['cuota_mensual'];
                        $actualizarCuotaMensual = false;
                        error_log("DEBUG - Amortización: monto=$monto, deuda_anterior=$deuda_actual, saldo_restante=$deuda_restante");
                        break;
            }
            
            // Calcular nuevos totales
            $nuevoTotalPagado = $clienteData['total_pagado'] + $montoEfectivo;
            $nuevoRestante = max(0, $clienteData['precio_lote'] - $nuevoTotalPagado);
            
            if ($nuevoTotalPagado >= $clienteData['precio_lote']) {
                $estadoClienteNuevo = 'pagado';
                $nuevaCuotaMensual = $clienteData['precio_lote'];
                $actualizarCuotaMensual = true;
            }
            
            // ACTUALIZAR CLIENTE
            // Guardar tasa/plazo si vienen del formulario de financiado
                if ($tasa_interes_post !== null && $estado_pago === 'financiado') {
                    $conn->query("UPDATE clientes SET tasa_interes = $tasa_interes_post, plazo_meses = " . ($plazo_meses_post ?? $numero_cuotas) . " WHERE id = $cliente_lote_id LIMIT 1");
                }
                if ($actualizarCuotaMensual) {
                $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ?, cuota_mensual = ?, estado = ? WHERE id = ?");
                $updateCliente->bind_param("dddsi", $nuevoTotalPagado, $nuevoRestante, $nuevaCuotaMensual, $estadoClienteNuevo, $cliente_lote_id);
            } else {
                $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ?, estado = ? WHERE id = ?");
                $updateCliente->bind_param("ddsi", $nuevoTotalPagado, $nuevoRestante, $estadoClienteNuevo, $cliente_lote_id);
            }
            
            if (!$updateCliente->execute()) {
                $error = "Error al actualizar el cliente: " . $updateCliente->error;
            } else {
                // Registrar el pago
                $stmtPago = $conn->prepare("INSERT INTO pagos (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas, es_pago_inicial, es_reserva) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmtPago === false) {
                    $error = "Error al preparar la consulta de inserción: " . $conn->error;
                } else {
                    $montoParaRegistrar = isset($registrarPagoEfectivo) ? $registrarPagoEfectivo : $monto;
                    $stmtPago->bind_param("sisssdssii", $cliente_dni, $cliente_lote_id, $fecha_pago, $fecha_inicio, $fecha_final, $montoParaRegistrar, $estado_pago_final, $notas, $es_pago_inicial, $es_reserva);
                    
                    if ($stmtPago->execute()) {
                        $pagoId = $conn->insert_id;
                        $pagoRegistrado = true;
                        
                        // Guardar tasa/plazo si vienen del formulario de financiado
                if ($tasa_interes_post !== null && $estado_pago === 'financiado') {
                    $conn->query("UPDATE clientes SET tasa_interes = $tasa_interes_post, plazo_meses = " . ($plazo_meses_post ?? $numero_cuotas) . " WHERE id = $cliente_lote_id LIMIT 1");
                }
                if ($actualizarCuotaMensual) {
                            $mensaje = "Pago registrado con éxito. Cuota mensual actualizada a S/. " . number_format($nuevaCuotaMensual, 2);
                        } else {
                            $mensaje = "Pago registrado con éxito. Cuota mensual se mantiene en S/. " . number_format($clienteData['cuota_mensual'], 2);
                        }
                        
                        // EMITIR COMPROBANTE SI SE SOLICITÓ
                        if ($emitir_comprobante) {
                            $resultadoComprobante = emitirComprobante($clienteData, $montoParaRegistrar, $tipo_comprobante, $conn, $pagoId);
                            
                            if ($resultadoComprobante['success']) {
                                $mensaje .= " " . $tipo_comprobante . " emitida: " . $resultadoComprobante['numero_comprobante'];
                            } else {
                                $mensaje .= " ADVERTENCIA: Error al emitir " . strtolower($tipo_comprobante) . ": " . $resultadoComprobante['error'];
                            }
                        }
                        
                        // Generar cronograma si es necesario
                        if (isset($regenerarCronograma) && $regenerarCronograma === true && $clienteData['numero_cuotas'] > 0) {
                            $fechaInicioRegen = date('Y-m-d');
                            generarCronograma($cliente_dni, $clienteData['numero_cuotas'], 0, $fechaInicioRegen, $cliente_lote_id, $conn);
                            $mensaje .= " Cronograma regenerado con nueva cuota mensual.";
                        }
                        
                        if ($estadoClienteNuevo == "financiamiento" && $numero_cuotas > 0 && $es_pago_inicial == 1) {
                            $updateCuotas = $conn->prepare("UPDATE clientes SET numero_cuotas = ? WHERE id = ?");
                            $updateCuotas->bind_param("ii", $numero_cuotas, $cliente_lote_id);
                            $updateCuotas->execute();
                            $updateCuotas->close();
                            
                            generarCronograma($cliente_dni, $numero_cuotas, 0, $fecha_inicio, $cliente_lote_id, $conn);
                            $mensaje .= " Cronograma generado considerando pagos previos de reserva.";
                        }
                        
                        // Mantener el formulario visible después del registro
                        $mostrarFormulario = true;
                        $clienteEncontrado = $clienteData;
                        
                        // Actualizar los totales mostrados
                        $clienteEncontrado['total_pagado'] = $nuevoTotalPagado;
                        $clienteEncontrado['precio_restante'] = $nuevoRestante;
                        
                    } else {
                        $error = "Error al registrar el pago: " . $stmtPago->error;
                    }
                    
                    $stmtPago->close();
                }
            }
            
            $updateCliente->close();
            $checkCliente->close();
        }
    }
}

// ==================== PROCESAMIENTO DE EMITIR COMPROBANTE INDIVIDUAL ====================

if (isset($_POST['emitir_comprobante_individual'])) {
    $pago_id = intval($_POST['pago_id']);
    $tipo_comprobante = $_POST['tipo_comprobante_individual'];
    
    // Obtener datos del pago
    $stmtPago = $conn->prepare("
        SELECT p.*, c.* 
        FROM pagos p 
        JOIN clientes c ON p.cliente_lote_id = c.id 
        WHERE p.id = ?
    ");
    $stmtPago->bind_param("i", $pago_id);
    $stmtPago->execute();
    $resultPago = $stmtPago->get_result();
    
    if ($resultPago->num_rows > 0) {
        $datosPago = $resultPago->fetch_assoc();
        
        // Verificar si ya tiene comprobante
        if (!empty($datosPago['comprobante_id'])) {
            $error = "Este pago ya tiene un comprobante asociado.";
        } else {
            $resultadoComprobante = emitirComprobante($datosPago, $datosPago['monto'], $tipo_comprobante, $conn, $pago_id);
            
            if ($resultadoComprobante['success']) {
                $mensaje = $tipo_comprobante . " emitida con éxito: " . $resultadoComprobante['numero_comprobante'];
                $mostrarFormulario = true;
                $clienteEncontrado = $datosPago;
            } else {
                $error = "Error al emitir " . strtolower($tipo_comprobante) . ": " . $resultadoComprobante['error'];
            }
        }
    } else {
        $error = "No se encontró el pago especificado.";
    }
    
    $stmtPago->close();
}

// Obtener todos los clientes
$todosLosClientes = [];
if ($tableClientes->num_rows > 0) {
    $sql = "SELECT * FROM clientes GROUP BY id ORDER BY apellidos ASC";
    $resultClientes = $conn->query($sql);
    
    if ($resultClientes !== false) {
        while ($cliente = $resultClientes->fetch_assoc()) {
            $todosLosClientes[] = $cliente;
        }
    }
}

// Si se registró un pago, recargar los datos
    // PRG: Redirigir después de pago exitoso para evitar duplicado al recargar
    if ($pagoRegistrado && !empty($mensaje)) {
        $_SESSION['pago_registrado_msg'] = $mensaje;
        $redirect_url = $_SERVER['PHP_SELF'] . '?tab=' . urlencode($activeTab);
        if (!empty($_GET['cliente_id'])) $redirect_url .= '&cliente_id=' . intval($_GET['cliente_id']);
        header("Location: " . $redirect_url);
        exit();
    }


if ($pagoRegistrado) {
    if (isset($cliente_lote_id) && $cliente_lote_id > 0) {
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $cliente_lote_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $clienteEncontrado = $resultado->fetch_assoc();
            $mostrarFormulario = true;
        }
        
        $stmt->close();
    }
}

// Obtener historial de pagos si hay un cliente seleccionado
$historialPagos = [];
if ($mostrarFormulario && $clienteEncontrado) {
    // Primero verificar si la tabla de comprobantes existe
    $checkComprobanteTable = $conn->query("SHOW TABLES LIKE 'comprobantes_electronicos'");
    
    if ($checkComprobanteTable && $checkComprobanteTable->num_rows > 0) {
        // Verificar que las columnas existen antes de hacer el JOIN
        $checkColumns = $conn->query("SHOW COLUMNS FROM comprobantes_electronicos");
        $columnsExist = false;
        
        if ($checkColumns) {
            $requiredColumns = ['numero_comprobante', 'tipo_comprobante', 'estado_comprobante', 'ruta_pdf', 'ruta_xml', 'codigo_hash', 'descripcion_respuesta_sunat'];
            $existingColumns = [];
            
            while ($column = $checkColumns->fetch_assoc()) {
                $existingColumns[] = $column['Field'];
            }
            
            // Verificar que todas las columnas requeridas existen
            $columnsExist = true;
            foreach ($requiredColumns as $requiredCol) {
                if (!in_array($requiredCol, $existingColumns)) {
                    $columnsExist = false;
                    break;
                }
            }
        }
        
        if ($columnsExist) {
            // Si la tabla y todas las columnas existen, hacer JOIN
            $stmtHistorial = $conn->prepare("
                SELECT p.*, 
                       ce.numero_comprobante, 
                       ce.tipo_comprobante, 
                       ce.estado_comprobante,
                       ce.ruta_pdf, 
                       ce.ruta_xml, 
                       ce.codigo_hash, 
                       ce.descripcion_respuesta_sunat
                FROM pagos p 
LEFT JOIN comprobantes_electronicos ce ON p.id = ce.pago_id
WHERE p.cliente_lote_id = ?
                ORDER BY p.id DESC
            ");
        } else {
            // Si las columnas no existen, consultar solo pagos
            $stmtHistorial = $conn->prepare("
                SELECT p.*, 
                       NULL as numero_comprobante, 
                       NULL as tipo_comprobante, 
                       NULL as estado_comprobante,
                       NULL as ruta_pdf, 
                       NULL as ruta_xml, 
                       NULL as codigo_hash, 
                       NULL as descripcion_respuesta_sunat
                FROM pagos p 
                WHERE p.cliente_lote_id = ? 
                ORDER BY p.id DESC
            ");
        }
    } else {
        // Si la tabla no existe, consultar solo pagos
        $stmtHistorial = $conn->prepare("
            SELECT p.*, 
                   NULL as numero_comprobante, 
                   NULL as tipo_comprobante, 
                   NULL as estado_comprobante,
                   NULL as ruta_pdf, 
                   NULL as ruta_xml, 
                   NULL as codigo_hash, 
                   NULL as descripcion_respuesta_sunat
            FROM pagos p 
            WHERE p.cliente_lote_id = ? 
            ORDER BY p.id DESC
        ");
    }
    
    if ($stmtHistorial) {
        $stmtHistorial->bind_param("i", $clienteEncontrado['id']);
        $stmtHistorial->execute();
        $resultadoHistorial = $stmtHistorial->get_result();
        
        $historialPagos = [];
        
        while ($pago = $resultadoHistorial->fetch_assoc()) {
            $historialPagos[] = $pago;
        }
        
        $stmtHistorial->close();
    }
}

// Obtener status de último pago para cada cliente
$ultimasCuotasPorCliente = [];

if (count($todosLosClientes) > 0 && $tablePagos->num_rows > 0) {
    foreach ($todosLosClientes as &$cliente) {
        $cliente['ultimo_estado'] = determinarEstadoCliente($cliente, $conn);
        
        $stmtUltimoPago = $conn->prepare("
            SELECT fecha_pago, fecha_final, notas, monto, es_pago_inicial, es_reserva, estado
            FROM pagos 
            WHERE cliente_lote_id = ? 
            ORDER BY fecha_pago DESC, id DESC LIMIT 1
        ");
        
        $stmtUltimoPago->bind_param("i", $cliente['id']);
        $stmtUltimoPago->execute();
        $resultUltimoPago = $stmtUltimoPago->get_result();
        
        if ($resultUltimoPago->num_rows > 0) {
            $ultimoPago = $resultUltimoPago->fetch_assoc();
            
            $cliente['ultima_fecha_pago'] = $ultimoPago['fecha_pago'];
            $cliente['fecha_final'] = $ultimoPago['fecha_final'];
            $cliente['notas'] = $ultimoPago['notas'];
            
            $fechaFinal = new DateTime($ultimoPago['fecha_final']);
            $hoy = new DateTime();
            $cliente['vencido'] = ($cliente['ultimo_estado'] != 'pagado' && $fechaFinal < $hoy);
            
        } else {
            $estadoBase = strtolower(trim($cliente['estado']));
            
            if ($estadoBase == 'pagado' || $estadoBase == 'contado') {
                $cliente['ultimo_estado'] = 'pagado';
                $cliente['ultima_fecha_pago'] = $cliente['fecha_registro'] ?? date('Y-m-d');
                $cliente['fecha_final'] = date('Y-m-d', strtotime($cliente['fecha_registro'] . ' +1 year'));
                $cliente['notas'] = 'Pago al contado registrado en el sistema';
                $cliente['vencido'] = false;
                
                if (!isset($cliente['cuota_mensual']) || $cliente['cuota_mensual'] == 0) {
                    $cliente['cuota_mensual'] = $cliente['precio_lote'];
                    
                    $updateCuotaContado = $conn->prepare("UPDATE clientes SET cuota_mensual = ? WHERE id = ?");
                    $updateCuotaContado->bind_param("di", $cliente['precio_lote'], $cliente['id']);
                    $updateCuotaContado->execute();
                    $updateCuotaContado->close();
                }
            } else {
                $cliente['ultimo_estado'] = $estadoBase;
                $cliente['ultima_fecha_pago'] = '-';
                $cliente['vencido'] = false;
                $cliente['notas'] = 'Sin pagos registrados';
                
                if (!isset($cliente['cuota_mensual'])) {
                    $cliente['cuota_mensual'] = 0;
                }
            }
        }
        
        $stmtUltimoPago->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Cobranza con Facturación</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css">
    <style>
        /* Estilos del sistema original mantenidos */
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --success: #4cc9f0;
            --success-dark: #0077b6;
            --warning: #ff9e00;
            --danger: #e63946;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --border-radius: 12px;
            --box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s ease;
            --font-main: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            font-family: var(--font-main);
            color: #333;
            line-height: 1.6;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), #2b2d77);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), var(--success-dark));
            border: none;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, var(--success-dark), #005f8b);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 119, 182, 0.3);
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 18px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            font-size: 1rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.2);
        }

        .table {
            margin-bottom: 0;
            font-size: 0.95rem;
        }

        .table thead th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: var(--dark);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 16px 15px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.05);
        }

        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }

        .badge {
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 30px;
            font-size: 0.8rem;
        }

        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 16px 20px;
            margin-top: 20px;
            margin-bottom: 30px;
            font-weight: 500;
        }

        .nav-tabs .nav-link {
            padding: 15px 25px;
            border: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            font-weight: 500;
            color: var(--gray);
            transition: var(--transition);
            margin-right: 5px;
        }

        .nav-tabs .nav-link.active {
            color: var(--primary);
            background-color: #fff;
            border-top: 3px solid var(--primary);
            font-weight: 600;
        }

        /* Estilos específicos para facturación */
        .comprobante-info {
            background-color: #e7f3ff;
            border: 1px solid #b8daff;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }

        .btn-facturacion {
            margin: 2px;
        }

        .tipo-comprobante-selector {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }

        .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .modal-comprobante {
            max-width: 800px;
        }
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --primary-dark: #3f37c9;
            --success: #4cc9f0;
            --success-dark: #0077b6;
            --warning: #ff9e00;
            --danger: #e63946;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --border-radius: 12px;
            --box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s ease;
            --font-main: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
      --color-hover: rgba(37, 99, 235, 0.08);
      --color-texto: #334155;
      --color-texto-claro: #64748b;
      --color-fondo: #ffffff;
      --color-borde: #e2e8f0;
      --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
      --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
      --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      --radio: 12px;
        }

        /* Base Styles */
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            font-family: var(--font-main);
            color: #333;
            line-height: 1.6;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .container {
            background-color: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-top:70px;
            margin-bottom: 40px;
            max-width: 1700px;
            position: relative;
            overflow: hidden;
        }

        .container::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 10px;
            background: linear-gradient(90deg, var(--primary), var(--success));
        }

        /* Typography */
        h1, h2, h3, h4, h5, h6 {
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 1rem;
        }

        h1 {
            font-size: 2.4rem;
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
            padding-bottom: 15px;
            color: var(--primary-dark);
        }

        h1::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            height: 5px;
            width: 100px;
            background: linear-gradient(90deg, var(--primary), var(--success));
            border-radius: 5px;
        }

        h2 {
            font-size: 1.8rem;
            color: var(--primary);
        }

        h3 {
            font-size: 1.5rem;
            margin-bottom: 1.2rem;
        }

        h4 {
            font-size: 1.3rem;
            color: var(--primary);
            margin-top: 20px;
            margin-bottom: 20px;
            position: relative;
            display: inline-block;
        }

        h4::after {
            content: "";
            position: absolute;
            bottom: -8px;
            left: 0;
            height: 3px;
            width: 70%;
            background: linear-gradient(90deg, var(--primary-light), transparent);
            border-radius: 2px;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            transition: var(--transition);
            overflow: hidden;
            position: relative;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .card-header {
            padding: 20px 25px;
            font-weight: 600;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .card-header h3 {
            margin-bottom: 0;
            z-index: 1;
            position: relative;
        }

        .card-header::before {
            content: "";
            position: absolute;
            top: -10px;
            left: -10px;
            width: 120%;
            height: 300%;
            opacity: 0.1;
            transform: rotate(-5deg);
            background: #fff;
        }

        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark)) !important;
        }

        .card-header.bg-success {
            background: linear-gradient(135deg, var(--success), var(--success-dark)) !important;
        }

        .card-header.bg-info {
            background: linear-gradient(135deg, #0dcaf0, #0099cc) !important;
        }

        .card-header.bg-dark {
            background: linear-gradient(135deg, #343a40, #212529) !important;
        }

        .card-body {
            padding: 30px;
            position: relative;
            z-index: 1;
        }

        /* Client Info Box */
        .client-info {
            background-color: rgba(243, 246, 249, 0.7);
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 30px;
            border-left: 5px solid var(--primary);
            position: relative;
            box-shadow: inset 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
        }

        .client-info:hover {
            box-shadow: inset 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        .client-info::before {
            content: "👤";
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 2rem;
            opacity: 0.1;
        }

        .client-info p {
            margin-bottom: 12px;
            font-size: 1.05rem;
            display: flex;
            flex-wrap: wrap;
        }

        .client-info strong {
            color: var(--primary-dark);
            display: inline-block;
            width: 140px;
            font-weight: 600;
        }

        /* Form Elements */
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 18px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            font-size: 1rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.2);
        }

        .form-control::placeholder {
            color: #adb5bd;
        }

        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 10px;
            font-size: 0.95rem;
        }

        .input-group .form-control:first-child {
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
        }

        .input-group-text {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 0 10px 10px 0;
        }

        /* Buttons */
        .btn {
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn::after {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn:focus:not(:active)::after {
            animation: ripple 1s ease-out;
        }

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0;
            }
            20% {
                transform: scale(25, 25);
                opacity: 0.5;
            }
            100% {
                opacity: 0;
                transform: scale(40, 40);
            }
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), #2b2d77);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), var(--success-dark));
            border: none;
        }

        .btn-success:hover {
            background: linear-gradient(135deg, var(--success-dark), #005f8b);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 119, 182, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #495057);
            border: none;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #495057, #343a40);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(73, 80, 87, 0.3);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.85rem;
        }

        /* Tables */
        .table-responsive {
            border-radius: var(--border-radius);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-top: 20px;
        }

        .table {
            margin-bottom: 0;
            font-size: 0.95rem;
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        .table thead th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: var(--dark);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            padding: 16px 15px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.05);
            vertical-align: middle;
        }

        .table tbody tr {
            transition: var(--transition);
        }

        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Badges */
        .badge {
            padding: 8px 12px;
            font-weight: 500;
            border-radius: 30px;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .badge.bg-success {
            background: linear-gradient(135deg, var(--success), var(--success-dark)) !important;
        }

        .badge.bg-warning {
            background: linear-gradient(135deg, var(--warning), #ff7b00) !important;
            color: #343a40;
        }

        .badge.bg-danger {
            background: linear-gradient(135deg, var(--danger), #c1121f) !important;
        }

        .badge.bg-info {
            background: linear-gradient(135deg, #0dcaf0, #0099cc) !important;
            color: #fff;
        }

        .badge.bg-secondary {
            background: linear-gradient(135deg, #6c757d, #495057) !important;
        }

        .badge.bg-sin-pagos {
            background: linear-gradient(135deg, #adb5bd, #6c757d) !important;
        }

        /* Nav Tabs */
        .nav-tabs {
            margin-bottom: 30px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            padding: 0 10px;
        }

        .nav-tabs .nav-link {
            padding: 15px 25px;
            border: none;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            font-weight: 500;
            color: var(--gray);
            position: relative;
            transition: var(--transition);
            margin-right: 5px;
            letter-spacing: 0.5px;
            font-size: 0.95rem;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary);
            background-color: rgba(67, 97, 238, 0.05);
        }

        .nav-tabs .nav-link.active {
            color: var(--primary);
            background-color: #fff;
            border-top: 3px solid var(--primary);
            font-weight: 600;
            margin-bottom: -1px;
        }

        .nav-tabs .nav-link.active::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 1px;
            background-color: #fff;
        }

        /* Alerts */
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 16px 20px;
            margin-top: 20px;
            margin-bottom: 30px;
            font-weight: 500;
            position: relative;
        }

        .alert::before {
            font-family: "bootstrap-icons";
            font-weight: 900;
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2rem;
        }

        .alert-success {
            background-color: rgba(25, 135, 84, 0.1);
            color: #0f5132;
            border-left: 5px solid #198754;
            padding-left: 50px;
        }

        .alert-success::before {
            content: "\F270";
            color: #198754;
        }

        .alert-danger {
            background-color: rgba(220, 53, 69, 0.1);
            color: #842029;
            border-left: 5px solid #dc3545;
            padding-left: 50px;
        }

        .alert-danger::before {
            content: "\F623";
            color: #dc3545;
        }

        .alert-info {
            background-color: rgba(13, 202, 240, 0.1);
            color: #055160;
            border-left: 5px solid #0dcaf0;
            padding-left: 50px;
        }

        .alert-info::before {
            content: "\F431";
            color: #0dcaf0;
        }

        .alert-warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: #664d03;
            border-left: 5px solid #ffc107;
            padding-left: 50px;
        }

        .alert-warning::before {
            content: "\F334";
            color: #ffc107;
        }

        /* Button Group */
        .btn-group {
            display: flex;
            gap: 8px;
        }

        /* Custom animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

    @keyframes pulseButton {
        0% { box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0.4); }
        70% { box-shadow: 0 0 0 10px rgba(var(--primary-rgb), 0); }
        100% { box-shadow: 0 0 0 0 rgba(var(--primary-rgb), 0); }
    }

    .card {
        animation: fadeIn 0.5s ease-out forwards;
    }

    /* Add animation delay to create a staggered effect */
    .card:nth-child(1) { animation-delay: 0s; }
    .card:nth-child(2) { animation-delay: 0.1s; }
    .card:nth-child(3) { animation-delay: 0.2s; }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .container {
            padding: 20px 15px;
        }
        
        .card-body {
            padding: 20px 15px;
        }
        
        .client-info {
            padding: 15px;
        }
        
        .client-info strong {
            width: 100%;
            display: block;
            margin-bottom: 2px;
        }
        
        .btn {
            width: 100%;
            margin-bottom: 10px;
            padding: 10px 15px;
        }
        
        .btn-group {
            flex-direction: column;
        }
        
        .nav-tabs .nav-link {
            padding: 12px 15px;
            font-size: 0.9rem;
        }
        
        h1 {
            font-size: 1.8rem;
        }
        
        .table {
            font-size: 0.85rem;
        }
        
        .table td, .table th {
            padding: 10px 8px;
        }
    }

    /* Additional features */
    .status-indicator {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        display: inline-block;
        margin-right: 5px;
    }

    .status-indicator.paid {
        background-color: var(--success);
        box-shadow: 0 0 5px var(--success);
    }

    .status-indicator.pending {
        background-color: var(--warning);
        box-shadow: 0 0 5px var(--warning);
    }

    .status-indicator.late {
        background-color: var(--danger);
        box-shadow: 0 0 5px var(--danger);
    }

    /* Animated Icons */
    .icon-container {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background-color: rgba(67, 97, 238, 0.1);
        color: var(--primary);
        margin-right: 15px;
        transition: var(--transition);
    }

    .icon-container:hover {
        background-color: var(--primary);
        color: white;
        transform: scale(1.1);
    }

/* Page transitions */
.tab-pane {
    transition: opacity 0.3s ease-in-out;
}

.tab-pane:not(.show) {
    opacity: 0;
    display: block;
    height: 0;
    overflow: hidden;
}

.tab-pane.active.show {
    opacity: 1;
    height: auto;
}

/* Table striped effect */
.table-striped > tbody > tr:nth-of-type(odd) {
    background-color: rgba(0, 0, 0, 0.02);
}

/* Progress Bar for Payment Status */
.payment-progress {
    height: 8px;
    border-radius: 4px;
    overflow: hidden;
    background-color: #e9ecef;
    margin-top: 5px;
}

.payment-progress-bar {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-light), var(--primary));
}

/* Date formatting */
.date-badge {
    background-color: rgba(13, 202, 240, 0.1);
    color: var(--primary-dark);
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.85rem;
    display: inline-block;
}

/* Enhancement for input focus states */
.form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.2);
}

/* Print styles for reports */
@media print {
    body {
        background: white;
        font-size: 12pt;
    }
    
    .container {
        width: 100%;
        max-width: 100%;
        box-shadow: none;
        padding: 0;
    }
    
    .no-print {
        display: none !important;
    }
    
    .table {
        width: 100% !important;
    }
    
    .card {
        border: 1px solid #ddd;
        box-shadow: none;
    }
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #aaa;
}

/* Add floating labels for better UX */
.form-floating {
    position: relative;
}

.form-floating > .form-control {
    height: calc(3.5rem + 2px);
    padding: 1rem 0.75rem;
}

.form-floating > label {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    padding: 1rem 0.75rem;
    pointer-events: none;
    border: 1px solid transparent;
    transform-origin: 0 0;
    transition: opacity .1s ease-in-out, transform .1s ease-in-out;
}

.form-floating > .form-control:focus ~ label,
.form-floating > .form-control:not(:placeholder-shown) ~ label {
    opacity: .65;
    transform: scale(.85) translateY(-0.5rem) translateX(0.15rem);
}

/* Custom select styling */
.form-select {
    background-position: right 0.75rem center;
    background-size: 16px 12px;
}

/* Font import for system */
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
.exquisito_header {
      width: 100%;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 9999;
      transition: var(--transicion);
    }
    
    .divino_contenedor {
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 25px;
    }
    
    .lujoso_navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      height: 85px;
      background-color: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid transparent;
      box-shadow: var(--sombra-suave);
      border-radius: 0 0 var(--radio) var(--radio);
      transition: var(--transicion);
      padding: 0 20px;
    }
    
    /* Efecto al hacer scroll */
    .exquisito_header.scrolled .lujoso_navbar {
      height: 70px;
      background-color: rgba(255, 255, 255, 0.98);
      box-shadow: var(--sombra-media);
      border-bottom: 1px solid var(--color-borde);
    }
    
    /* Área del logo */
    .brillante_logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }
    
    .logo_imagen {
      height: 38px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 34px;
    }
    
    .logo_texto {
      font-size: 22px;
      font-weight: 700;
      color: var(--color-texto);
      letter-spacing: -0.5px;
      transition: var(--transicion);
      position: relative;
    }
    
    .logo_texto span {
      color: var(--color-primario);
    }
    
    .logo_texto::after {
      content: '';
      position: absolute;
      bottom: 0;
      right: -10px;
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--color-acento), var(--color-secundario));
    }
    
    /* Navegación principal */
    .elegante_navegacion {
      display: flex;
      align-items: center;
    }
    
    .majestuoso_menu {
      display: flex;
      list-style: none;
      margin: 0;
      padding: 0;
    }
    
    .distinguido_item {
      position: relative;
      margin: 0 4px;
    }
    
    .encantador_enlace {
      display: flex;
      align-items: center;
      padding: 8px 18px;
      color: var(--color-texto);
      text-decoration: none;
      font-weight: 500;
      font-size: 15px;
      transition: var(--transicion);
      border-radius: var(--radio);
      position: relative;
      overflow: hidden;
    }
    
    .encantador_enlace:hover {
      color: var(--color-primario);
      background-color: var(--color-hover);
    }
    
    .encantador_enlace.activo {
      color: var(--color-primario);
      font-weight: 600;
      background-color: rgba(37, 99, 235, 0.1);
    }
    
    /* Efecto luminoso en hover */
    .encantador_enlace::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at center, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
      opacity: 0;
      transform: scale(0.8);
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover::before {
      opacity: 1;
      transform: scale(1.5);
    }
    
    /* Indicador debajo de los enlaces */
    .encantador_enlace::after {
      content: '';
      position: absolute;
      bottom: 6px;
      left: 50%;
      transform: translateX(-50%) scaleX(0);
      width: 20px;
      height: 3px;
      background: linear-gradient(90deg, var(--color-secundario), var(--color-acento));
      border-radius: 3px;
      transition: transform 0.3s ease;
    }
    
    .encantador_enlace.activo::after {
      transform: translateX(-50%) scaleX(1);
    }
    
    /* Íconos en enlaces */
    .icono_elegante {
      margin-right: 8px;
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover .icono_elegante {
      transform: translateY(-2px);
    }
    
    /* Botones de acción */
    .fascinante_acciones {
      display: flex;
      align-items: center;
      margin-left: 15px;
    }
    
    .espectacular_boton {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 22px;
      border-radius: var(--radio);
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      transition: var(--transicion);
    }
    
    .boton_secundario {
      background-color: rgba(37, 99, 235, 0.1);
      color: var(--color-primario);
      border: 1px solid transparent;
      margin-right: 12px;
    }
    
    .boton_secundario:hover {
      background-color: rgba(37, 99, 235, 0.2);
      transform: translateY(-2px);
    }
    
    .boton_primario {
      background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
      color: white;
      border: none;
      box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
    }
    
    .boton_primario:hover {
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
      transform: translateY(-2px);
    }
    
    .espectacular_boton svg {
      margin-right: 8px;
    }
    
    /* Decoración para el efecto del menú */
    .deslumbrante_decoracion {
      position: absolute;
      top: -100px;
      left: 0;
      right: 0;
      height: 200px;
      background: radial-gradient(circle at 50% 0, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0) 70%);
      pointer-events: none;
      z-index: -1;
    }
    
    /* Menú móvil */
    .icono_hamburguesa {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      padding: 5px;
      z-index: 100;
    }
    
    .hamburguesa_linea {
      display: block;
      width: 25px;
      height: 3px;
      margin: 5px 0;
      background-color: var(--color-texto);
      border-radius: 3px;
      transition: var(--transicion);
    }
    
    /* Media queries para responsividad */
    @media (max-width: 1024px) {
      .encantador_enlace {
        padding: 8px 14px;
        font-size: 14px;
      }
      
      .espectacular_boton {
        padding: 9px 16px;
        font-size: 13px;
      }
    }
    
    @media (max-width: 900px) {
      .icono_hamburguesa {
        display: block;
      }
      
      .elegante_navegacion {
        position: fixed;
        top: 0;
        right: 0;
        width: 300px;
        height: 100vh;
        background-color: var(--color-fondo);
        box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
        flex-direction: column;
        justify-content: flex-start;
        padding: 100px 30px 30px;
        transform: translateX(100%);
        transition: var(--transicion);
        z-index: 90;
      }
      
      .elegante_navegacion.menu_visible {
        transform: translateX(0);
      }
      
      .majestuoso_menu {
        flex-direction: column;
        width: 100%;
      }
      
      .distinguido_item {
        margin: 8px 0;
        width: 100%;
      }
      
      .encantador_enlace {
        width: 100%;
        padding: 12px 18px;
        font-size: 16px;
      }
      
      .fascinante_acciones {
        flex-direction: column;
        width: 100%;
        margin-left: 0;
        margin-top: 20px;
      }
      
      .espectacular_boton {
        width: 100%;
        margin-right: 0;
        margin-bottom: 12px;
        padding: 12px 18px;
      }
      
      /* Animación hamburguesa a X */
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
        opacity: 0;
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -8px);
      }
      
      /* Overlay para cerrar el menú al hacer clic fuera */
      .discreto_overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(3px);
        opacity: 0;
        visibility: hidden;
        transition: var(--transicion);
        z-index: 80;
      }
      
      .discreto_overlay.visible {
        opacity: 1;
        visibility: visible;
      }
    }
    
    @media (max-width: 480px) {
      .logo_imagen {
        height: 32px;
      }
      
      .logo_texto {
        font-size: 18px;
      }
    }
    
    /* Animaciones */
    @keyframes suavePulso {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .animacion_pulso {
      animation: suavePulso 2s infinite;
    }
    /* Estilos para el campo de cuota con referencia visual */
.referencia-automatica {
    background-color: #f8f9fa !important;
    border: 2px dashed #dee2e6 !important;
    color: #6c757d !important;
    font-style: italic !important;
    transition: all 0.3s ease;
}

.referencia-automatica:hover {
    background-color: #e9ecef !important;
    border-color: #adb5bd !important;
    color: #495057 !important;
}

.referencia-automatica:focus {
    background-color: #ffffff !important;
    border: 2px solid #0d6efd !important;
    color: #212529 !important;
    font-style: normal !important;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
}

/* Placeholder personalizado para las sugerencias */
.referencia-automatica::placeholder {
    color: #6c757d !important;
    font-style: italic;
    font-weight: 500;
}

/* Efecto visual cuando el campo tiene sugerencia */
.form-control.referencia-automatica {
    position: relative;
}

.form-control.referencia-automatica::before {
    content: "💡";
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 16px;
    opacity: 0.5;
}

/* Helper text mejorado */
#helper-cuota {
    font-size: 0.875rem;
    color: #6c757d;
    font-style: italic;
    margin-top: 0.25rem;
}

#helper-cuota.destacado {
    color: #0d6efd;
    font-weight: 500;
}

/* Animación suave para transiciones */
#monto {
    transition: all 0.3s ease;
}

/* Indicador visual de que es editable */
.campo-editable-hint {
    font-size: 0.75rem;
    color: #28a745;
    margin-left: 0.5rem;
    font-weight: 500;
}

.campo-editable-hint::before {
    content: "✏️ ";
}

/* Estilo para el label cuando hay sugerencia activa */
label.tiene-sugerencia {
    color: #0d6efd;
    font-weight: 500;
}
 :root {
            --primary-color: #3a6ea5;
            --secondary-color: #004e98;
            --accent-color: #ff9505;
            --light-color: #f6f6f6;
            --dark-color: #333;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        :root {
      --color-primario: #2563eb;
      --color-secundario: #6366f1;
      --color-acento: #8b5cf6;
      --color-hover: rgba(37, 99, 235, 0.08);
      --color-texto: #334155;
      --color-texto-claro: #64748b;
      --color-fondo: #ffffff;
      --color-borde: #e2e8f0;
      --sombra-suave: 0 4px 20px rgba(15, 23, 42, 0.08);
      --sombra-media: 0 8px 30px rgba(15, 23, 42, 0.12);
      --transicion: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      --radio: 12px;
    }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f0f2f5;
            color: var(--dark-color);
            padding-top: 85px; /* Espacio para el header fijo */
        }
        
        .page-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header-section::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(rgba(255, 255, 255, 0.1), transparent 70%);
            z-index: 0;
        }
        
        .header-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .header-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            text-align: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            display: inline-flex;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: rgba(58, 110, 165, 0.1);
            color: var(--primary-color);
            justify-content: center;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.8rem;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-card p {
            color: #777;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .table-wrapper {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .client-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .client-table th {
            background-color: var(--secondary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            position: sticky;
            top: 0;
        }
        
        .client-table td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .client-table tr:hover {
            background-color: rgba(58, 110, 165, 0.05);
        }
        
        .client-table tr:last-child td {
            border-bottom: none;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-financiamiento {
            background-color: rgba(23, 162, 184, 0.1);
            color: var(--info-color);
        }
        
        .status-reservado {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .status-contado {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background-color: #f5f5f5;
            color: #555;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .action-btn.edit:hover {
            background-color: var(--warning-color);
        }
        
        .action-btn.delete:hover {
            background-color: var(--danger-color);
        }
        
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }
        
        .pagination {
            display: flex;
            list-style: none;
            gap: 5px;
        }
        
        .pagination-item {
            display: flex;
        }
        
        .pagination-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background-color: white;
            color: var(--dark-color);
            text-decoration: none;
            transition: all 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .pagination-link:hover, .pagination-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .footer-section {
            text-align: center;
            margin-top: 50px;
            padding: 20px;
            color: #777;
            font-size: 0.9rem;
        }
        
        .btn-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }
        
        .fancy-btn {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .primary-btn {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 10px rgba(58, 110, 165, 0.3);
        }
        
        .primary-btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(58, 110, 165, 0.4);
        }
        
        .secondary-btn {
            background-color: white;
            color: var(--dark-color);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
        
        .secondary-btn:hover {
            background-color: #f5f5f5;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08);
        }
        
        .search-section {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .search-container {
            display: flex;
            gap: 15px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        .filter-dropdown {
            padding: 12px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            background-color: white;
            transition: all 0.3s;
        }
        
        .filter-dropdown:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(58, 110, 165, 0.1);
        }
        
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .table-wrapper {
                overflow-x: auto;
            }
            
            .header-section h1 {
                font-size: 2rem;
            }
            
            .search-container {
                flex-direction: column;
            }
            
            .btn-container {
                flex-direction: column;
                align-items: center;
            }
        }
        
        .exquisito_header {
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 9999;
            transition: var(--transicion);
        }
        
        .divino_contenedor {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 25px;
        }
        
        .lujoso_navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 85px;
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid transparent;
            box-shadow: var(--sombra-suave);
            border-radius: 0 0 var(--radio) var(--radio);
            transition: var(--transicion);
            padding: 0 20px;
        }
        
        .exquisito_header.scrolled .lujoso_navbar {
            height: 70px;
            background-color: rgba(255, 255, 255, 0.98);
            box-shadow: var(--sombra-media);
            border-bottom: 1px solid var(--color-borde);
        }
        
        .brillante_logo {
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .logo_imagen {
            height: 38px;
            margin-right: 12px;
            transition: var(--transicion);
        }
        
        .exquisito_header.scrolled .logo_imagen {
            height: 34px;
        }
        
        .logo_texto {
            font-size: 22px;
            font-weight: 700;
            color: var(--color-texto);
            letter-spacing: -0.5px;
            transition: var(--transicion);
            position: relative;
        }
        
        .logo_texto span {
            color: var(--color-primario);
        }
        
        .logo_texto::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: -10px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--color-acento), var(--color-secundario));
        }
        
        .elegante_navegacion {
            display: flex;
            align-items: center;
        }
        
        .majestuoso_menu {
            display: flex;
            list-style: none;
            margin: 0px;
            padding: 0;
        }
        
        .distinguido_item {
            position: relative;
            margin: 0 4px;
        }
        
        .encantador_enlace {
            display: flex;
            align-items: center;
            padding: 8px 18px;
            color: var(--color-texto);
            text-decoration: none;
            font-weight: 500;
            font-size: 15px;
            transition: var(--transicion);
            border-radius: var(--radio);
            position: relative;
            overflow: hidden;
        }
        
        .encantador_enlace:hover {
            color: var(--color-primario);
            background-color: var(--color-hover);
        }
        
        .encantador_enlace.activo {
            color: var(--color-primario);
            font-weight: 600;
            background-color: rgba(37, 99, 235, 0.1);
        }
        
        .encantador_enlace::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
            opacity: 0;
            transform: scale(0.8);
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover::before {
            opacity: 1;
            transform: scale(1.5);
        }
        
        .icono_elegante {
            margin-right: 8px;
            transition: var(--transicion);
        }
        
        .encantador_enlace:hover .icono_elegante {
            transform: translateY(-2px);
        }
        
        .fascinante_acciones {
            display: flex;
            align-items: center;
            margin-left: 15px;
        }
        
        .espectacular_boton {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 22px;
            border-radius: var(--radio);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: var(--transicion);
        }
        
        .boton_secundario {
            background-color: rgba(37, 99, 235, 0.1);
            color: var(--color-primario);
            border: 1px solid transparent;
            margin-right: 12px;
        }
        
        .boton_secundario:hover {
            background-color: rgba(37, 99, 235, 0.2);
            transform: translateY(-2px);
        }
        
        .boton_primario {
            background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
        }
        
        .boton_primario:hover {
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            transform: translateY(-2px);
        }
        
        .espectacular_boton svg {
            margin-right: 8px;
        }
        
        .deslumbrante_decoracion {
            position: absolute;
            top: -100px;
            left: 0;
            right: 0;
            height: 200px;
            background: radial-gradient(circle at 50% 0, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0) 70%);
            pointer-events: none;
            z-index: -1;
        }
        
        .text-center{
            margin-top:30px;
            padding-top: 30px;
        }
        
        /* ===== MENÚ HAMBURGUESA - CORRECCIONES ===== */
        .icono_hamburguesa {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            padding: 8px;
            z-index: 101;
            position: relative;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            transition: var(--transicion);
        }
        
        .icono_hamburguesa:hover {
            background-color: var(--color-hover);
        }
        
        .hamburguesa_linea {
            display: block;
            width: 25px;
            height: 3px;
            margin: 3px 0;
            background-color: var(--color-texto);
            border-radius: 3px;
            transition: var(--transicion);
            transform-origin: center;
        }
        
        /* Animación del botón hamburguesa cuando está activo */
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
            transform: rotate(45deg) translate(6px, 6px);
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
            opacity: 0;
        }
        
        .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
            transform: rotate(-45deg) translate(6px, -6px);
        }
        
        /* Overlay para móvil */
        .discreto_overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background-color: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(3px);
            opacity: 0;
            visibility: hidden;
            transition: var(--transicion);
            z-index: 98;
        }
        
        .discreto_overlay.visible {
            opacity: 1;
            visibility: visible;
        }
        
        /* Prevenir scroll cuando el menú está abierto */
        body.menu_abierto {
            overflow: hidden;
        }
        
        @media (max-width: 1024px) {
            .encantador_enlace {
                padding: 8px 14px;
                font-size: 14px;
            }
            
            .espectacular_boton {
                padding: 9px 16px;
                font-size: 13px;
            }
        }
        
        /* ===== RESPONSIVE - MÓVIL ===== */
        @media (max-width: 900px) {
            .icono_hamburguesa {
                display: flex;
            }
            
            .elegante_navegacion {
                position: fixed;
                top: 0;
                right: 0;
                width: 320px;
                max-width: 85vw;
                height: 100vh;
                background-color: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(12px);
                box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
                flex-direction: column;
                justify-content: flex-start;
                padding: 100px 30px 30px;
                transform: translateX(100%);
                transition: var(--transicion);
                z-index: 99;
                overflow-y: auto;
            }
            
            .elegante_navegacion.menu_visible {
                transform: translateX(0);
            }
            
            .majestuoso_menu {
                flex-direction: column;
                width: 100%;
                margin: 0;
                padding: 0;
                opacity: 1;
                transform: translateY(0);
            }
            
            .elegante_navegacion.menu_visible .majestuoso_menu {
                opacity: 1;
                transform: translateY(0);
                transition-delay: 0.1s;
            }
            
            .distinguido_item {
                margin: 8px 0;
                width: 100%;
            }
            
            .encantador_enlace {
                width: 100%;
                padding: 15px 20px;
                font-size: 16px;
                color: var(--color-texto);
                border-radius: var(--radio);
                justify-content: flex-start;
            }
            
            .encantador_enlace:hover {
                background-color: var(--color-hover);
            }
            
            .fascinante_acciones {
                margin-left: 0;
                margin-top: 20px;
                flex-direction: column;
                width: 100%;
            }
            
            .espectacular_boton {
                width: 100%;
                justify-content: center;
                margin-bottom: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .logo_imagen {
                height: 32px;
            }
            
            .logo_texto {
                font-size: 18px;
            }
            
            .elegante_navegacion {
                width: 100vw;
                right: 0;
            }
        }
        
        /* Animaciones */
        @keyframes suavePulso {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .animacion_pulso {
            animation: suavePulso 2s infinite;
        }
    
    </style>
</head>
<body>
    <header class="exquisito_header" id="header_principal">
        <div class="divino_contenedor">
            <nav class="lujoso_navbar">
                <a href="loginguindales.php" class="brillante_logo">
                    <img src="LOGO-LEON.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
                </a>
                
                <button class="icono_hamburguesa" id="boton_menu">
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                    <span class="hamburguesa_linea"></span>
                </button>
                
                <div class="discreto_overlay"></div>
                
                <div class="elegante_navegacion" id="nav_principal">
                    <ul class="majestuoso_menu">
                        <li class="distinguido_item">
                            <a href="prueba2dash.php" class="encantador_enlace">
                                <i class="bi bi-grid-3x3-gap icono_elegante"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2lotes.php" class="encantador_enlace">
                                <i class="bi bi-geo-alt icono_elegante"></i>
                                Lotes
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2cliente.php" class="encantador_enlace">
                                <i class="bi bi-people icono_elegante"></i>
                                Clientes
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2cobranza.php" class="encantador_enlace activo">
                                <i class="bi bi-credit-card icono_elegante"></i>
                                Cobranza
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2ingresos.php" class="encantador_enlace">
                                <i class="bi bi-arrow-up icono_elegante"></i>
                                Ingreso
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2egresos.php" class="encantador_enlace">
                                <i class="bi bi-arrow-down icono_elegante"></i>
                                Egreso
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2flujo_caja.php" class="encantador_enlace">
                                <i class="bi bi-activity icono_elegante"></i>
                                Caja
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="asistencias.php" class="encantador_enlace">
                                <i class="bi bi-clock icono_elegante"></i>
                                Asistencias
                            </a>
                        </li>
                        <li class="distinguido_item">
                            <a href="prueba2documento.php" class="encantador_enlace">
                                <i class="bi bi-file-earmark icono_elegante"></i>
                                Documentos
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="row align-items-center mb-4">
            <div class="col-md-8">
                <h1 class="mb-0">
                    <i class="bi bi-receipt"></i> Sistema de Cobranza con Facturación Electrónica
                </h1>
            </div>
            <div class="col-md-4 text-end">
                <a href="cobranzaexcel.php" class="btn btn-success btn-lg" target="_blank">
                    <i class="bi bi-file-earmark-excel-fill"></i> Descargar Excel
                </a>
            </div>
        </div>

        <!-- Mostrar mensajes -->
        <?php if (!empty($_pago_flash)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_pago_flash); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Pestañas de navegación -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="registro-tab" data-bs-toggle="tab" data-bs-target="#registro" type="button">
                    <i class="bi bi-cash-coin"></i> Registro de Pagos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="resumen-tab" data-bs-toggle="tab" data-bs-target="#resumen" type="button">
                    <i class="bi bi-people"></i> Resumen de Clientes
                </button>
            </li>
        </ul>

        <div class="tab-content" id="myTabContent">
            <!-- Pestaña de Registro de Pagos -->
            <div class="tab-pane fade show active" id="registro" role="tabpanel">
                <!-- Búsqueda de cliente -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">
                            <i class="bi bi-search"></i> Buscar Cliente
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="dni_busqueda" class="form-label">DNI del Cliente</label>
                                    <input type="text" class="form-control" id="dni_busqueda" name="dni_busqueda" 
                                           placeholder="Ingrese DNI (8 dígitos) o RUC (11 dígitos)" 
                                           value="<?php echo isset($_POST['dni_busqueda']) ? htmlspecialchars($_POST['dni_busqueda']) : ''; ?>" 
                                           required>
                                    <div class="form-text">
                                        <i class="bi bi-info-circle"></i> Ingrese el DNI completo del cliente
                                    </div>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" name="buscar_dni" class="btn btn-primary w-100">
                                        <i class="bi bi-search"></i> Buscar Cliente
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Selector de lotes para clientes con múltiples propiedades -->
                <?php if ($mostrarSelectorLotes && !empty($multipleLotes)): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark">
                            <h3 class="mb-0">Seleccionar Lote</h3>
                        </div>
                        <div class="card-body">
                            <p class="alert alert-info">Este cliente tiene múltiples lotes. Por favor, seleccione el lote que desea administrar:</p>
                            
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Manzana</th>
                                            <th>Lote</th>
                                            <th>Precio</th>
                                            <th>Estado</th>
                                            <th>Total Pagado</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($multipleLotes as $lote): ?>
                                            <tr>
                                                <td><?php echo $lote['manzana']; ?></td>
                                                <td><?php echo $lote['lote']; ?></td>
                                                <td>S/. <?php echo formatearMonto($lote['precio_lote'], 2); ?></td>
                                                <td><?php echo $lote['estado']; ?></td>
                                                <td>S/. <?php echo formatearMonto($lote['total_pagado'], 2); ?></td>
                                                <td>
                                                    <form method="POST" action="">
                                                        <input type="hidden" name="cliente_id" value="<?php echo $lote['id']; ?>">
                                                        <button type="submit" name="seleccionar_lote" class="btn btn-primary">
                                                            <i class="bi bi-check-circle"></i> Seleccionar
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Formulario de registro de pago con facturación -->
                <?php if ($mostrarFormulario && $clienteEncontrado): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h3 class="mb-0">
                                <i class="bi bi-cash-coin"></i> Registrar Pago con Facturación
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Información del cliente -->
                            <div class="client-info mb-4">
                                <h5 class="text-primary mb-3">
                                    <i class="bi bi-person-circle"></i> Información del Cliente
                                </h5>
                                <div class="row">
                                    <div class="col-md-4">
                                        <p><strong>Cliente:</strong><br><?php echo htmlspecialchars($clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos']); ?></p>
                                        <p><strong>DNI/RUC:</strong><br><?php echo htmlspecialchars($clienteEncontrado['dni']); ?>
                                            <?php if (strlen($clienteEncontrado['dni']) == 8): ?>
                                                <small class="text-muted">(DNI - Persona Natural)</small>
                                            <?php elseif (strlen($clienteEncontrado['dni']) == 11): ?>
                                                <small class="text-muted">(RUC - Empresa)</small>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-4">
                                        <p><strong>Lote:</strong><br><?php echo htmlspecialchars($clienteEncontrado['manzana'] . '-' . $clienteEncontrado['lote']); ?></p>
                                        <p><strong>Precio Total:</strong><br>S/. <?php echo number_format($clienteEncontrado['precio_lote'], 2); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p><strong>Total Pagado:</strong><br>
                                            <span class="text-success">S/. <?php echo number_format($clienteEncontrado['total_pagado'], 2); ?></span>
                                        </p>
                                        <p><strong>Saldo Pendiente:</strong><br>
                                            <span class="<?php echo $clienteEncontrado['precio_restante'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                                S/. <?php echo number_format($clienteEncontrado['precio_restante'], 2); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <?php if ($clienteEncontrado['precio_restante'] <= 0): ?>
                                    <div class="alert alert-success">
                                        <i class="bi bi-check-circle"></i> <strong>¡Lote pagado completamente!</strong>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Formulario de pago -->
                            <form method="POST" action="" id="formPago">
                                <input type="hidden" name="cliente_dni" value="<?php echo htmlspecialchars($clienteEncontrado['dni']); ?>">
                                <input type="hidden" name="cliente_lote_id" value="<?php echo $clienteEncontrado['id']; ?>">
                                
                                <h5 class="text-primary mb-3">
                                    <i class="bi bi-credit-card"></i> Datos del Pago
                                </h5>
                                
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label for="fecha_pago" class="form-label">Fecha de Pago *</label>
                                        <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" 
                                               value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="monto" class="form-label">Monto (S/) *</label>
                                        <div class="input-group">
                                            <span class="input-group-text">S/.</span>
                                            <input type="number" step="0.01" class="form-control" id="monto" name="monto" 
                                                   placeholder="0.00" min="1.00" required>
                                        </div>
                                        <div class="form-text">
                                            Saldo pendiente: S/. <?php echo number_format($clienteEncontrado['precio_restante'], 2); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="estado" class="form-label">Estado del Pago *</label>
                                        <select class="form-select" id="estado" name="estado" onchange="mostrarCamposAdicionales()" required>
                                            <option value="pagado" selected>Pagado</option>
                                        <option value="amortizacion">💰 Amortización (Abono a Capital)</option>
                                            <option value="financiado">Financiado</option>
                                            <option value="contado">Al Contado</option>
                                            <option value="reservado">Reservado</option>
                                            <option value="ajuste_cuota">Ajustar Cuota</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div id="campo-interes" class="col-md-4" style="display:none;">
                                    <label class="form-label fw-bold text-info"><i class="fas fa-percent"></i> Financiamiento</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Tasa %</span>
                                        <input type="number" step="0.01" min="0" max="100" class="form-control" id="tasa_interes_cob" name="tasa_interes"
                                            value="<?php echo htmlspecialchars($clienteEncontrado['tasa_interes'] ?? 0); ?>"
                                            oninput="calcularCuotaAutomatica()" placeholder="0.00">
                                        <span class="input-group-text">Plazo</span>
                                        <input type="number" min="1" max="360" class="form-control" id="plazo_meses_cob" name="plazo_meses"
                                            value="<?php echo htmlspecialchars($clienteEncontrado['plazo_meses'] ?? 12); ?>"
                                            oninput="calcularCuotaAutomatica()" placeholder="12">
                                        <span class="input-group-text">m</span>
                                    </div>
                                    <small class="text-muted">Cuota se calcula automáticamente</small>
                                </div>

                                <div id="campo-cuotas" class="col-md-4" style="display:none;">
                                        <label for="numero_cuotas" class="form-label">Número de Cuotas</label>
                                        <select class="form-select" id="numero_cuotas" name="numero_cuotas">
                                            <?php for ($i = 1; $i <= 24; $i++): ?>
                                                <option value="<?php echo $i; ?>" <?php echo $i == 12 ? 'selected' : ''; ?>><?php echo $i; ?> cuota<?php echo $i > 1 ? 's' : ''; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    
                                    <div id="campo-inicial" class="col-md-4" style="display:none;">
                                        <label for="pago_inicial" class="form-label">Pago Inicial</label>
                                        <input type="number" step="0.01" class="form-control" id="pago_inicial" name="pago_inicial" placeholder="Ingrese pago inicial">
                                    </div>
                                    
                                    <div id="campo-reserva" class="col-md-4" style="display:none;">
                                        <label for="monto_reserva" class="form-label">Monto de Reserva</label>
                                        <input type="number" step="0.01" class="form-control" id="monto_reserva" name="monto_reserva" placeholder="Ingrese monto de reserva">
                                    </div>
                                    
                                    <div class="col-md-4">
                                        <label for="notas" class="form-label">Notas y Observaciones</label>
                                        <textarea class="form-control" id="notas" name="notas" rows="3" 
                                                  placeholder="Observaciones adicionales del pago..."></textarea>
                                    </div>
                                </div>

                                <!-- SECCIÓN DE FACTURACIÓN ELECTRÓNICA -->
                                <div class="tipo-comprobante-selector">
                                    <h5 class="mb-3">
                                        <i class="bi bi-receipt"></i> Facturación Electrónica SUNAT
                                    </h5>
                                    
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="emitir_comprobante" name="emitir_comprobante" 
                                               value="1" onchange="toggleTipoComprobante()">
                                        <label class="form-check-label" for="emitir_comprobante">
                                            <strong>Emitir comprobante electrónico automáticamente</strong>
                                        </label>
                                        <div class="form-text">
                                            El comprobante se enviará directamente a SUNAT tras registrar el pago
                                        </div>
                                    </div>
                                    
                                    <div id="tipo_comprobante_options" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="tipo_comprobante" 
                                                           id="tipo_boleta" value="BOLETA" 
                                                           <?php echo (strlen($clienteEncontrado['dni']) == 8) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="tipo_boleta">
                                                        <strong><i class="bi bi-receipt"></i> Boleta de Venta</strong>
                                                        <br><small class="text-muted">Para personas naturales con DNI (8 dígitos)</small>
                                                        <?php if (strlen($clienteEncontrado['dni']) == 8): ?>
                                                            <br><small class="text-success"><i class="bi bi-check"></i> Recomendado para este cliente</small>
                                                        <?php endif; ?>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="tipo_comprobante" 
                                                           id="tipo_factura" value="FACTURA"
                                                           <?php echo (strlen($clienteEncontrado['dni']) == 11) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="tipo_factura">
                                                        <strong><i class="bi bi-file-text"></i> Factura</strong>
                                                        <br><small class="text-muted">Para empresas con RUC (11 dígitos)</small>
                                                        <?php if (strlen($clienteEncontrado['dni']) == 11): ?>
                                                            <br><small class="text-success"><i class="bi bi-check"></i> Recomendado para este cliente</small>
                                                        <?php endif; ?>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="alert alert-info mt-3">
                                            <i class="bi bi-info-circle"></i>
                                            <strong>Información importante:</strong>
                                            <ul class="mb-0 mt-2">
                                                <li>El comprobante se emitirá automáticamente después de registrar el pago exitosamente</li>
                                                <li>Se enviará directamente a SUNAT para su validación</li>
                                                <li>Los archivos PDF y XML estarán disponibles inmediatamente</li>
                                                <li>Verifique que el tipo de documento coincida con el tipo de comprobante</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button type="submit" name="registrar_pago" class="btn btn-success btn-lg">
                                        <i class="bi bi-cash-coin"></i> Registrar Pago
                                        <span id="texto_comprobante" style="display: none;"> y Emitir Comprobante</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Historial de pagos con opciones de facturación -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h3 class="mb-0">
                                <i class="bi bi-clock-history"></i> Historial de Pagos y Comprobantes
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (count($historialPagos) > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th><i class="bi bi-calendar"></i> Fecha</th>
                                                <th><i class="bi bi-cash"></i> Monto</th>
                                                <th><i class="bi bi-flag"></i> Estado</th>
                                                <th><i class="bi bi-receipt"></i> Comprobante</th>
                                                <th><i class="bi bi-gear"></i> Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($historialPagos as $pago): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></strong>
                                                        <br><small class="text-muted"><?php echo date('H:i', strtotime($pago['fecha_registro'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <strong class="text-success">S/. <?php echo formatearMonto($pago['monto'], 2); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = '';
                                                        switch($pago['estado']) {
                                                            case 'pagado': $badgeClass = 'bg-success'; break;
                                                            case 'pendiente': $badgeClass = 'bg-warning text-dark'; break;
                                                            case 'financiado': $badgeClass = 'bg-info'; break;
                                                            case 'reservado': $badgeClass = 'bg-secondary'; break;
                                                            case 'contado': $badgeClass = 'bg-primary'; break;
                                                            default: $badgeClass = 'bg-light text-dark';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $badgeClass; ?>">
                                                            <?php echo ucfirst($pago['estado']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($pago['numero_comprobante'])): ?>
                                                            <div class="comprobante-info">
                                                                <strong><?php echo $pago['tipo_comprobante']; ?>:</strong> 
                                                                <code><?php echo $pago['numero_comprobante']; ?></code>
                                                                <br>
                                                                <?php if ($pago['estado_comprobante'] == 'ACTIVO'): ?>
                                                                    <span class="badge bg-success">
                                                                        <i class="bi bi-check-circle"></i> Válido SUNAT
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-danger">
                                                                        <i class="bi bi-x-circle"></i> Rechazado
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <span class="text-muted">
                                                                <i class="bi bi-dash-circle"></i> Sin comprobante
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group-vertical btn-group-sm" role="group">
                                                            <?php if (empty($pago['numero_comprobante'])): ?>
                                                                <!-- Botón para emitir comprobante si no tiene -->
                                                                <button type="button" class="btn btn-primary btn-facturacion" 
                                                                        onclick="mostrarModalComprobante(<?php echo $pago['id']; ?>, '<?php echo $clienteEncontrado['dni']; ?>', '<?php echo htmlspecialchars($clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos']); ?>')">
                                                                    <i class="bi bi-receipt"></i> Emitir Comprobante
                                                                </button>
                                                            <?php else: ?>
                                                                <!-- Opciones si ya tiene comprobante -->
                                                                <?php if (!empty($pago['ruta_pdf'])): ?>
                                                                    <a href="<?php echo $pago['ruta_pdf']; ?>" target="_blank" class="btn btn-success btn-facturacion">
                                                                        <i class="bi bi-file-pdf"></i> Ver PDF
                                                                    </a>
                                                                <?php endif; ?>
                                                                
                                                                <?php if (!empty($pago['ruta_xml'])): ?>
                                                                    <a href="<?php echo $pago['ruta_xml']; ?>" target="_blank" class="btn btn-info btn-facturacion">
                                                                        <i class="bi bi-file-code"></i> Descargar XML
                                                                    </a>
                                                                <?php endif; ?>
                                                                
                                                                <button type="button" class="btn btn-secondary btn-facturacion" 
                                                                        onclick="mostrarDetalleComprobante('<?php echo $pago['numero_comprobante']; ?>', '<?php echo $pago['codigo_hash']; ?>', '<?php echo $pago['descripcion_respuesta_sunat']; ?>')">
                                                                    <i class="bi bi-info-circle"></i> Ver Detalles
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Resumen de pagos -->
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <div class="alert alert-light">
                                            <div class="row text-center">
                                                <div class="col-md-3">
                                                    <strong>Total de Pagos:</strong><br>
                                                    <span class="text-primary"><?php echo count($historialPagos); ?></span>
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>Monto Total:</strong><br>
                                                    <span class="text-success">S/. <?php echo number_format($clienteEncontrado['total_pagado'], 2); ?></span>
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>Comprobantes Emitidos:</strong><br>
                                                    <span class="text-info">
                                                        <?php 
                                                        $comprobantesEmitidos = 0;
                                                        foreach($historialPagos as $pago) {
                                                            if (!empty($pago['numero_comprobante'])) $comprobantesEmitidos++;
                                                        }
                                                        echo $comprobantesEmitidos;
                                                        ?>
                                                    </span>
                                                </div>
                                                <div class="col-md-3">
                                                    <strong>Saldo Restante:</strong><br>
                                                    <span class="<?php echo $clienteEncontrado['precio_restante'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                                        S/. <?php echo number_format($clienteEncontrado['precio_restante'], 2); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info text-center">
                                    <i class="bi bi-info-circle fs-1 d-block mb-3"></i>
                                    <h5>No hay registros de pagos</h5>
                                    <p class="mb-0">Este cliente aún no tiene pagos registrados. Registre el primer pago usando el formulario anterior.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pestaña de Resumen de Clientes -->
            <div class="tab-pane fade" id="resumen" role="tabpanel">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h3 class="mb-0">
                            <i class="bi bi-people"></i> Resumen General de Clientes
                        </h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($todosLosClientes) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="tablaClientes">
                                    <thead>
                                        <tr>
                                            <th>Apellidos</th>
                                            <th>Nombres</th>
                                            <th>DNI</th>
                                            <th>Manzana</th>
                                            <th>Lote</th>
                                            <th>Precio Lote</th>
                                            <th>Cuota</th>
                                            <th>F. Límite Pago</th>
                                            <th>Fecha de Pago</th>
                                            <th>Estado</th>
                                            <th>Total Pagado</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $clientesYaMostrados = [];
                                        
                                        foreach ($todosLosClientes as $cliente): 
                                            if (!in_array($cliente['id'], $clientesYaMostrados)):
                                                $clientesYaMostrados[] = $cliente['id'];
                                        ?>
                                            <tr>
                                                <td><?php echo $cliente['apellidos']; ?></td>
                                                <td><?php echo $cliente['nombres']; ?></td>
                                                <td><?php echo $cliente['dni']; ?></td>
                                                <td><?php echo $cliente['manzana']; ?></td>
                                                <td><?php echo $cliente['lote']; ?></td>
                                                <td>S/. <?php echo formatearMonto($cliente['precio_lote']); ?></td>
                                                <td>S/. <?php echo formatearMonto($cliente['cuota_mensual'], 2); ?></td>
                                                <td>
                                                <?php if (!empty($cliente['fecha_limite_pago'])): ?>
                                                    <?php
                                                        $hoy = date('Y-m-d');
                                                        $limite = $cliente['fecha_limite_pago'];
                                                        $claseColor = ($limite < $hoy) ? 'text-danger fw-bold' : 'text-success';
                                                    ?>
                                                    <span class="<?php echo $claseColor; ?>">
                                                        <?php echo date('d/m/Y', strtotime($limite)); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                        echo !empty($cliente['ultima_fecha_pago']) && $cliente['ultima_fecha_pago'] !== '-' ?
                                                            date('d/m/Y', strtotime($cliente['ultima_fecha_pago'])) :
                                                            '';
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($cliente['ultimo_estado'] == 'pagado'): ?>
                                                        <span class="badge bg-success">Pagado</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'pendiente'): ?>
                                                        <span class="badge bg-warning">Pendiente</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'financiamiento' || $cliente['ultimo_estado'] == 'financiado'): ?>
                                                        <span class="badge bg-info">Financiamiento</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'reservado'): ?>
                                                        <span class="badge bg-secondary">Reservado</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'atrasado'): ?>
                                                        <span class="badge bg-danger">Atrasado</span>
                                                    <?php elseif ($cliente['ultimo_estado'] == 'sin_pagos'): ?>
                                                        <span class="badge bg-light text-dark">Sin pagos</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary"><?php echo ucfirst($cliente['ultimo_estado']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>S/. <?php echo formatearMonto($cliente['total_pagado'], 2); ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <form method="POST" action="">
                                                            <input type="hidden" name="dni_busqueda" value="<?php echo $cliente['dni']; ?>">
                                                            <button type="submit" name="buscar_dni" class="btn btn-sm btn-primary me-1">
                                                                <i class="bi bi-search"></i> Ver
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="">
                                                            <input type="hidden" name="cliente_dni" value="<?php echo $cliente['dni']; ?>">
                                                            <input type="hidden" name="cliente_lote_id" value="<?php echo $cliente['id']; ?>">
                                                            <input type="hidden" name="monto" value="<?php echo $cliente['cuota_mensual']; ?>">
                                                            <input type="hidden" name="fecha_pago" value="<?php echo date('Y-m-d'); ?>">
                                                            <input type="hidden" name="estado" value="pagado">
                                                            <input type="hidden" name="notas" value="Pago rápido desde resumen">
                                                            <button type="submit" name="registrar_pago" class="btn btn-sm btn-success">
                                                                <i class="bi bi-cash"></i> Pagar
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php 
                                            endif; 
                                        endforeach; 
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                No hay clientes registrados en el sistema.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal para emitir comprobante individual -->
    <div class="modal fade" id="modalComprobante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-comprobante">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-receipt"></i> Emitir Comprobante Electrónico
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="pago_id" id="modal_pago_id">
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Cliente:</strong> <span id="modal_cliente_info"></span>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Tipo de Comprobante</strong></label>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_comprobante_individual" 
                                               id="modal_boleta" value="BOLETA" checked>
                                        <label class="form-check-label" for="modal_boleta">
                                            <strong><i class="bi bi-receipt"></i> Boleta de Venta</strong>
                                            <br><small class="text-muted">Para personas naturales (DNI)</small>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tipo_comprobante_individual" 
                                               id="modal_factura" value="FACTURA">
                                        <label class="form-check-label" for="modal_factura">
                                            <strong><i class="bi bi-file-text"></i> Factura</strong>
                                            <br><small class="text-muted">Para empresas (RUC)</small>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            <strong>Importante:</strong> Verifique que el tipo de documento del cliente (DNI/RUC) 
                            corresponda con el tipo de comprobante seleccionado. El comprobante se enviará 
                            automáticamente a SUNAT.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancelar
                        </button>
                        <button type="submit" name="emitir_comprobante_individual" class="btn btn-primary">
                            <i class="bi bi-send"></i> Emitir Comprobante
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para ver detalles de comprobante -->
    <div class="modal fade" id="modalDetalleComprobante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-info-circle"></i> Detalles del Comprobante Electrónico
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="detalle_comprobante_content">
                        <!-- Se carga dinámicamente -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para mostrar/ocultar opciones de comprobante
        function toggleTipoComprobante() {
            const checkbox = document.getElementById('emitir_comprobante');
            const options = document.getElementById('tipo_comprobante_options');
            const textoComprobante = document.getElementById('texto_comprobante');
            
            if (checkbox.checked) {
                options.style.display = 'block';
                textoComprobante.style.display = 'inline';
            } else {
                options.style.display = 'none';
                textoComprobante.style.display = 'none';
            }
        }
        
        // Función para mostrar/ocultar campos adicionales según el estado
        function mostrarCamposAdicionales() {
            var estado = document.getElementById("estado").value;
            var campoInicial = document.getElementById("campo-inicial");
            var campoReserva = document.getElementById("campo-reserva");
            var campoCuotas = document.getElementById("campo-cuotas");
            
            // Ocultar todos los campos adicionales
            const campoInteres = document.getElementById("campo-interes");
        if (campoInicial) campoInicial.style.display  = "none";
        if (campoInteres) campoInteres.style.display   = "none";
            if (campoReserva) campoReserva.style.display = "none";
            if (campoCuotas) campoCuotas.style.display = "none";
            
            if (estado === "financiado") {
                if (campoInicial)  campoInicial.style.display  = "block";
            if (campoInteres)  campoInteres.style.display  = "block";
                if (campoCuotas) campoCuotas.style.display = "block";
            } else if (estado === "reservado") {
                if (campoReserva) campoReserva.style.display = "block";
            }
        }
        
        // Función para mostrar modal de comprobante
        function mostrarModalComprobante(pagoId, clienteDni, clienteNombre) {
            document.getElementById('modal_pago_id').value = pagoId;
            document.getElementById('modal_cliente_info').innerHTML = 
                clienteNombre + '<br><small class="text-muted">DNI/RUC: ' + clienteDni + '</small>';
            
            // Sugerir tipo de comprobante según el DNI
            if (clienteDni.length === 8) {
                document.getElementById('modal_boleta').checked = true;
            } else if (clienteDni.length === 11) {
                document.getElementById('modal_factura').checked = true;
            }
            
            const modal = new bootstrap.Modal(document.getElementById('modalComprobante'));
            modal.show();
        }
        
        // Función para mostrar detalles del comprobante
        function mostrarDetalleComprobante(numeroComprobante, codigoHash, descripcionSunat) {
            const content = document.getElementById('detalle_comprobante_content');
            const estadoHtml = descripcionSunat && descripcionSunat.toLowerCase().includes('aceptad') ? 
                '<span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> Aceptado por SUNAT</span>' :
                '<span class="badge bg-success fs-6"><i class="bi bi-check-circle"></i> Válido en SUNAT</span>';
            
            content.innerHTML = `
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h6 class="card-title"><i class="bi bi-receipt"></i> Información del Comprobante</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Número de Comprobante:</strong><br>
                                        <code class="fs-5">${numeroComprobante}</code></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Estado:</strong><br>
                                        ${estadoHtml}</p>
                                    </div>
                                </div>
                                ${codigoHash ? `
                                <p><strong>Código Hash (Verificación):</strong><br>
                                <code style="font-size: 0.8em; word-break: break-all;">${codigoHash}</code></p>
                                ` : ''}
                                ${descripcionSunat ? `
                                <p><strong>Respuesta SUNAT:</strong><br>
                                <span class="text-success">${descripcionSunat}</span></p>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle"></i>
                    <strong>Información:</strong> Este comprobante fue emitido correctamente y se encuentra 
                    registrado en SUNAT. Los archivos PDF y XML están disponibles para descarga.
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('modalDetalleComprobante'));
            modal.show();
        }
        
        // Inicializar eventos cuando se carga la página
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el selector de estado
            const estadoSelect = document.getElementById("estado");
            if (estadoSelect) {
                mostrarCamposAdicionales();
                estadoSelect.addEventListener('change', mostrarCamposAdicionales);
            }
            
            // Validar DNI/RUC para tipo de comprobante
            const dniInput = document.getElementById('dni_busqueda');
            if (dniInput) {
                dniInput.addEventListener('input', function() {
                    // Solo permitir números
                    this.value = this.value.replace(/[^0-9]/g, '');
                    
                    // Limitar longitud
                    if (this.value.length > 11) {
                        this.value = this.value.slice(0, 11);
                    }
                });
            }
            
            // Validar monto
            const montoInput = document.getElementById('monto');
            if (montoInput) {
                montoInput.addEventListener('input', function() {
                    const valor = parseFloat(this.value);
                    if (valor < 1.00) {
                        this.setCustomValidity('El monto mínimo es S/. 1.00');
                    } else {
                        this.setCustomValidity('');
                    }
                });
            }
            
            // Auto-focus en el campo de búsqueda
            const dniSearchInput = document.getElementById('dni_busqueda');
            if (dniSearchInput) {
                dniSearchInput.focus();
            }
        });
        
        // Confirmar emisión de comprobante
        const formPago = document.getElementById('formPago');
        if (formPago) {
            formPago.addEventListener('submit', function(e) {
                const emitirCheckbox = document.getElementById('emitir_comprobante');
                if (emitirCheckbox && emitirCheckbox.checked) {
                    const tipoComprobanteElement = document.querySelector('input[name="tipo_comprobante"]:checked');
                    if (tipoComprobanteElement) {
                        const tipoComprobante = tipoComprobanteElement.value;
                        const confirmacion = confirm(
                            '¿Está seguro de que desea registrar el pago y emitir ' + 
                            (tipoComprobante === 'BOLETA' ? 'la boleta' : 'la factura') + 
                            ' electrónica?\n\nEsta acción enviará el comprobante directamente a SUNAT.'
                        );
                        if (!confirmacion) {
                            e.preventDefault();
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>