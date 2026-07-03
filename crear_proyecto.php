<?php
require_once 'verificar_permisos.php';
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: loginguindales.php");
    exit();
}

// ── Solo admin/dueño pueden crear proyectos ─────────────────
$rol = $_SESSION['rol'] ?? '';
if (!in_array($rol, ['admin', 'dueño', 'gerencia', 'administracion'])) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2>Acceso denegado</h2><p>Solo administradores pueden crear proyectos.</p><a href="loginguindales.php">← Volver</a></div>');
}

$msg   = '';
$error = '';
$ok    = false;
$linksGenerados = [];

// ── Archivos template (copiados desde victor) ────────────────
$TEMPLATE_KEY   = 'victor';
$TEMPLATE_FILES = [
    'victorcobranza.php'  => '{KEY}cobranza.php',
    'victorcliente.php'   => '{KEY}cliente.php',
    'victordash.php'      => '{KEY}dash.php',
    'victorlotes.php'     => '{KEY}lotes.php',
    'victoringresos.php'  => '{KEY}ingresos.php',
    'victoregresos.php'   => '{KEY}egresos.php',
    'victordocumento.php' => '{KEY}documento.php',
    'victorflujo_caja.php'=> '{KEY}flujo_caja.php',
    'victorconexion.php'  => '{KEY}conexion.php',
    'docclivictor.php'    => 'doccli{KEY}.php',
];

// ── Transformaciones para el archivo de lotes generado ──────
function transformarLotes($content) {
    // 1. Quitar datos hardcodeados: desde el comentario hasta antes de $conn->close()
    $content = preg_replace(
        '/    \/\/ Si la tabla está vacía, insertar datos iniciales.*?(?=\s+\$conn->close\(\);)/s',
        "\n    // Los lotes se agregan manualmente desde la interfaz",
        $content
    );

    // 2. Agregar handlers AJAX agregar_lote y eliminar_lote
    $handlers  = "        if (\$action === 'agregar_lote') {\n";
    $handlers .= "            \$manzana  = strtoupper(trim(\$_POST['manzana'] ?? ''));\n";
    $handlers .= "            \$lote_num = intval(\$_POST['lote_num'] ?? 0);\n";
    $handlers .= "            \$metraje  = floatval(str_replace(',','.', \$_POST['metraje'] ?? '0'));\n";
    $handlers .= "            \$precio   = floatval(str_replace(',','.', \$_POST['precio_inicial'] ?? '0'));\n";
    $handlers .= "            \$opts     = ['Libre','Reservado','Financiamiento','Vendido'];\n";
    $handlers .= "            \$estado   = in_array(\$_POST['estado'] ?? '', \$opts) ? \$_POST['estado'] : 'Libre';\n";
    $handlers .= "            if (!\$manzana || !\$lote_num) {\n";
    $handlers .= "                echo json_encode(['success'=>false,'mensaje'=>'Manzana y lote son requeridos']);\n";
    $handlers .= "                exit;\n";
    $handlers .= "            }\n";
    $handlers .= "            \$conn = conectarDB();\n";
    $handlers .= "            \$stmt = \$conn->prepare(\"INSERT INTO lotes (manzana,lote,metraje,precio_inicial,estado) VALUES (?,?,?,?,?)\");\n";
    $handlers .= "            \$stmt->bind_param(\"sidds\", \$manzana, \$lote_num, \$metraje, \$precio, \$estado);\n";
    $handlers .= "            \$ok  = \$stmt->execute();\n";
    $handlers .= "            \$nid = \$conn->insert_id;\n";
    $handlers .= "            \$stmt->close(); \$conn->close();\n";
    $handlers .= "            echo json_encode(['success'=>\$ok,'id'=>\$nid,'mensaje'=>\$ok?'Lote agregado':'Error']);\n";
    $handlers .= "            exit;\n";
    $handlers .= "        }\n\n";
    $handlers .= "        if (\$action === 'eliminar_lote') {\n";
    $handlers .= "            \$id = intval(\$_POST['id'] ?? 0);\n";
    $handlers .= "            if (!\$id) { echo json_encode(['success'=>false]); exit; }\n";
    $handlers .= "            \$conn = conectarDB();\n";
    $handlers .= "            \$stmt = \$conn->prepare(\"DELETE FROM lotes WHERE id=?\");\n";
    $handlers .= "            \$stmt->bind_param(\"i\", \$id);\n";
    $handlers .= "            \$ok = \$stmt->execute();\n";
    $handlers .= "            \$stmt->close(); \$conn->close();\n";
    $handlers .= "            echo json_encode(['success'=>\$ok]);\n";
    $handlers .= "            exit;\n";
    $handlers .= "        }\n\n";
    $content = str_replace(
        "        if (\$action === 'obtener_cliente_lote') {",
        $handlers . "        if (\$action === 'obtener_cliente_lote') {",
        $content
    );

    // 3. Botón "Añadir Lote" antes de los filtros
    $btnAnadir  = '<button class="btn btn-sm btn-success" onclick="abrirModalAgregarLote()" ';
    $btnAnadir .= 'style="border-radius:20px;font-weight:600;">';
    $btnAnadir .= '<i class="fas fa-plus me-1"></i> A&ntilde;adir Lote</button>' . "\n    ";
    $content = str_replace(
        '<button class="btn btn-sm btn-filtro btn-outline-secondary" data-filtro="todos">',
        $btnAnadir . '<button class="btn btn-sm btn-filtro btn-outline-secondary" data-filtro="todos">',
        $content
    );

    // 4. Botón eliminar en cada fila (justo antes de los botones de estado)
    $btnEliminar  = "                                                <!-- BOTÓN ELIMINAR -->\n";
    $btnEliminar .= '                                                <button class="btn btn-sm btn-outline-danger btn-status"' . "\n";
    $btnEliminar .= '                                                        onclick="eliminarLote(<?php echo $lote[\'id\']; ?>)"' . "\n";
    $btnEliminar .= '                                                        title="Eliminar lote">' . "\n";
    $btnEliminar .= '                                                    <i class="fas fa-trash"></i>' . "\n";
    $btnEliminar .= '                                                </button>' . "\n\n";
    $content = str_replace(
        '<!-- BOTONES DE ESTADO ORIGINALES -->',
        $btnEliminar . '<!-- BOTONES DE ESTADO ORIGINALES -->',
        $content
    );

    // 5. Modal HTML y JS antes de </body>
    $modal  = "\n<!-- Modal Añadir Lote -->\n";
    $modal .= '<div class="modal fade" id="modalAgregarLote" tabindex="-1">' . "\n";
    $modal .= '  <div class="modal-dialog"><div class="modal-content">' . "\n";
    $modal .= '    <div class="modal-header" style="background:linear-gradient(135deg,#E91E8C,#6B2F8E);color:white;">' . "\n";
    $modal .= '      <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>A&ntilde;adir Nuevo Lote</h5>' . "\n";
    $modal .= '      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>' . "\n";
    $modal .= '    </div>' . "\n";
    $modal .= '    <div class="modal-body">' . "\n";
    $modal .= '      <div class="mb-3"><label class="form-label fw-semibold">Manzana *</label>' . "\n";
    $modal .= '        <input type="text" class="form-control" id="inpManzana" placeholder="Ej: A" maxlength="5"></div>' . "\n";
    $modal .= '      <div class="mb-3"><label class="form-label fw-semibold">N&uacute;mero de Lote *</label>' . "\n";
    $modal .= '        <input type="number" class="form-control" id="inpLote" placeholder="Ej: 1" min="1"></div>' . "\n";
    $modal .= '      <div class="mb-3"><label class="form-label fw-semibold">Metraje (m&sup2;)</label>' . "\n";
    $modal .= '        <input type="number" class="form-control" id="inpMetraje" placeholder="Ej: 90.50" step="0.01" min="0"></div>' . "\n";
    $modal .= '      <div class="mb-3"><label class="form-label fw-semibold">Precio Inicial (S/)</label>' . "\n";
    $modal .= '        <input type="number" class="form-control" id="inpPrecio" placeholder="Ej: 60000.00" step="0.01" min="0"></div>' . "\n";
    $modal .= '      <div class="mb-3"><label class="form-label fw-semibold">Estado</label>' . "\n";
    $modal .= '        <select class="form-select" id="inpEstado">' . "\n";
    $modal .= '          <option value="Libre">Libre</option>' . "\n";
    $modal .= '          <option value="Reservado">Reservado</option>' . "\n";
    $modal .= '          <option value="Financiamiento">Financiamiento</option>' . "\n";
    $modal .= '          <option value="Vendido">Vendido</option>' . "\n";
    $modal .= '        </select></div>' . "\n";
    $modal .= '      <div id="msgAgregarLote" style="display:none;"></div>' . "\n";
    $modal .= '    </div>' . "\n";
    $modal .= '    <div class="modal-footer">' . "\n";
    $modal .= '      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>' . "\n";
    $modal .= '      <button type="button" class="btn btn-success" onclick="guardarNuevoLote()">' . "\n";
    $modal .= '        <i class="fas fa-save me-1"></i>Guardar Lote</button>' . "\n";
    $modal .= '    </div>' . "\n";
    $modal .= '  </div></div>' . "\n";
    $modal .= '</div>' . "\n";

    $js  = '<script>' . "\n";
    $js .= 'function abrirModalAgregarLote(){' . "\n";
    $js .= "  ['inpManzana','inpLote','inpMetraje','inpPrecio'].forEach(id=>document.getElementById(id).value='');\n";
    $js .= "  document.getElementById('inpEstado').value='Libre';\n";
    $js .= "  document.getElementById('msgAgregarLote').style.display='none';\n";
    $js .= "  new bootstrap.Modal(document.getElementById('modalAgregarLote')).show();\n";
    $js .= "}\n";
    $js .= "function guardarNuevoLote(){\n";
    $js .= "  const manzana=document.getElementById('inpManzana').value.trim().toUpperCase();\n";
    $js .= "  const lote=document.getElementById('inpLote').value;\n";
    $js .= "  if(!manzana||!lote){mostrarMsgLote('Manzana y lote son requeridos','danger');return;}\n";
    $js .= "  const fd=new FormData();\n";
    $js .= "  fd.append('action','agregar_lote');fd.append('manzana',manzana);\n";
    $js .= "  fd.append('lote_num',lote);\n";
    $js .= "  fd.append('metraje',document.getElementById('inpMetraje').value||'0');\n";
    $js .= "  fd.append('precio_inicial',document.getElementById('inpPrecio').value||'0');\n";
    $js .= "  fd.append('estado',document.getElementById('inpEstado').value);\n";
    $js .= "  fetch(location.pathname,{method:'POST',body:fd})\n";
    $js .= "  .then(r=>r.json()).then(d=>{\n";
    $js .= "    if(d.success){mostrarMsgLote('Lote agregado correctamente','success');setTimeout(()=>location.reload(),900);}\n";
    $js .= "    else mostrarMsgLote(d.mensaje||'Error','danger');\n";
    $js .= "  }).catch(()=>mostrarMsgLote('Error de conexión','danger'));\n";
    $js .= "}\n";
    $js .= "function mostrarMsgLote(msg,tipo){\n";
    $js .= "  const el=document.getElementById('msgAgregarLote');\n";
    $js .= "  el.innerHTML='<div class=\"alert alert-'+tipo+' mb-0\">'+msg+'</div>';\n";
    $js .= "  el.style.display='';\n";
    $js .= "}\n";
    $js .= "function eliminarLote(id){\n";
    $js .= "  if(!confirm('\\u00bfEliminar este lote?'))return;\n";
    $js .= "  const fd=new FormData();fd.append('action','eliminar_lote');fd.append('id',id);\n";
    $js .= "  fetch(location.pathname,{method:'POST',body:fd})\n";
    $js .= "  .then(r=>r.json()).then(d=>{if(d.success)location.reload();else alert('Error al eliminar');});\n";
    $js .= "}\n";
    $js .= '</script>' . "\n";

    $content = str_replace('</body>', $modal . $js . '</body>', $content);

    return $content;
}

// ── SQL para crear tablas ────────────────────────────────────
function sqlSchema() {
    return "
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni VARCHAR(20) NOT NULL,
    manzana VARCHAR(20) NOT NULL,
    lote VARCHAR(20) NOT NULL,
    precio_lote DECIMAL(10,2) NOT NULL DEFAULT 0,
    cuota_mensual DECIMAL(10,2) DEFAULT 0,
    numero_cuotas INT DEFAULT 0,
    telefono VARCHAR(20),
    direccion VARCHAR(255),
    fecha_registro DATE NOT NULL,
    fecha_limite_pago DATE,
    estado ENUM('financiamiento','reservado','contado','desistido') NOT NULL DEFAULT 'reservado',
    asesor VARCHAR(100) DEFAULT '',
    total_pagado DECIMAL(10,2) DEFAULT 0,
    precio_restante DECIMAL(10,2) DEFAULT 0,
    co_titular_nombres VARCHAR(100),
    co_titular_apellidos VARCHAR(100),
    co_titular_dni VARCHAR(20),
    cliente_lote_id INT DEFAULT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_dni VARCHAR(20) NOT NULL,
    cliente_lote_id INT DEFAULT NULL,
    fecha_pago DATE NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_final DATE NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    estado VARCHAR(50) NOT NULL DEFAULT 'pagado',
    notas TEXT,
    archivo_comprobante VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    es_pago_inicial TINYINT(1) DEFAULT 0,
    es_reserva TINYINT(1) DEFAULT 0,
    INDEX(cliente_dni),
    INDEX(cliente_lote_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cronograma_pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_dni VARCHAR(20) NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    numero_cuota INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    estado VARCHAR(50) DEFAULT 'pendiente',
    cliente_lote_id INT DEFAULT NULL,
    INDEX(cliente_dni),
    INDEX(cliente_lote_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ingresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_dni VARCHAR(20) NOT NULL DEFAULT 'N/A',
    cliente_lote_id INT DEFAULT NULL,
    fecha_ingreso DATE NOT NULL,
    concepto VARCHAR(255) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    notas TEXT,
    pago_id INT DEFAULT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(cliente_dni),
    INDEX(cliente_lote_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS egresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    categoria VARCHAR(100) NOT NULL DEFAULT 'General',
    monto DECIMAL(10,2) NOT NULL,
    descripcion TEXT,
    archivo VARCHAR(255),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS documentos_cliente (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    tipo_documento VARCHAR(100) NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pago_archivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pago_id INT NOT NULL,
    archivo VARCHAR(255) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(pago_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lotes (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    manzana VARCHAR(5) NOT NULL,
    lote INT(11) NOT NULL,
    metraje DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_inicial DECIMAL(10,2) NOT NULL DEFAULT 0,
    estado ENUM('Libre','Reservado','Financiamiento','Vendido') DEFAULT 'Libre',
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS requerimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descripcion TEXT NOT NULL,
    estado VARCHAR(50) DEFAULT 'pendiente',
    prioridad VARCHAR(20) DEFAULT 'normal',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE lotes ADD COLUMN IF NOT EXISTS metraje DECIMAL(10,2) NOT NULL DEFAULT 0;

ALTER TABLE lotes ADD COLUMN IF NOT EXISTS precio_inicial DECIMAL(10,2) NOT NULL DEFAULT 0;

ALTER TABLE clientes ADD COLUMN IF NOT EXISTS cliente_lote_id INT DEFAULT NULL;
";
}

// ── PROCESAR FORMULARIO ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
    $nombre   = trim($_POST['nombre'] ?? '');
    $key      = strtolower(preg_replace('/[^a-z0-9]/i', '', trim($_POST['key'] ?? '')));
    $color    = preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['color'] ?? '') ? $_POST['color'] : '#3498db';
    $db_host  = trim($_POST['db_host'] ?? 'localhost');
    $db_user  = trim($_POST['db_user'] ?? '');
    $db_pass  = $_POST['db_pass'] ?? '';
    $db_name  = trim($_POST['db_name'] ?? '');

    // Validar
    if (!$nombre || !$key || !$db_user || !$db_name) {
        $error = 'Nombre, clave, usuario BD y nombre BD son obligatorios.';
    } elseif (strlen($key) < 2 || strlen($key) > 20) {
        $error = 'La clave debe tener entre 2 y 20 caracteres (solo letras y números).';
    } elseif (file_exists("{$key}cobranza.php")) {
        $error = "Ya existe un proyecto con la clave <strong>$key</strong>.";
    } else {
        // 1. Conectar a la BD
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        if ($conn->connect_error) {
            $error = 'No se pudo conectar a la base de datos: ' . $conn->connect_error .
                     '<br><small>Asegúrate de haber creado la BD en el panel de Hostinger antes de continuar.</small>';
        } else {
            $conn->set_charset('utf8mb4');

            // 2. Crear tablas
            $sqls = array_filter(array_map('trim', explode(';', sqlSchema())));
            $tablaErrors = [];
            foreach ($sqls as $sql) {
                if ($sql && !$conn->query($sql)) {
                    $tablaErrors[] = $conn->error;
                }
            }
            $conn->close();

            if ($tablaErrors) {
                $error = 'Tablas creadas con algunos avisos (puede ser normal): ' . implode(' | ', array_unique($tablaErrors));
            }

            // 3. Generar archivos desde template
            $fileErrors = [];
            foreach ($TEMPLATE_FILES as $src => $dstPattern) {
                $srcPath = __DIR__ . '/' . $src;
                $dstFile = str_replace('{KEY}', $key, $dstPattern);
                $dstPath = __DIR__ . '/' . $dstFile;

                if (!file_exists($srcPath)) {
                    $fileErrors[] = "Template no encontrado: $src";
                    continue;
                }

                $content = file_get_contents($srcPath);

                // ── Reemplazos de credenciales BD ──
                // Usuario/BD (formato u188616411_victor)
                $content = str_replace("u188616411_{$TEMPLATE_KEY}", $db_name, $content);
                // También por si usan la misma string para usuario y nombre de BD
                $content = str_replace("\"Piero2007-\"", '"' . addslashes($db_pass) . '"', $content);
                $content = str_replace("'Piero2007-'",  "'" . addslashes($db_pass) . "'", $content);

                // ── Reemplazos de nombre del proyecto ──
                // Nombre completo (con espacios)
                $content = str_replace('Victor Campos', $nombre, $content);
                $content = str_replace('VICTOR CAMPOS', strtoupper($nombre), $content);
                $content = str_replace('Residencial Victor', 'Residencial ' . $nombre, $content);
                // Clave lowercase
                $content = preg_replace('/\bvictor\b/', $key, $content);
                // Clave uppercase (para títulos)
                $content = preg_replace('/\bVICTOR\b/', strtoupper($key), $content);
                // Variantes compuestas donde \bvictor\b no aplica (sin word boundary)
                $content = str_replace('victorclientes.php', $key . 'cliente.php', $content);
                $content = str_replace('docclivictor',       'doccli' . $key,       $content);
                // Referencias a archivos (victorcobranza.php → nuevacobranza.php, etc.)
                foreach ($TEMPLATE_FILES as $tSrc => $tDst) {
                    $tDstFile = str_replace('{KEY}', $key, $tDst);
                    $content  = str_replace($tSrc, $tDstFile, $content);
                }

                // Transformaciones especiales para el archivo de lotes
                if (strpos($dstFile, 'lotes.php') !== false) {
                    $content = transformarLotes($content);
                }

                if (file_put_contents($dstPath, $content) === false) {
                    $fileErrors[] = "No se pudo escribir: $dstFile";
                } else {
                    $linksGenerados[] = $dstFile;
                }
            }

            // 4. Actualizar _proyectos_config.php
            $configPath = __DIR__ . '/_proyectos_config.php';
            $configContent = file_get_contents($configPath);
            $newEntry = "    '$key' => [\n" .
                        "        'nombre'   => " . var_export($nombre, true) . ",\n" .
                        "        'color'    => " . var_export($color, true) . ",\n" .
                        "        'usuario'  => " . var_export($db_user, true) . ",\n" .
                        "        'password' => " . var_export($db_pass, true) . ",\n" .
                        "        'bd'       => " . var_export($db_name, true) . ",\n" .
                        "        'created'  => " . var_export(date('Y-m-d'), true) . ",\n" .
                        "    ],\n";
            // Insertar antes del cierre del array
            $configContent = str_replace("];\n", $newEntry . "];\n", $configContent);
            file_put_contents($configPath, $configContent);

            if ($fileErrors) {
                $error = implode('<br>', $fileErrors);
            } else {
                $ok  = true;
                $msg = "¡Proyecto <strong>$nombre</strong> creado exitosamente!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Crear Proyecto — Beatriz Campos Inmobiliaria</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root { --pink:#e91e8c; --dark:#2c3e50; }
body { background:linear-gradient(135deg,#e91e8c 0%,#c0156e 100%); min-height:100vh; font-family:'Segoe UI',sans-serif; padding:30px 16px; }
.card-wrap { max-width:680px; margin:0 auto; background:#fff; border-radius:20px; box-shadow:0 12px 40px rgba(0,0,0,.18); overflow:hidden; }
.card-header-custom { background:linear-gradient(135deg,var(--dark) 0%,var(--pink) 100%); color:#fff; padding:28px 32px; }
.card-header-custom h1 { font-size:1.7rem; font-weight:700; margin:0 0 4px; }
.card-header-custom p  { opacity:.85; font-size:.9rem; margin:0; }
.card-body-custom { padding:32px; }
.section-title { font-size:.78rem; text-transform:uppercase; letter-spacing:.8px; color:#888; font-weight:600; margin-bottom:12px; margin-top:22px; }
.form-control:focus, .form-select:focus { border-color:var(--pink); box-shadow:0 0 0 3px rgba(233,30,140,.12); }
.btn-crear { background:linear-gradient(135deg,var(--pink),#c0156e); border:none; color:#fff; padding:14px 32px; font-size:1rem; font-weight:700; border-radius:12px; width:100%; transition:.2s; }
.btn-crear:hover { filter:brightness(1.08); transform:translateY(-2px); }
.preview-key { background:#f8f9fa; border-radius:8px; padding:10px 14px; font-size:.83rem; color:#555; margin-top:6px; }
.preview-key code { color:var(--pink); font-weight:600; }
.file-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:8px; margin-top:14px; }
.file-item { background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:8px 12px; font-size:.82rem; color:#166534; display:flex; align-items:center; gap:6px; }
.note-box { background:#fff8e1; border-left:4px solid #f39c12; border-radius:8px; padding:14px 16px; font-size:.85rem; color:#555; margin-bottom:22px; }
.color-preview { width:36px; height:36px; border-radius:8px; border:2px solid #e0e0e0; display:inline-block; vertical-align:middle; margin-left:10px; transition:.2s; }
</style>
</head>
<body>
<div class="card-wrap">
    <div class="card-header-custom">
        <div class="d-flex align-items-center gap-3">
            <i class="fas fa-plus-circle fa-2x" style="opacity:.9"></i>
            <div>
                <h1>Crear Nuevo Proyecto</h1>
                <p>Genera automáticamente todos los archivos y tablas para un nuevo proyecto inmobiliario.</p>
            </div>
        </div>
    </div>
    <div class="card-body-custom">
        <a href="loginguindales.php" class="btn btn-sm btn-outline-secondary rounded-pill mb-3">
            <i class="fas fa-arrow-left"></i> Volver al Dashboard
        </a>

        <?php if ($ok): ?>
        <!-- ── ÉXITO ── -->
        <div class="alert alert-success rounded-3 mb-3">
            <i class="fas fa-check-circle me-2"></i> <?= $msg ?>
        </div>
        <div class="note-box">
            <strong><i class="fas fa-info-circle me-1"></i> Siguiente paso:</strong><br>
            El proyecto fue registrado. Aparecerá en el menú lateral del Dashboard. Los archivos generados usan <strong>victor</strong> como base — revisa que las contraseñas y referencias sean correctas.
        </div>
        <p class="fw-bold mb-2" style="color:var(--dark)"><i class="fas fa-files me-1" style="color:var(--pink)"></i> Archivos generados (<?= count($linksGenerados) ?>):</p>
        <div class="file-list">
            <?php foreach ($linksGenerados as $f): ?>
            <div class="file-item">
                <i class="fas fa-file-code"></i>
                <a href="<?= htmlspecialchars($f) ?>" target="_blank" style="color:#166534;text-decoration:none;"><?= htmlspecialchars($f) ?></a>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 d-flex gap-2 flex-wrap">
            <a href="loginguindales.php" class="btn btn-primary rounded-pill px-4">
                <i class="fas fa-tachometer-alt"></i> Ir al Dashboard
            </a>
            <a href="crear_proyecto.php" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="fas fa-plus"></i> Crear otro proyecto
            </a>
        </div>

        <?php else: ?>

        <?php if ($error): ?>
        <div class="alert alert-danger rounded-3 mb-3">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?>
        </div>
        <?php endif; ?>

        <div class="note-box">
            <strong><i class="fas fa-lightbulb me-1"></i> Antes de continuar:</strong><br>
            Crea la base de datos en el <strong>panel de Hostinger</strong> primero. PHP no puede crear bases de datos en hosting compartido. Una vez creada la BD y el usuario, completa este formulario.
        </div>

        <form method="POST" id="formCrear">
            <!-- Datos del proyecto -->
            <div class="section-title"><i class="fas fa-building me-1"></i> Datos del Proyecto</div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre del proyecto <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control" placeholder="Ej: Residencial Las Flores"
                       value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                <div class="form-text">Nombre completo como aparecerá en el sistema.</div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Clave interna <span class="text-danger">*</span></label>
                <input type="text" name="key" id="keyInput" class="form-control" placeholder="Ej: flores"
                       value="<?= htmlspecialchars($_POST['key'] ?? '') ?>"
                       pattern="[a-z0-9]+" title="Solo letras minúsculas y números" required
                       oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9]/g,''); actualizarPreview();">
                <div class="form-text">Identificador corto (solo letras/números, sin espacios). Se usará para los nombres de archivo.</div>
                <div class="preview-key" id="previewKey" style="display:none;">
                    Archivos que se crearán: <code id="previewNombre">flores</code>cobranza.php,
                    <code id="previewNombre2">flores</code>cliente.php,
                    <code id="previewNombre3">flores</code>lotes.php ...
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Color del proyecto</label>
                <div class="d-flex align-items-center gap-3">
                    <input type="color" name="color" id="colorInput" value="<?= $_POST['color'] ?? '#3498db' ?>"
                           class="form-control" style="width:60px;height:40px;padding:2px;cursor:pointer;"
                           oninput="document.getElementById('colorPreview').style.background=this.value;">
                    <span class="color-preview" id="colorPreview" style="background:<?= $_POST['color'] ?? '#3498db' ?>"></span>
                    <div class="d-flex gap-2 flex-wrap" style="font-size:.82rem;">
                        <?php
                        $colores = ['#e74c3c','#e67e22','#f1c40f','#27ae60','#1abc9c','#3498db','#9b59b6','#e91e8c','#2c3e50','#16a085'];
                        foreach ($colores as $c): ?>
                        <span onclick="document.getElementById('colorInput').value='<?=$c?>';document.getElementById('colorPreview').style.background='<?=$c?>'"
                              style="width:22px;height:22px;border-radius:50%;background:<?=$c?>;cursor:pointer;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.2);display:inline-block;"></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Base de datos -->
            <div class="section-title" style="margin-top:28px;"><i class="fas fa-database me-1"></i> Credenciales de Base de Datos</div>
            <p class="text-muted" style="font-size:.83rem;">La BD debe existir previamente en Hostinger. Las credenciales se guardarán en los archivos generados.</p>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Host BD</label>
                    <input type="text" name="db_host" class="form-control" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Usuario BD <span class="text-danger">*</span></label>
                    <input type="text" name="db_user" class="form-control" placeholder="u188616411_flores"
                           value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Contraseña BD <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" name="db_pass" id="dbPass" class="form-control" placeholder="••••••••" required>
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="var i=document.getElementById('dbPass');i.type=i.type==='password'?'text':'password'">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre BD <span class="text-danger">*</span></label>
                    <input type="text" name="db_name" class="form-control" placeholder="u188616411_flores"
                           value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" required>
                    <div class="form-text">Generalmente igual al usuario en Hostinger.</div>
                </div>
            </div>

            <!-- Resumen -->
            <div id="resumenCreacion" style="display:none;background:#f8f9fa;border-radius:12px;padding:16px;margin-bottom:20px;">
                <p class="fw-bold mb-2" style="color:var(--dark);"><i class="fas fa-list-check me-1" style="color:var(--pink)"></i> Se creará:</p>
                <ul style="font-size:.85rem;color:#555;margin:0;padding-left:20px;">
                    <li>9 archivos PHP (cobranza, cliente, dash, lotes, ingresos, egresos, documento, flujo_caja, conexion)</li>
                    <li>9 tablas en la BD (clientes, pagos, cronograma_pagos, ingresos, egresos, documentos_cliente, pago_archivos, lotes, requerimientos)</li>
                    <li>Registro en <code>_proyectos_config.php</code></li>
                </ul>
            </div>

            <button type="submit" name="crear" class="btn-crear" onclick="return confirmarCreacion()">
                <i class="fas fa-rocket me-2"></i> Crear Proyecto
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function actualizarPreview() {
    var key = document.getElementById('keyInput').value;
    if (key.length > 0) {
        document.getElementById('previewKey').style.display = '';
        document.getElementById('previewNombre').textContent  = key;
        document.getElementById('previewNombre2').textContent = key;
        document.getElementById('previewNombre3').textContent = key;
        document.getElementById('resumenCreacion').style.display = '';
    } else {
        document.getElementById('previewKey').style.display = 'none';
        document.getElementById('resumenCreacion').style.display = 'none';
    }
}

// Auto-generar key desde nombre
document.querySelector('input[name=nombre]').addEventListener('input', function(){
    var key = this.value.toLowerCase()
        .replace(/á/g,'a').replace(/é/g,'e').replace(/í/g,'i').replace(/ó/g,'o').replace(/ú/g,'u')
        .replace(/ñ/g,'n').replace(/\s+/g,'').replace(/[^a-z0-9]/g,'').substring(0,15);
    document.getElementById('keyInput').value = key;
    actualizarPreview();
});

function confirmarCreacion() {
    var nombre = document.querySelector('input[name=nombre]').value;
    var key    = document.getElementById('keyInput').value;
    if (!nombre || !key) return true;
    return confirm('¿Crear el proyecto "' + nombre + '" con clave "' + key + '"?\n\nEsto generará 9 archivos PHP y creará las tablas en la BD.');
}

// Mostrar preview si ya hay valor (resubmit)
if (document.getElementById('keyInput').value) actualizarPreview();
</script>
</body>
</html>
