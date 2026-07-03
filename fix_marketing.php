<?php
// fix_marketing.php — aplica todas las mejoras al módulo Marketing
set_time_limit(120);

$path = __DIR__ . '/marketingpedregal.php';
$c = file_get_contents($path);
$orig = $c;

// ═══════════════════════════════════════════════════════════════════
// 1. COLUMNA grupo_id + tabla campana_archivos + directorio
// ═══════════════════════════════════════════════════════════════════
$old = '$result = $conexion->query("SHOW COLUMNS FROM campanas LIKE \'sincronizado_egreso\'");
if ($result->num_rows == 0) {
    $sql_alter = "ALTER TABLE campanas ADD COLUMN sincronizado_egreso TINYINT(1) DEFAULT 0";
    $conexion->query($sql_alter);
}';

$new = '$result = $conexion->query("SHOW COLUMNS FROM campanas LIKE \'sincronizado_egreso\'");
if ($result->num_rows == 0) {
    $sql_alter = "ALTER TABLE campanas ADD COLUMN sincronizado_egreso TINYINT(1) DEFAULT 0";
    $conexion->query($sql_alter);
}
// ── grupo_id: vincula campañas creadas juntas (multi-proyecto) ──
$r_grp = $conexion->query("SHOW COLUMNS FROM campanas LIKE \'grupo_id\'");
if ($r_grp->num_rows == 0) {
    $conexion->query("ALTER TABLE campanas ADD COLUMN grupo_id VARCHAR(40) DEFAULT NULL AFTER sincronizado_egreso");
    $conexion->query("ALTER TABLE campanas ADD INDEX idx_grupo (grupo_id)");
}
// ── Tabla de archivos adjuntos por campaña ──────────────────────
$conexion->query("CREATE TABLE IF NOT EXISTS campana_archivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campana_id INT NOT NULL,
    grupo_id VARCHAR(40) DEFAULT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo TEXT NOT NULL,
    tipo_archivo VARCHAR(100),
    tamanio_archivo INT DEFAULT 0,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_campana (campana_id),
    INDEX idx_grupo (grupo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
// ── Directorio para archivos de campaña ─────────────────────────
if (!file_exists(\'uploads/campana_archivos/\')) mkdir(\'uploads/campana_archivos/\', 0777, true);';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 2. Modificar registrarEgresoEnProyecto → devuelve egreso_id
// ═══════════════════════════════════════════════════════════════════
$old = '        if ($resultado) {
            $egreso_id = $conexion_proyecto->insert_id;
            error_log("Egreso registrado exitosamente en " . $config[\'name\'] . " - ID: $egreso_id - Monto: S/. $monto");
            $stmt->close();
            $conexion_proyecto->close();
            return true;
        } else {
            error_log("Error al registrar egreso en " . $config[\'name\'] . ": " . $stmt->error);
            $stmt->close();
            $conexion_proyecto->close();
            return false;
        }';

$new = '        if ($resultado) {
            $egreso_id = $conexion_proyecto->insert_id;
            error_log("Egreso registrado exitosamente en " . $config[\'name\'] . " - ID: $egreso_id - Monto: S/. $monto");
            $stmt->close();
            $conexion_proyecto->close();
            return $egreso_id; // Devuelve ID real para vincular archivos
        } else {
            error_log("Error al registrar egreso en " . $config[\'name\'] . ": " . $stmt->error);
            $stmt->close();
            $conexion_proyecto->close();
            return false;
        }';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 3. AJAX: upload_archivo_campana + get_archivos_campana
//    Insertar ANTES del procesador de parrilla (línea ~396)
// ═══════════════════════════════════════════════════════════════════
$old = '// Procesador de subida de parrilla de contenidos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES[\'archivos_parrilla\'])) {';

$new = '// ── AJAX: Subir archivo adjunto a una campaña ──────────────────
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] === "upload_archivo_campana") {
    header("Content-Type: application/json");
    $campana_id_arc = intval($_POST["campana_id"] ?? 0);
    $grupo_id_arc   = trim($_POST["grupo_id"] ?? "");
    if ($campana_id_arc <= 0 || !isset($_FILES["archivo_campana"]) || $_FILES["archivo_campana"]["error"] !== 0) {
        echo json_encode(["success" => false, "error" => "Datos inválidos o archivo no recibido"]);
        exit;
    }
    $f = $_FILES["archivo_campana"];
    $ext = strtolower(pathinfo($f["name"], PATHINFO_EXTENSION));
    $allowed = ["jpg","jpeg","png","gif","webp","pdf","doc","docx","xls","xlsx","ppt","pptx","zip","rar","mp4","mov"];
    if (!in_array($ext, $allowed)) {
        echo json_encode(["success" => false, "error" => "Tipo de archivo no permitido"]);
        exit;
    }
    $dir = "uploads/campana_archivos/";
    if (!file_exists($dir)) mkdir($dir, 0777, true);
    $nombre_guardado = time() . "_" . uniqid() . "." . $ext;
    $ruta = $dir . $nombre_guardado;
    if (!move_uploaded_file($f["tmp_name"], $ruta)) {
        echo json_encode(["success" => false, "error" => "Error al mover archivo"]);
        exit;
    }
    $stmt_a = $conexion->prepare("INSERT INTO campana_archivos (campana_id, grupo_id, nombre_original, nombre_archivo, ruta_archivo, tipo_archivo, tamanio_archivo) VALUES (?,?,?,?,?,?,?)");
    $gnull = $grupo_id_arc ?: null;
    $stmt_a->bind_param("isssssi", $campana_id_arc, $gnull, $f["name"], $nombre_guardado, $ruta, $f["type"], $f["size"]);
    if ($stmt_a->execute()) {
        echo json_encode(["success" => true, "id" => $conexion->insert_id, "nombre" => $f["name"], "ruta" => $ruta]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt_a->error]);
    }
    $stmt_a->close();
    exit;
}

// ── AJAX: Obtener archivos de una campaña ────────────────────────
if (isset($_POST["action"]) && $_POST["action"] === "get_archivos_campana") {
    header("Content-Type: application/json");
    $campana_id_arc = intval($_POST["campana_id"] ?? 0);
    $grupo_id_arc   = trim($_POST["grupo_id"] ?? "");
    $archivos_out = [];
    if ($campana_id_arc > 0) {
        $where_arc = $grupo_id_arc
            ? "grupo_id = \'" . $conexion->real_escape_string($grupo_id_arc) . "\'"
            : "campana_id = $campana_id_arc";
        $res_arc = $conexion->query("SELECT * FROM campana_archivos WHERE $where_arc ORDER BY fecha_subida DESC");
        while ($ra = $res_arc->fetch_assoc()) $archivos_out[] = $ra;
    }
    echo json_encode(["success" => true, "archivos" => $archivos_out]);
    exit;
}

// ── AJAX: Eliminar archivo de campaña ───────────────────────────
if (isset($_POST["action"]) && $_POST["action"] === "eliminar_archivo_campana") {
    header("Content-Type: application/json");
    $arc_id = intval($_POST["archivo_id"] ?? 0);
    $stmt_del = $conexion->prepare("SELECT ruta_archivo FROM campana_archivos WHERE id = ?");
    $stmt_del->bind_param("i", $arc_id);
    $stmt_del->execute();
    $row_del = $stmt_del->get_result()->fetch_assoc();
    $stmt_del->close();
    if ($row_del) {
        if (file_exists($row_del["ruta_archivo"])) @unlink($row_del["ruta_archivo"]);
        $conexion->query("DELETE FROM campana_archivos WHERE id = $arc_id");
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false]);
    }
    exit;
}

// Procesador de subida de parrilla de contenidos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES[\'archivos_parrilla\'])) {';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 4. Agregar grupo_id en INSERT de campaña (guardar multi-proyecto)
// ═══════════════════════════════════════════════════════════════════
$old = '    $num_proyectos      = count($proyectos_sel);
    $costo_por_proyecto = $num_proyectos > 1
        ? round($costo_publicacion / $num_proyectos, 2)
        : $costo_publicacion;

    foreach ($proyectos_sel as $proyecto_key) {
        $proyecto = mysqli_real_escape_string($conexion, $proyecto_key);

        $stmt = $conexion->prepare("INSERT INTO campanas (fecha, hora, proyecto, red_social, tipo_anuncio, tipo_marketing, duracion_anuncio, asesor, responsable, condicion, objetivo, costo_publicacion, cantidad_alcanzada, clientes, sincronizado_egreso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("ssssssississsi", $fecha, $hora, $proyecto, $red_social, $tipo_anuncio, $tipo_marketing, $duracion_anuncio, $asesor, $responsable, $condicion, $objetivo, $costo_por_proyecto, $cantidad_alcanzada, $clientes);';

$new = '    $num_proyectos      = count($proyectos_sel);
    $costo_por_proyecto = $num_proyectos > 1
        ? round($costo_publicacion / $num_proyectos, 2)
        : $costo_publicacion;
    // grupo_id compartido para todas las campañas de esta creación conjunta
    $grupo_id_batch = $num_proyectos > 1 ? uniqid("grp_", true) : null;

    foreach ($proyectos_sel as $proyecto_key) {
        $proyecto = mysqli_real_escape_string($conexion, $proyecto_key);

        $stmt = $conexion->prepare("INSERT INTO campanas (fecha, hora, proyecto, red_social, tipo_anuncio, tipo_marketing, duracion_anuncio, asesor, responsable, condicion, objetivo, costo_publicacion, cantidad_alcanzada, clientes, sincronizado_egreso, grupo_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)");
        $stmt->bind_param("ssssssississsis", $fecha, $hora, $proyecto, $red_social, $tipo_anuncio, $tipo_marketing, $duracion_anuncio, $asesor, $responsable, $condicion, $objetivo, $costo_por_proyecto, $cantidad_alcanzada, $clientes, $grupo_id_batch);';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 5. Reemplazar handler completar_campana con lógica de grupo + archivos
// ═══════════════════════════════════════════════════════════════════
$old = '// ===== ETAPA 2: COMPLETAR CAMPAÑA (después de ejecutarla) =====
if (isset($_POST[\'action\']) && $_POST[\'action\'] === \'completar_campana\') {
    header(\'Content-Type: application/json\');
    $campana_id         = intval($_POST[\'campana_id\']);
    $condicion          = mysqli_real_escape_string($conexion, $_POST[\'condicion\']);
    $monto_real         = floatval($_POST[\'monto_real\']);
    $cantidad_alcanzada = intval($_POST[\'cantidad_alcanzada\']);
    $clientes           = intval($_POST[\'clientes\']);

    $stmt_upd = $conexion->prepare("UPDATE campanas SET condicion=?, costo_publicacion=?, cantidad_alcanzada=?, clientes=? WHERE id=?");
    $stmt_upd->bind_param("sdiis", $condicion, $monto_real, $cantidad_alcanzada, $clientes, $campana_id);
    $ok = $stmt_upd->execute();
    $stmt_upd->close();

    $sincronizado = false;
    if ($ok && $condicion === \'EJECUTADO\' && $monto_real > 0) {
        $campana_data = $conexion->query("SELECT * FROM campanas WHERE id=$campana_id")->fetch_assoc();
        if ($campana_data && !$campana_data[\'sincronizado_egreso\']) {
            $descripcion_egreso = "Campaña ejecutada - {$campana_data[\'red_social\']} ({$campana_data[\'tipo_anuncio\']}) - {$campana_data[\'objetivo\']} - ID: $campana_id";
            $egreso_registrado = registrarEgresoEnProyecto($campana_data[\'proyecto\'], $campana_data[\'fecha\'], $monto_real, $descripcion_egreso, $campana_id);
            if ($egreso_registrado) {
                $conexion->query("UPDATE campanas SET sincronizado_egreso=1 WHERE id=$campana_id");
                $sincronizado = true;
            }
        }
    }

    echo json_encode([\'success\' => $ok, \'sincronizado\' => $sincronizado]);
    exit;
}';

$new = '// ── Función: sincronizar archivos de campaña a egreso en proyecto ──
function sincronizarArchivosACampana($conexion_main, $campana_id, $grupo_id, $egreso_id_proyecto, $proyectos_config, $proyecto_key) {
    $where = $grupo_id
        ? "grupo_id = \'" . $conexion_main->real_escape_string($grupo_id) . "\'"
        : "campana_id = $campana_id";
    $res = $conexion_main->query("SELECT * FROM campana_archivos WHERE $where");
    if (!$res || $res->num_rows == 0) return;
    if (!isset($proyectos_config[$proyecto_key])) return;
    $cfg = $proyectos_config[$proyecto_key];
    $cx = new mysqli($cfg["servername"], $cfg["username"], $cfg["password"], $cfg["dbname"]);
    if ($cx->connect_error) return;
    $cx->set_charset("utf8");
    // Crear tabla archivo_egresos si no existe
    $cx->query("CREATE TABLE IF NOT EXISTS archivo_egresos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        egreso_id INT NOT NULL,
        nombre_archivo VARCHAR(255) NOT NULL,
        nombre_original VARCHAR(255) NOT NULL,
        ruta_archivo TEXT NOT NULL,
        tipo_archivo VARCHAR(100),
        tamaño_archivo INT,
        fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_egreso (egreso_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    while ($arc = $res->fetch_assoc()) {
        $stmt_arc = $cx->prepare("INSERT IGNORE INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?,?,?,?,?,?)");
        $stmt_arc->bind_param("issssi", $egreso_id_proyecto, $arc["nombre_archivo"], $arc["nombre_original"], $arc["ruta_archivo"], $arc["tipo_archivo"], $arc["tamanio_archivo"]);
        $stmt_arc->execute();
        $stmt_arc->close();
    }
    $cx->close();
}

// ===== ETAPA 2: COMPLETAR CAMPAÑA (después de ejecutarla) =====
if (isset($_POST[\'action\']) && $_POST[\'action\'] === \'completar_campana\') {
    header(\'Content-Type: application/json\');
    $campana_id         = intval($_POST[\'campana_id\']);
    $condicion          = mysqli_real_escape_string($conexion, $_POST[\'condicion\']);
    $monto_real         = floatval($_POST[\'monto_real\']);
    $cantidad_alcanzada = intval($_POST[\'cantidad_alcanzada\']);
    $clientes           = intval($_POST[\'clientes\']);
    $completar_grupo    = intval($_POST[\'completar_grupo\'] ?? 0);

    // Obtener campaña principal + grupo_id
    $campana_data = $conexion->query("SELECT * FROM campanas WHERE id=$campana_id")->fetch_assoc();
    $grupo_id_comp = $campana_data[\'grupo_id\'] ?? null;

    // IDs a actualizar: solo esta campaña O todo el grupo
    $ids_a_completar = [$campana_id];
    if ($completar_grupo && $grupo_id_comp) {
        $res_grp = $conexion->query("SELECT id, proyecto FROM campanas WHERE grupo_id=\'" . $conexion->real_escape_string($grupo_id_comp) . "\'");
        $ids_a_completar = [];
        while ($rg = $res_grp->fetch_assoc()) $ids_a_completar[] = $rg[\'id\'];
    }

    $ok = true; $sincronizado = false; $sincronizadas = 0;

    foreach ($ids_a_completar as $cid) {
        $cd = $conexion->query("SELECT * FROM campanas WHERE id=$cid")->fetch_assoc();
        if (!$cd) continue;

        // Calcular monto proporcional si hay varios en el grupo
        $monto_este = $monto_real;
        if ($completar_grupo && count($ids_a_completar) > 1) {
            $monto_este = round($monto_real / count($ids_a_completar), 2);
        }

        $s = $conexion->prepare("UPDATE campanas SET condicion=?, costo_publicacion=?, cantidad_alcanzada=?, clientes=? WHERE id=?");
        $s->bind_param("sdiis", $condicion, $monto_este, $cantidad_alcanzada, $clientes, $cid);
        if (!$s->execute()) $ok = false;
        $s->close();

        // Sincronizar egreso si EJECUTADO y no sincronizado aún
        if ($ok && $condicion === \'EJECUTADO\' && $monto_este > 0 && !$cd[\'sincronizado_egreso\']) {
            $desc_egreso = "Campaña ejecutada - {$cd[\'red_social\']} ({$cd[\'tipo_anuncio\']}) - {$cd[\'objetivo\']} - ID: $cid";
            $egreso_id_proy = registrarEgresoEnProyecto($cd[\'proyecto\'], $cd[\'fecha\'], $monto_este, $desc_egreso, $cid);
            if ($egreso_id_proy) {
                $conexion->query("UPDATE campanas SET sincronizado_egreso=1 WHERE id=$cid");
                $sincronizado = true; $sincronizadas++;
                // Vincular archivos de campaña al egreso del proyecto
                sincronizarArchivosACampana($conexion, $cid, $cd[\'grupo_id\'], $egreso_id_proy, $proyectos_config, $cd[\'proyecto\']);
            }
        }
    }

    echo json_encode([\'success\' => $ok, \'sincronizado\' => $sincronizado, \'sincronizadas\' => $sincronizadas, \'total_grupo\' => count($ids_a_completar)]);
    exit;
}';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 6. BARRA FLOTANTE — CSS (insertar antes de </style>)
// ═══════════════════════════════════════════════════════════════════
$floatCSS = '
        /* ── Barra Flotante ──────────────────────────────────────────── */
        #barraFlotante {
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 8000;
            background: linear-gradient(135deg, #1a0030 0%, #2d0050 60%, #E91E8C 100%);
            color: #fff;
            padding: 0;
            box-shadow: 0 4px 20px rgba(233,30,140,0.45);
            transform: translateY(-100%);
            transition: transform 0.35s cubic-bezier(0.4,0,0.2,1);
            font-family: "Segoe UI", sans-serif;
        }
        #barraFlotante.visible { transform: translateY(0); }
        .bf-inner {
            display: flex; align-items: center; gap: 0;
            max-width: 1400px; margin: 0 auto; padding: 0 20px;
            overflow-x: auto; -webkit-overflow-scrolling: touch;
        }
        .bf-brand {
            font-weight: 800; font-size: .95rem; letter-spacing: 1px;
            padding: 10px 18px 10px 0; border-right: 1px solid rgba(255,255,255,.2);
            white-space: nowrap; flex-shrink: 0;
        }
        .bf-stat {
            display: flex; flex-direction: column; align-items: center;
            padding: 8px 18px; border-right: 1px solid rgba(255,255,255,.15);
            min-width: 100px; flex-shrink: 0; cursor: default;
        }
        .bf-stat:last-child { border-right: none; }
        .bf-stat-val { font-size: 1.05rem; font-weight: 700; white-space: nowrap; }
        .bf-stat-lbl { font-size: .68rem; opacity: .75; text-transform: uppercase; letter-spacing: .6px; margin-top: 1px; }
        .bf-pill {
            display: inline-block; padding: 2px 10px; border-radius: 20px;
            font-size: .72rem; font-weight: 700;
        }
        .bf-pill.ej  { background: rgba(40,167,69,.3); color: #7dffb3; }
        .bf-pill.pen { background: rgba(255,193,7,.25); color: #ffe083; }
        .bf-pill.can { background: rgba(220,53,69,.25); color: #ffb3bc; }
        .bf-actions { margin-left: auto; display: flex; gap: 8px; flex-shrink: 0; padding-left: 16px; }
        .bf-btn {
            background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.3);
            color: #fff; border-radius: 8px; padding: 6px 14px; font-size: .78rem;
            cursor: pointer; font-weight: 600; white-space: nowrap; transition: .2s;
        }
        .bf-btn:hover { background: rgba(255,255,255,.25); }
        body.bf-shown { padding-top: 44px; }
        /* ─────────────────────────────────────────────────────────────── */
';

$c = str_replace('    </style>
</head>', $floatCSS . '    </style>
</head>', $c);

// ═══════════════════════════════════════════════════════════════════
// 7. BARRA FLOTANTE — HTML (insertar tras <body>)
// ═══════════════════════════════════════════════════════════════════
$floatHTML = '
<!-- ══ Barra Flotante ══════════════════════════════════════════ -->
<div id="barraFlotante">
    <div class="bf-inner">
        <div class="bf-brand">📊 Marketing</div>
        <div class="bf-stat">
            <span class="bf-stat-val" id="bf_costo">S/. 0.00</span>
            <span class="bf-stat-lbl">Monto Total</span>
        </div>
        <div class="bf-stat">
            <span class="bf-stat-val" id="bf_campanas">0</span>
            <span class="bf-stat-lbl">Campañas</span>
        </div>
        <div class="bf-stat">
            <span class="bf-stat-val" id="bf_proyectos">0</span>
            <span class="bf-stat-lbl">Proyectos</span>
        </div>
        <div class="bf-stat">
            <span class="bf-stat-val">
                <span class="bf-pill ej" id="bf_ej">0 Ejec.</span>
                <span class="bf-pill pen" id="bf_pen">0 Pend.</span>
                <span class="bf-pill can" id="bf_can">0 Canc.</span>
            </span>
            <span class="bf-stat-lbl">Estado</span>
        </div>
        <div class="bf-stat">
            <span class="bf-stat-val" id="bf_sinc">0</span>
            <span class="bf-stat-lbl">Sincronizadas</span>
        </div>
        <div class="bf-stat">
            <span class="bf-stat-val" id="bf_leads">0</span>
            <span class="bf-stat-lbl">Leads</span>
        </div>
        <div class="bf-actions">
            <button class="bf-btn" onclick="scrollToTop()">⬆ Inicio</button>
            <button class="bf-btn" onclick="document.querySelector(\'[onclick*=tab2]\')?.click()">📋 Lista</button>
        </div>
    </div>
</div>
';

$c = str_replace('<body>
    <div class="container">', '<body>
' . $floatHTML . '
    <div class="container">', $c);

// ═══════════════════════════════════════════════════════════════════
// 8. Modal: agregar sección de grupo + archivos adjuntos
// ═══════════════════════════════════════════════════════════════════
$old = '        <form id="formCompletar" onsubmit="guardarCompletarCampana(event)">
            <input type="hidden" id="campana_id_completar" name="campana_id">
            <input type="hidden" name="action" value="completar_campana">';

$new = '        <form id="formCompletar" onsubmit="guardarCompletarCampana(event)">
            <input type="hidden" id="campana_id_completar" name="campana_id">
            <input type="hidden" id="grupo_id_completar" name="grupo_id" value="">
            <input type="hidden" name="action" value="completar_campana">

            <!-- Grupo aviso -->
            <div id="grupoInfo" style="display:none; background:linear-gradient(135deg,rgba(233,30,140,.08),transparent); border:1px solid rgba(233,30,140,.3); padding:10px 14px; border-radius:8px; margin-bottom:14px; font-size:.88rem;">
                <strong style="color:#E91E8C;">🔗 Campaña en grupo:</strong>
                <span id="grupoDetalle"></span><br>
                <label style="display:flex;align-items:center;gap:8px;margin-top:8px;cursor:pointer;">
                    <input type="checkbox" id="chkCompletarGrupo" name="completar_grupo" value="1" style="width:16px;height:16px;">
                    <span>Completar <strong>todo el grupo</strong> automáticamente (monto se divide entre proyectos)</span>
                </label>
            </div>';

$c = str_replace($old, $new, $c);

// ─── Agregar sección de archivos adjuntos antes de los botones del modal
$old = '            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="cerrarModalCompletar()" style="padding:10px 20px; background:#6c757d; color:#fff; border:none; border-radius:8px; cursor:pointer;">Cancelar</button>
                <button type="submit" style="padding:10px 25px; background:#E91E8C; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:600;">💾 Guardar y Sincronizar</button>
            </div>
        </form>
    </div>
</div>';

$new = '            <!-- Archivos adjuntos -->
            <div style="margin-bottom:16px;">
                <label style="font-weight:600; display:block; margin-bottom:8px;">📎 Archivos Adjuntos <small style="color:#888;font-weight:400;">(se sincronizan con el egreso)</small></label>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <input type="file" id="archivoAdjunto" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.mp4,.mov"
                           style="flex:1;min-width:0;font-size:.82rem;" onchange="subirArchivosCampana()">
                    <button type="button" onclick="subirArchivosCampana()" style="background:#E91E8C;color:#fff;border:none;padding:8px 14px;border-radius:8px;cursor:pointer;font-size:.82rem;white-space:nowrap;">📤 Subir</button>
                </div>
                <div id="listaArchivosCampana" style="margin-top:10px;max-height:140px;overflow-y:auto;"></div>
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="cerrarModalCompletar()" style="padding:10px 20px; background:#6c757d; color:#fff; border:none; border-radius:8px; cursor:pointer;">Cancelar</button>
                <button type="submit" style="padding:10px 25px; background:#E91E8C; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:600;">💾 Guardar y Sincronizar</button>
            </div>
        </form>
    </div>
</div>';

$c = str_replace($old, $new, $c);

// ═══════════════════════════════════════════════════════════════════
// 9. JS: barra flotante + grupo + archivos (reemplazar bloque <script>)
// ═══════════════════════════════════════════════════════════════════
$old = '<script>
function abrirModalCompletar(data) {
    document.getElementById(\'campana_id_completar\').value = data.id;
    document.getElementById(\'monto_real_completar\').value = data.costo_publicacion;
    document.getElementById(\'alcance_completar\').value = data.cantidad_alcanzada;
    document.getElementById(\'leads_completar\').value = data.clientes;
    document.getElementById(\'condicion_completar\').value = data.condicion || \'PENDIENTE\';
    document.getElementById(\'infoCampana\').innerHTML =
        \'<strong>\' + data.proyecto.toUpperCase() + \'</strong> &bull; \' + data.red_social + \' &bull; \' + data.objetivo +
        \'<br><small style="color:#666;">Presupuesto estimado: S/. \' + parseFloat(data.costo_publicacion).toFixed(2) + \'</small>\';
    document.getElementById(\'modalCompletar\').style.display = \'block\';
    actualizarAvisoSync();
}
function cerrarModalCompletar() {
    document.getElementById(\'modalCompletar\').style.display = \'none\';
}
function actualizarAvisoSync() {
    const cond = document.getElementById(\'condicion_completar\').value;
    document.getElementById(\'avisoSync\').style.display = cond === \'EJECUTADO\' ? \'block\' : \'none\';
}
document.getElementById(\'condicion_completar\').addEventListener(\'change\', actualizarAvisoSync);

function guardarCompletarCampana(e) {
    e.preventDefault();
    const form = document.getElementById(\'formCompletar\');
    const data = new FormData(form);
    fetch(\'\', { method: \'POST\', body: data })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                cerrarModalCompletar();
                let msg = \'✅ Campaña actualizada exitosamente.\';
                if (res.sincronizado) msg += \' Monto sincronizado con egresos del proyecto.\';
                alert(msg);
                location.reload();
            } else {
                alert(\'❌ Error al guardar los datos.\');
            }
        });
}
</script>';

$newJS = '<script>
// ══ Barra Flotante ══════════════════════════════════════════════
(function() {
    var bf = null, lastY = 0, shown = false;
    function fmtBF(n) {
        if (isNaN(n) || !n) return "0.00";
        return parseFloat(n).toLocaleString("en-US", {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function actualizarBarra() {
        var rows = document.querySelectorAll("#tablaCampanas tbody tr:not([style*=\'display: none\'])");
        var total=0, camps=0, proy=new Set(), ej=0, pen=0, can=0, sinc=0, leads=0;
        rows.forEach(function(r) {
            var cds = r.querySelectorAll("td");
            if (cds.length < 2) return;
            camps++;
            // Costo: columna índice 11 (S/. X)
            var costoTxt = (cds[11]||cds[cds.length-5]||{innerText:""}).innerText.replace(/[S\/.,\s]/g,"").replace(/,/g,"");
            total += parseFloat(cds[11] ? cds[11].innerText.replace(/[^0-9.]/g,"") : 0) || 0;
            // Proyecto
            var proyTxt = (cds[2]||{innerText:""}).innerText.trim();
            if (proyTxt) proy.add(proyTxt);
            // Condición
            var condTxt = (cds[10]||{innerText:""}).innerText.trim().toUpperCase();
            if (condTxt.includes("EJECUTADO")) ej++;
            else if (condTxt.includes("PENDIENTE")) pen++;
            else if (condTxt.includes("CANCELADO")) can++;
            // Sync: columna 14
            var syncTxt = (cds[14]||{innerText:""}).innerText.trim();
            if (syncTxt === "Sí" || syncTxt === "Si") sinc++;
            // Leads: columna 13
            leads += parseInt((cds[13]||{innerText:"0"}).innerText) || 0;
        });
        if (bf) {
            document.getElementById("bf_costo").textContent = "S/. " + fmtBF(total);
            document.getElementById("bf_campanas").textContent = camps;
            document.getElementById("bf_proyectos").textContent = proy.size;
            document.getElementById("bf_ej").textContent = ej + " Ejec.";
            document.getElementById("bf_pen").textContent = pen + " Pend.";
            document.getElementById("bf_can").textContent = can + " Canc.";
            document.getElementById("bf_sinc").textContent = sinc;
            document.getElementById("bf_leads").textContent = leads;
        }
    }
    function onScroll() {
        if (!bf) { bf = document.getElementById("barraFlotante"); if (!bf) return; }
        var y = window.scrollY || document.documentElement.scrollTop;
        var show = y > 180;
        if (show !== shown) {
            shown = show;
            bf.classList.toggle("visible", show);
            document.body.classList.toggle("bf-shown", show);
        }
        lastY = y;
    }
    window.addEventListener("scroll", onScroll, {passive:true});
    window.addEventListener("load", function() {
        bf = document.getElementById("barraFlotante");
        actualizarBarra();
        // Re-calcular al cambiar filtros de tabla
        document.querySelectorAll("#filtroProyecto,#filtroCondicion,#filtroSincronizacion,#filtroResponsable,#searchBox").forEach(function(el){
            el.addEventListener("change", function(){setTimeout(actualizarBarra,100);});
            el.addEventListener("keyup", function(){setTimeout(actualizarBarra,300);});
        });
    });
    window.actualizarBarraFlotante = actualizarBarra;
})();

function scrollToTop() { window.scrollTo({top:0, behavior:"smooth"}); }

// ══ Modal Completar ══════════════════════════════════════════════
function abrirModalCompletar(data) {
    document.getElementById("campana_id_completar").value = data.id;
    document.getElementById("grupo_id_completar").value = data.grupo_id || "";
    document.getElementById("monto_real_completar").value = data.costo_publicacion;
    document.getElementById("alcance_completar").value = data.cantidad_alcanzada;
    document.getElementById("leads_completar").value = data.clientes;
    document.getElementById("condicion_completar").value = data.condicion || "PENDIENTE";
    document.getElementById("infoCampana").innerHTML =
        "<strong>" + data.proyecto.toUpperCase() + "</strong> &bull; " + data.red_social + " &bull; " + data.objetivo +
        "<br><small style=\"color:#666;\">Presupuesto estimado: S/. " + parseFloat(data.costo_publicacion).toFixed(2) + "</small>";

    // Info de grupo
    var grupoDiv = document.getElementById("grupoInfo");
    var chkGrp = document.getElementById("chkCompletarGrupo");
    chkGrp.checked = false;
    if (data.grupo_id) {
        document.getElementById("grupoDetalle").innerHTML =
            " esta campaña pertenece a un <strong>grupo multi-proyecto</strong>.";
        grupoDiv.style.display = "block";
    } else {
        grupoDiv.style.display = "none";
    }

    document.getElementById("modalCompletar").style.display = "block";
    actualizarAvisoSync();
    cargarArchivosCampana(data.id, data.grupo_id || "");
}

function cerrarModalCompletar() {
    document.getElementById("modalCompletar").style.display = "none";
}

function actualizarAvisoSync() {
    var cond = document.getElementById("condicion_completar").value;
    document.getElementById("avisoSync").style.display = cond === "EJECUTADO" ? "block" : "none";
}
document.getElementById("condicion_completar").addEventListener("change", actualizarAvisoSync);

function guardarCompletarCampana(e) {
    e.preventDefault();
    var form = document.getElementById("formCompletar");
    var data = new FormData(form);
    // completar_grupo checkbox
    var chk = document.getElementById("chkCompletarGrupo");
    if (!chk.checked) data.set("completar_grupo", "0");
    fetch("", { method: "POST", body: data })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success) {
                cerrarModalCompletar();
                var msg = "✅ Campaña actualizada exitosamente.";
                if (res.sincronizado) msg += " Monto sincronizado con egresos del proyecto.";
                if (res.total_grupo > 1 && res.sincronizadas > 0)
                    msg += " (" + res.sincronizadas + " de " + res.total_grupo + " proyectos del grupo sincronizados)";
                alert(msg);
                location.reload();
            } else {
                alert("❌ Error al guardar los datos.");
            }
        });
}

// ══ Archivos adjuntos en campaña ════════════════════════════════
function cargarArchivosCampana(campanaId, grupoId) {
    var lista = document.getElementById("listaArchivosCampana");
    lista.innerHTML = "<small style=\"color:#888;\">Cargando archivos...</small>";
    var fd = new FormData();
    fd.append("action", "get_archivos_campana");
    fd.append("campana_id", campanaId);
    fd.append("grupo_id", grupoId);
    fetch("", {method:"POST", body:fd})
        .then(function(r){return r.json();})
        .then(function(res){
            if (!res.success || res.archivos.length === 0) {
                lista.innerHTML = "<small style=\"color:#aaa;\">Sin archivos adjuntos.</small>";
                return;
            }
            lista.innerHTML = res.archivos.map(function(a){
                var ext = a.nombre_original.split(".").pop().toLowerCase();
                var icon = ["jpg","jpeg","png","gif","webp"].includes(ext) ? "🖼️" :
                           ext==="pdf" ? "📄" : ["zip","rar"].includes(ext) ? "🗜️" : "📎";
                return "<div style=\"display:flex;align-items:center;gap:8px;padding:5px 8px;background:#f8f9fa;border-radius:6px;margin-bottom:4px;font-size:.82rem;\">" +
                    icon + " <a href=\"" + a.ruta_archivo + "\" target=\"_blank\" style=\"flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#E91E8C;text-decoration:none;\">" + a.nombre_original + "</a>" +
                    "<button onclick=\"eliminarArchivoCampana(" + a.id + ",this)\" style=\"background:none;border:none;color:#dc3545;cursor:pointer;font-size:1rem;\" title=\"Eliminar\">🗑️</button>" +
                    "</div>";
            }).join("");
        });
}

function subirArchivosCampana() {
    var input = document.getElementById("archivoAdjunto");
    var campanaId = document.getElementById("campana_id_completar").value;
    var grupoId = document.getElementById("grupo_id_completar").value;
    if (!input.files.length || !campanaId) return;
    var lista = document.getElementById("listaArchivosCampana");
    var uploadedCount = 0;
    var total = input.files.length;
    lista.innerHTML = "<small style=\"color:#888;\">Subiendo " + total + " archivo(s)...</small>";
    Array.from(input.files).forEach(function(file) {
        var fd = new FormData();
        fd.append("action", "upload_archivo_campana");
        fd.append("campana_id", campanaId);
        fd.append("grupo_id", grupoId);
        fd.append("archivo_campana", file);
        fetch("", {method:"POST", body:fd})
            .then(function(r){return r.json();})
            .then(function(res){
                uploadedCount++;
                if (uploadedCount === total) {
                    input.value = "";
                    cargarArchivosCampana(campanaId, grupoId);
                }
            });
    });
}

function eliminarArchivoCampana(archivoId, btn) {
    if (!confirm("¿Eliminar este archivo adjunto?")) return;
    var fd = new FormData();
    fd.append("action", "eliminar_archivo_campana");
    fd.append("archivo_id", archivoId);
    fetch("", {method:"POST", body:fd})
        .then(function(r){return r.json();})
        .then(function(res){
            if (res.success) btn.closest("div").remove();
        });
}
</script>';

$c = str_replace($old, $newJS, $c);

// ═══════════════════════════════════════════════════════════════════
// 10. grupo_id — no action needed: el botón usa json_encode($fila),
//     que incluye automáticamente la columna grupo_id del SELECT.
// ═══════════════════════════════════════════════════════════════════

// ═══════════════════════════════════════════════════════════════════
// Verificar sintaxis y escribir
// ═══════════════════════════════════════════════════════════════════
$tmp = tempnam(sys_get_temp_dir(), 'mkt_');
file_put_contents($tmp, $c);
$check = shell_exec("php -l " . escapeshellarg($tmp) . " 2>&1");
unlink($tmp);

if (strpos($check, 'No syntax errors') === false) {
    echo "❌ ERROR DE SINTAXIS:\n$check\n";
    echo "\nEl archivo original NO fue modificado.\n";
    exit;
}

file_put_contents($path, $c);
echo "✅ marketingpedregal.php actualizado correctamente.\n";
echo "Cambios aplicados:\n";
echo "  1. Columna grupo_id + tabla campana_archivos\n";
echo "  2. registrarEgresoEnProyecto devuelve egreso_id\n";
echo "  3. Handlers: upload/get/eliminar archivo campaña\n";
echo "  4. grupo_id en creación de campañas multi-proyecto\n";
echo "  5. completar_campana: lógica de grupo + sync archivos\n";
echo "  6. Barra flotante CSS\n";
echo "  7. Barra flotante HTML\n";
echo "  8. Modal: sección grupo + archivos adjuntos\n";
echo "  9. JS: barraFlotante + modalCompletar mejorado + archivos\n";
