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

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8");

// ==================== FUNCIONES DE FACTURACIÓN SUNAT ====================

function crearTablasFacturacion($conn) {
    // Crear tabla de numeración de comprobantes
    $conn->query("CREATE TABLE IF NOT EXISTS comprobantes_numeracion (
        id INT AUTO_INCREMENT PRIMARY KEY,
        serie VARCHAR(10) NOT NULL,
        tipo_comprobante VARCHAR(20) NOT NULL,
        ultimo_numero INT NOT NULL DEFAULT 0,
        fecha_ultimo TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_serie (serie, tipo_comprobante)
    )");
    
    // Crear tabla de comprobantes electrónicos
    $conn->query("CREATE TABLE IF NOT EXISTS comprobantes_electronicos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cliente_lote_id INT NOT NULL,
        cliente_dni VARCHAR(20),
        cliente_nombres VARCHAR(200),
        tipo_comprobante VARCHAR(20) NOT NULL,
        numero_comprobante VARCHAR(30) NOT NULL UNIQUE,
        serie VARCHAR(10) NOT NULL,
        correlativo VARCHAR(10) NOT NULL,
        fecha_emision DATE NOT NULL,
        fecha_vencimiento DATE,
        monto_base DECIMAL(10,2) NOT NULL,
        monto_igv DECIMAL(10,2) NOT NULL,
        monto_total DECIMAL(10,2) NOT NULL,
        moneda VARCHAR(3) DEFAULT 'PEN',
        estado_sunat VARCHAR(20) NOT NULL,
        estado_comprobante VARCHAR(20) DEFAULT 'ACTIVO',
        codigo_respuesta_sunat VARCHAR(10),
        descripcion_respuesta_sunat TEXT,
        codigo_hash VARCHAR(255),
        ruta_xml TEXT,
        ruta_cdr TEXT,
        ruta_pdf TEXT,
        xml_base64 LONGTEXT,
        cdr_base64 LONGTEXT,
        pago_id INT DEFAULT NULL,
        usuario_emision VARCHAR(100),
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (cliente_lote_id),
        INDEX (cliente_dni),
        INDEX (pago_id),
        INDEX (tipo_comprobante),
        INDEX (estado_comprobante),
        INDEX (fecha_emision)
    )");
    
    // Verificar y crear tablas base si no existen
    $conn->query("CREATE TABLE IF NOT EXISTS clientes (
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
        INDEX (dni),
        INDEX (manzana, lote)
    )");
    
    $conn->query("CREATE TABLE IF NOT EXISTS pagos (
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
        INDEX (cliente_dni),
        INDEX (cliente_lote_id),
        INDEX (comprobante_id),
        INDEX (fecha_pago)
    )");
    
    // Agregar columna comprobante_id a la tabla pagos si no existe
    $checkColumn = $conn->query("SHOW COLUMNS FROM pagos LIKE 'comprobante_id'");
    if ($checkColumn->num_rows == 0) {
        $conn->query("ALTER TABLE pagos ADD COLUMN comprobante_id INT DEFAULT NULL");
        $conn->query("ALTER TABLE pagos ADD INDEX (comprobante_id)");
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
        
        // Log para debug (opcional - remover en producción)
        error_log("Datos enviados a API: " . json_encode($datosComprobante));
        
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
        
        // Log de la respuesta para debug
        error_log("Respuesta de API (HTTP $httpCode): " . $response);
        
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
        
        // Log de la estructura de respuesta
        error_log("Estructura de respuesta completa: " . json_encode($responseData, JSON_PRETTY_PRINT));
        
        // Manejar diferentes formatos de respuesta
        $codigoSunat = null;
        $descripcionSunat = '';
        $datosRespuesta = null;
        
        // Explorar la estructura de datos recibida
        if (isset($responseData['data']) && is_array($responseData['data'])) {
            $dataContent = $responseData['data'];
            error_log("Contenido de 'data': " . json_encode($dataContent, JSON_PRETTY_PRINT));
            
            // Formato 1: data->respuesta_sunat_codigo
            if (isset($dataContent['respuesta_sunat_codigo'])) {
                $codigoSunat = $dataContent['respuesta_sunat_codigo'];
                $descripcionSunat = isset($dataContent['respuesta_sunat_descripcion']) ? $dataContent['respuesta_sunat_descripcion'] : '';
                $datosRespuesta = $dataContent;
            }
            // Formato 2: data->codigo_respuesta o similar
            elseif (isset($dataContent['codigo_respuesta'])) {
                $codigoSunat = $dataContent['codigo_respuesta'];
                $descripcionSunat = isset($dataContent['descripcion_respuesta']) ? $dataContent['descripcion_respuesta'] : '';
                $datosRespuesta = $dataContent;
            }
            // Formato 3: data->status o estado
            elseif (isset($dataContent['status'])) {
                if ($dataContent['status'] == 'success' || $dataContent['status'] == '1' || $dataContent['status'] === 1) {
                    $codigoSunat = '0';
                    $descripcionSunat = isset($dataContent['message']) ? $dataContent['message'] : 'Comprobante procesado correctamente';
                } else {
                    $codigoSunat = '1';
                    $descripcionSunat = isset($dataContent['message']) ? $dataContent['message'] : 'Error en el procesamiento';
                }
                $datosRespuesta = $dataContent;
            }
            // Formato 4: data->success
            elseif (isset($dataContent['success'])) {
                if ($dataContent['success'] === true || $dataContent['success'] === 'true' || $dataContent['success'] === 1) {
                    $codigoSunat = '0';
                    $descripcionSunat = isset($dataContent['message']) ? $dataContent['message'] : 'Comprobante procesado correctamente';
                } else {
                    $codigoSunat = '1';
                    $descripcionSunat = isset($dataContent['message']) ? $dataContent['message'] : 'Error en el procesamiento';
                }
                $datosRespuesta = $dataContent;
            }
            // Formato 5: Si data contiene directamente información del comprobante
            elseif (isset($dataContent['numero_comprobante']) || isset($dataContent['serie']) || isset($dataContent['correlativo'])) {
                // Asumir éxito si tiene datos del comprobante
                $codigoSunat = '0';
                $descripcionSunat = 'Comprobante generado correctamente';
                $datosRespuesta = $dataContent;
            }
            else {
                // Explorar todas las claves disponibles en data
                $availableKeys = array_keys($dataContent);
                error_log("Claves disponibles en 'data': " . json_encode($availableKeys));
                return ['success' => false, 'error' => 'Estructura desconocida en data. Claves encontradas: ' . implode(', ', $availableKeys)];
            }
        }
        // Formato 6: respuesta_sunat_codigo directo (sin data)
        elseif (isset($responseData['respuesta_sunat_codigo'])) {
            $codigoSunat = $responseData['respuesta_sunat_codigo'];
            $descripcionSunat = isset($responseData['respuesta_sunat_descripcion']) ? $responseData['respuesta_sunat_descripcion'] : '';
            $datosRespuesta = $responseData;
        }
        // Formato 7: success/error directo
        elseif (isset($responseData['success'])) {
            if ($responseData['success'] === true || $responseData['success'] === 'true') {
                $codigoSunat = '0';
                $descripcionSunat = isset($responseData['message']) ? $responseData['message'] : 'Comprobante procesado correctamente';
                $datosRespuesta = $responseData;
            } else {
                $codigoSunat = '1';
                $descripcionSunat = isset($responseData['message']) ? $responseData['message'] : 'Error desconocido';
                $datosRespuesta = $responseData;
            }
        }
        // Formato 8: error directo
        elseif (isset($responseData['error'])) {
            return ['success' => false, 'error' => 'Error de la API: ' . $responseData['error']];
        }
        // Formato 9: mensaje de error
        elseif (isset($responseData['mensaje'])) {
            return ['success' => false, 'error' => 'Error de la API: ' . $responseData['mensaje']];
        }
        else {
            // Último intento: explorar todas las claves de nivel superior
            $topLevelKeys = array_keys($responseData);
            error_log("Claves de nivel superior: " . json_encode($topLevelKeys));
            
            // Si solo hay 'data', intentar asumir éxito
            if (count($topLevelKeys) == 1 && $topLevelKeys[0] == 'data') {
                $codigoSunat = '0';
                $descripcionSunat = 'Respuesta procesada (formato no estándar)';
                $datosRespuesta = $responseData['data'];
            } else {
                return ['success' => false, 'error' => 'No se encontró código de respuesta SUNAT. Estructura completa: ' . json_encode($topLevelKeys) . '. Datos: ' . substr(json_encode($responseData), 0, 300)];
            }
        }
        
        if ($codigoSunat === null) {
            return ['success' => false, 'error' => 'No se pudo determinar el estado de la respuesta SUNAT'];
        }
        
        // Log detallado del estado final
        error_log("Estado final - Código SUNAT: $codigoSunat, Descripción: $descripcionSunat");
        
        // Preparar datos para insertar en BD (con valores por defecto si no existen)
        $stmt = $conn->prepare("INSERT INTO comprobantes_electronicos 
            (cliente_lote_id, cliente_dni, cliente_nombres, tipo_comprobante, numero_comprobante, 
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
            error_log("Error al insertar comprobante en BD: " . $stmt->error);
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
        error_log("Error en emitirComprobante: " . $e->getMessage());
        return ['success' => false, 'error' => 'Excepción: ' . $e->getMessage()];
    }
}

function formatearMonto($valor, $decimales = 2) {
    if ($valor === null || $valor === '' || !is_numeric($valor)) {
        return number_format(0, $decimales);
    }
    return number_format(floatval($valor), $decimales);
}

// Inicializar tablas de facturación
crearTablasFacturacion($conn);

// Inicializar variables
$mensaje = "";
$error = "";
$mostrarFormulario = false;
$clienteEncontrado = null;
$pagoRegistrado = false;
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'registro';

// ==================== PROCESAMIENTO DE BÚSQUEDA DE CLIENTE ====================

if (isset($_POST['buscar_dni'])) {
    $dni_busqueda = mysqli_real_escape_string($conn, trim($_POST['dni_busqueda']));
    
    if (empty($dni_busqueda)) {
        $error = "Por favor ingrese un DNI para buscar.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE dni LIKE ? LIMIT 1");
        $searchDni = "%{$dni_busqueda}%";
        $stmt->bind_param("s", $searchDni);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $clienteEncontrado = $resultado->fetch_assoc();
            $mostrarFormulario = true;
            $mensaje = "Cliente encontrado: " . $clienteEncontrado['nombres'] . ' ' . $clienteEncontrado['apellidos'];
        } else {
            $error = "No se encontró ningún cliente con ese DNI.";
        }
        $stmt->close();
    }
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
    
    // Verificar si se debe emitir comprobante
    $emitir_comprobante = isset($_POST['emitir_comprobante']) && $_POST['emitir_comprobante'] == '1';
    $tipo_comprobante = isset($_POST['tipo_comprobante']) ? $_POST['tipo_comprobante'] : 'BOLETA';
    
    if ($monto <= 0) {
        $error = "Por favor ingrese un monto válido mayor a cero.";
    } else {
        $notas = isset($_POST['notas']) ? mysqli_real_escape_string($conn, $_POST['notas']) : '';
        
        // Obtener datos del cliente
        $checkCliente = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
        $checkCliente->bind_param("i", $cliente_lote_id);
        $checkCliente->execute();
        $resultadoCliente = $checkCliente->get_result();
        
        if ($resultadoCliente->num_rows == 0) {
            $error = "No se encontró el lote seleccionado.";
            $checkCliente->close();
        } else {
            $clienteData = $resultadoCliente->fetch_assoc();
            $cliente_dni = $clienteData['dni'];
            $cliente_lote_id = $clienteData['id'];
            
            // Registrar el pago primero
            $stmtPago = $conn->prepare("INSERT INTO pagos (cliente_dni, cliente_lote_id, fecha_pago, fecha_inicio, fecha_final, monto, estado, notas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtPago->bind_param("sisssdss", $cliente_dni, $cliente_lote_id, $fecha_pago, $fecha_inicio, $fecha_final, $monto, $estado_pago, $notas);
            
            if ($stmtPago->execute()) {
                $pagoId = $conn->insert_id;
                $pagoRegistrado = true;
                
                // Actualizar totales del cliente
                $nuevoTotalPagado = $clienteData['total_pagado'] + $monto;
                $nuevoRestante = max(0, $clienteData['precio_lote'] - $nuevoTotalPagado);
                
                $updateCliente = $conn->prepare("UPDATE clientes SET total_pagado = ?, precio_restante = ? WHERE id = ?");
                $updateCliente->bind_param("ddi", $nuevoTotalPagado, $nuevoRestante, $cliente_lote_id);
                $updateCliente->execute();
                $updateCliente->close();
                
                $mensaje = "Pago registrado con éxito.";
                
                // Emitir comprobante si se solicitó
                if ($emitir_comprobante) {
                    $resultadoComprobante = emitirComprobante($clienteData, $monto, $tipo_comprobante, $conn, $pagoId);
                    
                    if ($resultadoComprobante['success']) {
                        $mensaje .= " " . $tipo_comprobante . " emitida: " . $resultadoComprobante['numero_comprobante'];
                    } else {
                        $mensaje .= " ADVERTENCIA: Error al emitir " . strtolower($tipo_comprobante) . ": " . $resultadoComprobante['error'];
                    }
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
        .client-info {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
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
        .modal-comprobante {
            max-width: 800px;
        }
        .form-check-input:checked {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        .tipo-comprobante-selector {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .card-header {
            font-weight: bold;
        }
        .alert {
            border-radius: 8px;
        }
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        .badge {
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">
            <i class="bi bi-receipt"></i> Sistema de Cobranza con Facturación Electrónica
        </h1>
        
        <!-- Mostrar mensajes -->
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
                
                <!-- Formulario de registro de pago con opción de facturación -->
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
                                        <select class="form-select" id="estado" name="estado" required>
                                            <option value="pagado" selected>Pagado</option>
                                            <option value="pendiente">Pendiente</option>
                                            <option value="financiado">Financiado</option>
                                            <option value="reservado">Reservado</option>
                                            <option value="contado">Al Contado</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-12">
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
                            <?php 
                            // Obtener historial de pagos con información de comprobantes
                            $stmtHistorial = $conn->prepare("
                                SELECT p.*, ce.numero_comprobante, ce.tipo_comprobante, ce.estado_comprobante,
                                       ce.ruta_pdf, ce.ruta_xml, ce.codigo_hash, ce.descripcion_respuesta_sunat
                                FROM pagos p 
                                LEFT JOIN comprobantes_electronicos ce ON p.comprobante_id = ce.id
                                WHERE p.cliente_lote_id = ? 
                                ORDER BY p.fecha_pago DESC, p.id DESC
                            ");
                            
                            $historialPagos = [];
                            if ($stmtHistorial) {
                                $stmtHistorial->bind_param("i", $clienteEncontrado['id']);
                                $stmtHistorial->execute();
                                $resultadoHistorial = $stmtHistorial->get_result();
                                
                                while ($pago = $resultadoHistorial->fetch_assoc()) {
                                    $historialPagos[] = $pago;
                                }
                                $stmtHistorial->close();
                            }
                            ?>
                            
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
                        <?php
                        // Obtener estadísticas generales
                        $statsQuery = $conn->query("
                            SELECT 
                                COUNT(*) as total_clientes,
                                SUM(precio_lote) as valor_total_lotes,
                                SUM(total_pagado) as total_recaudado,
                                SUM(precio_restante) as total_pendiente,
                                COUNT(CASE WHEN precio_restante <= 0 THEN 1 END) as lotes_pagados,
                                COUNT(CASE WHEN precio_restante > 0 THEN 1 END) as lotes_pendientes
                            FROM clientes
                        ");
                        
                        $stats = $statsQuery->fetch_assoc();
                        
                        $comprobantesQuery = $conn->query("
                            SELECT 
                                COUNT(*) as total_comprobantes,
                                COUNT(CASE WHEN estado_comprobante = 'ACTIVO' THEN 1 END) as comprobantes_validos,
                                COUNT(CASE WHEN tipo_comprobante = 'BOLETA' THEN 1 END) as total_boletas,
                                COUNT(CASE WHEN tipo_comprobante = 'FACTURA' THEN 1 END) as total_facturas
                            FROM comprobantes_electronicos
                        ");
                        
                        $statsComprobantes = $comprobantesQuery->fetch_assoc();
                        ?>
                        
                        <!-- Estadísticas generales -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-people fs-1"></i>
                                        <h3><?php echo number_format($stats['total_clientes']); ?></h3>
                                        <p class="mb-0">Total Clientes</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-cash-stack fs-1"></i>
                                        <h3>S/. <?php echo number_format($stats['total_recaudado'], 0); ?></h3>
                                        <p class="mb-0">Total Recaudado</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning text-dark">
                                    <div class="card-body text-center">
                                        <i class="bi bi-hourglass-split fs-1"></i>
                                        <h3>S/. <?php echo number_format($stats['total_pendiente'], 0); ?></h3>
                                        <p class="mb-0">Total Pendiente</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body text-center">
                                        <i class="bi bi-receipt fs-1"></i>
                                        <h3><?php echo number_format($statsComprobantes['total_comprobantes']); ?></h3>
                                        <p class="mb-0">Comprobantes Emitidos</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tabla de todos los clientes -->
                        <h4><i class="bi bi-list"></i> Lista Completa de Clientes</h4>
                        
                        <?php
                        $clientesQuery = $conn->query("
                            SELECT c.*, 
                                   COUNT(p.id) as total_pagos,
                                   COUNT(ce.id) as total_comprobantes
                            FROM clientes c 
                            LEFT JOIN pagos p ON c.id = p.cliente_lote_id 
                            LEFT JOIN comprobantes_electronicos ce ON p.comprobante_id = ce.id
                            GROUP BY c.id
                            ORDER BY c.apellidos, c.nombres
                        ");
                        ?>
                        
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>DNI/RUC</th>
                                        <th>Lote</th>
                                        <th>Precio Total</th>
                                        <th>Pagado</th>
                                        <th>Pendiente</th>
                                        <th>Progreso</th>
                                        <th>Comprobantes</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($cliente = $clientesQuery->fetch_assoc()): ?>
                                        <?php 
                                        $porcentajePago = ($cliente['precio_lote'] > 0) ? ($cliente['total_pagado'] / $cliente['precio_lote']) * 100 : 0;
                                        $progressClass = $porcentajePago >= 100 ? 'bg-success' : ($porcentajePago >= 50 ? 'bg-warning' : 'bg-danger');
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($cliente['nombres'] . ' ' . $cliente['apellidos']); ?></strong>
                                                <?php if (!empty($cliente['email'])): ?>
                                                    <br><small class="text-muted"><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($cliente['email']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($cliente['dni']); ?></code>
                                                <?php if (strlen($cliente['dni']) == 8): ?>
                                                    <br><small class="text-muted">DNI</small>
                                                <?php elseif (strlen($cliente['dni']) == 11): ?>
                                                    <br><small class="text-muted">RUC</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($cliente['manzana'] . '-' . $cliente['lote']); ?></strong>
                                            </td>
                                            <td>
                                                <strong>S/. <?php echo number_format($cliente['precio_lote'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="text-success">S/. <?php echo number_format($cliente['total_pagado'], 2); ?></span>
                                            </td>
                                            <td>
                                                <span class="<?php echo $cliente['precio_restante'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                                    S/. <?php echo number_format($cliente['precio_restante'], 2); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar <?php echo $progressClass; ?>" 
                                                         style="width: <?php echo min(100, $porcentajePago); ?>%">
                                                        <?php echo number_format($porcentajePago, 1); ?>%
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <span class="badge bg-primary"><?php echo $cliente['total_pagos']; ?> pagos</span>
                                                    <br>
                                                    <span class="badge bg-success"><?php echo $cliente['total_comprobantes']; ?> comprobantes</span>
                                                </div>
                                            </td>
                                            <td>
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="dni_busqueda" value="<?php echo $cliente['dni']; ?>">
                                                    <button type="submit" name="buscar_dni" class="btn btn-sm btn-primary">
                                                        <i class="bi bi-eye"></i> Ver Detalles
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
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
        
        // Validar DNI/RUC para tipo de comprobante
        document.addEventListener('DOMContentLoaded', function() {
            const dniInput = document.getElementById('dni_busqueda');
            const tipoBoletaRadio = document.getElementById('tipo_boleta');
            const tipoFacturaRadio = document.getElementById('tipo_factura');
            
            if (dniInput) {
                dniInput.addEventListener('input', function() {
                    const dni = this.value.trim();
                    if (dni.length === 8 && tipoBoletaRadio) {
                        tipoBoletaRadio.checked = true;
                    } else if (dni.length === 11 && tipoFacturaRadio) {
                        tipoFacturaRadio.checked = true;
                    }
                });
            }
            
            // Formato de DNI mientras se escribe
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
        
        // Auto-focus en el campo de búsqueda
        const dniSearchInput = document.getElementById('dni_busqueda');
        if (dniSearchInput) {
            dniSearchInput.focus();
        }
        
        // Función para formatear números en tiempo real
        function formatearNumero(input) {
            if (!input) return;
            let valor = input.value.replace(/[^\d.]/g, '');
            let partes = valor.split('.');
            if (partes.length > 2) {
                valor = partes[0] + '.' + partes.slice(1).join('');
            }
            if (partes[1] && partes[1].length > 2) {
                valor = partes[0] + '.' + partes[1].substring(0, 2);
            }
            input.value = valor;
        }
        
        // Aplicar formato al monto
        const montoInput = document.getElementById('monto');
        if (montoInput) {
            montoInput.addEventListener('input', function() {
                formatearNumero(this);
            });
            
            // Sugerencia de monto basada en el saldo pendiente
            const saldoPendiente = <?php echo isset($clienteEncontrado) ? $clienteEncontrado['precio_restante'] : 0; ?>;
            if (saldoPendiente > 0) {
                montoInput.placeholder = 'Ej: ' + saldoPendiente.toFixed(2);
            }
            
            // Alerta si el monto excede el saldo pendiente
            montoInput.addEventListener('blur', function() {
                const monto = parseFloat(this.value);
                if (monto > saldoPendiente && saldoPendiente > 0) {
                    if (confirm('El monto ingresado (S/. ' + monto.toFixed(2) + ') es mayor al saldo pendiente (S/. ' + saldoPendiente.toFixed(2) + ').\n\n¿Desea continuar?')) {
                        // Usuario confirma, continuar
                    } else {
                        this.value = saldoPendiente.toFixed(2);
                    }
                }
            });
        }
    </script>
</body>
</html>