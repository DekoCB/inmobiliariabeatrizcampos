<?php
// ============================================================
// fix_format_inputs.php
// Adds thousands-separator formatting to amount input fields
// in all cobranza files, requerimientos.php, marketingpedregal.php
// ============================================================

// JS helpers to inject right after the opening <script> tag
$jsHelpers = <<<'JSHELPERS'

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
    // Auto-format: blur → format, focus → strip commas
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

JSHELPERS;

// ============================================================
// COBRANZA FILES
// ============================================================
$cobranzaFiles = [
    'ameliacobranza.php','auroracobranza.php','bosquecobranza.php',
    'cobranza.php','colinacobranza.php','hogarcobranza.php',
    'ignaciocobranza.php','piantocobranza.php','selvacobranza.php',
    'suiza2cobranza.php','trujillocobranza.php','velizcobranza.php','victorcobranza.php',
];

// Exact string replacements for cobranza (JS display and input value)
$cobranzaReplacements = [
    // Input types: monto, pago_inicial, monto_reserva
    'type="number" step="0.01" class="form-control" id="monto" name="monto"'
        => 'type="text" inputmode="decimal" class="form-control" id="monto" name="monto"',
    'type="number" step="0.01" class="form-control" id="pago_inicial" name="pago_inicial"'
        => 'type="text" inputmode="decimal" class="form-control" id="pago_inicial" name="pago_inicial"',
    'type="number" step="0.01" class="form-control" id="monto_reserva" name="monto_reserva"'
        => 'type="text" inputmode="decimal" class="form-control" id="monto_reserva" name="monto_reserva"',
    'type="number" step="0.01" class="form-control" id="edit_monto_pago" name="edit_monto_pago"'
        => 'type="text" inputmode="decimal" class="form-control" id="edit_monto_pago" name="edit_monto_pago"',

    // montoInput.value assignments
    'montoInput.value = cuotaActual.toFixed(2)'
        => 'montoInput.value = fmtMiles(cuotaActual)',
    'montoInput.value = cuota.toFixed(2)'
        => 'montoInput.value = fmtMiles(cuota)',

    // placeholder strings
    '`Cuota habitual: S/. ${cuotaMensual.toFixed(2)}`'
        => '`Cuota habitual: S/. ${fmtMiles(cuotaMensual)}`',
    '`Cuota actual: S/. ${cuotaActual.toFixed(2)}`'
        => '`Cuota actual: S/. ${fmtMiles(cuotaActual)}`',
    '`Sugerida: S/. ${cuotaCalculada.toFixed(2)}`'
        => '`Sugerida: S/. ${fmtMiles(cuotaCalculada)}`',
    '`Falta por pagar: S/. ${montoRestanteContado.toFixed(2)}`'
        => '`Falta por pagar: S/. ${fmtMiles(montoRestanteContado)}`',

    // helper text strings
    '`Cuota mensual establecida: S/. ${cuotaActual.toFixed(2)}`'
        => '`Cuota mensual establecida: S/. ${fmtMiles(cuotaActual)}`',
    '`Ingrese la nueva cuota mensual (actual: S/. ${cuotaActual.toFixed(2)})`'
        => '`Ingrese la nueva cuota mensual (actual: S/. ${fmtMiles(cuotaActual)})`',
    '`Cuota calculada: S/. ${cuotaCalculada.toFixed(2)} (${numeroCuotas} cuotas). Ingrese la cuota que desea establecer.`'
        => '`Cuota calculada: S/. ${fmtMiles(cuotaCalculada)} (${numeroCuotas} cuotas). Ingrese la cuota que desea establecer.`',
    '`💡 <strong>Pagos previos (reserva): S/. ${totalPagadoActual.toFixed(2)}</strong><br>Se considerarán automáticamente en el cálculo de cuotas`'
        => '`💡 <strong>Pagos previos (reserva): S/. ${fmtMiles(totalPagadoActual)}</strong><br>Se considerarán automáticamente en el cálculo de cuotas`',
    '`💰 Cuota establecida: S/. ${this.value}`'
        => '`💰 Cuota establecida: S/. ${fmtMiles(parseMiles(this.value))}`',

    // this.value assignments (when clicking fill buttons)
    'this.value = cuotaCalculada.toFixed(2)'
        => 'this.value = fmtMiles(cuotaCalculada)',
    'this.value = cuotaMensual.toFixed(2)'
        => 'this.value = fmtMiles(cuotaMensual)',
    'this.value = montoRestanteContado.toFixed(2)'
        => 'this.value = fmtMiles(montoRestanteContado)',

    // parseFloat reads from formatted inputs
    'parseFloat(montoInput.value) <= 0'
        => 'parseMiles(montoInput.value) <= 0',
    'const montoIngresado = parseFloat(montoInput.value)'
        => 'const montoIngresado = parseMiles(montoInput.value)',
    'const monto = parseFloat(montoInput.value) || 0'
        => 'const monto = parseMiles(montoInput.value)',
    'parseFloat(pagoInicialInput?.value) || 0'
        => 'parseMiles(pagoInicialInput?.value)',
    'parseFloat(pagoInicialInput.value) || 0'
        => 'parseMiles(pagoInicialInput.value)',
    'parseFloat(pagoInicialInput.value)'
        => 'parseMiles(pagoInicialInput.value)',

    // confirm/alert dialog strings
    '`⚠️ Las ${numeroCuotas} cuotas de S/. ${montoPorCuota.toFixed(2)} suman S/. ${totalCuotas.toFixed(2)}, pero solo faltan S/. ${montoRestante.toFixed(2)} por pagar.\n\n¿Deseas usar la cuota sugerida de S/. ${cuotaSugerida.toFixed(2)}?`'
        => '`⚠️ Las ${numeroCuotas} cuotas de S/. ${fmtMiles(montoPorCuota)} suman S/. ${fmtMiles(totalCuotas)}, pero solo faltan S/. ${fmtMiles(montoRestante)} por pagar.\n\n¿Deseas usar la cuota sugerida de S/. ${fmtMiles(cuotaSugerida)}?`',
    '"<p><strong>Cuota mensual:</strong> S/. " + montoPorCuota.toFixed(2) + "</p>"'
        => '"<p><strong>Cuota mensual:</strong> S/. " + fmtMiles(montoPorCuota) + "</p>"',
    '`<p><strong>Cuota mensual:</strong> S/. ${montoPorCuota.toFixed(2)}</p>`'
        => '`<p><strong>Cuota mensual:</strong> S/. ${fmtMiles(montoPorCuota)}</p>`',
    'tituloInfo += `<p><strong>Pago inicial:</strong> S/. ${pagoInicial.toFixed(2)}</p>`'
        => 'tituloInfo += `<p><strong>Pago inicial:</strong> S/. ${fmtMiles(pagoInicial)}</p>`',
    'tituloInfo += `<p><strong>Monto financiado:</strong> S/. ${(precioLoteOriginal - pagoInicial).toFixed(2)}</p>`'
        => 'tituloInfo += `<p><strong>Monto financiado:</strong> S/. ${fmtMiles(precioLoteOriginal - pagoInicial)}</p>`',

    // Amortización display
    '`S/ ${deudaRestante.toFixed(2)}`'
        => '`S/ ${fmtMiles(deudaRestante)}`',
    "'S/ ' + deudaRestante.toFixed(2)"
        => "'S/ ' + fmtMiles(deudaRestante)",
    // cobranza table cell
    '`S/. ${parseFloat(cobranza.monto).toFixed(2)}`'
        => '`S/. ${fmtMiles(parseFloat(cobranza.monto))}`',

    // monto_nc edit modal
    'document.getElementById(\'monto_nc\').value = parseFloat(montoOriginal).toFixed(2)'
        => 'document.getElementById(\'monto_nc\').value = fmtMiles(parseFloat(montoOriginal))',
    'const monto = parseFloat(document.getElementById(\'monto_nc\').value)'
        => 'const monto = parseMiles(document.getElementById(\'monto_nc\').value)',
    'const monto = parseFloat(document.getElementById(\'monto_nd\').value)'
        => 'const monto = parseMiles(document.getElementById(\'monto_nd\').value)',

    // Init auto-format for key inputs after DOMContentLoaded
    // We add this by appending after montoInput init block
];

// Additional: init auto-format block to inject after montoInput focus/blur setup
$initFmtBlock = "\n        // Auto-format amount inputs\n        ['monto','pago_inicial','monto_reserva','edit_monto_pago','monto_nc','monto_nd'].forEach(function(id){\n            initFmtInput(document.getElementById(id));\n        });\n";

$cobranzaFormInit = "estadoSelect.removeEventListener('change', mostrarCamposAdicionales);";

// Form submit: strip commas before PHP receives them
// We inject a listener on the pago form
$formSubmitStrip = <<<'SUBMITJS'

        // Strip thousand-separators from formatted inputs before form submit
        document.querySelectorAll('form').forEach(function(form){
            form.addEventListener('submit', function(){
                form.querySelectorAll('input[inputmode="decimal"]').forEach(function(inp){
                    inp.value = inp.value.replace(/,/g, '');
                });
            }, {capture: true});
        });
SUBMITJS;

// ── Apply to cobranza files ───────────────────────────────────
$dir = __DIR__ . '/';

foreach ($cobranzaFiles as $file) {
    $path = $dir . $file;
    if (!file_exists($path)) { echo "NO EXISTE: $file\n"; continue; }

    $content = file_get_contents($path);
    $orig = $content;

    // 1. Inject JS helpers right after opening <script> on line ~5740
    $content = str_replace(
        "<script>\n    document.addEventListener('DOMContentLoaded', function() {",
        "<script>\n" . $jsHelpers . "\n    document.addEventListener('DOMContentLoaded', function() {",
        $content
    );

    // 2. Apply all string replacements
    foreach ($cobranzaReplacements as $old => $new) {
        $content = str_replace($old, $new, $content);
    }

    // 3. Inject initFmtInput calls after the removeEventListener line
    if (strpos($content, $initFmtBlock) === false) {
        $content = str_replace(
            $cobranzaFormInit,
            $cobranzaFormInit . $initFmtBlock,
            $content
        );
    }

    // 4. Inject form submit strip handler just before closing DOMContentLoaded
    // Find the closing of DOMContentLoaded });
    if (strpos($content, 'strip thousand-separators') === false) {
        // inject before last }); that closes DOMContentLoaded
        $marker = "estadoSelect.addEventListener('change', mostrarCamposAdicionales);";
        if (strpos($content, $marker) !== false) {
            $content = str_replace(
                $marker,
                $marker . $formSubmitStrip,
                $content
            );
        }
    }

    if ($content === $orig) { echo "SIN CAMBIOS: $file\n"; continue; }

    // Syntax check
    $tmp = tempnam(sys_get_temp_dir(), 'fmt_');
    file_put_contents($tmp, $content);
    $chk = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
    unlink($tmp);
    if (strpos($chk, 'No syntax errors') === false) {
        echo "ERROR SINTAXIS $file: $chk\n"; continue;
    }

    file_put_contents($path, $content);
    echo "OK: $file\n";
}

// ============================================================
// REQUERIMIENTOS.PHP
// ============================================================
$reqPath = $dir . 'requerimientos.php';
if (file_exists($reqPath)) {
    $c = file_get_contents($reqPath);
    $orig = $c;

    // Change monto input type
    $c = str_replace(
        '<input type="number" id="monto" name="monto" step="0.01" min="1" required placeholder="0.00"',
        '<input type="text" inputmode="decimal" id="monto" name="monto" step="0.01" min="1" required placeholder="0.00"',
        $c
    );

    // Add fmtMiles helper and initFmtInput for monto field
    // Find a good script insertion point
    $reqScriptMarker = "document.addEventListener('DOMContentLoaded'";
    $reqFmtBlock = <<<'REQFMT'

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
        el.addEventListener('blur', function() { var v=parseMiles(this.value); if(v>0) this.value=fmtMiles(v); });
        el.addEventListener('focus', function() { this.value=this.value.replace(/,/g,''); });
    }

REQFMT;

    // Inject before first DOMContentLoaded
    $pos = strpos($c, $reqScriptMarker);
    if ($pos !== false && strpos($c, 'fmtMiles') === false) {
        // Find the <script> tag before this position
        $scriptPos = strrpos(substr($c, 0, $pos), '<script>');
        if ($scriptPos !== false) {
            $insertAt = $scriptPos + strlen('<script>');
            $c = substr($c, 0, $insertAt) . "\n" . $reqFmtBlock . substr($c, $insertAt);
        }
    }

    // Add initFmtInput + form submit strip inside DOMContentLoaded or inline script
    $reqInit = "initFmtInput(document.getElementById('monto'));\n    document.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){f.querySelectorAll('input[inputmode=\"decimal\"]').forEach(function(i){i.value=i.value.replace(/,/g,'');});},{capture:true});});";
    // Inject at end of first DOMContentLoaded callback, before its closing });
    // Simple: find DOMContentLoaded and append before });
    if (strpos($c, 'initFmtInput') === false) {
        // append init after last known safe marker in requerimientos
        $reqMarker = "// fin DOMContentLoaded";
        if (strpos($c, $reqMarker) !== false) {
            $c = str_replace($reqMarker, $reqInit . "\n    " . $reqMarker, $c);
        } else {
            // Just append a small inline script before </body>
            $c = str_replace(
                '</body>',
                "<script>\ndocument.addEventListener('DOMContentLoaded',function(){\n    " . $reqInit . "\n});\ndocument.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){f.querySelectorAll('input[inputmode=\"decimal\"]').forEach(function(i){i.value=i.value.replace(/,/g,'');});},{capture:true});});\n</script>\n</body>",
                $c
            );
        }
    }

    // Fix number_format 2-arg calls (requerimientos may still have some)
    $c = aplicarMilesStr($c);

    if ($c !== $orig) {
        $tmp = tempnam(sys_get_temp_dir(), 'req_');
        file_put_contents($tmp, $c);
        $chk = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
        unlink($tmp);
        if (strpos($chk, 'No syntax errors') === false) {
            echo "ERROR SINTAXIS requerimientos.php: $chk\n";
        } else {
            file_put_contents($reqPath, $c);
            echo "OK: requerimientos.php\n";
        }
    } else {
        echo "SIN CAMBIOS: requerimientos.php\n";
    }
}

// ============================================================
// MARKETINGPEDREGAL.PHP
// ============================================================
$mktPath = $dir . 'marketingpedregal.php';
if (file_exists($mktPath)) {
    $c = file_get_contents($mktPath);
    $orig = $c;

    // Change costo_publicacion input type
    $c = str_replace(
        '<input type="number" id="costo_publicacion" name="costo_publicacion" step="0.01" min="0" required placeholder="0.00"',
        '<input type="text" inputmode="decimal" id="costo_publicacion" name="costo_publicacion" step="0.01" min="0" required placeholder="0.00"',
        $c
    );
    $c = str_replace(
        '<input type="number" id="monto_real_completar" name="monto_real" step="0.01" min="0" required placeholder="0.00"',
        '<input type="text" inputmode="decimal" id="monto_real_completar" name="monto_real" step="0.01" min="0" required placeholder="0.00"',
        $c
    );

    // Fix toFixed(2) in display texts (not already formatted)
    // statCostoPorLead line 2714 already missing thousands - fix display there
    $c = str_replace(
        "document.getElementById('statCostoPorLead').textContent = 'S/. ' + costoPorLead.toFixed(2);",
        "document.getElementById('statCostoPorLead').textContent = 'S/. ' + fmtMiles(costoPorLead);",
        $c
    );
    // aviso innerHTML (split display)
    $c = str_replace(
        "'<strong>💡 Presupuesto dividido:</strong> S/ ' + costo.toFixed(2)",
        "'<strong>💡 Presupuesto dividido:</strong> S/ ' + fmtMiles(costo)",
        $c
    );
    $c = str_replace(
        "' ÷ ' + numProy + ' proyectos = <strong>S/ ' + costoPorProy.toFixed(2)",
        "' ÷ ' + numProy + ' proyectos = <strong>S/ ' + fmtMiles(costoPorProy)",
        $c
    );
    // confirm dialog
    $c = str_replace(
        '`Esta campaña se sincronizará automáticamente con los egresos del proyecto "${proyecto}" por un monto de S/. ${costo.toFixed(2)}. ¿Desea continuar?`',
        '`Esta campaña se sincronizará automáticamente con los egresos del proyecto "${proyecto}" por un monto de S/. ${fmtMiles(costo)}. ¿Desea continuar?`',
        $c
    );
    $c = str_replace(
        "'\n\n⚠️ ADVERTENCIA: Esta campaña está sincronizada.\nSe eliminará también el egreso de S/. ' + costo.toFixed(2) + ' del proyecto.'",
        "'\n\n⚠️ ADVERTENCIA: Esta campaña está sincronizada.\nSe eliminará también el egreso de S/. ' + fmtMiles(costo) + ' del proyecto.'",
        $c
    );

    // parseFloat for costo_publicacion reads
    $c = str_replace(
        "const costo = parseFloat(document.getElementById('costo_publicacion').value)",
        "const costo = parseMiles(document.getElementById('costo_publicacion').value)",
        $c
    );

    // Add fmtMiles/parseMiles/initFmtInput + init before </body>
    if (strpos($c, 'fmtMiles') !== false && strpos($c, 'function fmtMiles') === false) {
        $c = str_replace(
            '</body>',
            "<script>\nfunction fmtMiles(n,dec){dec=(dec===undefined)?2:dec;if(!n||isNaN(parseFloat(n)))n=0;return parseFloat(n).toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec});}\nfunction parseMiles(s){if(typeof s==='number')return s;return parseFloat(String(s).replace(/,/g,''))||0;}\ndocument.addEventListener('DOMContentLoaded',function(){\n    ['costo_publicacion','monto_real_completar'].forEach(function(id){var el=document.getElementById(id);if(!el)return;el.addEventListener('blur',function(){var v=parseMiles(this.value);if(v>0)this.value=fmtMiles(v);});el.addEventListener('focus',function(){this.value=this.value.replace(/,/g,'');});});\n    document.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){f.querySelectorAll('input[inputmode=\"decimal\"]').forEach(function(i){i.value=i.value.replace(/,/g,'');});},{capture:true});});\n});\n</script>\n</body>",
            $c
        );
    } elseif (strpos($c, 'function fmtMiles') === false) {
        $c = str_replace(
            '</body>',
            "<script>\nfunction fmtMiles(n,dec){dec=(dec===undefined)?2:dec;if(!n||isNaN(parseFloat(n)))n=0;return parseFloat(n).toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec});}\nfunction parseMiles(s){if(typeof s==='number')return s;return parseFloat(String(s).replace(/,/g,''))||0;}\ndocument.addEventListener('DOMContentLoaded',function(){\n    ['costo_publicacion','monto_real_completar'].forEach(function(id){var el=document.getElementById(id);if(!el)return;el.addEventListener('blur',function(){var v=parseMiles(this.value);if(v>0)this.value=fmtMiles(v);});el.addEventListener('focus',function(){this.value=this.value.replace(/,/g,'');});});\n    document.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){f.querySelectorAll('input[inputmode=\"decimal\"]').forEach(function(i){i.value=i.value.replace(/,/g,'');});},{capture:true});});\n});\n</script>\n</body>",
            $c
        );
    }

    // Fix PHP number_format 2-arg
    $c = aplicarMilesStr($c);

    if ($c !== $orig) {
        $tmp = tempnam(sys_get_temp_dir(), 'mkt_');
        file_put_contents($tmp, $c);
        $chk = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
        unlink($tmp);
        if (strpos($chk, 'No syntax errors') === false) {
            echo "ERROR SINTAXIS marketingpedregal.php: $chk\n";
        } else {
            file_put_contents($mktPath, $c);
            echo "OK: marketingpedregal.php\n";
        }
    } else {
        echo "SIN CAMBIOS: marketingpedregal.php\n";
    }
}

// ============================================================
// Helper: apply 2-arg number_format → 4-arg (already done but
// requerimientos/marketing may not have been processed)
// ============================================================
function aplicarMilesStr($content) {
    $pattern = '/number_format\s*\(\s*((?:[^(),\'"]|\'[^\']*\'|"[^"]*"|\((?:[^()\'"]|\'[^\']*\'|"[^"]*")*\))*)\s*,\s*(\d+)\s*\)(?!\s*,)/';
    $new = preg_replace_callback($pattern, function($m) {
        return "number_format({$m[1]}, {$m[2]}, '.', ',')";
    }, $content);
    return $new !== null ? $new : $content;
}

echo "\nDone.\n";
