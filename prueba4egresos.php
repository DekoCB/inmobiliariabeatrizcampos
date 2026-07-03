<?php
require_once 'verificar_permisos.php';
$servername = "localhost";
$username = "u188616411_nuevo2";
$password = "Piero2007-";
$dbname = "u188616411_nuevo2";
// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Configuración de la zona horaria
date_default_timezone_set('America/Lima');

// Crear directorio de uploads si no existe
$upload_dir = 'uploads/egresos/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// DEFINICIÓN DE CATEGORÍAS PRINCIPALES Y SUBCATEGORÍAS - MODIFICADO CON SUBCATEGORÍAS ÚNICAS
$categorias_principales = [
    'Marketing' => [
        'subcategorias' => ['Marketing Digital', 'Marketing Físico', 'Merchandising', 'Pasajes Marketing'],
        'color' => '--marketing-color',
        'icon' => 'fas fa-bullhorn'
    ],
    'Administrativo' => [
        'subcategorias' => ['Administrativos', 'Tour Inmobiliario', 'Gasto Fijo', 'Ferias Inmobiliarias', 'Planilla', 'Pasajes Administrativo', 'Desistimientos'],
        'color' => '--administrativo-color',
        'icon' => 'fas fa-briefcase'
    ],
    'Ventas' => [
        'subcategorias' => ['Comisión', 'Movilidad', 'Pasajes Ventas', 'Viáticos', 'Alimentación'],
        'color' => '--ventas-color',
        'icon' => 'fas fa-handshake'
    ],
    'Terreno' => [
        'subcategorias' => ['Costo de Terreno'],
        'color' => '--terreno-color',
        'icon' => 'fas fa-map-marked-alt'
    ],
    'Proyectos' => [
        'subcategorias' => ['Operativos', 'Pasajes Proyectos'],
        'color' => '--proyectos-color',
        'icon' => 'fas fa-project-diagram'
    ],
    'Otros' => [
        'subcategorias' => ['Otros'],
        'color' => '--otros-color',
        'icon' => 'fas fa-ellipsis-h'
    ]
];

// Lista de todas las subcategorías para mantener compatibilidad
$categorias = [];
foreach ($categorias_principales as $categoria => $info) {
    $categorias = array_merge($categorias, $info['subcategorias']);
}

// MANEJO DE ELIMINACIÓN DE ARCHIVOS - DEBE IR PRIMERO
if (isset($_POST['eliminar_archivo']) && $_POST['eliminar_archivo'] == '1' && isset($_POST['archivo_id']) && !empty($_POST['archivo_id'])) {
    $archivo_id = intval($_POST['archivo_id']);
    
    // Obtener información del archivo antes de eliminarlo
    $stmt = $conn->prepare("SELECT ruta_archivo, nombre_original FROM archivo_egresos WHERE id = ?");
    $stmt->bind_param("i", $archivo_id);
    $stmt->execute();
    $result_archivo = $stmt->get_result();
    
    if ($row = $result_archivo->fetch_assoc()) {
        $ruta_archivo = $row['ruta_archivo'];
        $nombre_original = $row['nombre_original'];
        
        // Eliminar el archivo físico si existe
        if (file_exists($ruta_archivo)) {
            if (unlink($ruta_archivo)) {
                error_log("Archivo físico eliminado: " . $ruta_archivo);
            } else {
                error_log("Error al eliminar archivo físico: " . $ruta_archivo);
            }
        }
        
        // Eliminar el registro de la base de datos
        $stmt_delete = $conn->prepare("DELETE FROM archivo_egresos WHERE id = ?");
        $stmt_delete->bind_param("i", $archivo_id);
        
        if ($stmt_delete->execute()) {
            $mensaje = "Archivo '" . $nombre_original . "' eliminado exitosamente.";
            $tipo = "success";
            error_log("Archivo eliminado de BD exitosamente: ID " . $archivo_id);
        } else {
            $mensaje = "Error al eliminar el archivo de la base de datos: " . $conn->error;
            $tipo = "danger";
            error_log("Error BD al eliminar archivo: " . $conn->error);
        }
        $stmt_delete->close();
    } else {
        $mensaje = "Archivo no encontrado en la base de datos.";
        $tipo = "danger";
        error_log("Archivo no encontrado con ID: " . $archivo_id);
    }
    $stmt->close();
}

// MANEJO DE SUBIDA DE ARCHIVOS
elseif (isset($_POST['subir_archivo']) && $_POST['subir_archivo'] == '1' && isset($_POST['egreso_id']) && !empty($_POST['egreso_id'])) {
    $egreso_id = intval($_POST['egreso_id']);
    
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] == 0) {
        $archivo = $_FILES['archivo'];
        $nombre_original = $archivo['name'];
        $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
        
        // Validar extensión
        $extensiones_permitidas = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
        
        if (in_array($extension, $extensiones_permitidas)) {
            // Validar tamaño (10MB máximo)
            if ($archivo['size'] <= 10 * 1024 * 1024) {
                // Generar nombre único para el archivo
                $nombre_archivo = 'egreso_' . $egreso_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                $ruta_destino = $upload_dir . $nombre_archivo;
                
                if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                    // Guardar información del archivo en la base de datos
                    $stmt = $conn->prepare("INSERT INTO archivo_egresos (egreso_id, nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño_archivo) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssi", $egreso_id, $nombre_archivo, $nombre_original, $ruta_destino, $archivo['type'], $archivo['size']);
                    
                    if ($stmt->execute()) {
                        $mensaje = "Archivo '" . $nombre_original . "' subido exitosamente.";
                        $tipo = "success";
                    } else {
                        $mensaje = "Error al guardar la información del archivo: " . $conn->error;
                        $tipo = "danger";
                        unlink($ruta_destino); // Eliminar archivo si falla la BD
                    }
                    $stmt->close();
                } else {
                    $mensaje = "Error al subir el archivo.";
                    $tipo = "danger";
                }
            } else {
                $mensaje = "El archivo es demasiado grande. Máximo 10MB.";
                $tipo = "danger";
            }
        } else {
            $mensaje = "Tipo de archivo no permitido. Solo se permiten: PDF, JPG, PNG, GIF, DOC, DOCX, XLS, XLSX, TXT";
            $tipo = "danger";
        }
    } else {
        $mensaje = "No se seleccionó ningún archivo o hubo un error en la subida.";
        $tipo = "danger";
    }
}

// MANEJO DE REGISTRO DE NUEVOS EGRESOS
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && 
        isset($_POST['fecha']) && !empty($_POST['fecha']) && 
        isset($_POST['categoria']) && !empty($_POST['categoria']) && 
        isset($_POST['monto']) && !empty($_POST['monto']) &&
        !isset($_POST['subir_archivo']) && !isset($_POST['eliminar_archivo'])) {
    
    $fecha = mysqli_real_escape_string($conn, $_POST['fecha']);
    $categoria = mysqli_real_escape_string($conn, $_POST['categoria']);
    $monto = floatval($_POST['monto']);
    $descripcion = mysqli_real_escape_string($conn, $_POST['descripcion']);
    
    $sql = "INSERT INTO egresos (fecha, categoria, monto, descripcion) VALUES ('$fecha', '$categoria', '$monto', '$descripcion')";
    
    if ($conn->query($sql) === TRUE) {
        // Redirigir después de guardar
        header("Location: " . $_SERVER['PHP_SELF'] . "?mensaje=egreso_ok");
        exit();
    } else {
        $mensaje = "Error al registrar el egreso: " . $conn->error;
        $tipo = "danger";
    }
}

// Manejo de descarga de archivos (GET)
if (isset($_GET['descargar']) && isset($_GET['archivo_id'])) {
    $archivo_id = intval($_GET['archivo_id']);
    
    $sql = "SELECT * FROM archivo_egresos WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $archivo_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($archivo = $result->fetch_assoc()) {
        $file_path = $archivo['ruta_archivo'];
        
        if (file_exists($file_path)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $archivo['nombre_original'] . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            
            ob_clean();
            flush();
            readfile($file_path);
            exit;
        } else {
            $mensaje = "El archivo no existe en el servidor.";
            $tipo = "danger";
        }
    } else {
        $mensaje = "Archivo no encontrado.";
        $tipo = "danger";
    }
}

// Filtros
$categoria_filtro = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$categoria_principal_filtro = isset($_GET['categoria_principal']) ? $_GET['categoria_principal'] : '';
$mes_filtro = isset($_GET['mes']) ? $_GET['mes'] : '';
$anio_filtro = isset($_GET['anio']) ? $_GET['anio'] : '';

// Construir WHERE clause con múltiples filtros
$where_conditions = [];

if ($categoria_filtro) {
    $where_conditions[] = "categoria = '" . mysqli_real_escape_string($conn, $categoria_filtro) . "'";
} elseif ($categoria_principal_filtro && isset($categorias_principales[$categoria_principal_filtro])) {
    // Filtrar por categoría principal (todas sus subcategorías)
    $subcategorias = $categorias_principales[$categoria_principal_filtro]['subcategorias'];
    $subcategorias_escaped = array_map(function($cat) use ($conn) {
        return "'" . mysqli_real_escape_string($conn, $cat) . "'";
    }, $subcategorias);
    $where_conditions[] = "categoria IN (" . implode(',', $subcategorias_escaped) . ")";
}

if ($mes_filtro && $anio_filtro) {
    $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro) . " AND YEAR(fecha) = " . intval($anio_filtro);
} elseif ($mes_filtro) {
    $where_conditions[] = "MONTH(fecha) = " . intval($mes_filtro);
} elseif ($anio_filtro) {
    $where_conditions[] = "YEAR(fecha) = " . intval($anio_filtro);
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Obtener egresos con filtros y contar archivos
$sql = "SELECT e.*, COUNT(a.id) as total_archivos 
        FROM egresos e 
        LEFT JOIN archivo_egresos a ON e.id = a.egreso_id 
        $where_clause 
        GROUP BY e.id 
        ORDER BY e.fecha DESC";
$result = $conn->query($sql);

// Función para calcular totales por categoría principal
function calcularTotalesPrincipales($conn, $where_clause, $categorias_principales) {
    $totales_principales = [];
    
    foreach ($categorias_principales as $principal => $info) {
        $subcategorias = $info['subcategorias'];
        $subcategorias_escaped = array_map(function($cat) use ($conn) {
            return "'" . mysqli_real_escape_string($conn, $cat) . "'";
        }, $subcategorias);
        
        $where_principal = $where_clause ? 
            $where_clause . " AND categoria IN (" . implode(',', $subcategorias_escaped) . ")" :
            "WHERE categoria IN (" . implode(',', $subcategorias_escaped) . ")";
            
        $sql_principal = "SELECT SUM(monto) as total FROM egresos $where_principal";
        $result_principal = $conn->query($sql_principal);
        $total = $result_principal->fetch_assoc()['total'] ?? 0;
        
        $totales_principales[$principal] = $total;
    }
    
    return $totales_principales;
}

// Obtener totales por subcategoría (mantener funcionalidad existente)
$sql_totales = "SELECT categoria, SUM(monto) as total FROM egresos $where_clause GROUP BY categoria";
$result_totales = $conn->query($sql_totales);
$totales = [];
while ($row = $result_totales->fetch_assoc()) {
    $categoria = trim($row['categoria']);
    $totales[$categoria] = $row['total'];
}

// Calcular totales por categoría principal
$totales_principales = calcularTotalesPrincipales($conn, $where_clause, $categorias_principales);

// Obtener total general (con filtros aplicados)
$sql_total_general = "SELECT SUM(monto) as total FROM egresos $where_clause";
$result_total_general = $conn->query($sql_total_general);
$total_general = $result_total_general->fetch_assoc()['total'] ?? 0;

// Obtener años disponibles en la base de datos
$sql_anios = "SELECT DISTINCT YEAR(fecha) as anio FROM egresos ORDER BY anio DESC";
$result_anios = $conn->query($sql_anios);
$anios_disponibles = [];
while ($row = $result_anios->fetch_assoc()) {
    $anios_disponibles[] = $row['anio'];
}

// Función para formatear montos en soles
function formatoSoles($monto) {
    return 'S/. ' . number_format($monto, 2);
}

// Función para obtener nombre del mes
function getNombreMes($numero) {
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];
    return $meses[$numero] ?? '';
}

// Función para obtener la categoría principal de una subcategoría
function obtenerCategoriaPrincipal($subcategoria, $categorias_principales) {
    foreach ($categorias_principales as $principal => $info) {
        if (in_array($subcategoria, $info['subcategorias'])) {
            return $principal;
        }
    }
    return 'Otros';
}

// Definición de iconos para subcategorías (ACTUALIZADO con subcategorías únicas)
$icons = [
    'Operativos' => '<i class="fas fa-tools"></i>',
    'Administrativos' => '<i class="fas fa-file-invoice"></i>',
    'Comisión' => '<i class="fas fa-shopping-cart"></i>',
    'Marketing Digital' => '<i class="fas fa-hashtag"></i>',
    'Marketing Físico' => '<i class="fas fa-ad"></i>',
    'Movilidad' => '<i class="fas fa-car"></i>',
    'Tour Inmobiliario' => '<i class="fas fa-building"></i>',
    'Costo de Terreno' => '<i class="fas fa-map-marked-alt"></i>',
    'Ferias Inmobiliarias' => '<i class="fas fa-booth-curtain"></i>',
    'Gasto Fijo' => '<i class="fas fa-calendar-check"></i>',
    'Planilla' => '<i class="fas fa-users"></i>',
    'Merchandising' => '<i class="fas fa-tshirt"></i>',
    'Pasajes Marketing' => '<i class="fas fa-plane"></i>', // PASAJES ESPECÍFICOS PARA MARKETING
    'Pasajes Administrativo' => '<i class="fas fa-plane"></i>', // PASAJES ESPECÍFICOS PARA ADMINISTRATIVO
    'Pasajes Ventas' => '<i class="fas fa-plane"></i>', // PASAJES ESPECÍFICOS PARA VENTAS
    'Pasajes Proyectos' => '<i class="fas fa-plane"></i>', // PASAJES ESPECÍFICOS PARA PROYECTOS
    'Viáticos' => '<i class="fas fa-wallet"></i>', // VIÁTICOS PARA VENTAS
    'Alimentación' => '<i class="fas fa-utensils"></i>', // ALIMENTACIÓN PARA VENTAS
    'Desistimientos' => '<i class="fas fa-hand-holding-usd"></i>',
    'Otros' => '<i class="fas fa-receipt"></i>',
    '' => '<i class="fas fa-question-circle"></i>'
];

// Colores para las subcategorías (ACTUALIZADO con subcategorías únicas)
$categoria_colores = [
    'Operativos' => '--operativos-color',
    'Administrativos' => '--administrativos-color',
    'Comisión' => '--ventas-color',
    'Marketing Digital' => '--marketing-digital-color',
    'Marketing Físico' => '--marketing-fisico-color',
    'Movilidad' => '--movilidad-color',
    'Tour Inmobiliario' => '--tour-inmobiliario-color',
    'Costo de Terreno' => '--costo-terreno-color',
    'Ferias Inmobiliarias' => '--ferias-inmobiliarias-color',
    'Gasto Fijo' => '--gasto-fijo-color',
    'Planilla' => '--planilla-color',
    'Merchandising' => '--merchandising-color',
    'Pasajes Marketing' => '--pasajes-marketing-color', // COLOR ESPECÍFICO PARA PASAJES MARKETING
    'Pasajes Administrativo' => '--pasajes-administrativo-color', // COLOR ESPECÍFICO PARA PASAJES ADMINISTRATIVO
    'Pasajes Ventas' => '--pasajes-ventas-color', // COLOR ESPECÍFICO PARA PASAJES VENTAS
    'Pasajes Proyectos' => '--pasajes-proyectos-color', // COLOR ESPECÍFICO PARA PASAJES PROYECTOS
    'Viáticos' => '--viaticos-color', // COLOR PARA VIÁTICOS
    'Alimentación' => '--alimentacion-color', // COLOR PARA ALIMENTACIÓN
    'Desistimientos' => '--desistimientos-color',
    'Otros' => '--otros-color'
];

// Mensaje de éxito/error
if (isset($_GET['mensaje'])) {
    switch ($_GET['mensaje']) {
        case 'egreso_ok':
            $mensaje = "Egreso registrado exitosamente.";
            $tipo = "success";
            break;
        case 'archivo_ok':
            $mensaje = "Archivo subido exitosamente.";
            $tipo = "success";
            break;
        case 'archivo_eliminado':
            $mensaje = "Archivo eliminado exitosamente.";
            $tipo = "success";
            break;
        default:
            // No hacer nada para mensajes desconocidos
            break;
    }
}

// Función para obtener archivos de un egreso
function obtenerArchivosEgreso($conn, $egreso_id) {
    $sql = "SELECT * FROM archivo_egresos WHERE egreso_id = ? ORDER BY fecha_subida DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $egreso_id);
    $stmt->execute();
    return $stmt->get_result();
}

// Función para formatear tamaño de archivo
function formatearTamano($bytes) {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' bytes';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Egresos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
 <style>
        :root {
            /* === MARCA Beatriz Campos Inmobiliaria === */
            --primary-color:   #E91E8C;
            --primary-light:   #F5B3D9;
            --primary-dark:    #C71668;
            --secondary-color: #8B4789;
            --danger-color:    #e74c3c;
            --warning-color:   #f39c12;
            --info-color:      #3498db;
            --light-color:     #f8f9fa;
            --dark-color:      #343a40;
            --gray-color:      #6c757d;
            --white-color:     #ffffff;

            /* Sombras */
            --shadow:    0 4px 6px rgba(0,0,0,0.10);
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 8px rgba(0,0,0,0.10);
            --shadow-lg: 0 8px 16px rgba(0,0,0,0.15);

            /* Radios */
            --radius:            8px;
            --border-radius-sm:  6px;
            --border-radius-md:  10px;
            --border-radius-lg:  16px;

            /* Transiciones */
            --transition-normal: all 0.3s ease;

            /* Navbar (compatibilidad) */
            --color-primario:      #E91E8C;
            --color-secundario:    #8B4789;
            --color-acento:        #C71668;
            --color-hover:         rgba(233, 30, 140, 0.08);
            --color-texto:         #334155;
            --color-texto-claro:   #64748b;
            --color-fondo:         #ffffff;
            --color-borde:         #e2e8f0;
            --sombra-suave:        0 4px 20px rgba(15, 23, 42, 0.08);
            --sombra-media:        0 8px 30px rgba(15, 23, 42, 0.12);
            --transicion:          all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --radio:               12px;

            /* Colores por categoría de egreso */
            --operativos-color:             #3498db;
            --administrativos-color:        #2ecc71;
            --ventas-color:                 #f39c12;
            --marketing-digital-color:      #9b59b6;
            --marketing-fisico-color:       #e67e22;
            --movilidad-color:              #1abc9c;
            --tour-inmobiliario-color:      #34495e;
            --costo-terreno-color:          #8e44ad;
            --ferias-inmobiliarias-color:   #d35400;
            --otros-color:                  #7f8c8d;
            --pasajes-color:                #3498db;
            --pasajes-marketing-color:      #3498db;
            --pasajes-administrativo-color: #9b59b6;
            --pasajes-ventas-color:         #e74c3c;
            --pasajes-proyectos-color:      #f39c12;
            --viaticos-color:               #e67e22;
            --alimentacion-color:           #27ae60;
            --desistimientos-color:         #dc2626;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 20px;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.8rem;
            margin: 0;
        }
        
        .date-display {
            font-size: 1.1rem;
            opacity: 0.8;
        }
        
        .card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            overflow: hidden;
        }
        
        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
        }
        
        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            text-align: center;
            transition: all 0.3s;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .btn-full {
            width: 100%;
        }
        
        /* Estilos para las pestañas */
        .tabs {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        
        .tab {
            padding: 1rem 1.5rem;
            background-color: #f8f9fa;
            color: var(--dark-color);
            border: none;
            border-radius: var(--radius) var(--radius) 0 0;
            cursor: pointer;
            font-weight: 600;
            margin-right: 0.3rem;
            margin-bottom: 0.3rem;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        
        .tab:hover {
            background-color: #e9ecef;
        }
        
        .tab.active {
            background-color: white;
            border-bottom: 3px solid var(--secondary-color);
        }
        
        .tab-operativos {
            border-bottom: 3px solid var(--operativos-color);
        }
        
        .tab-administrativos {
            border-bottom: 3px solid var(--administrativos-color);
        }
        
        .tab-ventas {
            border-bottom: 3px solid var(--ventas-color);
        }
        
        .tab-marketing-digital {
            border-bottom: 3px solid var(--marketing-digital-color);
        }
        
        .tab-marketing-fisico {
            border-bottom: 3px solid var(--marketing-fisico-color);
        }
        
        .tab-movilidad {
            border-bottom: 3px solid var(--movilidad-color);
        }
        
        .tab-tour-inmobiliario {
            border-bottom: 3px solid var(--tour-inmobiliario-color);
        }
        
        .tab-costo-terreno {
            border-bottom: 3px solid var(--costo-terreno-color);
        }
        
        .tab-ferias-inmobiliarias {
            border-bottom: 3px solid var(--ferias-inmobiliarias-color);
        }
        
        .tab-otros {
            border-bottom: 3px solid var(--otros-color);
        }
        
        /* Estilos para la tabla */
        .table-container {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        .table th, .table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
        }
        
        .table tbody tr:hover {
            background-color: #f9f9f9;
        }
        
        /* Estilos para categorías específicas */
        .categoria-operativos {
            color: var(--operativos-color);
            font-weight: 600;
            background-color: rgba(52, 152, 219, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            text-decoration: none;
        }
        
        .categoria-administrativos {
            color: var(--administrativos-color);
            font-weight: 600;
            background-color: rgba(46, 204, 113, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-ventas {
            color: var(--ventas-color);
            font-weight: 600;
            background-color: rgba(243, 156, 18, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-marketing-digital {
            color: var(--marketing-digital-color);
            font-weight: 600;
            background-color: rgba(155, 89, 182, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-marketing-fisico {
            color: var(--marketing-fisico-color);
            font-weight: 600;
            background-color: rgba(230, 126, 34, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-movilidad {
            color: var(--movilidad-color);
            font-weight: 600;
            background-color: rgba(26, 188, 156, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-tour-inmobiliario {
            color: var(--tour-inmobiliario-color);
            font-weight: 600;
            background-color: rgba(52, 73, 94, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-costo-terreno {
            color: var(--costo-terreno-color);
            font-weight: 600;
            background-color: rgba(142, 68, 173, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-ferias-inmobiliarias {
            color: var(--ferias-inmobiliarias-color);
            font-weight: 600;
            background-color: rgba(211, 84, 0, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        .categoria-otros {
            color: var(--otros-color);
            font-weight: 600;
            background-color: rgba(127, 140, 141, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        /* Categoría desconocida */
        .categoria-desconocida {
            color: #95a5a6;
            font-weight: 600;
            background-color: rgba(149, 165, 166, 0.1);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }
        
        /* Dashboard de estadísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background-color: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem 1rem;
            text-align: center;
            transition: transform 0.3s;
                        text-decoration: none;

        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card-operativos {
            border-top: 4px solid var(--operativos-color);
            text-decoration: none;
        }
        
        .stat-card-administrativos {
            border-top: 4px solid var(--administrativos-color);
                        text-decoration: none;

        }
        
        .stat-card-ventas {
            border-top: 4px solid var(--ventas-color);
                        text-decoration: none;

        }
        
        .stat-card-marketing-digital {
            border-top: 4px solid var(--marketing-digital-color);
                        text-decoration: none;

        }
        
        .stat-card-marketing-fisico {
            border-top: 4px solid var(--marketing-fisico-color);
                        text-decoration: none;

        }
        
        .stat-card-movilidad {
            border-top: 4px solid var(--movilidad-color);
                        text-decoration: none;

        }
        
        .stat-card-tour-inmobiliario {
            border-top: 4px solid var(--tour-inmobiliario-color);
                        text-decoration: none;

        }
        
        .stat-card-costo-terreno {
            border-top: 4px solid var(--costo-terreno-color);
                        text-decoration: none;

        }
        
        .stat-card-ferias-inmobiliarias {
            border-top: 4px solid var(--ferias-inmobiliarias-color);
                        text-decoration: none;

        }
        
        .stat-card-otros {
            border-top: 4px solid var(--otros-color);
                        text-decoration: none;

        }
        
        .stat-card-total {
            border-top: 4px solid var(--secondary-color);
                        text-decoration: none;

        }
        
        .stat-title {
            color: var(--dark-color);
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .stat-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: rgba(46, 204, 113, 0.2);
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }
        
        .alert-danger {
            background-color: rgba(231, 76, 60, 0.2);
            color: #c0392b;
            border-left: 4px solid #c0392b;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                margin-bottom: 0.5rem;
                border-radius: var(--radius);
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
        .divino_contenedor {
      max-width: 1400px;
      margin: 0 auto;
      padding: 0 25px;
    }
    
    .lujoso_navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      height: 85px;
      background-color: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid transparent;
      box-shadow: var(--sombra-suave);
      border-radius: 0 0 var(--radio) var(--radio);
      transition: var(--transicion);
      padding: 0 20px;
    }
    
    /* Efecto al hacer scroll */
    .exquisito_header.scrolled .lujoso_navbar {
      height: 70px;
      background-color: rgba(255, 255, 255, 0.98);
      box-shadow: var(--sombra-media);
      border-bottom: 1px solid var(--color-borde);
    }
    
    /* Área del logo */
    .brillante_logo {
      display: flex;
      align-items: center;
      text-decoration: none;
    }
    
    .logo_imagen {
      height: 80px;
      margin-right: 12px;
      transition: var(--transicion);
    }
    
    .exquisito_header.scrolled .logo_imagen {
      height: 34px;
    }
    
    .logo_texto {
      font-size: 22px;
      font-weight: 700;
      color: var(--color-texto);
      letter-spacing: -0.5px;
      transition: var(--transicion);
      position: relative;
    }
    
    .logo_texto span {
      color: var(--color-primario);
    }
    
    .logo_texto::after {
      content: '';
      position: absolute;
      bottom: 0;
      right: -10px;
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--color-acento), var(--color-secundario));
    }
    
    /* Navegación principal */
    .elegante_navegacion {
      display: flex;
      align-items: center;
    }
    
    .majestuoso_menu {
      display: flex;
      list-style: none;
      margin: 120px;
      padding: 0;
    }
    
    .distinguido_item {
      position: relative;
      margin: 0 4px;
    }
    
    .encantador_enlace {
      display: flex;
      align-items: center;
      padding: 8px 18px;
      color: var(--color-texto);
      text-decoration: none;
      font-weight: 500;
      font-size: 15px;
      transition: var(--transicion);
      border-radius: var(--radio);
      position: relative;
      overflow: hidden;
    }
    
    .encantador_enlace:hover {
      color: var(--color-primario);
      background-color: var(--color-hover);
    }
    
    .encantador_enlace.activo {
      color: var(--color-primario);
      font-weight: 600;
      background-color: rgba(37, 99, 235, 0.1);
    }
    
    /* Efecto luminoso en hover */
    .encantador_enlace::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: radial-gradient(circle at center, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 70%);
      opacity: 0;
      transform: scale(0.8);
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover::before {
      opacity: 1;
      transform: scale(1.5);
    }
    
    /* Indicador debajo de los enlaces */

    
    /* Íconos en enlaces */
    .icono_elegante {
      margin-right: 8px;
      transition: var(--transicion);
    }
    
    .encantador_enlace:hover .icono_elegante {
      transform: translateY(-2px);
    }
    
    /* Botones de acción */
    .fascinante_acciones {
      display: flex;
      align-items: center;
      margin-left: 15px;
    }
    
    .espectacular_boton {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 22px;
      border-radius: var(--radio);
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      transition: var(--transicion);
    }
    
    .boton_secundario {
      background-color: rgba(37, 99, 235, 0.1);
      color: var(--color-primario);
      border: 1px solid transparent;
      margin-right: 12px;
    }
    
    .boton_secundario:hover {
      background-color: rgba(37, 99, 235, 0.2);
      transform: translateY(-2px);
    }
    
    .boton_primario {
      background: linear-gradient(135deg, var(--color-primario), var(--color-secundario));
      color: white;
      border: none;
      box-shadow: 0 4px 15px rgba(37, 99, 235, 0.35);
    }
    
    .boton_primario:hover {
      box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
      transform: translateY(-2px);
    }
    
    .espectacular_boton svg {
      margin-right: 8px;
    }
    
    /* Decoración para el efecto del menú */
    .deslumbrante_decoracion {
      position: absolute;
      top: -100px;
      left: 0;
      right: 0;
      height: 200px;
      background: radial-gradient(circle at 50% 0, rgba(99, 102, 241, 0.1), rgba(99, 102, 241, 0) 70%);
      pointer-events: none;
      z-index: -1;
    }
    .text-center{
    margin-top:30px;
    padding-top: 30px;
}
    /* Menú móvil */
    .icono_hamburguesa {
      display: none;
      background: none;
      border: none;
      cursor: pointer;
      padding: 5px;
      z-index: 100;
    }
    
    .hamburguesa_linea {
      display: block;
      width: 25px;
      height: 3px;
      margin: 5px 0;
      background-color: var(--color-texto);
      border-radius: 3px;
      transition: var(--transicion);
    }
    
    /* Media queries para responsividad */
    @media (max-width: 1024px) {
      .encantador_enlace {
        padding: 8px 14px;
        font-size: 14px;
      }
      
      .espectacular_boton {
        padding: 9px 16px;
        font-size: 13px;
      }
    }
    
    @media (max-width: 900px) {
      .icono_hamburguesa {
        display: block;
      }
      
      .elegante_navegacion {
        position: fixed;
        top: 0;
        right: 0;
        width: 300px;
        height: 100vh;
        background-color: #000;
        box-shadow: -5px 0 30px rgba(15, 23, 42, 0.15);
        flex-direction: column;
        justify-content: flex-start;
        padding: 100px 30px 30px;
        transform: translateX(100%);
        transition: var(--transicion);
        z-index: 90;
      }
      
      .elegante_navegacion.menu_visible {
        transform: translateX(0);
      }
      
      .majestuoso_menu {
        flex-direction: column;
        width: 100%;
      }
      
      .distinguido_item {
        margin: 8px 0;
        width: 100%;
      }
      
      .encantador_enlace {
        width: 100%;
        padding: 12px 18px;
        font-size: 16px;
      }
      
      .fascinante_acciones {
        flex-direction: column;
        width: 100%;
        margin-left: 0;
        margin-top: 20px;
      }
      
      .espectacular_boton {
        width: 100%;
        margin-right: 0;
        margin-bottom: 12px;
        padding: 12px 18px;
      }
      
      /* Animación hamburguesa a X */
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(2) {
        opacity: 0;
      }
      
      .icono_hamburguesa.activo .hamburguesa_linea:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -8px);
      }
      
      /* Overlay para cerrar el menú al hacer clic fuera */
      .discreto_overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(15, 23, 42, 0.4);
        backdrop-filter: blur(3px);
        opacity: 0;
        visibility: hidden;
        transition: var(--transicion);
        z-index: 80;
      }
      
      .discreto_overlay.visible {
        opacity: 1;
        visibility: visible;
      }
    }
    
    @media (max-width: 480px) {
      .logo_imagen {
        height: 32px;
      }
      
      .logo_texto {
        font-size: 18px;
      }
    }
    
    /* Animaciones */
    @keyframes suavePulso {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    .animacion_pulso {
      animation: suavePulso 2s infinite;
    }
            .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #374151;
        }

        .form-control {
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .filter-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }

        .btn-clear {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-danger {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
        }

        .summary-amount {
            font-size: 2rem;
            font-weight: bold;
            color: #4f46e5;
        }

        .filter-info {
            background: #eff6ff;
            border: 1px solid #dbeafe;
            color: #1e40af;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .filter-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        /* Estilos para los archivos y modal */
.btn-upload {
    background: #3498db;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 12px;
    transition: background 0.3s ease;
}

.btn-upload:hover {
    background: #2980b9;
}

.badge-archivos {
    background: #27ae60;
    color: white;
    padding: 4px 8px;
    border-radius: 15px;
    font-size: 11px;
    display: inline-block;
    margin-bottom: 5px;
}

.archivos-lista {
    margin-top: 5px;
}

.archivo-item {
    margin-bottom: 3px;
    font-size: 12px;
}

.archivo-link {
    color: #3498db;
    text-decoration: none;
    margin-right: 5px;
}

.archivo-link:hover {
    text-decoration: underline;
}

.sin-archivos {
    color: #95a5a6;
    font-style: italic;
    font-size: 12px;
}

/* Modal */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 1000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 999;
}

.modal-content {
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    width: 90%;
    max-width: 500px;
    z-index: 1001;
    position: relative;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    color: #2c3e50;
}

.close {
    font-size: 24px;
    cursor: pointer;
    color: #95a5a6;
    transition: color 0.3s ease;
}

.close:hover {
    color: #e74c3c;
}

.modal-body {
    padding: 20px;
}

.form-control-file {
    width: 100%;
    padding: 10px;
    border: 2px dashed #ddd;
    border-radius: 5px;
    background: #f8f9fa;
    cursor: pointer;
    transition: border-color 0.3s ease;
}

.form-control-file:hover,
.form-control-file:focus {
    border-color: #3498db;
    outline: none;
}

.help-text {
    color: #6c757d;
    font-size: 11px;
    margin-top: 5px;
    display: block;
}

.modal-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.btn-primary {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-secondary {
    background: #95a5a6;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s ease;
}

.btn-secondary:hover {
    background: #7f8c8d;
}

/* Colores para Merchandising */
.stat-card-merchandising {
    border-left: 4px solid var(--merchandising-color);
}

.categoria-merchandising {
    color: var(--merchandising-color);
    font-weight: bold;
}

/* Responsive */
@media (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 20px;
    }
    
    .modal-actions {
        flex-direction: column;
    }
    
    .btn-upload {
        font-size: 10px;
        padding: 6px 10px;
    }
}
.btn-delete-file {
    background: #dc3545;
    color: white;
    border: none;
    padding: 4px 8px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    margin-left: 8px;
    transition: background-color 0.3s;
}

.btn-delete-file:hover {
    background: #c82333;
}

.archivo-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.archivo-item small {
    color: #666;
    font-size: 11px;
}

/* Estilos para botones de modal */
.btn-primary {
    background: #007bff;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    margin-right: 10px;
}

.btn-primary:hover {
    background: #0056b3;
}

.btn-secondary {
    background: #6c757d;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    margin-right: 10px;
}

.btn-secondary:hover {
    background: #545b62;
}

.btn-danger {
    background: #dc3545;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    margin-right: 10px;
}

.btn-danger:hover {
    background: #c82333;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

/* Modal styles */
.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 0;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.modal-header {
    background: #f8f9fa;
    padding: 15px 20px;
    border-bottom: 1px solid #dee2e6;
    border-radius: 8px 8px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    color: #333;
}

.modal-body {
    padding: 20px;
}

.close {
    color: #aaa;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    line-height: 1;
}

.close:hover,
.close:focus {
    color: #000;
    text-decoration: none;
}
/* Variables CSS para las nuevas categorías principales */
:root {
    --marketing-color: #e74c3c;
    --administrativo-color: #3498db;
    --ventas-color: #2ecc71;
    --terreno-color: #f39c12;
    --proyectos-color: #9b59b6;
}

/* Dashboard Principal */
.dashboard-principal {
    margin-bottom: 2rem;
}

.dashboard-principal h2 {
    color: var(--primary-color);
    margin-bottom: 1rem;
    font-size: 1.5rem;
    font-weight: 600;
}

/* Grid para categorías principales */
.stats-grid-principal {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

/* Tarjetas principales */
.stat-card-principal {
    background: linear-gradient(135deg, var(--card-bg), #f8f9fa);
    border: 2px solid var(--border-color);
    border-radius: 15px;
    padding: 1.5rem;
    text-align: center;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
}

.stat-card-principal::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
}

.stat-card-principal:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    border-color: var(--primary-color);
}

/* Iconos principales */
.stat-icon-principal {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    display: block;
}

/* Títulos principales */
.stat-title-principal {
    font-size: 1.2rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--text-color);
}

/* Valores principales */
.stat-value-principal {
    font-size: 1.8rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

/* Información de subcategorías */
.stat-subcategorias {
    font-size: 0.9rem;
    color: #666;
    font-style: italic;
}

/* Estilos específicos para cada categoría principal */
.stat-card-marketing::before {
    background: linear-gradient(90deg, var(--marketing-color), #c0392b);
}

.stat-card-marketing:hover {
    border-color: var(--marketing-color);
}

.stat-card-administrativo::before {
    background: linear-gradient(90deg, var(--administrativo-color), #2980b9);
}

.stat-card-administrativo:hover {
    border-color: var(--administrativo-color);
}

.stat-card-ventas::before {
    background: linear-gradient(90deg, var(--ventas-color), #27ae60);
}

.stat-card-ventas:hover {
    border-color: var(--ventas-color);
}

.stat-card-terreno::before {
    background: linear-gradient(90deg, var(--terreno-color), #e67e22);
}

.stat-card-terreno:hover {
    border-color: var(--terreno-color);
}

.stat-card-proyectos::before {
    background: linear-gradient(90deg, var(--proyectos-color), #8e44ad);
}

.stat-card-proyectos:hover {
    border-color: var(--proyectos-color);
}

.stat-card-otros::before {
    background: linear-gradient(90deg, var(--otros-color), #5a6c7d);
}

.stat-card-otros:hover {
    border-color: var(--otros-color);
}

/* Tarjeta de total principal */
.stat-card-total-principal::before {
    background: linear-gradient(90deg, var(--secondary-color), var(--primary-color));
}

.stat-card-total-principal:hover {
    border-color: var(--secondary-color);
}

/* Detalle de subcategorías */
.detalle-subcategorias {
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: var(--card-bg);
    border-radius: 10px;
    border: 1px solid var(--border-color);
}

.detalle-subcategorias h3 {
    color: var(--primary-color);
    margin-bottom: 1rem;
    font-size: 1.3rem;
    font-weight: 600;
}

/* Estilos para categorías principales en la tabla */
.categoria-principal {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    color: white;
    text-decoration: none;
}

.categoria-principal i {
    font-size: 0.9rem;
}

.categoria-principal-marketing {
    background: var(--marketing-color);
}

.categoria-principal-administrativo {
    background: var(--administrativo-color);
}

.categoria-principal-ventas {
    background: var(--ventas-color);
}

.categoria-principal-terreno {
    background: var(--terreno-color);
}

.categoria-principal-proyectos {
    background: var(--proyectos-color);
}

.categoria-principal-otros {
    background: var(--otros-color);
}

/* Responsive para el dashboard principal */
@media (max-width: 768px) {
    .stats-grid-principal {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stat-card-principal {
        padding: 1rem;
    }
    
    .stat-icon-principal {
        font-size: 2rem;
    }
    
    .stat-title-principal {
        font-size: 1.1rem;
    }
    
    .stat-value-principal {
        font-size: 1.5rem;
    }
}

    </style>
</head>
<body>
<header class="exquisito_header" id="header_principal">
    <div class="divino_contenedor">
      <nav class="lujoso_navbar">
        <a href="loginguindales.php" class="brillante_logo">
          <!-- Aquí puedes poner tu logo. Usa una imagen real o este placeholder -->
          <img src="beatriz.png" alt="Tu Logo" class="logo_imagen" id="logo_img">
        </a>
        
        <button class="icono_hamburguesa" id="boton_menu">
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
          <span class="hamburguesa_linea"></span>
        </button>
        
        <div class="discreto_overlay" ></div>
        
        <div class="elegante_navegacion" id="nav_principal">
                             <ul class="majestuoso_menu">
            <li class="distinguido_item">
              <a href="prueba4dash.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="3" width="7" height="7"></rect>
        <rect x="14" y="3" width="7" height="7"></rect>
        <rect x="14" y="14" width="7" height="7"></rect>
        <rect x="3" y="14" width="7" height="7"></rect>
      </svg>
                Dashboard
              </a>
            </li>
                        <li class="distinguido_item">
              <a href="asistencias.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
                Asistencias
              </a>
            </li>
            <li class="distinguido_item">
  <a href="prueba4lotes.php" class="encantador_enlace "  >
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
      <circle cx="12" cy="10" r="3"></circle>
    </svg>
     Lotes
  </a>
</li>
            <li class="distinguido_item">
              <a href="prueba4cliente.php" class="encantador_enlace  ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
        <circle cx="12" cy="7" r="4"></circle>
      </svg>
                Clientes
              </a>
            </li>


            <li class="distinguido_item">
              <a href="prueba4cobranza.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
        <line x1="12" y1="16" x2="12" y2="16"></line>
        <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
        <path d="M2 10h20"></path>
      </svg>
                Cobranza
              </a>
            </li>
            <li class="distinguido_item">
              <a href="prueba4ingresos.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="19" x2="12" y2="5"></line>
        <polyline points="5 12 12 5 19 12"></polyline>
      </svg>
                Ingreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="prueba4egresos.php" class="encantador_enlace activo">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <polyline points="19 12 12 19 5 12"></polyline>
      </svg>
                Egreso
              </a>
            </li>
            <li class="distinguido_item">
              <a href="prueba4flujo_caja.php" class="encantador_enlace ">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
      </svg>
                 Caja
              </a>
            </li>
            <li class="distinguido_item">
              <a href="asistencias.php" class="encantador_enlace">
              <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
                Asistencias
              </a>
            </li>
            <li class="distinguido_item">
  <a href="prueba4documento.php" class="encantador_enlace  ">
    <svg class="icono_elegante" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M4 4h16v16H4z" stroke="none"/>
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
      <polyline points="14 2 14 8 20 8"/>
    </svg>
    Documentos
  </a>
</li>
            
          </ul>
          <div class="fascinante_acciones">
            
          </div>
        </div>
      </nav>
    </div>
    <div class="deslumbrante_decoracion"></div>
</header>
         <div class="container">
        <!-- Encabezado -->
        <div class="header">
            <h1><i class="fas fa-money-bill-wave"></i> Sistema de Gestión de Egresos</h1>
            <div class="date-display"><?php echo date("d/m/Y"); ?></div>
        </div>
        
        <?php if (isset($mensaje)): ?>
            <div class="alert alert-<?php echo $tipo; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>
        
        <!-- Dashboard Principal - Categorías Principales -->
        <div class="dashboard-principal">
            <h2><i class="fas fa-chart-pie"></i> Dashboard Principal</h2>
            <div class="stats-grid-principal">
                <?php foreach($categorias_principales as $cat_principal => $info): ?>
                    <?php 
                    $cat_class = str_replace(' ', '-', strtolower($cat_principal));
                    $total_principal = $totales_principales[$cat_principal] ?? 0;
                    ?>
                    <a href="?categoria_principal=<?php echo urlencode($cat_principal); ?>" class="stat-card-principal stat-card-<?php echo $cat_class; ?>">
                        <div class="stat-icon-principal" style="color: var(<?php echo $info['color']; ?>);">
                            <i class="<?php echo $info['icon']; ?>"></i>
                        </div>
                        <div class="stat-title-principal"><?php echo $cat_principal; ?></div>
                        <div class="stat-value-principal" style="color: var(<?php echo $info['color']; ?>);">
                            <?php echo formatoSoles($total_principal); ?>
                        </div>
                        <div class="stat-subcategorias">
                            <?php echo count($info['subcategorias']); ?> categorías
                        </div>
                    </a>
                <?php endforeach; ?>
                
                <!-- Total General -->
                <a href="?categoria_principal=" class="stat-card-principal stat-card-total-principal">
                    <div class="stat-icon-principal" style="color: var(--secondary-color);">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="stat-title-principal">Total General</div>
                    <div class="stat-value-principal" style="color: var(--secondary-color);">
                        <?php echo formatoSoles($total_general); ?>
                    </div>
                    <div class="stat-subcategorias">
                        Todas las categorías
                    </div>
                </a>
            </div>
        </div>

        <!-- Detalle de Subcategorías (mostrar solo si hay filtro de categoría principal) -->
        <?php if ($categoria_principal_filtro && isset($categorias_principales[$categoria_principal_filtro])): ?>
        <div class="detalle-subcategorias">
            <h3><i class="fas fa-layer-group"></i> <?php echo $categoria_principal_filtro; ?> - Detalle por Categorías</h3>
            <div class="stats-grid">
                <?php foreach($categorias_principales[$categoria_principal_filtro]['subcategorias'] as $subcat): ?>
                    <?php 
                    $subcat_class = str_replace(' ', '-', strtolower($subcat));
                    $subcat_color = isset($categoria_colores[$subcat]) ? $categoria_colores[$subcat] : '--otros-color';
                    
                    // Find amount for this subcategory
                    $subcat_amount = 0;
                    foreach($totales as $db_cat => $amount) {
                        if (mb_strtolower(trim($db_cat)) === mb_strtolower(trim($subcat))) {
                            $subcat_amount = $amount;
                            break;
                        }
                    }
                    ?>
                    <a href="?categoria=<?php echo urlencode($subcat); ?>" class="stat-card stat-card-<?php echo $subcat_class; ?>">
                        <div class="stat-icon" style="color: var(<?php echo $subcat_color; ?>);">
                            <?php echo isset($icons[$subcat]) ? $icons[$subcat] : $icons['']; ?>
                        </div>
                        <div class="stat-title"><?php echo $subcat; ?></div>
                        <div class="stat-value" style="color: var(<?php echo $subcat_color; ?>);">
                            <?php echo formatoSoles($subcat_amount); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Stats Grid Completo (mostrar solo si no hay filtro de categoría principal) -->
        <?php if (!$categoria_principal_filtro): ?>
        <div class="stats-grid">
            <?php foreach($categorias as $cat): ?>
                <?php 
                $cat_class = str_replace(' ', '-', strtolower($cat));
                $cat_color = isset($categoria_colores[$cat]) ? $categoria_colores[$cat] : '--otros-color';
                
                // Find amount for this category
                $cat_amount = 0;
                foreach($totales as $db_cat => $amount) {
                    if (mb_strtolower(trim($db_cat)) === mb_strtolower(trim($cat))) {
                        $cat_amount = $amount;
                        break;
                    }
                }
                ?>
                <a href="?categoria=<?php echo urlencode($cat); ?>" class="stat-card stat-card-<?php echo $cat_class; ?>">
                    <div class="stat-icon" style="color: var(<?php echo $cat_color; ?>);">
                        <?php echo isset($icons[$cat]) ? $icons[$cat] : $icons['']; ?>
                    </div>
                    <div class="stat-title"><?php echo $cat; ?></div>
                    <div class="stat-value" style="color: var(<?php echo $cat_color; ?>);">
                        <?php echo formatoSoles($cat_amount); ?>
                    </div>
                </a>
            <?php endforeach; ?>
                
            <!-- Total en stats grid normal -->
            <a href="?categoria=" class="stat-card stat-card-total">
                <div class="stat-icon" style="color: var(--secondary-color);">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="stat-title">Total Egresos</div>
                <div class="stat-value" style="color: var(--secondary-color);">
                    <?php echo formatoSoles($total_general); ?>
                </div>
            </a>
        </div>
        <?php endif; ?>
        
        <!-- Formulario de registro -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-plus-circle"></i> Registrar Nuevo Egreso</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="fecha">Fecha:</label>
                            <input type="date" id="fecha" name="fecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="categoria">Categoría:</label>
                            <select id="categoria" name="categoria" class="form-control" required>
                                <option value="">Seleccione una categoría</option>
                                <?php foreach($categorias_principales as $cat_principal => $info): ?>
                                    <optgroup label="<?php echo htmlspecialchars($cat_principal); ?>">
                                        <?php foreach($info['subcategorias'] as $subcat): ?>
                                            <option value="<?php echo htmlspecialchars($subcat); ?>"><?php echo htmlspecialchars($subcat); ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="monto">Monto (S/.):</label>
                            <input type="number" id="monto" name="monto" step="0.01" min="0" class="form-control" placeholder="0.00" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="descripcion">Descripción:</label>
                            <input type="text" id="descripcion" name="descripcion" class="form-control" placeholder="Descripción del egreso">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i> Registrar Egreso
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Filtros de búsqueda -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-filter"></i> Filtros de Búsqueda</h2>
            </div>
            <div class="card-body">
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="form-group">
                            <label class="form-label" for="categoria_principal_filtro">Categoría Principal:</label>
                            <select id="categoria_principal_filtro" name="categoria_principal" class="form-control">
                                <option value="">Todas las categorías principales</option>
                                <?php foreach($categorias_principales as $cat_principal => $info): ?>
                                    <option value="<?php echo htmlspecialchars($cat_principal); ?>" <?php echo ($categoria_principal_filtro == $cat_principal) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat_principal); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="categoria_filtro">Subcategoría:</label>
                            <select id="categoria_filtro" name="categoria" class="form-control">
                                <option value="">Todas las subcategorías</option>
                                <?php foreach($categorias_principales as $cat_principal => $info): ?>
                                    <optgroup label="<?php echo htmlspecialchars($cat_principal); ?>">
                                        <?php foreach($info['subcategorias'] as $subcat): ?>
                                            <option value="<?php echo htmlspecialchars($subcat); ?>" <?php echo ($categoria_filtro == $subcat) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($subcat); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="mes_filtro">Mes:</label>
                            <select id="mes_filtro" name="mes" class="form-control">
                                <option value="">Todos los meses</option>
                                <?php for($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($mes_filtro == $i) ? 'selected' : ''; ?>>
                                        <?php echo getNombreMes($i); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="anio_filtro">Año:</label>
                            <select id="anio_filtro" name="anio" class="form-control">
                                <option value="">Todos los años</option>
                                <?php foreach($anios_disponibles as $anio): ?>
                                    <option value="<?php echo $anio; ?>" <?php echo ($anio_filtro == $anio) ? 'selected' : ''; ?>>
                                        <?php echo $anio; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <button type="submit" class="btn btn-secondary">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                        </div>
                        
                        <div class="form-group">
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-clear">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Información de filtros activos -->
        <?php if ($categoria_filtro || $categoria_principal_filtro || $mes_filtro || $anio_filtro): ?>
            <div class="filter-info">
                <strong><i class="fas fa-info-circle"></i> Filtros activos:</strong>
                <?php if ($categoria_principal_filtro): ?>
                    <span>Categoría Principal: <strong><?php echo $categoria_principal_filtro; ?></strong></span>
                <?php endif; ?>
                <?php if ($categoria_filtro): ?>
                    <span>Subcategoría: <strong><?php echo $categoria_filtro; ?></strong></span>
                <?php endif; ?>
                <?php if ($mes_filtro): ?>
                    <span>Mes: <strong><?php echo getNombreMes($mes_filtro); ?></strong></span>
                <?php endif; ?>
                <?php if ($anio_filtro): ?>
                    <span>Año: <strong><?php echo $anio_filtro; ?></strong></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-download"></i> Exportar Datos</h2>
    </div>
    <div class="card-body">
        <div class="export-buttons-container" style="display: flex; gap: 15px; flex-wrap: wrap; justify-content: center;">
            <!-- Botones existentes de exportar -->
            <a href="exportar_egresos_excel.php<?php 
                $params = [];
                if ($categoria_filtro) $params[] = 'categoria=' . urlencode($categoria_filtro);
                if ($categoria_principal_filtro) $params[] = 'categoria_principal=' . urlencode($categoria_principal_filtro);
                if ($mes_filtro) $params[] = 'mes=' . urlencode($mes_filtro);
                if ($anio_filtro) $params[] = 'anio=' . urlencode($anio_filtro);
                echo !empty($params) ? '?' . implode('&', $params) : '';
            ?>" 
            class="btn-export-excel" 
            style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: transform 0.2s, box-shadow 0.2s;">
                <i class="fas fa-file-excel" style="margin-right: 8px; font-size: 1.2em;"></i>
                Exportar a Excel
                <?php if ($categoria_principal_filtro || $categoria_filtro || $mes_filtro || $anio_filtro): ?>
                    <small style="display: block; font-weight: normal; font-size: 0.85em; margin-top: 2px;">
                        (Con filtros aplicados)
                    </small>
                <?php else: ?>
                    <small style="display: block; font-weight: normal; font-size: 0.85em; margin-top: 2px;">
                        (Todos los registros)
                    </small>
                <?php endif; ?>
            </a>

            <a href="exportar_egresos_excel.php?anio=<?php echo date('Y'); ?>" 
            class="btn-export-year" 
            style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: transform 0.2s, box-shadow 0.2s;">
                <i class="fas fa-calendar-alt" style="margin-right: 8px; font-size: 1.2em;"></i>
                Exportar Año <?php echo date('Y'); ?>
            </a>

            <a href="exportar_egresos_excel.php?mes=<?php echo date('n'); ?>&anio=<?php echo date('Y'); ?>" 
            class="btn-export-month" 
            style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: transform 0.2s, box-shadow 0.2s;">
                <i class="fas fa-calendar-day" style="margin-right: 8px; font-size: 1.2em;"></i>
                Exportar <?php 
                    $meses = [1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 
                             7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];
                    echo $meses[date('n')] . ' ' . date('Y'); 
                ?>
            </a>

            <!-- NUEVO BOTÓN DE ESTADOS FINANCIEROS -->
            <a href="finanzas.php" 
            class="btn-export-finanzas" 
            style="display: inline-flex; align-items: center; padding: 12px 24px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: transform 0.2s, box-shadow 0.2s; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.35);">
                <i class="fas fa-chart-line" style="margin-right: 8px; font-size: 1.2em;"></i>
                Estados Financieros
                <small style="display: block; font-weight: normal; font-size: 0.85em; margin-top: 2px;">
                    (Balance, Resultados, Flujo)
                </small>
            </a>
        </div>

        <!-- Información adicional actualizada -->
        <div style="margin-top: 20px; padding: 15px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #3b82f6;">
            <h4 style="margin: 0 0 10px 0; color: #1e40af; font-size: 1.1em;">
                <i class="fas fa-info-circle"></i> Opciones de Exportación
            </h4>
            <ul style="margin: 0; padding-left: 20px; color: #64748b;">
                <li><strong>Exportar a Excel:</strong> Lista detallada de egresos según filtros aplicados</li>
                <li><strong>Exportar Año/Mes:</strong> Datos específicos del período seleccionado</li>
                <li><strong>Estados Financieros:</strong> Balance General, Estado de Resultados y Flujo de Efectivo completos</li>
                <li>Total actual de registros: <strong><?php echo $result ? $result->num_rows : 0; ?></strong></li>
                <li>Total a exportar: <strong><?php echo formatoSoles($total_general); ?></strong></li>
            </ul>
        </div>
    </div>
</div>

        <!-- Resumen de totales -->
        <div class="summary-cards">
            <div class="summary-card">
                <h3><i class="fas fa-calculator"></i> Total General</h3>
                <div class="summary-amount"><?php echo formatoSoles($total_general); ?></div>
            </div>
            <div class="summary-card">
                <h3><i class="fas fa-list"></i> Total de Registros</h3>
                <div class="summary-amount"><?php echo $result ? $result->num_rows : 0; ?></div>
            </div>
        </div>

        <!-- Tabla de egresos con archivos -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <?php if ($categoria_principal_filtro): ?>
                        <i class="fas fa-filter"></i> Egresos - <?php echo $categoria_principal_filtro; ?>
                        <?php if ($categoria_filtro): ?>
                            > <?php echo $categoria_filtro; ?>
                        <?php endif; ?>
                    <?php elseif ($categoria_filtro): ?>
                        <i class="fas fa-filter"></i> Egresos - Categoría: <?php echo $categoria_filtro; ?>
                    <?php else: ?>
                        <i class="fas fa-list"></i> Lista de Todos los Egresos
                    <?php endif; ?>
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Categoría Principal</th>
                                <th>Categoría</th>
                                <th>Monto</th>
                                <th>Descripción</th>
                                <th>Archivos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['fecha'])); ?></td>
                                        <td>
                                            <?php 
                                            $cat_principal = obtenerCategoriaPrincipal($row['categoria'], $categorias_principales);
                                            $principal_info = $categorias_principales[$cat_principal];
                                            ?>
                                            <span class="categoria-principal categoria-principal-<?php echo str_replace(' ', '-', strtolower($cat_principal)); ?>">
                                                <i class="<?php echo $principal_info['icon']; ?>"></i>
                                                <?php echo $cat_principal; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            $categoria_class = 'categoria-desconocida';
                                            $categoria_limpia = str_replace(' ', '-', strtolower($row['categoria']));
                                            
                                            if (in_array($row['categoria'], $categorias)) {
                                                $categoria_class = 'categoria-' . $categoria_limpia;
                                            }
                                            ?>
                                            <span class="<?php echo $categoria_class; ?>">
                                                <?php 
                                                echo isset($icons[$row['categoria']]) ? $icons[$row['categoria']] : $icons[''];
                                                echo ' ' . $row['categoria']; 
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatoSoles($row['monto']); ?></td>
                                        <td><?php echo htmlspecialchars($row['descripcion'] ?: 'Sin descripción'); ?></td>
                                        <td>
                                            <?php if ($row['total_archivos'] > 0): ?>
                                                <span class="badge-archivos">
                                                    <i class="fas fa-paperclip"></i> <?php echo $row['total_archivos']; ?> archivo(s)
                                                </span>
                                                <div class="archivos-lista">
                                                    <?php 
                                                    $archivos = obtenerArchivosEgreso($conn, $row['id']);
                                                    while ($archivo = $archivos->fetch_assoc()): ?>
                                                        <div class="archivo-item">
                                                            <a href="<?php echo $archivo['ruta_archivo']; ?>" target="_blank" class="archivo-link">
                                                                <i class="fas fa-file"></i> <?php echo htmlspecialchars($archivo['nombre_original']); ?>
                                                            </a>
                                                            <button type="button" class="btn-delete-file" onclick="confirmarEliminacionArchivo(<?php echo $archivo['id']; ?>, '<?php echo htmlspecialchars($archivo['nombre_original']); ?>')" title="Eliminar archivo">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                            <small>(<?php echo date('d/m/Y H:i', strtotime($archivo['fecha_subida'])); ?>)</small>
                                                        </div>
                                                    <?php endwhile; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="sin-archivos">Sin archivos</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn-upload" onclick="abrirModalArchivo(<?php echo $row['id']; ?>)">
                                                <i class="fas fa-upload"></i> Subir Archivo
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 20px;">
                                        No hay egresos registrados.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

<!-- Modal para subir archivos -->
<div id="modalArchivo" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-upload"></i> Subir Archivo</h3>
            <span class="close" onclick="cerrarModalArchivo()">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" id="egreso_id_modal" name="egreso_id" value="">
                <input type="hidden" name="subir_archivo" value="1">
                
                <div class="form-group">
                    <label class="form-label">Seleccionar archivo:</label>
                    <input type="file" name="archivo" class="form-control-file" required 
                           accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt">
                    <small class="help-text">
                        Formatos permitidos: PDF, JPG, PNG, GIF, DOC, DOCX, XLS, XLSX, TXT<br>
                        Tamaño máximo: 10MB
                    </small>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-upload"></i> Subir Archivo
                    </button>
                    <button type="button" class="btn-secondary" onclick="cerrarModalArchivo()">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de confirmación para eliminar archivo -->
<div id="modalConfirmarEliminacion" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
            <span class="close" onclick="cerrarModalConfirmacion()">&times;</span>
        </div>
        <div class="modal-body">
            <p>¿Estás seguro de que deseas eliminar el archivo "<span id="nombreArchivoEliminar"></span>"?</p>
            <p><strong>Esta acción no se puede deshacer.</strong></p>
            
            <div class="modal-actions">
                <form method="POST" style="display: inline;">
                    <input type="hidden" id="archivo_id_eliminar" name="archivo_id" value="">
                    <input type="hidden" name="eliminar_archivo" value="1">
                    <button type="submit" class="btn-danger">
                        <i class="fas fa-trash"></i> Sí, Eliminar
                    </button>
                </form>
                <button type="button" class="btn-secondary" onclick="cerrarModalConfirmacion()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>
        </div>
    </div>
</div>

        <!-- Pie de página -->
        <div style="text-align: center; margin-top: 2rem; color: #777;">
            <p>Sistema de Gestión de Egresos &copy; <?php echo date('Y'); ?></p>
        </div>
    </div>

</body>
</html>
<script>
let modalArchivoAbierto = false;
let modalConfirmacionAbierto = false;

function abrirModalArchivo(egresoId) {
    console.log('Abriendo modal para egreso ID:', egresoId);
    document.getElementById('egreso_id_modal').value = egresoId;
    document.getElementById('modalArchivo').style.display = 'block';
    document.body.style.overflow = 'hidden';
    modalArchivoAbierto = true;
}

function cerrarModalArchivo() {
    document.getElementById('modalArchivo').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('egreso_id_modal').value = '';
    modalArchivoAbierto = false;
    
    // Limpiar el campo de archivo
    const fileInput = document.querySelector('input[name="archivo"]');
    if (fileInput) {
        fileInput.value = '';
    }
}

function confirmarEliminacionArchivo(archivoId, nombreArchivo) {
    document.getElementById('archivo_id_eliminar').value = archivoId;
    document.getElementById('nombreArchivoEliminar').textContent = nombreArchivo;
    document.getElementById('modalConfirmarEliminacion').style.display = 'block';
    document.body.style.overflow = 'hidden';
    modalConfirmacionAbierto = true;
}

function cerrarModalConfirmacion() {
    document.getElementById('modalConfirmarEliminacion').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('archivo_id_eliminar').value = '';
    document.getElementById('nombreArchivoEliminar').textContent = '';
    modalConfirmacionAbierto = false;
}

// Cerrar modales con la tecla Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (modalArchivoAbierto) {
            cerrarModalArchivo();
        }
        if (modalConfirmacionAbierto) {
            cerrarModalConfirmacion();
        }
    }
});

// Cerrar modales al hacer clic fuera de ellos
document.getElementById('modalArchivo').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModalArchivo();
    }
});

document.getElementById('modalConfirmarEliminacion').addEventListener('click', function(e) {
    if (e.target === this) {
        cerrarModalConfirmacion();
    }
});

// Asegurar que los modales estén cerrados al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    cerrarModalArchivo();
    cerrarModalConfirmacion();
});

// Función para filtrar subcategorías basadas en la categoría principal seleccionada
document.getElementById('categoria_principal_filtro').addEventListener('change', function() {
    const categoriaSelect = document.getElementById('categoria_filtro');
    const categoriaSeleccionada = this.value;
    
    // Mostrar/ocultar optgroups basado en la selección
    const optgroups = categoriaSelect.querySelectorAll('optgroup');
    optgroups.forEach(function(optgroup) {
        if (categoriaSeleccionada === '' || optgroup.label === categoriaSeleccionada) {
            optgroup.style.display = '';
        } else {
            optgroup.style.display = 'none';
        }
    });
    
    // Resetear la selección de subcategoría si no pertenece a la principal seleccionada
    if (categoriaSeleccionada !== '') {
        const selectedOption = categoriaSelect.querySelector('option:checked');
        if (selectedOption && selectedOption.parentNode.label !== categoriaSeleccionada) {
            categoriaSelect.value = '';
        }
    }
});

// Ejecutar al cargar la página para mantener consistencia
document.addEventListener('DOMContentLoaded', function() {
    const event = new Event('change');
    document.getElementById('categoria_principal_filtro').dispatchEvent(event);
});
    const botonMenu = document.getElementById('boton_menu');
    const navPrincipal = document.getElementById('nav_principal');
    const overlayMenu = document.getElementById('overlay_menu');
    
    botonMenu.addEventListener('click', () => {
      botonMenu.classList.toggle('activo');
      navPrincipal.classList.toggle('menu_visible');
      overlayMenu.classList.toggle('visible');
      document.body.style.overflow = navPrincipal.classList.contains('menu_visible') ? 'hidden' : '';
    });
    
    overlayMenu.addEventListener('click', () => {
      botonMenu.classList.remove('activo');
      navPrincipal.classList.remove('menu_visible');
      overlayMenu.classList.remove('visible');
      document.body.style.overflow = '';
    });
    
    // Efecto de scroll
    const headerPrincipal = document.getElementById('header_principal');
    const logoImg = document.getElementById('logo_img');
    
    window.addEventListener('scroll', () => {
      if (window.scrollY > 30) {
        headerPrincipal.classList.add('scrolled');
      } else {
        headerPrincipal.classList.remove('scrolled');
      }
    });
    
    // Navegación activa
    const enlaces = document.querySelectorAll('.encantador_enlace');
    
    enlaces.forEach(enlace => {
      enlace.addEventListener('click', (e) => {
        
        // Remover clase activo de todos los enlaces
        enlaces.forEach(link => {
          link.classList.remove('activo');
        });
        
        // Agregar clase activo al enlace clickeado
        enlace.classList.add('activo');
        
        // Cerrar menú móvil si está abierto
        if (navPrincipal.classList.contains('menu_visible')) {
          botonMenu.classList.remove('activo');
          navPrincipal.classList.remove('menu_visible');
          overlayMenu.classList.remove('visible');
          document.body.style.overflow = '';
        }
      });
    });
    
    // Efecto hover mejorado
    enlaces.forEach(enlace => {
      enlace.addEventListener('mouseenter', () => {
        enlaces.forEach(otroEnlace => {
          if (otroEnlace !== enlace) {
            otroEnlace.style.opacity = '0.7';
          }
        });
      });
      
      enlace.addEventListener('mouseleave', () => {
        enlaces.forEach(otroEnlace => {
          otroEnlace.style.opacity = '1';
        });
      });
    });        
</script>
<?php $conn->close(); ?>