<?php
$archivos = [
    'ameliacobranza.php','auroracobranza.php','bosquecobranza.php',
    'cobranza.php','colinacobranza.php','hogarcobranza.php',
    'ignaciocobranza.php','piantocobranza.php','selvacobranza.php',
    'suiza2cobranza.php','trujillocobranza.php','velizcobranza.php','victorcobranza.php',
];
foreach ($archivos as $f) {
    $c = file_get_contents(__DIR__.'/'.$f);
    // Find number_format calls that have exactly 2 args (no 3rd comma after the 2nd arg)
    preg_match_all('/number_format\s*\(([^()]*|\([^()]*\))*\)/', $c, $m);
    $dos = array_filter($m[0], function($x) {
        // Count commas at top level
        $depth = 0; $commas = 0;
        for ($i = strpos($x,'(')+1; $i < strlen($x)-1; $i++) {
            $ch = $x[$i];
            if ($ch === '(') $depth++;
            elseif ($ch === ')') $depth--;
            elseif ($ch === ',' && $depth === 0) $commas++;
        }
        return $commas === 1; // exactly 2 args
    });
    if ($dos) {
        echo "$f: " . count($dos) . " 2-arg calls remaining\n";
        foreach (array_slice($dos, 0, 5) as $ex) echo "  $ex\n";
    } else {
        echo "$f: OK\n";
    }
}
