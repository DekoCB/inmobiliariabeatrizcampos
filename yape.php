<?php
require_once 'verificar_permisos.php';

$proyectos = [
    'victor' => [
        'nombre' => 'Proyecto Victor',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_victor',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_victor'
    ],
    'hogar' => [
        'nombre' => 'Proyecto Hogar',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hogar',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_hogar'
    ],
    'aurora' => [
        'nombre' => 'Proyecto Aurora',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_aurora',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_aurora'
    ],
    'colina' => [
        'nombre' => 'Proyecto Colina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_colina',
        'password' => 'Piero2007-',
        'bd' => 'u188616411_colina'
    ]
];

// 🎯 CONFIGURACIÓN DE ARCHIVOS DE COBRANZA POR PROYECTO
$archivos_cobranza = [
    'victor' => 'victorcobranza.php',
    'hogar' => 'hogarcobranza.php',
    'aurora' => 'auroracobranza.php',
    'colina' => 'colinacobranza.php'
    
];

// Función para obtener el archivo de cobranza del proyecto
function obtenerArchivoCobranza($proyecto, $archivos_cobranza) {
    return $archivos_cobranza[$proyecto] ?? 'cobranzas.php'; // fallback por defecto
}
// Función para logs de debug
function debug_log($mensaje, $datos = null) {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $mensaje";
    
    if ($datos !== null) {
        $log_entry .= ": " . print_r($datos, true);
    }
    
    error_log($log_entry);
}

// Función para conectar a BD
function conectarBD($config) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        $conn->set_charset("utf8");
        return $conn;
    } catch (Exception $e) {
        error_log("Error de conexión BD " . $config['bd'] . ": " . $e->getMessage());
        return null;
    }
}

// Función para obtener conexión actual (CORREGIDA)
function obtenerConexionActual($proyectos) {
    if (!isset($_SESSION['proyecto_actual'])) {
        debug_log("ERROR: No hay proyecto actual en sesión");
        return null;
    }
    
    $proyecto_actual = $_SESSION['proyecto_actual'];
    
    if (!isset($proyectos[$proyecto_actual])) {
        debug_log("ERROR: Proyecto '$proyecto_actual' no existe en configuración");
        return null;
    }
    
    return conectarBD($proyectos[$proyecto_actual]);
}

// Función mejorada para obtener información del cliente
function obtenerInfoCliente($conexion, $cliente_lote_id) {
    try {
        debug_log("=== OBTENIENDO INFO CLIENTE COMPLETA CON LOTE Y MANZANA ===", $cliente_lote_id);
        
        // Verificar que el parámetro no esté vacío
        if (empty($cliente_lote_id)) {
            debug_log("❌ cliente_lote_id está vacío");
            return null;
        }
        
        // Verificar que la tabla clientes existe
        $result = $conexion->query("SHOW TABLES LIKE 'clientes'");
        if ($result->num_rows === 0) {
            debug_log("❌ Tabla 'clientes' no existe");
            return null;
        }
        
        // Verificar estructura de la tabla clientes
        debug_log("Verificando estructura de tabla clientes...");
        $result = $conexion->query("DESCRIBE clientes");
        $columnas = [];
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
            debug_log("Columna encontrada", $row['Field'] . ' (' . $row['Type'] . ')');
        }
        
        // BUSCAR CAMPOS DE LOTE Y MANZANA - pueden tener diferentes nombres
        $campos_lote = ['lote', 'numero_lote', 'lote_numero', 'lt', 'lote_id'];
        $campos_manzana = ['manzana', 'manzana_letra', 'mz', 'manzana_id', 'block'];
        
        $campo_lote_encontrado = null;
        $campo_manzana_encontrado = null;
        
        foreach ($campos_lote as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_lote_encontrado = $campo;
                debug_log("✓ Campo de lote encontrado", $campo);
                break;
            }
        }
        
        foreach ($campos_manzana as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_manzana_encontrado = $campo;
                debug_log("✓ Campo de manzana encontrado", $campo);
                break;
            }
        }
        
        // Construir la consulta SQL con los campos disponibles
        $campos_select = [
            'id', 
            'nombres', 
            'apellidos', 
            'dni',
            'cliente_lote_id',
            'CONCAT(COALESCE(nombres, \'\'), \' \', COALESCE(apellidos, \'\')) as nombre_completo'
        ];
        
        // Agregar campos de lote y manzana si existen
        if ($campo_lote_encontrado) {
            $campos_select[] = "$campo_lote_encontrado as lote";
        }
        if ($campo_manzana_encontrado) {
            $campos_select[] = "$campo_manzana_encontrado as manzana";
        }
        
        $sql_campos = implode(', ', $campos_select);
        
        // Intentar obtener información completa del cliente
        $stmt = $conexion->prepare("
            SELECT $sql_campos
            FROM clientes 
            WHERE id = ? OR cliente_lote_id = ?
            LIMIT 1
        ");
        
        if ($stmt) {
            $stmt->bind_param("ii", $cliente_lote_id, $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $cliente = $resultado->fetch_assoc();
                
                // Asegurar que los campos lote y manzana existan (aunque sean null)
                if (!isset($cliente['lote'])) {
                    $cliente['lote'] = null;
                }
                if (!isset($cliente['manzana'])) {
                    $cliente['manzana'] = null;
                }
                
                debug_log("✓ Cliente encontrado con query principal", $cliente);
                $stmt->close();
                return $cliente;
            } else {
                debug_log("❌ No se encontró cliente con ID: $cliente_lote_id");
                
                // Debug adicional: mostrar algunos clientes existentes
                $debug_stmt = $conexion->prepare("SELECT id, cliente_lote_id, nombres, apellidos FROM clientes LIMIT 5");
                $debug_stmt->execute();
                $debug_result = $debug_stmt->get_result();
                debug_log("Clientes existentes (muestra):");
                while ($debug_row = $debug_result->fetch_assoc()) {
                    debug_log("Cliente existente", $debug_row);
                }
                $debug_stmt->close();
            }
            $stmt->close();
        } else {
            debug_log("❌ Error preparando query: " . $conexion->error);
        }
        
        return null;
        
    } catch (Exception $e) {
        debug_log("ERROR obteniendo info cliente", $e->getMessage());
        return null;
    }
}


// Función mejorada para validar cliente
function validarClienteLote($conexion, $cliente_lote_id) {
    $cliente = obtenerInfoCliente($conexion, $cliente_lote_id);
    return $cliente !== null;
}

// Función CORREGIDA para obtener todos los comprobantes con información del cliente
function obtenerTodosComprobantes($proyectos) {
    $comprobantes = [];
    
    foreach ($proyectos as $key => $config) {
        $conn = conectarBD($config);
        if (!$conn) continue;
        
        try {
            debug_log("=== OBTENIENDO COMPROBANTES DE PROYECTO: $key ===");
            
            // PRIMERA CONSULTA: Obtener todos los comprobantes
            $sql_comprobantes = "SELECT 
                        cp.id,
                        cp.cliente_lote_id,
                        cp.numero_cuota,
                        cp.monto,
                        cp.fecha_vencimiento,
                        cp.fecha_subida,
                        cp.estado,
                        cp.metodo_pago,
                        cp.observaciones,
                        cp.fecha_revision,
                        GROUP_CONCAT(ac.nombre_archivo) as archivos,
                        GROUP_CONCAT(ac.ruta_archivo) as rutas_archivos,
                        GROUP_CONCAT(ac.tipo_archivo) as tipos_archivos
                    FROM comprobantes_pago cp
                    LEFT JOIN archivos_comprobantes ac ON cp.id = ac.comprobante_id
                    GROUP BY cp.id
                    ORDER BY cp.fecha_subida DESC";
            
            $result = $conn->query($sql_comprobantes);
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $row['proyecto'] = $key;
                    $row['proyecto_nombre'] = $config['nombre'];
                    
                    // OBTENER INFORMACIÓN COMPLETA DEL CLIENTE (incluyendo lote y manzana)
                    debug_log("Buscando cliente para comprobante", [
                        'comprobante_id' => $row['id'],
                        'cliente_lote_id' => $row['cliente_lote_id']
                    ]);
                    
                    $cliente_info = obtenerInfoCliente($conn, $row['cliente_lote_id']);
                    
                    if ($cliente_info) {
                        $row['nombres'] = $cliente_info['nombres'];
                        $row['apellidos'] = $cliente_info['apellidos'];
                        $row['dni'] = $cliente_info['dni'];
                        $row['nombre_completo'] = $cliente_info['nombre_completo'];
                        $row['cliente_dni'] = $cliente_info['dni']; // Para compatibilidad con la vista
                        
                        // AGREGAR INFORMACIÓN DE LOTE Y MANZANA
                        $row['lote'] = $cliente_info['lote'] ?? null;
                        $row['manzana'] = $cliente_info['manzana'] ?? null;
                        
                        debug_log("✓ Cliente encontrado con lote y manzana", [
                            'nombre' => $cliente_info['nombre_completo'],
                            'dni' => $cliente_info['dni'],
                            'lote' => $cliente_info['lote'],
                            'manzana' => $cliente_info['manzana']
                        ]);
                    } else {
                        // Si no se encuentra el cliente, intentar búsquedas alternativas
                        debug_log("❌ Cliente no encontrado, intentando búsquedas alternativas...");
                        
                        $cliente_info = buscarClienteAlternativo($conn, $row['cliente_lote_id']);
                        
                        if ($cliente_info) {
                            $row['nombres'] = $cliente_info['nombres'];
                            $row['apellidos'] = $cliente_info['apellidos'];
                            $row['dni'] = $cliente_info['dni'];
                            $row['nombre_completo'] = $cliente_info['nombre_completo'];
                            $row['cliente_dni'] = $cliente_info['dni'];
                            
                            // AGREGAR INFORMACIÓN DE LOTE Y MANZANA
                            $row['lote'] = $cliente_info['lote'] ?? null;
                            $row['manzana'] = $cliente_info['manzana'] ?? null;
                            
                            debug_log("✓ Cliente encontrado en búsqueda alternativa con lote y manzana", [
                                'nombre' => $cliente_info['nombre_completo'],
                                'dni' => $cliente_info['dni'],
                                'lote' => $cliente_info['lote'],
                                'manzana' => $cliente_info['manzana']
                            ]);
                        } else {
                            // Cliente no encontrado - marcar datos como no disponibles
                            $row['nombres'] = 'NO ENCONTRADO';
                            $row['apellidos'] = '';
                            $row['dni'] = 'N/A';
                            $row['nombre_completo'] = 'Cliente no encontrado (ID: ' . $row['cliente_lote_id'] . ')';
                            $row['cliente_dni'] = 'N/A';
                            
                            // LOTE Y MANZANA no disponibles
                            $row['lote'] = null;
                            $row['manzana'] = null;
                            
                            debug_log("❌ Cliente NO encontrado en ninguna búsqueda", [
                                'cliente_lote_id' => $row['cliente_lote_id']
                            ]);
                        }
                    }
                    
                    $comprobantes[] = $row;
                }
            } else {
                debug_log("No se encontraron comprobantes en el proyecto $key");
            }
            
        } catch (Exception $e) {
            error_log("Error obteniendo comprobantes de $key: " . $e->getMessage());
            debug_log("ERROR en proyecto $key", $e->getMessage());
        }
        
        $conn->close();
    }
    
    debug_log("TOTAL DE COMPROBANTES OBTENIDOS CON LOTE Y MANZANA", count($comprobantes));
    return $comprobantes;
}
function obtenerLoteYManzanaDesdeTablaLotes($conexion, $cliente_id) {
    try {
        debug_log("=== BUSCANDO LOTE Y MANZANA EN TABLA SEPARADA ===", $cliente_id);
        
        // Verificar si existe una tabla de lotes separada
        $tablas_lotes = ['lotes', 'cliente_lotes', 'lotes_clientes', 'propiedades', 'terrenos'];
        $tabla_encontrada = null;
        
        foreach ($tablas_lotes as $tabla) {
            $result = $conexion->query("SHOW TABLES LIKE '$tabla'");
            if ($result->num_rows > 0) {
                $tabla_encontrada = $tabla;
                debug_log("✓ Tabla de lotes encontrada", $tabla);
                break;
            }
        }
        
        if (!$tabla_encontrada) {
            debug_log("❌ No se encontró tabla de lotes separada");
            return ['lote' => null, 'manzana' => null];
        }
        
        // Verificar estructura de la tabla de lotes
        $result = $conexion->query("DESCRIBE $tabla_encontrada");
        $columnas = [];
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
        }
        
        // Detectar campos de lote y manzana
        $campos_lote = ['lote', 'numero_lote', 'lote_numero', 'lt'];
        $campos_manzana = ['manzana', 'manzana_letra', 'mz', 'block'];
        $campos_cliente = ['cliente_id', 'id_cliente', 'cliente_lote_id'];
        
        $campo_lote = null;
        $campo_manzana = null;
        $campo_cliente_ref = null;
        
        foreach ($campos_lote as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_lote = $campo;
                break;
            }
        }
        
        foreach ($campos_manzana as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_manzana = $campo;
                break;
            }
        }
        
        foreach ($campos_cliente as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_cliente_ref = $campo;
                break;
            }
        }
        
        if (!$campo_cliente_ref || (!$campo_lote && !$campo_manzana)) {
            debug_log("❌ No se encontraron campos necesarios en tabla de lotes");
            return ['lote' => null, 'manzana' => null];
        }
        
        // Construir consulta
        $campos_select = [];
        if ($campo_lote) $campos_select[] = "$campo_lote as lote";
        if ($campo_manzana) $campos_select[] = "$campo_manzana as manzana";
        
        $sql = "SELECT " . implode(', ', $campos_select) . " 
                FROM $tabla_encontrada 
                WHERE $campo_cliente_ref = ? 
                LIMIT 1";
        
        $stmt = $conexion->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $cliente_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $lote_info = $resultado->fetch_assoc();
                debug_log("✓ Lote y manzana encontrados en tabla separada", $lote_info);
                
                return [
                    'lote' => $lote_info['lote'] ?? null,
                    'manzana' => $lote_info['manzana'] ?? null
                ];
            }
            $stmt->close();
        }
        
        return ['lote' => null, 'manzana' => null];
        
    } catch (Exception $e) {
        debug_log("ERROR obteniendo lote y manzana desde tabla separada", $e->getMessage());
        return ['lote' => null, 'manzana' => null];
    }
}

// Función para mejorar la información del cliente con datos de lote/manzana adicionales
function mejorarInfoClienteConLoteYManzana($conexion, $cliente_info) {
    if (!$cliente_info || empty($cliente_info['id'])) {
        return $cliente_info;
    }
    
    // Si ya tiene lote y manzana, no hacer nada más
    if (!empty($cliente_info['lote']) && !empty($cliente_info['manzana'])) {
        return $cliente_info;
    }
    
    // Intentar obtener desde tabla separada
    $lote_manzana_info = obtenerLoteYManzanaDesdeTablaLotes($conexion, $cliente_info['id']);
    
    // Actualizar información si se encontró algo
    if ($lote_manzana_info['lote'] !== null) {
        $cliente_info['lote'] = $lote_manzana_info['lote'];
    }
    if ($lote_manzana_info['manzana'] !== null) {
        $cliente_info['manzana'] = $lote_manzana_info['manzana'];
    }
    
    return $cliente_info;
}

function buscarClienteAlternativo($conexion, $cliente_lote_id) {
    try {
        debug_log("=== BÚSQUEDA ALTERNATIVA DE CLIENTE CON LOTE Y MANZANA ===", $cliente_lote_id);
        
        // Verificar estructura de la tabla
        $result = $conexion->query("DESCRIBE clientes");
        $columnas = [];
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
        }
        
        // Detectar campos de lote y manzana
        $campos_lote = ['lote', 'numero_lote', 'lote_numero', 'lt', 'lote_id'];
        $campos_manzana = ['manzana', 'manzana_letra', 'mz', 'manzana_id', 'block'];
        
        $campo_lote_encontrado = null;
        $campo_manzana_encontrado = null;
        
        foreach ($campos_lote as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_lote_encontrado = $campo;
                break;
            }
        }
        
        foreach ($campos_manzana as $campo) {
            if (in_array($campo, $columnas)) {
                $campo_manzana_encontrado = $campo;
                break;
            }
        }
        
        // Construir campos para SELECT
        $campos_select = [
            'id', 
            'nombres', 
            'apellidos', 
            'dni',
            'cliente_lote_id',
            'CONCAT(nombres, \' \', apellidos) as nombre_completo'
        ];
        
        if ($campo_lote_encontrado) {
            $campos_select[] = "$campo_lote_encontrado as lote";
        }
        if ($campo_manzana_encontrado) {
            $campos_select[] = "$campo_manzana_encontrado as manzana";
        }
        
        $sql_campos = implode(', ', $campos_select);
        
        // Método 1: Búsqueda directa solo por ID
        $stmt = $conexion->prepare("
            SELECT $sql_campos
            FROM clientes 
            WHERE id = ?
            LIMIT 1
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $cliente = $resultado->fetch_assoc();
                
                // Asegurar que los campos existan
                if (!isset($cliente['lote'])) $cliente['lote'] = null;
                if (!isset($cliente['manzana'])) $cliente['manzana'] = null;
                
                debug_log("✓ Cliente encontrado por ID directo", $cliente);
                $stmt->close();
                return $cliente;
            }
            $stmt->close();
        }
        
        // Método 2: Búsqueda solo por cliente_lote_id
        $stmt = $conexion->prepare("
            SELECT $sql_campos
            FROM clientes 
            WHERE cliente_lote_id = ?
            LIMIT 1
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $cliente = $resultado->fetch_assoc();
                
                // Asegurar que los campos existan
                if (!isset($cliente['lote'])) $cliente['lote'] = null;
                if (!isset($cliente['manzana'])) $cliente['manzana'] = null;
                
                debug_log("✓ Cliente encontrado por cliente_lote_id", $cliente);
                $stmt->close();
                return $cliente;
            }
            $stmt->close();
        }
        
        // Método 3: Listar todos los clientes para debug
        debug_log("Listando primeros 10 clientes para debug...");
        $debug_sql = "SELECT id, cliente_lote_id, nombres, apellidos, dni";
        if ($campo_lote_encontrado) $debug_sql .= ", $campo_lote_encontrado as lote";
        if ($campo_manzana_encontrado) $debug_sql .= ", $campo_manzana_encontrado as manzana";
        $debug_sql .= " FROM clientes LIMIT 10";
        
        $result = $conexion->query($debug_sql);
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                debug_log("Cliente en BD", $row);
            }
        }
        
        return null;
        
    } catch (Exception $e) {
        debug_log("ERROR en búsqueda alternativa", $e->getMessage());
        return null;
    }
}

// Función CORREGIDA para marcar cuota como pagada
function marcarCuotaComoPagada($conn, $cliente_info, $numero_cuota, $monto) {
    try {
        debug_log("=== MARCANDO CUOTA COMO PAGADA ===", [
            'cliente_info' => $cliente_info,
            'numero_cuota' => $numero_cuota,
            'monto' => $monto
        ]);
        
        // Usar DNI como identificador principal
        $cliente_dni = $cliente_info['dni'] ?? null;
        $cliente_id = $cliente_info['id'] ?? null;
        
        if (empty($cliente_dni) && empty($cliente_id)) {
            throw new Exception('No se encontró DNI ni ID del cliente para marcar la cuota como pagada');
        }
        
        // Detectar tabla de cronograma/cuotas automáticamente
        $tablas_posibles = ['cronograma_pagos', 'cuotas', 'pagos_programados', 'cronograma'];
        $tabla_encontrada = null;
        
        foreach ($tablas_posibles as $tabla) {
            $result = $conn->query("SHOW TABLES LIKE '$tabla'");
            if ($result->num_rows > 0) {
                $tabla_encontrada = $tabla;
                debug_log("✓ Tabla de cronograma encontrada", $tabla);
                break;
            }
        }
        
        if (!$tabla_encontrada) {
            debug_log("❌ No se encontró tabla de cronograma");
            throw new Exception('No se encontró la tabla de cronograma/cuotas');
        }
        
        // Obtener estructura de la tabla
        $columnas = [];
        $result = $conn->query("DESCRIBE $tabla_encontrada");
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
        }
        
        debug_log("Columnas disponibles", $columnas);
        
        // VERIFICAR PRIMERO SI LA CUOTA EXISTE
        $where_conditions_busqueda = [];
        $tipos_parametros_busqueda = "";
        $valores_busqueda = [];
        
        // Construir WHERE para búsqueda
        if (!empty($cliente_dni)) {
            if (in_array('cliente_dni', $columnas)) {
                $where_conditions_busqueda[] = "cliente_dni = ?";
                $tipos_parametros_busqueda .= "s";
                $valores_busqueda[] = $cliente_dni;
            } elseif (in_array('dni', $columnas)) {
                $where_conditions_busqueda[] = "dni = ?";
                $tipos_parametros_busqueda .= "s";
                $valores_busqueda[] = $cliente_dni;
            }
        }
        
        if (empty($where_conditions_busqueda) && !empty($cliente_id)) {
            if (in_array('cliente_id', $columnas)) {
                $where_conditions_busqueda[] = "cliente_id = ?";
                $tipos_parametros_busqueda .= "i";
                $valores_busqueda[] = $cliente_id;
            } elseif (in_array('id_cliente', $columnas)) {
                $where_conditions_busqueda[] = "id_cliente = ?";
                $tipos_parametros_busqueda .= "i";
                $valores_busqueda[] = $cliente_id;
            }
        }
        
        // Agregar condición de número de cuota
        if (in_array('numero_cuota', $columnas)) {
            $where_conditions_busqueda[] = "numero_cuota = ?";
            $tipos_parametros_busqueda .= "i";
            $valores_busqueda[] = $numero_cuota;
        } elseif (in_array('cuota', $columnas)) {
            $where_conditions_busqueda[] = "cuota = ?";
            $tipos_parametros_busqueda .= "i";
            $valores_busqueda[] = $numero_cuota;
        }
        
        if (empty($where_conditions_busqueda)) {
            throw new Exception('No se encontraron columnas adecuadas para identificar la cuota');
        }
        
        // BUSCAR LA CUOTA PRIMERO
        $sql_busqueda = "SELECT * FROM $tabla_encontrada WHERE " . implode(' AND ', $where_conditions_busqueda) . " LIMIT 1";
        debug_log("SQL de búsqueda", $sql_busqueda);
        
        $stmt_busqueda = $conn->prepare($sql_busqueda);
        if (!$stmt_busqueda) {
            throw new Exception('Error al preparar consulta de búsqueda: ' . $conn->error);
        }
        
        $stmt_busqueda->bind_param($tipos_parametros_busqueda, ...$valores_busqueda);
        $stmt_busqueda->execute();
        $resultado_busqueda = $stmt_busqueda->get_result();
        
        if ($resultado_busqueda->num_rows === 0) {
            debug_log("❌ CUOTA NO ENCONTRADA - Intentando crear registro", [
                'tabla' => $tabla_encontrada,
                'cliente_dni' => $cliente_dni,
                'numero_cuota' => $numero_cuota
            ]);
            
            // INTENTAR CREAR LA CUOTA SI NO EXISTE (para casos donde el cronograma no está completo)
            $resultado_creacion = crearCuotaFaltante($conn, $tabla_encontrada, $columnas, $cliente_info, $numero_cuota, $monto);
            
            if (!$resultado_creacion) {
                throw new Exception("No se encontró la cuota $numero_cuota para el cliente especificado y no se pudo crear");
            }
            
            debug_log("✓ Cuota creada exitosamente");
        } else {
            $cuota_existente = $resultado_busqueda->fetch_assoc();
            debug_log("✓ Cuota encontrada", $cuota_existente);
            
            // Verificar si ya está pagada
            $ya_pagada = false;
            if (isset($cuota_existente['pagado']) && $cuota_existente['pagado'] == 1) {
                $ya_pagada = true;
            }
            if (isset($cuota_existente['estado']) && $cuota_existente['estado'] === 'pagado') {
                $ya_pagada = true;
            }
            
            if ($ya_pagada) {
                debug_log("⚠️ La cuota ya estaba marcada como pagada");
                return true; // No es un error, simplemente ya estaba pagada
            }
        }
        
        $stmt_busqueda->close();
        
        // AHORA PROCEDER CON LA ACTUALIZACIÓN
        $set_clauses = [];
        $tipos_parametros = "";
        $valores = [];
        
        // Marcar como pagado - USAR MÚLTIPLES CAMPOS PARA MÁXIMA COMPATIBILIDAD
        if (in_array('pagado', $columnas)) {
            $set_clauses[] = "pagado = ?";
            $tipos_parametros .= "i";
            $valores[] = 1;
        }
        
        if (in_array('estado', $columnas)) {
            $set_clauses[] = "estado = ?";
            $tipos_parametros .= "s";
            $valores[] = 'pagado';
        }
        
        // MARCAR EXPLÍCITAMENTE COMO CUOTA MANUAL (NO HISTÓRICA)
        // Esta es la clave para que no desaparezca del cronograma
        if (in_array('es_historica', $columnas)) {
            $set_clauses[] = "es_historica = ?";
            $tipos_parametros .= "i";
            $valores[] = 0; // NO es histórica - debe aparecer en cronograma
        }
        
        if (in_array('procesada_automaticamente', $columnas)) {
            $set_clauses[] = "procesada_automaticamente = ?";
            $tipos_parametros .= "i";
            $valores[] = 0; // NO fue procesada automáticamente
        }
        
        // MARCAR COMO PAGO MANUAL/REAL (no automático del sistema)
        if (in_array('tipo_pago', $columnas)) {
            $set_clauses[] = "tipo_pago = ?";
            $tipos_parametros .= "s";
            $valores[] = 'manual'; // Pago manual realizado por el cliente
        }
        
        // ASEGURAR QUE LA CUOTA PERMANEZCA VISIBLE
        if (in_array('activo', $columnas)) {
            $set_clauses[] = "activo = ?";
            $tipos_parametros .= "i";
            $valores[] = 1;
        }
        
        if (in_array('visible', $columnas)) {
            $set_clauses[] = "visible = ?";
            $tipos_parametros .= "i";
            $valores[] = 1;
        }
        
        if (in_array('eliminado', $columnas)) {
            $set_clauses[] = "eliminado = ?";
            $tipos_parametros .= "i";
            $valores[] = 0;
        }
        
        // MARCAR COMO VISIBLE EN CRONOGRAMA (campo específico para controlar visibilidad)
if (in_array('mostrar_en_cronograma', $columnas)) {
    $set_clauses[] = "mostrar_en_cronograma = ?";
    $tipos_parametros .= "i";
    $valores[] = 0;  // ← CAMBIAR 1 POR 0
}
        
        if (in_array('fecha_pago', $columnas)) {
            $set_clauses[] = "fecha_pago = NOW()";
        }
        
        if (in_array('monto_pagado', $columnas)) {
            $set_clauses[] = "monto_pagado = ?";
            $tipos_parametros .= "d";
            $valores[] = $monto;
        }
        
        if (in_array('metodo_pago', $columnas)) {
            $set_clauses[] = "metodo_pago = ?";
            $tipos_parametros .= "s";
            $valores[] = 'comprobante_aprobado';
        }
        
        if (empty($set_clauses)) {
            throw new Exception('No se encontraron columnas adecuadas para marcar como pagado');
        }
        
        // Agregar los valores del WHERE al final
        foreach ($valores_busqueda as $valor) {
            $valores[] = $valor;
        }
        $tipos_parametros .= $tipos_parametros_busqueda;
        
        $sql = "UPDATE $tabla_encontrada SET " . implode(', ', $set_clauses) . 
               " WHERE " . implode(' AND ', $where_conditions_busqueda);
        
        debug_log("Query de actualización", [
            'sql' => $sql,
            'tipos' => $tipos_parametros,
            'valores' => $valores
        ]);
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Error al preparar consulta de actualización: ' . $conn->error);
        }
        
        $stmt->bind_param($tipos_parametros, ...$valores);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al ejecutar actualización: ' . $stmt->error);
        }
        
        if ($stmt->affected_rows === 0) {
            debug_log("⚠️ No se actualizó ninguna fila - posiblemente ya estaba en el estado correcto");
        } else {
            debug_log("✅ Cuota marcada como pagada exitosamente", [
                'filas_afectadas' => $stmt->affected_rows
            ]);
        }
        
        $stmt->close();
        
        // VERIFICACIÓN FINAL - Confirmar que la cuota está correctamente marcada
        $stmt_verificacion = $conn->prepare($sql_busqueda);
        $stmt_verificacion->bind_param($tipos_parametros_busqueda, ...$valores_busqueda);
        $stmt_verificacion->execute();
        $resultado_verificacion = $stmt_verificacion->get_result();
        
        if ($resultado_verificacion->num_rows > 0) {
            $cuota_verificada = $resultado_verificacion->fetch_assoc();
            debug_log("✓ Verificación final - Estado de la cuota", $cuota_verificada);
        }
        $stmt_verificacion->close();
        
        return true;
        
    } catch (Exception $e) {
        debug_log("ERROR en marcarCuotaComoPagada", $e->getMessage());
        throw $e;
    }
}
function crearCuotaFaltante($conn, $tabla, $columnas, $cliente_info, $numero_cuota, $monto) {
    try {
        debug_log("=== CREANDO CUOTA FALTANTE ===");
        
        $campos_insercion = [];
        $valores_insercion = [];
        $tipos_insercion = "";
        $placeholders = [];
        
        // Cliente
        if (in_array('cliente_dni', $columnas) && !empty($cliente_info['dni'])) {
            $campos_insercion[] = 'cliente_dni';
            $valores_insercion[] = $cliente_info['dni'];
            $tipos_insercion .= 's';
            $placeholders[] = '?';
        } elseif (in_array('dni', $columnas) && !empty($cliente_info['dni'])) {
            $campos_insercion[] = 'dni';
            $valores_insercion[] = $cliente_info['dni'];
            $tipos_insercion .= 's';
            $placeholders[] = '?';
        }
        
        if (in_array('cliente_id', $columnas) && !empty($cliente_info['id'])) {
            $campos_insercion[] = 'cliente_id';
            $valores_insercion[] = $cliente_info['id'];
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        }
        
        // Número de cuota
        if (in_array('numero_cuota', $columnas)) {
            $campos_insercion[] = 'numero_cuota';
            $valores_insercion[] = $numero_cuota;
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        } elseif (in_array('cuota', $columnas)) {
            $campos_insercion[] = 'cuota';
            $valores_insercion[] = $numero_cuota;
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        }
        
        // Monto
        if (in_array('monto', $columnas)) {
            $campos_insercion[] = 'monto';
            $valores_insercion[] = $monto;
            $tipos_insercion .= 'd';
            $placeholders[] = '?';
        }
        
        // Estados por defecto
        if (in_array('estado', $columnas)) {
            $campos_insercion[] = 'estado';
            $valores_insercion[] = 'pagado';
            $tipos_insercion .= 's';
            $placeholders[] = '?';
        }
        
        if (in_array('pagado', $columnas)) {
            $campos_insercion[] = 'pagado';
            $valores_insercion[] = 1;
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        }
        
        if (in_array('fecha_pago', $columnas)) {
            $campos_insercion[] = 'fecha_pago';
            $valores_insercion[] = date('Y-m-d H:i:s');
            $tipos_insercion .= 's';
            $placeholders[] = '?';
        }
        
        if (in_array('metodo_pago', $columnas)) {
            $campos_insercion[] = 'metodo_pago';
            $valores_insercion[] = 'comprobante_aprobado';
            $tipos_insercion .= 's';
            $placeholders[] = '?';
        }
        
        // Campos de visibilidad
        if (in_array('activo', $columnas)) {
            $campos_insercion[] = 'activo';
            $valores_insercion[] = 1;
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        }
        
        if (in_array('visible', $columnas)) {
            $campos_insercion[] = 'visible';
            $valores_insercion[] = 1;
            $tipos_insercion .= 'i';
            $placeholders[] = '?';
        }
        
        if (empty($campos_insercion)) {
            debug_log("❌ No se pudieron determinar los campos necesarios para crear la cuota");
            return false;
        }
        
        $sql = "INSERT INTO $tabla (" . implode(', ', $campos_insercion) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        debug_log("SQL de creación de cuota", [
            'sql' => $sql,
            'valores' => $valores_insercion
        ]);
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            debug_log("❌ Error al preparar consulta de inserción: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param($tipos_insercion, ...$valores_insercion);
        
        if (!$stmt->execute()) {
            debug_log("❌ Error al ejecutar inserción: " . $stmt->error);
            return false;
        }
        
        debug_log("✅ Cuota creada exitosamente", [
            'id_insertado' => $conn->insert_id,
            'filas_afectadas' => $stmt->affected_rows
        ]);
        
        $stmt->close();
        return true;
        
    } catch (Exception $e) {
        debug_log("ERROR en crearCuotaFaltante", $e->getMessage());
        return false;
    }
}


// Función CORREGIDA para cambiar estado de comprobante
function cambiarEstadoComprobante($proyectos, $proyecto, $comprobante_id, $nuevo_estado, $observaciones = '') {
    if (!isset($proyectos[$proyecto])) {
        return ['success' => false, 'mensaje' => 'Proyecto no encontrado'];
    }
    
    $conn = conectarBD($proyectos[$proyecto]);
    if (!$conn) {
        return ['success' => false, 'mensaje' => 'Error de conexión a la base de datos'];
    }
    
    try {
        // Iniciar transacción
        $conn->begin_transaction();
        
        // Obtener información COMPLETA del comprobante y cliente
        $stmt = $conn->prepare("
            SELECT 
                cp.cliente_lote_id, 
                cp.numero_cuota, 
                cp.monto, 
                cp.estado,
                c.id as cliente_id,
                c.nombres,
                c.apellidos,
                c.dni,
                CONCAT(c.nombres, ' ', c.apellidos) as nombre_completo
            FROM comprobantes_pago cp
            LEFT JOIN clientes c ON (cp.cliente_lote_id = c.id OR cp.cliente_lote_id = c.cliente_lote_id)
            WHERE cp.id = ?
        ");
        
        $stmt->bind_param("i", $comprobante_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception('Comprobante no encontrado');
        }
        
        $comprobante = $result->fetch_assoc();
        
        // Si no se obtuvo información del cliente por el LEFT JOIN, intentar obtenerla directamente
        if (empty($comprobante['dni']) && !empty($comprobante['cliente_lote_id'])) {
            $cliente_info = obtenerInfoCliente($conn, $comprobante['cliente_lote_id']);
            if ($cliente_info) {
                $comprobante['cliente_id'] = $cliente_info['id'];
                $comprobante['nombres'] = $cliente_info['nombres'];
                $comprobante['apellidos'] = $cliente_info['apellidos'];
                $comprobante['dni'] = $cliente_info['dni'];
                $comprobante['nombre_completo'] = $cliente_info['nombre_completo'];
            }
        }
        
        debug_log("Información completa del comprobante", $comprobante);
        
        if (empty($comprobante['dni'])) {
            throw new Exception('No se pudo obtener la información del cliente (DNI faltante)');
        }
        
        $numero_cuota = $comprobante['numero_cuota'];
        $monto = $comprobante['monto'];
        $estado_anterior = $comprobante['estado'];
        
        // Actualizar estado del comprobante
        $sql = "UPDATE comprobantes_pago 
                SET estado = ?, observaciones = ?, fecha_revision = NOW() 
                WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $nuevo_estado, $observaciones, $comprobante_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al actualizar el comprobante');
        }
        
        // Si se aprueba el comprobante, marcar como pagado en el sistema
// Si se aprueba el comprobante, marcar como pagado en el sistema
if ($nuevo_estado === 'aprobado') {
    debug_log("Aprobando comprobante, marcando cuota como pagada...");
    
    try {
        marcarCuotaComoPagada($conn, $comprobante, $numero_cuota, $monto);
        debug_log("✅ Cuota marcada como pagada exitosamente");
        
        // 🎯 COPIAR ARCHIVOS A LA SECCIÓN DE DOCUMENTOS DEL CLIENTE
        if (!empty($comprobante['cliente_id'])) {
            copiarComprobantesADocumentos($conn, $comprobante_id, $comprobante['cliente_id']);
            debug_log("✅ Archivos copiados a documentos del cliente");
        } else {
            debug_log("⚠️ No se pudo copiar archivos: cliente_id vacío");
        }
        
    } catch (Exception $e) {
        debug_log("❌ Error marcando cuota como pagada", $e->getMessage());
        throw new Exception('Error al marcar la cuota como pagada: ' . $e->getMessage());
    }
}
        
        // Si se rechaza o pone pendiente un comprobante que estaba aprobado, revertir el pago
        if ($estado_anterior === 'aprobado' && $nuevo_estado !== 'aprobado') {
            debug_log("Revirtiendo pago de cuota previamente aprobada...");
            
            try {
                revertirPagoCuota($conn, $comprobante, $numero_cuota);
                debug_log("✅ Pago revertido exitosamente");
            } catch (Exception $e) {
                debug_log("⚠️ Advertencia: No se pudo revertir el pago", $e->getMessage());
                // No fallar la operación por esto
            }
        }
        
        // Confirmar transacción
        $conn->commit();
        $conn->close();
        
        $mensaje_final = 'Estado actualizado correctamente';
        if ($nuevo_estado === 'aprobado') {
            $mensaje_final .= ' y cuota marcada como pagada';
        }
        
        return [
            'success' => true, 
            'mensaje' => $mensaje_final
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        $conn->close();
        debug_log("ERROR en cambiarEstadoComprobante", $e->getMessage());
        
        return [
            'success' => false,
            'mensaje' => $e->getMessage()
        ];
    }
}
function copiarComprobantesADocumentos($conn, $comprobante_id, $cliente_id) {
    try {
        debug_log("=== COPIANDO COMPROBANTES A DOCUMENTOS ===", [
            'comprobante_id' => $comprobante_id,
            'cliente_id' => $cliente_id
        ]);
        
        if (empty($cliente_id)) {
            debug_log("❌ No se pudo determinar el ID del cliente");
            return false;
        }
        
        // Verificar si existe la tabla documentos_clientes (nombre exacto de tu sistema)
        $check_tabla = $conn->query("SHOW TABLES LIKE 'documentos_clientes'");
        if ($check_tabla->num_rows == 0) {
            debug_log("⚠️ Tabla 'documentos_clientes' no existe, creando...");
            
            // Crear tabla con estructura EXACTA de docclivilla.php
            $sql_crear = "CREATE TABLE IF NOT EXISTS documentos_clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_id INT NOT NULL,
                cliente_dni VARCHAR(20),
                cliente_nombre VARCHAR(255),
                tipo_documento VARCHAR(50) NOT NULL,
                nombre_archivo VARCHAR(255) NOT NULL,
                nombre_original VARCHAR(255) NOT NULL,
                ruta_archivo VARCHAR(500) NOT NULL,
                tamano_archivo INT,
                tipo_mime VARCHAR(100),
                descripcion TEXT,
                fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                subido_por VARCHAR(100),
                FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
                INDEX idx_cliente_id (cliente_id),
                INDEX idx_tipo_documento (tipo_documento)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            
            if (!$conn->query($sql_crear)) {
                throw new Exception("Error al crear tabla documentos_clientes: " . $conn->error);
            }
            
            debug_log("✅ Tabla 'documentos_clientes' creada exitosamente");
        }
        
        // Obtener información del cliente
        $stmt_cliente = $conn->prepare("
            SELECT dni, nombres, apellidos 
            FROM clientes 
            WHERE id = ?
        ");
        $stmt_cliente->bind_param("i", $cliente_id);
        $stmt_cliente->execute();
        $cliente_info = $stmt_cliente->get_result()->fetch_assoc();
        $stmt_cliente->close();
        
        if (!$cliente_info) {
            throw new Exception("Cliente no encontrado");
        }
        
        $cliente_nombre_completo = trim($cliente_info['nombres'] . ' ' . $cliente_info['apellidos']);
        $cliente_dni = $cliente_info['dni'];
        
        // Obtener información del comprobante
        $stmt_comprobante = $conn->prepare("
            SELECT numero_cuota, monto, fecha_vencimiento 
            FROM comprobantes_pago 
            WHERE id = ?
        ");
        $stmt_comprobante->bind_param("i", $comprobante_id);
        $stmt_comprobante->execute();
        $comprobante_info = $stmt_comprobante->get_result()->fetch_assoc();
        $stmt_comprobante->close();
        
        if (!$comprobante_info) {
            throw new Exception("Comprobante no encontrado");
        }
        
        // Obtener los archivos del comprobante
        $stmt_archivos = $conn->prepare("
            SELECT nombre_archivo, nombre_original, ruta_archivo, tipo_archivo, tamaño 
            FROM archivos_comprobantes 
            WHERE comprobante_id = ?
        ");
        $stmt_archivos->bind_param("i", $comprobante_id);
        $stmt_archivos->execute();
        $archivos = $stmt_archivos->get_result();
        $stmt_archivos->close();
        
        if ($archivos->num_rows == 0) {
            debug_log("⚠️ No se encontraron archivos para el comprobante");
            return false;
        }
        
        $archivos_copiados = 0;
        
        // Crear directorio destino siguiendo la estructura de docclivilla.php
        $directorio_base = "documentos_clientes/";
        if (!is_dir($directorio_base)) {
            mkdir($directorio_base, 0755, true);
        }
        
        $directorio_cliente = $directorio_base . "cliente_" . $cliente_id . "/";
        if (!is_dir($directorio_cliente)) {
            mkdir($directorio_cliente, 0755, true);
        }
        
        while ($archivo = $archivos->fetch_assoc()) {
            $ruta_origen = $archivo['ruta_archivo'];
            
            if (!file_exists($ruta_origen)) {
                debug_log("⚠️ Archivo no encontrado: " . $ruta_origen);
                continue;
            }
            
            // Generar nombre único usando el formato de docclivilla.php
            $extension = strtolower(pathinfo($archivo['nombre_original'], PATHINFO_EXTENSION));
            $timestamp = time();
            $nombre_destino = $timestamp . "_" . uniqid() . "." . $extension;
            $ruta_destino = $directorio_cliente . $nombre_destino;
            
            // Copiar archivo
            if (copy($ruta_origen, $ruta_destino)) {
                // Descripción detallada del comprobante
                $descripcion = sprintf(
                    "Comprobante de Pago - Cuota #%d | Monto: S/. %.2f | Vencimiento: %s | Aprobado automáticamente",
                    $comprobante_info['numero_cuota'],
                    $comprobante_info['monto'],
                    date('d/m/Y', strtotime($comprobante_info['fecha_vencimiento']))
                );
                
                // Insertar en documentos_clientes con estructura EXACTA de docclivilla.php
                $stmt_insertar = $conn->prepare("
                    INSERT INTO documentos_clientes 
                    (cliente_id, cliente_dni, cliente_nombre, tipo_documento, nombre_archivo, 
                     nombre_original, ruta_archivo, tamano_archivo, tipo_mime, descripcion, subido_por) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                // Definir valores
                $tipo_doc = 'general'; // Tipo de documento: 'general' o 'contrato'
                $tipo_mime = $archivo['tipo_archivo'] ?? 'application/octet-stream';
                $tamano = $archivo['tamaño'] ?? filesize($ruta_destino);
                $subido_por = 'Sistema (Comprobante Aprobado)';
                
                $stmt_insertar->bind_param("issssssisss",
                    $cliente_id,
                    $cliente_dni,
                    $cliente_nombre_completo,
                    $tipo_doc,
                    $nombre_destino,
                    $archivo['nombre_original'],
                    $ruta_destino,
                    $tamano,
                    $tipo_mime,
                    $descripcion,
                    $subido_por
                );
                
                if ($stmt_insertar->execute()) {
                    $archivos_copiados++;
                    debug_log("✅ Archivo copiado exitosamente", [
                        'origen' => $ruta_origen,
                        'destino' => $ruta_destino,
                        'documento_id' => $conn->insert_id,
                        'cliente' => $cliente_nombre_completo,
                        'dni' => $cliente_dni
                    ]);
                } else {
                    debug_log("❌ Error insertando registro en documentos_clientes: " . $stmt_insertar->error);
                }
                
                $stmt_insertar->close();
                
            } else {
                debug_log("❌ Error copiando archivo: " . $ruta_origen);
            }
        }
        
        debug_log("✅ Proceso de copia completado", [
            'archivos_copiados' => $archivos_copiados,
            'cliente' => $cliente_nombre_completo,
            'comprobante_id' => $comprobante_id
        ]);
        
        return $archivos_copiados > 0;
        
    } catch (Exception $e) {
        debug_log("❌ ERROR en copiarComprobantesADocumentos", $e->getMessage());
        return false;
    }
}

// Función CORREGIDA para revertir pago
function revertirPagoCuota($conn, $cliente_info, $numero_cuota) {
    try {
        debug_log("=== REVIRTIENDO PAGO DE CUOTA ===", [
            'cliente_info' => $cliente_info,
            'numero_cuota' => $numero_cuota
        ]);
        
        $cliente_dni = $cliente_info['dni'] ?? null;
        $cliente_id = $cliente_info['id'] ?? null;
        
        if (empty($cliente_dni) && empty($cliente_id)) {
            throw new Exception('No se encontró DNI ni ID del cliente para revertir el pago');
        }
        
        // Detectar tabla de cronograma
        $tablas_posibles = ['cronograma_pagos', 'cuotas', 'pagos_programados', 'cronograma'];
        $tabla_encontrada = null;
        
        foreach ($tablas_posibles as $tabla) {
            $result = $conn->query("SHOW TABLES LIKE '$tabla'");
            if ($result->num_rows > 0) {
                $tabla_encontrada = $tabla;
                break;
            }
        }
        
        if (!$tabla_encontrada) {
            throw new Exception('No se encontró la tabla de cronograma/cuotas');
        }
        
        // Obtener columnas
        $columnas = [];
        $result = $conn->query("DESCRIBE $tabla_encontrada");
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
        }
        
        // Construir query para revertir
        $set_clauses = [];
        $tipos_parametros = "";
        $valores = [];
        
        if (in_array('pagado', $columnas)) {
            $set_clauses[] = "pagado = ?";
            $tipos_parametros .= "i";
            $valores[] = 0;
        }
        
        if (in_array('estado', $columnas)) {
            $set_clauses[] = "estado = ?";
            $tipos_parametros .= "s";
            $valores[] = 'pendiente';
        }
        
        if (in_array('fecha_pago', $columnas)) {
            $set_clauses[] = "fecha_pago = NULL";
        }
        
        if (in_array('monto_pagado', $columnas)) {
            $set_clauses[] = "monto_pagado = NULL";
        }
        
        if (in_array('metodo_pago', $columnas)) {
            $set_clauses[] = "metodo_pago = NULL";
        }
        
        if (empty($set_clauses)) {
            throw new Exception('No se encontraron columnas adecuadas para revertir el pago');
        }
        
        // Construir WHERE clause
        $where_conditions = [];
        
        if (!empty($cliente_dni)) {
            if (in_array('cliente_dni', $columnas)) {
                $where_conditions[] = "cliente_dni = ?";
                $tipos_parametros .= "s";
                $valores[] = $cliente_dni;
            } elseif (in_array('dni', $columnas)) {
                $where_conditions[] = "dni = ?";
                $tipos_parametros .= "s";
                $valores[] = $cliente_dni;
            }
        }
        
        if (empty($where_conditions) && !empty($cliente_id)) {
            if (in_array('cliente_id', $columnas)) {
                $where_conditions[] = "cliente_id = ?";
                $tipos_parametros .= "i";
                $valores[] = $cliente_id;
            } elseif (in_array('id_cliente', $columnas)) {
                $where_conditions[] = "id_cliente = ?";
                $tipos_parametros .= "i";
                $valores[] = $cliente_id;
            }
        }
        
        if (in_array('numero_cuota', $columnas)) {
            $where_conditions[] = "numero_cuota = ?";
            $tipos_parametros .= "i";
            $valores[] = $numero_cuota;
        } elseif (in_array('cuota', $columnas)) {
            $where_conditions[] = "cuota = ?";
            $tipos_parametros .= "i";
            $valores[] = $numero_cuota;
        }
        
        if (empty($where_conditions)) {
            throw new Exception('No se encontraron columnas adecuadas para identificar la cuota');
        }
        
        $sql = "UPDATE $tabla_encontrada SET " . implode(', ', $set_clauses) . 
               " WHERE " . implode(' AND ', $where_conditions);
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception('Error al preparar consulta de reversión: ' . $conn->error);
        }
        
        $stmt->bind_param($tipos_parametros, ...$valores);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al ejecutar reversión: ' . $stmt->error);
        }
        
        debug_log("✅ Pago revertido exitosamente", [
            'filas_afectadas' => $stmt->affected_rows
        ]);
        
        return true;
        
    } catch (Exception $e) {
        debug_log("ERROR en revertirPagoCuota", $e->getMessage());
        throw $e;
    }
}

// Función para verificar y crear tablas mejorada
function verificarYCrearTablas($conexion) {
    try {
        // Verificar si ya existe la tabla comprobantes_pago
        $result = $conexion->query("SHOW TABLES LIKE 'comprobantes_pago'");
        $tabla_existe = ($result->num_rows > 0);
        
        if (!$tabla_existe) {
            debug_log("Tabla comprobantes_pago no existe, creándola...");
            
            $sql_comprobantes = "CREATE TABLE comprobantes_pago (
                id INT AUTO_INCREMENT PRIMARY KEY,
                cliente_lote_id INT NOT NULL,
                numero_cuota INT NOT NULL,
                monto DECIMAL(10,2) NOT NULL,
                fecha_vencimiento DATE NOT NULL,
                metodo_pago VARCHAR(50) NOT NULL DEFAULT 'yape',
                fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
                observaciones TEXT NULL,
                fecha_revision TIMESTAMP NULL,
                revisado_por INT NULL,
                INDEX idx_cliente_cuota (cliente_lote_id, numero_cuota),
                INDEX idx_fecha_subida (fecha_subida),
                INDEX idx_estado (estado)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            if (!$conexion->query($sql_comprobantes)) {
                throw new Exception("Error al crear tabla comprobantes_pago: " . $conexion->error);
            }
        }
        
        // Verificar tabla archivos_comprobantes
        $result = $conexion->query("SHOW TABLES LIKE 'archivos_comprobantes'");
        if ($result->num_rows == 0) {
            $sql_archivos = "CREATE TABLE archivos_comprobantes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                comprobante_id INT NOT NULL,
                nombre_archivo VARCHAR(255) NOT NULL,
                nombre_original VARCHAR(255) NOT NULL,
                tipo_archivo VARCHAR(100) NOT NULL,
                tamaño INT NOT NULL,
                ruta_archivo VARCHAR(500) NOT NULL,
                fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_comprobante (comprobante_id),
                FOREIGN KEY (comprobante_id) REFERENCES comprobantes_pago(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            if (!$conexion->query($sql_archivos)) {
                throw new Exception("Error al crear tabla archivos_comprobantes: " . $conexion->error);
            }
        }
        
        return true;
        
    } catch (Exception $e) {
        debug_log("Error en verificarYCrearTablas", $e->getMessage());
        return false;
    }
}

// Procesar acciones AJAX (CORREGIDO)
if (isset($_POST['accion'])) {
    header('Content-Type: application/json');
    
    if ($_POST['accion'] === 'cambiar_estado') {
        $proyecto = $_POST['proyecto'] ?? '';
        $comprobante_id = intval($_POST['comprobante_id'] ?? 0);
        $nuevo_estado = $_POST['nuevo_estado'] ?? '';
        $observaciones = $_POST['observaciones'] ?? '';
        
        debug_log("=== CAMBIO DE ESTADO SOLICITADO ===", [
            'proyecto' => $proyecto,
            'comprobante_id' => $comprobante_id,
            'nuevo_estado' => $nuevo_estado,
            'observaciones' => $observaciones
        ]);
        
        $resultado = cambiarEstadoComprobante($proyectos, $proyecto, $comprobante_id, $nuevo_estado, $observaciones);
        
        echo json_encode($resultado);
        exit;
    }
}

// Función de diagnóstico para debug
function diagnosticarEstructuraDB($proyectos) {
    $diagnostico = [];
    
    foreach ($proyectos as $proyecto => $config) {
        $conn = conectarBD($config);
        if (!$conn) {
            $diagnostico[$proyecto] = ['error' => 'No se pudo conectar'];
            continue;
        }
        
        $info = [
            'conexion' => 'OK',
            'tablas' => [],
            'tabla_cronograma' => null,
            'columnas_cronograma' => [],
            'tabla_clientes' => null,
            'columnas_clientes' => []
        ];
        
        try {
            // Listar todas las tablas
            $result = $conn->query("SHOW TABLES");
            while ($row = $result->fetch_array()) {
                $info['tablas'][] = $row[0];
            }
            
            // Buscar tabla de cronograma
            $tablas_cronograma = ['cronograma_pagos', 'cuotas', 'pagos_programados', 'cronograma'];
            foreach ($tablas_cronograma as $tabla) {
                if (in_array($tabla, $info['tablas'])) {
                    $info['tabla_cronograma'] = $tabla;
                    
                    // Obtener columnas
                    $result = $conn->query("DESCRIBE $tabla");
                    while ($row = $result->fetch_assoc()) {
                        $info['columnas_cronograma'][] = $row['Field'];
                    }
                    break;
                }
            }
            
            // Verificar tabla clientes
            if (in_array('clientes', $info['tablas'])) {
                $info['tabla_clientes'] = 'clientes';
                
                $result = $conn->query("DESCRIBE clientes");
                while ($row = $result->fetch_assoc()) {
                    $info['columnas_clientes'][] = $row['Field'];
                }
                
                // Contar clientes
                $result = $conn->query("SELECT COUNT(*) as total FROM clientes");
                $info['total_clientes'] = $result->fetch_assoc()['total'];
            }
            
            // Verificar tabla comprobantes_pago
            if (in_array('comprobantes_pago', $info['tablas'])) {
                $result = $conn->query("SELECT COUNT(*) as total FROM comprobantes_pago");
                $info['total_comprobantes'] = $result->fetch_assoc()['total'];
            }
            
        } catch (Exception $e) {
            $info['error'] = $e->getMessage();
        }
        
        $diagnostico[$proyecto] = $info;
        $conn->close();
    }
    
    return $diagnostico;
}

// Endpoint de diagnóstico
if (isset($_GET['diagnostico_db'])) {
    header('Content-Type: application/json');
    echo json_encode(diagnosticarEstructuraDB($proyectos), JSON_PRETTY_PRINT);
    exit;
}

// Función mejorada para subir comprobante
function subirComprobante($proyectos, $cliente_lote_id) {
    try {
        debug_log("=== INICIO SUBIDA COMPROBANTE ===");
        debug_log("Cliente Lote ID", $cliente_lote_id);
        debug_log("Proyecto actual", $_SESSION['proyecto_actual'] ?? 'NO DEFINIDO');
        
        // Validar cliente_lote_id
        if (empty($cliente_lote_id) || !is_numeric($cliente_lote_id)) {
            throw new Exception('ID de cliente-lote no válido: ' . $cliente_lote_id);
        }
        
        // Obtener conexión
        $conexion = obtenerConexionActual($proyectos);
        if (!$conexion) {
            throw new Exception('No se pudo conectar a la base de datos del proyecto');
        }
        
        // Verificar que la conexión esté activa
        if (!$conexion->ping()) {
            throw new Exception('La conexión a la base de datos está inactiva');
        }
        
        // Verificar y crear tablas
        if (!verificarYCrearTablas($conexion)) {
            throw new Exception('No se pudieron verificar/crear las tablas necesarias');
        }
        
        // Validar que el cliente existe y obtener su información
        $cliente_info = obtenerInfoCliente($conexion, $cliente_lote_id);
        if (!$cliente_info) {
            throw new Exception("Cliente con ID $cliente_lote_id no encontrado");
        }
        
        debug_log("Cliente validado", $cliente_info);
        
        // Validar datos POST
        $campos_requeridos = ['numero_cuota', 'monto', 'fecha_vencimiento'];
        foreach ($campos_requeridos as $campo) {
            if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
                throw new Exception("Campo requerido faltante: $campo");
            }
        }
        
        // Validar y sanitizar datos
        $numero_cuota = filter_var($_POST['numero_cuota'], FILTER_VALIDATE_INT);
        if ($numero_cuota === false || $numero_cuota <= 0) {
            throw new Exception('Número de cuota no válido: ' . $_POST['numero_cuota']);
        }
        
        $monto = filter_var($_POST['monto'], FILTER_VALIDATE_FLOAT);
        if ($monto === false || $monto <= 0) {
            throw new Exception('Monto no válido: ' . $_POST['monto']);
        }
        
        $fecha_vencimiento = $_POST['fecha_vencimiento'];
        if (!DateTime::createFromFormat('Y-m-d', $fecha_vencimiento)) {
            throw new Exception('Fecha de vencimiento no válida: ' . $fecha_vencimiento);
        }
        
        $metodo_pago = $_POST['metodo_pago'] ?? 'yape';
        $metodos_validos = ['yape', 'transferencia', 'efectivo'];
        if (!in_array($metodo_pago, $metodos_validos)) {
            throw new Exception('Método de pago no válido: ' . $metodo_pago);
        }
        
        // Validar archivos
        if (empty($_FILES)) {
            throw new Exception('No se recibieron archivos en $_FILES');
        }
        
        $archivos_subidos = [];
        foreach ($_FILES as $key => $archivo) {
            if (strpos($key, 'comprobante_') === 0) {
                if ($archivo['error'] === UPLOAD_ERR_OK) {
                    if (!is_uploaded_file($archivo['tmp_name'])) {
                        throw new Exception("Archivo $key no es un archivo subido válido");
                    }
                    $archivos_subidos[] = $archivo;
                } else {
                    throw new Exception("Error en archivo $key: " . obtenerMensajeErrorUpload($archivo['error']));
                }
            }
        }
        
        if (empty($archivos_subidos)) {
            throw new Exception('No se recibieron archivos válidos para procesar');
        }
        
        // Crear directorio
        $upload_dir = 'uploads/comprobantes/' . $cliente_lote_id . '/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                throw new Exception('No se pudo crear el directorio de subida');
            }
        }
        
        // Iniciar transacción
        if (!$conexion->begin_transaction()) {
            throw new Exception('No se pudo iniciar la transacción: ' . $conexion->error);
        }
        
        // Verificar si ya existe comprobante para esta cuota
        $stmt = $conexion->prepare("SELECT id FROM comprobantes_pago WHERE cliente_lote_id = ? AND numero_cuota = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $cliente_lote_id, $numero_cuota);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $comprobante_existente = $resultado->fetch_assoc();
                
                // Eliminar comprobante existente y sus archivos
                $stmt2 = $conexion->prepare("SELECT ruta_archivo FROM archivos_comprobantes WHERE comprobante_id = ?");
                if ($stmt2) {
                    $stmt2->bind_param("i", $comprobante_existente['id']);
                    $stmt2->execute();
                    $archivos_resultado = $stmt2->get_result();
                    
                    while ($archivo_row = $archivos_resultado->fetch_assoc()) {
                        if (file_exists($archivo_row['ruta_archivo'])) {
                            unlink($archivo_row['ruta_archivo']);
                        }
                    }
                    $stmt2->close();
                }
                
                // Eliminar registros
                $conexion->query("DELETE FROM archivos_comprobantes WHERE comprobante_id = " . $comprobante_existente['id']);
                $conexion->query("DELETE FROM comprobantes_pago WHERE id = " . $comprobante_existente['id']);
            }
            $stmt->close();
        }
        
        // Insertar nuevo comprobante
        $sql = "INSERT INTO comprobantes_pago (cliente_lote_id, numero_cuota, monto, fecha_vencimiento, metodo_pago, fecha_subida, estado) VALUES (?, ?, ?, ?, ?, NOW(), 'pendiente')";
        $stmt = $conexion->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Error al preparar consulta de inserción: ' . $conexion->error);
        }
        
        $stmt->bind_param("iidss", $cliente_lote_id, $numero_cuota, $monto, $fecha_vencimiento, $metodo_pago);
        
        if (!$stmt->execute()) {
            throw new Exception('Error al insertar comprobante: ' . $stmt->error);
        }
        
        $comprobante_id = $conexion->insert_id;
        $stmt->close();
        
        // Procesar archivos
        $archivos_procesados = [];
        foreach ($archivos_subidos as $archivo) {
            $resultado = procesarArchivoComprobante($archivo, $upload_dir, $comprobante_id, $conexion);
            
            if ($resultado['success']) {
                $archivos_procesados[] = $resultado['archivo'];
            } else {
                throw new Exception("Error procesando archivo {$archivo['name']}: " . $resultado['error']);
            }
        }
        
        // Confirmar transacción
        if (!$conexion->commit()) {
            throw new Exception('Error al confirmar la transacción: ' . $conexion->error);
        }
        
        debug_log("=== COMPROBANTE PROCESADO EXITOSAMENTE ===", [
            'comprobante_id' => $comprobante_id,
            'archivos_procesados' => count($archivos_procesados)
        ]);
        
        return [
            'success' => true,
            'mensaje' => 'Comprobante enviado exitosamente',
            'comprobante_id' => $comprobante_id,
            'archivos_procesados' => count($archivos_procesados)
        ];
        
    } catch (Exception $e) {
        // Rollback de transacción si está activa
        if (isset($conexion) && $conexion) {
            try {
                if ($conexion->ping()) {
                    $conexion->rollback();
                }
            } catch (Exception $rollbackError) {
                debug_log("Error en rollback", $rollbackError->getMessage());
            }
        }
        
        debug_log("ERROR en subirComprobante", [
            'mensaje' => $e->getMessage(),
            'archivo' => $e->getFile(),
            'linea' => $e->getLine()
        ]);
        
        return [
            'success' => false,
            'mensaje' => $e->getMessage()
        ];
        
    } finally {
        // Cerrar conexión si existe
        if (isset($conexion) && $conexion) {
            try {
                if ($conexion->ping()) {
                    $conexion->close();
                }
            } catch (Exception $closeError) {
                debug_log("Error cerrando conexión", $closeError->getMessage());
            }
        }
    }
}

function procesarArchivoComprobante($archivo, $upload_dir, $comprobante_id, $conexion) {
    try {
        // Validar archivo
        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new Exception('Archivo no válido para procesamiento');
        }
        
        // Generar nombre único
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $nombre_unico = 'comprobante_' . $comprobante_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
        $ruta_completa = $upload_dir . $nombre_unico;
        
        // Mover archivo
        if (!move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            throw new Exception('No se pudo mover el archivo');
        }
        
        // Insertar registro en base de datos
        $sql = "INSERT INTO archivos_comprobantes (comprobante_id, nombre_archivo, nombre_original, tipo_archivo, tamaño, ruta_archivo, fecha_subida) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            throw new Exception('Error al preparar consulta de archivo: ' . $conexion->error);
        }
        
        $stmt->bind_param("isssds", 
            $comprobante_id, 
            $nombre_unico, 
            $archivo['name'], 
            $archivo['type'], 
            $archivo['size'], 
            $ruta_completa
        );
        
        if (!$stmt->execute()) {
            // Si falla la inserción, eliminar el archivo
            if (file_exists($ruta_completa)) {
                unlink($ruta_completa);
            }
            throw new Exception('Error al insertar registro de archivo: ' . $stmt->error);
        }
        
        $archivo_id = $conexion->insert_id;
        $stmt->close();
        
        return [
            'success' => true,
            'archivo' => [
                'id' => $archivo_id,
                'nombre' => $nombre_unico,
                'original' => $archivo['name'],
                'ruta' => $ruta_completa
            ]
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
function obtenerComprobantesCompletos($proyectos) {
    $comprobantes = [];
    
    foreach ($proyectos as $proyecto => $config) {
        $conn = conectarBD($config);
        if (!$conn) {
            debug_log("Error conectando a proyecto: $proyecto");
            continue;
        }
        
        try {
            // Query MEJORADA que incluye TODA la información necesaria
            $sql = "
                SELECT 
                    cp.id,
                    cp.cliente_lote_id,
                    cp.numero_cuota,
                    cp.monto,
                    cp.fecha_vencimiento,
                    cp.metodo_pago,
                    cp.fecha_subida,
                    cp.estado,
                    cp.observaciones,
                    cp.fecha_revision,
                    
                    -- Información del cliente con múltiples intentos de búsqueda
                    COALESCE(c1.dni, c2.dni, c3.dni) as cliente_dni,
                    COALESCE(c1.nombres, c2.nombres, c3.nombres) as cliente_nombres,
                    COALESCE(c1.apellidos, c2.apellidos, c3.apellidos) as cliente_apellidos,
                    COALESCE(
                        CONCAT(c1.nombres, ' ', c1.apellidos),
                        CONCAT(c2.nombres, ' ', c2.apellidos),
                        CONCAT(c3.nombres, ' ', c3.apellidos),
                        'Cliente no encontrado'
                    ) as cliente_nombre_completo,
                    
                    -- Información del proyecto
                    ? as proyecto,
                    ? as proyecto_nombre,
                    
                    -- Archivos (concatenados)
                    GROUP_CONCAT(ac.nombre_original SEPARATOR ',') as archivos,
                    GROUP_CONCAT(ac.ruta_archivo SEPARATOR ',') as rutas_archivos,
                    GROUP_CONCAT(ac.tipo_archivo SEPARATOR ',') as tipos_archivos
                    
                FROM comprobantes_pago cp
                
                -- Múltiples intentos de JOIN para encontrar el cliente
                LEFT JOIN clientes c1 ON cp.cliente_lote_id = c1.id
                LEFT JOIN clientes c2 ON cp.cliente_lote_id = c2.cliente_lote_id
                LEFT JOIN clientes c3 ON cp.cliente_lote_id = c3.lote_id
                
                -- JOIN con archivos
                LEFT JOIN archivos_comprobantes ac ON cp.id = ac.comprobante_id
                
                GROUP BY cp.id
                ORDER BY cp.fecha_subida DESC
            ";
            
            $stmt = $conn->prepare($sql);
            $proyecto_nombre = ucfirst($proyecto);
            $stmt->bind_param("ss", $proyecto, $proyecto_nombre);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                // Si no se encontró cliente por JOIN, intentar búsqueda manual
                if (empty($row['cliente_dni'])) {
                    $cliente_info = buscarClientePorId($conn, $row['cliente_lote_id']);
                    if ($cliente_info) {
                        $row['cliente_dni'] = $cliente_info['dni'];
                        $row['cliente_nombres'] = $cliente_info['nombres'];
                        $row['cliente_apellidos'] = $cliente_info['apellidos'];
                        $row['cliente_nombre_completo'] = $cliente_info['nombre_completo'];
                    }
                }
                
                $comprobantes[] = $row;
            }
            
        } catch (Exception $e) {
            debug_log("Error obteniendo comprobantes de $proyecto", $e->getMessage());
        }
        
        $conn->close();
    }
    
    return $comprobantes;
}
function buscarClientePorId($conn, $cliente_lote_id) {
    $posibles_queries = [
        "SELECT id, dni, nombres, apellidos, CONCAT(nombres, ' ', apellidos) as nombre_completo FROM clientes WHERE id = ?",
        "SELECT id, dni, nombres, apellidos, CONCAT(nombres, ' ', apellidos) as nombre_completo FROM clientes WHERE cliente_lote_id = ?",
        "SELECT id, dni, nombres, apellidos, CONCAT(nombres, ' ', apellidos) as nombre_completo FROM clientes WHERE lote_id = ?",
        "SELECT id, dni, nombres, apellidos, CONCAT(nombres, ' ', apellidos) as nombre_completo FROM clientes WHERE cliente_id = ?"
    ];
    
    foreach ($posibles_queries as $sql) {
        try {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                return $result->fetch_assoc();
            }
        } catch (Exception $e) {
            continue; // Probar siguiente query
        }
    }
    
    return null;
}

function obtenerMensajeErrorUpload($error_code) {
    switch ($error_code) {
        case UPLOAD_ERR_OK:
            return 'No hay error, archivo subido exitosamente';
        case UPLOAD_ERR_INI_SIZE:
            return 'El archivo excede el tamaño máximo permitido en php.ini';
        case UPLOAD_ERR_FORM_SIZE:
            return 'El archivo excede el tamaño máximo permitido en el formulario';
        case UPLOAD_ERR_PARTIAL:
            return 'El archivo fue subido parcialmente';
        case UPLOAD_ERR_NO_FILE:
            return 'No se subió ningún archivo';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Falta el directorio temporal';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Error al escribir el archivo en disco';
        case UPLOAD_ERR_EXTENSION:
            return 'Una extensión PHP detuvo la subida del archivo';
        default:
            return 'Error desconocido: ' . $error_code;
    }
}

// Manejar subida de comprobantes
if (isset($_POST['accion']) && $_POST['accion'] === 'subir_comprobante') {
    header('Content-Type: application/json');
    
    try {
        // Obtener cliente_lote_id con múltiples estrategias
        $cliente_lote_id = null;
        
        if (isset($_POST['cliente_lote_id']) && !empty($_POST['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_POST['cliente_lote_id'];
        } elseif (isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_logueado']['cliente_lote_id'];
        } elseif (isset($_SESSION['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_lote_id'];
        } elseif (isset($_SESSION['cliente_logueado']['id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_logueado']['id'];
        }
        
        if (!$cliente_lote_id || $cliente_lote_id <= 0) {
            throw new Exception('No se pudo obtener el ID del cliente. Verifica tu sesión.');
        }
        
        $resultado = subirComprobante($proyectos, $cliente_lote_id);
        echo json_encode($resultado);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error interno: ' . $e->getMessage()
        ]);
    }
    exit;
}

// Obtener comprobantes para mostrar
$comprobantes = obtenerTodosComprobantes($proyectos);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Clientes Virtuales - Inmobiliaria Beatriz Campos</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
    <style>
:root {
    --primary: #E91E8C;
    --primary-dark: #0284c7;
    --primary-light: #38bdf8;
    --secondary: #06b6d4;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --dark: #6B2F6B;
    --gray: #64748b;
    --light-gray: #e2e8f0;
    --bg: #f1f5f9;
    --white: #ffffff;
    --sidebar-width: 280px;
    --topbar-height: 70px;
    --radius: 12px;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 10px 25px rgba(0, 0, 0, 0.15);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    background: var(--bg);
    color: var(--dark);
    line-height: 1.6;
    overflow-x: hidden;
}

/* ============================================
   SIDEBAR NAVIGATION
============================================ */
.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: var(--sidebar-width);
    height: 100vh;
    background: #f5f7fa;
    padding: 20px;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    box-shadow: var(--shadow-lg);
    transition: var(--transition);
}

.sidebar-header {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px 15px;
    margin-bottom: 30px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar-logo {
    width: 45px;
    height: 45px;
    object-fit: contain;
}

.sidebar-header h2 {
    color: var(--white);
    font-size: 20px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-light), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.sidebar-nav {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 8px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
}

.sidebar-nav::-webkit-scrollbar {
    width: 6px;
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 10px;
}

.nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    border-radius: 10px;
    transition: var(--transition);
    font-weight: 500;
    font-size: 14px;
    position: relative;
    overflow: hidden;
}

.nav-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    width: 4px;
    height: 100%;
    background: var(--primary);
    transform: scaleY(0);
    transition: var(--transition);
}

.nav-item:hover {
    background: rgba(233, 30, 140, 0.1);
    color: var(--white);
    transform: translateX(5px);
}

.nav-item:hover::before {
    transform: scaleY(1);
}

.nav-item.active {
    background: linear-gradient(135deg, rgba(233, 30, 140, 0.2), rgba(6, 182, 212, 0.2));
    color: var(--white);
    box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
}

.nav-item.active::before {
    transform: scaleY(1);
}

.nav-item svg {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
}

.sidebar-footer {
    margin-top: auto;
    padding-top: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.user-info {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 10px;
    cursor: pointer;
    transition: var(--transition);
}

.user-info:hover {
    background: rgba(255, 255, 255, 0.1);
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-weight: 700;
    font-size: 16px;
}

.user-details {
    display: flex;
    flex-direction: column;
}

.user-name {
    color: var(--white);
    font-weight: 600;
    font-size: 14px;
}

.user-role {
    color: rgba(255, 255, 255, 0.6);
    font-size: 12px;
}

/* ============================================
   MAIN CONTENT
============================================ */
.main-content {
    margin-left: var(--sidebar-width);
    min-height: 100vh;
    padding: 20px 30px;
    transition: var(--transition);
}

/* ============================================
   TOPBAR
============================================ */
.topbar {
    background: var(--white);
    padding: 15px 25px;
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    position: sticky;
    top: 20px;
    z-index: 100;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 20px;
}

.menu-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    transition: var(--transition);
}

.menu-toggle svg {
    width: 24px;
    height: 24px;
    color: var(--dark);
}

.menu-toggle:hover {
    background: var(--light-gray);
}

.page-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--dark);
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.topbar-btn {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    border: none;
    background: var(--light-gray);
    color: var(--gray);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    position: relative;
}

.topbar-btn svg {
    width: 20px;
    height: 20px;
}

.topbar-btn:hover {
    background: var(--primary);
    color: var(--white);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

/* ============================================
   STATISTICS CARDS
============================================ */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: var(--white);
    padding: 25px;
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    display: flex;
    align-items: center;
    gap: 20px;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    transform: scaleX(0);
    transition: var(--transition);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.stat-card:hover::before {
    transform: scaleX(1);
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon svg {
    width: 28px;
    height: 28px;
}

.stat-total .stat-icon {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: var(--primary);
}

.stat-pending .stat-icon {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: var(--warning);
}

.stat-approved .stat-icon {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: var(--success);
}

.stat-rejected .stat-icon {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: var(--danger);
}

.stat-content {
    flex: 1;
}

.stat-label {
    display: block;
    font-size: 13px;
    color: var(--gray);
    font-weight: 500;
    margin-bottom: 5px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-value {
    font-size: 28px;
    font-weight: 700;
    color: var(--dark);
}

/* ============================================
   FILTERS CONTAINER
============================================ */
.filters-container {
    background: var(--white);
    padding: 25px;
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    margin-bottom: 30px;
}

.filters-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--light-gray);
}

.filters-header h2 {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 20px;
    font-weight: 700;
    color: var(--dark);
}

.filters-header svg {
    width: 24px;
    height: 24px;
    color: var(--primary);
}

.btn-reset-filters {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    background: var(--light-gray);
    color: var(--gray);
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: var(--transition);
}

.btn-reset-filters svg {
    width: 18px;
    height: 18px;
}

.btn-reset-filters:hover {
    background: var(--danger);
    color: var(--white);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: var(--gray);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-group label svg {
    width: 16px;
    height: 16px;
    color: var(--primary);
}

.filter-group select,
.filter-group input {
    padding: 12px 15px;
    border: 2px solid var(--light-gray);
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: var(--dark);
    background: var(--white);
    transition: var(--transition);
    font-family: inherit;
}

.filter-group select:focus,
.filter-group input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(233, 30, 140, 0.1);
}

.filter-group input::placeholder {
    color: var(--gray);
    opacity: 0.6;
}

.filters-footer {
    padding-top: 15px;
    border-top: 1px solid var(--light-gray);
    text-align: center;
}

#resultadosCount {
    display: inline-block;
    padding: 8px 16px;
    background: linear-gradient(135deg, rgba(233, 30, 140, 0.1), rgba(6, 182, 212, 0.1));
    border-radius: 20px;
    color: var(--primary);
    font-weight: 600;
    font-size: 14px;
}

/* ============================================
   COMPROBANTES CONTAINER
============================================ */
.comprobantes-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
    gap: 25px;
}

.comprobante-card {
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    transition: var(--transition);
    border: 2px solid transparent;
}

.comprobante-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary);
}

/* ============================================
   CARD HEADER
============================================ */
.card-header {
    padding: 20px;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid var(--light-gray);
}

.card-header-left,
.card-header-right {
    display: flex;
    align-items: center;
    gap: 12px;
}

.card-id {
    font-size: 18px;
    font-weight: 700;
    color: var(--dark);
    background: var(--white);
    padding: 6px 12px;
    border-radius: 6px;
    box-shadow: var(--shadow-sm);
}

.badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.badge-pendiente {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
}

.badge-aprobado {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

.badge-rechazado {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
}

.card-project {
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    background: rgba(233, 30, 140, 0.1);
    padding: 4px 10px;
    border-radius: 6px;
}

.card-menu-btn {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    border: none;
    background: var(--white);
    color: var(--gray);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
}

.card-menu-btn:hover {
    background: var(--light-gray);
    color: var(--primary);
}

/* ============================================
   CARD BODY
============================================ */
.card-body {
    padding: 20px;
}

.client-section {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--light-gray);
}

.client-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-weight: 700;
    font-size: 20px;
    flex-shrink: 0;
    box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
}

.client-info h3 {
    font-size: 16px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 5px;
}

.client-info p {
    font-size: 13px;
    color: var(--gray);
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.separator {
    color: var(--light-gray);
}

.payment-details {
    margin-bottom: 20px;
}

.detail-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    margin-bottom: 15px;
}

.detail-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px;
    background: var(--bg);
    border-radius: 8px;
    transition: var(--transition);
}

.detail-item:hover {
    background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), rgba(6, 182, 212, 0.05));
}

.detail-item svg {
    width: 20px;
    height: 20px;
    color: var(--primary);
    flex-shrink: 0;
    margin-top: 2px;
}

.detail-item > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.detail-label {
    font-size: 11px;
    font-weight: 600;
    color: var(--gray);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    font-size: 14px;
    font-weight: 700;
    color: var(--dark);
}

.detail-value.amount {
    color: var(--success);
    font-size: 16px;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    background: linear-gradient(135deg, rgba(233, 30, 140, 0.05), rgba(6, 182, 212, 0.05));
    border-radius: 8px;
    border-left: 4px solid var(--primary);
}

.payment-method svg {
    width: 20px;
    height: 20px;
    color: var(--primary);
}

.payment-method span {
    font-weight: 600;
    color: var(--dark);
    text-transform: capitalize;
}

/* ============================================
   ATTACHMENTS SECTION
============================================ */
.attachments-section {
    margin-bottom: 20px;
}

.attachments-section h4 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 12px;
}

.attachments-section svg {
    width: 18px;
    height: 18px;
    color: var(--primary);
}

.attachments-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.attachment-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: var(--bg);
    border-radius: 8px;
    text-decoration: none;
    color: var(--dark);
    transition: var(--transition);
    border: 2px solid transparent;
}

.attachment-item:hover {
    background: var(--white);
    border-color: var(--primary);
    transform: translateX(5px);
}

.attachment-icon {
    font-size: 24px;
    flex-shrink: 0;
}

.attachment-item span {
    flex: 1;
    font-size: 13px;
    font-weight: 600;
}

.attachment-item svg {
    width: 16px;
    height: 16px;
    color: var(--primary);
    flex-shrink: 0;
}

/* ============================================
   OBSERVATIONS SECTION
============================================ */
.observations-section {
    padding: 15px;
    background: linear-gradient(135deg, rgba(251, 191, 36, 0.05), rgba(245, 158, 11, 0.05));
    border-left: 4px solid var(--warning);
    border-radius: 8px;
    margin-bottom: 20px;
}

.observations-section h4 {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    font-weight: 700;
    color: var(--warning);
    margin-bottom: 10px;
}

.observations-section svg {
    width: 18px;
    height: 18px;
}

.observations-section p {
    font-size: 13px;
    color: var(--gray);
    line-height: 1.6;
}

/* ============================================
   CARD ACTIONS
============================================ */
.card-actions {
    padding: 20px;
    background: var(--bg);
    border-top: 2px solid var(--light-gray);
}

.action-input {
    width: 100%;
    padding: 12px;
    border: 2px solid var(--light-gray);
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    resize: vertical;
    min-height: 80px;
    margin-bottom: 15px;
    transition: var(--transition);
}

.action-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(233, 30, 140, 0.1);
}

.action-buttons {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 15px;
}

.btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
}

.btn svg {
    width: 18px;
    height: 18px;
}

.btn-success {
    background: linear-gradient(135deg, #10b981, #059669);
    color: var(--white);
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
}

.btn-warning {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: var(--white);
    box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4);
}

.btn-danger {
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: var(--white);
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
}

.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
}

.btn-cobranza {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: var(--white);
    box-shadow: 0 4px 15px rgba(233, 30, 140, 0.3);
}

.btn-cobranza:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(233, 30, 140, 0.4);
}

/* ============================================
   COBRANZA SECTION
============================================ */
.cobranza-section {
    padding: 20px;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.08), rgba(5, 150, 105, 0.08));
    border-left: 4px solid var(--success);
    border-radius: 10px;
    animation: slideInUp 0.5s ease-out;
}

.cobranza-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}

.cobranza-header svg {
    width: 22px;
    height: 22px;
    color: var(--success);
}

.cobranza-header h4 {
    font-size: 16px;
    font-weight: 700;
    color: var(--success);
}

.cobranza-section p {
    font-size: 13px;
    color: var(--gray);
    margin-bottom: 15px;
}

/* ============================================
   EMPTY STATE
============================================ */
.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 80px 20px;
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
}

.empty-state svg {
    width: 80px;
    height: 80px;
    color: var(--light-gray);
    margin-bottom: 20px;
}

.empty-state h3 {
    font-size: 24px;
    font-weight: 700;
    color: var(--dark);
    margin-bottom: 10px;
}

.empty-state p {
    font-size: 14px;
    color: var(--gray);
}

/* ============================================
   ANIMATIONS
============================================ */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

/* ============================================
   RESPONSIVE DESIGN
============================================ */
@media (max-width: 1200px) {
    .comprobantes-container {
        grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    }
    
    .detail-row {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 992px) {
    :root {
        --sidebar-width: 0px;
    }
    
    .sidebar {
        transform: translateX(-100%);
    }
    
    .sidebar.active {
        transform: translateX(0);
    }
    
    .main-content {
        margin-left: 0;
    }
    
    .menu-toggle {
        display: block;
    }
    
    .comprobantes-container {
        grid-template-columns: 1fr;
    }
    
    .filters-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .action-buttons {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .main-content {
        padding: 15px;
    }
    
    .topbar {
        top: 15px;
        padding: 12px 15px;
    }
    
    .page-title {
        font-size: 18px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
}

@media (max-width: 480px) {
    .comprobante-card {
        border-radius: 8px;
    }
    
    .stat-card {
        padding: 18px;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
    }
    
    .filters-container {
        padding: 18px;
    }
}

/* ============================================
   SCROLLBAR CUSTOM
============================================ */
::-webkit-scrollbar {
    width: 10px;
    height: 10px;
}

::-webkit-scrollbar-track {
    background: var(--bg);
}

::-webkit-scrollbar-thumb {
    background: var(--light-gray);
    border-radius: 5px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--gray);
}
    </style>
<body>
    
    <!-- SIDEBAR NAVIGATION -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="beatriz.png" alt="Logo" class="sidebar-logo">
            <h2>Sistema LEÓN</h2>
        </div>
        
        <nav class="sidebar-nav">
            <a href="loginguindales.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                </svg>
                <span>Dashboard</span>
            </a>
            
            <a href="loginguindales.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                <span>Lotes</span>
            </a>
            
            <a href="loginguindales.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>Clientes</span>
            </a>
            
            <a href="#" class="nav-item active">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect>
                    <line x1="12" y1="16" x2="12" y2="16"></line>
                    <path d="M6 10h.01M6 16h.01M12 10h.01M18 10h.01M18 16h.01"></path>
                    <path d="M2 10h20"></path>
                </svg>
                <span>Comprobantes</span>
            </a>
            
            <a href="loginguindales.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                </svg>
                <span>Caja</span>
            </a>
            
            <a href="loginguindales.php" class="nav-item">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                <span>Documentos</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">A</div>
                <div class="user-details">
                    <span class="user-name">Administrador</span>
                    <span class="user-role">Super Admin</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        
        <!-- TOP BAR -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <h1 class="page-title">Gestión de Comprobantes</h1>
            </div>
            
            <div class="topbar-right">
                <button class="topbar-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                </button>
                <button class="topbar-btn" onclick="location.reload()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                    </svg>
                </button>
            </div>
        </header>

        <!-- STATISTICS CARDS -->
        <div class="stats-grid">
            <div class="stat-card stat-total">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Total Comprobantes</span>
                    <h3 class="stat-value" id="statTotal"><?php echo count($comprobantes); ?></h3>
                </div>
            </div>
            
            <div class="stat-card stat-pending">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Pendientes</span>
                    <h3 class="stat-value" id="statPending"><?php echo count(array_filter($comprobantes, fn($c) => $c['estado'] === 'pendiente')); ?></h3>
                </div>
            </div>
            
            <div class="stat-card stat-approved">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Aprobados</span>
                    <h3 class="stat-value" id="statApproved"><?php echo count(array_filter($comprobantes, fn($c) => $c['estado'] === 'aprobado')); ?></h3>
                </div>
            </div>
            
            <div class="stat-card stat-rejected">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="15" y1="9" x2="9" y2="15"></line>
                        <line x1="9" y1="9" x2="15" y2="15"></line>
                    </svg>
                </div>
                <div class="stat-content">
                    <span class="stat-label">Rechazados</span>
                    <h3 class="stat-value" id="statRejected"><?php echo count(array_filter($comprobantes, fn($c) => $c['estado'] === 'rechazado')); ?></h3>
                </div>
            </div>
        </div>

        <!-- ADVANCED FILTERS -->
        <div class="filters-container">
            <div class="filters-header">
                <h2>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    Filtros Avanzados
                </h2>
                <button class="btn-reset-filters" onclick="resetearFiltros()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="1 4 1 10 7 10"></polyline>
                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                    </svg>
                    Limpiar
                </button>
            </div>
            
            <div class="filters-grid">
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M12 6v6l4 2"></path>
                        </svg>
                        Estado
                    </label>
                    <select id="filtroEstado" onchange="aplicarFiltros()">
                        <option value="todos">Todos los estados</option>
                        <option value="pendiente">Pendientes</option>
                        <option value="aprobado">Aprobados</option>
                        <option value="rechazado">Rechazados</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Mes
                    </label>
                    <select id="filtroMes" onchange="aplicarFiltros()">
                        <option value="todos">Todos los meses</option>
                        <option value="1">Enero</option>
                        <option value="2">Febrero</option>
                        <option value="3">Marzo</option>
                        <option value="4">Abril</option>
                        <option value="5">Mayo</option>
                        <option value="6">Junio</option>
                        <option value="7">Julio</option>
                        <option value="8">Agosto</option>
                        <option value="9">Septiembre</option>
                        <option value="10">Octubre</option>
                        <option value="11">Noviembre</option>
                        <option value="12">Diciembre</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Año
                    </label>
                    <select id="filtroAnio" onchange="aplicarFiltros()">
                        <option value="todos">Todos los años</option>
                        <option value="2025">2025</option>
                        <option value="2024">2024</option>
                        <option value="2023">2023</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        Proyecto
                    </label>
                    <select id="filtroProyecto" onchange="aplicarFiltros()">
                        <option value="todos">Todos los proyectos</option>
                        <?php 
                        $proyectosUnicos = array_unique(array_column($comprobantes, 'proyecto_nombre'));
                        foreach ($proyectosUnicos as $proyecto): 
                        ?>
                        <option value="<?php echo htmlspecialchars($proyecto); ?>"><?php echo htmlspecialchars($proyecto); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        Buscar
                    </label>
                    <input type="text" id="filtroBusqueda" placeholder="DNI, nombre, cuota..." onkeyup="aplicarFiltros()">
                </div>
                
                <div class="filter-group">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                        Ordenar por
                    </label>
                    <select id="ordenComprobantes" onchange="aplicarFiltros()">
                        <option value="fecha_desc">Más recientes</option>
                        <option value="fecha_asc">Más antiguos</option>
                        <option value="monto_desc">Mayor monto</option>
                        <option value="monto_asc">Menor monto</option>
                        <option value="estado">Por estado</option>
                    </select>
                </div>
            </div>
            
            <div class="filters-footer">
                <span id="resultadosCount">Mostrando <?php echo count($comprobantes); ?> comprobantes</span>
            </div>
        </div>

        <!-- COMPROBANTES LIST -->
        <div class="comprobantes-container" id="comprobantesContainer">
            <?php if (empty($comprobantes)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <h3>No hay comprobantes</h3>
                    <p>Aún no se han enviado comprobantes de pago</p>
                </div>
            <?php else: ?>
                <?php foreach ($comprobantes as $comprobante): ?>
                    <div class="comprobante-card" 
                         data-comprobante-id="<?php echo $comprobante['id']; ?>"
                         data-cliente-id="<?php echo $comprobante['cliente_lote_id']; ?>"
                         data-numero-cuota="<?php echo $comprobante['numero_cuota']; ?>"
                         data-monto="<?php echo $comprobante['monto']; ?>"
                         data-proyecto="<?php echo htmlspecialchars($comprobante['proyecto']); ?>"
                         data-proyecto-nombre="<?php echo htmlspecialchars($comprobante['proyecto_nombre']); ?>"
                         data-cliente-nombre="<?php echo htmlspecialchars($comprobante['nombre_completo'] ?? 'N/A'); ?>"
                         data-cliente-dni="<?php echo htmlspecialchars($comprobante['dni'] ?? 'N/A'); ?>"
                         data-lote="<?php echo htmlspecialchars($comprobante['lote'] ?? ''); ?>"
                         data-manzana="<?php echo htmlspecialchars($comprobante['manzana'] ?? ''); ?>"
                         data-fecha="<?php echo $comprobante['fecha_subida']; ?>"
                         data-estado="<?php echo $comprobante['estado']; ?>">
                        
                        <div class="card-header">
                            <div class="card-header-left">
                                <span class="card-id">#<?php echo str_pad($comprobante['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                <span class="badge badge-<?php echo $comprobante['estado']; ?>">
                                    <?php 
                                    $iconos = [
                                        'pendiente' => '⏳',
                                        'aprobado' => '✓',
                                        'rechazado' => '✗'
                                    ];
                                    echo $iconos[$comprobante['estado']] . ' ' . ucfirst($comprobante['estado']); 
                                    ?>
                                </span>
                            </div>
                            <div class="card-header-right">
                                <span class="card-project"><?php echo htmlspecialchars($comprobante['proyecto_nombre']); ?></span>
                                <button class="card-menu-btn" onclick="toggleCardMenu(<?php echo $comprobante['id']; ?>)">
                                    <svg viewBox="0 0 24 24" fill="currentColor">
                                        <circle cx="12" cy="5" r="2"></circle>
                                        <circle cx="12" cy="12" r="2"></circle>
                                        <circle cx="12" cy="19" r="2"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="client-section">
                                <div class="client-avatar">
                                    <?php echo strtoupper(substr($comprobante['nombre_completo'] ?? 'N', 0, 1)); ?>
                                </div>
                                <div class="client-info">
                                    <h3><?php echo htmlspecialchars($comprobante['nombre_completo'] ?? 'Cliente no encontrado'); ?></h3>
                                    <p>
                                        <span>DNI: <?php echo htmlspecialchars($comprobante['dni'] ?? 'N/A'); ?></span>
                                        <?php if (!empty($comprobante['lote']) || !empty($comprobante['manzana'])): ?>
                                        <span class="separator">•</span>
                                        <span>Mz. <?php echo htmlspecialchars($comprobante['manzana'] ?? 'N/A'); ?> Lt. <?php echo htmlspecialchars($comprobante['lote'] ?? 'N/A'); ?></span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>

                            <div class="payment-details">
                                <div class="detail-row">
                                    <div class="detail-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10H3M21 6H3M21 14H3M21 18H3"></path>
                                        </svg>
                                        <div>
                                            <span class="detail-label">Cuota</span>
                                            <span class="detail-value">#<?php echo $comprobante['numero_cuota']; ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <line x1="12" y1="1" x2="12" y2="23"></line>
                                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                        </svg>
                                        <div>
                                            <span class="detail-label">Monto</span>
                                            <span class="detail-value amount">S/. <?php echo number_format($comprobante['monto'], 2); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                            <line x1="16" y1="2" x2="16" y2="6"></line>
                                            <line x1="8" y1="2" x2="8" y2="6"></line>
                                            <line x1="3" y1="10" x2="21" y2="10"></line>
                                        </svg>
                                        <div>
                                            <span class="detail-label">Vencimiento</span>
                                            <span class="detail-value"><?php echo date('d/m/Y', strtotime($comprobante['fecha_vencimiento'])); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="detail-item">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <div>
                                            <span class="detail-label">Enviado</span>
                                            <span class="detail-value"><?php echo date('d/m/Y H:i', strtotime($comprobante['fecha_subida'])); ?></span>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($comprobante['metodo_pago']): ?>
                                <div class="payment-method">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                                        <line x1="1" y1="10" x2="23" y2="10"></line>
                                    </svg>
                                    <span><?php echo ucfirst($comprobante['metodo_pago']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($comprobante['archivos']): ?>
                            <div class="attachments-section">
                                <h4>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                    Archivos adjuntos
                                </h4>
                                <div class="attachments-list">
                                    <?php 
                                    $archivos = explode(',', $comprobante['archivos']);
                                    $rutas = explode(',', $comprobante['rutas_archivos']);
                                    $tipos = explode(',', $comprobante['tipos_archivos']);
                                    
                                    for ($i = 0; $i < count($archivos); $i++): 
                                        $archivo = trim($archivos[$i]);
                                        $ruta = trim($rutas[$i]);
                                        $tipo = trim($tipos[$i]);
                                        
                                        if ($archivo && file_exists($ruta)):
                                    ?>
                                        <a href="<?php echo htmlspecialchars($ruta); ?>" target="_blank" class="attachment-item">
                                            <div class="attachment-icon">
                                                <?php echo $tipo === 'application/pdf' ? '📄' : '🖼️'; ?>
                                            </div>
                                            <span><?php echo htmlspecialchars($archivo); ?></span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                                <polyline points="15 3 21 3 21 9"></polyline>
                                                <line x1="10" y1="14" x2="21" y2="3"></line>
                                            </svg>
                                        </a>
                                    <?php 
                                        endif;
                                    endfor; 
                                    ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($comprobante['observaciones']): ?>
                            <div class="observations-section">
                                <h4>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                    </svg>
                                    Observaciones
                                </h4>
                                <p><?php echo nl2br(htmlspecialchars($comprobante['observaciones'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-actions">
                            <textarea class="action-input" 
                                      id="obs_<?php echo $comprobante['id']; ?>" 
                                      placeholder="Agregar observaciones..."><?php echo htmlspecialchars($comprobante['observaciones']); ?></textarea>
                            
                            <div class="action-buttons">
                                <button class="btn btn-success" 
                                        onclick="cambiarEstado('<?php echo $comprobante['proyecto']; ?>', <?php echo $comprobante['id']; ?>, 'aprobado')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    Aprobar
                                </button>
                                
                                <button class="btn btn-warning" 
                                        onclick="cambiarEstado('<?php echo $comprobante['proyecto']; ?>', <?php echo $comprobante['id']; ?>, 'pendiente')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    Pendiente
                                </button>
                                
                                <button class="btn btn-danger" 
                                        onclick="cambiarEstado('<?php echo $comprobante['proyecto']; ?>', <?php echo $comprobante['id']; ?>, 'rechazado')">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="15" y1="9" x2="9" y2="15"></line>
                                        <line x1="9" y1="9" x2="15" y2="15"></line>
                                    </svg>
                                    Rechazar
                                </button>
                            </div>

                            <?php if ($comprobante['estado'] === 'aprobado'): ?>
                            <?php 
                            $archivo_cobranza = obtenerArchivoCobranza($comprobante['proyecto'], $archivos_cobranza);
                            ?>
                            <div class="cobranza-section" id="cobranza_section_<?php echo $comprobante['id']; ?>">
                                <div class="cobranza-header">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                                    </svg>
                                    <h4>Registrar Cobranza</h4>
                                </div>
                                <p>Este comprobante fue aprobado. Puedes registrar la cobranza correspondiente.</p>
                                <a href="<?php echo $archivo_cobranza; ?>?action=registrar&comprobante_id=<?php echo $comprobante['id']; ?>&cliente_id=<?php echo $comprobante['cliente_lote_id']; ?>&cliente_nombre=<?php echo urlencode($comprobante['nombre_completo'] ?? ''); ?>&cliente_dni=<?php echo $comprobante['dni'] ?? ''; ?>&cuota=<?php echo $comprobante['numero_cuota']; ?>&monto=<?php echo $comprobante['monto']; ?>&proyecto=<?php echo urlencode($comprobante['proyecto']); ?>&lote=<?php echo urlencode($comprobante['lote'] ?? ''); ?>&manzana=<?php echo urlencode($comprobante['manzana'] ?? ''); ?>" 
                                   class="btn btn-cobranza">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="16"></line>
                                        <line x1="8" y1="12" x2="16" y2="12"></line>
                                    </svg>
                                    Registrar en <?php echo htmlspecialchars($comprobante['proyecto_nombre']); ?>
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    <script>

// ============================================
let comprobantesFiltrados = [];
let todosLosComprobantes = [];

// ============================================
// INICIALIZACIÓN
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Sistema de Comprobantes iniciado');
    
    // Inicializar datos
    inicializarComprobantes();
    
    // Toggle sidebar en móvil
    const menuToggle = document.getElementById('menuToggle');
    if (menuToggle) {
        menuToggle.addEventListener('click', toggleSidebar);
    }
    
    // Aplicar filtros iniciales
    aplicarFiltros();
    
    // Animaciones de entrada
    animarElementos();
});

// ============================================
// TOGGLE SIDEBAR
// ============================================
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('active');
}

// ============================================
// INICIALIZAR COMPROBANTES
// ============================================
function inicializarComprobantes() {
    const cards = document.querySelectorAll('.comprobante-card');
    todosLosComprobantes = Array.from(cards).map(card => ({
        element: card,
        id: card.dataset.comprobanteId,
        estado: card.dataset.estado,
        proyecto: card.dataset.proyectoNombre,
        fecha: new Date(card.dataset.fecha),
        monto: parseFloat(card.dataset.monto),
        clienteNombre: card.dataset.clienteNombre.toLowerCase(),
        clienteDni: card.dataset.clienteDni,
        numeroCuota: card.dataset.numeroCuota
    }));
    
    comprobantesFiltrados = [...todosLosComprobantes];
    console.log(`📋 ${todosLosComprobantes.length} comprobantes cargados`);
}

// ============================================
// APLICAR FILTROS
// ============================================
function aplicarFiltros() {
    const filtroEstado = document.getElementById('filtroEstado').value;
    const filtroMes = document.getElementById('filtroMes').value;
    const filtroAnio = document.getElementById('filtroAnio').value;
    const filtroProyecto = document.getElementById('filtroProyecto').value;
    const filtroBusqueda = document.getElementById('filtroBusqueda').value.toLowerCase();
    const ordenComprobantes = document.getElementById('ordenComprobantes').value;
    
    // Filtrar comprobantes
    comprobantesFiltrados = todosLosComprobantes.filter(comp => {
        // Filtro por estado
        if (filtroEstado !== 'todos' && comp.estado !== filtroEstado) {
            return false;
        }
        
        // Filtro por mes
        if (filtroMes !== 'todos' && (comp.fecha.getMonth() + 1) !== parseInt(filtroMes)) {
            return false;
        }
        
        // Filtro por año
        if (filtroAnio !== 'todos' && comp.fecha.getFullYear() !== parseInt(filtroAnio)) {
            return false;
        }
        
        // Filtro por proyecto
        if (filtroProyecto !== 'todos' && comp.proyecto !== filtroProyecto) {
            return false;
        }
        
        // Filtro por búsqueda
        if (filtroBusqueda) {
            const busqueda = filtroBusqueda.trim();
            if (!comp.clienteNombre.includes(busqueda) && 
                !comp.clienteDni.includes(busqueda) && 
                !comp.numeroCuota.includes(busqueda)) {
                return false;
            }
        }
        
        return true;
    });
    
    // Ordenar comprobantes
    ordenarComprobantes(ordenComprobantes);
    
    // Mostrar/ocultar comprobantes
    mostrarComprobantesFiltrados();
    
    // Actualizar contador
    actualizarContador();
    
    // Actualizar estadísticas
    actualizarEstadisticas();
    
    console.log(`🔍 Filtros aplicados: ${comprobantesFiltrados.length} resultados`);
}

// ============================================
// ORDENAR COMPROBANTES
// ============================================
function ordenarComprobantes(tipo) {
    switch(tipo) {
        case 'fecha_desc':
            comprobantesFiltrados.sort((a, b) => b.fecha - a.fecha);
            break;
        case 'fecha_asc':
            comprobantesFiltrados.sort((a, b) => a.fecha - b.fecha);
            break;
        case 'monto_desc':
            comprobantesFiltrados.sort((a, b) => b.monto - a.monto);
            break;
        case 'monto_asc':
            comprobantesFiltrados.sort((a, b) => a.monto - b.monto);
            break;
        case 'estado':
            const ordenEstados = { 'pendiente': 1, 'aprobado': 2, 'rechazado': 3 };
            comprobantesFiltrados.sort((a, b) => ordenEstados[a.estado] - ordenEstados[b.estado]);
            break;
    }
}

// ============================================
// MOSTRAR COMPROBANTES FILTRADOS
// ============================================
function mostrarComprobantesFiltrados() {
    const container = document.getElementById('comprobantesContainer');
    
    // Ocultar todos
    todosLosComprobantes.forEach(comp => {
        comp.element.style.display = 'none';
        comp.element.style.animation = 'none';
    });
    
    // Mostrar filtrados con animación
    if (comprobantesFiltrados.length === 0) {
        // Mostrar estado vacío si no existe
        if (!container.querySelector('.empty-state')) {
            const emptyState = document.createElement('div');
            emptyState.className = 'empty-state';
            emptyState.innerHTML = `
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <h3>No se encontraron resultados</h3>
                <p>Intenta ajustar los filtros para ver más comprobantes</p>
            `;
            container.appendChild(emptyState);
        }
    } else {
        // Remover estado vacío si existe
        const emptyState = container.querySelector('.empty-state');
        if (emptyState) {
            emptyState.remove();
        }
        
        // Mostrar comprobantes filtrados
        comprobantesFiltrados.forEach((comp, index) => {
            comp.element.style.display = 'block';
            comp.element.style.animation = `fadeIn 0.5s ease-out ${index * 0.05}s both`;
            container.appendChild(comp.element);
        });
    }
}

// ============================================
// ACTUALIZAR CONTADOR
// ============================================
function actualizarContador() {
    const contador = document.getElementById('resultadosCount');
    if (contador) {
        const total = todosLosComprobantes.length;
        const filtrados = comprobantesFiltrados.length;
        
        if (filtrados === total) {
            contador.textContent = `Mostrando ${total} comprobante${total !== 1 ? 's' : ''}`;
        } else {
            contador.textContent = `Mostrando ${filtrados} de ${total} comprobantes`;
        }
    }
}

// ============================================
// ACTUALIZAR ESTADÍSTICAS
// ============================================
function actualizarEstadisticas() {
    const total = comprobantesFiltrados.length;
    const pendientes = comprobantesFiltrados.filter(c => c.estado === 'pendiente').length;
    const aprobados = comprobantesFiltrados.filter(c => c.estado === 'aprobado').length;
    const rechazados = comprobantesFiltrados.filter(c => c.estado === 'rechazado').length;
    
    const statTotal = document.getElementById('statTotal');
    const statPending = document.getElementById('statPending');
    const statApproved = document.getElementById('statApproved');
    const statRejected = document.getElementById('statRejected');
    
    if (statTotal) animarNumero(statTotal, total);
    if (statPending) animarNumero(statPending, pendientes);
    if (statApproved) animarNumero(statApproved, aprobados);
    if (statRejected) animarNumero(statRejected, rechazados);
}

// ============================================
// ANIMAR NÚMERO
// ============================================
function animarNumero(elemento, valorFinal) {
    const valorInicial = parseInt(elemento.textContent) || 0;
    const duracion = 500;
    const incremento = (valorFinal - valorInicial) / (duracion / 16);
    let valorActual = valorInicial;
    
    const intervalo = setInterval(() => {
        valorActual += incremento;
        if ((incremento > 0 && valorActual >= valorFinal) || (incremento < 0 && valorActual <= valorFinal)) {
            elemento.textContent = valorFinal;
            clearInterval(intervalo);
        } else {
            elemento.textContent = Math.round(valorActual);
        }
    }, 16);
}

// ============================================
// RESETEAR FILTROS
// ============================================
function resetearFiltros() {
    document.getElementById('filtroEstado').value = 'todos';
    document.getElementById('filtroMes').value = 'todos';
    document.getElementById('filtroAnio').value = 'todos';
    document.getElementById('filtroProyecto').value = 'todos';
    document.getElementById('filtroBusqueda').value = '';
    document.getElementById('ordenComprobantes').value = 'fecha_desc';
    
    aplicarFiltros();
    
    mostrarNotificacion('Filtros reiniciados', 'info');
}

// ============================================
// CAMBIAR ESTADO DE COMPROBANTE (TU FUNCIÓN ORIGINAL)
// ============================================
function cambiarEstado(proyecto, comprobanteId, nuevoEstado) {
    const observaciones = document.getElementById('obs_' + comprobanteId).value;
    
    // Validar observaciones para rechazos
    if (nuevoEstado === 'rechazado' && !observaciones.trim()) {
        mostrarNotificacion('Por favor, ingresa observaciones para el rechazo', 'warning');
        return;
    }
    
    // Mensaje de confirmación personalizado
    let confirmMsg = '';
    switch(nuevoEstado) {
        case 'aprobado':
            confirmMsg = '¿Aprobar este comprobante? Esto marcará la cuota como PAGADA y te permitirá registrar la cobranza.';
            break;
        case 'rechazado':
            confirmMsg = '¿Rechazar este comprobante? Si estaba aprobado, se revertirá el pago.';
            break;
        case 'pendiente':
            confirmMsg = '¿Cambiar estado a pendiente? Si estaba aprobado, se revertirá el pago.';
            break;
        default:
            confirmMsg = `¿Estás seguro de cambiar el estado a "${nuevoEstado}"?`;
    }
    
    if (!confirm(confirmMsg)) {
        return;
    }
    
    // Mostrar loading
    mostrarLoading(`Procesando ${nuevoEstado}...`);
    
    // Deshabilitar botones
    deshabilitarBotonesCard(comprobanteId, true);
    
    const formData = new FormData();
    formData.append('accion', 'cambiar_estado');
    formData.append('proyecto', proyecto);
    formData.append('comprobante_id', comprobanteId);
    formData.append('nuevo_estado', nuevoEstado);
    formData.append('observaciones', observaciones);
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        ocultarLoading();
        
        if (data.success) {
            mostrarNotificacion(data.mensaje, 'success');
            
            // Actualizar visualmente el estado
            actualizarEstadoVisual(comprobanteId, nuevoEstado);
            
            // 🎯 MOSTRAR U OCULTAR SECCIÓN DE COBRANZA
            mostrarSeccionCobranza(comprobanteId, nuevoEstado, proyecto);
            
            // Recargar página después de un breve delay
            setTimeout(() => {
                location.reload();
            }, 2000);
        } else {
            mostrarNotificacion('Error: ' + data.mensaje, 'error');
            deshabilitarBotonesCard(comprobanteId, false);
        }
    })
    .catch(error => {
        ocultarLoading();
        console.error('Error:', error);
        mostrarNotificacion('Error al procesar la solicitud: ' + error.message, 'error');
        deshabilitarBotonesCard(comprobanteId, false);
    });
}

// ============================================
// MOSTRAR SECCIÓN COBRANZA (TU FUNCIÓN ORIGINAL MEJORADA)
// ============================================
function mostrarSeccionCobranza(comprobanteId, nuevoEstado, proyecto) {
    const comprobante = document.querySelector(`[data-comprobante-id="${comprobanteId}"]`);
    if (!comprobante) return;
    
    // Buscar si ya existe la sección de cobranza
    let cobranzaSection = comprobante.querySelector(`#cobranza_section_${comprobanteId}`);
    
    if (nuevoEstado === 'aprobado') {
        // Si no existe, crearla
        if (!cobranzaSection) {
            const accionesDiv = comprobante.querySelector('.card-actions');
            
            // Obtener datos del comprobante desde los data-attributes
            const clienteId = comprobante.dataset.clienteId;
            const numeroCuota = comprobante.dataset.numeroCuota;
            const monto = comprobante.dataset.monto;
            const proyectoNombre = comprobante.dataset.proyectoNombre || proyecto;
            const clienteNombre = comprobante.dataset.clienteNombre || 'N/A';
            const clienteDni = comprobante.dataset.clienteDni || 'N/A';
            const lote = comprobante.dataset.lote || '';
            const manzana = comprobante.dataset.manzana || '';
            
            // 🎯 MAPEO DE PROYECTOS A ARCHIVOS DE COBRANZA
            const archivosCobranza = {
               
                'victor': 'victorcobranza.php',
    'hogar': 'hogarcobranza.php',
    'aurora': 'auroracobranza.php',
    'colina': 'colinacobranza.php'
            };
            
            const archivoCobranza = archivosCobranza[proyecto] || 'cobranzas.php';
            
            cobranzaSection = document.createElement('div');
            cobranzaSection.className = 'cobranza-section';
            cobranzaSection.id = `cobranza_section_${comprobanteId}`;
            cobranzaSection.innerHTML = `
                <div class="cobranza-header">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                    <h4>Registrar Cobranza - ${proyectoNombre}</h4>
                </div>
                <p style="margin-bottom: 15px; color: #059669;">
                    Este comprobante ha sido aprobado. Ahora puedes registrar la cobranza correspondiente.
                </p>
                <div style="background: rgba(255,255,255,0.5); padding: 10px; border-radius: 6px; margin-bottom: 15px; font-size: 14px;">
                    <strong>📋 Datos a registrar:</strong><br>
                    • Proyecto: <strong>${proyectoNombre}</strong><br>
                    • Cliente: <strong>${clienteNombre}</strong><br>
                    • DNI: <strong>${clienteDni}</strong><br>
                    • Cuota #: <strong>${numeroCuota}</strong><br>
                    • Monto: <strong>S/. ${parseFloat(monto).toFixed(2)}</strong><br>
                    ${lote || manzana ? `• Lote/Manzana: <strong>${manzana}-${lote}</strong>` : ''}
                </div>
                <a href="${archivoCobranza}?action=registrar&comprobante_id=${comprobanteId}&cliente_id=${clienteId}&cliente_nombre=${encodeURIComponent(clienteNombre)}&cliente_dni=${clienteDni}&cuota=${numeroCuota}&monto=${monto}&proyecto=${encodeURIComponent(proyecto)}&lote=${encodeURIComponent(lote)}&manzana=${encodeURIComponent(manzana)}" 
                   class="btn btn-cobranza"
                   data-proyecto="${proyecto}"
                   data-archivo="${archivoCobranza}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="16"></line>
                        <line x1="8" y1="12" x2="16" y2="12"></line>
                    </svg>
                    Registrar en ${proyectoNombre}
                </a>
                <p style="font-size: 12px; color: #6b7280; margin-top: 10px;">
                    📁 Archivo: <code>${archivoCobranza}</code>
                </p>
            `;
            
            accionesDiv.appendChild(cobranzaSection);
        } else {
            // Si existe pero estaba oculta, mostrarla
            cobranzaSection.style.display = 'block';
        }
    } else {
        // Si el estado no es aprobado, ocultar la sección
        if (cobranzaSection) {
            cobranzaSection.style.display = 'none';
        }
    }
}

// ============================================
// ACTUALIZAR ESTADO VISUAL
// ============================================
function actualizarEstadoVisual(comprobanteId, nuevoEstado) {
    const card = document.querySelector(`[data-comprobante-id="${comprobanteId}"]`);
    if (!card) return;
    
    const badge = card.querySelector('.badge');
    if (badge) {
        // Remover clases anteriores
        badge.className = 'badge';
        
        // Agregar nueva clase
        badge.classList.add('badge-' + nuevoEstado);
        
        // Iconos por estado
        const iconos = {
            'pendiente': '⏳',
            'aprobado': '✓',
            'rechazado': '✗'
        };
        
        // Actualizar texto
        badge.textContent = iconos[nuevoEstado] + ' ' + nuevoEstado.charAt(0).toUpperCase() + nuevoEstado.slice(1);
    }
    
    // Actualizar dataset
    card.dataset.estado = nuevoEstado;
}

// ============================================
// DESHABILITAR BOTONES CARD
// ============================================
function deshabilitarBotonesCard(comprobanteId, deshabilitar) {
    const card = document.querySelector(`[data-comprobante-id="${comprobanteId}"]`);
    if (!card) return;
    
    const botones = card.querySelectorAll('.btn');
    botones.forEach(boton => {
        boton.disabled = deshabilitar;
        boton.style.opacity = deshabilitar ? '0.5' : '1';
        boton.style.cursor = deshabilitar ? 'not-allowed' : 'pointer';
    });
}

// ============================================
// TOGGLE CARD MENU
// ============================================
function toggleCardMenu(comprobanteId) {
    console.log('Menu toggled for comprobante:', comprobanteId);
    // Aquí puedes implementar un menú contextual si lo necesitas
}

// ============================================
// VERIFICAR ESTRUCTURA (TU FUNCIÓN ORIGINAL)
// ============================================
function verificarEstructura() {
    fetch(window.location.href + '?diagnostico_db=1')
    .then(response => response.json())
    .then(data => {
        console.log('Estructura de tablas:', data);
        
        // Mostrar en una ventana modal o consola
        const reporte = JSON.stringify(data, null, 2);
        const ventana = window.open('', '_blank', 'width=800,height=600');
        ventana.document.write(`
            <html>
                <head><title>Reporte de Estructura</title></head>
                <body>
                    <h2>Estructura de Tablas por Proyecto</h2>
                    <pre>${reporte}</pre>
                </body>
            </html>
        `);
    })
    .catch(error => {
        console.error('Error verificando estructura:', error);
    });
}

// ============================================
// MOSTRAR NOTIFICACIÓN
// ============================================
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Remover notificaciones existentes
    const notificacionesExistentes = document.querySelectorAll('.notificacion-toast');
    notificacionesExistentes.forEach(n => n.remove());
    
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion-toast notificacion-${tipo}`;
    
    const iconos = {
        success: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>`,
        error: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="15" y1="9" x2="9" y2="15"></line>
                  <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>`,
        warning: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                  </svg>`,
        info: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                 <circle cx="12" cy="12" r="10"></circle>
                 <line x1="12" y1="16" x2="12" y2="12"></line>
                 <line x1="12" y1="8" x2="12.01" y2="8"></line>
               </svg>`
    };
    
    notificacion.innerHTML = `
        <div class="notificacion-contenido">
            <div class="notificacion-icono">${iconos[tipo]}</div>
            <span class="notificacion-mensaje">${mensaje}</span>
            <button class="notificacion-cerrar" onclick="this.parentElement.parentElement.remove()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
    `;
    
    document.body.appendChild(notificacion);
    
    // Auto-remover después de 5 segundos
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => notificacion.remove(), 300);
        }
    }, 5000);
}

// ============================================
// MOSTRAR LOADING
// ============================================
let loadingElement = null;

function mostrarLoading(mensaje = 'Cargando...') {
    if (loadingElement) return;
    
    loadingElement = document.createElement('div');
    loadingElement.className = 'loading-overlay';
    loadingElement.innerHTML = `
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <p>${mensaje}</p>
        </div>
    `;
    
    document.body.appendChild(loadingElement);
    document.body.style.overflow = 'hidden';
}

// ============================================
// OCULTAR LOADING
// ============================================
function ocultarLoading() {
    if (loadingElement) {
        loadingElement.remove();
        loadingElement = null;
        document.body.style.overflow = '';
    }
}

// ============================================
// ANIMAR ELEMENTOS
// ============================================
function animarElementos() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });
    
    const elementos = document.querySelectorAll('.comprobante-card, .stat-card');
    elementos.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'all 0.6s ease-out';
        observer.observe(el);
    });
}

// ============================================
// ESTILOS ADICIONALES PARA NOTIFICACIONES Y LOADING
// ============================================
const estilosAdicionales = `
<style>
.notificacion-toast {
    position: fixed;
    top: 90px;
    right: 20px;
    z-index: 10000;
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    animation: slideIn 0.3s ease-out;
    max-width: 400px;
}

.notificacion-contenido {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
}

.notificacion-icono {
    flex-shrink: 0;
    width: 24px;
    height: 24px;
}

.notificacion-icono svg {
    width: 100%;
    height: 100%;
}

.notificacion-mensaje {
    flex: 1;
    font-size: 14px;
    font-weight: 500;
    color: var(--dark);
}

.notificacion-cerrar {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: background 0.2s;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notificacion-cerrar:hover {
    background: rgba(0, 0, 0, 0.1);
}

.notificacion-cerrar svg {
    width: 16px;
    height: 16px;
}

.notificacion-success {
    border-left: 4px solid var(--success);
}

.notificacion-success .notificacion-icono {
    color: var(--success);
}

.notificacion-error {
    border-left: 4px solid var(--danger);
}

.notificacion-error .notificacion-icono {
    color: var(--danger);
}

.notificacion-warning {
    border-left: 4px solid var(--warning);
}

.notificacion-warning .notificacion-icono {
    color: var(--warning);
}

.notificacion-info {
    border-left: 4px solid var(--primary);
}

.notificacion-info .notificacion-icono {
    color: var(--primary);
}

.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10001;
    animation: fadeIn 0.2s ease-out;
}

.loading-content {
    background: white;
    padding: 30px 40px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.loading-spinner {
    width: 50px;
    height: 50px;
    border: 4px solid var(--light-gray);
    border-top: 4px solid var(--primary);
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

.loading-content p {
    font-size: 16px;
    font-weight: 600;
    color: var(--dark);
    margin: 0;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOut {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
</style>
`;

// Inyectar estilos adicionales
document.head.insertAdjacentHTML('beforeend', estilosAdicionales);

console.log('✅ JavaScript cargado completamente con TODAS las funcionalidades');

    </script>
</body>
</html>