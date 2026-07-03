<?php
/**
 * INTEGRACIÓN SUNAT PARA SISTEMA DE COBRANZA
 * Archivo: includes/sunat_integration.php
 */

require_once 'sunat_config.php';

class SunatIntegration {
    private $conn;
    private $ambiente;
    private $generadorXML;
    
public function __construct($conn, $ambiente = 'produccion') {
    $this->conn = $conn;
    $this->ambiente = $ambiente;
    $this->generadorXML = new GeneradorXMLSunatCorregido();
    
    // Verificar tabla y agregar campo hash si es necesario
    $this->verificarTablaComprobantes();
}
    
    /**
     * Generar comprobante electrónico para un pago
     */
    public function generarComprobanteParaPago($pagoId, $clienteId, $monto, $concepto = 'Pago de cuota mensual') {
        try {
            error_log("🚀 INICIANDO GENERACIÓN DE COMPROBANTE - Pago: $pagoId, Cliente: $clienteId, Monto: $monto");
            
            // 1. Verificar configuración
            $errores = SunatConfig::verificarConfiguracion();
            if (!empty($errores)) {
                throw new Exception("Errores de configuración: " . implode(", ", $errores));
            }
            
            // 2. Obtener datos del cliente
            $cliente = $this->obtenerDatosCliente($clienteId);
            if (!$cliente) {
                throw new Exception("Cliente no encontrado con ID: $clienteId");
            }
            
            // 3. Determinar tipo de comprobante
            $tipoComprobante = $this->determinarTipoComprobante($monto, $cliente['dni']);
            
            // 4. Obtener siguiente número
            $numeroData = $this->obtenerSiguienteNumero($tipoComprobante);
            
            // 5. Calcular impuestos
            $impuestos = $this->calcularImpuestos($monto);
            
            // 6. ✅ CORRECCIÓN: Preparar datos COMPLETOS con tipo_operacion
           $datosComprobante = $this->prepararDatosComprobanteCompleto(
            $tipoComprobante, 
            $numeroData, 
            $cliente, 
            $monto, 
            $concepto, 
            $impuestos
            );
            $this->validarTipoOperacion($datosComprobante);
        
        // Debug detallado
        error_log("=== DEBUG DATOS COMPROBANTE ===");
        error_log("Tipo documento: " . $datosComprobante['tipo_documento']);
        error_log("Tipo operación: " . $datosComprobante['tipo_operacion']);
        error_log("Profile ID: " . $datosComprobante['profile_id']);
        error_log("Profile Execution: " . $datosComprobante['profile_execution_id']);
            // 7. Guardar comprobante en BD
            $comprobanteId = $this->guardarComprobante($clienteId, $pagoId, $datosComprobante);
            
            // 8. ✅ CORRECCIÓN: Generar XML con todos los elementos obligatorios
            $xmlGenerado = $this->generadorXML->generarXMLComprobante($datosComprobante);
            
            // 9. Validar XML generado
            if (!$this->validarXMLCompleto($xmlGenerado)) {
    throw new Exception("XML generado no es válido");
}
            
            // 10. Actualizar con XML generado
            $this->actualizarXML($comprobanteId, $xmlGenerado);
            
            // 11. Intentar enviar a SUNAT
            $this->procesarEnvioSunat($comprobanteId, $xmlGenerado, $datosComprobante);
            
            return [
                'success' => true,
                'comprobante_id' => $comprobanteId,
                'tipo' => $tipoComprobante,
                'serie' => $numeroData['serie'],
                'numero' => $numeroData['numero'],
                'total' => $monto,
                'mensaje' => 'Comprobante generado correctamente'
            ];
            
        } catch (Exception $e) {
            error_log("❌ ERROR SUNAT: " . $e->getMessage());
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtener datos del cliente
     */
    private function obtenerDatosCliente($clienteId) {
        $stmt = $this->conn->prepare("
            SELECT id, nombres, apellidos, dni, manzana, lote, telefono, direccion
            FROM clientes 
            WHERE id = ?
        ");
        
        if (!$stmt) {
            throw new Exception("Error preparando consulta: " . $this->conn->error);
        }
        
        $stmt->bind_param("i", $clienteId);
        $stmt->execute();
        $result = $stmt->get_result();
        $cliente = $result->fetch_assoc();
        $stmt->close();
        
        // ✅ VALIDACIÓN: Verificar datos críticos del cliente
        if ($cliente) {
            if (empty($cliente['dni'])) {
                throw new Exception("Cliente sin DNI/RUC");
            }
            
            if (empty($cliente['nombres']) && empty($cliente['apellidos'])) {
                throw new Exception("Cliente sin nombre");
            }
            
            error_log("✅ Cliente validado: {$cliente['nombres']} {$cliente['apellidos']} - DNI: {$cliente['dni']}");
        }
        
        return $cliente;
    }
    private function agregarDatosEmisorCompleto($xml, $invoice) {
    $supplier = $xml->createElement('cac:AccountingSupplierParty');
    $invoice->appendChild($supplier);
    
    $party = $xml->createElement('cac:Party');
    $supplier->appendChild($party);
    
    // Identificación del party
    $partyIdentification = $xml->createElement('cac:PartyIdentification');
    $party->appendChild($partyIdentification);
    
    $id = $xml->createElement('cbc:ID', SunatConfig::RUC);
    $id->setAttribute('schemeID', '6');
    $id->setAttribute('schemeName', 'Documento de Identidad');
    $id->setAttribute('schemeAgencyName', 'PE:SUNAT');
    $id->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
    $partyIdentification->appendChild($id);
    
    // Nombre del party
    $partyName = $xml->createElement('cac:PartyName');
    $party->appendChild($partyName);
    $partyName->appendChild($xml->createElement('cbc:Name', SunatConfig::NOMBRE_COMERCIAL));
    
    // Nombre legal
    $partyLegalEntity = $xml->createElement('cac:PartyLegalEntity');
    $party->appendChild($partyLegalEntity);
    $partyLegalEntity->appendChild($xml->createElement('cbc:RegistrationName', SunatConfig::RAZON_SOCIAL));
    
    // Dirección
    $address = $xml->createElement('cac:RegistrationAddress');
    $partyLegalEntity->appendChild($address);
    
    $address->appendChild($xml->createElement('cbc:ID', SunatConfig::UBIGEO));
    $address->appendChild($xml->createElement('cbc:AddressTypeCode', '0000'));
    $address->appendChild($xml->createElement('cbc:CitySubdivisionName', SunatConfig::URBANIZACION));
    $address->appendChild($xml->createElement('cbc:CityName', SunatConfig::PROVINCIA));
    $address->appendChild($xml->createElement('cbc:CountrySubentity', SunatConfig::DEPARTAMENTO));
    $address->appendChild($xml->createElement('cbc:District', SunatConfig::DISTRITO));
    
    $addressLine = $xml->createElement('cac:AddressLine');
    $address->appendChild($addressLine);
    $addressLine->appendChild($xml->createElement('cbc:Line', SunatConfig::DIRECCION));
    
    $country = $xml->createElement('cac:Country');
    $address->appendChild($country);
    $country->appendChild($xml->createElement('cbc:IdentificationCode', SunatConfig::CODIGO_PAIS));
    
    return $supplier;
}

// ===== MÉTODO 9: AGREGAR DATOS CLIENTE COMPLETO =====
private function agregarDatosClienteCompleto($xml, $invoice, $datosCliente) {
    $customer = $xml->createElement('cac:AccountingCustomerParty');
    $invoice->appendChild($customer);
    
    $party = $xml->createElement('cac:Party');
    $customer->appendChild($party);
    
    // Identificación del cliente
    $partyIdentification = $xml->createElement('cac:PartyIdentification');
    $party->appendChild($partyIdentification);
    
    // Determinar tipo de documento
    $tipoDoc = (strlen($datosCliente['documento']) == 11) ? '6' : '1';
    
    $id = $xml->createElement('cbc:ID', $datosCliente['documento']);
    $id->setAttribute('schemeID', $tipoDoc);
    $id->setAttribute('schemeName', 'Documento de Identidad');
    $id->setAttribute('schemeAgencyName', 'PE:SUNAT');
    $id->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
    $partyIdentification->appendChild($id);
    
    // Nombre del cliente
    $partyLegalEntity = $xml->createElement('cac:PartyLegalEntity');
    $party->appendChild($partyLegalEntity);
    $partyLegalEntity->appendChild($xml->createElement('cbc:RegistrationName', $datosCliente['nombre']));
    
    return $customer;
}

// ===== MÉTODO 10: VALIDAR XML BÁSICO =====
 private function validarXMLCompleto($xmlString) {
    if (empty($xmlString)) {
        throw new Exception("XML está vacío");
    }
    
    // Verificar que sea XML válido
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $loaded = $dom->loadXML($xmlString);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors(false);
    
    if (!$loaded) {
        $errorMsg = "XML inválido: ";
        foreach ($errors as $error) {
            $errorMsg .= trim($error->message) . " ";
        }
        throw new Exception($errorMsg);
    }
    
    // Verificar elementos obligatorios SUNAT
    $elementosObligatorios = [
        'UBLVersionID' => '2.1',
        'CustomizationID' => '2.0', 
        'ProfileID' => 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo51',
        'ProfileExecutionID' => '1',
        'ID' => null, // Cualquier valor
        'IssueDate' => null,
        'InvoiceTypeCode' => null
    ];
    
    foreach ($elementosObligatorios as $elemento => $valorEsperado) {
        $nodes = $dom->getElementsByTagName($elemento);
        if ($nodes->length == 0) {
            throw new Exception("Elemento obligatorio faltante: $elemento");
        }
        
        $valor = trim($nodes->item(0)->nodeValue);
        if (empty($valor)) {
            throw new Exception("Elemento '$elemento' está vacío");
        }
        
        // Validaciones específicas
        if ($valorEsperado && strpos($valor, $valorEsperado) === false) {
            error_log("⚠️ Valor inesperado en $elemento: '$valor', esperado que contenga: '$valorEsperado'");
        }
    }
    
    // Verificar InvoiceTypeCode tenga atributo listID
    $typeCodeNodes = $dom->getElementsByTagName('InvoiceTypeCode');
    if ($typeCodeNodes->length > 0) {
        $typeCodeNode = $typeCodeNodes->item(0);
        if (!$typeCodeNode->hasAttribute('listID')) {
            throw new Exception("InvoiceTypeCode debe tener atributo 'listID' (tipo_operacion)");
        }
    }
    
    error_log("✅ XML validado completamente - Estructura UBL 2.1 correcta");
    return true;
}

    /**
     * Determinar tipo de comprobante según monto y tipo de documento
     */
    private function determinarTipoComprobante($monto, $documento) {
        // RUC (11 dígitos empezando con 20, 10, 15, 16, 17) = Factura
        if (strlen($documento) == 11 && in_array(substr($documento, 0, 2), ['10', '15', '16', '17', '20'])) {
            return 'factura';
        }
        
        // Montos altos = Factura (requerimiento SUNAT)
        if ($monto >= 700) {
            return 'factura';
        }
        
        // Por defecto = Boleta
        return 'boleta';
    }
    
    /**
     * Obtener siguiente número correlativo
     */
private function obtenerSiguienteNumero($tipoComprobante) {
        $serie = ($tipoComprobante == 'factura') ? 
                 SunatConfig::SERIE_FACTURA : 
                 SunatConfig::SERIE_BOLETA;
        
        // INICIAR TRANSACCIÓN para evitar números duplicados
        $this->conn->begin_transaction();
        
        try {
            // BLOQUEAR fila para evitar condiciones de carrera
$stmt = $this->conn->prepare("
    SELECT COALESCE(MAX(CAST(SUBSTRING(numero, 1, 8) AS UNSIGNED)), 0) as ultimo_numero 
    FROM comprobantes_electronicos 
    WHERE serie = ?
    FOR UPDATE
");
            
            if (!$stmt) {
                throw new Exception("Error preparando consulta de numeración: " . $this->conn->error);
            }
            
            $stmt->bind_param("s", $serie);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
           $siguienteNumero = intval($row['ultimo_numero'] ?? 0) + 1;
error_log("DEBUG - Último número: " . $row['ultimo_numero'] . ", Siguiente: " . $siguienteNumero);
            
            // VERIFICAR que el número no exista (doble seguridad)
            $numeroFormateado = str_pad($siguienteNumero, 8, '0', STR_PAD_LEFT);
            
            $checkStmt = $this->conn->prepare("
                SELECT COUNT(*) as existe 
                FROM comprobantes_electronicos 
                WHERE serie = ? AND numero = ?
            ");
            
            if (!$checkStmt) {
                throw new Exception("Error verificando número existente: " . $this->conn->error);
            }
            
            $checkStmt->bind_param("ss", $serie, $numeroFormateado);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            $checkRow = $checkResult->fetch_assoc();
            $checkStmt->close();
            
            // Si el número ya existe, buscar el siguiente disponible
            if ($checkRow['existe'] > 0) {
                error_log("⚠️ ADVERTENCIA: Número $serie-$numeroFormateado ya existe, buscando siguiente...");
                
                // Buscar el siguiente número disponible
                $buscarStmt = $this->conn->prepare("
                    SELECT MIN(t1.numero + 1) as siguiente_disponible
                    FROM (
                        SELECT CAST(numero AS UNSIGNED) as numero 
                        FROM comprobantes_electronicos 
                        WHERE serie = ?
                        ORDER BY CAST(numero AS UNSIGNED)
                    ) t1
                    LEFT JOIN (
                        SELECT CAST(numero AS UNSIGNED) as numero 
                        FROM comprobantes_electronicos 
                        WHERE serie = ?
                    ) t2 ON t1.numero + 1 = t2.numero
                    WHERE t2.numero IS NULL
                ");
                
                if ($buscarStmt) {
                    $buscarStmt->bind_param("ss", $serie, $serie);
                    $buscarStmt->execute();
                    $buscarResult = $buscarStmt->get_result();
                    $buscarRow = $buscarResult->fetch_assoc();
                    $buscarStmt->close();
                    
                    if ($buscarRow['siguiente_disponible']) {
                        $siguienteNumero = $buscarRow['siguiente_disponible'];
                        $numeroFormateado = str_pad($siguienteNumero, 8, '0', STR_PAD_LEFT);
                    }
                }
            }
            
            // CONFIRMAR transacción
            $this->conn->commit();
            
            error_log("✅ NUMERACIÓN: Asignado $serie-$numeroFormateado");
            
            return [
                'serie' => $serie,
                'numero' => $numeroFormateado
            ];
            
        } catch (Exception $e) {
            // REVERTIR transacción en caso de error
            $this->conn->rollback();
            error_log("❌ Error en numeración: " . $e->getMessage());
            throw new Exception("Error obteniendo número correlativo: " . $e->getMessage());
        }
    }
    public function repararNumeracionDuplicada() {
        error_log("🔧 INICIANDO REPARACIÓN DE NUMERACIÓN DUPLICADA");
        
        try {
            $this->conn->begin_transaction();
            
            // 1. Identificar comprobantes con numeración duplicada
            $duplicados = $this->conn->query("
                SELECT serie, numero, COUNT(*) as total, GROUP_CONCAT(id) as ids
                FROM comprobantes_electronicos 
                GROUP BY serie, numero 
                HAVING COUNT(*) > 1
                ORDER BY serie, numero
            ");
            
            $reparados = 0;
            
            while ($duplicado = $duplicados->fetch_assoc()) {
                error_log("📋 Duplicados encontrados: {$duplicado['serie']}-{$duplicado['numero']} ({$duplicado['total']} veces)");
                
                $ids = explode(',', $duplicado['ids']);
                
                // Mantener el primer ID, renumerar el resto
                for ($i = 1; $i < count($ids); $i++) {
                    $id = $ids[$i];
                    
                    // Obtener nuevo número único
                    $nuevoNumero = $this->obtenerSiguienteNumeroUnico($duplicado['serie']);
                    
                    // Actualizar comprobante
                    $updateStmt = $this->conn->prepare("
                        UPDATE comprobantes_electronicos 
                        SET numero = ? 
                        WHERE id = ?
                    ");
                    
                    if ($updateStmt) {
                        $updateStmt->bind_param("si", $nuevoNumero, $id);
                        $updateStmt->execute();
                        $updateStmt->close();
                        
                        error_log("✅ Comprobante ID $id renumerado a {$duplicado['serie']}-$nuevoNumero");
                        $reparados++;
                    }
                }
            }
            
            $this->conn->commit();
            
            error_log("🎉 REPARACIÓN COMPLETADA: $reparados comprobantes renumerados");
            
            return [
                'success' => true,
                'reparados' => $reparados,
                'mensaje' => "Se repararon $reparados comprobantes duplicados"
            ];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("❌ Error reparando numeración: " . $e->getMessage());
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * MÉTODO AUXILIAR: Obtener siguiente número único disponible
     */
    private function obtenerSiguienteNumeroUnico($serie) {
        $stmt = $this->conn->prepare("
            SELECT COALESCE(MAX(CAST(numero AS UNSIGNED)), 0) + 1 as siguiente
            FROM comprobantes_electronicos 
            WHERE serie = ?
        ");
        
        if (!$stmt) {
            throw new Exception("Error obteniendo número único");
        }
        
        $stmt->bind_param("s", $serie);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return str_pad($row['siguiente'], 8, '0', STR_PAD_LEFT);
    }
    
    
    /**
     * Calcular impuestos según normativa peruana
     */
    private function calcularImpuestos($total) {
        $igv = round($total * SunatConfig::IGV_RATE, 2);
        $subtotal = round($total - $igv, 2);
        
        return [
            'base_imponible' => $subtotal,
            'igv' => $igv,
            'total' => $total,
            'subtotal' => $subtotal
        ];
    }
    
    /**
     * Preparar estructura de datos para el comprobante
     */
  private function prepararDatosComprobanteCompleto($tipoComprobante, $numeroData, $cliente, $monto, $concepto, $impuestos) {
    
    // ===== CORRECCIÓN CRÍTICA - CÓDIGOS SEGÚN CATÁLOGO 51 DE SUNAT =====
    if ($tipoComprobante == 'factura') {
        $tipoDocumento = '01';
        $profileId = 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo51:01';
        $tipoOperacion = '0101'; // ← VENTA INTERNA para FACTURAS
    } else {
        $tipoDocumento = '03';
        $profileId = 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo51:03';
        $tipoOperacion = '0101'; // ← VENTA INTERNA para BOLETAS (NO "1")
    }
    
    return [
        // === DATOS BÁSICOS DEL COMPROBANTE ===
        'tipo_documento' => $tipoDocumento,
        'serie' => $numeroData['serie'],
        'numero' => $numeroData['numero'],
        'fecha' => date('Y-m-d'),
        'hora' => date('H:i:s'),
        
        // === PERFILES OBLIGATORIOS ===
        'profile_id' => $profileId,
        'profile_execution_id' => '1',
        
        // === TIPO DE OPERACIÓN CORREGIDO (CRÍTICO) ===
        'tipo_operacion' => $tipoOperacion, // ← DEBE SER "0101" NO "1"
        
        // ... resto del código igual ...
        'cliente' => [
            'documento' => $cliente['dni'],
            'tipo_documento' => $this->obtenerTipoDocumentoCliente($cliente['dni']),
            'nombre' => trim($cliente['nombres'] . ' ' . $cliente['apellidos']),
            'telefono' => $cliente['telefono'] ?? '',
            'direccion' => 'Lote ' . $cliente['manzana'] . '-' . $cliente['lote'] . ', Selva Club'
        ],
        
        'items' => [
            [
                'numero_item' => 1,
                'cantidad' => 1,
                'unidad_medida' => 'NIU',
                'descripcion' => $concepto . ' - Lote ' . $cliente['manzana'] . '-' . $cliente['lote'],
                'valor_unitario' => $impuestos['subtotal'],
                'precio_unitario' => $monto,
                'valor_total' => $impuestos['subtotal'],
                'impuesto_total' => $impuestos['igv'],
                'tipo_impuesto' => '1000',
                'codigo_impuesto' => 'VAT',
                'nombre_impuesto' => 'IGV',
                'tasa_impuesto' => 18.00
            ]
        ],
        
        'impuestos' => $impuestos,
        'totales' => [
            'valor_venta' => $impuestos['subtotal'],
            'subtotal' => $impuestos['subtotal'],
            'igv' => $impuestos['igv'],
            'total' => $monto,
            'moneda' => 'PEN',
            'tipo_cambio' => 1.00
        ],
        
        'customization_id' => '2.0',
        'ubl_version_id' => '2.1'
    ];
}
private function validarTipoOperacion($datosComprobante) {
    if (!isset($datosComprobante['tipo_operacion'])) {
        throw new Exception("tipo_operacion no está definido en los datos del comprobante");
    }
    
    if (empty($datosComprobante['tipo_operacion'])) {
        throw new Exception("tipo_operacion no puede estar vacío");
    }
    
    if (!is_string($datosComprobante['tipo_operacion']) || strlen($datosComprobante['tipo_operacion']) !== 4) {
        throw new Exception("tipo_operacion debe ser un string de exactamente 4 dígitos, recibido: " . var_export($datosComprobante['tipo_operacion'], true));
    }
    
    // Validar que sea numérico
    if (!ctype_digit($datosComprobante['tipo_operacion'])) {
        throw new Exception("tipo_operacion debe contener solo dígitos: " . $datosComprobante['tipo_operacion']);
    }
    
    error_log("✅ Tipo operación validado: " . $datosComprobante['tipo_operacion']);
    return true;
}
    
    private function obtenerTipoDocumentoCliente($documento) {
        $longitud = strlen($documento);
        
        if ($longitud == 11) {
            $prefijo = substr($documento, 0, 2);
            if (in_array($prefijo, ['10', '15', '16', '17', '20'])) {
                return '6'; // RUC
            }
        }
        
        if ($longitud == 8) {
            return '1'; // DNI
        }
        
        if ($longitud == 12) {
            return '4'; // Carnet de extranjería
        }
        
        return '1'; // Por defecto DNI
    }
    /**
     * Verificar y crear tabla de comprobantes electrónicos
     */
    private function verificarTablaComprobantes() {
        $checkTable = $this->conn->query("SHOW TABLES LIKE 'comprobantes_electronicos'");
        
        if ($checkTable->num_rows == 0) {
            $sql = "CREATE TABLE comprobantes_electronicos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id INT NOT NULL,
                pago_id INT NOT NULL,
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
                estado_sunat ENUM('pendiente', 'enviado', 'aceptado', 'rechazado', 'error') DEFAULT 'pendiente',
                hash_cpe VARCHAR(255),
                cdr_sunat LONGTEXT,
                codigo_error VARCHAR(50),
                mensaje_error TEXT,
                fecha_envio_sunat TIMESTAMP NULL,
                fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                
                INDEX idx_cliente (cliente_id),
                INDEX idx_pago (pago_id),
                INDEX idx_serie_numero (serie, numero),
                INDEX idx_estado (estado_sunat),
                INDEX idx_fecha (fecha_emision),
                
                UNIQUE KEY unique_comprobante (serie, numero)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            if (!$this->conn->query($sql)) {
                throw new Exception("Error creando tabla comprobantes: " . $this->conn->error);
            }
        }
    }
    
    /**
     * Guardar comprobante en base de datos
     */
   private function guardarComprobante($clienteId, $pagoId, $datosComprobante) {
    $stmt = $this->conn->prepare("
        INSERT INTO comprobantes_electronicos 
        (cliente_id, pago_id, tipo_comprobante, serie, numero, fecha_emision, 
         monto, igv, subtotal, total, concepto, estado_sunat) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')
    ");
    
    if (!$stmt) {
        throw new Exception("Error preparando inserción: " . $this->conn->error);
    }
    
    $tipoComprobante = ($datosComprobante['tipo_documento'] == '01') ? 'factura' : 'boleta';
    
    // CORRECCIÓN: Asegurar que todos los valores estén definidos
    $monto = $datosComprobante['totales']['total'];
    $igv = $datosComprobante['totales']['igv'];
    $subtotal = $datosComprobante['totales']['subtotal'];
    $total = $datosComprobante['totales']['total'];
    $concepto = $datosComprobante['items'][0]['descripcion'];
    $fecha = $datosComprobante['fecha'];
    $serie = $datosComprobante['serie'];
    $numero = $datosComprobante['numero'];
    
    // Cadena de tipos: i i s s s s d d d d s
    // 11 parámetros: clienteId, pagoId, tipoComprobante, serie, numero, fecha, monto, igv, subtotal, total, concepto
    $stmt->bind_param("iissssdddds", 
        $clienteId,           // i - integer
        $pagoId,              // i - integer  
        $tipoComprobante,     // s - string
        $serie,               // s - string
        $numero,              // s - string
        $fecha,               // s - string (fecha)
        $monto,               // d - double/decimal
        $igv,                 // d - double/decimal
        $subtotal,            // d - double/decimal
        $total,               // d - double/decimal
        $concepto             // s - string
    );
    
    if (!$stmt->execute()) {
        throw new Exception("Error guardando comprobante: " . $stmt->error);
    }
    
    $comprobanteId = $this->conn->insert_id;
    $stmt->close();
    
    return $comprobanteId;
}
    
    /**
     * Actualizar XML generado
     */
    private function actualizarXML($comprobanteId, $xmlGenerado) {
        $stmt = $this->conn->prepare("
            UPDATE comprobantes_electronicos 
            SET xml_generado = ? 
            WHERE id = ?
        ");
        
        if ($stmt) {
            $stmt->bind_param("si", $xmlGenerado, $comprobanteId);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    /**
     * Procesar envío a SUNAT (método simplificado para desarrollo)
     */
  private function procesarEnvioSunat($comprobanteId, $xmlGenerado, $datosComprobante) {
    try {
        error_log("🚀 INICIANDO ENVÍO REAL A SUNAT para comprobante ID: $comprobanteId");
        
        // 1. Validar que tenemos XML
        if (empty($xmlGenerado)) {
            throw new Exception("XML generado está vacío");
        }
        error_log("✅ XML generado válido: " . strlen($xmlGenerado) . " caracteres");
        
        // 2. Validar configuración antes del envío
        $config = SunatConfig::obtenerConfiguracionAmbiente('produccion');
        error_log("🔧 Verificando configuración...");
        
        
        if (!$config['certificado']) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'Certificado no encontrado para el envío');
            throw new Exception("Certificado no encontrado para el envío");
        }
        error_log("✅ Certificado encontrado: " . $config['certificado']);
        
        if (empty($config['usuario']) || empty($config['clave'])) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'Credenciales SOL no configuradas');
            throw new Exception("Credenciales SOL no configuradas");
        }
        error_log("✅ Credenciales SOL configuradas");
        
        if (empty($config['url'])) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'URL de SUNAT no configurada');
            throw new Exception("URL de SUNAT no configurada");
        }
        error_log("✅ URL SUNAT: " . $config['url']);
        
        // 3. Intentar firmar XML
        error_log("✍️ Intentando firmar XML...");
$xmlFirmado = $this->firmarXMLCorregido($xmlGenerado, $config['certificado'], $config['certificado_clave']);        
        if (!$xmlFirmado) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'Error al firmar el XML');
            throw new Exception("Error al firmar el XML");
        }
        error_log("✅ XML firmado correctamente: " . strlen($xmlFirmado) . " caracteres");
        
        // 4. Crear ZIP con el XML firmado
        $nombreArchivo = $config['ruc'] . '-' . $datosComprobante['tipo_documento'] . '-' . 
                        $datosComprobante['serie'] . '-' . $datosComprobante['numero'];
        
        error_log("📦 Creando ZIP: $nombreArchivo");
$archivoZip = $this->crearZipComprobanteCorregido($xmlFirmado, $nombreArchivo);        
        if (!$archivoZip) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'Error al crear archivo ZIP');
            throw new Exception("Error al crear archivo ZIP");
        }
        error_log("✅ ZIP creado: $archivoZip");
        
        // 5. Verificar conectividad antes del envío
        error_log("🌐 Verificando conectividad...");
        // Línea ~500
$conectividad = SunatConfig::testConectividad('produccion');
        
        if (!$conectividad['conectado']) {
            $this->actualizarEstadoSunat($comprobanteId, 'error', 'Sin conectividad con SUNAT: ' . $conectividad['error']);
            error_log("❌ Sin conectividad: " . $conectividad['error']);
            return false;
        }
        error_log("✅ Conectividad OK");
        
        // 6. Enviar a SUNAT vía SOAP
        error_log("📡 Enviando vía SOAP...");
        $resultadoEnvio = $this->enviarSOAPSunat($archivoZip, $nombreArchivo, $config);
        
        
        if ($resultadoEnvio['success']) {
            // Determinar estado real basado en código de respuesta
            $estadoFinal = $this->determinarEstadoReal($resultadoEnvio);
            
            // Actualizar con estado correcto y hash
            $resultadoFinalizado = array_merge($resultadoEnvio, ['estado' => $estadoFinal]);
            $this->actualizarComprobanteConRespuesta($comprobanteId, $xmlFirmado, $resultadoFinalizado);
            
            error_log("✅ Comprobante procesado - Estado final: $estadoFinal");
            error_log("📋 Código CDR: " . $resultadoEnvio['codigo_respuesta']);
            
            return true;
            
        } else {
            // Error real en comunicación
            $mensajeError = 'Error SOAP: ' . $resultadoEnvio['error'];
            $this->actualizarEstadoSunat($comprobanteId, 'error', $mensajeError);
            return false;
        }

        
    } catch (Exception $e) {
        $mensajeError = 'Excepción: ' . $e->getMessage();
        $this->actualizarEstadoSunat($comprobanteId, 'error', $mensajeError);
        error_log("💥 Excepción enviando a SUNAT: " . $e->getMessage());
        error_log("🔍 Stack trace: " . $e->getTraceAsString());
        return false;
    }
}
private function determinarEstadoReal($resultadoEnvio) {
    $codigo = $resultadoEnvio['codigo_respuesta'] ?? '9999';
    
    // Códigos que indican ACEPTACIÓN
    $codigosAceptado = ['0', '0000'];
    
    // Códigos con observaciones pero ACEPTADOS
    $codigosObservaciones = ['1000', '1001', '1002', '1003', '1004'];
    
    // Códigos de rechazo
    $codigosRechazado = ['2000', '2001', '2002', '2003', '2004'];
    
    if (in_array($codigo, $codigosAceptado)) {
        return 'aceptado';
    }
    
    if (in_array($codigo, $codigosObservaciones)) {
        return 'aceptado'; // ← Importante: Con observaciones sigue siendo ACEPTADO
    }
    
    if (in_array($codigo, $codigosRechazado) || substr($codigo, 0, 1) === '2') {
        return 'rechazado';
    }
    
    // Si hay CDR pero código desconocido, probablemente aceptado
    if (isset($resultadoEnvio['cdr_base64']) && !empty($resultadoEnvio['cdr_base64'])) {
        return 'aceptado';
    }
    
    return 'error';
}
private function firmarXMLCorregido($xmlString, $rutaCertificado, $claveCertificado) {
    try {
        error_log("✍️ INICIANDO FIRMA XML CORREGIDA");
        
        // 1. Validar certificado antes de usar
        $certificadoData = file_get_contents($rutaCertificado);
        if (!$certificadoData) {
            throw new Exception("No se pudo leer certificado");
        }
        
        $certificados = [];
        if (!openssl_pkcs12_read($certificadoData, $certificados, $claveCertificado)) {
            throw new Exception("Error leyendo PKCS#12: " . openssl_error_string());
        }
        
        // 2. Crear DOM con configuración específica para SUNAT
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = false;
        $dom->preserveWhiteSpace = false; // CRÍTICO: Sin espacios extra
        $dom->resolveExternals = false;
        $dom->substituteEntities = false;
        
        if (!$dom->loadXML($xmlString)) {
            throw new Exception("XML inválido para firmar");
        }
        
        // 3. Preparar XML para firma (CANONICALIZACIÓN)
        $xmlCanonical = $dom->C14N(false, false); // Sin comentarios, sin espacios
        
        // 4. Crear estructura de firma EXACTA según SUNAT
        $signature = $this->crearFirmaSunatCorrecta($dom, $certificados);
        
        // 5. Insertar firma en ExtensionContent
        $extensionContent = $this->obtenerExtensionContent($dom);
        $extensionContent->appendChild($signature);
        
        // 6. PASO CRÍTICO: Calcular digest del documento SIN la firma
        $xmlSinFirma = $this->removerFirmaDelXML($dom);
        $digestValue = $this->calcularDigestSHA1($xmlSinFirma);
        
        // 7. Actualizar DigestValue
        $digestNode = $signature->getElementsByTagName('DigestValue')->item(0);
        $digestNode->nodeValue = base64_encode($digestValue);
        
        // 8. Calcular firma del SignedInfo
        $signedInfo = $signature->getElementsByTagName('SignedInfo')->item(0);
        $signedInfoC14N = $signedInfo->C14N(false, false);
        
        $signatureValue = '';
        if (!openssl_sign($signedInfoC14N, $signatureValue, $certificados['pkey'], OPENSSL_ALGO_SHA1)) {
            throw new Exception("Error generando firma RSA: " . openssl_error_string());
        }
        
        // 9. Actualizar SignatureValue
        $signatureValueNode = $signature->getElementsByTagName('SignatureValue')->item(0);
        $signatureValueNode->nodeValue = base64_encode($signatureValue);
        
        // 10. Generar XML final SIN formateo
        $dom->formatOutput = false;
        $xmlFirmado = $dom->saveXML();
        
        // 11. VALIDACIÓN FINAL
        $this->validarXMLFirmado($xmlFirmado);
        
        error_log("✅ XML firmado correctamente: " . strlen($xmlFirmado) . " caracteres");
        return $xmlFirmado;
        
    } catch (Exception $e) {
        error_log("❌ Error firmando XML: " . $e->getMessage());
        return false;
    }
}
private function crearFirmaSunatCorrecta($dom, $certificados) {
    $signature = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Signature');
    $signature->setAttribute('Id', 'SignatureKG');
    
    // SignedInfo con atributos exactos
    $signedInfo = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignedInfo');
    $signature->appendChild($signedInfo);
    
    // CanonicalizationMethod
    $canonMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:CanonicalizationMethod');
    $canonMethod->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
    $signedInfo->appendChild($canonMethod);
    
    // SignatureMethod
    $sigMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignatureMethod');
    $sigMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1');
    $signedInfo->appendChild($sigMethod);
    
    // Reference
    $reference = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Reference');
    $reference->setAttribute('URI', ''); // URI vacía para documento completo
    $signedInfo->appendChild($reference);
    
    // Transforms
    $transforms = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Transforms');
    $reference->appendChild($transforms);
    
    $transform = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Transform');
    $transform->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
    $transforms->appendChild($transform);
    
    // DigestMethod
    $digestMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:DigestMethod');
    $digestMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
    $reference->appendChild($digestMethod);
    
    // DigestValue (placeholder)
    $digestValue = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:DigestValue');
    $reference->appendChild($digestValue);
    
    // SignatureValue (placeholder)
    $signatureValue = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignatureValue');
    $signature->appendChild($signatureValue);
    
    // KeyInfo
    $keyInfo = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:KeyInfo');
    $signature->appendChild($keyInfo);
    
    // X509Data
    $x509Data = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509Data');
    $keyInfo->appendChild($x509Data);
    
    // X509Certificate
    $certPem = $certificados['cert'];
    $certData = str_replace([
        '-----BEGIN CERTIFICATE-----',
        '-----END CERTIFICATE-----',
        "\n", "\r", " ", "\t"
    ], '', $certPem);
    
    $x509Certificate = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509Certificate');
    $x509Certificate->nodeValue = $certData;
    $x509Data->appendChild($x509Certificate);
    
    // X509SubjectName
    $certInfo = openssl_x509_parse($certificados['cert']);
    if (isset($certInfo['subject'])) {
        $subjectName = $this->construirDistinguishedName($certInfo['subject']);
        $x509SubjectName = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509SubjectName');
        $x509SubjectName->nodeValue = $subjectName;
        $x509Data->appendChild($x509SubjectName);
    }
    
    return $signature;
}

// ===== MÉTODO 3: CONSTRUIR DISTINGUISHED NAME =====
private function construirDistinguishedName($subject) {
    $parts = [];
    
    // Orden específico para SUNAT
    $orden = ['C', 'ST', 'L', 'O', 'OU', 'CN', 'emailAddress'];
    
    foreach ($orden as $key) {
        if (isset($subject[$key])) {
            $value = is_array($subject[$key]) ? $subject[$key][0] : $subject[$key];
            $parts[] = $key . '=' . $value;
        }
    }
    
    return implode(',', $parts);
}

// ===== MÉTODO 4: OBTENER EXTENSION CONTENT =====
private function obtenerExtensionContent($dom) {
    $extensionContent = $dom->getElementsByTagName('ExtensionContent')->item(0);
    
    if (!$extensionContent) {
        // Crear estructura completa
        $root = $dom->documentElement;
        
        $ublExtensions = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtensions');
        $root->insertBefore($ublExtensions, $root->firstChild);
        
        $ublExtension = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtension');
        $ublExtensions->appendChild($ublExtension);
        
        $extensionContent = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:ExtensionContent');
        $ublExtension->appendChild($extensionContent);
    }
    
    return $extensionContent;
}

// ===== MÉTODO 5: REMOVER FIRMA DEL XML =====
private function removerFirmaDelXML($dom) {
    $domCopia = $dom->cloneNode(true);
    
    $signatures = $domCopia->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#', 'Signature');
    
    while ($signatures->length > 0) {
        $signature = $signatures->item(0);
        $signature->parentNode->removeChild($signature);
    }
    
    return $domCopia->C14N(false, false);
}

// ===== MÉTODO 6: CALCULAR DIGEST SHA1 =====
private function calcularDigestSHA1($data) {
    return hash('sha1', $data, true);
}

// ===== MÉTODO 7: VALIDAR XML FIRMADO =====
private function validarXMLFirmado($xmlFirmado) {
    $dom = new DOMDocument();
    if (!$dom->loadXML($xmlFirmado)) {
        throw new Exception("XML firmado es inválido");
    }
    
    // Verificar presencia de firma
    $signatures = $dom->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#', 'Signature');
    if ($signatures->length === 0) {
        throw new Exception("Firma no encontrada en XML");
    }
    
    // Verificar elementos obligatorios de la firma
    $signature = $signatures->item(0);
    $requiredElements = ['SignedInfo', 'SignatureValue', 'KeyInfo'];
    
    foreach ($requiredElements as $element) {
        if ($signature->getElementsByTagName($element)->length === 0) {
            throw new Exception("Elemento '$element' faltante en la firma");
        }
    }
    
    // Verificar que DigestValue no esté vacío
    $digestValue = $signature->getElementsByTagName('DigestValue')->item(0);
    if (!$digestValue || empty($digestValue->nodeValue)) {
        throw new Exception("DigestValue vacío en la firma");
    }
    
    // Verificar que SignatureValue no esté vacío
    $signatureValue = $signature->getElementsByTagName('SignatureValue')->item(0);
    if (!$signatureValue || empty($signatureValue->nodeValue)) {
        throw new Exception("SignatureValue vacío en la firma");
    }
    
    error_log("✅ XML firmado validado correctamente");
    return true;
}

// ===== MÉTODO 2: BUSCAR O CREAR EXTENSION CONTENT =====
private function buscarOCrearExtensionContent($dom) {
    // Buscar ExtensionContent existente
    $extensionContent = $dom->getElementsByTagName('ExtensionContent')->item(0);
    
    if (!$extensionContent) {
        // Crear estructura de extensiones
        $root = $dom->documentElement;
        
        // Buscar o crear UBLExtensions
        $ublExtensions = $dom->getElementsByTagNameNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'UBLExtensions')->item(0);
        
        if (!$ublExtensions) {
            $ublExtensions = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtensions');
            $root->insertBefore($ublExtensions, $root->firstChild);
        }
        
        // Crear UBLExtension
        $ublExtension = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtension');
        $ublExtensions->appendChild($ublExtension);
        
        // Crear ExtensionContent
        $extensionContent = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:ExtensionContent');
        $ublExtension->appendChild($extensionContent);
    }
    
    return $extensionContent;
}
private function crearFirmaDigitalReal($dom, $certificados) {
    $signature = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Signature');
    $signature->setAttribute('Id', 'SignatureKG');
    
    // SignedInfo
    $signedInfo = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignedInfo');
    $signature->appendChild($signedInfo);
    
    // CanonicalizationMethod
    $canonMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:CanonicalizationMethod');
    $canonMethod->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
    $signedInfo->appendChild($canonMethod);
    
    // SignatureMethod
    $sigMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignatureMethod');
    $sigMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1');
    $signedInfo->appendChild($sigMethod);
    
    // Reference
    $reference = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Reference');
    $reference->setAttribute('URI', '');
    $signedInfo->appendChild($reference);
    
    // Transforms
    $transforms = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Transforms');
    $reference->appendChild($transforms);
    
    $transform = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:Transform');
    $transform->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
    $transforms->appendChild($transform);
    
    // DigestMethod
    $digestMethod = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:DigestMethod');
    $digestMethod->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
    $reference->appendChild($digestMethod);
    
    // DigestValue (se actualizará después)
    $digestValue = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:DigestValue', 'PLACEHOLDER_DIGEST');
    $reference->appendChild($digestValue);
    
    // SignatureValue (se actualizará después)
    $signatureValue = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:SignatureValue', 'PLACEHOLDER_SIGNATURE');
    $signature->appendChild($signatureValue);
    
    // KeyInfo
    $keyInfo = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:KeyInfo');
    $signature->appendChild($keyInfo);
    
    // X509Data
    $x509Data = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509Data');
    $keyInfo->appendChild($x509Data);
    
    // X509Certificate
    if (isset($certificados['cert'])) {
        $certPem = $certificados['cert'];
        $certData = str_replace([
            '-----BEGIN CERTIFICATE-----',
            '-----END CERTIFICATE-----',
            "\n", "\r", " "
        ], '', $certPem);
        
        $x509Cert = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509Certificate', $certData);
        $x509Data->appendChild($x509Cert);
    }
    
    // X509SubjectName
    if (isset($certificados['cert'])) {
        $certInfo = openssl_x509_parse($certificados['cert']);
        if (isset($certInfo['subject'])) {
            $subjectName = $this->construirDN($certInfo['subject']);
            $x509SubjectName = $dom->createElementNS('http://www.w3.org/2000/09/xmldsig#', 'ds:X509SubjectName', $subjectName);
            $x509Data->appendChild($x509SubjectName);
        }
    }
    
    return $signature;
}

// ===== MÉTODO 4: CONSTRUIR DN DEL CERTIFICADO =====
private function construirDN($subject) {
    $dnParts = [];
    
    $orden = ['CN', 'L', 'ST', 'O', 'C', 'STREET', 'emailAddress'];
    
    foreach ($orden as $key) {
        if (isset($subject[$key])) {
            $valor = is_array($subject[$key]) ? $subject[$key][0] : $subject[$key];
            $dnParts[] = $key . '=' . $valor;
        }
    }
    
    return implode(', ', $dnParts);
}

// ===== MÉTODO 5: CALCULAR HASH DEL DOCUMENTO =====
private function calcularHashDocumento($xml) {
    // Remover la firma para calcular el hash
    $dom = new DOMDocument();
    $dom->loadXML($xml);
    
    $signatures = $dom->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#', 'Signature');
    
    foreach ($signatures as $sig) {
        $sig->parentNode->removeChild($sig);
    }
    
    $xmlSinFirma = $dom->C14N(true, false);
    return hash('sha1', $xmlSinFirma, true);
}

// ===== MÉTODO 6: CALCULAR FIRMA RSA =====
private function calcularFirmaRSA($data, $privateKey) {
    $signature = '';
    
    if (!openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA1)) {
        $error = openssl_error_string();
        throw new Exception("Error calculando firma RSA: " . $error);
    }
    
    return $signature;
}

/**
 * Crear archivo ZIP para envío
 */
private function crearZipComprobanteCorregido($xmlFirmado, $nombreArchivo) {
    try {
        $nombreZip = $nombreArchivo . '.zip';
        $rutaZip = sys_get_temp_dir() . '/' . $nombreZip;
        
        $zip = new ZipArchive();
        $result = $zip->open($rutaZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        
        if ($result !== TRUE) {
            throw new Exception("Error creando ZIP: $result");
        }
        
        // Agregar XML SIN compresión (método STORED)
        $zip->addFromString($nombreArchivo . '.xml', $xmlFirmado);
        $zip->setCompressionName($nombreArchivo . '.xml', ZipArchive::CM_STORE);
        
        if (!$zip->close()) {
            throw new Exception("Error cerrando archivo ZIP");
        }
        
        if (!file_exists($rutaZip) || filesize($rutaZip) === 0) {
            throw new Exception("ZIP no fue creado correctamente");
        }
        
        error_log("📦 ZIP corregido creado: $rutaZip (" . filesize($rutaZip) . " bytes)");
        return $rutaZip;
        
    } catch (Exception $e) {
        error_log("❌ Error creando ZIP: " . $e->getMessage());
        return false;
    }
}

private function enviarSOAPSunat($archivoZip, $nombreArchivo, $config) {
    try {
        error_log("📡 ENVIANDO VIA SOAP MEJORADO...");
        
        // Leer archivo ZIP
        $contenidoZip = file_get_contents($archivoZip);
        if (!$contenidoZip) {
            throw new Exception("No se pudo leer archivo ZIP");
        }
        
        $contenidoBase64 = base64_encode($contenidoZip);
        error_log("📦 ZIP preparado: " . strlen($contenidoBase64) . " caracteres base64");
        
        // Crear envelope SOAP
        $soapEnvelope = $this->crearSOAPEnvelope($config, $nombreArchivo, $contenidoBase64);
        
        error_log("📝 SOAP Envelope creado: " . strlen($soapEnvelope) . " caracteres");
        
        // ===== CONFIGURACIÓN CURL MEJORADA =====
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $config['url'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $soapEnvelope,
            CURLOPT_RETURNTRANSFER => true,
            
            // ===== TIMEOUTS MÁS GENEROSOS =====
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT => 120,
            
            // ===== SSL CONFIGURATION =====
            CURLOPT_SSL_VERIFYPEER => false, // TEMPORAL para Hostinger
            CURLOPT_SSL_VERIFYHOST => false, // TEMPORAL para Hostinger
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            
            // ===== HEADERS ESPECÍFICOS SUNAT =====
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "urn:sendBill"',
                'Content-Length: ' . strlen($soapEnvelope),
                'Accept: text/xml,application/xml',
                'User-Agent: SUNAT-PHP-Client/1.0',
                'Cache-Control: no-cache',
                'Pragma: no-cache',
                'Connection: close'
            ],
            
            // ===== AUTENTICACIÓN =====
            CURLOPT_USERPWD => $config['usuario'] . ':' . $config['clave'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            
            // ===== CONFIGURACIÓN DE PROTOCOLO =====
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_ENCODING => '', // Acepta cualquier encoding
            
            // ===== MANEJO DE REDIRECTS =====
            CURLOPT_FOLLOWLOCATION => false, // SUNAT no debería redirigir
            
            // ===== CONFIGURACIÓN DE RED =====
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_FORBID_REUSE => true,
            CURLOPT_DNS_CACHE_TIMEOUT => 300,
            
            // ===== DEBUG =====
            CURLOPT_VERBOSE => true,
            CURLOPT_STDERR => $verbose = fopen('php://temp', 'rw+')
        ]);
        
        error_log("🚀 Iniciando envío CURL...");
        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $info = curl_getinfo($ch);
        
        // Leer información verbose
        rewind($verbose);
        $verboseLog = stream_get_contents($verbose);
        fclose($verbose);
        
        curl_close($ch);
        
        // ===== LOGGING DETALLADO =====
        error_log("📊 RESULTADO CURL:");
        error_log("   - HTTP Code: $httpCode");
        error_log("   - cURL Error: " . ($error ?: 'Ninguno'));
        error_log("   - Response Length: " . strlen($respuesta));
        error_log("   - Connect Time: " . $info['connect_time']);
        error_log("   - Total Time: " . $info['total_time']);
        error_log("   - Server IP: " . $info['primary_ip']);
        error_log("   - SSL Verify Result: " . $info['ssl_verify_result']);
        
        // Log de respuesta (primeros caracteres)
        if ($respuesta) {
            error_log("📥 Respuesta Preview: " . substr($respuesta, 0, 300));
        }
        
        // Log verbose si hay errores
        if ($error || $httpCode >= 400) {
            error_log("🔍 CURL Verbose Log:");
            error_log(substr($verboseLog, 0, 1000));
        }
        
        // Limpiar archivo temporal
        @unlink($archivoZip);
        
        // ===== MANEJO DE ERRORES ESPECÍFICOS =====
        if ($error) {
            throw new Exception("Error cURL: $error (Code: $httpCode)");
        }
        
        if ($httpCode == 502) {
            throw new Exception("Error 502 Bad Gateway - El servidor SUNAT no está disponible temporalmente. Intenta más tarde.");
        }
        
        if ($httpCode == 503) {
            throw new Exception("Error 503 Service Unavailable - SUNAT en mantenimiento. Intenta más tarde.");
        }
        
        if ($httpCode == 401) {
            throw new Exception("Error 401 Unauthorized - Verifica las credenciales SOL (Usuario: {$config['usuario']})");
        }
        
        if ($httpCode == 403) {
            throw new Exception("Error 403 Forbidden - RUC sin permisos para facturación electrónica");
        }
        
        if ($httpCode >= 400) {
            throw new Exception("HTTP Error $httpCode - Respuesta: " . substr($respuesta, 0, 500));
        }
        
        if (empty($respuesta)) {
            throw new Exception("Respuesta vacía del servidor SUNAT (HTTP $httpCode)");
        }
        
        // ===== PROCESAR RESPUESTA =====
        error_log("✅ Respuesta recibida correctamente, procesando...");
        return $this->procesarRespuestaSOAP($respuesta);
        
    } catch (Exception $e) {
        error_log("❌ Error en envío SOAP: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
/**
 * Crear envelope SOAP
 */
private function crearSOAPEnvelope($config, $nombreArchivo, $contenidoBase64) {
    return '<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe">
    <soapenv:Header/>
    <soapenv:Body>
        <ser:sendBill>
            <fileName>' . htmlspecialchars($nombreArchivo) . '.zip</fileName>
            <contentFile>' . $contenidoBase64 . '</contentFile>
        </ser:sendBill>
    </soapenv:Body>
</soapenv:Envelope>';
}

// MÉTODO ADICIONAL: Crear envelope para getStatus
private function crearSOAPEnvelopeStatus($ticket) {
    return '<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ser="http://service.sunat.gob.pe">
    <soapenv:Header/>
    <soapenv:Body>
        <ser:getStatus>
            <ticket>' . htmlspecialchars($ticket) . '</ticket>
        </ser:getStatus>
    </soapenv:Body>
</soapenv:Envelope>';
}
public function diagnosticarConexionSOAP() {
    try {
        error_log("🔧 INICIANDO DIAGNÓSTICO SOAP SUNAT");
        
        $config = SunatConfig::obtenerConfiguracionAmbiente('produccion');
        
        // Test 1: Conectividad básica
        $conectividad = $this->testConectividadBasica($config['url']);
        error_log("📡 Test conectividad: " . ($conectividad ? "✅ OK" : "❌ FALLO"));
        
        // Test 2: Autenticación
        $auth = $this->testAutenticacionSOAP($config);
        error_log("🔐 Test autenticación: " . ($auth['success'] ? "✅ OK" : "❌ FALLO - " . $auth['error']));
        
        // Test 3: Estructura SOAP básica
        $soapTest = $this->enviarSOAPTest($config);
        error_log("📝 Test SOAP básico: " . ($soapTest['success'] ? "✅ OK" : "❌ FALLO - " . $soapTest['error']));
        
        return [
            'conectividad' => $conectividad,
            'autenticacion' => $auth,
            'soap_test' => $soapTest
        ];
        
    } catch (Exception $e) {
        error_log("💥 Error en diagnóstico: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

// ===== 8. TEST DE CONECTIVIDAD BÁSICA =====
private function testConectividadBasica($url) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_NOBODY => true,
        CURLOPT_FOLLOWLOCATION => false
    ]);
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    return !$error && $httpCode > 0;
}

// ===== 9. TEST DE AUTENTICACIÓN SOAP =====
private function testAutenticacionSOAP($config) {
    try {
        $soapAuth = '<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
    <soap:Header />
    <soap:Body>
        <getStatus xmlns="http://service.sunat.gob.pe">
            <ticket>TEST123</ticket>
        </getStatus>
    </soap:Body>
</soap:Envelope>';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $config['url'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $soapAuth,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "getStatus"'
            ],
            CURLOPT_USERPWD => $config['usuario'] . ':' . $config['clave'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return ['success' => false, 'error' => $error];
        }
        
        if ($httpCode == 401 || $httpCode == 403) {
            return ['success' => false, 'error' => 'Credenciales inválidas'];
        }
        
        return [
            'success' => true, 
            'http_code' => $httpCode,
            'response_preview' => substr($response, 0, 200)
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ===== 10. ENVÍO SOAP DE PRUEBA =====
private function enviarSOAPTest($config) {
    try {
        // Crear un archivo ZIP de prueba mínimo
        $xmlTest = '<?xml version="1.0" encoding="UTF-8"?><test>prueba</test>';
        $zipPath = sys_get_temp_dir() . '/test_sunat.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            $zip->addFromString('test.xml', $xmlTest);
            $zip->close();
        } else {
            throw new Exception("No se pudo crear ZIP de prueba");
        }
        
        $contenidoZip = file_get_contents($zipPath);
        $contenidoBase64 = base64_encode($contenidoZip);
        
        $soapEnvelope = $this->crearSOAPEnvelope($config, 'TEST', $contenidoBase64);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $config['url'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $soapEnvelope,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "urn:sendBill"'
            ],
            CURLOPT_USERPWD => $config['usuario'] . ':' . $config['clave'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        @unlink($zipPath); // Limpiar archivo temporal
        
        return [
            'success' => !$error && $httpCode == 200,
            'http_code' => $httpCode,
            'error' => $error,
            'response_length' => strlen($response),
            'response_preview' => substr($response, 0, 300)
        ];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}


/**
 * Procesar respuesta SOAP de SUNAT
 */
private function procesarRespuestaSOAP($respuestaXML) {
        try {
            error_log("📥 PROCESANDO RESPUESTA SUNAT - VERSIÓN CORREGIDA");
            error_log("🔍 Longitud respuesta: " . strlen($respuestaXML) . " caracteres");
            
            // 1. LIMPIEZA PROFUNDA DE LA RESPUESTA
            $respuestaLimpia = $this->limpiarRespuestaSOAP($respuestaXML);
            
            // 2. PARSEAR XML CON MANEJO DE ERRORES
            $dom = $this->parsearXMLSeguro($respuestaLimpia);
            
            // 3. VERIFICAR FAULTS SOAP PRIMERO
            $this->verificarSOAPFaults($dom);
            
            // 4. EXTRAER APPLICATION RESPONSE CON MÚLTIPLES ESTRATEGIAS
            $applicationResponse = $this->extraerApplicationResponseCorregido($dom);
            
            if (empty($applicationResponse)) {
                $this->guardarRespuestaParaDebug($respuestaXML, 'no_app_response');
                throw new Exception("No se encontró applicationResponse en la respuesta SUNAT");
            }
            
            // 5. VALIDAR Y DECODIFICAR BASE64
            $cdrZipData = $this->validarYDecodificarBase64($applicationResponse);
            
            // 6. PROCESAR ZIP DEL CDR
            $cdrXML = $this->extraerXMLDesdeZIP($cdrZipData);
            
            // 7. PROCESAR CDR Y EXTRAER INFORMACIÓN
            $estadoCDR = $this->procesarCDRCorregido($cdrXML);
            
            error_log("✅ Respuesta SUNAT procesada correctamente");
            error_log("📋 Estado CDR: " . $estadoCDR['estado']);
            
            return [
                'success' => true,
                'cdr_base64' => $applicationResponse,
                'cdr_xml' => $cdrXML,
                'estado' => $estadoCDR['estado'],
                'codigo_respuesta' => $estadoCDR['codigo'],
                'descripcion' => $estadoCDR['descripcion'],
                'observaciones' => $estadoCDR['observaciones'] ?? []
            ];
            
        } catch (Exception $e) {
            error_log("❌ Error procesando respuesta SUNAT: " . $e->getMessage());
            $this->guardarRespuestaParaDebug($respuestaXML, 'error_processing');
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => 'SUNAT_RESPONSE_ERROR'
            ];
        }
    }
     private function limpiarRespuestaSOAP($respuesta) {
        error_log("🧹 Limpiando respuesta SOAP...");
        
        // 1. Remover BOM y caracteres especiales
        $respuesta = preg_replace('/^\xEF\xBB\xBF/', '', $respuesta);
        $respuesta = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $respuesta);
        
        // 2. Normalizar encodings
        if (!mb_check_encoding($respuesta, 'UTF-8')) {
            $respuesta = utf8_encode($respuesta);
        }
        
        // 3. Normalizar saltos de línea
        $respuesta = str_replace(["\r\n", "\r"], "\n", $respuesta);
        
        // 4. Remover espacios excesivos pero mantener estructura XML
        $respuesta = preg_replace('/\n\s*\n/', "\n", $respuesta);
        
        error_log("✅ Respuesta limpiada: " . strlen($respuesta) . " caracteres");
        return trim($respuesta);
    }
    private function parsearXMLSeguro($xmlString) {
        error_log("🔍 Parseando XML con método compatible...");
        
        $dom = new DOMDocument('1.0', 'UTF-8');
        
        // Configuración básica compatible con todas las versiones de PHP
        $dom->recover = true;
        $dom->strictErrorChecking = false;
        $dom->validateOnParse = false;
        $dom->resolveExternals = false;
        $dom->substituteEntities = false;
        
        // Suprimir warnings temporalmente
        $useErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();
        
        // OPCIONES COMPATIBLES - Sin usar constantes no disponibles
        $opciones = 0;
        
        // Verificar y agregar constantes solo si existen
        if (defined('LIBXML_NOCDATA')) {
            $opciones |= LIBXML_NOCDATA;
        }
        
        if (defined('LIBXML_NOBLANKS')) {
            $opciones |= LIBXML_NOBLANKS;
        }
        
        if (defined('LIBXML_RECOVER')) {
            $opciones |= LIBXML_RECOVER;
        }
        
        if (defined('LIBXML_NOENT')) {
            $opciones |= LIBXML_NOENT;
        }
        
        if (defined('LIBXML_NONET')) {
            $opciones |= LIBXML_NONET;
        }
        
        // Intentar cargar XML con opciones disponibles
        $loaded = ($opciones > 0) ? $dom->loadXML($xmlString, $opciones) : $dom->loadXML($xmlString);
        
        if (!$loaded) {
            $errors = libxml_get_errors();
            $errorMsg = "Error parseando XML SUNAT: ";
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $errorMsg .= trim($error->message) . " (Línea: {$error->line}) ";
                }
            } else {
                $errorMsg .= "XML malformado o corrupto";
            }
            
            libxml_clear_errors();
            libxml_use_internal_errors($useErrors);
            
            // FALLBACK: Intentar limpiar y re-parsear
            error_log("⚠️ Primer intento falló, intentando limpiar XML...");
            $xmlLimpio = $this->limpiarXMLRespuestaDrástico($xmlString);
            
            if ($xmlLimpio !== $xmlString) {
                $loaded = $dom->loadXML($xmlLimpio);
                if ($loaded) {
                    error_log("✅ XML parseado después de limpieza");
                    libxml_use_internal_errors($useErrors);
                    return $dom;
                }
            }
            
            throw new Exception($errorMsg);
        }
        
        libxml_use_internal_errors($useErrors);
        error_log("✅ XML parseado correctamente");
        
        return $dom;
    }
    private function verificarSOAPFaults($dom) {
        $faultSelectors = [
            '//soap:Fault',
            '//soapenv:Fault', 
            '//env:Fault',
            '//*[local-name()="Fault"]'
        ];
        
        $xpath = new DOMXPath($dom);
        
        // Registrar namespaces comunes
        $xpath->registerNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
        $xpath->registerNamespace('soapenv', 'http://schemas.xmlsoap.org/soap/envelope/');
        $xpath->registerNamespace('env', 'http://schemas.xmlsoap.org/soap/envelope/');
        
        foreach ($faultSelectors as $selector) {
            $faults = $xpath->query($selector);
            if ($faults && $faults->length > 0) {
                $fault = $faults->item(0);
                
                // Extraer detalles del fault
                $faultCode = $this->extraerValorNodo($xpath, $fault, './/faultcode | .//*[local-name()="faultcode"]');
                $faultString = $this->extraerValorNodo($xpath, $fault, './/faultstring | .//*[local-name()="faultstring"]');
                $detail = $this->extraerValorNodo($xpath, $fault, './/detail | .//*[local-name()="detail"]');
                
                $mensajeError = "SOAP Fault encontrado:";
                if ($faultCode) $mensajeError .= " Código: $faultCode";
                if ($faultString) $mensajeError .= " Mensaje: $faultString";
                if ($detail) $mensajeError .= " Detalle: $detail";
                
                throw new Exception($mensajeError);
            }
        }
    }
 private function limpiarXMLRespuestaDrástico($xml) {
        error_log("🧹 Aplicando limpieza drástica al XML...");
        
        // 1. Remover BOM y caracteres especiales
        $xml = preg_replace('/^\xEF\xBB\xBF/', '', $xml);
        
        // 2. Remover caracteres de control problemáticos
        $xml = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $xml);
        
        // 3. Normalizar encoding si no es UTF-8
        if (!mb_check_encoding($xml, 'UTF-8')) {
            if (function_exists('iconv')) {
                $xml = iconv('', 'UTF-8//IGNORE', $xml);
            } else {
                $xml = utf8_encode($xml);
            }
        }
        
        // 4. Normalizar saltos de línea
        $xml = str_replace(["\r\n", "\r"], "\n", $xml);
        
        // 5. Corregir declaración XML si está mal formada
        if (!preg_match('/^<\?xml/', trim($xml))) {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $xml;
        }
        
        // 6. Remover espacios problemáticos en tags
        $xml = preg_replace('/>\s+</', '><', $xml);
        
        // 7. Escapar caracteres problemáticos en contenido
        $xml = preg_replace_callback('/>([^<]*)</s', function($matches) {
            $contenido = $matches[1];
            $contenido = htmlspecialchars($contenido, ENT_XML1 | ENT_COMPAT, 'UTF-8', false);
            return '>' . $contenido . '<';
        }, $xml);
        
        error_log("✅ Limpieza drástica completada: " . strlen($xml) . " caracteres");
        return trim($xml);
    }
private function extraerTextoElemento($dom, $tagNames) {
    foreach ($tagNames as $tagName) {
        $elements = $dom->getElementsByTagName($tagName);
        if ($elements->length > 0) {
            return trim($elements->item(0)->nodeValue);
        }
    }
    return 'No disponible';
}

// ===== 4. MÉTODO PARA EXTRAER APPLICATION RESPONSE =====
private function extraerApplicationResponseCorregido($dom) {
        error_log("🔍 Buscando applicationResponse con múltiples estrategias...");
        
        $xpath = new DOMXPath($dom);
        
        // Registrar namespaces SUNAT
        $xpath->registerNamespace('soap', 'http://schemas.xmlsoap.org/soap/envelope/');
        $xpath->registerNamespace('ser', 'http://service.sunat.gob.pe');
        
        // ESTRATEGIA 1: Búsqueda por XPath específicos
        $xpathSelectors = [
            '//ser:sendBillResponse/applicationResponse',
            '//sendBillResponse/applicationResponse',
            '//*[local-name()="sendBillResponse"]/*[local-name()="applicationResponse"]',
            '//applicationResponse',
            '//*[local-name()="applicationResponse"]',
            '//return',
            '//*[local-name()="return"]'
        ];
        
        foreach ($xpathSelectors as $selector) {
            error_log("🔎 Probando selector: $selector");
            $nodes = $xpath->query($selector);
            
            if ($nodes && $nodes->length > 0) {
                $node = $nodes->item(0);
                $content = trim($node->nodeValue);
                
                if (!empty($content) && $this->esBase64Valido($content)) {
                    error_log("✅ ApplicationResponse encontrado con selector: $selector");
                    error_log("📏 Longitud Base64: " . strlen($content) . " caracteres");
                    return $content;
                }
            }
        }
        
        // ESTRATEGIA 2: Búsqueda recursiva en todos los elementos
        error_log("🔄 Iniciando búsqueda recursiva...");
        $applicationResponse = $this->buscarApplicationResponseRecursivo($dom->documentElement);
        
        if ($applicationResponse) {
            error_log("✅ ApplicationResponse encontrado por búsqueda recursiva");
            return $applicationResponse;
        }
        
        // ESTRATEGIA 3: Análisis de estructura completa para debug
        error_log("🔍 ApplicationResponse no encontrado. Analizando estructura XML:");
        $this->analizarEstructuraXML($dom, 3);
        
        return null;
    }
     private function buscarApplicationResponseRecursivo($node, $profundidad = 0) {
        if ($profundidad > 10) return null; // Evitar recursión infinita
        
        // Verificar si el nodo actual contiene Base64 válido
        if ($node->nodeType === XML_ELEMENT_NODE) {
            $contenido = trim($node->nodeValue);
            
            // Verificar si es un nodo hoja con contenido Base64
            if (!empty($contenido) && 
                $node->childNodes->length <= 1 && 
                $this->esBase64Valido($contenido) &&
                strlen($contenido) > 100) { // Base64 mínimo significativo
                
                error_log("💡 Posible ApplicationResponse en nodo: " . $node->nodeName);
                return $contenido;
            }
        }
        
        // Buscar recursivamente en hijos
        foreach ($node->childNodes as $child) {
            $resultado = $this->buscarApplicationResponseRecursivo($child, $profundidad + 1);
            if ($resultado) return $resultado;
        }
        
        return null;
    }
    
    /**
     * VALIDACIÓN MEJORADA DE BASE64
     */
    private function esBase64Valido($string) {
        // Verificaciones básicas
        if (empty($string) || strlen($string) < 4) return false;
        
        // Verificar que solo contenga caracteres Base64
        if (!preg_match('/^[A-Za-z0-9+\/]+=*$/', $string)) return false;
        
        // Verificar longitud válida para Base64 (múltiplo de 4)
        if (strlen($string) % 4 !== 0) return false;
        
        // Intentar decodificar
        $decoded = base64_decode($string, true);
        if ($decoded === false) return false;
        
        // Verificar que la re-codificación coincida (excluir padding)
        $reencoded = base64_encode($decoded);
        if (rtrim($string, '=') !== rtrim($reencoded, '=')) return false;
        
        return true;
    }
    
    /**
     * VALIDACIÓN Y DECODIFICACIÓN DE BASE64
     */
    private function validarYDecodificarBase64($base64String) {
        error_log("🔐 Validando y decodificando Base64...");
        error_log("📏 Longitud Base64: " . strlen($base64String) . " caracteres");
        
        // Limpiar Base64 (remover espacios, saltos, etc.)
        $base64Limpio = preg_replace('/\s/', '', $base64String);
        
        if (!$this->esBase64Valido($base64Limpio)) {
            throw new Exception("ApplicationResponse no contiene Base64 válido");
        }
        
        $datosDecodificados = base64_decode($base64Limpio, true);
        if ($datosDecodificados === false) {
            throw new Exception("Error decodificando applicationResponse desde Base64");
        }
        
        error_log("✅ Base64 decodificado: " . strlen($datosDecodificados) . " bytes");
        
        // Verificar que los datos parezcan un ZIP válido
        if (!$this->esZIPValido($datosDecodificados)) {
            // Guardar datos para análisis
            $debugFile = sys_get_temp_dir() . '/sunat_decoded_debug_' . time() . '.bin';
            file_put_contents($debugFile, $datosDecodificados);
            error_log("🔍 Datos decodificados guardados para debug: $debugFile");
            
            throw new Exception("Los datos decodificados no parecen ser un archivo ZIP válido");
        }
        
        return $datosDecodificados;
    }
    
    /**
     * VERIFICACIÓN DE ZIP VÁLIDO
     */
    private function esZIPValido($datos) {
        // Un ZIP válido debe empezar con la firma 'PK'
        if (strlen($datos) < 4) return false;
        
        $signature = substr($datos, 0, 2);
        return $signature === 'PK';
    }
    
    /**
     * EXTRACCIÓN DE XML DESDE ZIP
     */
    private function extraerXMLDesdeZIP($zipData) {
        error_log("📦 Procesando ZIP del CDR...");
        
        // Crear archivo temporal para el ZIP
        $tempZipFile = tempnam(sys_get_temp_dir(), 'sunat_cdr_');
        if (!file_put_contents($tempZipFile, $zipData)) {
            throw new Exception("No se pudo crear archivo ZIP temporal");
        }
        
        try {
            $zip = new ZipArchive();
            $result = $zip->open($tempZipFile);
            
            if ($result !== TRUE) {
                throw new Exception("Error abriendo ZIP del CDR: Código $result");
            }
            
            error_log("📋 ZIP abierto, archivos encontrados: " . $zip->numFiles);
            
            // Buscar archivo XML en el ZIP
            $xmlContent = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $fileName = $zip->getNameIndex($i);
                error_log("📄 Archivo en ZIP: $fileName");
                
                if (pathinfo($fileName, PATHINFO_EXTENSION) === 'xml') {
                    $xmlContent = $zip->getFromIndex($i);
                    error_log("✅ XML extraído del ZIP: $fileName");
                    break;
                }
            }
            
            $zip->close();
            
            if ($xmlContent === null || $xmlContent === false) {
                throw new Exception("No se encontró archivo XML válido en el ZIP del CDR");
            }
            
            error_log("✅ CDR XML extraído: " . strlen($xmlContent) . " caracteres");
            return $xmlContent;
            
        } finally {
            // Limpiar archivo temporal
            @unlink($tempZipFile);
        }
    }
    
    /**
     * PROCESAMIENTO CORREGIDO DEL CDR
     */
    private function procesarCDRCorregido($cdrXML) {
        try {
            error_log("📋 Procesando CDR XML...");
            
            $dom = new DOMDocument();
            if (!$dom->loadXML($cdrXML)) {
                throw new Exception("CDR XML inválido o corrupto");
            }
            
            $xpath = new DOMXPath($dom);
            
            // Registrar namespaces del CDR
            $namespaces = [
                'cac' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2',
                'cbc' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2',
                'ext' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2'
            ];
            
            foreach ($namespaces as $prefix => $uri) {
                $xpath->registerNamespace($prefix, $uri);
            }
            
            // Extraer código de respuesta con múltiples estrategias
            $codigoRespuesta = $this->extraerCodigoRespuesta($xpath);
            $descripcion = $this->extraerDescripcionRespuesta($xpath);
            $observaciones = $this->extraerObservaciones($xpath);
            
            // Determinar estado basado en código
            $estado = $this->determinarEstadoCDR($codigoRespuesta);
            
            error_log("📊 CDR procesado:");
            error_log("   - Código: $codigoRespuesta");
            error_log("   - Estado: $estado");
            error_log("   - Descripción: $descripcion");
            
            return [
                'estado' => $estado,
                'codigo' => $codigoRespuesta,
                'descripcion' => $descripcion,
                'observaciones' => $observaciones
            ];
            
        } catch (Exception $e) {
            error_log("❌ Error procesando CDR: " . $e->getMessage());
            
            // Guardar CDR para debug
            $debugFile = sys_get_temp_dir() . '/cdr_debug_' . time() . '.xml';
            file_put_contents($debugFile, $cdrXML);
            error_log("🔍 CDR guardado para debug: $debugFile");
            
            return [
                'estado' => 'error',
                'codigo' => 'CDR_PARSE_ERROR',
                'descripcion' => 'Error procesando CDR: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * EXTRAER CÓDIGO DE RESPUESTA DEL CDR
     */
    private function extraerCodigoRespuesta($xpath) {
        $selectors = [
            '//cbc:ResponseCode',
            '//*[local-name()="ResponseCode"]',
            '//ResponseCode',
            '//cac:DocumentResponse/cac:Response/cbc:ResponseCode'
        ];
        
        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes && $nodes->length > 0) {
                $codigo = trim($nodes->item(0)->nodeValue);
                if (!empty($codigo)) {
                    return $codigo;
                }
            }
        }
        
        return '9999'; // Código por defecto si no se encuentra
    }
     private function extraerDescripcionRespuesta($xpath) {
        $selectors = [
            '//cbc:Description',
            '//*[local-name()="Description"]',
            '//Description',
            '//cac:DocumentResponse/cac:Response/cbc:Description'
        ];
        
        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes && $nodes->length > 0) {
                $descripcion = trim($nodes->item(0)->nodeValue);
                if (!empty($descripcion)) {
                    return $descripcion;
                }
            }
        }
        
        return 'Sin descripción disponible';
    }
    
    /**
     * EXTRAER OBSERVACIONES DEL CDR
     */
    private function extraerObservaciones($xpath) {
        $observaciones = [];
        
        $selectors = [
            '//cbc:Note',
            '//*[local-name()="Note"]',
            '//Note'
        ];
        
        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector);
            for ($i = 0; $i < $nodes->length; $i++) {
                $observacion = trim($nodes->item($i)->nodeValue);
                if (!empty($observacion)) {
                    $observaciones[] = $observacion;
                }
            }
        }
        
        return $observaciones;
    }
    
    /**
     * DETERMINAR ESTADO BASADO EN CÓDIGO CDR
     */
    private function determinarEstadoCDR($codigo) {
        // Códigos SUNAT estándar
        $codigosAceptado = ['0', '0000'];
        $codigosObservaciones = ['1000', '1001', '1002', '1003', '1004'];
        
        if (in_array($codigo, $codigosAceptado)) {
            return 'aceptado';
        }
        
        if (in_array($codigo, $codigosObservaciones)) {
            return 'aceptado_con_observaciones';
        }
        
        // Códigos 2xxx = rechazado
        if (substr($codigo, 0, 1) === '2') {
            return 'rechazado';
        }
        
        // Códigos 3xxx = error
        if (substr($codigo, 0, 1) === '3') {
            return 'error';
        }
        
        // Por defecto
        return 'error';
    }

// ===== 5. MÉTODO PARA LOGGEAR ESTRUCTURA XML =====
private function logearEstructuraXML($dom, $maxDepth = 3) {
    $output = [];
    $this->recorrerNodos($dom->documentElement, 0, $maxDepth, $output);
    return implode("\n", $output);
}

private function recorrerNodos($node, $depth, $maxDepth, &$output) {
    if ($depth > $maxDepth) return;
    
    $indent = str_repeat("  ", $depth);
    $nodeInfo = $indent . "- " . $node->nodeName;
    
    if ($node->nodeValue && trim($node->nodeValue) && $node->childNodes->length <= 1) {
        $nodeInfo .= ": " . substr(trim($node->nodeValue), 0, 50);
    }
    
    $output[] = $nodeInfo;
    
    foreach ($node->childNodes as $child) {
        if ($child->nodeType === XML_ELEMENT_NODE) {
            $this->recorrerNodos($child, $depth + 1, $maxDepth, $output);
        }
    }
}

/**
 * Procesar CDR (Constancia de Recepción)
 */
private function procesarCDR($cdrXML) {
    try {
        $dom = new DOMDocument();
        if (!$dom->loadXML($cdrXML)) {
            throw new Exception("CDR XML inválido");
        }
        
        // Extraer código de respuesta
        $responseCode = $dom->getElementsByTagName('ResponseCode')->item(0);
        $codigo = $responseCode ? $responseCode->nodeValue : '9999';
        
        // Extraer descripción
        $description = $dom->getElementsByTagName('Description')->item(0);
        $descripcion = $description ? $description->nodeValue : 'Sin descripción';
        
        // Determinar estado según código
        $estado = 'aceptado';
        if (in_array($codigo, ['0', '0000'])) {
            $estado = 'aceptado';
        } elseif (in_array(substr($codigo, 0, 1), ['1', '2', '3'])) {
            $estado = 'rechazado';
        } else {
            $estado = 'error';
        }
        
        error_log("📋 CDR procesado - Código: $codigo, Estado: $estado, Descripción: $descripcion");
        
        return [
            'estado' => $estado,
            'codigo' => $codigo,
            'descripcion' => $descripcion
        ];
        
    } catch (Exception $e) {
        error_log("❌ Error procesando CDR: " . $e->getMessage());
        return [
            'estado' => 'error',
            'codigo' => 'ERROR_CDR',
            'descripcion' => $e->getMessage()
        ];
    }
}

/**
 * Actualizar comprobante con respuesta de SUNAT
 */
private function actualizarComprobanteConRespuesta($comprobanteId, $xmlFirmado, $resultadoEnvio) {
    // Calcular hash del XML firmado
    $hashCpe = hash('sha256', $xmlFirmado);
    
    $stmt = $this->conn->prepare("
        UPDATE comprobantes_electronicos 
        SET xml_firmado = ?, 
            estado_sunat = ?, 
            cdr_sunat = ?, 
            codigo_error = ?, 
            mensaje_error = ?,
            hash_cpe = ?,
            fecha_envio_sunat = NOW()
        WHERE id = ?
    ");
    
    if ($stmt) {
        $estado = $resultadoEnvio['estado'];
        $cdr = $resultadoEnvio['cdr_base64'] ?? null;
        $codigo = $resultadoEnvio['codigo_respuesta'] ?? null;
        $mensaje = $resultadoEnvio['descripcion'] ?? 'Procesado correctamente';
        
        $stmt->bind_param("ssssssi", 
            $xmlFirmado, 
            $estado, 
            $cdr, 
            $codigo, 
            $mensaje,
            $hashCpe,  // ← NUEVO: Agregar hash
            $comprobanteId
        );
        
        if ($stmt->execute()) {
            error_log("✅ Comprobante ID $comprobanteId actualizado con hash: $hashCpe");
        } else {
            error_log("❌ Error actualizando comprobante: " . $stmt->error);
        }
        
        $stmt->close();
    }
}


/**
 * Método de prueba para verificar conexión
 */
public function probarConexionSunat() {
    try {
        $config = SunatConfig::obtenerConfiguracionAmbiente('produccion');
        
        // Crear SOAP simple de prueba
        $soapTest = '<?xml version="1.0" encoding="UTF-8"?>
        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
            <soapenv:Header />
            <soapenv:Body>
                <getStatus xmlns="http://service.sunat.gob.pe">
                    <ticket>TEST</ticket>
                </getStatus>
            </soapenv:Body>
        </soapenv:Envelope>';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $config['url'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $soapTest,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "urn:getStatus"'
            ],
            CURLOPT_USERPWD => $config['usuario'] . ':' . $config['clave'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC
        ]);
        
        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        return [
            'conectado' => !$error && $httpCode > 0,
            'codigo_http' => $httpCode,
            'error' => $error,
            'respuesta_longitud' => strlen($respuesta),
            'respuesta_preview' => substr($respuesta, 0, 200)
        ];
        
    } catch (Exception $e) {
        return [
            'conectado' => false,
            'error' => $e->getMessage()
        ];
    }
}   
   
private function actualizarEstadoSunat($comprobanteId, $estado, $mensaje = null, $codigo = null, $hash = null) {
    try {
        $stmt = $this->conn->prepare("
            UPDATE comprobantes_electronicos 
            SET estado_sunat = ?, 
                mensaje_error = ?,
                codigo_error = ?,
                hash_cpe = ?,
                fecha_envio_sunat = NOW() 
            WHERE id = ?
        ");
        
        if (!$stmt) {
            throw new Exception("Error preparando actualización: " . $this->conn->error);
        }
        
        $stmt->bind_param("ssssi", $estado, $mensaje, $codigo, $hash, $comprobanteId);
        
        if (!$stmt->execute()) {
            throw new Exception("Error ejecutando actualización: " . $stmt->error);
        }
        
        $stmt->close();
        error_log("✅ Estado actualizado: ID $comprobanteId -> $estado");
        
        return true;
        
    } catch (Exception $e) {
        error_log("❌ Error actualizando estado: " . $e->getMessage());
        return false;
    }
}
public function obtenerEstadoComprobante($comprobanteId) {
    $stmt = $this->conn->prepare("
        SELECT id, serie, numero, estado_sunat, codigo_error, mensaje_error, 
               fecha_envio_sunat, fecha_registro
        FROM comprobantes_electronicos 
        WHERE id = ?
    ");
    
    if (!$stmt) {
        return ['error' => 'Error preparando consulta: ' . $this->conn->error];
    }
    
    $stmt->bind_param("i", $comprobanteId);
    $stmt->execute();
    $result = $stmt->get_result();
    $comprobante = $result->fetch_assoc();
    $stmt->close();
    
    if (!$comprobante) {
        return ['error' => 'Comprobante no encontrado'];
    }
    
    return $comprobante;
}
    
    /**
     * Obtener comprobantes por cliente
     */
public function obtenerComprobantesPorCliente($clienteId) {
    // DEBUG: Verificar que se está llamando correctamente
    error_log("DEBUG - Buscando comprobantes para cliente ID: " . $clienteId);
    
    $stmt = $this->conn->prepare("
        SELECT 
            c.id,
            c.tipo_comprobante,
            c.serie,
            c.numero,
            c.fecha_emision,
            c.total,
            c.estado_sunat,
            c.concepto,
            c.fecha_registro,
            p.fecha_pago,
            p.monto as monto_pago
        FROM comprobantes_electronicos c
        LEFT JOIN pagos p ON c.pago_id = p.id
        WHERE c.cliente_id = ?
        ORDER BY c.fecha_registro DESC
    ");
    
    if (!$stmt) {
        error_log("ERROR - No se pudo preparar consulta: " . $this->conn->error);
        return [];
    }
    
    $stmt->bind_param("i", $clienteId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comprobantes = [];
    while ($row = $result->fetch_assoc()) {
        $comprobantes[] = $row;
    }
    
    $stmt->close();
    
    // DEBUG: Verificar resultados
    error_log("DEBUG - Comprobantes encontrados: " . count($comprobantes));
    if (count($comprobantes) > 0) {
        error_log("DEBUG - Primer comprobante: " . print_r($comprobantes[0], true));
    }
    
    return $comprobantes;
}
    
    /**
     * Generar PDF del comprobante (HTML)
     */
    public function generarPDFComprobante($comprobanteId) {
        $stmt = $this->conn->prepare("
            SELECT 
                c.*,
                cl.nombres, 
                cl.apellidos, 
                cl.dni, 
                cl.manzana, 
                cl.lote,
                cl.telefono
            FROM comprobantes_electronicos c
            JOIN clientes cl ON c.cliente_id = cl.id
            WHERE c.id = ?
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param("i", $comprobanteId);
        $stmt->execute();
        $comprobante = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$comprobante) {
            return false;
        }
        
        return $this->generarHTMLComprobante($comprobante);
    }
    
    /**
     * Generar HTML del comprobante
     */
     
    private function generarHTMLComprobante($comprobante) {
        $tipoTexto = ($comprobante['tipo_comprobante'] == 'factura') ? 
                    'FACTURA ELECTRÓNICA' : 
                    'BOLETA DE VENTA ELECTRÓNICA';
        
        $fechaEmision = date('d/m/Y', strtotime($comprobante['fecha_emision']));
        $nombreCompleto = trim($comprobante['nombres'] . ' ' . $comprobante['apellidos']);
        $comprobanteNumero = $comprobante['serie'] . '-' . $comprobante['numero'];
        
        $html = "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>{$tipoTexto} {$comprobanteNumero}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Arial', sans-serif; 
            line-height: 1.4; 
            color: #333;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header { 
            text-align: center; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px; 
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header h1 { 
            font-size: 24px; 
            margin-bottom: 10px;
            font-weight: bold;
        }
        .header h2 { 
            font-size: 18px; 
            margin-bottom: 15px;
            opacity: 0.9;
        }
        .numero-comprobante {
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 10px;
        }
        .info-empresa {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
        }
        .datos-cliente { 
            background: #fff;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .datos-cliente h3 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .tabla-items { 
            width: 100%; 
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .tabla-items th { 
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 10px;
            text-align: left;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        .tabla-items td { 
            border: 1px solid #e9ecef;
            padding: 15px 10px;
            vertical-align: top;
        }
        .tabla-items tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .totales { 
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #e9ecef;
            margin: 20px 0;
        }
        .totales table {
            width: 100%;
            margin-top: 10px;
        }
        .totales td {
            padding: 8px 15px;
            border-bottom: 1px solid #dee2e6;
        }
        .total-final {
            background: #667eea !important;
            color: white !important;
            font-weight: bold;
            font-size: 16px;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
            background: #e9ecef;
            border-radius: 8px;
            color: #6c757d;
            font-size: 12px;
        }
        .estado-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .estado-enviado { background: #d4edda; color: #155724; }
        .estado-pendiente { background: #fff3cd; color: #856404; }
        .estado-aceptado { background: #d1ecf1; color: #0c5460; }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class='header'>
        <h1>" . SunatConfig::RAZON_SOCIAL . "</h1>
        <p>RUC: " . SunatConfig::RUC . "</p>
        <p>" . SunatConfig::DIRECCION . "</p>
        <h2>{$tipoTexto}</h2>
        <div class='numero-comprobante'>{$comprobanteNumero}</div>
        <p><strong>Fecha de Emisión:</strong> {$fechaEmision}</p>
        <span class='estado-badge estado-{$comprobante['estado_sunat']}'>{$comprobante['estado_sunat']}</span>
    </div>
    
    <div class='datos-cliente'>
        <h3>Datos del Cliente</h3>
        <table style='width: 100%;'>
            <tr>
                <td style='width: 30%; font-weight: bold;'>Nombre/Razón Social:</td>
                <td>{$nombreCompleto}</td>
            </tr>
            <tr>
                <td style='font-weight: bold;'>Documento:</td>
                <td>{$comprobante['dni']}</td>
            </tr>
            <tr>
                <td style='font-weight: bold;'>Lote:</td>
                <td>Manzana {$comprobante['manzana']} - Lote {$comprobante['lote']}</td>
            </tr>";
            
       
        
        if (!empty($comprobante['telefono'])) {
            $html .= "<tr><td style='font-weight: bold;'>Teléfono:</td><td>{$comprobante['telefono']}</td></tr>";
        }
        
        $html .= "
        </table>
    </div>
    
    <table class='tabla-items'>
        <thead>
            <tr>
                <th style='width: 10%;'>Item</th>
                <th style='width: 50%;'>Descripción</th>
                <th style='width: 10%;'>Cant.</th>
                <th style='width: 15%;'>Valor Unit.</th>
                <th style='width: 15%;'>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style='text-align: center;'>1</td>
                <td>{$comprobante['concepto']}</td>
                <td style='text-align: center;'>1.00</td>
                <td style='text-align: right;'>S/. " . number_format($comprobante['subtotal'], 2) . "</td>
                <td style='text-align: right;'>S/. " . number_format($comprobante['subtotal'], 2) . "</td>
            </tr>
        </tbody>
    </table>
    
    <div class='totales'>
        <h3 style='margin-bottom: 15px; color: #667eea;'>RESUMEN</h3>
        <table>
            <tr>
                <td style='width: 70%; text-align: right;'><strong>Sub Total:</strong></td>
                <td style='text-align: right;'><strong>S/. " . number_format($comprobante['subtotal'], 2) . "</strong></td>
            </tr>
            <tr>
                <td style='text-align: right;'><strong>I.G.V. (18%):</strong></td>
                <td style='text-align: right;'><strong>S/. " . number_format($comprobante['igv'], 2) . "</strong></td>
            </tr>
            <tr class='total-final'>
                <td style='text-align: right;'><strong>TOTAL A PAGAR:</strong></td>
                <td style='text-align: right;'><strong>S/. " . number_format($comprobante['total'], 2) . "</strong></td>
            </tr>
        </table>
    </div>
    
    <div class='footer'>
        <p><strong>Representación impresa del comprobante electrónico</strong></p>
        <p>Este documento ha sido generado electrónicamente y tiene validez legal</p>
        <p>Generado el " . date('d/m/Y H:i:s') . "</p>
        <br>
        <p style='font-size: 10px; color: #999;'>
            Sistema de Facturación Electrónica - " . SunatConfig::RAZON_SOCIAL . "
        </p>
    </div>
</body>
</html>";
        
        return $html;
    }
    
    /**
     * Método para regenerar comprobante
     */
    public function regenerarComprobante($comprobanteId) {
        // Obtener datos del comprobante existente
        $stmt = $this->conn->prepare("
            SELECT cliente_id, pago_id, total, concepto 
            FROM comprobantes_electronicos 
            WHERE id = ?
        ");
        
        if (!$stmt) {
            return ['success' => false, 'error' => 'Error preparando consulta'];
        }
        
        $stmt->bind_param("i", $comprobanteId);
        $stmt->execute();
        $comprobante = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$comprobante) {
            return ['success' => false, 'error' => 'Comprobante no encontrado'];
        }
        
        // Eliminar comprobante anterior
        $this->conn->prepare("DELETE FROM comprobantes_electronicos WHERE id = ?")->execute([$comprobanteId]);
        
        // Generar nuevo comprobante
        return $this->generarComprobanteParaPago(
            $comprobante['pago_id'],
            $comprobante['cliente_id'],
            $comprobante['total'],
            $comprobante['concepto']
        );
    }
    
    /**
     * Obtener estadísticas de comprobantes
     */
    public function obtenerEstadisticas() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_comprobantes,
                COUNT(CASE WHEN tipo_comprobante = 'boleta' THEN 1 END) as total_boletas,
                COUNT(CASE WHEN tipo_comprobante = 'factura' THEN 1 END) as total_facturas,
                COUNT(CASE WHEN estado_sunat = 'aceptado' THEN 1 END) as aceptados,
                COUNT(CASE WHEN estado_sunat = 'pendiente' THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado_sunat = 'error' THEN 1 END) as errores,
                SUM(total) as monto_total_facturado
            FROM comprobantes_electronicos
            WHERE fecha_emision >= CURDATE() - INTERVAL 30 DAY
        ");
        
        if ($stmt) {
            $stmt->execute();
            $resultado = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            return $resultado;
        }
        
        return [];
    }
    public function repararNumeracionMasiva() {
    error_log("🔧 REPARANDO NUMERACIÓN MASIVA");
    
    $stmt = $this->conn->prepare("
        UPDATE comprobantes_electronicos 
        SET numero = LPAD(id, 8, '0') 
        WHERE serie = 'B001'
        ORDER BY id
    ");
    
    if ($stmt->execute()) {
        error_log("✅ Numeración reparada correctamente");
        return true;
    }
    
    return false;
}
/**
 * Extraer valor de un nodo usando XPath
 */
private function extraerValorNodo($xpath, $contextNode, $query) {
    try {
        $nodes = $xpath->query($query, $contextNode);
        if ($nodes && $nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return null;
    } catch (Exception $e) {
        error_log("Error extrayendo valor de nodo: " . $e->getMessage());
        return null;
    }
}

/**
 * Analizar estructura XML para debug
 */
private function analizarEstructuraXML($dom, $maxDepth = 3) {
    error_log("Estructura XML (profundidad máxima: $maxDepth):");
    $this->recorrerNodosParaAnalisis($dom->documentElement, 0, $maxDepth);
}

/**
 * Recorrer nodos para análisis
 */
private function recorrerNodosParaAnalisis($node, $depth, $maxDepth) {
    if ($depth > $maxDepth) return;
    
    $indent = str_repeat("  ", $depth);
    $nodeInfo = $indent . "- " . $node->nodeName;
    
    if ($node->nodeType === XML_ELEMENT_NODE && $node->childNodes->length <= 1) {
        $content = trim($node->nodeValue);
        if (!empty($content)) {
            $preview = substr($content, 0, 50);
            $nodeInfo .= " (contenido: " . $preview . "...)";
        }
    }
    
    if ($node->hasAttributes()) {
        $attributes = [];
        foreach ($node->attributes as $attr) {
            $attributes[] = $attr->name . '="' . $attr->value . '"';
        }
        $nodeInfo .= " [" . implode(", ", $attributes) . "]";
    }
    
    error_log($nodeInfo);
    
    foreach ($node->childNodes as $child) {
        if ($child->nodeType === XML_ELEMENT_NODE) {
            $this->recorrerNodosParaAnalisis($child, $depth + 1, $maxDepth);
        }
    }
}

/**
 * Guardar respuesta para debug
 */
private function guardarRespuestaParaDebug($respuestaXML, $tipo = 'debug') {
    try {
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "sunat_response_{$tipo}_{$timestamp}.xml";
        $filepath = sys_get_temp_dir() . '/' . $filename;
        
        if (file_put_contents($filepath, $respuestaXML)) {
            error_log("Respuesta SUNAT guardada para debug: $filepath");
        }
    } catch (Exception $e) {
        error_log("Error guardando debug: " . $e->getMessage());
    }
}
}
?>