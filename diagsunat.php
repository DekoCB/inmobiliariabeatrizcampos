<?php
/**
 * DEBUG SIMPLE PARA ERROR SUNAT 0111
 * Ejecutar: php debug_sunat.php
 */

require_once 'includes/sunat_config.php';

class DebugSunat {
    
    public function verificarProblema() {
        echo "=== DEBUG SUNAT ERROR 0111 ===\n\n";
        
        // 1. Verificar configuración básica
        $this->verificarConfig();
        
        // 2. Verificar certificado
        $this->verificarCertificado();
        
        // 3. Test de credenciales
        $this->testCredenciales();
        
        // 4. Test de conectividad
        $this->testConectividad();
    }
    
    private function verificarConfig() {
        echo "1. CONFIGURACIÓN:\n";
        echo "   RUC: " . (SunatConfig::RUC ?: 'NO DEFINIDO') . "\n";
        echo "   Usuario SOL: " . (SunatConfig::USUARIO_SOL ?: 'NO DEFINIDO') . "\n";
        echo "   Certificado: " . (SunatConfig::CERTIFICADO_PATH ?: 'NO DEFINIDO') . "\n";
        echo "   URL: " . (SunatConfig::URL_SUNAT_PRODUCCION ?: 'NO DEFINIDO') . "\n";
        
        // Validar RUC
        $ruc = SunatConfig::RUC;
        if ($ruc) {
            $valido = ctype_digit($ruc) && strlen($ruc) == 11;
            echo "   RUC válido: " . ($valido ? 'SI' : 'NO') . "\n";
        }
        
        echo "\n";
    }
    
    private function verificarCertificado() {
        echo "2. CERTIFICADO:\n";
        
        $cert = SunatConfig::CERTIFICADO_PATH;
        if (!$cert || !file_exists($cert)) {
            echo "   ERROR: Archivo de certificado no existe\n\n";
            return;
        }
        
        echo "   Archivo existe: SI\n";
        echo "   Tamaño: " . filesize($cert) . " bytes\n";
        
        try {
            $data = file_get_contents($cert);
            $certs = [];
            
            if (openssl_pkcs12_read($data, $certs, SunatConfig::CERTIFICADO_CLAVE)) {
                echo "   Certificado válido: SI\n";
                
                if (isset($certs['cert'])) {
                    $info = openssl_x509_parse($certs['cert']);
                    $subject = $info['subject']['CN'] ?? 'No disponible';
                    echo "   Subject: $subject\n";
                    
                    $expira = date('Y-m-d', $info['validTo_time_t']);
                    echo "   Expira: $expira\n";
                    
                    $ruc = SunatConfig::RUC;
                    $rucEnCert = strpos($subject, $ruc) !== false;
                    echo "   RUC en certificado: " . ($rucEnCert ? 'SI' : 'NO') . "\n";
                }
            } else {
                echo "   ERROR: No se puede leer certificado (clave incorrecta?)\n";
            }
        } catch (Exception $e) {
            echo "   ERROR: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
    }
    
    private function testCredenciales() {
        echo "3. TEST CREDENCIALES SOL:\n";
        
        $config = SunatConfig::obtenerConfiguracionAmbiente('produccion');
        
        if (empty($config['usuario']) || empty($config['clave'])) {
            echo "   ERROR: Credenciales no configuradas\n\n";
            return;
        }
        
        $soap = '<?xml version="1.0" encoding="UTF-8"?>
        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/">
            <soapenv:Header />
            <soapenv:Body>
                <getStatus xmlns="http://service.sunat.gob.pe">
                    <ticket>TEST123</ticket>
                </getStatus>
            </soapenv:Body>
        </soapenv:Envelope>';
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $config['url'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $soap,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Content-Type: text/xml; charset=utf-8',
                'SOAPAction: "getStatus"'
            ],
            CURLOPT_USERPWD => $config['usuario'] . ':' . $config['clave'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC
        ]);
        
        $respuesta = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "   HTTP Code: $httpCode\n";
        echo "   cURL Error: " . ($error ?: 'Ninguno') . "\n";
        
        if ($httpCode == 401 || $httpCode == 403) {
            echo "   RESULTADO: Credenciales INVÁLIDAS\n";
        } elseif ($httpCode == 200) {
            echo "   RESULTADO: Credenciales VÁLIDAS\n";
            
            // Verificar si hay error 0111
            if (strpos($respuesta, '0111') !== false) {
                echo "   PROBLEMA: Error 0111 confirmado - Sin perfil de facturación\n";
                echo "   ACCIÓN: Contactar a SUNAT para habilitar facturación electrónica\n";
            }
        } else {
            echo "   RESULTADO: Estado desconocido\n";
        }
        
        echo "\n";
    }
    
    private function testConectividad() {
        echo "4. TEST CONECTIVIDAD:\n";
        
        $url = SunatConfig::URL_SUNAT_PRODUCCION;
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "   Servidor SUNAT: " . ($error ? 'NO ACCESIBLE' : 'ACCESIBLE') . "\n";
        echo "   HTTP Code: $httpCode\n";
        echo "   Error: " . ($error ?: 'Ninguno') . "\n\n";
    }
}

// Ejecutar debug
$debug = new DebugSunat();
$debug->verificarProblema();

echo "=== ACCIONES RECOMENDADAS ===\n";
echo "Si todas las verificaciones están OK pero tienes error 0111:\n";
echo "1. Ir a SUNAT Virtual (sunat.gob.pe)\n";
echo "2. Sistema de Emisión Electrónica > Padrones > Padrones de Facturación Electrónica\n";
echo "3. Verificar que el RUC esté en el padrón\n";
echo "4. Si no está, solicitar inscripción en Mesa de Partes Virtual\n";
echo "5. Verificar que el certificado esté asociado al RUC\n";
?>