<?php
// Al inicio del archivo PHP, antes de cualquier salida
error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar errores en pantalla
ini_set('log_errors', 1);     // Registrar errores en log
ini_set('error_log', 'error.log');
// Capturar errores fatales
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && $error['type'] === E_ERROR) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error interno del servidor'
        ]);
    }
});
// Configuración de los proyectos y sus bases de datos
$proyectos = [
    'pedregal' => [
        'nombre' => 'Proyecto Pedregal',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pedregal_leon',
        'password' => 'Pedr3gal',
        'bd' => 'u188616411_pedregal'
    ],
    'apata1' => [
        'nombre' => 'Proyecto Apata 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata1',
        'password' => 'Apata1_Leon',
        'bd' => 'u188616411_apata1'
    ],
    'apata2' => [
        'nombre' => 'Proyecto Apata 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_apata2',
        'password' => 'Apata2_Leon',
        'bd' => 'u188616411_apata2'
    ],
    'guindales' => [
        'nombre' => 'Proyecto Guindales',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_leon',
        'password' => 'Le0n2025',
        'bd' => 'u188616411_leon_sistema'
    ],
    'orcotuna' => [
        'nombre' => 'Proyecto Orcotuna',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_encan_orcotuna',
        'password' => 'encanto#1412Orco',
        'bd' => 'u188616411_encan_orcotuna'
    ],
    'pilcomayo' => [
        'nombre' => 'Proyecto Pilcomayo',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pilcomayo',
        'password' => 'P1lC0m4yo_L30n',
        'bd' => 'u188616411_pilcomayo'
    ],
    'sicaya' => [
        'nombre' => 'Proyecto Sicaya',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_sicaya',
        'password' => 'Sicaya_Leon29',
        'bd' => 'u188616411_sicaya'
    ],
    'prueba' => [
        'nombre' => 'Oficina',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_prueba',
        'password' => 'AHJB231S-a',
        'bd' => 'u188616411_prueba'
    ],
    'lacodiciada' => [
        'nombre' => 'La Codiciada',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_selva',
        'password' => 'Selva_club12',
        'bd' => 'u188616411_selva'
    ],
    'lahacienda2' => [
        'nombre' => 'La Hacienda',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_hacienda',
        'password' => 'haciendaS_23',
        'bd' => 'u188616411_hacienda'
    ],
     'lahacienda 1' => [
        'nombre' => 'La Hacienda 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_haci1',
        'password' => 'H4c1leon',
        'bd' => 'u188616411_haci1'
    ],
        'laestancia' => [
        'nombre' => 'La Estancia',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_estancia',
        'password' => 'Estanci4_proyec@',
        'bd' => 'u188616411_estancia'
    ],
      'Pianto' => [
        'nombre' => 'Pianto',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_pianto',
        'password' => 'pIant510',
        'bd' => 'u188616411_pianto'
    ],
          'Suiza 1' => [
        'nombre' => 'Suiza 1',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza1',
        'password' => 'Su1za1_53',
        'bd' => 'u188616411_suiza1'
    ],
     'Suiza 2' => [
        'nombre' => 'Suiza 2',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_suiza2',
        'password' => 'Su1za2_53',
        'bd' => 'u188616411_suiza2'
    ],
    'VillaAlfaro' => [
        'nombre' => 'Villa Alfaro',
        'servidor' => 'localhost',
        'usuario' => 'u188616411_villa',
        'password' => 'Villa_alfaro19',
        'bd' => 'u188616411_villa'
    ]
    
    // Continúa con los demás proyectos...
];

// Variables de sesión y control
session_start();
$cliente_logueado = null;
$proyecto_actual = null;
$mensaje = "";
$error = "";
$mostrar_dashboard = false;

// FECHA LÍMITE PARA CUOTAS HISTÓRICAS - Las cuotas hasta esta fecha se consideran pagadas
define('FECHA_LIMITE_HISTORICO', '2025-07-01');

// Función para conectar a una base de datos específica
// Función mejorada para conectar a BD
function conectarBD($config) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        $conn = new mysqli($config['servidor'], $config['usuario'], $config['password'], $config['bd']);
        $conn->set_charset("utf8");
        
        // Test de conexión
        if ($conn->ping()) {
            error_log("Conexión exitosa a BD: " . $config['bd']);
            return $conn;
        } else {
            error_log("Fallo en ping a BD: " . $config['bd']);
            return null;
        }
        
    } catch (Exception $e) {
        error_log("Error de conexión BD " . $config['bd'] . ": " . $e->getMessage());
        return null;
    }
}

function obtenerConexionActual($proyectos) {
    try {
        // Verificar si existe la sesión del proyecto
        if (!isset($_SESSION['proyecto_actual'])) {
            throw new Exception('No hay proyecto activo en la sesión');
        }
        
        $proyecto_actual = $_SESSION['proyecto_actual'];
        
        // Verificar si el proyecto existe en la configuración
        if (!isset($proyectos[$proyecto_actual])) {
            throw new Exception("Proyecto '$proyecto_actual' no encontrado en configuración");
        }
        
        $config = $proyectos[$proyecto_actual];
        
        // CORREGIDO: Verificar que existan los datos de conexión con las claves correctas
        $campos_requeridos = ['servidor', 'usuario', 'password', 'bd'];
        foreach ($campos_requeridos as $campo) {
            if (!isset($config[$campo])) {
                throw new Exception("Falta configuración '$campo' para el proyecto '$proyecto_actual'");
            }
        }
        
        // Establecer conexión con manejo de errores mejorado
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        
        // CORREGIDO: Usar las claves correctas del array
        $conexion = new mysqli(
            $config['servidor'],    // Era 'host'
            $config['usuario'],
            $config['password'],
            $config['bd']          // Era 'base_datos'
        );
        
        // Configurar charset
        $conexion->set_charset("utf8mb4");
        
        debug_log("Conexión establecida exitosamente", [
            'proyecto' => $proyecto_actual,
            'servidor' => $config['servidor'],
            'base_datos' => $config['bd']
        ]);
        
        return $conexion;
        
    } catch (Exception $e) {
        debug_log("ERROR en obtenerConexionActual", [
            'mensaje' => $e->getMessage(),
            'proyecto_actual' => $_SESSION['proyecto_actual'] ?? 'NO_DEFINIDO',
            'proyectos_disponibles' => array_keys($proyectos ?? [])
        ]);
        return null;
    }
}
function obtenerEstadoRealCuota($fecha_vencimiento, $estado_bd) {
    // Si la fecha de vencimiento es anterior al 01 de julio 2025
    if ($fecha_vencimiento < FECHA_LIMITE_HISTORICO) {
        // Considerar como pagada automáticamente
        return 'pagado_historico';
    }
    
    // Si es del 01 de julio 2025 en adelante, usar el estado real de la BD
    return $estado_bd;
}
// ============================================
// FUNCIÓN PARA OBTENER DOCUMENTOS DEL CLIENTE
// ============================================
function obtenerDocumentosCliente($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $documentos = [];
    
    if ($conn) {
        try {
            // Verificar si existe la tabla documentos_clientes
            $checkTable = $conn->query("SHOW TABLES LIKE 'documentos_clientes'");
            
            if ($checkTable && $checkTable->num_rows > 0) {
                // Consultar documentos del cliente
                $stmt = $conn->prepare("
                    SELECT * FROM documentos_clientes 
                    WHERE cliente_id = ? 
                    ORDER BY fecha_subida DESC
                ");
                
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                while ($row = $result->fetch_assoc()) {
                    $documentos[] = $row;
                }
                
                $stmt->close();
            }
        } catch (Exception $e) {
            error_log("Error al obtener documentos: " . $e->getMessage());
        }
        
        $conn->close();
    }
    
    return $documentos;
}

// ============================================
// ENDPOINT AJAX PARA OBTENER DOCUMENTOS
// ============================================
if (isset($_POST['accion']) && $_POST['accion'] === 'obtener_documentos') {
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
            throw new Exception('No hay cliente logueado');
        }
        
        $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
        $proyecto_key = $_SESSION['proyecto_actual'];
        
        $documentos = obtenerDocumentosCliente($cliente_lote_id, $proyecto_key, $proyectos);
        
        echo json_encode([
            'success' => true,
            'documentos' => $documentos
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}
// ============================================
// OBTENER ENLACE 3D DEL PROYECTO ACTUAL
// ============================================
if (isset($_POST['obtener_lote_3d'])) {
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['proyecto_actual'])) {
            throw new Exception('No hay proyecto activo');
        }
        
        $proyecto_key = $_SESSION['proyecto_actual'];
        $config = $proyectos[$proyecto_key];
        $conn = conectarBD($config);
        
        if (!$conn) {
            throw new Exception('Error de conexión a la base de datos');
        }
        
        $stmt = $conn->prepare("SELECT url_3d, url_ubicacion, descripcion FROM lotes_3d WHERE proyecto_key = ? AND activo = 1 LIMIT 1");
        $stmt->bind_param("s", $proyecto_key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $lote3d = $result->fetch_assoc();
            echo json_encode([
                'success' => true,
                'url_3d' => $lote3d['url_3d'],
                'url_ubicacion' => $lote3d['url_ubicacion'],
                'descripcion' => $lote3d['descripcion']
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'mensaje' => 'No hay visualización 3D configurada para este proyecto'
            ]);
        }
        
        $stmt->close();
        $conn->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'mensaje' => $e->getMessage()
        ]);
    }
    exit;
}
// PROCESAMIENTO DE SOLICITUD DE CERTIFICADO CORREGIDO
// Función para verificar si una cuota es histórica
function esHistorica($fecha_vencimiento) {
    return $fecha_vencimiento < FECHA_LIMITE_HISTORICO;
}

// FUNCIÓN MODIFICADA: Obtener notificaciones de vencimientos próximos
function obtenerNotificacionesVencimiento($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $notificaciones = [];
    
    if ($conn) {
        $stmt = $conn->prepare("
            SELECT fecha_vencimiento, numero_cuota, monto, 
                   DATEDIFF(fecha_vencimiento, CURDATE()) as dias_restantes,
                   estado
            FROM cronograma_pagos 
            WHERE cliente_lote_id = ? 
            AND estado = 'pendiente'
            AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ORDER BY fecha_vencimiento ASC
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($notif = $resultado->fetch_assoc()) {
                $notif['urgencia'] = $notif['dias_restantes'] <= 1 ? 'critica' : 
                                    ($notif['dias_restantes'] <= 3 ? 'alta' : 'media');
                $notificaciones[] = $notif;
            }
            $stmt->close();
        }
        $conn->close();
    }
    
    return $notificaciones;
}
// FUNCIÓN MODIFICADA: Calcular simulación de pagos adelantados
function simularPagoAdelantado($cliente_lote_id, $proyecto_key, $proyectos, $monto_adelanto) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $simulacion = ['cronograma_actual' => [], 'cronograma_simulado' => [], 'ahorro' => 0];
    
    if ($conn && $monto_adelanto > 0) {
        // Obtener cronograma actual pendiente
        $stmt = $conn->prepare("
            SELECT numero_cuota, fecha_vencimiento, monto, estado 
            FROM cronograma_pagos 
            WHERE cliente_lote_id = ? 
            AND estado = 'pendiente'
            ORDER BY numero_cuota ASC
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            $cronograma_actual = [];
            $total_pendiente = 0;
            
            while ($cuota = $resultado->fetch_assoc()) {
                $cronograma_actual[] = $cuota;
                $total_pendiente += $cuota['monto'];
            }
            $stmt->close();
            
            // Simular aplicación del adelanto
            $monto_restante = $monto_adelanto;
            $cronograma_simulado = [];
            $cuotas_eliminadas = 0;
            
            foreach ($cronograma_actual as $cuota) {
                if ($monto_restante >= $cuota['monto']) {
                    $monto_restante -= $cuota['monto'];
                    $cuotas_eliminadas++;
                } else {
                    if ($monto_restante > 0) {
                        $cuota['monto'] -= $monto_restante;
                        $monto_restante = 0;
                    }
                    $cronograma_simulado[] = $cuota;
                }
            }
            
            $simulacion['cronograma_actual'] = $cronograma_actual;
            $simulacion['cronograma_simulado'] = $cronograma_simulado;
            $simulacion['cuotas_eliminadas'] = $cuotas_eliminadas;
            $simulacion['ahorro'] = count($cronograma_actual) - count($cronograma_simulado);
            $simulacion['nuevo_total'] = array_sum(array_column($cronograma_simulado, 'monto'));
        }
        $conn->close();
    }
    
    return $simulacion;
}
// Función para buscar cliente por DNI en todos los proyectos
function buscarClientePorDNI($dni, $proyectos) {
    $clientes_encontrados = [];
    
    foreach ($proyectos as $key => $config) {
        $conn = conectarBD($config);
        if ($conn) {
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE dni = ?");
            if ($stmt) {
                $stmt->bind_param("s", $dni);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                while ($cliente = $resultado->fetch_assoc()) {
                    $cliente['proyecto'] = $config['nombre'];
                    $cliente['proyecto_key'] = $key;
                    $clientes_encontrados[] = $cliente;
                }
                $stmt->close();
            }
            $conn->close();
        }
    }
    
    return $clientes_encontrados;
}

// Función para obtener historial de pagos
function obtenerHistorialPagos($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $historial = [];
    
    if ($conn) {
        try {
            $stmt = $conn->prepare("
                SELECT fecha_pago, monto, estado, notas, 
                       es_pago_inicial, es_reserva, fecha_registro,
                       'Normal' as tipo_pago
                FROM pagos 
                WHERE cliente_lote_id = ? 
                ORDER BY fecha_pago DESC
            ");
            
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                while ($pago = $resultado->fetch_assoc()) {
                    $historial[] = $pago;
                }
                $stmt->close();
            }
        } catch (Exception $e) {
            error_log("Error en obtenerHistorialPagos: " . $e->getMessage());
        }
        $conn->close();
    }
    
    return $historial;
}


function obtenerProximaFechaPago($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $proximoPago = null;
    
    if ($conn) {
        $stmt = $conn->prepare("
            SELECT fecha_vencimiento, numero_cuota, monto,
                   DATEDIFF(fecha_vencimiento, CURDATE()) as dias_restantes
            FROM cronograma_pagos 
            WHERE cliente_lote_id = ? 
            AND estado = 'pendiente' 
            AND fecha_vencimiento >= CURDATE()
            ORDER BY fecha_vencimiento ASC 
            LIMIT 1
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $proximoPago = $resultado->fetch_assoc();
            $stmt->close();
        }
        $conn->close();
    }
    
    return $proximoPago;
}

// FUNCIÓN MODIFICADA: Obtener resumen financiero
function obtenerResumenFinanciero($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $resumen = [
        'precio_total' => 0,
        'total_pagado' => 0,
        'precio_restante' => 0,
        'porcentaje_pagado' => 0,
        'numero_pagos_realizados' => 0,
        'ultimo_pago' => null,
        'proximo_vencimiento' => null,
        'pagos_vencidos' => 0,
        'total_interes_generado' => 0,
        'ahorro_por_adelantos' => 0
    ];
    
    if ($conn) {
        // Obtener datos básicos del cliente
        $stmt = $conn->prepare("SELECT precio_lote, total_pagado, precio_restante FROM clientes WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($cliente = $resultado->fetch_assoc()) {
                $resumen['precio_total'] = $cliente['precio_lote'];
                $resumen['total_pagado'] = $cliente['total_pagado'];
                $resumen['precio_restante'] = $cliente['precio_restante'];
                $resumen['porcentaje_pagado'] = ($cliente['precio_lote'] > 0) ? 
                    round(($cliente['total_pagado'] / $cliente['precio_lote']) * 100, 2) : 0;
            }
            $stmt->close();
        }
        
        // Obtener número de pagos realizados
        $stmt = $conn->prepare("SELECT COUNT(*) as total_pagos FROM pagos WHERE cliente_lote_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            if ($row = $resultado->fetch_assoc()) {
                $resumen['numero_pagos_realizados'] = $row['total_pagos'];
            }
            $stmt->close();
        }
        
        // Obtener último pago
        $stmt = $conn->prepare("
            SELECT fecha_pago, monto, estado 
            FROM pagos 
            WHERE cliente_lote_id = ? 
            ORDER BY fecha_pago DESC 
            LIMIT 1
        ");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            if ($pago = $resultado->fetch_assoc()) {
                $resumen['ultimo_pago'] = $pago;
            }
            $stmt->close();
        }
        
        // Obtener próximo vencimiento
        $proximo = obtenerProximaFechaPago($cliente_lote_id, $proyecto_key, $proyectos);
        $resumen['proximo_vencimiento'] = $proximo;
        
        // Contar pagos vencidos
        $stmt = $conn->prepare("
    SELECT COUNT(*) as pagos_vencidos 
    FROM cronograma_pagos 
    WHERE cliente_lote_id = ? 
    AND estado = 'pendiente' 
    AND fecha_vencimiento < CURDATE()
    AND fecha_vencimiento >= '2025-07-01'
");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            if ($row = $resultado->fetch_assoc()) {
                $resumen['pagos_vencidos'] = $row['pagos_vencidos'];
            }
            $stmt->close();
        }
        
        $conn->close();
    }
    
    return $resumen;
}
if (isset($_POST['obtener_cliente_lote_id'])) {
    header('Content-Type: application/json');
    
    if (isset($_SESSION['cliente_logueado']) && isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
        echo json_encode([
            'success' => true,
            'cliente_lote_id' => $_SESSION['cliente_logueado']['cliente_lote_id']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'mensaje' => 'No hay cliente logueado'
        ]);
    }
    exit;
}
function obtenerHistorialPagosDetallado($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $historial = [];
    
    if ($conn) {
        $stmt = $conn->prepare("
            SELECT p.fecha_pago, p.monto, p.estado, p.notas, p.es_pago_inicial, p.es_reserva,
                   p.fecha_registro, cp.numero_cuota, cp.fecha_vencimiento,
                   DATEDIFF(p.fecha_pago, cp.fecha_vencimiento) as dias_diferencia
            FROM pagos p
            LEFT JOIN cronograma_pagos cp ON p.cliente_lote_id = cp.cliente_lote_id 
                AND cp.fecha_vencimiento <= p.fecha_pago 
                AND cp.estado = 'pagado'
            WHERE p.cliente_lote_id = ?
            ORDER BY p.fecha_pago DESC
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($pago = $resultado->fetch_assoc()) {
                // Determinar si el pago fue puntual, tardío o adelantado
                if ($pago['dias_diferencia'] !== null) {
                    if ($pago['dias_diferencia'] <= 0) {
                        $pago['tipo_pago'] = 'puntual';
                    } else {
                        $pago['tipo_pago'] = 'tardio';
                    }
                } else {
                    $pago['tipo_pago'] = 'adelantado';
                }
                
                $historial[] = $pago;
            }
            $stmt->close();
        }
        $conn->close();
    }
    
    return $historial;
}
function calcularProyeccionPagos($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $proyeccion = [
        'cuotas_restantes' => 0,
        'monto_total_restante' => 0,
        'fecha_finalizacion_estimada' => null,
        'cronograma_restante' => []
    ];
    
    if ($conn) {
        $stmt = $conn->prepare("
            SELECT fecha_vencimiento, numero_cuota, monto, estado 
            FROM cronograma_pagos 
            WHERE cliente_lote_id = ? 
            AND estado = 'pendiente'
            ORDER BY numero_cuota ASC
        ");
        
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            $cuotas_restantes = [];
            $total_restante = 0;
            
            while ($cuota = $resultado->fetch_assoc()) {
                $cuotas_restantes[] = $cuota;
                $total_restante += $cuota['monto'];
            }
            
            $proyeccion['cuotas_restantes'] = count($cuotas_restantes);
            $proyeccion['monto_total_restante'] = $total_restante;
            $proyeccion['cronograma_restante'] = $cuotas_restantes;
            
            // Calcular fecha de finalización estimada
            if (!empty($cuotas_restantes)) {
                $ultima_cuota = end($cuotas_restantes);
                $proyeccion['fecha_finalizacion_estimada'] = $ultima_cuota['fecha_vencimiento'];
            }
            
            $stmt->close();
        }
        $conn->close();
    }
    
    return $proyeccion;
}


function generarReporteCliente($cliente_lote_id, $proyecto_key, $proyectos) {
    $reporte = [
        'datos_cliente' => [],
        'resumen_financiero' => [],
        'historial_pagos' => [],
        'proyeccion_pagos' => [],
        'notificaciones' => [],
        'recomendaciones' => [],
        'success' => false
    ];
    
    try {
        $config = $proyectos[$proyecto_key];
        $conn = conectarBD($config);
        
        if ($conn) {
            // Obtener datos del cliente
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                if ($cliente = $resultado->fetch_assoc()) {
                    $reporte['datos_cliente'] = $cliente;
                }
                $stmt->close();
            }
            $conn->close();
        }
        
        // Obtener datos financieros
        $reporte['resumen_financiero'] = obtenerResumenFinanciero($cliente_lote_id, $proyecto_key, $proyectos);
        $reporte['historial_pagos'] = obtenerHistorialPagosDetallado($cliente_lote_id, $proyecto_key, $proyectos);
        $reporte['proyeccion_pagos'] = calcularProyeccionPagos($cliente_lote_id, $proyecto_key, $proyectos);
        $reporte['notificaciones'] = obtenerNotificacionesVencimiento($cliente_lote_id, $proyecto_key, $proyectos);
        
        // Generar recomendaciones basadas en el historial
        $reporte['recomendaciones'] = generarRecomendaciones($reporte);
        $reporte['success'] = true;
        
    } catch (Exception $e) {
        error_log("Error en generarReporteCliente: " . $e->getMessage());
        $reporte['error'] = "Error al generar reporte: " . $e->getMessage();
    }
    
    return $reporte;
}

// FUNCIÓN MODIFICADA: Generar recomendaciones personalizadas
// FUNCIÓN MODIFICADA: Generar recomendaciones personalizadas
function generarRecomendaciones($reporte_cliente) {
    $recomendaciones = [];
    
    // Verificar que existan los datos necesarios
    if (!isset($reporte_cliente['resumen_financiero']) || !isset($reporte_cliente['historial_pagos'])) {
        return $recomendaciones;
    }
    
    $resumen = $reporte_cliente['resumen_financiero'];
    $historial = $reporte_cliente['historial_pagos'];
    $proyeccion = $reporte_cliente['proyeccion_pagos'] ?? [];
    
    // NUEVA RECOMENDACIÓN: Explicación del sistema de fechas históricas
    $recomendaciones[] = [
        'tipo' => 'informacion',
        'titulo' => 'Información sobre tu cronograma de pagos',
        'descripcion' => '',
        'accion' => 'Si tienes dudas sobre algún pago específico, no dudes en contactarnos para una revisión personalizada de tu cuenta.'
    ];
    
    // Recomendación por buen historial de pagos
    if (is_array($historial) && count($historial) >= 3) {
        $pagos_puntuales = 0;
        foreach ($historial as $pago) {
            if (isset($pago['tipo_pago']) && $pago['tipo_pago'] == 'puntual') {
                $pagos_puntuales++;
            }
        }
        
        $porcentaje_puntualidad = (count($historial) > 0) ? ($pagos_puntuales / count($historial)) * 100 : 0;
        
        if ($porcentaje_puntualidad >= 80) {
            $recomendaciones[] = [
                'tipo' => 'descuento',
                'titulo' => '¡Excelente historial de pagos!',
                'descripcion' => 'Tienes un ' . round($porcentaje_puntualidad, 1) . '% de puntualidad. Podrías ser elegible para descuentos especiales.',
                'accion' => 'Consulta con nuestro equipo comercial sobre beneficios por buen pagador.'
            ];
        }
    }
    
    // Recomendación de pago adelantado
    if (isset($resumen['precio_restante']) && $resumen['precio_restante'] > 0 && 
        isset($proyeccion['cuotas_restantes']) && $proyeccion['cuotas_restantes'] > 6) {
        $ahorro_estimado = $proyeccion['cuotas_restantes'] * 0.05; // 5% de ahorro estimado
        $recomendaciones[] = [
            'tipo' => 'ahorro',
            'titulo' => 'Oportunidad de ahorro',
            'descripcion' => 'Tienes ' . $proyeccion['cuotas_restantes'] . ' cuotas pendientes. Un pago adelantado podría ahorrarte hasta S/. ' . number_format($ahorro_estimado, 2),
            'accion' => 'Simula un pago adelantado para ver tu ahorro exacto.'
        ];
    }
    
   
    
    return $recomendaciones;
}

// FUNCIÓN CORREGIDA: Obtener estadísticas de pago del cliente
function obtenerEstadisticasPago($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $estadisticas = [
        'promedio_mensual' => 0,
        'pago_mas_alto' => 0,
        'pago_mas_bajo' => 0,
        'meses_activos' => 0,
        'tendencia_pagos' => 'estable',
        'success' => false
    ];
    
    if ($conn) {
        try {
            // Obtener estadísticas básicas
            $stmt = $conn->prepare("
                SELECT 
                    AVG(monto) as promedio,
                    MAX(monto) as maximo,
                    MIN(monto) as minimo,
                    COUNT(*) as total_pagos,
                    COUNT(DISTINCT DATE_FORMAT(fecha_pago, '%Y-%m')) as meses_activos
                FROM pagos 
                WHERE cliente_lote_id = ? 
                AND es_pago_inicial = 0 
                AND es_reserva = 0
                AND monto > 0
            ");
            
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($row = $resultado->fetch_assoc()) {
                    $estadisticas['promedio_mensual'] = round($row['promedio'] ?: 0, 2);
                    $estadisticas['pago_mas_alto'] = round($row['maximo'] ?: 0, 2);
                    $estadisticas['pago_mas_bajo'] = round($row['minimo'] ?: 0, 2);
                    $estadisticas['meses_activos'] = $row['meses_activos'] ?: 0;
                    $estadisticas['total_pagos'] = $row['total_pagos'] ?: 0;
                }
                $stmt->close();
            }
            
            // Calcular tendencia de pagos si hay suficientes datos
            if ($estadisticas['total_pagos'] >= 6) {
                $stmt = $conn->prepare("
                    SELECT monto, fecha_pago 
                    FROM pagos 
                    WHERE cliente_lote_id = ? 
                    AND es_pago_inicial = 0 
                    AND es_reserva = 0
                    AND monto > 0
                    ORDER BY fecha_pago DESC 
                    LIMIT 6
                ");
                
                if ($stmt) {
                    $stmt->bind_param("i", $cliente_lote_id);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                    
                    $pagos_recientes = [];
                    while ($pago = $resultado->fetch_assoc()) {
                        $pagos_recientes[] = $pago['monto'];
                    }
                    
                    if (count($pagos_recientes) >= 6) {
                        $promedio_recientes = array_sum(array_slice($pagos_recientes, 0, 3)) / 3;
                        $promedio_anteriores = array_sum(array_slice($pagos_recientes, 3, 3)) / 3;
                        
                        if ($promedio_recientes > $promedio_anteriores * 1.1) {
                            $estadisticas['tendencia_pagos'] = 'creciente';
                        } elseif ($promedio_recientes < $promedio_anteriores * 0.9) {
                            $estadisticas['tendencia_pagos'] = 'decreciente';
                        }
                    }
                    $stmt->close();
                }
            }
            
            $estadisticas['success'] = true;
            
        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasPago: " . $e->getMessage());
            $estadisticas['error'] = "Error al obtener estadísticas: " . $e->getMessage();
        }
        $conn->close();
    } else {
        $estadisticas['error'] = "Error de conexión a la base de datos";
    }
    
    return $estadisticas;
}

if (isset($_POST['obtener_info_cliente']) && isset($_SESSION['cliente_logueado'])) {
    $tipo_info = $_POST['tipo_info'];
    
    // USAR EL cliente_lote_id DE LA SESIÓN, NO DEL POST
    $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
    $proyecto_key = $_SESSION['proyecto_actual'];
    
    $respuesta = ['success' => false];
    
    try {
        switch ($tipo_info) {
            case 'resumen_financiero':
                $respuesta = obtenerResumenFinanciero($cliente_lote_id, $proyecto_key, $proyectos);
                $respuesta['success'] = true;
                break;
                
            case 'historial_pagos':
                $data = obtenerHistorialPagosDetallado($cliente_lote_id, $proyecto_key, $proyectos);
                $respuesta = ['success' => true, 'data' => $data];
                break;
                
            case 'proyeccion_pagos':
                $respuesta = calcularProyeccionPagos($cliente_lote_id, $proyecto_key, $proyectos);
                $respuesta['success'] = true;
                break;
                
            case 'estadisticas':
                $respuesta = obtenerEstadisticasPago($cliente_lote_id, $proyecto_key, $proyectos);
                break;
                
            case 'reporte_completo':
                $respuesta = generarReporteCliente($cliente_lote_id, $proyecto_key, $proyectos);
                break;
                
            case 'cronograma_pagos':
                $respuesta = obtenerCronogramaPagos($cliente_lote_id, $proyecto_key, $proyectos);
                break;
                
            default:
                $respuesta['error'] = 'Tipo de información no válido';
        }
        
    } catch (Exception $e) {
        error_log("Error en obtener_info_cliente: " . $e->getMessage());
        $respuesta = [
            'success' => false,
            'error' => 'Error interno del servidor: ' . $e->getMessage()
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($respuesta);
    exit;
}

function generarCertificadoPagos($cliente_lote_id, $proyecto_key, $proyectos) {
    try {
        // Validar parámetros de entrada
        if (empty($cliente_lote_id) || empty($proyecto_key) || empty($proyectos)) {
            throw new Exception('Parámetros incompletos para generar certificado');
        }
        
        // Obtener resumen financiero
        $resumen = obtenerResumenFinanciero($cliente_lote_id, $proyecto_key, $proyectos);
        
        // Validar configuración del proyecto
        if (!isset($proyectos[$proyecto_key])) {
            throw new Exception('Configuración del proyecto no encontrada');
        }
        
        $config = $proyectos[$proyecto_key];
        $conn = conectarBD($config);
        
        // Inicializar certificado con valores por defecto
        $certificado = [
            'fecha_emision' => date('Y-m-d'),
            'cliente_datos' => [
                'nombre' => 'No disponible',
                'dni' => 'No disponible',
                'email' => 'No disponible',
                'telefono' => 'No disponible',
                'lote' => 'No disponible'
            ],
            'resumen_pagos' => $resumen,
            'estado_cuenta' => 'INFORMACIÓN NO DISPONIBLE',
            'observaciones' => [],
            'success' => true
        ];
        
        if ($conn) {
            try {
                // Obtener datos del cliente usando cliente_lote_id
                $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? LIMIT 1");
                
                if ($stmt) {
                    $stmt->bind_param("i", $cliente_lote_id);
                    
                    if ($stmt->execute()) {
                        $resultado = $stmt->get_result();
                        
                        if ($cliente = $resultado->fetch_assoc()) {
                            // Actualizar datos del cliente
                            $certificado['cliente_datos'] = [
                                'nombre' => $cliente['nombre'] ?? 'No disponible',
                                'dni' => $cliente['dni'] ?? 'No disponible',
                                'email' => $cliente['email'] ?? 'No disponible',
                                'telefono' => $cliente['telefono'] ?? 'No disponible',
                                'lote' => $cliente['lote'] ?? 'No disponible',
                                'estado' => $cliente['estado'] ?? 'indefinido'
                            ];
                            
                            // Determinar estado de cuenta
                            if ($cliente['estado'] == 'pagado') {
                                $certificado['estado_cuenta'] = 'CUENTA CANCELADA';
                            } elseif (isset($resumen['pagos_vencidos']) && $resumen['pagos_vencidos'] > 0) {
                                $certificado['estado_cuenta'] = 'CON PAGOS VENCIDOS';
                            } else {
                                $certificado['estado_cuenta'] = 'AL DÍA';
                            }
                        } else {
                            $certificado['observaciones'][] = 'Cliente no encontrado en la base de datos';
                        }
                    } else {
                        $certificado['observaciones'][] = 'Error al ejecutar consulta de cliente';
                    }
                    
                    $stmt->close();
                } else {
                    $certificado['observaciones'][] = 'Error al preparar consulta de cliente';
                }
                
            } catch (Exception $e) {
                error_log("Error en consulta de cliente: " . $e->getMessage());
                $certificado['observaciones'][] = 'Error al obtener datos del cliente: ' . $e->getMessage();
            }
            
            $conn->close();
        } else {
            $certificado['observaciones'][] = 'Error de conexión a la base de datos';
        }
        
        return $certificado;
        
    } catch (Exception $e) {
        error_log("Error en generarCertificadoPagos: " . $e->getMessage());
        
        return [
            'success' => false,
            'error' => $e->getMessage(),
            'fecha_emision' => date('Y-m-d'),
            'cliente_datos' => [
                'nombre' => 'Error al cargar datos',
                'dni' => 'Error al cargar datos',
                'email' => 'Error al cargar datos',
                'telefono' => 'Error al cargar datos',
                'lote' => 'Error al cargar datos'
            ],
            'resumen_pagos' => [
                'precio_total' => 0,
                'total_pagado' => 0,
                'precio_restante' => 0,
                'pagos_vencidos' => 0,
                'porcentaje_pagado' => 0
            ],
            'estado_cuenta' => 'ERROR AL GENERAR',
            'observaciones' => ['Error interno: ' . $e->getMessage()]
        ];
    }
}

// PROCESAMIENTO DE SOLICITUD DE CERTIFICADO CORREGIDO
if (isset($_POST['generar_certificado']) && isset($_SESSION['cliente_logueado'])) {
    try {
        // Validar sesión
        if (empty($_SESSION['cliente_logueado']['cliente_lote_id'])) {
            throw new Exception('ID de cliente no válido en la sesión');
        }
        
        if (empty($_SESSION['proyecto_actual'])) {
            throw new Exception('Proyecto actual no definido en la sesión');
        }
        
        // Usar el cliente_lote_id de la sesión
        $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
        $proyecto_key = $_SESSION['proyecto_actual'];
        
        // Generar certificado
        $certificado = generarCertificadoPagos($cliente_lote_id, $proyecto_key, $proyectos);
        
        // Agregar información de debug en desarrollo
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            $certificado['debug'] = [
                'cliente_lote_id' => $cliente_lote_id,
                'proyecto_key' => $proyecto_key,
                'timestamp' => time()
            ];
        }
        
        // Configurar headers para JSON
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, must-revalidate');
        
        // Enviar respuesta
        echo json_encode($certificado, JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        error_log("Error al procesar solicitud de certificado: " . $e->getMessage());
        
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'fecha_emision' => date('Y-m-d'),
            'cliente_datos' => [
                'nombre' => 'Error en el servidor',
                'dni' => 'Error en el servidor',
                'email' => 'Error en el servidor',
                'telefono' => 'Error en el servidor',
                'lote' => 'Error en el servidor'
            ],
            'resumen_pagos' => [
                'precio_total' => 0,
                'total_pagado' => 0,
                'precio_restante' => 0,
                'pagos_vencidos' => 0,
                'porcentaje_pagado' => 0
            ],
            'estado_cuenta' => 'ERROR DEL SERVIDOR',
            'observaciones' => ['Error del servidor: ' . $e->getMessage()]
        ], JSON_UNESCAPED_UNICODE);
    }
    
    exit;
}

// FUNCIÓN AUXILIAR PARA DEBUG
function debug_certificado() {
    if (isset($_POST['debug_certificado']) && isset($_SESSION['cliente_logueado'])) {
        header('Content-Type: application/json');
        echo json_encode([
            'debug' => true,
            'session_cliente' => $_SESSION['cliente_logueado'] ?? 'NO_DEFINIDO',
            'proyecto_actual' => $_SESSION['proyecto_actual'] ?? 'NO_DEFINIDO',
            'post_data' => $_POST,
            'proyectos_disponibles' => array_keys($GLOBALS['proyectos'] ?? [])
        ]);
        exit;
    }
}

// Llamar debug si es necesario
// FUNCIÓN CORREGIDA PARA PROCESAR SOLICITUDES DE CERTIFICADOS
if (isset($_POST['generar_certificado']) && isset($_SESSION['cliente_logueado'])) {
    // USAR EL cliente_lote_id DE LA SESIÓN
    $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
    $proyecto_key = $_SESSION['proyecto_actual'];
    
    $certificado = generarCertificadoPagos($cliente_lote_id, $proyecto_key, $proyectos);
    
    header('Content-Type: application/json');
    echo json_encode($certificado);
    exit;
}
function debug_log($mensaje, $datos = null) {
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[$timestamp] $mensaje";
    
    if ($datos !== null) {
        $log_entry .= " | Datos: " . print_r($datos, true);
    }
    
    // Escribir a archivo de log
    error_log($log_entry . PHP_EOL, 3, 'debug_comprobantes.log');
    
    // También mostrar en consola de desarrollo (si estás en desarrollo)
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        echo "<script>console.log(" . json_encode($log_entry) . ");</script>";
    }
}
if (isset($_POST['debug_conexion'])) {
    debug_log("=== DEBUG CONEXIÓN ===", [
        'session_proyecto' => $_SESSION['proyecto_actual'] ?? 'NO_DEFINIDO',
        'proyectos_keys' => array_keys($proyectos),
        'config_proyecto' => $proyectos[$_SESSION['proyecto_actual']] ?? 'NO_ENCONTRADO'
    ]);
    
    echo json_encode([
        'debug' => true,
        'proyecto_actual' => $_SESSION['proyecto_actual'] ?? 'NO_DEFINIDO',
        'proyectos_disponibles' => array_keys($proyectos)
    ]);
    exit;
}
function subirComprobante($proyectos, $cliente_lote_id) {
    try {
        debug_log("=== INICIO SUBIDA COMPROBANTE ===");
        debug_log("Cliente Lote ID", $cliente_lote_id);
        debug_log("Proyecto actual", $_SESSION['proyecto_actual'] ?? 'NO DEFINIDO');
        debug_log("POST datos", $_POST);
        debug_log("FILES datos", array_keys($_FILES));
        
        // Validar cliente_lote_id
        if (empty($cliente_lote_id) || !is_numeric($cliente_lote_id)) {
            throw new Exception('ID de cliente-lote no válido: ' . $cliente_lote_id);
        }
        
        // Obtener conexión con validación mejorada
        $conexion = obtenerConexionActual($proyectos);
        if (!$conexion) {
            throw new Exception('No se pudo conectar a la base de datos del proyecto');
        }
        
        // Verificar que la conexión esté activa
        if (!$conexion->ping()) {
            throw new Exception('La conexión a la base de datos está inactiva');
        }
        
        // Verificar y crear tablas ANTES de hacer validaciones
        if (!verificarYCrearTablas($conexion)) {
            throw new Exception('No se pudieron verificar/crear las tablas necesarias');
        }
        
        // Validar datos POST con tipos específicos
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
        
        debug_log("Datos validados", [
            'numero_cuota' => $numero_cuota,
            'monto' => $monto,
            'fecha_vencimiento' => $fecha_vencimiento,
            'metodo_pago' => $metodo_pago
        ]);
        
        // Validar archivos con mejor diagnóstico
        if (empty($_FILES)) {
            throw new Exception('No se recibieron archivos en $_FILES');
        }
        
        $archivos_subidos = [];
        $archivos_con_error = [];
        
        foreach ($_FILES as $key => $archivo) {
            debug_log("Procesando archivo", [
                'key' => $key,
                'name' => $archivo['name'] ?? 'NO_NAME',
                'error' => $archivo['error'] ?? 'NO_ERROR',
                'size' => $archivo['size'] ?? 'NO_SIZE',
                'tmp_name' => $archivo['tmp_name'] ?? 'NO_TMP'
            ]);
            
            if (strpos($key, 'comprobante_') === 0) {
                if ($archivo['error'] === UPLOAD_ERR_OK) {
                    // Validaciones adicionales del archivo
                    if (!is_uploaded_file($archivo['tmp_name'])) {
                        $archivos_con_error[] = "Archivo $key no es un archivo subido válido";
                        continue;
                    }
                    
                    $archivos_subidos[] = $archivo;
                } else {
                    $error_msg = obtenerMensajeErrorUpload($archivo['error']);
                    $archivos_con_error[] = "Error en archivo $key: $error_msg";
                }
            }
        }
        
        if (!empty($archivos_con_error)) {
            throw new Exception('Errores en archivos: ' . implode(', ', $archivos_con_error));
        }
        
        if (empty($archivos_subidos)) {
            throw new Exception('No se recibieron archivos válidos para procesar');
        }
        
        debug_log("Archivos válidos encontrados", count($archivos_subidos));
        
        // Validar que el cliente_lote existe
        $cliente_existe = validarClienteLote($conexion, $cliente_lote_id);
        if (!$cliente_existe) {
            throw new Exception("Cliente con ID $cliente_lote_id no encontrado");
        }
        
        // Crear directorio usando cliente_lote_id
        $upload_dir = 'uploads/comprobantes/' . $cliente_lote_id . '/';
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                $error = error_get_last();
                throw new Exception('No se pudo crear el directorio de subida: ' . ($error['message'] ?? 'Error desconocido'));
            }
        }
        
        // Verificar permisos de escritura
        if (!is_writable($upload_dir)) {
            throw new Exception('El directorio no tiene permisos de escritura: ' . $upload_dir);
        }
        
        debug_log("Directorio preparado", [
            'ruta' => $upload_dir,
            'existe' => is_dir($upload_dir),
            'escribible' => is_writable($upload_dir)
        ]);
        
        // Verificar si ya existe comprobante para esta cuota
        $comprobante_existente = null;
        try {
            $stmt = $conexion->prepare("SELECT id FROM comprobantes_pago WHERE cliente_lote_id = ? AND numero_cuota = ?");
            if (!$stmt) {
                throw new Exception('Error al preparar consulta de verificación: ' . $conexion->error);
            }
            
            $stmt->bind_param("ii", $cliente_lote_id, $numero_cuota);
            if (!$stmt->execute()) {
                throw new Exception('Error al ejecutar consulta de verificación: ' . $stmt->error);
            }
            
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $comprobante_existente = $resultado->fetch_assoc();
                debug_log("Comprobante existente encontrado, será actualizado", $comprobante_existente['id']);
            }
            $stmt->close();
        } catch (Exception $e) {
            debug_log("Error al verificar comprobante existente", $e->getMessage());
            // Continuar sin verificar (asumir que no existe)
        }
        
        // Iniciar transacción
        if (!$conexion->begin_transaction()) {
            throw new Exception('No se pudo iniciar la transacción: ' . $conexion->error);
        }
        
        debug_log("Transacción iniciada");
        
        // Si existe comprobante anterior, eliminarlo
        if ($comprobante_existente) {
            debug_log("Eliminando comprobante existente", $comprobante_existente['id']);
            
            // Eliminar archivos asociados PRIMERO
            $stmt = $conexion->prepare("SELECT ruta_archivo FROM archivos_comprobantes WHERE comprobante_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $comprobante_existente['id']);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                while ($row = $resultado->fetch_assoc()) {
                    if (file_exists($row['ruta_archivo'])) {
                        unlink($row['ruta_archivo']);
                        debug_log("Archivo físico eliminado", $row['ruta_archivo']);
                    }
                }
                $stmt->close();
            }
            
            // Eliminar registros de archivos
            $stmt = $conexion->prepare("DELETE FROM archivos_comprobantes WHERE comprobante_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $comprobante_existente['id']);
                if (!$stmt->execute()) {
                    throw new Exception('Error al eliminar archivos asociados: ' . $stmt->error);
                }
                $stmt->close();
            }
            
            // Eliminar comprobante
            $stmt = $conexion->prepare("DELETE FROM comprobantes_pago WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $comprobante_existente['id']);
                if (!$stmt->execute()) {
                    throw new Exception('Error al eliminar comprobante existente: ' . $stmt->error);
                }
                $stmt->close();
            }
            
            debug_log("Comprobante existente eliminado completamente");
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
        debug_log("Comprobante insertado con ID", $comprobante_id);
        
        // *** SECCIÓN CRÍTICA: Procesar archivos ***
        $archivos_procesados = [];
        $errores_archivos = [];
        
        foreach ($archivos_subidos as $index => $archivo) {
            debug_log("Procesando archivo " . ($index + 1) . "/" . count($archivos_subidos), $archivo['name']);
            
            try {
                $resultado = procesarArchivoComprobante($archivo, $upload_dir, $comprobante_id, $conexion);
                
                if ($resultado['success']) {
                    $archivos_procesados[] = $resultado['archivo'];
                    debug_log("Archivo procesado exitosamente", $resultado['archivo']['nombre']);
                } else {
                    $errores_archivos[] = "Error en {$archivo['name']}: " . $resultado['error'];
                    debug_log("Error procesando archivo", [
                        'archivo' => $archivo['name'],
                        'error' => $resultado['error']
                    ]);
                }
            } catch (Exception $e) {
                $errores_archivos[] = "Excepción en {$archivo['name']}: " . $e->getMessage();
                debug_log("Excepción procesando archivo", [
                    'archivo' => $archivo['name'],
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Verificar si hubo errores en archivos
        if (!empty($errores_archivos)) {
            throw new Exception('Errores al procesar archivos: ' . implode('; ', $errores_archivos));
        }
        
        if (empty($archivos_procesados)) {
            throw new Exception('No se pudo procesar ningún archivo correctamente');
        }
        
        debug_log("Todos los archivos procesados", [
            'total' => count($archivos_procesados),
            'archivos' => array_column($archivos_procesados, 'nombre')
        ]);
        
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
                    debug_log("Transacción revertida por error");
                }
            } catch (Exception $rollbackError) {
                debug_log("Error en rollback", $rollbackError->getMessage());
            }
        }
        
        debug_log("ERROR en subirComprobante", [
            'mensaje' => $e->getMessage(),
            'archivo' => $e->getFile(),
            'linea' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return [
            'success' => false,
            'mensaje' => $e->getMessage(),
            'debug' => [
                'archivo' => basename($e->getFile()),
                'linea' => $e->getLine()
            ]
        ];
        
    } finally {
        // Cerrar conexión si existe
        if (isset($conexion) && $conexion) {
            try {
                if ($conexion->ping()) {
                    $conexion->close();
                    debug_log("Conexión cerrada correctamente");
                }
            } catch (Exception $closeError) {
                debug_log("Error cerrando conexión", $closeError->getMessage());
            }
        }
    }
}
if (isset($_GET['debug_tables'])) {
    $conexion = obtenerConexionActual($proyectos);
    
    echo "<h2>🔍 Debug de Tablas y Clientes</h2>";
    
    // 1. Mostrar estructura de tabla clientes
    echo "<h3>📋 Estructura de tabla 'clientes':</h3>";
    $result = $conexion->query("DESCRIBE clientes");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['Field']}</td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>{$row['Default']}</td>";
        echo "</tr>";
    }
    echo "</table><br>";
    
    // 2. Mostrar primeros 10 clientes
    echo "<h3>👥 Primeros 10 clientes:</h3>";
    $result = $conexion->query("SELECT * FROM clientes LIMIT 10");
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        $first_row = true;
        while ($row = $result->fetch_assoc()) {
            if ($first_row) {
                echo "<tr style='background: #f0f0f0;'>";
                foreach (array_keys($row) as $header) {
                    echo "<th>$header</th>";
                }
                echo "</tr>";
                $first_row = false;
            }
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table><br>";
    }
    
    // 3. Mostrar datos de sesión
    echo "<h3>🔐 Datos de Sesión:</h3>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
    
    // 4. Verificar si existe tabla comprobantes_pago
    echo "<h3>📄 Tabla comprobantes_pago:</h3>";
    $result = $conexion->query("SHOW TABLES LIKE 'comprobantes_pago'");
    if ($result->num_rows > 0) {
        echo "✅ Tabla existe<br>";
        
        $result = $conexion->query("DESCRIBE comprobantes_pago");
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
        // Mostrar algunos comprobantes si existen
        $result = $conexion->query("SELECT * FROM comprobantes_pago LIMIT 5");
        if ($result->num_rows > 0) {
            echo "<strong>Últimos comprobantes:</strong><br>";
            while ($row = $result->fetch_assoc()) {
                echo "ID: {$row['id']}, Cliente: {$row['cliente_lote_id']}, Cuota: {$row['numero_cuota']}<br>";
            }
        } else {
            echo "No hay comprobantes registrados<br>";
        }
    } else {
        echo "❌ Tabla no existe<br>";
    }
    
    $conexion->close();
    exit;
}

// Función mejorada para debug de conexión
function debug_conexion_cliente($cliente_lote_id, $proyectos) {
    try {
        $conexion = obtenerConexionActual($proyectos);
        if (!$conexion) {
            return ['error' => 'No se pudo conectar a la base de datos'];
        }
        
        $debug_info = [
            'cliente_lote_id' => $cliente_lote_id,
            'cliente_encontrado' => false,
            'metodo_encontrado' => '',
            'datos_cliente' => null
        ];
        
        // Método 1: Buscar por ID
        $stmt = $conexion->prepare("SELECT id, nombres, apellidos, cliente_lote_id FROM clientes WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                $debug_info['cliente_encontrado'] = true;
                $debug_info['metodo_encontrado'] = 'por_id';
                $debug_info['datos_cliente'] = $resultado->fetch_assoc();
                $stmt->close();
                return $debug_info;
            }
            $stmt->close();
        }
        
        // Método 2: Buscar por cliente_lote_id (si existe el campo)
        $result = $conexion->query("SHOW COLUMNS FROM clientes LIKE 'cliente_lote_id'");
        if ($result && $result->num_rows > 0) {
            $stmt = $conexion->prepare("SELECT id, nombres, apellidos, cliente_lote_id FROM clientes WHERE cliente_lote_id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows > 0) {
                    $debug_info['cliente_encontrado'] = true;
                    $debug_info['metodo_encontrado'] = 'por_cliente_lote_id';
                    $debug_info['datos_cliente'] = $resultado->fetch_assoc();
                    $stmt->close();
                    return $debug_info;
                }
                $stmt->close();
            }
        }
        
        // Obtener lista de IDs disponibles para comparar
        $result = $conexion->query("SELECT id, cliente_lote_id, nombres, apellidos FROM clientes LIMIT 20");
        $clientes_disponibles = [];
        while ($row = $result->fetch_assoc()) {
            $clientes_disponibles[] = [
                'id' => $row['id'],
                'cliente_lote_id' => $row['cliente_lote_id'] ?? 'NULL',
                'nombre' => $row['nombres'] . ' ' . $row['apellidos']
            ];
        }
        $debug_info['clientes_disponibles'] = $clientes_disponibles;
        
        return $debug_info;
        
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

// Endpoint para debug específico de cliente
if (isset($_POST['debug_cliente_especifico']) && isset($_POST['cliente_lote_id'])) {
    header('Content-Type: application/json');
    
    $cliente_lote_id = (int)$_POST['cliente_lote_id'];
    $debug_result = debug_conexion_cliente($cliente_lote_id, $proyectos);
    
    echo json_encode($debug_result, JSON_PRETTY_PRINT);
    exit;
}
function validarClienteLote($conexion, $cliente_lote_id) {
    try {
        debug_log("=== VALIDANDO CLIENTE LOTE ===");
        debug_log("Validando cliente_lote_id", [
            'valor' => $cliente_lote_id,
            'tipo' => gettype($cliente_lote_id),
            'es_numerico' => is_numeric($cliente_lote_id)
        ]);
        
        if (empty($cliente_lote_id) || !is_numeric($cliente_lote_id) || $cliente_lote_id <= 0) {
            debug_log("❌ cliente_lote_id no válido");
            return false;
        }
        
        $cliente_lote_id = (int)$cliente_lote_id;
        
        // ESTRATEGIA 1: Buscar directamente por ID en tabla clientes
        $stmt = $conexion->prepare("SELECT id, nombres, apellidos, cliente_lote_id FROM clientes WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $cliente_lote_id);
            
            if ($stmt->execute()) {
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows > 0) {
                    $cliente = $resultado->fetch_assoc();
                    debug_log("✓ Cliente encontrado por ID", [
                        'id' => $cliente['id'],
                        'nombre' => $cliente['nombres'] . ' ' . $cliente['apellidos'],
                        'cliente_lote_id' => $cliente['cliente_lote_id'] ?? 'NULL'
                    ]);
                    $stmt->close();
                    return true;
                }
            }
            $stmt->close();
        }
        
        // ESTRATEGIA 2: Buscar por campo cliente_lote_id si existe
        $result = $conexion->query("SHOW COLUMNS FROM clientes LIKE 'cliente_lote_id'");
        if ($result && $result->num_rows > 0) {
            debug_log("Campo cliente_lote_id existe, buscando...");
            
            $stmt = $conexion->prepare("SELECT id, nombres, apellidos, cliente_lote_id FROM clientes WHERE cliente_lote_id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                
                if ($stmt->execute()) {
                    $resultado = $stmt->get_result();
                    
                    if ($resultado->num_rows > 0) {
                        $cliente = $resultado->fetch_assoc();
                        debug_log("✓ Cliente encontrado por cliente_lote_id", [
                            'id' => $cliente['id'],
                            'cliente_lote_id' => $cliente['cliente_lote_id'],
                            'nombre' => $cliente['nombres'] . ' ' . $cliente['apellidos']
                        ]);
                        $stmt->close();
                        return true;
                    }
                }
                $stmt->close();
            }
        }
        
        // DEBUG: Mostrar algunos registros para diagnóstico
        debug_log("=== DIAGNÓSTICO DE TABLA CLIENTES ===");
        
        $result = $conexion->query("SELECT id, nombres, apellidos, cliente_lote_id FROM clientes LIMIT 10");
        if ($result) {
            $ejemplos = [];
            while ($row = $result->fetch_assoc()) {
                $ejemplos[] = [
                    'id' => $row['id'],
                    'cliente_lote_id' => $row['cliente_lote_id'] ?? 'NULL',
                    'nombre' => $row['nombres'] . ' ' . $row['apellidos']
                ];
            }
            debug_log("Primeros 10 registros de clientes", $ejemplos);
        }
        
        // Buscar cliente que podría coincidir (más tolerante)
        $result = $conexion->query("SELECT COUNT(*) as total FROM clientes");
        if ($result) {
            $total = $result->fetch_assoc()['total'];
            debug_log("Total de clientes en la tabla", $total);
        }
        
        debug_log("❌ Cliente NO encontrado con ID: " . $cliente_lote_id);
        return false;
        
    } catch (Exception $e) {
        debug_log("ERROR en validarClienteLote", [
            'mensaje' => $e->getMessage(),
            'cliente_lote_id' => $cliente_lote_id
        ]);
        return false;
    }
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
if (isset($_GET['debug_cliente']) && $_GET['debug_cliente']) {
    $conexion = obtenerConexionActual($proyectos);
    
    echo "<h3>Debug Cliente</h3>";
    echo "<p>SESSION: " . print_r($_SESSION, true) . "</p>";
    
    $result = $conexion->query("SELECT id, cliente_lote_id, nombres, apellidos FROM clientes LIMIT 10");
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Cliente Lote ID</th><th>Nombres</th><th>Apellidos</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['cliente_lote_id']}</td><td>{$row['nombres']}</td><td>{$row['apellidos']}</td></tr>";
    }
    echo "</table>";
    exit;
}
// Función para crear tablas si no existen - CORREGIDA
function verificarEstructuraTablas($conexion) {
    try {
        // Verificar estructura de comprobantes_pago
        $result = $conexion->query("DESCRIBE comprobantes_pago");
        $columnas = [];
        while ($row = $result->fetch_assoc()) {
            $columnas[] = $row['Field'];
        }
        
        if (!in_array('cliente_lote_id', $columnas)) {
            // Agregar columna cliente_lote_id si no existe
            $conexion->query("ALTER TABLE comprobantes_pago ADD COLUMN cliente_lote_id INT NOT NULL AFTER id");
        }
        
        return true;
        
    } catch (Exception $e) {
        debug_log("Error verificando estructura de tablas", $e->getMessage());
        return false;
    }
}

// Función mejorada para verificar y crear tablas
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
            
            debug_log("Tabla comprobantes_pago creada exitosamente");
        } else {
            // Verificar si la tabla tiene la columna cliente_lote_id
            $result = $conexion->query("SHOW COLUMNS FROM comprobantes_pago LIKE 'cliente_lote_id'");
            if ($result->num_rows == 0) {
                debug_log("Agregando columna cliente_lote_id a tabla existente...");
                
                // Agregar columna cliente_lote_id
                $sql_alter = "ALTER TABLE comprobantes_pago ADD COLUMN cliente_lote_id INT NOT NULL AFTER id";
                if (!$conexion->query($sql_alter)) {
                    throw new Exception("Error al agregar columna cliente_lote_id: " . $conexion->error);
                }
                
                // Agregar índice
                $sql_index = "ALTER TABLE comprobantes_pago ADD INDEX idx_cliente_cuota (cliente_lote_id, numero_cuota)";
                $conexion->query($sql_index); // No es crítico si falla
                
                debug_log("Columna cliente_lote_id agregada exitosamente");
            }
        }
        
        // Verificar tabla archivos_comprobantes
        $result = $conexion->query("SHOW TABLES LIKE 'archivos_comprobantes'");
        if ($result->num_rows == 0) {
            debug_log("Creando tabla archivos_comprobantes...");
            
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
            
            debug_log("Tabla archivos_comprobantes creada exitosamente");
        }
        
        return true;
        
    } catch (Exception $e) {
        debug_log("Error en verificarYCrearTablas", $e->getMessage());
        return false;
    }
}
// Función para obtener historial de comprobantes - CORREGIDA
function obtenerHistorialComprobantes($proyectos, $cliente_lote_id) {
    try {
        $conexion = obtenerConexionActual($proyectos);
        if (!$conexion) {
            throw new Exception('No se pudo conectar a la base de datos');
        }
        
        $stmt = $conexion->prepare("
            SELECT 
                cp.id,
                cp.numero_cuota,
                cp.monto,
                cp.fecha_vencimiento,
                cp.fecha_subida,
                cp.estado,
                cp.metodo_pago,
                cp.observaciones,
                cp.fecha_revision,
                COUNT(ac.id) as cantidad_archivos
            FROM comprobantes_pago cp
            LEFT JOIN archivos_comprobantes ac ON cp.id = ac.comprobante_id
            WHERE cp.cliente_lote_id = ?
            GROUP BY cp.id
            ORDER BY cp.fecha_subida DESC
        ");
        
        $stmt->bind_param("i", $cliente_lote_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        $comprobantes = [];
        while ($row = $resultado->fetch_assoc()) {
            $comprobantes[] = $row;
        }
        
        $conexion->close();
        
        return [
            'success' => true,
            'comprobantes' => $comprobantes
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'mensaje' => $e->getMessage()
        ];
    }
}

if (isset($_POST['accion']) && $_POST['accion'] === 'subir_comprobante') {
    header('Content-Type: application/json');
    
    try {
        debug_log("=== INICIO PROCESAMIENTO COMPROBANTE ===");
        debug_log("SESSION completa", $_SESSION);
        debug_log("POST completo", $_POST);
        debug_log("FILES completo", $_FILES);
        
        // PASO 1: Obtener cliente_lote_id con múltiples estrategias
        $cliente_lote_id = null;
        
        // Estrategia 1: POST directo
        if (isset($_POST['cliente_lote_id']) && !empty($_POST['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_POST['cliente_lote_id'];
            debug_log("✓ cliente_lote_id desde POST", $cliente_lote_id);
        }
        // Estrategia 2: SESSION principal
        elseif (isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_logueado']['cliente_lote_id'];
            debug_log("✓ cliente_lote_id desde SESSION[cliente_logueado]", $cliente_lote_id);
        }
        // Estrategia 3: SESSION alternativa
        elseif (isset($_SESSION['cliente_lote_id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_lote_id'];
            debug_log("✓ cliente_lote_id desde SESSION[cliente_lote_id]", $cliente_lote_id);
        }
        // Estrategia 4: ID del cliente logueado
        elseif (isset($_SESSION['cliente_logueado']['id'])) {
            $cliente_lote_id = (int)$_SESSION['cliente_logueado']['id'];
            debug_log("✓ cliente_lote_id desde SESSION[cliente_logueado][id]", $cliente_lote_id);
        }
        else {
            debug_log("❌ No se encontró cliente_lote_id en ningún lugar");
            echo json_encode([
                'success' => false,
                'mensaje' => 'No se pudo obtener el ID del cliente. Verifica tu sesión.',
                'debug' => [
                    'post_keys' => array_keys($_POST),
                    'session_keys' => array_keys($_SESSION),
                    'session_cliente' => $_SESSION['cliente_logueado'] ?? 'NO_EXISTE',
                    'files_count' => count($_FILES)
                ]
            ]);
            exit;
        }
        
        // PASO 2: Validar cliente_lote_id
        if (!$cliente_lote_id || $cliente_lote_id <= 0) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'ID de cliente no válido: ' . $cliente_lote_id,
                'debug' => ['cliente_lote_id_recibido' => $cliente_lote_id]
            ]);
            exit;
        }
        
        debug_log("🎯 USANDO cliente_lote_id", $cliente_lote_id);
        
        // PASO 3: Obtener conexión temprano para validaciones
        $conexion = obtenerConexionActual($proyectos);
        if (!$conexion) {
            throw new Exception('No se pudo conectar a la base de datos del proyecto');
        }
        
        if (!$conexion->ping()) {
            throw new Exception('La conexión a la base de datos está inactiva');
        }
        
        // PASO 4: Validar que el cliente existe ANTES de continuar
        debug_log("🔍 Validando existencia del cliente...");
        $cliente_existe = validarClienteLote($conexion, $cliente_lote_id);
        
        if (!$cliente_existe) {
            // Intentar con la estrategia de ID alternativa
            debug_log("⚠️ Cliente no encontrado, intentando estrategias alternativas...");
            
            // Buscar cliente en tabla principal por ID
            $stmt = $conexion->prepare("SELECT id, nombres, apellidos FROM clientes WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $cliente_lote_id);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows > 0) {
                    $cliente_data = $resultado->fetch_assoc();
                    debug_log("✅ Cliente encontrado por ID alternativo", $cliente_data);
                    $cliente_existe = true;
                }
                $stmt->close();
            }
            
            if (!$cliente_existe) {
                echo json_encode([
                    'success' => false,
                    'mensaje' => "Cliente con ID {$cliente_lote_id} no encontrado en la base de datos",
                    'debug' => [
                        'cliente_lote_id' => $cliente_lote_id,
                        'strategies_tried' => [
                            'validarClienteLote',
                            'direct_id_search'
                        ]
                    ]
                ]);
                exit;
            }
        }
        
        debug_log("✅ Cliente validado correctamente");
        
        // PASO 5: Validar datos POST
        $campos_requeridos = ['numero_cuota', 'monto', 'fecha_vencimiento'];
        foreach ($campos_requeridos as $campo) {
            if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
                echo json_encode([
                    'success' => false,
                    'mensaje' => "Campo requerido faltante: $campo",
                    'debug' => ['post_data' => $_POST]
                ]);
                exit;
            }
        }
        
        // Validar y sanitizar datos
        $numero_cuota = filter_var($_POST['numero_cuota'], FILTER_VALIDATE_INT);
        if ($numero_cuota === false || $numero_cuota <= 0) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'Número de cuota no válido: ' . $_POST['numero_cuota']
            ]);
            exit;
        }
        
        $monto = filter_var($_POST['monto'], FILTER_VALIDATE_FLOAT);
        if ($monto === false || $monto <= 0) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'Monto no válido: ' . $_POST['monto']
            ]);
            exit;
        }
        
        $fecha_vencimiento = $_POST['fecha_vencimiento'];
        if (!DateTime::createFromFormat('Y-m-d', $fecha_vencimiento)) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'Fecha de vencimiento no válida: ' . $fecha_vencimiento
            ]);
            exit;
        }
        
        $metodo_pago = $_POST['metodo_pago'] ?? 'yape';
        debug_log("✅ Datos validados correctamente", [
            'numero_cuota' => $numero_cuota,
            'monto' => $monto,
            'fecha_vencimiento' => $fecha_vencimiento,
            'metodo_pago' => $metodo_pago
        ]);
        
        // PASO 6: Validar archivos
        if (empty($_FILES)) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'No se recibieron archivos'
            ]);
            exit;
        }
        
        $archivos_validos = [];
        foreach ($_FILES as $key => $archivo) {
            if (strpos($key, 'comprobante_') === 0 && $archivo['error'] === UPLOAD_ERR_OK) {
                if (is_uploaded_file($archivo['tmp_name'])) {
                    $archivos_validos[] = $archivo;
                }
            }
        }
        
        if (empty($archivos_validos)) {
            echo json_encode([
                'success' => false,
                'mensaje' => 'No se encontraron archivos válidos para procesar'
            ]);
            exit;
        }
        
        debug_log("📁 Archivos válidos encontrados", count($archivos_validos));
        
        // PASO 7: Procesar con la función original pero con mejor manejo de errores
        $resultado = subirComprobante($proyectos, $cliente_lote_id);
        echo json_encode($resultado);
        
    } catch (Exception $e) {
        debug_log("ERROR CRÍTICO en procesamiento", [
            'mensaje' => $e->getMessage(),
            'archivo' => $e->getFile(),
            'linea' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error interno: ' . $e->getMessage(),
            'debug' => [
                'archivo' => basename($e->getFile()),
                'linea' => $e->getLine(),
                'tipo_error' => get_class($e)
            ]
        ]);
    }
    exit;
}
function procesarArchivoComprobante($archivo, $upload_dir, $comprobante_id, $conexion) {
    try {
        debug_log("=== PROCESANDO ARCHIVO ===", [
            'nombre_original' => $archivo['name'],
            'tamaño' => $archivo['size'],
            'tipo' => $archivo['type'],
            'comprobante_id' => $comprobante_id
        ]);
        
        // Validar archivo
        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new Exception('Archivo no válido para procesamiento');
        }
        
        // Generar nombre único
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $nombre_unico = 'comprobante_' . $comprobante_id . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
        $ruta_completa = $upload_dir . $nombre_unico;
        
        debug_log("Moviendo archivo", [
            'origen' => $archivo['tmp_name'],
            'destino' => $ruta_completa,
            'directorio_existe' => is_dir($upload_dir),
            'permisos_directorio' => is_writable($upload_dir)
        ]);
        
        // Mover archivo
        if (!move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            $error = error_get_last();
            throw new Exception('No se pudo mover el archivo: ' . ($error['message'] ?? 'Error desconocido'));
        }
        
        // Verificar que el archivo se movió correctamente
        if (!file_exists($ruta_completa)) {
            throw new Exception('El archivo no se encontró después de moverlo');
        }
        
        debug_log("Archivo movido exitosamente", [
            'ruta' => $ruta_completa,
            'tamaño_final' => filesize($ruta_completa)
        ]);
        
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
        
        debug_log("Archivo procesado exitosamente", [
            'archivo_id' => $archivo_id,
            'nombre_unico' => $nombre_unico,
            'ruta' => $ruta_completa
        ]);
        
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
        debug_log("ERROR procesando archivo", [
            'mensaje' => $e->getMessage(),
            'archivo' => $archivo['name'] ?? 'DESCONOCIDO',
            'trace' => $e->getTraceAsString()
        ]);
        
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
// Obtener historial
if (isset($_POST['accion']) && $_POST['accion'] === 'obtener_historial_comprobantes') {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['cliente_logueado']) || !isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Sesión no válida'
        ]);
        exit;
    }
    
    $resultado = obtenerHistorialComprobantes($proyectos, $_SESSION['cliente_logueado']['cliente_lote_id']);
    echo json_encode($resultado);
    exit;
}
if (isset($_POST['accion']) && $_POST['accion'] === 'obtener_cronograma') {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['cliente_logueado']) || !isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Sesión no válida'
        ]);
        exit;
    }
    
    $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
    $proyecto_key = $_SESSION['proyecto_actual'];
    
    $resultado = obtenerCronogramaPagos($cliente_lote_id, $proyecto_key, $proyectos);
    echo json_encode($resultado);
    exit;
}

// CORRECCIÓN 4: Manejo de peticiones AJAX para historial
if (isset($_POST['accion']) && $_POST['accion'] === 'obtener_historial') {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['cliente_logueado']) || !isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Sesión no válida'
        ]);
        exit;
    }
    
    $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
    $proyecto_key = $_SESSION['proyecto_actual'];
    
    $historial = obtenerHistorialPagos($cliente_lote_id, $proyecto_key, $proyectos);
    echo json_encode([
        'success' => true,
        'data' => $historial
    ]);
    exit;
}
if (isset($_POST['debug_cronograma'])) {
    header('Content-Type: application/json');
    
    $debug_info = [
        'cliente_lote_id' => $_SESSION['cliente_logueado']['cliente_lote_id'] ?? 'NO_DISPONIBLE',
        'proyecto_actual' => $_SESSION['proyecto_actual'] ?? 'NO_DISPONIBLE',
        'cliente_logueado' => $_SESSION['cliente_logueado'] ?? 'NO_DISPONIBLE',
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Intentar obtener cronograma
    if (isset($_SESSION['cliente_logueado']['cliente_lote_id']) && isset($_SESSION['proyecto_actual'])) {
        $cronograma = obtenerCronogramaPagos(
            $_SESSION['cliente_logueado']['cliente_lote_id'], 
            $_SESSION['proyecto_actual'], 
            $proyectos
        );
        $debug_info['cronograma_resultado'] = $cronograma;
    }
    
    echo json_encode($debug_info);
    exit;
}
function sincronizarCuotasPagadas($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    
    if ($conn) {
        try {
            // PASO 1: Sincronización directa por número de cuota (más preciso)
            $stmt1 = $conn->prepare("
                UPDATE cronograma_pagos cp
                INNER JOIN pagos p ON (
                    p.cliente_lote_id = cp.cliente_lote_id 
                    AND p.numero_cuota = cp.numero_cuota
                    AND p.estado IN ('pagado', 'financiado', 'completado')
                )
                SET 
                    cp.estado = 'pagado',
                    cp.fecha_pago_real = p.fecha_pago
                WHERE cp.cliente_lote_id = ?
            ");
            
            $stmt1->bind_param("i", $cliente_lote_id);
            $stmt1->execute();
            $sincronizadas_directas = $stmt1->affected_rows;
            $stmt1->close();
            
            // PASO 2: Sincronización por proximidad de fecha y monto (para pagos sin número de cuota exacto)
            $stmt2 = $conn->prepare("
                UPDATE cronograma_pagos cp
                INNER JOIN pagos p ON (
                    p.cliente_lote_id = cp.cliente_lote_id 
                    AND p.numero_cuota IS NULL
                    AND p.fecha_pago BETWEEN 
                        DATE_SUB(cp.fecha_vencimiento, INTERVAL 30 DAY) 
                        AND 
                        DATE_ADD(cp.fecha_vencimiento, INTERVAL 15 DAY)
                    AND ABS(p.monto - cp.monto) <= 100
                    AND p.estado IN ('pagado', 'financiado', 'completado')
                )
                SET 
                    cp.estado = 'pagado',
                    cp.fecha_pago_real = p.fecha_pago
                WHERE cp.cliente_lote_id = ? 
                  AND cp.estado != 'pagado'
            ");
            
            $stmt2->bind_param("i", $cliente_lote_id);
            $stmt2->execute();
            $sincronizadas_proximidad = $stmt2->affected_rows;
            $stmt2->close();
            
            // PASO 3: Marcar cuotas históricas como pagadas (antes de la fecha límite)
            $stmt3 = $conn->prepare("
                UPDATE cronograma_pagos 
                SET estado = 'pagado_historico'
                WHERE cliente_lote_id = ? 
                  AND fecha_vencimiento < ?
                  AND estado NOT IN ('pagado', 'pagado_historico')
            ");
            
            $fecha_limite = FECHA_LIMITE_HISTORICO;
            $stmt3->bind_param("is", $cliente_lote_id, $fecha_limite);
            $stmt3->execute();
            $historicas_marcadas = $stmt3->affected_rows;
            $stmt3->close();
            
            $total_actualizadas = $sincronizadas_directas + $sincronizadas_proximidad + $historicas_marcadas;
            
            // Log detallado
            error_log("Sincronización cliente $cliente_lote_id - Directas: $sincronizadas_directas, Proximidad: $sincronizadas_proximidad, Históricas: $historicas_marcadas");
            
            return [
                'success' => true, 
                'actualizadas' => $total_actualizadas,
                'directas' => $sincronizadas_directas,
                'proximidad' => $sincronizadas_proximidad,
                'historicas' => $historicas_marcadas
            ];
            
        } catch (Exception $e) {
            error_log("Error sincronizando cuotas: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
        
        $conn->close();
    }
    
    return ['success' => false, 'error' => 'No se pudo conectar a la base de datos'];
}

// ⚠️ FUNCIÓN MEJORADA: Obtener cronograma con mejor lógica de estados
function obtenerCronogramaPagos($cliente_lote_id, $proyecto_key, $proyectos) {
    // Primero sincronizar estados
    $sync_result = sincronizarCuotasPagadas($cliente_lote_id, $proyecto_key, $proyectos);
    
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $cronograma = [
        'cronograma_visible' => [],
        'cronograma_restante' => [],
        'cuotas_historicas' => 0,
        'total_monto_historico' => 0,
        'fecha_limite_sistema' => FECHA_LIMITE_HISTORICO,
        'success' => false,
        'sync_info' => $sync_result
    ];
    
    if ($conn) {
        try {
            // ⚠️ CONSULTA CORREGIDA: Lógica de estados más flexible
            $stmt_cronograma = $conn->prepare("
                SELECT 
                    cp.numero_cuota,
                    cp.fecha_vencimiento,
                    cp.monto,
                    cp.estado as estado_cronograma,
                    cp.fecha_pago_real,
                    p.fecha_pago,
                    p.monto as monto_pagado,
                    p.id as pago_id,
                    p.estado as estado_pago,
                    p.notas,
                    -- ⚠️ LÓGICA MEJORADA: Estado real más flexible
                    CASE 
                        -- Si existe un pago válido, está pagado
                        WHEN p.id IS NOT NULL AND p.estado IN ('pagado', 'financiado', 'completado') THEN 'pagado'
                        -- Si el cronograma ya está marcado como pagado, mantenerlo
                        WHEN cp.estado = 'pagado' THEN 'pagado'
                        -- Si es anterior a la fecha límite, histórico
                        WHEN cp.fecha_vencimiento < ? THEN 'pagado_historico'
                        -- Si está vencida pero no pagada
                        WHEN cp.fecha_vencimiento < CURDATE() THEN 'vencida'
                        -- Si es futura
                        ELSE 'pendiente'
                    END as estado_real,
                    -- ⚠️ LÓGICA MEJORADA: Determinar si está pagado
                    CASE 
                        WHEN p.id IS NOT NULL AND p.estado IN ('pagado', 'financiado', 'completado') THEN 1
                        WHEN cp.estado = 'pagado' THEN 1
                        WHEN cp.fecha_vencimiento < ? THEN 1
                        ELSE 0
                    END as pagado,
                    -- Información adicional del pago
                    COALESCE(p.fecha_pago, cp.fecha_pago_real) as fecha_pago_efectiva
                FROM cronograma_pagos cp
                LEFT JOIN pagos p ON (
                    p.cliente_lote_id = cp.cliente_lote_id 
                    AND (
                        -- Coincidencia exacta por número de cuota
                        p.numero_cuota = cp.numero_cuota
                        OR (
                            -- Coincidencia por proximidad de fecha y monto
                            p.fecha_pago BETWEEN 
                                DATE_SUB(cp.fecha_vencimiento, INTERVAL 30 DAY) 
                                AND 
                                DATE_ADD(cp.fecha_vencimiento, INTERVAL 15 DAY)
                            AND ABS(p.monto - cp.monto) <= 100
                            AND p.estado IN ('pagado', 'financiado', 'completado')
                        )
                    )
                    AND p.estado IN ('pagado', 'financiado', 'completado')
                )
                WHERE cp.cliente_lote_id = ?
                ORDER BY cp.numero_cuota ASC
            ");
            
            $fecha_limite = FECHA_LIMITE_HISTORICO;
            $stmt_cronograma->bind_param("ssi", $fecha_limite, $fecha_limite, $cliente_lote_id);
            $stmt_cronograma->execute();
            $result_cronograma = $stmt_cronograma->get_result();
            
            $cuotas_historicas = 0;
            $total_historico = 0;
            $cronograma_visible = [];
            
            while ($cuota = $result_cronograma->fetch_assoc()) {
                $numero_cuota = (int)$cuota['numero_cuota'];
                $fecha_vencimiento = $cuota['fecha_vencimiento'];
                $monto_cuota = (float)$cuota['monto'];
                
                // Convertir valores
                $cuota['numero_cuota'] = $numero_cuota;
                $cuota['monto'] = $monto_cuota;
                $cuota['pagado'] = (int)$cuota['pagado'];
                
                // ⚠️ MEJORAR: Determinar tipo de pago más preciso
                $cuota['tipo_pago'] = 'cuota'; // Default
                if ($cuota['pago_id'] && $cuota['estado_pago']) {
                    if (stripos($cuota['notas'], 'inicial') !== false || $cuota['estado_pago'] === 'financiado') {
                        $cuota['tipo_pago'] = 'inicial';
                    } else if (stripos($cuota['notas'], 'reserva') !== false || $cuota['estado_pago'] === 'reservado') {
                        $cuota['tipo_pago'] = 'reserva';
                    }
                }
                
                // Contar cuotas históricas
                if ($fecha_vencimiento < $fecha_limite && $cuota['pagado'] == 1) {
                    $cuotas_historicas++;
                    $total_historico += $monto_cuota;
                }
                
                // ⚠️ DEBUG INFO MEJORADO
                $cuota['debug_info'] = [
                    'tiene_pago' => !empty($cuota['pago_id']),
                    'estado_pago' => $cuota['estado_pago'],
                    'estado_cronograma' => $cuota['estado_cronograma'],
                    'estado_calculado' => $cuota['estado_real'],
                    'fecha_pago_efectiva' => $cuota['fecha_pago_efectiva'],
                    'notas' => $cuota['notas'],
                    'fecha_limite' => $fecha_limite,
                    'es_historica' => $fecha_vencimiento < $fecha_limite,
                    'dias_diferencia' => $cuota['fecha_pago_efectiva'] ? 
                        (strtotime($cuota['fecha_pago_efectiva']) - strtotime($fecha_vencimiento)) / (60*60*24) : null
                ];
                
                $cronograma_visible[] = $cuota;
            }
            
            $cronograma['cronograma_visible'] = $cronograma_visible;
            $cronograma['cronograma_restante'] = $cronograma_visible;
            $cronograma['cuotas_historicas'] = $cuotas_historicas;
            $cronograma['total_monto_historico'] = $total_historico;
            $cronograma['success'] = true;
            
            $stmt_cronograma->close();
            
            // ⚠️ LOG DETALLADO MEJORADO
            error_log("Cronograma cliente $cliente_lote_id: " . json_encode([
                'total_cuotas' => count($cronograma_visible),
                'cuotas_pagadas' => count(array_filter($cronograma_visible, function($c) { return $c['pagado'] == 1; })),
                'cuotas_vencidas' => count(array_filter($cronograma_visible, function($c) { return $c['estado_real'] == 'vencida'; })),
                'sync_result' => $sync_result,
                'sample_cuota' => $cronograma_visible[0] ?? null
            ]));
            
        } catch (Exception $e) {
            error_log("Error en obtenerCronogramaPagos: " . $e->getMessage());
            $cronograma['error'] = "Error al obtener cronograma: " . $e->getMessage();
        }
        
        $conn->close();
    }
    
    return $cronograma;
}

// ⚠️ FUNCIÓN NUEVA: Verificar y corregir discrepancias específicas
function verificarYCorregirDiscrepancias($cliente_lote_id, $proyecto_key, $proyectos) {
    $config = $proyectos[$proyecto_key];
    $conn = conectarBD($config);
    $resultados = [];
    
    if ($conn) {
        try {
            // Buscar pagos que no están reflejados en el cronograma
            $stmt = $conn->prepare("
                SELECT 
                    p.id as pago_id,
                    p.numero_cuota,
                    p.fecha_pago,
                    p.monto as monto_pago,
                    p.estado as estado_pago,
                    cp.estado as estado_cronograma,
                    cp.fecha_vencimiento,
                    cp.monto as monto_cronograma,
                    DATEDIFF(p.fecha_pago, cp.fecha_vencimiento) as dias_diferencia
                FROM pagos p
                LEFT JOIN cronograma_pagos cp ON (
                    cp.cliente_lote_id = p.cliente_lote_id 
                    AND cp.numero_cuota = p.numero_cuota
                )
                WHERE p.cliente_lote_id = ? 
                  AND p.estado IN ('pagado', 'financiado', 'completado')
                  AND (cp.estado IS NULL OR cp.estado != 'pagado')
                ORDER BY p.fecha_pago ASC
            ");
            
            $stmt->bind_param("i", $cliente_lote_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($discrepancia = $result->fetch_assoc()) {
                $resultados[] = $discrepancia;
                
                // Si hay cronograma para esta cuota, actualizarlo
                if ($discrepancia['estado_cronograma'] !== null) {
                    $stmt_update = $conn->prepare("
                        UPDATE cronograma_pagos 
                        SET estado = 'pagado', fecha_pago_real = ?
                        WHERE cliente_lote_id = ? AND numero_cuota = ?
                    ");
                    $stmt_update->bind_param("sii", 
                        $discrepancia['fecha_pago'], 
                        $cliente_lote_id, 
                        $discrepancia['numero_cuota']
                    );
                    $stmt_update->execute();
                    $stmt_update->close();
                }
            }
            
            $stmt->close();
            
        } catch (Exception $e) {
            error_log("Error verificando discrepancias: " . $e->getMessage());
        }
        
        $conn->close();
    }
    
    return $resultados;
}

// ⚠️ ENDPOINT DE DEBUG MEJORADO
if (isset($_POST['debug_discrepancias']) && isset($_SESSION['cliente_logueado'])) {
    $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
    $proyecto_key = $_SESSION['proyecto_actual'];
    
    $discrepancias = verificarYCorregirDiscrepancias($cliente_lote_id, $proyecto_key, $proyectos);
    $cronograma = obtenerCronogramaPagos($cliente_lote_id, $proyecto_key, $proyectos);
    
    header('Content-Type: application/json');
    echo json_encode([
        'cliente_lote_id' => $cliente_lote_id,
        'discrepancias_encontradas' => count($discrepancias),
        'discrepancias_detalle' => $discrepancias,
        'cronograma_actualizado' => $cronograma['success'],
        'sync_info' => $cronograma['sync_info'] ?? null
    ]);
    exit;
}

// ⚠️ ENDPOINT MEJORADO: Forzar sincronización completa
if (isset($_POST['forzar_sincronizacion_completa']) && isset($_SESSION['cliente_logueado'])) {
    try {
        $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
        $proyecto_key = $_SESSION['proyecto_actual'];
        
        // Paso 1: Verificar y corregir discrepancias
        $discrepancias = verificarYCorregirDiscrepancias($cliente_lote_id, $proyecto_key, $proyectos);
        
        // Paso 2: Sincronización completa
        $sync_result = sincronizarCuotasPagadas($cliente_lote_id, $proyecto_key, $proyectos);
        
        // Paso 3: Obtener cronograma actualizado
        $cronograma = obtenerCronogramaPagos($cliente_lote_id, $proyecto_key, $proyectos);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'discrepancias_corregidas' => count($discrepancias),
            'sync_result' => $sync_result,
            'cronograma' => $cronograma,
            'mensaje' => 'Sincronización completa realizada correctamente'
        ]);
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}
// NUEVO ENDPOINT: Sincronizar comprobantes aprobados
if (isset($_POST['accion']) && $_POST['accion'] === 'sincronizar_comprobantes_aprobados') {
    header('Content-Type: application/json');
    
    try {
        if (!isset($_SESSION['cliente_logueado']['cliente_lote_id'])) {
            throw new Exception('No hay cliente logueado');
        }
        
        $cliente_lote_id = $_SESSION['cliente_logueado']['cliente_lote_id'];
        $proyecto_key = $_SESSION['proyecto_actual'];
        $config = $proyectos[$proyecto_key];
        $conn = conectarBD($config);
        
        if (!$conn) throw new Exception('Error de conexión a BD');
        
        $stmt = $conn->prepare("
            SELECT numero_cuota, monto, fecha_subida
            FROM comprobantes_pago 
            WHERE cliente_lote_id = ? AND estado = 'aprobado'
        ");
        
        $stmt->bind_param("i", $cliente_lote_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $cuotas_actualizadas = 0;
        
        while ($comprobante = $result->fetch_assoc()) {
            $numero_cuota = $comprobante['numero_cuota'];
            
            $stmt_update = $conn->prepare("
                UPDATE cronograma_pagos 
                SET estado = 'pagado', pagado = 1, fecha_pago_real = ?,
                    mostrar_en_cronograma = 0, tipo_pago = 'comprobante_aprobado'
                WHERE cliente_lote_id = ? AND numero_cuota = ?
            ");
            
            $stmt_update->bind_param("sii", $comprobante['fecha_subida'], $cliente_lote_id, $numero_cuota);
            
            if ($stmt_update->execute() && $stmt_update->affected_rows > 0) {
                $cuotas_actualizadas++;
            }
            $stmt_update->close();
        }
        
        $stmt->close();
        $conn->close();
        
        echo json_encode([
            'success' => true,
            'cuotas_actualizadas' => $cuotas_actualizadas
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'mensaje' => $e->getMessage()]);
    }
    exit;
}
// FUNCIÓN CORREGIDA: Procesar simulación de adelanto
if (isset($_POST['simular_adelanto']) && isset($_SESSION['cliente_logueado'])) {
    $monto_simulacion = floatval($_POST['monto_adelanto']);
    $simulacion = simularPagoAdelantado(
        $_SESSION['cliente_logueado']['cliente_lote_id'], 
        $_SESSION['proyecto_actual'], 
        $proyectos, 
        $monto_simulacion
    );
    
    // Devolver como JSON para AJAX
    header('Content-Type: application/json');
    echo json_encode($simulacion);
    exit;
}

// Procesar login del cliente - CORREGIDA
if (isset($_POST['login_cliente'])) {
    $dni_busqueda = trim($_POST['dni_cliente']);
    
    if (empty($dni_busqueda)) {
        $error = "Por favor ingrese su DNI.";
    } else {
        $clientes = buscarClientePorDNI($dni_busqueda, $proyectos);
        
        if (empty($clientes)) {
            $error = "No se encontró ningún cliente con el DNI: " . $dni_busqueda;
        } else {
            // Si hay múltiples lotes, mostrar selector
            if (count($clientes) > 1) {
                $_SESSION['clientes_multiples'] = $clientes;
                $_SESSION['dni_busqueda'] = $dni_busqueda;
            } else {
                // Solo un lote, acceder directamente
                $cliente = $clientes[0];
                $cliente['cliente_lote_id'] = $cliente['id']; // Asegurar que cliente_lote_id esté disponible
                $_SESSION['cliente_logueado'] = $cliente;
                $_SESSION['proyecto_actual'] = $cliente['proyecto_key'];
                $mostrar_dashboard = true;
            }
        }
    }
}

// Procesar selección de lote específico - CORREGIDA
if (isset($_POST['seleccionar_lote_cliente'])) {
    $cliente_seleccionado = intval($_POST['cliente_seleccionado']);
    
    if (isset($_SESSION['clientes_multiples'][$cliente_seleccionado])) {
        $cliente = $_SESSION['clientes_multiples'][$cliente_seleccionado];
        $cliente['cliente_lote_id'] = $cliente['id']; // Asegurar que cliente_lote_id esté disponible
        $_SESSION['cliente_logueado'] = $cliente;
        $_SESSION['proyecto_actual'] = $cliente['proyecto_key'];
        unset($_SESSION['clientes_multiples']);
        $mostrar_dashboard = true;
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Verificar si hay cliente logueado - CORREGIDA
if (isset($_SESSION['cliente_logueado'])) {
    $cliente_logueado = $_SESSION['cliente_logueado'];
    $proyecto_actual = $_SESSION['proyecto_actual'];
    
    // Asegurar que cliente_lote_id esté disponible
    if (!isset($cliente_logueado['cliente_lote_id']) && isset($cliente_logueado['id'])) {
        $cliente_logueado['cliente_lote_id'] = $cliente_logueado['id'];
        $_SESSION['cliente_logueado'] = $cliente_logueado;
    }
    
    $mostrar_dashboard = true;
}
if (isset($_POST['debug_session'])) {
    header('Content-Type: application/json');
    
    $debug_info = [
        'session_cliente' => $_SESSION['cliente_logueado'] ?? null,
        'proyecto_actual' => $_SESSION['proyecto_actual'] ?? null,
        'cliente_lote_id' => $_SESSION['cliente_logueado']['cliente_lote_id'] ?? null,
        'session_keys' => array_keys($_SESSION),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($debug_info);
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Clientes - Consulta de Pagos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
 body {
            background: 
                        url('leoncliente.png') center/cover fixed;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
          .login-card {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
        }
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .status-badge {
            font-size: 0.9em;
            padding: 0.5rem 1rem;
            border-radius: 20px;
        }
        
        .status-pagado { background-color: #28a745; color: white; }
        .status-financiado { background-color: #007bff; color: white; }
        .status-reservado { background-color: #ffc107; color: black; }
        .status-vencido { background-color: #dc3545; color: white; }
        
        .payment-card {
            border-left: 4px solid #007bff;
            margin-bottom: 1rem;
        }
        
        .payment-card.vencido {
            border-left-color: #dc3545;
            background-color: #fff5f5;
        }
        
        .payment-card.pagado {
            border-left-color: #28a745;
            background-color: #f8fff8;
        }
        
        .info-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .info-card:hover {
            transform: translateY(-5px);
        }
        
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
          .btn-custom {
            border-radius: 25px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* ESTILOS PARA NOTIFICACIONES */
        .notification-bell {
            position: relative;
            cursor: pointer;
        }
        
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7em;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .notification-dropdown {
            max-height: 400px;
            overflow-y: auto;
            width: 350px;
        }
        
        .notification-item {
            border-left: 4px solid #007bff;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .notification-item.urgencia-critica {
            border-left-color: #dc3545;
            background-color: #fff5f5;
        }
        
        .notification-item.urgencia-alta {
            border-left-color: #ffc107;
            background-color: #fffdf5;
        }
        
        .notification-item.urgencia-media {
            border-left-color: #28a745;
            background-color: #f8fff8;
        }

        /* ESTILOS PARA CALCULADORA */
        .calculator-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        
        .simulation-result {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .savings-highlight {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            margin: 1rem 0;
        }
        
        .range-slider {
            width: 100%;
            margin: 1rem 0;
        }
        
        .amount-display {
            font-size: 1.5rem;
            font-weight: bold;
            color: #007bff;
            text-align: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 1rem 0;
        }

        /* ESTILOS ADICIONALES PARA FONDO */
       .overlay-pattern {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                        radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                        radial-gradient(circle at 40% 40%, rgba(120, 219, 226, 0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: -1;
        }

        /* DASHBOARD OCULTO INICIALMENTE */
        .dashboard-content {
            display: none;
        }

        /* ANIMACIONES */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ESTILOS PARA CONTENIDO ADICIONAL */
        .resumen-financiero-detallado {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }

        .estadisticas-pago {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .cronograma-visual {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .simulador-pagos {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .recomendaciones-personalizadas {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .historial-detallado {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .dashboard-header {
                text-align: center !important;
            }
             .login-card {
                margin: 20px;
            }
            .notification-dropdown {
                width: 300px;
            }
        }
        .yape-button {
    background: linear-gradient(135deg, #722F91 0%, #A855F7 100%);
    border: none;
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: bold;
    transition: all 0.3s ease;
}

.yape-button:hover {
    background: linear-gradient(135deg, #5B1F7A 0%, #9333EA 100%);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(114, 47, 145, 0.3);
}

.payment-modal .modal-content {
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.payment-modal .modal-header {
    background: linear-gradient(135deg, #722F91 0%, #A855F7 100%);
    color: white;
    border-radius: 15px 15px 0 0;
}

.qr-container {
    text-align: center;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    margin: 20px 0;
}

.qr-code {
    max-width: 200px;
    height: auto;
    border: 3px solid #722F91;
    border-radius: 10px;
}

.account-info {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    margin: 10px 0;
}

.account-info h6 {
    color: #722F91;
    margin-bottom: 10px;
}

.account-number {
    font-family: 'Courier New', monospace;
    font-size: 16px;
    font-weight: bold;
    color: #333;
    letter-spacing: 1px;
}

.copy-button {
    background: #722F91;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 12px;
    margin-left: 10px;
}

.copy-button:hover {
    background: #5B1F7A;
}

.upload-area {
    border: 2px dashed #722F91;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    margin: 20px 0;
    background: #f8f9fa;
    transition: all 0.3s ease;
    cursor: pointer;
}

.upload-area:hover {
    border-color: #A855F7;
    background: #f3f0ff;
}

.upload-icon {
    font-size: 48px;
    color: #722F91;
    margin-bottom: 15px;
}

.preview-container {
    margin-top: 15px;
}

.preview-image {
    max-width: 100%;
    max-height: 300px;
    border-radius: 8px;
    border: 1px solid #dee2e6;
}

.submit-voucher {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: bold;
    transition: all 0.3s ease;
}

.submit-voucher:hover {
    background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
    transform: translateY(-2px);
}
/* Estilos para el botón de Yape */
.btn-yape {
    background: #722F9E;
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 25px;
    font-size: 12px;
    transition: all 0.3s ease;
}

.btn-yape:hover {
    background: #5d2577;
    color: white;
    transform: translateY(-2px);
}

/* Estilos para el modal de Yape */
.modal-yape .modal-content {
    border-radius: 15px;
    overflow: hidden;
}

.modal-yape .modal-header {
    background: linear-gradient(135deg, #722F9E, #9B59B6);
    color: white;
    border: none;
}

.qr-container {
    text-align: center;
    padding: 20px;
}

.qr-placeholder {
    width: 250px;
    height: 250px;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    border-radius: 10px;
}

.cuenta-info {
    background: #f1f3f4;
    padding: 15px;
    border-radius: 8px;
    margin: 10px 0;
}

/* Estilos para subida de archivos */
.file-upload-area {
    border: 2px dashed #dee2e6;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    background: #f8f9fa;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-upload-area:hover {
    border-color: #722F9E;
    background: #f0f0f0;
}

.file-upload-area.drag-over {
    border-color: #722F9E;
    background: #f0f0f0;
}

.uploaded-files {
    margin-top: 15px;
}

.file-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    margin-bottom: 10px;
}

.file-preview {
    max-width: 50px;
    max-height: 50px;
    border-radius: 5px;
}

/* Métodos de pago */
.payment-methods {
    display: flex;
    gap: 10px;
    justify-content: center;
    margin-top: 15px;
}

.payment-method {
    padding: 10px 20px;
    border-radius: 25px;
    border: 2px solid #dee2e6;
    background: white;
    cursor: pointer;
    transition: all 0.3s ease;
}

.payment-method.active {
    border-color: #722F9E;
    background: #722F9E;
    color: white;
}

.payment-method:hover {
    border-color: #722F9E;
}
.modal-yape {
    --bs-modal-bg: #1a1a2e;
    --bs-modal-color: #fff;
}

.modal-yape .modal-content {
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.modal-yape .modal-header {
    border-bottom: 1px solid #333;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 15px 15px 0 0;
}

.modal-yape .modal-title {
    color: #fff;
    font-weight: 600;
}

.btn-close-white {
    filter: invert(1) grayscale(100%) brightness(200%);
}

.qr-container {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 15px;
    padding: 20px;
    text-align: center;
    border: 2px solid #444;
    margin-bottom: 20px;
}

.qr-display {
    min-height: 200px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: white;
    border-radius: 10px;
    margin-bottom: 15px;
}

.payment-methods {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.payment-method {
    flex: 1;
    padding: 10px;
    border: 2px solid #444;
    border-radius: 10px;
    cursor: pointer;
    text-align: center;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.05);
    color: #fff;
}

.payment-method.active {
    border-color: #722f8e;
    background: rgba(114, 47, 142, 0.2);
    color: #722f8e;
}

.cuenta-info {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 20px;
    color: #fff;
}

.cuenta-info h6 {
    color: #722f8e;
    margin-bottom: 15px;
}

.file-upload-area {
    border: 2px dashed #6c757d;
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.05);
    margin-bottom: 15px;
}

.file-upload-area:hover {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.1);
}

.file-upload-area.drag-over {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.2);
}

.file-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 8px;
    margin-bottom: 10px;
}

.btn-yape {
    background: linear-gradient(45deg, #722f8e, #a855f7);
    color: white;
    border: none;
    border-radius: 25px;
    padding: 8px 20px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-yape:hover {
    background: linear-gradient(45deg, #5a1a6b, #8b3dd9);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(114, 47, 142, 0.3);
    color: white;
    /* Estilos para el cronograma mejorado */
.cronograma-timeline {
    max-width: 100%;
}

.timeline-item {
    position: relative;
    transition: all 0.3s ease;
}

.timeline-item:hover {
    transform: translateY(-2px);
}

/* Estilos específicos para cada estado */
.timeline-item.pagado .card {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-left: 4px solid #28a745 !important;
}

.timeline-item.pagado-historico .card {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border-left: 4px solid #2196f3 !important;
}

.timeline-item.proxima .card {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-left: 4px solid #ffc107 !important;
    box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3) !important;
}

.timeline-item.vencida .card {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    border-left: 4px solid #dc3545 !important;
    animation: pulseRed 2s infinite;
}

.timeline-item.pendiente .card {
    background: #ffffff;
    border-left: 4px solid #6c757d !important;
}

/* Animación para cuotas vencidas */
@keyframes pulseRed {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

/* Badges mejorados */
.badge {
    font-size: 0.75em;
    font-weight: 600;
    padding: 0.4em 0.8em;
    border-radius: 0.5rem;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-info {
    background-color: #17a2b8 !important;
}

.bg-warning {
    background-color: #ffc107 !important;
    color: #212529 !important;
}

.bg-danger {
    background-color: #dc3545 !important;
}

.bg-secondary {
    background-color: #6c757d !important;
}

/* Iconos */
.timeline-item i {
    color: inherit;
}

.timeline-item.pagado i:first-child {
    color: #28a745;
}

.timeline-item.pagado-historico i:first-child {
    color: #17a2b8;
}

.timeline-item.proxima i:first-child {
    color: #ffc107;
}

.timeline-item.vencida i:first-child {
    color: #dc3545;
}

.timeline-item.pendiente i:first-child {
    color: #6c757d;
}

/* Botones */
.btn-sm {
    font-size: 0.8rem;
    padding: 0.375rem 0.75rem;
    border-radius: 0.25rem;
}

.btn-primary {
    background-color: #007bff;
    border-color: #007bff;
    transition: all 0.2s ease;
}

.btn-primary:hover {
    background-color: #0056b3;
    border-color: #0056b3;
    transform: translateY(-1px);
}

.btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

.btn-outline-secondary:hover {
    background-color: #6c757d;
    border-color: #6c757d;
    color: #fff;
}

.btn-outline-info {
    color: #17a2b8;
    border-color: #17a2b8;
}

.btn-outline-info:hover {
    background-color: #17a2b8;
    border-color: #17a2b8;
    color: #fff;
}

/* Cards de estadísticas */
.card {
    border-radius: 0.5rem;
    transition: all 0.3s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
}

.border-success {
    border-color: #28a745 !important;
}

.border-warning {
    border-color: #ffc107 !important;
}

.border-info {
    border-color: #17a2b8 !important;
}

/* Texto de confirmación de pago */
.text-success {
    color: #28a745 !important;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 768px) {
    .timeline-item .row > div {
        margin-bottom: 0.5rem;
    }
    
    .timeline-item .text-end {
        text-align: center !important;
    }
    
    .timeline-item .btn {
        width: 100%;
        margin-bottom: 0.25rem;
    }
}

/* Alertas */
.alert {
    border-radius: 0.5rem;
    border: none;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
}

.alert-warning {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    color: #856404;
}
@media (max-width: 992px) {
    .dashboard-header {
        padding: 1.5rem 1rem;
    }

    .info-card,
    .estadisticas-pago,
    .cronograma-visual,
    .simulador-pagos,
    .recomendaciones-personalizadas,
    .historial-detallado,
    .resumen-financiero-detallado {
        margin: 10px 0;
        padding: 15px;
    }

    .payment-methods {
        flex-direction: column;
        align-items: center;
    }

    .payment-method {
        width: 80%;
        margin-bottom: 10px;
    }

    .modal-yape .modal-content {
        padding: 10px;
    }

    .qr-container,
    .qr-display {
        padding: 10px;
    }

    .file-upload-area {
        padding: 20px;
    }

    .uploaded-files {
        font-size: 0.9rem;
    }

    .timeline-item .btn {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
}

@media (max-width: 576px) {
    .dashboard-header {
        font-size: 1.2rem;
        padding: 1rem;
    }

    .status-badge {
        font-size: 0.8em;
        padding: 0.4rem 0.8rem;
    }

    .amount-display {
        font-size: 1.2rem;
    }

    .btn-yape,
    .submit-voucher {
        font-size: 0.85rem;
        padding: 8px 16px;
    }

    .qr-placeholder {
        width: 200px;
        height: 200px;
    }

    .payment-methods {
        flex-direction: column;
        gap: 8px;
    }

    .payment-method {
        width: 100%;
    }

    .file-upload-area {
        padding: 15px;
    }

    .login-card {
        margin: 15px;
        padding: 10px;
    }

    .modal-yape .modal-content {
        padding: 5px;
    }
}

    </style>
    <?php if (isset($_SESSION['cliente_logueado']['cliente_lote_id'])): ?>
<script>
    window.clienteLoteId = <?php echo $_SESSION['cliente_logueado']['cliente_lote_id']; ?>;
    window.cliente_lote_id = <?php echo $_SESSION['cliente_logueado']['cliente_lote_id']; ?>;
    console.log('✅ Cliente Lote ID establecido:', <?php echo $_SESSION['cliente_logueado']['cliente_lote_id']; ?>);
</script>
<input type="hidden" id="cliente_lote_id" name="cliente_lote_id" 
       value="<?php echo $_SESSION['cliente_logueado']['cliente_lote_id']; ?>">
<?php endif; ?>
</head>
<body class="gradient-bg">
<div class="container py-5">
        <?php if (!$mostrar_dashboard): ?>
            <!-- FORMULARIO DE LOGIN -->
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="login-card p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-home fa-4x text-white mb-3"></i>
                            <h2 class="text-white mb-2">Portal de Clientes</h2>
                            <p class="text-light">Consulte el estado de sus pagos</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['clientes_multiples'])): ?>
                            <!-- SELECTOR DE LOTES MÚLTIPLES -->
                            <form method="post">
                                <div class="mb-4">
                                    <label class="form-label text-white">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        Seleccione su lote:
                                    </label>
                                    <select name="cliente_seleccionado" class="form-select" required>
                                        <option value="">-- Seleccione un lote --</option>
                                        <?php foreach ($_SESSION['clientes_multiples'] as $index => $cliente): ?>
                                            <option value="<?= $index ?>">
                                                <?= $cliente['proyecto'] ?> - 
                                                Mz. <?= $cliente['manzana'] ?> Lt. <?= $cliente['lote'] ?> 
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" name="seleccionar_lote_cliente" class="btn btn-light btn-custom w-100">
                                    <i class="fas fa-sign-in-alt"></i> Acceder
                                </button>
                            </form>
                        <?php else: ?>
                            <!-- FORMULARIO DE DNI -->
                            <form method="post">
                                <div class="mb-4">
                                    <label for="dni_cliente" class="form-label text-white">
                                        <i class="fas fa-id-card"></i> Número de DNI:
                                    </label>
                                    <input type="text" 
                                           id="dni_cliente" 
                                           name="dni_cliente" 
                                           class="form-control form-control-lg" 
                                           placeholder="Ingrese su DNI"
                                           maxlength="8"
                                           pattern="[0-9]{8}"
                                           required>
                                </div>
                                <button type="submit" name="login_cliente" class="btn btn-light btn-custom w-100">
                                    <i class="fas fa-search"></i> Buscar mis Pagos
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
        <?php else: ?>
            <!-- DASHBOARD DEL CLIENTE -->
            <?php 
            // Obtener notificaciones para el cliente logueado
            $notificaciones = obtenerNotificacionesVencimiento($cliente_logueado['dni'], $proyecto_actual, $proyectos);
            $total_notificaciones = count($notificaciones);
            ?>
            
            <div class="dashboard-header text-center">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1><i class="fas fa-user"></i> ¡Bienvenido!</h1>
                        <h3><?= $cliente_logueado['nombres'] . ' ' . $cliente_logueado['apellidos'] ?></h3>
                        <p class="mb-0">
                            <i class="fas fa-map-marker-alt"></i> 
                            <?= $cliente_logueado['proyecto'] ?> - 
                            Manzana <?= $cliente_logueado['manzana'] ?>, 
                            Lote <?= $cliente_logueado['lote'] ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <!-- NUEVA FUNCIONALIDAD: Campanita de notificaciones -->
                        <div class="d-inline-block me-3">
                            <div class="notification-bell" data-bs-toggle="dropdown">
                                <i class="fas fa-bell fa-2x text-white"></i>
                                <?php if ($total_notificaciones > 0): ?>
                                    <span class="notification-badge"><?= $total_notificaciones ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dropdown-menu notification-dropdown p-3">
                                <h6 class="dropdown-header">
                                    <i class="fas fa-bell"></i> Próximos Vencimientos
                                </h6>
                                <?php if (empty($notificaciones)): ?>
                                    <div class="text-center text-muted py-3">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p>¡No tienes pagos próximos a vencer!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($notificaciones as $notif): ?>
                                        <div class="notification-item urgencia-<?= $notif['urgencia'] ?> p-2 rounded mb-2">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <strong>Cuota #<?= $notif['numero_cuota'] ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?= date('d/m/Y', strtotime($notif['fecha_vencimiento'])) ?>
                                                    </small>
                                                    <br>
                                                    <span class="fw-bold">S/. <?= number_format($notif['monto'], 2) ?></span>
                                                </div>
                                                <div class="text-end">
                                                    <?php if ($notif['dias_restantes'] <= 1): ?>
                                                        <span class="badge bg-danger">¡HOY!</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning"><?= $notif['dias_restantes'] ?> días</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="text-center mt-2">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i> 
                                            Contacta a tu asesor para realizar el pago
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <a href="?logout=1" class="btn btn-outline-light btn-custom">
                            <i class="fas fa-sign-out-alt"></i> Salir
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- RESUMEN DEL CLIENTE -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="info-card p-4 text-center h-100">
                        <i class="fas fa-dollar-sign fa-3x text-primary mb-3"></i>
                        <h5>Precio Total</h5>
                        <h3 class="text-primary">S/. <?= number_format($cliente_logueado['precio_lote'], 2) ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-card p-4 text-center h-100">
                        <i class="fas fa-credit-card fa-3x text-success mb-3"></i>
                        <h5>Total Pagado</h5>
                        <h3 class="text-success">S/. <?= number_format($cliente_logueado['total_pagado'] ?? 0, 2) ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-card p-4 text-center h-100">
                        <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                        <h5>Saldo Pendiente</h5>
                        <h3 class="text-warning">S/. <?= number_format($cliente_logueado['precio_restante'] ?? $cliente_logueado['precio_lote'], 2) ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-card p-4 text-center h-100">
                        <i class="fas fa-calendar-check fa-3x mb-3"></i>
                        <h5>Estado</h5>
                        <span class="status-badge status-<?= $cliente_logueado['estado'] ?>">
                            <?= ucfirst($cliente_logueado['estado']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- TABS DE INFORMACIÓN -->
            <div class="info-card p-0">
                <ul class="nav nav-tabs nav-justified" id="clienteTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="historial-tab" data-bs-toggle="tab" data-bs-target="#historial" type="button">
                            <i class="fas fa-history"></i> Historial de Pagos
                        </button>
                    </li>
                    <?php if ($cliente_logueado['estado'] == 'financiado'): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="cronograma-tab" data-bs-toggle="tab" data-bs-target="#cronograma" type="button">
                            <i class="fas fa-calendar-alt"></i> Cronograma
                        </button>
                    </li>
                    <!-- NUEVA FUNCIONALIDAD: Tab de Calculadora -->
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="calculadora-tab" data-bs-toggle="tab" data-bs-target="#calculadora" type="button">
                            <i class="fas fa-calculator"></i> Calculadora
                        </button>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contacto-tab" data-bs-toggle="tab" data-bs-target="#contacto" type="button">
                            <i class="fas fa-phone"></i> Contacto
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content p-4" id="clienteTabsContent">
                    <!-- HISTORIAL DE PAGOS -->
                    <div class="tab-pane fade show active" id="historial" role="tabpanel">
                        <?php
                        $historial = obtenerHistorialPagos($cliente_logueado['id'], $proyecto_actual, $proyectos);
                        if (empty($historial)):
                        ?>
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle"></i> 
                                No se encontraron pagos registrados para este lote.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Fecha de Pago</th>
                                            <th>Monto</th>
                                            <th>Estado</th>
                                            <th>Tipo</th>
                                            <th>Observaciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historial as $pago): ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($pago['fecha_pago'])) ?></td>
                                                <td class="fw-bold text-success">S/. <?= number_format($pago['monto'], 2) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= $pago['estado'] ?>">
                                                        <?= ucfirst($pago['estado']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($pago['es_pago_inicial']): ?>
                                                        <span class="badge bg-primary">Pago Inicial</span>
                                                    <?php elseif ($pago['es_reserva']): ?>
                                                        <span class="badge bg-warning">Reserva</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Cuota Regular</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $pago['notas'] ?: '-' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    
 <!-- CRONOGRAMA DE PAGOS -->
<?php if ($cliente_logueado['estado'] == 'financiado'): ?>
<div class="tab-pane fade" id="cronograma" role="tabpanel">
    <?php
    $cronograma = obtenerCronogramaPagos($cliente_logueado['dni'], $proyecto_actual, $proyectos);
    if (empty($cronograma)):
    ?>
        <div class="alert alert-warning text-center">
            <i class="fas fa-exclamation-triangle"></i> 
            No se ha generado cronograma de pagos para este cliente.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Cuota N°</th>
                        <th>Fecha Vencimiento</th>
                        <th>Monto</th>
                        <th>Estado</th>
                        <th>Opciones de Pago</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cronograma as $cuota): ?>
                        <tr class="<?= $cuota['vencida'] ? 'table-danger' : '' ?>">
                            <td class="fw-bold"><?= $cuota['numero_cuota'] ?></td>
                            <td>
                                <?= date('d/m/Y', strtotime($cuota['fecha_vencimiento'])) ?>
                                <?php if ($cuota['vencida']): ?>
                                    <span class="badge bg-danger ms-2">VENCIDA</span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold">S/. <?= number_format($cuota['monto'], 2) ?></td>
                            <td>
                                <span class="status-badge status-<?= $cuota['estado'] ?>">
                                    <?= ucfirst($cuota['estado']) ?>
                                </span>
                            </td>
                            <td>
                               
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>


           
                    <!-- NUEVA FUNCIONALIDAD: CALCULADORA DE PAGOS ADELANTADOS -->
                    <div class="tab-pane fade" id="calculadora" role="tabpanel">
                        <div class="calculator-card p-4">
                            <div class="row">
                                <div class="col-md-6">
                                    <h4 class="mb-4">
                                        <i class="fas fa-calculator text-primary"></i> 
                                        Simulador de Pago Adelantado
                                    </h4>
                                    
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">Monto a Adelantar:</label>
                                        <div class="amount-display" id="montoDisplay">
                                            S/. 0.00
                                        </div>
                                        <input type="range" 
                                               class="range-slider form-range" 
                                               id="montoSlider"
                                               min="100" 
                                               max="<?= $cliente_logueado['precio_restante'] ?? 50000 ?>" 
                                               step="100" 
                                               value="1000">
                                        <div class="d-flex justify-content-between text-muted small">
                                            <span>S/. 100</span>
                                            <span>S/. <?= number_format($cliente_logueado['precio_restante'] ?? 50000, 0) ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label fw-bold">O ingrese monto exacto:</label>
                                        <div class="input-group">
                                            <span class="input-group-text">S/.</span>
                                            <input type="number" 
                                                   class="form-control" 
                                                   id="montoExacto"
                                                   min="100" 
                                                   max="<?= $cliente_logueado['precio_restante'] ?? 50000 ?>" 
                                                   step="0.01"
                                                   placeholder="0.00">
                                        </div>
                                    </div>
                                    
                                    <button class="btn btn-primary btn-lg w-100" onclick="simularAdelanto()">
                                        <i class="fas fa-chart-line"></i> Simular Adelanto
                                    </button>
                                    
                                    <div class="alert alert-info mt-3">
                                        <i class="fas fa-lightbulb"></i>
                                        <strong>¿Sabías que...?</strong>
                                        <br>Realizar pagos adelantados te permite reducir el número total de cuotas y ahorrar en intereses.
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div id="resultadosSimulacion" style="display: none;">
                                        <h5 class="mb-3">
                                            <i class="fas fa-chart-bar text-success"></i> 
                                            Resultados de la Simulación
                                        </h5>
                                        
                                        <div class="simulation-result">
                                            <div class="savings-highlight">
                                                <i class="fas fa-piggy-bank fa-2x mb-2"></i>
                                                <h4 id="cuotasEliminadas">0 cuotas eliminadas</h4>
                                                <p class="mb-0">¡Terminarás de pagar antes!</p>
                                            </div>
                                            
                                            <div class="row text-center">
                                                <div class="col-6">
                                                    <div class="border-end">
                                                        <h6 class="text-muted">Cuotas Actuales</h6>
                                                        <h4 id="cuotasActuales" class="text-primary">0</h4>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <h6 class="text-muted">Cuotas Restantes</h6>
                                                    <h4 id="cuotasRestantes" class="text-success">0</h4>
                                                </div>
                                            </div>
                                            
                                            <hr>
                                            
                                            <div class="row text-center">
                                                <div class="col-6">
                                                    <div class="border-end">
                                                        <h6 class="text-muted">Total Actual</h6>
                                                        <h5 id="totalActual" class="text-primary">S/. 0</h5>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <h6 class="text-muted">Nuevo Total</h6>
                                                    <h5 id="nuevoTotal" class="text-success">S/. 0</h5>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-3 text-center">
                                            <button class="btn btn-success" onclick="contactarAsesor()">
                                                <i class="fas fa-phone"></i> Contactar Asesor para Adelanto
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div id="mensajeInicial" class="text-center text-muted py-5">
                                        <i class="fas fa-calculator fa-4x mb-3"></i>
                                        <h5>Simula tu Pago Adelantado</h5>
                                        <p>Ajusta el monto y descubre cuánto puedes ahorrar</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- INFORMACIÓN DE CONTACTO -->
                    <div class="tab-pane fade" id="contacto" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h5><i class="fas fa-building"></i> Información de la Empresa</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong><i class="fas fa-phone"></i> Teléfono:</strong><br>(01) 123-4567</p>
                                        <p><strong><i class="fas fa-envelope"></i> Email:</strong><br>ventas@inmobiliaria.com</p>
                                        <p><strong><i class="fas fa-map-marker-alt"></i> Dirección:</strong><br>Av. Principal 123, Lima</p>
                                        <p><strong><i class="fas fa-clock"></i> Horario de Atención:</strong><br>
                                           Lunes a Viernes: 9:00 AM - 6:00 PM<br>
                                           Sábados: 9:00 AM - 1:00 PM
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-success text-white">
                                        <h5><i class="fas fa-user-tie"></i> Su Asesor</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Nombre:</strong><br><?= $cliente_logueado['asesor'] ?? 'No asignado' ?></p>
                                        <p><strong><i class="fas fa-phone"></i> Teléfono Directo:</strong><br>987-654-321</p>
                                        <p><strong><i class="fas fa-envelope"></i> Email:</strong><br>asesor@inmobiliaria.com</p>
                                        <p><strong><i class="fas fa-whatsapp"></i> WhatsApp:</strong><br>
                                            <a href="https://wa.me/51987654321?text=Hola,%20soy%20<?= urlencode($cliente_logueado['nombres']) ?>%20y%20tengo%20una%20consulta%20sobre%20mi%20lote" 
                                               class="btn btn-success btn-sm" target="_blank">
                                                <i class="fab fa-whatsapp"></i> Chatear Ahora
                                            </a>
                                        </p>
                                        <hr>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle"></i>
                                            <strong>¿Tienes consultas?</strong><br>
                                            Contacta directamente a tu asesor para resolver cualquier duda sobre tus pagos.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                  <div class="resumen-financiero-detallado" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 8px 32px rgba(0,0,0,0.1);">
    <h3 style="margin-bottom: 20px; display: flex; align-items: center;">
        <i class="fas fa-chart-pie" style="margin-right: 10px;"></i>
        Resumen Financiero Detallado
    </h3>
    <div id="resumen-financiero-container">
        <!-- Contenido cargado dinámicamente -->
    </div>
</div>

<!-- 2. ESTADÍSTICAS DE PAGO -->
<div class="estadisticas-pago" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h4 style="color: #333; margin-bottom: 15px; display: flex; align-items: center;">
        <i class="fas fa-chart-line" style="margin-right: 10px; color: #4CAF50;"></i>
        Mis Estadísticas de Pago
    </h4>
    <div id="estadisticas-container" class="row">
        <!-- Contenido cargado dinámicamente -->
    </div>
</div>
<div class="row mb-4">
    <div class="col-12">
        <div class="lote-access-card" style="background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%); border-radius: 15px; padding: 25px; color: white; position: relative; overflow: hidden;">
            <!-- Efectos de fondo -->
            <div style="position: absolute; top: -20px; right: -20px; width: 100px; height: 100px; background: rgba(255,255,255,0.1); border-radius: 50%; opacity: 0.7;"></div>
            <div style="position: absolute; bottom: -30px; left: -30px; width: 120px; height: 120px; background: rgba(255,255,255,0.1); border-radius: 50%; opacity: 0.5;"></div>
            
            <div style="position: relative; z-index: 2;">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div style="flex: 1; min-width: 300px;">
                        <h3 style="margin-bottom: 10px; font-weight: bold;">
                            <i class="fas fa-map-marked-alt" style="margin-right: 15px;"></i>
                            Visualiza Tu Lote
                        </h3>
                        <p style="margin: 0 0 10px 0; font-size: 1.1em; opacity: 0.9;">
                            Ve el estado actual, ubicación exacta y detalles técnicos de tu propiedad
                        </p>
                        <span style="background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; font-size: 0.9em; display: inline-block;">
                            <i class="fas fa-home"></i> <?= $cliente_logueado['proyecto'] ?> - Mz. <?= $cliente_logueado['manzana'] ?> Lt. <?= $cliente_logueado['lote'] ?>
                        </span>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="visualizar_lote.php" class="btn btn-light btn-lg" style="padding: 15px 30px; border-radius: 50px; font-weight: bold; color: #2196F3; text-decoration: none; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: all 0.3s ease; white-space: nowrap;">
                            <i class="fas fa-eye" style="margin-right: 10px;"></i>
                            Ver Mi Lote
                        </a>
                        <button onclick="abrirLote3D()" class="btn btn-light btn-lg" style="padding: 15px 30px; border-radius: 50px; font-weight: bold; color: #9C27B0; text-decoration: none; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: all 0.3s ease; background: white; border: none; white-space: nowrap;">
                            <i class="fas fa-cube" style="margin-right: 10px;"></i>
                            Ver Lote 3D
                        </button>
                        <button onclick="abrirUbicacion()" class="btn btn-light btn-lg" style="padding: 15px 30px; border-radius: 50px; font-weight: bold; color: #4CAF50; text-decoration: none; box-shadow: 0 5px 15px rgba(0,0,0,0.2); transition: all 0.3s ease; background: white; border: none; white-space: nowrap;">
                            <i class="fas fa-map-marker-alt" style="margin-right: 10px;"></i>
                            Ver Ubicación
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- 3. CRONOGRAMA VISUAL INTERACTIVO -->
<div class="cronograma-visual" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h4 style="color: #333; margin-bottom: 15px; display: flex; align-items: center;">
        <i class="fas fa-calendar-alt" style="margin-right: 10px; color: #2196F3;"></i>
        Mi Cronograma de Simulacion de Pagos
    </h4>
    <div id="cronograma-visual-container">
        <!-- Timeline visual de pagos -->
        
    </div>
</div>

<!-- 4. SIMULADOR DE PAGOS ADELANTADOS MEJORADO -->
<div class="simulador-pagos" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h4 style="color: #333; margin-bottom: 15px; display: flex; align-items: center;">
        <i class="fas fa-calculator" style="margin-right: 10px; color: #FF9800;"></i>
        Simulador de Pagos Adelantados
    </h4>
    <div class="row">
        <div class="col-md-6">
            <label for="monto-simulacion">Monto a pagar por adelantado:</label>
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text">S/.</span>
                </div>
                <input type="number" id="monto-simulacion" class="form-control" min="0" step="0.01" placeholder="0.00">
                <div class="input-group-append">
                    <button class="btn btn-primary" onclick="simularPagoAdelantado()">
                        <i class="fas fa-play"></i> Simular
                    </button>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div id="resultado-simulacion" style="padding: 15px; background: #f8f9fa; border-radius: 8px; min-height: 60px;">
                <small class="text-muted">Ingresa un monto para ver tu ahorro potencial</small>
            </div>
        </div>
    </div>
</div>

<!-- 5. RECOMENDACIONES PERSONALIZADAS -->
<div class="recomendaciones-personalizadas" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h4 style="color: #333; margin-bottom: 15px; display: flex; align-items: center;">
        <i class="fas fa-lightbulb" style="margin-right: 10px; color: #FFC107;"></i>
        Recomendaciones Para Ti
    </h4>
    <div id="recomendaciones-container">
        <!-- Recomendaciones cargadas dinámicamente -->
    </div>
</div>

<!-- 6. HISTORIAL DE PAGOS DETALLADO -->
<div class="historial-detallado" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <h4 style="color: #333; margin-bottom: 15px; display: flex; align-items: center;">
        <i class="fas fa-history" style="margin-right: 10px; color: #6C757D;"></i>
        Historial Detallado de Pagos
    </h4>
    <div class="table-responsive">
        <table class="table table-hover" id="tabla-historial-detallado">
            <thead style="background: #f8f9fa;">
                <tr>
                    <th>Fecha</th>
                    <th>Monto</th>
                    <th>Estado</th>
                    <th>Tipo de Pago</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody id="historial-detallado-body">
                <!-- Contenido cargado dinámicamente -->
            </tbody>
        </table>
    </div>
</div>

<!-- 7. CERTIFICADO DE PAGOS -->
<!-- 7. DOCUMENTOS RELACIONADOS -->
<div class="documentos-relacionados" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 style="color: #333; margin: 0; display: flex; align-items: center;">
            <i class="fas fa-folder-open" style="margin-right: 10px; color: #667eea;"></i>
            Mis Documentos
        </h4>
        <a href="docclivilla.php?id=<?php echo $cliente_logueado['cliente_lote_id']; ?>&tipo=general" 
           class="btn btn-primary btn-sm" 
           target="_blank"
           style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 20px; padding: 8px 20px;">
            <i class="fas fa-upload"></i> Subir Documento
        </a>
    </div>
    
    <p class="text-muted mb-3">
        <i class="fas fa-info-circle"></i> Aquí puedes ver y descargar todos tus documentos relacionados con tu lote
    </p>
    
    <div id="lista-documentos-container">
        <div class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
            <p class="mt-2 text-muted">Cargando documentos...</p>
        </div>
    </div>
</div>
    </div>
            </div>
        <?php endif; ?>
      
    <!-- 1. PANEL DE RESUMEN FINANCIERO MEJORADO -->

    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh cada 5 minutos si está en el dashboard
        <?php if ($mostrar_dashboard): ?>
        setTimeout(function() {
            location.reload();
        }, 300000); // 5 minutos
        <?php endif; ?>
        
        // Validación de DNI
        document.getElementById('dni_cliente')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 8);
        });
        
        // NUEVA FUNCIONALIDAD: Simulador de Adelanto
        let montoSlider = document.getElementById('montoSlider');
        let montoDisplay = document.getElementById('montoDisplay');
        let montoExacto = document.getElementById('montoExacto');
        
        // Actualizar display cuando se mueve el slider
        if (montoSlider) {
            montoSlider.addEventListener('input', function() {
                let valor = parseFloat(this.value);
                montoDisplay.textContent = 'S/. ' + valor.toLocaleString('es-PE', {minimumFractionDigits: 2});
                montoExacto.value = valor;
            });
        }
        
        // Actualizar slider cuando se ingresa monto exacto
        if (montoExacto) {
            montoExacto.addEventListener('input', function() {
                let valor = parseFloat(this.value) || 0;
                let max = parseFloat(montoSlider.max);
                
                if (valor > max) valor = max;
                if (valor < 100) valor = 100;
                
                montoSlider.value = valor;
                montoDisplay.textContent = 'S/. ' + valor.toLocaleString('es-PE', {minimumFractionDigits: 2});
            });
        }
        
        // Función para simular adelanto
        function simularAdelanto() {
            let monto = parseFloat(montoExacto.value) || parseFloat(montoSlider.value);
            
            if (monto < 100) {
                alert('El monto mínimo para simular es S/. 100');
                return;
            }
            
            // Mostrar loading
            document.getElementById('mensajeInicial').style.display = 'none';
            document.getElementById('resultadosSimulacion').innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Calculando...</div>';
            document.getElementById('resultadosSimulacion').style.display = 'block';
            
            // Simular llamada AJAX
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'simular_adelanto=1&monto_adelanto=' + monto
            })
            .then(response => response.json())
            .then(data => {
                mostrarResultadosSimulacion(data, monto);
            })
            .catch(error => {
                console.error('Error:', error);
                // Simulación local como fallback
                simularAdelantoLocal(monto);
            });
        }
        
        // Simulación local (fallback)
        function simularAdelantoLocal(monto) {
            // Datos simulados para demostración
            let cuotaPromedio = 800; // Estimación
            let cuotasEliminadas = Math.floor(monto / cuotaPromedio);
            let cuotasActuales = 24; // Estimación
            let cuotasRestantes = Math.max(0, cuotasActuales - cuotasEliminadas);
            
            let simulacion = {
                cuotas_eliminadas: cuotasEliminadas,
                cronograma_actual: Array(cuotasActuales).fill({monto: cuotaPromedio}),
                cronograma_simulado: Array(cuotasRestantes).fill({monto: cuotaPromedio}),
                nuevo_total: cuotasRestantes * cuotaPromedio
            };
            
            mostrarResultadosSimulacion(simulacion, monto);
        }
        
        // Mostrar resultados de la simulación
        function mostrarResultadosSimulacion(data, monto) {
            let cuotasActuales = data.cronograma_actual?.length || 0;
            let cuotasRestantes = data.cronograma_simulado?.length || 0;
            let cuotasEliminadas = data.cuotas_eliminadas || 0;
            let totalActual = cuotasActuales * 800; // Estimación
            let nuevoTotal = data.nuevo_total || (cuotasRestantes * 800);
            
            let html = `
                <h5 class="mb-3">
                    <i class="fas fa-chart-bar text-success"></i> 
                    Resultados de la Simulación
                </h5>
                
                <div class="simulation-result">
                    <div class="savings-highlight">
                        <i class="fas fa-piggy-bank fa-2x mb-2"></i>
                        <h4>${cuotasEliminadas} cuotas eliminadas</h4>
                        <p class="mb-0">¡Terminarás de pagar antes!</p>
                    </div>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="border-end">
                                <h6 class="text-muted">Cuotas Actuales</h6>
                                <h4 class="text-primary">${cuotasActuales}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Cuotas Restantes</h6>
                            <h4 class="text-success">${cuotasRestantes}</h4>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="border-end">
                                <h6 class="text-muted">Total Actual</h6>
                                <h5 class="text-primary">S/. ${totalActual.toLocaleString('es-PE')}</h5>
                            </div>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Nuevo Total</h6>
                            <h5 class="text-success">S/. ${nuevoTotal.toLocaleString('es-PE')}</h5>
                        </div>
                    </div>
                    
                    <div class="alert alert-success mt-3">
                        <i class="fas fa-money-bill-wave"></i>
                        <strong>Ahorro estimado:</strong> S/. ${(totalActual - nuevoTotal).toLocaleString('es-PE')}
                    </div>
                </div>
                
                <div class="mt-3 text-center">
                    <button class="btn btn-success" onclick="contactarAsesor()">
                        <i class="fas fa-phone"></i> Contactar Asesor para Adelanto
                    </button>
                </div>
            `;
            
            document.getElementById('resultadosSimulacion').innerHTML = html;
        }
        
        // Función para contactar asesor
        function contactarAsesor() {
            let monto = parseFloat(montoExacto.value) || parseFloat(montoSlider.value);
            let mensaje = `Hola, me interesa realizar un pago adelantado de S/. ${monto.toLocaleString('es-PE')} para mi lote. ¿Me puede ayudar con el proceso?`;
            let url = `https://wa.me/51987654321?text=${encodeURIComponent(mensaje)}`;
            window.open(url, '_blank');
        }
        
        // NUEVA FUNCIONALIDAD: Auto-actualización de notificaciones
        function actualizarNotificaciones() {
            // Esta función se puede expandir para hacer llamadas AJAX periódicas
            // y actualizar el contador de notificaciones en tiempo real
        }
        
        // Actualizar notificaciones cada 2 minutos
        <?php if ($mostrar_dashboard): ?>
        setInterval(actualizarNotificaciones, 120000);
        <?php endif; ?>
        
        // Inicializar valores del simulador
        if (montoSlider && montoDisplay) {
            montoDisplay.textContent = 'S/. ' + parseFloat(montoSlider.value).toLocaleString('es-PE', {minimumFractionDigits: 2});
            if (montoExacto) montoExacto.value = montoSlider.value;
        }
        
        // Efecto de aparición suave para las notificaciones
        document.addEventListener('DOMContentLoaded', function() {
            const notifications = document.querySelectorAll('.notification-item');
            notifications.forEach((item, index) => {
                setTimeout(() => {
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(-20px)';
                    item.style.transition = 'all 0.3s ease';
                    setTimeout(() => {
                        item.style.opacity = '1';
                        item.style.transform = 'translateX(0)';
                    }, 100);
                }, index * 100);
            });
        });
        // Cargar resumen financiero al iniciar



function obtenerClienteIdLote() {
    return new Promise((resolve, reject) => {
        fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'obtener_cliente_lote_id=1'
        })
        .then(response => response.json())
        .then(data => {
            console.log('Respuesta obtener_cliente_lote_id:', data);
            if (data.success) {
                resolve(data.cliente_lote_id);
            } else {
                reject(new Error(data.mensaje || 'Error obteniendo cliente_lote_id'));
            }
        })
        .catch(error => {
            console.error('Error en obtenerClienteIdLote:', error);
            reject(error);
        });
    });
}

// CORRECCIÓN 2: Función debug para verificar sesión
function debugSession() {
    console.log('🔍 Iniciando debug de sesión...');
    fetch('', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'debug_session=1'
    })
    .then(response => response.json())
    .then(data => {
        console.log('🔍 DEBUG SESSION:', data);
        
        // Verificar que tenemos cliente_lote_id
        if (!data.cliente_lote_id) {
            console.error('❌ No se encontró cliente_lote_id en sesión');
        } else {
            console.log('✅ Cliente Lote ID encontrado:', data.cliente_lote_id);
        }
    })
    .catch(error => {
        console.error('❌ Error en debug session:', error);
    });
}

// CORRECCIÓN 3: Función genérica para cargar información
async function cargarInformacionCliente(tipoInfo, containerId, renderFunction) {
    console.log(`🔄 Cargando información: ${tipoInfo}`);
    
    try {
        const response = await fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `obtener_info_cliente=1&tipo_info=${tipoInfo}`
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log(`✅ Datos ${tipoInfo} recibidos:`, data);
        
        // Verificar si la respuesta indica éxito
        if (data.success === false) {
            throw new Error(data.error || data.mensaje || 'Error en la respuesta del servidor');
        }
        
        const container = document.getElementById(containerId);
        if (!container) {
            throw new Error(`No se encontró el contenedor: ${containerId}`);
        }
        
        if (renderFunction) {
            renderFunction(container, data);
        }
        
    } catch (error) {
        console.error(`❌ Error al cargar ${tipoInfo}:`, error);
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Error al cargar ${tipoInfo}: ${error.message}
                    <br><small>Por favor, recarga la página.</small>
                </div>
            `;
        }
    }
}

// CORRECCIÓN 4: Función para renderizar resumen financiero
function renderResumenFinanciero(container, data) {
    container.innerHTML = `
        <div class="row">
            <div class="col-md-3 text-center">
                <div style="font-size: 2.5em; font-weight: bold;">${data.porcentaje_pagado || 0}%</div>
                <div style="opacity: 0.8;">Completado</div>
            </div>
            <div class="col-md-3 text-center">
                <div style="font-size: 1.5em; font-weight: bold;">S/. ${parseFloat(data.total_pagado || 0).toLocaleString()}</div>
                <div style="opacity: 0.8;">Total Pagado</div>
            </div>
            <div class="col-md-3 text-center">
                <div style="font-size: 1.5em; font-weight: bold;">S/. ${parseFloat(data.precio_restante || 0).toLocaleString()}</div>
                <div style="opacity: 0.8;">Por Pagar</div>
            </div>
            <div class="col-md-3 text-center">
                <div style="font-size: 1.5em; font-weight: bold;">${data.numero_pagos_realizados || 0}</div>
                <div style="opacity: 0.8;">Pagos Realizados</div>
            </div>
        </div>
        <div class="progress" style="height: 10px; margin-top: 20px; background: rgba(255,255,255,0.3);">
            <div class="progress-bar" style="width: ${data.porcentaje_pagado || 0}%; background: rgba(255,255,255,0.8);"></div>
        </div>
    `;
}

// CORRECCIÓN 5: Función para renderizar estadísticas
function renderEstadisticas(container, data) {
    container.innerHTML = `
        <div class="col-md-3">
            <div class="card h-100 text-center" style="border: none; background: #E3F2FD;">
                <div class="card-body">
                    <h5 class="card-title" style="color: #1976D2;">Promedio Mensual</h5>
                    <h3 style="color: #1976D2;">S/. ${parseFloat(data.promedio_mensual || 0).toLocaleString()}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center" style="border: none; background: #E8F5E8;">
                <div class="card-body">
                    <h5 class="card-title" style="color: #388E3C;">Pago Más Alto</h5>
                    <h3 style="color: #388E3C;">S/. ${parseFloat(data.pago_mas_alto || 0).toLocaleString()}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center" style="border: none; background: #FFF3E0;">
                <div class="card-body">
                    <h5 class="card-title" style="color: #F57C00;">Meses Activos</h5>
                    <h3 style="color: #F57C00;">${data.meses_activos || 0}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card h-100 text-center" style="border: none; background: #F3E5F5;">
                <div class="card-body">
                    <h5 class="card-title" style="color: #7B1FA2;">Tendencia</h5>
                    <h3 style="color: #7B1FA2;">${data.tendencia_pagos ? data.tendencia_pagos.charAt(0).toUpperCase() + data.tendencia_pagos.slice(1) : 'N/A'}</h3>
                </div>
            </div>
        </div>
    `;
}

function renderCronograma(container, data) {
    console.log('🎨 Renderizando cronograma con datos:', data);
    
    let html = '<div class="cronograma-timeline">';
    
    // Verificar estructura de datos
    if (!data || (!data.cronograma_visible && !data.cronograma_restante && !data.data)) {
        console.error('❌ Estructura de datos de cronograma incorrecta:', data);
        html += `
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                No se encontraron datos del cronograma.
                <button class="btn btn-sm btn-primary ms-2" onclick="forzarSincronizacionCompleta()">
                    <i class="fas fa-sync-alt"></i> Sincronizar Completo
                </button>
            </div>
        `;
        html += '</div>';
        container.innerHTML = html;
        return;
    }
    
    // Normalizar datos
    const cronogramaData = data.data || data;
    const cronogramaVisible = cronogramaData.cronograma_visible || cronogramaData.cronograma_restante || [];
    const fechaLimite = cronogramaData.fecha_limite_sistema || '2025-07-01';
    
    // ⚠️ BOTONES DE CONTROL MEJORADOS
    html += `
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Cronograma de Pagos</h5>
            <div class="btn-group" role="group">
                <button class="btn btn-outline-primary btn-sm" onclick="forzarActualizacionCronograma()">
                    <i class="fas fa-sync-alt me-1"></i>
                    Actualizar
                </button>
                <button class="btn btn-outline-warning btn-sm" onclick="debugDiscrepancias()">
                    <i class="fas fa-bug me-1"></i>
                    Debug
                </button>
                <button class="btn btn-outline-success btn-sm" onclick="forzarSincronizacionCompleta()">
                    <i class="fas fa-cogs me-1"></i>
                    Sincronizar Todo
                </button>
            </div>
        </div>
    `;
    
    // Mostrar información de sincronización si existe
    if (cronogramaData.sync_info) {
        const syncInfo = cronogramaData.sync_info;
        html += `
            <div class="alert alert-info mb-3">
                <div class="row">
                    <div class="col-md-8">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Última sincronización:</strong> 
                        ${syncInfo.directas || 0} cuotas directas, 
                        ${syncInfo.proximidad || 0} por proximidad, 
                        ${syncInfo.historicas || 0} históricas
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted">
                            Total: ${syncInfo.actualizadas || 0} cuotas actualizadas
                        </small>
                    </div>
                </div>
            </div>
        `;
    }
    
    // Mostrar información sobre cuotas históricas
    if (cronogramaData.cuotas_historicas > 0) {
        html += `
            <div class="alert alert-info mb-3">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <i class="fas fa-history me-2"></i>
                        <strong>Cuotas históricas procesadas:</strong> ${cronogramaData.cuotas_historicas} cuotas 
                        anteriores al ${new Date(fechaLimite).toLocaleDateString('es-PE')} 
                        han sido marcadas como pagadas automáticamente.
                    </div>
                    <div class="col-md-4 text-end">
                        <small class="text-muted">
                            Monto histórico: S/. ${parseFloat(cronogramaData.total_monto_historico || 0).toLocaleString('es-PE', {minimumFractionDigits: 2})}
                        </small>
                    </div>
                </div>
            </div>
        `;
    }
    
    if (cronogramaVisible && cronogramaVisible.length > 0) {
        html += '<div class="timeline">';
        
        // ⚠️ LÓGICA MEJORADA: Separar cuotas por estado REAL calculado por PHP
        const cuotasPorEstado = {
            vencidas: [],
            proximas: [],
            pendientes: [],
            pagadas: []
        };
        
        const hoy = new Date();
        
        // FILTRAR cuotas pagadas con comprobante
const cronogramaFiltrado = cronogramaVisible.filter(cuota => {
    if (cuota.mostrar_en_cronograma === 0 || cuota.mostrar_en_cronograma === '0') return false;
    if (cuota.estado_real === 'pagado' && cuota.tipo_pago === 'comprobante_aprobado') return false;
    return true;
});

cronogramaFiltrado.forEach((cuota, index) => {
    const fechaVencimiento = new Date(cuota.fecha_vencimiento);
            const fechaLimiteDate = new Date(fechaLimite);
            
            // ⚠️ USAR DIRECTAMENTE EL ESTADO CALCULADO POR PHP
            const estadoReal = cuota.estado_real || 'pendiente';
            const estaPagado = cuota.pagado == 1 || cuota.pagado === '1' || 
                              estadoReal === 'pagado' || estadoReal === 'pagado_historico';
            
            // Clasificar según el estado real de PHP
            if (estaPagado) {
                cuotasPorEstado.pagadas.push({...cuota, originalIndex: index});
            } else if (estadoReal === 'vencida') {
                cuotasPorEstado.vencidas.push({...cuota, originalIndex: index});
            } else if (fechaVencimiento >= hoy) {
                const diasHastaVencimiento = Math.ceil((fechaVencimiento - hoy) / (1000 * 60 * 60 * 24));
                if (diasHastaVencimiento <= 30) {
                    cuotasPorEstado.proximas.push({...cuota, originalIndex: index});
                } else {
                    cuotasPorEstado.pendientes.push({...cuota, originalIndex: index});
                }
            } else {
                // Fallback: fecha pasada pero no clasificada
                cuotasPorEstado.vencidas.push({...cuota, originalIndex: index});
            }
        });
        
        // Ordenar cuotas: vencidas primero, luego próximas, pendientes y pagadas
        const ordenCuotas = [
            ...cuotasPorEstado.vencidas,
            ...cuotasPorEstado.proximas, 
            ...cuotasPorEstado.pendientes,
            ...cuotasPorEstado.pagadas
        ];
        
        // ⚠️ RENDERIZAR CUOTAS CON INFORMACIÓN DE DEBUG
        ordenCuotas.slice(0, 15).forEach((cuota) => {
            const fechaVencimiento = new Date(cuota.fecha_vencimiento);
            const hoy = new Date();
            
            // Usar estado real calculado por PHP
            let estadoReal = cuota.estado_real || 'pendiente';
            let estadoClase = '';
            let estadoTexto = '';
            let badgeClass = '';
            let iconoEstado = '';
            let mostrarBotones = false;
            
            switch (estadoReal) {
                case 'pagado':
                    estadoClase = 'pagado';
                    estadoTexto = 'Pagado ✓';
                    badgeClass = 'bg-success';
                    iconoEstado = 'fas fa-check-circle text-success';
                    mostrarBotones = false;
                    break;
                    
                case 'pagado_historico':
                    estadoClase = 'pagado-historico';
                    estadoTexto = 'Pagado (Histórico)';
                    badgeClass = 'bg-info';
                    iconoEstado = 'fas fa-history text-info';
                    mostrarBotones = false;
                    break;
                    
                case 'vencida':
                    estadoClase = 'vencida';
                    estadoTexto = 'Vencida ⚠️';
                    badgeClass = 'bg-danger';
                    iconoEstado = 'fas fa-exclamation-triangle text-danger';
                    mostrarBotones = true;
                    break;
                    
                default: // pendiente
                    const diasHastaVencimiento = Math.ceil((fechaVencimiento - hoy) / (1000 * 60 * 60 * 24));
                    if (diasHastaVencimiento <= 7) {
                        estadoClase = 'proxima';
                        estadoTexto = 'Próxima 🔔';
                        badgeClass = 'bg-warning text-dark';
                        iconoEstado = 'fas fa-bell text-warning';
                    } else {
                        estadoClase = 'pendiente';
                        estadoTexto = 'Pendiente';
                        badgeClass = 'bg-secondary';
                        iconoEstado = 'fas fa-clock text-secondary';
                    }
                    mostrarBotones = true;
                    break;
            }
            
            // ⚠️ INFORMACIÓN DE TIEMPO MEJORADA
            let textoTiempo = '';
            let textoDebug = '';
            
            if (estadoReal === 'pagado' && cuota.fecha_pago_efectiva) {
                const fechaPago = new Date(cuota.fecha_pago_efectiva);
                textoTiempo = `Pagado el ${fechaPago.toLocaleDateString('es-PE')}`;
                
                // Mostrar si fue pago anticipado
                const diasDiferencia = Math.ceil((fechaVencimiento - fechaPago) / (1000 * 60 * 60 * 24));
                if (diasDiferencia > 0) {
                    textoTiempo += ` (${diasDiferencia} días antes)`;
                } else if (diasDiferencia < 0) {
                    textoTiempo += ` (${Math.abs(diasDiferencia)} días después)`;
                }
            } else if (estadoReal === 'pagado_historico') {
                textoTiempo = 'Procesado Automáticamente';
            } else if (estadoReal === 'vencida') {
                const diasVencidos = Math.abs(Math.ceil((hoy - fechaVencimiento) / (1000 * 60 * 60 * 24)));
                textoTiempo = `Vencida hace ${diasVencidos} días`;
            } else {
                const diasRestantes = Math.ceil((fechaVencimiento - hoy) / (1000 * 60 * 60 * 24));
                if (diasRestantes === 0) {
                    textoTiempo = 'Vence hoy';
                } else if (diasRestantes > 0) {
                    textoTiempo = `Faltan ${diasRestantes} días`;
                } else {
                    textoTiempo = 'Fecha pasada';
                }
            }
            
            // ⚠️ INFORMACIÓN DE DEBUG OPCIONAL
            if (cuota.debug_info && window.debugMode) {
                textoDebug = `
                    <div class="debug-info mt-2" style="font-size: 0.8em;">
                        <span class="badge bg-light text-dark">Debug:</span>
                        Estado BD: ${cuota.debug_info.estado_cronograma || 'N/A'} |
                        Estado Calc: ${cuota.debug_info.estado_calculado || 'N/A'} |
                        Tiene Pago: ${cuota.debug_info.tiene_pago ? 'Sí' : 'No'}
                        ${cuota.debug_info.dias_diferencia ? `| Dif: ${cuota.debug_info.dias_diferencia} días` : ''}
                    </div>
                `;
            }
            
            // Estilos de card según estado
            const estiloCard = (estadoReal === 'pagado' || estadoReal === 'pagado_historico') 
                ? 'border-0 shadow-sm bg-light' 
                : 'border-0 shadow-sm';
            
            html += `
                <div class="timeline-item ${estadoClase} mb-3">
                    <div class="card ${estiloCard}">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-lg-2 col-md-3 col-sm-4">
                                    <div class="d-flex align-items-center">
                                        <i class="${iconoEstado} me-2" style="font-size: 1.2em;"></i>
                                        <div>
                                            <h6 class="mb-0">Cuota ${cuota.numero_cuota}</h6>
                                            <span class="badge ${badgeClass}">${estadoTexto}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-3 col-sm-4">
                                    <div class="text-center">
                                        <i class="fas fa-calendar me-2"></i>
                                        <strong>${fechaVencimiento.toLocaleDateString('es-PE')}</strong>
                                        <br>
                                        <small class="text-muted">${textoTiempo}</small>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-3 col-sm-4">
                                    <div class="text-center">
                                        <strong style="font-size: 1.1em;">S/. ${parseFloat(cuota.monto).toLocaleString('es-PE', {minimumFractionDigits: 2})}</strong>
                                        ${cuota.monto_pagado && cuota.monto_pagado != cuota.monto ? 
                                            `<br><small class="text-muted">Pagado: S/. ${parseFloat(cuota.monto_pagado).toLocaleString('es-PE', {minimumFractionDigits: 2})}</small>` 
                                            : ''}
                                    </div>
                                </div>
                                <div class="col-lg-5 col-md-3 col-sm-12">
                                    <div class="text-end">
                                        ${mostrarBotones ? `
                                            <button class="btn btn-primary btn-sm me-2" onclick="abrirModalYape(${cuota.numero_cuota}, ${cuota.monto}, '${cuota.fecha_vencimiento}')">
                                                <i class="fas fa-mobile-alt me-1"></i>
                                                Pagar con Yape
                                            </button>
                                            <button class="btn btn-outline-secondary btn-sm" onclick="verDetalleCuota(${cuota.numero_cuota})">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Detalles
                                            </button>
                                        ` : `
                                            <div class="text-success d-flex align-items-center justify-content-end">
                                                <i class="fas fa-check-circle me-2"></i>
                                                <span>
                                                    ${estadoReal === 'pagado_historico' ? 'Procesado Automáticamente' : 'Pago Confirmado'}
                                                </span>
                                            </div>
                                            ${estadoReal === 'pagado' ? `
                                                <button class="btn btn-outline-info btn-sm mt-1" onclick="verDetalleCuota(${cuota.numero_cuota})">
                                                    <i class="fas fa-receipt me-1"></i>
                                                    Ver Comprobante
                                                </button>
                                            ` : ''}
                                        `}
                                    </div>
                                    ${textoDebug}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>'; // Cerrar timeline
        
        // ⚠️ ESTADÍSTICAS CORREGIDAS
        const totalCuotas = cronogramaVisible.length;
        const cuotasPagadasCount = cuotasPorEstado.pagadas.length;
        const cuotasVencidasCount = cuotasPorEstado.vencidas.length;
        const cuotasPendientesCount = cuotasPorEstado.pendientes.length + cuotasPorEstado.proximas.length;
        
        // Mostrar estadísticas
        
        
        if (ordenCuotas.length > 15) {
            html += `
                <div class="text-center mt-3">
                    <button class="btn btn-outline-primary" onclick="verCronogramaCompleto()">
                        <i class="fas fa-list me-2"></i>
                        Ver todas las cuotas (${ordenCuotas.length - 15} más)
                    </button>
                </div>
            `;
        }
        
    } else {
        html += `
            <div class="text-center py-5">
                <i class="fas fa-check-circle text-success" style="font-size: 4em;"></i>
                <h4 class="mt-3 text-success">¡Felicitaciones!</h4>
                <p class="text-muted">Has completado todos tus pagos desde el inicio del nuevo sistema</p>
            </div>
        `;
    }
    
    html += '</div>'; // Cerrar cronograma-timeline
    container.innerHTML = html;
}

// ⚠️ FUNCIÓN NUEVA: Sincronización completa forzada
function forzarSincronizacionCompleta() {
    // Mostrar indicador de carga
    const container = document.getElementById('cronograma-container');
    if (container) {
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">Sincronizando...</span>
                </div>
                <p class="mt-2">Realizando sincronización completa...</p>
                <small class="text-muted">Esto puede tomar unos segundos</small>
            </div>
        `;
    }
    
    // Hacer petición AJAX para sincronización completa
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'forzar_sincronizacion_completa=1'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Resultado sincronización completa:', data);
        
        if (data.success) {
            // Renderizar cronograma actualizado
            renderCronograma(container, data.cronograma);
            
            // Mostrar mensaje de éxito detallado
            const mensaje = `Sincronización completa exitosa: ${data.discrepancias_corregidas} discrepancias corregidas, ${data.sync_result.actualizadas || 0} cuotas actualizadas`;
            mostrarNotificacion(mensaje, 'success');
        } else {
            console.error('Error en sincronización completa:', data.error);
            mostrarNotificacion('Error en la sincronización completa', 'error');
            
            // Intentar cargar cronograma normal como fallback
            forzarActualizacionCronograma();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error de conexión en sincronización completa', 'error');
        
        // Fallback: intentar actualización normal
        forzarActualizacionCronograma();
    });
}

// ⚠️ FUNCIÓN NUEVA: Debug de discrepancias
function debugDiscrepancias() {
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'debug_discrepancias=1'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Debug discrepancias:', data);
        
        // Mostrar modal con información de debug
        const modal = document.createElement('div');
        modal.className = 'modal fade';
        modal.innerHTML = `
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-bug me-2"></i>
                            Debug de Discrepancias
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>Cliente ID:</strong> ${data.cliente_lote_id}
                            </div>
                            <div class="col-md-6">
                                <strong>Discrepancias encontradas:</strong> ${data.discrepancias_encontradas}
                            </div>
                        </div>
                        
                        ${data.discrepancias_encontradas > 0 ? `
                            <h6>Detalles de Discrepancias:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Cuota</th>
                                            <th>Fecha Pago</th>
                                            <th>Monto Pago</th>
                                            <th>Estado Cronograma</th>
                                            <th>Días Diferencia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${data.discrepancias_detalle.map(d => `
                                            <tr>
                                                <td>${d.numero_cuota}</td>
                                                <td>${d.fecha_pago}</td>
                                                <td>S/. ${parseFloat(d.monto_pago).toFixed(2)}</td>
                                                <td><span class="badge ${d.estado_cronograma === 'pagado' ? 'bg-success' : 'bg-warning'}">${d.estado_cronograma || 'Sin cronograma'}</span></td>
                                                <td>${d.dias_diferencia} días</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        ` : `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                No se encontraron discrepancias. Todo está sincronizado correctamente.
                            </div>
                        `}
                        
                        <div class="mt-3">
                            <h6>Información de Sincronización:</h6>
                            <pre class="bg-light p-3 rounded" style="font-size: 0.8em;">${JSON.stringify(data.sync_info, null, 2)}</pre>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        ${data.discrepancias_encontradas > 0 ? `
                            <button type="button" class="btn btn-primary" onclick="forzarSincronizacionCompleta(); bootstrap.Modal.getInstance(this.closest('.modal')).hide();">
                                <i class="fas fa-sync-alt me-1"></i>
                                Corregir Discrepancias
                            </button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        const modalInstance = new bootstrap.Modal(modal);
        modalInstance.show();
        
        // Limpiar modal cuando se cierre
        modal.addEventListener('hidden.bs.modal', () => {
            modal.remove();
        });
    })
    .catch(error => {
        console.error('Error en debug:', error);
        mostrarNotificacion('Error al obtener información de debug', 'error');
    });
}

// ⚠️ FUNCIÓN MEJORADA: Activar modo debug
function toggleDebugMode() {
    window.debugMode = !window.debugMode;
    console.log('Modo debug:', window.debugMode ? 'ACTIVADO' : 'DESACTIVADO');
    
    // Recargar cronograma para mostrar/ocultar información de debug
    forzarActualizacionCronograma();
    
    mostrarNotificacion(`Modo debug ${window.debugMode ? 'activado' : 'desactivado'}`, 'info');
}

// Función mejorada para forzar actualización del cronograma
function forzarActualizacionCronograma() {
    const container = document.getElementById('cronograma-container');
    if (container) {
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Actualizando...</span>
                </div>
                <p class="mt-2">Actualizando cronograma...</p>
            </div>
        `;
    }
    
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'forzar_actualizacion_cronograma=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderCronograma(container, data.cronograma);
            mostrarNotificacion('Cronograma actualizado correctamente', 'success');
        } else {
            console.error('Error al actualizar:', data.error);
            mostrarNotificacion('Error al actualizar el cronograma', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error de conexión al actualizar', 'error');
    });
}

// Función auxiliar mejorada para mostrar notificaciones
function mostrarNotificacion(mensaje, tipo = 'info', duracion = 5000) {
    const alertClass = tipo === 'success' ? 'alert-success' : 
                      tipo === 'error' ? 'alert-danger' : 
                      tipo === 'warning' ? 'alert-warning' : 'alert-info';
    
    const icono = tipo === 'success' ? 'fas fa-check-circle' :
                  tipo === 'error' ? 'fas fa-exclamation-triangle' :
                  tipo === 'warning' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; max-width: 400px;';
    notification.innerHTML = `
        <i class="${icono} me-2"></i>
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto-remover después del tiempo especificado
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, duracion);
}

function verCronogramaCompleto() {
    // Implementar modal o página para ver todas las cuotas
    mostrarNotificacion('Función para ver cronograma completo - próximamente', 'info');
}
document.addEventListener('DOMContentLoaded', function() {
    // Agregar botón de debug mode si estamos en desarrollo
    if (window.location.hostname === 'localhost' || window.location.hostname.includes('dev')) {
        const debugButton = document.createElement('button');
        debugButton.className = 'btn btn-outline-dark btn-sm position-fixed';
        debugButton.style.cssText = 'bottom: 20px; left: 20px; z-index: 9998;';
        debugButton.innerHTML = '<i class="fas fa-bug"></i> Debug';
        debugButton.onclick = toggleDebugMode;
        document.body.appendChild(debugButton);
    }
    
    console.log('Sistema de sincronización de cronograma cargado correctamente');
});


function renderHistorial(container, data) {
    console.log('🎨 Renderizando historial con datos:', data);
    
    const tbody = container.querySelector('tbody') || container;
    let html = '';
    
    // Normalizar datos (puede venir como data.data o directamente data)
    const historialData = data.data || data;
    
    if (historialData && Array.isArray(historialData) && historialData.length > 0) {
        historialData.forEach(pago => {
            let badgeClass = 'badge-secondary';
            let tipoPagoText = 'Normal';
            
            // Determinar tipo de pago
            if (pago.tipo_pago) {
                switch(pago.tipo_pago) {
                    case 'puntual':
                        badgeClass = 'badge-success';
                        tipoPagoText = 'Puntual';
                        break;
                    case 'tardio':
                        badgeClass = 'badge-warning';
                        tipoPagoText = 'Tardío';
                        break;
                    case 'adelantado':
                        badgeClass = 'badge-info';
                        tipoPagoText = 'Adelantado';
                        break;
                }
            }
            
            // Determinar estado
            let estadoBadge = 'badge-secondary';
            let estadoTexto = pago.estado || 'Pendiente';
            
            if (pago.estado === 'completado' || pago.estado === 'pagado') {
                estadoBadge = 'badge-success';
                estadoTexto = 'Completado';
            }
            
            // Formatear fecha
            let fechaFormateada = '-';
            if (pago.fecha_pago) {
                try {
                    fechaFormateada = new Date(pago.fecha_pago).toLocaleDateString('es-PE');
                } catch (e) {
                    fechaFormateada = pago.fecha_pago;
                }
            }
            
            html += `
                <tr>
                    <td>${fechaFormateada}</td>
                    <td><strong>S/. ${parseFloat(pago.monto || 0).toLocaleString('es-PE', {minimumFractionDigits: 2})}</strong></td>
                    <td><span class="badge ${estadoBadge}">${estadoTexto}</span></td>
                    <td><span class="badge ${badgeClass}">${tipoPagoText}</span></td>
                    <td>${pago.notas || '-'}</td>
                </tr>
            `;
        });
    } else {
        html = `
            <tr>
                <td colspan="5" class="text-center text-muted">
                    <i class="fas fa-inbox" style="font-size: 2em; margin-bottom: 10px; display: block;"></i>
                    No hay pagos registrados aún
                    <br><small>Datos recibidos: ${JSON.stringify(data, null, 2)}</small>
                </td>
            </tr>
        `;
    }
    
    tbody.innerHTML = html;
}


// CORRECCIÓN 8: Funciones principales simplificadas
function cargarResumenFinanciero() {
    console.log('📊 Cargando resumen financiero...');
    cargarInformacionCliente('resumen_financiero', 'resumen-financiero-container', renderResumenFinanciero);
}

function cargarEstadisticas() {
    console.log('📈 Cargando estadísticas...');
    cargarInformacionCliente('estadisticas', 'estadisticas-container', renderEstadisticas);
}

function cargarCronogramaVisual() {
    console.log('📅 Cargando cronograma visual...');
    cargarInformacionCliente('proyeccion_pagos', 'cronograma-visual-container', renderCronograma);
}

function cargarHistorialDetallado() {
    console.log('📋 Cargando historial detallado...');
    cargarInformacionCliente('historial_pagos', 'historial-detallado-body', renderHistorial);
}

function cargarRecomendaciones() {
    cargarInformacionCliente('reporte_completo', 'recomendaciones-container', (container, data) => {
        let html = '';
        
        if (data.recomendaciones && data.recomendaciones.length > 0) {
            data.recomendaciones.forEach(rec => {
                let iconClass = '';
                let colorClass = '';
                
                switch(rec.tipo) {
                    case 'descuento':
                        iconClass = 'fas fa-gift';
                        colorClass = 'success';
                        break;
                    case 'ahorro':
                        iconClass = 'fas fa-piggy-bank';
                        colorClass = 'info';
                        break;
                    case 'alerta':
                        iconClass = 'fas fa-exclamation-triangle';
                        colorClass = 'warning';
                        break;
                    case 'informacion':
                        iconClass = 'fas fa-info-circle';
                        colorClass = 'primary';
                        break;
                    default:
                        iconClass = 'fas fa-info-circle';
                        colorClass = 'primary';
                }
                
                html += `
                    <div class="alert alert-${colorClass}" style="border-left: 4px solid var(--bs-${colorClass}); border-radius: 8px; margin-bottom: 15px;">
                        <div class="d-flex align-items-start">
                            <i class="${iconClass}" style="font-size: 1.5em; margin-right: 15px; margin-top: 5px;"></i>
                            <div>
                                <h6 class="alert-heading mb-2">${rec.titulo}</h6>
                                <p class="mb-2">${rec.descripcion}</p>
                                <small class="text-muted"><strong>Acción recomendada:</strong> ${rec.accion}</small>
                            </div>
                        </div>
                    </div>
                `;
            });
        } else {
            html = `
                <div class="alert alert-light" style="border-radius: 8px;">
                    <div class="text-center">
                        <i class="fas fa-check-circle" style="font-size: 2em; color: #28a745; margin-bottom: 10px;"></i>
                        <h6>¡Todo en orden!</h6>
                        <p class="mb-0">No tienes recomendaciones pendientes en este momento.</p>
                    </div>
                </div>
            `;
        }
        
        container.innerHTML = html;
    });
}


function cargarTodasLasSecciones() {
    console.log('🚀 Iniciando carga de todas las secciones...');
    debugSession();
    
    setTimeout(() => {
        // PRIMERO sincronizar comprobantes
        fetch('', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'accion=sincronizar_comprobantes_aprobados'
        })
        .then(response => response.json())
        .then(data => {
            console.log('✅ Sincronización:', data);
            
            // LUEGO cargar todo
            cargarResumenFinanciero();
            cargarEstadisticas();
            cargarCronogramaVisual();
            cargarHistorialDetallado();
            cargarRecomendaciones();
        })
        .catch(error => {
            console.error('Error sincronización:', error);
            // Cargar de todos modos
            cargarResumenFinanciero();
            cargarEstadisticas();
            cargarCronogramaVisual();
            cargarHistorialDetallado();
            cargarRecomendaciones();
        });
    }, 1000);
    setTimeout(() => {
        cargarDocumentosCliente();
    }, 2000);
}

// CORRECCIÓN 10: Event listener con timeout para asegurar que el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, esperando 500ms antes de cargar secciones...');
    
    setTimeout(() => {
        cargarTodasLasSecciones();
    }, 500);
});
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎯 DOM cargado, iniciando carga de dashboard...');
    
    // Verificar que los contenedores existan
    const contenedores = [
        'resumen-financiero-container',
        'estadisticas-container', 
        'cronograma-visual-container',
        'historial-detallado-body'
    ];
    
    const contenedoresFaltantes = contenedores.filter(id => !document.getElementById(id));
    
    if (contenedoresFaltantes.length > 0) {
        console.warn('⚠️ Contenedores faltantes:', contenedoresFaltantes);
    }
    
    // Cargar todo después de una breve pausa
    setTimeout(() => {
        cargarTodasLasSecciones();
    }, 500);
});
function recargarSeccion(tipoSeccion) {
    console.log(`🔄 Recargando sección: ${tipoSeccion}`);
    
    switch(tipoSeccion) {
        case 'cronograma':
            cargarCronogramaVisual();
            break;
        case 'historial':
            cargarHistorialDetallado();
            break;
        case 'resumen':
            cargarResumenFinanciero();
            break;
        case 'estadisticas':
            cargarEstadisticas();
            break;
        default:
            console.warn('⚠️ Tipo de sección no reconocido:', tipoSeccion);
    }
}
// CORRECCIÓN 11: Función para generar certificado simplificada
// FUNCIÓN JAVASCRIPT CORREGIDA PARA GENERAR CERTIFICADO
function generarCertificado() {
    console.log('Iniciando generación de certificado...');
    
    // Mostrar indicador de carga
    const btn = event.target;
    const textoOriginal = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
    btn.disabled = true;
    
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'generar_certificado=1'
    })
    .then(response => {
        console.log('Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('Certificado generado:', data);
        
        if (data && data.cliente_datos) {
            // Crear y mostrar el certificado
            mostrarCertificado(data);
        } else {
            throw new Error('Datos del certificado no válidos');
        }
    })
    .catch(error => {
        console.error('Error al generar certificado:', error);
        alert('Error al generar el certificado: ' + error.message + '. Por favor, inténtalo nuevamente.');
    })
    .finally(() => {
        // Restaurar botón
        btn.innerHTML = textoOriginal;
        btn.disabled = false;
    });
}

// FUNCIONES AUXILIARES PARA FORMATEAR DATOS
function formatearFecha(fecha) {
    if (!fecha) return 'N/A';
    try {
        return new Date(fecha).toLocaleDateString('es-PE');
    } catch(e) {
        return fecha;
    }
}

function formatearMonto(monto) {
    if (!monto || isNaN(monto)) return '0.00';
    return parseFloat(monto).toFixed(2);
}

function getClaseEstado(estado) {
    if (!estado) return '';
    if (estado.includes('CANCELADA')) return 'estado-cancelado';
    if (estado.includes('VENCIDOS')) return 'estado-vencido';
    return 'estado-al-dia';
}

// FUNCIÓN PARA MOSTRAR EL CERTIFICADO EN UN MODAL O NUEVA VENTANA
function mostrarCertificado(certificado) {
    const ventanaCertificado = window.open('', '_blank', 'width=800,height=600,scrollbars=yes');
    
    // Formatear datos antes de usarlos en el template
    const fechaEmision = formatearFecha(certificado.fecha_emision);
    const claseEstado = getClaseEstado(certificado.estado_cuenta);
    const precioTotal = formatearMonto(certificado.resumen_pagos?.precio_total);
    const totalPagado = formatearMonto(certificado.resumen_pagos?.total_pagado);
    const precioRestante = formatearMonto(certificado.resumen_pagos?.precio_restante);
    const pagosVencidos = certificado.resumen_pagos?.pagos_vencidos || 0;
    const porcentajePagado = certificado.resumen_pagos?.porcentaje_pagado || 0;
    
    const htmlCertificado = `
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Certificado de Pagos</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                background: #f8f9fa;
            }
            .certificado {
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                max-width: 700px;
                margin: 0 auto;
            }
            .header {
                text-align: center;
                border-bottom: 3px solid #17A2B8;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }
            .header h1 {
                color: #17A2B8;
                margin-bottom: 10px;
            }
            .fecha-emision {
                text-align: right;
                margin-bottom: 20px;
                color: #666;
            }
            .cliente-info {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
            }
            .estado-cuenta {
                text-align: center;
                padding: 15px;
                border-radius: 8px;
                font-weight: bold;
                font-size: 18px;
                margin: 20px 0;
            }
            .estado-al-dia { background: #d4edda; color: #155724; }
            .estado-vencido { background: #f8d7da; color: #721c24; }
            .estado-cancelado { background: #d1ecf1; color: #0c5460; }
            .resumen-table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
            }
            .resumen-table th, .resumen-table td {
                border: 1px solid #dee2e6;
                padding: 12px;
                text-align: left;
            }
            .resumen-table th {
                background: #17A2B8;
                color: white;
            }
            .footer {
                text-align: center;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #dee2e6;
                color: #666;
                font-size: 12px;
            }
            .btn-imprimir {
                background: #17A2B8;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                margin: 10px;
            }
            .btn-imprimir:hover {
                background: #138496;
            }
            @media print {
                .btn-imprimir { display: none; }
                body { background: white; }
            }
        </style>
    </head>
    <body>
        <div class="certificado">
            <div class="header">
                <h1>📜 CERTIFICADO DE PAGOS</h1>
                <p>Documento oficial de estado de cuenta</p>
            </div>
            
            <div class="fecha-emision">
                <strong>Fecha de emisión:</strong> ${fechaEmision}
            </div>
            
            <div class="cliente-info">
                <h3>Datos del Cliente</h3>
                <p><strong>Nombre:</strong> ${certificado.cliente_datos?.nombre || 'N/A'}</p>
                <p><strong>DNI:</strong> ${certificado.cliente_datos?.dni || 'N/A'}</p>
                <p><strong>Email:</strong> ${certificado.cliente_datos?.email || 'N/A'}</p>
                <p><strong>Teléfono:</strong> ${certificado.cliente_datos?.telefono || 'N/A'}</p>
                <p><strong>Lote:</strong> ${certificado.cliente_datos?.lote || 'N/A'}</p>
            </div>
            
            <div class="estado-cuenta ${claseEstado}">
                ESTADO DE CUENTA: ${certificado.estado_cuenta || 'N/A'}
            </div>
            
            <table class="resumen-table">
                <thead>
                    <tr>
                        <th>Concepto</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Precio Total</td>
                        <td>S/. ${precioTotal}</td>
                    </tr>
                    <tr>
                        <td>Total Pagado</td>
                        <td>S/. ${totalPagado}</td>
                    </tr>
                    <tr>
                        <td>Saldo Pendiente</td>
                        <td>S/. ${precioRestante}</td>
                    </tr>
                    <tr>
                        <td>Pagos Vencidos</td>
                        <td>${pagosVencidos}</td>
                    </tr>
                    <tr>
                        <td>Progreso de Pago</td>
                        <td>${porcentajePagado}%</td>
                    </tr>
                </tbody>
            </table>
            
            <div class="footer">
                <button class="btn-imprimir" onclick="window.print()">
                    🖨️ Imprimir Certificado
                </button>
                <button class="btn-imprimir" onclick="window.close()">
                    ❌ Cerrar
                </button>
                <br><br>
                <p>Este certificado es válido como comprobante oficial del estado de cuenta.</p>
                <p>Documento generado automáticamente el ${new Date().toLocaleString('es-PE')}</p>
            </div>
        </div>
    </body>
    </html>`;
    
    ventanaCertificado.document.write(htmlCertificado);
    ventanaCertificado.document.close();
}

// Variables globales
let archivosSubidos = [];
let cuotaActual = null;
let modalYape = null;

// Función para crear el modal dinámicamente
function crearModalYape() {
    const modalHTML = `
        <div class="modal fade modal-yape" id="yapeModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-mobile-alt me-2"></i>
                            Pagar Cuota <span id="numeroCuota"></span>
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="qr-container">
                                    <h6>Escanea el código QR</h6>
                                    <div class="qr-display" id="qr-display">
                                        <img id="qrImage" src="qryape.jpg" alt="Código QR Yape" style="max-width: 250px; max-height: 250px; border-radius: 10px; display: none;">
                                        <div id="qrPlaceholder" class="text-center">
                                            <i class="fas fa-qrcode fa-3x text-muted"></i>
                                            <p class="mt-2 text-muted">Código QR de Yape</p>
                                            <small>Escanea este código con tu app Yape</small>
                                        </div>
                                    </div>
                                    <div class="payment-methods">
                                        <div class="payment-method active" data-method="yape">
                                            <i class="fas fa-mobile-alt"></i> Yape
                                        </div>
                                        <div class="payment-method" data-method="transferencia">
                                            <i class="fas fa-university"></i> Transferencia
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="cuenta-info">
                                    <h6><i class="fas fa-university me-2"></i>Datos de Cuenta</h6>
                                    <div class="mb-2">
                                        <strong>Banco:</strong> BCP
                                    </div>
                                    <div class="mb-2">
                                        <strong>Número de Cuenta:</strong> 
                                        <span id="numeroCuenta">191-123456789-0-12</span>
                                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="copiarCuenta()">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <div class="mb-2">
                                        <strong>CCI:</strong> 
                                        <span id="cci">00219100123456789012</span>
                                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="copiarCCI()">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                    <div class="mb-2">
                                        <strong>Titular:</strong> Tu Nombre Completo
                                    </div>
                                    <div class="mb-2">
                                        <strong>Monto:</strong> S/. <span id="montoPagar"></span>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <h6><i class="fas fa-upload me-2"></i>Subir Comprobante</h6>
                                    <div class="file-upload-area" id="fileUploadArea">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted"></i>
                                        <p class="mt-2">Arrastra tu captura aquí o haz click para seleccionar</p>
                                        <small class="text-muted">Captura de pantalla del pago realizado</small>
                                    </div>
                                    <input type="file" id="fileInput" accept="image/*,.pdf" multiple style="display: none;">
                                    <div class="uploaded-files" id="uploadedFiles"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-success" onclick="enviarComprobante()">
                            <i class="fas fa-paper-plane me-2"></i>Enviar Comprobante
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Crear elemento div temporal para parsear el HTML
    const tempDiv = document.createElement('div');
    tempDiv.innerHTML = modalHTML;
    
    // Obtener el modal element
    const modalElement = tempDiv.querySelector('#yapeModal');
    
    // Agregar el modal al body
    document.body.appendChild(modalElement);
    
    // Configurar eventos del modal una vez creado
    configurarEventosModal();
    
    return modalElement;
}

// Función para configurar los eventos del modal
function configurarEventosModal() {
    const fileUploadArea = document.getElementById('fileUploadArea');
    const fileInput = document.getElementById('fileInput');
    
    if (fileUploadArea && fileInput) {
        // Click en el área de subida
        fileUploadArea.addEventListener('click', () => {
            fileInput.click();
        });
        
        // Drag and drop
        fileUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUploadArea.classList.add('drag-over');
        });
        
        fileUploadArea.addEventListener('dragleave', () => {
            fileUploadArea.classList.remove('drag-over');
        });
        
        fileUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUploadArea.classList.remove('drag-over');
            
            const files = Array.from(e.dataTransfer.files);
            procesarArchivos(files);
        });
        
        // Selección de archivos
        fileInput.addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            procesarArchivos(files);
        });
    }
    
    // Configurar métodos de pago
    const paymentMethods = document.querySelectorAll('.payment-method');
    paymentMethods.forEach(method => {
        method.addEventListener('click', function() {
            paymentMethods.forEach(m => m.classList.remove('active'));
            this.classList.add('active');
            
            const methodType = this.dataset.method;
            actualizarMetodoPago(methodType);
        });
    });
}

// Función para abrir modal de Yape (modificada)
function abrirModalYape(numeroCuota, monto, fechaVencimiento, clienteLoteId) {
    console.log('🎯 Abriendo modal con:', {
        numeroCuota, 
        monto, 
        fechaVencimiento,
        clienteLoteId
    });
    
    // Asegurar que tenemos cliente_lote_id
    if (!clienteLoteId) {
        clienteLoteId = obtenerClienteLoteId();
    }
    
    if (!clienteLoteId) {
        mostrarNotificacion('Error: No se pudo obtener ID de cliente', 'danger');
        return;
    }
    
    // Guardar datos globalmente
    cuotaActual = {
        numero: numeroCuota,
        monto: monto,
        fecha: fechaVencimiento,
        cliente_lote_id: parseInt(clienteLoteId)
    };
    
    console.log('✅ cuotaActual establecida:', cuotaActual);
    
    // Crear/obtener modal
    let modalElement = document.getElementById('yapeModal');
    if (!modalElement) {
        modalElement = crearModalYape();
    }
    
    // Actualizar información
    document.getElementById('numeroCuota').textContent = numeroCuota;
    document.getElementById('montoPagar').textContent = parseFloat(monto).toLocaleString();
    
    // Limpiar archivos
    archivosSubidos = [];
    document.getElementById('uploadedFiles').innerHTML = '';
    
    // Mostrar modal
    if (!modalYape) {
        modalYape = new bootstrap.Modal(modalElement);
    }
    modalYape.show();
    
    // Cargar QR después de que el modal se muestre completamente
    setTimeout(() => {
        cargarQRYape(); // Cargar QR automáticamente
    }, 500);
}

// Funciones para copiar datos
function copiarCuenta() {
    const numeroCuenta = document.getElementById('numeroCuenta').textContent;
    navigator.clipboard.writeText(numeroCuenta).then(() => {
        mostrarNotificacion('Número de cuenta copiado', 'success');
    }).catch(() => {
        mostrarNotificacion('Error al copiar', 'danger');
    });
}

function copiarCCI() {
    const cci = document.getElementById('cci').textContent;
    navigator.clipboard.writeText(cci).then(() => {
        mostrarNotificacion('CCI copiado', 'success');
    }).catch(() => {
        mostrarNotificacion('Error al copiar', 'danger');
    });
}

function cargarHistorialComprobantes() {
    fetch(window.location.href, {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'accion=obtener_historial_comprobantes'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarHistorialComprobantes(data.comprobantes);
        } else {
            console.error('Error al cargar historial:', data.mensaje);
        }
    })
    .catch(error => {
        console.error('Error al cargar historial de comprobantes:', error);
    });
}

function mostrarHistorialComprobantes(comprobantes) {
    const container = document.getElementById('historial-comprobantes');
    if (!container) return;
    
    if (comprobantes.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-inbox fa-3x text-muted"></i>
                <h5 class="mt-3">No hay comprobantes enviados</h5>
                <p class="text-muted">Tus comprobantes aparecerán aquí una vez que los envíes</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="row">';
    
    comprobantes.forEach(comprobante => {
        const fechaSubida = new Date(comprobante.fecha_subida).toLocaleDateString('es-PE');
        const fechaVencimiento = new Date(comprobante.fecha_vencimiento).toLocaleDateString('es-PE');
        
        let estadoClass = 'badge-secondary';
        let estadoTexto = 'Pendiente';
        
        switch(comprobante.estado) {
            case 'aprobado':
                estadoClass = 'badge-success';
                estadoTexto = 'Aprobado';
                break;
            case 'rechazado':
                estadoClass = 'badge-danger';
                estadoTexto = 'Rechazado';
                break;
            case 'pendiente':
                estadoClass = 'badge-warning';
                estadoTexto = 'Pendiente';
                break;
        }
        
        html += `
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Cuota ${comprobante.numero_cuota}</h6>
                        <span class="badge ${estadoClass}">${estadoTexto}</span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Monto</small>
                                <div class="fw-bold">S/. ${parseFloat(comprobante.monto).toLocaleString()}</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Método</small>
                                <div class="fw-bold">${comprobante.metodo_pago.charAt(0).toUpperCase() + comprobante.metodo_pago.slice(1)}</div>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-6">
                                <small class="text-muted">Fecha Vencimiento</small>
                                <div>${fechaVencimiento}</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Fecha Envío</small>
                                <div>${fechaSubida}</div>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-12">
                                <small class="text-muted">Archivos</small>
                                <div><i class="fas fa-file me-1"></i>${comprobante.cantidad_archivos} archivo(s)</div>
                            </div>
                        </div>
                        ${comprobante.observaciones ? `
                            <div class="row mt-2">
                                <div class="col-12">
                                    <small class="text-muted">Observaciones</small>
                                    <div class="small">${comprobante.observaciones}</div>
                                </div>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

function mostrarNotificacion(mensaje, tipo) {
    const notificacion = document.createElement('div');
    notificacion.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
    notificacion.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notificacion.innerHTML = `
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notificacion);
    
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.remove();
        }
    }, 3000);
}

function procesarArchivos(files) {
    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const maxSize = 5 * 1024 * 1024; // 5MB
    
    files.forEach(file => {
        if (!allowedTypes.includes(file.type)) {
            mostrarNotificacion('Formato de archivo no válido. Solo se permiten JPG, PNG y PDF.', 'danger');
            return;
        }
        
        if (file.size > maxSize) {
            mostrarNotificacion('El archivo es demasiado grande. Máximo 5MB.', 'danger');
            return;
        }
        
        archivosSubidos.push(file);
        mostrarArchivoSubido(file);
    });
}

function mostrarArchivoSubido(file) {
    const uploadedFiles = document.getElementById('uploadedFiles');
    const fileItem = document.createElement('div');
    fileItem.className = 'file-item';
    
    const fileIcon = file.type.startsWith('image/') ? 'fas fa-image' : 'fas fa-file-pdf';
    const fileName = file.name.length > 30 ? file.name.substring(0, 30) + '...' : file.name;
    
    fileItem.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="${fileIcon} me-2"></i>
            <span>${fileName}</span>
            <small class="text-muted ms-2">(${formatFileSize(file.size)})</small>
        </div>
        <button class="btn btn-sm btn-outline-danger" onclick="eliminarArchivo('${file.name}')">
            <i class="fas fa-trash"></i>
        </button>
    `;
    
    uploadedFiles.appendChild(fileItem);
}

function eliminarArchivo(fileName) {
    archivosSubidos = archivosSubidos.filter(file => file.name !== fileName);
    
    const uploadedFiles = document.getElementById('uploadedFiles');
    const fileItems = uploadedFiles.querySelectorAll('.file-item');
    
    fileItems.forEach(item => {
        if (item.textContent.includes(fileName)) {
            item.remove();
        }
    });
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function actualizarMetodoPago(method) {
    const qrDisplay = document.getElementById('qr-display');
    const qrImage = document.getElementById('qrImage');
    const qrPlaceholder = document.getElementById('qrPlaceholder');
    
    if (method === 'yape') {
        cargarQRYape();
    } else {
        qrImage.style.display = 'none';
        qrPlaceholder.innerHTML = `
            <i class="fas fa-university fa-3x text-muted"></i>
            <p class="mt-2 text-muted">Transferencia Bancaria</p>
            <small>Usa los datos de cuenta mostrados</small>
        `;
        qrPlaceholder.style.display = 'block';
    }
}
function establecerClienteLoteId(clienteLoteId) {
    console.log('Estableciendo cliente_lote_id:', clienteLoteId);
    
    // Guardarlo en variable global
    window.clienteLoteId = clienteLoteId;
    
    // Crear o actualizar campo oculto
    let hiddenInput = document.getElementById('cliente_lote_id');
    if (!hiddenInput) {
        hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.id = 'cliente_lote_id';
        hiddenInput.name = 'cliente_lote_id';
        document.body.appendChild(hiddenInput);
    }
    hiddenInput.value = clienteLoteId;
    
    console.log('✅ cliente_lote_id establecido correctamente');
}
function enviarComprobante() {
    console.log('=== INICIANDO ENVÍO DE COMPROBANTE ===');
    
    // Validaciones básicas
    if (!cuotaActual) {
        mostrarNotificacion('Error: Datos de cuota no disponibles', 'danger');
        return;
    }
    
    if (archivosSubidos.length === 0) {
        mostrarNotificacion('Por favor, selecciona al menos un archivo', 'warning');
        return;
    }
    
    // Obtener cliente_lote_id
    let cliente_lote_id = cuotaActual.cliente_lote_id || obtenerClienteLoteId();
    
    if (!cliente_lote_id) {
        console.error('❌ No se pudo obtener cliente_lote_id');
        mostrarNotificacion('Error: No se pudo identificar el cliente', 'danger');
        return;
    }
    
    // Asegurar que es numérico
    cliente_lote_id = parseInt(cliente_lote_id);
    if (isNaN(cliente_lote_id) || cliente_lote_id <= 0) {
        console.error('❌ cliente_lote_id no es válido:', cliente_lote_id);
        mostrarNotificacion('Error: ID de cliente no válido', 'danger');
        return;
    }
    
    console.log('✅ Usando cliente_lote_id:', cliente_lote_id);
    
    // Preparar UI
    const btnEnviar = document.querySelector('button[onclick="enviarComprobante()"]');
    if (!btnEnviar) {
        console.error('❌ Botón de envío no encontrado');
        return;
    }
    
    const textoOriginal = btnEnviar.innerHTML;
    btnEnviar.disabled = true;
    btnEnviar.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Enviando...';
    
    // Crear FormData
    const formData = new FormData();
    formData.append('accion', 'subir_comprobante');
    formData.append('cliente_lote_id', cliente_lote_id.toString()); // ← CRÍTICO
    formData.append('numero_cuota', cuotaActual.numero.toString());
    formData.append('monto', cuotaActual.monto.toString());
    formData.append('fecha_vencimiento', cuotaActual.fecha);
    
    // Método de pago
    const metodoSeleccionado = document.querySelector('.payment-method.active');
    formData.append('metodo_pago', metodoSeleccionado ? metodoSeleccionado.dataset.method : 'yape');
    
    // Agregar archivos
    archivosSubidos.forEach((file, index) => {
        formData.append(`comprobante_${index}`, file);
    });
    formData.append('total_archivos', archivosSubidos.length.toString());
    
    // Debug: Mostrar datos que se envían
    console.log('📤 Datos a enviar:', {
        accion: 'subir_comprobante',
        cliente_lote_id: cliente_lote_id,
        numero_cuota: cuotaActual.numero,
        monto: cuotaActual.monto,
        fecha_vencimiento: cuotaActual.fecha,
        archivos: archivosSubidos.length
    });
    
    // Enviar petición
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('📥 Respuesta recibida:', response.status, response.statusText);
        return response.text();
    })
    .then(text => {
        console.log('📄 Contenido de respuesta:', text);
        
        // Buscar JSON en la respuesta
        let jsonData = null;
        try {
            jsonData = JSON.parse(text);
        } catch (e) {
            // Buscar JSON dentro del texto
            const jsonMatch = text.match(/\{.*?"success".*?\}/s);
            if (jsonMatch) {
                try {
                    jsonData = JSON.parse(jsonMatch[0]);
                } catch (e2) {
                    console.error('Error parseando JSON encontrado:', e2);
                }
            }
        }
        
        if (!jsonData) {
            throw new Error('Respuesta no contiene JSON válido: ' + text.substring(0, 200));
        }
        
        console.log('✅ JSON parseado:', jsonData);
        
        if (jsonData.success) {
            mostrarNotificacion('Comprobante enviado exitosamente', 'success');
            
            // Limpiar y cerrar
            archivosSubidos = [];
            document.getElementById('uploadedFiles').innerHTML = '';
            
            if (modalYape) {
                modalYape.hide();
            }
            
            // Recargar datos si existen las funciones
            setTimeout(() => {
                if (typeof cargarCronogramaVisual === 'function') {
                    cargarCronogramaVisual();
                }
                if (typeof cargarHistorialComprobantes === 'function') {
                    cargarHistorialComprobantes();
                }
            }, 500);
            
        } else {
            const mensaje = jsonData.mensaje || 'Error desconocido';
            mostrarNotificacion('Error: ' + mensaje, 'danger');
            
            if (jsonData.debug) {
                console.error('Debug del servidor:', jsonData.debug);
            }
        }
    })
    .catch(error => {
        console.error('❌ Error en envío:', error);
        mostrarNotificacion('Error al enviar: ' + error.message, 'danger');
    })
    .finally(() => {
        // Restaurar botón
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = textoOriginal;
    });
}
function obtenerClienteLoteId() {
    console.log('=== OBTENIENDO CLIENTE_LOTE_ID ===');
    
    // Buscar en múltiples fuentes
    const fuentes = [
        // 1. Parámetros URL
        () => {
            const urlParams = new URLSearchParams(window.location.search);
            const valor = urlParams.get('cliente_lote_id');
            console.log('URL params:', valor);
            return valor;
        },
        
        // 2. Variable global window
        () => {
            const valor = window.clienteLoteId || window.cliente_lote_id;
            console.log('Variable global window:', valor);
            return valor;
        },
        
        // 3. Campo hidden en DOM
        () => {
            const campo = document.getElementById('cliente_lote_id') || 
                         document.querySelector('input[name="cliente_lote_id"]');
            const valor = campo ? campo.value : null;
            console.log('Campo hidden DOM:', valor);
            return valor;
        },
        
        // 4. Data attribute del body
        () => {
            const valor = document.body.getAttribute('data-cliente-lote-id');
            console.log('Data attribute body:', valor);
            return valor;
        },
        
        // 5. Meta tag
        () => {
            const meta = document.querySelector('meta[name="cliente-lote-id"]');
            const valor = meta ? meta.getAttribute('content') : null;
            console.log('Meta tag:', valor);
            return valor;
        },
        
        // 6. Desde cuotaActual si existe
        () => {
            const valor = cuotaActual?.cliente_lote_id;
            console.log('cuotaActual:', valor);
            return valor;
        }
    ];
    
    // Probar cada fuente
    for (let i = 0; i < fuentes.length; i++) {
        try {
            const valor = fuentes[i]();
            if (valor && String(valor).trim() !== '' && !isNaN(valor)) {
                console.log(`✅ Encontrado cliente_lote_id en fuente ${i + 1}:`, valor);
                return String(valor).trim();
            }
        } catch (e) {
            console.warn(`Error en fuente ${i + 1}:`, e);
        }
    }
    
    console.error('❌ No se encontró cliente_lote_id válido');
    return null;
}
// Función auxiliar para restaurar el botón
function restaurarBoton(btnEnviar, textoOriginal) {
    if (btnEnviar) {
        btnEnviar.disabled = false;
        btnEnviar.innerHTML = textoOriginal;
    }
}

function validarAnterDeEnviar() {
    // Verificar que tenemos los datos de la cuota
    if (!cuotaActual) {
        mostrarNotificacion('Error: No se han cargado los datos de la cuota', 'danger');
        return false;
    }
    
    // Verificar que tenemos el cliente_lote_id
    if (!cuotaActual.cliente_lote_id) {
        // Intentar obtenerlo
        const clienteLoteId = obtenerClienteLoteId();
        if (clienteLoteId) {
            cuotaActual.cliente_lote_id = clienteLoteId;
        } else {
            mostrarNotificacion('Error: No se pudo obtener el ID del cliente', 'danger');
            return false;
        }
    }
    
    // Verificar que hay archivos
    if (archivosSubidos.length === 0) {
        mostrarNotificacion('Por favor, selecciona al menos un archivo', 'warning');
        return false;
    }
    
    return true;
}

// Función mejorada para mostrar notificaciones
function mostrarNotificacion(mensaje, tipo) {
    // Remover notificaciones anteriores del mismo tipo
    const notificacionesExistentes = document.querySelectorAll(`.alert-${tipo}`);
    notificacionesExistentes.forEach(notif => notif.remove());
    
    const notificacion = document.createElement('div');
    notificacion.className = `alert alert-${tipo} alert-dismissible fade show position-fixed`;
    notificacion.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 500px;';
    notificacion.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${getIconForType(tipo)} me-2"></i>
            <div>${mensaje}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notificacion);
    
    // Auto-remover después de cierto tiempo
    const timeout = tipo === 'danger' ? 5000 : 3000;
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.remove();
        }
    }, timeout);
}

// Función auxiliar para obtener iconos según el tipo
function getIconForType(tipo) {
    switch(tipo) {
        case 'success': return 'check-circle';
        case 'danger': return 'exclamation-triangle';
        case 'warning': return 'exclamation-circle';
        case 'info': return 'info-circle';
        default: return 'bell';
    }
}
// Función placeholder para cargar QR (debes implementar esta función)
function cargarQRYape() {
    console.log('Cargando QR de Yape...');
    
    const qrImage = document.getElementById('qrImage');
    const qrPlaceholder = document.getElementById('qrPlaceholder');
    
    if (qrImage && qrPlaceholder) {
        // CAMBIA ESTA RUTA POR LA UBICACIÓN REAL DE TU IMAGEN QR
        qrImage.src = 'yapenu.png'; // ← AQUÍ CAMBIA LA RUTA
        
        // Manejar la carga exitosa de la imagen
        qrImage.onload = function() {
            console.log('✅ QR de Yape cargado correctamente');
            qrImage.style.display = 'block';
            qrPlaceholder.style.display = 'none';
        };
        
        // Manejar errores de carga
        qrImage.onerror = function() {
            console.error('❌ Error al cargar la imagen QR desde:', qrImage.src);
            qrImage.style.display = 'none';
            qrPlaceholder.style.display = 'block';
            qrPlaceholder.innerHTML = `
                <i class="fas fa-exclamation-triangle fa-3x text-warning"></i>
                <p class="mt-2 text-warning">Error al cargar QR</p>
                <small>Verifica que la imagen existe en: ${qrImage.src}</small>
            `;
        };
    }
}

// OPCIÓN 2: Si quieres generar QR dinámico, necesitas incluir la librería primero
function cargarQRYapeDinamico() {
    console.log('Cargando QR dinámico de Yape...');
    
    // Verificar si la librería QRCode está disponible
    if (typeof QRCode === 'undefined') {
        console.error('❌ Librería QRCode.js no está cargada');
        // Fallback a imagen estática
        cargarQRYape();
        return;
    }
    
    const qrContainer = document.getElementById('qr-display');
    const qrPlaceholder = document.getElementById('qrPlaceholder');
    
    if (!qrContainer || !cuotaActual) {
        console.error('❌ Contenedor QR o datos de cuota no disponibles');
        return;
    }
    
    // Limpiar contenedor pero mantener la estructura
    qrContainer.innerHTML = `
        <div id="qrCanvas" style="text-align: center;"></div>
        <div id="qrPlaceholder" class="text-center" style="display: none;">
            <i class="fas fa-qrcode fa-3x text-muted"></i>
            <p class="mt-2 text-muted">Código QR de Yape</p>
            <small>Escanea este código con tu app Yape</small>
        </div>
    `;
    
    // Crear datos del QR con información de la cuota
    const qrData = `yape://pay?amount=${cuotaActual.monto}&description=Cuota ${cuotaActual.numero}`;
    
    try {
        // Generar QR
        QRCode.toCanvas(document.getElementById('qrCanvas'), qrData, {
            width: 250,
            height: 250,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        }, function (error) {
            if (error) {
                console.error('❌ Error generando QR:', error);
                // Fallback a imagen estática
                cargarQRYape();
            } else {
                console.log('✅ QR dinámico generado correctamente');
            }
        });
    } catch (error) {
        console.error('❌ Error en generación de QR:', error);
        cargarQRYape(); // Fallback
    }
}

// Función actualizada para manejar métodos de pago
function actualizarMetodoPago(method) {
    const qrDisplay = document.getElementById('qr-display');
    const qrImage = document.getElementById('qrImage');
    const qrPlaceholder = document.getElementById('qrPlaceholder');
    
    if (method === 'yape') {
        // Usa la función de imagen estática (más confiable)
        cargarQRYape();
        
        // Si quieres usar QR dinámico, descomenta la siguiente línea:
        // cargarQRYapeDinamico();
    } else {
        // Mostrar información de transferencia bancaria
        if (qrImage) qrImage.style.display = 'none';
        if (qrPlaceholder) {
            qrPlaceholder.innerHTML = `
                <i class="fas fa-university fa-3x text-muted"></i>
                <p class="mt-2 text-muted">Transferencia Bancaria</p>
                <small>Usa los datos de cuenta mostrados</small>
            `;
            qrPlaceholder.style.display = 'block';
        }
    }
}

// También necesitas llamar esta función cuando se seleccione el método Yape
function actualizarMetodoPago(method) {
    const qrDisplay = document.getElementById('qr-display');
    const qrImage = document.getElementById('qrImage');
    const qrPlaceholder = document.getElementById('qrPlaceholder');
    
    if (method === 'yape') {
        // Llamar a la función para cargar el QR
        cargarQRYape();
    } else {
        qrImage.style.display = 'none';
        qrPlaceholder.innerHTML = `
            <i class="fas fa-university fa-3x text-muted"></i>
            <p class="mt-2 text-muted">Transferencia Bancaria</p>
            <small>Usa los datos de cuenta mostrados</small>
        `;
        qrPlaceholder.style.display = 'block';
    }
}



// Función para debug - mostrar información del formulario
function debugFormData(formData) {
    console.log('=== DEBUG FORM DATA ===');
    for (let [key, value] of formData.entries()) {
        if (value instanceof File) {
            console.log(`${key}:`, {
                name: value.name,
                size: value.size,
                type: value.type,
                lastModified: value.lastModified
            });
        } else {
            console.log(`${key}:`, value);
        }
    }
    console.log('=== END DEBUG ===');
}

// Actualizar datos cada 5 minutos
setInterval(function() {
    cargarResumenFinanciero();
    cargarEstadisticas();
}, 300000);

// Eventos adicionales
document.getElementById('monto-simulacion').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        simularPagoAdelantado();
    }
});

// Cargar cronograma visual al cargar la página

function abrirModalPago(numeroCuota, monto, estado) {
    document.getElementById('numeroCuota').textContent = numeroCuota;
    document.getElementById('montoPagar').textContent = monto.toFixed(2);
    document.getElementById('cuotaId').value = numeroCuota;
    
    const modal = new bootstrap.Modal(document.getElementById('modalPagoYape'));
    modal.show();
}

function copiarCuenta(numeroCuenta) {
    navigator.clipboard.writeText(numeroCuenta).then(function() {
        // Mostrar toast de éxito
        showToast('Número de cuenta copiado al portapapeles', 'success');
    }, function(err) {
        showToast('Error al copiar el número de cuenta', 'error');
    });
}

function previewFile(input) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('previewImage');
            const container = document.getElementById('previewContainer');
            
            if (file.type.startsWith('image/')) {
                preview.src = e.target.result;
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
                showToast('Archivo seleccionado: ' + file.name, 'info');
            }
        };
        reader.readAsDataURL(file);
    }
}



function showToast(message, type) {
    // Crear toast dinámico
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    // Agregar al body
    document.body.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Eliminar después de que se oculte
    toast.addEventListener('hidden.bs.toast', () => {
        document.body.removeChild(toast);
    });
}
// ============================================
// FUNCIONES PARA DOCUMENTOS
// ============================================

// ============================================
// FUNCIONES PARA DOCUMENTOS
// ============================================

function cargarDocumentosCliente() {
    console.log('🔄 Cargando documentos del cliente...');
    
    const container = document.getElementById('lista-documentos-container');
    
    if (!container) {
        console.error('❌ Contenedor de documentos no encontrado');
        return;
    }
    
    // Hacer petición AJAX
    fetch(window.location.href, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'accion=obtener_documentos'
    })
    .then(response => response.json())
    .then(data => {
        console.log('✅ Documentos recibidos:', data);
        
        if (data.success && data.documentos) {
            mostrarDocumentos(data.documentos);
        } else {
            container.innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-folder-open" style="font-size: 3rem; color: #ddd;"></i>
                    <p class="text-muted mt-3">No tienes documentos subidos aún</p>
                    <a href="docclivilla.php?id=<?php echo $_SESSION['cliente_logueado']['cliente_lote_id'] ?? 0; ?>&tipo=general" 
                       class="btn btn-primary mt-2" 
                       target="_blank">
                        <i class="fas fa-upload"></i> Subir tu primer documento
                    </a>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('❌ Error cargando documentos:', error);
        container.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                Error al cargar los documentos. Por favor, recarga la página.
            </div>
        `;
    });
}

function mostrarDocumentos(documentos) {
    const container = document.getElementById('lista-documentos-container');
    
    if (documentos.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <i class="fas fa-folder-open" style="font-size: 3rem; color: #ddd;"></i>
                <p class="text-muted mt-3">No tienes documentos subidos aún</p>
            </div>
        `;
        return;
    }
    
    let html = '<div class="list-group">';
    
    documentos.forEach(doc => {
        // Determinar el icono según el tipo de archivo
        const extension = doc.nombre_original.split('.').pop().toLowerCase();
        let iconClass = 'fas fa-file';
        let iconColor = '#6c757d';
        
        switch(extension) {
            case 'pdf':
                iconClass = 'fas fa-file-pdf';
                iconColor = '#dc3545';
                break;
            case 'doc':
            case 'docx':
                iconClass = 'fas fa-file-word';
                iconColor = '#2b579a';
                break;
            case 'xls':
            case 'xlsx':
                iconClass = 'fas fa-file-excel';
                iconColor = '#217346';
                break;
            case 'jpg':
            case 'jpeg':
            case 'png':
            case 'gif':
                iconClass = 'fas fa-file-image';
                iconColor = '#28a745';
                break;
            case 'txt':
                iconClass = 'fas fa-file-alt';
                iconColor = '#6c757d';
                break;
        }
        
        // Formatear fecha
        const fecha = new Date(doc.fecha_subida);
        const fechaFormateada = fecha.toLocaleDateString('es-PE', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        // Formatear tamaño
        const tamanoKB = (doc.tamano_archivo / 1024).toFixed(2);
        
        html += `
            <div class="list-group-item list-group-item-action" 
                 style="border-left: 4px solid ${iconColor}; transition: all 0.3s ease;"
                 onmouseover="this.style.backgroundColor='#f8f9fa'"
                 onmouseout="this.style.backgroundColor='white'">
                <div class="d-flex w-100 justify-content-between align-items-start">
                    <div class="d-flex align-items-start" style="flex: 1;">
                        <i class="${iconClass}" style="font-size: 2rem; color: ${iconColor}; margin-right: 15px;"></i>
                        <div style="flex: 1;">
                            <h6 class="mb-1 fw-bold">${escapeHtml(doc.nombre_original)}</h6>
                            <p class="mb-1 text-muted small">
                                <span class="badge bg-primary me-2">${doc.tipo_documento}</span>
                                <i class="fas fa-hdd"></i> ${tamanoKB} KB
                            </p>
                            ${doc.descripcion ? `<p class="mb-1 small text-muted"><i class="fas fa-info-circle"></i> ${escapeHtml(doc.descripcion)}</p>` : ''}
                            <small class="text-muted">
                                <i class="fas fa-clock"></i> ${fechaFormateada}
                                ${doc.subido_por ? ` | <i class="fas fa-user"></i> ${escapeHtml(doc.subido_por)}` : ''}
                            </small>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="${doc.ruta_archivo}" 
                           target="_blank" 
                           class="btn btn-sm btn-outline-primary"
                           title="Ver documento"
                           style="min-width: 80px;">
                            <i class="fas fa-eye"></i> Ver
                        </a>
                        <a href="${doc.ruta_archivo}" 
                           download 
                           class="btn btn-sm btn-outline-success"
                           title="Descargar"
                           style="min-width: 80px;">
                            <i class="fas fa-download"></i> Bajar
                        </a>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    
    // Agregar estadísticas al final
    const totalDocs = documentos.length;
    const totalTamano = documentos.reduce((sum, doc) => sum + parseInt(doc.tamano_archivo || 0), 0);
    const totalTamanoMB = (totalTamano / (1024 * 1024)).toFixed(2);
    
    html += `
        <div class="mt-3 p-3" style="background: #f8f9fa; border-radius: 8px;">
            <div class="row text-center">
                <div class="col-6">
                    <strong style="color: #667eea; font-size: 1.5rem;">${totalDocs}</strong>
                    <p class="text-muted small mb-0">Documentos totales</p>
                </div>
                <div class="col-6">
                    <strong style="color: #764ba2; font-size: 1.5rem;">${totalTamanoMB} MB</strong>
                    <p class="text-muted small mb-0">Espacio usado</p>
                </div>
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

// Función auxiliar para escapar HTML
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

// Cargar documentos cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 Módulo de documentos inicializado');
    
    // Esperar un poco para que se carguen otras secciones primero
    setTimeout(() => {
        cargarDocumentosCliente();
    }, 1500);
});
function abrirLote3D() {
    console.log('Abriendo visualización 3D...');
    
    // Mostrar loading
    const btn = event.target;
    const textoOriginal = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cargando...';
    
    // Obtener enlace 3D del proyecto actual
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'obtener_lote_3d=1'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta lote 3D:', data);
        
        if (data.success && data.url_3d) {
            // Abrir en nueva ventana
            window.open(data.url_3d, '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
            mostrarNotificacion('Abriendo visualización 3D...', 'success');
        } else {
            mostrarNotificacion(data.mensaje || 'No hay visualización 3D configurada para este proyecto', 'warning');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error al cargar la visualización 3D', 'danger');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = textoOriginal;
    });
}
function abrirUbicacion() {
    console.log('Abriendo ubicación en Google Maps...');
    
    const btn = event.target;
    const textoOriginal = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cargando...';
    
    fetch('', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'obtener_lote_3d=1'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta ubicación:', data);
        
        if (data.success && data.url_ubicacion) {
            window.open(data.url_ubicacion, '_blank', 'width=1200,height=800,scrollbars=yes,resizable=yes');
            mostrarNotificacion('Abriendo ubicación en Google Maps...', 'success');
        } else if (data.success && !data.url_ubicacion) {
            mostrarNotificacion('No hay ubicación configurada para este proyecto', 'warning');
        } else {
            mostrarNotificacion(data.mensaje || 'No hay ubicación disponible', 'warning');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        mostrarNotificacion('Error al cargar la ubicación', 'danger');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = textoOriginal;
    });
}
</script>

<!-- ESTILOS ADICIONALES -->
<style>
.badge {
    padding: 0.5em 0.75em;
    font-size: 0.75em;
    font-weight: 500;
    border-radius: 0.375rem;
}

.badge-success {
    color: #fff;
    background-color: #28a745;
}

.badge-warning {
    color: #212529;
    background-color: #ffc107;
}

.badge-danger {
    color: #fff;
    background-color: #dc3545;
}

.badge-info {
    color: #fff;
    background-color: #17a2b8;
}

.badge-secondary {
    color: #fff;
    background-color: #6c757d;
}

.timeline-item {
    transition: all 0.3s ease;
}

.timeline-item:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.table-hover tbody tr:hover {
    background-color: #f8f9fa;
}

.alert {
    border: 0;
    border-radius: 0.5rem;
}

.card {
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-5px);
}

.input-group-text {
    background-color: #e9ecef;
    border-color: #ced4da;
}

@media (max-width: 768px) {
    .resumen-financiero-detallado .col-md-3 {
        margin-bottom: 15px;
    }
    
    .estadisticas-container .col-md-3 {
        margin-bottom: 15px;
    }
    
    .simulador-pagos .col-md-6 {
        margin-bottom: 15px;
    }
}

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.resumen-financiero-detallado,
.estadisticas-pago,
.cronograma-visual,
.simulador-pagos,
.recomendaciones-personalizadas,
.historial-detallado,
.certificado-pagos {
    animation: fadeIn 0.6s ease-in-out;
}


    </script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode/1.5.3/qrcode.min.js"></script>
</body>
</html>