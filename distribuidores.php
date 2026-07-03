<?php
require_once 'verificar_permisos.php';
$embedded = isset($_GET['embedded']) && $_GET['embedded'] == '1';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
$servidor = 'localhost';
$usuario = 'u188616411_cajachica';
$password = 'Cajachica#10-';
$bd = 'u188616411_cajachica';

// Crear conexión
$conn = new mysqli($servidor, $usuario, $password, $bd);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4"); // ← Cambiar de "utf8" a "utf8mb4"
// ========== API PARA AUTOCOMPLETADO DE PROVEEDORES ==========
if (isset($_GET['buscar_proveedor'])) {
    header('Content-Type: application/json');
    
    $termino = $conn->real_escape_string($_GET['termino']);
    $tipo = $_GET['tipo']; // 'nombre', 'ruc' o 'id'
    
    if ($tipo == 'nombre') {
        $sql = "SELECT * FROM proveedores WHERE nombre_empresa LIKE '%$termino%' LIMIT 10";
    } elseif ($tipo == 'ruc') {
        $sql = "SELECT * FROM proveedores WHERE ruc LIKE '%$termino%' LIMIT 10";
    } else { // tipo == 'id'
        $sql = "SELECT * FROM proveedores WHERE id = " . intval($termino);
    }
    
    $resultado = $conn->query($sql);
    $proveedores = [];
    
    while ($row = $resultado->fetch_assoc()) {
        $proveedores[] = $row;
    }
    
    echo json_encode($proveedores);
    exit();
}
// ========== CONFIGURACIÓN DE PROYECTOS PARA ESTADÍSTICAS ==========
$proyectos_stats = [
    'apata1' => ['servidor' => 'localhost', 'usuario' => 'u188616411_apata1', 'password' => 'Apata1_Leon', 'bd' => 'u188616411_apata1'],
    'apata2' => ['servidor' => 'localhost', 'usuario' => 'u188616411_apata2', 'password' => 'Apata2_Leon', 'bd' => 'u188616411_apata2'],
    'guindales' => ['servidor' => 'localhost', 'usuario' => 'u188616411_leon', 'password' => 'Le0n2025', 'bd' => 'u188616411_leon_sistema'],
    'orcotuna' => ['servidor' => 'localhost', 'usuario' => 'u188616411_encan_orcotuna', 'password' => 'encanto#1412Orco', 'bd' => 'u188616411_encan_orcotuna'],
    'pilcomayo' => ['servidor' => 'localhost', 'usuario' => 'u188616411_pilcomayo', 'password' => 'P1lC0m4yo_L30n', 'bd' => 'u188616411_pilcomayo'],
    'sicaya' => ['servidor' => 'localhost', 'usuario' => 'u188616411_sicaya', 'password' => 'Sicaya_Leon29', 'bd' => 'u188616411_sicaya'],
    'prueba' => ['servidor' => 'localhost', 'usuario' => 'u188616411_prueba', 'password' => 'AHJB231S-a', 'bd' => 'u188616411_prueba'],
    'pedregal' => ['servidor' => 'localhost', 'usuario' => 'u188616411_pedregal_leon', 'password' => 'Pedr3gal', 'bd' => 'u188616411_pedregal'],
    'lacodiciada' => ['servidor' => 'localhost', 'usuario' => 'u188616411_selva', 'password' => 'Selva_club12', 'bd' => 'u188616411_selva'],
    'lahacienda' => ['servidor' => 'localhost', 'usuario' => 'u188616411_hacienda', 'password' => 'haciendaS_23', 'bd' => 'u188616411_hacienda'],
    'laestancia' => ['servidor' => 'localhost', 'usuario' => 'u188616411_estancia', 'password' => 'Estanci4_proyec@', 'bd' => 'u188616411_estancia'],
    'VillaAlfaro' => ['servidor' => 'localhost', 'usuario' => 'u188616411_villa', 'password' => 'Villa_alfaro19', 'bd' => 'u188616411_villa']
];

// ========== CREAR TABLA DE CATEGORÍAS DINÁMICAS ==========
$sql_categorias = "CREATE TABLE IF NOT EXISTS categorias_proveedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_categoria VARCHAR(100) NOT NULL UNIQUE,
    color VARCHAR(20) DEFAULT '#4ECDC4',
    icon VARCHAR(10) DEFAULT '📋',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_categorias);

$sql_subcategorias = "CREATE TABLE IF NOT EXISTS subcategorias_proveedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT NOT NULL,
    nombre_subcategoria VARCHAR(100) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias_proveedores(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subcat (categoria_id, nombre_subcategoria)
)";
$conn->query($sql_subcategorias);

// Insertar categorías predeterminadas si no existen
$categorias_default = [
    ['Marketing', '#FF6B6B', '📢'],
    ['Administrativo', '#4ECDC4', '💼'],
    ['Ventas', '#45B7D1', '🤝'],
    ['Terreno', '#FFA07A', '🗺️'],
    ['Proyectos', '#98D8C8', '📊'],
    ['Oficina', '#607D8B', '🏢'],
    ['Otros', '#95A5A6', '📋']
];

foreach ($categorias_default as $cat) {
    $conn->query("INSERT IGNORE INTO categorias_proveedores (nombre_categoria, color, icon) VALUES ('$cat[0]', '$cat[1]', '$cat[2]')");
}

// Insertar subcategorías predeterminadas
$subcategorias_default = [
    'Marketing' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
    'Administrativo' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo'],
    'Ventas' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación'],
    'Terreno' => ['Costo de Terreno'],
    'Proyectos' => ['Operativos', 'Pasajes Proyectos'],
    'Oficina' => ['Oficina', 'Planilla'],
    'Otros' => ['Otros']
];

foreach ($subcategorias_default as $cat_nombre => $subcats) {
    $cat_id_result = $conn->query("SELECT id FROM categorias_proveedores WHERE nombre_categoria = '$cat_nombre'");
    if ($cat_id_result && $cat_id_row = $cat_id_result->fetch_assoc()) {
        $cat_id = $cat_id_row['id'];
        foreach ($subcats as $subcat) {
            $conn->query("INSERT IGNORE INTO subcategorias_proveedores (categoria_id, nombre_subcategoria) VALUES ($cat_id, '$subcat')");
        }
    }
}

// ========== PROCESAR AGREGAR NUEVA CATEGORÍA ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_categoria'])) {
    $nueva_categoria = $conn->real_escape_string(trim($_POST['nueva_categoria']));
    $color_categoria = $conn->real_escape_string($_POST['color_categoria']);
    $icon_categoria = $conn->real_escape_string($_POST['icon_categoria']);
    
    $sql = "INSERT INTO categorias_proveedores (nombre_categoria, color, icon) VALUES ('$nueva_categoria', '$color_categoria', '$icon_categoria')";
    if ($conn->query($sql)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode("Categoría '$nueva_categoria' agregada exitosamente") . "&tipo=success");
        exit();
    }
}

// ========== PROCESAR AGREGAR NUEVA SUBCATEGORÍA ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar_subcategoria'])) {
    $categoria_id = intval($_POST['categoria_id_subcat']);
    $nueva_subcategoria = $conn->real_escape_string(trim($_POST['nueva_subcategoria']));
    
    $sql = "INSERT INTO subcategorias_proveedores (categoria_id, nombre_subcategoria) VALUES ($categoria_id, '$nueva_subcategoria')";
    if ($conn->query($sql)) {
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode("Subcategoría '$nueva_subcategoria' agregada exitosamente") . "&tipo=success");
        exit();
    }
}

// Obtener categorías dinámicamente
$categorias = [];
$result_cats = $conn->query("SELECT * FROM categorias_proveedores ORDER BY nombre_categoria");
while ($row = $result_cats->fetch_assoc()) {
    $cat_id = $row['id'];
    $cat_nombre = $row['nombre_categoria'];
    
    // Obtener subcategorías
    $subcats = [];
    $result_subcats = $conn->query("SELECT nombre_subcategoria FROM subcategorias_proveedores WHERE categoria_id = $cat_id ORDER BY nombre_subcategoria");
    while ($subrow = $result_subcats->fetch_assoc()) {
        $subcats[] = $subrow['nombre_subcategoria'];
    }
    
    $categorias[$cat_nombre] = [
        'id' => $cat_id,
        'subcategorias' => $subcats,
        'color' => $row['color'],
        'icon' => $row['icon']
    ];
}

// Carpeta para contratos
$carpeta_contratos = 'contratos_proveedores';
if (!file_exists($carpeta_contratos)) {
    mkdir($carpeta_contratos, 0777, true);
}

// ========== ACTUALIZAR TABLA PROVEEDORES CON NUEVOS CAMPOS ==========
$sql_tabla = "CREATE TABLE IF NOT EXISTS proveedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_empresa VARCHAR(200) NOT NULL,
    ruc VARCHAR(20) NOT NULL,
    persona_contacto VARCHAR(150),
    telefono VARCHAR(20),
    email VARCHAR(100),
    departamento VARCHAR(100),
    provincia VARCHAR(100),
    distrito VARCHAR(100),
    categoria VARCHAR(100),
    subcategoria VARCHAR(100),
    tipo_servicio VARCHAR(100),
    fecha_proximo_pago DATE,
    monto_total DECIMAL(10,2) DEFAULT 0.00,
    monto_pagado DECIMAL(10,2) DEFAULT 0.00,
    monto_pendiente DECIMAL(10,2) DEFAULT 0.00,
    contrato_archivo VARCHAR(255),
    numero_yape_plin VARCHAR(20),
    numero_cuenta_bancaria VARCHAR(50),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql_tabla);

// Agregar columnas de ubicación si no existen
$conn->query("ALTER TABLE proveedores ADD COLUMN IF NOT EXISTS departamento VARCHAR(100)");
$conn->query("ALTER TABLE proveedores ADD COLUMN IF NOT EXISTS provincia VARCHAR(100)");
$conn->query("ALTER TABLE proveedores ADD COLUMN IF NOT EXISTS distrito VARCHAR(100)");

$mensaje = '';
$tipo_mensaje = '';

// ========== PROCESAR FORMULARIO DE AGREGAR PROVEEDOR ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    $nombre_empresa = $conn->real_escape_string($_POST['nombre_empresa']);
    $ruc = $conn->real_escape_string($_POST['ruc']);
    $persona_contacto = $conn->real_escape_string($_POST['persona_contacto']);
    $telefono = $conn->real_escape_string($_POST['telefono']);
    $email = $conn->real_escape_string($_POST['email']);
    $departamento = $conn->real_escape_string($_POST['departamento']);
    $provincia = $conn->real_escape_string($_POST['provincia']);
    $distrito = $conn->real_escape_string($_POST['distrito']);
    $tipo_servicio = $conn->real_escape_string($_POST['tipo_servicio']);
    $fecha_proximo_pago = $conn->real_escape_string($_POST['fecha_proximo_pago']);
    $categoria = $conn->real_escape_string($_POST['categoria']);
    $subcategoria = $conn->real_escape_string($_POST['subcategoria']);
    $numero_yape_plin = $conn->real_escape_string($_POST['numero_yape_plin']);
    $numero_cuenta_bancaria = $conn->real_escape_string($_POST['numero_cuenta_bancaria']);
    $monto_total = floatval($_POST['monto_total']);
    $monto_pagado = floatval($_POST['monto_pagado']);
    $monto_pendiente = $monto_total - $monto_pagado;
    
    // Procesar archivo de contrato
    $contrato_archivo = '';
    if (isset($_FILES['contrato']) && $_FILES['contrato']['error'] == 0) {
        $extension = strtolower(pathinfo($_FILES['contrato']['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = array('pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png');
        
        if (in_array($extension, $extensiones_permitidas)) {
            $nombre_archivo = 'contrato_' . $ruc . '_' . time() . '.' . $extension;
            $ruta_destino = $carpeta_contratos . '/' . $nombre_archivo;
            
            if (move_uploaded_file($_FILES['contrato']['tmp_name'], $ruta_destino)) {
                $contrato_archivo = $nombre_archivo;
            }
        }
    }
    
    $sql = "INSERT INTO proveedores (nombre_empresa, ruc, persona_contacto, telefono, email, departamento, provincia, distrito, categoria, subcategoria, tipo_servicio, fecha_proximo_pago, monto_total, monto_pagado, monto_pendiente, contrato_archivo, numero_yape_plin, numero_cuenta_bancaria) 
           VALUES ('$nombre_empresa', '$ruc', '$persona_contacto', '$telefono', '$email', '$departamento', '$provincia', '$distrito', '$categoria', '$subcategoria', '$tipo_servicio', '$fecha_proximo_pago','$monto_total', '$monto_pagado', '$monto_pendiente', '$contrato_archivo', '$numero_yape_plin', '$numero_cuenta_bancaria')";
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Proveedor agregado exitosamente" . ($contrato_archivo ? " con contrato adjunto" : "");
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje) . "&tipo=success");
        exit();
    } else {
        $mensaje = "Error: " . $conn->error;
        $tipo_mensaje = "error";
    }
}

// Procesar eliminación
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    $resultado = $conn->query("SELECT contrato_archivo FROM proveedores WHERE id = $id");
    if ($resultado && $row = $resultado->fetch_assoc()) {
        if ($row['contrato_archivo'] && file_exists($carpeta_contratos . '/' . $row['contrato_archivo'])) {
            unlink($carpeta_contratos . '/' . $row['contrato_archivo']);
        }
    }
    
    $sql = "DELETE FROM proveedores WHERE id = $id";
    if ($conn->query($sql)) {
        $mensaje = "Proveedor eliminado exitosamente";
        $tipo_mensaje = "success";
    }
    header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje));
    exit();
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar'])) {
    $id = intval($_POST['id']);
    $nombre_empresa = $conn->real_escape_string($_POST['nombre_empresa']);
    $ruc = $conn->real_escape_string($_POST['ruc']);
    $persona_contacto = $conn->real_escape_string($_POST['persona_contacto']);
    $telefono = $conn->real_escape_string($_POST['telefono']);
    $email = $conn->real_escape_string($_POST['email']);
    $departamento = $conn->real_escape_string($_POST['departamento']);
    $provincia = $conn->real_escape_string($_POST['provincia']);
    $distrito = $conn->real_escape_string($_POST['distrito']);
    $tipo_servicio = $conn->real_escape_string($_POST['tipo_servicio']);
    $fecha_proximo_pago = $conn->real_escape_string($_POST['fecha_proximo_pago']);
    $categoria = $conn->real_escape_string($_POST['categoria']);
    $subcategoria = $conn->real_escape_string($_POST['subcategoria']);
    $numero_yape_plin = $conn->real_escape_string($_POST['numero_yape_plin']);
    $numero_cuenta_bancaria = $conn->real_escape_string($_POST['numero_cuenta_bancaria']);
    $monto_total = floatval($_POST['monto_total']);
    $monto_pagado = floatval($_POST['monto_pagado']);
    $monto_pendiente = $monto_total - $monto_pagado;
    
    $contrato_archivo = '';
    $actualizar_contrato = false;
    
    if (isset($_FILES['contrato']) && $_FILES['contrato']['error'] == 0) {
        $extension = strtolower(pathinfo($_FILES['contrato']['name'], PATHINFO_EXTENSION));
        $extensiones_permitidas = array('pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png');
        
        if (in_array($extension, $extensiones_permitidas)) {
            $resultado = $conn->query("SELECT contrato_archivo FROM proveedores WHERE id = $id");
            if ($resultado && $row = $resultado->fetch_assoc()) {
                if ($row['contrato_archivo'] && file_exists($carpeta_contratos . '/' . $row['contrato_archivo'])) {
                    unlink($carpeta_contratos . '/' . $row['contrato_archivo']);
                }
            }
            
            $nombre_archivo = 'contrato_' . $ruc . '_' . time() . '.' . $extension;
            $ruta_destino = $carpeta_contratos . '/' . $nombre_archivo;
            
            if (move_uploaded_file($_FILES['contrato']['tmp_name'], $ruta_destino)) {
                $contrato_archivo = $nombre_archivo;
                $actualizar_contrato = true;
            }
        }
    }
    
    if ($actualizar_contrato) {
        $sql = "UPDATE proveedores SET nombre_empresa='$nombre_empresa', ruc='$ruc', 
        persona_contacto='$persona_contacto', telefono='$telefono', email='$email',
        departamento='$departamento', provincia='$provincia', distrito='$distrito',
        categoria='$categoria', subcategoria='$subcategoria', tipo_servicio='$tipo_servicio', fecha_proximo_pago='$fecha_proximo_pago',
                monto_total='$monto_total', monto_pagado='$monto_pagado', monto_pendiente='$monto_pendiente',
                contrato_archivo='$contrato_archivo', numero_yape_plin='$numero_yape_plin', numero_cuenta_bancaria='$numero_cuenta_bancaria' WHERE id=$id";
    } else {
        $sql = "UPDATE proveedores SET nombre_empresa='$nombre_empresa', ruc='$ruc', 
            persona_contacto='$persona_contacto', telefono='$telefono', email='$email',
            departamento='$departamento', provincia='$provincia', distrito='$distrito',
            categoria='$categoria', subcategoria='$subcategoria', tipo_servicio='$tipo_servicio', fecha_proximo_pago='$fecha_proximo_pago',
                monto_total='$monto_total', monto_pagado='$monto_pagado', monto_pendiente='$monto_pendiente',
                numero_yape_plin='$numero_yape_plin', numero_cuenta_bancaria='$numero_cuenta_bancaria' 
                WHERE id=$id";
    }
    
    if ($conn->query($sql) === TRUE) {
        $mensaje = "Proveedor actualizado exitosamente";
        $tipo_mensaje = "success";
        header("Location: " . $_SERVER['PHP_SELF'] . "?msg=" . urlencode($mensaje) . "&tipo=success");
        exit();
    }
}

// Obtener proveedor para editar
$proveedor_editar = null;
if (isset($_GET['editar'])) {
    $id = intval($_GET['editar']);
    $resultado = $conn->query("SELECT * FROM proveedores WHERE id = $id");
    $proveedor_editar = $resultado->fetch_assoc();
}

// Mensajes de URL
if (isset($_GET['msg'])) {
    $mensaje = $_GET['msg'];
    $tipo_mensaje = isset($_GET['tipo']) ? $_GET['tipo'] : 'success';
}

// ========== FILTROS AVANZADOS ==========
$hoy = date('Y-m-d');
$fecha_alerta = date('Y-m-d', strtotime('+7 days'));

$where_conditions = [];

// Filtro por categoría
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
if (!empty($categoria_filtro)) {
    $categoria_filtro_escaped = $conn->real_escape_string($categoria_filtro);
    $where_conditions[] = "categoria = '$categoria_filtro_escaped'";
}

// Filtro por tiempo
$filtro_tiempo = isset($_GET['filtro_tiempo']) ? $_GET['filtro_tiempo'] : '';
if (!empty($filtro_tiempo)) {
    switch ($filtro_tiempo) {
        case 'hoy':
            $where_conditions[] = "DATE(fecha_registro) = CURDATE()";
            break;
        case 'semana':
            $where_conditions[] = "YEARWEEK(fecha_registro, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'mes':
            $where_conditions[] = "MONTH(fecha_registro) = MONTH(CURDATE()) AND YEAR(fecha_registro) = YEAR(CURDATE())";
            break;
        case 'año':
            $where_conditions[] = "YEAR(fecha_registro) = YEAR(CURDATE())";
            break;
    }
}

$where_clause = '';
if (count($where_conditions) > 0) {
    $where_clause = " WHERE " . implode(" AND ", $where_conditions);
}

$proveedores = $conn->query("SELECT *, 
    CASE 
        WHEN fecha_proximo_pago < '$hoy' THEN 'vencido'
        WHEN fecha_proximo_pago <= '$fecha_alerta' THEN 'proximo'
        ELSE 'normal'
    END as estado_pago
    FROM proveedores $where_clause ORDER BY fecha_proximo_pago ASC");

// Contar alertas y obtener resumen financiero
$alertas_vencidas = $conn->query("SELECT COUNT(*) as total FROM proveedores WHERE fecha_proximo_pago < '$hoy'")->fetch_assoc()['total'];
$alertas_proximas = $conn->query("SELECT COUNT(*) as total FROM proveedores WHERE fecha_proximo_pago >= '$hoy' AND fecha_proximo_pago <= '$fecha_alerta'")->fetch_assoc()['total'];

// Resumen financiero y contratos
$resumen = $conn->query("SELECT 
    SUM(monto_total) as total_general,
    SUM(monto_pagado) as total_pagado,
    SUM(monto_pendiente) as total_pendiente,
    COUNT(*) as total_proveedores,
    SUM(CASE WHEN contrato_archivo IS NOT NULL AND contrato_archivo != '' THEN 1 ELSE 0 END) as total_con_contrato,
    SUM(CASE WHEN numero_yape_plin IS NOT NULL AND numero_yape_plin != '' THEN 1 ELSE 0 END) as total_con_yape_plin,
    SUM(CASE WHEN numero_cuenta_bancaria IS NOT NULL AND numero_cuenta_bancaria != '' THEN 1 ELSE 0 END) as total_con_cuenta
    FROM proveedores")->fetch_assoc();

// ========== OBTENER GASTOS DE EGRESOS POR PROVEEDOR ==========
$gastos_por_proveedor = [];

foreach ($proyectos_stats as $proyecto_key => $proyecto_config) {
    $conn_proyecto = new mysqli(
        $proyecto_config['servidor'],
        $proyecto_config['usuario'],
        $proyecto_config['password'],
        $proyecto_config['bd']
    );
    
    if (!$conn_proyecto->connect_error) {
        $result_column = $conn_proyecto->query("SHOW COLUMNS FROM egresos LIKE 'proveedor_id'");
        
        if ($result_column && $result_column->num_rows > 0) {
            $sql_gastos = "SELECT proveedor_id, SUM(monto) as total_gastado 
                          FROM egresos 
                          WHERE proveedor_id IS NOT NULL 
                          GROUP BY proveedor_id";
            
            $result_gastos = $conn_proyecto->query($sql_gastos);
            
            if ($result_gastos) {
                while ($row = $result_gastos->fetch_assoc()) {
                    $proveedor_id = intval($row['proveedor_id']);
                    $monto = floatval($row['total_gastado']);
                    
                    if (!isset($gastos_por_proveedor[$proveedor_id])) {
                        $gastos_por_proveedor[$proveedor_id] = 0;
                    }
                    $gastos_por_proveedor[$proveedor_id] += $monto;
                }
            }
        }
        $conn_proyecto->close();
    }
}

// Resumen por categorías
$resumen_categorias = [];
foreach ($categorias as $cat => $datos) {
    $resultado = $conn->query("SELECT 
        COUNT(*) as total_proveedores,
        SUM(monto_total) as total,
        SUM(monto_pendiente) as pendiente
        FROM proveedores WHERE categoria = '$cat'");
    $resumen_categorias[$cat] = $resultado->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores - Inmobiliaria Beatriz Campos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        :root {
            --bg-body: #160238;
            --header-bg: #7B2D8B;
            --card-bg: #fff;
            --text-main: #333;
            --text-muted: #64748b;
            --title-color: #4A1A57;
            --success: #10b981;
            --success-light: #ecfdf5;
            --danger: #ef4444;
            --danger-light: #fef2f2;
            --warning: #f59e0b;
            --warning-light: #fffbeb;
            --info: #C2185B;
            --info-light: #fdf2f8;
            --secondary: #6366f1;
            --secondary-light: #eef2ff;
            --border: rgba(123,45,139,.20);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: var(--bg-body);
            padding: 15px;
            font-family: 'Inter', 'Segoe UI', sans-serif;
            color: var(--text-main);
            min-height: 100vh;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* ===== HEADER ===== */
        .page-header {
            background: var(--header-bg);
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 3px 14px rgba(123,45,139,.30);
            border: none;
            margin-bottom: 0;
            flex-wrap: wrap;
        }
        .page-header > div { flex: 1; min-width: 250px; }
        .page-header-title {
            color: #fff;
            font-size: .98rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .page-header-title i { color: #fff; font-size: .98rem; }
        .page-header-eyebrow { display: none; }
        .page-header-desc {
            color: rgba(255,255,255,.85);
            font-size: .72rem;
            margin: 0;
            margin-top: 2px;
        }
        .page-header-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .page-header-back { display: none; }

        /* ===== MENSAJES ===== */
        .mensaje {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 0;
            animation: fadeIn 0.3s ease;
        }
        .mensaje.success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .mensaje.error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* ===== JERARQUÍA ===== */
        .section-eyebrow {
            font-size: .75rem;
            color: #fff;
            font-weight: 700;
            margin: 10px 0 0;
            text-transform: uppercase;
            border: none;
        }
        .section-eyebrow-first { margin-top: 0; }

        /* ===== KPIs ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 8px;
            margin-bottom: 0;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-top: 3px solid var(--header-bg);
            border-left: none;
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0;
            transition: transform 0.15s;
            box-shadow: none;
        }
        .stat-card.danger { border-top-color: var(--danger); }
        .stat-card.warning { border-top-color: var(--warning); }
        .stat-card.success { border-top-color: var(--success); }
        .stat-card.info { border-top-color: #3b82f6; }
        .stat-card.secondary { border-top-color: var(--secondary); }
        
        .stat-icon { display: none; }
        
        .stat-card > div { display: flex; flex-direction: column; }
        .stat-label {
            font-size: .68rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 2px;
            order: 1;
        }
        .stat-value {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--title-color);
            line-height: 1;
            order: 2;
        }
        
        .stat-card.danger .stat-value { color: var(--danger); }
        .stat-card.warning .stat-value { color: var(--warning); }
        .stat-card.success .stat-value { color: var(--success); }
        .stat-card.info .stat-value { color: #3b82f6; }
        .stat-card.secondary .stat-value { color: var(--secondary); }

        .stat-card.is-clickable { cursor: pointer; }
        .stat-card.is-clickable:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        /* ===== EMPTY STATE ===== */
        .empty-state { text-align: center; padding: 20px; color: var(--text-muted); background: var(--card-bg); border-radius: 14px; border: none; box-shadow: 0 4px 24px rgba(0,0,0,.20); }
        .empty-state i { font-size: 2rem; margin-bottom: 10px; display: block; opacity: 0.5; }

        /* ===== CARDS ===== */
        .card, .filtros-container {
            background: var(--card-bg);
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 4px 24px rgba(0,0,0,.20);
            border: none;
            margin-bottom: 0;
        }
        
        .card-title, .filtros-title {
            font-size: .92rem;
            color: var(--title-color);
            font-weight: 700;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: none;
            padding: 0;
        }
        .card-title i, .filtros-title i { color: var(--header-bg); font-size: .92rem; }

        /* ===== FORMS ===== */
        .form-row, .filtros-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 10px 14px;
            margin-bottom: 10px;
        }
        .form-group { margin-bottom: 0; display: flex; flex-direction: column; gap: 4px; }
        .form-group label {
            font-size: .75rem;
            font-weight: 600;
            color: var(--title-color);
            margin: 0;
        }
        
        input[type="text"], input[type="date"], input[type="number"], select {
            padding: 7px 10px;
            border: 1.5px solid var(--border);
            border-radius: 7px;
            font-size: .82rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
            width: 100%;
            height: auto;
            color: var(--text-main);
            background: #fff;
        }
        input:focus, select:focus { border-color: var(--header-bg); box-shadow: none; }

        .form-hint { font-size: .72rem; color: var(--text-muted); }

        /* ===== TABS DEL FORMULARIO ===== */
        .form-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
        .form-tab-button {
            padding: 6px 12px; border: 1px solid var(--border); background: #fff;
            color: var(--text-muted); border-radius: 7px; font-size: .75rem; font-weight: 600;
            cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px;
        }
        .form-tab-button:hover:not(.active) { background: #f9f5ff; border-color: var(--header-bg); color: var(--header-bg); }
        .form-tab-button.active { background: var(--header-bg); border-color: var(--header-bg); color: #fff; box-shadow: none; }
        .form-tab-content { display: none; animation: fadeIn 0.2s ease; }
        .form-tab-content.active { display: block; }
        .input-with-button { display: flex; gap: 10px; align-items: end; }
        .input-with-button select { flex: 1; }

        /* ===== MINI STAT ===== */
        .mini-stat {
            background: #f9f5ff; border: 1px solid var(--border); border-radius: 7px;
            padding: 8px 12px; display: flex; align-items: center; gap: 10px; height: auto;
        }
        .mini-stat .stat-icon { display: flex; width: 26px; height: 26px; font-size: 0.75rem; background: var(--header-bg); color: #fff; align-items:center; justify-content:center; border-radius: 5px; }
        .mini-stat-body { line-height: 1.2; }
        .mini-stat-value { font-size: .95rem; font-weight: 800; color: var(--title-color); }
        .mini-stat-label { font-size: .68rem; color: var(--text-muted); }

        /* ===== AUTOCOMPLETADO ===== */
        .autocomplete-container { position: relative; }
        .autocomplete-results {
            position: absolute; top: 100%; left: 0; right: 0; background: var(--card-bg);
            border: 1.5px solid var(--header-bg); border-top: none; border-radius: 0 0 7px 7px;
            max-height: 250px; overflow-y: auto; z-index: 1000; display: none; box-shadow: 0 4px 12px rgba(0,0,0,.15);
        }
        .autocomplete-item { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #eee; }
        .autocomplete-item:hover { background: #f9f5ff; }
        .autocomplete-item strong { color: var(--title-color); display: block; font-size: .8rem; }
        .autocomplete-item small { color: var(--text-muted); font-size: .7rem; }
        .autocomplete-no-results { padding: 10px; text-align: center; color: var(--text-muted); font-style: italic; font-size: .75rem; }

        /* ===== DROPZONE ===== */
        .dropzone {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 4px; border: 1.5px dashed var(--border); border-radius: 7px; background: #f9f5ff;
            padding: 12px; cursor: pointer; transition: all 0.2s; text-align: center;
        }
        .dropzone:hover { border-color: var(--header-bg); background: #f3e8ff; }
        .dropzone-icon { color: var(--header-bg); font-size: 1.2rem; margin-bottom: 2px;}
        .dropzone-text { font-size: .75rem; color: var(--title-color); font-weight: 600; }
        .dropzone-hint { font-size: .65rem; color: var(--text-muted); display: block;}
        .dropzone-input { display: none; }
        .archivo-actual { background: #f9f5ff; border: 1px solid var(--border); padding: 8px 12px; border-radius: 7px; margin-top: 8px; font-size: .75rem; display: flex; align-items: center; gap: 8px; }
        .archivo-actual a { color: var(--header-bg); text-decoration: none; font-weight: 600; }

        /* ===== BOTONES ===== */
        .btn {
            border: none; border-radius: 7px; font-weight: 700; padding: 8px 18px;
            font-size: .82rem; cursor: pointer; transition: opacity 0.2s, transform 0.1s;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            text-decoration: none; margin-top: 4px;
        }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn-primary { background: var(--header-bg); color: #fff; border: none; }
        .btn-secondary { background: #f1f5f9; color: var(--text-main); border: 1px solid #cbd5e1; }
        .btn-danger { background: var(--danger); color: #fff; padding: 6px 12px; font-size: .75rem; margin-top: 0; }
        .btn-edit { background: var(--warning); color: #fff; padding: 6px 12px; font-size: .75rem; margin-top: 0;}
        .btn-contrato { background: #f9f5ff; color: var(--header-bg); padding: 6px 12px; font-size: .75rem; border: 1px solid var(--border); border-radius: 5px; }
        
        .btn-icon-add {
            width: 38px; height: 38px; border-radius: 7px; border: 1px solid var(--border);
            background: #f1f5f9; color: var(--text-main); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
        }
        .btn-icon-add:hover { background: #e2e8f0; color: var(--text-main); border-color: var(--border); }

        /* ===== TABLA ===== */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        thead { background: #f9f5ff; }
        thead th {
            padding: 8px 10px; text-align: left; font-weight: 700; font-size: .75rem;
            color: var(--header-bg); border-bottom: 2px solid rgba(123,45,139,.1); text-transform: none; letter-spacing: normal;
        }
        tbody td {
            padding: 10px; font-size: .80rem; border-bottom: 1px solid #eee;
            color: var(--text-main); background: #fff;
        }
        tbody tr:hover td { background: #fafafa; }
        
        .proveedor-nombre { font-weight: 600; color: var(--title-color); }
        .proveedor-sub, .cell-sub { font-size: .7rem; color: var(--text-muted); }
        .cell-truncate { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        
        .badge {
            display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px;
            border-radius: 4px; font-size: .7rem; font-weight: 600; white-space: nowrap;
        }
        .badge-vencido { background: var(--danger-light); color: var(--danger); }
        .badge-proximo { background: var(--warning-light); color: var(--warning); }
        .badge-normal { background: var(--success-light); color: var(--success); }
        .badge-sin-contrato { background: #f1f5f9; color: var(--text-muted); }
        .badge-yape { background: rgba(59,130,246,0.1); color: #2563eb; }
        .badge-plin { background: #f9f5ff; color: var(--header-bg); }
        .badge-categoria { color: #fff; }
        .badge-gastado { background: #f1f5f9; color: var(--text-muted); font-size: .7rem; padding: 2px 6px; }

        .montos-cell { display: flex; flex-direction: column; gap: 2px; font-size: .75rem; }
        .montos-cell .monto-total { color: #3b82f6; font-weight: 700; }
        .montos-cell .monto-pagado { color: var(--success); font-weight: 700; }
        .montos-cell .monto-pendiente { color: var(--danger); font-weight: 700; }

        .contacto-cell { display: flex; flex-direction: column; gap: 3px; font-size: .75rem; }
        .contacto-cell > div { display: flex; align-items: center; gap: 6px; }
        .contacto-cell i { color: var(--text-muted); width: 12px; text-align: center; }

        .actions { display: flex; gap: 4px; flex-wrap: wrap; }
        .cancelar-edicion { margin-left: 10px; }
        .required { color: var(--danger); margin-left: 2px; }

        .montos-info { background: #f9f5ff; padding: 8px 12px; border-radius: 7px; margin-bottom: 10px; font-size: .75rem; color: var(--header-bg); }
        .sin-dato { color: var(--text-muted); font-size: .75rem; font-style: italic; }

        /* ===== MODALES ===== */
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(22,2,56,0.6); animation: fadeIn 0.2s; }
        .modal-content { background: var(--card-bg); margin: 5% auto; padding: 22px; border-radius: 16px; width: 90%; max-width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); border: none; color: var(--text-main); }
        .modal-content-lg { max-width: 760px; max-height: 88vh; overflow-y: auto; }
        .modal-content h2 { font-size: 1rem; color: var(--title-color); display: flex; align-items: center; gap: 8px; margin-bottom: 12px; }
        .modal-content h2 i { color: var(--header-bg); }
        .close { color: var(--text-muted); float: right; font-size: 1.5rem; font-weight: bold; cursor: pointer; line-height: 1; }
        .close:hover { color: var(--danger); }

        @media (max-width: 768px) {
            .form-row, .filtros-row { grid-template-columns: 1fr; }
            table, thead, tbody, th, td, tr { display: block; width: 100%; }
            thead { display: none; }
            tbody tr { margin-bottom: 10px; border: 1px solid #eee; border-radius: 7px; padding: 10px; }
            tbody td { padding: 4px 0; border: none; }
            tbody td::before {
                content: attr(data-label); display: block; font-size: 0.65rem;
                font-weight: 700; color: var(--text-muted); margin-bottom: 2px;
            }
        }
</style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <div>
                <div class="page-header-eyebrow">Compras y Servicios</div>
                <h1 class="page-header-title"><i class="fas fa-truck"></i> Proveedores</h1>
                <p class="page-header-desc">Administra proveedores, pagos y contratos.</p>
            </div>
            <div class="page-header-actions">
                <button type="button" class="btn btn-primary" onclick="mostrarModalProveedor()"><i class="fas fa-plus"></i> Nuevo proveedor</button>
            </div>
        </div>

        <!-- Resumen -->
        <div class="section-eyebrow section-eyebrow-first">Resumen</div>
        <div class="stats-grid">
            <div class="stat-card danger">
                <div class="stat-icon"><i class="fas fa-triangle-exclamation"></i></div>
                <div>
                    <div class="stat-value"><?php echo $alertas_vencidas; ?></div>
                    <div class="stat-label">Pagos vencidos</div>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon"><i class="fas fa-bell"></i></div>
                <div>
                    <div class="stat-value"><?php echo $alertas_proximas; ?></div>
                    <div class="stat-label">Próximos a vencer (7 días)</div>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon"><i class="fas fa-sack-dollar"></i></div>
                <div>
                    <div class="stat-value">S/ <?php echo number_format($resumen['total_general'] ?? 0, 2); ?></div>
                    <div class="stat-label">Monto total</div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon"><i class="fas fa-credit-card"></i></div>
                <div>
                    <div class="stat-value">S/ <?php echo number_format($resumen['total_pagado'] ?? 0, 2); ?></div>
                    <div class="stat-label">Monto pagado</div>
                </div>
            </div>

            <div class="stat-card secondary">
                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                <div>
                    <div class="stat-value">S/ <?php echo number_format($resumen['total_pendiente'] ?? 0, 2); ?></div>
                    <div class="stat-label">Monto pendiente</div>
                </div>
            </div>

            <div class="stat-card secondary">
                <div class="stat-icon"><i class="fas fa-mobile-screen"></i></div>
                <div>
                    <div class="stat-value"><?php echo $resumen['total_con_yape_plin'] ?? 0; ?></div>
                    <div class="stat-label">Con Yape/Plin</div>
                </div>
            </div>

            <div class="stat-card secondary">
                <div class="stat-icon"><i class="fas fa-building-columns"></i></div>
                <div>
                    <div class="stat-value"><?php echo $resumen['total_con_cuenta'] ?? 0; ?></div>
                    <div class="stat-label">Con cuenta bancaria</div>
                </div>
            </div>
        </div>

        <!-- Resumen por Categorías -->
        <div class="section-eyebrow">Resumen por Categorías</div>
        <?php if (($resumen['total_proveedores'] ?? 0) > 0): ?>
        <div class="stats-grid" style="margin-bottom: var(--space-3);">
            <?php foreach ($categorias as $cat => $datos): ?>
                <?php
                $resumen_cat = $resumen_categorias[$cat];
                if ($resumen_cat['total_proveedores'] > 0):
                ?>
                <div class="stat-card is-clickable" style="border-left-color: <?php echo $datos['color']; ?>;" onclick="filtrarPorCategoria('<?php echo $cat; ?>')">
                    <div class="stat-icon" style="background: <?php echo $datos['color']; ?>20; color: <?php echo $datos['color']; ?>;">
                        <?php echo $datos['icon']; ?>
                    </div>
                    <div>
                        <div class="stat-value"><?php echo $resumen_cat['total_proveedores']; ?> proveedor<?php echo $resumen_cat['total_proveedores'] > 1 ? 'es' : ''; ?></div>
                        <div class="stat-label"><?php echo $cat; ?> · Pendiente S/ <?php echo number_format($resumen_cat['pendiente'] ?? 0, 2); ?></div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state" style="margin-bottom: var(--space-3); background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-xs);">
            <i class="fas fa-chart-pie"></i>
            <p>No existen proveedores registrados para generar estadísticas.</p>
        </div>
        <?php endif; ?>

        <!-- ========== FILTROS AVANZADOS ========== -->
        <div class="filtros-container">
            <div class="filtros-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</div>
            <div class="filtros-row">
                <div class="form-group buscador">
                    <label for="buscar_proveedor_tabla">Buscar</label>
                    <input type="text" id="buscar_proveedor_tabla" placeholder="Empresa, RUC, contacto…" oninput="filtrarTablaProveedores(this.value)">
                </div>

                <form method="GET" action="" style="display:contents;">
                    <div class="form-group">
                        <label for="filtro_categoria">Categoría</label>
                        <select id="filtro_categoria" name="categoria" onchange="this.form.submit()">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categorias as $cat => $datos): ?>
                                <option value="<?php echo $cat; ?>" <?php echo ($categoria_filtro == $cat) ? 'selected' : ''; ?>>
                                    <?php echo $datos['icon'] . ' ' . $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="filtro_tiempo">Periodo de registro</label>
                        <select id="filtro_tiempo" name="filtro_tiempo" onchange="this.form.submit()">
                            <option value="">Todos los registros</option>
                            <option value="hoy" <?php echo ($filtro_tiempo == 'hoy') ? 'selected' : ''; ?>>Hoy</option>
                            <option value="semana" <?php echo ($filtro_tiempo == 'semana') ? 'selected' : ''; ?>>Esta semana</option>
                            <option value="mes" <?php echo ($filtro_tiempo == 'mes') ? 'selected' : ''; ?>>Este mes</option>
                            <option value="año" <?php echo ($filtro_tiempo == 'año') ? 'selected' : ''; ?>>Este año</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <a href="?" class="btn btn-secondary" style="width: 100%; justify-content: center;">
                            <i class="fas fa-rotate-left"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de agregar/editar -->
        <div id="modalProveedor" class="modal" style="<?php echo $proveedor_editar ? 'display:block;' : ''; ?>">
        <div class="modal-content modal-content-lg">
            <span class="close" onclick="cerrarModalProveedor()">&times;</span>
            <h2 class="card-title">
                <i class="fas <?php echo $proveedor_editar ? 'fa-pen' : 'fa-plus'; ?>"></i>
                <?php echo $proveedor_editar ? 'Editar Proveedor' : 'Agregar Nuevo Proveedor'; ?>
            </h2>

            <form method="POST" enctype="multipart/form-data">
                <?php if ($proveedor_editar): ?>
                    <input type="hidden" name="id" value="<?php echo $proveedor_editar['id']; ?>">
                <?php endif; ?>

                <div class="form-tabs">
                    <button type="button" class="form-tab-button active" onclick="mostrarSeccionForm('tab-general', this)"><i class="fas fa-building"></i> Información General</button>
                    <button type="button" class="form-tab-button" onclick="mostrarSeccionForm('tab-ubicacion', this)"><i class="fas fa-location-dot"></i> Ubicación</button>
                    <button type="button" class="form-tab-button" onclick="mostrarSeccionForm('tab-finanzas', this)"><i class="fas fa-sack-dollar"></i> Finanzas</button>
                    <button type="button" class="form-tab-button" onclick="mostrarSeccionForm('tab-documentos', this)"><i class="fas fa-file-contract"></i> Documentos</button>
                </div>

                <!-- ===== INFORMACIÓN GENERAL ===== -->
                <div id="tab-general" class="form-tab-content active">
                    <div class="form-row">
                        <div class="form-group autocomplete-container">
                            <label for="nombre_empresa">Nombre/Empresa <span class="required">*</span></label>
                            <input type="text" id="nombre_empresa" name="nombre_empresa"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['nombre_empresa']) : ''; ?>"
                                   autocomplete="off"
                                   oninput="buscarProveedor(this.value, 'nombre')"
                                   onfocus="mostrarResultados()"
                                   required>
                            <div id="resultados-nombre" class="autocomplete-results"></div>
                        </div>

                        <div class="form-group autocomplete-container">
                            <label for="ruc">RUC <span class="required">*</span></label>
                            <input type="text" id="ruc" name="ruc"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['ruc']) : ''; ?>"
                                   autocomplete="off"
                                   oninput="buscarProveedor(this.value, 'ruc')"
                                   onfocus="mostrarResultados()"
                                   required>
                            <div id="resultados-ruc" class="autocomplete-results"></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="persona_contacto">Persona de Contacto</label>
                            <input type="text" id="persona_contacto" name="persona_contacto"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['persona_contacto']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="text" id="telefono" name="telefono"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['telefono']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['email']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="categoria">Categoría <span class="required">*</span></label>
                            <div class="input-with-button">
                                <select id="categoria" name="categoria" onchange="actualizarSubcategorias()" required>
                                    <option value="">-- Seleccione categoría --</option>
                                    <?php foreach ($categorias as $cat => $datos): ?>
                                        <option value="<?php echo $cat; ?>"
                                                <?php echo ($proveedor_editar && $proveedor_editar['categoria'] == $cat) ? 'selected' : ''; ?>>
                                            <?php echo $datos['icon'] . ' ' . $cat; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn-icon-add" onclick="mostrarModalCategoria()" title="Nueva categoría">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="subcategoria">Subcategoría <span class="required">*</span></label>
                            <div class="input-with-button">
                                <select id="subcategoria" name="subcategoria" required>
                                    <option value="">-- Primero seleccione categoría --</option>
                                </select>
                                <button type="button" class="btn-icon-add" onclick="mostrarModalSubcategoria()" title="Nueva subcategoría">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tipo_servicio">Descripción del Servicio</label>
                            <input type="text" id="tipo_servicio" name="tipo_servicio"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['tipo_servicio']) : ''; ?>"
                                   placeholder="Ej: Proveedor de redes sociales, Diseño gráfico">
                        </div>
                    </div>
                </div>

                <!-- ===== UBICACIÓN ===== -->
                <div id="tab-ubicacion" class="form-tab-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="departamento"><i class="fas fa-earth-americas"></i> Departamento</label>
                            <input type="text" id="departamento" name="departamento"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['departamento']) : ''; ?>"
                                   placeholder="Ej: Junín, Lima, Cusco">
                        </div>

                        <div class="form-group">
                            <label for="provincia"><i class="fas fa-city"></i> Provincia</label>
                            <input type="text" id="provincia" name="provincia"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['provincia']) : ''; ?>"
                                   placeholder="Ej: Huancayo, Lima, Cusco">
                        </div>

                        <div class="form-group">
                            <label for="distrito"><i class="fas fa-location-dot"></i> Distrito</label>
                            <input type="text" id="distrito" name="distrito"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['distrito']) : ''; ?>"
                                   placeholder="Ej: El Tambo, Miraflores, Wanchaq">
                        </div>
                    </div>
                </div>

                <!-- ===== FINANZAS ===== -->
                <div id="tab-finanzas" class="form-tab-content">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="numero_yape_plin"><i class="fas fa-mobile-screen"></i> Número YAPE/PLIN</label>
                            <input type="text" id="numero_yape_plin" name="numero_yape_plin"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['numero_yape_plin']) : ''; ?>"
                                   placeholder="Ej: 987654321">
                            <span class="form-hint">Para pagos digitales por Yape o Plin</span>
                        </div>

                        <div class="form-group">
                            <label for="numero_cuenta_bancaria"><i class="fas fa-building-columns"></i> Número de Cuenta Bancaria</label>
                            <input type="text" id="numero_cuenta_bancaria" name="numero_cuenta_bancaria"
                                   value="<?php echo $proveedor_editar ? htmlspecialchars($proveedor_editar['numero_cuenta_bancaria']) : ''; ?>"
                                   placeholder="Ej: 194-1234567890-12 o CCI">
                            <span class="form-hint">Número de cuenta o CCI para transferencias bancarias</span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="fecha_proximo_pago">Fecha Próximo Pago</label>
                            <input type="date" id="fecha_proximo_pago" name="fecha_proximo_pago"
                                   value="<?php echo $proveedor_editar ? $proveedor_editar['fecha_proximo_pago'] : ''; ?>">
                        </div>
                    </div>

                    <div class="montos-info">
                        <i class="fas fa-circle-info"></i> Ingresa el monto total del servicio/deuda y cuánto has pagado. El sistema calculará automáticamente lo que queda pendiente.
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="monto_total">Monto Total (S/) <span class="required">*</span></label>
                            <input type="number" step="0.01" id="monto_total" name="monto_total"
                                   value="<?php echo $proveedor_editar ? $proveedor_editar['monto_total'] : '0.00'; ?>"
                                   oninput="calcularMontoPendiente()" required>
                        </div>

                        <div class="form-group">
                            <label for="monto_pagado">Monto Pagado (S/)</label>
                            <input type="number" step="0.01" id="monto_pagado" name="monto_pagado"
                                   value="<?php echo $proveedor_editar ? $proveedor_editar['monto_pagado'] : '0.00'; ?>"
                                   oninput="calcularMontoPendiente()">
                        </div>

                        <div class="form-group">
                            <label>Monto Pendiente</label>
                            <div class="mini-stat">
                                <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
                                <div class="mini-stat-body">
                                    <div class="mini-stat-value" id="monto_pendiente_display">S/ 0.00</div>
                                    <div class="mini-stat-label">Calculado automáticamente</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== DOCUMENTOS ===== -->
                <div id="tab-documentos" class="form-tab-content">
                    <div class="form-group">
                        <label for="contrato">Contrato del Proveedor</label>
                        <label class="dropzone" for="contrato">
                            <input type="file" id="contrato" name="contrato" class="dropzone-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <i class="fas fa-cloud-arrow-up dropzone-icon"></i>
                            <span class="dropzone-text">Arrastre el contrato aquí o <strong>seleccione un archivo</strong></span>
                            <span class="dropzone-hint">PDF, DOC, DOCX, JPG, JPEG, PNG — máximo 10MB</span>
                        </label>
                        <?php if ($proveedor_editar && $proveedor_editar['contrato_archivo']): ?>
                            <div class="archivo-actual">
                                <i class="fas fa-circle-check" style="color:var(--success);"></i>
                                <span>Archivo actual:</span>
                                <a href="<?php echo $carpeta_contratos . '/' . $proveedor_editar['contrato_archivo']; ?>" target="_blank">
                                    <i class="fas fa-download"></i> Descargar Contrato
                                </a>
                                <span class="form-hint">(Sube uno nuevo para reemplazarlo)</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="margin-top: var(--space-2);">
                    <?php if ($proveedor_editar): ?>
                        <button type="submit" name="editar" class="btn btn-primary">
                            <i class="fas fa-floppy-disk"></i> Actualizar Proveedor
                        </button>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary cancelar-edicion">
                            <i class="fas fa-xmark"></i> Cancelar
                        </a>
                    <?php else: ?>
                        <button type="submit" name="agregar" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Proveedor
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        </div>

        <!-- Lista de proveedores -->
        <div class="card">
            <h2 class="card-title"><i class="fas fa-list"></i> Lista de Proveedores</h2>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Proveedor</th>
                            <th>Ubicación</th>
                            <th>Categoría</th>
                            <th>Contacto</th>
                            <th>Pagos Digitales</th>
                            <th>Próximo Pago</th>
                            <th>Montos (S/)</th>
                            <th>Gastado</th>
                            <th>Contrato</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($proveedores->num_rows > 0): ?>
                            <?php while ($prov = $proveedores->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="Proveedor">
                                        <div class="proveedor-nombre"><?php echo htmlspecialchars($prov['nombre_empresa']); ?></div>
                                        <div class="cell-sub">RUC <?php echo htmlspecialchars($prov['ruc']); ?></div>
                                    </td>
                                    <td data-label="Ubicación">
                                        <?php
                                        $ubicacion = [];
                                        if (!empty($prov['departamento'])) $ubicacion[] = $prov['departamento'];
                                        if (!empty($prov['provincia'])) $ubicacion[] = $prov['provincia'];
                                        if (!empty($prov['distrito'])) $ubicacion[] = $prov['distrito'];
                                        $ubicacion_txt = !empty($ubicacion) ? implode(', ', $ubicacion) : '-';
                                        ?>
                                        <span class="cell-truncate" title="<?php echo htmlspecialchars($ubicacion_txt); ?>"><?php echo htmlspecialchars($ubicacion_txt); ?></span>
                                    </td>
                                    <td data-label="Categoría">
                                        <?php
                                        if ($prov['categoria'] && isset($categorias[$prov['categoria']])) {
                                            $cat_info = $categorias[$prov['categoria']];
                                            echo '<span class="badge" style="background: ' . $cat_info['color'] . '; color: #fff;">';
                                            echo $cat_info['icon'] . ' ' . htmlspecialchars($prov['categoria']);
                                            echo '</span>';
                                        }
                                        ?>
                                        <?php if (!empty($prov['subcategoria'])): ?>
                                            <div class="cell-sub"><?php echo htmlspecialchars($prov['subcategoria']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Contacto" class="contacto-cell">
                                        <?php if (!empty($prov['persona_contacto'])): ?>
                                            <div><i class="fas fa-user" style="color:var(--text-tertiary);"></i> <?php echo htmlspecialchars($prov['persona_contacto']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($prov['telefono'])): ?>
                                            <div class="cell-sub"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($prov['telefono']); ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($prov['persona_contacto']) && empty($prov['telefono'])): ?>
                                            <span class="cell-sub">-</span>
                                        <?php endif; ?>
                                        <?php if (!empty($prov['tipo_servicio'])): ?>
                                            <div class="cell-sub cell-truncate" title="<?php echo htmlspecialchars($prov['tipo_servicio']); ?>"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($prov['tipo_servicio']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Pagos Digitales" class="contacto-cell">
                                        <?php if (!empty($prov['numero_yape_plin'])): ?>
                                            <div class="cell-sub" title="YAPE/PLIN"><i class="fas fa-mobile-screen"></i> <?php echo htmlspecialchars($prov['numero_yape_plin']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($prov['numero_cuenta_bancaria'])): ?>
                                            <div class="cell-sub" title="Cuenta Bancaria"><i class="fas fa-building-columns"></i> <?php echo htmlspecialchars($prov['numero_cuenta_bancaria']); ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($prov['numero_yape_plin']) && empty($prov['numero_cuenta_bancaria'])): ?>
                                            <span class="cell-sub">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Próximo Pago">
                                        <?php
                                        if ($prov['fecha_proximo_pago']) {
                                            echo date('d/m/Y', strtotime($prov['fecha_proximo_pago']));
                                        } else {
                                            echo '<span class="cell-sub">-</span>';
                                        }
                                        ?>
                                    </td>
                                    <td data-label="Montos" class="montos-cell">
                                        <div title="Monto Total"><span class="cell-sub">Total</span> <span class="monto monto-total">S/ <?php echo number_format($prov['monto_total'], 2); ?></span></div>
                                        <div title="Monto Pagado"><span class="cell-sub">Pagado</span> <span class="monto monto-pagado">S/ <?php echo number_format($prov['monto_pagado'], 2); ?></span></div>
                                        <div title="Monto Pendiente"><span class="cell-sub">Pendiente</span> <span class="monto monto-pendiente">S/ <?php echo number_format($prov['monto_pendiente'], 2); ?></span></div>
                                    </td>
                                    <td data-label="Gastado" style="text-align: center;">
                                        <?php
                                        $proveedor_id = $prov['id'];
                                        $total_gastado = isset($gastos_por_proveedor[$proveedor_id]) ? $gastos_por_proveedor[$proveedor_id] : 0;

                                        if ($total_gastado > 0): ?>
                                            <span class="badge badge-gastado" title="Total gastado (egresos)">
                                                <i class="fas fa-sack-dollar"></i> S/ <?php echo number_format($total_gastado, 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Sin gastos</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Contrato">
                                        <?php if ($prov['contrato_archivo']): ?>
                                            <a href="<?php echo $carpeta_contratos . '/' . $prov['contrato_archivo']; ?>"
                                               target="_blank" class="btn btn-contrato" title="Ver contrato">
                                                <i class="fas fa-file-contract"></i> Ver
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-sin-contrato">Sin contrato</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Estado">
                                        <?php
                                        if ($prov['estado_pago'] == 'vencido') {
                                            echo '<span class="badge badge-vencido"><i class="fas fa-triangle-exclamation"></i> VENCIDO</span>';
                                        } elseif ($prov['estado_pago'] == 'proximo') {
                                            echo '<span class="badge badge-proximo"><i class="fas fa-bell"></i> PRÓXIMO</span>';
                                        } else {
                                            echo '<span class="badge badge-normal"><i class="fas fa-circle-check"></i> AL DÍA</span>';
                                        }
                                        ?>
                                    </td>
                                    <td data-label="Acciones">
                                        <div class="actions">
                                            <a href="?editar=<?php echo $prov['id']; ?>" class="btn btn-edit" title="Editar">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a href="?eliminar=<?php echo $prov['id']; ?>"
                                               class="btn btn-danger"
                                               title="Eliminar"
                                               onclick="return confirm('¿Estás seguro de eliminar este proveedor? También se eliminará su contrato.')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11">
                                    <div class="empty-state">
                                        <i class="fas fa-truck-field"></i>
                                        <?php if (!empty($categoria_filtro) || !empty($filtro_tiempo)): ?>
                                            <p>No se encontraron proveedores con los filtros aplicados.</p>
                                        <?php else: ?>
                                            <p>No hay proveedores registrados aún.</p>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========== MODAL AGREGAR CATEGORÍA ========== -->
    <div id="modalCategoria" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModalCategoria()">&times;</span>
            <h2 class="card-title"><i class="fas fa-plus"></i> Agregar Nueva Categoría</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="nueva_categoria">Nombre de la Categoría <span class="required">*</span></label>
                    <input type="text" id="nueva_categoria" name="nueva_categoria" required>
                </div>
                <div class="form-group">
                    <label for="color_categoria">Color (Código Hex)</label>
                    <input type="color" id="color_categoria" name="color_categoria" value="#4ECDC4">
                </div>
                <div class="form-group">
                    <label for="icon_categoria">Icono (Emoji)</label>
                    <input type="text" id="icon_categoria" name="icon_categoria" value="📋" maxlength="10">
                </div>
                <button type="submit" name="agregar_categoria" class="btn btn-primary">Agregar Categoría</button>
            </form>
        </div>
    </div>

    <!-- ========== MODAL AGREGAR SUBCATEGORÍA ========== -->
    <div id="modalSubcategoria" class="modal">
        <div class="modal-content">
            <span class="close" onclick="cerrarModalSubcategoria()">&times;</span>
            <h2 class="card-title"><i class="fas fa-plus"></i> Agregar Nueva Subcategoría</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="categoria_id_subcat">Categoría <span class="required">*</span></label>
                    <select id="categoria_id_subcat" name="categoria_id_subcat" required>
                        <option value="">-- Seleccione categoría --</option>
                        <?php foreach ($categorias as $cat => $datos): ?>
                            <option value="<?php echo $datos['id']; ?>">
                                <?php echo $datos['icon'] . ' ' . $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nueva_subcategoria">Nombre de la Subcategoría <span class="required">*</span></label>
                    <input type="text" id="nueva_subcategoria" name="nueva_subcategoria" required>
                </div>
                <button type="submit" name="agregar_subcategoria" class="btn btn-primary">Agregar Subcategoría</button>
            </form>
        </div>
    </div>

    <script>
        // Definir categorías y subcategorías en JavaScript
        const categoriasJS = <?php echo json_encode($categorias); ?>;

        function actualizarSubcategorias() {
            const categoriaSelect = document.getElementById('categoria');
            const subcategoriaSelect = document.getElementById('subcategoria');
            const categoriaSeleccionada = categoriaSelect.value;
            
            subcategoriaSelect.innerHTML = '<option value="">-- Seleccione subcategoría --</option>';
            
            if (categoriaSeleccionada && categoriasJS[categoriaSeleccionada]) {
                const subcategorias = categoriasJS[categoriaSeleccionada].subcategorias;
                subcategorias.forEach(function(sub) {
                    const option = document.createElement('option');
                    option.value = sub;
                    option.textContent = sub;
                    subcategoriaSelect.appendChild(option);
                });
            }
        }

        window.addEventListener('DOMContentLoaded', function() {
            const categoriaSelect = document.getElementById('categoria');
            if (categoriaSelect.value) {
                actualizarSubcategorias();
                const subcategoriaActual = '<?php echo $proveedor_editar ? $proveedor_editar['subcategoria'] : ''; ?>';
                if (subcategoriaActual) {
                    setTimeout(function() {
                        document.getElementById('subcategoria').value = subcategoriaActual;
                    }, 100);
                }
            }
            calcularMontoPendiente();
        });

        function filtrarPorCategoria(categoria) {
            window.location.href = '?categoria=' + encodeURIComponent(categoria);
        }

        function calcularMontoPendiente() {
            const montoTotalInput = document.getElementById('monto_total');
            const montoPagadoInput = document.getElementById('monto_pagado');
            const displayElement = document.getElementById('monto_pendiente_display');
            
            if (!montoTotalInput || !montoPagadoInput || !displayElement) {
                return;
            }
            
            const montoTotal = parseFloat(montoTotalInput.value) || 0;
            const montoPagado = parseFloat(montoPagadoInput.value) || 0;
            const montoPendiente = montoTotal - montoPagado;
            
            displayElement.textContent = 'S/ ' + montoPendiente.toFixed(2);
            
            if (montoPendiente < 0) {
                displayElement.style.color = '#e74c3c';
            } else if (montoPendiente === 0) {
                displayElement.style.color = '#27ae60';
            } else {
                displayElement.style.color = '#E91E8C';
            }
        }

        // Funciones para modales
        function mostrarModalCategoria() {
            document.getElementById('modalCategoria').style.display = 'block';
        }

        function cerrarModalCategoria() {
            document.getElementById('modalCategoria').style.display = 'none';
        }

        function mostrarModalSubcategoria() {
            const categoriaSelect = document.getElementById('categoria');
            if (!categoriaSelect.value) {
                alert('⚠️ Por favor, seleccione primero una categoría principal');
                return;
            }
            document.getElementById('modalSubcategoria').style.display = 'block';
            document.getElementById('categoria_id_subcat').value = categoriasJS[categoriaSelect.value].id;
        }

        function cerrarModalSubcategoria() {
            document.getElementById('modalSubcategoria').style.display = 'none';
        }

        // ========== MODAL DE PROVEEDOR (aditivo, no toca lógica de guardado) ==========
        function mostrarModalProveedor() {
            document.getElementById('modalProveedor').style.display = 'block';
        }

        function cerrarModalProveedor() {
            document.getElementById('modalProveedor').style.display = 'none';
        }

        // Cierre al hacer clic fuera del modal de proveedor — listener nuevo y
        // aislado, no reemplaza el window.onclick ya existente para los otros modales.
        window.addEventListener('click', function(event) {
            if (event.target === document.getElementById('modalProveedor')) {
                cerrarModalProveedor();
            }
        });

        // ========== TABS DEL FORMULARIO (aditivo, no toca lógica existente) ==========
        function mostrarSeccionForm(tabId, btn) {
            document.querySelectorAll('.form-tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.form-tab-button').forEach(b => b.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');
        }

        // ========== DRAG & DROP para dropzones (aditivo) ==========
        document.querySelectorAll('.dropzone').forEach(zone => {
            const input = zone.querySelector('input[type="file"]');
            if (!input) return;
            ['dragenter', 'dragover'].forEach(evt => zone.addEventListener(evt, e => {
                e.preventDefault();
                zone.classList.add('is-dragover');
            }));
            ['dragleave', 'drop'].forEach(evt => zone.addEventListener(evt, e => {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            }));
            zone.addEventListener('drop', e => {
                if (!e.dataTransfer || !e.dataTransfer.files.length) return;
                input.files = e.dataTransfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });

        // ========== BÚSQUEDA EN TABLA DE PROVEEDORES (aditivo, client-side) ==========
        function filtrarTablaProveedores(texto) {
            const filtro = texto.trim().toLowerCase();
            const filas = document.querySelectorAll('.card .table-responsive tbody tr');
            filas.forEach(fila => {
                const contenido = fila.textContent.toLowerCase();
                fila.style.display = contenido.includes(filtro) ? '' : 'none';
            });
        }

        // Cerrar modal al hacer clic fuera de él
        window.onclick = function(event) {
            const modalCategoria = document.getElementById('modalCategoria');
            const modalSubcategoria = document.getElementById('modalSubcategoria');
            if (event.target == modalCategoria) {
                cerrarModalCategoria();
            }
            if (event.target == modalSubcategoria) {
                cerrarModalSubcategoria();
            }
        }
        // ========== AUTOCOMPLETADO DE PROVEEDORES ==========
let timeoutBusqueda = null;

function buscarProveedor(termino, tipo) {
    clearTimeout(timeoutBusqueda);
    
    const resultadosDiv = tipo === 'nombre' ? 
        document.getElementById('resultados-nombre') : 
        document.getElementById('resultados-ruc');
    
    if (termino.length < 2) {
        resultadosDiv.style.display = 'none';
        return;
    }
    
    timeoutBusqueda = setTimeout(() => {
        fetch(`?buscar_proveedor=1&termino=${encodeURIComponent(termino)}&tipo=${tipo}`)
            .then(response => response.json())
            .then(data => {
                mostrarResultadosBusqueda(data, resultadosDiv, tipo);
            })
            .catch(error => console.error('Error:', error));
    }, 300);
}

function mostrarResultadosBusqueda(proveedores, resultadosDiv, tipo) {
    if (proveedores.length === 0) {
        resultadosDiv.innerHTML = '<div class="autocomplete-no-results">No se encontraron proveedores</div>';
        resultadosDiv.style.display = 'block';
        return;
    }
    
    let html = '';
    proveedores.forEach(prov => {
        html += `
            <div class="autocomplete-item" onclick="seleccionarProveedor(${prov.id})">
                <strong>${prov.nombre_empresa}</strong>
                <small>RUC: ${prov.ruc} | ${prov.categoria || 'Sin categoría'}</small>
            </div>
        `;
    });
    
    resultadosDiv.innerHTML = html;
    resultadosDiv.style.display = 'block';
}

function mostrarResultados() {
    // Mantener los resultados visibles si hay contenido
    const nombreInput = document.getElementById('nombre_empresa');
    const rucInput = document.getElementById('ruc');
    
    if (nombreInput === document.activeElement && nombreInput.value.length >= 2) {
        document.getElementById('resultados-nombre').style.display = 'block';
    }
    if (rucInput === document.activeElement && rucInput.value.length >= 2) {
        document.getElementById('resultados-ruc').style.display = 'block';
    }
}

function seleccionarProveedor(id) {
    fetch(`?buscar_proveedor=1&termino=${id}&tipo=id`)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                const prov = data[0];
                
                // Llenar todos los campos del formulario
                document.getElementById('nombre_empresa').value = prov.nombre_empresa || '';
                document.getElementById('ruc').value = prov.ruc || '';
                document.getElementById('persona_contacto').value = prov.persona_contacto || '';
                document.getElementById('telefono').value = prov.telefono || '';
                document.getElementById('email').value = prov.email || '';
                document.getElementById('departamento').value = prov.departamento || '';
                document.getElementById('provincia').value = prov.provincia || '';
                document.getElementById('distrito').value = prov.distrito || '';
                document.getElementById('tipo_servicio').value = prov.tipo_servicio || '';
                document.getElementById('fecha_proximo_pago').value = prov.fecha_proximo_pago || '';
                document.getElementById('numero_yape_plin').value = prov.numero_yape_plin || '';
                document.getElementById('numero_cuenta_bancaria').value = prov.numero_cuenta_bancaria || '';
                document.getElementById('monto_total').value = prov.monto_total || '0.00';
                document.getElementById('monto_pagado').value = prov.monto_pagado || '0.00';
                
                // Seleccionar categoría y subcategoría
                if (prov.categoria) {
                    document.getElementById('categoria').value = prov.categoria;
                    actualizarSubcategorias();
                    
                    setTimeout(() => {
                        if (prov.subcategoria) {
                            document.getElementById('subcategoria').value = prov.subcategoria;
                        }
                    }, 100);
                }
                
                calcularMontoPendiente();
                
                // Ocultar resultados
                document.getElementById('resultados-nombre').style.display = 'none';
                document.getElementById('resultados-ruc').style.display = 'none';
                
                // Mostrar alerta de éxito
                alert('✅ Datos del proveedor cargados correctamente');
            }
        })
        .catch(error => console.error('Error:', error));
}

// Cerrar resultados al hacer clic fuera
document.addEventListener('click', function(event) {
    const isNombre = event.target.id === 'nombre_empresa';
    const isRuc = event.target.id === 'ruc';
    
    if (!isNombre && !event.target.closest('#resultados-nombre')) {
        document.getElementById('resultados-nombre').style.display = 'none';
    }
    if (!isRuc && !event.target.closest('#resultados-ruc')) {
        document.getElementById('resultados-ruc').style.display = 'none';
    }
});
    </script>
</body>
</html>

<?php
$conn->close();
?>