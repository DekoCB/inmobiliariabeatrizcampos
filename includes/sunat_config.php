<?php
/**
 * CONFIGURACIÓN SUNAT CORREGIDA PARA HOSTINGER
 * Archivo: includes/sunat_config.php
 */

class SunatConfig {
    
    // ===== CREDENCIALES REALES =====
    const RUC = '20612278611';
    const USUARIO_SOL = '46598212';
    const CLAVE_SOL = 'Leoo8611';
    
    // ===== CERTIFICADO DIGITAL - CORREGIDO =====
    const CERTIFICADO_NOMBRE = 'certificado.pfx';
    const CERTIFICADO_CLAVE = 'Leoninmo77';
    
    // ===== URLs OFICIALES SUNAT =====
    const URL_BETA = 'https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService';
    const URL_PRODUCCION = 'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService';
    
    // ===== DATOS DE LA EMPRESA =====
    const RAZON_SOCIAL = 'LEONGRUP S.A.C.';
    const NOMBRE_COMERCIAL = 'SELVA CLUB';
    const DIRECCION = 'JR. AREQUIPA 1689, HUANCAYO';
    const URBANIZACION = '';
    const PROVINCIA = 'HUANCAYO';
    const DEPARTAMENTO = 'JUNIN';
    const DISTRITO = 'HUANCAYO';
    const UBIGEO = '120101';
    const CODIGO_PAIS = 'PE';
    
    // ===== SERIES =====
    const SERIE_FACTURA = 'F001';
    const SERIE_BOLETA = 'B001';
    
    // ===== IMPUESTOS =====
    const IGV_RATE = 0.18;
    const IGV_CODIGO = '1000';
    const IGV_NOMBRE = 'IGV';
    const IGV_CODIGO_INTERNACIONAL = 'VAT';
    
    // ===== CÓDIGOS SUNAT =====
    const TIPO_DOCUMENTO_FACTURA = '01';
    const TIPO_DOCUMENTO_BOLETA = '03';
    const TIPO_OPERACION_VENTA = '01'; // Para facturas
    const CODIGO_MONEDA = 'PEN';
    
    const TIPO_DOC_DNI = '1';
    const TIPO_DOC_RUC = '6';
    
    /**
     * MÉTODO CORREGIDO para obtener ruta del certificado
     */
    public static function obtenerRutaCertificado() {

        
        $directorioScript = dirname(__FILE__); // /path/to/public_html/includes/
        $directorioPublic = dirname($directorioScript); // /path/to/public_html/
        
        // Lista de rutas en orden de prioridad para Hostinger
        $rutas_posibles = [
            // 1. En public_html/ junto a selvacobranza.php
            $directorioPublic . '/' . self::CERTIFICADO_NOMBRE,
            
            // 2. En includes/ (mismo directorio que este archivo)
            $directorioScript . '/' . self::CERTIFICADO_NOMBRE,
            
            // 3. Usando DOCUMENT_ROOT
            $_SERVER['DOCUMENT_ROOT'] . '/' . self::CERTIFICADO_NOMBRE,
            
            // 4. Relativo desde donde se ejecuta el script
            './certificado.pfx',
            '../certificado.pfx',
            
            // 5. Solo el nombre (en caso de estar en PATH)
            self::CERTIFICADO_NOMBRE
        ];
        
        error_log("🔍 HOSTINGER - Buscando certificado...");
        error_log("📁 Directorio includes: " . $directorioScript);
        error_log("📁 Directorio public_html: " . $directorioPublic);
        error_log("📁 DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT']);
        
        foreach ($rutas_posibles as $indice => $ruta) {
            if (file_exists($ruta) && is_readable($ruta) && filesize($ruta) > 0) {
                error_log("✅ CERTIFICADO ENCONTRADO en ruta " . ($indice + 1) . ": $ruta");
                return realpath($ruta);
            } else {
                $existe = file_exists($ruta) ? 'SÍ' : 'NO';
                $tamaño = file_exists($ruta) ? filesize($ruta) : 0;
                error_log("❌ Ruta " . ($indice + 1) . " ($ruta): Existe=$existe, Tamaño=$tamaño bytes");
            }
        }
        
        error_log("💥 CERTIFICADO NO ENCONTRADO en ninguna ubicación");
        return false;
    }
    
    /**
     * VERIFICACIÓN COMPLETA de configuración
     */
     
    public static function verificarConfiguracion() {
        $errores = [];
        $avisos = [];
        
        error_log("🔧 INICIANDO VERIFICACIÓN DE CONFIGURACIÓN SUNAT");
        
        // 1. Verificar RUC
        if (empty(self::RUC) || strlen(self::RUC) != 11) {
            $errores[] = "❌ RUC debe tener exactamente 11 dígitos";
        } elseif (!ctype_digit(self::RUC)) {
            $errores[] = "❌ RUC debe contener solo números";
        } else {
            error_log("✅ RUC válido: " . self::RUC);
        }
        
        // 2. Verificar credenciales SOL
        if (empty(self::USUARIO_SOL)) {
            $errores[] = "❌ Usuario SOL no configurado";
        } else {
            error_log("✅ Usuario SOL configurado: " . self::USUARIO_SOL);
        }
        
        if (empty(self::CLAVE_SOL)) {
            $errores[] = "❌ Clave SOL no configurada";
        } else {
            error_log("✅ Clave SOL configurada (longitud: " . strlen(self::CLAVE_SOL) . " caracteres)");
        }
        
        // 3. Verificar certificado - MUY DETALLADO
        error_log("🔍 VERIFICANDO CERTIFICADO...");
        $rutaCertificado = self::obtenerRutaCertificado();
        
        if (!$rutaCertificado) {
            $errores[] = "❌ Certificado digital no encontrado. Asegúrate de que 'certificado.pfx' esté en la raíz del proyecto";
            
            // Información de debug adicional
            $avisos[] = "📋 Debug Info - Directorio actual: " . getcwd();
            $avisos[] = "📋 Debug Info - __FILE__: " . __FILE__;
            $avisos[] = "📋 Debug Info - DOCUMENT_ROOT: " . $_SERVER['DOCUMENT_ROOT'];
            
        } else {
            // Verificar propiedades del archivo
            $size = filesize($rutaCertificado);
            $permisos = substr(sprintf('%o', fileperms($rutaCertificado)), -4);
            
            if ($size == 0) {
                $errores[] = "❌ El certificado existe pero está vacío";
            } elseif ($size < 1000) {
                $avisos[] = "⚠️ El certificado es muy pequeño ($size bytes), verifica que sea correcto";
            } else {
                error_log("✅ Certificado válido: $rutaCertificado");
                error_log("📊 Tamaño: $size bytes, Permisos: $permisos");
            }
            
            // Intentar validar el certificado
            $validacion = self::validarCertificado();
            if (!$validacion['valido']) {
                $errores[] = "❌ Certificado inválido: " . $validacion['error'];
            } else {
                error_log("✅ Certificado validado correctamente");
            }
        }
        
        // 4. Verificar extensiones PHP críticas
        $extensiones_requeridas = ['curl', 'openssl', 'zip', 'dom', 'simplexml'];
        foreach ($extensiones_requeridas as $ext) {
            if (!extension_loaded($ext)) {
                $errores[] = "❌ Extensión PHP '$ext' no disponible";
            } else {
                error_log("✅ Extensión PHP '$ext' disponible");
            }
        }
        
        // 5. Verificar OpenSSL específicamente
        if (extension_loaded('openssl')) {
            $version_openssl = OPENSSL_VERSION_TEXT;
            error_log("✅ OpenSSL: $version_openssl");
        }
        
        // 6. Verificar datos de empresa
        $campos_empresa = [
            'RAZON_SOCIAL' => self::RAZON_SOCIAL,
            'DIRECCION' => self::DIRECCION,
            'UBIGEO' => self::UBIGEO
        ];
        
        foreach ($campos_empresa as $campo => $valor) {
            if (empty($valor)) {
                $errores[] = "❌ Campo empresa '$campo' no configurado";
            }
        }
        
        // 7. Test de conectividad (opcional)
        $conectividad = self::testConectividad('beta');
        if (!$conectividad['conectado']) {
            $avisos[] = "⚠️ No se pudo conectar con SUNAT Beta: " . $conectividad['error'];
        } else {
            error_log("✅ Conectividad con SUNAT Beta: OK");
        }
        
        // 8. Verificar permisos de directorio
        $dirTemp = sys_get_temp_dir();
        if (!is_writable($dirTemp)) {
            $errores[] = "❌ Sin permisos de escritura en directorio temporal: $dirTemp";
        }
        
        // Resumen final
        if (empty($errores)) {
            error_log("🎉 CONFIGURACIÓN SUNAT: TODAS LAS VERIFICACIONES PASARON");
        } else {
            error_log("💥 CONFIGURACIÓN SUNAT: " . count($errores) . " errores encontrados");
        }
        
        return array_merge($errores, $avisos);
    }
    
    /**
     * VALIDACIÓN MEJORADA del certificado
     */
    public static function validarCertificado() {
        $ruta = self::obtenerRutaCertificado();
        if (!$ruta) {
            return ['valido' => false, 'error' => 'Certificado no encontrado'];
        }
        
        try {
            error_log("🔐 VALIDANDO CERTIFICADO: $ruta");
            
            $certificadoData = file_get_contents($ruta);
            if (empty($certificadoData)) {
                return ['valido' => false, 'error' => 'No se pudo leer el contenido del certificado'];
            }
            
            error_log("📄 Certificado leído: " . strlen($certificadoData) . " bytes");
            
            // Verificar si es un archivo PKCS#12 válido
            $certificados = [];
            $resultado = openssl_pkcs12_read($certificadoData, $certificados, self::CERTIFICADO_CLAVE);
            
            if ($resultado) {
                error_log("✅ Certificado PKCS#12 válido");
                
                // Información adicional del certificado
                if (isset($certificados['cert'])) {
                    $info = openssl_x509_parse($certificados['cert']);
                    $validFrom = date('Y-m-d H:i:s', $info['validFrom_time_t']);
                    $validTo = date('Y-m-d H:i:s', $info['validTo_time_t']);
                    
                    error_log("📋 Certificado válido desde: $validFrom hasta: $validTo");
                    
                    // Verificar si el certificado no ha expirado
                    if ($info['validTo_time_t'] < time()) {
                        return [
                            'valido' => false, 
                            'error' => 'El certificado ha expirado el ' . $validTo
                        ];
                    }
                }
                
                return [
                    'valido' => true, 
                    'mensaje' => 'Certificado válido y funcional',
                    'ruta' => $ruta,
                    'tamaño' => filesize($ruta)
                ];
            } else {
                $error_openssl = openssl_error_string();
                error_log("❌ Error OpenSSL: " . $error_openssl);
                
                return [
                    'valido' => false, 
                    'error' => 'No se pudo leer el certificado PKCS#12. Verifica la contraseña. Error: ' . $error_openssl
                ];
            }
            
        } catch (Exception $e) {
            error_log("💥 Excepción validando certificado: " . $e->getMessage());
            return ['valido' => false, 'error' => 'Error leyendo certificado: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obtener configuración para ambiente
     */
    public static function obtenerConfiguracionAmbiente($ambiente = 'produccion') {
        return [
            'ruc' => self::RUC,
            'usuario' => self::RUC . self::USUARIO_SOL,
            'clave' => self::CLAVE_SOL,
            'url' => ($ambiente == 'produccion') ? self::URL_PRODUCCION : self::URL_BETA,
            'certificado' => self::obtenerRutaCertificado(),
            'certificado_clave' => self::CERTIFICADO_CLAVE
        ];
    }
    
    /**
     * TEST de conectividad con SUNAT
     */
    public static function testConectividad($ambiente = 'produccion') {
        $url = ($ambiente == 'produccion') ? self::URL_PRODUCCION : self::URL_BETA;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; SUNAT-Test)');
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        return [
            'conectado' => ($httpCode > 0),
            'codigo_http' => $httpCode,
            'error' => $error,
            'url' => $url,
            'respuesta_longitud' => strlen($response)
        ];
    }
    
    /**
     * DIAGNÓSTICO COMPLETO del sistema
     */
    public static function diagnosticoCompleto() {
        echo "<div style='font-family: monospace; background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3 style='color: #2c3e50; margin-bottom: 20px;'>🔧 DIAGNÓSTICO COMPLETO SUNAT</h3>";
        
        // Información del sistema
        echo "<h4 style='color: #34495e;'>📊 Información del Sistema:</h4>";
        echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
        echo "<p><strong>Sistema Operativo:</strong> " . php_uname() . "</p>";
        echo "<p><strong>Directorio Actual:</strong> " . getcwd() . "</p>";
        echo "<p><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
        echo "<p><strong>Script Filename:</strong> " . $_SERVER['SCRIPT_FILENAME'] . "</p>";
        echo "<br>";
        
        // Verificar certificado con detalles
        echo "<h4 style='color: #34495e;'>🔐 Verificación del Certificado:</h4>";
        $validacion = self::validarCertificado();
        if ($validacion['valido']) {
            echo "<p style='color: green;'>✅ " . $validacion['mensaje'] . "</p>";
            echo "<p><strong>Ruta:</strong> " . $validacion['ruta'] . "</p>";
            echo "<p><strong>Tamaño:</strong> " . number_format($validacion['tamaño']) . " bytes</p>";
        } else {
            echo "<p style='color: red;'>❌ " . $validacion['error'] . "</p>";
        }
        echo "<br>";
        
        // Test de conectividad
        echo "<h4 style='color: #34495e;'>🌐 Test de Conectividad:</h4>";
        $conectividad = self::testConectividad('produccion');
        if ($conectividad['conectado']) {
            echo "<p style='color: green;'>✅ Conexión exitosa con SUNAT Beta</p>";
            echo "<p><strong>Código HTTP:</strong> " . $conectividad['codigo_http'] . "</p>";
        } else {
            echo "<p style='color: orange;'>⚠️ Problema de conectividad: " . $conectividad['error'] . "</p>";
        }
        echo "<br>";
        
        // Listar archivos en directorio
        echo "<h4 style='color: #34495e;'>📁 Archivos en Directorio Raíz:</h4>";
        $directorioRaiz = dirname(__FILE__); // includes/
        $directorioRaiz = dirname($directorioRaiz); // raíz
        
        if (is_dir($directorioRaiz)) {
            $archivos = scandir($directorioRaiz);
            echo "<ul>";
            foreach ($archivos as $archivo) {
                if ($archivo != '.' && $archivo != '..') {
                    $rutaCompleta = $directorioRaiz . '/' . $archivo;
                    $esArchivo = is_file($rutaCompleta);
                    $tamaño = $esArchivo ? filesize($rutaCompleta) : 0;
                    $tipo = $esArchivo ? '📄' : '📁';
                    
                    echo "<li>$tipo $archivo";
                    if ($esArchivo && $tamaño > 0) {
                        echo " (" . number_format($tamaño) . " bytes)";
                    }
                    if (strpos($archivo, 'certificado') !== false) {
                        echo " <strong style='color: blue;'>← CERTIFICADO ENCONTRADO</strong>";
                    }
                    echo "</li>";
                }
            }
            echo "</ul>";
        }
        
        echo "</div>";
    }
    
    /**
     * Obtener información del emisor
     */
    public static function obtenerDatosEmisor() {
        return [
            'ruc' => self::RUC,
            'razon_social' => self::RAZON_SOCIAL,
            'nombre_comercial' => self::NOMBRE_COMERCIAL,
            'direccion' => self::DIRECCION,
            'urbanizacion' => self::URBANIZACION,
            'provincia' => self::PROVINCIA,
            'departamento' => self::DEPARTAMENTO,
            'distrito' => self::DISTRITO,
            'ubigeo' => self::UBIGEO,
            'codigo_pais' => self::CODIGO_PAIS
        ];
    }
}

/**
 * GENERADOR XML UBL 2.1 MEJORADO
 */
class GeneradorXMLSunatCorregido {
    
    private $datosEmisor;
    
    public function __construct() {
        $this->datosEmisor = SunatConfig::obtenerDatosEmisor();
    }

    /**
     * MÉTODO PRINCIPAL CORREGIDO
     */
    public function generarXMLComprobante($datosComprobante) {
        try {
            error_log("🔨 GENERANDO XML UBL 2.1 CORREGIDO para: " . $datosComprobante['serie'] . '-' . $datosComprobante['numero']);
            
            $xml = new DOMDocument('1.0', 'UTF-8');
            $xml->formatOutput = false;
            $xml->preserveWhiteSpace = false;
            
            // Crear elemento raíz con namespaces EXACTOS de SUNAT
            $invoice = $xml->createElement('Invoice');
            $xml->appendChild($invoice);
            
            // NAMESPACES OBLIGATORIOS EN EL ORDEN CORRECTO
            $invoice->setAttribute('xmlns', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
            $invoice->setAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
            $invoice->setAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
            $invoice->setAttribute('xmlns:ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
            $invoice->setAttribute('xmlns:ds', 'http://www.w3.org/2000/09/xmldsig#');
            
            // UBLExtensions para firma (OBLIGATORIO)
            $this->crearEstructuraExtensiones($xml, $invoice);
            
            // ELEMENTOS BÁSICOS EN ORDEN ESPECÍFICO
            $invoice->appendChild($xml->createElement('cbc:UBLVersionID', '2.1'));
            $invoice->appendChild($xml->createElement('cbc:CustomizationID', '2.0'));
            
           // CORRECCIÓN - ProfileID con código correcto según tipo de documento
// CORRECCIÓN - ProfileExecutionID debe ser numérico, no URN
if ($datosComprobante['tipo_documento'] == '01') {
    // Factura
    $profileId = 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo51:01';
    $profileExecutionId = '1'; // Venta interna
} else {
    // Boleta  
    $profileId = 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo51:03';
    $profileExecutionId = '1'; // Venta interna
}
if (!isset($datosComprobante['tipo_operacion'])) {
    $datosComprobante['tipo_operacion'] = '1'; // Por defecto venta interna
}
$invoice->appendChild($xml->createElement('cbc:ProfileID', $profileId));
$invoice->appendChild($xml->createElement('cbc:ProfileExecutionID', $profileExecutionId));

            
            // ID del comprobante
            $invoice->appendChild($xml->createElement('cbc:ID', $datosComprobante['serie'] . '-' . $datosComprobante['numero']));
            
            // Fechas y horas
            $invoice->appendChild($xml->createElement('cbc:IssueDate', $datosComprobante['fecha']));
            $invoice->appendChild($xml->createElement('cbc:IssueTime', date('H:i:s')));
                    $invoiceTypeCode = $xml->createElement('cbc:InvoiceTypeCode', $datosComprobante['tipo_documento']);

            // Tipo de documento con atributos obligatorios
$invoiceTypeCode = $xml->createElement('cbc:InvoiceTypeCode', $datosComprobante['tipo_documento']);
$invoiceTypeCode->setAttribute('listID', $datosComprobante['tipo_operacion']); // ← LÍNEA CRÍTICA QUE FALTABA
$invoiceTypeCode->setAttribute('listAgencyName', 'PE:SUNAT');
$invoiceTypeCode->setAttribute('listName', 'Tipo de Documento');
$invoiceTypeCode->setAttribute('listURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo01');
$invoice->appendChild($invoiceTypeCode);
            
            // Moneda
        $documentCurrencyCode = $xml->createElement('cbc:DocumentCurrencyCode', SunatConfig::CODIGO_MONEDA);
        $documentCurrencyCode->setAttribute('listID', 'ISO 4217 Alpha');
        $documentCurrencyCode->setAttribute('listName', 'Currency');
        $documentCurrencyCode->setAttribute('listAgencyName', 'United Nations Economic Commission for Europe');
        $invoice->appendChild($documentCurrencyCode);
            
            // SIGNATURE (NUEVO - OBLIGATORIO)
            $this->agregarSignature($xml, $invoice);
            
            // Emisor (AccountingSupplierParty)
            $this->agregarEmisorCorregido($xml, $invoice);
            
            // Cliente (AccountingCustomerParty)
            $this->agregarClienteCorregido($xml, $invoice, $datosComprobante['cliente']);
            
            // IMPUESTOS TOTALES (antes de LegalMonetaryTotal)
            $this->agregarImpuestosTotalesCorregidos($xml, $invoice, $datosComprobante['impuestos']);
            
            // TOTALES MONETARIOS
            $this->agregarTotalesMonetarios($xml, $invoice, $datosComprobante['totales']);
            
            // LÍNEAS DE DETALLE
            $this->agregarLineasDetalleCorregidas($xml, $invoice, $datosComprobante['items'], $datosComprobante['impuestos']);
            
            $xmlString = $xml->saveXML();
             $this->validarXMLCompleto($xmlString);
        
        error_log("✅ XML UBL 2.1 CORREGIDO generado: " . strlen($xmlString) . " caracteres");
        return $xmlString;
            // Validación exhaustiva
            
            
        } catch (Exception $e) {
            error_log("❌ Error generando XML corregido: " . $e->getMessage());
            throw new Exception("Error generando XML: " . $e->getMessage());
        }
    }
    
    /**
     * CREAR ESTRUCTURA DE EXTENSIONES VACÍA (para firma posterior)
     */
    private function crearEstructuraExtensiones($xml, $invoice) {
        $extensions = $xml->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtensions');
        $invoice->appendChild($extensions);
        
        $extension = $xml->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:UBLExtension');
        $extensions->appendChild($extension);
        
        $extensionContent = $xml->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2', 'ext:ExtensionContent');
        $extension->appendChild($extensionContent);
        
        // Dejar vacío - la firma se agregará después
    }
    
    /**
     * AGREGAR SIGNATURE (NUEVO - REQUERIDO POR SUNAT)
     */
    private function agregarSignature($xml, $invoice) {
        $signature = $xml->createElement('cac:Signature');
        $invoice->appendChild($signature);
        
        $signature->appendChild($xml->createElement('cbc:ID', 'IDSignKG'));
        
        $signatoryParty = $xml->createElement('cac:SignatoryParty');
        $signature->appendChild($signatoryParty);
        
        $partyIdentification = $xml->createElement('cac:PartyIdentification');
        $signatoryParty->appendChild($partyIdentification);
        
        $id = $xml->createElement('cbc:ID', SunatConfig::RUC);
        $partyIdentification->appendChild($id);
        
        $partyName = $xml->createElement('cac:PartyName');
        $signatoryParty->appendChild($partyName);
        $partyName->appendChild($xml->createElement('cbc:Name', SunatConfig::RAZON_SOCIAL));
        
        // Digital Signature Attachment
        $digitalSignatureAttachment = $xml->createElement('cac:DigitalSignatureAttachment');
        $signature->appendChild($digitalSignatureAttachment);
        
        $externalReference = $xml->createElement('cac:ExternalReference');
        $digitalSignatureAttachment->appendChild($externalReference);
        
        $externalReference->appendChild($xml->createElement('cbc:URI', '#SignatureKG'));
    }
    
    /**
     * EMISOR CORREGIDO CON ESTRUCTURA EXACTA
     */
    private function agregarEmisorCorregido($xml, $invoice) {
        $supplier = $xml->createElement('cac:AccountingSupplierParty');
        $invoice->appendChild($supplier);
        
        $party = $xml->createElement('cac:Party');
        $supplier->appendChild($party);
        
        // PartyIdentification
        $partyIdentification = $xml->createElement('cac:PartyIdentification');
        $party->appendChild($partyIdentification);
        
        $id = $xml->createElement('cbc:ID', SunatConfig::RUC);
        $id->setAttribute('schemeID', '6');
        $id->setAttribute('schemeName', 'Documento de Identidad');
        $id->setAttribute('schemeAgencyName', 'PE:SUNAT');
        $id->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
        $partyIdentification->appendChild($id);
        
        // PartyName
        $partyName = $xml->createElement('cac:PartyName');
        $party->appendChild($partyName);
        $partyName->appendChild($xml->createElement('cbc:Name', SunatConfig::NOMBRE_COMERCIAL));
        
        // PartyTaxScheme (NUEVO - OBLIGATORIO)
        $partyTaxScheme = $xml->createElement('cac:PartyTaxScheme');
        $party->appendChild($partyTaxScheme);
        
        $registrationName = $xml->createElement('cbc:RegistrationName', SunatConfig::RAZON_SOCIAL);
        $partyTaxScheme->appendChild($registrationName);
        
        $companyId = $xml->createElement('cbc:CompanyID', SunatConfig::RUC);
        $companyId->setAttribute('schemeID', '6');
        $companyId->setAttribute('schemeName', 'SUNAT:Identificador de Documento de Identidad');
        $companyId->setAttribute('schemeAgencyName', 'PE:SUNAT');
        $companyId->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
        $partyTaxScheme->appendChild($companyId);
        
        $taxScheme = $xml->createElement('cac:TaxScheme');
        $partyTaxScheme->appendChild($taxScheme);
        $taxScheme->appendChild($xml->createElement('cbc:ID', 'VAT'));
        
        // PartyLegalEntity
        $partyLegalEntity = $xml->createElement('cac:PartyLegalEntity');
        $party->appendChild($partyLegalEntity);
        
        $partyLegalEntity->appendChild($xml->createElement('cbc:RegistrationName', SunatConfig::RAZON_SOCIAL));
        
        // RegistrationAddress
        $address = $xml->createElement('cac:RegistrationAddress');
        $partyLegalEntity->appendChild($address);
        
        $address->appendChild($xml->createElement('cbc:ID', SunatConfig::UBIGEO));
        $address->appendChild($xml->createElement('cbc:AddressTypeCode', '0000'));
        $address->appendChild($xml->createElement('cbc:CitySubdivisionName', SunatConfig::URBANIZACION ?: 'NONE'));
        $address->appendChild($xml->createElement('cbc:CityName', SunatConfig::PROVINCIA));
        $address->appendChild($xml->createElement('cbc:CountrySubentity', SunatConfig::DEPARTAMENTO));
        $address->appendChild($xml->createElement('cbc:District', SunatConfig::DISTRITO));
        
        $addressLine = $xml->createElement('cac:AddressLine');
        $address->appendChild($addressLine);
        $addressLine->appendChild($xml->createElement('cbc:Line', SunatConfig::DIRECCION));
        
        $country = $xml->createElement('cac:Country');
        $address->appendChild($country);
        $country->appendChild($xml->createElement('cbc:IdentificationCode', SunatConfig::CODIGO_PAIS));
    }
    
    /**
     * CLIENTE CORREGIDO
     */
    private function agregarClienteCorregido($xml, $invoice, $datosCliente) {
        $customer = $xml->createElement('cac:AccountingCustomerParty');
        $invoice->appendChild($customer);
        
        $party = $xml->createElement('cac:Party');
        $customer->appendChild($party);
        
        // PartyIdentification
        $partyIdentification = $xml->createElement('cac:PartyIdentification');
        $party->appendChild($partyIdentification);
        
        $tipoDoc = (strlen($datosCliente['documento']) == 11) ? '6' : '1';
        
        $id = $xml->createElement('cbc:ID', $datosCliente['documento']);
        $id->setAttribute('schemeID', $tipoDoc);
        $id->setAttribute('schemeName', 'Documento de Identidad');
        $id->setAttribute('schemeAgencyName', 'PE:SUNAT');
        $id->setAttribute('schemeURI', 'urn:pe:gob:sunat:cpe:see:gem:catalogos:catalogo06');
        $partyIdentification->appendChild($id);
        
        // PartyLegalEntity
        $partyLegalEntity = $xml->createElement('cac:PartyLegalEntity');
        $party->appendChild($partyLegalEntity);
        
        $partyLegalEntity->appendChild($xml->createElement('cbc:RegistrationName', $datosCliente['nombre']));
    }
    
    /**
     * IMPUESTOS TOTALES CORREGIDOS
     */
    private function agregarImpuestosTotalesCorregidos($xml, $invoice, $impuestos) {
        $taxTotal = $xml->createElement('cac:TaxTotal');
        $invoice->appendChild($taxTotal);
        
        // Monto total de impuestos
        $taxAmount = $xml->createElement('cbc:TaxAmount', number_format($impuestos['igv'], 2, '.', ''));
        $taxAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxTotal->appendChild($taxAmount);
        
        // TaxSubtotal
        $taxSubtotal = $xml->createElement('cac:TaxSubtotal');
        $taxTotal->appendChild($taxSubtotal);
        
        // Base imponible
        $taxableAmount = $xml->createElement('cbc:TaxableAmount', number_format($impuestos['base_imponible'], 2, '.', ''));
        $taxableAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxSubtotal->appendChild($taxableAmount);
        
        // Monto del impuesto
        $taxAmountSub = $xml->createElement('cbc:TaxAmount', number_format($impuestos['igv'], 2, '.', ''));
        $taxAmountSub->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxSubtotal->appendChild($taxAmountSub);
        
        // TaxCategory
        $taxCategory = $xml->createElement('cac:TaxCategory');
        $taxSubtotal->appendChild($taxCategory);
        
        $taxCategory->appendChild($xml->createElement('cbc:ID', 'S'));
        $taxCategory->appendChild($xml->createElement('cbc:Percent', '18.00'));
        $taxCategory->appendChild($xml->createElement('cbc:TaxExemptionReasonCode', '10'));
        
        // TaxScheme
        $taxScheme = $xml->createElement('cac:TaxScheme');
        $taxCategory->appendChild($taxScheme);
        
        $taxScheme->appendChild($xml->createElement('cbc:ID', SunatConfig::IGV_CODIGO));
        $taxScheme->appendChild($xml->createElement('cbc:Name', SunatConfig::IGV_NOMBRE));
        $taxScheme->appendChild($xml->createElement('cbc:TaxTypeCode', SunatConfig::IGV_CODIGO_INTERNACIONAL));
    }
    
    /**
     * TOTALES MONETARIOS
     */
    private function agregarTotalesMonetarios($xml, $invoice, $totales) {
        $legalMonetaryTotal = $xml->createElement('cac:LegalMonetaryTotal');
        $invoice->appendChild($legalMonetaryTotal);
        
        // LineExtensionAmount
        $lineExtensionAmount = $xml->createElement('cbc:LineExtensionAmount', number_format($totales['subtotal'], 2, '.', ''));
        $lineExtensionAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $legalMonetaryTotal->appendChild($lineExtensionAmount);
        
        // TaxExclusiveAmount
        $taxExclusiveAmount = $xml->createElement('cbc:TaxExclusiveAmount', number_format($totales['subtotal'], 2, '.', ''));
        $taxExclusiveAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $legalMonetaryTotal->appendChild($taxExclusiveAmount);
        
        // TaxInclusiveAmount
        $taxInclusiveAmount = $xml->createElement('cbc:TaxInclusiveAmount', number_format($totales['total'], 2, '.', ''));
        $taxInclusiveAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $legalMonetaryTotal->appendChild($taxInclusiveAmount);
        
        // PayableAmount
        $payableAmount = $xml->createElement('cbc:PayableAmount', number_format($totales['total'], 2, '.', ''));
        $payableAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $legalMonetaryTotal->appendChild($payableAmount);
    }
    
    /**
     * LÍNEAS DE DETALLE CORREGIDAS
     */
    private function agregarLineasDetalleCorregidas($xml, $invoice, $items, $impuestos) {
        foreach ($items as $index => $item) {
            $invoiceLine = $xml->createElement('cac:InvoiceLine');
            $invoice->appendChild($invoiceLine);
            
            // ID de línea
            $invoiceLine->appendChild($xml->createElement('cbc:ID', $index + 1));
            
            // Cantidad
            $invoicedQuantity = $xml->createElement('cbc:InvoicedQuantity', number_format($item['cantidad'], 2, '.', ''));
            $invoicedQuantity->setAttribute('unitCode', $item['unidad_medida']);
            $invoicedQuantity->setAttribute('unitCodeListID', 'UN/ECE rec 20');
            $invoicedQuantity->setAttribute('unitCodeListAgencyName', 'United Nations Economic Commission for Europe');
            $invoiceLine->appendChild($invoicedQuantity);
            
            // Extensión de línea
            $lineExtensionAmount = $xml->createElement('cbc:LineExtensionAmount', number_format($item['valor_total'], 2, '.', ''));
            $lineExtensionAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
            $invoiceLine->appendChild($lineExtensionAmount);
            
            // PricingReference
            $pricingReference = $xml->createElement('cac:PricingReference');
            $invoiceLine->appendChild($pricingReference);
            
            $alternativeConditionPrice = $xml->createElement('cac:AlternativeConditionPrice');
            $pricingReference->appendChild($alternativeConditionPrice);
            
            $priceAmount = $xml->createElement('cbc:PriceAmount', number_format($item['precio_unitario'], 2, '.', ''));
            $priceAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
            $alternativeConditionPrice->appendChild($priceAmount);
            
            $alternativeConditionPrice->appendChild($xml->createElement('cbc:PriceTypeCode', '01'));
            
            // Impuestos del item
            $this->agregarImpuestosItemCorregidos($xml, $invoiceLine, $item);
            
            // Item
            $this->agregarItemCorregido($xml, $invoiceLine, $item);
            
            // Price
            $price = $xml->createElement('cac:Price');
            $invoiceLine->appendChild($price);
            
            $priceAmountNet = $xml->createElement('cbc:PriceAmount', number_format($item['valor_unitario'], 2, '.', ''));
            $priceAmountNet->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
            $price->appendChild($priceAmountNet);
        }
    }
    
    /**
     * IMPUESTOS DEL ITEM CORREGIDOS
     */
    private function agregarImpuestosItemCorregidos($xml, $invoiceLine, $item) {
        $taxTotal = $xml->createElement('cac:TaxTotal');
        $invoiceLine->appendChild($taxTotal);
        
        $igvItem = round($item['valor_total'] * SunatConfig::IGV_RATE, 2);
        
        $taxAmount = $xml->createElement('cbc:TaxAmount', number_format($igvItem, 2, '.', ''));
        $taxAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxTotal->appendChild($taxAmount);
        
        $taxSubtotal = $xml->createElement('cac:TaxSubtotal');
        $taxTotal->appendChild($taxSubtotal);
        
        $taxableAmount = $xml->createElement('cbc:TaxableAmount', number_format($item['valor_total'], 2, '.', ''));
        $taxableAmount->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxSubtotal->appendChild($taxableAmount);
        
        $taxAmountSub = $xml->createElement('cbc:TaxAmount', number_format($igvItem, 2, '.', ''));
        $taxAmountSub->setAttribute('currencyID', SunatConfig::CODIGO_MONEDA);
        $taxSubtotal->appendChild($taxAmountSub);
        
        $taxCategory = $xml->createElement('cac:TaxCategory');
        $taxSubtotal->appendChild($taxCategory);
        
        $taxCategory->appendChild($xml->createElement('cbc:ID', 'S'));
        $taxCategory->appendChild($xml->createElement('cbc:Percent', '18.00'));
        $taxCategory->appendChild($xml->createElement('cbc:TaxExemptionReasonCode', '10'));
        
        $taxScheme = $xml->createElement('cac:TaxScheme');
        $taxCategory->appendChild($taxScheme);
        
        $taxScheme->appendChild($xml->createElement('cbc:ID', SunatConfig::IGV_CODIGO));
        $taxScheme->appendChild($xml->createElement('cbc:Name', SunatConfig::IGV_NOMBRE));
        $taxScheme->appendChild($xml->createElement('cbc:TaxTypeCode', SunatConfig::IGV_CODIGO_INTERNACIONAL));
    }
    
    /**
     * ITEM CORREGIDO
     */
    private function agregarItemCorregido($xml, $invoiceLine, $item) {
        $invoiceItem = $xml->createElement('cac:Item');
        $invoiceLine->appendChild($invoiceItem);
        
        // Descripción
        $invoiceItem->appendChild($xml->createElement('cbc:Description', htmlspecialchars($item['descripcion'])));
        
        // SellersItemIdentification
        $sellersItemIdentification = $xml->createElement('cac:SellersItemIdentification');
        $invoiceItem->appendChild($sellersItemIdentification);
        $sellersItemIdentification->appendChild($xml->createElement('cbc:ID', '001'));
        
        // CommodityClassification (NUEVO)
        $commodityClassification = $xml->createElement('cac:CommodityClassification');
        $invoiceItem->appendChild($commodityClassification);
        
        $itemClassificationCode = $xml->createElement('cbc:ItemClassificationCode', '10000000');
        $itemClassificationCode->setAttribute('listID', 'UNSPSC');
        $itemClassificationCode->setAttribute('listAgencyName', 'GS1 US');
        $itemClassificationCode->setAttribute('listName', 'Item Classification');
        $commodityClassification->appendChild($itemClassificationCode);
    }
    
    /**
     * VALIDACIÓN COMPLETA DEL XML
     */
    private function validarXMLCompleto($xmlString) {
        try {
            $dom = new DOMDocument();
            if (!$dom->loadXML($xmlString)) {
                throw new Exception("XML malformado");
            }
            
            // Elementos obligatorios
            $elementosRequeridos = [
                'UBLVersionID', 'CustomizationID', 'ID', 'IssueDate', 'InvoiceTypeCode',
                'DocumentCurrencyCode', 'AccountingSupplierParty', 'AccountingCustomerParty',
                'TaxTotal', 'LegalMonetaryTotal', 'InvoiceLine'
            ];
            
            foreach ($elementosRequeridos as $elemento) {
                if ($dom->getElementsByTagName($elemento)->length == 0) {
                    throw new Exception("Elemento obligatorio '$elemento' faltante");
                }
            }
            
            // Validar estructura de firma
            $extensions = $dom->getElementsByTagName('UBLExtensions');
            if ($extensions->length == 0) {
                throw new Exception("UBLExtensions para firma faltante");
            }
            
            error_log("✅ XML validado completamente");
            return true;
            
        } catch (Exception $e) {
            error_log("❌ Error validando XML: " . $e->getMessage());
            throw $e;
        }
    }
}
?>