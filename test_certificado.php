<?php
// Probar conectividad con SUNAT Producción
$url_produccion = 'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService?wsdl';
$url_beta = 'https://e-beta.sunat.gob.pe:443/ol-ti-itcpfegem-beta/billService?wsdl';

echo "Probando PRODUCCIÓN:\n";
$ch = curl_init($url_produccion);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200) {
    echo "✓ Producción ACCESIBLE (código $http_code)\n";
} else {
    echo "✗ Producción NO accesible (código $http_code)\n";
}

echo "\nProbando BETA:\n";
$ch = curl_init($url_beta);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200) {
    echo "✓ Beta ACCESIBLE (código $http_code)\n";
} else {
    echo "✗ Beta NO accesible (código $http_code)\n";
}
?>