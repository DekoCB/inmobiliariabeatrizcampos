<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'verificar_permisos.php';

// Configuración de proyectos con sus bases de datos
$proyectos_config = [
    'victor' => [
        'name'       => 'RESIDENCIAL VICTOR CAMPOS',
        'servername' => 'localhost',
        'username'   => 'u188616411_victor',
        'password'   => '2Zswb>rPe|',
        'dbname'     => 'u188616411_victor',
        'proyecto'   => 'RESIDENCIAL VICTOR',
        'color'      => '#E91E8C',
        'sincronizar'=> true
    ],
    'hogar' => [
        'name'       => 'RESIDENCIAL MI HOGAR',
        'servername' => 'localhost',
        'username'   => 'u188616411_hogar',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_hogar',
        'proyecto'   => 'RESIDENCIAL HOGAR',
        'color'      => '#D91E6C',
        'sincronizar'=> true
    ],
    'aurora' => [
        'name'       => 'RESIDENCIAL AURORA',
        'servername' => 'localhost',
        'username'   => 'u188616411_aurora',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_aurora',
        'proyecto'   => 'RESIDENCIAL AURORA',
        'color'      => '#8B4789',
        'sincronizar'=> true
    ],
    'colina' => [
        'name'       => 'RESIDENCIAL LA COLINA',
        'servername' => 'localhost',
        'username'   => 'u188616411_colina',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_colina',
        'proyecto'   => 'RESIDENCIAL COLINA',
        'color'      => '#6B2F6B',
        'sincronizar'=> true
    ],
    'amelia' => [
        'name'       => 'RESIDENCIAL AMELIA',
        'servername' => 'localhost',
        'username'   => 'u188616411_amelia',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_amelia',
        'proyecto'   => 'RESIDENCIAL AMELIA',
        'color'      => '#C51162',
        'sincronizar'=> true
    ],
    'veliz' => [
        'name'       => 'RESIDENCIAL VELIZ',
        'servername' => 'localhost',
        'username'   => 'u188616411_veliz',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_veliz',
        'proyecto'   => 'RESIDENCIAL VELIZ',
        'color'      => '#4527A0',
        'sincronizar'=> true
    ],
    'trujillo' => [
        'name'       => 'RESIDENCIAL TRUJILLO',
        'servername' => 'localhost',
        'username'   => 'u188616411_trujillo',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_trujillo',
        'proyecto'   => 'RESIDENCIAL TRUJILLO',
        'color'      => '#00838F',
        'sincronizar'=> true
    ],
    'ignacio' => [
        'name'       => 'RESIDENCIAL SAN IGNACIO',
        'servername' => 'localhost',
        'username'   => 'u188616411_ignacio',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_ignacio',
        'proyecto'   => 'RESIDENCIAL SAN IGNACIO',
        'color'      => '#2E7D32',
        'sincronizar'=> true
    ],
    'bosque' => [
        'name'       => 'RESIDENCIAL EL BOSQUE',
        'servername' => 'localhost',
        'username'   => 'u188616411_bosque',
        'password'   => 'Piero2007-',
        'dbname'     => 'u188616411_bosque',
        'proyecto'   => 'RESIDENCIAL EL BOSQUE',
        'color'      => '#1B5E20',
        'sincronizar'=> true
    ],
];

// Función para crear conexión a base de datos específica
function crearConexion($config) {
    try {
        $conexion = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
        if ($conexion->connect_error) {
            error_log("Error de conexión a " . $config['name'] . ": " . $conexion->connect_error);
            return false;
        }
        $conexion->set_charset("utf8");
        return $conexion;
    } catch (Exception $e) {
        error_log("Excepción al conectar a " . $config['name'] . ": " . $e->getMessage());
        return false;
    }
}

// Función mejorada para crear tabla de egresos si no existe
function verificarYCrearTablaEgresos($conexion) {
    $result = $conexion->query("SHOW TABLES LIKE 'egresos'");
    
    if ($result->num_rows == 0) {
        $sql_tabla = "CREATE TABLE egresos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            fecha DATE NOT NULL,
            categoria VARCHAR(255) NOT NULL,
            monto DECIMAL(10,2) NOT NULL,
            descripcion TEXT,
            fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            campana_id INT(11) DEFAULT NULL,
            sincronizado TINYINT(1) DEFAULT 1,
            INDEX idx_campana_id (campana_id),
            INDEX idx_fecha (fecha),
            INDEX idx_categoria (categoria)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        if (!$conexion->query($sql_tabla)) {
            error_log("Error al crear tabla egresos: " . $conexion->error);
            return false;
        }
    } else {
        $columns_needed = ['campana_id', 'sincronizado'];
        
        foreach ($columns_needed as $column) {
            $check_column = $conexion->query("SHOW COLUMNS FROM egresos LIKE '$column'");
            if ($check_column->num_rows == 0) {
                if ($column === 'campana_id') {
                    $alter_sql = "ALTER TABLE egresos ADD COLUMN campana_id INT(11) DEFAULT NULL AFTER descripcion";
                } elseif ($column === 'sincronizado') {
                    $alter_sql = "ALTER TABLE egresos ADD COLUMN sincronizado TINYINT(1) DEFAULT 1 AFTER campana_id";
                }
                
                if (!$conexion->query($alter_sql)) {
                    error_log("Error al agregar columna $column: " . $conexion->error);
                    return false;
                }
            }
        }
    }
    
    return true;
}

// Función mejorada para crear tabla archivo_egresos si no existe
function verificarYCrearTablaArchivos($conexion) {
    $result = $conexion->query("SHOW TABLES LIKE 'archivo_egresos'");
    
    if ($result->num_rows == 0) {
        $sql_tabla = "CREATE TABLE archivo_egresos (
            id INT(11) AUTO_INCREMENT PRIMARY KEY,
            egreso_id INT(11) NOT NULL,
            nombre_archivo VARCHAR(255) NOT NULL,
            nombre_original VARCHAR(255) NOT NULL,
            ruta_archivo TEXT NOT NULL,
            tipo_archivo VARCHAR(100),
            tamaño_archivo INT(11),
            fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (egreso_id) REFERENCES egresos(id) ON DELETE CASCADE,
            INDEX idx_egreso_id (egreso_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $conexion->query($sql_tabla);
    }
    
    return true;
}

// Función para registrar egreso en proyecto específico
function registrarEgresoEnProyecto($proyecto, $fecha, $monto, $descripcion, $campana_id = null) {
    global $proyectos_config;
    
    if (!isset($proyectos_config[$proyecto])) {
        error_log("Proyecto no encontrado: $proyecto");
        return false;
    }
    
    $config = $proyectos_config[$proyecto];
    
    if (!$config['sincronizar']) {
        error_log("Proyecto '$proyecto' marcado como NO sincronizable - Solo se almacena en costo total");
        return true;
    }
    
    $conexion_proyecto = crearConexion($config);
    
    if (!$conexion_proyecto) {
        error_log("No se pudo conectar a la base de datos del proyecto: " . $config['name']);
        return false;
    }
    
    if (!verificarYCrearTablaEgresos($conexion_proyecto)) {
        error_log("Error al verificar/crear tabla egresos en " . $config['name']);
        $conexion_proyecto->close();
        return false;
    }
    
    if (!verificarYCrearTablaArchivos($conexion_proyecto)) {
        error_log("Error al verificar/crear tabla archivo_egresos en " . $config['name']);
        $conexion_proyecto->close();
        return false;
    }
    
    $categoria = 'Marketing Digital';
    
    try {
        $stmt = $conexion_proyecto->prepare("INSERT INTO egresos (fecha, categoria, monto, descripcion, campana_id, sincronizado) VALUES (?, ?, ?, ?, ?, 1)");
        
        if (!$stmt) {
            error_log("Error al preparar statement en " . $config['name'] . ": " . $conexion_proyecto->error);
            $conexion_proyecto->close();
            return false;
        }
        
        $stmt->bind_param("ssdsi", $fecha, $categoria, $monto, $descripcion, $campana_id);
        
        $resultado = $stmt->execute();
        
        if ($resultado) {
            $egreso_id = $conexion_proyecto->insert_id;
            error_log("Egreso registrado exitosamente en " . $config['name'] . " - ID: $egreso_id - Monto: S/. $monto");
            $stmt->close();
            $conexion_proyecto->close();
            return true;
        } else {
            error_log("Error al registrar egreso en " . $config['name'] . ": " . $stmt->error);
            $stmt->close();
            $conexion_proyecto->close();
            return false;
        }
    } catch (Exception $e) {
        error_log("Excepción al registrar egreso en " . $config['name'] . ": " . $e->getMessage());
        if (isset($stmt)) $stmt->close();
        $conexion_proyecto->close();
        return false;
    }
}

// Función para verificar sincronización de una campaña
function verificarSincronizacionCampana($campana_id, $proyecto) {
    global $proyectos_config;
    
    if (!isset($proyectos_config[$proyecto])) {
        return false;
    }
    
    $config = $proyectos_config[$proyecto];
    
    if (!$config['sincronizar']) {
        return true;
    }
    
    $conexion_proyecto = crearConexion($config);
    
    if (!$conexion_proyecto) {
        return false;
    }
    
    $stmt = $conexion_proyecto->prepare("SELECT COUNT(*) as count FROM egresos WHERE campana_id = ?");
    $stmt->bind_param("i", $campana_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    $existe = $row['count'] > 0;
    
    $stmt->close();
    $conexion_proyecto->close();
    
    return $existe;
}

// Configuración de la conexión a la base de datos principal
$host = "localhost";
$usuario = "u188616411_pedregal_leon";
$contrasena = "Pedr3gal";
$base_datos = "u188616411_pedregal";

$conexion = new mysqli($host, $usuario, $contrasena);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

$sql = "CREATE DATABASE IF NOT EXISTS $base_datos";
if ($conexion->query($sql) !== TRUE) {
    echo "Error al crear la base de datos: " . $conexion->error;
}

$conexion->select_db($base_datos);

// Obtener usuarios reales desde la base de datos de información
$conn_usuarios = new mysqli('localhost', 'u188616411_info', 'jU3uw&*K6t', 'u188616411_info');
$usuarios_responsables = [];
if (!$conn_usuarios->connect_error) {
    $res_usuarios = $conn_usuarios->query("SELECT nombre FROM usuarios ORDER BY nombre ASC");
    if ($res_usuarios) {
        while ($row_usr = $res_usuarios->fetch_assoc()) {
            $usuarios_responsables[] = $row_usr['nombre'];
        }
    }
    $conn_usuarios->close();
}

$sql_tabla = "CREATE TABLE IF NOT EXISTS campanas (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    proyecto VARCHAR(255) NOT NULL,
    red_social VARCHAR(100) NOT NULL,
    tipo_anuncio VARCHAR(100) NOT NULL,
    tipo_marketing VARCHAR(50) NOT NULL,
    duracion_anuncio INT(11) DEFAULT 0,
    asesor VARCHAR(100) NOT NULL,
    responsable VARCHAR(100) NOT NULL,
    condicion VARCHAR(100) NOT NULL,
    objetivo VARCHAR(255) NOT NULL,
    costo_publicacion DECIMAL(10,2) NOT NULL,
    cantidad_alcanzada INT(11) DEFAULT 0,
    clientes INT(11) DEFAULT 0,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sincronizado_egreso TINYINT(1) DEFAULT 0,
    INDEX idx_proyecto (proyecto),
    INDEX idx_condicion (condicion),
    INDEX idx_sincronizado (sincronizado_egreso),
    INDEX idx_responsable (responsable)
)";

if ($conexion->query($sql_tabla) !== TRUE) {
    echo "Error al crear la tabla: " . $conexion->error;
}

// Verificar columnas necesarias
$result = $conexion->query("SHOW COLUMNS FROM campanas LIKE 'tipo_marketing'");
if ($result->num_rows == 0) {
    $sql_alter = "ALTER TABLE campanas ADD COLUMN tipo_marketing VARCHAR(50) NOT NULL AFTER tipo_anuncio";
    $conexion->query($sql_alter);
}

$result = $conexion->query("SHOW COLUMNS FROM campanas LIKE 'responsable'");
if ($result->num_rows == 0) {
    $sql_alter = "ALTER TABLE campanas ADD COLUMN responsable VARCHAR(100) NOT NULL AFTER asesor";
    $conexion->query($sql_alter);
}

$result = $conexion->query("SHOW COLUMNS FROM campanas LIKE 'sincronizado_egreso'");
if ($result->num_rows == 0) {
    $sql_alter = "ALTER TABLE campanas ADD COLUMN sincronizado_egreso TINYINT(1) DEFAULT 0";
    $conexion->query($sql_alter);
}
$sql_parrilla = "CREATE TABLE IF NOT EXISTS parrilla_contenidos (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    mes INT(2) NOT NULL,
    anio INT(4) NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo TEXT NOT NULL,
    tipo_archivo VARCHAR(100),
    tamanio_archivo INT(11),
    proyecto VARCHAR(255),
    responsable VARCHAR(100),
    descripcion TEXT,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mes_anio (mes, anio),
    INDEX idx_proyecto (proyecto),
    INDEX idx_responsable (responsable)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conexion->query($sql_parrilla) !== TRUE) {
    error_log("Error al crear tabla parrilla_contenidos: " . $conexion->error);
}

// Crear directorio para almacenar archivos de parrilla si no existe
$directorio_parrilla = 'uploads/parrilla_contenidos/';
if (!file_exists($directorio_parrilla)) {
    mkdir($directorio_parrilla, 0777, true);
}

// Procesador de subida de parrilla de contenidos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['archivos_parrilla'])) {
    $mes = intval($_POST['mes_parrilla']);
    $anio = intval($_POST['anio_parrilla']);
    $proyecto = mysqli_real_escape_string($conexion, $_POST['proyecto_parrilla']);
    $responsable = mysqli_real_escape_string($conexion, $_POST['responsable_parrilla']);
    $descripcion = mysqli_real_escape_string($conexion, $_POST['descripcion_parrilla']);
    
    $archivos = $_FILES['archivos_parrilla'];
    $exitosas = 0;
    $fallidas = 0;
    $errores_parrilla = [];
    
    $directorio_mes = $directorio_parrilla . $anio . '/' . str_pad($mes, 2, '0', STR_PAD_LEFT) . '/';
    if (!file_exists($directorio_mes)) {
        mkdir($directorio_mes, 0777, true);
    }
    
    for ($i = 0; $i < count($archivos['name']); $i++) {
        if ($archivos['error'][$i] == 0) {
            $nombre_original = $archivos['name'][$i];
            $extension = pathinfo($nombre_original, PATHINFO_EXTENSION);
            $nombre_archivo = time() . '_' . uniqid() . '.' . $extension;
            $ruta_completa = $directorio_mes . $nombre_archivo;
            
            if (move_uploaded_file($archivos['tmp_name'][$i], $ruta_completa)) {
                $tamanio = $archivos['size'][$i];
                $tipo = $archivos['type'][$i];
                
                $stmt = $conexion->prepare("INSERT INTO parrilla_contenidos (mes, anio, nombre_archivo, ruta_archivo, tipo_archivo, tamanio_archivo, proyecto, responsable, descripcion) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iisssisss", $mes, $anio, $nombre_original, $ruta_completa, $tipo, $tamanio, $proyecto, $responsable, $descripcion);
                
                if ($stmt->execute()) {
                    $exitosas++;
                } else {
                    $fallidas++;
                    $errores_parrilla[] = "Error al registrar: $nombre_original - " . $stmt->error;
                }
                
                $stmt->close();
            } else {
                $fallidas++;
                $errores_parrilla[] = "Error al subir: $nombre_original";
            }
        }
    }
    
    $mensaje = "✅ Archivos de parrilla subidos: <strong>$exitosas exitosos</strong>";
    if ($fallidas > 0) {
        $mensaje .= ", <strong>$fallidas fallidos</strong>";
        if (!empty($errores_parrilla)) {
            $mensaje .= "<br><small>" . implode("<br>", $errores_parrilla) . "</small>";
        }
    }
}

// Eliminar archivo de parrilla
if (isset($_POST['eliminar_parrilla'])) {
    $id_parrilla = intval($_POST['id_parrilla']);
    
    $sql_get = "SELECT ruta_archivo FROM parrilla_contenidos WHERE id = ?";
    $stmt_get = $conexion->prepare($sql_get);
    $stmt_get->bind_param("i", $id_parrilla);
    $stmt_get->execute();
    $result_get = $stmt_get->get_result();
    
    if ($row = $result_get->fetch_assoc()) {
        $ruta = $row['ruta_archivo'];
        if (file_exists($ruta)) {
            unlink($ruta);
        }
        
        $sql_delete = "DELETE FROM parrilla_contenidos WHERE id = ?";
        $stmt_delete = $conexion->prepare($sql_delete);
        $stmt_delete->bind_param("i", $id_parrilla);
        
        if ($stmt_delete->execute()) {
            $mensaje = "✅ Archivo eliminado correctamente";
        } else {
            $mensaje = "❌ Error al eliminar archivo";
        }
        $stmt_delete->close();
    }
    $stmt_get->close();
}

// Procesador de carga masiva CSV
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['csvFile'])) {
    $archivo = $_FILES['csvFile'];
    
    if ($archivo['error'] == 0) {
        $exitosas = 0;
        $fallidas = 0;
        $errores = [];
        
        $contenido = file_get_contents($archivo['tmp_name']);
        $encoding = mb_detect_encoding($contenido, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
        if ($encoding && $encoding != 'UTF-8') {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', $encoding);
        }
        
        $temp_file = tempnam(sys_get_temp_dir(), 'csv_');
        file_put_contents($temp_file, $contenido);
        
        $handle = fopen($temp_file, 'r');
        if ($handle) {
            fgetcsv($handle, 0, ';');
            
            $fila_num = 1;
            while (($datos = fgetcsv($handle, 0, ';')) !== FALSE) {
                $fila_num++;
                
                if (!isset($datos[0]) || empty(trim($datos[0]))) {
                    continue;
                }
                
                try {
                    $fecha_original = trim($datos[0]);
                    $hora_original = trim($datos[1]);
                    $proyecto = trim($datos[2]);
                    $red_social = trim($datos[3]);
                    $tipo_anuncio = trim($datos[4]);
                    $tipo_marketing = trim($datos[5]);
                    $duracion_anuncio = intval($datos[6]);
                    $asesor = trim($datos[7]);
                    $responsable = trim($datos[8]);
                    $condicion = trim($datos[9]);
                    $objetivo = trim($datos[10]);
                    $costo_publicacion = floatval(str_replace(',', '.', $datos[11]));
                    $cantidad_alcanzada = intval($datos[12]);
                    $clientes = intval($datos[13]);
                    
                    $fecha_partes = explode('/', $fecha_original);
                    if (count($fecha_partes) == 3) {
                        $fecha = $fecha_partes[2] . '-' . $fecha_partes[1] . '-' . $fecha_partes[0];
                    } else {
                        throw new Exception("Fecha inválida");
                    }
                    
                    $hora_texto = strtolower(str_replace('.', '', trim($hora_original)));
                    if (preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(a|p)\s*m/', $hora_texto, $matches)) {
                        $horas = intval($matches[1]);
                        $minutos = intval($matches[2]);
                        $segundos = isset($matches[3]) ? intval($matches[3]) : 0;
                        $periodo = $matches[4];
                        
                        if ($periodo == 'p' && $horas != 12) $horas += 12;
                        elseif ($periodo == 'a' && $horas == 12) $horas = 0;
                        
                        $hora = sprintf("%02d:%02d:%02d", $horas, $minutos, $segundos);
                    } else {
                        $hora = "12:00:00";
                    }
                    
                    if (stripos($red_social, 'face') !== false) $red_social = 'Facebook';
                    if (stripos($tipo_marketing, 'digit') !== false) $tipo_marketing = 'Digital';
                    else if (stripos($tipo_marketing, 'fis') !== false) $tipo_marketing = 'Fisico';
                    $condicion = strtoupper($condicion);
                    
                    $stmt = $conexion->prepare("INSERT INTO campanas (fecha, hora, proyecto, red_social, tipo_anuncio, tipo_marketing, duracion_anuncio, asesor, responsable, condicion, objetivo, costo_publicacion, cantidad_alcanzada, clientes, sincronizado_egreso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
                    
                    $stmt->bind_param("ssssssississsi", $fecha, $hora, $proyecto, $red_social, $tipo_anuncio, $tipo_marketing, $duracion_anuncio, $asesor, $responsable, $condicion, $objetivo, $costo_publicacion, $cantidad_alcanzada, $clientes);
                    
                    if ($stmt->execute()) {
                        $campana_id = $conexion->insert_id;
                        
                        if ($condicion === 'EJECUTADO' && $costo_publicacion > 0) {
                            $descripcion_egreso = "Campaña marketing - $red_social - ID: $campana_id [CSV]";
                            
                            $egreso_registrado = registrarEgresoEnProyecto($proyecto, $fecha, $costo_publicacion, $descripcion_egreso, $campana_id);
                            
                            if ($egreso_registrado) {
                                $sql_update = "UPDATE campanas SET sincronizado_egreso = 1 WHERE id = ?";
                                $stmt_update = $conexion->prepare($sql_update);
                                $stmt_update->bind_param("i", $campana_id);
                                $stmt_update->execute();
                                $stmt_update->close();
                            }
                        }
                        
                        $exitosas++;
                    } else {
                        throw new Exception($stmt->error);
                    }
                    
                    $stmt->close();
                    
                } catch (Exception $e) {
                    $fallidas++;
                    $errores[] = "Fila $fila_num: " . $e->getMessage();
                }
            }
            
            fclose($handle);
            unlink($temp_file);
            
            $mensaje = "✅ Carga completada: <strong>$exitosas campañas importadas</strong>";
            if ($fallidas > 0) {
                $mensaje .= ", <strong>$fallidas fallidas</strong>";
            }
        } else {
            $mensaje = "❌ Error al leer archivo CSV";
        }
    } else {
        $mensaje = "❌ Error al subir archivo";
    }
}

// Procesar el formulario cuando se envía (ETAPA 1 - PLANIFICACIÓN)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['guardar'])) {
    $fecha              = mysqli_real_escape_string($conexion, $_POST['fecha']);
    $hora               = mysqli_real_escape_string($conexion, $_POST['hora']);
    $proyectos_sel      = isset($_POST['proyecto']) ? (array)$_POST['proyecto'] : [];
    $red_social         = mysqli_real_escape_string($conexion, $_POST['red_social']);
    $tipo_anuncio       = mysqli_real_escape_string($conexion, $_POST['tipo_anuncio']);
    $tipo_marketing     = mysqli_real_escape_string($conexion, $_POST['tipo_marketing']);
    $duracion_anuncio   = intval($_POST['duracion_anuncio']);
    $asesor             = mysqli_real_escape_string($conexion, $_POST['asesor']);
    $responsable        = mysqli_real_escape_string($conexion, $_POST['responsable']);
    $condicion          = 'PENDIENTE'; // Por defecto PENDIENTE al crear
    $objetivo           = mysqli_real_escape_string($conexion, $_POST['objetivo']);
    $costo_publicacion  = floatval($_POST['costo_publicacion']); // Presupuesto estimado
    $cantidad_alcanzada = 0; // Se llenará después en ETAPA 2
    $clientes           = 0; // Se llenará después en ETAPA 2

    $mensajes_ok  = [];
    $mensajes_err = [];

    $num_proyectos      = count($proyectos_sel);
    $costo_por_proyecto = $num_proyectos > 1
        ? round($costo_publicacion / $num_proyectos, 2)
        : $costo_publicacion;

    foreach ($proyectos_sel as $proyecto_key) {
        $proyecto = mysqli_real_escape_string($conexion, $proyecto_key);

        $stmt = $conexion->prepare("INSERT INTO campanas (fecha, hora, proyecto, red_social, tipo_anuncio, tipo_marketing, duracion_anuncio, asesor, responsable, condicion, objetivo, costo_publicacion, cantidad_alcanzada, clientes, sincronizado_egreso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("ssssssississsi", $fecha, $hora, $proyecto, $red_social, $tipo_anuncio, $tipo_marketing, $duracion_anuncio, $asesor, $responsable, $condicion, $objetivo, $costo_por_proyecto, $cantidad_alcanzada, $clientes);

        if ($stmt->execute()) {
            $campana_id = $conexion->insert_id;

            if ($condicion === 'EJECUTADO' && $costo_por_proyecto > 0) {
                $descripcion_egreso = "Campaña de marketing - $red_social ($tipo_anuncio) - $objetivo - Campaña ID: $campana_id";
                $egreso_registrado  = registrarEgresoEnProyecto($proyecto, $fecha, $costo_por_proyecto, $descripcion_egreso, $campana_id);

                if ($egreso_registrado) {
                    $sql_update  = "UPDATE campanas SET sincronizado_egreso = 1 WHERE id = ?";
                    $stmt_update = $conexion->prepare($sql_update);
                    $stmt_update->bind_param("i", $campana_id);
                    $stmt_update->execute();
                    $stmt_update->close();
                    $mensajes_ok[] = "Campaña registrada y sincronizada con egresos de $proyecto (S/ " . number_format($costo_por_proyecto, 2, '.', ',') . ")";
                } else {
                    $mensajes_ok[] = "Campaña registrada pero sin sincronizar egresos de $proyecto (S/ " . number_format($costo_por_proyecto, 2, '.', ',') . ")";
                }
            } else {
                $sufijo = $num_proyectos > 1 ? " — S/ " . number_format($costo_por_proyecto, 2, '.', ',') . " c/u (total S/ " . number_format($costo_publicacion, 2, '.', ',') . " ÷ $num_proyectos)" : "";
                $mensajes_ok[] = "Campaña registrada para $proyecto$sufijo";
            }
        } else {
            $mensajes_err[] = "Error al registrar campaña para $proyecto: " . $stmt->error;
        }
        $stmt->close();
    }

    if (!empty($mensajes_ok))  $mensaje = implode('<br>', $mensajes_ok);
    if (!empty($mensajes_err)) $error   = implode('<br>', $mensajes_err);
}

// ===== ETAPA 2: COMPLETAR CAMPAÑA (después de ejecutarla) =====
if (isset($_POST['action']) && $_POST['action'] === 'completar_campana') {
    header('Content-Type: application/json');
    $campana_id         = intval($_POST['campana_id']);
    $condicion          = mysqli_real_escape_string($conexion, $_POST['condicion']);
    $monto_real         = floatval($_POST['monto_real']);
    $cantidad_alcanzada = intval($_POST['cantidad_alcanzada']);
    $clientes           = intval($_POST['clientes']);

    $stmt_upd = $conexion->prepare("UPDATE campanas SET condicion=?, costo_publicacion=?, cantidad_alcanzada=?, clientes=? WHERE id=?");
    $stmt_upd->bind_param("sdiis", $condicion, $monto_real, $cantidad_alcanzada, $clientes, $campana_id);
    $ok = $stmt_upd->execute();
    $stmt_upd->close();

    $sincronizado = false;
    if ($ok && $condicion === 'EJECUTADO' && $monto_real > 0) {
        $campana_data = $conexion->query("SELECT * FROM campanas WHERE id=$campana_id")->fetch_assoc();
        if ($campana_data && !$campana_data['sincronizado_egreso']) {
            $descripcion_egreso = "Campaña ejecutada - {$campana_data['red_social']} ({$campana_data['tipo_anuncio']}) - {$campana_data['objetivo']} - ID: $campana_id";
            $egreso_registrado = registrarEgresoEnProyecto($campana_data['proyecto'], $campana_data['fecha'], $monto_real, $descripcion_egreso, $campana_id);
            if ($egreso_registrado) {
                $conexion->query("UPDATE campanas SET sincronizado_egreso=1 WHERE id=$campana_id");
                $sincronizado = true;
            }
        }
    }

    echo json_encode(['success' => $ok, 'sincronizado' => $sincronizado]);
    exit;
}

// Sincronizar campañas pendientes
if (isset($_POST['sincronizar_pendientes'])) {
    $sql_pendientes = "SELECT * FROM campanas WHERE sincronizado_egreso = 0 AND condicion = 'EJECUTADO' AND costo_publicacion > 0";
    $result_pendientes = $conexion->query($sql_pendientes);
    
    $sincronizadas = 0;
    $errores = 0;
    
    while ($campana = $result_pendientes->fetch_assoc()) {
        $descripcion_egreso = "Campaña de marketing - " . $campana['red_social'] . " (" . $campana['tipo_anuncio'] . ") - " . $campana['objetivo'] . " - Campaña ID: " . $campana['id'];
        
        $egreso_registrado = registrarEgresoEnProyecto(
            $campana['proyecto'],
            $campana['fecha'],
            $campana['costo_publicacion'],
            $descripcion_egreso,
            $campana['id']
        );
        
        if ($egreso_registrado) {
            $sql_update = "UPDATE campanas SET sincronizado_egreso = 1 WHERE id = ?";
            $stmt_update = $conexion->prepare($sql_update);
            $stmt_update->bind_param("i", $campana['id']);
            $stmt_update->execute();
            $stmt_update->close();
            $sincronizadas++;
        } else {
            $errores++;
        }
    }
    
    $mensaje = "Sincronización completada: $sincronizadas campañas sincronizadas";
    if ($errores > 0) {
        $mensaje .= ", $errores errores";
    }
}
// Eliminar campaña
if (isset($_POST['eliminar_campana'])) {
    $id_campana = intval($_POST['id_campana']);
    
    // Obtener información de la campaña antes de eliminarla
    $sql_get = "SELECT * FROM campanas WHERE id = ?";
    $stmt_get = $conexion->prepare($sql_get);
    $stmt_get->bind_param("i", $id_campana);
    $stmt_get->execute();
    $result_get = $stmt_get->get_result();
    
    if ($campana = $result_get->fetch_assoc()) {
        $proyecto = $campana['proyecto'];
        
        // Si estaba sincronizada, intentar eliminar el egreso del proyecto
        if ($campana['sincronizado_egreso'] == 1 && isset($proyectos_config[$proyecto])) {
            $config = $proyectos_config[$proyecto];
            
            if ($config['sincronizar']) {
                $conexion_proyecto = crearConexion($config);
                
                if ($conexion_proyecto) {
                    // Eliminar egreso relacionado
                    $sql_delete_egreso = "DELETE FROM egresos WHERE campana_id = ?";
                    $stmt_delete_egreso = $conexion_proyecto->prepare($sql_delete_egreso);
                    $stmt_delete_egreso->bind_param("i", $id_campana);
                    $stmt_delete_egreso->execute();
                    $stmt_delete_egreso->close();
                    $conexion_proyecto->close();
                }
            }
        }
        
        // Eliminar la campaña
        $sql_delete = "DELETE FROM campanas WHERE id = ?";
        $stmt_delete = $conexion->prepare($sql_delete);
        $stmt_delete->bind_param("i", $id_campana);
        
        if ($stmt_delete->execute()) {
            $mensaje = "✅ Campaña eliminada correctamente" . 
                      ($campana['sincronizado_egreso'] == 1 ? " (incluyendo egreso del proyecto $proyecto)" : "");
        } else {
            $mensaje = "❌ Error al eliminar la campaña: " . $stmt_delete->error;
        }
        
        $stmt_delete->close();
    }
    $stmt_get->close();
}
// Eliminar TODAS las campañas
if (isset($_POST['eliminar_todas_campanas'])) {
    $sql_todas = "SELECT id, proyecto FROM campanas WHERE sincronizado_egreso = 1";
    $result_todas = $conexion->query($sql_todas);

    while ($c = $result_todas->fetch_assoc()) {
        if (isset($proyectos_config[$c['proyecto']])) {
            $config = $proyectos_config[$c['proyecto']];
            if ($config['sincronizar']) {
                $cx = crearConexion($config);
                if ($cx) {
                    $sd = $cx->prepare("DELETE FROM egresos WHERE campana_id = ?");
                    $sd->bind_param("i", $c['id']);
                    $sd->execute();
                    $sd->close();
                    $cx->close();
                }
            }
        }
    }

    if ($conexion->query("DELETE FROM campanas")) {
        $mensaje = "✅ Todas las campañas han sido eliminadas correctamente";
    } else {
        $mensaje = "❌ Error al eliminar las campañas: " . $conexion->error;
    }
}
// Verificar sincronización
if (isset($_POST['verificar_sincronizacion'])) {
    $sql_all_campaigns = "SELECT id, proyecto FROM campanas WHERE condicion = 'EJECUTADO' AND costo_publicacion > 0";
    $result_all = $conexion->query($sql_all_campaigns);
    
    $verificadas = 0;
    $actualizadas = 0;
    
    while ($campana = $result_all->fetch_assoc()) {
        $esta_sincronizada = verificarSincronizacionCampana($campana['id'], $campana['proyecto']);
        
        $sql_current = "SELECT sincronizado_egreso FROM campanas WHERE id = ?";
        $stmt_current = $conexion->prepare($sql_current);
        $stmt_current->bind_param("i", $campana['id']);
        $stmt_current->execute();
        $result_current = $stmt_current->get_result();
        $current_state = $result_current->fetch_assoc()['sincronizado_egreso'];
        $stmt_current->close();
        
        $nuevo_estado = $esta_sincronizada ? 1 : 0;
        
        if ($current_state != $nuevo_estado) {
            $sql_update = "UPDATE campanas SET sincronizado_egreso = ? WHERE id = ?";
            $stmt_update = $conexion->prepare($sql_update);
            $stmt_update->bind_param("ii", $nuevo_estado, $campana['id']);
            $stmt_update->execute();
            $stmt_update->close();
            $actualizadas++;
        }
        
        $verificadas++;
    }
    
    $mensaje = "Verificación completada: $verificadas campañas verificadas, $actualizadas estados actualizados";
}

// Calcular totales
$sql_totales = "SELECT 
                SUM(costo_publicacion) as costo_total,
                SUM(clientes) as total_clientes,
                COUNT(*) as total_campanas,
                SUM(CASE WHEN sincronizado_egreso = 1 THEN 1 ELSE 0 END) as sincronizadas
                FROM campanas";
$resultado_totales = $conexion->query($sql_totales);
$totales = $resultado_totales->fetch_assoc();
$costo_total = isset($totales['costo_total']) ? $totales['costo_total'] : 0;
$total_clientes = isset($totales['total_clientes']) ? $totales['total_clientes'] : 0;
$total_campanas = isset($totales['total_campanas']) ? $totales['total_campanas'] : 0;
$sincronizadas = isset($totales['sincronizadas']) ? $totales['sincronizadas'] : 0;
$costo_por_lead = ($total_clientes > 0) ? ($costo_total / $total_clientes) : 0;

// Obtener todas las campañas
$sql_listar = "SELECT *, 
               CASE WHEN sincronizado_egreso = 1 THEN 'Sí' ELSE 'No' END as estado_sync 
               FROM campanas ORDER BY fecha DESC, hora DESC";
$resultado = $conexion->query($sql_listar);

// Obtener resumen por proyecto
$sql_resumen_proyecto = "SELECT 
                        proyecto, 
                        SUM(costo_publicacion) as total_costo,
                        COUNT(*) as total_campanas,
                        SUM(CASE WHEN sincronizado_egreso = 1 THEN 1 ELSE 0 END) as sincronizadas
                        FROM campanas 
                        WHERE condicion = 'EJECUTADO'
                        GROUP BY proyecto 
                        ORDER BY total_costo DESC";
$resultado_resumen = $conexion->query($sql_resumen_proyecto);
$sql_anios = "SELECT DISTINCT anio FROM parrilla_contenidos ORDER BY anio DESC";
$resultado_anios = $conexion->query($sql_anios);
$anios_disponibles = [];
while ($row = $resultado_anios->fetch_assoc()) {
    $anios_disponibles[] = $row['anio'];
}
if (empty($anios_disponibles)) {
    $anios_disponibles[] = date('Y');
}

// Meses en español
$meses_es = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketing - Inmobiliaria Beatriz Campos</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(139, 71, 137, 0.2);
            border: 2px solid #E91E8C;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 3px solid #E91E8C;
            background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
            padding: 30px;
            border-radius: 15px;
        }

        .header h1 {
            background: linear-gradient(135deg, #E91E8C 0%, #F5B3D9 50%, #E91E8C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2.5rem;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(233, 30, 140, 0.3);
        }

        .sync-controls {
            display: flex;
            gap: 15px;
        }

        .btn-sync {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            border: 2px solid #E91E8C;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        .btn-sync:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.4);
            background: linear-gradient(135deg, #D91E6C, #E91E8C);
        }

        .btn-verify {
            background: linear-gradient(135deg, #ffffff, #f0f0f0);
            color: white;
            border: 2px solid #E91E8C;
        }

        .btn-verify:hover {
            background: linear-gradient(135deg, #f0f0f0, #ffffff);
        }

        .mensaje {
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            font-weight: 600;
            border-left: 5px solid #E91E8C;
        }

        .mensaje.exito {
            background: linear-gradient(135deg, #d4f4dd, #ffffff);
            border-left-color: #E91E8C;
            color: #2d3748;
        }

        .mensaje.error {
            background: linear-gradient(135deg, #ffe4e1, #ffffff);
            border-left-color: #dc3545;
            color: #721c24;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(139, 71, 137, 0.2);
            border: 2px solid #E91E8C;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(233, 30, 140, 0.1) 0%, transparent 70%);
            animation: rotate 10s linear infinite;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(233, 30, 140, 0.4);
            border-color: #F5B3D9;
        }

        .stat-value {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #E91E8C 0%, #F5B3D9 50%, #E91E8C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            z-index: 1;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            color: #ffffff;
            font-weight: 500;
            position: relative;
            z-index: 1;
        }

        .sync-stats {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
        }

        .sync-stats .stat-value {
            color: white;
            -webkit-text-fill-color: white;
        }

        .sync-stats .stat-label {
            color: #2d3748;
            opacity: 1;
        }

        .proyecto-resumen {
            background: linear-gradient(135deg, #ffffff, #f5f5f5);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 2px solid #E91E8C;
        }

        .proyecto-resumen h3 {
            color: #2d3748;
            margin-bottom: 25px;
            font-size: 1.6rem;
            font-weight: 700;
            background: linear-gradient(135deg, #E91E8C 0%, #F5B3D9 50%, #E91E8C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .proyecto-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 2px solid #f0f0f0;
            transition: all 0.3s ease;
        }

        .proyecto-item:hover {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), transparent);
            transform: translateX(5px);
        }

        .proyecto-item:last-child {
            border-bottom: none;
        }

        .proyecto-nombre {
            font-weight: 700;
            color: #2d3748;
            font-size: 1.1rem;
        }

        .proyecto-stats {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .sync-indicator {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .sync-si {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
        }

        .sync-no {
            background: linear-gradient(135deg, #8B4789, #6B2F6B);
            color: #ffffff;
            border: 1px solid #E91E8C;
        }

        /* FILTROS DE FECHA */
        .date-filters {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 2px solid #E91E8C;
        }

        .date-filters h3 {
            color: #2d3748;
            margin-bottom: 20px;
            font-size: 1.3rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .date-filters h3::before {
            content: '📅';
            font-size: 1.5rem;
        }

        .date-filter-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .date-btn {
            background: linear-gradient(135deg, #ffffff, #f0f0f0);
            color: #2d3748;
            border: 2px solid #E91E8C;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .date-btn:hover {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(233, 30, 140, 0.3);
        }

        .date-btn.active {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(233, 30, 140, 0.4);
        }

        .custom-date-range {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .custom-date-range label {
            font-weight: 600;
            color: #2d3748;
        }

        .custom-date-range input[type="date"] {
            padding: 10px 15px;
            border: 2px solid #E91E8C;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .custom-date-range input[type="date"]:focus {
            outline: none;
            border-color: #F5B3D9;
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.2);
        }

        .tab-container {
            margin-top: 30px;
        }

        .tabs {
            display: flex;
            background: linear-gradient(135deg, #8B4789, #6B2F6B);
            border-radius: 15px 15px 0 0;
            overflow: hidden;
            border: 2px solid #E91E8C;
            border-bottom: none;
        }

        .tab-btn {
            flex: 1;
            padding: 18px 30px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-weight: 700;
            color: #ffffff;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1rem;
        }

        .tab-btn.active {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
        }

        .tab-btn:hover:not(.active) {
            background: rgba(233, 30, 140, 0.2);
        }

        .tab-content {
            display: none;
            background: #ffffff;
            padding: 40px;
            border-radius: 0 0 15px 15px;
            border: 2px solid #E91E8C;
            border-top: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-container {
            max-width: 1100px;
            margin: 0 auto;
        }

        .form-container h2 {
            color: #2d3748;
            margin-bottom: 30px;
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #E91E8C 0%, #F5B3D9 50%, #E91E8C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 10px;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group select {
            padding: 14px;
            border: 2px solid #E91E8C;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #ffffff;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #F5B3D9;
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.2);
        }

        .btn-group {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 40px;
        }

        .btn-group button {
            padding: 16px 40px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 1rem;
        }

        .btn-group button[type="submit"] {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            border: 2px solid #E91E8C;
        }

        .btn-group button[type="submit"]:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #8B4789, #6B2F6B);
            color: #ffffff;
            border: 2px solid #E91E8C;
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #6B2F6B, #8B4789);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(139, 71, 137, 0.2);
        }

        .card {
            background: #ffffff;
            border-radius: 15px;
            padding: 35px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border: 2px solid #E91E8C;
        }

        .card h2 {
            color: #2d3748;
            margin-bottom: 30px;
            font-size: 2rem;
            font-weight: 700;
            background: linear-gradient(135deg, #E91E8C 0%, #F5B3D9 50%, #E91E8C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 20px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 12px 15px;
            border: 2px solid #E91E8C;
            border-radius: 10px;
            min-width: 160px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: #F5B3D9;
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.2);
        }

        .search-box input {
            padding: 12px 20px;
            border: 2px solid #E91E8C;
            border-radius: 10px;
            min-width: 250px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #F5B3D9;
            box-shadow: 0 0 0 3px rgba(233, 30, 140, 0.2);
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        table th {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: #E91E8C;
            padding: 18px 12px;
            text-align: left;
            font-weight: 700;
            position: sticky;
            top: 0;
            z-index: 10;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
            border-bottom: 3px solid #E91E8C;
        }

        table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.95rem;
            color: #2d3748;
        }

        table tbody tr {
            transition: all 0.3s ease;
        }

        table tbody tr:hover {
            background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), transparent);
            transform: translateX(3px);
        }

        .condicion-ejecutado {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .condicion-pendiente {
            background: linear-gradient(135deg, #ffffff, #f0f0f0);
            color: #2d3748;
            border: 2px solid #E91E8C;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .condicion-cancelado {
            background: linear-gradient(135deg, #8B4789, #6B2F6B);
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .proyecto-otros {
            background: linear-gradient(135deg, rgba(108, 117, 125, 0.1), transparent);
            border-left: 4px solid #6c757d;
        }

        .csv-upload-section {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(233, 30, 140, 0.3);
            border: 2px solid #E91E8C;
        }

        .csv-upload-section h3 {
            color: white;
            margin-bottom: 10px;
            font-size: 1.5rem;
            font-weight: 800;
        }

        .csv-upload-section p {
            color: #2d3748;
            font-size: 1rem;
            font-weight: 600;
        }

        .csv-upload-section button {
            background: linear-gradient(135deg, #E91E8C, #D91E6C);
            color: #E91E8C;
            padding: 14px 30px;
            border: 2px solid #E91E8C;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .csv-upload-section button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            background: linear-gradient(135deg, #8B4789, #6B2F6B);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .sync-controls {
                flex-direction: column;
                width: 100%;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .btn-group {
                flex-direction: column;
            }

            .table-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group {
                justify-content: center;
            }

            .date-filter-buttons {
                justify-content: center;
            }

            .custom-date-range {
                justify-content: center;
            }
        }
        .archivo-item {
    background: linear-gradient(135deg, #f8f9fa, #ffffff);
    border: 2px solid #E91E8C;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
}

.archivo-item:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 20px rgba(233, 30, 140, 0.2);
}

.archivo-info {
    flex: 1;
}

.archivo-nombre {
    font-weight: 700;
    font-size: 1.1rem;
    color: #2d3748;
    margin-bottom: 8px;
}

.archivo-detalles {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    font-size: 0.9rem;
    color: #666;
}

.archivo-acciones {
    display: flex;
    gap: 10px;
}

.btn-descargar {
    background: linear-gradient(135deg, #E91E8C, #D91E6C);
    color: white;
    padding: 10px 20px;
    border: 2px solid #E91E8C;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-descargar:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(233, 30, 140, 0.4);
}

.btn-eliminar {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: #ffffff;
    padding: 10px 20px;
    border: 2px solid #dc3545;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
    transition: all 0.3s ease;
}

.btn-eliminar:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
}

.no-archivos {
    text-align: center;
    padding: 40px;
    color: #6c757d;
    font-size: 1.1rem;
}


.archivo-item {
    flex-direction: column;
    align-items: stretch;
    gap: 15px;
}

.archivo-acciones {
    justify-content: stretch;
}
.btn-dashboard {
    background: linear-gradient(135deg, #8B4789, #6B2F6B) !important;
    color: #E91E8C !important;
    border: 2px solid #E91E8C !important;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.btn-dashboard:hover {
    background: linear-gradient(135deg, #6B2F6B, #3d3d3d) !important;
    color: #F5B3D9 !important;
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(233, 30, 140, 0.4);
}
.btn-preview {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: #ffffff;
    padding: 10px 20px;
    border: 2px solid #007bff;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 700;
    transition: all 0.3s ease;
}

.btn-preview:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 123, 255, 0.4);
}

/* Modal de previsualización */
.modal-preview {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    overflow: auto;
}

.modal-preview-content {
    position: relative;
    margin: 2% auto;
    padding: 0;
    width: 90%;
    max-width: 1200px;
    height: 90vh;
}

.modal-preview iframe,
.modal-preview img {
    width: 100%;
    height: 100%;
    border: none;
    border-radius: 10px;
    object-fit: contain;
    background: #ffffff;
}

.modal-preview-close {
    position: absolute;
    top: -40px;
    right: 0;
    color: #ffffff;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    background: #E91E8C;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    z-index: 10001;
}

.modal-preview-close:hover {
    background: #F5B3D9;
    color: white;
}

/* 📱 RESPONSIVE para móviles */
@media (max-width: 768px) {
    .modal-preview-content {
        width: 95%;
        height: 85vh;
        margin: 5% auto;
    }
    
    .modal-preview-close {
        top: 10px;
        right: 10px;
        width: 45px;
        height: 45px;
        font-size: 30px;
        background: rgba(233, 30, 140, 0.95);
    }
    
    .archivo-acciones {
        flex-direction: row !important;
        gap: 8px;
    }
    
    .btn-preview,
    .btn-descargar,
    .btn-eliminar {
        padding: 8px 12px;
        font-size: 0.85rem;
        flex: 1;
        min-width: 70px;
    }
}

/* 📱 Para pantallas muy pequeñas */
@media (max-width: 480px) {
    .modal-preview-content {
        width: 98%;
        height: 80vh;
        margin: 10% auto;
    }
    
    .modal-preview-close {
        width: 40px;
        height: 40px;
        font-size: 25px;
        top: 5px;
        right: 5px;
    }
    
    .btn-preview,
    .btn-descargar,
    .btn-eliminar {
        padding: 8px 10px;
        font-size: 0.8rem;
    }
}

    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="beatriz.png" alt="Inmobiliaria Beatriz Campos" style="height:80px;filter:brightness(0) invert(1);margin-right:15px;">
    <h1>🏆 Marketing - Inmobiliaria Beatriz Campos Premium</h1>
    <div class="sync-controls">
        <a href="loginguindales.php" class="btn-sync btn-dashboard">
            🏠 Volver al Dashboard
        </a>
        <form method="POST" style="display: inline;">
            <button type="submit" name="verificar_sincronizacion" class="btn-sync btn-verify">
                🔍 Verificar Estado
            </button>
        </form>
        <form method="POST" style="display: inline;">
            <button type="submit" name="sincronizar_pendientes" class="btn-sync">
                🔄 Sincronizar Pendientes
            </button>
        </form>
        <form method="POST" style="display: inline;" onsubmit="return confirm('⚠️ ¿Está seguro de eliminar TODAS las campañas? Esta acción no se puede deshacer y también eliminará los egresos sincronizados.');">
            <button type="submit" name="eliminar_todas_campanas" style="background: linear-gradient(135deg, #dc3545, #c82333); color: white; border: 2px solid #dc3545; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-weight: 700; font-size: 0.9rem; letter-spacing: 1px; text-transform: uppercase; transition: all 0.3s ease;">
                🗑️ Eliminar Todas
            </button>
        </form>
    </div>
</div>
        
        <?php if(isset($mensaje)): ?>
            <div class="mensaje <?php echo (strpos($mensaje, 'correctamente') !== false || strpos($mensaje, 'completada') !== false || strpos($mensaje, 'exitosamente') !== false) ? 'exito' : 'error'; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>
        
         <div class="date-filters" style="margin-bottom: 30px;">
            <h3>📊 Filtrar Estadísticas por Período</h3>
            
            <div class="date-filter-buttons">
                <button class="date-btn active" onclick="filtrarEstadisticas('todas', event)">Todas</button>
                <button class="date-btn" onclick="filtrarEstadisticas('hoy', event)">Hoy</button>
                <button class="date-btn" onclick="filtrarEstadisticas('semana', event)">Esta Semana</button>
                <button class="date-btn" onclick="filtrarEstadisticas('mes', event)">Este Mes</button>
                <button class="date-btn" onclick="filtrarEstadisticas('ultimo_mes', event)">Último Mes</button>
            </div>
            
            <div class="custom-date-range">
                <label>Rango Personalizado:</label>
                <input type="date" id="fechaDesdeStats" placeholder="Desde">
                <label>hasta</label>
                <input type="date" id="fechaHastaStats" placeholder="Hasta">
                <button class="date-btn" onclick="filtrarEstadisticasPersonalizado()">Aplicar</button>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-value" id="statCostoTotal">S/. <?php echo number_format($costo_total, 2, '.', ','); ?></div>
                <div class="stat-label">Inversión Total en Campañas</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="statTotalLeads"><?php echo number_format($total_clientes); ?></div>
                <div class="stat-label">Total de Leads Generados</div>
            </div>
            <div class="stat-card">
                <div class="stat-value" id="statCostoPorLead">S/. <?php echo number_format($costo_por_lead, 2, '.', ','); ?></div>
                <div class="stat-label">Costo Promedio por Lead</div>
            </div>
            <div class="stat-card sync-stats">
                <div class="stat-value" id="statSincronizadas"><?php echo $sincronizadas; ?>/<?php echo $total_campanas; ?></div>
                <div class="stat-label">Campañas Sincronizadas</div>
            </div>
        </div>
        <!-- Resumen por proyecto -->
        <?php if ($resultado_resumen->num_rows > 0): ?>
        <div class="proyecto-resumen">
            <h3>💼 Resumen de Gastos por Proyecto</h3>
            <?php while($proyecto = $resultado_resumen->fetch_assoc()): ?>
                <div class="proyecto-item">
                    <div class="proyecto-nombre">
                        <?php echo htmlspecialchars($proyecto['proyecto']); ?>
                       
                    </div>
                    <div class="proyecto-stats">
                        <span style="font-weight: 700; font-size: 1.1rem;">S/. <?php echo number_format($proyecto['total_costo'], 2, '.', ','); ?></span>
                        <span style="font-weight: 600;"><?php echo $proyecto['total_campanas']; ?> campañas</span>
                        <span class="sync-indicator <?php echo ($proyecto['sincronizadas'] == $proyecto['total_campanas']) ? 'sync-si' : 'sync-no'; ?>">
                            <?php echo $proyecto['sincronizadas']; ?>/<?php echo $proyecto['total_campanas']; ?> sincronizadas
                        </span>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tab-container">
            <div class="tabs">
                <button class="tab-btn active" onclick="openTab(event, 'nueva-campana')">Nueva Campaña</button>
<button class="tab-btn" onclick="openTab(event, 'listado-campanas')">Listado de Campañas</button>
<button class="tab-btn" onclick="openTab(event, 'parrilla-contenidos')">📅 Parrilla de Contenido por Mes</button>
                
            </div>
            
            <!-- Tab de Nueva Campaña -->
            <div id="nueva-campana" class="tab-content active">
                <div class="form-container">
                    <h2>📝 Registrar Nueva Campaña</h2>
                    
                    <!-- Botón carga masiva CSV -->
                    <div class="csv-upload-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                            <div>
                                <h3>📊 Carga Masiva de Campañas</h3>
                                <p>Sube un archivo CSV/Excel y carga todas las campañas automáticamente</p>
                            </div>
                            <div>
                                <form method="POST" enctype="multipart/form-data" style="display: inline;">
                                    <input type="file" id="csvFile" name="csvFile" accept=".csv" style="display: none;" onchange="this.form.submit()">
                                    <button type="button" onclick="document.getElementById('csvFile').click()">
                                        📤 Seleccionar Archivo CSV
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div style="background: linear-gradient(135deg, rgba(233, 30, 140, 0.1), transparent); padding: 20px; border-radius: 10px; margin-bottom: 25px; border-left: 4px solid #E91E8C;">
                       <strong>ℹ️ Información:</strong> Las campañas marcadas como "EJECUTADO" se sincronizarán automáticamente con los egresos del proyecto correspondiente.
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="fecha">Fecha:</label>
                                <input type="date" id="fecha" name="fecha" required>
                            </div>
                            <div class="form-group">
                                <label for="hora">Hora:</label>
                                <input type="time" id="hora" name="hora" required>
                            </div>
                            <div class="form-group">
                                <label for="proyecto">Proyecto: <small style="font-weight:400;color:#aaa;">(Ctrl+clic para varios)</small></label>
                                <select id="proyecto" name="proyecto[]" multiple required onchange="mostrarAvisoSincronizacion()" size="<?php echo count($proyectos_config); ?>" style="min-height:120px;">
                                    <?php foreach ($proyectos_config as $key => $proj): ?>
                                    <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($proj['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="red_social">Red Social:</label>
                                <select id="red_social" name="red_social" required>
                                    <option value="">Seleccionar</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Instagram">Instagram</option>
                                    <option value="TikTok">TikTok</option>
                                    <option value="LinkedIn">LinkedIn</option>
                                    <option value="YouTube">YouTube</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tipo_anuncio">Tipo de Anuncio:</label>
                                <select id="tipo_anuncio" name="tipo_anuncio" required>
                                    <option value="">Seleccionar</option>
                                    <option value="Video">Video</option>
                                    <option value="Estatico">Estático</option>
                                    <option value="Carrusel">Carrusel</option>
                                    <option value="Historia">Historia</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="tipo_marketing">Tipo de Marketing:</label>
                                <select id="tipo_marketing" name="tipo_marketing" required>
                                    <option value="">Seleccionar</option>
                                    <option value="Digital">Digital</option>
                                    <option value="Fisico">Físico</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="duracion_anuncio">Días de Anuncio:</label>
                                <select id="duracion_anuncio" name="duracion_anuncio" required>
                                    <option value="">Seleccionar</option>
                                    <option value="0">Indefinido</option>
                                    <?php for ($d = 1; $d <= 30; $d++): ?>
                                    <option value="<?php echo $d; ?>"><?php echo $d; ?> día<?php echo $d > 1 ? 's' : ''; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="asesor">Asesor:</label>
                                <select id="asesor" name="asesor" required>
                                    <option value="">Seleccionar</option>
                                    <?php foreach ($usuarios_responsables as $usr): ?>
                                    <option value="<?php echo htmlspecialchars($usr); ?>"><?php echo htmlspecialchars($usr); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="responsable">Responsable:</label>
                                <select id="responsable" name="responsable" required>
                                    <option value="">Seleccionar</option>
                                    <?php foreach ($usuarios_responsables as $usr): ?>
                                    <option value="<?php echo htmlspecialchars($usr); ?>"><?php echo htmlspecialchars($usr); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="objetivo">Objetivo de la campaña:</label>
                                <input type="text" id="objetivo" name="objetivo" required>
                            </div>
                            <div class="form-group">
                                <label for="costo_publicacion">💰 Presupuesto Estimado (S/.):</label>
                                <input type="text" inputmode="decimal" id="costo_publicacion" name="costo_publicacion" step="0.01" min="0" required placeholder="0.00" oninput="mostrarAvisoSincronizacion()">
                            </div>
                        </div>

                        <div style="background: linear-gradient(135deg, rgba(33,150,243,0.1), transparent); padding: 15px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #2196F3;">
                            <strong>ℹ️ Etapa 1 - Planificación:</strong> Solo registra los datos básicos de la campaña. El monto real, leads y resultados se agregarán después de ejecutarla usando el botón <strong>"✅ Completar"</strong> en el listado.
                        </div>

                        <div class="btn-group">
                            <button type="reset" class="btn-secondary">Limpiar Formulario</button>
                            <button type="submit" name="guardar">📋 Guardar Campaña (Planificada)</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Tab de Listado de Campañas -->
            <div id="listado-campanas" class="tab-content">
                <div class="card">
                    <h2>📋 Listado de Campañas</h2>
                    
                    <!-- FILTROS DE FECHA -->
                    <div class="date-filters">
                        <h3>Filtrar por Fecha</h3>
                        
                        <div class="date-filter-buttons">
                            <button class="date-btn active" onclick="filtrarPorFecha('todas', event)">Todas</button>
                            <button class="date-btn" onclick="filtrarPorFecha('hoy', event)">Hoy</button>
                            <button class="date-btn" onclick="filtrarPorFecha('semana', event)">Esta Semana</button>
                            <button class="date-btn" onclick="filtrarPorFecha('mes', event)">Este Mes</button>
                            <button class="date-btn" onclick="filtrarPorFecha('ultimo_mes', event)">Último Mes</button>
                        </div>
                        
                        <div class="custom-date-range">
                            <label>Rango Personalizado:</label>
                            <input type="date" id="fechaDesde" placeholder="Desde">
                            <label>hasta</label>
                            <input type="date" id="fechaHasta" placeholder="Hasta">
                            <button class="date-btn" onclick="filtrarPorRangoPersonalizado()">Aplicar</button>
                        </div>
                    </div>
                    
                    <div class="table-controls">
                        <div class="filter-group" style="width:100%;">
                            <select id="filtroProyecto" class="filter-select">
                                <option value="">Todos los proyectos</option>
                                <?php foreach ($proyectos_config as $key => $proj): ?>
                                <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($proj['name']); ?></option>
                                <?php endforeach; ?>
                                <option value="Otros">Otros</option>
                            </select>

                            <select id="filtroSincronizacion" class="filter-select">
                                <option value="">Todas las campañas</option>
                                <option value="Si">Sincronizadas</option>
                                <option value="No">No sincronizadas</option>
                            </select>

                            <select id="filtroCondicion" class="filter-select">
                                <option value="">Todas las condiciones</option>
                                <option value="EJECUTADO">Ejecutado</option>
                                <option value="PENDIENTE">Pendiente</option>
                                <option value="CANCELADO">Cancelado</option>
                            </select>

                            <select id="filtroResponsable" class="filter-select">
                                <option value="">Todos los responsables</option>
                                <?php foreach ($usuarios_responsables as $usr): ?>
                                <option value="<?php echo htmlspecialchars($usr); ?>"><?php echo htmlspecialchars($usr); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <button onclick="exportarCSV()" style="background: linear-gradient(135deg, #E91E8C, #D91E6C); padding: 12px 20px; font-size: 0.9rem; color: white; border: 2px solid #E91E8C; border-radius: 10px; cursor: pointer; font-weight: 700;">
                                📊 Exportar a CSV
                            </button>
                        </div>
                        <div class="search-box">
                            <input type="text" id="buscarCampana" placeholder="🔍 Buscar campaña...">
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table id="tablaCampanas">
                            <thead>
                                <tr>
                                    <th style="width: 7%">Fecha</th>
                                    <th style="width: 5%">Hora</th>
                                    <th style="width: 9%">Proyecto</th>
                                    <th style="width: 8%">Red Social</th>
                                    <th style="width: 7%">Tipo</th>
                                    <th style="width: 6%">Marketing</th>
                                    <th style="width: 5%">Días</th>
                                    <th style="width: 7%">Asesor</th>
                                    <th style="width: 7%">Responsable</th>
                                    <th style="width: 7%">Condición</th>
                                    <th style="width: 5%">Objetivo</th>
                                    <th style="width: 7%">Costo</th>
                                    <th style="width: 7%">Alcance</th>
                                    <th style="width: 6%">Leads</th>
                                    <th style="width: 6%">Sincronizado</th>
                                    <th style="width: 7%">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resultado->num_rows > 0): ?>
                                    <?php while($fila = $resultado->fetch_assoc()): ?>
                                        <tr class="red-social-<?php echo strtolower($fila['red_social']); ?> proyecto-<?php echo strtolower(str_replace(' ', '-', $fila['proyecto'])); ?> <?php echo $fila['proyecto'] === 'Otros' ? 'proyecto-otros' : ''; ?>"
                                            data-proyecto="<?php echo htmlspecialchars($fila['proyecto']); ?>"
                                            data-condicion="<?php echo htmlspecialchars($fila['condicion']); ?>"
                                            data-responsable="<?php echo htmlspecialchars($fila['responsable'] ?? ''); ?>"
                                            data-sincronizado="<?php echo htmlspecialchars($fila['estado_sync']); ?>"
                                            data-fecha="<?php echo $fila['fecha']; ?>">
                                            <td><?php echo date('d/m/Y', strtotime($fila['fecha'])); ?></td>
                                            <td><?php echo substr($fila['hora'], 0, 5); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($fila['proyecto']); ?>
                                                <?php if($fila['proyecto'] === 'Otros'): ?>
                                                    <span style="color: #6c757d; font-size: 0.8rem;">*</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($fila['red_social']); ?></td>
                                            <td><?php echo htmlspecialchars($fila['tipo_anuncio']); ?></td>
                                            <td><?php echo htmlspecialchars($fila['tipo_marketing'] ?? 'No especificado'); ?></td>
                                            <td><?php echo $fila['duracion_anuncio'] == 0 ? '<em>Indefinido</em>' : $fila['duracion_anuncio'] . ' días'; ?></td>
                                            <td><?php echo htmlspecialchars($fila['asesor']); ?></td>
                                            <td><?php echo htmlspecialchars($fila['responsable'] ?? 'No asignado'); ?></td>
                                            <td><span class="condicion-<?php echo strtolower($fila['condicion']); ?>"><?php echo htmlspecialchars($fila['condicion']); ?></span></td>
                                            <td title="<?php echo htmlspecialchars($fila['objetivo']); ?>"><?php echo htmlspecialchars(strlen($fila['objetivo']) > 20 ? substr($fila['objetivo'], 0, 20).'...' : $fila['objetivo']); ?></td>
                                            <td style="font-weight: 700;">S/. <?php echo number_format($fila['costo_publicacion'], 2, '.', ','); ?></td>
                                            <td><?php echo number_format($fila['cantidad_alcanzada']); ?></td>
                                            <td style="font-weight: 700; color: #E91E8C;"><?php echo $fila['clientes']; ?></td>
<td>
                                                <span class="sync-indicator <?php echo ($fila['estado_sync'] == 'Sí') ? 'sync-si' : 'sync-no'; ?>">
                                                    <?php echo $fila['estado_sync']; ?>
                                                    <?php if($fila['proyecto'] === 'Otros' && $fila['estado_sync'] == 'Sí'): ?>
                                                        <span style="font-size: 0.8rem;">*</span>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                           <td style="white-space:nowrap;">
    <?php if ($fila['condicion'] !== 'EJECUTADO'): ?>
    <button type="button" class="btn-completar" onclick="abrirModalCompletar(<?php echo htmlspecialchars(json_encode($fila)); ?>)" style="padding:6px 12px; font-size:0.8rem; background:#28a745; color:#fff; border:none; border-radius:5px; cursor:pointer; margin-bottom:4px; display:block; width:100%;">
        ✅ Completar
    </button>
    <?php endif; ?>
    <form method="POST" style="display: inline;" onsubmit="return confirmarEliminacion('<?php echo htmlspecialchars($fila['proyecto']); ?>', <?php echo $fila['costo_publicacion']; ?>, <?php echo $fila['sincronizado_egreso']; ?>);">
        <input type="hidden" name="id_campana" value="<?php echo $fila['id']; ?>">
        <button type="submit" name="eliminar_campana" class="btn-eliminar" style="padding: 6px 12px; font-size: 0.8rem; display:block; width:100%;">
            🗑️ Eliminar
        </button>
    </form>
</td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="15" style="text-align: center; padding: 30px; font-size: 1.1rem; color: #6c757d;">No hay campañas registradas</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 20px; font-size: 0.95rem; color: #6c757d; font-weight: 600;">
                        <strong>*</strong> Proyecto "Otros" - Se sincroniza en base de datos u188616411_prueba2
                    </div>
                </div>
            </div>
            <div id="parrilla-contenidos" class="tab-content">
    <div class="card">
        <h2>📅 Parrilla de Contenido por Mes</h2>
        
        <!-- Formulario para subir archivos -->
        <div class="csv-upload-section" style="margin-bottom: 30px;">
            <h3>📤 Subir Parrilla de Contenidos</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Mes:</label>
                        <select name="mes_parrilla" required>
                            <option value="">Seleccionar mes</option>
                            <?php foreach($meses_es as $num => $nombre): ?>
                                <option value="<?php echo $num; ?>" <?php echo (date('n') == $num) ? 'selected' : ''; ?>><?php echo $nombre; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Año:</label>
                        <select name="anio_parrilla" required>
                            <?php for($i = date('Y'); $i >= date('Y') - 5; $i--): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Proyecto:</label>
                        <select name="proyecto_parrilla">
                            <option value="">Todos los proyectos</option>
                            <?php foreach ($proyectos_config as $key => $proj): ?>
                            <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($proj['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Responsable:</label>
                        <select name="responsable_parrilla">
                            <option value="">Sin asignar</option>
                            <?php foreach ($usuarios_responsables as $usr): ?>
                            <option value="<?php echo htmlspecialchars($usr); ?>"><?php echo htmlspecialchars($usr); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label>Descripción:</label>
                    <textarea name="descripcion_parrilla" placeholder="Descripción opcional de la parrilla de contenidos"></textarea>
                </div>
                
                <div class="form-group" style="margin-top: 20px;">
                    <label>Archivos (puede seleccionar múltiples archivos):</label>
                    <input type="file" name="archivos_parrilla[]" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip,.rar" style="padding: 14px; border: 2px solid #E91E8C; border-radius: 10px;">
                    <small style="color: #666; margin-top: 5px; display: block;">Formatos permitidos: PDF, Word, Excel, PowerPoint, imágenes, ZIP, RAR</small>
                </div>
                
                <div class="btn-group">
                    <button type="submit" name="subir_parrilla">Subir Archivos</button>
                </div>
            </form>
        </div>
        
        <!-- Filtros para visualización -->
        <div class="date-filters">
            <h3>Filtrar Parrilla de Contenidos</h3>
            
            <div class="filter-group">
                <select id="filtroMesParrilla" class="filter-select">
                    <option value="">Todos los meses</option>
                    <?php foreach($meses_es as $num => $nombre): ?>
                        <option value="<?php echo $num; ?>"><?php echo $nombre; ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="filtroAnioParrilla" class="filter-select">
                    <option value="">Todos los años</option>
                    <?php foreach($anios_disponibles as $anio): ?>
                        <option value="<?php echo $anio; ?>"><?php echo $anio; ?></option>
                    <?php endforeach; ?>
                </select>
                
                <select id="filtroProyectoParrilla" class="filter-select">
                    <option value="">Todos los proyectos</option>
                    <option value="Apata 1">Apata 1</option>
                    <option value="Apata 2">Apata 2</option>
                    <option value="Los Guindales">Los Guindales</option>
                    <option value="La Codiciada">La Codiciada</option>
                    <option value="La Hacienda">La Hacienda</option>
                    <option value="Mito">Mito</option>
                    <option value="Pedregal">Pedregal</option>
                    <option value="Pilcomayo">Pilcomayo</option>
                    <option value="Orcotuna">Orcotuna</option>
                    <option value="Sicaya">Sicaya</option>
                    <option value="Otros">Otros</option>
                </select>
                
                <select id="filtroResponsableParrilla" class="filter-select">
                    <option value="">Todos los responsables</option>
                    <?php foreach ($usuarios_responsables as $usr): ?>
                    <option value="<?php echo htmlspecialchars($usr); ?>"><?php echo htmlspecialchars($usr); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <!-- Listado de archivos -->
        <div id="listaArchivosParrilla">
            <?php
            $sql_archivos = "SELECT * FROM parrilla_contenidos ORDER BY anio DESC, mes DESC, fecha_subida DESC";
            $resultado_archivos = $conexion->query($sql_archivos);
            
            if ($resultado_archivos->num_rows > 0):
                while($archivo = $resultado_archivos->fetch_assoc()):
            ?>
                <div class="archivo-item" 
                     data-mes="<?php echo $archivo['mes']; ?>"
                     data-anio="<?php echo $archivo['anio']; ?>"
                     data-proyecto="<?php echo htmlspecialchars($archivo['proyecto']); ?>"
                     data-responsable="<?php echo htmlspecialchars($archivo['responsable']); ?>">
                    <div class="archivo-info">
                        <div class="archivo-nombre">
                            📄 <?php echo htmlspecialchars($archivo['nombre_archivo']); ?>
                        </div>
                        <div class="archivo-detalles">
                            <span><strong>Mes:</strong> <?php echo $meses_es[$archivo['mes']]; ?> <?php echo $archivo['anio']; ?></span>
                            <?php if($archivo['proyecto']): ?>
                                <span><strong>Proyecto:</strong> <?php echo htmlspecialchars($archivo['proyecto']); ?></span>
                            <?php endif; ?>
                            <?php if($archivo['responsable']): ?>
                                <span><strong>Responsable:</strong> <?php echo htmlspecialchars($archivo['responsable']); ?></span>
                            <?php endif; ?>
                            <span><strong>Tamaño:</strong> <?php echo number_format($archivo['tamanio_archivo'] / 1024, 2, '.', ','); ?> KB</span>
                            <span><strong>Subido:</strong> <?php echo date('d/m/Y H:i', strtotime($archivo['fecha_subida'])); ?></span>
                        </div>
                        <?php if($archivo['descripcion']): ?>
                            <div style="margin-top: 8px; color: #666; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($archivo['descripcion']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="archivo-acciones">
    <button onclick="previsualizarArchivo('<?php echo htmlspecialchars($archivo['ruta_archivo']); ?>', '<?php echo htmlspecialchars($archivo['tipo_archivo']); ?>', '<?php echo htmlspecialchars($archivo['nombre_archivo']); ?>')" class="btn-preview">
        👁️ Ver
    </button>
    <a href="<?php echo htmlspecialchars($archivo['ruta_archivo']); ?>" download class="btn-descargar">
        ⬇️ Descargar
    </a>
    <form method="POST" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este archivo?');">
                        <form method="POST" style="display: inline;" onsubmit="return confirm('¿Está seguro de eliminar este archivo?');">
                            <input type="hidden" name="id_parrilla" value="<?php echo $archivo['id']; ?>">
                            <button type="submit" name="eliminar_parrilla" class="btn-eliminar">
                                🗑️ Eliminar
                            </button>
                        </form>
                    </div>
                </div>
            <?php 
                endwhile;
            else:
            ?>
                <div class="no-archivos">
                    📂 No hay archivos de parrilla de contenidos subidos aún
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

        </div>
    </div>
    
    <script>
        // Establecer fecha y hora actual
        document.addEventListener('DOMContentLoaded', function() {
            var today = new Date();
            var dd = String(today.getDate()).padStart(2, '0');
            var mm = String(today.getMonth() + 1).padStart(2, '0');
            var yyyy = today.getFullYear();
            
            today = yyyy + '-' + mm + '-' + dd;
            document.getElementById('fecha').value = today;
            
            var now = new Date();
            var hours = String(now.getHours()).padStart(2, '0');
            var minutes = String(now.getMinutes()).padStart(2, '0');
            document.getElementById('hora').value = hours + ':' + minutes;
            
            setupTableFilters();
            mostrarAvisoSincronizacion();
            setupParrillaFilters();
        });
        
        // Función para mostrar aviso de sincronización
        function mostrarAvisoSincronizacion() {
            const condicion = document.getElementById('condicion').value;
            const costo = parseMiles(document.getElementById('costo_publicacion').value) || 0;
            const aviso = document.getElementById('aviso-sincronizacion');
            const proyectoSelect = document.getElementById('proyecto');
            const seleccionados = proyectoSelect ? Array.from(proyectoSelect.selectedOptions) : [];
            const numProy = seleccionados.length || 1;
            const costoPorProy = numProy > 1 ? (costo / numProy) : costo;

            if (costo > 0 && numProy > 1) {
                const nombres = seleccionados.map(o => o.text).join(', ');
                aviso.style.display = 'block';
                aviso.innerHTML = '<strong>💡 Presupuesto dividido:</strong> S/ ' + fmtMiles(costo)
                    + ' ÷ ' + numProy + ' proyectos = <strong>S/ ' + fmtMiles(costoPorProy)
                    + ' por proyecto</strong><br><small>Proyectos: ' + nombres + '</small>'
                    + (condicion === 'EJECUTADO' ? '<br><strong>⚡</strong> Se sincronizará con egresos de cada proyecto.' : '');
            } else if (condicion === 'EJECUTADO' && costo > 0) {
                aviso.style.display = 'block';
                aviso.innerHTML = '<strong>⚡ Sincronización Automática:</strong> Esta campaña se sincronizará automáticamente con los egresos del proyecto seleccionado.';
            } else {
                aviso.style.display = 'none';
            }
        }
        
        // Función para cambiar entre tabs
        function openTab(evt, tabName) {
            var i, tabContent, tabBtns;
            
            tabContent = document.getElementsByClassName("tab-content");
            for (i = 0; i < tabContent.length; i++) {
                tabContent[i].style.display = "none";
                tabContent[i].className = tabContent[i].className.replace(" active", "");
            }
            
            tabBtns = document.getElementsByClassName("tab-btn");
            for (i = 0; i < tabBtns.length; i++) {
                tabBtns[i].className = tabBtns[i].className.replace(" active", "");
            }
            
            document.getElementById(tabName).style.display = "block";
            document.getElementById(tabName).className += " active";
            evt.currentTarget.className += " active";
        }
        
        // Configurar filtros de tabla
        function setupTableFilters() {
            const filtroProyecto = document.getElementById('filtroProyecto');
            const filtroSincronizacion = document.getElementById('filtroSincronizacion');
            const filtroCondicion = document.getElementById('filtroCondicion');
            const filtroResponsable = document.getElementById('filtroResponsable');
            const buscarInput = document.getElementById('buscarCampana');
            const tabla = document.getElementById('tablaCampanas');
            
            if (!tabla || !filtroProyecto || !filtroSincronizacion || !filtroCondicion || !buscarInput) return;
            
            const filas = tabla.querySelectorAll('tbody tr');
            
            function aplicarFiltros() {
                const proyectoSeleccionado = filtroProyecto.value;
                const sincronizacionSeleccionada = filtroSincronizacion.value;
                const condicionSeleccionada = filtroCondicion.value;
                const responsableSeleccionado = filtroResponsable.value;
                const textoBusqueda = buscarInput.value.toLowerCase();
                
                filas.forEach(fila => {
                    if (fila.cells.length < 10) return;
                    
                    const proyecto = fila.getAttribute('data-proyecto') || '';
                    const condicion = fila.getAttribute('data-condicion') || '';
                    const responsable = fila.getAttribute('data-responsable') || '';
                    const sincronizado = fila.getAttribute('data-sincronizado') || '';
                    const textoFila = fila.textContent.toLowerCase();
                    
                    const coincideProyecto = proyectoSeleccionado === '' || proyecto === proyectoSeleccionado;
                    const coincideCondicion = condicionSeleccionada === '' || condicion === condicionSeleccionada;
                    const coincideResponsable = responsableSeleccionado === '' || responsable === responsableSeleccionado;
                    const coincideSincronizacion = sincronizacionSeleccionada === '' || sincronizado === sincronizacionSeleccionada;
                    const coincideTexto = textoBusqueda === '' || textoFila.includes(textoBusqueda);
                    
                    if (coincideProyecto && coincideCondicion && coincideResponsable && coincideSincronizacion && coincideTexto) {
                        fila.style.display = '';
                    } else {
                        fila.style.display = 'none';
                    }
                });
            }
            
            filtroProyecto.addEventListener('change', aplicarFiltros);
            filtroSincronizacion.addEventListener('change', aplicarFiltros);
            filtroCondicion.addEventListener('change', aplicarFiltros);
            filtroResponsable.addEventListener('change', aplicarFiltros);
            buscarInput.addEventListener('input', aplicarFiltros);
        }
        
        // FUNCIONES PARA FILTROS DE FECHA
        function filtrarPorFecha(periodo, event) {
            const tabla = document.getElementById('tablaCampanas');
            const filas = tabla.querySelectorAll('tbody tr');
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            
            // Actualizar botones activos
            document.querySelectorAll('.date-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            filas.forEach(fila => {
                if (fila.cells.length < 10) return;
                
                const fechaCampana = new Date(fila.getAttribute('data-fecha'));
                fechaCampana.setHours(0, 0, 0, 0);
                
                let mostrar = false;
                
                switch(periodo) {
                    case 'todas':
                        mostrar = true;
                        break;
                        
                    case 'hoy':
                        mostrar = fechaCampana.getTime() === hoy.getTime();
                        break;
                        
                    case 'semana':
                        const inicioSemana = new Date(hoy);
                        inicioSemana.setDate(hoy.getDate() - hoy.getDay());
                        const finSemana = new Date(inicioSemana);
                        finSemana.setDate(inicioSemana.getDate() + 6);
                        mostrar = fechaCampana >= inicioSemana && fechaCampana <= finSemana;
                        break;
                        
                    case 'mes':
                        mostrar = fechaCampana.getMonth() === hoy.getMonth() && 
                                 fechaCampana.getFullYear() === hoy.getFullYear();
                        break;
                        
                    case 'ultimo_mes':
                        const hace30Dias = new Date(hoy);
                        hace30Dias.setDate(hoy.getDate() - 30);
                        mostrar = fechaCampana >= hace30Dias && fechaCampana <= hoy;
                        break;
                }
                
                if (mostrar) {
                    fila.style.display = '';
                } else {
                    fila.style.display = 'none';
                }
            });
        }
        
        function filtrarPorRangoPersonalizado() {
            const fechaDesde = document.getElementById('fechaDesde').value;
            const fechaHasta = document.getElementById('fechaHasta').value;
            
            if (!fechaDesde || !fechaHasta) {
                alert('Por favor, selecciona ambas fechas');
                return;
            }
            
            const desde = new Date(fechaDesde);
            const hasta = new Date(fechaHasta);
            
            if (desde > hasta) {
                alert('La fecha inicial no puede ser mayor que la fecha final');
                return;
            }
            
            const tabla = document.getElementById('tablaCampanas');
            const filas = tabla.querySelectorAll('tbody tr');
            
            // Desactivar todos los botones de período
            document.querySelectorAll('.date-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            filas.forEach(fila => {
                if (fila.cells.length < 10) return;
                
                const fechaCampana = new Date(fila.getAttribute('data-fecha'));
                
                if (fechaCampana >= desde && fechaCampana <= hasta) {
                    fila.style.display = '';
                } else {
                    fila.style.display = 'none';
                }
            });
        }
        
        // Función para exportar a CSV
        function exportarCSV() {
            const tabla = document.getElementById('tablaCampanas');
            if (!tabla) return;
            
            let csv = [];
            const filas = tabla.querySelectorAll('tr');
            
            filas.forEach(fila => {
                if (fila.style.display !== 'none') {
                    const celdas = fila.querySelectorAll('th, td');
                    const filaCSV = [];
                    
                    celdas.forEach(celda => {
                        let texto = celda.textContent.trim().replace(/"/g, '""');
                        filaCSV.push(`"${texto}"`);
                    });
                    
                    csv.push(filaCSV.join(','));
                }
            });
            
            const csvString = csv.join('\n');
            const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            
            link.setAttribute('href', url);
            link.setAttribute('download', 'campanas_marketing_leon_' + new Date().toISOString().split('T')[0] + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
         function filtrarEstadisticas(periodo, event) {
            const tabla = document.getElementById('tablaCampanas');
            const filas = tabla.querySelectorAll('tbody tr');
            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0);
            
            // Actualizar botones activos
            document.querySelectorAll('.date-filter-buttons .date-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (event) event.target.classList.add('active');
            
            let costoTotal = 0;
            let leadsTotal = 0;
            let campanasTotal = 0;
            let sincronizadas = 0;
            
            filas.forEach(fila => {
                if (fila.cells.length < 10) return;
                
                const fechaCampana = new Date(fila.getAttribute('data-fecha'));
                fechaCampana.setHours(0, 0, 0, 0);
                
                let incluir = false;
                
                switch(periodo) {
                    case 'todas':
                        incluir = true;
                        break;
                        
                    case 'hoy':
                        incluir = fechaCampana.getTime() === hoy.getTime();
                        break;
                        
                    case 'semana':
                        const inicioSemana = new Date(hoy);
                        inicioSemana.setDate(hoy.getDate() - hoy.getDay());
                        const finSemana = new Date(inicioSemana);
                        finSemana.setDate(inicioSemana.getDate() + 6);
                        incluir = fechaCampana >= inicioSemana && fechaCampana <= finSemana;
                        break;
                        
                    case 'mes':
                        incluir = fechaCampana.getMonth() === hoy.getMonth() && 
                                 fechaCampana.getFullYear() === hoy.getFullYear();
                        break;
                        
                    case 'ultimo_mes':
                        const hace30Dias = new Date(hoy);
                        hace30Dias.setDate(hoy.getDate() - 30);
                        incluir = fechaCampana >= hace30Dias && fechaCampana <= hoy;
                        break;
                }
                
                if (incluir) {
                    // Extraer valores de la fila
                    const costo = parseFloat(fila.cells[11].textContent.replace('S/.', '').replace(',', '').trim()) || 0;
                    const leads = parseInt(fila.cells[13].textContent.trim()) || 0;
                    const estaScronizada = fila.getAttribute('data-sincronizado') === 'Sí';
                    
                    costoTotal += costo;
                    leadsTotal += leads;
                    campanasTotal++;
                    if (estaScronizada) sincronizadas++;
                }
            });
            
            // Actualizar las estadísticas en la interfaz
            document.getElementById('statCostoTotal').textContent = 'S/. ' + costoTotal.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            document.getElementById('statTotalLeads').textContent = leadsTotal.toLocaleString();
            
            const costoPorLead = leadsTotal > 0 ? (costoTotal / leadsTotal) : 0;
            document.getElementById('statCostoPorLead').textContent = 'S/. ' + fmtMiles(costoPorLead);
            
            document.getElementById('statSincronizadas').textContent = sincronizadas + '/' + campanasTotal;
        }
        
        // Función para filtrar estadísticas por rango personalizado
        function filtrarEstadisticasPersonalizado() {
            const fechaDesde = document.getElementById('fechaDesdeStats').value;
            const fechaHasta = document.getElementById('fechaHastaStats').value;
            
            if (!fechaDesde || !fechaHasta) {
                alert('Por favor, selecciona ambas fechas');
                return;
            }
            
            const desde = new Date(fechaDesde);
            const hasta = new Date(fechaHasta);
            
            if (desde > hasta) {
                alert('La fecha inicial no puede ser mayor que la fecha final');
                return;
            }
            
            const tabla = document.getElementById('tablaCampanas');
            const filas = tabla.querySelectorAll('tbody tr');
            
            // Desactivar todos los botones de período
            document.querySelectorAll('.date-filter-buttons .date-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            let costoTotal = 0;
            let leadsTotal = 0;
            let campanasTotal = 0;
            let sincronizadas = 0;
            
            filas.forEach(fila => {
                if (fila.cells.length < 10) return;
                
                const fechaCampana = new Date(fila.getAttribute('data-fecha'));
                
                if (fechaCampana >= desde && fechaCampana <= hasta) {
                    // Extraer valores de la fila
                    const costo = parseFloat(fila.cells[11].textContent.replace('S/.', '').replace(',', '').trim()) || 0;
                    const leads = parseInt(fila.cells[13].textContent.trim()) || 0;
                    const estaSincronizada = fila.getAttribute('data-sincronizado') === 'Sí';
                    
                    costoTotal += costo;
                    leadsTotal += leads;
                    campanasTotal++;
                    if (estaSincronizada) sincronizadas++;
                }
            });
            
            // Actualizar las estadísticas en la interfaz
            document.getElementById('statCostoTotal').textContent = 'S/. ' + costoTotal.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            document.getElementById('statTotalLeads').textContent = leadsTotal.toLocaleString();
            
            const costoPorLead = leadsTotal > 0 ? (costoTotal / leadsTotal) : 0;
            document.getElementById('statCostoPorLead').textContent = 'S/. ' + fmtMiles(costoPorLead);
            
            document.getElementById('statSincronizadas').textContent = sincronizadas + '/' + campanasTotal;
        }
        // Validar formulario antes de enviar
        document.querySelector('form').addEventListener('submit', function(e) {
            const condicion = document.getElementById('condicion').value;
            const costo = parseMiles(document.getElementById('costo_publicacion').value) || 0;
            const proyecto = document.getElementById('proyecto').value;
            
            if (condicion === 'EJECUTADO' && costo > 0) {
                const mensaje = `Esta campaña se sincronizará automáticamente con los egresos del proyecto "${proyecto}" por un monto de S/. ${fmtMiles(costo)}. ¿Desea continuar?`;
                if (!confirm(mensaje)) {
                    e.preventDefault();
                }
            }
        });
        function setupParrillaFilters() {
    const filtroMes = document.getElementById('filtroMesParrilla');
    const filtroAnio = document.getElementById('filtroAnioParrilla');
    const filtroProyecto = document.getElementById('filtroProyectoParrilla');
    const filtroResponsable = document.getElementById('filtroResponsableParrilla');
    
    if (!filtroMes || !filtroAnio || !filtroProyecto || !filtroResponsable) return;
    
    function aplicarFiltrosParrilla() {
        const mesSeleccionado = filtroMes.value;
        const anioSeleccionado = filtroAnio.value;
        const proyectoSeleccionado = filtroProyecto.value;
        const responsableSeleccionado = filtroResponsable.value;
        
        const items = document.querySelectorAll('.archivo-item');
        
        items.forEach(item => {
            const mes = item.getAttribute('data-mes');
            const anio = item.getAttribute('data-anio');
            const proyecto = item.getAttribute('data-proyecto') || '';
            const responsable = item.getAttribute('data-responsable') || '';
            
            const coincideMes = mesSeleccionado === '' || mes === mesSeleccionado;
            const coincideAnio = anioSeleccionado === '' || anio === anioSeleccionado;
            const coincideProyecto = proyectoSeleccionado === '' || proyecto === proyectoSeleccionado;
            const coincideResponsable = responsableSeleccionado === '' || responsable === responsableSeleccionado;
            
            if (coincideMes && coincideAnio && coincideProyecto && coincideResponsable) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }
    
    filtroMes.addEventListener('change', aplicarFiltrosParrilla);
    filtroAnio.addEventListener('change', aplicarFiltrosParrilla);
    filtroProyecto.addEventListener('change', aplicarFiltrosParrilla);
    filtroResponsable.addEventListener('change', aplicarFiltrosParrilla);
}
// Modal de previsualización
function previsualizarArchivo(ruta, tipo, nombre) {
    const modal = document.createElement('div');
    modal.className = 'modal-preview';
    modal.id = 'modalPreview';
    
    let contenido = '';
    
    // Detectar tipo de archivo
    const extension = nombre.split('.').pop().toLowerCase();
    
    if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'].includes(extension)) {
        // Es una imagen
        contenido = `<img src="${ruta}" alt="${nombre}">`;
    } else if (extension === 'pdf') {
        // Es un PDF
        contenido = `<iframe src="${ruta}" type="application/pdf"></iframe>`;
    } else if (['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(extension)) {
        // Documentos de Office - usar Google Docs Viewer
        contenido = `<iframe src="https://docs.google.com/viewer?url=${encodeURIComponent(window.location.origin + '/' + ruta)}&embedded=true"></iframe>`;
    } else {
        // Otros archivos - descargar
        alert('Este tipo de archivo no puede previsualizarse. Se descargará automáticamente.');
        window.open(ruta, '_blank');
        return;
    }
    
    modal.innerHTML = `
        <div class="modal-preview-content">
            <span class="modal-preview-close" onclick="cerrarPreview()">&times;</span>
            ${contenido}
        </div>
    `;
    
    document.body.appendChild(modal);
    modal.style.display = 'block';
    
    // Cerrar con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            cerrarPreview();
        }
    });
    
    // Cerrar al hacer clic fuera del contenido
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            cerrarPreview();
        }
    });
}
function confirmarEliminacion(proyecto, costo, sincronizado) {
    let mensaje = '¿Está seguro de eliminar esta campaña del proyecto "' + proyecto + '"?';
    
    if (sincronizado == 1) {
        mensaje += '\n\n⚠️ ADVERTENCIA: Esta campaña está sincronizada.\nSe eliminará también el egreso de S/. ' + costo.toFixed(2) + ' del proyecto.';
    }
    
    return confirm(mensaje);
}
function cerrarPreview() {
    const modal = document.getElementById('modalPreview');
    if (modal) {
        modal.remove();
    }
}
    </script>

<!-- ===== MODAL COMPLETAR CAMPAÑA (ETAPA 2) ===== -->
<div id="modalCompletar" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; overflow-y:auto;">
    <div style="background:#fff; margin:5% auto; padding:30px; border-radius:12px; max-width:550px; position:relative;">
        <button onclick="cerrarModalCompletar()" style="position:absolute; top:15px; right:15px; background:none; border:none; font-size:1.5rem; cursor:pointer;">✕</button>
        <h3 style="color:#E91E8C; margin-bottom:5px;">✅ Etapa 2 - Completar Campaña</h3>
        <p style="color:#666; font-size:0.9rem; margin-bottom:20px;">Llena los resultados reales de la campaña ejecutada. El monto se sincronizará automáticamente con Egresos del proyecto.</p>

        <div id="infoCampana" style="background:#f8f9fa; padding:12px; border-radius:8px; margin-bottom:20px; font-size:0.9rem;"></div>

        <form id="formCompletar" onsubmit="guardarCompletarCampana(event)">
            <input type="hidden" id="campana_id_completar" name="campana_id">
            <input type="hidden" name="action" value="completar_campana">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                <div>
                    <label style="font-weight:600; display:block; margin-bottom:5px;">Condición *</label>
                    <select id="condicion_completar" name="condicion" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        <option value="EJECUTADO">✅ Ejecutado</option>
                        <option value="PENDIENTE">⏳ Pendiente</option>
                        <option value="CANCELADO">❌ Cancelado</option>
                    </select>
                </div>
                <div>
                    <label style="font-weight:600; display:block; margin-bottom:5px;">💰 Monto Real Gastado (S/.) *</label>
                    <input type="text" inputmode="decimal" id="monto_real_completar" name="monto_real" step="0.01" min="0" required placeholder="0.00" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="font-weight:600; display:block; margin-bottom:5px;">📊 Cantidad Alcanzada (Alcance)</label>
                    <input type="number" name="cantidad_alcanzada" id="alcance_completar" min="0" value="0" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; box-sizing:border-box;">
                </div>
                <div>
                    <label style="font-weight:600; display:block; margin-bottom:5px;">👥 Leads Obtenidos</label>
                    <input type="number" name="clientes" id="leads_completar" min="0" value="0" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; box-sizing:border-box;">
                </div>
            </div>

            <div id="avisoSync" style="display:none; background:linear-gradient(135deg,rgba(40,167,69,0.1),transparent); padding:12px; border-left:4px solid #28a745; border-radius:8px; margin-bottom:15px; font-size:0.9rem;">
                ✅ Al marcar como <strong>EJECUTADO</strong>, el monto real se sincronizará automáticamente con los egresos del proyecto.
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end;">
                <button type="button" onclick="cerrarModalCompletar()" style="padding:10px 20px; background:#6c757d; color:#fff; border:none; border-radius:8px; cursor:pointer;">Cancelar</button>
                <button type="submit" style="padding:10px 25px; background:#E91E8C; color:#fff; border:none; border-radius:8px; cursor:pointer; font-weight:600;">💾 Guardar y Sincronizar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModalCompletar(data) {
    document.getElementById('campana_id_completar').value = data.id;
    document.getElementById('monto_real_completar').value = data.costo_publicacion;
    document.getElementById('alcance_completar').value = data.cantidad_alcanzada;
    document.getElementById('leads_completar').value = data.clientes;
    document.getElementById('condicion_completar').value = data.condicion || 'PENDIENTE';
    document.getElementById('infoCampana').innerHTML =
        '<strong>' + data.proyecto.toUpperCase() + '</strong> &bull; ' + data.red_social + ' &bull; ' + data.objetivo +
        '<br><small style="color:#666;">Presupuesto estimado: S/. ' + parseFloat(data.costo_publicacion).toFixed(2) + '</small>';
    document.getElementById('modalCompletar').style.display = 'block';
    actualizarAvisoSync();
}
function cerrarModalCompletar() {
    document.getElementById('modalCompletar').style.display = 'none';
}
function actualizarAvisoSync() {
    const cond = document.getElementById('condicion_completar').value;
    document.getElementById('avisoSync').style.display = cond === 'EJECUTADO' ? 'block' : 'none';
}
document.getElementById('condicion_completar').addEventListener('change', actualizarAvisoSync);

function guardarCompletarCampana(e) {
    e.preventDefault();
    const form = document.getElementById('formCompletar');
    const data = new FormData(form);
    fetch('', { method: 'POST', body: data })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                cerrarModalCompletar();
                let msg = '✅ Campaña actualizada exitosamente.';
                if (res.sincronizado) msg += ' Monto sincronizado con egresos del proyecto.';
                alert(msg);
                location.reload();
            } else {
                alert('❌ Error al guardar los datos.');
            }
        });
}
</script>
<script>
function fmtMiles(n,dec){dec=(dec===undefined)?2:dec;if(!n||isNaN(parseFloat(n)))n=0;return parseFloat(n).toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec});}
function parseMiles(s){if(typeof s==='number')return s;return parseFloat(String(s).replace(/,/g,''))||0;}
document.addEventListener('DOMContentLoaded',function(){
    ['costo_publicacion','monto_real_completar'].forEach(function(id){var el=document.getElementById(id);if(!el)return;el.addEventListener('blur',function(){var v=parseMiles(this.value);if(v>0)this.value=fmtMiles(v);});el.addEventListener('focus',function(){this.value=this.value.replace(/,/g,'');});});
    document.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){f.querySelectorAll('input[inputmode="decimal"]').forEach(function(i){i.value=i.value.replace(/,/g,'');});},{capture:true});});
});
</script>
</body>
</html>
<?php
// Cerrar conexión
$conexion->close();
?> 