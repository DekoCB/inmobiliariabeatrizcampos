<?php
/**
 * Script para convertir cliente_dni a cliente_lote_id
 * Ejecutar desde línea de comandos: php conversion_script.php
 */

// Configuración
$archivo_entrada = 'Asistemaclientes.php'; // Cambiar por tu archivo
$archivo_salida = 'paste_converted.txt';

// Leer archivo
if (!file_exists($archivo_entrada)) {
    die("Error: El archivo '$archivo_entrada' no existe.\n");
}

$content = file_get_contents($archivo_entrada);
if ($content === false) {
    die("Error: No se pudo leer el archivo '$archivo_entrada'.\n");
}

echo "Iniciando conversión...\n";
echo "Archivo original: $archivo_entrada\n";
echo "Archivo convertido: $archivo_salida\n\n";

// ============= REEMPLAZOS PRINCIPALES =============

// 1. Cambiar parámetros de funciones
$content = preg_replace('/function\s+(\w+)\s*\(\s*\$cliente_dni\s*,/', 'function $1($cliente_lote_id,', $content);

// 2. Cambiar variables dentro de funciones
$content = str_replace('$cliente_dni', '$cliente_lote_id', $content);

// 3. Cambiar consultas SQL - WHERE clauses
$content = str_replace('WHERE cliente_dni = ?', 'WHERE cliente_lote_id = ?', $content);
$content = str_replace('cliente_dni = ?', 'cliente_lote_id = ?', $content);

// 4. Cambiar bind_param de string a integer para IDs
$content = preg_replace('/bind_param\("s",\s*\$cliente_lote_id\)/', 'bind_param("i", $cliente_lote_id)', $content);
$content = preg_replace('/bind_param\("ss",\s*\$cliente_lote_id,/', 'bind_param("is", $cliente_lote_id,', $content);

// 5. Cambiar nombres de columnas en SELECT
$content = str_replace('SELECT cliente_dni', 'SELECT cliente_lote_id', $content);

// 6. Cambiar INSERT INTO
$content = str_replace('(cliente_dni,', '(cliente_lote_id,', $content);

// 7. Cambiar comentarios
$content = str_replace('cliente_dni', 'cliente_lote_id', $content);

// ============= CASOS ESPECIALES =============

// Restaurar funciones que deben mantener DNI
$exceptions = [
    'buscarClientePorDNI',
    'obtenerHistorialPagos' // Esta ya usa cliente_lote_id correctamente
];

foreach ($exceptions as $func) {
    // Restaurar función buscarClientePorDNI
    if ($func === 'buscarClientePorDNI') {
        $pattern = '/function\s+' . $func . '\s*\(\s*\$cliente_lote_id\s*,/';
        $replacement = 'function ' . $func . '($dni,';
        $content = preg_replace($pattern, $replacement, $content);
    }
}

// Restaurar búsquedas por DNI en WHERE clauses específicas
$content = str_replace('WHERE dni = ?', 'WHERE dni = ?', $content); // Ya está correcto
$content = str_replace('SELECT * FROM clientes WHERE cliente_lote_id = ?', 'SELECT * FROM clientes WHERE dni = ?', $content);

// ============= AJUSTES DE SESIÓN =============

// Cambiar obtención de cliente_lote_id desde sesión
$session_pattern = '/\$cliente_lote_id\s*=\s*\$_SESSION\[\'cliente_logueado\'\]\[\'dni\'\];/';
$session_replacement = '$cliente_lote_id = $_SESSION[\'cliente_lote_id\'];';
$content = preg_replace($session_pattern, $session_replacement, $content);

// Agregar línea para establecer cliente_lote_id en sesión
$login_pattern = '/(\$_SESSION\[\'cliente_logueado\'\]\s*=\s*\$clientes\[0\];\s*\$_SESSION\[\'proyecto_actual\'\]\s*=\s*\$clientes\[0\]\[\'proyecto_key\'\];)/';
$login_replacement = '$1' . "\n                \$_SESSION['cliente_lote_id'] = \$clientes[0]['id'];";
$content = preg_replace($login_pattern, $login_replacement, $content);

// Lo mismo para selección múltiple
$select_pattern = '/(\$_SESSION\[\'cliente_logueado\'\]\s*=\s*\$_SESSION\[\'clientes_multiples\'\]\[\$cliente_seleccionado\];\s*\$_SESSION\[\'proyecto_actual\'\]\s*=\s*\$_SESSION\[\'clientes_multiples\'\]\[\$cliente_seleccionado\]\[\'proyecto_key\'\];)/';
$select_replacement = '$1' . "\n        \$_SESSION['cliente_lote_id'] = \$_SESSION['clientes_multiples'][\$cliente_seleccionado]['id'];";
$content = preg_replace($select_pattern, $select_replacement, $content);

// ============= AJUSTES ESPECÍFICOS PARA COMPROBANTES =============

// Cambiar tabla de comprobantes para usar cliente_lote_id
$content = str_replace('cliente_dni VARCHAR(20)', 'cliente_lote_id INT', $content);

// Ajustar función subirComprobante
$content = str_replace('function subirComprobante($proyectos, $cliente_lote_id)', 'function subirComprobante($proyectos, $cliente_lote_id)', $content);

// Ajustar función obtenerHistorialComprobantes
$content = str_replace('function obtenerHistorialComprobantes($proyectos, $cliente_lote_id)', 'function obtenerHistorialComprobantes($proyectos, $cliente_lote_id)', $content);

// ============= AJUSTES FINALES =============

// Cambiar bind_param para comprobantes (algunos siguen siendo string)
$content = preg_replace('/bind_param\("si",\s*\$cliente_lote_id,/', 'bind_param("ii", $cliente_lote_id,', $content);

// Restaurar casos donde DNI debe mantenerse
$content = str_replace('$dni_busqueda', '$dni_busqueda', $content); // Ya está correcto
$content = str_replace('buscarClientePorDNI($dni_busqueda', 'buscarClientePorDNI($dni_busqueda', $content);

// ============= GENERAR REPORTE =============

$cambios_realizados = [
    'Parámetros de funciones: cliente_dni → cliente_lote_id',
    'Variables: $cliente_dni → $cliente_lote_id',
    'Consultas SQL: WHERE cliente_dni = ? → WHERE cliente_lote_id = ?',
    'Bind params: "s" → "i" para IDs',
    'Sesión: Agregado cliente_lote_id',
    'Tablas: cliente_dni VARCHAR(20) → cliente_lote_id INT'
];

// Guardar archivo convertido
if (file_put_contents($archivo_salida, $content) === false) {
    die("Error: No se pudo escribir el archivo '$archivo_salida'.\n");
}

echo "✅ Conversión completada exitosamente!\n\n";
echo "Cambios realizados:\n";
foreach ($cambios_realizados as $i => $cambio) {
    echo ($i + 1) . ". $cambio\n";
}

echo "\n📋 PASOS ADICIONALES MANUALES:\n";
echo "1. Verificar que la tabla 'cronograma_pagos' tenga columna 'cliente_lote_id'\n";
echo "2. Verificar que la tabla 'pagos' tenga columna 'cliente_lote_id'\n";
echo "3. Revisar función 'buscarClientePorDNI' - debe seguir usando DNI\n";
echo "4. Probar el login para verificar que se establezca \$_SESSION['cliente_lote_id']\n";
echo "5. Verificar que los comprobantes funcionen correctamente\n";

echo "\n🔍 VERIFICACIONES RECOMENDADAS:\n";
echo "- Buscar 'cliente_dni' en el archivo convertido (no debería haber ninguno)\n";
echo "- Verificar que todas las consultas SQL usen 'cliente_lote_id'\n";
echo "- Comprobar que bind_param use 'i' para IDs enteros\n";

echo "\n📁 Archivos:\n";
echo "- Original: $archivo_entrada\n";
echo "- Convertido: $archivo_salida\n";
echo "\n¡Listo para usar! 🚀\n";
?>