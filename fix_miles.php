<?php
// Apply thousands separator to all 2-argument number_format() calls
// number_format($expr, N)  →  number_format($expr, N, '.', ',')
// 4-argument calls (SUNAT API) are untouched because they won't match the pattern.

$archivos = [
    'ameliacobranza.php',
    'auroracobranza.php',
    'bosquecobranza.php',
    'cobranza.php',
    'colinacobranza.php',
    'hogarcobranza.php',
    'ignaciocobranza.php',
    'piantocobranza.php',
    'selvacobranza.php',
    'suiza2cobranza.php',
    'trujillocobranza.php',
    'velizcobranza.php',
    'victorcobranza.php',
];

$dir = __DIR__ . '/';

foreach ($archivos as $archivo) {
    $path = $dir . $archivo;
    if (!file_exists($path)) {
        echo "NO EXISTE: $archivo\n";
        continue;
    }

    $original = file_get_contents($path);
    $resultado = aplicarMiles($original);

    if ($resultado === $original) {
        echo "SIN CAMBIOS: $archivo\n";
        continue;
    }

    // Syntax check before writing
    $tmp = tempnam(sys_get_temp_dir(), 'fix_');
    file_put_contents($tmp, $resultado);
    $check = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
    unlink($tmp);

    if (strpos($check, 'No syntax errors') === false) {
        echo "ERROR SINTAXIS en $archivo: $check\n";
        continue;
    }

    file_put_contents($path, $resultado);
    echo "OK: $archivo\n";
}

function aplicarMiles($content) {
    // Match number_format( ... , N ) where the call has exactly 2 arguments.
    // We handle one level of nested parentheses inside the first argument.
    // The negative lookahead (?!\s*,) ensures we only touch 2-arg calls.
    $pattern = '/number_format\s*\(\s*((?:[^(),\'"]|\'[^\']*\'|"[^"]*"|\((?:[^()\'"]|\'[^\']*\'|"[^"]*")*\))*)\s*,\s*(\d+)\s*\)(?!\s*,)/';

    $new = preg_replace_callback($pattern, function($m) {
        $expr    = $m[1];
        $decimals = $m[2];
        return "number_format($expr, $decimals, '.', ',')";
    }, $content);

    return $new !== null ? $new : $content;
}
