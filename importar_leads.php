<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: acceso.php"); exit(); }

$host     = 'localhost';
$dbname   = 'u188616411_ofiinventarioo';
$username = 'u188616411_ofiinventarioo';
$password = 'Piero2007-';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function convertirFecha($fecha) {
    if (empty($fecha)) return null;
    $fecha = trim($fecha);
    // DD/MM/YYYY
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $fecha, $m))
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    // YYYY-MM-DD
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $fecha))
        return substr($fecha, 0, 10);
    return null;
}

function normalizarGrado($texto) {
    $t = strtolower(trim($texto ?? ''));
    if (str_contains($t, 'muy') || str_contains($t, 'alto')) return 'muy_interesado';
    if (str_contains($t, 'desinter') || str_contains($t, 'no inter')) return 'desinteresado';
    return 'interesado'; // poco interesado, interesado, etc.
}

function buscarProyecto($conn, $nombre) {
    if (empty($nombre)) return null;
    $nombre = trim($nombre);
    // Coincidencia exacta
    $s = $conn->prepare("SELECT id FROM proyectos WHERE nombre_proyecto = ? LIMIT 1");
    $s->execute([$nombre]);
    if ($r = $s->fetch()) return $r['id'];
    // Coincidencia parcial (cualquier palabra del nombre en el proyecto)
    $s = $conn->prepare("SELECT id, nombre_proyecto FROM proyectos WHERE estado = 'activo'");
    $s->execute();
    $proyectos = $s->fetchAll(PDO::FETCH_ASSOC);
    $palabras = preg_split('/\s+/', strtolower($nombre));
    foreach ($proyectos as $p) {
        $np = strtolower($p['nombre_proyecto']);
        foreach ($palabras as $pal) {
            if (strlen($pal) > 2 && str_contains($np, $pal)) return $p['id'];
        }
    }
    return null;
}

function leerCSV($filepath) {
    $contenido = file_get_contents($filepath);
    if (substr($contenido, 0, 3) === "\xEF\xBB\xBF") $contenido = substr($contenido, 3);
    if (!mb_check_encoding($contenido, 'UTF-8'))
        $contenido = mb_convert_encoding($contenido, 'UTF-8', 'ISO-8859-1');
    $tmpFile = tempnam(sys_get_temp_dir(), 'csv_');
    file_put_contents($tmpFile, $contenido);
    $filas = [];
    if (($fh = fopen($tmpFile, 'r')) !== false) {
        $primera = fgets($fh); rewind($fh);
        $delimitador = (substr_count($primera, ';') > substr_count($primera, ',')) ? ';' : ',';
        while (($row = fgetcsv($fh, 0, $delimitador)) !== false) $filas[] = $row;
        fclose($fh);
    }
    unlink($tmpFile);
    return $filas;
}

function leerXLSX($filepath) {
    if (!class_exists('ZipArchive')) return false;
    $zip = new ZipArchive();
    if ($zip->open($filepath) !== true) return false;

    // Shared strings
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $ss = simplexml_load_string($ssXml);
        foreach ($ss->si as $si) {
            if (isset($si->t)) {
                $sharedStrings[] = (string)$si->t;
            } else {
                $text = '';
                foreach ($si->r as $r) $text .= (string)$r->t;
                $sharedStrings[] = $text;
            }
        }
    }

    // Estilos para detectar fechas
    $dateStyleIds = [];
    $stylesXml = $zip->getFromName('xl/styles.xml');
    if ($stylesXml) {
        $styles = simplexml_load_string($stylesXml);
        $numFmts = [];
        if (isset($styles->numFmts->numFmt)) {
            foreach ($styles->numFmts->numFmt as $nf)
                $numFmts[(int)$nf['numFmtId']] = (string)$nf['formatCode'];
        }
        if (isset($styles->cellXfs->xf)) {
            foreach ($styles->cellXfs->xf as $xf) {
                $nfId = (int)$xf['numFmtId'];
                // IDs 14-17 son formatos de fecha estándar de Excel
                $isDate = ($nfId >= 14 && $nfId <= 17) ||
                          (isset($numFmts[$nfId]) && preg_match('/[ymd]/i', str_replace('"', '', $numFmts[$nfId])));
                $dateStyleIds[] = $isDate;
            }
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheetXml) return false;

    $sheet = simplexml_load_string($sheetXml);
    $rows  = [];

    foreach ($sheet->sheetData->row as $row) {
        $rowData = [];
        foreach ($row->c as $cell) {
            $ref = (string)$cell['r'];
            preg_match('/^([A-Z]+)/', $ref, $mc);
            $colIdx = 0;
            for ($i = 0; $i < strlen($mc[1]); $i++)
                $colIdx = $colIdx * 26 + (ord($mc[1][$i]) - 64);
            $colIdx--; // 0-based
            while (count($rowData) < $colIdx) $rowData[] = '';

            $type  = (string)($cell['t'] ?? '');
            $sIdx  = (int)($cell['s'] ?? -1);
            $value = (string)($cell->v ?? '');

            if ($type === 's') {
                $value = $sharedStrings[(int)$value] ?? '';
            } elseif ($type === 'inlineStr') {
                $value = (string)($cell->is->t ?? '');
            } elseif ($type === '' && is_numeric($value) && isset($dateStyleIds[$sIdx]) && $dateStyleIds[$sIdx]) {
                // Convertir serial de fecha Excel a DD/MM/YYYY
                $ts    = ($value - 25569) * 86400;
                $value = date('d/m/Y', $ts);
            }
            $rowData[] = $value;
        }
        $rows[] = $rowData;
    }
    return $rows;
}

function leerArchivo($filepath, $ext) {
    if (in_array($ext, ['xlsx', 'xls'])) {
        $r = leerXLSX($filepath);
        return $r !== false ? $r : [];
    }
    return leerCSV($filepath);
}

// Columnas esperadas en el CSV (posición → campo DB)
$COLUMNAS_ESPERADAS = [
    'CLIENTES'             => 'nombre_lead',
    'N° CELULAR'           => 'celular',
    'NIVEL DE INTERES'     => 'grado_interes',
    'CAPTACION'            => 'tipo_publicidad',
    'PROYECTOS'            => 'proyecto',
    'FECHA'                => 'fecha_registro',
    'PROXIMA LLAMADA'      => 'fecha_primera_llamada',
    'RESPUESTA DEL CLIENTE'=> 'comentario_primera_llamada',
    'ASESOR (A)'           => 'nombre_asesor',
];

// ── Procesamiento ─────────────────────────────────────────────────────────────

$resultado = null;
$preview   = null;
$encabezados_csv = null;
$error     = null;
$tmpPath   = null;

// Detectar si el archivo superó el límite de PHP (post_max_size)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    $limite = ini_get('post_max_size');
    $error = "El archivo es demasiado grande para el servidor (límite actual: $limite). Contacta al administrador o divide el archivo en partes más pequeñas.";
}

// Guardar temporal y hacer preview
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_csv'])) {
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE   => 'El archivo supera el límite de PHP (upload_max_filesize: ' . ini_get('upload_max_filesize') . ')',
        UPLOAD_ERR_FORM_SIZE  => 'El archivo supera el límite del formulario',
        UPLOAD_ERR_PARTIAL    => 'El archivo se subió parcialmente, inténtalo de nuevo',
        UPLOAD_ERR_NO_FILE    => 'No se seleccionó ningún archivo',
        UPLOAD_ERR_NO_TMP_DIR => 'No hay carpeta temporal disponible en el servidor',
        UPLOAD_ERR_CANT_WRITE => 'No se pudo guardar el archivo en el servidor',
    ];
    if ($_FILES['archivo_csv']['error'] !== UPLOAD_ERR_OK) {
        $error = $upload_errors[$_FILES['archivo_csv']['error']] ?? "Error al subir el archivo (código: " . $_FILES['archivo_csv']['error'] . ")";
    } else {
        $ext = strtolower(pathinfo($_FILES['archivo_csv']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'])) {
            $error = "Solo se aceptan archivos CSV o Excel (.xlsx).";
        } else {
            $tmpPath = __DIR__ . '/tmp_import_leads.' . $ext;
            move_uploaded_file($_FILES['archivo_csv']['tmp_name'], $tmpPath);
            $filas = leerArchivo($tmpPath, $ext);
            if ($filas === false || count($filas) < 2) {
                $error = count($filas ?? []) === 0
                    ? "No se pudieron leer datos del archivo. Asegúrate de que sea un Excel válido (.xlsx) o CSV correcto."
                    : "El archivo está vacío o solo tiene encabezados, sin datos.";
                if (file_exists($tmpPath)) unlink($tmpPath);
            } else {
                // Buscar fila de encabezados (la que contenga "CLIENTES" o "NOMBRE")
                $idx_encabezado = 0;
                foreach ($filas as $i => $fila) {
                    $fila_upper = array_map('strtoupper', array_map('trim', $fila));
                    if (in_array('CLIENTES', $fila_upper) || in_array('NOMBRE', $fila_upper)) {
                        $idx_encabezado = $i;
                        break;
                    }
                }
                $encabezados_csv = array_map('trim', $filas[$idx_encabezado]);
                $datos_csv = array_slice($filas, $idx_encabezado + 1);
                // Filtrar filas vacías
                $datos_csv = array_filter($datos_csv, fn($r) => array_filter(array_map('trim', $r)));
                // Guardar en sesión para el paso de confirmación
                $_SESSION['import_encabezados'] = $encabezados_csv;
                $_SESSION['import_datos']       = array_values($datos_csv);
                $_SESSION['import_idx_enc']     = $idx_encabezado;
                $preview = array_slice($datos_csv, 0, 5);
            }
        }
    }
}

// Confirmar importación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_importar'])) {
    $encabezados_csv = $_SESSION['import_encabezados'] ?? [];
    $datos_csv       = $_SESSION['import_datos'] ?? [];

    // Mapear índice de cada columna
    $idx = [];
    foreach ($encabezados_csv as $i => $enc) {
        $enc_upper = strtoupper(trim(str_replace(['°','ó','é','í','á','ú','Ó','É','Í','Á','Ú'], ['°','o','e','i','a','u','O','E','I','A','U'], $enc)));
        foreach ($COLUMNAS_ESPERADAS as $col => $campo) {
            $col_upper = strtoupper(str_replace(['°','ó','é','í','á','ú'], ['°','o','e','i','a','u'], $col));
            if (str_contains($enc_upper, substr($col_upper, 0, 6))) {
                $idx[$campo] = $i;
            }
        }
    }
    // Fallback por posición si el mapeo automático falla
    // Orden típico: CLIENTES(0), CELULAR(1), NIVEL(2), CAPTACION(3), PROYECTOS(4), FECHA(5), PROXIMA(6), RESPUESTA(7), ASESOR(8)
    $camposPorPosicion = ['nombre_lead','celular','grado_interes','tipo_publicidad','proyecto','fecha_registro','fecha_primera_llamada','comentario_primera_llamada','nombre_asesor'];
    foreach ($camposPorPosicion as $pos => $campo) {
        if (!isset($idx[$campo])) $idx[$campo] = $pos;
    }

    $insertados = 0; $errores = 0; $detalles_error = [];
    $usuario_actual = $_SESSION['usuario'] ?? 'importacion';

    $sql_insert = "INSERT INTO leads
        (nombre_lead, celular, grado_interes, tipo_publicidad, proyecto_id,
         fecha_registro, fecha_primera_llamada, comentario_primera_llamada,
         nombre_asesor, registrado_por, observacion)
        VALUES
        (:nombre_lead, :celular, :grado_interes, :tipo_publicidad, :proyecto_id,
         :fecha_registro, :fecha_primera_llamada, :comentario_primera_llamada,
         :nombre_asesor, :registrado_por, :observacion)";
    $stmt = $conn->prepare($sql_insert);

    foreach ($datos_csv as $nFila => $fila) {
        $nombre = trim($fila[$idx['nombre_lead']] ?? '');
        if (empty($nombre)) continue;

        $celular     = trim($fila[$idx['celular']] ?? '');
        $grado       = normalizarGrado($fila[$idx['grado_interes']] ?? '');
        $captacion   = trim($fila[$idx['tipo_publicidad']] ?? '');
        $proyecto_txt= trim($fila[$idx['proyecto']] ?? '');
        $fecha_reg   = convertirFecha($fila[$idx['fecha_registro']] ?? '');
        $prox_llam   = convertirFecha($fila[$idx['fecha_primera_llamada']] ?? '');
        $respuesta   = trim($fila[$idx['comentario_primera_llamada']] ?? '');
        $asesor      = trim($fila[$idx['nombre_asesor']] ?? '');

        $proyecto_id = buscarProyecto($conn, $proyecto_txt);

        try {
            $stmt->execute([
                ':nombre_lead'               => $nombre,
                ':celular'                   => $celular,
                ':grado_interes'             => $grado,
                ':tipo_publicidad'           => $captacion ?: 'Sin especificar',
                ':proyecto_id'               => $proyecto_id,
                ':fecha_registro'            => $fecha_reg ?: date('Y-m-d H:i:s'),
                ':fecha_primera_llamada'     => $prox_llam,
                ':comentario_primera_llamada'=> $respuesta ?: null,
                ':nombre_asesor'             => $asesor ?: $usuario_actual,
                ':registrado_por'            => $usuario_actual,
                ':observacion'               => $proyecto_txt ? "Proyecto importado: $proyecto_txt" : null,
            ]);
            $insertados++;
        } catch (PDOException $e) {
            $errores++;
            $detalles_error[] = "Fila " . ($nFila + 2) . " ($nombre): " . $e->getMessage();
        }
    }

    unset($_SESSION['import_encabezados'], $_SESSION['import_datos'], $_SESSION['import_idx_enc']);
    $resultado = compact('insertados', 'errores', 'detalles_error');
}

// Cargar preview desde sesión si ya se subió el archivo
if (!$preview && !$resultado && isset($_SESSION['import_datos'])) {
    $encabezados_csv = $_SESSION['import_encabezados'];
    $preview = array_slice($_SESSION['import_datos'], 0, 5);
}

$total_registros = count($_SESSION['import_datos'] ?? []);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importar Leads</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap');
        :root {
            --primary: #e91e8c; --primary-dark: #c0156e;
            --morado: #7b2d8b; --morado-dark: #5a1f68;
            --light: #f5f0f7; --white: #fff;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Montserrat',sans-serif; background:var(--light); color:#1a1a1a; padding:30px 20px; }
        .container { max-width:900px; margin:0 auto; }

        h1 { font-size:1.5rem; font-weight:700; color:var(--morado-dark); margin-bottom:6px; }
        .subtitle { font-size:.85rem; color:#888; margin-bottom:28px; }

        .card {
            background:#fff; border-radius:14px; padding:28px;
            box-shadow:0 4px 20px rgba(123,45,139,.09);
            border:1px solid rgba(123,45,139,.1); margin-bottom:22px;
        }
        .card-title {
            font-size:1rem; font-weight:700; color:var(--morado-dark);
            margin-bottom:18px; display:flex; align-items:center; gap:8px;
        }
        .card-title i { color:var(--primary); }

        /* Upload area */
        .upload-area {
            border:2px dashed rgba(233,30,140,.35); border-radius:10px;
            padding:40px 20px; text-align:center; cursor:pointer;
            transition:all .25s; position:relative;
        }
        .upload-area:hover, .upload-area.dragover {
            border-color:var(--primary); background:rgba(233,30,140,.04);
        }
        .upload-area i { font-size:2.5rem; color:var(--primary); margin-bottom:12px; display:block; }
        .upload-area p { color:#666; font-size:.9rem; }
        .upload-area input[type=file] {
            position:absolute; inset:0; opacity:0; cursor:pointer; width:100%; height:100%;
        }
        .upload-area .file-name { font-weight:600; color:var(--morado-dark); margin-top:8px; font-size:.85rem; }

        /* Botones */
        .btn {
            padding:10px 22px; border-radius:8px; font-family:'Montserrat',sans-serif;
            font-size:.88rem; font-weight:600; cursor:pointer; border:none;
            display:inline-flex; align-items:center; gap:8px; transition:all .2s;
        }
        .btn-primary { background:linear-gradient(135deg,#e91e8c,#c0156e); color:#fff; }
        .btn-primary:hover { transform:translateY(-2px); box-shadow:0 6px 20px rgba(233,30,140,.35); }
        .btn-success { background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff; }
        .btn-success:hover { transform:translateY(-2px); }
        .btn-secondary { background:#f0e4f7; color:var(--morado-dark); }
        .btn-secondary:hover { background:#e4d0f0; }

        /* Tabla preview */
        .table-wrap { overflow-x:auto; border-radius:8px; border:1px solid #f0e0f5; }
        table { width:100%; border-collapse:collapse; font-size:.8rem; }
        th { background:linear-gradient(135deg,#7b2d8b,#5a1f68); color:#fff; padding:10px 12px; text-align:left; white-space:nowrap; }
        td { padding:8px 12px; border-bottom:1px solid #f5edfb; vertical-align:top; }
        tr:hover td { background:#fdf5ff; }

        /* Badges */
        .badge {
            display:inline-block; padding:3px 9px; border-radius:20px;
            font-size:.72rem; font-weight:600;
        }
        .badge-interesado { background:#dcfce7; color:#16a34a; }
        .badge-muy { background:#bbf7d0; color:#15803d; }
        .badge-des { background:#fee2e2; color:#dc2626; }

        /* Resultados */
        .alert { padding:16px 20px; border-radius:10px; margin-bottom:16px; font-size:.9rem; }
        .alert-success { background:#dcfce7; border:1px solid #86efac; color:#15803d; }
        .alert-danger  { background:#fee2e2; border:1px solid #fca5a5; color:#dc2626; }
        .alert-info    { background:#e0f2fe; border:1px solid #7dd3fc; color:#0369a1; }
        .alert i { margin-right:8px; }

        .stat-row { display:flex; gap:16px; flex-wrap:wrap; margin-bottom:16px; }
        .stat-box {
            flex:1; min-width:140px; padding:16px; border-radius:10px;
            text-align:center; border:1px solid rgba(123,45,139,.1);
        }
        .stat-box .num { font-size:2rem; font-weight:700; }
        .stat-box .lbl { font-size:.75rem; color:#888; text-transform:uppercase; letter-spacing:.5px; }
        .stat-ok  { background:#dcfce7; } .stat-ok .num  { color:#16a34a; }
        .stat-err { background:#fee2e2; } .stat-err .num { color:#dc2626; }

        .error-list { max-height:200px; overflow-y:auto; background:#fff5f5; border-radius:8px; padding:12px; }
        .error-list li { font-size:.78rem; color:#dc2626; margin-bottom:4px; }

        /* Instrucciones */
        .instrucciones { background:#fdf0f8; border-radius:10px; padding:16px 20px; border:1px solid rgba(233,30,140,.15); }
        .instrucciones h4 { color:var(--primary-dark); font-size:.88rem; margin-bottom:10px; }
        .instrucciones ol { padding-left:18px; font-size:.83rem; color:#555; line-height:1.8; }
        .col-chip {
            display:inline-block; background:#f0e4f7; color:var(--morado-dark);
            padding:2px 8px; border-radius:5px; font-size:.75rem; font-weight:600; margin:2px;
        }

        .btn-row { display:flex; gap:12px; flex-wrap:wrap; margin-top:18px; }
        .back-link { color:var(--primary); text-decoration:none; font-size:.85rem; display:inline-flex; align-items:center; gap:5px; margin-bottom:16px; }
        .back-link:hover { text-decoration:underline; }
    </style>
</head>
<body>
<div class="container">
    <a href="javascript:void(0)" onclick="window.opener?window.close():window.location='leadsleon.php'" class="back-link"><i class="fas fa-arrow-left"></i> Volver a Gestión de Leads</a>
    <h1><i class="fas fa-file-import" style="color:var(--primary);margin-right:8px;"></i>Importar Leads desde CSV</h1>
    <p class="subtitle">Sube tu archivo Excel guardado como CSV para importar leads masivamente</p>

    <?php if ($resultado): ?>
    <!-- ── RESULTADO ── -->
    <div class="card">
        <div class="card-title"><i class="fas fa-check-circle"></i> Resultado de la importación</div>
        <div class="stat-row">
            <div class="stat-box stat-ok">
                <div class="num"><?= $resultado['insertados'] ?></div>
                <div class="lbl">Importados</div>
            </div>
            <div class="stat-box stat-err">
                <div class="num"><?= $resultado['errores'] ?></div>
                <div class="lbl">Con error</div>
            </div>
        </div>
        <?php if ($resultado['insertados'] > 0): ?>
        <div class="alert alert-success"><i class="fas fa-check"></i> Se importaron <strong><?= $resultado['insertados'] ?></strong> leads correctamente.</div>
        <?php endif; ?>
        <?php if ($resultado['errores'] > 0): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= $resultado['errores'] ?> filas tuvieron error:</div>
        <ul class="error-list">
            <?php foreach ($resultado['detalles_error'] as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <div class="btn-row">
            <a href="javascript:void(0)" onclick="window.opener?window.close():window.location='leadsleon.php'" class="btn btn-primary"><i class="fas fa-list"></i> Ver Leads</a>
            <a href="importar_leads.php" class="btn btn-secondary"><i class="fas fa-redo"></i> Importar otro archivo</a>
        </div>
    </div>

    <?php elseif ($preview): ?>
    <!-- ── PREVIEW ── -->
    <div class="card">
        <div class="card-title"><i class="fas fa-eye"></i> Vista previa — <?= $total_registros ?> registros encontrados</div>
        <div class="alert alert-info" style="margin-bottom:16px;">
            <i class="fas fa-info-circle"></i> Se muestran las primeras 5 filas. Verifica que los datos sean correctos antes de importar.
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <?php foreach ($encabezados_csv as $enc): ?>
                        <th><?= htmlspecialchars(trim($enc)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preview as $fila): ?>
                    <tr>
                        <?php foreach ($fila as $i => $celda): ?>
                        <td>
                            <?php
                            $enc_up = strtoupper(trim($encabezados_csv[$i] ?? ''));
                            $val = trim($celda);
                            if (str_contains($enc_up, 'NIVEL') || str_contains($enc_up, 'INTER')) {
                                $g = normalizarGrado($val);
                                $cls = $g === 'muy_interesado' ? 'badge-muy' : ($g === 'desinteresado' ? 'badge-des' : 'badge-interesado');
                                echo "<span class='badge $cls'>" . htmlspecialchars($val) . "</span>";
                            } else {
                                echo htmlspecialchars($val);
                            }
                            ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <form method="POST" class="btn-row">
            <button type="submit" name="confirmar_importar" class="btn btn-success">
                <i class="fas fa-upload"></i> Importar <?= $total_registros ?> leads
            </button>
            <a href="importar_leads.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancelar
            </a>
        </form>
    </div>

    <?php else: ?>
    <!-- ── FORMULARIO SUBIDA ── -->

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title"><i class="fas fa-upload"></i> Subir archivo CSV</div>
        <form method="POST" enctype="multipart/form-data">
            <div class="upload-area" id="uploadArea">
                <i class="fas fa-file-excel"></i>
                <p>Arrastra tu archivo aquí o <strong>haz clic para seleccionar</strong></p>
                <p style="font-size:.78rem;color:#aaa;margin-top:4px;">Formatos aceptados: <strong>.xlsx</strong> (Excel) o <strong>.csv</strong></p>
                <div class="file-name" id="fileName"></div>
                <input type="file" name="archivo_csv" accept=".csv,.txt,.xlsx,.xls" required id="fileInput">
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Vista previa</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title"><i class="fas fa-info-circle"></i> Instrucciones</div>
        <div class="instrucciones">
            <h4>Columnas que debe tener tu archivo (en orden):</h4>
            <div style="margin-bottom:14px;">
                <span class="col-chip">CLIENTES</span>
                <span class="col-chip">N° CELULAR</span>
                <span class="col-chip">NIVEL DE INTERES</span>
                <span class="col-chip">CAPTACION</span>
                <span class="col-chip">PROYECTOS</span>
                <span class="col-chip">FECHA</span>
                <span class="col-chip">PROXIMA LLAMADA</span>
                <span class="col-chip">RESPUESTA DEL CLIENTE</span>
                <span class="col-chip">ASESOR (A)</span>
            </div>
            <ol>
                <li>Sube el archivo <strong>.xlsx directamente desde Excel</strong> — no necesitas convertir nada</li>
                <li>O si prefieres, guarda como <strong>CSV UTF-8</strong> también funciona</li>
                <li>Revisa la vista previa de las primeras 5 filas</li>
                <li>Confirma para importar todos los registros de una vez</li>
            </ol>
        </div>
        <div class="alert alert-info" style="margin-top:16px;">
            <i class="fas fa-lightbulb"></i>
            <strong>Grado de interés:</strong> Se acepta cualquier texto — "Muy Interesado", "Interesado", "Poco Interesado", "Desinteresado".<br>
            <strong>Proyectos:</strong> Se busca automáticamente en la base de datos por nombre. Si no existe, el lead queda sin proyecto asignado.
        </div>
    </div>

    <?php endif; ?>
</div>

<script>
const fileInput = document.getElementById('fileInput');
const fileName  = document.getElementById('fileName');
const uploadArea = document.getElementById('uploadArea');
if (fileInput) {
    fileInput.addEventListener('change', () => {
        fileName.textContent = fileInput.files[0]?.name ?? '';
    });
    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('dragover'); });
    uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragover'));
    uploadArea.addEventListener('drop', e => {
        e.preventDefault(); uploadArea.classList.remove('dragover');
        if (e.dataTransfer.files[0]) {
            fileInput.files = e.dataTransfer.files;
            fileName.textContent = e.dataTransfer.files[0].name;
        }
    });
}
</script>
</body>
</html>
