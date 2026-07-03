<?php
// Inject fmtMiles / parseMiles / initFmtInput into each cobranza file
// after the <script> tag that contains DOMContentLoaded

$files = [
    'ameliacobranza.php','auroracobranza.php','bosquecobranza.php',
    'cobranza.php','colinacobranza.php','hogarcobranza.php',
    'ignaciocobranza.php','piantocobranza.php','selvacobranza.php',
    'suiza2cobranza.php','trujillocobranza.php','velizcobranza.php','victorcobranza.php',
];

$helpers = <<<'JS'

    // ── Formateo de miles ──────────────────────────────────────────
    function fmtMiles(n, dec) {
        dec = (dec === undefined) ? 2 : dec;
        if (n === null || n === undefined || isNaN(parseFloat(n))) n = 0;
        return parseFloat(n).toLocaleString('en-US', {minimumFractionDigits: dec, maximumFractionDigits: dec});
    }
    function parseMiles(s) {
        if (typeof s === 'number') return s;
        return parseFloat(String(s).replace(/,/g, '')) || 0;
    }
    function initFmtInput(el) {
        if (!el || el.dataset.fmtInit) return;
        el.dataset.fmtInit = '1';
        el.addEventListener('blur', function() {
            var v = parseMiles(this.value);
            if (v > 0) this.value = fmtMiles(v);
        });
        el.addEventListener('focus', function() {
            this.value = this.value.replace(/,/g, '');
        });
    }
    // ─────────────────────────────────────────────────────────────

JS;

$dir = __DIR__ . '/';

foreach ($files as $f) {
    $path = $dir . $f;
    $c = file_get_contents($path);

    if (strpos($c, 'function fmtMiles') !== false) {
        echo "YA TIENE: $f\n";
        continue;
    }

    // Find the DOMContentLoaded script block
    // The script tag looks like "    <script>\n    document.addEventListener('DOMContentLoaded'"
    // We insert helpers BEFORE the DOMContentLoaded call
    $marker = "document.addEventListener('DOMContentLoaded', function() {";
    $pos = strpos($c, $marker);
    if ($pos === false) {
        echo "NO ENCONTRADO marker en $f\n";
        continue;
    }

    // Insert helpers before that line
    $c = substr($c, 0, $pos) . $helpers . "\n    " . substr($c, $pos);

    // Syntax check
    $tmp = tempnam(sys_get_temp_dir(), 'inj_');
    file_put_contents($tmp, $c);
    $chk = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
    unlink($tmp);

    if (strpos($chk, 'No syntax errors') === false) {
        echo "ERROR SINTAXIS $f: $chk\n";
        continue;
    }

    file_put_contents($path, $c);
    echo "OK: $f\n";
}
echo "Done.\n";
